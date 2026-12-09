import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { PointerLockControls } from 'three/addons/controls/PointerLockControls.js';
import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/addons/postprocessing/UnrealBloomPass.js';
import { OutputPass } from 'three/addons/postprocessing/OutputPass.js';
import { CSS2DRenderer, CSS2DObject } from 'three/addons/renderers/CSS2DRenderer.js';
import { buildWorld, H, ROOM } from './world.js';
import { Person } from './people.js';
import { AGENTS, COMPANY, state, tickData, makeEvent, managerReview, pushFeed, cur } from './sim.js';

const params = new URLSearchParams(location.search);
const isMobile = matchMedia('(pointer: coarse)').matches;
let quality = params.get('q') || (isMobile ? 'low' : 'high');
const SPEED = Math.min(20, Math.max(0.1, +params.get('speed') || 1)); // ?speed=3 fast-forwards the office

// ------------------------------------------------------------------ renderer
let renderer;
try {
  renderer = new THREE.WebGLRenderer({ antialias: false, powerPreference: 'high-performance' });
} catch (e) {
  document.querySelector('#loading p').textContent =
    '3D graphics (WebGL) are turned off or unavailable on this device. Turn on hardware acceleration in your browser settings, or open this page on a computer or recent phone.';
  document.querySelector('#loading .spin').style.display = 'none';
  throw e;
}
renderer.setPixelRatio(Math.min(devicePixelRatio, quality === 'high' ? 2 : 1));
renderer.setSize(innerWidth, innerHeight);
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.PCFSoftShadowMap;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1;
document.getElementById('app').appendChild(renderer.domElement);

const labelRenderer = new CSS2DRenderer();
labelRenderer.setSize(innerWidth, innerHeight);
labelRenderer.domElement.className = 'labels';
document.getElementById('app').appendChild(labelRenderer.domElement);

const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(50, innerWidth / innerHeight, 0.05, 4000);
camera.position.set(-4, 17, 27);

const controls = new OrbitControls(camera, labelRenderer.domElement);
controls.enableDamping = true;
controls.dampingFactor = 0.07;
controls.target.set(0, 0, -2);
controls.maxPolarAngle = Math.PI * 0.495;
controls.minDistance = 0.6;
controls.maxDistance = 140;

// ------------------------------------------------------------------ world + lights
const W = buildWorld(scene);

const sun = new THREE.DirectionalLight('#ffd2a0', 3);
sun.castShadow = true;
sun.shadow.mapSize.set(quality === 'high' ? 4096 : 1024, quality === 'high' ? 4096 : 1024);
Object.assign(sun.shadow.camera, { left: -30, right: 30, top: 30, bottom: -30, near: 1, far: 220 });
sun.shadow.bias = -0.0004;
sun.shadow.normalBias = 0.03;
sun.shadow.radius = 3;
scene.add(sun, sun.target);
const hemi = new THREE.HemisphereLight('#ffd9b0', '#2a2030', 0.5);
scene.add(hemi);

// environment map generated from the sky
const pmrem = new THREE.PMREMGenerator(renderer);
const envScene = new THREE.Scene();
envScene.add(new THREE.Mesh(W.sky.mesh.geometry, W.sky.mesh.material));
let envRT = null;

const TIMES = {
  sunset: {
    top: '#1d2b5c', horizon: '#ff9a5a', bottom: '#3b2a38', sunColor: '#ffb070', sunDir: [0.5, 0.15, -0.85],
    sun: 3.4, sunLight: '#ffc890', hemi: 0.6, hemiSky: '#ffcfa0', env: 0.7, exposure: 1.05, city: 0.9, ground: 1.0,
    interior: 7, fog: '#c87a6a', fogD: 0.0012, stars: 0, clouds: 1, strips: 1.4,
  },
  day: {
    top: '#2a66c9', horizon: '#cfe4ff', bottom: '#8c9fb5', sunColor: '#fff4e0', sunDir: [0.35, 0.75, -0.55],
    sun: 4.2, sunLight: '#fff6ea', hemi: 0.8, hemiSky: '#cfe4ff', env: 0.9, exposure: 0.85, city: 0.15, ground: 0.1,
    interior: 2.5, fog: '#b9cde4', fogD: 0.0009, stars: 0, clouds: 0.8, strips: 0.8,
  },
  night: {
    top: '#02040c', horizon: '#1b2448', bottom: '#070810', sunColor: '#9fb4ff', sunDir: [-0.35, 0.55, -0.75],
    sun: 0.35, sunLight: '#9fb4ff', hemi: 0.12, hemiSky: '#3a4a80', env: 0.25, exposure: 1.15, city: 2.3, ground: 2.2,
    interior: 14, fog: '#141a33', fogD: 0.0013, stars: 1, clouds: 0.25, strips: 2,
  },
};
let timeName = params.get('time') || 'sunset';

function applyTime(name) {
  timeName = name;
  const T = TIMES[name];
  const u = W.sky.uniforms;
  u.top.value.set(T.top); u.horizon.value.set(T.horizon); u.bottom.value.set(T.bottom);
  u.sunColor.value.set(T.sunColor);
  u.sunDir.value.set(...T.sunDir).normalize();
  u.stars.value = T.stars; u.clouds.value = T.clouds;
  sun.color.set(T.sunLight); sun.intensity = T.sun;
  sun.position.copy(u.sunDir.value).multiplyScalar(90);
  sun.target.position.set(0, 0, 0);
  hemi.intensity = T.hemi; hemi.color.set(T.hemiSky);
  scene.fog = new THREE.FogExp2(T.fog, T.fogD);
  W.city.cityMat.emissiveIntensity = T.city;
  W.city.groundMat.emissiveIntensity = T.ground;
  W.interiorLights.forEach((l) => (l.intensity = T.interior));
  W.ceiling.children.forEach((c) => { if (c.material.emissiveIntensity !== undefined && c.material.emissive) c.material.emissiveIntensity = T.strips; });
  W.dust.material.opacity = name === 'night' ? 0.1 : 0.3;
  renderer.toneMappingExposure = T.exposure;
  if (envRT) envRT.dispose();
  envRT = pmrem.fromScene(envScene, 0.04, 0.1, 3000);
  scene.environment = envRT.texture;
  scene.environmentIntensity = T.env;
  document.querySelectorAll('[data-time]').forEach((b) => b.classList.toggle('on', b.dataset.time === name));
}

// ------------------------------------------------------------------ post-processing
const rt = new THREE.WebGLRenderTarget(innerWidth, innerHeight, { type: THREE.HalfFloatType, samples: 4 });
const composer = new EffectComposer(renderer, rt);
composer.addPass(new RenderPass(scene, camera));
const bloom = new UnrealBloomPass(new THREE.Vector2(innerWidth, innerHeight), 0.38, 0.55, 0.9);
composer.addPass(bloom);
composer.addPass(new OutputPass());

function setQuality(q) {
  quality = q;
  renderer.setPixelRatio(Math.min(devicePixelRatio, q === 'high' ? 2 : 1));
  composer.setPixelRatio(renderer.getPixelRatio());
  bloom.enabled = q !== 'low';
  const s = q === 'high' ? 4096 : 1024;
  sun.shadow.mapSize.set(s, s);
  if (sun.shadow.map) { sun.shadow.map.dispose(); sun.shadow.map = null; }
  document.querySelectorAll('[data-q]').forEach((b) => b.classList.toggle('on', b.dataset.q === q));
}

// ------------------------------------------------------------------ people
const people = {};
function label(id, obj, y) {
  const a = AGENTS[id];
  const el = document.createElement('div');
  el.className = 'tag';
  el.innerHTML = `<span class="dot" style="background:${a.color}"></span><b>${a.short}</b><span class="st" data-st="${id}">working</span>`;
  el.addEventListener('pointerdown', (e) => { e.stopPropagation(); select(id, true); });
  const o = new CSS2DObject(el);
  o.position.set(0, y, 0);
  obj.add(o);
  const b = document.createElement('div');
  b.className = 'bubble';
  b.style.setProperty('--c', a.color);
  const bo = new CSS2DObject(b);
  bo.position.set(0, y + 0.32, 0);
  obj.add(bo);
  return { el, bubble: b, bubbleTimer: 0 };
}

const LOOKS = {
  fb: { skin: '#e0ac8a', shirt: '#f4f6fb', jacket: '#24406e', pants: '#1f2430', hair: '#3a2416', hairStyle: 'long', headphones: null },
  tt: { skin: '#8d5a3b', shirt: '#151515', pants: '#3c3c44', hair: '#0e0b0a', hairStyle: 'cap', headphones: '#e8e8e8' },
  tech: { skin: '#c99872', shirt: '#2f4d39', pants: '#22262b', hair: '#5a3a22', hairStyle: 'short', glasses: true, headphones: '#202020' },
  mgr: { skin: '#d5a27f', shirt: '#f2f2f2', jacket: '#1b1f27', tie: '#8a1d2a', pants: '#1b1f27', hair: '#2a2a2a', hairStyle: 'short' },
};

for (const id of ['fb', 'tt', 'tech']) {
  const p = new Person({ ...LOOKS[id], id });
  p.pose = 'sit';
  p.root.position.set(0, 0, 0.72);
  p.root.rotation.y = Math.PI;
  W.anchors[id].desk.add(p.root);
  p.ui = label(id, p.head, 0.32);
  people[id] = p;
}

// Manager lives in world space and walks around.
scene.updateMatrixWorld(true);
const mgr = new Person({ ...LOOKS.mgr, id: 'mgr' });
const mgrChair = W.anchors.mgr.desk.localToWorld(new THREE.Vector3(0, 0, 0.72));
mgr.root.position.copy(mgrChair);
mgr.root.rotation.y = 0;
mgr.pose = 'sit';
scene.add(mgr.root);
mgr.ui = label('mgr', mgr.head, 0.32);
people.mgr = mgr;

// CEO's empty chair marker
const ceoMarker = new THREE.Object3D();
ceoMarker.position.copy(W.anchors.ceo.desk.localToWorld(new THREE.Vector3(0, 1.7, 0.72)));
scene.add(ceoMarker);
{
  const el = document.createElement('div');
  el.className = 'tag ceo';
  el.innerHTML = `<span class="dot" style="background:${AGENTS.ceo.color}"></span><b>YOUR OFFICE</b>`;
  el.addEventListener('pointerdown', (e) => { e.stopPropagation(); select('ceo', true); });
  ceoMarker.add(new CSS2DObject(el));
}

function say(id, text) {
  const ui = people[id].ui;
  ui.bubble.textContent = text;
  ui.bubble.classList.add('show');
  ui.bubbleTimer = 5;
}

// ------------------------------------------------------------------ manager AI
const DESK_X = { fb: -8, tt: 0, tech: 8 };
const DZ = 3;
const mgrAI = { queue: [], current: null, nextPatrol: 6, mode: 'At desk', target: null };
const v2 = (x, z) => new THREE.Vector2(x, z);
function routeTo(id) {
  const X = DESK_X[id];
  return [v2(-14.6, mgrChair.z), v2(-14.6, -7.2), v2(-12.3, -6), v2(-12.3, -3.8), v2(X + 1.75, 0.8), v2(X + 1.75, DZ + 1.75), v2(X + 0.55, DZ + 1.75)];
}
function planPatrol(id) {
  const r = routeTo(id);
  const back = r.slice(0, -1).reverse();
  mgrAI.target = id;
  mgrAI.queue = [
    { type: 'pose', pose: 'stand', dur: 0.9, mode: 'Getting up' },
    ...r.map((p) => ({ type: 'walk', to: p, mode: `Walking to ${AGENTS[id].short}` })),
    { type: 'face', angle: Math.PI, mode: `Checking ${AGENTS[id].short}` },
    { type: 'act', fn: () => { mgr.pose = 'inspect'; say('mgr', managerReview(id).text); people[id].pose = 'talk'; refreshFeed(); }, mode: `Checking ${AGENTS[id].short}` },
    { type: 'wait', dur: 5.5, mode: `Checking ${AGENTS[id].short}` },
    { type: 'act', fn: () => { mgr.pose = 'stand'; people[id].pose = 'sit'; } },
    ...back.map((p) => ({ type: 'walk', to: p, mode: 'Back to office' })),
    { type: 'walk', to: v2(mgrChair.x, mgrChair.z), mode: 'Back to office' },
    { type: 'face', angle: 0 },
    { type: 'pose', pose: 'sit', dur: 1, mode: 'At desk' },
  ];
}
function angleLerp(a, b, k) {
  let d = ((b - a + Math.PI) % (Math.PI * 2)) - Math.PI;
  if (d < -Math.PI) d += Math.PI * 2;
  return a + d * k;
}
function updateManager(dt) {
  if (!mgrAI.current) {
    mgrAI.current = mgrAI.queue.shift() || null;
    if (mgrAI.current) { mgrAI.current.t = 0; if (mgrAI.current.mode) mgrAI.mode = mgrAI.current.mode; }
  }
  const c = mgrAI.current;
  if (!c) {
    mgrAI.mode = 'At desk';
    mgrAI.nextPatrol -= dt;
    if (mgrAI.nextPatrol <= 0) {
      const last = state.feed.find((e) => e.agent !== 'mgr');
      planPatrol(last && Math.random() < 0.7 ? last.agent : ['fb', 'tt', 'tech'][(Math.random() * 3) | 0]);
      mgrAI.nextPatrol = 16 + Math.random() * 10;
    }
    return;
  }
  c.t += dt;
  const root = mgr.root;
  if (c.type === 'pose') { mgr.pose = c.pose; if (c.t >= c.dur) mgrAI.current = null; }
  else if (c.type === 'wait') { if (c.t >= c.dur) mgrAI.current = null; }
  else if (c.type === 'act') { c.fn(); mgrAI.current = null; }
  else if (c.type === 'face') {
    mgr.pose = mgr.pose === 'walk' ? 'stand' : mgr.pose;
    root.rotation.y = angleLerp(root.rotation.y, c.angle, Math.min(1, dt * 6));
    if (c.t > 0.5) { root.rotation.y = c.angle; mgrAI.current = null; }
  } else if (c.type === 'walk') {
    const dx = c.to.x - root.position.x, dz = c.to.y - root.position.z;
    const dist = Math.hypot(dx, dz);
    mgr.pose = 'walk'; mgr.walkSpeed = 1.25;
    if (dist < 0.05) { root.position.x = c.to.x; root.position.z = c.to.y; mgrAI.current = null; if (!mgrAI.queue[0] || mgrAI.queue[0].type !== 'walk') mgr.pose = 'stand'; return; }
    const step = Math.min(dist, 1.25 * dt);
    root.position.x += (dx / dist) * step;
    root.position.z += (dz / dist) * step;
    root.rotation.y = angleLerp(root.rotation.y, Math.atan2(dx, dz), Math.min(1, dt * 8));
  }
}

// ------------------------------------------------------------------ camera presets
const VIEWS = {
  overview: { pos: [-3, 13, 21], tgt: [2, 0.5, -3.5] },
  fb: { pos: [-6.4, 2.15, 6.2], tgt: [-8, 1.0, 2.7] },
  tt: { pos: [1.6, 2.15, 6.2], tgt: [0, 1.0, 2.7] },
  tech: { pos: [9.8, 2.2, 6.5], tgt: [8, 1.0, 2.7] },
  mgr: { pos: [-12.6, 2.4, -6.2], tgt: [-16.5, 1.0, -11], follow: true },
  ceo: { pos: [20.6, 2.3, -5.9], tgt: [15, 1.2, -11] },
  ceoDesk: { pos: [17.2, 1.45, -11.35], tgt: [9, 0.9, 4] },
  city: { pos: [21, 1.7, -15], tgt: [80, -20, -160] },
};
let fly = null;
let follow = null;
function flyTo(name) {
  const v = VIEWS[name];
  let pos = new THREE.Vector3(...v.pos), tgt = new THREE.Vector3(...v.tgt);
  follow = null;
  if (name === 'mgr' && mgrAI.current && mgrAI.mode !== 'At desk') {
    const p = mgr.root.position;
    tgt = new THREE.Vector3(p.x, 1.1, p.z);
    pos = tgt.clone().add(new THREE.Vector3(2.6, 1.6, 3.2));
    follow = true;
  } else if (v.follow) follow = true;
  fly = { p0: camera.position.clone(), t0: controls.target.clone(), p1: pos, t1: tgt, t: 0, dur: params.has('instant') ? 0.001 : 1.8 };
}
const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

// ------------------------------------------------------------------ UI
const $ = (s) => document.querySelector(s);
let selected = 'overview';
function select(id, move) {
  selected = id;
  document.querySelectorAll('[data-view]').forEach((b) => b.classList.toggle('on', b.dataset.view === id));
  if (move) flyTo(id);
  refreshPanel();
}
document.querySelectorAll('[data-view]').forEach((b) => b.addEventListener('click', () => select(b.dataset.view, true)));
document.querySelectorAll('[data-time]').forEach((b) => b.addEventListener('click', () => applyTime(b.dataset.time)));
document.querySelectorAll('[data-q]').forEach((b) => b.addEventListener('click', () => setQuality(b.dataset.q)));
$('#brand').textContent = COMPANY;

function stat(k, v, c = '') { return `<div class="kv"><span>${k}</span><b class="${c}">${v}</b></div>`; }
function refreshPanel() {
  const id = selected;
  const p = $('#panel');
  const f = state.fb, tk = state.tt;
  if (id === 'overview' || id === 'city') {
    p.innerHTML = `<h3>Ads, last 7 days</h3><p class="role">Real data · ${state.period}</p>` +
      stat('Facebook spent', cur(f.spend)) + stat('Facebook purchases', cur(f.revenue), 'g') + stat('Facebook ROAS', f.roas.toFixed(2) + 'x', 'g') +
      stat('TikTok spent', cur(tk.spend, 'MAD')) + stat('TikTok payments', cur(tk.revenue, 'MAD'), 'g') + stat('TikTok ROAS', tk.roas.toFixed(2) + 'x', 'g') +
      stat('Sites online', `${state.tech.sites.length}/${state.tech.sites.length}`, 'g') + stat('Manager', mgrAI.mode);
    return;
  }
  const a = AGENTS[id === 'ceoDesk' ? 'ceo' : id];
  let body = '';
  if (id === 'fb' || id === 'tt') {
    const s = state[id];
    body = stat('Spent (7 days)', cur(s.spend, s.currency)) + stat(id === 'fb' ? 'Purchase value' : 'Payments value', cur(s.revenue, s.currency), 'g') + stat('ROAS', s.roas.toFixed(2) + 'x', s.roas >= 2 ? 'g' : 'r') +
      stat(id === 'fb' ? 'Purchases' : 'Payments', s.purchases) + stat('Cost per ' + (id === 'fb' ? 'purchase' : 'payment'), (s.currency === 'USD' ? '$' + s.cpa.toFixed(2) : s.cpa.toFixed(2) + ' ' + s.currency)) + stat('Accounts', s.accounts.length) +
      `<p class="role" style="margin:10px 0 0">Real data · ${state.period}</p>`;
  } else if (id === 'tech') {
    const t = state.tech;
    body = stat('Sites online', `${t.sites.length}/${t.sites.length}`, 'g') + stat('Avg response', Math.round(t.sites.reduce((a, s) => a + s.ms, 0) / t.sites.length) + ' ms') + stat('CPU', t.cpu.toFixed(0) + '%') + stat('RAM', t.ram.toFixed(0) + '%');
  } else if (id === 'mgr') {
    body = stat('Status', mgrAI.mode) + stat('Approvals pending', state.mgr.approvals, 'y') + stat('Reviews today', state.mgr.reviewed);
  } else {
    body = stat('Facebook ROAS (7d)', f.roas.toFixed(2) + 'x', 'g') + stat('TikTok ROAS (7d)', tk.roas.toFixed(2) + 'x', 'g') + stat('FB purchase value', cur(f.revenue), 'g') + stat('TikTok payments', cur(tk.revenue, 'MAD'), 'g') + stat('Approvals waiting', state.mgr.approvals, 'y');
  }
  const task = id === 'fb' || id === 'tt' ? state[id].task : id === 'tech' ? state.tech.task : id === 'mgr' ? state.mgr.task : 'Watching the company grow';
  p.innerHTML = `<h3><span class="dot" style="background:${a.color}"></span>${a.name}</h3><p class="role">${a.role}</p><p class="task">▶ ${task}</p>${body}`;
}
function refreshFeed() {
  $('#feed').innerHTML = state.feed.slice(0, 6).map((e) =>
    `<li><span class="dot" style="background:${AGENTS[e.agent].color}"></span><b>${AGENTS[e.agent].short}</b> ${e.text}<time>${e.time.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}</time></li>`).join('');
}

// click on a person in 3D
const ray = new THREE.Raycaster();
const ndc = new THREE.Vector2();
let downAt = null;
labelRenderer.domElement.addEventListener('pointerdown', (e) => { downAt = [e.clientX, e.clientY]; });
labelRenderer.domElement.addEventListener('pointerup', (e) => {
  if (!downAt || Math.hypot(e.clientX - downAt[0], e.clientY - downAt[1]) > 5) return;
  ndc.set((e.clientX / innerWidth) * 2 - 1, -(e.clientY / innerHeight) * 2 + 1);
  ray.setFromCamera(ndc, camera);
  const hits = ray.intersectObjects(Object.values(people).map((p) => p.root), true);
  for (const h of hits) {
    let o = h.object;
    while (o && !o.userData.agentId) o = o.parent;
    if (o) { select(o.userData.agentId, true); return; }
  }
});

// ------------------------------------------------------------------ walk mode
const walk = new PointerLockControls(camera, document.body);
const keys = {};
let savedOrbit = null;
$('#walk').addEventListener('click', () => {
  if (isMobile) return;
  savedOrbit = { p: camera.position.clone(), t: controls.target.clone() };
  fly = null; follow = null;
  camera.position.set(0, 1.65, 9);
  camera.lookAt(0, 1.4, 0);
  try { walk.lock(); } catch (e) { /* pointer lock refused */ }
});
walk.addEventListener('lock', () => { controls.enabled = false; document.body.classList.add('walking'); });
walk.addEventListener('unlock', () => {
  controls.enabled = true; document.body.classList.remove('walking');
  const dir = new THREE.Vector3(); camera.getWorldDirection(dir);
  controls.target.copy(camera.position).addScaledVector(dir, 3);
});
addEventListener('keydown', (e) => { keys[e.code] = true; });
addEventListener('keyup', (e) => { keys[e.code] = false; });
function updateWalk(dt) {
  if (!walk.isLocked) return;
  const sp = (keys.ShiftLeft ? 5 : 2.6) * dt;
  if (keys.KeyW || keys.ArrowUp) walk.moveForward(sp);
  if (keys.KeyS || keys.ArrowDown) walk.moveForward(-sp);
  if (keys.KeyA || keys.ArrowLeft) walk.moveRight(-sp);
  if (keys.KeyD || keys.ArrowRight) walk.moveRight(sp);
  camera.position.x = THREE.MathUtils.clamp(camera.position.x, ROOM.x0 + 0.4, ROOM.x1 - 0.4);
  camera.position.z = THREE.MathUtils.clamp(camera.position.z, ROOM.z0 + 0.4, ROOM.z1 - 0.4);
  camera.position.y = 1.65;
}

// ------------------------------------------------------------------ loop
addEventListener('resize', () => {
  camera.aspect = innerWidth / innerHeight;
  camera.updateProjectionMatrix();
  renderer.setSize(innerWidth, innerHeight);
  composer.setSize(innerWidth, innerHeight);
  labelRenderer.setSize(innerWidth, innerHeight);
});

applyTime(timeName);
setQuality(quality);
pushFeed('mgr', `Weekly review: Facebook ${state.fb.roas.toFixed(2)}x, TikTok ${state.tt.roas.toFixed(2)}x ROAS`);
refreshFeed();
select(params.get('view') || 'overview', !!params.get('view'));
if (!params.get('view')) flyTo('overview');

const clock = new THREE.Clock();
let dataTimer = 0, eventTimer = 3, panelTimer = 0;
const lastMgrPos = new THREE.Vector3();
function frame() {
  const dt = Math.min(clock.getDelta(), 0.05) * SPEED;
  const t = clock.elapsedTime;

  // simulation
  dataTimer -= dt;
  if (dataTimer <= 0) { tickData(); dataTimer = 1; }
  eventTimer -= dt;
  if (eventTimer <= 0) {
    const id = ['fb', 'tt', 'tech'][(Math.random() * 3) | 0];
    say(id, makeEvent(id).text);
    refreshFeed();
    eventTimer = 4 + Math.random() * 4;
  }
  panelTimer -= dt;
  if (panelTimer <= 0) { refreshPanel(); panelTimer = 1; }
  for (const s of W.screens) s.update(t, s.kind === 'ceoTV' ? 1 : 0.6);

  lastMgrPos.copy(mgr.root.position);
  updateManager(dt);
  for (const p of Object.values(people)) {
    p.update(dt, t);
    if (p.ui.bubbleTimer > 0) { p.ui.bubbleTimer -= dt; if (p.ui.bubbleTimer <= 0) p.ui.bubble.classList.remove('show'); }
  }
  document.querySelectorAll('[data-st="mgr"]').forEach((e) => (e.textContent = mgrAI.mode.toLowerCase()));

  // ambient animation
  W.leds.forEach((l, i) => { l.visible = Math.sin(t * (3 + (i % 7)) + i * 1.7) > -0.3; });
  W.city.reds.forEach((r) => { r.visible = Math.sin(t * 2.2) > 0; });
  W.sky.uniforms.time.value = t;
  const dp = W.dust.geometry.attributes.position;
  for (let i = 0; i < dp.count; i++) { let y = dp.getY(i) + dt * 0.05; if (y > H) y = 0; dp.setY(i, y); }
  dp.needsUpdate = true;
  W.neonLight.intensity = 4 + Math.sin(t * 30) * 0.15 * (Math.random() < 0.02 ? 8 : 1);

  // camera
  if (fly) {
    fly.t += dt / fly.dur;
    const k = ease(Math.min(1, fly.t));
    camera.position.lerpVectors(fly.p0, fly.p1, k);
    controls.target.lerpVectors(fly.t0, fly.t1, k);
    if (fly.t >= 1) fly = null;
  } else if (follow && selected === 'mgr') {
    const d = mgr.root.position.clone().sub(lastMgrPos);
    camera.position.add(d); controls.target.add(d);
  }
  updateWalk(dt);
  if (!walk.isLocked) controls.update();
  W.sky.mesh.position.copy(camera.position);

  // dollhouse cut-away: hide ceiling / near walls when camera is outside
  W.ceiling.visible = camera.position.y < H - 0.05 && camera.position.x > ROOM.x0 && camera.position.x < ROOM.x1 && camera.position.z > ROOM.z0 && camera.position.z < ROOM.z1;
  for (const c of W.cutaways) c.obj.visible = !c.hide(camera.position);

  if (quality === 'low') renderer.render(scene, camera);
  else composer.render();
  labelRenderer.render(scene, camera);
  requestAnimationFrame(frame);
}
requestAnimationFrame(frame);
$('#loading').classList.add('gone');

// debug hook (handy for testing from the console)
window.__hq = { planPatrol, mgrAI, flyTo, applyTime, state, screens: W.screens };
