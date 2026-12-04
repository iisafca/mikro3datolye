<?php
/* Sohbet uygulamasının simgesi (PNG, GD ile çizilir): mor zemin üstünde sarı konuşma balonu.
   s=180 | 192 | 512 renkli simge; r=1 Android durum çubuğundaki küçük tek renkli simge (beyaz balon, saydam zemin). */
if(!function_exists('imagecreatetruecolor')){ http_response_code(404); exit; }
$roz=!empty($_GET['r']); $s=$roz?96:(int)($_GET['s']??192); if(!$roz && !in_array($s,[180,192,512],true)) $s=192;

$K=4; $S=$s*$K; $im=imagecreatetruecolor($S,$S); imagesavealpha($im,true);
function rgb($im,$hex,$a=0){ return imagecolorallocatealpha($im,hexdec(substr($hex,1,2)),hexdec(substr($hex,3,2)),hexdec(substr($hex,5,2)),$a); }
// 32'lik ızgara (favicon ile aynı çizim). Renkli simgede çizim %80'e küçültülür: yuvarlak maskede kesilmez.
$O=$roz?1.0:0.8;
function u($v){ global $S,$O; return (int)round((16+($v-16)*$O)*$S/32); }
function rr($im,$x,$y,$w,$h,$r,$c){
  global $S,$O; $x1=u($x); $y1=u($y); $x2=u($x+$w); $y2=u($y+$h); $p=max(1,(int)round($r*$O*$S/32));
  imagefilledrectangle($im,$x1+$p,$y1,$x2-$p,$y2,$c); imagefilledrectangle($im,$x1,$y1+$p,$x2,$y2-$p,$c);
  foreach([[$x1+$p,$y1+$p],[$x2-$p,$y1+$p],[$x1+$p,$y2-$p],[$x2-$p,$y2-$p]] as $q) imagefilledellipse($im,$q[0],$q[1],2*$p,2*$p,$c);
}
imagealphablending($im,false);
imagefilledrectangle($im,0,0,$S,$S,$roz?rgb($im,'#000000',127):rgb($im,'#3b2f6b'));
imagealphablending($im,true);
$c=$roz?rgb($im,'#ffffff'):rgb($im,'#ffc531');
rr($im,5,8,22,14,2.5,$c);                                                     // balon
imagefilledpolygon($im,[u(9),u(20),u(9),u(27),u(16),u(20)],$c);               // balonun kuyruğu
if(!$roz){ $d=rgb($im,'#3b2f6b'); foreach([11,16,21] as $x) imagefilledellipse($im,u($x),u(15),(int)(2.6*$O*$S/32),(int)(2.6*$O*$S/32),$d); }

$out=imagecreatetruecolor($s,$s); imagealphablending($out,false); imagesavealpha($out,true);
imagecopyresampled($out,$im,0,0,0,0,$s,$s,$S,$S);
header('Content-Type: image/png'); header('Cache-Control: public, max-age=604800');
imagepng($out);
