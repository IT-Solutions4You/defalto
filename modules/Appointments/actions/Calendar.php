<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_Calendar_Action extends Core_Controller_Action
{
    /**
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public function Info(Vtiger_Request $request)
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();

        $response = new Vtiger_Response();
        $response->setResult([
            'info'    => [
                'call_duration'  => $currentUser->get('callduration'),
                'other_duration' => $currentUser->get('othereventduration'),
                'start_hour'     => $currentUser->get('start_hour'),
            ],
            'message' => 'LBL_SUCCESS',
            'success' => true,
        ]);
        $response->emit();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public function UIMeta(Vtiger_Request $request)
    {
        $moduleModel = Vtiger_Module_Model::getInstance($request->get('related_module'));
        $moduleFields = $moduleModel->getFields();
        $fieldsInfo = [];

        foreach ($moduleFields as $fieldName => $fieldModel) {
            $fieldsInfo[$fieldName] = $fieldModel->getFieldInfo();
        }

        $response = new Vtiger_Response();
        $response->setResult([
            'ui_meta' => json_encode($fieldsInfo),
            'message' => 'LBL_SUCCESS',
            'success' => true,
        ]);
        $response->emit();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public function UpdateDates(Vtiger_Request $request)
    {
        $recordId = (int)$request->get('record');
        $recordModel = Vtiger_Record_Model::getInstanceById($recordId);
        $success = false;
        $message = 'LBL_ERROR_SAVE_DATES';

        if ($recordModel && Users_Privileges_Model::isPermitted($recordModel->getModuleName(), 'Save', $recordId)) {
            $recordModel->set('mode', 'edit');
            $recordModel->set('is_all_day', 'Yes' === $request->get('is_all_day'));

            if ($recordModel->isAllDayEvent()) {
                $recordModel->setAllDayDates($request->get('start_date'), $request->get('end_date'));
            } else {
                $recordModel->set('datetime_start', DateTimeField::convertToUserFormat($request->get('start_date')));
                $recordModel->set('datetime_end', DateTimeField::convertToUserFormat($request->get('end_date')));
            }

            $recordModel->save();

            $success = true;
            $message = 'LBL_SUCCESS_SAVE_DATES';
        }

        $response = new Vtiger_Response();
        $response->setResult([
            'record_info' => $recordModel->getData(),
            'success'     => $success,
            'message'     => vtranslate($message, $request->getModule()),
        ]);
        $response->emit();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function process(Vtiger_Request $request)
    {
        $mode = $request->getMode();

        if (!empty($mode) && $this->isMethodExposed($mode)) {
            $this->invokeExposedMethod($mode, $request);
        }
    }

    /**
     *
     */
    public function __construct()
    {
        parent::__construct();
        $this->exposeMethod('Info');
        $this->exposeMethod('UIMeta');
        $this->exposeMethod('UpdateDates');
    }
}
