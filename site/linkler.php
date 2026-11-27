<?php
/* Bağlantılar sayfası (/linkler). Ürünlerle gönderilen QR kod buraya açılır.
   Menülerde ve site haritasında yok; Google'a da kapalı (noindex). Veritabanı gerektirmez. */
$site    = 'https://mikro3datolye.com.tr/';
$ig      = 'https://www.instagram.com/mikro3datolye';
$shopier = 'https://www.shopier.com/mikro3datolye';
$dolap   = 'https://link.dolap.com/1e0r7d';
$wa      = 'https://wa.me/905346668102?text='.rawurlencode('Merhaba, ürününüzle gelen QR koddan ulaşıyorum.');
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
$I = [
  'home'  =>'<path d="M4 11l8-7 8 7v9a1 1 0 0 1-1 1h-5v-6h-4v6H5a1 1 0 0 1-1-1z"/>',
  'insta' =>'<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8"/>',
  'bag'   =>'<path d="M5 8h14l-1 13H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
  'tag'   =>'<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.4"/>',
  'chat'  =>'<path d="M20 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20l1.2-4.2A8.5 8.5 0 1 1 20 11.5z"/>',
  'ne'    =>'<path d="M7 17L17 7M9 7h8v8"/>',
];
function ic($n){ global $I; return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">'.$I[$n].'</svg>'; }
$L = [
  [$site,    'home',  'b-sun',   'Web sitemiz',      'Tüm ürünler ve özel sipariş'],
  [$ig,      'insta', 'b-berry', 'Instagram',        '@mikro3datolye'],
  [$shopier, 'bag',   'b-cyan',  'Shopier mağazası', 'Güvenli online alışveriş'],
  [$dolap,   'tag',   'b-cream', 'Dolap mağazası',   'Dolap üzerinden sipariş'],
  [$wa,      'chat',  'b-sun',   'WhatsApp',         'Bize hemen yazın'],
];
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bağlantılar | Mikro 3D Atölye</title>
<meta name="description" content="Mikro 3D Atölye'nin web sitesi, Instagram, Shopier ve Dolap mağazaları ve WhatsApp hattı tek sayfada.">
<meta name="robots" content="noindex">
<meta name="color-scheme" content="dark light">
<meta name="theme-color" content="#1b1931" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#f5edda" media="(prefers-color-scheme: light)">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/app-icon.php?s=180&amp;v=2">
<script>(function(){var d=document.documentElement,K="m3d_tema",s=null;try{s=localStorage.getItem(K)}catch(e){}if(s==="light"||s==="dark")d.setAttribute("data-theme",s)})();</script>
<link rel="preload" href="/barlow-condensed-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/site.css?v=10">
<style>
body{min-height:100vh;min-height:100dvh;display:flex;flex-direction:column}
.lk{flex:1;width:100%;max-width:480px;margin:0 auto;padding:48px 16px 32px;text-align:center}
.lk .mark{width:84px;height:84px;margin:0 auto 18px}
.lk h1{font-size:clamp(2.2rem,9vw,2.9rem);text-transform:uppercase;color:var(--cream);letter-spacing:.04em}
.lk .sub{font:italic 600 1.1rem/1.4 var(--f-acc);color:var(--mut);margin:8px 0 30px}
.lk ul{list-style:none;margin:0;padding:0;display:grid;gap:14px}
.lk a.row{display:flex;align-items:center;gap:14px;padding:12px 16px 12px 12px;border-radius:var(--r);background:var(--s-high);color:var(--text);text-decoration:none;text-align:left;box-shadow:var(--hard);transition:transform .15s,box-shadow .15s}
.lk a.row:hover{transform:translate(2px,2px);box-shadow:2px 2px 0 var(--s-deep)}
.lk .ib{flex:none;display:grid;place-items:center;width:48px;height:48px;border-radius:10px}
.lk .ib .ic{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.lk .b-sun{background:var(--sun);color:var(--on-sun)} .lk .b-berry{background:var(--berry);color:#fff}
.lk .b-cyan{background:var(--cyan);color:var(--on-cyan)} .lk .b-cream{background:#ffe7ba;color:#2b1f00;box-shadow:inset 0 0 0 2px rgba(43,31,0,.3)}
.lk .tx{flex:1;min-width:0}
.lk .tx b{display:block;font:800 1.3rem/1.1 var(--f-disp);letter-spacing:.04em;text-transform:uppercase}
.lk .tx small{display:block;color:var(--mut);font-size:.92rem;margin-top:3px}
.lk .go{width:20px;height:20px;flex:none;fill:none;stroke:var(--mut);stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.lk .thx{margin-top:34px;color:var(--mut);font-size:.95rem}
.lk .thx b{color:var(--cream)}
</style></head><body>
<main class="lk">
  <span class="mark" aria-hidden="true"></span>
  <h1>Mikro 3D Atölye</h1>
  <p class="sub">Kişiye özel 3D baskı · Bursa</p>
  <ul>
  <?php foreach($L as [$u,$i,$c,$t,$s]): ?>
    <li><a class="row" href="<?= e($u) ?>" rel="noopener"><span class="ib <?= $c ?>"><?= ic($i) ?></span><span class="tx"><b><?= e($t) ?></b><small><?= e($s) ?></small></span><svg class="go" viewBox="0 0 24 24" aria-hidden="true"><?= $I['ne'] ?></svg></a></li>
  <?php endforeach; ?>
  </ul>
  <p class="thx"><b>Bizi tercih ettiğiniz için teşekkürler.</b><br>Ürününüzün fotoğrafını paylaşırsanız @mikro3datolye'yi etiketlemeyi unutmayın.</p>
</main>
</body></html>
