document.addEventListener('DOMContentLoaded', () => {

  /* ---------- Menu mobile ---------- */
  const toggle = document.getElementById('navToggle');
  const links = document.getElementById('navLinks');

  if (toggle && links) {
    toggle.addEventListener('click', () => {
      const isOpen = links.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    links.querySelectorAll('.nav-links__item').forEach(item => {
      item.addEventListener('click', () => {
        links.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
      });
    });
  }

  /* ---------- Animation des jauges (hero) ---------- */
  document.querySelectorAll('.gauge__fill').forEach(fill => {
    const offset = fill.getAttribute('data-offset');
    requestAnimationFrame(() => {
      setTimeout(() => { fill.style.strokeDashoffset = offset; }, 150);
    });
  });

  /* ---------- Animation des barres de progression (projets) ---------- */
  const progressBars = document.querySelectorAll('.progress__bar');

  const revealProgress = (bar) => {
    const value = bar.getAttribute('data-fill');
    bar.style.width = value + '%';
  };

  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries, obs) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          revealProgress(entry.target);
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.4 });

    progressBars.forEach(bar => observer.observe(bar));
  } else {
    progressBars.forEach(revealProgress);
  }

  /* ---------- Filtres de tâches ---------- */
  const filtres = document.querySelectorAll('.filtre');
  const taches = document.querySelectorAll('.tache');

  filtres.forEach(btn => {
    btn.addEventListener('click', () => {
      filtres.forEach(b => b.classList.remove('is-active'));
      btn.classList.add('is-active');

      const filtre = btn.getAttribute('data-filtre');

      taches.forEach(t => {
        const estFaite = t.getAttribute('data-fait') === '1';
        let visible = true;

        if (filtre === 'en-attente') visible = !estFaite;
        if (filtre === 'faites') visible = estFaite;

        t.classList.toggle('is-hidden', !visible);
      });
    });
  });

  /* ---------- Cocher/décocher une tâche au clic (persisté en base) ---------- */
  taches.forEach(t => {
    const check = t.querySelector('.tache__check');
    if (!check) return;
    check.style.cursor = 'pointer';

    check.addEventListener('click', () => {
      const tacheId = t.getAttribute('data-id');
      if (!tacheId) return;

      // Mise à jour optimiste de l'affichage
      const estFaite = t.getAttribute('data-fait') === '1';
      t.setAttribute('data-fait', estFaite ? '0' : '1');
      t.classList.toggle('is-done', !estFaite);

      fetch('tache_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: tacheId })
      })
        .then(res => res.json())
        .then(data => {
          if (!data.succes) {
            // En cas d'échec, on annule le changement visuel
            t.setAttribute('data-fait', estFaite ? '1' : '0');
            t.classList.toggle('is-done', estFaite);
          }
        })
        .catch(() => {
          t.setAttribute('data-fait', estFaite ? '1' : '0');
          t.classList.toggle('is-done', estFaite);
        });
    });
  });

});
