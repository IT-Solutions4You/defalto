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
 * Customer portal sign-in data of contacts (table vtiger_portalinfo, together with the portal flag and
 * support dates in vtiger_customerdetails).
 *
 * Passwords: new and changed passwords are stored with password_hash() and cryptmode PHASH. Older rows
 * (CRYPT, MD5 or an empty mode) are still verified and are rehashed to PHASH after a successful sign-in.
 */
class Contacts_PortalInfo_Model extends Core_DatabaseData_Model
{
    public const CRYPT_MODE = 'PHASH';

    protected string $table = 'vtiger_portalinfo';
    protected string $tableId = 'id';

    /**
     * Returns a configured table object for vtiger_portalinfo.
     *
     * @return self
     */
    protected function getPortalInfoTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * Creates an instance with an initialised database connection.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return (new self())->retrieveDB();
    }

    /**
     * Returns the active portal sign-ins of a user name: portal enabled on a not deleted contact,
     * active sign-in and the support period covering today.
     *
     * The database collation ignores case and accents, so "exämple.com" would find "example.com". Rows are
     * therefore kept only when the stored user name equals the requested one apart from letter case; callers
     * that send e-mails must use the stored user_name, never the requested address.
     *
     * @param string $userName Portal user name (e-mail of the contact)
     * @return array Rows with id, user_name, user_password and cryptmode
     */
    public function retrieveActiveLogins(string $userName): array
    {
        $db = $this->getDB();
        $result = $db->pquery(
            $this->getActiveLoginQuery() . ' AND vtiger_portalinfo.user_name = ?',
            [...$this->getActiveLoginParams(), $userName]
        );
        $rows = [];

        while ($row = $db->fetchByAssoc($result, -1, false)) {
            if ($this->isSameUserName((string)$row['user_name'], $userName)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Tells whether two portal user names are the same e-mail address: equal after trimming, ignoring only
     * letter case (never accents or other look-alike characters).
     *
     * @param string $storedUserName User name stored in vtiger_portalinfo
     * @param string $userName       User name sent by the client
     * @return bool True for the same user name
     */
    protected function isSameUserName(string $storedUserName, string $userName): bool
    {
        return mb_strtolower(trim($storedUserName), 'UTF-8') === mb_strtolower(trim($userName), 'UTF-8');
    }

    /**
     * Refuses a contact save that would give portal access with an e-mail address another contact already uses
     * for the portal (a second portal sign-in with the same user name). Only enabling portal access or changing the
     * e-mail of a contact with portal access is checked, so unrelated changes of older duplicates can still be saved.
     *
     * @param int    $contactId       Saved contact, 0 for a new contact
     * @param string $email           E-mail being saved
     * @param mixed  $portal          Portal flag being saved
     * @return void
     * @throws Exception When another contact already has portal access with the e-mail
     */
    public function checkLoginCollision(int $contactId, string $email, mixed $portal): void
    {
        if (!$this->isPortalLoginChanged($contactId, $email, $portal)) {
            return;
        }

        $otherContactIds = array_values(array_diff($this->retrievePortalContactIds($email), [$contactId]));

        if (empty($otherContactIds)) {
            return;
        }

        $label = decode_html((string)Vtiger_Functions::getCRMRecordLabel($otherContactIds[0]));

        throw new Exception(vtranslate('LBL_PORTAL_EMAIL_IN_USE', 'Contacts', trim($email), $label));
    }

    /**
     * Tells whether a save enables portal access or changes the portal e-mail: the portal flag is set, the e-mail is
     * not empty, and the contact is new, had no portal access or had another e-mail.
     *
     * @param int    $contactId Saved contact, 0 for a new contact
     * @param string $email     E-mail being saved
     * @param mixed  $portal    Portal flag being saved
     * @return bool True when the portal user name of the contact is being set
     */
    public function isPortalLoginChanged(int $contactId, string $email, mixed $portal): bool
    {
        if (!$this->isPortalEnabled($portal) || trim($email) === '') {
            return false;
        }

        $stored = $contactId > 0 ? $this->fetchStoredLogin($contactId) : null;

        return $stored === null || !$this->isPortalEnabled($stored['portal']) || !$this->isSameUserName((string)$stored['email'], $email);
    }

    /**
     * Tells whether a portal flag value means enabled portal access (a checkbox saved as 1, on, yes or true).
     *
     * @param mixed $portal Portal flag
     * @return bool True when portal access is enabled
     */
    protected function isPortalEnabled(mixed $portal): bool
    {
        return in_array(strtolower(trim((string)$portal)), ['1', 'on', 'yes', 'true'], true);
    }

    /**
     * Returns the stored e-mail and portal flag of a contact before it is saved.
     *
     * @param int $contactId Contact id
     * @return array|null ['email', 'portal'], null for an unknown contact
     */
    protected function fetchStoredLogin(int $contactId): ?array
    {
        $db = $this->getDB();
        $result = $db->pquery(
            'SELECT vtiger_contactdetails.email, vtiger_customerdetails.portal FROM vtiger_contactdetails
                LEFT JOIN vtiger_customerdetails ON vtiger_customerdetails.customerid = vtiger_contactdetails.contactid
                WHERE vtiger_contactdetails.contactid = ?',
            [$contactId]
        );

        return $db->fetchByAssoc($result, -1, false) ?: null;
    }

    /**
     * Returns the contacts with portal access (portal flag, active sign-in, not deleted contact) whose portal user
     * name is the given e-mail apart from letter case. Support dates are not considered: an expired contact gets
     * access again when its support is extended.
     *
     * @param string $userName Portal user name (e-mail)
     * @return int[] Contact ids
     */
    public function retrievePortalContactIds(string $userName): array
    {
        $contactIds = [];

        foreach ($this->fetchPortalLogins(trim($userName)) as $row) {
            if ($this->isSameUserName((string)$row['user_name'], $userName)) {
                $contactIds[] = (int)$row['id'];
            }
        }

        return $contactIds;
    }

    /**
     * Returns the portal user names shared by several contacts with portal access. Such customers cannot sign in or
     * reset their password (the API refuses an ambiguous user name) until only one contact keeps the e-mail.
     *
     * @return array User name => contact ids, ordered by user name
     */
    public function retrieveLoginCollisions(): array
    {
        $groups = [];

        foreach ($this->fetchPortalLogins() as $row) {
            $key = mb_strtolower(trim((string)$row['user_name']), 'UTF-8');
            $groups[$key]['user_name'] ??= trim((string)$row['user_name']);
            $groups[$key]['ids'][] = (int)$row['id'];
        }

        $collisions = [];

        foreach ($groups as $group) {
            if (count($group['ids']) > 1) {
                $collisions[$group['user_name']] = $group['ids'];
            }
        }

        ksort($collisions, SORT_NATURAL | SORT_FLAG_CASE);

        return $collisions;
    }

    /**
     * Fetches the sign-ins of contacts with portal access, optionally of one user name (the collation of the
     * column also matches other letter case and accents; callers compare the names themselves).
     *
     * @param string|null $userName User name, null for all
     * @return array Rows with id and user_name
     */
    protected function fetchPortalLogins(?string $userName = null): array
    {
        $db = $this->getDB();
        $query = 'SELECT vtiger_portalinfo.id, vtiger_portalinfo.user_name FROM vtiger_portalinfo
            INNER JOIN vtiger_customerdetails ON vtiger_customerdetails.customerid = vtiger_portalinfo.id
            INNER JOIN vtiger_crmentity ON vtiger_crmentity.crmid = vtiger_portalinfo.id
            WHERE vtiger_crmentity.deleted = 0 AND vtiger_portalinfo.isactive = 1 AND vtiger_customerdetails.portal = 1
                AND vtiger_portalinfo.user_name <> \'\'';
        $params = [];

        if ($userName !== null) {
            $query .= ' AND vtiger_portalinfo.user_name = ?';
            $params[] = $userName;
        }

        $result = $db->pquery($query . ' ORDER BY vtiger_portalinfo.id', $params);
        $rows = [];

        while ($row = $db->fetchByAssoc($result, -1, false)) {
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Tells whether a contact still has active portal access (used on every call with a token).
     *
     * @param int $contactId Contact id
     * @return bool True when portal access is active today
     */
    public function isPortalAccessActive(int $contactId): bool
    {
        return $this->retrieveActiveLogin($contactId) !== null;
    }

    /**
     * Returns the active portal sign-in of a contact.
     *
     * @param int $contactId Contact id
     * @return array|null Row with id, user_password and cryptmode, or null without active portal access
     */
    public function retrieveActiveLogin(int $contactId): ?array
    {
        $db = $this->getDB();
        $result = $db->pquery(
            $this->getActiveLoginQuery() . ' AND vtiger_portalinfo.id = ?',
            [...$this->getActiveLoginParams(), $contactId]
        );

        return $db->fetchByAssoc($result, -1, false) ?: null;
    }

    /**
     * Verifies a password against a stored row in constant time.
     *
     * @param array  $row      Row with user_password and cryptmode
     * @param string $password Plain password sent by the client
     * @return bool True when the password matches
     */
    public function isPasswordValid(array $row, string $password): bool
    {
        $hash = (string)$row['user_password'];

        if ($hash === '' || $password === '') {
            return false;
        }

        return match ((string)$row['cryptmode']) {
            'PHASH', 'CRYPT' => password_verify($password, $hash),
            'MD5' => hash_equals($hash, md5($password)),
            default => hash_equals($hash, $password),
        };
    }

    /**
     * Tells whether a stored password should be rehashed with the current algorithm.
     *
     * @param array $row Row with user_password and cryptmode
     * @return bool True for a mode other than PHASH or an outdated hash
     */
    public function isRehashNeeded(array $row): bool
    {
        return (string)$row['cryptmode'] !== self::CRYPT_MODE || password_needs_rehash((string)$row['user_password'], PASSWORD_DEFAULT);
    }

    /**
     * Stores a new password of a contact as PHASH.
     *
     * @param int    $contactId Contact id
     * @param string $password  Plain password
     * @return void
     */
    public function savePassword(int $contactId, string $password): void
    {
        $this->getPortalInfoTable()->updateData(
            ['user_password' => password_hash($password, PASSWORD_DEFAULT), 'cryptmode' => self::CRYPT_MODE],
            ['id' => $contactId]
        );
    }

    /**
     * Stores the time of a successful sign-in.
     *
     * @param int $contactId Contact id
     * @return void
     */
    public function updateLoginTime(int $contactId): void
    {
        $now = date('Y-m-d H:i:s');
        $this->getDB()->pquery(
            'UPDATE ' . $this->table . ' SET last_login_time = login_time, login_time = ? WHERE id = ?',
            [$now, $contactId]
        );
    }

    /**
     * Returns the query of active portal sign-ins; callers append one more condition.
     *
     * @return string SQL with placeholders for getActiveLoginParams()
     */
    protected function getActiveLoginQuery(): string
    {
        return 'SELECT vtiger_portalinfo.id, vtiger_portalinfo.user_name, vtiger_portalinfo.user_password, vtiger_portalinfo.cryptmode
            FROM vtiger_portalinfo
            INNER JOIN vtiger_customerdetails ON vtiger_customerdetails.customerid = vtiger_portalinfo.id
            INNER JOIN vtiger_crmentity ON vtiger_crmentity.crmid = vtiger_portalinfo.id
            WHERE vtiger_crmentity.deleted = 0
                AND vtiger_portalinfo.isactive = 1
                AND vtiger_customerdetails.portal = 1
                AND (vtiger_customerdetails.support_start_date IS NULL OR vtiger_customerdetails.support_start_date <= ?)
                AND (vtiger_customerdetails.support_end_date IS NULL OR vtiger_customerdetails.support_end_date >= ?)';
    }

    /**
     * Returns the parameters of getActiveLoginQuery(): today twice. Support dates are date-only values
     * compared with the server date, as the CRM does.
     *
     * @return array Parameters
     */
    protected function getActiveLoginParams(): array
    {
        $today = date('Y-m-d');

        return [$today, $today];
    }
}
