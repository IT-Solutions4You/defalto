{strip}
    {if $DETAIL_VIEW_BASIC_LINK->get('quick_url')}
        <button type="button" class="btn btn-outline-secondary ms-2 project-summary-create" data-module="ProjectTask" data-url="{$DETAIL_VIEW_BASIC_LINK->get('quick_url')|escape:'html'}">
            <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
            <span class="ms-2">{$DETAIL_VIEW_BASIC_LINK->getLabel()|escape:'html'}</span>
        </button>
    {else}
        <a class="btn btn-outline-secondary ms-2" href="{$DETAIL_VIEW_BASIC_LINK->get('create_url')|escape:'html'}">
            <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
            <span class="ms-2">{$DETAIL_VIEW_BASIC_LINK->getLabel()|escape:'html'}</span>
        </a>
    {/if}
{/strip}
