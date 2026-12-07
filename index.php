<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Accueil - USTO Learning | Plateforme E-Learning USTO-MB</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/usto_theme.css">
<style>
:root{
  --navy:#0e1b5c;
  --navy-deep:#0c135c;
  --royal:#2353eb;
  --royal-hover:#1a43c9;
  --indigo:#4f6bff;
  --sky:#eef2fc;
  --sky-mid:#dbe6fe;
  --bg:#f5f7fc;
  --surface:#ffffff;
  --border:#e2e8f8;
  --text:#0e1b5c;
  --text-soft:#37487a;
  --muted:#64749d;
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth;-webkit-font-smoothing:antialiased}
body{
  font-family:'Plus Jakarta Sans','DM Sans',system-ui,-apple-system,sans-serif;
  background:var(--bg);
  color:var(--text);
  line-height:1.6;
  overflow-x:hidden;
}
a{text-decoration:none;color:inherit}

/* Top Navigation */
.home-nav{
  position:sticky;
  top:0;
  z-index:100;
  background:rgba(255,255,255,.94);
  backdrop-filter:blur(12px);
  border-bottom:1px solid var(--border);
}
.nav-inner{
  max-width:1220px;
  margin:0 auto;
  padding:14px 24px;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:20px;
}
.brand{
  display:flex;
  align-items:center;
  gap:12px;
}
.brand-icon{
  width:44px;
  height:44px;
  border-radius:13px;
  background:linear-gradient(135deg,#192aa3 0%,#2353eb 55%,#4f6bff 100%);
  color:#fff;
  display:grid;
  place-items:center;
  font-size:20px;
  box-shadow:0 8px 18px rgba(35,83,235,.26);
  flex-shrink:0;
}
.brand-text strong{
  display:block;
  font-size:17px;
  font-weight:800;
  color:var(--navy);
  letter-spacing:-.02em;
  line-height:1.15;
}
.brand-text span{
  display:block;
  font-size:11.5px;
  font-weight:600;
  color:var(--muted);
}
.nav-links{
  display:flex;
  align-items:center;
  gap:26px;
}
.nav-links a{
  font-size:13.5px;
  font-weight:600;
  color:var(--text-soft);
  transition:color .18s;
}
.nav-links a:hover{color:var(--royal)}
.nav-actions{
  display:flex;
  align-items:center;
  gap:10px;
}
.lang-pill{
  display:inline-flex;
  align-items:center;
  gap:4px;
  padding:4px;
  background:var(--sky);
  border:1px solid var(--sky-mid);
  border-radius:11px;
}
.lang-pill i{
  color:var(--royal);
  font-size:13px;
  margin:0 4px 0 6px;
}
.lang-btn{
  border:none;
  background:transparent;
  color:var(--text-soft);
  font-family:inherit;
  font-size:12px;
  font-weight:700;
  padding:5px 9px;
  border-radius:8px;
  cursor:pointer;
  transition:.16s;
}
.lang-btn.active{
  background:var(--royal);
  color:#fff;
  box-shadow:0 3px 8px rgba(35,83,235,.25);
}
.btn-outline{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:10px 16px;
  border-radius:12px;
  border:1px solid #cbd6f5;
  background:#fff;
  color:var(--navy);
  font-size:13.5px;
  font-weight:700;
  transition:.18s;
}
.btn-outline:hover{
  background:var(--sky);
  border-color:var(--royal);
  color:var(--royal);
}
.btn-primary{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:10px 18px;
  border-radius:12px;
  background:linear-gradient(135deg,#2353eb,#4f6bff);
  color:#fff;
  font-size:13.5px;
  font-weight:700;
  box-shadow:0 8px 20px rgba(35,83,235,.26);
  transition:.18s;
}
.btn-primary:hover{
  background:linear-gradient(135deg,#1b43c4,#3d56eb);
  transform:translateY(-1px);
}
.mobile-toggle{
  display:none;
  width:42px;
  height:42px;
  border-radius:11px;
  border:1px solid var(--border);
  background:#fff;
  color:var(--navy);
  font-size:18px;
  cursor:pointer;
}
.mobile-drawer{
  display:none;
  padding:16px 24px 20px;
  border-top:1px solid var(--border);
  background:#fff;
  flex-direction:column;
  gap:12px;
}
.mobile-drawer.open{display:flex}
.mobile-drawer a.m-link{
  font-size:14px;
  font-weight:600;
  color:var(--text-soft);
  padding:8px 0;
  border-bottom:1px solid #f1f4fc;
}

/* Hero */
.hero{
  position:relative;
  background:
    radial-gradient(circle at 86% 14%, rgba(97,124,255,.32) 0%, transparent 45%),
    radial-gradient(circle at 12% 85%, rgba(56,108,255,.24) 0%, transparent 44%),
    linear-gradient(155deg,#192aa3 0%,#121e7d 54%,#0c135c 100%);
  color:#fff;
  padding:64px 24px 86px;
}
.hero-inner{
  max-width:900px;
  margin:0 auto;
  display:flex;
  flex-direction:column;
  align-items:center;
  text-align:center;
  gap:30px;
}
.uni-tag{
  display:inline-flex;
  align-items:center;
  gap:9px;
  padding:8px 14px;
  border-radius:10px;
  background:rgba(255,255,255,.11);
  border:1px solid rgba(255,255,255,.22);
  color:#dbe6ff;
  font-size:12.5px;
  font-weight:600;
  margin-bottom:20px;
}
.hero h1{
  font-size:clamp(28px,3.8vw,44px);
  font-weight:800;
  line-height:1.15;
  letter-spacing:-.025em;
  color:#fff;
  margin-bottom:18px;
}
.hero p.lead{
  font-size:15.5px;
  color:#dce6ff;
  max-width:590px;
  line-height:1.72;
  margin-bottom:28px;
   text-align:center;
    margin-left:auto;
  margin-right:auto;
}



.hero-cta{
  justify-content:center;
}


.btn-hero-main{
  display:inline-flex;
  align-items:center;
  gap:10px;
  padding:14px 24px;
  border-radius:14px;
  background:#ffffff;
  color:var(--navy);
  font-size:14.5px;
  font-weight:800;
  box-shadow:0 14px 30px rgba(8,14,54,.28);
  transition:.18s;
}
.btn-hero-main:hover{
  transform:translateY(-2px);
  background:#f0f5ff;
}
.btn-hero-sec{
  display:inline-flex;
  align-items:center;
  gap:10px;
  padding:14px 22px;
  border-radius:14px;
  background:rgba(255,255,255,.12);
  border:1px solid rgba(255,255,255,.28);
  color:#fff;
  font-size:14.5px;
  font-weight:700;
  transition:.18s;
}
.btn-hero-sec:hover{
  background:rgba(255,255,255,.2);
  transform:translateY(-1px);
}
.hero-meta{
  display: flex;
justify-content: center;
align-items: center;
gap: 12px;
margin: 20px auto 0;
 
}
.hero-stat{
  background:rgba(255,255,255,.09);
  border:1px solid rgba(255,255,255,.16);
  border-radius:14px;
  padding:14px;
}
.hero-stat strong{
  display:block;
  font-size:18px;
  font-weight:800;
  color:#fff;
  margin-bottom:2px;
}
.hero-stat span{
  display:block;
  font-size:12px;
  color:#c9d8ff;
}

/* Hero Right Panel */
.portal-showcase{
  background:#ffffff;
  color:var(--navy);
  border-radius:22px;
  padding:24px;
  box-shadow:0 24px 60px rgba(8,15,58,.36);
  border:1px solid rgba(255,255,255,.35);
}
.showcase-head{
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding-bottom:14px;
  margin-bottom:16px;
  border-bottom:1px solid var(--border);
}
.showcase-head strong{
  font-size:15px;
  font-weight:800;
  color:var(--navy);
}
.showcase-head span{
  font-size:11.5px;
  font-weight:700;
  color:var(--royal);
  background:var(--sky);
  padding:4px 10px;
  border-radius:8px;
}
.portal-list{
  display:flex;
  flex-direction:column;
  gap:12px;
}
.portal-item{
  display:flex;
  align-items:center;
  gap:14px;
  padding:14px;
  border-radius:15px;
  border:1px solid var(--border);
  background:#f9fbff;
  transition:.18s;
}
.portal-item:hover{
  border-color:var(--royal);
  background:#fff;
  box-shadow:0 8px 20px rgba(35,83,235,.1);
  transform:translateY(-1px);
}
.portal-ico{
  width:46px;
  height:46px;
  border-radius:13px;
  background:linear-gradient(135deg,#2353eb,#4f6bff);
  color:#fff;
  display:grid;
  place-items:center;
  font-size:18px;
  flex-shrink:0;
}
.portal-info{flex:1;min-width:0}
.portal-info strong{
  display:block;
  font-size:14px;
  font-weight:700;
  color:var(--navy);
}
.portal-info small{
  display:block;
  font-size:12px;
  color:var(--muted);
  margin-top:2px;
}
.portal-arrow{
  color:var(--royal);
  font-size:14px;
}
.showcase-foot{
  margin-top:16px;
  padding-top:14px;
  border-top:1px solid var(--border);
  display:flex;
  align-items:center;
  justify-content:space-between;
  font-size:12.5px;
  color:var(--text-soft);
}
.showcase-foot a{
  color:var(--royal);
  font-weight:700;
}
.showcase-foot a:hover{text-decoration:underline}

/* Sections */
.section{
  max-width:1220px;
  margin:0 auto;
  padding:64px 24px;
}
.section-tight{padding-top:0;margin-top:-36px;position:relative;z-index:5}
.pillars-grid{
  display:grid;
  grid-template-columns:repeat(4,1fr);
  gap:16px;
}
.pillar-card{
  background:#fff;
  border:1px solid var(--border);
  border-radius:18px;
  padding:20px;
  box-shadow:0 10px 28px rgba(14,27,92,.06);
  display:flex;
  align-items:flex-start;
  gap:14px;
}
.pillar-ico{
  width:42px;
  height:42px;
  border-radius:12px;
  background:var(--sky);
  color:var(--royal);
  display:grid;
  place-items:center;
  font-size:17px;
  flex-shrink:0;
}
.pillar-card strong{
  display:block;
  font-size:14px;
  font-weight:800;
  color:var(--navy);
  margin-bottom:3px;
}
.pillar-card span{
  display:block;
  font-size:12.5px;
  color:var(--muted);
  line-height:1.45;
}

.section-header{
  text-align:center;
  max-width:700px;
  margin:0 auto 40px;
}
.section-eyebrow{
  display:inline-block;
  font-size:12px;
  font-weight:800;
  text-transform:uppercase;
  letter-spacing:.08em;
  color:var(--royal);
  background:var(--sky);
  border:1px solid var(--sky-mid);
  padding:5px 12px;
  border-radius:8px;
  margin-bottom:12px;
}
.section-header h2{
  font-size:clamp(24px,3vw,33px);
  font-weight:800;
  color:var(--navy);
  margin-bottom:10px;
}
.section-header p{
  font-size:14.5px;
  color:var(--muted);
}

/* Role Cards */
.roles-grid{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:22px;
}
.role-card{
  background:#fff;
  border:1px solid var(--border);
  border-radius:20px;
  padding:28px 24px;
  box-shadow:0 10px 30px rgba(14,27,92,.05);
  display:flex;
  flex-direction:column;
  transition:.2s;
}
.role-card:hover{
  transform:translateY(-3px);
  border-color:#b8c8f8;
  box-shadow:0 18px 38px rgba(35,83,235,.1);
}
.role-top{
  display:flex;
  align-items:center;
  gap:14px;
  margin-bottom:16px;
}
.role-icon{
  width:52px;
  height:52px;
  border-radius:15px;
  background:linear-gradient(135deg,#192aa3,#2353eb);
  color:#fff;
  display:grid;
  place-items:center;
  font-size:21px;
  flex-shrink:0;
}
.role-card h3{
  font-size:18px;
  font-weight:800;
  color:var(--navy);
}
.role-sub{
  font-size:12.5px;
  color:var(--muted);
  font-weight:600;
}
.role-list{
  list-style:none;
  display:flex;
  flex-direction:column;
  gap:10px;
  margin:10px 0 24px;
  flex:1;
}
.role-list li{
  display:flex;
  align-items:flex-start;
  gap:10px;
  font-size:13.5px;
  color:var(--text-soft);
}
.role-list li i{
  color:var(--royal);
  margin-top:4px;
  font-size:13px;
}
.role-btn{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:8px;
  width:100%;
  padding:12px 16px;
  border-radius:12px;
  background:var(--sky);
  color:var(--royal);
  font-size:13.5px;
  font-weight:700;
  border:1px solid var(--sky-mid);
  transition:.18s;
}
.role-btn:hover{
  background:var(--royal);
  color:#fff;
  border-color:var(--royal);
}

/* Features Grid */
.features-band{
  background:#fff;
  border-top:1px solid var(--border);
  border-bottom:1px solid var(--border);
}
.features-grid{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:20px;
}
.feat-card{
  background:var(--bg);
  border:1px solid var(--border);
  border-radius:18px;
  padding:24px;
  transition:.18s;
}
.feat-card:hover{
  background:#fff;
  border-color:#bfd0fa;
  box-shadow:0 12px 28px rgba(14,27,92,.06);
}
.feat-ico{
  width:46px;
  height:46px;
  border-radius:13px;
  background:var(--sky);
  color:var(--royal);
  display:grid;
  place-items:center;
  font-size:19px;
  margin-bottom:14px;
}
.feat-card h3{
  font-size:16px;
  font-weight:800;
  color:var(--navy);
  margin-bottom:8px;
}
.feat-card p{
  font-size:13.5px;
  color:var(--text-soft);
  line-height:1.6;
}

/* Steps */
.steps-grid{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:20px;
}
.step-card{
  background:#fff;
  border:1px solid var(--border);
  border-radius:18px;
  padding:26px 24px;
  position:relative;
}
.step-num{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  width:38px;
  height:38px;
  border-radius:11px;
  background:linear-gradient(135deg,#2353eb,#4f6bff);
  color:#fff;
  font-size:14px;
  font-weight:800;
  margin-bottom:14px;
}
.step-card h3{
  font-size:16.5px;
  font-weight:800;
  color:var(--navy);
  margin-bottom:8px;
}
.step-card p{
  font-size:13.5px;
  color:var(--muted);
  line-height:1.6;
}

/* Bottom CTA Banner */
.cta-box{
  background:linear-gradient(135deg,#192aa3 0%,#2353eb 60%,#4f6bff 100%);
  border-radius:24px;
  padding:42px 36px;
  color:#fff;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:28px;
  box-shadow:0 22px 46px rgba(25,42,163,.24);
}
.cta-box h2{
  font-size:clamp(22px,2.8vw,30px);
  font-weight:800;
  color:#fff;
  margin-bottom:8px;
}
.cta-box p{
  font-size:14.5px;
  color:#e2ebff;
  max-width:600px;
}
.cta-actions{
  display:flex;
  flex-wrap:wrap;
  gap:12px;
  flex-shrink:0;
}

/* Footer */
.home-footer{
  background:#0c135c;
  color:#cbd7ff;
  padding:34px 24px;
}
.footer-inner{
  max-width:1220px;
  margin:0 auto;
  display:flex;
  flex-wrap:wrap;
  align-items:center;
  justify-content:space-between;
  gap:18px;
  font-size:13px;
}
.footer-brand strong{color:#fff;font-size:15px}
.footer-links{
  display:flex;
  flex-wrap:wrap;
  gap:20px;
}
.footer-links a{color:#dbe6ff;font-weight:600}
.footer-links a:hover{color:#fff;text-decoration:underline}

@media(max-width:1024px){
  .hero-inner{grid-template-columns:1fr;gap:30px}
  .pillars-grid{grid-template-columns:repeat(2,1fr)}
  .roles-grid,.features-grid,.steps-grid{grid-template-columns:1fr 1fr}
  .cta-box{flex-direction:column;align-items:flex-start}
}
@media(max-width:820px){
  .nav-links,.nav-actions .btn-outline,.nav-actions .btn-primary{display:none}
  .mobile-toggle{display:grid;place-items:center}
}
@media(max-width:640px){
  .hero{padding:44px 16px 70px}
  .section{padding:46px 16px}
  .pillars-grid,.roles-grid,.features-grid,.steps-grid,.hero-meta{grid-template-columns:1fr}
  .cta-box{padding:28px 20px}
}
</style>
</head>
<body>

<header class="home-nav">
  <div class="nav-inner">
    <a href="index.php" class="brand">
      <div class="brand-icon"><i class="fa-solid fa-graduation-cap"></i></div>
      <div class="brand-text">
        <strong>USTO Learning</strong>
        <span data-i18n="brand_sub">USTO-MB · Plateforme E-Learning</span>
      </div>
    </a>

    <nav class="nav-links" aria-label="Navigation principale">
      <a href="#accueil" data-i18n="nav_home">Accueil</a>
      <a href="#espaces" data-i18n="nav_spaces">Espaces</a>
      <a href="#fonctionnalites" data-i18n="nav_features">Fonctionnalités</a>
      <a href="#demarrer" data-i18n="nav_start">Comment démarrer</a>
    </nav>

    <div class="nav-actions">
      <div class="lang-pill" role="group" aria-label="Langue de la plateforme">
        <i class="fa-solid fa-globe"></i>
        <button type="button" class="lang-btn active" data-lang-btn="fr">FR</button>
        <button type="button" class="lang-btn" data-lang-btn="en">EN</button>
      </div>
      <a href="connecter.html" class="btn-outline" id="navLoginBtn">
        <i class="fa-solid fa-right-to-bracket"></i>
        <span data-i18n="btn_login">Se connecter</span>
      </a>
      <a href="insc.html" class="btn-primary" id="navRegisterBtn">
        <i class="fa-solid fa-user-plus"></i>
        <span data-i18n="btn_register">S'inscrire</span>
      </a>
      <button type="button" class="mobile-toggle" id="mobileToggle" aria-label="Menu">
        <i class="fa-solid fa-bars"></i>
      </button>
    </div>
  </div>

  <div class="mobile-drawer" id="mobileDrawer">
    <a href="#accueil" class="m-link" data-i18n="nav_home">Accueil</a>
    <a href="#espaces" class="m-link" data-i18n="nav_spaces">Espaces</a>
    <a href="#fonctionnalites" class="m-link" data-i18n="nav_features">Fonctionnalités</a>
    <a href="#demarrer" class="m-link" data-i18n="nav_start">Comment démarrer</a>
    <div style="display:flex;gap:10px;padding-top:6px">
      <a href="connecter.html" class="btn-outline" style="flex:1;justify-content:center" data-i18n="btn_login">Se connecter</a>
      <a href="insc.html" class="btn-primary" style="flex:1;justify-content:center" data-i18n="btn_register">S'inscrire</a>
    </div>
  </div>
</header>

<section class="hero" id="accueil">
  <div class="hero-inner">
    <div>
      <div class="uni-tag">
        <i class="fa-solid fa-building-columns"></i>
        <span data-i18n="uni_tag">Université des Sciences et de la Technologie d'Oran (USTO-MB)</span>
      </div>
      <h1 data-i18n="hero_title">Votre campus numérique universitaire, centralisé et sécurisé.</h1>
      <p class="lead" data-i18n="hero_lead">
        USTO Learning réunit étudiants, enseignants et administration dans un environnement bleu unifié pour partager les supports de cours, déposer les travaux pratiques, passer des quiz chronométrés et consulter les emplois du temps.
      </p>
      <div class="hero-cta">
        <a href="connecter.html" class="btn-hero-main" id="heroMainBtn">
          <i class="fa-solid fa-right-to-bracket"></i>
          <span data-i18n="hero_cta_login">Se Connecter</span>
        </a>
        <a href="insc.html" class="btn-hero-sec">
          <i class="fa-solid fa-user-plus"></i>
          <span data-i18n="hero_cta_reg">Créer un compte</span>
        </a>
      </div>
      

  </div>
</section>

<div class="section section-tight">
  <div class="pillars-grid">
    <div class="pillar-card">
      <div class="pillar-ico"><i class="fa-solid fa-book-open-reader"></i></div>
      <div>
        <strong data-i18n="pil_1_t">Ressources centralisées</strong>
        <span data-i18n="pil_1_d">Supports PDF, vidéos et fiches TD classés par spécialité et semestre.</span>
      </div>
    </div>
    <div class="pillar-card">
      <div class="pillar-ico"><i class="fa-solid fa-stopwatch"></i></div>
      <div>
        <strong data-i18n="pil_2_t">Évaluations interactives</strong>
        <span data-i18n="pil_2_d">Quiz chronométrés et suivi structuré des remises de travaux.</span>
      </div>
    </div>
    <div class="pillar-card">
      <div class="pillar-ico"><i class="fa-solid fa-shield-halved"></i></div>
      <div>
        <strong data-i18n="pil_3_t">Accès sécurisé RBAC</strong>
        <span data-i18n="pil_3_d">Authentification par rôle, protection CSRF et journal d'audit.</span>
      </div>
    </div>
    <div class="pillar-card">
      <div class="pillar-ico"><i class="fa-solid fa-calendar-days"></i></div>
      <div>
        <strong data-i18n="pil_4_t">Emplois du temps PDF</strong>
        <span data-i18n="pil_4_d">Consultation et aperçu direct des plannings publiés par l'administration.</span>
      </div>
    </div>
  </div>
</div>

<section class="section" id="espaces">
  <div class="section-header">
    <span class="section-eyebrow" data-i18n="esp_eye">Architecture par rôle</span>
    <h2 data-i18n="esp_title">Trois espaces pensés pour chaque acteur universitaire</h2>
    <p data-i18n="esp_sub">Chaque profil dispose d'une interface claire, cohérente et dédiée à ses missions pédagogiques ou administratives.</p>
  </div>

  <div class="roles-grid">
    <article class="role-card">
      <div class="role-top">
        <div class="role-icon"><i class="fa-solid fa-graduation-cap"></i></div>
        <div>
          <h3 data-i18n="role_stu_title">Espace Étudiant</h3>
          <div class="role-sub" data-i18n="role_stu_badge">Accès par Matricule BAC</div>
        </div>
      </div>
      <ul class="role-list">
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="stu_f1">Explorer les modules et télécharger les cours validés</span></li>
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="stu_f2">Déposer les devoirs et travaux pratiques en ligne</span></li>
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="stu_f3">Passer les quiz chronométrés avec score immédiat</span></li>
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="stu_f4">Consulter les emplois du temps PDF et les annonces</span></li>
      </ul>
      <a href="connecter.html" class="role-btn">
        <span data-i18n="btn_open_portal">Ouvrir la connexion</span>
        <i class="fa-solid fa-arrow-right"></i>
      </a>
    </article>

    <article class="role-card">
      <div class="role-top">
        <div class="role-icon"><i class="fa-solid fa-user-tie"></i></div>
        <div>
          <h3 data-i18n="role_prof_title">Espace Enseignant</h3>
          <div class="role-sub" data-i18n="role_prof_badge">Accès par Matricule Enseignant</div>
        </div>
      </div>
      <ul class="role-list">
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="prof_f1">Publier des cours, vidéos, supports PDF et ressources</span></li>
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="prof_f2">Créer des quiz et corriger les remises des étudiants</span></li>
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="prof_f3">Gérer le calendrier académique et les échéances</span></li>
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="prof_f4">Diffuser des annonces ciblées vers les promotions</span></li>
      </ul>
      <a href="connecter.html" class="role-btn">
        <span data-i18n="btn_open_portal">Ouvrir la connexion</span>
        <i class="fa-solid fa-arrow-right"></i>
      </a>
    </article>

    <article class="role-card">
      <div class="role-top">
        <div class="role-icon"><i class="fa-solid fa-user-shield"></i></div>
        <div>
          <h3 data-i18n="role_adm_title">Espace Administrateur</h3>
          <div class="role-sub" data-i18n="role_adm_badge">Supervision &amp; Contrôle RBAC</div>
        </div>
      </div>
      <ul class="role-list">
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="adm_f1">Valider ou refuser les demandes d'inscription</span></li>
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="adm_f2">Gérer les spécialités, modules et comptes utilisateurs</span></li>
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="adm_f3">Publier et mettre à jour les emplois du temps PDF</span></li>
        <li><i class="fa-solid fa-circle-check"></i><span data-i18n="adm_f4">Consulter les statistiques et le journal d'audit</span></li>
      </ul>
      <a href="connecter.html" class="role-btn">
        <span data-i18n="btn_open_portal">Ouvrir la connexion</span>
        <i class="fa-solid fa-arrow-right"></i>
      </a>
    </article>
  </div>
</section>

<div class="features-band" id="fonctionnalites">
  <section class="section">
    <div class="section-header">
      <span class="section-eyebrow" data-i18n="feat_eye">Fonctionnalités clés</span>
      <h2 data-i18n="feat_title">Tout l'écosystème pédagogique au même endroit</h2>
      <p data-i18n="feat_sub">Conçue pour accompagner l'enseignement hybride et à distance à l'université USTO-MB.</p>
    </div>

    <div class="features-grid">
      <div class="feat-card">
        <div class="feat-ico"><i class="fa-solid fa-folder-open"></i></div>
        <h3 data-i18n="f1_t">Bibliothèque de cours &amp; chapitres</h3>
        <p data-i18n="f1_d">Accès structuré par module avec aperçu intégré des documents PDF, vidéos pédagogiques et supports audio.</p>
      </div>
      <div class="feat-card">
        <div class="feat-ico"><i class="fa-solid fa-file-arrow-up"></i></div>
        <h3 data-i18n="f2_t">Gestion des devoirs et TP</h3>
        <p data-i18n="f2_d">Dépôt sécurisé des comptes rendus par les étudiants et suivi direct des statuts et notes par l'enseignant.</p>
      </div>
      <div class="feat-card">
        <div class="feat-ico"><i class="fa-solid fa-list-check"></i></div>
        <h3 data-i18n="f3_t">Quiz en ligne chronométrés</h3>
        <p data-i18n="f3_d">Auto-évaluation interactive avec compte à rebours, calcul automatique du score et historique des résultats.</p>
      </div>
      <div class="feat-card">
        <div class="feat-ico"><i class="fa-solid fa-bullhorn"></i></div>
        <h3 data-i18n="f4_t">Annonces universitaires</h3>
        <p data-i18n="f4_d">Communication rapide des avis d'examens, changements de salle ou informations officielles de l'administration.</p>
      </div>
      <div class="feat-card">
        <div class="feat-ico"><i class="fa-solid fa-calendar-check"></i></div>
        <h3 data-i18n="f5_t">Calendrier &amp; emplois du temps</h3>
        <p data-i18n="f5_d">Planification des séances et consultation instantanée des emplois du temps officiels au format PDF.</p>
      </div>
      <div class="feat-card">
        <div class="feat-ico"><i class="fa-solid fa-lock"></i></div>
        <h3 data-i18n="f6_t">Sécurité &amp; confidentialité</h3>
        <p data-i18n="f6_d">Protection contre les attaques CSRF/XSS, hachage sécurisé des mots de passe et verrouillage anti-force-brute.</p>
      </div>
    </div>
  </section>
</div>

<section class="section" id="demarrer">
  <div class="section-header">
    <span class="section-eyebrow" data-i18n="step_eye">Prise en main</span>
    <h2 data-i18n="step_title">Démarrez sur USTO Learning en 3 étapes</h2>
    <p data-i18n="step_sub">Un processus d'inscription encadré pour garantir l'authenticité des comptes universitaires.</p>
  </div>

  <div class="steps-grid">
    <div class="step-card">
      <div class="step-num">01</div>
      <h3 data-i18n="s1_t">Créez votre compte</h3>
      <p data-i18n="s1_d">Rendez-vous sur la page d'inscription, sélectionnez votre profil (Étudiant ou Enseignant) et renseignez votre matricule et spécialité.</p>
    </div>
    <div class="step-card">
      <div class="step-num">02</div>
      <h3 data-i18n="s2_t">Validation administrative</h3>
      <p data-i18n="s2_d">Votre demande est vérifiée et approuvée par l'administrateur afin d'autoriser l'accès aux ressources de votre filière.</p>
    </div>
    <div class="step-card">
      <div class="step-num">03</div>
      <h3 data-i18n="s3_t">Accédez à vos cours</h3>
      <p data-i18n="s3_d">Connectez-vous à votre tableau de bord pour suivre vos modules, déposer vos TP et consulter vos emplois du temps.</p>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="cta-box">
    <div>
      <h2 data-i18n="cta_t">Prêt à rejoindre votre espace USTO Learning ?</h2>
      <p data-i18n="cta_d">Connectez-vous dès maintenant avec votre matricule ou déposez votre demande d'inscription en ligne.</p>
    </div>
    <div class="cta-actions">
      <a href="connecter.html" class="btn-hero-main">
        <i class="fa-solid fa-right-to-bracket"></i>
        <span data-i18n="btn_login">Se connecter</span>
      </a>
      <a href="insc.html" class="btn-hero-sec">
        <i class="fa-solid fa-user-plus"></i>
        <span data-i18n="btn_register">S'inscrire</span>
      </a>
    </div>
  </div>
</section>



<script>
(function () {
  const LANG_KEY = 'usto_lang';
  const EN = {
    brand_sub: 'USTO-MB · E-Learning Platform',
    nav_home: 'Home',
    nav_spaces: 'Portals',
    nav_features: 'Features',
    nav_start: 'Getting Started',
    btn_login: 'Sign in',
    btn_register: 'Sign up',
    uni_tag: 'University of Science and Technology of Oran (USTO-MB)',
    hero_title: 'Your university digital campus, centralized and secure.',
    hero_lead: 'USTO Learning brings students, teachers, and administration together in a unified royal-blue environment to share course materials, submit assignments, take timed quizzes, and view timetables.',
    hero_cta_login: 'Access my portal',
    hero_cta_reg: 'Create an account',
    stat_1: 'Student, Teacher, Admin',
    stat_2: 'Courses, labs & quizzes',
    stat_3: 'Built-in bilingual UI',
    showcase_title: 'Quick portal access',
    role_stu_title: 'Student Portal',
    role_stu_short: 'Courses, lab submissions, quizzes and timetables',
    role_stu_badge: 'Access via Baccalaureate ID',
    role_prof_title: 'Teacher Portal',
    role_prof_short: 'Course publishing, calendar and module management',
    role_prof_badge: 'Access via Teacher ID',
    role_adm_title: 'Admin Console',
    role_adm_short: 'Account approvals, PDF timetables and RBAC logs',
    role_adm_badge: 'Supervision & RBAC Control',
    no_account: 'New to the platform?',
    btn_register_link: 'Student / Teacher registration →',
    pil_1_t: 'Centralized resources',
    pil_1_d: 'PDFs, videos and worksheets organized by specialty and semester.',
    pil_2_t: 'Interactive assessments',
    pil_2_d: 'Timed quizzes and structured assignment submission tracking.',
    pil_3_t: 'Secure RBAC access',
    pil_3_d: 'Role-based authentication, CSRF protection and audit logging.',
    pil_4_t: 'PDF Timetables',
    pil_4_d: 'Direct preview and download of official schedules published by admin.',
    esp_eye: 'Role-based architecture',
    esp_title: 'Three portals built for every university role',
    esp_sub: 'Each user profile gets a clear, consistent workspace tailored to academic or administrative tasks.',
    stu_f1: 'Browse modules and download approved courses',
    stu_f2: 'Submit assignments and practical work online',
    stu_f3: 'Take timed quizzes with instant grading',
    stu_f4: 'View official PDF timetables and announcements',
    prof_f1: 'Publish courses, videos, PDF files and resources',
    prof_f2: 'Create quizzes and grade student submissions',
    prof_f3: 'Manage academic calendar events and deadlines',
    prof_f4: 'Send targeted announcements to student cohorts',
    adm_f1: 'Approve or reject registration requests',
    adm_f2: 'Manage specialties, modules and user accounts',
    adm_f3: 'Publish and update official PDF timetables',
    adm_f4: 'Monitor platform analytics and audit logs',
    btn_open_portal: 'Go to Sign In',
    feat_eye: 'Key features',
    feat_title: 'The entire learning ecosystem in one place',
    feat_sub: 'Designed to support hybrid and online education across USTO-MB.',
    f1_t: 'Course & chapter library',
    f1_d: 'Structured access per module with built-in preview for PDFs, lecture videos and audio.',
    f2_t: 'Assignments & lab tracking',
    f2_d: 'Secure file submission by students and direct grading feedback from teachers.',
    f3_t: 'Timed online quizzes',
    f3_d: 'Interactive self-assessment with countdown timer, auto-scoring and attempt history.',
    f4_t: 'University announcements',
    f4_d: 'Fast communication for exam notices, schedule updates and official alerts.',
    f5_t: 'Calendar & timetables',
    f5_d: 'Session planning and instant viewing of official timetables in PDF format.',
    f6_t: 'Security & privacy',
    f6_d: 'CSRF/XSS protection, hashed passwords and brute-force login throttling.',
    step_eye: 'Onboarding',
    step_title: 'Get started on USTO Learning in 3 steps',
    step_sub: 'A supervised registration workflow ensuring authentic university accounts.',
    s1_t: 'Create your account',
    s1_d: 'Open the registration page, choose your profile (Student or Teacher) and enter your academic ID and specialty.',
    s2_t: 'Admin verification',
    s2_d: 'Your request is reviewed and approved by the administrator before granting access to your department resources.',
    s3_t: 'Access your courses',
    s3_d: 'Sign in to your dashboard to follow modules, submit labs and view timetables.',
    cta_t: 'Ready to join your USTO Learning space?',
    cta_d: 'Sign in now with your academic ID or submit your online registration request.',
    footer_uni: 'University of Science and Technology of Oran Mohamed-Boudiaf (USTO-MB)'
  };

  const FR = {};
  document.querySelectorAll('[data-i18n]').forEach(el => {
    FR[el.getAttribute('data-i18n')] = el.textContent.trim();
  });

  function getLang() {
    try {
      return localStorage.getItem(LANG_KEY) === 'en' ? 'en' : 'fr';
    } catch {
      return 'fr';
    }
  }

  function applyLang(lang) {
    const next = lang === 'en' ? 'en' : 'fr';
    document.documentElement.lang = next;
    try { localStorage.setItem(LANG_KEY, next); } catch {}
    document.title = next === 'en'
      ? 'Home - USTO Learning | USTO-MB E-Learning Platform'
      : 'Accueil - USTO Learning | Plateforme E-Learning USTO-MB';
    const map = next === 'en' ? EN : FR;
    document.querySelectorAll('[data-i18n]').forEach(el => {
      const k = el.getAttribute('data-i18n');
      if (map[k]) el.textContent = map[k];
    });
    document.querySelectorAll('[data-lang-btn]').forEach(btn => {
      btn.classList.toggle('active', btn.getAttribute('data-lang-btn') === next);
    });
  }

  document.querySelectorAll('[data-lang-btn]').forEach(btn => {
    btn.addEventListener('click', () => applyLang(btn.getAttribute('data-lang-btn')));
  });

  const toggle = document.getElementById('mobileToggle');
  const drawer = document.getElementById('mobileDrawer');
  if (toggle && drawer) {
    toggle.addEventListener('click', () => drawer.classList.toggle('open'));
    drawer.querySelectorAll('a').forEach(a => {
      a.addEventListener('click', () => drawer.classList.remove('open'));
    });
  }

  applyLang(getLang());

  // Si l'utilisateur est déjà connecté sur XAMPP, adapter le bouton principal vers son espace
  fetch('api/profil.php', { credentials: 'same-origin', cache: 'no-store' })
    .then(r => r.ok ? r.json() : null)
    .then(d => {
      if (!d || !d.success || d.csrf_token === 'preview' || !d.profile || !d.profile.role) return;
      const role = d.profile.role;
      const dest = role === 'admin'
        ? 'espace_administrateur_ustoo.html'
        : role === 'enseignant'
          ? 'platf.html'
          : 'espace_etudiant_xx.html';
      const navBtn = document.getElementById('navLoginBtn');
      const heroBtn = document.getElementById('heroMainBtn');
      const label = getLang() === 'en' ? 'My Workspace' : 'Se Connecter';
      if (navBtn) {
        navBtn.setAttribute('href', dest);
        const s = navBtn.querySelector('span');
        if (s) s.textContent = label;
      }
      if (heroBtn) {
        heroBtn.setAttribute('href', dest);
        const s = heroBtn.querySelector('span');
        if (s) s.textContent = label;
      }
    })
    .catch(() => {});
})();
</script>
</body>
</html>
