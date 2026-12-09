// Procedural textures (no external image files needed).
import * as THREE from 'three';

export function makeCanvas(w, h) {
  const c = document.createElement('canvas');
  c.width = w; c.height = h;
  return c;
}

function rand(seed) {
  let s = seed >>> 0;
  return () => {
    s = (s * 1664525 + 1013904223) >>> 0;
    return s / 4294967296;
  };
}

function finish(canvas, repeatX = 1, repeatY = 1, srgb = true) {
  const t = new THREE.CanvasTexture(canvas);
  t.wrapS = t.wrapT = THREE.RepeatWrapping;
  t.repeat.set(repeatX, repeatY);
  t.anisotropy = 8;
  if (srgb) t.colorSpace = THREE.SRGBColorSpace;
  return t;
}

// Wooden planks floor / furniture.
export function woodTexture({ base = [120, 82, 52], planks = 10, size = 1024, seed = 7, repeat = [1, 1] } = {}) {
  const c = makeCanvas(size, size);
  const g = c.getContext('2d');
  const r = rand(seed);
  const ph = size / planks;
  for (let i = 0; i < planks; i++) {
    let x = 0;
    while (x < size) {
      const len = size * (0.35 + r() * 0.6);
      const k = 0.78 + r() * 0.36;
      g.fillStyle = `rgb(${base[0] * k | 0},${base[1] * k | 0},${base[2] * k | 0})`;
      g.fillRect(x, i * ph, len, ph);
      // grain
      for (let j = 0; j < 26; j++) {
        const y = i * ph + r() * ph;
        g.strokeStyle = `rgba(${r() < 0.5 ? '40,22,10' : '255,230,200'},${0.05 + r() * 0.08})`;
        g.lineWidth = 0.6 + r() * 1.6;
        g.beginPath();
        g.moveTo(x, y);
        for (let s = 0; s <= 8; s++) g.lineTo(x + (len * s) / 8, y + Math.sin(s * 1.3 + r() * 2) * 2.5);
        g.stroke();
      }
      g.fillStyle = 'rgba(20,10,4,0.55)';
      g.fillRect(x + len - 1.5, i * ph, 2, ph);
      x += len;
    }
    g.fillStyle = 'rgba(20,10,4,0.6)';
    g.fillRect(0, i * ph, size, 2);
  }
  return finish(c, repeat[0], repeat[1]);
}

// Subtle noise texture (concrete, fabric, wall plaster).
export function noiseTexture({ base = [200, 200, 200], amount = 18, size = 512, seed = 3, repeat = [1, 1] } = {}) {
  const c = makeCanvas(size, size);
  const g = c.getContext('2d');
  const img = g.createImageData(size, size);
  const r = rand(seed);
  for (let i = 0; i < size * size; i++) {
    const n = (r() - 0.5) * amount;
    img.data[i * 4] = base[0] + n;
    img.data[i * 4 + 1] = base[1] + n;
    img.data[i * 4 + 2] = base[2] + n;
    img.data[i * 4 + 3] = 255;
  }
  g.putImageData(img, 0, 0);
  // soft blotches
  for (let i = 0; i < 40; i++) {
    g.fillStyle = `rgba(${r() < 0.5 ? '0,0,0' : '255,255,255'},0.025)`;
    g.beginPath();
    g.arc(r() * size, r() * size, 20 + r() * 80, 0, Math.PI * 2);
    g.fill();
  }
  return finish(c, repeat[0], repeat[1]);
}

// City tower facade: color map + emissive (lit windows) map.
export function facadeTextures(seed = 11) {
  const size = 512, n = 16, cell = size / n;
  const col = makeCanvas(size, size), emi = makeCanvas(size, size);
  const gc = col.getContext('2d'), ge = emi.getContext('2d');
  const r = rand(seed);
  gc.fillStyle = '#20242c'; gc.fillRect(0, 0, size, size);
  ge.fillStyle = '#000'; ge.fillRect(0, 0, size, size);
  const warm = ['#ffd9a0', '#ffe8c4', '#ffc47a', '#fff4dd'];
  const cool = ['#cfe3ff', '#b8d4ff', '#e6f0ff'];
  for (let y = 0; y < n; y++) {
    for (let x = 0; x < n; x++) {
      const px = x * cell + 3, py = y * cell + 4, w = cell - 6, h = cell - 8;
      gc.fillStyle = `rgb(${50 + r() * 25},${62 + r() * 25},${80 + r() * 30})`;
      gc.fillRect(px, py, w, h);
      if (r() < (y % 5 === 0 ? 0.08 : 0.22) && !(x === 0 && y === 0)) {
        const pal = r() < 0.75 ? warm : cool;
        ge.fillStyle = pal[(r() * pal.length) | 0];
        ge.globalAlpha = 0.55 + r() * 0.45;
        ge.fillRect(px, py, w, h);
        ge.globalAlpha = 1;
      }
    }
  }
  // keep pixel (0,0) dark: roofs sample it
  gc.fillStyle = '#1a1d22'; gc.fillRect(0, 0, 3, 3);
  ge.fillStyle = '#000'; ge.fillRect(0, 0, cell, cell);
  return { map: finish(col), emissive: finish(emi) };
}

// Ground far below: road grid with street lights.
export function cityGroundTexture() {
  const size = 1024;
  const c = makeCanvas(size, size), e = makeCanvas(size, size);
  const g = c.getContext('2d'), ge = e.getContext('2d');
  g.fillStyle = '#16181c'; g.fillRect(0, 0, size, size);
  ge.fillStyle = '#000'; ge.fillRect(0, 0, size, size);
  const r = rand(5);
  const block = size / 4;
  for (let i = 0; i < 4; i++) {
    const p = i * block;
    g.fillStyle = '#2a2c30';
    g.fillRect(p, 0, 26, size); g.fillRect(0, p, size, 26);
    for (let k = 0; k < size; k += 22) {
      ge.fillStyle = r() < 0.5 ? '#ffb45a' : '#ffd08a';
      ge.fillRect(p + 2, k, 4, 4); ge.fillRect(p + 20, k + 11, 4, 4);
      ge.fillRect(k, p + 2, 4, 4); ge.fillRect(k + 11, p + 20, 4, 4);
      if (r() < 0.12) { ge.fillStyle = '#ff3030'; ge.fillRect(p + 9, k, 3, 6); }
      if (r() < 0.12) { ge.fillStyle = '#fff6e0'; ge.fillRect(k, p + 12, 6, 3); }
    }
  }
  return { map: finish(c, 30, 30), emissive: finish(e, 30, 30) };
}

// Glowing neon text sign.
export function neonTexture(text, color = '#ff3cac', font = 'bold 120px "Segoe UI", Arial') {
  const c = makeCanvas(1024, 256);
  const g = c.getContext('2d');
  g.clearRect(0, 0, 1024, 256);
  g.font = font;
  g.textAlign = 'center'; g.textBaseline = 'middle';
  g.shadowColor = color; g.shadowBlur = 40;
  g.fillStyle = color;
  for (let i = 0; i < 3; i++) g.fillText(text, 512, 128);
  g.shadowBlur = 0; g.fillStyle = '#fff';
  g.globalAlpha = 0.85;
  g.fillText(text, 512, 128);
  return finish(c);
}

// Plain label plate (desk signs, name plates).
export function plateTexture(text, bg = '#111', fg = '#fff', accent = null) {
  const c = makeCanvas(512, 128);
  const g = c.getContext('2d');
  g.fillStyle = bg; g.fillRect(0, 0, 512, 128);
  if (accent) { g.fillStyle = accent; g.fillRect(0, 0, 14, 128); }
  g.fillStyle = fg;
  g.font = 'bold 54px "Segoe UI", Arial';
  g.textAlign = 'center'; g.textBaseline = 'middle';
  g.fillText(text, 262, 66);
  return finish(c);
}
