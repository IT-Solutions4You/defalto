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
    'LBL_CONVERSIONS' => 'Átalakítások',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Állítsa be, hogyan másolódnak a tételek, amikor egy dokumentumból másik dokumentum jön létre. A művelet elrejthető. A felugró ablakban a felhasználó a létrehozás előtt ellenőrizheti a tételeket és az új dokumentum felsorolt mezőit.',
    'LBL_CONVERSION' => 'Átalakítás',
    'LBL_CONVERSION_USE_MODAL' => 'Ellenőrzés felugró ablakban',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Szerkeszthető tételmezők',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Az új dokumentum mezői',
    'LBL_NO_CONVERSIONS' => 'Nincs regisztrált átalakítás.',
    'LBL_CONVERSION_MAPPING' => 'Mezőleképezés',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Szerkesztés',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Mezőleképezés: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Az azonos nevű mezők automatikusan másolódnak. Adjon hozzá egy sort másik mező másolásához, vagy válassza a „Nem másolódik” lehetőséget, hogy a mező üres maradjon az új dokumentumban.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Cél: %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Forrás: %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Leképezés hozzáadása',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Nem másolódik',
    'LBL_PRODUCT_BLOCK' => 'Termékblokk',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Termékblokk típusa',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Szabványos termékblokk',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'A tételek hozzáadása és szerkesztése a rekord részletes nézetében történik, az összes tételmezővel, kedvezménnyel, adóval és árlistával.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Egyszerűsített termékblokk',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'A tételek hozzáadása és szerkesztése a rekord szerkesztési nézetében történik. Csak a tétel neve, a mennyiség, a mértékegység, az ár és az összeg jelenik meg, a részletes nézet csak olvasható.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Az egyszerűsített termékblokk oszlopai rögzítettek, ezért a tételek mezői nem módosíthatók, amíg be van kapcsolva. A módosításhoz váltson a szabványos termékblokkra.',
    'LBL_DISCOUNTS' => 'Kedvezmények',
    'LBL_DISCOUNT_FIELDS' => 'Mátrix mezői',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Sorok – termék mezője',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Sorok – szolgáltatás mezője',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Oszlopok – cég mezője',
    'LBL_DISCOUNT_NO_FIELD' => 'Nincs használva',
    'LBL_DISCOUNT_MODULES' => 'Automatikus kedvezményes bizonylatok',
    'LBL_DISCOUNT_MATRIX' => 'Kedvezménymátrix',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'Minden cellában:',
    'LBL_DISCOUNT_AUTO' => 'automatikus %',
    'LBL_DISCOUNT_MAX' => 'max. %',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Tétel \\ Cég',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Egyéb / alapértelmezett',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Alapértelmezett',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'alapértelmezett',
    'LBL_DISCOUNT_SKIP_ROW' => 'Nem alkalmazandó',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Nincs automatikus kedvezmény és limitellenőrzés a sor tételeire',
    'LBL_DISCOUNT_SECTION_OFF' => 'Nincs kiválasztott mező, az automatikus kedvezmények ennél a szakasznál nem érvényesek.',
    'LBL_DISCOUNT_HELP' => 'A sorok és oszlopok a kiválasztott választólisták értékei. Az üres értékű vagy saját sor, illetve oszlop nélküli termék, szolgáltatás vagy cég az alapértelmezett sort vagy oszlopot használja. Az üres cella 0 %-ot jelent. A max. % egyelőre csak mentésre kerül, a kedvezményjóváhagyás fogja használni. Kedvezményt csak új tételekre és módosított termékekre javasol a rendszer, a mentett bizonylatok nem változnak.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Érvénytelen kedvezménybeállítások.',
    'LBL_DISCOUNT_DOCUMENT' => 'Bizonylat',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Zárolt állapotok',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'A bizonylatnak nincs állapot mezője.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'Zárolt állapotban a meglévő tételek automatikus kedvezményei nem számolódnak újra: a bizonylaton nincs Automatikus kedvezmények újraszámolása gomb, és az ügyfél módosítása sem ajánlja fel az újraszámolást. Az új tételek továbbra is megkapják az automatikus kedvezményt.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Az átalakítás beállításai mentve',
    'JS_PRODUCT_BLOCK_SAVED' => 'A termékblokk beállítása mentve',
    'JS_DISCOUNTS_SAVED' => 'Kedvezménybeállítások mentve',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Adjon meg 0 és 100 közötti százalékot.',
    'JS_DISCOUNT_MAX_LOWER' => 'A maximális kedvezmény nem lehet kisebb az automatikus kedvezménynél.',
];
