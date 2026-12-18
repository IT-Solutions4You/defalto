<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Ownership and contracts

- CustomView owns saved list views, selected columns, standard/advanced criteria, sort order and sharing. `EditAjax` renders the editor (`layouts/d1/modules/CustomView/EditView.tpl`, `resources/CustomView.js`); `Save` requires DetailView permission on `source_module` and delegates persistence to `CustomView_Record_Model`. The built-in component has no independent install model or explicit module version; shared application changes use `version.php`.
- Saved-list column selection has no maximum field count: `CustomView.js` initializes Select2 without a selection limit, and `CustomView_Record_Model` persists every selected column in order in `vtiger_cvcolumnlist`.
- Editor footer: standard `modal-footer` spacing with `container-fluid p-0`. Preserve the `modal-overlay-footer`, `customViewSubmit`, `saveButton` and `cancelLink` hooks; avoid extra padding utilities or nonbreaking spaces around the actions.

## List URLs: `getFilterListViewUrl()`

- `Vtiger_Module_Model::getListViewUrl()` is the module's entry URL to its records and a module may override it. `Appointments_Module_Model::getListViewUrl()` returns the Calendar URL when the user's default view is a calendar, so the setting is honoured wherever the module is opened (menu, sidebar, redirect after delete or save).
- `Vtiger_Module_Model::getFilterListViewUrl()` is the URL of the records list that saved views (filters), tags and the redirect after saving a view belong to. By default it returns `getListViewUrl()`, so ordinary modules behave as before. A module whose `getListViewUrl()` can point to something other than the list overrides it and returns the real list URL. Appointments returns `parent::getListViewUrl()` (`view=List`).
- Use it, and not `getListViewUrl()`, whenever the code builds a link or a redirect to a saved view or a tag filter: `CustomView_Record_Model::getListViewUrl()` (filter selector, breadcrumbs), the `listviewurl` returned by `Save` and `SaveAjax`, and `Vtiger_Tag_Model::getListViewUrl()`. Without it, a calendar-default user who switches the filter, or saves a new list, lands in the calendar (`view=Calendar&viewname=N`) instead of the list.
- When a module needs the same distinction, override only `getFilterListViewUrl()`; keep `getListViewUrl()` for the entry URL and do not rebuild filter URLs by hand from `getListViewUrl()`.
- The editor also builds the sort-field structure through `Vtiger_RecordStructure_Model` in detail mode without any record. Module record structures overriding `getStructure()` must therefore tolerate `getRecord()` being `false` (`Appointments_DetailRecordStructure_Model` does).

## Criteria readback

- `getEditorColumnData()` prepares option groups, mandatory columns and the ordered selected columns for EditAjax. Preserve the existing new-list defaults: source-module summary/header fields only, excluding relation-path fields and display type 6. Pass the request's new/edit state explicitly because a Save as filter draft retains its source model ID. Smarty only renders the prepared options; it must not mutate selected columns.

- `CustomView_Record_Model::getSelectedFieldModels()` resolves saved columns against the supplied permitted filter structure by table, column and the complete field/relation path. Labels and data types are mutable metadata, not identity. It returns current column identifiers in saved order without writing storage. Both the column dialog and full saved-list editor use it; do not broaden the supplied field visibility or collapse different parent relations pointing to the same field.

- `CustomView_Record_Model::getDisplayName()` owns saved-filter display labels: prefer the normalized `CV_*` key, then translate the stored name in the source module (with the language handler's Core fallback), then retain the stored name when no translation exists. List selectors, MiniList titles/wizard and Key Metrics use this contract; never persist the translated label.

- `transformToNewAdvancedFilter()` (advanced criteria readback and Save as filter drafts) preserves each non-empty `column_condition`, including mixed AND/OR rows. Only missing connectors use the group's legacy fallback (first non-empty connector, otherwise `and`); the final row is always connector-free. Do not flatten row connectors to the first operator.
- Empty advanced criteria normalize to a group with `columns: []` and connector metadata. The shared `AdvanceFilter.tpl` checks the columns to show a single initial blank row; do not remove the metadata to control presentation.
- Operator presentation for saved views and the quick list filter delegates through `Core_FilterOperator_Model` to the source module's `Core_Filter_Model`. `EditAjax` uses `Vtiger_Field_Model::getDisplayDateFilterTypes()` so date labels and period units are translated consistently. `Core_FilterOperator_Model::isCalendarValue()` excludes relative day/hour quantities and `lastperiod` from date-format conversion in persistence and readback. Readback stays in user display format; both query generators then pass criteria through the same module filter's `getQueryCondition()` as quick filtering. Time criteria keep their existing persistence/display conversion and the `time_start`/`time_end` special handling.
- `getSavedConditionCount()` reads the same standard and advanced definitions as the list query generator (one for a configured standard condition plus non-empty advanced columns). It is presentation metadata only; never merge it into temporary search parameters or let the toolbar clear it.

## Save as filter drafts

- The Core list toolbar opens a draft through `EditAjax` with `source_viewname` and `list_search_params`. `isListFilterSource()` requires the source to belong to the requested module and be list-accessible to the current user. The source model is cloned: columns and criteria are kept, but name (reset to empty), sharing (private), default and metrics flags are not inherited. Opening a draft changes no saved view; saving goes through the normal editor and action.
- `getCriteriaWithListSearch()` merges the temporary list-search groups (positional 0 = AND, 1 = OR) into the source criteria, keeping non-empty groups in order. Fields and operators are validated against `Core_ListFilter_Model::getFields()`; invalid input throws `LBL_INVALID_FILTER`.
- The Core toolbar and this editor share `Vtiger_FilterRecordStructure_Model` as the field source. Relation conditions keep the `(parent ; (Module) field)` key, so temporary relation filters convert to the same advanced-filter columns.

## Validation

- Lint changed PHP and load views with their actual parent classes. Check draft creation from shared views, column preservation, group logic, duplicate names, private defaults, save/reopen of time ranges and relative periods, and dates/currencies end to end on a configured instance.
