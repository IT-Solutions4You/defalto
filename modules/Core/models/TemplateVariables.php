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
 * Builds the variable lists of a template module for the template webservice operation template_variables and for
 * the variable check of create and update. PDF Maker (free and Pro) and EMAIL Maker use the same builder so the groups
 * have one shape: variable => label, related and users groups are nested one level by a group label.
 * Variable names follow the editors: PDF upper case ($INVOICE_SUBJECT$, $R_ACCOUNT_ID_ACCOUNTNAME$, $USERS_FIRST_NAME$),
 * EMAIL lower case with dashes ($s-invoice-subject$, $r-account_id-accounts-accountname$, $s-users-first_name$).
 */
class Core_TemplateVariables_Model extends Vtiger_Base_Model
{
    public const MAKER_PDF = 'pdf';
    public const MAKER_EMAIL = 'email';

    /** User variable prefixes: group label => [PDF prefix, EMAIL prefix]. */
    public const USER_TYPES = [
        'assigned user' => ['', 's-'],
        'logged in user' => ['R_', 'l-'],
        'modified by user' => ['M_', 'm-'],
        'creator' => ['C_', 'c-'],
    ];

    /** User record id variables exactly as the renderers replace them: group label => [PDF, EMAIL]; null = not replaced. */
    public const USER_ID_VARIABLES = [
        'assigned user' => ['$USERS_CRMID$', '$s-user_crmid$'],
        'logged in user' => ['$R_USERS_CRMID$', '$l-users_crmid$'],
        'modified by user' => [null, '$m-users_crmid$'],
        'creator' => [null, '$c-users_crmid$'],
    ];

    /** Modules whose fields EMAIL Maker offers as recipient variables. */
    public const RECIPIENT_MODULES = ['Contacts', 'Leads', 'Accounts', 'Vendors'];

    /** Company detail field names renamed in the variables. */
    public const COMPANY_FIELD_NAMES = ['organizationname' => 'name', 'code' => 'zip'];

    /** Short English syntax rules for the AI. */
    public const SYNTAX = [
        self::MAKER_PDF => [
            'variables' => 'Write variables exactly as listed, including the dollar signs, e.g. $INVOICE_SUBJECT$. Labels of fields can be printed with %M_<label>% or %G_<label>%.',
            'line_items' => 'Product rows go between #INVENTORY_BLOCK_START# and #INVENTORY_BLOCK_END#. Put each marker alone in its own table row (<tr><td colspan="N">#INVENTORY_BLOCK_START#</td></tr>) and the row variables in the table row between them; the row is repeated for every item. VAT summary rows go between #VATBLOCK_START# and #VATBLOCK_END# the same way.',
            'layout' => 'The PDF renderer (mPDF 6) supports tables and inline CSS best. Build the layout with tables, inline style attributes and simple <style> rules; avoid flexbox, grid, floats, positioning and scripts. Images need absolute URLs.',
            'header_footer' => 'Header and footer are separate HTML parts repeated on every page. Page numbers: ##PAGE## and ##PAGES##.',
            'dates' => 'Current date in a format: ##DD.MM.YYYY##, ##DD-MM-YYYY##, ##MM-DD-YYYY##, ##YYYY-MM-DD##.',
        ],
        self::MAKER_EMAIL => [
            'variables' => 'Write variables exactly as listed, including the dollar signs, e.g. $s-invoice-subject$. Recipient variables ($contacts-firstname$) are filled from the e-mail recipient. Labels of fields can be printed with %s-<module>-<field>%.',
            'line_items' => 'Product rows go between #INVENTORY_BLOCK_START# and #INVENTORY_BLOCK_END#. Put each marker alone in its own table row and the row variables in the table row between them; the row is repeated for every item. VAT summary rows go between #VATBLOCK_START# and #VATBLOCK_END#.',
            'layout' => 'E-mail clients support tables and inline CSS best. Build the layout with tables and inline style attributes, a width of about 600 px, no scripts and no external CSS. Images need absolute URLs.',
            'header_footer' => 'E-mail templates have one body and a subject; there is no separate header or footer. The subject is plain text and may contain variables.',
            'dates' => 'Current date or time in a format: ##DD.MM.YYYY##, ##DD-MM-YYYY##, ##MM-DD-YYYY##, ##YYYY-MM-DD##, ##HH:II:SS##, ##HH:II##, or $custom-currentdate$ and $custom-currenttime$.',
        ],
    ];

    protected string $maker = self::MAKER_PDF;

    protected array $fieldInfo = [];

    /**
     * Returns the builder of a maker.
     *
     * @param string $maker pdf|email
     * @return self
     */
    public static function getInstance(string $maker): self
    {
        $instance = new self();
        $instance->maker = self::MAKER_EMAIL === $maker ? self::MAKER_EMAIL : self::MAKER_PDF;

        return $instance;
    }

    /**
     * Returns the variables of a module.
     *
     * @param string $moduleName  template module (validated by the caller); empty for an EMAIL Maker template without a module
     * @param array  $extraGroups group name => variables added by the edition (e.g. general fields, Pro variables)
     * @param array  $members     sharing members, qualified id => name
     * @return array ['maker', 'module', 'syntax', 'groups', 'fields']
     * @throws Exception
     */
    public function getVariables(string $moduleName, array $extraGroups = [], array $members = []): array
    {
        $this->fieldInfo = [];
        $groups = [
            'module' => '' === $moduleName ? [] : $this->getModuleVariables($moduleName),
            'related' => '' === $moduleName ? [] : $this->getRelatedVariables($moduleName),
        ];

        if (self::MAKER_EMAIL === $this->maker) {
            $groups['recipient'] = $this->getRecipientVariables();
        }

        $groups['line_items'] = '' === $moduleName ? [] : $this->getLineItemVariables($moduleName);
        $groups['company'] = $this->getCompanyVariables();
        $groups['users'] = $this->getUserVariables();

        if (self::MAKER_PDF === $this->maker) {
            $groups['dates_pages'] = $this->getDateVariables() + [
                '##PAGE##' => vtranslate('LBL_CURRENT_PAGE', 'PDFMaker'),
                '##PAGES##' => vtranslate('LBL_ALL_PAGES', 'PDFMaker'),
            ];
        } else {
            $groups['dates'] = $this->getDateVariables();
        }

        foreach ($extraGroups as $groupName => $variables) {
            $groups[$groupName] = array_merge($groups[$groupName] ?? [], $variables);
        }

        $groups['sharing_members'] = (object)$members;

        return [
            'maker' => $this->maker,
            'module' => $moduleName,
            'syntax' => self::SYNTAX[$this->maker],
            'groups' => $groups,
            'fields' => (object)$this->fieldInfo,
        ];
    }

    /**
     * Returns every variable of a variables result, for the variable check.
     *
     * @param array $variables result of getVariables()
     * @return string[] variables with dollar signs
     */
    public static function getKnownVariables(array $variables): array
    {
        $known = [];

        array_walk_recursive($variables['groups'], static function ($label, $variable) use (&$known) {
            if (is_string($variable) && str_starts_with($variable, '$')) {
                $known[] = $variable;
            }
        });

        return $known;
    }

    /**
     * Returns a variable in the notation of the maker.
     *
     * @param string $pdfName   PDF name parts joined with "_" (upper-cased)
     * @param string $emailName EMAIL name parts joined with "-" (lower-cased)
     * @return string
     */
    protected function getVariable(string $pdfName, string $emailName): string
    {
        return self::MAKER_PDF === $this->maker ? '$' . strtoupper($pdfName) . '$' : '$' . strtolower($emailName) . '$';
    }

    /**
     * Returns the fields of a module the current user may view, without passwords and access keys.
     *
     * @param string $moduleName module name
     * @return Vtiger_Field_Model[] field name => field
     */
    protected function getViewableFields(string $moduleName): array
    {
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
        $fields = [];

        if (!$moduleModel) {
            return $fields;
        }

        foreach ($moduleModel->getFields() as $fieldName => $fieldModel) {
            if (!$fieldModel->isActiveField() || !$fieldModel->isViewable() || Core_TemplateVariables_Helper::isSecretVariable('users_' . $fieldName)) {
                continue;
            }

            $fields[$fieldName] = $fieldModel;
        }

        return $fields;
    }

    /**
     * Adds field variables of a module to a group and remembers their field for the data policy of the MCP server.
     *
     * @param array  $group      group variables
     * @param string $moduleName module of the fields
     * @param string $pdfPrefix  PDF prefix without the trailing "_"
     * @param string $emailPrefix EMAIL prefix without the trailing "-"
     * @return array
     */
    protected function addFieldVariables(array $group, string $moduleName, string $pdfPrefix, string $emailPrefix): array
    {
        foreach ($this->getViewableFields($moduleName) as $fieldName => $fieldModel) {
            $variable = $this->getVariable($pdfPrefix . '_' . $fieldName, $emailPrefix . '-' . $fieldName);
            $group[$variable] = $this->getLabel((string)$fieldModel->get('label'), $moduleName);
            $this->fieldInfo[$variable] = [$moduleName, $fieldName, (string)$fieldModel->getFieldDataType()];
        }

        return $group;
    }

    /**
     * Returns the variables of the template module.
     *
     * @param string $moduleName module name
     * @return array variable => label
     */
    public function getModuleVariables(string $moduleName): array
    {
        $emailPrefix = 's-' . $moduleName;
        $group = [
            $this->getVariable($moduleName . '_CRMID', $emailPrefix . '-crmid') => vtranslate('Record ID', $moduleName),
        ];
        $group = $this->addFieldVariables($group, $moduleName, $moduleName, $emailPrefix);

        if (isset($this->getViewableFields($moduleName)['currency_id'])) {
            foreach (['CURRENCYNAME' => 'LBL_CURRENCY_NAME', 'CURRENCYSYMBOL' => 'LBL_CURRENCY_SYMBOL', 'CURRENCYCODE' => 'LBL_CURRENCY_CODE'] as $name => $label) {
                $group['$' . $name . '$'] = vtranslate($label, 'EMAILMaker');
            }
        }

        return $group;
    }

    /**
     * Returns the variables of the records the template module refers to, grouped by reference field.
     *
     * @param string $moduleName module name
     * @return array group label => variable => label
     */
    public function getRelatedVariables(string $moduleName): array
    {
        $groups = [];

        foreach ($this->getViewableFields($moduleName) as $fieldModel) {
            if (!$fieldModel->isReferenceField()) {
                continue;
            }

            $column = (string)$fieldModel->get('column');

            foreach ((array)$fieldModel->getReferenceList() as $relatedModule) {
                if (in_array($relatedModule, ['Users', 'Currency'], true) || !vtlib_isModuleActive($relatedModule) || 'yes' !== isPermitted($relatedModule, 'DetailView')) {
                    continue;
                }

                $groupLabel = sprintf('%s (%s)', $this->getLabel((string)$fieldModel->get('label'), $moduleName), vtranslate($relatedModule, $relatedModule));
                $pdfPrefix = 'R_' . $column;
                $emailPrefix = 'r-' . $column . '-' . $relatedModule;
                $group = [
                    // EMAIL Maker replaces the related record id without the module part.
                    $this->getVariable($pdfPrefix . '_CRMID', 'r-' . $column . '-crmid') => vtranslate('Record ID', $relatedModule),
                ];
                $groups[$groupLabel] = $this->addFieldVariables($group, $relatedModule, $pdfPrefix, $emailPrefix);
            }
        }

        return $groups;
    }

    /**
     * Returns the recipient variables of EMAIL Maker.
     *
     * @return array module label => variable => label
     */
    public function getRecipientVariables(): array
    {
        $groups = [];

        foreach (self::RECIPIENT_MODULES as $recipientModule) {
            if (!vtlib_isModuleActive($recipientModule) || 'yes' !== isPermitted($recipientModule, 'DetailView')) {
                continue;
            }

            $group = [
                $this->getVariable($recipientModule . '_CRMID', $recipientModule . '-crmid') => vtranslate('Record ID', $recipientModule),
            ];
            $groups[vtranslate($recipientModule, $recipientModule)] = $this->addFieldVariables($group, $recipientModule, $recipientModule, $recipientModule);
        }

        return $groups;
    }

    /**
     * Returns the product row markers and variables of an inventory module.
     *
     * @param string $moduleName module name
     * @return array variable or marker => label
     * @throws Exception
     */
    public function getLineItemVariables(string $moduleName): array
    {
        if (!InventoryItem_Utils_Helper::isInventoryModule($moduleName)) {
            return [];
        }

        $block = Core_InventoryItemsBlock_Model::getInstance($moduleName);
        $group = [];

        foreach ($block->getArticleOptions() as $options) {
            if (!is_array($options)) {
                continue;
            }

            foreach ($options as $marker => $label) {
                $group['#' . $marker . '#'] = $label;
            }
        }

        foreach (['InventoryItem', 'Products', 'Services'] as $itemModule) {
            foreach ($this->getViewableFields($itemModule) as $fieldName => $fieldModel) {
                $variable = '$' . $block->getVariableName($fieldName, $itemModule) . '$';
                $dataType = (string)$fieldModel->getFieldDataType();
                $group[$variable] = $this->getLabel((string)$fieldModel->get('label'), $itemModule);
                $this->fieldInfo[$variable] = 'currency' === $dataType ? ['LineItem', $fieldName, 'currency'] : [$itemModule, $fieldName, $dataType];
            }
        }

        $custom = [
            'PS_ID' => 'LBL_RECORD_ID',
            'PS_NO' => 'LBL_PS_NO',
            'PS_NAME' => 'LBL_VARIABLE_PRODUCTNAME',
            'PS_TITLE' => 'LBL_VARIABLE_PRODUCTTITLE',
            'PS_DESCRIPTION' => 'LBL_VARIABLE_PRODUCTDESCRIPTION',
            'PS_CODE' => 'LBL_VARIABLE_PRODUCTCODE',
            'PS_IMAGE' => 'LBL_VARIABLE_PRODUCTIMAGE',
        ];

        foreach ($custom as $name => $label) {
            $group['$' . $name . '$'] = vtranslate($label, 'EMAILMaker');
        }

        $group['$PS_ROW_NO$'] = vtranslate('Sequence', 'InventoryItem');
        $group['$PS_ROW_TYPE$'] = vtranslate('LBL_TYPE', 'Core');
        $group['#VATBLOCK_START#'] = vtranslate('LBL_ARTICLE_START', 'EMAILMaker') . ' (VAT)';
        $group['#VATBLOCK_END#'] = vtranslate('LBL_ARTICLE_END', 'EMAILMaker') . ' (VAT)';

        foreach (['LABEL' => 'Name', 'VALUE' => 'LBL_VATBLOCK_VAT_PERCENT', 'PERCENT' => 'LBL_VATBLOCK_VAT_PERCENT', 'NETTO' => 'LBL_VATBLOCK_SUM', 'VAT' => 'LBL_VATBLOCK_VAT_VALUE'] as $name => $label) {
            $variable = '$VATBLOCK_' . $name . '$';
            $group[$variable] = vtranslate($label, 'PDFMaker');

            if (in_array($name, ['NETTO', 'VAT'], true)) {
                $this->fieldInfo[$variable] = ['LineItem', strtolower($name), 'currency'];
            }
        }

        $group[$this->getVariable('TERMS_AND_CONDITIONS', 'terms-and-conditions')] = vtranslate('LBL_TERMS_AND_CONDITIONS', 'EMAILMaker');

        return $group;
    }

    /**
     * Returns the company detail variables.
     *
     * @return array variable => label
     * @throws Exception
     */
    public function getCompanyVariables(): array
    {
        $group = [];

        foreach (array_keys((array)Settings_Vtiger_CompanyDetails_Model::getInstance()->getFields()) as $fieldName) {
            if ('logoname' === $fieldName) {
                continue;
            }

            $name = self::COMPANY_FIELD_NAMES[$fieldName] ?? $fieldName;
            $labelKey = 'LBL_COMPANY_' . strtoupper($name);
            $label = vtranslate($labelKey, 'EMAILMaker');

            if (empty($label) || $labelKey === $label) {
                $label = vtranslate($fieldName, 'Settings:Vtiger');
            }

            $group[$this->getVariable('COMPANY_' . $name, 'company-' . $name)] = $label;
        }

        // Replaced by Core_TemplateContent_Helper::getCompanyFields() besides the fields above; the default templates use them.
        $group[$this->getVariable('COMPANY_COUNTRY', 'company-country')] = vtranslate('LBL_COMPANY_COUNTRY', 'EMAILMaker');
        $group[$this->getVariable('COMPANY_FAX', 'company-fax')] = vtranslate('LBL_COMPANY_FAX', 'EMAILMaker');

        return $group;
    }

    /**
     * Returns the user variables: assigned user, logged in user, last modified by and creator.
     *
     * @return array group label => variable => label
     */
    public function getUserVariables(): array
    {
        $usersModel = Vtiger_Module_Model::getInstance('Users');
        $groups = [];

        foreach (self::USER_TYPES as $groupLabel => [$pdfPrefix, $emailPrefix]) {
            $group = [];
            $idVariable = self::USER_ID_VARIABLES[$groupLabel][self::MAKER_PDF === $this->maker ? 0 : 1];

            if (null !== $idVariable) {
                $group[$idVariable] = vtranslate('Record ID', 'Users');
            }

            foreach ($usersModel->getFields() as $fieldName => $fieldModel) {
                if ((3 === (int)$fieldModel->get('displaytype') && 55 !== (int)$fieldModel->get('uitype')) || 1 === (int)$fieldModel->get('presence')
                    || Core_TemplateVariables_Helper::isSecretVariable('users_' . $fieldName)) {
                    continue;
                }

                $variable = $this->getVariable($pdfPrefix . 'USERS_' . $fieldName, $emailPrefix . 'users-' . $fieldName);
                $group[$variable] = $this->getLabel((string)$fieldModel->get('label'), 'Users');
                $this->fieldInfo[$variable] = ['Users', $fieldName, (string)$fieldModel->getFieldDataType()];

                if ('currency_id' === $fieldName) {
                    foreach (['currency_name' => 'LBL_CURRENCY_NAME', 'currency_code' => 'LBL_CURRENCY_CODE', 'currency_symbol' => 'LBL_CURRENCY_SYMBOL'] as $name => $label) {
                        $group[$this->getVariable($pdfPrefix . 'USERS_' . $name, $emailPrefix . 'users-' . $name)] = vtranslate($label, 'EMAILMaker');
                    }
                }
            }

            $groups[$groupLabel] = $group;
        }

        return $groups;
    }

    /**
     * Returns the current date variables.
     *
     * @return array variable => label
     */
    public function getDateVariables(): array
    {
        $formats = ['DD.MM.YYYY', 'DD-MM-YYYY', 'MM-DD-YYYY', 'YYYY-MM-DD'];

        if (self::MAKER_EMAIL === $this->maker) {
            $formats[] = 'HH:II:SS';
            $formats[] = 'HH:II';
        }

        $group = [];

        foreach ($formats as $format) {
            $label = vtranslate((str_starts_with($format, 'HH') ? 'LBL_TIME_' : 'LBL_DATE_') . $format, 'EMAILMaker');
            $group['##' . $format . '##'] = $label;
        }

        if (self::MAKER_EMAIL === $this->maker) {
            $group['$custom-currentdate$'] = vtranslate('LBL_DATE_DD.MM.YYYY', 'EMAILMaker');
            $group['$custom-currenttime$'] = vtranslate('LBL_TIME_HH:II', 'EMAILMaker');
        }

        return $group;
    }

    /**
     * Translates a field label of a module.
     *
     * @param string $label      label key
     * @param string $moduleName module name
     * @return string
     */
    protected function getLabel(string $label, string $moduleName): string
    {
        return trim(decode_html(vtranslate($label, $moduleName)));
    }
}
