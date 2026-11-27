<?php
/* Atölye paneli: Linkler sekmesi. QR koddan açılan /linkler sayfasındaki düğmeler buradan düzenlenir.
   admin.php tarafından yüklenir; tek başına bir sayfa değildir. admin.php'deki h ve back yardımcılarını kullanır. */
if(!function_exists('h')){ http_response_code(404); exit; }   // doğrudan açılırsa hiçbir şey göstermez
require_once __DIR__.'/link-ortak.php';

/* Tablo yoksa oluşturur ve mevcut bağlantıları yazar (bir kez çalışır). */
function link_migrate($db,$S){
  if(($S['link_v']??'')==='1') return;
  $db->exec("CREATE TABLE IF NOT EXISTS links(
    id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(60) NOT NULL, subtitle VARCHAR(100) NOT NULL DEFAULT '',
    url VARCHAR(500) NOT NULL, icon VARCHAR(20) NOT NULL DEFAULT 'link', color VARCHAR(20) NOT NULL DEFAULT 'b-sun',
    sort INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1) CHARSET=utf8mb4");
  if(!(int)$db->query("SELECT COUNT(*) FROM links")->fetchColumn()){
    $st=$db->prepare("INSERT INTO links(title,subtitle,url,icon,color,sort) VALUES(?,?,?,?,?,?)");
    foreach(lk_defaults() as $i=>$l) $st->execute([$l['title'],$l['subtitle'],$l['url'],$l['icon'],$l['color'],($i+1)*10]);
  }
  $db->exec("REPLACE INTO settings(k,v) VALUES('link_v','1')");
}

/* Sırayı 10, 20, 30… olarak yeniden yazar. */
function link_resort($db){
  $ids=$db->query("SELECT id FROM links ORDER BY sort, id")->fetchAll(PDO::FETCH_COLUMN);
  $st=$db->prepare("UPDATE links SET sort=? WHERE id=?"); foreach($ids as $i=>$id) $st->execute([($i+1)*10,$id]);
}

function link_post($db,$a,$id,$P){
  if(!in_array($a,['ladd','ledit','ltog','ldel','lup','ldown','lset'],true)) return;
  if($a==='lset'){
    $st=$db->prepare("REPLACE INTO settings(k,v) VALUES(?,?)");
    $st->execute(['lk_sub', mb_substr($P('lk_sub'),0,120)]);
    $st->execute(['lk_note',mb_substr(str_replace("\r",'',(string)($_POST['lk_note']??'')),0,250)]);
    back('Sayfa yazıları kaydedildi.');
  }
  if($a==='ltog'){ $db->prepare("UPDATE links SET active=1-active WHERE id=?")->execute([$id]); back('Bağlantının durumu değişti.'); }
  if($a==='ldel'){ $db->prepare("DELETE FROM links WHERE id=?")->execute([$id]); link_resort($db); back('Bağlantı silindi.'); }
  if($a==='lup'||$a==='ldown'){
    link_resort($db);
    $r=$db->prepare("SELECT sort FROM links WHERE id=?"); $r->execute([$id]); $s=(int)$r->fetchColumn();
    $q=$db->prepare($a==='lup' ? "SELECT id,sort FROM links WHERE sort<? ORDER BY sort DESC LIMIT 1" : "SELECT id,sort FROM links WHERE sort>? ORDER BY sort LIMIT 1");
    $q->execute([$s]); $o=$q->fetch();
    if($o){ $u=$db->prepare("UPDATE links SET sort=? WHERE id=?"); $u->execute([$o['sort'],$id]); $u->execute([$s,$o['id']]); }
    back();
  }
  // ladd / ledit
  $title=mb_substr($P('title'),0,60); if($title==='') back('Bağlantı adı boş olamaz.');
  $url=lk_url($P('url'));
  if($url==='') back('Adres geçersiz. https:// ile başlayan bir link, mailto: ya da tel: yazın.');
  $sub=mb_substr($P('subtitle'),0,100);
  $icon=array_key_exists($P('icon'),LK_ICONS)?$P('icon'):'link';
  $color=array_key_exists($P('color'),LK_COLORS)?$P('color'):'b-sun';
  if($a==='ladd'){
    $max=(int)$db->query("SELECT COALESCE(MAX(sort),0) FROM links")->fetchColumn();
    $db->prepare("INSERT INTO links(title,subtitle,url,icon,color,sort) VALUES(?,?,?,?,?,?)")->execute([$title,$sub,$url,$icon,$color,$max+10]);
    back('Bağlantı eklendi.');
  }
  $db->prepare("UPDATE links SET title=?,subtitle=?,url=?,icon=?,color=? WHERE id=?")->execute([$title,$sub,$url,$icon,$color,$id]);
  back('Bağlantı kaydedildi.');
}

function link_form($C,$l){
  $e=fn($k)=>h((string)($l[$k]??''));
  $o='<form method="post" class="row">'.$C.'<input type="hidden" name="a" value="'.($l?'ledit':'ladd').'">'.($l?'<input type="hidden" name="id" value="'.(int)$l['id'].'">':'');
  $o.='<label class="lbl">Düğme yazısı<input name="title" value="'.$e('title').'" maxlength="60" required placeholder="örn. Trendyol mağazası"></label>';
  $o.='<label class="lbl">Alt yazı (isteğe bağlı)<input name="subtitle" value="'.$e('subtitle').'" maxlength="100" placeholder="örn. Kargo bedava"></label>';
  $o.='<label class="lbl full">Adres<input name="url" value="'.$e('url').'" maxlength="500" required placeholder="https://..."></label>';
  $o.='<label class="lbl">Simge<select name="icon">';
  foreach(LK_ICONS as $k=>[$ad]) $o.='<option value="'.$k.'"'.(($l['icon']??'link')===$k?' selected':'').'>'.h($ad).'</option>';
  $o.='</select></label><label class="lbl">Renk<select name="color">';
  foreach(LK_COLORS as $k=>$ad) $o.='<option value="'.$k.'"'.(($l['color']??'b-sun')===$k?' selected':'').'>'.h($ad).'</option>';
  $o.='</select></label><button>'.($l?'Kaydet':'Bağlantıyı ekle').'</button></form>';
  return $o;
}

function link_page($db,$C,$S){
  $ls=$db->query("SELECT * FROM links ORDER BY sort, id")->fetchAll(); $n=count($ls); ?>
<style>
.lk-ic{display:inline-grid;place-items:center;width:34px;height:34px;border-radius:8px;vertical-align:middle;margin-right:8px}
.lk-ic .ic{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.lk-ic.b-sun{background:#ffc531;color:#2b1f00}.lk-ic.b-berry{background:#950038;color:#fff}.lk-ic.b-cyan{background:#53dffc;color:#00363f}.lk-ic.b-cream{background:#ffe7ba;color:#2b1f00}
.lk-off{opacity:.45}
.lk-url{word-break:break-all}
</style>
<p class="hint">Bu düğmeler ürünlerle gönderilen QR kodun açtığı <a href="/linkler" target="_blank" rel="noopener">mikro3datolye.com.tr/linkler</a> sayfasında görünür. QR kod hep aynı adrese gider; burada ne değiştirirseniz etiketleri yeniden basmanız gerekmez. Sayfa Google'a kapalıdır, sitenin menüsünde de yoktur.</p>
<details class="add"<?=$ls?'':' open'?>><summary>+ Yeni bağlantı</summary><?=link_form($C,null)?></details>
<div class="x"><table data-m="1" data-v="2"><tr><th>Sıra</th><th>Bağlantı</th><th>Durum</th><th></th></tr>
<?php foreach($ls as $i=>$l): ?><tr<?=$l['active']?'':' class="lk-off"'?>>
<td class="nowrap"><form method="post" class="inl"><?=$C?><input type="hidden" name="id" value="<?=(int)$l['id']?>"><button class="alt" name="a" value="lup"<?=$i?'':' disabled'?> aria-label="Yukarı taşı">↑</button><button class="alt" name="a" value="ldown"<?=$i<$n-1?'':' disabled'?> aria-label="Aşağı taşı">↓</button></form></td>
<td><span class="lk-ic <?=h($l['color'])?>"><?=lk_icon($l['icon'])?></span><b><?=h($l['title'])?></b><?=$l['subtitle']!==''?' · <small>'.h($l['subtitle']).'</small>':''?><br><small class="lk-url"><a href="<?=h($l['url'])?>" target="_blank" rel="noopener"><?=h($l['url'])?></a></small></td>
<td><?=$l['active']?'Görünüyor':'Gizli'?></td>
<td class="act"><details class="ed"><summary>Düzenle</summary><?=link_form($C,$l)?></details>
<form method="post"><?=$C?><input type="hidden" name="id" value="<?=(int)$l['id']?>"><button class="alt" name="a" value="ltog"><?=$l['active']?'Gizle':'Göster'?></button>
<button class="del" name="a" value="ldel" onclick="return confirm('Bu bağlantı silinsin mi?')">Sil</button></form></td></tr>
<?php endforeach; if(!$ls): ?><tr><td colspan="4" class="empty">Hiç bağlantı yok. Yukarıdan ekleyin.</td></tr><?php endif; ?></table></div>
<details class="add"><summary>Sayfa yazıları</summary>
<form method="post" class="row"><?=$C?><input type="hidden" name="a" value="lset">
<label class="lbl full">Başlığın altındaki yazı<input name="lk_sub" value="<?=h($S['lk_sub']??LK_SUB_DEF)?>" maxlength="120"></label>
<label class="lbl full">En alttaki not (ilk satır kalın görünür)<textarea name="lk_note" rows="3" maxlength="250"><?=h($S['lk_note']??LK_NOTE_DEF)?></textarea></label>
<button>Kaydet</button></form></details>
<p class="hint">WhatsApp için hazır mesajlı link: <b>https://wa.me/905xxxxxxxxx?text=Merhaba</b> · Telefon: <b>tel:+905xxxxxxxxx</b> · E-posta: <b>mailto:info@mikro3datolye.com.tr</b></p>
<?php }
