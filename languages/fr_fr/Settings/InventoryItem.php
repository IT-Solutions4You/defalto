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
    'LBL_CONVERSIONS' => 'Conversions',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Définissez comment les articles sont copiés lorsqu\'un document est créé à partir d\'un autre. L\'action peut être masquée. La fenêtre modale permet à l\'utilisateur de vérifier les articles et les champs indiqués du nouveau document avant sa création.',
    'LBL_CONVERSION' => 'Conversion',
    'LBL_CONVERSION_USE_MODAL' => 'Vérification dans la fenêtre modale',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Champs d\'article modifiables',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Champs du nouveau document',
    'LBL_NO_CONVERSIONS' => 'Aucune conversion n\'est enregistrée.',
    'LBL_CONVERSION_MAPPING' => 'Correspondance des champs',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Modifier',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Correspondance des champs : %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Les champs portant le même nom sont copiés automatiquement. Ajoutez une ligne pour copier un autre champ, ou choisissez « Non copié » pour laisser le champ vide dans le nouveau document.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Vers %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Depuis %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Ajouter une correspondance',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Non copié',
    'LBL_PRODUCT_BLOCK' => 'Bloc produits',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Type de bloc produits',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Bloc produits standard',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Les articles sont ajoutés et modifiés dans la vue détaillée de l\'enregistrement, avec tous les champs de l\'article, les remises, les taxes et les listes de prix.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Bloc produits simplifié',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Les articles sont ajoutés et modifiés dans la vue d\'édition de l\'enregistrement. Seuls le nom de l\'article, la quantité, l\'unité, le prix et le total sont affichés, la vue détaillée est en lecture seule.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Le bloc produits simplifié a ses propres colonnes fixes, les champs des articles ne peuvent donc pas être modifiés tant qu\'il est actif. Passez au bloc produits standard pour les modifier.',
    'LBL_DISCOUNTS' => 'Remises',
    'LBL_DISCOUNT_FIELDS' => 'Champs de la matrice',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Lignes – champ du produit',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Lignes – champ du service',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Colonnes – champ du compte',
    'LBL_DISCOUNT_NO_FIELD' => 'Non utilisé',
    'LBL_DISCOUNT_MODULES' => 'Documents avec remises automatiques',
    'LBL_DISCOUNT_MATRIX' => 'Matrice de remises',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'Dans chaque cellule :',
    'LBL_DISCOUNT_AUTO' => '% automatique',
    'LBL_DISCOUNT_MAX' => '% max.',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Article \\ Compte',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Autres / par défaut',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Par défaut',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'par défaut',
    'LBL_DISCOUNT_SKIP_ROW' => 'Ne pas appliquer',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Aucune remise automatique ni contrôle de limite pour les articles de cette ligne',
    'LBL_DISCOUNT_SECTION_OFF' => 'Aucun champ sélectionné, les remises automatiques ne sont pas utilisées pour cette section.',
    'LBL_DISCOUNT_HELP' => 'Les lignes et colonnes sont les valeurs des listes de choix sélectionnées. Un produit, service ou compte avec une valeur vide ou sans ligne ou colonne propre utilise la ligne ou colonne par défaut. Une cellule vide signifie 0 %. Le % max. est seulement enregistré pour l\'instant, il sera utilisé par l\'approbation des remises. Les remises sont proposées uniquement pour les nouveaux articles et les produits modifiés, les documents enregistrés ne sont pas modifiés.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Paramètres de remise non valides.',
    'LBL_DISCOUNT_DOCUMENT' => 'Document',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Statuts verrouillés',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Le document n\'a pas de champ de statut.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'Dans un statut verrouillé, les remises automatiques des articles existants ne sont pas recalculées : le document n\'a pas de bouton Recalculer les remises automatiques et un changement de compte ne propose pas le recalcul. Les nouveaux articles reçoivent toujours la remise automatique.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Paramètres de conversion enregistrés',
    'JS_PRODUCT_BLOCK_SAVED' => 'Paramètre du bloc produits enregistré',
    'JS_DISCOUNTS_SAVED' => 'Paramètres de remise enregistrés',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Saisissez un pourcentage entre 0 et 100.',
    'JS_DISCOUNT_MAX_LOWER' => 'La remise maximale ne doit pas être inférieure à la remise automatique.',
];
