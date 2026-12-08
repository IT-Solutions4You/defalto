# Mail Converter

- Settings views/actions configure mailboxes, folders, rules and rule order. `Record_Model` delegates mailbox operations to the MailConverter handlers; `RuleRecord_Model` owns rule preparation and persists through `MailScannerRule`/`MailScannerAction`.
- The scanner uses `vtiger_mailscanner` and related folders, rules and ruleactions tables. The handler layer owns message parsing and executing configured record actions; do not duplicate this processing in settings controllers.
- `ScanNow` requires a scanner record and delegates to `Record_Model::scanNow()`. A running scanner returns an error instead of starting another normal scan. The scheduled scan path and interactive scan must retain the same mailbox/rule behavior.
- Rule fields include address headers, subject/body comparisons and AND/OR matching. Standard actions are returned by `RuleRecord_Model::getDefaultActions()`; custom actions come from `vtiger_mailscanner_entitymethod`.
- Validation requires an explicitly authorized test mailbox: scanning is a write operation affecting messages and CRM records. Do not run Scan Now or scheduler jobs as a read-only connection check, and never describe deleting configuration as undoing earlier conversions.
