{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="js-attachment-upload" data-max-bytes="{$MAX_UPLOAD_LIMIT_BYTES}"
         data-too-big="{vtranslate('LBL_ATTACHMENTS_HINT', 'Core', $MAX_UPLOAD_LIMIT_MB)|escape}"
         data-remove-label="{vtranslate('LBL_REMOVE', 'Core')|escape}">
        <div class="js-attachment-upload-drop dragdrop-dotted h-auto py-3 rounded">
            <div class="fs-5"><i class="fa fa-upload me-2" aria-hidden="true"></i>{vtranslate('LBL_DRAG_&_DROP_FILE_HERE', 'Documents')}</div>
            <div class="my-1 text-uppercase small">{vtranslate('LBL_OR', 'Core')}</div>
            <div class="fileUploadBtn btn btn-primary input-file-full-size">
                <label for="{if $MODAL_WINDOW}quickCreate_{/if}{$MODULE}_editView_fieldName_{$FIELD_MODEL->getName()}">
                    <i class="fa fa-laptop" aria-hidden="true"></i> {vtranslate('LBL_SELECT_FILE_FROM_COMPUTER', 'Documents')}
                </label>
                <input type="file" multiple id="{if $MODAL_WINDOW}quickCreate_{/if}{$MODULE}_editView_fieldName_{$FIELD_MODEL->getName()}" name="{$FIELD_MODEL->getName()}[]">
            </div>
        </div>
        <ul class="js-attachment-upload-list list-unstyled mb-1" aria-live="polite"></ul>
        <div class="form-text">{vtranslate('LBL_ATTACHMENTS_HINT', 'Core', $MAX_UPLOAD_LIMIT_MB)}</div>
    </div>
{/strip}
