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
    //Messages
    'LBL_PREVILEGES_MESSAGE'       => "This User's privileges will be applied to the Portal User.",
    'LBL_DEFAULT_ASSIGNEE_MESSAGE' => 'Cases/Tickets will be Assigned to the selected Assignee by the default Group/User from the Customer Portal.',
    'LBL_PORTAL_URL_MESSAGE'       => 'This is URL for the Portal where your contacts can login to submit/track tickets, access knowledge base and do more.',
    'LBL_CONTACTS_ENABLE_MESSAGE'  => 'Contacts will be sent the login details when Portal access is enabled from Contact details page.',
    'LBL_SUPPORT_NOTIFY_MESSAGE'   => 'Support contract renewal alert is notified on the customer portal based on the number of days entered.',
    'LBL_DRAG_AND_DROP_MESSAGE'    => 'Drag and Drop modules to reorder in the Customer Portal',
    //Portal shortcuts
    'LBL_ADD_DOCUMENT'             => 'Add Document',
    'LBL_OPEN_TICKETS'             => 'Open Tickets',
    'LBL_CREATE_TICKET'            => 'Create Ticket',
    'LBL_ADD_SHORTCUT'             => 'Add Shortcut',
    //Charts
    'OpenTicketsByPriority'        => 'Open tickets by priority',
    'TicketsClosureTimeByPriority' => 'Tickets closure time by priority',
    'OpenTicketsBySeverity'        => 'Open tickets by severity',
    'TicketsClosureTimeBySeverity' => 'Tickets closure time by severity',

    'Announcement'         => 'Announcement',
    'Activity Stream'      => 'Activity Stream',
    'Fields and privilege' => 'Fields and privilege',

    //Record visiblity status

    'onlymine'                     => 'Show only  %s  linked to contact',
    'all'                          => 'Show %s linked to contact and organization',
    "products_or_services"         => "Show all %s",
    "faq"                          => "Show all published %s",
    'LBL_LAYOUT_HEADER'            => 'Portal Menu',
    'LBL_HOME'                     => 'Home',
    'LBL_DAYS_BEFORE'              => 'Days before',
    'LBL_HOME_LAYOUT'              => 'Portal Home Layout',
    'LBL_RELATED_INFORMATION'      => 'Related Information',
    'LBL_RECORD_VISIBILITY'        => 'Records Visibility',
    'LBL_ADD_FIELDS'               => 'Add Fields',
    'LBL_READ_AND_WRITE'           => 'Read and write',
    'LBL_READ_ONLY'                => 'Read only',
    'LBL_PORTAL_FIELDS_PRIVILEGES' => 'Portal Fields And Privileges',
    'LBL_RECENT'                   => 'Recent',
    'LBL_REC_WIDGET'               => 'Record Widget',
    'LBL_CHARTS'                   => 'Charts',
    'LBL_ANNOUNCEMENT'             => 'Announcement',
    'LBL_SHORTCUTS'                => 'Shortcuts',
    'LBL_SHOW'                     => 'Visible',
    "History"                      => "Updates",
    "LBL_VISIBILITY"               => "Visibility",
    'LBL_RECORD_PERMISSIONS'       => 'Record Permissions',
    'LBL_CREATE_RECORD'            => 'Create Record',
    'LBL_EDIT_RECORD'              => 'Edit Record',

    'LBL_CREATE_CASE'            => 'Create Case',
    'LBL_OPEN_CASES'             => 'Open Cases',
    'OpenCasesByPriority'        => 'Open cases by priority',
    'CasesClosureTimeByPriority' => 'Cases resolution time by priority',
    'LBL_CONTACT_NOTIFICATION'   => 'Contact Support Notification',
    'LBL_EDIT_RECORD'            => 'Edit Record',

    'SINGLE_CustomerPortal' => 'Customer Portal',
    'LBL_PORTAL_UPLOADS' => 'Files uploaded from the portal',
    'LBL_PORTAL_UPLOAD_MAX_SIZE' => 'Maximum file size',
    'LBL_PORTAL_UPLOAD_MAX_SIZE_MESSAGE' => 'Largest size of one file a customer can upload in the portal, for example as a comment attachment. It cannot exceed the CRM limit of %s MB.',
    'LBL_PORTAL_UPLOAD_MAX_FILES' => 'Maximum number of files at once',
    'LBL_PORTAL_UPLOAD_EXTENSIONS' => 'Allowed file types',
    'LBL_PORTAL_UPLOAD_EXTENSIONS_MESSAGE' => 'File extensions separated by commas, for example pdf, jpg, docx. Types blocked in the CRM are never allowed.',
    'LBL_PORTAL_USER' => 'Portal API user',
    'LBL_PORTAL_USER_MESSAGE' => 'Every request of the customer portal runs as this CRM user, so its profile limits what the portal may see and change. It must be an active user who is not an administrator.',
    'LBL_PORTAL_USER_NOT_SET' => 'The customer portal does not work until a portal API user is selected. Select a user or create one with the button.',
    'LBL_CREATE_PORTAL_USER' => 'Create or update portal user',
    'LBL_PORTAL_PRIVATE_SHARING' => 'Records of these portal modules are private (Settings → Sharing Access): %s. The portal user sees only records shared with its role, so add sharing rules for the role Customer Portal API.',
    'LBL_PORTAL_PROFILE_SHARED' => 'The profile "%s" is also used by other users (including inactive ones), so it was not updated. Change it in Settings → Profiles, or give the other users another profile.',
    'LBL_PORTAL_PERMISSION_CONFLICT' => 'The settings for %s do not match the portal: %s.',
    'LBL_PORTAL_USER_INVALID' => 'Select an active user who is not an administrator.',
    'LBL_PORTAL_USER_NOT_CREATED' => 'The portal user could not be created.',
    'LBL_PORTAL_USER_NAME_TAKEN' => 'The user name %s belongs to an administrator or an inactive user. Rename that user or select another portal user.',
    'LBL_PORTAL_PROFILE_DESCRIPTION' => 'Rights of the customer portal API user: view the portal modules, create and edit where the portal allows it, never delete.',
];

$jsLanguageStrings = [
    'JS_PORTAL_INFO_SAVED'        => 'Customer Portal settings saved',
    'LBL_ADD_DOCUMENT'            => 'Add Document',
    'LBL_OPEN_TICKETS'            => 'Open Tickets',
    'LBL_CREATE_TICKET'           => 'Create Ticket',
    'JS_SELECT_SHORTCUT'          => 'Select a shortcut',
    'JS_ADD_FIELD'                => 'Add fields',
    'JS_SHOW'                     => 'Visible',
    'JS_HIDE'                     => 'Hide',
    'JS_NUMBERS'                  => "Accepts only positive whole number with upto four digits.",
    'JS_MANDATORY_FIELDS_MISSING' => 'Fields could not be saved.Please select all mandatory fields.',
    'JS_PORTAL_USER_NOT_CREATED' => 'The portal user could not be created.',
];