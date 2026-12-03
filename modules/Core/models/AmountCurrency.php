<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_AmountCurrency_Model extends Vtiger_Base_Model
{
    public static function isAmountCurrencyField(object $field): bool
    {
        // Keep template consumers compatible with cores predating the named uitype constant.
        return 35 === (int)$field->get('uitype');
    }

    public static function getCurrency(object $record, string $fieldName): array
    {
        $currencyId = (int)$record->get($fieldName . '_currency_id');

        if ($currencyId <= 0) {
            $currencyId = (int)CurrencyField::getDBCurrencyId();
        }

        $info = Vtiger_Functions::getCurrencyInfo($currencyId) ?: [];
        $rate = $record->get($fieldName . '_conversion_rate');

        if (!is_numeric($rate) || $rate <= 0) {
            $rate = $info['conversion_rate'] ?? 1;
        }

        return [
            'id' => $currencyId,
            'rate' => is_numeric($rate) && $rate > 0 ? (float)$rate : 1.0,
            'code' => (string)($info['currency_code'] ?? ''),
            'symbol' => (string)($info['currency_symbol'] ?? $info['currency_code'] ?? ''),
            'user' => Users_Record_Model::getCurrentUserModel(),
        ];
    }

    public static function getDisplayValue(string $formattedValue, object $record, string $fieldName): string
    {
        if ('' === $formattedValue) {
            return '';
        }

        $currency = self::getCurrency($record, $fieldName);
        $symbol = htmlspecialchars(html_entity_decode($currency['symbol'], ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');

        return '1.0$' === $currency['user']->get('currency_symbol_placement')
            ? $formattedValue . ' ' . $symbol
            : $symbol . ' ' . $formattedValue;
    }
}
