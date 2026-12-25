<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Blog - Simplex Gestion') | Simplex Gestion</title>
    <meta name="description" content="@yield('meta_description', 'Conseils gestion commerciale, caisse POS et fiscalité tunisienne - Blog Simplex Gestion')">
    <link rel="canonical" href="@yield('canonical', 'https://simplexgestion.tn/blog')">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="Simplex Gestion">
    <meta property="og:title" content="@yield('title', 'Blog Simplex Gestion')">
    <meta property="og:description" content="@yield('meta_description', 'Conseils gestion commerciale et fiscalité tunisienne')">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:url" content="@yield('canonical', 'https://simplexgestion.tn/blog')">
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
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: var(--dark);
            background: radial-gradient(circle at 100% 0%, #eff4ff 0%, #ffffff 50%);
            line-height: 1.75;
            overflow-x: hidden;
        }

        .article-hero { padding-top: 130px; padding-bottom: 24px; }

        .article-hero h1 {
            font-size: 2.2rem; font-weight: 800; letter-spacing: -0.8px;
            margin: 0.5rem 0 1rem; color: var(--dark);
        }

        .article-meta { color: var(--secondary); font-size: 0.92rem; display: flex; gap: 18px; flex-wrap: wrap; }
        .article-meta i { color: var(--primary); }

        .article-card {
            background: #fff; border: 1px solid #e2e8f0; border-radius: 20px;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.06);
            padding: 40px 44px;
        }

        .article-body { font-size: 1.02rem; color: #1e293b; }

        .article-body h2 {
            font-size: 1.45rem; font-weight: 800; margin: 2.2rem 0 0.9rem;
            letter-spacing: -0.4px; color: var(--dark);
        }

        .article-body h3 { font-size: 1.12rem; font-weight: 700; margin: 1.6rem 0 0.6rem; }

        .article-body p { margin-bottom: 1.05rem; }

        .article-body ul, .article-body ol { padding-left: 1.4rem; margin-bottom: 1.05rem; }
        .article-body li { margin-bottom: 0.45rem; }

        .article-body table { width: 100%; border-collapse: collapse; margin: 1.2rem 0; font-size: 0.95rem; }
        .article-body th { background: #eef2ff; color: var(--dark); font-weight: 700; }
        .article-body th, .article-body td { border: 1px solid #e2e8f0; padding: 10px 14px; text-align: left; }

        .article-body blockquote {
            border-left: 4px solid var(--primary); background: #f8faff;
            padding: 14px 20px; border-radius: 0 12px 12px 0; margin: 1.2rem 0;
            color: var(--secondary); font-style: italic;
        }

        .key-facts {
            background: #f8faff; border: 1px solid #dbe3ff; border-radius: 16px;
            padding: 20px 24px; margin: 1.4rem 0;
        }
        .key-facts h2 { font-size: 1.05rem; margin: 0 0 12px; font-weight: 800; color: var(--primary); }

        .faq-section { margin-top: 2.4rem; border-top: 1px solid #e2e8f0; padding-top: 1.6rem; }
        .faq-item { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 20px; margin-bottom: 12px; }
        .faq-item h3 { margin: 0 0 8px; font-size: 1rem; font-weight: 700; }
        .faq-item p { margin: 0; color: var(--secondary); }

        .cta-box {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: #fff; border-radius: 20px; padding: 30px 34px; margin: 2.4rem 0 0;
        }
        .cta-box h2 { color: #fff; font-size: 1.3rem; font-weight: 800; margin-bottom: 8px; }
        .cta-box p { color: rgba(255,255,255,0.85); margin-bottom: 16px; }

        .related-posts { margin-top: 40px; }
        .related-posts h2 { font-size: 1.2rem; font-weight: 800; margin-bottom: 14px; }
        .related-link {
            display: flex; align-items: center; gap: 10px; background: #fff;
            border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px;
            margin-bottom: 10px; color: var(--dark); text-decoration: none; font-weight: 600;
        }
        .related-link:hover { border-color: var(--primary); color: var(--primary); }
        .related-link i { color: var(--primary); }

        .btn-primary {
            background: #fff; border: none; border-radius: 12px; padding: 10px 22px;
            font-weight: 700; color: var(--primary);
        }
        .btn-primary:hover { background: #eef2ff; }

        .blog-badge {
            display: inline-flex; align-items: center; gap: 8px;
            border: 1px solid rgba(41, 72, 255, 0.2); color: var(--primary);
            background: #eef2ff; border-radius: 999px; padding: 5px 14px;
            font-weight: 700; font-size: 0.82rem;
        }

        footer { margin-top: 48px; }

        @media (max-width: 768px) {
            .article-hero { padding-top: 108px; }
            .article-hero h1 { font-size: 1.6rem; }
            .article-card { padding: 24px 20px; border-radius: 14px; }
            .article-body { font-size: 0.98rem; }
        }
    </style>
</head>
<body>
@include('seo.navbar')

<main>
    <section class="article-hero">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <span class="blog-badge">@yield('category', 'Gestion commerciale')</span>
                    <h1>@yield('title')</h1>
                    <div class="article-meta">
                        <span><i class='bx bx-calendar'></i> @yield('date')</span>
                        <span><i class='bx bx-time-five'></i> @yield('reading_time', '6 min de lecture')</span>
                        <span><i class='bx bx-buildings'></i> Simplex Gestion</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="blog-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <article class="article-card">
                        <div class="article-body">
                            @yield('content')
                        </div>
                    </article>
                    @hasSection('related')
                    <div class="related-posts">
                        <h2>À lire également</h2>
                        @yield('related')
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</main>

@include('seo.footer')
</body>
</html>
