<?php
require __DIR__.'/arac-ortak.php';
/* İade ve değişim politikası (/iade-politikasi). Veritabanı gerektirmez. Yalnızca kusurlu, hasarlı ya da yanlış gönderilen ürünlerde iade/değişim yapılır. */
$mail  = 'info@mikro3datolye.com.tr';
$ig    = 'https://www.instagram.com/mikro3datolye';
$wa    = 'https://wa.me/905346668102';
// Veri sorumlusu: şahıs işletmesiyse ad soyad, şirketse ticari unvan yazın.
$sorumlu    = 'Mikro 3D Atölye';
$guncelleme = '30 Kasım 2026';
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script>
/* Analiz çerezleri yalnızca ziyaretçi kabul ederse yüklenir. */
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
function loadAnalytics(){
  if (window.__gaLoaded) return; window.__gaLoaded = true;
  var s = document.createElement('script'); s.async = true;
  s.src = 'https://www.googletagmanager.com/gtag/js?id=G-DM8M8T5C9S';
  document.head.appendChild(s);
  gtag('js', new Date()); gtag('config', 'G-DM8M8T5C9S');
}
</script>
<title>İade ve Değişim Politikası | Mikro 3D Atölye</title>
<meta name="description" content="Mikro 3D Atölye iade ve değişim politikası: kişiye özel üretilen ürünlerde iade ve değişim yalnızca kusurlu, hasarlı ya da yanlış gönderilen ürünlerde yapılır. Kusurlu ürünler ücretsiz yeniden üretilir ya da ücreti iade edilir.">
<link rel="canonical" href="https://mikro3datolye.com.tr/iade-politikasi">
<meta name="color-scheme" content="dark light">
<meta name="theme-color" content="#1b1931" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#f5edda" media="(prefers-color-scheme: light)">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/app-icon.php?s=180&amp;v=2">
<script>(function(){var d=document.documentElement,K="m3d_tema",C={dark:"#1b1931",light:"#f5edda"};function sys(){return window.matchMedia&&matchMedia("(prefers-color-scheme: light)").matches?"light":"dark"}function bar(){var t=d.getAttribute("data-theme"),m=document.querySelectorAll("meta[name=theme-color]");for(var i=0;i<m.length;i++)m[i].content=t?C[t]:(/light/.test(m[i].media)?C.light:C.dark)}var s=null;try{s=localStorage.getItem(K)}catch(e){}if(s==="light"||s==="dark"){d.setAttribute("data-theme",s);bar()}window.temaDegis=function(){var n=(d.getAttribute("data-theme")||sys())==="light"?"dark":"light";try{if(n===sys()){d.removeAttribute("data-theme");localStorage.removeItem(K)}else{d.setAttribute("data-theme",n);localStorage.setItem(K,n)}}catch(e){d.setAttribute("data-theme",n)}bar()}})();</script>
<link rel="stylesheet" href="/site.css?v=14">
<style>
.legal{background:var(--paper);padding:56px 0 80px}
.legal .wrap{max-width:820px}
.legal h1{font-size:clamp(1.9rem,5vw,3rem);margin-bottom:12px}
.legal .upd{color:var(--mut);font-size:.95rem;margin-bottom:32px}
.legal h2{font-size:clamp(1.15rem,2.6vw,1.45rem);margin:44px 0 14px;line-height:1.2}
.legal p,.legal li{max-width:68ch}
.legal p+p{margin-top:12px}
.legal ul{padding-left:1.2em;margin:10px 0 0}
.legal li+li{margin-top:6px}
.legal a{text-underline-offset:3px;font-weight:500}
.legal .sum{background:var(--ice);border-left:6px solid var(--coral);border-radius:var(--r);padding:22px 24px}
.legal .sum ul{margin:0}
.tbl{overflow-x:auto;margin-top:14px;border:2px solid var(--line);border-radius:var(--r)}
.tbl table{width:100%;border-collapse:collapse;font-size:.93rem;min-width:620px}
.tbl th,.tbl td{text-align:left;vertical-align:top;padding:12px 14px;border-bottom:1px solid var(--line)}
.tbl tr:last-child td{border-bottom:0}
.tbl th{background:var(--ice);font-weight:700}
.tbl code{font-size:.88em;background:var(--ice);padding:1px 6px;border-radius:6px;white-space:nowrap}
.legal .pref{margin-top:16px;cursor:pointer;font-family:inherit}
.back{display:inline-block;margin-top:44px;font-weight:700}
ol{padding-left:1.3em;margin:10px 0 0}.legal ol li+li{margin-top:8px}
</style>
</head><body class="noburger">

<header class="top"><div class="wrap">
  <a class="logo" href="/" aria-label="Mikro 3D Atölye ana sayfa"><span class="mark" aria-hidden="true"></span><span><b>Mikro 3D Atölye</b><small>Kişiye özel 3D baskı</small></span></a>
  <nav aria-label="Ana menü"><a href="/#urunler">Ürünler</a><a href="/#ozel">Özel sipariş</a><?= araclarMenu() ?><a href="/#atolye">Atölye</a></nav>
  <button class="theme-btn" type="button" onclick="temaDegis()" aria-label="Açık ya da koyu temaya geç" title="Açık / koyu tema"><svg class="i-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="i-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg></button>
</div></header>

<main class="legal"><div class="wrap">
  <h1>İade ve Değişim Politikası</h1>
  <p class="upd">Son güncelleme: <?= e($guncelleme) ?></p>

  <div class="sum">
    <ul>
      <li>Ürünlerimiz siparişinize göre üretildiği için <b>iade ve değişimi yalnızca kusurlu, hasarlı ya da yanlış gönderilen ürünlerde</b> yapıyoruz.</li>
      <li>Fikir değişikliği, beğenmeme ya da vazgeçme gibi sebeplerle iade almıyoruz.</li>
      <li>Kusurlu ürünü ücretsiz yeniden üretip gönderir ya da ücretini iade ederiz; kargo ücretleri bize aittir.</li>
      <li>Sorun yaşarsanız fotoğrafla <a href="<?= e($wa) ?>" rel="noopener">WhatsApp'tan</a> yazmanız yeterli.</li>
    </ul>
  </div>

  <h2>1. Neden yalnızca kusurlu ürünlerde iade alıyoruz?</h2>
  <p>Mikro 3D Atölye'deki her ürün, sipariş geldikten sonra Bursa'daki atölyemizde sizin için ayrı basılır. İsim, yazı, renk ve ölçü gibi seçimler size göre yapıldığından ürünler stoktan gönderilmez ve başka bir müşteriye satılamaz.</p>
  <p>Mesafeli Sözleşmeler Yönetmeliği'nin 15. maddesi uyarınca, tüketicinin istekleri veya kişisel ihtiyaçları doğrultusunda hazırlanan mallarda cayma hakkı kullanılamaz. Bu nedenle kişiye özel ürünlerde iade ve değişimi yalnızca ürün kusurlu, hasarlı ya da yanlış gönderilmişse yapıyoruz.</p>

  <h2>2. Hangi durumlar kusur sayılır?</h2>
  <ul>
    <li>Ürünün kırık, çatlak ya da eksik parçalı ulaşması</li>
    <li>Katmanların ayrılması, belirgin şekil bozukluğu gibi baskı hataları</li>
    <li>Sipariş verdiğinizden farklı isim, yazı, renk ya da ürün gönderilmesi</li>
    <li>Işıklı ürünlerde LED'in ya da adaptörün çalışmaması</li>
  </ul>

  <h2>3. Hangi durumlar kusur sayılmaz?</h2>
  <ul>
    <li>3D baskının doğası gereği yüzeyde görülen ince katman çizgileri</li>
    <li>Ekran ayarlarından kaynaklanan küçük renk tonu farkları</li>
    <li>Sipariş sırasında sizin yazdığınız ya da onayladığınız isim, yazı ve renkler</li>
    <li>Sitedeki önizlemeden farklı yazı tipi: önizleme fikir vermek içindir, siparişler baskıya en uygun yazı tipiyle hazırlanır</li>
    <li>Teslimattan sonra kullanım sırasında oluşan kırılma, çizilme ya da hasarlar</li>
  </ul>

  <h2>4. Kusurlu ürünü nasıl bildirirsiniz?</h2>
  <ol>
    <li>Ürünü teslim aldıktan sonra mümkünse <b>2 gün içinde</b> bize yazın. Bu süre geçtiyse de yazabilirsiniz; ne kadar erken bildirirseniz o kadar hızlı çözeriz.</li>
    <li><a href="<?= e($wa) ?>" rel="noopener">WhatsApp</a> ya da <a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a> üzerinden ad soyadınızı, siparişi verdiğiniz yeri (site, Shopier, Dolap, Instagram) ve sorunu gösteren fotoğraf ya da videoyu gönderin.</li>
    <li>Paket kargoda hasar görmüş görünüyorsa, mümkünse teslim alırken kargo görevlisine hasar tespit tutanağı tutturun ve paketi açmadan fotoğraflayın.</li>
  </ol>

  <h2>5. Nasıl çözüyoruz?</h2>
  <ul>
    <li><b>Yeniden üretim:</b> Kusurlu ürünü ücretsiz olarak yeniden basıp göndeririz. Üretim genellikle 2-3 iş günü sürer.</li>
    <li><b>Para iadesi:</b> Yeniden üretim istemezseniz ödediğiniz tutarı, ödemeyi yaptığınız yöntemle iade ederiz. İade, ürünün bize ulaşmasından ya da sorunun fotoğrafla netleşmesinden sonra en geç 14 gün içinde yapılır.</li>
    <li><b>Kargo:</b> Kusurlu ürünlerde gönderim ve gerekiyorsa geri gönderim kargo ücretleri bize aittir. Ürünü geri göndermeniz gerekirse size anlaşmalı kargo kodu veririz.</li>
  </ul>

  <h2>6. Shopier ve Dolap'tan verilen siparişler</h2>
  <p>Shopier ya da Dolap üzerinden verdiğiniz siparişlerde ilgili platformun kendi iade süreçleri de geçerlidir. Bu siparişlerde de kusur fark ederseniz doğrudan bize yazabilirsiniz; süreci birlikte yürütürüz.</p>

  <h2>7. Yasal haklarınız</h2>
  <p>Bu politika, 6502 sayılı Tüketicinin Korunması Hakkında Kanun'dan doğan yasal haklarınızı kısıtlamaz. Ayıplı mal nedeniyle sahip olduğunuz haklar saklıdır.</p>

  <h2>8. İletişim</h2>
  <p>Sorularınız için <a href="<?= e($wa) ?>" rel="noopener">WhatsApp</a>, <a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a> ya da <a href="<?= e($ig) ?>" rel="noopener">Instagram</a> üzerinden bize ulaşabilirsiniz.</p>

  <a class="back" href="/">← Ana sayfaya dön</a>
</div></main>

<footer><div class="wrap">
  <h2>Aklınızdaki ürünü birlikte tasarlayalım.</h2>
  <a class="btn light" href="<?= e($wa) ?>" rel="noopener">WhatsApp'tan yazın</a>
  <ul class="links" aria-label="İletişim">
    <li><a href="<?= e($ig) ?>" rel="noopener">Instagram</a></li>
    <li><a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a></li>
  </ul>
  <p class="copy">© <?= date('Y') ?> Mikro 3D Atölye</p>
</div></footer>

<div class="consent" id="consent" role="region" aria-label="Çerez tercihi" hidden>
  <p>Bu site, ziyaretlerin nasıl kullanıldığını anlamak için Google Analytics çerezleri kullanır. Siz kabul etmeden analiz çerezleri çalışmaz.</p>
  <div class="acts"><button type="button" class="btn sm" id="consent-yes">Kabul et</button><button type="button" class="btn sm ghost" id="consent-no">Reddet</button></div>
</div>
<script>
(function(){
  var KEY='m3d_cerez', box=document.getElementById('consent');
  function get(){ try{ return localStorage.getItem(KEY); }catch(e){ return null; } }
  function set(v){ try{ localStorage.setItem(KEY,v); }catch(e){} }
  function apply(v){ if(v==='evet') loadAnalytics(); box.hidden = (v==='evet'||v==='hayir'); }
  document.getElementById('consent-yes').onclick=function(){ set('evet'); apply('evet'); };
  document.getElementById('consent-no').onclick=function(){ set('hayir'); apply('hayir'); };
  var re=document.getElementById('consent-open'); if(re) re.onclick=function(){ box.hidden=false; box.querySelector('button').focus(); };
  apply(get());
})();
</script>
</body></html>
