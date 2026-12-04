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
 * JSON response of the API: {"success": true, "result": {...}} or
 * {"success": false, "error": {"code": "ACCESS_DENIED", "message": "..."}} with the matching HTTP status.
 */
class Api_Response_Model
{
    protected int $httpStatus = 200;
    protected array $body = [];
    protected ?array $file = null;

    /**
     * Creates a successful response. meta is always present (an empty object when there is nothing to say),
     * paging (page, limit, total) is sent only there.
     *
     * @param array $result Operation result
     * @param array $meta   Meta information of the result, e.g. paging
     * @return self
     */
    public static function getSuccessInstance(array $result, array $meta = []): self
    {
        $instance = new self();
        $instance->body = ['success' => true, 'result' => $result ?: new stdClass(), 'meta' => $meta ?: new stdClass()];

        return $instance;
    }

    /**
     * Creates a file response (download): the file content with its media type and name instead of JSON.
     *
     * @param array $file ['name', 'type', 'content' or null, 'path' or null] from Core_OperationContext_Model::getResponseFile()
     * @return self
     */
    public static function getFileInstance(array $file): self
    {
        $instance = new self();
        $instance->file = $file;

        return $instance;
    }

    /**
     * Creates an error response from an exception. The message is shown to customers, so it is translated to the
     * language of the request: operations throw translation keys of languages/<language>/Api.php (LBL_...);
     * any other message is replaced by the general message of the error code and kept in details.reason for
     * developers (never for AUTH_FAILED). Exceptions that are not stable operation errors are reported as INTERNAL
     * without details.
     *
     * @param Throwable $exception Error of the call
     * @param string    $language  Language prefix of the response, e.g. sk_sk; empty for the default CRM language
     * @param array     $details   Error details stored by the operation, e.g. ['fields' => [field => message]]
     * @return self
     */
    public static function getErrorInstance(Throwable $exception, string $language = '', array $details = []): self
    {
        $code = self::getOperationErrorCode($exception);
        $isOperationError = Core_OperationError_Helper::isOperationError($code);
        $codeName = $isOperationError ? Core_OperationError_Helper::getErrorName($code) : 'INTERNAL';
        $message = $isOperationError ? (string)$exception->getMessage() : '';
        $translatedMessage = self::getTranslation($message, $language);

        if ($translatedMessage === null) {
            $translatedMessage = (string)self::getTranslation('LBL_ERROR_' . $codeName, $language);

            // A failed sign-in never says more than "wrong e-mail or password".
            if ($isOperationError && $message !== '' && !in_array($codeName, ['INTERNAL', 'AUTH_FAILED'], true)) {
                $details['reason'] = $message;
            }
        }

        $error = ['code' => $codeName, 'message' => $translatedMessage];

        if ($isOperationError && !empty($details)) {
            $error['details'] = $details;
        }

        $instance = new self();
        $instance->httpStatus = $isOperationError ? Core_OperationError_Helper::getHttpStatus($code) : 500;
        $instance->body = ['success' => false, 'error' => $error];

        return $instance;
    }

    /**
     * Returns the translation of an Api language key, or null when the text is not a known key.
     *
     * @param string $key      Translation key, e.g. LBL_ERROR_NOT_FOUND
     * @param string $language Language prefix, empty for the default CRM language
     * @return string|null Translated text
     */
    public static function getTranslation(string $key, string $language): ?string
    {
        if (!preg_match('/^LBL_[A-Z0-9_]+$/', $key)) {
            return null;
        }

        $translation = Vtiger_Language_Handler::getTranslatedString($key, 'Api', $language ?: (string)vglobal('default_language'));

        return $translation === $key ? null : decode_html((string)$translation);
    }

    /**
     * Returns the operation error code of an exception. Errors of the CRM web service layer (used for saving)
     * carry text codes; the ones that describe the request are mapped to stable codes, the rest stay internal.
     *
     * @param Throwable $exception Error of the call
     * @return int Core_OperationError_Helper code, or 0 for an internal error
     */
    protected static function getOperationErrorCode(Throwable $exception): int
    {
        if ($exception instanceof WebServiceException) {
            return match ((string)$exception->getCode()) {
                'ACCESS_DENIED' => Core_OperationError_Helper::ACCESS_DENIED,
                'MANDATORY_FIELDS_MISSING', 'REFERENCE_INVALID', 'CURRENCY_INACTIVE' => Core_OperationError_Helper::VALIDATION_FAILED,
                'RECORD_NOT_FOUND', 'INVALID_ID_ATTRIBUTE' => Core_OperationError_Helper::NOT_FOUND,
                default => 0,
            };
        }

        return $exception instanceof Exception ? (int)$exception->getCode() : 0;
    }

    /**
     * Returns the stable error code of an error response.
     *
     * @return string|null Error code, or null for a successful response
     */
    public function getErrorCode(): ?string
    {
        return $this->body['error']['code'] ?? null;
    }

    /**
     * Sends the HTTP status, headers and JSON body.
     *
     * @return void
     */
    public function send(): void
    {
        if ($this->file !== null) {
            $this->sendFile();

            return;
        }

        $json = (string)json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

        if (!headers_sent()) {
            http_response_code($this->httpStatus);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            // Lets the client finish reading before after-response tasks run (Api_Server_Model::runAfterResponseTasks()).
            header('Content-Length: ' . strlen($json));
            header('Connection: close');
        }

        echo $json;
    }

    /**
     * Sends the file of a file response as an attachment with a safe ASCII name and the UTF-8 name.
     *
     * @return void
     */
    protected function sendFile(): void
    {
        $name = str_replace(['"', '\\', "\r", "\n"], '', (string)$this->file['name']);
        $asciiName = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?: 'file';
        $content = $this->file['content'];
        $size = $content !== null ? strlen($content) : (int)filesize((string)$this->file['path']);

        if (!headers_sent()) {
            http_response_code(200);
            header('Content-Type: ' . ($this->file['type'] ?: 'application/octet-stream'));
            header('Content-Length: ' . $size);
            header('Content-Disposition: attachment; filename="' . $asciiName . '"; filename*=UTF-8\'\'' . rawurlencode($name));
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
        }

        if ($content !== null) {
            echo $content;
        } else {
            readfile((string)$this->file['path']);
        }
    }
}
