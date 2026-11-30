<?php
/* Ürün sayfasındaki isim önizleme kutusu. urun.php tarafından, panelde "İsim önizleme" açık olan ürünlerde yüklenir.
   name_preview: 1 = tek satır (tek isim), 2 = iki satır (iki isim).
   Ziyaretçi ismi yazar, yazı stilini ve renkleri seçer; seçimler WhatsApp sipariş mesajına eklenir. */
if(!function_exists('h')){ http_response_code(404); exit; }

function isimOnizleme($p){
  $renk=['Beyaz'=>'#f6f4ef','Siyah'=>'#232228','Kırmızı'=>'#e0322f','Pembe'=>'#ff6fa5','Mor'=>'#8a4fff','Mavi'=>'#2f7bff','Turkuaz'=>'#1fc6c6','Yeşil'=>'#3cbf4a','Sarı'=>'#ffd21f','Turuncu'=>'#ff8a1f'];
  $stil=['yuvarlak'=>'Kalın yuvarlak','elyazi'=>'El yazısı','dar'=>'Dar ve uzun'];
  $iki=(int)($p['name_preview']??0)===2;
  $ilk=$iki?'elyazi':'yuvarlak';   // varsayılanlar ürün fotoğraflarına göre: tek isim kalın yuvarlak, iki isim el yazısı
  $led=stripos($p['name'],'led')!==false||stripos($p['name'],'aydınlatma')!==false||stripos($p['name'],'ışık')!==false;
  $sw=function($ad,$sec) use($renk){ $o=''; foreach($renk as $k=>$v) $o.='<label class="io-sw" title="'.h($k).'"><input type="radio" name="'.$ad.'" value="'.h($k).'" data-c="'.$v.'"'.($k===$sec?' checked':'').'><span style="background:'.$v.'"></span><b>'.h($k).'</b></label>'; return $o; };
  ob_start(); ?>
<section class="io" id="io" aria-labelledby="io-h" data-wa="<?= h(WA) ?>" data-urun="<?= h($p['name']) ?>">
  <h2 id="io-h"><?= $iki?'İsimlerinizi deneyin':'İsminizi deneyin' ?></h2>
  <div class="io-stage<?= $led?' led':'' ?><?= $iki?' iki':'' ?>" id="ioStage" aria-live="polite"><span class="io-txt" id="ioTxt"></span></div>
  <?php if($iki): ?>
  <label class="io-in"><span>Üst satır</span><input maxlength="16" value="" placeholder="Ali" autocomplete="off" spellcheck="false"></label>
  <label class="io-in"><span>Alt satır</span><input maxlength="16" value="" placeholder="Ayşe" autocomplete="off" spellcheck="false"></label>
  <?php else: ?>
  <label class="io-in"><span>İsim</span><input maxlength="16" value="" placeholder="Umay" autocomplete="off" spellcheck="false"></label>
  <?php endif; ?>
  <div class="io-row"><span class="io-l">Yazı stili</span><div class="io-seg" id="ioStil"><?php foreach($stil as $k=>$v): ?><button type="button" data-v="<?= $k ?>" aria-pressed="<?= $k===$ilk?'true':'false' ?>"><?= h($v) ?></button><?php endforeach; ?></div></div>
  <div class="io-row"><span class="io-l">Harf rengi</span><div class="io-sws"><?= $sw('ioOn','Beyaz') ?></div></div>
  <div class="io-row"><span class="io-l">Kenar rengi</span><div class="io-sws"><?= $sw('ioKenar',$iki?'Turuncu':'Pembe') ?></div></div>
  <?php if($led): ?><label class="io-ck"><input type="checkbox" id="ioLed" checked> Işığı açık göster</label><?php endif; ?>
  <p class="io-not"><b>Önizleme fikir vermek içindir.</b> Yazı tipi isme göre değişebilir; siparişiniz baskıya en uygun yazı tipiyle hazırlanır. Renkler atölyedeki güncel filament stoğuna göre netleşir, sipariş öncesi WhatsApp'tan birlikte kesinleştiririz.</p>
  <a class="btn" id="ioWa" href="<?= h(WA) ?>" rel="noopener">Bu tasarımla WhatsApp'tan sipariş ver</a>
</section>
<style>
@font-face{font-family:"Unbounded";font-style:normal;font-weight:200 900;font-display:swap;src:url(/unbounded-latin-wght-normal.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:"Unbounded";font-style:normal;font-weight:200 900;font-display:swap;src:url(/unbounded-latin-ext-wght-normal.woff2) format('woff2');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}
.pd-info{min-width:0}   /* uzun isim, sayfa sütununu genişletmesin */
.io{min-width:0;width:100%;max-width:100%;flex:0 0 100%;box-sizing:border-box;margin:22px 0 18px;padding:16px;border:1px solid var(--line);border-radius:var(--r);background:var(--s-low,rgba(255,255,255,.03))}
.io h2{font-size:1.5rem;text-transform:uppercase;margin-bottom:12px}
.io-stage{position:relative;display:grid;place-items:center;height:170px;border-radius:10px;overflow:hidden;background:radial-gradient(120% 90% at 50% 20%,#3a3650 0,#1b1931 60%,#121028 100%);margin-bottom:14px}
.io-stage.iki{height:240px}
.io-stage::after{content:"";position:absolute;left:12%;right:12%;bottom:22px;height:14px;border-radius:7px;background:linear-gradient(#55506e,#2c2942);box-shadow:0 6px 14px rgba(0,0,0,.45)}
.io-txt{position:relative;z-index:1;margin-bottom:22px;white-space:nowrap;line-height:1;font:800 64px/1 "Unbounded",var(--f-disp);color:var(--on,#fff);max-width:none;transition:color .2s}
.io-txt>span{display:block;text-align:center}.io-stage.iki .io-txt{line-height:1.08}
.io-txt.elyazi{font:italic 600 70px/1.1 var(--f-acc)}
.io-txt.dar{font:800 82px/1 var(--f-disp);text-transform:uppercase;letter-spacing:.02em}
.io-in{display:flex;flex-direction:column;gap:5px;font-weight:600;font-size:.9rem;color:var(--mut);margin-bottom:12px}
.io-in input{font:600 1.15rem var(--f-body);padding:11px 12px;border-radius:8px;border:1px solid var(--line);background:var(--bg);color:var(--text)}
.io-row{margin-bottom:12px}.io-l{display:block;font-weight:600;font-size:.9rem;color:var(--mut);margin-bottom:6px}
.io-seg{display:flex;flex-wrap:wrap;gap:6px}
.io-seg button{font:600 .9rem var(--f-body);padding:8px 12px;border-radius:99px;border:1px solid var(--line);background:transparent;color:var(--text);cursor:pointer}
.io-seg button[aria-pressed=true]{background:var(--sun);color:var(--on-sun);border-color:var(--sun)}
.io-sws{display:flex;flex-wrap:wrap;gap:8px}
.io-sw{position:relative;cursor:pointer}.io-sw input{position:absolute;opacity:0;width:1px;height:1px}
.io-sw span{display:block;width:30px;height:30px;border-radius:50%;border:2px solid rgba(128,128,128,.45)}
.io-sw b{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
.io-sw input:checked+span{outline:3px solid var(--sun);outline-offset:2px}
.io-sw input:focus-visible+span{outline:3px solid var(--cyan);outline-offset:2px}
.io-ck{display:flex;align-items:center;gap:8px;font-weight:600;font-size:.9rem;margin-bottom:12px}
.io-not{font-size:.86rem;color:var(--mut);line-height:1.55;margin:4px 0 14px;padding:10px 12px;border-left:3px solid var(--sun);background:rgba(255,197,49,.07);border-radius:0 8px 8px 0}
.io-not b{color:var(--text)}
.io .btn{width:100%}
</style>
<script>
(function(){
  var box=document.getElementById('io'); if(!box) return;
  var st=document.getElementById('ioStage'), tx=document.getElementById('ioTxt'), ins=[].slice.call(box.querySelectorAll('.io-in input')), led=document.getElementById('ioLed'), wa=document.getElementById('ioWa');
  var stil=(box.querySelector('#ioStil [aria-pressed=true]')||{dataset:{v:'yuvarlak'}}).dataset.v, stilAd={yuvarlak:'Kalın yuvarlak',elyazi:'El yazısı',dar:'Dar ve uzun'};
  function sec(n){ var r=box.querySelector('input[name='+n+']:checked'); return r?{ad:r.value,c:r.dataset.c}:{ad:'',c:'#fff'}; }
  function ring(c,w){ var s=[]; for(var i=0;i<16;i++){ var a=i*Math.PI/8; s.push((Math.cos(a)*w).toFixed(1)+'px '+(Math.sin(a)*w).toFixed(1)+'px 0 '+c); } return s; }
  var base={yuvarlak:64,elyazi:70,dar:82};
  function fit(){ var b=base[stil]; tx.style.fontSize=b+'px'; var k=Math.min(1,(st.clientWidth-44)/Math.max(1,tx.scrollWidth),(st.clientHeight-64)/Math.max(1,tx.scrollHeight)); tx.style.fontSize=Math.max(12,Math.floor(b*k))+'px'; }
  function draw(){
    var ad=ins.map(function(x){ return x.value.trim()||x.placeholder; }), on=sec('ioOn'), kn=sec('ioKenar'), isik=led&&led.checked;
    tx.textContent=''; ad.forEach(function(a){ var l=document.createElement('span'); l.textContent=a; tx.appendChild(l); }); tx.className='io-txt '+stil; tx.style.color=on.c;
    var sh=ring(kn.c,stil==='elyazi'?4:6); sh.push('0 9px 0 rgba(0,0,0,.35)');
    if(isik){ sh.push('0 0 18px '+on.c,'0 0 42px '+on.c); }
    tx.style.textShadow=sh.join(','); fit();
    var m='Merhaba, "'+box.dataset.urun+'" sipariş etmek istiyorum.\n'+(ad.length>1?'Üst satır: '+ad[0]+'\nAlt satır: '+ad[1]:'İsim: '+ad[0])+'\nYazı stili: '+stilAd[stil]+' (önizlemeden)\nHarf rengi: '+on.ad+'\nKenar rengi: '+kn.ad;
    wa.href=box.dataset.wa+'?text='+encodeURIComponent(m);
  }
  ins.forEach(function(x){ x.addEventListener('input',draw); });
  box.addEventListener('change',draw);
  document.getElementById('ioStil').addEventListener('click',function(e){ var b=e.target.closest('button'); if(!b) return; stil=b.dataset.v; this.querySelectorAll('button').forEach(function(x){ x.setAttribute('aria-pressed',String(x===b)); }); draw(); });
  window.addEventListener('resize',fit);
  if(document.fonts&&document.fonts.load) Promise.all([document.fonts.load('800 64px Unbounded','Ğİ'),document.fonts.load('italic 600 70px "Playfair Display"'),document.fonts.load('800 82px "Barlow Condensed"')]).then(fit,fit);
  draw();
})();
</script>
<?php return ob_get_clean();
}
