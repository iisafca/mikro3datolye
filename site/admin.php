<?php require 'config.php'; require 'urun-ortak.php'; require 'panel-ek.php'; require 'panel-yazi.php'; require 'panel-link.php'; require 'panel-shopier.php'; require 'panel-vitrin.php'; require 'ozelgun.php'; require 'sohbet-ortak.php'; require 'panel-ofis.php';
panel_session();
/* Mikro 3D Atölye yönetim paneli: stok, baskılar, satışlar, ürünler. */

/* Hata yakalama: bir hata olursa sunucunun boş "502" sayfası yerine hata (giriş yapmış kişiye) ekranda yazılır
   ve public_html dışındaki panel-hata.log dosyasına kaydedilir. */
function panel_err($m){
  @file_put_contents(dirname(__DIR__).'/panel-hata.log', date('Y-m-d H:i:s').' '.$_SERVER['REQUEST_METHOD'].' '.($_SERVER['REQUEST_URI']??'').' | '.$m."\n", FILE_APPEND);
  if(!headers_sent()){ http_response_code(200); header('Content-Type: text/html; charset=utf-8'); }
  echo '<div style="margin:24px auto;max-width:720px;padding:16px 20px;border-radius:10px;background:#fde8e8;color:#5a0d0d;font:15px/1.5 system-ui,sans-serif">'
    .'<b>Panelde bir hata oluştu.</b><br>'.(!empty($_SESSION['ok']) ? h($m) : 'Lütfen sayfayı yenileyin.')
    .'<br><a href="admin.php" style="color:inherit">Panele dön</a></div>';
}
set_exception_handler(function($e){ panel_err(get_class($e).': '.$e->getMessage().' @'.basename($e->getFile()).':'.$e->getLine()); });
register_shutdown_function(function(){ $e=error_get_last();
  if($e && in_array($e['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR],true)) panel_err($e['message'].' @'.basename($e['file']).':'.$e['line']); });
date_default_timezone_set('Europe/Istanbul');
header('X-Robots-Tag: noindex');
if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(16));
$msg=$_SESSION['flash']??''; unset($_SESSION['flash']);

const STATUS=['ok'=>'Başarılı','fire'=>'Hatalı / fire','test'=>'Deneme'];
const CHANNELS=['Tanıdık','Shopier','Dolap','Instagram','WhatsApp','Elden','Diğer'];
const SSTAT=['hazirlaniyor'=>'Hazırlanıyor','kargoda'=>'Kargoda','teslim'=>'Teslim edildi'];
const AYLAR=['','Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];

$t=$_GET['t']??'o'; if(!in_array($t,['o','m','r','b','s','g','p','d','y','l','v'],true)) $t='o';
$ay=$_GET['ay']??date('Y-m'); if($ay!=='hepsi' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$ay)) $ay=date('Y-m');

/* "Bu cihazda açık kalsın": imzalı çerez. Şifre değişirse tüm cihazlardaki çerezler geçersiz olur. */
const KEEP_DAYS=60;
function keepTok($exp){ global $env; return $exp.'.'.hash_hmac('sha256','m3d-admin|'.$exp,(string)$env['ADMIN_PASS']); }
function keepSet($exp){ setcookie('m3d_keep',$exp?keepTok($exp):'',['expires'=>$exp?:1,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']); }
if(empty($_SESSION['ok']) && !empty($env['ADMIN_PASS']) && !empty($_COOKIE['m3d_keep'])){
  $kc=(string)$_COOKIE['m3d_keep']; $ke=explode('.',$kc,2)[0];
  if(ctype_digit($ke) && (int)$ke>time() && hash_equals(keepTok((int)$ke),$kc)){ session_regenerate_id(true); $_SESSION['ok']=1; }
  else keepSet(0);
}

if(isset($_POST['login'])){
  if(ek_blocked($db)){ $msg='Çok fazla hatalı deneme yapıldı. 15 dakika sonra tekrar deneyin.'; }
  elseif(!empty($env['ADMIN_PASS']) && hash_equals($env['ADMIN_PASS'],(string)$_POST['pass'])){
    session_regenerate_id(true); $_SESSION['ok']=1; if(!empty($_POST['keep'])) keepSet(time()+KEEP_DAYS*86400);
    ek_login_ok($db); header('Location: admin.php'); exit; }
  else{ ek_login_fail($db); $msg='Şifre hatalı.'; usleep(600000); }
}
if(isset($_GET['out'])){ keepSet(0); session_destroy(); header('Location: admin.php'); exit; }

/* ---------- Yardımcılar ---------- */
// "1.250,50" ya da "1250.5" gibi girişleri sayıya çevirir.
function num($v){ $v=trim((string)$v); if($v==='') return 0.0; if(strpos($v,',')!==false){ $v=str_replace(['.',' '],'',$v); $v=str_replace(',','.',$v); } return (float)$v; }
// Sayıyı gereksiz sıfırlar olmadan Türkçe biçimde yazar: 1.250,5
function q($n){ return rtrim(rtrim(number_format((float)$n,2,',','.'),'0'),','); }
function day($d){ return $d ? date('d.m.Y',strtotime($d)) : ''; }
function dt($v){ $v=trim((string)$v); return preg_match('/^\d{4}-\d{2}-\d{2}$/',$v) ? $v : date('Y-m-d'); }
function hexok($v){ $v=trim((string)$v); return preg_match('/^#[0-9a-fA-F]{6}$/',$v) ? strtolower($v) : '#9aa3ab'; }
function ucost($m){ return (float)$m['pack_size']>0 ? (float)$m['pack_price']/(float)$m['pack_size'] : 0.0; }
function ulabel($m){ $u=ucost($m); if($u<=0) return '—'; return $m['unit']==='g' ? tl($u*1000).'/kg' : tl($u).'/'.h($m['unit']); }
/* ---------- Tam maliyet ----------
   Kalemler: malzeme + elektrik + makine (amortisman + bakım, baskı saatine göre) + işçilik (dakikaya göre) + fire payı + diğer.
   Oranlar panelde "Maliyet ayarları"ndan girilir; boş bırakılan kalem hesaba katılmaz. Baskılara kayıt anındaki değerler yazılır. */
const PSUM='material_cost+power_cost+machine_cost+labor_cost+risk_cost+extra_cost';
function kcfg(){ global $S; $g=fn($k)=>max(0,num($S[$k]??0)); $life=$g('printer_life');
  return ['watt'=>$g('printer_watt'),'kwh'=>$g('kwh_price'),'amort'=>$life>0?$g('printer_price')/$life:0,'maint'=>$g('maint_hour'),'labor'=>$g('labor_rate'),'fail'=>min(50,$g('fail_pct'))]; }
// Fire payı: baskıların %f'si çöpe gidiyorsa sağlam her ürün, çöpe gidenin maliyetini de taşır: maliyet × f / (1 − f)
function kost($mat,$h,$lmin,$ex){ $k=kcfg();
  $pow=$h*$k['watt']/1000*$k['kwh']; $mach=$h*($k['amort']+$k['maint']); $lab=$lmin/60*$k['labor'];
  $risk=($mat+$pow+$mach)*$k['fail']/(100-$k['fail']);
  return ['mat'=>$mat,'pow'=>$pow,'mach'=>$mach,'lab'=>$lab,'risk'=>$risk,'extra'=>$ex,'hours'=>$h,'lmin'=>$lmin,'total'=>$mat+$pow+$mach+$lab+$risk+$ex]; }
// Formların anlık hesap için kullandığı oranlar
function kattr(){ $k=kcfg(); return ' data-watt="'.$k['watt'].'" data-kwh="'.$k['kwh'].'" data-mh="'.round($k['amort']+$k['maint'],4).'" data-lr="'.$k['labor'].'" data-fp="'.$k['fail'].'"'; }
function ptot($p){ $t=0; foreach(['material_cost','power_cost','machine_cost','labor_cost','risk_cost','extra_cost'] as $c) $t+=(float)($p[$c]??0); return $t; }
function pcost($p){ return ptot($p)/max(1,(int)$p['qty']); }
function sw($hex){ return '<span class="sw" style="--c:'.h($hex?:'#9aa3ab').'"></span>'; }
function back($m=''){ global $t,$ay; if($m!=='') $_SESSION['flash']=$m; header('Location: admin.php?t='.$t.($ay!==date('Y-m')?'&ay='.$ay:'')); exit; }
function per($col){ global $ay; if($ay==='hepsi') return ['1=1',[]]; $f=$ay.'-01'; return ["$col BETWEEN ? AND ?",[$f,date('Y-m-t',strtotime($f))]]; }
function plabel(){ global $ay; if($ay==='hepsi') return 'Tüm zamanlar'; [$y,$m]=explode('-',$ay); return AYLAR[(int)$m].' '.$y; }
function saveImg($f,$max=1000){
  if(!$f||$f['error']!==0)return null; $i=@getimagesize($f['tmp_name']);
  if(!$i||!in_array($i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP]))return null;
  $s=match($i[2]){IMAGETYPE_JPEG=>imagecreatefromjpeg($f['tmp_name']),IMAGETYPE_PNG=>imagecreatefrompng($f['tmp_name']),default=>imagecreatefromwebp($f['tmp_name'])};
  $k=min(1,$max/max($i[0],$i[1])); $d=imagescale($s,max(1,(int)($i[0]*$k)),max(1,(int)($i[1]*$k)));
  if(!is_dir(__DIR__.'/uploads'))mkdir(__DIR__.'/uploads',0755); $n=bin2hex(random_bytes(8)).'.webp'; imagewebp($d,__DIR__.'/uploads/'.$n,80); return $n;}
/* Fotoğrafı linkten alır (örn. Shopier ürün fotoğrafı): sunucu indirir, saveImg ile küçültüp kaydeder. */
/* Adres https ise ve iç ağa gitmiyorsa [host, port, ip] döner; değilse null. */
function urlHost($url){
  $u=parse_url((string)$url); if(!is_array($u)||($u['scheme']??'')!=='https'||empty($u['host'])) return null;
  $ips=gethostbynamel($u['host']); if(!$ips) return null;
  foreach($ips as $ip) if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)) return null;   // iç ağ adreslerine istek yapılmaz
  return [$u['host'],(int)($u['port']??443),$ips[0]];
}
/* Dış bir https adresinden en fazla $max bayt indirir; iç ağ adreslerine ve yönlendirmeyle oraya gitmeye izin vermez. */
function urlGet($url,$max=10485760){
  $url=trim((string)$url); if($url===''||!urlHost($url)) return null;
  $data=false; $cur=$url; $GLOBALS['urlget_code']=0;
  if(function_exists('curl_init')){
    for($hop=0;$hop<4;$hop++){   // yönlendirmeler elle izlenir; her adımda adres yeniden denetlenir
      $hp=urlHost($cur); if(!$hp){ $data=false; break; }
      $c=curl_init($cur);
      curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>20,CURLOPT_MAXFILESIZE=>$max,CURLOPT_USERAGENT=>'Mozilla/5.0 (Mikro3D panel)',CURLOPT_RESOLVE=>[$hp[0].':'.$hp[1].':'.$hp[2]]]);
      if(defined('CURLPROTO_HTTPS')) curl_setopt($c,CURLOPT_PROTOCOLS,CURLPROTO_HTTPS);
      $data=curl_exec($c); $code=(int)curl_getinfo($c,CURLINFO_HTTP_CODE); $nx=(string)curl_getinfo($c,CURLINFO_REDIRECT_URL); unset($c);
      if($code>=300 && $code<400 && $nx!==''){ $cur=$nx; $data=false; continue; }
      $GLOBALS['urlget_code']=$code;
      if($code!==200) $data=false;
      break;
    }
  } elseif(ini_get('allow_url_fopen')){
    $data=@file_get_contents($url,false,stream_context_create(['http'=>['timeout'=>20,'follow_location'=>0,'user_agent'=>'Mozilla/5.0 (Mikro3D panel)']]),0,$max+1);
  }
  if(!is_string($data)||$data===''||strlen($data)>$max) return null;
  return $data;
}
function urlImg($url){
  $data=urlGet($url); if($data===null) return null;
  $tmp=tempnam(sys_get_temp_dir(),'m3d'); file_put_contents($tmp,$data);
  $n=saveImg(['error'=>0,'tmp_name'=>$tmp]); @unlink($tmp); return $n;
}

/* Shopier ürün sayfasından ad, fiyat, açıklama ve fotoğrafları okur (herkese açık sayfa; hesap gerekmez). */
function shopierRead($url){
  $url=trim((string)$url);
  if(!preg_match('#^(?:https?://)?(?:www\.)?shopier\.com/(?:([A-Za-z0-9_.-]+)/)?([0-9]{4,})#',$url,$m)) return 'Bu bir Shopier ürün linki değil. Örnek: https://www.shopier.com/mikro3datolye/53522681';
  $link='https://www.shopier.com/'.($m[1]!==''?$m[1].'/':'').$m[2];
  $html=urlGet($link,3145728); if($html===null) return 'Shopier sayfası açılamadı. Linki kontrol edip tekrar deneyin.';
  $meta=function($p) use($html){ return preg_match('#<meta[^>]+property="'.preg_quote($p,'#').'"[^>]+content="([^"]*)"#u',$html,$x)?html_entity_decode($x[1],ENT_QUOTES|ENT_HTML5,'UTF-8'):''; };
  $name=trim($meta('og:title')); if($name===''||$meta('og:type')!=='product') return 'Sayfada ürün bulunamadı. Ürün yayından kaldırılmış olabilir.';
  $desc='';
  if(preg_match('#class="[^"]*shopier-store--product-detail-description[^"]*">(.*?)</div>#su',$html,$x)){
    $desc=preg_replace('#<br\s*/?>#i',"\n",$x[1]); $desc=html_entity_decode(strip_tags($desc),ENT_QUOTES|ENT_HTML5,'UTF-8');
    $desc=preg_replace("/[ \t]+\n/","\n",$desc); $desc=trim(preg_replace("/\n{3,}/","\n\n",$desc));
  }
  if($desc==='') $desc=trim($meta('og:description'));
  preg_match_all('#https://cdn\.shopier\.app/pictures_large/[A-Za-z0-9_.-]+\.(?:jpe?g|png|webp)#i',$html,$im);
  $imgs=array_values(array_unique(array_merge(array_filter([$meta('og:image')]),$im[0])));
  return ['name'=>mb_substr($name,0,150),'price'=>$meta('product:price:amount'),'description'=>$desc,'images'=>array_slice($imgs,0,8),'url'=>$link];
}

/* Yeni tablolar ve sütunlar yoksa oluşturur. Var olan veriye dokunmaz. */
function migrate($db){
  $db->exec("CREATE TABLE IF NOT EXISTS settings(k VARCHAR(40) PRIMARY KEY, v VARCHAR(255) NOT NULL) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS prints(
    id INT AUTO_INCREMENT PRIMARY KEY, printed_on DATE NOT NULL, title VARCHAR(150) NOT NULL, qty INT NOT NULL DEFAULT 1,
    hours DECIMAL(6,2) NOT NULL DEFAULT 0, material_cost DECIMAL(10,2) NOT NULL DEFAULT 0, power_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
    extra_cost DECIMAL(10,2) NOT NULL DEFAULT 0, sale_price DECIMAL(10,2) NOT NULL DEFAULT 0, status VARCHAR(20) NOT NULL DEFAULT 'ok',
    deducted TINYINT(1) NOT NULL DEFAULT 0, notes TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(printed_on)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS print_materials(
    id INT AUTO_INCREMENT PRIMARY KEY, print_id INT NOT NULL, material_id INT NULL, name VARCHAR(150) NOT NULL, color VARCHAR(60),
    hex VARCHAR(7), unit VARCHAR(20) NOT NULL DEFAULT 'g', amount DECIMAL(12,2) NOT NULL DEFAULT 0, cost DECIMAL(10,2) NOT NULL DEFAULT 0,
    INDEX(print_id)) CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS sales(
    id INT AUTO_INCREMENT PRIMARY KEY, sold_on DATE NOT NULL, print_id INT NULL, title VARCHAR(150) NOT NULL, qty INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0, unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0, fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    shipping DECIMAL(10,2) NOT NULL DEFAULT 0, channel VARCHAR(30) NOT NULL DEFAULT 'Diğer', customer VARCHAR(120), notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(sold_on), INDEX(print_id)) CHARSET=utf8mb4");
  $cols=$db->query("SHOW COLUMNS FROM materials")->fetchAll(PDO::FETCH_COLUMN);
  foreach(['pack_price'=>"DECIMAL(10,2) NOT NULL DEFAULT 0",'pack_size'=>"DECIMAL(12,2) NOT NULL DEFAULT 1000",'hex'=>"VARCHAR(7) NULL"] as $c=>$def)
    if(!in_array($c,$cols,true)) $db->exec("ALTER TABLE materials ADD COLUMN $c $def");
  // Ürünlere isteğe bağlı Google başlığı (ürün sayfasının <title> etiketi; boşsa ürün adı kullanılır)
  if(!in_array('seo_title',$db->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN),true))
    $db->exec("ALTER TABLE products ADD COLUMN seo_title VARCHAR(70) NULL");
  // Ürün sayfasında isim önizleme kutusu (isim yazılan ürünler için)
  if(!in_array('name_preview',$db->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN),true)){
    $db->exec("ALTER TABLE products ADD COLUMN name_preview TINYINT(1) NOT NULL DEFAULT 0");
    $db->exec("UPDATE products SET name_preview=1 WHERE name LIKE '%isimlik%' OR name LIKE '%İsimlik%' OR name LIKE '%ISIMLIK%'");
  }
  // Satışlara sipariş durumu. Notunda "Hazırlanıyor" yazan eski kayıtlar bu alana taşınır.
  if(!in_array('status',$db->query("SHOW COLUMNS FROM sales")->fetchAll(PDO::FETCH_COLUMN),true)){
    $db->exec("ALTER TABLE sales ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'teslim'");
    $db->exec("UPDATE sales SET status='hazirlaniyor', notes=TRIM(REPLACE(REPLACE(notes,' · Hazırlanıyor',''),'Hazırlanıyor','')) WHERE notes LIKE '%Hazırlanıyor%'");
  }
}
function sstat($v){ return array_key_exists($v,SSTAT) ? $v : 'teslim'; }

$ok=!empty($_SESSION['ok']); $S=[];
if($ok){ migrate($db); $S=$db->query("SELECT k,v FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR); }
if($ok){ ek_migrate($db,$S); yazi_migrate($db,$S); link_migrate($db,$S); shp_migrate($db,$S); vitrin_migrate($db,$S);
  if(($S['io_v']??'')!=='1'){ $db->exec("UPDATE products SET name_preview=2 WHERE name_preview=1 AND (description LIKE '%2 isimli%' OR description LIKE '%iki isimli%')"); $db->exec("REPLACE INTO settings(k,v) VALUES('io_v','1')"); }
  if($_SERVER['REQUEST_METHOD']==='GET' && !isset($_GET['csv']) && !isset($_GET['yedek'])) register_shutdown_function(function() use($db,$S){
    // Haftalık e-posta yedeği sayfa gönderildikten sonra çalışır; e-posta yavaşsa paneli bekletmez.
    if(session_status()===PHP_SESSION_ACTIVE) session_write_close();
    if(function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif(function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    try{ ek_auto_backup($db,$S); }catch(Throwable $e){ @file_put_contents(dirname(__DIR__).'/panel-hata.log', date('Y-m-d H:i:s').' yedek | '.$e->getMessage()."\n", FILE_APPEND); }
  }); }
$watt=num($S['printer_watt']??0); $kwh=num($S['kwh_price']??0);

/* ---------- Satışları Excel için CSV olarak indir ---------- */
if($ok && ($_GET['csv']??'')==='satis'){
  [$w,$pa]=per('sold_on'); $r=$db->prepare("SELECT * FROM sales WHERE $w ORDER BY sold_on, id"); $r->execute($pa);
  header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="satislar-'.$ay.'.csv"');
  $o=fopen('php://output','w'); fwrite($o,"\xEF\xBB\xBF");
  $c=fn($s)=>preg_match('/^[=+\-@\t\r]/',(string)$s) ? "'".$s : (string)$s;   // Excel formül enjeksiyonunu önler
  $n=fn($x)=>number_format((float)$x,2,',','');
  fputcsv($o,['Tarih','Ürün','Adet','Birim fiyat','Tutar','Komisyon','Kargo','Net','Maliyet','Kâr','Kanal','Müşteri','Durum','Not'],';','"','\\');
  foreach($r as $s){ $tut=$s['qty']*$s['unit_price']; $net=$tut-$s['fee']-$s['shipping']; $mal=$s['qty']*$s['unit_cost'];
    fputcsv($o,[day($s['sold_on']),$c($s['title']),$s['qty'],$n($s['unit_price']),$n($tut),$n($s['fee']),$n($s['shipping']),$n($net),$n($mal),$n($net-$mal),$s['channel'],$c($s['customer']),SSTAT[$s['status']]??$s['status'],$c($s['notes'])],';','"','\\'); }
  exit;
}

/* ---------- Shopier'den ürün bilgisi (panelde "Shopier linkinden doldur") ---------- */
if($ok && isset($_GET['shopier'])){
  header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  if(!hash_equals((string)($_SESSION['csrf']??''),(string)($_GET['csrf']??''))){ echo json_encode(['err'=>'Oturum yenilendi; sayfayı yenileyip tekrar deneyin.'],JSON_UNESCAPED_UNICODE); exit; }
  $r=shopierRead($_GET['shopier']);
  if(is_string($r)){ echo json_encode(['err'=>$r],JSON_UNESCAPED_UNICODE); exit; }
  $q=$db->prepare("SELECT id,name FROM products WHERE shopier_url LIKE ?"); $q->execute(['%/'.basename($r['url'])]); $r['exists']=$q->fetch()?:null;
  echo json_encode($r,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit;
}

/* ---------- Shopier eşitleme: panel açılınca, son eşitleme eskiyse arka planda çalışır ---------- */
if($ok && isset($_GET['shpauto'])){
  header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  if(!hash_equals((string)($_SESSION['csrf']??''),(string)($_GET['csrf']??''))){ echo '{}'; exit; }
  session_write_close();
  $last=$S['shp_last']??''; $res='';
  if($last===''||time()-strtotime($last)>SHP_EVERY){ try{ $res=shp_sync($db); }catch(Throwable $e){ @file_put_contents(dirname(__DIR__).'/panel-hata.log',date('Y-m-d H:i:s').' shopier | '.$e->getMessage()."\n",FILE_APPEND); } }
  $S=$db->query("SELECT k,v FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
  $C='<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
  echo json_encode(['res'=>$res,'html'=>shp_notice($db,$C,$S,in_array($_GET['t']??'o',['o','p'],true))],JSON_UNESCAPED_UNICODE); exit;
}

/* ---------- Veritabanı yedeği: tüm tablolar tek .sql dosyası olarak iner ---------- */
if($ok && isset($_GET['yedek'])){
  $db->prepare("REPLACE INTO settings(k,v) VALUES('last_backup',?)")->execute([date('Y-m-d H:i:s')]);
  $tabs=$db->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN,0);
  @set_time_limit(120);
  header('Content-Type: application/sql; charset=utf-8'); header('Cache-Control: no-store');
  header('Content-Disposition: attachment; filename="mikro3d-yedek-'.date('Y-m-d-Hi').'.sql"');
  echo "-- Mikro 3D Atölye veritabanı yedeği · ".date('d.m.Y H:i')."\n";
  echo "-- Geri yüklemek için: cPanel > phpMyAdmin > soldan veritabanını seçin > İçe aktar (Import) > bu dosyayı seçin > Git.\n";
  echo "-- DİKKAT: Geri yükleme, aşağıdaki tabloları silip bu dosyadaki haliyle yeniden oluşturur.\n\n";
  echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
  foreach($tabs as $tb){
    $q='`'.str_replace('`','``',$tb).'`';
    $cr=$db->query("SHOW CREATE TABLE $q")->fetch(PDO::FETCH_NUM)[1];
    echo "DROP TABLE IF EXISTS $q;\n$cr;\n";
    $n=0;
    foreach($db->query("SELECT * FROM $q",PDO::FETCH_ASSOC) as $r){
      if(!$n) $cols='(`'.implode('`,`',array_map(fn($k)=>str_replace('`','``',$k),array_keys($r))).'`)';
      echo "INSERT INTO $q $cols VALUES (".implode(',',array_map(fn($v)=>$v===null?'NULL':$db->quote((string)$v),$r)).");\n"; $n++;
    }
    echo "-- $tb: $n kayıt\n\n";
  }
  echo "SET FOREIGN_KEY_CHECKS=1;\n";
  exit;
}

/* ---------- Form işlemleri ---------- */
if($ok && $_SERVER['REQUEST_METHOD']==='POST' && !isset($_POST['login'])){
  if(!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))) exit('Geçersiz istek.');
  $a=$_POST['a']??''; $id=(int)($_POST['id']??0); $P=fn($k)=>trim((string)($_POST[$k]??''));
  ek_post($db,$a,$id,$P,$watt,$kwh);
  yazi_post($db,$a,$id,$P);
  link_post($db,$a,$id,$P);
  shp_post($db,$a,$id,$P);
  vitrin_post($db,$a,$id,$P);
  og_post($db,$a,$P);
  so_post($db,$a,$P);
  ofis_post($db,$a);

  // Ürünler
  if($a==='padd'){ $u=$P('shopier_url'); if($u!==''&&!preg_match('#^https://#',$u))$u='';
    $img=saveImg($_FILES['image']??null) ?? urlImg($P('image_url'));
    $db->prepare("INSERT INTO products(name,category,price,description,image,shopier_url,name_preview) VALUES(?,?,?,?,?,?,?)")->execute([$P('name'),$P('category')?:'Genel',num($P('price')),$P('description'),$img,$u,min(2,max(0,(int)$P('name_preview')))]);
    back('Ürün eklendi.'.($P('image_url')!==''&&!$img?' Fotoğraf linkten alınamadı; linkin doğrudan bir JPG, PNG ya da WEBP fotoğrafa gittiğinden emin olun.':'')); }
  if($a==='pedit'){ if($P('name')==='') back('Ürün adı boş olamaz.');
    $u=$P('shopier_url'); if($u!==''&&!preg_match('#^https://#',$u))$u='';
    $img=saveImg($_FILES['image']??null) ?? urlImg($P('image_url'));
    if($img){ $r=$db->prepare("SELECT image FROM products WHERE id=?");$r->execute([$id]);$old=$r->fetchColumn(); if($old)@unlink(__DIR__.'/uploads/'.basename($old));
      $db->prepare("UPDATE products SET image=? WHERE id=?")->execute([$img,$id]); }
    $db->prepare("UPDATE products SET name=?,category=?,price=?,description=?,shopier_url=?,seo_title=?,name_preview=? WHERE id=?")->execute([$P('name'),$P('category')?:'Genel',num($P('price')),$P('description'),$u,mb_substr($P('seo_title'),0,70)?:null,min(2,max(0,(int)$P('name_preview'))),$id]);
    back('Ürün güncellendi.'.((!empty($_FILES['image']['name'])||$P('image_url')!=='')&&!$img?' Fotoğraf alınamadı: dosya ya da link JPG, PNG veya WEBP bir fotoğraf olmalı.':'')); }
  if($a==='ptog'){ $db->prepare("UPDATE products SET active=1-active, shp_state=CASE WHEN shp_state IN('new','ignored') THEN NULL ELSE shp_state END WHERE id=?")->execute([$id]); back(); }
  if($a==='pdel'){ $r=$db->prepare("SELECT image FROM products WHERE id=?");$r->execute([$id]);$im=$r->fetchColumn(); if($im)@unlink(__DIR__.'/uploads/'.basename($im)); $db->prepare("DELETE FROM products WHERE id=?")->execute([$id]); back('Ürün silindi.'); }

  // Stok
  if($a==='madd'||$a==='medit'){
    if($P('name')==='') back('Malzeme adı boş olamaz.');
    $v=[$P('name'),$P('kind')?:'Filament',$P('color'),hexok($P('hex')),$P('unit')?:'g',max(0,num($P('qty'))),max(0,num($P('min_qty'))),max(0,num($P('pack_price'))),max(0,num($P('pack_size')))];
    if($a==='madd'){ $db->prepare("INSERT INTO materials(name,kind,color,hex,unit,qty,min_qty,pack_price,pack_size) VALUES(?,?,?,?,?,?,?,?,?)")->execute($v); back('Malzeme eklendi.'); }
    $v[]=$id; $db->prepare("UPDATE materials SET name=?,kind=?,color=?,hex=?,unit=?,qty=?,min_qty=?,pack_price=?,pack_size=? WHERE id=?")->execute($v); back('Malzeme güncellendi.');
  }
  if($a==='madj'){ $db->prepare("UPDATE materials SET qty=GREATEST(0,qty+?) WHERE id=?")->execute([num($P('delta')),$id]); back('Stok güncellendi.'); }
  if($a==='mpack'){ $db->prepare("UPDATE materials SET qty=qty+pack_size WHERE id=? AND pack_size>0")->execute([$id]); back('1 makara / paket eklendi.'); }
  if($a==='mdel'){ $db->prepare("DELETE FROM materials WHERE id=?")->execute([$id]); back('Malzeme silindi. Geçmiş baskılardaki kayıtları korunur.'); }

  // Ayarlar
  if($a==='set'){ $st=$db->prepare("REPLACE INTO settings(k,v) VALUES(?,?)");
    foreach(['kwh_price','printer_watt','printer_price','printer_life','maint_hour','labor_rate','fail_pct'] as $k) $st->execute([$k,(string)max(0,num($P($k)))]);
    back('Maliyet ayarları kaydedildi. Yeni baskılar ve şablonlar bu oranlarla hesaplanır; kayıtlı baskıların maliyeti değişmez.'); }

  // Baskılar
  if($a==='badd'){
    if($P('title')==='') back('Baskı adı boş olamaz.');
    $rows=[]; $mc=0; $amts=(array)($_POST['amt']??[]); $get=$db->prepare("SELECT * FROM materials WHERE id=?");
    foreach((array)($_POST['mat']??[]) as $i=>$mid){ $mid=(int)$mid; $amt=num($amts[$i]??''); if(!$mid||$amt<=0) continue;
      $get->execute([$mid]); $m=$get->fetch(); if(!$m) continue;
      $cost=round(ucost($m)*$amt,2); $mc+=$cost; $rows[]=[$mid,$m['name'],$m['color'],$m['hex'],$m['unit'],$amt,$cost]; }
    $hours=max(0,num($P('hours'))); $lmin=max(0,num($P('labor_min'))); $ex=max(0,num($P('extra_cost'))); $k=kost($mc,$hours,$lmin,$ex);
    $st=array_key_exists($P('status'),STATUS)?$P('status'):'ok'; $ded=(!empty($_POST['deduct']) && $rows)?1:0;
    $db->beginTransaction();
    $db->prepare("INSERT INTO prints(printed_on,title,qty,hours,labor_min,material_cost,power_cost,machine_cost,labor_cost,risk_cost,extra_cost,sale_price,status,deducted,notes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
       ->execute([dt($P('printed_on')),$P('title'),max(1,(int)$P('qty')),$hours,$lmin,$mc,round($k['pow'],2),round($k['mach'],2),round($k['lab'],2),round($k['risk'],2),$ex,max(0,num($P('sale_price'))),$st,$ded,$P('notes')]);
    $pid=(int)$db->lastInsertId();
    $ins=$db->prepare("INSERT INTO print_materials(print_id,material_id,name,color,hex,unit,amount,cost) VALUES(?,?,?,?,?,?,?,?)");
    $dec=$db->prepare("UPDATE materials SET qty=GREATEST(0,qty-?) WHERE id=?");
    foreach($rows as $r){ $ins->execute(array_merge([$pid],$r)); if($ded) $dec->execute([$r[5],$r[0]]); }
    $db->commit();
    back('Baskı kaydedildi.'.($ded?' Kullanılan malzeme stoktan düşüldü.':''));
  }
  if($a==='bedit'){
    $r=$db->prepare("SELECT * FROM prints WHERE id=?"); $r->execute([$id]); $old=$r->fetch(); if(!$old) back();
    if($P('title')==='') back('Baskı adı boş olamaz.');
    $hours=max(0,num($P('hours'))); $pc=abs($hours-(float)$old['hours'])<0.001 ? (float)$old['power_cost'] : round($hours*$watt/1000*$kwh,2);
    $st=array_key_exists($P('status'),STATUS)?$P('status'):'ok';
    $db->prepare("UPDATE prints SET printed_on=?,title=?,qty=?,hours=?,power_cost=?,extra_cost=?,sale_price=?,status=?,notes=? WHERE id=?")
       ->execute([dt($P('printed_on')),$P('title'),max(1,(int)$P('qty')),$hours,$pc,max(0,num($P('extra_cost'))),max(0,num($P('sale_price'))),$st,$P('notes'),$id]);
    back('Baskı güncellendi.');
  }
  if($a==='bdel'){
    $r=$db->prepare("SELECT deducted FROM prints WHERE id=?"); $r->execute([$id]); $ded=$r->fetchColumn(); if($ded===false) back();
    $db->beginTransaction();
    if($ded){ $r=$db->prepare("SELECT material_id,amount FROM print_materials WHERE print_id=? AND material_id IS NOT NULL"); $r->execute([$id]);
      $inc=$db->prepare("UPDATE materials SET qty=qty+? WHERE id=?"); foreach($r->fetchAll() as $x) $inc->execute([$x['amount'],$x['material_id']]); }
    $db->prepare("DELETE FROM print_materials WHERE print_id=?")->execute([$id]);
    $db->prepare("UPDATE sales SET print_id=NULL WHERE print_id=?")->execute([$id]);
    $db->prepare("DELETE FROM prints WHERE id=?")->execute([$id]);
    $db->commit();
    back('Baskı silindi.'.($ded?' Kullanılan malzeme stoğa geri eklendi.':''));
  }

  // Satışlar
  if($a==='sadd'){
    $pid=(int)$P('print_id'); $pr=null;
    if($pid){ $r=$db->prepare("SELECT * FROM prints WHERE id=?"); $r->execute([$pid]); $pr=$r->fetch()?:null; if(!$pr) $pid=0; }
    $title=$P('title'); if($title==='' && $pr) $title=$pr['title']; if($title==='') back('Ürün adı boş olamaz.');
    $uc=$P('unit_cost')==='' ? ($pr?round(pcost($pr),2):0) : max(0,num($P('unit_cost')));
    $ch=in_array($P('channel'),CHANNELS,true)?$P('channel'):'Diğer';
    $db->prepare("INSERT INTO sales(sold_on,print_id,title,qty,unit_price,unit_cost,fee,shipping,channel,customer,notes,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)")
       ->execute([dt($P('sold_on')),$pid?:null,$title,max(1,(int)$P('qty')),max(0,num($P('unit_price'))),$uc,max(0,num($P('fee'))),max(0,num($P('shipping'))),$ch,$P('customer'),$P('notes'),sstat($P('status'))]);
    back('Satış kaydedildi.');
  }
  if($a==='sedit'){
    if($P('title')==='') back('Ürün adı boş olamaz.');
    $ch=in_array($P('channel'),CHANNELS,true)?$P('channel'):'Diğer';
    $db->prepare("UPDATE sales SET sold_on=?,title=?,qty=?,unit_price=?,unit_cost=?,fee=?,shipping=?,channel=?,customer=?,notes=?,status=? WHERE id=?")
       ->execute([dt($P('sold_on')),$P('title'),max(1,(int)$P('qty')),max(0,num($P('unit_price'))),max(0,num($P('unit_cost'))),max(0,num($P('fee'))),max(0,num($P('shipping'))),$ch,$P('customer'),$P('notes'),sstat($P('status')),$id]);
    back('Satış güncellendi.');
  }
  if($a==='sstat'){ $ss=sstat($P('status')); $db->prepare("UPDATE sales SET status=? WHERE id=?")->execute([$ss,$id]); back('Sipariş durumu: '.SSTAT[$ss].'.'); }
  if($a==='sdel'){ $db->prepare("DELETE FROM sales WHERE id=?")->execute([$id]); back('Satış silindi.'); }
  back();
}

/* ---------- Sayfa verileri ---------- */
if($ok){
  $mats=$db->query("SELECT * FROM materials ORDER BY (qty<=min_qty) DESC, kind, name")->fetchAll();
  $matOpts='<option value="">Malzeme seçin</option>';
  foreach($mats as $m) $matOpts.='<option value="'.$m['id'].'" data-uc="'.ucost($m).'" data-unit="'.h($m['unit']).'">'.h($m['name']).($m['color']!==''&&$m['color']!==null?' · '.h($m['color']):'').' (kalan '.q($m['qty']).' '.h($m['unit']).')</option>';
  $sold=$db->query("SELECT print_id, SUM(qty) FROM sales WHERE print_id IS NOT NULL GROUP BY print_id")->fetchAll(PDO::FETCH_KEY_PAIR);
}
$today=date('Y-m-d');
$C=$ok?'<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">':'';
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex">
<title>Atölye paneli</title><link rel="stylesheet" href="style.css?v=13">
<link rel="manifest" href="admin-manifest.json"><meta name="theme-color" content="#1b1931">
<link rel="icon" type="image/png" href="app-icon.php?s=192&amp;v=2"><link rel="apple-touch-icon" href="app-icon.php?s=180&amp;v=2">
<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Atölye">
</head><body<?=$ok?' class="in"':''?>><main class="wrap" style="padding:20px 20px 60px">
<?php if(!$ok): ?><h1>Yönetim girişi</h1><?php if($msg)echo '<p class="msg">'.h($msg).'</p>'; ?>
<form method="post" class="row" style="max-width:360px;grid-template-columns:1fr"><input type="password" name="pass" placeholder="Şifre" required autofocus autocomplete="current-password">
<label class="ck"><input type="checkbox" name="keep" value="1" checked> Bu cihazda açık kalsın (<?=KEEP_DAYS?> gün)</label><button name="login" value="1">Giriş yap</button></form>
<?php else: ?>
<h1 class="ptitle"><span class="d">Atölye paneli</span><span class="m"><?=h(EK_TABS[$t]??'Atölye paneli')?></span></h1>
<?=ek_bnav($t)?>
<nav class="tabs"><?=ek_nav($t)?><span class="sp"></span><a href="?yedek=1" class="yb-link">Yedek indir</a><a href="./">Siteyi gör</a><a href="?out=1">Çıkış yap</a></nav>
<?php if($msg)echo '<p class="msg">'.h($msg).'</p>';
  echo shp_notice($db,$C,$S,in_array($t,['o','p'],true));
  $lb=$S['last_backup']??''; $lbd=$lb?(int)floor((time()-strtotime($lb))/86400):null;
  if($lbd===null||$lbd>=30): ?><p class="msg warn" id="yb"><?=$lbd===null?'Henüz hiç yedek almadınız.':'Son yedek '.$lbd.' gün önce alındı.'?> Kayıtlarınızı korumak için ayda bir yedek indirin. <a href="?yedek=1" class="yb-link"><b>Şimdi indir</b></a></p><?php endif; ?>

<?php if(in_array($t,['b','s','g'],true)): ?>
<form method="get" class="per"><input type="hidden" name="t" value="<?=$t?>"><label>Dönem <input type="month" name="ay" value="<?=$ay==='hepsi'?'':h($ay)?>"></label><button class="alt">Göster</button><a href="?t=<?=$t?>&amp;ay=hepsi">Tüm zamanlar</a><a href="?t=<?=$t?>">Bu ay</a></form>
<?php endif; ?>

<?php if(ek_page($t,$db,$C,$S,$watt,$kwh,$mats,$today)): elseif($t==='m'): /* ================= STOK ================= */
  $low=0; $val=0; foreach($mats as $m){ if($m['qty']<=$m['min_qty']) $low++; $val+=$m['qty']*ucost($m); } ?>
<div class="cards"><div><small>Malzeme</small><b><?=count($mats)?></b></div><div><small>Azalan</small><b class="<?=$low?'neg':''?>"><?=$low?></b></div><div><small>Stok değeri</small><b><?=tl($val)?></b></div></div>
<details class="add"<?=$mats?'':' open'?>><summary>+ Yeni malzeme ekle</summary>
<form method="post" class="row"><?=$C?><input type="hidden" name="a" value="madd">
<label class="lbl">Ad<input name="name" placeholder="örn. Elegoo PLA+ Siyah" required></label>
<label class="lbl">Tür<input name="kind" value="Filament" list="kinds"></label>
<label class="lbl">Renk adı<input name="color" placeholder="Siyah"></label>
<label class="lbl">Renk örneği<input type="color" name="hex" value="#9aa3ab"></label>
<label class="lbl">Birim<input name="unit" value="g"></label>
<label class="lbl">Mevcut miktar<input name="qty" inputmode="decimal" placeholder="1000" required></label>
<label class="lbl">Uyarı seviyesi<input name="min_qty" inputmode="decimal" placeholder="200"></label>
<label class="lbl">Makara / paket fiyatı (₺)<input name="pack_price" inputmode="decimal" placeholder="650"></label>
<label class="lbl">Makara / paket miktarı<input name="pack_size" inputmode="decimal" value="1000"></label>
<button>Malzeme ekle</button></form></details>
<datalist id="kinds"><option value="Filament"><option value="Reçine"><option value="Vida / Somun"><option value="Mıknatıs"><option value="Ambalaj"><option value="Boya"><option value="Diğer"></datalist>
<div class="x"><table data-m="0" data-v="1"><tr><th>Malzeme</th><th>Kalan</th><th>Birim maliyet</th><th>Stok ekle / düş</th><th></th></tr>
<?php foreach($mats as $m): $lo=$m['qty']<=$m['min_qty']; $pct=$m['pack_size']>0?min(100,$m['qty']/$m['pack_size']*100):0; ?>
<tr><td><?=sw($m['hex'])?><b><?=h($m['name'])?></b><br><small><?=h($m['kind'])?><?=$m['color']?' · '.h($m['color']):''?></small></td>
<td class="nowrap<?=$lo?' low':''?>"><?=q($m['qty'])?> <?=h($m['unit'])?><?=$lo?' · azaldı':''?><span class="bar"><i style="width:<?=round($pct)?>%"></i></span><small>uyarı: <?=q($m['min_qty'])?></small></td>
<td class="nowrap"><?=ulabel($m)?></td>
<td><form method="post" class="inl"><?=$C?><input type="hidden" name="a" value="madj"><input type="hidden" name="id" value="<?=$m['id']?>"><input name="delta" inputmode="decimal" placeholder="+500 / -40" required><button class="alt">Kaydet</button></form>
<?php if($m['pack_size']>0): ?><form method="post"><?=$C?><input type="hidden" name="id" value="<?=$m['id']?>"><button class="lnk" name="a" value="mpack">+1 makara (<?=q($m['pack_size'])?> <?=h($m['unit'])?>)</button></form><?php endif; ?></td>
<td class="act"><details class="ed"><summary>Düzenle</summary><form method="post" class="row"><?=$C?><input type="hidden" name="a" value="medit"><input type="hidden" name="id" value="<?=$m['id']?>">
<label class="lbl">Ad<input name="name" value="<?=h($m['name'])?>" required></label><label class="lbl">Tür<input name="kind" value="<?=h($m['kind'])?>" list="kinds"></label>
<label class="lbl">Renk adı<input name="color" value="<?=h($m['color'])?>"></label><label class="lbl">Renk örneği<input type="color" name="hex" value="<?=h($m['hex']?:'#9aa3ab')?>"></label>
<label class="lbl">Birim<input name="unit" value="<?=h($m['unit'])?>"></label><label class="lbl">Kalan (tartı)<input name="qty" inputmode="decimal" value="<?=h($m['qty']+0)?>"></label>
<label class="lbl">Uyarı seviyesi<input name="min_qty" inputmode="decimal" value="<?=h($m['min_qty']+0)?>"></label>
<label class="lbl">Makara fiyatı (₺)<input name="pack_price" inputmode="decimal" value="<?=h($m['pack_price']+0)?>"></label><label class="lbl">Makara miktarı<input name="pack_size" inputmode="decimal" value="<?=h($m['pack_size']+0)?>"></label>
<button>Kaydet</button></form></details>
<form method="post"><?=$C?><input type="hidden" name="id" value="<?=$m['id']?>"><button class="lnk neg" name="a" value="mdel" onclick="return confirm('Bu malzeme silinsin mi?')">Sil</button></form></td></tr>
<?php endforeach; if(!$mats): ?><tr><td colspan="5" class="empty">Henüz malzeme yok. Yukarıdan ilk makaranızı ekleyin.</td></tr><?php endif; ?></table></div>
<?php ek_stok($db,$C,$mats,$matOpts,$today); ?>

<?php elseif($t==='b'): /* ================= BASKILAR ================= */
  [$w,$pa]=per('printed_on'); [$w2,$pa2]=per('p.printed_on');
  $r=$db->prepare("SELECT COUNT(*) n, COALESCE(SUM(".PSUM."),0) c, COALESCE(SUM(CASE WHEN status='fire' THEN ".PSUM." ELSE 0 END),0) f, COALESCE(SUM(hours),0) h FROM prints WHERE $w"); $r->execute($pa); $sum=$r->fetch();
  $r=$db->prepare("SELECT COALESCE(SUM(pm.amount),0) FROM print_materials pm JOIN prints p ON p.id=pm.print_id WHERE pm.unit='g' AND $w2"); $r->execute($pa2); $grams=$r->fetchColumn();
  $r=$db->prepare("SELECT * FROM prints WHERE $w ORDER BY printed_on DESC, id DESC LIMIT 300"); $r->execute($pa); $prints=$r->fetchAll();
  $pm=[]; if($prints){ foreach($db->query("SELECT * FROM print_materials WHERE print_id IN (".implode(',',array_map(fn($p)=>(int)$p['id'],$prints)).") ORDER BY id") as $x) $pm[$x['print_id']][]=$x; } ?>
<div class="cards"><div><small><?=h(plabel())?> · baskı</small><b><?=$sum['n']?></b></div><div><small>Toplam maliyet</small><b><?=tl($sum['c'])?></b></div><div><small>Kullanılan filament</small><b><?=q($grams)?> g</b></div><div><small>Baskı süresi</small><b><?=q($sum['h'])?> sa</b></div><div><small>Fire maliyeti</small><b class="<?=$sum['f']>0?'neg':''?>"><?=tl($sum['f'])?></b></div></div>
<details class="add"<?=$prints?'':' open'?>><summary>+ Yeni baskı kaydet</summary><?=ek_bform($C,$mats,$watt,$kwh,$today)?></details>
<?php ek_bquick($db,$C,$today); ?>
<?=ek_kset($C,$S)?>
<?php foreach($prints as $p) ek_bcard($p,$pm[$p['id']]??[],(int)($sold[$p['id']]??0),$C,$mats,$watt,$kwh,$today);
  if(!$prints): ?><p class="empty"><?=h(plabel())?> için kayıtlı baskı yok.</p><?php endif; ?>

<?php elseif($t==='s'): /* ================= SATIŞLAR ================= */
  [$w,$pa]=per('sold_on');
  $r=$db->prepare("SELECT COUNT(*) n, COALESCE(SUM(qty),0) adet, COALESCE(SUM(qty*unit_price),0) ciro, COALESCE(SUM(fee+shipping),0) kes, COALESCE(SUM(qty*unit_cost),0) mal FROM sales WHERE $w"); $r->execute($pa); $sum=$r->fetch();
  $net=$sum['ciro']-$sum['kes']; $kar=$net-$sum['mal'];
  $r=$db->prepare("SELECT channel, COUNT(*) n, SUM(qty*unit_price) c FROM sales WHERE $w GROUP BY channel ORDER BY c DESC"); $r->execute($pa); $chs=$r->fetchAll();
  $r=$db->prepare("SELECT * FROM sales WHERE $w ORDER BY sold_on DESC, id DESC LIMIT 300"); $r->execute($pa); $sales=$r->fetchAll();
  $plist=$db->query("SELECT * FROM prints WHERE status='ok' ORDER BY printed_on DESC, id DESC LIMIT 200")->fetchAll();
  $pend=$db->query("SELECT * FROM sales WHERE status<>'teslim' ORDER BY sold_on, id")->fetchAll();   // dönemden bağımsız, teslim edilmemiş tüm siparişler
  $sbadge=fn($s)=>$s['status']==='teslim' ? '' : '<span class="badge'.($s['status']==='kargoda'?' t':'').'">'.h(SSTAT[$s['status']]??$s['status']).'</span>'; ?>
<div class="cards"><div><small><?=h(plabel())?> · satış</small><b><?=$sum['n']?> <small>(<?=$sum['adet']?> adet)</small></b></div><div><small>Ciro</small><b><?=tl($sum['ciro'])?></b></div><div><small>Komisyon + kargo</small><b><?=tl($sum['kes'])?></b></div><div><small>Net</small><b><?=tl($net)?></b></div><div><small>Kâr</small><b class="<?=$kar<0?'neg':'pos'?>"><?=tl($kar)?></b></div></div>
<?php if($chs): ?><p class="chs"><?php foreach($chs as $c): ?><span><b><?=h($c['channel'])?></b> <?=tl($c['c'])?> <small>(<?=$c['n']?>)</small></span><?php endforeach; ?></p><?php endif; ?>
<?php ek_pending($db,$C); ?>
<details class="add"<?=$pend?'':' open'?>><summary>+ Yeni satış kaydet</summary>
<form method="post" class="row" id="sform"><?=$C?><input type="hidden" name="a" value="sadd">
<label class="lbl">Tarih<input type="date" name="sold_on" value="<?=$today?>"></label>
<label class="lbl full2">Baskıdan seç (isteğe bağlı)<select name="print_id"><option value="">Baskı seçmeden gir</option><?php foreach($plist as $p): $left=(int)$p['qty']-(int)($sold[$p['id']]??0); ?><option value="<?=$p['id']?>" data-title="<?=h($p['title'])?>" data-price="<?=$p['sale_price']+0?>" data-cost="<?=round(pcost($p),2)?>"><?=day($p['printed_on'])?> · <?=h($p['title'])?><?=$left>0?' (elde '.$left.')':' (hepsi satıldı)'?></option><?php endforeach; ?></select></label>
<label class="lbl full2">Ürün<input name="title" placeholder="Ne sattınız?"></label>
<label class="lbl">Adet<input name="qty" type="number" min="1" value="1"></label>
<label class="lbl">Birim fiyat (₺)<input name="unit_price" inputmode="decimal" required></label>
<label class="lbl">Birim maliyet (₺)<input name="unit_cost" inputmode="decimal" placeholder="baskıdan gelir"></label>
<label class="lbl">Kanal<select name="channel"><?php foreach(CHANNELS as $c): ?><option><?=$c?></option><?php endforeach; ?></select></label>
<label class="lbl">Komisyon (₺)<input name="fee" inputmode="decimal" placeholder="0"></label>
<label class="lbl">Kargo – sizin ödediğiniz (₺)<input name="shipping" inputmode="decimal" placeholder="0"></label>
<label class="lbl">Müşteri (isteğe bağlı)<input name="customer" placeholder="ad ya da kullanıcı adı"></label>
<label class="lbl">Sipariş durumu<select name="status"><?php foreach(SSTAT as $k=>$v): ?><option value="<?=$k?>"><?=$v?></option><?php endforeach; ?></select></label>
<?=ek_sale_fields(null)?>
<label class="lbl full">Not<textarea name="notes" rows="2"></textarea></label>
<button>Satışı kaydet</button></form></details>
<p><a href="?t=s&amp;ay=<?=h($ay)?>&amp;csv=satis">Excel'e aktar (CSV) · <?=h(plabel())?></a></p>
<div class="x"><table data-m="1" data-v="4" data-d="0"><tr><th>Tarih</th><th>Ürün</th><th>Kanal</th><th>Adet</th><th>Tutar</th><th>Kesinti</th><th>Net</th><th>Kâr</th><th></th></tr>
<?php foreach($sales as $s): $tut=$s['qty']*$s['unit_price']; $kes=$s['fee']+$s['shipping']; $nt=$tut-$kes; $k=$nt-$s['qty']*$s['unit_cost']; ?>
<tr><td class="nowrap"><?=day($s['sold_on'])?></td><td><b><?=h($s['title'])?></b><?=$sbadge($s)?><?=ek_sale_info($s)?><?=$s['customer']?'<br><small>'.h($s['customer']).'</small>':''?><?=$s['notes']?'<br><small>'.h($s['notes']).'</small>':''?></td>
<td><?=h($s['channel'])?></td><td><?=(int)$s['qty']?><?=$s['qty']>1?'<br><small>× '.tl($s['unit_price']).'</small>':''?></td><td class="nowrap"><?=tl($tut)?></td><td class="nowrap"><?=$kes>0?tl($kes):'—'?></td><td class="nowrap"><?=tl($nt)?></td>
<td class="nowrap"><b class="<?=$k<0?'neg':'pos'?>"><?=tl($k)?></b><?=$s['unit_cost']<=0?'<br><small>maliyet girilmedi</small>':''?></td>
<td class="act"><details class="ed"><summary>Düzenle</summary><form method="post" class="row"><?=$C?><input type="hidden" name="a" value="sedit"><input type="hidden" name="id" value="<?=$s['id']?>">
<label class="lbl">Tarih<input type="date" name="sold_on" value="<?=h($s['sold_on'])?>"></label><label class="lbl">Ürün<input name="title" value="<?=h($s['title'])?>" required></label>
<label class="lbl">Adet<input name="qty" type="number" min="1" value="<?=(int)$s['qty']?>"></label><label class="lbl">Birim fiyat (₺)<input name="unit_price" inputmode="decimal" value="<?=h($s['unit_price']+0)?>"></label>
<label class="lbl">Birim maliyet (₺)<input name="unit_cost" inputmode="decimal" value="<?=h($s['unit_cost']+0)?>"></label>
<label class="lbl">Kanal<select name="channel"><?php foreach(CHANNELS as $c): ?><option<?=$s['channel']===$c?' selected':''?>><?=$c?></option><?php endforeach; ?></select></label>
<label class="lbl">Komisyon (₺)<input name="fee" inputmode="decimal" value="<?=h($s['fee']+0)?>"></label><label class="lbl">Kargo (₺)<input name="shipping" inputmode="decimal" value="<?=h($s['shipping']+0)?>"></label>
<label class="lbl">Müşteri<input name="customer" value="<?=h($s['customer'])?>"></label>
<label class="lbl">Sipariş durumu<select name="status"><?php foreach(SSTAT as $k=>$v): ?><option value="<?=$k?>"<?=$s['status']===$k?' selected':''?>><?=$v?></option><?php endforeach; ?></select></label>
<?=ek_sale_fields($s)?><label class="lbl full">Not<textarea name="notes" rows="2"><?=h($s['notes'])?></textarea></label><button>Kaydet</button></form></details>
<form method="post"><?=$C?><input type="hidden" name="id" value="<?=$s['id']?>"><button class="lnk neg" name="a" value="sdel" onclick="return confirm('Bu satış silinsin mi?')">Sil</button></form></td></tr>
<?php endforeach; if(!$sales): ?><tr><td colspan="9" class="empty"><?=h(plabel())?> için kayıtlı satış yok.</td></tr><?php endif; ?></table></div>

<?php else: /* ================= ÜRÜNLER (sitede görünenler) ================= */ ?>
<datalist id="kats"><?php foreach(KATEGORILER as $k): ?><option value="<?=h($k)?>"></option><?php endforeach; ?></datalist>
<details class="add"><summary>+ Yeni ürün ekle</summary>
<div class="shp" id="shp" data-c="<?=h($_SESSION['csrf'])?>"><label class="lbl">Shopier linkinden doldur (isteğe bağlı)<span class="shp-r"><input id="shpUrl" inputmode="url" placeholder="https://www.shopier.com/mikro3datolye/..."><button type="button" class="alt" id="shpGo">Bilgileri getir</button></span></label>
<p class="hint" id="shpMsg">Shopier'deki ürünün linkini yapıştırın: ad, fiyat, açıklama ve fotoğraf aşağıya gelir. Kaydetmeden önce kontrol edip düzeltebilirsiniz.</p><div class="shp-imgs" id="shpImgs"></div></div>
<form method="post" enctype="multipart/form-data" class="row" id="padd"><?=$C?><input type="hidden" name="a" value="padd">
<label class="lbl">Ürün adı<input name="name" required placeholder="örn. Ledli İsimlik"></label>
<label class="lbl">Kategori<input name="category" list="kats" placeholder="Listeden seçin"></label>
<label class="lbl">Fiyat (₺)<input name="price" inputmode="decimal" required placeholder="0"></label>
<label class="lbl">Shopier ürün linki<input name="shopier_url" placeholder="https://..."></label>
<label class="lbl">Fotoğraf<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
<label class="lbl">ya da fotoğraf linki<input name="image_url" placeholder="https://..."></label>
<label class="lbl full">Açıklama (ürün sayfasında görünür)<textarea name="description" placeholder="Ölçü, malzeme, kişiselleştirme seçenekleri" rows="3"></textarea></label>
<label class="lbl full">Ürün sayfasında isim önizleme (isimlik gibi isim yazılan ürünler için)<select name="name_preview"><option value="0">Gösterme</option><option value="1">Tek isim (tek satır)</option><option value="2">İki isim (iki satır)</option></select></label>
<button>Ürün ekle</button></form></details>
<p class="hint">Yayındaki her ürünün kendi sayfası olur (örn. mikro3datolye.com.tr/urun/12-isimli-anahtarlik) ve Google'a otomatik bildirilir. Açıklamayı birkaç cümleyle, müşterinin arayacağı kelimelerle yazın.</p>
<div class="x"><table data-m="0" data-v="1"><tr><th>Ürün</th><th>Fiyat</th><th>Durum</th><th></th></tr>
<?php foreach($db->query("SELECT * FROM products ORDER BY id DESC") as $p): ?><tr id="pr<?=$p['id']?>"><td><?=h($p['name'])?><br><small><?=h($p['category'])?></small></td><td><?=tl($p['price'])?></td>
<td><?=$p['active']?'Yayında<br><small><a href="'.h(urunUrl($p)).'" target="_blank" rel="noopener">Sayfayı gör</a></small>':(($p['shp_state']??'')==='new'?'<b class="neg">Onay bekliyor</b><br><small>Shopier\'den geldi</small>':'Gizli')?></td>
<td class="act"><details class="ed"><summary>Düzenle</summary><form method="post" enctype="multipart/form-data" class="row"><?=$C?><input type="hidden" name="a" value="pedit"><input type="hidden" name="id" value="<?=$p['id']?>">
<label class="lbl">Ad<input name="name" value="<?=h($p['name'])?>" required></label><label class="lbl">Kategori<input name="category" list="kats" value="<?=h($p['category'])?>"></label>
<label class="lbl">Fiyat (₺)<input name="price" inputmode="decimal" value="<?=h($p['price']+0)?>"></label><label class="lbl full">Shopier ürün linki<input name="shopier_url" value="<?=h($p['shopier_url'])?>" placeholder="https://..."></label>
<label class="lbl full">Google başlığı (isteğe bağlı, ~50 karakter; boşsa ürün adı kullanılır)<input name="seo_title" maxlength="70" value="<?=h($p['seo_title']??'')?>" placeholder="örn. Ledli İsimlik – İsme Özel Işıklı İsimlik"></label>
<label class="lbl full">Açıklama<textarea name="description" rows="4"><?=h($p['description'])?></textarea></label>
<label class="lbl full">Ürün sayfasında isim önizleme<select name="name_preview"><?php foreach(['0'=>'Gösterme','1'=>'Tek isim (tek satır)','2'=>'İki isim (iki satır)'] as $k=>$v): ?><option value="<?=$k?>"<?=(int)($p['name_preview']??0)===(int)$k?' selected':''?>><?=$v?></option><?php endforeach; ?></select></label>
<label class="lbl full">Yeni fotoğraf (değiştirmek isterseniz)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
<label class="lbl full">ya da fotoğraf linki<input name="image_url" placeholder="https://... (örn. Shopier'deki ürün fotoğrafı)"></label>
<button>Kaydet</button></form><?=galeri_panel($db,$C,$p)?></details>
<form method="post"><?=$C?><input type="hidden" name="id" value="<?=$p['id']?>"><button class="alt" name="a" value="ptog"><?=$p['active']?'Gizle':'Yayınla'?></button>
<button class="del" name="a" value="pdel" onclick="return confirm('Bu ürün silinsin mi?')">Sil</button></form></td></tr><?php endforeach; ?></table></div>
<?php endif; endif; ?></main>
<script>
(function(){
  function n(v){ v=String(v||'').trim(); if(v.indexOf(',')>-1) v=v.replace(/[.\s]/g,'').replace(',','.'); return parseFloat(v)||0; }
  function tl(x){ return x.toLocaleString('tr-TR',{minimumFractionDigits:2,maximumFractionDigits:2})+' ₺'; }
  // Telefona kurulabilen uygulama: internet yokken uyarı sayfası gösterir
  if('serviceWorker' in navigator) navigator.serviceWorker.register('admin-sw.js',{scope:'admin.php'}).catch(function(){});
  // Yedek indirilince hatırlatma kutusunu kaldırır
  document.querySelectorAll('.yb-link').forEach(function(a){ a.addEventListener('click',function(){ var b=document.getElementById('yb'); if(b) setTimeout(function(){ b.remove(); },800); }); });
  // Telefonda tablolar kart olarak görünür; her hücreye sütun başlığını etiket olarak ekler
  document.querySelectorAll('.x table').forEach(function(tb){
    var hr=tb.querySelector('tr'); if(!hr||!hr.querySelector('th')) return; hr.classList.add('h');
    var hs=[].map.call(hr.children,function(c){ return c.textContent.trim(); });
    [].forEach.call(tb.rows,function(r){ if(r===hr) return; [].forEach.call(r.cells,function(td,i){ if(!td.colSpan||td.colSpan<2){ if(hs[i]) td.setAttribute('data-l',hs[i]); } }); });
  });
  // Satır düzenleyici (Şablonlar ve Baskılar formlarında ortak): "+ ekle" yeni satır açar, "×" satırı siler
  document.addEventListener('click',function(e){
    var add=e.target.closest('.radd'), del=e.target.closest('.rx'), f=null, box, row;
    if(add){ box=add.closest('.rows'); row=box.querySelector('template').content.firstElementChild.cloneNode(true);
      box.insertBefore(row,box.querySelector('template')); f=add.form; var first=row.querySelector('input:not([type=hidden]),select'); if(first) first.focus(); }
    else if(del){ box=del.closest('.rows'); row=del.closest('.rw'); f=del.form;
      if(box.querySelectorAll('.rw').length>1||row.dataset.uc) row.remove();
      else row.querySelectorAll('input,select').forEach(function(i){ i.value=i.name==='ppcs[]'?'1':''; }); }
    if(f) f.dispatchEvent(new Event('input',{bubbles:true}));
  });
  // Maliyet şeridi (ortak): form doldurulurken anında hesaplanır
  function kv(l,v,dc,bc){ return '<div'+(dc?' class="'+dc+'"':'')+'><small>'+l+'</small><b'+(bc?' class="'+bc+'"':'')+'>'+v+'</b></div>'; }
  document.querySelectorAll('form[data-calc]').forEach(function(f){
    var out=f.querySelector('.sum'), W=+f.dataset.watt||0, K=+f.dataset.kwh||0, MH=+f.dataset.mh||0, LR=+f.dataset.lr||0, FP=+f.dataset.fp||0, R=f.dataset.calc==='r';
    function val(k){ var x=f.elements.namedItem(k); return x?x.value:''; }
    function fld(r,k){ var x=r.querySelector('[name="'+k+'[]"]'); return x?x.value:''; }
    function calc(){
      var mc=0, h=R?0:n(val('hours')), q=R?1:Math.max(1,parseInt(val('qty'),10)||1);
      f.querySelectorAll('.rw').forEach(function(r){
        var s=r.querySelector('select'), o=s?s.selectedOptions[0]:null, uc=o&&o.value?(+o.dataset.uc||0):(+r.dataset.uc||0), u=r.querySelector('.u');
        if(R){ var k=Math.max(1,parseInt(fld(r,'ppcs'),10)||1); mc+=uc*n(fld(r,'pamt'))*k; h+=n(fld(r,'phrs'))*k; }
        else { mc+=uc*n(fld(r,'amt')); if(u&&s) u.textContent=o&&o.value?o.dataset.unit:''; }
      });
      var lm=n(val('labor_min')), pc=h*W/1000*K, mh=h*MH, lb=lm/60*LR, rk=(mc+pc+mh)*FP/(100-FP), ex=n(val('extra_cost')), tot=mc+pc+mh+lb+rk+ex, per=tot/q, sp=n(val('sale_price'));
      var no='<small>ayar yok</small>';
      out.innerHTML=kv('Malzeme',tl(mc))+kv('Elektrik'+(h?' · '+h.toLocaleString('tr-TR',{maximumFractionDigits:2})+' sa':''),W&&K?tl(pc):no)
        +kv('Makine',MH?tl(mh):no)+kv('İşçilik'+(lm?' · '+lm.toLocaleString('tr-TR',{maximumFractionDigits:0})+' dk':''),LR?tl(lb):no)+kv('Fire payı'+(FP?' · %'+FP:''),FP?tl(rk):no)+kv('Diğer',tl(ex))
        +kv(R?'Maliyet / adet':'Toplam',tl(tot),'t')+(q>1?kv('Adet başı',tl(per)):'')
        +kv(R?'Satış fiyatı':'Satış / adet',sp>0?tl(sp):'—')+kv('Kâr / adet',sp>0?tl(sp-per):'—','',sp>0?(sp-per<0?'neg':'pos'):'');
    }
    f.addEventListener('input',calc); f.addEventListener('change',calc); calc();
  });
  /* ---------- Telefon düzeni ---------- */
  var phone=window.matchMedia('(max-width:640px)');
  // Alttan açılan panel: içine taşınan öğeler kapanınca yerlerine geri döner (formlar çalışmaya devam eder)
  var sheet=null, back=[];
  function sheetEl(){
    if(sheet) return sheet;
    sheet=document.createElement('dialog'); sheet.className='sheet';
    sheet.innerHTML='<header><b></b><button type="button" class="sx" data-close aria-label="Kapat">×</button></header><div class="sbody"></div>';
    document.body.appendChild(sheet);
    // Panel hangi yolla kapanırsa kapansın (×, dışına dokunma, geri tuşu) içerik yerine döner
    new MutationObserver(function(){ if(!sheet.open) restore(); }).observe(sheet,{attributes:true,attributeFilter:['open']});
    return sheet;
  }
  function shut(d){ d.close(); if(d===sheet) restore(); }
  function restore(){ back.reverse().forEach(function(b){ b.home.insertBefore(b.node,b.before&&b.before.parentNode===b.home?b.before:null); }); back=[]; if(sheet) sheet.querySelector('.sbody').innerHTML=''; }
  function take(node,into){ back.push({node:node,home:node.parentNode,before:node.nextSibling}); into.appendChild(node); }
  function openSheet(title,fill){
    var d=sheetEl(); if(d.open) d.close(); restore();
    d.querySelector('header b').textContent=title; fill(d.querySelector('.sbody'));
    d.showModal(); d.scrollTop=0;
  }
  document.addEventListener('click',function(e){
    var c=e.target.closest('[data-close]'); if(c){ shut(c.closest('dialog')); return; }
    var o=e.target.closest('[data-sheet]'); if(o){ var d=document.getElementById(o.dataset.sheet); if(d) d.showModal(); return; }
    if(e.target.tagName==='DIALOG') shut(e.target);   // panelin dışına dokununca kapanır
  });
  // Listeler: telefonda her kayıt tek satır; dokununca ayrıntı ve işlemler alttan açılır
  document.querySelectorAll('.x table[data-m]').forEach(function(tb){
    var hs=[].map.call(tb.rows[0].cells,function(c){ return c.textContent.trim(); });
    var M=+tb.dataset.m, V=+tb.dataset.v, D=tb.dataset.d!==undefined?+tb.dataset.d:-1;
    [].forEach.call(tb.rows,function(r,ri){
      if(!ri||r.cells.length<2) return;
      r.classList.add('cr'); r.cells[M].classList.add('cm'); if(r.cells[V]) r.cells[V].classList.add('cv'); if(D>-1&&r.cells[D]) r.cells[D].classList.add('cd');
      r.addEventListener('click',function(e){
        if(!phone.matches||e.target.closest('a,button,input,select,textarea,summary,label')) return;
        var tb0=r.cells[M].querySelector('b');
        openSheet((tb0||r.cells[M]).textContent.replace(/\s+/g,' ').trim(),function(b){
          var top=document.createElement('div'); top.className='sv'; top.innerHTML='<small>'+hs[M]+'</small>'; var tm=document.createElement('div'); top.appendChild(tm);
          [].forEach.call(r.cells[M].childNodes,function(n){ tm.appendChild(n.cloneNode(true)); }); b.appendChild(top);
          var acts=null;
          [].forEach.call(r.cells,function(td,i){
            if(i===M) return;
            if(td.classList.contains('act')){ acts=td; return; }
            var row=document.createElement('div'); row.className='sv'; row.innerHTML='<small>'+(hs[i]||'')+'</small>';
            var box=document.createElement('div'); row.appendChild(box); b.appendChild(row);
            // Form içeren hücre taşınır (form çalışsın), diğerleri kopyalanır (arkadaki satır bozulmasın)
            if(td.querySelector('form')) [].slice.call(td.childNodes).forEach(function(n){ take(n,box); });
            else [].forEach.call(td.childNodes,function(n){ box.appendChild(n.cloneNode(true)); });
          });
          if(acts){ var a=document.createElement('div'); a.className='sa'; b.appendChild(a); [].slice.call(acts.childNodes).forEach(function(n){ take(n,a); }); }
        });
      });
    });
    // Arama: 8'den fazla kayıt varsa listenin üstünde
    if(tb.rows.length>9){
      var s=document.createElement('input'); s.type='search'; s.className='srch'; s.placeholder='Listede ara…'; s.setAttribute('aria-label','Listede ara');
      tb.closest('.x').before(s);
      s.addEventListener('input',function(){ var q=s.value.toLocaleLowerCase('tr'); [].forEach.call(tb.rows,function(r,ri){ if(ri) r.hidden=q!==''&&r.textContent.toLocaleLowerCase('tr').indexOf(q)<0; }); });
    }
  });
  // "+" düğmesi: sekmedeki ilk "+ ..." ekleme formunu alttan açar
  var add=[].find.call(document.querySelectorAll('main details.add'),function(d){ return /^\s*\+/.test(d.querySelector('summary').textContent); });
  if(add){
    add.classList.add('fab-src');
    var title=add.querySelector('summary').textContent.replace(/^\s*\+\s*/,'').replace(/\s*\(.*$/,'');
    var fab=document.createElement('button'); fab.type='button'; fab.className='fab'; fab.textContent='+'; fab.setAttribute('aria-label',title);
    document.body.appendChild(fab);
    fab.addEventListener('click',function(){ openSheet(title,function(b){ [].slice.call(add.children).forEach(function(n){ if(n.tagName!=='SUMMARY') take(n,b); }); }); });
  }
  // Kayıt mesajı: telefonda altta birkaç saniye görünür
  var m=document.querySelector('main .msg:not(.warn)');
  if(m&&phone.matches){ m.classList.add('toast'); setTimeout(function(){ m.classList.add('gone'); },4500); m.addEventListener('click',function(){ m.classList.add('gone'); }); }

  // Satış formu: baskı seçilince ad, fiyat ve maliyeti doldurur
  var s=document.getElementById('sform');
  if(s){
    var G=function(k){ return s.elements.namedItem(k); };
    G('print_id').addEventListener('change',function(){ var o=this.selectedOptions[0]; if(!o||!o.value) return;
      G('title').value=o.dataset.title; if(+o.dataset.price) G('unit_price').value=o.dataset.price; G('unit_cost').value=o.dataset.cost; });
  }
})();
</script>
<script>
/* Shopier eşitleme: son eşitleme eskiyse arka planda yapılır; yeni ürün varsa bildirim hemen görünür */
(function(){
  var bx=document.getElementById('shpbox'), cs=document.querySelector('input[name=csrf]');
  if(!bx||bx.dataset.stale!=='1'||!cs) return;
  var t=new URLSearchParams(location.search).get('t')||'o';
  fetch('admin.php?shpauto=1&t='+encodeURIComponent(t)+'&csrf='+encodeURIComponent(cs.value),{credentials:'same-origin'})
    .then(function(r){ return r.json(); })
    .then(function(d){ if(!d||!d.html) return; var w=document.createElement('div'); w.innerHTML=d.html; var n=w.firstElementChild; if(n){ bx.replaceWith(n); } })
    .catch(function(){});
})();
/* Ürün ekleme: Shopier linkinden doldur */
(function(){
  var w=document.getElementById('shp'), f=document.getElementById('padd'); if(!w||!f) return;
  var u=document.getElementById('shpUrl'), b=document.getElementById('shpGo'), m=document.getElementById('shpMsg'), box=document.getElementById('shpImgs');
  var el=function(n){ return f.elements[n]; };
  var esc=function(t){ return String(t).replace(/[<>&"]/g,function(c){ return {'<':'&lt;','>':'&gt;','&':'&amp;','"':'&quot;'}[c]; }); };
  function pick(src){ el('image_url').value=src; box.querySelectorAll('button').forEach(function(x){ x.setAttribute('aria-pressed',String(x.dataset.s===src)); }); }
  function go(){
    var v=u.value.trim(); if(!v){ u.focus(); return; }
    b.disabled=true; m.textContent='Shopier okunuyor…'; m.className='hint';
    fetch('admin.php?shopier='+encodeURIComponent(v)+'&csrf='+encodeURIComponent(w.dataset.c),{credentials:'same-origin'})
      .then(function(r){ return r.json(); })
      .then(function(d){
        if(d.err){ m.textContent=d.err; m.className='hint neg'; return; }
        el('name').value=d.name; if(d.price) el('price').value=String(d.price).replace('.',',');
        el('description').value=d.description||''; el('shopier_url').value=d.url;
        box.innerHTML='';
        (d.images||[]).forEach(function(src){
          var x=document.createElement('button'); x.type='button'; x.dataset.s=src; x.title='Bu fotoğrafı kullan';
          var i=document.createElement('img'); i.src=src.replace('/pictures_large/','/pictures_small/'); i.alt=''; i.loading='lazy'; x.appendChild(i);
          x.addEventListener('click',function(){ pick(src); }); box.appendChild(x); });
        if(d.images&&d.images.length) pick(d.images[0]);
        if(d.exists){ m.innerHTML='<span class="neg">Bu Shopier ürünü sitede zaten var: '+esc(d.exists.name)+'.</span> Yine de eklerseniz sitede iki kez görünür.'; m.className='hint'; }
        else { m.innerHTML='Bilgiler geldi. '+((d.images||[]).length>1?'Sitede görünecek fotoğrafı aşağıdan seçebilirsiniz. ':'')+'Kategoriyi yazıp <b>Ürün ekle</b> ile kaydedin.'; m.className='hint pos'; }
      })
      .catch(function(){ m.textContent='Bağlantı kurulamadı. Tekrar deneyin.'; m.className='hint neg'; })
      .then(function(){ b.disabled=false; });
  }
  b.addEventListener('click',go);
  u.addEventListener('keydown',function(e){ if(e.key==='Enter'){ e.preventDefault(); go(); } });
})();
</script>
</body></html>
