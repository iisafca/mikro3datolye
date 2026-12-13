<?php
/* /3d-araclar: 3D yardımcı araçların listesi. Liste arac-ortak.php içindeki araclar() fonksiyonundan gelir. */
require __DIR__.'/arac-ortak.php';
$ld = ['@context'=>'https://schema.org','@type'=>'ItemList','name'=>'3D Yardımcı Araçlar','itemListElement'=>[]];
foreach (araclar() as $i => $a) $ld['itemListElement'][] = ['@type'=>'ListItem','position'=>$i+1,'name'=>$a[1],'url'=>'https://mikro3datolye.com.tr'.$a[0]];
echo aracBas('3D Yardımcı Araçlar', 'Ücretsiz 3D baskı araçları: maliyet hesaplama, BIN/GLB/OBJ dosyalarını STL\'ye dönüştürme ve Gridfinity kutu ve taban plakası tasarlama. Hepsi tarayıcıda çalışır.', '/3d-araclar');
?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?></script>
</head><body>

<?= aracUst('/3d-araclar') ?>

<main class="araclar"><div class="wrap">
  <h1>3D Yardımcı Araçlar</h1>
  <p class="lead">Atölyede kendi işimiz için kullandığımız araçları herkese açtık. Hepsi ücretsiz ve tarayıcınızda çalışır. Dosyalarınız ve girdiğiniz değerler bize gönderilmez.</p>
  <div class="arac-k">
  <?php foreach (araclar() as $a): ?>
    <a href="<?= $a[0] ?>"><?= aracIkon($a[3]) ?><h2><?= htmlspecialchars($a[1]) ?></h2><p><?= htmlspecialchars($a[2]) ?></p><b>Aç →</b></a>
  <?php endforeach; ?>
  </div>
</div></main>

<?= aracAlt() ?>
</body></html>
