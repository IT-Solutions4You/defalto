<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

include_once 'include/Webservices/Utils.php';
include_once 'include/Webservices/Create.php';

/**
 * Adds a public comment of the contact to a record visible to the contact, with optional attachments.
 *
 * The comment is saved through the web service layer like comments of the previous portal API, so
 * workflows with the condition "is added from portal" and notifications keep working. Attachments are
 * checked against the portal upload limits and saved by the ModComments file field like in the CRM.
 */
class Api_CommentAddOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.comments.add';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Adds a comment of the signed-in contact to a record visible to the contact, e.g. a reply to a ticket. '
            . 'Attachments are sent as multipart files files[0], files[1], ...; text or at least one attachment is required.';
    }

    /**
     * The operation creates a comment.
     *
     * @return bool False
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Returns the input schema: module, record id and comment text (may be empty when files are attached).
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['module', 'id'],
            'properties' => [
                'module' => $this->getModuleSchema(),
                'id' => $this->getRecordIdSchema(),
                'text' => ['type' => 'string', 'maxLength' => 65000, 'description' => 'Plain text of the comment; may be empty when files are attached'],
            ],
        ];
    }

    /**
     * Returns the output schema: the new comment as in portal.comments.list.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['comment' => ['type' => 'object', 'description' => 'Comment as in portal.comments.list']]];
    }

    /**
     * Checks access to the record and the attachments and creates the comment of the contact.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array ['comment' => new comment]
     * @throws Exception ACCESS_DENIED, NOT_FOUND or VALIDATION_FAILED with details.fields (text, files)
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $policy->checkRecordAccess($params['id'], $params['module'], Core_RecordScope_Model::ACTION_VIEW);
        $text = trim((string)($params['text'] ?? ''));
        $uploadedFiles = $context->getUploadedFiles();

        if (!$policy->hasComments($params['module']) || !Users_Privileges_Model::isPermitted('ModComments', 'CreateView')) {
            throw new Exception('Comments are not available', Core_OperationError_Helper::ACCESS_DENIED);
        }

        $fieldErrors = [];
        $filesError = $policy->getUploadedFilesError($uploadedFiles);

        if ($text === '' && empty($uploadedFiles)) {
            $fieldErrors['text'] = Api_Message_Helper::translate($context, 'LBL_COMMENT_EMPTY');
        }

        if ($filesError !== null) {
            $fieldErrors['files'] = Api_Message_Helper::translate($context, ...$filesError);
        }

        Api_Message_Helper::checkFieldErrors($context, $fieldErrors);

        // The comment text is mandatory in the CRM; a comment with attachments only shows their names.
        if ($text === '') {
            $text = implode(', ', array_column($uploadedFiles, 'name'));
        }

        $user = $context->getUser();
        $fields = [
            'commentcontent' => nl2br(vtlib_purify($text)),
            'related_to' => vtws_getWebserviceEntityId($params['module'], $params['id']),
            'customer' => vtws_getWebserviceEntityId('Contacts', $policy->getContactId()),
            'assigned_user_id' => vtws_getWebserviceEntityId('Users', (int)$user->id),
            'is_private' => 0,
            'from_portal' => true,
            'comment_added_from_portal' => true,
        ];

        if (!empty($uploadedFiles)) {
            $fields['filename'] = '';
        }

        $previousFiles = $_FILES;
        $_FILES = $this->getCommentFiles($uploadedFiles);
        $result = vtws_create('ModComments', $fields, $user);
        $_FILES = $previousFiles;

        $commentId = (int)vtws_getIdComponents($result['id'])[1];
        $commentModel = Vtiger_Record_Model::getInstanceById($commentId, 'ModComments');

        return ['comment' => Api_RecordData_Helper::getCommentValue($commentId, $commentModel->getData(), $policy->getContactId())];
    }

    /**
     * Returns the uploaded files in the $_FILES form the CRM entity save reads for the ModComments file field
     * (uitype 61, field filename): CRMEntity saves each file as an attachment of the comment, as in the CRM.
     *
     * @param array $uploadedFiles Checked uploaded files [['name', 'type', 'tmp_name', 'error', 'size'], ...]
     * @return array $_FILES content, empty without files
     */
    protected function getCommentFiles(array $uploadedFiles): array
    {
        if (empty($uploadedFiles)) {
            return [];
        }

        $files = ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []];

        foreach ($uploadedFiles as $file) {
            foreach (array_keys($files) as $key) {
                $files[$key][] = $file[$key];
            }
        }

        return ['filename' => $files];
    }
}
