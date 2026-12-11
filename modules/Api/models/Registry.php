<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Operations available through the Api entry point. Every new shared operation the API publishes is added here.
 */
class Api_Registry_Model extends Core_OperationRegistry_Model
{
    protected array $operationClasses = [
        'Api_PingOperation_Model',
        'Api_CatalogOperation_Model',
        'Api_LoginOperation_Model',
        'Api_LogoutOperation_Model',
        'Api_ForgotPasswordOperation_Model',
        'Api_ResetPasswordOperation_Model',
        'Api_PasswordChangeOperation_Model',
        'Api_ModulesListOperation_Model',
        'Api_ModuleDescribeOperation_Model',
        'Api_RecordsListOperation_Model',
        'Api_RecordGetOperation_Model',
        'Api_RecordSaveOperation_Model',
        'Api_ReferenceSearchOperation_Model',
        'Api_RecordsRelatedOperation_Model',
        'Api_RecordHistoryOperation_Model',
        'Api_RecordPdfOperation_Model',
        'Api_FilesDownloadOperation_Model',
        'Api_CommentsListOperation_Model',
        'Api_CommentAddOperation_Model',
        'Api_ProfileGetOperation_Model',
        'Api_ProfileUpdateOperation_Model',
        'Api_InvoicePaymentOperation_Model',
        'Api_PaymentInstructionsOperation_Model',
        'Api_PaymentStartOperation_Model',
        'Api_PaymentStatusOperation_Model',
        'Api_PaymentCardOperation_Model',
        'Api_SubscriptionStartOperation_Model',
        'Api_SubscriptionManageOperation_Model',
        'Api_CompanyGetOperation_Model',
        'Api_DashboardOperation_Model',
    ];
}
