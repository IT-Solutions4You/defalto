<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# User management

See [Login History](../Settings/LoginHistory/USER_GUIDE.md) for recorded sign-ins and sign-outs, and [My Tags](../Settings/Tags/USER_GUIDE.md) for managing your personal tags.

Administrators create and maintain CRM users in Settings, under Users: names, contact details, role, profile, language, time zone, currency, calendar preferences, signature and account status. Changes to role, profile, status and preferences take effect through the normal access and privilege flows.

## Calendar preferences

Administrators can open **Settings → Users**, select another active user, and choose **More → Calendar Settings**. Both the detail and edit headings show that user's display name. The displayed preferences and default activity durations belong to the selected user, so saving does not replace them with the administrator's preferences. Regular users can access only their own calendar settings.

In **My Preferences → Calendar Settings**, choose **Default Calendar View**: **List** opens the activity list, **My Calendar** opens your calendar, **Shared Calendar** opens the Shared tab with users from your role and subordinate roles, and **Team Calendar** opens the Teams tab with the first available team. The preference applies to the Calendar menu and to signing in when Calendar is your landing page. A saved calendar selection takes priority when reopening the calendar during the session. Users without available teams see My Calendar. This preference does not grant access to additional teams or records.

The Shared Calendar and Team Calendar choices become available on existing installations after the Users module is updated. Default Calendar View supports only the four standard choices; installing or updating Users restores this fixed list and removes any custom choices from the selection. Saved user preferences are not rewritten.

New users default to a reminder interval of **15 Minutes** and a start hour of **07:00**. Choose another available reminder interval in the user's calendar preferences when needed. Existing saved preferences are retained.

If your saved reminder interval is no longer offered for new selections, it remains selected in your calendar settings. Saving another preference keeps that interval until you explicitly choose a different one.

## First login

New users open the welcome guides on their first login when the Tour module is active. If an administrator disables Tour in Module Manager, users go directly to their configured landing page, or Home when that page is unavailable. A page requested before login still takes priority.

## Editing a user from the list

The user list shows the same circular avatars as the user selectors in Projects: a profile photo when available, otherwise initials from the user's display name.

Administrators can choose **View** or **Edit** under the **Calendar** heading in an active user's **⋮** row menu to view or edit that user's calendar preferences directly, including their own account. Menu actions have gray icons; profile actions appear under **User**, with a divider before **Calendar**. Calendar shortcuts are not shown for inactive users.

In **Settings → Users**, open the **⋮** menu beside an active user and choose **Edit** to open that user's edit form when editing is permitted. The Edit link also supports opening the form in a new browser tab.

The menu follows the user's account status in every interface language. Active users have editing and password actions, subject to permissions. Inactive users have restoration and deletion actions when permitted.

## Changing the CRM owner

Administrators can open **Settings → Users → Settings → Change CRM owner** to choose another active administrator as the CRM owner. This changes the CRM owner designation, not the assigned owner of customer records. If no other active administrator is available, the dialog explains why and offers only Close. When a recipient is available, select the administrator and save to confirm the change.

## Who can change what

- Regular users can update their own personal details and preferences.
- Only administrators can change a user's login name, administrator status, role, profile or account status.
- Passwords and access keys are managed by their dedicated security controls.
- The system's base currency can be selected only by the first administrator during the initial CRM setup. After initial setup, use the administrator currency settings for supported currency management.

## Record access

Record access follows the user's profile, role hierarchy, ownership, group membership and sharing rules. Opening a record directly by its URL does not bypass private sharing restrictions.

When access data is repaired by a system update, the privileges and sharing data of all active users are rebuilt automatically. Administrators do not need to resave users.

## Signature

Use the signature editor to format email signatures. The signature is appended to outgoing emails and can be used in workflow email content.

# Restricted record actions

Actions restricted on a single record (editing, deleting and others, usually set by a workflow) apply to every user, administrators included. Administrators can remove a restriction in the **Restricted actions** box of the record.

## Number separators

New users follow the installation's currency-format configuration. Without a configured override, amounts use a decimal comma, a space between groups of thousands and the currency symbol after the amount, for example **1 234,56 €**. The new-user form and saving a user without supplied currency preferences use the same defaults. Administrators can choose different values before saving; existing users keep their saved preferences.

In the user's currency preferences, choose the decimal and digit grouping separators. The **Space** choice uses the current interface language in full editing and quick editing. After saving, the detail view displays its translated name, including for previously saved non-breaking spaces. Other separator symbols keep their usual display.

## CRM links

Password recovery forms, company logos and profile images work whether the CRM address ends with a slash or not.

## Activity type and status labels

Activity types and statuses use the same translated labels in the calendar, activity records and user calendar preferences. Slovak and Czech interfaces show **Telefonát** for calls. Changing the interface language changes the labels without changing saved activity types or statuses.
