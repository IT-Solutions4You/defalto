<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Appointments changelog

## 1.6 - 2026-12-14

- Add multiple files when creating an appointment from the full or quick form. The files are saved in Documents and sent with the invitation when they fit the system size limit.
- Updated invitations include the appointment’s internal documents. If they exceed the combined limit, the email lists the files available in the CRM.
- Saving an appointment keeps users added through the Sharing tab. Removing an invitee revokes the access granted by the invitation.
- Invitees can view private appointments in the calendar and appointment list after the appointment is saved.
- Turning off All Day starts the appointment at your configured Day Starts At time and applies your default duration for its type.
- The calendar keeps your latest owner filter if you refresh while it is being saved and opens with the correct tab highlighted.
- Reopening Shared shows newly available users and groups. Teams refreshes the members of selected teams, and falls back to all available teams if none of the saved teams are available.
- Removing a person or group from the sidebar keeps the remaining owners as a custom filter when you reopen the calendar.
- The calendar sidebar and appointment form offer only the categories available to your role. Editing an existing appointment preserves its current category until you choose another one.
- Calendar filters show only the selected people or groups, even when their names are similar or identical. The sidebar can hide each owner's events separately.
- The Users by Group filter includes people from nested groups, roles and subordinate roles. My Calendar shows appointments you own and those you are invited to.
- After upgrading, old calendar selections saved by name fall back to your default view.
- Reopening Calendar restores a custom group filter under Shared, including groups that are unavailable in Teams.

- Shared Calendar now selects all accessible users and groups for administrators and profiles with View All or Edit All, with people first and each section sorted by name. Teams includes accessible groups even without membership. Shared selections also recognize names containing encoded accents.
- Click a person or group in the calendar sidebar to hide or restore their events until page reload. Hidden owners are faded and crossed out; users without photos show initials and groups show a group icon.

- Signing in with Appointments as the landing page or opening Calendar from the menu now follows My Calendar, Shared Calendar and Team Calendar preferences; List still opens the activity list.

- Keep the default event details when the standard Invitation template contains only its placeholder, even when formatted as HTML.

- Invitation emails and their confirmation page are easier to read on phones, with clearer event details and response buttons.

- Invite an assigned group automatically, including from quick create, while retaining individually selected invitees.
- Track each invitee's attendance in the appointment and calendar preview, and respond without signing in through an email confirmation page.
- Send invitations only to new invitees, send updates for changes to subject, times, all-day setting or location, and send cancellations to removed invitees. Existing responses are retained.
- Propose another time from the CRM or invitation email; the proposal appears as the invitee's own comment without changing attendance.
- Invitation emails use the recipient's language and time zone and include calendar attachments and CRM response buttons. The assigned user is always confirmed as organizer; group invitations identify the creator as organizer.


- Shared Calendar initially selects all accessible users and groups with global view/edit permission, or users from your role and subordinate roles otherwise; Team Calendar selects the first available team. Saved calendar selections take priority, and users without teams fall back to My Calendar.
- The Teams tab lets you show several teams or all teams together, without repeating shared members. Clearing all teams empties the calendar until a team is selected again.
- The calendar hides the Teams tab and team selector when no teams are available to the current user, preventing a previous shared selection from appearing as a team calendar.
- Appointments now include a Documents related list for uploading or selecting attachments, and a Documents widget between key fields and comments in Summary.
- Calendar events show the owner's photo, initials or group icon with their name on hover in month, week, day and list views.
- Week and day events show the activity icon, time range and owner on the first line, with the subject below. Month events stay on one line.
- Administrators can change calendar category colors directly from the calendar sidebar using the picklist color editor.
- Shows whether the FullCalendar library directory is installed in Installer module requirements.

## 1.5 - 2026-12-02

- Activity types and statuses now have consistent translations across supported languages; Slovak and Czech calls are labelled Telefonát.

- Email reminder links no longer contain an extra slash after the CRM address.

## 1.4 - 2026-10-30

- New appointments now suggest start and end times in the current user's time zone.
- Weekly repetitions now keep their selected weekday and local time across daylight-saving changes.
- All-day appointments now remain on the selected date and no longer expand into adjacent days for users in other time zones.
- Monthly repetitions no longer spill into the following month when the selected date is unavailable or a time-zone boundary shifts a first/last weekday rule.
- Recurring appointments can now be saved when the form does not submit separate date and time controls, including quick-create and all-day flows.
- Dragging or resizing an appointment around midnight now saves the selected calendar date in every time zone.
- Appointment email reminders are now sent at the correct time when the database server uses a non-UTC time zone.
- Calendar popovers and event information now respect record viewing permissions.
- Default event types are protected from deletion by non-administrators, and removing a custom type no longer affects other users who use it.
- Prevents users without edit permission from rescheduling appointments in the calendar.
- Fixed saving an appointment whose subject contains a slash, for example a web address. The appointment is now saved completely, including its relation to the organization and its change history.
- Invitation e-mails are prepared only when at least one user is invited.
- Invitation calendar files (.ics) now escape special characters in the subject, description and location.
