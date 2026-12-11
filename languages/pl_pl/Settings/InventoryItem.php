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
    'LBL_DISCOUNT_FIELDS' => 'Pola macierzy',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Wiersze – pole produktu',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Wiersze – pole usługi',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Kolumny – pole firmy',
    'LBL_DISCOUNT_NO_FIELD' => 'Nieużywane',
    'LBL_DISCOUNT_MODULES' => 'Dokumenty z automatycznymi rabatami',
    'LBL_DISCOUNT_MATRIX' => 'Macierz rabatów',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'W każdej komórce:',
    'LBL_DISCOUNT_AUTO' => 'automatyczny %',
    'LBL_DISCOUNT_MAX' => 'maks. %',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Pozycja \\ Firma',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Inne / domyślny',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Domyślna',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'domyślny',
    'LBL_DISCOUNT_SKIP_ROW' => 'Nie stosuj',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Brak automatycznego rabatu i kontroli limitu dla pozycji tego wiersza',
    'LBL_DISCOUNT_SECTION_OFF' => 'Nie wybrano pola, automatyczne rabaty nie są używane w tej sekcji.',
    'LBL_DISCOUNT_HELP' => 'Wiersze i kolumny to wartości wybranych list wyboru. Produkt, usługa lub firma z pustą wartością lub wartością bez własnego wiersza lub kolumny używa domyślnego wiersza lub kolumny. Pusta komórka oznacza 0 %. Maks. % jest na razie tylko zapisywany, użyje go zatwierdzanie rabatów. Rabaty są proponowane tylko dla nowych pozycji i zmienionych produktów, zapisane dokumenty nie są zmieniane.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Nieprawidłowe ustawienia rabatów.',
    'LBL_DISCOUNT_DOCUMENT' => 'Dokument',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Zablokowane statusy',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Dokument nie ma pola statusu.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'W zablokowanym statusie rabaty automatyczne istniejących pozycji nie są przeliczane: dokument nie ma przycisku Przelicz rabaty automatyczne, a zmiana klienta nie proponuje przeliczenia. Nowe pozycje nadal otrzymują rabat automatyczny.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Ustawienia konwersji zapisane',
    'JS_PRODUCT_BLOCK_SAVED' => 'Ustawienie bloku produktów zostało zapisane',
    'JS_DISCOUNTS_SAVED' => 'Ustawienia rabatów zapisane',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Wprowadź wartość procentową od 0 do 100.',
    'JS_DISCOUNT_MAX_LOWER' => 'Rabat maksymalny nie może być niższy niż rabat automatyczny.',
];
