<?php
/* 3D yardımcı araçlar: üst menüdeki açılır "3D Araçlar" bölümü, araç sayfalarının ortak üst çubuğu ve altlığı.
   Yeni bir araç eklemek için araclar() listesine bir satır eklemek yeter; menü, /3d-araclar sayfası ve site haritası buradan okur. */

function araclar(){
  return [
    ['/maliyet-hesaplama', 'Maliyet hesaplama', 'Filament, elektrik, makine payı, işçilik ve fireyle baskının gerçek maliyeti ve önerilen satış fiyatı. G-code dosyasından otomatik doldurur.', 'hesap'],
    ['/stl-donustur', 'STL dönüştürücü', 'BIN, GLB, glTF, OBJ, PLY ve 3MF dosyalarını 50 MB\'a kadar STL\'ye çevirir. Dosya bilgisayarınızdan çıkmaz.', 'donustur'],
    ['/tasarla', 'Kendin Tasarla', 'Anahtarlık, QR stand, fotoğraf lambası, pasta süsü ve daha fazlası: yazınızı girin, 3D görün, WhatsApp\'tan sipariş verin.', 'tasarla'],
    ['/harf-studyosu', 'Mikro Harf Stüdyosu', 'Yazınızı ya da logonuzu ışıklı harf lambaya çevirin: halo, kutu tabela, dantel yüz ve 10 stil. 3D görün, WhatsApp\'tan sipariş verin.', 'harf'],
    ['/priz-kutusu', 'Priz Kutusu Stüdyosu', 'Çoklu prizini gizleyen kapaklı kutuyu tasarla: ölçü, kablo çıkışları, yüzey deseni, renk, isim ya da logo. WhatsApp\'tan sipariş ver.', 'priz'],
    ['/gridfinity-tasarim', 'Gridfinity tasarım', 'Ölçüsünü seçtiğiniz düzenleyici kutuyu ya da çekmece taban plakasını 3D görün, STL olarak indirin.', 'izgara'],
  ];
}

function aracIkon($ad){
  $p = [
    'hesap'    => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M14 11h2M8 15h2M14 15h2M8 18h2M14 18h2"/>',
    'donustur' => '<path d="M4 8h13l-3-3M20 16H7l3 3"/>',
    'tasarla'  => '<path d="M4 20l1-4L16 5l3 3L8 19z"/><path d="M14 7l3 3M13 20h7"/>',
    'harf'     => '<path d="M5 20 10.5 4h3L19 20M7.4 14h9.2"/><path d="M3 22h18" opacity=".5"/>',
    'priz'     => '<rect x="3" y="8" width="18" height="11" rx="2"/><path d="M3 11h18M8 14.5v1.5M16 14.5v1.5M12 8V5"/>',
    'izgara'   => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="13" y="13" width="8" height="8" rx="1.5"/>',
  ];
  return '<svg viewBox="0 0 24 24" aria-hidden="true">'.($p[$ad] ?? '').'</svg>';
}

/* Üst menüdeki açılır bölüm. $aktif: açık olan aracın adresi ya da hub sayfası için '/3d-araclar'. */
function araclarMenu($aktif = ''){
  $o = '<div class="dd"><a class="dd-t" href="/3d-araclar"'.($aktif !== '' ? ' aria-current="page"' : '').'>3D Araçlar</a><div class="dd-m">';
  foreach (araclar() as $a)
    $o .= '<a href="'.$a[0].'"'.($aktif === $a[0] ? ' aria-current="page"' : '').'>'.aracIkon($a[3]).'<span>'
        .htmlspecialchars($a[1], ENT_QUOTES, 'UTF-8').'</span></a>';
  return $o.'<a class="dd-all" href="/3d-araclar"><span>Tüm araçlar →</span></a></div></div>';
}

/* Araç sayfalarının üst çubuğu: sitenin tam menüsü, telefonda açılır menü düğmesi ve tema düğmesi. */
function aracUst($aktif){
  $wa = 'https://wa.me/905346668102';
  return '<header class="top"><div class="wrap">
  <a class="logo" href="/" aria-label="Mikro 3D Atölye ana sayfa"><span class="mark" aria-hidden="true"></span><span><b>Mikro 3D Atölye</b><small>Kişiye özel 3D baskı</small></span></a>
  <nav id="menu" aria-label="Ana menü"><a href="/#urunler">Ürünler</a><a href="/#ozel">Özel sipariş</a>'.araclarMenu($aktif).'<a href="/#sss">SSS</a><a href="/#iletisim">İletişim</a><a class="btn sm" href="'.$wa.'" rel="noopener">WhatsApp\'tan yaz</a></nav>
  <button class="theme-btn" type="button" onclick="temaDegis()" aria-label="Açık ya da koyu temaya geç" title="Açık / koyu tema"><svg class="i-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="i-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg></button>
  <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu" aria-label="Menüyü aç" onclick="var t=this.parentNode.parentNode,o=t.classList.toggle(\'open\');this.setAttribute(\'aria-expanded\',o?\'true\':\'false\')"><span></span><span></span><span></span></button>
</div></header>';
}

/* Araç sayfalarının <head> başı: çerez onaylı analiz, başlık/açıklama, tema betiği ve site stili. Sayfa kendi <style> ve </head> kısmını ekler. */
function aracBas($baslik, $aciklama, $yol){
  $x = function($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
  $url = 'https://mikro3datolye.com.tr'.$yol;
  return '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
function loadAnalytics(){
  if (window.__gaLoaded) return; window.__gaLoaded = true;
  var s = document.createElement(\'script\'); s.async = true;
  s.src = \'https://www.googletagmanager.com/gtag/js?id=G-DM8M8T5C9S\';
  document.head.appendChild(s);
  gtag(\'js\', new Date()); gtag(\'config\', \'G-DM8M8T5C9S\');
}
</script>
<title>'.$x($baslik).' | Mikro 3D Atölye</title>
<meta name="description" content="'.$x($aciklama).'">
<link rel="canonical" href="'.$url.'">
<meta property="og:type" content="website">
<meta property="og:title" content="'.$x($baslik).'">
<meta property="og:description" content="'.$x($aciklama).'">
<meta property="og:url" content="'.$url.'">
<meta property="og:image" content="https://mikro3datolye.com.tr/og-araclar.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Mikro 3D Atölye: 3D baskı için ücretsiz araçlar">
<meta name="twitter:card" content="summary_large_image">
<meta name="color-scheme" content="dark light">
<meta name="theme-color" content="#131224" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#f3f3f7" media="(prefers-color-scheme: light)">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/app-icon.php?s=180&amp;v=2">
<script>(function(){var d=document.documentElement,K="m3d_tema",C={dark:"#131224",light:"#f3f3f7"};function sys(){return window.matchMedia&&matchMedia("(prefers-color-scheme: light)").matches?"light":"dark"}function bar(){var t=d.getAttribute("data-theme"),m=document.querySelectorAll("meta[name=theme-color]");for(var i=0;i<m.length;i++)m[i].content=t?C[t]:(/light/.test(m[i].media)?C.light:C.dark)}var s=null;try{s=localStorage.getItem(K)}catch(e){}if(s==="light"||s==="dark"){d.setAttribute("data-theme",s);bar()}window.temaDegis=function(){var n=(d.getAttribute("data-theme")||sys())==="light"?"dark":"light";try{if(n===sys()){d.removeAttribute("data-theme");localStorage.removeItem(K)}else{d.setAttribute("data-theme",n);localStorage.setItem(K,n)}}catch(e){d.setAttribute("data-theme",n)}bar()}})();</script>
<link rel="stylesheet" href="/site.css?v=16">
';
}

/* Araç sayfalarının altlığı ve çerez tercihi kutusu. */
function aracAlt(){
  $mail = 'info@mikro3datolye.com.tr';
  return '<footer><div class="wrap">
  <h2>Aklınızdaki ürünü birlikte tasarlayalım.</h2>
  <a class="btn light" href="https://wa.me/905346668102" rel="noopener">WhatsApp\'tan yazın</a>
  <ul class="links" aria-label="İletişim">
    <li><a href="https://www.instagram.com/mikro3datolye" rel="noopener">Instagram</a></li>
    <li><a href="mailto:'.$mail.'">'.$mail.'</a></li>
  </ul>
  <p class="copy">© '.date('Y').' Mikro 3D Atölye · <button type="button" class="linkbtn" id="consent-open">Çerez tercihi</button> · <a href="/gizlilik.php">Gizlilik ve çerezler</a> · <a href="/iade-politikasi">İade politikası</a> · <a href="/3d-araclar">3D yardımcı araçlar</a></p>
</div></footer>

<div class="consent" id="consent" role="region" aria-label="Çerez tercihi" hidden>
  <p>Bu site, ziyaretlerin nasıl kullanıldığını anlamak için Google Analytics çerezleri kullanır. Siz kabul etmeden analiz çerezleri çalışmaz. Tercihinizi sayfanın altındaki "Çerez tercihi" bağlantısından değiştirebilirsiniz. <a href="/gizlilik.php">Ayrıntılı bilgi</a></p>
  <div class="acts"><button type="button" class="btn sm" id="consent-yes">Kabul et</button><button type="button" class="btn sm ghost" id="consent-no">Reddet</button></div>
</div>
<script>
(function(){
  var KEY=\'m3d_cerez\', box=document.getElementById(\'consent\');
  function get(){ try{ return localStorage.getItem(KEY); }catch(e){ return null; } }
  function set(v){ try{ localStorage.setItem(KEY,v); }catch(e){} }
  function apply(v){ if(v===\'evet\') loadAnalytics(); box.hidden = (v===\'evet\'||v===\'hayir\'); }
  document.getElementById(\'consent-yes\').onclick=function(){ set(\'evet\'); apply(\'evet\'); };
  document.getElementById(\'consent-no\').onclick=function(){ set(\'hayir\'); apply(\'hayir\'); };
  var re=document.getElementById(\'consent-open\');
  if(re) re.onclick=function(){ box.hidden=false; box.querySelector(\'button\').focus(); };
  apply(get());
})();
</script>';
}

/* Sitenin stil dosyasını yükleyemeyen, kendi tasarımı olan araçlar için (ör. Mikro Harf Stüdyosu) kendi içinde
   stilli üst çubuk. Hep koyu; sınıflar m3 önekli olduğu için sayfanın kendi stilleriyle çakışmaz.
   Statik sayfalar bunu yayınlarken PHP ile üretip içine gömer (isikli-harf/yayinla.py). */
function aracSadeUst($aktif){
  $css = '<style>
@font-face{font-family:"M3 Disp";font-weight:800;font-display:swap;src:url(/barlow-condensed-latin-800-normal.woff2) format("woff2");unicode-range:U+0000-00FF,U+0131,U+2000-206F}
@font-face{font-family:"M3 Disp";font-weight:800;font-display:swap;src:url(/barlow-condensed-latin-ext-800-normal.woff2) format("woff2");unicode-range:U+0100-0130,U+0132-02BA}
@font-face{font-family:"M3 Body";font-weight:200 800;font-display:swap;src:url(/plus-jakarta-sans-latin-wght-normal.woff2) format("woff2");unicode-range:U+0000-00FF,U+0131,U+2000-206F,U+20BA}
@font-face{font-family:"M3 Body";font-weight:200 800;font-display:swap;src:url(/plus-jakarta-sans-latin-ext-wght-normal.woff2) format("woff2");unicode-range:U+0100-0130,U+0132-02BA}
.m3u,.m3a,.m3c{--m3bg:#1b1931;--m3hi:#292740;--m3deep:#0d0b22;--m3tx:#e4dfff;--m3mut:#c9bfd9;--m3cr:#ffe7ba;--m3sun:#ffc531;--m3rule:rgba(211,197,173,.18);font-family:"M3 Body",system-ui,sans-serif;box-sizing:border-box}
.m3u *,.m3a *,.m3c *{box-sizing:border-box}
.m3u{position:relative;z-index:60;background:var(--m3bg);box-shadow:0 3px 14px rgba(0,0,0,.35)}
.m3u .m3w{height:60px;display:flex;align-items:center;justify-content:space-between;gap:18px;padding:0 20px}
.m3u .m3logo{display:flex;align-items:center;gap:10px;text-decoration:none;color:var(--m3cr)}
.m3u .m3logo i{width:34px;height:34px;flex:none;background:url(/logo.svg) center/contain no-repeat}
.m3u .m3logo b{font:800 21px/1 "M3 Disp",sans-serif;letter-spacing:.04em;text-transform:uppercase}
.m3u nav{display:flex;align-items:center;gap:20px;margin-left:auto}
.m3u nav a{font:800 16px/1 "M3 Disp",sans-serif;letter-spacing:.05em;text-transform:uppercase;text-decoration:none;color:var(--m3mut)}
.m3u nav a:hover,.m3u nav a[aria-current]{color:var(--m3sun)}
.m3u .dd{position:relative;display:flex;align-items:center;align-self:stretch}
.m3u .dd-t::after{content:"";display:inline-block;width:.38em;height:.38em;margin-left:.45em;border:solid currentColor;border-width:0 2px 2px 0;transform:translateY(-.22em) rotate(45deg)}
.m3u .dd-m{position:absolute;top:100%;left:-14px;display:none;flex-direction:column;min-width:250px;padding:8px;background:var(--m3bg);border-radius:0 0 12px 12px;box-shadow:0 18px 32px rgba(0,0,0,.45)}
.m3u .dd:hover .dd-m,.m3u .dd:focus-within .dd-m{display:flex}
.m3u .dd-m a{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:8px;font:600 15px/1.2 "M3 Body",sans-serif;letter-spacing:0;text-transform:none;color:var(--m3tx)}
.m3u .dd-m a:hover,.m3u .dd-m a[aria-current]{background:var(--m3hi);color:var(--m3sun)}
.m3u .dd-m svg{flex:none;width:20px;height:20px;fill:none;stroke:var(--m3sun);stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.m3u .dd-m .dd-all{margin-top:4px;border-top:1px solid var(--m3rule);border-radius:0 0 8px 8px;font-size:13px;color:var(--m3mut)}
.m3u .m3btn{display:none;width:40px;height:40px;border-radius:8px;border:0;background:var(--m3hi);cursor:pointer;flex-direction:column;align-items:center;justify-content:center;gap:5px;padding:0}
.m3u .m3btn span{display:block;width:18px;height:2px;border-radius:2px;background:var(--m3cr)}
@media(max-width:1000px){
  .m3u .m3w{height:52px;padding:0 12px}.m3u .m3logo i{width:28px;height:28px}.m3u .m3logo b{font-size:18px}
  .m3u .m3btn{display:flex}.m3u nav{display:none}
  .m3u.open nav{position:absolute;left:0;right:0;top:100%;display:flex;flex-direction:column;align-items:stretch;gap:0;background:var(--m3bg);padding:4px 20px 18px;box-shadow:0 16px 30px rgba(0,0,0,.45)}
  .m3u.open nav>a,.m3u.open .dd-t{display:block;padding:13px 0;border-bottom:1px solid var(--m3rule);font-size:19px}
  .m3u .dd{display:block}.m3u .dd-t::after{display:none}
  .m3u.open .dd-m{position:static;display:flex;min-width:0;padding:2px 0 6px 14px;background:none;box-shadow:none;border-radius:0}
  .m3u.open .dd-m a{padding:10px 0;border-radius:0;border-bottom:1px solid var(--m3rule)}
  .m3u.open .dd-m a:hover,.m3u.open .dd-m a[aria-current]{background:none}
  .m3u .dd-m .dd-all{display:none}
}
.m3a{background:#121028;color:var(--m3tx);padding:44px 20px 36px;text-align:center}
.m3a h2{font:800 clamp(26px,5vw,40px)/1 "M3 Disp",sans-serif;text-transform:uppercase;color:var(--m3cr);margin:0 0 18px}
.m3a .m3wa{display:inline-block;background:var(--m3cr);color:#2b1f00;font:800 17px/1 "M3 Disp",sans-serif;letter-spacing:.05em;text-transform:uppercase;text-decoration:none;padding:13px 20px;border-radius:8px;box-shadow:4px 4px 0 var(--m3deep)}
.m3a ul{list-style:none;padding:0;margin:22px 0 0;display:flex;flex-wrap:wrap;justify-content:center;gap:8px 22px}
.m3a a{color:var(--m3tx)}
.m3a p{margin:18px 0 0;font-size:13px;color:var(--m3mut)}.m3a p a{color:var(--m3mut)}
.m3a .m3link{background:none;border:0;padding:0;font:inherit;color:inherit;text-decoration:underline;cursor:pointer}
.m3c{position:fixed;left:12px;right:12px;bottom:12px;z-index:200;max-width:760px;margin:0 auto;display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px;background:var(--m3bg);color:var(--m3tx);padding:16px 18px;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.45);font-size:13px;line-height:1.5}
.m3c[hidden]{display:none}.m3c p{flex:1 1 300px;margin:0}.m3c a{color:var(--m3cr)}
.m3c button{border:0;border-radius:8px;padding:10px 16px;font:800 15px/1 "M3 Disp",sans-serif;letter-spacing:.05em;text-transform:uppercase;cursor:pointer;background:var(--m3sun);color:#2b1f00}
.m3c button+button{background:var(--m3hi);color:var(--m3cr);margin-left:8px}
</style>';
  return $css.'
<div class="m3u" role="banner"><div class="m3w">
  <a class="m3logo" href="/" aria-label="Mikro 3D Atölye ana sayfa"><i aria-hidden="true"></i><b>Mikro 3D Atölye</b></a>
  <nav id="m3menu" aria-label="Ana menü"><a href="/#urunler">Ürünler</a><a href="/#ozel">Özel sipariş</a>'.araclarMenu($aktif).'<a href="/#sss">SSS</a><a href="/#iletisim">İletişim</a></nav>
  <button class="m3btn" type="button" aria-expanded="false" aria-controls="m3menu" aria-label="Menüyü aç" onclick="var t=this.closest(\'.m3u\'),o=t.classList.toggle(\'open\');this.setAttribute(\'aria-expanded\',o?\'true\':\'false\')"><span></span><span></span><span></span></button>
</div></div>';
}

/* aracSadeUst ile birlikte kullanılan altlık, çerez tercihi kutusu ve çerez onayıyla yüklenen Google Analytics. */
function aracSadeAlt(){
  $mail = 'info@mikro3datolye.com.tr';
  return '<footer class="m3a">
  <h2>Aklınızdaki ürünü birlikte tasarlayalım.</h2>
  <a class="m3wa" href="https://wa.me/905346668102" rel="noopener">WhatsApp\'tan yazın</a>
  <ul aria-label="İletişim"><li><a href="https://www.instagram.com/mikro3datolye" rel="noopener">Instagram</a></li><li><a href="mailto:'.$mail.'">'.$mail.'</a></li></ul>
  <p>© '.date('Y').' Mikro 3D Atölye · <button type="button" class="m3link" id="consent-open">Çerez tercihi</button> · <a href="/gizlilik.php">Gizlilik ve çerezler</a> · <a href="/iade-politikasi">İade politikası</a> · <a href="/3d-araclar">3D yardımcı araçlar</a></p>
</footer>
<div class="m3c" id="consent" role="region" aria-label="Çerez tercihi" hidden>
  <p>Bu site, ziyaretlerin nasıl kullanıldığını anlamak için Google Analytics çerezleri kullanır. Siz kabul etmeden analiz çerezleri çalışmaz. Tercihinizi sayfanın altındaki "Çerez tercihi" bağlantısından değiştirebilirsiniz. <a href="/gizlilik.php">Ayrıntılı bilgi</a></p>
  <div><button type="button" id="consent-yes">Kabul et</button><button type="button" id="consent-no">Reddet</button></div>
</div>
<script>
(function(){
  window.dataLayer = window.dataLayer || [];
  window.gtag = window.gtag || function(){ dataLayer.push(arguments); };
  function loadAnalytics(){
    if (window.__gaLoaded) return; window.__gaLoaded = true;
    var s = document.createElement(\'script\'); s.async = true;
    s.src = \'https://www.googletagmanager.com/gtag/js?id=G-DM8M8T5C9S\';
    document.head.appendChild(s);
    gtag(\'js\', new Date()); gtag(\'config\', \'G-DM8M8T5C9S\');
  }
  var KEY=\'m3d_cerez\', box=document.getElementById(\'consent\');
  function get(){ try{ return localStorage.getItem(KEY); }catch(e){ return null; } }
  function set(v){ try{ localStorage.setItem(KEY,v); }catch(e){} }
  function apply(v){ if(v===\'evet\') loadAnalytics(); box.hidden = (v===\'evet\'||v===\'hayir\'); }
  document.getElementById(\'consent-yes\').onclick=function(){ set(\'evet\'); apply(\'evet\'); };
  document.getElementById(\'consent-no\').onclick=function(){ set(\'hayir\'); apply(\'hayir\'); };
  document.getElementById(\'consent-open\').onclick=function(){ box.hidden=false; box.querySelector(\'button\').focus(); };
  apply(get());
})();
</script>';
}
