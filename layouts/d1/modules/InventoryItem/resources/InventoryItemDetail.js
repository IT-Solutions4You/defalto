/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var InventoryItem_InventoryItemDetail_Js */
Vtiger_Index_Js('InventoryItem_InventoryItemDetail_Js', {}, {
    lineItemDetectingClass: 'lineItemRow',
    numOfLineItems: 0,
    accountChangeRegistered: false,
    recalculateDiscountsRegistered: false,

    init: function () {
        this._super();
        this.initializeVariables();
        this.registerBasicEvents();
    },

    initializeVariables: function () {
        this.lineItemsHolder = jQuery('#lineItemTab');
        this.itemsBlockHolder = this.lineItemsHolder.closest('.block');
        this.numOfLineItems = this.lineItemsHolder.find('.' + this.lineItemDetectingClass).length;
    },

    registerBasicEvents: function () {
        this._super();
        this.registerItemsTableEvents();
        this.registerWidgetAddButton();
        const self = this;

        app.event.on(Vtiger_Detail_Js.relatedListLoad, function () {
            self.initializeVariables();
            self.registerItemsTableEvents();
        });

        this.registerAccountChangeEvent();
        this.registerRecalculateDiscountsEvent();
    },

    /**
     * Button Recalculate automatic discounts (standard and simplified items block): preview for the stored account,
     * confirmation, the recalculation is saved at once and the items block is reloaded
     */
    registerRecalculateDiscountsEvent: function () {
        const self = this;

        // init() runs again after the items block is reloaded, the delegated event is registered once
        if (this.recalculateDiscountsRegistered) {
            return;
        }

        this.recalculateDiscountsRegistered = true;

        jQuery(document).on('click', '.recalculateAutoDiscounts', function () {
            if (typeof InventoryItem_Discounts_Js === 'undefined') {
                return;
            }

            InventoryItem_Discounts_Js.recalculateDiscounts(app.getRecordId(), undefined, {manual: true}).then(function () {
                self.reloadInventoryItemsBlock();
            });
        });
    },

    /**
     * The account is changed by the inline edit: the automatic discounts of the items can be recalculated for the stored account
     */
    registerAccountChangeEvent: function () {
        const self = this;

        // init() runs again after the items block is reloaded, the event is registered once
        if (this.accountChangeRegistered) {
            return;
        }

        this.accountChangeRegistered = true;

        app.event.on(Vtiger_Detail_Js.PostAjaxSaveEvent, function (e, fieldBasicData) {
            if (!fieldBasicData || 'account_id' !== fieldBasicData.data('name') || typeof InventoryItem_Discounts_Js === 'undefined') {
                return;
            }

            InventoryItem_Discounts_Js.recalculateAfterAccountChange(app.getRecordId()).then(function () {
                self.reloadInventoryItemsBlock();
            });
        });
    },

    isItemsBlockReadonly: function () {
        return 1 === parseInt(this.itemsBlockHolder.attr('data-items-readonly'));
    },

    /**
     * The parent record is not editable (read-only flag, sharing rules), so the items can only be viewed.
     * The server refuses the changes as well.
     */
    disableItemsBlockEditing: function () {
        const block = this.itemsBlockHolder;

        block.find('#block_line_items_add, .inventoryItemAddButtons, .editAdjustment, .drag_drop_line_item, .more.dropdown.action').addClass('d-none');
        block.find('.editOverallDiscount, .pricebook-button, .currency-button, .region-button').prop('disabled', true);
        block.find('a.item_edit').removeClass('item_edit').css('pointer-events', 'none');
    },

    registerItemsTableEvents: function () {
        this.recalculateTotals();

        if (this.isItemsBlockReadonly()) {
            this.disableItemsBlockEditing();

            return;
        }

        this.makeLineItemsSortable();
        this.addRowListeners();
        this.registerAddButtons();
        this.registerOverallDiscountActions();
        this.registerAdjustmentActions();
        this.registerCurrencyActions();
        this.registerRegionActions();
        this.registerPriceBookActions();
    },

    registerAddButtons: function () {
        const self = this;

        const addLineItemEventHandler = function (event, params) {
            const clickedItem = jQuery(this);
            const moduleName = clickedItem.data('modulename');

            if (typeof params === 'undefined') {
                params = {};
            }

            self.showItemPopup({
                'item_type': moduleName,
                'data': params.data
            });
        };

        const addButtonsToolbar = jQuery('.inventoryItemAddButtons');
        addButtonsToolbar.find('button').on('click', addLineItemEventHandler);

        const blockLineItemsAddDiv = jQuery('#block_line_items_add');
        blockLineItemsAddDiv.on('click', 'ul.add_menu li a', function (event) {
            const clickedItem = jQuery(this);
            const moduleName = clickedItem.data('modulename');

            if (moduleName === '') {
                addButtonsToolbar.find('button').first().trigger('click');
            } else {
                addButtonsToolbar.find('button[data-modulename="' + moduleName + '"]').trigger('click');
            }
        });
    },

    makeLineItemsSortable: function () {
        const self = this;
        jQuery('#lineItemTab tbody').sortable({
            handle: '.drag_drop_line_item',
            update: function () {
                const newOrder = jQuery(this).sortable('toArray');
                const data = [];

                jQuery.each(newOrder, function (index, value) {
                    if (value !== '') {
                        let valueElement = jQuery('#' + value);
                        valueElement.find('input.rowSequence').val(index);
                        data.push({
                            'id': valueElement.find('input.lineItemId').val(),
                            'sequence': index + 1,
                        });
                    }
                });

                const requestParams = {
                    'module': 'InventoryItem',
                    'action': 'SortLineItems',
                    'record': app.getRecordId(),
                    'data': JSON.stringify(data),
                };

                app.request.post({"data": requestParams}).then(function (err, res) {
                    self.reloadInventoryItemsBlock();
                });
            }
        });
    },

    addRowListeners: function () {
        const self = this;
        jQuery('.lineItemRow').each(function () {
            const rowNum = jQuery(this).data('row-num');
            self.setupRowListeners(rowNum);
        });
    },

    setupRowListeners: function (rowNumber) {
        const self = this;
        const row = jQuery('#row' + rowNumber);
        const sequence = row.find('input.rowSequence').val();

        row.on('click', '.editItem', function () {
            self.editItem(rowNumber);
        });

        row.on('click', '.duplicateItem', function () {
            self.duplicateItem(rowNumber);
        });

        row.on('click', '.deleteItem', function () {
            self.deleteProductLine(rowNumber);
        });

        row.on('click', '.item_edit', function () {
            self.editItem(rowNumber);
        });

        row.on('click', '.addAfter', function () {
            const addButtonsToolbar = jQuery('.inventoryItemAddButtons');
            const clickedItem = jQuery(this);
            const moduleName = clickedItem.data('modulename');
            const params = {
                data: {
                    insert_after_sequence: sequence
                }
            };

            if (moduleName === '') {
                addButtonsToolbar.find('button').first().trigger('click', [params]);
            } else {
                addButtonsToolbar.find('button[data-modulename="' + moduleName + '"]').trigger('click', [params]);
            }
        });

        row.on('click', '.dropdown', function (e) {
            let content = jQuery(this).closest(".dropdown"),
                dropdown = jQuery(e.currentTarget);

            if (dropdown.find('.table-actions-toggle').length <= 0) {
                return;
            }

            let dropdown_menu = dropdown.find('.dropdown-menu'),
                dropdownStyle = dropdown_menu.find('li a');

            dropdownStyle.css('padding', "0 6px", 'important');

            let fixed_dropdown_menu = dropdown_menu.clone(true);
            fixed_dropdown_menu.data('original-menu', dropdown_menu);
            dropdown_menu.css('position', 'relative');
            dropdown_menu.css('display', 'none');
            let currtargetTop,
                currtargetLeft,
                dropdownBottom,
                ftop = 'auto',
                fbottom = 'auto';

            if (container === "#page") {
                currtargetTop = dropdown.offset().top + dropdown.height();
                currtargetLeft = dropdown.offset().left;
                dropdownBottom = jQuery(window).height() - currtargetTop + dropdown.height();

            }

            let windowBottom = jQuery(window).height() - dropdown.offset().top;

            if (windowBottom < 250) {
                ftop = 'auto';
                fbottom = dropdownBottom + 'px';
            } else {
                ftop = currtargetTop + 'px';
                fbottom = "auto";
            }

            fixed_dropdown_menu.css({
                'display': 'block',
                'position': 'absolute',
                'top': ftop,
                'left': currtargetLeft + 'px',
                'bottom': fbottom
            }).appendTo(row);

        });
    },

    deleteProductLine: function (rowNumber) {
        const self = this;
        app.helper.showConfirmationBox({'message': app.vtranslate('JS_ARE_YOU_SURE_YOU_WANT_TO_DELETE_THIS_ROW')}).then(
            function () {
                app.request.post({
                    'data': {
                        module: 'InventoryItem',
                        action: 'DeleteProductLine',
                        for_record: app.getRecordId(),
                        lineItemId: jQuery('input[name="lineItemId' + rowNumber + '"]').val()
                    }
                }).then(function () {
                    self.reloadInventoryItemsBlock();
                });
            }
        );
    },

    recalculateTotals: function () {
        const self = this;
        const sumColumn = function (targetClass) {
            let columnTotal = 0;

            jQuery('tbody input.' + targetClass, self.lineItemsHolder).each(function () {
                columnTotal += parseFloat(jQuery(this).val()) || 0;
            });

            return columnTotal;
        };

        let grand_total = sumColumn('price_total');
        let subtotal = sumColumn('subtotal');
        let summary_discount = 0;
        let priceAfterOverallDiscountTotal = sumColumn('price_after_overall_discount');
        let marginAmountTotal = sumColumn('margin_amount');
        let vatTotal = sumColumn('tax_amount');
        const totalMarginSpan = jQuery('tfoot span.total_margin', this.lineItemsHolder);
        const totalMarginCombinedSpan = jQuery('tfoot span.total_margin_combined', this.lineItemsHolder);
        const originalTotalMarginDisplay = totalMarginSpan.text();
        const originalTotalMarginCombinedDisplay = totalMarginCombinedSpan.text();

        jQuery('tfoot span[class^="total_"]', this.lineItemsHolder).each(function () {
            let span = jQuery(this);

            // Extract the specific class part (e.g., from "total_price_total" -> "price_total")
            let targetClass = span.attr('class').replace('total_', '');

            if (targetClass === 'margin' || targetClass === 'margin_combined') {
                return;
            }

            let columnTotal = sumColumn(targetClass);

            span.text(app.convertCurrencyToUserFormat(columnTotal));
        });

        let totalMargin = 0;
        const decimalPlaces = app.getNumberOfDecimals();

        if (priceAfterOverallDiscountTotal > 0) {
            totalMargin = ((marginAmountTotal * 100) / priceAfterOverallDiscountTotal);
            const totalMarginDisplay = app.convertCurrencyToUserFormat(totalMargin.toFixed(decimalPlaces));
            const totalMarginAmountDisplay = app.convertCurrencyToUserFormat(marginAmountTotal.toFixed(2));
            totalMarginSpan.text(totalMarginDisplay);
            totalMarginCombinedSpan.text(totalMarginAmountDisplay + ' (' + totalMarginDisplay + '%)');
        } else {
            totalMarginSpan.text(originalTotalMarginDisplay);
            totalMarginCombinedSpan.text(originalTotalMarginCombinedDisplay);
        }

        jQuery('tbody input.discount_amount, tbody input.overall_discount_amount', this.lineItemsHolder).each(function () {
            summary_discount += parseFloat(jQuery(this).val()) || 0;
        });

        jQuery('td.subTotalDisplay').text(app.convertCurrencyToUserFormat(subtotal));
        jQuery('td.priceWithoutVatDisplay').text(app.convertCurrencyToUserFormat(priceAfterOverallDiscountTotal));
        jQuery('td.vatDisplay').text(app.convertCurrencyToUserFormat(vatTotal));
        jQuery('td.priceTotalDisplay').text(app.convertCurrencyToUserFormat(grand_total));
        jQuery('td.summaryDiscountDisplay').text(app.convertCurrencyToUserFormat(summary_discount));
        let adjustment = parseFloat(jQuery('#adjustment').val());

        if (!isNaN(adjustment)) {
            grand_total += adjustment;
        }

        jQuery('td.grandTotalDisplay').text(app.convertCurrencyToUserFormat(grand_total));
    },

    registerOverallDiscountActions: function () {
        const self = this;
        const itemsBlockHolder = this.itemsBlockHolder;

        itemsBlockHolder.on('click', '.editOverallDiscount', function () {
            jQuery('#overallDiscountSettingDiv').show();
            jQuery('#overall_discount_percent').focus();
        });

        itemsBlockHolder.on('click', '.closeOverallDiscountDiv', function () {
            jQuery('#overall_discount_percent').val(jQuery('#original_overall_discount_percent').val());
            jQuery('#overall_discount_percent').trigger('change');
            jQuery('#overallDiscountSettingDiv').hide();
        });

        itemsBlockHolder.on('change', '#overall_discount_percent', function () {
            let price = 0;
            jQuery('tbody input.price_after_discount', self.lineItemsHolder).each(function () {
                price += parseFloat(jQuery(this).val()) || 0;
            });
            let overall_discount_amount = price * (jQuery('#overall_discount_percent').val() / 100);
            jQuery('#overall_discount_amount').val(overall_discount_amount.toFixed(2));
        });

        itemsBlockHolder.on('click', '.saveOverallDiscount', function () {
            const overallDiscountPercent = parseFloat(jQuery('#overall_discount_percent').val());
            const originalOverallDiscountPercent = parseFloat(jQuery('#original_overall_discount_percent').val());

            if (originalOverallDiscountPercent !== overallDiscountPercent) {
                app.helper.showProgress();
                const params = {
                    module: 'InventoryItem',
                    action: 'SaveItemsBlockDetail',
                    mode: 'saveOverallDiscount',
                    for_record: app.getRecordId(),
                    overall_discount_percent: overallDiscountPercent,
                };

                app.request.post({"data": params}).then(function (err, res) {
                    self.reloadInventoryItemsBlock();
                });
            } else {
                app.helper.showSuccessNotification({'message': app.vtranslate('JS_SUCCESS')});
                jQuery('#overallDiscountSettingDiv').hide();
            }
        });
    },

    registerAdjustmentActions: function () {
        const self = this;
        const itemsBlockHolder = this.itemsBlockHolder;

        itemsBlockHolder.on('click', '.editAdjustment', function () {
            jQuery('#adjustmentSettingDiv').show();
            jQuery('#adjustment').focus();
            jQuery('#adjustment').trigger('change');
        });

        itemsBlockHolder.on('click', '.closeAdjustmentDiv', function () {
            jQuery('#adjustment').val(jQuery('#original_adjustment').val());
            jQuery('#adjustment').trigger('change');
            jQuery('#adjustmentSettingDiv').hide();
        });

        itemsBlockHolder.on('change keyup', '#adjustment', function () {
            let price = 0;
            jQuery('tbody input.price_total', self.lineItemsHolder).each(function () {
                price += parseFloat(jQuery(this).val()) || 0; // Parse value, default to 0
            });
            let adjustment = parseFloat(jQuery('#adjustment').val());

            if (isNaN(adjustment)) {
                adjustment = 0;
            }

            jQuery('#total_with_adjustment').val((price + adjustment).toFixed(2));
        });

        itemsBlockHolder.on('click', '.saveAdjustment', function () {
            let adjustment = parseFloat(jQuery('#adjustment').val());
            const originalAdjustment = parseFloat(jQuery('#original_adjustment').val());

            if (isNaN(adjustment)) {
                adjustment = 0.0;
                jQuery('#adjustment').val(adjustment);
            }

            if (originalAdjustment !== adjustment) {
                app.helper.showProgress();
                const params = {
                    module: 'InventoryItem',
                    action: 'SaveItemsBlockDetail',
                    mode: 'saveAdjustment',
                    for_record: app.getRecordId(),
                    for_module: app.getModuleName(),
                    adjustment: adjustment,
                };

                app.request.post({"data": params}).then(function (err, res) {
                    app.helper.showSuccessNotification({'message': app.vtranslate('JS_SUCCESS')});
                    jQuery('#original_adjustment').val(adjustment);
                    jQuery('.grandTotalDisplay').text(app.convertCurrencyToUserFormat(jQuery('#total_with_adjustment').val()));
                    jQuery('.adjustmentDisplay').text(app.convertCurrencyToUserFormat(adjustment));
                    app.helper.hideProgress();
                    jQuery('#adjustmentSettingDiv').hide();
                });
            } else {
                jQuery('#adjustmentSettingDiv').hide();
            }
        });
    },

    registerCurrencyActions: function () {
        const self = this;
        const blockLineItemsCurrencyDiv = jQuery('#block_line_items_currency');
        blockLineItemsCurrencyDiv.on('click', 'ul.currency li a', function (event) {
            const clickedItem = jQuery(this);
            const currency = clickedItem.data('currencyid');
            const originalCurrency = jQuery('#currency_id_original').val();

            if (typeof currency == 'undefined') {
                return true;
            }

            event.preventDefault();

            if (originalCurrency != currency) {
                app.helper.showConfirmationBox({'message': app.vtranslate('JS_CONFIRM_CURRENCY_CHANGE')}).then(
                    function () {
                        app.helper.showProgress();
                        const params = {
                            module: 'InventoryItem',
                            action: 'SaveItemsBlockDetail',
                            mode: 'saveCurrency',
                            for_record: app.getRecordId(),
                            for_module: app.getModuleName(),
                            currency_id: currency,
                        };

                        app.request.post({"data": params}).then(function (err, res) {
                            app.helper.showSuccessNotification({'message': app.vtranslate('JS_SUCCESS')});
                            jQuery('#currency_id_original').val(currency);
                            app.helper.hideProgress();
                            jQuery('button.currency-button').text(clickedItem.text());
                            self.reloadInventoryItemsBlock();
                        });
                    },
                    function (error, err) {
                    }
                );
            }
        });
    },

    registerRegionActions: function () {
        const self = this;
        const blockLineItemsRegionDiv = jQuery('#block_line_items_region');

        blockLineItemsRegionDiv.on('click', 'ul.region li a', function (event) {
            const clickedItem = jQuery(this);
            const region = clickedItem.data('regionid');
            const originalRegion = jQuery('#region_id_original').val();

            if (typeof region == 'undefined') {
                return true;
            }

            event.preventDefault();

            if (originalRegion != region) {
                app.helper.showConfirmationBox({'message': app.vtranslate('JS_CONFIRM_TAXES_AND_CHARGES_REPLACE')}).then(
                    function () {
                        app.helper.showProgress();
                        const params = {
                            module: 'InventoryItem',
                            action: 'SaveItemsBlockDetail',
                            mode: 'saveRegion',
                            for_record: app.getRecordId(),
                            for_module: app.getModuleName(),
                            region_id: region,
                        };

                        app.request.post({"data": params}).then(function (err, res) {
                            app.helper.showSuccessNotification({'message': app.vtranslate('JS_SUCCESS')});
                            jQuery('#region_id_original').val(region);
                            app.helper.hideProgress();
                            jQuery('button.region-button').text(clickedItem.text());
                            self.reloadInventoryItemsBlock();
                        });
                    },
                    function (error, err) {
                    }
                );
            }
        });
    },

    registerPriceBookActions: function () {
        const self = this;
        const blockLineItemsPriceBookDiv = jQuery('#block_line_items_pricebook');
        blockLineItemsPriceBookDiv.on('click', 'ul.pricebook li a', function (event) {
            const clickedItem = jQuery(this);
            const priceBook = clickedItem.data('pricebookid');
            const originalPriceBook = jQuery('#pricebookid_original').val();

            if (typeof priceBook == 'undefined') {
                return true;
            }

            event.preventDefault();

            if (originalPriceBook != priceBook) {
                app.helper.showConfirmationBox({'message': app.vtranslate('JS_CONFIRM_PRICEBOOK_CHANGE')}).then(
                    function () {
                        app.helper.showProgress();
                        const params = {
                            module: 'InventoryItem',
                            action: 'SaveItemsBlockDetail',
                            mode: 'savePriceBook',
                            for_record: app.getRecordId(),
                            for_module: app.getModuleName(),
                            pricebookid: priceBook,
                        };

                        app.request.post({"data": params}).then(function (err, res) {
                            app.helper.showSuccessNotification({'message': app.vtranslate('JS_SUCCESS')});
                            jQuery('#pricebookid_original').val(priceBook);
                            app.helper.hideProgress();
                            jQuery('button.pricebook-button').text(clickedItem.text());
                            self.reloadInventoryItemsBlock();
                        });
                    },
                    function (error, err) {
                    }
                );
            }
        });
    },

    getCurrencyId: function () {
        return this.getParentRecordValue('currency_id');
    },

    editItem: function (rowNumber) {
        const self = this;
        const clickedItem = jQuery(this);
        const moduleName = clickedItem.data('modulename');

        if (typeof params === 'undefined') {
            params = {};
        }

        self.showItemPopup({
            'record': jQuery('input[name="lineItemId' + rowNumber + '"]').val(),
            'item_type': moduleName,
            'data': params.data
        }, true);
    },

    duplicateItem: function (rowNumber) {
        const self = this;
        const clickedItem = jQuery(this);
        const moduleName = clickedItem.data('modulename');

        if (typeof params === 'undefined') {
            params = {};
        }

        self.showItemPopup({
            'record': jQuery('input[name="lineItemId' + rowNumber + '"]').val(),
            'item_type': moduleName,
            'data': params.data,
            'duplicate': true
        }, true);
    },

    /**
     * Opens the item popup (add, edit, duplicate) for the items block and for the items widget in the summary.
     *
     * @param {Object} requestParams item_type, record, data, duplicate
     * @param {boolean} recalculate recalculate an existing item after loading
     */
    showItemPopup: function (requestParams, recalculate) {
        const self = this;
        const params = jQuery.extend({
            'module': 'InventoryItem',
            'view': 'PopupItemEdit',
            'source_module': app.getModuleName(),
            'source_record': app.getRecordId(),
        }, requestParams);

        app.helper.showProgress();
        app.request.post({data: params}).then(function (err, data) {
            app.helper.hideProgress();

            if (err) {
                app.helper.showErrorNotification({message: err.message});

                return;
            }

            app.helper.loadPageContentOverlay(data, {show: true, backdrop: 'static', keyboard: false}).then(function (container) {
                let form = jQuery('#InventoryItemPopupForm');
                self.registerItemPopupEditEvents(container);
                jQuery('input.item_text', container).focus();
                const overallDiscount = self.getOverallDiscount();
                jQuery('input.overall_discount', container).val(overallDiscount);
                jQuery('span.display_overall_discount', container).text(overallDiscount);
                app.event.trigger('post.InventoryItemPopup.show', form);
                app.helper.registerLeavePageWithoutSubmit(form);
                app.helper.registerModalDismissWithoutSubmit(form);

                if (recalculate) {
                    self.recalculateItem(container);
                }

                self.updateAutoDiscountBadge(container);
            });
        });
    },

    /**
     * Value of the parent record (currency_id, pricebookid, region_id) from the items block,
     * otherwise from the items widget in the summary.
     *
     * @param {string} name
     * @returns {string|undefined}
     */
    getParentRecordValue: function (name) {
        const blockInput = jQuery('#' + name + '_original');

        if (blockInput.length) {
            return blockInput.val();
        }

        return jQuery('.inventoryItemWidgetAdd').attr('data-' + name);
    },

    /**
     * @returns {string|undefined} overall discount percent of the parent record
     */
    getOverallDiscount: function () {
        const blockInput = jQuery('#overall_discount_percent');

        if (blockInput.length) {
            return blockInput.val();
        }

        return jQuery('.inventoryItemWidgetAdd').attr('data-overall_discount');
    },

    /**
     * "Add" menu in the header of the items widget in the summary; the header is part of the page, so the event is delegated.
     */
    registerWidgetAddButton: function () {
        const self = this;

        jQuery(document).off('click.inventoryItemWidgetAdd').on('click.inventoryItemWidgetAdd', '.inventoryItemWidgetAdd [data-modulename]', function (event) {
            event.preventDefault();
            self.showItemPopup({'item_type': jQuery(this).data('modulename')});
        });
    },

    registerItemPopupEditEvents: function (container) {
        this.setupListeners(container);
        this.registerLineItemAutoComplete(container);
        this.registerLineItemClear(container);
        this.registerLineItemCreate(container);
        this.registerLineItemPopup(container);
        this.registerPriceBookPopUp(container);
        this.loadCkEditor(container);
        this.applyOverallDiscount(container);
    },

    setupListeners: function (container) {
        const self = this;

        container.on('click', '.saveButton', function () {
            let data = {action: 'SaveFromPopup'};

            container.find('input, select, textarea').each(function () {
                const element = jQuery(this);
                const name = element.attr('name');
                if (name) {
                    if (element.is(':checkbox')) {
                        data[name] = element.is(':checked') ? element.val() : '';
                    } else if (element.is('textarea')) {
                        const instance = CKEDITOR.instances[element.attr('id')];

                        if (instance) {
                            data[name] = instance.getData();
                        } else {
                            data[name] = element.val();
                        }
                    } else {
                        data[name] = element.val();
                    }
                }
            });
            let taxElement = jQuery('select.tax', container);
            let selectedOption = taxElement.find('option:selected');
            data.taxid = selectedOption.data('taxid');

            // Edit view: the automatic discount is decided for the account and the date selected in the form
            if (typeof InventoryItem_Discounts_Js !== 'undefined') {
                data = jQuery.extend(InventoryItem_Discounts_Js.getDocumentParams(), data);
            }

            if (data.lineItemType !== 'Text' && (isNaN(data.productid) || data.productid == 0 || data.productid == '')) {
                alert(app.vtranslate('JS_SELECT_RECORD_FOR_INVENTORY_ITEM'));
                jQuery('#item_text', container).focus();

                return false;
            }

            jQuery.ajax({
                url: 'index.php',
                method: 'POST',
                data: data,
                success: function (response) {
                    container.trigger('lineSaved', [response]);
                    const form = jQuery('#InventoryItemPopupForm', container);
                    form.data('submit', "true").attr('data-submit', 'true');
                    container.find('.btn-close').trigger('click');
                    self.reloadInventoryItemsBlock();
                },
                error: function (xhr, status, error) {
                    app.helper.showErrorNotification({message: app.vtranslate('JS_PRODUCT_LINE_SAVE_ERROR', 'InventoryItem')});
                    container.trigger('lineErrorSaving', [error]);
                }
            });
        });

        container.on('click', '.cancelLink', function () {
            container.find('.btn-close').trigger('click');
        });

        /**
         * Recalculate on change
         */
        container.on('change', 'input, select.tax', function () {
            const element = jQuery(this);
            // Don't save on hidden input changes unless specifically needed
            if ((!element.is(':hidden') || element.hasClass('recalculateOnChange')) && !element.hasClass('doNotRecalculateOnChange') && !isNaN(element.val())) {
                self.recalculateItem(container);
            }
        });

        container.on('click', '.editProductDiscount', function () {
            jQuery('#discountSettingsDiv', container).show();
            jQuery('#tax_div', container).hide();
        });

        container.on('change', '.discount_type', function () {
            const discount_type = jQuery('.discount_type', container).val();
            const discountSymbolSpan = jQuery('.discountSymbol', container);

            if (discount_type === 'Percentage') {
                discountSymbolSpan.text('%');
            } else {
                discountSymbolSpan.text(jQuery('#currency_symbol', container).val());
            }

            self.recalculateItem(container);
        });

        container.on('input', 'input.discount', function () {
            self.updateAutoDiscountBadge(container);
        });

        container.on('input change', 'input.quantity', function () {
            self.refreshAutoDiscountForQuantity(container);
        });
    },

    /**
     * The quantity of the popup changed: the automatic discount is asked again for the new quantity (volume discounts)
     * once the user stops typing. Nothing when the popup was rendered without the refresh (module without automatic
     * discounts, locked document, discount not viewable).
     *
     * @param {jQuery} container
     */
    refreshAutoDiscountForQuantity: function (container) {
        const self = this,
            info = jQuery('.autoDiscountInfo', container);

        if ('1' !== String(info.attr('data-refresh')) || typeof InventoryItem_Discounts_Js === 'undefined') {
            return;
        }

        InventoryItem_Discounts_Js.delayQuantityRefresh(container, function () {
            self.loadAutoDiscountForQuantity(container);
        });
    },

    /**
     * GetItemDetails for the product and the quantity of the popup. An automatic item (and a new item without a discount)
     * gets the new automatic discount; a manual item keeps its discount, only the badge shows the new automatic value.
     * Nothing changes when there is no automatic discount for the quantity, the same as the save.
     *
     * @param {jQuery} container
     */
    loadAutoDiscountForQuantity: function (container) {
        const self = this,
            info = jQuery('.autoDiscountInfo', container),
            productId = jQuery('input.productid', container).val(),
            quantity = parseFloat(jQuery('input.quantity', container).val()),
            requestId = (container.data('autoDiscountRequest') || 0) + 1;

        if (!(parseInt(productId, 10) > 0) || !(quantity > 0)) {
            return;
        }

        container.data('autoDiscountRequest', requestId);

        const params = jQuery.extend({
            module: 'InventoryItem',
            action: 'GetItemDetails',
            record: productId,
            quantity: quantity,
            currency_id: self.getCurrencyId(),
            sourceModule: app.getModuleName(),
            source_record: app.getRecordId(),
            pricebookid: self.getParentRecordValue('pricebookid'),
        }, InventoryItem_Discounts_Js.getDocumentParams());

        app.request.post({data: params}).then(function (error, data) {
            const details = !error && data && data[0] ? data[0][productId] : null;

            // An older answer (the quantity changed again) or another product is ignored
            if (!details || requestId !== container.data('autoDiscountRequest') || productId !== jQuery('input.productid', container).val()) {
                return;
            }

            if (!InventoryItem_Discounts_Js.hasAutoDiscount(details.auto_discount)) {
                return;
            }

            const discount = jQuery('.discount', container).val(),
                isNewItem = !jQuery('input[name="record"]', container).val(),
                isAutomatic = InventoryItem_Discounts_Js.isAutomatic(jQuery('.discount_type', container).val(), discount, info.attr('data-auto-discount'))
                    || (isNewItem && !(parseFloat(discount) > 0));

            if (isAutomatic) {
                self.mapAutoDiscount(container, details);
            } else {
                info.attr('data-auto-discount', details.auto_discount);
                jQuery('.autoDiscountBadge', container).attr('title', details.auto_discount_label || '');
            }

            self.updateAutoDiscountBadge(container);
        });
    },

    /**
     * Badge below the discount of the item popup: automatic while the discount is the automatic percentage of the item, manual otherwise.
     *
     * @param {jQuery} container
     */
    updateAutoDiscountBadge: function (container) {
        const info = jQuery('.autoDiscountInfo', container),
            badge = info.find('.autoDiscountBadge'),
            autoDiscount = info.attr('data-auto-discount');

        if (!info.length) {
            return;
        }

        if (autoDiscount === undefined || autoDiscount === '') {
            info.addClass('d-none');

            return;
        }

        const isAutomatic = InventoryItem_Discounts_Js.isAutomatic(jQuery('.discount_type', container).val(), jQuery('.discount', container).val(), autoDiscount),
            percent = InventoryItem_Discounts_Js.formatPercent(autoDiscount);

        badge.toggleClass('bg-primary-subtle text-primary-emphasis', isAutomatic)
            .toggleClass('bg-warning-subtle text-warning-emphasis', !isAutomatic)
            .text(isAutomatic ? app.vtranslate('JS_AUTO_DISCOUNT_AUTOMATIC', percent) : app.vtranslate('JS_AUTO_DISCOUNT_MANUAL', percent));
        info.removeClass('d-none');
    },

    reloadInventoryItemsBlock: function () {
        const self = this;
        const itemTable = jQuery('div.lineItemTableContainer');
        const activeRelatedTab = jQuery('div.related-tabs').find('ul');
        const activeRelatedItem = activeRelatedTab.find('li[data-link-key="LBL_RECORD_DETAILS"]');

        if (!itemTable.length) {
            const itemsWidget = jQuery('.inventoryItemWidgetAdd').closest('[class^="widgetContainer_"]');

            // Summary: reload only the items widget (items and totals) and stay there
            if (itemsWidget.length) {
                Vtiger_Detail_Js.getInstance().loadWidget(itemsWidget);

                return;
            }

            activeRelatedItem.click();
            return;
        }

        const blockElement = itemTable.closest('div[data-blockid]');
        const url = activeRelatedItem.data('url');
        const params = [];
        params.url = url;
        app.helper.showProgress();
        app.request.post(params).then(function(error,response){
            const newBlock = $('<div>').html(response).find('div[data-blockid="' + blockElement.data('blockid') + '"]');

            if (newBlock.length) {
                blockElement.replaceWith(newBlock);
                self.init();
            } else {
                activeRelatedItem.click();
            }

            app.helper.hideProgress();
        });
    },

    registerLineItemAutoComplete: function (container) {
        const self = this;

        if (typeof container == 'undefined') {
            container = this.lineItemsHolder;
        }

        // In the item popup, render the suggestion list inside the modal so it scrolls together with the input
        let modalContent = container.closest('.modal-content');

        if (!modalContent.length) {
            modalContent = container.find('.modal-content');
        }

        container.find('input.autoComplete').autocomplete({
            minLength: 0,
            appendTo: modalContent.length ? modalContent : null,
            source: function (request, response) {
                const params = {
                    'module': 'InventoryItem',
                    'action': 'PopupBasicAjax',
                    'base_record': app.getRecordId(),
                };
                params.search_module = container.find('.lineItemPopup').data('moduleName');
                params.search_value = request.term;

                if (!params.search_module || params.search_module === 'Text') {
                    return false;
                }

                self.searchModuleNames(params).then(function (data) {
                    const responseDataList = [];
                    let serverDataFormat = data;

                    if (serverDataFormat.length <= 0 && !jQuery('#productid', container).val()) {
                        serverDataFormat = [{
                            'label': app.vtranslate('JS_NO_RESULTS_FOUND'),
                            'type': 'no results'
                        }];
                    }

                    for (let id in serverDataFormat) {
                        responseDataList.push(serverDataFormat[id]);
                    }

                    response(responseDataList);
                });
            },
            select: function (event, ui) {
                const selectedItemData = ui.item;

                if (typeof selectedItemData.type != 'undefined' && selectedItemData.type === "no results") {
                    return false;
                }

                let params = jQuery.extend({
                    module: 'InventoryItem',
                    action: 'GetItemDetails',
                    record: selectedItemData.id,
                    // The automatic discount is decided for the quantity written in the popup (volume discounts)
                    quantity: jQuery('input.quantity', container).val(),
                    currency_id: self.getCurrencyId(),
                    sourceModule: app.getModuleName(),
                    source_record: app.getRecordId(),
                    pricebookid: self.getParentRecordValue('pricebookid'),
                }, typeof InventoryItem_Discounts_Js !== 'undefined' ? InventoryItem_Discounts_Js.getDocumentParams() : {});
                app.request.post({data: params}).then(
                    function (error, data) {
                        if (error == null) {
                            self.mapResultsToFields(container, data[0]);
                        }
                    },
                    function (error, err) {

                    }
                );
            }
        }).data("ui-autocomplete")._renderItem = function (ul, item) {
            if (item && item.type === 'no results') {
                return jQuery("<li>")
                    .addClass("ui-state-disabled")
                    .append("<div>" + (item.label || '') + "</div>")
                    .appendTo(ul);
            }

            return jQuery("<li>").append("<div>" + item.label + "</div>").appendTo(ul);
        };

        container.find('input.autoComplete').on('focus', function () {
            if (!jQuery(this).val()) {
                jQuery(this).autocomplete('search', '');
            }
        });
    },

    mapResultsToFields: function (container, responseData) {
        function normalizeText(html) {
            let tmp = document.createElement('div');
            tmp.innerHTML = html;
            let text = tmp.textContent || tmp.innerText || '';

            return text.replace(/\s+/g, ' ').trim();
        }

        const lineItemNameElement = container.find('input.item_text');
        const selectedRegionId = this.getParentRecordValue('region_id');

        for (let id in responseData) {
            let recordData = responseData[id];
            jQuery('input.productid', container).val(id);

            const normalizedDescription = normalizeText(recordData.description);
            const rawTextareaText = jQuery('textarea.description', container).val();
            const normalizedTextarea = normalizeText(rawTextareaText);
            const editorInstance = CKEDITOR.instances[jQuery('textarea.description', container).attr('id')];

            if (editorInstance) {
                const editorContent = editorInstance.getData();
                const normalizedEditorContent = normalizeText(editorContent);

                if (normalizedEditorContent !== normalizedDescription && normalizedEditorContent !== '') {
                    if (confirm(app.vtranslate('JS_REPLACE_DESCRIPTION_FOR_INVENTORY_ITEM')) === true) {
                        jQuery('textarea.description', container).val(recordData.description);
                        editorInstance.setData(recordData.description);
                    }
                } else {
                    jQuery('textarea.description', container).val(recordData.description);
                    editorInstance.setData(recordData.description);
                }
            } else {
                if (normalizedTextarea === normalizedDescription && normalizedTextarea !== '') {
                    if (confirm(app.vtranslate('JS_REPLACE_DESCRIPTION_FOR_INVENTORY_ITEM')) === true) {
                        jQuery('textarea.description', container).val(recordData.description);
                    }
                } else {
                    jQuery('textarea.description', container).val(recordData.description);
                }
            }

            jQuery('input.quantity', container).val(recordData.quantity);
            jQuery('input.unit', container).val(recordData.unit);
            let price = recordData.listprice;

            if (app.getModuleName() === 'PurchaseOrder' && !isNaN(recordData.purchaseCost)) {
                price = recordData.purchaseCost;
            }

            const priceElement = jQuery('input.price', container);

            // Read-only price (profile): locked when the item has a catalogue price, editable for price on request (0)
            if (priceElement.data('priceReadonly')) {
                priceElement.prop('readonly', parseFloat(price) > 0);
            }

            priceElement.val(price).trigger('change');
            jQuery('input.purchase_cost', container).val(recordData.purchaseCost);
            jQuery('div.display_purchase_cost', container).text(recordData.purchaseCost);
            jQuery('input.pricebookid', container).val(recordData.pricebookid);
            let taxElement = jQuery('select.tax', container);
            taxElement.find('option:not(:first)').remove();
            let recordTaxes = recordData.taxes;

            for (let taxid in recordTaxes) {
                let tax = recordTaxes[taxid];
                let percentage = tax.percentage;
                let regions = tax.regions ? JSON.parse(tax.regions) : {};

                for (let regionId in regions) {
                    if (regionId == selectedRegionId) {
                        percentage = regions[regionId];
                    }
                }

                percentage = (percentage * 1).toFixed(app.getNumberOfDecimals());

                let option = jQuery('<option>', {
                    value: percentage,
                    'data-taxid': taxid,
                    text: tax.tax_label + ' (' + percentage + '%)'
                });
                taxElement.append(option);
            }

            taxElement.find('option:eq(1)').prop('selected', true);
            lineItemNameElement.val(recordData.name);
            this.mapAutoDiscount(container, recordData);
            this.recalculateItem(container);
        }
    },

    /**
     * The selected product or service gets its automatic discount (if the matrix of discounts gives one) as a percentage.
     *
     * @param {jQuery} container
     * @param {Object} recordData item details of GetItemDetails
     */
    mapAutoDiscount: function (container, recordData) {
        const autoDiscount = recordData.auto_discount,
            hasAutoDiscount = autoDiscount !== null && autoDiscount !== undefined && autoDiscount !== '';

        jQuery('.autoDiscountInfo', container).attr('data-auto-discount', hasAutoDiscount ? autoDiscount : '');
        jQuery('.autoDiscountBadge', container).attr('title', recordData.auto_discount_label || '');

        if (!hasAutoDiscount) {
            return;
        }

        jQuery('.discount', container).val(autoDiscount);
        // The change updates the select2, the symbol and the calculation of the item
        jQuery('.discount_type', container).val('Percentage').trigger('change');
    },

    recalculateItem: function (container) {
        let quantity = parseFloat(jQuery('.quantity', container).val());
        let price = parseFloat(jQuery('.price', container).val());
        let decimalPlaces = app.getNumberOfDecimals();

        if (isNaN(quantity)) {
            quantity = 0.0;
        }

        if (isNaN(price)) {
            price = 0.0;
        }

        price = (quantity * price).toFixed(decimalPlaces);
        jQuery('.subtotal', container).val(price);
        jQuery('.display_subtotal', container).html(app.convertCurrencyToUserFormat(price));
        jQuery('.subtotal_in_discount_div', container).html(price);
        price = parseFloat(price);

        const discount_type = jQuery('.discount_type', container).val();
        let discount = parseFloat(jQuery('.discount', container).val());
        let discount_amount = 0;

        if (isNaN(discount)) {
            discount = 0;
        }

        if (discount_type === 'Percentage') {
            discount_amount = price * (discount / 100);
        } else if (discount_type === 'Direct') {
            discount_amount = discount;
        } else if (discount_type === 'Discount per Unit') {
            discount_amount = quantity * discount;
        } else {
            jQuery('.discount', container).val(0);
        }

        discount_amount = discount_amount.toFixed(decimalPlaces);
        jQuery('.discount_amount', container).val(discount_amount);
        jQuery('.display_discount_amount', container).html(app.convertCurrencyToUserFormat(discount_amount));
        discount_amount = parseFloat(discount_amount);

        price = (price - discount_amount).toFixed(decimalPlaces);
        jQuery('.price_after_discount', container).val(price);
        jQuery('.display_price_after_discount', container).html(app.convertCurrencyToUserFormat(price));
        price = parseFloat(price);

        const overall_discount = parseFloat(jQuery('.overall_discount', container).val());
        let overall_discount_amount = parseFloat(jQuery('.overall_discount_amount', container).val());

        if (overall_discount && overall_discount > 0) {
            overall_discount_amount = price * (overall_discount / 100);
        }

        if (isNaN(overall_discount_amount)) {
            overall_discount_amount = 0;
        }

        overall_discount_amount = overall_discount_amount.toFixed(decimalPlaces);
        jQuery('.overall_discount_amount', container).val(overall_discount_amount);
        jQuery('.display_overall_discount_amount', container).html(app.convertCurrencyToUserFormat(overall_discount_amount));
        overall_discount_amount = parseFloat(overall_discount_amount);

        price = (price - overall_discount_amount).toFixed(decimalPlaces);
        jQuery('.price_after_overall_discount', container).val(price);
        jQuery('.display_price_after_overall_discount', container).html(app.convertCurrencyToUserFormat(price));
        price = parseFloat(price);

        let purchaseCost = parseFloat(jQuery('.purchase_cost', container).val());
        let margin = 0;
        let margin_amount = 0;

        if (!isNaN(purchaseCost) && price > 0) {
            margin_amount = (price - (purchaseCost * quantity)).toFixed(decimalPlaces);
            margin = ((parseFloat(margin_amount) / price) * 100).toFixed(decimalPlaces);
        }

        jQuery('.margin', container).val(margin);
        jQuery('.display_margin', container).html(app.convertCurrencyToUserFormat(margin));
        jQuery('.margin_amount', container).val(margin_amount);
        jQuery('.display_margin_amount', container).html(app.convertCurrencyToUserFormat(margin_amount));

        let tax = parseFloat(jQuery('.tax', container).val());

        if (!tax) {
            tax = 0;
        }

        let tax_amount = price * (tax / 100);

        if (isNaN(tax_amount)) {
            tax_amount = 0;
        }

        tax_amount = tax_amount.toFixed(decimalPlaces);
        jQuery('.tax_amount', container).val(tax_amount);
        jQuery('.display_tax_amount', container).html(app.convertCurrencyToUserFormat(tax_amount));
        tax_amount = parseFloat(tax_amount);

        price = (price + tax_amount).toFixed(decimalPlaces);
        jQuery('.price_total', container).val(price);
        jQuery('.display_price_total', container).html(app.convertCurrencyToUserFormat(price));
        this.updateAutoDiscountBadge(container);
    },

    registerLineItemClear: function (container) {
        const self = this;

        jQuery('.clearLineItem', container).on('click', function (e) {
            self.clearLineItemDetails(container);
            e.preventDefault();
        });
    },

    clearLineItemDetails: function (container) {
        jQuery('input.form-control', container).val('');
        jQuery('input.allowOnlyNumbers', container).val(0);
        jQuery('input.productid', container).val('');
        let taxElement = jQuery('select.tax', container);
        taxElement.find('option:not(:first)').remove();
        this.recalculateItem(container);
    },

    registerLineItemCreate: function (container) {
        const self = this;

        jQuery('.createLineItem', container).on('click', function (e) {
            self.createLineItemDetails(container);
            e.preventDefault();
        });
    },

    createLineItemDetails: function (container) {
        const thisInstance = this;
        const postQuickCreateSave = function (data) {
            container.find('input[name="item_text"]').val(data._recordLabel);
            container.find('input[name="productid"]').val(data._recordId);

            let params = jQuery.extend({
                module: 'InventoryItem',
                action: 'GetItemDetails',
                record: data._recordId,
                quantity: jQuery('input.quantity', container).val(),
                currency_id: thisInstance.getCurrencyId(),
                sourceModule: app.getModuleName(),
                source_record: app.getRecordId(),
                pricebookid: thisInstance.getParentRecordValue('pricebookid'),
            }, typeof InventoryItem_Discounts_Js !== 'undefined' ? InventoryItem_Discounts_Js.getDocumentParams() : {});
            app.request.post({data: params}).then(
                function (error, data) {
                    if (error == null) {
                        thisInstance.mapResultsToFields(container, data[0]);
                    }

                    jQuery('.saveButton').attr('disabled', false);
                },
                function (error, err) {
                    jQuery('.saveButton').attr('disabled', false);
                }
            );
        };

        const referenceModuleName = jQuery('input[name="item_type"]', container).val();
        const quickCreateNode = jQuery('#quickCreateModules').find('[data-name="' + referenceModuleName + '"]');

        if (quickCreateNode.length <= 0) {
            const notificationOptions = {
                'title': app.vtranslate('JS_NO_CREATE_OR_NOT_QUICK_CREATE_ENABLED')
            };
            app.helper.showAlertNotification(notificationOptions);
        }

        quickCreateNode.trigger('click', [{'callbackFunction': postQuickCreateSave}]);
    },

    registerLineItemPopup: function (container) {
        const self = this;

        jQuery('.lineItemPopup', container).on('click', function (e) {
            const triggerElement = jQuery(e.currentTarget);
            const popupReferenceModule = triggerElement.data('moduleName');
            self.showLineItemPopup({'item_module': popupReferenceModule});
            const postPopupHandler = function (e, data) {
                data = JSON.parse(data);

                if (!jQuery.isArray(data)) {
                    data = [data];
                }

                self.postLineItemSelectionActions(container, data, popupReferenceModule);
            };
            app.event.off('post.LineItemPopupSelection.click');
            app.event.one('post.LineItemPopupSelection.click', postPopupHandler);
        });
    },

    showLineItemPopup: function (callerParams) {
        let params = {
            'module': 'InventoryItem',
            'view': 'ItemsPopup',
            'src_module': this.getModuleName(),
            'src_record': app.getRecordId(),
            'multi_select': false,
            'currency_id': this.getCurrencyId(),
        };
        params = jQuery.extend(params, callerParams);
        const popupInstance = InventoryItem_Popup_Js.getInstance();
        popupInstance.showPopup(params, 'post.LineItemPopupSelection.click');
    },

    postLineItemSelectionActions: function (itemRow, selectedLineItemsData, lineItemSelectedModuleName) {
        for (let index in selectedLineItemsData) {

            if ((index * 1) !== 0) {
                jQuery('#add' + lineItemSelectedModuleName).trigger('click', selectedLineItemsData[index]);
            } else {
                itemRow.find('.lineItemType').val(lineItemSelectedModuleName);
                this.mapResultsToFields(itemRow, selectedLineItemsData[index]);
            }
        }
    },

    registerPriceBookPopUp: function (container) {
        const self = this;

        jQuery('.choosePriceBook', container).on('click', function (e) {
            const productId = jQuery('#productid', container).val();

            let params = {
                'module': 'PriceBooks',
                'currency_id': self.getCurrencyId(),
                'src_record': productId,
                'view': 'Popup',
                'get_url': 'getProductListPriceURL',
                'src_field': 'productid',
                'src_module': 'Products',
                'search_params': '[[["active","e","1"]]]',
            };

            const popupInstance = Vtiger_Popup_Js.getInstance();
            popupInstance.showPopup(params, 'post.LineItemPriceBookSelect.click');

            const postPriceBookPopupHandler = function (e, data) {
                const responseData = JSON.parse(data);

                let listPrice = parseFloat(responseData.price).toFixed(4);
                let priceElement = container.find('.price');
                priceElement.val(listPrice);
                priceElement.trigger('change');
                let pricebookIdElement = container.find('.pricebookid');
                pricebookIdElement.val(responseData.pricebookid);
            };

            app.event.off('post.LineItemPriceBookSelect.click');
            app.event.one('post.LineItemPriceBookSelect.click', postPriceBookPopupHandler);
        });
    },

    loadCkEditor: function (container) {
        const cke = new Vtiger_CkEditor_Js();
        const descriptionElement = container.find('.description');

        if (container.find('.description').length > 0) {
            cke.loadCkEditor(descriptionElement, {
                'height': 100, toolbar: [
                    {name: 'document', items: ['Maximize']},
                    {name: 'styles', items: ['Format', 'FontSize']},
                    {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike']},
                    {name: 'colors', items: ['TextColor', 'RemoveFormat']},
                    {name: 'paragraph', items: ['NumberedList', 'BulletedList']},
                    {name: 'alignment', items: ['JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock']},
                    {name: 'links', items: ['Link']},
                    {name: 'source', items: ['Source']}
                ]
            });
        }
    },

    applyOverallDiscount: function (container) {
        const overallDiscountPercent = this.getOverallDiscount();

        if (isNaN(overallDiscountPercent) || parseFloat(overallDiscountPercent) === 0.0) {
            jQuery('.overall_discount', container).val(0).closest('div.full_row').hide();
        } else {
            jQuery('.overall_discount', container).val(overallDiscountPercent);
        }
    },
});

InventoryItem_InventoryItemDetail_Js_Instance = new InventoryItem_InventoryItemDetail_Js();
