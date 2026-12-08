# Mail Converter

Administrators open **Settings → Other Settings → Mail Converter** to process incoming mailbox messages using rules. This is separate from the outgoing SMTP server and from browsing a personal mailbox in Mail Manager.

## Set up a mailbox

1. Add a mailbox, enter a scanner name, mail server, username and the authentication details offered for that connection.
2. Choose the connection/security settings, messages to look for, action after scanning and scanner status. Save the mailbox; correct any reported connection error.
3. Use **Select Folders** to enable the folders the converter should scan.
4. Add rules and arrange their order. Enable automated execution through the configured CRM scheduler when regular processing is required.

## Set up rules

Rules can match From, To, Cc, Bcc, Subject and Body, using the available comparisons and **AND** or **OR** matching. Subject/body comparisons include Contains, Equals and Regex variants.

Available standard actions include creating a Ticket from the sender, updating a Ticket by subject, and linking email to Contacts, Leads or Organizations by sender or recipient. Additional installed actions may also be offered. Configure the assigned user where the selected action requires it.

Use **Scan Now** only when you intend to process the selected mailbox: scanning can create or update CRM records and change message state according to the mailbox settings. It is not a connection-only test. A running scan cannot be started again concurrently through the normal scan control.

Start with a controlled mailbox and narrowly scoped rules. Review created or linked records and the message's resulting state before enabling regular scanning. Reordering or deleting a rule changes future processing; it does not undo records already created by earlier scans.
