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
    'LBL_CONVERSIONS' => 'Преобразования',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Укажите, как копируются позиции при создании документа из другого документа. Действие можно скрыть. В модальном окне пользователь перед созданием может проверить позиции и указанные поля нового документа.',
    'LBL_CONVERSION' => 'Преобразование',
    'LBL_CONVERSION_USE_MODAL' => 'Проверка в модальном окне',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Редактируемые поля позиций',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Поля нового документа',
    'LBL_NO_CONVERSIONS' => 'Нет зарегистрированных преобразований.',
    'LBL_CONVERSION_MAPPING' => 'Сопоставление полей',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Изменить',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Сопоставление полей: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Поля с одинаковым названием копируются автоматически. Добавьте строку, чтобы скопировать другое поле, или выберите «Не копируется», чтобы поле в новом документе осталось пустым.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'В %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Из %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Добавить сопоставление',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Не копируется',
    'LBL_PRODUCT_BLOCK' => 'Блок товаров',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Тип блока товаров',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Стандартный блок товаров',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Позиции добавляются и редактируются в подробном просмотре записи, со всеми полями позиции, скидками, налогами и прайс-листами.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Упрощённый блок товаров',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Позиции добавляются и редактируются в режиме редактирования записи. Отображаются только название позиции, количество, единица, цена и итого, подробный просмотр доступен только для чтения.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'В упрощённом блоке товаров столбцы фиксированы, поэтому поля позиций нельзя изменить, пока он включён. Чтобы изменить их, переключитесь на стандартный блок товаров.',
    'LBL_DISCOUNTS' => 'Скидки',
    'LBL_DISCOUNT_MODULES' => 'Документы с автоматическими скидками',
    'LBL_DISCOUNT_HELP' => 'Проценты задаются в записях модулей «Скидки» и «Исключения скидок», которые назначаются контрагентам. Автоматические скидки предлагаются для новых позиций и изменённых товаров; сохранённые документы меняются только после пересчёта.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Недопустимые настройки скидок.',
    'LBL_DISCOUNT_DOCUMENT' => 'Документ',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Заблокированные статусы',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'У документа нет поля статуса.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'В заблокированном статусе автоматические скидки существующих позиций не пересчитываются: у документа нет кнопки «Пересчитать автоматические скидки», а смена контрагента не предлагает пересчёт. Новые позиции по-прежнему получают автоматическую скидку.',
    'LBL_ROLE_LIMITS' => 'Лимиты по ролям',
    'LBL_ROLE_LIMITS_HELP' => 'Собственный лимит: скидка, которую пользователь роли даёт без утверждения. Утверждает до: скидка, которую пользователь роли утверждает пользователям подчинённых ролей. Запрос уходит ближайшей вышестоящей роли запрашивающего, которая утверждает все позиции сверх лимита и имеет активного пользователя; если такой нет, решают утверждающие правила утверждения. Роль без собственных настроек наследует их от вышестоящей роли.',
    'LBL_ROLE' => 'Роль',
    'LBL_ROLE_OWN_LIMIT' => 'Собственный лимит',
    'LBL_ROLE_APPROVE_LIMIT' => 'Утверждает до',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Настройка',
    'LBL_ROLE_OWN_NONE' => 'Только автоматическая скидка',
    'LBL_ROLE_OWN_MATRIX' => 'Максимальная скидка',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Максимальная скидка +',
    'LBL_ROLE_APPROVE_NO' => 'Не утверждает',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Максимальная скидка +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Без ограничений',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'п. п.',
    'LBL_ROLE_OWN_SETTINGS' => 'Собственная настройка',
    'LBL_ROLE_RESET' => 'Наследовать от вышестоящей роли',
    'LBL_ROLE_INHERITS_FROM' => 'наследует от %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'после сохранения наследует от вышестоящей роли',
    'LBL_ROLE_DEFAULT' => 'по умолчанию (максимальная скидка, не утверждает)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Настройки преобразования сохранены',
    'JS_PRODUCT_BLOCK_SAVED' => 'Настройка блока товаров сохранена',
    'JS_DISCOUNTS_SAVED' => 'Настройки скидок сохранены',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Введите процент от 0 до 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Лимиты по ролям сохранены',
];
