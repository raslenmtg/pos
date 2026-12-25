<?php

/*
|--------------------------------------------------------------------------
| Static blog registry
|--------------------------------------------------------------------------
|
| Add one entry for each published article. Each article has its own Blade
| file, complete layout and SEO metadata. No database records are required.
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
        [
            'slug' => 'logiciel-gestion-en-ligne-vs-local-tunisie',
            'title' => 'Logiciel de gestion en ligne ou local en Tunisie : que choisir pour votre commerce ?',
            'excerpt' => 'Investissement initial, accès à distance, sauvegardes et récupération des données : les critères essentiels pour choisir un logiciel de gestion commerciale en Tunisie.',
            'category' => 'Gestion commerciale',
            'published_at' => '2026-12-25',
            'reading_time' => 9,
            'author' => 'Simplex Gestion',
            'view' => 'blog.posts.logiciel-gestion-en-ligne-vs-local-tunisie',
            'published' => true,
        ],
    ],
];
