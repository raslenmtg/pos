<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des ventes en Tunisie | Simplex Gestion</title>
    <meta name="title" content="Gestion des ventes en Tunisie | Simplex Gestion">
    <meta name="description" content="Gérez vos devis, ventes, factures, paiements, remises et livraisons avec Simplex Gestion. Personnalisez vos bons de livraison et suivez les soldes clients.">
    <meta name="author" content="Simplex Gestion">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <meta name="googlebot" content="index, follow">
    <link rel="canonical" href="{{ url('/fonctionnalites/gestion-ventes') }}">
    <meta name="language" content="French">
    <meta name="geo.region" content="TN">
    <meta name="geo.placename" content="Tunisia">

    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/fonctionnalites/gestion-ventes') }}">
    <meta property="og:title" content="Gestion des ventes et facturation | Simplex Gestion">
    <meta property="og:description" content="Du devis à l’encaissement, centralisez vos ventes, les règlements clients, les tarifs et les livraisons avec Simplex Gestion en Tunisie.">
    <meta property="og:image" content="{{ url('/img/logo.png') }}">
    <meta property="og:locale" content="fr_TN">
    <meta property="og:site_name" content="Simplex Gestion">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ url('/fonctionnalites/gestion-ventes') }}">
    <meta name="twitter:title" content="Gestion des ventes | Simplex Gestion">
    <meta name="twitter:description" content="Devis, factures, paiements, grilles tarifaires et bons de livraison personnalisables : découvrez le module Ventes de Simplex Gestion.">
    <meta name="twitter:image" content="{{ url('/img/logo.png') }}">

    <link rel="icon" type="image/x-icon" href="/img/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="/img/apple-touch-icon.png">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/boxicons/2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --sg-primary: #2948ff;
            --sg-primary-dark: #1e35c9;
            --sg-accent: #13b981;
            --sg-ink: #111827;
            --sg-muted: #64748b;
            --sg-border: #e2e8f0;
            --sg-bg: #f7f9fc;
            --sg-radius: 18px;
            --sg-shadow: 0 18px 45px rgba(15, 23, 42, .07);
        }
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: 95px; }
        body { margin: 0; color: var(--sg-ink); background: #fff; font-family: 'Plus Jakarta Sans', Arial, sans-serif; line-height: 1.7; }
        a { color: var(--sg-primary); }
         .sg-brand img { width: 35px; height: 35px; object-fit: contain; }
        .sg-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 19px; border: 1px solid transparent; border-radius: 11px; font-weight: 700; font-size: .91rem; text-decoration: none; transition: .2s ease; }
        .sg-btn-primary { background: var(--sg-primary); color: #fff; box-shadow: 0 8px 20px rgba(41,72,255,.18); }
        .sg-btn-primary:hover { color: #fff; background: var(--sg-primary-dark); transform: translateY(-1px); }
        .sg-btn-light { color: var(--sg-ink); border-color: var(--sg-border); background: #fff; }
        .sg-btn-light:hover { color: var(--sg-primary); border-color: #aab7ff; background: #f9faff; }
        .sg-hero { position: relative; overflow: hidden; padding: 150px 0 72px; background: radial-gradient(circle at 90% 4%, rgba(82,119,255,.16), transparent 34%), radial-gradient(circle at 7% 50%, rgba(19,185,129,.08), transparent 26%), linear-gradient(180deg, #f8faff 0%, #fff 100%); }
        .sg-hero::after { content: ''; position: absolute; width: 360px; height: 360px; right: -180px; bottom: -210px; border: 1px solid rgba(41,72,255,.13); border-radius: 50%; box-shadow: 0 0 0 35px rgba(41,72,255,.025), 0 0 0 70px rgba(41,72,255,.025); pointer-events: none; }
        .sg-kicker i { font-size: 1rem; }
        .sg-hero h1 { max-width: 930px; margin: 0 auto 22px; font-size: clamp(2.15rem, 5vw, 3.75rem); line-height: 1.13; font-weight: 800; letter-spacing: -.055em; }
        .sg-hero h1 span { color: var(--sg-primary); }
        .sg-hero .lead { max-width: 800px; margin: 0 auto; color: #475569; font-size: clamp(1rem, 2vw, 1.14rem); }
        .sg-hero-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 12px; margin-top: 30px; }
        .sg-trust-row { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 10px 24px; margin-top: 27px; color: #5b677b; font-size: .85rem; }
        .sg-trust-row span { display: inline-flex; align-items: center; gap: 6px; }
        .sg-trust-row i { color: var(--sg-accent); font-size: 1.1rem; }
        .sg-anchor-nav { position: relative; z-index: 2; margin-top: -1px; background: #fff; border-top: 1px solid #eff2f7; border-bottom: 1px solid var(--sg-border); }
        .sg-anchor-inner { display: flex; justify-content: center; flex-wrap: wrap; gap: 8px; padding-top: 15px; padding-bottom: 15px; }
        .sg-anchor-inner a { padding: 7px 12px; border-radius: 9px; color: #475569; font-size: .84rem; font-weight: 700; text-decoration: none; }
        .sg-anchor-inner a:hover { background: #eff3ff; color: var(--sg-primary); }
        .sg-section { padding: 78px 0; }
        .sg-section-soft { background: var(--sg-bg); }
        .sg-section-head { max-width: 760px; margin-bottom: 34px; }
        .sg-section-head.center { margin-right: auto; margin-left: auto; text-align: center; }
        .sg-eyebrow { margin-bottom: 10px; color: var(--sg-primary); font-size: .77rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .sg-section h2 { margin: 0 0 14px; font-size: clamp(1.7rem, 3.6vw, 2.55rem); font-weight: 800; letter-spacing: -.045em; line-height: 1.2; }
        .sg-section-head p { margin: 0; color: var(--sg-muted); font-size: 1rem; }
        .sg-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .sg-card { min-width: 0; height: 100%; padding: 25px; background: #fff; border: 1px solid var(--sg-border); border-radius: var(--sg-radius); box-shadow: 0 4px 14px rgba(15,23,42,.025); transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease; }
        .sg-card:hover { transform: translateY(-3px); border-color: #c8d2ff; box-shadow: var(--sg-shadow); }
        .sg-icon { display: inline-flex; align-items: center; justify-content: center; width: 48px; height: 48px; margin-bottom: 17px; border-radius: 14px; color: var(--sg-primary); background: #edf1ff; font-size: 1.6rem; }
        .sg-icon.green { color: #07875b; background: #e3fbf1; }
        .sg-icon.orange { color: #b9680b; background: #fff2dc; }
        .sg-icon.purple { color: #7441c8; background: #f1eaff; }
        .sg-icon.cyan { color: #087e9a; background: #e2f8fc; }
        .sg-icon.red { color: #c44242; background: #ffeded; }
        .sg-card h3 { margin: 0 0 9px; font-size: 1.08rem; font-weight: 800; letter-spacing: -.02em; }
        .sg-card p { margin: 0 0 15px; color: var(--sg-muted); font-size: .92rem; }
        .sg-card-link { display: inline-flex; align-items: center; gap: 5px; color: var(--sg-primary); font-size: .88rem; font-weight: 800; text-decoration: none; }
        .sg-card-link:hover { gap: 9px; }
        .sg-note { margin-top: 24px; padding: 17px 20px; border: 1px solid #dce4ff; border-radius: 13px; color: #45516a; background: #f5f7ff; font-size: .91rem; }
        .sg-note strong { color: var(--sg-ink); }
        .sg-feature-split { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, .9fr); gap: 48px; align-items: center; }
        .sg-feature-split + .sg-feature-split { margin-top: 64px; }
        .sg-feature-copy .sg-eyebrow { margin-bottom: 12px; }
        .sg-feature-copy h2 { margin-bottom: 15px; }
        .sg-feature-copy > p { color: var(--sg-muted); }
        .sg-checklist { list-style: none; padding: 0; margin: 21px 0 0; display: grid; gap: 12px; }
        .sg-checklist li { display: flex; align-items: flex-start; gap: 10px; color: #475569; font-size: .94rem; }
        .sg-checklist i { flex: 0 0 auto; margin-top: 3px; color: var(--sg-accent); font-size: 1.15rem; }
        .sg-panel { padding: 26px; border: 1px solid var(--sg-border); border-radius: 20px; background: #fff; box-shadow: var(--sg-shadow); }
        .sg-panel-heading { display: flex; align-items: center; gap: 11px; padding-bottom: 17px; margin-bottom: 17px; border-bottom: 1px solid #edf0f5; font-weight: 800; }
        .sg-panel-heading i { font-size: 1.5rem; color: var(--sg-primary); }
        .sg-option-list { display: grid; gap: 11px; }
        .sg-option { display: flex; align-items: center; gap: 11px; padding: 12px 14px; background: #f8fafc; border: 1px solid #edf1f6; border-radius: 11px; font-size: .88rem; color: #334155; }
        .sg-small-caption { margin-top: 13px; color: #778398; font-size: .78rem; }
       .sg-step h3 { margin: 0 0 7px; font-size: .96rem; font-weight: 800; }
        .sg-step p { margin: 0; color: var(--sg-muted); font-size: .82rem; }
        .sg-report-grid { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 15px; }
        .sg-report { display: flex; gap: 15px; align-items: flex-start; padding: 20px; border: 1px solid var(--sg-border); border-radius: 15px; background: #fff; }
        .sg-report .sg-icon { margin: 0; flex: 0 0 auto; width: 43px; height: 43px; font-size: 1.4rem; }
        .sg-report h3 { margin: 1px 0 6px; font-size: .98rem; font-weight: 800; }
        .sg-report p { margin: 0; color: var(--sg-muted); font-size: .88rem; }
        .sg-capability-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:15px; }
        .sg-capability { padding:20px; border:1px solid var(--sg-border); border-radius:15px; background:#fff; }
        .sg-capability h3 { margin:0 0 7px; font-size:.98rem; font-weight:800; }
        .sg-capability p { margin:0; color:var(--sg-muted); font-size:.88rem; }
        .sg-module-label { display:inline-block; margin-bottom:10px; padding:5px 9px; border-radius:8px; background:#f1f5f9; color:#475569; font-size:.72rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; }
        .sg-overview-strip span { padding:8px 12px; border:1px solid var(--sg-border); border-radius:999px; background:#fff; color:#475569; font-size:.84rem; font-weight:700; }
       .sg-solution-card .sg-icon { margin-bottom: 14px; }
        .sg-solution-card h3 { color: var(--sg-ink); font-size: 1.04rem; font-weight: 800; }
        .sg-solution-card p { margin-bottom: 0; color: var(--sg-muted); font-size: .9rem; }
        .sg-faq { display: grid; gap: 12px; max-width: 900px; margin: 0 auto; }
        .sg-faq details { padding: 19px 22px; background: #fff; border: 1px solid var(--sg-border); border-radius: 13px; }
        .sg-faq summary { cursor: pointer; list-style: none; position: relative; padding-right: 30px; font-weight: 800; }
        .sg-faq summary::-webkit-details-marker { display: none; }
        .sg-faq summary::after { content: '+'; position: absolute; right: 0; top: -3px; color: var(--sg-primary); font-size: 1.45rem; font-weight: 500; }
        .sg-faq details[open] summary::after { content: '−'; }
        .sg-faq details p { margin: 13px 0 0; color: var(--sg-muted); font-size: .93rem; }
        .sg-cta { position: relative; overflow: hidden; padding: 72px 20px; color: #fff; text-align: center; background: linear-gradient(120deg,#243fe3 0%,#5268ff 60%,#6546db 100%); }
        .sg-cta h2 { max-width: 800px; margin: 0 auto 15px; font-size: clamp(1.8rem,4vw,2.65rem); font-weight: 800; letter-spacing: -.04em; }
        .sg-cta p { max-width: 720px; margin: 0 auto 27px; color: rgba(255,255,255,.85); }
        .sg-cta .sg-btn-primary { color: var(--sg-primary); background: #fff; box-shadow: none; }
        .sg-cta .sg-btn-primary:hover { background: #edf1ff; }
        .sg-cta .sg-btn-light { color: white; background: transparent; border-color: rgba(255,255,255,.65); }
        .sg-cta .sg-btn-light:hover { color: var(--sg-primary); background: white; }

        .sg-footer a { color: #cbd5e1; text-decoration: none; }
        .sg-footer a:hover { color: white; }
        @media (max-width: 991px) {
            .sg-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
            .sg-feature-split { grid-template-columns: 1fr; gap: 28px; }

        }
        @media (max-width: 575px) {
            .sg-hero { padding: 125px 0 55px; }
            .sg-section { padding: 55px 0; }
            .sg-grid, .sg-report-grid, .sg-capability-grid { grid-template-columns: 1fr; }

            .sg-card { padding: 22px; }
            .sg-anchor-inner { justify-content: flex-start; }
            .sg-nav-actions .sg-btn { padding: 9px 11px; font-size: .8rem; }
            .sg-option { align-items: flex-start; }
        }
  .sg-browser-bar { display:flex; align-items:center; gap:7px; padding:13px 16px; background:#f8fafc; border-bottom:1px solid #e7edf5; }
        .sg-browser-dot { width:8px; height:8px; border-radius:50%; background:#cbd5e1; }
        .sg-browser-address { overflow:hidden; flex:1; margin-left:8px; padding:6px 10px; border:1px solid #e2e8f0; border-radius:8px; background:#fff; color:#64748b; font-size:.72rem; white-space:nowrap; text-overflow:ellipsis; }
       .sg-store-brand span { color:var(--sg-primary); }

        .sg-store-sidebar strong { display:block; margin-bottom:9px; font-size:.72rem; }
           .sg-store-product:nth-child(2)
        .sg-store-product:nth-child(3)
        .sg-store-product:nth-child(4)
        .sg-product-info strong { display:block; color:#334155; font-size:.7rem; }
        .sg-product-info span { color:#64748b; font-size:.65rem; }

        .sg-benefit strong { display:block; margin-bottom:4px; font-size:.92rem; }
        .sg-benefit p { margin:0; color:var(--sg-muted); font-size:.85rem; }
        .sg-callout { padding:23px 25px; border:1px solid #dce4ff; border-radius:16px; background:#f5f7ff; }
        .sg-callout h3 { margin:0 0 7px; font-size:1.08rem; font-weight:800; }
        .sg-callout p { margin:0; color:#58657a; font-size:.92rem; }

    </style>

    <script type="application/ld+json">
        {
          "@context": "https://schema.org",
          "@graph": [
            {
              "@type": "WebPage",
              "name": "Gestion des ventes",
              "description": "Gérez vos devis, ventes, factures, paiements, remises et livraisons avec Simplex Gestion. Personnalisez vos bons de livraison et suivez les soldes clients.",
              "url": "/fonctionnalites/gestion-ventes",
              "inLanguage": "fr-TN",
              "isPartOf": {
                "@type": "WebSite",
                "name": "Simplex Gestion",
                "url": "/"
              }
            },
            {
              "@type": "BreadcrumbList",
              "itemListElement": [
                {
                  "@type": "ListItem",
                  "position": 1,
                  "name": "Accueil",
                  "item": "/"
                },
                {
                  "@type": "ListItem",
                  "position": 2,
                  "name": "Fonctionnalités",
                  "item": "/fonctionnalites"
                },
                {
                  "@type": "ListItem",
                  "position": 3,
                  "name": "Gestion des ventes",
                  "item": "/fonctionnalites/gestion-ventes"
                }
              ]
            },
            {
              "@type": "FAQPage",
              "mainEntity": [
                {
                  "@type": "Question",
                  "name": "Peut-on créer des devis et des factures ?",
                  "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Le module permet de préparer des devis et de gérer les ventes et factures associées. Les modèles disponibles peuvent être choisis selon vos besoins."
                  }
                },
                {
                  "@type": "Question",
                  "name": "Peut-on enregistrer un paiement partiel ?",
                  "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Oui. Les acomptes et paiements partiels peuvent être enregistrés afin de suivre le montant payé et le solde restant à encaisser."
                  }
                },
                {
                  "@type": "Question",
                  "name": "Le bon de livraison est-il personnalisable ?",
                  "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Oui. Vous pouvez choisir d’afficher ou de masquer certaines informations, notamment le total dû, le total payé, le solde client, ainsi que la signature et le cachet."
                  }
                },
                {
                  "@type": "Question",
                  "name": "Peut-on appliquer différents prix selon les clients ?",
                  "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Le module prend en charge des grilles tarifaires afin d’adapter les prix au type de clientèle et aux conditions configurées dans votre activité."
                  }
                },
                {
                  "@type": "Question",
                  "name": "Où trouver les rapports commerciaux ?",
                  "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "La page Rapports et statistiques présente les rapports disponibles, notamment les ventes par produit, les règlements, les remises et les acomptes clients."
                  }
                }
              ]
            }
          ]
        }
    </script>

</head>
<body>
@include('seo.navbar')

<main>
    <section class="sg-hero text-center">
        <div class="container position-relative" style="z-index:1">
            <h1>Pilotez chaque vente: <span>de la commande à l'encaissement</span></h1>
            <p class="lead">
                Une gestion des ventes complète et centralisée vous permet de piloter l’ensemble de votre cycle de vente avec précision, rapidité et efficacité. De la création de la facture à l’encaissement, en passant par les remises, taxes, expéditions et retours pensée pour les fournisseurs, grossistes et distributeurs tunisiens.
            </p> <div class="sg-hero-actions">
                <a href="#cycle" class="sg-btn sg-btn-primary">Découvrir le module <i class="bx bx-down-arrow-alt"></i></a>
                <a href="https://wa.me/21693796501" class="sg-btn sg-btn-light" target="_blank" rel="noopener">Demander une démonstration <i class="bx bx-message-rounded-dots"></i></a>
            </div>
            <div class="sg-trust-row">
                <span><i class="bx bx-check-circle"></i> Devis et factures</span>
                <span><i class="bx bx-check-circle"></i> Règlements et soldes clients</span>
                <span><i class="bx bx-check-circle"></i> Documents de livraison</span>
            </div>
        </div>
    </section>

    <nav class="sg-anchor-nav" aria-label="Sommaire du module ventes">
        <div class="container sg-anchor-inner">
            <a href="#cycle">Cycle de vente</a>
            <a href="#saisie">Créer une vente</a>
            <a href="#paiements">Paiements et tarifs</a>
            <a href="#documents">Documents personnalisables</a>
            <a href="#pilotage">Suivi et rapports</a>
            <a href="#faq">FAQ</a>
        </div>
    </nav>

    <section class="sg-section" id="cycle">
        <div class="container">
            <div class="sg-feature-split">
                <div class="sg-feature-copy">
                    <div class="sg-eyebrow">Une vue claire sur les opérations de vente</div>
                    <h2>Retrouvez vos ventes et leurs informations au même endroit</h2>
                    <p>La liste des ventes rassemble les informations utiles pour retrouver une transaction et suivre son état : client, date, montant, règlement et livraison. Les filtres vous aident à consulter les opérations correspondant à une période ou à une situation précise.</p>
                    <p>Vous pouvez ensuite ouvrir la vente concernée pour vérifier ses détails, reprendre un document ou consulter les informations de paiement disponibles.</p>
                    <div class="sg-checklist">
                        <div><i class="bx bx-check"></i> Recherche et filtres selon les critères disponibles</div>
                        <div><i class="bx bx-check"></i> Consultation des montants payés et des soldes restants</div>
                        <div><i class="bx bx-check"></i> Accès aux documents et informations de livraison</div>
                    </div>
                </div>
                <div class="sg-panel" aria-label="Aperçu illustratif du suivi des ventes">
                    <div class="sg-panel-heading"><span><i class="bx bx-list-ul"></i> Liste des ventes</span><span class="sg-module-label">Aperçu illustratif</span></div>
                    <div class="sg-browser-bar"><span class="sg-browser-dot"></span><span class="sg-browser-dot"></span><span class="sg-browser-dot"></span><span class="sg-browser-address">Ventes / Toutes les ventes</span></div>
                    <div class="sg-option-list">
                        <div class="sg-option"><span><strong>Facture</strong><br><small>Client et date</small></span><span><strong>Montant</strong><br><small>Statut de règlement</small></span></div>
                        <div class="sg-option"><span>FA-0001<br><small>Client A</small></span><span><strong>À consulter</strong><br><small>Payée / partielle / due</small></span></div>
                        <div class="sg-option"><span>FA-0002<br><small>Client B</small></span><span><strong>À consulter</strong><br><small>Payée / partielle / due</small></span></div>
                        <div class="sg-option"><span>FA-0003<br><small>Client C</small></span><span><strong>À consulter</strong><br><small>Payée / partielle / due</small></span></div>
                    </div>
                    <p class="sg-small-caption">Illustration de présentation — les données affichées ne sont pas des données clients réelles.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="sg-section sg-section-soft" id="saisie">
        <div class="container">
            <div class="sg-section-head center">
                <div class="sg-eyebrow">Du document à la vente</div>
                <h2>Créez vos ventes avec les informations dont vous avez besoin</h2>
                <p>Préparez une opération commerciale avec son client, ses produits, ses quantités et ses conditions. Les totaux se calculent à partir des lignes et paramètres saisis dans le formulaire.</p>
            </div>
            <div class="sg-grid">
                <article class="sg-card"><div class="sg-icon"><i class="bx bx-file"></i></div><h3>Devis et factures</h3><p>Préparez un devis pour votre client, puis poursuivez le processus avec la vente et le document correspondant. Les modèles de factures disponibles permettent de choisir une présentation adaptée.</p></article>
                <article class="sg-card"><div class="sg-icon"><i class="bx bx-barcode"></i></div><h3>Recherche des produits</h3><p>Retrouvez les articles par nom, référence ou code-barres lors de la saisie d’une vente, puis renseignez les quantités et les prix concernés.</p></article>
                <article class="sg-card"><div class="sg-icon"><i class="bx bx-purchase-tag"></i></div><h3>Prix et remises</h3><p>Appliquez les conditions tarifaires nécessaires à la transaction et enregistrez les remises selon les options proposées dans le formulaire de vente.</p></article>
                <article class="sg-card"><div class="sg-icon"><i class="bx bx-revision"></i></div><h3>Brouillons et devis</h3><p>Préparez les informations avant de finaliser une opération. Retrouvez les brouillons et devis enregistrés pour poursuivre le traitement sans tout ressaisir.</p></article>
                <article class="sg-card"><div class="sg-icon"><i class="bx bx-map"></i></div><h3>Ventes par emplacement</h3><p>Pour une entreprise qui travaille avec plusieurs magasins ou dépôts, les ventes peuvent être rattachées à l’emplacement concerné.</p></article>
                <article class="sg-card"><div class="sg-icon"><i class="bx bx-undo"></i></div><h3>Retours de vente</h3><p>Retrouvez les retours liés à l’activité commerciale et suivez leur impact sur les mouvements de stock et les montants concernés.</p></article>
            </div>
        </div>
    </section>

    <section class="sg-section" id="paiements">
        <div class="container">
            <div class="sg-section-head">
                <div class="sg-eyebrow">Encaissement et conditions commerciales</div>
                <h2>Suivez les paiements sans perdre de vue les soldes clients</h2>
                <p>Une vente ne se termine pas toujours au moment de la facturation. Enregistrez les règlements effectués et consultez les montants déjà payés ainsi que les sommes qui restent à encaisser.</p>
            </div>
            <div class="sg-capability-grid">
                <article class="sg-capability"><div class="sg-icon"><i class="bx bx-money"></i></div><h3>Règlement en espèces</h3><p>Enregistrez les paiements immédiats et consultez les montants associés à la vente.</p></article>
                <article class="sg-capability"><div class="sg-icon"><i class="bx bx-wallet"></i></div><h3>Acomptes et paiements partiels</h3><p>Enregistrez un paiement partiel et gardez une visibilité sur le reste à percevoir.</p></article>
                <article class="sg-capability"><div class="sg-icon"><i class="bx bx-credit-card"></i></div><h3>Plusieurs modes de paiement</h3><p>Selon les moyens de règlement proposés dans votre configuration, consignez les paiements et leurs informations.</p></article>
                <article class="sg-capability"><div class="sg-icon"><i class="bx bx-purchase-tag-alt"></i></div><h3>Grilles tarifaires</h3><p>Adaptez les prix au type de clientèle : gros, détail ou autres grilles configurées pour votre activité.</p></article>
                <article class="sg-capability"><div class="sg-icon"><i class='bx bxs-discount bx-flip-horizontal' ></i></div><h3>Remises commerciales</h3><p>Appliquez les remises lors de la vente et retrouvez-les dans les données disponibles pour le suivi commercial.</p></article>
                <article class="sg-capability"><div class="sg-icon"><i class="bx bx-calendar-check"></i></div><h3>Échéances et suivi</h3><p>Consultez les informations de règlement enregistrées pour mieux suivre les transactions à encaisser.</p></article>
            </div>
        </div>
    </section>

    <section class="sg-section sg-section-soft" id="documents">
        <div class="container">
            <div class="sg-feature-split">
                <div class="sg-feature-copy">
                    <div class="sg-eyebrow">Des documents adaptés à votre façon de travailler</div>
                    <h2>Personnalisez les informations affichées sur le bon de livraison</h2>
                    <p>Le bon de livraison ne répond pas toujours au même besoin qu’une facture. Simplex Gestion vous permet de choisir certaines informations à afficher ou à masquer sur le document, afin de présenter uniquement les éléments utiles à votre processus de livraison.</p>
                    <div class="sg-checklist">
                        <div><i class="bx bx-check"></i> Afficher ou masquer le total dû</div>
                        <div><i class="bx bx-check"></i> Afficher ou masquer le total payé</div>
                        <div><i class="bx bx-check"></i> Afficher ou masquer le solde du client</div>
                        <div><i class="bx bx-check"></i> Afficher ou masquer la signature et le cachet</div>
                    </div>
                    <p class="sg-note">Cette personnalisation permet d’adapter la présentation du bon de livraison à vos pratiques. Elle concerne l’affichage des informations sur le document ; elle ne remplace pas le suivi des règlements dans la gestion commerciale.</p>
                </div>
                <div class="sg-panel" aria-label="Aperçu illustratif des options du bon de livraison">
                    <div class="sg-panel-heading"><span><i class="bx bx-file-blank"></i> Options du bon de livraison</span><span class="sg-module-label">Exemple</span></div>
                    <div class="sg-option-list">
                        <div class="sg-option"><span><strong>Afficher le total dû</strong><br><small>Montant restant à régler</small></span><i class='bx bx-check-square' ></i></div>
                        <div class="sg-option"><span><strong>Afficher le total payé</strong><br><small>Montant déjà réglé</small></span><i class='bx bx-check-square' ></i></div>
                        <div class="sg-option"><span><strong>Afficher le solde client</strong><br><small>Situation du compte client</small></span><i class='bx bx-check-square' ></i></div>
                        <div class="sg-option"><span><strong>Signature et cachet</strong><br><small>Zone prévue sur le document</small></span><i class='bx bx-check-square' ></i></div>
                    </div>
                    <p class="sg-small-caption">Aperçu explicatif des options disponibles, pas une capture d’écran de l’application.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="sg-section" id="livraison">
        <div class="container">
            <div class="sg-section-head center">
                <div class="sg-eyebrow">Après la vente</div>
                <h2>Gardez le lien entre la vente, la livraison et le règlement</h2>
                <p>Les informations de livraison et les documents commerciaux complètent le suivi de la vente, en particulier pour les entreprises qui livrent régulièrement leurs clients.</p>
            </div>
            <div class="sg-grid">
                <article class="sg-card"><div class="sg-icon"><i class="bx bx-package"></i></div><h3>Informations de livraison</h3><p>Renseignez les informations d’expédition et de livraison disponibles dans la fiche de vente.</p></article>
                <article class="sg-card"><div class="sg-icon"><i class="bx bx-file-blank"></i></div><h3>Bon de livraison</h3><p>Préparez le document de livraison et adaptez l’affichage de certaines informations à votre organisation.</p></article>
                <article class="sg-card"><div class="sg-icon"><i class="bx bx-undo"></i></div><h3>Retours et ajustements</h3><p>Reliez les retours à l’activité de vente pour conserver une lecture plus claire des quantités et montants concernés.</p></article>
            </div>
            <div class="sg-callout" style="margin-top:22px">
                <strong>Vous vendez depuis un camion ?</strong>
                <p>Découvrez aussi la solution consacrée à la vente mobile et à l’organisation de l’activité depuis un véhicule.</p>
                <a class="sg-card-link" href="{{ url('/solution/vente-en-camion') }}">Découvrir la vente en camion <i class="bx bx-right-arrow-alt"></i></a>
            </div>
        </div>
    </section>

    <section class="sg-section sg-section-soft" id="pilotage">
        <div class="container">
            <div class="sg-feature-split">
                <div class="sg-feature-copy">
                    <div class="sg-eyebrow">Retrouver et analyser les opérations</div>
                    <h2>Des données de vente que vous pouvez consulter et exploiter</h2>
                    <p>Recherchez vos transactions, consultez les informations enregistrées et utilisez les possibilités d’export ou d’impression disponibles pour partager les données avec votre équipe ou préparer votre suivi.</p>
                    <p>Pour aller plus loin, les rapports de Simplex Gestion rassemblent des vues dédiées aux ventes par produit, aux règlements, aux remises et aux autres indicateurs de gestion.</p>
                    <div class="sg-hero-actions" style="justify-content:flex-start">
                        <a href="{{ url('/fonctionnalites/rapports-statistiques') }}" class="sg-btn sg-btn-primary">Découvrir les rapports <i class="bx bx-right-arrow-alt"></i></a>
                        <a href="{{ url('/fonctionnalites') }}" class="sg-btn sg-btn-light">Toutes les fonctionnalités</a>
                    </div>
                </div>
                <div class="sg-panel">
                    <div class="sg-panel-heading"><span><i class="bx bx-bar-chart-alt-2"></i> Pour le suivi commercial</span></div>
                    <div class="sg-report-grid">
                        <div class="sg-report"><div class="sg-icon"><i class="bx bx-shopping-bag"></i></div><div><strong>Ventes par produit</strong><p>Quantités et montants de vente enregistrés.</p></div></div>
                        <div class="sg-report"><div class="sg-icon"><i class="bx bx-wallet"></i></div><div><strong>Règlements</strong><p>Suivi des encaissements selon les données disponibles.</p></div></div>
                        <div class="sg-report"><div class="sg-icon"><i class='bx bxs-discount bx-flip-horizontal' ></i></div><div><strong>Remises</strong><p>Consultez les remises enregistrées sur les ventes.</p></div></div>
                        <div class="sg-report"><div class="sg-icon"><i class="bx bx-user-check"></i></div><div><strong>Clients</strong><p>Retrouvez les informations de vos relations commerciales.</p></div></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="sg-section" id="faq">
        <div class="container">
            <div class="sg-section-head center">
                <div class="sg-eyebrow">Questions fréquentes</div>
                <h2>Questions sur la gestion des ventes</h2>
                <p>Les points essentiels pour comprendre le module Ventes de Simplex Gestion.</p>
            </div>
            <div class="sg-faq">
                <details><summary>Peut-on créer des devis et des factures ?</summary><p>Le module permet de préparer des devis et de gérer les ventes et factures associées. Les modèles disponibles peuvent être choisis selon vos besoins.</p></details>
                <details><summary>Peut-on enregistrer un paiement partiel ?</summary><p>Oui. Les acomptes et paiements partiels peuvent être enregistrés afin de suivre le montant payé et le solde restant à encaisser.</p></details>
                <details><summary>Le bon de livraison est-il personnalisable ?</summary><p>Oui. Vous pouvez choisir d’afficher ou de masquer certaines informations, notamment le total dû, le total payé, le solde client, ainsi que la signature et le cachet.</p></details>
                <details><summary>Peut-on appliquer différents prix selon les clients ?</summary><p>Le module prend en charge des grilles tarifaires afin d’adapter les prix au type de clientèle et aux conditions configurées dans votre activité.</p></details>
                <details><summary>Où trouver les rapports commerciaux ?</summary><p>La page Rapports et statistiques présente les rapports disponibles, notamment les ventes par produit, les règlements, les remises et les acomptes clients.</p></details>
            </div>
        </div>
    </section>

    <section class="sg-cta">
        <div class="container position-relative" style="z-index:1">
            <h2>Découvrez comment Simplex Gestion peut organiser vos ventes</h2>
            <p>Parcourez le module avec des exemples proches de votre activité : vente en gros, commerce de détail, suivi des règlements ou gestion des livraisons.</p>
            <div class="d-flex justify-content-center flex-wrap gap-3">
                <a class="sg-btn sg-btn-primary" href="https://wa.me/21693796501" rel="noopener" target="_blank">Demander une démonstration <i class="bx bx-message-rounded-dots"></i></a>
                <a class="sg-btn sg-btn-light" href="{{ url('/fonctionnalites') }}">Toutes les fonctionnalités <i class="bx bx-grid-alt"></i></a>
            </div>
        </div>
    </section>
</main>

@include('seo.footer')
</body>
</html>
