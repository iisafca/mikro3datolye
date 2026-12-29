<?php
/* Atölye paneli: Shopier ürün eşitleme.
   Shopier mağazasının herkese açık sayfası okunur (anahtar ya da şifre gerekmez):
   - Shopier'de yeni bir ürün varsa sitede GİZLİ olarak oluşturulur; panelde onay bildirimi çıkar.
   - Shopier'de adı, fiyatı, açıklaması ya da ilk fotoğrafı değişen ürün sitede de güncellenir.
   - Shopier'den kaldırılan ürün sitede gizlenir (silinmez) ve bildirilir.
   admin.php tarafından yüklenir; tek başına bir sayfa değildir. admin.php'deki h, back, num, urlGet, urlImg, shopierRead işlevlerini kullanır. */
if(!function_exists('h')){ http_response_code(404); exit; }

const SHP_STORE='mikro3datolye';   // shopier.com/mikro3datolye
const SHP_EVERY=3*3600;            // panel açıkken en fazla 3 saatte bir kendiliğinden eşitler
const SHP_MAX=40;                  // bir eşitlemede en fazla bu kadar ürün sayfası okunur

/* products tablosuna Shopier sütunlarını ekler (bir kez çalışır).
   shopier_id: Shopier ürün numarası · shp_state: new (onay bekliyor), ignored (siteye alınmadı), gone (Shopier'den kalktı, bildirim bekliyor), off (kalktı, görüldü)
   shp_data: son eşitlemede Shopier'de görülen değerler (yalnız Shopier'de değişen alanlar siteye yazılsın diye) */
function shp_migrate($db,$S){
  if(($S['shp_v']??'')==='1') return;
  $cols=$db->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN);
  foreach(['shopier_id'=>'VARCHAR(20) NULL','shp_state'=>'VARCHAR(10) NULL','shp_data'=>'TEXT NULL'] as $c=>$def)
    if(!in_array($c,$cols,true)) $db->exec("ALTER TABLE products ADD COLUMN $c $def");
  shp_link_ids($db);
  $db->exec("REPLACE INTO settings(k,v) VALUES('shp_v','1')");
}

/* Shopier linki girilmiş ama numarası kaydedilmemiş ürünlere numarayı yazar. */
function shp_link_ids($db){
  $u=$db->prepare("UPDATE products SET shopier_id=? WHERE id=?");
  foreach($db->query("SELECT id,shopier_url FROM products WHERE shopier_id IS NULL AND shopier_url IS NOT NULL AND shopier_url<>''") as $p)
    if(preg_match('#shopier\.com/(?:[A-Za-z0-9_.-]+/)?([0-9]{4,})#',$p['shopier_url'],$m)) $u->execute([$m[1],$p['id']]);
}

function shp_set($db,$k,$v){ $db->prepare("REPLACE INTO settings(k,v) VALUES(?,?)")->execute([$k,mb_substr((string)$v,0,250)]); }

/* Eşitlemeyi çalıştırır. Sonuç özetini döndürür; mağaza okunamazsa hiçbir ürüne dokunmaz. */
function shp_sync($db){
  // Aynı anda tek eşitleme: panel açılışındaki otomatik eşitleme ile "Şimdi eşitle" çakışırsa fotoğraflar iki kez eklenirdi.
  $kilit=@fopen(sys_get_temp_dir().'/m3d_shp_'.md5(__DIR__).'.lock','c');
  if($kilit && !flock($kilit,LOCK_EX|LOCK_NB)) return 'Eşitleme zaten sürüyor. Bir dakika sonra sayfayı yenileyin.';
  @set_time_limit(120);
  shp_set($db,'shp_last',date('Y-m-d H:i:s'));
  $html=urlGet('https://www.shopier.com/'.SHP_STORE,3145728);
  if($html===null){ shp_set($db,'shp_err','Shopier mağaza sayfası açılamadı.'); return 'Shopier mağaza sayfası açılamadı; ürünlere dokunulmadı.'; }
  preg_match_all('#shopier\.com/'.preg_quote(SHP_STORE,'#').'/([0-9]{4,})#',$html,$m);
  $ids=array_values(array_unique($m[1]));
  if(!$ids){ shp_set($db,'shp_err','Shopier mağaza sayfasında ürün bulunamadı (sayfa yapısı değişmiş olabilir).'); return 'Shopier mağazasında ürün bulunamadı; ürünlere dokunulmadı.'; }
  shp_link_ids($db);
  $known=[]; foreach($db->query("SELECT * FROM products WHERE shopier_id IS NOT NULL") as $p) $known[$p['shopier_id']]=$p;
  $new=0; $upd=[]; $gone=0; $fail=0; $foto=0; $kalan=0; $bitis=time()+60;   // fotoğraf indirmeye en fazla 1 dakika ayrılır; kalanlar sonraki eşitlemede alınır

  foreach(array_slice($ids,0,SHP_MAX) as $sid){
    $r=shopierRead('https://www.shopier.com/'.SHP_STORE.'/'.$sid);
    if(is_string($r)){ $fail++; continue; }
    $img=$r['images'][0]??'';
    $cur=['n'=>$r['name'],'p'=>(string)$r['price'],'d'=>md5($r['description']),'i'=>$img];
    $p=$known[$sid]??null;
    if(!$p){   // yeni ürün: gizli olarak eklenir, onay bekler
      $file=$img!==''?urlImg($img):null;
      $db->prepare("INSERT INTO products(name,category,price,description,image,shopier_url,active,shopier_id,shp_state,shp_data,name_preview) VALUES(?,?,?,?,?,?,0,?,'new',?,?)")
         ->execute([$r['name'],kategoriTahmin($r['name']),num($r['price']),$r['description'],$file,$r['url'],$sid,json_encode($cur,JSON_UNESCAPED_UNICODE),mb_stripos(str_replace(['İ','I'],'i',$r['name']),'isimlik')!==false?1:0]);
      [$fe,$fk]=galeri_esitle($db,(int)$db->lastInsertId(),$r['images'],$bitis); $foto+=$fe; $kalan+=$fk;
      $new++; continue;
    }
    $old=json_decode((string)$p['shp_data'],true);
    $set=[]; $val=[];
    if(is_array($old)){   // yalnız Shopier'de değişen alanlar siteye yazılır; sitedeki elle düzenlemeler korunur
      if(($old['n']??'')!==$cur['n']){ $set[]='name=?'; $val[]=$cur['n']; }
      if(($old['p']??'')!==$cur['p'] && $cur['p']!==''){ $set[]='price=?'; $val[]=num($cur['p']); }
      if(($old['d']??'')!==$cur['d'] && $r['description']!==''){ $set[]='description=?'; $val[]=$r['description']; }
      if(($old['i']??'')!==$cur['i'] && $img!==''){ $file=urlImg($img); if($file){ if($p['image']) @unlink(__DIR__.'/uploads/'.basename($p['image'])); $set[]='image=?'; $val[]=$file; } else $cur['i']=$old['i']??''; }
    }
    if(in_array($p['shp_state'],['gone','off'],true)){ $set[]="shp_state='new'"; }   // Shopier'e geri döndü: yeniden onay ister
    $set[]='shp_data=?'; $val[]=json_encode($cur,JSON_UNESCAPED_UNICODE); $val[]=$p['id'];
    $db->prepare("UPDATE products SET ".implode(',',$set)." WHERE id=?")->execute($val);
    if(count($set)>1 && is_array($old)) $upd[]=$cur['n'];
    if($p['shp_state']!=='ignored'){ [$fe,$fk]=galeri_esitle($db,(int)$p['id'],$r['images'],$bitis); $foto+=$fe; $kalan+=$fk; }
  }

  // Mağaza listesinde görünmeyen ürünler: önce ürün sayfası ayrıca denenir; gerçekten kalkmışsa sitede gizlenir.
  foreach($known as $sid=>$p){
    if(in_array((string)$sid,$ids,true) || in_array($p['shp_state'],['gone','off','ignored'],true)) continue;
    if(!is_string(shopierRead('https://www.shopier.com/'.SHP_STORE.'/'.$sid))) continue;   // ürün sayfası hâlâ açılıyor: kalkmamış
    $code=(int)($GLOBALS['urlget_code']??0); if($code===0||$code>=500||$code===429) continue;   // geçici hata: bir dahaki eşitlemede tekrar bakılır
    $db->prepare("UPDATE products SET active=0, shp_state='gone' WHERE id=?")->execute([$p['id']]); $gone++;
  }

  if($upd){ $prev=trim($db->query("SELECT v FROM settings WHERE k='shp_upd'")->fetchColumn()?:''); shp_set($db,'shp_upd',implode(', ',array_unique(array_merge($prev!==''?explode(', ',$prev):[],$upd)))); }
  shp_set($db,'shp_err',$fail?$fail.' Shopier ürünü okunamadı; bir sonraki eşitlemede tekrar denenecek.':'');
  $o=[]; if($foto) $o[]=$foto.' fotoğraf eklendi'; if($kalan) $o[]=$kalan.' fotoğraf alınamadı, "Şimdi eşitle"ye yeniden basın'; if($new) $o[]=$new.' yeni ürün onayınızı bekliyor'; if($upd) $o[]=count($upd).' ürün güncellendi'; if($gone) $o[]=$gone.' ürün Shopier\'den kalktığı için gizlendi';
  return $o ? 'Shopier eşitlendi: '.implode(', ',$o).'.' : 'Shopier eşitlendi; değişiklik yok.';
}

/* Panel üstündeki bildirim kutusu. $full: eşitleme satırı da gösterilsin (Özet ve Site ürünleri sekmeleri). */
function shp_notice($db,$C,$S,$full){
  $rows=$db->query("SELECT id,name,price,image,shopier_url,shp_state FROM products WHERE shp_state IN('new','gone') ORDER BY id")->fetchAll();
  $last=$S['shp_last']??''; $stale=$last===''||time()-strtotime($last)>SHP_EVERY;
  $upd=$S['shp_upd']??''; $err=$S['shp_err']??'';
  if(!$rows && $upd==='' && $err==='' && !$full) return '<div id="shpbox" data-stale="'.($stale?1:0).'" hidden></div>';
  $o='<div class="shpbox" id="shpbox" data-stale="'.($stale?1:0).'">';
  foreach($rows as $p){
    $f='<form method="post" class="inl">'.$C.'<input type="hidden" name="id" value="'.(int)$p['id'].'">';
    if($p['shp_state']==='new'){
      $o.='<div class="shpn"><span class="shpi">'.($p['image']?'<img src="uploads/'.h($p['image']).'" alt="">':'').'</span><span class="shpt"><b>Shopier\'de yeni ürün:</b> '.h($p['name']).' · '.tl($p['price'])
        .'<small>Sitede gizli duruyor. Yayınlamadan önce <a href="?t=p#pr'.(int)$p['id'].'">adını, kategorisini ya da açıklamasını düzenleyebilirsiniz</a>.</small></span>'
        .$f.'<button name="a" value="shpok">Yayınla</button><button class="alt" name="a" value="shpno" onclick="return confirm(\'Bu ürün sitede yayınlanmasın mı? Shopier\\\'de durmaya devam eder.\')">Siteye ekleme</button></form></div>';
    } else {
      $o.='<div class="shpn"><span class="shpi">'.($p['image']?'<img src="uploads/'.h($p['image']).'" alt="">':'').'</span><span class="shpt"><b>Shopier\'den kaldırıldı:</b> '.h($p['name']).'<small>Sitede gizlendi, silinmedi. Tekrar göstermek isterseniz Site ürünleri sekmesinden yayınlayabilirsiniz.</small></span>'
        .$f.'<button class="alt" name="a" value="shpoff">Tamam</button></form></div>';
    }
  }
  if($upd!=='') $o.='<div class="shpn"><span class="shpt"><b>Shopier\'den güncellendi:</b> '.h($upd).'<small>Shopier\'de değişen ad, fiyat, açıklama ya da fotoğraf sitede de değişti.</small></span><form method="post" class="inl">'.$C.'<button class="alt" name="a" value="shpupd">Tamam</button></form></div>';
  if($err!=='') $o.='<p class="shpe">'.h($err).'</p>';
  if($full) $o.='<form method="post" class="shpf">'.$C.'<span>Shopier eşitleme · son: '.($last!==''?date('d.m.Y H:i',strtotime($last)):'henüz yapılmadı').'</span><button class="alt" name="a" value="shpsync">Şimdi eşitle</button></form>';
  return $o.'</div>';
}

function shp_post($db,$a,$id,$P){
  if(!in_array($a,['shpok','shpno','shpoff','shpupd','shpsync'],true)) return;
  if($a==='shpok'){ $db->prepare("UPDATE products SET active=1, shp_state=NULL WHERE id=?")->execute([$id]); back('Ürün sitede yayınlandı.'); }
  if($a==='shpno'){ $db->prepare("UPDATE products SET active=0, shp_state='ignored' WHERE id=?")->execute([$id]); back('Ürün siteye eklenmedi. İsterseniz Site ürünleri sekmesinden sonradan yayınlayabilirsiniz.'); }
  if($a==='shpoff'){ $db->prepare("UPDATE products SET shp_state='off' WHERE id=? AND shp_state='gone'")->execute([$id]); back(); }
  if($a==='shpupd'){ shp_set($db,'shp_upd',''); back(); }
  back(shp_sync($db));
}
