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
    'LBL_DISCOUNT_FIELDS' => 'Campi della matrice',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Righe – campo del prodotto',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Righe – campo del servizio',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Colonne – campo dell\'azienda',
    'LBL_DISCOUNT_NO_FIELD' => 'Non usato',
    'LBL_DISCOUNT_MODULES' => 'Documenti con sconti automatici',
    'LBL_DISCOUNT_MATRIX' => 'Matrice sconti',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'In ogni cella:',
    'LBL_DISCOUNT_AUTO' => '% automatico',
    'LBL_DISCOUNT_MAX' => '% max.',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Articolo \\ Azienda',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Altro / predefinito',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Predefinito',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'predefinito',
    'LBL_DISCOUNT_SKIP_ROW' => 'Non applicare',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Nessuno sconto automatico né controllo del limite per gli articoli di questa riga',
    'LBL_DISCOUNT_SECTION_OFF' => 'Nessun campo selezionato, gli sconti automatici non sono usati per questa sezione.',
    'LBL_DISCOUNT_HELP' => 'Righe e colonne sono i valori delle picklist selezionate. Un prodotto, servizio o azienda con valore vuoto o senza riga o colonna propria usa la riga o colonna predefinita. Una cella vuota significa 0 %. La % max. per ora viene solo salvata, sarà usata dall\'approvazione degli sconti. Gli sconti vengono proposti solo per nuovi articoli e prodotti modificati, i documenti salvati non vengono modificati.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Impostazioni sconti non valide.',
    'LBL_DISCOUNT_DOCUMENT' => 'Documento',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Stati bloccati',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Il documento non ha un campo di stato.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'In uno stato bloccato gli sconti automatici degli articoli esistenti non vengono ricalcolati: il documento non ha il pulsante Ricalcola sconti automatici e un cambio di cliente non propone il ricalcolo. I nuovi articoli ricevono comunque lo sconto automatico.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Impostazioni di conversione salvate',
    'JS_PRODUCT_BLOCK_SAVED' => 'Impostazione del blocco prodotti salvata',
    'JS_DISCOUNTS_SAVED' => 'Impostazioni sconti salvate',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Inserire una percentuale tra 0 e 100.',
    'JS_DISCOUNT_MAX_LOWER' => 'Lo sconto massimo non può essere inferiore allo sconto automatico.',
];
