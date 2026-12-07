<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_Checklist_UIType extends Vtiger_Base_UIType
{
    public function getScriptNames(): array
    {
        return ['modules.Core.resources.Checklist'];
    }

    public function getTemplateName()
    {
        return 'uitypes/Checklist.tpl';
    }

    public function getDetailViewTemplateName()
    {
        return 'uitypes/ChecklistDetailView.tpl';
    }

    public function getHeaderViewTemplateName(): string
    {
        return 'uitypes/ChecklistSummary.tpl';
    }

    public function getHeaderDisplayValue($value, $record = false, $recordInstance = false)
    {
        $recordId = $recordInstance ? (int)$recordInstance->getId() : (int)$record;
        $model = Core_Checklist_Model::getInstance();

        if (!$recordId) {
            return '0/' . count($model->getLines(decode_html((string)$value)));
        }

        $checklist = $model->getChecklist($recordId, (int)$this->getFieldModel()->getId());

        return $checklist['completed'] . '/' . $checklist['total'];
    }

    public function getRequestValue(mixed $fieldValue): mixed
    {
        if ($fieldValue === null) {
            return null;
        }

        if (!is_string($fieldValue)) {
            throw new Exception(vtranslate('LBL_CHECKLIST_INVALID_TEXT', 'Core'));
        }

        $model = Core_Checklist_Model::getInstance();
        $lines = $model->getLines($fieldValue);

        foreach ($lines as $line) {
            $model->validateText($line);
        }

        $text = implode("\n", $lines);
        $model->validateFieldLength($text);

        return Vtiger_Util_Helper::validateFieldValue($text, $this->getFieldModel());
    }

    public function getDisplayValue($value, $record = false, $recordInstance = false)
    {
        return $value;
    }

    public function getChecklistContext(int $recordId, mixed $draftStates = ''): array
    {
        $model = Core_Checklist_Model::getInstance();
        $field = $this->getFieldModel();
        $fieldId = (int)$field->getId();

        if (!$recordId) {
            $items = $model->getDraftItems(decode_html((string)$field->get('fieldvalue')), $draftStates);
            $completed = count(array_filter($items, static fn(array $item): bool => $item['checked']));

            return [
                'editable' => $model->isNewFieldEditable($field),
                'draft_states' => json_encode(array_map(static fn(array $item): int => (int)$item['checked'], $items)),
                'checklist' => [
                    'id' => 0, 'title' => vtranslate($field->get('label'), $field->getModuleName()),
                    'items' => $items, 'revision' => hash('sha256', ''), 'completed' => $completed, 'total' => count($items),
                    'percent' => $items ? (int)round(100 * $completed / count($items)) : 0,
                ],
            ];
        }

        $context = $model->getContext($recordId, $fieldId);
        $context['checklist'] = $model->getChecklist($recordId, $fieldId);

        return $context;
    }
}
