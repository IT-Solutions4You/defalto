{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="modal-dialog">
        <div class="modal-content">
            <form class="portalInvitationForm" data-record="{$RECORD_ID}">
                {assign var=TITLE value=vtranslate('LBL_SEND_PORTAL_INVITATION', $MODULE)}
                {include file='ModalHeader.tpl'|vtemplate_path:$MODULE}
                <div class="modal-body">
                    <p>{vtranslate('LBL_PORTAL_INVITATION_INFO', $MODULE)}</p>
                    <label class="form-label" for="portalInvitationLanguage">{vtranslate('LBL_PORTAL_INVITATION_LANGUAGE', $MODULE)}</label>
                    <select class="form-select" id="portalInvitationLanguage" name="language">
                        {foreach $LANGUAGES as $LANGUAGE_CODE => $LANGUAGE_LABEL}
                            <option value="{$LANGUAGE_CODE}"{if $LANGUAGE_CODE eq $SELECTED_LANGUAGE} selected{/if}>{$LANGUAGE_LABEL}</option>
                        {/foreach}
                    </select>
                </div>
                {assign var=BUTTON_NAME value=vtranslate('LBL_PORTAL_INVITATION_SEND', $MODULE)}
                {include file='ModalFooter.tpl'|vtemplate_path:$MODULE}
            </form>
        </div>
    </div>
{/strip}
