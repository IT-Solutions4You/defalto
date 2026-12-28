{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="modal-dialog modelContainer">
        <div class="modal-content">
            {assign var=HEADER_TITLE value={vtranslate('LBL_TRANSFER_OWNERSHIP', $MODULE)}}
            {include file="ModalHeader.tpl"|vtemplate_path:$MODULE TITLE=$HEADER_TITLE}
            <form class="form-horizontal" id="transferOwner" method="post">
                <input type="hidden" name="module" value="{$MODULE}">
                <input type="hidden" name="action" value="SaveAjax">
                <input type="hidden" name="mode" value="transferOwner">
                <div class="modal-body">
                    {if $USERS_MODEL}
                        <div>
                            <label for="transferOwnerRecord" class="form-label">{vtranslate('LBL_TRANSFER_OWNERSHIP_TO_USER', $MODULE)}</label>
                            <div>
                                <select id="transferOwnerRecord" class="select2 w-100" name="record" required>
                                    {foreach from=$USERS_MODEL key=USER_ID item=USER_MODEL}
                                        <option value="{$USER_ID}">{Core_Utils_Helper::getDecodedSafeHtml($USER_MODEL->getDisplayName())}</option>
                                    {/foreach}
                                </select>
                            </div>
                        </div>
                    {else}
                        <div class="alert alert-info mb-0" role="status">{vtranslate('LBL_NO_OTHER_ACTIVE_ADMIN', $MODULE)}</div>
                    {/if}
                </div>
                {if $USERS_MODEL}
                    {include file='ModalFooter.tpl'|@vtemplate_path:$MODULE}
                {else}
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">{vtranslate('LBL_CLOSE', $MODULE)}</button>
                    </div>
                {/if}
            </form>
        </div>
    </div>
{/strip}

