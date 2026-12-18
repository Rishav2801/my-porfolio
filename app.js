(() => {
  'use strict';

  const root = document.documentElement;
  const track = document.getElementById('worldTrack');
  const worlds = [...document.querySelectorAll('.world')];
  const navButtons = [...document.querySelectorAll('[data-view]')];
  const topNav = [...document.querySelectorAll('.nav button')];
  const progressDots = [...document.querySelectorAll('#viewProgress span')];
  const prevButton = document.getElementById('prevView');
  const nextButton = document.getElementById('nextView');
  const warp = document.getElementById('warp');
  const soundToggle = document.getElementById('soundToggle');
  const soundLabel = soundToggle.querySelector('span');
  const homeUniverse = document.getElementById('homeUniverse');
  const solarStage = document.getElementById('solarStage');

  const requestedView = Number(new URLSearchParams(window.location.search).get('world'));
  let currentView = Number.isInteger(requestedView) ? Math.min(worlds.length - 1, Math.max(0, requestedView)) : 0;
  let wheelLocked = false;
  let dragActive = false;
  let pointerStartX = 0;
  let pointerStartY = 0;
  let yaw = 0;
  let pitch = 0;
  let renderedYaw = 0;
  let renderedPitch = 0;
  let parallaxYaw = 0;
  let parallaxPitch = 0;
  let targetParallaxYaw = 0;
  let targetParallaxPitch = 0;
  let touchStartX = 0;
  let touchStartY = 0;
  let audioContext = null;
  let audioNodes = [];
  let soundOn = false;

  const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

  function setTrack(index) {
    track.style.transform = `translate3d(${-index * (100 / worlds.length)}%, 0, 0)`;
  }

  function setActiveUI(index) {
    worlds.forEach((world, i) => world.classList.toggle('active', i === index));
    topNav.forEach((button, i) => button.classList.toggle('active', i === index));
    progressDots.forEach((dot, i) => dot.classList.toggle('active', i === index));
    const accent = worlds[index]?.dataset.accent || '#7dcfff';
    root.style.setProperty('--accent', accent);
    document.title = `${['Rishav Portfolio Universe', 'About World', 'Skills Planet', 'Projects World', 'Experience World', 'Contact World'][index]} | Rishav`;
  }

  function triggerWarp(origin) {
    const rect = origin?.getBoundingClientRect?.();
    if (rect) {
      root.style.setProperty('--warp-x', `${rect.left + rect.width / 2}px`);
      root.style.setProperty('--warp-y', `${rect.top + rect.height / 2}px`);
    } else {
      root.style.setProperty('--warp-x', '50%');
      root.style.setProperty('--warp-y', '50%');
    }
    warp.classList.remove('active');
    void warp.offsetWidth;
    warp.classList.add('active');
  }

  function goTo(index, options = {}) {
    const next = clamp(Number(index) || 0, 0, worlds.length - 1);
    if (next === currentView && !options.force) return;
    if (options.warp) triggerWarp(options.origin);
    currentView = next;
    setTrack(currentView);
    setActiveUI(currentView);
    if (currentView !== 3 && typeof closeProjectDetail === 'function') closeProjectDetail();
  }

  navButtons.forEach(button => {
    button.addEventListener('click', event => {
      const target = Number(button.dataset.view);
      const cinematic = button.classList.contains('home-planet') || button.classList.contains('primary-cta') || button.classList.contains('secondary-cta');
      goTo(target, { warp: cinematic, origin: event.currentTarget });
    });
  });

  prevButton.addEventListener('click', () => goTo(currentView - 1));
  nextButton.addEventListener('click', () => goTo(currentView + 1));

  window.addEventListener('keydown', event => {
    if (event.key === 'ArrowRight' || event.key === 'PageDown') goTo(currentView + 1);
    if (event.key === 'ArrowLeft' || event.key === 'PageUp') goTo(currentView - 1);
    if (event.key === 'Home') goTo(0);
    if (event.key === 'End') goTo(worlds.length - 1);
  });

  window.addEventListener('wheel', event => {
    if (Math.abs(event.deltaY) < 12 && Math.abs(event.deltaX) < 12) return;
    event.preventDefault();
    if (wheelLocked) return;
    wheelLocked = true;
    const direction = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? Math.sign(event.deltaX) : Math.sign(event.deltaY);
    goTo(currentView + direction);
    window.setTimeout(() => { wheelLocked = false; }, 820);
  }, { passive: false });

  window.addEventListener('touchstart', event => {
    touchStartX = event.changedTouches[0].clientX;
    touchStartY = event.changedTouches[0].clientY;
  }, { passive: true });

  window.addEventListener('touchend', event => {
    const dx = event.changedTouches[0].clientX - touchStartX;
    const dy = event.changedTouches[0].clientY - touchStartY;
    if (Math.abs(dx) > 52 && Math.abs(dx) > Math.abs(dy) * 1.15) {
      goTo(currentView + (dx < 0 ? 1 : -1));
    }
  }, { passive: true });

  // Home-universe drag control.
  homeUniverse.addEventListener('pointerdown', event => {
    if (event.target.closest('button')) return;
    dragActive = true;
    pointerStartX = event.clientX;
    pointerStartY = event.clientY;
    homeUniverse.setPointerCapture(event.pointerId);
    homeUniverse.style.cursor = 'grabbing';
  });
  homeUniverse.addEventListener('pointermove', event => {
    if (!dragActive) return;
    const dx = event.clientX - pointerStartX;
    const dy = event.clientY - pointerStartY;
    pointerStartX = event.clientX;
    pointerStartY = event.clientY;
    yaw = clamp(yaw + dx * 0.12, -20, 20);
    pitch = clamp(pitch - dy * 0.08, -11, 7);
  });
  const endDrag = event => {
    if (!dragActive) return;
    dragActive = false;
    try { homeUniverse.releasePointerCapture(event.pointerId); } catch (_) {}
    homeUniverse.style.cursor = '';
  };
  homeUniverse.addEventListener('pointerup', endDrag);
  homeUniverse.addEventListener('pointercancel', endDrag);

  // Gentle mouse parallax, without fighting drag.
  window.addEventListener('pointermove', event => {
    if (dragActive) return;
    const nx = (event.clientX / window.innerWidth - 0.5) * 2;
    const ny = (event.clientY / window.innerHeight - 0.5) * 2;
    root.style.setProperty('--mx', nx.toFixed(3));
    root.style.setProperty('--my', ny.toFixed(3));
    if (currentView === 0) {
      targetParallaxYaw = nx * 2.4;
      targetParallaxPitch = ny * 1.4;
    }
    const activeFocus = worlds[currentView]?.querySelector('.focus-world');
    if (activeFocus && window.innerWidth > 850) {
      activeFocus.style.transform = `translate3d(${nx * 7}px, ${ny * 4}px, 0)`;
    }
  }, { passive: true });

  // Smooth inertial universe camera: drag and pointer movement update targets,
  // while requestAnimationFrame eases the visible motion.
  function renderUniverseMotion() {
    renderedYaw += (yaw - renderedYaw) * 0.075;
    renderedPitch += (pitch - renderedPitch) * 0.075;
    parallaxYaw += (targetParallaxYaw - parallaxYaw) * 0.055;
    parallaxPitch += (targetParallaxPitch - parallaxPitch) * 0.055;
    if (currentView === 0 && solarStage) {
      solarStage.style.transform = `perspective(1300px) rotateX(${renderedPitch - 7 + parallaxPitch}deg) rotateY(${renderedYaw + parallaxYaw}deg) scale(var(--zoom))`;
    }
    requestAnimationFrame(renderUniverseMotion);
  }
  renderUniverseMotion();

  // Detail interactions.
  const aboutData = {
    journey: ['Journey', 'From curiosity to creation', 'Every stage of my learning has been driven by consistency, experimentation and a desire to build practical solutions.'],
    education: ['Education', 'B.Tech and continuous learning', 'I am pursuing B.Tech while strengthening data analytics, AI/ML, full-stack engineering, Advanced SQL, Power BI and MLOps.'],
    passion: ['Passion', 'Data, AI and code', 'I enjoy converting raw information into decisions, intelligent workflows and products that solve real-world problems.'],
    vision: ['Vision', 'Technology with measurable impact', 'My goal is to engineer reliable, data-driven products and grow into an AI systems and product-focused developer.']
  };

  const skillData = {
    python: { title: 'Python', icon: 'Py', description: 'Versatile programming for data, automation, backend services and machine learning.', uses: ['Data Analysis', 'Automation', 'APIs', 'ML Models', 'Scripting'], tools: ['Pandas', 'NumPy', 'Scikit-learn', 'Matplotlib', 'FastAPI'], level: 90 },
    sql: { title: 'Advanced SQL', icon: 'SQL', description: 'Relational data querying, analytics, optimisation and reliable data extraction.', uses: ['Queries', 'Joins', 'CTEs', 'Subqueries', 'Window Functions'], tools: ['MySQL', 'PostgreSQL', 'Stored Procedures', 'Indexes'], level: 86 },
    powerbi: { title: 'Power BI', icon: 'BI', description: 'Interactive dashboards and decision-ready business intelligence experiences.', uses: ['Dashboards', 'DAX', 'Data Modelling', 'Reports'], tools: ['Power Query', 'DAX', 'Star Schema', 'KPI Design'], level: 82 },
    aiml: { title: 'AI / Machine Learning', icon: 'AI', description: 'Building predictive, intelligent and data-driven systems from real datasets.', uses: ['Regression', 'Classification', 'NLP', 'Computer Vision'], tools: ['Scikit-learn', 'TensorFlow', 'PyTorch', 'OpenCV'], level: 80 },
    fullstack: { title: 'Full-Stack Development', icon: 'FS', description: 'Developing modern end-to-end products with scalable APIs and databases.', uses: ['Web Apps', 'REST APIs', 'Authentication', 'Databases'], tools: ['React', 'Node.js', 'PHP', 'MySQL', 'MongoDB'], level: 86 },
    react: { title: 'React / Next.js', icon: '⚛', description: 'Responsive frontends with reusable components, fast navigation and polished interaction.', uses: ['Components', 'Hooks', 'SSR', 'Routing'], tools: ['React', 'Next.js', 'CSS', 'JavaScript'], level: 84 },
    node: { title: 'Node / Express', icon: 'JS', description: 'Backend services, APIs, middleware and secure application workflows.', uses: ['REST APIs', 'Middleware', 'Auth', 'Business Logic'], tools: ['Node.js', 'Express', 'JWT', 'MongoDB'], level: 82 },
    llm: { title: 'LLMs & RAG', icon: 'LLM', description: 'Connecting language models with private knowledge, tools and practical workflows.', uses: ['RAG', 'Agents', 'Tool Calling', 'Search'], tools: ['LangChain', 'Vector DBs', 'OpenAI APIs', 'Embeddings'], level: 78 }
  };

  const projectData = {
    resume: { number: '01 / 04', title: 'Smart Resume Builder', description: 'An intelligent resume platform that helps users create professional resumes using guided sections, AI suggestions and clean export-ready layouts.', stats: [['AI-assisted', 'Smart suggestions'], ['Responsive', 'Mobile friendly'], ['Practical', 'Real use case']], tags: ['Python', 'AI', 'Web App', 'PDF Export'] },
    codelearn: { number: '02 / 04', title: 'Code and Learn', description: 'A student coding platform for structured learning, programming practice, AI guidance, skill development and career-ready confidence.', stats: [['EdTech', 'Structured learning'], ['Practice', 'Coding challenges'], ['Career', 'Skill growth']], tags: ['Next.js', 'Node.js', 'PostgreSQL', 'AI'] },
    bukhlgi: { number: '03 / 04', title: 'Bukhlgi', description: 'A local food-delivery marketplace connecting restaurants and customers through ordering, self-delivery operations and scalable marketplace workflows.', stats: [['Marketplace', 'Local restaurants'], ['Ordering', 'Customer journey'], ['Operations', 'Scalable workflow']], tags: ['FoodTech', 'Marketplace', 'PHP', 'MySQL'] },
    insight: { number: '04 / 04', title: 'AI Data Analytics Agent', description: 'An AI-powered analytics agent that understands uploaded data, answers natural-language questions, builds visualisations, detects trends, forecasts outcomes and creates reports.', stats: [['Natural language', 'Ask your data'], ['Automated', 'Charts & insights'], ['Decision-ready', 'Reports & forecasts']], tags: ['Python', 'Pandas', 'LLM', 'FastAPI', 'Analytics'] }
  };

  document.querySelectorAll('[data-detail-group="about"]').forEach(button => {
    button.addEventListener('click', () => {
      const data = aboutData[button.dataset.detail];
      document.querySelectorAll('[data-detail-group="about"]').forEach(item => item.classList.toggle('active', item === button));
      const panel = document.getElementById('aboutDetail');
      panel.querySelector('.detail-kicker').textContent = data[0];
      panel.querySelector('h3').textContent = data[1];
      panel.querySelector('p').textContent = data[2];
      pulsePanel(panel);
    });
  });

  document.querySelectorAll('[data-detail-group="skill"]').forEach(button => {
    button.addEventListener('click', () => {
      const data = skillData[button.dataset.detail];
      document.querySelectorAll('[data-detail-group="skill"]').forEach(item => item.classList.toggle('active', item === button));
      const panel = document.getElementById('skillDetail');
      panel.querySelector('.detail-icon').textContent = data.icon;
      panel.querySelector('.detail-head h3').textContent = data.title;
      panel.querySelector('.detail-description').textContent = data.description;
      const lists = panel.querySelectorAll('.tag-list');
      lists[0].innerHTML = data.uses.map(tag => `<span>${tag}</span>`).join('');
      lists[1].innerHTML = data.tools.map(tag => `<span>${tag}</span>`).join('');
      panel.querySelector('.proficiency b').textContent = `${data.level}%`;
      panel.querySelector('.proficiency em').style.width = `${data.level}%`;
      pulsePanel(panel);
    });
  });

  document.querySelectorAll('[data-detail-group="project"]').forEach(button => {
    button.addEventListener('click', () => {
      const data = projectData[button.dataset.detail];
      document.querySelectorAll('[data-detail-group="project"]').forEach(item => item.classList.toggle('active', item === button));
      const panel = document.getElementById('projectDetail');
      panel.classList.remove('is-hidden');
      panel.setAttribute('aria-hidden', 'false');
      panel.querySelector('.panel-top i').textContent = data.number;
      panel.querySelector('.detail-head h3').textContent = data.title;
      panel.querySelector('.detail-description').textContent = data.description;
      panel.querySelector('.detail-stats').innerHTML = data.stats.map(([a, b]) => `<span><b>${a}</b><small>${b}</small></span>`).join('');
      panel.querySelector('.tag-list').innerHTML = data.tags.map(tag => `<span>${tag}</span>`).join('');
      pulsePanel(panel);
    });
  });

  const projectDetailPanel = document.getElementById('projectDetail');
  const projectDetailClose = document.getElementById('projectDetailClose');

  function closeProjectDetail() {
    projectDetailPanel.classList.add('is-hidden');
    projectDetailPanel.setAttribute('aria-hidden', 'true');
    document.querySelectorAll('[data-detail-group="project"]').forEach(item => item.classList.remove('active'));
  }

  projectDetailClose.addEventListener('click', closeProjectDetail);
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !projectDetailPanel.classList.contains('is-hidden')) closeProjectDetail();
  });

  function pulsePanel(panel) {
    panel.animate([
      { opacity: 0.55, transform: 'translateY(7px) scale(.985)' },
      { opacity: 1, transform: 'translateY(0) scale(1)' }
    ], { duration: 360, easing: 'cubic-bezier(.2,.75,.2,1)' });
  }

  // Ambient WebAudio: subtle hum + filtered noise. Starts only after user click.
  async function toggleSound() {
    if (!audioContext) {
      audioContext = new (window.AudioContext || window.webkitAudioContext)();
    }
    if (audioContext.state === 'suspended') await audioContext.resume();
    if (!soundOn) {
      const master = audioContext.createGain();
      master.gain.value = 0.028;
      master.connect(audioContext.destination);

      const oscillatorA = audioContext.createOscillator();
      oscillatorA.type = 'sine';
      oscillatorA.frequency.value = 54;
      const gainA = audioContext.createGain();
      gainA.gain.value = 0.45;
      oscillatorA.connect(gainA).connect(master);

      const oscillatorB = audioContext.createOscillator();
      oscillatorB.type = 'triangle';
      oscillatorB.frequency.value = 81;
      const gainB = audioContext.createGain();
      gainB.gain.value = 0.12;
      oscillatorB.connect(gainB).connect(master);

      const lfo = audioContext.createOscillator();
      lfo.frequency.value = 0.08;
      const lfoGain = audioContext.createGain();
      lfoGain.gain.value = 7;
      lfo.connect(lfoGain).connect(oscillatorB.frequency);

      oscillatorA.start(); oscillatorB.start(); lfo.start();
      audioNodes = [master, oscillatorA, oscillatorB, lfo];
      soundOn = true;
      soundLabel.textContent = 'Sound on';
      soundToggle.classList.add('active');
    } else {
      const [master, ...sources] = audioNodes;
      master.gain.exponentialRampToValueAtTime(0.0001, audioContext.currentTime + 0.25);
      window.setTimeout(() => sources.forEach(node => { try { node.stop(); } catch (_) {} }), 300);
      audioNodes = [];
      soundOn = false;
      soundLabel.textContent = 'Sound off';
      soundToggle.classList.remove('active');
    }
  }
  soundToggle.addEventListener('click', toggleSound);

  // Starfield and occasional shooting stars.
  const canvas = document.getElementById('starfield');
  const ctx = canvas.getContext('2d', { alpha: false });
  let stars = [];
  let meteors = [];
  let width = 0;
  let height = 0;
  let dpr = 1;

  function resizeCanvas() {
    dpr = Math.min(window.devicePixelRatio || 1, 1.75);
    width = window.innerWidth;
    height = window.innerHeight;
    canvas.width = Math.floor(width * dpr);
    canvas.height = Math.floor(height * dpr);
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    const amount = Math.floor((width * height) / 4200);
    stars = Array.from({ length: amount }, (_, i) => ({
      x: Math.random() * width,
      y: Math.random() * height,
      r: Math.random() < 0.07 ? 1.4 + Math.random() * 1.8 : 0.25 + Math.random() * 1.05,
      a: 0.22 + Math.random() * 0.78,
      twinkle: 0.35 + Math.random() * 1.5,
      phase: Math.random() * Math.PI * 2,
      depth: 0.15 + Math.random() * 0.85
    }));
  }

  function spawnMeteor() {
    if (document.hidden || meteors.length > 1) return;
    const fromRight = Math.random() > 0.5;
    meteors.push({
      x: fromRight ? width * (0.65 + Math.random() * 0.3) : width * (0.05 + Math.random() * 0.25),
      y: height * (0.08 + Math.random() * 0.48),
      vx: fromRight ? -8 - Math.random() * 5 : 8 + Math.random() * 5,
      vy: 4 + Math.random() * 3,
      life: 0,
      max: 45 + Math.random() * 20
    });
  }

  let lastTime = performance.now();
  function drawStars(time) {
    const dt = Math.min(32, time - lastTime);
    lastTime = time;
    ctx.fillStyle = '#000';
    ctx.fillRect(0, 0, width, height);

    const parallaxX = parseFloat(getComputedStyle(root).getPropertyValue('--mx')) || 0;
    const parallaxY = parseFloat(getComputedStyle(root).getPropertyValue('--my')) || 0;

    for (const star of stars) {
      const alpha = clamp(star.a + Math.sin(time * 0.001 * star.twinkle + star.phase) * 0.24, 0.08, 1);
      const x = star.x + parallaxX * star.depth * 6 - currentView * star.depth * 1.5;
      const y = star.y + parallaxY * star.depth * 4;
      ctx.beginPath();
      ctx.fillStyle = `rgba(${star.r > 1.7 ? '205,230,255' : '255,255,255'},${alpha})`;
      ctx.arc((x + width) % width, (y + height) % height, star.r, 0, Math.PI * 2);
      ctx.fill();
      if (star.r > 1.7) {
        ctx.strokeStyle = `rgba(205,230,255,${alpha * 0.55})`;
        ctx.lineWidth = 0.6;
        ctx.beginPath(); ctx.moveTo(x - 5, y); ctx.lineTo(x + 5, y); ctx.stroke();
        ctx.beginPath(); ctx.moveTo(x, y - 5); ctx.lineTo(x, y + 5); ctx.stroke();
      }
    }

    meteors = meteors.filter(meteor => {
      meteor.life += dt / 16.67;
      meteor.x += meteor.vx * dt / 16.67;
      meteor.y += meteor.vy * dt / 16.67;
      const fade = 1 - meteor.life / meteor.max;
      const gradient = ctx.createLinearGradient(meteor.x, meteor.y, meteor.x - meteor.vx * 13, meteor.y - meteor.vy * 13);
      gradient.addColorStop(0, `rgba(255,255,255,${fade})`);
      gradient.addColorStop(0.2, `rgba(120,210,255,${fade * 0.7})`);
      gradient.addColorStop(1, 'rgba(120,210,255,0)');
      ctx.strokeStyle = gradient;
      ctx.lineWidth = 1.8;
      ctx.beginPath();
      ctx.moveTo(meteor.x, meteor.y);
      ctx.lineTo(meteor.x - meteor.vx * 13, meteor.y - meteor.vy * 13);
      ctx.stroke();
      return meteor.life < meteor.max;
    });

    requestAnimationFrame(drawStars);
  }

  resizeCanvas();
  setInterval(spawnMeteor, 5200);
  requestAnimationFrame(drawStars);
  window.addEventListener('resize', resizeCanvas);

  setTrack(currentView);
  setActiveUI(currentView);
})();
