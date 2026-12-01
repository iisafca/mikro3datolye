<?php
/* Yılbaşı teması: üstte duyuru şeridi, başlığın altında ışık zinciri, hafif kar, şapkalı logo, karlı polaroidler.
   Panelde Özet sekmesindeki "Yılbaşı teması" kutusundan açılır/kapanır (settings: yilbasi, yilbasi_not).
   Kapalıyken siteye hiçbir şey eklenmez. Önizleme: adresin sonuna ?yilbasi=1 eklenir; yalnızca o tarayıcıda
   görünür, ?yilbasi=0 ile kapanır. index.php, urun.php ve rehber.php kullanır; admin.php panel kutusunu kullanır. */
const YB_NOT='Yılbaşı hediyeleri atölyede size özel basılıyor, yetişmesi için erken sipariş verin.';

function ybAyar($db){
  static $s=null;
  if($s===null){ try{ $s=$db->query("SELECT k,v FROM settings WHERE k IN ('yilbasi','yilbasi_not')")->fetchAll(PDO::FETCH_KEY_PAIR); }catch(Throwable $e){ $s=[]; } }
  return $s;
}
// Sayfa çıktısından önce çağrılmalı (önizleme çerezi ayarlanır)
function ybAcik($db){
  static $a=null; if($a!==null) return $a;
  $q=$_GET['yilbasi']??null;
  if($q==='1'){ setcookie('m3d_yb','1',['path'=>'/','samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]); $_COOKIE['m3d_yb']='1'; }
  elseif($q==='0'){ setcookie('m3d_yb','',['expires'=>1,'path'=>'/']); unset($_COOKIE['m3d_yb']); }
  return $a=(($_COOKIE['m3d_yb']??'')==='1') || ((ybAyar($db)['yilbasi']??'0')==='1');
}
function ybHead($db){ return ybAcik($db) ? '<link rel="stylesheet" href="/yilbasi.css?v=1">' : ''; }
// <body> açılışından hemen sonra
function ybBar($db,$link='/#urunler'){
  if(!ybAcik($db)) return '';
  $not=trim((string)(ybAyar($db)['yilbasi_not']??'')); if($not==='') $not=YB_NOT;
  return '<div class="yb-bar" role="note"><div class="wrap"><span class="yb-star" aria-hidden="true"></span><span class="yb-txt">'.h($not).'</span>'
    .'<a href="'.h($link).'">Hediye fikirleri<span aria-hidden="true"> →</span></a></div></div>'
    .'<canvas class="yb-snow" aria-hidden="true"></canvas><script src="/yilbasi.js?v=1" defer></script>';
}

/* ---------- Panel ---------- */
function yb_post($db,$a,$P){
  if($a!=='ybset') return;
  $st=$db->prepare("REPLACE INTO settings(k,v) VALUES(?,?)");
  $on=empty($_POST['yilbasi'])?'0':'1';
  $st->execute(['yilbasi',$on]); $st->execute(['yilbasi_not',mb_substr($P('yilbasi_not'),0,160)]);
  back($on==='1'?'Yılbaşı teması sitede açıldı.':'Yılbaşı teması kapatıldı.');
}
function yb_panel($C,$S){
  $on=($S['yilbasi']??'0')==='1'; $not=(string)($S['yilbasi_not']??'');
  ob_start(); ?>
<details class="add"><summary>Yılbaşı teması · <?=$on?'sitede açık':'kapalı'?></summary>
<form method="post" class="row"><?=$C?><input type="hidden" name="a" value="ybset">
<label class="ck full"><input type="checkbox" name="yilbasi" value="1"<?=$on?' checked':''?>> Sitede yılbaşı temasını göster</label>
<label class="lbl full">Üst şeritteki yazı (boş bırakılırsa hazır yazı çıkar)<input name="yilbasi_not" maxlength="160" value="<?=h($not)?>" placeholder="<?=h(YB_NOT)?>"></label>
<button>Kaydet</button>
<p class="full hint">Açıkken ana sayfa, ürün ve rehber sayfalarında üstte duyuru şeridi, ışık zinciri, hafif kar ve şapkalı logo görünür. Açmadan önce bakmak için <a href="./?yilbasi=1" target="_blank" rel="noopener">siteyi yılbaşı temasıyla açın</a>; önizleme yalnızca bu tarayıcıda görünür, <a href="./?yilbasi=0" target="_blank" rel="noopener">buradan</a> kapanır. Ocak başında kutuyu kaldırıp kaydedin.</p>
</form></details>
<?php return ob_get_clean();
}
