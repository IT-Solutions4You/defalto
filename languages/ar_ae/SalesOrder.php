<?php
/*************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *************************************************************************************/

/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'CV_ALL' => 'جميع أوامر البيع',
    //DetailView Actions
    'SalesOrder'         => 'أوامر البيع',
    'SINGLE_SalesOrder'  => 'أوامر البيع',
    'LBL_EXPORT_TO_PDF'  => 'تصدير الى PDF',
    'LBL_SEND_MAIL_PDF'  => 'ارسال بريد الكتروني مع PDF',

    //Basic strings
    'LBL_ADD_RECORD'     => 'اضافة طلب مبيعات',
    'LBL_RECORDS_LIST'   => 'قائمة طلبات المبيعات',

    // Blocks
    'LBL_SO_INFORMATION' => 'تفاصيل طلب المبيعات',

    //Field labels
    'SalesOrder No'      => 'رقم طلب المبيعات',
    'Quote Name'         => 'اسم العرض',
    'Customer No'        => 'رقم الزبون',
    'Requisition No'     => 'رقم الطلب',
    'Tracking Number'    => 'عدد التتبع',
    'Sales Commission'   => 'عمولة المبيعات',
    'Purchase Order'     => 'طلب الشراء',
    'Vendor Terms'       => 'شروط المورد',
    'Pending'            => 'معلق',
    'Enable Recurring'   => 'تمكين التكرار',
    'Frequency'          => 'تردد',
    'Start Period'       => 'بداية الفترة',
    'End Period'         => 'نهاية الفترة',
    'Payment Duration'   => 'مدة الدفع',
    'Invoice Status'     => 'حالة الفاتورة',

    //Added for existing Picklist Entries

    'Sub Total'                                                                  => 'المجموع الفرعي',
    'AutoCreated'                                                                => 'انشاء تلقائي',
    'Sent'                                                                       => 'ارسل',
    'Credit Invoice'                                                             => 'فاتورة دائن',
    'Paid'                                                                       => 'مدفوع',

    //Translation for product not found
    'LBL_THIS'                                                                   => 'هذا',
    'LBL_IS_DELETED_FROM_THE_SYSTEM_PLEASE_REMOVE_OR_REPLACE_THIS_ITEM'          => 'ملغي من النظام ، الرجاء ازالة او استبدال الوحدة',
    'LBL_THIS_LINE_ITEM_IS_DELETED_FROM_THE_SYSTEM_PLEASE_REMOVE_THIS_LINE_ITEM' => 'هذا البند ملغي من النظام ، الرجاء ازالة هذا البند',

    'Create Proforma Invoice'  => 'Create Proforma Invoice',
    'Create Final Invoice'  => 'Create Final Invoice',
    'LBL_CARD_SUBSCRIPTION' => 'اشتراك بالبطاقة',
    'Pay by Card Subscription' => 'الدفع باشتراك بالبطاقة',
    'Subscription Status' => 'حالة الاشتراك',
    'Next Subscription Payment' => 'الدفعة التالية للاشتراك',
    'Awaiting Payment' => 'بانتظار الدفع',
    'Active' => 'نشط',
    'Ending' => 'ينتهي',
    'Past Due' => 'فشل الدفع',
    'Canceled' => 'ملغى',
    'Cancellation Reason' => 'سبب الإلغاء',
    'Cancellation Comment' => 'تعليق الإلغاء',
    'Too Expensive' => 'باهظ الثمن',
    'Missing Features' => 'ميزات مفقودة',
    'Switched Service' => 'الانتقال إلى خدمة أخرى',
    'Unused' => 'لم يعد مستخدمًا',
    'Too Complex' => 'معقد جدًا',
    'Low Quality' => 'جودة منخفضة',
    'Customer Service' => 'خدمة العملاء',
    'Other' => 'أخرى',
    'Payment Failed' => 'فشل الدفع',
    'Payment Disputed' => 'دفعة متنازع عليها',
    'LBL_CANCEL_SUBSCRIPTION_AT_PERIOD_END' => 'إلغاء الاشتراك بالبطاقة في نهاية الفترة',
    'LBL_SUBSCRIPTION_NOT_ACTIVE' => 'لا يوجد اشتراك بالبطاقة نشط لهذا الطلب.',
    'LBL_SUBSCRIPTION_CANCELED_AT_PERIOD_END' => 'ينتهي الاشتراك بالبطاقة في نهاية الفترة المدفوعة.',
    'LBL_CARD_SUBSCRIPTION_LOCKED' => 'لهذا الطلب اشتراك بالبطاقة قيد التشغيل. لا يمكن تغيير التكرار والعملة والبنود إلا بعد انتهاء الاشتراك.',
];

$jsLanguageStrings = [
    'JS_PLEASE_REMOVE_LINE_ITEM_THAT_IS_DELETED' => 'الرجاء ازالة البند الملغي',
    'JS_CANCEL_SUBSCRIPTION_AT_PERIOD_END_CONFIRM' => 'هل تريد إلغاء الاشتراك بالبطاقة في نهاية الفترة المدفوعة؟ لن يتم الخصم من العميل مرة أخرى.',
];