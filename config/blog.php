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
            'excerpt' => 'Comprendre les mouvements de stock, organiser les inventaires et définir des seuils de réapprovisionnement adaptés à son activité.',
            'category' => 'Gestion de stock',
            'published_at' => '2026-12-25',
            'reading_time' => 6,
            'author' => 'Rédaction',
            'view' => 'blog.posts.gestion-stock-tunisie',
            'published' => true,
        ],
        [
            'slug' => 'logiciel-gestion-en-ligne-vs-local-tunisie',
            'title' => 'Logiciel de gestion en ligne ou local en Tunisie : que choisir pour votre commerce ?',
            'excerpt' => 'Comparer le coût total, l'accès, la continuité d'activité et la récupération des données avant de choisir un logiciel.',
            'category' => 'Gestion commerciale',
            'published_at' => '2026-12-25',
            'reading_time' => 9,
            'author' => 'Simplex Gestion',
            'view' => 'blog.posts.logiciel-gestion-en-ligne-vs-local-tunisie',
            'published' => true,
        ],
        [
            'slug' => 'tresorerie-engagements-financiers-commerce-tunisie',
            'title' => 'Trésorerie d’un commerce : comment anticiper ses engagements financiers ?',
            'excerpt' => 'Loyers, salaires, fournisseurs et crédits clients : comprendre les engagements financiers, suivre les encaissements et anticiper la trésorerie de son commerce.',
            'category' => 'Gestion financière',
            'published_at' => '2026-12-25',
            'reading_time' => 8,
            'author' => 'Rédaction',
            'view' => 'blog.posts.tresorerie-engagements-financiers-commerce-tunisie',
            'published' => true,
        ],
    ],
];
