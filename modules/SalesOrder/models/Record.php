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

/**
 * Record Model Class
 */
class SalesOrder_Record_Model extends Vtiger_Record_Model
{

    /**
     * Stores the state of the card subscription of a sales order (Api_CardSubscription_Model). The fields are
     * read-only and system-managed, so they are written directly without a record save and its workflows.
     *
     * @param int         $salesOrderId Sales order
     * @param string      $status       Value of Subscription Status (Awaiting Payment, Active, Ending, Past Due, Canceled)
     * @param string|null $nextPayment  Date of the next payment (Y-m-d), null when none is planned
     * @return void
     */
    public static function saveSubscriptionState(int $salesOrderId, string $status, ?string $nextPayment): void
    {
        PearDatabase::getInstance()->pquery(
            'UPDATE vtiger_salesorder SET subscription_status = ?, subscription_next_payment = ? WHERE salesorderid = ?',
            [$status, $nextPayment, $salesOrderId]
        );
    }

    /**
     * Marks a sales order as paid by a card subscription (Pay by Card Subscription) when the customer started the
     * subscription in the portal (Api_CardSubscription_Model). The field is written directly like the state of the
     * subscription, so the recurring invoice schedule skips the order from now on.
     *
     * @param int $salesOrderId Sales order
     * @return void
     */
    public static function saveCardSubscription(int $salesOrderId): void
    {
        PearDatabase::getInstance()->pquery('UPDATE vtiger_salesorder SET card_subscription = 1 WHERE salesorderid = ?', [$salesOrderId]);
    }

    /**
     * Stores why the card subscription of a sales order was cancelled (Api_CardSubscription_Model). The read-only
     * fields are written directly like the state of the subscription; empty values clear them after a renewal. The
     * comment is plain text of the customer, so it is stored HTML-encoded like values saved by the record save.
     *
     * @param int    $salesOrderId Sales order
     * @param string $reason       Value of Cancellation Reason, empty when none is known
     * @param string $comment      Plain-text comment of the customer, empty when none was written
     * @return void
     */
    public static function saveSubscriptionCancellation(int $salesOrderId, string $reason, string $comment): void
    {
        PearDatabase::getInstance()->pquery(
            'UPDATE vtiger_salesorder SET subscription_cancel_reason = ?, subscription_cancel_comment = ? WHERE salesorderid = ?',
            ['' !== $reason ? $reason : null, '' !== $comment ? htmlentities($comment, ENT_QUOTES, 'UTF-8') : null, $salesOrderId]
        );
    }

    /** Source and reference of the record action rules that lock an order with a running card subscription. */
    public const CARD_SUBSCRIPTION_LOCK_SOURCE = 'Api';
    public const CARD_SUBSCRIPTION_LOCK_REF = 'CardSubscription';
    /**
     * Fields locked while a card subscription runs: the schedule, the option itself and everything that changes the
     * amount (the total locks the items too, InventoryItem_ParentEntity_Model::ITEMS_LOCK_FIELD), because Stripe keeps
     * charging the amount and frequency of the start and every invoice copies the order.
     */
    public const CARD_SUBSCRIPTION_LOCKED_FIELDS = [
        'enable_recurring', 'recurring_frequency', 'start_period', 'end_period', 'card_subscription',
        'currency_id', 'region_id', 'pricebookid', 'grand_total',
    ];

    /**
     * Locks or unlocks an order with a card subscription by FieldEdit record action rules (Core_RecordActionPermission_Model):
     * the rules are written again while the subscription runs and removed when it has ended.
     *
     * @param int  $salesOrderId Sales order
     * @param bool $isLocked     True while the subscription runs (also when it ends at the period end)
     * @return void
     * @throws Exception
     */
    public static function saveCardSubscriptionLock(int $salesOrderId, bool $isLocked): void
    {
        $rules = Core_RecordActionPermission_Model::getInstance();
        $rules->deleteBySource($salesOrderId, self::CARD_SUBSCRIPTION_LOCK_SOURCE, self::CARD_SUBSCRIPTION_LOCK_REF);

        if (!$isLocked) {
            return;
        }

        $moduleModel = Vtiger_Module_Model::getInstance('SalesOrder');

        foreach (self::CARD_SUBSCRIPTION_LOCKED_FIELDS as $fieldName) {
            if (!$moduleModel->getField($fieldName)) {
                continue;
            }

            $rules->saveRule(
                $salesOrderId,
                Core_RecordActionPermission_Model::ACTION_FIELD_EDIT,
                Core_RecordActionPermission_Model::EFFECT_DENY,
                Core_RecordActionPermission_Model::SCOPE_ALL,
                '',
                self::CARD_SUBSCRIPTION_LOCK_SOURCE,
                self::CARD_SUBSCRIPTION_LOCK_REF,
                'LBL_CARD_SUBSCRIPTION_LOCKED',
                $fieldName
            );
        }
    }

    /**
     * Tells whether the order has a card subscription of the customer portal running in Stripe that can be cancelled
     * at the end of the paid period from the CRM (Api_CardSubscription_Model).
     *
     * @return bool True for a running card subscription that is not yet ending
     */
    public function isCardSubscriptionCancellable(): bool
    {
        if ('' === (string)$this->get('subscription_status') || !vtlib_isModuleActive('Api')) {
            return false;
        }

        return Api_CardSubscription_Model::getInstance()->isCancellable(Api_PaymentSubscription_Model::getInstance()->getStartedSubscription((int)$this->getId()));
    }

    public function getCreateInvoiceUrl()
    {
        $invoiceModuleModel = Vtiger_Module_Model::getInstance('Invoice');

        return 'index.php?module=' . $invoiceModuleModel->getName() . '&view=' . $invoiceModuleModel->getEditViewName() . '&sourceModule=SalesOrder&sourceRecord=' . $this->getId(
            ) . '&salesorder_id=' . $this->getId();
    }

    public function getCreatePurchaseOrderUrl()
    {
        $purchaseOrderModuleModel = Vtiger_Module_Model::getInstance('PurchaseOrder');

        return 'index.php?module=' . $purchaseOrderModuleModel->getName() . '&view=' . $purchaseOrderModuleModel->getEditViewName(
            ) . '&sourceModule=SalesOrder&sourceRecord=' . $this->getId() . '&salesorder_id=' . $this->getId();
    }

    /**
     * @inheritDoc
     */
    public function save(): void
    {
        InventoryItem_ParentEntity_Model::syncConversionRate($this);

        parent::save();
    }
}