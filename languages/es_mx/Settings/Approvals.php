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
    'Approvals' => 'Aprobaciones',
    'LBL_APPROVALS' => 'Aprobaciones',
    'LBL_APPROVALS_DESCRIPTION' => 'Aprobación de cotizaciones, órdenes de venta y facturas antes de su envío',
    'LBL_APPROVALS_INTRO' => 'Configure para cada módulo qué documentos requieren aprobación, quién los aprueba y qué no está disponible hasta la aprobación.',
    'LBL_MODULE' => 'Módulo',
    'LBL_STATUS' => 'Estado',
    'LBL_ACTIVE' => 'Activo',
    'LBL_INACTIVE' => 'Inactivo',
    'LBL_EDIT' => 'Editar',
    'LBL_SAVE' => 'Guardar',
    'LBL_CANCEL' => 'Cancelar',
    'LBL_HOW_IT_WORKS' => 'Cómo funciona',
    'LBL_HOW_IT_WORKS_1' => 'El usuario prepara el documento; mientras no esté aprobado, las acciones seleccionadas para "No aprobado" (por ejemplo PDF, correo electrónico, creación de una orden de venta) no están disponibles.',
    'LBL_HOW_IT_WORKS_2' => 'Cuando el documento pasa a un estado que inicia la aprobación, se ejecuta la verificación. Si cumple la regla, el documento se aprueba automáticamente.',
    'LBL_HOW_IT_WORKS_3' => 'En caso contrario, se crea una solicitud de aprobación y los aprobadores reciben un correo electrónico. La aprueban o la rechazan con el botón en el detalle del documento.',
    'LBL_HOW_IT_WORKS_4' => 'Un cambio de líneas, precios, moneda o socio comercial después de la aprobación la anula y el documento se verifica de nuevo.',
    'LBL_SECTION_BASIC' => 'Configuración básica',
    'LBL_RULE_ACTIVE' => 'Las aprobaciones están activas para este módulo',
    'LBL_VALID_FROM' => 'Se aplica a registros creados desde',
    'LBL_VALID_FROM_INFO' => 'Los registros más antiguos no se verifican, así que los documentos ya enviados siguen funcionando.',
    'LBL_APPROVERS' => 'Aprobadores',
    'LBL_APPROVERS_INFO' => 'Puede aprobar cualquiera de los usuarios seleccionados. Los administradores solo aprueban si están seleccionados.',
    'LBL_NOTIFY' => 'Enviar correos electrónicos sobre solicitudes y decisiones',
    'LBL_SECTION_STATUS' => 'Valores de estado',
    'LBL_SECTION_STATUS_INFO' => 'La aprobación sigue el estado del registro. Un registro en un estado que requiere aprobación y sin una aprobación válida se verifica al guardarlo.',
    'LBL_STATUS_FIELD' => 'Campo de estado',
    'LBL_TRIGGER_VALUES' => 'Estado que inicia la aprobación',
    'LBL_TRIGGER_VALUES_INFO' => 'Un registro aprobado automáticamente en este estado pasa al estado después de la aprobación.',
    'LBL_REQUIRED_VALUES' => 'Otros estados que requieren aprobación',
    'LBL_REQUIRED_VALUES_INFO' => 'Por ejemplo "Enviado", "Aceptado". Cubre copias, importaciones y cambios de estado directos. Los estados de inicio, de espera y después de la aprobación se agregan automáticamente.',
    'LBL_PENDING_VALUE' => 'Estado durante la espera',
    'LBL_PENDING_VALUE_INFO' => 'Se asigna al crear una solicitud.',
    'LBL_APPROVED_VALUE' => 'Estado después de la aprobación',
    'LBL_APPROVED_VALUE_INFO' => 'Se asigna cuando se aprueba la solicitud.',
    'LBL_REJECTED_VALUE' => 'Estado después del rechazo',
    'LBL_REJECTED_VALUE_INFO' => 'Se asigna cuando la solicitud se rechaza o se retira; el registro vuelve a preparación. Obligatorio.',
    'LBL_KEEP_STATUS' => 'Mantener el estado',
    'LBL_SECTION_CHECK' => 'Cuándo se requiere aprobación',
    'LBL_CHECK' => 'Verificación',
    'LBL_CHECK_INFO' => 'Si no se requiere aprobación, el registro se aprueba automáticamente.',
    'LBL_CHECK_ALWAYS' => 'Siempre',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Descuento de línea por encima del límite',
    'LBL_ITEM_DISCOUNT_INFO' => 'El descuento de una línea se compara con el precio de lista del producto; incluye un precio unitario reducido y el descuento total.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'El límite de una línea es el descuento máximo (% máx.) de su celda en la matriz de descuentos; una excepción o una promoción con un descuento mayor lo eleva. Una línea sin máximo y sin excepción no se verifica, y los documentos de módulos sin descuentos automáticos no se verifican en absoluto.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Definir los límites en la matriz de descuentos',
    'LBL_ZERO_PRICE_INFO' => 'Los productos sin precio de lista (precio a solicitud) nunca se verifican.',
    'LBL_SECTION_RESTRICTIONS' => 'No disponible en las fases de aprobación',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Las acciones marcadas no están disponibles para nadie (incluidos los administradores) en la fase. Las restricciones se muestran en el detalle del registro.',
    'LBL_ACTION' => 'Acción',
    'LBL_ERROR_STATUS_FIELD' => 'Seleccione el campo de estado.',
    'LBL_ERROR_REJECTED_VALUE' => 'Seleccione el estado después del rechazo; no debe requerir aprobación.',
    'LBL_INITIAL_VALUE' => 'Estado de registros nuevos y copias',
    'LBL_INITIAL_VALUE_INFO' => 'Un registro nuevo y una copia empiezan en este estado; al crearlos no se ofrece ni se guarda otro estado.',
    'LBL_ANY_STATUS' => 'Cualquier estado',
    'LBL_CONVERT_VALUES' => 'Crear otro documento solo en el estado',
    'LBL_CONVERT_VALUES_INFO' => 'Un registro aprobado solo se puede convertir en otro documento (p. ej. un pedido) en estos estados. Vacío = justo después de la aprobación.',
    'LBL_SYSTEM_VALUES_INFO' => 'El estado en espera y el estado tras la aprobación los establece el proceso de aprobación; los usuarios no pueden elegirlos. Los estados que requieren aprobación solo se pueden establecer cuando el documento tiene productos.',
    'LBL_ERROR_INITIAL_VALUE' => 'El estado de los registros nuevos no debe requerir aprobación.',
    'LBL_ERROR_APPROVERS' => 'Seleccione al menos un aprobador.',
];

$jsLanguageStrings = [];
