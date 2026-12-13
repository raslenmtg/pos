<?php

/*
 * Telegram notification catalogue.
 *
 * Every entry becomes a toggle in Business settings -> Notifications Telegram.
 *  - permissions:      the user must have at least ONE of these permissions to receive the event
 *                      (users with the Admin role pass every check)
 *  - own_permissions:  users holding one of these (and none of `permissions`) only receive events
 *                      for records they created themselves
 *  - default:          state used until the user saves their own choice
 *  - threshold:        optional numeric setting shown next to the toggle
 */
return [

    // Lifetime of the one-time "Connect Telegram" link.
    'link_token_ttl_minutes' => 15,

    'events' => [

        'credit_sale' => [
            'group' => 'Ventes et encaissements',
            'label' => 'Nouvelle vente à crédit',
            'description' => 'Client, facture, total, montant payé et reste à payer.',
            'permissions' => ['sell.view', 'direct_sell.access', 'direct_sell.view'],
            'own_permissions' => ['view_own_sell_only'],
            'default' => true,
        ],

        'payment_received' => [
            'group' => 'Ventes et encaissements',
            'label' => 'Paiement client reçu ou remise sur solde',
            'description' => 'Client, montant reçu, mode de paiement et solde restant.',
            'permissions' => ['sell.payments', 'sell.view', 'direct_sell.access', 'direct_sell.view'],
            'own_permissions' => ['view_own_sell_only'],
            'default' => true,
        ],

        'large_sale' => [
            'group' => 'Ventes et encaissements',
            'label' => 'Grosse vente',
            'description' => 'Détail de la vente lorsque le total dépasse le seuil choisi.',
            'permissions' => ['sell.view', 'direct_sell.access', 'direct_sell.view'],
            'own_permissions' => ['view_own_sell_only'],
            'default' => false,
            'threshold' => ['label' => 'Seuil (DT)', 'placeholder' => 'ex. 5000'],
        ],

        'sale_changed' => [
            'group' => 'Contrôle',
            'label' => 'Vente modifiée ou supprimée',
            'description' => 'Facture, client, montant et employé responsable.',
            'permissions' => ['sell.view', 'direct_sell.access', 'direct_sell.view'],
            'own_permissions' => ['view_own_sell_only'],
            'default' => true,
        ],

        'customer_return' => [
            'group' => 'Contrôle',
            'label' => 'Retour client',
            'description' => 'Client, produits retournés et montant du retour (avoir ou remboursement).',
            'permissions' => ['sell.view', 'access_sell_return', 'direct_sell.access', 'direct_sell.view'],
            'own_permissions' => ['access_own_sell_return', 'view_own_sell_only'],
            'default' => true,
        ],

        'low_stock' => [
            'group' => 'Stock',
            'label' => 'Produit bientôt en rupture',
            'description' => 'Produit, SKU, quantité disponible et magasin (seuil d\'alerte de la fiche produit).',
            'permissions' => ['product.view', 'purchase.view'],
            'default' => true,
        ],

        'out_of_stock' => [
            'group' => 'Stock',
            'label' => 'Produit en rupture de stock',
            'description' => 'Produit, SKU et magasin.',
            'permissions' => ['product.view', 'purchase.view'],
            'default' => true,
        ],

        'inventory_adjustment' => [
            'group' => 'Stock',
            'label' => 'Ajustement d\'inventaire',
            'description' => 'Produits, quantités retirées et magasin.',
            'permissions' => ['purchase.view', 'purchase.create', 'product.view'],
            'default' => true,
        ],

        'stock_transfer' => [
            'group' => 'Stock',
            'label' => 'Transfert de stock',
            'description' => 'Magasin source, magasin de destination et quantités transférées.',
            'permissions' => ['purchase.view', 'purchase.create', 'product.view'],
            'default' => true,
        ],

        'online_order' => [
            'group' => 'Boutique en ligne',
            'label' => 'Nouvelle commande en ligne',
            'description' => 'Client, téléphone, adresse, articles et total (comme dans Commandes en ligne).',
            'permissions' => ['sell.view', 'direct_sell.access', 'direct_sell.view'],
            'default' => true,
        ],
    ],
];
