<?php
/************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is:  vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 ************************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'CustomerPortal'               => 'Portale Clienti',
    'LBL_PORTAL_DESCRIPTION'       => 'Imposta Privilegi al portale per utente',
    'LBL_PRIVILEGES'               => 'Privilegi',
    'LBL_DEFAULT_ASSIGNEE'         => 'Assegnatario standard',
    'LBL_PORTAL_URL'               => 'Url Portale',
    'LBL_MODULE_NAME'              => 'Nome Modulo',
    'LBL_ENABLE_MODULE'            => 'Attiva Modulo',
    'LBL_VIEW_ALL_RECORDS'         => 'Mostrare i record attraverso l\'azienda',
    'LBL_PREVILEGES_MESSAGE'       => 'I privilegi di questo utente saranno applicati all\'utente del portale',
    'LBL_DEFAULT_ASSIGNEE_MESSAGE' => 'Casi / Ticket saranno ceduto al titolare scelto dal Gruppo  default / utente default dal Portale clienti.',
    'LBL_PORTAL_URL_MESSAGE'       => 'Questo è l\'Url per il Portale dove i tuoi contatti possono loggarsi e inviare e controllare i Ticket, avere accesso alla documentazione  e altro ancora. I contatti riceveranno i dettagli per il login quando l\'accesso al portale sarà attivo dalla pagina dettagli dei contatti.',
    'LBL_DRAG_AND_DROP_MESSAGE'    => 'Trascina e rilascia i moduli da riordinare nel portale clienti',
    "LBL_CONTACTS_ENABLE_MESSAGE"  => "Contatti saranno inviati i dati di accesso quando l'accesso Portal è attivato dalla pagina dei dettagli di contatto.",
    "LBL_SUPPORT_NOTIFY_MESSAGE"   => "L\'avviso di rinnovo del supporto è notificato sul portale clienti in base  al numero di giorni immessi.",
    "LBL_ADD_DOCUMENT"             => "Aggiungi documento",
    "LBL_OPEN_TICKETS"             => "Ticket aperti",
    "LBL_CREATE_TICKET"            => "Crea Ticket",
    "LBL_ADD_SHORTCUT"             => "Aggiungi Scorciatoia",
    "OpenTicketsByPriority"        => "Ticket aperti per priorità",
    "TicketsClosureTimeByPriority" => "Tempo di chiusura dei Ticket per priorità",
    "OpenTicketsBySeverity"        => "Ticket aperti per gravità",
    "TicketsClosureTimeBySeverity" => "tempo di chiusura dei Ticket per gravità",
    "Announcement"                 => "Annuncio",
    "Activity Stream"              => "Flusso di attività",
    "Fields and privilege"         => "Campi e privilegi",
    "onlymine"                     => "Mostra solo %s legato ai contattati",
    "all"                          => "Visualizza %s collegati direttamente al contatto e Azienda",
    "products_or_services"         => "Mostra tutto %s",
    "faq"                          => "Mostra tutti pubblicato %s",
    "LBL_LAYOUT_HEADER"            => "Portal Navbar",
    "LBL_HOME"                     => "Casa",
    "LBL_CONTACT_NOTIFICATION"     => "Contattare il supporto di notifica",
    "LBL_DAYS_BEFORE"              => "Giorni prima",
    "LBL_HOME_LAYOUT"              => "Aspetto della home del portale",
    "LBL_RELATED_INFORMATION"      => "Informazioni correlate",
    "LBL_RECORD_VISIBILITY"        => "Visibilità dei Record",
    "LBL_ADD_FIELDS"               => "Aggiungi campi",
    "LBL_READ_AND_WRITE"           => "Leggere e scrivere",
    "LBL_READ_ONLY"                => "Solo lettura",
    "LBL_PORTAL_FIELDS_PRIVILEGES" => "Campi e privilegi del portale",
    "LBL_RECENT"                   => "Recente",
    "LBL_REC_WIDGET"               => "Record Widget",
    "LBL_CHARTS"                   => "Grafici",
    "LBL_ANNOUNCEMENT"             => "Annuncio",
    "LBL_SHORTCUTS"                => "Scorciatoie",
    "LBL_SHOW"                     => "Visibile",
    "History"                      => "Aggiornamenti",
    "LBL_VISIBILITY"               => "visibilità",
    "LBL_RECORD_PERMISSIONS"       => "Permessi Record",
    "LBL_CREATE_RECORD"            => "Creare Record",
    "LBL_EDIT_RECORD"              => "Modifica record",

    'LBL_CREATE_CASE'            => 'Creare Il Caso',
    'LBL_OPEN_CASES'             => 'Casi Aperti',
    'OpenCasesByPriority'        => 'Casi aperti in base alla priorità',
    'CasesClosureTimeByPriority' => 'I casi il tempo di risoluzione per priorità',
    'SINGLE_CustomerPortal' => 'Portale clienti',
    'LBL_PORTAL_UPLOADS' => 'File caricati dal portale',
    'LBL_PORTAL_UPLOAD_MAX_SIZE' => 'Dimensione massima del file',
    'LBL_PORTAL_UPLOAD_MAX_SIZE_MESSAGE' => 'Dimensione massima di un file che un cliente può caricare nel portale, ad esempio come allegato di un commento. Non può superare il limite del CRM di %s MB.',
    'LBL_PORTAL_UPLOAD_MAX_FILES' => 'Numero massimo di file alla volta',
    'LBL_PORTAL_UPLOAD_EXTENSIONS' => 'Tipi di file consentiti',
    'LBL_PORTAL_UPLOAD_EXTENSIONS_MESSAGE' => 'Estensioni dei file separate da virgole, ad esempio pdf, jpg, docx. I tipi bloccati nel CRM non sono mai consentiti.',
    'LBL_PORTAL_USER' => 'Utente API del portale',
    'LBL_PORTAL_USER_MESSAGE' => 'Tutte le richieste del portale clienti vengono eseguite come questo utente del CRM, quindi il suo profilo limita ciò che il portale può vedere e modificare. Deve essere un utente attivo che non sia amministratore.',
    'LBL_PORTAL_USER_NOT_SET' => 'Il portale clienti non funziona finché non viene selezionato un utente API del portale. Seleziona un utente o crealo con il pulsante.',
    'LBL_CREATE_PORTAL_USER' => 'Crea o aggiorna l’utente del portale',
    'LBL_PORTAL_PRIVATE_SHARING' => 'I record di questi moduli del portale sono privati (Impostazioni → Accesso condiviso): %s. L’utente del portale vede solo i record condivisi con il suo ruolo, quindi aggiungi regole di condivisione per il ruolo Customer Portal API.',
    'LBL_PORTAL_PROFILE_SHARED' => 'Il profilo «%s» è usato anche da altri utenti (anche inattivi), quindi non è stato aggiornato. Modificalo in Impostazioni → Profili oppure assegna agli altri utenti un altro profilo.',
    'LBL_PORTAL_PERMISSION_CONFLICT' => 'Le impostazioni di %s non corrispondono al portale: %s.',
    'LBL_PORTAL_USER_INVALID' => 'Seleziona un utente attivo che non sia amministratore.',
    'LBL_PORTAL_USER_NOT_CREATED' => 'Impossibile creare l\'utente del portale.',
    'LBL_PORTAL_USER_NAME_TAKEN' => 'Il nome utente %s appartiene a un amministratore o a un utente inattivo. Rinomina quell\'utente o seleziona un altro utente del portale.',
    'LBL_PORTAL_PROFILE_DESCRIPTION' => 'Permessi dell\'utente API del portale clienti: visualizzare i moduli del portale, creare e modificare dove il portale lo consente, mai eliminare.',
];
$jsLanguageStrings = [
    'JS_PORTAL_INFO_SAVED'        => 'Impostazioni del portale clienti salvate.',
    "LBL_ADD_DOCUMENT"            => "Aggiungi documento",
    "LBL_OPEN_TICKETS"            => "Ticket aperti",
    "LBL_CREATE_TICKET"           => "Crea Ticket",
    "JS_SELECT_SHORTCUT"          => "Selezionare un collegamento",
    "JS_ADD_FIELD"                => "Aggiungere campi",
    "JS_SHOW"                     => "Visibile",
    "JS_HIDE"                     => "Nascondere",
    "JS_NUMBERS"                  => "Accetta solo numero intero positivo con fino a quattro cifre.",
    "JS_MANDATORY_FIELDS_MISSING" => "I campi non possono essere salvati. Selezionare tutti i campi obbligatori.",
    'JS_PORTAL_USER_NOT_CREATED' => 'Impossibile creare l\'utente del portale.',
];