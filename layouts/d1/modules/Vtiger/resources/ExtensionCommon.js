/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
/** @var Vtiger_ExtensionCommon_Js */
Vtiger.Class("Vtiger_ExtensionCommon_Js", {}, {

    init: function () {
        this.addComponents();
    },

    addComponents: function () {

    },

    getListContainer: function () {
        var container = jQuery('.listViewPageDiv');
        if (app.getParentModuleName() === 'Settings') {
            container = jQuery('.settingsPageDiv');
        }
        return container;
    },

    registerLogDetailClickEvent: function (container) {
        var extensionInstance = new Vtiger_Extension_Js();
        container.on('click', '.syncLogDetail', function (e) {
            var element = jQuery(e.currentTarget);
            var params = {
                module: extensionInstance.getExtensionModule(),
                view: 'Index',
                mode: 'showLogDetail',
                logid: element.data('id'),
                logtype: element.data('type')
            }
            app.request.post({data: params}).then(function (error, data) {
                app.helper.loadPageContentOverlay(data);
                app.helper.showVerticalScroll(jQuery('#detailviewhtml .datacontent'), {'autoHideScrollbar': true});
            });
        });
    },

    registerAjaxEvents: function (container) {
        container.on('click', '.navigationLink', function (e) {
            var element = jQuery(e.currentTarget);
            var url = element.data('url');

            if (!url) {
                return;
            }

            var params = {
                url: url
            }
            app.helper.showProgress();
            app.request.pjax(params).then(function (error, data) {
                app.helper.hideProgress();
                if (data) {
                    container.html(data);
                }
            });
        });
    },

    registerSettingsMenuClickEvent: function (container) {
        container.on('click', '.settingsPage', function (e) {
            var element = jQuery(e.currentTarget);
            var url = element.data('url');
            if (!url) {
                return;
            }

            var params = {
                url: url
            }
            app.helper.showProgress();
            app.request.pjax(params).then(function (error, data) {
                app.helper.hideProgress();
                if (data) {
                    container.html(data);
                    vtUtils.applyFieldElementsView(container);
                }
            });
        });
    },

    registerSettingsFormSubmitEvent: function (container) {
        container.on('submit', '#settingsForm', function (e) {
            e.preventDefault();
            var form = jQuery('#settingsForm');
            form.vtValidate({onsubmit: false});
            if (form.valid()) {
                form.get(0).submit();
            }
        });
    },

    getListUrlParams: function () {
        var extensionInstance = new Vtiger_Extension_Js();
        var params = {
            'module': app.getModuleName(),
            'view': 'Extension',
            'extensionModule': extensionInstance.getExtensionModule(),
            'extensionView': 'Index',
            'mode': 'showLogs'
        }

        return params;
    },

    loadListView: function (params, container) {
        var params = {
            data: params
        }
        app.helper.showProgress();
        app.request.pjax(params).then(function (error, data) {
            app.helper.hideProgress();
            if (data) {
                container.html(data);
            }
        });
    },

    pageJump: function (container) {
        const requestTotals = typeof this.getPageCount === 'function' ? () => this.getPageCount() : null;
        return Vtiger_Pagination_Js.retrieveTotals(container, requestTotals);
    },

    pageJumpOnSubmit: function (container) {
        var thisInstance = this;

        var currentPageElement = container.find('#pageNumber');
        var currentPageNumber = parseInt(currentPageElement.val());
        var newPageNumber = parseInt(container.find('#pageToJump').val());
        var totalPages = parseInt(container.find('#totalPageCount').text());

        if (newPageNumber > totalPages) {
            var message = app.vtranslate('JS_PAGE_NOT_EXIST');
            app.helper.showErrorNotification({'message': message})
            return;
        }

        if (newPageNumber === currentPageNumber) {
            var message = app.vtranslate('JS_YOU_ARE_IN_PAGE_NUMBER') + " " + newPageNumber;
            app.helper.showAlertNotification({'message': message});
            return;
        }

        var params = thisInstance.getListUrlParams();
        params.page = newPageNumber;
        thisInstance.loadListView(params, container);
    },

    totalNumOfRecords: function (currentEle, container) {
        return this.pageJump(container);
    },

    showPagingInfo: function (container) {
        Vtiger_Pagination_Js.showTotalCount(container, container.find('#totalCount').val());
    },

    registerPaginationEvents: function (container) {
        var thisInstance = this;
        var paginationObj = new Vtiger_Pagination_Js();
        paginationObj.initialize(container);

        app.event.on(paginationObj.nextPageButtonClickEventName, function () {
            var pageLimit = container.find('#pageLimit').val();
            var noOfEntries = container.find('#noOfEntries').val();
            var nextPageExist = container.find('#nextPageExist').val();
            var pageNumber = container.find('#pageNumber').val();
            var nextPageNumber = parseInt(parseFloat(pageNumber)) + 1;

            if (noOfEntries === pageLimit && nextPageExist) {
                var params = thisInstance.getListUrlParams();
                params.page = nextPageNumber;

                thisInstance.loadListView(params, container);
            }
        });

        app.event.on(paginationObj.previousPageButtonClickEventName, function () {
            var pageNumber = container.find('#pageNumber').val();
            var previousPageNumber = parseInt(parseFloat(pageNumber)) - 1;

            if (pageNumber > 1) {
                var params = thisInstance.getListUrlParams();
                params.page = previousPageNumber;

                thisInstance.loadListView(params, container);
            }
        });

        app.event.on(paginationObj.pageJumpButtonClickEventName, function (event, currentEle) {
            thisInstance.pageJump(container);
        });

        app.event.on(paginationObj.totalNumOfRecordsButtonClickEventName, function (event, currentEle) {
            thisInstance.totalNumOfRecords(currentEle, container);
        });

        app.event.on(paginationObj.pageJumpSubmitButtonClickEvent, function (event, currentEle) {
            thisInstance.pageJumpOnSubmit(container);
        });
    },

    registerCRMSettingEvents: function () {
        if (app.getParentModuleName() === 'Settings') {
            var settingsInstance = new Settings_Vtiger_Index_Js();
            settingsInstance.registerBasicSettingsEvents();
        }
    },

    registerEvents: function (container) {
        if (typeof (container) == 'undefined') {
            container = this.getListContainer();
        }
        this.registerLogDetailClickEvent(container);
        this.registerAjaxEvents(container);
        this.registerSettingsMenuClickEvent(container);
        this.registerSettingsFormSubmitEvent(container);
        this.registerPaginationEvents(container);
        this.registerCRMSettingEvents();
    }
});
