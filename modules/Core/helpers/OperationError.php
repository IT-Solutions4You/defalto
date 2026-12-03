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
 * Stable error codes of shared operations.
 *
 * Operations throw a standard Exception whose code is one of these constants. The integer code divided
 * by ten is the HTTP status, so the API answers with the matching status and the stable text name.
 * An exception with any other code is reported as INTERNAL without its message.
 */
class Core_OperationError_Helper
{
    public const INVALID_REQUEST = 4000;
    public const AUTH_REQUIRED = 4010;
    public const AUTH_FAILED = 4011;
    public const TOKEN_EXPIRED = 4012;
    public const ACCESS_DENIED = 4030;
    public const NOT_FOUND = 4040;
    public const OPERATION_NOT_FOUND = 4041;
    public const METHOD_NOT_ALLOWED = 4050;
    public const VALIDATION_FAILED = 4220;
    public const CODE_INVALID = 4221;
    public const RATE_LIMITED = 4290;
    public const INTERNAL = 5000;
    public const PORTAL_NOT_CONFIGURED = 5030;

    protected static array $names = [
        self::INVALID_REQUEST => 'INVALID_REQUEST',
        self::AUTH_REQUIRED => 'AUTH_REQUIRED',
        self::AUTH_FAILED => 'AUTH_FAILED',
        self::TOKEN_EXPIRED => 'TOKEN_EXPIRED',
        self::ACCESS_DENIED => 'ACCESS_DENIED',
        self::NOT_FOUND => 'NOT_FOUND',
        self::OPERATION_NOT_FOUND => 'OPERATION_NOT_FOUND',
        self::METHOD_NOT_ALLOWED => 'METHOD_NOT_ALLOWED',
        self::VALIDATION_FAILED => 'VALIDATION_FAILED',
        self::CODE_INVALID => 'CODE_INVALID',
        self::RATE_LIMITED => 'RATE_LIMITED',
        self::INTERNAL => 'INTERNAL',
        self::PORTAL_NOT_CONFIGURED => 'PORTAL_NOT_CONFIGURED',
    ];

    /**
     * Tells whether an exception code is one of the stable operation error codes.
     *
     * @param int $code Exception code
     * @return bool True for a stable operation error code
     */
    public static function isOperationError(int $code): bool
    {
        return isset(self::$names[$code]);
    }

    /**
     * Returns the stable text name of an error code; unknown codes are INTERNAL.
     *
     * @param int $code Exception code
     * @return string Text error code, e.g. ACCESS_DENIED
     */
    public static function getErrorName(int $code): string
    {
        return self::$names[$code] ?? self::$names[self::INTERNAL];
    }

    /**
     * Returns the HTTP status of an error code; unknown codes are 500.
     *
     * @param int $code Exception code
     * @return int HTTP status
     */
    public static function getHttpStatus(int $code): int
    {
        return self::isOperationError($code) ? intdiv($code, 10) : 500;
    }
}
