{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="contents" id="requirementsContents">
        {include file="SourceModules.tpl"|vtemplate_path:$MODULE}
        <div class="requirements-container">
            {if $REQUIREMENTS}
                <h5><b>{vtranslate('LBL_REQUIREMENTS_FOR', $QUALIFIED_MODULE)} {$REQUIREMENT_MODULE_LABEL}</b></h5>
                <hr>
                {foreach from=$REQUIREMENT_SECTIONS item=SECTION}
                    <div>
                        <h5 class="my-3">{vtranslate($SECTION.label, $QUALIFIED_MODULE)}</h5>
                        <div class="container-fluid border">
                            <div class="row py-2 border-bottom">
                                <div class="col"></div>
                                {foreach from=$SECTION.headers key=HEADER_LABEL item=HEADER_NAME}
                                    <div class="col fw-bold header-{$HEADER_NAME}">{vtranslate($HEADER_LABEL, $QUALIFIED_MODULE)}</div>
                                {/foreach}
                                <div class="col"></div>
                            </div>
                            {foreach from=$SECTION.rows item=REQUIREMENTS_DATA}
                                <div class="row py-2 border-top {if $REQUIREMENTS_DATA['validate']}text-success noError {else}text-danger yesError{/if}">
                                    <div class="col">
                                        {if $REQUIREMENTS_DATA['validate']}
                                            <i class="fa fa-check"></i>
                                        {else}
                                            <i class="fa fa-times"></i>
                                        {/if}
                                    </div>
                                    {foreach from=$SECTION.headers key=HEADER_LABEL item=HEADER_NAME}
                                        <div class="col text-break-all custom-link-{$HEADER_NAME}">{$REQUIREMENTS_DATA[$HEADER_NAME]}</div>
                                    {/foreach}
                                    <div class="col text-break-all">
                                        {vtranslate($REQUIREMENTS_DATA['validate_message'], $QUALIFIED_MODULE)}
                                    </div>
                                </div>
                            {/foreach}
                        </div>
                    </div>
                {/foreach}
            {/if}
        </div>
    </div>
{/strip}
