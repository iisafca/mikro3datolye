<?php
/* Özel gün temaları: yılbaşı, sevgililer günü, 8 Mart, bayramlar, 23 Nisan, anneler/babalar günü, 29 Ekim, öğretmenler günü.
   Her tema gününden OG_GUN (panelden değişir, varsayılan 14) gün önce kendiliğinden açılır, günü (bayramlarda son günü) bitince kapanır.
   Aynı anda iki tema denk gelirse günü önce biten gösterilir. Sitede: üstte duyuru şeridi, logoda küçük süs, kayan şerit rengi,
   uçuşan kar/kalp/yaprak/konfeti/yıldız; yılbaşında ışık zinciri, 23 Nisan ve 29 Ekim'de bayrak süsü.
   Panel: Özet > "Özel gün temaları". Önizleme: adresin sonuna ?tema=sevgililer gibi eklenir, yalnızca o tarayıcıda görünür; ?tema=0 kapatır.
   Dini bayram tarihleri her yıl değişir: OG_BAYRAM tablosuna Diyanet takvimiyle yeni yıl eklenmeli (tabloda olmayan yılda o tema atlanır). */
const OG_GUN = 14;
const OG_BAYRAM = [   // [ilk gün, gün sayısı]
  2026 => ['ramazan'=>['2026-03-20',3], 'kurban'=>['2026-05-27',4]],
  2027 => ['ramazan'=>['2027-03-09',3], 'kurban'=>['2027-05-16',4]],   // Diyanet 2027 takvimi
  2028 => ['ramazan'=>['2028-02-26',3], 'kurban'=>['2028-05-05',4]],   // tahmini, Diyanet 2028 takvimi açıklanınca kontrol edin
];

function ogTz(){ static $z=null; return $z ??= new DateTimeZone('Europe/Istanbul'); }
function ogBugun(){ return new DateTimeImmutable('today', ogTz()); }
function ogSvg($s){ return 'url("data:image/svg+xml,'.rawurlencode("<svg xmlns='http://www.w3.org/2000/svg' ".$s.'</svg>').'")'; }
function ogYildiz($cx,$cy,$r,$ic=.42){ $p=[]; for($i=0;$i<10;$i++){ $a=-M_PI/2+$i*M_PI/5; $q=$i%2?$r*$ic:$r; $p[]=round($cx+$q*cos($a),2).' '.round($cy+$q*sin($a),2); } return 'M'.implode('L',$p).'z'; }

/* Logo süsleri: [svg, konum css] */
function ogSusler(){
  static $s=null; if($s) return $s;
  $kalp="M12 21C5 16 1 12 1 7.2 1 3.8 3.6 1 7 1c2.1 0 3.8 1.1 5 2.9C13.2 2.1 14.9 1 17 1c3.4 0 6 2.8 6 6.2C23 12 19 16 12 21z";
  $cicek=''; foreach([[12,6],[17.7,10.1],[15.5,16.9],[8.5,16.9],[6.3,10.1]] as [$x,$y]) $cicek.="<circle cx='$x' cy='$y' r='4.6'/>";
  $hilal="M15 3.5A9 9 0 1 0 15 20.5 7.2 7.2 0 1 1 15 3.5z";
  return $s=[
    'sapka'=>[ogSvg("viewBox='0 0 40 33'><path d='M5 24Q8 6 25 4q11-1 11 9-6-4-6 11z' fill='#c8102e'/><path d='M17 7q4-2 8-3' stroke='#ff5a6e' stroke-width='2' fill='none' stroke-linecap='round'/><rect x='2' y='22' width='31' height='9' rx='4.5' fill='#fff'/><circle cx='35' cy='13' r='4.6' fill='#fff'/>"),
      'width:30px;height:25px;top:-14px;left:-9px;transform:rotate(-24deg)'],
    'kalp'=>[ogSvg("viewBox='-1 -1 26 24'><path d='$kalp' fill='#e11d48' stroke='#fff' stroke-width='1.6'/>"),
      'width:25px;height:23px;top:-14px;left:-11px;transform:rotate(-16deg)'],
    'cicek'=>[ogSvg("viewBox='0 0 24 24'><g fill='#ff8fc1' stroke='#fff' stroke-width='1'>$cicek</g><circle cx='12' cy='12' r='3.4' fill='#ffc531'/>"),
      'width:26px;height:26px;top:-14px;left:-11px;transform:rotate(-10deg)'],
    'hilal'=>[ogSvg("viewBox='0 0 24 24'><path d='$hilal' fill='#f2c14e'/><path d='".ogYildiz(18.6,12,3.6)."' fill='#f2c14e'/>"),
      'width:26px;height:26px;top:-15px;left:-12px;transform:rotate(-15deg)'],
    'balon'=>[ogSvg("viewBox='0 0 20 34'><path d='M10 21q-3 4 0 7t0 6' stroke='#666' stroke-width='1' fill='none'/><ellipse cx='10' cy='10' rx='8' ry='9.5' fill='#e11d48'/><path d='M8.6 19.2h2.8L10 21.4z' fill='#e11d48'/><ellipse cx='7' cy='6.5' rx='2' ry='3' fill='#fff' opacity='.55'/>"),
      'width:18px;height:31px;top:-22px;left:-8px;transform:rotate(-14deg)'],
    'papyon'=>[ogSvg("viewBox='0 0 32 16'><path d='M2 2l12 5v2L2 14zM30 2L18 7v2l12 5z' fill='#f4a261' stroke='#2b1300' stroke-width='1.2' stroke-linejoin='round'/><rect x='13' y='5' width='6' height='6' rx='1.5' fill='#e76f51' stroke='#2b1300' stroke-width='1.2'/>"),
      'width:30px;height:15px;bottom:-10px;left:50%;transform:translateX(-50%) rotate(-6deg)'],
    'bayrak'=>[ogSvg("viewBox='0 0 32 30'><path d='M1.5 1v29' stroke='#666' stroke-width='1.8'/><rect x='2.5' y='1' width='29' height='19' rx='1.5' fill='#e30a17'/><circle cx='12.5' cy='10.5' r='4.8' fill='#fff'/><circle cx='13.8' cy='10.5' r='3.85' fill='#e30a17'/><path d='".ogYildiz(19.6,10.5,2.6,.4)."' fill='#fff'/>"),
      'width:26px;height:24px;top:-19px;left:-10px;transform:rotate(-8deg)'],
    'kep'=>[ogSvg("viewBox='0 0 32 24'><path d='M7 10.5v6c0 2 4 4 9 4s9-2 9-4v-6l-9 3.6z' fill='#111827'/><path d='M16 2L31 8 16 14 1 8z' fill='#1f2937' stroke='#ffd166' stroke-width='.8'/><path d='M27 9v8' stroke='#ffd166' stroke-width='1.4'/><circle cx='27' cy='17.6' r='1.4' fill='#ffd166'/>"),
      'width:28px;height:21px;top:-14px;left:-9px;transform:rotate(-14deg)'],
    // kayan şerit ayraçları (maske, siyah)
    'a_kar'=>ogSvg("viewBox='0 0 24 24' fill='none' stroke='#000' stroke-width='2' stroke-linecap='round'><path d='M12 2v20M3.3 7l17.4 10M3.3 17L20.7 7M9 4l3 2 3-2M9 20l3-2 3 2M4 10.5l3.4-.6-1-3.3M20 13.5l-3.4.6 1 3.3M4 13.5l3.4.6-1 3.3M20 10.5l-3.4-.6 1-3.3'/>"),
    'a_kalp'=>ogSvg("viewBox='0 0 24 22'><path d='$kalp'/>"),
    'a_cicek'=>ogSvg("viewBox='0 0 24 24'><g>$cicek</g>"),
    'a_hilal'=>ogSvg("viewBox='0 0 24 24'><path d='$hilal'/><path d='".ogYildiz(18.6,12,3.6)."'/>"),
    'a_yildiz'=>ogSvg("viewBox='0 0 24 24'><path d='".ogYildiz(12,12.6,11,.45)."'/>"),
    // polaroid üstü kar
    'karkapak'=>ogSvg("viewBox='0 0 300 22' preserveAspectRatio='none'><path d='M0 12Q4 3 16 5q8-5 20 0 10-4 18 1 9-6 22-1 11-3 19 2 10-5 21 0 8-4 18 1 12-6 23 0 9-4 18 1 11-5 21 0 9-3 17 2 10-5 20 0 12-4 20 2 8-4 17 0 10-3 15 5v6q-3 4-8 2-6 6-12 1-7 5-13 0-8 6-15 1-7 4-12-1-9 6-17 0-7 5-13 0-8 5-14 1-9 5-16-1-7 6-13 1-8 4-14-1-8 6-15 0-7 5-12 0-9 6-16 1-6 4-11-1-8 5-15 0-6 4-11-1-8 5-14 0-7 3-10-3z' fill='#fff'/>"),
  ];
}

/* Temalar. a: şerit zemini, b: vurgu (link, rozet), bi: vurgu üstündeki yazı, c/ci: kayan şerit zemini/yazısı,
   p/pa: uçuşanların rengi koyu/aydınlık temada, parca: kar|kalp|yaprak|konfeti|yildiz|'' , renk: konfeti renkleri,
   susleme: isik|bayrak|'' , sus: logo süsü, ayr: kayan şerit ayracı, kapak: polaroid üstü */
function ogTanim(){
  return [
    'yilbasi'=>['ad'=>'Yılbaşı','a'=>'#14553a','b'=>'#ffc531','bi'=>'#2b1f00','c'=>'#c8102e','ci'=>'#fff6e5','p'=>'rgba(255,255,255,.9)','pa'=>'rgba(110,140,190,.7)',
      'parca'=>'kar','susleme'=>'isik','sus'=>'sapka','ayr'=>'a_kar','kapak'=>'karkapak','ikon'=>'gift',
      'pill'=>'Yeni yıla özel hediyeler','rozet'=>'Yılbaşı hediyesi','serit'=>'Yeni yıl hediyesi',
      'not'=>'Yılbaşı hediyeleri atölyede size özel basılıyor, yetişmesi için erken sipariş verin.'],
    'sevgililer'=>['ad'=>'Sevgililer Günü','a'=>'#8e1b3f','b'=>'#ffb2c8','bi'=>'#4a0f22','c'=>'#d6336c','ci'=>'#fff','p'=>'rgba(255,128,165,.8)','pa'=>'rgba(214,51,108,.55)',
      'parca'=>'kalp','sus'=>'kalp','ayr'=>'a_kalp','ikon'=>'heart',
      'pill'=>"Sevgililer Günü'ne özel",'rozet'=>'Sevgiliye hediye','serit'=>'Sevgiliye isimli hediye',
      'not'=>"Sevgililer Günü hediyeleri atölyede isme özel basılıyor, 14 Şubat'a yetişmesi için erken sipariş verin."],
    'kadinlar'=>['ad'=>'8 Mart Kadınlar Günü','a'=>'#5b2a86','b'=>'#ffc6e6','bi'=>'#3a0f45','c'=>'#7b3fa8','ci'=>'#fff','p'=>'rgba(255,175,215,.85)','pa'=>'rgba(150,70,170,.5)',
      'parca'=>'yaprak','sus'=>'cicek','ayr'=>'a_cicek','ikon'=>'gift',
      'pill'=>"8 Mart'a özel hediyeler",'rozet'=>'Kadınlar Günü','serit'=>'8 Mart hediyesi',
      'not'=>'8 Mart Dünya Kadınlar Günü için isme özel hediyeler atölyede basılıyor, erken sipariş verin.'],
    'ramazan'=>['ad'=>'Ramazan Bayramı','a'=>'#0f4c5c','b'=>'#f2c14e','bi'=>'#2b1f00','c'=>'#0f766e','ci'=>'#fff8e1','p'=>'rgba(242,193,78,.85)','pa'=>'rgba(170,120,10,.6)',
      'parca'=>'yildiz','sus'=>'hilal','ayr'=>'a_hilal','ikon'=>'gift',
      'pill'=>'Bayrama özel hediyeler','rozet'=>'Bayram hediyesi','serit'=>'Bayram hediyesi',
      'not'=>'Ramazan Bayramı hediyeleri atölyede size özel basılıyor, bayrama yetişmesi için erken sipariş verin.'],
    'cocuk'=>['ad'=>'23 Nisan','a'=>'#c8102e','b'=>'#ffc531','bi'=>'#2b1f00','c'=>'#1d4ed8','ci'=>'#fff','p'=>'#fff','pa'=>'#fff',
      'parca'=>'konfeti','renk'=>'#e30a17,#ffc531,#53dffc,#7be08a,#ff8fc1','susleme'=>'bayrak','bcolors'=>'#e30a17,#ffc531,#53dffc,#7be08a,#ff8fc1','sus'=>'balon','ayr'=>'a_yildiz','ikon'=>'star',
      'pill'=>"23 Nisan'a özel",'rozet'=>'Çocuklara hediye','serit'=>'Çocuklara isimli hediye',
      'not'=>'23 Nisan Ulusal Egemenlik ve Çocuk Bayramı kutlu olsun! Çocuklara isimli hediyeler atölyede basılıyor.'],
    'anneler'=>['ad'=>'Anneler Günü','a'=>'#9d2f52','b'=>'#ffd1dc','bi'=>'#4a0f22','c'=>'#e0607e','ci'=>'#fff','p'=>'rgba(255,190,210,.85)','pa'=>'rgba(200,70,110,.5)',
      'parca'=>'yaprak','sus'=>'cicek','ayr'=>'a_cicek','ikon'=>'heart',
      'pill'=>"Anneler Günü'ne özel",'rozet'=>'Anneye hediye','serit'=>'Anneye isimli hediye',
      'not'=>'Anneler Günü hediyeleri atölyede isme özel basılıyor, yetişmesi için erken sipariş verin.'],
    'kurban'=>['ad'=>'Kurban Bayramı','a'=>'#0f4c5c','b'=>'#f2c14e','bi'=>'#2b1f00','c'=>'#0f766e','ci'=>'#fff8e1','p'=>'rgba(242,193,78,.85)','pa'=>'rgba(170,120,10,.6)',
      'parca'=>'yildiz','sus'=>'hilal','ayr'=>'a_hilal','ikon'=>'gift',
      'pill'=>'Bayrama özel hediyeler','rozet'=>'Bayram hediyesi','serit'=>'Bayram hediyesi',
      'not'=>'Kurban Bayramı hediyeleri atölyede size özel basılıyor, bayrama yetişmesi için erken sipariş verin.'],
    'babalar'=>['ad'=>'Babalar Günü','a'=>'#1d3557','b'=>'#f4a261','bi'=>'#2b1300','c'=>'#264b7a','ci'=>'#fff','p'=>'#fff','pa'=>'#fff',
      'parca'=>'konfeti','renk'=>'#f4a261,#e9c46a,#8ecae6,#e76f51','sus'=>'papyon','ayr'=>'a_yildiz','ikon'=>'gift',
      'pill'=>"Babalar Günü'ne özel",'rozet'=>'Babaya hediye','serit'=>'Babaya isimli hediye',
      'not'=>'Babalar Günü hediyeleri atölyede isme özel basılıyor, yetişmesi için erken sipariş verin.'],
    'cumhuriyet'=>['ad'=>'29 Ekim Cumhuriyet Bayramı','a'=>'#c8102e','b'=>'#fff','bi'=>'#c8102e','c'=>'#e30a17','ci'=>'#fff','p'=>'#fff','pa'=>'#fff',
      'parca'=>'konfeti','renk'=>'#e30a17,#ffffff,#e30a17','renkA'=>'#e30a17,#b00012,#ff6b6b','susleme'=>'bayrak','bcolors'=>'#e30a17,#ffffff','sus'=>'bayrak','ayr'=>'a_yildiz','ikon'=>'star',
      'pill'=>'Cumhuriyetimiz {N} yaşında','rozet'=>'29 Ekim','serit'=>'29 Ekim Cumhuriyet Bayramı','link'=>'Ürünlere göz atın',
      'not'=>'Cumhuriyetimizin {N}. yılı kutlu olsun!'],
    'ogretmenler'=>['ad'=>'Öğretmenler Günü','a'=>'#234036','b'=>'#ffd166','bi'=>'#2b1f00','c'=>'#2f5d50','ci'=>'#fff','p'=>'rgba(255,255,255,.75)','pa'=>'rgba(60,100,80,.5)',
      'parca'=>'yildiz','sus'=>'kep','ayr'=>'a_yildiz','ikon'=>'pen',
      'pill'=>"Öğretmenler Günü'ne özel",'rozet'=>'Öğretmene hediye','serit'=>'Öğretmene isimli hediye',
      'not'=>'24 Kasım Öğretmenler Günü: öğretmenlere isimli kalemlik ve masa isimliği atölyede basılıyor, erken sipariş verin.'],
  ];
}

/* Bir yılın özel günleri: key => [ilk gün, son gün] */
function ogTakvim($y){
  $d=fn($s)=>new DateTimeImmutable($s,ogTz());
  $t=[
    'yilbasi'=>[$d("$y-01-01"),$d("$y-01-01")],
    'sevgililer'=>[$d("$y-02-14"),$d("$y-02-14")],
    'kadinlar'=>[$d("$y-03-08"),$d("$y-03-08")],
    'cocuk'=>[$d("$y-04-23"),$d("$y-04-23")],
    'anneler'=>[$d("second sunday of may $y"),$d("second sunday of may $y")],
    'babalar'=>[$d("third sunday of june $y"),$d("third sunday of june $y")],
    'cumhuriyet'=>[$d("$y-10-29"),$d("$y-10-29")],
    'ogretmenler'=>[$d("$y-11-24"),$d("$y-11-24")],
  ];
  foreach(OG_BAYRAM[$y]??[] as $k=>[$g,$n]){ $a=$d($g); $t[$k]=[$a,$a->modify('+'.($n-1).' day')]; }
  return $t;
}

function ogAyar($db){
  static $s=null;
  if($s===null){ try{ $s=$db->query("SELECT k,v FROM settings WHERE k LIKE 'ozelgun%' OR k IN ('yilbasi','yilbasi_not')")->fetchAll(PDO::FETCH_KEY_PAIR); }catch(Throwable $e){ $s=[]; } }
  return $s;
}
function ogGun($S){ $n=(int)($S['ozelgun_gun']??OG_GUN); return $n>=1&&$n<=45?$n:OG_GUN; }
function ogKapali($S){ return array_filter(explode(',',(string)($S['ozelgun_kapali']??''))); }

/* Bir temanın bugünden sonraki (ya da süren) penceresi: [başlangıç, ilk gün, son gün] */
function ogPencere($k,$S,$bugun=null){
  $bugun??=ogBugun(); $y=(int)$bugun->format('Y'); $g=ogGun($S);
  foreach([$y,$y+1] as $yy){ $t=ogTakvim($yy)[$k]??null; if($t && $t[1]>=$bugun) return [$t[0]->modify("-$g day"),$t[0],$t[1]]; }
  return null;
}

/* Ayarlara göre bugün açık olan temanın anahtarı ('' = yok). Önizleme çerezine bakmaz. */
function ogSec($S,$bugun=null){
  $bugun??=ogBugun(); $T=ogTanim();
  // "şimdiden aç": ozelgun_erken = anahtar|son gün (eski yılbaşı anahtarı da sayılır); son günden sonra kendiliğinden biter
  if(isset($S['ozelgun_mod'])){ [$e,$son]=explode('|',(string)($S['ozelgun_erken']??'').'|'); }
  else { $e=(($S['yilbasi']??'0')==='1')?'yilbasi':''; $son=''; }
  if($e!=='' && isset($T[$e])){
    if($son===''){ $p=ogPencere($e,$S,$bugun); $son=($p && $p[0]<=$bugun->modify('+60 day'))?$p[2]->format('Y-m-d'):''; }  // eski anahtar: yalnız yaklaşan pencere
    if($son!=='' && $bugun->format('Y-m-d')<=$son) return $e;
  }
  if(($S['ozelgun_mod']??'oto')!=='oto') return '';
  $kapali=ogKapali($S); $k=''; $en=null;
  foreach($T as $kk=>$_){ if(in_array($kk,$kapali,true)) continue;
    $p=ogPencere($kk,$S,$bugun); if($p && $p[0]<=$bugun && (!$en || $p[2]<$en)){ $en=$p[2]; $k=$kk; } }
  return $k;
}

/* Şu an gösterilecek tema (dizi) ya da null. Sayfa çıktısından önce çağrılmalı (önizleme çerezi ayarlanır). */
function ogAktif($db){
  static $a=false; if($a!==false) return $a;
  $T=ogTanim(); $S=ogAyar($db); $bugun=ogBugun();
  // önizleme çerezi
  $q=$_GET['tema']??(isset($_GET['yilbasi'])?($_GET['yilbasi']==='1'?'yilbasi':'0'):null);
  if($q!==null){
    if(isset($T[$q])){ setcookie('m3d_og',$q,['path'=>'/','samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]); $_COOKIE['m3d_og']=$q; }
    else { setcookie('m3d_og','',['expires'=>1,'path'=>'/']); unset($_COOKIE['m3d_og']); }
  }
  $k=$_COOKIE['m3d_og']??'';
  if(!isset($T[$k])) $k=ogSec($S,$bugun);
  if($k==='') return $a=null;
  $t=$T[$k]+['key'=>$k,'renk'=>'','renkA'=>'','susleme'=>'','bcolors'=>'','kapak'=>'','link'=>'Hediye fikirleri'];
  $p=ogPencere($k,$S,$bugun); $N=(int)($p?$p[1]->format('Y'):$bugun->format('Y'))-1923;
  $not=trim((string)($S['ozelgun_not_'.$k]??($k==='yilbasi'&&!isset($S['ozelgun_mod'])?($S['yilbasi_not']??''):'')));
  if($not!=='') $t['not']=$not;
  foreach(['not','pill','rozet','serit'] as $f) $t[$f]=str_replace('{N}',(string)$N,$t[$f]);
  return $a=$t;
}

function ogHead($db){
  $t=ogAktif($db); if(!$t) return '';
  $Su=ogSusler();
  $css=':root{--og-a:'.$t['a'].';--og-b:'.$t['b'].';--og-bi:'.$t['bi'].';--og-c:'.$t['c'].';--og-ci:'.$t['ci'].';--og-p:'.$t['p'].';--og-pa:'.$t['pa'].';--og-ayr:'.$Su[$t['ayr']].'}';
  if($t['sus']) $css.='.logo .mark::after{content:"";'.$Su[$t['sus']][1].';background:'.$Su[$t['sus']][0].' center/contain no-repeat}';
  if($t['kapak']) $css.='.hero-art .pola::before{content:"";background:'.$Su[$t['kapak']].' 0 0/100% 100% no-repeat}';
  return '<link rel="stylesheet" href="/ozelgun.css?v=1"><style>'.$css.'</style>';
}
// <body> açılışından hemen sonra
function ogBar($db,$link='/#urunler'){
  $t=ogAktif($db); if(!$t) return '';
  return '<div class="og-bar" role="note"><div class="wrap"><span class="og-star" aria-hidden="true"></span><span class="og-txt">'.h($t['not']).'</span>'
    .'<a href="'.h($link).'">'.h($t['link']).'<span aria-hidden="true"> →</span></a></div></div>'
    .'<canvas class="og-fx" aria-hidden="true" data-p="'.h($t['parca']).'" data-renk="'.h($t['renk']).'" data-renka="'.h($t['renkA']?:$t['renk']).'"'
    .' data-sus="'.h($t['susleme']).'" data-bc="'.h($t['bcolors']).'"></canvas><script src="/ozelgun.js?v=1" defer></script>';
}

/* ---------- Panel ---------- */
function og_post($db,$a,$P){
  if($a!=='ogset') return;
  $T=ogTanim(); $st=$db->prepare("REPLACE INTO settings(k,v) VALUES(?,?)");
  $mod=$P('ozelgun_mod')==='kapali'?'kapali':'oto';
  $on=(array)($_POST['og_on']??[]); $kapali=array_values(array_filter(array_keys($T),fn($k)=>empty($on[$k])));
  $erken=$P('ozelgun_erken'); $p=isset($T[$erken])?ogPencere($erken,['ozelgun_gun'=>$P('ozelgun_gun')]):null; $erken=$p?$erken.'|'.$p[2]->format('Y-m-d'):'';
  $g=max(1,min(45,(int)$P('ozelgun_gun')?:OG_GUN));
  $st->execute(['ozelgun_mod',$mod]); $st->execute(['ozelgun_gun',(string)$g]);
  $st->execute(['ozelgun_kapali',implode(',',$kapali)]); $st->execute(['ozelgun_erken',$erken]);
  $st->execute(['yilbasi','0']);
  foreach($T as $k=>$_) $st->execute(['ozelgun_not_'.$k,mb_substr(trim((string)($_POST['og_not'][$k]??'')),0,160)]);
  back($mod==='kapali'&&$erken===''?'Özel gün temaları kapatıldı.':'Özel gün temaları kaydedildi.');
}
function og_panel($C,$S){
  $T=ogTanim(); $bugun=ogBugun(); $yeni=isset($S['ozelgun_mod']);
  $mod=$S['ozelgun_mod']??'oto'; $kapali=ogKapali($S); $g=ogGun($S);
  [$e,$son]=explode('|',(string)($S['ozelgun_erken']??'').'|');
  $erken=$yeni?($son!==''&&$bugun->format('Y-m-d')>$son?'':$e):(($S['yilbasi']??'0')==='1'?'yilbasi':'');
  $ay=['','Oca','Şub','Mar','Nis','May','Haz','Tem','Ağu','Eyl','Eki','Kas','Ara'];
  $tr=fn($d)=>$d->format('j').' '.$ay[(int)$d->format('n')];
  $simdi=ogSec($S,$bugun);   // önizleme çerezi hariç
  ob_start(); ?>
<details class="add"><summary>Özel gün temaları · <?=$simdi?'şu an sitede: '.h($T[$simdi]['ad']):($mod==='oto'?'otomatik, şu an tema yok':'kapalı')?></summary>
<form method="post" class="row"><?=$C?><input type="hidden" name="a" value="ogset">
<label class="lbl">Çalışma şekli<select name="ozelgun_mod"><option value="oto"<?=$mod==='oto'?' selected':''?>>Otomatik (takvime göre)</option><option value="kapali"<?=$mod==='kapali'?' selected':''?>>Kapalı</option></select></label>
<label class="lbl">Kaç gün önce açılsın<input type="number" name="ozelgun_gun" min="1" max="45" value="<?=$g?>"></label>
<label class="lbl">Bir temayı şimdiden aç<select name="ozelgun_erken"><option value="">Hayır, takvimi bekle</option><?php foreach($T as $k=>$t): ?><option value="<?=$k?>"<?=$erken===$k?' selected':''?>><?=h($t['ad'])?></option><?php endforeach; ?></select></label>
<style>.og-satir{display:grid;grid-template-columns:minmax(170px,230px) 1fr;gap:6px 14px;align-items:center;padding:10px 0;border-top:1px solid var(--line)}.og-satir .hint{margin:0}.og-satir input[type=text],.og-satir input:not([type]){grid-column:1/-1}.og-simdi b{color:var(--acc)}@media(min-width:900px){.og-satir{grid-template-columns:230px 300px 1fr}.og-satir input:not([type]){grid-column:auto}}</style>
<div class="full og-liste">
<?php foreach($T as $k=>$t): $p=ogPencere($k,$S,$bugun); $on=!in_array($k,$kapali,true); $not=(string)($S['ozelgun_not_'.$k]??($k==='yilbasi'&&!$yeni?($S['yilbasi_not']??''):'')); ?>
<div class="og-satir<?=$simdi===$k?' og-simdi':''?>">
<label class="ck"><input type="checkbox" name="og_on[<?=$k?>]" value="1"<?=$on?' checked':''?>> <b><?=h($t['ad'])?></b></label>
<span class="hint"><?=$p?'Sitede '.$tr($p[0]).' – '.$tr($p[2]).($p[2]->format('Y')!==$bugun->format('Y')?' '.$p[2]->format('Y'):''):'Tarih yok: ozelgun.php içindeki bayram tablosuna yeni yıl eklenmeli'?><?=$simdi===$k?' · <b>şu an açık</b>':''?> · <a href="./?tema=<?=$k?>" target="_blank" rel="noopener">önizle</a></span>
<input name="og_not[<?=$k?>]" maxlength="160" value="<?=h($not)?>" placeholder="<?=h(str_replace('{N}',(string)((int)($p?$p[1]->format('Y'):$bugun->format('Y'))-1923),$t['not']))?>" aria-label="<?=h($t['ad'])?> şerit yazısı">
</div>
<?php endforeach; ?>
</div>
<button>Kaydet</button>
<p class="full hint">Otomatikte her tema gününden <?=$g?> gün önce açılır, günü bitince kendiliğinden kapanır; iki tema denk gelirse önce biten gösterilir. Kutusu boş olan tema hiç açılmaz. Yazı kutuları üst şeritteki duyuruyu değiştirir, boş bırakılırsa gri yazı çıkar. "Şimdiden aç" ile seçilen tema, gününden sonra kendiliğinden kapanır. Önizleme yalnızca bu tarayıcıda görünür, <a href="./?tema=0" target="_blank" rel="noopener">buradan</a> kapanır. Dini bayram tarihleri her yıl değişir; tarih yok yazarsa haber verin.</p>
</form></details>
<?php return ob_get_clean();
}
