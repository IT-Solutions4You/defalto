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
    'LBL_CONVERSIONS' => 'Conversiones',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Defina cómo se copian los artículos al crear un documento a partir de otro. La acción se puede ocultar. La ventana modal permite al usuario revisar los artículos y los campos indicados del nuevo documento antes de crearlo.',
    'LBL_CONVERSION' => 'Conversión',
    'LBL_CONVERSION_USE_MODAL' => 'Revisar en ventana modal',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Campos de artículo editables',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Campos del nuevo documento',
    'LBL_NO_CONVERSIONS' => 'No hay conversiones registradas.',
    'LBL_CONVERSION_MAPPING' => 'Asignación de campos',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Editar',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Asignación de campos: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Los campos con el mismo nombre se copian automáticamente. Añada una fila para copiar otro campo o elija "No se copia" para dejar el campo vacío en el nuevo documento.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Hacia %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Desde %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Añadir asignación',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'No se copia',
    'LBL_PRODUCT_BLOCK' => 'Bloque de productos',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Tipo de bloque de productos',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Bloque de productos estándar',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Los artículos se añaden y editan en la vista de detalle del registro, con todos los campos del artículo, descuentos, impuestos y listas de precios.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Bloque de productos simplificado',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Los artículos se añaden y editan en la vista de edición del registro. Solo se muestran el nombre del artículo, la cantidad, la unidad, el precio y el total; la vista de detalle es de solo lectura.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'El bloque de productos simplificado tiene columnas fijas, por lo que los campos de los artículos no se pueden cambiar mientras esté activo. Cambie al bloque de productos estándar para modificarlos.',
    'LBL_DISCOUNTS' => 'Descuentos',
    'LBL_DISCOUNT_MODULES' => 'Documentos con descuentos automáticos',
    'LBL_DISCOUNT_HELP' => 'Los porcentajes se definen en los registros de los módulos Descuentos y Excepciones de descuento, que se asignan a las cuentas. Los descuentos automáticos se proponen para líneas nuevas y productos cambiados; los documentos guardados solo cambian después de recalcularlos.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Configuración de descuentos no válida.',
    'LBL_DISCOUNT_DOCUMENT' => 'Documento',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Estados bloqueados',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'El documento no tiene campo de estado.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'En un estado bloqueado no se recalculan los descuentos automáticos de los artículos existentes: el documento no tiene el botón Recalcular descuentos automáticos y un cambio de cuenta no ofrece el recálculo. Los artículos nuevos siguen recibiendo el descuento automático.',
    'LBL_ROLE_LIMITS' => 'Límites por rol',
    'LBL_ROLE_LIMITS_HELP' => 'Límite propio: el descuento que un usuario del rol concede sin aprobación. Aprueba hasta: el descuento que un usuario del rol aprueba a los usuarios de los roles inferiores. Una solicitud va al rol superior más cercano del solicitante que aprueba todas las líneas por encima del límite y tiene un usuario activo; si no hay ninguno, deciden los aprobadores de la regla de aprobación. Un rol sin configuración propia la hereda de su rol superior.',
    'LBL_ROLE' => 'Rol',
    'LBL_ROLE_OWN_LIMIT' => 'Límite propio',
    'LBL_ROLE_APPROVE_LIMIT' => 'Aprueba hasta',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Configuración',
    'LBL_ROLE_OWN_NONE' => 'Solo descuento automático',
    'LBL_ROLE_OWN_MATRIX' => 'Descuento máximo',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Descuento máximo +',
    'LBL_ROLE_APPROVE_NO' => 'No aprueba',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Descuento máximo +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Sin límite',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'p. p.',
    'LBL_ROLE_OWN_SETTINGS' => 'Configuración propia',
    'LBL_ROLE_RESET' => 'Heredar del rol superior',
    'LBL_ROLE_INHERITS_FROM' => 'hereda de %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'hereda del rol superior tras guardar',
    'LBL_ROLE_DEFAULT' => 'predeterminado (descuento máximo, no aprueba)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Configuración de conversión guardada',
    'JS_PRODUCT_BLOCK_SAVED' => 'Configuración del bloque de productos guardada',
    'JS_DISCOUNTS_SAVED' => 'Configuración de descuentos guardada',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Introduzca un porcentaje entre 0 y 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Límites por rol guardados',
];
