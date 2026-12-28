<?php require 'config.php'; require 'urun-ortak.php'; require 'yazi-ortak.php'; require 'ozelgun.php'; require 'arac-ortak.php'; require 'vitrin-ortak.php';
/* Ana sayfa. Tasarım: Google Stitch taslağından uyarlandı; ürünler, kategoriler ve fotoğraflar panelden gelir. */
$wa     = WA;
$waMsg  = $wa . '?text=' . rawurlencode('Merhaba, kişiye özel bir ürün hakkında bilgi almak istiyorum.');
$ig     = 'https://www.instagram.com/mikro3datolye';
$shopier= 'https://www.shopier.com/mikro3datolye';
$dolap  = 'https://link.dolap.com/1e0r7d';
$mail   = 'info@mikro3datolye.com.tr';
$tel    = '0534 666 81 02';
$cats = kategoriSirala($db->query("SELECT DISTINCT category FROM products WHERE active=1")->fetchAll(PDO::FETCH_COLUMN));
$c = is_string($_GET['k'] ?? '') ? ($_GET['k'] ?? '') : '';
if($c!=='' && $cats && !in_array($c,$cats,true)){ header('Location: /#urunler',true,302); exit; }   // eski kategori bağlantıları boş sayfa açmasın
$yorumlar = yorumlar($db);
$st = $c !== '' ? $db->prepare("SELECT * FROM products WHERE active=1 AND category=? ORDER BY id DESC") : $db->prepare("SELECT * FROM products WHERE active=1 AND ?='' ORDER BY id DESC");
$st->execute([$c]); $items = $st->fetchAll();
// Fotoğrafı olan ürünler (en yeniden eskiye): giriş, galeri ve alt bilgi fotoğrafları buradan gelir
$pics = $db->query("SELECT * FROM products WHERE active=1 AND image IS NOT NULL AND image<>'' ORDER BY id DESC")->fetchAll();
$catImg = []; foreach($pics as $p) if(!isset($catImg[$p['category']])) $catImg[$p['category']] = $p['image'];
$catNum = $db->query("SELECT category, COUNT(*) FROM products WHERE active=1 GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);
$aboutPic = $pics[2] ?? $pics[0] ?? null;
$og = ogAktif($db);   // özel gün teması (takvime göre ya da panelden)

// --- SEO: başlık, açıklama, paylaşım görseli ve yapısal veri ---
$seoTitle = 'Kişiye Özel 3D Baskı Hediyelik ve Dekorasyon | Mikro 3D Atölye';
$seoDesc  = 'Bursa\'da butik 3D baskı atölyesi: isme özel ledli isimlikler, hediyelikler ve ev dekorasyonu. Fikrinizi WhatsApp\'tan yazın, birlikte üretelim.';
$seoImg   = $pics ? SITE.'/uploads/'.$pics[0]['image'] : '';
$all = $c === '' ? $items : $db->query("SELECT * FROM products WHERE active=1 ORDER BY id DESC")->fetchAll();
$ld = [
  ['@context'=>'https://schema.org','@type'=>'OnlineStore','@id'=>SITE.'/#atolye','name'=>'Mikro 3D Atölye','url'=>SITE.'/',
   'description'=>$seoDesc,'email'=>$mail,'telephone'=>'+905346668102',
   'sameAs'=>[$ig,$shopier],
   'address'=>['@type'=>'PostalAddress','addressLocality'=>'Bursa','addressCountry'=>'TR'],
   'contactPoint'=>['@type'=>'ContactPoint','contactType'=>'customer service','telephone'=>'+905346668102','email'=>$mail,'availableLanguage'=>'Turkish']]
   + ($seoImg ? ['image'=>$seoImg] : []),
  ['@context'=>'https://schema.org','@type'=>'WebSite','name'=>'Mikro 3D Atölye','alternateName'=>'mikro3datolye','url'=>SITE.'/','inLanguage'=>'tr','publisher'=>['@id'=>SITE.'/#atolye']],
];
if($all){
  $li=[]; foreach($all as $i=>$p) $li[]=['@type'=>'ListItem','position'=>$i+1,'name'=>$p['name'],'url'=>SITE.urunUrl($p)];
  $ld[]=['@context'=>'https://schema.org','@type'=>'ItemList','name'=>'Mikro 3D Atölye ürünleri','itemListElement'=>$li];
}

function ic($n){
  static $I = [
    'arrow'=>'<path d="M5 12h14M13 6l6 6-6 6"/>',
    'ne'=>'<path d="M7 17L17 7M9 7h8v8"/>',
    'chat'=>'<path d="M20 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20l1.2-4.2A8.5 8.5 0 1 1 20 11.5z"/>',
    'star'=>'<path d="M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.4 6.7 19.4l1.2-6-4.5-4.1 6-.7z"/>',
    'gift'=>'<rect x="3" y="8" width="18" height="13" rx="1.5"/><path d="M3 12h18M12 8v13M12 8c-1.6-3.2-5.4-4-6.2-2s2.2 2 6.2 2zm0 0c1.6-3.2 5.4-4 6.2-2s-2.2 2-6.2 2z"/>',
    'heart'=>'<path d="M12 20s-7.5-4.6-9-9.6C2 6.9 4.3 4 7.4 4c2 0 3.5 1.1 4.6 2.7C13.1 5.1 14.6 4 16.6 4 19.7 4 22 6.9 21 10.4 19.5 15.4 12 20 12 20z"/>',
    'tag'=>'<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.4"/>',
    'drop'=>'<path d="M12 3c3.2 4.2 6 7.6 6 11a6 6 0 0 1-12 0c0-3.4 2.8-6.8 6-11z"/>',
    'ruler'=>'<path d="M3 17L17 3l4 4L7 21z"/><path d="M7.5 12.5l2 2M10.5 9.5l2 2M13.5 6.5l2 2"/>',
    'printer'=>'<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M4 8h16M10 8v3l2 2 2-2V8M8 17.5h8"/>',
    'layers'=>'<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
    'spool'=>'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/>',
    'phone'=>'<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
    'mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    'insta'=>'<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8"/>',
    'bulb'=>'<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z"/>',
    'home'=>'<path d="M4 11l8-7 8 7v9a1 1 0 0 1-1 1h-5v-6h-4v6H5a1 1 0 0 1-1-1z"/>',
    'pen'=>'<path d="M4 20l4-1 11-11-3-3L5 16z"/><path d="M14 6l3 3"/>',
    'users'=>'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
    'send'=>'<path d="M21 3L3 10.5l7 2.5 2.5 7z"/><path d="M10 13L21 3"/>',
  ];
  return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">'.($I[$n]??'').'</svg>';
}
function pola($p,$cls='',$tag='',$eager=false){
  return '<a class="pola '.$cls.'" href="'.h(urunUrl($p)).'"><img src="uploads/'.h($p['image']).'" alt="'.h($p['name']).'" '.($eager?'fetchpriority="high"':'loading="lazy"').'><span class="cap"><span>'.h($p['name']).'</span>'.($tag!==''?'<span class="tag dark">'.$tag.'</span>':'').'</span></a>';
}
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script>
document.documentElement.className='js';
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
<title><?= h($seoTitle) ?></title>
<meta name="description" content="<?= h($seoDesc) ?>">
<link rel="canonical" href="<?= SITE ?>/">
<meta property="og:type" content="website"><meta property="og:site_name" content="Mikro 3D Atölye"><meta property="og:locale" content="tr_TR">
<meta property="og:title" content="<?= h($seoTitle) ?>"><meta property="og:description" content="<?= h($seoDesc) ?>"><meta property="og:url" content="<?= SITE ?>/">
<?php if($seoImg): ?><meta property="og:image" content="<?= h($seoImg) ?>"><meta name="twitter:card" content="summary_large_image"><?php endif; ?>
<script type="application/ld+json"><?= json_encode($ld,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP) ?></script>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/app-icon.php?s=180&amp;v=2">
<meta name="color-scheme" content="dark light">
<meta name="theme-color" content="#131224" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#f3f3f7" media="(prefers-color-scheme: light)">
<link rel="preload" href="unbounded-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<script>(function(){var d=document.documentElement,K="m3d_tema",C={dark:"#131224",light:"#f3f3f7"};function sys(){return window.matchMedia&&matchMedia("(prefers-color-scheme: light)").matches?"light":"dark"}function bar(){var t=d.getAttribute("data-theme"),m=document.querySelectorAll("meta[name=theme-color]");for(var i=0;i<m.length;i++)m[i].content=t?C[t]:(/light/.test(m[i].media)?C.light:C.dark)}var s=null;try{s=localStorage.getItem(K)}catch(e){}if(s==="light"||s==="dark"){d.setAttribute("data-theme",s);bar()}window.temaDegis=function(){var n=(d.getAttribute("data-theme")||sys())==="light"?"dark":"light";try{if(n===sys()){d.removeAttribute("data-theme");localStorage.removeItem(K)}else{d.setAttribute("data-theme",n);localStorage.setItem(K,n)}}catch(e){d.setAttribute("data-theme",n)}bar()}})();</script>
<link rel="stylesheet" href="site.css?v=16"><?= ogHead($db) ?></head><body>
<?= ogBar($db,'#urunler') ?>

<header class="top" id="top"><div class="wrap">
  <a class="logo" href="./" aria-label="Mikro 3D Atölye ana sayfa"><span class="mark" aria-hidden="true"></span><span><b>Mikro 3D Atölye</b><small>Kişiye özel 3D baskı</small></span></a>
  <nav id="menu" aria-label="Ana menü"><a href="#urunler">Ürünler</a><a href="#ozel">Özel sipariş</a><?php if(yaziSay($db)): ?><a href="/rehber">Rehber</a><?php endif; ?><?= araclarMenu() ?><a href="#sss">SSS</a><a href="#iletisim">İletişim</a><a class="btn sm" href="<?= h($waMsg) ?>" rel="noopener">WhatsApp'tan yaz</a></nav>
  <button class="theme-btn" type="button" onclick="temaDegis()" aria-label="Açık ya da koyu temaya geç" title="Açık / koyu tema"><svg class="i-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="i-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg></button>
  <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu" aria-label="Menüyü aç"><span></span><span></span><span></span></button>
</div></header>

<main>
<section class="giris"><div class="wrap">
  <div class="giris-yazi">
    <h1>Adınıza özel 3D&nbsp;baskı, katman&nbsp;katman</h1>
    <p class="alt">Bursa'daki atölyemizde isimlik, lamba, hediyelik ve ev eşyası basıyoruz.</p>
    <form class="dene" id="dene" action="<?= h($wa) ?>" method="get">
      <label for="isim">Bir isim deneyin</label>
      <div class="dene-sat"><input id="isim" name="isim" maxlength="12" placeholder="Umay" autocomplete="off" spellcheck="false"><button class="btn" type="submit">Fiyat sor</button></div>
    </form>
    <a class="diger" href="#urunler">Tüm ürünlere bak</a>
  </div>
  <div class="sahne">
    <svg class="tabela" id="tabela" viewBox="0 0 800 600" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Işıklı isimlik önizlemesi">
      <defs><radialGradient id="huzme"><stop offset="0" stop-color="#ffe9ad" stop-opacity=".62"/><stop offset=".55" stop-color="#ffe9ad" stop-opacity=".2"/><stop offset="1" stop-color="#ffe9ad" stop-opacity="0"/></radialGradient><filter id="yumusak" x="-30%" y="-150%" width="160%" height="400%"><feGaussianBlur stdDeviation="26"/></filter></defs>
      <rect x="-800" y="372" width="2400" height="1200" fill="#25223f"/>
      <ellipse class="isik-g" cx="400" cy="428" rx="380" ry="54" fill="url(#huzme)"/>
      <ellipse cx="406" cy="402" rx="300" ry="9" fill="#0f0d20" fill-opacity=".55" filter="url(#yumusak)"/>
      <g class="harfler"></g>
    </svg>
    <div class="sahne-alt">
      <fieldset class="renkler" aria-label="İsimlik rengi"><?php foreach(['Mercan'=>'#ff6262','Sarı'=>'#ffc531','Turkuaz'=>'#25bcd6','Yeşil'=>'#43b86a','Mor'=>'#8d6bff'] as $k=>$v): ?><label title="<?= $k ?>"><input type="radio" name="renk" value="<?= $k ?>" data-c="<?= $v ?>" aria-label="<?= $k ?>"<?= $k==='Mercan'?' checked':'' ?>><span style="--c:<?= $v ?>"></span></label><?php endforeach; ?></fieldset>
      <label class="isik"><input type="checkbox" role="switch" id="isik" checked>Işık</label>
    </div>
  </div>
</div></section>

<section class="bol" id="urunler"><div class="wrap">
  <div class="bol-bas"><h2><?= $c!==''?h($c):'Atölyeden çıkanlar' ?></h2>
  <?php if($cats): ?><nav class="pills" aria-label="Kategoriler"><a href="./#urunler"<?= $c===''?' aria-current="page"':'' ?>>Tümü</a><?php foreach($cats as $k): ?><a href="?k=<?= urlencode($k) ?>#urunler"<?= $c===$k?' aria-current="page"':'' ?>><?= h($k) ?></a><?php endforeach; ?></nav><?php endif; ?></div>
  <?php if(!$items): ?><div class="empty"><b>Ürünler yakında burada</b><p>Şimdilik Shopier ve Dolap mağazalarımıza göz atabilir ya da aklınızdaki ürünü bize yazabilirsiniz.</p>
    <div class="acts"><a class="btn" href="<?= $shopier ?>" rel="noopener">Shopier mağazası</a><a class="btn ghost" href="<?= h($waMsg) ?>" rel="noopener">WhatsApp'tan yaz</a></div></div><?php endif; ?>
  <div class="grid vitrin"><?php foreach($items as $p) echo urunKart($p); ?></div>
</div></section>

<?php if($yorumlar): ?><section class="bol" id="yorumlar"><div class="wrap">
  <div class="bol-bas"><h2>Müşteriler ne diyor?</h2><a href="<?= $dolap ?>" rel="noopener">Dolap mağazamız</a></div>
  <div class="yorumlar"><?php foreach($yorumlar as $y) echo yorumKart($y); ?></div>
</div></section>

<?php endif; ?><section class="bol" id="ozel"><div class="wrap adimlar">
  <figure class="cizim"><svg id="katman" viewBox="0 70 480 390" role="img" aria-label="Katman katman basılan bir vazonun çizimi"></svg><figcaption id="katman-no" aria-hidden="true"></figcaption></figure>
  <div>
    <h2>Aklınızdakini birlikte basalım</h2>
    <ol>
      <li><b aria-hidden="true">1</b><div><h3>Fikrinizi anlatın</h3><p>WhatsApp'tan fotoğraf, ölçü ya da sadece fikrinizi yazın. Hazır 3D modeliniz olması gerekmiyor.</p></div></li>
      <li><b aria-hidden="true">2</b><div><h3>Birlikte netleştirelim</h3><p>Malzemeye ve renge birlikte karar veririz. Fiyatı da burada konuşuruz.</p></div></li>
      <li><b aria-hidden="true">3</b><div><h3>Atölyede basılsın</h3><p>Onayınızdan sonra baskıya geçeriz. Üretim genellikle 2-3 iş günü sürer.</p></div></li>
    </ol>
    <div class="acts"><a class="btn" href="<?= h($waMsg) ?>" rel="noopener">WhatsApp'tan yaz</a></div>
  </div>
</div></section>

<section class="bol" id="atolye"><div class="wrap">
  <div class="bol-bas"><h2>Sipariş vermeden önce</h2></div>
  <dl class="kunye">
    <div><dt>Atölye</dt><dd>Bursa. Her ürün siparişten sonra kendi yazıcımızda basılır.</dd></div>
    <div><dt>Üretim süresi</dt><dd>Genellikle 2-3 iş günü. Toplu siparişlerde uzayabilir.</dd></div>
    <div><dt>Malzeme</dt><dd>Kullanım amacına göre PLA, PLA+, PETG, TPU ya da teknik filamentler.</dd></div>
    <div><dt>Kargo</dt><dd>Shopier siparişlerinde 100 ₺, 2.000 ₺ ve üzerinde ücretsiz.</dd></div>
    <div><dt>Renk</dt><dd>Atölyedeki güncel filament stoğundan siz seçersiniz.</dd></div>
    <div><dt>Toplu sipariş</dt><dd>Nikâh, doğum günü ve kurumsal işler için fiyat sorun.</dd></div>
    <div><dt>Kişiselleştirme</dt><dd>Ürüne uygunsa isim, tarih ya da kısa bir yazı işlenir, ölçü alanınıza göre uyarlanır.</dd></div>
    <div><dt>Mağazalar</dt><dd><a href="<?= $shopier ?>" rel="noopener">Shopier</a> ve <a href="<?= $dolap ?>" rel="noopener">Dolap</a></dd></div>
  </dl>
</div></section>

<?php $sonY=sonYazilar($db); if($sonY): ?><section class="bol" id="rehber"><div class="wrap">
  <div class="bol-bas"><h2>Atölyeden notlar</h2><a href="/rehber">Tüm yazılar</a></div>
  <ul class="yazilar"><?php foreach($sonY as $x): ?><li><a href="<?= h(yaziUrl($x)) ?>"><h3><?= h($x['title']) ?></h3><p><?= h(kisalt($x['description'],110)) ?></p><span><?= yaziSure($x['body']??'') ?> dk</span></a></li><?php endforeach; ?></ul>
</div></section><?php endif; ?>

<section class="bol" id="sss"><div class="wrap iki">
  <div><h2>Sık sorulanlar</h2><p class="not">Burada yoksa WhatsApp'tan sorun.</p></div>
  <div class="faq">
    <details open><summary>Ürünlere isim ya da yazı eklenebilir mi?</summary><p>Ürüne uygunsa evet. Bir isim ya da kısa bir yazı ürüne işlenebilir. Hangi ürünlerde mümkün olduğunu WhatsApp'tan sorabilirsiniz.</p></details>
    <details><summary>Hangi renkler var?</summary><p>Renk seçenekleri atölyedeki güncel filament stoğuna göre değişir. Hangi renklerin hazır olduğunu sormanız yeterli.</p></details>
    <details><summary>Hangi malzemeleri kullanıyorsunuz?</summary><p>Malzeme ürünün kullanım amacına göre seçilir: PLA, PLA+, PETG, TPU ya da ABS ve benzeri teknik filamentler.</p></details>
    <details><summary>Aklımda sadece bir fikir var, 3D modelim yok. Olur mu?</summary><p>Olur. Fotoğraf, ölçü ya da sadece fikrinizi paylaşın. Uygun projelerde mevcut modelleri uyarlıyor, basit tasarımlar hazırlıyoruz.</p></details>
    <details><summary>Siparişim ne kadar sürede hazır olur?</summary><p>Üretim genellikle 2-3 iş günü sürer, çoğu zaman daha kısa. Toplu siparişlerde süre uzayabilir. Kargo süresi buna dahil değildir.</p></details>
    <details><summary>Kargo ücreti ne kadar?</summary><p>Shopier mağazamızdan verilen siparişlerde kargo ücreti 100 ₺'dir; 2.000 ₺ ve üzeri siparişlerde kargo ücretsizdir. Özel siparişlerde teslimat ayrıntılarını birlikte netleştiririz.</p></details>
    <details><summary>Toplu sipariş alıyor musunuz?</summary><p>Evet. Toplu alımlarda fiyat için WhatsApp ya da e-posta ile yazabilirsiniz.</p></details>
  </div>
</div></section>

<section class="bol iletisim" id="iletisim"><div class="wrap">
  <div class="iki">
    <div>
      <h2>Bir cümle yazmanız yeter</h2>
      <p class="not">Fikrinizin 3D baskıya uygun olup olmadığına birlikte bakalım.</p>
      <ul class="c-list">
        <li><span>WhatsApp</span><a href="<?= h($waMsg) ?>" rel="noopener"><?= $tel ?></a></li>
        <li><span>E-posta</span><a href="mailto:<?= $mail ?>"><?= $mail ?></a></li>
        <li><span>Instagram</span><a href="<?= $ig ?>" rel="noopener">@mikro3datolye</a></li>
      </ul>
    </div>
    <form class="form-panel" id="waform" action="<?= h($wa) ?>" method="get" target="_blank" rel="noopener">
      <label>Adınız<input name="ad" autocomplete="name" placeholder="Elif"></label>
      <label>Ne yaptırmak istiyorsunuz?<textarea name="text" required placeholder="Ürün, boyut, renk ya da isim"></textarea></label>
      <button class="btn" type="submit">WhatsApp'ta aç</button>
      <p class="note">Mesajınız WhatsApp'ta hazır açılır. Fotoğrafı orada ekleyebilirsiniz.</p>
    </form>
  </div>
  <div class="insta-gate" id="insta-gate">
    <p>Instagram paylaşımlarını burada göstermek için Instagram'ın kendi kodu yüklenir ve Instagram çerez kullanabilir. Düğmeye basana kadar hiçbir şey yüklenmez.</p>
    <button type="button" class="btn sm ghost" id="insta-show">Paylaşımları göster</button>
  </div>
  <div class="insta-grid" id="insta-grid" hidden>
    <?php foreach(['DfUW1MQEdQu','DfNewD3EVX3','DfCdVeEDcUP','De7Tb1gEcvv','DepeuPOEb8x','DehiU-LERYV'] as $pid): ?><blockquote class="instagram-media" data-instgrm-permalink="https://www.instagram.com/p/<?= $pid ?>/" data-instgrm-version="14"><a href="https://www.instagram.com/p/<?= $pid ?>/" rel="noopener">Paylaşımı Instagram'da gör</a></blockquote>
    <?php endforeach; ?>
  </div>
</div></section>
</main>

<footer><div class="wrap">
  <div class="foot-cols">
    <div><h2>Mikro 3D Atölye</h2></div>
    <div><h3>Sayfalar</h3><ul><li><a href="#urunler">Ürünler</a></li><li><a href="#ozel">Özel sipariş</a></li><li><a href="/rehber">Rehber</a></li><li><a href="/3d-araclar">3D araçlar</a></li></ul></div>
    <div><h3>İletişim</h3><ul><li><a href="<?= h($waMsg) ?>" rel="noopener"><?= $tel ?></a></li><li><a href="mailto:<?= $mail ?>"><?= $mail ?></a></li><li><a href="<?= $ig ?>" rel="noopener">@mikro3datolye</a></li></ul></div>
    <div><h3>Mağazalar</h3><ul><li><a href="<?= $shopier ?>" rel="noopener">Shopier</a></li><li><a href="<?= $dolap ?>" rel="noopener">Dolap</a></li></ul></div>
  </div>
  <p class="copy"><span>© <?= date('Y') ?> Mikro 3D Atölye, Bursa</span><button type="button" class="linkbtn" id="consent-open">Çerez tercihi</button><a href="gizlilik.php">Gizlilik ve çerezler</a><a href="/iade-politikasi">İade politikası</a></p>
</div></footer>

<a class="wa-fab" href="<?= h($waMsg) ?>" rel="noopener" aria-label="WhatsApp'tan yaz"><?= ic('chat') ?></a>

<div class="consent" id="consent" role="region" aria-label="Çerez tercihi" hidden>
  <p>Bu site, ziyaretlerin nasıl kullanıldığını anlamak için Google Analytics çerezleri kullanır. Siz kabul etmeden analiz çerezleri çalışmaz. Tercihinizi sayfanın altındaki "Çerez tercihi" bağlantısından değiştirebilirsiniz. <a href="gizlilik.php">Ayrıntılı bilgi</a></p>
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
  var re=document.getElementById('consent-open');
  if(re) re.onclick=function(){ box.hidden=false; box.querySelector('button').focus(); };
  apply(get());
})();
</script>
<script>
(function(){
  /* Instagram paylaşımları yalnızca düğmeye basılınca yüklenir */
  var KEY='m3d_ig', gate=document.getElementById('insta-gate'), grid=document.getElementById('insta-grid');
  function get(){ try{ return localStorage.getItem(KEY); }catch(e){ return null; } }
  function set(v){ try{ localStorage.setItem(KEY,v); }catch(e){} }
  function show(){
    gate.hidden=true; grid.hidden=false;
    if(window.instgrm){ window.instgrm.Embeds.process(); return; }
    var s=document.createElement('script'); s.async=true; s.src='https://www.instagram.com/embed.js';
    s.onload=function(){ if(window.instgrm) window.instgrm.Embeds.process(); };
    document.body.appendChild(s);
  }
  document.getElementById('insta-show').onclick=function(){ set('evet'); show(); };
  if(get()==='evet') show();

  /* Telefonda açılır menü */
  var hdr=document.querySelector('.top'), mb=hdr.querySelector('.menu-btn');
  function close(){ hdr.classList.remove('open'); mb.setAttribute('aria-expanded','false'); mb.setAttribute('aria-label','Menüyü aç'); }
  mb.onclick=function(){ var o=hdr.classList.toggle('open'); mb.setAttribute('aria-expanded',o?'true':'false'); mb.setAttribute('aria-label',o?'Menüyü kapat':'Menüyü aç'); };
  hdr.querySelectorAll('nav a').forEach(function(a){ a.addEventListener('click',close); });
  document.addEventListener('keydown',function(e){ if(e.key==='Escape') close(); });

  /* İletişim formu: mesajı WhatsApp'ta hazır açar, hiçbir yere kaydetmez */
  var wf=document.getElementById('waform');
  wf.addEventListener('submit',function(e){
    e.preventDefault();
    var ad=wf.elements.namedItem('ad').value.trim(), m=wf.elements.namedItem('text').value.trim();
    var t='Merhaba'+(ad?', ben '+ad:'')+'. '+m;
    window.open(wf.action+'?text='+encodeURIComponent(t),'_blank','noopener');
  });

})();
</script>
<script src="/giris.js?v=1" defer></script><?php if($yorumlar): ?><script src="/galeri.js?v=1" defer></script><?php endif; ?>
</body></html>
