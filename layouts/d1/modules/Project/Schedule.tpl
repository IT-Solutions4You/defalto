{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<div class="container-fluid main-container main-container-Project">
    <div class="row">
        {include file='ModuleNavigator.tpl'|vtemplate_path:$MODULE}
        <div class="col-lg px-0 bg-body mb-lg-4 mx-lg-4 rounded overflow-hidden content-area">
            <div class="listViewModuleLinksJs">{include file='ModuleLinks.tpl'|vtemplate_path:$MODULE}</div>
            {include file='ScheduleContents.tpl'|vtemplate_path:$MODULE}
