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
    'Approvals' => 'Aprobări',
    'LBL_APPROVALS' => 'Aprobări',
    'LBL_APPROVALS_DESCRIPTION' => 'Aprobarea ofertelor, comenzilor și facturilor înainte de trimitere',
    'LBL_APPROVALS_INTRO' => 'Setați pentru fiecare modul ce documente necesită aprobare, cine le aprobă și ce nu este disponibil până la aprobare.',
    'LBL_MODULE' => 'Modul',
    'LBL_STATUS' => 'Stare',
    'LBL_ACTIVE' => 'Activ',
    'LBL_INACTIVE' => 'Inactiv',
    'LBL_EDIT' => 'Editare',
    'LBL_SAVE' => 'Salvare',
    'LBL_CANCEL' => 'Anulare',
    'LBL_HOW_IT_WORKS' => 'Cum funcționează',
    'LBL_HOW_IT_WORKS_1' => 'Utilizatorul pregătește documentul; cât timp nu este aprobat, acțiunile selectate pentru „Neaprobat” (de exemplu PDF, e-mail, crearea unei comenzi) nu sunt disponibile.',
    'LBL_HOW_IT_WORKS_2' => 'Când documentul trece într-o stare care declanșează aprobarea, se execută verificarea. Dacă se încadrează în regulă, documentul este aprobat automat.',
    'LBL_HOW_IT_WORKS_3' => 'În caz contrar, se creează o cerere de aprobare, iar aprobatorii primesc un e-mail. Aceștia o aprobă sau o resping cu butonul din detaliul documentului.',
    'LBL_HOW_IT_WORKS_4' => 'O modificare a articolelor, prețurilor, monedei sau partenerului după aprobare o anulează, iar documentul este verificat din nou.',
    'LBL_SECTION_BASIC' => 'Setări de bază',
    'LBL_RULE_ACTIVE' => 'Aprobările sunt active pentru acest modul',
    'LBL_VALID_FROM' => 'Se aplică înregistrărilor create începând cu',
    'LBL_VALID_FROM_INFO' => 'Înregistrările mai vechi nu sunt verificate, astfel încât documentele deja trimise funcționează în continuare.',
    'LBL_APPROVERS' => 'Aprobatori',
    'LBL_APPROVERS_INFO' => 'Oricare dintre utilizatorii selectați poate aproba. Administratorii aprobă doar dacă sunt selectați.',
    'LBL_NOTIFY' => 'Trimite e-mailuri despre cereri și decizii',
    'LBL_SECTION_STATUS' => 'Valori de stare',
    'LBL_SECTION_STATUS_INFO' => 'Aprobarea urmează starea înregistrării. O înregistrare într-o stare care necesită aprobare și fără o aprobare validă este verificată la salvare.',
    'LBL_STATUS_FIELD' => 'Câmp de stare',
    'LBL_TRIGGER_VALUES' => 'Starea care declanșează aprobarea',
    'LBL_TRIGGER_VALUES_INFO' => 'O înregistrare aprobată automat în această stare trece în starea de după aprobare.',
    'LBL_REQUIRED_VALUES' => 'Alte stări care necesită aprobare',
    'LBL_REQUIRED_VALUES_INFO' => 'De exemplu „Trimisă”, „Acceptată”. Acoperă copiile, importurile și schimbările directe de stare. Starea de declanșare, cea de așteptare și cea de după aprobare se adaugă automat.',
    'LBL_PENDING_VALUE' => 'Starea în așteptare',
    'LBL_PENDING_VALUE_INFO' => 'Se setează la crearea unei cereri.',
    'LBL_APPROVED_VALUE' => 'Starea după aprobare',
    'LBL_APPROVED_VALUE_INFO' => 'Se setează când cererea este aprobată.',
    'LBL_REJECTED_VALUE' => 'Starea după respingere',
    'LBL_REJECTED_VALUE_INFO' => 'Se setează când cererea este respinsă sau retrasă; înregistrarea revine în pregătire. Obligatoriu.',
    'LBL_KEEP_STATUS' => 'Păstrează starea',
    'LBL_SECTION_CHECK' => 'Când este necesară aprobarea',
    'LBL_CHECK' => 'Verificare',
    'LBL_CHECK_INFO' => 'Dacă aprobarea nu este necesară, înregistrarea este aprobată automat.',
    'LBL_CHECK_ALWAYS' => 'Întotdeauna',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Reducere articol peste limită',
    'LBL_ITEM_DISCOUNT_INFO' => 'Reducerea unui articol se compară cu prețul de listă al produsului; include un preț unitar redus și reducerea totală.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'Limita unui articol este reducerea maximă (% max.) a celulei sale din matricea de reduceri; o excepție sau o promoție cu o reducere mai mare o crește. Un articol fără maxim și fără excepție nu este verificat, iar documentele modulelor fără reduceri automate nu sunt verificate deloc.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Setați limitele în matricea de reduceri',
    'LBL_ZERO_PRICE_INFO' => 'Produsele fără preț de listă (preț la cerere) nu sunt verificate niciodată.',
    'LBL_SECTION_RESTRICTIONS' => 'Indisponibil în fazele de aprobare',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Acțiunile bifate nu sunt disponibile nimănui (inclusiv administratorilor) în fază. Restricțiile sunt afișate în detaliul înregistrării.',
    'LBL_ACTION' => 'Acțiune',
    'LBL_ERROR_STATUS_FIELD' => 'Selectați câmpul de stare.',
    'LBL_ERROR_REJECTED_VALUE' => 'Selectați starea după respingere; aceasta nu trebuie să necesite aprobare.',
    'LBL_INITIAL_VALUE' => 'Starea înregistrărilor noi și a copiilor',
    'LBL_INITIAL_VALUE_INFO' => 'O înregistrare nouă și o copie încep în această stare; la creare nu se oferă și nu se salvează altă stare.',
    'LBL_ANY_STATUS' => 'Orice stare',
    'LBL_CONVERT_VALUES' => 'Crearea altui document doar în starea',
    'LBL_CONVERT_VALUES_INFO' => 'O înregistrare aprobată poate fi convertită în alt document (de ex. o comandă) doar în aceste stări. Gol = imediat după aprobare.',
    'LBL_SYSTEM_VALUES_INFO' => 'Starea de așteptare și starea după aprobare sunt setate de procesul de aprobare; utilizatorii nu le pot alege. Stările care necesită aprobare pot fi setate doar când documentul are produse.',
    'LBL_ERROR_INITIAL_VALUE' => 'Starea înregistrărilor noi nu trebuie să necesite aprobare.',
    'LBL_ERROR_APPROVERS' => 'Selectați cel puțin un aprobator.',
];

$jsLanguageStrings = [];
