{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{* Automatic discounts in the edit view: the status field of the document and its locked states, the date field of the document, enabled for the module, items checked against the discount limits of an approval rule (InventoryItemEdit.js, Discounts.js, SimplifiedEdit.js) *}
<span class="d-none autoDiscountsConfig" data-status-field="{$AUTO_DISCOUNTS_STATUS_FIELD|default:''|escape:'html'}" data-date-field="{$AUTO_DISCOUNTS_DATE_FIELD|default:''|escape:'html'}" data-enabled="{if !empty($AUTO_DISCOUNTS_ENABLED)}1{else}0{/if}" data-approvals-check="{if !empty($AUTO_DISCOUNTS_APPROVALS_CHECK)}1{else}0{/if}" data-locked-states="{$AUTO_DISCOUNTS_LOCKED_STATES_JSON|default:'[]'|escape:'html'}"></span>
