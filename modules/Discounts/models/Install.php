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
 * Installs the Discounts module: records, the relational table of the definition, its detail tab and the related organizations.
 */
class Discounts_Install_Model extends Core_Install_Model
{
    /** Accounts must be installed first: the related list uses its reference field */
    public array $registerRelatedLists = [
        ['Discounts', 'Accounts', 'Accounts', ['ADD'], 'get_dependents_list', 'discountid'],
    ];

    public array $registerCustomLinks = [
        ['Discounts', 'DETAILVIEWTAB', 'LBL_DEFINITION', 'index.php?module=Discounts&view=Detail&record=$RECORD$&mode=showDefinition', '<i class="fa-solid fa-percent"></i>', 0],
    ];

    public array $registerEventHandler = [
        [
            ['vtiger.picklist.afterrename', 'vtiger.picklist.afterdelete'],
            'modules/Discounts/handlers/Picklist.php',
            'Discounts_Picklist_Handler',
            '',
            ['Discounts'],
        ],
        [
            ['vtiger.entity.beforesave'],
            'modules/Discounts/handlers/DefaultDiscount.php',
            'Discounts_DefaultDiscount_Handler',
            '',
            ['Discounts'],
        ],
    ];

    public array $blocksHeaderFields = ['discounts_no', 'default_discount', 'default_max_discount', 'assigned_user_id'];
    public array $blocksSummaryFields = ['discounts_no', 'discountname', 'default_discount', 'default_max_discount', 'assigned_user_id', 'description'];
    public array $blocksListFields = ['discounts_no', 'discountname', 'default_discount', 'default_max_discount', 'description', 'assigned_user_id'];
    public array $blocksQuickCreateFields = ['discountname', 'default_discount', 'default_max_discount', 'assigned_user_id', 'description'];
    public array $relatedListFields = [['discounts_no', 'discountname', 'default_discount', 'default_max_discount', 'assigned_user_id'], 'discountname', 'ASC'];
    public array $popupFields = ['discounts_no', 'discountname', 'default_discount', 'default_max_discount', 'assigned_user_id'];

    protected string $moduleNumbering = 'DIS';

    /**
     * @return void
     * @throws Exception
     */
    public function addCustomLinks(): void
    {
        $this->updateToStandardModule();
        $this->updateNumbering();
        $this->updateHistory();
        $this->updateComments();
        $this->updateRelatedList();
        $this->updateEventHandler();
        $this->updateCustomLinks();
    }

    /**
     * @return void
     * @throws Exception
     */
    public function deleteCustomLinks(): void
    {
        $this->updateCustomLinks(false);
        $this->updateEventHandler(false);
        $this->updateRelatedList(false);
        $this->updateComments(false);
        $this->updateHistory(false);
    }

    /**
     * @return array [BLOCK_LABEL => [fieldname => field parameters]]
     */
    public function getBlocks(): array
    {
        return [
            'LBL_DISCOUNT_INFORMATION' => [
                'discountname' => [
                    'uitype' => 2,
                    'column' => 'discountname',
                    'table' => 'df_discounts',
                    'label' => 'Discount Name',
                    'typeofdata' => 'V~M',
                    'masseditable' => 0,
                    'entity_identifier' => 1,
                    'filter' => 1,
                    'filter_sequence' => 2,
                ],
                'default_discount' => [
                    'uitype' => 9,
                    'column' => 'default_discount',
                    'table' => 'df_discounts',
                    'label' => 'Default Discount',
                    'typeofdata' => 'N~O',
                    'masseditable' => 0,
                    'filter' => 1,
                    'filter_sequence' => 5,
                ],
                'default_max_discount' => [
                    'uitype' => 9,
                    'column' => 'default_max_discount',
                    'table' => 'df_discounts',
                    'label' => 'Default Max Discount',
                    'typeofdata' => 'N~O',
                    'masseditable' => 0,
                    'filter' => 1,
                    'filter_sequence' => 6,
                ],
                'assigned_user_id' => [
                    'uitype' => 53,
                    'column' => 'assigned_user_id',
                    'table' => 'vtiger_crmentity',
                    'label' => 'Assigned To',
                    'typeofdata' => 'V~M',
                    'masseditable' => 1,
                    'filter' => 1,
                    'filter_sequence' => 4,
                ],
            ],
            'LBL_DESCRIPTION_INFORMATION' => [
                'description' => [
                    'uitype' => 19,
                    'column' => 'description',
                    'table' => 'vtiger_crmentity',
                    'label' => 'Description',
                    'masseditable' => 1,
                    'filter' => 1,
                    'filter_sequence' => 3,
                ],
            ],
            'LBL_SYSTEM_INFORMATION' => [
                'discounts_no' => [
                    'uitype' => 4,
                    'column' => 'discounts_no',
                    'table' => 'df_discounts',
                    'generatedtype' => 2,
                    'label' => 'Discount No',
                    'presence' => 0,
                    'masseditable' => 0,
                    'ajaxeditable' => 0,
                    'filter' => 1,
                    'filter_sequence' => 1,
                ],
            ],
        ];
    }

    /**
     * Lists every table this module owns; deleteModule() drops them.
     *
     * @return array
     */
    public function getTables(): array
    {
        return ['df_discounts_definition', 'df_discountscf', 'df_discounts'];
    }

    /**
     * Creates or updates the module tables; safe to run repeatedly.
     *
     * @return void
     * @throws Exception
     */
    public function installTables(): void
    {
        $this->getTable('df_discounts', null)
            ->createTable('discountsid')
            ->createColumn('discounts_no', 'varchar(100) DEFAULT NULL')
            ->createColumn('discountname', 'varchar(255) DEFAULT NULL')
            ->createColumn('default_discount', 'decimal(5,2) DEFAULT NULL')
            ->createColumn('default_max_discount', 'decimal(5,2) DEFAULT NULL')
            ->createKey('PRIMARY KEY IF NOT EXISTS (`discountsid`)')
            ->createKey('CONSTRAINT `fk_crmid_df_discounts` FOREIGN KEY IF NOT EXISTS (`discountsid`) REFERENCES `vtiger_crmentity` (`crmid`) ON DELETE CASCADE');

        $this->getTable('df_discountscf', null)
            ->createTable('discountsid')
            ->createKey('PRIMARY KEY IF NOT EXISTS (`discountsid`)')
            ->createKey('CONSTRAINT `fk_crmid_df_discountscf` FOREIGN KEY IF NOT EXISTS (`discountsid`) REFERENCES `vtiger_crmentity` (`crmid`) ON DELETE CASCADE');

        $this->getTable('df_discounts_definition', 'id')
            ->createTable()
            ->createColumn('discountid', 'int(19) NOT NULL')
            ->createColumn('item_module', "varchar(25) NOT NULL DEFAULT ''")
            ->createColumn('category', 'varchar(200) NOT NULL')
            ->createColumn('discount', 'decimal(5,2) NOT NULL DEFAULT 0')
            ->createColumn('max_discount', 'decimal(5,2) DEFAULT NULL')
            ->createKey('UNIQUE INDEX IF NOT EXISTS `discounts_definition_category_idx` (`discountid`, `item_module`, `category`)')
            ->createKey('CONSTRAINT `fk_crmid_df_discounts_definition` FOREIGN KEY IF NOT EXISTS (`discountid`) REFERENCES `vtiger_crmentity` (`crmid`) ON DELETE CASCADE');
    }
}
