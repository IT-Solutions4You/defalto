/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var InventoryItem_InventoryItemEdit_Js */
Vtiger.Class('InventoryItem_InventoryItemEdit_Js', {
    instance: false,
    getInstance() {
        if (!this.instance) {
            this.instance = new InventoryItem_InventoryItemEdit_Js();
        }

        return this.instance;
    }
}, {
    formElement: false,

    mandatoryFieldMapping: {
        'Accounts': {
            'region_id': 'region_id',
            'currency_id': 'currency_id',
            'pricebookid': 'pricebookid',
        },
    },

    addressFieldsMapping: {
        'Contacts': {
            'bill_street': 'mailingstreet',
            'ship_street': 'otherstreet',
            'bill_pobox': 'mailingpobox',
            'ship_pobox': 'otherpobox',
            'bill_city': 'mailingcity',
            'ship_city': 'othercity',
            'bill_state': 'mailingstate',
            'ship_state': 'otherstate',
            'bill_code': 'mailingzip',
            'ship_code': 'otherzip',
            'bill_country_id': 'mailingcountry_id',
            'ship_country_id': 'othercountry_id'
        },

        'Accounts': {
            'bill_street': 'bill_street',
            'ship_street': 'ship_street',
            'bill_pobox': 'bill_pobox',
            'ship_pobox': 'ship_pobox',
            'bill_city': 'bill_city',
            'ship_city': 'ship_city',
            'bill_state': 'bill_state',
            'ship_state': 'ship_state',
            'bill_code': 'bill_code',
            'ship_code': 'ship_code',
            'bill_country_id': 'bill_country_id',
            'ship_country_id': 'ship_country_id',
        },

        'Vendors': {
            'bill_street': 'street',
            'ship_street': 'street',
            'bill_pobox': 'pobox',
            'ship_pobox': 'pobox',
            'bill_city': 'city',
            'ship_city': 'city',
            'bill_state': 'state',
            'ship_state': 'state',
            'bill_code': 'postalcode',
            'ship_code': 'postalcode',
            'bill_country_id': 'country_id',
            'ship_country_id': 'country_id'
        },
    },

    accountsReferenceField: false,
    contactsReferenceField: false,
    simplifiedEdit: null,
    // Number of the last account change, an older confirmation of the discounts is ignored
    discountRequestId: 0,

    init: function () {
        this.initializeVariables();
        this.registerEvents();
        this.registerBasicEvents(this.getForm());
        this.registerSimplifiedEvents();
    },

    registerSimplifiedEvents: function () {
        // The script is loaded only when the simplified product block is used
        if (typeof InventoryItem_SimplifiedEdit_Js === 'undefined') {
            return;
        }

        this.simplifiedEdit = new InventoryItem_SimplifiedEdit_Js();
        this.simplifiedEdit.registerEvents();
    },

    initializeVariables: function () {
        const form = this.getForm();
        this.accountsReferenceField = form.find('[name="account_id"]');
        this.contactsReferenceField = form.find('[name="contact_id"]');
    },

    getForm: function () {
        if (this.formElement === false) {
            this.formElement = jQuery('#EditView');
        }
        return this.formElement;
    },
    setForm: function (form) {
        this.formElement = form;
        return this;
    },

    /**
     * Function which will copy the address details
     */
    copyAddressDetails: function (data, container, addressMap) {
        const self = this;
        const sourceModule = data.source_module;
        let noAddress = true;
        let errorMsg;

        this.getRecordDetails(data).then(
            function (data) {
                const response = data;

                if (typeof addressMap != "undefined") {
                    const result = response.data;

                    for (let key in addressMap) {
                        if (result[addressMap[key]] != "") {
                            noAddress = false;
                            break;
                        }
                    }

                    if (noAddress) {
                        if (sourceModule === "Accounts") {
                            errorMsg = 'JS_SELECTED_ACCOUNT_DOES_NOT_HAVE_AN_ADDRESS';
                        } else if (sourceModule === "Contacts") {
                            errorMsg = 'JS_SELECTED_CONTACT_DOES_NOT_HAVE_AN_ADDRESS';
                        } else if (sourceModule === "Leads") {
                            errorMsg = 'JS_SELECTED_LEAD_DOES_NOT_HAVE_AN_ADDRESS';
                        }

                        app.helper.showErrorNotification({'message': app.vtranslate(errorMsg)});
                    } else {
                        self.mapAddressDetails(addressMap, result, container);
                    }
                } else {
                    self.mapAddressDetails(self.addressFieldsMapping[sourceModule], response.data, container);

                    if (sourceModule === "Accounts") {
                        container.find('.accountAddress').attr('checked', 'checked');
                    } else if (sourceModule === "Contacts") {
                        container.find('.contactAddress').attr('checked', 'checked');
                    }
                }
            },
            function (error, err) {
            });
    },

    /**
     * Function which will copy the address details of the selected record
     */
    mapAddressDetails: function (addressDetails, result, container) {
        for (let key in addressDetails) {
            container.find('[name="' + key + '"]').val(result[addressDetails[key]]);
            container.find('[name="' + key + '"]').trigger('change');
        }
    },

    /**
     * Reference Fields Selection Event Handler
     */
    referenceSelectionEventHandler: function (data, container) {
        const self = this;

        if (data.selectedName) {
            const message = app.vtranslate('OVERWRITE_EXISTING_MSG1') + app.vtranslate('SINGLE_' + data.source_module) + ' (' + data.selectedName + ') ' + app.vtranslate('OVERWRITE_EXISTING_MSG2');
            app.helper.showConfirmationBox({'message': message}).then(
                function (e) {
                    self.copyAddressDetails(data, container);
                },
                function (error, err) {
                }).always(function () {
                    // One question after the other: the discounts are asked about when the address one is closed
                    self.recalculateDiscountsForAccount(data);
                });
            self.copyMandatoryDetails(data, container);
        }
    },

    /**
     * Another account is selected: the automatic discounts of the items depend on it
     *
     * @param {Object} data selected record (record, source_module)
     */
    recalculateDiscountsForAccount: function (data) {
        const self = this,
            recordId = this.getForm().find('[name="record"]').val(),
            requestId = this.discountRequestId + 1;

        if ('Accounts' !== data.source_module || typeof InventoryItem_Discounts_Js === 'undefined') {
            return;
        }

        // Only the last selected account counts: the previous decision is withdrawn until the new one is confirmed
        this.discountRequestId = requestId;
        this.setRecalculateDiscounts(false);

        if (this.simplifiedEdit) {
            this.simplifiedEdit.revertRecalculatedDiscounts();
            // Items not saved yet (simplified block) get the automatic discount of the new account
            this.simplifiedEdit.reloadAutoDiscounts();
        }

        // Saved items of a saved document: after the confirmation the rows show the new discounts, they are saved with the document
        InventoryItem_Discounts_Js.recalculateAfterAccountChange(recordId, data.record, {saveOnConfirm: false, status: this.getSelectedStatus()}).then(function (preview) {
            if (requestId !== self.discountRequestId) {
                return;
            }

            self.setRecalculateDiscounts(true);

            if (self.simplifiedEdit) {
                self.simplifiedEdit.applyRecalculatedDiscounts(preview.items, preview.manual_items);
            }
        });
    },

    /**
     * Button Recalculate automatic discounts of a saved document: preview for the account and the status selected in the
     * form, after the confirmation the rows show the new discounts and they are saved with the document
     */
    recalculateDiscountsManually: function () {
        const self = this,
            recordId = this.getForm().find('[name="record"]').val(),
            requestId = this.discountRequestId + 1;

        if (typeof InventoryItem_Discounts_Js === 'undefined') {
            return;
        }

        this.discountRequestId = requestId;

        InventoryItem_Discounts_Js.recalculateDiscounts(recordId, this.accountsReferenceField.val() || '', {saveOnConfirm: false, status: this.getSelectedStatus(), manual: true}).then(function (preview) {
            if (requestId !== self.discountRequestId) {
                return;
            }

            self.setRecalculateDiscounts(true);

            if (self.simplifiedEdit) {
                // The rows of an earlier confirmation get their values back first, the new preview is based on the saved items
                self.simplifiedEdit.revertRecalculatedDiscounts();
                self.simplifiedEdit.applyRecalculatedDiscounts(preview.items, preview.manual_items);
            }
        });
    },

    /**
     * @returns {jQuery} hidden element with the status field of the document and its locked states (data attributes)
     */
    getAutoDiscountsConfig: function () {
        return this.getForm().find('.autoDiscountsConfig').first();
    },

    /**
     * @returns {jQuery} status field of the document in the form (empty when the module has none)
     */
    getStatusElement: function () {
        const fieldName = this.getAutoDiscountsConfig().attr('data-status-field');

        return fieldName ? this.getForm().find('[name="' + fieldName + '"]') : jQuery();
    },

    /**
     * @returns {string|undefined} status selected in the form; undefined when the document has no status field
     */
    getSelectedStatus: function () {
        const element = this.getStatusElement();

        return element.length ? (element.val() || '') : undefined;
    },

    /**
     * @returns {boolean} the status selected in the form is a locked state of the automatic discounts
     */
    isSelectedStatusLocked: function () {
        const lockedStates = this.getAutoDiscountsConfig().data('lockedStates'),
            status = this.getSelectedStatus();

        return Array.isArray(lockedStates) && undefined !== status && -1 !== lockedStates.indexOf(status);
    },

    /**
     * The button is shown for a saved document whose selected status is not locked; it is rendered only when the user
     * may recalculate the discounts (enabled module, discounts in use, editable items)
     */
    registerRecalculateDiscountsButton: function () {
        const self = this,
            form = this.getForm(),
            updateButton = function () {
                form.find('.recalculateAutoDiscounts').toggleClass('d-none', self.isSelectedStatusLocked());
            };

        if (!form.find('.recalculateAutoDiscounts').length) {
            return;
        }

        form.on('click', '.recalculateAutoDiscounts', function () {
            self.recalculateDiscountsManually();
        });

        this.getStatusElement().on('change', updateButton);
        updateButton();
    },

    /**
     * Hidden input of the form: the automatic discounts are recalculated for the selected account when the document is saved
     *
     * @param {boolean} recalculate
     */
    setRecalculateDiscounts: function (recalculate) {
        const form = this.getForm(),
            name = 'recalculate_auto_discounts';
        let input = form.find('input[name="' + name + '"]');

        if (!recalculate) {
            input.remove();

            return;
        }

        if (!input.length) {
            input = jQuery('<input type="hidden">').attr('name', name).appendTo(form);
        }

        input.val('1');
    },

    registerReferenceSelectionEvent: function (container) {
        const self = this;

        this.accountsReferenceField.on(Vtiger_Edit_Js.referenceSelectionEvent, function (e, data) {
            self.referenceSelectionEventHandler(data, container);
        });
    },

    /**
     * Function which will give you all details of the selected record
     * @params - an Array of values like {'record' : recordId, 'source_module' : searchModule, 'selectedName' : selectedRecordName}
     */
    getRecordDetails: function (params) {
        const aDeferred = jQuery.Deferred();
        const url = "index.php?module=" + app.getModuleName() + "&action=GetData&record=" + params.record + "&source_module=" + params.source_module;
        app.request.get({'url': url}).then(
            function (error, data) {
                if (error == null) {
                    aDeferred.resolve(data);
                //} else {
                    //aDeferred.reject(data.message);
                }
            },
            function (error) {
                aDeferred.reject();
            }
        );

        return aDeferred.promise();
    },

    copyMandatoryDetails: function (data, container) {
        const self = this;
        const sourceModule = data.source_module;

        this.getRecordDetails(data).then(
            function (response) {
                self.mapAddressDetails(self.mandatoryFieldMapping[sourceModule], response.data, container);
            },
            function (error, err) {
            }
        );
    },

    registerBasicEvents: function (container) {
        this.registerReferenceSelectionEvent(container);
        this.registerRecalculateDiscountsButton();
    },

});

let inventoryItemEdit_Instance;
document.addEventListener('DOMContentLoaded', function () {
    inventoryItemEdit_Instance = new InventoryItem_InventoryItemEdit_Js();
});