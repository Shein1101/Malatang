<?php
// admin/dashboard.php — お店のダッシュボード (owner). Owner: Lin
// 画面だけ。SQL なし。
//   ・今日の数字 + 売上の推移 + よく売れたメニュー … ../api/dashboard.php
//   ・月ごとの 売上レポート (毎日の売上 + 最近12か月) … ../api/sales.php  ← 旧「売上」ページを ここに まとめた
//   ・オーナー名 … ../api/store.php
$pageTitle = 'ダッシュボード | Chilli 鍋';
include '../includes/admin_header.php';
?>

<style>
/* ダッシュボード専用の見た目 (light のみ)。サイドバーの横 32px から 横幅いっぱい。 */
.dash-main { max-width: none; width: 100%; padding: 28px 32px 64px; }

/* 上のバー: ベル + オーナー。下に 1px の線。 */
.dash-topbar { display: flex; gap: 12px; align-items: center; margin-bottom: 22px; padding-bottom: 16px; border-bottom: 1px solid var(--line); }
.dash-userbox { display: inline-flex; align-items: center; gap: 10px; margin-left: auto; }
.dash-bell { position: relative; display: grid; place-items: center; width: 42px; height: 42px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); color: var(--ink); cursor: pointer; }
.dash-bell svg { width: 20px; height: 20px; }
.dash-ava { display: inline-flex; align-items: center; gap: 9px; }
.dash-ava .ava-badge { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 50%; background: var(--chili); color: #fff; font-weight: 700; font-size: 15px; }
.dash-ava .ava-name { font-weight: 600; font-size: 14px; }

/* ヘッダー: タイトル (28/700) + 右に操作ボタン。サブタイトルは 4px 下。 */
.dash-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; margin-bottom: 20px; }
.dash-head .h-left { margin-right: auto; }
.dash-head h1 { margin: 0; font-size: 28px; font-weight: 700; letter-spacing: -.01em; line-height: 1.2; }
.dash-head .sub { color: var(--muted); font-size: 14px; margin-top: 4px; }
.dash-head .acts { display: flex; flex-wrap: wrap; gap: 8px; }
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

/* 月ごとの 売上レポート の 見出し + 月えらび */
.rep-head { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin: 4px 0 14px; }
.rep-head h2 { font-size: 18px; font-weight: 800; margin: 0; margin-right: auto; }
.rep-head .month-pick { display: inline-flex; align-items: center; gap: 10px; }
.rep-head .month-pick b { min-width: 92px; text-align: center; }

@media (max-width: 1023px) { .kpi-grid { grid-template-columns: repeat(2, 1fr); } .dash-row { grid-template-columns: 1fr; } }
@media (max-width: 560px) { .dash-main { padding: 20px 16px 48px; } .kpi-grid { grid-template-columns: 1fr; } .dash-ava .ava-name { display: none; } }
</style>

<main class="dash-main">
  <!-- ── 上のバー: ベル + オーナー ───────────────────────────── -->
  <div class="dash-topbar">
    <div class="dash-userbox">
      <a class="dash-bell" href="orders.php" aria-label="注文一覧へ"><svg><use href="#i-bell"></use></svg></a>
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

  <!-- ── KPI カード (今日) ─────────────────────────────────── -->
  <div class="kpi-grid" id="kpiGrid">
    <div class="kpi"><div class="k-label">本日の売上</div><div class="k-value" id="kSales">—</div><div class="k-foot flat" id="kSalesFoot">読み込み中…</div></div>
    <div class="kpi"><div class="k-label">注文数</div><div class="k-value" id="kOrders">—</div><div class="k-foot flat" id="kOrdersFoot"></div></div>
    <div class="kpi"><div class="k-label">1杯あたりの平均</div><div class="k-value" id="kAvg">—</div><div class="k-foot flat">1杯あたりの平均金額</div></div>
    <div class="kpi"><div class="k-label">残りわずかな具材</div><div class="k-value low" id="kLow">—</div><div class="k-foot flat"><a href="stock.php">在庫をチェック →</a></div></div>
  </div>

  <!-- ── 売上の推移 (今日/週/月) + よく売れたメニュー ──────────── -->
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

  <!-- ── 売上レポート (月ごと) ← 旧「売上」ページ ─────────────── -->
  <div class="rep-head">
    <h2>売上レポート</h2>
    <div class="month-pick" role="group" aria-label="月をえらぶ">
      <button type="button" class="dash-btn sec" id="prevMonth" aria-label="前の月" style="height:38px;padding:0 12px">←</button>
      <b id="monthLabel">—</b>
      <button type="button" class="dash-btn sec" id="nextMonth" aria-label="次の月" style="height:38px;padding:0 12px">→</button>
    </div>
  </div>
  <div class="dash-row">
    <section class="panel">
      <div class="panel-head"><h2>毎日の売上</h2><span class="caption" id="dayNote"></span></div>
      <div class="chart-box" id="dayChart"><p class="caption">読み込み中…</p></div>
    </section>
    <section class="panel">
      <div class="panel-head"><h2>最近12か月</h2><span class="caption">棒を押すと その月へ</span></div>
      <div class="chart-box chart-box-sm" id="monthChart"></div>
    </section>
  </div>
</main>

<div class="chart-tip" id="tip" role="status" hidden></div>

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

// ===== 今日の KPI + 売上の推移 + よく売れたメニュー (api/dashboard.php) =====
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

// なめらかな面グラフ (売上の推移)。5本の目もり線 + ¥目盛り + やわらかい赤のぬりつぶし。
function drawChart(points) {
  const box = document.getElementById('chart');
  if (!points || !points.length) { box.innerHTML = '<p class="caption">データがありません</p>'; return; }
  const W = 640, H = 230, padL = 52, padR = 14, padT = 16, padB = 28;
  const max = Math.max(1, ...points.map(p => p.sales));
  const n = points.length;
  const x = (i) => padL + (n === 1 ? (W - padL - padR) / 2 : i * (W - padL - padR) / (n - 1));
  const y = (v) => H - padB - (v / max) * (H - padT - padB);
  const pts = points.map((p, i) => ({ x: x(i), y: y(p.sales) }));
  const grid = [0, .25, .5, .75, 1].map(f => {
    const v = max * f, gy = y(v).toFixed(1);
    return `<line x1="${padL}" y1="${gy}" x2="${W - padR}" y2="${gy}" stroke="var(--line)"/>
            <text x="${padL - 8}" y="${gy}" text-anchor="end" dominant-baseline="middle" font-size="10" fill="var(--muted)">${yen(Math.round(v))}</text>`;
  }).join('');
  let line = `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
  for (let i = 0; i < pts.length - 1; i++) {
    const cx = (pts[i].x + pts[i + 1].x) / 2;
    line += ` C ${cx.toFixed(1)} ${pts[i].y.toFixed(1)}, ${cx.toFixed(1)} ${pts[i + 1].y.toFixed(1)}, ${pts[i + 1].x.toFixed(1)} ${pts[i + 1].y.toFixed(1)}`;
  }
  const area = `${line} L ${pts[n - 1].x.toFixed(1)} ${H - padB} L ${pts[0].x.toFixed(1)} ${H - padB} Z`;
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

// ===== 月ごとの 売上レポート (api/sales.php) — 旧「売上」ページから =====
const WD = ['日', '月', '火', '水', '木', '金', '土'];
let month = new URLSearchParams(location.search).get('month') || null;
let lastSales = null;   // 表示中の月のデータ (レポート出力・リサイズで 使う)
const ymLabel = (ym) => { const [y, m] = ym.split('-'); return `${y}年${Number(m)}月`; };
const shiftMonth = (ym, n) => { const [y, m] = ym.split('-').map(Number); const d = new Date(y, m - 1 + n, 1); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; };
const thisMonth = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; };

// 棒グラフ (Myat の 売上ページと同じ)。points = [{ key, label, value, title, sub }]
function barChart(points, { width = 760, height = 220, onClick = null, activeKey = null, tickEvery = 1 } = {}) {
  const W = Math.max(320, Math.round(width)), H = height, padL = 52, padR = 8, padT = 12, padB = 26;
  const max = Math.max(1, ...points.map(p => p.value));
  const step = niceStep(max);
  const top = Math.ceil(max / step) * step;
  const iw = W - padL - padR, ih = H - padT - padB;
  const bw = iw / points.length;
  const barW = Math.max(3, Math.min(28, bw - Math.max(2, bw * 0.3)));
  const y = (v) => padT + ih - (v / top) * ih;
  let g = '';
  for (let v = 0; v <= top; v += step) {
    g += `<line x1="${padL}" x2="${W - padR}" y1="${y(v)}" y2="${y(v)}" class="grid${v === 0 ? ' base' : ''}"/>`;
    g += `<text x="${padL - 8}" y="${y(v) + 4}" class="axis" text-anchor="end">${v >= 10000 ? (v / 10000) + '万' : v.toLocaleString()}</text>`;
  }
  points.forEach((p, i) => {
    const cx = padL + bw * i + bw / 2, x = cx - barW / 2;
    const h = (p.value / top) * ih;
    g += `<rect class="hit" x="${padL + bw * i}" y="${padT}" width="${bw}" height="${ih}" data-i="${i}"${onClick ? ' tabindex="0"' : ''}/>`;
    if (p.value > 0) {
      const r = Math.min(4, barW / 2, h);
      const yt = padT + ih - h, yb = padT + ih;
      g += `<path class="bar${p.key === activeKey ? ' is-active' : ''}" d="M${x},${yb} V${yt + r} Q${x},${yt} ${x + r},${yt} H${x + barW - r} Q${x + barW},${yt} ${x + barW},${yt + r} V${yb} Z"/>`;
    }
    if (i % tickEvery === 0 || i === points.length - 1) {
      g += `<text x="${cx}" y="${H - 8}" class="axis${p.key === activeKey ? ' is-active' : ''}" text-anchor="middle">${esc(p.label)}</text>`;
    }
  });
  const svg = `<svg viewBox="0 0 ${W} ${H}" class="bar-svg" role="img" aria-label="棒グラフ">${g}</svg>`;
  return { svg, bind(box) {
    const tip = document.getElementById('tip');
    box.querySelectorAll('.hit').forEach(r => {
      const p = points[Number(r.dataset.i)];
      const show = () => {
        tip.innerHTML = `<b>${esc(p.title)}</b><span>${yen(p.value)}</span><span class="caption">${esc(p.sub)}</span>`;
        tip.hidden = false;
        const rect = r.getBoundingClientRect();
        tip.style.left = Math.min(window.innerWidth - tip.offsetWidth - 8, Math.max(8, rect.left + rect.width / 2 - tip.offsetWidth / 2)) + 'px';
        tip.style.top = (rect.top + window.scrollY - tip.offsetHeight - 6) + 'px';
        r.classList.add('is-hover');
      };
      const hide = () => { tip.hidden = true; r.classList.remove('is-hover'); };
      r.addEventListener('mouseenter', show); r.addEventListener('focus', show);
      r.addEventListener('mouseleave', hide); r.addEventListener('blur', hide);
      if (onClick) {
        r.addEventListener('click', () => { hide(); onClick(p); });
        r.addEventListener('keydown', (e) => { if (e.key === 'Enter') { hide(); onClick(p); } });
      }
    });
  } };
}
function niceStep(max) {
  const raw = max / 4, mag = Math.pow(10, Math.floor(Math.log10(raw)));
  const n = raw / mag;
  return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * mag;
}

// 表示中の データから 2つの棒グラフを かく (リサイズでも 呼ぶ)
function renderSalesCharts(d) {
  const dayPts = d.days.map(x => {
    const dt = new Date(x.date + 'T00:00:00');
    return { key: x.date, label: String(dt.getDate()), value: x.total,
             title: `${dt.getMonth() + 1}/${dt.getDate()}（${WD[dt.getDay()]}）`, sub: `${x.orders}件` };
  });
  const dayBox = document.getElementById('dayChart');
  const dc = barChart(dayPts, { width: dayBox.clientWidth, height: 240, tickEvery: 5 });
  dayBox.innerHTML = dc.svg; dc.bind(dayBox);

  const monPts = d.months.map(x => ({ key: x.month, label: Number(x.month.slice(5)) + '月', value: x.total, title: ymLabel(x.month), sub: `${x.orders}件` }));
  const monBox = document.getElementById('monthChart');
  const mc = barChart(monPts, { width: monBox.clientWidth, height: 220, activeKey: d.month, onClick: (p) => { month = p.key; loadSales(); } });
  monBox.innerHTML = mc.svg; mc.bind(monBox);
}

async function loadSales() {
  const res = await callApi('GET', '../api/sales.php' + (month ? '?month=' + month : ''));
  if (!res.success) { say(res.error, false); return; }
  const d = res.data;
  lastSales = d;
  month = d.month;
  history.replaceState(null, '', '?month=' + month);
  document.getElementById('monthLabel').textContent = ymLabel(month);
  document.getElementById('nextMonth').disabled = month >= thisMonth();

  const best = d.days.reduce((a, b) => (b.total > a.total ? b : a), d.days[0]);
  document.getElementById('dayNote').textContent = best && best.total
    ? `いちばん多い日：${Number(best.date.slice(8))}日（${yen(best.total)}）` : 'この月の 売上は まだありません';

  renderSalesCharts(d);
}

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

// ===== レポート出力: 表示中の月の 毎日の売上を CSV で ==================
document.getElementById('exportBtn').addEventListener('click', () => {
  if (!lastSales || !lastSales.days.some(x => x.orders)) { say('この月の売上はまだありません', false); return; }
  const head = ['日付', '注文数', '売上'];
  const csv = [head.join(',')].concat(
    lastSales.days.map(x => [x.date, x.orders, x.total].map(v => `"${String(v)}"`).join(','))
  ).join('\r\n');
  const blob = new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' });  // BOM で Excel 文字化け防止
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = `chilli-sales-${lastSales.month}.csv`;
  a.click();
  URL.revokeObjectURL(a.href);
});

// ===== 月をえらぶ ===================================================
document.getElementById('prevMonth').addEventListener('click', () => { month = shiftMonth(month || thisMonth(), -1); loadSales(); });
document.getElementById('nextMonth').addEventListener('click', () => { month = shiftMonth(month || thisMonth(), 1); loadSales(); });

// 幅が かわったら 棒グラフを かきなおす (表示中のデータから。API は 呼ばない)
let resizeT = null;
window.addEventListener('resize', () => { clearTimeout(resizeT); resizeT = setTimeout(() => { if (lastSales) renderSalesCharts(lastSales); }, 250); });

// ===== 起動 =========================================================
document.getElementById('periodSel').addEventListener('change', (e) => loadStats(e.target.value));
window.addEventListener('load', () => { loadStats('today'); loadSales(); loadShop(); });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset_url('assets/js/app.js') ?>"></script>
</body>
</html>
