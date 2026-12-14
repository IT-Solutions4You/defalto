<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_Events_Action extends Core_Controller_Action
{
    /**
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public function DeleteEventType(Vtiger_Request $request)
    {
        $eventType = Appointments_Events_Model::getInstance((int)$request->get('record'));
        $eventType->delete();

        $response = new Vtiger_Response();
        $response->setResult([
            'message' => vtranslate('LBL_DELETE_SUCCESS', $request->getModule()),
            'success' => true,
        ]);
        $response->emit();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function EditEventType(Vtiger_Request $request)
    {
        $module = $request->getModule();
        $eventTypeInfo = $request->get('event_type');
        $eventType = Appointments_Events_Model::getInstance((int)$eventTypeInfo['record']);

        if (!$eventType->isEmptyId() && !$eventType->isEditableBy(Users_Record_Model::getCurrentUserModel())) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED', 'Vtiger'));
        }

        $eventType->set('fields', explode(',', trim($eventTypeInfo['fields'], ',')));
        $eventType->set('module', $eventTypeInfo['module']);
        $eventType->set('color', $eventTypeInfo['color']);
        $recordInfo = false;
        $success = true;

        if ($eventType->isEmptyId()) {
            if ($eventType->isDuplicate()) {
                $message = 'LBL_DUPLICATE_EVENT_TYPE';
                $success = false;
            } else {
                $eventType->retrieveDefaultId();
                $eventType->save();

                $message = 'LBL_CREATED_EVENT_TYPE';
                $recordInfo = [
                    'id'               => $eventType->getId(),
                    'name'             => $eventType->getName(),
                    'background_color' => $eventType->getBackgroundColor(),
                    'text_color'       => $eventType->getTextColor(),
                    'visible'          => 1,
                ];
            }
        } else {
            $eventType->save();
            $recordInfo = [
                'id'               => $eventType->getId(),
                'name'             => $eventType->getName(),
                'background_color' => $eventType->getBackgroundColor(),
                'text_color'       => $eventType->getTextColor(),
            ];

            $message = 'LBL_UPDATE_EVENT_TYPE';
        }

        $response = new Vtiger_Response();
        $response->setResult([
            'success' => $success,
            'message' => vtranslate($message, $module),
            'record'  => $recordInfo,
        ]);
        $response->emit();
    }

    /**
     * @throws Exception
     */
    public function EventInfo(Vtiger_Request $request)
    {
        $recordId = (int)$request->get('record_id');
        $eventTypeId = (int)$request->get('event_type_id');

        $eventType = Appointments_Events_Model::getInstance($eventTypeId);

        if (empty($eventTypeId)) {
            $eventType->retrieveCalendarData();
        }

        $eventType->setRecordModel(Appointments_Events_Model::getViewableRecordModel($recordId));

        $response = new Vtiger_Response();
        $response->setResult([
            'info'    => $eventType->getRecord(),
            'success' => true,
        ]);
        $response->emit();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public function Range(Vtiger_Request $request)
    {
        $response = new Vtiger_Response();
        $response->setResult([
            'events'  => Appointments_Events_Model::getEventsFromRequest($request),
            'success' => true,
        ]);
        $response->emit();
    }

    public function SaveSelection(Vtiger_Request $request): void
    {
        Appointments_UsersGroups_Model::getInstance()->saveRequestedSelection(
            (array)$request->get('users_groups'),
            $request->get('users_groups_mode')
        );

        $response = new Vtiger_Response();
        $response->setResult(['success' => true]);
        $response->emit();
    }

    public function requiresPermission(Vtiger_Request $request): array
    {
        $permissions = parent::requiresPermission($request);

        if ('SaveSelection' === $request->getMode()) {
            $permissions[] = ['module_parameter' => 'module', 'action' => 'DetailView'];
        }

        return $permissions;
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
     * @inheritDoc
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        if (in_array($request->getMode(), ['DeleteEventType', 'EditEventType', 'SaveSelection'], true)) {
            return $request->validateWriteAccess();
        }

        return parent::validateRequest($request);
    }

    /**
     *
     */
    public function __construct()
    {
        parent::__construct();
        $this->exposeMethod('Range');
        $this->exposeMethod('SaveSelection');
        $this->exposeMethod('EditEventType');
        $this->exposeMethod('DeleteEventType');
        $this->exposeMethod('EventInfo');
    }
}
