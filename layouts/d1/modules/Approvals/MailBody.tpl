{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{* E-mail of the approval process (Approvals_Mail_Model): tables with inline styles for e-mail clients *}
{strip}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F5F8;font-family:Arial,Helvetica,sans-serif;color:#1B2430;">
<tr><td align="center" style="padding:20px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border-radius:6px;">
    <tr><td style="padding:18px 28px;border-bottom:3px solid {$MAIL['accent']};">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
            <td style="font-size:20px;font-weight:bold;color:{$MAIL['accent']};">
                {if $MAIL['logo']}<img src="{$MAIL['logo']|escape}" alt="{$MAIL['company']|escape}" style="max-height:40px;max-width:220px;border:0;display:block;">{else}{$MAIL['company']|escape}{/if}
            </td>
            <td align="right" style="font-size:11px;color:#6B7684;text-transform:uppercase;letter-spacing:1px;">{$MAIL['header']|escape}</td>
        </tr></table>
    </td></tr>
    <tr><td style="padding:24px 28px 6px;">
        <span style="display:inline-block;background:{$MAIL['badge_bg']};color:{$MAIL['badge_color']};font-size:12px;font-weight:bold;padding:4px 10px;border-radius:12px;">{$MAIL['badge']|escape}</span>
        <div style="font-size:20px;font-weight:bold;padding:12px 0 4px;">{$MAIL['title']|escape}</div>
        {if $MAIL['name']}<div style="font-size:14px;color:#3E4A59;">{$MAIL['name']|escape}</div>{/if}
        <div style="font-size:14px;color:#3E4A59;padding-top:14px;line-height:1.5;">{$MAIL['text']}</div>
    </td></tr>
    {if !empty($MAIL['summary'])}
        <tr><td style="padding:14px 28px 4px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7FA;border-radius:4px;font-size:13px;">
                {foreach from=$MAIL['summary'] item=MAIL_PAIR}
                    <tr>
                        {foreach from=$MAIL_PAIR item=MAIL_ITEM}
                            <td width="50%" style="padding:10px 14px;vertical-align:top;"><div style="font-size:11px;color:#6B7684;text-transform:uppercase;">{$MAIL_ITEM['label']|escape}</div><b>{$MAIL_ITEM['value']|escape}</b></td>
                        {/foreach}
                    </tr>
                {/foreach}
            </table>
        </td></tr>
    {/if}
    {if !empty($MAIL['rows'])}
        <tr><td style="padding:18px 28px 4px;">
            <div style="font-size:12px;font-weight:bold;color:#6B7684;text-transform:uppercase;padding-bottom:6px;">{$MAIL['rows_title']|escape}</div>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;border-collapse:collapse;">
                <tr style="color:#6B7684;font-size:11px;text-transform:uppercase;">
                    <td style="padding:6px 0;border-bottom:1px solid #D9E0EA;">{$MAIL['col_product']|escape}</td>
                    <td align="right" style="padding:6px 0;border-bottom:1px solid #D9E0EA;">{$MAIL['col_discount']|escape}</td>
                    <td align="right" style="padding:6px 0 6px 12px;border-bottom:1px solid #D9E0EA;">{$MAIL['col_limit']|escape}</td>
                </tr>
                {foreach from=$MAIL['rows'] item=MAIL_ROW}
                    <tr>
                        <td style="padding:9px 8px 9px 0;border-bottom:1px solid #EEF1F5;line-height:1.4;"><b>{$MAIL_ROW['product']|escape}</b>{if $MAIL_ROW['limit_source']}<br><span style="color:#6B7684;font-size:12px;">{$MAIL['col_limit_source']|escape}: {$MAIL_ROW['limit_source']|escape}</span>{/if}</td>
                        <td align="right" style="padding:9px 0;border-bottom:1px solid #EEF1F5;color:#B42318;font-weight:bold;white-space:nowrap;">{$MAIL_ROW['discount']|escape}</td>
                        <td align="right" style="padding:9px 0 9px 12px;border-bottom:1px solid #EEF1F5;white-space:nowrap;">{$MAIL_ROW['limit']|escape}</td>
                    </tr>
                {/foreach}
            </table>
        </td></tr>
    {elseif $MAIL['reason']}
        <tr><td style="padding:14px 28px 4px;font-size:13px;line-height:1.5;">
            <div style="font-size:11px;color:#6B7684;text-transform:uppercase;padding-bottom:2px;">{$MAIL['reason_title']|escape}</div>{$MAIL['reason']|escape|nl2br}
        </td></tr>
    {/if}
    {if $MAIL['note']}
        <tr><td style="padding:14px 28px 4px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7FA;border-left:3px solid {$MAIL['accent']};font-size:13px;">
                <tr><td style="padding:12px 14px;line-height:1.5;"><div style="font-size:11px;color:#6B7684;text-transform:uppercase;padding-bottom:2px;">{$MAIL['note_title']|escape}</div>{$MAIL['note']|escape|nl2br}</td></tr>
            </table>
        </td></tr>
    {/if}
    {if $MAIL['comment']}
        <tr><td style="padding:14px 28px 4px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7FA;border-left:3px solid {$MAIL['badge_color']};font-size:13px;">
                <tr><td style="padding:12px 14px;line-height:1.5;"><div style="font-size:11px;color:#6B7684;text-transform:uppercase;padding-bottom:2px;">{$MAIL['comment_title']|escape}</div>{$MAIL['comment']|escape|nl2br}</td></tr>
            </table>
        </td></tr>
    {/if}
    <tr><td align="center" style="padding:24px 28px 10px;">
        <a href="{$MAIL['url']|escape}" style="display:inline-block;background:{$MAIL['accent']};color:#FFFFFF;text-decoration:none;font-size:15px;font-weight:bold;padding:12px 28px;border-radius:4px;">{$MAIL['button']|escape}</a>
        {if $MAIL['info']}<div style="font-size:12px;color:#6B7684;padding-top:10px;">{$MAIL['info']|escape}</div>{/if}
    </td></tr>
    <tr><td style="padding:16px 28px;border-top:1px solid #EEF1F5;font-size:11px;color:#8A94A3;line-height:1.5;">{$MAIL['footer']|escape}</td></tr>
</table>
</td></tr>
</table>
{/strip}
