<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

abstract class Core_Install_Model extends Core_DatabaseData_Model
{
    public const DOCUMENTS_RELATED_LIST = ['', 'Documents', 'Documents', 'add,select', 'get_related_list',];
    public const EMAILS_RELATED_LIST = ['', 'ITS4YouEmails', 'ITS4YouEmails', 'select', 'get_related_list',];
    public const APPOINTMENTS_RELATED_LIST = ['', 'Appointments', 'Appointments', 'select', 'get_related_list',];
    public static array $blockKeySkippedForUpdate = ['sequence'];
    /**
     * @var array
     */
    public static array $blocks = [];
    /**
     * @var array
     */
    public static array $blocksConfig = [];
    /**
     * @var array
     */
    public static array $blocksConfigDefault = [
        'LBL_SYSTEM_INFORMATION' => [
            'name' => 'System',
        ],
        'LBL_CUSTOM_INFORMATION' => [
            'name' => 'Base',
        ],
        'LBL_DESCRIPTION_INFORMATION' => [
            'name' => 'Base',
        ],
        'LBL_ADDRESS_INFORMATION' => [
            'name' => 'Address',
        ],
        'LBL_VENDOR_ADDRESS_INFORMATION' => [
            'name' => 'Address',
        ],
        'LBL_ITEM_DETAILS' => [
            'name' => 'InventoryItem',
        ],
    ];
    public static array $fieldKeySkippedForUpdate = [
        'presence',
        'quickcreate',
        'quicksequence',
        'masseditable',
        'summaryfield',
        'summaryfieldsequence',
        'headerfield',
        'headerfieldsequence',
        'filter',
        'filter_sequence',
        'sequence',
        'block',
    ];

    /**
     * @var array
     */
    public static array $fieldsConfig = [];
    /**
     * @var array
     */
    public static array $fieldsConfigDefault = [
        'LBL_SYSTEM_INFORMATION' => [
            'source' => [
                'name' => 'source',
                'uitype' => 1,
                'column' => 'source',
                'table' => 'vtiger_crmentity',
                'label' => 'Source',
                'readonly' => 1,
                'presence' => 2,
                'typeofdata' => 'V~O',
                'quickcreate' => 3,
                'displaytype' => 2,
                'masseditable' => 0,
                'summaryfield' => 0,
            ],
            'createdtime' => [
                'name' => 'createdtime',
                'uitype' => 70,
                'column' => 'createdtime',
                'table' => 'vtiger_crmentity',
                'label' => 'Created Time',
                'readonly' => 1,
                'presence' => 0,
                'typeofdata' => 'DT~O',
                'quickcreate' => 3,
                'displaytype' => 2,
                'masseditable' => 0,
                'summaryfield' => 0,
            ],
            'modifiedtime' => [
                'name' => 'modifiedtime',
                'uitype' => 70,
                'column' => 'modifiedtime',
                'table' => 'vtiger_crmentity',
                'label' => 'Modified Time',
                'readonly' => 1,
                'presence' => 0,
                'typeofdata' => 'DT~O',
                'quickcreate' => 3,
                'displaytype' => 2,
                'masseditable' => 0,
                'summaryfield' => 0,
            ],
            'creator_user_id' => [
                'column' => 'creator_user_id',
                'label' => 'Created By',
                'uitype' => 52,
                'typeofdata' => 'V~O',
                'displaytype' => 2,
                'table' => 'vtiger_crmentity',
            ],
            'modifiedby' => [
                'column' => 'modifiedby',
                'label' => 'Last Modified By',
                'uitype' => 52,
                'typeofdata' => 'V~O',
                'displaytype' => 2,
                'table' => 'vtiger_crmentity',
            ],
        ],
    ];
    public static array $fieldsDescription = [
        'description' => [
            'label' => 'Description',
            'name' => 'description',
            'table' => 'vtiger_crmentity',
            'column' => 'description',
            'uitype' => 19,
            'readonly' => 1,
            'presence' => 2,
            'typeofdata' => 'V~O',
            'quickcreate' => 1,
            'displaytype' => 1,
            'masseditable' => 1,
            'summaryfield' => 0,
        ],
    ];
    /**
     * @var array
     */
    public static array $fieldsItemDetails = [
        'region_id' => [
            'name' => 'region_id',
            'uitype' => 29,
            'column' => 'region_id',
            'label' => 'Tax Region',
            'readonly' => 0,
            'presence' => 0,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 0,
            'picklist_values' => [],
            'ajaxeditable' => 0,
        ],
        'currency_id' => [
            'name' => 'currency_id',
            'uitype' => 117,
            'column' => 'currency_id',
            'label' => 'Currency',
            'readonly' => 1,
            'presence' => 0,
            'typeofdata' => 'I~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'ajaxeditable' => 0,
        ],
        'pricebookid' => [
            'name' => 'pricebookid',
            'uitype' => 10,
            'column' => 'pricebookid',
            'label' => 'Price Book',
            'readonly' => 0,
            'presence' => 0,
            'typeofdata' => 'I~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 0,
            'related_modules' => [
                'PriceBooks',
            ],
            'ajaxeditable' => 0,
        ],
        'subtotal' => [
            'name' => 'subtotal',
            'uitype' => 72,
            'column' => 'subtotal',
            'label' => 'Sub Total',
            'readonly' => 1,
            'presence' => 0,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 3,
            'masseditable' => 1,
            'ajaxeditable' => 0,
        ],
        'discount_amount' => [
            'name' => 'discount_amount',
            'uitype' => 72,
            'column' => 'discount_amount',
            'label' => 'Discount Amount',
            'readonly' => 1,
            'presence' => 0,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'ajaxeditable' => 0,
        ],
        'price_after_discount' => [
            'name' => 'price_after_discount',
            'uitype' => 71,
            'column' => 'price_after_discount',
            'generatedtype' => 1,
            'label' => 'Price After Discount',
            'readonly' => 1,
            'presence' => 0,
            'maximumlength' => 100,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'ajaxeditable' => 0,
        ],
        'overall_discount' => [
            'name' => 'overall_discount',
            'uitype' => 7,
            'column' => 'overall_discount',
            'generatedtype' => 1,
            'label' => 'Overall Discount',
            'readonly' => 1,
            'presence' => 0,
            'maximumlength' => 100,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'ajaxeditable' => 0,
        ],
        'overall_discount_amount' => [
            'name' => 'overall_discount_amount',
            'uitype' => 71,
            'column' => 'overall_discount_amount',
            'generatedtype' => 1,
            'label' => 'Overall Discount Amount',
            'readonly' => 1,
            'presence' => 0,
            'maximumlength' => 100,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'ajaxeditable' => 0,
        ],
        'price_after_overall_discount' => [
            'name' => 'price_after_overall_discount',
            'uitype' => 71,
            'column' => 'price_after_overall_discount',
            'generatedtype' => 1,
            'label' => 'Price After Overall Discount',
            'readonly' => 1,
            'presence' => 0,
            'maximumlength' => 100,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 3,
            'masseditable' => 1,
            'ajaxeditable' => 0,
        ],
        'tax_amount' => [
            'name' => 'tax_amount',
            'uitype' => 71,
            'column' => 'tax_amount',
            'generatedtype' => 1,
            'label' => 'Tax Amount',
            'readonly' => 1,
            'presence' => 0,
            'maximumlength' => 100,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'ajaxeditable' => 0,
        ],
        'price_total' => [
            'name' => 'price_total',
            'uitype' => 72,
            'column' => 'price_total',
            'label' => 'Total',
            'readonly' => 1,
            'presence' => 0,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 3,
            'masseditable' => 1,
            'ajaxeditable' => 0,
        ],
        'purchase_cost_amount' => [
            'name' => 'purchase_cost_amount',
            'uitype' => 71,
            'column' => 'purchase_cost_amount',
            'generatedtype' => 1,
            'label' => 'Purchase Cost Amount',
            'readonly' => 1,
            'presence' => 0,
            'maximumlength' => 100,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'summaryfield' => 0,
            'ajaxeditable' => 0,
        ],
        'margin' => [
            'name' => 'margin',
            'uitype' => 9,
            'column' => 'margin',
            'generatedtype' => 1,
            'label' => 'LBL_MARGIN_PCT',
            'readonly' => 1,
            'presence' => 0,
            'maximumlength' => 100,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'summaryfield' => 0,
            'ajaxeditable' => 0,
        ],
        'adjustment' => [
            'name' => 'adjustment',
            'uitype' => 72,
            'column' => 'adjustment',
            'label' => 'Adjustment',
            'readonly' => 1,
            'presence' => 0,
            'typeofdata' => 'NN~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'summaryfield' => 0,
            'ajaxeditable' => 0,
        ],
        'grand_total' => [
            'name' => 'grand_total',
            'uitype' => 72,
            'column' => 'grand_total',
            'label' => 'Grand Total',
            'readonly' => 1,
            'presence' => 2,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'summaryfield' => 0,
            'ajaxeditable' => 0,
        ],
        'margin_amount' => [
            'name' => 'margin_amount',
            'uitype' => 71,
            'column' => 'margin_amount',
            'generatedtype' => 1,
            'label' => 'LBL_MARGIN_AMOUNT',
            'readonly' => 1,
            'presence' => 0,
            'maximumlength' => 100,
            'typeofdata' => 'N~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'summaryfield' => 0,
            'ajaxeditable' => 0,
        ],
        'margin_combined' => [
            'name' => 'margin_combined',
            'uitype' => 1,
            'column' => 'margin_combined',
            'generatedtype' => 1,
            'label' => 'LBL_MARGIN',
            'readonly' => 1,
            'presence' => 0,
            'maximumlength' => 255,
            'typeofdata' => 'V~O',
            'quickcreate' => 3,
            'displaytype' => 1,
            'masseditable' => 1,
            'summaryfield' => 0,
            'ajaxeditable' => 0,
        ],
    ];
    public static array $filterFields = [];
    /**
     * @var array
     */
    public static array $filters = [];
    /**
     * @var array
     */
    public static array $installedModules = [];
    /**
     * @var array
     */
    public static array $modules = [];
    /**
     * Field names displayed in the record header; order maps to headerfieldsequence.
     */
    public array $blocksHeaderFields = [];
    /**
     * Field names used as default list filter columns; order maps to filter_sequence.
     */
    public array $blocksListFields = [];
    /**
     * Field names displayed in quick create; order maps to quicksequence.
     */
    public array $blocksQuickCreateFields = [];
    /**
     * Field names displayed in record summary; order maps to summaryfieldsequence.
     */
    public array $blocksSummaryFields = [];
    public array $popupFields = [];
    /**
     * @var array
     * [name, handler, frequency, module, sequence, description]
     */
    public array $registerCron = [];
    /**
     * [module, type, label, url, icon, sequence, handlerInfo]. A delete: URL removes the registration.
     * @return array
     */
    public array $registerCustomLinks = [];

    /** Composer package names checked by module requirements; no installation is performed. */
    public array $requiredLibraries = [];
    /**
     * Summary widget links in the format
     * [module, label, url, icon, sequence, handlerInfo, legacyLabels].
     */
    public array $registerSummaryWidgets = [];
    public bool $registerDefaultSummaryWidgets = true;
    /**
     * @var array
     * [events, file, class, condition, dependOn, modules]
     */
    public array $registerEventHandler = [];
    /**
     * @var array
     * [ui type => field type]
     */
    public array $registerFieldTypes = [];
    /**
     * @var array
     * [Module, RelatedModule, RelatedLabel, RelatedActions, RelatedFunction]
     */
    public array $registerRelatedLists = [];
    /**
     * @var array
     * [Name, Link, BlockLabel]
     */
    public array $registerSettingsLinks = [];
    /**
     * [name,module,trigger,recurrence,conditions,actions]
     * @var array
     */
    public array $registerWorkflowTasks = [];
    /**
     * @var array
     * [Module, Workflow Name, Workflow Label, Modules JSON]
     */
    public array $registerWorkflows = [];
    public array $relatedListFields = [];
    /**
     * Registers the module in Settings → Customer Portal on install, enable and update (registerCustomerPortalModule()).
     */
    public bool $registerCustomerPortalModule = false;
    public bool $requireInstallTables = true;
    /**
     * @var PearDatabase
     */
    protected PearDatabase $db;
    /**
     * @var string
     */
    protected string $eventType = '';
    /**
     * @var string
     */
    protected string $moduleName = '';
    /**
     * @var string
     */
    protected string $moduleNumbering = '';
    /**
     * @var string
     */
    protected string $parentName = '';

    /**
     * @return void
     */
    abstract public function addCustomLinks(): void;

    /**
     * @return void
     * @throws Exception
     */
    public function addModuleToCustomerPortal()
    {
        $projectTabId = getTabid($this->moduleName);

        // Add module to Customer portal
        if (getTabid('CustomerPortal') && $projectTabId) {
            $checkAlreadyExists = $this->db->pquery('SELECT 1 FROM vtiger_customerportal_tabs WHERE tabid=?', [$projectTabId]);

            if ($checkAlreadyExists && $this->db->num_rows($checkAlreadyExists) < 1) {
                $sequenceQuery = $this->db->pquery('SELECT max(sequence) as maxsequence FROM vtiger_customerportal_tabs', []);
                $sequence = (int)$this->db->query_result($sequenceQuery, 0, 'maxsequence') + 1;

                $this->db->pquery('INSERT INTO vtiger_customerportal_tabs(tabid,visible,sequence) VALUES (?, ?, ?)', [$projectTabId, 1, $sequence]);
                $this->db->pquery('INSERT INTO vtiger_customerportal_prefs(tabid,prefkey,prefvalue) VALUES (?, ?, ?)', [$projectTabId, 'showrelatedinfo', 1]);
            }
        }
    }

    /**
     * @throws Exception
     */
    public function createBlock($blockName)
    {
        $blockParams = $this->getBlockConfig($blockName);
        $moduleName = $this->getModuleName();
        $moduleInstance = $this->getModuleInstance($moduleName);

        if (!empty(self::$blocks[$moduleName][$blockName])) {
            return self::$blocks[$moduleName][$blockName];
        }

        $blockInstance = Vtiger_Block::getInstance($blockName, $moduleInstance);

        if (!$blockInstance) {
            $blockInstance = new Vtiger_Block();
        }

        $blockInstance->label = $blockName;
        $blockInstance->blockuitype = Core_BlockUiType_Model::addBlockUiType($blockParams['name']);

        if (!$this->isBlockKeySkippedForUpdate('sequence')) {
            $blocks = array_flip(array_keys($this->getFieldsConfig()));

            if (isset($blocks[$blockName])) {
                $blockInstance->sequence = $blocks[$blockName] + 1;
            }
        }

        $blockInstance->save($moduleInstance);
        $blockInstance->getBlockTable()->updateData(
            [
                'blockuitype' => $blockInstance->blockuitype,
                'sequence' => $blockInstance->sequence,
            ],
            [
                'blockid' => $blockInstance->id,
            ],
        );

        self::$blocks[$moduleName][$blockName] = $blockInstance;

        return $blockInstance;
    }

    /**
     * @param string $fieldName
     * @param array $fieldParams
     *
     * @return Vtiger_Field_Model|bool
     * @throws Exception
     */
    public function createField(string $fieldName, array $fieldParams): Vtiger_Field_Model|bool
    {
        $fieldInstance = $this->getFieldInstance($fieldName);

        foreach ($fieldParams as $fieldParamName => $fieldParam) {
            if ($fieldInstance->getId() && $this->isFieldKeySkippedForUpdate($fieldParamName)) {
                continue;
            }

            $fieldInstance->$fieldParamName = $fieldParam;
        }

        $fieldInstance->save($fieldInstance->block);
        $fieldInstance->getFieldTable()->updateData(
            [
                'block' => $fieldInstance->getBlockId(),
                'tablename' => $fieldInstance->table,
                'columnname' => $fieldInstance->column,
                'presence' => $fieldInstance->presence,
                'displaytype' => $fieldInstance->displaytype,
                'sequence' => $fieldInstance->sequence,
                'isunique' => $fieldInstance->isunique,
            ],
            [
                'fieldid' => $fieldInstance->id,
            ],
        );

        if (Core_AmountCurrency_Helper::isAmountCurrencyUIType($fieldInstance->uitype)) {
            $this->createAmountCurrencyFields($fieldInstance, $fieldParams);
        }

        return $fieldInstance;
    }

    /**
     * Creates the companion fields and column of an amount with its own currency (uitype 35): the hidden fields
     * <name>_currency_id (uitype 117) and <name>_conversion_rate, and the column <column>_base with the amount in
     * the base currency, all in the table of the amount. Safe to run again: existing fields and columns stay.
     *
     * @param Vtiger_Field_Model $amountField Saved amount field
     * @param array              $fieldParams Parameters the amount field was created with
     * @return void
     * @throws Exception
     */
    public function createAmountCurrencyFields(Vtiger_Field_Model $amountField, array $fieldParams): void
    {
        $companionParams = [
            'table' => $amountField->table,
            'block' => $fieldParams['block'] ?? $amountField->block,
            'module' => $fieldParams['module'] ?? null,
            'displaytype' => 3,
            'quickcreate' => 1,
            'masseditable' => 0,
            'presence' => 2,
        ];

        $this->createField(Core_AmountCurrency_Helper::getCurrencyName($amountField->name), array_merge($companionParams, [
            'uitype' => Vtiger_Field_Model::UITYPE_CURRENCY_CODE,
            'column' => Core_AmountCurrency_Helper::getCurrencyName($amountField->column),
            'columntype' => 'int(19)',
            'label' => 'Currency',
            'typeofdata' => 'I~O',
        ]));
        $this->createField(Core_AmountCurrency_Helper::getRateName($amountField->name), array_merge($companionParams, [
            'uitype' => Vtiger_Field_Model::UITYPE_NUMERIC,
            'column' => Core_AmountCurrency_Helper::getRateName($amountField->column),
            'columntype' => 'decimal(12,5)',
            'label' => 'Conversion Rate',
            'typeofdata' => 'N~O',
        ]));
        $this->getTable($amountField->table, null)->createColumn(
            Core_AmountCurrency_Helper::getBaseColumnName($amountField->column),
            'decimal(25,8) DEFAULT NULL'
        );
        $this->updateAmountCurrencyValues((string)$amountField->table, (string)$amountField->column);
        Core_AmountCurrency_Model::clearCache();
    }

    /**
     * Fills the currency, the rate and the base amount of existing amounts that have none yet, e.g. after an
     * existing currency field became uitype 35: missing currency → base currency, missing rate → current rate
     * of the currency, base amount = amount / rate. Rows with values stay unchanged, so it is safe to run again.
     * A module that converts a field with a known currency per record sets currency and rate in its migrate().
     *
     * @param string $tableName  Table of the amount
     * @param string $columnName Amount column
     * @return void
     */
    public function updateAmountCurrencyValues(string $tableName, string $columnName): void
    {
        $currencyColumn = Core_AmountCurrency_Helper::getCurrencyName($columnName);
        $rateColumn = Core_AmountCurrency_Helper::getRateName($columnName);
        $baseColumn = Core_AmountCurrency_Helper::getBaseColumnName($columnName);

        $this->db->pquery(
            sprintf('UPDATE %s SET %s = ? WHERE %s IS NOT NULL AND (%s IS NULL OR %s = 0)', $tableName, $currencyColumn, $columnName, $currencyColumn, $currencyColumn),
            [(int)CurrencyField::getDBCurrencyId()]
        );
        $this->db->pquery(
            sprintf(
                'UPDATE %1$s LEFT JOIN vtiger_currency_info ON vtiger_currency_info.id = %1$s.%2$s SET %1$s.%3$s = COALESCE(vtiger_currency_info.conversion_rate, 1) WHERE %1$s.%4$s IS NOT NULL AND (%1$s.%3$s IS NULL OR %1$s.%3$s = 0)',
                $tableName,
                $currencyColumn,
                $rateColumn,
                $columnName
            ),
            []
        );
        $this->db->pquery(
            sprintf('UPDATE %1$s SET %2$s = CASE WHEN %3$s > 0 THEN %4$s / %3$s ELSE %4$s END WHERE %4$s IS NOT NULL AND %2$s IS NULL', $tableName, $baseColumn, $rateColumn, $columnName),
            []
        );
    }

    /**
     * @param string $fieldName
     * @param bool   $checkUsage
     *
     * @return bool
     */
    public function deleteField(string $fieldName, bool $checkUsage = false): bool
    {
        $moduleModel = Vtiger_Module_Model::getInstance($this->getModuleName());

        if (!$moduleModel) {
            return false;
        }

        $fieldModel = Vtiger_Field_Model::getInstance($fieldName, $moduleModel);

        if (!$fieldModel) {
            return false;
        }

        $fieldModel->delete($checkUsage);

        return true;
    }

    public function createFilter($filterName, $moduleInstance)
    {
        $moduleName = $moduleInstance->name;

        if (!empty(self::$filters[$filterName][$moduleName])) {
            return self::$filters[$filterName][$moduleName];
        }

        self::logSuccess('Filter create: ' . $moduleName . ':' . $filterName);

        $filterInstance = Vtiger_Filter::getInstance($filterName, $moduleInstance);

        if (!$filterInstance) {
            $filterInstance = new Vtiger_Filter();
            $filterInstance->creating = true;
        }

        $filterInstance->name = $filterName;
        $filterInstance->isdefault = true;
        $filterInstance->save($moduleInstance);

        self::$filters[$filterName][$moduleName] = $filterInstance;

        return $filterInstance;
    }

    /**
     * @param string $moduleName
     *
     * @return false|Vtiger_Module
     * @throws Exception
     */
    public function createModule(string $moduleName): Vtiger_Module|bool
    {
        if (isset(self::$modules[$moduleName])) {
            return self::$modules[$moduleName];
        }

        $moduleFocus = CRMEntity::getInstance($moduleName);

        $entity = !empty($moduleFocus->isEntity) ? 1 : 0;
        $baseTableId = $moduleFocus->table_index ?? '';
        $baseTable = $moduleFocus->table_name ?? '';
        $label = $moduleFocus->moduleLabel ?? '';
        $name = $moduleFocus->moduleName ?? '';
        $parent = $moduleFocus->parentName ?? '';
        $cfTable = $moduleFocus->customFieldTable[0] ?? '';
        $groupRelTable = $moduleFocus->groupFieldTable[0] ?? '';
        $version = $moduleFocus->moduleVersion;
        $ownedBy = $moduleFocus->ownedBy;

        if (!empty($entity) && empty($baseTableId)) {
            self::logError('Empty base table ID');
            die('Empty base table ID');
        }

        if (!empty($entity) && empty($baseTable)) {
            self::logError('Empty base table ID');
            die('Empty base table');
        }

        if (empty($label)) {
            self::logInfo('Dynamic created label');

            $label = str_replace('ITS', '', $name);
            $label = str_replace('4You', '', $label);
        }

        if (!empty($baseTable) && empty($cfTable)) {
            self::logInfo('Dynamic custom field table');

            $cfTable = $baseTable . 'cf';
        }

        if (!empty($baseTable) && empty($groupRelTable)) {
            self::logInfo('Dynamic group relation table');

            $groupRelTable = $baseTable . 'grouprel';
        }

        $crmVersion = Vtiger_Version::current();
        $moduleInstance = Vtiger_Module::getInstance($name);

        if (!$moduleInstance) {
            $moduleInstance = new Vtiger_Module();

            self::logSuccess('Module creating');
        } else {
            self::logSuccess('Module Updating');
        }

        $moduleInstance->name = $name;
        $moduleInstance->parent = $parent;
        $moduleInstance->label = $label;
        $moduleInstance->version = $version;
        $moduleInstance->minversion = $crmVersion;
        $moduleInstance->maxversion = $crmVersion;
        $moduleInstance->isentitytype = $entity;
        $moduleInstance->basetable = $baseTable;
        $moduleInstance->basetableid = $baseTableId;
        $moduleInstance->customtable = $cfTable;
        $moduleInstance->grouptable = $groupRelTable;
        $moduleInstance->ownedby = $ownedBy;
        $moduleInstance->save();

        $this->getTable('vtiger_tab', 'tabid')->updateData([
            'version' => $moduleInstance->version,
            'parent' => $moduleInstance->parent,
            'tablabel' => $moduleInstance->label,
            'isentitytype' => $moduleInstance->isentitytype,
            'ownedby' => $moduleInstance->ownedby,
        ], [
            'tabid' => $moduleInstance->id,
        ]);

        self::$modules[$moduleName] = $moduleInstance;

        return $moduleInstance;
    }

    /**
     * @throws Exception
     */
    public function createPicklistTable(string $table, string $tableId, string $columnName): void
    {
        if (empty($tableId)) {
            $tableId = $columnName . 'id';
        }

        if (empty($table)) {
            $tableId = 'vtiger_' . $columnName;
        }

        self::getTableInstance($table, $tableId)
            ->createTable()
            ->createColumn($columnName, 'VARCHAR(200) NOT NULL')
            ->createColumn('presence', 'INT (1) NOT NULL DEFAULT 1')
            ->createColumn('picklist_valueid', 'INT NOT NULL DEFAULT \'0\'')
            ->createColumn('sortorderid', 'INT DEFAULT \'0\'')
            ->createColumn('color', 'VARCHAR(10)')
            ->createKey('PRIMARY KEY IF NOT EXISTS (' . $tableId . ')')
            ->deleteDuplicates($columnName)
            ->createKey('UNIQUE KEY IF NOT EXISTS ' . $columnName . '_' . $columnName . '_idx (' . $columnName . ')');
    }

    /**
     * @return void
     */
    abstract public function deleteCustomLinks(): void;

    /**
     * @return void
     * @throws Exception
     */
    public function deleteModule(): void
    {
        $moduleName = $this->moduleName;
        $moduleInstance = Vtiger_Module::getInstance($moduleName);
        $moduleFocus = CRMEntity::getInstance($moduleName);

        if ($moduleInstance) {
            self::logError('Delete records, fields, blocks, related lists');
            $this->db->pquery('DELETE FROM vtiger_crmentity WHERE setype=?', [$moduleName]);
            $this->db->pquery('DELETE FROM vtiger_field WHERE tabid=?', [getTabid($moduleName)]);
            $this->db->pquery('DELETE FROM vtiger_blocks WHERE tabid=?', [getTabid($moduleName)]);
            $this->db->pquery('DELETE FROM vtiger_relatedlists WHERE tabid=? OR related_tabid=?', [getTabid($moduleName), getTabid($moduleName)]);

            self::logError('Delete picklist values');
            $picklistTables = [];

            foreach ($this->getBlocks() as $blockName => $blockInfo) {
                foreach ($blockInfo as $fieldName => $fieldInfo) {
                    if (!empty($fieldInfo['picklist_values'])) {
                        self::logError('Delete picklist values: ' . $fieldName);

                        $picklistTables[] = 'vtiger_' . $fieldName;
                        $this->db->pquery('DELETE FROM vtiger_picklist WHERE name=?', [$fieldName]);
                    }
                }
            }

            self::logError('Delete module tables');
            $moduleTables = [];

            if (!empty($moduleInstance->basetable)) {
                $cfTable = $moduleFocus->customFieldTable[0];
                $moduleTables = [
                    $moduleInstance->basetable,
                    $moduleInstance->basetable . '_seq',
                    $cfTable,
                    $cfTable . '_seq',
                ];
            }

            self::logError('Delete filter');
            Vtiger_Filter::deleteForModule($moduleInstance);

            self::logError('Delete module');
            $moduleInstance->delete();

            self::logError('Drop tables');
            $dropTables = array_merge($this->getTables(), $moduleTables, $picklistTables);

            self::logSuccess($dropTables);

            $this->db->pquery('SET FOREIGN_KEY_CHECKS=0');

            foreach ($dropTables as $dropTable) {
                $this->db->pquery('DROP TABLE IF EXISTS ' . $dropTable);
            }

            self::logSuccess('Module deleted');
        }
    }

    public function getBlockConfig($block): array
    {
        $moduleName = $this->getModuleName();

        if (!empty(self::$blocksConfig[$moduleName][$block])) {
            return self::$blocksConfig[$moduleName][$block];
        }

        return self::$blocksConfigDefault[$block] ?? ['name' => 'Base'];
    }

    /**
     * @return array
     * @throws Exception
     */
    abstract public function getBlocks(): array;

    public function getFieldInstance($fieldName)
    {
        $moduleName = $this->getModuleName();
        $moduleInstance = $this->getModuleInstance($moduleName);
        $fieldInstance = Vtiger_Field_Model::getInstance($fieldName, $moduleInstance);

        if (!$fieldInstance) {
            $fieldInstance = new Vtiger_Field_Model();
        }

        $fieldInstance->name = $fieldName;
        $fieldInstance->column = $fieldName;

        return $fieldInstance;
    }

    public function getFieldsConfig(): array
    {
        $moduleName = $this->getModuleName();

        if (!empty(self::$fieldsConfig[$moduleName])) {
            return self::$fieldsConfig[$moduleName];
        }

        return [];
    }

    public function getFilterField($fieldName, $referenceModule = '', $referenceField = ''): Vtiger_Field_Model|false
    {
        $moduleName = $this->getModuleName();
        $module = $this->getModuleInstance($moduleName);

        if (!empty($referenceField)) {
            $module = Vtiger_Module_Model::getInstance($referenceModule);

            if ($module) {
                $field = Vtiger_Field_Model::getInstance($referenceField, $module);

                if ($field) {
                    $field->set('name', sprintf('(%s ; (%s) %s)', $fieldName, $referenceModule, $referenceField));

                    return $field;
                }
            }

            return false;
        }

        return Vtiger_Field_Model::getInstance($fieldName, $module);
    }

    public function getFilters(): array
    {
        return self::$filterFields[$this->getModuleName()] ?? [];
    }

    /**
     * @param string $eventType
     * @param string $moduleName
     *
     * @return self
     */
    public static function getInstance(string $eventType, string $moduleName): self
    {
        $class = $moduleName . '_Install_Model';

        $instance = new $class();
        $instance->eventType = $eventType;
        $instance->moduleName = $moduleName;
        $instance->db = PearDatabase::getInstance();

        return $instance;
    }

    public function getModuleInstance($moduleName): object
    {
        return self::$modules[$moduleName];
    }

    /**
     * @return string
     */
    public function getModuleName(): string
    {
        return $this->moduleName;
    }

    /**
     * @return array
     */
    abstract public function getTables(): array;

    /**
     * @param string $module
     * @param string $name
     * @return bool
     */
    public function hasWorkflowTask(string $module, string $name): bool
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT 1 FROM com_vtiger_workflows WHERE module_name=? AND workflowname=?', [$module, $name]);

        return $db->num_rows($result) > 0;
    }

    /**
     * @throws Exception
     */
    public function install()
    {
        require_once 'include/utils/utils.php';
        require_once 'vtlib/Vtiger/Module.php';
        require_once 'vtlib/Vtiger/Cron.php';
        require_once 'modules/ModComments/ModComments.php';
        require_once 'modules/ModTracker/ModTracker.php';

        switch ($this->eventType) {
            case 'module.postinstall':
            case 'module.enabled':
            case 'module.postupdate':
                $this->addCustomLinks();
                $this->updateSummaryWidgets();
                $this->registerCustomerPortalModule();
                break;
            case 'module.preupdate':
                $this->deleteCustomLinks();
                break;
            case 'module.disabled':
                $this->deleteCustomLinks();
                break;
            case 'module.preuninstall':
                $this->updateSummaryWidgets(false);
                $this->deleteCustomLinks();
                break;
        }
    }

    /**
     * Registers the module in Settings → Customer Portal when the install model declares it
     * ($registerCustomerPortalModule): hidden and without fields until the administrator turns it on. A registered
     * module keeps its portal settings.
     *
     * @return void
     */
    public function registerCustomerPortalModule(): void
    {
        if ($this->registerCustomerPortalModule) {
            Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->addPortalModule($this->getModuleName());
        }
    }

    /**
     * @return void
     * @throws Exception
     * @throws Exception
     */
    public function installModule()
    {
        if ($this->isInstalledModule()) {
            return;
        }

        if ($this->isRequiredInstallTables()) {
            $this->installTables();
        }

        self::logSuccess('Install tables');

        $currentUser = Users_Record_Model::getCurrentUserModel();
        $moduleName = $this->getModuleName();

        self::logSuccess('Module create');

        $moduleInstance = $this->createModule($moduleName);

        self::logSuccess('Module created');

        $moduleInstance->setDefaultSharing();

        self::logSuccess('Sharing Access Setup');

        $moduleInstance->initWebservice();

        self::logSuccess('Webservice Setup');

        $this->retrieveBlocks();
        $this->retrieveFilters();

        if (!empty($this->getFieldsConfig())) {
            $moduleInstance->initTables($moduleInstance->basetable, $moduleInstance->basetableid);
            $entityIdentifiers = [];

            foreach ($this->getFieldsConfig() as $block => $fields) {
                self::logSuccess('Block create: ' . $block);
                $fieldSequence = 0;
                $blockInstance = $this->createBlock($block);

                foreach ($fields as $fieldName => $fieldParams) {
                    if (empty($fieldName)) {
                        continue;
                    }

                    self::logSuccess('Field create: ' . $fieldName);

                    $fieldSequence++;
                    $fieldParams['sequence'] = $fieldParams['sequence'] ?? $fieldSequence;
                    $fieldParams['table'] = $fieldParams['table'] ?? $moduleInstance->basetable;
                    $fieldParams['block'] = $blockInstance;
                    $fieldParams['module'] = $moduleInstance;

                    $fieldExistsBeforeInstall = (bool)$this->getFieldInstance($fieldName)->getId();
                    $fieldInstance = $this->createField($fieldName, $fieldParams);

                    self::logSuccess($fieldInstance);

                    if (!empty($fieldParams['picklist_values'])) {
                        $picklistValues = $fieldParams['picklist_values'];

                        self::logSuccess('Picklist values create: ' . $fieldName);
                        self::logSuccess($picklistValues);

                        $picklistTable = 'vtiger_' . $fieldName;
                        $currentPicklistValues = [];
                        $overwritePicklistValues = !empty($fieldParams['picklist_overwrite']);

                        if (!$this->shouldAddPicklistValues($fieldExistsBeforeInstall, $overwritePicklistValues)) {
                            self::logInfo('Picklist values skipped during upgrade: ' . $fieldName);
                        } elseif ($overwritePicklistValues) {
                            $fieldInstance->deletePicklistValues();
                            $fieldInstance->setPicklistValues($picklistValues);
                        } else {
                            // Required current user disable for install
                            if ($currentUser->getId() && Vtiger_Utils::checkTable($picklistTable)) {
                                $currentPicklistValues = $fieldInstance->getPicklistValues();
                            }

                            foreach ($picklistValues as $picklistKey => $picklistValue) {
                                $picklistName = is_array($picklistValue) ? $picklistValue[0] : $picklistValue;

                                if (!isset($currentPicklistValues[$picklistName])) {
                                    $fieldInstance->setPicklistValues([$picklistKey => $picklistValue]);
                                }
                            }
                        }
                    }

                    if (!empty($fieldParams['related_modules'])) {
                        $relatedModules = $fieldParams['related_modules'];

                        self::logSuccess('Related modules create: ' . $fieldName . ' - ' . implode(',', $relatedModules));

                        foreach ($relatedModules as $relatedModule => $relatedLabel) {
                            if (!is_numeric($relatedModule)) {
                                $relModule = Vtiger_Module::getInstance($relatedModule);

                                $relModule->unsetRelatedList($moduleInstance, $relatedLabel, 'get_dependents_list');
                            }

                            $fieldInstance->setRelatedModules([$relatedModule => $relatedLabel]);
                        }
                    }

                    if (isset($fieldParams['filter'])) {
                        self::logSuccess('Filter field config: ' . $fieldName);

                        $filterSequence = $fieldParams['filter_sequence'] ?: 0;
                        $this->setFilterField('All', $fieldInstance, $filterSequence);
                    }

                    if (isset($fieldParams['entity_identifier'])) {
                        self::logSuccess('Entity Identifier: ' . $fieldName);

                        $entityIdentifiers[] = $fieldInstance;
                        $moduleInstance->setEntityIdentifier($entityIdentifiers);
                    }
                }
            }
        }

        $this->updateFilters();
        $this->updateMenuLink();
        $this->updateRelatedListFields();
        $this->updatePopupFields();
        $this->install();
        $this->postInstall();

        self::logSuccess('Module result: ' . $moduleName);
        self::logSuccess($moduleInstance);
    }

    /**
     * @return void
     */
    abstract public function installTables(): void;

    /**
     * @param string $key
     *
     * @return bool
     */
    public function isBlockKeySkippedForUpdate(string $key): bool
    {
        return self::isUpgradeProcess() && in_array($key, self::$blockKeySkippedForUpdate);
    }

    /**
     * @param string $key
     *
     * @return bool
     */
    public function isFieldKeySkippedForUpdate(string $key): bool
    {
        return self::isUpgradeProcess() && in_array($key, self::$fieldKeySkippedForUpdate);
    }

    /**
     * @return bool
     */
    public function isInstalledModule(): bool
    {
        if (isset(self::$installedModules[$this->moduleName])) {
            self::logInfo($this->moduleName . ': was already installed in this process');

            return true;
        }

        self::$installedModules[$this->moduleName] = true;

        return false;
    }

    /**
     * @return bool
     */
    public function isRequiredInstallTables(): bool
    {
        return $this->requireInstallTables;
    }

    public static function isUpgradeProcess(): bool
    {
        return defined('VTIGER_UPGRADE') && VTIGER_UPGRADE;
    }

    public function shouldAddPicklistValues(bool $fieldExistsBeforeInstall, bool $overwritePicklistValues): bool
    {
        if ($overwritePicklistValues) {
            return true;
        }

        return !(self::isUpgradeProcess() && $fieldExistsBeforeInstall);
    }

    /**
     * @param mixed $message
     *
     * @return void
     */
    public static function logError($message): void
    {
        if (true !== vglobal('debug')) {
            return;
        }

        echo '<pre style="color: indianred;">' . print_r($message, true) . '</pre>';
    }

    public static function logInfo($message): void
    {
        if (true !== vglobal('debug')) {
            return;
        }

        echo '<pre style="color: dodgerblue;">' . print_r($message, true) . '</pre>';
    }

    /**
     * @param mixed $message
     *
     * @return void
     */
    public static function logSuccess($message): void
    {
        if (true !== vglobal('debug')) {
            return;
        }

        echo '<pre style="color: darkolivegreen;">' . print_r($message, true) . '</pre>';
    }

    /**
     * @return mixed
     * @throws Exception
     */
    public function migrate()
    {
        throw new Exception('Migration undefined');
    }

    public function postInstall(): void
    {
        $moduleName = $this->getModuleName();

        vtws_addDefaultModuleTypeEntity($moduleName);

        Vtiger_Cache::delete('module', $moduleName);

        unset($_SESSION[$moduleName . '_listquery']);
        unset($_SESSION['lvs'][$moduleName]);
    }

    /**
     * @throws Exception
     */
    public function retrieveBlocks(): void
    {
        $moduleName = $this->getModuleName();
        $blocks = $this->getBlocks();

        if (!empty($blocks)) {
            self::$fieldsConfig[$moduleName] = array_merge_recursive($blocks, self::$fieldsConfigDefault);
        }

        $this->retrieveFieldsConfig();
    }

    public function retrieveFieldsConfig(): void
    {
        $moduleName = $this->getModuleName();
        $configFields = [
            [
                'headerfield',
                'headerfieldsequence',
                array_flip($this->blocksHeaderFields),
                1,
            ],
            [
                'summaryfield',
                'summaryfieldsequence',
                array_flip($this->blocksSummaryFields),
                1,
            ],
            [
                'filter',
                'filter_sequence',
                array_flip($this->blocksListFields),
                1,
            ],
            [
                'quickcreate',
                'quicksequence',
                array_flip($this->blocksQuickCreateFields),
                2,
            ],
        ];

        foreach ($this->getFieldsConfig() as $blockName => $fields) {
            foreach ($fields as $fieldName => $fieldInfo) {
                foreach ($configFields as $configField) {
                    [$fieldKey, $fieldSequenceKey, $fieldList, $fieldDefault] = $configField;

                    if (!empty($fieldList)) {
                        if (isset($fieldList[$fieldName])) {
                            $fieldInfo[$fieldKey] = $fieldDefault;
                            $fieldInfo[$fieldSequenceKey] = $fieldList[$fieldName] + 1;
                        }
                    }
                }

                self::$fieldsConfig[$moduleName][$blockName][$fieldName] = $fieldInfo;
            }
        }
    }

    public function retrieveFilters(): void
    {
        foreach ($this->blocksListFields as $key => $field) {
            [$fieldName, $referenceModule, $referenceField] = array_pad(explode(':', $field), 3, null);

            if (empty($referenceField)) {
                continue;
            }

            $field = $this->getFilterField($fieldName, $referenceModule, $referenceField);

            if ($field) {
                $this->setFilterField('All', $field, $key + 1);
            }
        }
    }

    public function setFilterField($filterName, $field, $sequence): void
    {
        $moduleName = $this->getModuleName();

        if (empty($sequence)) {
            $sequence = count(self::$filterFields[$moduleName][$filterName] ?? []) + 1;
        }

        self::$filterFields[$moduleName][$filterName][$sequence] = $field;
    }

    /**
     * @param bool $register
     *
     * @return void
     */
    public function updateAppointments(bool $register = true): void
    {
        $moduleName = $this->getModuleName();
        $integration = Settings_Appointments_Integration_Model::getInstance($moduleName);

        $integration->unsetField();
        $integration->unsetRelation();

        if ($register) {
            $integration->setField();
            $integration->setRelation();
        }
    }

    /**
     * @param $register
     *
     * @return void
     */
    public function updateComments($register = true)
    {
        ModComments::removeWidgetFrom([$this->moduleName]);

        if ($register) {
            ModComments::addWidgetTo([$this->moduleName]);
        }
    }

    /**
     * @param bool $register
     *
     * @return void
     */
    public function updateCron($register = true)
    {
        foreach ($this->registerCron as $cronInfo) {
            [$name, $handler, $frequency, $module, $sequence, $description] = array_pad($cronInfo, 6, null);

            Vtiger_Cron::deregister($name);

            if ($register) {
                Vtiger_Cron::register($name, $handler, $frequency, $module, 1, $sequence, $description);
            }
        }
    }

    /**
     * @param $register
     *
     * @return void
     */
    public function updateCustomLinks($register = true)
    {
        foreach ($this->registerCustomLinks as $customLink) {
            if (self::isCustomLinkDeletion($customLink)) {
                continue;
            }

            [$moduleName, $type, $label, $url, $icon, $sequence, $handler] = array_pad($customLink, 7, null);
            $module = Vtiger_Module::getInstance($moduleName);
            $url = str_replace('$LAYOUT$', Vtiger_Viewer::getDefaultLayoutName(), $url);

            if ($module) {
                $module->deleteLink($type, $label);

                if ($register) {
                    $module->addLink($type, $label, $url, $icon, $sequence, $handler);
                }
            }
        }

        // Apply removals last so a legacy registration cannot be recreated by an earlier declaration.
        foreach ($this->registerCustomLinks as $customLink) {
            if (!self::isCustomLinkDeletion($customLink)) {
                continue;
            }

            [$moduleName, $type, $label] = $customLink;
            $module = Vtiger_Module::getInstance($moduleName);

            if ($module) {
                $module->deleteLink($type, $label);
            }
        }
    }

    public static function isCustomLinkDeletion(array $definition): bool
    {
        return str_starts_with((string)($definition[3] ?? ''), 'delete:');
    }

    public function getSummaryWidgets(): array
    {
        $widgets = [];

        if ($this->registerDefaultSummaryWidgets) {
            foreach ($this->getDefaultSummaryWidgets() as $widget) {
                $widgets[$widget[0] . ':' . $widget[1]] = $widget;
            }
        }

        foreach ($this->registerSummaryWidgets as $widget) {
            $widgets[$widget[0] . ':' . $widget[1]] = $widget;
        }

        return array_values($widgets);
    }

    protected function getDefaultSummaryWidgets(): array
    {
        $moduleName = $this->getModuleName();
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);

        if (!$moduleModel || !$moduleModel->isEntityModule() || !$moduleModel->isSummaryViewSupported()) {
            return [];
        }

        $baseUrl = 'module=$MODULE$&view=Widget&record=$RECORD$&mode=';
        $widgets = [
            [$moduleName, 'LBL_KEY_FIELDS', $baseUrl . 'showKeyFields&showDetails=1', '', 0],
        ];

        if ($moduleModel->isModuleRelated('Appointments')) {
            $widgets[] = [$moduleName, 'Appointments', $baseUrl . 'showAppointments&relatedModule=Appointments&page=1&limit=5', '', 1];
        }

        if ($moduleModel->isModuleRelated('Documents')) {
            $widgets[] = [$moduleName, 'Documents', $baseUrl . 'showRelatedRecords&relatedModule=Documents&page=1&limit=5', '', 2];
        }

        if ($moduleModel->isCommentEnabled()) {
            $widgets[] = [
                $moduleName,
                'ModComments',
                $baseUrl . 'showComments&relatedModule=ModComments&page=1&limit=5',
                '',
                3,
                null,
                ['DetailViewBlockCommentWidget'],
            ];
        }

        return $widgets;
    }

    public function updateSummaryWidgets(bool $register = true): void
    {
        foreach ($this->getSummaryWidgets() as $widget) {
            [$moduleName, $label, $url, $icon, $sequence, $handlerInfo, $legacyLabels] = array_pad($widget, 7, null);
            $module = Vtiger_Module::getInstance($moduleName);

            if (!$module) {
                continue;
            }

            if (!$register) {
                Vtiger_Link::deleteLink($module->id, 'DETAILVIEWWIDGET', $label);
                continue;
            }

            $labels = array_values(array_unique(array_merge([$label], (array)$legacyLabels)));
            $result = $this->db->pquery(
                'SELECT linkid, linklabel, linkurl FROM vtiger_links WHERE tabid=? AND linktype=? AND linklabel IN ('
                . generateQuestionMarks($labels) . ') ORDER BY linkid',
                [$module->id, 'DETAILVIEWWIDGET', $labels]
            );
            $existingLinks = [];

            while ($row = $this->db->fetchByAssoc($result)) {
                $existingLinks[] = $row;
            }

            usort($existingLinks, static function (array $first, array $second) use ($label): int {
                $firstIsActive = !str_starts_with((string)$first['linkurl'], 'block://');
                $secondIsActive = !str_starts_with((string)$second['linkurl'], 'block://');

                if ($firstIsActive !== $secondIsActive) {
                    return $firstIsActive ? -1 : 1;
                }

                $firstIsCurrent = $first['linklabel'] === $label;
                $secondIsCurrent = $second['linklabel'] === $label;

                if ($firstIsCurrent !== $secondIsCurrent) {
                    return $firstIsCurrent ? -1 : 1;
                }

                return (int)$first['linkid'] <=> (int)$second['linkid'];
            });

            $currentLink = array_shift($existingLinks);
            $linkId = (int)($currentLink['linkid'] ?? 0);

            if ($linkId) {
                // Sequence and the blocked URL are user settings and must survive module updates.
                $linkInfo = [
                    'linklabel' => $label,
                    'linkicon' => $icon,
                    'handler_path' => $handlerInfo['path'] ?? null,
                    'handler_class' => $handlerInfo['class'] ?? null,
                    'handler' => $handlerInfo['method'] ?? null,
                ];

                if (!str_starts_with((string)$currentLink['linkurl'], 'block://')) {
                    $linkInfo['linkurl'] = $url;
                }

                Vtiger_Link::updateLink($module->id, $linkId, $linkInfo);
            } else {
                Vtiger_Link::addLink($module->id, 'DETAILVIEWWIDGET', $label, $url, $icon, (int)$sequence, $handlerInfo);
            }

            Vtiger_Cache::delete('links-' . $module->id, ['DETAILVIEWWIDGET']);
        }
    }

    public static function updateAllSummaryWidgets(): void
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT name FROM vtiger_tab WHERE isentitytype=?', [1]);

        while ($row = $db->fetchByAssoc($result)) {
            $moduleName = $row['name'];
            $installFile = 'modules/' . $moduleName . '/models/Install.php';

            if (!is_file($installFile)) {
                continue;
            }

            $installClass = Vtiger_Loader::getComponentClassName('Model', 'Install', $moduleName);

            if (!class_exists($installClass)) {
                continue;
            }

            self::getInstance('module.postupdate', $moduleName)->updateSummaryWidgets();
        }
    }

    public static function getSummaryWidgetDefinitions(string $targetModuleName): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT name FROM vtiger_tab ORDER BY name');
        $definitions = [];

        while ($row = $db->fetchByAssoc($result)) {
            $moduleName = $row['name'];
            $installFile = 'modules/' . $moduleName . '/models/Install.php';

            if (!is_file($installFile)) {
                continue;
            }

            $installClass = Vtiger_Loader::getComponentClassName('Model', 'Install', $moduleName);

            if (!class_exists($installClass)) {
                continue;
            }

            $installModel = self::getInstance('module.postupdate', $moduleName);
            $widgets = $moduleName === $targetModuleName
                ? $installModel->getSummaryWidgets()
                : $installModel->registerSummaryWidgets;

            foreach ($widgets as $widget) {
                [$widgetModuleName, $label] = array_pad($widget, 2, null);

                if ($widgetModuleName === $targetModuleName && $label) {
                    $definitions[$label] = $widget;
                }
            }
        }

        uasort($definitions, static function (array $first, array $second): int {
            $sequenceComparison = (int)($first[4] ?? 0) <=> (int)($second[4] ?? 0);

            return $sequenceComparison ?: strcmp((string)($first[1] ?? ''), (string)($second[1] ?? ''));
        });

        return $definitions;
    }

    /**
     * @param bool $register
     *
     * @return void
     */
    public function updateEmails(bool $register = true): void
    {
        $moduleName = $this->getModuleName();

        $emails = ITS4YouEmails_Integration_Model::getInstance($moduleName);
        $emails->updateRelation(false);
        $emails->updateLinks(false);
        $emails->unsetReferenceModule();

        if ($register) {
            $emails->updateRelation();
            $emails->updateLinks();
            $emails->setReferenceModule();
        }
    }

    /**
     * @param $register
     *
     * @return void
     */
    public function updateEventHandler($register = true)
    {
        $eventsManager = new VTEventsManager($this->db);

        foreach ($this->registerEventHandler as $data) {
            [$events, $fileName, $className, $dependOn, $modules] = $data;

            $eventsManager->unregisterHandler($className);

            if ($register) {
                $dependOn = !empty($dependOn) ? $dependOn : '[]';

                foreach ((array)$events as $event) {
                    $eventsManager->registerHandler($event, $fileName, $className, $dependOn);

                    foreach ((array)$modules as $module) {
                        $eventsManager->setModuleForHandler($module, $className);
                    }
                }
            }
        }
    }

    /**
     * @return void
     * @throws Exception
     */
    public function updateFieldTypes(): void
    {
        $fieldModel = new Vtiger_Field_Model();

        foreach ($this->registerFieldTypes as $fieldTypeName) {
            [$uiTypeId, $uiType] = $fieldTypeName;
            $fieldModel->saveFieldType($uiTypeId, $uiType);
        }
    }

    public function updateFilters(): void
    {
        self::logSuccess('Filter start creating');

        $filters = $this->getFilters();
        $moduleName = $this->getModuleName();
        $moduleInstance = $this->getModuleInstance($moduleName);

        foreach ($filters as $filterName => $filterFields) {
            $filterInstance = $this->createFilter($filterName, $moduleInstance);

            if (!$filterInstance->isCreating() && self::isUpgradeProcess()) {
                continue;
            }

            $filterInstance->deleteFields();

            ksort($filterFields);

            foreach ($filterFields as $filterSequence => $filterField) {
                self::logSuccess('Filter add field: ' . $filterField->get('table') . ':' . $filterField->getName());

                $filterInstance->addField($filterField, $filterSequence);
            }
        }

        self::logSuccess('Filter end creating');
    }

    /**
     * @param $register
     *
     * @return void
     */
    public function updateHistory($register = true)
    {
        ModTracker::disableTrackingForModule(getTabid($this->moduleName));

        if ($register) {
            ModTracker::enableTrackingForModule(getTabid($this->moduleName));
        }
    }

    /**
     * @return void
     */
    protected function updateIcons()
    {
        $layout = Vtiger_Viewer::getDefaultLayoutName();
        $from = sprintf('layouts/%s/modules/%s/%s.png', $layout, $this->moduleName, $this->moduleName);
        $to = sprintf('layouts/%s/skins/images/%s.png', $layout, $this->moduleName);

        if (is_file($from) && !is_file($to)) {
            copy($from, $to);
        }
    }

    /**
     * @return void
     */
    public function updateMenuLink(): void
    {
        self::logSuccess('Link start creating');

        $moduleName = $this->getModuleName();
        $moduleInstance = $this->getModuleInstance($moduleName);

        if (!empty($moduleInstance->name) && !empty($moduleInstance->parent)) {
            Settings_MenuEditor_Module_Model::addModuleToApp($moduleInstance->name, $moduleInstance->parent);

            self::logSuccess('Link created');
        } else {
            self::logInfo('Link not created');
        }
    }

    /**
     * @return void
     */
    public static function updateModuleMetaFiles(): void
    {
        require_once 'vtlib/Vtiger/Deprecated.php';
        Vtiger_Deprecated::createModuleMetaFile();
        Vtiger_Deprecated::createModuleGroupMetaFile();
    }

    /**
     * @return void
     */
    public function updateNumbering()
    {
        if (empty($this->moduleNumbering)) {
            return;
        }

        $focus = CRMEntity::getInstance($this->moduleName);
        $focus->setModuleSeqNumber('configure', $this->moduleName, $this->moduleNumbering, '0001');
        $focus->updateMissingSeqNumber($this->moduleName);
    }

    /**
     * @return void
     */
    public function updatePopupFields(): void
    {
        self::logSuccess('Popup fields start creating');

        $fields = !empty($this->popupFields) ? $this->popupFields : [];
        $popupList = Settings_LayoutEditor_PopupSettings_Model::getInstance()
            ->setModuleName($this->moduleName);

        if (!empty($fields) && !$popupList->isExists()) {
            $popupList->setColumns($fields)
                ->save();

            self::logSuccess('Popup fields created');
        } else {
            self::logInfo('Popup fields already created');
        }
    }

    /**
     * @param bool $register
     *
     * @return void
     * @throws Exception
     */
    public function updateRelatedList(bool $register = true): void
    {
        foreach ($this->registerRelatedLists as $relatedList) {
            $moduleName = !empty($relatedList[0]) ? $relatedList[0] : $this->getModuleName();
            $module = Vtiger_Module::getInstance($moduleName);
            $relatedModule = Vtiger_Module::getInstance($relatedList[1]);

            if ($module && $relatedModule) {
                $relatedLabel = $relatedList[2] ?? $relatedModule->name;
                $relatedActions = $relatedList[3] ?? '';
                $relatedFunction = $relatedList[4] ?? 'get_related_list';
                $field = isset($relatedList[5]) ? Vtiger_Field_Model::getInstance($relatedList[5], $relatedModule) : '';
                $fieldId = $field ? $field->getId() : '';

                $module->unsetRelatedList($relatedModule, $relatedLabel, '');

                if ('delete_related_list' === $relatedFunction) {
                    continue;
                }

                if ($register) {
                    $module->setRelatedList($relatedModule, $relatedLabel, $relatedActions, $relatedFunction, $fieldId);
                }
            }
        }
    }

    /**
     * @return void
     * @throws Exception
     */
    public function updateRelatedListFields(): void
    {
        self::logSuccess('Related list fields start creating');

        $fields = !empty($this->relatedListFields[0]) ? $this->relatedListFields[0] : [];
        $orderBy = !empty($this->relatedListFields[1]) ? $this->relatedListFields[1] : '';
        $sortOrder = !empty($this->relatedListFields[2]) ? $this->relatedListFields[2] : 'ASC';
        $relatedList = Settings_LayoutEditor_RelatedListSettings_Model::getInstance()
            ->setModuleName($this->moduleName);

        if (!empty($fields) && !$relatedList->isExists()) {
            $relatedList
                ->setColumns($fields)
                ->setSort($orderBy, $sortOrder)
                ->save();

            self::logSuccess('Related list fields created');
        } else {
            self::logInfo('Related list fields already created');
        }
    }

    /**
     * @param bool $register
     *
     * @return void
     * @throws Exception
     */
    public function updateSettingsLinks(bool $register = true): void
    {
        foreach ($this->registerSettingsLinks as $settingsLink) {
            [$name, $link, $block, $description] = array_pad($settingsLink, 4, '');

            if ($register) {
                $menu = Settings_Vtiger_Menu_Model::createMenu($block);

                Settings_Vtiger_MenuItem_Model::createItem($name, $link, $menu, (string)$description);
            } else {
                Settings_Vtiger_MenuItem_Model::deleteItem($name);
            }
        }
    }

    /**
     * @return void
     */
    public function updateToStandardModule()
    {
        // Mark the module as Standard module
        $this->db->pquery('UPDATE vtiger_tab SET customized=0,source=NULL WHERE name=?', [$this->moduleName]);
    }

    /**
     * @param string $taskType
     * @param string $taskName
     * @param array $data
     * @param object $workflowModel
     *
     * @return object|bool
     * @throws Exception
     */
    public function updateWorkflowAction(string $taskType, string $taskName, array $data, object $workflowModel): object|bool
    {
        $taskModel = Settings_Workflows_TaskRecord_Model::getInstanceByName($taskName, $workflowModel);
        $taskObject = new $taskType();

        if (!$taskModel) {
            $taskModel = Settings_Workflows_TaskRecord_Model::getCleanInstance($workflowModel, $taskType);
        }

        $taskObject->active = true;
        $taskObject->id = $taskModel->getId();
        $taskObject->workflowId = $workflowModel->getId();
        $taskObject->summary = $taskName;

        foreach ($data as $key => $value) {
            $taskObject->$key = $value;
        }

        $taskModel->setTaskObject($taskObject);
        $taskModel->save();

        return $taskModel;
    }

    /**
     * @param string $name
     * @param string $moduleName
     * @param array $conditions
     * @param string $trigger
     * @param string $recurrence
     *
     * @return bool|object
     * @throws Exception
     */
    public function updateWorkflowTask(string $name, string $moduleName, array $conditions, string $trigger): bool|object
    {
        $workflowModel = Settings_Workflows_Record_Model::getInstanceByName($name);

        if (!$workflowModel) {
            $workflowModel = Settings_Workflows_Record_Model::getCleanInstance($moduleName);
            $workflowModel->set('status', 1);
        }

        $workflowModel->set('name', $name);
        $workflowModel->set('summary', $name);
        $workflowModel->set('conditions', $conditions);
        $workflowModel->set('execution_condition', $trigger);
        $workflowModel->set('filtersavedinnew', 6);
        $workflowModel->save();

        return $workflowModel;
    }

    /**
     * workflow [name,module,trigger,recurrence,conditions,actions]
     * actions [include,name,type,data]
     * @throws Exception
     */
    public function updateWorkflowTasks(): void
    {
        $workflows = $this->registerWorkflowTasks;

        foreach ($workflows as $workflow) {
            [$name, $module, $trigger, $recurrence, $conditions, $actions] = $workflow;

            if ($this->hasWorkflowTask($module, $name)) {
                continue;
            }

            foreach ($conditions as $conditionKey => $condition) {
                $conditions[$conditionKey] = (object)$condition;
            }

            $workflowModel = $this->updateWorkflowTask($name, $module, $conditions, $trigger, $recurrence);

            foreach ($actions as $action) {
                [$include, $name, $type, $data] = $action;
                require_once $include;

                $this->updateWorkflowAction($type, $name, $data, $workflowModel);
            }
        }
    }

    public function migrateWorkflowConditions(): void
    {
        if (!$this->registerWorkflowTasks) {
            return;
        }

        $counts = (new Settings_Workflows_Workflow_Model())->migrateConditions($this->registerWorkflowTasks);
        self::logSuccess('Workflow condition migration: ' . json_encode($counts));
    }

    /**
     * @param $register
     *
     * @return void
     * @throws Exception
     */
    public function updateWorkflows($register = true)
    {
        foreach ($this->registerWorkflows as $registerWorkflow) {
            [$moduleName, $workflowName, $workflowLabel, $modules, $classPath, $templatePath] = $registerWorkflow;

            $layout = Vtiger_Viewer::getLayoutName();

            if (!$register) {
                $this->db->pquery(
                    'DELETE FROM com_vtiger_workflow_tasktypes WHERE tasktypename=?',
                    [$workflowName],
                );

                $this->db->pquery(
                    'DELETE FROM com_vtiger_workflowtasks WHERE task LIKE ?',
                    ['%:"' . $workflowName . '":%'],
                );

                unlink(sprintf('modules/com_vtiger_workflow/tasks/%s.inc', $workflowName));
                unlink(sprintf('layouts/%s/modules/Settings/Workflows/Tasks/%s.tpl', $layout, $workflowName));
                continue;
            }

            $modules = $modules ?: '{"include":[],"exclude":[]}';
            $classPath = $classPath ?: sprintf('modules/%s/workflow/%s.inc', $moduleName, $workflowName);
            $templatePath = $templatePath ?: sprintf('layouts/%s/modules/%s/taskforms/%s.tpl', $layout, $moduleName, $workflowName);
            $table = $this->getTable('com_vtiger_workflow_tasktypes', 'id');
            $workflowId = $table->selectData(['id'], ['tasktypename' => $workflowName])['id'];
            $values = [
                'tasktypename' => $workflowName,
                'label' => $workflowLabel,
                'classname' => $workflowName,
                'classpath' => $classPath,
                'templatepath' => $templatePath,
                'modules' => $modules,
                'sourcemodule' => $moduleName,
            ];

            if (empty($workflowId)) {
                $values['id'] = $this->db->getUniqueID("com_vtiger_workflow_tasktypes");
                $table->insertData($values);
            } else {
                $table->updateData($values, ['id' => $workflowId]);
            }
        }
    }
}
