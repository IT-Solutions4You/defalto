<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

## 1.9 - 2026-12-14

- Sent e-mails with PDF attachments are recognized for their record, so customer portal payment confirmations do not attach an invoice the customer has already received by e-mail.

## 1.8 - 2026-12-08

- Fixed accented recipient names in the compose window when selecting email templates.
- Applied the configured attachment limit correctly on installations with older upload settings.

- Preserved diacritics and other Unicode characters in the plain-text part of outgoing emails, including messages sent from Mail Manager.

- Added e-mail options, template previews and sending for the Defalto AI Connector. E-mails are saved and sent like e-mails from the compose window, with optional EMAIL Maker templates and PDF Maker attachments, and follow the same record, opt-out and sending restrictions.
- Restored automatic sender copies after temporary address collisions and preserved copies also selected from another source.
- Kept ordinary composing available when EMAILMaker is inactive.

- Added editable per-record copies from EMAILMaker templates and automatic sender-copy updates when From changes.
- Prevented duplicate copy addresses and copies carrying over to another record during mass sending.

- Fixed selecting all emails and moving to the next page in the Emails list.

## 1.7 - 2026-10-30

- Routed the optional Defalto email branding link through the CRM's centrally managed redirect.

## 1.6 - 2026-10-26

- Secured reused email attachments so only accessible CRM files and the user's MailManager attachments can be included.

## 1.5 - 2026-10-26

- Prevented duplicate reply prefixes in email subjects.
- Added the missing forward prefix when forwarding messages.
