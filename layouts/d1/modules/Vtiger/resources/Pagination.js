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

        totalField.data('paginationTotalsRequest', result.promise());
        requestTotals().then(data => {
            if (!data || !Number.isSafeInteger(Number(data.numberOfRecords)) || totalField[0] !== container.find('#totalCount')[0]) {
                result.reject();
                return;
            }

            const page = Math.max(1, Number(data.page) || 0);
            totalField.val(data.numberOfRecords);
            pageCount.text(page);
            this.showTotalCount(container, data.numberOfRecords);
            result.resolve({page, numberOfRecords: data.numberOfRecords});
        }, error => result.reject(error));
        result.always(() => totalField.removeData('paginationTotalsRequest'));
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

    checkPositiveNumber: function (currentEle) {
        var fieldValue = currentEle.val();
        var negativeRegex = /(^[-]+\d+)$/;
        if (fieldValue == 0) {
            var errorInfo = app.vtranslate('JS_VALUE_SHOULD_BE_GREATER_THAN_ZERO');
            vtUtils.showValidationMessage(currentEle, errorInfo, {
                position: {
                    my: 'top left',
                    at: 'bottom left',
                    container: currentEle.closest('.listViewBasicAction')
                }
            });
            return false;
        } else if (isNaN(fieldValue) || fieldValue < 0 || fieldValue.match(negativeRegex)) {
            errorInfo = app.vtranslate('JS_ACCEPT_POSITIVE_NUMBER');
            vtUtils.showValidationMessage(currentEle, errorInfo, {
                position: {
                    my: 'top left',
                    at: 'bottom left',
                    container: currentEle.closest('.listViewBasicAction')
                }
            });
            return false;
        }
        return true;
    },


    registerPageJumpSubmitButtonClickEvent: function () {
        var thisInstance = this;

        thisInstance.container.on('click', 'ul#PageJumpDropDown li', function (e) {
            e.stopImmediatePropagation();
        }).on('click', '#pageToJumpSubmit', function (e) {
            var currentEle = jQuery(e.currentTarget);
            var element = thisInstance.container.find('#pageToJump');
            if (thisInstance.checkPositiveNumber(element)) {
                vtUtils.hideValidationMessage(element);
                app.event.trigger(thisInstance.pageJumpSubmitButtonClickEvent, currentEle);
            }
        });

        thisInstance.container.on('click', 'ul#PageJumpDropDown li', function (e) {
            e.stopImmediatePropagation();
        }).on('keypress', '#pageToJump', function (e) {
            if (e.which === 13) {
                e.stopImmediatePropagation();
                e.preventDefault();
                var currentEle = jQuery(e.currentTarget);
                if (thisInstance.checkPositiveNumber(currentEle)) {
                    vtUtils.hideValidationMessage(currentEle);
                    app.event.trigger(thisInstance.pageJumpSubmitButtonClickEvent, currentEle);
                }
            }
        });

        thisInstance.container.on('focusout', 'ul#PageJumpDropDown', function () {
            var element = thisInstance.container.find('#pageToJump');
            vtUtils.hideValidationMessage(element);
        });
    }
});
