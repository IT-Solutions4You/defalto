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
    'LBL_DEFAULT_ASSIGNEE_MESSAGE' => 'Esetek / Jegyek lesz rendelve a kiválasztott jogtulajdonos által az alapértelmezett Csoport / Felhasználó a Customer Portal.',
    'LBL_PORTAL_URL_MESSAGE'       => 'This is URL for the Portal where your contacts can login to submit/track tickets, access knowledge base and do more. Contacts will be sent the login details when Portal access is enabled from Contact details page.',
    'LBL_DRAG_AND_DROP_MESSAGE'    => 'Drag and Drop modules to reorder in the Customer Portal',
    "LBL_CONTACTS_ENABLE_MESSAGE"  => "Kapcsolatok küldjük a bejelentkezési adatait, ha Portal-hozzáférés engedélyezve van a kapcsolat részleteit oldalon.",
    "LBL_SUPPORT_NOTIFY_MESSAGE"   => "Támogatási szerződés megújítása figyelmeztető értesítést kap az ügyfél portál alapul napok száma lépett.",
    "LBL_ADD_DOCUMENT"             => "Dokumentum hozzáadása",
    "LBL_OPEN_TICKETS"             => "Nyitott Jegyek",
    "LBL_CREATE_TICKET"            => "Hozzon létre Ticket",
    "LBL_ADD_SHORTCUT"             => "Add Shortcut",
    "OpenTicketsByPriority"        => "Nyílt jegyek prioritás szerint",
    "TicketsClosureTimeByPriority" => "Jegyek zárás ideje, prioritási",
    "OpenTicketsBySeverity"        => "Nyílt jegyek súlyosság",
    "TicketsClosureTimeBySeverity" => "Jegyek zárás ideje súlyosság",
    "Announcement"                 => "Közlemény",
    "Activity Stream"              => "Tevékenységfeededre",
    "Fields and privilege"         => "Mezők és kiváltság",
    "onlymine"                     => "Csak megtekintés %s kapcsolódik a kapcsolatot",
    "all"                          => "Ábrázolni %s kapcsolódik a kapcsolatot és szervezet",
    "products_or_services"         => "Mutasd mindet %s",
    "faq"                          => "Mutasd az összes megjelent %s",
    "LBL_LAYOUT_HEADER"            => "Portal Menu",
    "LBL_HOME"                     => "Otthon",
    "LBL_CONTACT_NOTIFICATION"     => "Kapcsolat Support Notification",
    "LBL_DAYS_BEFORE"              => "Nappal korábban",
    "LBL_HOME_LAYOUT"              => "Portal Otthon Layout",
    "LBL_RELATED_INFORMATION"      => "Kapcsolódó információk",
    "LBL_RECORD_VISIBILITY"        => "Records-re",
    "LBL_ADD_FIELDS"               => "Add Fields",
    "LBL_READ_AND_WRITE"           => "Írni és olvasni",
    "LBL_READ_ONLY"                => "Csak olvasható",
    "LBL_PORTAL_FIELDS_PRIVILEGES" => "Portal mezők és kiváltságok",
    "LBL_RECENT"                   => "Új",
    "LBL_REC_WIDGET"               => "Record Widget",
    "LBL_CHARTS"                   => "Táblázatok",
    "LBL_ANNOUNCEMENT"             => "Közlemény",
    "LBL_SHORTCUTS"                => "Parancsikonok",
    "LBL_SHOW"                     => "Látható",
    "History"                      => "Frissítés",
    "LBL_RECORD_PERMISSIONS"       => "Rekord Engedélyek",
    "LBL_CREATE_RECORD"            => "Rekord létrehozása",
    "LBL_EDIT_RECORD"              => "A rekord szerkesztése",

    'LBL_CREATE_CASE'            => 'Hozzon Létre Esetben',
    'LBL_OPEN_CASES'             => 'Nyitva Esetekben',
    'OpenCasesByPriority'        => 'Nyitva esetekben a prioritás',
    'CasesClosureTimeByPriority' => 'Esetek megoldásának idejét prioritási',
    'LBL_VISIBILITY'             => 'Láthatóság',
    'SINGLE_CustomerPortal' => 'Ügyfélportál',
    'LBL_PORTAL_UPLOADS' => 'A portálról feltöltött fájlok',
    'LBL_PORTAL_UPLOAD_MAX_SIZE' => 'Maximális fájlméret',
    'LBL_PORTAL_UPLOAD_MAX_SIZE_MESSAGE' => 'Egy fájl legnagyobb mérete, amelyet az ügyfél a portálon feltölthet, például megjegyzés mellékleteként. Nem haladhatja meg a CRM %s MB-os korlátját.',
    'LBL_PORTAL_UPLOAD_MAX_FILES' => 'Egyszerre feltölthető fájlok maximális száma',
    'LBL_PORTAL_UPLOAD_EXTENSIONS' => 'Engedélyezett fájltípusok',
    'LBL_PORTAL_UPLOAD_EXTENSIONS_MESSAGE' => 'Fájlkiterjesztések vesszővel elválasztva, például pdf, jpg, docx. A CRM-ben tiltott típusok soha nem engedélyezettek.',
    'LBL_PORTAL_USER' => 'A portál API-felhasználója',
    'LBL_PORTAL_USER_MESSAGE' => 'Az ügyfélportál minden kérése ezzel a CRM-felhasználóval fut, így a profilja korlátozza, mit láthat és módosíthat a portál. Aktív, nem rendszergazda felhasználónak kell lennie.',
    'LBL_PORTAL_USER_NOT_SET' => 'Az ügyfélportál addig nem működik, amíg nincs kiválasztva a portál API-felhasználója. Válasszon felhasználót, vagy hozza létre a gombbal.',
    'LBL_CREATE_PORTAL_USER' => 'Portálfelhasználó létrehozása vagy frissítése',
    'LBL_PORTAL_PRIVATE_SHARING' => 'Ezeknek a portálmoduloknak a rekordjai privátak (Beállítások → Megosztási hozzáférés): %s. A portálfelhasználó csak a szerepkörével megosztott rekordokat látja, ezért adjon hozzá megosztási szabályokat a Customer Portal API szerepkörhöz.',
    'LBL_PORTAL_PROFILE_SHARED' => 'A(z) „%s” profilt más felhasználók is használják (inaktívak is), ezért nem frissült. Módosítsa a Beállítások → Profilok menüben, vagy adjon a többi felhasználónak másik profilt.',
    'LBL_PORTAL_PERMISSION_CONFLICT' => 'A(z) %s beállításai eltérnek a portálétól: %s.',
    'LBL_PORTAL_USER_INVALID' => 'Válasszon aktív, nem rendszergazda felhasználót.',
    'LBL_PORTAL_USER_NOT_CREATED' => 'A portálfelhasználót nem sikerült létrehozni.',
    'LBL_PORTAL_USER_NAME_TAKEN' => 'A(z) %s felhasználónév rendszergazdáé vagy inaktív felhasználóé. Nevezze át ezt a felhasználót, vagy válasszon másik portálfelhasználót.',
    'LBL_PORTAL_PROFILE_DESCRIPTION' => 'Az ügyfélportál API-felhasználójának jogai: a portál moduljainak megtekintése, létrehozás és szerkesztés, ahol a portál engedi, törlés soha.',
];
$jsLanguageStrings = [
    'JS_PORTAL_INFO_SAVED'        => 'Customer Portal mentett beállítások.',
    "LBL_ADD_DOCUMENT"            => "Dokumentum hozzáadása",
    "LBL_OPEN_TICKETS"            => "Nyitott Jegyek",
    "LBL_CREATE_TICKET"           => "Hozzon létre Ticket",
    "JS_SELECT_SHORTCUT"          => "Válassza ki a parancsikont",
    "JS_ADD_FIELD"                => "Mezőket",
    "JS_SHOW"                     => "Látható",
    "JS_HIDE"                     => "Elrejt",
    "JS_NUMBERS"                  => "Elfogadjuk, csak pozitív egész szám max négy számjegy.",
    "JS_MANDATORY_FIELDS_MISSING" => "Fields nem lehet saved.Please jelölje ki az összes kötelező mezőt.",
    'JS_PORTAL_USER_NOT_CREATED' => 'A portálfelhasználót nem sikerült létrehozni.',
];