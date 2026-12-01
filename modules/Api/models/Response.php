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

    /**
     * Creates a successful response.
     *
     * @param array $result Operation result
     * @return self
     */
    public static function getSuccessInstance(array $result): self
    {
        $instance = new self();
        $instance->body = ['success' => true, 'result' => $result ?: new stdClass()];

        return $instance;
    }

    /**
     * Creates an error response from an exception. Only stable operation errors keep their message;
     * any other exception is reported as INTERNAL without details.
     *
     * @param Throwable $exception Error of the call
     * @return self
     */
    public static function getErrorInstance(Throwable $exception): self
    {
        $code = self::getOperationErrorCode($exception);
        $isOperationError = Core_OperationError_Helper::isOperationError($code);
        $instance = new self();
        $instance->httpStatus = $isOperationError ? Core_OperationError_Helper::getHttpStatus($code) : 500;
        $instance->body = [
            'success' => false,
            'error' => [
                'code' => $isOperationError ? Core_OperationError_Helper::getErrorName($code) : 'INTERNAL',
                'message' => $isOperationError ? $exception->getMessage() : 'Internal error',
            ],
        ];

        return $instance;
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
        if (!headers_sent()) {
            http_response_code($this->httpStatus);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
        }

        echo json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
