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
    'LBL_DISCOUNT_MODULES' => 'Doklady s automatickými slevami',
    'LBL_DISCOUNT_HELP' => 'Procenta se definují v záznamech modulů Slevy a Výjimky slev, které se přiřazují organizacím. Automatické slevy se nabízejí pro nové položky a změněné produkty, uložené doklady se změní jen po přepočtu.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Neplatné nastavení slev.',
    'LBL_DISCOUNT_DOCUMENT' => 'Doklad',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Uzamčené stavy',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Doklad nemá pole stavu.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'V uzamčeném stavu se automatické slevy existujících položek nepřepočítávají: doklad nemá tlačítko Přepočítat automatické slevy a změna zákazníka přepočet nenabídne. Nové položky automatickou slevu dostanou i nadále.',
    'LBL_ROLE_LIMITS' => 'Limity podle rolí',
    'LBL_ROLE_LIMITS_HELP' => 'Vlastní limit: sleva, kterou uživatel role poskytne bez schválení. Schvaluje do: sleva, kterou uživatel role schválí uživatelům nižších rolí. Žádost jde nejbližší nadřízené roli žadatele, která schválí všechny položky nad limitem a má aktivního uživatele; pokud taková není, rozhodují schvalovatelé pravidla schvalování. Role bez vlastního nastavení ho dědí z nadřízené role.',
    'LBL_ROLE' => 'Role',
    'LBL_ROLE_OWN_LIMIT' => 'Vlastní limit',
    'LBL_ROLE_APPROVE_LIMIT' => 'Schvaluje do',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Nastavení',
    'LBL_ROLE_OWN_NONE' => 'Pouze automatická sleva',
    'LBL_ROLE_OWN_MATRIX' => 'Maximální sleva',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Maximální sleva +',
    'LBL_ROLE_APPROVE_NO' => 'Neschvaluje',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Maximální sleva +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Neomezeně',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'p. b.',
    'LBL_ROLE_OWN_SETTINGS' => 'Vlastní nastavení',
    'LBL_ROLE_RESET' => 'Dědit z nadřízené role',
    'LBL_ROLE_INHERITS_FROM' => 'dědí z %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'po uložení dědí z nadřízené role',
    'LBL_ROLE_DEFAULT' => 'výchozí (maximální sleva, neschvaluje)',
];
$jsLanguageStrings = [
    'JS_PRODUCT_BLOCK_SAVED' => 'Nastavení produktového bloku bylo uloženo',
    'JS_CONVERSIONS_SAVED' => 'Nastavení konverze bylo uloženo',
    'JS_DISCOUNTS_SAVED' => 'Nastavení slev bylo uloženo',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Zadejte procento od 0 do 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Limity podle rolí uloženy',
];