<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Users changelog

## 1.13 - 2026-12-11

- The Users list now shows profile photos or initials in the same circular avatars as Project user selectors.
- Administrators can open another active user's Calendar Settings from the user detail's More menu.
- Administrators can open or edit calendar settings directly from an active user's row menu, including their own account, using View and Edit under the Calendar heading. Menu actions have gray icons, with separate User and Calendar headings.
- Calendar settings display and edit the selected user's preferences and default activity durations, with the user's display name in both headings.
- Saving calendar preferences now preserves an existing reminder interval even when it is no longer among the current choices.
- Calendar preferences offer List, My Calendar, Shared Calendar and Team Calendar, with translated labels. Installing or updating Users restores exactly these four choices without duplicates or changing saved preferences; custom choices are not supported.

## 1.12 - 2026-12-04

- Active-user lookups used by group creation load faster while preserving available members and assignment permissions.

- Default activity type and status now display the same translated labels as the calendar, including saved preferences.

- New-user forms and missing currency preferences now follow consistent installation defaults, including symbol placement; existing users keep their saved formats.

- Password recovery and profile image links now work with CRM addresses configured with or without a trailing slash.
- New users now default to the available 15-minute reminder interval.
- Currency separator quick editing now shows a single translated Space option and displays it correctly after saving, including previously stored spaces.
- Corrected Space translations in user preferences across supported languages.
- First login now opens the user's landing page when Tour is disabled, avoiding an access-denied screen.
- The Change CRM owner menu and dialog use translated labels and explain when no other active administrator is available, without offering an empty save.
- User list menus now show editing and password actions for active users correctly in translated interfaces, and reserve restoration for inactive users.
- Editing an active user from the Users list menu now opens the edit form instead of an invalid page.
- Large reports open faster for users with restricted access while respecting their record visibility.

## 1.10 - 2026-10-27

- Initial setup now restricts base-currency and system configuration changes to the first administrator.

## 1.9 - 2026-10-26

- Self-service profile changes now protect login names, administrator access, roles, profiles, account status, and hidden security fields from unauthorized updates.

## 1.8 - 2026-10-26

- Direct record access now consistently respects ownership and private sharing permissions.

## 1.7 - 2026-10-26

- System updates can rebuild access data for all active users without requiring administrators to resave their accounts.
