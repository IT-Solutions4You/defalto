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
 * Messages of API operations for customers: translated to the language of the call (languages/<language>/Api.php)
 * and form errors reported for all fields at once (error.details.fields).
 */
class Api_Message_Helper
{
    /**
     * Returns an Api message in the language of the call; placeholders (%s, %d) are filled with the arguments.
     *
     * @param Core_OperationContext_Model $context   Call context
     * @param string                      $key       Translation key, e.g. LBL_FIELD_REQUIRED
     * @param mixed                       ...$args   Values of the placeholders
     * @return string Translated message
     */
    public static function translate(Core_OperationContext_Model $context, string $key, mixed ...$args): string
    {
        $message = Api_Response_Model::getTranslation($key, $context->getLanguage()) ?? $key;

        return empty($args) ? $message : vsprintf($message, $args);
    }

    /**
     * Throws VALIDATION_FAILED with the messages of all invalid fields in error.details.fields.
     * Does nothing when there are no errors.
     *
     * @param Core_OperationContext_Model $context     Call context
     * @param array                       $fieldErrors Field name => translated message
     * @return void
     * @throws Exception VALIDATION_FAILED
     */
    public static function checkFieldErrors(Core_OperationContext_Model $context, array $fieldErrors): void
    {
        if (empty($fieldErrors)) {
            return;
        }

        $context->setErrorDetails(['fields' => $fieldErrors]);

        throw new Exception('LBL_ERROR_VALIDATION_FAILED', Core_OperationError_Helper::VALIDATION_FAILED);
    }
}
