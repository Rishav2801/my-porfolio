(() => {
  'use strict';
  const canvas = document.querySelector('[data-admin-space]');
  if (canvas) {
    const ctx = canvas.getContext('2d');
    let stars = [];
    let w = 0;
    let h = 0;
    let dpr = Math.min(window.devicePixelRatio || 1, 2);
    const resize = () => {
      w = window.innerWidth; h = window.innerHeight;
      canvas.width = w * dpr; canvas.height = h * dpr;
      canvas.style.width = `${w}px`; canvas.style.height = `${h}px`;
      ctx.setTransform(dpr,0,0,dpr,0,0);
      stars = Array.from({length:Math.max(120,Math.floor(w*h/8500))},()=>({x:Math.random()*w,y:Math.random()*h,r:Math.random()*1.2+.2,a:Math.random()*.7+.15,p:Math.random()*6.28,s:Math.random()*.006+.002}));
    };
    const draw = t => {
      ctx.clearRect(0,0,w,h);
      stars.forEach(star=>{const a=Math.max(.1,star.a+Math.sin(t*star.s+star.p)*.22);ctx.beginPath();ctx.fillStyle=`rgba(220,242,255,${a})`;ctx.arc(star.x,star.y,star.r,0,Math.PI*2);ctx.fill()});
      requestAnimationFrame(draw);
    };
    window.addEventListener('resize',resize); resize(); requestAnimationFrame(draw);
  }

  document.querySelectorAll('.admin-stat,.admin-card,.admin-table-wrap,.admin-form-card').forEach((el,index)=>setTimeout(()=>el.classList.add('revealed'),index*70));
  const menuButton = document.querySelector('[data-mobile-menu]');
  const sidebar = document.querySelector('.admin-sidebar');
  menuButton?.addEventListener('click',()=>sidebar?.classList.toggle('open'));

  document.querySelectorAll('[data-confirm]').forEach(element=>element.addEventListener('click',event=>{
    if(!confirm(element.dataset.confirm || 'Are you sure?')) event.preventDefault();
  }));

  const editor = document.querySelector('[data-rich-editor]');
  const hidden = document.querySelector('[data-editor-hidden]');
  if(editor && hidden){
    document.querySelectorAll('[data-editor-command]').forEach(button=>button.addEventListener('click',()=>{
      const cmd=button.dataset.editorCommand;
      const value=button.dataset.editorValue || null;
      if(cmd==='createLink'){
        const url=prompt('Enter the full link URL (https://...)');
        if(url) document.execCommand(cmd,false,url);
      }else document.execCommand(cmd,false,value);
      editor.focus();
    }));
    const form=editor.closest('form');
    form?.addEventListener('submit',()=>{hidden.value=editor.innerHTML.trim()});
  }

  const imageInput=document.querySelector('[data-image-input]');
  const imagePreview=document.querySelector('[data-image-preview] img');
  imageInput?.addEventListener('change',()=>{
    const file=imageInput.files?.[0];
    if(file && imagePreview){ imagePreview.src=URL.createObjectURL(file); const wrap=imagePreview.closest('[data-image-preview]'); if(wrap) wrap.style.display='flex'; }
  });
})();
