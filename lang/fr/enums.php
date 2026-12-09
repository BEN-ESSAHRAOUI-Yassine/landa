<?php

return [

    'property_types' => [
        'apartment' => 'Appartement',
        'house' => 'Maison',
        'commercial_space' => 'Local commercial',
        'office' => 'Bureau',
        'building' => 'Immeuble',
        'other' => 'Autre',
    ],

    'unit_statuses' => [
        'vacant' => 'Vacant',
        'occupied' => 'Occupé',
        'inactive' => 'Inactif',
    ],

    'contract_statuses' => [
        'draft' => 'Brouillon',
        'active' => 'Actif',
        'completed' => 'Terminé',
        'terminated' => 'Résilié',
    ],

    'payment_frequencies' => [
        'monthly' => 'Mensuel',
    ],

    'rent_charge_statuses' => [
        'paid' => 'Payé',
        'partially_paid' => 'Partiellement payé',
        'unpaid' => 'Impayé',
        'overdue' => 'En retard',
    ],

    'payment_methods' => [
        'cash' => 'Espèces',
        'bank_transfer' => 'Virement bancaire',
        'cheque' => 'Chèque',
        'other' => 'Autre',
    ],

    'rent_payment_statuses' => [
        'valid' => 'Valide',
        'void' => 'Annulé',
    ],

    'utility_types' => [
        'electricity' => 'Électricité',
        'water' => 'Eau',
    ],

    'utility_meter_statuses' => [
        'active' => 'Actif',
        'inactive' => 'Inactif',
    ],

    'utility_bill_statuses' => [
        'unpaid' => 'Impayée',
        'partially_paid' => 'Partiellement payée',
        'paid' => 'Payée',
        'overdue' => 'En retard',
        'unknown_amount' => 'Montant inconnu',
    ],

    'utility_payment_statuses' => [
        'valid' => 'Valide',
        'void' => 'Annulé',
    ],

    'document_categories' => [
        'contract' => 'Contrat de location',
        'rent_receipt' => 'Reçu de loyer',
        'electricity_invoice' => 'Facture d’électricité',
        'water_invoice' => 'Facture d’eau',
        'utility_payment_receipt' => 'Reçu de paiement d’énergie',
        'expense_receipt' => 'Justificatif de dépense',
        'meter_reading_photo' => 'Photo de relevé',
        'property_photo' => 'Photo du bien',
        'other' => 'Autre',
    ],

    'payment_component_kinds' => [
        'rent' => 'Loyer',
        'water' => 'Eau incluse',
        'electricity' => 'Électricité incluse',
        'internet' => 'Internet',
        'maintenance' => 'Entretien',
        'other' => 'Autre',
    ],

    'bill_allocation_methods' => [
        'equal' => 'Part égale',
        'percentage' => 'Pourcentage',
        'fixed' => 'Montant fixe',
        'custom' => 'Personnalisé',
    ],

    'tenant_payment_statuses' => [
        'valid' => 'Valide',
        'void' => 'Annulé',
    ],

    'bill_allocation_statuses' => [
        'unpaid' => 'Impayé',
        'partially_paid' => 'Partiellement payé',
        'paid' => 'Payé',
        'overdue' => 'En retard',
    ],

];
