/* Yılbaşı teması: başlığın altına ışık zinciri ekler ve hafif kar yağdırır.
   Hareket azaltma tercihi olan ziyaretçilerde kar yağmaz; sekme arka plandayken kar durur. */
(function(){
  var top=document.querySelector('.top');
  if(top){
    var L=document.createElement('div'); L.className='yb-lights'; L.setAttribute('aria-hidden','true');
    var C=['#ff4b5c','#ffc531','#53dffc','#7be08a'];
    var n=Math.max(10,Math.min(48,Math.round(window.innerWidth/34)));
    for(var i=0;i<n;i++){ var b=document.createElement('i'); b.style.setProperty('--c',C[i%4]); b.style.setProperty('--d',(-(i*0.37)%1.6).toFixed(2)+'s'); L.appendChild(b); }
    top.appendChild(L);
  }

  var cv=document.querySelector('.yb-snow');
  if(!cv || !cv.getContext || (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
  var cx=cv.getContext('2d'), W=0, H=0, R=1, F=[], col='#fff', run=true, last=0, k=0;
  function size(){
    R=Math.min(2,window.devicePixelRatio||1); W=window.innerWidth; H=window.innerHeight;
    cv.width=W*R; cv.height=H*R; cx.setTransform(R,0,0,R,0,0);
    var want=Math.round(Math.min(70,Math.max(22,W/20)));
    while(F.length<want) F.push(flake(true));
    F.length=want;
  }
  function flake(any){ return {x:Math.random()*W, y:any?Math.random()*H:-8, r:1+Math.random()*2.2, v:.35+Math.random()*.8, s:Math.random()*6.28, w:.4+Math.random()*.9}; }
  function frame(t){
    if(!run) return;
    requestAnimationFrame(frame);
    if(t-last<30) return;                     // ~30 kare/sn yeter, pil dostu
    var dt=Math.min(3,(t-last)/16.7); last=t;
    if(++k%60===1) col=getComputedStyle(cv).color;   // tema değişirse kar rengi de değişir
    cx.clearRect(0,0,W,H); cx.fillStyle=col; cx.beginPath();
    for(var i=0;i<F.length;i++){
      var f=F[i]; f.y+=f.v*dt; f.s+=.012*dt; f.x+=Math.sin(f.s)*f.w*.5*dt;
      if(f.y>H+6){ F[i]=flake(false); continue; }
      cx.moveTo(f.x+f.r,f.y); cx.arc(f.x,f.y,f.r,0,6.283);
    }
    cx.fill();
  }
  size(); window.addEventListener('resize',size);
  document.addEventListener('visibilitychange',function(){ run=!document.hidden; if(run){ last=0; requestAnimationFrame(frame); } });
  requestAnimationFrame(frame);
})();
