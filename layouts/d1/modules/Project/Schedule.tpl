{* Defalto CRM, IT-Solutions4You s.r.o. AGPL-3.0; see LICENSE-AGPLv3.txt. *}
<div class="container-fluid main-container main-container-Project">
    <div class="row">
        {include file='ModuleNavigator.tpl'|vtemplate_path:$MODULE}
        <div class="col-lg px-0 bg-body mb-lg-4 mx-lg-4 rounded overflow-hidden content-area">
            <div class="listViewModuleLinksJs">{include file='ModuleLinks.tpl'|vtemplate_path:$MODULE}</div>
            {include file='ScheduleContents.tpl'|vtemplate_path:$MODULE}
