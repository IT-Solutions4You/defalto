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
    'LBL_DISCOUNT_MODULES' => 'Documente cu reduceri automate',
    'LBL_DISCOUNT_HELP' => 'Procentele se definesc în înregistrările modulelor Reduceri și Excepții de reducere, care se atribuie conturilor. Reducerile automate sunt propuse pentru articole noi și produse modificate; documentele salvate se schimbă doar după o recalculare.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Setări de reducere nevalide.',
    'LBL_DISCOUNT_DOCUMENT' => 'Document',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Stări blocate',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Documentul nu are un câmp de stare.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'Într-o stare blocată reducerile automate ale articolelor existente nu sunt recalculate: documentul nu are butonul Recalculează reducerile automate, iar schimbarea clientului nu oferă recalcularea. Articolele noi primesc în continuare reducerea automată.',
    'LBL_ROLE_LIMITS' => 'Limite pe roluri',
    'LBL_ROLE_LIMITS_HELP' => 'Limită proprie: reducerea pe care un utilizator al rolului o acordă fără aprobare. Aprobă până la: reducerea pe care un utilizator al rolului o aprobă pentru utilizatorii rolurilor inferioare. O cerere merge la cel mai apropiat rol superior al solicitantului care aprobă toate pozițiile peste limită și are un utilizator activ; dacă nu există, decid aprobatorii regulii de aprobare. Un rol fără setări proprii le moștenește de la rolul superior.',
    'LBL_ROLE' => 'Rol',
    'LBL_ROLE_OWN_LIMIT' => 'Limită proprie',
    'LBL_ROLE_APPROVE_LIMIT' => 'Aprobă până la',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Setare',
    'LBL_ROLE_OWN_NONE' => 'Doar reducere automată',
    'LBL_ROLE_OWN_MATRIX' => 'Reducere maximă',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Reducere maximă +',
    'LBL_ROLE_APPROVE_NO' => 'Nu aprobă',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Reducere maximă +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Fără limită',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'p.p.',
    'LBL_ROLE_OWN_SETTINGS' => 'Setare proprie',
    'LBL_ROLE_RESET' => 'Moștenește de la rolul superior',
    'LBL_ROLE_INHERITS_FROM' => 'moștenește de la %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'după salvare moștenește de la rolul superior',
    'LBL_ROLE_DEFAULT' => 'implicit (reducere maximă, nu aprobă)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Setările conversiei au fost salvate',
    'JS_PRODUCT_BLOCK_SAVED' => 'Setarea blocului de produse a fost salvată',
    'JS_DISCOUNTS_SAVED' => 'Setările reducerilor au fost salvate',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Introduceți un procent între 0 și 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Limitele pe roluri au fost salvate',
];
