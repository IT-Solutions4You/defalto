<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Reporting_DistributionExport_Model extends Vtiger_Base_Model
{
    public static function getInstance(): self
    {
        return new self();
    }

    public function createPayload(Reporting_Record_Model $report, array $options): array
    {
        $viewer = new Vtiger_Viewer();
        $viewer->assign('RECORD', $report)
            ->assign('MODULE_NAME', 'Reporting')
            ->assign('IS_SUMMARY_REPORT', $report->isSummaryReport());

        if ($options['pdf']) {
            $viewer->assign('PDF_CHART', Reporting_PDFChart_Helper::getPDFData($report, $report->getChartData()));
            $html = $viewer->view('ReportPDF.tpl', 'Reporting', true);
        }

        $tableData = [];

        if ($options['xlsx'] || $options['inline']) {
            $tableData = $report->isSummaryReport() ? $report->getGroupedExportTableData() : $report->getExportTableData();
        }

        $files = [];
        $name = preg_replace('/[^\pL\pN ._-]+/u', '_', decode_html($report->getName())) ?: 'Report';
        $name = mb_substr($name, 0, 100) . '_' . gmdate('Ymd_His');

        if ($options['pdf']) {
            $pdf = Reporting_PDF_Model::getInstance();
            $pdf->setContent($html);
            $files[] = ['path' => $pdf->getPDF(), 'name' => $name . '.pdf', 'type' => 'application/pdf'];
        }

        if ($options['xlsx']) {
            $xls = Reporting_XLS_Model::getInstance();
            $xls->setCellValues($tableData);
            $files[] = ['path' => $xls->getXLXS(), 'name' => $name . '.xlsx', 'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        }

        $tableHtml = '';

        if ($options['inline']) {
            $emailTable = array_map(static fn(array $row): array => array_map(
                static fn($value): string => html_entity_decode(strip_tags((string)$value), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                $row
            ), $tableData);
            $viewer->assign('EMAIL_TABLE', $emailTable);
            $tableHtml = $viewer->view('DistributionBody.tpl', 'Reporting', true);
        }

        $emailContent = $this->getEmailContent($report, $options, $tableHtml);

        return [
            'subject' => $emailContent['subject'],
            'body' => $emailContent['body'],
            'files' => $files,
        ];
    }

    public function getEmailContent(Reporting_Record_Model $report, array $options, string $tableHtml): array
    {
        $subject = trim((string)($options['subject'] ?? ''));
        $text = (string)($options['text'] ?? '');
        $reportName = decode_html($report->getName());
        $body = '';

        if ('' !== $text) {
            $body = '<p>' . nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>';
        }

        if ($options['inline']) {
            $body .= $tableHtml;
        } elseif ('' === $body) {
            $body = '<p>' . htmlspecialchars($reportName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
        }

        if ('' === $subject) {
            $subject = mb_substr(trim(preg_replace('/[\r\n\x00]+/', ' ', $reportName)), 0, 255, 'UTF-8');
        }

        return ['subject' => $subject, 'body' => $body];
    }

    public function saveAttachment(array $file): Core_Attachment_Model
    {
        $attachment = Core_Attachment_Model::getInstance('Documents');
        $attachment->retrieveDefault($file['path']);
        $attachment->setName($file['name']);
        $attachment->setDescription($file['name']);
        $attachment->setStoredName(bin2hex(random_bytes(16)) . '.' . pathinfo($file['name'], PATHINFO_EXTENSION));
        $attachment->setType($file['type']);
        $attachment->copyFile($file['path']);
        $attachment->validateSaveFile();
        $attachment->save();

        return $attachment;
    }

    public function saveDocument(array $file, int $attachmentId, int $userId): int
    {
        $document = Vtiger_Record_Model::getCleanInstance('Documents');
        $document->set('notes_title', $file['name']);
        $document->set('assigned_user_id', $userId);
        $document->set('filename', $file['name']);
        $document->set('filelocationtype', 'I');
        $document->set('filestatus', 1);
        $document->set('filesize', filesize($file['path']));
        $document->set('filetype', $file['type']);
        $document->save();
        $document->saveAttachmentsRelation($document->getId(), $attachmentId);

        return $document->getId();
    }
}
