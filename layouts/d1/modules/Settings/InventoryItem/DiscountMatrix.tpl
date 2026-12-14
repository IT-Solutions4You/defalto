{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}

<div class="table-responsive discountMatrix">
    <table class="table table-bordered table-sm align-middle mb-0 discountMatrixTable">
        <thead>
            <tr>
                <th class="bg-body-tertiary">{vtranslate('LBL_DISCOUNT_MATRIX_CORNER', $QUALIFIED_MODULE)}</th>
                {foreach item=COLUMN_LABEL key=COLUMN_KEY from=$DISCOUNT_COLUMNS}
                    <th class="bg-body-tertiary text-center text-nowrap">
                        {Vtiger_Util_Helper::toSafeHTML($COLUMN_LABEL)}
                        {if $COLUMN_KEY eq $DISCOUNT_DEFAULT_KEY}<span class="badge text-bg-secondary ms-1">{vtranslate('LBL_DISCOUNT_DEFAULT_BADGE', $QUALIFIED_MODULE)}</span>{/if}
                    </th>
                {/foreach}
                <th class="bg-body-tertiary text-center text-nowrap">{vtranslate('LBL_DISCOUNT_SKIP_ROW', $QUALIFIED_MODULE)}</th>
            </tr>
        </thead>
        {foreach item=SECTION key=SECTION_NAME from=$DISCOUNT_SECTIONS}
            <tbody class="discountMatrixSection" data-section="{$SECTION_NAME}">
                <tr class="table-light">
                    <td colspan="{count($DISCOUNT_COLUMNS) + 2}" class="fw-bold">{$SECTION.label}</td>
                </tr>
                {foreach item=ROW key=ROW_KEY from=$SECTION.rows}
                    <tr class="discountMatrixRow {if $ROW.skip}text-secondary{/if}" data-row="{Vtiger_Util_Helper::toSafeHTML($ROW_KEY)}">
                        <td class="text-nowrap">
                            {Vtiger_Util_Helper::toSafeHTML($ROW.label)}
                            {if $ROW_KEY eq $DISCOUNT_DEFAULT_KEY}<span class="badge text-bg-secondary ms-1">{vtranslate('LBL_DISCOUNT_DEFAULT_BADGE', $QUALIFIED_MODULE)}</span>{/if}
                        </td>
                        {foreach item=CELL key=COLUMN_KEY from=$ROW.cells}
                            <td class="discountMatrixCell" data-column="{Vtiger_Util_Helper::toSafeHTML($COLUMN_KEY)}">
                                <div class="input-group input-group-sm flex-nowrap mx-auto" style="width: 8.5rem;">
                                    <input type="text" inputmode="decimal" class="form-control text-end discountAuto" value="{Vtiger_Util_Helper::toSafeHTML($CELL.auto)}" title="{vtranslate('LBL_DISCOUNT_AUTO', $QUALIFIED_MODULE)}" {if $ROW.skip}disabled{/if}>
                                    <span class="input-group-text px-1">/</span>
                                    <input type="text" inputmode="decimal" class="form-control text-end text-danger-emphasis bg-danger-subtle border-danger-subtle discountMax" value="{Vtiger_Util_Helper::toSafeHTML($CELL.max)}" title="{vtranslate('LBL_DISCOUNT_MAX', $QUALIFIED_MODULE)}" {if $ROW.skip}disabled{/if}>
                                </div>
                            </td>
                        {/foreach}
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input discountSkipRow" value="1" title="{vtranslate('LBL_DISCOUNT_SKIP_ROW_DESCRIPTION', $QUALIFIED_MODULE)}" {if $ROW.skip}checked{/if}>
                        </td>
                    </tr>
                {foreachelse}
                    <tr>
                        <td colspan="{count($DISCOUNT_COLUMNS) + 2}" class="text-secondary fst-italic">{vtranslate('LBL_DISCOUNT_SECTION_OFF', $QUALIFIED_MODULE)}</td>
                    </tr>
                {/foreach}
            </tbody>
        {/foreach}
    </table>
</div>
