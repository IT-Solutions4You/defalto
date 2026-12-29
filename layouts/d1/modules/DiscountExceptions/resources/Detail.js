/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var DiscountExceptions_Detail_Js */
Vtiger_Detail_Js('DiscountExceptions_Detail_Js', {}, {
    /**
     * @param {jQuery} container definition tab
     * @returns {Array} rows as the user typed them
     */
    getDefinitionRows: function (container) {
        return container.find('.discountExceptionRow').map(function () {
            const row = jQuery(this),
                values = {id: row.attr('data-id'), productid: row.find('[name="productid"]').val()};

            row.find('[data-name]').each(function () {
                values[jQuery(this).attr('data-name')] = jQuery(this).val();
            });

            return values;
        }).get();
    },

    /**
     * Saves the rows and loads the tab again, because new rows get their ids and names from the server.
     *
     * @param {jQuery} container definition tab
     * @returns {void}
     */
    saveDefinition: function (container) {
        const self = this,
            recordId = container.attr('data-record');

        app.helper.showProgress();
        app.request.post({
            data: {
                module: 'DiscountExceptions',
                action: 'DefinitionSave',
                record: recordId,
                rows: this.getDefinitionRows(container),
                deleted_ids: container.data('deletedIds') || [],
            }
        }).then(function (error) {
            app.helper.hideProgress();

            if (error) {
                app.helper.showErrorNotification({message: error.message});

                return;
            }

            app.helper.showSuccessNotification({message: app.vtranslate('JS_DEFINITION_SAVED')});
            self.loadContents('index.php?module=DiscountExceptions&view=Detail&record=' + recordId + '&mode=showDefinition');
        });
    },

    /**
     * @param {jQuery} container definition tab
     * @returns {void}
     */
    addDefinitionRow: function (container) {
        const row = jQuery(container.find('.discountExceptionTemplate').prop('content')).children().clone();

        container.find('.discountExceptionRows').append(row);
        container.find('.discountExceptionEmpty').addClass('hide');
        this.registerDefinitionRows(row);
        row.find('.autoComplete').trigger('focus');
    },

    /**
     * @param {jQuery} row row of the definition tab
     * @returns {void}
     */
    removeDefinitionRow: function (row) {
        const container = row.closest('.discountExceptionDefinition'),
            rowId = parseInt(row.attr('data-id')) || 0;

        if (rowId) {
            container.data('deletedIds', (container.data('deletedIds') || []).concat(rowId));
        }

        row.remove();
        container.find('.discountExceptionEmpty').toggleClass('hide', container.find('.discountExceptionRow').length > 0);
    },

    /**
     * @param {jQuery} rows rows with a reference picker and date fields
     * @returns {void}
     */
    registerDefinitionRows: function (rows) {
        Vtiger_Index_Js.getInstance().registerAutoCompleteFields(rows);
        vtUtils.registerEventForDateFields(rows.find('.dateField'));
    },

    /**
     * Widgets and events of the loaded definition tab; nothing when another tab is loaded.
     *
     * @returns {void}
     */
    registerDefinition: function () {
        const self = this,
            container = this.getContentHolder().find('.discountExceptionDefinition'),
            indexInstance = Vtiger_Index_Js.getInstance();

        if (!container.find('.discountExceptionSave').length) {
            return;
        }

        this.registerDefinitionRows(container.find('.discountExceptionRow'));
        indexInstance.referenceModulePopupRegisterEvent(container);
        indexInstance.registerClearReferenceSelectionEvent(container);

        // The detail view registers the same reference events on its own container
        container.on('click', '.relatedPopup, .clearReferenceSelection', function (e) {
            e.stopPropagation();
        });
        container.on('change', '.discountExceptionModule', function () {
            const row = jQuery(this).closest('.discountExceptionRow');

            row.find('[name="popupReferenceModule"]').val(jQuery(this).val());
            row.find('.clearReferenceSelection').trigger('click');
        });
        container.on('click', '.discountExceptionAdd', function () {
            self.addDefinitionRow(container);
        });
        container.on('click', '.discountExceptionRemove', function () {
            self.removeDefinitionRow(jQuery(this).closest('.discountExceptionRow'));
        });
        container.on('click', '.discountExceptionSave', function () {
            self.saveDefinition(container);
        });
    },

    loadContents: function (url, data) {
        const self = this;

        return this._super(url, data).then(function (response) {
            self.registerDefinition();

            return response;
        });
    },

    registerEvents: function () {
        this._super();
        this.registerDefinition();
    },
});
