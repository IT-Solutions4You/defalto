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
 * Returns the details of the company that runs the CRM (Settings → Company Details) for the portal header
 * and contact page.
 */
class Api_CompanyGetOperation_Model extends Api_PortalOperation_Model
{
    protected const COMPANY_FIELDS = [
        'name' => 'organizationname',
        'address' => 'address',
        'city' => 'city',
        'state' => 'state',
        'postal_code' => 'code',
        'country' => 'country',
        'phone' => 'phone',
        'website' => 'website',
        'vat_id' => 'vatid',
    ];

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.company.get';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns the name, address and contact details of the company that provides the portal.';
    }

    /**
     * Returns the output schema: company details.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        $properties = [];

        foreach (array_keys(self::COMPANY_FIELDS) as $name) {
            $properties[$name] = ['type' => 'string'];
        }

        return ['type' => 'object', 'properties' => $properties];
    }

    /**
     * Returns the company details.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  No parameters
     * @return array Company details
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $companyModel = Vtiger_CompanyDetails_Model::getInstanceById();
        $company = [];

        foreach (self::COMPANY_FIELDS as $name => $column) {
            $company[$name] = decode_html((string)$companyModel->get($column));
        }

        return $company;
    }
}
