<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Ordered recipient rules shared by template modules. Resolution belongs to the consumer. */
class Core_TemplateRecipient_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_template_recipients';
    protected string $tableId = 'id';

    public static function getInstance(): self
    {
        return new self();
    }

    public function getTemplateRecipientTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    public function isInstalled(): bool
    {
        return Vtiger_Utils::CheckTable($this->table);
    }

    public function createTables(): void
    {
        $this->getTemplateRecipientTable()->createTable()
            ->createColumn('module', 'VARCHAR(100) NOT NULL')
            ->createColumn('template_id', 'INT(19) NOT NULL')
            ->createColumn('recipient_type', 'VARCHAR(3) NOT NULL')
            ->createColumn('source', 'VARCHAR(30) NOT NULL')
            ->createColumn('value', 'VARCHAR(255) NOT NULL')
            ->createColumn('sequence', 'INT(11) NOT NULL DEFAULT 0')
            ->createKey('KEY IF NOT EXISTS `template_idx` (`module`, `template_id`)');
    }

    public function getRules(string $module, array $templateIds): array
    {
        $templateIds = array_values(array_filter(array_map('intval', $templateIds)));

        if (!$templateIds || !$this->isInstalled()) {
            return [];
        }

        $table = $this->getTemplateRecipientTable();
        $result = $table->selectResult([], ['module' => $module, 'template_id' => $templateIds]);
        $rules = [];

        while ($row = $table->getDB()->fetchByAssoc($result)) {
            $rules[] = $row;
        }

        usort($rules, static fn(array $a, array $b) => [(int)$a['sequence'], (int)$a['id']] <=> [(int)$b['sequence'], (int)$b['id']]);

        return $rules;
    }

    public function saveRules(string $module, int $templateId, array $rules): void
    {
        if (!$this->isInstalled() || $templateId < 1) {
            return;
        }

        $table = $this->getTemplateRecipientTable();
        $table->deleteData(['module' => $module, 'template_id' => $templateId]);

        foreach (array_values($rules) as $sequence => $rule) {
            $table->insertData([
                'module' => $module,
                'template_id' => $templateId,
                'recipient_type' => $rule['recipient_type'],
                'source' => $rule['source'],
                'value' => $rule['value'],
                'sequence' => $sequence + 1,
            ]);
        }
    }

    public function deleteByTemplate(string $module, array $templateIds): void
    {
        if (!$templateIds || !$this->isInstalled()) {
            return;
        }

        $this->getTemplateRecipientTable()->deleteData(['module' => $module, 'template_id' => array_map('intval', $templateIds)]);
    }

    public function deleteByModule(string $module): void
    {
        if ($this->isInstalled()) {
            $this->getTemplateRecipientTable()->deleteData(['module' => $module]);
        }
    }
}
