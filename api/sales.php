<?php
// api/sales.php — 売上 (月ごと). Owner: Myat
//   GET ?month=2026-12   admin → その月の 売上
//     { month, total, orders, avg, cancelled, cancelled_amount,
//       days: [{ date, total, orders }],          … その月の 毎日 (注文がない日も 0 で入る)
//       by_payment: [{ method, total, orders }],  … カード / PayPay / 代金引換
//       top_menus: [{ name, qty, total }],        … よく売れた メニュー (上位 5)
//       drinks_total,                             … ドリンクの 売上
//       months: [{ month, total, orders }] }      … 最近 12か月 (月をえらぶ用・前の月との くらべ)
//
// 売上に入れる注文 = 支払い済み (payment_status = 'paid') で キャンセルでない もの。
//   代金引換 は「受け渡し完了」のときに 支払い済みに なるので、渡す前は まだ 入らない。
// 日付は 注文した日 (orders.created_at)。

require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/api.php';
require __DIR__ . '/../includes/auth.php';

require_method('GET');
require_admin();

// 月: 「2026-12」の形。なければ 今月
$month = (string) ($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $month, $m)) {
    send_error('month は 2026-12 の形で 入れてください', 400);
}
$start = "$month-01 00:00:00";
$end   = date('Y-m-d H:i:s', strtotime("$month-01 +1 month"));   // 次の月の 1日 0時 (この時間は 入れない)

const PAID = "o.payment_status = 'paid' AND o.status <> 'cancelled'";

// 1. 合計
$st = $pdo->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(o.total_price), 0) AS s FROM orders o
                     WHERE o.created_at >= ? AND o.created_at < ? AND ' . PAID);
$st->execute([$start, $end]);
$sum = $st->fetch();

$st = $pdo->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(total_price), 0) AS s FROM orders
                     WHERE created_at >= ? AND created_at < ? AND status = 'cancelled'");
$st->execute([$start, $end]);
$can = $st->fetch();

// 2. 毎日 (注文がない日も 0 で うめる)
$st = $pdo->prepare('SELECT DATE(o.created_at) AS d, COUNT(*) AS n, SUM(o.total_price) AS s FROM orders o
                     WHERE o.created_at >= ? AND o.created_at < ? AND ' . PAID . ' GROUP BY DATE(o.created_at)');
$st->execute([$start, $end]);
$byDay = [];
foreach ($st->fetchAll() as $r) {
    $byDay[$r['d']] = ['total' => (int) $r['s'], 'orders' => (int) $r['n']];
}
$days = [];
$daysInMonth = (int) date('t', strtotime("$month-01"));
for ($i = 1; $i <= $daysInMonth; $i++) {
    $d = sprintf('%s-%02d', $month, $i);
    $days[] = ['date' => $d, 'total' => $byDay[$d]['total'] ?? 0, 'orders' => $byDay[$d]['orders'] ?? 0];
}

// 3. 支払い方法ごと
$st = $pdo->prepare('SELECT o.payment_method AS m, COUNT(*) AS n, SUM(o.total_price) AS s FROM orders o
                     WHERE o.created_at >= ? AND o.created_at < ? AND ' . PAID . ' GROUP BY o.payment_method ORDER BY s DESC');
$st->execute([$start, $end]);
$byPay = array_map(fn($r) => ['method' => $r['m'], 'total' => (int) $r['s'], 'orders' => (int) $r['n']], $st->fetchAll());

// 4. よく売れた メニュー (杯数の 多い順、上位 5)
$st = $pdo->prepare('SELECT ob.menu_name AS name, SUM(ob.quantity) AS q, SUM(ob.bowl_total) AS s
                     FROM order_bowls ob JOIN orders o ON o.id = ob.order_id
                     WHERE o.created_at >= ? AND o.created_at < ? AND ' . PAID . '
                     GROUP BY ob.menu_name ORDER BY q DESC, s DESC LIMIT 5');
$st->execute([$start, $end]);
$top = array_map(fn($r) => ['name' => $r['name'], 'qty' => (int) $r['q'], 'total' => (int) $r['s']], $st->fetchAll());

// 5. ドリンクの 売上
$drinks = 0;
try {
    $st = $pdo->prepare('SELECT COALESCE(SUM(od.juice_price * od.quantity), 0) FROM order_drinks od
                         JOIN orders o ON o.id = od.order_id
                         WHERE o.created_at >= ? AND o.created_at < ? AND ' . PAID);
    $st->execute([$start, $end]);
    $drinks = (int) $st->fetchColumn();
} catch (PDOException $e) {
    $drinks = 0;   // order_drinks が まだない DB
}

// 6. 最近 12か月 (この月までの)
$from12 = date('Y-m-01 00:00:00', strtotime("$month-01 -11 months"));
$st = $pdo->prepare("SELECT DATE_FORMAT(o.created_at, '%Y-%m') AS ym, COUNT(*) AS n, SUM(o.total_price) AS s FROM orders o
                     WHERE o.created_at >= ? AND o.created_at < ? AND " . PAID . ' GROUP BY ym');
$st->execute([$from12, $end]);
$byMonth = [];
foreach ($st->fetchAll() as $r) {
    $byMonth[$r['ym']] = ['total' => (int) $r['s'], 'orders' => (int) $r['n']];
}
$months = [];
for ($i = 11; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("$month-01 -$i months"));
    $months[] = ['month' => $ym, 'total' => $byMonth[$ym]['total'] ?? 0, 'orders' => $byMonth[$ym]['orders'] ?? 0];
}

$total  = (int) $sum['s'];
$orders = (int) $sum['n'];
send_json([
    'month'            => $month,
    'total'            => $total,
    'orders'           => $orders,
    'avg'              => $orders ? (int) round($total / $orders) : 0,
    'cancelled'        => (int) $can['n'],
    'cancelled_amount' => (int) $can['s'],
    'days'             => $days,
    'by_payment'       => $byPay,
    'top_menus'        => $top,
    'drinks_total'     => $drinks,
    'months'           => $months,
]);
