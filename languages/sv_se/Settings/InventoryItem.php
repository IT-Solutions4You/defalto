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
    'LBL_DISCOUNT_FIELDS' => 'Matrisfält',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Rader – produktfält',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Rader – tjänstefält',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Kolumner – organisationsfält',
    'LBL_DISCOUNT_NO_FIELD' => 'Används inte',
    'LBL_DISCOUNT_MODULES' => 'Dokument med automatiska rabatter',
    'LBL_DISCOUNT_MATRIX' => 'Rabattmatris',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'I varje cell:',
    'LBL_DISCOUNT_AUTO' => 'automatisk %',
    'LBL_DISCOUNT_MAX' => 'max. %',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Artikel \\ Organisation',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Övrigt / standard',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Standard',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'standard',
    'LBL_DISCOUNT_SKIP_ROW' => 'Tillämpa inte',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Ingen automatisk rabatt och ingen gränskontroll för artiklar på denna rad',
    'LBL_DISCOUNT_SECTION_OFF' => 'Inget fält valt, automatiska rabatter används inte för detta avsnitt.',
    'LBL_DISCOUNT_HELP' => 'Rader och kolumner är värdena i de valda listorna. En produkt, tjänst eller organisation med tomt värde eller ett värde utan egen rad eller kolumn använder standardraden eller -kolumnen. En tom cell betyder 0 %. Max. % sparas än så länge bara, det används senare av rabattgodkännande. Rabatter föreslås endast för nya artiklar och ändrade produkter, sparade dokument ändras inte.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Ogiltiga rabattinställningar.',
    'LBL_DISCOUNT_DOCUMENT' => 'Dokument',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Låsta statusar',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Dokumentet har inget statusfält.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'I en låst status räknas de automatiska rabatterna för befintliga artiklar inte om: dokumentet har ingen knapp Räkna om automatiska rabatter och ett kundbyte erbjuder ingen omräkning. Nya artiklar får fortfarande den automatiska rabatten.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Konverteringsinställningar sparade',
    'JS_PRODUCT_BLOCK_SAVED' => 'Inställningen för produktblock sparades',
    'JS_DISCOUNTS_SAVED' => 'Rabattinställningar sparade',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Ange en procentsats mellan 0 och 100.',
    'JS_DISCOUNT_MAX_LOWER' => 'Den maximala rabatten får inte vara lägre än den automatiska rabatten.',
];
