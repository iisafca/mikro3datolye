<?php require 'config.php'; require 'sohbet-ortak.php';
/* Sohbet (/sohbet): sitenin işiyle ilgisi olmayan, ayrı kullanılan özel sohbet. Panelden ayrıdır: kendi oturumu (m3d_c çerezi) ve kendi hesapları vardır; hesapları panel açar.
   Mesajlar birkaç saniyede bir yenilenir (sunucuda sürekli açık bağlantı gerektirmez). */
date_default_timezone_set('Europe/Istanbul');
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
so_tablolar($db); so_temizle($db);
session_name('m3d_c');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']),'httponly'=>true,'samesite'=>'Lax']);
ini_set('session.use_strict_mode','1'); session_start();
if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(16));
const SO_KEEP=30;   // "bu cihazda açık kalsın" gün sayısı

function so_anahtar($db){
  $k=$db->query("SELECT v FROM settings WHERE k='sohbet_key'")->fetchColumn();
  if(!$k){ $k=bin2hex(random_bytes(32)); $db->prepare("REPLACE INTO settings(k,v) VALUES('sohbet_key',?)")->execute([$k]); }
  return $k;
}
function so_pv($u){ return substr(hash('sha256',$u['pass']),0,20); }   // şifre değişince eski oturumlar düşer
function so_tok($db,$u,$exp){ return $u['id'].'.'.$exp.'.'.hash_hmac('sha256',$u['id'].'|'.$exp.'|'.$u['pass'],so_anahtar($db)); }
function so_cerez($v,$exp){ setcookie('m3d_ck',$v,['expires'=>$exp,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']),'httponly'=>true,'samesite'=>'Lax']); }
function so_kul($db,$id){ $q=$db->prepare("SELECT * FROM chat_users WHERE id=? AND active=1"); $q->execute([(int)$id]); return $q->fetch()?:null; }
function so_giris_yap($db,$u){
  session_regenerate_id(true); $_SESSION['uid']=(int)$u['id']; $_SESSION['pv']=so_pv($u);
  // ilk girişte eski Genel mesajları okunmamış sayılmasın
  $m=(int)$db->query("SELECT COALESCE(MAX(id),0) FROM chat_msgs WHERE kanal='g'")->fetchColumn();
  $q=$db->prepare("SELECT COUNT(*) FROM chat_read WHERE user_id=? AND kanal='g'"); $q->execute([$u['id']]);
  if(!$q->fetchColumn()) $db->prepare("INSERT INTO chat_read(user_id,kanal,son_id) VALUES(?,?,?)")->execute([$u['id'],'g',$m]);
}
function so_ben($db){
  static $b=false; if($b!==false) return $b;
  if(!empty($_SESSION['uid'])){
    $u=so_kul($db,$_SESSION['uid']);
    if($u && hash_equals((string)($_SESSION['pv']??''),so_pv($u))) return $b=$u;
    unset($_SESSION['uid'],$_SESSION['pv']);
  }
  if(!empty($_COOKIE['m3d_ck'])){
    $p=explode('.',(string)$_COOKIE['m3d_ck']);
    if(count($p)===3 && (int)$p[1]>time() && ($u=so_kul($db,$p[0])) && hash_equals(so_tok($db,$u,(int)$p[1]),(string)$_COOKIE['m3d_ck'])){ so_giris_yap($db,$u); return $b=$u; }
    so_cerez('',1);
  }
  return $b=null;
}
function so_ip(){ return substr((string)($_SERVER['REMOTE_ADDR']??'?'),0,45); }
function so_engelli($db){ $db->prepare("DELETE FROM chat_fails WHERE at<?")->execute([time()-900]);
  $q=$db->prepare("SELECT COUNT(*) FROM chat_fails WHERE ip=?"); $q->execute([so_ip()]); return (int)$q->fetchColumn()>=5; }
function so_kanal_ok($k,$me){
  if($k==='g') return true;
  if(!preg_match('/^d:(\d+)-(\d+)$/',$k,$m) || (int)$m[1]>=(int)$m[2]) return false;
  return (int)$m[1]===$me || (int)$m[2]===$me;
}
function so_json($a){ header('Content-Type: application/json; charset=utf-8'); echo json_encode($a,JSON_UNESCAPED_UNICODE); exit; }
// Kişinin okunmamış mesajları, konuşma başına: ['g'=>['n'=>3,'mx'=>son mesaj id], 'd:2-5'=>...]
function so_okunmamis($db,$me){
  $q=$db->prepare("SELECT m.kanal, COUNT(*) n, MAX(m.id) mx FROM chat_msgs m LEFT JOIN chat_read r ON r.user_id=? AND r.kanal=m.kanal
    WHERE (m.kanal='g' OR m.kanal LIKE ? OR m.kanal LIKE ?) AND m.user_id<>? AND m.sil=0 AND m.id>COALESCE(r.son_id,0) GROUP BY m.kanal");
  $q->execute([$me,"d:$me-%","d:%-$me",$me]); $ok=[];
  foreach($q->fetchAll() as $x) if(so_kanal_ok($x['kanal'],$me)) $ok[$x['kanal']]=['n'=>(int)$x['n'],'mx'=>(int)$x['mx']];
  return $ok;
}

// @Ad ya da @herkes geçen, okunmamış Genel mesajları: [sayı, en son bahseden kişinin id'si]
function so_bahs_var($b,$ad){ return mb_stripos($b,'@'.$ad)!==false || mb_stripos($b,'@herkes')!==false; }
function so_bahs_say($db,$me,$ad){
  $q=$db->prepare("SELECT m.body,m.user_id FROM chat_msgs m LEFT JOIN chat_read r ON r.user_id=? AND r.kanal='g'
    WHERE m.kanal='g' AND m.user_id<>? AND m.sil=0 AND m.id>COALESCE(r.son_id,0) AND m.body LIKE '%@%' ORDER BY m.id");
  $q->execute([$me,$me]); $n=0; $kim=0;
  foreach($q->fetchAll() as $r) if(so_bahs_var($r['body'],$ad)){ $n++; $kim=(int)$r['user_id']; }
  return [$n,$kim];
}

/* ---------- Giriş / çıkış ---------- */
$msg='';
if(isset($_POST['giris'])){
  if(!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))) $msg='Sayfa yenilendi, tekrar deneyin.';
  elseif(so_engelli($db)) $msg='Çok fazla hatalı deneme yapıldı. 15 dakika sonra tekrar deneyin.';
  else{
    $q=$db->prepare("SELECT * FROM chat_users WHERE username=?"); $q->execute([mb_strtolower(trim((string)($_POST['u']??'')))]); $u=$q->fetch();
    if($u && $u['active'] && password_verify((string)($_POST['p']??''),$u['pass'])){
      $db->prepare("DELETE FROM chat_fails WHERE ip=?")->execute([so_ip()]);
      so_giris_yap($db,$u);
      if(!empty($_POST['keep'])){ $exp=time()+SO_KEEP*86400; so_cerez(so_tok($db,$u,$exp),$exp); }
      header('Location: sohbet'); exit;
    }
    $db->prepare("INSERT INTO chat_fails(ip,at) VALUES(?,?)")->execute([so_ip(),time()]); usleep(600000);
    $msg=($u && !$u['active'])?'Bu hesap kapatılmış.':'Kullanıcı adı ya da şifre hatalı.';
  }
}
if(isset($_POST['cik']) && hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))){
  so_cerez('',1); $_SESSION=[]; session_regenerate_id(true); header('Location: sohbet'); exit;
}
$ben=so_ben($db);
// Sürüm damgası: dosyalar yenilenince (deploy) değişir; açık uygulama "Yeni sürüm" düğmesini gösterir.
$SV=substr(md5(@filemtime(__FILE__).'|'.@filemtime(__DIR__.'/sohbet-ortak.php').'|'.@filemtime(__DIR__.'/sohbet-sw.js')),0,8);

/* ---------- API ---------- */
if(isset($_GET['api'])){
  if(!$ben) so_json(['cikis'=>1]);
  $me=(int)$ben['id']; $now=time(); $api=$_GET['api'];
  if($api!=='bildirim' && $ben['seen']<$now-20) $db->prepare("UPDATE chat_users SET seen=? WHERE id=?")->execute([$now,$me]);
  $ad=fn()=>$db->query("SELECT id,name FROM chat_users")->fetchAll(PDO::FETCH_KEY_PAIR);
  // Mesajların emoji tepkileri: [id=>[['e'=>'👍','n'=>2,'ben'=>true,'kim'=>['Ayşe','Onur']],...]]
  $tepkiler=function($ids) use($db,$me,$ad){
    $ids=array_values(array_filter(array_map('intval',$ids))); if(!$ids) return []; $A=$ad(); $T=[];
    foreach($db->query("SELECT msg_id,user_id,e FROM chat_tepki WHERE msg_id IN(".implode(',',$ids).") ORDER BY z, user_id")->fetchAll() as $x){
      $g=&$T[(int)$x['msg_id']][$x['e']]; $g=$g??['e'=>$x['e'],'n'=>0,'ben'=>false,'kim'=>[]];
      $g['n']++; $g['kim'][]=$A[$x['user_id']]??'Silinmiş kullanıcı'; if((int)$x['user_id']===$me) $g['ben']=true; unset($g); }
    foreach($T as &$l){ $l=array_values($l); usort($l,fn($a,$b)=>$b['n']<=>$a['n']); } unset($l);
    return $T;
  };
  $bicim=function($rows) use($db,$ad,$tepkiler){ $A=$ad(); $T=$tepkiler(array_column($rows,'id'));
    // yanıtlanan mesajların kısa hali
    $yi=array_values(array_unique(array_filter(array_map('intval',array_column($rows,'yanit'))))); $Y=[];
    if($yi) foreach($db->query("SELECT id,user_id,body,ek,sil FROM chat_msgs WHERE id IN(".implode(',',$yi).")")->fetchAll() as $y){
      $t=$y['sil']?'Bu mesaj silindi':preg_replace('/\s+/u',' ',$y['body']); if($t==='' && $y['ek']!=='') $t=substr(explode('|',$y['ek'])[0],-4)==='.gif'?'GIF':'📷 Fotoğraf';
      $Y[(int)$y['id']]=['sil'=>(int)$y['sil'],'id'=>(int)$y['id'],'ad'=>$A[$y['user_id']]??'Silinmiş kullanıcı','t'=>mb_strlen($t)>120?mb_substr($t,0,117).'…':$t]; }
    return array_map(function($r) use($A,$T,$Y){
    $m=['id'=>(int)$r['id'],'u'=>(int)$r['user_id'],'ad'=>$A[$r['user_id']]??'Silinmiş kullanıcı','t'=>$r['body'],'z'=>(int)$r['created']];
    if(!empty($r['sil'])){ $m['t']=''; $m['sil']=1; return $m; }
    if(!empty($r['duz'])) $m['duz']=1;
    if(!empty($r['yanit'])){ $m['y']=$Y[(int)$r['yanit']]??['id'=>0,'ad'=>'','t'=>'Bu mesaj artık yok'];
      if(($r['alinti']??'')!=='' && empty($Y[(int)$r['yanit']]['sil'])){ $m['y']['t']=$r['alinti']; $m['y']['parca']=1; } }
    if(!empty($T[(int)$r['id']])) $m['tp']=$T[(int)$r['id']];
    if(!empty($r['ek'])){ $e=explode('|',$r['ek']); $m['r']=['w'=>(int)($e[1]??0),'h'=>(int)($e[2]??0),'gif'=>substr($e[0],-4)==='.gif']; }
    return $m; },$rows); };
  // Kendi mesajını düzenleme / silme
  if($api==='duzenle' || $api==='sil'){
    $in=json_decode((string)file_get_contents('php://input'),true)?:[];
    if(!hash_equals($_SESSION['csrf'],(string)($in['csrf']??''))) so_json(['err'=>'Oturum yenilendi, sayfayı yenileyin.']);
    $id=(int)($in['id']??0); $q=$db->prepare("SELECT * FROM chat_msgs WHERE id=? AND user_id=? AND sil=0"); $q->execute([$id,$me]); $r=$q->fetch();
    if(!$r) so_json(['err'=>'Bu mesaj değiştirilemez.']);
    $tv=(int)(microtime(true)*1000);
    if($api==='sil'){
      if($r['ek']!=='') @unlink(so_dizin().'/'.basename(explode('|',$r['ek'])[0]));
      $db->prepare("UPDATE chat_msgs SET sil=1, body='', ek='', tv=? WHERE id=?")->execute([$tv,$id]);
      $db->prepare("DELETE FROM chat_tepki WHERE msg_id=?")->execute([$id]);
    } else {
      $t=trim(str_replace("\r",'',(string)($in['t']??'')));
      if($t==='' && $r['ek']==='') so_json(['err'=>'Mesaj boş olamaz. Silmek için Sil\'i kullanın.']);
      if(mb_strlen($t)>4000) so_json(['err'=>'Mesaj en fazla 4000 karakter olabilir.']);
      if($t!==$r['body']) $db->prepare("UPDATE chat_msgs SET body=?, duz=?, tv=? WHERE id=?")->execute([$t,$now,$tv,$id]);
    }
    $q=$db->prepare("SELECT * FROM chat_msgs WHERE id=?"); $q->execute([$id]); so_json(['ok'=>1,'m'=>$bicim($q->fetchAll())[0]]);
  }
  // "yazıyor…" bilgisi (birkaç saniye geçerli)
  if($api==='yaziyor'){
    $in=json_decode((string)file_get_contents('php://input'),true)?:[];
    if(!hash_equals($_SESSION['csrf'],(string)($in['csrf']??''))) so_json(['err'=>1]);
    $k=(string)($in['k']??''); if(!so_kanal_ok($k,$me)) so_json(['err'=>1]);
    $db->prepare("UPDATE chat_users SET yaz_k=?, yaz_at=? WHERE id=?")->execute([$k,empty($in['dur'])?$now:0,$me]); so_json(['ok'=>1]);
  }
  // Emoji tepkisi: aynı emoji tekrar seçilirse kalkar, başka emoji seçilirse değişir
  if($api==='tepki'){
    $in=json_decode((string)file_get_contents('php://input'),true)?:[];
    if(!hash_equals($_SESSION['csrf'],(string)($in['csrf']??''))) so_json(['err'=>'Oturum yenilendi, sayfayı yenileyin.']);
    $id=(int)($in['id']??0); $e=trim((string)($in['e']??''));
    if($e!=='' && (strlen($e)>32 || !preg_match('/^[^\p{L}\p{N}\s<>&"\'\x5c]{1,10}$/u',$e))) so_json(['err'=>'Geçersiz emoji.']);
    $q=$db->prepare("SELECT kanal FROM chat_msgs WHERE id=? AND sil=0"); $q->execute([$id]); $kn=$q->fetchColumn();
    if($kn===false || !so_kanal_ok($kn,$me)) so_json(['err'=>'Bu mesaj artık yok.']);
    $q=$db->prepare("SELECT e FROM chat_tepki WHERE msg_id=? AND user_id=?"); $q->execute([$id,$me]); $eski=$q->fetchColumn();
    $db->prepare("DELETE FROM chat_tepki WHERE msg_id=? AND user_id=?")->execute([$id,$me]);
    if($e!=='' && $e!==$eski) $db->prepare("INSERT INTO chat_tepki(msg_id,user_id,e,z) VALUES(?,?,?,?)")->execute([$id,$me,$e,$now]);
    $db->prepare("UPDATE chat_msgs SET tv=? WHERE id=?")->execute([(int)(microtime(true)*1000),$id]);
    so_json(['ok'=>1,'tp'=>$tepkiler([$id])[$id]??[]]);
  }
  // Resim / GIF: yalnız o konuşmayı görebilen kişiye verilir
  if($api==='dosya'){
    $q=$db->prepare("SELECT kanal,ek FROM chat_msgs WHERE id=?"); $q->execute([(int)($_GET['id']??0)]); $r=$q->fetch();
    $f=$r && $r['ek']!=='' && so_kanal_ok($r['kanal'],$me) ? so_dizin().'/'.basename(explode('|',$r['ek'])[0]) : '';
    if(!$f || !is_file($f)){ http_response_code(404); exit; }
    $T=['gif'=>'image/gif','jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    session_write_close();
    header('Content-Type: '.($T[pathinfo($f,PATHINFO_EXTENSION)]??'application/octet-stream')); header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=604800'); header('Content-Length: '.filesize($f)); readfile($f); exit;
  }
  // Deneme bildirimi: kişinin kendi cihazlarına, o an baksa bile gider (sunucu → bildirim servisi → telefon yolunu sınar)
  if($api==='dene'){
    $in=json_decode((string)file_get_contents('php://input'),true)?:[];
    if(!hash_equals($_SESSION['csrf'],(string)($in['csrf']??''))) so_json(['err'=>'Oturum yenilendi, sayfayı yenileyin.']);
    $q=$db->prepare("SELECT id,endpoint FROM chat_push WHERE user_id=?"); $q->execute([$me]); $L=$q->fetchAll();
    if(!$L) so_json(['err'=>'Bu hesap için kayıtlı bildirim aboneliği yok. "Bildirimleri aç" düğmesine dokunun.']);
    $db->prepare("REPLACE INTO settings(k,v) VALUES(?,?)")->execute(['sohbet_dene_'.$me,(string)$now]);
    session_write_close(); $s=so_push_gonder($db,$L);
    if(!$s['giden']) so_json(['err'=>'Bildirim servisi isteği kabul etmedi ('.implode(', ',$s['kod']).'). Bildirimleri kapatıp yeniden açmayı deneyin.']);
    so_json(['ok'=>1,'giden'=>$s['giden']]);
  }
  // Telefondaki bildirim görevlisi (sohbet-sw.js) bildirim gelince buradan okunmamışları alır. Çevrim içi sayılmaz.
  if($api==='bildirim'){
    $ok=so_okunmamis($db,$me); $L=[]; $top=0;
    if($ok){ $A=$ad(); $ids=implode(',',array_map(fn($x)=>(int)$x['mx'],$ok));
      $son=[]; foreach($db->query("SELECT id,user_id,body,created,ek FROM chat_msgs WHERE id IN($ids)")->fetchAll() as $r) $son[(int)$r['id']]=$r;
      foreach($ok as $k=>$x){ $r=$son[$x['mx']]??null; if(!$r) continue; $top+=$x['n'];
        $bk=''; if($k==='g'){ [$bn,$bkim]=so_bahs_say($db,$me,$ben['name']); if($bn) $bk=$A[$bkim]??'Biri'; }
        $t=preg_replace('/\s+/u',' ',$r['body']); if(mb_strlen($t)>160) $t=mb_substr($t,0,157).'…';
        if($r['ek']!=='') $t=(substr(explode('|',$r['ek'])[0],-4)==='.gif'?'GIF':'📷 Fotoğraf').($t!==''?' · '.$t:'');
        $L[]=['k'=>$k,'n'=>$x['n'],'id'=>$x['mx'],'kim'=>$A[$r['user_id']]??'Silinmiş kullanıcı','t'=>$t,'z'=>(int)$r['created'],'bahs'=>$bk]; }
      usort($L,fn($a,$b)=>$b['id']<=>$a['id']); }
    $dk='sohbet_dene_'.$me; $dene=(int)so_ayar($db,$dk)>$now-120; if($dene) $db->prepare("DELETE FROM settings WHERE k=?")->execute([$dk]);
    so_json(['toplam'=>$top,'k'=>$L,'dene'=>$dene]);
  }
  if($api==='abone' || $api==='abone_sil'){
    $in=json_decode((string)file_get_contents('php://input'),true)?:[];
    if(!hash_equals($_SESSION['csrf'],(string)($in['csrf']??''))) so_json(['err'=>'Oturum yenilendi, sayfayı yenileyin.']);
    $e=(string)($in['e']??''); if(strlen($e)>1000 || !so_push_adres_ok($e)) so_json(['err'=>'Bu tarayıcının bildirim servisi desteklenmiyor.']);
    $eh=hash('sha256',$e);
    if($api==='abone_sil'){ $db->prepare("DELETE FROM chat_push WHERE eh=? AND user_id=?")->execute([$eh,$me]); so_json(['ok'=>1]); }
    $db->prepare("DELETE FROM chat_push WHERE eh=?")->execute([$eh]);    // aynı cihaz başka hesapla girdiyse ona geçer
    $db->prepare("INSERT INTO chat_push(user_id,eh,endpoint,created) VALUES(?,?,?,?)")->execute([$me,$eh,$e,$now]);
    so_json(['ok'=>1]);
  }
  if($api==='gonder' || $api==='yukle'){
    $in=$api==='yukle' ? $_POST : (json_decode((string)file_get_contents('php://input'),true)?:[]);
    if(!hash_equals($_SESSION['csrf'],(string)($in['csrf']??''))) so_json(['err'=>'Oturum yenilendi, sayfayı yenileyin.']);
    $k=(string)($in['k']??''); $t=trim(str_replace("\r",'',(string)($in['t']??'')));
    if(!so_kanal_ok($k,$me)) so_json(['err'=>'Geçersiz konuşma.']);
    if($k!=='g'){ preg_match('/^d:(\d+)-(\d+)$/',$k,$m); $o=(int)$m[1]===$me?$m[2]:$m[1]; if(!so_kul($db,$o)) so_json(['err'=>'Bu kişinin hesabı kapalı.']); }
    if(mb_strlen($t)>4000) so_json(['err'=>'Mesaj en fazla 4000 karakter olabilir.']);
    $ek='';
    if($api==='yukle'){
      $F=$_FILES['f']??null;
      if(!$F || $F['error']===UPLOAD_ERR_INI_SIZE || $F['error']===UPLOAD_ERR_FORM_SIZE || ($F['error']===UPLOAD_ERR_OK && $F['size']>8*1048576)) so_json(['err'=>'Dosya çok büyük (en fazla 8 MB).']);
      if($F['error']!==UPLOAD_ERR_OK || !is_uploaded_file($F['tmp_name'])) so_json(['err'=>'Dosya yüklenemedi, tekrar deneyin.']);
      $i=@getimagesize($F['tmp_name']); $X=[IMAGETYPE_GIF=>'gif',IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
      if(!$i || !isset($X[$i[2]])) so_json(['err'=>'Yalnızca GIF, JPG, PNG ya da WEBP resim gönderilebilir.']);
      $n=bin2hex(random_bytes(12)).'.'.$X[$i[2]];
      if(!move_uploaded_file($F['tmp_name'],so_dizin().'/'.$n)) so_json(['err'=>'Dosya kaydedilemedi.']);
      $ek=$n.'|'.(int)$i[0].'|'.(int)$i[1];
    } elseif($t==='') so_json(['err'=>'Boş mesaj gönderilemez.']);
    $y=(int)($in['y']??0);
    if($y){ $q=$db->prepare("SELECT COUNT(*) FROM chat_msgs WHERE id=? AND kanal=?"); $q->execute([$y,$k]); if(!$q->fetchColumn()) $y=0; }
    $al=$y ? trim(preg_replace('/\s+/u',' ',(string)($in['a']??''))) : ''; if(mb_strlen($al)>500) $al=mb_substr($al,0,499).'…';
    $db->prepare("INSERT INTO chat_msgs(kanal,user_id,body,created,ek,yanit,alinti) VALUES(?,?,?,?,?,?,?)")->execute([$k,$me,$t,$now,$ek,$y,$al]);
    $db->prepare("UPDATE chat_users SET yaz_at=0 WHERE id=?")->execute([$me]);
    // Önce cevabı gönder, bildirimleri ardından yolla (yazan kişi beklemesin)
    $out=json_encode(['ok'=>1,'id'=>(int)$db->lastInsertId()]);
    session_write_close(); ignore_user_abort(true);
    header('Content-Type: application/json; charset=utf-8'); header('Content-Length: '.strlen($out)); header('Connection: close');
    echo $out;
    if(function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    elseif(function_exists('litespeed_finish_request')) litespeed_finish_request();
    else { while(ob_get_level()) ob_end_flush(); flush(); }
    try{ so_push($db,$k,$me); }catch(Throwable $e){}
    exit;
  }
  $k=(string)($_GET['k']??'g'); if(!so_kanal_ok($k,$me)) $k='g';
  if($api==='eski'){
    $q=$db->prepare("SELECT * FROM chat_msgs WHERE kanal=? AND id<? ORDER BY id DESC LIMIT 50"); $q->execute([$k,(int)($_GET['once']??0)]);
    $r=array_reverse($q->fetchAll()); so_json(['m'=>$bicim($r),'dahaVar'=>count($r)===50]);
  }
  // yenile: açık konuşmadaki yeni mesajlar, kişiler, okunmamış sayıları
  $son=(int)($_GET['son']??0); $dahaVar=false;
  if($son>0){ $q=$db->prepare("SELECT * FROM chat_msgs WHERE kanal=? AND id>? ORDER BY id LIMIT 300"); $q->execute([$k,$son]); $r=$q->fetchAll(); }
  else { $q=$db->prepare("SELECT * FROM chat_msgs WHERE kanal=? ORDER BY id DESC LIMIT 60"); $q->execute([$k]); $r=array_reverse($q->fetchAll()); $dahaVar=count($r)===60; }
  // oku=1: sayfa önünde ve kişi bakıyor. Yalnız o zaman açık konuşma okundu sayılır; arka plandayken gelenler okunmamış kalır.
  $oku=!empty($_GET['oku']);
  if($oku){
    if($ben['bakti']<$now-2) $db->prepare("UPDATE chat_users SET bakti=? WHERE id=?")->execute([$now,$me]);
    $mx=$r?(int)end($r)['id']:0;
    if(!$r && $son>0){ $q=$db->prepare("SELECT COALESCE(MAX(id),0) FROM chat_msgs WHERE kanal=? AND id<=?"); $q->execute([$k,$son]); $mx=(int)$q->fetchColumn(); }
    $q=$db->prepare("SELECT son_id FROM chat_read WHERE user_id=? AND kanal=?"); $q->execute([$me,$k]); $eski=$q->fetchColumn();
    if($mx>0 && ($eski===false || $mx>(int)$eski)){
      $db->prepare("DELETE FROM chat_read WHERE user_id=? AND kanal=?")->execute([$me,$k]);
      $db->prepare("INSERT INTO chat_read(user_id,kanal,son_id) VALUES(?,?,?)")->execute([$me,$k,$mx]); }
  }
  $ok=[]; $sonId=0; $sonKim=0;
  foreach(so_okunmamis($db,$me) as $kk=>$x){ if($oku && $kk===$k) continue; $ok[$kk]=$x['n']; if($x['mx']>$sonId) $sonId=$x['mx']; }
  if($sonId){ $q=$db->prepare("SELECT user_id FROM chat_msgs WHERE id=?"); $q->execute([$sonId]); $sonKim=(int)$q->fetchColumn(); }
  $kisi=[];
  foreach($db->query("SELECT id,name,seen FROM chat_users WHERE active=1 ORDER BY name")->fetchAll() as $u){ if((int)$u['id']===$me) continue;
    $kk=so_kanal_dm($me,$u['id']); $kisi[]=['k'=>$kk,'ad'=>$u['name'],'on'=>$u['seen']>$now-70,'n'=>$ok[$kk]??0]; }
  // Açık konuşmada tepkisi değişen, düzenlenen ya da silinen mesajlar (istemci en son gördüğü tv'yi gönderir; 3 sn pay bırakılır)
  $tvI=(int)($_GET['tv']??0); $deg=[];
  $q=$db->prepare("SELECT COALESCE(MAX(tv),0) FROM chat_msgs WHERE kanal=?"); $q->execute([$k]); $tvS=(int)$q->fetchColumn();
  if($tvI>0 && $tvS>$tvI-3000){
    $q=$db->prepare("SELECT * FROM chat_msgs WHERE kanal=? AND tv>?"); $q->execute([$k,$tvI-3000]); $deg=$bicim($q->fetchAll());
  }
  $q=$db->prepare("SELECT name FROM chat_users WHERE yaz_k=? AND yaz_at>? AND id<>? AND active=1"); $q->execute([$k,$now-6,$me]); $yaz=$q->fetchAll(PDO::FETCH_COLUMN);
  $gordu=0;   // özel konuşmada karşı tarafın en son okuduğu mesaj
  if($k!=='g'){ preg_match('/^d:(\d+)-(\d+)$/',$k,$mm); $o=(int)$mm[1]===$me?(int)$mm[2]:(int)$mm[1];
    $q=$db->prepare("SELECT son_id FROM chat_read WHERE user_id=? AND kanal=?"); $q->execute([$o,$k]); $gordu=(int)$q->fetchColumn(); }
  so_json(['k'=>$k,'m'=>$bicim($r),'deg'=>$deg,'yaz'=>$yaz,'gordu'=>$gordu,'tv'=>$tvS,'dahaVar'=>$dahaVar,'genel'=>$ok['g']??0,'genelBahs'=>isset($ok['g'])?so_bahs_say($db,$me,$ben['name'])[0]:0,'kisi'=>$kisi,'sonId'=>$sonId,'sonKim'=>$sonKim?($ad()[$sonKim]??''):'','v'=>$SV]);
}
$C=h($_SESSION['csrf']);
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex, nofollow">
<title>Sohbet</title><link rel="stylesheet" href="style.css?v=12"><meta name="theme-color" content="#1b1931">
<link rel="icon" id="fav" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%233b2f6b'/%3E%3Cpath d='M8 10h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-9l-5 4v-4H8a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2z' fill='%23ffc531'/%3E%3C/svg%3E">
<link rel="manifest" href="sohbet-manifest.json"><link rel="apple-touch-icon" href="sohbet-icon.php?s=180">
<style>
html,body{height:100%}
.so-giris{max-width:380px;margin:0 auto;padding:12vh 20px 40px}
.so-giris form{display:grid;gap:10px;background:var(--s);padding:18px;border:1px solid var(--line);border-radius:12px}
.so-giris .ck{display:flex;gap:8px;align-items:center;color:var(--mut);font-size:.9rem}
.so{display:grid;grid-template-columns:260px 1fr;grid-template-rows:auto 1fr;height:100vh;height:100dvh}
.so-ust{grid-column:1/-1;display:flex;align-items:center;gap:12px;padding:10px 16px;background:var(--deep);border-bottom:1px solid var(--line)}
.so-ust h1{font-size:1.5rem;margin:0;flex:1}
.so-ust .ben{color:var(--mut);font-size:.88rem}
.so-ust form{margin:0}
.so-yan{overflow:auto;border-right:1px solid var(--line);background:var(--s);padding:8px}
.so-yan button{all:unset;box-sizing:border-box;display:flex;align-items:center;gap:10px;width:100%;padding:10px 12px;border-radius:9px;cursor:pointer;color:var(--ink);font-weight:600}
.so-yan button:hover{background:var(--s2)}
.so-yan button[aria-current=true]{background:var(--s2);box-shadow:inset 3px 0 0 var(--acc)}
.so-yan .bas{font-size:.72rem;letter-spacing:.08em;text-transform:uppercase;color:var(--mut);padding:14px 12px 4px}
.so-yan .ad{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.nokta{width:9px;height:9px;border-radius:50%;background:#565170;flex:none}.nokta.on{background:#53e08a;box-shadow:0 0 6px #53e08a}
.say{min-width:20px;padding:2px 7px;border-radius:99px;background:var(--acc);color:var(--on);font-size:.75rem;font-weight:800;text-align:center}
.so-ana{display:flex;flex-direction:column;min-height:0;min-width:0;position:relative}
.m .res{display:block;max-width:min(280px,100%);height:auto;border-radius:9px;margin:2px 0 4px;cursor:zoom-in;background:var(--s)}
.m.resli{padding:5px 5px 4px;max-width:min(292px,82%)}.m.resli .t,.m.resli .kim{padding:0 6px}.m.resli time{padding-right:6px}
.m .t.buyuk{font-size:2.4rem;line-height:1.15}
.so-ik{all:unset;box-sizing:border-box;flex:none;width:44px;height:44px;display:grid;place-items:center;border-radius:10px;cursor:pointer;color:var(--mut);font-size:1.35rem}
.so-ik:hover,.so-ik[aria-expanded=true]{background:var(--s2);color:var(--ink)}
.so-ik svg{width:23px;height:23px}
.so-emo{position:absolute;left:12px;bottom:calc(70px + env(safe-area-inset-bottom));width:min(352px,calc(100% - 24px));background:var(--s);border:1px solid var(--line);border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.45);z-index:5;display:flex;flex-direction:column;max-height:min(330px,55vh)}
.so-emo[hidden]{display:none}
.so-emo nav{display:flex;border-bottom:1px solid var(--line);padding:4px}
.so-emo nav button{all:unset;flex:1;text-align:center;padding:6px 0;border-radius:8px;cursor:pointer;font-size:1.15rem;filter:grayscale(.6)}
.so-emo nav button[aria-pressed=true]{background:var(--s2);filter:none}
.so-emo .izgara{overflow:auto;padding:6px;display:grid;grid-template-columns:repeat(auto-fill,minmax(40px,1fr))}
.so-emo .izgara button{all:unset;text-align:center;font-size:1.6rem;line-height:40px;border-radius:8px;cursor:pointer}
.so-emo .izgara button:hover{background:var(--s2)}
.so-emo .bos{grid-column:1/-1;color:var(--mut);font-size:.85rem;padding:10px}
.so-not{color:var(--mut);font-size:.78rem;padding:14px 12px 6px;line-height:1.4}
.so-buyut{position:fixed;inset:0;z-index:60;background:rgba(8,6,20,.92);display:grid;place-items:center;padding:16px;cursor:zoom-out}
.so-buyut img{max-width:100%;max-height:100%;border-radius:8px}
.so-surukle{outline:3px dashed var(--acc);outline-offset:-8px}
.m{position:relative}
.tp-ac{all:unset;box-sizing:border-box;position:absolute;top:50%;right:-40px;transform:translateY(-50%);width:32px;height:32px;display:grid;place-items:center;border-radius:50%;
  background:var(--s);border:1px solid var(--line);color:var(--mut);cursor:pointer;opacity:0;transition:opacity .12s}
.tp-ac svg{width:18px;height:18px}
.m.ben .tp-ac{right:auto;left:-40px}
.tp-ac:hover,.tp-ac:focus-visible{color:var(--ink);background:var(--s2)}
@media(hover:hover){.m:hover .tp-ac,.tp-ac:focus-visible{opacity:1}}
@media(hover:none){.tp-ac{display:none}.m{-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}}
.tp{display:flex;flex-wrap:wrap;gap:4px;margin:4px 0 -2px}
.m.resli .tp{padding:0 4px}
.tp button{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:3px;padding:1px 8px;border-radius:99px;background:rgba(255,255,255,.07);border:1px solid var(--line);font-size:.95rem;line-height:1.5}
.tp button b{font-size:.75rem;color:var(--mut)}
.tp button.ben{background:rgba(255,197,49,.16);border-color:var(--acc)}
.tp button:hover{background:rgba(255,255,255,.13)}
.tp-bar{position:fixed;z-index:40;display:flex;gap:2px;padding:5px;background:var(--s);border:1px solid var(--line);border-radius:99px;box-shadow:0 10px 30px rgba(0,0,0,.45)}
.tp-bar[hidden]{display:none}
.tp-bar>button{all:unset;width:40px;height:40px;display:grid;place-items:center;border-radius:50%;font-size:1.5rem;cursor:pointer;transition:transform .1s}
.tp-bar>button:hover{background:var(--s2);transform:scale(1.15)}
.tp-bar>button.sec{background:rgba(255,197,49,.2)}
.tp-bar .art{font-size:1.2rem;color:var(--mut)}
.so-bas{display:flex;align-items:center;gap:10px;padding:10px 16px;border-bottom:1px solid var(--line);font-weight:700}
.so-geri{display:none}
.so-liste{flex:1;overflow:auto;padding:14px 16px;display:flex;flex-direction:column;gap:6px}
.so-gun{align-self:center;font-size:.75rem;color:var(--mut);background:var(--s);padding:3px 10px;border-radius:99px;margin:8px 0}
.m{max-width:min(620px,82%);align-self:flex-start;background:var(--s2);padding:8px 12px 6px;border-radius:12px 12px 12px 4px}
.m.ben{align-self:flex-end;background:#3b2f6b;border-radius:12px 12px 4px 12px}
.m .kim{font-size:.78rem;font-weight:800;color:var(--acc);margin-bottom:2px}
.m .t{white-space:pre-wrap;overflow-wrap:anywhere}
.m .t a{color:#9fe7ff}
.m time{display:block;text-align:right;font-size:.7rem;color:var(--mut);margin-top:2px}
.so-eski{align-self:center}
.so-bos{margin:auto;color:var(--mut);text-align:center}
.so-yaz{display:flex;gap:8px;padding:10px 16px calc(10px + env(safe-area-inset-bottom));border-top:1px solid var(--line);background:var(--deep)}
.so-yaz textarea{resize:none;height:44px;max-height:160px;line-height:1.4;flex:1;min-width:0}
.so-yaz{gap:4px!important;align-items:flex-end}.so-yaz>button:last-child{margin-left:4px}
.so-hata{color:var(--warn);font-size:.85rem;padding:0 16px}
.so-bil{display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
.so-bil svg{width:17px;height:17px;flex:none}
.so-bil.kapali{background:var(--acc);color:var(--on);border-color:var(--acc)}
.so-bil.acik{opacity:.8}
.tp-ac.tp-yan{right:-76px}.m.ben .tp-ac.tp-yan{left:-76px;right:auto}
.alinti.parca span{font-style:italic}
.so-secal{position:fixed;z-index:45;all:unset;position:fixed;z-index:45;cursor:pointer;background:var(--acc);color:var(--on);font-weight:800;font-size:.85rem;padding:7px 12px;border-radius:99px;box-shadow:0 8px 24px rgba(0,0,0,.4)}
.so-secal[hidden]{display:none}
.m.kayir{transition:none}
.so-kayok{position:absolute;top:50%;left:-34px;transform:translateY(-50%);font-size:1.2rem;color:var(--acc);opacity:0;pointer-events:none}
.so-bil[hidden],.so-dene[hidden]{display:none!important}
.so-dene{white-space:nowrap}
.so-yenile{white-space:nowrap;font-weight:800}.so-yenile.yeni{background:var(--acc);color:var(--on);border-color:var(--acc)}
.alinti{all:unset;box-sizing:border-box;display:block;cursor:pointer;border-left:3px solid var(--acc);background:rgba(0,0,0,.2);border-radius:6px;padding:4px 9px;margin:2px 0 5px;font-size:.82rem;max-width:100%}
.alinti b{display:block;color:var(--acc);font-size:.74rem}
.alinti span{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;color:var(--mut);overflow-wrap:anywhere}
.m.resli .alinti{margin:2px 4px 5px;width:calc(100% - 8px)}
.m.silik .t{font-style:italic;color:var(--mut)}
.m{transition:box-shadow .3s}.m.vurgu{box-shadow:0 0 0 2px var(--acc)}
.an{color:#9fe7ff;font-weight:700}.an.bana{background:rgba(255,197,49,.2);color:var(--acc);border-radius:4px;padding:0 3px}
.m.bana{box-shadow:inset 3px 0 0 var(--acc)}
.gordu{font-size:.68rem;color:var(--mut);text-align:right;margin-top:1px}.gordu.ok{color:#53dffc}
.so-yazdurum{font-size:.8rem;color:var(--mut);padding:2px 16px 4px;font-style:italic}
.so-yazdurum[hidden]{display:none}
.so-ybar{display:flex;align-items:center;gap:10px;padding:8px 12px 8px 16px;border-top:1px solid var(--line);background:var(--s)}
.so-ybar[hidden]{display:none}
.so-ybar>span{flex:1;min-width:0;border-left:3px solid var(--acc);padding-left:9px;font-size:.85rem}
.so-ybar>span b{display:block;font-size:.78rem;color:var(--acc)}
.so-ybar>span span{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--mut)}
.so-ybar button{all:unset;cursor:pointer;width:32px;height:32px;display:grid;place-items:center;border-radius:50%;color:var(--mut);font-size:1.1rem}
.so-ybar button:hover{background:var(--s2);color:var(--ink)}
.so-an{position:absolute;left:16px;bottom:calc(70px + env(safe-area-inset-bottom));background:var(--s);border:1px solid var(--line);border-radius:10px;padding:4px;z-index:6;display:flex;flex-direction:column;min-width:210px;box-shadow:0 10px 30px rgba(0,0,0,.45)}
.so-an[hidden]{display:none}
.so-an button{all:unset;padding:8px 10px;border-radius:7px;cursor:pointer;font-weight:600}
.so-an button.sec,.so-an button:hover{background:var(--s2)}
.so-an small{display:block;font-weight:400;font-size:.75rem;color:var(--mut)}
.say.bahs{background:#ff3b4f;color:#fff;margin-left:auto}.say.bahs+.say{margin-left:4px}
.an[data-ad]{cursor:pointer}.an[data-ad]:hover{text-decoration:underline}
#anAc{font-weight:800;font-size:1.3rem}#anAc[hidden]{display:none}
@media(max-width:480px){.so-ik{width:36px}.so-yaz{padding-left:8px;padding-right:8px}}
.tp-bar{flex-wrap:wrap;border-radius:16px!important;max-width:calc(100vw - 16px)}
.tp-is{flex-basis:100%;display:flex;flex-wrap:wrap;gap:2px;border-top:1px solid var(--line);margin-top:4px;padding-top:4px}
.tp-is button{all:unset;cursor:pointer;padding:6px 10px;border-radius:8px;font-size:.85rem;font-weight:600;color:var(--ink)}
.tp-is button:hover{background:var(--s2)}
.tp-is .kirmizi{color:#ff6b7d}
@media(max-width:760px){.so-bil.acik span{display:none}}
@media(max-width:760px){
  .so{grid-template-columns:1fr}
  .so-yan{border-right:0}
  .so.acik .so-yan{display:none}
  .so:not(.acik) .so-ana{display:none}
  .so-geri{display:inline-block;padding:6px 10px}
  .so-ust .ben{display:none}
  .m{max-width:88%}
}
</style></head><body>
<?php if(!$ben): ?>
<main class="so-giris"><h1>Sohbet</h1><?php if($msg) echo '<p class="msg warn">'.h($msg).'</p>'; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=$C?>">
<label class="lbl">Kullanıcı adı<input name="u" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false"></label>
<label class="lbl">Şifre<input type="password" name="p" required autocomplete="current-password"></label>
<label class="ck"><input type="checkbox" name="keep" value="1" checked> Bu cihazda açık kalsın (<?=SO_KEEP?> gün)</label>
<button name="giris" value="1">Giriş yap</button></form>
<p class="hint">Hesabınız yoksa sizi davet eden kişiden isteyin.</p></main>
<?php else: ?>
<?php $vk=so_vapid($db); ?>
<div class="so" id="so" data-ad="<?=h($ben['name'])?>" data-me="<?=(int)$ben['id']?>" data-c="<?=$C?>" data-vk="<?=h($vk?$vk['pub']:'')?>" data-v="<?=$SV?>">
<header class="so-ust"><h1>Sohbet</h1><span class="ben"><?=h($ben['name'])?></span>
<button type="button" class="alt so-yenile" id="yenileBtn" title="Yenile (yeni sürümü yükler)" aria-label="Yenile">↻</button><button type="button" class="alt so-bil" id="bil" hidden></button><button type="button" class="alt so-dene" id="bilDene" hidden title="Bu cihaza deneme bildirimi gönder">Dene</button>
<form method="post" id="cikis"><input type="hidden" name="csrf" value="<?=$C?>"><input type="hidden" name="cik" value="1"><button class="alt">Çıkış</button></form></header>
<nav class="so-yan" id="yan" aria-label="Konuşmalar"></nav>
<section class="so-ana" aria-live="polite">
<div class="so-bas"><button class="alt so-geri" id="geri" type="button" aria-label="Konuşmalara dön">←</button><span id="baslik">Genel</span></div>
<div class="so-liste" id="liste"></div>
<div class="so-yazdurum" id="yazDurum" hidden aria-live="polite"></div>
<p class="so-hata" id="hata" hidden></p>
<div class="so-emo" id="emo" hidden role="dialog" aria-label="Emoji seç"><nav id="emoSek"></nav><div class="izgara" id="emoIz"></div></div>
<button type="button" class="so-secal" id="secAl" hidden>❝ Alıntıla</button>
<div class="tp-bar" id="tpBar" hidden role="dialog" aria-label="Emoji ile yanıtla"></div>
<div class="so-an" id="an" hidden role="listbox" aria-label="Bahsedilecek kişi"></div>
<div class="so-ybar" id="yBar" hidden><span id="yBarT"></span><button type="button" id="yBarX" aria-label="Vazgeç" title="Vazgeç (Esc)">✕</button></div>
<input type="file" id="dosya" accept="image/gif,image/jpeg,image/png,image/webp" hidden>
<form class="so-yaz" id="yaz"><button type="button" class="so-ik" id="emoAc" aria-label="Emoji" aria-expanded="false" title="Emoji">😊</button><button type="button" class="so-ik" id="resAc" aria-label="GIF ya da fotoğraf gönder" title="GIF ya da fotoğraf gönder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg></button><button type="button" class="so-ik" id="anAc" aria-label="Birini etiketle" title="Birini etiketle (@)">@</button><textarea id="metin" rows="1" maxlength="4000" placeholder="Mesaj yazın… (Enter gönderir, Shift+Enter alt satır)" aria-label="Mesaj"></textarea><button>Gönder</button></form>
</section></div>
<script>
(function(){
  var so=document.getElementById('so'), ME=+so.dataset.me, CS=so.dataset.c, BEN_AD=so.dataset.ad, yazDurum=document.getElementById('yazDurum');
  var yan=document.getElementById('yan'), liste=document.getElementById('liste'), metin=document.getElementById('metin'), hata=document.getElementById('hata'), baslik=document.getElementById('baslik');
  var uk=new URLSearchParams(location.search).get('k');               // bildirime dokununca ?k=... ile gelir
  if(uk){ localStorage.setItem('so_k',uk); history.replaceState(null,'','sohbet'); }
  var K=localStorage.getItem('so_k')||'g', son=0, ilk=0, sira=0, zam=null, kisiler=[], genel=0, genelBahs=0, sonGun='';
  var GUN=['Pazar','Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi'];
  function el(t,c,x){ var e=document.createElement(t); if(c) e.className=c; if(x!=null) e.textContent=x; return e; }
  function gunAd(d){ var b=new Date(); b.setHours(0,0,0,0); var f=Math.round((b-new Date(d.getFullYear(),d.getMonth(),d.getDate()))/864e5);
    return f===0?'Bugün':f===1?'Dün':f<7?GUN[d.getDay()]:d.toLocaleDateString('tr-TR',{day:'numeric',month:'long',year:'numeric'}); }
  // @Ad Soyad bahsetmeleri vurgulanır (bana yazılmışsa sarı)
  function isimRe(){ var A=kisiler.map(function(p){ return p.ad; }).concat([BEN_AD,'herkes']).filter(Boolean).sort(function(a,b){ return b.length-a.length; });
    return A.length?new RegExp('@('+A.map(function(s){ return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'); }).join('|')+')','g'):null; }
  function metinYaz(p,t){ var re=isimRe(), i=0, m; if(!re){ p.appendChild(document.createTextNode(t)); return; }
    while((m=re.exec(t))){ if(m.index>i) p.appendChild(document.createTextNode(t.slice(i,m.index))); var sp=el('span','an'+(m[1]===BEN_AD||m[1]==='herkes'?' bana':''),m[0]);
      if(m[1]!==BEN_AD && m[1]!=='herkes'){ sp.dataset.ad=m[1]; sp.title=m[1]+' ile özel konuş'; } p.appendChild(sp); i=m.index+m[0].length; }
    if(i<t.length) p.appendChild(document.createTextNode(t.slice(i))); }
  function linkli(p,t){ var r=/(https?:\/\/[^\s<]+)/g, i=0, m;
    while((m=r.exec(t))){ if(m.index>i) metinYaz(p,t.slice(i,m.index));
      var a=el('a',null,m[1]); a.href=m[1]; a.target='_blank'; a.rel='noopener noreferrer'; p.appendChild(a); i=m.index+m[1].length; }
    if(i<t.length) metinYaz(p,t.slice(i)); }
  // Yalnızca 1-3 emojiden oluşan mesaj büyük gösterilir
  function sadeceEmoji(t){ try{ var x=t.replace(/\s/g,''); return x.length<=24 && /^(\p{Extended_Pictographic}|\p{Emoji_Component}|\u200d|\ufe0f)+$/u.test(x) && /\p{Extended_Pictographic}/u.test(x) && ([...new Intl.Segmenter().segment(x)].length<=3); }catch(e){ return false; } }
  // Tek başına gönderilmiş GIF bağlantısı (Giphy, Tenor ya da .gif ile biten) resim olarak gösterilir
  function disGif(t){ t=(t||'').trim(); if(/\s/.test(t) || !/^https:\/\//.test(t)) return ''; return (/\.gif(\?|$)/i.test(t) || /^https:\/\/(media\d*\.giphy\.com|media\d*\.tenor\.com|i\.giphy\.com)\//i.test(t))?t:''; }
  function buyut(src){ var d=el('div','so-buyut'), i=el('img'); i.src=src; i.alt=''; d.appendChild(i); d.onclick=function(){ d.remove(); };
    document.addEventListener('keydown',function k(e){ if(e.key==='Escape'){ d.remove(); document.removeEventListener('keydown',k); } }); document.body.appendChild(d); }
  /* ---- Emoji ile yanıtlama (tepkiler) ---- */
  var MSG={}, TV=0, HIZLI=['👍','❤️','😂','😮','😢','🙏'], bar=document.getElementById('tpBar'), barId=0, emoHedef=0;
  function tpCiz(b,L){
    var o=b.querySelector('.tp'); if(o) o.remove(); if(!L || !L.length) return;
    var w=el('div','tp'), id=+b.dataset.id;
    L.forEach(function(x){ var c=el('button',x.ben?'ben':''); c.type='button'; c.appendChild(document.createTextNode(x.e)); if(x.n>1) c.appendChild(el('b',null,x.n));
      c.title=x.kim.join(', ')+(x.ben?' (sizin tepkiniz, kaldırmak için dokunun)':''); c.setAttribute('aria-label',x.e+' '+x.n+' kişi: '+x.kim.join(', '));
      c.onclick=function(e){ e.stopPropagation(); tepki(id,x.e); }; w.appendChild(c); });
    b.insertBefore(w,b.querySelector('time'));
  }
  function tepki(id,e){
    fetch('sohbet?api=tepki',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({csrf:CS,id:id,e:e})})
      .then(function(r){ return r.json(); }).then(function(d){ if(d.err){ hataGoster(d.err); return; } if(MSG[id]) tpCiz(MSG[id],d.tp); })
      .catch(function(){ hataGoster('Tepki gönderilemedi, tekrar deneyin.'); });
  }
  function benimki(b){ var x=b.querySelector('.tp button.ben'); return x?x.firstChild.textContent:''; }
  function barKapat(){ bar.hidden=true; barId=0; }
  function barAc(b){
    var id=+b.dataset.id; if(barId===id && !bar.hidden){ barKapat(); return; } if(b.classList.contains('silik')) return;
    emoKapat(); barId=id; bar.textContent=''; var mine=benimki(b);
    HIZLI.forEach(function(e){ var x=el('button',e===mine?'sec':'',e); x.type='button'; x.setAttribute('aria-label',e+' ile yanıtla'); x.onclick=function(ev){ ev.stopPropagation(); tepki(id,e); barKapat(); }; bar.appendChild(x); });
    var p=el('button','art','+'); p.type='button'; p.title='Başka emoji'; p.setAttribute('aria-label','Başka emoji seç');
    p.onclick=function(ev){ ev.stopPropagation(); barKapat(); emoHedef=id; emo.hidden=false; emoCiz(sonEmo().length?0:1); }; bar.appendChild(p);
    var is=el('div','tp-is'), M=b._m||{};
    function eylem(ad,fn,c){ var x=el('button',c||'',ad); x.type='button'; x.onclick=function(ev){ ev.stopPropagation(); barKapat(); fn(); }; is.appendChild(x); }
    eylem('↩ Yanıtla',function(){ yanitla(M); });
    var sp=secim(b); if(sp) eylem('❝ Seçileni alıntıla',function(){ yanitla(M,sp); });
    if(M.t && navigator.clipboard) eylem('Kopyala',function(){ navigator.clipboard.writeText(M.t).catch(function(){}); });
    if(M.u===ME){ eylem('✎ Düzenle',function(){ duzenle(M); }); eylem('Sil',function(){ sil(M); },'kirmizi'); }
    bar.appendChild(is);
    bar.hidden=false;
    var r=b.getBoundingClientRect(), w=bar.offsetWidth, h=bar.offsetHeight;
    var top=r.top-h-6; if(top<64) top=r.bottom+6;
    var left=b.classList.contains('ben')?r.right-w:r.left; left=Math.max(8,Math.min(left,window.innerWidth-w-8));
    bar.style.top=Math.min(top,window.innerHeight-h-8)+'px'; bar.style.left=left+'px';
  }
  document.addEventListener('click',function(e){ if(!bar.hidden && !bar.contains(e.target)) barKapat(); });
  document.addEventListener('keydown',function(e){ if(e.key==='Escape') barKapat(); });
  liste.addEventListener('scroll',function(){ if(!bar.hidden) barKapat(); },{passive:true});
  // Bir mesajın içinden metin seçilince "Alıntıla" düğmesi çıkar; yalnız seçilen kısım alıntılanır
  var secAl=document.getElementById('secAl'), secB=null, secT='';
  function secim(b){ var s=window.getSelection&&getSelection(); if(!s || s.isCollapsed || !s.rangeCount) return '';
    var t=b.querySelector('.t'); if(!t || !t.contains(s.anchorNode) || !t.contains(s.focusNode)) return ''; return s.toString().trim(); }
  document.addEventListener('selectionchange',function(){
    var s=getSelection(), n=s && s.anchorNode, b=n && (n.nodeType===1?n:n.parentNode).closest && (n.nodeType===1?n:n.parentNode).closest('.m');
    var t=b && liste.contains(b) && !b.classList.contains('silik') ? secim(b) : '';
    if(!t){ secAl.hidden=true; secB=null; return; }
    secB=b; secT=t; var r=s.getRangeAt(0).getBoundingClientRect();
    secAl.hidden=false; secAl.style.top=Math.max(60,r.top-44)+'px'; secAl.style.left=Math.max(8,Math.min(r.left+r.width/2-55,window.innerWidth-130))+'px';
  });
  secAl.addEventListener('mousedown',function(e){ e.preventDefault(); });
  secAl.onclick=function(){ if(secB && secB._m){ var m=secB._m, t=secT; getSelection().removeAllRanges(); secAl.hidden=true; yanitla(m,t); } };
  liste.addEventListener('scroll',function(){ if(!secAl.hidden) secAl.hidden=true; },{passive:true});
  // Telefonda mesajı sağa kaydırınca yanıtlanır
  (function(){ var b=null, x0=0, y0=0, dx=0, yatay=null;
    liste.addEventListener('touchstart',function(e){ b=e.target.closest('.m'); if(!b || b.classList.contains('silik') || e.target.closest('a,.tp,.alinti')){ b=null; return; }
      x0=e.touches[0].clientX; y0=e.touches[0].clientY; dx=0; yatay=null; },{passive:true});
    liste.addEventListener('touchmove',function(e){ if(!b) return; var t=e.touches[0], ddx=t.clientX-x0, ddy=t.clientY-y0;
      if(yatay===null && (Math.abs(ddx)>8 || Math.abs(ddy)>8)) yatay=Math.abs(ddx)>Math.abs(ddy)*1.5 && ddx>0;
      if(!yatay) return; dx=Math.max(0,Math.min(90,ddx)); b.classList.add('kayir'); b.style.transform='translateX('+dx+'px)'; },{passive:true});
    liste.addEventListener('touchend',function(){ if(!b) return; var bb=b; b=null; bb.style.transition='transform .18s'; bb.style.transform='';
      setTimeout(function(){ bb.style.transition=''; bb.classList.remove('kayir'); },200);
      if(yatay && dx>=60 && bb._m){ if(navigator.vibrate) navigator.vibrate(12); yanitla(bb._m); } });
  })();
  // Telefonda mesajın üstüne basılı tutunca açılır
  (function(){ var zt=null, sx=0, sy=0;
    liste.addEventListener('touchstart',function(e){ var b=e.target.closest('.m'); if(!b || e.target.closest('a,.tp')) return; var t=e.touches[0]; sx=t.clientX; sy=t.clientY;
      zt=setTimeout(function(){ zt=null; if(navigator.vibrate) navigator.vibrate(15); barAc(b); },450); },{passive:true});
    liste.addEventListener('touchmove',function(e){ var t=e.touches[0]; if(zt && (Math.abs(t.clientX-sx)>10 || Math.abs(t.clientY-sy)>10)){ clearTimeout(zt); zt=null; } },{passive:true});
    liste.addEventListener('touchend',function(e){ if(zt){ clearTimeout(zt); zt=null; } else if(!bar.hidden) e.preventDefault(); });
    liste.addEventListener('contextmenu',function(e){ if(e.target.closest('.m') && !matchMedia('(hover:hover)').matches) e.preventDefault(); });
  })();
  function saat(d){ return d.toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'}); }
  function ozet(m){ return m.t ? m.t.replace(/\s+/g,' ').slice(0,120) : (m.r ? (m.r.gif?'GIF':'📷 Fotoğraf') : ''); }
  function balon(m){
    var d=new Date(m.z*1000), b=el('div','m'+(m.u===ME?' ben':'')); b.dataset.id=m.id; MSG[m.id]=b; b._m=m;
    if(m.u!==ME && K==='g') b.appendChild(el('div','kim',m.ad));
    if(m.sil){ b.classList.add('silik'); b.appendChild(el('div','t','🚫 Bu mesaj silindi')); b.appendChild(el('time',null,saat(d))); return b; }
    if(m.y){ var q=el('button','alinti'); q.type='button'; q.title='Yanıtlanan mesaja git'; if(m.y.parca) q.classList.add('parca'); q.appendChild(el('b',null,m.y.ad)); q.appendChild(el('span',null,m.y.parca?'“'+m.y.t+'”':m.y.t));
      q.onclick=function(e){ e.stopPropagation(); git(m.y.id); }; b.appendChild(q); }
    if(m.r){ b.classList.add('resli'); var im=el('img','res'); im.src='sohbet?api=dosya&id='+m.id; im.alt=m.r.gif?'GIF':'Fotoğraf'; im.loading='lazy';
      if(m.r.w&&m.r.h){ im.width=m.r.w; im.height=m.r.h; } im.onclick=function(){ buyut(im.src); }; b.appendChild(im); }
    else { var g=disGif(m.t); if(g){ b.classList.add('resli'); var ig=el('img','res'); ig.src=g; ig.alt='GIF'; ig.loading='lazy'; ig.referrerPolicy='no-referrer'; ig.onclick=function(){ buyut(g); }; b.appendChild(ig); } }
    if(m.t){ var t=el('div','t'+(sadeceEmoji(m.t)?' buyuk':'')); linkli(t,m.t); b.appendChild(t); if(m.u!==ME && t.querySelector('.an.bana')) b.classList.add('bana'); }
    b.appendChild(el('time',null,saat(d)+(m.duz?' · düzenlendi':'')));
    tpCiz(b,m.tp);
    var ac=el('button','tp-ac'); ac.type='button'; ac.title='Tepki ver, yanıtla…'; ac.setAttribute('aria-label','Tepki ver, yanıtla, düzenle');
    ac.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="12" r="8"/><path d="M8 14s1.2 1.6 3 1.6 3-1.6 3-1.6M8.5 9.5h.01M13.5 9.5h.01M20 2v5M17.5 4.5h5"/></svg>';
    ac.onclick=function(e){ e.stopPropagation(); barAc(b); }; b.appendChild(ac);
    var yb=el('button','tp-ac tp-yan'); yb.type='button'; yb.title='Alıntılayarak yanıtla'; yb.setAttribute('aria-label','Alıntılayarak yanıtla');
    yb.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>';
    yb.onclick=function(e){ e.stopPropagation(); yanitla(m); }; b.appendChild(yb);
    return b;
  }
  function mesaj(m,once){
    var d=new Date(m.z*1000), g=d.toDateString(), frag=document.createDocumentFragment();
    if(!once && g!==sonGun){ frag.appendChild(el('div','so-gun',gunAd(d))); sonGun=g; }
    frag.appendChild(balon(m)); return frag;
  }
  function guncelle(m){ var o=MSG[m.id]; if(o && o.parentNode){ var n=balon(m); o.parentNode.replaceChild(n,o); if(barId===m.id) barKapat(); } }
  function git(id){ var b=MSG[id]; if(!b){ hataGoster('Yanıtlanan mesaj ekranda değil (daha eski mesajlar arasında ya da silinmiş olabilir).'); return; }
    b.scrollIntoView({block:'center',behavior:'smooth'}); b.classList.add('vurgu'); setTimeout(function(){ b.classList.remove('vurgu'); },1600); }
  // Özel konuşmada son mesajın altında "Görüldü / Gönderildi"
  function gorulduCiz(g){
    liste.querySelectorAll('.gordu').forEach(function(x){ x.remove(); }); if(K==='g') return;
    var L=liste.querySelectorAll('.m:not(.silik)'), b=L[L.length-1]; if(!b || !b.classList.contains('ben')) return;
    var ok=+b.dataset.id<=g, x=el('div','gordu'+(ok?' ok':''),ok?'✓✓ Görüldü':'✓ Gönderildi'); b.appendChild(x);
  }
  /* ---- Yanıtlama ve düzenleme şeridi ---- */
  var yBar=document.getElementById('yBar'), yBarT=document.getElementById('yBarT'), yanitId=0, yanitParca='', duzId=0, gonderBtn=document.querySelector('#yaz>button:last-child');
  function yanitla(m,parca){ ybTemizle(); yanitId=m.id; yanitParca=(parca||'').replace(/\s+/g,' ').trim().slice(0,500);
    yBarT.textContent=''; yBarT.appendChild(el('b',null,(yanitParca?'❝ Alıntı · ':'↩ ')+m.ad+' yanıtlanıyor')); yBarT.appendChild(el('span',null,yanitParca?'“'+yanitParca+'”':ozet(m)));
    yBar.hidden=false; metin.focus(); }
  function duzenle(m){ ybTemizle(); duzId=m.id; yBarT.textContent=''; yBarT.appendChild(el('b',null,'✎ Mesajı düzenliyorsunuz')); yBarT.appendChild(el('span',null,ozet(m)));
    yBar.hidden=false; metin.value=m.t; metin.dispatchEvent(new Event('input')); metin.focus(); metin.setSelectionRange(metin.value.length,metin.value.length); gonderBtn.textContent='Kaydet'; }
  function ybTemizle(){ yanitId=0; yanitParca=''; if(duzId){ duzId=0; metin.value=''; metin.style.height=''; gonderBtn.textContent='Gönder'; } yBar.hidden=true; }
  document.getElementById('yBarX').onclick=function(){ ybTemizle(); metin.focus(); };
  function sil(m){ if(!confirm('Bu mesaj herkes için silinsin mi?')) return;
    api('sil',{id:m.id}).then(function(d){ if(d.err) hataGoster(d.err); else guncelle(d.m); }).catch(function(){ hataGoster('Mesaj silinemedi, tekrar deneyin.'); }); }
  var hataZ=null;
  function hataGoster(t){ hata.textContent=t; hata.hidden=false; hata.dataset.b=''; clearTimeout(hataZ); hataZ=setTimeout(function(){ hata.hidden=true; },9000); }
  function yanCiz(){
    yan.textContent='';
    function bt(k,ad,n,on,bh){ var b=el('button'); b.type='button'; b.dataset.k=k; if(k===K) b.setAttribute('aria-current','true');
      if(on!=null){ var s=el('span','nokta'+(on?' on':'')); s.title=on?'Çevrim içi':'Çevrim dışı'; b.appendChild(s); }
      b.appendChild(el('span','ad',ad)); if(bh){ var x=el('span','say bahs','@'); x.title='Sizden bahsedildi'; b.appendChild(x); } if(n) b.appendChild(el('span','say',n>99?'99+':n)); b.onclick=function(){ ac(k); }; yan.appendChild(b); }
    bt('g','# Genel',genel,null,genelBahs);
    yan.appendChild(el('div','bas','Kişiler'));
    if(!kisiler.length) yan.appendChild(el('p','hint','Henüz başka kişi yok.'));
    kisiler.forEach(function(p){ bt(p.k,p.ad,p.n,p.on); });
    yan.appendChild(el('p','so-not','Mesajlar, GIF\'ler ve fotoğraflar <?=SO_GUN?> gün sonra kendiliğinden silinir.'));
  }

  /* ---- Sekme adı, sekme simgesi ve uygulama simgesindeki sayı ---- */
  var fav=document.getElementById('fav'), FAV0=fav.href, toplam=0, gorulen=-1, yanip=null, yanTur=0, uyari='';
  function bakiyor(){ return !document.hidden && document.hasFocus(); }
  function favCiz(n){
    if(!n){ fav.href=FAV0; return; }
    var c=document.createElement('canvas'); c.width=c.height=64; var x=c.getContext('2d');
    function yuv(X,Y,W,H,R){ x.beginPath(); x.moveTo(X+R,Y); x.arcTo(X+W,Y,X+W,Y+H,R); x.arcTo(X+W,Y+H,X,Y+H,R); x.arcTo(X,Y+H,X,Y,R); x.arcTo(X,Y,X+W,Y,R); x.closePath(); x.fill(); }
    x.fillStyle='#3b2f6b'; yuv(0,0,64,64,16);
    x.fillStyle='#ffc531'; yuv(10,18,40,26,5); x.beginPath(); x.moveTo(18,42); x.lineTo(18,54); x.lineTo(30,42); x.fill();
    x.fillStyle='#ff3b4f'; x.beginPath(); x.arc(46,18,18,0,6.283); x.fill();
    x.fillStyle='#fff'; x.font='bold '+(n>9?22:28)+'px system-ui,sans-serif'; x.textAlign='center'; x.textBaseline='middle'; x.fillText(n>9?'9+':n,46,19);
    fav.href=c.toDataURL('image/png');
  }
  function yanipDur(){ if(yanip){ clearInterval(yanip); yanip=null; } document.title=(toplam?'('+toplam+') ':'')+'Sohbet'; }
  function sekme(n,sonId,kim){
    toplam=n; favCiz(n);
    if('setAppBadge' in navigator){ try{ n?navigator.setAppBadge(n):navigator.clearAppBadge(); }catch(e){} }
    if(gorulen<0) gorulen=sonId;                                      // sayfa ilk açıldığında yanıp sönmesin
    if(sonId>gorulen && !bakiyor() && kim){
      uyari='💬 '+kim+' yazdı'; yanTur=0;
      if(!yanip) yanip=setInterval(function(){ document.title=(++yanTur%2)?uyari:'('+toplam+') Sohbet'; },1200);
    }
    if(sonId>gorulen) gorulen=sonId;
    if(!n || bakiyor()) yanipDur(); else if(!yanip) document.title='('+n+') Sohbet';
  }
  function bildirimKapat(k){
    if(!('serviceWorker' in navigator)) return;
    navigator.serviceWorker.getRegistration('sohbet').then(function(r){ if(r && r.getNotifications) r.getNotifications({tag:k}).then(function(L){ L.forEach(function(x){ x.close(); }); }); }).catch(function(){});
  }
  function adBul(k){ if(k==='g') return 'Genel'; for(var i=0;i<kisiler.length;i++) if(kisiler[i].k===k) return kisiler[i].ad; return 'Konuşma'; }
  function ac(k){ K=k; localStorage.setItem('so_k',k); son=0; ilk=0; sonGun=''; sira++; MSG={}; TV=0; barKapat(); ybTemizle(); an.hidden=true; yazDurum.hidden=true; liste.textContent=''; baslik.textContent=adBul(k); so.classList.add('acik'); document.getElementById('anAc').hidden=k!=='g'; yanCiz(); yenile(); metin.focus(); }
  function altta(){ return liste.scrollHeight-liste.scrollTop-liste.clientHeight<80; }
  function eskiDugme(){ var b=el('button','alt so-eski','Daha eski mesajlar'); b.type='button';
    b.onclick=function(){ var s=sira; fetch('sohbet?api=eski&k='+encodeURIComponent(K)+'&once='+ilk,{credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(d){
      if(s!==sira) return; b.remove(); var h=liste.scrollHeight, f=document.createDocumentFragment(); if(d.dahaVar) f.appendChild(eskiDugme());
      d.m.forEach(function(m){ f.appendChild(mesaj(m,true)); }); if(d.m.length) ilk=d.m[0].id; liste.insertBefore(f,liste.firstChild); liste.scrollTop+=liste.scrollHeight-h; }); };
    return b; }
  function yenile(){
    clearTimeout(zam); var s=sira, b=bakiyor();
    fetch('sohbet?api=yenile&k='+encodeURIComponent(K)+'&son='+son+'&tv='+TV+'&oku='+(b?1:0),{credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(d){
      if(d.cikis){ location.reload(); return; }
      if(s!==sira) return;
      yeniSurum(d.v); kisiler=d.kisi; genel=d.genel; genelBahs=d.genelBahs||0;
      if(d.k!==K){ K=d.k; }
      baslik.textContent=adBul(K); document.getElementById('anAc').hidden=K!=='g';
      var alt=altta()||son===0;
      if(son===0){ liste.textContent=''; MSG={}; if(d.dahaVar) liste.appendChild(eskiDugme()); if(!d.m.length) liste.appendChild(el('p','so-bos',K==='g'?'Genel sohbette henüz mesaj yok. İlk mesajı siz yazın.':'Henüz mesaj yok. İlk mesajı siz yazın.')); }
      else if(d.m.length){ var bos=liste.querySelector('.so-bos'); if(bos) bos.remove(); }
      d.m.forEach(function(m){ if(m.id>son){ liste.appendChild(mesaj(m)); son=m.id; if(!ilk) ilk=m.id; } });
      (d.deg||[]).forEach(guncelle);
      gorulduCiz(d.gordu||0);
      yazDurum.textContent=d.yaz&&d.yaz.length?(d.yaz.length>2?d.yaz.length+' kişi yazıyor…':d.yaz.join(' ve ')+' yazıyor…'):''; yazDurum.hidden=!yazDurum.textContent;
      TV=Math.max(TV,d.tv||0);
      if(alt) liste.scrollTop=liste.scrollHeight;
      yanCiz(); if(hata.dataset.b==='1') hata.hidden=true;
      sekme(genel+kisiler.reduce(function(a,p){ return a+p.n; },0),d.sonId||0,d.sonKim);
      if(b) bildirimKapat(K);
    }).catch(function(){ hata.textContent='Bağlantı kurulamadı, yeniden deneniyor…'; hata.hidden=false; hata.dataset.b='1'; })
      .then(function(){ if(s===sira) zam=setTimeout(yenile,document.hidden?10000:3000); });
  }
  document.getElementById('yaz').onsubmit=function(e){
    e.preventDefault(); var t=metin.value.trim(), btn=gonderBtn;
    if(duzId){ var id=duzId; btn.disabled=true;
      api('duzenle',{id:id,t:t}).then(function(d){ if(d.err){ hataGoster(d.err); return; } guncelle(d.m); ybTemizle(); })
        .catch(function(){ hataGoster('Değişiklik kaydedilemedi, tekrar deneyin.'); }).then(function(){ btn.disabled=false; metin.focus(); });
      return; }
    if(!t) return;
    btn.disabled=true; sonYaz=0; an.hidden=true;
    api('gonder',{k:K,t:t,y:yanitId,a:yanitParca}).then(function(d){
        if(d.err){ hataGoster(d.err); return; }
        metin.value=''; metin.style.height=''; ybTemizle(); yenile(); liste.scrollTop=liste.scrollHeight;
      }).catch(function(){ hataGoster('Mesaj gönderilemedi, tekrar deneyin.'); })
      .then(function(){ btn.disabled=false; metin.focus(); });
  };
  /* ---- @bahsetme önerileri (Genel'de @ yazınca) ---- */
  var an=document.getElementById('an'), anL=[], anI=0, sonYaz=0;
  function anKontrol(){
    var a=metin.selectionStart, m=/(^|\s)@([^\s@]{0,20})$/.exec(metin.value.slice(0,a));
    if(!m || K!=='g'){ an.hidden=true; return; }
    var q=m[2].toLocaleLowerCase('tr'); anL=[{ad:'herkes',not:'Genel\'deki herkese bildirim gider'}].concat(kisiler).filter(function(p){ var x=p.ad.toLocaleLowerCase('tr'); return x.indexOf(q)===0 || x.indexOf(' '+q)>0; }).slice(0,6);
    if(!anL.length){ an.hidden=true; return; } anI=0; anCiz(); an.hidden=false;
  }
  function anCiz(){ an.textContent=''; anL.forEach(function(p,i){ var b=el('button',i===anI?'sec':'','@'+p.ad); if(p.not) b.appendChild(el('small','',p.not)); b.type='button'; b.onpointerdown=function(e){ e.preventDefault(); anSec(i); }; an.appendChild(b); }); }
  function anSec(i){ var p=anL[i], a=metin.selectionStart, s=metin.value.slice(0,a).replace(/@([^\s@]{0,20})$/,'@'+p.ad+' ');
    metin.value=s+metin.value.slice(a); metin.setSelectionRange(s.length,s.length); an.hidden=true; metin.focus(); }
  metin.addEventListener('keydown',function(e){
    if(!an.hidden){
      if(e.key==='ArrowDown' || e.key==='ArrowUp'){ e.preventDefault(); anI=(anI+(e.key==='ArrowDown'?1:anL.length-1))%anL.length; anCiz(); return; }
      if(e.key==='Enter' || e.key==='Tab'){ e.preventDefault(); anSec(anI); return; }
      if(e.key==='Escape'){ an.hidden=true; return; }
    }
    if(e.key==='Escape' && !yBar.hidden){ ybTemizle(); return; }
    if(e.key==='ArrowUp' && !metin.value && !duzId){   // boş kutuda yukarı ok: son mesajını düzenle
      var L=liste.querySelectorAll('.m.ben:not(.silik)'), b=L[L.length-1]; if(b && b._m && b._m.t){ e.preventDefault(); duzenle(b._m); } return; }
    if(e.key==='Enter' && !e.shiftKey && !e.isComposing && matchMedia('(hover:hover)').matches){ e.preventDefault(); document.getElementById('yaz').requestSubmit(); }
  });
  metin.addEventListener('input',function(){
    metin.style.height=''; metin.style.height=Math.min(160,metin.scrollHeight)+'px'; anKontrol();
    if(!duzId && metin.value.trim() && Date.now()-sonYaz>3000){ sonYaz=Date.now(); api('yaziyor',{k:K}).catch(function(){}); }
  });
  metin.addEventListener('blur',function(){ setTimeout(function(){ an.hidden=true; },150); });
  var anAc=document.getElementById('anAc'); anAc.hidden=K!=='g';
  anAc.onpointerdown=function(e){ e.preventDefault(); };      // telefonda klavye kapanmasın
  anAc.onclick=function(){ var a=metin.selectionStart, b=metin.selectionEnd, o=metin.value.slice(0,a), ek=(o && !/\s$/.test(o)?' ':'')+'@';
    metin.value=o+ek+metin.value.slice(b); metin.setSelectionRange(a+ek.length,a+ek.length); metin.focus(); anKontrol(); };
  liste.addEventListener('click',function(e){ var t=e.target.closest&&e.target.closest('.an[data-ad]'); if(!t) return;
    var p=kisiler.filter(function(x){ return x.ad===t.dataset.ad; })[0]; if(p){ e.stopPropagation(); ac(p.k); } },true);

  /* ---- Emoji ---- */
  var EMO=[
    ['🕘','Son kullanılanlar',''],
    ['😀','Yüzler','😀 😃 😄 😁 😆 😅 🤣 😂 🙂 🙃 😉 😊 😇 🥰 😍 🤩 😘 😗 😚 😋 😛 😜 🤪 😝 🤑 🤗 🤭 🤫 🤔 🤐 🤨 😐 😑 😶 😏 😒 🙄 😬 😮‍💨 🤥 😌 😔 😪 🤤 😴 😷 🤒 🤕 🤢 🤮 🥵 🥶 🥴 😵 🤯 🤠 🥳 🥸 😎 🤓 🧐 😕 😟 🙁 😮 😯 😲 😳 🥺 🥹 😦 😧 😨 😰 😥 😢 😭 😱 😖 😣 😞 😓 😩 😫 🥱 😤 😡 😠 🤬 😈 👿 💀 💩 🤡 👻 👽 🤖 😺 😸 😹 😻 😼 😽 🙀 😿 😾 🙈 🙉 🙊'],
    ['👍','Eller ve insanlar','👍 👎 👌 🤌 🤏 ✌️ 🤞 🫶 🤟 🤘 🤙 👈 👉 👆 👇 ☝️ 👋 🤚 🖐️ ✋ 🖖 👏 🙌 👐 🤲 🤝 🙏 ✍️ 💪 🦾 👀 👁️ 👄 🫦 🧠 👶 🧒 👦 👧 🧑 👨 👩 🧓 👴 👵 🙋 🙆 🙅 🤷 🤦 🙇 💃 🕺 🚶 🏃 👫 👬 👭 💏 💑 👪'],
    ['❤️','Kalpler','❤️ 🧡 💛 💚 💙 💜 🖤 🤍 🤎 💔 ❤️‍🔥 ❤️‍🩹 ❣️ 💕 💞 💓 💗 💖 💘 💝 💟 💋 💌 💯 💢 💥 💫 💦 💨 🕳️ 💬 💭 💤'],
    ['🐶','Hayvanlar ve doğa','🐶 🐱 🐭 🐹 🐰 🦊 🐻 🐼 🐨 🐯 🦁 🐮 🐷 🐸 🐵 🐔 🐧 🐦 🐤 🦆 🦅 🦉 🐺 🐴 🦄 🐝 🦋 🐌 🐞 🐢 🐍 🐙 🐠 🐬 🐳 🦈 🐊 🐘 🦒 🐪 🐑 🐈 🐕 🌵 🎄 🌲 🌳 🌴 🌱 🌿 🍀 🍁 🍂 🌷 🌹 🥀 🌺 🌸 🌼 🌻 🌞 🌝 🌛 ⭐ 🌟 ✨ ⚡ 🔥 🌈 ☀️ ⛅ ☁️ 🌧️ ⛈️ ❄️ ☃️ 🌊'],
    ['🍕','Yiyecek ve içecek','🍏 🍎 🍐 🍊 🍋 🍌 🍉 🍇 🍓 🍒 🍑 🥭 🍍 🥥 🥝 🍅 🍆 🥑 🥦 🌽 🥕 🧄 🧅 🥔 🥐 🍞 🥖 🧀 🥚 🍳 🥞 🧇 🥓 🍗 🍖 🌭 🍔 🍟 🍕 🥪 🌮 🌯 🥗 🍝 🍜 🍲 🍛 🍣 🍱 🥟 🍤 🍙 🍚 🍰 🎂 🧁 🍮 🍭 🍬 🍫 🍿 🍩 🍪 🥜 🍯 🥛 ☕ 🍵 🧃 🥤 🧋 🍺 🍻 🥂 🍷 🍹 🧊'],
    ['⚽','Etkinlik ve nesneler','⚽ 🏀 🏈 ⚾ 🎾 🏐 🎱 🏓 🏸 🥊 🚴 🏊 🏆 🥇 🥈 🥉 🎖️ 🎉 🎊 🎈 🎁 🎀 🎂 🎄 🎃 🎆 🎇 🧨 🎮 🕹️ 🎲 🧩 🎯 🎳 🎤 🎧 🎵 🎶 🎸 🎹 🥁 🎬 📷 📸 📱 💻 ⌚ 💡 🔦 📚 ✏️ 📌 📎 ✂️ 🔑 🔒 🛠️ ⏰ ⌛ 💰 💳 🚗 🚕 🚌 🏍️ 🚲 ✈️ 🚀 🏠 🏖️ 🏔️ 🗺️'],
    ['✅','Semboller','✅ ☑️ ✔️ ❌ ❎ ➕ ➖ ❓ ❗ ‼️ ⁉️ 💲 ♻️ 🔴 🟠 🟡 🟢 🔵 🟣 ⚫ ⚪ 🟥 🟧 🟨 🟩 🟦 🟪 ⬛ ⬜ 🔶 🔷 ▶️ ⏸️ ⏹️ ⏺️ ⏭️ 🔁 🔀 🔔 🔕 📢 ⚠️ 🚫 ⛔ 🆗 🆕 🆒 🆓 🔝 🔜 🔙 💤 ♾️ ©️ ®️ ™️ 🇹🇷 🏳️ 🏴 🏁']
  ];
  var emo=document.getElementById('emo'), emoAc=document.getElementById('emoAc'), emoSek=document.getElementById('emoSek'), emoIz=document.getElementById('emoIz'), emoK=1;
  function sonEmo(){ try{ return JSON.parse(localStorage.getItem('so_emo')||'[]'); }catch(e){ return []; } }
  function emoCiz(i){
    emoK=i; emoIz.textContent=''; emoSek.querySelectorAll('button').forEach(function(b,j){ b.setAttribute('aria-pressed',j===i?'true':'false'); });
    var L=i===0?sonEmo():EMO[i][2].split(' ');
    if(!L.length) emoIz.appendChild(el('p','bos','Kullandığınız emojiler burada görünür.'));
    L.forEach(function(e){ var b=el('button',null,e); b.type='button'; b.onclick=function(){ emoKoy(e); }; emoIz.appendChild(b); });
    emoIz.scrollTop=0;
  }
  EMO.forEach(function(c,i){ var b=el('button',null,c[0]); b.type='button'; b.title=c[1]; b.setAttribute('aria-label',c[1]); b.onclick=function(){ emoCiz(i); }; emoSek.appendChild(b); });
  function emoKoy(e){
    if(emoHedef){ var h=emoHedef; tepki(h,e); var R=sonEmo().filter(function(x){ return x!==e; }); R.unshift(e); localStorage.setItem('so_emo',JSON.stringify(R.slice(0,32))); emoKapat(); return; }
    var a=metin.selectionStart||0, z=metin.selectionEnd||0; metin.value=metin.value.slice(0,a)+e+metin.value.slice(z);
    var p=a+e.length; metin.setSelectionRange(p,p); metin.dispatchEvent(new Event('input'));
    var L=sonEmo().filter(function(x){ return x!==e; }); L.unshift(e); localStorage.setItem('so_emo',JSON.stringify(L.slice(0,32)));
    if(matchMedia('(hover:hover)').matches) metin.focus();
  }
  function emoKapat(){ emo.hidden=true; emoHedef=0; emoAc.setAttribute('aria-expanded','false'); }
  emoAc.onclick=function(){ if(!emo.hidden && !emoHedef){ emoKapat(); return; } emoHedef=0; barKapat(); emo.hidden=false; emoAc.setAttribute('aria-expanded','true'); emoCiz(sonEmo().length?0:1); };
  document.addEventListener('click',function(e){ if(!emo.hidden && !emo.contains(e.target) && e.target!==emoAc) emoKapat(); });
  document.addEventListener('keydown',function(e){ if(e.key==='Escape' && !emo.hidden){ emoKapat(); metin.focus(); } });

  /* ---- GIF ve fotoğraf: düğmeyle seçilir, yapıştırılır (telefon klavyesinin GIF'leri dahil) ya da sürüklenir ---- */
  var dosya=document.getElementById('dosya');
  document.getElementById('resAc').onclick=function(){ dosya.click(); };
  dosya.onchange=function(){ if(dosya.files[0]) yukle(dosya.files[0]); dosya.value=''; };
  metin.addEventListener('paste',function(e){ var f=e.clipboardData && [].slice.call(e.clipboardData.files||[]).filter(function(x){ return /^image\//.test(x.type); })[0]; if(f){ e.preventDefault(); yukle(f); } });
  var sa=document.querySelector('.so-ana');
  sa.addEventListener('dragover',function(e){ if(e.dataTransfer && [].indexOf.call(e.dataTransfer.types,'Files')>=0){ e.preventDefault(); sa.classList.add('so-surukle'); } });
  sa.addEventListener('dragleave',function(e){ if(!sa.contains(e.relatedTarget)) sa.classList.remove('so-surukle'); });
  sa.addEventListener('drop',function(e){ sa.classList.remove('so-surukle'); var f=e.dataTransfer && e.dataTransfer.files[0]; if(f){ e.preventDefault(); yukle(f); } });
  // Büyük fotoğraflar gönderilmeden küçültülür (GIF'e dokunulmaz, hareketi bozulmasın). Konum bilgisi de böylece silinir.
  function kucult(f){
    if(f.type==='image/gif' || !window.createImageBitmap) return Promise.resolve(f);
    return createImageBitmap(f).then(function(bm){
      var M=1600, r=Math.min(1,M/Math.max(bm.width,bm.height));
      if(r===1 && f.size<1.5e6 && f.type!=='image/jpeg') return f;
      var c=document.createElement('canvas'); c.width=Math.round(bm.width*r); c.height=Math.round(bm.height*r); var x=c.getContext('2d'); x.fillStyle='#fff'; x.fillRect(0,0,c.width,c.height); x.drawImage(bm,0,0,c.width,c.height);
      return new Promise(function(ok){ c.toBlob(function(b){ ok(b && (b.size<f.size*1.2 || f.type==='image/jpeg') ? new File([b],'foto.jpg',{type:'image/jpeg'}) : f); },'image/jpeg',.85); });
    }).catch(function(){ return f; });
  }
  function yukle(f){
    if(!/^image\/(gif|jpeg|png|webp)$/.test(f.type)){ hataGoster('Yalnızca GIF, JPG, PNG ya da WEBP resim gönderilebilir.'); return; }
    if(duzId) ybTemizle();
    var k=K, yazi=metin.value.trim(), y=yanitId, ya=yanitParca; hata.hidden=true; gonderBtn.disabled=true; var eski=gonderBtn.textContent; gonderBtn.textContent='Gönderiliyor…';
    kucult(f).then(function(g){
      if(g.size>8*1048576) throw new Error('Dosya çok büyük (en fazla 8 MB).');
      var fd=new FormData(); fd.append('csrf',CS); fd.append('k',k); fd.append('t',yazi); fd.append('f',g,g.name||'resim'); fd.append('y',y); fd.append('a',ya);
      return fetch('sohbet?api=yukle',{method:'POST',credentials:'same-origin',body:fd}).then(function(r){ return r.json().catch(function(){ throw new Error('Dosya gönderilemedi (sunucu kabul etmedi, daha küçük bir dosya deneyin).'); }); });
    }).then(function(d){
      if(d.err) throw new Error(d.err);
      if(yazi && metin.value.trim()===yazi){ metin.value=''; metin.style.height=''; } if(yanitId===y) ybTemizle();
      yenile(); liste.scrollTop=liste.scrollHeight;
    }).catch(function(e){ hataGoster((e && e.message) || 'Dosya gönderilemedi, tekrar deneyin.'); })
      .then(function(){ gonderBtn.disabled=false; gonderBtn.textContent=eski; });
  }
  if(!matchMedia('(hover:hover)').matches) metin.placeholder='Mesaj yazın…';
  /* ---- Yenile: uygulamayı kapatıp açmadan yeni sürümü yükler (yarım mesaj korunur) ---- */
  var yb=document.getElementById('yenileBtn'), SV=so.dataset.v;
  function yeniSurum(v){ if(!v || v===SV || yb.classList.contains('yeni')) return;
    yb.classList.add('yeni'); yb.textContent='↻ Yeni sürüm'; yb.title='Yeni sürüm hazır, yüklemek için dokunun'; }
  try{ var tas=sessionStorage.getItem('so_taslak'); if(tas){ sessionStorage.removeItem('so_taslak'); if(!metin.value) metin.value=tas; } }catch(e){}
  yb.onclick=function(){ yb.disabled=true; yb.textContent='↻ …';
    try{ if(metin.value) sessionStorage.setItem('so_taslak',metin.value); }catch(e){}
    var g=('serviceWorker' in navigator)?navigator.serviceWorker.getRegistration('sohbet').then(function(r){ return r && r.update(); }).catch(function(){}):null;
    Promise.race([g,new Promise(function(r){ setTimeout(r,3000); })]).then(function(){ location.reload(); }); };
  document.getElementById('geri').onclick=function(){ so.classList.remove('acik'); };
  document.addEventListener('visibilitychange',function(){ if(!document.hidden) yenile(); });
  window.addEventListener('focus',function(){ yanipDur(); yenile(); });

  /* ---- Telefon / bilgisayar bildirimleri (Web Push) ---- */
  var bil=document.getElementById('bil'), bilDene=document.getElementById('bilDene'), VK=so.dataset.vk, kayit=null, bilNeden='';
  var ZIL='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>';
  var ZIL_YOK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.7 3A6 6 0 0 1 18 8c0 2.7.4 4.6 1 6"/><path d="M17 17H3s3-2 3-9c0-.6.1-1.2.3-1.8"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/><path d="m2 2 20 20"/></svg>';
  function b64(s){ s=s.replace(/-/g,'+').replace(/_/g,'/'); while(s.length%4) s+='='; var r=atob(s), a=new Uint8Array(r.length); for(var i=0;i<r.length;i++) a[i]=r.charCodeAt(i); return a; }
  function api(ad,veri){ return fetch('sohbet?api='+ad,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.assign({csrf:CS},veri))}).then(function(r){ return r.json(); }); }
  function bilGoster(durum){
    var Y={acik:'Bildirim açık',engel:'Bildirim engelli',yok:'Bildirim yok',kapali:'Bildirimleri aç'};
    bil.hidden=false; bil.className='alt so-bil '+(durum==='acik'?'acik':durum==='kapali'?'kapali':'');
    bil.innerHTML=(durum==='acik'?ZIL:ZIL_YOK)+'<span>'+Y[durum]+'</span>';
    bil.title=durum==='acik'?'Bildirimler bu cihazda açık. Kapatmak için dokunun.':durum==='kapali'?'Yeni mesaj gelince bu cihaza bildirim gelsin':'Neden açılamadığını görmek için dokunun';
    bil.dataset.d=durum; bilDene.hidden=durum!=='acik';
  }
  function bilDurum(){
    if(!kayit) return;
    if(Notification.permission==='denied'){ bilGoster('engel'); return; }
    return kayit.pushManager.getSubscription().then(function(s){
      if(s && Notification.permission==='granted'){ bilGoster('acik');
        api('abone',{e:s.endpoint}).then(function(r){ if(r && r.err){ bilNeden=r.err; bilGoster('yok'); } }).catch(function(){}); }   // adres değiştiyse sunucu da güncellensin
      else bilGoster('kapali');
    }).catch(function(e){ bilNeden='Bildirim durumu okunamadı: '+((e&&e.message)||e); bilGoster('yok'); });
  }
  // Kullanıcıya açık ve kalıcı geri bildirim (otomatik yenilemede kaybolmasın diye pencere ile)
  function bilMesaj(t){ alert(t); }
  function bekle(ms){ return new Promise(function(r){ setTimeout(r,ms); }); }
  function abonelik(){ var key=b64(VK), op={userVisibleOnly:true,applicationServerKey:key}, ilkHata=null;
    function dene1(){ return kayit.pushManager.subscribe(op); }
    // 1) Sunucunun anahtarı geçerli bir P-256 anahtarı mı?
    var kontrol=(window.crypto && crypto.subtle) ? crypto.subtle.importKey('raw',key,{name:'ECDH',namedCurve:'P-256'},true,[]).then(function(){},function(){
      throw new Error('Sunucunun bildirim anahtarı geçersiz görünüyor. Sayfayı yenileyip tekrar deneyin; düzelmezse bana haber verin.'); }) : Promise.resolve();
    return kontrol.then(dene1).catch(function(e){
      if(/[ğüşıöçİ]/i.test(e.message||'')) throw e;
      ilkHata=e;
      // 2) Eski/bozuk kalmış abonelik varsa silinip biraz beklenir ve yeniden denenir
      return kayit.pushManager.getSubscription().catch(function(){ return null; })
        .then(function(s){ return s?s.unsubscribe().catch(function(){}):null; }).then(function(){ return bekle(1500); }).then(dene1);
    }).catch(function(e){
      if(/[ğüşıöçİ]/i.test(e.message||'')) throw e;
      // 3) Son çare: bildirim görevlisini tamamen kaldırıp sıfırdan kurar, öyle dener
      return kayit.unregister().catch(function(){}).then(function(){ return navigator.serviceWorker.register('sohbet-sw.js',{scope:'sohbet'}); })
        .then(function(){ return navigator.serviceWorker.ready; }).then(function(r){ kayit=r; return dene1(); })
        .catch(function(e2){ var x=ilkHata||e2; if(e2 && e2.message && e2.message!==x.message) x.ek=e2.name+' – '+e2.message; throw x; });
    }); }
  // Tarayıcının bildirim servisine ulaşılamadığında (AbortError) kişiye ne yapacağını söyler
  function servisYok(){
    var ua=navigator.userAgent, brave=navigator.brave && navigator.brave.isBrave ? navigator.brave.isBrave() : Promise.resolve(false);
    return brave.then(function(isB){
      if(isB) return 'Brave tarayıcı bildirim servisini kapalı tutuyor.\n\nAdres çubuğuna brave://settings/privacy yazın, "Anlık mesajlaşma için Google hizmetlerini kullan" (Use Google services for push messaging) ayarını açın, tarayıcıyı kapatıp açın ve tekrar deneyin.';
      var m='Tarayıcı kendi bildirim servisine (Google / Microsoft) ulaşamadı.\n\nHem telefonda hem bilgisayarda aynı hata çıkıyorsa en olası neden evdeki internet: modemde ya da ağda çalışan bir reklam engelleyici (Pi-hole, AdGuard, NextDNS, modemin reklam / zararlı site engelleme özelliği) Google\'ın bildirim sunucusunu (mtalk.google.com, fcm.googleapis.com) engelliyor olabilir.\n\nŞunları deneyin:\n• Telefonda Wi-Fi\'yi kapatıp mobil veriyle tekrar deneyin. Mobil veride çalışıyorsa sorun ev ağındadır; engelleyicide bu iki adrese izin verin.\n';
      if(/SamsungBrowser/.test(ua)) m+='• Samsung Internet yerine Chrome ile açın (Chrome > menü > Ana ekrana ekle / Uygulamayı yükle).\n';
      else if(/Android/.test(ua)) m+='• Telefonun Ayarlar > Bağlantılar > Diğer bağlantı ayarları > Özel DNS kısmı açıksa (ör. reklam engelleyici DNS) kapatıp deneyin.\n• Google Play Hizmetleri\'nin güncel ve açık olduğundan emin olun.\n';
      else m+='• Reklam / izleyici engelleyici eklenti ya da program varsa bu site için kapatın (Google\'ın bildirim sunucusunu engelliyor olabilir).\n• Gizli (InPrivate / Incognito) pencerede değil, normal pencerede açın.\n';
      m+='• Olmazsa sohbeti Google Chrome ya da Microsoft Edge ile açın.\n• VPN ya da şirket ağı varsa kapatıp deneyin.';
      return m;
    });
  }
  function dene(){ return api('dene',{}).then(function(r){ if(r.err) throw new Error(r.err); return r; }); }
  bil.onclick=function(){
    var d=bil.dataset.d;
    if(d==='yok'){ bilMesaj(bilNeden||'Bu tarayıcı bildirimleri desteklemiyor.'); return; }
    if(d==='engel'){ bilMesaj('Bu cihaz ya da tarayıcı bu siteye bildirim iznini kapatmış.\n\nAndroid: Ayarlar > Uygulamalar > Chrome (ya da Sohbet uygulaması) > Bildirimler > açın. Ayrıca Chrome\'da adres çubuğundaki ayar simgesi > İzinler > Bildirimler > İzin ver.\n\nSonra sayfayı yenileyin.'); return; }
    if(d==='acik' && !confirm('Bildirimler bu cihazda açık.\n\nKapatmak istiyor musunuz?')) return;
    bil.disabled=true;
    var hazir=kayit?Promise.resolve():navigator.serviceWorker.ready.then(function(r){ kayit=r; });
    hazir.then(function(){
      if(d==='acik') return kayit.pushManager.getSubscription().then(function(s){ if(!s) return; return api('abone_sil',{e:s.endpoint}).then(function(){ return s.unsubscribe(); }); });
      return Notification.requestPermission().then(function(p){
        if(p==='denied') throw new Error('Bildirim izni verilmedi. Telefonun ayarlarından bu uygulamanın (ya da Chrome\'un) bildirimlerini açıp tekrar deneyin.');
        if(p!=='granted') throw new Error('İzin sorusu cevaplanmadan kapandı. Tekrar dokunup "İzin ver"i seçin.');
        return abonelik().then(function(s){
          return api('abone',{e:s.endpoint}).then(function(r){ if(r.err){ s.unsubscribe(); throw new Error(r.err); } });
        }).then(dene).then(function(){
          bilMesaj('Bildirimler açıldı ✓\n\nBirkaç saniye içinde "Bildirimler çalışıyor" diye bir deneme bildirimi gelecek. Gelmezse telefonun Ayarlar > Bildirimler kısmında bu uygulamanın bildirimlerine izin verin.');
        });
      });
    }).catch(function(e){ var m=(e&&e.message)||String(e||'');
      if(e && (e.name==='AbortError' || /push service|retrieving push|Registration failed/i.test(m)))
        return servisYok().then(function(t){ bilMesaj('Bildirimler açılamadı.\n\n'+t+'\n\n(Tarayıcının verdiği hata: '+e.name+' – '+m+(e.ek?' / '+e.ek:'')+')'); });
      bilMesaj(/[ğüşıöçİ]/i.test(m)?m:'Bildirimler açılamadı.\n\nTarayıcının verdiği hata: '+((e&&e.name)?e.name+' – ':'')+m); })
      .then(function(){ bil.disabled=false; bilDurum(); });
  };
  bilDene.onclick=function(){ bilDene.disabled=true; dene().then(function(){ bilMesaj('Deneme bildirimi gönderildi. Birkaç saniye içinde bu cihazda görünmeli.'); })
    .catch(function(e){ bilMesaj(e.message); }).then(function(){ bilDene.disabled=false; }); };
  if(!VK){ bilNeden='Sunucu bildirim anahtarını oluşturamadı. Bu, sunucu tarafında bir ayar sorunu; bana haber verin.'; bilGoster('yok'); }
  else if(!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)){
    bilNeden=/iPhone|iPad/.test(navigator.userAgent)?'iPhone\'da bildirim almak için önce Safari\'de Paylaş > Ana Ekrana Ekle ile sohbeti ekleyin, sonra ana ekrandaki simgeden açın.':'Bu tarayıcı bildirimleri desteklemiyor. Chrome, Edge, Firefox ya da Samsung Internet kullanın.';
    bilGoster('yok'); }
  else {
    navigator.serviceWorker.register('sohbet-sw.js',{scope:'sohbet'}).then(function(){ return navigator.serviceWorker.ready; }).then(function(r){ kayit=r; return bilDurum(); })
      .catch(function(e){ bilNeden='Bildirim görevlisi kurulamadı: '+((e&&e.message)||e); bilGoster('yok'); });
    navigator.serviceWorker.addEventListener('message',function(e){ if(e.data && e.data.ac && so_kanal(e.data.ac)) ac(e.data.ac); });
  }
  function so_kanal(k){ return k==='g' || /^d:\d+-\d+$/.test(k); }
  // Çıkışta bu cihazın bildirimleri de kapansın
  document.getElementById('cikis').addEventListener('submit',function(e){
    if(!kayit) return; e.preventDefault(); var f=this;
    kayit.pushManager.getSubscription().then(function(s){ if(s) return api('abone_sil',{e:s.endpoint}).then(function(){ return s.unsubscribe(); }); })
      .catch(function(){}).then(function(){ if('clearAppBadge' in navigator) navigator.clearAppBadge().catch(function(){}); HTMLFormElement.prototype.submit.call(f); });
  });
  if(matchMedia('(min-width:761px)').matches || localStorage.getItem('so_k')) so.classList.add('acik');
  yenile();
})();
</script>
<?php endif; ?>
</body></html>
