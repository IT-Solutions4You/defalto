<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_RecordAttachments_Model
{
    public const FIELD_NAME = 'record_attachments';

    public static function getLegacyUploads(array $files): array
    {
        return array_diff_key($files, [self::FIELD_NAME => true]);
    }

    public static function getFieldForCreate(Vtiger_Record_Model $record): ?Vtiger_Field_Model
    {
        $module = $record->getModule();

        if ($record->getId() || !self::isAvailable($module)) {
            return null;
        }

        $blocks = $module->getBlocks();
        $blocks = array_filter($blocks, static fn(Vtiger_Block_Model $block): bool => 'Base' === $block->getUITypeName());
        $block = $blocks['LBL_DESCRIPTION_INFORMATION'] ?? reset($blocks);

        return $block ? Core_AttachmentUpload_UIType::getField(self::FIELD_NAME, $block) : null;
    }

    public static function isAvailable(Vtiger_Module_Model $module): bool
    {
        // Calendar consumes its own upload before invitation delivery.
        if (in_array($module->getName(), ['Appointments', 'Documents'], true) || !$module->isEntityModule() ||
            !self::isDocumentUploadEnabled()) {
            return false;
        }

        foreach ($module->getRelations() as $relation) {
            if ('Documents' === $relation->getRelationModuleName() && $relation->isAddActionSupported()) {
                return true;
            }
        }

        return false;
    }

    public static function isDocumentUploadEnabled(): bool
    {
        return vtlib_isModuleActive('Documents') && Users_Privileges_Model::isPermitted('Documents', 'CreateView');
    }

    public static function getNewRecordUploads(Vtiger_Record_Model $record, array $requestUploads): array
    {
        $files = $requestUploads[self::FIELD_NAME] ?? [];

        if (!$files || '' !== $record->get('mode') || !self::isAvailable($record->getModule())) {
            return [];
        }

        return self::getValidUploads($files);
    }

    public static function getValidUploads(array $files): array
    {
        // Save actions see native multipart arrays; entity save hooks see the normalized list.
        if (isset($files['name'])) {
            $files = array_map(
                static fn($name, $type, $tmpName, $error, $size): array => [
                    'name' => $name,
                    'type' => $type,
                    'tmp_name' => $tmpName,
                    'error' => $error,
                    'size' => $size,
                ],
                (array)$files['name'],
                (array)$files['type'],
                (array)$files['tmp_name'],
                (array)$files['error'],
                (array)$files['size']
            );
        }

        $maxBytes = Vtiger_Util_Helper::getMaxUploadSizeInBytes();

        return array_filter($files, static fn(array $file): bool => self::isValidUpload($file, $maxBytes));
    }

    private static function isValidUpload(array $file, float $maxBytes): bool
    {
        return !empty($file['name']) && UPLOAD_ERR_OK === $file['error'] &&
            $file['size'] > 0 && $file['size'] <= $maxBytes && is_uploaded_file($file['tmp_name']);
    }

    public static function saveDocumentUploads(int $recordId, array $files): void
    {
        if (!$files) {
            return;
        }

        $folders = Documents_Module_Model::getAllFolders();
        $folderId = isset($folders[0]) ? $folders[0]->getId() : 1;
        $ownerId = Users_Record_Model::getCurrentUserModel()->getId();

        foreach ($files as $file) {
            $attachment = Core_Attachment_Model::getInstance('Documents');

            if (!$attachment->copyUploadedFile($file)) {
                continue;
            }

            $document = Documents_Record_Model::createFromAttachment(
                $attachment,
                $file['name'],
                filesize($attachment->getSaveFile()),
                (int)$folderId,
                (int)$ownerId
            );
            $document->saveDocumentsRelation($recordId, (int)$document->getId());
        }
    }
}
