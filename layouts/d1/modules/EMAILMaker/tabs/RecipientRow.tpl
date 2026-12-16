{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<div class="templateRecipientRow row g-2 mb-2">
    <div class="col-3">
        <select name="template_recipients[{$RECIPIENT_ROW_INDEX}][recipient_type]" class="form-select templateRecipientType" aria-label="{vtranslate('LBL_AUTOMATIC_RECIPIENTS', $MODULE)|escape}">
            <option value="cc" {if $RECIPIENT.recipient_type eq 'cc'}selected{/if}>{vtranslate('LBL_CC', $MODULE)}</option>
            <option value="bcc" {if $RECIPIENT.recipient_type eq 'bcc'}selected{/if}>{vtranslate('LBL_BCC', $MODULE)}</option>
            <option value="to" {if $RECIPIENT.recipient_type eq 'to'}selected{/if}>{vtranslate('LBL_TO', 'Core')}</option>
        </select>
    </div>
    <div class="col">
        <select name="template_recipients[{$RECIPIENT_ROW_INDEX}][choice]" class="form-select templateRecipientChoice" aria-label="{vtranslate('LBL_RECIPIENT_SOURCE', $MODULE)|escape}">
            {foreach from=$TEMPLATE_RECIPIENT_DATA.options key=CHOICE item=CHOICE_LABEL}
                <option value="{$CHOICE|escape}" {if $RECIPIENT.choice eq $CHOICE}selected{/if}>{$CHOICE_LABEL|escape}</option>
            {/foreach}
            {if $RECIPIENT.choice && !isset($TEMPLATE_RECIPIENT_DATA.options[$RECIPIENT.choice])}
                <option value="{$RECIPIENT.choice|escape}" selected>{vtranslate('LBL_NOT_ACCESSIBLE', 'Vtiger')}</option>
            {/if}
        </select>
    </div>
    <div class="col-auto">
        <span class="btn btn-outline-secondary cursorMove templateRecipientHandle me-1" title="{vtranslate('LBL_TO_PRIORITY_INFO', $MODULE)|escape}"><i class="fa fa-grip-vertical" aria-hidden="true"></i></span>
        <button type="button" class="btn btn-outline-danger removeTemplateRecipient" title="{vtranslate('LBL_DELETE', 'Vtiger')|escape}"><i class="fa fa-trash"></i></button>
    </div>
</div>
