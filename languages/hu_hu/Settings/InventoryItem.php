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
    'LBL_DISCOUNT_MODULES' => 'Automatikus kedvezményes bizonylatok',
    'LBL_DISCOUNT_HELP' => 'A százalékok a Kedvezmények és a Kedvezménykivételek modul rekordjaiban vannak meghatározva, amelyek cégekhez rendelhetők. Az automatikus kedvezmények új tételeknél és módosított termékeknél jelennek meg; a mentett bizonylatok csak újraszámítás után változnak.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Érvénytelen kedvezménybeállítások.',
    'LBL_DISCOUNT_DOCUMENT' => 'Bizonylat',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Zárolt állapotok',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'A bizonylatnak nincs állapot mezője.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'Zárolt állapotban a meglévő tételek automatikus kedvezményei nem számolódnak újra: a bizonylaton nincs Automatikus kedvezmények újraszámolása gomb, és az ügyfél módosítása sem ajánlja fel az újraszámolást. Az új tételek továbbra is megkapják az automatikus kedvezményt.',
    'LBL_ROLE_LIMITS' => 'Szerepkör szerinti limitek',
    'LBL_ROLE_LIMITS_HELP' => 'Saját limit: az a kedvezmény, amelyet a szerepkör felhasználója jóváhagyás nélkül ad. Jóváhagy eddig: az a kedvezmény, amelyet a szerepkör felhasználója az alsóbb szerepkörök felhasználóinak jóváhagy. A kérelem a kérelmező legközelebbi felettes szerepköréhez kerül, amely minden limit feletti tételt jóváhagy és van aktív felhasználója; ha nincs ilyen, a jóváhagyási szabály jóváhagyói döntenek. A saját beállítás nélküli szerepkör a felettes szerepkörétől örököl.',
    'LBL_ROLE' => 'Szerepkör',
    'LBL_ROLE_OWN_LIMIT' => 'Saját limit',
    'LBL_ROLE_APPROVE_LIMIT' => 'Jóváhagy eddig',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Beállítás',
    'LBL_ROLE_OWN_NONE' => 'Csak automatikus kedvezmény',
    'LBL_ROLE_OWN_MATRIX' => 'Maximális kedvezmény',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Maximális kedvezmény +',
    'LBL_ROLE_APPROVE_NO' => 'Nem hagy jóvá',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Maximális kedvezmény +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Korlátlan',
    'LBL_ROLE_PERCENTAGE_POINTS' => '%-pont',
    'LBL_ROLE_OWN_SETTINGS' => 'Saját beállítás',
    'LBL_ROLE_RESET' => 'Öröklés a felettes szerepkörtől',
    'LBL_ROLE_INHERITS_FROM' => 'örököl innen: %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'mentés után a felettes szerepkörtől örököl',
    'LBL_ROLE_DEFAULT' => 'alapértelmezett (maximális kedvezmény, nem hagy jóvá)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Az átalakítás beállításai mentve',
    'JS_PRODUCT_BLOCK_SAVED' => 'A termékblokk beállítása mentve',
    'JS_DISCOUNTS_SAVED' => 'Kedvezménybeállítások mentve',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Adjon meg 0 és 100 közötti százalékot.',
    'JS_ROLE_LIMITS_SAVED' => 'Szerepkör szerinti limitek mentve',
];
