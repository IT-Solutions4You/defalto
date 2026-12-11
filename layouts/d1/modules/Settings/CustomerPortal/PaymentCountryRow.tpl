{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{* QR code of one billing country: COUNTRY_CODE and QR_FORMAT, empty for the template row. *}
{strip}
	<tr class="js-payment-country">
		<td>
			<select class="form-select form-select-sm js-payment-country-code" aria-label="{vtranslate('LBL_PORTAL_PAYMENT_COUNTRY', $QUALIFIED_MODULE)}">
				{foreach $PAYMENT_COUNTRIES as $CODE => $NAME}
					<option value="{$CODE}"{if $COUNTRY_CODE eq $CODE} selected{/if}>{$CODE} – {$NAME|escape}</option>
				{/foreach}
			</select>
		</td>
		<td>
			<select class="form-select form-select-sm js-payment-country-format" aria-label="{vtranslate('LBL_PORTAL_PAYMENT_QR_CODE', $QUALIFIED_MODULE)}">
				{foreach $PAYMENT_QR_FORMATS as $FORMAT_CODE => $FORMAT_NAME}
					<option value="{$FORMAT_CODE}"{if $QR_FORMAT eq $FORMAT_CODE} selected{/if}>{$FORMAT_NAME}</option>
				{/foreach}
				<option value="none"{if $QR_FORMAT eq 'none'} selected{/if}>{vtranslate('LBL_PORTAL_PAYMENT_NO_QR', $QUALIFIED_MODULE)}</option>
			</select>
		</td>
		<td class="text-end">
			<button type="button" class="btn btn-sm btn-outline-secondary js-payment-row-remove" title="{vtranslate('LBL_DELETE', $QUALIFIED_MODULE)}"><i class="fa fa-trash"></i></button>
		</td>
	</tr>
{/strip}
