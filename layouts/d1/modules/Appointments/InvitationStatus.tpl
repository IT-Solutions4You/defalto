{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<div class="js-invitation-status" data-record="{$INVITATION_DATA.record|escape}">
    <div class="small mb-2">
        {foreach from=$INVITATION_DATA.summary key=STATUS item=TOTAL}
            <span class="me-2">{vtranslate($INVITATION_DATA.labels[$STATUS], 'Appointments')|escape}: {$TOTAL}</span>
        {/foreach}
    </div>
    {foreach from=$INVITATION_DATA.invitees item=INVITEE}
        <div>{$INVITEE.name|escape}: {vtranslate($INVITEE.label, 'Appointments')|escape}</div>
    {/foreach}
    {if $INVITATION_DATA.canRespond}
        <div class="mt-2">{vtranslate('LBL_INVITATION_YOUR_RESPONSE', 'Appointments')|escape}</div>
        <div class="btn-group btn-group-sm mt-1">
            {foreach from=$INVITATION_DATA.labels key=STATUS item=LABEL}
                {if $STATUS neq ''}
                    <button type="button" class="btn btn-outline-primary js-invitation-answer {if $STATUS eq $INVITATION_DATA.status}active{/if}" data-answer="{$STATUS|escape}">{vtranslate($LABEL, 'Appointments')|escape}</button>
                {/if}
            {/foreach}
        </div>
        <button type="button" class="btn btn-sm btn-link js-invitation-proposal">{vtranslate('LBL_INVITATION_PROPOSE', 'Appointments')|escape}</button>
        <div class="js-invitation-proposal-form hide mt-2">
            <textarea class="form-control js-invitation-proposal-text" maxlength="1000" rows="3" aria-label="{vtranslate('LBL_INVITATION_PROPOSE', 'Appointments')|escape}"></textarea>
            <button type="button" class="btn btn-sm btn-primary mt-1 js-invitation-answer" data-answer="Proposal">{vtranslate('LBL_INVITATION_CONFIRM', 'Appointments')|escape}</button>
        </div>
    {/if}
</div>
