# API

The API lets other applications work with Defalto securely. Its first client is the new customer portal: customers sign in with their portal e-mail and password and see only their own tickets, invoices, documents and other records you enable for the portal.

## Setting up the customer portal

Install the portal application on a web server first; its guide `docs/DEPLOYMENT.md` in the Defalto Portal repository describes the server, `config.php` and updates. Then set up the CRM:

1. **Portal address:** set `$PORTAL_URL` in `config.inc.php` to the address of the portal, for example `https://portal.example.com`. Invitations and password links lead there; Settings → Customer Portal shows the value.
2. **Portal modules and the portal user:** follow "What the administrator sets up" below: choose the modules, their fields and record visibility in Settings → Customer Portal, then press **Create or update portal user**.
3. **Outgoing mail:** in Settings → Configuration → Outgoing Server enter the SMTP server of your mail provider (with the port, for example `ssl://smtp.example.com:465` or `tls://smtp.example.com:587`), its user name and password, and as sender the same address as the mailbox. Saving sends a test e-mail to you and keeps the settings only when it succeeds. Set `$HELPDESK_SUPPORT_NAME` in `config.inc.php` to the name customers should see as the sender, for example "Example support"; `$HELPDESK_SUPPORT_EMAIL_ID` receives the replies.
4. **Domain of the sender:** ask your mail provider to sign e-mails of your domain with DKIM, and add a DMARC record (`_dmarc.example.com`, for example `v=DMARC1; p=none; rua=mailto:postmaster@example.com`). Without them invitations often end in spam at Gmail or Outlook.
5. **E-mail texts:** adjust the templates Customer Portal Invitation and Customer Portal Password Reset in EMAIL Maker if you want your own wording, logo or signature (see "E-mail templates").
6. **PDF documents:** mark the PDF Maker templates customers may download with the option **Customer portal** (see "Attachments and PDF documents").
7. **Web server of the CRM:** see "Web server" at the end of this guide (error messages on ISPConfig, `trusted_proxies`).
8. **First customers:** send an invitation to a test contact (see "Inviting customers"), set the password through the link and sign in to the portal. Then invite your customers.

The scheduled task **ApiCleanup** (Settings → Scheduler) deletes expired sign-ins and password links and old log entries once a day; keep it active.

## What the administrator sets up

1. Open Settings → Configuration → Customer Portal (the menu item is shown while the Api module is enabled) and press **Create or update portal user**: the CRM creates the user `portal-api` with its own role and profile (permissions for the saved portal modules, no deleting) and selects it. You can also select your own normal (non-administrator) user under **Portal API user**. Until a valid user is selected, the API refuses portal calls. An administrator cannot be used.
2. Save the visible modules first and create the portal user afterwards, so its profile allows them. After you enable more modules or allow creating or editing, press **Create or update portal user** again: the profile of `portal-api` is updated. Configure CRM record sharing so the account can access the required customer records; Settings → Customer Portal warns about portal modules whose records are private.
3. In Settings → Customer Portal choose the visible modules, their fields, which fields customers may edit, and whether customers may create or edit records in each module.
   For invoices, quotes and sales orders you can also choose under **Hide by status** the statuses whose records customers do not see, for example **AutoCreated** invoices of recurring orders until you send them.
4. Enable portal access on the contacts who should sign in.

## How customers are protected

- Every customer sees only records related to their own contact, or in the mode "all records" also records of their organization. FAQ articles are shown only when published.
- Customers can change only the fields you mark as editable. Owner, portal access and relation fields can never be changed from the portal. An editable field that points to another record (for example the product of a ticket) lets the customer choose from the records of that module they can see in the portal; it is offered only when the referenced module is shown in the portal.
- To let customers upload documents, allow creating documents in Settings → Customer Portal and mark the field of the file as editable. The portal then offers a file input; the upload limits of Settings → Customer Portal apply.
- To let customers accept or reject quotes, allow editing quotes and keep the other quote fields read-only; the portal then shows Accept and Reject buttons on a quote that is not decided yet.
- Quotes, orders and invoices show their items in the portal: product or service, description, quantity and unit, unit price, discount, amount without VAT, VAT and total in the currency of the document. Purchase prices and margins are never shown to customers.
- Passwords are stored securely and older stored passwords are upgraded automatically at the next sign-in.
- After several wrong passwords the sign-in is blocked for a while, also when the attempts come from different places.
- Customers cannot change their e-mail address in the portal, because it is their portal user name.
- One portal e-mail can belong to only one contact with portal access. The CRM refuses enabling portal access or changing the e-mail of a contact when another contact already uses the e-mail for the portal. Older duplicates are listed in Settings → Customer Portal; until only one contact keeps the e-mail, its customers cannot sign in or reset the password.
- Comments cannot be added to FAQ articles or to products and services shown to all customers, so customers never see each other's comments.
- When you disable portal access on a contact or the support period ends, the customer is signed out at the next action.
- If two active portal contacts share the same e-mail address, sign-in with that address is refused until one of them is changed.

## Attachments and PDF documents

- Customers can attach files to comments in the portal. In Settings → Customer Portal, under **Files uploaded from the portal**, set the maximum file size, the maximum number of files at once and the allowed file types. The CRM checks these limits for every upload, whatever the portal application allows; the size can never exceed the CRM upload limit and file types blocked in the CRM are never accepted.
- Customers can download PDFs only for modules that have a PDF Maker template with the option **Customer portal**. Keep the option off for internal templates.

## Forgotten passwords

Customers who forgot their password can ask for a link on the sign-in page. The CRM sends it to the portal e-mail address only when it belongs to one active portal contact; the link opens the portal address from the CRM configuration ($PORTAL_URL, shown in Settings → Customer Portal), is valid for 60 minutes and works once. After the new password is set, the customer is signed out everywhere. The e-mail is sent through the outgoing mail server of the CRM in the language the customer uses in the portal, so check that outgoing e-mail works.

## Inviting customers

To invite a customer, choose **Send portal invitation** in the More menu of the contact detail and pick the language of the e-mail (your own language is preselected). When portal access of the contact is off, the invitation turns it on first, like ticking Portal User in the contact form. The customer receives an e-mail with a link to set the portal password. The link is valid for 7 days and works once; a new invitation or a password reset request replaces the earlier link. The invitation is refused when the portal address ($PORTAL_URL) is not set, when the contact has no primary e-mail, when its portal support period has ended, or when another portal contact uses the same e-mail; the contact is then left unchanged.

## E-mail templates

The invitation and the password reset e-mail use the templates **Customer Portal Invitation** and **Customer Portal Password Reset** in EMAIL Maker (module Contacts). Edit them there like any other template: subject, text, logo, signature and contact fields. Texts written as %API_LBL_...% are translated automatically into the language of the e-mail; replace them with your own text if you prefer. Keep the variables $portal_link$ (link to set the password) and $portal_link_validity$; $contact_name$, $login_name$, $portal_url$ and $support_team$ are also available. If a template is deleted, the built-in e-mail is sent instead. The password reset e-mail is sent in the language the customer uses in the portal.

## Portal home page

Besides the announcement, counters and recent changes, the portal home page shows the shortcuts and the record widgets of Settings → Customer Portal → Portal Home Layout: buttons such as Create Ticket, Open Tickets and Add Document, and lists of the newest tickets, FAQ articles and documents. Turn a widget off there to hide it in the portal. Shortcuts and widgets appear only for modules that are visible in the portal, and create shortcuts only where customers may create records.

## Payment by bank transfer

Unpaid invoices in the portal show the button **Pay by bank transfer**. It opens a page with your bank account, the amount still to pay, the variable symbol (the digits of the invoice number), the due date, a message for the beneficiary and a QR code the customer scans in the banking app; every value can be copied. The invoice also lists the received payments. Set the accounts for each currency and the QR codes for each billing country in Settings → Customer Portal → Payment by bank transfer. The portal never records a payment itself: match the transfer with the invoice as usual (for example by importing the bank statement), and the portal then shows the invoice as paid.

## Payments in the portal

Add **Payments** in Settings → Customer Portal (Add a module to the portal), turn it on, choose its fields (for example number, date, direction, amount, payment method, status and document) and press **Create or update portal user**. Customers then see one read-only list of their incoming and outgoing payments: payments linked to them and the payments of their invoices. A card payment from the portal is linked to the paying contact and the organization of the invoice.

## Online payment (Stripe)

With a Stripe account customers can pay unpaid invoices online: the invoice shows **Pay online**, the customer pays on the secure Stripe payment page and returns to the portal, which confirms the payment. The CRM records it as a received incoming payment and the invoice becomes paid. Card details are entered only at Stripe.

Stripe offers the payment methods turned on in the Stripe Dashboard (Settings → Payment methods): cards with Apple Pay and Google Pay, and for customers abroad local methods such as iDEAL (Netherlands), Bancontact (Belgium), EPS (Austria), Przelewy24 and BLIK (Poland, BLIK only in PLN), SEPA Direct Debit or PayPal. The payment method of the incoming payment follows the method the customer used: Credit card for cards, Bank Transfer for bank payments and SEPA Direct Debit, Paypal for PayPal and Other for anything else; a refund keeps the method of the payment. Payment buttons of Slovak and Czech banks are not available in Stripe. A SEPA Direct Debit payment is confirmed only after the bank collects it, usually within a few working days.

Sales orders can be paid online as well: the order shows its amount and **Pay online**. After the payment the CRM creates the invoice of the order automatically (with the items, organization and contact of the order, dated today, source Customer Portal) and records the payment, so the order and its invoice are settled at once: when incoming payments track sales orders, the payment belongs to the order and counts on its invoice; otherwise it belongs to the invoice. A refund is recorded on the same document as the payment. Once an order has an invoice, the order shows a link to the invoice instead and the invoice is paid there.

When you refund a card payment in the Stripe dashboard (fully or partially), the CRM records the refund as an outgoing payment of the invoice. The refund lowers the paid amount of the invoice when outgoing payments are set up as refunds of invoices in the payment settings. When a customer disputes a card payment through their bank (a chargeback), the owner of the invoice receives an e-mail with the reason and the deadline for evidence; answer the dispute in the Stripe Dashboard. When the dispute is lost, the CRM records the amount as an outgoing payment of the invoice, like a refund; a won dispute is e-mailed as well.

The owner of the invoice receives an e-mail about every card payment, refund and dispute; turn this off with **E-mail notifications** in Settings → Customer Portal → Payments.

After every card payment, including each renewal of a card subscription, the customer receives an e-mail confirming the payment, with the paid invoice attached as a PDF of its customer portal template. The e-mail is in the language the customer used in the portal when starting the payment and goes to their portal login address. Edit its text in EMAIL Maker (template **Customer Portal Payment Receipt**) or turn it off with **Invoice to the customer** in Settings → Customer Portal → Payments. Without a customer portal PDF template for invoices the e-mail is sent without the attachment. When you have already sent the invoice from the CRM by e-mail with a PDF (Send Email with PDF, mass e-mail or a workflow), the confirmation is sent without the attachment so the customer does not receive the invoice twice.

Set it up in Settings → Customer Portal → Payments, section **Online payment**:

1. In Stripe → Developers → API keys copy the **secret key**. Start with the test key (sk_test_…); in test mode Stripe accepts only test cards, for example 4242 4242 4242 4242 with any future date and any CVC, and no money moves.
2. In Stripe → Developers → Webhooks add an endpoint with the **Webhook address** shown in the settings and the events checkout.session.completed, checkout.session.async_payment_succeeded, checkout.session.async_payment_failed, checkout.session.expired, charge.refunded, charge.dispute.created and charge.dispute.closed, then paste its **signing secret** (whsec_…). The webhook confirms payments even when a customer closes the browser before returning to the portal.
3. Turn on **Online payment in the portal (Stripe)** and save. The badge shows Test mode or Live mode. For real payments follow **Going live with Stripe** below.

Card payments need the Incoming Payments module and `$PORTAL_URL`, because Stripe returns the customer to the portal address set in the CRM.

## Card subscriptions

Recurring sales orders (Enable Recurring with a frequency) can be paid by a card subscription: the customer opens the order in the portal, sees for example "Payment 49,00 EUR monthly", confirms that the card will be charged automatically and presses **Subscribe by card**. Orders marked **Pay by Card Subscription** are paid only this way. Other recurring orders keep their scheduled invoices, which the customer can pay one by one, and offer the subscription too; when the customer subscribes, the order is marked **Pay by Card Subscription** automatically, the schedule stops creating invoices and the first subscription payment pays the oldest open invoice of the order with the same amount instead of creating a new one. After the first payment on the Stripe page, Stripe charges the card in the frequency of the order until the subscription is cancelled. Every payment is the order total and creates an invoice of the order with the received card payment. The order shows the subscription status and the next payment date.

Set it up in Settings → Customer Portal → Payments (online payment must be on):

1. Turn on **Card subscriptions**.
2. In the Stripe webhook add the events invoice.paid, invoice.payment_failed, invoice.payment_action_required, customer.subscription.updated and customer.subscription.deleted.
3. In Stripe → Settings → Billing → Customer portal activate the customer portal (customers change the card and cancel there; allow cancelling at the end of the billing period and turn on **Cancellation reasons**, so the order shows why the customer cancelled). In Stripe → Settings → Billing → Subscriptions and emails → Manage failed payments choose to cancel the subscription after all retries fail.

Customers manage the card and cancel with **Manage subscription** in the portal. CRM users cancel in the More menu of the order; the subscription then ends with the paid period. Failed payments are e-mailed to the owner of the order, and so is a cancellation by the customer right away, with the end date, the reason and the comment the customer chose. The reason and comment are also stored on the order (Cancellation Reason, Cancellation Comment). The owner receives one more e-mail when the subscription has ended. Refunds of subscription payments made in Stripe are recorded like other card refunds.

## Going live with Stripe

Stripe keeps test mode and live mode completely apart: keys, webhooks, payment methods, the customer portal settings, customers and subscriptions exist separately in each mode. Going live therefore means setting everything up once more in live mode. Plan it for a quiet moment; the switch itself takes a few minutes.

**1. Prepare the Stripe account**

1. In the Stripe Dashboard finish the account activation: company details, the person responsible, identity verification and the bank account for payouts. Live payments are refused until Stripe confirms the account.
2. In Settings → Business set the public business name, the support e-mail and phone and the **statement descriptor** (the text customers see on their bank statement, for example your company name).
3. In Settings → Branding upload the logo and choose the colours of the Stripe payment page and of Stripe e-mails.
4. Switch the Dashboard to **live mode** (the test mode switch in the top bar) and in Settings → Payment methods turn on the methods you want to offer: cards (with Apple Pay and Google Pay) and, for customers abroad, for example iDEAL, Bancontact, EPS, Przelewy24, BLIK or SEPA Direct Debit.
5. In Settings → Customer emails decide whether Stripe should also e-mail its own receipts. The CRM already sends the customer the invoice after every payment (**Invoice to the customer**), so Stripe receipts are usually turned off to avoid two e-mails.

**2. Card subscriptions (only when you use them)**

1. In live mode, Settings → Billing → Customer portal: activate the customer portal, allow cancelling at the end of the billing period and turn on **Cancellation reasons**.
2. In Settings → Billing → Subscriptions and emails → Manage failed payments choose how often Stripe retries a failed payment and to cancel the subscription after all retries fail.

**3. Live key and webhook**

1. In live mode, Developers → API keys: reveal and copy the **secret key** (sk_live_…). Keep it secret; store it only in the CRM.
2. In live mode, Developers → Webhooks: add an endpoint with the **Webhook address** from Settings → Customer Portal → Payments and these events:
   - checkout.session.completed, checkout.session.async_payment_succeeded, checkout.session.async_payment_failed, checkout.session.expired;
   - charge.refunded, charge.dispute.created, charge.dispute.closed;
   - with card subscriptions also invoice.paid, invoice.payment_failed, invoice.payment_action_required, customer.subscription.updated, customer.subscription.deleted.
3. Copy the **signing secret** (whsec_…) of the new live endpoint. The test endpoint has a different secret and does not receive live events.

**4. Check the CRM**

- `$PORTAL_URL` is the HTTPS address of the portal and customers can sign in.
- Incoming Payments is active; Outgoing Payments is active and set up as refunds of invoices, so refunds and lost disputes lower the paid amount.
- Company Details contain the company name, address, registration numbers and bank details; PDF Maker has the customer portal template for invoices; EMAIL Maker has the template **Customer Portal Payment Receipt**.
- Outgoing e-mail works (send yourself a test e-mail from the CRM) and the CRM scheduler (cron) runs.
- Card subscription orders still running in test mode will not continue in live mode: cancel them in the Stripe test Dashboard and let customers subscribe again after the switch.

**5. Switch**

1. In Settings → Customer Portal → Payments paste the live secret key and the live signing secret, keep **Online payment in the portal (Stripe)** on and save. The badge changes to **Live mode**.
2. Pay a small invoice (for example 1 EUR) in the portal with your own card. Check that the invoice is paid, the incoming payment has the right payment method, the invoice e-mail arrived and the owner was notified.
3. In Stripe → Developers → Webhooks open the live endpoint: the recent events must show the response 200. Then refund the test payment in the Stripe Dashboard and check that the CRM recorded the outgoing payment.

**6. Running**

- Stripe e-mails the account owner when the webhook keeps failing; fix the cause quickly, Stripe retries the events for up to three days and the CRM records them once they arrive.
- Answer disputes in the Stripe Dashboard before the deadline in the dispute e-mail.
- Payouts to your bank account and Stripe fees are shown in the Stripe Dashboard; the CRM records the full amount the customer paid.
- To return to testing, put the test keys back; live payments already recorded in the CRM stay unchanged.

## Tips

- New tickets from the portal are assigned to the default assignee from the portal settings and linked to the customer and their organization.
- Sign-in sessions end after 8 hours without activity and after 30 days at the latest. Your administrator can change these limits in the configuration file.

## Web server

On servers managed by ISPConfig (nginx), add an nginx directive for `modules/Api/endpoint.php` that turns off `fastcgi_intercept_errors`; otherwise error messages of the API (wrong password, invalid form values, expired session) reach the portal as an error page instead of a readable message. Add the same directive for `modules/Api/webhook.php` when online payments are used, so Stripe receives the real answer (for example 400 for a wrong signature) instead of a server error:

```nginx
location = /modules/Api/webhook.php {
    include /etc/nginx/fastcgi_params;
    fastcgi_pass unix:/var/lib/php8.5-fpm/webXXXX.sock;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_intercept_errors off;
}
```

Copy the `fastcgi_pass` socket from the directive of `endpoint.php`. Behind the portal server, list its IP address in `$api_config['trusted_proxies']` in `config_override.php`, so the protection against password guessing counts each customer separately.

