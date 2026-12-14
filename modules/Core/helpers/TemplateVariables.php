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
 * Checks the $VARIABLE$ names used in template parts written through the template webservice operations against
 * the variables of the template module, and refuses variables that would print user passwords or access keys.
 * PDF Maker compares names in upper case; EMAIL Maker in lower case with "_" treated as "-".
 */
class Core_TemplateVariables_Helper
{
    public const MAKER_PDF = 'pdf';
    public const MAKER_EMAIL = 'email';

    /** Variable name pattern of both makers. */
    public const VARIABLE_PATTERN = '/\$([A-Za-z][A-Za-z0-9_\-]*)\$/';

    /** Users fields that must never be printed; any variable ending with one of them is refused (also through reference fields such as $R_SMOWNERID_ACCESSKEY$). */
    public const SECRET_FIELDS = ['user_password', 'confirm_password', 'accesskey', 'access_key', 'user_hash'];

    /** Endings of variables the renderers replace for every module and related record without listing them. */
    public const IMPLICIT_SUFFIXES = ['_crmid', '_createdtime_datetime', '_modifiedtime_datetime', '_imagename'];

    /**
     * Returns the variable names used in the parts, without the dollar signs, in order of appearance.
     *
     * @param array $parts part name => content
     * @return string[]
     */
    public static function getUsedVariables(array $parts): array
    {
        $variables = [];

        foreach ($parts as $content) {
            // The renderers decode HTML entities first, so $USERS_ACC&#69;SSKEY$ is checked as $USERS_ACCESSKEY$.
            $content = (string)$content . "\n" . Core_TemplateHtml_Helper::getRenderedText((string)$content);

            if (preg_match_all(self::VARIABLE_PATTERN, $content, $matches)) {
                foreach ($matches[1] as $variable) {
                    $variables[$variable] = $variable;
                }
            }
        }

        return array_values($variables);
    }

    /**
     * Normalizes a variable name for the comparison of the maker.
     *
     * @param string $maker    pdf|email
     * @param string $variable variable name with or without dollar signs
     * @return string
     */
    public static function normalizeName(string $maker, string $variable): string
    {
        $variable = trim($variable, '$');

        return self::MAKER_PDF === $maker ? strtoupper($variable) : str_replace('_', '-', strtolower($variable));
    }

    /**
     * Tells whether a variable would print a user password or access key.
     *
     * @param string $variable variable name with or without dollar signs
     * @return bool
     */
    public static function isSecretVariable(string $variable): bool
    {
        $name = str_replace('-', '_', strtolower(trim($variable, '$')));

        foreach (self::SECRET_FIELDS as $field) {
            if (str_ends_with($name, '_' . $field) || $name === $field) {
                return true;
            }
        }

        return false;
    }

    /**
     * Removes the variables with passwords or access keys from a list of variables.
     *
     * @param array $variables variable => label
     * @return array
     */
    public static function removeSecretVariables(array $variables): array
    {
        foreach (array_keys($variables) as $variable) {
            if (self::isSecretVariable((string)$variable)) {
                unset($variables[$variable]);
            }
        }

        return $variables;
    }

    /**
     * Checks the variables used in the parts.
     *
     * @param string   $maker         pdf|email
     * @param string   $moduleName    template module
     * @param array    $parts         part name => content
     * @param string[] $known         known variables with or without dollar signs
     * @param bool     $acceptUnknown true when the user confirmed the unknown variables
     * @return void
     * @throws WebServiceException INVALID_PARAMETER for secret or unknown variables
     */
    public static function checkVariables(string $maker, string $moduleName, array $parts, array $known, bool $acceptUnknown): void
    {
        $used = self::getUsedVariables($parts);
        $secret = array_values(array_filter($used, [self::class, 'isSecretVariable']));

        if (!empty($secret)) {
            throw new WebServiceException(
                WebServiceErrorCode::$INVALIDPARAMETER,
                sprintf('Variables with user passwords or access keys are not allowed in templates: %s. Nothing was saved.', self::formatList($secret))
            );
        }

        if ($acceptUnknown) {
            return;
        }

        $knownNames = [];

        foreach ($known as $variable) {
            $knownNames[self::normalizeName($maker, (string)$variable)] = true;
        }

        $unknown = [];

        foreach ($used as $variable) {
            $name = self::normalizeName($maker, $variable);

            if (!isset($knownNames[$name]) && !self::isImplicitVariable($maker, $name)) {
                $unknown[] = $variable;
            }
        }

        if (!empty($unknown)) {
            throw new WebServiceException(
                WebServiceErrorCode::$INVALIDPARAMETER,
                sprintf(
                    'Unknown variables for %s: %s. They would appear as plain text in the output. Replace them with variables from template_variables (or set accept_unknown only if the user confirms they are correct). Nothing was saved.',
                    $moduleName,
                    self::formatList($unknown)
                )
            );
        }
    }

    /**
     * Tells whether the renderers replace a variable that the variable lists do not show (record id, created and
     * modified time, record images, generated product images).
     *
     * @param string $maker pdf|email
     * @param string $name  name from normalizeName()
     * @return bool
     */
    public static function isImplicitVariable(string $maker, string $name): bool
    {
        $name = str_replace('-', '_', strtolower($name));

        if (1 === preg_match('/^record_image_\d+$/', $name)) {
            return true;
        }

        foreach (self::IMPLICIT_SUFFIXES as $suffix) {
            if (str_ends_with($name, $suffix) && strlen($name) > strlen($suffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Formats variables for a message.
     *
     * @param string[] $variables names without dollar signs
     * @return string
     */
    protected static function formatList(array $variables): string
    {
        return implode(', ', array_map(static fn($variable) => '$' . $variable . '$', $variables));
    }
}
