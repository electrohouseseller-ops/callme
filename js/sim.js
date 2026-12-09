// Live (demo) data for the agents + drawing of every monitor screen.
import * as THREE from 'three';
import { makeCanvas } from './textures.js';
import { REAL } from './realdata.js';

export const COMPANY = 'AI AGENCY HQ';

export const AGENTS = {
  fb: { name: 'Facebook Media Buyer', short: 'FB Buyer', color: '#1877F2', role: 'Runs & scales Facebook / Instagram ads' },
  tt: { name: 'TikTok Media Buyer', short: 'TikTok Buyer', color: '#FE2C55', role: 'Runs & scales TikTok ads & Spark Ads' },
  tech: { name: 'Web Technician', short: 'Technician', color: '#22c55e', role: 'Keeps your sites fast, tracked & online' },
  mgr: { name: 'Manager', short: 'Manager', color: '#f5b301', role: 'Supervises the team, approves budgets' },
  ceo: { name: 'You — CEO', short: 'CEO', color: '#c084fc', role: 'Owner. Sees everything.' },
};

const R = (a, b) => a + Math.random() * (b - a);
const pick = (arr) => arr[(Math.random() * arr.length) | 0];
const money = (n) => '$' + Math.round(n).toLocaleString('en-US');
// currency-aware: USD as $1,234, anything else as 1,234 MAD
export const cur = (n, c = 'USD') => (c === 'USD' ? money(n) : Math.round(n).toLocaleString('en-US') + ' ' + c);
const fit = (g, s, max) => { if (g.measureText(s).width <= max) return s; while (s.length > 1 && g.measureText(s + '…').width > max) s = s.slice(0, -1); return s + '…'; };

function channel(r) {
  return { ...r, history: r.dailyRevenue, campaigns: r.campaigns.map((c) => ({ ...c })), task: 'Reviewing last 7 days' };
}

export const state = {
  fb: channel(REAL.fb),
  tt: channel(REAL.tt),
  period: REAL.period,
  tech: {
    sites: [
      { name: 'mystore.com', ms: 182, up: 99.99, ok: true },
      { name: 'landing-offer.com', ms: 240, up: 99.95, ok: true },
      { name: 'promo-shop.net', ms: 310, up: 99.90, ok: true },
      { name: 'checkout.mystore.com', ms: 150, up: 100, ok: true },
    ],
    cpu: 34, ram: 58, logs: [], task: 'Monitoring sites',
  },
  mgr: { approvals: 2, reviewed: 14, alerts: 0, task: 'Reviewing reports' },
  feed: [],
  revenueHistory: [],
};

const LOG_LINES = [
  'GET /checkout 200 142ms', 'cache HIT /products/*', 'cron: sitemap rebuilt', 'pixel: Purchase event ok',
  'CAPI: 48 events sent', 'GET / 200 96ms', 'ssl: cert valid 84 days', 'cdn: purge /assets/*',
  'db: backup snapshot ok', 'POST /api/order 201 210ms', 'lighthouse: perf 94', 'GET /landing 200 120ms',
];
for (let i = 0; i < 14; i++) state.tech.logs.push(pick(LOG_LINES));

// ---------------------------------------------------------------- events
const top = (k) => [...state[k].campaigns].sort((a, b) => b.roas - a.roas)[0];
const big = (k) => [...state[k].campaigns].sort((a, b) => b.spend - a.spend)[0];
const low = (k) => [...state[k].campaigns].sort((a, b) => a.roas - b.roas)[0];
const EVENTS = {
  fb: [
    (s) => `Best ROAS this week: "${top('fb').name}" at ${top('fb').roas.toFixed(2)}x`,
    (s) => `Biggest spender: "${big('fb').name}" — ${cur(big('fb').spend)} for ${big('fb').purchases} purchases`,
    (s) => `7-day total: ${cur(s.fb.spend)} spent → ${cur(s.fb.revenue)} in purchases (${s.fb.roas.toFixed(2)}x)`,
    (s) => `Cost per purchase this week: ${cur(s.fb.cpa)} across ${s.fb.purchases} purchases`,
    (s) => `Weakest of the top 4: "${low('fb').name}" at ${low('fb').roas.toFixed(2)}x`,
  ],
  tt: [
    (s) => `Best ROAS this week: "${top('tt').name}" at ${top('tt').roas.toFixed(2)}x`,
    (s) => `"${low('tt').name}" is at ${low('tt').roas.toFixed(2)}x ROAS — below break-even`,
    (s) => `7-day total: ${cur(s.tt.spend, 'MAD')} spent → ${cur(s.tt.revenue, 'MAD')} (${s.tt.roas.toFixed(2)}x)`,
    (s) => `Biggest spender: "${big('tt').name}" — ${cur(big('tt').spend, 'MAD')}`,
    (s) => `${s.tt.accounts[0].name}: ${s.tt.accounts[0].roas.toFixed(2)}x vs ${s.tt.accounts[1].name}: ${s.tt.accounts[1].roas.toFixed(2)}x`,
  ],
  tech: [
    (s) => { const st = pick(s.tech.sites); const old = st.ms; st.ms = Math.round(old * 0.6); return `Sped up ${st.name}: ${old}ms → ${st.ms}ms`; },
    (s) => `Renewed SSL certificate on ${pick(s.tech.sites).name}`,
    (s) => `Pixel + Conversions API verified on ${pick(s.tech.sites).name} ✓`,
    () => `Backup completed (${R(2, 9).toFixed(1)} GB)`,
    (s) => `Deployed new landing page v${(R(2, 9) | 0)}.${(R(0, 9) | 0)} on ${pick(s.tech.sites).name}`,
  ],
};
const MGR_REVIEW = {
  fb: [`Checked FB Buyer — ${REAL.fb.roas.toFixed(2)}x ROAS over 7 days`, `FB Buyer: "${REAL.fb.campaigns[0].name}" is carrying the week`, 'FB Buyer: watch the weaker campaigns closely'],
  tt: [`Checked TikTok Buyer — ${REAL.tt.roas.toFixed(2)}x ROAS over 7 days`, `TikTok Buyer: "${REAL.tt.campaigns[2].name}" is losing money (${REAL.tt.campaigns[2].roas}x)`, `TikTok Buyer: "${REAL.tt.campaigns[0].name}" is the winner`],
  tech: ['Checked Technician — all sites green', 'Technician: prioritise checkout speed', 'Approved landing page deploy'],
};

export function makeEvent(agent) {
  const text = pick(EVENTS[agent])(state);
  return pushFeed(agent, text);
}
export function managerReview(agent) {
  state.mgr.reviewed++;
  if (state.mgr.approvals > 0 && Math.random() < 0.6) state.mgr.approvals--;
  return pushFeed('mgr', pick(MGR_REVIEW[agent]));
}
export function pushFeed(agent, text) {
  const ev = { agent, text, time: new Date() };
  state.feed.unshift(ev);
  state.feed.length = Math.min(state.feed.length, 30);
  if (agent === 'fb' || agent === 'tt') state[agent].task = text;
  if (agent === 'tech') state.tech.task = text;
  if (agent === 'mgr') state.mgr.task = text;
  return ev;
}

// ---------------------------------------------------------------- ticking
export function tickData() {
  for (const k of []) { // ad numbers are a real snapshot: never randomised
    const c = state[k];
    const ds = R(2, 9);
    c.roas = Math.max(1.4, Math.min(4.8, c.roas + R(-0.04, 0.045)));
    c.spend += ds;
    c.revenue += ds * c.roas;
    c.cpa = Math.max(9, c.cpa + R(-0.3, 0.3));
    c.ctr = Math.max(0.8, c.ctr + R(-0.03, 0.03));
    c.history.push(c.revenue);
    if (c.history.length > 60) c.history.shift();
    c.campaigns.forEach((x) => { x.roas = Math.max(0.8, x.roas + R(-0.06, 0.06)); });
  }
  const t = state.tech;
  t.cpu = Math.max(8, Math.min(92, t.cpu + R(-6, 6)));
  t.ram = Math.max(30, Math.min(88, t.ram + R(-2, 2)));
  t.sites.forEach((s) => { s.ms = Math.max(80, Math.round(s.ms + R(-12, 12))); });
  t.logs.push(`[${new Date().toLocaleTimeString('en-GB')}] ${pick(LOG_LINES)}`);
  if (t.logs.length > 40) t.logs.shift();
  if (Math.random() < 0.08) state.mgr.approvals++;

}

// Facebook (USD) and TikTok (MAD) are reported separately: different currencies.
export function totals() {
  const f = state.fb, t = state.tt;
  return { fb: { spend: f.spend, revenue: f.revenue, roas: f.roas }, tt: { spend: t.spend, revenue: t.revenue, roas: t.roas } };
}

// ---------------------------------------------------------------- drawing helpers
function rr(g, x, y, w, h, r) {
  g.beginPath();
  g.moveTo(x + r, y); g.arcTo(x + w, y, x + w, y + h, r); g.arcTo(x + w, y + h, x, y + h, r);
  g.arcTo(x, y + h, x, y, r); g.arcTo(x, y, x + w, y, r); g.closePath();
}
function txt(g, s, x, y, size, color, weight = 'normal', align = 'left', font = '"Segoe UI", Arial') {
  g.font = `${weight} ${size}px ${font}`; g.fillStyle = color; g.textAlign = align; g.textBaseline = 'alphabetic';
  g.fillText(s, x, y);
}
function kpi(g, x, y, w, h, label, value, bg, fg, sub, subColor = '#16a34a') {
  g.fillStyle = bg; rr(g, x, y, w, h, 8); g.fill();
  txt(g, label, x + 10, y + 18, 12, fg + 'aa');
  g.font = 'bold 22px "Segoe UI", Arial';
  txt(g, fit(g, value, w - 16), x + 10, y + 42, 22, fg, 'bold');
  if (sub) txt(g, sub, x + 10, y + h - 6, 11, subColor, 'bold');
}
function line(g, data, x, y, w, h, color, fill) {
  const min = Math.min(...data), max = Math.max(...data) || 1, span = max - min || 1;
  g.beginPath();
  data.forEach((v, i) => {
    const px = x + (i / (data.length - 1)) * w, py = y + h - ((v - min) / span) * h;
    i ? g.lineTo(px, py) : g.moveTo(px, py);
  });
  g.strokeStyle = color; g.lineWidth = 3; g.stroke();
  if (fill) {
    g.lineTo(x + w, y + h); g.lineTo(x, y + h); g.closePath();
    const gr = g.createLinearGradient(0, y, 0, y + h);
    gr.addColorStop(0, fill); gr.addColorStop(1, 'rgba(0,0,0,0)');
    g.fillStyle = gr; g.fill();
  }
}

// ---------------------------------------------------------------- screens
const DRAW = {
  fbMain(g, w, h) {
    const s = state.fb;
    g.fillStyle = '#f0f2f5'; g.fillRect(0, 0, w, h);
    g.fillStyle = '#1877F2'; g.fillRect(0, 0, w, 40);
    txt(g, 'f', 14, 31, 30, '#fff', 'bold');
    txt(g, 'Ads Manager · Campaigns', 40, 27, 17, '#fff', 'bold');
    txt(g, 'Last 7 days', w - 14, 27, 14, '#dbe7ff', 'normal', 'right');
    const kw = (w - 50) / 4;
    kpi(g, 10, 50, kw, 66, 'Amount spent', cur(s.spend), '#fff', '#1c1e21', s.accounts.length + ' accounts', '#65676b');
    kpi(g, 20 + kw, 50, kw, 66, 'Purchase value', cur(s.revenue), '#fff', '#1c1e21', s.purchases + ' purchases');
    kpi(g, 30 + kw * 2, 50, kw, 66, 'ROAS', s.roas.toFixed(2) + 'x', '#fff', '#1c1e21', s.roas >= 2 ? 'profitable' : 'watch', s.roas >= 2 ? '#16a34a' : '#dc2626');
    kpi(g, 40 + kw * 3, 50, kw, 66, 'Cost / purchase', '$' + s.cpa.toFixed(2), '#fff', '#1c1e21', 'per purchase', '#65676b');
    g.fillStyle = '#fff'; rr(g, 10, 126, w - 20, 92, 8); g.fill();
    txt(g, 'Purchase value per day', 20, 142, 11, '#65676b');
    line(g, s.history, 22, 148, w - 44, 60, '#1877F2', 'rgba(24,119,242,0.35)');
    s.campaigns.forEach((c, i) => {
      const y = 228 + i * 35;
      g.fillStyle = i % 2 ? '#fff' : '#f7f8fa'; g.fillRect(10, y, w - 20, 33);
      g.fillStyle = c.on ? '#1877F2' : '#bcc0c4'; rr(g, 18, y + 10, 26, 14, 7); g.fill();
      g.fillStyle = '#fff'; g.beginPath(); g.arc(c.on ? 37 : 25, y + 17, 5, 0, 7); g.fill();
      g.font = '600 14px "Segoe UI", Arial';
      txt(g, fit(g, c.name, w - 280), 54, y + 22, 14, '#1c1e21', '600');
      txt(g, cur(c.spend), w - 90, y + 22, 13, '#65676b', 'normal', 'right');
      txt(g, c.roas.toFixed(2) + 'x', w - 20, y + 22, 14, c.roas >= 2 ? '#16a34a' : '#dc2626', 'bold', 'right');
    });
  },
  fbSide(g, w, h) {
    const s = state.fb;
    g.fillStyle = '#ffffff'; g.fillRect(0, 0, w, h);
    g.fillStyle = '#1877F2'; g.fillRect(0, 0, w, 40);
    txt(g, 'Ad accounts · last 7 days', 14, 27, 17, '#fff', 'bold');
    s.accounts.forEach((a, i) => {
      const y = 52 + i * 112;
      g.fillStyle = '#f0f2f5'; rr(g, 10, y, w - 20, 102, 10); g.fill();
      g.font = 'bold 17px "Segoe UI", Arial';
      txt(g, fit(g, a.name, w - 150), 24, y + 28, 17, '#1c1e21', 'bold');
      txt(g, a.roas.toFixed(2) + 'x', w - 24, y + 30, 24, a.roas >= 2 ? '#16a34a' : '#dc2626', 'bold', 'right');
      const cols = [['Spent', cur(a.spend)], ['Purchase value', cur(a.revenue)], ['Purchases', a.purchases], ['CTR', a.ctr.toFixed(2) + '%']];
      cols.forEach(([k, v], j) => {
        const x = 24 + j * ((w - 48) / 4);
        txt(g, k, x, y + 60, 12, '#65676b');
        txt(g, String(v), x, y + 84, 17, '#1c1e21', 'bold');
      });
    });
    txt(g, 'Real data · ' + state.period, 14, h - 14, 12, '#65676b');
  },
  ttMain(g, w, h) {
    const s = state.tt, C = s.currency;
    g.fillStyle = '#0f0f12'; g.fillRect(0, 0, w, h);
    const gr = g.createLinearGradient(0, 0, w, 0);
    gr.addColorStop(0, '#25F4EE'); gr.addColorStop(1, '#FE2C55');
    g.fillStyle = gr; g.fillRect(0, 0, w, 4);
    txt(g, '♪ TikTok Ads Manager', 14, 32, 18, '#fff', 'bold');
    txt(g, 'Last 7 days · ' + C, w - 14, 32, 13, '#FE2C55', 'bold', 'right');
    const kw = (w - 50) / 4;
    kpi(g, 10, 46, kw, 66, 'Cost', cur(s.spend, C), '#1c1c22', '#ffffff', s.accounts.length + ' accounts', '#aaa');
    kpi(g, 20 + kw, 46, kw, 66, 'Payments value', cur(s.revenue, C), '#1c1c22', '#ffffff', s.purchases + ' payments', '#25F4EE');
    kpi(g, 30 + kw * 2, 46, kw, 66, 'ROAS', s.roas.toFixed(2) + 'x', '#1c1c22', '#ffffff', s.roas >= 2 ? 'profitable' : 'watch', s.roas >= 2 ? '#25F4EE' : '#FE2C55');
    kpi(g, 40 + kw * 3, 46, kw, 66, 'Cost / payment', cur(s.cpa, C), '#1c1c22', '#ffffff', 'per payment', '#aaa');
    const bars = s.history, max = Math.max(...bars) || 1;
    txt(g, 'Payments value per day', 14, 132, 11, '#999');
    bars.forEach((v, i) => {
      const bw = (w - 30) / bars.length, bh = (v / max) * 80 + 2;
      g.fillStyle = i % 2 ? '#25F4EE' : '#FE2C55';
      g.fillRect(14 + i * bw, 222 - bh, bw - 6, bh);
    });
    s.campaigns.forEach((c, i) => {
      const y = 232 + i * 34;
      g.fillStyle = '#1c1c22'; rr(g, 10, y, w - 20, 30, 6); g.fill();
      g.fillStyle = c.roas >= 2 ? '#25F4EE' : '#FE2C55'; g.beginPath(); g.arc(24, y + 15, 5, 0, 7); g.fill();
      g.font = '600 14px "Segoe UI", Arial';
      txt(g, fit(g, c.name, w - 260), 38, y + 20, 14, '#eee', '600');
      txt(g, cur(c.spend, C), w - 80, y + 20, 13, '#999', 'normal', 'right');
      txt(g, c.roas.toFixed(2) + 'x', w - 20, y + 20, 14, c.roas >= 2 ? '#25F4EE' : '#FE2C55', 'bold', 'right');
    });
  },
  ttSide(g, w, h, t) {
    const s = state.tt, C = s.currency;
    g.fillStyle = '#0f0f12'; g.fillRect(0, 0, w, h);
    const pw = h * 0.42, px = 18, py = 16, ph = h - 32;
    g.fillStyle = '#000'; rr(g, px - 5, py - 5, pw + 10, ph + 10, 20); g.fill();
    const gr = g.createLinearGradient(0, py, 0, py + ph);
    gr.addColorStop(0, `hsl(${(t * 30) % 360},80%,55%)`); gr.addColorStop(1, `hsl(${(t * 30 + 120) % 360},80%,35%)`);
    g.fillStyle = gr; rr(g, px, py, pw, ph, 14); g.fill();
    g.font = 'bold 14px "Segoe UI", Arial';
    txt(g, fit(g, s.campaigns[0].name, pw - 20), px + 10, py + ph - 36, 14, '#fff', 'bold');
    txt(g, 'top campaign', px + 10, py + ph - 16, 12, '#fff');
    g.fillStyle = 'rgba(255,255,255,0.4)'; g.fillRect(px, py + ph - 4, pw * ((t % 6) / 6), 4);
    const x0 = px + pw + 22;
    txt(g, 'Ad accounts', x0, 36, 17, '#fff', 'bold');
    s.accounts.forEach((a, i) => {
      const y = 52 + i * 150;
      g.fillStyle = '#1c1c22'; rr(g, x0 - 8, y, w - x0 - 4, 140, 10); g.fill();
      g.font = 'bold 15px "Segoe UI", Arial';
      txt(g, fit(g, a.name, w - x0 - 24), x0 + 4, y + 26, 15, '#fff', 'bold');
      txt(g, a.roas.toFixed(2) + 'x ROAS', x0 + 4, y + 60, 24, a.roas >= 2 ? '#25F4EE' : '#FE2C55', 'bold');
      txt(g, 'Cost ' + cur(a.spend, C), x0 + 4, y + 88, 13, '#bbb');
      txt(g, a.purchases + ' payments · CTR ' + a.ctr.toFixed(2) + '%', x0 + 4, y + 110, 13, '#bbb');
    });
    txt(g, 'Real data · ' + state.period, x0, h - 12, 11, '#888');
  },
  techLogs(g, w, h) {
    g.fillStyle = '#05080a'; g.fillRect(0, 0, w, h);
    txt(g, 'tech@ops-server: ~/sites $ tail -f access.log', 12, 24, 14, '#7ee787', 'bold', 'left', 'Consolas, monospace');
    const lines = state.tech.logs.slice(-15);
    lines.forEach((l, i) => txt(g, l, 12, 50 + i * 21, 14, i === lines.length - 1 ? '#ffffff' : '#3fb950', 'normal', 'left', 'Consolas, monospace'));
    if ((Date.now() / 500) % 2 < 1) { g.fillStyle = '#7ee787'; g.fillRect(12, 50 + lines.length * 21 - 14, 9, 16); }
  },
  techSites(g, w, h) {
    g.fillStyle = '#0d1117'; g.fillRect(0, 0, w, h);
    txt(g, 'Sites status', 14, 30, 19, '#e6edf3', 'bold');
    txt(g, 'ALL SYSTEMS OPERATIONAL', w - 14, 30, 13, '#3fb950', 'bold', 'right');
    state.tech.sites.forEach((s, i) => {
      const y = 48 + i * 66;
      g.fillStyle = '#161b22'; rr(g, 10, y, w - 20, 58, 8); g.fill();
      g.fillStyle = s.ok ? '#3fb950' : '#f85149'; g.beginPath(); g.arc(30, y + 29, 7, 0, 7); g.fill();
      txt(g, s.name, 48, y + 26, 16, '#e6edf3', 'bold');
      txt(g, `uptime ${s.up.toFixed(2)}%`, 48, y + 47, 12, '#8b949e');
      txt(g, s.ms + ' ms', w - 20, y + 36, 20, s.ms < 250 ? '#3fb950' : '#d29922', 'bold', 'right');
      for (let k = 0; k < 30; k++) { g.fillStyle = Math.random() < 0.02 ? '#d29922' : '#238636'; g.fillRect(230 + k * 7, y + 20, 5, 20); }
    });
  },
  techServer(g, w, h) {
    const t = state.tech;
    g.fillStyle = '#0d1117'; g.fillRect(0, 0, w, h);
    txt(g, 'Server health', 14, 30, 19, '#e6edf3', 'bold');
    const gauge = (cx, cy, v, label, col) => {
      g.lineWidth = 16; g.strokeStyle = '#21262d';
      g.beginPath(); g.arc(cx, cy, 70, Math.PI * 0.75, Math.PI * 2.25); g.stroke();
      g.strokeStyle = col; g.beginPath(); g.arc(cx, cy, 70, Math.PI * 0.75, Math.PI * (0.75 + 1.5 * v / 100)); g.stroke();
      txt(g, v.toFixed(0) + '%', cx, cy + 10, 30, '#e6edf3', 'bold', 'center');
      txt(g, label, cx, cy + 50, 15, '#8b949e', 'normal', 'center');
    };
    gauge(w * 0.27, 160, t.cpu, 'CPU', '#58a6ff');
    gauge(w * 0.73, 160, t.ram, 'RAM', '#bc8cff');
    txt(g, 'Backups ✓   SSL ✓   CDN ✓   Pixel ✓', w / 2, h - 40, 16, '#3fb950', 'bold', 'center');
  },
  mgrMain(g, w, h) {
    g.fillStyle = '#111318'; g.fillRect(0, 0, w, h);
    txt(g, 'Team overview · last 7 days', 14, 32, 19, '#fff', 'bold');
    txt(g, `Approvals pending: ${state.mgr.approvals}`, w - 14, 32, 13, '#f5b301', 'bold', 'right');
    const rows = [
      ['fb', 'Facebook Buyer', state.fb.roas.toFixed(2) + 'x ROAS', cur(state.fb.spend) + ' → ' + cur(state.fb.revenue)],
      ['tt', 'TikTok Buyer', state.tt.roas.toFixed(2) + 'x ROAS', cur(state.tt.spend, 'MAD') + ' → ' + cur(state.tt.revenue, 'MAD')],
      ['tech', 'Technician (demo)', state.tech.sites.length + ' sites up', 'avg ' + Math.round(state.tech.sites.reduce((a, s) => a + s.ms, 0) / state.tech.sites.length) + 'ms'],
    ];
    rows.forEach(([k, n, a, b], i) => {
      const y = 52 + i * 70;
      g.fillStyle = '#1b1e25'; rr(g, 10, y, w - 20, 60, 8); g.fill();
      g.fillStyle = AGENTS[k].color; g.fillRect(10, y, 6, 60);
      txt(g, n, 28, y + 26, 17, '#fff', 'bold');
      g.font = '12px "Segoe UI", Arial';
      txt(g, fit(g, state[k].task, w - 260), 28, y + 48, 12, '#9aa0aa');
      txt(g, a, w - 20, y + 26, 16, '#4ade80', 'bold', 'right');
      txt(g, b, w - 20, y + 48, 13, '#ddd', 'normal', 'right');
    });
    txt(g, `Reviews today: ${state.mgr.reviewed}`, 14, h - 18, 14, '#9aa0aa');
  },
  ceoTV(g, w, h) {
    const f = state.fb, t = state.tt;
    const bg = g.createLinearGradient(0, 0, w, h);
    bg.addColorStop(0, '#0b1020'); bg.addColorStop(1, '#1a0f2a');
    g.fillStyle = bg; g.fillRect(0, 0, w, h);
    txt(g, COMPANY + ' — ADS, LAST 7 DAYS', 30, 52, 30, '#fff', 'bold');
    txt(g, new Date().toLocaleTimeString('en-GB'), w - 30, 52, 26, '#c084fc', 'bold', 'right');
    const kw = (w - 90) / 4;
    const tiles = [['Facebook purchases', cur(f.revenue), '#60a5fa', 'spent ' + cur(f.spend)], ['Facebook ROAS', f.roas.toFixed(2) + 'x', '#60a5fa', f.purchases + ' purchases'],
      ['TikTok payments', cur(t.revenue, 'MAD'), '#f472b6', 'spent ' + cur(t.spend, 'MAD')], ['TikTok ROAS', t.roas.toFixed(2) + 'x', '#f472b6', t.purchases + ' payments']];
    tiles.forEach(([l, v, c, sub], i) => {
      const x = 30 + i * (kw + 10);
      g.fillStyle = 'rgba(255,255,255,0.06)'; rr(g, x, 78, kw, 120, 14); g.fill();
      txt(g, l, x + 18, 110, 20, '#aab');
      txt(g, v, x + 18, 160, 40, c, 'bold');
      txt(g, sub, x + 18, 186, 16, '#99a');
    });
    g.fillStyle = 'rgba(255,255,255,0.04)'; rr(g, 30, 214, w * 0.6, h - 244, 14); g.fill();
    txt(g, 'Facebook purchase value per day (USD)', 48, 246, 18, '#aab');
    line(g, f.history, 50, 266, w * 0.6 - 40, h - 330, '#60a5fa', 'rgba(96,165,250,0.35)');
    REAL.days.forEach((d, i) => txt(g, d.slice(8) + '/12', 50 + (i / (REAL.days.length - 1)) * (w * 0.6 - 40), h - 46, 14, '#778', 'normal', 'center'));
    const fx = 50 + w * 0.6;
    txt(g, 'Team activity', fx, 246, 18, '#aab');
    state.feed.slice(0, 7).forEach((e, i) => {
      const y = 272 + i * 44;
      g.fillStyle = AGENTS[e.agent].color; g.beginPath(); g.arc(fx + 8, y + 2, 7, 0, 7); g.fill();
      txt(g, AGENTS[e.agent].short, fx + 24, y + 8, 16, '#fff', 'bold');
      g.font = '14px "Segoe UI", Arial';
      txt(g, fit(g, e.text, w - fx - 50), fx + 24, y + 28, 14, '#bbc');
    });
  },
};

// A screen = canvas texture that is re-drawn periodically.
export class Screen {
  constructor(kind, w = 640, h = 380) {
    this.kind = kind;
    this.canvas = makeCanvas(w, h);
    this.g = this.canvas.getContext('2d');
    this.texture = new THREE.CanvasTexture(this.canvas);
    this.texture.colorSpace = THREE.SRGBColorSpace;
    this.texture.anisotropy = 8;
    this.next = Math.random() * 0.5;
    this.draw(0);
  }
  draw(t) {
    DRAW[this.kind](this.g, this.canvas.width, this.canvas.height, t);
    this.texture.needsUpdate = true;
  }
  update(t, interval = 0.5) {
    if (t >= this.next) { this.draw(t); this.next = t + interval; }
  }
}
