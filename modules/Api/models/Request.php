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
 * One API request: HTTP method, operation name, parameters, bearer token, language and client IP.
 *
 * JSON requests send {"operation": "...", "params": {...}} as the body. Multipart requests (file uploads)
 * send the form fields operation and params (a JSON string) and the files.
 */
class Api_Request_Model
{
    protected string $method = '';
    protected string $operationName = '';
    protected array $params = [];
    protected ?string $bearerToken = null;
    protected string $languageHeader = '';
    protected string $ip = '';
    protected ?string $parseError = null;

    /**
     * Builds the request from the form request, the server variables, the request headers and the raw body.
     *
     * @param Vtiger_Request $formRequest Form fields of a multipart request
     * @param array          $server      Server variables ($_SERVER)
     * @param array          $headers     Request headers (getallheaders()); Apache with mod_php passes
     *                                    the Authorization header only here, not in $_SERVER
     * @param string         $body        Raw request body
     * @return self
     */
    public static function getInstance(Vtiger_Request $formRequest, array $server, array $headers, string $body): self
    {
        $headers = array_change_key_case($headers, CASE_LOWER);
        $instance = new self();
        $instance->method = strtoupper((string)($server['REQUEST_METHOD'] ?? ''));
        $instance->ip = (string)($server['REMOTE_ADDR'] ?? '');
        $instance->languageHeader = (string)($headers['accept-language'] ?? $server['HTTP_ACCEPT_LANGUAGE'] ?? '');
        $instance->bearerToken = $instance->readBearerToken(
            (string)($headers['authorization'] ?? $server['HTTP_AUTHORIZATION'] ?? $server['REDIRECT_HTTP_AUTHORIZATION'] ?? '')
        );

        if (str_contains(strtolower((string)($server['CONTENT_TYPE'] ?? '')), 'application/json')) {
            $instance->readJsonBody($body);
        } else {
            $instance->readFormFields($formRequest);
        }

        return $instance;
    }

    /**
     * Reads the operation and parameters of a JSON body.
     *
     * @param string $body Raw request body
     * @return void
     */
    protected function readJsonBody(string $body): void
    {
        $data = json_decode($body, true);

        if (!is_array($data)) {
            $this->parseError = 'The request body must be a JSON object';

            return;
        }

        $this->operationName = is_string($data['operation'] ?? null) ? $data['operation'] : '';
        $params = $data['params'] ?? [];

        if (!is_array($params)) {
            $this->parseError = 'params must be an object';

            return;
        }

        $this->params = $params;
    }

    /**
     * Reads the operation and parameters of a multipart or form request.
     *
     * @param Vtiger_Request $formRequest Form fields
     * @return void
     */
    protected function readFormFields(Vtiger_Request $formRequest): void
    {
        $this->operationName = (string)$formRequest->getRaw('operation');
        $paramsJson = (string)$formRequest->getRaw('params');

        if ($paramsJson === '') {
            return;
        }

        $params = json_decode($paramsJson, true);

        if (!is_array($params)) {
            $this->parseError = 'params must be a JSON object';

            return;
        }

        $this->params = $params;
    }

    /**
     * Returns the token of an Authorization: Bearer header.
     *
     * @param string $header Authorization header
     * @return string|null Token, or null when the header has no valid bearer token
     */
    protected function readBearerToken(string $header): ?string
    {
        if (preg_match('/^Bearer\s+([A-Fa-f0-9]{64})$/D', trim($header), $matches)) {
            return strtolower($matches[1]);
        }

        return null;
    }

    /**
     * Checks that the request can be processed: POST method, parsable body and a valid operation name.
     *
     * @return void
     * @throws Exception METHOD_NOT_ALLOWED or INVALID_REQUEST
     */
    public function validate(): void
    {
        if ($this->method !== 'POST') {
            throw new Exception('Only POST requests are supported', Core_OperationError_Helper::METHOD_NOT_ALLOWED);
        }

        if ($this->parseError !== null) {
            throw new Exception($this->parseError, Core_OperationError_Helper::INVALID_REQUEST);
        }

        if (!preg_match('/^[a-z][A-Za-z]*(\.[a-z][A-Za-z]*)+$/D', $this->operationName)) {
            throw new Exception('Missing or invalid operation name', Core_OperationError_Helper::INVALID_REQUEST);
        }
    }

    /**
     * Returns the operation name.
     *
     * @return string Operation name, e.g. portal.records.list
     */
    public function getOperationName(): string
    {
        return $this->operationName;
    }

    /**
     * Returns the operation parameters.
     *
     * @return array Parameters
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * Returns the bearer token sent by the client.
     *
     * @return string|null Token, or null when none was sent
     */
    public function getBearerToken(): ?string
    {
        return $this->bearerToken;
    }

    /**
     * Returns the client IP address.
     *
     * @return string IP address
     */
    public function getIp(): string
    {
        return $this->ip;
    }

    /**
     * Returns the response language: the first language of the Accept-Language header installed in the CRM,
     * otherwise the default CRM language. Both sk and sk-SK select sk_sk.
     *
     * @return string Language prefix, e.g. sk_sk
     */
    public function getLanguage(): string
    {
        $installedLanguages = array_keys(Vtiger_Language_Handler::getAllLanguages());

        foreach (explode(',', $this->languageHeader) as $part) {
            $tag = strtolower(str_replace('-', '_', trim(explode(';', $part)[0])));

            if ($tag === '') {
                continue;
            }

            foreach ($installedLanguages as $language) {
                if ($language === $tag || str_starts_with($language, $tag . '_')) {
                    return $language;
                }
            }
        }

        return (string)vglobal('default_language');
    }
}
