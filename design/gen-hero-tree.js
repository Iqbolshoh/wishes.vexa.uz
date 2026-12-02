// Generates design/hero-tree.svg — the rich illustrated tree used by the
// OG cover, the bot avatar background and the Story card background.
// Usage: node design/gen-hero-tree.js > design/hero-tree.svg
const cx = 200;
const tiers = [
  { apex: 70, by: 170, half: 72, grad: 't1' },
  { apex: 118, by: 256, half: 108, grad: 't2' },
  { apex: 176, by: 350, half: 142, grad: 't3' },
  { apex: 246, by: 442, half: 178, grad: 't4' },
];
const f = (n) => Number(n.toFixed(1));
function scallopPath(t, n) {
  const lx = cx - t.half, rx = cx + t.half, step = (rx - lx) / n;
  let d = `M${cx} ${t.apex} L${f(lx)} ${t.by}`;
  for (let i = 0; i < n; i++) {
    const x0 = lx + step * i, x1 = x0 + step;
    d += ` Q${f((x0 + x1) / 2)} ${t.by + 16} ${f(x1)} ${t.by}`;
  }
  return d + ' Z';
}
function shadePath(t, n) {
  const rx = cx + t.half, step = (t.half * 2) / n;
  let d = `M${cx} ${t.apex} L${cx} ${t.by + 6}`;
  for (let i = n / 2; i < n; i++) {
    const x0 = cx - t.half + step * i, x1 = x0 + step;
    d += ` Q${f((x0 + x1) / 2)} ${t.by + 16} ${f(x1)} ${t.by}`;
  }
  return d + ' Z';
}
function trimPath(t, n) {
  const lx = cx - t.half, step = (t.half * 2) / n;
  let d = `M${f(lx + 4)} ${t.by - 2}`;
  for (let i = 0; i < n; i++) {
    const x0 = lx + step * i, x1 = x0 + step;
    d += ` Q${f((x0 + x1) / 2)} ${t.by + 12} ${f(x1 - (i === n - 1 ? 4 : 0))} ${t.by - 2}`;
  }
  return d;
}
const q = (p0, p1, p2, t) => ({
  x: (1 - t) ** 2 * p0.x + 2 * (1 - t) * t * p1.x + t * t * p2.x,
  y: (1 - t) ** 2 * p0.y + 2 * (1 - t) * t * p1.y + t * t * p2.y,
});
const bulbColors = ['#fde047', '#f87171', '#4ade80', '#60a5fa', '#f0abfc'];
let garlands = '', bulbs = '', ci = 0;
tiers.forEach((t, i) => {
  const p0 = { x: cx - t.half * 0.82, y: t.by - 26 };
  const p2 = { x: cx + t.half * 0.82, y: t.by - 40 - i * 2 };
  const p1 = { x: cx, y: t.by + 10 };
  garlands += `<path d="M${f(p0.x)} ${f(p0.y)} Q${f(p1.x)} ${f(p1.y)} ${f(p2.x)} ${f(p2.y)}" fill="none" stroke="#1f2937" stroke-width="1.6" opacity="0.7"/>`;
  const count = 5 + i * 2;
  for (let k = 0; k < count; k++) {
    const p = q(p0, p1, p2, (k + 0.5) / count);
    const c = bulbColors[ci++ % bulbColors.length];
    bulbs += `<circle cx="${f(p.x)}" cy="${f(p.y)}" r="9" fill="${c}" opacity="0.35" filter="url(#blur4)"/>`;
    bulbs += `<circle cx="${f(p.x)}" cy="${f(p.y)}" r="4" fill="${c}"/><circle cx="${f(p.x - 1.2)}" cy="${f(p.y - 1.2)}" r="1.4" fill="#fff" opacity="0.8"/>`;
  }
});
const baubles = [
  [176, 138, 10, 'bR'], [226, 146, 9, 'bB'],
  [150, 214, 12, 'bG'], [210, 226, 11, 'bR'], [262, 208, 11, 'bP'],
  [126, 310, 13, 'bB'], [184, 322, 12, 'bG'], [246, 318, 13, 'bR'], [300, 302, 12, 'bG'],
  [96, 408, 14, 'bR'], [160, 418, 13, 'bB'], [222, 414, 14, 'bG'], [282, 406, 13, 'bP'], [336, 396, 13, 'bR'],
];
let bb = '';
for (const [x, y, r, g] of baubles) {
  bb += `<g><rect x="${x - 3}" y="${y - r - 5}" width="6" height="5" rx="1.5" fill="#fcd34d"/><circle cx="${x}" cy="${y}" r="${r}" fill="url(#${g})"/><ellipse cx="${f(x - r * 0.35)}" cy="${f(y - r * 0.4)}" rx="${f(r * 0.28)}" ry="${f(r * 0.4)}" transform="rotate(-30 ${f(x - r * 0.35)} ${f(y - r * 0.4)})" fill="#fff" opacity="0.55"/></g>`;
}
const star = Array.from({ length: 10 }, (_, k) => {
  const a = (-90 + 36 * k) * Math.PI / 180, rr = k % 2 ? 13 : 32;
  return `${f(cx + Math.cos(a) * rr)},${f(48 + Math.sin(a) * rr)}`;
}).join(' ');
let rays = '';
for (let k = 0; k < 12; k++) {
  const a = (k * 30) * Math.PI / 180;
  rays += `<line x1="${f(cx + Math.cos(a) * 40)}" y1="${f(48 + Math.sin(a) * 40)}" x2="${f(cx + Math.cos(a) * (k % 2 ? 58 : 72))}" y2="${f(48 + Math.sin(a) * (k % 2 ? 58 : 72))}" stroke="#fde68a" stroke-width="${k % 2 ? 2 : 3}" stroke-linecap="round" opacity="0.55"/>`;
}
const grad = (id, a, b) => `<linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${a}"/><stop offset="1" stop-color="${b}"/></linearGradient>`;
const ball = (id, light, mid, dark) => `<radialGradient id="${id}" cx="35%" cy="30%" r="75%"><stop offset="0" stop-color="${light}"/><stop offset="0.5" stop-color="${mid}"/><stop offset="1" stop-color="${dark}"/></radialGradient>`;
const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -40 400 560">
<defs>
${grad('t1', '#4ade80', '#16a34a')}${grad('t2', '#34d399', '#059669')}${grad('t3', '#22c55e', '#047857')}${grad('t4', '#16a34a', '#065f46')}
${ball('bR', '#fecaca', '#ef4444', '#991b1b')}${ball('bG', '#fef3c7', '#f59e0b', '#92400e')}${ball('bB', '#e0f2fe', '#38bdf8', '#1e40af')}${ball('bP', '#f5d0fe', '#c084fc', '#6b21a8')}
<linearGradient id="gold" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fffbeb"/><stop offset="0.45" stop-color="#fcd34d"/><stop offset="1" stop-color="#f59e0b"/></linearGradient>
<radialGradient id="glow" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#fde68a" stop-opacity="0.85"/><stop offset="0.4" stop-color="#f59e0b" stop-opacity="0.25"/><stop offset="1" stop-color="#f59e0b" stop-opacity="0"/></radialGradient>
<radialGradient id="aura" cx="50%" cy="55%" r="50%"><stop offset="0" stop-color="#34d399" stop-opacity="0.22"/><stop offset="1" stop-color="#34d399" stop-opacity="0"/></radialGradient>
<filter id="blur4" x="-1" y="-1" width="3" height="3"><feGaussianBlur stdDeviation="4"/></filter>
</defs>
<ellipse cx="200" cy="280" rx="200" ry="240" fill="url(#aura)"/>
<ellipse cx="200" cy="492" rx="190" ry="26" fill="#e0f2fe" opacity="0.16"/>
<ellipse cx="200" cy="486" rx="150" ry="14" fill="#000" opacity="0.28"/>
<rect x="176" y="436" width="48" height="50" rx="8" fill="#78350f"/><rect x="176" y="436" width="22" height="50" rx="8" fill="#a16207" opacity="0.7"/>
${tiers.slice().reverse().map((t) => `<path d="${scallopPath(t, 8)}" fill="url(#${t.grad})"/><path d="${shadePath(t, 8)}" fill="#022c22" opacity="0.2"/><path d="${trimPath(t, 8)}" fill="none" stroke="#f0f9ff" stroke-width="5" stroke-linecap="round" opacity="0.75"/>`).join('\n')}
${garlands}
${bb}
${bulbs}
<g><rect x="70" y="446" width="62" height="46" rx="6" fill="#dc2626"/><rect x="66" y="440" width="70" height="14" rx="4" fill="#ef4444"/><rect x="96" y="440" width="10" height="52" fill="#fcd34d"/><path d="M101 440 C88 422 74 428 82 438 Z M101 440 C114 422 128 428 120 438 Z" fill="#fcd34d"/></g>
<g><rect x="268" y="456" width="56" height="36" rx="6" fill="#2563eb"/><rect x="264" y="450" width="64" height="12" rx="4" fill="#3b82f6"/><rect x="291" y="450" width="10" height="42" fill="#f8fafc"/><path d="M296 450 C284 434 272 440 279 448 Z M296 450 C308 434 320 440 313 448 Z" fill="#f8fafc"/></g>
<g><rect x="322" y="466" width="40" height="26" rx="5" fill="#16a34a"/><rect x="319" y="462" width="46" height="9" rx="3" fill="#22c55e"/><rect x="338" y="462" width="8" height="30" fill="#fcd34d"/></g>
<circle cx="200" cy="48" r="80" fill="url(#glow)"/>
${rays}
<polygon points="${star}" fill="url(#gold)" stroke="#fffbeb" stroke-width="3" stroke-linejoin="round"/>
<circle cx="200" cy="46" r="6" fill="#fffbeb" opacity="0.9"/>
</svg>`;
process.stdout.write(svg + '\n');
