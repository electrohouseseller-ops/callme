// The building: penthouse office floor, furniture, sky, sunset city.
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { woodTexture, noiseTexture, facadeTextures, cityGroundTexture, neonTexture, plateTexture } from './textures.js';
import { Screen, COMPANY } from './sim.js';

export const H = 4.4; // ceiling height
export const ROOM = { x0: -22, x1: 22, z0: -16, z1: 16 };

// ------------------------------------------------------------------ materials
const M = {};
function initMaterials() {
  M.floor = new THREE.MeshStandardMaterial({ map: woodTexture({ base: [176, 136, 98], planks: 12, repeat: [44 / 3, 32 / 3] }), roughness: 0.3, metalness: 0 });
  M.wall = new THREE.MeshStandardMaterial({ map: noiseTexture({ base: [226, 222, 214], amount: 10, repeat: [6, 2] }), roughness: 0.92 });
  M.darkWall = new THREE.MeshStandardMaterial({ map: woodTexture({ base: [70, 48, 34], planks: 24, seed: 21, repeat: [1, 1] }), roughness: 0.55 });
  M.ceiling = new THREE.MeshStandardMaterial({ color: '#e9e7e2', roughness: 0.95 });
  M.concrete = new THREE.MeshStandardMaterial({ map: noiseTexture({ base: [120, 120, 122], amount: 26, seed: 9, repeat: [8, 8] }), roughness: 0.85 });
  M.walnut = new THREE.MeshStandardMaterial({ map: woodTexture({ base: [96, 62, 40], planks: 6, seed: 4 }), roughness: 0.38 });
  M.whiteDesk = new THREE.MeshStandardMaterial({ color: '#f1f0ed', roughness: 0.35 });
  M.metal = new THREE.MeshStandardMaterial({ color: '#2a2c30', roughness: 0.28, metalness: 0.85 });
  M.chrome = new THREE.MeshStandardMaterial({ color: '#d8dade', roughness: 0.12, metalness: 1 });
  M.alu = new THREE.MeshStandardMaterial({ color: '#8d9298', roughness: 0.35, metalness: 0.9 });
  M.black = new THREE.MeshStandardMaterial({ color: '#0c0c0e', roughness: 0.3, metalness: 0.2 });
  M.screenOff = new THREE.MeshStandardMaterial({ color: '#050506', roughness: 0.08, metalness: 0.5 });
  M.leather = new THREE.MeshStandardMaterial({ color: '#1d1b1a', roughness: 0.45 });
  M.fabric = new THREE.MeshStandardMaterial({ map: noiseTexture({ base: [70, 78, 92], amount: 30, seed: 13, repeat: [3, 3] }), roughness: 1 });
  M.fabricSand = new THREE.MeshStandardMaterial({ map: noiseTexture({ base: [196, 178, 150], amount: 24, seed: 17, repeat: [3, 3] }), roughness: 1 });
  M.rug = new THREE.MeshStandardMaterial({ map: noiseTexture({ base: [60, 58, 64], amount: 40, seed: 23, repeat: [4, 4] }), roughness: 1 });
  M.glass = new THREE.MeshPhysicalMaterial({ color: '#cfe3ee', roughness: 0.04, metalness: 0, transparent: true, opacity: 0.16, envMapIntensity: 1.6, side: THREE.DoubleSide, depthWrite: false });
  M.window = new THREE.MeshPhysicalMaterial({ color: '#b8d0e0', roughness: 0.02, metalness: 0, transparent: true, opacity: 0.1, envMapIntensity: 1.2, side: THREE.DoubleSide, depthWrite: false });
  M.pot = new THREE.MeshStandardMaterial({ color: '#d9d4cc', roughness: 0.6 });
  M.leaf = new THREE.MeshStandardMaterial({ color: '#2f6b2f', roughness: 0.6, side: THREE.DoubleSide });
  M.soil = new THREE.MeshStandardMaterial({ color: '#2b1e14', roughness: 1 });
  M.lightStrip = new THREE.MeshStandardMaterial({ color: '#fff', emissive: '#fff1dc', emissiveIntensity: 1.4 });
  M.shadowOnly = new THREE.MeshBasicMaterial({ colorWrite: false, depthWrite: false });
}

function mesh(geo, mat, { cast = true, receive = true } = {}) {
  const m = new THREE.Mesh(geo, mat);
  m.castShadow = cast; m.receiveShadow = receive;
  return m;
}
function boxAt(parent, w, h, d, mat, x, y, z, opts) {
  const m = mesh(new THREE.BoxGeometry(w, h, d), mat, opts);
  m.position.set(x, y, z);
  parent.add(m);
  return m;
}
function rbox(parent, w, h, d, r, mat, x, y, z, opts) {
  const m = mesh(new RoundedBoxGeometry(w, h, d, 3, r), mat, opts);
  m.position.set(x, y, z);
  parent.add(m);
  return m;
}

// ------------------------------------------------------------------ sky
export function makeSky() {
  const uniforms = {
    top: { value: new THREE.Color() }, horizon: { value: new THREE.Color() }, bottom: { value: new THREE.Color() },
    sunDir: { value: new THREE.Vector3(0, 1, 0) }, sunColor: { value: new THREE.Color() },
    stars: { value: 0 }, clouds: { value: 1 }, time: { value: 0 },
  };
  const mat = new THREE.ShaderMaterial({
    uniforms, side: THREE.BackSide, depthWrite: false, fog: false,
    vertexShader: `varying vec3 vDir; void main(){ vDir = position; gl_Position = projectionMatrix*viewMatrix*modelMatrix*vec4(position,1.0);} `,
    fragmentShader: `
      uniform vec3 top, horizon, bottom, sunDir, sunColor; uniform float stars, clouds, time;
      varying vec3 vDir;
      float hash(vec3 p){ return fract(sin(dot(p, vec3(12.9898,78.233,45.164)))*43758.5453); }
      float hash2(vec2 p){ return fract(sin(dot(p, vec2(127.1,311.7)))*43758.5453); }
      float noise(vec2 p){ vec2 i=floor(p), f=fract(p); f=f*f*(3.0-2.0*f);
        return mix(mix(hash2(i),hash2(i+vec2(1,0)),f.x), mix(hash2(i+vec2(0,1)),hash2(i+vec2(1,1)),f.x), f.y); }
      float fbm(vec2 p){ float v=0.0, a=0.5; for(int i=0;i<5;i++){ v+=a*noise(p); p*=2.03; a*=0.5;} return v; }
      void main(){
        vec3 d = normalize(vDir); float h = d.y;
        vec3 col = h > 0.0 ? mix(horizon, top, pow(clamp(h,0.0,1.0), 0.5)) : mix(horizon, bottom, clamp(-h/0.2,0.0,1.0));
        float sd = max(dot(d, normalize(sunDir)), 0.0);
        col += sunColor * pow(sd, 7.0) * 0.55;
        col += sunColor * pow(sd, 60.0) * 0.9;
        col += sunColor * smoothstep(0.9994, 0.9997, sd) * 30.0;
        if (h > 0.0) {
          vec2 uv = d.xz / (h + 0.12) * 1.6 + vec2(time*0.004, 0.0);
          float c = smoothstep(0.52, 0.85, fbm(uv * vec2(1.0, 3.0)));
          vec3 cc = mix(top*0.6 + sunColor*0.35, sunColor*1.4, pow(sd,3.0));
          col = mix(col, cc, c * clouds * smoothstep(0.0, 0.08, h) * 0.85);
          float s = step(0.9975, hash(floor(d*500.0))) * stars * smoothstep(0.02,0.3,h);
          col += vec3(s);
        }
        gl_FragColor = vec4(col, 1.0);
        #include <tonemapping_fragment>
        #include <colorspace_fragment>
      }`,
  });
  const sky = new THREE.Mesh(new THREE.SphereGeometry(1500, 48, 24), mat);
  sky.frustumCulled = false;
  sky.renderOrder = -10;
  return { mesh: sky, uniforms };
}

// ------------------------------------------------------------------ city
function makeCity() {
  const group = new THREE.Group();
  const { map, emissive } = facadeTextures();
  const cityMat = new THREE.MeshStandardMaterial({ map, emissiveMap: emissive, emissive: '#ffffff', emissiveIntensity: 1.2, roughness: 0.35, metalness: 0.4 });
  const groundY = -150;
  const geos = [];
  const lights = [];
  const rng = (() => { let s = 99; return () => ((s = (s * 1664525 + 1013904223) >>> 0) / 4294967296); })();
  const addBuilding = (x, z, w, d, top) => {
    const h = top - groundY;
    const g = new THREE.BoxGeometry(w, h, d);
    const uv = g.attributes.uv;
    const ou = Math.floor(rng() * 16) / 16, ov = Math.floor(rng() * 16) / 16;
    for (let f = 0; f < 6; f++) {
      const along = f < 2 ? d : w; // px,nx faces span depth; pz,nz span width
      for (let v = 0; v < 4; v++) {
        const i = f * 4 + v;
        if (f === 2 || f === 3) { uv.setXY(i, 0.001, 0.999); continue; }
        uv.setXY(i, uv.getX(i) * (along / 30) + ou, uv.getY(i) * (h / 52) + ov);
      }
    }
    g.translate(x, groundY + h / 2, z);
    geos.push(g);
    if (h > 160) lights.push(new THREE.Vector3(x, top + 2, z));
  };
  // our own tower below the office floor
  addBuilding(0, 0, 46, 34, -0.6);
  for (let i = 0; i < 230; i++) {
    const ang = rng() * Math.PI * 2;
    // favour the window sides (north = -z, east = +x)
    const biased = rng() < 0.6 ? -Math.PI / 2 + (rng() - 0.3) * 1.8 : ang;
    const dist = 110 + Math.pow(rng(), 0.7) * 600;
    const x = Math.cos(biased) * dist, z = Math.sin(biased) * dist;
    const w = 14 + rng() * 30, d = 14 + rng() * 30;
    // near towers stay below our floor so the view stays open; far ones form the skyline
    let top = -120 + Math.pow(rng(), 2) * 105;
    if (dist > 380) top = -60 + Math.pow(rng(), 1.5) * 150;
    addBuilding(x, z, w, d, top);
  }
  const city = new THREE.Mesh(mergeGeometries(geos), cityMat);
  city.receiveShadow = false; city.castShadow = false;
  group.add(city);

  const g = cityGroundTexture();
  const groundMat = new THREE.MeshStandardMaterial({ map: g.map, emissiveMap: g.emissive, emissive: '#ffffff', emissiveIntensity: 1.5, roughness: 0.9 });
  const ground = new THREE.Mesh(new THREE.PlaneGeometry(3000, 3000), groundMat);
  ground.rotation.x = -Math.PI / 2; ground.position.y = groundY;
  group.add(ground);

  // red aircraft warning lights on tall towers
  const redMat = new THREE.MeshBasicMaterial({ color: new THREE.Color(6, 0.2, 0.15) });
  const reds = lights.map((p) => { const m = new THREE.Mesh(new THREE.SphereGeometry(0.9, 8, 6), redMat); m.position.copy(p); group.add(m); return m; });
  return { group, cityMat, groundMat, reds };
}

// ------------------------------------------------------------------ furniture
function officeChair(color = '#1d1b1a') {
  const g = new THREE.Group();
  const seatM = new THREE.MeshStandardMaterial({ color, roughness: 0.55 });
  for (let i = 0; i < 5; i++) {
    const a = (i / 5) * Math.PI * 2;
    const leg = mesh(new THREE.BoxGeometry(0.05, 0.04, 0.34), M.chrome);
    leg.position.set(Math.sin(a) * 0.17, 0.07, Math.cos(a) * 0.17); leg.rotation.y = a;
    g.add(leg);
    const wheel = mesh(new THREE.SphereGeometry(0.03, 10, 8), M.black);
    wheel.position.set(Math.sin(a) * 0.33, 0.03, Math.cos(a) * 0.33);
    g.add(wheel);
  }
  const post = mesh(new THREE.CylinderGeometry(0.025, 0.03, 0.36, 12), M.chrome);
  post.position.y = 0.26; g.add(post);
  rbox(g, 0.52, 0.09, 0.5, 0.04, seatM, 0, 0.47, 0);
  const back = rbox(g, 0.5, 0.62, 0.07, 0.035, seatM, 0, 0.88, 0.25);
  back.rotation.x = -0.12;
  for (const sx of [-1, 1]) {
    boxAt(g, 0.04, 0.2, 0.04, M.metal, sx * 0.27, 0.58, 0.02);
    rbox(g, 0.06, 0.03, 0.26, 0.012, M.black, sx * 0.27, 0.69, 0.02);
  }
  return g;
}

function monitor(parent, x, z, rotY, screen, w = 0.62, h = 0.37) {
  const g = new THREE.Group();
  g.position.set(x, 0.75, z); g.rotation.y = rotY;
  boxAt(g, 0.22, 0.015, 0.16, M.metal, 0, 0.008, 0);
  boxAt(g, 0.04, 0.32, 0.03, M.metal, 0, 0.17, -0.02);
  const frame = rbox(g, w + 0.03, h + 0.03, 0.03, 0.01, M.black, 0, 0.36, 0);
  frame.castShadow = true;
  const mat = screen
    ? new THREE.MeshBasicMaterial({ map: screen.texture, toneMapped: false, color: new THREE.Color(0.92, 0.92, 0.92) })
    : M.screenOff;
  const s = new THREE.Mesh(new THREE.PlaneGeometry(w, h), mat);
  s.position.set(0, 0.36, 0.0161);
  g.add(s);
  parent.add(g);
  return g;
}

// A desk built facing +z: monitors at the back (-z), chair at +z.
function desk({ x, z, rotY = 0, w = 1.9, top = M.whiteDesk, screens = [], chairColor, sign, signColor }) {
  const g = new THREE.Group();
  g.position.set(x, 0, z); g.rotation.y = rotY;
  rbox(g, w, 0.045, 0.85, 0.012, top, 0, 0.73, 0);
  for (const sx of [-1, 1]) {
    boxAt(g, 0.05, 0.71, 0.7, M.metal, sx * (w / 2 - 0.08), 0.355, 0);
  }
  boxAt(g, w - 0.2, 0.32, 0.02, M.metal, 0, 0.5, -0.35); // modesty panel
  const n = screens.length;
  const spacing = 0.66;
  screens.forEach((s, i) => {
    const off = (i - (n - 1) / 2) * spacing;
    const ang = n > 1 ? -off * 0.35 : 0;
    monitor(g, off, -0.2 + Math.abs(off) * 0.08, ang, s);
  });
  // keyboard + mouse + mug + phone
  rbox(g, 0.44, 0.018, 0.14, 0.006, M.black, 0, 0.761, 0.12);
  rbox(g, 0.06, 0.02, 0.1, 0.01, M.black, 0.34, 0.762, 0.13);
  const mug = mesh(new THREE.CylinderGeometry(0.04, 0.035, 0.1, 16), new THREE.MeshStandardMaterial({ color: signColor || '#eeeeee', roughness: 0.3 }));
  mug.position.set(-0.6, 0.8, 0.05); g.add(mug);
  rbox(g, 0.075, 0.01, 0.15, 0.008, M.black, -0.42, 0.757, 0.18);
  if (sign) {
    const plate = new THREE.Mesh(new THREE.PlaneGeometry(0.9, 0.22), new THREE.MeshBasicMaterial({ map: plateTexture(sign, '#0e0f12', '#ffffff', signColor), toneMapped: false }));
    plate.position.set(0, 0.5, -0.43); plate.rotation.y = Math.PI;
    g.add(plate);
    // glowing accent strip under the desk edge
    const strip = new THREE.Mesh(new THREE.BoxGeometry(w - 0.1, 0.012, 0.012), new THREE.MeshBasicMaterial({ color: new THREE.Color(signColor).multiplyScalar(4) }));
    strip.position.set(0, 0.705, 0.42);
    g.add(strip);
  }
  const chair = officeChair(chairColor);
  chair.position.set(0, 0, 0.72); chair.rotation.y = 0;
  g.add(chair);
  return g;
}

function plant(parent, x, z, scale = 1) {
  const g = new THREE.Group();
  g.position.set(x, 0, z); g.scale.setScalar(scale);
  const pot = mesh(new THREE.CylinderGeometry(0.26, 0.2, 0.55, 24), M.pot);
  pot.position.y = 0.275; g.add(pot);
  const soil = mesh(new THREE.CylinderGeometry(0.24, 0.24, 0.02, 24), M.soil);
  soil.position.y = 0.54; g.add(soil);
  const leafGeo = new THREE.SphereGeometry(0.2, 12, 8);
  leafGeo.scale(0.45, 0.06, 1); leafGeo.translate(0, 0, 0.2);
  for (let i = 0; i < 16; i++) {
    const stem = new THREE.Group();
    stem.position.y = 0.55;
    stem.rotation.y = (i / 16) * Math.PI * 2 + Math.random() * 0.4;
    const leaf = mesh(leafGeo, M.leaf);
    leaf.position.set(0, 0.25 + Math.random() * 0.75, 0.05);
    leaf.rotation.x = -0.4 + Math.random() * 0.6;
    stem.add(leaf);
    g.add(stem);
  }
  parent.add(g);
}

function sofa(parent, x, z, rotY, w = 2.4, mat = M.fabric) {
  const g = new THREE.Group();
  g.position.set(x, 0, z); g.rotation.y = rotY;
  rbox(g, w, 0.42, 0.95, 0.06, mat, 0, 0.25, 0);
  rbox(g, w, 0.55, 0.22, 0.08, mat, 0, 0.6, -0.38);
  for (const sx of [-1, 1]) rbox(g, 0.22, 0.6, 0.95, 0.08, mat, sx * (w / 2 - 0.11), 0.35, 0);
  const n = Math.round(w / 0.8);
  for (let i = 0; i < n; i++) rbox(g, (w - 0.5) / n - 0.03, 0.14, 0.7, 0.06, mat, -w / 2 + 0.25 + ((w - 0.5) / n) * (i + 0.5), 0.52, 0.06);
  for (const sx of [-1, 1]) for (const sz of [-1, 1]) boxAt(g, 0.05, 0.05, 0.05, M.black, sx * (w / 2 - 0.1), 0.025, sz * 0.4);
  parent.add(g);
  return g;
}

function glassWall(parent, x1, z1, x2, z2, gap = null) {
  // gap: [a, b] along the wall (0..len) left open as a doorway
  const len = Math.hypot(x2 - x1, z2 - z1);
  const g = new THREE.Group();
  g.position.set(x1, 0, z1);
  g.rotation.y = -Math.atan2(z2 - z1, x2 - x1);
  const segs = gap ? [[0, gap[0]], [gap[1], len]] : [[0, len]];
  for (const [a, b] of segs) {
    if (b - a < 0.05) continue;
    const glass = new THREE.Mesh(new THREE.PlaneGeometry(b - a, H - 0.1), M.glass);
    glass.position.set((a + b) / 2, H / 2, 0);
    g.add(glass);
    boxAt(g, b - a, 0.06, 0.08, M.alu, (a + b) / 2, 0.03, 0);
    boxAt(g, b - a, 0.06, 0.08, M.alu, (a + b) / 2, H - 0.03, 0);
    for (let p = a; p <= b + 0.001; p += (b - a) / Math.max(1, Math.round((b - a) / 1.5))) boxAt(g, 0.05, H, 0.08, M.alu, p, H / 2, 0);
    // frosted privacy band
    const band = new THREE.Mesh(new THREE.PlaneGeometry(b - a, 0.18), new THREE.MeshStandardMaterial({ color: '#ffffff', transparent: true, opacity: 0.35, roughness: 0.8, side: THREE.DoubleSide, depthWrite: false }));
    band.position.set((a + b) / 2, 1.35, 0.005);
    g.add(band);
  }
  if (gap) boxAt(g, gap[1] - gap[0], 0.12, 0.1, M.alu, (gap[0] + gap[1]) / 2, H - 0.3, 0);
  parent.add(g);
  return g;
}

// Exterior floor-to-ceiling windows with mullions (these cast the stripe shadows).
function windowWall(parent, x1, z1, x2, z2) {
  const len = Math.hypot(x2 - x1, z2 - z1);
  const g = new THREE.Group();
  g.position.set(x1, 0, z1);
  g.rotation.y = -Math.atan2(z2 - z1, x2 - x1);
  const glass = new THREE.Mesh(new THREE.PlaneGeometry(len, H), M.window);
  glass.position.set(len / 2, H / 2, 0);
  glass.castShadow = false;
  g.add(glass);
  for (let p = 0; p <= len + 0.01; p += len / Math.round(len / 2.2)) boxAt(g, 0.09, H, 0.16, M.metal, p, H / 2, 0);
  boxAt(g, len, 0.12, 0.25, M.metal, len / 2, 0.06, 0);
  boxAt(g, len, 0.3, 0.3, M.metal, len / 2, H - 0.15, 0);
  boxAt(g, len, 0.05, 0.16, M.metal, len / 2, 2.9, 0);
  parent.add(g);
}

// ------------------------------------------------------------------ build all
export function buildWorld(scene) {
  initMaterials();
  const out = { screens: [], cutaways: [], anchors: {}, ceiling: new THREE.Group(), interiorLights: [], leds: [], pickables: [] };
  const world = new THREE.Group();
  scene.add(world);

  // slab + floor
  boxAt(world, 47, 0.6, 35, M.concrete, 0, -0.3, 0, { cast: false });
  const floor = mesh(new THREE.PlaneGeometry(44, 32), M.floor, { cast: false });
  floor.rotation.x = -Math.PI / 2; floor.position.y = 0.002;
  world.add(floor);

  // exterior windows: north (z0) and east (x1)
  windowWall(world, ROOM.x0, ROOM.z0, ROOM.x1, ROOM.z0);
  windowWall(world, ROOM.x1, ROOM.z0, ROOM.x1, ROOM.z1);

  // solid walls (south / west) — hidden when camera is outside (dollhouse view)
  const southWall = boxAt(world, 44.3, H, 0.3, M.wall, 0, H / 2, ROOM.z1 + 0.15);
  out.cutaways.push({ obj: southWall, hide: (c) => c.z > ROOM.z1 });
  const westWall = boxAt(world, 0.3, H, 32.3, M.darkWall, ROOM.x0 - 0.15, H / 2, 0);
  out.cutaways.push({ obj: westWall, hide: (c) => c.x < ROOM.x0 });

  // ceiling (visible only from inside) + invisible shadow caster
  const ceil = new THREE.Mesh(new THREE.PlaneGeometry(44, 32), M.ceiling);
  ceil.rotation.x = Math.PI / 2; ceil.position.y = H; ceil.receiveShadow = true;
  out.ceiling.add(ceil);
  for (let z = -13; z <= 13; z += 4.3) {
    for (const x of [-14, 0, 14]) {
      const strip = new THREE.Mesh(new THREE.BoxGeometry(10, 0.03, 0.06), M.lightStrip);
      strip.position.set(x, H - 0.03, z);
      out.ceiling.add(strip);
    }
  }
  world.add(out.ceiling);
  const caster = new THREE.Mesh(new THREE.BoxGeometry(44, 0.3, 32), M.shadowOnly);
  caster.position.y = H + 0.15; caster.castShadow = true;
  world.add(caster);

  // interior warm lights (no shadows: cheap)
  for (const [x, z] of [[-14, -10], [16, -10], [0, 3], [-8, 3], [8, 3], [-16, 10], [16, 6], [-4, 12]]) {
    const l = new THREE.PointLight('#ffd7a8', 6, 11, 1.6);
    l.position.set(x, H - 0.4, z);
    world.add(l);
    out.interiorLights.push(l);
  }

  // ---------------------------------------------------------------- open floor: team
  const dz = 3;
  const fbScreens = [new Screen('fbMain'), new Screen('fbSide')];
  const ttScreens = [new Screen('ttMain'), new Screen('ttSide')];
  const techScreens = [new Screen('techSites'), new Screen('techLogs'), new Screen('techServer')];
  out.screens.push(...fbScreens, ...ttScreens, ...techScreens);
  const fbDesk = desk({ x: -8, z: dz, screens: fbScreens, chairColor: '#1d2a44', sign: 'FACEBOOK ADS', signColor: '#1877F2' });
  const ttDesk = desk({ x: 0, z: dz, screens: ttScreens, chairColor: '#2a1b22', sign: 'TIKTOK ADS', signColor: '#FE2C55' });
  const techDesk = desk({ x: 8, z: dz, w: 2.3, screens: techScreens, chairColor: '#1b2a1f', sign: 'WEB TECH', signColor: '#22c55e' });
  world.add(fbDesk, ttDesk, techDesk);
  out.anchors.fb = { desk: fbDesk };
  out.anchors.tt = { desk: ttDesk };
  out.anchors.tech = { desk: techDesk };

  // rugs under team zones
  for (const [x, c] of [[-8, '#1a2a4a'], [0, '#3a1a26'], [8, '#183322']]) {
    const rug = mesh(new THREE.PlaneGeometry(4.2, 3.6), new THREE.MeshStandardMaterial({ color: c, roughness: 1 }), { cast: false });
    rug.rotation.x = -Math.PI / 2; rug.position.set(x, 0.006, dz + 0.4);
    world.add(rug);
  }

  // ---------------------------------------------------------------- manager office (NW)
  glassWall(world, ROOM.x0, -5, -11, -5, [8.8, 10.6]);
  glassWall(world, -11, ROOM.z0, -11, -5);
  const mgrScreen = new Screen('mgrMain');
  out.screens.push(mgrScreen);
  const mgrDesk = desk({ x: -16.5, z: -10.5, rotY: Math.PI, w: 2.3, top: M.walnut, screens: [mgrScreen], chairColor: '#2b2420', sign: 'MANAGER', signColor: '#f5b301' });
  world.add(mgrDesk);
  out.anchors.mgr = { desk: mgrDesk };
  const rug1 = mesh(new THREE.PlaneGeometry(7, 6), M.rug, { cast: false });
  rug1.rotation.x = -Math.PI / 2; rug1.position.set(-16.5, 0.006, -10.5); world.add(rug1);
  sofa(world, -20.6, -9.5, Math.PI / 2, 2.6, M.fabricSand);
  plant(world, -21, -15, 1.3);
  plant(world, -12, -15, 1.1);
  // bookshelf
  const shelf = new THREE.Group(); shelf.position.set(-16.5, 0, -15.6); world.add(shelf);
  boxAt(shelf, 3, 2.2, 0.4, M.walnut, 0, 1.1, 0);
  for (let i = 0; i < 4; i++) for (let k = 0; k < 9; k++) {
    if (Math.random() < 0.25) continue;
    boxAt(shelf, 0.06 + Math.random() * 0.06, 0.3 + Math.random() * 0.1, 0.25, new THREE.MeshStandardMaterial({ color: new THREE.Color().setHSL(Math.random(), 0.4, 0.35), roughness: 0.8 }), -1.3 + k * 0.32, 0.38 + i * 0.52, 0.12);
  }

  // ---------------------------------------------------------------- CEO office (NE) — yours
  glassWall(world, 11, -5, ROOM.x1, -5, [0.4, 2.2]);
  const ceoWall = boxAt(world, 0.25, H, 11, M.darkWall, 11, H / 2, -10.5);
  ceoWall.name = 'ceoWall';
  const ceoDeskScreen = new Screen('mgrMain');
  out.screens.push(ceoDeskScreen);
  const ceoDesk = desk({ x: 17.2, z: -10.2, rotY: Math.PI, w: 2.8, top: M.walnut, screens: [ceoDeskScreen], chairColor: '#3a2a1a', sign: 'CEO', signColor: '#c084fc' });
  world.add(ceoDesk);
  out.anchors.ceo = { desk: ceoDesk };
  const tvScreen = new Screen('ceoTV', 1280, 720);
  out.screens.push(tvScreen);
  const tv = new THREE.Group(); tv.position.set(11.16, 2.1, -10.2); tv.rotation.y = Math.PI / 2; world.add(tv);
  rbox(tv, 3.3, 1.9, 0.06, 0.02, M.black, 0, 0, 0);
  const tvS = new THREE.Mesh(new THREE.PlaneGeometry(3.2, 1.8), new THREE.MeshBasicMaterial({ map: tvScreen.texture, toneMapped: false, color: new THREE.Color(0.95, 0.95, 0.95) }));
  tvS.position.z = 0.031; tv.add(tvS);
  out.anchors.tv = tv;
  const rug2 = mesh(new THREE.PlaneGeometry(8, 7), new THREE.MeshStandardMaterial({ color: '#2b2230', roughness: 1 }), { cast: false });
  rug2.rotation.x = -Math.PI / 2; rug2.position.set(16.5, 0.006, -10.5); world.add(rug2);
  // lounge chairs facing TV + coffee table
  for (const z of [-11.8, -8.6]) {
    const c = new THREE.Group(); c.position.set(13.6, 0, z); c.rotation.y = -Math.PI / 2; world.add(c);
    rbox(c, 0.9, 0.4, 0.85, 0.08, M.leather, 0, 0.25, 0);
    rbox(c, 0.9, 0.5, 0.18, 0.08, M.leather, 0, 0.6, -0.36);
    for (const sx of [-1, 1]) rbox(c, 0.16, 0.55, 0.85, 0.06, M.leather, sx * 0.4, 0.32, 0);
  }
  const ct = mesh(new THREE.CylinderGeometry(0.5, 0.5, 0.05, 32), M.walnut); ct.position.set(13.2, 0.42, -10.2); world.add(ct);
  const ctl = mesh(new THREE.CylinderGeometry(0.05, 0.12, 0.4, 16), M.chrome); ctl.position.set(13.2, 0.2, -10.2); world.add(ctl);
  // whisky cabinet + awards
  boxAt(world, 2.4, 1.0, 0.5, M.walnut, 19.5, 0.5, -15.4);
  for (let i = 0; i < 5; i++) {
    const b = mesh(new THREE.CylinderGeometry(0.05, 0.05, 0.28, 12), new THREE.MeshPhysicalMaterial({ color: ['#7a3d0a', '#2e5a1c', '#ccc', '#8a1d1d', '#d4a017'][i], roughness: 0.05, transmission: 0, transparent: true, opacity: 0.85 }));
    b.position.set(18.7 + i * 0.4, 1.14, -15.4); world.add(b);
  }
  const award = mesh(new THREE.ConeGeometry(0.07, 0.22, 5), new THREE.MeshStandardMaterial({ color: '#d4af37', metalness: 1, roughness: 0.2 }));
  award.position.set(16.0, 0.86, -10.35); world.add(award);
  plant(world, 21.2, -5.8, 1.3);
  plant(world, 12, -15.2, 1.2);

  // ---------------------------------------------------------------- meeting room table (east)
  const mt = new THREE.Group(); mt.position.set(17, 0, 5); world.add(mt);
  rbox(mt, 4.2, 0.06, 1.5, 0.03, M.walnut, 0, 0.75, 0);
  boxAt(mt, 0.1, 0.72, 0.9, M.metal, -1.6, 0.36, 0); boxAt(mt, 0.1, 0.72, 0.9, M.metal, 1.6, 0.36, 0);
  for (const sx of [-1.3, 0, 1.3]) for (const sz of [-1, 1]) {
    const c = officeChair('#2a2a2e'); c.position.set(sx, 0, sz * 1.05); c.rotation.y = sz > 0 ? 0 : Math.PI; mt.add(c);
  }
  const lamp = mesh(new THREE.CylinderGeometry(0.6, 0.6, 0.06, 32), M.lightStrip);
  lamp.position.set(17, H - 0.6, 5); out.ceiling.add(lamp);

  // ---------------------------------------------------------------- server rack (tech)
  const rack = new THREE.Group(); rack.position.set(13.5, 0, 14.9); world.add(rack);
  for (let r = 0; r < 3; r++) {
    const x = r * 0.75;
    boxAt(rack, 0.7, 2.1, 0.9, M.black, x, 1.05, 0);
    for (let u = 0; u < 14; u++) {
      boxAt(rack, 0.62, 0.11, 0.02, M.metal, x, 0.25 + u * 0.13, -0.455, { cast: false });
      for (let l = 0; l < 3; l++) {
        const led = new THREE.Mesh(new THREE.BoxGeometry(0.018, 0.018, 0.01), new THREE.MeshBasicMaterial({ color: new THREE.Color(0.2, 4, 0.4) }));
        led.position.set(x - 0.25 + l * 0.04, 0.25 + u * 0.13, -0.468);
        rack.add(led);
        out.leds.push(led);
      }
    }
  }
  rack.rotation.y = 0;

  // ---------------------------------------------------------------- lounge + kitchen (SW)
  const rug3 = mesh(new THREE.PlaneGeometry(7, 5), M.rug, { cast: false });
  rug3.rotation.x = -Math.PI / 2; rug3.position.set(-16, 0.006, 10); world.add(rug3);
  sofa(world, -16, 12.3, Math.PI, 3.2);
  sofa(world, -19.6, 9.6, Math.PI / 2, 2.2);
  const table = rbox(world, 1.6, 0.06, 0.8, 0.03, M.walnut, -16, 0.4, 9.8);
  table.castShadow = true;
  for (const sx of [-1, 1]) boxAt(world, 0.05, 0.38, 0.6, M.chrome, -16 + sx * 0.7, 0.19, 9.8);
  plant(world, -21, 15, 1.4);
  plant(world, -12.6, 15.1, 1.1);
  plant(world, 21, 15, 1.3);
  plant(world, -4, -4.4, 1.0);
  plant(world, 4, -4.4, 1.0);
  // kitchen counter + coffee machine
  const k = new THREE.Group(); k.position.set(-4, 0, 15.2); world.add(k);
  boxAt(k, 5, 0.9, 0.7, M.whiteDesk, 0, 0.45, 0);
  rbox(k, 5.1, 0.05, 0.75, 0.02, new THREE.MeshStandardMaterial({ color: '#2b2b2e', roughness: 0.15, metalness: 0.2 }), 0, 0.92, 0);
  rbox(k, 0.4, 0.45, 0.4, 0.03, M.chrome, -1.6, 1.17, 0);
  boxAt(k, 0.9, 2.1, 0.72, M.alu, 2.9, 1.05, 0);
  for (let i = 0; i < 3; i++) {
    const stool = new THREE.Group(); stool.position.set(-1 + i * 1, 0, -0.75); k.add(stool);
    const seat = mesh(new THREE.CylinderGeometry(0.2, 0.2, 0.06, 20), M.leather); seat.position.y = 0.72; stool.add(seat);
    const leg = mesh(new THREE.CylinderGeometry(0.03, 0.03, 0.7, 10), M.chrome); leg.position.y = 0.36; stool.add(leg);
    const base = mesh(new THREE.CylinderGeometry(0.18, 0.18, 0.02, 20), M.chrome); base.position.y = 0.01; stool.add(base);
  }
  // elevator doors on the south wall
  const elev = new THREE.Group(); elev.position.set(7, 0, ROOM.z1 - 0.02); world.add(elev);
  boxAt(elev, 2.0, 2.7, 0.06, M.chrome, 0, 1.35, 0);
  boxAt(elev, 0.02, 2.7, 0.08, M.black, 0, 1.35, 0);
  out.cutaways.push({ obj: elev, hide: (c) => c.z > ROOM.z1 });

  // neon sign on the west wall
  const neon = new THREE.Mesh(new THREE.PlaneGeometry(5.6, 1.4), new THREE.MeshBasicMaterial({ map: neonTexture(COMPANY, '#ff3cac'), transparent: true, toneMapped: false, color: new THREE.Color(2.2, 2.2, 2.2), depthWrite: false }));
  neon.position.set(ROOM.x0 + 0.02, 2.8, 4); neon.rotation.y = Math.PI / 2;
  world.add(neon);
  out.cutaways.push({ obj: neon, hide: (c) => c.x < ROOM.x0 });
  const neonLight = new THREE.PointLight('#ff3cac', 4, 8, 1.5);
  neonLight.position.set(ROOM.x0 + 1, 2.8, 4); world.add(neonLight);
  out.neonLight = neonLight;

  // ---------------------------------------------------------------- outside
  const sky = makeSky();
  scene.add(sky.mesh);
  out.sky = sky;
  const city = makeCity();
  scene.add(city.group);
  out.city = city;

  // dust motes floating in the light
  const n = 600, pos = new Float32Array(n * 3);
  for (let i = 0; i < n; i++) { pos[i * 3] = (Math.random() - 0.5) * 42; pos[i * 3 + 1] = Math.random() * H; pos[i * 3 + 2] = (Math.random() - 0.5) * 30; }
  const dg = new THREE.BufferGeometry(); dg.setAttribute('position', new THREE.BufferAttribute(pos, 3));
  const dust = new THREE.Points(dg, new THREE.PointsMaterial({ color: '#ffe2b8', size: 0.012, transparent: true, opacity: 0.3, depthWrite: false, blending: THREE.AdditiveBlending }));
  world.add(dust);
  out.dust = dust;

  return out;
}
