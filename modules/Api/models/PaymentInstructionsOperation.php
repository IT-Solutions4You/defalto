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
 * Returns the details to pay an invoice of the contact by bank transfer: account, balance, variable symbol, due date,
 * message and a QR code for banking apps. Read only.
 */
class Api_PaymentInstructionsOperation_Model extends Api_PortalOperation_Model
{
    /** Modules that can be paid by transfer from the portal. */
    public const MODULES = ['Invoice'];

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.payments.instructions';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns the details to pay the balance of an invoice visible to the signed-in contact by bank transfer: account of the company, amount, variable symbol, due date, message and a QR code image for banking apps chosen by the billing country. When the payment is not offered, available is false with a reason (disabled, paid, no_account).';
    }

    /**
     * Returns the input schema: module and record id.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['module', 'id'],
            'properties' => [
                'module' => ['type' => 'string', 'enum' => self::MODULES],
                'id' => $this->getRecordIdSchema(),
            ],
        ];
    }

    /**
     * Returns the output schema.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'available' => ['type' => 'boolean'],
                'reason' => ['type' => 'string', 'description' => 'disabled, paid or no_account when not available'],
                'beneficiary' => ['type' => 'object', 'description' => '{name, iban, swift, bank}'],
                'amount' => ['type' => 'object', 'description' => '{amount, currency}'],
                'variable_symbol' => ['type' => 'string'],
                'due_date' => ['type' => 'string', 'format' => 'date', 'nullable' => true],
                'note' => ['type' => 'string'],
                'qr' => ['type' => 'object', 'nullable' => true, 'description' => '{format: paybysquare|spayd|epc, name, image: PNG data URI}'],
            ],
        ];
    }

    /**
     * Checks access to the invoice and returns its payment details.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Payment details, or available false with a reason
     * @throws Exception ACCESS_DENIED or NOT_FOUND
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $moduleName = (string)$params['module'];
        $recordId = (int)$params['id'];
        $this->getPolicy($context)->checkRecordAccess($recordId, $moduleName, Core_RecordScope_Model::ACTION_VIEW);
        $transfer = Api_PaymentTransfer_Model::getInstance(Vtiger_Record_Model::getInstanceById($recordId, $moduleName));
        $reason = $transfer->getUnavailableReason();

        if ('' !== $reason) {
            return ['available' => false, 'reason' => $reason];
        }

        return ['available' => true] + $transfer->getInstructions();
    }
}
