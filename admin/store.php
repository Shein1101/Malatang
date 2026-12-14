<?php
// admin/store.php — 店舗ページ編集 (owner). Owner: Myat (FEAT-10)
// Screen only, NO SQL. Data comes from ../api/store.php
// 1. お店の情報  2. 写真  3. お知らせ
$pageTitle = '店舗ページ編集 | Chilli 鍋';
include '../includes/admin_header.php';
?>

<main class="container">
  <h1>店舗ページ編集</h1>
  <p class="caption">ここで変えた「お店の説明・住所・電話・営業時間・SNS（LINE / Instagram / X）」は、お客さんのホーム画面の下（フッターの「お店について」「アクセス」「SNS」）にすぐ出ます。ホームのバナーや並び順は <a href="home.php">ホーム編集</a> で変えられます。</p>
  <!-- プランで 店舗ページ（写真・お知らせ）を編集できないとき (Lite) に出すお知らせ -->
  <div id="planLock" class="alert alert-warning py-2 px-3" hidden>
    店舗ページの<b>写真・お知らせ</b>とトップ写真を編集するには <b>スタンダード以上</b>のプランが必要です。店名・連絡先・営業時間などの基本情報は変えられます。<a href="subscription.php">プランを見る →</a>
  </div>
  <p id="message"></p>

  <!-- ========== 1. お店の情報 ========== -->
  <form id="storeForm" class="card card-body mb-4">
    <h2 class="h5">お店の情報</h2>
    <div class="row g-2">
      <div class="col-md-4"><label class="form-label">店名</label><input name="store_name" class="form-control" required maxlength="100"></div>
      <div class="col-md-4"><label class="form-label">電話</label><input name="phone" class="form-control" maxlength="20"></div>
      <div class="col-md-4"><label class="form-label">営業時間</label><input name="opening_hours" class="form-control" placeholder="例: 11:00〜21:00 (火曜定休)"></div>
      <div class="col-md-8"><label class="form-label">住所</label><input name="address" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">トップ写真</label>
        <div class="d-flex gap-2">
          <input name="banner_url" class="form-control" placeholder="URL か 端末から選ぶ">
          <label class="btn btn-outline" style="cursor:pointer;white-space:nowrap">写真<input type="file" id="bannerFile" accept="image/jpeg,image/png,image/webp" hidden></label>
        </div>
      </div>
      <div class="col-md-4"><label class="form-label">LINE の URL</label><input name="line_url" class="form-control" placeholder="https://line.me/..."></div>
      <div class="col-md-4"><label class="form-label">Instagram の URL</label><input name="instagram_url" class="form-control" placeholder="https://instagram.com/..."></div>
      <div class="col-md-4"><label class="form-label">X (旧Twitter) の URL</label><input name="x_url" class="form-control" placeholder="https://x.com/..."></div>
      <div class="col-12"><label class="form-label">説明（フッターの「お店について」）</label><textarea name="description" class="form-control" rows="2"></textarea></div>
      <div class="col-md-6">
        <label class="form-label">カスタマイズで追加できる具材の最大個数</label>
        <input name="max_custom_ingredients" type="number" min="0" class="form-control" style="max-width:140px">
        <div class="caption">「自分で作る」で追加できる具材の合計個数の上限。<strong>0 = 無制限</strong>。</div>
      </div>
      <div class="col-md-6">
        <label class="form-label">「自分で作る」の最低注文金額（1杯・円）</label>
        <input name="min_custom_price" type="number" min="0" step="10" class="form-control" style="max-width:140px">
        <div class="caption">1杯がこの金額より安いと、カートに入れられません。<strong>0 = 制限なし</strong>。</div>
      </div>
      <div class="col-md-6 d-flex align-items-center">
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" role="switch" name="is_open" id="isOpen">
          <label class="form-check-label" for="isOpen">今日は営業中</label>
        </div>
      </div>
      <div class="col-md-6 text-end"><button class="btn btn-chili">保存</button></div>
    </div>
  </form>

  <!-- ========== 2. 写真 ========== -->
  <h2 class="h5">写真</h2>
  <div class="table-responsive">
  <table class="table align-middle">
    <thead><tr><th>写真</th><th>説明</th><th>順番</th><th>表示</th><th></th></tr></thead>
    <tbody id="photoList"></tbody>
  </table>
  </div>
  <form id="photoForm" class="row g-2 mb-5">
    <div class="col-md-5"><label class="btn btn-outline w-100" style="cursor:pointer"><span id="photoFileLabel">写真を選ぶ（端末から）</span><input type="file" name="photofile" accept="image/jpeg,image/png,image/webp" hidden></label></div>
    <div class="col-md-4"><input name="caption" class="form-control" placeholder="説明 (例: 店の外観)"></div>
    <div class="col-md-3"><button class="btn btn-chili w-100">写真を追加</button></div>
  </form>

  <!-- ========== 3. お知らせ ========== -->
  <h2 class="h5">お知らせ</h2>
  <div class="table-responsive">
  <table class="table align-middle">
    <thead><tr><th>タイトル</th><th>期間</th><th>公開</th><th></th></tr></thead>
    <tbody id="newsList"></tbody>
  </table>
  </div>
  <form id="newsForm" class="card card-body">
    <div class="row g-2">
      <div class="col-md-6"><label class="form-label">タイトル</label><input name="title" class="form-control" required maxlength="100"></div>
      <div class="col-md-3"><label class="form-label">いつから</label><input name="start_date" type="date" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">いつまで</label><input name="end_date" type="date" class="form-control"></div>
      <div class="col-12"><label class="form-label">本文</label><textarea name="body" class="form-control" rows="2"></textarea></div>
      <div class="col-md-6 d-flex align-items-center">
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_published" id="pub" checked>
          <label class="form-check-label" for="pub">すぐ公開する</label></div>
      </div>
      <div class="col-md-6 text-end"><button class="btn btn-chili">お知らせを追加</button></div>
    </div>
    <p class="caption mt-2 mb-0">期間を空にすると「今日から・ずっと」になります。</p>
  </form>
</main>

<script>
const API = '../api/store.php';
// プランで 店舗ページ（写真・お知らせ・トップ写真）を編集できるか (Standard 以上)。サーバーも api/store.php で同じ判定。
const CAN_STORE = !!(window.ADMIN_FEATURES && window.ADMIN_FEATURES.store_page);
document.getElementById('planLock').hidden = CAN_STORE;

// Lite のときは 写真・お知らせ・トップ写真 の入力を止める（基本情報フォームはそのまま使える）
function applyStoreLock() {
  if (CAN_STORE) return;
  const off = (el) => { if (el) { el.disabled = true; el.title = 'スタンダード以上のプランが必要です'; } };
  // トップ写真を選ぶボタン
  off(document.getElementById('bannerFile'));
  document.querySelector('#storeForm [name="banner_url"]')?.setAttribute('disabled', '');
  // 写真フォーム・お知らせフォーム と、表の中のボタン/スイッチ
  document.querySelectorAll('#photoForm input, #photoForm button, #newsForm input, #newsForm button, #newsForm textarea, #photoList input, #photoList button, #newsList input, #newsList button')
    .forEach(off);
}

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
}
function say(text, ok) {
  if (window.showToast) window.showToast(text, !ok);
  const msg = document.getElementById('message');
  msg.className = ok ? 'text-success' : 'text-danger';
  msg.textContent = text;
  window.scrollTo(0, 0);
}
function sw(attrs, on) {      // ON/OFF スイッチ
  return `<div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" ${attrs} ${on ? 'checked' : ''}></div>`;
}

// ---------- 読み込み (?all=1 で非表示・下書きも) ----------
async function loadAll() {
  const res = await callApi('GET', API + '?all=1');
  if (!res.success) { say(res.error, false); return; }
  const { store, photos, announcements } = res.data;

  // 1. お店の情報をフォームに入れる
  const f = document.getElementById('storeForm');
  for (const key of ['store_name', 'phone', 'opening_hours', 'address', 'banner_url', 'line_url', 'instagram_url', 'x_url', 'description']) {
    f[key].value = store[key] ?? '';
  }
  f.max_custom_ingredients.value = store.max_custom_ingredients ?? 15;
  f.min_custom_price.value = store.min_custom_price ?? 1000;
  f.is_open.checked = store.is_open;

  // 2. 写真
  let rows = '';
  for (const p of photos) {
    rows += `
      <tr>
        <td><img src="${esc(p.image_url)}" alt="" style="width:80px;height:60px;object-fit:cover;background:#ddd"
                 onerror="this.style.visibility='hidden'"><div class="caption">${esc(p.image_url)}</div></td>
        <td><input class="form-control form-control-sm" id="cap-${p.id}" value="${esc(p.caption)}"></td>
        <td><input type="number" class="form-control form-control-sm" style="width:70px" id="ord-${p.id}" value="${p.sort_order}"></td>
        <td>${sw(`id="vis-${p.id}"`, p.is_visible)}</td>
        <td class="text-nowrap">
          <button class="btn btn-sm btn-outline" data-photo-save="${p.id}">保存</button>
          <button class="btn btn-sm btn-ghost" data-photo-del="${p.id}">削除</button>
        </td>
      </tr>`;
  }
  document.getElementById('photoList').innerHTML = rows || '<tr><td colspan="5">写真はまだありません</td></tr>';

  // 3. お知らせ
  rows = '';
  for (const a of announcements) {
    const period = (a.start_date || '今日') + ' 〜 ' + (a.end_date || 'ずっと');
    rows += `
      <tr>
        <td><strong>${esc(a.title)}</strong><div class="caption">${esc(a.body)}</div></td>
        <td class="caption">${esc(period)}</td>
        <td>${sw(`data-news-pub="${a.id}"`, a.is_published)}</td>
        <td><button class="btn btn-sm btn-ghost" data-news-del="${a.id}" data-title="${esc(a.title)}">削除</button></td>
      </tr>`;
  }
  document.getElementById('newsList').innerHTML = rows || '<tr><td colspan="4">お知らせはまだありません</td></tr>';

  applyStoreLock();   // Lite のときは 写真・お知らせ の入力を止める
}

// ---------- 1. お店の情報を保存 ----------
document.getElementById('storeForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.target;
  const res = await callApi('PUT', API, {
    store_name: f.store_name.value, phone: f.phone.value, opening_hours: f.opening_hours.value,
    address: f.address.value, banner_url: f.banner_url.value, description: f.description.value,
    line_url: f.line_url.value, instagram_url: f.instagram_url.value, x_url: f.x_url.value,
    max_custom_ingredients: Number(f.max_custom_ingredients.value) || 0,
    min_custom_price: Math.max(0, Number(f.min_custom_price.value) || 0),
    is_open: f.is_open.checked
  });
  say(res.success ? 'お店の情報を保存しました' : res.error, res.success);
});

// ---------- 2. 写真を追加 ----------
// トップ写真を 端末から選ぶ → アップロードして URL 欄に入れる (保存ボタンで反映)
document.getElementById('bannerFile').addEventListener('change', async (e) => {
  const file = e.target.files[0];
  if (!file) return;
  say('写真をアップロード中…', true);
  const fd = new FormData();
  fd.append('image', file);
  let up;
  try {
    up = await fetch('../api/home.php?action=upload', { method: 'POST', body: fd, credentials: 'same-origin' }).then(r => r.json());
  } catch (_) {
    up = { success: false, error: 'アップロードに失敗しました' };
  }
  e.target.value = '';
  if (!up.success) { say(up.error || 'アップロードに失敗しました', false); return; }
  document.querySelector('#storeForm [name="banner_url"]').value = up.data.url;
  say('写真を入れました。「保存」を押すと反映されます', true);
});

// 写真を選んだら ファイル名を見せる
document.querySelector('#photoForm [name="photofile"]').addEventListener('change', (e) => {
  const lbl = document.getElementById('photoFileLabel');
  lbl.textContent = e.target.files[0] ? e.target.files[0].name : '写真を選ぶ（端末から）';
});

document.getElementById('photoForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.target;
  const file = f.photofile.files[0];
  if (!file) { say('写真を選んでください', false); return; }
  say('写真をアップロード中…', true);
  const fd = new FormData();
  fd.append('image', file);
  let up;
  try {
    up = await fetch('../api/home.php?action=upload', { method: 'POST', body: fd, credentials: 'same-origin' }).then(r => r.json());
  } catch (_) {
    up = { success: false, error: 'アップロードに失敗しました' };
  }
  if (!up.success) { say(up.error || 'アップロードに失敗しました', false); return; }
  const res = await callApi('POST', API + '?type=photo', { image_url: up.data.url, caption: f.caption.value, sort_order: 99 });
  say(res.success ? '写真を追加しました' : res.error, res.success);
  if (res.success) { f.reset(); document.getElementById('photoFileLabel').textContent = '写真を選ぶ（端末から）'; loadAll(); }
});

// ---------- 3. お知らせを追加 ----------
document.getElementById('newsForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.target;
  const res = await callApi('POST', API + '?type=announcement', {
    title: f.title.value, body: f.body.value, is_published: f.is_published.checked,
    start_date: f.start_date.value, end_date: f.end_date.value
  });
  say(res.success ? 'お知らせを追加しました' : res.error, res.success);
  if (res.success) { f.reset(); loadAll(); }
});

// ---------- 表の中のボタン・スイッチ ----------
document.querySelector('main').addEventListener('click', async (e) => {
  const el = e.target;
  let res;

  if (el.dataset.photoSave) {
    const id = el.dataset.photoSave;
    res = await callApi('PUT', `${API}?type=photo&id=${id}`, {
      caption: document.getElementById(`cap-${id}`).value,
      sort_order: Number(document.getElementById(`ord-${id}`).value),
      is_visible: document.getElementById(`vis-${id}`).checked
    });
    say(res.success ? '写真を保存しました' : res.error, res.success);
    return;
  }
  if (el.dataset.photoDel) {
    if (!confirm('この写真を削除しますか？')) return;
    res = await callApi('DELETE', `${API}?type=photo&id=${el.dataset.photoDel}`);
  }
  if (el.dataset.newsPub) {      // 公開スイッチは押したらすぐ保存
    res = await callApi('PUT', `${API}?type=announcement&id=${el.dataset.newsPub}`, { is_published: el.checked });
  }
  if (el.dataset.newsDel) {
    if (!confirm(`「${el.dataset.title}」を削除しますか？`)) return;
    res = await callApi('DELETE', `${API}?type=announcement&id=${el.dataset.newsDel}`);
  }
  if (!res) return;
  say(res.success ? '保存しました' : res.error, res.success);
  loadAll();
});

window.addEventListener('load', loadAll);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset_url('assets/js/app.js') ?>"></script>
</body>
</html>
