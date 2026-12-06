# Simplex Gestion — Blog content

5 trending articles ready to power the blog on [simplexgestion.tn/blog](https://simplexgestion.tn/blog).

## Structure

```
blog/
├── posts/
│   ├── 01-gestion-stock-multi-depots-tunisie.md
│   ├── 02-retenue-a-la-source-tej-automatisation.md
│   ├── 03-caisse-pos-moderne-tunisie.md
│   ├── 04-grilles-tarifaires-multi-niveaux.md
│   └── 05-de-excel-au-cloud-grossistes.md
├── posts.php          # PHP array for Laravel
├── posts.js           # JS array for frontend
└── README.md
```

## Routing example (Laravel)

```php
// routes/web.php
Route::get('/blog', [BlogController::class, 'index']);
Route::get('/blog/{slug}', [BlogController::class, 'show']);

// BlogController.php
public function index()
{
    $posts = require base_path('blog/posts.php');
    return view('blog.index', compact('posts'));
}

public function show($slug)
{
    $posts = require base_path('blog/posts.php');
    $post  = collect($posts)->firstWhere('slug', $slug);

    if (!$post) abort(404);

    $content = file_get_contents(base_path('blog/posts/' . $post['file']));
    // parse markdown if needed

    return view('blog.show', compact('post', 'content'));
}
```

## Posts list

| # | Slug | Title |
|---|------|-------|
| 1 | `gestion-stock-multi-depots-tunisie` | Comment gérer le stock multi-dépôts sans Excel en Tunisie |
| 2 | `retenue-a-la-source-tej-automatisation` | Retenue à la source (RAS) et TEJ : automatisez vos déclarations |
| 3 | `caisse-pos-moderne-tunisie` | Caisse POS moderne pour commerçants tunisiens |
| 4 | `grilles-tarifaires-multi-niveaux` | Grilles tarifaires multi-niveaux |
| 5 | `de-excel-au-cloud-grossistes` | De l’Excel au cloud |

Branch: `feature/blog-posts`
