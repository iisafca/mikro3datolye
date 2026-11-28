<?php
/* Bağlantılar sayfası (/linkler). Ürünlerle gönderilen QR kod buraya açılır.
   Düğmeler panelin "Linkler" sekmesinden düzenlenir. Menülerde ve site haritasında yok; Google'a da kapalı (noindex). */
require 'config.php';
require 'link-ortak.php';
$L = null; $S = [];
try {
  $L = $db->query("SELECT title,subtitle,url,icon,color FROM links WHERE active=1 ORDER BY sort, id")->fetchAll();
  $S = $db->query("SELECT k,v FROM settings WHERE k IN ('lk_sub','lk_note')")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable $e) { $L = null; }   // tablo henüz yoksa (panel ilk kez açılmadan) varsayılan bağlantılar
if ($L === null) $L = lk_defaults();
$sub  = $S['lk_sub']  ?? LK_SUB_DEF;
$note = $S['lk_note'] ?? LK_NOTE_DEF;
$noteLines = array_values(array_filter(array_map('trim', explode("\n", $note)), 'strlen'));
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bağlantılar | Mikro 3D Atölye</title>
<meta name="description" content="Mikro 3D Atölye'nin web sitesi, Instagram, Shopier ve Dolap mağazaları ve WhatsApp hattı tek sayfada.">
<meta name="robots" content="noindex">
<meta name="color-scheme" content="dark light">
<meta name="theme-color" content="#1b1931" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#f5edda" media="(prefers-color-scheme: light)">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/app-icon.php?s=180&amp;v=2">
<script>(function(){var d=document.documentElement,K="m3d_tema",s=null;try{s=localStorage.getItem(K)}catch(e){}if(s==="light"||s==="dark")d.setAttribute("data-theme",s)})();</script>
<link rel="preload" href="/barlow-condensed-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/site.css?v=12">
<style>
body{min-height:100vh;min-height:100dvh;display:flex;flex-direction:column}
.lk{flex:1;width:100%;max-width:480px;margin:0 auto;padding:48px 16px 32px;text-align:center}
.lk .mark{width:84px;height:84px;margin:0 auto 18px}
.lk h1{font-size:clamp(2.2rem,9vw,2.9rem);text-transform:uppercase;color:var(--cream);letter-spacing:.04em}
.lk .sub{font:italic 600 1.1rem/1.4 var(--f-acc);color:var(--mut);margin:8px 0 30px}
.lk ul{list-style:none;margin:0;padding:0;display:grid;gap:14px}
.lk a.row{display:flex;align-items:center;gap:14px;padding:12px 16px 12px 12px;border-radius:var(--r);background:var(--s-high);color:var(--text);text-decoration:none;text-align:left;box-shadow:var(--hard);transition:transform .15s,box-shadow .15s}
.lk a.row:hover{transform:translate(2px,2px);box-shadow:2px 2px 0 var(--s-deep)}
.lk .ib{flex:none;display:grid;place-items:center;width:48px;height:48px;border-radius:10px}
.lk .ib .ic{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.lk .b-sun{background:var(--sun);color:var(--on-sun)} .lk .b-berry{background:var(--berry);color:#fff}
.lk .b-cyan{background:var(--cyan);color:var(--on-cyan)} .lk .b-cream{background:#ffe7ba;color:#2b1f00;box-shadow:inset 0 0 0 2px rgba(43,31,0,.3)}
.lk .tx{flex:1;min-width:0}
.lk .tx b{display:block;font:800 1.3rem/1.1 var(--f-disp);letter-spacing:.04em;text-transform:uppercase}
.lk .tx small{display:block;color:var(--mut);font-size:.92rem;margin-top:3px}
.lk .go{width:20px;height:20px;flex:none;fill:none;stroke:var(--mut);stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.lk .thx{margin-top:34px;color:var(--mut);font-size:.95rem}
.lk .thx b{color:var(--cream)}
</style></head><body>
<main class="lk">
  <span class="mark" aria-hidden="true"></span>
  <h1>Mikro 3D Atölye</h1>
  <?php if ($sub !== ''): ?><p class="sub"><?= h($sub) ?></p><?php else: ?><div style="height:30px"></div><?php endif; ?>
  <ul>
  <?php foreach ($L as $l): $u = lk_url($l['url']); if ($u === '') continue; $c = array_key_exists($l['color'], LK_COLORS) ? $l['color'] : 'b-sun'; ?>
    <li><a class="row" href="<?= h($u) ?>" rel="noopener"><span class="ib <?= $c ?>"><?= lk_icon($l['icon']) ?></span><span class="tx"><b><?= h($l['title']) ?></b><?php if ($l['subtitle'] !== ''): ?><small><?= h($l['subtitle']) ?></small><?php endif; ?></span><svg class="go" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg></a></li>
  <?php endforeach; ?>
  </ul>
  <?php if ($noteLines): ?><p class="thx"><b><?= h($noteLines[0]) ?></b><?php foreach (array_slice($noteLines, 1) as $n): ?><br><?= h($n) ?><?php endforeach; ?></p><?php endif; ?>
</main>
</body></html>
