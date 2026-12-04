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
    'CustomerPortal'               => 'Customer Portal',
    'LBL_PORTAL_DESCRIPTION'       => 'Setup Privileges of Portal User',
    'LBL_PRIVILEGES'               => 'Privileges',
    'LBL_DEFAULT_ASSIGNEE'         => 'Default Assignee',
    'LBL_PORTAL_URL'               => 'Portal Url',
    'LBL_MODULE_NAME'              => 'Module Name',
    'LBL_ENABLE_MODULE'            => 'Enable Module',
    'LBL_VIEW_ALL_RECORDS'         => 'See Records across Organization',
    'LBL_PREVILEGES_MESSAGE'       => 'This User\'s privileges will be applied to the Portal User.',
    'LBL_DEFAULT_ASSIGNEE_MESSAGE' => 'Cases / Tickets zullen aan de geselecteerde Gevolmachtigde worden toegekend door de standaard Groep / gebruiker van de Customer Portal.',
    'LBL_PORTAL_URL_MESSAGE'       => 'This is URL for the Portal where your contacts can login to submit/track tickets, access knowledge base and do more. Contacts will be sent the login details when Portal access is enabled from Contact details page.',
    'LBL_DRAG_AND_DROP_MESSAGE'    => 'Drag and Drop modules to reorder in the Customer Portal',
    "LBL_CONTACTS_ENABLE_MESSAGE"  => "Contacten zal de login-gegevens worden verzonden wanneer Portal toegang is ingeschakeld uit Contactgegevens pagina.",
    "LBL_SUPPORT_NOTIFY_MESSAGE"   => "Ondersteuning contractverlenging waarschuwing wordt gemeld op de customer portal op basis van het aantal ingevoerde dagen.",
    "LBL_ADD_DOCUMENT"             => "Document toevoegen",
    "LBL_OPEN_TICKETS"             => "Open Kaarten",
    "LBL_CREATE_TICKET"            => "Ticket aanmaken",
    "LBL_ADD_SHORTCUT"             => "Sneltoets toevoegen",
    "OpenTicketsByPriority"        => "Open kaarten op prioriteit",
    "TicketsClosureTimeByPriority" => "Tickets sluiting tijd op prioriteit",
    "OpenTicketsBySeverity"        => "Open kaarten door ernst",
    "TicketsClosureTimeBySeverity" => "Tickets sluiting tijd door ernst",
    "Announcement"                 => "Aankondiging",
    "Activity Stream"              => "Activity Stream-",
    "Fields and privilege"         => "Velden en privilege",
    "onlymine"                     => "Alleen %s gekoppeld aan contact",
    "all"                          => "Toon %s gekoppeld aan contact en organisatie",
    "products_or_services"         => "Toon alles %s",
    "faq"                          => "Toon alle gepubliceerde %s",
    "LBL_LAYOUT_HEADER"            => "Portaal Menu",
    "LBL_HOME"                     => "Huis",
    "LBL_CONTACT_NOTIFICATION"     => "Contact opnemen met ondersteuning Notification",
    "LBL_DAYS_BEFORE"              => "Dagen vóór",
    "LBL_HOME_LAYOUT"              => "Portal Startpagina Layout",
    "LBL_RELATED_INFORMATION"      => "Gerelateerde informatie",
    "LBL_RECORD_VISIBILITY"        => "Records Zichtbaarheid",
    "LBL_ADD_FIELDS"               => "Velden toevoegen",
    "LBL_READ_AND_WRITE"           => "Lezen en schrijven",
    "LBL_READ_ONLY"                => "Alleen lezen",
    "LBL_PORTAL_FIELDS_PRIVILEGES" => "Portal Velden en privileges",
    "LBL_RECENT"                   => "Recent",
    "LBL_REC_WIDGET"               => "Record Widget",
    "LBL_CHARTS"                   => "Grafieken",
    "LBL_ANNOUNCEMENT"             => "Aankondiging",
    "LBL_SHORTCUTS"                => "Snelkoppelingen",
    "LBL_SHOW"                     => "Zichtbaar",
    "History"                      => "Moderniseren",
    "LBL_VISIBILITY"               => "zichtbaarheid",
    "LBL_RECORD_PERMISSIONS"       => "Record Machtigingen",
    "LBL_CREATE_RECORD"            => "Maak Record",
    "LBL_EDIT_RECORD"              => "Bewerken Record",

    'LBL_CREATE_CASE'            => 'Maak Geval',
    'LBL_OPEN_CASES'             => 'Open Gevallen',
    'OpenCasesByPriority'        => 'Open gevallen door prioriteit',
    'CasesClosureTimeByPriority' => 'Gevallen resolutie tijd met prioriteit',
    'SINGLE_CustomerPortal' => 'Klantenportaal',
    'LBL_PORTAL_UPLOADS' => 'Bestanden geüpload vanuit het portaal',
    'LBL_PORTAL_UPLOAD_MAX_SIZE' => 'Maximale bestandsgrootte',
    'LBL_PORTAL_UPLOAD_MAX_SIZE_MESSAGE' => 'Grootste omvang van één bestand dat een klant in het portaal kan uploaden, bijvoorbeeld als bijlage bij een opmerking. Mag de CRM-limiet van %s MB niet overschrijden.',
    'LBL_PORTAL_UPLOAD_MAX_FILES' => 'Maximaal aantal bestanden tegelijk',
    'LBL_PORTAL_UPLOAD_EXTENSIONS' => 'Toegestane bestandstypen',
    'LBL_PORTAL_UPLOAD_EXTENSIONS_MESSAGE' => 'Bestandsextensies gescheiden door komma\'s, bijvoorbeeld pdf, jpg, docx. Typen die in het CRM zijn geblokkeerd, zijn nooit toegestaan.',
    'LBL_PORTAL_USER' => 'API-gebruiker van het portaal',
    'LBL_PORTAL_USER_MESSAGE' => 'Alle verzoeken van het klantenportaal worden uitgevoerd als deze CRM-gebruiker, dus zijn profiel beperkt wat het portaal mag zien en wijzigen. Het moet een actieve gebruiker zijn die geen beheerder is.',
    'LBL_PORTAL_USER_NOT_SET' => 'Het klantenportaal werkt pas als er een API-gebruiker van het portaal is geselecteerd. Selecteer een gebruiker of maak er een aan met de knop.',
    'LBL_CREATE_PORTAL_USER' => 'Portaalgebruiker aanmaken of bijwerken',
    'LBL_PORTAL_PRIVATE_SHARING' => 'Records van deze portaalmodules zijn privé (Instellingen → Deeltoegang): %s. De portaalgebruiker ziet alleen records die met zijn rol worden gedeeld; voeg daarom deelregels toe voor de rol Customer Portal API.',
    'LBL_PORTAL_PROFILE_SHARED' => 'Het profiel "%s" wordt ook door andere gebruikers gebruikt (ook inactieve), daarom is het niet bijgewerkt. Wijzig het in Instellingen → Profielen of geef de andere gebruikers een ander profiel.',
    'LBL_PORTAL_PERMISSION_CONFLICT' => 'De instellingen van %s komen niet overeen met het portaal: %s.',
    'LBL_PORTAL_USER_INVALID' => 'Selecteer een actieve gebruiker die geen beheerder is.',
    'LBL_PORTAL_USER_NOT_CREATED' => 'De portaalgebruiker kon niet worden aangemaakt.',
    'LBL_PORTAL_USER_NAME_TAKEN' => 'De gebruikersnaam %s hoort bij een beheerder of een inactieve gebruiker. Hernoem die gebruiker of selecteer een andere portaalgebruiker.',
    'LBL_PORTAL_PROFILE_DESCRIPTION' => 'Rechten van de API-gebruiker van het klantenportaal: portaalmodules bekijken, aanmaken en bewerken waar het portaal dat toestaat, nooit verwijderen.',
];
$jsLanguageStrings = [
    'JS_PORTAL_INFO_SAVED'        => 'Customer Portal instellingen opgeslagen.',
    "LBL_ADD_DOCUMENT"            => "Document toevoegen",
    "LBL_OPEN_TICKETS"            => "Open Kaarten",
    "LBL_CREATE_TICKET"           => "Ticket aanmaken",
    "JS_SELECT_SHORTCUT"          => "Selecteer een snelkoppeling",
    "JS_ADD_FIELD"                => "Velden toe te voegen",
    "JS_SHOW"                     => "Zichtbaar",
    "JS_HIDE"                     => "Verbergen",
    "JS_NUMBERS"                  => "Accepteren alleen positief geheel getal met upto vier cijfers.",
    "JS_MANDATORY_FIELDS_MISSING" => "Velden kon niet saved.Please alle verplichte velden selecteren.",
    'JS_PORTAL_USER_NOT_CREATED' => 'De portaalgebruiker kon niet worden aangemaakt.',
];