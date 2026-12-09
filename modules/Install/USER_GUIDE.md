<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Installation

The installation wizard prepares the database, installs the bundled modules, creates the default profiles and gives them access to every installed module.

Currency formats default to a decimal comma, a space between groups of thousands and a symbol after the amount, unless overridden by the installation configuration. The separators selected during installation and the configured symbol placement apply to the first administrator and become the defaults for new users. Existing users keep their saved preferences.

New installations start with a single active tax: VAT at 23%. Sales, Service and separate shipping taxes are not created. Administrators can add other required taxes in Settings → Taxes. Updates preserve the tax rates and activation settings of existing installations.

New installations start without user groups. Records can be assigned to users, and sharing remains available through roles and sharing settings. Administrators can create groups in Settings → Groups when needed. Updates preserve groups and memberships in existing installations.

Module permissions are completed automatically after the default profiles are created, so administrators do not need to open and save each profile to make bundled modules available.

New installations and system upgrades prepare faster picklist lookups across multiple roles. Existing picklist values and role assignments are preserved.

License keys supplied to the installation process are activated after the administrator account is created. Multiple different keys are supported; duplicate keys are activated only once, and an invalid new key is not stored.

Licenses, updates and extensions are managed afterwards in the Installer module.

New installations and system updates automatically register Mention for addressing users and groups in comments. Mention email notifications require the Emails module and a configured outgoing mail server.

The installation process does not send administrator registration details to upstream vtiger services.
