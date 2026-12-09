<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Projects

Administrators can select Project in Installer > Requirements to check the Gantt and FullCalendar library directories. A missing library is shown in red; this diagnostic check does not install packages or change project records.

## Adding documents

If the chart cannot initialize, you can still switch to Summary, Comments or Schedule without reloading the project.

Use **File Upload** in the project's **Documents** widget to add a document. The legacy **Add Document** action is removed from the project header when the module configuration is updated, including older registrations. Other project actions remain available.

## Schedule

The project selector in the standalone schedule has extra width so longer project names are easier to read. It shrinks to fit the available space on smaller screens. Schedule filters have a single gap below the action bar in the list and below the tabs in project detail; the detail controls align with the record navigation.
Use the left and right arrows to move between months. Hovering over an arrow shows its meaning. Open the calendar between the arrows to choose a month or select Today to return to the current month.

Open a project and select the **Schedule** tab. The tab stays inside the project detail and displays that project's tasks, with spacing above the controls below the tabs and no repeated heading. The existing More-menu shortcut is also available in the project detail. Both schedule views start with the controls, without an extra heading. From the Projects list, select Schedule and choose a saved project list from the top-left list menu, as in the ordinary list view. The List button returns to the ordinary Projects list with the selected saved list. Project paging is on the right and uses the usual project page size; worker and status filters apply within that page.

The schedule reads existing project tasks: their assignee, Start Date and End Date. Users and groups appear only when they have a task in the displayed period matching the current filters. Project detail shows the full planned period and any tasks outside it. Empty time before the first task and after the last task remains visible. Green and purple vertical boundaries mark the planned start and end. The timeline has no repeated date-range caption; project dates remain in the project header. Only task portions outside the plan have a red background. Bootstrap tooltips on tasks and project boundary markers show their details. Tasks outside the plan also explain that their dates fall outside the planned project period. The left edge of each task uses its configured status color. Task blocks in project detail show the task name and status; the shared list view shows the project name first, with the task name and status below it. Project list mode shows one month at a time, labeled once above the weeks. Green and purple markers beside task lanes show project starts and planned ends falling within that month. Hover over a marker to see which project it belongs to; task tooltips also show known project dates when outside the month. Both have daily columns and no hours. Project detail has no month controls; scroll horizontally through the full project range. In list mode, use Previous, Next and Today on the left to change months, or open the calendar icon before Today to choose a month directly. The displayed month is labeled in the timeline header. Scroll horizontally to see the rest of the month. Worker avatars show the same profile picture or initials as the assignee filter, with initials using the CRM theme primary background color. The assignee filter works like Chart: search users or groups, choose several, then Apply; use Mine for yourself or All to clear the restriction. Days are grouped into weeks above the date headers; each week is labeled with its Monday date, including the first partial week of a month. Use the adjacent Status filter, as in Chart, to show tasks in one status or choose Status: All. It combines with the assignee filter and keeps your choice when changing months or refreshing; a month without matching tasks shows an empty-state message. Today has a softly tinted background throughout its column. Inside a project tab, the project selector is omitted because the schedule already belongs to that project.

A task spans its configured start through its end date, including the last day. When only one date is filled in, the task appears on that known date. Tasks with no dates or an end before their start are omitted until corrected. Task status is shown where you may view it; completed tasks remain visible at their configured dates.

Click a task block to open its quick preview while keeping the schedule visible underneath. Ctrl/Cmd-click opens the ordinary task detail in another tab. Change dates or the assignee on that task, then refresh the schedule. The schedule itself does not create separate allocations, save work hours, calculate free capacity or change task records. The workspace remains light, and task names and date headers remain visible while scrolling.

## Task summary tooltips

In the project Summary task table, hover over a task name, priority flag, checklist counter, progress bar, assignee avatar or date range to see its details in a consistent tooltip. The task tooltip shows the full name even when it is shortened to two lines. Tooltips remain available after filtering or loading more tasks.

## Gantt view across projects

The table shows the start date and number of calendar days. The count includes the start and end day, including weekends. Point milestones show 0. Hover over the count to see the full date range in your CRM date format. Use the same Day, Week or Month selector as in the detail chart. The current period is highlighted, and weekends are shaded in the daily view. Expand a project to see task assignee initials and hover over a task bar to see its status and progress where available.

Open **Gantt View** from the project list actions. Select a saved project list to use its conditions, for example active projects or projects from a recent period. Create or edit these lists in the ordinary project list screen. The Mine and Shared List sections appear only when they contain lists you can access. The diagram respects your access to projects, tasks, milestones and their fields.

The number of projects per page follows the standard record-list setting. Use Previous/Next to browse. Only the selected project page and its related chart records are loaded. Expand a project to see its milestones and tasks. Choose Day, Week or Month to change the timeline scale. List selection and paging update the diagram without reloading the page.

A blue vertical line marks today in your CRM time zone. The timeline includes today and brings it into view when a project page loads. The line follows the selected Day, Week or Month scale and remains available after changing pages or lists.

Use the table button at the start of the toolbar to hide or show the left record table, just as in an individual project's chart. Hiding it gives the timeline more room; records remain available through their bars and Quick Preview. The table visibility stays the same when switching pages, lists or timeline scales in this screen. The button is disabled when there is no chart to show.

A yellow warning triangle beside a project name and on its bar indicates a missing start date, end date or both. Invalid project dates, including an end before the start, show a red warning triangle and a red outline around the project bar. The warning icon stays before the project name on the same line; long names are shortened to fit. Hover over the icon or bar to see the date warning. This warning uses the stored project fields, so it remains visible even when the diagram displays dates derived from tasks, milestones or today. Dates you do not have permission to view are not included in the warning.

The view uses the same content panel, spacing and paging buttons as the project list. Choose the saved list beside Projects in the top bar, just as in the ordinary list. Its dropdown offers a search field and your own/shared lists. Search, Assigned To, Status, period, table and help appear in the same order as in the detail chart. Paging is on the right. The filters narrow the loaded page. Projects and milestones start collapsed on each page. Expand a project to see its matching milestones and tasks, then expand a milestone to see its tasks. Filters keep your manual expansion while you stay on the page. Assigned To can match a project manager or a task or milestone assignee. The selected filters and period carry over when switching pages or lists. Open the help menu for guidance.

The top action bar offers Add Project, Import, List View and More according to your permissions. List View returns to the last successfully selected project list; the ordinary list retains its Gantt View button. The range between Previous and Next shows the loaded projects. Click it to reveal the total and open the page picker. Enter a page number and choose GO or press Enter. Invalid page numbers leave the diagram unchanged. Changing the saved list returns to its first page.

Click a record name or its bar to open the standard Quick Preview for the project, task or milestone without leaving Gantt. This also works for one-day and unscheduled bars when the left table is hidden. Tree arrows still expand or collapse records, and warning icons retain their date explanations. Ctrl/Cmd-click a name to open its full detail separately; project links open the Chart tab. Deleting a record through the standard preview refreshes the current Gantt page. The combined diagram is read-only. Use the existing record/detail chart to edit dates or dependencies. When both project dates are absent, its Start Date and End Date dynamically show today in your time zone and its project bar lasts one day, even if its children have dates. The children retain their own displayed dates. When a project has an end date but lacks a start, its display range still comes from visible dated tasks, then milestones; with neither, it uses the available project date for one day. The displayed today is recalculated when the diagram loads and is never saved to the record.

Unscheduled projects and tasks appear directly in the diagram with muted dashed bars and an Unscheduled label. Expand the project or milestone to see its tasks. Tasks without usable dates appear for one day at the displayed project start. The separate Unscheduled panel is removed from this combined view. These display dates do not fill or change stored dates. List View returns to the selected project list.

The record header shows Progress as a compact bar matching the task widget. Hover over or focus it to see the percentage. Zero shows an empty track; an unset value stays blank. Use the pencil when available to edit the percentage; the bar refreshes after saving.

Projects keep project details together with their tasks, milestones and related records. Use the Tasks list to manage work and assignees, and Milestones to record important project dates. Task statuses describe the current stage of work.

## Calculated project progress

The optional **Calculate project progress** workflow in Project Tasks updates the project's Progress after a task is saved, moved to another project, deleted or restored. Moving a task recalculates both projects. The result includes all tasks of the project, even tasks hidden from the person saving the record.

Progress is a weighted average: each task's progress is multiplied by its planned hours, then the total is divided by the total planned hours. The final result is rounded to a whole percentage. A completed 80-hour task and an unstarted 8-hour task give 91%. Completed statuses count as 100%; excluded statuses, initially Canceled, do not contribute. Other statuses use the task's Progress, with an empty value counting as zero. A project without included tasks has 0% progress.

Task Progress also uses whole percentages from 0 to 100. The task table, chart and project calculation use the same whole percentages.

When planned hours are missing or zero, the weight uses the inclusive number of calendar days between task start and end, multiplied by Hours per calendar day (initially 8). Without a valid complete date range it uses the fallback hours (initially 8). Actual worked hours do not change the weight. Adding work or changing estimates can reduce the calculated percentage.

Project Progress remains editable and accepts whole percentages from 0 to 100. Progress is stored as a whole number. The next qualifying task operation can overwrite a manual value. Disable the workflow or its action in **Settings → Workflows → Project Tasks** to keep managing progress manually; disabling leaves the last value unchanged. Existing projects are not recalculated in bulk during installation or update.

## Automatic completion

The Project Tasks workflow **Complete project when all tasks are completed** sets the project Status to the result selected in its action settings after a task save when every non-deleted task has one of the configured completed statuses. At least one task and one completed status are required. New actions default to Completed and Canceled for tasks and Completed for the project; previously saved selections remain unchanged. Unselected task statuses prevent completion regardless of Progress, including tasks hidden by permissions or filters. Moving a task checks both projects.

When a task falls outside the selected statuses, the workflow leaves the project Status unchanged. It does not change dates or update Progress. It does not run on task deletion or complete existing projects in bulk. Administrators can disable its workflow or action in **Settings → Workflows → Project Tasks** independently of the progress calculation.

## Summary task table

The task table uses the same header background, header text color and row hover background as the standard record lists. The smaller left inset gives task names more room.

Task names take at most two lines. Longer names end with an ellipsis; hover over a name to read its full text. Priority flags and checklist counts remain beside the name. Click the name to open the task preview.

Status tabs and the Filter button stay on one line in both the project summary and its Quick Preview. When the row is wider than the widget, scroll it horizontally to reach the remaining statuses and Filter. The filter menu opens outside the scrolling row.

Tasks with checklist items show completed/total beside their name, for example **3/4**. The counter combines Checklist fields you can view and is hidden when they have no items. Refresh the task table to see saved checklist changes. Checklist completion remains independent of task Progress and Status.

In All, the task Status column appears before Progress.

The table uses the same records-per-page limit as standard lists. Only the requested batch is loaded into the table. Select Show more to fetch the next batch from the server without leaving the project. The button disappears when all matching tasks are shown. Switching status tabs or changing filters starts again with one batch; tab counts always include every matching task.

The separate Key Metrics widget is no longer displayed. Project Progress remains in the record header. An **Overdue** tab appears beside the task status tabs only when the project has overdue tasks you can view. Select it to see overdue tasks across statuses, including each task's Status. Counts include all matching tasks, not just the loaded page. Other filters also apply; the tab can show zero matches while those filters are active. A task is overdue when its end date is before today in your time zone and its status is not configured as closed. Tasks due today, without a valid end date or in a closed status are excluded. If the last overdue task disappears, the tab is removed; an active Overdue view returns to All on refresh.

Use Filter beside the status tabs to choose statuses, assignees, milestones (including No milestone), priorities or a date range. Select several values within a category to include any of them; different categories must all match. The selected status tab also applies. Changing a filter or status requests the first matching batch from the server and updates the tab counts for all matches. Done closes the menu. Active choices appear as removable chips; Clear filters removes them together. A tab with no matching tasks shows an empty result message.

Date filters include tasks whose start/end period overlaps the chosen dates, including both boundary days. With only one task date, that date is used; tasks without dates are excluded while a date filter is active. Use the standard CRM calendar beside each date field, or type a date in your selected date format. Invalid dates and an end date before the start date are marked for correction. The calendar offers the usual Today and Clear actions. Filters are remembered separately for each user and project in this browser and survive widget refreshes. Only values you may view are offered.

Select a status tab above the task table to show its tasks, or All to show every visible task. Open is the default tab. If there are no open tasks, In Progress opens; if neither status has tasks, All opens. All includes a Status column with a colored dot. Other status tabs hide this column. Each status tab shows a colored dot and the task count; the active status is marked by a thin underline. Your selected status is remembered separately for each user and project in the same browser after refreshing or reopening the project. If that status has no tasks left, the default selection applies. Use arrow keys, Home or End to switch tabs from the keyboard.

Date ranges hide repeated months and years to save space, using your selected date format. A one-day range shows one date. Both years remain visible when the range crosses a year boundary. Hover over a range to see both full dates.

The task widget follows the active Defalto theme, with the same header, action buttons and compact table styling as other application widgets.

High priority appears as a solid red flag after the task name, and Low as a gray outline flag. Normal priority leaves the full space available for the name. Hover over a flag to see the priority name.

The Summary tab shows all project tasks you may view in the standard side-column widget, organized into status tabs above the table. Select a tab to view tasks in that status. Configured closed statuses appear last, with muted, crossed-out task names. The widget header shows creation actions. Task counts appear in the status tabs. Hidden fields and records are excluded from the display.

On narrow screens, scroll the table horizontally to see every column. Columns show the task name, progress bar, linked milestone, assignee avatar and start/end dates. The assignee is shown only as initials in an avatar; hover over it to see the full name. This leaves more room for task names. Task progress uses a 56px bar in a 110px column; hover over the bar to see its percentage in a tooltip. Unset progress is shown as —. Project progress is available in Key Metrics; the task progress column contains only its bar. The task-name column heading is blank. Open tasks past their deadline show red dates and a calendar-day overdue count in your time zone. Empty values are identified without inventing dates, owners or milestones. Task names use the normal dark text color and remain clickable links. Select a task or milestone name to open its record quick preview over the project. Closing the preview returns to the same project view.

Use the menu at the far right of a task row to change its status when you have permission. Locked fields and denied status choices remain unavailable. A successful save refreshes the groups and counts without leaving the project. Change task progress in the task form.

Add Project Milestone and Add Project Task appear in the header according to module availability, creation permission and the supported relation actions. They open the standard Quick Create form with the current project preselected, and refresh the task widget after saving. If Quick Create is unavailable, the normal full form opens. Task creation is available only in the header; there is no duplicate footer button. The separate milestone summary widget and former status/progress filter dropdowns are replaced by this grouped overview; milestones remain available through their related tab and task links.

## Chart

Open a project and select **Chart** to see its scheduled tasks and milestones on a shared timeline. The left table shows the task or milestone name, start date and number of calendar days. Task assignees appear as initials beside their task name, with the full name on hover. Task colors follow the task status colors configured in CRM; milestones appear as ranges, or deadline diamonds when no task start is available.

The project row shows its planned date range. Expand or collapse the tree to see milestones and their linked tasks; tasks without a visible dated milestone appear directly under the project. The list icon hides or shows the task table. Today has a blue marker and a highlighted column; weekly and monthly scales highlight the period containing today.

Names in the left table are vertically centered. Status colors and completion fill appear on the timeline; numeric percentages remain in tooltips, without a second line beneath names in the table.

Refreshing the chart keeps one set of controls and actions active. Repeated clicks while a task edit window is loading do not open additional windows.

After moving a task or milestone, the chart refreshes in place and retains your view. If refreshed data cannot be loaded, the existing chart stays visible and an error is shown.

After each refresh you can continue moving the same task or other records without reopening the page.

The chart remembers filters, table visibility, selection and scroll position separately for each project. Fresh openings choose daily columns for projects up to 30 calendar days, weekly columns for 31–56 days, and years/months for longer projects. In-place refreshes retain the working scale. On the first opening it shows today when today falls within the project period, otherwise the project start. The filled portion of a task bar represents its recorded completion percentage. Completed tasks are not marked overdue; administrators can configure which task statuses mean completed or closed.

Choose **Day**, **Week** or **Month** to change the scale. Tasks missing either date appear as one calendar day at the project start when that date is available; milestones without their own deadline use the project end. Start and end dates are inclusive, so a task starting and ending on the same day lasts one day.

Tasks missing one or both dates appear on the timeline at the project start with a duration of one calendar day. This display default does not write dates merely by opening the chart. Moving or resizing the task saves its new dates through normal CRM validation. The default start also participates in the linked milestone range. Complete valid task dates stay unchanged. Invalid reversed ranges, or missing dates when the project start is unavailable, remain available for correction in Unscheduled. Read-only tasks keep their normal access restrictions.

An empty chart explains how to start planning. When no tasks or dated milestones are available, users allowed to create project tasks can select **Add Project Task**; the new task is linked to the current project.

Double-click an editable task, the project row or a milestone to open the same standard CRM edit overlay; selecting the row and pressing Enter also works. Save updates the chart without leaving it, while Cancel keeps the existing chart. Read-only records open their details. Project dates can be edited in the project form; the project bar cannot be dragged. Milestone diamonds can be dragged when you can edit their dates, without moving linked tasks. A milestone deadline cannot be moved before any linked task date, including tasks hidden by filters.

Drag a task to move its dates, or drag its edge to change its duration. Changes are saved to the related project task. Editing requires permission to edit the task and its date fields.

A task linked to a dated milestone cannot be saved with dates after that milestone deadline. The same day is allowed. Rejected chart moves restore the previous dates and explain the restriction; the rule also applies in the task edit form.

Task dates must also stay within the project's start and planned end dates. The task edit form rechecks dates after changing the project or milestone. A milestone from another project cannot be assigned. These checks also apply to dragging; the chart does not adjust project or milestone dates to accommodate an invalid task range.

Select **Print** to open the chart in a separate read-only page, then use its **Print** button. The printed chart includes scheduled tasks, milestones and the Unscheduled panel available to you. For changes to assignees, statuses or milestone dates, use the corresponding task or milestone record.

## Filters and saving

Search by task or milestone name, or filter by assignee and task status. The filters apply together to the left table, timeline and Unscheduled panel. Milestones remain as context for their matching tasks. The print link carries the current period and filters into the print view, which includes the project name and generation date. Clear a filter to show all matching records again.

Select a task and press Enter to open it, or double-click it. Use the edit overlay to change dates without dragging. Saving does not check for concurrent changes by other users.

Moving a task preserves its calendar duration. Resizing an edge changes only that boundary, with a minimum of one day. A task cannot be dragged again while its save is pending. Failed saves restore its original dates and display the error. After a successful save, the Chart tab reloads the dates, statuses and colors stored in CRM while retaining your filters.

A warning symbol and dashed outline identify tasks outside the project's planned start/target-end range. This is an alert for review: neither the project's dates nor milestone dates are changed automatically.

## Dependencies

After the system database update installs dependency storage, users with permission to edit the project and both records can connect tasks to tasks or milestones to milestones using Finish → Start. The successor should begin after the predecessor's final calendar day. Links remain stored when you close and reopen the project.

Only **Finish → Start** links are supported. A task or milestone cannot link to itself, the same directed link cannot be added twice, and circular chains are rejected. Double-click a link and confirm to remove it. Dependencies do not move dates automatically. When timing violates a dependency, the successor and its link show a warning. Links to tasks you cannot view are not displayed.

Saving or cancelling the overlay keeps the current project Chart tab open, with its filters, scroll position and selected record. Validation errors keep the form open for correction. Assignee filters use the current CRM assignees.

Task bars show completion through their fill without a numeric percentage label. The stored percentage remains editable in the task form.

The project name appears without a Project prefix in both the table and timeline. Search and filters are on the left of the chart toolbar, with scale, table and print controls on the right. On narrow screens the toolbar wraps.

Chart filter names appear inside their controls to keep the toolbar compact. Search has a placeholder, the assignee selector starts with All Users, and the status selector starts with Status: All.

The chart automatically opens at a daily, weekly or monthly scale based on the planned project duration. Both boundary days count. Without a complete valid project range it opens with years and months. Choose a different period in the scale selector. Saving an edit keeps that scale. The assignee filter supports several users or groups, name search, My, All and Apply. Filtering and printing use the same selection. The information icon in the toolbar explains task dependencies. The project name is centered in its range bar.

Milestones span from the earliest accessible linked task start to the deadline stored in the milestone record. Changing task starts recalculates the displayed start. Moving the range or its right edge changes only the deadline; its calculated start stays fixed. With no task start, a diamond marks the deadline. Existing tasks past the deadline show a warning and need correction before saving; invalid reversed ranges remain deadline diamonds until corrected.

The information menu separates milestone rules from task-link instructions. It explains the calculated start, stored deadline, task deadline limit and marker fallback.
In the chart table, the assigned person’s initials appear in a round avatar before each task name. Hover over the avatar to see the full assignee name. The tree remains expandable and task names still open the edit overlay.

The day count includes both the start and end day, so a one-day task shows 1. Weekends count as calendar days. Point milestones show 0; dated milestone ranges use the same inclusive counting. Hover over the number to see the full date range.
Task avatars have no empty expander slot in front of them; the project and milestone hierarchy remains expandable without leading indentation.

Milestones may depend on other milestones. A successor should start after the preceding milestone ends; an overlap shows a warning without automatic rescheduling. A milestone without its own date uses the planned project end for display. The date field stays empty until you set it.



Click the warning button beside the day count or on the timeline bar to open a compact, scrollable warning window. It lists every exact cause and what to change: dates, a wrong dependency, a milestone deadline, or a completed task status when appropriate. Dependency warnings name the predecessor and conflicting dates; milestone warnings identify the task past its deadline. Details appear only in this window, without banner summaries or hover warnings. The button also works with Enter or Space; closing the window returns focus to it. Warnings do not automatically change any record.

## Project checklist

Use **Checklist** to track small steps directly on a project, independently of its tasks. Add, rename, complete, reopen or remove items in the project Details or Edit screen. You can also prepare items and mark them complete before saving a new project.

The Summary checklist widget appears in the left column below Key Fields and before Documents by default. Administrators can show, hide or move it through Widget editor. When Checklist is selected as a summary or header field, it shows completed items out of the total, for example **0/0**, **3/6** or **3/3**. Changes made through the checklist update these counters immediately. Checklist completion does not change project status or progress.

## Responsibility

The **Project manager** field identifies the user or group responsible for the project. Select the responsible person or group when creating or editing a project; existing assignments and access rules stay the same.

## Related record actions

Use Add Project Task on the right, immediately before More, to open Quick Create with this project selected. The standard header action keeps the task icon and opens the same project-prefilled form as the Tasks widget. Saving refreshes the Tasks widget. The Tasks widget also offers Add Project Task and Add Project Milestone for Quick Create with the project selected. If Quick Create is unavailable for Project Tasks, the button opens the full form. More offers full forms for related records you may create, including Project Tasks, Project Milestones, Project Team and Tickets when the corresponding relation permits adding records. Available actions follow your permissions and enabled relations.

The separate Add Document header button is removed during module configuration updates, including older registrations. Add files with File Upload in the Documents widget or document drag-and-drop. Existing related documents remain available. Quotes remains an optional relation for selecting existing quotations.

The status menu beside a task opens over surrounding content so all available statuses remain visible even when the widget has only one task or the table is scrolled horizontally. Choose a permitted status to update that task.

Administrators can inspect all registered Project actions in Settings → Module Manager → Link Settings. Quick Create is in Detail → Special actions; full forms for tasks, milestones, project teams and tickets are in Detail → More. Available buttons follow active relations and permissions. The Chart tab and task-list shortcut also use registered links; navigation links remain outside the action-link settings overview. Module updates can register these defaults again.

Module setup and updates remove the old basic Add Project Task and View History buttons. The current task creation actions remain available, and project change tracking continues.

The Tasks summary widget is installed as a registered widget link. It includes the permitted task and milestone creation actions. The obsolete separate Milestones widget is removed during link registration; milestone records and their related list remain available.

In the shared Schedule, use the project dropdown to show only tasks from one project on the current list page. Clear it to show all projects on that page. The selected month and existing timeline behavior remain unchanged. Switching between List, Gantt and Schedule retains your selected saved list.

The Schedule project filter appears before Status. Use the refresh icon at the end of the toolbar to reload tasks while keeping the current filters.

Hover over or focus the status filter icon to see that it filters project task statuses and which status is currently selected.

The project filter has a project icon and searchable Select2 choices. Refresh follows the filters before pagination. Selected worker avatars keep the filter button compact.

When choosing a month from the calendar icon, confirm with Apply or Enter after completing the month and year. Typing alone leaves the picker open. Refreshing an unchanged schedule page keeps the same project selection even when projects share a creation time.
