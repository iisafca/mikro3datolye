/* Özel gün temaları: başlığın altına ışık zinciri ya da bayrak dizisi ekler, temaya göre kar / kalp / yaprak / konfeti / yıldız uçurur.
   Hareket azaltma tercihi olan ziyaretçilerde bir şey uçmaz; sekme arka plandayken durur. */
(function(){
  var cv=document.querySelector('.og-fx'); if(!cv) return;
  var D=cv.dataset, top=document.querySelector('.top');
  if(top && D.sus){
    var L=document.createElement('div'); L.className='og-sus og-'+D.sus; L.setAttribute('aria-hidden','true');
    var C=D.sus==='isik'?['#ff4b5c','#ffc531','#53dffc','#7be08a']:(D.bc||'#e30a17,#ffffff').split(',');
    var w=D.sus==='isik'?34:24, n=Math.max(10,Math.min(64,Math.round(window.innerWidth/w)));
    for(var i=0;i<n;i++){ var b=document.createElement('i'); b.style.setProperty('--c',C[i%C.length]); b.style.setProperty('--d',(-(i*0.37)%1.6).toFixed(2)+'s'); L.appendChild(b); }
    top.appendChild(L);
  }

  var tip=D.p; if(!tip || !cv.getContext || (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
  var cx=cv.getContext('2d'), W=0, H=0, R=1, F=[], col='#fff', pal=[], run=true, last=0, k=0;
  var P1=(D.renk||'').split(',').filter(Boolean), P2=(D.renka||'').split(',').filter(Boolean);
  var az={kar:1,yildiz:.55,kalp:.45,yaprak:.5,konfeti:.6}[tip]||.5;     // kar dışındakiler daha seyrek
  function size(){
    R=Math.min(2,window.devicePixelRatio||1); W=window.innerWidth; H=window.innerHeight;
    cv.width=W*R; cv.height=H*R; cx.setTransform(R,0,0,R,0,0);
    var want=Math.round(Math.min(70,Math.max(22,W/20))*az);
    while(F.length<want) F.push(yeni(true));
    F.length=want;
  }
  function yeni(any){
    var r=tip==='kar'?1+Math.random()*2.2:tip==='yildiz'?1.5+Math.random()*2.2:3.5+Math.random()*3.5;
    return {x:Math.random()*W, y:any?Math.random()*H:-12, r:r, v:(tip==='yildiz'?.18:.35)+Math.random()*(tip==='kar'?.8:.45), s:Math.random()*6.28,
      w:.4+Math.random()*.9, a:Math.random()*6.28, va:(Math.random()-.5)*.06, c:Math.floor(Math.random()*16)};
  }
  function kalp(f){ var r=f.r; cx.save(); cx.translate(f.x,f.y); cx.rotate(Math.sin(f.a)*.35); cx.beginPath();
    cx.moveTo(0,r*.9); cx.bezierCurveTo(-r*1.6,-r*.1,-r*.9,-r*1.3,0,-r*.45); cx.bezierCurveTo(r*.9,-r*1.3,r*1.6,-r*.1,0,r*.9); cx.fill(); cx.restore(); }
  function yaprak(f){ cx.save(); cx.translate(f.x,f.y); cx.rotate(f.a); cx.scale(1,.55+.45*Math.cos(f.a*1.7)); cx.beginPath();
    cx.ellipse(0,0,f.r,f.r*.55,0,0,6.283); cx.fill(); cx.restore(); }
  function konfeti(f){ cx.save(); cx.translate(f.x,f.y); cx.rotate(f.a); cx.scale(1,Math.cos(f.a*2.3)); cx.fillStyle=pal.length?pal[f.c%pal.length]:col;
    cx.fillRect(-f.r*.5,-f.r*.3,f.r,f.r*.6); cx.restore(); }
  function yildiz(f){ var r=f.r, t=.45+.55*Math.abs(Math.sin(f.a*2)); cx.globalAlpha=t; cx.beginPath();
    cx.moveTo(f.x,f.y-r*1.8); cx.quadraticCurveTo(f.x,f.y,f.x+r*1.8,f.y); cx.quadraticCurveTo(f.x,f.y,f.x,f.y+r*1.8); cx.quadraticCurveTo(f.x,f.y,f.x-r*1.8,f.y); cx.quadraticCurveTo(f.x,f.y,f.x,f.y-r*1.8);
    cx.fill(); cx.globalAlpha=1; }
  function frame(t){
    if(!run) return;
    requestAnimationFrame(frame);
    if(t-last<30) return;                     // ~30 kare/sn yeter, pil dostu
    var dt=Math.min(3,(t-last)/16.7); last=t;
    if(++k%60===1){ var cs=getComputedStyle(cv); col=cs.color; pal=cs.getPropertyValue('--og-acik').trim()==='1'?P2:P1; }  // tema değişirse renk de değişir
    cx.clearRect(0,0,W,H); cx.fillStyle=col;
    if(tip==='kar') cx.beginPath();
    for(var i=0;i<F.length;i++){
      var f=F[i]; f.y+=f.v*dt; f.s+=.012*dt; f.a+=f.va*dt; f.x+=Math.sin(f.s)*f.w*.5*dt;
      if(f.y>H+12){ F[i]=yeni(false); continue; }
      if(tip==='kar'){ cx.moveTo(f.x+f.r,f.y); cx.arc(f.x,f.y,f.r,0,6.283); }
      else if(tip==='kalp') kalp(f); else if(tip==='yaprak') yaprak(f); else if(tip==='konfeti') konfeti(f); else yildiz(f);
    }
    if(tip==='kar') cx.fill();
  }
  size(); window.addEventListener('resize',size);
  document.addEventListener('visibilitychange',function(){ run=!document.hidden; if(run){ last=0; requestAnimationFrame(frame); } });
  requestAnimationFrame(frame);
})();
