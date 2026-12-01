<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Webservice operation `aggregate`: record counts and sums of an entity module, optionally grouped by a picklist or owner field.
 * Only records and fields accessible to the session user are included.
 *
 * @param string $elementType Module name, e.g. "Potentials".
 * @param string|null $groupBy Picklist or owner field to group by; empty for totals only.
 * @param mixed $sum Decoded JSON array of numeric fields to sum.
 * @param mixed $filters Decoded JSON array of filters {field, op, value} joined with AND.
 * @param Users $user Session user.
 * @return array{groups?: array, total: array}
 * @throws WebServiceException On access or parameter errors.
 */
function vtws_aggregate($elementType, $groupBy, $sum, $filters, $user)
{
    if (!is_string($elementType) || '' === $elementType) {
        throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'elementType is required');
    }

    if ((null !== $sum && !is_array($sum)) || (null !== $filters && !is_array($filters))) {
        throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'sum and filters must be JSON arrays');
    }

    return Core_WebserviceAggregate_Model::getInstance($elementType, $user)->getAggregate((string)$groupBy, array_map('strval', (array)$sum), (array)$filters);
}
