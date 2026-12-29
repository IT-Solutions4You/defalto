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
 * Check that decides whether a record needs an approval. A check type maps to the class Approvals_<Type>Check_Model.
 */
abstract class Approvals_Check_Model
{
    /** Check types => language key (module Approvals) */
    public const TYPES = [
        Approvals_Rule_Model::CHECK_ALWAYS => 'LBL_CHECK_ALWAYS',
        Approvals_Rule_Model::CHECK_ITEM_DISCOUNT => 'LBL_CHECK_ITEM_DISCOUNT',
    ];

    protected array $config = [];

    /**
     * @param array $config settings of the check (check_config of the rule)
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Returns the check of a type; an unknown type falls back to "always".
     *
     * @param string $type
     * @param array  $config
     *
     * @return self
     */
    public static function getInstance(string $type, array $config = []): self
    {
        $className = 'Approvals_' . $type . 'Check_Model';

        if (!isset(self::TYPES[$type]) || !class_exists($className)) {
            $className = 'Approvals_' . Approvals_Rule_Model::CHECK_ALWAYS . 'Check_Model';
        }

        return new $className($config);
    }

    /**
     * Decides whether the record needs an approval.
     *
     * @param Vtiger_Record_Model $recordModel
     * @param int                 $requesterId user who asks for the approval (his role gives the limits); 0 = current user
     *
     * @return array ['required' => bool, 'reason' => string, 'rows' => array of detail rows]
     */
    abstract public function evaluate(Vtiger_Record_Model $recordModel, int $requesterId = 0): array;
}
