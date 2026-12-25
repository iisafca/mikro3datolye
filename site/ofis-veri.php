<?php
/* Plaza ofisi için satış verisi (salt okunur, JSON). Yalnız atölyedeki ofis programı, panelde üretilen anahtarla okur.
   Anahtar: panel > Özet > "Plaza ofisi bağlantısı" (panel-ofis.php). Veritabanında yalnız özeti (sha256) durur.
   Müşteri adı, telefon ve notlar bilerek gönderilmez. Bu dosya hiçbir kaydı değiştirmez. */
require 'config.php';
date_default_timezone_set('Europe/Istanbul');
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
function ofis_cik($kod,$veri){ http_response_code($kod); echo json_encode($veri,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PARTIAL_OUTPUT_ON_ERROR); exit; }

try{
  $q=$db->prepare("SELECT v FROM settings WHERE k=?"); $q->execute(['ofis_anahtar']); $ozet=(string)$q->fetchColumn();
  $gelen=(string)($_SERVER['HTTP_X_OFIS_ANAHTAR']??'');
  if($ozet==='' || $gelen==='' || !hash_equals($ozet,hash('sha256',$gelen))){ usleep(300000); ofis_cik(403,['hata'=>'anahtar']); }

  $bas=date('Y-m-01',strtotime('first day of -12 months'));   // bu ay + önceki 12 ay
  $al=function($sql,$p=[]) use($db){ $s=$db->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); };

  $S=[]; foreach($al("SELECT k,v FROM settings WHERE k IN ('kwh_price','printer_watt','printer_price','printer_life','maint_hour','labor_rate','fail_pct')") as $r) $S[$r['k']]=(float)$r['v'];
  $parca=[]; foreach($al("SELECT rp.recipe_id, rp.amount, rp.hours, rp.pcs, m.pack_price, m.pack_size FROM recipe_parts rp LEFT JOIN materials m ON m.id=rp.material_id") as $p){
    $n=max(1,(int)$p['pcs']); $x=&$parca[$p['recipe_id']]; $x['malzeme']=($x['malzeme']??0)+((float)$p['pack_size']>0?(float)$p['amount']*$n*(float)$p['pack_price']/(float)$p['pack_size']:0); $x['saat']=($x['saat']??0)+(float)$p['hours']*$n; unset($x); }
  $sablon=[]; foreach($al("SELECT id,name,sale_price,extra_cost,labor_min FROM recipes ORDER BY name") as $r)
    $sablon[]=['ad'=>$r['name'],'fiyat'=>(float)$r['sale_price'],'malzeme'=>round($parca[$r['id']]['malzeme']??0,2),'saat'=>round($parca[$r['id']]['saat']??0,2),'iscilik_dk'=>(float)$r['labor_min'],'diger'=>(float)$r['extra_cost']];

  $mus=$al("SELECT COUNT(*) n FROM sales WHERE customer IS NOT NULL AND customer<>'' GROUP BY customer");
  ofis_cik(200,[
    'surum'=>1,'zaman'=>date('Y-m-d H:i'),'baslangic'=>$bas,
    // teslim edilmemiş ya da ödenmemiş siparişler eski de olsa gelir
    'satislar'=>$al("SELECT id, sold_on tarih, title urun, qty adet, unit_price fiyat, unit_cost maliyet, fee komisyon, shipping kargo, channel kanal, status durum, due_on termin, paid odeme, deposit kapora FROM sales WHERE sold_on>=? OR status<>'teslim' OR paid<>'odendi' ORDER BY sold_on, id",[$bas]),
    'giderler'=>$al("SELECT spent_on tarih, category tur, amount tutar FROM expenses WHERE spent_on>=? ORDER BY spent_on",[$bas]),
    'baskilar'=>$al("SELECT status durum, COUNT(*) n, SUM(hours) saat, SUM(material_cost+power_cost+machine_cost+labor_cost+risk_cost+extra_cost) maliyet FROM prints WHERE printed_on>=? GROUP BY status",[$bas]),
    'malzemeler'=>$al("SELECT name ad, kind tur, color renk, unit birim, qty kalan, min_qty esik, pack_price paket_fiyat, pack_size paket FROM materials ORDER BY kind,name"),
    'urunler'=>$al("SELECT name ad, category kategori, price fiyat FROM products WHERE active=1 ORDER BY name"),
    'sablonlar'=>$sablon,'oranlar'=>$S,
    'musteri'=>['toplam'=>count($mus),'tekrar'=>count(array_filter($mus,fn($m)=>(int)$m['n']>1))],
  ]);
}catch(Throwable $e){
  @file_put_contents(dirname(__DIR__).'/panel-hata.log',date('Y-m-d H:i:s').' ofis-veri | '.$e->getMessage()."\n",FILE_APPEND);
  ofis_cik(500,['hata'=>'sunucu']);
}
