/**
 * landing.js — Comportements de la page d'accueil : menu mobile, révélation
 * au scroll, navbar au style dynamique. Aucune dépendance à la logique métier.
 */
document.addEventListener('DOMContentLoaded', () => {
  // Révélation douce au scroll
  const revealEls = document.querySelectorAll('.reveal');
  const io = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
  }, { threshold: 0.15 });
  revealEls.forEach(el => io.observe(el));

  // Menu mobile
  const toggle = document.getElementById('navToggle');
  const links = document.getElementById('navLinks');
  if (toggle && links) {
    toggle.addEventListener('click', () => {
      const open = links.style.display === 'flex';
      links.style.display = open ? 'none' : 'flex';
    });
  }

  // Compteurs animés de la section Statistiques
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const statEls = document.querySelectorAll('.stat-num');
  const animateCount = (el) => {
    const target = Number(el.dataset.count || 0);
    const suffix = el.dataset.suffix || '';
    if (reduceMotion) { el.textContent = target.toLocaleString('fr-FR') + suffix; return; }
    const duration = 1200;
    const start = performance.now();
    const step = (now) => {
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.round(target * eased).toLocaleString('fr-FR') + suffix;
      if (progress < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  if (statEls.length) {
    const statIo = new IntersectionObserver((entries) => {
      entries.forEach(e => { if (e.isIntersecting) { animateCount(e.target); statIo.unobserve(e.target); } });
    }, { threshold: 0.4 });
    statEls.forEach(el => statIo.observe(el));
  }

  // Formulaire de contact — envoi réel vers api/contact.php (PHP + MySQL)
  const contactForm = document.getElementById('contactForm');
  if (contactForm) {
    contactForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(contactForm);
      const btn = contactForm.querySelector('button[type="submit"]');
      const originalLabel = btn.innerHTML;
      btn.disabled = true; btn.innerHTML = 'Envoi en cours...';
      try {
        const res = await fetch('api/contact.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            name: fd.get('name'), email: fd.get('email'),
            subject: fd.get('subject'), message: fd.get('message'),
          }),
        });
        const data = await res.json();
        if (data.ok) {
          document.getElementById('contactSuccess').classList.add('show');
          contactForm.reset();
        } else {
          alert(data.message || "Une erreur est survenue, merci de réessayer.");
        }
      } catch (err) {
        alert("Impossible de contacter le serveur, merci de réessayer.");
      } finally {
        btn.disabled = false; btn.innerHTML = originalLabel;
      }
    });
  }
});
