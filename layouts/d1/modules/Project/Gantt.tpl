{**
 * This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Copyright (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<div class="container-fluid main-container main-container-Project">
    <div class="row">
        {include file='ModuleNavigator.tpl'|vtemplate_path:$MODULE}
        <div class="project-gantt col-lg px-0 bg-body mb-lg-4 mx-lg-4 rounded overflow-hidden content-area" role="region" aria-label="{vtranslate('LBL_GANTT_VIEW', $MODULE)|escape:'html'}">
            <div class="listViewModuleLinksJs">
                {include file='ModuleLinks.tpl'|vtemplate_path:$MODULE}
            </div>
            <input type="hidden" id="projectGanttList" name="viewname" value="{$GANTT_LIST_ID}">
            <div class="project-gantt-results" aria-live="polite">{include file='GanttContents.tpl'|vtemplate_path:$MODULE}</div>
