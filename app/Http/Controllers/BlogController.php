<?php

namespace App\\Http\\Controllers;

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
                'published_at' => '2026-12-25',
                'reading_time' => 6,
                'author' => 'Rédaction',
                'view' => 'blog.posts.gestion-stock-tunisie',
                'published' => true,
            ],
            [
                'slug' => 'logiciel-gestion-en-ligne-vs-local-tunisie',
                'title' => 'Logiciel de gestion en ligne ou local en Tunisie : que choisir pour votre commerce ?',
                'excerpt' => 'Comparer le coût total, l’accès, la continuité d’activité et la récupération des données avant de choisir un logiciel.',
                'category' => 'Gestion commerciale',
                'published_at' => '2026-12-25',
                'reading_time' => 9,
                'author' => 'Rédaction',
                'view' => 'blog.posts.logiciel-gestion-en-ligne-vs-local-tunisie',
                'published' => true,
            ],
        ];
    }

    /**
     * Display the French blog index.
     */
    public function index()
    {
        $posts = collect($this->posts())
            ->filter(function ($post) {
                return !empty($post['published']);
            })
            ->sortByDesc('published_at')
            ->values();

        return view('seo.blog', compact('posts'));
    }

    /**
     * Display an individual, fully independent Blade article.
     */
    public function show(string $slug)
    {
        $post = collect($this->posts())->firstWhere('slug', $slug);

        abort_if(!$post || empty($post['published']), 404);
        abort_unless(!empty($post['view']) && view()->exists($post['view']), 404);

        return view($post['view'], compact('post'));
    }
}
