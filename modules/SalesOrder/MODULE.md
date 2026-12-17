# SalesOrder

## Runtime ownership

- `SalesOrder_Recurring_Model` owns recurring invoice scheduling. The `RecurringInvoice` scheduled task calls `run()` and dispatches each due occurrence to `<RecurringModule>_SORecurring_Model::run()`; Invoice is the default target.
- `RecurringInvoiceHandler` owns schedule reset and removal when a Sales Order is saved. A changed Start Period resets the next recurring date, and disabling recurrence removes its persisted schedule.
- `SalesOrder_Install_Model` owns Sales Order fields, related lists, links, and update migrations.

## Persistent data and invariants

- Sales Order recurrence settings are stored in `vtiger_invoice_recurring_info`, keyed by `salesorderid`. `start_period` is the schedule anchor and `next_recurring_date` is the next valid execution date.
- Calendar-based frequencies preserve the day from `start_period`. When that day is absent from a target month, the occurrence uses the month's last valid day without changing the schedule anchor.
- A missing end date is treated as ten years after the Start Period. Cancelled or deleted Sales Orders are not processed.

## Integration points

- The `RecurringInvoice` service is registered by the install schema and processes at most 50 due Sales Orders per run.
- Recurring target modules must be active and expose a callable `<Module>_SORecurring_Model::run(int $salesOrderId, string $recurringDate, int $paymentDuration)` method.
- User-facing recurrence fields are installed in the **Recurring Invoice Information** block. The Next Invoice Date is system-managed.

## Validation

- Run `php -l modules/SalesOrder/models/Recurring.php` after changing the scheduler.
- Run `php tests/php/SalesOrderRecurringDateTest.php` for calendar-anchor regression coverage.
- Customer portal: `SalesOrder_Install_Model::addCustomLinks()` registers the module in `vtiger_customerportal_tabs` through `Core_Install_Model::addModuleToCustomerPortal()` (once, like Assets and Project). Visibility, fields and record mode are set in Settings → Customer Portal; the Api module shows the item lines of an order like those of quotes and invoices.
- Card subscription (customer portal): the **LBL_CARD_SUBSCRIPTION** block (`card_subscription` checkbox Pay by Card Subscription, read-only `subscription_status` picklist Awaiting Payment/Active/Ending/Past Due/Canceled, `subscription_next_payment`, `subscription_cancel_reason` picklist and `subscription_cancel_comment` text) is installed by `SalesOrder_Install_Model`. The subscription is owned by the Api module (`Api_CardSubscription_Model`); it writes the state only through `SalesOrder_Record_Model::saveSubscriptionState()`, marks an order subscribed in the portal through `saveCardSubscription()` and the cancellation through `saveSubscriptionCancellation()` (direct UPDATEs, no record save or workflows; the comment is stored HTML-encoded like a record save). `SalesOrder_Recurring_Model::run()` skips orders with `card_subscription` = 1 or a non-empty `subscription_status`, so the subscription is the only source of their invoices, also before it starts and when card subscriptions are turned off in the portal settings. `SalesOrder_DetailView_Model` adds the cancel link (at the end of the paid period) when `isCardSubscriptionCancellable()`; `SalesOrder_CancelSubscription_Action` (POST, CSRF, EditView of the record) calls `Api_CardSubscription_Model::cancel()`, `layouts/d1/modules/SalesOrder/resources/Detail.js` confirms and reloads the detail tab.
- Card subscription lock: `SalesOrder_Record_Model::saveCardSubscriptionLock()` (called by `Api_CardSubscription_Model::saveSubscription()` on every state change) writes FieldEdit deny rules of source `Api`, reference `CardSubscription`, reason `LBL_CARD_SUBSCRIPTION_LOCKED` for `CARD_SUBSCRIPTION_LOCKED_FIELDS` that exist in the module, and deletes them when the subscription is Canceled. The rule on `grand_total` also locks the items (`InventoryItem_ParentEntity_Model::ITEMS_LOCK_FIELD`). Edit, inline, mass and webservice saves enforce the rules through `Core_RecordActionPermission_Model`; direct model saves (system code) are not affected.
