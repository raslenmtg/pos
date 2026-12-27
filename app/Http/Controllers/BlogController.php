<?php

namespace App\Http\Controllers;

class BlogController extends Controller
{
    /**
     * Static article registry. Each article has its own independent Blade view.
     */
    private function posts(): array
    {
        return [
            [
                'slug' => 'gestion-stock-tunisie',
                'title' => 'Gestion de stock en Tunisie : méthodes et conseils pour mieux piloter votre activité',
                'excerpt' => 'Comprendre les mouvements de stock, organiser les inventaires et définir des seuils de réapprovisionnement adaptés à son activité.',
                'category' => 'Gestion de stock',
                'view' => 'blog.posts.gestion-stock-tunisie',
            ],
            [
                'slug' => 'preparer-controle-fiscal-documents-gestion-commerciale-tunisie',
                'title' => 'Contrôle fiscal en Tunisie : comment préparer ses documents et ses informations commerciales ?',
                'excerpt' => 'Factures, ventes, achats, comptes clients et fournisseurs, stock et justificatifs : les bons réflexes pour organiser les informations de son activité avec son comptable.',
                'category' => 'Gestion commerciale',
                'view' => 'blog.posts.preparer-controle-fiscal-documents-gestion-commerciale-tunisie',
            ],
            [
                'slug' => 'faire-le-point-fin-annee-gestion-commerciale',
                'title' => 'Fin d’année : comment faire le point sur ses ventes, ses stocks et ses comptes avant de repartir ?',
                'excerpt' => 'Comptes clients, règlements fournisseurs, caisse, dépenses et inventaire : une méthode concrète pour vérifier sa situation commerciale avant de commencer une nouvelle année.',
                'category' => 'Gestion commerciale',
                'view' => 'blog.posts.faire-le-point-fin-annee-gestion-commerciale',
            ],
            [
                'slug' => 'logiciel-gestion-en-ligne-vs-local-tunisie',
                'title' => 'Logiciel de gestion en ligne ou local en Tunisie : que choisir pour votre commerce ?',
                'excerpt' => 'Comparer le coût total, l’accès, la continuité d’activité et la récupération des données avant de choisir un logiciel.',
                'category' => 'Gestion commerciale',
                'view' => 'blog.posts.logiciel-gestion-en-ligne-vs-local-tunisie',
            ],
        ];
    }

    /**
     * Display the French blog index.
     */
    public function index()
    {
        $posts = collect($this->posts())->values();

        return view('seo.blog', compact('posts'));
    }

    /**
     * Display an individual, fully independent Blade article.
     */
    public function show(string $slug)
    {
        $post = collect($this->posts())->firstWhere('slug', $slug);

        abort_if(!$post, 404);
        abort_unless(!empty($post['view']) && view()->exists($post['view']), 404);

        return view($post['view'], compact('post'));
    }
}
