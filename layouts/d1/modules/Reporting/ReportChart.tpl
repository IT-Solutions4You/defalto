{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="reportingChartContainer {if !empty($CHART_FILL_WIDGET)}h-100{/if}">
        {if empty($HIDE_CHART_TITLE)}
        <div class="border-bottom pb-3 mb-3">
            <h4 class="m-0">
                <i class="fa-solid fa-chart-column text-secondary me-2"></i>
                {vtranslate('LBL_CHART', $MODULE_NAME)}
            </h4>
        </div>
        {/if}
        {if $HAS_CHART_DATA}
            <textarea class="reportingChartData visually-hidden">{$CHART_DATA_JSON}</textarea>
            <div class="reportingChart {if !empty($CHART_FILL_WIDGET)}position-relative w-100 h-100{else}ratio ratio-21x9{/if}">
                <canvas {if !empty($CHART_FILL_WIDGET)}class="position-absolute top-0 start-0 w-100 h-100"{/if} aria-label="{vtranslate('LBL_CHART', $MODULE_NAME)}" role="img"></canvas>
            </div>
        {else}
            <div class="alert alert-info mb-0">{vtranslate('LBL_NO_CHART_DATA', $MODULE_NAME)}</div>
        {/if}
    </div>
{/strip}
