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
    'LBL_DISCOUNT_MODULES' => 'Documenten met automatische kortingen',
    'LBL_DISCOUNT_HELP' => 'De percentages worden gedefinieerd in de records van de modules Kortingen en Kortingsuitzonderingen, die aan accounts worden toegewezen. Automatische kortingen worden voorgesteld voor nieuwe regels en gewijzigde producten; opgeslagen documenten wijzigen alleen na een herberekening.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Ongeldige kortingsinstellingen.',
    'LBL_DISCOUNT_DOCUMENT' => 'Document',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Vergrendelde statussen',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Het document heeft geen statusveld.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'In een vergrendelde status worden de automatische kortingen van bestaande artikelen niet herberekend: het document heeft geen knop Automatische kortingen herberekenen en een accountwijziging biedt geen herberekening aan. Nieuwe artikelen krijgen nog steeds de automatische korting.',
    'LBL_ROLE_LIMITS' => 'Limieten per rol',
    'LBL_ROLE_LIMITS_HELP' => 'Eigen limiet: de korting die een gebruiker van de rol zonder goedkeuring geeft. Keurt goed tot: de korting die een gebruiker van de rol goedkeurt voor gebruikers van lagere rollen. Een aanvraag gaat naar de dichtstbijzijnde bovenliggende rol van de aanvrager die alle regels boven de limiet goedkeurt en een actieve gebruiker heeft; is er geen, dan beslissen de goedkeurders van de goedkeuringsregel. Een rol zonder eigen instellingen erft ze van de bovenliggende rol.',
    'LBL_ROLE' => 'Rol',
    'LBL_ROLE_OWN_LIMIT' => 'Eigen limiet',
    'LBL_ROLE_APPROVE_LIMIT' => 'Keurt goed tot',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Instelling',
    'LBL_ROLE_OWN_NONE' => 'Alleen automatische korting',
    'LBL_ROLE_OWN_MATRIX' => 'Maximale korting',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Maximale korting +',
    'LBL_ROLE_APPROVE_NO' => 'Keurt niet goed',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Maximale korting +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Onbeperkt',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'procentpunt',
    'LBL_ROLE_OWN_SETTINGS' => 'Eigen instelling',
    'LBL_ROLE_RESET' => 'Overnemen van de bovenliggende rol',
    'LBL_ROLE_INHERITS_FROM' => 'erft van %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'erft na opslaan van de bovenliggende rol',
    'LBL_ROLE_DEFAULT' => 'standaard (maximale korting, keurt niet goed)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Conversie-instellingen opgeslagen',
    'JS_PRODUCT_BLOCK_SAVED' => 'Instelling voor productblok opgeslagen',
    'JS_DISCOUNTS_SAVED' => 'Kortingsinstellingen opgeslagen',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Voer een percentage tussen 0 en 100 in.',
    'JS_ROLE_LIMITS_SAVED' => 'Limieten per rol opgeslagen',
];
