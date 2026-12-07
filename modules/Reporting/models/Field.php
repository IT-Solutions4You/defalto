<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Reporting_Field_Model extends Vtiger_Field_Model
{
    public $module;
    public static array $fullWidth = ['report_type', 'primary_module', 'fields', 'sort_by', 'calculation', 'labels', 'filter', 'chart_config', 'sharing_type', 'sharing'];
    public static array $customWidth = ['fields', 'labels', 'filter', 'calculation', 'sort_by', 'width', 'align', 'chart_config'];
    public static array $disabledAjaxEditable = [
        'report_type',
        'primary_module',
        'fields',
        'sort_by',
        'calculation',
        'labels',
        'filter',
        'group_by',
        'chart_type',
        'chart_position',
        'chart_config',
        'group_by_currency',
        'sharing_type',
        'sharing',
    ];
    public static array $halfWidth = ['description'];

    public function isDistributionField(): bool
    {
        return str_starts_with($this->getName(), 'distribution_');
    }

    public function get($propertyName)
    {
        return $propertyName === 'label' ? $this->getLabel() : parent::get($propertyName);
    }

    public function getLabel(): string
    {
        $label = parent::getLabel();

        return $this->isDistributionField() ? vtranslate($label, 'Settings:Reporting') : $label;
    }

    public function isViewable()
    {
        return $this->getName() !== 'distribution_revision' && parent::isViewable()
            && (!$this->isDistributionField() || Users_Record_Model::getCurrentUserModel()->isAdminUser());
    }

    public function isViewableInDetailView()
    {
        return $this->isDistributionField() ? $this->isViewable() : parent::isViewableInDetailView();
    }

    public function isEditable()
    {
        return !$this->isDistributionField() && parent::isEditable();
    }

    public function isAjaxEditable()
    {
        return !$this->isDistributionField() && parent::isAjaxEditable();
    }

    public function isMassEditable()
    {
        return !$this->isDistributionField() && parent::isMassEditable();
    }

    /**
     * @throws Exception
     */
    public function getPicklistValues()
    {
        return $this->getReportingPicklistValues() ?? parent::getPicklistValues();
    }

    protected function getReportingPicklistValues(): ?array
    {
        return match ($this->get('name')) {
            'report_type' => $this->getReportTypeOptions(),
            'primary_module' => $this->getPrimaryModuleOptions(),
            'folder' => $this->getDocumentFolders(),
            'sharing', 'distribution_members' => $this->getSharingOptions(),
            'distribution_frequency' => $this->getDistributionFrequencyOptions(),
            'distribution_weekday' => $this->getDistributionWeekdayOptions(),
            default => null,
        };
    }

    public function getFieldDataType()
    {
        return match ($this->get('name')) {
            'fields' => 'fields',
            'labels' => 'labels',
            'sort_by' => 'sorts',
            'calculation' => 'calculations',
            'filter' => 'filters',
            'width' => 'width',
            'align' => 'align',
            'group_by' => 'grouping',
            'chart_config' => 'chartaxes',
            default => parent::getFieldDataType(),
        };
    }

    public function isTableFullWidth(): bool
    {
        if (in_array($this->getName(), self::$fullWidth)) {
            return true;
        }

        if (in_array($this->getName(), self::$halfWidth)) {
            return false;
        }

        return parent::isTableFullWidth();
    }

    public function isTableCustomWidth(): bool
    {
        return in_array($this->getName(), self::$customWidth);
    }

    public function getDisplayValue($value, $record = false, $recordInstance = false)
    {
        if (in_array($this->getName(), ['distribution_frequency', 'distribution_weekday'], true)) {
            return $this->getPicklistValues()[$value] ?? '';
        }

        if ($this->getName() === 'distribution_members') {
            $options = $this->getSharingOptions();
            $members = array_filter(explode(' |##| ', (string)$value));
            $labels = array_map(static fn(string $id): string => $options[$id] ?? $id, $members);

            return htmlspecialchars(implode(', ', $labels), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        if ('folder' === $this->getName()) {
            return $this->getDocumentFolders()[$value];
        }

        return parent::getDisplayValue($value, $record, $recordInstance);
    }

    /**
     * @throws Exception
     */
    public function getEditablePicklistValues()
    {
        return $this->getReportingPicklistValues() ?? parent::getEditablePicklistValues();
    }

    public function getReportTypeOptions(): array
    {
        return [
            'tabular' => vtranslate('tabular', 'Reporting'),
            'summary' => vtranslate('summary', 'Reporting'),
        ];
    }

    public function getDistributionFrequencyOptions(): array
    {
        return [
            'daily' => vtranslate('daily', 'Settings:Reporting'),
            'weekly' => vtranslate('weekly', 'Settings:Reporting'),
            'monthly' => vtranslate('monthly', 'Settings:Reporting'),
        ];
    }

    public function getDistributionWeekdayOptions(): array
    {
        $options = [];

        foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'] as $day => $label) {
            $options[$day] = vtranslate($label, 'Core');
        }

        return $options;
    }

    public function getPrimaryModuleOptions(): array
    {
        $modules = Vtiger_Module_Model::getEntityModules();
        $option = [];

        foreach ($modules as $module) {
            if (!Reporting_Fields_Model::isModuleViewable($module)) {
                continue;
            }

            $moduleName = $module->getName();
            $option[$moduleName] = vtranslate($moduleName, $moduleName);
        }

        return $option;
    }

    public function getSharingOptions(): array
    {
        $sharing = new Core_SharingRecord_Model();
        $members = $sharing->getMembersOptions();
        $options = [];

        foreach ($members as $memberType => $memberRecords) {
            foreach ($memberRecords as $member) {
                $options[$member->get('id')] = vtranslate($memberType) . ': ' . $member->get('name');
            }
        }

        return $options;
    }
}
