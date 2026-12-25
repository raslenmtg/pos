@php($posts = $posts ?? collect())

<!DOCTYPE html>
<html lang="fr-TN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Simplex Gestion | Conseils en gestion commerciale en Tunisie</title>
    <meta name="description" content="Conseils pratiques, méthodes et actualités pour les fournisseurs, grossistes et distributeurs en Tunisie. Découvrez les articles Simplex Gestion.">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="https://simplexgestion.tn/blog">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fr_TN">
    <meta property="og:site_name" content="Simplex Gestion">
    <meta property="og:url" content="https://simplexgestion.tn/blog">
    <meta property="og:title" content="Blog Simplex Gestion | Conseils en gestion commerciale">
    <meta property="og:description" content="Conseils pratiques et actualités pour mieux gérer votre activité commerciale.">
    <meta property="og:image" content="https://simplexgestion.tn/img/logo.png">
    <link rel="icon" type="image/x-icon" href="/img/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --ink:#172033; --muted:#657087; --blue:#2948ff; --line:#e8ecf3; --soft:#f5f7fc; }
        * { box-sizing:border-box; }
        body { margin:0; color:var(--ink); background:#fff; font-family:'DM Sans',sans-serif; line-height:1.7; }
        a { color:inherit; text-decoration:none; }
        .site-header { border-bottom:1px solid var(--line); }
        .header-inner { max-width:1160px; margin:auto; padding:18px 24px; display:flex; justify-content:space-between; align-items:center; gap:20px; }
        .brand { display:inline-flex; align-items:center; gap:10px; font-family:Manrope,sans-serif; font-weight:800; font-size:20px; }
        .brand img { width:38px; height:38px; object-fit:contain; }
        .nav-links { display:flex; align-items:center; gap:24px; font-size:14px; font-weight:600; }
        .nav-links a:last-child { padding:10px 16px; border-radius:9px; color:#fff; background:var(--blue); }
        .hero { background:linear-gradient(135deg,#f5f7ff,#fff 65%); border-bottom:1px solid var(--line); }
        .hero-inner { max-width:1160px; margin:auto; padding:76px 24px 68px; }
        .eyebrow { color:var(--blue); font-size:12px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
        h1,h2,h3 { font-family:Manrope,sans-serif; line-height:1.25; letter-spacing:-.03em; }
        h1 { max-width:760px; margin:14px 0; font-size:clamp(38px,5vw,58px); font-weight:800; }
        .hero p { max-width:680px; margin:0; color:var(--muted); font-size:18px; }
        .content { max-width:1160px; margin:auto; padding:54px 24px 90px; }
        .section-heading { display:flex; justify-content:space-between; align-items:end; gap:20px; margin-bottom:24px; }
        .section-heading h2 { margin:0; font-size:27px; }
        .section-heading p { margin:0; color:var(--muted); font-size:14px; }
        .post-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:24px; }
        .post-card { display:flex; flex-direction:column; overflow:hidden; border:1px solid var(--line); border-radius:15px; background:#fff; transition:transform .2s,box-shadow .2s; }
        .post-card:hover { transform:translateY(-4px); box-shadow:0 16px 36px rgba(20,35,75,.09); }
        .post-visual { min-height:190px; padding:24px; display:flex; align-items:end; color:#fff; background:radial-gradient(circle at 80% 15%,rgba(139,160,255,.9),transparent 28%),linear-gradient(130deg,#17264e,#2948ff); }
        .post-visual span { max-width:260px; font-family:Manrope,sans-serif; font-size:24px; font-weight:800; line-height:1.2; }
        .post-body { padding:22px; display:flex; flex:1; flex-direction:column; align-items:flex-start; }
        .category { color:var(--blue); font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; }
        .post-body h3 { margin:10px 0; font-size:21px; }
        .post-body p { margin:0 0 20px; color:var(--muted); font-size:14px; }
        .post-meta { display:flex; gap:12px; margin-top:auto; color:var(--muted); font-size:12px; }
        .read-more { margin-top:18px; color:var(--blue); font-size:14px; font-weight:700; }
        .empty { padding:58px 24px; border:1px dashed #cbd3e2; border-radius:15px; text-align:center; background:var(--soft); }
        .empty h2 { margin:0 0 8px; font-size:24px; }
        .empty p { margin:0; color:var(--muted); }
        .site-footer { border-top:1px solid var(--line); padding:28px 24px; color:var(--muted); font-size:13px; }
        .footer-inner { max-width:1160px; margin:auto; display:flex; justify-content:space-between; gap:15px; flex-wrap:wrap; }
        @media(max-width:850px) { .post-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media(max-width:600px) {
            .header-inner { padding:14px 18px; }
            .nav-links { gap:12px; font-size:12px; }
            .nav-links .optional { display:none; }
            .hero-inner { padding:55px 20px 48px; }
            .content { padding:38px 18px 60px; }
            .post-grid { grid-template-columns:1fr; }
            .section-heading { display:block; }
            .section-heading p { margin-top:6px; }
        }
    </style>
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="/" aria-label="Simplex Gestion - Accueil">
            <img src="/img/logo.png" alt="Simplex Gestion">
            <span>Simplex Gestion</span>
        </a>
        <nav class="nav-links" aria-label="Navigation principale">
            <a class="optional" href="/">Accueil</a>
            <a href="/blog">Blog</a>
            <a href="/contact">Contact</a>
        </nav>
    </div>
</header>

<main>
    <section class="hero">
        <div class="hero-inner">
            <span class="eyebrow">Le blog Simplex Gestion</span>
            <h1>Des idées concrètes pour mieux gérer votre activité.</h1>
            <p>Conseils pratiques, méthodes et éclairages pour les fournisseurs, grossistes, distributeurs et commerçants en Tunisie.</p>
        </div>
    </section>

    <section class="content">
        <div class="section-heading">
            <h2>Derniers articles</h2>
            <p>{{ $posts->count() }} {{ $posts->count() > 1 ? 'articles publiés' : 'article publié' }}</p>
        </div>

        @if($posts->isNotEmpty())
            <div class="post-grid">
                @foreach($posts as $post)
                    <article class="post-card">
                        <a href="{{ route('blog.show', ['slug' => $post['slug']]) }}" class="post-visual">
                            <span>{{ $post['category'] }}</span>
                        </a>
                        <div class="post-body">
                            <span class="category">{{ $post['category'] }}</span>
                            <h3><a href="{{ route('blog.show', ['slug' => $post['slug']]) }}">{{ $post['title'] }}</a></h3>
                            <p>{{ $post['excerpt'] }}</p>
                            <div class="post-meta">
                                <time datetime="{{ $post['published_at'] }}">{{ \Carbon\Carbon::parse($post['published_at'])->locale('fr')->translatedFormat('d F Y') }}</time>
                                <span>{{ $post['reading_time'] }} min de lecture</span>
                            </div>
                            <a class="read-more" href="{{ route('blog.show', ['slug' => $post['slug']]) }}">Lire l’article →</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty">
                <h2>Les premiers articles arrivent bientôt.</h2>
                <p>Nous préparons des conseils pratiques pour vous aider à mieux piloter votre activité commerciale. Revenez prochainement.</p>
            </div>
        @endif
    </section>
</main>

<footer class="site-footer">
    <div class="footer-inner">
        <span>© {{ date('Y') }} Simplex Gestion. Tous droits réservés.</span>
        <span><a href="/privacy">Confidentialité</a> · <a href="/legal">Mentions légales</a> · <a href="/contact">Contact</a></span>
    </div>
</footer>
</body>
</html>
