<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Email module delivery with an already authorized, final report body. */
class Reporting_DistributionEmail_Model extends ITS4YouEmails_Record_Model
{
    public static function createEmail(): self
    {
        $focus = CRMEntity::getInstance('ITS4YouEmails');

        return (new self())->setData($focus->column_fields)->setModule('ITS4YouEmails')->setEntity($focus);
    }

    public static function createForDelivery(array $run, array $delivery, array $payload): self
    {
        $sender = Users_Record_Model::getInstanceById((int)$run['owner_id'], 'Users');
        $email = self::createEmail();
        $email->set('assigned_user_id', (int)$delivery['user_id']);
        $email->set('subject', $payload['subject']);
        $email->set('body', $payload['body']);
        $email->set('distribution_body', $payload['body']);
        $email->set('distribution_subject', $payload['subject']);
        $email->set('source', 'Reporting');
        $email->set('email_flag', self::$FLAG_SAVED);
        $email->set('from_email', $sender->get('email1'));
        $email->set('from_email_ids', $sender->getId() . '|' . $sender->get('email1') . '|Users');
        $email->set('to_email', $delivery['address']);
        // The authorized report content is final; recipient tokens must not trigger template substitution.
        $email->set('to_email_ids', 'email|' . $delivery['address'] . '|');
        $email->set('related_to', (int)$run['report_id']);

        return $email;
    }

    public function retrieveToEmails()
    {
        // One authorized recipient per message. CRMEntity encodes this raw address as JSON only when saving.
        $this->getMailer()->addAddress($this->get('to_email'));
    }

    public function retrieveContent()
    {
        // Report cells are final data, including literal $tokens$. Never template them as the cron administrator.
        $mailer = $this->getMailer();
        $mailer->Subject = $this->get('distribution_subject');
        $mailer->Body = $this->get('distribution_body');
        $plainBody = str_replace(['</tr>', '</p>', '</h3>'], "\n", $mailer->Body);
        $plainBody = preg_replace('/<br\s*\/?>\r?\n?/i', "\n", $plainBody);
        $mailer->AltBody = html_entity_decode(strip_tags($plainBody), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function convertImagesToEmbed()
    {
        // Table-only email content never downloads remote images or local paths from record fields.
    }
}
