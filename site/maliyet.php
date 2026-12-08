<?php
/* Herkese açık 3D baskı maliyet hesaplayıcı (/maliyet-hesaplama). Veritabanı gerektirmez; hesap tarayıcıda yapılır,
   girilen değerler yalnızca ziyaretçinin kendi tarayıcısında (localStorage) saklanır. Formül paneldeki kost() ile aynıdır:
   malzeme + elektrik + makine (amortisman + bakım) + işçilik + fire payı + diğer. */
$mail = 'info@mikro3datolye.com.tr';
$ig   = 'https://www.instagram.com/mikro3datolye';
$wa   = 'https://wa.me/905346668102';
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script>
/* Analiz çerezleri yalnızca ziyaretçi kabul ederse yüklenir. */
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
function loadAnalytics(){
  if (window.__gaLoaded) return; window.__gaLoaded = true;
  var s = document.createElement('script'); s.async = true;
  s.src = 'https://www.googletagmanager.com/gtag/js?id=G-DM8M8T5C9S';
  document.head.appendChild(s);
  gtag('js', new Date()); gtag('config', 'G-DM8M8T5C9S');
}
</script>
<title>3D Baskı Maliyet Hesaplama | Mikro 3D Atölye</title>
<meta name="description" content="Ücretsiz 3D baskı maliyet hesaplayıcı: filament, elektrik, yazıcı amortismanı, bakım, işçilik ve fire payını girin; parça başı maliyeti ve önerilen satış fiyatını anında görün.">
<link rel="canonical" href="https://mikro3datolye.com.tr/maliyet-hesaplama">
<meta property="og:type" content="website">
<meta property="og:title" content="3D Baskı Maliyet Hesaplama">
<meta property="og:description" content="Filament, elektrik, makine payı, işçilik ve fireyle 3D baskının gerçek maliyetini ve önerilen satış fiyatını hesaplayın.">
<meta property="og:url" content="https://mikro3datolye.com.tr/maliyet-hesaplama">
<meta name="color-scheme" content="dark light">
<meta name="theme-color" content="#1b1931" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#f5edda" media="(prefers-color-scheme: light)">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/app-icon.php?s=180&amp;v=2">
<script>(function(){var d=document.documentElement,K="m3d_tema",C={dark:"#1b1931",light:"#f5edda"};function sys(){return window.matchMedia&&matchMedia("(prefers-color-scheme: light)").matches?"light":"dark"}function bar(){var t=d.getAttribute("data-theme"),m=document.querySelectorAll("meta[name=theme-color]");for(var i=0;i<m.length;i++)m[i].content=t?C[t]:(/light/.test(m[i].media)?C.light:C.dark)}var s=null;try{s=localStorage.getItem(K)}catch(e){}if(s==="light"||s==="dark"){d.setAttribute("data-theme",s);bar()}window.temaDegis=function(){var n=(d.getAttribute("data-theme")||sys())==="light"?"dark":"light";try{if(n===sys()){d.removeAttribute("data-theme");localStorage.removeItem(K)}else{d.setAttribute("data-theme",n);localStorage.setItem(K,n)}}catch(e){d.setAttribute("data-theme",n)}bar()}})();</script>
<link rel="stylesheet" href="/site.css?v=13">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"WebApplication","name":"3D Baskı Maliyet Hesaplama","url":"https://mikro3datolye.com.tr/maliyet-hesaplama","applicationCategory":"BusinessApplication","operatingSystem":"Web","inLanguage":"tr","offers":{"@type":"Offer","price":"0","priceCurrency":"TRY"},"publisher":{"@type":"Organization","name":"Mikro 3D Atölye","url":"https://mikro3datolye.com.tr/"}}</script>
<style>
.mh{background:var(--paper);padding:52px 0 80px}
.mh .wrap{max-width:1080px}
.mh h1{font-size:clamp(1.9rem,5vw,3rem);margin-bottom:12px}
.mh .lead{color:var(--mut);max-width:62ch;margin-bottom:30px}
.mh-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:26px;align-items:start}
@media(max-width:860px){.mh-grid{grid-template-columns:1fr}}
.mh fieldset{border:2px solid var(--line);border-radius:var(--r);padding:16px 18px 18px;margin:0 0 16px;background:var(--ice)}
.mh legend{font:800 1.15rem/1 var(--f-disp);letter-spacing:.04em;text-transform:uppercase;padding:0 6px}
.mh .f{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
.mh label{display:flex;flex-direction:column;gap:5px;font-size:.86rem;font-weight:600;color:var(--mut)}
.mh input{font:500 1rem/1.2 var(--f-body);color:var(--text);background:var(--bg);border:2px solid var(--line);border-radius:8px;padding:10px 11px;width:100%;min-width:0}
.mh input:focus{outline:none;border-color:var(--sun)}
.mh .hint{font-size:.84rem;color:var(--mut);margin-top:10px;line-height:1.5}
.mh .rw{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr) minmax(0,1fr) 34px;gap:8px;align-items:end;margin-bottom:8px}
.mh .rx{background:none;border:0;color:var(--mut);font-size:1.5rem;line-height:1;cursor:pointer;height:42px}
.mh .rx:hover{color:var(--pink)}
.mh .add{background:none;border:2px dashed var(--line);color:var(--text);border-radius:8px;padding:8px 12px;font:600 .9rem var(--f-body);cursor:pointer}
.mh .add:hover{border-color:var(--sun)}
.res{position:sticky;top:90px;border:2px solid var(--line);border-radius:var(--r);background:var(--ice);padding:20px 20px 22px}
.res h2{font-size:1.5rem;margin-bottom:14px}
.res table{width:100%;border-collapse:collapse;font-size:.95rem}
.res td{padding:7px 0;border-bottom:1px solid var(--line);vertical-align:top}
.res td:last-child{text-align:right;font-weight:700;white-space:nowrap}
.res td small{display:block;color:var(--mut);font-weight:400;font-size:.8rem}
.res .bar{height:5px;border-radius:3px;background:var(--sun);margin-top:5px;opacity:.75}
.res .tot td{border-bottom:0;padding-top:12px;font:800 1.45rem/1 var(--f-disp);letter-spacing:.02em}
.res .tot td:last-child{color:var(--sun-t)}
.res .per td{border-bottom:0;font-weight:700}
.res .no{color:var(--mut);font-weight:400}
.price{margin-top:18px;border-top:2px solid var(--line);padding-top:16px}
.price h3{font-size:1.2rem;margin-bottom:10px}
.price .f{grid-template-columns:repeat(3,minmax(0,1fr))}
.price .out{margin-top:14px;line-height:1.7}
.price .big{font:800 2rem/1 var(--f-disp);color:var(--sun-t);display:block;margin:4px 0 6px}
.pos{color:#5bd08a}.neg{color:var(--pink-t)}
[data-theme=light] .pos{color:#16803c}
.acts2{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
.faq{max-width:760px;margin-top:56px}
.faq h2{font-size:clamp(1.3rem,3vw,1.7rem);margin:34px 0 10px}
.faq p{color:var(--text);max-width:68ch}
.faq p+p{margin-top:10px}
.back{display:inline-block;margin-top:40px;font-weight:700}
.gz{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;text-align:center;border:2px dashed var(--line);border-radius:var(--r);padding:22px 16px;margin-bottom:16px;background:var(--ice);cursor:pointer;color:var(--text);transition:border-color .15s,background .15s}
.gz:hover,.gz.ust{border-color:var(--sun)}
.gz.ust{background:var(--s-high)}
.gz b{font:800 1.25rem/1.1 var(--f-disp);letter-spacing:.04em;text-transform:uppercase}
.gz small{color:var(--mut);font-size:.84rem;max-width:52ch}
.gz input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
.gmsg{margin:-6px 0 16px;font-size:.9rem;line-height:1.5;padding:10px 14px;border-radius:8px;background:var(--ice);border-left:4px solid var(--sun)}
.gmsg.hata{border-left-color:var(--pink)}
.gmsg[hidden]{display:none}
.mbar{display:none}
@media(max-width:860px){
  .res{position:static;scroll-margin-top:80px}
  .mbar{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:40;justify-content:space-between;align-items:center;gap:12px;padding:12px 18px calc(12px + env(safe-area-inset-bottom));background:var(--s-high);color:var(--text);text-decoration:none;box-shadow:0 -4px 14px rgba(0,0,0,.25);font-size:.9rem}
  .mbar b{font:800 1.35rem/1 var(--f-disp);color:var(--sun-t)}
  .mbar[hidden]{display:none}
  body.has-mbar footer{padding-bottom:80px}
}
</style>
</head><body class="noburger">

<header class="top"><div class="wrap">
  <a class="logo" href="/" aria-label="Mikro 3D Atölye ana sayfa"><span class="mark" aria-hidden="true"></span><span><b>Mikro 3D Atölye</b><small>Kişiye özel 3D baskı</small></span></a>
  <nav aria-label="Ana menü"><a href="/#urunler">Ürünler</a><a href="/#ozel">Özel sipariş</a><a href="/#atolye">Atölye</a></nav>
  <button class="theme-btn" type="button" onclick="temaDegis()" aria-label="Açık ya da koyu temaya geç" title="Açık / koyu tema"><svg class="i-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="i-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg></button>
</div></header>

<main class="mh"><div class="wrap">
  <h1>3D Baskı Maliyet Hesaplama</h1>
  <p class="lead">Bir baskının gerçek maliyeti yalnızca filament değildir. Elektrik, yazıcının yıpranması, bakım, emeğiniz ve çöpe giden baskılar da hesaba girer. Değerlerinizi girin, maliyet ve önerilen satış fiyatı anında hesaplansın. Girdikleriniz yalnızca bu tarayıcıda saklanır, bize gönderilmez.</p>

  <form id="mf" class="mh-grid" onsubmit="return false" autocomplete="off">
  <div>
    <label class="gz" id="gz"><b>G-code ile doldur</b><span>Dosyayı buraya sürükleyin ya da dokunup seçin</span>
      <small>Bambu Studio, OrcaSlicer, PrusaSlicer, Cura ve Simplify3D dosyalarından gram ve baskı süresi okunur. Dilimlenmiş .gcode.3mf da olur. Dosya bu cihazda okunur, hiçbir yere yüklenmez.</small>
      <input type="file" id="gfile" accept=".gcode,.gco,.g,.3mf,text/plain"></label>
    <p class="gmsg" id="gmsg" role="status" hidden></p>

    <fieldset><legend>Malzeme</legend>
      <div id="rows"></div>
      <button type="button" class="add" id="radd">+ Malzeme / renk ekle</button>
      <p class="hint">Gramı dilimleyicinin (Bambu Studio, OrcaSlicer, Cura, PrusaSlicer) gösterdiği filament ağırlığından alın. Çok renkli baskıda her renk için ayrı satır açın.</p>
    </fieldset>

    <fieldset><legend>Baskı</legend>
      <div class="f">
        <label>Baskı süresi (saat)<input name="saat" inputmode="decimal" placeholder="örn. 3"></label>
        <label>+ dakika<input name="dk" inputmode="decimal" placeholder="örn. 20"></label>
        <label>Tablada kaç adet çıkıyor<input name="adet" type="number" min="1" value="1"></label>
      </div>
      <p class="hint">Aynı tablada birden fazla parça basıyorsanız tablanın toplam gram ve süresini girip adedi yazın; parça başı maliyet ayrıca gösterilir.</p>
    </fieldset>

    <fieldset><legend>Elektrik</legend>
      <div class="f">
        <label>Elektrik birim fiyatı (₺/kWh)<input name="kwh" inputmode="decimal" placeholder="faturanızdaki birim fiyat"></label>
        <label>Yazıcının ortalama gücü (W)<input name="watt" inputmode="decimal" placeholder="örn. 150"></label>
      </div>
      <p class="hint">Ortalama güç, etiketteki en yüksek güçten düşüktür. Tabla ısınırken yükselir, baskı sırasında düşer; prizli bir wattmetreyle ölçebilirsiniz.</p>
    </fieldset>

    <fieldset><legend>Makine payı</legend>
      <div class="f">
        <label>Yazıcının alış fiyatı (₺)<input name="fiyat" inputmode="decimal" placeholder="örn. 25000"></label>
        <label>Beklenen ömür (baskı saati)<input name="omur" inputmode="decimal" placeholder="örn. 5000"></label>
        <label>Bakım ve yedek parça (₺/saat)<input name="bakim" inputmode="decimal" placeholder="örn. 1,5"></label>
      </div>
      <p class="hint">Amortisman = alış fiyatı ÷ ömür: yazıcının her baskı saatinde ne kadar yıprandığı. Bakım: nozzle, tabla, kayış gibi yıllık harcamanızın yıllık baskı saatine bölümü.</p>
    </fieldset>

    <fieldset><legend>İşçilik, fire ve diğer</legend>
      <div class="f">
        <label>İşçilik ücreti (₺/saat)<input name="ucret" inputmode="decimal" placeholder="örn. 150"></label>
        <label>İşçilik süresi (dk)<input name="idk" inputmode="decimal" placeholder="hazırlık, temizlik, paket"></label>
        <label>Fire oranı (%)<input name="fire" inputmode="decimal" placeholder="örn. 5"></label>
        <label>Diğer maliyet (₺)<input name="diger" inputmode="decimal" placeholder="ambalaj, LED, mıknatıs"></label>
      </div>
      <p class="hint">İşçilik: dilimleme, tabladan alma, destek temizliği, montaj ve paketlemeye harcadığınız süre; yazıcının kendi başına bastığı süre sayılmaz. Fire: 100 baskıdan kaçı çöpe gidiyor. Sağlam ürünler, çöpe gidenlerin malzeme, elektrik ve makine maliyetini de taşır.</p>
    </fieldset>
  </div>

  <aside class="res" id="sonuc" aria-live="polite">
    <h2>Sonuç</h2>
    <table id="out"></table>
    <div class="price">
      <h3>Satış fiyatı önerisi</h3>
      <div class="f">
        <label>Hedef kâr (%)<input name="kar" inputmode="decimal" value="100"></label>
        <label>Komisyon (%)<input name="kom" inputmode="decimal" placeholder="0"></label>
        <label>Kargo (₺)<input name="kargo" inputmode="decimal" placeholder="0"></label>
      </div>
      <div class="out" id="pout"></div>
    </div>
    <div class="acts2"><button type="button" class="btn sm ghost" id="sifirla">Temizle</button></div>
  </aside>
  </form>
  <a class="mbar" id="mbar" href="#sonuc" hidden><span>Toplam maliyet<br><b id="mtot"></b></span><span>Önerilen fiyat<br><b id="mfiy"></b></span></a>

  <section class="faq">
    <h2>Hesap nasıl yapılıyor?</h2>
    <p><b>Malzeme:</b> kullanılan gram × kilogram fiyatı ÷ 1000. <b>Elektrik:</b> baskı süresi × ortalama güç (kW) × kWh fiyatı. <b>Makine payı:</b> baskı süresi × (alış fiyatı ÷ ömür + saatlik bakım). <b>İşçilik:</b> elle çalıştığınız dakika ÷ 60 × saatlik ücret.</p>
    <p><b>Fire payı:</b> baskıların %f'si başarısız oluyorsa, malzeme, elektrik ve makine toplamı × f ÷ (100 − f) eklenir. Böylece sağlam her ürün, başarısız baskıların maliyetini de karşılar.</p>
    <h2>Önerilen satış fiyatı nasıl bulunuyor?</h2>
    <p>(Parça başı maliyet + kargo) × (1 + hedef kâr) ÷ (1 − komisyon). Komisyon satış fiyatı üzerinden kesildiği için fiyat, komisyon düşüldükten sonra hedef kârınız kalacak şekilde yukarı yuvarlanır.</p>
    <h2>Hangi değerleri bilmiyorsam?</h2>
    <p>Boş bıraktığınız kalem hesaba katılmaz. Önce filament ve süreyle başlayın, sonra diğer kalemleri ekleyip maliyetin nasıl değiştiğine bakın. Bastırmak istediğiniz bir ürün varsa, fiyatını sormak için <a href="<?= e($wa) ?>" rel="noopener">WhatsApp'tan</a> yazabilirsiniz.</p>
  </section>

  <a class="back" href="/">← Ana sayfaya dön</a>
</div></main>

<footer><div class="wrap">
  <h2>Aklınızdaki ürünü birlikte tasarlayalım.</h2>
  <a class="btn light" href="<?= e($wa) ?>" rel="noopener">WhatsApp'tan yazın</a>
  <ul class="links" aria-label="İletişim">
    <li><a href="<?= e($ig) ?>" rel="noopener">Instagram</a></li>
    <li><a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a></li>
  </ul>
  <p class="copy">© <?= date('Y') ?> Mikro 3D Atölye · <button type="button" class="linkbtn" id="consent-open">Çerez tercihi</button> · <a href="/gizlilik.php">Gizlilik ve çerezler</a> · <a href="/iade-politikasi">İade politikası</a> · <a href="/stl-donustur">STL dönüştürücü</a></p>
</div></footer>

<div class="consent" id="consent" role="region" aria-label="Çerez tercihi" hidden>
  <p>Bu site, ziyaretlerin nasıl kullanıldığını anlamak için Google Analytics çerezleri kullanır. Siz kabul etmeden analiz çerezleri çalışmaz. Tercihinizi sayfanın altındaki "Çerez tercihi" bağlantısından değiştirebilirsiniz. <a href="/gizlilik.php">Ayrıntılı bilgi</a></p>
  <div class="acts"><button type="button" class="btn sm" id="consent-yes">Kabul et</button><button type="button" class="btn sm ghost" id="consent-no">Reddet</button></div>
</div>
<script>
(function(){
  var KEY='m3d_cerez', box=document.getElementById('consent');
  function get(){ try{ return localStorage.getItem(KEY); }catch(e){ return null; } }
  function set(v){ try{ localStorage.setItem(KEY,v); }catch(e){} }
  function apply(v){ if(v==='evet') loadAnalytics(); box.hidden = (v==='evet'||v==='hayir'); }
  document.getElementById('consent-yes').onclick=function(){ set('evet'); apply('evet'); };
  document.getElementById('consent-no').onclick=function(){ set('hayir'); apply('hayir'); };
  var re=document.getElementById('consent-open');
  if(re) re.onclick=function(){ box.hidden=false; box.querySelector('button').focus(); };
  apply(get());
})();
</script>
<script>
(function(){
  var f=document.getElementById('mf'), rows=document.getElementById('rows'), out=document.getElementById('out'), pout=document.getElementById('pout'), KEY='m3d_maliyet';
  // "1.250,5", "25.000" (binlik nokta) ve "1250.5" okunur
  function n(v){ v=String(v||'').trim().replace(/\s/g,'');
    if(v.indexOf(',')>-1) v=v.replace(/\./g,'').replace(',','.'); else if(/^\d{1,3}(\.\d{3})+$/.test(v)) v=v.replace(/\./g,'');
    var x=parseFloat(v); return isFinite(x)&&x>0?x:0; }
  function tl(x){ return x.toLocaleString('tr-TR',{minimumFractionDigits:2,maximumFractionDigits:2})+' ₺'; }
  function q(x){ return x.toLocaleString('tr-TR',{maximumFractionDigits:2}); }
  function esc(s){ return String(s).replace(/[&<>"]/g,function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
  function V(k){ return n(f.elements.namedItem(k).value); }

  function row(d){
    d=d||{}; var r=document.createElement('div'); r.className='rw';
    r.innerHTML='<label>Malzeme<input data-k="ad" placeholder="örn. PLA siyah"></label>'
      +'<label>Fiyat (₺/kg)<input data-k="kg" inputmode="decimal" placeholder="örn. 700"></label>'
      +'<label>Kullanılan (g)<input data-k="g" inputmode="decimal" placeholder="örn. 45"></label>'
      +'<button type="button" class="rx" aria-label="Satırı sil" title="Satırı sil">×</button>';
    r.querySelectorAll('input').forEach(function(i){ i.value=d[i.dataset.k]||''; });
    rows.appendChild(r); return r;
  }
  function mats(){ return [].map.call(rows.children,function(r){ var o={}; r.querySelectorAll('input').forEach(function(i){ o[i.dataset.k]=i.value; }); return o; }); }

  function save(){
    var d={m:mats()}; [].forEach.call(f.elements,function(i){ if(i.name) d[i.name]=i.value; });
    try{ localStorage.setItem(KEY,JSON.stringify(d)); }catch(e){}
  }
  function load(){
    var d=null; try{ d=JSON.parse(localStorage.getItem(KEY)||'null'); }catch(e){}
    rows.innerHTML='';
    if(d){ Object.keys(d).forEach(function(k){ var i=f.elements.namedItem(k); if(i&&i.name) i.value=d[k]; }); }
    ((d&&d.m&&d.m.length)?d.m:[{}]).forEach(row);
  }

  function line(ad,alt,v,ok,max){
    return '<tr><td>'+ad+(alt?'<small>'+alt+'</small>':'')+(ok&&max>0&&v>0?'<div class="bar" style="width:'+Math.max(2,Math.round(v/max*100))+'%"></div>':'')+'</td>'
      +'<td>'+(ok?tl(v):'<span class="no">girilmedi</span>')+'</td></tr>';
  }
  function calc(){
    var mc=0, gr=0, ad=[];
    mats().forEach(function(m){ var kg=n(m.kg), g=n(m.g); mc+=kg*g/1000; gr+=g; if(g&&m.ad.trim()) ad.push(esc(m.ad.trim())); });
    var h=V('saat')+V('dk')/60, adet=Math.max(1,parseInt(f.elements.namedItem('adet').value,10)||1);
    var W=V('watt'), K=V('kwh'), life=V('omur'), am=life>0?V('fiyat')/life:0, MH=am+V('bakim'), LR=V('ucret'), lm=V('idk'), FP=Math.min(50,V('fire')), ex=V('diger');
    var pc=h*W/1000*K, mh=h*MH, lb=lm/60*LR, rk=(mc+pc+mh)*FP/(100-FP), tot=mc+pc+mh+lb+rk+ex, per=tot/adet;
    var mx=Math.max(mc,pc,mh,lb,rk,ex);
    out.innerHTML=line('Malzeme',gr?q(gr)+' g'+(ad.length?' · '+ad.join(', '):''):'',mc,mc>0,mx)
      +line('Elektrik',h?q(h)+' sa'+(W?' · '+q(W)+' W':''):'',pc,W>0&&K>0,mx)
      +line('Makine payı',am>0?'amortisman '+tl(am)+'/sa':'',mh,MH>0,mx)
      +line('İşçilik',lm?q(lm)+' dk':'',lb,LR>0,mx)
      +line('Fire payı',FP?'%'+q(FP):'',rk,FP>0,mx)
      +line('Diğer','',ex,true,mx)
      +'<tr class="tot"><td>'+(adet>1?'Toplam ('+adet+' adet)':'Toplam maliyet')+'</td><td>'+tl(tot)+'</td></tr>'
      +(adet>1?'<tr class="per"><td>Parça başı</td><td>'+tl(per)+'</td></tr>':'');
    var kar=V('kar'), k=Math.min(95,V('kom'))/100, s=V('kargo'), p=(per+s)*(1+kar/100)/(1-k);
    pout.innerHTML=per>0
      ? 'Önerilen satış fiyatı'+(adet>1?' (adet)':'')+'<span class="big">'+tl(p)+'</span>'
        +(k>0?'Komisyon '+tl(p*k)+' · ':'')+(s>0?'Kargo '+tl(s)+' · ':'')+'Elinize kalan kâr <b class="pos">'+tl(p-p*k-s-per)+'</b>'
      : 'Malzeme ya da süre girince öneri burada görünür.';
    // Telefonda sonuç formun altında kalır: alttaki şerit toplamı ve öneriyi gösterir (sonuç ekrandayken gizlenir)
    document.getElementById('mtot').textContent=tl(adet>1?per:tot)+(adet>1?' /adet':'');
    document.getElementById('mfiy').textContent=per>0?tl(p):'—';
    mbOn=tot>0; mbShow();
  }
  var mb=document.getElementById('mbar'), mbOn=false, resVis=false;
  function mbShow(){ mb.hidden=!mbOn||resVis; document.body.classList.toggle('has-mbar',mbOn); }
  if('IntersectionObserver' in window) new IntersectionObserver(function(x){ resVis=x[0].isIntersecting; mbShow(); },{threshold:.25}).observe(document.getElementById('sonuc'));
  function upd(){ calc(); save(); }

  document.getElementById('radd').onclick=function(){ row().querySelector('input').focus(); upd(); };
  rows.addEventListener('click',function(e){ var x=e.target.closest('.rx'); if(!x) return;
    var r=x.closest('.rw'); if(rows.children.length>1) r.remove(); else r.querySelectorAll('input').forEach(function(i){ i.value=''; }); upd(); });
  f.addEventListener('input',upd);
  document.getElementById('sifirla').onclick=function(){ if(!confirm('Girdiğiniz tüm değerler silinsin mi?')) return;
    try{ localStorage.removeItem(KEY); }catch(e){} f.reset(); load(); calc(); };
  load(); calc();

  /* ---------- G-code'dan doldurma (dosya yalnızca tarayıcıda okunur) ---------- */
  var gz=document.getElementById('gz'), gfile=document.getElementById('gfile'), gmsg=document.getElementById('gmsg');
  function msg(t,hata){ gmsg.innerHTML=t; gmsg.className='gmsg'+(hata?' hata':''); gmsg.hidden=false; }
  function last(t,re){ var m, r=null; re=new RegExp(re.source,re.flags.indexOf('g')<0?re.flags+'g':re.flags); while((m=re.exec(t))) r=m[1]; return r; }
  function list(v){ return v==null?[]:String(v).split(/[,;]/).map(function(x){ return x.trim(); }); }
  function num(x){ x=parseFloat(String(x).replace(',','.')); return isFinite(x)?x:0; }
  // "1d 2h 3m 4s", "2 hours 5 minutes" -> saniye
  function sure(v){ if(!v) return 0; var t=0, m, re=/(\d+(?:[.,]\d+)?)\s*(days?|d|hours?|h|minutes?|mins?|m|seconds?|secs?|s)\b/gi;
    while((m=re.exec(v))){ var u=m[2].toLowerCase()[0], x=num(m[1]); t+=u==='d'?x*86400:u==='h'?x*3600:u==='m'?x*60:x; } return t; }
  var DENS={PLA:1.24,PETG:1.27,PET:1.27,ABS:1.04,ASA:1.07,TPU:1.21,PA:1.14,NYLON:1.14,PC:1.2,HIPS:1.04,PVA:1.23};
  function coz(t){
    var r={dil:'',g:[],tur:[],sn:0};
    var d=/(BambuStudio|Bambu Studio|OrcaSlicer|PrusaSlicer|SuperSlicer|QIDISlicer|ElegooSlicer|Creality ?Print|Cura|Simplify3D|ideaMaker|Slic3r|AnycubicSlicer)/i.exec(t.slice(0,4000));
    r.dil=d?d[1]:'';
    r.tur=list(last(t,/^;\s*filament_type\s*=\s*(.+)$/im));
    // Gram: doğrudan yazan dilimleyiciler
    var g=last(t,/^;\s*total filament weight \[g\]\s*[:=]\s*(.+)$/im)||last(t,/^;\s*filament used \[g\]\s*[:=]\s*(.+)$/im);
    if(g) r.g=list(g).map(num);
    else if((g=last(t,/^;\s*plastic weight\s*:\s*([\d.,]+)\s*g/im))) r.g=[num(g)];
    else {   // Uzunluktan grama: hacim (mm³) × yoğunluk (g/cm³) ÷ 1000
      var mm=null, L=last(t,/^;\s*filament used \[mm\]\s*[:=]\s*(.+)$/im);
      if(L) mm=list(L).map(num);
      else if((L=last(t,/^;\s*Filament used\s*:\s*(.+)$/im))) mm=list(L).map(function(x){ return num(x)*(/mm/i.test(x)?1:1000); });   // Cura: metre
      else if((L=last(t,/^;\s*Filament length\s*:\s*(.+)$/im))) mm=list(L).map(num);   // Simplify3D: mm
      if(mm){ var dia=list(last(t,/^;\s*filament_diameter\s*=\s*(.+)$/im)).map(num), den=list(last(t,/^;\s*filament_density\s*=\s*(.+)$/im)).map(num);
        r.g=mm.map(function(x,i){ var D=dia[i]||dia[0]||1.75, ty=(r.tur[i]||'').toUpperCase().replace(/[^A-Z]/g,''), Y=den[i]||DENS[ty]||1.24;
          return Math.PI*D*D/4*x/1000*Y; }); r.tahmin=true; }
    }
    // Süre
    var s=last(t,/total estimated time\s*[:=]\s*([^;\n]+)/i)||last(t,/^;\s*estimated printing time \(normal mode\)\s*=\s*(.+)$/im)
      ||last(t,/^;\s*estimated printing time\s*[:=]\s*(.+)$/im)||last(t,/^;\s*Build time\s*:\s*(.+)$/im)||last(t,/^;\s*Print time\s*[:=]\s*(.+)$/im);
    if(s) r.sn=sure(s);
    else if((s=last(t,/^;TIME:(\d+)\s*$/m))) r.sn=num(s);   // Cura: saniye
    return r;
  }
  // Büyük dosyalarda yalnızca baş ve son okunur (bilgiler oradadır)
  function metin(b){ var B=1<<20; if(b.size<=3*B) return b.text(); return Promise.all([b.slice(0,B).text(),b.slice(b.size-2*B).text()]).then(function(x){ return x[0]+'\n'+x[1]; }); }
  // .gcode.3mf (zip) içinden ilk plakanın G-code'u çıkarılır
  function zipGcode(file){
    return file.arrayBuffer().then(function(ab){
      var v=new DataView(ab), e=-1;
      for(var i=ab.byteLength-22;i>=Math.max(0,ab.byteLength-65557);i--) if(v.getUint32(i,true)===0x06054b50){ e=i; break; }
      if(e<0) throw new Error('zip');
      var n=v.getUint16(e+10,true), p=v.getUint32(e+16,true), ad=[], dec=new TextDecoder();
      for(var k=0;k<n;k++){
        if(v.getUint32(p,true)!==0x02014b50) break;
        var yon=v.getUint16(p+10,true), boy=v.getUint32(p+20,true), nl=v.getUint16(p+28,true), xl=v.getUint16(p+30,true), cl=v.getUint16(p+32,true), off=v.getUint32(p+42,true);
        var ad1=dec.decode(new Uint8Array(ab,p+46,nl)); if(/\.gcode$/i.test(ad1)) ad.push({ad:ad1,yon:yon,boy:boy,off:off});
        p+=46+nl+xl+cl;
      }
      if(!ad.length) return null;
      ad.sort(function(a,b){ return a.ad.localeCompare(b.ad,undefined,{numeric:true}); });
      var z=ad[0], o=z.off, bas=o+30+v.getUint16(o+26,true)+v.getUint16(o+28,true), veri=new Blob([new Uint8Array(ab,bas,z.boy)]);
      var t=z.yon===0?veri.text():z.yon===8&&'DecompressionStream' in window?new Response(veri.stream().pipeThrough(new DecompressionStream('deflate-raw'))).text():Promise.reject(new Error('sıkıştırma'));
      return t.then(function(x){ return {t:x,plaka:ad.length}; });
    });
  }
  function oku(file){
    if(!file) return;
    if(/\.bgcode$/i.test(file.name)){ msg('İkili G-code (.bgcode) okunamıyor. PrusaSlicer\'da Yazıcı ayarları → Genel → "İkili G-code" kapatılıp yeniden dışa aktarın.',true); return; }
    msg('Okunuyor: '+esc(file.name)+'…');
    var zip=/\.3mf$/i.test(file.name);
    (zip?zipGcode(file):metin(file).then(function(t){ return {t:t,plaka:1}; })).then(function(x){
      if(!x){ msg('Bu 3MF dosyasında dilimlenmiş G-code yok. Dilimleyicide önce "Dilimle", sonra "Plakayı dışa aktar / G-code dışa aktar" ile kaydedin.',true); return; }
      var r=coz(x.t), top=0; r.g.forEach(function(g){ top+=g; });
      if(!top&&!r.sn){ msg('Bu dosyada gram ya da süre bilgisi bulunamadı. Dilimleyicinin eklediği yorum satırları silinmiş olabilir.',true); return; }
      // Malzeme satırları: fiyatlar korunur, gramlar dosyadan gelir
      var eski=mats(), yeni=[];
      r.g.forEach(function(g,i){ if(g<=0.005) return; var o=eski[yeni.length]||{};
        yeni.push({ad:(r.tur[i]||(o.ad||'').replace(/ · \d+\. renk$/,'')||'Filament')+(r.g.filter(function(x){ return x>0.005; }).length>1?' · '+(i+1)+'. renk':''),kg:o.kg||'',g:String(Math.round(g*100)/100).replace('.',',')}); });
      if(yeni.length){ rows.innerHTML=''; yeni.forEach(row); }
      if(r.sn){ var dk=Math.round(r.sn/60); f.elements.namedItem('saat').value=Math.floor(dk/60); f.elements.namedItem('dk').value=dk%60; }
      upd();
      var bos=yeni.some(function(m){ return !n(m.kg); });
      msg('<b>'+esc(file.name)+'</b>'+(r.dil?' · '+esc(r.dil):'')+(x.plaka>1?' · '+x.plaka+' plakadan ilki':'')+'<br>'
        +(top?q(top)+' g'+(r.tahmin?' (uzunluktan hesaplandı)':'')+(yeni.length>1?', '+yeni.length+' renk':''):'gram bulunamadı')
        +' · '+(r.sn?Math.floor(r.sn/3600)+' sa '+Math.round(r.sn%3600/60)+' dk':'süre bulunamadı')
        +(bos?'<br>Şimdi filamentin kilogram fiyatını girin.':''));
      if(bos){ var k=rows.querySelector('input[data-k=kg]'); [].some.call(rows.querySelectorAll('input[data-k=kg]'),function(i){ if(!n(i.value)){ k=i; return true; } }); if(k) k.focus({preventScroll:true}); }
    }).catch(function(){ msg('Dosya okunamadı. G-code (.gcode) ya da dilimlenmiş .gcode.3mf dosyası seçin.',true); });
  }
  gfile.addEventListener('change',function(){ oku(gfile.files[0]); gfile.value=''; });
  ['dragenter','dragover'].forEach(function(ev){ gz.addEventListener(ev,function(e){ e.preventDefault(); gz.classList.add('ust'); }); });
  ['dragleave','drop'].forEach(function(ev){ gz.addEventListener(ev,function(){ gz.classList.remove('ust'); }); });
  gz.addEventListener('drop',function(e){ e.preventDefault(); oku(e.dataTransfer.files[0]); });
})();
</script>
</body></html>
