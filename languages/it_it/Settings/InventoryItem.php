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
    'LBL_CONVERSIONS' => 'Conversioni',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Imposta come vengono copiati gli articoli quando un documento viene creato da un altro documento. L\'azione può essere nascosta. La finestra modale consente all\'utente di verificare gli articoli e i campi indicati del nuovo documento prima di crearlo.',
    'LBL_CONVERSION' => 'Conversione',
    'LBL_CONVERSION_USE_MODAL' => 'Verifica nella finestra modale',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Campi articolo modificabili',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Campi del nuovo documento',
    'LBL_NO_CONVERSIONS' => 'Nessuna conversione registrata.',
    'LBL_CONVERSION_MAPPING' => 'Mappatura dei campi',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Modifica',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Mappatura dei campi: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'I campi con lo stesso nome vengono copiati automaticamente. Aggiungi una riga per copiare un altro campo oppure scegli "Non copiato" per lasciare il campo vuoto nel nuovo documento.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'A %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Da %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Aggiungi mappatura',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Non copiato',
    'LBL_PRODUCT_BLOCK' => 'Blocco prodotti',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Tipo di blocco prodotti',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Blocco prodotti standard',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Gli articoli vengono aggiunti e modificati nella vista dettaglio del record, con tutti i campi dell\'articolo, sconti, imposte e listini.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Blocco prodotti semplificato',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Gli articoli vengono aggiunti e modificati nella vista di modifica del record. Vengono mostrati solo nome articolo, quantità, unità, prezzo e totale; la vista dettaglio è di sola lettura.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Il blocco prodotti semplificato ha colonne fisse, quindi i campi degli articoli non possono essere modificati finché è attivo. Passare al blocco prodotti standard per modificarli.',
    'LBL_DISCOUNTS' => 'Sconti',
    'LBL_DISCOUNT_MODULES' => 'Documenti con sconti automatici',
    'LBL_DISCOUNT_HELP' => 'Le percentuali sono definite nei record dei moduli Sconti ed Eccezioni sugli sconti, assegnati alle aziende. Gli sconti automatici vengono proposti per i nuovi articoli e i prodotti modificati; i documenti salvati cambiano solo dopo un ricalcolo.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Impostazioni sconti non valide.',
    'LBL_DISCOUNT_DOCUMENT' => 'Documento',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Stati bloccati',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Il documento non ha un campo di stato.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'In uno stato bloccato gli sconti automatici degli articoli esistenti non vengono ricalcolati: il documento non ha il pulsante Ricalcola sconti automatici e un cambio di cliente non propone il ricalcolo. I nuovi articoli ricevono comunque lo sconto automatico.',
    'LBL_ROLE_LIMITS' => 'Limiti per ruolo',
    'LBL_ROLE_LIMITS_HELP' => 'Limite proprio: lo sconto che un utente del ruolo concede senza approvazione. Approva fino a: lo sconto che un utente del ruolo approva per gli utenti dei ruoli inferiori. Una richiesta va al ruolo superiore più vicino del richiedente che approva tutte le righe oltre il limite e ha un utente attivo; se non ce n\'è, decidono gli approvatori della regola di approvazione. Un ruolo senza impostazioni proprie le eredita dal ruolo superiore.',
    'LBL_ROLE' => 'Ruolo',
    'LBL_ROLE_OWN_LIMIT' => 'Limite proprio',
    'LBL_ROLE_APPROVE_LIMIT' => 'Approva fino a',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Impostazione',
    'LBL_ROLE_OWN_NONE' => 'Solo sconto automatico',
    'LBL_ROLE_OWN_MATRIX' => 'Sconto massimo',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Sconto massimo +',
    'LBL_ROLE_APPROVE_NO' => 'Non approva',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Sconto massimo +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Senza limite',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'p.p.',
    'LBL_ROLE_OWN_SETTINGS' => 'Impostazione propria',
    'LBL_ROLE_RESET' => 'Eredita dal ruolo superiore',
    'LBL_ROLE_INHERITS_FROM' => 'eredita da %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'eredita dal ruolo superiore dopo il salvataggio',
    'LBL_ROLE_DEFAULT' => 'predefinito (sconto massimo, non approva)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Impostazioni di conversione salvate',
    'JS_PRODUCT_BLOCK_SAVED' => 'Impostazione del blocco prodotti salvata',
    'JS_DISCOUNTS_SAVED' => 'Impostazioni sconti salvate',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Inserire una percentuale tra 0 e 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Limiti per ruolo salvati',
];
