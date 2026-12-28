<?php
/* Ürün galerisi, müşteri yorumları ve kategoriler: site sayfaları ile panelin ortak parçaları.
   Tablolar panel ilk açıldığında oluşur (panel-vitrin.php); o zamana kadar sayfalar galerisiz ve yorumsuz çalışır. */

// Ürün kategorileri; sitedeki sıra budur. Panelde başka bir ad yazılırsa o da listenin sonuna eklenir.
const KATEGORILER=['İsimlik ve Lamba','Çerçeve ve Hediyelik','Sofra ve Mutfak','Masaüstü ve Koleksiyon'];
function kategoriSirala($cats){
  usort($cats,function($a,$b){ $x=array_search($a,KATEGORILER,true); $y=array_search($b,KATEGORILER,true);
    return [$x===false?99:$x,$a]<=>[$y===false?99:$y,$b]; });
  return $cats;
}

/* Ürünün ana fotoğrafı dışındaki fotoğrafları (dosya adları). */
function urunFotolari($db,$pid){
  try{ $s=$db->prepare("SELECT file FROM product_images WHERE product_id=? AND file<>'' ORDER BY sort, id"); $s->execute([$pid]); return $s->fetchAll(PDO::FETCH_COLUMN); }
  catch(Throwable $e){ return []; }
}

/* Yayındaki yorumlar; ürün numarası verilirse yalnız o ürününkiler. */
function yorumlar($db,$pid=0){
  try{
    $s=$db->prepare("SELECT r.*, p.name urun, p.active urun_acik FROM reviews r LEFT JOIN products p ON p.id=r.product_id WHERE r.active=1".($pid?" AND r.product_id=?":"")." ORDER BY r.sort, r.id");
    $s->execute($pid?[$pid]:[]); return $s->fetchAll();
  }catch(Throwable $e){ return []; }
}
function yorumKart($y,$urunGoster=true){
  $alt=$y['body']!=='' ? 'Müşteri yorumu: '.$y['body'] : $y['source'].' müşteri yorumunun ekran görüntüsü';
  $o='<figure class="yorum">';
  if($y['image']!=='') $o.='<button type="button" class="yorum-g" data-buyut="/uploads/'.h($y['image']).'" aria-label="Yorumun ekran görüntüsünü büyüt"><img src="/uploads/'.h($y['image']).'" alt="'.h($alt).'" loading="lazy"></button>';
  elseif($y['body']!=='') $o.='<blockquote>'.nl2br(h($y['body'])).'</blockquote>';
  $kim=trim(($y['author']!==''?$y['author'].', ':'').$y['source'],', ');
  $o.='<figcaption>'.h($kim);
  if($urunGoster && !empty($y['urun']) && $y['urun_acik']) $o.=' · <a href="'.h(urunUrl(['id'=>$y['product_id'],'name'=>$y['urun']])).'">'.h(kisalt($y['urun'],40)).'</a>';
  return $o.'</figcaption></figure>';
}
