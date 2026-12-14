<?php

/*
 * Telegram notification catalogue.
 *
 * Every entry becomes a toggle in Business settings -> Notifications Telegram.
 *  - default:    state used until the business saves its own choice
 *  - threshold:  optional numeric setting shown next to the toggle
 */
return [

    // Lifetime of the generated "Connect Telegram" link.
    'link_token_ttl_minutes' => 15,

    'events' => [

        'credit_sale' => [
            'group' => 'Ventes et encaissements',
            'label' => 'Nouvelle vente à crédit',
            'description' => 'Client, facture, total, montant payé et reste à payer.',
            'default' => true,
        ],

        'payment_received' => [
            'group' => 'Ventes et encaissements',
            'label' => 'Paiement client reçu ou remise sur solde',
            'description' => 'Client, montant reçu, mode de paiement et solde restant.',
            'default' => true,
        ],

        'large_sale' => [
            'group' => 'Ventes et encaissements',
            'label' => 'Grosse vente',
            'description' => 'Détail de la vente lorsque le total dépasse le seuil choisi.',
            'default' => false,
            'threshold' => ['label' => 'Seuil (DT)', 'placeholder' => 'ex. 5000'],
        ],

        'sale_changed' => [
            'group' => 'Contrôle',
            'label' => 'Vente modifiée ou supprimée',
            'description' => 'Facture, client, montant et employé responsable.',
            'default' => true,
        ],

        'customer_return' => [
            'group' => 'Contrôle',
            'label' => 'Retour client',
            'description' => 'Client, produits retournés et montant du retour (avoir ou remboursement).',
            'default' => true,
        ],

        'low_stock' => [
            'group' => 'Stock',
            'label' => 'Produit bientôt en rupture',
            'description' => 'Produit, SKU, quantité disponible et magasin (seuil d\'alerte de la fiche produit).',
            'default' => true,
        ],

        'out_of_stock' => [
            'group' => 'Stock',
            'label' => 'Produit en rupture de stock',
            'description' => 'Produit, SKU et magasin.',
            'default' => true,
        ],

        'inventory_adjustment' => [
            'group' => 'Stock',
            'label' => 'Ajustement d\'inventaire',
            'description' => 'Produits, quantités retirées et magasin.',
            'default' => true,
        ],

        'stock_transfer' => [
            'group' => 'Stock',
            'label' => 'Transfert de stock',
            'description' => 'Magasin source, magasin de destination et quantités transférées.',
            'default' => true,
        ],

        'online_order' => [
            'group' => 'Boutique en ligne',
            'label' => 'Nouvelle commande en ligne',
            'description' => 'Client, téléphone, adresse, articles et total (comme dans Commandes en ligne).',
            'default' => true,
        ],
    ],
];
