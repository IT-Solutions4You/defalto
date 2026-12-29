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
    'LBL_DISCOUNT_MODULES' => 'Documents avec remises automatiques',
    'LBL_DISCOUNT_HELP' => 'Les pourcentages sont définis dans les enregistrements des modules Remises et Exceptions de remise, attribués aux comptes. Les remises automatiques sont proposées pour les nouveaux articles et les produits modifiés ; les documents enregistrés ne changent qu\'après un recalcul.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Paramètres de remise non valides.',
    'LBL_DISCOUNT_DOCUMENT' => 'Document',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Statuts verrouillés',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Le document n\'a pas de champ de statut.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'Dans un statut verrouillé, les remises automatiques des articles existants ne sont pas recalculées : le document n\'a pas de bouton Recalculer les remises automatiques et un changement de compte ne propose pas le recalcul. Les nouveaux articles reçoivent toujours la remise automatique.',
    'LBL_ROLE_LIMITS' => 'Limites par rôle',
    'LBL_ROLE_LIMITS_HELP' => 'Limite propre : la remise qu\'un utilisateur du rôle accorde sans approbation. Approuve jusqu\'à : la remise qu\'un utilisateur du rôle approuve pour les utilisateurs des rôles inférieurs. Une demande va au rôle supérieur le plus proche du demandeur qui approuve toutes les lignes au-dessus de la limite et a un utilisateur actif ; s\'il n\'y en a pas, les approbateurs de la règle d\'approbation décident. Un rôle sans paramètres propres hérite de ceux de son rôle supérieur.',
    'LBL_ROLE' => 'Rôle',
    'LBL_ROLE_OWN_LIMIT' => 'Limite propre',
    'LBL_ROLE_APPROVE_LIMIT' => 'Approuve jusqu\'à',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Paramètres',
    'LBL_ROLE_OWN_NONE' => 'Remise automatique uniquement',
    'LBL_ROLE_OWN_MATRIX' => 'Remise maximale',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Remise maximale +',
    'LBL_ROLE_APPROVE_NO' => 'N\'approuve pas',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Remise maximale +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Sans limite',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'pts',
    'LBL_ROLE_OWN_SETTINGS' => 'Paramètres propres',
    'LBL_ROLE_RESET' => 'Hériter du rôle supérieur',
    'LBL_ROLE_INHERITS_FROM' => 'hérite de %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'hérite du rôle supérieur après l\'enregistrement',
    'LBL_ROLE_DEFAULT' => 'par défaut (remise maximale, n\'approuve pas)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Paramètres de conversion enregistrés',
    'JS_PRODUCT_BLOCK_SAVED' => 'Paramètre du bloc produits enregistré',
    'JS_DISCOUNTS_SAVED' => 'Paramètres de remise enregistrés',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Saisissez un pourcentage entre 0 et 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Limites par rôle enregistrées',
];
