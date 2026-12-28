/* Ana sayfa: 1) yazılan ismi ışıklı isimlik gibi çizer, 2) katman katman baskı çizimi (imlece tepki verir). */
(function(){
  var NS='http://www.w3.org/2000/svg';
  function el(t,a,p){ var e=document.createElementNS(NS,t); for(var k in a) e.setAttribute(k,a[k]); if(p) p.appendChild(e); return e; }
  function ton(hex,o){ // o<0 koyulaştırır, o>0 açar
    var n=parseInt(hex.slice(1),16), h=o<0?0:255, k=Math.abs(o);
    return 'rgb('+[n>>16,n>>8&255,n&255].map(function(v){ return Math.round(v+(h-v)*k); }).join(',')+')';
  }

  /* --- 1. İsimlik --- */
  var f=document.getElementById('dene'), svg=document.getElementById('tabela');
  if(f && svg){
    var g=svg.querySelector('.harfler'), isikG=svg.querySelectorAll('.isik-g'), inp=f.elements.namedItem('isim'), isik=document.getElementById('isik');
    var KATMAN=20;
    var yazi=function(par,ad,x,y,o){ var t=el('text',Object.assign({x:x,y:y,'text-anchor':'middle','font-family':'Unbounded, sans-serif','font-weight':800,'font-size':150,'stroke-linejoin':'round','letter-spacing':-2},o),par); t.textContent=ad; return t; };
    var ciz=function(){
      var ad=inp.value.trim()||inp.placeholder, r=document.querySelector('[name=renk]:checked').dataset.c, on=isik.checked, i;
      g.textContent='';
      for(i=KATMAN;i>0;i--){ var c=ton(r,i%2?-.42:-.3); yazi(g,ad,i*.9,-i*2,{fill:c,stroke:c,'stroke-width':62}); }  // gövde: üst üste baskı katmanları
      yazi(g,ad,0,0,{fill:r,stroke:r,'stroke-width':62});
      yazi(g,ad,0,0,{fill:on?'#fff4cf':'#c9c7d6',stroke:on?'#fff4cf':'#c9c7d6','stroke-width':40});
      for(i=4;i>0;i--) yazi(g,ad,i*.7,-i*1.3,{fill:ton(r,-.4)});
      yazi(g,ad,0,0,{fill:on?ton(r,-.06):ton(r,-.12)});
      var b=g.getBBox(), w=b.width+70, s=Math.min(1.2,610/w);
      g.setAttribute('transform','translate(388 '+(398-34*s)+') scale('+s+')');
      isikG.forEach(function(x){ x.setAttribute('rx',Math.min(400,w*s*.62)); x.style.opacity=on?1:0; });
      svg.setAttribute('aria-label',ad+' yazılı ışıklı isimlik önizlemesi');
    };
    inp.addEventListener('input',ciz); isik.addEventListener('change',ciz);
    document.querySelectorAll('[name=renk]').forEach(function(x){ x.addEventListener('change',ciz); });
    f.addEventListener('submit',function(e){
      e.preventDefault();
      var ad=inp.value.trim(); if(!ad){ inp.focus(); return; }
      var renk=document.querySelector('[name=renk]:checked').value;
      window.open(f.action+'?text='+encodeURIComponent('Merhaba, "'+ad+'" yazılı ışıklı isimlik için fiyat almak istiyorum. Renk: '+renk+'.'),'_blank','noopener');
    });
    var fab=document.querySelector('.wa-fab');   // telefonda ışık düğmesinin üstüne binmesin
    if(fab && 'IntersectionObserver' in window) new IntersectionObserver(function(x){ fab.classList.toggle('sakli',x[0].isIntersecting); }).observe(svg.parentNode);
    ciz(); if(document.fonts) document.fonts.load('800 150px Unbounded','Ağış').then(ciz,ciz);
  }

  /* --- 2. Katmanlar: yalnızca çizgi. İmlecin yüksekliği bir katman seçer, üstündekiler oradan ayrılır. --- */
  var c=document.getElementById('katman'); if(!c) return;
  var oku=document.getElementById('katman-no'), N=26, H=9, CX=240, TABAN=410, K=.42, D=[], sec=17, hedef=sec, ust=false, son=0, calis=false, gor=true;
  var az=window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  for(var i=0;i<N;i++){
    var t=i/(N-1), R=82+44*Math.sin(t*Math.PI*1.12+.15)+(t>.8?(t-.8)*110:0);
    var gr=el('g',{},c); D.push({r:R,g:gr,p:el('path',{},gr),k:el('path',{'class':'ic-kenar'},gr),x:0,v:0,t:0});
    var y=TABAN-i*H, k=R*K, h=H-1;
    D[i].p.setAttribute('d','M'+(CX-R)+' '+(y-h)+'V'+y+'A'+R+' '+k+' 0 0 0 '+(CX+R)+' '+y+'V'+(y-h)+'A'+R+' '+k+' 0 0 0 '+(CX-R)+' '+(y-h)+'Z');
    D[i].k.setAttribute('d','M'+(CX-R+5)+' '+(y-h)+'a'+(R-5)+' '+(k-3)+' 0 0 0 '+(2*R-10)+' 0a'+(R-5)+' '+(k-3)+' 0 0 0 '+(10-2*R)+' 0z');
  }
  function kur(){
    var bos=ust?46:22;
    D.forEach(function(d,i){ d.t=i>hedef?-bos-Math.min(i-hedef,6)*(ust?1.6:.6):0; d.p.classList.toggle('secik',i===hedef); });
    oku.textContent='Katman '+(hedef+1)+' / '+N;
    if(az){ D.forEach(function(d){ d.x=d.t; d.g.setAttribute('transform','translate(0 '+d.x+')'); }); return; }
    if(!calis && gor){ calis=true; son=0; requestAnimationFrame(kare); }
  }
  function kare(z){
    var dt=son?Math.min(.032,(z-son)/1000):.016, hareket=false; son=z;
    D.forEach(function(d){
      var a=100*(d.t-d.x)-18*d.v; d.v+=a*dt; d.x+=d.v*dt;
      if(Math.abs(d.t-d.x)<.05&&Math.abs(d.v)<.05){ d.x=d.t; d.v=0; } else hareket=true;
      d.g.setAttribute('transform','translate(0 '+d.x.toFixed(2)+')');
    });
    calis=hareket&&gor; if(calis) requestAnimationFrame(kare);
  }
  c.addEventListener('pointermove',function(e){
    var b=c.getBoundingClientRect(), y=(e.clientY-b.top)/b.height*460;   // durağan duruma göre seçilir, titremez
    var n=Math.max(0,Math.min(N-2,Math.round((TABAN+20-y)/(H*1.35))));
    if(n!==hedef||!ust){ hedef=n; ust=true; kur(); }
  });
  c.addEventListener('pointerleave',function(){ ust=false; hedef=sec; kur(); });
  if('IntersectionObserver' in window) new IntersectionObserver(function(x){ gor=x[0].isIntersecting; if(gor) kur(); }).observe(c);
  kur();
})();
