{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}

{strip}
<div class="fieldBlockContainer visually-hidden container-fluid py-3 px-4" data-block="LBL_DISTRIBUTION">
    <input type="hidden" name="distribution_present" value="1">
    <div class="row">
        <div class="py-2 col-lg-6">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-4 col-form-label" for="reportDistribution_enabled">{vtranslate('LBL_ENABLED', $DISTRIBUTION_LANGUAGE)}</label>
                <div class="fieldValue col-sm-8 checkBoxType">
                    <div class="form-check">
                        <input id="reportDistribution_enabled" type="checkbox" name="distribution_enabled" value="1" class="inputElement form-check-input" {if $SCHEDULE.enabled}checked{/if}>
                    </div>
                </div>
            </div>
        </div>
        <div class="py-2 col-lg-6">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-4 col-form-label" for="reportFrequency">{vtranslate('LBL_FREQUENCY', $DISTRIBUTION_LANGUAGE)}</label>
                <div class="fieldValue col-sm-8">
                    <select id="reportFrequency" name="distribution_frequency" class="select2 inputElement form-select">
                        {foreach ['daily', 'weekly', 'monthly'] as $value}<option value="{$value}" {if $OPTIONS.frequency eq $value}selected{/if}>{vtranslate($value, $DISTRIBUTION_LANGUAGE)}</option>{/foreach}
                    </select>
                </div>
            </div>
        </div>
        <div class="py-2 col-lg-6{if $OPTIONS.frequency neq 'weekly'} d-none{/if}" data-distribution-frequency="weekly">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-4 col-form-label" for="reportWeekday">{vtranslate('LBL_WEEKDAY', $DISTRIBUTION_LANGUAGE)}</label>
                <div class="fieldValue col-sm-8">
                    <select id="reportWeekday" name="distribution_weekday" class="select2 inputElement form-select">
                        {foreach [1=>'Monday', 2=>'Tuesday', 3=>'Wednesday', 4=>'Thursday', 5=>'Friday', 6=>'Saturday', 7=>'Sunday'] as $value => $label}<option value="{$value}" {if $OPTIONS.weekday eq $value}selected{/if}>{vtranslate($label, 'Core')}</option>{/foreach}
                    </select>
                </div>
            </div>
        </div>
        <div class="py-2 col-lg-6{if $OPTIONS.frequency neq 'monthly'} d-none{/if}" data-distribution-frequency="monthly">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-4 col-form-label" for="reportMonthday">{vtranslate('LBL_MONTHDAY', $DISTRIBUTION_LANGUAGE)}</label>
                <div class="fieldValue col-sm-8">
                    <input id="reportMonthday" name="distribution_monthday" type="number" min="1" max="31" value="{$OPTIONS.monthday|escape}" class="inputElement form-control">
                </div>
            </div>
        </div>
        <div class="py-2 col-lg-6">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-4 col-form-label" for="reportTime">{vtranslate('LBL_TIME', $DISTRIBUTION_LANGUAGE)}</label>
                <div class="fieldValue col-sm-8">
                    <input id="reportTime" name="distribution_time" type="time" value="{$OPTIONS.time|escape}" class="inputElement form-control">
                </div>
            </div>
        </div>
    </div>
    <div class="row border-top mt-3 pt-3">
        <div class="py-2 col-lg-6">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-4 col-form-label" for="reportRecipients">{vtranslate('LBL_RECIPIENTS', $DISTRIBUTION_LANGUAGE)}</label>
                <div class="fieldValue col-sm-8">
                    <select id="reportRecipients" name="distribution_members[]" multiple class="select2 inputElement form-control">
                        {foreach $MEMBERS as $group => $members}
                            <optgroup label="{vtranslate($group, 'Core')|escape}">
                                {foreach $members as $id => $member}
                                    <option value="{$id|escape}" {if in_array($id, $OPTIONS.members)}selected{/if}>{$member->getName()|escape}</option>
                                {/foreach}
                            </optgroup>
                        {/foreach}
                    </select>
                </div>
            </div>
        </div>
        <div class="w-100"></div>
        <div class="py-2 col-lg-6">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-4 col-form-label" for="reportExternal">{vtranslate('LBL_EXTERNAL', $DISTRIBUTION_LANGUAGE)}</label>
                <div class="fieldValue col-sm-8">
                    <textarea id="reportExternal" name="distribution_external" class="inputElement form-control" rows="2">{$OPTIONS.external|escape}</textarea>
                </div>
            </div>
        </div>
        <div class="py-2 col-lg-6">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-4 col-form-label" for="reportExternalUser">{vtranslate('LBL_EXTERNAL_USER', $DISTRIBUTION_LANGUAGE)}</label>
                <div class="fieldValue col-sm-8">
                    <select id="reportExternalUser" name="distribution_external_user" class="select2 inputElement form-control">
                        <option value="">—</option>
                        {foreach $USERS as $id => $user}
                            <option value="{$id}" {if $OPTIONS.external_user eq $id}selected{/if}>{$user->getName()|escape}</option>
                        {/foreach}
                    </select>
                </div>
            </div>
        </div>
    </div>
    <div class="row border-top mt-3 pt-3">
        <div class="py-2 col-12">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-2 col-form-label" for="reportEmailSubject">{vtranslate('LBL_SUBJECT', 'Core')}</label>
                <div class="fieldValue col-sm-10">
                    <input id="reportEmailSubject" name="distribution_subject" type="text" maxlength="255" value="{$OPTIONS.subject|escape}" class="inputElement form-control">
                </div>
            </div>
        </div>
        <div class="py-2 col-12">
            <div class="row align-items-center">
                <label class="fieldLabel col-sm-2 col-form-label" for="reportEmailText">{vtranslate('LBL_EMAIL_CONTENT', 'Core')}</label>
                <div class="fieldValue col-sm-10">
                    <textarea id="reportEmailText" name="distribution_text" rows="4" class="inputElement form-control">{$OPTIONS.text|escape}</textarea>
                </div>
            </div>
        </div>
    </div>
    <div class="row border-top mt-3 pt-3">
        {foreach ['inline'=>'LBL_INLINE', 'pdf'=>'PDF', 'xlsx'=>'XLSX', 'archive'=>'LBL_ARCHIVE'] as $name => $label}
            <div class="py-2 col-lg-6">
                <div class="row align-items-center">
                    <label class="fieldLabel col-sm-4 col-form-label" for="reportDistribution_{$name}">{vtranslate($label, $DISTRIBUTION_LANGUAGE)}</label>
                    <div class="fieldValue col-sm-8 checkBoxType">
                        <div class="form-check">
                            <input id="reportDistribution_{$name}" type="checkbox" name="distribution_{$name}" value="1" class="inputElement form-check-input" {if $OPTIONS[$name]}checked{/if}>
                        </div>
                    </div>
                </div>
            </div>
        {/foreach}
    </div>
</div>
{/strip}
