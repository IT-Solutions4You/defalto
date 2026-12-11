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
 * Processes one API call: validates the request, resolves the operation, signs in the client from its token,
 * builds the operation context and returns the JSON response. Every call is logged without its parameters.
 *
 * Errors are not caught here: modules/Api/endpoint.php registers handleException() as the exception handler,
 * which answers with the stable error code and logs the failed call.
 */
class Api_Server_Model
{
    protected string $operationName = '';
    protected ?int $contactId = null;
    protected string $ip = '';
    protected string $clientIp = '';
    protected float $startTime = 0.0;
    protected string $language = '';
    protected ?Core_OperationContext_Model $context = null;

    /**
     * Processes the request and returns the response of the operation.
     *
     * @param Api_Request_Model $request API request
     * @return Api_Response_Model Successful response
     * @throws Exception With a Core_OperationError_Helper code
     */
    public function process(Api_Request_Model $request): Api_Response_Model
    {
        $this->startTime = microtime(true);
        $this->ip = $request->getIp();
        $this->clientIp = $request->getClientIp();
        $this->operationName = $request->getOperationName();
        $this->language = $request->getLanguage();

        if (!Api_Config_Model::isIpAllowed($this->ip)) {
            throw new Exception('The client address is not allowed', Core_OperationError_Helper::ACCESS_DENIED);
        }

        $request->validate();
        $operation = (new Api_Registry_Model())->getOperation($this->operationName, Core_Operation_Model::CHANNEL_PORTAL);
        $context = $this->getContext($request, $operation);
        $this->context = $context;
        $context->activate();
        $recordScope = $context->getRecordScope();
        Api_RecordData_Helper::setPolicy($recordScope instanceof Api_PortalPolicy_Model ? $recordScope : null);
        $result = $operation->run($context, $request->getParams());
        $responseFile = $context->getResponseFile();
        $response = $responseFile !== null
            ? Api_Response_Model::getFileInstance($responseFile)
            : Api_Response_Model::getSuccessInstance($result, $this->getResponseMeta($context));
        $this->contactId ??= $context->getClientInfo('contactId');
        $this->saveCall(null);

        return $response;
    }

    /**
     * Returns the meta information of a successful response. Calls of a signed-in contact also carry the version of
     * the portal settings (portal_settings), so the portal drops its cached module list and descriptions as soon as
     * Settings → Customer Portal changes.
     *
     * @param Core_OperationContext_Model $context Context of the call
     * @return array Meta information
     */
    protected function getResponseMeta(Core_OperationContext_Model $context): array
    {
        $meta = $context->getResponseMeta();

        if ($context->getRecordScope() instanceof Api_PortalPolicy_Model) {
            $meta['portal_settings'] = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->getSettingsVersion();
        }

        return $meta;
    }

    /**
     * Builds the context of the call. Without a token only operations that do not need authentication run;
     * with a valid token the call runs as the technical portal user limited by the policy of the contact.
     *
     * @param Api_Request_Model    $request   API request
     * @param Core_Operation_Model $operation Requested operation
     * @return Core_OperationContext_Model Context
     * @throws Exception AUTH_REQUIRED, TOKEN_EXPIRED or PORTAL_NOT_CONFIGURED
     */
    protected function getContext(Api_Request_Model $request, Core_Operation_Model $operation): Core_OperationContext_Model
    {
        $token = $request->getBearerToken();
        $language = $request->getLanguage();

        if (!$operation->requiresAuthentication()) {
            return Core_OperationContext_Model::getInstance(Core_Operation_Model::CHANNEL_PORTAL, null, $language)
                ->setClientInfo('ip', $this->clientIp);
        }

        if ($token === null) {
            throw new Exception('Authentication required', Core_OperationError_Helper::AUTH_REQUIRED);
        }

        $tokenModel = Api_Token_Model::getInstance();
        $tokenRow = $tokenModel->retrieveValidToken($token);

        if ($tokenRow === null || $tokenRow['client_type'] !== Api_Token_Model::CLIENT_PORTAL) {
            throw new Exception('The token is invalid or expired', Core_OperationError_Helper::TOKEN_EXPIRED);
        }

        $this->contactId = (int)$tokenRow['contact_id'];

        if (!vtlib_isModuleActive('Contacts') || !Contacts_PortalInfo_Model::getInstance()->isPortalAccessActive($this->contactId)) {
            $tokenModel->revokeContactTokens($this->contactId);

            throw new Exception('Portal access is disabled', Core_OperationError_Helper::TOKEN_EXPIRED);
        }

        return Core_OperationContext_Model::getInstance(
            Core_Operation_Model::CHANNEL_PORTAL,
            Api_PortalUser_Model::getUser(),
            $language,
            Api_PortalPolicy_Model::getInstance($this->contactId)
        )
            ->setClientInfo('ip', $this->clientIp)
            ->setClientInfo('token', $token)
            ->setClientInfo('contactId', $this->contactId)
            ->setUploadedFiles($request->getUploadedFiles());
    }

    /**
     * Exception handler of the API entry point: logs the failed call and answers with the error response.
     * Unexpected errors are written to the application log with their message, clients get INTERNAL only.
     *
     * @param Throwable $exception Uncaught error of the call
     * @return void
     */
    public function handleException(Throwable $exception): void
    {
        $details = $this->context?->getErrorDetails() ?? [];

        if ($details === [] && $this->context !== null && (int)$exception->getCode() === Core_OperationError_Helper::VALIDATION_FAILED) {
            $details = Api_Message_Helper::getSchemaErrorDetails($this->context, $exception->getMessage());
        }

        $response = Api_Response_Model::getErrorInstance($exception, $this->language, $details);

        if ($response->getErrorCode() === 'INTERNAL') {
            Core_Logger_Helper::getLogger('api')->error(
                'API ' . $this->operationName . ': ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine()
            );
        }

        if ($this->operationName !== '') {
            $this->saveCall($response->getErrorCode());
        }

        $response->send();
    }

    /**
     * Ends the HTTP response for the client and runs the after-response tasks of a successful call
     * (Core_OperationContext_Model::addAfterResponseTask()). The response carries Content-Length and
     * Connection: close, so the client gets it complete before the tasks start.
     *
     * @return void
     */
    public function runAfterResponseTasks(): void
    {
        $tasks = $this->context?->getAfterResponseTasks() ?? [];

        if (empty($tasks)) {
            return;
        }

        ignore_user_abort(true);

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            flush();
        }

        foreach ($tasks as $task) {
            $task();
        }
    }

    /**
     * Stores the call in the API log.
     *
     * @param string|null $errorCode Stable error code, null for a successful call
     * @return void
     */
    protected function saveCall(?string $errorCode): void
    {
        $duration = $this->startTime > 0 ? (int)round((microtime(true) - $this->startTime) * 1000) : 0;
        Api_Log_Model::getInstance()->saveCall($this->operationName, Api_Token_Model::CLIENT_PORTAL, $this->contactId, $this->clientIp ?: $this->ip, $errorCode, $duration);
    }
}
