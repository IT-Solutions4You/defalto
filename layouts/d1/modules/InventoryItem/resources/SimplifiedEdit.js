/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var InventoryItem_SimplifiedEdit_Js */
Vtiger.Class('InventoryItem_SimplifiedEdit_Js', {}, {
    container: null,
    // Rows changed by the confirmed recalculation of the discounts, with their previous values
    recalculatedRows: null,

    parseNumber: function (value) {
        const number = parseFloat(String(value).replace(',', '.').replace(/\s/g, ''));

        return isNaN(number) ? 0 : number;
    },

    formatNumber: function (value) {
        return app.convertCurrencyToUserFormat(value.toFixed(app.getNumberOfDecimals()));
    },

    /**
     * The adjustment is saved with 4 decimal places and it is empty when nothing is saved: show it as a number with the decimal places
     * of the user (0.00 when empty). The value stays a plain number (dot as the decimal separator), as the field posts it
     */
    formatAdjustment: function () {
        const input = this.container.find('.simplifiedItemsAdjustmentCell [name="adjustment"]');

        input.val(this.parseNumber(input.val()).toFixed(app.getNumberOfDecimals()));
    },

    recalculateRow: function (row) {
        // A text row has no quantity, price or total
        if (!row.attr('data-module')) {
            return;
        }

        const quantity = this.parseNumber(row.find('.simplifiedItemQuantity').val());
        const price = this.parseNumber(row.find('.simplifiedItemPrice').val());
        const subtotal = Math.round(quantity * price * 100) / 100;
        // The overall discount of the document is not editable here, but the server applies it to every item
        const overallDiscount = this.parseNumber(this.getFormValue('overall_discount'));
        const afterDiscount = subtotal - this.getItemDiscount(row, quantity, subtotal);
        const net = overallDiscount > 0 ? afterDiscount - Math.round(afterDiscount * overallDiscount) / 100 : afterDiscount;
        const tax = Math.round(net * this.parseNumber(row.find('.simplifiedItemTax').val())) / 100;
        const total = Math.round((net + tax) * 100) / 100;

        // The total of the row contains the tax, the same as the price total of the item in the standard block
        row.data('net', net).data('tax', tax);
        row.find('.simplifiedItemTotal').data('total', total).text(this.formatNumber(total));
        this.updateDiscountState(row);
    },

    /**
     * @param {jQuery} row
     * @returns {?number} percentage written in the discount input, null when the input is empty or not shown
     */
    getDiscountInput: function (row) {
        const input = row.find('.simplifiedItemDiscount');

        if (!input.length || '' === String(input.val()).trim()) {
            return null;
        }

        return Math.min(100, Math.max(0, this.parseNumber(input.val())));
    },

    /**
     * Discount of the item: the percentage written in the discount input, otherwise the stored discount (any type, as set in the standard block)
     */
    getItemDiscount: function (row, quantity, subtotal) {
        const inputDiscount = this.getDiscountInput(row);

        if (null !== inputDiscount) {
            return subtotal * inputDiscount / 100;
        }

        const discount = this.parseNumber(row.attr('data-discount'));

        switch (row.attr('data-discount-type')) {
            case 'Percentage':
                return subtotal * discount / 100;
            case 'Direct':
                return this.parseNumber(row.attr('data-discount-amount'));
            case 'Discount per Unit':
                return quantity * discount;
        }

        return 0;
    },

    /**
     * Colour and tooltip of the discount: automatic (blue), manual (yellow), none (grey)
     *
     * @param {jQuery} row
     */
    updateDiscountState: function (row) {
        const state = row.find('.simplifiedItemDiscountState');

        if (!state.length) {
            return;
        }

        const inputDiscount = this.getDiscountInput(row),
            autoDiscount = row.attr('data-auto-discount'),
            autoLabel = row.attr('data-auto-discount-label') || '',
            hasAuto = undefined !== autoDiscount && '' !== autoDiscount,
            discountType = null !== inputDiscount ? 'Percentage' : row.attr('data-discount-type'),
            discount = null !== inputDiscount ? inputDiscount : this.parseNumber(row.attr('data-discount')),
            amount = 'Direct' === discountType ? this.parseNumber(row.attr('data-discount-amount')) : discount;
        let stateName = 'none',
            title = app.vtranslate('JS_NO_DISCOUNT');

        if (InventoryItem_Discounts_Js.isAutomatic(discountType, discount, autoDiscount)) {
            stateName = 'auto';
            title = app.vtranslate('JS_AUTO_DISCOUNT_AUTOMATIC', InventoryItem_Discounts_Js.formatPercent(autoDiscount));
        } else if (discountType && amount > 0) {
            stateName = 'manual';
            title = hasAuto ? app.vtranslate('JS_AUTO_DISCOUNT_MANUAL', InventoryItem_Discounts_Js.formatPercent(autoDiscount)) : app.vtranslate('JS_DISCOUNT_MANUAL');
        }

        if ('auto' === stateName && autoLabel) {
            title += ' · ' + autoLabel;
        }

        state.removeClass('bg-primary-subtle text-primary-emphasis bg-warning-subtle text-warning-emphasis bg-secondary-subtle text-secondary-emphasis')
            .addClass({auto: 'bg-primary-subtle text-primary-emphasis', manual: 'bg-warning-subtle text-warning-emphasis', none: 'bg-secondary-subtle text-secondary-emphasis'}[stateName])
            .attr('title', title);

        // Read-only discount: the badge shows the value
        if (state.hasClass('badge')) {
            state.text(this.getDiscountText(discountType, discount, row));
        }
    },

    /**
     * @returns {string} discount as shown in the read-only badge
     */
    getDiscountText: function (discountType, discount, row) {
        switch (discountType) {
            case 'Percentage':
                return InventoryItem_Discounts_Js.formatPercent(discount);
            case 'Direct':
                // The same as the detail view: the discount amount of the item
                return this.formatNumber(this.parseNumber(row.attr('data-discount-amount')));
            case 'Discount per Unit':
                // The amount follows the quantity written in the row
                return this.formatNumber(this.parseNumber(row.find('.simplifiedItemQuantity').val()) * discount);
        }

        return InventoryItem_Discounts_Js.formatPercent(0);
    },

    /**
     * Discounts recalculated by the server for a new account (confirmed preview, saved with the document): the rows of the
     * automatic items get the new automatic discount, the manual rows only the new automatic value of the hint. The previous
     * values are kept for revertRecalculatedDiscounts().
     *
     * @param {Array} items updated items of RecalculateDiscounts (id, new_discount, label)
     * @param {Array} [manualItems] manual items of RecalculateDiscounts whose automatic discount changes (id, auto_discount, label)
     */
    applyRecalculatedDiscounts: function (items, manualItems) {
        const self = this;

        this.recalculatedRows = [];

        jQuery.each(items || [], function (index, item) {
            const row = self.getSavedRow(item.id);

            if (!row.length) {
                return;
            }

            self.rememberRecalculatedRow(row, item.new_discount);
            row.attr({'data-discount-type': 'Percentage', 'data-discount': item.new_discount, 'data-auto-discount': item.new_discount, 'data-auto-discount-label': item.label || ''});
            row.find('.simplifiedItemDiscount').val(self.formatPercentInput(item.new_discount));
            self.recalculateRow(row);
        });

        jQuery.each(manualItems || [], function (index, item) {
            const row = self.getSavedRow(item.id);

            if (!row.length) {
                return;
            }

            self.rememberRecalculatedRow(row, null);
            row.attr({'data-auto-discount': item.auto_discount, 'data-auto-discount-label': item.label || ''});
            self.updateDiscountState(row);
        });

        this.recalculateTotal();
    },

    /**
     * The recalculation is not confirmed for the account selected now: the rows changed by applyRecalculatedDiscounts() get
     * their previous values back. A row whose discount the user changed afterwards keeps it, only its automatic value is restored.
     */
    revertRecalculatedDiscounts: function () {
        const self = this;

        jQuery.each(this.recalculatedRows || [], function (index, saved) {
            const row = saved.row,
                input = row.find('.simplifiedItemDiscount');

            if (!jQuery.contains(document, row[0])) {
                return;
            }

            row.attr({'data-auto-discount': saved.autoDiscount, 'data-auto-discount-label': saved.autoLabel});

            if (saved.discountChanged && (!input.length || input.val() === saved.appliedInput)) {
                row.attr({'data-discount-type': saved.discountType, 'data-discount': saved.discount});
                input.val(saved.input);
            }

            self.recalculateRow(row);
        });

        this.recalculatedRows = [];
        this.recalculateTotal();
    },

    /**
     * @param {jQuery} row
     * @param {?number} appliedDiscount new discount of the row; null when only its automatic value changes (manual row)
     */
    rememberRecalculatedRow: function (row, appliedDiscount) {
        const input = row.find('.simplifiedItemDiscount'),
            discountChanged = null !== appliedDiscount;

        this.recalculatedRows.push({
            row: row,
            discountChanged: discountChanged,
            discountType: row.attr('data-discount-type') || '',
            discount: row.attr('data-discount') || '',
            autoDiscount: row.attr('data-auto-discount') || '',
            autoLabel: row.attr('data-auto-discount-label') || '',
            input: input.length ? input.val() : '',
            appliedInput: discountChanged ? this.formatPercentInput(appliedDiscount) : '',
        });
    },

    /**
     * @param {number|string} itemId
     * @returns {jQuery} row of the saved item
     */
    getSavedRow: function (itemId) {
        return this.container.find('.simplifiedItemRow').filter(function () {
            return String(jQuery(this).find('input[name$="[id]"]').val()) === String(itemId);
        }).first();
    },

    /**
     * Another account is selected: the rows not saved yet, which have the automatic discount or no discount, get the automatic
     * discount for the new account. A manual discount stays. The saved items are recalculated by RecalculateDiscounts.
     */
    reloadAutoDiscounts: function () {
        const self = this;

        this.getProductRows().each(function () {
            const row = jQuery(this),
                productId = row.find('.simplifiedItemProductId').val(),
                inputDiscount = self.getDiscountInput(row),
                discountType = null !== inputDiscount ? 'Percentage' : row.attr('data-discount-type'),
                discount = null !== inputDiscount ? inputDiscount : self.parseNumber(row.attr('data-discount'));

            if (parseInt(row.find('input[name$="[id]"]').val(), 10) > 0) {
                return;
            }

            if (discount > 0 && !InventoryItem_Discounts_Js.isAutomatic(discountType, discount, row.attr('data-auto-discount'))) {
                return;
            }

            const params = {
                module: 'InventoryItem',
                action: 'GetItemDetails',
                record: productId,
                quantity: row.find('.simplifiedItemQuantity').val(),
                currency_id: self.getFormValue('currency_id'),
                sourceModule: app.getModuleName(),
                pricebookid: self.getFormValue('pricebookid'),
                account_id: self.getFormValue('account_id') || '',
                source_record: self.getFormValue('record') || '',
                document_date: self.getDocumentDate(),
            };

            app.request.post({data: params}).then(function (error, data) {
                const details = !error && data && data[0] ? data[0][productId] : null;

                if (!details) {
                    return;
                }

                // No automatic discount for the new account: the discount of the previous one is removed
                if (null === details.auto_discount || undefined === details.auto_discount || '' === details.auto_discount) {
                    row.attr({'data-discount-type': '', 'data-discount': 0});
                    row.find('.simplifiedItemDiscount').val('');
                }

                self.fillAutoDiscount(row, details);
                self.recalculateRow(row);
                self.recalculateTotal();
            });
        });
    },

    /**
     * @returns {string} percentage for the discount input, at most 4 decimals and a decimal point
     */
    formatPercentInput: function (percent) {
        return String(parseFloat((parseFloat(percent) || 0).toFixed(4)));
    },

    recalculateTotal: function () {
        const self = this;
        let netTotal = 0;
        let taxTotal = 0;

        this.container.find('.simplifiedItemRow:not(.d-none)').each(function () {
            const row = jQuery(this);

            netTotal += parseFloat(row.data('net')) || 0;
            taxTotal += parseFloat(row.data('tax')) || 0;
        });

        taxTotal = Math.round(taxTotal * 100) / 100;

        this.container.find('.simplifiedItemsNetTotal').text(self.formatNumber(netTotal));
        this.container.find('.simplifiedItemsTaxTotal').text(self.formatNumber(taxTotal));
        // Total with the tax, or the total of the rows when the company does not use taxes
        this.container.find('.simplifiedItemsGrandTotal').text(self.formatNumber(netTotal + taxTotal));
        // Grand total: the total with the tax and the adjustment, the same as the server saves it
        this.container.find('.simplifiedItemsFinalTotal').text(self.formatNumber(netTotal + taxTotal + self.parseNumber(self.getFormValue('adjustment'))));
        this.scheduleApprovalsCheck();
    },

    /**
     * @returns {boolean} the items of the module are checked against the discount limits of an approval rule (AutoDiscountsConfig.tpl)
     */
    isApprovalsCheckActive: function () {
        return '1' === String(this.container.find('.autoDiscountsConfig').first().attr('data-approvals-check'));
    },

    /**
     * The rows are checked against the discount limits of the approval rule once the user stops changing them (400 ms). Only the
     * rows whose values changed since their last check are sent; nothing at all without an active rule.
     */
    scheduleApprovalsCheck: function () {
        const self = this;

        if (!this.isApprovalsCheckActive()) {
            return;
        }

        clearTimeout(this.container.data('approvalsCheckTimer'));
        this.container.data('approvalsCheckTimer', setTimeout(function () {
            self.checkApprovalLimits();
        }, 400));
    },

    checkApprovalLimits: function () {
        const self = this,
            productRows = this.getProductRows(),
            adjustment = this.parseNumber(this.getFormValue('adjustment'));
        let itemsTotal = 0;

        productRows.each(function () {
            itemsTotal += parseFloat(jQuery(this).data('net')) || 0;
        });

        const documentParams = {
            source_record: this.getFormValue('record') || '',
            source_module: app.getModuleName(),
            account_id: this.getFormValue('account_id') || '',
            currency_id: this.getFormValue('currency_id') || '',
            document_date: this.getDocumentDate(),
            overall_discount: this.parseNumber(this.getFormValue('overall_discount')),
            // Only a negative adjustment lowers the discounts: it is split among the items in proportion to their totals
            adjustment: adjustment < 0 ? adjustment : 0,
            items_total: adjustment < 0 ? Math.round(itemsTotal * 100) / 100 : '',
        };

        // Removed rows, text rows and rows without a product are not over any limit
        this.container.find('.simplifiedItemRow').not(productRows).each(function () {
            self.setApprovalsResult(jQuery(this), null);
        });

        productRows.each(function () {
            self.checkApprovalLimit(jQuery(this), documentParams);
        });

        this.updateApprovalsSummary();
    },

    /**
     * @param {jQuery} row
     * @param {Object} documentParams values of the document for Approvals CheckItem
     */
    checkApprovalLimit: function (row, documentParams) {
        const self = this,
            inputDiscount = this.getDiscountInput(row),
            params = jQuery.extend({
                module: 'Approvals',
                action: 'CheckItem',
                plain_numbers: 1,
                productid: row.find('.simplifiedItemProductId').val(),
                pricebookid: row.find('.simplifiedItemPriceBookId').val() || 0,
                quantity: this.parseNumber(row.find('.simplifiedItemQuantity').val()),
                price: this.parseNumber(row.find('.simplifiedItemPrice').val()),
                discount_type: null !== inputDiscount ? 'Percentage' : row.attr('data-discount-type') || '',
                discount: null !== inputDiscount ? inputDiscount : this.parseNumber(row.attr('data-discount')),
                discount_amount: this.parseNumber(row.attr('data-discount-amount')),
            }, documentParams),
            signature = JSON.stringify(params);

        if (signature === row.data('approvalsSignature')) {
            return;
        }

        row.data('approvalsSignature', signature);

        app.request.post({data: params}).then(function (error, result) {
            // An older answer (the row changed again) is ignored
            if (signature !== row.data('approvalsSignature')) {
                return;
            }

            self.setApprovalsResult(row, !error && result && result.checked && result.over ? result : null);
            self.updateApprovalsSummary();
        });
    },

    /**
     * Badge "over the limit" next to the discount of the row, with the discount, the limit, its source and the approver
     *
     * @param {jQuery} row
     * @param {?Object} result CheckItem result of an item over the limit, null when the row is within the limits
     */
    setApprovalsResult: function (row, result) {
        row.find('.approvalsOverLimit').remove();
        row.data('approvalsResult', result);

        if (!result) {
            return;
        }

        const badge = jQuery('<span class="badge bg-danger-subtle text-danger-emphasis ms-1 approvalsOverLimit"></span>'),
            discountElement = row.find('.simplifiedItemDiscount, .simplifiedItemDiscountState').first(),
            cell = discountElement.length ? discountElement.closest('td') : row.find('.simplifiedItemTotal').closest('td');
        let title = app.vtranslate('JS_APPROVALS_OVER_LIMIT_TITLE', InventoryItem_Discounts_Js.formatPercent(result.discount), InventoryItem_Discounts_Js.formatPercent(result.limit), result.limit_source);

        if (result.approver) {
            title += ' · ' + app.vtranslate('JS_APPROVALS_APPROVER', result.approver);
        }

        badge.text(app.vtranslate('JS_APPROVALS_OVER_LIMIT')).attr('title', title);
        cell.append(badge);
    },

    /**
     * Line below the block: how many items are over the limit and who would approve them. The document can still be saved.
     */
    updateApprovalsSummary: function () {
        const summary = this.container.find('.simplifiedItemsApprovalsSummary'),
            approvers = [];
        let count = 0;

        this.getProductRows().each(function () {
            const result = jQuery(this).data('approvalsResult');

            if (!result) {
                return;
            }

            count++;

            if (result.approver && -1 === approvers.indexOf(result.approver)) {
                approvers.push(result.approver);
            }
        });

        if (!count) {
            summary.addClass('d-none').text('');

            return;
        }

        const text = approvers.length ? app.vtranslate('JS_APPROVALS_SUMMARY', count, approvers.join(', ')) : app.vtranslate('JS_APPROVALS_SUMMARY_NO_APPROVER', count);

        summary.removeClass('d-none').text(text);
    },

    /**
     * The position of every row is saved with it, so the order the user sees is the order of the items of the document
     */
    updatePositions: function () {
        this.container.find('.simplifiedItemRow').each(function (index) {
            jQuery(this).find('.simplifiedItemPosition').val(index);
        });
    },

    /**
     * The rows are moved up and down by dragging the handle, the same as in the standard block
     */
    registerSortable: function () {
        const self = this;
        const table = this.container.find('#simplifiedItemsTable');

        if (!jQuery.fn.sortable) {
            return;
        }

        table.sortable({
            items: 'tbody.simplifiedItemRow',
            handle: '.simplifiedItemHandle',
            axis: 'y',
            tolerance: 'pointer',
            cancel: 'input,textarea,select,button',
            // The cells keep their width while the row is dragged
            helper: function (event, element) {
                element.children().children().each(function () {
                    jQuery(this).children().each(function () {
                        jQuery(this).width(jQuery(this).width());
                    });
                });

                return element;
            },
            update: function () {
                self.updatePositions();
            },
        });
    },

    recalculateAll: function () {
        const self = this;

        this.container.find('.simplifiedItemRow').each(function () {
            self.recalculateRow(jQuery(this));
        });
        this.recalculateTotal();
    },

    /**
     * @param {string} moduleName Products or Services, empty for a text row
     * @param {string} label name of the row type shown as a placeholder
     */
    addRow: function (moduleName, label) {
        const nextIndexElement = jQuery('#simplifiedItemsNextIndex');
        const index = parseInt(nextIndexElement.val(), 10);
        const template = moduleName ? '#simplifiedItemRowTemplate' + moduleName : '#simplifiedTextRowTemplate';
        const html = jQuery(template).html().replace(/__INDEX__/g, index);
        const row = jQuery(jQuery.trim(html));

        nextIndexElement.val(index + 1);
        row.attr('data-module', moduleName || '');

        if (label) {
            row.find('.simplifiedItemText').attr('placeholder', label);
        }

        // Before the totals
        this.container.find('tfoot').before(row);
        this.updateCurrencySymbols();
        this.updatePositions();
        this.registerSelect2(row);
        this.registerAutoComplete(row);
        this.recalculateRow(row);
        this.recalculateTotal();
        row.find('.simplifiedItemText').trigger('focus');
    },

    /**
     * The rows of a product or service must be selected from the list, the same as in the standard block
     *
     * @return {boolean} true when all the rows are selected
     */
    validateSelectedItems: function () {
        const emptyRow = this.container.find('.simplifiedItemRow:not(.d-none)').filter(function () {
            const row = jQuery(this);

            return row.attr('data-module') && !(parseInt(row.find('.simplifiedItemProductId').val(), 10) > 0);
        }).first();

        if (!emptyRow.length) {
            return true;
        }

        emptyRow.find('.simplifiedItemText').addClass('is-invalid').trigger('focus');
        app.helper.showErrorNotification({message: this.container.data('selectMessage')});

        return false;
    },

    /**
     * The tax select looks the same as the selects of the rest of the system
     */
    registerSelect2: function (row) {
        vtUtils.showSelect2ElementView(row.find('select.select2'), {width: '100%'});
    },

    /**
     * @returns {string} date of the document selected in the form (Invoice invoicedate) for the validity of the discount exceptions
     */
    getDocumentDate: function () {
        return InventoryItem_Discounts_Js.getDocumentParams().document_date || '';
    },

    /**
     * The quantity of a product or service row changed: its automatic discount is asked again for the new quantity (volume
     * discounts) once the user stops typing. Not in a module without automatic discounts or while a locked status is selected
     * (the save keeps the discounts then).
     *
     * @param {jQuery} row
     */
    refreshAutoDiscountForQuantity: function (row) {
        const self = this,
            form = jQuery('#EditView');

        if (!row.attr('data-module') || '1' !== String(form.find('.autoDiscountsConfig').first().attr('data-enabled'))) {
            return;
        }

        InventoryItem_Discounts_Js.delayQuantityRefresh(row, function () {
            if (!InventoryItem_Discounts_Js.isFormStatusLocked(form)) {
                self.loadAutoDiscountForQuantity(row);
            }
        });
    },

    /**
     * GetItemDetails for the product and the quantity of the row: a row with the automatic discount (and a new row without
     * a discount) gets the new automatic discount; a manual row keeps its discount, only the hint shows the new automatic
     * value. Nothing changes when there is no automatic discount for the quantity, the same as the save.
     *
     * @param {jQuery} row
     */
    loadAutoDiscountForQuantity: function (row) {
        const self = this,
            productId = row.find('.simplifiedItemProductId').val(),
            quantity = this.parseNumber(row.find('.simplifiedItemQuantity').val()),
            requestId = (row.data('autoDiscountRequest') || 0) + 1;

        if (!(parseInt(productId, 10) > 0) || !(quantity > 0)) {
            return;
        }

        row.data('autoDiscountRequest', requestId);

        const params = {
            module: 'InventoryItem',
            action: 'GetItemDetails',
            record: productId,
            quantity: quantity,
            currency_id: self.getFormValue('currency_id'),
            sourceModule: app.getModuleName(),
            pricebookid: self.getFormValue('pricebookid'),
            account_id: self.getFormValue('account_id') || '',
            source_record: self.getFormValue('record') || '',
            document_date: self.getDocumentDate(),
        };

        app.request.post({data: params}).then(function (error, data) {
            const details = !error && data && data[0] ? data[0][productId] : null;

            // An older answer (the quantity changed again) or another product is ignored
            if (!details || requestId !== row.data('autoDiscountRequest') || productId !== row.find('.simplifiedItemProductId').val()
                || !InventoryItem_Discounts_Js.hasAutoDiscount(details.auto_discount)) {
                return;
            }

            const inputDiscount = self.getDiscountInput(row),
                discountType = null !== inputDiscount ? 'Percentage' : row.attr('data-discount-type'),
                discount = null !== inputDiscount ? inputDiscount : self.parseNumber(row.attr('data-discount')),
                isNewRow = !(parseInt(row.find('input[name$="[id]"]').val(), 10) > 0);

            if (InventoryItem_Discounts_Js.isAutomatic(discountType, discount, row.attr('data-auto-discount')) || (isNewRow && !(discount > 0))) {
                self.fillAutoDiscount(row, details);
            } else {
                row.attr({'data-auto-discount': details.auto_discount, 'data-auto-discount-label': details.auto_discount_label || ''});
            }

            self.recalculateRow(row);
            self.recalculateTotal();
        });
    },

    getFormValue: function (name) {
        const element = jQuery('#EditView').find('[name="' + name + '"]');

        if (element.length) {
            return element.val();
        }

        return jQuery('#' + name + '_original').val();
    },

    /**
     * Ajax autocomplete of the product or service the row is for, the same as in the standard product block
     */
    registerAutoComplete: function (row) {
        const self = this;
        const moduleName = row.attr('data-module');
        const input = row.find('.simplifiedItemText');

        if (!moduleName || !input.length) {
            return;
        }

        input.autocomplete({
            minLength: 0,
            source: function (request, response) {
                const params = {
                    module: 'InventoryItem',
                    action: 'PopupBasicAjax',
                    base_record: jQuery('#EditView').find('[name="record"]').val() || '',
                    base_module: app.getModuleName(),
                    currency_id: self.getFormValue('currency_id'),
                    pricebookid: self.getFormValue('pricebookid'),
                    search_module: moduleName,
                    search_value: request.term,
                };

                app.request.post({data: params}).then(function (error, data) {
                    let results = error === null && Array.isArray(data) ? data : [];

                    if (!results.length) {
                        results = [{label: app.vtranslate('JS_NO_RESULTS_FOUND'), type: 'no results'}];
                    }

                    response(results);
                });
            },
            select: function (event, ui) {
                if (ui.item.type === 'no results') {
                    return false;
                }

                self.loadItemDetails(row, ui.item);

                // The label of the list contains markup, the row gets the plain name of the record
                return false;
            },
        }).data('ui-autocomplete')._renderItem = function (ul, item) {
            if (item && item.type === 'no results') {
                return jQuery('<li>').addClass('ui-state-disabled').append('<div>' + (item.label || '') + '</div>').appendTo(ul);
            }

            return jQuery('<li>').append('<div>' + item.label + '</div>').appendTo(ul);
        };

        input.on('focus', function () {
            if (!jQuery(this).val()) {
                jQuery(this).autocomplete('search', '');
            }
        });
    },

    loadItemDetails: function (row, item) {
        const self = this;
        const params = {
            module: 'InventoryItem',
            action: 'GetItemDetails',
            record: item.id,
            // The automatic discount is decided for the quantity of the row (volume discounts)
            quantity: row.find('.simplifiedItemQuantity').val(),
            currency_id: self.getFormValue('currency_id'),
            sourceModule: app.getModuleName(),
            pricebookid: self.getFormValue('pricebookid'),
            account_id: self.getFormValue('account_id') || '',
            source_record: self.getFormValue('record') || '',
            document_date: self.getDocumentDate(),
        };

        app.request.post({data: params}).then(function (error, data) {
            if (error !== null || !data || !data[0]) {
                return;
            }

            const details = data[0][item.id];

            if (details) {
                self.fillRow(row, item.id, details);
            }
        });
    },

    fillRow: function (row, productId, details) {
        const quantityElement = row.find('.simplifiedItemQuantity');

        row.find('.simplifiedItemProductId').val(productId);
        row.find('.simplifiedItemText').val(details.name);
        row.find('.simplifiedItemPrice').val(details.listprice);
        // Not visible: the purchase cost of the product and the price book the price comes from, both are saved with the item
        row.find('.simplifiedItemPurchaseCost').val(details.purchaseCost === undefined ? '' : details.purchaseCost);
        row.find('.simplifiedItemPriceBookId').val(details.pricebookid || 0);
        row.find('.simplifiedItemDescription').val(details.description || '');

        if (!this.parseNumber(quantityElement.val())) {
            quantityElement.val(details.quantity);
        }

        this.selectUnit(row.find('.simplifiedItemUnit'), details.unit);
        this.fillTaxes(row, details.taxes);
        this.fillAutoDiscount(row, details);
        row.find('.simplifiedItemText').removeClass('is-invalid');
        this.recalculateRow(row);
        this.recalculateTotal();
    },

    /**
     * Automatic discount of the selected product or service for the account of the document: it is filled in (the user can change it)
     *
     * @param {jQuery} row
     * @param {Object} details result of GetItemDetails
     */
    fillAutoDiscount: function (row, details) {
        const hasAuto = undefined !== details.auto_discount && null !== details.auto_discount && '' !== details.auto_discount;

        row.attr({'data-auto-discount': hasAuto ? details.auto_discount : '', 'data-auto-discount-label': details.auto_discount_label || ''});

        if (!hasAuto) {
            return;
        }

        row.attr({'data-discount-type': 'Percentage', 'data-discount': details.auto_discount});
        row.find('.simplifiedItemDiscount').val(this.formatPercentInput(details.auto_discount));
    },

    /**
     * Taxes of the selected product or service, the first one is selected. The percentage depends on the tax region of the document.
     *
     * @param {jQuery} row
     * @param {Object} taxes by tax id
     * @param {string|number} [keepTaxId] tax which stays selected when the product still has it, the first one is selected otherwise
     */
    fillTaxes: function (row, taxes, keepTaxId) {
        const select = row.find('.simplifiedItemTax');

        if (!select.length) {
            return;
        }

        const regionId = this.getFormValue('region_id');

        select.find('option:not(:first)').remove();

        jQuery.each(taxes || {}, function (taxId, tax) {
            let percentage = tax.percentage;
            const regions = tax.regions ? JSON.parse(tax.regions) : {};

            if (regionId && regions[regionId] !== undefined) {
                percentage = regions[regionId];
            }

            percentage = (percentage * 1).toFixed(app.getNumberOfDecimals());

            jQuery('<option>', {
                value: percentage,
                'data-taxid': taxId,
                text: tax.tax_label + ' (' + percentage + '%)',
            }).appendTo(select);
        });

        const kept = keepTaxId ? select.find('option').filter(function () {
            return String(jQuery(this).data('taxid')) === String(keepTaxId);
        }).first() : jQuery();

        (kept.length ? kept : select.find('option:eq(1)')).prop('selected', true);
        row.find('.simplifiedItemTaxId').val(select.find('option:selected').data('taxid') || 0);
        // The select2 view shows the new options and the selected one
        select.trigger('change.select2');
    },

    /**
     * @param {jQuery} input
     * @param {string} label unit as shown to the user, the server converts it back to the stored value
     */
    selectUnit: function (input, label) {
        if (label) {
            input.val(label);
        }
    },

    /**
     * Currency, tax region and price book of the document, the same as in the standard block: the prices and the taxes of the items
     * which are selected from a product or service are loaded again for the new value.
     */
    registerSettings: function () {
        const self = this;
        const currency = jQuery('#simplifiedCurrency');
        const region = jQuery('#simplifiedRegion');
        const priceBook = jQuery('#simplifiedPriceBook');

        this.registerSettingMenus();
        this.filterPriceBooks();

        const onChange = function (select, message) {
            select.on('change', function () {
                const original = String(select.data('original'));

                if (select.val() === original) {
                    return;
                }

                const apply = function () {
                    select.data('original', select.val());
                    self.updateCurrencySymbols();
                    self.filterPriceBooks();
                    self.reloadItems();
                };
                const rows = self.getProductRows();

                if (!rows.length) {
                    apply();

                    return;
                }

                app.helper.showConfirmationBox({message: app.vtranslate(message)}).then(apply, function () {
                    select.val(original).trigger('change.select2');
                });
            });
        };

        onChange(currency, 'JS_CONFIRM_CURRENCY_CHANGE');
        onChange(region, 'JS_CONFIRM_TAXES_AND_CHARGES_REPLACE');
        onChange(priceBook, 'JS_CONFIRM_PRICEBOOK_CHANGE');
    },

    /**
     * The symbol of the currency of the document is shown next to the prices and the totals, it is the one of the selected currency
     */
    updateCurrencySymbols: function () {
        const symbol = jQuery('#simplifiedCurrency option:selected').data('symbol');

        if (symbol === undefined) {
            return;
        }

        // The symbol in front of the adjustment is the one of the field
        this.container.find('.simplifiedCurrencySymbol, .simplifiedItemsAdjustmentCell .currencyUITypeSymbol').text(symbol);
    },

    /**
     * The buttons in the header (as in the standard block) show the value of the hidden select and change it
     */
    registerSettingMenus: function () {
        const container = this.container;

        container.find('.simplifiedSettingMenu').each(function () {
            const menu = jQuery(this);
            const select = jQuery(menu.data('select'));
            const button = menu.siblings('.simplifiedSettingButton');
            const sync = function () {
                const value = String(select.val());

                button.text(select.find('option:selected').text());
                menu.find('a.dropdown-item[data-value]').each(function () {
                    const item = jQuery(this);
                    const hidden = item.data('currency') !== undefined && String(item.data('currency')) !== String(container.find('#simplifiedCurrency').val());

                    item.closest('li').toggleClass('d-none', hidden);
                    item.toggleClass('current', String(item.data('value')) === value);
                });
            };

            select.on('change.select2', sync);
            container.find('#simplifiedCurrency').on('change.select2', sync);
            menu.on('click', 'a.dropdown-item[data-value]', function () {
                select.val(String(jQuery(this).data('value'))).trigger('change');
            });
            sync();
        });
    },

    /**
     * Only the price books of the currency of the document can be selected
     */
    filterPriceBooks: function () {
        const priceBook = jQuery('#simplifiedPriceBook');
        const currencyId = String(this.getFormValue('currency_id'));

        if (!priceBook.length) {
            return;
        }

        priceBook.find('option[data-currency]').each(function () {
            const option = jQuery(this);
            const visible = !currencyId || String(option.data('currency')) === currencyId;

            option.prop('disabled', !visible);
        });

        if (priceBook.find('option:selected').prop('disabled')) {
            priceBook.val('0').data('original', '0');
        }

        priceBook.trigger('change.select2');
    },

    getProductRows: function () {
        return this.container.find('.simplifiedItemRow:not(.d-none)').filter(function () {
            return parseInt(jQuery(this).find('.simplifiedItemProductId').val(), 10) > 0;
        });
    },

    /**
     * Prices, purchase costs and taxes of all the selected products and services for the current currency, price book and tax region
     */
    reloadItems: function () {
        const self = this;

        this.getProductRows().each(function () {
            const row = jQuery(this);
            const productId = row.find('.simplifiedItemProductId').val();
            const params = {
                module: 'InventoryItem',
                action: 'GetItemDetails',
                record: productId,
                currency_id: self.getFormValue('currency_id'),
                sourceModule: app.getModuleName(),
                pricebookid: self.getFormValue('pricebookid'),
                account_id: self.getFormValue('account_id') || '',
                source_record: self.getFormValue('record') || '',
            };

            app.request.post({data: params}).then(function (error, data) {
                const details = !error && data && data[0] ? data[0][productId] : null;

                if (!details) {
                    return;
                }

                // The text, the quantity, the unit and the description stay as the user wrote them
                row.find('.simplifiedItemPrice').val(details.listprice);
                row.find('.simplifiedItemPurchaseCost').val(details.purchaseCost === undefined ? '' : details.purchaseCost);
                row.find('.simplifiedItemPriceBookId').val(details.pricebookid || 0);
                self.fillTaxes(row, details.taxes, row.find('.simplifiedItemTaxId').val());
                self.recalculateRow(row);
                self.recalculateTotal();
            });
        });
    },

    removeRow: function (row) {
        if (parseInt(row.find('input[name$="[id]"]').val(), 10) > 0) {
            // Saved item: the form tells the server to delete it
            row.find('.simplifiedItemDeleted').val(1);
            row.find('input:not([type="hidden"]), select').prop('disabled', true).removeAttr('data-rule-required');
            row.addClass('d-none');
        } else {
            row.remove();
        }

        this.recalculateTotal();
    },

    registerEvents: function () {
        const self = this;

        this.container = jQuery('.simplifiedItemsBlock');

        if (!this.container.length) {
            return;
        }

        this.container.on('input', '.simplifiedItemQuantity, .simplifiedItemPrice, .simplifiedItemDiscount', function () {
            self.recalculateRow(jQuery(this).closest('.simplifiedItemRow'));
            self.recalculateTotal();
        });

        this.container.on('input', '.simplifiedItemQuantity', function () {
            self.refreshAutoDiscountForQuantity(jQuery(this).closest('.simplifiedItemRow'));
        });

        // The adjustment is a number, so it is aligned to the right like the other amounts
        this.container.find('.simplifiedItemsAdjustmentCell [name="adjustment"]').addClass('text-end');

        // The symbol of the field is in front of the input, with the user's setting "symbol after the number" it goes behind it
        const adjustmentCell = this.container.find('.simplifiedItemsAdjustmentCell');

        if ('0' === String(adjustmentCell.attr('data-symbol-before'))) {
            adjustmentCell.find('.currencyUITypeSymbol').insertAfter(adjustmentCell.find('[name="adjustment"]'));
        }

        this.formatAdjustment();
        this.updateCurrencySymbols();

        this.container.on('input change', '[name="adjustment"]', function () {
            self.recalculateTotal();
        });

        // An empty adjustment is 0 and the number has the decimal places of the user, not the 4 of the database
        this.container.on('change', '[name="adjustment"]', function () {
            self.formatAdjustment();
        });

        this.container.on('change', '.simplifiedItemTax', function () {
            const select = jQuery(this);

            const row = select.closest('.simplifiedItemRow');

            row.find('.simplifiedItemTaxId').val(select.find('option:selected').data('taxid') || 0);
            self.recalculateRow(row);
            self.recalculateTotal();
        });

        // The description is one line, it grows to 4 lines while the user writes in it
        this.container.on('focus', '.simplifiedItemDescription', function () {
            jQuery(this).attr('rows', 4);
        });
        this.container.on('blur', '.simplifiedItemDescription', function () {
            jQuery(this).attr('rows', 1);
        });

        this.registerSettings();
        this.registerSortable();

        // The account, the currency or the date of the document changes the limits of the items
        jQuery('#EditView').on('change', function () {
            self.scheduleApprovalsCheck();
        });

        this.container.on('click', '.removeSimplifiedItem', function () {
            self.removeRow(jQuery(this).closest('.simplifiedItemRow'));
        });

        this.container.on('click', '.addSimplifiedItem', function () {
            const button = jQuery(this);

            self.addRow(button.data('modulename'), button.data('label'));
        });

        this.container.find('.simplifiedItemRow').each(function () {
            self.registerSelect2(jQuery(this));
            self.registerAutoComplete(jQuery(this));
        });

        // The form is not sent while a product or service row is not selected from the list
        document.addEventListener('submit', function (event) {
            if (event.target && event.target.id === 'EditView' && !self.validateSelectedItems()) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);

        this.recalculateAll();
    },
});
