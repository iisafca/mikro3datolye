<?php require 'config.php'; require 'urun-ortak.php'; require 'vitrin-ortak.php';
/* Google Merchant Center ürün dosyası. .htaccess, /urunler.xml adresini bu dosyaya yönlendirir.
   Merchant Center'da "Bir dosyadan ürün ekleyin" > "Planlanmış getirme" ile bu adres girilir; Google her gün çeker.
   Yayındaki ve fotoğrafı olan ürünler listelenir; panelde ya da Shopier eşitlemesiyle değişen ürünler ertesi getirmede güncellenir. */
header('Content-Type: application/xml; charset=utf-8');
function x($s){ return htmlspecialchars((string)$s,ENT_XML1|ENT_QUOTES,'UTF-8'); }
function kes($s,$n){ $s=trim(preg_replace('/[ \t]+/',' ',str_replace("\r",'',(string)$s))); return mb_strlen($s)>$n?rtrim(mb_substr($s,0,$n-1)).'…':$s; }
echo '<?xml version="1.0" encoding="UTF-8"?>',"\n";
echo '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>',"\n";
echo '<title>Mikro 3D Atölye</title><link>',x(SITE.'/'),'</link><description>Kişiye özel 3D baskı hediyelik ve dekorasyon ürünleri</description>',"\n";
foreach($db->query("SELECT * FROM products WHERE active=1 AND image IS NOT NULL AND image<>'' AND price>0 ORDER BY id") as $p){
  $desc=kes($p['description']?:$p['name'],5000);
  echo '<item>',
    '<g:id>',(int)$p['id'],'</g:id>',
    '<title>',x(kes($p['seo_title']?:$p['name'],150)),'</title>',
    '<description>',x($desc),'</description>',
    '<link>',x(SITE.urunUrl($p)),'</link>',
    '<g:image_link>',x(SITE.'/uploads/'.$p['image']),'</g:image_link>',
    implode('',array_map(fn($f)=>'<g:additional_image_link>'.x(SITE.'/uploads/'.$f).'</g:additional_image_link>',array_slice(urunFotolari($db,$p['id']),0,10))),
    '<g:availability>in_stock</g:availability>',
    '<g:price>',number_format((float)$p['price'],2,'.',''),' TRY</g:price>',
    '<g:condition>new</g:condition>',
    '<g:brand>Mikro 3D Atölye</g:brand>',
    '<g:identifier_exists>no</g:identifier_exists>',
    '<g:product_type>',x($p['category']?:'Genel'),'</g:product_type>',
    '<g:is_bundle>no</g:is_bundle>',
  '</item>',"\n";
}
echo '</channel></rss>',"\n";
