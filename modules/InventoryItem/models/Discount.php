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
 * Automatic item discounts, kept for backward compatibility: every public constant and method delegates to the classes
 * that own the feature, which new code should use directly:
 * - InventoryItem_DiscountSettings_Model: enabled modules, status fields, locked states, suspension;
 * - InventoryItem_DiscountMatrix_Model: the discount matrix and its cell lookup;
 * - InventoryItem_DiscountExceptions_Model: exceptions (cache, validation, saving, labels, matching);
 * - InventoryItem_DiscountResolver_Model: the decision of an item and its approval limit;
 * - InventoryItem_DiscountDocument_Model: account, date and locked state of the parent document;
 * - InventoryItem_DiscountApplier_Model: automatic fields of items and the recalculation;
 * - InventoryItem_DiscountAccountOverview_Model: the Accounts widget;
 * - InventoryItem_DiscountRecord_Model: cached record and field values.
 * The class name and isAccountWidgetPermitted() are also the stored link handler of the Accounts widget.
 */
class InventoryItem_Discount_Model
{
    public const SECTION_PRODUCTS = InventoryItem_DiscountMatrix_Model::SECTION_PRODUCTS;
    public const SECTION_SERVICES = InventoryItem_DiscountMatrix_Model::SECTION_SERVICES;
    public const DEFAULT_KEY = InventoryItem_DiscountMatrix_Model::DEFAULT_KEY;
    public const DEFAULT_MODULES = InventoryItem_DiscountSettings_Model::DEFAULT_MODULES;
    public const PARENT_ACCOUNT_FIELD = InventoryItem_DiscountDocument_Model::PARENT_ACCOUNT_FIELD;
    public const REQUEST_RECALCULATE = InventoryItem_DiscountApplier_Model::REQUEST_RECALCULATE;
    public const STATUS_FIELDS = InventoryItem_DiscountSettings_Model::STATUS_FIELDS;
    public const SOURCE_MATRIX = InventoryItem_DiscountResolver_Model::SOURCE_MATRIX;
    public const SOURCE_EXCEPTION = InventoryItem_DiscountResolver_Model::SOURCE_EXCEPTION;
    public const EXCEPTION_SCOPES = InventoryItem_DiscountExceptions_Model::EXCEPTION_SCOPES;
    public const EXCEPTION_TARGETS = InventoryItem_DiscountExceptions_Model::EXCEPTION_TARGETS;
    public const EXCEPTION_STATES = InventoryItem_DiscountExceptions_Model::EXCEPTION_STATES;
    public const DATE_FIELDS = InventoryItem_DiscountDocument_Model::DATE_FIELDS;
    public const REQUEST_DOCUMENT_DATE = InventoryItem_DiscountDocument_Model::REQUEST_DOCUMENT_DATE;

    /**
     * @see InventoryItem_DiscountSettings_Model::setSuspended()
     */
    public static function setSuspended(bool $suspended): void
    {
        InventoryItem_DiscountSettings_Model::setSuspended($suspended);
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::isSuspended()
     */
    public static function isSuspended(): bool
    {
        return InventoryItem_DiscountSettings_Model::isSuspended();
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::isEnabledForModule()
     */
    public static function isEnabledForModule(string $parentModule): bool
    {
        return InventoryItem_DiscountSettings_Model::isEnabledForModule($parentModule);
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::getEnabledModules()
     */
    public static function getEnabledModules(): array
    {
        return InventoryItem_DiscountSettings_Model::getEnabledModules();
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::saveEnabledModules()
     */
    public static function saveEnabledModules(array $modules): void
    {
        InventoryItem_DiscountSettings_Model::saveEnabledModules($modules);
    }

    /**
     * @see InventoryItem_DiscountMatrix_Model::getMatrix()
     */
    public static function getMatrix(): array
    {
        return InventoryItem_DiscountMatrix_Model::getMatrix();
    }

    /**
     * @see InventoryItem_DiscountMatrix_Model::saveMatrix()
     */
    public static function saveMatrix(array $matrix): void
    {
        InventoryItem_DiscountMatrix_Model::saveMatrix($matrix);
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::getStatusField()
     */
    public static function getStatusField(string $module): string
    {
        return InventoryItem_DiscountSettings_Model::getStatusField($module);
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::getStatusValues()
     */
    public static function getStatusValues(string $module): array
    {
        return InventoryItem_DiscountSettings_Model::getStatusValues($module);
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::getLockedStates()
     */
    public static function getLockedStates(): array
    {
        return InventoryItem_DiscountSettings_Model::getLockedStates();
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::getNormalizedLockedStates()
     */
    public static function getNormalizedLockedStates(array $lockedStates): array
    {
        return InventoryItem_DiscountSettings_Model::getNormalizedLockedStates($lockedStates);
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::saveLockedStates()
     */
    public static function saveLockedStates(array $lockedStates): void
    {
        InventoryItem_DiscountSettings_Model::saveLockedStates($lockedStates);
    }

    /**
     * @see InventoryItem_DiscountSettings_Model::isLockedStatus()
     */
    public static function isLockedStatus(string $module, string $status): bool
    {
        return InventoryItem_DiscountSettings_Model::isLockedStatus($module, $status);
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::isParentLocked()
     */
    public static function isParentLocked(int $parentId): bool
    {
        return InventoryItem_DiscountDocument_Model::isParentLocked($parentId);
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::isParentLockedForRequest()
     */
    public static function isParentLockedForRequest(Vtiger_Request $request, int $parentId): bool
    {
        return InventoryItem_DiscountDocument_Model::isParentLockedForRequest($request, $parentId);
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::requireUnlockedParent()
     */
    public static function requireUnlockedParent(int $parentId): void
    {
        InventoryItem_DiscountDocument_Model::requireUnlockedParent($parentId);
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::isRecalculationPermitted()
     */
    public static function isRecalculationPermitted(int $parentId): bool
    {
        return InventoryItem_DiscountDocument_Model::isRecalculationPermitted($parentId);
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::isRecalculationAvailable()
     */
    public static function isRecalculationAvailable(int $parentId): bool
    {
        return InventoryItem_DiscountDocument_Model::isRecalculationAvailable($parentId);
    }

    /**
     * @see InventoryItem_DiscountResolver_Model::decide()
     */
    public static function decide(int $productId, int $accountId, string $parentModule, float $quantity = 1.0, string $date = ''): ?array
    {
        return InventoryItem_DiscountResolver_Model::decide($productId, $accountId, $parentModule, $quantity, $date);
    }

    /**
     * @see InventoryItem_DiscountResolver_Model::getItemLimit()
     */
    public static function getItemLimit(int $productId, int $accountId, string $parentModule, float $quantity, string $date): ?array
    {
        return InventoryItem_DiscountResolver_Model::getItemLimit($productId, $accountId, $parentModule, $quantity, $date);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::getExceptions()
     */
    public static function getExceptions(array $filter = []): array
    {
        return InventoryItem_DiscountExceptions_Model::getExceptions($filter);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::getException()
     */
    public static function getException(int $id): ?array
    {
        return InventoryItem_DiscountExceptions_Model::getException($id);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::saveException()
     */
    public static function saveException(array $data): int
    {
        return InventoryItem_DiscountExceptions_Model::saveException($data);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::deleteException()
     */
    public static function deleteException(int $id): void
    {
        InventoryItem_DiscountExceptions_Model::deleteException($id);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::setExceptionActive()
     */
    public static function setExceptionActive(int $id, bool $active): void
    {
        InventoryItem_DiscountExceptions_Model::setExceptionActive($id, $active);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::getExceptionState()
     */
    public static function getExceptionState(array $exception, string $date = ''): string
    {
        return InventoryItem_DiscountExceptions_Model::getExceptionState($exception, $date);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::getExceptionLabel()
     */
    public static function getExceptionLabel(array $exception): string
    {
        return InventoryItem_DiscountExceptions_Model::getExceptionLabel($exception);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::getExceptionScopeLabel()
     */
    public static function getExceptionScopeLabel(array $exception): string
    {
        return InventoryItem_DiscountExceptions_Model::getExceptionScopeLabel($exception);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::getExceptionTargetLabel()
     */
    public static function getExceptionTargetLabel(array $exception): string
    {
        return InventoryItem_DiscountExceptions_Model::getExceptionTargetLabel($exception);
    }

    /**
     * @see InventoryItem_DiscountExceptions_Model::getExceptionSourceLabel()
     */
    public static function getExceptionSourceLabel(array $exception): string
    {
        return InventoryItem_DiscountExceptions_Model::getExceptionSourceLabel($exception);
    }

    /**
     * @see InventoryItem_DiscountAccountOverview_Model::getAccountOverview()
     */
    public static function getAccountOverview(int $accountId, string $date = ''): array
    {
        return InventoryItem_DiscountAccountOverview_Model::getAccountOverview($accountId, $date);
    }

    /**
     * @see InventoryItem_DiscountAccountOverview_Model::getAccountFieldLabel()
     */
    public static function getAccountFieldLabel(): string
    {
        return InventoryItem_DiscountAccountOverview_Model::getAccountFieldLabel();
    }

    /**
     * @see InventoryItem_DiscountAccountOverview_Model::hasAccountOverview()
     */
    public static function hasAccountOverview(): bool
    {
        return InventoryItem_DiscountAccountOverview_Model::hasAccountOverview();
    }

    /**
     * @see InventoryItem_DiscountAccountOverview_Model::isAccountWidgetPermitted()
     */
    public static function isAccountWidgetPermitted(Vtiger_LinkData $linkData): bool
    {
        return InventoryItem_DiscountAccountOverview_Model::isAccountWidgetPermitted($linkData);
    }

    /**
     * @see InventoryItem_DiscountAccountOverview_Model::isExceptionManagementPermitted()
     */
    public static function isExceptionManagementPermitted(): bool
    {
        return InventoryItem_DiscountAccountOverview_Model::isExceptionManagementPermitted();
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::getDocumentDate()
     */
    public static function getDocumentDate(int $parentId, ?Vtiger_Request $request = null): string
    {
        return InventoryItem_DiscountDocument_Model::getDocumentDate($parentId, $request);
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::getDocumentDateField()
     */
    public static function getDocumentDateField(string $module): string
    {
        return InventoryItem_DiscountDocument_Model::getDocumentDateField($module);
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::getAccountIdForParent()
     */
    public static function getAccountIdForParent(int $parentId): int
    {
        return InventoryItem_DiscountDocument_Model::getAccountIdForParent($parentId);
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::getAccountIdForRequest()
     */
    public static function getAccountIdForRequest(Vtiger_Request $request, int $parentId = 0): int
    {
        return InventoryItem_DiscountDocument_Model::getAccountIdForRequest($request, $parentId);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::saveAutoDiscount()
     */
    public static function saveAutoDiscount(int $inventoryItemId, ?array $decision): void
    {
        InventoryItem_DiscountApplier_Model::saveAutoDiscount($inventoryItemId, $decision);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::applyDecision()
     */
    public static function applyDecision(array|ArrayAccess|Vtiger_Base_Model &$item, ?array $decision, bool $overwriteDiscount): void
    {
        InventoryItem_DiscountApplier_Model::applyDecision($item, $decision, $overwriteDiscount);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::getItemDetails()
     */
    public static function getItemDetails(int $productId, int $accountId, string $parentModule, float $quantity = 1.0, string $date = ''): array
    {
        return InventoryItem_DiscountApplier_Model::getItemDetails($productId, $accountId, $parentModule, $quantity, $date);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::applyToItemWithoutDiscount()
     */
    public static function applyToItemWithoutDiscount(array|ArrayAccess|Vtiger_Base_Model &$item): ?array
    {
        return InventoryItem_DiscountApplier_Model::applyToItemWithoutDiscount($item);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::isQuantityChanged()
     */
    public static function isQuantityChanged(array $storedItem, int $productId, float $quantity): bool
    {
        return InventoryItem_DiscountApplier_Model::isQuantityChanged($storedItem, $productId, $quantity);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::applyQuantityChange()
     */
    public static function applyQuantityChange(array|ArrayAccess|Vtiger_Base_Model &$item, array $storedItem, int $accountId, string $parentModule, string $date): ?array
    {
        return InventoryItem_DiscountApplier_Model::applyQuantityChange($item, $storedItem, $accountId, $parentModule, $date);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::applyQuantityChangeForParent()
     */
    public static function applyQuantityChangeForParent(array|ArrayAccess|Vtiger_Base_Model &$item, array $storedItem): ?array
    {
        return InventoryItem_DiscountApplier_Model::applyQuantityChangeForParent($item, $storedItem);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::recalculateItems()
     */
    public static function recalculateItems(int $parentId, int $accountId, bool $save, string $date = ''): array
    {
        return InventoryItem_DiscountApplier_Model::recalculateItems($parentId, $accountId, $save, $date);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::recalculateItemsOnSave()
     */
    public static function recalculateItemsOnSave(CRMEntity $entity): ?array
    {
        return InventoryItem_DiscountApplier_Model::recalculateItemsOnSave($entity);
    }

    /**
     * @see InventoryItem_DiscountDocument_Model::isEntityLocked()
     */
    public static function isEntityLocked(CRMEntity $entity): bool
    {
        return InventoryItem_DiscountDocument_Model::isEntityLocked($entity);
    }

    /**
     * @see InventoryItem_DiscountApplier_Model::isAutomatic()
     */
    public static function isAutomatic(array|InventoryItem_Record_Model $item): bool
    {
        return InventoryItem_DiscountApplier_Model::isAutomatic($item);
    }

    /**
     * @see InventoryItem_DiscountResolver_Model::getSourceLabel()
     */
    public static function getSourceLabel(?string $source): string
    {
        return InventoryItem_DiscountResolver_Model::getSourceLabel($source);
    }

    /**
     * @see InventoryItem_DiscountMatrix_Model::isMatrixEmpty()
     */
    public static function isMatrixEmpty(): bool
    {
        return InventoryItem_DiscountMatrix_Model::isMatrixEmpty();
    }

    /**
     * @see InventoryItem_DiscountMatrix_Model::isPicklistField()
     */
    public static function isPicklistField(string $module, string $fieldName): bool
    {
        return InventoryItem_DiscountMatrix_Model::isPicklistField($module, $fieldName);
    }

    /**
     * @see InventoryItem_DiscountMatrix_Model::getPicklistFields()
     */
    public static function getPicklistFields(string $module): array
    {
        return InventoryItem_DiscountMatrix_Model::getPicklistFields($module);
    }

    /**
     * @see InventoryItem_DiscountMatrix_Model::getSectionFieldKeys()
     */
    public static function getSectionFieldKeys(): array
    {
        return InventoryItem_DiscountMatrix_Model::getSectionFieldKeys();
    }
}
