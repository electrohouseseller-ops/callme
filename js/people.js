// Stylised but realistic-proportioned people built from primitives, with
// sit / stand / walk / inspect poses and smooth blending between them.
import * as THREE from 'three';

const capsule = (r, l) => new THREE.CapsuleGeometry(r, l, 6, 14);
const sphere = (r) => new THREE.SphereGeometry(r, 24, 16);
const box = (x, y, z) => new THREE.BoxGeometry(x, y, z);
const mat = (color, roughness = 0.75, metalness = 0) =>
  new THREE.MeshStandardMaterial({ color, roughness, metalness });

function shadowed(m) { m.castShadow = true; m.receiveShadow = true; return m; }

export class Person {
  constructor(o = {}) {
    const {
      skin = '#c99b7a', shirt = '#3a4a6b', pants = '#23262d', shoes = '#121212',
      hair = '#2b1d14', hairStyle = 'short', jacket = null, tie = null,
      headphones = null, glasses = false, id = null,
    } = o;
    this.id = id;
    const mSkin = mat(skin, 0.55);
    const mShirt = mat(shirt, 0.8);
    const mTop = jacket ? mat(jacket, 0.6) : mShirt;
    const mPants = mat(pants, 0.8);
    const mShoes = mat(shoes, 0.35, 0.1);
    const mHair = mat(hair, 0.6);

    this.root = new THREE.Group();
    this.root.userData.agentId = id;
    const pelvis = (this.pelvis = new THREE.Group());
    pelvis.position.y = 0.93;
    this.root.add(pelvis);

    const hips = shadowed(new THREE.Mesh(capsule(0.12, 0.14), mPants));
    hips.rotation.z = Math.PI / 2; hips.scale.set(1, 1, 0.85);
    pelvis.add(hips);

    const spine = (this.spine = new THREE.Group());
    spine.position.y = 0.04;
    pelvis.add(spine);
    const torso = shadowed(new THREE.Mesh(capsule(0.15, 0.3), mTop));
    torso.position.y = 0.3; torso.scale.set(1.28, 1, 0.78);
    spine.add(torso);
    if (jacket) {
      const shirtPanel = new THREE.Mesh(box(0.11, 0.3, 0.02), mShirt);
      shirtPanel.position.set(0, 0.42, 0.115);
      spine.add(shirtPanel);
      if (tie) {
        const t = new THREE.Mesh(box(0.045, 0.26, 0.015), mat(tie, 0.5));
        t.position.set(0, 0.4, 0.127);
        spine.add(t);
      }
    }
    const neck = new THREE.Mesh(new THREE.CylinderGeometry(0.045, 0.05, 0.1, 12), mSkin);
    neck.position.y = 0.64;
    spine.add(neck);

    const head = (this.head = new THREE.Group());
    head.position.y = 0.76;
    spine.add(head);
    const skull = shadowed(new THREE.Mesh(sphere(0.105), mSkin));
    skull.scale.set(0.92, 1.1, 1);
    head.add(skull);
    const eyeM = mat('#15110e', 0.2);
    const eyeWhite = mat('#f4efe9', 0.3);
    for (const sx of [-1, 1]) {
      const w = new THREE.Mesh(sphere(0.016), eyeWhite);
      w.position.set(sx * 0.035, 0.012, 0.088); w.scale.z = 0.5;
      head.add(w);
      const e = new THREE.Mesh(sphere(0.009), eyeM);
      e.position.set(sx * 0.035, 0.012, 0.096);
      head.add(e);
      const brow = new THREE.Mesh(box(0.03, 0.006, 0.01), mHair);
      brow.position.set(sx * 0.035, 0.04, 0.095);
      head.add(brow);
      const ear = new THREE.Mesh(sphere(0.022), mSkin);
      ear.position.set(sx * 0.097, 0, 0); ear.scale.set(0.5, 1, 0.8);
      head.add(ear);
    }
    const nose = new THREE.Mesh(sphere(0.018), mSkin);
    nose.position.set(0, -0.01, 0.103); nose.scale.set(0.8, 1, 0.9);
    head.add(nose);
    const mouth = new THREE.Mesh(box(0.035, 0.006, 0.01), mat('#7a3f36', 0.6));
    mouth.position.set(0, -0.05, 0.094);
    head.add(mouth);

    // Hair
    const cap = shadowed(new THREE.Mesh(sphere(0.112), mHair));
    cap.position.set(0, 0.03, -0.012); cap.scale.set(0.98, 0.82, 1.04);
    head.add(cap);
    if (hairStyle === 'long') {
      const back = shadowed(new THREE.Mesh(new THREE.BoxGeometry(0.21, 0.3, 0.07), mHair));
      back.position.set(0, -0.1, -0.075);
      head.add(back);
      for (const sx of [-1, 1]) {
        const side = new THREE.Mesh(box(0.035, 0.24, 0.08), mHair);
        side.position.set(sx * 0.1, -0.06, -0.01);
        head.add(side);
      }
    } else if (hairStyle === 'bun') {
      const bun = shadowed(new THREE.Mesh(sphere(0.05), mHair));
      bun.position.set(0, 0.1, -0.09);
      head.add(bun);
    } else if (hairStyle === 'cap') {
      const c = new THREE.Mesh(sphere(0.116), mat('#111', 0.5));
      c.position.set(0, 0.035, -0.005); c.scale.set(1, 0.72, 1.05);
      head.add(c);
      const brim = new THREE.Mesh(box(0.16, 0.012, 0.1), mat('#111', 0.5));
      brim.position.set(0, 0.04, 0.11); brim.rotation.x = 0.15;
      head.add(brim);
    }
    if (headphones) {
      const hm = mat(headphones, 0.35, 0.4);
      const band = new THREE.Mesh(new THREE.TorusGeometry(0.118, 0.012, 8, 24, Math.PI), hm);
      band.position.y = 0.01; band.rotation.z = 0;
      head.add(band);
      for (const sx of [-1, 1]) {
        const cup = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.04, 0.03, 16), hm);
        cup.rotation.z = Math.PI / 2; cup.position.set(sx * 0.115, 0, 0);
        head.add(cup);
      }
    }
    if (glasses) {
      const gm = mat('#111', 0.3, 0.6);
      for (const sx of [-1, 1]) {
        const ring = new THREE.Mesh(new THREE.TorusGeometry(0.022, 0.004, 6, 16), gm);
        ring.position.set(sx * 0.036, 0.012, 0.1);
        head.add(ring);
      }
      const bridge = new THREE.Mesh(box(0.025, 0.004, 0.004), gm);
      bridge.position.set(0, 0.015, 0.102);
      head.add(bridge);
    }

    // Arms
    this.arms = [];
    for (const sx of [-1, 1]) {
      const ua = new THREE.Group();
      ua.position.set(sx * 0.23, 0.55, 0);
      spine.add(ua);
      const uam = shadowed(new THREE.Mesh(capsule(0.052, 0.22), mTop));
      uam.position.y = -0.15;
      ua.add(uam);
      const fa = new THREE.Group();
      fa.position.y = -0.3;
      ua.add(fa);
      const fam = shadowed(new THREE.Mesh(capsule(0.045, 0.2), mTop));
      fam.position.y = -0.13;
      fa.add(fam);
      const hand = shadowed(new THREE.Mesh(sphere(0.048), mSkin));
      hand.position.y = -0.29; hand.scale.set(0.8, 1.15, 0.55);
      fa.add(hand);
      this.arms.push({ ua, fa, side: sx });
    }
    // Legs
    this.legs = [];
    for (const sx of [-1, 1]) {
      const th = new THREE.Group();
      th.position.set(sx * 0.095, -0.02, 0);
      pelvis.add(th);
      const thm = shadowed(new THREE.Mesh(capsule(0.075, 0.3), mPants));
      thm.position.y = -0.22;
      th.add(thm);
      const sh = new THREE.Group();
      sh.position.y = -0.44;
      th.add(sh);
      const shm = shadowed(new THREE.Mesh(capsule(0.06, 0.32), mPants));
      shm.position.y = -0.22;
      sh.add(shm);
      const shoe = shadowed(new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.07, 0.25), mShoes));
      shoe.position.set(0, -0.45, 0.05);
      sh.add(shoe);
      this.legs.push({ th, sh, side: sx });
    }

    this.pose = 'stand';
    this.walkPhase = 0;
    this.walkSpeed = 0;
    this.seed = Math.random() * 100;
    this.cur = this._target(0);
  }

  _target(t) {
    const p = this.pose;
    const T = {
      pelvisY: 0.93, spine: 0, headX: 0, headY: 0,
      thigh: [0, 0], shin: [0, 0], ua: [0.04, 0.04], uaZ: [-0.09, 0.09], fa: [-0.15, -0.15],
    };
    const s = this.seed;
    if (p === 'sit') {
      T.pelvisY = 0.55; T.spine = 0.06;
      T.thigh = [-1.5, -1.5]; T.shin = [1.45, 1.55];
      T.ua = [-0.42, -0.42]; T.uaZ = [0.16, -0.16];
      T.fa = [-1.05 + Math.sin(t * 13 + s) * 0.07, -1.05 + Math.sin(t * 11.3 + s + 1) * 0.07];
      T.headX = 0.1 + Math.sin(t * 0.7 + s) * 0.04;
      T.headY = Math.sin(t * 0.33 + s) * 0.18;
    } else if (p === 'walk') {
      const ph = this.walkPhase;
      const a = 0.5;
      T.thigh = [Math.sin(ph) * a, -Math.sin(ph) * a];
      T.shin = [Math.max(0, -Math.sin(ph + 0.9)) * 0.75, Math.max(0, Math.sin(ph + 0.9)) * 0.75];
      T.ua = [-Math.sin(ph) * 0.35, Math.sin(ph) * 0.35]; // arms swing opposite to legs
      T.fa = [-0.35, -0.35];
      T.pelvisY = 0.93 + Math.abs(Math.cos(ph)) * 0.025;
      T.spine = 0.04;
    } else if (p === 'inspect') {
      // right hand points at the screen, left hand on hip
      T.ua = [0.1, -1.05 + Math.sin(t * 1.6) * 0.08];
      T.uaZ = [-0.55, 0.05];
      T.fa = [-1.7, -0.25];
      T.spine = 0.12;
      T.headX = 0.2;
      T.headY = Math.sin(t * 0.8) * 0.12;
    } else if (p === 'talk') {
      T.ua = [-0.3 + Math.sin(t * 3) * 0.15, -0.3 + Math.sin(t * 2.6 + 1) * 0.15];
      T.fa = [-1.1, -1.0];
      T.headY = Math.sin(t * 1.4) * 0.2;
    } else {
      T.headY = Math.sin(t * 0.4 + s) * 0.25;
    }
    return T;
  }

  update(dt, t) {
    if (this.pose === 'walk') this.walkPhase += dt * this.walkSpeed * 5.2;
    const T = this._target(t);
    const c = this.cur;
    const k = Math.min(1, dt * 7);
    const lerp = (a, b) => a + (b - a) * k;
    c.pelvisY = lerp(c.pelvisY, T.pelvisY);
    c.spine = lerp(c.spine, T.spine);
    c.headX = lerp(c.headX, T.headX);
    c.headY = lerp(c.headY, T.headY);
    for (let i = 0; i < 2; i++) {
      c.thigh[i] = lerp(c.thigh[i], T.thigh[i]);
      c.shin[i] = lerp(c.shin[i], T.shin[i]);
      c.ua[i] = lerp(c.ua[i], T.ua[i]);
      c.uaZ[i] = lerp(c.uaZ[i], T.uaZ[i]);
      c.fa[i] = lerp(c.fa[i], T.fa[i]);
    }
    // breathing
    const breath = Math.sin(t * 1.8 + this.seed) * 0.006;
    this.pelvis.position.y = c.pelvisY;
    this.spine.rotation.x = c.spine;
    this.spine.scale.set(1, 1 + breath, 1 + breath * 2);
    this.head.rotation.set(c.headX, c.headY, 0);
    this.legs.forEach((l, i) => { l.th.rotation.x = c.thigh[i]; l.sh.rotation.x = c.shin[i]; });
    this.arms.forEach((a, i) => { a.ua.rotation.x = c.ua[i]; a.ua.rotation.z = c.uaZ[i]; a.fa.rotation.x = c.fa[i]; });
  }
}
