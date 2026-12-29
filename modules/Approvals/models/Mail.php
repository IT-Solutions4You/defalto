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
 * E-mails of the approval process: a new request to the approvers, a decision to the requester.
 * Sent through ITS4YouEmails, so they are stored with the record; nobody gets an e-mail about their own action.
 */
class Approvals_Mail_Model
{
    protected static ?self $instance = null;

    /**
     * @return self
     */
    public static function getInstance(): self
    {
        if (!self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /** Accent colour of the e-mails (header line, button) */
    public const ACCENT = '#004CAF';

    /** Badge colours by request status [background, text] */
    public const BADGES = [
        Approvals_Process_Model::STATUS_PENDING => ['#FFF4D6', '#8A5A00'],
        Approvals_Process_Model::STATUS_APPROVED => ['#E3F4E8', '#1F7A3A'],
        Approvals_Process_Model::STATUS_AUTO_APPROVED => ['#E3F4E8', '#1F7A3A'],
        Approvals_Process_Model::STATUS_REJECTED => ['#FDE8E7', '#B42318'],
    ];

    /**
     * Notifies the approvers about a new request.
     *
     * @param Vtiger_Record_Model $request
     * @param Vtiger_Record_Model $recordModel
     * @param array               $approverIds users who decide (Approvals_Process_Model::getRequestApproverIds())
     *
     * @return void
     */
    public function sendRequest(Vtiger_Record_Model $request, Vtiger_Record_Model $recordModel, array $approverIds): void
    {
        $subject = sprintf(vtranslate('LBL_MAIL_REQUEST_SUBJECT', 'Approvals'), decode_html((string)$request->get('subject')));
        $requester = trim(decode_html(getUserFullName(Approvals_Process_Model::getInstance()->getRequesterId($request))));
        $data = $this->getBaseData($request, $recordModel, Approvals_Process_Model::STATUS_PENDING);
        $data['badge'] = vtranslate('LBL_MAIL_BADGE_PENDING', 'Approvals');
        $data['text'] = sprintf(vtranslate('LBL_MAIL_REQUEST_INTRO', 'Approvals'), '<b>' . $this->escape($requester) . '</b>');
        $data['summary'] = $this->getSummary($recordModel);
        $data['rows'] = $this->getRows($request);
        $data['reason'] = trim(decode_html((string)$request->get('approval_reason')));
        $data['note'] = trim(decode_html((string)$request->get('requester_note')));
        $data['button'] = vtranslate('LBL_MAIL_OPEN_RECORD', 'Approvals');
        $data['info'] = trim(implode(' · ', array_filter([
            (string)$request->get('approval_no'),
            Vtiger_Datetime_UIType::getDisplayDateTimeValue(date('Y-m-d H:i:s')),
        ], 'strlen')));
        $body = $this->getBody($data);

        foreach ($approverIds as $userId) {
            $this->sendToUser($userId, $subject, $body, (int)$recordModel->getId());
        }
    }

    /**
     * Notifies the requester about the decision of a request.
     *
     * @param Vtiger_Record_Model $request
     * @param Vtiger_Record_Model $recordModel
     *
     * @return void
     */
    public function sendDecision(Vtiger_Record_Model $request, Vtiger_Record_Model $recordModel): void
    {
        $status = (string)$request->get('approval_status');
        $subject = sprintf(
            vtranslate('LBL_MAIL_DECISION_SUBJECT', 'Approvals'),
            vtranslate($status, 'Approvals'),
            decode_html((string)$request->get('subject'))
        );
        $decidedBy = '<b>' . $this->escape(trim(decode_html(getUserFullName((int)$request->get('decided_by'))))) . '</b>';
        $data = $this->getBaseData($request, $recordModel, $status);
        $data['badge'] = vtranslate($status, 'Approvals');

        if (Approvals_Process_Model::STATUS_REJECTED === $status) {
            $data['text'] = sprintf(vtranslate('LBL_MAIL_DECIDED_REJECTED', 'Approvals'), $decidedBy, '<b>' . $this->escape($this->getRecordStatusLabel($recordModel)) . '</b>');
            $data['comment_title'] = vtranslate('LBL_MAIL_REJECT_REASON', 'Approvals');
        } else {
            $data['text'] = sprintf(vtranslate('LBL_MAIL_DECIDED_APPROVED', 'Approvals'), $decidedBy);
        }

        $data['comment'] = trim(decode_html((string)$request->get('decision_comment')));
        $data['button'] = vtranslate('LBL_MAIL_OPEN_DOCUMENT', 'Approvals');
        $data['info'] = trim(implode(' · ', array_filter([
            (string)$request->get('approval_no'),
            sprintf(vtranslate('LBL_MAIL_DECIDED_TIME', 'Approvals'), Vtiger_Datetime_UIType::getDisplayDateTimeValue(date('Y-m-d H:i:s'))),
        ], 'strlen')));

        $this->sendToUser(Approvals_Process_Model::getInstance()->getRequesterId($request), $subject, $this->getBody($data), (int)$recordModel->getId());
    }

    /**
     * Data shared by all e-mails: company, document, colours and link.
     *
     * @param Vtiger_Record_Model $request
     * @param Vtiger_Record_Model $recordModel
     * @param string              $status request status (badge colours)
     *
     * @return array
     */
    protected function getBaseData(Vtiger_Record_Model $request, Vtiger_Record_Model $recordModel, string $status): array
    {
        global $site_URL;

        $company = Vtiger_CompanyDetails_Model::getInstanceById();
        $logo = (string)$company->getLogo()->get('imagepath');

        if ('' !== $logo && !preg_match('#^https?://#i', $logo)) {
            $logo = rtrim((string)$site_URL, '/') . '/' . ltrim($logo, '/');
        }

        [$badgeBackground, $badgeColor] = self::BADGES[$status] ?? self::BADGES[Approvals_Process_Model::STATUS_PENDING];
        [$number, $name] = $this->getRecordTitle($recordModel);
        $companyName = trim(decode_html($company->getName()));

        return [
            'accent' => self::ACCENT,
            'logo' => $logo,
            'company' => $companyName,
            'header' => vtranslate('LBL_MAIL_HEADER', 'Approvals'),
            'badge_bg' => $badgeBackground,
            'badge_color' => $badgeColor,
            'title' => trim(vtranslate('SINGLE_' . $recordModel->getModuleName(), $recordModel->getModuleName()) . ' ' . $number),
            'name' => $name,
            'text' => '',
            'summary' => [],
            'rows' => [],
            'rows_title' => rtrim(trim(vtranslate('LBL_REASON_DISCOUNT_OVER_LIMIT', 'Approvals')), ':'),
            'col_product' => vtranslate('LBL_ROW_PRODUCT', 'Approvals'),
            'col_discount' => vtranslate('LBL_ROW_DISCOUNT', 'Approvals'),
            'col_limit' => vtranslate('LBL_ROW_LIMIT', 'Approvals'),
            'col_limit_source' => vtranslate('LBL_ROW_LIMIT_SOURCE', 'Approvals'),
            'reason' => '',
            'reason_title' => vtranslate('Approval Reason', 'Approvals'),
            'note' => '',
            'note_title' => vtranslate('Requester Note', 'Approvals'),
            'comment' => '',
            'comment_title' => vtranslate('Decision Comment', 'Approvals'),
            'url' => rtrim((string)$site_URL, '/') . '/' . $recordModel->getDetailViewUrl(),
            'button' => '',
            'info' => '',
            'footer' => sprintf(vtranslate('LBL_MAIL_FOOTER', 'Approvals'), $companyName),
        ];
    }

    /**
     * @param Vtiger_Record_Model $recordModel
     *
     * @return array [document number, name]
     */
    protected function getRecordTitle(Vtiger_Record_Model $recordModel): array
    {
        $number = '';

        foreach ($recordModel->getModule()->getFields() as $fieldName => $fieldModel) {
            // Record number (uitype 4)
            if (4 === (int)$fieldModel->get('uitype')) {
                $number = trim(decode_html((string)$recordModel->get($fieldName)));
                break;
            }
        }

        return [$number, trim(decode_html((string)$recordModel->getName()))];
    }

    /**
     * Summary of the document in pairs: partner and assigned user, totals without and with tax.
     *
     * @param Vtiger_Record_Model $recordModel
     *
     * @return array [[['label' => string, 'value' => string], ...], ...]
     */
    protected function getSummary(Vtiger_Record_Model $recordModel): array
    {
        $moduleName = $recordModel->getModuleName();
        $moduleModel = $recordModel->getModule();
        $items = [];

        foreach (['account_id', 'vendor_id', 'assigned_user_id'] as $fieldName) {
            $fieldModel = $moduleModel->getField($fieldName);
            $value = (int)$recordModel->get($fieldName);

            if (!$fieldModel || !$value) {
                continue;
            }

            $label = 'assigned_user_id' === $fieldName ? getOwnerName($value) : Vtiger_Functions::getCRMRecordLabel($value);
            $items[] = ['label' => vtranslate($fieldModel->get('label'), $moduleName), 'value' => trim(decode_html((string)$label))];
        }

        $currency = getCurrencySymbolandCRate((int)$recordModel->get('currency_id'));

        foreach (['price_after_overall_discount' => 'LBL_MAIL_TOTAL_NET', 'grand_total' => 'LBL_MAIL_TOTAL_GROSS'] as $fieldName => $label) {
            if (!$moduleModel->getField($fieldName) || '' === (string)$recordModel->get($fieldName)) {
                continue;
            }

            $amount = CurrencyField::convertToUserFormat((float)$recordModel->get($fieldName), null, true);
            $items[] = ['label' => vtranslate($label, 'Approvals'), 'value' => trim($amount . ' ' . decode_html((string)($currency['symbol'] ?? '')))];
        }

        return array_chunk($items, 2);
    }

    /**
     * Rows of the check stored with the request (items over the limit), formatted for the e-mail.
     *
     * @param Vtiger_Record_Model $request
     *
     * @return array
     */
    protected function getRows(Vtiger_Record_Model $request): array
    {
        $rows = [];

        foreach ((array)json_decode(decode_html((string)$request->get('approval_details')), true) as $row) {
            // Rows of Approvals 1.0 have the grid row and column instead of the limit source
            $rows[] = [
                'product' => (string)($row['product'] ?? ''),
                'limit_source' => Approvals_ItemDiscountCheck_Model::getLimitSource((array)$row),
                'discount' => Approvals_ItemDiscountCheck_Model::formatPercent((float)($row['discount'] ?? 0)) . ' %',
                'limit' => Approvals_ItemDiscountCheck_Model::formatPercent((float)($row['limit'] ?? 0)) . ' %',
            ];
        }

        return $rows;
    }

    /**
     * @param Vtiger_Record_Model $recordModel
     *
     * @return string translated status of the document
     */
    protected function getRecordStatusLabel(Vtiger_Record_Model $recordModel): string
    {
        $rule = Approvals_Rule_Model::getActiveInstance($recordModel->getModuleName());
        $statusField = $rule ? $rule->getStatusField() : '';

        return $statusField ? vtranslate(decode_html((string)$recordModel->get($statusField)), $recordModel->getModuleName()) : '';
    }

    /**
     * @param array $data
     *
     * @return string
     */
    protected function getBody(array $data): string
    {
        $viewer = new Vtiger_Viewer();
        $viewer->assign('MAIL', $data);

        return (string)$viewer->view('MailBody.tpl', 'Approvals', true);
    }

    /**
     * Sends an e-mail to a user; the current user, inactive users and users without an e-mail address are skipped.
     *
     * @param int    $userId
     * @param string $subject
     * @param string $body
     * @param int    $relatedId
     *
     * @return void
     */
    protected function sendToUser(int $userId, string $subject, string $body, int $relatedId): void
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();

        if (!$userId || $userId === (int)$currentUser->getId() || !vtlib_isModuleActive('ITS4YouEmails')) {
            return;
        }

        try {
            $user = Users_Record_Model::getInstanceById($userId, 'Users');
            $email = (string)$user->get('email1');

            if ('Active' !== $user->get('status') || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return;
            }

            $fromEmail = (string)$currentUser->get('email1');
            /** @var ITS4YouEmails_Record_Model $emailRecord */
            $emailRecord = ITS4YouEmails_Record_Model::getCleanInstance('ITS4YouEmails');
            $emailRecord->set('sending_id', ITS4YouEmails_Utils_Helper::getSendingId());
            $emailRecord->set('source', 'Approvals');
            $emailRecord->set('assigned_user_id', (int)$currentUser->getId());
            $emailRecord->set('subject', $subject);
            $emailRecord->set('body', $body);
            $emailRecord->set('email_flag', 'SAVED');
            $emailRecord->set('related_to', $relatedId);
            $emailRecord->set('from_email', $fromEmail);
            $emailRecord->set('from_email_ids', $currentUser->getId() . '|' . $fromEmail . '|Users');
            $emailRecord->set('to_email', $email);
            $emailRecord->set('to_email_ids', implode('|', [$userId, $email, 'Users']));
            $emailRecord->save();

            /** @var ITS4YouEmails_Record_Model $emailRecord */
            $emailRecord = ITS4YouEmails_Record_Model::getInstanceById($emailRecord->getId(), 'ITS4YouEmails');
            $emailRecord->set('from_name', trim(decode_html(getUserFullName((int)$currentUser->getId()))));
            $emailRecord->send();
        } catch (Throwable $exception) {
            Core_Logger_Helper::getLogger('Approvals')->error('E-mail to user ' . $userId . ': ' . $exception->getMessage());
        }
    }

    /**
     * @param string $text
     *
     * @return string
     */
    protected function escape(string $text): string
    {
        return htmlspecialchars(decode_html($text), ENT_QUOTES, 'UTF-8');
    }
}
