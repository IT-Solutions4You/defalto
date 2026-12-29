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
    'InventoryItem' => 'Položka skladu',
    'SINGLE_InventoryItem' => 'Položka skladu',
    'LBL_GENERAL_SETTING' => 'Všeobecné nastavenie',
    'LBL_FIELDS_IN_ITEMS_BLOCK' => 'Polia v bloku položiek',
    'LBL_SELECT_VISIBLE_FIELDS' => 'Vyberte viditeľné polia',
    'LBL_CONVERSIONS' => 'Konverzie',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Nastavte, ako sa kopírujú položky pri vytvorení dokladu z iného dokladu. Akciu možno skryť. Modal umožní používateľovi pred vytvorením skontrolovať položky a uvedené polia nového dokladu.',
    'LBL_CONVERSION' => 'Konverzia',
    'LBL_CONVERSION_USE_MODAL' => 'Kontrola v modale',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Upraviteľné polia položiek',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Polia nového dokladu',
    'LBL_NO_CONVERSIONS' => 'Nie sú zaregistrované žiadne konverzie.',
    'LBL_CONVERSION_MAPPING' => 'Mapovanie polí',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Upraviť',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Mapovanie polí: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Polia s rovnakým názvom sa kopírujú automaticky. Pridajte riadok, ak sa má skopírovať iné pole, alebo zvoľte „Nekopíruje sa“, aby pole v novom doklade zostalo prázdne.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Do dokladu %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Z dokladu %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Pridať mapovanie',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Nekopíruje sa',
    'LBL_PRODUCT_BLOCK' => 'Produktový blok',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Typ produktového bloku',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Štandardný produktový blok',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Položky sa pridávajú a upravujú v detaile záznamu, so všetkými poliami položky, zľavami, daňami a cenníkmi.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Zjednodušený produktový blok',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Položky sa pridávajú a upravujú v editácii záznamu. Zobrazuje sa len názov položky, množstvo, merná jednotka, cena a spolu, detail je iba na čítanie.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Zjednodušený produktový blok má pevné stĺpce, preto sa polia položiek počas jeho používania nedajú meniť. Na ich zmenu prepnite na štandardný produktový blok.',
    'LBL_DISCOUNTS' => 'Zľavy',
    'LBL_DISCOUNT_MODULES' => 'Doklady s automatickými zľavami',
    'LBL_DISCOUNT_HELP' => 'Percentá sa definujú v záznamoch modulov Zľavy a Výnimky zliav, ktoré sa priraďujú organizáciám. Automatické zľavy sa ponúkajú pre nové položky a zmenené produkty, uložené doklady sa zmenia len po prepočte.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Neplatné nastavenie zliav.',
    'LBL_DISCOUNT_DOCUMENT' => 'Doklad',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Uzamknuté stavy',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Doklad nemá pole stavu.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'V uzamknutom stave sa automatické zľavy existujúcich položiek neprepočítavajú: doklad nemá tlačidlo Prepočítať automatické zľavy a zmena zákazníka prepočet neponúkne. Nové položky automatickú zľavu dostanú aj naďalej.',
    'LBL_ROLE_LIMITS' => 'Limity podľa rolí',
    'LBL_ROLE_LIMITS_HELP' => 'Vlastný limit: zľava, ktorú používateľ roly dá bez schválenia. Schvaľuje do: zľava, ktorú používateľ roly schváli používateľom nižších rolí. Žiadosť ide najbližšej nadradenej role žiadateľa, ktorá schváli všetky položky nad limitom a má aktívneho používateľa; ak taká nie je, rozhodujú schvaľovatelia pravidla schvaľovania. Rola bez vlastných nastavení ich dedí z nadradenej roly.',
    'LBL_ROLE' => 'Rola',
    'LBL_ROLE_OWN_LIMIT' => 'Vlastný limit',
    'LBL_ROLE_APPROVE_LIMIT' => 'Schvaľuje do',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Nastavenie',
    'LBL_ROLE_OWN_NONE' => 'Len automatická zľava',
    'LBL_ROLE_OWN_MATRIX' => 'Maximálna zľava',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Maximálna zľava +',
    'LBL_ROLE_APPROVE_NO' => 'Neschvaľuje',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Maximálna zľava +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Neobmedzene',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'p. b.',
    'LBL_ROLE_OWN_SETTINGS' => 'Vlastné nastavenie',
    'LBL_ROLE_RESET' => 'Dediť z nadradenej roly',
    'LBL_ROLE_INHERITS_FROM' => 'dedí z %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'po uložení dedí z nadradenej roly',
    'LBL_ROLE_DEFAULT' => 'predvolené (maximálna zľava, neschvaľuje)',
];
$jsLanguageStrings = [
    'JS_PRODUCT_BLOCK_SAVED' => 'Nastavenie produktového bloku bolo uložené',
    'JS_CONVERSIONS_SAVED' => 'Nastavenia konverzie boli uložené',
    'JS_DISCOUNTS_SAVED' => 'Nastavenie zliav bolo uložené',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Zadajte percento od 0 do 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Limity podľa rolí uložené',
];