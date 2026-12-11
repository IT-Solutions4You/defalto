/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 * * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** @var SalesOrder_Detail_Js */
Vtiger_Detail_Js("SalesOrder_Detail_Js", {
    /**
     * Cancels the card subscription of the order at the end of the paid period after a confirmation (More menu of the
     * order detail). The detail tab is reloaded afterwards to show the new Subscription Status.
     *
     * @param {string} recordId Sales order id
     */
    cancelSubscription: function (recordId) {
        app.helper.showConfirmationBox({message: app.vtranslate('JS_CANCEL_SUBSCRIPTION_AT_PERIOD_END_CONFIRM'), htmlSupportEnable: false}).then(function () {
            app.helper.showProgress();
            app.request.post({data: {module: 'SalesOrder', action: 'CancelSubscription', record: recordId}}).then(function (error, data) {
                app.helper.hideProgress();

                if (error) {
                    app.helper.showErrorNotification({message: error.message});

                    return;
                }

                app.helper.showSuccessNotification({message: data.message});

                const detailInstance = Vtiger_Detail_Js.getInstance();

                detailInstance.loadSelectedTabContents(detailInstance.getSelectedTab());
            });
        });
    }
}, {});
