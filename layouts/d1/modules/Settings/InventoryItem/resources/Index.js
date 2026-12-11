/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var Settings_InventoryItem_Index_Js **/
Settings_Vtiger_Index_Js("Settings_InventoryItem_Index_Js", {}, {
    registerEvents: function () {
        this._super();
        this.makeColumnListSortable();
        this.registerModuleChange();
        this.registerConversionsSave();
        this.registerProductBlockSave();
        this.registerConversionMapping();
        this.registerDiscounts();
    },

    makeColumnListSortable: function () {
        const inventoryItemFieldsForm = jQuery('#inventoryItemFields'),
            selectElement = $('#selectedFields'),
            valueElement = $('input[name="columnslist"]', inventoryItemFieldsForm);

        vtUtils.makeSelect2ElementSortable(
            selectElement,
            valueElement,
            function (valueElement) {
                return JSON.parse(valueElement.val());
            },
            function (valueElement, selectedValues) {
                valueElement.val(JSON.stringify(selectedValues));
            }
        );
    },

    registerModuleChange: function () {
        const moduleElement = $('#selectedModule');

        moduleElement.on('change', function () {
            window.location.href = 'index.php?module=InventoryItem&parent=Settings&view=Index&selectedModule=' + moduleElement.val();
        });
    },

    registerConversionMapping: function () {
        const self = this;

        jQuery('#conversionsForm').on('click', '.editConversionMapping', function (e) {
            const params = {
                module: 'InventoryItem',
                parent: 'Settings',
                view: 'ConversionMapping',
                conversion: jQuery(e.currentTarget).data('conversionId')
            };

            app.helper.showProgress();
            app.request.post({data: params}).then(function (error, data) {
                app.helper.hideProgress();

                if (error) {
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.helper.showModal(data, {
                    cb: function (modal) {
                        self.registerConversionMappingEvents(modal);
                    }
                });
            });
        });
    },

    /**
     * Offers only the target fields which are compatible with the source field of the row.
     *
     * @param {jQuery} row
     * @param {Object} compatibleTargets [sourceField => [targetField, ...]]
     */
    filterConversionMappingTargets: function (row, compatibleTargets) {
        const source = jQuery('.conversionMappingSource', row).val(),
            targetSelect = jQuery('.conversionMappingTarget', row);

        targetSelect.find('option[value!=""]').each(function (index, option) {
            const allowed = !source || (compatibleTargets[source] || []).indexOf(option.value) !== -1;

            jQuery(option).prop('disabled', !allowed).toggleClass('d-none', !allowed);
        });

        if (targetSelect.find('option:selected').prop('disabled')) {
            targetSelect.val('').trigger('change');
        }
    },

    /**
     * Shows the select boxes of a mapping row as select2. Target options which are not compatible with the source field are hidden.
     *
     * @param {jQuery} row
     */
    registerConversionMappingSelects: function (row) {
        vtUtils.showSelect2ElementView(jQuery('select', row), {
            width: '100%',
            templateResult: function (option) {
                return option.disabled ? null : option.text;
            }
        });
    },

    registerConversionMappingEvents: function (modal) {
        const self = this,
            form = jQuery('#conversionMappingForm', modal),
            rows = jQuery('.conversionMappingRows', form),
            compatibleTargets = JSON.parse(form.attr('data-compatible-targets') || '{}');

        form.on('click', '.addConversionMappingRow', function () {
            rows.append(jQuery('.conversionMappingRowTemplate', form).html());
            self.registerConversionMappingSelects(rows.children().last());
        });

        form.on('change', '.conversionMappingSource', function (e) {
            self.filterConversionMappingTargets(jQuery(e.currentTarget).closest('tr'), compatibleTargets);
        });

        jQuery('.conversionMappingRow', rows).each(function (index, row) {
            self.filterConversionMappingTargets(jQuery(row), compatibleTargets);
            self.registerConversionMappingSelects(jQuery(row));
        });

        form.on('click', '.removeConversionMappingRow', function (e) {
            jQuery(e.currentTarget).closest('tr').remove();
        });

        form.on('submit', function (e) {
            e.preventDefault();

            const data = {
                module: 'InventoryItem',
                parent: 'Settings',
                action: 'ConversionMappingSave',
                conversion: jQuery('input[name="conversion"]', form).val(),
                rows: []
            };

            jQuery('.conversionMappingRow', rows).each(function (index, row) {
                const target = jQuery('.conversionMappingTarget', row).val();

                if (target) {
                    data.rows.push({target: target, source: jQuery('.conversionMappingSource', row).val()});
                }
            });

            app.helper.showProgress();
            app.request.post({data: data}).then(function (error) {
                app.helper.hideProgress();

                if (error) {
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.helper.hideModal();
                app.helper.showSuccessNotification({message: app.vtranslate('JS_CONVERSIONS_SAVED')});
            });
        });
    },

    registerConversionsSave: function () {
        const form = jQuery('#conversionsForm');

        form.on('submit', function (e) {
            e.preventDefault();
            app.helper.showProgress();
            app.request.post({data: form.serializeFormData()}).then(function (error) {
                app.helper.hideProgress();

                if (error) {
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.helper.showSuccessNotification({message: app.vtranslate('JS_CONVERSIONS_SAVED')});
            });
        });
    },

    /**
     * Collects the Discounts tab in the shape of InventoryItem_Discount_Model::getMatrix(); empty cells are left out.
     *
     * @param {jQuery} form
     * @returns {Object}
     */
    getDiscountMatrix: function (form) {
        const matrix = {
            product_field: jQuery('[name="product_field"]', form).val(),
            service_field: jQuery('[name="service_field"]', form).val(),
            account_field: jQuery('[name="account_field"]', form).val(),
            cells: {},
            skip_rows: {}
        };

        jQuery('.discountMatrixSection', form).each(function (index, sectionElement) {
            const section = jQuery(sectionElement).data('section');

            matrix.cells[section] = {};
            matrix.skip_rows[section] = [];

            jQuery('.discountMatrixRow', sectionElement).each(function (rowIndex, rowElement) {
                const row = jQuery(rowElement).attr('data-row');

                if (jQuery('.discountSkipRow', rowElement).is(':checked')) {
                    matrix.skip_rows[section].push(row);
                }

                jQuery('.discountMatrixCell', rowElement).each(function (cellIndex, cellElement) {
                    const column = jQuery(cellElement).attr('data-column'),
                        auto = jQuery('.discountAuto', cellElement).val().trim(),
                        max = jQuery('.discountMax', cellElement).val().trim();

                    if ('' === auto && '' === max) {
                        return;
                    }

                    matrix.cells[section][row] = matrix.cells[section][row] || {};
                    matrix.cells[section][row][column] = {auto: auto, max: max};
                });
            });
        });

        return matrix;
    },

    /**
     * @param {string} value
     * @returns {number|null} percentage (decimal comma accepted), null for an empty value, NaN when invalid
     */
    getDiscountPercent: function (value) {
        value = value.trim().replace(',', '.');

        if ('' === value) {
            return null;
        }

        if (!/^\d+(\.\d+)?$/.test(value) || parseFloat(value) > 100) {
            return NaN;
        }

        return parseFloat(value);
    },

    /**
     * Marks invalid cells (not a number 0–100, max lower than auto) and returns the first error message.
     * The server validates again in InventoryItem_Discount_Model::saveMatrix().
     *
     * @param {jQuery} form
     * @returns {string}
     */
    validateDiscountMatrix: function (form) {
        const self = this;
        let message = '';

        jQuery('.discountAuto, .discountMax', form).removeClass('is-invalid');
        jQuery('.discountMatrixCell', form).each(function (index, cellElement) {
            const autoElement = jQuery('.discountAuto', cellElement),
                maxElement = jQuery('.discountMax', cellElement),
                auto = self.getDiscountPercent(autoElement.val()),
                max = self.getDiscountPercent(maxElement.val());

            if (Number.isNaN(auto) || Number.isNaN(max)) {
                autoElement.toggleClass('is-invalid', Number.isNaN(auto));
                maxElement.toggleClass('is-invalid', Number.isNaN(max));
                message = message || app.vtranslate('JS_DISCOUNT_INVALID_PERCENT');
            } else if (null !== max && max < (auto || 0)) {
                maxElement.addClass('is-invalid');
                message = message || app.vtranslate('JS_DISCOUNT_MAX_LOWER');
            }
        });

        return message;
    },

    /**
     * A changed field changes the rows or columns, so the matrix is rendered again on the server with the values entered so far.
     *
     * @param {jQuery} form
     */
    reloadDiscountMatrix: function (form) {
        const self = this,
            matrix = self.getDiscountMatrix(form),
            params = {
                module: 'InventoryItem',
                parent: 'Settings',
                view: 'DiscountMatrix',
                product_field: matrix.product_field,
                service_field: matrix.service_field,
                account_field: matrix.account_field,
                matrix: JSON.stringify(matrix)
            };

        app.helper.showProgress();
        app.request.post({data: params}).then(function (error, data) {
            app.helper.hideProgress();

            if (error) {
                app.helper.showErrorNotification({message: error.message});

                return;
            }

            jQuery('.discountMatrixContainer', form).html(data);
        });
    },

    registerDiscounts: function () {
        const self = this,
            form = jQuery('#discountsForm');

        form.on('change', '.discountField', function () {
            self.reloadDiscountMatrix(form);
        });

        form.on('change', '.discountSkipRow', function (e) {
            const row = jQuery(e.currentTarget).closest('.discountMatrixRow'),
                skip = jQuery(e.currentTarget).is(':checked');

            row.toggleClass('text-secondary', skip);
            jQuery('.discountAuto, .discountMax', row).prop('disabled', skip);
        });

        vtUtils.showSelect2ElementView(jQuery('.discountLockedStates', form), {width: '100%'});

        form.on('submit', function (e) {
            e.preventDefault();

            const message = self.validateDiscountMatrix(form),
                modules = [],
                lockedStates = {};

            if (message) {
                app.helper.showErrorNotification({message: message});

                return;
            }

            jQuery('.discountModule:checked', form).each(function (index, element) {
                modules.push(element.value);
            });

            jQuery('.discountLockedStates', form).each(function (index, element) {
                lockedStates[jQuery(element).data('module')] = jQuery(element).val() || [];
            });

            app.helper.showProgress();
            app.request.post({
                data: {
                    module: 'InventoryItem',
                    parent: 'Settings',
                    action: 'DiscountsSave',
                    modules: JSON.stringify(modules),
                    matrix: JSON.stringify(self.getDiscountMatrix(form)),
                    locked_states: JSON.stringify(lockedStates)
                }
            }).then(function (error) {
                app.helper.hideProgress();

                if (error) {
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.helper.showSuccessNotification({message: app.vtranslate('JS_DISCOUNTS_SAVED')});
            });
        });
    },

    registerProductBlockSave: function () {
        const form = jQuery('#productBlockForm');

        form.on('submit', function (e) {
            e.preventDefault();
            app.helper.showProgress();
            app.request.post({data: form.serializeFormData()}).then(function (error) {
                app.helper.hideProgress();

                if (error) {
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.helper.showSuccessNotification({message: app.vtranslate('JS_PRODUCT_BLOCK_SAVED')});
            });
        });
    },
});