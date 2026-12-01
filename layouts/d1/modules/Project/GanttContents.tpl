{**
 * This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Copyright (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<div class="project-gantt-page project-chart" data-page="{$GANTT_PAGE.page}" data-locale="{$GANTT_LOCALE|escape:'html'}" data-date-format="{$GANTT_DATE_FORMAT|escape:'html'}" data-start-monday="{if $GANTT_START_MONDAY}true{else}false{/if}" data-today-label="{vtranslate('LBL_TODAY', 'Core')|escape:'html'}"
     data-name-label="{vtranslate('LBL_NAME', $MODULE)|escape:'html'}" data-start-label="{vtranslate('LBL_START_DATE', $MODULE)|escape:'html'}" data-end-label="{vtranslate('LBL_END_DATE', $MODULE)|escape:'html'}" data-unscheduled-label="{vtranslate('LBL_UNSCHEDULED_TASKS', $MODULE)|escape:'html'}">
    <input type="hidden" class="project-gantt-data" value="{$GANTT_JSON|escape:'html'}">
    <div class="listview-actions-container px-3 pb-3 d-flex flex-wrap gap-2 align-items-center">
        <form class="project-gantt-form d-flex flex-wrap gap-2 align-items-center">
            <button type="button" class="project-gantt-grid-toggle btn btn-outline-secondary" aria-expanded="true" aria-label="{vtranslate('LBL_CHART_TABLE', $MODULE)|escape:'html'}" title="{vtranslate('LBL_CHART_TABLE', $MODULE)|escape:'html'}"><i class="fa fa-list" aria-hidden="true"></i></button>
            <div class="col-auto">
                <label for="projectGanttScale" class="visually-hidden">{vtranslate('LBL_CHART_PERIOD', $MODULE)}</label>
                <div class="input-group">
                    <span class="input-group-text text-secondary"><i class="fa-regular fa-calendar" aria-hidden="true"></i></span>
                    <select id="projectGanttScale" class="form-select">
                        <option value="day">{vtranslate('LBL_DAY_SCALE', $MODULE)}</option>
                        <option value="week" selected>{vtranslate('LBL_WEEK_SCALE', $MODULE)}</option>
                        <option value="month">{vtranslate('LBL_MONTH_SCALE', $MODULE)}</option>
                    </select>
                </div>
            </div>
            <div class="col-auto">
                <button type="button" class="btn text-secondary" data-bs-toggle="tooltip" title="{vtranslate('LBL_GANTT_LIST_HELP', $MODULE)|escape:'html'}" aria-label="{vtranslate('LBL_HELP', $MODULE)|escape:'html'}"><i class="fa-regular fa-circle-question" aria-hidden="true"></i></button>
            </div>
        </form>
        <div class="ms-lg-auto">
            {include file='Pagination.tpl'|vtemplate_path:$MODULE SHOWPAGEJUMP=true CLASS_VIEW_ACTION='projectGanttActions' CLASS_VIEW_PAGING_INPUT='projectGanttPagingInput' CLASS_VIEW_PAGING_INPUT_SUBMIT='projectGanttPagingSubmit' CLASS_VIEW_BASIC_ACTION='projectGanttBasicAction'}
        </div>
    </div>
    {if $GANTT_PAGE.data}
        <div class="project-gantt-canvas border-top"></div>
    {elseif !$GANTT_PAGE.project_count}
        <p class="text-secondary p-3">{vtranslate('LBL_NO_RECORDS_FOUND', $MODULE)}</p>
    {/if}
</div>
