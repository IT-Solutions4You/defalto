/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Payment detail: when the payment is split over several documents, the pencil of the amount opens the full form
 * with the split table, so the user sees the amounts of the documents before saving. This covers the pencils in the
 * header fields, the summary and the Details tab. Whether the payment is split comes from Core_PaymentAllocation_Action
 * (documentCount of the saved payment, also documents the user may not see). Until the answer arrives the pencil
 * keeps the inline edit; the save then keeps the stored split (Core_PaymentSave_Handler).
 */
/** @var Core_PaymentDetail_Js */
jQuery.Class('Core_PaymentDetail_Js', {}, {
    module: '',
    recordId: '',
    isSplit: false,

    /**
     * Starts on the detail of a payment (jQuery.Class calls init from the constructor).
     * @param {string} module
     * @param {string} recordId
     */
    init: function (module, recordId) {
        if (!module || !recordId) {
            return;
        }

        this.module = module;
        this.recordId = recordId;
        this.loadSplit();
        this.registerEvents();
    },

    /**
     * Asks once whether the saved payment has more than one document.
     */
    loadSplit: function () {
        const self = this;

        app.request.post({
            data: {
                module: this.module,
                action: 'PaymentAllocation',
                record: this.recordId
            }
        }).then(function (error, data) {
            self.isSplit = error === null && data && parseInt(data.documentCount) > 1;
        });
    },

    /**
     * @returns {string} URL of the full form of the payment
     */
    getEditUrl: function () {
        return 'index.php?module=' + encodeURIComponent(this.module) + '&view=Edit&record=' + encodeURIComponent(this.recordId);
    },

    /**
     * Catches the click before the inline edit of Vtiger_Detail_Js, which listens on the bubbling phase.
     */
    registerEvents: function () {
        const self = this;

        document.addEventListener('click', function (event) {
            const pencil = event.target instanceof Element ? event.target.closest('.editAction') : null;

            if (!self.isSplit || !pencil) {
                return;
            }

            // .fieldValue in the summary and the Details tab, .headerAjaxEdit in the header fields
            const field = jQuery(pencil).closest('.fieldValue, .headerAjaxEdit');

            if (!field.find('.fieldBasicData[data-name="payment_amount"]').length) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            window.location.href = self.getEditUrl();
        }, true);
    }
});

jQuery(function () {
    const module = app.getModuleName(),
        view = app.view(),
        recordId = jQuery('#recordId').val();

    if (view === 'Detail' && recordId) {
        new Core_PaymentDetail_Js(module, recordId);
    }
});
