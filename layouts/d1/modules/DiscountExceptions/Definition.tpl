{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="discountExceptionDefinition bg-body rounded p-3" data-record="{$RECORD_ID}">
        <div class="text-secondary mb-3">{vtranslate('LBL_DEFINITION_HELP', $MODULE)}</div>
        <div class="table-responsive">
            <table class="table table-borderless align-middle mb-0">
                <thead>
                    <tr class="border-bottom">
                        <th>{vtranslate('LBL_ITEM_TYPE', $MODULE)}</th>
                        <th class="w-25">{vtranslate('LBL_ITEM', $MODULE)}</th>
                        <th class="text-end">{vtranslate('LBL_DISCOUNT', $MODULE)}</th>
                        <th>{vtranslate('LBL_VALID_FROM', $MODULE)}</th>
                        <th>{vtranslate('LBL_VALID_TO', $MODULE)}</th>
                        <th class="text-end">{vtranslate('LBL_MIN_QUANTITY', $MODULE)}</th>
                        {if $IS_DEFINITION_EDITABLE}<th></th>{/if}
                    </tr>
                </thead>
                <tbody class="discountExceptionRows">
                    {foreach from=$EXCEPTION_ITEMS item=ROW}
                        {if $IS_DEFINITION_EDITABLE}
                            {include file='DefinitionRow.tpl'|vtemplate_path:$MODULE}
                        {else}
                            <tr class="border-bottom">
                                <td>{vtranslate("SINGLE_{$ROW['item_module']}", $ROW['item_module'])}</td>
                                <td class="text-break">{$ROW['label']|escape:'html'}</td>
                                <td class="text-end">{$ROW['discount']|escape:'html'} %</td>
                                <td>{$ROW['valid_from']|escape:'html'}</td>
                                <td>{$ROW['valid_to']|escape:'html'}</td>
                                <td class="text-end">{$ROW['min_quantity']|escape:'html'}</td>
                            </tr>
                        {/if}
                    {/foreach}
                </tbody>
            </table>
        </div>
        <div class="text-secondary text-center p-3 discountExceptionEmpty {if !empty($EXCEPTION_ITEMS)}hide{/if}">{vtranslate('LBL_NO_ITEMS', $MODULE)}</div>
        {if $IS_DEFINITION_EDITABLE}
            <template class="discountExceptionTemplate">
                {include file='DefinitionRow.tpl'|vtemplate_path:$MODULE ROW=['id' => 0, 'item_module' => 'Products', 'productid' => '', 'label' => '', 'discount' => '', 'valid_from' => '', 'valid_to' => '', 'min_quantity' => '']}
            </template>
            <div class="d-flex pt-3">
                <button type="button" class="btn btn-outline-secondary discountExceptionAdd"><i class="fa fa-plus me-2"></i>{vtranslate('LBL_ADD_ITEM', $MODULE)}</button>
                <button type="button" class="btn btn-primary active ms-auto discountExceptionSave">{vtranslate('LBL_SAVE', $MODULE)}</button>
            </div>
        {/if}
    </div>
{/strip}
