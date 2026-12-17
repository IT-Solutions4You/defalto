<?php
/************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.1
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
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

/**
 * Vtiger Record Model Class
 */
class Invoice_Record_Model extends Vtiger_Record_Model
{
    public function getCreatePurchaseOrderUrl()
    {
        $purchaseOrderModuleModel = Vtiger_Module_Model::getInstance('PurchaseOrder');

        return 'index.php?module=' . $purchaseOrderModuleModel->getName() . '&view=' . $purchaseOrderModuleModel->getEditViewName(
            ) . '&sourceModule=Invoice&sourceRecord=' . $this->getId() . '&invoice_id=' . $this->getId();
    }

    /**
     * @inheritdoc
     */
    public function save(): void
    {
        InventoryItem_ParentEntity_Model::syncConversionRate($this);

        parent::save();
    }

    /**
     * Creates an invoice of a sales order with its organization, contact, addresses, currency and items, like the
     * recurring invoice of a sales order (Invoice_SORecurring_Model), dated and due today.
     *
     * @param int    $salesOrderId Sales order
     * @param string $source       Source of the invoice, for example CUSTOMER PORTAL
     * @return self Created invoice
     * @throws Exception When the invoice cannot be saved
     */
    public static function createFromSalesOrder(int $salesOrderId, string $source): self
    {
        $salesOrder = CRMEntity::getInstance('SalesOrder');
        $salesOrder->id = $salesOrderId;
        $salesOrder->retrieve_entity_info($salesOrderId, 'SalesOrder');

        $invoice = CRMEntity::getInstance('Invoice');

        foreach ($salesOrder->column_fields as $fieldName => $fieldValue) {
            if (isset($invoice->column_fields[$fieldName])) {
                $invoice->column_fields[$fieldName] = decode_html($fieldValue);
            }
        }

        $today = date('Y-m-d');
        $invoice->id = '';
        $invoice->mode = '';
        $invoice->column_fields['salesorder_id'] = $salesOrderId;
        $invoice->column_fields['invoicestatus'] = 'Created';
        $invoice->column_fields['invoicedate'] = $today;
        $invoice->column_fields['duedate'] = $today;
        $invoice->column_fields['source'] = $source;
        // Invoice::save_module() copies the items of the sales order.
        $invoice->_salesorderid = $salesOrderId;
        $invoice->save('Invoice');

        return Vtiger_Record_Model::getInstanceById((int)$invoice->id, 'Invoice');
    }

    /**
     * Returns the newest invoice of a sales order that is not deleted.
     *
     * @param int $salesOrderId Sales order
     * @return int Invoice id, 0 when the sales order has no invoice
     */
    public static function fetchSalesOrderInvoiceId(int $salesOrderId): int
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery(
            'SELECT vtiger_invoice.invoiceid FROM vtiger_invoice
            INNER JOIN vtiger_crmentity ON vtiger_crmentity.crmid = vtiger_invoice.invoiceid AND vtiger_crmentity.deleted = 0
            WHERE vtiger_invoice.salesorder_id = ? ORDER BY vtiger_invoice.invoiceid DESC LIMIT 1',
            [$salesOrderId]
        );

        return $db->num_rows($result) ? (int)$db->query_result($result, 0, 'invoiceid') : 0;
    }

    /**
     * Returns the invoices of a sales order that are not deleted, the oldest first.
     *
     * @param int $salesOrderId Sales order
     * @return int[] Invoice ids
     */
    public static function fetchSalesOrderInvoiceIds(int $salesOrderId): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery(
            'SELECT vtiger_invoice.invoiceid FROM vtiger_invoice
            INNER JOIN vtiger_crmentity ON vtiger_crmentity.crmid = vtiger_invoice.invoiceid AND vtiger_crmentity.deleted = 0
            WHERE vtiger_invoice.salesorder_id = ? ORDER BY vtiger_invoice.invoiceid',
            [$salesOrderId]
        );
        $invoiceIds = [];

        while ($row = $db->fetchByAssoc($result)) {
            $invoiceIds[] = (int)$row['invoiceid'];
        }

        return $invoiceIds;
    }
}