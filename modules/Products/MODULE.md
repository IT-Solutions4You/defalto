<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Products

## Runtime ownership

- Product image uploads use Core's legacy upload filter to keep record attachments in related Documents. Validate adding a product image and a document in the same form.

- Products is an inventory entity stored in `vtiger_products`, `vtiger_productcf` and the shared `vtiger_crmentity` table. `Products_Install_Model` extends `Core_Install_Model` and owns setup and related-list defaults, including PriceBooks, product bundles (`Product Bundles` / `Parent Product`) and the inventory documents (Quotes, Sales Order, Invoice, Purchase Order).
- `Products_Detail_View` extends the shared Detail view. `Products_RecordQuickPreview_View` extends `Vtiger_RecordQuickPreview_View` and overrides `getQuickPreviewHeaderScripts()` to load PriceBooks Detail/RelatedList before Products Detail/RelatedList. `modules.Core.resources.QuickPreview` must stay last in that list; do not append resources separately in `process()` or templates.
- Module UI assets belong under `layouts/d1/modules/Products/resources`. Preview rendering, scoped initialization and cleanup use the shared Vtiger/Core lifecycle (`Core/resources/QuickPreview.js`). Shared Detail deletion owns confirmation and the request; the registered Core delete handler owns successful modal closure and source refresh. Preserve standard record permissions and deletion URLs.

## Validation

- Preview dependency changes require no schema migration. Lint touched PHP files and load the real Detail/RecordQuickPreview/Products hierarchy to check method compatibility and dependency order. Exercise preview open, close, reopen and delete; check that PriceBooks dependencies precede Products and Core is included exactly once at the end.
