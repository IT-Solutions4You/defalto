{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<section id="core-color-palette" data-invalid="{vtranslate('LBL_INVALID', 'Core:ColorPalette')|escape:'html'}">
    <header class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h2 class="h5 mb-0">{vtranslate('LBL_TITLE', 'Core:ColorPalette')}</h2>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-outline-secondary js-palette-reset-all" type="button">{vtranslate('LBL_RESET_ALL', 'Core:ColorPalette')}</button>
                </div>
            </div>
        </div>
    </header>
    {foreach from=$COLOR_GROUPS item=GROUP}
        <section class="mb-4 js-palette-group" aria-labelledby="palette-{$GROUP.label}">
            <h3 class="h6 mb-3" id="palette-{$GROUP.label}">{vtranslate($GROUP.label, 'Core:ColorPalette')}</h3>
            <div class="row g-3">
                {foreach from=$GROUP.colors item=COLOR}
                    <div class="col-12 js-palette-column">
                        <div class="card h-100 js-palette-color" data-variable="{$COLOR.variable|escape:'html'}" data-rgb-variable="{$COLOR.rgb_variable|escape:'html'}">
                            <div class="core-palette-swatch rounded-top js-palette-swatch"></div>
                            <div class="card-body">
                                <label class="d-block text-break mb-3" for="palette-{$COLOR.variable|escape:'html'}"><code>{$COLOR.variable|escape:'html'}</code></label>
                                <code class="d-block text-break text-body-secondary small mb-2">{$COLOR.definition|escape:'html'}</code>
                                <div class="d-flex gap-2 align-items-start mb-2">
                                    <input type="color" class="form-control form-control-color js-palette-picker" aria-label="{$COLOR.variable|escape:'html'}" disabled>
                                    <input type="text" class="form-control font-monospace js-palette-value" id="palette-{$COLOR.variable|escape:'html'}" spellcheck="false" pattern="#[0-9a-fA-F]{literal}{6}([0-9a-fA-F]{2})?{/literal}" maxlength="9" disabled>
                                    <button type="button" class="btn btn-outline-secondary js-palette-reset">{vtranslate('LBL_RESET', 'Core:ColorPalette')}</button>
                                </div>
                                <div class="invalid-feedback js-palette-error">{vtranslate('LBL_INVALID', 'Core:ColorPalette')}</div>
                                <small class="text-body-secondary">{vtranslate('LBL_ORIGINAL', 'Core:ColorPalette')}: <code class="js-palette-original"></code></small>
                            </div>
                        </div>
                    </div>
                {/foreach}
            </div>
        </section>
    {/foreach}
</section>
