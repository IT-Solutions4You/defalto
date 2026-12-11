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
    'LBL_DISCOUNT_FIELDS' => 'Campos de la matriz',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Filas – campo del producto',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Filas – campo del servicio',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Columnas – campo de la cuenta',
    'LBL_DISCOUNT_NO_FIELD' => 'No usado',
    'LBL_DISCOUNT_MODULES' => 'Documentos con descuentos automáticos',
    'LBL_DISCOUNT_MATRIX' => 'Matriz de descuentos',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'En cada celda:',
    'LBL_DISCOUNT_AUTO' => '% automático',
    'LBL_DISCOUNT_MAX' => '% máx.',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Artículo \\ Cuenta',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Otros / predeterminado',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Predeterminado',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'predeterminado',
    'LBL_DISCOUNT_SKIP_ROW' => 'No aplicar',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Sin descuento automático ni control de límite para los artículos de esta fila',
    'LBL_DISCOUNT_SECTION_OFF' => 'No hay ningún campo seleccionado, los descuentos automáticos no se usan en esta sección.',
    'LBL_DISCOUNT_HELP' => 'Las filas y columnas son los valores de las listas desplegables seleccionadas. Un producto, servicio o cuenta con un valor vacío o sin fila o columna propia usa la fila o columna predeterminada. Una celda vacía significa 0 %. El % máx. solo se guarda por ahora, lo usará la aprobación de descuentos. Los descuentos se proponen solo para artículos nuevos y productos cambiados, los documentos guardados no se modifican.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Configuración de descuentos no válida.',
    'LBL_DISCOUNT_DOCUMENT' => 'Documento',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Estados bloqueados',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'El documento no tiene campo de estado.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'En un estado bloqueado no se recalculan los descuentos automáticos de los artículos existentes: el documento no tiene el botón Recalcular descuentos automáticos y un cambio de cuenta no ofrece el recálculo. Los artículos nuevos siguen recibiendo el descuento automático.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Configuración de conversión guardada',
    'JS_PRODUCT_BLOCK_SAVED' => 'Configuración del bloque de productos guardada',
    'JS_DISCOUNTS_SAVED' => 'Configuración de descuentos guardada',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Introduzca un porcentaje entre 0 y 100.',
    'JS_DISCOUNT_MAX_LOWER' => 'El descuento máximo no puede ser inferior al descuento automático.',
];
