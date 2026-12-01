{**
 * This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Copyright (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{foreach $CUSTOM_VIEWS as $LIST}
    <button type="button" class="dropdown-item ps-4 text-truncate {if $GANTT_LIST_ID eq $LIST->getId()}text-primary bg-body-secondary fw-bold{/if}" data-gantt-list="{$LIST->getId()}" data-gantt-list-label="{$LIST->getDisplayName()|escape:'html'}" aria-current="{if $GANTT_LIST_ID eq $LIST->getId()}true{else}false{/if}">{$LIST->getDisplayName()|escape:'html'}</button>
{/foreach}
