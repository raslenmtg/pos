@extends('blog.layout')

@section('title', 'FODEC en Tunisie : taux, assiette et calcul sur la facture')
@section('meta_description', 'La taxe FODEC expliquée : taux de 1 % sur le chiffre d'affaires hors TVA, entreprises concernées, ordre de calcul sur la facture et déclaration.')
@section('canonical', 'https://simplexgestion.tn/blog/fodec-tunisie-calcul')
@section('category', 'Fiscalité tunisienne')
@section('date', '7 décembre 2026')
@section('reading_time', '6 min de lecture')

@section('schema')
<script type="application/ld+json">
{"@context":"https://schema.org","@type":"Article","headline":"FODEC en Tunisie : taux, assiette et calcul","description":"Taxe au profit du fonds de développement de la compétitivité : taux, assiette et déclaration","datePublished":"2026-12-07","author":{"@type":"Organization","name":"Simplex Gestion"},"publisher":{"@type":"Organization","name":"Simplex Gestion"},"mainEntityOfPage":"https://simplexgestion.tn/blog/fodec-tunisie-calcul","inLanguage":"fr"}
</script>
<script type="application/ld+json">
{"@context":"https://schema.org","@type":"FAQPage","mainEntity":[{"@type":"Question","name":"Quel est le taux de la FODEC en Tunisie ?","acceptedAnswer":{"@type":"Answer","text":"1 % du chiffre d'affaires hors TVA. La taxe est due notamment par les industriels dont les produits figurent sur la liste fixée par note commune, les exploitants d'établissements touristiques et à l'importation sur la valeur en douane."}},{"@type":"Question","name":"La FODEC fait-elle partie de la base de la TVA ?","acceptedAnswer":{"@type":"Answer","text":"Non : la FODEC se calcule sur le chiffre d'affaires hors TVA et s'ajoute au montant de la facture sans entrer dans l'assiette de la TVA."}},{"@type":"Question","name":"Les entreprises au forfait paient-elles la FODEC ?","acceptedAnswer":{"@type":"Answer","text":"Les personnes soumises au régime forfaitaire d'imposition ne sont pas assujetties à la taxe sur leurs activités soumises au forfait."}}]}
</script>
@endsection

@section('content')
<p>Entre la TVA, le timbre fiscal et la retenue à la source, une taxe périphérique est souvent oubliée des outils de facturation tunisiens : la FODEC, la taxe professionnelle au profit du Fonds de développement de la compétitivité. Elle ne concerne pas toutes les entreprises, mais si elle vous concerne, l'omettre fausse votre chiffre d'affaires déclaré et vos factures. Explications.</p>

<div class="key-facts">
<h2><i class='bx bx-info-circle'></i> Les chiffres à retenir</h2>
<ul>
<li><strong>Taux : 1 %</strong> du chiffre d'affaires hors TVA</li>
<li><strong>Concerne</strong> : les industriels dont les produits figurent sur la liste fixée par note commune, les exploitants d'établissements touristiques, et les importations (sur la valeur en douane)</li>
<li><strong>Ne fait pas partie de la base TVA</strong> : elle se calcule sur le CA hors TVA et s'ajoute ensuite</li>
</ul>
</div>

<h2>Qui est redevable de la FODEC ?</h2>
<p>La FODEC est une taxe professionnelle due au taux de 1 % par plusieurs catégories d'opérateurs : les fabricants et prestataires dont les produits ou services figurent sur la liste fixée par note commune dans les secteurs industriel, de services et de l'artisanat ; les exploitants d'établissements touristiques, sur l'intégralité de leur chiffre d'affaires hors taxes ; et les importateurs, pour qui la taxe est liquidée à l'importation sur la valeur en douane majorée des droits de douane. En revanche, les entreprises soumises au régime forfaitaire ne sont pas assujetties. Si vous transformez, fabriquez, exploitez un établissement touristique ou importez régulièrement, vérifiez avec votre comptable si vos produits figurent sur la liste.</p>

<h2>Comment la FODEC s'insère dans le calcul d'une facture</h2>
<p>C'est le point que les logiciels ratent le plus souvent : l'ordre des lignes. La FODEC se calcule sur le montant <strong>hors TVA</strong>, puis s'ajoute au total — sans jamais entrer dans la base de la TVA. Exemple d'une vente de 1 000 DT HT par un redevable :</p>
<table>
<tr><th>Élément</th><th>Calcul</th><th>Montant</th></tr>
<tr><td>Total HT</td><td></td><td>1 000,000 DT</td></tr>
<tr><td>FODEC 1 %</td><td>1 000 × 1 %</td><td>10,000 DT</td></tr>
<tr><td>TVA 19 %</td><td>1 000 × 19 %</td><td>190,000 DT</td></tr>
<tr><td>Total TTC</td><td>1 000 + 10 + 190</td><td>1 200,000 DT</td></tr>
</table>
<p>Notez que la TVA reste calculée sur le HT seul : la FODEC n'y est pas intégrée. Une facture qui calcule la TVA sur « HT + FODEC » majore la TVA indue — et le total ne tombe plus juste.</p>

<h2>Déclaration et paiement</h2>
<p>La FODEC se déclare en même temps que la déclaration mensuelle des retenues à la source, au plus tard le 28 du mois suivant le mois de réalisation du chiffre d'affaires. Le montant dû est calculé sur les ventes du mois, hors TVA. Les entreprises qui l'ont intégrée dans leur comptabilité automatique constatent que l'écart entre le CA comptable et le CA déclaré FODEC disparaît — un rapprochement que l'administration sait faire très vite.</p>

<h2>FODEC, timbre, RAS : ne les confondez plus</h2>
<ul>
<li><strong>FODEC</strong> : 1 % du CA HT, payée par le vendeur/fabricant, déclarée mensuellement</li>
<li><strong>Timbre fiscal</strong> : 1 DT par facture payée en espèces, payée par le client, encaissée par le vendeur — <a href="/blog/timbre-fiscal-facture-tunisie">guide dédié</a></li>
<li><strong>Retenue à la source</strong> : 1,5 % sur vos achats d'au moins 1 000 DT TTC, retenue par l'acheteur — <a href="/blog/retenue-a-la-source-tunisie">guide dédié</a></li>
</ul>

<h2>Conclusion</h2>
<p>Si votre activité est assujettie à la FODEC, votre logiciel de facturation doit la calculer sur le CA hors TVA, l'afficher sur une ligne distincte et exclure son montant de la base TVA. C'est exactement le comportement paramétrable dans Simplex Gestion, qui prépare au passage l'état mensuel de votre CA imposable à la taxe.</p>

<div class="cta-box">
<h2>Facturez sans erreur de calcul</h2>
<p>FODEC, TVA, timbre et retenues configurés selon vos régimes : vos factures tombent juste, du premier coup.</p>
<a href="/pricing" class="btn-primary">Voir les offres</a>
</div>

<div class="faq-section">
<h2>Questions fréquentes sur la FODEC</h2>
<div class="faq-item"><h3>Quel est le taux de la FODEC ?</h3><p>1 % du chiffre d'affaires hors TVA.</p></div>
<div class="faq-item"><h3>La FODEC entre-t-elle dans la base de la TVA ?</h3><p>Non, elle s'ajoute au HT sans être intégrée à l'assiette de la TVA.</p></div>
<div class="faq-item"><h3>Qui paie la FODEC à l'importation ?</h3><p>L'importateur, sur la valeur en douane majorée des droits de douane, liquidée au moment du dédouanement.</p></div>
</div>
@endsection

@section('related')
<a class="related-link" href="/blog/timbre-fiscal-facture-tunisie"><i class='bx bx-receipt'></i> Timbre fiscal : règles et exemptions</a>
<a class="related-link" href="/blog/retenue-a-la-source-tunisie"><i class='bx bx-file'></i> Retenue à la source : guide complet</a>
<a class="related-link" href="/blog/tej-facturation-electronique-tunisie"><i class='bx bx-data'></i> TEJ et facturation électronique</a>
@endsection
