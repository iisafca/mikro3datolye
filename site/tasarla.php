<?php
/* /tasarla: "Kendin Tasarla" galerisi, /tasarla/<ad>: tasarım uygulaması. Uygulamalar tasarim/ klasöründedir
   (tasarim-atolyesi/yayinla.py üretir); başlık, menü, tema ve altlık sitenin arac-ortak.php dosyasından gelir. */
require __DIR__.'/arac-ortak.php';
$site = 'https://mikro3datolye.com.tr';
$x = function($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
$liste = json_decode((string)@file_get_contents(__DIR__.'/tasarim/liste.json'), true) ?: [];
$s = isset($_GET['s']) && is_string($_GET['s']) ? $_GET['s'] : '';
$u = null; foreach ($liste as $t) if ($t['yol'] === $s) $u = $t;
$dosya = $u ? __DIR__.'/tasarim/'.$u['yol'].'.html' : '';
if ($s !== '' && (!$u || !is_file($dosya))) {
  http_response_code(404);
  echo aracBas('Tasarım bulunamadı', 'Bu adreste bir tasarım sayfası yok.', '/tasarla'), '<meta name="robots" content="noindex"></head><body>', aracUst('/tasarla'),
    '<main class="araclar"><div class="wrap"><h1>Bu tasarım bulunamadı</h1><p class="lead">Adres değişmiş olabilir. Bütün tasarımlar tek sayfada.</p><a class="btn" href="/tasarla">Tasarımlara dön</a></div></main>', aracAlt(), '</body></html>';
  exit;
}
$ld = function($d){ return '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org'] + $d, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG).'</script>'; };

if ($u) {
  $yol = '/tasarla/'.$u['yol']; $ac = $u['tanim'].' 3D önizle, WhatsApp\'tan sipariş ver.';
  // paylaşım görseli: araçların ortak görseli yerine ürünün kendisi
  echo str_replace(
    ['/og-araclar.png"', 'og:image:width" content="1200"', 'og:image:height" content="630"', 'Mikro 3D Atölye: 3D baskı için ücretsiz araçlar'],
    ['/tasarim/'.$u['gorsel'].'"', 'og:image:width" content="540"', 'og:image:height" content="500"', $x($u['ad'].' örneği')],
    aracBas($u['baslik'], $ac, $yol));
  echo $ld(['@type'=>'WebApplication','name'=>$u['baslik'],'url'=>$site.$yol,'description'=>$ac,'inLanguage'=>'tr','image'=>$site.'/tasarim/'.$u['gorsel'],'applicationCategory'=>'DesignApplication','operatingSystem'=>'Web','publisher'=>['@type'=>'Organization','name'=>'Mikro 3D Atölye','url'=>$site.'/']]);
  list($bas, $govde) = explode('<!--GOVDE-->', file_get_contents($dosya), 2);
  echo $bas, '</head><body class="tasarla">', aracUst('/tasarla'), $govde, aracAlt(), '</body></html>';
  exit;
}
$ogeler = []; foreach ($liste as $i => $t) $ogeler[] = ['@type'=>'ListItem','position'=>$i+1,'name'=>$t['ad'],'url'=>$site.'/tasarla/'.$t['yol']];
echo aracBas('Kendin Tasarla: Kişiye Özel 3D Baskı', 'Anahtarlık, QR stand, fotoğraf lambası, pasta süsü ve daha fazlasını kendin tasarla. 3D önizle, WhatsApp\'tan sipariş ver.', '/tasarla'),
  $ld(['@type'=>'ItemList','name'=>'Kendin Tasarla','itemListElement'=>$ogeler]);
?>
<style>.tasarimlar .pic{aspect-ratio:27/25}.tasarimlar .in p{margin-top:6px;color:var(--yazi2);font-size:.96rem;line-height:1.5}.tasarimlar .card{position:relative}.tasarimlar h2{font:600 1.08rem/1.35 var(--f-met);letter-spacing:0}.tasarimlar h2 a{text-decoration:none}.tasarimlar h2 a::after{content:"";position:absolute;inset:0;border-radius:var(--yo)}.tasarimlar .card:hover h2 a{text-decoration:underline}.tasarimlar h2 a:focus-visible{outline:0}.tasarimlar h2 a:focus-visible::after{outline:2px solid var(--odak);outline-offset:3px}.tasarim-not{margin-top:48px;color:var(--yazi2);max-width:62ch}@media(max-width:560px){.tasarimlar .in p{font-size:.88rem}}</style>
</head><body>
<?= aracUst('/tasarla') ?>
<main class="araclar"><div class="wrap">
  <h1>Kendin tasarla</h1>
  <p class="lead">Bir ürün seç, yazını ve renklerini gir, 3D olarak gör. Beğenince tasarımı WhatsApp'tan gönder; fiyatı ve teslim tarihini orada netleştirelim.</p>
  <div class="grid tasarimlar">
  <?php foreach ($liste as $i => $t): ?>
    <article class="card"><span class="pic"><img src="/tasarim/<?= $x($t['gorsel']) ?>" alt="" width="540" height="500"<?= $i > 3 ? ' loading="lazy"' : '' ?>></span><div class="in"><h2><a href="/tasarla/<?= $x($t['yol']) ?>"><?= $x($t['ad']) ?></a></h2><p><?= $x($t['tanim']) ?></p></div></article>
  <?php endforeach; ?>
  </div>
  <p class="tasarim-not">Görseller bilgisayar çizimidir. Her parça siparişten sonra atölyede basılır; renkler üründe biraz farklı görünebilir.</p>
</div></main>
<?= aracAlt() ?>
</body></html>
