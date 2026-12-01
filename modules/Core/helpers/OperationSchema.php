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
 * Validates operation input against a small subset of JSON Schema.
 *
 * Supported keywords: type (object, array, string, integer, number, boolean), properties, required,
 * additionalProperties, items, enum, format (date, date-time, email), minimum, maximum, minLength,
 * maxLength, maxItems and default. An object without properties accepts any keys unless
 * additionalProperties is false; an object with properties rejects unknown keys unless
 * additionalProperties is true. Numeric and boolean strings (multipart requests) are converted.
 */
class Core_OperationSchema_Helper
{
    /**
     * Validates and normalizes operation parameters.
     *
     * @param array $schema Object schema of the operation input
     * @param array $params Parameters sent by the client
     * @return array Normalized parameters with defaults applied
     * @throws Exception VALIDATION_FAILED with the path of the first invalid value
     */
    public static function validate(array $schema, array $params): array
    {
        return (array)self::validateValue($schema, $params, 'params');
    }

    /**
     * Validates one value against its schema and returns the normalized value.
     *
     * @param array  $schema Schema of the value
     * @param mixed  $value  Value sent by the client
     * @param string $path   Path of the value for the error message
     * @return mixed Normalized value
     * @throws Exception VALIDATION_FAILED
     */
    protected static function validateValue(array $schema, mixed $value, string $path): mixed
    {
        $type = $schema['type'] ?? null;

        if ($value === null && !empty($schema['nullable'])) {
            return null;
        }

        $value = match ($type) {
            'object' => self::validateObject($schema, $value, $path),
            'array' => self::validateArray($schema, $value, $path),
            'string' => self::validateString($schema, $value, $path),
            'integer' => self::validateInteger($schema, $value, $path),
            'number' => self::validateNumber($schema, $value, $path),
            'boolean' => self::validateBoolean($value, $path),
            default => $value,
        };

        if (isset($schema['enum']) && !in_array($value, $schema['enum'], true)) {
            self::throwInvalid($path, 'must be one of: ' . implode(', ', $schema['enum']));
        }

        return $value;
    }

    /**
     * Validates an object (associative array) and its properties.
     *
     * @param array  $schema Object schema
     * @param mixed  $value  Value sent by the client
     * @param string $path   Path of the value
     * @return array Normalized object
     * @throws Exception VALIDATION_FAILED
     */
    protected static function validateObject(array $schema, mixed $value, string $path): array
    {
        if (!is_array($value) || (!empty($value) && array_is_list($value))) {
            self::throwInvalid($path, 'must be an object');
        }

        $properties = $schema['properties'] ?? null;
        $allowAdditional = $schema['additionalProperties'] ?? ($properties === null);

        foreach ($schema['required'] ?? [] as $name) {
            if (!array_key_exists($name, $value) || $value[$name] === '' || $value[$name] === null) {
                self::throwInvalid($path . '.' . $name, 'is required');
            }
        }

        foreach ($value as $name => $item) {
            if (!is_string($name) || ($properties !== null && !isset($properties[$name]) && !$allowAdditional)) {
                self::throwInvalid($path . '.' . $name, 'is not allowed');
            }
        }

        foreach ((array)$properties as $name => $propertySchema) {
            if (array_key_exists($name, $value)) {
                $value[$name] = self::validateValue($propertySchema, $value[$name], $path . '.' . $name);
            } elseif (array_key_exists('default', $propertySchema)) {
                $value[$name] = $propertySchema['default'];
            }
        }

        return $value;
    }

    /**
     * Validates a list and each of its items.
     *
     * @param array  $schema Array schema
     * @param mixed  $value  Value sent by the client
     * @param string $path   Path of the value
     * @return array Normalized list
     * @throws Exception VALIDATION_FAILED
     */
    protected static function validateArray(array $schema, mixed $value, string $path): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            self::throwInvalid($path, 'must be an array');
        }

        if (isset($schema['maxItems']) && count($value) > $schema['maxItems']) {
            self::throwInvalid($path, 'must have at most ' . $schema['maxItems'] . ' items');
        }

        if (isset($schema['items'])) {
            foreach ($value as $index => $item) {
                $value[$index] = self::validateValue($schema['items'], $item, $path . '[' . $index . ']');
            }
        }

        return $value;
    }

    /**
     * Validates a string, its length and format.
     *
     * @param array  $schema String schema
     * @param mixed  $value  Value sent by the client
     * @param string $path   Path of the value
     * @return string Validated string
     * @throws Exception VALIDATION_FAILED
     */
    protected static function validateString(array $schema, mixed $value, string $path): string
    {
        if (is_int($value) || is_float($value)) {
            $value = (string)$value;
        }

        if (!is_string($value)) {
            self::throwInvalid($path, 'must be a string');
        }

        $length = mb_strlen($value);

        if (isset($schema['minLength']) && $length < $schema['minLength']) {
            self::throwInvalid($path, 'must have at least ' . $schema['minLength'] . ' characters');
        }

        if (isset($schema['maxLength']) && $length > $schema['maxLength']) {
            self::throwInvalid($path, 'must have at most ' . $schema['maxLength'] . ' characters');
        }

        if ($value !== '' && isset($schema['format']) && !self::isValidFormat($schema['format'], $value)) {
            self::throwInvalid($path, 'must be a valid ' . $schema['format']);
        }

        return $value;
    }

    /**
     * Validates an integer; a string of digits is converted.
     *
     * @param array  $schema Integer schema
     * @param mixed  $value  Value sent by the client
     * @param string $path   Path of the value
     * @return int Validated integer
     * @throws Exception VALIDATION_FAILED
     */
    protected static function validateInteger(array $schema, mixed $value, string $path): int
    {
        if (is_string($value) && preg_match('/^-?\d+$/D', $value)) {
            $value = (int)$value;
        }

        if (!is_int($value)) {
            self::throwInvalid($path, 'must be an integer');
        }

        self::validateRange($schema, $value, $path);

        return $value;
    }

    /**
     * Validates a number; a numeric string is converted.
     *
     * @param array  $schema Number schema
     * @param mixed  $value  Value sent by the client
     * @param string $path   Path of the value
     * @return int|float Validated number
     * @throws Exception VALIDATION_FAILED
     */
    protected static function validateNumber(array $schema, mixed $value, string $path): int|float
    {
        if (is_string($value) && is_numeric($value)) {
            $value = $value + 0;
        }

        if (!is_int($value) && !is_float($value)) {
            self::throwInvalid($path, 'must be a number');
        }

        self::validateRange($schema, $value, $path);

        return $value;
    }

    /**
     * Validates the minimum and maximum of a number.
     *
     * @param array     $schema Number schema
     * @param int|float $value  Number to check
     * @param string    $path   Path of the value
     * @return void
     * @throws Exception VALIDATION_FAILED
     */
    protected static function validateRange(array $schema, int|float $value, string $path): void
    {
        if (isset($schema['minimum']) && $value < $schema['minimum']) {
            self::throwInvalid($path, 'must be at least ' . $schema['minimum']);
        }

        if (isset($schema['maximum']) && $value > $schema['maximum']) {
            self::throwInvalid($path, 'must be at most ' . $schema['maximum']);
        }
    }

    /**
     * Validates a boolean; "true", "false", "1" and "0" are converted.
     *
     * @param mixed  $value Value sent by the client
     * @param string $path  Path of the value
     * @return bool Validated boolean
     * @throws Exception VALIDATION_FAILED
     */
    protected static function validateBoolean(mixed $value, string $path): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (in_array($value, ['true', '1', 1], true)) {
            return true;
        }

        if (in_array($value, ['false', '0', 0], true)) {
            return false;
        }

        self::throwInvalid($path, 'must be a boolean');
    }

    /**
     * Tells whether a string matches a supported format.
     *
     * @param string $format Format name: date, date-time or email
     * @param string $value  String to check
     * @return bool True when the value matches the format or the format is unknown
     */
    protected static function isValidFormat(string $format, string $value): bool
    {
        return match ($format) {
            'date' => self::isValidDate($value),
            'date-time' => self::isValidDateTime($value),
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            default => true,
        };
    }

    /**
     * Tells whether a string is a calendar date in the format YYYY-MM-DD.
     *
     * @param string $value String to check
     * @return bool True for an existing date
     */
    protected static function isValidDate(string $value): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts) === 1
            && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
    }

    /**
     * Tells whether a string is an ISO 8601 date and time, e.g. 2026-12-01T10:15:00+01:00.
     *
     * @param string $value String to check
     * @return bool True for a valid date and time
     */
    protected static function isValidDateTime(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?(\.\d+)?(Z|[+-]\d{2}:?\d{2})?$/D', $value) === 1
            && self::isValidDate(substr($value, 0, 10));
    }

    /**
     * Throws the validation error of one value.
     *
     * @param string $path    Path of the invalid value
     * @param string $message What is wrong with the value
     * @return never
     * @throws Exception VALIDATION_FAILED
     */
    protected static function throwInvalid(string $path, string $message): never
    {
        throw new Exception($path . ' ' . $message, Core_OperationError_Helper::VALIDATION_FAILED);
    }
}
