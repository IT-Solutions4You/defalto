<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_InvitationEmail_Model extends Vtiger_Base_Model
{
    public const TYPE_CANCELLED = 'removed';
    protected string $invitationType = 'new';
    protected int $sequence = 0;
    protected ?array $documentFiles = null;
    /**
     * @var PearDatabase
     */
    protected PearDatabase $adb;
    /**
     * @var string
     */
    protected string $endDateField = 'datetime_end';
    /**
     * @var Appointments_InvitedUsers_Model
     */
    protected Appointments_InvitedUsers_Model $invitedUsers;
    /**
     * @var string
     */
    protected string $startDateField = 'datetime_start';

    /**
     * @param string $value
     *
     * @return string
     */
    protected function escapeIcsText(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $value);
    }

    /**
     * @param string $line
     *
     * @return string
     */
    protected function foldIcsLine(string $line): string
    {
        $lines = [];

        while (strlen($line) > 75) {
            $length = 75;

            while ($length > 0 && 0x80 === (ord($line[$length]) & 0xC0)) {
                --$length;
            }

            $lines[] = substr($line, 0, $length);
            $line = ' ' . substr($line, $length);
        }

        $lines[] = $line;

        return implode("\r\n", $lines);
    }

    /**
     * @return string
     */
    protected function getIcsContent(): string
    {
        $recordModel = $this->invitedUsers->getRecordModel();
        $userLabel = str_replace(['"', "\r", "\n"], '', $this->getOrganizerName());
        $userEmail = str_replace(["\r", "\n"], '', $this->getUserEmail($this->getOrganizerUserId()));

        if ($recordModel->isAllDayEvent()) {
            $start = 'DTSTART;VALUE=DATE:' . str_replace('-', '', $recordModel->getAllDayStorageDate($this->startDateField));
            $endDate = (new DateTimeImmutable($recordModel->getAllDayStorageDate($this->endDateField)))
                ->modify('+1 day')
                ->format('Ymd');
            $end = 'DTEND;VALUE=DATE:' . $endDate;
        } else {
            $start = 'DTSTART:' . (new DateTimeImmutable($recordModel->get($this->startDateField), new DateTimeZone('UTC')))->format('Ymd\THis\Z');
            $end = 'DTEND:' . (new DateTimeImmutable($recordModel->get($this->endDateField), new DateTimeZone('UTC')))->format('Ymd\THis\Z');
        }

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Defalto//Appointments//EN',
            'METHOD:' . $this->getIcsMethod(),
            'BEGIN:VEVENT',
            'UID:appointment-' . (int)$recordModel->getId() . '@' . (parse_url(Core_Utils_Helper::getSiteUrl(), PHP_URL_HOST) ?: 'localhost'),
            'SEQUENCE:' . $this->sequence,
            'ORGANIZER;CN="' . $userLabel . '":MAILTO:' . $userEmail,
            $start,
            $end,
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DESCRIPTION:' . $this->escapeIcsText((string)$recordModel->get('description')),
            'LOCATION:' . $this->escapeIcsText((string)$recordModel->get('location')),
            'STATUS:' . (self::TYPE_CANCELLED === $this->invitationType ? 'CANCELLED' : 'CONFIRMED'),
            'SUMMARY:' . $this->escapeIcsText(decode_html((string)$recordModel->getName())),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map([$this, 'foldIcsLine'], $lines)) . "\r\n";
    }

    /**
     * The file name is generated and never derived from the subject, which may contain path separators.
     *
     * @return string
     */
    protected function getIcsFilePath(): string
    {
        return 'test/upload/invitation_' . (int)$this->invitedUsers->getRecordModel()->getId() . '_' . uniqid() . '.ics';
    }

    /**
     * @return string
     */
    protected function getIcsAttachmentName(): string
    {
        $name = decode_html((string)$this->invitedUsers->getRecordModel()->getName());
        $name = preg_replace('/[\/\\\\:*?"<>|\x00-\x1F\x7F\s]+/u', '_', $name);
        $name = trim((string)mb_substr((string)$name, 0, 80), '_.');

        return ('' === $name ? 'invitation' : $name) . '.ics';
    }

    /**
     * @return string empty string when the file could not be written
     */
    protected function generateIcsAttachment(): string
    {
        global $log;

        $filePath = $this->getIcsFilePath();

        if (false === @file_put_contents($filePath, $this->getIcsContent())) {
            $log->error('Appointments invitation: unable to write ICS file ' . $filePath);

            return '';
        }

        return $filePath;
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getBody(): string
    {
        $userId = (int)$this->getUserFocus()->id;
        $viewer = new Vtiger_Viewer();
        $viewer->assign('EVENT_INFO', $this->getEventInfo());
        $viewer->assign('TEMPLATE_BODY', $this->retrieveTemplateBody());
        $viewer->assign('LABELS', $this->getLabels());
        $viewer->assign('IS_CANCELLED', self::TYPE_CANCELLED === $this->invitationType);
        $viewer->assign('IS_ORGANIZER', $this->invitedUsers->isOrganizer($userId));
        $viewer->assign('RESPONSE_LINKS', self::TYPE_CANCELLED === $this->invitationType ? [] : $this->invitedUsers->getResponseLinks($userId));
        $viewer->assign('DOCUMENTS_IN_CRM', self::TYPE_CANCELLED === $this->invitationType || $this->isDocumentSizeWithinLimit()
            ? '' : implode(', ', array_column($this->getDocumentFiles(), 'name')));

        return $viewer->view('InvitationEmail.tpl', 'Appointments', true);
    }

    protected function getIcsMethod(): string
    {
        return self::TYPE_CANCELLED === $this->invitationType ? 'CANCEL' : 'PUBLISH';
    }

    protected function getDocumentFiles(): array
    {
        if (null !== $this->documentFiles) {
            return $this->documentFiles;
        }

        $this->documentFiles = [];
        $recordId = (int)$this->invitedUsers->getRecordModel()->getId();
        $result = $this->adb->pquery(
            "SELECT DISTINCT a.attachmentsid, a.name, a.storedname, a.path, a.type
            FROM vtiger_notes n
            INNER JOIN vtiger_crmentity e ON e.crmid = n.notesid AND e.deleted = 0
            INNER JOIN vtiger_seattachmentsrel s ON s.crmid = n.notesid
            INNER JOIN vtiger_attachments a ON a.attachmentsid = s.attachmentsid
            WHERE n.filelocationtype = 'I' AND n.notesid IN (
                SELECT relcrmid FROM vtiger_crmentityrel WHERE crmid = ? AND relmodule = 'Documents'
                UNION
                SELECT crmid FROM vtiger_crmentityrel WHERE relcrmid = ? AND module = 'Documents'
            ) ORDER BY a.attachmentsid",
            [$recordId, $recordId]
        );
        $storage = Core_Storage_Model::getInstance();

        while ($file = $this->adb->fetchByAssoc($result)) {
            $path = $storage->getAttachmentFilePath($file);

            if (!is_file($path) || !is_readable($path)) {
                continue;
            }

            $size = filesize($path);

            if (false !== $size) {
                $this->documentFiles[] = ['name' => $file['name'], 'path' => $path, 'type' => $file['type'], 'size' => $size];
            }
        }

        return $this->documentFiles;
    }

    protected function isDocumentSizeWithinLimit(): bool
    {
        return array_sum(array_column($this->getDocumentFiles(), 'size')) <= Vtiger_Util_Helper::getMaxUploadSizeInBytes();
    }

    protected function translate(string $key, string $module = 'Appointments'): string
    {
        $language = (string)($this->getUserFocus()->column_fields['language'] ?: 'en_us');

        return Vtiger_Language_Handler::getTranslatedString($key, $module, $language);
    }

    protected function getLabels(): array
    {
        return [
            'question' => $this->translate('LBL_INVITATION_QUESTION'),
            'Accepted' => $this->translate('LBL_YES', 'Core'),
            'Declined' => $this->translate('LBL_NO', 'Core'),
            'Tentative' => $this->translate('LBL_INVITATION_TENTATIVE'),
            'Proposal' => $this->translate('LBL_INVITATION_PROPOSE'),
            'organizer' => $this->translate('LBL_INVITATION_ORGANIZER'),
            'isOrganizer' => $this->translate('LBL_INVITATION_YOU_ARE_ORGANIZER'),
            'cancelled' => $this->translate('LBL_INVITATION_CANCELLED'),
            'documentsInCrm' => $this->translate('LBL_INVITATION_DOCUMENTS_IN_CRM'),
        ];
    }

    protected function getOrganizerUserId(): int
    {
        $record = $this->invitedUsers->getRecordModel();
        $ownerId = (int)$record->get('assigned_user_id');

        if ('Users' === vtws_getOwnerType($ownerId)) {
            return $ownerId;
        }

        $creatorId = (int)$record->get('creator_user_id');

        return $creatorId > 0 ? $creatorId : (int)Users_Record_Model::getCurrentUserModel()->getId();
    }

    protected function getOrganizerName(): string
    {
        return trim(decode_html((string)getUserFullName($this->getOrganizerUserId())));
    }

    protected function getOrganizerLabel(): string
    {
        $ownerId = (int)$this->invitedUsers->getRecordModel()->get('assigned_user_id');
        $label = $this->getOrganizerName();

        if ('Groups' === vtws_getOwnerType($ownerId)) {
            $label .= ' [' . trim(decode_html((string)(getGroupName($ownerId)[0] ?? ''))) . ']';
        }

        return $label;
    }

    protected function getEventInfo(): array
    {
        $record = $this->invitedUsers->getRecordModel();
        $user = $this->getUserFocus()->column_fields;
        $format = (string)($user['date_format'] ?? '');
        $format = str_replace(['yyyy', 'mm', 'dd'], ['Y', 'm', 'd'], $format ?: 'yyyy-mm-dd');
        $dates = [];

        foreach ([$this->startDateField, $this->endDateField] as $field) {
            $date = new DateTimeImmutable((string)$record->get($field), new DateTimeZone('UTC'));

            if ($record->isAllDayEvent()) {
                $dates[] = $date->format($format);
            } else {
                $date = $date->setTimezone(new DateTimeZone((string)($user['time_zone'] ?: 'UTC')));
                $dates[] = $date->format($format . ('12' === (string)$user['hour_format'] ? ' h:i A' : ' H:i'));
            }
        }

        return ['subject' => decode_html((string)$record->getName()), 'dates' => implode(' – ', $dates),
            'zone' => $record->isAllDayEvent() ? '' : (string)$user['time_zone'],
            'location' => decode_html((string)$record->get('location')), 'organizer' => $this->getOrganizerLabel(),
            'description' => strip_tags(decode_html((string)$record->get('description')))];
    }

    /**
     * @param $inviteUsers
     *
     * @return self
     */
    public static function getInstance($inviteUsers): self
    {
        $instance = new self();
        $instance->invitedUsers = $inviteUsers;
        $instance->adb = PearDatabase::getInstance();

        return $instance;
    }

    /**
     * @return string
     */
    protected function getSubject(): string
    {
        $recordModel = $this->invitedUsers->getRecordModel();
        $moduleName = $recordModel->getModuleName();

        $keys = ['new' => 'LBL_INVITATION', 'updated' => 'LBL_UPDATED_INVITATION', 'removed' => 'LBL_INVITATION_CANCELLED'];
        $subject = $this->translate($keys[$this->invitationType], $moduleName) . ' : ';

        $subject .= decode_html((string)$recordModel->getName());

        return $subject;
    }

    /**
     * @param int $userId
     *
     * @return string
     */
    protected function getUserEmail(int $userId): string
    {
        $fields = ['email1', 'email2', 'secondaryemail'];
        $userRecordModel = Users_Record_Model::getInstanceById($userId, 'Users');

        foreach ($fields as $field) {
            if (!$userRecordModel->isEmpty($field)) {
                return $userRecordModel->get($field);
            }
        }

        return '';
    }

    /**
     * @return object|null
     */
    protected function getUserFocus()
    {
        return $this->get('user_focus');
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function retrieveTemplateBody(): string
    {
        $this->set('template_id', null);
        $this->set('template_language', null);

        if (!method_exists('EMAILMaker_EMAILContent_Model', 'getInstanceById')) {
            return '';
        }

        $recordModel = $this->invitedUsers->getRecordModel();
        $result = $this->adb->pquery(
            'SELECT templateid AS template_id, body FROM vtiger_emakertemplates WHERE subject=? AND module=? AND deleted=? ORDER BY templateid',
            ['Invitation', $recordModel->getModuleName(), 0]
        );

        if (!$this->adb->num_rows($result)) {
            return '';
        }

        if (!$this->isCustomTemplateBody((string)$this->adb->query_result($result, 0, 'body'))) {
            return '';
        }

        $userFocus = $this->getUserFocus();
        $templateId = $this->adb->query_result($result, 0, 'template_id');
        $templateLanguage = $userFocus->column_fields['language'];

        $this->set('template_id', $templateId);
        $this->set('template_language', $templateLanguage);

        $EMAILContentModel = EMAILMaker_EMAILContent_Model::getInstanceById(
            $templateId,
            $templateLanguage,
            $recordModel->getModuleName(),
            $recordModel->getId(),
            $userFocus->column_fields['id'],
            'Users'
        );
        $EMAILContentModel->getContent();

        return $EMAILContentModel->getBody();
    }

    protected function isCustomTemplateBody(string $body): bool
    {
        // The installer placeholder uses the built-in invitation layout.
        $text = trim(html_entity_decode(strip_tags(decode_html($body)), ENT_QUOTES, 'UTF-8'));

        return '' !== $text && 'Invitation' !== $text;
    }

    /**
     * @throws Exception
     */
    protected function retrieveUserFocus($userId)
    {
        $focus = CRMEntity::getInstance('Users');
        $focus->retrieve_entity_info($userId, 'Users');

        $this->set('user_focus', $focus);
    }

    /**
     * @return array
     */
    protected function getInvitedUserIds(): array
    {
        return array_filter($this->invitedUsers->getUsers());
    }

    /**
     * @throws Exception
     */
    public function send()
    {
        $this->sendTo('new', array_fill_keys($this->getInvitedUserIds(), 0));
    }

    public function sendTo(string $type, array $sequences): void
    {
        if (empty($sequences)) {
            return;
        }

        $this->invitationType = $type;

        foreach ($sequences as $invitedUserId => $sequence) {
            $user = Users_Record_Model::getInstanceById($invitedUserId, 'Users');

            if ('Active' !== $user->get('status') || (int)$user->get('deleted')) {
                continue;
            }

            $this->retrieveUserFocus($invitedUserId);
            $toAddress = $this->getUserEmail($invitedUserId);

            if ('' === $toAddress) {
                continue;
            }

            $this->sequence = (int)$sequence;
            $attachment = $this->generateIcsAttachment();

            if ('' === $attachment) {
                continue;
            }

            // Request shutdown also owns cleanup when mail delivery throws.
            register_shutdown_function(static function () use ($attachment) {
                if (is_file($attachment)) {
                    unlink($attachment);
                }
            });

            /** @var ITS4YouEmails_Record_Model $emailRecord */
            $moduleName = 'ITS4YouEmails';
            $emailRecord = ITS4YouEmails_Record_Model::getCleanInstance($moduleName);
            $emailRecord->set('subject', $this->getSubject());
            $emailRecord->set('body', $this->getBody());
            $emailRecord->set('email_flag', 'SAVED');
            $emailRecord->set('related_to', $this->invitedUsers->getRecordModel()->getId());
            $emailRecord->set('to_email', $toAddress);
            $emailRecord->set('to_email_ids', $invitedUserId . '|' . $toAddress . '|Users');
            $emailRecord->set('email_template_ids', $this->get('template_id'));
            $emailRecord->set('email_template_language', $this->get('template_language'));
            $emailRecord->save();

            /** @var ITS4YouEmails_Record_Model $emailRecord */
            $emailRecord = ITS4YouEmails_Record_Model::getInstanceById($emailRecord->getId(), $moduleName);
            $mailer = $emailRecord->getMailer();
            $mailer->AddAttachment($attachment, $this->getIcsAttachmentName(), 'base64', 'text/calendar; method=' . $this->getIcsMethod());

            if (self::TYPE_CANCELLED !== $type && $this->isDocumentSizeWithinLimit()) {
                foreach ($this->getDocumentFiles() as $file) {
                    $mailer->AddAttachment($file['path'], $file['name'], 'base64', $file['type']);
                }
            }

            $emailRecord->send();
            unlink($attachment);
        }
    }

}
