@extends('blog.layout')

@section('title', 'Timbre fiscal sur facture en Tunisie : règles, montants et exemptions')
@section('meta_description', 'Droit de timbre sur les factures tunisiennes : 1 DT par facture payée en espèces, barème des grandes surfaces, exonérations et calcul du net à payer.')
@section('canonical', 'https://simplexgestion.tn/blog/timbre-fiscal-facture-tunisie')
@section('category', 'Fiscalité tunisienne')
@section('date', '7 décembre 2026')
@section('reading_time', '6 min de lecture')

@section('schema')
<script type="application/ld+json">
{"@context":"https://schema.org","@type":"Article","headline":"Timbre fiscal sur facture en Tunisie","description":"Règles, montants et exemptions du droit de timbre sur les factures tunisiennes","datePublished":"2026-12-07","author":{"@type":"Organization","name":"Simplex Gestion"},"publisher":{"@type":"Organization","name":"Simplex Gestion"},"mainEntityOfPage":"https://simplexgestion.tn/blog/timbre-fiscal-facture-tunisie","inLanguage":"fr"}
</script>
<script type="application/ld+json">
{"@context":"https://schema.org","@type":"FAQPage","mainEntity":[{"@type":"Question","name":"Combien coûte le timbre fiscal sur une facture en Tunisie ?","acceptedAnswer":{"@type":"Answer","text":"1 dinar par facture, quel que soit son montant, lorsque le paiement est effectué en espèces (code des droits d'enregistrement et de timbre, art. 117 et 118). Les grandes surfaces appliquent un barème spécifique de 1,5 ou 2 dinars."}},{"@type":"Question","name":"Le timbre fiscal s'applique-t-il aux paiements par chèque ou virement ?","acceptedAnswer":{"@type":"Answer","text":"Non. Les factures réglées par chèque, virement, traite ou tout autre moyen non espèces sont exonérées du droit de timbre."}},{"@type":"Question","name":"Le timbre fiscal se calcule-t-il sur le HT ou le TTC ?","acceptedAnswer":{"@type":"Answer","text":"Le timbre est un montant fixe ajouté après le total TTC de la facture ; il ne se calcule pas en pourcentage de la facture."}}]}
</script>
@endsection

@section('content')
<p>Une ligne discrète apparaît en bas de nombreuses factures tunisiennes : « timbre fiscal ». Pourtant son traitement est source d'erreurs fréquentes, notamment dans les logiciels de caisse qui l'omettent ou le calculent en pourcentage. Voici les règles en vigueur, vérifiées à fin 2026, et comment les appliquer correctement.</p>

<div class="key-facts">
<h2><i class='bx bx-info-circle'></i> Les chiffres à retenir</h2>
<ul>
<li><strong>1 dinar par facture</strong> payée en espèces, quel que soit le montant (art. 117-I-6° et 118 du code des droits d'enregistrement et de timbre)</li>
<li><strong>Grandes surfaces : 1,5 ou 2 dinars</strong> selon le montant de la facture (barème introduit par la loi de finances 2026)</li>
<li><strong>Exonérations</strong> : paiements par chèque, virement, traite ; factures d'exportation</li>
</ul>
</div>

<h2>Quand le timbre s'applique-t-il ?</h2>
<p>Le droit de timbre frappe les factures dont le règlement s'effectue <strong>en espèces</strong>. C'est le mode de paiement, et non le montant de la facture, qui déclenche l'obligation. Une facture de 300 DT payée en espèces supporte le même timbre qu'une facture de 30 000 DT : le montant est forfaitaire, pas proportionnel. En revanche, dès que le client paie par chèque, virement bancaire, traite ou carte, la facture est exonérée. C'est pourquoi un même client peut voir des factures avec et sans timbre selon la manière dont il règle.</p>

<h2>Les grandes surfaces : un barème spécifique</h2>
<p>La loi de finances 2026 a instauré un barème différencié pour les grandes surfaces commerciales : le timbre passe à 1,5 ou 2 dinars selon le montant de la facture. Si votre activité relève de ce format, vérifiez l'application exacte du barème à votre situation avec votre comptable — le reste de cet article porte sur le régime général d'1 dinar.</p>

<h2>Exemple : facture avec TVA 19 % et timbre</h2>
<p>Une vente de 500 DT HT réglée en espèces donne :</p>
<table>
<tr><th>Élément</th><th>Montant</th></tr>
<tr><td>Total HT</td><td>500,000 DT</td></tr>
<tr><td>TVA 19 %</td><td>95,000 DT</td></tr>
<tr><td>Total TTC</td><td>595,000 DT</td></tr>
<tr><td>Timbre fiscal</td><td>1,000 DT</td></tr>
<tr><td>Net à payer</td><td>596,000 DT</td></tr>
</table>
<p>Le point crucial pour les logiciels : le timbre s'ajoute <strong>après</strong> le TTC, il ne fait pas partie de la base TVA, et il figure sur la facture sous une ligne distincte clairement libellée. Au moment du contrôle, une facture en espèces sans timbre est une facture non conforme.</p>

<h2>Et en cas de paiement mixte ?</h2>
<p>Cas classique en caisse : le client règle une partie en espèces, le reste par chèque ou plus tard par virement. La doctrine administrative considère que le timbre est dû dès lors qu'une partie du règlement est effectuée en espèces. En pratique, si vous encaissez ne serait-ce qu'un dinar en espèces, ajoutez le timbre ; c'est aussi la position la plus sûre en cas de contrôle.</p>

<h2>Comment Simplex Gestion gère le timbre</h2>
<p>Dans Simplex Gestion, le timbre est paramétrable par entreprise : valeur du timbre, activation ou non, et application automatique sur les ventes payées en espèces. La ligne « Timbre fiscal » est correctement positionnée dans le total, la facture est conforme, et le suivi des recettes d'espèces reste exact — utile aussi pour le <a href="/fonctionnalites/caisse-enregistreuse">point de vente</a> et la gestion de la caisse enregistreuse.</p>

<h2>Conclusion</h2>
<p>Le timbre fiscal est une taxe modeste mais redoutable par sa visibilité : un client qui la voit manquer sur une facture en espèces, c'est une facture non conforme ; un logiciel qui la compte deux fois, c'est une caisse qui ne tombe jamais juste. Vérifiez que votre outil de gestion l'applique en montant fixe, après TTC, sur les seuls paiements en espèces.</p>

<div class="cta-box">
<h2>Un timbre toujours juste sur vos factures</h2>
<p>Simplex Gestion applique automatiquement le timbre fiscal sur les ventes en espèces et l'exclut des autres modes de règlement.</p>
<a href="/pricing" class="btn-primary">Essayer Simplex Gestion</a>
</div>

<div class="faq-section">
<h2>Questions fréquentes sur le timbre fiscal</h2>
<div class="faq-item"><h3>Combien coûte le timbre fiscal sur une facture en Tunisie ?</h3><p>1 dinar par facture payée en espèces, quel que soit son montant. Les grandes surfaces appliquent un barème de 1,5 ou 2 dinars selon le montant.</p></div>
<div class="faq-item"><h3>Le timbre s'applique-t-il aux paiements par chèque ou virement ?</h3><p>Non, les factures réglées autrement qu'en espèces sont exonérées du droit de timbre.</p></div>
<div class="faq-item"><h3>Le timbre se calcule-t-il sur le HT ou le TTC ?</h3><p>Ni l'un ni l'autre : c'est un montant fixe ajouté après le total TTC.</p></div>
<div class="faq-item"><h3>Que se passe-t-il en cas de paiement mixte espèces + chèque ?</h3><p>Le timbre est dû dès qu'une partie du règlement est en espèces.</p></div>
</div>
@endsection

@section('related')
<a class="related-link" href="/blog/retenue-a-la-source-tunisie"><i class='bx bx-file'></i> Retenue à la source : guide complet</a>
<a class="related-link" href="/blog/fodec-tunisie-calcul"><i class='bx bx-calculator'></i> FODEC : qui paie, quand, combien</a>
<a class="related-link" href="/fonctionnalites/gestion-ventes"><i class='bx bx-receipt'></i> Fonctionnalité : gestion des ventes et factures</a>
@endsection
