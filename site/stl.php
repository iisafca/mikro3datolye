<?php
/* Herkese açık STL dönüştürücü (/stl-donustur). Veritabanı gerektirmez; dosyalar ziyaretçinin tarayıcısında okunur ve dönüştürülür,
   sunucuya hiçbir şey yüklenmez. Sınır 50 MB.
   .bin tek bir biçim olmadığından dosyanın içeriğine bakılır: glTF (.gltf + .bin / .glb), STL (ikili/metin, uzantısı .bin olsa da),
   OBJ, PLY, 3MF tanınır. Tanınmayan .bin için ham üçgen düzenleri (36/48/50 bayt) puanlanıp en uygunu seçilir; ziyaretçi elle de değiştirebilir. */
$mail = 'info@mikro3datolye.com.tr';
$ig   = 'https://www.instagram.com/mikro3datolye';
$wa   = 'https://wa.me/905346668102';
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script>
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
<title>BIN'den STL'ye Dönüştürücü (50 MB) | Mikro 3D Atölye</title>
<meta name="description" content="Ücretsiz BIN to STL dönüştürücü: .bin, glTF (.gltf + .bin), GLB, OBJ, PLY ve 3MF dosyalarını 50 MB'a kadar STL'ye çevirin. Dosyanız yüklenmez, dönüştürme tarayıcınızda yapılır.">
<link rel="canonical" href="https://mikro3datolye.com.tr/stl-donustur">
<meta property="og:type" content="website">
<meta property="og:title" content="BIN'den STL'ye Dönüştürücü">
<meta property="og:description" content=".bin, glTF, GLB, OBJ, PLY ve 3MF dosyalarını 50 MB'a kadar STL'ye çevirin. Dosya yüklenmez, tarayıcıda dönüştürülür.">
<meta property="og:url" content="https://mikro3datolye.com.tr/stl-donustur">
<meta name="color-scheme" content="dark light">
<meta name="theme-color" content="#1b1931" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#f5edda" media="(prefers-color-scheme: light)">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/app-icon.php?s=180&amp;v=2">
<script>(function(){var d=document.documentElement,K="m3d_tema",C={dark:"#1b1931",light:"#f5edda"};function sys(){return window.matchMedia&&matchMedia("(prefers-color-scheme: light)").matches?"light":"dark"}function bar(){var t=d.getAttribute("data-theme"),m=document.querySelectorAll("meta[name=theme-color]");for(var i=0;i<m.length;i++)m[i].content=t?C[t]:(/light/.test(m[i].media)?C.light:C.dark)}var s=null;try{s=localStorage.getItem(K)}catch(e){}if(s==="light"||s==="dark"){d.setAttribute("data-theme",s);bar()}window.temaDegis=function(){var n=(d.getAttribute("data-theme")||sys())==="light"?"dark":"light";try{if(n===sys()){d.removeAttribute("data-theme");localStorage.removeItem(K)}else{d.setAttribute("data-theme",n);localStorage.setItem(K,n)}}catch(e){d.setAttribute("data-theme",n)}bar()}})();</script>
<link rel="stylesheet" href="/site.css?v=13">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"WebApplication","name":"BIN'den STL'ye Dönüştürücü","url":"https://mikro3datolye.com.tr/stl-donustur","applicationCategory":"UtilitiesApplication","operatingSystem":"Web","inLanguage":"tr","offers":{"@type":"Offer","price":"0","priceCurrency":"TRY"},"publisher":{"@type":"Organization","name":"Mikro 3D Atölye","url":"https://mikro3datolye.com.tr/"}}</script>
<style>
.st{background:var(--paper);padding:52px 0 80px}
.st .wrap{max-width:1000px}
.st h1{font-size:clamp(1.9rem,5vw,3rem);margin-bottom:12px}
.st .lead{color:var(--mut);max-width:64ch;margin-bottom:28px}
.dz{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;text-align:center;border:2px dashed var(--line);border-radius:var(--r);padding:38px 18px;background:var(--ice);cursor:pointer;color:var(--text);transition:border-color .15s,background .15s}
.dz:hover,.dz.ust{border-color:var(--sun)}
.dz.ust{background:var(--s-high)}
.dz b{font:800 1.5rem/1.1 var(--f-disp);letter-spacing:.04em;text-transform:uppercase}
.dz small{color:var(--mut);font-size:.86rem;max-width:56ch}
.dz input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
.msg{margin:16px 0 0;font-size:.95rem;line-height:1.55;padding:12px 16px;border-radius:8px;background:var(--ice);border-left:4px solid var(--sun)}
.msg.hata{border-left-color:var(--pink)}
.msg[hidden],.sn[hidden]{display:none}
.sn{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:22px;margin-top:22px;align-items:start}
@media(max-width:820px){.sn{grid-template-columns:1fr}#cv{height:290px}}
.cvw{position:relative;border:2px solid var(--line);border-radius:var(--r);background:var(--bg);overflow:hidden}
#cv{display:block;width:100%;height:380px;touch-action:none;cursor:grab}
#cv:active{cursor:grabbing}
.cvw span{position:absolute;left:12px;bottom:8px;font-size:.78rem;color:var(--mut);pointer-events:none}
.pn{border:2px solid var(--line);border-radius:var(--r);background:var(--ice);padding:18px 18px 20px}
.pn h2{font-size:1.4rem;margin-bottom:12px}
.pn table{width:100%;border-collapse:collapse;font-size:.94rem;margin-bottom:14px}
.pn td{padding:6px 0;border-bottom:1px solid var(--line);vertical-align:top}
.pn td:last-child{text-align:right;font-weight:700}
.pn label{display:flex;flex-direction:column;gap:5px;font-size:.86rem;font-weight:600;color:var(--mut);margin-bottom:12px}
.pn select{font:500 .98rem/1.2 var(--f-body);color:var(--text);background:var(--bg);border:2px solid var(--line);border-radius:8px;padding:9px 10px;width:100%}
.pn .btn{width:100%;margin-top:4px}
.pn .not{font-size:.82rem;color:var(--mut);margin-top:10px;line-height:1.5}
.faq{max-width:760px;margin-top:56px}
.faq h2{font-size:clamp(1.3rem,3vw,1.7rem);margin:34px 0 10px}
.faq p,.faq li{max-width:68ch}
.faq p+p{margin-top:10px}
.faq ul{padding-left:1.2em;margin:8px 0 0}.faq li+li{margin-top:5px}
.back{display:inline-block;margin-top:40px;font-weight:700}
</style>
</head><body class="noburger">

<header class="top"><div class="wrap">
  <a class="logo" href="/" aria-label="Mikro 3D Atölye ana sayfa"><span class="mark" aria-hidden="true"></span><span><b>Mikro 3D Atölye</b><small>Kişiye özel 3D baskı</small></span></a>
  <nav aria-label="Ana menü"><a href="/#urunler">Ürünler</a><a href="/#ozel">Özel sipariş</a><a href="/#atolye">Atölye</a></nav>
  <button class="theme-btn" type="button" onclick="temaDegis()" aria-label="Açık ya da koyu temaya geç" title="Açık / koyu tema"><svg class="i-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="i-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg></button>
</div></header>

<main class="st"><div class="wrap">
  <h1>BIN'den STL'ye Dönüştürücü</h1>
  <p class="lead">.bin dosyanızı ve diğer 3D model dosyalarını 3D yazıcının okuyacağı STL'ye çevirin. Sınır <b>50 MB</b>. Dosyanız hiçbir yere yüklenmez: dönüştürme tamamen bu cihazda, tarayıcınızda yapılır.</p>

  <label class="dz" id="dz"><b>Dosyayı seçin ya da buraya sürükleyin</b>
    <span>.bin, .gltf + .bin, .glb, .obj, .ply, .3mf, .stl · en fazla 50 MB</span>
    <small>glTF modelinde .gltf ile yanındaki .bin dosyasını birlikte seçin. Birden fazla model seçerseniz tek STL'de birleştirilir.</small>
    <input type="file" id="fin" multiple></label>
  <p class="msg" id="msg" role="status" hidden></p>

  <div class="sn" id="sn" hidden>
    <div class="cvw"><canvas id="cv" aria-label="Model önizlemesi"></canvas><span id="cvn">Döndürmek için sürükleyin</span></div>
    <div class="pn">
      <h2>Sonuç</h2>
      <table id="bil"></table>
      <label>Okuma biçimi<select id="mod"></select></label>
      <label>Ölçek (STL milimetre kabul edilir)<select id="olc">
        <option value="1">Olduğu gibi (×1)</option>
        <option value="10">Santimetreden mm'ye (×10)</option>
        <option value="25.4">İnçten mm'ye (×25,4)</option>
        <option value="1000">Metreden mm'ye (×1000)</option>
        <option value="0.1">Küçült (×0,1)</option>
      </select></label>
      <button type="button" class="btn" id="indir">STL'yi indir</button>
      <p class="not" id="not"></p>
    </div>
  </div>

  <section class="faq">
    <h2>.bin dosyası nedir, neden her biri açılmaz?</h2>
    <p>.bin "ikili veri" demektir; tek bir 3D biçimi yoktur. Bu yüzden dönüştürücü uzantıya değil dosyanın içine bakar:</p>
    <ul>
      <li><b>glTF modeli:</b> Sketchfab gibi sitelerden inen modellerde .gltf dosyasının yanında bir .bin gelir. Geometri .bin'dedir ama nasıl okunacağını .gltf söyler; ikisini birlikte seçin.</li>
      <li><b>Uzantısı .bin olan STL:</b> Bazı programlar ikili STL'yi .bin olarak kaydeder. Bu durumda dosya doğrudan tanınır.</li>
      <li><b>Ham üçgen listesi:</b> Bazı tarayıcı ve uygulamalar üçgenleri başlıksız yazar. Dönüştürücü olası düzenleri dener ve en tutarlısını seçer; önizleme bozuk görünürse "Okuma biçimi"nden diğerlerini deneyin.</li>
    </ul>
    <p>Firmware, oyun ya da disk kalıbı (.bin/.cue) gibi 3D olmayan .bin dosyaları STL'ye çevrilemez.</p>
    <h2>Ölçü neden yanlış çıkıyor?</h2>
    <p>STL'de birim yazmaz; dilimleyiciler sayıları milimetre kabul eder. glTF modelleri metre kullandığı için genellikle çok küçük görünür; dönüştürücü bunu fark edince ölçeği kendiliğinden ×1000 yapar. Tablodaki boyutlara bakıp gerekirse ölçeği değiştirin.</p>
    <h2>Desteklenmeyenler</h2>
    <p>Draco ile sıkıştırılmış glTF, FBX ve STEP dosyaları okunamaz. Bunları Blender ya da kendi programınızla STL olarak dışa aktarabilirsiniz. Modeli bastırmak isterseniz <a href="<?= e($wa) ?>" rel="noopener">WhatsApp'tan</a> yazın.</p>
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
  <p class="copy">© <?= date('Y') ?> Mikro 3D Atölye · <button type="button" class="linkbtn" id="consent-open">Çerez tercihi</button> · <a href="/gizlilik.php">Gizlilik ve çerezler</a> · <a href="/iade-politikasi">İade politikası</a> · <a href="/maliyet-hesaplama">Maliyet hesaplama</a></p>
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
  var MAX=50*1024*1024, $=function(i){ return document.getElementById(i); };
  var dz=$('dz'), fin=$('fin'), msgE=$('msg'), sn=$('sn'), cv=$('cv'), ctx=cv.getContext('2d'), modS=$('mod'), olcS=$('olc');
  var S={files:[], tris:null, ad:'model', bicim:'', oto:'', prev:null, min:null, max:null, yaw:-0.7, pitch:0.45};

  function msg(t,h){ msgE.innerHTML=t; msgE.className='msg'+(h?' hata':''); msgE.hidden=!t; }
  function esc(s){ return String(s).replace(/[&<>"]/g,function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
  function nf(x,d){ return x.toLocaleString('tr-TR',{maximumFractionDigits:d==null?2:d}); }
  function mb(b){ return b>=1048576?nf(b/1048576,1)+' MB':nf(b/1024,0)+' KB'; }
  function Hata(m){ var e=new Error(m); e.ozel=1; return e; }

  /* ---------- Üçgen deposu (9 sayı / üçgen) ---------- */
  function TB(n){ this.a=new Float32Array(Math.max(9,(n||1024)*9)); this.n=0; }
  TB.prototype.tri=function(ax,ay,az,bx,by,bz,cx,cy,cz){
    if(this.n+9>this.a.length){ var b=new Float32Array(this.a.length*2); b.set(this.a); this.a=b; }
    var a=this.a, n=this.n; a[n]=ax;a[n+1]=ay;a[n+2]=az;a[n+3]=bx;a[n+4]=by;a[n+5]=bz;a[n+6]=cx;a[n+7]=cy;a[n+8]=cz; this.n=n+9; };
  TB.prototype.ekle=function(t){ for(var i=0;i+8<t.length;i+=9) this.tri(t[i],t[i+1],t[i+2],t[i+3],t[i+4],t[i+5],t[i+6],t[i+7],t[i+8]); };
  TB.prototype.bitir=function(){ return this.a.slice(0,this.n); };

  /* ---------- Matrisler (sütun öncelikli 4×4) ---------- */
  function I4(){ return [1,0,0,0,0,1,0,0,0,0,1,0,0,0,0,1]; }
  function mul(a,b){ var r=new Array(16); for(var c=0;c<4;c++) for(var w=0;w<4;w++){ var s=0; for(var k=0;k<4;k++) s+=a[k*4+w]*b[c*4+k]; r[c*4+w]=s; } return r; }
  function det3(m){ return m[0]*(m[5]*m[10]-m[9]*m[6])-m[4]*(m[1]*m[10]-m[9]*m[2])+m[8]*(m[1]*m[6]-m[5]*m[2]); }
  var YUKARI=[1,0,0,0, 0,0,1,0, 0,-1,0,0, 0,0,0,1];   // glTF'nin Y-yukarı ekseni → STL'nin Z-yukarı ekseni
  // Köşe dizisi P (x,y,z...) ve üçgen indeksleri I; m varsa köşeler dönüştürülür, aynalayan dönüşümde yön korunur
  function agEkle(tb,P,I,m){
    var Q=P;
    if(m){ Q=new Float64Array(P.length); for(var i=0;i+2<P.length;i+=3){ var x=P[i],y=P[i+1],z=P[i+2];
      Q[i]=m[0]*x+m[4]*y+m[8]*z+m[12]; Q[i+1]=m[1]*x+m[5]*y+m[9]*z+m[13]; Q[i+2]=m[2]*x+m[6]*y+m[10]*z+m[14]; } }
    var f=m&&det3(m)<0, L=Q.length;
    for(var t=0;t+2<I.length;t+=3){ var a=I[t]*3, b=I[t+1]*3, c=I[t+2]*3; if(f){ var s=b; b=c; c=s; }
      if(a<0||b<0||c<0||a+2>=L||b+2>=L||c+2>=L) continue;
      tb.tri(Q[a],Q[a+1],Q[a+2],Q[b],Q[b+1],Q[b+2],Q[c],Q[c+1],Q[c+2]); }
  }

  /* ---------- ZIP (3MF) ---------- */
  function unzip(ab){
    var v=new DataView(ab), e=-1, out=[], dec=new TextDecoder();
    for(var i=ab.byteLength-22;i>=Math.max(0,ab.byteLength-65557);i--) if(v.getUint32(i,true)===0x06054b50){ e=i; break; }
    if(e<0) throw Hata('ZIP dosyası okunamadı.');
    var n=v.getUint16(e+10,true), p=v.getUint32(e+16,true);
    for(var k=0;k<n;k++){
      if(v.getUint32(p,true)!==0x02014b50) break;
      var yon=v.getUint16(p+10,true), boy=v.getUint32(p+20,true), nl=v.getUint16(p+28,true), xl=v.getUint16(p+30,true), cl=v.getUint16(p+32,true), off=v.getUint32(p+42,true);
      (function(ad,yon,boy,off){ out.push({ad:ad, ab:function(){
        var bas=off+30+v.getUint16(off+26,true)+v.getUint16(off+28,true), veri=new Blob([new Uint8Array(ab,bas,boy)]);
        if(yon===0) return veri.arrayBuffer();
        if(yon!==8 || !('DecompressionStream' in window)) return Promise.reject(Hata('Bu tarayıcı sıkıştırılmış dosyayı açamıyor; Chrome, Edge, Safari ya da Firefox\'un güncel sürümünü deneyin.'));
        return new Response(veri.stream().pipeThrough(new DecompressionStream('deflate-raw'))).arrayBuffer(); }}); })(dec.decode(new Uint8Array(ab,p+46,nl)),yon,boy,off);
      p+=46+nl+xl+cl;
    }
    return out;
  }

  /* ---------- Okuyucular ---------- */
  function stlIkili(ab,n,off){ var dv=new DataView(ab), tb=new TB(n);
    for(var i=0;i<n;i++){ var o=off+i*50+12; tb.tri(dv.getFloat32(o,true),dv.getFloat32(o+4,true),dv.getFloat32(o+8,true),dv.getFloat32(o+12,true),dv.getFloat32(o+16,true),dv.getFloat32(o+20,true),dv.getFloat32(o+24,true),dv.getFloat32(o+28,true),dv.getFloat32(o+32,true)); }
    return tb.bitir(); }
  function stlMetin(t){ var re=/vertex\s+(\S+)\s+(\S+)\s+(\S+)/g, v=[], m; while((m=re.exec(t))) v.push(+m[1],+m[2],+m[3]); v.length-=v.length%9; return new Float32Array(v); }
  function objOku(t){
    var P=[], I=[], L=t.split(/\r?\n/);
    for(var i=0;i<L.length;i++){ var s=L[i].trim();
      if(s.charCodeAt(0)===118 && s.charCodeAt(1)===32){ var a=s.split(/\s+/); P.push(+a[1],+a[2],+a[3]); }
      else if(s.charCodeAt(0)===102 && s.charCodeAt(1)===32){ var f=s.split(/\s+/).slice(1).map(function(x){ var k=parseInt(x,10); return k<0?P.length/3+k:k-1; });
        for(var j=1;j+1<f.length;j++) I.push(f[0],f[j],f[j+1]); }
    }
    var tb=new TB(I.length/3); agEkle(tb,P,I,null); return tb.bitir();
  }
  var PT={char:['Int8',1],int8:['Int8',1],uchar:['Uint8',1],uint8:['Uint8',1],short:['Int16',2],int16:['Int16',2],ushort:['Uint16',2],uint16:['Uint16',2],int:['Int32',4],int32:['Int32',4],uint:['Uint32',4],uint32:['Uint32',4],float:['Float32',4],float32:['Float32',4],double:['Float64',8],float64:['Float64',8]};
  function plyOku(ab){
    var u=new Uint8Array(ab), bas=new TextDecoder().decode(u.subarray(0,Math.min(u.length,65536))), k=bas.indexOf('end_header');
    if(k<0) throw Hata('PLY başlığı okunamadı.');
    var hb=new TextEncoder().encode(bas.slice(0,k+10)).length; if(u[hb]===13) hb++; if(u[hb]===10) hb++;
    var fmt='ascii', el=[], cur=null;
    bas.slice(0,k).split(/\r?\n/).forEach(function(l){ var a=l.trim().split(/\s+/);
      if(a[0]==='format') fmt=a[1];
      else if(a[0]==='element'){ cur={ad:a[1],n:+a[2],pr:[]}; el.push(cur); }
      else if(a[0]==='property'&&cur){ if(a[1]==='list') cur.pr.push({ad:a[4],liste:1,ct:a[2],it:a[3]}); else cur.pr.push({ad:a[2],t:a[1]}); } });
    var P=null, I=[], asc=fmt==='ascii', le=fmt!=='binary_big_endian', dv=new DataView(ab), o=hb, tok=null, ti=0;
    if(asc) tok=new TextDecoder().decode(u.subarray(hb)).trim().split(/\s+/);
    function oku(t){ if(asc) return +tok[ti++]; var d=PT[t]; if(!d) throw Hata('PLY veri türü tanınmadı: '+t); var v=dv['get'+d[0]](o,le); o+=d[1]; return v; }
    el.forEach(function(e){
      var isV=e.ad==='vertex', xi=-1, yi=-1, zi=-1; if(isV){ P=new Float64Array(e.n*3); e.pr.forEach(function(p,j){ if(p.ad==='x')xi=j; if(p.ad==='y')yi=j; if(p.ad==='z')zi=j; }); }
      for(var r=0;r<e.n;r++) for(var j=0;j<e.pr.length;j++){ var p=e.pr[j];
        if(p.liste){ var c=oku(p.ct), ids=[]; for(var q=0;q<c;q++) ids.push(oku(p.it));
          if(e.ad==='face'&&(p.ad==='vertex_indices'||p.ad==='vertex_index')) for(var z=1;z+1<ids.length;z++) I.push(ids[0],ids[z],ids[z+1]); }
        else { var v=oku(p.t); if(isV){ if(j===xi) P[r*3]=v; else if(j===yi) P[r*3+1]=v; else if(j===zi) P[r*3+2]=v; } } }
    });
    if(!P||!I.length) throw Hata('PLY dosyasında yüzey (face) yok; yalnızca nokta bulutu STL\'ye çevrilemez.');
    var tb=new TB(I.length/3); agEkle(tb,P,I,null); return tb.bitir();
  }
  var CT={5120:['Int8',1,127],5121:['Uint8',1,255],5122:['Int16',2,32767],5123:['Uint16',2,65535],5125:['Uint32',4,0],5126:['Float32',4,0]}, NC={SCALAR:1,VEC2:2,VEC3:3,VEC4:4,MAT4:16};
  function gltfOku(js,bufs){
    var draco=function(){ return Hata('Bu glTF modeli Draco ile sıkıştırılmış; tarayıcıda açılamıyor. Blender\'da açıp STL olarak dışa aktarabilirsiniz.'); };
    if((js.extensionsRequired||[]).indexOf('KHR_draco_mesh_compression')>-1) throw draco();
    function acc(i){ var a=js.accessors[i], nc=NC[a.type]||1, out=new Float64Array(a.count*nc); if(a.bufferView==null) return out;
      var bv=js.bufferViews[a.bufferView], dv=bufs[bv.buffer]; if(!dv) throw Hata('glTF verisi eksik.');
      var t=CT[a.componentType], st=bv.byteStride||t[1]*nc, b0=(bv.byteOffset||0)+(a.byteOffset||0), g='get'+t[0], nr=a.normalized?t[2]:0;
      for(var k=0;k<a.count;k++) for(var c=0;c<nc;c++){ var v=dv[g](b0+k*st+c*t[1],true); out[k*nc+c]=nr?Math.max(v/nr,-1):v; }
      return out; }
    function nodeM(n){ if(n.matrix) return n.matrix.slice(); var t=n.translation||[0,0,0], q=n.rotation||[0,0,0,1], s=n.scale||[1,1,1], x=q[0],y=q[1],z=q[2],w=q[3];
      var r=[1-2*(y*y+z*z),2*(x*y+z*w),2*(x*z-y*w),0, 2*(x*y-z*w),1-2*(x*x+z*z),2*(y*z+x*w),0, 2*(x*z+y*w),2*(y*z-x*w),1-2*(x*x+y*y),0, t[0],t[1],t[2],1];
      for(var c=0;c<3;c++) for(var k=0;k<3;k++) r[c*4+k]*=s[c]; return r; }
    var tb=new TB();
    function prim(p,m){
      if(p.extensions&&p.extensions.KHR_draco_mesh_compression) throw draco();
      var mode=p.mode==null?4:p.mode; if(mode<4||p.attributes.POSITION==null) return;
      var P=acc(p.attributes.POSITION), n=P.length/3, I=p.indices!=null?acc(p.indices):Float64Array.from({length:n},function(_,i){ return i; });
      if(mode===5){ var s=[]; for(var i=0;i+2<I.length;i++) s.push.apply(s,i%2?[I[i+1],I[i],I[i+2]]:[I[i],I[i+1],I[i+2]]); I=s; }
      else if(mode===6){ var f=[]; for(var j=1;j+1<I.length;j++) f.push(I[0],I[j],I[j+1]); I=f; }
      agEkle(tb,P,I,m); }
    function gez(i,pm,d){ if(d>64) return; var n=js.nodes[i], m=mul(pm,nodeM(n));
      if(n.mesh!=null) js.meshes[n.mesh].primitives.forEach(function(p){ prim(p,m); });
      (n.children||[]).forEach(function(c){ gez(c,m,d+1); }); }
    var sc=js.scenes&&js.scenes[js.scene||0];
    if(sc&&sc.nodes&&js.nodes) sc.nodes.forEach(function(i){ gez(i,YUKARI,0); });
    else (js.meshes||[]).forEach(function(me){ me.primitives.forEach(function(p){ prim(p,YUKARI); }); });
    return tb.bitir();
  }
  function b64(s){ var b=atob(s), u=new Uint8Array(b.length); for(var i=0;i<b.length;i++) u[i]=b.charCodeAt(i); return u.buffer; }
  function gltfDosya(f,digerleri){
    var js; try{ js=JSON.parse(new TextDecoder().decode(f.ab)); }catch(e){ throw Hata('.gltf dosyası okunamadı.'); }
    var bufs=(js.buffers||[]).map(function(b){
      if(!b.uri) throw Hata('glTF verisi eksik.');
      var m=/^data:[^,]*;base64,(.*)$/.exec(b.uri); if(m) return new DataView(b64(m[1]));
      var ad=decodeURIComponent(b.uri).split(/[\/\\]/).pop().toLowerCase(), d=digerleri.filter(function(x){ return x.ad.toLowerCase()===ad; })[0]
        ||(digerleri.filter(function(x){ return /\.bin$/i.test(x.ad); }).length===1&&js.buffers.length===1?digerleri.filter(function(x){ return /\.bin$/i.test(x.ad); })[0]:null);
      if(!d) throw Hata('Bu glTF modeli <b>'+esc(ad)+'</b> dosyasını da istiyor. .gltf ile birlikte onu da seçin.');
      return new DataView(d.ab); });
    return gltfOku(js,bufs);
  }
  function glbOku(ab){
    var dv=new DataView(ab), o=12, js=null, bin=null;
    while(o+8<=ab.byteLength){ var len=dv.getUint32(o,true), tip=dv.getUint32(o+4,true);
      if(tip===0x4E4F534A) js=JSON.parse(new TextDecoder().decode(new Uint8Array(ab,o+8,len)));
      else if(tip===0x004E4942) bin=new DataView(ab,o+8,len);
      o+=8+len; }
    if(!js) throw Hata('GLB dosyası okunamadı.');
    var bufs=(js.buffers||[]).map(function(b,i){ if(b.uri){ var m=/^data:[^,]*;base64,(.*)$/.exec(b.uri); if(m) return new DataView(b64(m[1])); throw Hata('GLB dışarıdaki bir dosyaya bağlı: '+esc(b.uri)); } return bin; });
    return gltfOku(js,bufs);
  }
  function tmfOku(ents){
    var mods={}, dp=new DOMParser(), anah=null;
    return Promise.all(ents.filter(function(e){ return /\.model$/i.test(e.ad); }).map(function(e){
      return e.ab().then(function(b){ var yol='/'+e.ad.replace(/\\/g,'/').replace(/^\/+/,''); mods[yol.toLowerCase()]=dp.parseFromString(new TextDecoder().decode(b),'application/xml'); }); })).then(function(){
      var ks=Object.keys(mods); if(!ks.length) return null;
      anah=mods['/3d/3dmodel.model']?'/3d/3dmodel.model':ks[0];
      var tb=new TB();
      function at(el,l){ for(var i=0;i<el.attributes.length;i++) if(el.attributes[i].localName===l) return el.attributes[i].value; return null; }
      function tf(s){ if(!s) return I4(); var v=s.trim().split(/\s+/).map(Number); return v.length===12?[v[0],v[1],v[2],0,v[3],v[4],v[5],0,v[6],v[7],v[8],0,v[9],v[10],v[11],1]:I4(); }
      function nes(yol,id,m,d){ if(d>16) return; var doc=mods[yol]; if(!doc) return;
        var o=[].filter.call(doc.getElementsByTagNameNS('*','object'),function(x){ return x.getAttribute('id')===id; })[0]; if(!o) return;
        var me=o.getElementsByTagNameNS('*','mesh')[0];
        if(me){ var vs=me.getElementsByTagNameNS('*','vertex'), P=new Float64Array(vs.length*3), ts=me.getElementsByTagNameNS('*','triangle'), I=new Float64Array(ts.length*3);
          for(var i=0;i<vs.length;i++){ P[i*3]=+vs[i].getAttribute('x'); P[i*3+1]=+vs[i].getAttribute('y'); P[i*3+2]=+vs[i].getAttribute('z'); }
          for(var j=0;j<ts.length;j++){ I[j*3]=+ts[j].getAttribute('v1'); I[j*3+1]=+ts[j].getAttribute('v2'); I[j*3+2]=+ts[j].getAttribute('v3'); }
          agEkle(tb,P,I,m); }
        [].forEach.call(o.getElementsByTagNameNS('*','component'),function(c){ var p=at(c,'path');
          nes(p?('/'+p.replace(/^\/+/,'')).toLowerCase():yol,c.getAttribute('objectid'),mul(m,tf(c.getAttribute('transform'))),d+1); });
      }
      var it=mods[anah].getElementsByTagNameNS('*','item');
      if(it.length) [].forEach.call(it,function(x){ var p=at(x,'path'); nes(p?('/'+p.replace(/^\/+/,'')).toLowerCase():anah,x.getAttribute('objectid'),tf(x.getAttribute('transform')),0); });
      else [].forEach.call(mods[anah].getElementsByTagNameNS('*','object'),function(o){ nes(anah,o.getAttribute('id'),I4(),0); });
      return tb.bitir();
    });
  }
  // Ham .bin düzenleri: [kayıt boyu, başlangıç, kayıttaki ilk köşenin yeri]
  var HAM={f12:[48,0,12,'Normal + üçgen (12 sayı, 48 bayt)'],r50:[50,0,12,'Başlıksız STL kaydı (50 bayt)'],f9:[36,0,0,'Ham üçgen listesi (9 sayı, 36 bayt)'],s84:[50,84,12,'STL, başlıktaki sayıya bakmadan (84 + 50 bayt)']};
  // Elle seçilen yanlış düzende okunamayan sayılar (NaN, çok büyük) STL'ye yazılmaz
  function hamOku(ab,mod){ var h=HAM[mod], dv=new DataView(ab), n=Math.floor((ab.byteLength-h[1])/h[0]), tb=new TB(n), f=new Float32Array(9);
    for(var i=0;i<n;i++){ var o=h[1]+i*h[0]+h[2], ok=true;
      for(var j=0;j<9;j++){ var v=dv.getFloat32(o+j*4,true); if(!(Math.abs(v)<1e7)) ok=false; f[j]=v; }
      if(ok) tb.tri(f[0],f[1],f[2],f[3],f[4],f[5],f[6],f[7],f[8]); }
    return tb.bitir(); }
  // Düzenin ne kadar tutarlı olduğu (0–1): sayılar makul mü, üçgenler gerçek mi, normaller birim mi
  function puan(ab,mod){ var h=HAM[mod], L=ab.byteLength-h[1], n=Math.floor(L/h[0]); if(n<1) return 0; if(mod!=='s84'&&L%h[0]) return 0;
    var dv=new DataView(ab), k=Math.min(n,3000), ok=0;
    function iyi(v){ var a=Math.abs(v); return isFinite(v)&&a<1e6&&(a===0||a>1e-6); }
    for(var s=0;s<k;s++){ var i=Math.floor(s*n/k), o=h[1]+i*h[0], f=[], g=true;
      for(var j=0;j<9;j++){ var v=dv.getFloat32(o+h[2]+j*4,true); if(!iyi(v)) g=false; f.push(v); }
      var cx=0,cy=0,cz=0;
      if(g){ var ux=f[3]-f[0],uy=f[4]-f[1],uz=f[5]-f[2],vx=f[6]-f[0],vy=f[7]-f[1],vz=f[8]-f[2]; cx=uy*vz-uz*vy; cy=uz*vx-ux*vz; cz=ux*vy-uy*vx; if(cx*cx+cy*cy+cz*cz===0) g=false; }
      if(g&&h[2]){ var nx=dv.getFloat32(o,true),ny=dv.getFloat32(o+4,true),nz=dv.getFloat32(o+8,true), nl=nx*nx+ny*ny+nz*nz;
        if(nl!==0){ var cl=Math.sqrt(cx*cx+cy*cy+cz*cz); if(Math.abs(nl-1)>0.05||Math.abs((nx*cx+ny*cy+nz*cz)/cl)<0.9) g=false; } }
      if(g) ok++; }
    return ok/k; }

  /* ---------- Biçimi içerikten tanıma ---------- */
  function tani(f){
    var n=f.ab.byteLength, u=new Uint8Array(f.ab,0,Math.min(n,4096)), h=new TextDecoder('latin1').decode(u);
    if(h.slice(0,4)==='glTF') return 'glb';
    if(u[0]===0x50&&u[1]===0x4b&&u[2]===3&&u[3]===4) return 'zip';
    if(/^Kaydara FBX/.test(h)) return 'fbx';
    if(/^ISO-10303/.test(h)) return 'step';
    if(/^ply\r?\n/.test(h)) return 'ply';
    if(n>=134){ var c=new DataView(f.ab).getUint32(80,true); if(c>0&&84+c*50===n) return 'stlb'; }
    if(/^\s*solid/.test(h)&&/facet|endsolid/.test(h)) return 'stla';
    if(/^\s*\{/.test(h)) return 'gltf';
    if(/^v\s+[-+\d.]/m.test(h)&&!/[\x00-\x08]/.test(h)) return 'obj';
    return 'ham';
  }
  var AD={glb:'GLB (glTF ikili)',gltf:'glTF (.gltf + .bin)',stlb:'İkili STL',stla:'Metin STL',obj:'OBJ',ply:'PLY','3mf':'3MF'};
  function enIyiHam(ab){ var en=null, ep=0; Object.keys(HAM).forEach(function(k){ var p=puan(ab,k); if(p>ep){ ep=p; en=k; } }); return {mod:en,p:ep}; }

  function dosyaOku(f,hepsi){
    var t=tani(f);
    if(t==='fbx') throw Hata('<b>'+esc(f.ad)+'</b> bir FBX dosyası; tarayıcıda okunamıyor. Blender\'da açıp STL olarak dışa aktarabilirsiniz.');
    if(t==='step') throw Hata('<b>'+esc(f.ad)+'</b> bir STEP (CAD) dosyası; tarayıcıda okunamıyor. CAD programınızdan STL olarak dışa aktarın.');
    if(t==='glb') return Promise.resolve({t:glbOku(f.ab),b:'glb'});
    if(t==='gltf') return Promise.resolve({t:gltfDosya(f,hepsi.filter(function(x){ return x!==f; })),b:'gltf'});
    if(t==='stlb') return Promise.resolve({t:stlIkili(f.ab,(f.ab.byteLength-84)/50,84),b:'stlb'});
    if(t==='stla') return Promise.resolve({t:stlMetin(new TextDecoder().decode(f.ab)),b:'stla'});
    if(t==='obj') return Promise.resolve({t:objOku(new TextDecoder().decode(f.ab)),b:'obj'});
    if(t==='ply') return Promise.resolve({t:plyOku(f.ab),b:'ply'});
    if(t==='zip'){ var z=unzip(f.ab);
      return tmfOku(z).then(function(r){ if(r) return {t:r,b:'3mf'};
        // 3MF değilse ZIP içindeki model dosyaları denenir
        var ic=z.filter(function(e){ return /\.(stl|obj|ply|glb)$/i.test(e.ad); });
        if(!ic.length) throw Hata('<b>'+esc(f.ad)+'</b> içinde 3D model bulunamadı.');
        return Promise.all(ic.map(function(e){ return e.ab().then(function(b){ return {ad:e.ad,ab:b}; }); })).then(function(fs){
          return Promise.all(fs.map(function(x){ return Promise.resolve().then(function(){ return dosyaOku(x,fs); }); })).then(function(rs){ var tb=new TB(); rs.forEach(function(r){ tb.ekle(r.t); }); return {t:tb.bitir(),b:'zip'}; }); }); }); }
    var en=enIyiHam(f.ab);
    if(!en.mod||en.p<0.9){
      var e=Hata('<b>'+esc(f.ad)+'</b> tanınan bir 3D biçimi değil.'+(/\.bin$/i.test(f.ad)?' Bir glTF modelinin parçası olabilir: yanındaki <b>.gltf</b> dosyasını da birlikte seçin. Değilse aşağıdaki "Okuma biçimi"nden diğer düzenleri deneyebilirsiniz.':''));
      e.ham=f; throw e; }
    return Promise.resolve({t:hamOku(f.ab,en.mod),b:en.mod,p:en.p});
  }

  /* ---------- Akış ---------- */
  function yukle(liste){
    var fs=[].slice.call(liste||[]); if(!fs.length) return;
    var top=fs.reduce(function(s,f){ return s+f.size; },0);
    if(top>MAX){ msg('Seçilen dosyalar '+mb(top)+'; sınır 50 MB. Daha küçük bir dosya seçin ya da modeli parçalara ayırın.',true); return; }
    msg('Okunuyor: '+fs.map(function(f){ return esc(f.name); }).join(', ')+'…');
    Promise.all(fs.map(function(f){ return f.arrayBuffer().then(function(ab){ return {ad:f.name,ab:ab,size:f.size}; }); })).then(function(x){
      S.files=x; var ana=x.filter(function(f){ return /\.(gltf|glb|3mf|stl|obj|ply)$/i.test(f.ad); })[0]||x[0];
      S.ad=ana.ad.replace(/(\.gcode)?\.[^.]+$/i,'')||'model';
      calistir('oto'); });
  }
  function calistir(mod){
    var fs=S.files; if(!fs.length) return;
    var is;
    if(mod!=='oto'){ var hf=fs.filter(function(f){ return /\.bin$/i.test(f.ad); }).sort(function(a,b){ return b.ab.byteLength-a.ab.byteLength; })[0]||fs[0];
      is=Promise.resolve().then(function(){ return [{t:hamOku(hf.ab,mod),b:mod,p:puan(hf.ab,mod)}]; }); }
    else {
      var gl=fs.filter(function(f){ return tani(f)==='gltf'; });
      // glTF varsa yanındaki .bin dosyaları onun verisidir, ayrı model sayılmaz
      var ana=gl.length?gl.concat(fs.filter(function(f){ return gl.indexOf(f)<0&&!/\.bin$/i.test(f.ad); })):fs;
      is=Promise.resolve().then(function(){ return Promise.all(ana.map(function(f){ return dosyaOku(f,fs); })); });
    }
    is.then(function(rs){
      var tb=new TB(); rs.forEach(function(r){ tb.ekle(r.t); }); var t=tb.bitir();
      if(!t.length) throw Hata('Dosyada üçgen bulunamadı.');
      S.tris=t; S.bicim=rs.length===1?rs[0].b:'karma'; if(mod==='oto') S.oto=S.bicim;
      hazirla(rs.length===1?rs[0].p:null, mod);
      msg('');
    }).catch(function(e){
      if(e&&e.ham){ S.tris=null; S.oto=''; secenekler('oto'); sn.hidden=false; $('bil').innerHTML=''; $('not').textContent=''; $('indir').disabled=true; ctx.clearRect(0,0,cv.width,cv.height); }
      else if(mod==='oto') sn.hidden=true;
      msg(e&&e.ozel?e.message:'Dosya okunamadı. Biçimi desteklenmiyor ya da dosya bozuk olabilir.',true);
      });
  }
  function secenekler(sec){
    var o='<option value="oto">'+(S.oto?'Otomatik · '+(AD[S.oto]||HAM[S.oto]&&HAM[S.oto][3]||'birden fazla dosya'):'Otomatik')+'</option>';
    Object.keys(HAM).forEach(function(k){ o+='<option value="'+k+'">'+HAM[k][3]+'</option>'; });
    modS.innerHTML=o; modS.value=sec||'oto';
  }
  function hazirla(p,mod){
    var t=S.tris, n=t.length/9, mn=[Infinity,Infinity,Infinity], mx=[-Infinity,-Infinity,-Infinity];
    for(var i=0;i<t.length;i+=3) for(var c=0;c<3;c++){ var v=t[i+c]; if(v<mn[c]) mn[c]=v; if(v>mx[c]) mx[c]=v; }
    S.min=mn; S.max=mx;
    if(mod==='oto'){ var buy=Math.max(mx[0]-mn[0],mx[1]-mn[1],mx[2]-mn[2]); olcS.value=(S.bicim==='gltf'||S.bicim==='glb')&&buy>0&&buy<5?'1000':'1'; }
    var st=Math.max(1,Math.ceil(n/40000)), pv=new Float32Array(Math.ceil(n/st)*9), k=0;
    for(var j=0;j<n;j+=st){ pv.set(t.subarray(j*9,j*9+9),k); k+=9; }
    S.prev=pv.subarray(0,k); $('cvn').textContent='Döndürmek için sürükleyin'+(st>1?' · önizlemede '+nf(k/9,0)+' üçgen':'');
    secenekler(mod); bilgi(p); sn.hidden=false; $('indir').disabled=false; ciz();
  }
  function bilgi(p){
    var s=+olcS.value, mn=S.min, mx=S.max, n=S.tris.length/9;
    var bic=S.bicim==='karma'?'Birden fazla dosya':(AD[S.bicim]||HAM[S.bicim][3]);
    $('bil').innerHTML='<tr><td>Bulunan biçim</td><td>'+esc(bic)+'</td></tr>'
      +'<tr><td>Üçgen</td><td>'+nf(n,0)+'</td></tr>'
      +'<tr><td>Boyut (mm)</td><td>'+[0,1,2].map(function(c){ return nf((mx[c]-mn[c])*s,1); }).join(' × ')+'</td></tr>'
      +'<tr><td>STL dosyası</td><td>'+mb(84+n*50)+'</td></tr>';
    var ham=!!HAM[S.bicim];
    $('not').innerHTML=ham?'Bu dosyada biçim bilgisi yok; düzen içerikten tahmin edildi'+(p!=null?' (uyum %'+nf(p*100,0)+')':'')+'. Önizleme dağınık görünüyorsa "Okuma biçimi"nden diğer seçenekleri deneyin.'
      :'Boyutlar dilimleyicideki ölçüdür; model çok küçük ya da büyük görünüyorsa ölçeği değiştirin.';
  }

  /* ---------- Önizleme ---------- */
  var cizIst=0;
  function ciz(){ if(cizIst) return; cizIst=requestAnimationFrame(function(){ cizIst=0; boya(); }); }
  function boya(){
    var dpr=Math.min(2,window.devicePixelRatio||1), W=cv.clientWidth, H=cv.clientHeight; if(!W) return;
    cv.width=W*dpr; cv.height=H*dpr; ctx.setTransform(dpr,0,0,dpr,0,0); ctx.clearRect(0,0,W,H);
    var t=S.prev; if(!t||!t.length) return;
    var mn=S.min, mx=S.max, ox=(mn[0]+mx[0])/2, oy=(mn[1]+mx[1])/2, oz=(mn[2]+mx[2])/2, R=Math.sqrt(Math.pow(mx[0]-mn[0],2)+Math.pow(mx[1]-mn[1],2)+Math.pow(mx[2]-mn[2],2))/2||1;
    var k=Math.min(W,H)*0.46/R, cy=Math.cos(S.yaw), sy=Math.sin(S.yaw), cp=Math.cos(S.pitch), sp=Math.sin(S.pitch), n=t.length/9;
    var X=new Float32Array(n*3), Y=new Float32Array(n*3), D=new Float32Array(n), Sh=new Float32Array(n), idx=new Uint32Array(n);
    for(var i=0;i<n;i++){ var ds=0, px=[],py=[],pz=[];
      for(var v=0;v<3;v++){ var o=i*9+v*3, x=t[o]-ox, y=t[o+1]-oy, z=t[o+2]-oz, x1=x*cy-y*sy, y1=x*sy+y*cy, y2=y1*cp-z*sp, z2=y1*sp+z*cp;
        X[i*3+v]=W/2+x1*k; Y[i*3+v]=H/2-z2*k; ds+=y2; px.push(x1); py.push(y2); pz.push(z2); }
      var ux=px[1]-px[0],uy=py[1]-py[0],uz=pz[1]-pz[0],vx=px[2]-px[0],vy=py[2]-py[0],vz=pz[2]-pz[0], nx=uy*vz-uz*vy, ny=uz*vx-ux*vz, nz=ux*vy-uy*vx, l=Math.sqrt(nx*nx+ny*ny+nz*nz)||1;
      Sh[i]=Math.abs(ny/l)*0.75+Math.max(0,nz/l)*0.25; D[i]=ds; idx[i]=i; }
    var ar=Array.prototype.slice.call(idx).sort(function(a,b){ return D[b]-D[a]; });
    ctx.lineWidth=0.6; ctx.lineJoin='round';
    for(var q=0;q<ar.length;q++){ var j=ar[q], s=0.3+0.7*Sh[j], c='rgb('+Math.round(255*s)+','+Math.round(197*s)+','+Math.round(49*s)+')';
      ctx.fillStyle=c; ctx.strokeStyle=c; ctx.beginPath(); ctx.moveTo(X[j*3],Y[j*3]); ctx.lineTo(X[j*3+1],Y[j*3+1]); ctx.lineTo(X[j*3+2],Y[j*3+2]); ctx.closePath(); ctx.fill(); ctx.stroke(); }
  }
  var sur=null;
  cv.addEventListener('pointerdown',function(e){ sur={x:e.clientX,y:e.clientY}; cv.setPointerCapture(e.pointerId); });
  cv.addEventListener('pointermove',function(e){ if(!sur) return; S.yaw+=(e.clientX-sur.x)*0.01; S.pitch=Math.max(-1.5,Math.min(1.5,S.pitch+(e.clientY-sur.y)*0.01)); sur={x:e.clientX,y:e.clientY}; ciz(); });
  cv.addEventListener('pointerup',function(){ sur=null; }); cv.addEventListener('pointercancel',function(){ sur=null; });
  window.addEventListener('resize',ciz);

  /* ---------- STL yazma ---------- */
  $('indir').onclick=function(){
    var t=S.tris; if(!t) return; var s=+olcS.value, n=t.length/9, ab=new ArrayBuffer(84+n*50), dv=new DataView(ab), h='Mikro 3D Atolye STL donusturucu';
    for(var i=0;i<h.length;i++) dv.setUint8(i,h.charCodeAt(i));
    dv.setUint32(80,n,true);
    for(var j=0;j<n;j++){ var o=84+j*50, a=j*9, p=[];
      for(var c=0;c<9;c++) p.push(t[a+c]*s);
      var ux=p[3]-p[0],uy=p[4]-p[1],uz=p[5]-p[2],vx=p[6]-p[0],vy=p[7]-p[1],vz=p[8]-p[2], nx=uy*vz-uz*vy, ny=uz*vx-ux*vz, nz=ux*vy-uy*vx, l=Math.sqrt(nx*nx+ny*ny+nz*nz)||1;
      dv.setFloat32(o,nx/l,true); dv.setFloat32(o+4,ny/l,true); dv.setFloat32(o+8,nz/l,true);
      for(var c2=0;c2<9;c2++) dv.setFloat32(o+12+c2*4,p[c2],true); }
    var u=URL.createObjectURL(new Blob([ab],{type:'model/stl'})), a2=document.createElement('a');
    a2.href=u; a2.download=S.ad+'.stl'; document.body.appendChild(a2); a2.click(); a2.remove(); setTimeout(function(){ URL.revokeObjectURL(u); },4000);
  };
  olcS.onchange=function(){ if(S.tris) bilgi(null); };
  modS.onchange=function(){ calistir(modS.value); };

  fin.addEventListener('change',function(){ yukle(fin.files); fin.value=''; });
  ['dragenter','dragover'].forEach(function(ev){ dz.addEventListener(ev,function(e){ e.preventDefault(); dz.classList.add('ust'); }); });
  ['dragleave','drop'].forEach(function(ev){ dz.addEventListener(ev,function(){ dz.classList.remove('ust'); }); });
  dz.addEventListener('drop',function(e){ e.preventDefault(); yukle(e.dataTransfer.files); });
})();
</script>
</body></html>
