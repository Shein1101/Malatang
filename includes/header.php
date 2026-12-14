<?php
// Shared header: every page includes this first. Owner: Lin
// $pageTitle can be set by the page before including this file.
require_once __DIR__ . '/asset.php';  // asset_url(): CSS / JS の URL
require_once __DIR__ . '/auth.php';   // starts the session, gives current_user_id()
require_once __DIR__ . '/db.php';     // $pdo
require_once __DIR__ . '/plan.php';   // current_plan() / plan_features()
$pageTitle = $pageTitle ?? 'Chilli 鍋';
$loggedIn  = current_user_id() !== null;
// お店のプランで使える機能 (Family & Friends など)。画面の出し分けに使う。正本は includes/plan.php。
$storeFeatures = plan_features(current_plan($pdo));
$canShare      = !empty($storeFeatures['recipe_sharing']);
// tabbar: 今のページのタブを赤くする
$current   = basename($_SERVER['SCRIPT_NAME']);
// ヘッダーの検索欄: 今の検索語を残す
$searchWord = htmlspecialchars(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$tab = function (array $pages) use ($current) {
    return in_array($current, $pages, true) ? ' class="is-active"' : '';
};
?>
<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <!-- Bootstrap 5 (shared design) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Our own styles -->
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
  <!-- お店のプランで使える機能 (JS が UI を出し分けるのに使う) -->
  <script>window.STORE_FEATURES = <?= json_encode($storeFeatures) ?>;</script>
</head>
<body class="has-tabbar shell<?= $canShare ? '' : ' feat-no-share' ?>">
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-flame" viewBox="0 0 24 24"><path fill="currentColor" d="M12 2c1 3.5-1.6 5.2-1.6 8 0 1.3.8 2.3 2 2.3s2-1 2-2.4c0-.8-.2-1.5-.6-2.2 2.9 1.6 4.7 4.6 4.7 7.6A6.5 6.5 0 0 1 12 22a6.5 6.5 0 0 1-6.5-6.7c0-4.3 3.3-6.6 4.4-10.2.3.9.4 1.7.3 2.6C12.5 6 13 4 12 2Z"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></g></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.2-4 4.3-6 8-6s6.8 2 8 6"/></g></symbol>
  <symbol id="i-cart" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.2 11h10.6L20 7H6.2"/><circle cx="9" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/></g></symbol>
  <symbol id="i-home" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M4 11 12 4l8 7v9h-5v-6H9v6H4z"/></g></symbol>
  <symbol id="i-menu" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 3v8M9 3v8M6 7h3M7.5 11v10M17 3c-2 2-2.5 5-2.5 8H17v10"/></g></symbol>
  <symbol id="i-burger" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></g></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></g></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></g></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></g></symbol>
  <symbol id="i-heart" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M12 20s-7.5-4.6-9.3-9.2C1.6 7.6 3.7 4.5 7 4.5c2 0 3.5 1.2 5 3 1.5-1.8 3-3 5-3 3.3 0 5.4 3.1 4.3 6.3C19.5 15.4 12 20 12 20Z"/></symbol>
  <symbol id="i-receipt" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></g></symbol>
  <symbol id="i-wallet" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M4 7h15a1 1 0 0 1 1 1v11H4a1 1 0 0 1-1-1V6a2 2 0 0 1 2-2h11v3"/><circle cx="16" cy="13" r="1.3" fill="currentColor"/></g></symbol>
  <symbol id="i-users" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.9-3.5 3.4-5 6.5-5s5.6 1.5 6.5 5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 15c2 .6 3.1 2.2 3.5 5"/></g></symbol>
  <symbol id="i-logout" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9"/></g></symbol>
  <symbol id="i-trash" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></g></symbol>
  <symbol id="i-bowl" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 11h18a9 9 0 0 1-18 0Z"/><path d="M8 7c0-2 1.5-2 1.5-4M12.5 7c0-2 1.5-2 1.5-4"/></g></symbol>
  <symbol id="i-sun" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4.5"/><path d="M12 2.5v3M12 18.5v3M3.5 12h3M17.5 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/></g></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5Z"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></g></symbol>
  <symbol id="i-drink" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l-1.5 13h-9z"/><path d="M5 8h14M12 8l2-5h3"/></g></symbol>
  <symbol id="i-store" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10v10h16V10M3 10l2-6h14l2 6M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M10 20v-5h4v5"/></g></symbol>
</svg>
<!-- デスクトップ: 左のサイドバー / スマホ: 上の細いバー + 下のドック (下の .tabbar) -->
<header class="site-header side">
  <a class="logo" href="store.php"><span class="logo-name">Chilli <em>鍋</em></span></a>
  <nav class="side-nav" aria-label="メインメニュー">
    <a<?= $tab(['store.php']) ?> href="store.php"><svg><use href="#i-home"></use></svg>ホーム</a>
    <?php $isDrinkPage = $current === 'menu.php' && ($_GET['cat'] ?? '') === 'drink'; // ドリンクを見ているとき [Myat] ?>
    <a<?= $isDrinkPage ? '' : $tab(['menu.php']) ?> href="menu.php"><svg><use href="#i-menu"></use></svg>メニュー</a>
    <a<?= $isDrinkPage ? ' class="is-active"' : '' ?> href="menu.php?cat=drink"><svg><use href="#i-drink"></use></svg>ドリンク</a>
    <a<?= $tab(['customize.php']) ?> href="customize.php"><svg><use href="#i-bowl"></use></svg>自分で作る</a>
    <?php if ($loggedIn): ?>
    <a<?= $tab(['mypage.php', 'history.php', 'favorites.php', 'friends.php']) ?> href="mypage.php"><svg><use href="#i-user"></use></svg>マイページ</a>
    <?php else: ?>
    <a<?= $tab(['login.php', 'signup.php']) ?> href="login.php"><svg><use href="#i-user"></use></svg>ログイン</a>
    <?php endif; ?>
  </nav>
  <div class="side-foot">
    <div class="side-tools">
      <?php if ($loggedIn): ?>
      <!-- アカウントメニュー: お気に入り・注文履歴・ファミリー&フレンズ・ログアウト。開け閉めは app.js -->
      <div class="acct" id="acctMenu">
        <button class="acct-btn" id="acctBtn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="acctList" aria-label="アカウントメニュー">
          <svg><use href="#i-user"></use></svg>
          <span class="share-count" style="display:none" aria-hidden="true"></span>
        </button>
        <nav class="acct-list" id="acctList" aria-label="アカウント" hidden>
          <a href="favorites.php"><svg><use href="#i-heart"></use></svg>お気に入り</a>
          <a href="history.php"><svg><use href="#i-receipt"></use></svg>注文履歴</a>
          <?php if ($canShare): ?><a href="friends.php"><svg><use href="#i-users"></use></svg>ファミリー&フレンズ</a><?php endif; ?>
          <a href="logout.php"><svg><use href="#i-logout"></use></svg>ログアウト</a>
        </nav>
      </div>
      <?php endif; ?>
    </div>
    <a class="cart-btn" href="cart.php" aria-label="カート"><svg><use href="#i-cart"></use></svg><span class="side-label">カートを見る</span><span class="cart-count" style="display:none"></span></a>
  </div>
</header>
<nav class="tabbar" aria-label="タブ">
  <ul>
    <li><a<?= $tab(['store.php']) ?> href="store.php"><svg><use href="#i-home"></use></svg>ホーム</a></li>
    <li><a<?= $tab(['menu.php']) ?> href="menu.php"><svg><use href="#i-menu"></use></svg>メニュー</a></li>
    <li><a class="dock-cart<?= in_array($current, ['cart.php', 'checkout.php', 'payment.php'], true) ? ' is-active' : '' ?>" href="cart.php" aria-label="カート"><svg><use href="#i-cart"></use></svg><span class="cart-count" style="display:none"></span></a></li>
    <li><a<?= $tab(['customize.php']) ?> href="customize.php"><svg><use href="#i-bowl"></use></svg>自分で作る</a></li>
    <?php if ($loggedIn): ?>
    <li><a<?= $tab(['mypage.php', 'history.php', 'favorites.php', 'friends.php']) ?> href="mypage.php"><svg><use href="#i-user"></use></svg><span class="share-count" style="display:none" aria-hidden="true"></span>マイページ</a></li>
    <?php else: ?>
    <li><a<?= $tab(['login.php', 'signup.php']) ?> href="login.php"><svg><use href="#i-user"></use></svg>ログイン</a></li>
    <?php endif; ?>
  </ul>
</nav>
<?php if ($current !== 'store.php'): // ホーム以外は「もどる」ボタンを出す (item 7) ?>
<div class="page-back">
  <div class="container">
    <a class="back-link" id="backLink" href="store.php">
      <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M15 5l-7 7 7 7"/></svg>
      もどる
    </a>
  </div>
</div>
<script>
// 同じサイトの前のページがあれば 1つ戻る。なければ href (ホーム) へ。
(function () {
  var b = document.getElementById('backLink');
  if (!b) return;
  b.addEventListener('click', function (e) {
    if (history.length > 1 && document.referrer && document.referrer.indexOf(location.origin) === 0) {
      e.preventDefault();
      history.back();
    }
  });
})();
</script>
<?php endif; ?>
