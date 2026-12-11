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
 * Reads stored files (vtiger_attachments) together with the record that owns them (a document or a comment),
 * so the portal policy can decide whether a contact may download them.
 */
class Api_Attachment_Model
{
    /**
     * Returns a stored file and its owner by the opaque API file id ("a" followed by the attachment id).
     *
     * @param string $fileId API file id, e.g. a1234
     * @return array|null ['attachmentsid', 'name', 'type', 'path', 'storedname', 'owner_id', 'owner_module'],
     *                    or null for an unknown id, a deleted file or a deleted owner
     */
    public static function getAttachmentByFileId(string $fileId): ?array
    {
        if (!preg_match('/^a([1-9][0-9]{0,18})$/D', $fileId, $matches)) {
            return null;
        }

        $db = PearDatabase::getInstance();
        $result = $db->pquery(
            'SELECT vtiger_attachments.attachmentsid, vtiger_attachments.name, vtiger_attachments.type, vtiger_attachments.path,
                    vtiger_attachments.storedname, vtiger_seattachmentsrel.crmid AS owner_id, owner.setype AS owner_module
                FROM vtiger_attachments
                INNER JOIN vtiger_crmentity attachment ON attachment.crmid = vtiger_attachments.attachmentsid AND attachment.deleted = 0
                INNER JOIN vtiger_seattachmentsrel ON vtiger_seattachmentsrel.attachmentsid = vtiger_attachments.attachmentsid
                INNER JOIN vtiger_crmentity owner ON owner.crmid = vtiger_seattachmentsrel.crmid AND owner.deleted = 0
                WHERE vtiger_attachments.attachmentsid = ?',
            [(int)$matches[1]]
        );
        $row = $db->fetchByAssoc($result);

        if (!$row) {
            return null;
        }

        $row['owner_id'] = (int)$row['owner_id'];
        $row['name'] = decode_html((string)$row['name']);

        return $row;
    }
}
