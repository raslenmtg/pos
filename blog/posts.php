<?php

/**
 * Simplex Gestion - Blog posts array
 * Use this array to list and route blog articles.
 *
 * Example usage in a controller or blade:
 *   $posts = require base_path('blog/posts.php');
 *   $post  = collect($posts)->firstWhere('slug', $slug);
 */

return [
    [
        'slug'        => 'gestion-stock-multi-depots-tunisie',
        'title'       => 'Gérer plusieurs dépôts au quotidien : méthode simple et fiable',
        'excerpt'     => 'Comment organiser le stock entre plusieurs emplacements, éviter les erreurs de transfert et garder une vision claire chaque jour.',
        'date'        => '2026-12-01',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Stock & Logistique',
        'image'       => '/images/blog/stock-multi-depots.jpg',
        'file'        => '01-gestion-stock-multi-depots-tunisie.md',
    ],
    [
        'slug'        => 'retenue-a-la-source-tej-automatisation',
        'title'       => 'Retenue à la source : comment la gérer correctement au quotidien',
        'excerpt'     => 'Quand appliquer la RAS, comment la calculer, quoi déclarer et quelles erreurs éviter pour rester en règle sans y passer des heures.',
        'date'        => '2026-12-02',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Fiscalité & Conformité',
        'image'       => '/images/blog/ras-tej.jpg',
        'file'        => '02-retenue-a-la-source-tej-automatisation.md',
    ],
    [
        'slug'        => 'caisse-pos-moderne-tunisie',
        'title'       => 'Clôture de caisse : checklist simple pour finir la journée proprement',
        'excerpt'     => 'Une routine claire pour éviter les écarts, retrouver les erreurs rapidement et fermer la caisse en confiance.',
        'date'        => '2026-12-03',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Caisse & POS',
        'image'       => '/images/blog/caisse-pos.jpg',
        'file'        => '03-caisse-pos-moderne-tunisie.md',
    ],
    [
        'slug'        => 'grilles-tarifaires-multi-niveaux',
        'title'       => 'Configurer et maintenir ses grilles tarifaires sans se tromper',
        'excerpt'     => 'Comment organiser prix gros / demi-gros / détail, les affecter correctement aux clients et éviter les erreurs de facturation au quotidien.',
        'date'        => '2026-12-04',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Ventes & Facturation',
        'image'       => '/images/blog/grilles-tarifaires.jpg',
        'file'        => '04-grilles-tarifaires-multi-niveaux.md',
    ],
    [
        'slug'        => 'de-excel-au-cloud-grossistes',
        'title'       => 'Suivre les impayés et les crédits clients au quotidien',
        'excerpt'     => 'Méthode simple pour savoir qui vous doit quoi, relancer au bon moment et éviter que les encours ne dérapent.',
        'date'        => '2026-12-05',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Ventes & Recouvrement',
        'image'       => '/images/blog/excel-to-cloud.jpg',
        'file'        => '05-de-excel-au-cloud-grossistes.md',
    ],
];
