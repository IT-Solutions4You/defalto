{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<main class="container-fluid px-3 px-lg-4 pb-5" id="defalto-style-guide">
    <header class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h1 class="h2 mb-2">Defalto Style Guide</h1>
            <p class="text-body-secondary mb-0">{vtranslate('LBL_HELP', 'Core:ColorPalette')}</p>
        </div>
    </header>
    <div class="core-style-layout">
        <aside class="core-style-palette" id="colors" aria-label="{vtranslate('LBL_TITLE', 'Core:ColorPalette')|escape:'html'}">
            {include file='ColorPalette.tpl'|vtemplate_path:'Core'}
        </aside>
        <div class="core-style-preview">
            <nav class="card border-0 shadow-sm mb-4" aria-label="Style Guide">
                <div class="card-body d-flex flex-wrap gap-2">
                    {foreach from=['buttons' => 'LBL_ACTIONS', 'alerts' => 'LBL_HISTORY', 'badges' => 'LBL_STATUS', 'forms' => 'LBL_EDIT', 'navigation' => 'LBL_DETAILS', 'content' => 'LBL_LIST_VIEW', 'feedback' => 'LBL_ACTIVITIES'] key=ANCHOR item=LABEL}
                        <a class="btn btn-sm btn-outline-secondary" href="#{$ANCHOR}">{vtranslate($LABEL, 'Core')}</a>
                    {/foreach}
                </div>
            </nav>
            <section class="card shadow-sm mb-4" aria-labelledby="guide-record-title">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <p class="text-body-secondary mb-1">{vtranslate('LBL_PREVIEW', 'Core:ColorPalette')}</p>
                            <h2 class="h4 mb-2" id="guide-record-title">Northwind Studio</h2>
                            <a href="#forms">office@example.com</a>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary"><i class="fa fa-pencil me-2" aria-hidden="true"></i>{vtranslate('LBL_EDIT', 'Core')}</button>
                            <button type="button" class="btn btn-primary"><i class="fa fa-plus me-2" aria-hidden="true"></i>{vtranslate('LBL_ADD_RECORD', 'Core')}</button>
                        </div>
                    </div>
                    <hr>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle">{vtranslate('LBL_COMPLETED', 'Core')}</span>
                        <span class="text-body-secondary">3/5</span>
                    </div>
                    <progress class="core-field-progress js-checklist-progress d-block w-100" max="5" value="3" aria-label="{vtranslate('LBL_PREVIEW', 'Core:ColorPalette')|escape:'html'}">3/5</progress>
                </div>
            </section>
            <section class="mb-4" id="buttons" aria-labelledby="buttons-title">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <h2 class="h4 mb-0" id="buttons-title">{vtranslate('LBL_ACTIONS', 'Core')}</h2>
        <div class="btn-group" role="group" aria-label=".btn size">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-style-guide-size="sm" aria-pressed="false">S</button>
            <button type="button" class="btn btn-outline-secondary btn-sm active" data-style-guide-size="" aria-pressed="true">M</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-style-guide-size="lg" aria-pressed="false">L</button>
        </div>
    </div>
    <div class="row g-3 core-style-buttons">
        {foreach from=$STYLE_VARIANTS item=VARIANT}
            <div class="col-12 col-xl-6">
                <article class="card shadow-sm h-100 {if $VARIANT.color eq 'light'}bg-dark text-white{/if}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between gap-3 mb-3"><h3 class="h6 mb-0">{$VARIANT.record}</h3><span class="text-{$VARIANT.color}"><i class="fa {$VARIANT.icon}" aria-hidden="true"></i></span></div>
                        <p class="text-body-secondary mb-4">{vtranslate($VARIANT.message, 'Core:ColorPalette')}</p>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="button" class="btn btn-{$VARIANT.color}"><i class="fa {$VARIANT.icon} me-2" aria-hidden="true"></i>{vtranslate($VARIANT.label, 'Core')}</button>
                            <button type="button" class="btn btn-outline-{$VARIANT.color}">{vtranslate('LBL_DETAILS', 'Core')}</button>
                        </div>
                        <details class="mt-3 border-top pt-3">
                            <summary class="text-body-secondary">{vtranslate('LBL_DETAILS', 'Core')}</summary>
                            {foreach from=$STYLE_STATES item=STATE}
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                                    <small class="text-body-secondary">{$STATE.label}</small>
                                    <div class="d-flex flex-wrap gap-2">
                                        {foreach from=['', '-outline'] item=KIND}
                                            <button type="button" class="btn btn{$KIND}-{$VARIANT.color} {$STATE.class}" {if $STATE.disabled}disabled{/if} {if $STATE.class eq 'active'}aria-pressed="true"{/if}>
                                                {if $STATE.loading}<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>{/if}{vtranslate($VARIANT.label, 'Core')}
                                            </button>
                                        {/foreach}
                                    </div>
                                </div>
                            {/foreach}
                        </details>
                    </div>
                </article>
            </div>
        {/foreach}
    </div>
</section>
            <section class="mb-4" id="alerts" aria-labelledby="alerts-title">
                <h2 class="h4 mb-3" id="alerts-title">{vtranslate('LBL_HISTORY', 'Core')}</h2>
                {foreach from=$STYLE_VARIANTS item=VARIANT}
                    <div class="alert alert-{$VARIANT.color} d-flex flex-wrap align-items-center gap-3" role="status">
                        <i class="fa {$VARIANT.icon}" aria-hidden="true"></i>
                        <div class="flex-grow-1"><strong class="d-block mb-1">{$VARIANT.record}</strong>{vtranslate($VARIANT.message, 'Core:ColorPalette')}</div>
                        <a href="#content" class="alert-link">{vtranslate('LBL_DETAILS', 'Core')}</a>
                    </div>
                {/foreach}
                <div class="alert alert-warning alert-dismissible fade show" role="status">
                    {vtranslate('LBL_EXAMPLE_WARNING', 'Core:ColorPalette')}
                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="{vtranslate('LBL_CLOSE', 'Core')|escape:'html'}"></button>
                </div>
            </section>
            <section class="mb-4" id="badges" aria-labelledby="badges-title">
    <h2 class="h4 mb-3" id="badges-title">{vtranslate('LBL_STATUS', 'Core')}</h2>
    <div class="row g-3">
        {foreach from=$STYLE_VARIANTS item=VARIANT}
            <div class="col-md-6"><article class="card h-100 {if $VARIANT.color eq 'light'}bg-dark text-white{/if}"><div class="card-body">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3"><h3 class="h6 mb-0">{$VARIANT.record}</h3><span class="badge rounded-pill text-bg-{$VARIANT.color}">12</span></div>
                <p class="small text-body-secondary">{vtranslate($VARIANT.message, 'Core:ColorPalette')}</p>
                <div class="d-flex flex-wrap gap-2"><span class="badge text-bg-{$VARIANT.color}">{vtranslate('LBL_STATUS', 'Core')}</span><span class="badge rounded-pill bg-{$VARIANT.color}-subtle text-{$VARIANT.color}-emphasis border border-{$VARIANT.color}-subtle">{vtranslate('LBL_ENABLED', 'Core')}</span><span class="badge bg-{$VARIANT.color}-subtle text-{$VARIANT.color}-emphasis border border-{$VARIANT.color}-subtle">12</span></div>
            </div></article></div>
        {/foreach}
    </div>
</section>
            <section class="mb-4" id="forms" aria-labelledby="forms-title">
                <h2 class="h4 mb-3" id="forms-title">{vtranslate('LBL_EDIT', 'Core')}</h2>
                <div class="card shadow-sm"><div class="card-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6"><label class="form-label" for="style-guide-text">{vtranslate('LBL_NAME', 'Core')}</label><input id="style-guide-text" type="text" class="form-control" value="Northwind Studio"></div>
                        <div class="col-md-6"><label class="form-label" for="style-guide-select">{vtranslate('LBL_STATUS', 'Core')}</label><select class="form-select" id="style-guide-select"><option>{vtranslate('LBL_ENABLED', 'Core')}</option><option>{vtranslate('LBL_DISABLED', 'Core')}</option></select></div>
                        <div class="col-md-6"><label class="form-label" for="style-guide-valid">{vtranslate('LBL_NAME', 'Core')}</label><input id="style-guide-valid" type="text" class="form-control is-valid" value="Northwind Studio" aria-describedby="style-guide-valid-feedback"><div class="valid-feedback d-block" id="style-guide-valid-feedback">{vtranslate('LBL_EXAMPLE_SUCCESS', 'Core:ColorPalette')}</div></div>
                        <div class="col-md-6"><label class="form-label" for="style-guide-invalid">{vtranslate('LBL_NAME', 'Core')}</label><input id="style-guide-invalid" type="text" class="form-control is-invalid" value="" aria-invalid="true" aria-describedby="style-guide-invalid-feedback"><div class="invalid-feedback d-block" id="style-guide-invalid-feedback">{vtranslate('LBL_EXAMPLE_WARNING', 'Core:ColorPalette')}</div></div>
                        <div class="col-md-6"><label class="form-label" for="style-guide-readonly">{vtranslate('LBL_NAME', 'Core')}</label><input id="style-guide-readonly" type="text" class="form-control" value="Northwind Studio" readonly></div>
                        <div class="col-md-6"><label class="form-label" for="style-guide-disabled">{vtranslate('LBL_NAME', 'Core')}</label><input id="style-guide-disabled" type="text" class="form-control" value="Northwind Studio" disabled></div>
                        <div class="col-12"><label class="form-label" for="style-guide-description">{vtranslate('LBL_DESCRIPTION', 'Core')}</label><textarea class="form-control" id="style-guide-description" rows="2">{vtranslate('LBL_EXAMPLE_INFO', 'Core:ColorPalette')}</textarea></div>
                    </div>
                    <div class="d-flex flex-wrap gap-4 mb-4">
                        {foreach from=['checkbox', 'radio', 'switch'] item=CONTROL}
                            <div><span class="d-block fw-semibold mb-2">{vtranslate('LBL_ENABLED', 'Core')}</span>
                                {foreach from=['off', 'on', 'disabled-off', 'disabled-on'] item=STATE}
                                    <div class="form-check {if $CONTROL eq 'switch'}form-switch{/if}">
                                        <input class="form-check-input" id="guide-{$CONTROL}-{$STATE}" type="{if $CONTROL eq 'radio'}radio{else}checkbox{/if}" {if $CONTROL eq 'radio'}name="guide-radio-{$STATE}"{/if} {if $CONTROL eq 'switch'}role="switch"{/if} {if $STATE eq 'on' or $STATE eq 'disabled-on'}checked{/if} {if $STATE eq 'disabled-on' or $STATE eq 'disabled-off'}disabled{/if}>
                                        <label class="form-check-label" for="guide-{$CONTROL}-{$STATE}">{vtranslate('LBL_ENABLED', 'Core')}</label>
                                    </div>
                                {/foreach}
                            </div>
                        {/foreach}
                    </div>
                    <div class="d-flex gap-2"><button class="btn btn-primary" type="button">{vtranslate('LBL_SAVE', 'Core')}</button><button class="btn btn-outline-secondary" type="button">{vtranslate('LBL_CANCEL', 'Core')}</button></div>
                </div></div>
            </section>
            <section class="mb-4" id="navigation" aria-labelledby="navigation-title">
                <h2 class="h4 mb-3" id="navigation-title">{vtranslate('LBL_DETAILS', 'Core')}</h2>
                <div class="card shadow-sm"><div class="card-body p-4">
                    {foreach from=['nav-tabs', 'nav-pills'] item=NAV}
                        <ul class="nav {$NAV} mb-4">
                            <li class="nav-item"><a class="nav-link active" href="#navigation" aria-current="page">{vtranslate('LBL_SUMMARY', 'Core')}</a></li>
                            <li class="nav-item"><a class="nav-link" href="#navigation">{vtranslate('LBL_DETAILS', 'Core')}</a></li>
                            <li class="nav-item"><a class="nav-link disabled" aria-disabled="true">{vtranslate('LBL_HISTORY', 'Core')}</a></li>
                        </ul>
                    {/foreach}
                    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="#navigation">Defalto</a></li><li class="breadcrumb-item"><a href="#navigation">Northwind Studio</a></li><li class="breadcrumb-item active" aria-current="page">{vtranslate('LBL_DETAILS', 'Core')}</li></ol></nav>
                    <nav aria-label="pagination"><ul class="pagination mb-0"><li class="page-item disabled"><a class="page-link" aria-disabled="true">{vtranslate('LBL_PREVIOUS', 'Core')}</a></li><li class="page-item active"><a class="page-link" href="#navigation" aria-current="page">1</a></li><li class="page-item"><a class="page-link" href="#navigation">2</a></li><li class="page-item"><a class="page-link" href="#navigation">{vtranslate('LBL_NEXT', 'Core')}</a></li></ul></nav>
                </div></div>
            </section>
            <section class="mb-4" id="content" aria-labelledby="content-title">
    <h2 class="h4 mb-3" id="content-title">{vtranslate('LBL_LIST_VIEW', 'Core')}</h2>
    <div class="card shadow-sm overflow-hidden">
        <div class="card-body border-bottom d-flex flex-wrap align-items-center gap-3">
            <div class="input-group flex-grow-1 core-style-search"><span class="input-group-text"><i class="fa fa-search" aria-hidden="true"></i></span><input type="search" class="form-control js-guide-search" aria-label="{vtranslate('LBL_SEARCH', 'Core')|escape:'html'}" placeholder="{vtranslate('LBL_SEARCH', 'Core')|escape:'html'}"></div>
            <button type="button" class="btn btn-primary"><i class="fa fa-plus me-2" aria-hidden="true"></i>{vtranslate('LBL_ADD_RECORD', 'Core')}</button>
            <div class="dropdown"><button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">{vtranslate('LBL_ACTIONS', 'Core')}</button><ul class="dropdown-menu"><li><button type="button" class="dropdown-item">{vtranslate('LBL_EDIT', 'Core')}</button></li><li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#guide-delete-dialog">{vtranslate('LBL_DELETE', 'Core')}</button></li><li><hr class="dropdown-divider"></li><li><span class="dropdown-item disabled">{vtranslate('LBL_DISABLED', 'Core')}</span></li></ul></div>
        </div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th><input type="checkbox" class="form-check-input js-guide-select-all" aria-label="{vtranslate('LBL_SELECT_ALL', 'Core')|escape:'html'}"></th><th>{vtranslate('LBL_NAME', 'Core')}</th><th>{vtranslate('LBL_STATUS', 'Core')}</th><th>{vtranslate('LBL_DESCRIPTION', 'Core')}</th><th>{vtranslate('LBL_ACTIONS', 'Core')}</th></tr></thead>
            <tbody>{foreach from=$STYLE_VARIANTS item=VARIANT}<tr class="js-guide-record"><td><input type="checkbox" class="form-check-input js-guide-select" aria-label="{$VARIANT.record}"></td><td><a href="#guide-record-title" class="fw-semibold">{$VARIANT.record}</a></td><td><span class="badge rounded-pill bg-{$VARIANT.color}-subtle text-{$VARIANT.color}-emphasis">{vtranslate('LBL_STATUS', 'Core')}</span></td><td>{vtranslate($VARIANT.message, 'Core:ColorPalette')}</td><td><button type="button" class="btn btn-sm btn-outline-secondary" title="{vtranslate('LBL_EDIT', 'Core')|escape:'html'}"><i class="fa fa-pencil" aria-hidden="true"></i><span class="visually-hidden">{vtranslate('LBL_EDIT', 'Core')}</span></button></td></tr>{/foreach}</tbody>
        </table></div>
        <div class="d-none p-5 text-center text-body-secondary js-guide-empty"><i class="fa fa-search fa-2x mb-3" aria-hidden="true"></i><p>{vtranslate('LBL_NO_RECORDS_FOUND', 'Core')}</p></div>
        <div class="card-footer bg-body d-flex justify-content-between align-items-center gap-3"><span class="text-body-secondary"><span class="js-guide-selected-count">0</span> / 8</span><nav aria-label="pagination"><ul class="pagination pagination-sm mb-0"><li class="page-item disabled"><span class="page-link">{vtranslate('LBL_PREVIOUS', 'Core')}</span></li><li class="page-item active"><a class="page-link" href="#content" aria-current="page">1</a></li><li class="page-item"><a class="page-link" href="#content">2</a></li><li class="page-item"><a class="page-link" href="#content">{vtranslate('LBL_NEXT', 'Core')}</a></li></ul></nav></div>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-md-6"><div class="card h-100"><div class="card-body"><h3 class="h6">{vtranslate('LBL_HISTORY', 'Core')}</h3><div class="list-group list-group-flush">{foreach from=$STYLE_VARIANTS item=VARIANT}<a href="#guide-record-title" class="list-group-item list-group-item-action d-flex align-items-center gap-3"><i class="fa {$VARIANT.icon} text-{$VARIANT.color}" aria-hidden="true"></i><div><span class="d-block fw-semibold">{$VARIANT.record}</span><small class="text-body-secondary">{vtranslate($VARIANT.message, 'Core:ColorPalette')}</small></div></a>{/foreach}<a class="list-group-item list-group-item-action active" href="#content">{vtranslate('LBL_DETAILS', 'Core')}</a><span class="list-group-item disabled">{vtranslate('LBL_DISABLED', 'Core')}</span></div></div></div></div>
        <div class="col-md-6"><div class="card h-100"><div class="card-body"><h3 class="h6 mb-3">{vtranslate('LBL_COMMENTS', 'Core')}</h3><div class="d-flex gap-3 mb-4"><span class="rounded-circle bg-primary-subtle text-primary-emphasis p-3 align-self-start"><i class="fa fa-user" aria-hidden="true"></i></span><div><strong>Northwind Studio</strong><p class="mt-2 text-body-secondary">{vtranslate('LBL_EXAMPLE_INFO', 'Core:ColorPalette')}</p></div></div><label class="form-label" for="guide-comment">{vtranslate('LBL_COMMENTS', 'Core')}</label><textarea class="form-control mb-3" id="guide-comment" rows="3"></textarea><div class="d-flex justify-content-end"><button type="button" class="btn btn-primary">{vtranslate('LBL_SEND', 'Core')}</button></div><hr><label for="guide-file" class="form-label">{vtranslate('LBL_UPLOAD', 'Core')}</label><input id="guide-file" type="file" class="form-control"></div></div></div>
    </div>
</section>
            <section class="mb-4" id="feedback" aria-labelledby="feedback-title">
    <h2 class="h4 mb-3" id="feedback-title">{vtranslate('LBL_ACTIVITIES', 'Core')}</h2>
    <div class="row g-3">
        {foreach from=$STYLE_VARIANTS item=VARIANT}
            <div class="col-md-6"><article class="card h-100"><div class="card-body">
                <div class="d-flex justify-content-between align-items-center gap-3 mb-3"><h3 class="h6 mb-0">{$VARIANT.record}</h3><i class="fa {$VARIANT.icon} text-{$VARIANT.color}" aria-hidden="true"></i></div>
                <p class="small text-body-secondary">{vtranslate($VARIANT.message, 'Core:ColorPalette')}</p>
                <div class="d-flex justify-content-between mb-2"><span>{vtranslate('LBL_STATUS', 'Core')}</span><span class="text-body-secondary">{$VARIANT.progress}%</span></div>
                <div class="progress mb-3" role="progressbar" aria-label="{$VARIANT.record}" aria-valuenow="{$VARIANT.progress}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-{$VARIANT.color}" style="width: {$VARIANT.progress}%"></div></div>
                <details><summary class="small text-body-secondary">{vtranslate('LBL_LOADING', 'Core')}</summary><div class="d-flex align-items-center gap-3 my-3"><span class="spinner-border spinner-border-sm text-{$VARIANT.color}" role="status"><span class="visually-hidden">{vtranslate('LBL_LOADING', 'Core')}</span></span><span class="spinner-grow spinner-grow-sm text-{$VARIANT.color}" aria-hidden="true"></span><span class="small">{vtranslate('LBL_LOADING', 'Core')}</span></div>{foreach from=['progress-bar-striped', 'progress-bar-striped progress-bar-animated'] item=PROGRESS_CLASS}<div class="progress mb-2" role="progressbar" aria-label="{$VARIANT.record} {$PROGRESS_CLASS}" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-{$VARIANT.color} {$PROGRESS_CLASS} w-75"></div></div>{/foreach}</details>
            </div></article></div>
        {/foreach}
        <div class="col-md-6"><div class="card h-100"><div class="card-body p-5 text-center text-body-secondary"><i class="fa fa-inbox fa-2x mb-3" aria-hidden="true"></i><h3 class="h6">{vtranslate('LBL_NO_DATA', 'Core')}</h3><button type="button" class="btn btn-outline-primary mt-3">{vtranslate('LBL_ADD_RECORD', 'Core')}</button></div></div></div>
        <div class="col-md-6"><div class="card h-100"><div class="card-body p-4" role="status"><span class="visually-hidden">{vtranslate('LBL_LOADING', 'Core')}</span><div class="placeholder-glow mb-4"><span class="placeholder col-5"></span><span class="placeholder col-8"></span><span class="placeholder col-6"></span></div><button type="button" class="btn btn-primary" disabled><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>{vtranslate('LBL_LOADING', 'Core')}</button></div></div></div>
    </div>
</section>
        </div>
    </div>
<div class="modal fade" id="guide-delete-dialog" tabindex="-1" aria-labelledby="guide-delete-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h5" id="guide-delete-title">{vtranslate('LBL_DELETE', 'Core')}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{vtranslate('LBL_CLOSE', 'Core')|escape:'html'}"></button></div><div class="modal-body"><p>{vJSTranslate('LBL_DELETE_CONFIRMATION', 'Core')|escape:'html'}</p><span class="text-body-secondary">Northwind Studio</span></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{vtranslate('LBL_CANCEL', 'Core')}</button><button type="button" class="btn btn-danger" data-bs-dismiss="modal">{vtranslate('LBL_DELETE', 'Core')}</button></div></div></div></div>
</main>
