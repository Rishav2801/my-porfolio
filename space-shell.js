(() => {
  'use strict';
  const canvases = document.querySelectorAll('[data-space-canvas]');
  canvases.forEach(canvas => {
    const ctx = canvas.getContext('2d');
    let stars = [];
    let width = 0;
    let height = 0;
    let dpr = Math.min(window.devicePixelRatio || 1, 2);
    let pointerX = 0;
    let pointerY = 0;
    let shooting = null;

    function resize() {
      width = canvas.clientWidth || window.innerWidth;
      height = canvas.clientHeight || window.innerHeight;
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      canvas.width = Math.floor(width * dpr);
      canvas.height = Math.floor(height * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      const amount = Math.max(150, Math.floor((width * height) / 6500));
      stars = Array.from({ length: amount }, () => ({
        x: Math.random() * width,
        y: Math.random() * height,
        r: Math.random() * 1.25 + 0.15,
        a: Math.random() * 0.7 + 0.2,
        s: Math.random() * 0.007 + 0.002,
        p: Math.random() * Math.PI * 2,
        depth: Math.random() * 0.9 + 0.1
      }));
    }

    function render(time) {
      ctx.clearRect(0, 0, width, height);
      const tx = pointerX * 6;
      const ty = pointerY * 4;
      stars.forEach(star => {
        const alpha = Math.max(0.12, star.a + Math.sin(time * star.s + star.p) * 0.28);
        ctx.beginPath();
        ctx.fillStyle = `rgba(225,242,255,${alpha})`;
        ctx.arc(star.x + tx * star.depth, star.y + ty * star.depth, star.r, 0, Math.PI * 2);
        ctx.fill();
        if (star.r > 1.08 && alpha > 0.55) {
          ctx.strokeStyle = `rgba(190,226,255,${alpha * 0.35})`;
          ctx.lineWidth = 0.5;
          ctx.beginPath();
          ctx.moveTo(star.x - 5, star.y);
          ctx.lineTo(star.x + 5, star.y);
          ctx.moveTo(star.x, star.y - 5);
          ctx.lineTo(star.x, star.y + 5);
          ctx.stroke();
        }
      });

      if (!shooting && Math.random() < 0.002) {
        shooting = { x: width * (0.4 + Math.random() * 0.6), y: Math.random() * height * 0.45, life: 1 };
      }
      if (shooting) {
        const gradient = ctx.createLinearGradient(shooting.x, shooting.y, shooting.x - 150, shooting.y + 78);
        gradient.addColorStop(0, `rgba(210,245,255,${shooting.life})`);
        gradient.addColorStop(1, 'rgba(90,190,255,0)');
        ctx.strokeStyle = gradient;
        ctx.lineWidth = 1.3;
        ctx.beginPath();
        ctx.moveTo(shooting.x, shooting.y);
        ctx.lineTo(shooting.x - 150, shooting.y + 78);
        ctx.stroke();
        shooting.x += 8;
        shooting.y -= 4;
        shooting.life -= 0.025;
        if (shooting.life <= 0) shooting = null;
      }
      requestAnimationFrame(render);
    }

    window.addEventListener('resize', resize);
    window.addEventListener('pointermove', event => {
      pointerX = (event.clientX / window.innerWidth - 0.5) * 2;
      pointerY = (event.clientY / window.innerHeight - 0.5) * 2;
    }, { passive: true });
    resize();
    requestAnimationFrame(render);
  });

  const reveals = document.querySelectorAll('.post-card,.universe-panel,.admin-stat,.admin-table-wrap,.admin-form-card');
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });
    reveals.forEach(el => observer.observe(el));
  } else {
    reveals.forEach(el => el.classList.add('revealed'));
  }
})();
