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
 * Matrix table of the Discounts tab. Rendered inside Index.tpl and again by ajax when a field select changes; the ajax
 * request carries the fields and the values entered so far (`matrix`, JSON in the shape of the saved matrix), so cells
 * of rows/columns that still exist keep their unsaved values.
 */
class Settings_InventoryItem_DiscountMatrix_View extends Settings_Vtiger_IndexAjax_View
{
    /**
     * Fields proposed until the matrix is saved for the first time.
     */
    protected const DEFAULT_FIELDS = [
        'product_field' => 'productcategory',
        'service_field' => 'servicecategory',
        'account_field' => 'discount_group',
    ];

    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request)
    {
        $matrix = $request->get('matrix');
        $matrix = is_array($matrix) ? $matrix : [];

        foreach (self::DEFAULT_FIELDS as $fieldKey => $fieldName) {
            $matrix[$fieldKey] = (string)$request->get($fieldKey);
        }

        $qualifiedName = $request->getModule(false);
        $viewer = $this->getViewer($request);
        $viewer->assign('QUALIFIED_MODULE', $qualifiedName);
        self::assignDiscountMatrix($viewer, $matrix);

        $viewer->view('DiscountMatrix.tpl', $qualifiedName);
    }

    /**
     * Matrix of the saved settings; before the first save the default picklist fields are proposed.
     *
     * @return array
     */
    public static function getSavedMatrix(): array
    {
        $matrix = InventoryItem_Discount_Model::getMatrix();

        if ('' !== InventoryItem_Module_Model::getSetting(InventoryItem_Module_Model::SETTING_DISCOUNT_MATRIX)) {
            return $matrix;
        }

        $modules = ['product_field' => 'Products', 'service_field' => 'Services', 'account_field' => 'Accounts'];

        foreach (self::DEFAULT_FIELDS as $fieldKey => $fieldName) {
            if (InventoryItem_Discount_Model::isPicklistField($modules[$fieldKey], $fieldName)) {
                $matrix[$fieldKey] = $fieldName;
            }
        }

        return $matrix;
    }

    /**
     * Assigns DISCOUNT_FIELDS (field key => selected field name), DISCOUNT_FIELD_OPTIONS (field key => field name => label),
     * DISCOUNT_COLUMNS (column key => label) and DISCOUNT_SECTIONS (section => label, field label, rows with cells).
     * A field that is not a picklist field of its module is shown as not selected.
     *
     * @param Vtiger_Viewer $viewer
     * @param array         $matrix fields, cells and skip_rows in the shape of InventoryItem_Discount_Model::getMatrix()
     *
     * @return void
     */
    public static function assignDiscountMatrix(Vtiger_Viewer $viewer, array $matrix): void
    {
        $fieldModules = array_flip(InventoryItem_Discount_Model::getSectionFieldKeys()) + ['account_field' => 'Accounts'];
        $fields = [];
        $fieldOptions = [];
        $fieldModels = [];

        foreach ($fieldModules as $fieldKey => $module) {
            $picklistFields = InventoryItem_Discount_Model::getPicklistFields($module);
            $fieldName = (string)($matrix[$fieldKey] ?? '');
            $fieldOptions[$fieldKey] = [];

            foreach ($picklistFields as $picklistFieldName => $fieldModel) {
                $fieldOptions[$fieldKey][$picklistFieldName] = vtranslate($fieldModel->get('label'), $module);
            }

            $fields[$fieldKey] = isset($picklistFields[$fieldName]) ? $fieldName : '';
            $fieldModels[$fieldKey] = $picklistFields[$fields[$fieldKey]] ?? null;
        }

        $columns = self::getKeyLabels($fieldModels['account_field']) + [InventoryItem_Discount_Model::DEFAULT_KEY => vtranslate('LBL_DISCOUNT_DEFAULT_COLUMN', 'Settings:InventoryItem')];
        $sections = [];

        foreach (InventoryItem_Discount_Model::getSectionFieldKeys() as $section => $fieldKey) {
            $sectionCells = is_array($matrix['cells'][$section] ?? null) ? $matrix['cells'][$section] : [];
            $skipRows = is_array($matrix['skip_rows'][$section] ?? null) ? array_map('strval', $matrix['skip_rows'][$section]) : [];
            $rows = [];

            if (null !== $fieldModels[$fieldKey]) {
                $rowLabels = self::getKeyLabels($fieldModels[$fieldKey]) + [InventoryItem_Discount_Model::DEFAULT_KEY => vtranslate('LBL_DISCOUNT_DEFAULT_ROW', 'Settings:InventoryItem')];

                foreach ($rowLabels as $rowKey => $rowLabel) {
                    $cells = [];

                    foreach (array_keys($columns) as $columnKey) {
                        $cell = $sectionCells[$rowKey][$columnKey] ?? [];
                        $cells[$columnKey] = [
                            'auto' => self::getPercentDisplay($cell['auto'] ?? null),
                            'max'  => self::getPercentDisplay($cell['max'] ?? null),
                        ];
                    }

                    $rows[$rowKey] = [
                        'label' => $rowLabel,
                        'skip'  => in_array((string)$rowKey, $skipRows, true),
                        'cells' => $cells,
                    ];
                }
            }

            $sections[$section] = [
                'label' => vtranslate($section, $section),
                'rows'  => $rows,
            ];
        }

        $viewer->assign('DISCOUNT_FIELDS', $fields);
        $viewer->assign('DISCOUNT_FIELD_OPTIONS', $fieldOptions);
        $viewer->assign('DISCOUNT_COLUMNS', $columns);
        $viewer->assign('DISCOUNT_SECTIONS', $sections);
        $viewer->assign('DISCOUNT_DEFAULT_KEY', InventoryItem_Discount_Model::DEFAULT_KEY);
    }

    /**
     * @param Vtiger_Field_Model|null $fieldModel
     *
     * @return array picklist value => translated label; empty without a field
     */
    protected static function getKeyLabels(?Vtiger_Field_Model $fieldModel): array
    {
        $labels = [];

        foreach ((array)($fieldModel?->getPicklistValues() ?? []) as $value => $label) {
            $labels[(string)$value] = $label;
        }

        return $labels;
    }

    /**
     * @param mixed $value stored percentage or the value entered so far
     *
     * @return string
     */
    protected static function getPercentDisplay(mixed $value): string
    {
        return null === $value || is_array($value) ? '' : trim((string)$value);
    }
}
