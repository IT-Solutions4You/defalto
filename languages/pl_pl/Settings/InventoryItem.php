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
    'LBL_CONVERSIONS' => 'Konwersje',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Ustaw, jak kopiowane są pozycje podczas tworzenia dokumentu z innego dokumentu. Akcję można ukryć. Okno modalne pozwala użytkownikowi przed utworzeniem sprawdzić pozycje i wskazane pola nowego dokumentu.',
    'LBL_CONVERSION' => 'Konwersja',
    'LBL_CONVERSION_USE_MODAL' => 'Sprawdzenie w oknie modalnym',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Edytowalne pola pozycji',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Pola nowego dokumentu',
    'LBL_NO_CONVERSIONS' => 'Nie zarejestrowano żadnych konwersji.',
    'LBL_CONVERSION_MAPPING' => 'Mapowanie pól',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Edytuj',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Mapowanie pól: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Pola o tej samej nazwie są kopiowane automatycznie. Dodaj wiersz, aby skopiować inne pole, lub wybierz „Nie kopiuj”, aby pole w nowym dokumencie pozostało puste.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Do %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Z %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Dodaj mapowanie',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Nie kopiuj',
    'LBL_PRODUCT_BLOCK' => 'Blok produktów',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Typ bloku produktów',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Standardowy blok produktów',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Pozycje są dodawane i edytowane w widoku szczegółów rekordu, ze wszystkimi polami pozycji, rabatami, podatkami i cennikami.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Uproszczony blok produktów',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Pozycje są dodawane i edytowane w widoku edycji rekordu. Wyświetlane są tylko nazwa pozycji, ilość, jednostka, cena i suma, a widok szczegółów jest tylko do odczytu.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Uproszczony blok produktów ma stałe kolumny, dlatego pól pozycji nie można zmieniać, dopóki jest włączony. Aby je zmienić, przełącz na standardowy blok produktów.',
    'LBL_DISCOUNTS' => 'Rabaty',
    'LBL_DISCOUNT_MODULES' => 'Dokumenty z automatycznymi rabatami',
    'LBL_DISCOUNT_HELP' => 'Wartości procentowe definiuje się w rekordach modułów Rabaty i Wyjątki rabatowe, przypisywanych kontrahentom. Rabaty automatyczne są proponowane dla nowych pozycji i zmienionych produktów; zapisane dokumenty zmieniają się dopiero po przeliczeniu.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Nieprawidłowe ustawienia rabatów.',
    'LBL_DISCOUNT_DOCUMENT' => 'Dokument',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Zablokowane statusy',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Dokument nie ma pola statusu.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'W zablokowanym statusie rabaty automatyczne istniejących pozycji nie są przeliczane: dokument nie ma przycisku Przelicz rabaty automatyczne, a zmiana klienta nie proponuje przeliczenia. Nowe pozycje nadal otrzymują rabat automatyczny.',
    'LBL_ROLE_LIMITS' => 'Limity według ról',
    'LBL_ROLE_LIMITS_HELP' => 'Własny limit: rabat, który użytkownik roli udziela bez zatwierdzenia. Zatwierdza do: rabat, który użytkownik roli zatwierdza użytkownikom ról podrzędnych. Wniosek trafia do najbliższej nadrzędnej roli wnioskodawcy, która zatwierdza wszystkie pozycje powyżej limitu i ma aktywnego użytkownika; jeśli takiej nie ma, decydują zatwierdzający reguły zatwierdzania. Rola bez własnych ustawień dziedziczy je z roli nadrzędnej.',
    'LBL_ROLE' => 'Rola',
    'LBL_ROLE_OWN_LIMIT' => 'Własny limit',
    'LBL_ROLE_APPROVE_LIMIT' => 'Zatwierdza do',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Ustawienie',
    'LBL_ROLE_OWN_NONE' => 'Tylko rabat automatyczny',
    'LBL_ROLE_OWN_MATRIX' => 'Maksymalny rabat',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Maksymalny rabat +',
    'LBL_ROLE_APPROVE_NO' => 'Nie zatwierdza',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Maksymalny rabat +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Bez limitu',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'p.p.',
    'LBL_ROLE_OWN_SETTINGS' => 'Własne ustawienie',
    'LBL_ROLE_RESET' => 'Dziedzicz z roli nadrzędnej',
    'LBL_ROLE_INHERITS_FROM' => 'dziedziczy z %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'po zapisaniu dziedziczy z roli nadrzędnej',
    'LBL_ROLE_DEFAULT' => 'domyślne (maksymalny rabat, nie zatwierdza)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Ustawienia konwersji zapisane',
    'JS_PRODUCT_BLOCK_SAVED' => 'Ustawienie bloku produktów zostało zapisane',
    'JS_DISCOUNTS_SAVED' => 'Ustawienia rabatów zapisane',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Wprowadź wartość procentową od 0 do 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Limity według ról zapisane',
];
