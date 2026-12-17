# Changelog

## 1.3 - 2026-12-07

- **Pay by Card Subscription** is ticked automatically when the customer subscribes to a recurring order in the customer portal.
- Recurring sales orders marked **Pay by Card Subscription** can be paid by a card subscription in the customer portal. The new **Card Subscription** block holds this option and shows the **Subscription Status** and the **Next Subscription Payment**; every payment is the order total.
- A running card subscription can be cancelled from the More menu of the order at the end of the paid period.
- The **Cancellation Reason** and **Cancellation Comment** fields show why the customer cancelled the card subscription in the portal, or that Stripe ended it after failed or disputed payments.
- While a card subscription runs, the schedule (Enable Recurring, Frequency, Start and End Period, Pay by Card Subscription), the currency and the items of the order are locked with an explanation, so the invoices always match the card payments; they unlock when the subscription has ended. The detail shows one short note about the lock instead of a list of rules.
- The recurring invoice schedule skips orders marked **Pay by Card Subscription**, also before the customer starts the subscription; the subscription issues an invoice after every payment instead.
- Sales Orders can be shown in the customer portal: the module is offered in Settings → Customer Portal, where you choose its fields and turn it on.

## 1.2 - 2026-10-29

- Monthly and longer recurring invoice schedules now return to their original day after a shorter month.
- Added configurable Sales Order conversion mapping for inventory documents.

## 1.1 - 2026-01-12

- Improved recurring invoice schedule handling when the Start Period changes.
- Updated Sales Order field configuration for inline editing.
