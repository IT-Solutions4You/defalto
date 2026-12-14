<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'Approvals' => 'Approbations',
    'LBL_APPROVALS' => 'Approbations',
    'LBL_APPROVALS_DESCRIPTION' => 'Approbation des devis, commandes et factures avant leur envoi',
    'LBL_APPROVALS_INTRO' => 'Définissez pour chaque module quels documents nécessitent une approbation, qui les approuve et ce qui reste indisponible jusqu\'à l\'approbation.',
    'LBL_MODULE' => 'Module',
    'LBL_STATUS' => 'Statut',
    'LBL_ACTIVE' => 'Actif',
    'LBL_INACTIVE' => 'Inactif',
    'LBL_EDIT' => 'Modifier',
    'LBL_SAVE' => 'Enregistrer',
    'LBL_CANCEL' => 'Annuler',
    'LBL_HOW_IT_WORKS' => 'Fonctionnement',
    'LBL_HOW_IT_WORKS_1' => 'L\'utilisateur prépare le document ; tant qu\'il n\'est pas approuvé, les actions sélectionnées pour « Non approuvé » (par exemple PDF, e-mail, création d\'une commande) ne sont pas disponibles.',
    'LBL_HOW_IT_WORKS_2' => 'Lorsque le document passe à un statut qui déclenche l\'approbation, le contrôle s\'exécute. S\'il respecte la règle, le document est approuvé automatiquement.',
    'LBL_HOW_IT_WORKS_3' => 'Sinon, une demande d\'approbation est créée et les approbateurs reçoivent un e-mail. Ils l\'approuvent ou la rejettent avec le bouton dans la fiche du document.',
    'LBL_HOW_IT_WORKS_4' => 'Une modification des articles, des prix, de la devise ou du partenaire après l\'approbation l\'annule, et le document est contrôlé à nouveau.',
    'LBL_SECTION_BASIC' => 'Paramètres de base',
    'LBL_RULE_ACTIVE' => 'Les approbations sont actives pour ce module',
    'LBL_VALID_FROM' => 'S\'applique aux enregistrements créés à partir du',
    'LBL_VALID_FROM_INFO' => 'Les enregistrements plus anciens ne sont pas contrôlés : les documents déjà envoyés continuent de fonctionner.',
    'LBL_APPROVERS' => 'Approbateurs',
    'LBL_APPROVERS_INFO' => 'N\'importe lequel des utilisateurs sélectionnés peut approuver. Les administrateurs n\'approuvent que s\'ils sont sélectionnés.',
    'LBL_NOTIFY' => 'Envoyer des e-mails sur les demandes et les décisions',
    'LBL_SECTION_STATUS' => 'Valeurs de statut',
    'LBL_SECTION_STATUS_INFO' => 'L\'approbation suit le statut de l\'enregistrement. Un enregistrement dans un statut qui nécessite une approbation et sans approbation valide est contrôlé lors de l\'enregistrement.',
    'LBL_STATUS_FIELD' => 'Champ de statut',
    'LBL_TRIGGER_VALUES' => 'Statut qui déclenche l\'approbation',
    'LBL_TRIGGER_VALUES_INFO' => 'Un enregistrement approuvé automatiquement dans ce statut passe au statut après approbation.',
    'LBL_REQUIRED_VALUES' => 'Autres statuts nécessitant une approbation',
    'LBL_REQUIRED_VALUES_INFO' => 'Par exemple « Envoyé », « Accepté ». Couvre les copies, les imports et les changements de statut directs. Les statuts de déclenchement, d\'attente et d\'approbation sont ajoutés automatiquement.',
    'LBL_PENDING_VALUE' => 'Statut pendant l\'attente',
    'LBL_PENDING_VALUE_INFO' => 'Appliqué à la création d\'une demande.',
    'LBL_APPROVED_VALUE' => 'Statut après approbation',
    'LBL_APPROVED_VALUE_INFO' => 'Appliqué lorsque la demande est approuvée.',
    'LBL_REJECTED_VALUE' => 'Statut après rejet',
    'LBL_REJECTED_VALUE_INFO' => 'Appliqué lorsque la demande est rejetée ou retirée ; l\'enregistrement repasse en préparation. Obligatoire.',
    'LBL_KEEP_STATUS' => 'Conserver le statut',
    'LBL_SECTION_CHECK' => 'Quand une approbation est nécessaire',
    'LBL_CHECK' => 'Contrôle',
    'LBL_CHECK_INFO' => 'Si aucune approbation n\'est nécessaire, l\'enregistrement est approuvé automatiquement.',
    'LBL_CHECK_ALWAYS' => 'Toujours',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Remise d\'article au-delà de la limite',
    'LBL_ITEM_DISCOUNT_INFO' => 'La remise d\'un article est comparée au prix catalogue du produit ; elle inclut un prix unitaire réduit et la remise globale.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'La limite d\'un article est la remise maximale (% max.) de sa cellule dans la matrice des remises ; une exception ou une promotion avec une remise plus élevée l\'augmente. Un article sans maximum et sans exception n\'est pas contrôlé, et les documents des modules sans remises automatiques ne sont pas contrôlés du tout.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Définir les limites dans la matrice des remises',
    'LBL_ZERO_PRICE_INFO' => 'Les produits sans prix catalogue (prix sur demande) ne sont jamais contrôlés.',
    'LBL_SECTION_RESTRICTIONS' => 'Indisponible pendant les phases d\'approbation',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Les actions cochées ne sont disponibles pour personne (administrateurs compris) pendant la phase. Les restrictions sont affichées dans la fiche de l\'enregistrement.',
    'LBL_ACTION' => 'Action',
    'LBL_ERROR_STATUS_FIELD' => 'Sélectionnez le champ de statut.',
    'LBL_ERROR_REJECTED_VALUE' => 'Sélectionnez le statut après rejet ; il ne doit pas nécessiter d\'approbation.',
    'LBL_INITIAL_VALUE' => 'Statut des nouveaux enregistrements et des copies',
    'LBL_INITIAL_VALUE_INFO' => 'Un nouvel enregistrement et une copie commencent dans ce statut ; aucun autre statut n\'est proposé ni enregistré à la création.',
    'LBL_ANY_STATUS' => 'N\'importe quel statut',
    'LBL_CONVERT_VALUES' => 'Créer un autre document seulement au statut',
    'LBL_CONVERT_VALUES_INFO' => 'Un enregistrement approuvé ne peut être converti en un autre document (p. ex. une commande) que dans ces statuts. Vide = dès l\'approbation.',
    'LBL_SYSTEM_VALUES_INFO' => 'Le statut en attente et le statut après approbation sont définis par le processus d\'approbation ; les utilisateurs ne peuvent pas les choisir. Les statuts nécessitant une approbation ne peuvent être définis que lorsque le document contient des produits.',
    'LBL_ERROR_INITIAL_VALUE' => 'Le statut des nouveaux enregistrements ne doit pas nécessiter d\'approbation.',
    'LBL_ERROR_APPROVERS' => 'Sélectionnez au moins un approbateur.',
];

$jsLanguageStrings = [];
