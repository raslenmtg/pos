# Simplex Gestion — /blog (French SEO/AEO blog)

13 launch articles in 4 topic clusters (pillar + hub per cluster), JSON-LD (Article, FAQPage, BreadcrumbList, Blog, CollectionPage), RSS, no JavaScript.

## How it is served (read this before touching nginx)

| Piece | Location |
|---|---|
| Source articles (Markdown) | `blog-content/source/posts/*.md` |
| Generated pages (committed) | `resources/blog/` |
| Controller | `app/Http/Controllers/BlogController.php` |
| Routes | `routes/web.php` (`/blog`, `/blog/rss`, `/blog/categorie/{cluster}`, `/blog/{slug}`) |
| Stylesheet | `public/css/simplex-blog.css` |
| Sitemap | blog URLs merged into `public/sitemap.xml` |

Design constraints found in `nginx.txt`, which is why it is built this way:

- **No `public/blog/` directory.** nginx has `index index.php;`, so a real `public/blog/` would return 403 on `/blog/` and hide the Laravel route. The HTML lives in `resources/blog/` and `BlogController` reads it.
- **No `.xml` under `/blog`.** nginx answers `444` for every `.xml` except `/sitemap.xml`. The feed is therefore `/blog/rss` (no extension) and the blog URLs are merged into the existing `public/sitemap.xml`.
- **CSS is cached 30 days (`immutable`).** After any change to `source/assets/blog.css`, bump `?v=` in `CSS_HREF` in `build.py` and rebuild.
- URLs end with `/` (canonical). `/blog/foo` answers `301 → /blog/foo/`.

No nginx change is needed. After merging, run `php artisan route:clear` (and `route:cache` if you cache routes).

The previous `/blog` page (`resources/views/seo/blog.blade.php`, "No blogs available") is no longer routed; the view file is left in place.

## Rebuild

```bash
pip install markdown
cd blog-content/source && python3 build.py
```

This rewrites `resources/blog/`, `public/css/simplex-blog.css`, `blog-content/sitemap-blog-fragment.xml`, `CONTENT-CALENDAR.md` and `content-calendar.csv`, and fails on any broken internal link. When you add articles, replace the blog entries of `public/sitemap.xml` with the new fragment.

## Add an article

Create `source/posts/<slug>.md` with the front-matter fields `title, seo_title, h1, description, cluster, type, intent, date, updated, keywords, aeo_question, answer, related, cta, disclaimer`. Internal links: `[text](post:other-slug)`. A `## Questions fréquentes` section with `### question` items produces the FAQ schema. Keep `updated:` current when you revise a fiscal article.

## Before / after publishing

- Buttons point to `/contact` (`CTA_URL` in `build.py`).
- CTA texts only claim features from the product notes. They do **not** claim fiscal approval ("homologation") of the cash-register module. Do not add that claim without the approval.
- Fiscal articles show a "not tax advice" notice and a last-updated date. The loi de finances 2027 is not final as of 2026-12-06: review the e-invoicing, timbre, RAS, TEJ, FODEC and cash-register articles after it is published in the JORT.
- Customer stories: use `templates/etude-de-cas.md`, only with written client consent and client-supplied figures.
- Calendar: `CONTENT-CALENDAR.md` / `content-calendar.csv`. Keywords are targeting hypotheses; validate them in Search Console.

## Testing status

`php -l` on the controller and routes, plus a stubbed harness covering the trailing-slash redirect, 200s, 404s and slug validation. **Not run inside the full Laravel app** (no vendor/DB here): open `/blog/`, one article, one hub and `/blog/rss` on a staging copy before release.
