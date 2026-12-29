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
    'LBL_CONVERSIONS' => 'Konverteringar',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Ange hur artiklar kopieras när ett dokument skapas från ett annat dokument. Åtgärden kan döljas. I dialogrutan kan användaren granska artiklarna och de angivna fälten i det nya dokumentet innan det skapas.',
    'LBL_CONVERSION' => 'Konvertering',
    'LBL_CONVERSION_USE_MODAL' => 'Granska i dialogruta',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Redigerbara artikelfält',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Fält i det nya dokumentet',
    'LBL_NO_CONVERSIONS' => 'Inga konverteringar är registrerade.',
    'LBL_CONVERSION_MAPPING' => 'Fältmappning',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Redigera',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Fältmappning: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Fält med samma namn kopieras automatiskt. Lägg till en rad för att kopiera ett annat fält, eller välj "Kopieras inte" för att lämna fältet tomt i det nya dokumentet.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Till %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Från %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Lägg till mappning',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Kopieras inte',
    'LBL_PRODUCT_BLOCK' => 'Produktblock',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Typ av produktblock',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Standardproduktblock',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Artiklar läggs till och redigeras i postens detaljvy, med alla artikelfält, rabatter, skatter och prislistor.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Förenklat produktblock',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Artiklar läggs till och redigeras i postens redigeringsvy. Endast artikelnamn, kvantitet, enhet, pris och summa visas, och detaljvyn är skrivskyddad.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Det förenklade produktblocket har fasta kolumner, så artiklarnas fält kan inte ändras medan det är aktivt. Byt till det standardiserade produktblocket för att ändra dem.',
    'LBL_DISCOUNTS' => 'Rabatter',
    'LBL_DISCOUNT_MODULES' => 'Dokument med automatiska rabatter',
    'LBL_DISCOUNT_HELP' => 'Procentsatserna definieras i posterna i modulerna Rabatter och Rabattundantag, som tilldelas organisationer. Automatiska rabatter föreslås för nya artiklar och ändrade produkter; sparade dokument ändras först efter en omräkning.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Ogiltiga rabattinställningar.',
    'LBL_DISCOUNT_DOCUMENT' => 'Dokument',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Låsta statusar',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Dokumentet har inget statusfält.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'I en låst status räknas de automatiska rabatterna för befintliga artiklar inte om: dokumentet har ingen knapp Räkna om automatiska rabatter och ett kundbyte erbjuder ingen omräkning. Nya artiklar får fortfarande den automatiska rabatten.',
    'LBL_ROLE_LIMITS' => 'Gränser per roll',
    'LBL_ROLE_LIMITS_HELP' => 'Egen gräns: rabatten som en användare i rollen ger utan godkännande. Godkänner upp till: rabatten som en användare i rollen godkänner för användare i underordnade roller. En begäran går till den närmaste överordnade rollen till den som begär som godkänner alla rader över gränsen och har en aktiv användare; finns ingen beslutar godkännarna i godkännanderegeln. En roll utan egna inställningar ärver dem från sin överordnade roll.',
    'LBL_ROLE' => 'Roll',
    'LBL_ROLE_OWN_LIMIT' => 'Egen gräns',
    'LBL_ROLE_APPROVE_LIMIT' => 'Godkänner upp till',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Inställning',
    'LBL_ROLE_OWN_NONE' => 'Endast automatisk rabatt',
    'LBL_ROLE_OWN_MATRIX' => 'Maximal rabatt',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Maximal rabatt +',
    'LBL_ROLE_APPROVE_NO' => 'Godkänner inte',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Maximal rabatt +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Obegränsat',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'procentenheter',
    'LBL_ROLE_OWN_SETTINGS' => 'Egen inställning',
    'LBL_ROLE_RESET' => 'Ärv från den överordnade rollen',
    'LBL_ROLE_INHERITS_FROM' => 'ärver från %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'ärver från den överordnade rollen efter sparande',
    'LBL_ROLE_DEFAULT' => 'standard (maximal rabatt, godkänner inte)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Konverteringsinställningar sparade',
    'JS_PRODUCT_BLOCK_SAVED' => 'Inställningen för produktblock sparades',
    'JS_DISCOUNTS_SAVED' => 'Rabattinställningar sparade',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Ange en procentsats mellan 0 och 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Gränser per roll sparade',
];
