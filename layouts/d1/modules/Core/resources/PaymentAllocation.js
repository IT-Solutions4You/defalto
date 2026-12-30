/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Split of a payment over several documents in the full payment form. Below the Reference field it lists the
 * documents in split order (by due date) with the amount of this payment for each, suggested by
 * Core_PaymentAllocation_Action and editable; the inputs payment_allocation[document id] are saved by
 * Core_PaymentSave_Action. A part left over goes to the last row; amounts above the payment amount block the save
 * and offer to set the payment amount to their sum.
 */
/** @var Core_PaymentAllocation_Js */
jQuery.Class('Core_PaymentAllocation_Js', {}, {
    form: null,
    container: null,
    timer: null,
    initialFormData: null,
    lastNumber: '',
    lockedAmount: 0,

    /**
     * Starts the split in a payment form that has the Reference field (jQuery.Class calls init from the constructor).
     * @param {jQuery} form
     */
    init: function (form) {
        if (!form) {
            return;
        }

        this.form = form;
        this.initialFormData = form.serialize();
        this.container = jQuery('<div class="paymentAllocation mt-2"></div>');
        form.find('input[name="reference_id"]').closest('.js-multireference-field').after(this.container);
        this.registerEvents();
        this.refresh();
    },

    getReferenceIds: function () {
        return jQuery.grep((this.form.find('input[name="reference_id"]').val() || '').split(/[;,]/), function (id) {
            return parseInt(id) > 0;
        });
    },

    /**
     * Converts a typed amount into a number. The amount field and the split inputs hold plain numbers with a dot,
     * as the save reads them with a (float) cast (CurrencyField::convertToDBFormat()); a typed comma counts as the
     * decimal separator, and with both a comma and a dot the last one is the decimal separator.
     * @param {string} value
     * @returns {number}
     */
    parseAmount: function (value) {
        let text = String(value || '').replace(/[\s']/g, '');
        const decimalAt = Math.max(text.lastIndexOf(','), text.lastIndexOf('.'));

        if (text.indexOf(',') !== -1 && text.indexOf('.') !== -1) {
            text = text.slice(0, decimalAt).replace(/[.,]/g, '') + '.' + text.slice(decimalAt + 1);
        }

        const amount = parseFloat(text.replace(',', '.').replace(/[^0-9.-]/g, ''));

        return isNaN(amount) ? 0 : amount;
    },

    /**
     * Formats an amount as a plain number with a dot and the user's decimals, as the amount field and the save
     * expect it (no grouping, never a comma).
     * @param {number} amount
     * @returns {string}
     */
    formatEditAmount: function (amount) {
        const decimals = parseInt(app.getNumberOfDecimals());

        return (Number(amount) || 0).toFixed(isNaN(decimals) ? 2 : decimals);
    },

    /**
     * Rewrites typed split amounts as plain numbers before the save, so the (float) cast reads what the user sees.
     */
    normalizeAmounts: function () {
        const self = this;

        this.container.find('input[name^="payment_allocation"]').each(function () {
            const input = jQuery(this);

            if (input.val().trim() !== '') {
                input.val(self.formatEditAmount(self.parseAmount(input.val())));
            }
        });
    },

    /**
     * Formats an amount with the symbol of the payment currency chosen in the amount field.
     * @param {number} amount
     * @returns {string}
     */
    formatPaymentAmount: function (amount) {
        const value = app.convertCurrencyToUserFormat(amount),
            symbol = this.form.find('[name="payment_amount"]').closest('.input-group').find('.amountCurrencyToggle').text().trim();

        if (symbol === '') {
            return value;
        }

        return app.getUserCurrencySymbolPlacement() === '1.0$' ? value + ' ' + symbol : symbol + ' ' + value;
    },

    /**
     * Returns the sum of the entered amounts.
     * @returns {number}
     */
    getSplitSum: function () {
        const self = this;
        let sum = this.lockedAmount || 0;

        this.container.find('input[name^="payment_allocation"]').each(function () {
            sum += Math.max(0, self.parseAmount(jQuery(this).val()));
        });

        return sum;
    },

    /**
     * Returns how much the entered amounts exceed the payment amount, in cents precision; 0 within one cent
     * (Core_PaymentAllocation_Model::SPLIT_TOLERANCE), as the save checks it.
     * @returns {number}
     */
    getExceedingAmount: function () {
        if (!this.container.find('input[name^="payment_allocation"]').length) {
            return 0;
        }

        const excess = Math.round((this.getSplitSum() - this.parseAmount(this.form.find('[name="payment_amount"]').val())) * 100) / 100;

        return excess > 0.01 ? excess : 0;
    },

    /**
     * Loads the suggested or stored split after the documents, the amount or the currency changed.
     */
    refresh: function () {
        const self = this,
            documentIds = this.getReferenceIds(),
            recordId = this.form.find('[name="record"]').val();

        // an edited payment may be linked to documents the form does not show (switched-off integrations)
        if (documentIds.length < 2 && !recordId) {
            this.container.empty();

            return;
        }

        app.request.post({
            data: {
                module: this.form.find('[name="module"]').val(),
                action: 'PaymentAllocation',
                record: recordId,
                amount: this.form.find('[name="payment_amount"]').val(),
                currency_id: this.form.find('[name="payment_amount_currency_id"]').val(),
                document_ids: documentIds.join(';')
            }
        }).then(function (error, data) {
            if (error === null && data && data.rows) {
                // stored amount of hidden documents the user may not see, counted without a row
                self.lockedAmount = self.parseAmount(String(data.lockedAmount || '0'));
                self.render(data.rows);
            }
        });
    },

    render: function (rows) {
        if (rows.length < 2) {
            this.container.empty();

            return;
        }

        const table = jQuery('<table class="table table-sm align-middle mb-1"></table>'),
            body = jQuery('<tbody></tbody>');

        table.append(jQuery('<thead><tr><th></th><th class="text-end"></th></tr></thead>'));
        table.find('th').eq(0).text(app.vtranslate('JS_PAYMENT_SPLIT'));
        table.find('th').eq(1).text(app.vtranslate('JS_PAYMENT_SPLIT_AMOUNT'));

        // the last row that is not locked takes a part left over (Core_PaymentSave_Action::addHiddenAmounts())
        const openRows = jQuery.grep(rows, function (row) {
            return !row.locked;
        });
        this.lastNumber = openRows.length ? String(openRows[openRows.length - 1].number) : '';

        jQuery.each(rows, function (index, row) {
            const tr = jQuery('<tr></tr>'),
                input = jQuery('<input type="text" class="form-control form-control-sm text-end">');

            // plain number with a dot (Core_PaymentCalculation_Helper::formatEditAmount()), read back by a (float) cast
            input.attr('name', 'payment_allocation[' + row.id + ']').val(row.amount);

            // a document of a switched-off integration keeps its stored amount
            if (row.locked) {
                input.prop('readonly', true);
                tr.addClass('text-muted');
            }
            tr.append(jQuery('<td></td>').text(row.number + ' – ' + row.name));
            tr.append(jQuery('<td class="w-25"></td>').append(input));
            body.append(tr);
        });

        const isUntouched = null !== this.initialFormData && this.form.serialize() === this.initialFormData;

        table.append(body);
        this.container.empty().append(table).append('<div class="form-text paymentAllocationRemaining"></div>');
        this.container.append(jQuery('<button type="button" class="btn btn-sm btn-outline-primary mt-1 paymentAllocationSetAmount d-none"></button>'));
        this.updateRemaining();

        // The loaded split is not a user change: an untouched form must not ask about unsaved changes on leaving
        if (isUntouched) {
            app.helper.registerLeavePageWithoutSubmit(this.form);
        }

        this.initialFormData = null;
    },

    /**
     * Shows whether the amounts match the payment amount: fully split, the part left over and the document the save
     * adds it to (the last row), or the excess with a button that sets the payment amount to the sum.
     */
    updateRemaining: function () {
        const label = this.container.find('.paymentAllocationRemaining'),
            button = this.container.find('.paymentAllocationSetAmount'),
            sum = this.getSplitSum(),
            excess = this.getExceedingAmount(),
            remaining = Math.round((this.parseAmount(this.form.find('[name="payment_amount"]').val()) - sum) * 100) / 100;

        label.removeClass('text-danger fw-semibold');
        button.addClass('d-none');

        if (excess > 0) {
            label.addClass('text-danger fw-semibold').text(app.vtranslate('JS_PAYMENT_SPLIT_EXCEEDS_BY') + ' ' + this.formatPaymentAmount(excess));
            button.text(app.vtranslate('JS_PAYMENT_SET_AMOUNT') + ' ' + this.formatPaymentAmount(sum)).removeClass('d-none');
        } else if (remaining > 0.01) {
            label.text(app.vtranslate('JS_PAYMENT_SPLIT_REMAINING') + ' ' + this.formatPaymentAmount(remaining) + ' – ' + app.vtranslate('JS_PAYMENT_SPLIT_ADDED_TO') + ' ' + this.lastNumber);
        } else {
            label.text(app.vtranslate('JS_PAYMENT_SPLIT_DONE'));
        }
    },

    /**
     * Sets the payment amount to the sum of the entered amounts. The change event is not triggered, so the entered
     * amounts are not replaced by a new suggestion.
     */
    setAmountToSum: function () {
        this.form.find('[name="payment_amount"]').val(this.formatEditAmount(this.getSplitSum()));
        this.updateRemaining();
    },

    /**
     * Stops the save while the amounts exceed the payment amount; the entered amounts stay for a correction.
     * Otherwise rewrites the typed amounts as plain numbers for the save.
     * @param {jQuery.Event} event Pre.Record.Save event of the edit form
     */
    checkBeforeSave: function (event) {
        const excess = this.getExceedingAmount();

        if (excess <= 0) {
            this.normalizeAmounts();

            return;
        }

        event.preventDefault();
        this.updateRemaining();
        app.helper.showErrorNotification({message: app.vtranslate('JS_PAYMENT_SPLIT_EXCEEDS_BY') + ' ' + this.formatPaymentAmount(excess) + '. ' + app.vtranslate('JS_PAYMENT_SPLIT_CORRECT')});
    },

    registerEvents: function () {
        const self = this,
            refreshLater = function () {
                clearTimeout(self.timer);
                self.timer = setTimeout(function () {
                    self.refresh();
                }, 300);
            };

        this.form.on('change', 'input[name="reference_id"], [name="payment_amount"], [name="payment_amount_currency_id"]', refreshLater);
        this.container.on('input', 'input', function () {
            self.updateRemaining();
        });
        this.form.on('input', '[name="payment_amount"]', function () {
            self.updateRemaining();
        });
        this.container.on('click', '.paymentAllocationSetAmount', function () {
            self.setAmountToSum();
        });

        if (typeof Vtiger_Edit_Js !== 'undefined') {
            app.event.on(Vtiger_Edit_Js.recordPresaveEvent, function (event) {
                self.checkBeforeSave(event);
            });
        }
    }
});

jQuery(function () {
    const form = jQuery('#EditView');

    if (form.find('input[name="reference_id"]').length) {
        new Core_PaymentAllocation_Js(form);
    }
});
