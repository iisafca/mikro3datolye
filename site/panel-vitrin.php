<?php
/* Atölye paneli: ürün galerisi (birden çok fotoğraf) ve Yorumlar sekmesi.
   admin.php tarafından yüklenir; tek başına bir sayfa değildir. admin.php'deki h, back, saveImg, urlImg yardımcılarını kullanır. */
if(!function_exists('h')){ http_response_code(404); exit; }
require_once __DIR__.'/vitrin-ortak.php';

const YORUM_KAYNAK=['Dolap','Shopier','Instagram','WhatsApp','Google','Diğer'];

/* product_images.src: fotoğrafın Shopier adresi (elle eklenenlerde boş). file boşsa fotoğraf gösterilmez ama
   kaydı durur; böylece panelden silinen ya da ana fotoğrafla aynı olan kare sonraki eşitlemede geri gelmez. */
function vitrin_migrate($db,$S){
  if(($S['vitrin_v']??'')==='1') return;
  $db->exec("CREATE TABLE IF NOT EXISTS product_images(
    id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, file VARCHAR(80) NOT NULL DEFAULT '', src VARCHAR(255) NULL,
    sort INT NOT NULL DEFAULT 0, INDEX(product_id)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS reviews(
    id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NULL, source VARCHAR(30) NOT NULL DEFAULT 'Dolap', author VARCHAR(60) NOT NULL DEFAULT '',
    body VARCHAR(1000) NOT NULL DEFAULT '', image VARCHAR(80) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1) CHARSET=utf8mb4");
  // Kategoriler bir kez yeniden düzenlenir; sonrasında panelde yazılan kategori geçerlidir.
  $u=$db->prepare("UPDATE products SET category=? WHERE id=?");
  foreach($db->query("SELECT id,name,category FROM products")->fetchAll() as $p) $u->execute([kategoriTahmin($p['name'],$p['category']),$p['id']]);
  $db->exec("REPLACE INTO settings(k,v) VALUES('vitrin_v','1')");
}

/* Ürün adından kategori. Tanınmayan üründe $yedek kalır. */
function kategoriTahmin($ad,$yedek='Diğer'){
  $s=slug($ad);
  foreach(['konteyner|kalemlik|vitrin|masaustu|telefon'=>3,'cerceve|mumluk|magnet|anahtarlik|hediyelik'=>1,'bardak|altlig|kahve|kapsul|mutfak'=>2,'isimlik|lamba|aydinlatma'=>0] as $re=>$i)
    if(preg_match('/'.$re.'/',$s)) return KATEGORILER[$i];
  return $yedek;
}

/* ---------- Galeri ---------- */
/* Fotoğrafın 16×16 gri özeti; aynı karenin iki kez görünmemesi için karşılaştırılır. */
function foto_ozet($file){
  $d=@file_get_contents(__DIR__.'/uploads/'.basename((string)$file)); $s=$d?@imagecreatefromstring($d):false; if(!$s) return null;
  $k=imagecreatetruecolor(16,16); imagecopyresampled($k,$s,0,0,0,0,16,16,imagesx($s),imagesy($s)); $o=[];
  for($y=0;$y<16;$y++) for($x=0;$x<16;$x++){ $c=imagecolorat($k,$x,$y); $o[]=((($c>>16)&255)+(($c>>8)&255)+($c&255))/3; }
  return $o;
}
function foto_ayni($a,$b){ if(!$a||!$b) return false; $t=0; foreach($a as $i=>$v) $t+=abs($v-$b[$i]); return $t/256<4; }
function foto_sil($file){ if((string)$file!=='') @unlink(__DIR__.'/uploads/'.basename($file)); }

/* Shopier'deki fotoğraf listesini ürünün galerisine işler. $bitis: bu saatten sonra yeni fotoğraf indirilmez.
   [eklenen, kalan] döndürür. Elle eklenen fotoğraflara dokunmaz. */
function galeri_esitle($db,$pid,$urls,$bitis){
  if(!$urls) return [0,0];
  $s=$db->prepare("SELECT * FROM product_images WHERE product_id=?"); $s->execute([$pid]); $rows=$s->fetchAll();
  $s=$db->prepare("SELECT image FROM products WHERE id=?"); $s->execute([$pid]); $ana=$s->fetchColumn();
  $var=[]; $del=$db->prepare("DELETE FROM product_images WHERE id=?");
  // Aynı Shopier fotoğrafı iki kez kayıtlıysa biri kalır (dosyası olan), diğeri silinir.
  $tek=[];
  foreach($rows as $i=>$r){
    $k=(string)$r['src']; if($k==='') continue;
    if(!isset($tek[$k])){ $tek[$k]=$i; continue; }
    $at=$i; if($rows[$tek[$k]]['file']==='' && $r['file']!==''){ $at=$tek[$k]; $tek[$k]=$i; }
    if($rows[$at]['file']!==$ana) foto_sil($rows[$at]['file']); $del->execute([$rows[$at]['id']]); unset($rows[$at]);
  }
  foreach($rows as $i=>$r){
    if((string)$r['src']==='') continue;
    if(in_array($r['src'],$urls,true)){ $var[$r['src']]=$r; continue; }
    foto_sil($r['file']); $del->execute([$r['id']]); unset($rows[$i]);
  }
  $yeni=0; $kalan=0; $ozet=null;
  $ins=$db->prepare("INSERT INTO product_images(product_id,file,src,sort) VALUES(?,?,?,?)"); $sr=$db->prepare("UPDATE product_images SET sort=? WHERE id=?");
  foreach($urls as $n=>$src){
    if(isset($var[$src])){ if((int)$var[$src]['sort']!==$n) $sr->execute([$n,$var[$src]['id']]); continue; }
    if(time()>=$bitis){ $kalan++; continue; }
    $f=urlImg($src); if(!$f){ $kalan++; continue; }
    if($ozet===null){ $ozet=[foto_ozet($ana)]; foreach($rows as $r) if($r['file']!=='') $ozet[]=foto_ozet($r['file']); }
    $o=foto_ozet($f); $ayni=false; foreach($ozet as $x) if(foto_ayni($o,$x)){ $ayni=true; break; }
    if($ayni){ foto_sil($f); $f=''; } else { $ozet[]=$o; $yeni++; }
    $ins->execute([$pid,$f,$src,$n]);
  }
  return [$yeni,$kalan];
}

/* Birden çok dosya seçilen alanı ($_FILES['x'] dizisi) tek tek dosyalara çevirir. */
function coklu_dosya($k){
  $f=$_FILES[$k]??null; if(!$f||!is_array($f['name'])) return [];
  $o=[]; foreach($f['name'] as $i=>$n) if($n!=='') $o[]=['error'=>$f['error'][$i],'tmp_name'=>$f['tmp_name'][$i]];
  return $o;
}

/* Ürün düzenleme bölümünün altındaki fotoğraf kutusu. */
function galeri_panel($db,$C,$p){
  $s=$db->prepare("SELECT id,file FROM product_images WHERE product_id=? AND file<>'' ORDER BY sort, id"); $s->execute([$p['id']]); $rows=$s->fetchAll();
  $o='<div class="gal"><b>Diğer fotoğraflar ('.count($rows).')</b><p class="hint">Shopier\'deki fotoğraflar eşitlemeyle kendiliğinden gelir. Buradan ayrıca fotoğraf ekleyebilirsiniz.</p><div class="gal-l">';
  foreach($rows as $r) $o.='<form method="post">'.$C.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><img src="uploads/'.h($r['file']).'" alt="" loading="lazy"><button class="alt" name="a" value="fgana">Ana yap</button><button class="del" name="a" value="fgdel" onclick="return confirm(\'Bu fotoğraf siteden silinsin mi? Shopier\\\'de durmaya devam eder.\')">Sil</button></form>';
  return $o.'</div><form method="post" enctype="multipart/form-data" class="row">'.$C.'<input type="hidden" name="id" value="'.(int)$p['id'].'"><label class="lbl full">Fotoğraf ekle (birden çok seçebilirsiniz)<input type="file" name="fotolar[]" multiple required accept="image/jpeg,image/png,image/webp"></label><button name="a" value="fgadd">Fotoğrafları ekle</button></form></div>';
}

/* ---------- Form işlemleri ---------- */
function vitrin_post($db,$a,$id,$P){
  if($a==='pdel'){   // ürün silinirken galerisi de silinir; ürünü admin.php siler
    $s=$db->prepare("SELECT file FROM product_images WHERE product_id=?"); $s->execute([$id]); foreach($s->fetchAll(PDO::FETCH_COLUMN) as $f) foto_sil($f);
    $db->prepare("DELETE FROM product_images WHERE product_id=?")->execute([$id]);
    $db->prepare("UPDATE reviews SET product_id=NULL WHERE product_id=?")->execute([$id]); return;
  }
  if($a==='fgadd'){
    $s=$db->prepare("SELECT COUNT(*) FROM products WHERE id=?"); $s->execute([$id]); if(!$s->fetchColumn()) back('Ürün bulunamadı.');
    $n=0; $hata=0; foreach(coklu_dosya('fotolar') as $f){ $i=saveImg($f); if(!$i){ $hata++; continue; } $db->prepare("INSERT INTO product_images(product_id,file,sort) VALUES(?,?,100)")->execute([$id,$i]); $n++; }
    back($n.' fotoğraf eklendi.'.($hata?' '.$hata.' dosya alınamadı; JPG, PNG ya da WEBP olmalı.':''));
  }
  if($a==='fgdel'||$a==='fgana'){
    $s=$db->prepare("SELECT * FROM product_images WHERE id=?"); $s->execute([$id]); $r=$s->fetch(); if(!$r||$r['file']==='') back('Fotoğraf bulunamadı.');
    if($a==='fgdel'){
      foto_sil($r['file']);
      if((string)$r['src']!=='') $db->prepare("UPDATE product_images SET file='' WHERE id=?")->execute([$id]); else $db->prepare("DELETE FROM product_images WHERE id=?")->execute([$id]);
      back('Fotoğraf silindi.');
    }
    $s=$db->prepare("SELECT image FROM products WHERE id=?"); $s->execute([$r['product_id']]); $ana=(string)$s->fetchColumn();
    $db->prepare("UPDATE products SET image=? WHERE id=?")->execute([$r['file'],$r['product_id']]);
    // Eski ana fotoğraf galeriye geçer; yeni ana fotoğrafın Shopier kaydı gösterilmeyen kayıt olarak kalır.
    if((string)$r['src']!=='') $db->prepare("UPDATE product_images SET file='' WHERE id=?")->execute([$id]); else $db->prepare("DELETE FROM product_images WHERE id=?")->execute([$id]);
    if($ana!=='') $db->prepare("INSERT INTO product_images(product_id,file,sort) VALUES(?,?,0)")->execute([$r['product_id'],$ana]);
    back('Ana fotoğraf değişti.');
  }
  if(!in_array($a,['myadd','myedit','mytog','mydel','myup','mydown'],true)) return;
  if($a==='mytog'){ $db->prepare("UPDATE reviews SET active=1-active WHERE id=?")->execute([$id]); back('Yorumun durumu değişti.'); }
  if($a==='mydel'){ $s=$db->prepare("SELECT image FROM reviews WHERE id=?"); $s->execute([$id]); foto_sil($s->fetchColumn()); $db->prepare("DELETE FROM reviews WHERE id=?")->execute([$id]); back('Yorum silindi.'); }
  if($a==='myup'||$a==='mydown'){
    $ids=array_map('intval',$db->query("SELECT id FROM reviews ORDER BY sort, id")->fetchAll(PDO::FETCH_COLUMN)); $i=array_search($id,$ids,true); $j=$a==='myup'?$i-1:$i+1;
    if($i!==false && isset($ids[$j])) [$ids[$i],$ids[$j]]=[$ids[$j],$ids[$i]];
    $u=$db->prepare("UPDATE reviews SET sort=? WHERE id=?"); foreach($ids as $n=>$x) $u->execute([($n+1)*10,$x]); back();
  }
  // myadd / myedit
  $v=[(int)$P('product_id')?:null, in_array($P('source'),YORUM_KAYNAK,true)?$P('source'):'Dolap', mb_substr($P('author'),0,60), mb_substr($P('body'),0,1000)];
  $img=[]; $hata=0; foreach(coklu_dosya('ekran') as $f){ $x=saveImg($f,1600); if($x) $img[]=$x; else $hata++; }
  $not=$hata?' '.$hata.' dosya alınamadı; JPG, PNG ya da WEBP olmalı.':'';
  if($a==='myedit'){
    if($img){ $s=$db->prepare("SELECT image FROM reviews WHERE id=?"); $s->execute([$id]); foto_sil($s->fetchColumn()); $db->prepare("UPDATE reviews SET image=? WHERE id=?")->execute([$img[0],$id]); }
    $db->prepare("UPDATE reviews SET product_id=?,source=?,author=?,body=? WHERE id=?")->execute([...$v,$id]); back('Yorum kaydedildi.'.$not);
  }
  if(!$img && $v[3]==='') back('Bir ekran görüntüsü seçin ya da yorumu yazın.'.$not);
  $max=(int)$db->query("SELECT COALESCE(MAX(sort),0) FROM reviews")->fetchColumn(); $st=$db->prepare("INSERT INTO reviews(product_id,source,author,body,image,sort) VALUES(?,?,?,?,?,?)");
  // Birden çok görüntü seçildiyse her biri ayrı yorum olur; yazı ve ad tek bir yoruma ait olduğundan boş bırakılır.
  if(count($img)>1){ $v[2]=''; $v[3]=''; }
  foreach($img?:[''] as $i=>$x) $st->execute([...$v,$x,$max+($i+1)*10]);
  back((count($img)>1?count($img).' yorum eklendi.':'Yorum eklendi.').$not);
}

/* ---------- Yorumlar sekmesi ---------- */
function yorum_form($C,$urunler,$y){
  $o='<form method="post" enctype="multipart/form-data" class="row">'.$C.($y?'<input type="hidden" name="id" value="'.(int)$y['id'].'">':'')
    .'<label class="lbl full">'.($y?'Yeni ekran görüntüsü (değiştirmek isterseniz)':'Ekran görüntüleri (birden çok seçebilirsiniz)').'<input type="file" name="ekran[]"'.($y?'':' multiple').' accept="image/jpeg,image/png,image/webp"></label>'
    .'<label class="lbl">Nereden<select name="source">'; foreach(YORUM_KAYNAK as $k) $o.='<option'.(($y['source']??'Dolap')===$k?' selected':'').'>'.$k.'</option>';
  $o.='</select></label><label class="lbl">Hangi ürün (isteğe bağlı)<select name="product_id"><option value="0">Seçilmedi</option>';
  foreach($urunler as $k=>$n) $o.='<option value="'.(int)$k.'"'.((int)($y['product_id']??0)===(int)$k?' selected':'').'>'.h($n).'</option>';
  return $o.'</select></label><label class="lbl">Müşteri (isteğe bağlı)<input name="author" maxlength="60" value="'.h($y['author']??'').'" placeholder="örn. E. K."></label>'
    .'<label class="lbl full">Yorumun yazısı (isteğe bağlı)<textarea name="body" rows="3" maxlength="1000" placeholder="Görüntüyü göremeyenlere ve Google\'a okunur">'.h($y['body']??'').'</textarea></label>'
    .'<button name="a" value="'.($y?'myedit':'myadd').'">'.($y?'Kaydet':'Yorumu ekle').'</button></form>';
}
function yorum_page($db,$C){
  $ys=$db->query("SELECT r.*, p.name urun FROM reviews r LEFT JOIN products p ON p.id=r.product_id ORDER BY r.sort, r.id")->fetchAll(); $n=count($ys);
  $urunler=$db->query("SELECT id,name FROM products ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR); ?>
<p class="hint">Yorumlar ana sayfada, ürün seçtiyseniz o ürünün sayfasında da görünür. Hiç yorum yoksa bölüm sitede çıkmaz. Müşterinin adı, kullanıcı adı ya da profil fotoğrafı görünüyorsa yüklemeden önce ekran görüntüsünden kırpın.</p>
<details class="add"<?=$ys?'':' open'?>><summary>+ Yorum ekle</summary><?=yorum_form($C,$urunler,null)?></details>
<div class="x"><table data-m="1" data-v="2"><tr><th>Sıra</th><th>Yorum</th><th>Durum</th><th></th></tr>
<?php foreach($ys as $i=>$y): ?><tr>
<td class="nowrap"><form method="post" class="inl"><?=$C?><input type="hidden" name="id" value="<?=(int)$y['id']?>"><button class="alt" name="a" value="myup"<?=$i?'':' disabled'?> aria-label="Yukarı taşı">↑</button><button class="alt" name="a" value="mydown"<?=$i<$n-1?'':' disabled'?> aria-label="Aşağı taşı">↓</button></form></td>
<td><?php if($y['image']!==''): ?><a href="uploads/<?=h($y['image'])?>" target="_blank" rel="noopener"><img class="yo-g" src="uploads/<?=h($y['image'])?>" alt="Ekran görüntüsü" loading="lazy"></a> <?php endif; ?><b><?=h($y['source'])?></b><?=$y['author']!==''?' · '.h($y['author']):''?><?=$y['urun']?' · <small>'.h($y['urun']).'</small>':''?><?=$y['body']!==''?'<br>'.h($y['body']):''?></td>
<td><?=$y['active']?'Görünüyor':'Gizli'?></td>
<td class="act"><details class="ed"><summary>Düzenle</summary><?=yorum_form($C,$urunler,$y)?></details>
<form method="post"><?=$C?><input type="hidden" name="id" value="<?=(int)$y['id']?>"><button class="alt" name="a" value="mytog"><?=$y['active']?'Gizle':'Göster'?></button>
<button class="del" name="a" value="mydel" onclick="return confirm('Bu yorum silinsin mi?')">Sil</button></form></td></tr>
<?php endforeach; if(!$ys): ?><tr><td colspan="4" class="empty">Henüz yorum yok. Yukarıdan ekleyin.</td></tr><?php endif; ?></table></div>
<?php }
