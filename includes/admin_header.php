<?php
// Shared admin header: every admin/ page includes this first. Owner: Lin
// It runs require_admin(), so non-admins are sent to admin/login.php.
// admin/login.php sets $isLoginPage = true before including (no check, no nav).
require_once __DIR__ . '/asset.php';  // asset_url(): CSS / JS の URL
require_once __DIR__ . '/auth.php';
if (empty($isLoginPage)) {
    require_admin();
}
$pageTitle = $pageTitle ?? '管理画面 | Chilli 鍋';
$current   = basename($_SERVER['PHP_SELF']);

// 今のプランを読み、各ページの JS が window.ADMIN_FEATURES で使えるようにする
$adminPlan     = 'lite';
$adminFeatures = ['designs' => 0, 'reviews_moderate' => false, 'reviews_reply' => false, 'menu_removability' => false,
                  'ingredient_photo' => false, 'recipe_sharing' => false, 'stock_edit' => false, 'store_page' => false, 'multi_store' => false];
if (empty($isLoginPage)) {
    require_once __DIR__ . '/db.php';     // $pdo
    require_once __DIR__ . '/plan.php';   // current_plan() / plan_features()
    $adminPlan     = current_plan($pdo);
    $adminFeatures = plan_features($adminPlan);
}

// サイドバーのメニュー: ファイル => [名前, アイコン]
$adminNav  = [
    'dashboard.php'   => ['ダッシュボード', 'a-dash'],
    'orders.php'      => ['注文', 'a-orders'],
    'home.php'        => ['ホーム編集', 'a-home'],   // 売上は ダッシュボードに まとめた (旧 sales.php)
    'menus.php'       => ['メニュー', 'a-menu'],
    'options.php'     => ['スープ・辛さ', 'a-spice'],
    'juices.php'      => ['ジュース', 'a-drink'],
    'stock.php'       => ['具材・在庫', 'a-box'],
    'supplies.php'    => ['備品', 'a-tools'],
    'reviews.php'     => ['レビュー', 'a-star'],
    'store.php'       => ['店舗', 'a-store'],
    'subscription.php'=> ['プラン', 'a-plan'],
];
?>
<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
  <?php if (empty($isLoginPage)): ?>
  <!-- 今のプランと 使える機能 (各ページの JS が UI を出し分けるのに使う) -->
  <script>
    window.ADMIN_PLAN = <?= json_encode($adminPlan) ?>;
    window.ADMIN_FEATURES = <?= json_encode($adminFeatures) ?>;
  </script>
  <!-- 新しい注文のお知らせ (音・バー・数) を 全部の管理ページで -->
  <script src="<?= asset_url('assets/js/admin-notify.js') ?>" defer></script>
  <?php endif; ?>
</head>
<body class="admin shell<?= empty($isLoginPage) ? '' : ' admin-login' ?>">
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-flame" viewBox="0 0 24 24"><path fill="currentColor" d="M12 2c1 3.5-1.6 5.2-1.6 8 0 1.3.8 2.3 2 2.3s2-1 2-2.4c0-.8-.2-1.5-.6-2.2 2.9 1.6 4.7 4.6 4.7 7.6A6.5 6.5 0 0 1 12 22a6.5 6.5 0 0 1-6.5-6.7c0-4.3 3.3-6.6 4.4-10.2.3.9.4 1.7.3 2.6C12.5 6 13 4 12 2Z"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></g></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></g></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></g></symbol>
  <symbol id="i-logout" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9"/></g></symbol>
  <symbol id="i-trash" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></g></symbol>
  <symbol id="i-sun" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4.5"/><path d="M12 2.5v3M12 18.5v3M3.5 12h3M17.5 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/></g></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5Z"/></symbol>
  <symbol id="i-chilli" viewBox="0 0 24 24"><path fill="currentColor" d="M15.5 4.2c.3 1.2 1.3 1.8 2.5 1.9.5 0 .8.6.5 1-.7.9-1.8 1-2.9.7C14.7 10.6 11 15.6 6.4 18c-1.3.7-2.7 1.1-4 1.2-.5 0-.8-.5-.5-.9 3.1-1.7 5.6-4.4 7.4-7.6 1.6-2.9 2.3-5 4-6.6.6-.6 1.5-.3 2.2.1Z"/></symbol>
  <symbol id="i-bell" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 9a6 6 0 1 0-12 0c0 5-2 6-2 6h16s-2-1-2-6"/><path d="M10.5 20a2 2 0 0 0 3 0"/></g></symbol>
  <!-- フィルター用アイコン (注文一覧・具材在庫・備品で共有) -->
  <symbol id="o-alert" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4 2.5 20h19L12 4Z"/><path d="M12 10v4"/></g><circle cx="12" cy="17.4" r="1.1" fill="currentColor"/></symbol>
  <symbol id="o-bag" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8a3 3 0 0 1 6 0"/></g></symbol>
  <symbol id="o-truck" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M3 6h11v10H3zM14 9h4l3 3v4h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17.5" cy="18" r="1.6"/></g></symbol>
  <symbol id="o-x" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/></g></symbol>
  <symbol id="o-check" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></g></symbol>
  <symbol id="o-list" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 7h12M8 12h12M8 17h12M4 7h.01M4 12h.01M4 17h.01"/></g></symbol>
  <symbol id="o-flame" viewBox="0 0 24 24"><path fill="currentColor" d="M12 2c1 3.5-1.6 5.2-1.6 8 0 1.3.8 2.3 2 2.3s2-1 2-2.4c0-.8-.2-1.5-.6-2.2 2.9 1.6 4.7 4.6 4.7 7.6A6.5 6.5 0 0 1 12 22a6.5 6.5 0 0 1-6.5-6.7c0-4.3 3.3-6.6 4.4-10.2.3.9.4 1.7.3 2.6C12.5 6 13 4 12 2Z"/></symbol>
  <symbol id="o-user" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.2-4 4.3-6 8-6s6.8 2 8 6"/></g></symbol>
  <symbol id="o-yen" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9 8l3 4 3-4M12 12v5M9.5 13h5M9.5 15.5h5"/></g></symbol>
  <symbol id="a-orders" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/></g></symbol>
  <symbol id="a-home" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M8 14h3"/></g></symbol>
  <symbol id="a-menu" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 12h16a8 8 0 0 1-16 0Z"/><path d="M8 8c0-2 1.5-2 1.5-4M13 8c0-2 1.5-2 1.5-4"/></g></symbol>
  <symbol id="a-spice" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 4c.4 1.3 1.5 2 2.8 2.2"/><path d="M17 7c2.4 2.3 1.6 6.9-2.1 9.9-3 2.4-7.1 3.4-9.9 3.1 2.4-1.2 4.6-3.1 6.2-5.6 1.7-2.6 2.3-5 2.4-6.9 1-.8 2.4-1.3 3.4-.5Z"/></g></symbol>
  <symbol id="a-drink" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l-1.5 13h-9z"/><path d="M12 8 14 2h3"/></g></symbol>
  <symbol id="a-box" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/></g></symbol>
  <symbol id="a-tools" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 6a4 4 0 0 0 5 5l-9 9a2 2 0 0 1-3-3l9-9a4 4 0 0 0-2-2Z"/></g></symbol>
  <symbol id="a-star" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></symbol>
  <symbol id="a-sales" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h16"/><path d="M7 16v-5M12 16V7M17 16v-8"/></g></symbol>
  <symbol id="a-store" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10v10h16V10M3 10l2-6h14l2 6M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/></g></symbol>
  <symbol id="a-open" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/></g></symbol>
  <symbol id="a-plan" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l3.2 9A2 2 0 0 0 8.1 18h7.8a2 2 0 0 0 1.9-1L21 8l-5 3.5L12 5 8 11.5 3 8Z"/></g></symbol>
  <symbol id="a-dash" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></g></symbol>
  </svg>
<!-- デスクトップ: 左のサイドバー / スマホ: 上のバー + 横にスクロールするメニュー -->
<header class="site-header side admin-side">
  <!-- ロゴ: 赤いチリのアイコン + 赤い斜体の「Chilli」 -->
  <a class="logo" href="<?= empty($isLoginPage) ? 'dashboard.php' : 'login.php' ?>">
    <svg class="logo-mark"><use href="#i-chilli"></use></svg>
    <span class="logo-name">Chilli<span class="logo-sub">管理画面</span></span>
  </a>
  <?php if (empty($isLoginPage)):
    // 「店舗設定」グループ (ここの前で区切り線を入れる)
    $settingsKeys = ['store.php', 'subscription.php'];
  ?>
  <nav class="side-nav" aria-label="管理メニュー">
    <?php foreach ($adminNav as $file => [$label, $icon]): ?>
    <?php if ($file === $settingsKeys[0]): ?><span class="side-div" aria-hidden="true"></span><?php endif; ?>
    <a href="<?= $file ?>"<?= $current === $file ? ' class="is-active" aria-current="page"' : '' ?>>
      <svg><use href="#<?= $icon ?>"></use></svg><?= $label ?>
      <?php // 注文 / 具材・在庫 だけ 件数バッジ (注文=admin-notify.js, 在庫=下の script が入れる) ?>
      <?php if ($file === 'stock.php'): ?><span class="nav-count" id="stockCount" hidden></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>
  <div class="side-foot">
    <?php if (empty($isLoginPage)): ?>
    <!-- お店の 営業中 / 準備中 カード (プロトタイプではサイドバーの一番下) -->
    <div class="shop-card" id="sideShop" hidden>
      <div class="shop-state"><span class="shop-dot"></span><b class="shop-word">—</b></div>
      <button class="shop-switch" id="sideShopBtn" type="button">注文を止める</button>
    </div>
    <div class="side-tools">
      <a href="../public/logout.php" aria-label="ログアウト" title="ログアウト"><svg><use href="#i-logout"></use></svg></a>
    </div>
    <a class="side-shop" href="../public/store.php" target="_blank" rel="noopener"><svg><use href="#a-open"></use></svg><span>お店のページを見る</span></a>
    <?php endif; ?>
  </div>
</header>
<?php if (empty($isLoginPage)): ?>
<script>
// サイドバー下の「営業中 / 準備中」カード と 在庫バッジ を動かす (全管理ページ共通)
(function () {
  // --- お店の開閉カード ---
  const card = document.getElementById('sideShop');
  const btn  = document.getElementById('sideShopBtn');
  let isOpen = null;
  function paint() {
    if (isOpen === null) return;
    card.hidden = false;
    card.classList.toggle('is-open', isOpen);
    card.querySelector('.shop-word').textContent = isOpen ? '営業中' : '準備中';
    btn.textContent = isOpen ? '注文を止める' : '営業を再開';
  }
  async function loadShop() {
    try {
      const r = await fetch('../api/store.php', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      const j = await r.json();
      if (j && j.success) { isOpen = !!j.data.is_open; paint(); }
    } catch (e) { /* 取れなければカードは出さない */ }
  }
  if (btn) btn.addEventListener('click', async () => {
    btn.disabled = true;
    try {
      const r = await fetch('../api/store.php', {
        method: 'PUT', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ is_open: !isOpen }),
      });
      const j = await r.json();
      if (j && j.success) { isOpen = !isOpen; paint(); document.dispatchEvent(new CustomEvent('admin:shop', { detail: { is_open: isOpen } })); }
    } catch (e) { /* 失敗したらそのまま */ }
    btn.disabled = false;
  });
  loadShop();

  // --- 「具材・在庫」の 残りわずか バッジ (ダッシュボードと同じ定義をサーバーで数えている) ---
  (async function () {
    const badge = document.getElementById('stockCount');
    if (!badge) return;
    try {
      const r = await fetch('../api/dashboard.php?period=today', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      const j = await r.json();
      const n = j && j.success ? (j.data.low_stock?.count || 0) : 0;
      if (n > 0) { badge.textContent = n; badge.hidden = false; }
    } catch (e) { /* 取れなければ出さない */ }
  })();
})();
</script>
<?php endif; ?>
