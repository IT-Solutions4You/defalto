<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'LBL_CONVERSIONS' => 'التحويلات',
    'LBL_CONVERSIONS_DESCRIPTION' => 'حدد كيفية نسخ البنود عند إنشاء مستند من مستند آخر. يمكن إخفاء الإجراء. تتيح النافذة المنبثقة للمستخدم مراجعة البنود والحقول المحددة في المستند الجديد قبل إنشائه.',
    'LBL_CONVERSION' => 'تحويل',
    'LBL_CONVERSION_USE_MODAL' => 'المراجعة في نافذة منبثقة',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'حقول البنود القابلة للتحرير',
    'LBL_CONVERSION_HEADER_FIELDS' => 'حقول المستند الجديد',
    'LBL_NO_CONVERSIONS' => 'لا توجد تحويلات مسجلة.',
    'LBL_CONVERSION_MAPPING' => 'ربط الحقول',
    'LBL_CONVERSION_MAPPING_EDIT' => 'تحرير',
    'LBL_CONVERSION_MAPPING_TITLE' => 'ربط الحقول: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'تُنسخ الحقول ذات الاسم نفسه تلقائيًا. أضف صفًا لنسخ حقل آخر، أو اختر "لا يُنسخ" لترك الحقل فارغًا في المستند الجديد.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'إلى %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'من %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'إضافة ربط',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'لا يُنسخ',
    'LBL_PRODUCT_BLOCK' => 'كتلة المنتجات',
    'LBL_PRODUCT_BLOCK_TYPE' => 'نوع كتلة المنتجات',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'كتلة المنتجات القياسية',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'تتم إضافة العناصر وتعديلها في عرض تفاصيل السجل، مع جميع حقول العنصر والخصومات والضرائب وقوائم الأسعار.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'كتلة المنتجات المبسطة',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'تتم إضافة العناصر وتعديلها في عرض تحرير السجل. يتم عرض اسم العنصر والكمية والوحدة والسعر والإجمالي فقط، وعرض التفاصيل للقراءة فقط.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'تحتوي كتلة المنتجات المبسطة على أعمدة ثابتة، لذلك لا يمكن تغيير حقول العناصر أثناء تفعيلها. انتقل إلى كتلة المنتجات القياسية لتغييرها.',
    'LBL_DISCOUNTS' => 'الخصومات',
    'LBL_DISCOUNT_MODULES' => 'المستندات ذات الخصومات التلقائية',
    'LBL_DISCOUNT_HELP' => 'تُحدد النسب في سجلات وحدتي الخصومات واستثناءات الخصم التي تُسند إلى المنظمات. تُقترح الخصومات التلقائية للبنود الجديدة والمنتجات المتغيرة، ولا تتغير المستندات المحفوظة إلا بعد إعادة الحساب.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'إعدادات الخصم غير صالحة.',
    'LBL_DISCOUNT_DOCUMENT' => 'المستند',
    'LBL_DISCOUNT_LOCKED_STATES' => 'الحالات المقفلة',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'لا يحتوي المستند على حقل حالة.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'في الحالة المقفلة لا تتم إعادة حساب الخصومات التلقائية للبنود الموجودة: لا يحتوي المستند على زر إعادة حساب الخصومات التلقائية ولا يعرض تغيير الحساب إعادة الحساب. تحصل البنود الجديدة على الخصم التلقائي كالمعتاد.',
    'LBL_ROLE_LIMITS' => 'الحدود حسب الدور',
    'LBL_ROLE_LIMITS_HELP' => 'الحد الخاص: الخصم الذي يمنحه مستخدم الدور دون اعتماد. يعتمد حتى: الخصم الذي يعتمده مستخدم الدور لمستخدمي الأدوار الأدنى. يُرسل الطلب إلى أقرب دور أعلى لمقدم الطلب يعتمد جميع البنود التي تتجاوز الحد ولديه مستخدم نشط؛ وإذا لم يوجد، يقرر معتمِدو قاعدة الاعتماد. الدور الذي ليست له إعدادات خاصة يرثها من الدور الأعلى.',
    'LBL_ROLE' => 'الدور',
    'LBL_ROLE_OWN_LIMIT' => 'الحد الخاص',
    'LBL_ROLE_APPROVE_LIMIT' => 'يعتمد حتى',
    'LBL_ROLE_SETTINGS_SOURCE' => 'الإعداد',
    'LBL_ROLE_OWN_NONE' => 'الخصم التلقائي فقط',
    'LBL_ROLE_OWN_MATRIX' => 'الحد الأقصى للخصم',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'الحد الأقصى للخصم +',
    'LBL_ROLE_APPROVE_NO' => 'لا يعتمد',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'الحد الأقصى للخصم +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'دون حد',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'نقطة مئوية',
    'LBL_ROLE_OWN_SETTINGS' => 'إعداد خاص',
    'LBL_ROLE_RESET' => 'الوراثة من الدور الأعلى',
    'LBL_ROLE_INHERITS_FROM' => 'يرث من %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'يرث من الدور الأعلى بعد الحفظ',
    'LBL_ROLE_DEFAULT' => 'افتراضي (الحد الأقصى للخصم، لا يعتمد)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'تم حفظ إعدادات التحويل',
    'JS_PRODUCT_BLOCK_SAVED' => 'تم حفظ إعداد كتلة المنتجات',
    'JS_DISCOUNTS_SAVED' => 'تم حفظ إعدادات الخصم',
    'JS_DISCOUNT_INVALID_PERCENT' => 'أدخل نسبة مئوية بين 0 و 100.',
    'JS_ROLE_LIMITS_SAVED' => 'تم حفظ الحدود حسب الدور',
];
