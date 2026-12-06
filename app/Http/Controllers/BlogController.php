<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Sert le blog statique généré par blog-content/source/build.py.
 *
 * Les pages HTML complètes sont dans resources/blog/. Il n'y a volontairement
 * aucun dossier public/blog : avec "index index.php" dans nginx, un dossier réel
 * masquerait ces routes (403 sur /blog/). Le HTML est donc lu depuis resources/.
 */
class BlogController extends Controller
{
    public function index(Request $request)
    {
        return $this->serve($request, 'index.html');
    }

    public function category(Request $request, string $cluster)
    {
        abort_unless(preg_match('/^[a-z0-9-]+$/', $cluster) === 1, 404);

        return $this->serve($request, "categorie/{$cluster}/index.html");
    }

    public function post(Request $request, string $slug)
    {
        abort_unless(preg_match('/^[a-z0-9-]+$/', $slug) === 1, 404);

        return $this->serve($request, "{$slug}/index.html");
    }

    public function rss()
    {
        $file = resource_path('blog/rss.xml');
        abort_unless(is_file($file), 404);

        return response(file_get_contents($file), 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function serve(Request $request, string $relative)
    {
        // Les URL canoniques se terminent par "/" : une seule version indexable.
        $path = $request->getPathInfo();
        if (substr($path, -1) !== '/') {
            $query = $request->getQueryString();

            return redirect($path.'/'.($query ? '?'.$query : ''), 301);
        }

        $file = resource_path('blog/'.$relative);
        abort_unless(is_file($file), 404);

        return response(file_get_contents($file), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
