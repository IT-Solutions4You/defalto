<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Reporting distribution settings and calendar recurrence. */
class Reporting_Schedule_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_reporting';
    protected string $tableId = 'reportingid';

    public const OPTION_FIELDS = ['frequency', 'weekday', 'monthday', 'time', 'timezone', 'members', 'external', 'external_user', 'subject', 'text', 'inline', 'pdf', 'xlsx', 'archive'];

    public static function getInstance(): self
    {
        return new self();
    }

    public function getScheduleTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    public function getForReport(int $reportId): array
    {
        $row = $this->getScheduleTable()->selectData([], ['reportingid' => $reportId]);

        if (!empty($row['distribution_revision'])) {
            return $this->getScheduleData($row);
        }

        return ['report_id' => $reportId, 'enabled' => 0, 'next_run' => null, 'revision' => '', 'options' => '{}'];
    }

    protected function getScheduleData(array $row): array
    {
        $options = $this->getOptions(['options' => '{}']);

        foreach (self::OPTION_FIELDS as $name) {
            $options[$name] = $row['distribution_' . $name] ?? $options[$name];
        }

        $options['members'] = array_values(array_filter(explode(' |##| ', (string)$row['distribution_members'])));
        $options['external_user'] = empty($row['distribution_external_user']) ? '' : (string)$row['distribution_external_user'];

        return [
            'id' => $row['reportingid'], 'report_id' => $row['reportingid'],
            'owner_id' => $row['distribution_owner_id'], 'enabled' => $row['distribution_enabled'],
            'revision' => $row['distribution_revision'], 'next_run' => $row['distribution_next_run'],
            'options' => json_encode($options),
        ];
    }

    public function getOptions(array $row): array
    {
        return array_replace([
            'frequency' => 'weekly', 'weekday' => 1, 'monthday' => 1, 'time' => '07:00',
            'timezone' => Users_Record_Model::getCurrentUserModel()->get('time_zone') ?: 'UTC',
            'members' => [], 'external' => '', 'external_user' => '',
            'subject' => '', 'text' => '',
            'inline' => 1, 'pdf' => 1, 'xlsx' => 0, 'archive' => 0,
        ], (array)json_decode($row['options'], true));
    }

    public function getRecordFieldValues(array $options): array
    {
        $enabled = !empty($options['enabled']) ? 1 : 0;
        $values = [
            'distribution_enabled' => $enabled,
            'distribution_owner_id' => Users_Record_Model::getCurrentUserModel()->getId(),
            'distribution_revision' => bin2hex(random_bytes(16)),
            'distribution_next_run' => $enabled ? $this->getNextRun($options, new DateTimeImmutable('now', new DateTimeZone('UTC'))) : '',
        ];

        foreach (self::OPTION_FIELDS as $name) {
            $values['distribution_' . $name] = $name === 'members' ? implode(' |##| ', $options[$name]) : $options[$name];
        }

        return $values;
    }

    public function getRequestOptions(Vtiger_Request $request): ?array
    {
        $fieldNames = array_merge(['enabled'], self::OPTION_FIELDS);
        $hasDistribution = false;

        foreach (array_keys($request->getAll()) as $name) {
            if ($this->isProtectedRequestField((string)$name, $fieldNames)) {
                throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
            }

            if (str_starts_with((string)$name, 'distribution_') && $name !== 'distribution_present') {
                $hasDistribution = true;
            }
        }

        if (str_starts_with((string)$request->get('field'), 'distribution_')) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        if (!$hasDistribution && !$request->get('distribution_present')) {
            return null;
        }

        if (!Users_Record_Model::getCurrentUserModel()->isAdminUser()) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        if (!$request->get('distribution_present') || $request->get('isDuplicate') || $request->has('distribution')) {
            throw new Exception(vtranslate('LBL_DISTRIBUTION_INVALID', 'Settings:Reporting'));
        }

        $input = [];

        foreach ($fieldNames as $name) {
            if ($request->has('distribution_' . $name)) {
                // Preserve literal message text; output escaping belongs to the editor and renderer.
                $input[$name] = in_array($name, ['subject', 'text'], true)
                    ? $request->getRaw('distribution_' . $name) : $request->get('distribution_' . $name);
            }
        }

        $previous = $this->getForReport((int)$request->getRecord());

        if ($request->getRecord()) {
            Reporting_Distribution_Model::checkAdministrator((int)$request->getRecord());
        }

        if ($this->isUnconfiguredRequest($previous, $input)) {
            return null;
        }

        return $this->getValidatedOptions($input);
    }

    protected function isProtectedRequestField(string $name, array $optionFields): bool
    {
        return str_starts_with($name, 'distribution_') && $name !== 'distribution_present'
            && !in_array(substr($name, strlen('distribution_')), $optionFields, true);
    }

    protected function getValidatedOptions(array $input): array
    {
        $input['timezone'] = Users_Record_Model::getCurrentUserModel()->get('time_zone') ?: 'UTC';
        $options = array_replace($this->getOptions(['options' => '{}']), $input);

        foreach (['inline', 'pdf', 'xlsx', 'archive'] as $name) {
            $options[$name] = empty($input[$name]) ? 0 : 1;
        }

        foreach (['frequency', 'timezone', 'time', 'external', 'external_user'] as $name) {
            if (!is_scalar($options[$name]) && null !== $options[$name]) {
                throw new Exception(vtranslate('LBL_DISTRIBUTION_INVALID', 'Settings:Reporting'));
            }

            $options[$name] = (string)$options[$name];
        }

        $this->validateOptions($options);

        return $this->getNormalizedOptions($options);
    }

    protected function getNormalizedOptions(array $options): array
    {
        $options['members'] = array_values(array_unique((array)$options['members']));
        $options['external'] = implode(', ', array_unique($this->getExternalAddresses($options)));

        return $options;
    }

    public function validateOptions(array $options): void
    {
        if (!$this->isValidEmailContent($options)) {
            throw new Exception(vtranslate('LBL_EMAIL_CONTENT_INVALID', 'Settings:Reporting'));
        }

        if (!$this->isValidCalendar($options)) {
            throw new Exception(vtranslate('LBL_DISTRIBUTION_INVALID', 'Settings:Reporting'));
        }

        $available = array_merge(...array_values(array_map('array_keys', Settings_Groups_Member_Model::getAll())));
        $members = (array)$options['members'];

        if (array_filter($members, static fn($member): bool => !is_string($member))
            || array_diff($members, $available)) {
            throw new Exception(vtranslate('LBL_DISTRIBUTION_INVALID', 'Settings:Reporting'));
        }

        $external = $this->getExternalAddresses($options);

        foreach ($external as $address) {
            if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
                throw new Exception(vtranslate('LBL_DISTRIBUTION_INVALID', 'Settings:Reporting'));
            }
        }

        if ($external && !$this->hasExternalExecutionUser($options)) {
            throw new Exception(vtranslate('LBL_DISTRIBUTION_EXTERNAL_USER', 'Settings:Reporting'));
        }

        if (!$this->hasRecipientsAndOutput($options, $external)) {
            throw new Exception(vtranslate('LBL_DISTRIBUTION_INVALID', 'Settings:Reporting'));
        }
    }

    public function getExternalAddresses(array $options): array
    {
        return preg_split('/[\s,;]+/', trim($options['external']), -1, PREG_SPLIT_NO_EMPTY);
    }

    protected function isValidCalendar(array $options): bool
    {
        return in_array($options['frequency'], ['daily', 'weekly', 'monthly'], true)
            && in_array($options['timezone'], DateTimeZone::listIdentifiers(), true)
            && 1 === preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $options['time'])
            && false !== filter_var($options['weekday'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 7]])
            && false !== filter_var($options['monthday'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 31]]);
    }

    protected function isValidEmailContent(array $options): bool
    {
        $encodedOptions = json_encode($options);

        return is_string($options['subject']) && is_string($options['text'])
            && mb_strlen($options['subject'], 'UTF-8') <= 255
            && !preg_match('/[\r\n\x00]/', $options['subject'])
            && !str_contains($options['text'], "\0")
            && is_string($encodedOptions) && strlen($encodedOptions) <= 65535;
    }

    protected function isUnconfiguredRequest(array $previous, array $input): bool
    {
        return empty($previous['id']) && empty($input['enabled']) && empty($input['members'])
            && empty($input['external']) && empty($input['subject']) && empty($input['text']);
    }

    protected function hasRecipientsAndOutput(array $options, array $external): bool
    {
        return ($options['members'] || $external)
            && ($options['inline'] || $options['pdf'] || $options['xlsx'])
            && (!$options['archive'] || $options['pdf'] || $options['xlsx']);
    }

    protected function hasExternalExecutionUser(array $options): bool
    {
        $userId = filter_var($options['external_user'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return false !== $userId && isset(Users_Record_Model::getAll(true)[$userId]);
    }

    public function getNextRun(array $options, DateTimeImmutable $after): string
    {
        $zone = new DateTimeZone($options['timezone']);
        $local = $after->setTimezone($zone);
        $day = new DateTimeImmutable($local->format('Y-m-d') . ' 12:00:00', $zone);

        // Iterate calendar dates, never fixed 86400-second intervals. PHP moves a missing DST time forward.
        for ($offset = 0; $offset < 370; $offset++) {
            $date = $day->modify('+' . $offset . ' days');

            if (!$this->isScheduledDate($options, $date)) {
                continue;
            }

            $candidate = new DateTimeImmutable($date->format('Y-m-d') . ' ' . $options['time'] . ':00', $zone);

            if ($candidate > $after) {
                return $candidate->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            }
        }

        throw new Exception(vtranslate('LBL_DISTRIBUTION_INVALID', 'Settings:Reporting'));
    }

    public function getNextRunDisplay(array $schedule): string
    {
        if (empty($schedule['next_run'])) {
            return '—';
        }

        $options = $this->getOptions($schedule);

        return (new DateTimeImmutable($schedule['next_run'], new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone($options['timezone']))->format('Y-m-d H:i') . ' ' . $options['timezone'];
    }

    protected function isScheduledDate(array $options, DateTimeImmutable $date): bool
    {
        return match ($options['frequency']) {
            'daily' => true,
            'weekly' => (int)$date->format('N') === (int)$options['weekday'],
            // A 29th/30th/31st schedule runs on the last day of a shorter month.
            'monthly' => (int)$date->format('j') === min((int)$options['monthday'], (int)$date->format('t')),
            default => false,
        };
    }

    public function getDueSchedules(string $now): array
    {
        $this->retrieveDB();
        $result = $this->getDB()->pquery("SELECT r.* FROM df_reporting r INNER JOIN vtiger_crmentity e ON e.crmid=r.reportingid AND e.deleted=0 WHERE r.distribution_enabled=1 AND r.distribution_revision<>'' AND r.distribution_next_run<=? ORDER BY r.distribution_next_run LIMIT 100", [$now]);
        $rows = [];

        while ($row = $this->getDB()->fetchByAssoc($result, -1, false)) {
            $rows[] = $this->getScheduleData($row);
        }

        return $rows;
    }

    public function advanceSchedule(array $row, string $next): void
    {
        $this->getScheduleTable()->updateData(['distribution_next_run' => $next], [
            'reportingid' => $row['report_id'], 'distribution_revision' => $row['revision'], 'distribution_next_run' => $row['next_run'],
        ]);
    }
}
