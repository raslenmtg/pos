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
        'title'       => 'Comment gérer le stock multi-dépôts sans Excel en Tunisie',
        'excerpt'     => 'Fini les ruptures surprises et les stocks fantômes. Voici comment un logiciel de gestion commerciale synchronise vos dépôts en temps réel.',
        'date'        => '2026-12-01',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Stock & Logistique',
        'image'       => '/images/blog/stock-multi-depots.jpg',
        'file'        => '01-gestion-stock-multi-depots-tunisie.md',
    ],
    [
        'slug'        => 'retenue-a-la-source-tej-automatisation',
        'title'       => 'Retenue à la source (RAS) et TEJ : automatisez vos déclarations',
        'excerpt'     => 'Générez le fichier de déclaration RS en un clic et restez conforme à la fiscalité tunisienne sans stress de fin de mois.',
        'date'        => '2026-12-02',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Fiscalité & Conformité',
        'image'       => '/images/blog/ras-tej.jpg',
        'file'        => '02-retenue-a-la-source-tej-automatisation.md',
    ],
    [
        'slug'        => 'caisse-pos-moderne-tunisie',
        'title'       => 'Caisse POS moderne pour commerçants tunisiens : scan caméra, multi-appareils et clôture rapide',
        'excerpt'     => 'Encaissez plus vite, réduisez les erreurs et clôturez votre caisse en toute confiance avec un module pensé pour le terrain.',
        'date'        => '2026-12-03',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Caisse & POS',
        'image'       => '/images/blog/caisse-pos.jpg',
        'file'        => '03-caisse-pos-moderne-tunisie.md',
    ],
    [
        'slug'        => 'grilles-tarifaires-multi-niveaux',
        'title'       => 'Grilles tarifaires multi-niveaux : arrêtez les erreurs de facturation',
        'excerpt'     => 'Prix gros, demi-gros, détail ou fidèle : appliquez automatiquement le bon tarif selon le client et protégez votre marge.',
        'date'        => '2026-12-04',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Ventes & Facturation',
        'image'       => '/images/blog/grilles-tarifaires.jpg',
        'file'        => '04-grilles-tarifaires-multi-niveaux.md',
    ],
    [
        'slug'        => 'de-excel-au-cloud-grossistes',
        'title'       => 'De l’Excel au cloud : pourquoi les grossistes et distributeurs passent à un logiciel de gestion commerciale',
        'excerpt'     => 'Plus de 50 fournisseurs et distributeurs tunisiens ont déjà remplacé leurs feuilles Excel. Voici pourquoi.',
        'date'        => '2026-12-05',
        'author'      => 'Équipe Simplex Gestion',
        'category'    => 'Transformation digitale',
        'image'       => '/images/blog/excel-to-cloud.jpg',
        'file'        => '05-de-excel-au-cloud-grossistes.md',
    ],
];
