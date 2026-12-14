<?php
// admin/orders.php — 注文一覧 (お店用). Owner: Zan (FEAT-14)
// 画面だけ。SQL なし。admin_header.php が require_admin() するので admin しか見られない。
// 受け取り時間の早い順に並べて、ボタンでステータスを進める。30秒ごとに自動で更新。
$pageTitle = '注文一覧 | Chilli 鍋 管理';
include '../includes/admin_header.php';
?>

<main class="container page">
  <div class="section-head">
    <h1 class="heading">注文一覧</h1>
    <span class="caption" id="updated"></span>
  </div>
  <!-- カテゴリ (6つ) -->
  <div class="tabs" id="catTabs" role="tablist"></div>
  <!-- そのカテゴリの中でさらにしぼる (テイクアウト・配達・要対応 など) -->
  <div class="tabs adm-sub" id="subTabs"></div>

  <p id="error" class="field-error d-none"></p>
  <div id="orderList" class="grid-2"><p class="muted">読み込み中…</p></div>
</main>

<!-- 新しい注文の ポップアップ (中身は JS の renderIncoming) [Myat] -->
<div id="incoming" class="incoming" hidden></div>

<!-- キャンセル理由 -->
<div id="cancelDlg" class="incoming" hidden>
  <div class="inc-card" role="dialog" aria-modal="true" aria-labelledby="cancelTitle">
    <h2 id="cancelTitle" class="h5">この注文をキャンセルしますか？</h2>
    <p class="caption">理由は お客さまの 注文履歴に 表示されます。在庫は 元に戻ります。</p>
    <div id="cancelReasons" class="stack-sm">
      <?php foreach (['品切れの具材がある', '混み合っている', '営業時間外', 'お客さまの都合'] as $i => $r): ?>
      <label class="check"><input type="radio" name="cancelReason" value="<?= $r ?>"<?= $i === 0 ? ' checked' : '' ?>> <?= $r ?></label>
      <?php endforeach; ?>
      <label class="check"><input type="radio" name="cancelReason" value="other"> その他</label>
      <input type="text" id="cancelOther" class="input" maxlength="100" placeholder="その他の理由（任意）">
    </div>
    <div class="inc-sub">
      <button type="button" id="cancelNo" class="btn btn-ghost btn-sm">もどる</button>
      <button type="button" id="cancelGo" class="btn btn-chili btn-sm">キャンセルする</button>
    </div>
  </div>
</div>

<script>
// ステータスの日本語・バッジの色・ボタンの文字 (button = そのステータスに「進める」ボタンの文字)
// [Myat] Uber Eats のように: 新規 →「受付」(調理時間を選ぶ) → 調理中 → 準備完了 → 受け渡し完了
const STATUS = {
  pending:   { label: '新規・受付待ち', badge: 'badge-label' },
  confirmed: { label: '調理中',         badge: 'badge-received', button: '受付' },
  preparing: { label: '調理中',         badge: 'badge-received' },   // 旧データ
  ready:     { label: '準備完了',       badge: 'badge-cooking',  button: '準備完了' },
  completed: { label: '受け渡し完了',   badge: 'badge-done',     button: '受け渡し完了' },
  cancelled: { label: 'キャンセル',     badge: 'badge-soldout' },
};
const PAY_METHOD = { mock_card: 'カード', paypay: 'PayPay', cod: '代金引換' };
const FIN = ['completed', 'cancelled'];   // 「対応が終わった」注文
const COOKING = ['confirmed', 'preparing'];

// 受付のときに選ぶ 調理時間 (分) と、はじめに選ばれている時間
const PREP_CHOICES = [5, 10, 15, 20, 30, 45];
const PREP_DEFAULT = 15;
const prepPick = new Map();   // 注文 id → 選んだ分 (カードと ポップアップで 同じ)
const pickedPrep = (id) => prepPick.get(Number(id)) || PREP_DEFAULT;

// 受付できる注文か: カード / PayPay は 支払い済み、代金引換は いつでも
const canAccept = (o) => o.status === 'pending' && (o.payment_status === 'paid' || o.payment_method === 'cod');

// 6つのカテゴリ。match = その注文がこのカテゴリに入るか
const CATS = [
  { key: 'awaiting',  label: '新規',        match: o => o.status === 'pending' },
  { key: 'cooking',   label: '調理中',      match: o => COOKING.includes(o.status) },
  { key: 'takeaway',  label: 'テイクアウト', match: o => o.order_type === 'takeout'  && !FIN.includes(o.status) },
  { key: 'delivery',  label: '配達',        match: o => o.order_type === 'delivery' && !FIN.includes(o.status) },
  { key: 'paid',      label: '支払い済み',   match: o => o.payment_status === 'paid' },
  // 「キャンセル」タブは なくした [Myat]。キャンセルした注文も ここ (完了) に 入る (バッジで わかる)
  { key: 'finished',  label: '完了',        match: o => FIN.includes(o.status) },
];

// カテゴリごとの「さらにしぼる」ボタン (なければ出さない)
const SUBS = {
  awaiting: [
    { key: 'all',      label: 'すべて',          match: () => true },
    { key: 'takeout',  label: 'テイクアウト',     match: o => o.order_type === 'takeout' },
    { key: 'delivery', label: '配達',            match: o => o.order_type === 'delivery' },
    { key: 'codunpaid',label: '代金引換・未回収', match: o => o.payment_method === 'cod' && o.payment_status !== 'paid' },
  ],
  takeaway: [
    { key: 'all',    label: 'すべて',              match: () => true },
    { key: 'new',    label: '受付待ち',            match: o => o.status === 'pending' },
    { key: 'cooking',label: '調理中',              match: o => COOKING.includes(o.status) },
    { key: 'pickup', label: 'お客さまの受け取り待ち', match: o => o.status === 'ready' },
  ],
  delivery: [
    { key: 'all',     label: 'すべて',          match: () => true },
    { key: 'new',     label: '受付待ち',        match: o => o.status === 'pending' },
    { key: 'cooking', label: '調理中',          match: o => COOKING.includes(o.status) },
    { key: 'courier', label: '配達員の集荷待ち', match: o => o.status === 'ready' },
  ],
  paid: [
    { key: 'all',      label: 'すべて',      match: () => true },
    { key: 'takeout',  label: 'テイクアウト', match: o => o.order_type === 'takeout' },
    { key: 'delivery', label: '配達',        match: o => o.order_type === 'delivery' },
  ],
};

let allOrders = [];
let queueNo = new Map();   // 注文 id → 順番 (1, 2, 3…)
let cat = 'awaiting';

// 順番の番号: まだ終わっていない注文 (完了・キャンセル 以外) を 来た順に 1, 2, 3…
// 1番が 完了 / キャンセル になると 自動で 2番 → 1番 に くり上がる (毎回 計算しなおすので)
function buildQueue() {
  queueNo = new Map(
    allOrders
      .filter(o => !FIN.includes(o.status))
      .sort((a, b) => (a.created_at < b.created_at ? -1 : a.created_at > b.created_at ? 1 : Number(a.id) - Number(b.id)))
      .map((o, i) => [Number(o.id), i + 1])
  );
}
let sub = 'all';

// 新しい注文の音・タブのタイトル・お知らせバー は assets/js/admin-notify.js (全部の管理ページ) [Myat]
// ここでは「NEW (まだ確認していない注文)」のカードを目立たせるだけ。
const newIds = () => new Set(window.adminNotify ? window.adminNotify.newIds() : []);

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
}
const hhmm = (dt) => String(dt).slice(11, 16);

// "2026-11-13 12:30:00" → Date (Safari でも読めるように T にする)
const toDate = (dt) => new Date(String(dt).replace(' ', 'T'));

// いつの注文か: 今日 → 「12:30」、昨日 → 「昨日 12:30」、それより前 → 「11/12 12:30」
function whenLabel(dt) {
  const d = toDate(dt), now = new Date();
  const day = (x) => new Date(x.getFullYear(), x.getMonth(), x.getDate()).getTime();
  const diffDays = Math.round((day(now) - day(d)) / 86400000);
  if (diffDays === 0) return hhmm(dt);
  if (diffDays === 1) return '昨日 ' + hhmm(dt);
  return `${d.getMonth() + 1}/${d.getDate()} ${hhmm(dt)}`;
}

// 何分前か (今日の注文だけ)。「調理待ち」で 15分 以上たったら 赤くする
const LATE_MIN = 15;
function agoMin(dt) { return Math.max(0, Math.floor((Date.now() - toDate(dt).getTime()) / 60000)); }
function agoLabel(o) {
  const m = agoMin(o.created_at);
  if (m >= 24 * 60) return '';
  const text = m < 1 ? 'たった今' : m < 60 ? `${m}分前` : `${Math.floor(m / 60)}時間${m % 60 ? (m % 60) + '分' : ''}前`;
  const late = o.status === 'pending' && m >= LATE_MIN;
  return `<span class="order-ago${late ? ' is-late' : ''}">${late ? '⏱ ' : ''}${text}</span>`;
}

function bowlLines(o) {
  return o.bowls.map(b => {
    const added   = b.items.filter(i => i.action === 'added').map(i => `${esc(i.ingredient_name)}×${i.quantity}`);
    const removed = b.items.filter(i => i.action === 'removed').map(i => esc(i.ingredient_name));
    return `<li><div>
        <b>${esc(b.menu_name)} ×${b.quantity}</b>
        <div class="caption">${esc(b.soup_name)}・${b.has_soup ? 'スープあり' : 'スープなし'}${b.spice_name ? '・' + esc(b.spice_name) : ''}</div>
        ${added.length ? `<div class="caption">＋ ${added.join('、')}</div>` : ''}
        ${removed.length ? `<div class="caption">− ${removed.join('、')} 抜き</div>` : ''}
      </div></li>`;
  }).join('');
}

// 調理時間の チップ (受付のとき)
function prepChips(o) {
  const cur = pickedPrep(o.id);
  return `<div class="prep-chips" role="group" aria-label="調理時間">
    ${PREP_CHOICES.map(m => `<button type="button" class="prep-chip ${m === cur ? 'is-on' : ''}" data-prep="${m}" data-for="${o.id}">${m}分</button>`).join('')}
  </div>`;
}

// 準備完了予定 (調理中): 「12:45 準備完了予定（あと 8分）」。過ぎたら 赤く
function etaLine(o) {
  if (!o.ready_eta) return '';
  const left = Math.round((toDate(o.ready_eta).getTime() - Date.now()) / 60000);
  const late = left < 0;
  const txt = late ? `${-left}分 おくれています` : left === 0 ? 'まもなく' : `あと ${left}分`;
  return `<div class="eta-line${late ? ' is-late' : ''}">⏱ <b>${hhmm(o.ready_eta)}</b> 準備完了予定（${txt}）</div>`;
}

// 状態ごとの ボタン
function actionButtons(o) {
  const cancel = o.next_status.includes('cancelled')
    ? `<button class="btn btn-ghost btn-sm" data-cancel="${o.id}">キャンセル</button>` : '';
  if (o.status === 'pending') {
    if (!canAccept(o)) {
      return `<span class="caption text-chili">💳 お支払い待ち（支払い後に受付できます）</span>${cancel}`;
    }
    return `<button class="btn btn-chili btn-sm" data-accept="${o.id}">受付する（${pickedPrep(o.id)}分）</button>${cancel}`;
  }
  if (COOKING.includes(o.status)) {
    return `<button class="btn btn-outline btn-sm" data-eta="${o.id}" data-add="5">＋5分</button>
            <button class="btn btn-outline btn-sm" data-eta="${o.id}" data-add="10">＋10分</button>
            <button class="btn btn-chili btn-sm" data-id="${o.id}" data-status="ready">準備完了</button>${cancel}`;
  }
  return o.next_status.filter(n => n !== 'cancelled').map(n =>
    `<button class="btn btn-chili btn-sm" data-id="${o.id}" data-status="${n}">${STATUS[n].button}</button>`
  ).join('') + cancel;
}

function orderCard(o) {
  const s = STATUS[o.status];
  const buttons = actionButtons(o);
  // 完了・キャンセルの注文は 記録から削除できる
  const delBtn = (o.status === 'completed' || o.status === 'cancelled')
    ? `<button class="btn btn-ghost btn-sm text-danger" data-del="${o.id}">削除</button>` : '';
  const payLabel = PAY_METHOD[o.payment_method] || 'カード';
  const isNew = newIds().has(Number(o.id));
  const isPast = agoMin(o.created_at) >= 24 * 60 && FIN.includes(o.status);  // 前の日の 終わった注文

  const qn = queueNo.get(Number(o.id));   // 終わった注文には 番号なし
  const typeLabel = o.order_type === 'delivery' ? '配達' : '店頭';
  // たたんでいるときに見せる かんたんな中身 (メニュー名 ×杯数)
  const brief = o.bowls.map(b => `${esc(b.menu_name)}×${b.quantity}`).join('、')
    + (o.drinks && o.drinks.length ? `＋ドリンク${o.drinks.reduce((n, d) => n + d.quantity, 0)}点` : '');

  return `
    <div class="card order-card${isNew ? ' is-new' : ''}${isPast ? ' is-past' : ''}" data-order="${o.id}">
      <details class="order-fold">
        <summary class="order-top">
          ${qn ? `<span class="queue-no${qn === 1 ? ' is-first' : ''}" title="${qn}番目">${qn}</span>` : ''}
          <div class="order-head">
            ${isNew ? '<span class="badge badge-new">NEW</span> ' : ''}<b>注文 ${whenLabel(o.created_at)}</b> ${agoLabel(o)}
            <div class="caption">#${esc(o.order_number)}・${esc(o.customer_name)}${o.is_guest ? '（ゲスト）' : ''}${o.customer_phone ? '・' + esc(o.customer_phone) : ''}・${typeLabel}</div>
            <div class="caption order-brief">${brief}</div>
          </div>
          <span class="badge ${s.badge}">${s.label}</span>
          <span class="order-caret" aria-hidden="true"></span>
        </summary>
        <div class="order-detail">
          <ul class="list">${bowlLines(o)}</ul>
          ${o.drinks && o.drinks.length ? `<ul class="list">${o.drinks.map(d => `<li class="caption">${esc(d.name)} ×${d.quantity}</li>`).join('')}</ul>` : ''}
          ${o.allergy_note ? `<p class="caption text-chili"><b>アレルギー：${esc(o.allergy_note)}</b></p>` : ''}
          ${o.note ? `<p class="caption">備考：${esc(o.note)}</p>` : ''}
          ${o.customer_address ? `<p class="caption">住所：${o.customer_postal ? esc(o.customer_postal) + ' ' : ''}${esc(o.customer_address)}</p>` : ''}
        </div>
      </details>
      <!-- 受付・時間・キャンセル理由 は たたんでいても 見えるように 外に出す [Myat] -->
      ${canAccept(o) ? `<div class="prep-box"><span class="caption"><b>調理時間を選んで 受付</b></span>${prepChips(o)}</div>` : ''}
      ${COOKING.includes(o.status) ? etaLine(o) : ''}
      ${o.status === 'cancelled' && o.cancel_reason ? `<p class="caption">キャンセル理由：${esc(o.cancel_reason)}</p>` : ''}
      <div class="order-foot">
        <span>合計 <span class="price">${yen(o.total_price)}</span>
          <span class="badge badge-label">${esc(payLabel)}</span>
          <span class="badge ${o.payment_status === 'paid' ? 'badge-done' : 'badge-soldout'}">${o.payment_status === 'paid' ? '支払済' : '未払い'}</span></span>
        <div class="row">${buttons}${delBtn}</div>
      </div>
    </div>`;
}

// 今のカテゴリ・しぼりこみに合う注文だけ返す
function currentList() {
  const c = CATS.find(c => c.key === cat);
  const subs = SUBS[cat] || [];
  const sm = (subs.find(s => s.key === sub) || subs[0] || { match: () => true }).match;
  let rows = allOrders.filter(c.match).filter(sm);
  // 対応中の仕事は「古い順」(先に来た注文から)。終わったものは「新しい順」。
  const workish = ['awaiting', 'cooking', 'takeaway', 'delivery'].includes(cat);
  rows.sort((a, b) => workish
    ? (a.created_at < b.created_at ? -1 : 1)
    : (a.created_at > b.created_at ? -1 : 1));
  return rows;
}

// カテゴリのタブ (件数つき)
function renderCatTabs() {
  document.getElementById('catTabs').innerHTML = CATS.map(c => {
    const n = allOrders.filter(c.match).length;
    return `<button type="button" class="tab ${c.key === cat ? 'is-active' : ''}" data-cat="${c.key}">${c.label}<span class="tab-count">${n}</span></button>`;
  }).join('');
}

// 「さらにしぼる」タブ (件数つき。無いカテゴリでは隠す)
function renderSubTabs() {
  const subs = SUBS[cat];
  const box = document.getElementById('subTabs');
  if (!subs) { box.innerHTML = ''; box.classList.add('d-none'); return; }
  const base = allOrders.filter(CATS.find(c => c.key === cat).match);
  box.classList.remove('d-none');
  box.innerHTML = subs.map(s =>
    `<button type="button" class="tab ${s.key === sub ? 'is-active' : ''}" data-sub="${s.key}">${s.label}<span class="tab-count">${base.filter(s.match).length}</span></button>`
  ).join('');
}

// 注文を 日ごとに 分けて 見出しをつける (rows は 新しい順)
//   見出し: 「今日 12/4（木）　4件 ・ 売上 ¥4,280」 (キャンセルは 売上に 入れない)
function dayGroups(rows) {
  const WD = ['日', '月', '火', '水', '木', '金', '土'];
  const key = (o) => String(o.created_at).slice(0, 10);
  const todayKey = (() => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; })();
  const yest = new Date(); yest.setDate(yest.getDate() - 1);
  const yestKey = `${yest.getFullYear()}-${String(yest.getMonth() + 1).padStart(2, '0')}-${String(yest.getDate()).padStart(2, '0')}`;
  const groups = new Map();
  for (const o of rows) {
    const k = key(o);
    if (!groups.has(k)) groups.set(k, []);
    groups.get(k).push(o);
  }
  let html = '';
  for (const [k, list] of groups) {
    const d = new Date(k + 'T00:00:00');
    const label = `${d.getMonth() + 1}/${d.getDate()}（${WD[d.getDay()]}）`;
    const prefix = k === todayKey ? '今日 ' : k === yestKey ? '昨日 ' : '';
    const sales = list.filter(o => o.status !== 'cancelled').reduce((s, o) => s + Number(o.total_price || 0), 0);
    const cancelled = list.filter(o => o.status === 'cancelled').length;
    html += `<div class="order-group day-head">
        <span class="day-date">${prefix}${label}</span>
        <span class="day-meta">${list.length}件${cancelled ? `（キャンセル ${cancelled}件）` : ''} ・ 売上 <b>${yen(sales)}</b></span>
      </div>` + list.map(orderCard).join('');
  }
  return html;
}

function renderList() {
  const rows = currentList();
  const list = document.getElementById('orderList');
  if (!rows.length) {
    list.innerHTML = '<div class="empty card"><svg><use href="#i-trash"/></svg><p>この分類の注文はありません</p></div>';
    return;
  }
  // 完了のタブだけ 「全部削除」ボタンを出す (キャンセルは 完了タブに 入っている)
  const clearBar = (cat === 'cancelled' || cat === 'finished')
    ? `<div class="order-clear-bar"><button type="button" class="btn btn-ghost btn-sm text-danger" id="delAll">このタブの注文を全部削除（${rows.length}件）</button></div>`
    : '';
  // 「完了」「支払い済み」(履歴) は 日ごとに まとめる: 日付・件数・売上 の 見出し [Myat]
  if (cat === 'finished' || cat === 'paid') {
    list.innerHTML = clearBar + dayGroups(rows);
    return;
  }
  // 新しい注文 (未確認) を いちばん上に まとめて出す。そのあとに それ以外。
  const nw = newIds();
  const fresh = rows.filter(o => nw.has(Number(o.id)));
  const rest  = rows.filter(o => !nw.has(Number(o.id)));
  const head  = (text, cls = '') => `<div class="order-group ${cls}">${text}</div>`;
  list.innerHTML = clearBar + (fresh.length
    ? head(`新しい注文 ${fresh.length}件 <span class="caption">（カードをタップすると確認済みになります）</span>`, 'is-new')
      + fresh.map(orderCard).join('')
      + (rest.length ? head(`それ以外の注文 ${rest.length}件`) + rest.map(orderCard).join('') : '')
    : rows.map(orderCard).join(''));
}

function renderAll() {
  buildQueue();
  renderCatTabs();
  renderSubTabs();
  renderList();
  renderIncoming();   // 新しい注文の ポップアップ
}

async function loadOrders() {
  const res = await callApi('GET', '../api/orders.php?status=all');
  if (!res.success) {
    showError(document.getElementById('error'), res.error);
    return;
  }
  document.getElementById('error').classList.add('d-none');
  allOrders = res.data;
  renderAll();
  document.getElementById('updated').textContent = '最終更新 ' + new Date().toLocaleTimeString('ja-JP', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}

// admin-notify.js が新しい情報を取ってきたら、すぐに一覧を作り直す (待たずに NEW が出る)
document.addEventListener('admin:orders', (e) => {
  allOrders = e.detail.orders;
  renderAll();
});

// カテゴリを切り替え
document.getElementById('catTabs').addEventListener('click', (e) => {
  const t = e.target.closest('[data-cat]');
  if (!t) return;
  cat = t.dataset.cat;
  sub = 'all';   // カテゴリを変えたら しぼりこみは最初から
  renderAll();
});
// しぼりこみを切り替え
document.getElementById('subTabs').addEventListener('click', (e) => {
  const t = e.target.closest('[data-sub]');
  if (!t) return;
  sub = t.dataset.sub;
  renderAll();
});

// ステータスを進める / キャンセル / 削除
document.getElementById('orderList').addEventListener('click', async (e) => {
  // 全部削除 (キャンセル・完了タブだけ)
  if (e.target.id === 'delAll') {
    const rows = currentList();
    if (!rows.length) return;
    if (!confirm(`このタブの ${rows.length}件 の注文を全部 削除しますか？（元に戻せません）`)) return;
    e.target.disabled = true;
    for (const o of rows) {
      await callApi('DELETE', '../api/orders.php?id=' + o.id);
    }
    loadOrders();
    return;
  }
  // NEW のカードをタップ (ボタンでも) → 確認済み にする (見た目だけ。詳細の開閉は邪魔しない)
  const card = e.target.closest('.order-card.is-new');
  if (card && window.adminNotify) {
    window.adminNotify.ack(card.dataset.order);
    card.classList.remove('is-new');
  }
  const del = e.target.closest('button[data-del]');
  if (del) {
    if (!confirm('この注文を記録から削除しますか？（元に戻せません）')) return;
    del.disabled = true;
    const res = await callApi('DELETE', '../api/orders.php?id=' + del.dataset.del);
    if (!res.success) showError(document.getElementById('error'), res.error);
    loadOrders();
    return;
  }
  if (await handleOrderAction(e)) return;
  const b = e.target.closest('button[data-status]');
  if (!b) return;
  b.disabled = true;
  const res = await callApi('PUT', '../api/orders.php?id=' + b.dataset.id, { status: b.dataset.status });
  if (!res.success) showError(document.getElementById('error'), res.error);
  loadOrders();
});

// ---- 受付 / 調理時間 / 時間調整 / キャンセル (カードと ポップアップ 共通) [Myat] ----
// 処理したら true
async function handleOrderAction(e) {
  const prep = e.target.closest('[data-prep]');
  if (prep) {                                   // 調理時間を選ぶ
    prepPick.set(Number(prep.dataset.for), Number(prep.dataset.prep));
    renderAll(); renderIncoming();
    return true;
  }
  const acc = e.target.closest('[data-accept]');
  if (acc) {                                    // 受付する
    acc.disabled = true;
    const id = Number(acc.dataset.accept);
    const res = await callApi('PUT', '../api/orders.php?id=' + id, { status: 'confirmed', prep_minutes: pickedPrep(id) });
    if (!res.success) showError(document.getElementById('error'), res.error);
    if (window.adminNotify) window.adminNotify.ack(id);
    await loadOrders();
    return true;
  }
  const eta = e.target.closest('[data-eta]');
  if (eta) {                                    // ＋5分 / ＋10分
    eta.disabled = true;
    const res = await callApi('PUT', '../api/orders.php?id=' + eta.dataset.eta, { eta_add: Number(eta.dataset.add) });
    if (!res.success) showError(document.getElementById('error'), res.error);
    await loadOrders();
    return true;
  }
  const can = e.target.closest('[data-cancel]');
  if (can) {                                    // キャンセル (理由を選ぶ)
    openCancel(Number(can.dataset.cancel));
    return true;
  }
  return false;
}

// キャンセル理由の ダイアログ
let cancelId = null;
function openCancel(id) {
  cancelId = id;
  const o = allOrders.find(x => Number(x.id) === id);
  document.getElementById('cancelTitle').textContent = `注文 #${o ? o.order_number : id} をキャンセルしますか？`;
  document.getElementById('cancelOther').value = '';
  document.querySelectorAll('#cancelReasons input').forEach((r, i) => { r.checked = i === 0; });
  document.getElementById('cancelDlg').hidden = false;
}
function closeCancel() { document.getElementById('cancelDlg').hidden = true; cancelId = null; }
async function doCancel() {
  if (!cancelId) return;
  const picked = document.querySelector('#cancelReasons input:checked');
  const other = document.getElementById('cancelOther').value.trim();
  const reason = picked && picked.value === 'other' ? (other || 'その他') : (picked ? picked.value : '');
  const btn = document.getElementById('cancelGo');
  btn.disabled = true;
  const res = await callApi('PUT', '../api/orders.php?id=' + cancelId, { status: 'cancelled', cancel_reason: reason });
  btn.disabled = false;
  if (!res.success) { showError(document.getElementById('error'), res.error); return; }
  if (window.adminNotify) window.adminNotify.ack(cancelId);
  closeCancel();
  await loadOrders();
}

// ---- 新しい注文の ポップアップ (Uber Eats の タブレットのように) [Myat] ----
//   受付できる新規注文が あるあいだ 画面の まんなかに 出る。受付 か キャンセル するまで 10秒ごとに 音。
//   「あとで」で いったん 閉じられる (次の 新しい注文が 来たら また出る)。
const snoozed = new Set();
function incomingOrder() {
  return allOrders.filter(o => canAccept(o) && !snoozed.has(Number(o.id)))
    .sort((a, b) => (a.created_at < b.created_at ? -1 : 1))[0] || null;
}
function renderIncoming() {
  const box = document.getElementById('incoming');
  const o = incomingOrder();
  if (!o) { box.hidden = true; return; }
  const waiting = allOrders.filter(x => canAccept(x) && !snoozed.has(Number(x.id))).length;
  box.innerHTML = `
    <div class="inc-card" role="dialog" aria-modal="true" aria-labelledby="incTitle">
      <div class="inc-head">
        <span class="inc-bell">🔔</span>
        <div>
          <p class="inc-kicker">新しい注文${waiting > 1 ? `（ほかに ${waiting - 1}件）` : ''}</p>
          <h2 id="incTitle">#${esc(o.order_number)}・${esc(o.customer_name)}${o.is_guest ? '（ゲスト）' : ''}</h2>
          <p class="caption">${o.order_type === 'delivery' ? '🛵 配達' : '🏪 店頭受け取り'}・${esc(PAY_METHOD[o.payment_method] || 'カード')}・<b>${yen(o.total_price)}</b>・${agoLabel(o) || hhmm(o.created_at)}</p>
        </div>
      </div>
      <ul class="list inc-items">${bowlLines(o)}</ul>
      ${o.drinks && o.drinks.length ? `<ul class="list">${o.drinks.map(d => `<li class="caption">🥤 ${esc(d.name)} ×${d.quantity}</li>`).join('')}</ul>` : ''}
      ${o.allergy_note ? `<p class="inc-allergy">⚠ アレルギー：${esc(o.allergy_note)}</p>` : ''}
      ${o.note ? `<p class="caption">備考：${esc(o.note)}</p>` : ''}
      <p class="inc-label">調理時間</p>
      ${prepChips(o)}
      <button type="button" class="btn btn-chili btn-block inc-accept" data-accept="${o.id}">受付する（${pickedPrep(o.id)}分 → ${etaPreview(pickedPrep(o.id))} ごろ）</button>
      <div class="inc-sub">
        <button type="button" class="btn btn-ghost btn-sm" data-cancel="${o.id}">キャンセル</button>
        <button type="button" class="btn btn-ghost btn-sm" data-snooze="${o.id}">あとで</button>
      </div>
    </div>`;
  box.hidden = false;
}
const etaPreview = (min) => new Date(Date.now() + min * 60000).toLocaleTimeString('ja-JP', { hour: '2-digit', minute: '2-digit' });

document.getElementById('incoming').addEventListener('click', async (e) => {
  const sn = e.target.closest('[data-snooze]');
  if (sn) { snoozed.add(Number(sn.dataset.snooze)); renderIncoming(); return; }
  await handleOrderAction(e);
});
// 受付するまで 10秒ごとに 音 (音を ON にしていれば)
setInterval(() => {
  if (!document.getElementById('incoming').hidden && window.adminNotify && window.adminNotify.beep) window.adminNotify.beep();
}, 10000);

document.getElementById('cancelNo').addEventListener('click', closeCancel);
document.getElementById('cancelGo').addEventListener('click', doCancel);

window.addEventListener('load', () => {
  loadOrders();
  setInterval(loadOrders, 30000);   // 30秒ごとに作り直す (新しい注文は admin-notify.js が 15秒ごとに見ている)
  setInterval(renderList, 60000);   // 「◯分前」を 1分ごとに 新しくする
});
</script>

<?php include '../includes/footer.php'; ?>
