/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var Settings_Approvals_Edit_Js */
Settings_Vtiger_Index_Js('Settings_Approvals_Edit_Js', {}, {
    registerEvents() {
        this._super();
        this.registerSelects();
        this.registerCheckType();
        this.registerReloadFields();
    },

    getForm() {
        return jQuery('#approvalsRuleForm');
    },

    registerSelects() {
        vtUtils.showSelect2ElementView(this.getForm().find('select.select2'));
    },

    registerCheckType() {
        const form = this.getForm();

        form.find('[name="check"]').on('change', function () {
            form.find('.approvalsItemDiscount').toggleClass('d-none', 'ItemDiscount' !== jQuery(this).val());
        });
    },

    /**
     * The value lists depend on the status field and the grid fields: a change posts the form back to the edit view,
     * which renders it with the new fields and keeps the values already entered (nothing is saved).
     */
    registerReloadFields() {
        const form = this.getForm();

        form.find('.approvalsReloadField').on('change', function () {
            form.find('[name="action"]').remove();
            form.append(jQuery('<input type="hidden" name="view" value="Edit"/>'));
            form.append(jQuery('<input type="hidden" name="reload" value="1"/>'));
            form.get(0).submit();
        });
    },
});
