/* Ürün fotoğraf galerisi ve büyütme penceresi (ürün sayfası, yorumlar). */
(function(){
  var g=document.querySelector('.galeri');
  if(g){
    var serit=g.querySelector('.galeri-s'), kucuk=[].slice.call(g.querySelectorAll('.galeri-k button')), sakin=matchMedia('(prefers-reduced-motion: reduce)').matches;
    kucuk.forEach(function(b,i){ b.addEventListener('click',function(){ serit.scrollTo({left:i*serit.clientWidth,behavior:sakin?'auto':'smooth'}); }); });
    var isaretle=function(){ var n=Math.round(serit.scrollLeft/(serit.clientWidth||1)); kucuk.forEach(function(b,i){ if(i===n) b.setAttribute('aria-current','true'); else b.removeAttribute('aria-current'); }); };
    serit.addEventListener('scroll',isaretle,{passive:true}); isaretle();
  }
  var d=null;
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-buyut]'); if(!b) return;
    if(!d){
      d=document.createElement('dialog'); d.className='buyuk'; d.setAttribute('aria-label','Büyük fotoğraf');
      d.innerHTML='<button type="button" aria-label="Kapat">×</button><img alt="">';
      d.addEventListener('click',function(x){ if(x.target.tagName!=='IMG') d.close(); }); document.body.appendChild(d);
    }
    var im=b.querySelector('img'), h=d.querySelector('img'); h.src=b.getAttribute('data-buyut'); h.alt=im?im.alt:''; d.showModal();
  });
})();
