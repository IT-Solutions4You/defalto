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
 * Downloads a stored file the contact may see: the file of a document or an attachment of a public comment.
 * The answer is the file itself; files outside the contact scope are reported as NOT_FOUND.
 */
class Api_FilesDownloadOperation_Model extends Api_PortalOperation_Model
{
    /** Media types sent as stored; they cannot run scripts in a browser. */
    protected const SAFE_MEDIA_TYPES = [
        'application/pdf', 'text/plain', 'text/csv', 'image/png', 'image/jpeg', 'image/gif', 'image/webp',
        'application/zip', 'application/msword', 'application/vnd.ms-excel', 'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/vnd.oasis.opendocument.text', 'application/vnd.oasis.opendocument.spreadsheet',
    ];

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.files.download';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Downloads a file by its id from a file field of a document or from the attachments of a comment. The response is the file, errors are JSON.';
    }

    /**
     * Returns the input schema: file id.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['file'],
            'properties' => [
                'file' => ['type' => 'string', 'maxLength' => 64, 'description' => 'File id, e.g. a1234, from a file value or a comment attachment'],
            ],
        ];
    }

    /**
     * Checks that the contact may see the owner of the file and answers with the file.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Empty result; the file is set as the response of the context
     * @throws Exception NOT_FOUND for an unknown file or a file outside the contact scope
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $attachment = Api_Attachment_Model::getAttachmentByFileId((string)$params['file']);
        $path = $attachment !== null ? Core_Storage_Model::getInstance()->getAttachmentFilePath($attachment) : '';

        if ($attachment === null || !is_file($path) || !$policy->isFileAccessible($attachment['owner_id'], (string)$attachment['owner_module'])) {
            throw new Exception('LBL_ERROR_NOT_FOUND', Core_OperationError_Helper::NOT_FOUND);
        }

        $context->setResponseFile($attachment['name'], $this->getSafeMediaType((string)$attachment['type']), null, $path);

        return [];
    }

    /**
     * Returns the media type the file is sent with. The stored type comes from the uploader, so only types that
     * browsers never run as a page are kept; anything else (HTML, SVG, scripts, unknown) is sent as binary data.
     *
     * @param string $storedType Media type stored with the attachment
     * @return string Media type of the download
     */
    protected function getSafeMediaType(string $storedType): string
    {
        $type = strtolower(trim(explode(';', $storedType)[0]));

        if (in_array($type, self::SAFE_MEDIA_TYPES, true)) {
            return $type;
        }

        return 'application/octet-stream';
    }
}
