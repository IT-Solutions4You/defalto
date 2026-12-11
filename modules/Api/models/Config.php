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
 * API limits and token lifetimes. Defaults are defined here; an administrator overrides them in
 * config_override.php, e.g. $api_config = ['token_idle_minutes' => 120, 'allowed_ips' => ['203.0.113.10']];
 */
class Api_Config_Model
{
    protected static array $defaults = [
        // A token expires after this many minutes without a call.
        'token_idle_minutes' => 480,
        // A token expires at the latest this many days after sign-in.
        'token_max_days' => 30,
        // Failed sign-ins allowed for one user name from one IP address within the window.
        'login_attempts_per_user' => 5,
        // Failed sign-ins allowed from one IP address within the window (any user name).
        'login_attempts_per_ip' => 20,
        // Failed sign-ins and password changes allowed for one portal contact within the window (any IP address).
        'login_attempts_per_account' => 10,
        'login_window_minutes' => 15,
        // Minutes a password reset link is valid.
        'reset_code_minutes' => 60,
        // Days an invitation link to the portal is valid (Api_PortalInvitation_Model).
        'invitation_days' => 7,
        // Days the call log is kept.
        'log_retention_days' => 90,
        // Password reset requests allowed for one e-mail address within the window (any IP address).
        'reset_requests_per_email' => 3,
        // Client IP addresses allowed to call the API; an empty list allows all.
        'allowed_ips' => [],
        // IP addresses of portal servers trusted to send the address of the customer in the X-Portal-Client-IP
        // header. Rate limits then count each customer separately instead of the whole portal server.
        'trusted_proxies' => [],
        // Maximum records returned by one list call.
        'max_page_size' => 100,
    ];

    /**
     * Returns a configuration value: the override from config_override.php or the default.
     *
     * @param string $key Configuration key
     * @return mixed Value, or null for an unknown key
     */
    public static function get(string $key): mixed
    {
        $override = vglobal('api_config');

        if (is_array($override) && array_key_exists($key, $override)) {
            return $override[$key];
        }

        return self::$defaults[$key] ?? null;
    }

    /**
     * Returns a positive integer configuration value; invalid overrides fall back to the default.
     *
     * @param string $key Configuration key
     * @return int Value
     */
    public static function getInt(string $key): int
    {
        $value = self::get($key);

        if (!is_numeric($value) || (int)$value < 1) {
            return (int)self::$defaults[$key];
        }

        return (int)$value;
    }

    /**
     * Tells whether a connecting IP address is a portal server trusted to send the customer's address.
     *
     * @param string $ip Connecting IP address (REMOTE_ADDR)
     * @return bool True for an address in trusted_proxies
     */
    public static function isTrustedProxy(string $ip): bool
    {
        return $ip !== '' && in_array($ip, (array)self::get('trusted_proxies'), true);
    }

    /**
     * Tells whether a client IP address may call the API.
     *
     * @param string $ip Client IP address
     * @return bool True when the allow list is empty or contains the address
     */
    public static function isIpAllowed(string $ip): bool
    {
        $allowedIps = (array)self::get('allowed_ips');

        return empty($allowedIps) || in_array($ip, $allowedIps, true);
    }
}
