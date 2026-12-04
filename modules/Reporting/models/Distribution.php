<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Distribution queue and worker for report calendar plans and explicit requests. */
class Reporting_Distribution_Model extends Vtiger_Base_Model
{
    public static function getInstance(): self
    {
        return new self();
    }

    public static function checkAdministrator(int $reportId): void
    {
        if (!Users_Record_Model::getCurrentUserModel()->isAdminUser() || !self::hasReportAccess($reportId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }
    }

    protected static function isReportRecord(int $reportId): bool
    {
        return isRecordExists($reportId) && getSalesEntityType($reportId) === 'Reporting';
    }

    protected static function hasReportAccess(int $reportId): bool
    {
        return self::isReportRecord($reportId)
            && Users_Privileges_Model::isPermitted('Reporting', 'DetailView', $reportId);
    }

    public function enqueueReport(int $reportId, string $key, string $source): int
    {
        $schedule = Reporting_Schedule_Model::getInstance()->getForReport($reportId);

        if (empty($schedule['id']) || !self::isReportRecord($reportId)) {
            throw new Exception(vtranslate('LBL_DISTRIBUTION_INVALID', 'Settings:Reporting'));
        }

        return Reporting_DistributionRun_Model::getInstance()->createRequest($schedule, $key, $source);
    }

    public function processPending(): void
    {
        if (!vtlib_isModuleActive('Reporting') || !vtlib_isModuleActive('ITS4YouEmails')) {
            return;
        }

        $runs = Reporting_DistributionRun_Model::getInstance();

        if (!$runs->acquireLock()) {
            return;
        }

        $deliveryModel = Reporting_Delivery_Model::getInstance();
        $deliveryModel->markInterrupted();
        $scheduleModel = Reporting_Schedule_Model::getInstance();
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        foreach ($scheduleModel->getDueSchedules($now->format('Y-m-d H:i:s')) as $schedule) {
            $runs->createRequest($schedule, 'schedule:' . $schedule['id'] . ':' . $schedule['revision'] . ':' . $schedule['next_run'], 'schedule');
            $scheduleModel->advanceSchedule($schedule, $scheduleModel->getNextRun($scheduleModel->getOptions($schedule), $now));
        }

        foreach ($runs->getPendingRequests() as $run) {
            $runs->updateStatus((int)$run['id'], $this->processRun($run, $deliveryModel, $runs));
        }

        $runs->releaseLock();
    }

    protected function processRun(array $run, Reporting_Delivery_Model $deliveries, Reporting_DistributionRun_Model $runs): string
    {
        $options = (array)json_decode($run['options'], true);
        $users = Users_Record_Model::getAll(true);

        if (!isset($users[(int)$run['owner_id']]) || !$users[(int)$run['owner_id']]->isAdminUser()) {
            return 'cancelled';
        }

        if ($run['status'] === 'pending') {
            // Freeze the expanded recipients before any send. A preparation crash can safely repeat expansion.
            foreach ($this->getRecipients($options) as $recipient) {
                $deliveries->createDelivery((int)$run['id'], $recipient['user_id'], $recipient['address']);
            }

            $runs->updateStatus((int)$run['id'], 'ready');
        }

        foreach ($deliveries->getForRun((int)$run['id']) as $delivery) {
            if ($delivery['status'] !== 'pending') {
                continue;
            }

            $userId = (int)$delivery['user_id'];

            if (!$this->hasValidRecipient($delivery, $users, $options)) {
                $deliveries->updateDelivery((int)$delivery['id'], ['status' => 'skipped', 'message' => vtranslate('LBL_PERMISSION_DENIED')]);
                continue;
            }

            $deliveries->updateDelivery((int)$delivery['id'], ['status' => 'preparing']);
            $scope = new Reporting_ExecutionUser_Helper($userId);
            $payload = $this->getPayload((int)$run['report_id'], $options);
            unset($scope);

            if (!$payload) {
                $deliveries->updateDelivery((int)$delivery['id'], ['status' => 'skipped', 'message' => vtranslate('LBL_PERMISSION_DENIED')]);
                continue;
            }

            $this->sendDelivery($run, $delivery, $payload, $options, $deliveries);
        }

        return 'finished';
    }

    protected function hasValidRecipient(array $delivery, array $users, array $options): bool
    {
        $userId = (int)$delivery['user_id'];

        if (!isset($users[$userId]) || !filter_var($delivery['address'], FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $external = array_map('strtolower', Reporting_Schedule_Model::getInstance()->getExternalAddresses($options));

        return strcasecmp(trim((string)$users[$userId]->get('email1')), $delivery['address']) === 0
            || ((int)$options['external_user'] === $userId && in_array(strtolower($delivery['address']), $external, true));
    }

    public function getRecipients(array $options): array
    {
        $ids = [];
        $users = Users_Record_Model::getAll(true);

        foreach ((array)$options['members'] as $member) {
            [$type, $id] = explode(':', $member, 2);

            if ($type === 'Users') {
                $ids[] = (int)$id;
            } elseif ($type === 'Groups') {
                $ids = array_merge($ids, Users_Record_Model::getCurrentUserModel()->getAccessibleGroupUsers($id));
            } elseif ($type === 'Roles' || $type === 'RoleAndSubordinates') {
                foreach ($users as $userId => $user) {
                    $role = Settings_Roles_Record_Model::getInstanceById($user->get('roleid'));
                    $parents = explode('::', (string)$role->getParentRoleString());

                    if ($user->get('roleid') === $id || ($type === 'RoleAndSubordinates' && in_array($id, $parents, true))) {
                        $ids[] = (int)$userId;
                    }
                }
            }
        }

        $recipients = [];

        foreach (array_unique($ids) as $userId) {
            if (isset($users[$userId])) {
                $address = trim((string)$users[$userId]->get('email1'));
                $recipients[strtolower($address)] = ['user_id' => (int)$userId, 'address' => $address];
            }
        }

        foreach (Reporting_Schedule_Model::getInstance()->getExternalAddresses($options) as $address) {
            $recipients[strtolower($address)] ??= ['user_id' => (int)$options['external_user'], 'address' => $address];
        }

        return array_values($recipients);
    }

    protected function getPayload(int $reportId, array $options): array
    {
        if (!self::hasReportAccess($reportId)) {
            return [];
        }

        // Always load a fresh report after switching user: query/table caches belong to that identity.
        $report = Vtiger_Record_Model::getInstanceById($reportId, 'Reporting');

        if (!vtlib_isModuleActive($report->getPrimaryModule())
            || !Users_Privileges_Model::isPermitted($report->getPrimaryModule(), 'DetailView')
            || !$report->getFields()) {
            return [];
        }

        $export = Reporting_DistributionExport_Model::getInstance();

        return $export->createPayload($report, $options);
    }

    protected function sendDelivery(array $run, array $delivery, array $payload, array $options, Reporting_Delivery_Model $deliveries): void
    {
        $email = Reporting_DistributionEmail_Model::createForDelivery($run, $delivery, $payload);
        $email->save();
        $deliveries->updateDelivery((int)$delivery['id'], ['email_id' => $email->getId()]);
        $documents = [];
        $export = Reporting_DistributionExport_Model::getInstance();

        foreach ($payload['files'] as $file) {
            $attachment = $export->saveAttachment($file);
            $email->saveAttachmentRelation($attachment->getId());

            if ($options['archive']) {
                $documents[] = $export->saveDocument($file, $attachment->getId(), (int)$delivery['user_id']);
            }

            unlink($file['path']);
        }

        $deliveries->updateDelivery((int)$delivery['id'], ['document_ids' => implode(',', $documents), 'status' => 'sending']);
        // The email module records SMTP errors and delivery status. An interrupted send is never retried automatically.
        $success = $email->send();
        $deliveries->updateDelivery((int)$delivery['id'], ['status' => $success ? 'sent' : 'error', 'message' => $email->get('result')]);
    }
}
