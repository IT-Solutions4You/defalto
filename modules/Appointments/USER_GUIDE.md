<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Appointments

Administrators can select Appointments in Installer > Requirements to check that the FullCalendar library directory is present. A missing library is shown in red; this diagnostic check does not install packages or change calendar records.

Appointments provides the CRM calendar and supports creating calendar records automatically from workflows.

If Appointments is your default landing page, signing in opens the calendar when your Default Calendar View is My Calendar, Shared Calendar or Team Calendar. List opens the activity list. The default module menu link follows the same preference; explicitly opening the activity list remains available.

The calendar shows the Teams tab and team selector only when at least one team is available to you. Administrators and users with profile-wide View All or Edit All permission can select all accessible groups, including groups they do not belong to. Other users can select only groups they belong to. When no teams are available, use My Calendar or Shared Calendar.

Open Teams to show all available teams initially. Use the individual team checkboxes to show one or several teams, or the Teams checkbox above the list to select or clear all teams. The calendar combines each selected team's appointments and its members' appointments without repeating shared members. The Teams checkbox is checked when every team is selected and shows a partial selection otherwise. Clearing all teams empties the calendar; clicking the Teams tab again with no selection selects all teams. Reopening the calendar restores the available teams from your saved selection and includes their current members. If none of those teams are available, the calendar selects all available teams. If there are no teams, it opens My Calendar.

Choose **Shared Calendar** as **Default Calendar View** in your calendar preferences to open the Shared tab with all accessible users and groups if you are an administrator or have profile-wide View All or Edit All permission. People appear first, followed by groups, with each section sorted by name in the application's default language. Otherwise, Shared selects users from your role and subordinate roles. The Shared button uses the same selection, and reopening Shared includes users and groups that became available since your last visit. Choose **Team Calendar** to open the Teams tab with the first available team. Saved calendar selections take priority during the session. If no teams are available, My Calendar is shown instead.

Use **Filter** under **Shared** to select people or groups. Selecting a group shows appointments assigned to that group, even when other groups have similar names. Choose **Users by Group** to see appointments assigned to members, including people in nested groups, roles and subordinate roles. When you reopen Calendar during the session, the custom filter is restored under Shared. **My Calendar** shows appointments assigned to you and appointments you are invited to, subject to your viewing permissions. If your session still holds a selection saved by name before the upgrade, Calendar opens your default view.

When you change the selected owners, the calendar confirms when the selection has been saved. If you refresh the same browser tab during saving, the calendar retries the selection.

Click a person or group in the calendar sidebar to hide that owner's events. The row becomes faded and its name is crossed out; click again to restore the events allowed by the other active calendar filters. This display choice stays active while changing dates or calendar views and resets when you reload the page. With multiple owners selected, use the × button to remove an owner and keep the remaining owners as a custom filter. Users without a photo show initials matching their event avatars, and groups show a group icon.

Calendar events show their owner at the right edge in month, week, day and list views. Hover over the avatar to see the owner's name. Users with a profile photo show that photo; otherwise initials from the first two words of their name are shown (the first two characters for a single-word name), with a user icon when initials are unavailable. Group owners show a group icon. Avatars use a neutral white background to keep category colors clear.

Week and day views place the activity icon, start and end time and owner on the first line, with the subject below across the full width. Month events use a compact single line. Very short or narrow events may clip their contents; open the event to see its full details.

The calendar sidebar and appointment form offer the categories available to your role, including when you are an administrator. The calendar shows appointments in the categories you select. Existing appointments in categories unavailable to your role are hidden from the calendar. When you edit an existing appointment with an unavailable category, leave **Type** at **Select an Option** to keep its saved category or choose an available category to replace it.

Administrators can change a category's color directly in the calendar sidebar. Hover over the category and click the palette icon to open the same color editor used in Settings > Picklist Editor. Select a color and save; the calendar reloads to show the new color for the category and its appointments. The category name and filter selection are not changed by opening the editor. Colors are shared with Picklist Editor and apply to all users. Other users cannot edit category colors.

The Appointments record Summary displays the available standard widgets, such as key fields, related documents, comments, or related appointments according to the installed relations and the current user's permissions.

Open an appointment's Documents related list and use **File Upload** to upload a new document or **Select Document** to link an existing document. Linked documents also appear in the Summary Documents widget between Key Fields and Comments, according to your permissions. Installing or updating Appointments enables this relation; repeated updates keep a single Documents related list and widget. Existing Emails and Comments remain available.

When creating an appointment, use **Attachments** in the full or quick form to drag in files or select them from your computer. You can add files in several batches and remove individual files before saving. The form shows the limit for each file. Attachments are available when Documents is active and you have permission to create documents. Each uploaded file appears in the appointment’s Documents list. For recurring appointments, the files are linked to the first appointment in the series.

New and updated invitations include the calendar (.ics) file and the appointment’s linked files stored in the CRM. If those files together exceed the system upload limit, the email lists their names so recipients with access can find them on the appointment in the CRM. Cancellation emails include only the calendar file.

To add files after creation, use the appointment’s **Documents** list. Linking a document does not send an email by itself. The file is included the next time an updated invitation is sent.

Email reminders are sent according to the appointment time regardless of the server's configured time zone.

Appointments can be rescheduled from the calendar by dragging them to another date or time or by resizing their duration. The selected calendar date and time are preserved around midnight and across time zones. These changes are saved only when the current user has permission to edit the selected appointment; otherwise, the calendar restores the original schedule.

When creating an appointment in the full form or quick-create form, the suggested start time uses the current user's local time. The suggested end time adds the user's configured call duration.

All-day appointments remain on the selected calendar date for every user, regardless of the user's time zone. A one-day appointment is shown as one day in the calendar and keeps the same date when viewed or edited from another time zone.

When you clear **All Day**, the appointment starts on the selected date at your **Day Starts At** time. The end uses your default call duration for a call or your default duration for other events. If you then move the start, the end moves by the same amount so the current duration is preserved.

Calendar popovers and event refreshes show record information only when the current user can view that record. Administrators can delete default calendar event types. Removing a custom event type removes it from the current user's calendar without affecting other users who use the same type.

Monthly repetitions stay in the selected calendar month. If the selected date does not exist in a shorter month, the appointment is placed on that month's last day. Rules such as the last Friday of the month also remain within that month in every time zone.

Weekly repetitions stay on the selected weekdays and at the selected local time when daylight-saving time begins or ends. Monthly repetitions also retain the selected local time across these changes. Existing saved occurrences are not automatically corrected.

## Create Calendar Record workflow action

Configure the subject, description, status, type, owner, start and end values, and all-day behavior in the workflow task. Click Subject or Description to open the value window, where you can enter text and insert variables from the workflow's source record.

Use **Add field** under Additional fields to map optional standard fields or custom Appointments fields. Each destination field can receive fixed text, source-record variables, a single source field, or a workflow expression. Open the mapped value window and use its Variables selector while editing raw text. For controls such as picklists, use the pencil button to open this window. You can combine text and multiple variables in one mapping. The same destination field can be mapped only once.

Text values can contain source-field variables. The value window inserts PDFMaker-style `$field$` variables, so a subject such as `$firstname$ $lastname$` is filled when the workflow creates the appointment. Existing `$field` values remain supported. Related-record variables available in the workflow editor can be used as well.

Required custom fields continue to appear directly in the task form. If an administrator later removes or disables a mapped field, the workflow skips that obsolete mapping instead of writing to an unavailable field.

## CRM links

Email reminders link directly to the appointment without an extra slash in the CRM address.

## Activity type and status labels

Activity types and statuses use the same translated labels in the calendar, activity records and user calendar preferences. Slovak and Czech interfaces show **Telefonát** for calls. Changing the interface language changes the labels without changing saved activity types or statuses.

## Invitations and attendance

Choose a group in Assigned To to add that group to Invite Users and fill an empty Subject with its name. Replacing the assigned group replaces only the group automatically added during this edit; manually selected people remain. A new group-owned appointment created without invitees also invites its members automatically.

The assigned individual user is always invited and marked as attending. That organizer receives a calendar attachment without response buttons. For a group-owned appointment, the invitation identifies the appointment creator as organizer and shows the group alongside their name.

With private sharing, invitees can view a saved appointment in My Calendar and in the appointment list. It also appears in Shared Calendar when its owner is included in the filter. An invitation grants read access. Saving an older appointment refreshes its invitation sharing.

Use the Sharing tab to give someone access independently of an invitation. Saving the appointment keeps those grants. If you remove a person who has both kinds of access, the separate Sharing grant keeps their access. For older appointments where a removed invitee also had a legacy read grant, check the Sharing tab and add the grant again if they still need access.

Invitees can choose Attending, Maybe or Not attending in the appointment detail or calendar preview. The list shows each response and totals, including people awaiting a response. These answers remain when the appointment is edited.

Email invitations use each recipient's language and time zone. Click Yes, No or Maybe, then confirm on the page that opens. Opening a link alone does not save an answer. You can answer without signing in; keep your personal invitation link private. Removed invitees and deleted appointments no longer accept responses.

Choose Propose another time in the CRM or email to enter up to 1000 characters. Your text appears as your own comment on the appointment, without an added prefix. Your attendance stays unchanged. The organizer reviews the proposal and changes the time manually.

Saving a description change does not resend invitations. Changing the subject, start, end, all-day setting or location sends an updated invitation. Newly added people receive an invitation; removed people receive a cancellation. Old invitations are not resent merely because this feature has been installed. Recurring appointments send invitations for each occurrence.

The calendar attachment lets recipients add the event to their calendar. Use the buttons in the email or CRM to record attendance in CRM; replies made in an external calendar are not imported.
