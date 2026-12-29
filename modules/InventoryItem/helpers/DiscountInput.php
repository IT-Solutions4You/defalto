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
 * Reads and formats the numbers of the discount definitions in the format of the current user (Discounts and
 * DiscountExceptions tabs, Accounts widget).
 */
class InventoryItem_DiscountInput_Helper
{
    public const PERCENT_DECIMALS = 2;
    public const QUANTITY_DECIMALS = 3;

    /**
     * @param mixed $value number in the format of the user (grouping and decimal separator of the user)
     *
     * @return float|null null when the value is empty or not a number (see isEmpty())
     */
    public static function getNumber(mixed $value): ?float
    {
        $user = Users_Record_Model::getCurrentUserModel();
        $decimalSeparator = str_replace("\xC2\xA0", ' ', decode_html((string)$user->get('currency_decimal_separator')));
        $groupingSeparator = str_replace("\xC2\xA0", ' ', decode_html((string)$user->get('currency_grouping_separator')));
        $value = str_replace("\xC2\xA0", ' ', InventoryItem_DiscountRecord_Model::getTrimmedString($value));

        if ('' !== $groupingSeparator && $groupingSeparator !== $decimalSeparator) {
            $value = str_replace($groupingSeparator, '', $value);
        }

        if ('' !== $decimalSeparator && '.' !== $decimalSeparator) {
            $value = str_replace($decimalSeparator, '.', $value);
        }

        return is_numeric($value) ? (float)$value : null;
    }

    /**
     * @param mixed $value
     *
     * @return bool the user left the input empty
     */
    public static function isEmpty(mixed $value): bool
    {
        return '' === InventoryItem_DiscountRecord_Model::getTrimmedString($value);
    }

    /**
     * @param mixed $value percentage in the format of the user
     *
     * @return float|null rounded percentage; null when it is not a number from 0 to 100
     */
    public static function getPercent(mixed $value): ?float
    {
        $number = self::getNumber($value);

        if (null === $number || $number < 0 || $number > 100) {
            return null;
        }

        return round($number, self::PERCENT_DECIMALS);
    }

    /**
     * @param float|null $value
     *
     * @return string percentage in the format of the user, without the percent sign; '' for null
     */
    public static function formatPercent(?float $value): string
    {
        return null === $value ? '' : InventoryItem_SimplifiedItems_Model::formatPercentForUser($value);
    }

    /**
     * @param float|null $value
     *
     * @return string quantity in the format of the user with only the decimals it needs; '' for null
     */
    public static function formatQuantity(?float $value): string
    {
        if (null === $value) {
            return '';
        }

        $decimals = strlen(rtrim(substr(number_format($value, self::QUANTITY_DECIMALS, '.', ''), -self::QUANTITY_DECIMALS), '0'));

        return InventoryItem_SimplifiedItems_Model::formatNumber(number_format($value, $decimals, '.', ''), $decimals);
    }
}
