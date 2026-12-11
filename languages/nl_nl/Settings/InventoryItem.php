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
    'LBL_CONVERSIONS' => 'Conversies',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Stel in hoe items worden gekopieerd wanneer een document uit een ander document wordt aangemaakt. De actie kan worden verborgen. In het modale venster kan de gebruiker vóór het aanmaken de items en de opgegeven velden van het nieuwe document controleren.',
    'LBL_CONVERSION' => 'Conversie',
    'LBL_CONVERSION_USE_MODAL' => 'Controleren in modaal venster',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Bewerkbare itemvelden',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Velden van het nieuwe document',
    'LBL_NO_CONVERSIONS' => 'Er zijn geen conversies geregistreerd.',
    'LBL_CONVERSION_MAPPING' => 'Veldtoewijzing',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Bewerken',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Veldtoewijzing: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Velden met dezelfde naam worden automatisch gekopieerd. Voeg een rij toe om een ander veld te kopiëren, of kies "Niet gekopieerd" om het veld in het nieuwe document leeg te laten.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Naar %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Van %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Toewijzing toevoegen',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Niet gekopieerd',
    'LBL_PRODUCT_BLOCK' => 'Productblok',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Type productblok',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Standaard productblok',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Artikelen worden toegevoegd en bewerkt in de detailweergave van het record, met alle artikelvelden, kortingen, belastingen en prijslijsten.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Vereenvoudigd productblok',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Artikelen worden toegevoegd en bewerkt in de bewerkweergave van het record. Alleen artikelnaam, hoeveelheid, eenheid, prijs en totaal worden getoond; de detailweergave is alleen-lezen.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Het vereenvoudigde productblok heeft vaste kolommen, dus de velden van de artikelen kunnen niet worden gewijzigd zolang het actief is. Schakel over naar het standaard productblok om ze te wijzigen.',
    'LBL_DISCOUNTS' => 'Kortingen',
    'LBL_DISCOUNT_FIELDS' => 'Matrixvelden',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Rijen – productveld',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Rijen – dienstveld',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Kolommen – organisatieveld',
    'LBL_DISCOUNT_NO_FIELD' => 'Niet gebruikt',
    'LBL_DISCOUNT_MODULES' => 'Documenten met automatische kortingen',
    'LBL_DISCOUNT_MATRIX' => 'Kortingsmatrix',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'In elke cel:',
    'LBL_DISCOUNT_AUTO' => 'automatisch %',
    'LBL_DISCOUNT_MAX' => 'max. %',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Artikel \\ Organisatie',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Overig / standaard',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Standaard',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'standaard',
    'LBL_DISCOUNT_SKIP_ROW' => 'Niet toepassen',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Geen automatische korting en geen limietcontrole voor artikelen in deze rij',
    'LBL_DISCOUNT_SECTION_OFF' => 'Geen veld geselecteerd, automatische kortingen worden voor deze sectie niet gebruikt.',
    'LBL_DISCOUNT_HELP' => 'Rijen en kolommen zijn de waarden van de geselecteerde keuzelijsten. Een product, dienst of organisatie met een lege waarde of een waarde zonder eigen rij of kolom gebruikt de standaardrij of -kolom. Een lege cel betekent 0 %. Het max. % wordt voorlopig alleen opgeslagen, het wordt later gebruikt door kortingsgoedkeuring. Kortingen worden alleen voorgesteld voor nieuwe artikelen en gewijzigde producten, opgeslagen documenten worden niet gewijzigd.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Ongeldige kortingsinstellingen.',
    'LBL_DISCOUNT_DOCUMENT' => 'Document',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Vergrendelde statussen',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Het document heeft geen statusveld.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'In een vergrendelde status worden de automatische kortingen van bestaande artikelen niet herberekend: het document heeft geen knop Automatische kortingen herberekenen en een accountwijziging biedt geen herberekening aan. Nieuwe artikelen krijgen nog steeds de automatische korting.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Conversie-instellingen opgeslagen',
    'JS_PRODUCT_BLOCK_SAVED' => 'Instelling voor productblok opgeslagen',
    'JS_DISCOUNTS_SAVED' => 'Kortingsinstellingen opgeslagen',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Voer een percentage tussen 0 en 100 in.',
    'JS_DISCOUNT_MAX_LOWER' => 'De maximale korting mag niet lager zijn dan de automatische korting.',
];
