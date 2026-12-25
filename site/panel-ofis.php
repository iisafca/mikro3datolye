<?php
/* Panel > Özet > "Plaza ofisi bağlantısı": ofis programının satış verisini okuması için anahtar.
   Anahtar yalnız oluşturulduğu anda bir kez gösterilir; veritabanında sha256 özeti durur (settings: ofis_anahtar, ofis_tarih). Veri adresi: ofis-veri.php */
function ofis_post($db,$a){
  if($a==='ofis_yeni'){
    $k='m3d_'.bin2hex(random_bytes(24)); $s=$db->prepare("REPLACE INTO settings(k,v) VALUES(?,?)");
    $s->execute(['ofis_anahtar',hash('sha256',$k)]); $s->execute(['ofis_tarih',date('Y-m-d H:i:s')]);
    $_SESSION['ofis_goster']=$k; back('Ofis anahtarı oluşturuldu. Aşağıdaki "Plaza ofisi bağlantısı" kutusundan kopyalayın.');
  }
  if($a==='ofis_kapat'){ $db->exec("DELETE FROM settings WHERE k IN ('ofis_anahtar','ofis_tarih')"); back('Ofis bağlantısı kapatıldı; eski anahtar artık çalışmaz.'); }
}
function ofis_panel($C,$S){
  $acik=($S['ofis_anahtar']??'')!==''; $k=(string)($_SESSION['ofis_goster']??''); unset($_SESSION['ofis_goster']);
  ob_start(); ?>
<details class="add"<?=$k!==''?' open':''?>><summary>Plaza ofisi bağlantısı · <?=$acik?'açık'.(!empty($S['ofis_tarih'])?' ('.date('d.m.Y',strtotime($S['ofis_tarih'])).')':''):'kapalı'?></summary>
<form method="post" class="row"><?=$C?>
<?php if($k!==''): ?><label class="lbl full2">Anahtar (yalnız şimdi gösterilir)<input id="ofisK" readonly value="<?=h($k)?>" onfocus="this.select()"></label>
<button type="button" class="alt" onclick="var i=document.getElementById('ofisK'),b=this;i.select();navigator.clipboard.writeText(i.value).then(function(){b.textContent='Kopyalandı'})">Kopyala</button>
<p class="full hint">Bu anahtarı ofiste Satış &amp; Finans → "Site bağlantısı" kutusuna yapıştırın. Başka kimseyle paylaşmayın.</p><?php endif; ?>
<button name="a" value="ofis_yeni"<?=$acik?' onclick="return confirm(\'Eski anahtar çalışmaz olacak. Yeni anahtar oluşturulsun mu?\')"':''?>><?=$acik?'Yeni anahtar oluştur':'Anahtar oluştur'?></button>
<?php if($acik): ?><button class="alt" name="a" value="ofis_kapat">Bağlantıyı kapat</button><?php endif; ?>
<p class="full hint">Atölyedeki ofis programı bu anahtarla satış, gider, stok ve ürün maliyetlerini okur; hiçbir kaydı değiştiremez. Müşteri adı, telefon ve notlar gönderilmez.</p>
</form></details>
<?php return ob_get_clean();
}
