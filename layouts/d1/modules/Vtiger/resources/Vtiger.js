/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
/** @var Vtiger_Index_Js */
Vtiger.Class('Vtiger_Index_Js', {
    files: {},
    hideNC: true,
    quickPreviewRequestId: 0,

    getInstance: function () {
        return new Vtiger_Index_Js();
    },

    registerAiAvailabilityEvent() {
        // Capture clicks before the installed extension's inline handlers run.
        document.addEventListener('click', Vtiger_Index_Js.handleAiAvailabilityClick, true);
    },

    handleAiAvailabilityClick(event) {
        const trigger = event.target.closest?.('#menubar_AI, .aiChatComment');

        if (trigger) {
            event.preventDefault();
            event.stopPropagation();
            vtUtils.showAiAvailability(trigger);
        }
    },

    /**
     * Function to show the content of a file in an iframe
     * @param {type} e
     * @param {type} recordId
     * @returns {undefined}
     */
    previewFile: function (e, recordId, attachmentId) {
        e.stopPropagation();
        if (recordId) {
            var params = {
                module: 'ModComments',
                view: 'FilePreview',
                record: recordId,
                attachmentid: attachmentId
            };
            app.request.post({data: params}).then(function (err, res) {
                app.helper.showModal(res);
            });
        }
    },

    /**
     * Function to show email preview in popup
     */
    showEmailPreview: function (recordId, parentId) {
        var popupInstance = Vtiger_Popup_Js.getInstance();
        var params = {};
        params['module'] = "ITS4YouEmails";
        params['view'] = "ComposeEmail";
        params['mode'] = "emailPreview";
        params['record'] = recordId;
        params['parentId'] = parentId;
        params['relatedLoad'] = true;

        var callback = function (data) {
            emailPreviewClass = app.getModuleSpecificViewClass('EmailPreview', 'Vtiger');
            _controller = new window[emailPreviewClass]();
            _controller.registerEventsForActionButtons();
            var descriptionContent = data.find('#iframeDescription').val();
            descriptionContent = app.helper.purifyContent(descriptionContent);
            var frameElement = jQuery("#emailPreviewIframe")[0].contentWindow.document;
            frameElement.open();
            frameElement.close();
            jQuery('#emailPreviewIframe').contents().find('html').html(descriptionContent);
            jQuery("#emailPreviewIframe").height(jQuery('#emailPreviewIframe').contents().find('html').height());
            jQuery('#emailPreviewIframe').contents().find('html').find('a').on('click', function (e) {
                e.preventDefault();
                var url = jQuery(e.currentTarget).attr('href');
                window.open(url, '_blank');
            });
        }
        popupInstance.showPopup(params, null, callback);
    },

    /**
     * Function to show compose email popup based on number of
     * email fields in given module,if email fields are more than
     * one given option for user to select email for whom mail should
     * be sent,or else straight away open compose email popup
     * @params : accepts params object
     *
     * @cb: callback function to recieve the child window reference.
     */

    showComposeEmailPopup: function (params, cb) {
        var currentModule = "ITS4YouEmails";
        app.helper.showProgress();
        app.helper.checkServerConfig(currentModule).then(function (data) {
            if (data == true) {
                app.request.post({data: params}).then(function (err, data) {
                    if (err === null) {
                        data = jQuery(data);
                        var form = data.find('#SendEmailFormStep1');
                        var emailFields = form.find('.emailField');
                        var length = emailFields.length;
                        var emailEditInstance = new Emails_MassEdit_Js();

                        var prefsNeedToUpdate = form.find('#prefsNeedToUpdate').val();
                        if (prefsNeedToUpdate && length > 1) {
                            app.helper.hideProgress();
                            app.helper.showModal(data);
                            emailEditInstance.registerEmailFieldSelectionEvent(cb);
                            return true;
                        }

                        if (length > 1) {
                            var saveRecipientPref = form.find('#saveRecipientPrefs').is(':checked');
                            if (saveRecipientPref) {
                                var params = form.serializeFormData();
                                emailEditInstance.showComposeEmailForm(params).then(function (response) {
                                    jQuery(document).on('shown.bs.modal', function () {
                                        if (typeof cb === 'function') cb(response);
                                    });
                                });
                            } else {
                                app.helper.hideProgress();
                                app.helper.showModal(data);
                                emailEditInstance.registerEmailFieldSelectionEvent(cb);
                            }
                        } else {
                            emailFields.attr('checked', 'checked');
                            var params = form.serialize();
                            emailEditInstance.showComposeEmailForm(params).then(function (response) {
                                jQuery(document).on('shown.bs.modal', function () {
                                    if (typeof cb === 'function') cb(response);
                                });
                            });
                        }
                    }
                });
            } else {
                app.helper.showAlertBox({'message': app.vtranslate('JS_EMAIL_SERVER_CONFIGURATION')});
                app.helper.hideProgress();
            }
        });
    },

    showRecipientPreferences: function (module) {
        var params = {
            module: module,
            view: "RecipientPreferences",
        };

        var callback = function (data) {
            var form = jQuery(data).find('#recipientsForm');
            if (form.find('#multiEmailContainer').height() > 300) {
                app.helper.showVerticalScroll(form.find('#multiEmailContainer'), {
                    setHeight: '300px',
                    autoHideScrollbar: false,
                });
            }

            form.on('submit', function (e) {
                e.preventDefault();
                form.find('.savePreference').attr('disabled', true);
                var params = form.serialize();
                app.helper.hideModal();
                app.helper.showProgress();
                app.request.post({"data": params}).then(function (err, data) {
                    if (err == null) {
                        app.helper.hideProgress();
                        app.helper.showSuccessNotification({"message": ''});
                    } else {
                        app.helper.showErrorNotification({"message": ''});
                    }
                });
            });
        }

        app.helper.showProgress();
        app.request.post({"data": params}).then(function (err, data) {
            if (err == null) {
                app.helper.hideProgress();
                app.helper.showModal(data, {"cb": callback});
            }
        });
    },
    showMap: function (e, moduleName, recordId) {
        let params1 = {
            'module': 'Google',
            'action': 'MapAjax',
            'mode': 'getLocation',
            'recordid': recordId,
            'source_module': moduleName,
        };

        app.request.post({data: params1}).then(function (error, response) {
            let result = JSON.parse(response),
                address = result.address,
                location = jQuery.trim((address).replace(/\,/g, " "));

            if (!location) {
                app.helper.showAlertNotification({message: app.vtranslate('Please add address information to view on map')});
                return false;
            } else {
                let params = {
                        'module': 'Google',
                        'view': 'Map',
                        'mode': 'showMap',
                        'viewtype': 'detail',
                        'record': recordId,
                        'source_module': moduleName
                    },
                    popupInstance = Vtiger_Popup_Js.getInstance();

                popupInstance.showPopup(params, '', function (data) {
                    let mapInstance = new Google_Map_Js();
                    mapInstance.showMap(data);
                });
            }
        });
    },
    addTags() {
        app.event.trigger('Request.MassTag.show', $('.tagContainer'), {'record': app.getRecordId()});
    },

    /**
     * Function registers event for Calendar Reminder popups
     */
    registerActivityReminder: function () {
        var activityReminderInterval = app.getActivityReminderInterval();
        if (activityReminderInterval != '') {
            var cacheActivityReminder = app.storage.get('activityReminder', 0);
            var currentTime = new Date().getTime() / 1000;
            var nextActivityReminderCheck = app.storage.get('nextActivityReminderCheckTime', 0);
            //If activity Reminder Changed, nextActivityReminderCheck should reset
            if (activityReminderInterval != cacheActivityReminder) {
                nextActivityReminderCheck = 0;
            }
            if (currentTime >= nextActivityReminderCheck) {
                Vtiger_Index_Js.requestReminder();
            } else {
                var nextInterval = nextActivityReminderCheck - currentTime;
                setTimeout(function () {
                    Vtiger_Index_Js.requestReminder()
                }, nextInterval * 1000);
            }
        }
    },

    /**
     * Function request for reminder popups
     */
    requestReminder: function () {
        let activityReminder = app.getActivityReminderInterval();

        if (!activityReminder) {
            return;
        }

        let currentTime = new Date().getTime() / 1000;
        //requestReminder function should call after activityreminder popup interval
        setTimeout(function () {
            Vtiger_Index_Js.requestReminder()
        }, activityReminder * 1000);
        app.storage.set('activityReminder', activityReminder);
        //setting next activity reminder check time
        app.storage.set('nextActivityReminderCheckTime', currentTime + parseInt(activityReminder));

        app.request.post({
            'data': {
                'module': 'Appointments',
                'action': 'ActivityReminder',
                'mode': 'getReminders'
            }
        }).then(function (error, data) {
            if (!error && data) {
                $.each(data, function (recordId, recordInfo) {
                    if ('object' === typeof recordInfo) {
                        Vtiger_Index_Js.showReminderPopup(recordInfo);
                    }
                });
            }
        });
    },

    /**
     * Function display the Reminder popup
     */
    showReminderPopup: function (record) {
        let headers = '';
        if ('undefined' !== typeof record['header_fields']) {
            $(record['header_fields']).each(function (index, element) {
                headers += '<div class="col-sm-12 font13px">' + element['label'] + ' : ' + record[element['name']] + '</div>';
            });
        }

        let notifyParams = {
                'title': '<a target="_blank" href="index.php?module=' + record['record_module'] + '&view=Detail&record=' + record['record_id'] + '">' + record.label + '</a>&nbsp;&nbsp;' +
                    '<i id="reminder-postpone-' + record.id + '" title="' + app.vtranslate('JS_POSTPONE') + '" class="cursorPointer fa fa-clock-o"></i>',
                'message': '<div class="col-sm-12">' +
                    '<div class="row">' +
                    headers +
                    '</div>' +
                    '</div>'
            },
            settings = {
                'element': 'body',
                'type': 'danger',
                'delay': 0
            };

        jQuery.notify(notifyParams, settings);

        const reminderPostpone = jQuery('#reminder-postpone-' + record.id);

        reminderPostpone.on('click', function (e) {
            app.request.post({
                'data': {
                    'module': 'Appointments',
                    'action': 'ActivityReminder',
                    'mode': 'postpone',
                    'record': record.id
                }
            }).then(function (error, data) {
                if (!error && data['success']) {
                    jQuery(e.currentTarget).closest('[data-notify="container"]').find('[data-notify="dismiss"]').trigger('click');
                }
            });
        });
        reminderPostpone.closest('[data-notify="container"]').draggable({'containment': 'body'});
    }

}, {
    _SearchIntiatedEventName: 'VT_SEARCH_INTIATED',
    usernames: [],
    userList: {},
    autoFillElement: false,

    init: function () {
        this.addComponents();
        this.initContainer();
    },
    addComponents: function () {
        this.addComponent('Vtiger_BasicSearch_Js');
    },
    registerModuleQtips: function () {
        jQuery('.module-qtip').qtip({
            position: {
                my: 'left center',
                at: 'center right',
                adjust: {
                    y: 1
                }
            },
            style: {
                classes: 'qtip-dark qtip-shadow module-name-tooltip'
            },
            show: {
                delay: 500
            }
        });
    },

    registerEvents: function () {
        this.registerGlobalSearch();
        this.registerModuleQtips();
        this.registerAdvanceSeachIntiator();
        this.registerQuickCreateEvent();
        this.registerQuickCreateSubMenus();
        this.registerPostQuickCreateEvent();
        this.registerFileChangeEvent();
        this.registerMultiUpload();
        this.registerHoverEventOnAttachment();
        this.modulesMenuClearIconTitle();
        Vtiger_Index_Js.registerActivityReminder();
        //reference preview event registeration
        this.registerReferencePreviewEvent();
        this.registerEventForPostSaveFail();
        this.registerAmountCurrencyEvents();

        vtUtils.enableTooltips();
    },

    /**
     * Currency menu of an amount with its own currency (uitype 35): the chosen currency goes to the hidden currency
     * input and its symbol to the button. One delegated handler serves edit forms, quick create and inline edit.
     */
    registerAmountCurrencyEvents: function () {
        jQuery(document).off('click.amountCurrency').on('click.amountCurrency', '.amountCurrencyOption', function (e) {
            e.preventDefault();

            const option = jQuery(this),
                inputGroup = option.closest('.input-group');

            inputGroup.find('.amountCurrencySelect')
                .val(option.data('value'))
                .attr('data-symbol', option.data('symbol'))
                .trigger('change');
            inputGroup.find('.amountCurrencyToggle').text(option.data('symbol'));
            inputGroup.find('.amountCurrencyOption').removeClass('active');
            option.addClass('active');
        });
    },

    addBodyScroll: function () {
        app.helper.showVerticalScroll(
            $("body"),
            {
                setHeight: $(window).height() - 92,
                theme: "inset-dark",
                alwaysShowScrollbar: 2,
                autoExpandScrollbar: true,
                live: "on",
                setTop: 0,
                scrollInertia: 70,
                mouseWheel: {preventDefault: true}

            }
        );
    },

    registerPostQuickCreateEvent: function () {
        var thisInstance = this;

        app.event.on("post.QuickCreateForm.show", function (event, form) {
            form.find('#goToFullForm').on('click', function (e) {
                window.onbeforeunload = true;
                let form = jQuery(e.currentTarget).closest('form'),
                    editViewUrl = jQuery(e.currentTarget).data('editViewUrl');

                if (typeof goToFullFormCallBack != "undefined") {
                    goToFullFormCallBack(form);
                }

                thisInstance.quickCreateGoToFullForm(form, editViewUrl);
            });
        });
    },

    /**
     * Function to navigate from quickcreate to editView Fullform
     * @param form
     * @param editViewUrl
     */
    quickCreateGoToFullForm: function (form, editViewUrl) {
        let cloneForm = $(form).clone(),
            updateFormData = app.convertUrlToDataParams(editViewUrl);

        cloneForm.find('[name="action"]').remove();
        cloneForm.find('[name="picklistDependency"]').remove();

        $.each(updateFormData, function (index, value) {
            let element = cloneForm.find('[name="' + index + '"]')

            if (element.length) {
                element.val(value)
            } else {
                cloneForm.append('<input type="hidden" name="' + index + '" value="' + value + '" />')
            }
        });

        $('body').append(cloneForm)

        cloneForm.submit();
    },

    registerQuickCreateSubMenus: function () {
        jQuery("#quickCreateModules").on("click", ".quickCreateModuleSubmenu", function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            jQuery(e.currentTarget).closest('.dropdown').toggleClass('open');
        });
    },

    /**
     * Function to register Quick Create Event
     * @returns {undefined}
     */
    registerQuickCreateEvent: function () {
        const self = this;

        jQuery("#quickCreateModules").on("click", ".quickCreateModule", function (e, params) {
            let quickCreateElem = jQuery(e.currentTarget),
                quickCreateUrl = quickCreateElem.data('url'),
                quickCreateModuleName = quickCreateElem.data('name');

            if (typeof params === 'undefined') {
                params = {};
            }

            if (typeof params.callbackFunction === 'undefined') {
                params.callbackFunction = function (data, err) {
                    //fix for Refresh list view after Quick create
                    let parentModule = app.getModuleName(),
                        viewname = app.view();

                    if (quickCreateModuleName === parentModule && viewname === 'List') {
                        app.controller().loadListViewRecords();
                    }
                };
            }

            app.helper.showProgress();
            self.getQuickCreateForm(quickCreateUrl, quickCreateModuleName, params).then(function (data) {
                app.helper.hideProgress();
                let callbackparams = {
                    'cb': function (container) {
                        self.registerPostReferenceEvent(container);
                        app.event.trigger('post.QuickCreateForm.show', form);
                        app.helper.registerLeavePageWithoutSubmit(form);
                        app.helper.registerModalDismissWithoutSubmit(form);
                    },
                    backdrop: 'static',
                    keyboard: false
                }

                app.helper.showModal(data, callbackparams);

                let form = jQuery('form[name="QuickCreate"]'),
                    moduleName = form.find('[name="module"]').val(),
                    Options = {
                        scrollInertia: 200,
                        autoHideScrollbar: true,
                        setHeight: '80vh',
                    }

                app.helper.showVerticalScroll(jQuery('form[name="QuickCreate"] .modal-body'), Options);

                let targetInstance = self,
                    moduleInstance = Vtiger_Edit_Js.getInstanceByModuleName(moduleName);

                if (typeof (moduleInstance.quickCreateSave) === 'function') {
                    targetInstance = moduleInstance;
                    targetInstance.registerBasicEvents(form);
                }

                vtUtils.applyFieldElementsView(form);
                targetInstance.quickCreateSave(form, params);
            });
        });
    },

    /**
     * Function to register quick create tab events
     */
    registerQuickcreateTabEvents: function (form) {
        var thisInstance = this;
        var tabElements = form.closest('.modal-content').find('.nav.nav-pills , .nav.nav-tabs').find('a');

        //This will remove the name attributes and assign it to data-element-name . We are doing this to avoid
        //Multiple element to send as in calendar
        var quickCreateTabOnHide = function (tabElement) {
            var container = jQuery(tabElement.attr('data-target'));

            container.find('[name]').each(function (index, element) {
                element = jQuery(element);
                element.attr('data-element-name', element.attr('name')).removeAttr('name');
            });
        };

        //This will add the name attributes and get value from data-element-name . We are doing this to avoid
        //Multiple element to send as in calendar
        var quickCreateTabOnShow = function (tabElement) {
            var container = jQuery(tabElement.attr('data-target'));

            container.find('[data-element-name]').each(function (index, element) {
                element = jQuery(element);
                element.attr('name', element.attr('data-element-name')).removeAttr('data-element-name');
            });
        };

        tabElements.on('shown.bs.tab', function (e) {
            var previousTab = jQuery(e.relatedTarget);
            var currentTab = jQuery(e.currentTarget);

            quickCreateTabOnHide(previousTab);
            quickCreateTabOnShow(currentTab);

            //while switching tabs we have to show scroll bar
            //thisInstance.showQuickCreateScrollBar(form);
            //while switching tabs we have to clear the invalid fields list
            //form.data('jqv').InvalidFields = [];
        });

        //remove name attributes for inactive tab elements
        quickCreateTabOnHide(tabElements.closest('li').filter(':not(.active)').find('a'));
    },

    /**
     * Register Quick Create Save Event
     * @param {type} form
     * @returns {undefined}
     */
    quickCreateSave: function (form, invokeParams) {
        var params = {
            submitHandler: function (form) {
                // to Prevent submit if already submitted
                jQuery("button[name='saveButton']").attr("disabled", "disabled");
                if (this.numberOfInvalids() > 0) {
                    return false;
                }
                const attachmentInputs = Array.from(form.querySelectorAll('.js-attachment-upload input[type="file"]')),
                    hasAttachments = attachmentInputs.some(input => !input.disabled && input.files.length > 0),
                    formData = hasAttachments ? new FormData(form) : jQuery(form).serialize(),
                    request = {data: formData};

                if (hasAttachments) {
                    // Omit empty file fields so Safari can submit the multipart request.
                    attachmentInputs.filter(input => !input.files.length).forEach(input => formData.delete(input.name));
                    request.processData = false;
                    request.contentType = false;
                }

                app.request.post(request).then(function (err, data) {
                    app.helper.hideProgress();
                    if (err === null) {
                        jQuery('.vt-notification').remove();
                        app.event.trigger("post.QuickCreateForm.save", data, jQuery(form).serializeFormData());
                        app.helper.hideModal();
                        var message = typeof formData.record !== 'undefined' ? app.vtranslate('JS_RECORD_UPDATED') : app.vtranslate('JS_RECORD_CREATED');
                        app.helper.showSuccessNotification({"message": message}, {delay: 4000});
                        invokeParams.callbackFunction(data, err);
                        //To unregister onbefore unload event registered for quickcreate
                        window.onbeforeunload = null;
                    } else {
                        app.event.trigger('post.save.failed', err);
                        jQuery("button[name='saveButton']").removeAttr('disabled');
                    }
                });
            },
            validationMeta: quickcreate_uimeta
        };
        form.vtValidate(params);
    },

    /**
     * Function to get Quick Create Form
     * @param {type} url
     * @param {type} moduleName
     * @returns {unresolved}
     */
    getQuickCreateForm: function (url, moduleName, params) {
        var aDeferred = jQuery.Deferred();
        var requestParams = app.convertUrlToDataParams(url);
        jQuery.extend(requestParams, params.data);
        app.request.post({data: requestParams}).then(function (err, data) {
            aDeferred.resolve(data);
        });
        return aDeferred.promise();
    },
    registerAppTriggerEvent: function () {
        console.log('Remove function registerAppTriggerEvent');
    },
    registerGlobalSearch: function () {
        const self = this;
        jQuery('.search-link .keyword-input').on('keypress', function (e) {
            if (e.which === 13) {
                let element = jQuery(e.currentTarget),
                    data = {};

                data['searchValue'] = element.val();
                element.trigger(self._SearchIntiatedEventName, data);
            }
        });
    },

    registerAdvanceSeachIntiator: function () {
        jQuery('#adv-search').on('click', function (e) {
            let advanceSearchInstance = new Vtiger_AdvanceSearch_Js();
            advanceSearchInstance.advanceSearchTriggerIntiatorHandler();
//			advanceSearchInstance.initiateSearch().then(function() {
//				advanceSearchInstance.selectBasicSearchValue();
//			});
        });
    },

    /**
     * Function which will handle the reference auto complete event registrations
     * @params - container <jQuery> - element in which auto complete fields needs to be searched
     */
    registerAutoCompleteFields: function (container) {
        var thisInstance = this;
        container.find('input.autoComplete').autocomplete({
            'appendTo': container.closest('.modal').length ? container.closest('.modal') : null,
            'minLength': '3',
            'source': function (request, response) {
                //element will be array of dom elements
                //here this refers to auto complete instance
                var inputElement = jQuery(this.element[0]);
                var searchValue = request.term;
                var params = thisInstance.getReferenceSearchParams(inputElement);
                params.module = params.module || app.getModuleName();
                params.search_value = searchValue;
                if (params.search_module && params.search_module != 'undefined') {
                    thisInstance.searchModuleNames(params).then(function (data) {
                        var reponseDataList = new Array();
                        var serverDataFormat = data;
                        if (serverDataFormat.length <= 0) {
                            jQuery(inputElement).val('');
                            serverDataFormat = new Array({
                                'label': 'No Results Found',
                                'type': 'no results'
                            });
                        }
                        for (var id in serverDataFormat) {
                            var responseData = serverDataFormat[id];
                            reponseDataList.push(responseData);
                        }
                        response(reponseDataList);
                    });
                } else {
                    jQuery(inputElement).val('');
                    serverDataFormat = new Array({
                        'label': 'No Results Found',
                        'type': 'no results'
                    });
                    response(serverDataFormat);
                }
            },
            'select': function (event, ui) {
                var selectedItemData = ui.item;
                //To stop selection if no results is selected
                if (typeof selectedItemData.type != 'undefined' && selectedItemData.type == "no results") {
                    return false;
                }
                var element = jQuery(this);
                var parent = element.closest('td');
                if (parent.length == 0) {
                    parent = element.closest('.fieldValue');
                }
                var sourceField = parent.find('.sourceField');
                selectedItemData.record = selectedItemData.id;
                selectedItemData.source_module = parent.find('input[name="popupReferenceModule"]').val();
                selectedItemData.selectedName = selectedItemData.label;
                var fieldName = sourceField.attr("name");
                parent.find('input[name="' + fieldName + '"]').val(selectedItemData.id);
                element.attr("value", selectedItemData.id);
                element.data("value", selectedItemData.id);
                parent.find('.clearReferenceSelection').removeClass('hide');
                parent.find('.referencefield-wrapper').addClass('selected');
                element.attr("disabled", "disabled");
                //trigger reference field selection event
                sourceField.trigger(Vtiger_Edit_Js.referenceSelectionEvent, selectedItemData);
                //trigger post reference selection
                sourceField.trigger(Vtiger_Edit_Js.postReferenceSelectionEvent, {'data': selectedItemData});
            }
        });
    },

    /**
     * Function to register clear reference selection event
     * @param <jQUery> container
     */
    registerClearReferenceSelectionEvent: function (container) {
        container.off('click.vtigerReferenceClear', '.clearReferenceSelection');
        container.on('click.vtigerReferenceClear', '.clearReferenceSelection', function (e) {
            e.preventDefault();
            var element = jQuery(e.currentTarget);
            var parentTdElement = element.closest('td');
            if (parentTdElement.length == 0) {
                parentTdElement = element.closest('.fieldValue');
            }
            var inputElement = parentTdElement.find('.inputElement');
            var fieldName = parentTdElement.find('.sourceField').attr("name");

            parentTdElement.find('.referencefield-wrapper').removeClass('selected');
            inputElement.removeAttr("disabled").removeAttr('readonly');
            inputElement.attr("value", "");
            inputElement.data('value', '');
            inputElement.val("");
            parentTdElement.find('input[name="' + fieldName + '"]').val("").trigger('change');
            element.addClass('hide');
            element.trigger(Vtiger_Edit_Js.referenceDeSelectionEvent);
        });
    },

    /**
     * Function which will register event for create of reference record
     * This will allow users to create reference record from edit view of other record
     */
    registerReferenceCreate: function (container) {
        let self = this;
        container.on('click', '.createReferenceRecord', function (e) {
            let element = jQuery(e.currentTarget),
                parentElement = self.getParentElement(element);

            self.referenceCreateHandler(parentElement);
        });
    },

    /**
     * Funtion to register popup search event for reference field
     * @param <jQuery> container
     */
    referenceModulePopupRegisterEvent: function (container) {
        let self = this;

        container.off('click.vtigerReferencePopup', '.relatedPopup');
        container.on('click.vtigerReferencePopup', '.relatedPopup', function (e) {
            self.openPopUp(e);
        });
        container.off('change.vtigerReferenceModule', '.referenceModulesList');
        container.on('change.vtigerReferenceModule', '.referenceModulesList', function (e) {
            let element = jQuery(e.currentTarget),
                parentElement = self.getParentElement(element),
                popupReferenceModule = element.val(),
                referenceModuleElement = jQuery('input[name="popupReferenceModule"]', parentElement).length ? jQuery('input[name="popupReferenceModule"]', parentElement) : jQuery('input.popupReferenceModule', parentElement),
                prevSelectedReferenceModule = referenceModuleElement.val();

            referenceModuleElement.val(popupReferenceModule);

            //If Reference module is changed then we should clear the previous value
            if (prevSelectedReferenceModule !== popupReferenceModule) {
                parentElement.find('.clearReferenceSelection').trigger('click');
            }
        });
    },

    /**
     * Function to open popup list modal
     */
    openPopUp: function (e) {
        let thisInstance = this,
            parentElem = thisInstance.getParentElement(jQuery(e.target)),
            params = this.getPopUpParams(parentElem);

        params.view = 'Popup';

        let isMultiple = false;

        if (params.multi_select) {
            isMultiple = true;
        }

        let sourceFieldElement = jQuery('input[class="sourceField"]', parentElem),
            prePopupOpenEvent = jQuery.Event(Vtiger_Edit_Js.preReferencePopUpOpenEvent);

        sourceFieldElement.trigger(prePopupOpenEvent);

        if (prePopupOpenEvent.isDefaultPrevented()) {
            return;
        }

        let popupInstance = Vtiger_Popup_Js.getInstance();

        app.event.off(Vtiger_Edit_Js.popupSelectionEvent);
        app.event.one(Vtiger_Edit_Js.popupSelectionEvent, function (e, data) {
            let responseData = JSON.parse(data),
                dataList = new Array();

            jQuery.each(responseData, function (key, value) {
                let counter = 0;

                for (let valuekey in value) {
                    if (valuekey == 'name') continue;
                    if (typeof valuekey == 'object') continue;

                    let data = {
                        'name': value.name,
                        'id': key
                    }

                    if (valuekey === 'info') {
                        data['name'] = value.name;
                    }

                    dataList.push(data);

                    if (!isMultiple && counter === 0) {
                        counter++;
                        thisInstance.setReferenceFieldValue(parentElem, data);
                    }
                }
            });

            if (isMultiple) {
                sourceFieldElement.trigger(Vtiger_Edit_Js.refrenceMultiSelectionEvent, {'data': dataList});
            }

            sourceFieldElement.trigger(Vtiger_Edit_Js.postReferenceSelectionEvent, {'data': responseData});
        });

        popupInstance.showPopup(params, Vtiger_Edit_Js.popupSelectionEvent, function () {
        });
    },

    /**
     * Functions changes the value of max upload size variable
     * @param {type} container
     * @returns {unresolved}
     */
    getMaxiumFileUploadingSize: function (container) {
        //TODO : get it from the server

        return container.find('.maxUploadSize').data('value');
    },

    /**
     * Function display file size in kb,mb,gb etc
     */
    convertFileSizeInToDisplayFormat: function (fileSizeInBytes) {
        var i = -1;
        var byteUnits = [' kB', ' MB', ' GB', ' TB', 'PB', 'EB', 'ZB', 'YB'];
        do {
            fileSizeInBytes = fileSizeInBytes / 1024;
            i++;
        } while (fileSizeInBytes > 1024);

        return Math.max(fileSizeInBytes, 0.1).toFixed(1) + byteUnits[i];

    },

    /**
     * Function will trigger whenever customer filename got added or changed
     * @returns {undefined}
     */
    registerFileChangeEvent: function () {
        let thisInstance = this,
            container = jQuery('body');

        Vtiger_Index_Js.files = '';

        container.on('change', 'input[name="filename[]"], input[name="imagename[]"]', function (e) {
            if (e.target.type === 'text') return false;

            let files_uploaded = [],
                fileSize = 0,
                element = container.find('input[name="filename[]"],input[name="imagename[]"]');

            element.each(function (key, element) {
                if ('undefined' !== typeof element.files[0]) {
                    files_uploaded[key] = element.files[0];
                    fileSize += Number(element.files[0]['size']);
                }
            });

            Vtiger_Index_Js.files = files_uploaded;

            //ignore all other types than file
            if (element.attr('type') !== 'file') {
                return;
            }

            let uploadFileSizeHolder = element.closest('.fileUploadContainer').find('.uploadedFileSize'),
                maxFileSize = thisInstance.getMaxiumFileUploadingSize(container);

            if (fileSize > maxFileSize) {
                jQuery('.MultiFile-label:last-child .MultiFile-remove').click();

                app.helper.showErrorNotification({message: app.vtranslate('JS_EXCEEDS_MAX_UPLOAD_SIZE')});
            } else {
                if (container.length > 1) {
                    jQuery('div.fieldsContainer').find('form#I_form').find('input[name="filename"]').css('width', '80px');
                    jQuery('div.fieldsContainer').find('form#W_form').find('input[name="filename"]').css('width', '80px');
                } else {
                    container.find('input[name="filename[]"]').css('width', '80px');
                }
            }
        });
    },


    /**
     * Will register multiple file upload plugin
     * @returns {undefined}
     * Reference: http://www.fyneworks.com/jquery/multifile/
     */
    registerMultiUpload: function () {
        var indexInstance = Vtiger_Index_Js.getInstance();
        if (jQuery('input[type="file"].multi').is(":visible")) { //if the container is visible on the page
            jQuery('input[type="file"]').MultiFile();
            indexInstance.registerHoverEventOnAttachment();
        } else {
            setTimeout(indexInstance.registerMultiUpload, 50); //wait 50 ms, then try again
        }
    },

    //removed toggle class for quickcreate

    /**
     * Function register on mouseover and mouseout events
     * @returns {undefined}
     */
    registerHoverEventOnAttachment: function () {
        jQuery('body').on('mouseover', '.filePreview', function (e) {
            jQuery(e.currentTarget).closest('div').find('a[name="downloadfile"]').removeClass('hide').css('display', 'block');
        }).on('mouseout', '.filePreview', function (e) {
            jQuery(e.currentTarget).closest('div').find('a[name="downloadfile"]').addClass('hide');
        });
    },
    /*
     * Function to get reference select popup parameters
     */
    getPopUpParams: function (container) {
        let params = {},
            sourceModule = app.getModuleName(),
            editTaskContainer = jQuery('[name="editTask"]');

        if (editTaskContainer.length > 0) {
            sourceModule = editTaskContainer.find('#sourceModule').val();
        }

        let quickCreateContainer = jQuery('[name="QuickCreate"]');

        if (quickCreateContainer.length) {
            sourceModule = quickCreateContainer.find('input[name="module"]').val();
        }

        let searchResultContainer = jQuery('#searchResults-container');

        if (searchResultContainer.length) {
            sourceModule = jQuery('select#searchModuleList').val();
        }

        let popupReferenceModuleElement = jQuery('input[name="popupReferenceModule"]', container).length ? jQuery('input[name="popupReferenceModule"]', container) : jQuery('input.popupReferenceModule', container),
            popupReferenceModule = popupReferenceModuleElement.val(),
            sourceFieldElement = jQuery('input[class="sourceField"]', container);

        if (!sourceFieldElement.length) {
            sourceFieldElement = jQuery('input.sourceField', container);
        }

        let sourceField = sourceFieldElement.attr('name'),
            sourceRecordElement = jQuery('input[name="record"]'),
            sourceRecordId = '',
            recordId = app.getRecordId();

        if (sourceRecordElement.length > 0) {
            sourceRecordId = sourceRecordElement.val();
        } else if (recordId) {
            sourceRecordId = recordId;
        } else if (app.view() === 'List') {
            let editRecordId = jQuery('#listview-table').find('tr.listViewEntries.edited').data('id');

            if (editRecordId) {
                sourceRecordId = editRecordId;
            }
        }

        if (searchResultContainer.length) {
            sourceRecordId = searchResultContainer.find('tr.listViewEntries.edited').data('id')
        }

        const form = container.closest('form.recordEditView');

        if (form.length) {
            sourceModule = form.find('[name="module"]').first().val() || sourceModule;
            sourceRecordId = form.find('[name="record"]').first().val() || '';
        }

        let isMultiple = false;

        if (sourceFieldElement.data('multiple')) {
            isMultiple = true;
        }

        // TODO : Need to recheck. We don't have reference field module name if that module is disabled
        if (typeof popupReferenceModule == "undefined") {
            popupReferenceModule = "undefined";
        }

        params = {
            'module': popupReferenceModule,
            'src_module': sourceModule,
            'src_field': sourceField,
            'src_record': sourceRecordId
        }

        if (isMultiple) {
            params.multi_select = true;
        }

        return params;
    },

    /*
     * Function to set reference field value
     */
    setReferenceFieldValue: function (container, params) {
        let sourceField = container.find('input.sourceField').attr('name'),
            fieldElement = container.find('input[name="' + sourceField + '"]'),
            sourceFieldDisplay = sourceField + "_display",
            fieldDisplayElement = container.find('input[name="' + sourceFieldDisplay + '"]'),
            popupReferenceModuleElement = container.find('input[name="popupReferenceModule"]').length ? container.find('input[name="popupReferenceModule"]') : container.find('input.popupReferenceModule'),
            popupReferenceModule = popupReferenceModuleElement.val(),
            selectedName = params.name,
            id = params.id;

        if (id && selectedName) {
            if (!fieldDisplayElement.length) {
                fieldElement.attr('value', id);
                fieldElement.data('value', id);
                fieldElement.val(selectedName);
                fieldElement.attr('readonly', 'readonly');
                fieldElement.attr('disabled', 'disabled');
            } else {
                fieldElement.val(id);
                fieldElement.data('value', id);
                fieldDisplayElement.val(selectedName);

                if (selectedName) {
                    fieldDisplayElement.attr('readonly', 'readonly');
                    fieldDisplayElement.attr('disabled', 'disabled');
                } else {
                    fieldDisplayElement.removeAttr("readonly");
                    fieldDisplayElement.removeAttr("disabled");
                }
            }

            if (selectedName) {
                fieldElement.parent().find('.clearReferenceSelection').removeClass('hide');
                fieldElement.parent().find('.referencefield-wrapper').addClass('selected');
            } else {
                fieldElement.parent().find('.clearReferenceSelection').addClass('hide');
                fieldElement.parent().find('.referencefield-wrapper').removeClass('selected');
            }

            fieldElement.trigger(Vtiger_Edit_Js.referenceSelectionEvent, {'source_module': popupReferenceModule, 'record': id, 'selectedName': selectedName});
        }
    },

    /*
     * Function to get referenced module name
     */
    getReferencedModuleName: function (parentElement) {
        var referenceModuleElement = jQuery('input[name="popupReferenceModule"]', parentElement).length ?
            jQuery('input[name="popupReferenceModule"]', parentElement) : jQuery('input.popupReferenceModule', parentElement);
        return referenceModuleElement.val();
    },

    /*
     * Function to show quick create modal while creating from reference field
     */
    referenceCreateHandler: function (container) {
        var thisInstance = this;
        var postQuickCreateSave = function (data) {
            var module = thisInstance.getReferencedModuleName(container);
            var params = {};
            params.name = data._recordLabel;
            params.id = data._recordId;
            params.module = module;
            thisInstance.setReferenceFieldValue(container, params);

            var tdElement = thisInstance.getParentElement(container.find('[value="' + module + '"]'));
            var sourceField = tdElement.find('input[class="sourceField"]').attr('name');
            var fieldElement = tdElement.find('input[name="' + sourceField + '"]');
            thisInstance.autoFillElement = fieldElement;
            thisInstance.postRefrenceSearch(params, container);

            tdElement.find('input[class="sourceField"]').trigger(Vtiger_Edit_Js.postReferenceQuickCreateSave, {'data': data});
        }

        var referenceModuleName = this.getReferencedModuleName(container);
        var quickCreateNode = jQuery('#quickCreateModules').find('[data-name="' + referenceModuleName + '"]');
        if (quickCreateNode.length <= 0) {
            var notificationOptions = {
                'title': app.vtranslate('JS_NO_CREATE_OR_NOT_QUICK_CREATE_ENABLED')
            }
            app.helper.showAlertNotification(notificationOptions);
        }
        quickCreateNode.trigger('click', [{'callbackFunction': postQuickCreateSave}]);
    },

    /**
     * Function to get reference search params
     */
    getReferenceSearchParams: function (element) {
        var tdElement = this.getParentElement(element);
        var params = {};
        var referenceModuleElement = jQuery('input[name="popupReferenceModule"]', tdElement).length ?
            jQuery('input[name="popupReferenceModule"]', tdElement) : jQuery('input.popupReferenceModule', tdElement);
        var searchModule = referenceModuleElement.val();
        params.search_module = searchModule;
        const form = element.closest('form.recordEditView');

        if (form.length) {
            params.module = form.find('[name="module"]').first().val() || app.getModuleName();
            params.base_record = form.find('[name="record"]').first().val() || '';
        }

        return params;
    },

    searchModuleNames: function (params) {
        let aDeferred = jQuery.Deferred();

        if (typeof params.module == 'undefined') {
            params.module = app.getModuleName();
        }

        if (typeof params.action == 'undefined') {
            params.action = 'BasicAjax';
        }

        if (typeof params.base_record == 'undefined') {
            let record = jQuery('[name="record"]'),
                recordId = app.getRecordId();

            if (record.length) {
                params.base_record = record.val();
            } else if (recordId) {
                params.base_record = recordId;
            } else if (app.view() == 'List') {
                let editRecordId = jQuery('#listview-table').find('tr.listViewEntries.edited').data('id');

                if (editRecordId) {
                    params.base_record = editRecordId;
                }
            }
        }

        app.request.post({data: params}).then(
            function (err, res) {
                aDeferred.resolve(res);
            },
            function (error) {
                //TODO : Handle error
                aDeferred.reject();
            }
        );

        return aDeferred.promise();
    },

    /*
     * Function to get Field parent element
     */
    getParentElement: function (element) {
        let parent = element.closest('td'),
            parentTd = element.closest('.td'),
            parentValue = element.closest('.fieldValue'),
            parentLabel = element.closest('.fieldLabel');

        if (parent.length) {
            return parent;
        }

        if (parentTd.length) {
            return parentTd;
        }

        return parentValue.length ? parentValue : parentLabel;
    },

    getUserNameForId: function (id) {
        for (var key in userList) {
            if (userList[key] === id) {
                return key;
            }
        }
        return null;
    },

    modulesMenuScrollbar: function () {
        app.helper.showVerticalScroll(jQuery("#modnavigator #modules-menu"), {autoHideScrollbar: true});
    },

    modulesMenuClearIconTitle: function () {
        jQuery('#modules-menu i').removeAttr('title');
        jQuery('#modules-menu .custom-module').removeAttr('title');
    },

    registerChangeTemplateEvent: function (container, recordId) {
        var sourceModule = container.find('#sourceModuleName').val();
        var thisInstance = this;
        var select = container.find('#fieldList');
        select.on("change", function () {
            var templateId = select.val();
            thisInstance.showQuickPreviewForId(recordId, sourceModule, app.getAppName(), templateId);
        });
    },

    registerMoreRecentUpdatesClickEvent: function (container, recordId) {
        let moduleName = container.find('#sourceModuleName').val();
        moduleName = app.helper.purifyContent(moduleName);
        recordId = app.helper.purifyContent(recordId);

        container.find('.moreRecentUpdates').on('click', function () {
            window.location.href = "index.php?view=Detail&mode=showRecentActivities&page=1&module=" + moduleName + "&record=" + recordId + "&tab_label=LBL_UPDATES";
        });
    },

    registerNavigationEvents: function (container) {
        this.registerNextRecordClickEvent(container);
        this.registerPreviousRecordClickEvent(container);
    },

    registerNextRecordClickEvent: function (container) {
        var self = this;
        container.find('#quickPreviewNextRecordButton').on('click', function (e) {
            var element = jQuery(e.currentTarget);
            var nextRecordId = element.data('record') || element.data('id');
            var moduleName = container.find('#sourceModuleName').val();
            var appName = element.data('app');
            var templateId, fieldList = container.find('#fieldList');
            if (fieldList.length) {
                templateId = fieldList.val();
            }
            self.showQuickPreviewForId(nextRecordId, moduleName, appName, templateId, false, 'navigation');
        });
    },

    registerPreviousRecordClickEvent: function (container) {
        var self = this;
        container.find('#quickPreviewPreviousRecordButton').on('click', function (e) {
            var element = jQuery(e.currentTarget);
            var prevRecordId = element.data('record') || element.data('id');
            var moduleName = container.find('#sourceModuleName').val();
            var appName = element.data('app');
            var templateId, fieldList = container.find('#fieldList');
            if (fieldList.length) {
                templateId = fieldList.val();
            }
            self.showQuickPreviewForId(prevRecordId, moduleName, appName, templateId, false, 'navigation');
        });
    },

    _showInventoryQuickPreviewForId: function (recordId, moduleName, templateId, isReference, mode) {
        return this.showQuickPreviewForId(recordId, moduleName, app.getAppName(), templateId, isReference, mode);
    },

    _showQuickPreviewForId: function (recordId, moduleName, appName, isReference) {
        return this.showQuickPreviewForId(recordId, moduleName, appName, undefined, isReference);
    },

    isInventoryModule: function (moduleName) {
        const configured = jQuery('#inventoryModules').val();

        try {
            const modules = configured ? JSON.parse(configured) : [];

            return Array.isArray(modules) && modules.indexOf(moduleName) !== -1;
        } catch (error) {
            // Legacy screens can omit the JSON module list; use the standard record preview.
            return false;
        }
    },

    showQuickPreviewForId: function (recordId, moduleName, appName, templateId, isReference, mode) {
        const self = this,
            context = {controller: app.controller(), module: app.getModuleName(), record: app.getRecordId()},
            requestId = ++Vtiger_Index_Js.quickPreviewRequestId,
            params = {
                module: moduleName || context.module,
                record: recordId,
                view: 'RecordQuickPreview',
                app: appName || app.getAppName()
            },
            inventory = self.isInventoryModule(params.module);

        // Navigation belongs to the source module's saved list, not another screen's session.
        params.navigation = !isReference && app.view() === 'List' && context.module === params.module ? 'true' : 'false';

        if (templateId) {
            params.templateid = templateId;
        }

        if (mode) {
            params.preview_mode = mode;
        }

        app.helper.showProgress();

        return app.request.post({data: params}).then(function (error, response) {
            if (requestId !== Vtiger_Index_Js.quickPreviewRequestId) {
                return;
            }

            app.helper.hideProgress();

            if (error || typeof response !== 'string' || !response.trim()) {
                self.showQuickPreviewError(error);

                return;
            }

            if (inventory && templateId && mode !== 'navigation') {
                jQuery('#helpPageOverlay #pdfViewer').html(response);

                return;
            }

            // Reject plain-text/error pages before executing returned modal scripts.
            if (!jQuery('<div>').append(jQuery.parseHTML(response, document, false)).find('.quickPreview').length) {
                self.showQuickPreviewError();

                return;
            }

            const previous = jQuery('#helpPageOverlay').data('quickPreviewController');

            if (previous) {
                previous.dispose();
            }

            app.helper.loadHelpPageOverlay(response, {
                cb: function (container) {
                    // The view's SCRIPTS load Core QuickPreview inside this modal, after Detail.
                    if (typeof window.Vtiger_QuickPreview_Js === 'undefined') {
                        self.showQuickPreviewError();
                        app.helper.hideHelpPageOverlay();

                        return;
                    }

                    window.Vtiger_QuickPreview_Js.registerPreview(container, context, params, inventory);
                }
            });
        });
    },

    showQuickPreviewError: function (error) {
        const message = typeof error === 'string' ? error : error && error.message;

        app.helper.showErrorNotification({message: app.vtranslate(message || 'JS_ERROR')});
    },

    registerReferencePreviewEvent: function () {
        let self = this,
            view = app.view(),
            timeout = null;

        if (!app.event.required('reference-field-click-event')) {
            return;
        }

        $(document).on('click', '.js-reference-display-value', function (e) {
            e.preventDefault();
            e.stopPropagation();
            let currentTarget = jQuery(this);

            if (currentTarget.closest('#popupPageContainer').length) {
                return; //no action in reference selection popup
            }

            let href = currentTarget.attr('href');

            if(timeout) {
                clearTimeout(timeout);
            }

            timeout = setTimeout(function () {
                let data = app.convertUrlToDataParams(href);
                self.showQuickPreviewForId(data.record, data.module, app.getAppName(), '', true);
            }, 500)
        });
    },

    registerPostReferenceEvent: function (container) {
        var thisInstance = this;

        container.find('.sourceField').on(Vtiger_Edit_Js.postReferenceSelectionEvent, function (e, result) {
            var dataList = result.data;
            var element = jQuery(e.currentTarget);

            if (typeof element.data('autofill') != 'undefined') {
                thisInstance.autoFillElement = element;
                if (typeof (dataList.id) == 'undefined') {
                    thisInstance.postRefrenceComplete(dataList, container);
                } else {
                    thisInstance.postRefrenceSearch(dataList, container);
                }
            }
        });
    },

    postRefrenceComplete: function (data, container) {
        var thisInstance = this;
        if (!data)
            return;

        jQuery.each(data, function (id, value) {
            thisInstance.fillReferenceFieldValue(value, container);
        });
    },

    getRelatedFieldElements: function (container, autoFillData) {
        var parentElems = {};
        if (autoFillData) {
            var field = container.find('#' + autoFillData.fieldname + '_display').closest('td');
            parentElems['parent_id'] = field;
        }
        return parentElems;
    },

    fillReferenceFieldValue: function (data, container) {
        var thisInstance = this;
        var autoFillElement = this.autoFillElement;
        var autoFillData = autoFillElement.data('autofill');
        var completedValues = [];
        for (var index in autoFillData) {
            var value = autoFillData[index];
            var referenceContainer = thisInstance.getRelatedFieldElements(container, value);
            jQuery.each(data, function (datakey, datavalue) {
                for (var name in datavalue) {
                    if (typeof datavalue[name] == 'object') {
                        var key = name;
                        var dataList = {
                            'name': datavalue[key].name,
                            'id': datavalue[key].id
                        }

                        if (value.module == datavalue[key].module) {
                            var autoFillElement = thisInstance.autoFillElement;
                            var autoFillData = value;
                            var popupReferenceModuleElement = autoFillElement.parent().parent().find('[name=popupReferenceModule]').length ?
                                autoFillElement.parent().parent().find('[name=popupReferenceModule]') : autoFillElement.parent().parent().find('.popupReferenceModule');
                            var module = popupReferenceModuleElement.val();
                            var elementName = autoFillElement.attr('name');
                            var selectedName = container.find('#' + elementName + '_display').val();
                            var message = app.vtranslate('JS_OVERWRITE_AUTOFILL_MSG1') + ' ' + app.vtranslate('SINGLE_' + autoFillData.module) + " " + app.vtranslate('JS_OVERWRITE_AUTOFILL_MSG2') + " " + app.vtranslate('SINGLE_' + module) + ' (' + selectedName + ') ' + app.vtranslate('SINGLE_' + autoFillData.module) + " ?";
                            var parentId = container.find('[name=' + autoFillData.fieldname + ']').val();

                            if (parentId != dataList.id && parentId) {
                                if (jQuery.inArray(datavalue[key].module, completedValues) === -1) {
                                    completedValues.push(datavalue[key].module);
                                    thisInstance.confirmAndFillDetails(referenceContainer[key], dataList, message);
                                }
                            } else {
                                thisInstance.setReferenceFieldValue(referenceContainer[key], dataList);
                            }
                        }
                    }
                }
            });
        }
    },

    confirmAndFillDetails: function (container, data, message) {
        var thisInstance = this;
        app.helper.showConfirmationBox({'message': message}).then(
            function (e) {
                thisInstance.setReferenceFieldValue(container, data);
            },
            function (error, err) {
            }
        );
    },

    /**
     * Function to show duplication notification
     */
    registerEventForPostSaveFail: function () {
        app.event.on('post.save.failed', function (e, err) {
            jQuery('.vt-notification').remove();
            var options = {
                message: err.message
            };
            if (err.title) {
                options['title'] = err.title;
            }
            var settings = {
                'delay': 0
            };
            app.helper.showErrorNotification(options, settings);
        });
    },

    postRefrenceSearch: function (resultData, container) {
        var thisInstance = this;
        var module;
        if (!resultData.module) {
            var autoFillElement = this.autoFillElement;
            var popupReferenceModuleElement = autoFillElement.parent().parent().find('[name=popupReferenceModule]').length ?
                autoFillElement.parent().parent().find('[name=popupReferenceModule]') : autoFillElement.parent().parent().find('.popupReferenceModule');
            module = popupReferenceModuleElement.val();
        } else {
            module = resultData.module;
        }
        if (!resultData.id)
            return;

        var params = {
            module: module,
            action: 'RelationAjax',
            mode: 'getRelatedRecordInfo',
            id: resultData.id
        };

        app.request.post({'data': params}).then(function (err, data) {
            if (err == null) {
                thisInstance.postRefrenceComplete(data, container);
            }
        });
    }
});
