/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var Discounts_Edit_Js */
Vtiger_Edit_Js('Discounts_Edit_Js', {}, {
    /**
     * The server refuses invalid percentages too; the check here keeps the filled in form.
     *
     * @param {jQuery} form
     * @returns {string} label of the error; '' for valid percentages
     */
    getDefaultPercentagesError: function (form) {
        const discount = String(form.find('[name="default_discount"]').val() || '').trim(),
            maxDiscount = String(form.find('[name="default_max_discount"]').val() || '').trim();

        if ([discount, maxDiscount].some((percent) => '' !== percent && !(Number(percent) >= 0 && Number(percent) <= 100))) {
            return 'JS_INVALID_PERCENT';
        }

        return '' !== maxDiscount && Number(maxDiscount) < Number(discount) ? 'JS_MAXIMUM_LOWER' : '';
    },

    /**
     * @param {jQuery} form
     * @returns {void}
     */
    registerRecordPreSaveEvent: function (form) {
        const self = this;

        app.event.on(Vtiger_Edit_Js.recordPresaveEvent, function (event) {
            const error = self.getDefaultPercentagesError(form);

            if (error) {
                event.preventDefault();
                app.helper.showErrorNotification({message: app.vtranslate(error)});
            }
        });
    },

    registerBasicEvents: function (container) {
        this._super(container);
        this.registerRecordPreSaveEvent(container);
    },
});
