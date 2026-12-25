<?php

/*
|--------------------------------------------------------------------------
| Static blog registry
|--------------------------------------------------------------------------
|
| Add one entry for each published article. The article itself lives in its
| own Blade file and owns its complete HTML, design and SEO metadata.
| No database records or migrations are required.
|
*/

return [
    'posts' => [
        [
            'slug' => 'gestion-stock-tunisie',
            'title' => 'Gestion de stock en Tunisie : méthodes et conseils pour mieux piloter votre activité',
            'excerpt' => 'Un stock mal suivi peut immobiliser votre trésorerie, provoquer des ruptures et compliquer le travail quotidien. Voici les méthodes concrètes pour reprendre le contrôle.',
            'category' => 'Gestion de stock',
            'published_at' => '2026-12-25',
            'reading_time' => 6,
            'author' => 'Simplex Gestion',
            'view' => 'blog.posts.gestion-stock-tunisie',
            'published' => true,
        ],
    ],
];
