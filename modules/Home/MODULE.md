<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Home

- Home is a bundled system module without its own declared release version. Shared dashboard discovery, persistence and layout belong to Vtiger/Core.
- `Home_Report_Dashboard` routes the standard Home `ShowWidget&name=Report` component to Reporting. Reporting owns link registration, configuration, access checks, chart/table output and resources. The link must be registered under Home because persisted dashboard discovery filters by the link's module ID.
- Validate the adapter with the real `Reporting_Report_Dashboard` parent. Verify dashboard startup, widget discovery and removal, including an unavailable Reporting report.
- Multiple Reporting instances on one tab use their persisted widget IDs for DOM identity, requests, resizing and positions. Display mode belongs to each widget's settings. Existing widget configuration is retained without migration.
