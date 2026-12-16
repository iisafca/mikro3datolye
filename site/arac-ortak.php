<?php
/* 3D yardımcı araçlar: üst menüdeki açılır "3D Araçlar" bölümü, araç sayfalarının ortak üst çubuğu ve altlığı.
   Yeni bir araç eklemek için araclar() listesine bir satır eklemek yeter; menü, /3d-araclar sayfası ve site haritası buradan okur. */

function araclar(){
  return [
    ['/maliyet-hesaplama', 'Maliyet hesaplama', 'Filament, elektrik, makine payı, işçilik ve fireyle baskının gerçek maliyeti ve önerilen satış fiyatı. G-code dosyasından otomatik doldurur.', 'hesap'],
    ['/stl-donustur', 'STL dönüştürücü', 'BIN, GLB, glTF, OBJ, PLY ve 3MF dosyalarını 50 MB\'a kadar STL\'ye çevirir. Dosya bilgisayarınızdan çıkmaz.', 'donustur'],
    ['/harf-studyosu', 'Mikro Harf Stüdyosu', 'Yazınızı ya da logonuzu ışıklı harf lambaya çevirin: neon, halo, kutu tabela ve 11 stil. 3D görün, WhatsApp\'tan sipariş verin.', 'harf'],
    ['/gridfinity-tasarim', 'Gridfinity tasarım', 'Ölçüsünü seçtiğiniz düzenleyici kutuyu ya da çekmece taban plakasını 3D görün, STL olarak indirin.', 'izgara'],
  ];
}

function aracIkon($ad){
  $p = [
    'hesap'    => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M14 11h2M8 15h2M14 15h2M8 18h2M14 18h2"/>',
    'donustur' => '<path d="M4 8h13l-3-3M20 16H7l3 3"/>',
    'harf'     => '<path d="M5 20 10.5 4h3L19 20M7.4 14h9.2"/><path d="M3 22h18" opacity=".5"/>',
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
  <nav id="menu" aria-label="Ana menü"><a href="/">Ana sayfa</a><a href="/#urunler">Ürünler</a><a href="/#ozel">Özel sipariş</a>'.araclarMenu($aktif).'<a href="/#atolye">Atölye</a><a href="/#sss">SSS</a><a href="/#iletisim">İletişim</a><a class="btn sm" href="'.$wa.'" rel="noopener">WhatsApp\'tan yaz</a></nav>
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
<meta name="theme-color" content="#1b1931" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#f5edda" media="(prefers-color-scheme: light)">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/app-icon.php?s=180&amp;v=2">
<script>(function(){var d=document.documentElement,K="m3d_tema",C={dark:"#1b1931",light:"#f5edda"};function sys(){return window.matchMedia&&matchMedia("(prefers-color-scheme: light)").matches?"light":"dark"}function bar(){var t=d.getAttribute("data-theme"),m=document.querySelectorAll("meta[name=theme-color]");for(var i=0;i<m.length;i++)m[i].content=t?C[t]:(/light/.test(m[i].media)?C.light:C.dark)}var s=null;try{s=localStorage.getItem(K)}catch(e){}if(s==="light"||s==="dark"){d.setAttribute("data-theme",s);bar()}window.temaDegis=function(){var n=(d.getAttribute("data-theme")||sys())==="light"?"dark":"light";try{if(n===sys()){d.removeAttribute("data-theme");localStorage.removeItem(K)}else{d.setAttribute("data-theme",n);localStorage.setItem(K,n)}}catch(e){d.setAttribute("data-theme",n)}bar()}})();</script>
<link rel="stylesheet" href="/site.css?v=14">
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
