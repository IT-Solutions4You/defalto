/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var Appointments_Calendar_Js */
Vtiger_Index_Js('Appointments_Calendar_Js', {
    deleteEvent: function (record, module) {
        const self = this;

        app.helper.showConfirmationBox({message: app.vtranslate('JS_DELETE_QUESTION')}).then(function () {
            const params = {
                module: module,
                action: 'Delete',
                ajaxDelete: true,
                record: record,
            };

            app.request.post({data: params}).then(function (error, data) {
                if (!error && data) {
                    app.event.trigger('Appointments.Event.Delete', {id: record})
                    app.helper.showSuccessNotification({message: app.vtranslate('JS_DELETE_SUCCESS')})
                } else {
                    app.helper.showErrorNotification({message: app.vtranslate('JS_DELETE_ERROR')})
                }
            })
        })
    },
    getInstance: function () {
        if (!this.instance) {
            this.instance = new Appointments_Calendar_Js();
        }

        return this.instance;
    },
    instance: false,
    markAsDone: function (record, module, field, value) {
        const self = this,
            instance = self.getInstance(),
            params = {
                value: value,
                field: field,
                record: record,
                module: module,
                action: 'SaveAjax',
            };

        instance.removePopover();

        app.helper.showConfirmationBox({message: app.vtranslate('JS_MARK_AS_DONE_QUESTION')}).then(function () {
            app.request.post({data: params}).then(function (error, data) {
                if (!error && data['_recordLabel']) {
                    $('.markAsDoneAction' + record).remove();

                    instance.popoverContents[record] = null;

                    app.helper.showSuccessNotification({message: app.vtranslate('JS_MARK_AS_DONE_SUCCESS')})
                } else {
                    app.helper.showErrorNotification({message: app.vtranslate('JS_MARK_AS_DONE_ERROR')})
                }
            });
        })
    },
}, {
    addZeroBefore: function (number) {
        return (number < 10 ? '0' : '') + number;
    },
    calendar: false,
    convertToDateString: function (date, separator = '-', format = 'year-month-day') {
        let data = {
            day: date.getUTCDate(),
            month: date.getUTCMonth() + 1,
            year: date.getUTCFullYear(),
        };

        if (data.day < 10) {
            data.day = '0' + data.day;
        }

        if (data.month < 10) {
            data.month = '0' + data.month;
        }

        let formatInfo = format.split(separator)

        return data[formatInfo[0]] + separator + data[formatInfo[1]] + separator + data[formatInfo[2]];
    },
    convertToTimeString: function (date) {
        const self = this;

        return self.addZeroBefore(date.getUTCHours()) + ':' + self.addZeroBefore(date.getUTCMinutes());
    },
    displayEvents: [],
    endDate: '',
    eventIds: [],
    events: [],
    eventsData: {},
    eventsObject: {},
    getCalendarEventId: function (event) {
        return event['_def']['publicId'];
    },
    getCalendarEvents: function () {
        return this.calendar.getEvents();
    },
    getCalendarType: function () {
        let types = [];

        $('.fieldCalendarType').each(function () {
            let checkbox = $(this);

            if (checkbox.is(':checked')) {
                types.push(checkbox.val());
            }
        });

        return types;
    },
    getEventData: function (id) {
        return this.eventsData[id];
    },
    getEventIdByRecord: function (record) {
        let self = this,
            eventId = null;

        $.each(self.displayEvents, function (index, value) {
            let data = value.split('x');

            if (parseInt(data[1]) === parseInt(record)) {
                eventId = value;

                return eventId;
            }
        });

        return eventId;
    },
    getEventInfo: function (recordId, eventTypeId) {
        const params = {
            module: 'Appointments',
            action: 'Events',
            mode: 'EventInfo',
            record_id: recordId,
            event_type_id: eventTypeId,
        }

        return app.request.post({data: params});
    },
    getEventType: function () {
        let types = [];

        $('.fieldEventType').each(function () {
            let checkbox = $(this);

            if (checkbox.is(':checked')) {
                types.push(checkbox.val());
            }
        });

        return types;
    },
    getGroupSelected: function () {
        let selected = $('#users_groups_group_selected'),
            selectedText = selected.text()

        return selectedText ? JSON.parse(selectedText) : [];
    },
    getSelectedUserImages: function () {
        let self = this,
            selectedUsers = self.getUsersAndGroups(),
            images = JSON.parse($('#users_and_groups_images').val()),
            selectUsers = {};

        $.each(selectedUsers, function (selectIndex, selectValue) {
            if (images[selectValue]) {
                $.each(images[selectValue], function (index, selectImages) {
                    selectUsers[selectImages['id']] = selectImages;
                });
            }
        });

        return selectUsers;
    },
    getSlotDuration: function () {
        let value = $('#slot_duration').val(),
            slotDuration = {
                'slotDuration': '00:30:00',
                'slotLabelInterval': 30,
            }

        if ('15 minutes' === value) {
            slotDuration['slotDuration'] = '00:15:00';
            slotDuration['slotLabelInterval'] = 15;
        }

        return slotDuration;
    },
    getUserSelected: function () {
        let selected = $('#users_groups_user_selected'),
            selectedText = selected.text()

        return selectedText ? JSON.parse(selectedText) : [];
    },
    getUsersAndGroups: function () {
        if (this.hasEmptyTeamSelection()) {
            return [];
        }

        const values = $('#field_users_groups').val();

        return values?.length ? values : this.getUserSelected();
    },
    hasEmptyTeamSelection: function () {
        const tabsContainer = $('#users_groups_tabs');

        return tabsContainer.find('.select_groups.active').length > 0
            && !tabsContainer.find('.selectTeam:checked').length;
    },
    getUsersSelected: function () {
        let selected = $('#users_groups_users_selected'),
            selectedText = selected.text()

        return selectedText ? JSON.parse(selectedText) : [];
    },
    popoverContents: [],
    popoverElement: null,
    popoverTemplate: '<div class="popover popoverTemplate" style=""><div class="popover-arrow"></div><div class="popover-content popoverContent"></div></div>',
    registerCloseUsersGroupsButton: function () {
        const self = this;

        $('#selected_user_and_groups_images').on('click', '[data-remove-user]', function (event) {
            const value = $(this).data('remove-user');

            event.stopPropagation();
            self.setButtonActive($('#users_groups_tabs .select_users'), 'custom');
            self.setUsersGroups(self.getUsersAndGroups().filter(owner => owner !== value));
        });
    },
    registerDeleteEvent: function () {
        const self = this;

        app.event.on('Appointments.Event.Delete', function (event, data) {
            let eventId = self.getEventIdByRecord(data['id'])

            if (eventId) {
                self.unsetDisplayEvent(eventId)
                self.updateEventsVisibility();
            }
        });
    },
    registerEditEventColorPicker: function (form) {
        let colorElement = form.find('#event_type_color'),
            colorSelectElement = form.find('.event_type_color_select'),
            currentColor = colorElement.val(),
            params = {
                flat: true,
                onChange: function (hsb, hex, rgb) {
                    let selectedColorCode = '#' + hex;
                    colorElement.val(selectedColorCode);
                },
            };

        colorSelectElement.ColorPicker(params);
        colorSelectElement.ColorPickerSetColor(currentColor);
    },
    registerEditEventDelete: function () {
        const self = this;

        $('.eventTypeContainer').on('click', '.deleteEventType', function () {
            const button = $(this),
                params = {
                    module: app.getModuleName(),
                    action: 'Events',
                    mode: 'DeleteEventType',
                    record: button.val(),
                };

            app.request.post({data: params}).then(function (error, data) {
                if (!error) {
                    if (data['success']) {
                        let eventType = button.parents('.eventType'),
                            eventTypeCheckbox = eventType.find('.fieldEventType');

                        eventTypeCheckbox.removeAttr('checked');
                        eventTypeCheckbox.trigger('change');
                        eventType.remove();

                        app.helper.showSuccessNotification({message: data['message']})
                    } else {
                        app.helper.showErrorNotification({message: data['message']})
                    }
                }
            })
        });
    },
    registerEditEventModal: function () {
        const self = this;

        $('#CalendarFilter').on('click', '.editEventType', function () {
            const button = $(this),
                params = {
                    module: app.getModuleName(),
                    view: 'Calendar',
                    mode: 'EditEventType',
                    record: button.val(),
                };

            app.request.post({data: params}).then(function (error, data) {
                if (!error) {
                    app.helper.showModal(data, {
                        'cb': function () {
                            self.registerEditEventModalEvents(button);
                        },
                    });
                }
            })
        });
    },
    registerEditEventModalEvents: function () {
        const self = this,
            form = $('#EditEventType');

        self.registerEditEventColorPicker(form);
        self.registerEditEventModuleChange(form);

        form.on('submit', function (e) {
            e.preventDefault();

            const recordElement = form.find('[name="event_type_record"]'),
                params = {
                    module: app.getModuleName(),
                    action: 'Events',
                    mode: 'EditEventType',
                    event_type: {
                        fields: form.find('[name="event_type_field"]').val() + ',' + form.find('[name="event_type_range_field"]').val(),
                        record: recordElement.val(),
                        module: form.find('[name="event_type_module"]').val(),
                        color: form.find('[name="event_type_color"]').val(),
                    },
                };

            app.request.post({data: params}).then(function (error, data) {
                if (!error) {
                    if (data['success']) {
                        let eventType = data['record'],
                            eventTypeId = eventType['id'],
                            eventTypeCheckBox = $('.fieldEventType[value="' + eventTypeId + '"]'),
                            styles = '--bs-primary-color:' + eventType['background_color'] + ';',
                            eventTypeElement,
                            eventTypeIdElements;

                        if (eventTypeCheckBox.length) {
                            eventTypeElement = eventTypeCheckBox.closest('.eventType');
                            eventTypeIdElements = eventTypeElement.find('.eventTypeId');
                        } else {
                            eventTypeElement = $('.eventTypeClone').clone(true, true);
                            eventTypeIdElements = eventTypeElement.find('.eventTypeId');

                            eventTypeElement.removeClass('eventTypeClone');
                            eventTypeElement.find('.eventTypeName').html(eventType['name']);
                            eventTypeIdElements.val(eventTypeId);

                            $('.eventTypeContainer').append(eventTypeElement);
                        }

                        if (eventTypeElement) {
                            eventTypeElement.attr('style', styles);
                            eventTypeElement.find('.fieldEventType').trigger('change');
                        }

                        app.helper.showSuccessNotification({message: data['message']});
                        app.helper.hideModal();
                    } else {
                        app.helper.showErrorNotification({message: data['message']});
                    }
                }
            });
        });
    },
    registerEditEventModuleChange: function (form) {
        form.on('change', '[name="event_type_module"]', function () {
            let module = $(this).val(),
                fieldElement = form.find('[name="event_type_field"]'),
                rangeFieldElement = form.find('[name="event_type_range_field"]'),
                moduleFields = JSON.parse($('.EditEventTypeFields').val()),
                options = moduleFields[module],
                optionsElements = '';

            $.each(options, function (fieldName, fieldLabel) {
                optionsElements += '<option value="' + fieldName + '">' + fieldLabel + '</option>';
            })

            fieldElement.html(optionsElements);
            fieldElement.trigger('change');

            optionsElements = '<option value="">' + app.vtranslate('JS_ONE_DAY_EVENT') + '</option>' + optionsElements

            rangeFieldElement.html(optionsElements);
            fieldElement.trigger('change');
        });
    },
    registerEditEvents: function () {
        this.registerEditEventModal();
        this.registerEditEventDelete();
    },
    addEventOwnerAvatar: function (info) {
        const owner = info.event.extendedProps.owner,
            element = $(info.el);

        if (!owner || !owner.name || element.find('.fc-event-owner').length) {
            return;
        }

        let container = element.find('.fc-event-main-frame, .fc-list-event-title').first();

        if (!container.length && element.hasClass('fc-daygrid-dot-event')) {
            container = $('<div class="fc-event-main-frame"></div>');
            container.append(element.children('.fc-event-time, .fc-event-title'));
            element.append(container);
        }

        if (!container.length) {
            return;
        }

        const avatar = $('<span class="fc-event-owner"></span>').attr('title', owner.name),
            fallback = owner.label
                ? $('<span></span>').text(owner.label)
                : $('<i aria-hidden="true"></i>').addClass(owner.icon);

        avatar.append(fallback);

        if (owner.image) {
            const image = $('<img alt="">').attr('src', owner.image);

            image.on('error', function () {
                image.remove();
                fallback.show();
            });
            fallback.hide();
            avatar.append(image);
        }

        container.append(avatar);
    },
    registerEventDidMount: function (info) {
        this.addEventOwnerAvatar(info);

        let self = this,
            element = $(info.el),
            publicId = info['event']['_def']['publicId'].split('x'),
            eventType = publicId[0],
            recordId = publicId[1];

        let popover = new bootstrap.Popover(element, {
            content: function () {
                return '<div class="text-muted">' + app.vtranslate('JS_LOADING') + '...</div>';
            },
            html: true,
            template: self.popoverTemplate,
            animation: true,
            container: 'body',
            placement: 'bottom',
        });

        element.on('mouseenter', function () {
            setTimeout(function () {
                if ($('.eventRecordId' + recordId + ':hover').length) {
                    self.removePopover();
                    popover.show();

                    self.retrievePopoverContent(recordId, eventType).then(function () {
                        if (self.popoverContents[recordId]) {
                            $('.popoverContent').html(self.popoverContents[recordId]);
                        }
                    });
                }
            }, 1000);
        });

        element.on('hide.bs.popover', function (event) {
            event.preventDefault();

            setTimeout(function () {
                if (!$('.popover:hover').length) {
                    popover.hide();
                }
            }, 1000);
        });
    },
    registerEvents: function () {
        this._super();
        this.registerSelectUsers();
        this.retrieveCalendar();
        this.registerFieldsChange();
        this.registerEditEvents();
        this.registerMassSelect();
        this.registerPopoverClose();
        this.registerPopoverDetailView();
        this.registerPopoverEditView();
        this.registerPopoverEditSave();
        this.registerQuickEditSave();
        this.registerSelectedUserImages();
        this.registerCloseUsersGroupsButton();
        this.registerDeleteEvent();
        this.registerCalendarTypeColorEdit();
    },
    registerCalendarTypeColorEdit: function () {
        $('.calendarTypeContainer').on('click', '.calendarTypeColorEdit', function (event) {
            event.preventDefault();
            event.stopPropagation();

            const button = $(this),
                params = {
                    module: 'Picklist',
                    parent: 'Settings',
                    source_module: 'Appointments',
                    view: 'IndexAjax',
                    mode: 'showEditView',
                    pickListColorEdit: 1,
                    pickListFieldId: button.attr('data-field-id'),
                    fieldValue: button.attr('data-value'),
                    fieldValueId: button.attr('data-value-id')
                };

            app.request.post({data: params}).then(function (error, data) {
                if (error) {
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.helper.showModal(data, {
                    cb: function (modal) {
                        const form = modal.find('#renameItemForm');

                        form.vtValidate({
                            submitHandler: function () {
                                const saveButton = form.find('[type="submit"]'),
                                    saveParams = {
                                        module: 'Appointments',
                                        action: 'SaveCalendarTypeColor',
                                        valueId: params.fieldValueId,
                                        color: form.find('[name="selectedColor"]').val()
                                    };

                                saveButton.prop('disabled', true);

                                app.request.post({data: saveParams}).then(function (saveError) {
                                    saveButton.prop('disabled', false);

                                    if (!saveError) {
                                        app.helper.hideModal();
                                        app.helper.showSuccessNotification({message: app.vtranslate('JS_STATUS_UPDATE_SUCCESS_MSG')});
                                        // Sidebar and event colors are rendered by the server.
                                        window.location.reload();
                                    } else {
                                        app.helper.showErrorNotification({message: saveError.message});
                                    }
                                });

                                return false;
                            }
                        });
                    }
                });
            });
        });
    },
    registerFieldsChange: function () {
        const self = this,
            form = $('#CalendarFilter');

        form.on('change', '#field_users_groups', function () {
            self.saveCalendarSelection();
            self.retrieveEventsRange();
        });

        form.on('change', '.fieldCalendarType', function () {
            self.retrieveEventsRange();
        });

        form.on('change', '.fieldEventType', function () {
            self.retrieveEventsRange();
            self.retrieveMassSelect();
        });
    },
    registerMassSelect: function () {
        const self = this;

        self.registerMassSelectClick('.massSelectCalendars', '.fieldCalendarsType');
    },
    registerMassSelectClick: function (massSelect, fieldType) {
        const self = this;

        self.retrieveMassSelect(massSelect, fieldType);

        $(fieldType).on('change', function () {
            self.retrieveMassSelect(massSelect, fieldType);
        });

        $(massSelect).on('click', function () {
            let checkboxes = $(fieldType);

            if ($(this).is(':checked')) {
                checkboxes.attr('checked', 'checked');
            } else {
                checkboxes.removeAttr('checked');
            }

            self.retrieveEventsRange();
            self.retrieveMassSelect(massSelect, fieldType);
        });
    },
    registerPopoverClose: function () {
        const self = this;

        $(document).on('mouseleave', '.popover', function () {
            $(this).remove();

            if (self.openedPopover) {
                self.openedPopover.popover('hide')
                self.openedPopover = null;
            }
        });

        $(document).on('click', '.close-popover-container', function () {
            $(this).closest('.popover').remove();

            if (self.openedPopover) {
                self.openedPopover.popover('hide')
                self.openedPopover = null;
            }
        });
    },
    registerPopoverDetailView: function () {
        const self = this;

        $(document).on('click', '.showDetailOverlay', function (e) {
            e.preventDefault();

            const link = jQuery(this),
                recordUrl = link.attr('href'),
                recordData = app.convertUrlToDataParams(recordUrl),
                params = recordData;

            self.updateEvents[recordData['record']] = recordData

            params['mode'] = 'showDetailViewByMode';
            params['requestMode'] = 'full';
            params['displayMode'] = 'overlay';

            app.helper.showProgress();
            app.request.get({data: params}).then(function (err, response) {
                app.helper.hideProgress();
                app.helper.loadPageContentOverlay(response, {
                    'backdrop': 'static', 'keyboard': false
                }).then(function (container) {
                    let detailJS = Vtiger_Detail_Js.getInstanceByModuleName(params.module);
                    detailJS.showScroll(jQuery('.overlayDetail .modal-body'));
                    detailJS.setModuleName(params.module);
                    detailJS.setOverlayDetailMode(true);
                    detailJS.setContentHolder(container.find('.overlayDetail'));
                    detailJS.setDetailViewContainer(container.find('.overlayDetail'));
                    detailJS.registerOverlayEditEvent();
                    detailJS.registerBasicEvents();
                    detailJS.registerClickEvent();
                    detailJS.registerHeaderAjaxEditEvents(container.find('.overlayDetailHeader'));

                    app.event.trigger('post.overlay.load', 0, params);

                    container.find('form#detailView').on('submit', function (e) {
                        e.preventDefault();
                    });
                });
            });
        });
    },
    registerPopoverEditSave: function () {
        const self = this;

        $(document).ajaxComplete(function (event, xhr, settings) {
            let isSaveAction = ('string' === typeof settings['data'] && 0 <= settings['data'].indexOf('action=SaveAjax')) ||
                ('object' === typeof settings['data'] && 'Save' === settings['data'].get('action')) ||
                ('object' === typeof settings['data'] && 'SaveOverlay' === settings['data'].get('action'));

            if (isSaveAction) {
                $.each(self.getCalendarEvents(), function (index, event) {
                    let publicId = event['_def']['publicId'],
                        eventTypeInfo = publicId.split('x'),
                        eventTypeId = eventTypeInfo[0],
                        recordId = eventTypeInfo[1];

                    if (self.updateEvents[recordId]) {
                        self.getEventInfo(recordId, eventTypeId).then(function (error, data) {
                            if (!error && data['info']) {
                                let info = data['info'];

                                event.setStart(info['start']);
                                event.setEnd(info['end']);
                                event.setProp('title', info['title']);
                                event.setProp('borderColor', info['borderColor'])
                                event.setProp('color', info['backgroundColor']);
                                event.setProp('textColor', info['color']);
                            }
                        });
                    }
                })

                self.updateEvents = {};
            }
        });
    },
    registerPopoverEditView: function () {
        const self = this;

        $(document).on('click', '.showEditOverlay', function (e) {
            e.preventDefault();

            const link = $(this),
                recordUrl = link.attr('href'),
                recordData = app.convertUrlToDataParams(recordUrl),
                params = {
                    module: 'Appointments',
                    action: 'Calendar',
                    mode: 'UIMeta',
                    related_module: recordData['module'],
                };

            self.updateEvents[recordData['record']] = recordData

            app.request.post({data: params}).then(function (error, data) {
                if (!error) {
                    let detailView = Vtiger_Detail_Js.getInstance();

                    window.related_uimeta = (function () {
                        let fieldInfo = data['ui_meta'];

                        return {
                            field: {
                                get: function (name, property) {
                                    if (name && property === undefined) {
                                        return fieldInfo[name];
                                    }
                                    if (name && property) {
                                        return fieldInfo[name][property]
                                    }
                                },
                                isMandatory: function (name) {
                                    if (fieldInfo[name]) {
                                        return fieldInfo[name].mandatory;
                                    }
                                    return false;
                                },
                                getType: function (name) {
                                    if (fieldInfo[name]) {
                                        return fieldInfo[name].type
                                    }
                                    return false;
                                }
                            }
                        };
                    })();

                    detailView.showOverlayEditView(recordUrl);
                }
            });
        });

        app.event.on('post.overLayEditView.loaded', function (event, element) {
            element.find('input[type="hidden"][name*="return"]').remove();
            element.find('input[type="hidden"][name="action"]').val('SaveOverlay');
        });
    },
    registerQuickEditSave: function () {
        const self = this;

        app.event.on('post.QuickCreateForm.save', function (e, data, formData) {
            let recordId = data['_recordId'];

            self.getEventInfo(recordId, 0).then(function (error, data) {
                if (!error && data['info']) {
                    self.setCalendarEvent(data['info'])
                }
            });
        });
    },
    registerSelectUsers: function () {
        const self = this,
            tabsContainer = $('#users_groups_tabs');

        self.selectionStorageKey = 'Appointments.calendarSelection.' + app.getUserId();
        self.restoreCalendarSelection(tabsContainer);

        tabsContainer.on('click', '.select_users_and_groups', function () {
            const params = {
                module: app.getModuleName(),
                view: 'Calendar',
                mode: 'UsersGroupsModal',
                selected: self.getUsersAndGroups(),
            };

            app.request.post({data: params}).then(function (error, data) {
                if (!error) {
                    app.helper.showModal(data, {
                        'backdrop': 'static',
                        'keyboard': false,
                        'cb': function () {
                            self.registerSelectUsersGroupsButton();
                        }
                    });
                }
            })
        });

        tabsContainer.on('click', '.select_user', function () {
            self.setButtonActive($(this));
            self.setUsersGroups(self.getUserSelected());
        });

        tabsContainer.on('click', '.select_users', function () {
            self.setButtonActive($(this));
            self.setUsersGroups(self.getUsersSelected());
        });

        tabsContainer.on('change', '.selectTeam', function () {
            self.updateMassSelectTeams();
            self.setUsersGroups(self.getSelectedTeamsValues());
        });

        tabsContainer.on('change', '.massSelectTeams', function () {
            tabsContainer.find('.selectTeam').prop('checked', $(this).is(':checked'));
            self.updateMassSelectTeams();
            self.setUsersGroups(self.getSelectedTeamsValues());
        });

        tabsContainer.on('click', '.select_groups', function () {
            self.setButtonActive($(this));

            if (!tabsContainer.find('.selectTeam:checked').length) {
                tabsContainer.find('.selectTeam').prop('checked', true);
                self.updateMassSelectTeams();
            }

            self.setUsersGroups(self.getSelectedTeamsValues());
        });
    },
    restoreCalendarSelection: function (tabsContainer) {
        const pending = JSON.parse(sessionStorage.getItem(this.selectionStorageKey)),
            teams = tabsContainer.find('.selectTeam');
        let selectionMode = pending?.users_groups_mode ?? tabsContainer.data('selectionMode'),
            selectedValues = pending?.users_groups ?? this.getGroupSelected();

        if (selectionMode === 'shared' && pending) {
            selectedValues = this.getUsersSelected();
        } else if (selectionMode === 'teams') {
            teams.each(function () {
                $(this).prop('checked', selectedValues.includes($(this).val()));
            });

            if (teams.length) {
                if (!teams.filter(':checked').length) {
                    teams.prop('checked', true);
                }

                this.updateMassSelectTeams();
                selectedValues = this.getSelectedTeamsValues();
            } else {
                selectionMode = 'my';
                selectedValues = this.getUserSelected();
            }
        }

        const activeTab = selectionMode === 'custom' ? 'shared' : selectionMode;

        this.setButtonActive(tabsContainer.find('.btn-select[data-selection-mode="' + activeTab + '"]'), selectionMode);
        this.setUsersGroups(selectedValues);

        if (pending) {
            this.saveCalendarSelection();
        }
    },
    saveCalendarSelection: function () {
        const values = this.getUsersAndGroups();

        if (!values.length) {
            return;
        }

        // Retain the latest change if navigation interrupts the save request.
        sessionStorage.setItem(this.selectionStorageKey, JSON.stringify({
            users_groups: values,
            users_groups_mode: this.selectionMode,
        }));
        this.sendCalendarSelection();
    },
    sendCalendarSelection: function () {
        const pending = sessionStorage.getItem(this.selectionStorageKey);

        if (this.isSavingCalendarSelection || !pending) {
            return;
        }

        this.isSavingCalendarSelection = true;
        app.request.post({data: {
            module: 'Appointments',
            action: 'Events',
            mode: 'SaveSelection',
            ...JSON.parse(pending),
        }}).then((error, result) => {
            this.isSavingCalendarSelection = false;

            if (sessionStorage.getItem(this.selectionStorageKey) !== pending) {
                this.sendCalendarSelection();
            } else if (!error && result?.success === true) {
                sessionStorage.removeItem(this.selectionStorageKey);
                app.helper.showSuccessNotification({message: app.vtranslate('JS_SAVED_SUCCESSFULLY')});
            } else {
                app.helper.showErrorNotification({message: error?.message || app.vtranslate('JS_ERROR')});
            }
        });
    },
    getSelectedTeamsValues: function () {
        const values = [];

        $('#users_groups_tabs .selectTeam:checked').each(function () {
            $.each($(this).data('values') || [], function (index, value) {
                if (-1 === values.indexOf(value)) {
                    values.push(value);
                }
            });
        });

        return values;
    },
    updateMassSelectTeams: function () {
        const teams = $('#users_groups_tabs .selectTeam'),
            checkedCount = teams.filter(':checked').length;

        $('#users_groups_tabs .massSelectTeams')
            .prop('checked', teams.length > 0 && checkedCount === teams.length)
            .prop('indeterminate', checkedCount > 0 && checkedCount < teams.length);
    },
    registerSelectUsersGroupsButton: function () {
        const self = this;

        $('.selectUsersGroups').on('click', function () {
            const values = $('[name="field_users_groups_modal"]').val();

            self.setButtonActive($('#users_groups_tabs .select_users'), 'custom');
            self.setUsersGroups(values);

            app.helper.hideModal();
        });
    },
    registerSelectedUserImages: function () {
        const self = this,
            selectElement = $('#field_users_groups'),
            plusElement = $('.selected_user_and_groups_toggle'),
            hiddenElement = $('.selected_user_and_groups_hidden');

        self.hiddenOwners = [];
        self.updateSelectedUserImages();

        selectElement.on('change', function () {
            self.updateSelectedUserImages();
        });

        $('#selected_user_and_groups_images').on('click', '.selected_image', function () {
            const row = $(this),
                ownerKey = row.data('ownerKey'),
                index = self.hiddenOwners.indexOf(ownerKey);

            if (-1 === index) {
                self.hiddenOwners.push(ownerKey);
            } else {
                self.hiddenOwners.splice(index, 1);
            }

            row.toggleClass('selectedOwnerHidden', -1 === index);
            self.updateEventsVisibility();
        });

        plusElement.on('click', function () {
            plusElement.addClass('hide');
            hiddenElement.removeClass('hide')
        });
    },
    removePopover: function () {
        $('.popover').remove();
    },
    retrieveCalendar: function () {
        const self = this,
            is24HourFormat = 24 === parseInt($('#hour_format').val()),
            hideDays = JSON.parse($('#hide_days').val()),
            slotDuration = self.getSlotDuration(),
            monthNames = [
                app.vtranslate('LBL_JANUARY'),
                app.vtranslate('LBL_FEBRUARY'),
                app.vtranslate('LBL_MARCH'),
                app.vtranslate('LBL_APRIL'),
                app.vtranslate('LBL_MAY'),
                app.vtranslate('LBL_JUNE'),
                app.vtranslate('LBL_JULY'),
                app.vtranslate('LBL_AUGUST'),
                app.vtranslate('LBL_SEPTEMBER'),
                app.vtranslate('LBL_OCTOBER'),
                app.vtranslate('LBL_NOVEMBER'),
                app.vtranslate('LBL_DECEMBER')
            ],
            monthNamesShort = [
                app.vtranslate('LBL_JAN'),
                app.vtranslate('LBL_FEB'),
                app.vtranslate('LBL_MAR'),
                app.vtranslate('LBL_APR'),
                app.vtranslate('LBL_MAY'),
                app.vtranslate('LBL_JUN'),
                app.vtranslate('LBL_JUL'),
                app.vtranslate('LBL_AUG'),
                app.vtranslate('LBL_SEP'),
                app.vtranslate('LBL_OCT'),
                app.vtranslate('LBL_NOV'),
                app.vtranslate('LBL_DEC')
            ],
            dayNames = [
                app.vtranslate('LBL_SUNDAY'),
                app.vtranslate('LBL_MONDAY'),
                app.vtranslate('LBL_TUESDAY'),
                app.vtranslate('LBL_WEDNESDAY'),
                app.vtranslate('LBL_THURSDAY'),
                app.vtranslate('LBL_FRIDAY'),
                app.vtranslate('LBL_SATURDAY')
            ],
            dayNamesShort = [
                app.vtranslate('LBL_SUN'),
                app.vtranslate('LBL_MON'),
                app.vtranslate('LBL_TUE'),
                app.vtranslate('LBL_WED'),
                app.vtranslate('LBL_THU'),
                app.vtranslate('LBL_FRI'),
                app.vtranslate('LBL_SAT')
            ],
            calendarElement = document.getElementById('calendar'),
            calendarConfig = {
                themeSystem: 'bootstrap5',
                dayHeaderContent: function (arg) {
                    return dayNames[arg.date.getDay()]
                },
                titleFormat: function (arg) {
                    return monthNames[arg.date['month']] + ' ' + arg.date['year'];
                },
                buttonText: {
                    'today': app.vtranslate('LBL_TODAY'),
                    'month': app.vtranslate('LBL_MONTH'),
                    'week': app.vtranslate('LBL_WEEK'),
                    'day': app.vtranslate('LBL_DAY'),
                    'listWeek': app.vtranslate('LBL_AGENDA')
                },
                weekText: '',
                allDayText: app.vtranslate('LBL_ALL_DAY'),
                editable: true,
                selectable: true,
                timeZone: $('#timezone').val(),
                firstDay: $('#day_of_week').val(),
                height: '100%',
                initialView: $('#calendar_view').val(),
                eventDisplay: 'block',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek,listRecords'
                },
                customButtons: {
                    listRecords: {
                        text: app.vtranslate('List'),
                        click: function () {
                            window.location = 'index.php?module=Appointments&view=List'
                        }
                    },
                },
                scrollTime: $('#scroll_hour').val(),
                expandRows: false,
                dayMaxEventRows: true,
                weekNumbers: true,
                slotDuration: slotDuration['slotDuration'],
                slotLabelInterval: slotDuration['slotLabelInterval'],
                slotLabelFormat: function (info) {
                    let minute = info.date.minute,
                        hour = info.date.hour,
                        am_pm = '';

                    if (0 !== minute) {
                        return '';
                    }

                    if (!is24HourFormat) {
                        if (12 < hour) {
                            hour -= 10;
                            am_pm = ' PM';
                        } else {
                            am_pm = ' AM';
                        }
                    }

                    return hour + ':00' + am_pm;
                },
                moreLinkContent: function (args) {
                    return app.vtranslate('More');
                },
                displayEventEnd: true,
                eventTimeFormat: {
                    hour: 'numeric',
                    minute: '2-digit',
                    meridiem: is24HourFormat ? false : 'short',
                    hour12: !is24HourFormat,
                },
                views: {
                    dayGridMonth: {
                        dayMaxEventRows: 4,
                        hiddenDays: hideDays,
                    },
                    timeGridWeek: {
                        dayHeaderContent: function (arg) {
                            return dayNames[arg.date.getDay()] + ' ' + arg.date.getDate();
                        },
                        titleFormat: function (arg) {
                            arg.startMonth = '';
                            arg.startYear = '';

                            if (arg.start['month'] !== arg.end['month']) {
                                arg.startMonth = monthNames[arg.start.month] + ' ';
                            }

                            if (arg.start['year'] !== arg.end['year']) {
                                arg.startYear = arg.start.year + ' ';
                            }

                            return arg.start.day + ' ' + arg.startMonth + arg.startYear + arg['defaultSeparator'] + arg.end.day + ' ' + monthNames[arg.end.month] + ' ' + arg.end.year;
                        },
                        dayMaxEventRows: 4,
                        hiddenDays: hideDays,
                    },
                    timeGridDay: {
                        titleFormat: function (arg) {
                            return arg.date.day + ' ' + monthNames[arg.date['month']] + ' ' + arg.date['year'];
                        },
                        dayMaxEventRows: 4,
                    },
                    listWeek: {
                        titleFormat: function (arg) {
                            arg.endMonth = '';

                            if (arg.start['month'] !== arg.end['month']) {
                                arg.endMonth = monthNames[arg.end.month] + ' ';
                            }

                            return arg.start.day + arg.defaultSeparator + arg.endMonth + arg.end.day + ' ' + monthNames[arg.start.month] + ' ' + arg.date.year;
                        },
                        hiddenDays: hideDays,
                    }
                },
                eventDidMount: function (info) {
                    self.registerEventDidMount(info);
                },
                events: function (date, successCallback, failureCallback) {
                    self.setDate(date.start, date.end);
                    self.retrieveEventsRange();

                    successCallback({
                        message: 'Success',
                        eventDisplay: 'none',
                    })
                    failureCallback({
                        message: 'Failure',
                        eventDisplay: 'none',
                    });
                },
                select: function (info) {
                    self.showQuickEdit(info);
                },
                eventResize: function (info) {
                    self.saveEventResizeAndDrop(info);
                },
                eventDrop: function (info) {
                    self.saveEventResizeAndDrop(info);
                },
            };

        self.calendar = new FullCalendar.Calendar(calendarElement, calendarConfig);
        self.calendar.render();
    },
    retrieveCalendarEvents: function (params) {
        const self = this;

        app.helper.showProgress();
        app.request.post({data: params}).then(function (error, data) {
            app.helper.hideProgress();

            if (!error) {
                self.setCalendarEvents(self.hasEmptyTeamSelection() ? [] : data.events);
                self.setRowsHeight();

                self.updateEventsVisibility();
            }
        });
    },
    retrieveEventsRange: function () {
        if (this.hasEmptyTeamSelection()) {
            this.setCalendarEvents([]);
            this.updateEventsVisibility();

            return;
        }

        const self = this,
            params = {
                module: 'Appointments',
                action: 'Events',
                mode: 'Range',
                start: self.startDate,
                end: self.endDate,
                filter: {
                    'calendar_type': self.getCalendarType(),
                    'users_groups': self.getUsersAndGroups(),
                    'event_types': self.getEventType(),
                }
            };

        self.retrieveCalendarEvents(params);
    },
    retrieveMassSelect: function (massSelect, fieldType) {
        let checked = 0,
            length = $(fieldType).length;

        $(fieldType).each(function () {
            if ($(this).is(':checked')) {
                checked += 1;
            }
        });

        if (length === checked) {
            $(massSelect).attr('checked', 'checked');
        } else {
            $(massSelect).removeAttr('checked');
        }
    },
    retrievePopoverContent: function (recordId, eventType) {
        let aDeferred = jQuery.Deferred(),
            self = this,
            params = {
                module: app.getModuleName(),
                view: 'Calendar',
                mode: 'PopoverContainer',
                recordId: recordId,
                eventTypeId: eventType,
            },
            record;

        if (self.popoverContents[recordId]) {
            record = self.popoverContents[recordId];

            aDeferred.resolve(record)
        } else {
            app.request.post({data: params}).then(function (error, data) {
                if (!error) {
                    self.popoverContents[recordId] = data;

                    aDeferred.resolve(record)
                }
            });
        }

        return aDeferred.promise();
    },
    saveEventResizeAndDrop: function (info) {
        const self = this,
            defaultValues = info.event['_def'],
            recordInfo = defaultValues['publicId'].split('x');

        if (parseInt(recordInfo[0])) {
            info.revert();
        } else {
            let isAllDay = defaultValues['allDay'],
                startDateObject = info.event.start,
                endDateObject = info.event.end ? info.event.end : info.event.start,
                startDate = self.convertToDateString(startDateObject),
                endDate = self.convertToDateString(endDateObject);

            if (isAllDay) {
                startDate += ' 00:00';
                let endMoment = moment(endDate);
                endMoment.subtract(1, 'days');

                endDate = endMoment.format('YYYY-MM-DD') + ' 00:00';
            } else {
                startDate += ' ' + self.convertToTimeString(startDateObject);
                endDate += ' ' + self.convertToTimeString(endDateObject);
            }

            if (!isAllDay && startDate === endDate) {
                let endMoment = moment(endDate);
                endMoment.add(1, 'hours');

                endDate = endMoment.format('YYYY-MM-DD HH:mm');
            }

            app.helper.showConfirmationBox({message: app.vtranslate('JS_DRAG_EDIT_CONFIRMATION')}).then(function () {
                const params = {
                    module: 'Appointments',
                    action: 'Calendar',
                    mode: 'UpdateDates',
                    record: recordInfo[1],
                    is_all_day: isAllDay ? 'Yes' : 'No',
                    start_date: startDate,
                    end_date: endDate
                };

                app.request.post({data: params}).then(function (error, data) {
                    if (!error && data['success']) {
                        app.helper.showSuccessNotification({message: data['message']});
                    } else {
                        info.revert();
                    }
                });
            }, function () {
                info.revert();
            });
        }
    },
    setButtonActive: function (buttonElement, selectionMode = buttonElement.data('selectionMode')) {
        let tabsContainer = $('#users_groups_tabs'),
            groupsActions = tabsContainer.find('.select_groups_actions'),
            usersActions = tabsContainer.find('.select_users_actions');

        this.selectionMode = selectionMode;
        tabsContainer.find('.active').removeClass('active');

        buttonElement.addClass('active');

        groupsActions.addClass('hide');
        usersActions.addClass('hide');

        if (buttonElement.is('.select_users')) {
            usersActions.removeClass('hide');
        }

        if (buttonElement.is('.select_groups')) {
            groupsActions.removeClass('hide');
        }
    },
    setCalendarEvent: function (value) {
        let self = this,
            eventId = value.id;

        self.setDisplayEvent(eventId);
        self.setEventData(eventId, value);

        if (!self.eventsObject[eventId]) {
            self.eventsObject[eventId] = self.calendar.addEvent(self.getEventData(eventId));
        }

        if (self.eventsObject[eventId]) {
            let event = self.eventsObject[eventId];

            event.setProp('borderColor', value['borderColor'])
            event.setProp('color', value['backgroundColor']);
            event.setProp('textColor', value['color']);
        }
    },
    setCalendarEvents: function (values) {
        const self = this;

        self.displayEvents = [];

        jQuery.each(values, function (index, value) {
            self.setCalendarEvent(value);
        });
    },
    setDate: function (start, end) {
        this.startDate = this.convertToDateString(start);
        this.endDate = this.convertToDateString(end);
    },
    setDisplayEvent: function (id) {
        this.displayEvents.push(id);
    },
    setEventData: function (id, info) {
        this.eventsData[id] = info;
    },
    setRowsHeight: function () {
        $('.fc-scrollgrid-sync-table tr').attr('style', 'height:16%;');
    },
    setUsersGroups: function (values) {
        const field = $('#field_users_groups'),
            selectedValues = values?.length || this.hasEmptyTeamSelection() ? values : this.getUserSelected();

        field.html('');

        $.each(selectedValues, function (valueKey, valueData) {
            field.append($('<option>').val(valueData).text(valueData).prop('selected', true));
        });

        field.trigger('change');
    },
    showQuickEdit: function (info) {
        const startDateString = info.startStr,
            endDateString = info.endStr,
            quickCreateNode = jQuery('#quickCreateModules').find('[data-name="Appointments"]'),
            quickCreateParams = {
                'noCache': false,
            };

        if (quickCreateNode.length <= 0) {
            app.helper.showErrorMessage(app.vtranslate('JS_NO_CREATE_OR_NOT_QUICK_CREATE_ENABLED'));
        }

        app.event.one('post.QuickCreateForm.show', function (event, form) {
            if (info.allDay) {
                let startDate = moment(startDateString.substring(0, 10), 'YYYY-MM-DD', true),
                    endDate = moment(endDateString.substring(0, 10), 'YYYY-MM-DD', true);

                endDate.subtract(1, 'days');

                form.find('[name="is_all_day"]').trigger('click');
                form.find('[name="datetime_start_date"]').val(startDate.format(vtUtils.getMomentDateFormat())).trigger('change');
                form.find('[name="datetime_end_date"]').val(endDate.format(vtUtils.getMomentDateFormat())).trigger('change');
            } else {
                let startDate = moment(startDateString),
                    endDate = moment(endDateString);

                form.find('[name="datetime_start_date"]').val(startDate.format(vtUtils.getMomentDateFormat())).trigger('change');
                form.find('[name="datetime_start_time"]').val(startDate.format(vtUtils.getMomentTimeFormat())).trigger('change');

                form.find('[name="datetime_end_date"]').val(endDate.format(vtUtils.getMomentDateFormat())).trigger('change');
                form.find('[name="datetime_end_time"]').val(endDate.format(vtUtils.getMomentTimeFormat())).trigger('change');
            }
        });

        quickCreateNode.trigger('click', quickCreateParams);
    },
    startDate: '',
    unsetDisplayEvent: function (id) {
        let index = this.displayEvents.indexOf(id);

        if (index > -1) {
            this.displayEvents[index] = '0x0';
        }
    },
    updateEvents: {},
    hiddenOwners: [],
    isEventOwnerHidden: function (event) {
        const owner = event.extendedProps ? event.extendedProps.owner : null;

        if (!owner || !owner.id || !this.hiddenOwners.length) {
            return false;
        }

        return this.hiddenOwners.indexOf(owner.id) !== -1;
    },
    updateEventsVisibility: function () {
        const self = this;

        $.each(self.getCalendarEvents(), function (index, event) {
            let eventId = self.getCalendarEventId(event);

            if (-1 === self.displayEvents.indexOf(eventId) || self.isEventOwnerHidden(event)) {
                event.setProp('display', 'none');
            } else {
                event.setProp('display', 'block');
            }
        });
    },
    updateSelectedUserImages: function () {
        const self = this,
            visibleElement = $('.selected_user_and_groups_visible'),
            hiddenElement = $('.selected_user_and_groups_hidden'),
            imagesPlusElement = $('.selected_user_and_groups_toggle'),
            selectUsers = self.getSelectedUserImages(),
            canRemoveOwner = Object.keys(selectUsers).length > 1,
            removeLabel = $('#selected_user_and_groups_images').data('removeLabel');

        visibleElement.html('');
        hiddenElement.html('');

        let appendElement = null,
            index = 0;

        $.each(selectUsers, function (userName, imageInfo) {
            const row = $('<div>').addClass('selected_image py-2 rounded row align-items-center')
                    .data('ownerKey', imageInfo.id)
                    .toggleClass('selectedOwnerHidden', self.hiddenOwners.indexOf(imageInfo.id) !== -1),
                avatar = $('<div>').addClass('col-auto pe-0');

            if (index < 20) {
                appendElement = visibleElement;
                imagesPlusElement.addClass('hide');
            } else {
                appendElement = hiddenElement;

                if (hiddenElement.is('.hide')) {
                    imagesPlusElement.removeClass('hide');
                }
            }

            if (imageInfo['image']) {
                row.addClass('selected_image_img text-truncate');
                avatar.append($('<img>').addClass('selected_img').attr('src', imageInfo.image).attr('alt', ''));
            } else {
                row.addClass('selected_image_text');
                avatar.append(self.getSelectedAvatar(imageInfo));
            }

            row.append(avatar, $('<div>').addClass('col selected_name text-truncate').text(imageInfo.name));

            if (canRemoveOwner) {
                const removeButton = $('<button type="button">').addClass('btn-close')
                    .attr('data-remove-user', imageInfo.id)
                    .attr('aria-label', removeLabel + ' ' + imageInfo.name);

                row.append($('<div>').addClass('col-auto ps-0').append(removeButton));
            }

            appendElement.append(row);
            index++;
        });

        let plusNumber = index - 5;

        imagesPlusElement.find('span').text('+' + plusNumber);
    },
    getSelectedAvatar: function (imageInfo) {
        const isUser = !imageInfo.icon || imageInfo.icon.indexOf('fa-user') !== -1,
            avatar = $('<i>').addClass('selected_i selected_avatar rounded-circle bg-opacity-10 bg-primary text-center');

        if (isUser) {
            avatar.addClass('fst-normal fw-semibold').text(imageInfo.label || '');
        } else {
            avatar.addClass(imageInfo.icon);
        }

        return avatar;
    },
});
