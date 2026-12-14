{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-12 bg-body d-lg-none p-0 rounded-0 h-sub-header d-flex align-items-center px-3">
                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#calendarSettings">
                    <i class="fa-solid fa-bars"></i>
                    <b class="ms-2">{vtranslate('LBL_CALENDARS', $QUALIFIED_MODULE)}</b>
                </button>
            </div>
            <div class="col-lg-2 py-3 bg-body rounded-end rounded-bottom-0 overflow-auto h-lg-main h-main-max collapse d-lg-block" id="calendarSettings">
                <form method="post" id="CalendarFilter">
                    <div class="container-fluid calendarsContainer">
                        <div class="row align-items-center py-2 rounded">
                            <div class="col-auto">
                                <input id="massSelectCalendars" type="checkbox" class="text-inherit form-check-input m-0 va-middle massSelectCalendars select2 inputElement">
                            </div>
                            <label class="col text-truncate fw-bold" for="massSelectCalendars">
                                {vtranslate('LBL_CALENDARS', $QUALIFIED_MODULE)}
                            </label>
                            <div class="col-auto p-0">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm text-inherit" data-bs-toggle="dropdown">
                                        <i class="bi bi-chevron-down"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <button type="button" class="dropdown-item text-inherit editEventType" value="">
                                                <i class="fa fa-plus"></i>
                                                <span class="ms-2">{vtranslate('LBL_ADD_CALENDAR', $QUALIFIED_MODULE)}</span>
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="container-fluid calendarTypeContainer">
                        {foreach from=$FIELD_TYPE_VALUES key=TYPE_KEY item=TYPE_VALUE}
                            <label class="row align-items-center py-2 rounded" style="{if !empty($TYPE_COLORS[$TYPE_KEY])}--bs-primary-color:{$TYPE_COLORS[$TYPE_KEY]};{/if}">
                                <div class="col-auto" style="{if !empty($TYPE_COLORS[$TYPE_KEY])}--bs-border-color:{$TYPE_COLORS[$TYPE_KEY]};{/if}">
                                    <input type="checkbox" checked="checked" value="{$TYPE_KEY}" name="field_calendar_type" class="form-check-input fieldCalendarType fieldCalendarsType">
                                </div>
                                <div class="col">
                                    <div class="text-truncate">{$TYPE_VALUE}</div>
                                </div>
                                {if $CURRENT_USER->isAdminUser()}
                                    <div class="col-auto p-0">
                                        <button type="button" class="btn btn-sm text-inherit calendarTypeColorEdit" data-value="{Vtiger_Util_Helper::toSafeHTML($TYPE_KEY)}" data-value-id="{$TYPE_VALUE_IDS[$TYPE_KEY]}" data-field-id="{$TYPE_FIELD_ID}" title="{vtranslate('LBL_SELECT_COLOR', 'Settings:Picklist')}">
                                            <i class="fa-solid fa-palette"></i>
                                        </button>
                                    </div>
                                {/if}
                            </label>
                        {/foreach}
                    </div>
                    {if $IS_EVENT_TYPES_VISIBLE}
                        <div class="container-fluid eventTypeContainer">
                            <div class="row align-items-center py-2 rounded eventType eventTypeClone">
                                <div class="col-auto">
                                    <input type="checkbox" class="form-check-input fieldEventType eventTypeId" checked="checked">
                                </div>
                                <div class="col text-truncate eventTypeName">NEW_EVENT_NAME</div>
                                <div class="col-auto p-0">
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-sm text-inherit" data-bs-toggle="dropdown">
                                            <i class="bi bi-chevron-down"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <button type="button" class="dropdown-item editEventType text-inherit eventTypeId">
                                                    <i class="fa fa-pencil"></i>
                                                    <span class="ms-2">{vtranslate('LBL_EDIT', $QUALIFIED_MODULE)}</span>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item deleteEventType text-inherit eventTypeId">
                                                    <i class="fa fa-trash"></i>
                                                    <span class="ms-2">{vtranslate('LBL_DELETE', $QUALIFIED_MODULE)}</span>
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            {foreach from=$EVENT_TYPES item=EVENT_TYPE}
                                <div class="row align-items-center py-2 rounded eventType" style="--bs-primary-color:{$EVENT_TYPE->getBackgroundColor()};">
                                    <div class="col-auto" style="--bs-border-color:{$EVENT_TYPE->getBackgroundColor()};">
                                        <input type="checkbox" id="fieldEventType{$EVENT_TYPE->getId()}" value="{$EVENT_TYPE->getId()}" class="form-check-input m-0 va-middle fieldEventType fieldCalendarsType select2 inputElement eventTypeId" {if $EVENT_TYPE->isVisible()}checked="checked"{/if}>
                                    </div>
                                    <div class="col text-truncate eventTypeName">
                                        <label for="fieldEventType{$EVENT_TYPE->getId()}">{$EVENT_TYPE->getName()}</label>
                                    </div>
                                    <div class="col-auto p-0">
                                        <div class="dropdown">
                                            <button type="button" class="btn btn-sm text-inherit" data-bs-toggle="dropdown">
                                                <i class="bi bi-chevron-down"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <button type="button" class="dropdown-item editEventType text-inherit eventTypeId" value="{$EVENT_TYPE->getId()}">
                                                        <i class="fa fa-pencil"></i>
                                                        <span class="ms-2">{vtranslate('LBL_EDIT', $QUALIFIED_MODULE)}</span>
                                                    </button>
                                                </li>
                                                {if $EVENT_TYPE->isDeletableBy($CURRENT_USER)}
                                                    <li>
                                                        <button type="button" class="dropdown-item deleteEventType text-inherit eventTypeId" value="{$EVENT_TYPE->getId()}">
                                                            <i class="fa fa-trash"></i>
                                                            <span class="ms-2">{vtranslate('LBL_DELETE', $QUALIFIED_MODULE)}</span>
                                                        </button>
                                                    </li>
                                                {/if}
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            {/foreach}
                        </div>
                    {/if}
                    <div id="users_groups_tabs" class="mt-3" data-selection-mode="{$USERS_GROUPS_MODE|escape}">
                        <div class="btn-group w-100 mb-2">
                            <button type="button" data-selection-mode="my" class="select_user btn-select btn btn-primary{if 'my' === $USERS_GROUPS_ACTIVE_TAB} active{/if}">
                                <div>
                                    <i class="fa fa-user"></i>
                                </div>
                                <span>{vtranslate('LBL_CALENDAR_VIEW', $QUALIFIED_MODULE)}</span>
                            </button>
                            <button type="button" data-selection-mode="shared" class="select_users btn-select btn btn-primary{if 'shared' === $USERS_GROUPS_ACTIVE_TAB} active{/if}">
                                <div>
                                    <i class="fa fa-users"></i>
                                </div>
                                <span>{vtranslate('LBL_SHARED_CALENDAR', $QUALIFIED_MODULE)}</span>
                            </button>
                            {if !empty($USERS_GROUPS_TABS)}
                                <button type="button" data-selection-mode="teams" class="select_groups btn-select btn btn-primary{if 'teams' === $USERS_GROUPS_ACTIVE_TAB} active{/if}">
                                    <div>
                                        <i class="fa-solid fa-people-group"></i>
                                    </div>
                                    <span>{vtranslate('LBL_TEAM_CALENDAR', $QUALIFIED_MODULE)}</span>
                                </button>
                            {/if}
                        </div>
                        {if !empty($USERS_GROUPS_TABS)}
                            <div class="mb-2 select_groups_actions container-fluid hide">
                                <div class="row align-items-center py-2 rounded">
                                    <div class="col-auto">
                                        <input id="massSelectTeams" type="checkbox" class="form-check-input m-0 massSelectTeams">
                                    </div>
                                    <label class="col text-truncate fw-bold" for="massSelectTeams">{vtranslate('LBL_TEAM_CALENDAR', $QUALIFIED_MODULE)}</label>
                                </div>
                                {foreach from=$USERS_GROUPS_TABS item=USERS_GROUPS_TAB}
                                    <label class="row align-items-center py-2 rounded">
                                        <span class="col-auto">
                                            <input type="checkbox" class="form-check-input m-0 selectTeam" value="Groups::::{$USERS_GROUPS_TAB['id']}" data-values='{json_encode($USERS_GROUPS_TAB['values'])|escape}'>
                                        </span>
                                        <span class="col text-truncate">{$USERS_GROUPS_TAB['name']|escape}</span>
                                    </label>
                                {/foreach}
                            </div>
                        {/if}
                        <div class="mb-2 select_users_actions hide">
                            <div class="select_users_and_groups btn btn-outline-secondary w-100 d-flex justify-content-between">
                                <span class="ms-2">{vtranslate('LBL_FILTER', $QUALIFIED_MODULE)}</span>
                                <i class="bi bi-funnel-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div id="selected_user_and_groups_images" data-remove-label="{vtranslate('LBL_REMOVE', 'Core')|escape}">
                        <textarea id="users_and_groups_images" class="hide">{json_encode($USERS_GROUPS_INFO)}</textarea>
                        <textarea id="users_groups_group_selected" class="hide">{json_encode($USERS_GROUPS_GROUP_SELECTED)}</textarea>
                        <textarea id="users_groups_user_selected" class="hide">{json_encode($USERS_GROUPS_USER_SELECTED)}</textarea>
                        <textarea id="users_groups_users_selected" class="hide">{json_encode($USERS_GROUPS_USERS_SELECTED)}</textarea>
                        <select id="field_users_groups" class="hide" multiple="multiple"></select>
                        <div class="selected_user_and_groups_visible container-fluid"></div>
                        <div class="selected_user_and_groups_hidden container-fluid hide"></div>
                        <div class="selected_user_and_groups_toggle">
                            <div class="selected_image_text btn border mb-2 w-100">
                                <span></span>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-lg overflow-auto p-0 px-lg-4 pb-lg-4 h-main">
                <div id="CalendarContainer" class="d-flex flex-column h-100">
                    <style>
                        {Appointments_Events_Model::getEventTypeStyles()}
                        {Appointments_Events_Model::getUserStyles()}
                    </style>
                    <textarea id="hide_days" class="hide">{json_encode($HIDE_DAYS)}</textarea>
                    <input type="hidden" id="day_of_week" value="{Appointments_Events_Model::getDayOfWeekId($CURRENT_USER->get('dayoftheweek'))}">
                    <input type="hidden" id="calendar_view" value="{Appointments_Events_Model::getInitialView($CURRENT_USER->get('activity_view'))}">
                    <input type="hidden" id="scroll_hour" value="{Appointments_Events_Model::getScrollHour()}">
                    <input type="hidden" id="start_hour" value="{$CURRENT_USER->get('start_hour')}">
                    <input type="hidden" id="timezone" value="{$CURRENT_USER->get('time_zone')}">
                    <input type="hidden" id="hour_format" value="{$CURRENT_USER->get('hour_format')}">
                    <input type="hidden" id="date_format" value="{$CURRENT_USER->get('date_format')}">
                    <input type="hidden" id="slot_duration" value="{$CURRENT_USER->get('slot_duration')}">
                    <div id="calendar" class="overflow-auto h-100 p-3 bg-body rounded"></div>
                </div>
            </div>
        </div>
    </div>
{/strip}
