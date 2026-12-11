/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Automatic discounts of the items (matrix of discounts): shared by the item popup, the simplified block, the account change
 * and the Recalculate button.
 *
 * @var InventoryItem_Discounts_Js
 */
Vtiger.Class('InventoryItem_Discounts_Js', {
    // The Recalculate button waits for its preview or dialog
    isManualRecalculationRunning: false,

    /**
     * @param {string} discountType
     * @param {string|number} discount
     * @param {string|number} autoDiscount
     * @returns {boolean} the discount is the automatic percentage
     */
    isAutomatic: function (discountType, discount, autoDiscount) {
        if (autoDiscount === undefined || autoDiscount === null || autoDiscount === '') {
            return false;
        }

        return discountType === 'Percentage' && Math.abs((parseFloat(discount) || 0) - parseFloat(autoDiscount)) < 0.00005;
    },

    /**
     * @param {string|number} percent number with a decimal point
     * @returns {string} percent with at most two decimals and the decimal separator of the user, e.g. "12,5 %"
     */
    formatPercent: function (percent) {
        const value = String(parseFloat((parseFloat(percent) || 0).toFixed(2)));

        return value.replace('.', app.getDecimalSeparator() || '.') + ' %';
    },

    /**
     * The account of a saved document changed: the items with an automatic discount can get the discount of the new account.
     * Kept for the callers of the account change, see recalculateDiscounts().
     *
     * @param {number|string} recordId document
     * @param {number|string} [accountId] account selected in the edit view; without it the stored account of the document
     * @param {Object} [options] see recalculateDiscounts()
     * @returns {jQuery.Promise}
     */
    recalculateAfterAccountChange: function (recordId, accountId, options) {
        return this.recalculateDiscounts(recordId, accountId, options);
    },

    /**
     * Recalculation of the automatic discounts of a saved document (account change or the Recalculate button): preview,
     * confirmation by the user, then by default the recalculation is saved at once (detail view). With
     * options.saveOnConfirm = false nothing is saved: the promise resolves with the preview and the edit view applies it
     * when the document is saved.
     * A document in a locked status is not recalculated: the user is informed when the button was used (options.manual)
     * or when the account change would have changed some items. Nothing to change: an info for the button, silence for
     * the account change.
     *
     * @param {number|string} recordId document
     * @param {number|string} [accountId] account selected in the edit view; without it the stored account of the document
     * @param {Object} [options] {saveOnConfirm: boolean, default true; status: status selected in the edit view (preview
     *                           only), without it the stored status; manual: boolean, started by the user with the button}
     * @returns {jQuery.Promise} resolved with the result of the recalculation (or the confirmed preview); rejected when
     *                           nothing is recalculated or the user keeps the discounts
     */
    recalculateDiscounts: function (recordId, accountId, options) {
        const self = this,
            aDeferred = jQuery.Deferred(),
            params = {module: 'InventoryItem', action: 'RecalculateDiscounts', record: recordId},
            previewParams = {mode: 'preview'},
            saveOnConfirm = !options || false !== options.saveOnConfirm,
            isManual = !!(options && options.manual);

        // A second click of the button while its dialog is open is ignored
        if (!recordId || (isManual && self.isManualRecalculationRunning)) {
            return aDeferred.reject().promise();
        }

        if (isManual) {
            self.isManualRecalculationRunning = true;
            aDeferred.always(function () {
                self.isManualRecalculationRunning = false;
            });
        }

        if (accountId !== undefined) {
            params.account_id = accountId || '';
        }

        if (options && options.status !== undefined && options.status !== null) {
            previewParams.status = options.status;
        }

        app.request.post({data: jQuery.extend(previewParams, params)}).then(function (error, preview) {
            const hasChanges = !!preview && parseInt(preview.updated, 10) > 0;

            if (error || !preview) {
                if (error && isManual) {
                    app.helper.showErrorNotification({message: error.message});
                }

                aDeferred.reject();

                return;
            }

            if (preview.locked) {
                if (isManual || hasChanges) {
                    app.helper.showAlertNotification({title: app.vtranslate('JS_RECALCULATE_DISCOUNTS_TITLE'), message: preview.message});
                }

                aDeferred.reject();

                return;
            }

            if (!hasChanges) {
                if (isManual) {
                    app.helper.showSuccessNotification({title: app.vtranslate('JS_RECALCULATE_DISCOUNTS_TITLE'), icon: 'fa fa-info-circle', message: preview.message}, {type: 'info'});
                }

                aDeferred.reject();

                return;
            }

            app.helper.showConfirmationBox({
                title: app.vtranslate('JS_RECALCULATE_DISCOUNTS_TITLE'),
                message: self.getPreviewMessage(preview),
                buttons: {
                    cancel: {label: app.vtranslate('JS_KEEP_DISCOUNTS'), className: 'btn-default confirm-box-btn-pad pull-right'},
                    confirm: {label: app.vtranslate('JS_RECALCULATE_DISCOUNTS'), className: 'confirm-box-ok confirm-box-btn-pad btn-primary'},
                },
            }).then(function () {
                if (!saveOnConfirm) {
                    aDeferred.resolve(preview);

                    return;
                }

                app.helper.showProgress();
                app.request.post({data: params}).then(function (saveError, result) {
                    app.helper.hideProgress();

                    if (saveError) {
                        app.helper.showErrorNotification({message: saveError.message});
                        aDeferred.reject();

                        return;
                    }

                    app.helper.showSuccessNotification({message: result.message});
                    aDeferred.resolve(result);
                });
            }, function () {
                aDeferred.reject();
            });
        });

        return aDeferred.promise();
    },

    /**
     * @param {Object} preview result of RecalculateDiscounts in the preview mode
     * @returns {string} HTML of the confirmation: the numbers of the items and an example of the change
     */
    getPreviewMessage: function (preview) {
        const escape = function (text) {
                return jQuery('<div>').text(text).html();
            },
            item = Array.isArray(preview.items) ? preview.items[0] : null;
        let message = escape(preview.message);

        if (item) {
            message += '<br><br>' + escape(app.vtranslate('JS_RECALCULATE_DISCOUNTS_EXAMPLE', item.name, this.formatPercent(item.old_discount), this.formatPercent(item.new_discount)));
        }

        return message;
    },
}, {});
