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
    'CustomerPortal'               => 'Portal de clientes',
    'LBL_PORTAL_DESCRIPTION'       => 'Establece los privilegios de configuración del Portal de usuarios',
    'LBL_PRIVILEGES'               => 'Privilegios',
    'LBL_DEFAULT_ASSIGNEE'         => 'Asignado por defecto',
    'LBL_PORTAL_URL'               => 'Portal Url',
    'LBL_MODULE_NAME'              => 'Nombre del módulo',
    'LBL_ENABLE_MODULE'            => 'Habilitar módulo',
    'LBL_VIEW_ALL_RECORDS'         => 'Ver todos los registros en Cueta',
    'LBL_PREVILEGES_MESSAGE'       => 'Los privilegios de este usuario se aplicarán al Portal de usuario.',
    'LBL_DEFAULT_ASSIGNEE_MESSAGE' => 'Los casos o tickets serán asignados al Usuario seleccionado por el Grupo/Usuario por defecto desde el Portal de clientes.',
    'LBL_PORTAL_URL_MESSAGE'       => 'Esta es la URL para el Portal donde sus contactos pueden entrar para levantar/rastrear casos o tickets, acceder a la base de knowledge base de conocimiento y más. Los detalles de acceso se le enviarán a los Contactos una vez que el acceso al Portal se active desde la página de detalles del Contacto.',
    'LBL_DRAG_AND_DROP_MESSAGE'    => 'Módulos de Arrastrar y Soltar para ser reordenados en el Portal de clientes',
    "LBL_CONTACTS_ENABLE_MESSAGE"  => "Se le enviarán los detalles de acceso a los Contactos cuando el acceso al Portal sea habilitado en  la página de los detalles del Contacto.",
    "LBL_SUPPORT_NOTIFY_MESSAGE"   => "La alerta para renovar el contrato de soporte se activa en el Portal de clientes según el número de días que se hayan ingresado.",
    "LBL_ADD_DOCUMENT"             => "Agregar documento",
    "LBL_OPEN_TICKETS"             => "Casos abiertos",
    "LBL_CREATE_TICKET"            => "Crear caso",
    "LBL_ADD_SHORTCUT"             => "Añadir acceso directo",
    "OpenTicketsByPriority"        => "Casos abiertos por prioridad",
    "TicketsClosureTimeByPriority" => "Tiempo de cierre de casos por prioridad",
    "OpenTicketsBySeverity"        => "Casos abiertos según su gravedad",
    "TicketsClosureTimeBySeverity" => "Tiempo de cierre de casos según su gravedad",
    "Announcement"                 => "Anuncio",
    "Activity Stream"              => "Flujo de actividad",
    "Fields and privilege"         => "Campos y privilegio",
    "onlymine"                     => "Mostrar solamente %s relacionado con el Contacto",
    "all"                          => "Mostrar % s relacionados con el Contacto y la Organización",
    "products_or_services"         => "Mostrar todo %s",
    "faq"                          => "Mostrar todos %s publicados",
    "LBL_LAYOUT_HEADER"            => "Menú del Portal",
    "LBL_HOME"                     => "Home",
    "LBL_CONTACT_NOTIFICATION"     => "Notificación del soporte del Contacto",
    "LBL_DAYS_BEFORE"              => "Días antes",
    "LBL_HOME_LAYOUT"              => "Diseño del punot inicial (Home) del Portal",
    "LBL_RELATED_INFORMATION"      => "Información relacionada",
    "LBL_RECORD_VISIBILITY"        => "Visibilidad de los registros",
    "LBL_ADD_FIELDS"               => "Añadir campos",
    "LBL_READ_AND_WRITE"           => "Leer y escribir",
    "LBL_READ_ONLY"                => "Solo lectura",
    "LBL_PORTAL_FIELDS_PRIVILEGES" => "Campos y privilegios del Portal",
    "LBL_RECENT"                   => "Reciente",
    "LBL_REC_WIDGET"               => "Widget de registro",
    "LBL_CHARTS"                   => "Gráficas",
    "LBL_ANNOUNCEMENT"             => "Anuncio",
    "LBL_SHORTCUTS"                => "Accesos directos",
    "LBL_SHOW"                     => "Visible",
    "History"                      => "Actualizaciones",
    "LBL_VISIBILITY"               => "Visibilidad",
    "LBL_RECORD_PERMISSIONS"       => "Permisos de registros",
    "LBL_CREATE_RECORD"            => "Crear registro",
    "LBL_EDIT_RECORD"              => "Editar registro",

    'LBL_CREATE_CASE'            => 'Crear Caso',
    'LBL_OPEN_CASES'             => 'Casos abiertos',
    'OpenCasesByPriority'        => 'Casos abiertos por prioridad',
    'CasesClosureTimeByPriority' => 'Tiempo de solución de Casos por prioridad',
    'LBL_PORTAL_UPLOADS' => 'Archivos subidos desde el portal',
    'LBL_PORTAL_UPLOAD_MAX_SIZE' => 'Tamaño máximo de archivo',
    'LBL_PORTAL_UPLOAD_MAX_SIZE_MESSAGE' => 'Tamaño máximo de un archivo que un cliente puede subir en el portal, por ejemplo como adjunto de un comentario. No puede superar el límite del CRM de %s MB.',
    'LBL_PORTAL_UPLOAD_MAX_FILES' => 'Número máximo de archivos a la vez',
    'LBL_PORTAL_UPLOAD_EXTENSIONS' => 'Tipos de archivo permitidos',
    'LBL_PORTAL_UPLOAD_EXTENSIONS_MESSAGE' => 'Extensiones de archivo separadas por comas, por ejemplo pdf, jpg, docx. Los tipos bloqueados en el CRM nunca se permiten.',
];
$jsLanguageStrings = [
    'JS_PORTAL_INFO_SAVED'        => 'Configuración del Portal de clientes guardada.',
    "LBL_ADD_DOCUMENT"            => "Agregar documento",
    "LBL_OPEN_TICKETS"            => "Casos abiertos",
    "LBL_CREATE_TICKET"           => "Crear Caso",
    "JS_SELECT_SHORTCUT"          => "Seleccione un acceso directo",
    "JS_ADD_FIELD"                => "Añadir campos",
    "JS_SHOW"                     => "Mostrar",
    "JS_HIDE"                     => "Ocultar",
    "JS_NUMBERS"                  => "Solo acepta un número entero positivo con hasta cuatro dígitos.",
    'JS_MANDATORY_FIELDS_MISSING' => "Los campos no se pudieron guardar. Por favor seleccione todos los campos obligatorios."
];