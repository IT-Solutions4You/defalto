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
    'LBL_DISCOUNT_FIELDS' => 'Polia matice',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Riadky – pole produktu',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Riadky – pole služby',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Stĺpce – pole firmy',
    'LBL_DISCOUNT_NO_FIELD' => 'Nepoužité',
    'LBL_DISCOUNT_MODULES' => 'Doklady s automatickými zľavami',
    'LBL_DISCOUNT_MATRIX' => 'Matica zliav',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'V bunke:',
    'LBL_DISCOUNT_AUTO' => 'automatická %',
    'LBL_DISCOUNT_MAX' => 'max. %',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Položka \\ Firma',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Ostatné / predvolený',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Predvolený',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'predvolený',
    'LBL_DISCOUNT_SKIP_ROW' => 'Nepoužiť',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Žiadna automatická zľava ani kontrola limitu pre položky tohto riadku',
    'LBL_DISCOUNT_SECTION_OFF' => 'Nie je zvolené žiadne pole, automatické zľavy sa pre túto sekciu nepoužijú.',
    'LBL_DISCOUNT_HELP' => 'Riadky a stĺpce sú hodnoty zvolených picklistov. Produkt, služba alebo firma s prázdnou hodnotou alebo s hodnotou bez vlastného riadku či stĺpca použije predvolený riadok alebo stĺpec. Prázdna bunka znamená 0 %. Max. % sa zatiaľ len ukladá, použije ho schvaľovanie zliav. Zľavy sa navrhujú len pre nové položky a zmenené produkty, uložené doklady sa nemenia.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Neplatné nastavenie zliav.',
    'LBL_DISCOUNT_DOCUMENT' => 'Doklad',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Uzamknuté stavy',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Doklad nemá pole stavu.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'V uzamknutom stave sa automatické zľavy existujúcich položiek neprepočítavajú: doklad nemá tlačidlo Prepočítať automatické zľavy a zmena zákazníka prepočet neponúkne. Nové položky automatickú zľavu dostanú aj naďalej.',
];
$jsLanguageStrings = [
    'JS_PRODUCT_BLOCK_SAVED' => 'Nastavenie produktového bloku bolo uložené',
    'JS_CONVERSIONS_SAVED' => 'Nastavenia konverzie boli uložené',
    'JS_DISCOUNTS_SAVED' => 'Nastavenie zliav bolo uložené',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Zadajte percento od 0 do 100.',
    'JS_DISCOUNT_MAX_LOWER' => 'Maximálna zľava nesmie byť nižšia ako automatická zľava.',
];