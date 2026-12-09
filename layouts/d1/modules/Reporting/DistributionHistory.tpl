{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
<div class="modal-dialog modal-xl">
<div class="modal-content">
    <div class="modal-header">
        <h4 class="modal-title">{$REPORT->getName()|escape} — {vtranslate('LBL_DELIVERY_HISTORY', $DISTRIBUTION_LANGUAGE)}</h4>
        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="dropdown position-static">
                <button type="button" class="btn btn-link text-secondary p-0" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{vtranslate('LBL_INFO', 'Core')|escape}">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end w-30rem mw-100 p-3 text-body-secondary text-wrap">
                    {vtranslate('LBL_INTERRUPTED_HELP', $DISTRIBUTION_LANGUAGE)}
                </div>
            </div>
            <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="{vtranslate('LBL_CLOSE', 'Core')|escape}"></button>
        </div>
    </div>
    <div class="modal-body">
    <div class="summary-table no-border mb-3">
        <div class="container-fluid">
            <div class="summaryViewEntries row align-items-center py-2">
                <div class="col-lg-4 fieldLabel">
                    <label class="d-block w-100 muted text-break">{vtranslate('LBL_NEXT_RUN', $DISTRIBUTION_LANGUAGE)}</label>
                </div>
                <div class="col-lg-8 fieldValue">
                    <div class="row align-items-center">
                        <div class="col fw-semibold value text-break-all">{$NEXT_RUN|escape}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr class="reportingTableHeader bg-body-secondary text-secondary border-bottom">
                    {foreach ['LBL_TIME', 'LBL_SOURCE', 'LBL_RECIPIENTS', 'LBL_STATUS', 'LBL_RESULT'] as $label}
                        <th class="reportingTableHeaderCell bg-body-secondary text-secondary text-nowrap" scope="col">{vtranslate($label, $DISTRIBUTION_LANGUAGE)}</th>
                    {/foreach}
                </tr>
            </thead>
            <tbody>
                {foreach $HISTORY as $row}
                    <tr class="reportingTableRecord border-bottom">
                        <td class="reportingTableCell text-nowrap">{$row.created_at|escape}</td>
                        <td class="reportingTableCell text-nowrap">{vtranslate($row.source, $DISTRIBUTION_LANGUAGE)}</td>
                        <td class="reportingTableCell text-nowrap">{$row.address|escape}</td>
                        <td class="reportingTableCell text-nowrap">{vtranslate($row.status, $DISTRIBUTION_LANGUAGE)}</td>
                        <td class="reportingTableCell text-break">
                            {$row.message|escape}
                            {if $row.email_id}<a class="d-inline-block ms-2" href="index.php?module=ITS4YouEmails&amp;view=Detail&amp;record={$row.email_id}">{vtranslate('SINGLE_Emails', 'Core')} #{$row.email_id}</a>{/if}
                        </td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="5" class="text-secondary">{vtranslate('LBL_NO_RECORDS_FOUND', 'Core')}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{vtranslate('LBL_CLOSE', 'Core')}</button>
    </div>
</div>
</div>
{/strip}
