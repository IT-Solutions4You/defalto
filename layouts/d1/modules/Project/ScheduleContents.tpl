{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<section class="project-schedule rounded" data-bs-theme="light" data-schedule="{$SCHEDULE_JSON|escape:'html'}">
    <div class="project-schedule-workspace px-3 pb-3{if $SCHEDULE_EMBEDDED} pt-3{/if}">
        <div class="schedule-toolbar d-flex flex-wrap gap-2 align-items-center mb-3">
            {include file='AssigneeSelect.tpl'|vtemplate_path:'Core' ASSIGNEE_OPTIONS=$SCHEDULE_ASSIGNEES ASSIGNEE_CLASS='project-schedule-filter-owner'}
            <div class="schedule-status-filter input-group w-auto">
                <span class="input-group-text"><i class="fa fa-filter" aria-hidden="true"></i></span>
                <select class="project-schedule-filter-status form-select" aria-label="{vtranslate('LBL_STATUS')|escape:'html'}"><option value="">{vtranslate('LBL_STATUS')}: {vtranslate('LBL_ALL')}</option></select>
            </div>
        </div>
        <div class="schedule-feedback small mb-2" role="status" aria-live="polite"></div>
        <div class="schedule-calendar"></div>
    </div>
</section>
