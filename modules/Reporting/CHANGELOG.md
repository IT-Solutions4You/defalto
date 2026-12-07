<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Reporting changelog

## 1.7 - 2026-12-04

- Reports with Inventory Items as the primary module respect the permissions of the parent documents: users see only the items of quotes, orders, invoices and purchase orders they may view; items of deleted documents are left out.

- Group names and arrows remain on one line; dashboard headings use available empty cells without shifting summary values.

- Grouped report tables can be expanded or collapsed by clicking the entire group header row, as well as the arrow button.

- Dashboard charts use the available widget width and height and adjust when the widget or browser window is resized.

- Dashboard charts omit the Y-axis title while keeping the numeric scale and legend.

- Multiple Reporting widgets can display different reports on the same dashboard tab, each with its own name and layout.
- Chart or Table is chosen in widget settings and remains selected after refreshing or reopening the dashboard.
- Dashboard charts use the widget's title without an additional Chart heading.
- Wide report tables can be scrolled horizontally at the bottom of the widget's visible area, independently of the current row.

- Home dashboards support a Reporting widget with report selection, a custom name, chart/table views, refresh and a link to the report. Widget size and position are remembered.
- Dashboard reports respect current sharing and module permissions; deleted or inaccessible reports show an informational message and the widget can still be removed.

- The Defalto AI Connector can list the reports you may view and show their results, with the same permissions and filters as the report detail.
- Delivery history translates the manual sending source into the selected CRM language.
- Delivery history uses the report table design and a summary-style next-run field; sending guidance is available from the information icon beside Close.
- Report distribution settings are saved together with the report, with validation before saving and automatic schedule calculation.
- Administrators can display and filter individual report distribution settings in the report list.
- Delivery history displays a translated email label on links to sent messages.
- Report distribution is no longer available as a workflow action; scheduled sending remains available in the report editor.

- Report distribution correctly passes configured recipient addresses to the email sender.
- Schedule settings remain visible when scheduled sending is switched off; day fields still follow the selected frequency.
- External email addresses appear below internal recipients, beside their permission user.
- The sending schedule is the first block in distribution settings.
- Subject and email message fields span the available width in distribution settings.
- Distribution schedules show the weekday only for weekly sending and the day of the month only for monthly sending.
- The email message field appears directly below the subject in distribution settings.
- Distribution fields are grouped by schedule, recipients, email content and output, without a Help section below the settings.
- Distribution settings no longer display the explanatory paragraph below the schedule fields.
- Report distribution supports a custom email subject and message. Messages appear before the report table and also accompany attachment-only emails.
- Plans automatically use the time zone of the user saving them, without a separate time-zone field.
- Delivery history opens in a modal from the report detail's More menu.
- Delivery history, processing times and the next scheduled run are available from the report detail's More menu, keeping the editor focused on distribution settings.
- Distribution settings follow the standard report edit layout, with labels beside controls and separate checkbox fields.
- Reports can be emailed daily, weekly or monthly in the saving user's time zone.
- Distribution supports user, group and role recipients, explicit permissions for external addresses, PDF/XLSX attachments, an email table and optional document archiving.
- Delivery history shows results per recipient; missed schedules catch up once and interrupted sends are not automatically repeated.
- Spreadsheet exports preserve formula-like text as text.
- Payment amounts show their own currency symbol. Their default-currency columns are available for filtering, sorting, totals and charts, including related payments.
- Amount fields with their own currency now use that field's currency and saved rate in report results, separate currency totals and exports.
- Large reports, including grouped invoice reports and charts, load with fewer database requests.

## 1.6 - 2026-10-28

- Reports, previews, charts, and exports now respect the viewer's field visibility and record-sharing permissions.
- Report previews, widgets, charts, and exports now respect the configured maximum number of entries.

## 1.5 - 2026-10-27

- Reports can preview and export a related record's **Record Label** field without an error.
