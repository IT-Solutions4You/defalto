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
 * Module model of the customer portal API. The API writes record action rules (the lock of a sales order with a
 * running card subscription) and explains them in one sentence instead of listing every rule in the restrictions
 * banner of the detail view (Core_RecordActionPermission_Model::getRestrictionNotices()).
 */
class Api_Module_Model extends Vtiger_Module_Model
{
    /**
     * The rules of the API are explained by getRestrictionNotice(), not listed rule by rule.
     *
     * @return bool
     */
    public function hasOwnRestrictionPanel(): bool
    {
        return true;
    }

    /**
     * Returns the sentence that explains the record action rules of the API on a record.
     *
     * @param int $recordId Record with rules of the API
     * @return string Translated sentence, empty when the record has no restriction to explain
     */
    public function getRestrictionNotice(int $recordId): string
    {
        if ('SalesOrder' !== getSalesEntityType($recordId)) {
            return '';
        }

        return Api_CardSubscription_Model::getInstance()->getLockNotice(Vtiger_Record_Model::getInstanceById($recordId, 'SalesOrder'));
    }
}
