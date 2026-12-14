<?php
/*************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is:  vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 * ********************************************************************************
 *  Language     : Español es_es
 *  Version      : 6.0.0
 *  Created Date : 2013-05-10
 *  Author       : JPL TSolucio, S. L. Joe Bordes
 *  Last change  : 2013-05-10
 *  Author       : JPL TSolucio, S. L. Joe Bordes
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
    'CustomerPortal'               => 'Portal Cliente',
    'LBL_PORTAL_DESCRIPTION'       => 'Configuración Privilegios del Usuario del Portal',
    'LBL_PRIVILEGES'               => 'Privilegios',
    'LBL_DEFAULT_ASSIGNEE'         => 'Por defecto Asignado a',
    'LBL_PORTAL_URL'               => 'Url Portal',
    //Fields
    'LBL_MODULE_NAME'              => 'Nombre Módulo',
    'LBL_ENABLE_MODULE'            => 'Habilitar Módulo',
    'LBL_VIEW_ALL_RECORDS'         => 'Ver Registros entre Cuentas',
    //Messages
    'LBL_PREVILEGES_MESSAGE'       => 'El perfil del usuario seleccionado controlará qué campos aparecen en el Portal de Cliente.',
    'LBL_DEFAULT_ASSIGNEE_MESSAGE' => 'Casos / boletos serán cedidas al cesionario seleccionado por el Grupo default / Usuario desde el Portal del Cliente.',
    'LBL_PORTAL_URL_MESSAGE'       => 'Esta es la URL del Portal, donde tus contactos pueden iniciar sesión para enviar/seguir incidencias, acceder a la base de conocimiento y hacer otras tareas. A los contactos se les enviará los datos de acceso al Portal si se habilita desde la ficha de detalles del contacto.',
    'LBL_DRAG_AND_DROP_MESSAGE'    => 'Arrastra y suelta los módulos para reordenar',
    'LBL_CONTACTS_ENABLE_MESSAGE'  => "Contactos se enviarán los datos de acceso cuando el acceso Portal se habilita desde la página de contacto.",
    'LBL_SUPPORT_NOTIFY_MESSAGE'   => "Apoyo a la renovación del contrato de alerta se notifica en el portal de clientes en función del número de días ingresados.",
    //Portal shortcuts
    'LBL_ADD_DOCUMENT'             => "Agregar documento",
    'LBL_OPEN_TICKETS'             => "Tickets abiertos",
    'LBL_CREATE_TICKET'            => "Crear ticket",
    'LBL_ADD_SHORTCUT'             => "Añadir acceso directo",
    //Charts
    "OpenTicketsByPriority"        => "Los boletos abiertos por prioridad",
    "TicketsClosureTimeByPriority" => "Entradas tiempo de cierre por prioridad",
    "OpenTicketsBySeverity"        => "Los boletos abiertos por gravedad",
    "TicketsClosureTimeBySeverity" => "Entradas tiempo de cierre por gravedad",
    "Announcement"                 => "Anuncio",
    "Activity Stream"              => "Últimas acciones",
    "Fields and privilege"         => "Campos y privilegio",
    //Record visiblity status
    "onlymine"                     => "Sólo %s vinculado a contactar",
    "all"                          => 'Mostrar los registros de %s vinculados al contacto y a la organización',
    "products_or_services"         => 'Mostrar todos los registros de %s',
    "faq"                          => "Mostrar todos publicados %s",
    'LBL_LAYOUT_HEADER'            => 'Portal Menú',
    'LBL_HOME'                     => 'Casa',
    'LBL_DAYS_BEFORE'              => 'Días antes',
    'LBL_HOME_LAYOUT'              => 'Portal Inicio Layout',
    "LBL_RELATED_INFORMATION"      => "Información relacionada",
    "LBL_RECORD_VISIBILITY"        => "registros Visibilidad",
    'LBL_HIDDEN_STATUSES' => 'Ocultar por estado',
    'LBL_HIDDEN_STATUSES_NONE' => 'Se muestran todos los estados',
    'LBL_HIDDEN_STATUSES_INFO' => '%s en los estados seleccionados no se muestran en el portal. Aparecen en cuanto cambia su estado.',
    "LBL_ADD_FIELDS"               => "Añadir campos",
    "LBL_READ_AND_WRITE"           => "Leer y escribir",
    "LBL_READ_ONLY"                => "Solo lectura",
    "LBL_PORTAL_FIELDS_PRIVILEGES" => "Los campos Portal y privilegios",
    "LBL_RECENT"                   => "Reciente",
    "LBL_REC_WIDGET"               => "Record Widget",
    "LBL_CHARTS"                   => "Gráficas",
    "LBL_ANNOUNCEMENT"             => "Anuncio",
    "LBL_SHORTCUTS"                => "Accesos directos",
    "LBL_SHOW"                     => "Visible",
    "History"                      => "Actualizaciones",
    "LBL_RECORD_PERMISSIONS"       => "Permisos de Registros",
    "LBL_CREATE_RECORD"            => "Crear Record",
    "LBL_EDIT_RECORD"              => "Editar registro",

    'LBL_CREATE_CASE'            => 'Crear Caso',
    'LBL_OPEN_CASES'             => 'Los Casos Abiertos',
    'OpenCasesByPriority'        => 'Los casos abiertos por prioridad',
    'CasesClosureTimeByPriority' => 'Casos tiempo de resolución por prioridad',
    'LBL_CONTACT_NOTIFICATION'   => 'Contacto Con El Soporte De Notificación',
    'LBL_VISIBILITY'             => 'La visibilidad',

    'SINGLE_CustomerPortal' => 'Portal de clientes',
    'LBL_PORTAL_UPLOADS' => 'Archivos subidos desde el portal',
    'LBL_PORTAL_UPLOAD_MAX_SIZE' => 'Tamaño máximo de archivo',
    'LBL_PORTAL_UPLOAD_MAX_SIZE_MESSAGE' => 'Tamaño máximo de un archivo que un cliente puede subir en el portal, por ejemplo como adjunto de un comentario. No puede superar el límite del CRM de %s MB.',
    'LBL_PORTAL_UPLOAD_MAX_FILES' => 'Número máximo de archivos a la vez',
    'LBL_PORTAL_UPLOAD_EXTENSIONS' => 'Tipos de archivo permitidos',
    'LBL_PORTAL_UPLOAD_EXTENSIONS_MESSAGE' => 'Extensiones de archivo separadas por comas, por ejemplo pdf, jpg, docx. Los tipos bloqueados en el CRM nunca se permiten.',
    'LBL_PORTAL_PAYMENT_TRANSFER' => 'Pago por transferencia',
    'LBL_PORTAL_PAYMENT_TRANSFER_ENABLED' => 'Pago por transferencia en el portal',
    'LBL_PORTAL_PAYMENT_TRANSFER_MESSAGE' => 'Las facturas pendientes en el portal ofrecen los datos bancarios, el saldo, el símbolo variable y un código QR para aplicaciones bancarias.',
    'LBL_PORTAL_PAYMENT_ACCOUNTS' => 'Cuentas bancarias',
    'LBL_PORTAL_PAYMENT_ACCOUNTS_MESSAGE' => 'Una cuenta por moneda. Las facturas en una moneda sin cuenta no se pueden pagar por transferencia.',
    'LBL_PORTAL_PAYMENT_CURRENCY' => 'Moneda',
    'LBL_PORTAL_PAYMENT_BANK' => 'Banco',
    'LBL_PORTAL_PAYMENT_ADD_ACCOUNT' => 'Añadir cuenta',
    'LBL_PORTAL_PAYMENT_QR_CODES' => 'Códigos QR',
    'LBL_PORTAL_PAYMENT_QR_CODES_MESSAGE' => 'Códigos QR que el portal puede mostrar. EPC QR solo se usa para facturas en euros.',
    'LBL_PORTAL_PAYMENT_COUNTRIES' => 'Código QR por país',
    'LBL_PORTAL_PAYMENT_COUNTRY' => 'País de facturación',
    'LBL_PORTAL_PAYMENT_QR_CODE' => 'Código QR',
    'LBL_PORTAL_PAYMENT_NO_QR' => 'Sin código QR',
    'LBL_PORTAL_PAYMENT_OTHER_COUNTRIES' => 'Otros países',
    'LBL_PORTAL_PAYMENT_ADD_COUNTRY' => 'Añadir país',
    'LBL_PORTAL_PAYMENT_COUNTRIES_MESSAGE' => 'El código QR depende del país de facturación de la factura. Las aplicaciones bancarias suelen leer solo el código QR de su propio país.',
    'LBL_PORTAL_PAYMENT_INVALID_IBAN' => 'El IBAN de la cuenta en %s no es válido.',
    'LBL_PORTAL_CARD_PAYMENT' => 'Pago en línea',
    'LBL_PORTAL_CARD_ENABLED' => 'Pago en línea en el portal (Stripe)',
    'LBL_PORTAL_CARD_MESSAGE' => 'Los clientes pagan las facturas pendientes en línea en la página de pago de Stripe (tarjeta, Apple Pay, Google Pay y los métodos activados en Stripe); un pago confirmado se registra como pago recibido de la factura. Requiere el módulo Pagos recibidos.',
    'LBL_PORTAL_CARD_TEST_MODE' => 'Modo de prueba',
    'LBL_PORTAL_CARD_LIVE_MODE' => 'Modo real',
    'LBL_PORTAL_CARD_SECRET_KEY' => 'Clave secreta de Stripe',
    'LBL_PORTAL_CARD_SECRET_KEY_MESSAGE' => 'Stripe → Developers → API keys. Déjelo vacío para conservar la clave guardada. Una clave de prueba (sk_test_) nunca cobra tarjetas reales.',
    'LBL_PORTAL_CARD_WEBHOOK_SECRET' => 'Secreto de firma del webhook',
    'LBL_PORTAL_CARD_WEBHOOK_MESSAGE' => 'En Stripe → Developers → Webhooks añada la dirección de abajo con los eventos checkout.session.completed, checkout.session.async_payment_succeeded, checkout.session.async_payment_failed, checkout.session.expired, charge.refunded, invoice.paid, invoice.payment_failed, invoice.payment_action_required, customer.subscription.updated, customer.subscription.deleted y pegue aquí su secreto de firma. Déjelo vacío para conservar el secreto guardado.',
    'LBL_PORTAL_CARD_NOTIFY' => 'Notificaciones por correo electrónico',
    'LBL_PORTAL_CARD_NOTIFY_MESSAGE' => 'El propietario de la factura recibe un correo electrónico por cada pago en línea y cada reembolso.',
    'LBL_PORTAL_CARD_RECEIPT' => 'Factura al cliente',
    'LBL_PORTAL_CARD_RECEIPT_MESSAGE' => 'Después de cada pago en línea, también en la renovación de una suscripción, el cliente recibe un correo electrónico con la confirmación del pago y la factura en PDF según la plantilla del portal de clientes.',
    'LBL_PORTAL_CARD_SUBSCRIPTION' => 'Suscripciones con tarjeta',
    'LBL_PORTAL_CARD_SUBSCRIPTION_MESSAGE' => 'Los clientes pueden pagar los pedidos recurrentes (Enable Recurring) con una suscripción con tarjeta: Stripe cobra la tarjeta con la frecuencia del pedido y el CRM emite una factura por cada pago. Los clientes gestionan la tarjeta y cancelan en el portal de clientes de Stripe (Stripe → Settings → Billing → Customer portal).',
    'LBL_PORTAL_CARD_WEBHOOK_URL' => 'Dirección del webhook',
    'LBL_PORTAL_CARD_INVALID_KEY' => 'La clave secreta de Stripe no es válida. Empieza por sk_test_ o sk_live_.',
    'LBL_PORTAL_CARD_INVALID_WEBHOOK_SECRET' => 'El secreto de firma del webhook no es válido. Empieza por whsec_.',
    'LBL_PORTAL_CARD_KEY_REQUIRED' => 'Introduzca la clave secreta de Stripe para activar los pagos en línea.',
    'LBL_PORTAL_ADD_MODULE' => 'Añadir un módulo al portal',
    'LBL_PORTAL_ADD_MODULE_BUTTON' => 'Añadir',
    'LBL_PORTAL_ADD_MODULE_MESSAGE' => 'Aquí se añaden los módulos instalados más tarde. Un módulo nuevo empieza oculto: actívelo, elija sus campos y guarde.',
    'LBL_PORTAL_ADD_MODULE_INVALID' => 'Este módulo no se puede añadir al portal.',
    'LBL_PORTAL_TAB_GENERAL' => 'General',
    'LBL_PORTAL_TAB_MODULES' => 'Menú y módulos',
    'LBL_PORTAL_TAB_PAYMENTS' => 'Pagos',
    'LBL_PORTAL_TAB_FILES' => 'Archivos',
    'LBL_PORTAL_TAB_WARNING' => 'Algo en esta pestaña requiere su atención.',
    'LBL_PORTAL_OPEN' => 'Abrir portal',
    'LBL_PORTAL_USER' => 'Usuario API del portal',
    'LBL_PORTAL_USER_MESSAGE' => 'Todas las solicitudes del portal de clientes se ejecutan como este usuario del CRM, por lo que su perfil limita lo que el portal puede ver y cambiar. Debe ser un usuario activo que no sea administrador.',
    'LBL_PORTAL_USER_NOT_SET' => 'El portal de clientes no funciona hasta que se seleccione un usuario API del portal. Seleccione un usuario o créelo con el botón.',
    'LBL_CREATE_PORTAL_USER' => 'Crear o actualizar el usuario del portal',
    'LBL_PORTAL_PRIVATE_SHARING' => 'Los registros de estos módulos del portal son privados (Configuración → Acceso compartido): %s. El usuario del portal solo ve los registros compartidos con su rol, por lo que debe añadir reglas de uso compartido para el rol Customer Portal API.',
    'LBL_PORTAL_PROFILE_SHARED' => 'El perfil «%s» también lo usan otros usuarios (incluidos los inactivos), por lo que no se actualizó. Modifíquelo en Configuración → Perfiles o asigne otro perfil a los demás usuarios.',
    'LBL_PORTAL_PERMISSION_CONFLICT' => 'La configuración de %s no coincide con la del portal: %s.',
    'LBL_PORTAL_USER_INVALID' => 'Seleccione un usuario activo que no sea administrador.',
    'LBL_PORTAL_USER_NOT_CREATED' => 'No se pudo crear el usuario del portal.',
    'LBL_PORTAL_USER_NAME_TAKEN' => 'El nombre de usuario %s pertenece a un administrador o a un usuario inactivo. Cambie el nombre de ese usuario o seleccione otro usuario del portal.',
    'LBL_PORTAL_PROFILE_DESCRIPTION' => 'Permisos del usuario API del portal de clientes: ver los módulos del portal, crear y editar donde el portal lo permite, nunca eliminar.',
    'LBL_PORTAL_LOGIN_COLLISIONS' => 'Estas direcciones de correo del portal las usan varios contactos con acceso al portal. Estos clientes no pueden iniciar sesión ni restablecer la contraseña hasta que solo un contacto conserve el correo:',
    'LBL_PORTAL_SHOW_HISTORY' => 'Historial de cambios',
    'LBL_PORTAL_SHOW_HISTORY_MESSAGE' => 'Los clientes ven en el detalle del registro quién cambió qué campos visibles y cuándo, incluidos los nombres de los empleados.',
];

$jsLanguageStrings = [
    'JS_PORTAL_MODULE_ADDED' => 'El módulo se añadió al portal.',
    'JS_PORTAL_INFO_SAVED'        => 'Se ha guardado la configuración del Portal',
    "LBL_ADD_DOCUMENT"            => "Agregar documento",
    "LBL_OPEN_TICKETS"            => "Tickets abiertos",
    "LBL_CREATE_TICKET"           => "Crear ticket",
    "JS_SELECT_SHORTCUT"          => "Seleccione un acceso directo",
    "JS_ADD_FIELD"                => "Añadir campos",
    "JS_SHOW"                     => "Visible",
    "JS_HIDE"                     => "Ocultar",
    "JS_NUMBERS"                  => "Acepta número entero único positivo con hasta cuatro dígitos.",
    "JS_MANDATORY_FIELDS_MISSING" => "Los campos que no podían ser saved.Please seleccionar todos los campos obligatorios.",
    'JS_PORTAL_USER_NOT_CREATED' => 'No se pudo crear el usuario del portal.',
];