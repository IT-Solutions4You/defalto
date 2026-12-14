{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f5f6fa;font-family:Arial,sans-serif;color:#212529">
    <tr><td align="center" style="padding:24px 12px">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border:1px solid #dee2e6;border-radius:16px">
            {if !$TEMPLATE_BODY || $IS_CANCELLED}
                <tr><td style="padding:24px;background:#f8f9fa;color:#212529;border-radius:15px 15px 0 0">
                    {if $IS_CANCELLED}<p style="margin:0 0 8px;color:#842029;font-weight:bold">{$LABELS.cancelled|escape}</p>{/if}
                    <h2 style="margin:0;font-size:25px;line-height:1.3">{$EVENT_INFO.subject|escape}</h2>
                </td></tr>
            {/if}
            <tr><td style="padding:24px;line-height:1.55">
                {if $TEMPLATE_BODY}
                    {$TEMPLATE_BODY}
                {else}
                    <p style="margin:0 0 6px;font-size:17px"><strong>{$EVENT_INFO.dates|escape}</strong> {$EVENT_INFO.zone|escape}</p>
                    {if $EVENT_INFO.location}<p style="margin:0 0 6px">{$EVENT_INFO.location|escape}</p>{/if}
                    <p style="margin:0;color:#495057">{$LABELS.organizer|escape}: {$EVENT_INFO.organizer|escape}</p>
                    {if $EVENT_INFO.description}<p style="margin:18px 0 0;word-wrap:break-word">{$EVENT_INFO.description|escape|nl2br}</p>{/if}
                {/if}
                {if $DOCUMENTS_IN_CRM ne ''}
                    <p style="margin:12px 0 0;color:#6c757d">{$LABELS.documentsInCrm|escape}: {$DOCUMENTS_IN_CRM|escape}</p>
                {/if}
            </td></tr>
            {if !$IS_CANCELLED}
                <tr><td style="padding:20px 24px;border-top:1px solid #dee2e6">
                    {if $IS_ORGANIZER}
                        <p style="margin:0;color:#495057">{$LABELS.isOrganizer|escape}</p>
                    {else}
                        <p style="margin:0 0 8px;font-size:17px"><strong>{$LABELS.question|escape}</strong></p>
                        {foreach from=$RESPONSE_LINKS key=ANSWER item=RESPONSE_URL}
                            {if $ANSWER eq 'Proposal'}<br>{/if}
                            <a href="{$RESPONSE_URL|escape}" style="display:inline-block;margin:4px 4px 4px 0;padding:11px 15px;border:1px solid #345ac5;border-radius:8px;font-weight:bold;line-height:20px;text-decoration:none;{if $ANSWER eq 'Accepted'}background:#345ac5;color:#ffffff{else}background:#ffffff;color:#345ac5{/if}">{$LABELS[$ANSWER]|escape}</a>
                        {/foreach}
                    {/if}
                </td></tr>
            {/if}
        </table>
    </td></tr>
</table>
