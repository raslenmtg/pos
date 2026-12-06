#!/usr/bin/env python3
"""Générateur de blog statique — Simplex Gestion (/blog).

Usage :  cd blog-content/source && python3 build.py
Sortie :  resources/blog/ (HTML servi par BlogController), public/css/simplex-blog.css,
          blog-content/sitemap-blog-fragment.xml, CONTENT-CALENDAR.md, content-calendar.csv

Dépendance : pip install markdown
"""
import csv
import datetime as dt
import html
import json
import math
import re
import shutil
import sys
import unicodedata
from email.utils import format_datetime
from pathlib import Path

import markdown

from calendar_data import BACKLOG, CALENDAR

ROOT = Path(__file__).resolve().parent          # blog-content/source
PKG = ROOT.parent                                # blog-content
REPO = PKG.parent                                # racine du projet Laravel
POSTS_DIR = ROOT / "posts"
ASSETS_DIR = ROOT / "assets"
OUT = REPO / "resources" / "blog"                # HTML généré, servi par BlogController
CSS_OUT = REPO / "public" / "css" / "simplex-blog.css"
# nginx met les .css en cache 30 jours (immutable) : changer ?v= à chaque modification du CSS.
CSS_HREF = "/css/simplex-blog.css?v=20261206"
FEED = "/blog/rss"                               # pas de .xml : nginx renvoie 444 sur les .xml hors /sitemap.xml

# ----------------------------------------------------------------- config ---
SITE = "https://simplexgestion.tn"      # domaine de production (sans slash final)
BLOG = "/blog"
BRAND = "Simplex Gestion"
AUTHOR = "L'équipe Simplex Gestion"
CTA_URL = SITE + "/contact"             # page de contact / démonstration du site
LANG = "fr"
SITE_NAME_SUFFIX = " | Simplex Gestion"
MONTHS = ["janvier", "février", "mars", "avril", "mai", "juin", "juillet",
          "août", "septembre", "octobre", "novembre", "décembre"]

CLUSTERS = {
    "gestion-commerciale-tunisie": {
        "name": "Gestion commerciale en Tunisie",
        "title": "Gestion commerciale en Tunisie : guides et comparatifs",
        "h1": "Gestion commerciale en Tunisie",
        "description": "Tout pour piloter ventes, achats, clients et marges en Tunisie : guide complet, choix du logiciel, Excel vs logiciel vs ERP.",
        "pillar": "gestion-commerciale-tunisie-guide-complet",
        "intro": "Ventes, achats, clients, règlements, marges : les fondamentaux de la gestion commerciale pour PME, grossistes, distributeurs et commerçants tunisiens, avec les critères pour choisir le bon outil.",
    },
    "facturation-fiscalite-tunisie": {
        "name": "Facturation et fiscalité (RAS, TEJ, timbre, FODEC)",
        "title": "Facturation et fiscalité en Tunisie : RAS, TEJ, timbre, FODEC",
        "h1": "Facturation et fiscalité en Tunisie",
        "description": "Facture conforme, retenue à la source, plateforme TEJ, timbre fiscal, FODEC et facturation électronique : guides pratiques pour commerçants.",
        "pillar": "facture-conforme-tunisie-mentions-obligatoires",
        "intro": "Les règles qui s'appliquent à vos factures et à vos règlements : mentions obligatoires, retenue à la source, TEJ, timbre fiscal, FODEC et facturation électronique.",
    },
    "caisse-pos-tunisie": {
        "name": "Caisse et POS en Tunisie",
        "title": "Logiciel de caisse et POS en Tunisie : obligations et astuces",
        "h1": "Caisse et POS en Tunisie",
        "description": "Caisse enregistreuse obligatoire, choix d'un logiciel de caisse POS et bonnes pratiques d'encaissement pour détaillants tunisiens.",
        "pillar": "logiciel-caisse-pos-tunisie-guide",
        "intro": "Caisse enregistreuse numérique, logiciel POS, matériel et organisation du point de vente : ce qu'il faut savoir avant d'équiper votre commerce.",
    },
    "stock-multi-depots": {
        "name": "Stock et multi-dépôts",
        "title": "Gestion de stock multi-dépôts : méthodes et bonnes pratiques",
        "h1": "Gestion de stock multi-dépôts",
        "description": "Gérer plusieurs dépôts, transferts de stock, entrepôts mobiles et inventaires : méthodes concrètes pour grossistes et distributeurs.",
        "pillar": "gestion-stock-multi-depots-bonnes-pratiques",
        "intro": "Plusieurs dépôts, des camions de vente, des transferts : comment garder un stock fiable et visible en temps réel.",
    },
}

CTAS = {
    "demo": {
        "title": "Voyez Simplex Gestion avec vos propres chiffres",
        "text": "Simplex Gestion est une plateforme de gestion commerciale pour grossistes, distributeurs et fournisseurs en Tunisie : ventes, achats, stock, règlements et rapports au même endroit. Réservez une démo personnalisée.",
        "button": "Réserver une démo",
    },
    "fiscal": {
        "title": "Des données propres pour votre comptable",
        "text": "Clients, fournisseurs, ventes, règlements et rapports centralisés : c'est la base d'une facturation sans surprise. Voyez comment Simplex Gestion s'organise, en démonstration.",
        "button": "Demander une démo",
    },
    "pos": {
        "title": "Caisse et stock au même endroit",
        "text": "Le module caisse enregistreuse de Simplex Gestion relie vos encaissements, votre stock et vos rapports. Découvrez-le en démo, sur votre cas de commerce.",
        "button": "Découvrir la caisse en démo",
    },
    "stock": {
        "title": "Plusieurs dépôts, des camions, un seul stock",
        "text": "Dans Simplex Gestion, un entrepôt peut être un lieu physique ou un camion : transferts entre entrepôts, stock, ventes et dépenses suivis séparément pour chaque camion. Voyez-le en démo.",
        "button": "Voir la gestion multi-dépôts",
    },
}

DISCLAIMER = ("<strong>Information, pas un conseil fiscal.</strong> Cet article résume les textes et notes "
              "publiés au 6 décembre 2026 (loi de finances 2026). La loi de finances 2027 est en phase finale "
              "d'adoption : certaines règles peuvent changer dès le 1er janvier 2027. Vérifiez toujours avec "
              "votre expert-comptable ou l'administration fiscale avant d'agir.")

FAQ_HEADING = "Questions fréquentes"


# ---------------------------------------------------------------- helpers ---
def esc(s):
    return html.escape(str(s), quote=True)


def slugify(value, separator="-"):
    value = unicodedata.normalize("NFKD", str(value)).encode("ascii", "ignore").decode()
    value = re.sub(r"[^\w\s-]", "", value.lower()).strip()
    return re.sub(r"[-\s]+", separator, value)


def fmt_date(iso):
    y, m, d = (int(x) for x in iso.split("-"))
    return f"{'1er' if d == 1 else d} {MONTHS[m - 1]} {y}"


def ld_dump(obj):
    return json.dumps(obj, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")


def url(path):
    return SITE + path


def post_path(slug):
    return f"{BLOG}/{slug}/"


def hub_path(cluster):
    return f"{BLOG}/categorie/{cluster}/"


def strip_tags(s):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", s)).strip()


# ------------------------------------------------------------------ posts ---
def parse_post(path):
    raw = path.read_text(encoding="utf-8")
    m = re.match(r"^---\n(.*?)\n---\n(.*)$", raw, re.S)
    if not m:
        raise SystemExit(f"{path.name}: front matter manquant")
    meta = {}
    for line in m.group(1).splitlines():
        if not line.strip() or line.lstrip().startswith("#"):
            continue
        k, v = line.split(":", 1)
        meta[k.strip()] = v.strip().strip('"')
    meta["slug"] = path.stem
    body = m.group(2).strip() + "\n"
    for key in ("title", "description", "cluster", "type", "date", "keywords", "answer", "cta", "intent"):
        if key not in meta:
            raise SystemExit(f"{path.name}: champ '{key}' manquant")
    if meta["cluster"] not in CLUSTERS:
        raise SystemExit(f"{path.name}: cluster inconnu {meta['cluster']}")
    meta.setdefault("updated", meta["date"])
    meta.setdefault("seo_title", meta["title"])
    meta["keywords_list"] = [k.strip() for k in meta["keywords"].split(",") if k.strip()]
    meta["related_list"] = [s.strip() for s in meta.get("related", "").split(",") if s.strip()]
    meta["disclaimer"] = meta.get("disclaimer", "false").lower() == "true"
    meta["body_md"] = body
    return meta


def render_markdown(body_md):
    md = markdown.Markdown(
        extensions=["tables", "toc", "sane_lists", "attr_list", "md_in_html"],
        extension_configs={"toc": {"slugify": slugify, "toc_depth": "2-3"}},
    )
    out = md.convert(body_md)
    return out, md.toc_tokens


def extract_faq(body_md):
    m = re.search(rf"^## {re.escape(FAQ_HEADING)}\s*\n(.*?)(?=^## |\Z)", body_md, re.S | re.M)
    if not m:
        return []
    items = re.findall(r"^### (.+?)\n(.*?)(?=^### |\Z)", m.group(1), re.S | re.M)
    faq = []
    for q, a in items:
        a_html = markdown.markdown(a.strip(), extensions=["sane_lists"])
        faq.append((q.strip(), strip_tags(a_html)))
    return faq


def postprocess(content_html, posts_by_slug, slug):
    def fix_post(m):
        target = m.group(1)
        if target not in posts_by_slug:
            raise SystemExit(f"{slug}: lien interne vers un article inconnu 'post:{target}'")
        return f'href="{post_path(target)}"'

    content_html = re.sub(r'href="post:([a-z0-9-]+)"', fix_post, content_html)
    content_html = re.sub(r'href="(https?://(?!simplexgestion\.tn)[^"]+)"',
                          r'href="\1" rel="noopener" target="_blank"', content_html)
    content_html = content_html.replace("<table>", '<div class="table-wrap"><table>').replace("</table>", "</table></div>")
    return content_html


# ---------------------------------------------------------------- layout ----
def header_html():
    links = "".join(f'<a href="{hub_path(k)}">{esc(v["name"].split(" (")[0])}</a>' for k, v in CLUSTERS.items())
    return f"""<a class="skip" href="#contenu">Aller au contenu</a>
<header class="site-header"><div class="wrap bar">
<a class="brand" href="{SITE}/" aria-label="{BRAND} — accueil">Simplex <span>Gestion</span></a>
<nav class="nav" aria-label="Navigation principale"><a href="{BLOG}/">Blog</a>{links}<a class="btn btn-sm" href="{CTA_URL}">Demander une démo</a></nav>
</div></header>"""


def footer_html():
    hubs = "".join(f'<li><a href="{hub_path(k)}">{esc(v["name"])}</a></li>' for k, v in CLUSTERS.items())
    return f"""<footer class="site-footer"><div class="wrap cols">
<div><strong>{BRAND}</strong><br>Gestion commerciale pour grossistes, distributeurs et fournisseurs en Tunisie.<br><a href="{SITE}/">simplexgestion.tn</a></div>
<div><strong>Le blog</strong><ul style="list-style:none;padding:0;margin:6px 0 0">{hubs}</ul></div>
<div><a href="{FEED}">Flux RSS</a></div>
</div></footer>"""


def page(*, title, description, path, body, jsonld=(), og_type="website"):
    canonical = url(path)
    ld = "\n".join(f'<script type="application/ld+json">{ld_dump(o)}</script>' for o in jsonld)
    return f"""<!doctype html>
<html lang="{LANG}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{esc(title)}</title>
<meta name="description" content="{esc(description)}">
<link rel="canonical" href="{canonical}">
<meta name="robots" content="index, follow, max-image-preview:large">
<meta property="og:type" content="{og_type}">
<meta property="og:locale" content="fr_TN">
<meta property="og:site_name" content="{BRAND}">
<meta property="og:title" content="{esc(title)}">
<meta property="og:description" content="{esc(description)}">
<meta property="og:url" content="{canonical}">
<meta name="twitter:card" content="summary">
<link rel="alternate" type="application/rss+xml" title="Blog {BRAND}" href="{FEED}">
<link rel="stylesheet" href="{CSS_HREF}">
{ld}
</head>
<body>
{header_html()}
<main id="contenu">
{body}
</main>
{footer_html()}
</body>
</html>
"""


def card(p):
    c = CLUSTERS[p["cluster"]]
    return (f'<li class="card"><span class="tag">{esc(c["name"].split(" (")[0])}</span>'
            f'<a class="t" href="{post_path(p["slug"])}">{esc(p["title"])}</a>'
            f'<p>{esc(p["description"])}</p></li>')


def breadcrumb_ld(items):
    return {"@context": "https://schema.org", "@type": "BreadcrumbList",
            "itemListElement": [{"@type": "ListItem", "position": i + 1, "name": n, "item": url(pth)}
                                for i, (n, pth) in enumerate(items)]}


def crumbs_html(items):
    lis = "".join(f'<li><a href="{pth}">{esc(n)}</a></li>' for n, pth in items[:-1])
    lis += f'<li aria-current="page">{esc(items[-1][0])}</li>'
    return f'<nav class="crumbs" aria-label="Fil d\'Ariane"><ol>{lis}</ol></nav>'


def build_article(p, posts, posts_by_slug):
    c = CLUSTERS[p["cluster"]]
    content, toc = render_markdown(p["body_md"])
    content = postprocess(content, posts_by_slug, p["slug"])
    text = strip_tags(content)
    words = len(text.split())
    minutes = max(1, math.ceil(words / 200))
    faq = extract_faq(p["body_md"])
    path = post_path(p["slug"])

    crumbs = [("Accueil", "/"), ("Blog", BLOG + "/"), (c["name"].split(" (")[0], hub_path(p["cluster"])), (p["title"], path)]
    h2s = [t for t in toc if t["level"] == 2 and t["name"] != FAQ_HEADING] + \
          [t for t in toc if t["level"] == 2 and t["name"] == FAQ_HEADING]
    toc_html = ""
    if len(h2s) >= 4:
        lis = "".join(f'<li><a href="#{t["id"]}">{esc(t["name"])}</a></li>' for t in toc if t["level"] == 2)
        toc_html = f'<nav class="toc" aria-label="Sommaire"><strong>Sommaire</strong><ol>{lis}</ol></nav>'

    pillar_banner = ""
    if p["slug"] != c["pillar"]:
        pillar_banner = (f'<p class="pillar-banner">Dossier « {esc(c["name"])} » — '
                         f'<a href="{post_path(c["pillar"])}">lire le guide de référence</a> · '
                         f'<a href="{hub_path(p["cluster"])}">tous les articles du dossier</a></p>')

    cta = CTAS[p["cta"]]
    cta_html = (f'<aside class="cta" aria-label="Démonstration"><h2>{esc(cta["title"])}</h2>'
                f'<p>{esc(cta["text"])}</p><a class="btn" href="{CTA_URL}">{esc(cta["button"])}</a></aside>')

    related = [posts_by_slug[s] for s in p["related_list"] if s in posts_by_slug]
    same = [x for x in posts if x["cluster"] == p["cluster"] and x["slug"] != p["slug"] and x["slug"] not in p["related_list"]]
    related = (related + same)[:4]
    related_html = ""
    if related:
        related_html = ('<section class="related"><h2>À lire aussi</h2><ul class="cards">'
                        + "".join(card(x) for x in related) + "</ul></section>")

    disclaimer = f'<p class="note">{DISCLAIMER}</p>' if p["disclaimer"] else ""
    body = f"""<div class="wrap narrow"><article>
{crumbs_html(crumbs)}
<span class="tag">{esc(c["name"].split(" (")[0])}</span>
<h1>{esc(p.get("h1", p["title"]))}</h1>
<div class="meta"><span>Par {esc(AUTHOR)}</span><span>Publié le {fmt_date(p["date"])}</span><span>Mis à jour le {fmt_date(p["updated"])}</span><span>{minutes} min de lecture</span></div>
<aside class="answer" aria-label="Réponse rapide"><strong class="label">Réponse rapide</strong><p>{esc(p["answer"])}</p></aside>
{disclaimer}
{pillar_banner}
{toc_html}
<div class="content">
{content}
</div>
{cta_html}
{related_html}
</article></div>"""

    seo_title = p["seo_title"]
    if len(seo_title) + len(SITE_NAME_SUFFIX) <= 65:
        seo_title += SITE_NAME_SUFFIX

    ld = [
        {"@context": "https://schema.org", "@type": "Article",
         "headline": p.get("h1", p["title"]), "description": p["description"], "inLanguage": "fr-TN",
         "datePublished": p["date"], "dateModified": p["updated"],
         "author": {"@type": "Organization", "name": BRAND, "url": SITE},
         "publisher": {"@type": "Organization", "name": BRAND, "url": SITE},
         "mainEntityOfPage": {"@type": "WebPage", "@id": url(path)},
         "articleSection": c["name"], "keywords": ", ".join(p["keywords_list"]), "wordCount": words},
        breadcrumb_ld(crumbs),
    ]
    if faq:
        ld.append({"@context": "https://schema.org", "@type": "FAQPage",
                   "mainEntity": [{"@type": "Question", "name": q,
                                   "acceptedAnswer": {"@type": "Answer", "text": a}} for q, a in faq]})

    out_dir = OUT / p["slug"]
    out_dir.mkdir(parents=True, exist_ok=True)
    (out_dir / "index.html").write_text(
        page(title=seo_title, description=p["description"], path=path, body=body, jsonld=ld, og_type="article"),
        encoding="utf-8")
    p.update(words=words, minutes=minutes, faq=len(faq), h2=len([t for t in toc if t["level"] == 2]),
             seo_len=len(seo_title), desc_len=len(p["description"]))
    return p


def build_hub(cluster, posts):
    c = CLUSTERS[cluster]
    items = [p for p in posts if p["cluster"] == cluster]
    pillar = next(p for p in items if p["slug"] == c["pillar"])
    others = sorted([p for p in items if p is not pillar], key=lambda x: x["title"])
    path = hub_path(cluster)
    crumbs = [("Accueil", "/"), ("Blog", BLOG + "/"), (c["name"].split(" (")[0], path)]
    body = f"""<div class="wrap">
{crumbs_html(crumbs)}
<div class="hero" style="padding-top:8px"><h1>{esc(c["h1"])}</h1><p>{esc(c["intro"])}</p></div>
<section class="section"><h2>Commencez par le guide de référence</h2>
<ul class="cards">{card(pillar)}</ul></section>
<section class="section"><h2>Tous les articles du dossier</h2>
<ul class="cards">{"".join(card(p) for p in others)}</ul></section>
</div>"""
    ld = [breadcrumb_ld(crumbs),
          {"@context": "https://schema.org", "@type": "CollectionPage", "name": c["title"], "description": c["description"],
           "url": url(path), "inLanguage": "fr-TN",
           "hasPart": [{"@type": "Article", "headline": p["title"], "url": url(post_path(p["slug"]))} for p in items]}]
    out_dir = OUT / "categorie" / cluster
    out_dir.mkdir(parents=True, exist_ok=True)
    (out_dir / "index.html").write_text(
        page(title=c["title"] + SITE_NAME_SUFFIX if len(c["title"]) <= 45 else c["title"], description=c["description"],
             path=path, body=body, jsonld=ld), encoding="utf-8")


def build_index(posts):
    sections = []
    for key, c in CLUSTERS.items():
        items = [p for p in posts if p["cluster"] == key]
        pillar = next(p for p in items if p["slug"] == c["pillar"])
        rest = sorted([p for p in items if p is not pillar], key=lambda x: x["title"])
        sections.append(f"""<section class="section"><h2><a href="{hub_path(key)}" style="color:inherit;text-decoration:none">{esc(c["name"])}</a></h2>
<p class="lead">{esc(c["intro"])}</p>
<ul class="cards">{card(pillar)}{"".join(card(p) for p in rest)}</ul></section>""")
    start = "".join(card(next(p for p in posts if p["slug"] == c["pillar"])) for c in CLUSTERS.values())
    body = f"""<div class="wrap">
<div class="hero"><h1>Le blog Simplex Gestion</h1>
<p>Gestion commerciale, facturation et fiscalité tunisiennes (RAS, TEJ, timbre, FODEC), caisse POS et stock multi-dépôts : des guides pratiques pour les grossistes, distributeurs et commerçants.</p></div>
<section class="section"><h2>Commencez ici</h2><p class="lead">Les quatre guides de référence, un par thème.</p><ul class="cards">{start}</ul></section>
{"".join(sections)}
</div>"""
    ld = [{"@context": "https://schema.org", "@type": "Blog", "name": f"Blog {BRAND}", "url": url(BLOG + "/"),
           "inLanguage": "fr-TN", "publisher": {"@type": "Organization", "name": BRAND, "url": SITE},
           "blogPost": [{"@type": "BlogPosting", "headline": p["title"], "url": url(post_path(p["slug"])),
                         "datePublished": p["date"]} for p in posts]},
          breadcrumb_ld([("Accueil", "/"), ("Blog", BLOG + "/")])]
    (OUT).mkdir(parents=True, exist_ok=True)
    (OUT / "index.html").write_text(
        page(title="Blog gestion commerciale, fiscalité et caisse en Tunisie | Simplex Gestion",
             description="Guides pratiques pour grossistes, distributeurs et commerçants tunisiens : gestion commerciale, RAS, TEJ, timbre, FODEC, caisse POS, stock multi-dépôts.",
             path=BLOG + "/", body=body, jsonld=ld), encoding="utf-8")


def build_sitemap_and_feed(posts):
    today = dt.date.today().isoformat()
    urls = [(BLOG + "/", max(p["updated"] for p in posts))]
    urls += [(hub_path(k), max(p["updated"] for p in posts if p["cluster"] == k)) for k in CLUSTERS]
    urls += [(post_path(p["slug"]), p["updated"]) for p in posts]
    # Fragment à fusionner dans public/sitemap.xml (nginx bloque tout autre .xml, dont /blog/sitemap.xml)
    frag = []
    for pth, lm in urls:
        prio = "0.8" if pth == BLOG + "/" else "0.7"
        frag.append(f"    <url>\n        <loc>{url(pth)}</loc>\n        <lastmod>{lm}</lastmod>\n"
                    f"        <changefreq>monthly</changefreq>\n        <priority>{prio}</priority>\n    </url>")
    (PKG / "sitemap-blog-fragment.xml").write_text("\n".join(frag) + "\n", encoding="utf-8")

    items = []
    for p in sorted(posts, key=lambda x: (x["date"], x["slug"]), reverse=True):
        d = dt.datetime.fromisoformat(p["date"] + "T08:00:00+01:00")
        items.append(f"""  <item><title>{esc(p["title"])}</title><link>{url(post_path(p["slug"]))}</link>
    <guid isPermaLink="true">{url(post_path(p["slug"]))}</guid><pubDate>{format_datetime(d)}</pubDate>
    <description>{esc(p["description"])}</description></item>""")
    feed = f"""<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"><channel><title>Blog {BRAND}</title><link>{url(BLOG + "/")}</link>
  <description>Gestion commerciale, fiscalité, caisse POS et stock multi-dépôts en Tunisie.</description><language>fr-TN</language>
{chr(10).join(items)}
</channel></rss>
"""
    (OUT / "rss.xml").write_text(feed, encoding="utf-8")


# ------------------------------------------------------------- calendar -----
def build_calendar(posts):
    rows = []
    for p in sorted(posts, key=lambda x: (list(CLUSTERS).index(x["cluster"]), x["type"] != "pilier", x["slug"])):
        kws = p["keywords_list"]
        rows.append({
            "vague": "Lancement (7 déc. 2026)", "date": "2026-12-07", "cluster": CLUSTERS[p["cluster"]]["name"].split(" (")[0],
            "role": "Pilier" if p["slug"] == CLUSTERS[p["cluster"]]["pillar"] else "Article",
            "titre": p["title"], "slug": p["slug"], "mot_cle_principal": kws[0],
            "mots_cles_secondaires": " ; ".join(kws[1:]), "intention": p["intent"], "format": p["type"],
            "statut": "Rédigé — prêt à publier", "cta": p["cta"],
            "question_aeo": p.get("aeo_question", ""), "notes": p.get("notes", ""),
        })
    for c in CALENDAR:
        rows.append({
            "vague": c["wave"], "date": c["date"], "cluster": c["cluster"], "role": c["role"], "titre": c["title"],
            "slug": c.get("slug", ""), "mot_cle_principal": c["kw"], "mots_cles_secondaires": " ; ".join(c.get("kw2", [])),
            "intention": c["intent"], "format": c["format"], "statut": c["status"], "cta": c.get("cta", ""),
            "question_aeo": c.get("aeo", ""), "notes": c.get("notes", ""),
        })
    cols = list(rows[0].keys())
    with open(PKG / "content-calendar.csv", "w", newline="", encoding="utf-8-sig") as f:
        w = csv.DictWriter(f, fieldnames=cols)
        w.writeheader()
        w.writerows(rows)

    def cell(v):
        return str(v).replace("|", "/").replace("\n", " ")

    md = ["# Calendrier éditorial — blog Simplex Gestion", "",
          f"Période : 7 décembre 2026 → 25 février 2027 · rythme : {len(posts)} articles au lancement, puis 2 par semaine (mardi et jeudi).", "",
          "> Les mots-clés ci-dessous sont des **hypothèses de ciblage**, sans volumes de recherche : validez-les dans Google Search Console / Keyword Planner avant de produire chaque article.", ""]
    md += ["## Clusters thématiques", ""]
    for key, c in CLUSTERS.items():
        md.append(f"- **{c['name']}** — pilier : `/blog/{c['pillar']}/` · hub : `/blog/categorie/{key}/`")
    md += ["", "Règle de maillage : chaque article renvoie vers son pilier et vers 2 à 3 articles du même cluster ; chaque pilier renvoie vers tous ses articles ; les articles « produit » renvoient vers les pages `/fonctionnalites/*` ou `/solution/*` du site.", ""]
    waves = []
    for r in rows:
        if r["vague"] not in waves:
            waves.append(r["vague"])
    for w in waves:
        md += [f"## {w}", "", "| Date | Cluster | Rôle | Titre | Mot-clé principal | Intention | Format | Statut |", "|---|---|---|---|---|---|---|---|"]
        for r in [x for x in rows if x["vague"] == w]:
            md.append("| " + " | ".join(cell(r[k]) for k in ("date", "cluster", "role", "titre", "mot_cle_principal", "intention", "format", "statut")) + " |")
        md.append("")
    md += ["## Backlog (à planifier)", ""] + [f"- {b}" for b in BACKLOG] + [""]
    (PKG / "CONTENT-CALENDAR.md").write_text("\n".join(md), encoding="utf-8")


# ------------------------------------------------------------------ main ----
def check_links():
    broken = []
    for f in OUT.rglob("*.html"):
        for href in re.findall(r'href="(/blog/[^"#?]*)', f.read_text(encoding="utf-8")):
            rel = href[len(BLOG):].lstrip("/")
            target = OUT / rel if rel else OUT
            if href == FEED:
                ok = (OUT / "rss.xml").exists()
            elif href.endswith("/"):
                ok = (target / "index.html").exists()
            else:
                ok = target.exists()
            if not ok:
                broken.append((f.relative_to(PKG).as_posix(), href))
    return broken


def main():
    if OUT.name != "blog":                       # garde-fou avant rmtree
        raise SystemExit(f"dossier de sortie inattendu : {OUT}")
    if OUT.exists():
        shutil.rmtree(OUT)
    OUT.mkdir(parents=True)
    CSS_OUT.parent.mkdir(parents=True, exist_ok=True)
    shutil.copyfile(ASSETS_DIR / "blog.css", CSS_OUT)

    posts = [parse_post(p) for p in sorted(POSTS_DIR.glob("*.md"))]
    posts_by_slug = {p["slug"]: p for p in posts}
    for c in CLUSTERS.values():
        if c["pillar"] not in posts_by_slug:
            raise SystemExit(f"pilier introuvable : {c['pillar']}")
    for p in posts:
        for s in p["related_list"]:
            if s not in posts_by_slug:
                raise SystemExit(f"{p['slug']}: related inconnu '{s}'")

    for p in posts:
        build_article(p, posts, posts_by_slug)
    for k in CLUSTERS:
        build_hub(k, posts)
    build_index(posts)
    build_sitemap_and_feed(posts)
    build_calendar(posts)

    print(f"{'slug':56} {'mots':>5} {'min':>3} {'h2':>3} {'faq':>3} {'title':>5} {'desc':>5}")
    warn = []
    for p in sorted(posts, key=lambda x: x["slug"]):
        print(f"{p['slug']:56} {p['words']:5} {p['minutes']:3} {p['h2']:3} {p['faq']:3} {p['seo_len']:5} {p['desc_len']:5}")
        if p["seo_len"] > 65:
            warn.append(f"{p['slug']}: <title> {p['seo_len']} car. (> 65)")
        if p["desc_len"] > 160:
            warn.append(f"{p['slug']}: meta description {p['desc_len']} car. (> 160)")
        if p["faq"] < 3:
            warn.append(f"{p['slug']}: FAQ < 3 questions")
    broken = check_links()
    for w in warn:
        print("WARN", w)
    for b in broken:
        print("LIEN CASSÉ", b)
    print(f"\n{len(posts)} articles, {len(CLUSTERS)} hubs → {OUT}")
    sys.exit(1 if broken else 0)


if __name__ == "__main__":
    main()
