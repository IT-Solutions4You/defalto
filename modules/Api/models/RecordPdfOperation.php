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
 * Downloads a record of the contact as PDF from the PDF Maker template of its module. Only modules whose template
 * is marked for the customer portal (pdf: true in portal.modules.list) can be downloaded.
 */
class Api_RecordPdfOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.records.pdf';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Downloads a record visible to the signed-in contact as PDF, e.g. an invoice or a quote. Only for modules with pdf: true in portal.modules.list. The response is the file, errors are JSON.';
    }

    /**
     * Returns the input schema: module and record id.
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
            ],
        ];
    }

    /**
     * Checks the record, the portal template and the export rules and answers with the PDF.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Empty result; the PDF is set as the response of the context
     * @throws Exception ACCESS_DENIED or NOT_FOUND
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $moduleName = $params['module'];
        $recordId = (int)$params['id'];
        $policy->checkRecordAccess($recordId, $moduleName, Core_RecordScope_Model::ACTION_VIEW);

        if (!$policy->isPdfModule($moduleName) || Vtiger_Module_Model::getInstance('PDFMaker')->getPdfExportDenyReason($recordId) !== null) {
            throw new Exception('LBL_ERROR_ACCESS_DENIED', Core_OperationError_Helper::ACCESS_DENIED);
        }

        $document = (new PDFMaker_PDFMaker_Model())->getPdfDocument($recordId, $moduleName, $context->getLanguage());
        $context->setResponseFile($this->getRecordLabel($recordId) . '.pdf', 'application/pdf', $document['content']);

        return [];
    }
}
