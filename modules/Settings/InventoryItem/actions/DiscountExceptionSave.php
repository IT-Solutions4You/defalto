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
 * Saves a discount exception from the modal of the Discounts tab: optional `id` (update), `scope`, `scope_value`,
 * `target`, `target_module`, `target_value`, `discount` and `min_quantity` (the user's number format), `valid_from` and
 * `valid_to` (the user's date format), `note`, `active` (1/0). InventoryItem_Discount_Model::saveException() validates;
 * an invalid value is returned as an error with its translated message. Result: `{id}`.
 */
class Settings_InventoryItem_DiscountExceptionSave_Action extends Settings_Vtiger_Index_Action
{
    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request): void
    {
        $data = [
            'scope'         => (string)$request->get('scope'),
            'scope_value'   => (string)$request->get('scope_value'),
            'target'        => (string)$request->get('target'),
            'target_module' => (string)$request->get('target_module'),
            'target_value'  => (string)$request->get('target_value'),
            'discount'      => $this->getDBNumber((string)$request->get('discount')),
            'valid_from'    => $this->getDBDate((string)$request->get('valid_from')),
            'valid_to'      => $this->getDBDate((string)$request->get('valid_to')),
            'min_quantity'  => $this->getDBNumber((string)$request->get('min_quantity')),
            'note'          => (string)$request->get('note'),
            'active'        => (int)$request->get('active'),
        ];

        if ((int)$request->get('id')) {
            $data['id'] = (int)$request->get('id');
        }

        $response = new Vtiger_Response();
        $response->setResult(['id' => InventoryItem_Discount_Model::saveException($data)]);
        $response->emit();
    }

    /**
     * @param string $value date in the user's format (or Y-m-d)
     *
     * @return string Y-m-d; '' when empty
     * @throws Exception on an invalid date
     */
    protected function getDBDate(string $value): string
    {
        $date = Core_DateOnly_Helper::convertToDBFormat($value);

        if (null === $date) {
            throw new Exception(vtranslate('LBL_DISCOUNT_EXCEPTION_INVALID_DATE', 'InventoryItem'));
        }

        return $date;
    }

    /**
     * @param string $value number in the user's format (grouping and decimal separator of the user)
     *
     * @return string the number with a decimal point, not validated (saveException() rejects a value that is not a number)
     */
    protected function getDBNumber(string $value): string
    {
        $user = Users_Record_Model::getCurrentUserModel();
        $decimalSeparator = str_replace("\xC2\xA0", ' ', decode_html((string)$user->get('currency_decimal_separator')));
        $groupingSeparator = str_replace("\xC2\xA0", ' ', decode_html((string)$user->get('currency_grouping_separator')));
        $value = str_replace("\xC2\xA0", ' ', trim($value));

        if ('' !== $groupingSeparator && $groupingSeparator !== $decimalSeparator) {
            $value = str_replace($groupingSeparator, '', $value);
        }

        if ('' !== $decimalSeparator && '.' !== $decimalSeparator) {
            $value = str_replace($decimalSeparator, '.', $value);
        }

        return $value;
    }

    /**
     * @inheritDoc
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }
}
