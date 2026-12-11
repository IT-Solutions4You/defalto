<?php

/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
$languageStrings = [
    'InventoryItem' => 'Položka skladu',
    'SINGLE_InventoryItem' => 'Položka skladu',
    'LBL_GENERAL_SETTING' => 'Všeobecné nastavenie',
    'LBL_FIELDS_IN_ITEMS_BLOCK' => 'Polia v bloku položiek',
    'LBL_SELECT_VISIBLE_FIELDS' => 'Vyberte viditeľné polia',
    'LBL_CONVERSIONS' => 'Konverze',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Nastavte, jak se kopírují položky při vytvoření dokladu z jiného dokladu. Akci lze skrýt. Modální okno umožní uživateli před vytvořením zkontrolovat položky a uvedená pole nového dokladu.',
    'LBL_CONVERSION' => 'Konverze',
    'LBL_CONVERSION_USE_MODAL' => 'Kontrola v modálním okně',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Upravitelná pole položek',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Pole nového dokladu',
    'LBL_NO_CONVERSIONS' => 'Nejsou zaregistrovány žádné konverze.',
    'LBL_CONVERSION_MAPPING' => 'Mapování polí',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Upravit',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Mapování polí: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Pole se stejným názvem se kopírují automaticky. Přidejte řádek, pokud se má zkopírovat jiné pole, nebo zvolte „Nekopíruje se“, aby pole v novém dokladu zůstalo prázdné.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Do dokladu %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Z dokladu %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Přidat mapování',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Nekopíruje se',
    'LBL_PRODUCT_BLOCK' => 'Produktový blok',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Typ produktového bloku',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Standardní produktový blok',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Položky se přidávají a upravují v detailu záznamu, se všemi poli položky, slevami, daněmi a ceníky.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Zjednodušený produktový blok',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Položky se přidávají a upravují v editaci záznamu. Zobrazuje se jen název položky, množství, měrná jednotka, cena a celkem, detail je pouze pro čtení.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Zjednodušený produktový blok má pevné sloupce, proto nelze pole položek po dobu jeho používání měnit. Pro jejich změnu přepněte na standardní produktový blok.',
    'LBL_DISCOUNTS' => 'Slevy',
    'LBL_DISCOUNT_FIELDS' => 'Pole matice',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Řádky – pole produktu',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Řádky – pole služby',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Sloupce – pole firmy',
    'LBL_DISCOUNT_NO_FIELD' => 'Nepoužito',
    'LBL_DISCOUNT_MODULES' => 'Doklady s automatickými slevami',
    'LBL_DISCOUNT_MATRIX' => 'Matice slev',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'V buňce:',
    'LBL_DISCOUNT_AUTO' => 'automatická %',
    'LBL_DISCOUNT_MAX' => 'max. %',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Položka \\ Firma',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Ostatní / výchozí',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Výchozí',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'výchozí',
    'LBL_DISCOUNT_SKIP_ROW' => 'Nepoužít',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Žádná automatická sleva ani kontrola limitu pro položky tohoto řádku',
    'LBL_DISCOUNT_SECTION_OFF' => 'Není vybráno žádné pole, automatické slevy se pro tuto sekci nepoužijí.',
    'LBL_DISCOUNT_HELP' => 'Řádky a sloupce jsou hodnoty vybraných picklistů. Produkt, služba nebo firma s prázdnou hodnotou nebo s hodnotou bez vlastního řádku či sloupce použije výchozí řádek nebo sloupec. Prázdná buňka znamená 0 %. Max. % se zatím jen ukládá, použije ho schvalování slev. Slevy se navrhují jen pro nové položky a změněné produkty, uložené doklady se nemění.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Neplatné nastavení slev.',
    'LBL_DISCOUNT_DOCUMENT' => 'Doklad',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Uzamčené stavy',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Doklad nemá pole stavu.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'V uzamčeném stavu se automatické slevy existujících položek nepřepočítávají: doklad nemá tlačítko Přepočítat automatické slevy a změna zákazníka přepočet nenabídne. Nové položky automatickou slevu dostanou i nadále.',
];
$jsLanguageStrings = [
    'JS_PRODUCT_BLOCK_SAVED' => 'Nastavení produktového bloku bylo uloženo',
    'JS_CONVERSIONS_SAVED' => 'Nastavení konverze bylo uloženo',
    'JS_DISCOUNTS_SAVED' => 'Nastavení slev bylo uloženo',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Zadejte procento od 0 do 100.',
    'JS_DISCOUNT_MAX_LOWER' => 'Maximální sleva nesmí být nižší než automatická sleva.',
];