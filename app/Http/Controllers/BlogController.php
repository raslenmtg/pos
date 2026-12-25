<?php

namespace App\Http\Controllers;

class BlogController extends Controller
{
    /**
     * Display the French blog index using the predefined article registry.
     */
    public function index()
    {
        $posts = collect(config('blog.posts', []))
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
        $post = collect(config('blog.posts', []))->firstWhere('slug', $slug);

        abort_if(!$post || empty($post['published']), 404);
        abort_unless(!empty($post['view']) && view()->exists($post['view']), 404);

        return view($post['view'], compact('post'));
    }
}
