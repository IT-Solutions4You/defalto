<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_AttachmentUpload_UIType extends Vtiger_Base_UIType
{
    public static function getField(string $name, Vtiger_Block_Model $block, string $label = 'LBL_ATTACHMENTS'): Vtiger_Field_Model
    {
        $field = new Vtiger_Field_Model();

        return $field->set('block', $block)
            ->set('module', $block->getModuleInstance())
            ->set('id', 0)
            ->set('name', $name)
            ->set('column', $name)
            ->set('label', $label)
            ->set('fieldDataType', 'AttachmentUpload')
            ->set('uitype', 1)
            ->set('typeofdata', 'V~O')
            ->set('displaytype', 1)
            ->set('presence', 2)
            ->set('quickcreate', 2)
            ->set('readonly', 0)
            ->set('fieldvalue', '');
    }

    public function getTemplateName(): string
    {
        return 'uitypes/AttachmentUpload.tpl';
    }
}
