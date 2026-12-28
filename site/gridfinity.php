<?php
/* /gridfinity-tasarim: Gridfinity kutu ve taban plakası tasarlayıcı. Veritabanı gerektirmez; model tarayıcıda oluşturulur.
   Kaynak: Masaüstü/Claude/gridfinity-tasarim/index.html (tek başına çalışan sürüm). */
require __DIR__.'/arac-ortak.php';
echo aracBas('Gridfinity Kutu ve Taban Plakası Tasarlama', 'Ücretsiz Gridfinity tasarlayıcı: kutu boyutunu, bölmeleri, etiket rafını, mıknatıs ve vida yuvalarını seçin, çekmecenize göre taban plakası hesaplayın; 3D önizleyip STL indirin.', '/gridfinity-tasarim');
?>
<!--
  Gridfinity kutu ve taban plakası tasarlayıcı. Tek dosya; tarayıcıda çalışır.
  Geometri: manifold-3d (WASM, her zaman kapalı/sağlam katı), görüntü: three.js.
  Ölçüler Gridfinity standardı: 42 mm ızgara, 7 mm yükseklik birimi, 0,5 mm boşluk,
  ayak profili 0,8 pah + 1,8 düz + 2,15 pah (4,75 mm), istifleme dudağı 0,7 + 1,8 + 1,9 (üstü 0,8 mm düz kesilir),
  taban plakası profili 0,7 + 1,8 + 2,15 (4,65 mm). Ölçüler gridfinity-kap/src/gridfinity_bin.py ile aynıdır.
-->
<script type="application/ld+json">{"@context":"https://schema.org","@type":"WebApplication","name":"Gridfinity Kutu ve Taban Plakası Tasarlayıcı","url":"https://mikro3datolye.com.tr/gridfinity-tasarim","description":"Ölçüsünü seçtiğiniz Gridfinity kutuyu (bölme, etiket rafı, kepçe, mıknatıs ve vida yuvası) ve çekmeceye göre taban plakasını 3D önizleyip STL olarak indirin.","applicationCategory":"DesignApplication","operatingSystem":"Web","inLanguage":"tr","image":"https://mikro3datolye.com.tr/og-araclar.png","offers":{"@type":"Offer","price":"0","priceCurrency":"TRY"},"publisher":{"@type":"Organization","name":"Mikro 3D Atölye","url":"https://mikro3datolye.com.tr/"}}</script>
<script type="importmap">
{ "imports": {
  "three": "https://cdn.jsdelivr.net/npm/three@0.187.0/build/three.module.js",
  "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.187.0/examples/jsm/",
  "manifold": "https://cdn.jsdelivr.net/npm/manifold-3d@4.0.0/manifold.js"
} }
</script>
<style>
.gf{color-scheme:dark}
.gf{--gf-ust:76px}
@media(max-width:640px){.gf{--gf-ust:64px}}
.gf{--bg:#14131c;--pn:#1d1c28;--pn2:#262535;--ln:#34334a;--tx:#ecebf5;--mu:#a9a7bf;--ac:#ffc531;--on:#2b1f00;--ok:#5bd08a;--er:#ff8a9a}
.gf{background:var(--bg);color:var(--tx);font:14px/1.45 system-ui,-apple-system,"Segoe UI",sans-serif}
.gf .app{display:grid;grid-template-columns:360px 1fr;height:calc(100vh - var(--gf-ust));height:calc(100dvh - var(--gf-ust))}
.gf aside{background:var(--pn);border-right:1px solid var(--ln);overflow-y:auto;padding:16px 16px 28px}
.gf h1{font-size:1.15rem;margin:0 0 12px;letter-spacing:.01em}
.gf h1 small{display:block;font-size:.78rem;color:var(--mu);font-weight:400;margin-top:2px}
.gf .gtabs{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:14px}
.gf .gtabs button{background:var(--pn2);color:var(--mu);border:1px solid var(--ln);border-radius:8px;padding:9px 6px;font:600 .9rem inherit;cursor:pointer}
.gf .gtabs button.on{background:var(--ac);color:var(--on);border-color:var(--ac)}
.gf fieldset{border:1px solid var(--ln);border-radius:10px;padding:10px 12px 12px;margin:0 0 12px}
.gf legend{font-weight:700;font-size:.82rem;text-transform:uppercase;letter-spacing:.05em;color:var(--mu);padding:0 4px}
.gf .r{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px}
.gf .r2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.gf label.f{display:flex;flex-direction:column;gap:4px;font-size:.8rem;color:var(--mu)}
.gf input[type=number],.gf input[type=text],.gf select{width:100%;background:var(--bg);color:var(--tx);border:1px solid var(--ln);border-radius:7px;padding:7px 8px;font:500 .95rem inherit}
.gf input:focus,.gf select:focus{outline:none;border-color:var(--ac)}
.gf label.c{display:flex;align-items:center;gap:8px;margin-top:8px;font-size:.88rem;cursor:pointer}
.gf label.c input{accent-color:var(--ac);width:16px;height:16px}
.gf .hint{font-size:.76rem;color:var(--mu);margin:6px 0 0}
.gf .gbtn{display:block;width:100%;background:var(--ac);color:var(--on);border:0;border-radius:9px;padding:12px;font:800 1rem inherit;cursor:pointer;margin-top:4px}
.gf .gbtn.alt{background:var(--pn2);color:var(--tx);border:1px solid var(--ln);font-weight:600;font-size:.88rem;padding:9px}
.gf .gbtn:disabled{opacity:.5;cursor:wait}
.gf .info{background:var(--pn2);border-radius:10px;padding:10px 12px;margin-bottom:12px;font-size:.86rem}
.gf .info div{display:flex;justify-content:space-between;gap:10px;padding:2px 0}
.gf .info b{font-weight:700;text-align:right}
.gf .warn{color:var(--er)}
.gf .okc{color:var(--ok)}
.gf .saved{display:flex;flex-direction:column;gap:6px;margin-top:8px}
.gf .saved div{display:flex;gap:6px;align-items:center}
.gf .saved span{flex:1;cursor:pointer;padding:6px 8px;border-radius:7px;background:var(--bg);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.gf .saved span:hover{outline:1px solid var(--ac)}
.gf .saved button{background:none;border:0;color:var(--mu);font-size:1.2rem;cursor:pointer}
.gf main{position:relative;min-height:0}
.gf #view{position:absolute;inset:0}
.gf .ov{position:absolute;left:14px;top:12px;font-size:.8rem;color:var(--mu);pointer-events:none}
.gf .st{position:absolute;right:14px;top:12px;background:var(--pn);border:1px solid var(--ln);border-radius:8px;padding:6px 10px;font-size:.82rem}
.gf .st[hidden]{display:none}
.gf .vb{position:absolute;right:14px;bottom:14px;display:flex;gap:6px}
.gf .vb button{background:var(--pn);color:var(--tx);border:1px solid var(--ln);border-radius:8px;padding:7px 10px;cursor:pointer;font:600 .8rem inherit}
.gf [hidden]{display:none!important}
@media(max-width:820px){.gf .app{grid-template-columns:1fr;grid-template-rows:46vh auto;height:auto}.gf main{grid-row:1;height:46vh;position:sticky;top:var(--gf-ust);z-index:2;background:var(--bg)}.gf aside{grid-row:2;border-right:0}}
.gf h1{font-size:1.6rem}
.gf .ust{display:block;font-size:.8rem;color:var(--mu);margin-bottom:8px;text-decoration:none}
.gf .ust:hover{color:var(--ac)}
</style>
</head><body>

<?= aracUst('/gridfinity-tasarim') ?>

<div class="gf">
<div class="app">
<aside>
  <h1>Gridfinity Tasarım<small>Ölçüleri seçin, 3D olarak inceleyin, STL indirin</small></h1>
  <div class="gtabs"><button type="button" data-t="kutu" class="on">Kutu</button><button type="button" data-t="plaka">Taban plakası</button></div>

  <form id="fKutu" autocomplete="off" onsubmit="return false">
    <fieldset><legend>Boyut (ızgara birimi)</legend>
      <div class="r">
        <label class="f">Genişlik<input type="number" name="nx" min="1" max="12" value="2"></label>
        <label class="f">Derinlik<input type="number" name="ny" min="1" max="12" value="1"></label>
        <label class="f">Yükseklik<input type="number" name="nz" min="2" max="24" value="6"></label>
      </div>
      <p class="hint">1 birim = 42 mm; yükseklikte 1 birim = 7 mm.</p>
    </fieldset>
    <fieldset><legend>Bölmeler</legend>
      <div class="r">
        <label class="f">Yan yana<input type="number" name="cx" min="1" max="12" value="2"></label>
        <label class="f">Arka arkaya<input type="number" name="cy" min="1" max="12" value="1"></label>
        <label class="f">Kalınlık (mm)<input type="number" name="dt" min="0.6" max="3" step="0.2" value="1.2"></label>
      </div>
      <label class="f" style="margin-top:8px">Bölme duvarı üstten ne kadar alçak (mm)<input type="number" name="dg" min="0" max="60" step="1" value="0"></label>
    </fieldset>
    <fieldset><legend>Seçenekler</legend>
      <label class="c"><input type="checkbox" name="lip" checked> İstifleme dudağı (üstüne kutu oturur)</label>
      <label class="c"><input type="checkbox" name="lab"> Etiket rafı (her sıranın arkasında)</label>
      <label class="c"><input type="checkbox" name="scp"> Kepçe (önde, küçük parçaları almak için)</label>
      <label class="c"><input type="checkbox" name="mag"> Mıknatıs yuvası (6×2 mm)</label>
      <label class="c"><input type="checkbox" name="scr"> Vida deliği (M3)</label>
      <div class="r2" style="margin-top:10px">
        <label class="f">Duvar (mm)<input type="number" name="wall" min="0.8" max="2.4" step="0.2" value="1.2"></label>
        <label class="f">Taban (mm)<input type="number" name="floor" min="0.6" max="4" step="0.2" value="1.2"></label>
      </div>
    </fieldset>
  </form>

  <form id="fPlaka" autocomplete="off" onsubmit="return false" hidden>
    <fieldset><legend>Çekmece ölçüsünden hesapla</legend>
      <div class="r2">
        <label class="f">Çekmece iç eni (mm)<input type="number" name="cw" min="42" step="1" placeholder="örn. 380"></label>
        <label class="f">Çekmece iç derinliği (mm)<input type="number" name="cd" min="42" step="1" placeholder="örn. 450"></label>
      </div>
      <p class="hint" id="cek">Ölçüleri girince sığan ızgara ve kenar dolgusu hesaplanır.</p>
      <button type="button" class="gbtn alt" id="cekUyg" disabled>Plakaya uygula</button>
    </fieldset>
    <fieldset><legend>Boyut (ızgara birimi)</legend>
      <div class="r2">
        <label class="f">Genişlik<input type="number" name="px" min="1" max="30" value="4"></label>
        <label class="f">Derinlik<input type="number" name="py" min="1" max="30" value="3"></label>
      </div>
      <div class="r2" style="margin-top:8px">
        <label class="f">Kenar dolgusu, sağ-sol (mm)<input type="number" name="padx" min="0" max="40" step="0.5" value="0"></label>
        <label class="f">Kenar dolgusu, ön-arka (mm)<input type="number" name="pady" min="0" max="40" step="0.5" value="0"></label>
      </div>
      <p class="hint">Dolgu, plakayı çekmeceye tam oturtmak için her iki yana eklenen düz kenardır.</p>
    </fieldset>
    <fieldset><legend>Tür</legend>
      <label class="c"><input type="radio" name="tip" value="ince" checked> İnce (4,65 mm, altı açık, az filament)</label>
      <label class="c"><input type="radio" name="tip" value="mik"> Mıknatıslı (taban + 6×2 mm mıknatıs yuvaları)</label>
      <label class="c" style="margin-top:12px"><input type="checkbox" name="bol" checked> Tablaya sığmazsa parçalara böl</label>
      <p class="hint">Parçalar yan yana konunca tam plaka olur; dolgu yalnızca dış kenarlara eklenir. Her parça ayrı STL olarak iner.</p>
    </fieldset>
  </form>

  <fieldset><legend>Yazıcı</legend>
    <select id="yaz">
      <option value="330x320">Bambu Lab A2L (330 × 320)</option>
      <option value="220x220">Creality Ender-3 V3 (220 × 220)</option>
      <option value="256x256">256 × 256 (A1, P1, X1)</option>
      <option value="180x180">180 × 180 (A1 mini)</option>
    </select>
  </fieldset>

  <div class="info" id="info"></div>
  <button type="button" class="gbtn" id="indir" disabled>STL indir</button>

  <fieldset style="margin-top:14px"><legend>Tasarımlarım</legend>
    <div class="r2" style="grid-template-columns:1fr auto"><input type="text" id="kAd" placeholder="Ad, örn. vida kutusu"><button type="button" class="gbtn alt" id="kaydet" style="margin:0;width:auto;padding:7px 12px">Kaydet</button></div>
    <div class="saved" id="liste"></div>
  </fieldset>
</aside>
<main>
  <div id="view"></div>
  <div class="ov">Sürükle: döndür · Sağ tık / iki parmak: kaydır · Tekerlek: yakınlaş</div>
  <div class="st" id="st">Hazırlanıyor…</div>
  <div class="vb"><button type="button" id="vIso">Eğik</button><button type="button" id="vUst">Üstten</button><button type="button" id="vAlt">Alttan</button></div>
</main>
</div>
</div>

<script type="module">
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import Module from 'manifold';

const $ = id => document.getElementById(id);
const st = $('st');
function durum(t){ st.textContent = t; st.hidden = !t; }

/* ---------------- Gridfinity ölçüleri ---------------- */
const G = 42, CLR = 0.5, R_OUT = 3.75, UH = 7, BASE_H = 4.75, LIP_H = 4.4, LIP_TRIM = 0.8;
const PL_H = 4.65, PL_R = 4;              // taban plakası profili ve köşe yarıçapı
const MAG_R = 3.25, MAG_D = 2.4, MAG_OFF = 13, SCR_R = 1.5, SCR_D = 6;

let W; // manifold modülü
try {
  W = await Module(); W.setup();
} catch (e) {
  durum('3D motoru yüklenemedi. İnternet bağlantısını kontrol edip sayfayı yenileyin.');
  throw e;
}
const { Manifold, CrossSection } = W;

/* Bir hesaplamada oluşan WASM nesneleri sonunda silinir (bellek birikmesin) */
let cop = [];
const T = x => { cop.push(x); return x; };
function temizle(...keep){ for (const x of cop) if (!keep.includes(x)) { try { x.delete(); } catch(e){} } cop = []; }

function rr(w, d, r){
  r = Math.max(0.05, Math.min(r, w/2 - 0.01, d/2 - 0.01));
  return T(T(CrossSection.square([w - 2*r, d - 2*r], true)).offset(r, 'Round', 2, 48));
}
const blok = (w, d, r, z0, h) => T(T(Manifold.extrude(rr(w, d, r), h)).translate([0, 0, z0]));
const dilim = (w, d, r, z) => blok(w, d, r, z, 0.001);
// İki kesit arasında 45° (ya da herhangi) eğimli geçiş: iki ince dilimin dışbükey zarfı
const gecis = (a, b) => T(Manifold.hull([dilim(...a), dilim(...b)]));
const kutu = (sx, sy, sz, x, y, z) => T(T(Manifold.cube([sx, sy, sz], false)).translate([x, y, z]));
const birlesim = arr => arr.length === 1 ? arr[0] : T(Manifold.union(arr));

function hucreMerkezleri(nx, ny){
  const c = [];
  for (let i = 0; i < nx; i++) for (let j = 0; j < ny; j++) c.push([(i - (nx-1)/2)*G, (j - (ny-1)/2)*G]);
  return c;
}

/* ---------------- Kutu ---------------- */
function ayak(){
  const s = G - CLR, r = R_OUT;
  return birlesim([
    gecis([s-5.9, s-5.9, r-2.95, 0], [s-4.3, s-4.3, r-2.15, 0.8]),
    blok(s-4.3, s-4.3, r-2.15, 0.8, 1.8),
    gecis([s-4.3, s-4.3, r-2.15, 2.6], [s, s, r, BASE_H - 0.001]),
  ]);
}

function kutuYap(p){
  const Wd = G*p.nx - CLR, Dp = G*p.ny - CLR, H = UH*p.nz;
  const wall = p.wall, zf = BASE_H + p.floor;
  const top = p.lip ? H + LIP_H - LIP_TRIM : H;
  const iw = Wd - 2*wall, id = Dp - 2*wall, ir = R_OUT - wall;

  // Ayaklar + gövde bloğu
  const f = ayak();
  const parcalar = hucreMerkezleri(p.nx, p.ny).map(([x, y]) => T(f.translate([x, y, 0])));
  parcalar.push(blok(Wd, Dp, R_OUT, BASE_H - 0.01, top - BASE_H + 0.01));
  let govde = birlesim(parcalar);

  // İç boşluk
  let ust; // bölmelerin ve rafların üst sınırı
  const bos = [];
  if (p.lip) {
    const li = 2.6, tr = Math.max(0.01, li - wall);
    ust = H - tr;
    bos.push(blok(iw, id, ir, zf, ust - zf + 0.001));
    bos.push(gecis([iw, id, ir, ust], [Wd - 2*li, Dp - 2*li, R_OUT - li, H]));
    // Dudak profili (aşağıdan yukarı): 0,7 pah, 1,8 düz, 1,9 pah; tepesi düz kesilir
    bos.push(gecis([Wd - 2*li, Dp - 2*li, R_OUT - li, H], [Wd - 3.8, Dp - 3.8, R_OUT - 1.9, H + 0.7]));
    bos.push(blok(Wd - 3.8, Dp - 3.8, R_OUT - 1.9, H + 0.7, 1.8));
    bos.push(gecis([Wd - 3.8, Dp - 3.8, R_OUT - 1.9, H + 2.5], [Wd, Dp, R_OUT, H + LIP_H]));
  } else {
    ust = H;
    bos.push(blok(iw, id, ir, zf, H - zf + 1));
  }
  govde = T(govde.subtract(birlesim(bos)));

  // Bölmeler ve ekler
  const ek = [], dt = p.dt, dTop = Math.max(zf + 2, ust - p.dg), dh = dTop - zf;
  for (let k = 1; k < p.cx; k++) { const x = -iw/2 + k*iw/p.cx; ek.push(kutu(dt, id + 0.2, dh, x - dt/2, -id/2 - 0.1, zf - 0.01)); }
  for (let k = 1; k < p.cy; k++) { const y = -id/2 + k*id/p.cy; ek.push(kutu(iw + 0.2, dt, dh, -iw/2 - 0.1, y - dt/2, zf - 0.01)); }
  const sira = id / p.cy;
  for (let j = 0; j < p.cy; j++) {
    const yOn = -id/2 + j*sira + (j ? dt/2 : 0), yArka = -id/2 + (j+1)*sira - (j < p.cy-1 ? dt/2 : 0);
    if (p.lab) {   // etiket rafı: üstü düz, altı 45° (desteksiz basılır)
      const L = Math.min(12, (yArka - yOn) * 0.45), kal = 1.2, zt = ust;
      if (zt - kal - L > zf + 1) ek.push(T(Manifold.hull([kutu(iw + 0.2, L, kal, -iw/2 - 0.1, yArka - L, zt - kal), kutu(iw + 0.2, 0.01, 0.01, -iw/2 - 0.1, yArka - 0.01, zt - kal - L)])));
    }
    if (p.scp) {   // kepçe: ön duvarın dibinde çeyrek daire dolgu
      const rs = Math.min(18, (ust - zf) * 0.6, (yArka - yOn) * 0.5);
      if (rs > 3) {
        const blk = kutu(iw + 0.2, rs, rs, -iw/2 - 0.1, yOn - 0.01, zf - 0.01);
        const cyl = T(T(T(Manifold.cylinder(iw + 1, rs, rs, 96, true)).rotate([0, 90, 0])).translate([0, yOn + rs, zf + rs]));
        ek.push(T(blk.subtract(cyl)));
      }
    }
  }
  if (ek.length) govde = T(govde.add(birlesim(ek)));

  // Alttaki delikler
  const del = [], vidaD = Math.min(SCR_D, zf - 0.6);   // vida deliği tabanı delip kutunun içine çıkmasın
  for (const [x, y] of hucreMerkezleri(p.nx, p.ny)) for (const [a, b] of [[-1,-1],[1,-1],[1,1],[-1,1]]) {
    if (p.mag) del.push(T(T(Manifold.cylinder(MAG_D + 0.01, MAG_R, MAG_R, 48)).translate([x + a*MAG_OFF, y + b*MAG_OFF, -0.01])));
    if (p.scr) del.push(T(T(Manifold.cylinder(vidaD + 0.01, SCR_R, SCR_R, 24)).translate([x + a*MAG_OFF, y + b*MAG_OFF, -0.01])));
  }
  if (del.length) govde = T(govde.subtract(birlesim(del)));

  const bilgi = [
    ['Dış ölçü', `${n1(Wd)} × ${n1(Dp)} × ${n1(top)} mm`],
    ['Bölme sayısı', `${p.cx*p.cy}`],
    ['Bir bölmenin içi', `${n1((iw - (p.cx-1)*dt)/p.cx)} × ${n1((id - (p.cy-1)*dt)/p.cy)} mm, ${n1(ust - zf)} mm derin`],
  ];
  return { m: govde, bilgi, ad: `gridfinity_kutu_${p.nx}x${p.ny}x${p.nz}` + (p.cx*p.cy > 1 ? `_${p.cx}x${p.cy}bolme` : ''), olcu: [Wd, Dp] };
}

/* ---------------- Taban plakası ---------------- */
// Tek parça plaka: ux × uy hücre, kenar dolguları [sol, sağ, ön, arka]; ortası hücre ızgarasının merkezinde
function plakaParca(ux, uy, pad, mik, r){
  const taban = mik ? 2.6 : 0, Ht = PL_H + taban;
  const Wp = G*ux + pad[0] + pad[1], Dp = G*uy + pad[2] + pad[3];
  let pl = T(blok(Wp, Dp, r, 0, Ht).translate([(pad[1] - pad[0]) / 2, (pad[3] - pad[2]) / 2, 0]));
  const kes = [];
  for (const [x, y] of hucreMerkezleri(ux, uy)) {
    // Profil (yukarıdan aşağı): 0,7 pah, 1,8 düz, 2,15 pah. Üst kesit ızgara adımına eşit (bıçak ağzı kenar).
    const z0 = taban, parca = [
      gecis([36.3, 36.3, 1.15, z0], [40.6, 40.6, 3.25, z0 + 2.15]),
      blok(40.6, 40.6, 3.25, z0 + 2.15, 1.8),
      gecis([40.6, 40.6, 3.25, z0 + 3.95], [42 + 2, 42 + 2, PL_R + 1, Ht + 1]),
    ];
    if (!mik) parca.push(blok(36.3, 36.3, 1.15, -1, z0 + 1.01));
    else for (const [a, b] of [[-1,-1],[1,-1],[1,1],[-1,1]]) parca.push(T(T(Manifold.cylinder(MAG_D + 0.01, MAG_R, MAG_R, 48)).translate([a*MAG_OFF, b*MAG_OFF, taban - MAG_D])));
    kes.push(T(birlesim(parca).translate([x, y, 0])));
  }
  return { m: T(pl.subtract(birlesim(kes))), w: Wp, d: Dp, h: Ht };
}
// n hücreyi en fazla mx'lik, olabildiğince eşit parçalara böler
function bolum(n, mx){ const k = Math.ceil(n / mx), a = Math.floor(n / k), r = n % k; return Array.from({ length: k }, (_, i) => a + (i < r ? 1 : 0)); }

function plakaYap(p){
  const mik = p.tip === 'mik';
  const Wt = G*p.px + 2*p.padx, Dt = G*p.py + 2*p.pady;
  const [b1, b2] = tabla();
  const sigar = (w, d) => (w <= b1 && d <= b2) || (w <= b2 && d <= b1);
  let xs = [p.px], ys = [p.py];
  if (p.bol && !sigar(Wt, Dt)) {
    // İki yerleşimi de dene (tablanın uzun kenarı X ya da Y boyunca), daha az parçalı olanı seç
    let en = null;
    for (const [bx, by] of [[b1, b2], [b2, b1]]) {
      const mx = Math.floor((bx - p.padx) / G), my = Math.floor((by - p.pady) / G);
      if (mx < 1 || my < 1) continue;
      const a = bolum(p.px, mx), b = bolum(p.py, my);
      if (!en || a.length * b.length < en[0].length * en[1].length) en = [a, b];
    }
    if (en) [xs, ys] = en;
  }
  const tek = xs.length * ys.length === 1, ara = 8;   // önizlemede parçalar arası boşluk
  const parcalar = [], goruntu = [];
  let x0 = -Wt / 2;
  xs.forEach((ux, i) => {
    let y0 = -Dt / 2;
    const pl = i === 0 ? p.padx : 0, pr = i === xs.length - 1 ? p.padx : 0;
    ys.forEach((uy, j) => {
      const pf = j === 0 ? p.pady : 0, pb = j === ys.length - 1 ? p.pady : 0;
      const pc = plakaParca(ux, uy, [pl, pr, pf, pb], mik, tek ? PL_R : 0.6);
      // Parçanın kendi merkezi: hücre ızgarası ortası + dolgu kayması
      const cx = x0 + pl + G*ux/2 + i*ara, cy = y0 + pf + G*uy/2 + j*ara;
      goruntu.push(T(pc.m.translate([cx, cy, 0])));
      parcalar.push({ m: pc.m, ad: `gridfinity_plaka_${p.px}x${p.py}` + (mik ? '_miknatisli' : '') + (tek ? '' : `_parca${parcalar.length + 1}_${ux}x${uy}`), w: pc.w, d: pc.d });
      y0 += G*uy + pf + pb;
    });
    x0 += G*ux + pl + pr;
  });
  const m = tek ? parcalar[0].m : birlesim(goruntu);
  const bilgi = [
    ['Toplam ölçü', `${n1(Wt)} × ${n1(Dt)} × ${n1(PL_H + (mik ? 2.6 : 0))} mm`],
    ['Hücre', `${p.px * p.py} (${p.px} × ${p.py})`],
  ];
  if (!tek) bilgi.push(['Parça', `${parcalar.length} (${xs.join('+')} × ${ys.join('+')} birim) · her biri ayrı STL`]);
  return { m, parcalar, bilgi, ad: parcalar[0].ad, olcu: tek ? [Wt, Dt] : parcalar.reduce((a, q) => [Math.max(a[0], q.w), Math.max(a[1], q.d)], [0, 0]) };
}
/* ---------------- Biçim okuma ---------------- */
const tabla = () => $('yaz').value.split('x').map(Number);
const n1 = x => (Math.round(x * 10) / 10).toLocaleString('tr-TR');
const sinir = (v, a, b) => Math.min(b, Math.max(a, v));
function oku(){
  if (sekme === 'kutu') {
    const f = $('fKutu').elements, N = (k, a, b, d) => { const v = parseFloat(f[k].value); return isFinite(v) ? sinir(v, a, b) : d; };
    return { nx: Math.round(N('nx',1,12,2)), ny: Math.round(N('ny',1,12,1)), nz: Math.round(N('nz',2,24,6)), cx: Math.round(N('cx',1,12,1)), cy: Math.round(N('cy',1,12,1)),
      dt: N('dt',0.6,3,1.2), dg: N('dg',0,60,0), lip: f.lip.checked, lab: f.lab.checked, scp: f.scp.checked, mag: f.mag.checked, scr: f.scr.checked, wall: N('wall',0.8,2.4,1.2), floor: N('floor',0.6,4,1.2) };
  }
  const f = $('fPlaka').elements, N = (k, a, b, d) => { const v = parseFloat(f[k].value); return isFinite(v) ? sinir(v, a, b) : d; };
  return { px: Math.round(N('px',1,30,4)), py: Math.round(N('py',1,30,3)), padx: N('padx',0,40,0), pady: N('pady',0,40,0), tip: f.tip.value, bol: f.bol.checked };
}

/* ---------------- 3D görünüm ---------------- */
const view = $('view');
const renderer = new THREE.WebGLRenderer({ antialias: true });
renderer.setPixelRatio(Math.min(2, devicePixelRatio));
view.appendChild(renderer.domElement);
const scene = new THREE.Scene();
scene.background = new THREE.Color(0x14131c);
const camera = new THREE.PerspectiveCamera(40, 1, 1, 5000);
camera.up.set(0, 0, 1);
const controls = new OrbitControls(camera, renderer.domElement);
controls.enableDamping = true;
scene.add(new THREE.HemisphereLight(0xffffff, 0x404050, 1.6));
const dl = new THREE.DirectionalLight(0xffffff, 1.6); dl.position.set(200, -300, 400); scene.add(dl);
const dl2 = new THREE.DirectionalLight(0xffffff, 0.5); dl2.position.set(-300, 200, -200); scene.add(dl2);
let izgara = null, model = null, kenar = null;
const mat = new THREE.MeshStandardMaterial({ color: 0x9aa0a8, roughness: 0.6, metalness: 0.05, side: THREE.DoubleSide });
const kmat = new THREE.LineBasicMaterial({ color: 0x2a2a35, transparent: true, opacity: 0.55 });

function boyutla(){ const w = view.clientWidth, h = view.clientHeight; if (!w || !h) return; renderer.setSize(w, h, false); renderer.domElement.style.width = '100%'; renderer.domElement.style.height = '100%'; camera.aspect = w / h; camera.updateProjectionMatrix(); }
new ResizeObserver(boyutla).observe(view);
(function dongu(){ requestAnimationFrame(dongu); controls.update(); renderer.render(scene, camera); })();

let sonKadraj = '';
function goster(man){
  const mesh = man.getMesh(), np = mesh.numProp, vp = mesh.vertProperties, tv = mesh.triVerts;
  const pos = new Float32Array(tv.length * 3);
  for (let i = 0; i < tv.length; i++) { const v = tv[i] * np; pos[i*3] = vp[v]; pos[i*3+1] = vp[v+1]; pos[i*3+2] = vp[v+2]; }
  const geo = new THREE.BufferGeometry(); geo.setAttribute('position', new THREE.BufferAttribute(pos, 3)); geo.computeVertexNormals();
  if (model) { scene.remove(model); model.geometry.dispose(); }
  if (kenar) { scene.remove(kenar); kenar.geometry.dispose(); }
  model = new THREE.Mesh(geo, mat); scene.add(model);
  kenar = new THREE.LineSegments(new THREE.EdgesGeometry(geo, 35), kmat); scene.add(kenar);
  geo.computeBoundingBox(); const b = geo.boundingBox, s = new THREE.Vector3(); b.getSize(s);
  // Zeminde 42 mm ızgara
  if (izgara) { scene.remove(izgara); izgara.geometry.dispose(); }
  const n = Math.ceil(Math.max(s.x, s.y) / G) + 4;
  izgara = new THREE.GridHelper(n * G, n, 0x4a4960, 0x2c2b3d); izgara.rotation.x = Math.PI / 2; izgara.position.z = -0.05; scene.add(izgara);
  // Ölçek değişince kamerayı yeniden kadrajla (yalnızca seçilen birimler değişince)
  const k = sekme + Math.round(s.x) + 'x' + Math.round(s.y) + 'x' + Math.round(s.z);
  if (k !== sonKadraj) { sonKadraj = k; kadraj('iso', b); }
  return mesh;
}
function kadraj(tip, b){
  b = b || (model && model.geometry.boundingBox); if (!b) return;
  const c = new THREE.Vector3(); b.getCenter(c); const s = new THREE.Vector3(); b.getSize(s); const r = s.length() * 0.5;
  const d = r / Math.sin(camera.fov * Math.PI / 360) * 1.2;
  const yon = tip === 'ust' ? new THREE.Vector3(0, -0.001, 1) : tip === 'alt' ? new THREE.Vector3(0.0, -0.35, -1) : new THREE.Vector3(0.75, -1, 0.85);
  camera.position.copy(c).add(yon.normalize().multiplyScalar(d)); controls.target.copy(c); camera.near = d / 100; camera.far = d * 10; camera.updateProjectionMatrix();
}
$('vIso').onclick = () => kadraj('iso'); $('vUst').onclick = () => kadraj('ust'); $('vAlt').onclick = () => kadraj('alt');

/* ---------------- Hesap akışı ---------------- */
let sekme = 'kutu', sonuc = null, zaman = 0;
function yap(){
  const p = oku(), t0 = performance.now();
  let r;
  try { r = sekme === 'kutu' ? kutuYap(p) : plakaYap(p); }
  catch (e) { temizle(); durum('Bu ölçülerle model oluşturulamadı: ' + e.message); console.error(e); return; }
  const m = r.m;
  const ms = m.status();
  if (ms !== 'NoError' || m.isEmpty()) { temizle(); durum('Model geçersiz çıktı (' + ms + '). Ölçüleri değiştirin.'); return; }
  const mesh = goster(m);
  const hacim = m.volume() / 1000, tri = m.numTri(), genus = m.genus();
  const parcalar = (r.parcalar || [{ m, ad: r.ad }]).map(q => ({ ad: q.ad, mesh: q.m === m ? mesh : q.m.getMesh() }));
  temizle();
  sonuc = { ...r, mesh, p, parcalar };
  // Yazıcı tablası kontrolü
  const [bx, by] = tabla(), [w, d] = r.olcu;
  const sig = (w <= bx && d <= by) || (w <= by && d <= bx);
  const maxBirim = `${Math.floor(Math.max(bx, by) / G)} × ${Math.floor(Math.min(bx, by) / G)}`;
  $('info').innerHTML = r.bilgi.concat([
    ['Filament (tam dolu)', `≈ ${n1(hacim * 1.24)} g PLA · ${n1(hacim * 1.27)} g PETG`],
    ['Üçgen', tri.toLocaleString('tr-TR')],
    ['Tablaya sığıyor mu', sig ? '<span class="okc">Evet</span>' : `<span class="warn">Hayır · bu tablaya en fazla ${maxBirim} birim sığar` + (sekme === 'plaka' ? ', "parçalara böl"ü açın' : ', kutuyu küçültün') + '</span>'],
  ]).map(([a, b]) => `<div><span>${a}</span><b>${b}</b></div>`).join('');
  $('indir').disabled = false; $('indir').textContent = sonuc.parcalar.length > 1 ? `STL indir (${sonuc.parcalar.length} dosya)` : 'STL indir';
  durum(''); zaman = performance.now() - t0;
  window.__son = { hacim, tri, genus, ms: Math.round(zaman), ad: r.ad };
}
let bekle = 0;
function planla(){ clearTimeout(bekle); durum('Hesaplanıyor…'); bekle = setTimeout(() => { requestAnimationFrame(() => { yap(); kaydetSon(); }); }, 120); }

document.querySelectorAll('.gf .gtabs button').forEach(b => b.onclick = () => {
  sekme = b.dataset.t; document.querySelectorAll('.gf .gtabs button').forEach(x => x.classList.toggle('on', x === b));
  $('fKutu').hidden = sekme !== 'kutu'; $('fPlaka').hidden = sekme !== 'plaka'; planla();
});
$('fKutu').addEventListener('input', planla); $('fPlaka').addEventListener('input', e => { if (!['cw','cd'].includes(e.target.name)) planla(); });
$('yaz').addEventListener('change', planla);

/* ---------------- Çekmece hesabı ---------------- */
function cekmece(){
  const f = $('fPlaka').elements, cw = parseFloat(f.cw.value), cd = parseFloat(f.cd.value), b = $('cekUyg');
  if (!(cw >= G && cd >= G)) { $('cek').textContent = 'Ölçüleri girince sığan ızgara ve kenar dolgusu hesaplanır.'; b.disabled = true; return null; }
  const pay = 0.5, nx = Math.floor((cw - pay) / G), ny = Math.floor((cd - pay) / G);
  const px = Math.max(0, Math.floor((cw - pay - nx*G) / 2 * 2) / 2), py = Math.max(0, Math.floor((cd - pay - ny*G) / 2 * 2) / 2);
  $('cek').innerHTML = `<b>${nx} × ${ny}</b> birim sığar (${nx*ny} hücre). Kalan boşluğu doldurmak için yanlara ${n1(px)} mm, ön-arkaya ${n1(py)} mm dolgu (toplam 0,5 mm oynama payı bırakılır).`;
  b.disabled = false; return { nx, ny, px: Math.min(40, px), py: Math.min(40, py) };
}
$('fPlaka').elements.cw.addEventListener('input', cekmece); $('fPlaka').elements.cd.addEventListener('input', cekmece);
$('cekUyg').onclick = () => { const c = cekmece(); if (!c) return; const f = $('fPlaka').elements;
  f.px.value = Math.min(30, c.nx); f.py.value = Math.min(30, c.ny); f.padx.value = c.px; f.pady.value = c.py; planla(); };

/* ---------------- STL ---------------- */
function stlIndir(mesh, ad){
  const np = mesh.numProp, vp = mesh.vertProperties, tv = mesh.triVerts, n = tv.length / 3;
  const buf = new ArrayBuffer(84 + n * 50), dv = new DataView(buf), h = 'Gridfinity - Gridfinity Tasarim Atolyesi';
  for (let i = 0; i < h.length; i++) dv.setUint8(i, h.charCodeAt(i));
  dv.setUint32(80, n, true);
  for (let t = 0; t < n; t++) {
    const o = 84 + t * 50, p = [];
    for (let k = 0; k < 3; k++) { const v = tv[t*3 + k] * np; p.push(vp[v], vp[v+1], vp[v+2]); }
    const ux = p[3]-p[0], uy = p[4]-p[1], uz = p[5]-p[2], wx = p[6]-p[0], wy = p[7]-p[1], wz = p[8]-p[2];
    let nx = uy*wz - uz*wy, ny = uz*wx - ux*wz, nz = ux*wy - uy*wx; const l = Math.hypot(nx, ny, nz) || 1;
    dv.setFloat32(o, nx/l, true); dv.setFloat32(o+4, ny/l, true); dv.setFloat32(o+8, nz/l, true);
    for (let k = 0; k < 9; k++) dv.setFloat32(o + 12 + k*4, p[k], true);
  }
  const url = URL.createObjectURL(new Blob([buf], { type: 'model/stl' })), a = document.createElement('a');
  a.href = url; a.download = ad + '.stl'; document.body.appendChild(a); a.click(); a.remove();
  setTimeout(() => URL.revokeObjectURL(url), 5000);
}
$('indir').onclick = () => { if (!sonuc) return; sonuc.parcalar.forEach((q, i) => setTimeout(() => stlIndir(q.mesh, q.ad), i * 400)); };

/* ---------------- Tasarımlarım (tarayıcıda saklanır) ---------------- */
const KEY = 'gridfinity_tasarimlar', SON = 'gridfinity_son';
function formVeri(){ const o = { sekme, yaz: $('yaz').value, kutu: {}, plaka: {} };
  for (const [id, k] of [['fKutu','kutu'],['fPlaka','plaka']]) for (const el of $(id).elements) { if (!el.name) continue; if (el.type === 'checkbox') o[k][el.name] = el.checked; else if (el.type === 'radio') { if (el.checked) o[k][el.name] = el.value; } else o[k][el.name] = el.value; }
  return o; }
function formYukle(o){ if (!o) return;
  for (const [id, k] of [['fKutu','kutu'],['fPlaka','plaka']]) for (const el of $(id).elements) { if (!el.name || !(o[k] && el.name in o[k])) continue; if (el.type === 'checkbox') el.checked = o[k][el.name]; else if (el.type === 'radio') el.checked = el.value === o[k][el.name]; else el.value = o[k][el.name]; }
  if (o.yaz) $('yaz').value = o.yaz;
  const b = document.querySelector(`.gf .gtabs button[data-t="${o.sekme || 'kutu'}"]`); sekme = b.dataset.t;
  document.querySelectorAll('.gf .gtabs button').forEach(x => x.classList.toggle('on', x === b)); $('fKutu').hidden = sekme !== 'kutu'; $('fPlaka').hidden = sekme !== 'plaka'; }
const liste = () => { try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch(e) { return []; } };
function listeCiz(){
  const L = liste();
  $('liste').innerHTML = L.length ? '' : '<p class="hint">Kaydettiğiniz tasarımlar burada listelenir.</p>';
  L.forEach((t, i) => { const d = document.createElement('div'), s = document.createElement('span'), x = document.createElement('button');
    s.textContent = t.ad; s.title = 'Yükle'; s.onclick = () => { formYukle(t.v); cekmece(); planla(); };
    x.textContent = '×'; x.title = 'Sil'; x.onclick = () => { const L2 = liste(); L2.splice(i, 1); localStorage.setItem(KEY, JSON.stringify(L2)); listeCiz(); };
    d.append(s, x); $('liste').append(d); });
}
$('kaydet').onclick = () => { const ad = $('kAd').value.trim() || (sonuc ? sonuc.ad : 'tasarım'); const L = liste().filter(t => t.ad !== ad); L.unshift({ ad, v: formVeri() }); localStorage.setItem(KEY, JSON.stringify(L)); $('kAd').value = ''; listeCiz(); };
function kaydetSon(){ try { localStorage.setItem(SON, JSON.stringify(formVeri())); } catch(e){} }

try { formYukle(JSON.parse(localStorage.getItem(SON) || 'null')); } catch(e){}
listeCiz(); cekmece(); boyutla(); planla();
</script>


<?= aracAlt() ?>
</body></html>
