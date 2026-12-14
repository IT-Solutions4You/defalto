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
        this.registerDiscountExceptions();
        this.registerRoleLimits();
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

    /**
     * Tab "Role limits": a changed value gives the role its own settings, the reset button returns it to the settings of
     * its parent role. Only the roles with their own settings are saved; the tab is rendered again after the save.
     */
    registerRoleLimits: function () {
        const self = this,
            form = jQuery('#roleLimitsForm');

        if (!form.length) {
            return;
        }

        form.on('change input', '.roleOwnMode, .roleOwnPlus, .roleApproveMode, .roleApprovePlus', function (e) {
            const row = jQuery(e.currentTarget).closest('.roleLimitRow');

            self.setRoleLimitOwn(row, true);
            jQuery('.roleOwnPlusWrap', row).toggleClass('d-none', 'matrix_plus' !== jQuery('.roleOwnMode', row).val());
            jQuery('.roleApprovePlusWrap', row).toggleClass('d-none', 'matrix_plus' !== jQuery('.roleApproveMode', row).val());
        });

        form.on('click', '.roleLimitReset', function (e) {
            self.setRoleLimitOwn(jQuery(e.currentTarget).closest('.roleLimitRow'), false);
        });

        form.on('submit', function (e) {
            e.preventDefault();

            const limits = {};
            let message = '';

            jQuery('.roleLimitRow[data-own="1"]', form).each(function (index, element) {
                const row = jQuery(element),
                    ownMode = jQuery('.roleOwnMode', row).val(),
                    approveMode = jQuery('.roleApproveMode', row).val(),
                    ownPlus = 'matrix_plus' === ownMode ? self.getDiscountPercent(String(jQuery('.roleOwnPlus', row).val())) : 0,
                    approvePlus = 'matrix_plus' === approveMode ? self.getDiscountPercent(String(jQuery('.roleApprovePlus', row).val())) : 0;

                if (null === ownPlus || null === approvePlus || isNaN(ownPlus) || isNaN(approvePlus)) {
                    message = app.vtranslate('JS_DISCOUNT_INVALID_PERCENT');

                    return false;
                }

                limits[row.attr('data-roleid')] = {own_mode: ownMode, own_plus: ownPlus, approve_mode: approveMode, approve_plus: approvePlus};
            });

            if (message) {
                app.helper.showErrorNotification({message: message});

                return;
            }

            app.helper.showProgress();
            app.request.post({
                data: {
                    module: 'InventoryItem',
                    parent: 'Settings',
                    action: 'RoleLimitsSave',
                    limits: JSON.stringify(limits)
                }
            }).then(function (error) {
                if (error) {
                    app.helper.hideProgress();
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.request.post({data: {module: 'InventoryItem', parent: 'Settings', view: 'RoleLimits'}}).then(function (viewError, data) {
                    app.helper.hideProgress();

                    if (!viewError) {
                        jQuery('.roleLimitsContainer', form).html(data);
                    }

                    app.helper.showSuccessNotification({message: app.vtranslate('JS_ROLE_LIMITS_SAVED')});
                });
            });
        });
    },

    /**
     * @param {jQuery} row .roleLimitRow
     * @param {boolean} isOwn the role has its own settings (false: inherits from its parent role)
     */
    setRoleLimitOwn: function (row, isOwn) {
        row.attr('data-own', isOwn ? '1' : '0');
        row.toggleClass('text-secondary', !isOwn);
        jQuery('.roleOwnMode, .roleApproveMode', row).toggleClass('text-secondary', !isOwn);
        jQuery('.roleLimitOwnLabel, .roleLimitReset', row).toggleClass('d-none', !isOwn);
        jQuery('.roleLimitInheritLabel', row).toggleClass('d-none', isOwn);
    },

    /**
     * Renders the list of the exceptions again with the selected filter.
     *
     * @param {jQuery} container .discountExceptions
     */
    reloadDiscountExceptions: function (container) {
        const params = {
            module: 'InventoryItem',
            parent: 'Settings',
            view: 'DiscountExceptions',
            exception_filter: jQuery('.discountExceptionFilter', container).val()
        };

        app.helper.showProgress();
        app.request.post({data: params}).then(function (error, data) {
            app.helper.hideProgress();

            if (error) {
                app.helper.showErrorNotification({message: error.message});

                return;
            }

            jQuery('.discountExceptionsContainer', container).html(data);
        });
    },

    /**
     * Opens the modal to add (no id, optionally prefilled with scope and scope_value) or edit an exception.
     *
     * @param {jQuery} container .discountExceptions
     * @param {Object} params id or scope + scope_value
     */
    showDiscountExceptionModal: function (container, params) {
        const self = this;

        app.helper.showProgress();
        app.request.post({data: jQuery.extend({module: 'InventoryItem', parent: 'Settings', view: 'DiscountExceptionEdit'}, params)}).then(function (error, data) {
            app.helper.hideProgress();

            if (error) {
                app.helper.showErrorNotification({message: error.message});

                return;
            }

            app.helper.showModal(data, {
                cb: function (modal) {
                    self.registerDiscountExceptionModalEvents(container, modal);
                }
            });
        });
    },

    /**
     * Shows only the inputs of the selected scope, target and item module.
     *
     * @param {jQuery} form
     */
    updateDiscountExceptionForm: function (form) {
        const scope = jQuery('.exceptionScope', form).val(),
            target = jQuery('.exceptionTarget', form).val(),
            itemModule = jQuery('.exceptionModule', form).val();

        jQuery('.exceptionScopeValue', form).each(function (index, element) {
            jQuery(element).toggleClass('d-none', jQuery(element).data('scope') !== scope);
        });

        jQuery('.exceptionTargetModule', form).toggleClass('d-none', 'all' === target);
        jQuery('.exceptionTargetValue', form).each(function (index, element) {
            const valueElement = jQuery(element),
                visible = valueElement.data('target') === target && (!valueElement.data('module') || valueElement.data('module') === itemModule);

            valueElement.toggleClass('d-none', !visible);
        });
    },

    /**
     * @param {jQuery} form
     * @returns {Object} request of the DiscountExceptionSave action
     */
    getDiscountExceptionData: function (form) {
        const scope = jQuery('.exceptionScope', form).val(),
            target = jQuery('.exceptionTarget', form).val(),
            itemModule = jQuery('.exceptionModule', form).val(),
            data = {
                module: 'InventoryItem',
                parent: 'Settings',
                action: 'DiscountExceptionSave',
                id: jQuery('[name="exception_id"]', form).val(),
                scope: scope,
                scope_value: '',
                target: target,
                target_module: 'all' === target ? '' : itemModule,
                target_value: '',
                discount: jQuery('[name="discount"]', form).val(),
                valid_from: jQuery('[name="valid_from"]', form).val(),
                valid_to: jQuery('[name="valid_to"]', form).val(),
                min_quantity: jQuery('[name="min_quantity"]', form).val(),
                note: jQuery('[name="note"]', form).val(),
                active: jQuery('[name="active"]', form).is(':checked') ? 1 : 0
            };

        if ('account' === scope) {
            data.scope_value = jQuery('[name="exception_account"]', form).val();
        } else if ('group' === scope) {
            data.scope_value = jQuery('[name="exception_group"]', form).val() || '';
        }

        if ('item' === target) {
            data.target_value = jQuery('[name="exception_item"]', form).val();
        } else if ('category' === target) {
            data.target_value = jQuery('[name="exception_category_' + itemModule + '"]', form).val() || '';
        }

        return data;
    },

    registerDiscountExceptionModalEvents: function (container, modal) {
        const self = this,
            form = jQuery('#discountExceptionForm', modal),
            itemReference = jQuery('.exceptionTargetValue[data-target="item"]', form);

        self.updateDiscountExceptionForm(form);
        self.registerAutoCompleteFields(form);
        self.referenceModulePopupRegisterEvent(form);
        self.registerClearReferenceSelectionEvent(form);

        form.on('change', '.exceptionScope, .exceptionTarget', function () {
            self.updateDiscountExceptionForm(form);
        });

        form.on('change', '.exceptionModule', function () {
            const referenceModule = jQuery('input[name="popupReferenceModule"]', itemReference);

            // An item of the other module cannot stay selected
            if (referenceModule.val() !== jQuery(this).val()) {
                referenceModule.val(jQuery(this).val());
                jQuery('.clearReferenceSelection', itemReference).trigger('click');
            }

            self.updateDiscountExceptionForm(form);
        });

        form.on('submit', function (e) {
            e.preventDefault();

            app.helper.showProgress();
            app.request.post({data: self.getDiscountExceptionData(form)}).then(function (error) {
                app.helper.hideProgress();

                if (error) {
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.helper.hideModal();
                app.helper.showSuccessNotification({message: app.vtranslate('JS_DISCOUNT_EXCEPTION_SAVED')});
                self.reloadDiscountExceptions(container);
            });
        });
    },

    registerDiscountExceptions: function () {
        const self = this,
            container = jQuery('.discountExceptions');

        if (!container.length) {
            return;
        }

        container.on('change', '.discountExceptionFilter', function () {
            self.reloadDiscountExceptions(container);
        });

        container.on('click', '.addDiscountException', function () {
            self.showDiscountExceptionModal(container, {});
        });

        container.on('click', '.editDiscountException', function (e) {
            self.showDiscountExceptionModal(container, {id: jQuery(e.currentTarget).closest('.discountExceptionRow').data('id')});
        });

        container.on('click', '.toggleDiscountException', function (e) {
            const button = jQuery(e.currentTarget),
                params = {
                    module: 'InventoryItem',
                    parent: 'Settings',
                    action: 'DiscountExceptionActive',
                    id: button.closest('.discountExceptionRow').data('id'),
                    active: button.data('active')
                };

            app.helper.showProgress();
            app.request.post({data: params}).then(function (error) {
                app.helper.hideProgress();

                if (error) {
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.helper.showSuccessNotification({message: app.vtranslate(1 === params.active ? 'JS_DISCOUNT_EXCEPTION_ACTIVATED' : 'JS_DISCOUNT_EXCEPTION_DEACTIVATED')});
                self.reloadDiscountExceptions(container);
            });
        });

        container.on('click', '.deleteDiscountException', function (e) {
            const id = jQuery(e.currentTarget).closest('.discountExceptionRow').data('id');

            app.helper.showConfirmationBox({message: app.vtranslate('JS_DISCOUNT_EXCEPTION_DELETE_CONFIRM')}).then(function () {
                app.helper.showProgress();
                app.request.post({data: {module: 'InventoryItem', parent: 'Settings', action: 'DiscountExceptionDelete', id: id}}).then(function (error) {
                    app.helper.hideProgress();

                    if (error) {
                        app.helper.showErrorNotification({message: error.message});

                        return;
                    }

                    app.helper.showSuccessNotification({message: app.vtranslate('JS_DISCOUNT_EXCEPTION_DELETED')});
                    self.reloadDiscountExceptions(container);
                });
            });
        });

        // index.php?...&tab=discounts&exception_scope=account&exception_account=<id> opens the add modal for the account
        if ('account' === container.data('prefillScope') && container.data('prefillAccount')) {
            self.showDiscountExceptionModal(container, {scope: 'account', scope_value: container.data('prefillAccount')});
        }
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