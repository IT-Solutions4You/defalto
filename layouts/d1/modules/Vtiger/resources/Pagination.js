/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
/** @var Vtiger_Pagination_Js */
Vtiger.Class('Vtiger_Pagination_Js', {
    showTotalCount(container, total) {
        container.find('.totalNumberOfRecords [data-page-total]').text(total);
    },

    updateRange(container) {
        const hasRecords = Number(container.find('#noOfEntries').val()) > 0,
            range = container.find('.pageNumbersText'),
            total = Number(container.find('#totalCount').val()),
            totalDisplay = container.find('[data-page-total]');

        container.find('#PageJump').prop('disabled', !hasRecords);
        container.find('.totalNumberOfRecords').toggleClass('hide', !hasRecords);

        if (hasRecords) {
            const start = container.find('#pageStartRange').val(),
                end = container.find('#pageEndRange').val();
            range.text([start, range.attr('data-range-separator'), end].join('\u00a0'));
        } else {
            range.text('0');
        }

        if (total <= 0 || !Number.isFinite(total)) {
            totalDisplay.text('?');
            container.find('#totalPageCount').empty();
        } else {
            if (totalDisplay.text() !== '?') {
                totalDisplay.text(total);
            }

            container.find('#totalPageCount').text(Math.ceil(total / (Number(container.find('#pageLimit').val()) || 1)));
        }
    },

    getPageJumpTarget(container, currentPage = container.find('#pageNumber').val()) {
        const value = String(container.find('#pageToJump').val() ?? '').trim(),
            page = Number(value),
            lastPage = Number(container.find('#totalPageCount').text());

        if (!/^\d+$/.test(value) || !Number.isSafeInteger(page) || page < 1
            || !Number.isSafeInteger(lastPage) || page > lastPage) {
            app.helper.showErrorNotification({message: app.vtranslate('JS_PAGE_NOT_EXIST')});
            return null;
        }

        if (page === Number(currentPage)) {
            app.helper.showAlertNotification({message: app.vtranslate('JS_YOU_ARE_IN_PAGE_NUMBER') + ' ' + page});
            return null;
        }

        return page;
    },

    getTotalsResponse(error, data) {
        if (error) {
            throw error;
        }

        return typeof data === 'string' ? JSON.parse(data) : data;
    },

    retrieveTotals(container, requestTotals) {
        const totalField = container.find('#totalCount'),
            pageCount = container.find('#totalPageCount'),
            total = Number(totalField.val());

        if (total > 0) {
            const page = Number(pageCount.text()) || Math.ceil(total / (Number(container.find('#pageLimit').val()) || 1));
            pageCount.text(page);
            this.showTotalCount(container, total);
            return jQuery.Deferred().resolve({page, numberOfRecords: total}).promise();
        }

        const pending = totalField.data('paginationTotalsRequest');

        if (pending) {
            return pending;
        }

        const result = jQuery.Deferred();

        if (!requestTotals) {
            return result.reject().promise();
        }

        const submit = container.find('#pageToJumpSubmit'),
            wasDisabled = submit.prop('disabled');
        submit.prop('disabled', true);
        totalField.data('paginationTotalsRequest', result.promise());
        result.always(() => {
            totalField.removeData('paginationTotalsRequest');
            submit.prop('disabled', wasDisabled);
        });
        requestTotals().then(data => {
            const count = Number(data?.numberOfRecords),
                page = Number(data?.page);

            if (!Number.isSafeInteger(count) || count < 0 || !Number.isSafeInteger(page) || page < 1
                || totalField[0] !== container.find('#totalCount')[0]) {
                result.reject();
                return;
            }

            totalField.val(count);
            pageCount.text(page);
            this.showTotalCount(container, count);
            result.resolve({page, numberOfRecords: count});
        }, error => result.reject(error));
        return result.promise();
    }
}, {

    container: jQuery('body'),

    initialize: function (container) {
        if (typeof container !== 'undefined') {
            this.container = container;
        }

        var thisInstance = this;
        thisInstance.registerNextPageButtonClickEvent();
        thisInstance.registerPreviousPageButtonClickEvent();
        thisInstance.registerPageJumpButtonClickEvent();
        thisInstance.registerNumOfRecordsButtonClickEvent();
        thisInstance.registerPageJumpSubmitButtonClickEvent();
        this.intializeEventNames();
    },

    intializeEventNames: function () {
        var randomNumber = app.helper.rand();
        this.nextPageButtonClickEventName = 'Post.NextPage.Click' + randomNumber;
        this.previousPageButtonClickEventName = 'Post.PrevPage.Click' + randomNumber;
        this.pageJumpButtonClickEventName = 'Post.PageJump.Click' + randomNumber;
        this.totalNumOfRecordsButtonClickEventName = 'Post.TotalRecords.Click' + randomNumber;
        this.pageJumpSubmitButtonClickEvent = 'Post.PageJumpSumit.Click' + randomNumber;
    },

    registerNextPageButtonClickEvent: function () {
        var thisInstance = this;
        thisInstance.container.on('click', '#NextPageButton', function (e) {
            var currentEle = jQuery(e.currentTarget);
            app.event.trigger(thisInstance.nextPageButtonClickEventName, currentEle);
        });
    },

    registerPreviousPageButtonClickEvent: function () {
        var thisInstance = this;
        thisInstance.container.on('click', '#PreviousPageButton', function (e) {
            var currentEle = jQuery(e.currentTarget);
            app.event.trigger(thisInstance.previousPageButtonClickEventName, currentEle);
        });
    },

    registerPageJumpButtonClickEvent: function () {
        var thisInstance = this;
        thisInstance.container.on('show.bs.dropdown', '#PageJump', function (e) {
            const currentEle = jQuery(e.currentTarget),
                pagination = currentEle.closest('.pagination-container'),
                page = thisInstance.container.find('#pageNumber').val();

            if (page) {
                pagination.find('.pagination-current-page').text(page);
                pagination.find('#pageToJump').val(page);
            }

            app.event.trigger(thisInstance.pageJumpButtonClickEventName, currentEle);
        });
    },

    registerNumOfRecordsButtonClickEvent: function () {
        var thisInstance = this;
        thisInstance.container.on('click', '#PageNumbers', function (e) {
            const currentEle = jQuery(e.currentTarget).find('.totalNumberOfRecords');
            app.event.trigger(thisInstance.totalNumOfRecordsButtonClickEventName, currentEle);
        });
    },

    handlePageJumpSubmit(element) {
        const pagination = element.closest('.pagination-container');

        if (pagination.find('#pageToJumpSubmit').prop('disabled')) {
            return;
        }

        const page = Vtiger_Pagination_Js.getPageJumpTarget(pagination, this.container.find('#pageNumber').val());

        if (page !== null) {
            app.event.trigger(this.pageJumpSubmitButtonClickEvent, element, page);
        }
    },

    registerPageJumpSubmitButtonClickEvent() {
        this.container.on('click', '#pageToJumpSubmit', event => {
            this.handlePageJumpSubmit(jQuery(event.currentTarget));
        }).on('click', 'ul#PageJumpDropDown li', event => {
            event.stopImmediatePropagation();
        }).on('keydown', '#pageToJump', event => {
            if (event.key === 'Enter') {
                event.stopImmediatePropagation();
                event.preventDefault();
                this.handlePageJumpSubmit(jQuery(event.currentTarget));
            }
        });
    }
});
