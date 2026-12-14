<?php
// admin/subscription.php — サブスクリプション（料金プラン）管理. Owner: Lin
// 画面だけ。SQL なし。データは ../api/store.php（GET で plan を読む / PUT で plan を変える）。
// 何ができるかは includes/plan.php の plan_features() が決め、各 API と画面が それに従う。
$pageTitle = '料金プラン | Chilli 鍋';
include '../includes/admin_header.php';
?>

<style>
/* 料金プランのカード (admin/subscription.php だけで使う) */
.plan-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; align-items: start; }
.plan-card {
  position: relative; display: flex; flex-direction: column;
  background: var(--surface); border: 1.5px solid var(--line-strong);
  border-radius: var(--radius-lg); padding: 30px 22px 22px;
}
.plan-card.is-reco { border: 2px solid var(--chili); box-shadow: 0 22px 44px -22px var(--chili); }
.plan-card.is-current::after {
  content: '利用中'; position: absolute; top: 14px; right: 14px;
  background: var(--chili-soft); color: var(--chili-dark);
  font-size: 11px; font-weight: 800; padding: 3px 10px; border-radius: var(--radius-pill);
}
.plan-reco {
  position: absolute; top: -14px; left: 50%; transform: translateX(-50%);
  background: var(--chili); color: var(--on-chili);
  font-size: 12px; font-weight: 800; letter-spacing: .04em;
  padding: 5px 18px; border-radius: var(--radius-pill); white-space: nowrap;
}
.plan-name { text-align: center; color: var(--chili); font-weight: 800; font-size: 28px; margin: 2px 0 18px; }
.plan-row { display: flex; align-items: baseline; justify-content: space-between; gap: 10px;
  padding: 13px 2px; border-bottom: 1.5px dashed var(--line-strong); }
.plan-row:last-of-type { border-bottom: 0; }
.plan-row .k { font-size: 13px; font-weight: 600; color: var(--muted); }
.plan-row .v { font-size: 22px; font-weight: 800; color: var(--ink); line-height: 1.1; }
.plan-tag { margin: 14px 0; text-align: center; background: var(--chili-soft); color: var(--chili-dark);
  font-size: 13px; font-weight: 700; padding: 11px 10px; border-radius: var(--radius); }
.plan-cta { margin-top: auto; }
@media (max-width: 820px) { .plan-grid { grid-template-columns: 1fr; } }
</style>

<main class="container">
  <p class="eyebrow">マネタイズ</p>
  <h1>料金プラン</h1>
  <p class="caption">お店が契約しているプランです。プランによって、デザイン・レビュー・メニューでできることが変わります。</p>
  <p id="message"></p>

  <div class="alert alert-info">
    <strong>今のプラン：<span id="currentPlan">…</span></strong><br>
    本番では契約（お支払い）でプランが決まります。ここでは動作確認のために切り替えられます。
  </div>

  <div class="plan-grid" id="planCards"></div>

  <h2 class="h5 mt-5">できることの比較</h2>
  <div class="table-responsive">
    <table class="table align-middle" id="matrix">
      <thead>
        <tr><th>機能</th><th class="text-center">ライト</th><th class="text-center">スタンダード</th><th class="text-center">プロ</th></tr>
      </thead>
      <tbody id="matrixBody"></tbody>
    </table>
  </div>
</main>

<script>
const API = '../api/store.php';
function say(text, ok) {
  if (window.showToast) window.showToast(text, !ok);
  const msg = document.getElementById('message');
  msg.className = ok ? 'text-success' : 'text-danger';
  msg.textContent = text;
  window.scrollTo(0, 0);
}

// プランの表示（名前・料金・ひとこと）。機能ルールの正本は PHP の includes/plan.php。
const PLANS = [
  { key: 'lite', name: 'ライト', reco: false, tag: '開業準備中・間借りのお店',
    rows: [['初期費用', '0円'], ['月額', '0円'], ['手数料', '売上の1.4%']] },
  { key: 'standard', name: 'スタンダード', reco: true, tag: 'SNSで人気の実店舗',
    rows: [['初期費用', '3万円'], ['月額', '5,500円'], ['手数料', 'なし']] },
  { key: 'pro', name: 'プロ', reco: false, tag: '複数店舗・独自デザイン',
    rows: [['初期費用', '8万円'], ['月額', '9,800円'], ['手数料', 'なし']] },
];

// できることの比較表：[ラベル, lite, standard, pro]（✓ / ✗ / 文字）。[ラベル] 1個だけ = 見出し行。
// 機能ルールの正本は PHP の includes/plan.php の plan_features()。ここは その表示。
const ROWS = [
  ['お客様向け'],
  ['具材・辛さを選ぶ注文画面／料金計算',       true,  true, true],
  ['決済・注文履歴・お気に入り',               true,  true, true],
  ['Family & Friends（レシピ共有）',           false, true, true],
  ['店舗オーナー向け'],
  ['注文の確認',                               true,  true, true],
  ['メニュー・価格の編集',                     true,  true, true],
  ['具材の追加・削除',                         true,  true, true],
  ['在庫・品切れの更新',                       false, true, true],
  ['店舗ページの編集（写真・お知らせ）',        false, true, true],
  ['メニュー具材の「外せる/外せない」編集',     false, true, true],
  ['具材の写真を変える',                        false, true, true],
  ['レビューを隠す / 削除',                     false, true, true],
  ['レビューに返信',                           false, false, '準備中'],
  ['デザイン・色の変更',                        '既定のチリ赤のみ', '1つ選べる', '2つ選べる'],
  ['複数店舗の管理',                           false, false, true],
];
const mark = (v) => v === true ? '<span class="text-success">✓</span>'
               : v === false ? '<span class="text-muted">✗</span>'
               : `<span class="caption">${v}</span>`;

let currentPlan = 'lite';

function render() {
  document.getElementById('currentPlan').textContent =
    (PLANS.find(p => p.key === currentPlan) || {}).name || currentPlan;

  document.getElementById('planCards').innerHTML = PLANS.map(p => {
    const isNow = p.key === currentPlan;
    const rows = p.rows.map(([k, v]) => `<div class="plan-row"><span class="k">${k}</span><span class="v">${v}</span></div>`).join('');
    const cls = 'plan-card' + (p.reco ? ' is-reco' : '') + (isNow ? ' is-current' : '');
    return `
      <div class="${cls}">
        ${p.reco ? '<span class="plan-reco">おすすめ</span>' : ''}
        <div class="plan-name">${p.name}</div>
        ${rows}
        <div class="plan-tag">${p.tag}</div>
        <button class="btn ${isNow ? 'btn-ghost' : 'btn-chili'} w-100 plan-cta" data-plan="${p.key}" ${isNow ? 'disabled' : ''}>
          ${isNow ? '利用中のプラン' : 'このプランにする'}
        </button>
      </div>`;
  }).join('');

  document.getElementById('matrixBody').innerHTML = ROWS.map(r =>
    r.length === 1
      ? `<tr class="table-light"><th colspan="4">${r[0]}</th></tr>`
      : `<tr><td>${r[0]}</td><td class="text-center">${mark(r[1])}</td><td class="text-center">${mark(r[2])}</td><td class="text-center">${mark(r[3])}</td></tr>`
  ).join('');
}

async function load() {
  const res = await callApi('GET', API);
  if (!res.success) { say(res.error, false); return; }
  currentPlan = (res.data.store && res.data.store.plan) || 'lite';
  render();
}

document.getElementById('planCards').addEventListener('click', async (e) => {
  const btn = e.target.closest('button[data-plan]');
  if (!btn) return;
  const plan = btn.dataset.plan;
  const name = (PLANS.find(p => p.key === plan) || {}).name || plan;
  if (!confirm(`プランを「${name}」に変更しますか？`)) return;
  const res = await callApi('PUT', API, { plan });
  if (res.success) {
    say(`プランを「${name}」に変更しました`, true);
    // 他の画面のゲート（window.ADMIN_FEATURES）も更新するため 読み直す
    setTimeout(() => location.reload(), 600);
  } else {
    say(res.error, false);
  }
});

window.addEventListener('load', load);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset_url('assets/js/app.js') ?>"></script>
</body>
</html>
