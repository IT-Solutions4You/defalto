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
 * Exceptions of the automatic item discounts: the request cache, validation and saving of the exceptions, their states,
 * labels and the matching of an exception to an account, an item, a quantity and a date. The rows are stored by
 * InventoryItem_DiscountException_Model; other code uses this class instead of the storage.
 */
class InventoryItem_DiscountExceptions_Model
{
    /**
     * Scopes ("for whom") and targets ("on what") of the exceptions, in their priority order: an exception for the account
     * beats one for its group, which beats one for all customers; inside a scope an item beats a category, which beats all items.
     */
    public const EXCEPTION_SCOPES = ['account', 'group', 'all'];
    public const EXCEPTION_TARGETS = ['item', 'category', 'all'];

    /**
     * States of an exception for the settings list (getExceptionState()).
     */
    public const EXCEPTION_STATES = ['active', 'scheduled', 'expired', 'inactive'];

    protected const QUANTITY_DECIMALS = 3;

    /**
     * Tolerance for comparing an item quantity with the minimum quantity of an exception.
     */
    public const QUANTITY_TOLERANCE = 0.0000001;

    protected const NOTE_LENGTH = 255;

    /**
     * @var array|null id => exception (InventoryItem_DiscountException_Model typed row), loaded once per request
     */
    protected static ?array $exceptions = null;

    /**
     * @param array  $exception
     * @param int    $accountId a valid account or 0
     * @param string $group     getAccountGroup() of the account
     *
     * @return int|null index of the scope in EXCEPTION_SCOPES when the exception is for the account; null otherwise
     */
    public static function getExceptionScopeRank(array $exception, int $accountId, string $group): ?int
    {
        $matches = match ($exception['scope']) {
            'account' => $accountId > 0 && (int)$exception['scope_value'] === $accountId,
            'group' => '' !== $group && $exception['scope_value'] === $group,
            'all' => true,
            default => false,
        };

        return $matches ? (int)array_search($exception['scope'], self::EXCEPTION_SCOPES, true) : null;
    }

    /**
     * @param array  $exception
     * @param int    $productId
     * @param string $section    Products or Services
     * @param string $category   value of the matrix row field of the item ('' without a field)
     * @param bool   $rowSkipped
     *
     * @return int|null index of the target in EXCEPTION_TARGETS when the exception is for the item; null otherwise
     */
    public static function getExceptionTargetRank(array $exception, int $productId, string $section, string $category, bool $rowSkipped): ?int
    {
        $matches = match ($exception['target']) {
            'item' => $exception['target_module'] === $section && (int)$exception['target_value'] === $productId,
            'category' => $exception['target_module'] === $section && '' !== $category && $exception['target_value'] === $category,
            'all' => !$rowSkipped,
            default => false,
        };

        return $matches ? (int)array_search($exception['target'], self::EXCEPTION_TARGETS, true) : null;
    }

    /**
     * @param array $exception
     * @param float $quantity
     *
     * @return bool the exception has no minimum quantity (null or 0) or the quantity reaches it
     */
    public static function isExceptionQuantityMet(array $exception, float $quantity): bool
    {
        $minQuantity = $exception['min_quantity'];

        return null === $minQuantity || $minQuantity <= 0 || $quantity + self::QUANTITY_TOLERANCE >= $minQuantity;
    }

    /**
     * @param array  $exception
     * @param string $date Y-m-d
     *
     * @return bool the date is within the validity of the exception (inclusive, open ends allowed)
     */
    protected static function isExceptionValidOn(array $exception, string $date): bool
    {
        return (null === $exception['valid_from'] || $exception['valid_from'] <= $date)
            && (null === $exception['valid_to'] || $date <= $exception['valid_to']);
    }

    /**
     * @param array $exception
     * @param int   $accountId a valid account or 0
     * @param string $group    getAccountGroup() of the account
     *
     * @return bool the exception is for the account: for this account, for its group or for all customers
     */
    protected static function isExceptionForAccount(array $exception, int $accountId, string $group): bool
    {
        return null !== self::getExceptionScopeRank($exception, $accountId, $group);
    }

    /**
     * Exceptions of the automatic discounts (InventoryItem_DiscountException_Model rows), loaded once per request.
     *
     * @param array $filter optional: `active` (bool), `account_id` (int: exceptions for the account, its group and all
     *                      customers; only those for all customers when it is not an account), `date` (Y-m-d: valid on that date)
     *
     * @return array list of exceptions ordered by id: id (int), scope, scope_value, target, target_module, target_value,
     *               note (strings), discount (float), valid_from, valid_to (Y-m-d|null), min_quantity (float|null),
     *               active (bool), created_by (int|null), created_time, modified_time (Y-m-d H:i:s|null)
     */
    public static function getExceptions(array $filter = []): array
    {
        self::$exceptions ??= InventoryItem_DiscountException_Model::getInstance()->fetchExceptions();
        $exceptions = self::$exceptions;

        if (array_key_exists('active', $filter)) {
            $active = (bool)$filter['active'];
            $exceptions = array_filter($exceptions, static fn(array $exception) => $exception['active'] === $active);
        }

        if (array_key_exists('account_id', $filter)) {
            $accountId = (int)$filter['account_id'];
            $accountId = $accountId > 0 && 'Accounts' === InventoryItem_DiscountRecord_Model::getRecordModule($accountId) ? $accountId : 0;
            $group = InventoryItem_DiscountMatrix_Model::getAccountGroup($accountId);
            $exceptions = array_filter($exceptions, static fn(array $exception) => self::isExceptionForAccount($exception, $accountId, $group));
        }

        if (!empty($filter['date'])) {
            $date = InventoryItem_DiscountDocument_Model::getNormalizedDate($filter['date']);
            $exceptions = array_filter($exceptions, static fn(array $exception) => self::isExceptionValidOn($exception, $date));
        }

        return array_values($exceptions);
    }

    /**
     * @param int $id
     *
     * @return array|null the exception (see getExceptions()); null when it does not exist
     */
    public static function getException(int $id): ?array
    {
        self::$exceptions ??= InventoryItem_DiscountException_Model::getInstance()->fetchExceptions();

        return self::$exceptions[$id] ?? null;
    }

    /**
     * Validates and saves an exception: inserts it without `id`, otherwise updates the stored one (values missing in
     * $data keep their stored values). Validation (getNormalizedException()) throws Exception with a translated message.
     *
     * @param array $data scope, scope_value, target, target_module, target_value, discount, valid_from, valid_to,
     *                    min_quantity, note, active, optional id
     *
     * @return int id of the exception
     * @throws Exception on invalid data or an unknown id
     */
    public static function saveException(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $model = InventoryItem_DiscountException_Model::getInstance();
        $now = date('Y-m-d H:i:s');

        if ($id) {
            $values = self::getNormalizedException($data + self::requireException($id));
            $values['modified_time'] = $now;
            $model->updateException($id, $values);
        } else {
            $values = self::getNormalizedException($data);
            $values['created_by'] = (int)Users_Record_Model::getCurrentUserModel()->getId() ?: null;
            $values['created_time'] = $now;
            $values['modified_time'] = $now;
            $id = $model->insertException($values);
        }

        self::$exceptions = null;

        return $id;
    }

    /**
     * @param int $id
     *
     * @return void
     * @throws Exception
     */
    public static function deleteException(int $id): void
    {
        InventoryItem_DiscountException_Model::getInstance()->deleteException($id);
        self::$exceptions = null;
    }

    /**
     * @param int  $id
     * @param bool $active
     *
     * @return void
     * @throws Exception when the exception does not exist
     */
    public static function setExceptionActive(int $id, bool $active): void
    {
        self::requireException($id);
        InventoryItem_DiscountException_Model::getInstance()->updateException($id, ['active' => (int)$active, 'modified_time' => date('Y-m-d H:i:s')]);
        self::$exceptions = null;
    }

    /**
     * @param array  $exception
     * @param string $date Y-m-d; '' = today (time zone of the current user)
     *
     * @return string one of EXCEPTION_STATES: `inactive` (switched off), `expired` (valid_to before the date),
     *                `scheduled` (valid_from after the date) or `active`
     */
    public static function getExceptionState(array $exception, string $date = ''): string
    {
        $date = '' === $date ? InventoryItem_DiscountDocument_Model::getToday() : $date;

        return match (true) {
            !$exception['active'] => 'inactive',
            null !== $exception['valid_to'] && $exception['valid_to'] < $date => 'expired',
            null !== $exception['valid_from'] && $date < $exception['valid_from'] => 'scheduled',
            default => 'active',
        };
    }

    /**
     * @param int $id
     *
     * @return array
     * @throws Exception when the exception does not exist
     */
    protected static function requireException(int $id): array
    {
        $exception = self::getException($id);

        if (null === $exception) {
            throw new Exception(vtranslate('LBL_DISCOUNT_EXCEPTION_NOT_FOUND', 'InventoryItem'));
        }

        return $exception;
    }

    /**
     * @param array $data see saveException()
     *
     * @return array column => database value of df_inventoryitem_discount_exceptions (without id and the audit columns)
     * @throws Exception with a translated message on invalid data
     */
    protected static function getNormalizedException(array $data): array
    {
        $scope = InventoryItem_DiscountRecord_Model::getTrimmedString($data['scope'] ?? '');
        $target = InventoryItem_DiscountRecord_Model::getTrimmedString($data['target'] ?? '');

        if (!in_array($scope, self::EXCEPTION_SCOPES, true)) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_SCOPE');
        }

        if (!in_array($target, self::EXCEPTION_TARGETS, true)) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_TARGET');
        }

        $targetModule = 'all' === $target ? '' : InventoryItem_DiscountRecord_Model::getTrimmedString($data['target_module'] ?? '');

        if ('all' !== $target && !isset(InventoryItem_DiscountMatrix_Model::getSectionFieldKeys()[$targetModule])) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_MODULE');
        }

        $discount = self::getParsedNumber($data['discount'] ?? null, 'LBL_DISCOUNT_EXCEPTION_INVALID_DISCOUNT');
        $discount = null === $discount ? null : round($discount, InventoryItem_DiscountMatrix_Model::PERCENT_DECIMALS);

        if (null === $discount || $discount < 0 || $discount > 100) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_DISCOUNT');
        }

        $validFrom = self::getExceptionDate($data['valid_from'] ?? null);
        $validTo = self::getExceptionDate($data['valid_to'] ?? null);

        if (null !== $validFrom && null !== $validTo && $validFrom > $validTo) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_PERIOD');
        }

        $minQuantity = self::getParsedNumber($data['min_quantity'] ?? null, 'LBL_DISCOUNT_EXCEPTION_INVALID_QUANTITY');

        if (null !== $minQuantity && $minQuantity < 0) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_QUANTITY');
        }

        $active = $data['active'] ?? true;

        return [
            'scope'         => $scope,
            'scope_value'   => self::getExceptionScopeValue($scope, $data['scope_value'] ?? ''),
            'target'        => $target,
            'target_module' => $targetModule,
            'target_value'  => self::getExceptionTargetValue($target, $targetModule, $data['target_value'] ?? ''),
            'discount'      => $discount,
            'valid_from'    => $validFrom,
            'valid_to'      => $validTo,
            'min_quantity'  => null === $minQuantity ? null : round($minQuantity, self::QUANTITY_DECIMALS),
            'note'          => mb_substr(InventoryItem_DiscountRecord_Model::getTrimmedString($data['note'] ?? ''), 0, self::NOTE_LENGTH),
            'active'        => is_string($active) ? (int)in_array(strtolower(trim($active)), ['1', 'on', 'true', 'yes'], true) : (int)(bool)$active,
        ];
    }

    /**
     * @param string $scope
     * @param mixed  $value
     *
     * @return string '' for all customers, the group value, or the account id
     * @throws Exception
     */
    protected static function getExceptionScopeValue(string $scope, mixed $value): string
    {
        $value = InventoryItem_DiscountRecord_Model::getTrimmedString($value);

        if ('group' === $scope && '' === $value) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_GROUP_REQUIRED');
        }

        if ('account' === $scope && (!ctype_digit($value) || 'Accounts' !== InventoryItem_DiscountRecord_Model::getRecordModule((int)$value))) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_ACCOUNT_REQUIRED');
        }

        return match ($scope) {
            'all' => '',
            'account' => (string)(int)$value,
            default => $value,
        };
    }

    /**
     * @param string $target
     * @param string $targetModule Products or Services ('' for all items)
     * @param mixed  $value
     *
     * @return string '' for all items, the category value, or the product/service id
     * @throws Exception
     */
    protected static function getExceptionTargetValue(string $target, string $targetModule, mixed $value): string
    {
        $value = InventoryItem_DiscountRecord_Model::getTrimmedString($value);

        if ('category' === $target && '' === $value) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_CATEGORY_REQUIRED');
        }

        if ('item' === $target && (!ctype_digit($value) || !InventoryItem_DiscountRecord_Model::isActiveItem((int)$value, $targetModule))) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_ITEM_REQUIRED');
        }

        return match ($target) {
            'all' => '',
            'item' => (string)(int)$value,
            default => $value,
        };
    }

    /**
     * @param mixed $value
     *
     * @return string|null Y-m-d; null when empty
     * @throws Exception on an invalid date
     */
    protected static function getExceptionDate(mixed $value): ?string
    {
        if (null === $value || '' === InventoryItem_DiscountRecord_Model::getTrimmedString($value)) {
            return null;
        }

        $date = InventoryItem_DiscountDocument_Model::getNormalizedDate($value);

        if ('' === $date) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_DATE');
        }

        return $date;
    }

    /**
     * @param mixed  $value      number or numeric string, decimal comma accepted
     * @param string $errorLabel label of the error for a value that is not a number
     *
     * @return float|null null when empty
     * @throws Exception
     */
    protected static function getParsedNumber(mixed $value, string $errorLabel): ?float
    {
        if (null === $value || (is_string($value) && '' === trim($value))) {
            return null;
        }

        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }

        if (is_bool($value) || !is_numeric($value)) {
            self::throwExceptionError($errorLabel);
        }

        return (float)$value;
    }

    /**
     * @param string $label InventoryItem label
     *
     * @return never
     * @throws Exception
     */
    protected static function throwExceptionError(string $label): never
    {
        throw new Exception(vtranslate($label, 'InventoryItem'));
    }

    /**
     * Short text of an exception: "<for whom> × <on what>", with the note in brackets when it has one,
     * e.g. "B × Hardware (Christmas promotion)".
     *
     * @param array $exception
     *
     * @return string
     */
    public static function getExceptionLabel(array $exception): string
    {
        $label = self::getExceptionScopeLabel($exception) . ' × ' . self::getExceptionTargetLabel($exception);

        return '' === $exception['note'] ? $label : $label . ' (' . $exception['note'] . ')';
    }

    /**
     * @param array $exception
     *
     * @return string all customers, the translated group value or the name of the account
     */
    public static function getExceptionScopeLabel(array $exception): string
    {
        return match ($exception['scope']) {
            'group' => vtranslate($exception['scope_value'], 'Accounts'),
            'account' => InventoryItem_DiscountRecord_Model::getRecordLabel((int)$exception['scope_value'], 'Accounts'),
            default => vtranslate('LBL_DISCOUNT_SCOPE_ALL', 'InventoryItem'),
        };
    }

    /**
     * @param array $exception
     *
     * @return string all items, the translated category value or the name of the product/service
     */
    public static function getExceptionTargetLabel(array $exception): string
    {
        return match ($exception['target']) {
            'category' => vtranslate($exception['target_value'], $exception['target_module']),
            'item' => InventoryItem_DiscountRecord_Model::getRecordLabel((int)$exception['target_value'], $exception['target_module']),
            default => vtranslate('LBL_DISCOUNT_TARGET_ALL', 'InventoryItem'),
        };
    }

    /**
     * @param array $exception
     *
     * @return string label of the kind of the exception: account exception, group exception or promotion (all customers)
     */
    public static function getExceptionSourceLabel(array $exception): string
    {
        return vtranslate(match ($exception['scope']) {
            'account' => 'LBL_DISCOUNT_SOURCE_ACCOUNT_EXCEPTION',
            'group' => 'LBL_DISCOUNT_SOURCE_GROUP_EXCEPTION',
            default => 'LBL_DISCOUNT_SOURCE_PROMOTION',
        }, 'InventoryItem');
    }
}
