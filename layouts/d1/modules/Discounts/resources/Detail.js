/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var Discounts_Detail_Js */
Vtiger_Detail_Js('Discounts_Detail_Js', {}, {
    /**
     * @param {jQuery} container definition tab
     * @returns {Array} percentages of all rows as the user typed them
     */
    getDefinitionRows: function (container) {
        return container.find('.discountDefinitionRow').map(function () {
            const row = jQuery(this);

            return {
                item_module: row.attr('data-item-module'),
                category: row.attr('data-category'),
                discount: row.find('[data-name="discount"]').val(),
                max_discount: row.find('[data-name="max_discount"]').val(),
            };
        }).get();
    },

    /**
     * @param {jQuery} container definition tab
     * @returns {void}
     */
    saveDefinition: function (container) {
        app.helper.showProgress();
        app.request.post({
            data: {
                module: 'Discounts',
                action: 'DefinitionSave',
                record: container.attr('data-record'),
                rows: this.getDefinitionRows(container),
            }
        }).then(function (error) {
            app.helper.hideProgress();

            if (error) {
                app.helper.showErrorNotification({message: error.message});

                return;
            }

            app.helper.showSuccessNotification({message: app.vtranslate('JS_DEFINITION_SAVED')});
        });
    },

    /**
     * @returns {void}
     */
    registerDefinitionEvents: function () {
        const self = this;

        this.getContainer().on('click', '.discountDefinitionSave', function () {
            self.saveDefinition(jQuery(this).closest('.discountDefinition'));
        });
    },

    registerEvents: function () {
        this._super();
        this.registerDefinitionEvents();
    },
});
