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
 * Settings of the approval rules: options of the rule form (status fields and values, users) and saving.
 */
class Settings_Approvals_Module_Model extends Settings_Vtiger_Module_Model
{
    public $name = 'Approvals';

    /**
     * @param string $moduleName
     *
     * @return self
     */
    public static function getInstance($moduleName = 'Approvals'): self
    {
        return new self();
    }

    /**
     * @return string
     */
    public function getDefaultUrl(): string
    {
        return 'index.php?module=Approvals&parent=Settings&view=Index';
    }

    /**
     * Returns the URL of the rule form of a module.
     *
     * @param string $moduleName
     *
     * @return string
     */
    public function getEditUrl(string $moduleName): string
    {
        return 'index.php?module=Approvals&parent=Settings&view=Edit&sourceModule=' . urlencode($moduleName);
    }

    /**
     * @return string URL of the discount settings of InventoryItem (matrix with the limits of the item discount check)
     */
    public function getDiscountSettingsUrl(): string
    {
        return 'index.php?module=InventoryItem&parent=Settings&view=Index&tab=discounts';
    }

    /**
     * Returns the picklist fields of a module.
     *
     * @param string $moduleName
     *
     * @return array [field name => translated label]
     */
    public function getPicklistFields(string $moduleName): array
    {
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
        $fields = [];

        if (!$moduleModel) {
            return [];
        }

        foreach ($moduleModel->getFieldsByType('picklist') as $fieldName => $fieldModel) {
            if ($fieldModel->isActiveField()) {
                $fields[$fieldName] = vtranslate($fieldModel->get('label'), $moduleName);
            }
        }

        return $fields;
    }

    /**
     * Returns every value of a picklist field (not limited by the role of the administrator).
     *
     * @param string $moduleName
     * @param string $fieldName
     *
     * @return array [value => translated label]
     */
    public function getPicklistValues(string $moduleName, string $fieldName): array
    {
        if (!$fieldName || !isset($this->getPicklistFields($moduleName)[$fieldName])) {
            return [];
        }

        $values = [];

        foreach (Vtiger_Util_Helper::getPickListValues($fieldName) as $value) {
            $values[$value] = vtranslate($value, $moduleName);
        }

        return $values;
    }

    /**
     * Returns the active users that can approve.
     *
     * @return array [user id => name]
     */
    public function getUsers(): array
    {
        $users = [];

        foreach (Users_Record_Model::getAll(true, false) as $userId => $userModel) {
            $users[$userId] = decode_html($userModel->getName());
        }

        asort($users);

        return $users;
    }

    /**
     * Returns the actions that can be restricted with their translated labels.
     *
     * @return array [action => label]
     */
    public function getActions(): array
    {
        $labels = Core_RecordActionPermission_Model::getActions();
        $actions = [];

        foreach (Approvals_Rule_Model::ACTIONS as $action) {
            $actions[$action] = vtranslate($labels[$action] ?? $action, 'Core');
        }

        return $actions;
    }

    /**
     * Builds the settings of a rule from the submitted form (checked by validateConfig() after the rule normalized them).
     *
     * @param string $moduleName
     * @param array  $data submitted values
     *
     * @return array settings of the rule
     */
    public function getConfigFromData(string $moduleName, array $data): array
    {
        $config = [
            'status_field' => $this->getString($data, 'status_field'),
            'trigger_values' => $this->getList($data, 'trigger_values'),
            'required_values' => $this->getList($data, 'required_values'),
            'pending_value' => $this->getString($data, 'pending_value'),
            'approved_value' => $this->getString($data, 'approved_value'),
            'rejected_value' => $this->getString($data, 'rejected_value'),
            'initial_value' => $this->getString($data, 'initial_value'),
            'convert_values' => $this->getList($data, 'convert_values'),
            // The status transitions have no form yet; saving the rule keeps the stored ones
            'transitions' => isset($data['transitions']) ? (array)$data['transitions'] : Approvals_Rule_Model::getInstance($moduleName)->getTransitions(),
            // The group of the approvers is kept by the rule, the form does not post it
            'approver_group_id' => (int)Approvals_Rule_Model::getInstance($moduleName)->getConfigValue('approver_group_id'),
            'approvers' => $this->getList($data, 'approvers'),
            'notify' => !empty($data['notify']) ? 1 : 0,
            'valid_from' => $this->getString($data, 'valid_from'),
            'check' => isset(Approvals_Check_Model::TYPES[$this->getString($data, 'check')]) ? $this->getString($data, 'check') : Approvals_Rule_Model::CHECK_ALWAYS,
            'restrictions' => [],
        ];

        foreach (Approvals_Rule_Model::PHASES as $phase) {
            $config['restrictions'][$phase] = $this->getList((array)($data['restrictions'] ?? []), $phase);
        }

        // The item discount check takes its limits from the discount matrix of InventoryItem; it has no settings of its own
        $config['check_config'] = [];

        return $config;
    }

    /**
     * Checks the settings of a rule after Approvals_Rule_Model::setConfig() normalized them.
     *
     * @param string $moduleName
     * @param array  $data   submitted values
     * @param array  $config normalized settings of the rule
     *
     * @return void
     * @throws Exception when the settings would block records or create requests in a loop
     */
    public function validateConfig(string $moduleName, array $data, array $config): void
    {
        if (!isset($this->getPicklistFields($moduleName)[$config['status_field']])) {
            throw new Exception(vtranslate('LBL_ERROR_STATUS_FIELD', 'Settings:Approvals'));
        }

        $rejectedValue = (string)$config['rejected_value'];
        $requiredValues = array_merge(
            $this->getList($data, 'trigger_values'),
            $this->getList($data, 'required_values'),
            [$this->getString($data, 'pending_value'), $this->getString($data, 'approved_value')]
        );

        // A rejected or withdrawn record must leave the status values that need an approval
        if (!empty($config['required_values']) && ('' === $rejectedValue || in_array($rejectedValue, $requiredValues, true))) {
            throw new Exception(vtranslate('LBL_ERROR_REJECTED_VALUE', 'Settings:Approvals'));
        }

        // New records start in preparation
        if ('' !== (string)$config['initial_value'] && in_array($config['initial_value'], $config['required_values'], true)) {
            throw new Exception(vtranslate('LBL_ERROR_INITIAL_VALUE', 'Settings:Approvals'));
        }

        if (!empty($data['active']) && empty($config['approvers'])) {
            throw new Exception(vtranslate('LBL_ERROR_APPROVERS', 'Settings:Approvals'));
        }
    }

    /**
     * @param array  $data
     * @param string $key
     *
     * @return string decoded, trimmed value
     */
    protected function getString(array $data, string $key): string
    {
        return trim(decode_html((string)($data[$key] ?? '')));
    }

    /**
     * @param array  $data
     * @param string $key
     *
     * @return array decoded, non-empty values
     */
    protected function getList(array $data, string $key): array
    {
        $values = array_map(fn($value) => trim(decode_html((string)$value)), (array)($data[$key] ?? []));

        return array_values(array_filter($values, 'strlen'));
    }
}
