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
    'LBL_CONVERSIONS' => 'Conversii',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Setați cum se copiază articolele la crearea unui document dintr-un alt document. Acțiunea poate fi ascunsă. Fereastra modală permite utilizatorului să verifice articolele și câmpurile indicate ale noului document înainte de creare.',
    'LBL_CONVERSION' => 'Conversie',
    'LBL_CONVERSION_USE_MODAL' => 'Verificare în fereastra modală',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Câmpuri de articol editabile',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Câmpurile noului document',
    'LBL_NO_CONVERSIONS' => 'Nu există conversii înregistrate.',
    'LBL_CONVERSION_MAPPING' => 'Maparea câmpurilor',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Editare',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Maparea câmpurilor: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Câmpurile cu același nume se copiază automat. Adăugați un rând pentru a copia alt câmp sau alegeți „Nu se copiază” pentru a lăsa câmpul gol în noul document.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'În %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Din %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Adaugă mapare',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Nu se copiază',
    'LBL_PRODUCT_BLOCK' => 'Bloc de produse',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Tip de bloc de produse',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Bloc de produse standard',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Articolele se adaugă și se editează în vizualizarea de detalii a înregistrării, cu toate câmpurile articolului, reduceri, taxe și liste de prețuri.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Bloc de produse simplificat',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Articolele se adaugă și se editează în vizualizarea de editare a înregistrării. Se afișează doar denumirea articolului, cantitatea, unitatea, prețul și totalul, iar vizualizarea de detalii este numai pentru citire.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Blocul de produse simplificat are coloane fixe, deci câmpurile articolelor nu pot fi modificate cât timp este activ. Treceți la blocul de produse standard pentru a le modifica.',
    'LBL_DISCOUNTS' => 'Reduceri',
    'LBL_DISCOUNT_FIELDS' => 'Câmpurile matricei',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Rânduri – câmpul produsului',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Rânduri – câmpul serviciului',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Coloane – câmpul contului',
    'LBL_DISCOUNT_NO_FIELD' => 'Neutilizat',
    'LBL_DISCOUNT_MODULES' => 'Documente cu reduceri automate',
    'LBL_DISCOUNT_MATRIX' => 'Matricea reducerilor',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'În fiecare celulă:',
    'LBL_DISCOUNT_AUTO' => '% automat',
    'LBL_DISCOUNT_MAX' => '% max.',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Articol \\ Cont',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Altele / implicit',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Implicit',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'implicit',
    'LBL_DISCOUNT_SKIP_ROW' => 'Nu se aplică',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Fără reducere automată și fără verificarea limitei pentru articolele acestui rând',
    'LBL_DISCOUNT_SECTION_OFF' => 'Niciun câmp selectat, reducerile automate nu se folosesc pentru această secțiune.',
    'LBL_DISCOUNT_HELP' => 'Rândurile și coloanele sunt valorile listelor de selecție alese. Un produs, serviciu sau cont cu valoare goală sau fără rând ori coloană proprie folosește rândul sau coloana implicită. O celulă goală înseamnă 0 %. % max. este deocamdată doar salvat, va fi folosit de aprobarea reducerilor. Reducerile sunt propuse doar pentru articole noi și produse schimbate, documentele salvate nu se modifică.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Setări de reducere nevalide.',
    'LBL_DISCOUNT_DOCUMENT' => 'Document',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Stări blocate',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Documentul nu are un câmp de stare.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'Într-o stare blocată reducerile automate ale articolelor existente nu sunt recalculate: documentul nu are butonul Recalculează reducerile automate, iar schimbarea clientului nu oferă recalcularea. Articolele noi primesc în continuare reducerea automată.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Setările conversiei au fost salvate',
    'JS_PRODUCT_BLOCK_SAVED' => 'Setarea blocului de produse a fost salvată',
    'JS_DISCOUNTS_SAVED' => 'Setările reducerilor au fost salvate',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Introduceți un procent între 0 și 100.',
    'JS_DISCOUNT_MAX_LOWER' => 'Reducerea maximă nu poate fi mai mică decât reducerea automată.',
];
