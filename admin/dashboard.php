<?php
// admin/dashboard.php — お店のダッシュボード (owner). Owner: Lin
// 画面だけ。SQL なし。数字は ../api/dashboard.php、注文は ../api/orders.php、
// 営業中の切り替えは ../api/store.php。メニュー追加などは 各ページへリンク。
$pageTitle = 'ダッシュボード | Chilli 鍋';
include '../includes/admin_header.php';
?>

<style>
/* ダッシュボード専用の見た目。プロトタイプに寄せる (light のみ)。 */
/* サイドバーの横 32px から始めて、横幅いっぱいに広げる (中央寄せの箱にしない) */
.dash-main { max-width: none; width: 100%; padding: 28px 32px 64px; }

/* 上のバー: 検索 + ベル + オーナー。下に 1px の線。 */
.dash-topbar { display: flex; gap: 12px; align-items: center; margin-bottom: 22px; padding-bottom: 16px; border-bottom: 1px solid var(--line); }
.dash-search { flex: 1 1 auto; max-width: 420px; position: relative; }
.dash-search input { width: 100%; height: 44px; padding: 0 14px 0 40px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); color: var(--ink); font: var(--fs-body) var(--font); }
.dash-search svg { position: absolute; left: 12px; top: 12px; width: 20px; height: 20px; color: var(--muted); }
.dash-userbox { display: inline-flex; align-items: center; gap: 10px; margin-left: auto; }
.dash-bell { position: relative; display: grid; place-items: center; width: 42px; height: 42px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); color: var(--ink); cursor: pointer; }
.dash-bell svg { width: 20px; height: 20px; }
.dash-bell .bell-dot { position: absolute; top: 9px; right: 10px; width: 8px; height: 8px; border-radius: 50%; background: var(--chili); border: 2px solid var(--surface); }
.dash-ava { display: inline-flex; align-items: center; gap: 9px; }
.dash-ava .ava-badge { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 50%; background: var(--chili); color: #fff; font-weight: 700; font-size: 15px; }
.dash-ava .ava-name { font-weight: 600; font-size: 14px; }

/* ヘッダー: タイトル (28/700) + 右に操作ボタン。サブタイトルは 4px 下。 */
.dash-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; margin-bottom: 20px; }
.dash-head .h-left { margin-right: auto; }
.dash-head h1 { margin: 0; font-size: 28px; font-weight: 700; letter-spacing: -.01em; line-height: 1.2; }
.dash-head .sub { color: var(--muted); font-size: 14px; margin-top: 4px; }
.dash-head .acts { display: flex; flex-wrap: wrap; gap: 8px; }
/* 白い枠線ボタン (2次) と 赤いベタ塗りボタン (主) */
.dash-btn { display: inline-flex; align-items: center; height: 44px; padding: 0 16px; border-radius: 10px; font: 600 14px var(--font); cursor: pointer; white-space: nowrap; }
.dash-btn.sec { background: var(--surface); border: 1px solid var(--line); color: var(--ink); }
.dash-btn.sec:hover { border-color: var(--chili); color: var(--chili); text-decoration: none; }
.dash-btn.pri { background: #C8332B; border: 0; color: #fff; }
.dash-btn.pri:hover { background: #9E2620; color: #fff; text-decoration: none; }

.kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
.kpi { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 18px; }
.kpi .k-label { font-size: 13px; color: var(--muted); font-weight: 600; }
.kpi .k-value { font: 700 30px/1.1 var(--font-num); font-variant-numeric: lining-nums tabular-nums; margin: 8px 0 6px; color: var(--ink); }
.kpi .k-value.low { color: var(--chili); }                 /* 残りわずかな具材は 赤 */
.kpi .k-foot { font-size: 12px; font-weight: 700; }
.kpi .k-foot.up   { color: var(--green-ink); }
.kpi .k-foot.down { color: var(--chili); }
.kpi .k-foot.flat { color: var(--muted); }
.kpi .k-foot a { color: var(--chili); font-weight: 700; }

.dash-row { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-bottom: 20px; }
.panel { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 18px; }
.panel-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
.panel-head h2 { font-size: 16px; font-weight: 800; margin: 0; }
.chart-wrap { width: 100%; }
.chart-wrap svg { width: 100%; height: auto; display: block; }

.menu-mini { display: flex; gap: 12px; align-items: center; padding: 10px 0; border-top: 1px solid var(--line); }
.menu-mini:first-of-type { border-top: 0; }
.menu-mini .thumb { width: 46px; height: 46px; border-radius: 10px; object-fit: cover; background: var(--soft);
  display: grid; place-items: center; color: var(--muted); font-size: 10px; flex: 0 0 auto; }
.menu-mini .m-name { font-weight: 700; }
.menu-mini .m-sub { font-size: 12px; color: var(--muted); }
.menu-mini .m-price { margin-left: auto; font: 600 16px var(--font-num); white-space: nowrap; }

/* 注文フィルター: ひとつの灰色の入れ物。白いインジケーターが スライドする (app.js)。 */
.ord-tabs { position: relative; display: inline-flex; gap: 4px; padding: 4px; background: var(--bg); border: 1px solid var(--line); border-radius: 12px; }
.ord-tab { position: relative; z-index: 1; border: 0; background: none; padding: 7px 12px; border-radius: 9px; font: 600 13px var(--font); color: var(--muted); cursor: pointer; transition: color .15s; }
.ord-tab.is-active { color: var(--ink); }
.ord-tab .tab-count { margin-left: 5px; opacity: .7; font-weight: 500; }

.ord-table { width: 100%; border-collapse: collapse; }
.ord-table th { text-align: left; font-size: 12px; color: var(--muted); font-weight: 700; padding: 8px 10px; border-bottom: 1px solid var(--line); }
.ord-table th.o-st, .ord-table td.o-st { text-align: right; }
.ord-table td { padding: 12px 10px; border-bottom: 1px solid var(--line); font-size: 14px; vertical-align: middle; }
.ord-table .o-num { font: 600 14px var(--font-num); }
.ord-table .o-total { font: 600 15px var(--font-num); text-align: right; white-space: nowrap; }
.ord-table .o-bowl { color: var(--muted); max-width: 320px; }
/* 状態チップ: やわらかい背景 + こい文字 (色は JS の STATUS で指定) */
.ochip { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; white-space: nowrap; }

@media (max-width: 1023px) { .kpi-grid { grid-template-columns: repeat(2, 1fr); } .dash-row { grid-template-columns: 1fr; } }
@media (max-width: 560px) { .dash-main { padding: 20px 16px 48px; } .kpi-grid { grid-template-columns: 1fr; } .ord-table .o-bowl { display: none; } .dash-ava .ava-name { display: none; } }
</style>

<main class="dash-main">
  <!-- ── 上のバー: 検索 + ベル + オーナー ───────────────────────── -->
  <div class="dash-topbar">
    <div class="dash-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
      <input id="ordSearch" type="search" placeholder="注文・お客さまを検索…" autocomplete="off">
    </div>
    <div class="dash-userbox">
      <!-- ベル: 調理待ちの注文があると 赤い点が出る。押すと注文一覧へ。 -->
      <a class="dash-bell" href="orders.php" aria-label="お知らせ"><svg><use href="#i-bell"></use></svg><span class="bell-dot" id="bellDot" hidden></span></a>
      <div class="dash-ava"><span class="ava-badge" id="avaInit">店</span><span class="ava-name" id="avaName">店長</span></div>
    </div>
  </div>

  <!-- ── ヘッダー: タイトル + 操作ボタン ───────────────────────── -->
  <div class="dash-head">
    <div class="h-left">
      <h1>ダッシュボード</h1>
      <div class="sub">今日のお店のようす</div>
    </div>
    <div class="acts">
      <button id="exportBtn" class="dash-btn sec" type="button">レポート出力</button>
      <a class="dash-btn sec" href="../public/index.php" target="_blank" rel="noopener">お店のページ</a>
      <a class="dash-btn pri" href="menus.php">＋ メニューを追加</a>
    </div>
  </div>

  <p id="message"></p>

  <!-- ── KPI カード ───────────────────────────────────────── -->
  <div class="kpi-grid" id="kpiGrid">
    <div class="kpi"><div class="k-label">本日の売上</div><div class="k-value" id="kSales">—</div><div class="k-foot flat" id="kSalesFoot">読み込み中…</div></div>
    <div class="kpi"><div class="k-label">注文数</div><div class="k-value" id="kOrders">—</div><div class="k-foot flat" id="kOrdersFoot"></div></div>
    <div class="kpi"><div class="k-label">1杯あたりの平均</div><div class="k-value" id="kAvg">—</div><div class="k-foot flat">1杯あたりの平均金額</div></div>
    <div class="kpi"><div class="k-label">残りわずかな具材</div><div class="k-value low" id="kLow">—</div><div class="k-foot flat"><a href="stock.php">在庫をチェック →</a></div></div>
  </div>

  <!-- ── グラフ + メニュー ─────────────────────────────────── -->
  <div class="dash-row">
    <div class="panel">
      <div class="panel-head">
        <h2>売上の推移</h2>
        <select id="periodSel" class="form-select form-select-sm" style="width:auto">
          <option value="today">今日（時間ごと）</option>
          <option value="week">今週（7日）</option>
          <option value="month">今月（30日）</option>
        </select>
      </div>
      <div class="chart-wrap" id="chart"><p class="caption">読み込み中…</p></div>
    </div>
    <div class="panel">
      <div class="panel-head">
        <h2>よく売れたメニュー</h2>
        <a class="caption" href="menus.php">すべて見る</a>
      </div>
      <div id="topMenus"><p class="caption">読み込み中…</p></div>
    </div>
  </div>

  <!-- ── 注文一覧 ─────────────────────────────────────────── -->
  <div class="panel">
    <div class="panel-head">
      <h2>注文一覧</h2>
      <div class="ord-tabs" id="ordTabs"></div>
    </div>
    <div style="overflow-x:auto">
      <table class="ord-table">
        <thead>
          <tr><th>注文</th><th>お客さま</th><th class="o-bowl">ボウル</th><th>時間</th><th style="text-align:right">合計</th><th class="o-st">状態</th></tr>
        </thead>
        <tbody id="ordBody"><tr><td colspan="6" class="caption">読み込み中…</td></tr></tbody>
      </table>
    </div>
  </div>
</main>

<script>
// ===== 小さな道具 ====================================================
function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c])); }
const yen = (n) => '¥' + Number(n || 0).toLocaleString('ja-JP');
function say(text, ok) {
  if (window.showToast) window.showToast(text, !ok);
  const m = document.getElementById('message');
  m.className = ok ? 'text-success' : 'text-danger';
  m.textContent = text;
}

// 前日とくらべて (売上は %、注文数は 件)
function deltaPct(cur, prev) {
  if (prev <= 0) return { txt: cur > 0 ? '前日は売上なし' : '前日と同じ', cls: 'flat' };
  const p = Math.round((cur - prev) / prev * 100);
  if (p > 0) return { txt: `▲ ${p}% 前日比`, cls: 'up' };
  if (p < 0) return { txt: `▼ ${Math.abs(p)}% 前日比`, cls: 'down' };
  return { txt: '前日と同じ', cls: 'flat' };
}
function deltaNum(cur, prev, unit) {
  const d = cur - prev;
  if (d > 0) return { txt: `▲ ${d}${unit} 前日比`, cls: 'up' };
  if (d < 0) return { txt: `▼ ${Math.abs(d)}${unit} 前日比`, cls: 'down' };
  return { txt: '前日と同じ', cls: 'flat' };
}
function setFoot(id, d) { const el = document.getElementById(id); el.className = 'k-foot ' + d.cls; el.textContent = d.txt; }

// ===== KPI + グラフ + メニュー (api/dashboard.php) ===================
async function loadStats(period) {
  const res = await callApi('GET', `../api/dashboard.php?period=${period || 'today'}`);
  if (!res.success) { say(res.error, false); return; }
  const d = res.data;

  document.getElementById('kSales').textContent  = yen(d.today.sales);
  document.getElementById('kOrders').textContent = d.today.orders + ' 件';
  document.getElementById('kAvg').textContent    = yen(d.today.avg_bowl);
  document.getElementById('kLow').textContent    = d.low_stock.count + ' 品';
  setFoot('kSalesFoot', deltaPct(d.today.sales, d.yesterday.sales));
  setFoot('kOrdersFoot', deltaNum(d.today.orders, d.yesterday.orders, ' 件'));

  drawChart(d.series.points);
  drawTopMenus(d.top_menus);
}

// なめらかな面グラフを SVG で描く (ライブラリなし)。
// 横に 5本の目もり線 + 左に ¥目盛り、下に やわらかい赤のぬりつぶし。
function drawChart(points) {
  const box = document.getElementById('chart');
  if (!points || !points.length) { box.innerHTML = '<p class="caption">データがありません</p>'; return; }
  const W = 640, H = 230, padL = 52, padR = 14, padT = 16, padB = 28;
  const max = Math.max(1, ...points.map(p => p.sales));   // データが 0 でも 最低 1 の目盛り
  const n = points.length;
  const x = (i) => padL + (n === 1 ? (W - padL - padR) / 2 : i * (W - padL - padR) / (n - 1));
  const y = (v) => H - padB - (v / max) * (H - padT - padB);
  const pts = points.map((p, i) => ({ x: x(i), y: y(p.sales) }));

  // 5本の横線 (0,25,50,75,100%) と 左の ¥ラベル
  const grid = [0, .25, .5, .75, 1].map(f => {
    const v = max * f, gy = y(v).toFixed(1);
    return `<line x1="${padL}" y1="${gy}" x2="${W - padR}" y2="${gy}" stroke="var(--line)"/>
            <text x="${padL - 8}" y="${gy}" text-anchor="end" dominant-baseline="middle" font-size="10" fill="var(--muted)">${yen(Math.round(v))}</text>`;
  }).join('');

  // 水平な接線のなめらかカーブ (C で中点を制御点に)
  let line = `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
  for (let i = 0; i < pts.length - 1; i++) {
    const cx = (pts[i].x + pts[i + 1].x) / 2;
    line += ` C ${cx.toFixed(1)} ${pts[i].y.toFixed(1)}, ${cx.toFixed(1)} ${pts[i + 1].y.toFixed(1)}, ${pts[i + 1].x.toFixed(1)} ${pts[i + 1].y.toFixed(1)}`;
  }
  const area = `${line} L ${pts[n - 1].x.toFixed(1)} ${H - padB} L ${pts[0].x.toFixed(1)} ${H - padB} Z`;

  // x ラベル: 今日 (時間ごと 約13点) は 2時間おき、週/月は 間引いて。最後は必ず出す。
  const step = Math.max(1, Math.round(n / 7));
  const xlabels = points.map((p, i) => (i % step === 0 || i === n - 1)
    ? `<text x="${x(i).toFixed(1)}" y="${H - 8}" text-anchor="middle" font-size="10" fill="var(--muted)">${esc(p.label)}</text>` : '').join('');

  box.innerHTML = `
    <svg viewBox="0 0 ${W} ${H}" role="img" aria-label="売上グラフ">
      <defs><linearGradient id="dashFill" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#C8332B" stop-opacity="0.18"/>
        <stop offset="1" stop-color="#C8332B" stop-opacity="0"/>
      </linearGradient></defs>
      ${grid}
      <path d="${area}" fill="url(#dashFill)"/>
      <path d="${line}" fill="none" stroke="#C8332B" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
      ${xlabels}
    </svg>`;
}

function drawTopMenus(list) {
  const box = document.getElementById('topMenus');
  if (!list || !list.length) { box.innerHTML = '<p class="caption">今日の販売はまだありません</p>'; return; }
  box.innerHTML = list.slice(0, 4).map(m => `
    <div class="menu-mini">
      ${m.image_url ? `<img class="thumb" src="${esc(m.image_url)}" alt="">` : '<span class="thumb">なし</span>'}
      <div><div class="m-name">${esc(m.name)}</div><div class="m-sub">今日 ${m.sold} 杯</div></div>
      <div class="m-price">${m.price != null ? yen(m.price) : '—'}</div>
    </div>`).join('');
}

// ===== 注文一覧 (api/orders.php) =====================================
// 状態ごとの チップ色 (やわらかい背景 bg + こい文字 fg) — プロトタイプの配色
const STATUS = {
  pending:   { label: '調理待ち',     bg: '#FCEFD9', fg: '#8A5300' },
  confirmed: { label: '受付済',       bg: '#FBE3E0', fg: '#9E2620' },
  preparing: { label: '調理中',       bg: '#FCEFD9', fg: '#8A5300' },
  ready:     { label: '出来上がり',   bg: '#E2F0E0', fg: '#2F6B2B' },
  completed: { label: '受け渡し完了', bg: '#EEEAE6', fg: '#4F4842' },
  cancelled: { label: 'キャンセル',   bg: '#EEEAE6', fg: '#4F4842' },
};
const TABS = [
  { key: 'all',       label: 'すべて',     match: () => true },
  { key: 'pending',   label: '調理待ち',   match: o => o.status === 'pending' },
  { key: 'ready',     label: '出来上がり', match: o => o.status === 'ready' },
  { key: 'completed', label: '完了',       match: o => o.status === 'completed' },
];
let allOrders = [];
let curTab = 'all';
let curSearch = '';

// ボウルを短い1行にする: メニュー · 辛さ · 具材(先頭いくつか)
function bowlSummary(o) {
  if (!o.bowls || !o.bowls.length) return (o.drinks && o.drinks.length) ? 'ドリンクのみ' : '—';
  const b = o.bowls[0];
  const added = (b.items || []).filter(it => it.action === 'added').map(it => it.ingredient_name);
  let parts = [b.menu_name];
  if (b.spice_name) parts.push(b.spice_name);
  if (added.length) parts.push(added.slice(0, 3).join('、') + (added.length > 3 ? '…' : ''));
  let s = parts.join(' · ');
  if (o.bowls.length > 1) s += ` 他${o.bowls.length - 1}杯`;
  return s;
}

function renderTabs() {
  document.getElementById('ordTabs').innerHTML = TABS.map(t => {
    const n = allOrders.filter(t.match).length;
    return `<button type="button" class="ord-tab${curTab === t.key ? ' is-active' : ''}" data-tab="${t.key}">${t.label}<span class="tab-count">${n}</span></button>`;
  }).join('');
}

function renderOrders() {
  const tab = TABS.find(t => t.key === curTab) || TABS[0];
  const word = curSearch.trim();
  let rows = allOrders.filter(tab.match);
  if (word) rows = rows.filter(o =>
    (o.customer_name || '').includes(word) || bowlSummary(o).includes(word) || (o.order_number || '').includes(word));

  const body = document.getElementById('ordBody');
  if (!rows.length) { body.innerHTML = '<tr><td colspan="6" class="caption">該当する注文はありません</td></tr>'; return; }
  body.innerHTML = rows.slice(0, 30).map(o => {
    const st = STATUS[o.status] || { label: o.status, bg: '#EEEAE6', fg: '#4F4842' };
    const time = String(o.created_at || '').slice(11, 16);
    return `<tr>
      <td class="o-num">${esc(o.order_number || ('#' + o.id))}</td>
      <td>${esc(o.customer_name || 'ゲスト')}</td>
      <td class="o-bowl">${esc(bowlSummary(o))}</td>
      <td>${esc(time)}</td>
      <td class="o-total">${yen(o.total_price)}</td>
      <td class="o-st"><span class="ochip" style="background:${st.bg};color:${st.fg}">${esc(st.label)}</span></td>
    </tr>`;
  }).join('');
}

async function loadOrders() {
  const res = await callApi('GET', '../api/orders.php?status=all');
  if (!res.success) { say(res.error, false); return; }
  allOrders = res.data || [];
  renderTabs();
  renderOrders();
  // 調理待ちの注文があれば ベルに赤い点を出す
  const pending = allOrders.filter(o => o.status === 'pending').length;
  document.getElementById('bellDot').hidden = pending === 0;
}

document.getElementById('ordTabs').addEventListener('click', (e) => {
  const b = e.target.closest('button[data-tab]');
  if (!b) return;
  curTab = b.dataset.tab; renderTabs(); renderOrders();
});
document.getElementById('ordSearch').addEventListener('input', (e) => { curSearch = e.target.value; renderOrders(); });

// ===== オーナー表示 (api/store.php の店名) ===========================
// 営業中/準備中 の切り替えは サイドバー下のカード (admin_header.php) に移した。
async function loadShop() {
  const res = await callApi('GET', '../api/store.php');
  if (res.success && res.data.store && res.data.store.store_name) {
    const name = res.data.store.store_name;
    document.getElementById('avaName').textContent = name;
    document.getElementById('avaInit').textContent = [...name][0] || '店';
  }
}

// ===== レポート出力: 今日の注文を CSV で (画面にある注文から作る) ======
document.getElementById('exportBtn').addEventListener('click', () => {
  const today = new Date().toISOString().slice(0, 10);
  const rows = allOrders.filter(o => String(o.created_at || '').slice(0, 10) === today);
  if (!rows.length) { say('今日の注文はまだありません', false); return; }
  const head = ['注文番号', 'お客さま', '合計', '状態', '日時'];
  const csv = [head.join(',')].concat(rows.map(o => [
    o.order_number || ('#' + o.id),
    (o.customer_name || 'ゲスト').replace(/[",\n]/g, ' '),
    o.total_price,
    (STATUS[o.status] || {}).label || o.status,
    o.created_at,
  ].map(v => `"${String(v)}"`).join(','))).join('\r\n');
  const blob = new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' });  // BOM で Excel 文字化け防止
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = `chilli-orders-${today}.csv`;
  a.click();
  URL.revokeObjectURL(a.href);
});

// ===== 起動 =========================================================
document.getElementById('periodSel').addEventListener('change', (e) => loadStats(e.target.value));
window.addEventListener('load', () => { loadStats('today'); loadOrders(); loadShop(); });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset_url('assets/js/app.js') ?>"></script>
</body>
</html>
