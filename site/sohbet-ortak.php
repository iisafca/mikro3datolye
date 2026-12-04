<?php
/* Sohbet: /sohbet adresinden açılan, sitenin işiyle ilgisi olmayan, panelden ayrı, kullanıcı adı ve şifreyle girilen özel sohbet.
   Hesapları yalnızca panel açar (Özet > "Sohbet kullanıcıları"); sohbette kayıt olma yoktur.
   Kanallar: 'g' = Genel (herkes), 'd:3-7' = iki kişi arasındaki özel konuşma. sohbet.php ve admin.php kullanır.
   Bildirimler: telefona/bilgisayara Web Push ile gider. Bildirim içeriksiz gönderilir (şifreleme gerekmez); telefondaki
   sohbet-sw.js bildirimi alınca okunmamış mesajları sunucudan kendisi çeker ve gösterir. */

function so_tablolar($db){
  static $ok=false; if($ok) return; $ok=true;
  try{ $v=$db->query("SELECT v FROM settings WHERE k='sohbet_v'")->fetchColumn(); }catch(Throwable $e){ $v=false; }
  if($v==='6') return;
  $db->exec("CREATE TABLE IF NOT EXISTS settings(k VARCHAR(40) PRIMARY KEY, v VARCHAR(255) NOT NULL) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS chat_users(id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(30) NOT NULL, name VARCHAR(60) NOT NULL,
    pass VARCHAR(255) NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, seen INT NOT NULL DEFAULT 0, bakti INT NOT NULL DEFAULT 0, created INT NOT NULL DEFAULT 0, UNIQUE KEY u_username(username)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS chat_msgs(id INT AUTO_INCREMENT PRIMARY KEY, kanal VARCHAR(20) NOT NULL, user_id INT NOT NULL, body TEXT NOT NULL,
    created INT NOT NULL, INDEX k_kanal(kanal,id)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS chat_read(user_id INT NOT NULL, kanal VARCHAR(20) NOT NULL, son_id INT NOT NULL DEFAULT 0, PRIMARY KEY(user_id,kanal)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS chat_fails(id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, at INT NOT NULL, INDEX k_ip(ip)) CHARSET=utf8mb4");
  // bakti: sohbete en son ne zaman bakıyordu (o an bakan kişiye bildirim gitmez). Eski kurulumlara sonradan eklenir.
  try{ $db->exec("ALTER TABLE chat_users ADD COLUMN bakti INT NOT NULL DEFAULT 0"); }catch(Throwable $e){}
  // ek: mesaja eklenmiş resim/GIF dosyasının adı (sohbet-dosya/ içinde), boşsa düz yazı
  try{ $db->exec("ALTER TABLE chat_msgs ADD COLUMN ek VARCHAR(100) NOT NULL DEFAULT ''"); }catch(Throwable $e){}
  // Emoji tepkileri: kişi başına mesaj başına bir tepki. tv: mesajın tepkileri en son ne zaman değişti (ms), açık sayfalar buna bakıp günceller
  try{ $db->exec("ALTER TABLE chat_msgs ADD COLUMN tv BIGINT NOT NULL DEFAULT 0"); }catch(Throwable $e){}
  // yanit: yanıtlanan mesajın id'si; duz: düzenlenme zamanı; sil: silindi. yaz_k/yaz_at: kişi şu konuşmada yazıyor
  foreach(["chat_msgs ADD COLUMN yanit INT NOT NULL DEFAULT 0","chat_msgs ADD COLUMN duz INT NOT NULL DEFAULT 0","chat_msgs ADD COLUMN sil TINYINT(1) NOT NULL DEFAULT 0",
    "chat_users ADD COLUMN yaz_k VARCHAR(20) NOT NULL DEFAULT ''","chat_users ADD COLUMN yaz_at INT NOT NULL DEFAULT 0",
    "chat_msgs ADD COLUMN alinti VARCHAR(600) NOT NULL DEFAULT ''"] as $x){ try{ $db->exec("ALTER TABLE $x"); }catch(Throwable $e){} }
  $db->exec("CREATE TABLE IF NOT EXISTS chat_tepki(msg_id INT NOT NULL, user_id INT NOT NULL, e VARCHAR(32) NOT NULL, z INT NOT NULL DEFAULT 0, PRIMARY KEY(msg_id,user_id)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS chat_push(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, eh CHAR(64) NOT NULL, endpoint TEXT NOT NULL,
    created INT NOT NULL, UNIQUE KEY u_eh(eh), INDEX k_user(user_id)) CHARSET=utf8mb4");
  $db->prepare("REPLACE INTO settings(k,v) VALUES('sohbet_v','6')")->execute();
}
function so_kullanicilar($db){ so_tablolar($db); return $db->query("SELECT id,username,name,active,seen,created FROM chat_users ORDER BY active DESC, name")->fetchAll(); }
function so_kanal_dm($a,$b){ $a=(int)$a; $b=(int)$b; return 'd:'.min($a,$b).'-'.max($a,$b); }

/* ---------- Resim / GIF dosyaları ve 7 günlük silme ---------- */
const SO_GUN=7;                                   // mesajlar ve resimler bu kadar gün sonra silinir
function so_dizin(){
  $d=__DIR__.'/sohbet-dosya';
  if(!is_dir($d)){ @mkdir($d,0755); }
  if(!is_file($d.'/.htaccess')) @file_put_contents($d.'/.htaccess',"# Sohbet resimleri yalnızca sohbet.php üzerinden, giriş yapmış kişiye verilir
Require all denied
<IfModule !mod_authz_core.c>
Deny from all
</IfModule>
");
  return $d;
}
// Saatte en fazla bir kez: 7 günden eski mesajları ve resimlerini siler
function so_temizle($db,$zorla=false){
  $now=time(); $son=(int)so_ayar($db,'sohbet_temiz');
  if(!$zorla && $son>$now-3600) return;
  $db->prepare("REPLACE INTO settings(k,v) VALUES('sohbet_temiz',?)")->execute([(string)$now]);
  $sinir=$now-SO_GUN*86400; $d=so_dizin();
  $q=$db->prepare("SELECT ek FROM chat_msgs WHERE created<? AND ek<>''"); $q->execute([$sinir]);
  foreach($q->fetchAll(PDO::FETCH_COLUMN) as $e) @unlink($d.'/'.basename(explode('|',$e)[0]));
  $db->prepare("DELETE FROM chat_msgs WHERE created<?")->execute([$sinir]);
  $db->exec("DELETE FROM chat_tepki WHERE msg_id NOT IN (SELECT id FROM chat_msgs)");
  foreach(glob($d.'/*')?:[] as $f) if(preg_match('/\.(gif|jpg|png|webp)$/',$f) && filemtime($f)<$sinir-86400) @unlink($f);   // sahipsiz kalanlar
}

/* ---------- Bildirim (Web Push, VAPID) ---------- */
function so_b64u($b){ return rtrim(strtr(base64_encode($b),'+/','-_'),'='); }
function so_ayar($db,$k){ $q=$db->prepare("SELECT v FROM settings WHERE k=?"); $q->execute([$k]); return $q->fetchColumn(); }
// Sunucunun bildirim anahtarı (P-256). İlk kullanımda üretilir; settings'e 32 baytlık gizli kısım ve açık anahtar yazılır.
function so_vapid_uret($db){
  if(!function_exists('openssl_pkey_new')) return false;
  // Bazı sunucularda OpenSSL ayar dosyası bulunamaz; bilinen yerler sırayla denenir
  $o=['curve_name'=>'prime256v1','private_key_type'=>OPENSSL_KEYTYPE_EC]; $k=@openssl_pkey_new($o);
  foreach(['/etc/pki/tls/openssl.cnf','/etc/ssl/openssl.cnf','/usr/lib/ssl/openssl.cnf','/usr/local/ssl/openssl.cnf','/opt/cpanel/ea-openssl11/etc/pki/tls/openssl.cnf'] as $c)
    if(!$k && @is_file($c)) $k=@openssl_pkey_new($o+['config'=>$c]);
  if(!$k) return false;
  $e=openssl_pkey_get_details($k)['ec']; $p=fn($x)=>str_pad($x,32,"\0",STR_PAD_LEFT);
  $q=$db->prepare("REPLACE INTO settings(k,v) VALUES(?,?)");
  $q->execute(['sohbet_vapid_d',so_b64u($p($e['d']))]); $q->execute(['sohbet_vapid_pub',so_b64u("\x04".$p($e['x']).$p($e['y']))]);
  $db->exec("DELETE FROM chat_push");                 // eski anahtarla alınmış abonelikler artık geçersiz
  return true;
}
// Anahtar çiftini kendi kendine sınar: imzala, açık anahtarla doğrula. Bozuksa yenisini üretir (bir kez).
function so_vapid($db){
  static $v=null; if($v) return $v;
  $raw=fn($x)=>base64_decode(strtr($x,'-_','+/'));
  for($i=0;$i<2;$i++){
    $d=so_ayar($db,'sohbet_vapid_d'); $pub=so_ayar($db,'sohbet_vapid_pub');
    if(!$d || !$pub || strlen($raw($pub))!==65 || strlen($raw($d))!==32){ if(!so_vapid_uret($db)) return null; continue; }
    $der=hex2bin('30770201010420').$raw($d).hex2bin('a00a06082a8648ce3d030107a144034200').$raw($pub);   // SEC1 EC özel anahtar
    $pem="-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($der),64,"\n")."-----END EC PRIVATE KEY-----\n";
    $iz=substr(sha1($pub),0,12);
    if(so_ayar($db,'sohbet_vapid_ok')===$iz) return $v=['pem'=>$pem,'pub'=>$pub];
    $spki=hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$raw($pub);
    $ppem="-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki),64,"\n")."-----END PUBLIC KEY-----\n";
    if(@openssl_sign('deneme',$sig,$pem,OPENSSL_ALGO_SHA256) && @openssl_verify('deneme',$sig,$ppem,OPENSSL_ALGO_SHA256)===1){
      $db->prepare("REPLACE INTO settings(k,v) VALUES('sohbet_vapid_ok',?)")->execute([$iz]); return $v=['pem'=>$pem,'pub'=>$pub]; }
    if($i===0 && !so_vapid_uret($db)) return null;
  }
  return null;
}
// Bildirim servisine gösterilen imzalı kimlik (ES256 JWT)
function so_vapid_jwt($db,$aud){
  $v=so_vapid($db); if(!$v) return null;
  $sub='https://'.preg_replace('/[^a-z0-9.\-]/i','',(string)($_SERVER['HTTP_HOST']??'localhost'));
  $in=so_b64u('{"typ":"JWT","alg":"ES256"}').'.'.so_b64u(json_encode(['aud'=>$aud,'exp'=>time()+43200,'sub'=>$sub],JSON_UNESCAPED_SLASHES));
  if(!openssl_sign($in,$der,$v['pem'],OPENSSL_ALGO_SHA256)) return null;
  // DER (SEQUENCE{INTEGER r, INTEGER s}) -> 64 bayt r||s
  $o=2; $rs='';
  for($i=0;$i<2;$i++){ $n=ord($der[$o+1]); $rs.=str_pad(ltrim(substr($der,$o+2,$n),"\0"),32,"\0",STR_PAD_LEFT); $o+=2+$n; }
  return $in.'.'.so_b64u($rs);
}
// Yalnızca bilinen bildirim servislerine istek gider (sunucu başka adreslere yönlendirilemesin)
function so_push_adres_ok($u){
  $p=parse_url((string)$u); if(!$p || ($p['scheme']??'')!=='https' || empty($p['host'])) return false;
  return (bool)preg_match('/(^|\.)(fcm\.googleapis\.com|push\.services\.mozilla\.com|notify\.windows\.com|push\.apple\.com)$/i',$p['host']);
}
// Kanaldaki yeni mesaj için, o an sohbete bakmayan alıcıların cihazlarına bildirim gönderir
function so_push($db,$kanal,$gonderen){
  $now=time();
  if($kanal==='g') $q=$db->prepare("SELECT p.id,p.endpoint FROM chat_push p JOIN chat_users u ON u.id=p.user_id WHERE u.active=1 AND u.id<>? AND u.bakti<?");
  else{ preg_match('/^d:(\d+)-(\d+)$/',$kanal,$m); $o=(int)$m[1]===(int)$gonderen?(int)$m[2]:(int)$m[1];
    $q=$db->prepare("SELECT p.id,p.endpoint FROM chat_push p JOIN chat_users u ON u.id=p.user_id WHERE u.active=1 AND u.id=? AND u.bakti<?"); $gonderen=$o; }
  $q->execute([(int)$gonderen,$now-8]); return so_push_gonder($db,$q->fetchAll())['giden'];
}
// Verilen abonelik satırlarına bildirim sinyali yollar. Dönen: ['giden'=>başarılı sayısı, 'kod'=>[servisin cevap kodları]]
function so_push_gonder($db,$L){
  $sonuc=['giden'=>0,'kod'=>[]]; if(!$L) return $sonuc;
  $v=so_vapid($db); if(!$v){ $sonuc['kod'][]='anahtar yok'; return $sonuc; }
  if(!function_exists('curl_init')){ $sonuc['kod'][]='curl yok'; return $sonuc; }
  $mh=curl_multi_init(); $H=[]; $jwt=[];
  foreach($L as $p){
    if(!so_push_adres_ok($p['endpoint'])) continue;
    $u=parse_url($p['endpoint']); $aud='https://'.$u['host']; $jwt[$aud]=$jwt[$aud]??so_vapid_jwt($db,$aud); if(!$jwt[$aud]) continue;
    $c=curl_init($p['endpoint']);
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'',CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,
      CURLOPT_HTTPHEADER=>['TTL: 86400','Urgency: high','Content-Length: 0','Authorization: vapid t='.$jwt[$aud].', k='.$v['pub']]]);
    curl_multi_add_handle($mh,$c); $H[(int)$p['id']]=$c;
  }
  do{ $st=curl_multi_exec($mh,$run); if($run) curl_multi_select($mh,1); }while($run && $st===CURLM_OK);
  foreach($H as $id=>$c){ $code=(int)curl_getinfo($c,CURLINFO_HTTP_CODE); $sonuc['kod'][]=$code?:('bağlantı: '.curl_error($c));
    if($code===404 || $code===410) $db->prepare("DELETE FROM chat_push WHERE id=?")->execute([$id]);   // cihaz aboneliği bitmiş
    elseif($code>=200 && $code<300) $sonuc['giden']++;
    curl_multi_remove_handle($mh,$c); curl_close($c); }
  curl_multi_close($mh); return $sonuc;
}

/* ---------- Panel ---------- */
function so_post($db,$a,$P){
  if(strpos($a,'so_')!==0) return;
  so_tablolar($db); $id=(int)($_POST['uid']??0);
  if($a==='so_ekle'){
    $u=mb_strtolower($P('username')); $n=mb_substr($P('name'),0,60); $p=(string)($_POST['pass']??'');
    if(!preg_match('/^[a-z0-9._-]{3,30}$/',$u)) back('Kullanıcı adı 3-30 karakter olmalı; yalnızca küçük harf, rakam, nokta, tire ve alt çizgi kullanılabilir (Türkçe harf olmadan).');
    if($n==='') back('Görünecek adı yazın.');
    if(mb_strlen($p)<8) back('Şifre en az 8 karakter olmalı.');
    $q=$db->prepare("SELECT COUNT(*) FROM chat_users WHERE username=?"); $q->execute([$u]);
    if($q->fetchColumn()) back('"'.$u.'" kullanıcı adı zaten var.');
    $db->prepare("INSERT INTO chat_users(username,name,pass,active,seen,created) VALUES(?,?,?,1,0,?)")->execute([$u,$n,password_hash($p,PASSWORD_DEFAULT),time()]);
    back('Sohbet hesabı açıldı: '.$u.'. Kullanıcı adını ve şifreyi kişiye siz iletin.');
  }
  if($a==='so_sifre'){
    $p=(string)($_POST['pass']??''); if(mb_strlen($p)<8) back('Yeni şifre en az 8 karakter olmalı.');
    $db->prepare("UPDATE chat_users SET pass=? WHERE id=?")->execute([password_hash($p,PASSWORD_DEFAULT),$id]);
    $db->prepare("DELETE FROM chat_push WHERE user_id=?")->execute([$id]);
    back('Şifre değişti. Kişi açık olan oturumlarından çıkarıldı, yeni şifreyle girmesi gerekiyor.');
  }
  if($a==='so_durum'){
    $db->prepare("UPDATE chat_users SET active=1-active WHERE id=?")->execute([$id]);
    back('Hesap durumu değişti.');
  }
  if($a==='so_sil'){
    $db->prepare("DELETE FROM chat_users WHERE id=?")->execute([$id]);
    $db->prepare("DELETE FROM chat_read WHERE user_id=?")->execute([$id]);
    $db->prepare("DELETE FROM chat_push WHERE user_id=?")->execute([$id]);
    back('Sohbet hesabı silindi. Yazdığı mesajlar "Silinmiş kullanıcı" adıyla durur.');
  }
}
function so_panel($db,$C){
  $U=so_kullanicilar($db); $n=count($U); $now=time();
  ob_start(); ?>
<details class="add"><summary>Sohbet kullanıcıları · <?=$n?$n.' hesap':'henüz hesap yok'?></summary>
<div class="row so-box">
<p class="full hint">Sohbet <a href="/sohbet" target="_blank" rel="noopener"><b>mikro3datolye.com.tr/sohbet</b></a> adresinde, panelden ve sitenin geri kalanından ayrı açılır; sayfada sitenin adı ya da logosu geçmez. Hesapları yalnızca buradan siz açarsınız; kullanıcı adını ve şifreyi kişiye siz iletin. Kendiniz de sohbete katılacaksanız kendinize de bir hesap açın. Mesajlar, GIF'ler ve fotoğraflar <?=SO_GUN?> gün sonra kendiliğinden silinir.</p>
<?php foreach($U as $u): $on=$u['seen']>$now-70; ?>
<div class="full so-u<?=$u['active']?'':' so-pasif'?>">
  <span><b><?=h($u['name'])?></b> <span class="hint">@<?=h($u['username'])?> · <?=$u['active']?($on?'şu an çevrim içi':($u['seen']?'son görülme '.date('d.m.Y H:i',(int)$u['seen']):'henüz girmedi')):'kapalı'?></span></span>
  <form method="post" class="so-f"><?=$C?><input type="hidden" name="a" value="so_sifre"><input type="hidden" name="uid" value="<?=$u['id']?>"><input name="pass" type="text" minlength="8" autocomplete="off" placeholder="Yeni şifre" aria-label="<?=h($u['name'])?> için yeni şifre" required><button class="alt">Şifreyi değiştir</button></form>
  <form method="post" class="so-f"><?=$C?><input type="hidden" name="uid" value="<?=$u['id']?>"><button class="alt" name="a" value="so_durum"><?=$u['active']?'Kapat':'Aç'?></button><button class="alt" name="a" value="so_sil" onclick="return confirm('<?=h($u['name'])?> hesabı silinsin mi?')">Sil</button></form>
</div>
<?php endforeach; ?>
</div>
<form method="post" class="row"><?=$C?><input type="hidden" name="a" value="so_ekle">
<label class="lbl">Görünecek ad<input name="name" maxlength="60" required placeholder="Ayşe"></label>
<label class="lbl">Kullanıcı adı<input name="username" maxlength="30" pattern="[a-z0-9._\-]{3,30}" required autocomplete="off" autocapitalize="none" placeholder="ayse"></label>
<label class="lbl">Şifre (en az 8 karakter)<input name="pass" type="text" minlength="8" required autocomplete="off" id="soPass"></label>
<button>Hesap aç</button><button type="button" class="alt" onclick="var a='abcdefghjkmnpqrstuvwxyz23456789',s='',r=crypto.getRandomValues(new Uint32Array(10));for(var i=0;i<10;i++)s+=a[r[i]%a.length];document.getElementById('soPass').value=s">Şifre üret</button>
<p class="full hint">Kapatılan hesap sohbete giremez, geri açılabilir. Şifre değişince kişi tüm cihazlarda çıkış yapmış olur.</p>
</form>
<style>.so-box{display:block}.so-u{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;padding:10px 0;border-top:1px solid var(--line)}.so-u>span{flex:1 1 220px}.so-f{display:flex;gap:6px;flex-wrap:wrap;margin:0}.so-f input{width:150px}.so-pasif>span{opacity:.55}</style>
</details>
<?php return ob_get_clean();
}
