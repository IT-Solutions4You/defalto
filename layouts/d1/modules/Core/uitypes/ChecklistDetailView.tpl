{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}

{assign var=CHECKLIST_DRAFT_STATES value=''}
{assign var=CHECKLIST_RECORD_ID value=$RECORD->getId()}
{if !empty($CHECKLIST_FORM) && isset($MODE) && $MODE === ''}
    {assign var=CHECKLIST_RECORD_ID value=0}
{/if}
{if isset($REQUEST_INSTANCE)}
    {assign var=CHECKLIST_DRAFTS value=$REQUEST_INSTANCE->get('checklist_drafts', [])}
    {if is_array($CHECKLIST_DRAFTS) && isset($CHECKLIST_DRAFTS[$FIELD_MODEL->getName()])}
        {assign var=CHECKLIST_DRAFT_STATES value=$CHECKLIST_DRAFTS[$FIELD_MODEL->getName()]}
    {/if}
{/if}
{assign var=CHECKLIST_CONTEXT value=$FIELD_MODEL->getUITypeModel()->getChecklistContext($CHECKLIST_RECORD_ID, $CHECKLIST_DRAFT_STATES)}
{assign var=CHECKLIST_EDITABLE value=$CHECKLIST_CONTEXT.editable}
<div class="js-checklists fw-normal" data-record="{$CHECKLIST_RECORD_ID}" data-field="{$FIELD_MODEL->getId()}"
     data-revision="{$CHECKLIST_CONTEXT.checklist.revision|escape:'html'}"
     data-invalid-text="{vtranslate('LBL_CHECKLIST_INVALID_TEXT','Core')|escape:'html'}"
     data-saved="{vtranslate('LBL_CHECKLIST_SAVED','Core')|escape:'html'}">
    {if !empty($CHECKLIST_FORM) && $FIELD_MODEL->isEditable() && !$FIELD_MODEL->isRecordActionLocked()}
        {if $CHECKLIST_CONTEXT.editable || !$CHECKLIST_RECORD_ID}
            <textarea class="js-checklist-field-value d-none" name="{$FIELD_MODEL->getName()|escape:'html'}" aria-hidden="true">{Core_Utils_Helper::getDecodedSafeHtml($FIELD_MODEL->get('fieldvalue'))}</textarea>
            {if !$CHECKLIST_RECORD_ID}
                <input type="hidden" class="js-checklist-draft-states" name="checklist_drafts[{$FIELD_MODEL->getName()|escape:'html'}]" value="{$CHECKLIST_CONTEXT.draft_states|escape:'html'}" />
            {/if}
        {/if}
    {/if}
    <div class="js-checklist-list">
        {include file='uitypes/ChecklistCard.tpl'|vtemplate_path:'Core' CHECKLIST=$CHECKLIST_CONTEXT.checklist}
    </div>
    {if $CHECKLIST_EDITABLE}
        <template class="js-checklist-item-template">
            {include file='uitypes/ChecklistItem.tpl'|vtemplate_path:'Core' CHECKLIST_ITEM=['id'=>0,'text'=>'','checked'=>false]}
        </template>
    {/if}
</div>
