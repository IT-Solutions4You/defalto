{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    {foreach from=$LINKS item=LINK}
        {if $LINK->isDivider()}
            <li><hr class="dropdown-divider"></li>
        {elseif $LINK->isLabel()}
            <li><h6 class="dropdown-header">{$LINK->getTranslatedLabel($MODULE)|escape}</h6></li>
        {elseif $LINK->isTemplate()}
            {include file=$LINK->getTemplate()}
        {else}
            <li>
                <a class="dropdown-item {$LINK->get('linkclass')|escape}"
                   {if $LINK->isPageLoadLink()}href="{$LINK->getUrl()}" data-url="{$LINK->getUrl()}"{else}onclick="{$LINK->getUrl()}"{/if}>
                    {if $LINK->isIconExists()}<i class="{$LINK->getIcon()|escape} me-2 text-secondary" aria-hidden="true"></i>{/if}
                    {$LINK->getTranslatedLabel($MODULE)|escape}
                </a>
            </li>
        {/if}
    {/foreach}
{/strip}
