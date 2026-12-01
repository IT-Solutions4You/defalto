{**
 * This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Copyright (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<div class="project-gantt-page project-chart" data-page="{$GANTT_PAGE.page}" data-locale="{$GANTT_LOCALE|escape:'html'}" data-date-format="{$GANTT_DATE_FORMAT|escape:'html'}" data-start-monday="{if $GANTT_START_MONDAY}true{else}false{/if}" data-today-label="{vtranslate('LBL_TODAY', 'Core')|escape:'html'}"
     data-name-label="{vtranslate('LBL_NAME', $MODULE)|escape:'html'}" data-start-label="{vtranslate('LBL_CHART_START', $MODULE)|escape:'html'}" data-days-label="{vtranslate('LBL_CHART_DAY_COUNT', $MODULE)|escape:'html'}" data-unscheduled-label="{vtranslate('LBL_UNSCHEDULED_TASKS', $MODULE)|escape:'html'}">
    <input type="hidden" class="project-gantt-data" value="{$GANTT_JSON|escape:'html'}">
    <div class="project-chart-toolbar listview-actions-container px-3 pb-3 d-flex flex-wrap gap-2 align-items-center">
        {include file='partials/ChartToolbar.tpl'|vtemplate_path:'Project'
            CHART_TOOLBAR_FILTERS=!empty($GANTT_PAGE.data) CHART_TOOLBAR_SCALE=true
            CHART_TOOLBAR_GRID=true CHART_TOOLBAR_PRINT=false CHART_TOOLBAR_PORTFOLIO=true
            ASSIGNEE_OPTIONS=$GANTT_ASSIGNEES}
        <div class="{if !$GANTT_PAGE.data}ms-lg-auto{/if}">
            {include file='Pagination.tpl'|vtemplate_path:$MODULE SHOWPAGEJUMP=true CLASS_VIEW_ACTION='projectGanttActions' CLASS_VIEW_PAGING_INPUT='projectGanttPagingInput' CLASS_VIEW_PAGING_INPUT_SUBMIT='projectGanttPagingSubmit' CLASS_VIEW_BASIC_ACTION='projectGanttBasicAction'}
        </div>
    </div>
    {if $GANTT_PAGE.data}
        <div class="project-gantt-canvas border-top"></div>
    {elseif !$GANTT_PAGE.project_count}
        <p class="text-secondary p-3">{vtranslate('LBL_NO_RECORDS_FOUND', $MODULE)}</p>
    {/if}
</div>
