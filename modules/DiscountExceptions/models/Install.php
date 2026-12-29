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
 * Installs the DiscountExceptions module: records, the relational table of the definition, its detail tab and the related organizations.
 */
class DiscountExceptions_Install_Model extends Core_Install_Model
{
    /** Accounts must be installed first: the related list uses its reference field */
    public array $registerRelatedLists = [
        ['DiscountExceptions', 'Accounts', 'Accounts', ['ADD'], 'get_dependents_list', 'discountexceptionid'],
    ];

    public array $registerCustomLinks = [
        ['DiscountExceptions', 'DETAILVIEWTAB', 'LBL_DEFINITION', 'index.php?module=DiscountExceptions&view=Detail&record=$RECORD$&mode=showDefinition', '<i class="fa-solid fa-tags"></i>', 0],
    ];

    public array $blocksHeaderFields = ['discountexceptions_no', 'assigned_user_id'];
    public array $blocksSummaryFields = ['discountexceptions_no', 'exceptionname', 'assigned_user_id', 'description'];
    public array $blocksListFields = ['discountexceptions_no', 'exceptionname', 'description', 'assigned_user_id'];
    public array $blocksQuickCreateFields = ['exceptionname', 'assigned_user_id', 'description'];
    public array $relatedListFields = [['discountexceptions_no', 'exceptionname', 'assigned_user_id'], 'exceptionname', 'ASC'];
    public array $popupFields = ['discountexceptions_no', 'exceptionname', 'assigned_user_id'];

    protected string $moduleNumbering = 'DEX';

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
            'LBL_EXCEPTION_INFORMATION' => [
                'exceptionname' => [
                    'uitype' => 2,
                    'column' => 'exceptionname',
                    'table' => 'df_discountexceptions',
                    'label' => 'Exception Name',
                    'typeofdata' => 'V~M',
                    'masseditable' => 0,
                    'entity_identifier' => 1,
                    'filter' => 1,
                    'filter_sequence' => 2,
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
                'discountexceptions_no' => [
                    'uitype' => 4,
                    'column' => 'discountexceptions_no',
                    'table' => 'df_discountexceptions',
                    'generatedtype' => 2,
                    'label' => 'Exception No',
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
        return ['df_discountexceptions_item', 'df_discountexceptionscf', 'df_discountexceptions'];
    }

    /**
     * Creates or updates the module tables; safe to run repeatedly.
     *
     * @return void
     * @throws Exception
     */
    public function installTables(): void
    {
        $this->getTable('df_discountexceptions', null)
            ->createTable('discountexceptionsid')
            ->createColumn('discountexceptions_no', 'varchar(100) DEFAULT NULL')
            ->createColumn('exceptionname', 'varchar(255) DEFAULT NULL')
            ->createKey('PRIMARY KEY IF NOT EXISTS (`discountexceptionsid`)')
            ->createKey('CONSTRAINT `fk_crmid_df_discountexceptions` FOREIGN KEY IF NOT EXISTS (`discountexceptionsid`) REFERENCES `vtiger_crmentity` (`crmid`) ON DELETE CASCADE');

        $this->getTable('df_discountexceptionscf', null)
            ->createTable('discountexceptionsid')
            ->createKey('PRIMARY KEY IF NOT EXISTS (`discountexceptionsid`)')
            ->createKey('CONSTRAINT `fk_crmid_df_discountexceptionscf` FOREIGN KEY IF NOT EXISTS (`discountexceptionsid`) REFERENCES `vtiger_crmentity` (`crmid`) ON DELETE CASCADE');

        $this->getTable('df_discountexceptions_item', 'id')
            ->createTable()
            ->createColumn('exceptionid', 'int(19) NOT NULL')
            ->createColumn('productid', 'int(19) NOT NULL')
            ->createColumn('discount', 'decimal(5,2) NOT NULL DEFAULT 0')
            ->createColumn('valid_from', 'date DEFAULT NULL')
            ->createColumn('valid_to', 'date DEFAULT NULL')
            ->createColumn('min_quantity', 'decimal(25,3) DEFAULT NULL')
            ->createKey('INDEX IF NOT EXISTS `discountexceptions_item_idx` (`exceptionid`, `productid`)')
            ->createKey('CONSTRAINT `fk_crmid_df_discountexceptions_item` FOREIGN KEY IF NOT EXISTS (`exceptionid`) REFERENCES `vtiger_crmentity` (`crmid`) ON DELETE CASCADE')
            ->createKey('CONSTRAINT `fk_productid_df_discountexceptions_item` FOREIGN KEY IF NOT EXISTS (`productid`) REFERENCES `vtiger_crmentity` (`crmid`) ON DELETE CASCADE');
    }
}
