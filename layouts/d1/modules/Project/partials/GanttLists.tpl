{**
 * This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Copyright (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<div class="dropdown col project-gantt-lists">
    <button type="button" class="btn p-0 border-0 overflow-hidden w-25vw-max text-secondary" data-bs-toggle="dropdown" title="{$GANTT_LIST_LABEL|escape:'html'}" aria-expanded="false">
        <span class="d-flex align-items-center">
            <span class="current-filter-name text-truncate filter-name fs-5 d-none d-sm-inline">{$GANTT_LIST_LABEL|escape:'html'}</span>
            <i class="fa-solid fa-chevron-down ms-2" aria-hidden="true"></i>
        </span>
    </button>
    <div class="dropdown-menu w-30rem position-absolute">
        <div class="dropdown-header">
            <input type="search" class="form-control" data-gantt-list-search aria-label="{vtranslate('LBL_FILTER', $MODULE)|escape:'html'}">
        </div>
        <div class="overflow-auto h-25vh-max customViewsContainer">
            {include file="partials/CustomViewGroups.tpl"|vtemplate_path:$MODULE VIEW_GROUPS=$GANTT_LISTS VIEW_RECORDS_TEMPLATE="partials/GanttListRecords.tpl"}
        </div>
    </div>
</div>
