{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}

<div class="dashboardWidgetHeader text-secondary p-2" data-widget-module="Reporting" data-widget-id="{$WIDGET->get('id')}" data-widget-linkid="{$WIDGET->get('linkid')}" data-widget-url="{$WIDGET->getUrl()|escape:'html'}">
    {include file="dashboards/WidgetHeader.tpl"|vtemplate_path:$MODULE_NAME}
</div>
<div class="dashboardWidgetContent overflow-auto flex-grow-1 p-2">
    <form class="reportingDashboardConfiguration {if $CONFIGURATION.reportid}d-none{/if}">
        <label class="form-label" for="reportingDashboardReport{$WIDGET->get('id')}">{vtranslate('LBL_DASHBOARD_SELECT_REPORT', 'Reporting:Dashboard')}</label>
        <select class="form-select mb-2" id="reportingDashboardReport{$WIDGET->get('id')}" name="reportid" required>
            <option value="">{vtranslate('LBL_DASHBOARD_SELECT_REPORT', 'Reporting:Dashboard')}</option>
            {foreach from=$REPORTS key=REPORT_ID item=REPORT_NAME}
                <option value="{$REPORT_ID}" {if $CONFIGURATION.reportid eq $REPORT_ID}selected{/if}>{$REPORT_NAME|escape:'html'}</option>
            {/foreach}
        </select>
        <label class="form-label" for="reportingDashboardTitle{$WIDGET->get('id')}">{vtranslate('LBL_NAME')}</label>
        <input class="form-control mb-2" id="reportingDashboardTitle{$WIDGET->get('id')}" name="reportTitle" maxlength="255" value="{$CONFIGURATION.title|escape:'html'}">
        <label class="form-label" for="reportingDashboardDisplay{$WIDGET->get('id')}">{vtranslate('LBL_DISPLAY_TYPE')}</label>
        <select class="form-select mb-2" id="reportingDashboardDisplay{$WIDGET->get('id')}" name="reportDisplay">
            <option value="chart" {if $CONFIGURATION.display eq 'chart'}selected{/if}>{vtranslate('LBL_CHART', 'Reporting')}</option>
            <option value="table" {if $CONFIGURATION.display eq 'table'}selected{/if}>{vtranslate('LBL_DASHBOARD_TABLE', 'Reporting:Dashboard')}</option>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">{vtranslate('LBL_SAVE')}</button>
    </form>
    <div class="reportingDashboardResult {if !$CONFIGURATION.reportid}d-none{/if} {if $SHOW_CHART}h-100{/if}">
        {if $REPORT}
            {if $SHOW_CHART}
                <div class="reportingDashboardChart h-100">
                    {include file="ReportChart.tpl"|vtemplate_path:'Reporting' HIDE_CHART_TITLE=true CHART_FILL_WIDGET=true}
                </div>
            {else}
                <div class="reportingDashboardTable">
                    {include file="ReportTable.tpl"|vtemplate_path:'Reporting' TABLE_SCROLLABLE=true TABLE_GROUPS_COLLAPSIBLE=true TABLE_WRAPPER_CLASS='d-block'}
                </div>
            {/if}
        {else}
            <div class="alert alert-info mb-0">{vtranslate('LBL_DASHBOARD_REPORT_UNAVAILABLE', 'Reporting:Dashboard')}</div>
        {/if}
    </div>
</div>
<div class="dashBoardWidgetFooter widgeticons bg-body mt-auto">
    <div class="footerIcons p-2">
        <a class="me-2 text-secondary reportingDashboardSettings" href="#" title="{vtranslate('LBL_EDIT')}"><i class="fa fa-cog"></i></a>
        {if $REPORT}
            <a class="me-2 text-secondary" href="{$REPORT->getDetailViewUrl()|escape:'html'}" title="{vtranslate('LBL_DETAILS')}"><i class="fa fa-external-link"></i></a>
        {/if}
        {include file="dashboards/DashboardFooterIcons.tpl"|vtemplate_path:'Vtiger'}
    </div>
</div>
