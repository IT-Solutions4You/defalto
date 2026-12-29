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

    registerDiscounts: function () {
        const form = jQuery('#discountsForm');

        vtUtils.showSelect2ElementView(jQuery('.discountLockedStates', form), {width: '100%'});

        form.on('submit', function (e) {
            e.preventDefault();

            const modules = [],
                lockedStates = {};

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