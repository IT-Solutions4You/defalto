{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{* Reference picker (autocomplete, popup, clear) of the exception modal: REFERENCE_NAME, REFERENCE_MODULE, REFERENCE_ID, REFERENCE_LABEL *}
{strip}
    <div class="fieldValue">
        <div class="referencefield-wrapper {if $REFERENCE_ID}selected{/if}">
            <input name="popupReferenceModule" type="hidden" value="{$REFERENCE_MODULE}"/>
            <div class="input-group flex-nowrap">
                <input id="{$REFERENCE_NAME}_display" name="{$REFERENCE_NAME}_display" type="text" class="autoComplete inputElement form-control rounded-start" value="{$REFERENCE_LABEL|escape:'html'}" placeholder="{vtranslate('LBL_TYPE_SEARCH', 'Vtiger')}" {if $REFERENCE_ID}readonly="readonly" disabled="disabled"{/if}/>
                <input name="{$REFERENCE_NAME}" type="hidden" value="{$REFERENCE_ID}" class="sourceField"/>
                <a href="#" class="clearReferenceSelection input-group-text {if !$REFERENCE_ID}hide{/if}"><i class="fa fa-xmark"></i></a>
                <span class="input-group-addon relatedPopup cursorPointer input-group-text" title="{vtranslate('LBL_SELECT', 'Vtiger')}"><i class="fa fa-search"></i></span>
            </div>
        </div>
    </div>
{/strip}
