<?php require 'config.php'; require 'sohbet-ortak.php';
/* Sohbet (/sohbet): sitenin işiyle ilgisi olmayan, ayrı kullanılan özel sohbet. Panelden ayrıdır: kendi oturumu (m3d_c çerezi) ve kendi hesapları vardır; hesapları panel açar.
   Mesajlar birkaç saniyede bir yenilenir (sunucuda sürekli açık bağlantı gerektirmez). */
date_default_timezone_set('Europe/Istanbul');
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
so_tablolar($db);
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

/* ---------- API ---------- */
if(isset($_GET['api'])){
  if(!$ben) so_json(['cikis'=>1]);
  $me=(int)$ben['id']; $now=time();
  if($ben['seen']<$now-20) $db->prepare("UPDATE chat_users SET seen=? WHERE id=?")->execute([$now,$me]);
  $ad=fn()=>$db->query("SELECT id,name FROM chat_users")->fetchAll(PDO::FETCH_KEY_PAIR);
  $bicim=function($rows) use($ad){ $A=$ad(); return array_map(fn($r)=>['id'=>(int)$r['id'],'u'=>(int)$r['user_id'],'ad'=>$A[$r['user_id']]??'Silinmiş kullanıcı','t'=>$r['body'],'z'=>(int)$r['created']],$rows); };
  $api=$_GET['api'];
  if($api==='gonder'){
    $in=json_decode((string)file_get_contents('php://input'),true)?:[];
    if(!hash_equals($_SESSION['csrf'],(string)($in['csrf']??''))) so_json(['err'=>'Oturum yenilendi, sayfayı yenileyin.']);
    $k=(string)($in['k']??''); $t=trim(str_replace("\r",'',(string)($in['t']??'')));
    if(!so_kanal_ok($k,$me)) so_json(['err'=>'Geçersiz konuşma.']);
    if($k!=='g'){ preg_match('/^d:(\d+)-(\d+)$/',$k,$m); $o=(int)$m[1]===$me?$m[2]:$m[1]; if(!so_kul($db,$o)) so_json(['err'=>'Bu kişinin hesabı kapalı.']); }
    if($t==='') so_json(['err'=>'Boş mesaj gönderilemez.']);
    if(mb_strlen($t)>4000) so_json(['err'=>'Mesaj en fazla 4000 karakter olabilir.']);
    $db->prepare("INSERT INTO chat_msgs(kanal,user_id,body,created) VALUES(?,?,?,?)")->execute([$k,$me,$t,$now]);
    so_json(['ok'=>1,'id'=>(int)$db->lastInsertId()]);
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
  if($r){ $mx=(int)end($r)['id'];
    $db->prepare("DELETE FROM chat_read WHERE user_id=? AND kanal=?")->execute([$me,$k]);
    $db->prepare("INSERT INTO chat_read(user_id,kanal,son_id) VALUES(?,?,?)")->execute([$me,$k,$mx]); }
  $q=$db->prepare("SELECT m.kanal, COUNT(*) n FROM chat_msgs m LEFT JOIN chat_read r ON r.user_id=? AND r.kanal=m.kanal
    WHERE (m.kanal='g' OR m.kanal LIKE ? OR m.kanal LIKE ?) AND m.user_id<>? AND m.id>COALESCE(r.son_id,0) GROUP BY m.kanal");
  $q->execute([$me,"d:$me-%","d:%-$me",$me]); $ok=[];
  foreach($q->fetchAll() as $x) if($x['kanal']!==$k && so_kanal_ok($x['kanal'],$me)) $ok[$x['kanal']]=(int)$x['n'];
  $kisi=[];
  foreach($db->query("SELECT id,name,seen FROM chat_users WHERE active=1 ORDER BY name")->fetchAll() as $u){ if((int)$u['id']===$me) continue;
    $kk=so_kanal_dm($me,$u['id']); $kisi[]=['k'=>$kk,'ad'=>$u['name'],'on'=>$u['seen']>$now-70,'n'=>$ok[$kk]??0]; }
  so_json(['k'=>$k,'m'=>$bicim($r),'dahaVar'=>$dahaVar,'genel'=>$ok['g']??0,'kisi'=>$kisi]);
}
$C=h($_SESSION['csrf']);
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex, nofollow">
<title>Sohbet</title><link rel="stylesheet" href="style.css?v=12"><meta name="theme-color" content="#1b1931">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%233b2f6b'/%3E%3Cpath d='M8 10h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-9l-5 4v-4H8a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2z' fill='%23ffc531'/%3E%3C/svg%3E">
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
.so-ana{display:flex;flex-direction:column;min-height:0;min-width:0}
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
.so-yaz textarea{resize:none;height:44px;max-height:160px;line-height:1.4}
.so-hata{color:var(--warn);font-size:.85rem;padding:0 16px}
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
<div class="so" id="so" data-me="<?=(int)$ben['id']?>" data-c="<?=$C?>">
<header class="so-ust"><h1>Sohbet</h1><span class="ben"><?=h($ben['name'])?></span>
<form method="post"><input type="hidden" name="csrf" value="<?=$C?>"><button class="alt" name="cik" value="1">Çıkış</button></form></header>
<nav class="so-yan" id="yan" aria-label="Konuşmalar"></nav>
<section class="so-ana" aria-live="polite">
<div class="so-bas"><button class="alt so-geri" id="geri" type="button" aria-label="Konuşmalara dön">←</button><span id="baslik">Genel</span></div>
<div class="so-liste" id="liste"></div>
<p class="so-hata" id="hata" hidden></p>
<form class="so-yaz" id="yaz"><textarea id="metin" rows="1" maxlength="4000" placeholder="Mesaj yazın… (Enter gönderir, Shift+Enter alt satır)" aria-label="Mesaj"></textarea><button>Gönder</button></form>
</section></div>
<script>
(function(){
  var so=document.getElementById('so'), ME=+so.dataset.me, CS=so.dataset.c;
  var yan=document.getElementById('yan'), liste=document.getElementById('liste'), metin=document.getElementById('metin'), hata=document.getElementById('hata'), baslik=document.getElementById('baslik');
  var K=localStorage.getItem('so_k')||'g', son=0, ilk=0, sira=0, zam=null, kisiler=[], genel=0, sonGun='';
  var GUN=['Pazar','Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi'];
  function el(t,c,x){ var e=document.createElement(t); if(c) e.className=c; if(x!=null) e.textContent=x; return e; }
  function gunAd(d){ var b=new Date(); b.setHours(0,0,0,0); var f=Math.round((b-new Date(d.getFullYear(),d.getMonth(),d.getDate()))/864e5);
    return f===0?'Bugün':f===1?'Dün':f<7?GUN[d.getDay()]:d.toLocaleDateString('tr-TR',{day:'numeric',month:'long',year:'numeric'}); }
  function linkli(p,t){ var r=/(https?:\/\/[^\s<]+)/g, i=0, m;
    while((m=r.exec(t))){ if(m.index>i) p.appendChild(document.createTextNode(t.slice(i,m.index)));
      var a=el('a',null,m[1]); a.href=m[1]; a.target='_blank'; a.rel='noopener noreferrer'; p.appendChild(a); i=m.index+m[1].length; }
    if(i<t.length) p.appendChild(document.createTextNode(t.slice(i))); }
  function mesaj(m,once){
    var d=new Date(m.z*1000), g=d.toDateString(), frag=document.createDocumentFragment();
    if(!once && g!==sonGun){ frag.appendChild(el('div','so-gun',gunAd(d))); sonGun=g; }
    var b=el('div','m'+(m.u===ME?' ben':''));
    if(m.u!==ME && K==='g') b.appendChild(el('div','kim',m.ad));
    var t=el('div','t'); linkli(t,m.t); b.appendChild(t);
    b.appendChild(el('time',null,d.toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'})));
    frag.appendChild(b); return frag;
  }
  function yanCiz(){
    yan.textContent='';
    function bt(k,ad,n,on){ var b=el('button'); b.type='button'; b.dataset.k=k; if(k===K) b.setAttribute('aria-current','true');
      if(on!=null){ var s=el('span','nokta'+(on?' on':'')); s.title=on?'Çevrim içi':'Çevrim dışı'; b.appendChild(s); }
      b.appendChild(el('span','ad',ad)); if(n) b.appendChild(el('span','say',n>99?'99+':n)); b.onclick=function(){ ac(k); }; yan.appendChild(b); }
    bt('g','# Genel',genel,null);
    yan.appendChild(el('div','bas','Kişiler'));
    if(!kisiler.length) yan.appendChild(el('p','hint','Henüz başka kişi yok.'));
    kisiler.forEach(function(p){ bt(p.k,p.ad,p.n,p.on); });
    var top=genel+kisiler.reduce(function(a,p){ return a+p.n; },0);
    document.title=(top?'('+top+') ':'')+'Sohbet';
  }
  function adBul(k){ if(k==='g') return 'Genel'; for(var i=0;i<kisiler.length;i++) if(kisiler[i].k===k) return kisiler[i].ad; return 'Konuşma'; }
  function ac(k){ K=k; localStorage.setItem('so_k',k); son=0; ilk=0; sonGun=''; sira++; liste.textContent=''; baslik.textContent=adBul(k); so.classList.add('acik'); yanCiz(); yenile(); metin.focus(); }
  function altta(){ return liste.scrollHeight-liste.scrollTop-liste.clientHeight<80; }
  function eskiDugme(){ var b=el('button','alt so-eski','Daha eski mesajlar'); b.type='button';
    b.onclick=function(){ var s=sira; fetch('sohbet?api=eski&k='+encodeURIComponent(K)+'&once='+ilk,{credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(d){
      if(s!==sira) return; b.remove(); var h=liste.scrollHeight, f=document.createDocumentFragment(); if(d.dahaVar) f.appendChild(eskiDugme());
      d.m.forEach(function(m){ f.appendChild(mesaj(m,true)); }); if(d.m.length) ilk=d.m[0].id; liste.insertBefore(f,liste.firstChild); liste.scrollTop+=liste.scrollHeight-h; }); };
    return b; }
  function yenile(){
    clearTimeout(zam); var s=sira;
    fetch('sohbet?api=yenile&k='+encodeURIComponent(K)+'&son='+son,{credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(d){
      if(d.cikis){ location.reload(); return; }
      if(s!==sira) return;
      kisiler=d.kisi; genel=d.genel;
      if(d.k!==K){ K=d.k; }
      baslik.textContent=adBul(K);
      var alt=altta()||son===0;
      if(son===0){ liste.textContent=''; if(d.dahaVar) liste.appendChild(eskiDugme()); if(!d.m.length) liste.appendChild(el('p','so-bos',K==='g'?'Genel sohbette henüz mesaj yok. İlk mesajı siz yazın.':'Henüz mesaj yok. İlk mesajı siz yazın.')); }
      else if(d.m.length){ var bos=liste.querySelector('.so-bos'); if(bos) bos.remove(); }
      d.m.forEach(function(m){ if(m.id>son){ liste.appendChild(mesaj(m)); son=m.id; if(!ilk) ilk=m.id; } });
      if(alt) liste.scrollTop=liste.scrollHeight;
      yanCiz(); hata.hidden=true;
    }).catch(function(){ hata.textContent='Bağlantı kurulamadı, yeniden deneniyor…'; hata.hidden=false; })
      .then(function(){ if(s===sira) zam=setTimeout(yenile,document.hidden?15000:3000); });
  }
  document.getElementById('yaz').onsubmit=function(e){
    e.preventDefault(); var t=metin.value.trim(); if(!t) return;
    var btn=this.querySelector('button'); btn.disabled=true;
    fetch('sohbet?api=gonder',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({k:K,t:t,csrf:CS})})
      .then(function(r){ return r.json(); }).then(function(d){
        if(d.err){ hata.textContent=d.err; hata.hidden=false; return; }
        metin.value=''; metin.style.height=''; yenile(); liste.scrollTop=liste.scrollHeight;
      }).catch(function(){ hata.textContent='Mesaj gönderilemedi, tekrar deneyin.'; hata.hidden=false; })
      .then(function(){ btn.disabled=false; metin.focus(); });
  };
  metin.addEventListener('keydown',function(e){ if(e.key==='Enter' && !e.shiftKey && !e.isComposing && matchMedia('(hover:hover)').matches){ e.preventDefault(); document.getElementById('yaz').requestSubmit(); } });
  metin.addEventListener('input',function(){ metin.style.height=''; metin.style.height=Math.min(160,metin.scrollHeight)+'px'; });
  if(!matchMedia('(hover:hover)').matches) metin.placeholder='Mesaj yazın…';
  document.getElementById('geri').onclick=function(){ so.classList.remove('acik'); };
  document.addEventListener('visibilitychange',function(){ if(!document.hidden) yenile(); });
  if(matchMedia('(min-width:761px)').matches || localStorage.getItem('so_k')) so.classList.add('acik');
  yenile();
})();
</script>
<?php endif; ?>
</body></html>
