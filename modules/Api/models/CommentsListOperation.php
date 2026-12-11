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
 * Lists the public comments of a record visible to the contact, oldest first, with their attachments.
 */
class Api_CommentsListOperation_Model extends Api_PortalOperation_Model
{
    /** Largest number of comments returned by one call. */
    protected const MAX_COMMENTS = 200;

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
        return 'Lists the public comments of a record visible to the signed-in contact, oldest first, with their attachments. Internal (private) comments are never returned.';
    }

    /**
     * Returns the input schema: module, record id and optional paging (all comments up to 200 by default).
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
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_COMMENTS, 'default' => self::MAX_COMMENTS],
            ],
        ];
    }

    /**
     * Returns the output schema: comments, oldest first; paging is sent in meta.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Paging is sent in meta: page, limit and total',
            'properties' => [
                'comments' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'integer'],
                            'text' => ['type' => 'string', 'description' => 'Plain text with line breaks'],
                            'author' => ['type' => 'object', 'description' => '{name, type: contact|user}'],
                            'own' => ['type' => 'boolean', 'description' => 'Written by the signed-in contact'],
                            'created' => ['type' => 'string', 'format' => 'date-time'],
                            'attachments' => ['type' => 'array', 'description' => 'Files {id, name, size} for portal.files.download'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Checks access to the record and returns its public comments, oldest first.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array ['comments' => list]
     * @throws Exception ACCESS_DENIED or NOT_FOUND
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $policy->checkRecordAccess($params['id'], $params['module'], Core_RecordScope_Model::ACTION_VIEW);

        if (!$policy->hasComments($params['module'])) {
            throw new Exception('Comments are not available', Core_OperationError_Helper::ACCESS_DENIED);
        }

        $queryGenerator = Core_QueryGenerator_Model::getInstance('ModComments');
        $queryGenerator->setFields(['id', 'commentcontent', 'customer', 'assigned_user_id', 'createdtime']);
        $queryGenerator->addFieldColumnCondition('related_to', '=', $params['id']);
        $queryGenerator->addFieldColumnCondition('is_private', '=', 0);
        $total = $queryGenerator->countRecords();
        $queryGenerator->setOrderByColumns(['vtiger_crmentity.createdtime' => 'ASC', $queryGenerator->getBaseTableIndexColumn() => 'ASC']);
        $queryGenerator->setOrderByClauseRequired(true);
        $queryGenerator->setLimit($params['limit']);
        $queryGenerator->setOffset(($params['page'] - 1) * $params['limit']);
        $comments = [];

        foreach ($queryGenerator->getProjectedRows() as $commentId => $row) {
            $comments[] = Api_RecordData_Helper::getCommentValue((int)$commentId, $row, $policy->getContactId());
        }

        $context->setResponseMeta(['page' => $params['page'], 'limit' => $params['limit'], 'total' => $total]);

        return ['comments' => $comments];
    }
}
