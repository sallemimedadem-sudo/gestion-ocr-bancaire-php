<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GestionOCR — Vos relevés bancaires, lus et classés automatiquement</title>
<meta name="description" content="Importez vos relevés bancaires en PDF ou image : GestionOCR les lit, les structure et les rend consultables en quelques secondes.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/entree.css">
</head>
<body>

<nav class="navbar">
  <div class="wrap">
    <a href="accueil.php" class="brand">
      <span class="brand-mark"><i class="fa-solid fa-landmark"></i></span>
      Gestion<b>OCR</b>
    </a>
    <div class="nav-links" id="navLinks">
      <a href="accueil.php">Accueil</a>
      <a href="#fonctionnalites">Services</a>
      <a href="#apropos">À propos</a>
      <a href="#contact">Contact</a>
    </div>
    <div class="nav-cta">
      <a href="register.php" class="btn btn-ghost">S'inscrire</a>
      <a href="login.php" class="btn btn-primary">Se connecter</a>
      <button class="nav-toggle" id="navToggle"><i class="fa-solid fa-bars"></i></button>
    </div>
  </div>
</nav>

<header class="hero">
  <div class="hero-blob"></div>
  <div class="wrap">
    <div class="reveal in">
      <span class="eyebrow"><i class="fa-solid fa-sparkles"></i> Lecture automatique par OCR</span>
      <h1>Vos relevés bancaires, <span>lus et classés</span> automatiquement.</h1>
      <p class="lead">Importez un PDF ou une photo de relevé : GestionOCR en extrait la banque, les montants et chaque mouvement, prêts à consulter et à vérifier — sans ressaisie manuelle.</p>
      <div class="hero-ctas">
        <a href="register.php" class="btn btn-primary btn-lg"><i class="fa-solid fa-rocket"></i> Commencer</a>
        <a href="login.php" class="btn btn-ghost btn-lg"><i class="fa-solid fa-right-to-bracket"></i> Se connecter</a>
      </div>
      <div style="margin-top:10px;">
        <a href="#fonctionnalites" style="font-size:14px;color:var(--text-muted,#8b95a5);">En savoir plus ↓</a>
      </div>
      <div class="trust-row">
        <div class="trust-item"><i class="fa-solid fa-circle-check"></i> PDF, JPG, PNG</div>
        <div class="trust-item"><i class="fa-solid fa-circle-check"></i> Contrôle et validation humaine</div>
        <div class="trust-item"><i class="fa-solid fa-circle-check"></i> Historique complet</div>
      </div>
    </div>

    <div class="reveal in">
      <div class="scan-card">
        <div class="doc-head"><span>RELEVÉ N° REL-2026-001</span><span>BIAT — SFAX CENTRE</span></div>
        <div class="scan-row scan-raw"><span>05/01</span><span>v1r3m3nt 5al41re _______</span><span>+1200,00</span></div>
        <div class="scan-row scan-raw"><span>12/01</span><span>prlvmnt fctur STEG_ _ __</span><span>-150,00</span></div>
        <div class="scan-row scan-raw"><span>20/01</span><span>4ch4t c4rte b4nc41re __</span><span>-700,00</span></div>
        <div class="scan-clean">
          <div class="scan-row"><span>05/01</span><b>Virement salaire</b><span class="credit">+1200,00</span></div>
          <div class="scan-row"><span>12/01</span><b>Prélèvement STEG</b><span class="debit">-150,00</span></div>
          <div class="scan-row"><span>20/01</span><b>Achat carte bancaire</b><span class="debit">-700,00</span></div>
        </div>
        <div class="scan-line"></div>
        <div class="scan-badge"><i class="fa-solid fa-circle-check"></i> Confiance OCR : 96,4 %</div>
      </div>
    </div>
  </div>
</header>

<section class="section" id="fonctionnalites">
  <div class="wrap">
    <div class="section-head reveal">
      <div class="section-tag">Fonctionnalités</div>
      <h2>Tout ce qu'il faut pour vos relevés</h2>
      <p>De l'import à la vérification, chaque étape est pensée pour vous faire gagner du temps.</p>
    </div>
    <div class="feature-grid">
      <div class="feature-card reveal">
        <div class="feature-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
        <h3>Import en un geste</h3>
        <p>Glissez-déposez vos relevés en PDF, JPG ou PNG — le traitement démarre immédiatement.</p>
      </div>
      <div class="feature-card reveal">
        <div class="feature-icon"><i class="fa-solid fa-magnifying-glass-chart"></i></div>
        <h3>Lecture OCR précise</h3>
        <p>Banque, IBAN, soldes et chaque mouvement sont extraits automatiquement, avec un taux de confiance affiché.</p>
      </div>
      <div class="feature-card reveal">
        <div class="feature-icon"><i class="fa-solid fa-pen-to-square"></i></div>
        <h3>Vérification simple</h3>
        <p>Corrigez en un clic ce que l'OCR n'a pas bien lu, avant validation finale.</p>
      </div>
      <div class="feature-card reveal">
        <div class="feature-icon"><i class="fa-solid fa-chart-line"></i></div>
        <h3>Tableaux de bord</h3>
        <p>Suivez vos imports, vos flux débit/crédit et votre activité en un coup d'œil.</p>
      </div>
      <div class="feature-card reveal">
        <div class="feature-icon"><i class="fa-solid fa-bell"></i></div>
        <h3>Notifications</h3>
        <p>Import terminé, analyse disponible, validation effectuée : vous êtes toujours informé.</p>
      </div>
      <div class="feature-card reveal">
        <div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
        <h3>Accès par rôle</h3>
        <p>Espace utilisateur et espace administrateur, avec des permissions dédiées à chacun.</p>
      </div>
    </div>
  </div>
</section>

<section class="section" id="apropos">
  <div class="wrap about-grid">
    <div class="about-visual reveal">
      <div class="about-stat"><i class="fa-solid fa-flag"></i><div><b>Née d'un vrai constat terrain</b><span>Trop d'heures perdues à ressaisir des relevés bancaires à la main.</span></div></div>
      <div class="about-stat"><i class="fa-solid fa-users"></i><div><b>Pensée pour deux profils</b><span>Un espace utilisateur simple, un espace administrateur complet.</span></div></div>
      <div class="about-stat"><i class="fa-solid fa-map-pin"></i><div><b>Conçue en Tunisie</b><span>Développée à Sfax, pensée pour les usages bancaires locaux.</span></div></div>
    </div>
    <div class="about-copy reveal">
      <div class="section-tag">À propos</div>
      <h2>Une équipe qui automatise sans jamais retirer le contrôle humain</h2>
      <p>GestionOCR est né d'un besoin simple : arrêter de ressaisir à la main des dizaines de lignes de relevés bancaires chaque mois. Notre lecture automatique fait le gros du travail, mais chaque relevé reste vérifiable et modifiable avant validation.</p>
      <p>Le projet est pensé comme une brique complète : import, lecture, vérification, historique et notifications, avec des accès distincts pour les utilisateurs et les administrateurs.</p>
      <ul>
        <li><i class="fa-solid fa-circle-check"></i> Une seule plateforme pour tous vos relevés</li>
        <li><i class="fa-solid fa-circle-check"></i> Aucune donnée traitée sans votre validation</li>
        <li><i class="fa-solid fa-circle-check"></i> Conçue pour évoluer avec vos besoins</li>
      </ul>
    </div>
  </div>
</section>

<section class="section" id="pourquoi" style="padding-top:0;">
  <div class="why-section">
    <div class="section-head reveal">
      <div class="section-tag">Pourquoi choisir GestionOCR</div>
      <h2>Quatre raisons de nous faire confiance</h2>
      <p>L'automatisation fait le gros du travail, vous gardez toujours le dernier mot.</p>
    </div>
    <div class="why-icon-grid">
      <div class="why-icon-item reveal"><div class="why-icon-badge"><i class="fa-solid fa-bolt"></i></div><h4>Rapidité</h4><p>Un relevé importé est lu et structuré en quelques secondes, sans ressaisie manuelle.</p></div>
      <div class="why-icon-item reveal"><div class="why-icon-badge"><i class="fa-solid fa-shield-halved"></i></div><h4>Sécurité</h4><p>Accès par rôle, session protégée et contrôle humain avant toute validation.</p></div>
      <div class="why-icon-item reveal"><div class="why-icon-badge"><i class="fa-solid fa-wand-magic-sparkles"></i></div><h4>Simplicité</h4><p>Une interface claire, pensée pour être utilisée sans formation ni documentation.</p></div>
      <div class="why-icon-item reveal"><div class="why-icon-badge"><i class="fa-solid fa-headset"></i></div><h4>Support client</h4><p>Une équipe disponible pour répondre à vos questions et vous accompagner.</p></div>
    </div>
  </div>
</section>

<section class="section" id="stats">
  <div class="wrap">
    <div class="section-head reveal">
      <div class="section-tag">En chiffres</div>
      <h2>GestionOCR, déjà adopté</h2>
      <p>Quelques chiffres qui résument l'activité de la plateforme.</p>
    </div>
    <div class="stats-grid">
      <div class="stat-item reveal"><div class="stat-num" data-count="12500">0</div><span>Utilisateurs actifs</span></div>
      <div class="stat-item reveal"><div class="stat-num" data-count="48000">0</div><span>Relevés traités</span></div>
      <div class="stat-item reveal"><div class="stat-num" data-count="98" data-suffix="%">0</div><span>Taux de satisfaction</span></div>
      <div class="stat-item reveal"><div class="stat-num" data-count="15" data-suffix="s">0</div><span>Temps de lecture moyen</span></div>
    </div>
  </div>
</section>

<section class="section" id="temoignages" style="background:var(--card);">
  <div class="wrap">
    <div class="section-head reveal">
      <div class="section-tag">Témoignages</div>
      <h2>Ce qu'en disent nos utilisateurs</h2>
      <p>Des retours d'utilisateurs et d'administrateurs au quotidien.</p>
    </div>
    <div class="testimonial-grid">
      <div class="testimonial-card reveal">
        <div class="testimonial-stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
        <p class="quote">« Je gagne facilement deux heures par mois sur le rapprochement bancaire. L'OCR est bluffant de précision. »</p>
        <div class="testimonial-person">
          <div class="testimonial-avatar">MB</div>
          <div><b>Mouna Ben Salah</b><span>Comptable, Sfax</span></div>
        </div>
      </div>
      <div class="testimonial-card reveal">
        <div class="testimonial-stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
        <p class="quote">« Le suivi par rôle est parfait pour notre équipe : chacun voit exactement ce dont il a besoin, rien de plus. »</p>
        <div class="testimonial-person">
          <div class="testimonial-avatar">KA</div>
          <div><b>Karim Ayari</b><span>Administrateur, agence BIAT</span></div>
        </div>
      </div>
      <div class="testimonial-card reveal">
        <div class="testimonial-stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star-half-stroke"></i></div>
        <p class="quote">« Interface très claire, même sans être à l'aise avec l'informatique. Les notifications sont bien pensées. »</p>
        <div class="testimonial-person">
          <div class="testimonial-avatar">SJ</div>
          <div><b>Sami Jaziri</b><span>Utilisateur particulier</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="faq">
  <div class="wrap">
    <div class="section-head reveal">
      <div class="section-tag">FAQ</div>
      <h2>Questions fréquentes</h2>
      <p>Tout ce que l'on nous demande le plus souvent.</p>
    </div>
    <div class="faq-list reveal">
      <details class="faq-item">
        <summary>Quels formats de fichiers puis-je importer ?<i class="fa-solid fa-plus"></i></summary>
        <div class="faq-answer">Les relevés bancaires sont acceptés en PDF, JPG et PNG. La lecture OCR s'applique automatiquement dès l'import.</div>
      </details>
      <details class="faq-item">
        <summary>Mes données bancaires sont-elles en sécurité ?<i class="fa-solid fa-plus"></i></summary>
        <div class="faq-answer">L'accès est protégé par un système de comptes avec rôles distincts (utilisateur / administrateur) et chaque session est vérifiée sur les pages privées de l'application.</div>
      </details>
      <details class="faq-item">
        <summary>La lecture automatique remplace-t-elle une vérification humaine ?<i class="fa-solid fa-plus"></i></summary>
        <div class="faq-answer">Non. L'OCR extrait et structure les données, mais chaque relevé reste modifiable et doit être validé avant d'être considéré comme fiable.</div>
      </details>
      <details class="faq-item">
        <summary>Puis-je créer plusieurs comptes utilisateurs ?<i class="fa-solid fa-plus"></i></summary>
        <div class="faq-answer">Oui, l'inscription est ouverte depuis la page « S'inscrire », et un administrateur peut gérer les comptes depuis son espace dédié.</div>
      </details>
      <details class="faq-item">
        <summary>Comment contacter le support ?<i class="fa-solid fa-plus"></i></summary>
        <div class="faq-answer">Via le formulaire de la section Contact ci-dessous, ou directement par email ou téléphone aux coordonnées indiquées.</div>
      </details>
    </div>
  </div>
</section>

<section class="section" id="contact" style="background:var(--card);">
  <div class="wrap">
    <div class="section-head reveal">
      <div class="section-tag">Contact</div>
      <h2>Une question ? Écrivez-nous</h2>
      <p>Notre équipe vous répond sous 24 à 48h ouvrées.</p>
    </div>
    <div class="contact-grid">
      <div class="contact-info reveal">
        <h3>Coordonnées</h3>
        <p>Une équipe disponible du lundi au vendredi pour vous accompagner.</p>
        <div class="contact-info-item"><i class="fa-solid fa-envelope"></i><div><b>Email</b><span>contact@gestionocr.tn</span></div></div>
        <div class="contact-info-item"><i class="fa-solid fa-phone"></i><div><b>Téléphone</b><span>+216 XX XXX XXX</span></div></div>
        <div class="contact-info-item"><i class="fa-solid fa-location-dot"></i><div><b>Adresse</b><span>Sfax, Tunisie</span></div></div>
        <div class="social-row" style="margin-top:22px;">
          <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
          <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
          <a href="#"><i class="fa-brands fa-github"></i></a>
        </div>
      </div>
      <form class="contact-form reveal" id="contactForm" novalidate>
        <div class="form-success" id="contactSuccess"><i class="fa-solid fa-circle-check"></i> Message envoyé, merci ! Nous revenons vers vous rapidement.</div>
        <div class="form-row-2">
          <div class="field"><label for="cName">Nom</label><input type="text" id="cName" name="name" required></div>
          <div class="field"><label for="cEmail">Email</label><input type="email" id="cEmail" name="email" required></div>
        </div>
        <div class="field"><label for="cSubject">Sujet</label><input type="text" id="cSubject" name="subject"></div>
        <div class="field"><label for="cMessage">Message</label><textarea id="cMessage" name="message" required></textarea></div>
        <button type="submit" class="btn btn-primary btn-block">Envoyer le message</button>
      </form>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="cta-banner reveal">
      <div>
        <h2>Prêt à essayer GestionOCR ?</h2>
        <p>Connectez-vous pour accéder à votre espace.</p>
      </div>
      <a href="login.php" class="btn btn-primary btn-lg">Se connecter <i class="fa-solid fa-arrow-right"></i></a>
    </div>
  </div>
</section>

<footer>
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="accueil.php" class="brand">
          <span class="brand-mark"><i class="fa-solid fa-landmark"></i></span> Gestion<b>OCR</b>
        </a>
        <p>Import, lecture OCR et gestion de vos relevés bancaires — pensé pour réduire la saisie manuelle et fiabiliser le rapprochement bancaire.</p>
        <div class="social-row" style="margin-top:18px;">
          <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
          <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
          <a href="#"><i class="fa-brands fa-github"></i></a>
        </div>
      </div>
      <div class="footer-col">
        <h5>Produit</h5>
        <a href="#fonctionnalites">Services</a>
        <a href="#apropos">À propos</a>
        <a href="register.php">S'inscrire</a>
        <a href="login.php">Se connecter</a>
      </div>
      <div class="footer-col">
        <h5>Ressources</h5>
        <a href="#faq">FAQ</a>
        <a href="#temoignages">Témoignages</a>
        <a href="#contact">Contact</a>
      </div>
      <div class="footer-col">
        <h5>Légal</h5>
        <a href="politique-confidentialite.php">Politique de confidentialité</a>
        <a href="conditions-utilisation.php">Conditions d'utilisation</a>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; 2026 GestionOCR — projet académique</span>
      <span>Conçu avec soin pour un usage professionnel</span>
    </div>
  </div>
</footer>

<script src="assets/js/landing.js"></script>
</body>
</html>
