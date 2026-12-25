<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog - Simplex Gestion</title>
    <meta name="description" content="Guides pratiques sur la fiscalité tunisienne (retenue à la source, timbre, FODEC, TEJ), la gestion de stock multi-dépôts et le choix d'un logiciel de gestion commerciale.">
    <link rel="canonical" href="https://simplexgestion.tn/blog">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/boxicons/2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2948ff;
            --primary-dark: #1a35cc;
            --secondary: #333d50;
            --dark: #0f172a;
            --light: #f8fafc;
            --glass-bg: rgba(255, 255, 255, 0.95);
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: var(--dark);
            background: radial-gradient(circle at 100% 0%, #eff4ff 0%, #ffffff 50%);
            line-height: 1.7;
            overflow-x: hidden;
        }

        .navbar {
            background: var(--glass-bg);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.4rem;
            letter-spacing: -0.4px;
        }

        .blog-hero {
            padding-top: 130px;
            padding-bottom: 28px;
        }

        .blog-hero h1 {
            font-size: 2.4rem;
            font-weight: 800;
            letter-spacing: -0.8px;
            margin-bottom: 0.75rem;
            color: var(--dark);
        }

        .blog-hero p {
            max-width: 760px;
            color: var(--secondary);
        }

        .blog-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(41, 72, 255, 0.2);
            color: var(--primary);
            background: #eef2ff;
            border-radius: 999px;
            padding: 6px 14px;
            font-weight: 700;
            font-size: 0.86rem;
            margin-bottom: 16px;
        }

        .blog-section {
            padding: 16px 0 56px;
        }

        .post-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.06);
            padding: 28px 30px;
            height: 100%;
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: var(--dark);
            transition: transform 0.2s ease, border-color 0.2s ease;
        }

        .post-card:hover {
            transform: translateY(-4px);
            border-color: var(--primary);
            color: var(--dark);
        }

        .post-card .post-category {
            display: inline-flex;
            align-self: flex-start;
            border-radius: 999px;
            padding: 4px 12px;
            font-size: 0.78rem;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .cat-fiscalite {
            background: #eef2ff;
            color: var(--primary);
        }

        .cat-guide {
            background: #ecfdf5;
            color: #059669;
        }

        .cat-stock {
            background: #fff7ed;
            color: #ea580c;
        }

        .post-card h2 {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -0.3px;
            margin-bottom: 10px;
        }

        .post-card p {
            color: var(--secondary);
            font-size: 0.94rem;
            margin-bottom: 16px;
            flex-grow: 1;
        }

        .post-meta {
            font-size: 0.84rem;
            color: #64748b;
            display: flex;
            gap: 14px;
        }

        .post-meta i { color: var(--primary); }

        .read-more {
            margin-top: 10px;
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--primary);
        }

        footer {
            margin-top: 48px;
        }

        @media (max-width: 768px) {
            .blog-hero {
                padding-top: 108px;
                padding-bottom: 20px;
            }

            .blog-hero h1 {
                font-size: 1.75rem;
            }

            .post-card {
                padding: 22px 20px;
                border-radius: 14px;
            }

            .navbar .btn {
                font-size: 0.85rem;
                padding: 8px 14px;
            }
        }
    </style>
</head>
<body>
@include('seo.navbar')

<main>
    <section class="blog-hero">
        <div class="container">
            <span class="blog-badge"><i class='bx bx-book-content'></i> Blog Simplex Gestion</span>
            <h1>Guides & conseils</h1>
            <p>Fiscalité tunisienne, gestion de stock multi-dépôts, caisse et point de vente : des guides pratiques écrits pour les commerçants, grossistes et distributeurs tunisiens.</p>
        </div>
    </section>

    <section class="blog-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <a href="/blog/retenue-a-la-source-tunisie" class="post-card">
                        <span class="post-category cat-fiscalite">Fiscalité tunisienne</span>
                        <h2>Retenue à la source : guide complet</h2>
                        <p>Taux 2026, seuil des 1 000 DT, calcul sur une facture réelle, déclaration mensuelle et plateforme TEJ : tout sur la RAS.</p>
                        <div class="post-meta"><span><i class='bx bx-calendar'></i> 7 déc. 2026</span><span><i class='bx bx-time-five'></i> 9 min</span></div>
                        <span class="read-more">Lire l'article <i class='bx bx-right-arrow-alt'></i></span>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="/blog/timbre-fiscal-facture-tunisie" class="post-card">
                        <span class="post-category cat-fiscalite">Fiscalité tunisienne</span>
                        <h2>Timbre fiscal sur facture</h2>
                        <p>1 DT par facture en espèces, barème des grandes surfaces, exonérations et pièges du paiement mixte : les règles à appliquer.</p>
                        <div class="post-meta"><span><i class='bx bx-calendar'></i> 7 déc. 2026</span><span><i class='bx bx-time-five'></i> 6 min</span></div>
                        <span class="read-more">Lire l'article <i class='bx bx-right-arrow-alt'></i></span>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="/blog/fodec-tunisie-calcul" class="post-card">
                        <span class="post-category cat-fiscalite">Fiscalité tunisienne</span>
                        <h2>FODEC : taux et calcul</h2>
                        <p>Qui paie la taxe de compétitivité, comment l'insérer dans une facture sans fausser la TVA, et comment la déclarer.</p>
                        <div class="post-meta"><span><i class='bx bx-calendar'></i> 7 déc. 2026</span><span><i class='bx bx-time-five'></i> 6 min</span></div>
                        <span class="read-more">Lire l'article <i class='bx bx-right-arrow-alt'></i></span>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="/blog/tej-facturation-electronique-tunisie" class="post-card">
                        <span class="post-category cat-fiscalite">Fiscalité tunisienne</span>
                        <h2>TEJ & facturation électronique</h2>
                        <p>Obligations 2026, extension aux prestations de services, amendes : ce que votre logiciel doit déjà savoir faire.</p>
                        <div class="post-meta"><span><i class='bx bx-calendar'></i> 7 déc. 2026</span><span><i class='bx bx-time-five'></i> 7 min</span></div>
                        <span class="read-more">Lire l'article <i class='bx bx-right-arrow-alt'></i></span>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="/blog/choisir-logiciel-gestion-commerciale-tunisie" class="post-card">
                        <span class="post-category cat-guide">Guide d'achat</span>
                        <h2>Choisir son logiciel de gestion</h2>
                        <p>Les 7 critères qui comptent vraiment pour un logiciel de gestion et de caisse en Tunisie, avec une grille de comparaison.</p>
                        <div class="post-meta"><span><i class='bx bx-calendar'></i> 7 déc. 2026</span><span><i class='bx bx-time-five'></i> 9 min</span></div>
                        <span class="read-more">Lire l'article <i class='bx bx-right-arrow-alt'></i></span>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="/blog/gestion-stock-multi-depots" class="post-card">
                        <span class="post-category cat-stock">Gestion de stock</span>
                        <h2>Stock multi-dépôts : le guide</h2>
                        <p>Stock par emplacement, transferts tracés, inventaires tournants et seuils par dépôt : les bonnes pratiques du multi-dépôts.</p>
                        <div class="post-meta"><span><i class='bx bx-calendar'></i> 7 déc. 2026</span><span><i class='bx bx-time-five'></i> 8 min</span></div>
                        <span class="read-more">Lire l'article <i class='bx bx-right-arrow-alt'></i></span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

@include('seo.footer')
</body>
</html>
