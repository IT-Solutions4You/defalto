{**
 * This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Copyright (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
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
