<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Defalto Reports – User Guide

## Reports on Home

Open **Home**, select a dashboard tab and choose **Add widget → Reporting**. Select a report you can view, optionally enter a widget name, and choose **Display Type: Chart or Table**, then click **Save**. Repeat **Add widget → Reporting** to add more reports to the same tab. Each widget keeps its own report, name, display choice, size and position.

A widget set to Chart displays the report chart when data is available; otherwise it displays the table or grouped summary. Table mode always displays the table. The widget uses the report's saved filters and record limit, together with your current record and field permissions.

Dashboard charts show the numeric Y-axis scale without an additional axis title. The legend identifies the displayed calculation.

Charts fill the available width and height of their widget. Resizing the widget or browser window adjusts the chart automatically. Narrow windows temporarily stack or narrow widgets; widening the window restores the original arrangement unless you deliberately save a different layout.

Use the settings icon to change the report, widget name or display type, the external-link icon to open the report, and Refresh to retrieve current results. Resize or move the widget like other dashboard widgets; its size and position are remembered. Refreshing or reopening the dashboard keeps the saved display choice. Removing one Reporting widget leaves the others in place.

For wide tables, use the horizontal scrollbar at the bottom of the widget's visible content area. You can scroll to additional columns without first scrolling to the last report row.

Click a group header row to collapse or expand its records. The arrow button also works with the keyboard. Other groups and widgets retain their own expanded state.

Group names and their arrows stay on one line. Dashboard group names use the empty cells before the summary values, while totals remain aligned with their report columns.

If the report is deleted, no longer shared with you, or its primary module becomes unavailable, an informational message replaces its contents. Choose another accessible report or remove the widget. Removing the widget does not delete the report.

Reports let you display selected CRM data, narrow the results with filters, and prepare an overview for further work or export. Summary reports also organize records into groups and display the results in a chart.

Report results always follow the permissions of the person viewing or exporting the report. Fields hidden by that person's profile are not offered or displayed, and records outside their sharing access are omitted. A shared report can therefore show different columns or rows to different users.

This guide uses the English labels shown in the application.

Distribution settings start with the sending schedule, followed by recipients, email content, then output formats and archiving. The subject and message use full-width rows, with the message directly below the subject.

Distribution settings are stored as individual report fields. Administrators can add scheduled sending, frequency, weekday, month day, time, time zone, recipients, external addresses, external permission user, email subject and content, output formats, archiving, schedule owner and next run as list columns and use them in filters. Edit these settings in **Report distribution**; inline and mass editing are unavailable. Time zone and next run are still managed automatically.

The previous separate schedule settings have been removed without migration. Set and save the distribution settings again for any report that should send automatically. Previously sent emails and delivery history remain available.

External email addresses appear on a new row below internal recipients, with their permission user beside them on wider screens.

Configured recipient addresses are used for each generated email and remain visible on its saved email record. Delivery history links to that record and shows whether sending succeeded or failed.

Schedule settings remain visible whether scheduled sending is enabled or disabled. Weekly sending shows **Day of week**, monthly sending shows **Day of month**, and daily sending hides both day fields. **Time** remains available for every frequency. Switching frequency preserves previously entered day values.

Large reports, including monthly invoice summaries, use the same permissions and totals in the preview, chart, and exports.

## 1. Choose a report type

| Type | Purpose | Example |
| --- | --- | --- |
| **Tabular** | A list of individual records with selected columns, filters, and optional calculations. | Invoices with their due dates and amounts. |
| **Summary** | Records organized into groups, with group calculations and a chart. | Total invoice amounts by status, or invoice counts by organization. |

The **Grouping** and **Charts** tabs are available in Summary reports. Use Tabular if you only need a list without a chart.

## 2. Create a report

1. Open the **Reporting** module.
2. Click the option to add a new record.
3. On the first tab, select the **Report Type**.
4. Select the **Primary module** containing the records you want to report on, such as Invoice.
5. Click **Select**.
6. Complete the settings on each tab. Click a tab name or use **Back / Next** to move between tabs.
7. Review the preview and click **Save**.

For your first Summary report, follow this order: **Basic Settings → Details → Columns → Calculations → Grouping → Charts → Filters → Sharing**.

## 3. Details

| Setting | How to use it |
| --- | --- |
| **Report Name** | Enter a descriptive name, such as “Invoices by status”. This is required. |
| **Folder** | Optionally select a folder to organize your reports. |
| **Description** | Briefly explain the purpose of the report or its filters. |
| **Max Entries** | Sets the maximum number of source records loaded into the report. The same limit applies to previews, saved reports, dashboard widgets, charts, PDF, and XLS exports. If left empty, the system list-page limit is used. |
| **Currency** | Select the report currency when working with monetary values. |

### Working with currencies

Select a report currency to view monetary values in a common currency. To keep calculations separate by their original currencies, enable **Keep calculations in original currencies**.

The currency selector appears only when the primary module or its related modules in the report contain currency fields. The option to keep original currencies appears only when currency fields are selected as columns. Enabling it disables the common currency selector. When comparing results, check whether the amounts use one currency or are shown separately by currency.

Payment amounts and other amount fields with their own currency always display the original amount and its currency symbol, including related-record fields. **Keep calculations in original currencies** keeps their totals separate by currency. Otherwise, calculations use the selected report currency and the field's saved conversion rate.

For comparisons across currencies, select the amount column marked **Default Currency**. It uses the stored amount in the CRM's main currency, regardless of the report currency or the original-currencies option. Use this column for filters, ascending or descending sorting, sums, averages, minimums, maximums and charts. Its availability follows the permissions of the original amount field. The original amount column's filters and sorting continue to compare the original numeric amounts.

## 4. Columns

Columns determine which values appear in the results table.

1. Review the default columns for the primary module.
2. Use **Click here to add column** to add another column.
3. Select the field you need. The available options may include related module fields, such as the organization name on an invoice.
4. Use the column menu to change its label, move it, or remove it.
5. Set ascending or descending sorting if you need a particular record order.

Changing a column label changes its name in the report. It does not rename the field throughout the CRM. Removing a column from a report does not delete the source data.

The **Record Label** field can also be selected from a related record. Preview and export then show the related record's display name.

**Example invoice columns:** Invoice No, Subject, Organization Name, Status, Due Date, Grand Total, and Assigned To.

To calculate a sum or average for a field, first add that numeric field to the columns.

## 5. Calculations

Use the **Calculations** tab to select what the report should calculate. You can enable more than one calculation for a numeric column.

| Calculation | Meaning | Example |
| --- | --- | --- |
| **Count records** | Counts records. Does not require a numeric column. | Number of invoices with each status. |
| **Sum** | Adds the values of a selected field. | Total invoice amount. |
| **Avg** | Calculates the average value. | Average invoice amount. |
| **Min** | Shows the lowest value. | Lowest invoice amount. |
| **Max** | Shows the highest value. | Highest invoice amount. |

In a Summary report, calculations also provide group results and the available values for the chart's Y axis.

> **Important:** Adding a numeric column does not enable a calculation. Select a checkbox such as **Sum** for the required field, or enable **Count records**. You can then select that calculation for the Y axis.

## 6. Grouping – Summary reports

Grouping organizes records by a selected field.

1. Open the **Grouping** tab.
2. Select at least one field in **Group By**.
3. Add more grouping fields if needed.
4. For a date field, select an available interval, such as month or year.

**Examples:**

- **Status:** separate invoice groups for each status.
- **Organization Name:** an invoice overview by customer.
- **Invoice Date + month:** a monthly invoice overview.

The first grouping field determines the chart's X axis. Configure the X axis through the Grouping tab; the field on the Charts tab is read-only.

Use the arrow beside a group name to collapse or expand its records. **(Empty)** means that some records have no value in the grouping field.

## 7. Charts – Summary reports

Select at least one calculation and one grouping field before configuring a chart.

1. Open the **Charts** tab.
2. Select a **Chart Type**.
3. Set the **Chart Position** above or below the table.
4. Check the **X axis**, which follows the first grouping field.
5. Select a calculation for the **Y axis**, such as **Grand Total (Sum)** or **Count records**.
6. Review the preview.

| Chart type | Suitable use |
| --- | --- |
| **Bar** | Comparing groups, such as amounts by status. |
| **Line** | Showing changes over time, such as monthly results. |
| **Pie** | Showing each group's share of a total. |
| **Doughnut** | Showing shares of a total in a ring layout. |

You can select multiple available calculations for the Y axis. Start with one to keep the chart easy to read. Disabling a calculation on the Calculations tab, or removing its column, removes the corresponding Y-axis option.

### Why is the Y-axis selector disabled?

The selector is disabled when no calculation is enabled. A message explains that you must first select a calculation.

**Solution:** Open **Calculations**, enable **Count records** or a calculation such as **Sum** for a numeric field, then return to **Charts**. The Y-axis selector becomes available.

## 8. Filters

Filters determine which records are included in the report.

1. Click **Add Condition**.
2. Select a field, an operator, and a value.
3. Add more conditions as needed.
4. Check that the results match your requirements.

| Condition group | How it works |
| --- | --- |
| **All Conditions** | A record must satisfy every condition in this group. |
| **Any Conditions** | A record must satisfy at least one condition in this group. |

If you use both groups, a record must satisfy every condition in All Conditions and at least one condition in Any Conditions.

Empty condition groups are ignored.

**Example:** To include invoices for a specific period, set both the start and end date conditions under All Conditions. Choose the date field that matches your purpose: invoice date and due date represent different events.

## 9. Sharing

On the **Sharing** tab, check the report owner in **Assigned To** and select the **Main sharing** option.

| Option | Purpose |
| --- | --- |
| **Private** | Does not add other members through report sharing. |
| **All** | Makes the report available to all users through its sharing settings. |
| **Selected members** | Lets you choose specific members, such as users, groups, or roles. |

For Selected members, choose at least one member. Report sharing grants viewing access only; it never grants permission to edit the report. Overall access also depends on CRM permissions.

## 10. Preview, save, and export

### Preview while editing

A preview appears below the form once the required settings are complete. It updates when settings change. You can also click **Load data**.

Use the preview to check the data, configuration, and appearance. Save the report when you finish editing; exports use the saved settings.

Use **Column widths** to adjust the table layout. Scroll horizontally to view wider tables.

### Save

Click **Save**. If the button is disabled, review the marked tabs and their messages. Common missing settings include the report name, a column, currency, grouping, a Y-axis calculation, or sharing members.

After saving, open the report and check the results against the saved filters. To change the report, open its edit view and save your changes again.

### Export

From the saved report's detail view, use:

- **Export XLS** for a spreadsheet you can work with in Excel.
- **Export PDF** for a document suitable for reading and sharing.

Export files are generated temporarily and are kept separate from the persistent attachment storage used by Documents and other CRM records.

Save your changes and check the filters and currency before exporting. Exports use the saved report.

## 11. Example: total invoice amounts by status

1. Create a **Summary** report with **Invoice** as the primary module.
2. Name it **Invoices by status** and check the currency.
3. Keep columns such as Invoice No, Organization Name, Status, and Grand Total.
4. On **Calculations**, enable **Sum** for Grand Total.
5. On **Grouping**, select **Status**.
6. On **Charts**, select a Bar chart and **Grand Total (Sum)** for the Y axis.
7. Add date filters if you only need a specific period.
8. Configure sharing, review the preview, and save the report.

The result is a table grouped by status and a chart showing the total amount for each group. To compare invoice counts instead of amounts, enable **Count records** and select it for the Y axis.

## 12. Troubleshooting

| Situation | What to check |
| --- | --- |
| **The Y-axis selector is grey and does not respond.** | Enable at least one calculation on the Calculations tab. |
| **A field is missing from Calculations.** | Add it to Columns. Sum, Avg, Min, and Max are available for numeric fields. |
| **The X axis is empty.** | Select a field on the Grouping tab. |
| **The chart has no data.** | Check grouping, the selected Y-axis calculation, and whether the filters return records. |
| **Grouping and Charts tabs are missing.** | These tabs are available for Summary reports. |
| **Save is disabled.** | Review the marked tabs and complete the missing settings. |
| **Fewer records or columns appear than expected.** | Check the filters, primary module, field visibility, and record-sharing permissions for the current user. For Inventory Items reports, only items of documents you may view are shown, and items of deleted documents are left out. |
| **Amounts differ from expectations.** | Check the currency, grouping by original currency, selected field, and filters. |
| **A colleague cannot see the report.** | Check report sharing and their CRM permissions. |

**Before sharing a report:** check its name, primary module, columns, filters, calculations, currency, and sharing recipients. For a Summary report, also check grouping and both chart axes.

## Automatic report distribution

An administrator opens a report for editing and selects the **Report distribution** tab. Select users, groups or roles as recipients, choose a table in the email and/or PDF and XLSX attachments, and use the report’s normal **Save** button. PDF includes the report chart. XLSX contains the report table; the email body contains a table without a chart.

Distribution settings use the standard edit layout: labels sit beside their controls on wide screens, and each delivery option has its own checkbox field.

Distribution settings are saved as part of the report's normal Save operation. Invalid recipients, schedules or email content prevent the report from being saved. Saving other report fields without distribution settings leaves the existing plan unchanged.

Set **Subject** to customize the email subject (up to 255 characters); leave it empty to use the report name. **Email Content** is optional plain text, with line breaks preserved. It appears before the report table, or as the message accompanying attachments when the email table is disabled. Text and `$tokens$` are sent literally. The saved subject and message are used for scheduled distribution; changes apply to newly queued distributions.

Each internal recipient gets a separately generated report with their own current module, field and record permissions. Share the report definition with recipients first. A recipient without access to the report or its primary module receives nothing; the history shows a skipped delivery. External addresses require an explicitly selected active user under **Permissions for external addresses**: those addresses receive the report generated with that user's access.

Enable **Scheduled sending enabled**, choose Daily, Weekly or Monthly, enter the local time. Each save automatically stores the time zone from the profile of the user saving the plan. There is no separate time-zone field; existing plans retain their stored zone until they are saved again. Weekly plans use the selected weekday; monthly plans use the selected day or the last day of a shorter month. After saving, open the report detail and choose **More → Delivery history** to see the next run. Saving resets the next planned occurrence; missed schedules are caught up once when cron resumes. Actual delivery happens on the next Core cron run, normally within 15 minutes. A missing spring-forward time moves forward; the repeated autumn time is used only once per date.

**Save attachments to Documents** archives the generated PDF/XLSX files, owned by the recipient or external execution user. Archived snapshots follow the CRM's Documents sharing rules; review those rules before archiving sensitive reports. Later changes to source records or permissions do not rewrite previously sent emails or saved snapshots.

Report distribution is configured through the report schedule. There is no Reporting action in Settings → Workflows; previously saved Reporting workflow tasks no longer send reports.

In the report detail, **More → Delivery history** opens a modal showing the next scheduled run and the last 100 request/recipient rows with time, source, status, result and a link to the saved email. Pending means waiting for the worker. Error means the email module reported a failure. Interrupted means processing stopped during preparation or sending: inspect the saved email before deciding whether to trigger another distribution. Sending is never automatically repeated after an uncertain SMTP result. Turning off a plan stops future scheduled requests, while requests already queued remain queued. Deactivating the administrator who saved the configuration cancels pending distributions.

The next scheduled run appears as a summary field above a table styled like report results. Open the information icon beside the modal's close button for guidance on interrupted sending.

The Source column distinguishes manually triggered sending from scheduled sending, using your CRM language.

## Defalto AI Connector

The Defalto AI Connector can find the reports you are allowed to view and show their results in the chat. It uses the report's own filters and your permissions, and returns at most 200 rows; open the report in the CRM for the complete result.
