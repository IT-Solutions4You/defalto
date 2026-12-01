{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{* The symbol of the currency in front of the amount or after it, as the user has set it. Included before the amount with PLACE='before' and after it without parameters *}
{strip}
{if $PLACE|default:'after' eq 'before'}
    {if $SIMPLIFIED_SYMBOL_BEFORE}<span class="simplifiedCurrencySymbol">{$SIMPLIFIED_CURRENCY_SYMBOL|escape}</span>&nbsp;{/if}
{elseif !$SIMPLIFIED_SYMBOL_BEFORE}
    &nbsp;<span class="simplifiedCurrencySymbol">{$SIMPLIFIED_CURRENCY_SYMBOL|escape}</span>
{/if}
{/strip}
