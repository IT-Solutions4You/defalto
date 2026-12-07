{**
 * This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.
 * Copyright (c) IT-Solutions4You s.r.o.
 * Licensed under the GNU AGPL v3 License. See LICENSE-AGPLv3.txt.
 *}
{if $CHART_TOOLBAR_FILTERS}
    <div class="project-chart-filters d-flex flex-wrap align-items-center gap-2 me-auto">
        <div class="input-group w-auto">
            <span class="input-group-text"><i class="fa fa-search" aria-hidden="true"></i></span>
            <input type="search" class="project-chart-filter-search form-control" placeholder="{vtranslate('LBL_SEARCH')|escape:'html'}" aria-label="{vtranslate('LBL_SEARCH')|escape:'html'}">
        </div>
        {include file='AssigneeSelect.tpl'|vtemplate_path:'Core' ASSIGNEE_CLASS='project-chart-filter-owner'}
        <div class="input-group w-auto">
            <span class="input-group-text"><i class="fa fa-filter" aria-hidden="true"></i></span>
            <select class="project-chart-filter-status form-select" aria-label="{vtranslate('LBL_STATUS')|escape:'html'}"><option value="">{vtranslate('LBL_STATUS')}: {vtranslate('LBL_ALL')}</option></select>
        </div>
    </div>
{/if}
<div class="d-flex flex-wrap align-items-center gap-2">
    {if $CHART_TOOLBAR_SCALE}
        {include file='partials/ChartScale.tpl'|vtemplate_path:'Project'}
    {/if}
    {if $CHART_TOOLBAR_GRID}
        <button type="button" class="project-chart-grid-toggle btn btn-outline-secondary" aria-expanded="true" aria-label="{vtranslate('LBL_CHART_TABLE', 'Project')|escape:'html'}" title="{vtranslate('LBL_CHART_TABLE', 'Project')|escape:'html'}"><i class="fa fa-list" aria-hidden="true"></i></button>
    {/if}
    {if !$CHART_TOOLBAR_PRINT}
        <div class="dropdown">
            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{vtranslate('LBL_HELP', 'Core')|escape:'html'}" title="{vtranslate('LBL_HELP', 'Core')|escape:'html'}"><i class="fa fa-circle-info" aria-hidden="true"></i></button>
            <div class="dropdown-menu dropdown-menu-end p-3 text-body project-chart-help">
                {if $CHART_TOOLBAR_PORTFOLIO}
                    <p class="small mb-0">{vtranslate('LBL_GANTT_LIST_HELP', 'Project')|escape:'html'}</p>
                {else}
                    <h6 class="fw-bold mb-2">{vtranslate('SINGLE_ProjectMilestone', 'ProjectMilestone')}</h6>
                    <p class="small mb-3">{vtranslate('LBL_MILESTONE_RANGE_HELP', 'Project')}</p>
                    <hr class="my-3">
                    <h6 class="fw-bold mb-2">{vtranslate('LBL_HELP', 'Core')}</h6>
                    <p class="small mb-0">{vtranslate('LBL_DEPENDENCY_HELP', 'Project')}</p>
                {/if}
            </div>
        </div>
    {/if}
    {if $CHART_TOOLBAR_PRINT}
        <button type="button" class="project-chart-print btn btn-outline-secondary">{vtranslate('LBL_PRINT')}</button>
    {elseif !$CHART_TOOLBAR_PORTFOLIO}
        <a href="index.php?module=Project&amp;view=ExportChart&amp;record={$PARENT_ID}" target="_blank" rel="noopener" class="project-chart-print-link btn btn-outline-secondary">{vtranslate('LBL_PRINT')}</a>
    {/if}
</div>
