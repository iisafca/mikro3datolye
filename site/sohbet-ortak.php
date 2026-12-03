<?php
/* Sohbet: /sohbet adresinden açılan, sitenin işiyle ilgisi olmayan, panelden ayrı, kullanıcı adı ve şifreyle girilen özel sohbet.
   Hesapları yalnızca panel açar (Özet > "Sohbet kullanıcıları"); sohbette kayıt olma yoktur.
   Kanallar: 'g' = Genel (herkes), 'd:3-7' = iki kişi arasındaki özel konuşma. sohbet.php ve admin.php kullanır. */

function so_tablolar($db){
  static $ok=false; if($ok) return; $ok=true;
  try{ $v=$db->query("SELECT v FROM settings WHERE k='sohbet_v'")->fetchColumn(); }catch(Throwable $e){ $v=false; }
  if($v==='1') return;
  $db->exec("CREATE TABLE IF NOT EXISTS settings(k VARCHAR(40) PRIMARY KEY, v VARCHAR(255) NOT NULL) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS chat_users(id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(30) NOT NULL, name VARCHAR(60) NOT NULL,
    pass VARCHAR(255) NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, seen INT NOT NULL DEFAULT 0, created INT NOT NULL DEFAULT 0, UNIQUE KEY u_username(username)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS chat_msgs(id INT AUTO_INCREMENT PRIMARY KEY, kanal VARCHAR(20) NOT NULL, user_id INT NOT NULL, body TEXT NOT NULL,
    created INT NOT NULL, INDEX k_kanal(kanal,id)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS chat_read(user_id INT NOT NULL, kanal VARCHAR(20) NOT NULL, son_id INT NOT NULL DEFAULT 0, PRIMARY KEY(user_id,kanal)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS chat_fails(id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, at INT NOT NULL, INDEX k_ip(ip)) CHARSET=utf8mb4");
  $db->prepare("REPLACE INTO settings(k,v) VALUES('sohbet_v','1')")->execute();
}
function so_kullanicilar($db){ so_tablolar($db); return $db->query("SELECT id,username,name,active,seen,created FROM chat_users ORDER BY active DESC, name")->fetchAll(); }
function so_kanal_dm($a,$b){ $a=(int)$a; $b=(int)$b; return 'd:'.min($a,$b).'-'.max($a,$b); }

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
    back('Şifre değişti. Kişi açık olan oturumlarından çıkarıldı, yeni şifreyle girmesi gerekiyor.');
  }
  if($a==='so_durum'){
    $db->prepare("UPDATE chat_users SET active=1-active WHERE id=?")->execute([$id]);
    back('Hesap durumu değişti.');
  }
  if($a==='so_sil'){
    $db->prepare("DELETE FROM chat_users WHERE id=?")->execute([$id]);
    $db->prepare("DELETE FROM chat_read WHERE user_id=?")->execute([$id]);
    back('Sohbet hesabı silindi. Yazdığı mesajlar "Silinmiş kullanıcı" adıyla durur.');
  }
}
function so_panel($db,$C){
  $U=so_kullanicilar($db); $n=count($U); $now=time();
  ob_start(); ?>
<details class="add"><summary>Sohbet kullanıcıları · <?=$n?$n.' hesap':'henüz hesap yok'?></summary>
<div class="row so-box">
<p class="full hint">Sohbet <a href="/sohbet" target="_blank" rel="noopener"><b>mikro3datolye.com.tr/sohbet</b></a> adresinde, panelden ve sitenin geri kalanından ayrı açılır; sayfada sitenin adı ya da logosu geçmez. Hesapları yalnızca buradan siz açarsınız; kullanıcı adını ve şifreyi kişiye siz iletin. Kendiniz de sohbete katılacaksanız kendinize de bir hesap açın.</p>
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
