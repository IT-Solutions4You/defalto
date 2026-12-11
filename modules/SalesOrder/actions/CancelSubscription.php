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
 * Cancels the card subscription of a sales order started in the customer portal at the end of the paid period (More
 * menu of the order detail). The subscription itself is owned by the Api module (Api_CardSubscription_Model).
 */
class SalesOrder_CancelSubscription_Action extends Core_Controller_Action
{
    /**
     * Requires editing the sales order.
     *
     * @param Vtiger_Request $request Request with record
     * @return array Permission checks
     */
    public function requiresPermission(Vtiger_Request $request): array
    {
        $permissions = parent::requiresPermission($request);
        $permissions[] = ['module_parameter' => 'module', 'action' => 'EditView', 'record_parameter' => 'record'];

        return $permissions;
    }

    /**
     * Cancels the subscription in Stripe and answers with the confirmation for the user.
     *
     * @param Vtiger_Request $request Request with record
     * @return void
     * @throws Exception When the customer portal API is not active, the order has no running subscription or Stripe
     *                   refuses the cancellation
     */
    public function process(Vtiger_Request $request)
    {
        if (!vtlib_isModuleActive('Api')) {
            throw new Exception(vtranslate('LBL_SUBSCRIPTION_NOT_ACTIVE', 'SalesOrder'));
        }

        Api_CardSubscription_Model::getInstance()->cancel(Vtiger_Record_Model::getInstanceById((int)$request->get('record'), 'SalesOrder'));
        $response = new Vtiger_Response();
        $response->setResult(['message' => vtranslate('LBL_SUBSCRIPTION_CANCELED_AT_PERIOD_END', 'SalesOrder')]);
        $response->emit();
    }

    /**
     * Accepts only POST requests with a valid CSRF token.
     *
     * @param Vtiger_Request $request Request
     * @return bool
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }
}
