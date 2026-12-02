<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
// the module's new labels only — every other key falls back to the default language (en_us)
$languageStrings = [
    'EMAILMaker' => 'EMAIL Maker',
    'SINGLE_EMAILMaker' => 'EMAIL Maker',
    'LBL_MODULE_NAME' => 'EMAIL Maker',
    'LBL_SENDING_OPTIONS' => 'Параметры отправки',
    'LBL_PDF_TEMPLATES' => 'Шаблоны PDF Maker',
    'LBL_PDF_TEMPLATES_HINT' => 'Отправляются как PDF-вложения с этим письмом: окно отправки выбирает их заранее, а пользователь может удалить их или добавить другие. Предлагаются только активные шаблоны того же модуля.',
    'LBL_SELECT_PDF_TEMPLATES' => 'Выберите шаблоны PDF',
];

$jsLanguageStrings = [];

$languageStrings += [
    'LBL_AUTOMATIC_RECIPIENTS' => 'Автоматические получатели',
    'LBL_RECIPIENT_OWNER' => 'Назначенный пользователь записи',
    'LBL_RECIPIENT_SENDER' => 'Отправитель',
    'LBL_RECIPIENT_SOURCE' => 'Источник получателя',
    'LBL_RECIPIENT_HINT' => 'Получатели определяются отдельно для каждой записи. Пустые или недоступные адреса пропускаются. Копии можно изменить перед отправкой.',
];
