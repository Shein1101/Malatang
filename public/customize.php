<?php
// public/customize.php — S04 カスタマイズ (具材・味・スープ・辛さ) + リアルタイム料金. Owner: Zan (FEAT-11, FEAT-12)
// 画面だけ。SQL なし。動きは ../assets/js/customize.js
// 来かた: menu.php のカード → customize.php?menu_id=3   (ready-made dish をベースに変える)
//         customize.php (menu_id なし)            → 自分で作る (menus.is_custom のベースから全部選ぶ)
//         customize.php?favorite_id=5             → マイレシピの中身で始める
// お気に入りの具材・マイレシピ・検索は Lin (FEAT-18 の api/favorites.php を使う)
// 行き先: 「カートに追加」→ POST ../api/cart.php → cart.php
$pageTitle = 'カスタマイズ | Chilli 鍋';
include '../includes/header.php';
?>

<main class="container page">
  <p id="error" class="field-error d-none"></p>

  <!-- 読み込み中に見せる (スケルトン) -->
  <div id="loading" class="stack" aria-hidden="true">
    <?php for ($i = 0; $i < 3; $i++): ?>
    <div class="cz-section">
      <div class="sk-line lg sk-shimmer" style="width:32%;margin-bottom:16px"></div>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <div class="sk-line sk-shimmer" style="width:110px;height:38px;border-radius:999px"></div>
        <div class="sk-line sk-shimmer" style="width:130px;height:38px;border-radius:999px"></div>
        <div class="sk-line sk-shimmer" style="width:90px;height:38px;border-radius:999px"></div>
      </div>
    </div>
    <?php endfor; ?>
  </div>

  <div id="builder" class="cz-layout d-none">
    <!-- 左: 手順 (スクロールすると 今の場所が光る。押すとそこへ) -->
    <nav class="cz-rail" id="czRail" aria-label="手順">
      <a href="#czSoup"><span class="n">1</span>味</a>
      <a href="#czBroth"><span class="n">2</span>スープ</a>
      <a href="#czSpice"><span class="n">3</span>辛さ</a>
      <a href="#defaultsBox"><span class="n">4</span>最初の具材</a>
      <a href="#czExtras"><span class="n">5</span>具材を追加</a>
    </nav>
    <div class="stack">
      <!-- 1. ほかのページへ (今のページ名は見ればわかるので、大きな箱は出さない) -->
      <h1 id="menuName" class="visually-hidden"></h1>
      <nav id="modeLink" class="cz-nav" aria-label="ほかのページへ"></nav>

      <!-- マイレシピから選ぶ (login している人) -->
      <details id="recipeBox" class="cz-fold d-none">
        <summary><b>♥ マイレシピから選ぶ</b><span id="recipeCount" class="caption"></span></summary>
        <div id="recipeChips" class="chip-group cz-fold-body" role="group" aria-label="マイレシピ"></div>
      </details>
      <p id="notice" class="caption text-chili d-none"></p>

      <!-- 2. 味 (必ず1つ) -->
      <section class="cz-section" id="czSoup">
        <p class="section-label"><span class="n">1</span>味を選ぶ</p>
        <div id="soupChips" class="chip-group" role="group" aria-label="味"></div>
      </section>

      <!-- 3. スープ あり / なし -->
      <section class="cz-section" id="czBroth">
        <p class="section-label"><span class="n">2</span>スープ</p>
        <div id="brothChips" class="chip-group" role="group" aria-label="スープ">
          <button type="button" class="chip is-selected" data-broth="1" aria-pressed="true">スープあり</button>
          <button type="button" class="chip" data-broth="0" aria-pressed="false">スープなし（汁なし）</button>
        </div>
      </section>

      <!-- 4. 辛さ -->
      <section class="cz-section" id="czSpice">
        <p class="section-label"><span class="n">3</span>辛さを選ぶ</p>
        <div id="spiceChips" class="chip-group" role="group" aria-label="辛さ"></div>
      </section>

      <!-- 5. 最初から入っている具材 (外せるものだけチェックを外せる) -->
      <section id="defaultsBox" class="cz-section">
        <p class="section-label"><span class="n">4</span>最初から入っている具材</p>
        <ul id="defaultList" class="list"></ul>
      </section>

      <!-- 6. 追加する具材 (カテゴリごと) -->
      <section class="cz-section" id="czExtras">
        <p class="section-label"><span class="n">5</span>具材を追加する<span id="addCount" class="caption ms-2"></span></p>
        <input type="search" id="ingSearch" class="input mb-3" placeholder="具材をさがす（例: えび、豆腐）" aria-label="具材をさがす">
        <details id="favBox" class="cz-fold d-none mb-3">
          <summary><b>♥ お気に入りの具材</b><span id="favCount" class="caption"></span></summary>
          <ul id="favList" class="ing-grid cz-fold-body"></ul>
        </details>
        <div id="extraList" class="stack"></div>
        <p id="noHit" class="caption d-none">「<span id="noHitWord"></span>」に合う具材はありません</p>
      </section>
    </div>

    <!-- 7. 料金 (選ぶたびに変わる) + カートに追加 -->
    <aside class="card card-body cz-price">
      <h2 class="heading">ご注文内容</h2>
      <ul id="priceLines" class="list"></ul>
      <div class="row cz-qty">
        <span>杯数</span>
        <div class="stepper">
          <button type="button" id="qtyMinus" aria-label="減らす">−</button>
          <output id="qty">1</output>
          <button type="button" id="qtyPlus" aria-label="増やす">+</button>
        </div>
      </div>
      <!-- 合計 + カートに追加: スマホでは画面下に固定される (cz-bar) -->
      <div class="cz-bar">
        <div class="total-row"><span>合計</span><span id="total" class="price-lg">¥0</span></div>
        <button type="button" id="addToCart" class="btn btn-chili btn-block">カートに追加 <span class="arrow"></span></button>
      </div>
      <button type="button" id="saveRecipe" class="btn btn-outline btn-block d-none">♡ マイレシピに保存</button>
      <button type="button" id="shareRecipe" class="btn btn-outline btn-block d-none"><svg width="18" height="18" aria-hidden="true"><use href="#i-users"></use></svg>友達にシェア</button>
      <p id="loginHint" class="caption d-none"><a href="login.php">ログイン</a>すると、お気に入りの具材やマイレシピが使えます</p>
      <p class="caption">※ 金額は注文のときにお店でもう一度計算します</p>
    </aside>

  </div>

  <div class="toast-area" id="toastArea"></div>
</main>

<!-- app.js (callApi, yen) は footer で読み込まれる → customize.js は window の load で動き始める -->
<script src="<?= asset_url('assets/js/share.js') ?>"></script>
<script src="<?= asset_url('assets/js/customize.js') ?>"></script>
<script>
// 手順のレール: 見えている場所を光らせる (最初の具材が無いメニューでは 4 を隠す)
(function () {
  const rail = document.getElementById('czRail');
  const links = [...rail.querySelectorAll('a')];
  const sections = links.map(a => document.querySelector(a.getAttribute('href')));
  function mark() {
    const top = window.innerWidth >= 1024 ? 40 : 140;
    let current = 0;
    sections.forEach((s, i) => {
      if (s && !s.classList.contains('d-none') && s.getBoundingClientRect().top - top <= 0) current = i;
    });
    links.forEach((a, i) => {
      a.hidden = sections[i] && sections[i].classList.contains('d-none');
      a.classList.toggle('is-current', i === current);
    });
  }
  window.addEventListener('scroll', mark, { passive: true });
  window.addEventListener('load', () => setTimeout(mark, 300));
})();
</script>
<?php include '../includes/footer.php'; ?>
