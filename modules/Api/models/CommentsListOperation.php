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
 * Lists the public comments of a record visible to the contact, newest first.
 */
class Api_CommentsListOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.comments.list';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Lists the public comments of a record visible to the signed-in contact, newest first. Internal (private) comments are never returned.';
    }

    /**
     * Returns the input schema: module, record id and paging.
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
                'page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100000, 'default' => 1],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => Api_Config_Model::getInt('max_page_size'), 'default' => 20],
            ],
        ];
    }

    /**
     * Returns the output schema: comments and paging.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'comments' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'integer'],
                            'text' => ['type' => 'string'],
                            'author' => ['type' => 'string'],
                            'byContact' => ['type' => 'boolean', 'description' => 'Written by the signed-in contact'],
                            'createdAt' => ['type' => 'string', 'format' => 'date-time'],
                        ],
                    ],
                ],
                'page' => ['type' => 'integer'],
                'limit' => ['type' => 'integer'],
                'total' => ['type' => 'integer'],
            ],
        ];
    }

    /**
     * Checks access to the record and returns one page of its public comments.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Comments and paging
     * @throws Exception ACCESS_DENIED or NOT_FOUND
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $policy->checkRecordAccess($params['id'], $params['module'], Core_RecordScope_Model::ACTION_VIEW);

        if (!$policy->isCommentModule($params['module']) || !vtlib_isModuleActive('ModComments') || !Users_Privileges_Model::isPermitted('ModComments', 'DetailView')) {
            throw new Exception('Comments are not available', Core_OperationError_Helper::ACCESS_DENIED);
        }

        $commentsModel = Vtiger_Module_Model::getInstance('ModComments');
        $queryGenerator = Core_QueryGenerator_Model::getInstance('ModComments');
        $queryGenerator->setFields(['id', 'commentcontent', 'customer', 'assigned_user_id', 'createdtime']);
        $queryGenerator->addFieldColumnCondition('related_to', '=', $params['id']);
        $queryGenerator->addFieldColumnCondition('is_private', '=', 0);
        $total = $queryGenerator->countRecords();
        $queryGenerator->setOrderByColumns(['vtiger_crmentity.createdtime' => 'DESC', $queryGenerator->getBaseTableIndexColumn() => 'DESC']);
        $queryGenerator->setOrderByClauseRequired(true);
        $queryGenerator->setLimit($params['limit']);
        $queryGenerator->setOffset(($params['page'] - 1) * $params['limit']);
        $comments = [];

        foreach ($queryGenerator->getProjectedRows() as $commentId => $row) {
            $customerId = (int)$row['customer'];
            $comments[] = [
                'id' => (int)$commentId,
                'text' => Api_RecordData_Helper::getFieldData($commentsModel->getField('commentcontent'), $row['commentcontent'])['display'],
                'author' => decode_html($customerId > 0 ? (string)Vtiger_Functions::getCRMRecordLabel($customerId) : (string)getUserFullName((int)$row['assigned_user_id'])),
                'byContact' => $customerId === $policy->getContactId(),
                'createdAt' => Api_RecordData_Helper::convertValue($commentsModel->getField('createdtime'), $row['createdtime']),
            ];
        }

        return [
            'comments' => $comments,
            'page' => $params['page'],
            'limit' => $params['limit'],
            'total' => $total,
        ];
    }
}
