// Live (demo) data for the agents + drawing of every monitor screen.
import * as THREE from 'three';
import { makeCanvas } from './textures.js';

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

function channel(spend, roas, names) {
  return {
    spend, revenue: spend * roas, roas, cpa: R(14, 22), ctr: R(1.4, 2.6),
    history: Array.from({ length: 40 }, (_, i) => spend * roas * (0.6 + i / 80 + Math.random() * 0.08)),
    campaigns: names.map((n) => ({ name: n, roas: R(1.6, 4.4), budget: Math.round(R(80, 600)), on: Math.random() > 0.15 })),
    task: 'Analysing campaigns',
  };
}

export const state = {
  fb: channel(1840, 3.2, ['Prospecting — Broad', 'Retargeting 7d', 'Lookalike 3%', 'Advantage+ Shopping']),
  tt: channel(1260, 2.7, ['Spark Ads — UGC', 'Smart+ Catalog', 'Interest — 18-34', 'Retargeting Video']),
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
const EVENTS = {
  fb: [
    (s) => { const c = pick(s.fb.campaigns); c.budget = Math.round(c.budget * 1.2); return `Scaled "${c.name}" budget +20% (ROAS ${c.roas.toFixed(1)}x)`; },
    () => 'Launched creative test: 3 hooks × 2 audiences',
    (s) => `Paused 2 ads with CPA above target ($${(s.fb.cpa + 9).toFixed(0)})`,
    () => 'Duplicated winning ad set into new Lookalike',
    () => 'Refreshed ad copy — CTR up 0.4%',
  ],
  tt: [
    () => `Spark Ad hit ${R(28, 41).toFixed(0)}% hook rate — scaling`,
    () => 'Ad fatigue detected — rotating 4 new UGC videos',
    (s) => { const c = pick(s.tt.campaigns); c.budget = Math.round(c.budget * 1.15); return `Raised "${c.name}" budget +15%`; },
    () => 'New trending sound applied to top creative',
    () => `Lowered bid cap to $${R(9, 14).toFixed(2)}`,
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
  fb: ['Checked FB Buyer — ROAS on target, approved +20% budget', 'FB Buyer: kill losers faster, keep testing hooks', 'Approved new FB creative batch'],
  tt: ['Checked TikTok Buyer — hook rates strong, keep scaling', 'TikTok Buyer: need 5 fresh UGC videos by tomorrow', 'Approved TikTok Smart+ test'],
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
  for (const k of ['fb', 'tt']) {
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
  state.revenueHistory.push(totals().revenue);
  if (state.revenueHistory.length > 80) state.revenueHistory.shift();
}

export function totals() {
  const spend = state.fb.spend + state.tt.spend;
  const revenue = state.fb.revenue + state.tt.revenue;
  return { spend, revenue, profit: revenue - spend, roas: revenue / spend };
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
  txt(g, label, x + 10, y + 20, 13, fg + 'aa');
  txt(g, value, x + 10, y + 48, 24, fg, 'bold');
  if (sub) txt(g, sub, x + 10, y + h - 9, 11, subColor, 'bold');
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
    txt(g, 'Today', w - 14, 27, 14, '#dbe7ff', 'normal', 'right');
    const kw = (w - 50) / 4;
    kpi(g, 10, 50, kw, 66, 'Amount spent', money(s.spend), '#fff', '#1c1e21', 'pacing ✓', '#65676b');
    kpi(g, 20 + kw, 50, kw, 66, 'Purchase value', money(s.revenue), '#fff', '#1c1e21', '▲ ' + R(8, 14).toFixed(1) + '%');
    kpi(g, 30 + kw * 2, 50, kw, 66, 'ROAS', s.roas.toFixed(2) + 'x', '#fff', '#1c1e21', s.roas > 2.5 ? 'above target' : 'below target', s.roas > 2.5 ? '#16a34a' : '#dc2626');
    kpi(g, 40 + kw * 3, 50, kw, 66, 'Cost / purchase', '$' + s.cpa.toFixed(2), '#fff', '#1c1e21', 'CTR ' + s.ctr.toFixed(2) + '%', '#65676b');
    g.fillStyle = '#fff'; rr(g, 10, 126, w - 20, 92, 8); g.fill();
    line(g, s.history, 22, 136, w - 44, 72, '#1877F2', 'rgba(24,119,242,0.35)');
    s.campaigns.forEach((c, i) => {
      const y = 228 + i * 35;
      g.fillStyle = i % 2 ? '#fff' : '#f7f8fa'; g.fillRect(10, y, w - 20, 33);
      g.fillStyle = c.on ? '#1877F2' : '#bcc0c4'; rr(g, 18, y + 10, 26, 14, 7); g.fill();
      g.fillStyle = '#fff'; g.beginPath(); g.arc(c.on ? 37 : 25, y + 17, 5, 0, 7); g.fill();
      txt(g, c.name, 54, y + 22, 14, '#1c1e21', '600');
      txt(g, '$' + c.budget + '/day', w - 150, y + 22, 13, '#65676b', 'normal', 'right');
      txt(g, c.roas.toFixed(2) + 'x', w - 20, y + 22, 14, c.roas > 2.5 ? '#16a34a' : '#dc2626', 'bold', 'right');
    });
  },
  fbSide(g, w, h, t) {
    g.fillStyle = '#ffffff'; g.fillRect(0, 0, w, h);
    g.fillStyle = '#1877F2'; g.fillRect(0, 0, w, 40);
    txt(g, 'Creative performance', 14, 27, 17, '#fff', 'bold');
    const cols = 3, cw = (w - 40) / cols, ch = (h - 70) / 2;
    const hues = [210, 330, 30, 160, 260, 10];
    for (let i = 0; i < 6; i++) {
      const x = 10 + (i % cols) * (cw + 10), y = 50 + ((i / cols) | 0) * (ch + 10);
      const gr = g.createLinearGradient(x, y, x + cw, y + ch);
      gr.addColorStop(0, `hsl(${hues[i] + Math.sin(t + i) * 10},70%,55%)`);
      gr.addColorStop(1, `hsl(${hues[i] + 40},70%,30%)`);
      g.fillStyle = gr; rr(g, x, y, cw, ch - 26, 6); g.fill();
      g.fillStyle = 'rgba(255,255,255,0.85)'; g.beginPath(); g.arc(x + cw / 2, y + (ch - 26) / 2, 14, 0, 7); g.fill();
      g.fillStyle = '#111'; g.beginPath(); g.moveTo(x + cw / 2 - 4, y + (ch - 26) / 2 - 7); g.lineTo(x + cw / 2 + 7, y + (ch - 26) / 2); g.lineTo(x + cw / 2 - 4, y + (ch - 26) / 2 + 7); g.fill();
      const ctr = (1.2 + ((i * 37) % 17) / 10 + Math.sin(t * 0.2 + i) * 0.1).toFixed(2);
      txt(g, `Ad ${i + 1} · CTR ${ctr}%`, x + 4, y + ch - 8, 13, '#1c1e21', '600');
    }
  },
  ttMain(g, w, h) {
    const s = state.tt;
    g.fillStyle = '#0f0f12'; g.fillRect(0, 0, w, h);
    const gr = g.createLinearGradient(0, 0, w, 0);
    gr.addColorStop(0, '#25F4EE'); gr.addColorStop(1, '#FE2C55');
    g.fillStyle = gr; g.fillRect(0, 0, w, 4);
    txt(g, '♪ TikTok Ads Manager', 14, 32, 18, '#fff', 'bold');
    txt(g, 'LIVE', w - 14, 32, 14, '#FE2C55', 'bold', 'right');
    const kw = (w - 50) / 4;
    kpi(g, 10, 46, kw, 66, 'Cost', money(s.spend), '#1c1c22', '#ffffff', 'on pace', '#25F4EE');
    kpi(g, 20 + kw, 46, kw, 66, 'Revenue', money(s.revenue), '#1c1c22', '#ffffff', '▲ ' + R(5, 12).toFixed(1) + '%', '#25F4EE');
    kpi(g, 30 + kw * 2, 46, kw, 66, 'ROAS', s.roas.toFixed(2) + 'x', '#1c1c22', '#ffffff', s.roas > 2.2 ? 'scaling' : 'watch', s.roas > 2.2 ? '#25F4EE' : '#FE2C55');
    kpi(g, 40 + kw * 3, 46, kw, 66, 'CPA', '$' + s.cpa.toFixed(2), '#1c1c22', '#ffffff', 'CTR ' + s.ctr.toFixed(2) + '%', '#aaa');
    const bars = s.history.slice(-24);
    const max = Math.max(...bars), min = Math.min(...bars) * 0.9;
    bars.forEach((v, i) => {
      const bw = (w - 30) / bars.length, bh = ((v - min) / (max - min || 1)) * 90 + 6;
      g.fillStyle = i % 2 ? '#25F4EE' : '#FE2C55';
      g.fillRect(14 + i * bw, 220 - bh, bw - 4, bh);
    });
    s.campaigns.forEach((c, i) => {
      const y = 232 + i * 34;
      g.fillStyle = '#1c1c22'; rr(g, 10, y, w - 20, 30, 6); g.fill();
      g.fillStyle = c.on ? '#25F4EE' : '#555'; g.beginPath(); g.arc(24, y + 15, 5, 0, 7); g.fill();
      txt(g, c.name, 38, y + 20, 14, '#eee', '600');
      txt(g, '$' + c.budget + '/d', w - 110, y + 20, 13, '#999', 'normal', 'right');
      txt(g, c.roas.toFixed(2) + 'x', w - 20, y + 20, 14, c.roas > 2.2 ? '#25F4EE' : '#FE2C55', 'bold', 'right');
    });
  },
  ttSide(g, w, h, t) {
    g.fillStyle = '#0f0f12'; g.fillRect(0, 0, w, h);
    const pw = h * 0.5, px = 24, py = 16, ph = h - 32;
    g.fillStyle = '#000'; rr(g, px - 6, py - 6, pw + 12, ph + 12, 22); g.fill();
    const gr = g.createLinearGradient(0, py, 0, py + ph);
    gr.addColorStop(0, `hsl(${(t * 30) % 360},80%,55%)`); gr.addColorStop(1, `hsl(${(t * 30 + 120) % 360},80%,35%)`);
    g.fillStyle = gr; rr(g, px, py, pw, ph, 16); g.fill();
    txt(g, 'UGC #' + (((t / 6) | 0) % 9 + 1), px + 12, py + ph - 40, 15, '#fff', 'bold');
    txt(g, '♪ trending sound', px + 12, py + ph - 18, 12, '#fff');
    for (let i = 0; i < 3; i++) { g.fillStyle = 'rgba(255,255,255,0.85)'; g.beginPath(); g.arc(px + pw - 20, py + 120 + i * 46, 13, 0, 7); g.fill(); }
    g.fillStyle = 'rgba(255,255,255,0.4)'; g.fillRect(px, py + ph - 4, pw * ((t % 6) / 6), 4);
    const x0 = px + pw + 30;
    txt(g, 'Creative stats', x0, 44, 18, '#fff', 'bold');
    const stats = [['Hook rate', (30 + Math.sin(t * 0.3) * 5).toFixed(1) + '%'], ['Hold rate', (18 + Math.sin(t * 0.25) * 3).toFixed(1) + '%'],
      ['CTR', state.tt.ctr.toFixed(2) + '%'], ['Spark Ads', '6 active'], ['Status', 'Scaling ▲']];
    stats.forEach(([k, v], i) => {
      txt(g, k, x0, 90 + i * 52, 14, '#999');
      txt(g, v, x0, 114 + i * 52, 22, i % 2 ? '#25F4EE' : '#FE2C55', 'bold');
    });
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
    txt(g, 'Team overview', 14, 32, 20, '#fff', 'bold');
    txt(g, `Approvals pending: ${state.mgr.approvals}`, w - 14, 32, 14, '#f5b301', 'bold', 'right');
    const rows = [
      ['fb', 'Facebook Buyer', state.fb.roas.toFixed(2) + 'x ROAS', money(state.fb.revenue)],
      ['tt', 'TikTok Buyer', state.tt.roas.toFixed(2) + 'x ROAS', money(state.tt.revenue)],
      ['tech', 'Technician', state.tech.sites.length + ' sites up', 'avg ' + Math.round(state.tech.sites.reduce((a, s) => a + s.ms, 0) / state.tech.sites.length) + 'ms'],
    ];
    rows.forEach(([k, n, a, b], i) => {
      const y = 52 + i * 70;
      g.fillStyle = '#1b1e25'; rr(g, 10, y, w - 20, 60, 8); g.fill();
      g.fillStyle = AGENTS[k].color; g.fillRect(10, y, 6, 60);
      txt(g, n, 28, y + 26, 17, '#fff', 'bold');
      txt(g, state[k].task.slice(0, 44), 28, y + 48, 12, '#9aa0aa');
      txt(g, a, w - 20, y + 26, 16, '#4ade80', 'bold', 'right');
      txt(g, b, w - 20, y + 48, 13, '#ddd', 'normal', 'right');
    });
    txt(g, `Reviews today: ${state.mgr.reviewed}`, 14, h - 18, 14, '#9aa0aa');
  },
  ceoTV(g, w, h, t) {
    const T = totals();
    const bg = g.createLinearGradient(0, 0, w, h);
    bg.addColorStop(0, '#0b1020'); bg.addColorStop(1, '#1a0f2a');
    g.fillStyle = bg; g.fillRect(0, 0, w, h);
    txt(g, COMPANY + ' — COMPANY OVERVIEW', 30, 52, 30, '#fff', 'bold');
    txt(g, new Date().toLocaleTimeString('en-GB'), w - 30, 52, 26, '#c084fc', 'bold', 'right');
    const kw = (w - 90) / 4;
    const tiles = [['Revenue today', money(T.revenue), '#4ade80'], ['Ad spend', money(T.spend), '#60a5fa'],
      ['Profit', money(T.profit), '#facc15'], ['Blended ROAS', T.roas.toFixed(2) + 'x', '#f472b6']];
    tiles.forEach(([l, v, c], i) => {
      const x = 30 + i * (kw + 10);
      g.fillStyle = 'rgba(255,255,255,0.06)'; rr(g, x, 78, kw, 110, 14); g.fill();
      txt(g, l, x + 18, 112, 20, '#aab');
      txt(g, v, x + 18, 166, 44, c, 'bold');
    });
    g.fillStyle = 'rgba(255,255,255,0.04)'; rr(g, 30, 204, w * 0.6, h - 234, 14); g.fill();
    txt(g, 'Revenue (live)', 48, 236, 18, '#aab');
    if (state.revenueHistory.length > 2) line(g, state.revenueHistory, 50, 254, w * 0.6 - 40, h - 310, '#4ade80', 'rgba(74,222,128,0.35)');
    const fx = 50 + w * 0.6;
    txt(g, 'Team activity', fx, 236, 18, '#aab');
    state.feed.slice(0, 7).forEach((e, i) => {
      const y = 262 + i * 44;
      g.fillStyle = AGENTS[e.agent].color; g.beginPath(); g.arc(fx + 8, y + 2, 7, 0, 7); g.fill();
      txt(g, AGENTS[e.agent].short, fx + 24, y + 8, 16, '#fff', 'bold');
      txt(g, e.text.slice(0, 46), fx + 24, y + 28, 14, '#bbc');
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
