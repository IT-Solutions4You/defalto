{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <form class="js-assignee-group-form">
            <div class="modal-header">
                <h4 class="modal-title">{vtranslate('LBL_ADD_GROUP', 'Core')}</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{vtranslate('LBL_CLOSE', 'Core')|escape}"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">{vtranslate('LBL_GROUP_NAME', 'Settings:Groups')} *</label>
                <input type="text" name="groupname" class="form-control mb-3" maxlength="100" data-rule-required="true" />
                <label class="form-label">{vtranslate('LBL_DESCRIPTION', 'Core')}</label>
                <input type="text" name="description" class="form-control mb-3" />
                <label class="form-label">{vtranslate('LBL_GROUP_MEMBERS', 'Settings:Groups')} *</label>
                {if !$GROUP_IS_ADMIN}<input type="hidden" name="members[]" value="{$GROUP_CURRENT_USER|escape}" />{/if}
                <select name="members[]" class="select2 inputElement" multiple="multiple" {if $GROUP_IS_ADMIN}data-rule-required="true"{/if}>
                    {foreach from=$GROUP_MEMBERS key=MEMBER_TYPE item=MEMBERS}
                        <optgroup label="{vtranslate($MEMBER_TYPE, 'Settings:Groups')|escape}">
                            {foreach from=$MEMBERS key=MEMBER_ID item=MEMBER_NAME}
                                <option value="{$MEMBER_ID|escape}" {if $MEMBER_ID eq $GROUP_CURRENT_USER}selected="selected" {if !$GROUP_IS_ADMIN}disabled="disabled"{/if}{/if}>{$MEMBER_NAME|escape}</option>
                            {/foreach}
                        </optgroup>
                    {/foreach}
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">{vtranslate('LBL_CANCEL', 'Core')}</button>
                <button type="submit" class="btn btn-primary active">{vtranslate('LBL_SAVE', 'Core')}</button>
            </div>
        </form>
    </div>
</div>
{/strip}
