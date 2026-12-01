{strip}
    {foreach ['Default' => '', 'Mine' => 'LBL_MINE', 'Shared' => 'LBL_SHARED_LIST'] as $GROUP => $GROUP_LABEL}
        {if !empty($VIEW_GROUPS[$GROUP])}
            {if $GROUP_LABEL}
                <div class="dropdown-header">{vtranslate($GROUP_LABEL, $MODULE)}</div>
            {/if}
            {include file=$VIEW_RECORDS_TEMPLATE|vtemplate_path:$MODULE CUSTOM_VIEWS=$VIEW_GROUPS[$GROUP]}
        {/if}
    {/foreach}
{/strip}
