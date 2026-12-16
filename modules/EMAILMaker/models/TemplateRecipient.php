<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** EMAIL Maker recipient choices, validation and record-specific resolution. */
class EMAILMaker_TemplateRecipient_Model
{
    private array $options = [];

    public static function getInstance(): self
    {
        return new self();
    }

    public function getOptions(string $moduleName): array
    {
        if (isset($this->options[$moduleName])) {
            return $this->options[$moduleName];
        }

        $options = [
            'owner:' => vtranslate('LBL_RECIPIENT_OWNER', 'EMAILMaker'),
            'sender:' => vtranslate('LBL_RECIPIENT_SENDER', 'EMAILMaker'),
        ];
        $user = Users_Record_Model::getCurrentUserModel();

        foreach ($user->getAccessibleUsers() as $id => $name) {
            $options['user:' . $id] = vtranslate('SINGLE_Users', 'Users') . ' → ' . decode_html($name);
        }

        foreach ($user->getAccessibleGroups() as $id => $name) {
            $options['group:' . $id] = vtranslate('LBL_GROUP', 'Users') . ' → ' . decode_html($name);
        }

        if ($this->isModuleAccessible($moduleName)) {
            $module = Vtiger_Module_Model::getInstance($moduleName);
            $this->addFieldOptions($options, $module, '', vtranslate($moduleName, $moduleName));

            foreach ($module->getFieldsByType('reference') as $field) {
                if (!$field->isViewable()) {
                    continue;
                }

                foreach ($field->getReferenceList() as $relatedModule) {
                    if ($this->isModuleAccessible($relatedModule)) {
                        $label = vtranslate($field->get('label'), $moduleName) . ' → ' . vtranslate($relatedModule, $relatedModule);
                        $this->addFieldOptions($options, Vtiger_Module_Model::getInstance($relatedModule), $field->getName(), $label);
                    }
                }
            }
        }

        return $this->options[$moduleName] = $options;
    }

    private function isModuleAccessible(string $moduleName): bool
    {
        return '' !== $moduleName && vtlib_isModuleActive($moduleName) && Users_Privileges_Model::isPermitted($moduleName, 'DetailView');
    }

    private function addFieldOptions(array &$options, Vtiger_Module_Model $module, string $reference, string $label): void
    {
        foreach ($module->getFieldsByType('email') as $field) {
            if ($field->isViewable()) {
                $options['field:' . $reference . ':' . $module->getName() . ':' . $field->getName()] = $label . ' → ' . vtranslate($field->get('label'), $module->getName());
            }
        }
    }

    public function getEditData(int $templateId, string $moduleName): array
    {
        $options = $this->getOptions($moduleName);
        $rules = [];

        foreach (Core_TemplateRecipient_Model::getInstance()->getRules('EMAILMaker', [$templateId]) as $rule) {
            $choice = $rule['source'] . ':' . $rule['value'];
            $rule['choice'] = $choice;
            $rule['label'] = $options[$choice] ?? vtranslate('LBL_NOT_ACCESSIBLE', 'Vtiger');
            $rules[] = $rule;
        }

        return ['available' => Core_TemplateRecipient_Model::getInstance()->isInstalled(), 'options' => $options, 'rules' => $rules];
    }

    public function saveRules(int $templateId, string $moduleName, array $rows): void
    {
        $options = $this->getOptions($moduleName);
        $rules = [];
        $seen = [];
        $existing = [];

        foreach (Core_TemplateRecipient_Model::getInstance()->getRules('EMAILMaker', [$templateId]) as $rule) {
            $existing[$rule['recipient_type'] . ':' . $rule['source'] . ':' . $rule['value']] = true;
        }

        foreach ($rows as $row) {
            if (!$this->isRecipientRow($row)) {
                continue;
            }

            $choice = (string)($row['choice'] ?? '');
            $type = (string)($row['recipient_type'] ?? '');

            if (!$this->isRecipientChoiceAllowed($type, $choice, $options, $existing) || isset($seen[$type . ':' . $choice])) {
                continue;
            }

            [$source, $value] = explode(':', $choice, 2);
            $rules[] = ['recipient_type' => $type, 'source' => $source, 'value' => $value];
            $seen[$type . ':' . $choice] = true;
        }

        Core_TemplateRecipient_Model::getInstance()->saveRules('EMAILMaker', $templateId, $rules);
    }

    private function isRecipientRow(mixed $row): bool
    {
        return is_array($row) && is_string($row['choice'] ?? null) && is_string($row['recipient_type'] ?? null);
    }

    private function isRecipientChoiceAllowed(string $type, string $choice, array $options, array $existing): bool
    {
        $allowedType = in_array($type, ['cc', 'bcc'], true) || ('to' === $type && str_starts_with($choice, 'field:'));

        return $allowedType && (isset($options[$choice]) || isset($existing[$type . ':' . $choice]));
    }

    public function getPreselection(array $templateIds, string $moduleName, int $recordId = 0): array
    {
        $options = $this->getOptions($moduleName);
        $data = [];
        $toSelections = [];
        $record = null;
        $recordLoaded = false;

        foreach (Core_TemplateRecipient_Model::getInstance()->getRules('EMAILMaker', $templateIds) as $rule) {
            $choice = $rule['source'] . ':' . $rule['value'];
            $templateId = (int)$rule['template_id'];
            $isTo = 'to' === $rule['recipient_type'];

            if ($isTo) {
                if (!$recordId || !empty($toSelections[$templateId]['id'])) {
                    continue;
                }

                if (!isset($toSelections[$templateId])) {
                    $template = EMAILMaker_Record_Model::getInstanceById($templateId);

                    if (!$template || $template->get('module') !== $moduleName) {
                        continue;
                    }

                    $toSelections[$templateId] = ['id' => '', 'type' => 'to', 'label' => ''];
                }
            }

            if (!isset($options[$choice])) {
                continue;
            }

            $label = $options[$choice];

            if ($recordId) {
                if (!$recordLoaded) {
                    $record = $this->getAccessibleRecord($recordId, $moduleName);
                    $recordLoaded = true;
                }

                if ($isTo) {
                    $selection = $record ? $this->getToSelection($rule, $record, $label) : null;

                    if ($selection) {
                        $toSelections[$templateId] = $selection;
                    }

                    continue;
                }

                $addresses = $record ? $this->getRuleAddresses($rule, $record) : [];

                if (!$addresses && 'sender' !== $rule['source']) {
                    continue;
                }

                if ($addresses) {
                    $label .= ': ' . implode(', ', $addresses);
                }
            }

            $data[$templateId][] = [
                'id' => 'template_recipient|' . $rule['id'] . '|EMAILMaker',
                'type' => $rule['recipient_type'],
                'label' => $label,
            ];
        }

        foreach ($toSelections as $templateId => $selection) {
            $data[$templateId][] = $selection;
        }

        return $data;
    }

    private function getToSelection(array $rule, object $record, string $label): ?array
    {
        if ('field' !== $rule['source']) {
            return null;
        }

        [$target, $fieldName] = $this->getFieldRecipient($rule['value'], $record);
        $address = $target ? trim((string)$target->get($fieldName)) : '';

        if (!$target || $target->get('emailoptout') || !filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return [
            'id' => implode('|', [$target->getId(), $fieldName, $target->getModuleName()]),
            'type' => 'to',
            'label' => $label . ': ' . $address,
        ];
    }

    public function hasSelectedRules(array $fieldLists): bool
    {
        foreach (['cc', 'bcc'] as $type) {
            foreach ((array)($fieldLists[$type] ?? []) as $value) {
                if (str_starts_with((string)$value, 'template_recipient|')) {
                    return true;
                }
            }
        }

        return false;
    }

    public function getSelectedAddresses(int $templateId, object $record, array $fieldLists, string $sender = ''): array
    {
        $template = EMAILMaker_Record_Model::getInstanceById($templateId);

        if (!$template || !$this->isTemplateAvailableForRecord($templateId, $template, $record)) {
            return [];
        }

        $options = $this->getOptions($record->getModuleName());
        $rules = Core_TemplateRecipient_Model::getInstance()->getRules('EMAILMaker', [$templateId]);

        return $this->getSelectedRuleAddresses($record, $fieldLists, $sender, $rules, $options);
    }

    /** Load shared metadata once; record permissions and template conditions stay record-specific. */
    public function getSelectedRecordRecipients(int $templateId, array $sourceIds, array $fieldLists, string $sender = ''): array
    {
        $template = null;
        $templateLoaded = false;
        $rules = null;
        $recipients = [];

        foreach ($sourceIds as $sourceId) {
            $moduleName = getSalesEntityType($sourceId);
            $record = $moduleName ? $this->getAccessibleRecord((int)$sourceId, $moduleName) : null;

            if (!$record) {
                continue;
            }

            if (!$templateLoaded) {
                $template = EMAILMaker_Record_Model::getInstanceById($templateId);
                $templateLoaded = true;
            }

            if (!$template || !$this->isTemplateAvailableForRecord($templateId, $template, $record)) {
                continue;
            }

            $options = $this->getOptions($moduleName);

            if (null === $rules) {
                $rules = Core_TemplateRecipient_Model::getInstance()->getRules('EMAILMaker', [$templateId]);
            }

            $recipients[] = [
                'record_id' => $sourceId,
                'addresses' => $this->getSelectedRuleAddresses($record, $fieldLists, $sender, $rules, $options),
            ];
        }

        return $recipients;
    }

    private function isTemplateAvailableForRecord(int $templateId, object $template, object $record): bool
    {
        $moduleName = $record->getModuleName();
        $forListView = !empty($template->get('is_listview'));
        $templates = EMAILMaker_EMAILMaker_Model::getInstance()->getAvailableTemplatesArray($moduleName, $forListView, (int)$record->getId(), false, true);

        return in_array($templateId, EMAILMaker_PDFTemplate_Model::getTemplateIdsFromOptions($templates), true);
    }

    private function getSelectedRuleAddresses(object $record, array $fieldLists, string $sender, array $rules, array $options): array
    {
        $addresses = [];

        foreach ($rules as $rule) {
            $token = 'template_recipient|' . $rule['id'] . '|EMAILMaker';
            $type = $rule['recipient_type'];

            if (!isset($options[$rule['source'] . ':' . $rule['value']]) || !in_array($token, (array)($fieldLists[$type] ?? []), true)) {
                continue;
            }

            foreach ($this->getRuleAddresses($rule, $record, $sender) as $address) {
                $normalized = strtolower($address);
                $isSender = 'sender' === $rule['source'];
                $previous = $addresses[$type][$normalized] ?? [];
                $addresses[$type][$normalized] = [
                    'address' => $address,
                    'sender' => $isSender || !empty($previous['sender']),
                    'fixed' => !$isSender || !empty($previous['fixed']),
                ];
            }
        }

        return $addresses;
    }

    private function getAccessibleRecord(int $id, string $moduleName): ?object
    {
        if ('Users' === $moduleName) {
            return $this->getAccessibleUserRecord($id);
        }

        if (!$this->isRecordAccessible($id, $moduleName)) {
            return null;
        }

        return Vtiger_Record_Model::getInstanceById($id, $moduleName);
    }

    private function getAccessibleUserRecord(int $id): ?object
    {
        $users = Users_Record_Model::getCurrentUserModel()->getAccessibleUsers();

        if (!isset($users[$id])) {
            return null;
        }

        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT id FROM vtiger_users WHERE id = ? AND deleted = 0 AND status = ?', [$id, 'Active']);

        if (!$db->num_rows($result)) {
            return null;
        }

        return Users_Record_Model::getInstanceById($id, 'Users');
    }

    private function isRecordAccessible(int $id, string $moduleName): bool
    {
        return $id > 0 && isRecordExists($id) && getSalesEntityType($id) === $moduleName && Users_Privileges_Model::isPermitted($moduleName, 'DetailView', $id);
    }

    public function getRuleAddresses(array $rule, object $record, string $sender = ''): array
    {
        $addresses = [];
        $source = $rule['source'];
        $value = $rule['value'];

        if ('field' === $source) {
            [$target, $fieldName] = $this->getFieldRecipient($value, $record);

            if ($target) {
                $addresses[] = (string)$target->get($fieldName);
            }
        } elseif ('sender' === $source) {
            $addresses[] = $sender ?: (string)Users_Record_Model::getCurrentUserModel()->get('email1');
        } else {
            $userIds = [];

            if ('owner' === $source) {
                $owner = (int)$record->get('assigned_user_id');
                $userIds = $this->isGroup($owner) ? Users_Record_Model::getCurrentUserModel()->getAccessibleGroupUsers($owner) : [$owner];
            } elseif ('group' === $source) {
                $userIds = Users_Record_Model::getCurrentUserModel()->getAccessibleGroupUsers((int)$value);
            } elseif ('user' === $source) {
                $userIds = [(int)$value];
            }

            $addresses = $this->getUserAddresses($userIds);
        }

        return array_values(array_unique(array_filter(array_map('trim', $addresses), static fn(string $email) => false !== filter_var($email, FILTER_VALIDATE_EMAIL))));
    }

    private function getFieldRecipient(string $value, object $record): array
    {
        [$reference, $moduleName, $fieldName] = array_pad(explode(':', $value), 3, '');
        $target = $reference ? $this->getAccessibleRecord((int)$record->get($reference), $moduleName) : $record;

        if ($target && $target->getModuleName() === $moduleName) {
            $field = Vtiger_Module_Model::getInstance($moduleName)->getField($fieldName);

            if ($field && $field->isViewable() && 'email' === $field->getFieldDataType()) {
                return [$target, $fieldName];
            }
        }

        return [null, $fieldName];
    }

    private function isGroup(int $id): bool
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT groupid FROM vtiger_groups WHERE groupid = ?', [$id]);

        return $db->num_rows($result) > 0;
    }

    private function getUserAddresses(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if (!$ids) {
            return [];
        }

        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT email1 FROM vtiger_users WHERE deleted = 0 AND status = ? AND id IN (' . generateQuestionMarks($ids) . ')', array_merge(['Active'], $ids));
        $addresses = [];

        while ($row = $db->fetchByAssoc($result)) {
            $addresses[] = (string)$row['email1'];
        }

        return $addresses;
    }
}
