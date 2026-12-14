<?php
// api/dashboard.php — 管理ダッシュボードのまとめ数字 (admin だけ). Owner: Lin
//   GET ?period=today|week|month  admin → {
//     today:     { sales, orders, avg_bowl },      // 今日 (日本時間)
//     yesterday: { sales, orders },                // 「前日とくらべて」用
//     series:    { period, points:[{label,sales}] },// グラフ (today=時間ごと / week=7日 / month=30日)
//     low_stock: { count, items:[{name,stock}] },   // 残りわずかな具材
//     top_menus: [{ name, sold, price, image_url }] // 今日よく売れたメニュー
//   }
// 読むだけ (SELECT のみ)。注文の一覧は api/orders.php を そのまま使う。

require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/api.php';
require __DIR__ . '/../includes/auth.php';

require_method('GET');
require_admin();

// 「今日」は日本時間で考える (db.php で Asia/Tokyo 設定済み)。
// MySQL の CURDATE() ではなく PHP の日付で範囲を作り、タイムゾーンのズレを防ぐ。
$today     = new DateTimeImmutable('today');            // 今日 00:00
$tomorrow  = $today->modify('+1 day');
$yesterday = $today->modify('-1 day');
$fmt = fn(DateTimeImmutable $d) => $d->format('Y-m-d H:i:s');

// 1日ぶんの 売上・件数 (キャンセルは数えない) ───────────────────────
function day_totals(PDO $pdo, string $from, string $to): array {
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(total_price),0) AS sales, COUNT(*) AS orders
         FROM orders
         WHERE created_at >= ? AND created_at < ? AND status <> 'cancelled'"
    );
    $stmt->execute([$from, $to]);
    $r = $stmt->fetch();
    return ['sales' => (int) $r['sales'], 'orders' => (int) $r['orders']];
}

$todayTotals = day_totals($pdo, $fmt($today), $fmt($tomorrow));
$yestTotals  = day_totals($pdo, $fmt($yesterday), $fmt($today));

// 1杯あたりの平均 (今日・キャンセル以外)。bowl_total は 1杯の値段、quantity は杯数。
$avgStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(ob.bowl_total * ob.quantity),0) AS total, COALESCE(SUM(ob.quantity),0) AS cups
     FROM order_bowls ob JOIN orders o ON o.id = ob.order_id
     WHERE o.created_at >= ? AND o.created_at < ? AND o.status <> 'cancelled'"
);
$avgStmt->execute([$fmt($today), $fmt($tomorrow)]);
$a = $avgStmt->fetch();
$avgBowl = (int) $a['cups'] > 0 ? (int) round($a['total'] / $a['cups']) : 0;

// ── グラフ: 今日は「時間ごと」、週/月は「日ごと」 ───────────────────
$period = $_GET['period'] ?? 'today';
$points = [];

if ($period === 'week' || $period === 'month') {
    // 直近 7 / 30 日 (今日もふくむ) を 日ごとに
    $days  = $period === 'week' ? 7 : 30;
    $start = $today->modify('-' . ($days - 1) . ' day');
    $stmt  = $pdo->prepare(
        "SELECT DATE(created_at) AS d, COALESCE(SUM(total_price),0) AS sales
         FROM orders
         WHERE created_at >= ? AND created_at < ? AND status <> 'cancelled'
         GROUP BY DATE(created_at)"
    );
    $stmt->execute([$fmt($start), $fmt($tomorrow)]);
    $byDay = [];
    foreach ($stmt->fetchAll() as $row) {
        $byDay[$row['d']] = (int) $row['sales'];
    }
    for ($i = 0; $i < $days; $i++) {
        $d = $start->modify("+$i day");
        $key = $d->format('Y-m-d');
        $points[] = ['label' => $d->format('n/j'), 'sales' => $byDay[$key] ?? 0];
    }
} else {
    // 今日: 営業時間 (店舗設定) の 開店〜閉店 を 1 時間ごとに。読めなければ 10〜22 時。
    $period = 'today';
    $hoursStr = (string) ($pdo->query('SELECT opening_hours FROM store_settings WHERE id = 1')->fetchColumn() ?: '');
    $openH = 10; $closeH = 22;
    if (preg_match('/(\d{1,2}):\d{2}\D+(\d{1,2}):\d{2}/', $hoursStr, $m)) {
        $openH  = (int) $m[1];
        $closeH = (int) $m[2];
    }
    if ($closeH <= $openH) { $openH = 10; $closeH = 22; }

    $stmt = $pdo->prepare(
        "SELECT HOUR(created_at) AS h, COALESCE(SUM(total_price),0) AS sales
         FROM orders
         WHERE created_at >= ? AND created_at < ? AND status <> 'cancelled'
         GROUP BY HOUR(created_at)"
    );
    $stmt->execute([$fmt($today), $fmt($tomorrow)]);
    $byHour = [];
    foreach ($stmt->fetchAll() as $row) {
        $byHour[(int) $row['h']] = (int) $row['sales'];
    }
    for ($h = $openH; $h <= $closeH; $h++) {
        $points[] = ['label' => sprintf('%d:00', $h), 'sales' => $byHour[$h] ?? 0];
    }
}

// ── 残りわずかな具材 (admin/stock.php と同じ定義: 残り ≤ 在庫の20%、在庫0なら ≤5) ──
$lowStmt = $pdo->query(
    "SELECT name, stock FROM ingredients
     WHERE is_deleted = 0 AND stock > 0
       AND stock <= IF(weekly_stock > 0, CEIL(weekly_stock * 0.2), 5)
     ORDER BY stock ASC"
);
$lowItems = [];
foreach ($lowStmt->fetchAll() as $row) {
    $lowItems[] = ['name' => $row['name'], 'stock' => (int) $row['stock']];
}

// ── 今日よく売れたメニュー (キャンセル以外)。値段・画像は 今のメニューから ──
$topStmt = $pdo->prepare(
    "SELECT ob.menu_name AS name, SUM(ob.quantity) AS sold, m.price, m.image_url
     FROM order_bowls ob
     JOIN orders o ON o.id = ob.order_id
     LEFT JOIN menus m ON m.id = ob.menu_id
     WHERE o.created_at >= ? AND o.created_at < ? AND o.status <> 'cancelled'
     GROUP BY ob.menu_name, ob.menu_id, m.price, m.image_url
     ORDER BY sold DESC
     LIMIT 5"
);
$topStmt->execute([$fmt($today), $fmt($tomorrow)]);
$topMenus = [];
foreach ($topStmt->fetchAll() as $row) {
    $topMenus[] = [
        'name'      => $row['name'],
        'sold'      => (int) $row['sold'],
        'price'     => $row['price'] !== null ? (int) $row['price'] : null,
        'image_url' => $row['image_url'],
    ];
}

send_json([
    'today'     => ['sales' => $todayTotals['sales'], 'orders' => $todayTotals['orders'], 'avg_bowl' => $avgBowl],
    'yesterday' => ['sales' => $yestTotals['sales'],  'orders' => $yestTotals['orders']],
    'series'    => ['period' => $period, 'points' => $points],
    'low_stock' => ['count' => count($lowItems), 'items' => $lowItems],
    'top_menus' => $topMenus,
]);
