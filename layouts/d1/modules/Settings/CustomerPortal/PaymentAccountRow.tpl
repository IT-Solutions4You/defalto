{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{* One bank account for payments by bank transfer: ACCOUNT (currency, iban, swift, bank), empty for the template row. *}
{strip}
	<tr class="js-payment-account">
		<td>
			<select class="form-select form-select-sm js-payment-account-currency" aria-label="{vtranslate('LBL_PORTAL_PAYMENT_CURRENCY', $QUALIFIED_MODULE)}">
				{foreach $PAYMENT_CURRENCIES as $CURRENCY_CODE}
					<option value="{$CURRENCY_CODE}"{if $ACCOUNT.currency eq $CURRENCY_CODE} selected{/if}>{$CURRENCY_CODE}</option>
				{/foreach}
			</select>
		</td>
		<td><input type="text" class="form-control form-control-sm js-payment-account-iban" value="{$ACCOUNT.iban|escape}" maxlength="42" aria-label="IBAN"></td>
		<td><input type="text" class="form-control form-control-sm js-payment-account-swift" value="{$ACCOUNT.swift|escape}" maxlength="11" aria-label="SWIFT"></td>
		<td><input type="text" class="form-control form-control-sm js-payment-account-bank" value="{$ACCOUNT.bank|escape}" maxlength="100" aria-label="{vtranslate('LBL_PORTAL_PAYMENT_BANK', $QUALIFIED_MODULE)}"></td>
		<td class="text-end">
			<button type="button" class="btn btn-sm btn-outline-secondary js-payment-row-remove" title="{vtranslate('LBL_DELETE', $QUALIFIED_MODULE)}"><i class="fa fa-trash"></i></button>
		</td>
	</tr>
{/strip}
