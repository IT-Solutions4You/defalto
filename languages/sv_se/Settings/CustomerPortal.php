<?php
/*************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *************************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'CustomerPortal'         => 'Kundportal',
    'LBL_PORTAL_DESCRIPTION' => 'Konfigurera privilegier för Portalanvändare',

    'LBL_PRIVILEGES'               => 'Privilegier',
    'LBL_DEFAULT_ASSIGNEE'         => 'Förvald Förvärvare',
    'LBL_PORTAL_URL'               => 'Portal Url',

    //Fields
    'LBL_MODULE_NAME'              => 'Modulname',
    'LBL_ENABLE_MODULE'            => 'Aktivera Modul',
    'LBL_VIEW_ALL_RECORDS'         => 'Se Poster i hela organisationen',

    //Messages
    'LBL_PREVILEGES_MESSAGE'       => "Denna roll privilegier ska tillämpas till Portal Användare.",
    'LBL_DEFAULT_ASSIGNEE_MESSAGE' => 'Cases / Biljetter kommer att tilldelas till den valda innehavare av default / Användare från kundportalen.',
    'LBL_PORTAL_URL_MESSAGE'       => 'Detta är URL till portalen där dina kontakter kan logga in för att lämna / spåra händelse, bas tillgång kunskaper och göra mer. Kontakter kommer att skickas inloggningsuppgifterna när Portal åtkomst har aktiverats från Kontaktuppgiftersidan.',
    'LBL_DRAG_AND_DROP_MESSAGE'    => 'Dra och släpp-moduler för att sortera i kundportalen',
    "LBL_CONTACTS_ENABLE_MESSAGE"  => "Kontakter kommer att skickas inloggningsuppgifterna när Portal åtkomst aktiveras från Kontaktuppgifter sidan.",
    "LBL_SUPPORT_NOTIFY_MESSAGE"   => "Stöd kontraktet förnyas varning meddelas på kundportal baserad på antal dagar inmatade.",
    "LBL_ADD_DOCUMENT"             => "Lägg till dokument",
    "LBL_OPEN_TICKETS"             => "Open Biljetter",
    "LBL_CREATE_TICKET"            => "Skapa Biljett",
    "LBL_ADD_SHORTCUT"             => "Lägg genväg",
    "OpenTicketsByPriority"        => "Öppna biljetter efter prioritet",
    "TicketsClosureTimeByPriority" => "Biljetter stängning tid efter prioritet",
    "OpenTicketsBySeverity"        => "Öppna biljetter genom svårighetsgrad",
    "TicketsClosureTimeBySeverity" => "Biljetter stängning tid genom svårighetsgrad",
    "Announcement"                 => "Meddelande",
    "Activity Stream"              => "Aktivitet Stream",
    "Fields and privilege"         => "Fält och privilegium",
    "onlymine"                     => "Visa bara %s kopplat till kontakt",
    "all"                          => 'Visa %s som är kopplade till kontakten och organisationen',
    "products_or_services"         => "Visa alla %s",
    "faq"                          => "Visa alla publicerade %s",
    "LBL_LAYOUT_HEADER"            => "Portal Meny",
    "LBL_HOME"                     => "Hem",
    "LBL_CONTACT_NOTIFICATION"     => "Kontakta Support Anmälan",
    "LBL_DAYS_BEFORE"              => "Dagar innan",
    "LBL_HOME_LAYOUT"              => "Portal Hem Layout",
    "LBL_RELATED_INFORMATION"      => "Relaterad information",
    "LBL_RECORD_VISIBILITY"        => "Records Sikt",
    "LBL_ADD_FIELDS"               => "Lägg Fält",
    "LBL_READ_AND_WRITE"           => "Läs och skriv",
    "LBL_READ_ONLY"                => "Läs bara",
    "LBL_PORTAL_FIELDS_PRIVILEGES" => "Portal Fields och privilegier",
    "LBL_RECENT"                   => "Senaste",
    "LBL_REC_WIDGET"               => "Record widget",
    "LBL_CHARTS"                   => "Topplista",
    "LBL_ANNOUNCEMENT"             => "Meddelande",
    "LBL_SHORTCUTS"                => "Genvägar",
    "LBL_SHOW"                     => "Synlig",
    "History"                      => "Uppdatera",
    "LBL_VISIBILITY"               => "Sikt",
    "LBL_RECORD_PERMISSIONS"       => "Spela Behörigheter",
    "LBL_CREATE_RECORD"            => "Skapa Spela",
    "LBL_EDIT_RECORD"              => "Redigera Spela",

    'LBL_CREATE_CASE'            => 'Skapa Ärende',
    'LBL_OPEN_CASES'             => 'Öppna Kundcase',
    'OpenCasesByPriority'        => 'Öppna ärenden med prioritet',
    'CasesClosureTimeByPriority' => 'Fall resolution tid efter prioritet',
    'SINGLE_CustomerPortal' => 'Kundportal',
    'LBL_PORTAL_UPLOADS' => 'Filer uppladdade från portalen',
    'LBL_PORTAL_UPLOAD_MAX_SIZE' => 'Största filstorlek',
    'LBL_PORTAL_UPLOAD_MAX_SIZE_MESSAGE' => 'Största storlek på en fil som en kund kan ladda upp i portalen, till exempel som bilaga till en kommentar. Den kan inte överstiga CRM-gränsen på %s MB.',
    'LBL_PORTAL_UPLOAD_MAX_FILES' => 'Högsta antal filer åt gången',
    'LBL_PORTAL_UPLOAD_EXTENSIONS' => 'Tillåtna filtyper',
    'LBL_PORTAL_UPLOAD_EXTENSIONS_MESSAGE' => 'Filändelser separerade med kommatecken, till exempel pdf, jpg, docx. Typer som är blockerade i CRM tillåts aldrig.',
    'LBL_PORTAL_USER' => 'Portalens API-användare',
    'LBL_PORTAL_USER_MESSAGE' => 'Alla förfrågningar från kundportalen körs som denna CRM-användare, så dess profil begränsar vad portalen får se och ändra. Det måste vara en aktiv användare som inte är administratör.',
    'LBL_PORTAL_USER_NOT_SET' => 'Kundportalen fungerar inte förrän en API-användare för portalen har valts. Välj en användare eller skapa en med knappen.',
    'LBL_CREATE_PORTAL_USER' => 'Skapa eller uppdatera portalanvändaren',
    'LBL_PORTAL_PRIVATE_SHARING' => 'Poster i dessa portalmoduler är privata (Inställningar → Delningsåtkomst): %s. Portalanvändaren ser bara poster som delas med dess roll, så lägg till delningsregler för rollen Customer Portal API.',
    'LBL_PORTAL_PROFILE_SHARED' => 'Profilen "%s" används även av andra användare (även inaktiva), därför uppdaterades den inte. Ändra den under Inställningar → Profiler eller ge de andra användarna en annan profil.',
    'LBL_PORTAL_PERMISSION_CONFLICT' => 'Inställningarna för %s stämmer inte med portalens: %s.',
    'LBL_PORTAL_USER_INVALID' => 'Välj en aktiv användare som inte är administratör.',
    'LBL_PORTAL_USER_NOT_CREATED' => 'Portalanvändaren kunde inte skapas.',
    'LBL_PORTAL_USER_NAME_TAKEN' => 'Användarnamnet %s tillhör en administratör eller en inaktiv användare. Byt namn på den användaren eller välj en annan portalanvändare.',
    'LBL_PORTAL_PROFILE_DESCRIPTION' => 'Behörigheter för kundportalens API-användare: visa portalens moduler, skapa och redigera där portalen tillåter det, aldrig ta bort.',
];

$jsLanguageStrings = [
    'JS_PORTAL_INFO_SAVED'        => 'Kundportalsinställningar sparade',
    "LBL_ADD_DOCUMENT"            => "Lägg till dokument",
    "LBL_OPEN_TICKETS"            => "Open Biljetter",
    "LBL_CREATE_TICKET"           => "Skapa Biljett",
    "JS_SELECT_SHORTCUT"          => "Välj en genväg",
    "JS_ADD_FIELD"                => "Lägg till fält",
    "JS_SHOW"                     => "Synlig",
    "JS_HIDE"                     => "Göm",
    "JS_NUMBERS"                  => "Acceptera bara positiva heltal med upp till fyra siffror.",
    "JS_MANDATORY_FIELDS_MISSING" => "Fält kunde inte vara saved.Please välja alla obligatoriska fält.",
    'JS_PORTAL_USER_NOT_CREATED' => 'Portalanvändaren kunde inte skapas.',
];