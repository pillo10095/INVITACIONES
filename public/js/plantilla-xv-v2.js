// plantilla-xv-v2.js - JavaScript para plantilla-xv-v2.html

(function () {
  'use strict';

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ========================================================================
  // COUNTDOWN WITH FLIP
  // ========================================================================
  const TARGET = new Date('2027-02-20T18:00:00-06:00').getTime();
  const els = {
    d: document.getElementById('cd-days'),
    h: document.getElementById('cd-hours'),
    m: document.getElementById('cd-mins'),
    s: document.getElementById('cd-secs')
  };
  const pad = (n, len) => String(Math.max(0, n)).padStart(len, '0');
  let last = { d: '', h: '', m: '', s: '' };

  function tick() {
    const diff = TARGET - Date.now();
    if (diff <= 0) {
      updateDisplay('000', '00', '00', '00');
      return;
    }
    const sec = Math.floor(diff / 1000);
    updateDisplay(
      pad(Math.floor(sec / 86400), 3),
      pad(Math.floor(sec / 3600) % 24, 2),
      pad(Math.floor(sec / 60) % 60, 2),
      pad(sec % 60, 2)
    );
  }

  function updateDisplay(d, h, m, s) {
    const vals = { d, h, m, s };
    Object.keys(vals).forEach(key => {
      const el = els[key];
      if (el && vals[key] !== last[key]) {
        if (!reduceMotion) {
          el.classList.remove('flip-in');
          el.classList.add('flip');
          requestAnimationFrame(() => {
            el.textContent = vals[key];
            el.classList.remove('flip');
            el.classList.add('flip-in');
          });
        } else {
          el.textContent = vals[key];
        }
        last[key] = vals[key];
      }
    });
  }

  tick();
  setInterval(tick, 1000);

  // ========================================================================
  // REVEAL ON SCROLL
  // ========================================================================
  const revealEls = document.querySelectorAll('.reveal');
  if (reduceMotion || !('IntersectionObserver' in window)) {
    revealEls.forEach(el => el.classList.add('is-visible'));
  } else {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
    revealEls.forEach(el => io.observe(el));
  }

  // ========================================================================
  // AUDIO PLAYER
  // ========================================================================
  const audio = document.getElementById('bg-audio');
  const playBtn = document.getElementById('audio-play');
  const pauseBtn = document.getElementById('audio-pause');
  let audioStarted = false;

  audio.src = 'assets/audio/musica-xv.mp3';
  audio.volume = 0.3;
  audio.preload = 'auto';

  function playAudio() {
    if (audio.paused) {
      return audio.play().then(() => {
        playBtn.hidden = true;
        pauseBtn.hidden = false;
      }).catch(() => {});
    }
    return Promise.resolve();
  }

  function pauseAudio() {
    audio.pause();
    playBtn.hidden = false;
    pauseBtn.hidden = true;
  }

  function tryAutoplay() {
    if (!audioStarted) {
      audioStarted = true;
      playAudio().catch(() => {});
    }
  }

  playBtn.addEventListener('click', tryAutoplay);
  pauseBtn.addEventListener('click', pauseAudio);
  tryAutoplay();

  let interactionHandler = () => {
    if (!audioStarted) {
      audioStarted = true;
      playAudio();
    }
    document.removeEventListener('scroll', interactionHandler, { passive: true });
    document.removeEventListener('click', interactionHandler, { passive: true });
  };
  document.addEventListener('scroll', interactionHandler, { passive: true });
  document.addEventListener('click', interactionHandler, { passive: true });

  // ========================================================================
  // RSVP MULTI-STEP FORM
  // ========================================================================
  const form = document.getElementById('rsvp-form');
  const done = document.getElementById('rsvp-done');
  const pasesWrap = document.getElementById('pases-wrap');
  const nameInput = document.getElementById('guest-name');
  const errName = document.getElementById('err-name');
  const errAttend = document.getElementById('err-attend');
  const pasesSelect = document.getElementById('pases');
  const acompanantesWrap = document.getElementById('acompanantes-wrap');
  const acompanantesFields = document.getElementById('acompanantes-fields');
  const errAcompanantes = document.getElementById('err-acompanantes');
  const serverError = document.getElementById('rsvp-error');
  const submitBtn = form.querySelector('button[type="submit"]');

  const steps = form.querySelectorAll('.rsvp-step');
  let currentStep = 1;

  function showStep(step) {
    steps.forEach(s => s.classList.toggle('active', parseInt(s.dataset.step) === step));
    currentStep = step;
    form.querySelectorAll('[role="progressbar"] > div').forEach((dot, idx) => {
      if (idx === 0) {
        dot.className = step >= 1 ? 'w-7 h-7 rounded-full bg-carbon text-ivory flex items-center justify-center text-sm font-medium' : 'w-7 h-7 rounded-full border-2 border-gold/25 flex items-center justify-center text-sm text-stone';
        dot.textContent = '1';
      } else if (idx === 1) {
        dot.className = step >= 2 ? 'w-7 h-7 rounded-full bg-carbon text-ivory flex items-center justify-center text-sm font-medium' : 'w-7 h-7 rounded-full border-2 border-gold/25 flex items-center justify-center text-sm text-stone';
        dot.textContent = '2';
      } else if (idx === 2) {
        dot.className = step >= 3 ? 'w-7 h-7 rounded-full bg-carbon text-ivory flex items-center justify-center text-sm font-medium' : 'w-7 h-7 rounded-full border-2 border-gold/25 flex items-center justify-center text-sm text-stone';
        dot.textContent = '3';
      }
    });
    if (window.innerWidth < 640 && !reduceMotion) {
      form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  document.getElementById('rsvp-next-1').addEventListener('click', () => {
    const name = nameInput.value.trim();
    const attend = form.querySelector('input[name="attendance"]:checked');
    let ok = true;
    if (!name) {
      errName.textContent = 'Por favor escribe tu nombre.';
      errName.classList.remove('hidden');
      nameInput.focus();
      ok = false;
    } else {
      errName.classList.add('hidden');
    }
    if (!attend) {
      errAttend.textContent = 'Selecciona si podrás asistir.';
      errAttend.classList.remove('hidden');
      ok = false;
    } else {
      errAttend.classList.add('hidden');
    }
    if (ok) showStep(2);
  });

  document.getElementById('rsvp-next-2').addEventListener('click', () => {
    const attend = form.querySelector('input[name="attendance"]:checked');
    const count = (attend && attend.value === 'yes')
      ? Math.max(0, Number(pasesSelect.value) - 1)
      : 0;
    if (count > 0) {
      let allFilled = true;
      acompanantesFields.querySelectorAll('input').forEach(input => {
        if (!input.value.trim()) {
          allFilled = false;
          input.focus();
        }
      });
      if (!allFilled) {
        errAcompanantes.textContent = 'Escribe el nombre de cada acompañante.';
        errAcompanantes.classList.remove('hidden');
        return;
      }
    }
    errAcompanantes.classList.add('hidden');
    showStep(3);
  });

  document.getElementById('rsvp-back-2').addEventListener('click', () => showStep(1));
  document.getElementById('rsvp-back-3').addEventListener('click', () => showStep(2));

  function renderAcompanantes() {
    const queryParams = new URLSearchParams(location.search);
    const isRealMode = Boolean(queryParams.get('e') && queryParams.get('t'));
    if (!isRealMode) return;
    const attend = form.querySelector('input[name="attendance"]:checked');
    const count = (attend && attend.value === 'yes')
      ? Math.max(0, Number(pasesSelect.value) - 1)
      : 0;
    acompanantesFields.innerHTML = '';
    errAcompanantes.classList.add('hidden');
    for (let i = 1; i <= count; i++) {
      const inputId = 'acompanante-' + i;
      const row = document.createElement('div');
      row.className = 'reveal';
      row.style.transitionDelay = (i * 60) + 'ms';

      const label = document.createElement('label');
      label.setAttribute('for', inputId);
      label.className = 'form-label';
      label.textContent = 'Acompañante ' + i;

      const input = document.createElement('input');
      input.id = inputId;
      input.name = 'acompanante';
      input.type = 'text';
      input.required = true;
      input.setAttribute('aria-describedby', 'err-acompanantes');
      input.placeholder = 'Tal como aparece en su invitación';
      input.className = 'input';

      row.appendChild(label);
      row.appendChild(input);
      acompanantesFields.appendChild(row);

      requestAnimationFrame(() => row.classList.add('is-visible'));
    }
    acompanantesWrap.classList.toggle('hidden', count === 0);
  }

  form.addEventListener('change', (e) => {
    if (e.target.name === 'attendance') {
      pasesWrap.classList.toggle('hidden', e.target.value !== 'yes');
      if (e.target.value) {
        errAttend.classList.add('hidden');
      }
      renderAcompanantes();
    }
    if (e.target.id === 'pases') {
      renderAcompanantes();
    }
    serverError.classList.add('hidden');
  });
  nameInput.addEventListener('input', () => {
    errName.classList.add('hidden');
    serverError.classList.add('hidden');
  });
  acompanantesFields.addEventListener('input', () => errAcompanantes.classList.add('hidden'));

  const queryParams = new URLSearchParams(location.search);
  const eventSlug = queryParams.get('e');
  const eventToken = queryParams.get('t');
  const isRealMode = Boolean(eventSlug && eventToken);

  if (isRealMode) document.getElementById('rsvp-note').hidden = true;

  function showError(node, msg) {
    node.textContent = msg;
    node.classList.remove('hidden');
  }

  function showServerError(msg) {
    showError(serverError, msg);
    serverError.focus();
  }

  function showConfirmation(firstName, detail, message) {
    document.getElementById('done-name').textContent = firstName;
    document.getElementById('done-detail').textContent = detail;
    if (message) {
      document.getElementById('done-msg').textContent = message;
    }
    form.hidden = true;
    done.hidden = false;
    done.focus();
    if (!reduceMotion) done.scrollIntoView({ behavior: 'smooth', block: 'center' });
    requestAnimationFrame(() => done.classList.add('is-visible'));
  }

  function postRsvp(formData) {
    return fetch('rsvp.php', { method: 'POST', body: formData }).then((resp) => resp.json());
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    serverError.classList.add('hidden');

    const name = nameInput.value.trim();
    const attend = form.querySelector('input[name="attendance"]:checked');
    const transporte = form.querySelector('input[name="transporte"]:checked');
    const alergias = document.getElementById('alergias').value.trim();
    const anecdota = document.getElementById('anecdota').value.trim();
    let ok = true;

    if (!name) {
      showError(errName, 'Por favor escribe tu nombre.');
      nameInput.focus();
      ok = false;
    }
    if (!attend) {
      showError(errAttend, 'Selecciona si podrás asistir.');
      ok = false;
    }
    if (!ok) return;

    const detail = attend.value === 'yes'
      ? `Reserva de ${pasesSelect.value} pase(s)`
      : 'Te vamos a extrañar';

    if (isRealMode) {
      const formData = new FormData();
      formData.append('e', eventSlug);
      formData.append('t', eventToken);

      if (attend.value === 'no') {
        formData.append('accion', 'declinar');
      } else {
        let firstEmpty = null;
        const acompanantes = [];
        acompanantesFields.querySelectorAll('input').forEach((input) => {
          const value = input.value.trim();
          if (!value && !firstEmpty) {
            firstEmpty = input;
          }
          acompanantes.push({ nombre: value });
        });
        if (firstEmpty) {
          showError(errAcompanantes, 'Escribe el nombre de cada acompañante.');
          firstEmpty.focus();
          return;
        }

        formData.append('accion', 'confirmar');
        formData.append('pases', pasesSelect.value);
        formData.append('mensaje', anecdota);
        formData.append('alergias', alergias);
        formData.append('transporte', transporte ? transporte.value : 'no');
        formData.append('acompanantes', JSON.stringify(acompanantes));
      }

      const originalLabel = submitBtn.textContent;
      submitBtn.disabled = true;
      submitBtn.textContent = 'Enviando…';
      submitBtn.classList.add('opacity-70');

      try {
        const data = await postRsvp(formData);
        if (data && data.success) {
          showConfirmation(name.split(' ')[0], detail, data.message);
        } else {
          showServerError((data && data.error) || 'No pudimos procesar tu respuesta. Inténtalo de nuevo.');
        }
      } catch (err) {
        showServerError('No pudimos enviar tu respuesta. Revisa tu conexión e inténtalo de nuevo.');
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = originalLabel;
        submitBtn.classList.remove('opacity-70');
      }
      return;
    }

    showConfirmation(name.split(' ')[0], detail, null);
  });

  document.getElementById('rsvp-again').addEventListener('click', () => {
    done.hidden = true;
    form.hidden = false;
    nameInput.focus();
    if (!reduceMotion) form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    showStep(1);
  });

  // ========================================================================
  // COPY BUTTON
  // ========================================================================
  document.getElementById('copiar-cuenta').addEventListener('click', async () => {
    const cuenta = document.getElementById('cuenta-bancaria').textContent;
    try {
      await navigator.clipboard.writeText(cuenta);
      const btn = document.getElementById('copiar-cuenta');
      const original = btn.textContent;
      btn.textContent = '¡Copiado!';
      btn.classList.add('bg-gold/10', 'border-gold');
      setTimeout(() => {
        btn.textContent = original;
        btn.classList.remove('bg-gold/10', 'border-gold');
      }, 1800);
    } catch (err) {
      const textarea = document.createElement('textarea');
      textarea.value = cuenta;
      document.body.appendChild(textarea);
      textarea.select();
      document.execCommand('copy');
      document.body.removeChild(textarea);
    }
  });

  // ========================================================================
  // DEMO BAR TOAST
  // ========================================================================
  const toast = document.getElementById('toast');
  let toastTimer = null;
  function showToast(message) {
    toast.querySelector('.toast-text').textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.classList.remove('show');
    }, 3400);
  }

  document.querySelectorAll('[data-demo-action]').forEach(btn => {
    btn.addEventListener('click', () => {
      const isRequest = /solicitar/i.test(btn.textContent);
      showToast(isRequest
        ? 'Te contactaremos para entregarte esta plantilla.'
        : 'Te contactaremos para agendar tu sesión de edición.');
    });
  });

  // ========================================================================
  // SMOOTH SCROLL
  // ========================================================================
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const targetId = this.getAttribute('href');
      if (targetId === '#') return;
      const target = document.querySelector(targetId);
      if (target) {
        e.preventDefault();
        const headerOffset = 80;
        const elementPosition = target.getBoundingClientRect().top;
        const offsetPosition = elementPosition + window.pageYOffset - headerOffset;
        window.scrollTo({ top: offsetPosition, behavior: reduceMotion ? 'auto' : 'smooth' });
        target.focus({ preventScroll: true });
      }
    });
  });

  // ========================================================================
  // SCROLL TOP
  // ========================================================================
  const scrollTopBtn = document.querySelector('.scroll-top');
  window.addEventListener('scroll', () => {
    if (window.scrollY > 300) {
      scrollTopBtn.classList.add('visible');
    } else {
      scrollTopBtn.classList.remove('visible');
    }
  }, { passive: true });
  scrollTopBtn.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
  });

})();