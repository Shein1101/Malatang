<?php
// admin/sales.php — 売上 (月ごと). Owner: Myat
// 画面だけ。SQL なし。データは ../api/sales.php
//   ・月をえらぶ (← 今月 →)
//   ・合計 / 注文数 / 平均 / キャンセル (前の月と くらべる)
//   ・その月の 毎日の 売上 (棒グラフ、ホバーで 金額) + 表
//   ・最近 12か月 (棒を押すと その月へ)
//   ・支払い方法ごと / よく売れたメニュー / ドリンク
// 売上 = 支払い済みで キャンセルでない 注文 (代金引換は 受け渡し完了のとき 支払い済み)
$pageTitle = '売上 | Chilli 鍋 管理';
include '../includes/admin_header.php';
?>

<main class="container page sales-page">
  <div class="section-head">
    <h1 class="heading">売上</h1>
    <div class="month-pick" role="group" aria-label="月をえらぶ">
      <button type="button" class="btn btn-outline btn-sm" id="prevMonth" aria-label="前の月">←</button>
      <b id="monthLabel">—</b>
      <button type="button" class="btn btn-outline btn-sm" id="nextMonth" aria-label="次の月">→</button>
    </div>
  </div>

  <p id="error" class="field-error d-none"></p>

  <!-- 数字 (stat tiles) -->
  <section class="sales-kpis" id="kpis" aria-label="今月の数字"></section>

  <!-- 毎日の売上 -->
  <section class="card card-body sales-chart">
    <div class="chart-head">
      <h2 class="h6 m-0">毎日の売上</h2>
      <span class="caption" id="dayNote"></span>
    </div>
    <div class="chart-box" id="dayChart"></div>
    <details class="chart-table">
      <summary>表で見る</summary>
      <div id="dayTable"></div>
    </details>
  </section>

  <div class="sales-grid">
    <!-- 最近 12か月 -->
    <section class="card card-body sales-chart">
      <div class="chart-head">
        <h2 class="h6 m-0">最近 12か月</h2>
        <span class="caption">棒を押すと その月を見られます</span>
      </div>
      <div class="chart-box chart-box-sm" id="monthChart"></div>
    </section>

    <!-- 支払い方法 / メニュー -->
    <section class="card card-body">
      <h2 class="h6">支払い方法ごと</h2>
      <div id="payTable"></div>
      <h2 class="h6 mt-4">よく売れたメニュー</h2>
      <div id="topTable"></div>
    </section>
  </div>
</main>

<div class="chart-tip" id="tip" role="status" hidden></div>

<script>
const PAY = { mock_card: 'カード', paypay: 'PayPay', cod: '代金引換' };
const WD = ['日', '月', '火', '水', '木', '金', '土'];
let month = new URLSearchParams(location.search).get('month') || null;

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
}
const ymLabel = (ym) => { const [y, m] = ym.split('-'); return `${y}年${Number(m)}月`; };
const shiftMonth = (ym, n) => { const [y, m] = ym.split('-').map(Number); const d = new Date(y, m - 1 + n, 1); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; };
const thisMonth = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; };

// ---- 数字の タイル (前の月と くらべる) ----
function kpis(d, prev) {
  const diff = (now, before) => {
    if (!before) return now ? '<span class="kpi-diff">前月 なし</span>' : '';
    const p = Math.round((now - before) / before * 100);
    return `<span class="kpi-diff ${p >= 0 ? 'is-up' : 'is-down'}">${p >= 0 ? '▲' : '▼'} ${Math.abs(p)}%（前月比）</span>`;
  };
  return `
    <div class="kpi kpi-main"><span class="kpi-label">売上合計</span><b class="kpi-num">${yen(d.total)}</b>${diff(d.total, prev ? prev.total : 0)}</div>
    <div class="kpi"><span class="kpi-label">注文数</span><b class="kpi-num">${d.orders}<small>件</small></b>${diff(d.orders, prev ? prev.orders : 0)}</div>
    <div class="kpi"><span class="kpi-label">平均（1注文）</span><b class="kpi-num">${yen(d.avg)}</b></div>
    <div class="kpi"><span class="kpi-label">キャンセル</span><b class="kpi-num">${d.cancelled}<small>件</small></b><span class="kpi-diff">${d.cancelled ? yen(d.cancelled_amount) + ' 分' : ''}</span></div>`;
}

// ---- 棒グラフ (1つの系列 = 1色)。points = [{ key, label, sub, value, title }] ----
//   細い棒・上の角だけ丸く (4px)・下は ベースラインに つける・棒のあいだ 2px 以上・グリッドは うすく
function barChart(points, { width = 760, height = 220, onClick = null, activeKey = null, tickEvery = 1 } = {}) {
  // W = カードの 幅に あわせる (文字が 小さくならない)
  const W = Math.max(320, Math.round(width)), H = height, padL = 52, padR = 8, padT = 12, padB = 26;
  const max = Math.max(1, ...points.map(p => p.value));
  const step = niceStep(max);
  const top = Math.ceil(max / step) * step;
  const iw = W - padL - padR, ih = H - padT - padB;
  const bw = iw / points.length;
  const barW = Math.max(3, Math.min(28, bw - Math.max(2, bw * 0.3)));
  const y = (v) => padT + ih - (v / top) * ih;
  let g = '';
  for (let v = 0; v <= top; v += step) {   // うすい グリッド + 左の 数字
    g += `<line x1="${padL}" x2="${W - padR}" y1="${y(v)}" y2="${y(v)}" class="grid${v === 0 ? ' base' : ''}"/>`;
    g += `<text x="${padL - 8}" y="${y(v) + 4}" class="axis" text-anchor="end">${v >= 10000 ? (v / 10000) + '万' : v.toLocaleString()}</text>`;
  }
  points.forEach((p, i) => {
    const cx = padL + bw * i + bw / 2, x = cx - barW / 2;
    const h = (p.value / top) * ih;
    // 当たり判定は 棒より 大きく (列 全体)。棒より 先に かくので ホバーの色は 棒の うしろ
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
      const show = (ev) => {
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

async function load() {
  const res = await callApi('GET', '../api/sales.php' + (month ? '?month=' + month : ''));
  if (!res.success) { showError(document.getElementById('error'), res.error); return; }
  document.getElementById('error').classList.add('d-none');
  const d = res.data;
  month = d.month;
  history.replaceState(null, '', '?month=' + month);
  document.getElementById('monthLabel').textContent = ymLabel(month);
  document.getElementById('nextMonth').disabled = month >= thisMonth();

  const prev = d.months.length >= 2 ? d.months[d.months.length - 2] : null;
  document.getElementById('kpis').innerHTML = kpis(d, prev);

  // 毎日
  const best = d.days.reduce((a, b) => (b.total > a.total ? b : a), d.days[0]);
  document.getElementById('dayNote').textContent = best && best.total ? `いちばん多い日：${Number(best.date.slice(8))}日（${yen(best.total)}）` : 'この月の 売上は まだありません';
  const dayPts = d.days.map(x => {
    const dt = new Date(x.date + 'T00:00:00');
    return { key: x.date, label: String(dt.getDate()), value: x.total,
             title: `${dt.getMonth() + 1}/${dt.getDate()}（${WD[dt.getDay()]}）`, sub: `${x.orders}件` };
  });
  const dayBox = document.getElementById('dayChart');
  const dc = barChart(dayPts, { width: dayBox.clientWidth, height: 240, tickEvery: 5 });
  dayBox.innerHTML = dc.svg; dc.bind(dayBox);
  document.getElementById('dayTable').innerHTML = `<table class="table table-sm"><thead><tr><th>日</th><th class="text-end">注文</th><th class="text-end">売上</th></tr></thead><tbody>${
    d.days.filter(x => x.orders).map(x => `<tr><td>${dayPts.find(p => p.key === x.date).title}</td><td class="text-end">${x.orders}件</td><td class="text-end">${yen(x.total)}</td></tr>`).join('')
    || '<tr><td colspan="3" class="muted">売上なし</td></tr>'}</tbody></table>`;

  // 12か月 (押すと その月へ)
  const monPts = d.months.map(x => ({ key: x.month, label: Number(x.month.slice(5)) + '月', value: x.total, title: ymLabel(x.month), sub: `${x.orders}件` }));
  const monBox = document.getElementById('monthChart');
  const mc = barChart(monPts, { width: monBox.clientWidth, height: 220, activeKey: month, onClick: (p) => { month = p.key; load(); } });
  monBox.innerHTML = mc.svg; mc.bind(monBox);

  // 支払い方法
  document.getElementById('payTable').innerHTML = d.by_payment.length
    ? `<table class="table table-sm"><tbody>${d.by_payment.map(p => `<tr><td>${esc(PAY[p.method] || p.method)}</td><td class="text-end">${p.orders}件</td><td class="text-end"><b>${yen(p.total)}</b></td></tr>`).join('')}
       <tr><td class="muted">うち ドリンク</td><td></td><td class="text-end muted">${yen(d.drinks_total)}</td></tr></tbody></table>`
    : '<p class="caption">まだありません</p>';
  // メニュー
  document.getElementById('topTable').innerHTML = d.top_menus.length
    ? `<ol class="top-menus">${d.top_menus.map(t => `<li><span>${esc(t.name)}</span><span class="caption">${t.qty}杯</span><b>${yen(t.total)}</b></li>`).join('')}</ol>`
    : '<p class="caption">まだありません</p>';
}

document.getElementById('prevMonth').addEventListener('click', () => { month = shiftMonth(month || thisMonth(), -1); load(); });
document.getElementById('nextMonth').addEventListener('click', () => { month = shiftMonth(month || thisMonth(), 1); load(); });
window.addEventListener('load', load);
let resizeT = null;
window.addEventListener('resize', () => { clearTimeout(resizeT); resizeT = setTimeout(load, 250); });   // 幅が かわったら グラフを かきなおす
</script>

<?php include '../includes/footer.php'; ?>
