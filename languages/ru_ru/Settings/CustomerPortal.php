<?php
/************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is:  vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 ************************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'CustomerPortal'               => 'Клиентский Портал',
    'LBL_PORTAL_DESCRIPTION'       => 'Настройка Привилегии Portal пользователя',
    'LBL_PRIVILEGES'               => 'Права',
    'LBL_DEFAULT_ASSIGNEE'         => 'По умолчанию Назначена',
    'LBL_PORTAL_URL'               => 'Портал Адрес',
    'LBL_MODULE_NAME'              => 'Параметры',
    'LBL_ENABLE_MODULE'            => 'Включить модуль',
    'LBL_VIEW_ALL_RECORDS'         => 'См. отчеты через организации',
    'LBL_PREVILEGES_MESSAGE'       => 'Этого пользователя \'ы льготы будут применяться на портал пользователя.',
    'LBL_DEFAULT_ASSIGNEE_MESSAGE' => 'Случаи / Билеты будут назначены на выбранный правопреемник по умолчанию пользователя / группы в с портала Customer.',
    'LBL_PORTAL_URL_MESSAGE'       => 'Это URL для Portal, где ваши контакты могут авторизуйтесь, чтобы представить / дорожки билеты, база знаний доступ и сделать больше. Контакты будут отправлены данные для входа, когда доступ Портал включена с контактными данными странице.',
    'LBL_DRAG_AND_DROP_MESSAGE'    => 'Перетаскивание модулей для изменения порядка в Портал клиентов',
    "LBL_CONTACTS_ENABLE_MESSAGE"  => "Контакты будут отправлены данные для входа, когда доступ Portal включен с помощью Контактные данные страницы.",
    "LBL_SUPPORT_NOTIFY_MESSAGE"   => "Поддержка продления контракта предупреждение уведомление на клиентском портале,"
        . " исходя из количества дней вошел.",
    "LBL_ADD_DOCUMENT"             => "Добавить документ",
    "LBL_OPEN_TICKETS"             => "Открытые Билеты",
    "LBL_CREATE_TICKET"            => "Создать билетов",
    "LBL_ADD_SHORTCUT"             => "Добавить ярлык",
    "OpenTicketsByPriority"        => "Открытые билеты по приоритету",
    "TicketsClosureTimeByPriority" => "Билеты время закрытия по приоритету",
    "OpenTicketsBySeverity"        => "Открытые билеты по тяжести",
    "TicketsClosureTimeBySeverity" => "Билеты время закрытия по степени тяжести",
    "Announcement"                 => "Объявление",
    "Activity Stream"              => "Лента активности",
    "Fields and privilege"         => "Поля и привилегия",
    "onlymine"                     => "Показать только%s связаны с нами",
    "all"                          => "Показать %s связан с нами и организация",
    "products_or_services"         => "Показать все %s",
    "faq"                          => "Показать все опубликованные %s",
    "LBL_LAYOUT_HEADER"            => "Портал Меню",
    "LBL_HOME"                     => "Домой",
    "LBL_CONTACT_NOTIFICATION"     => "Связаться со службой поддержки Уведомление",
    "LBL_DAYS_BEFORE"              => "За несколько дней до",
    "LBL_HOME_LAYOUT"              => "Портал Главная Layout",
    "LBL_RELATED_INFORMATION"      => "Сопутствующая информация",
    "LBL_RECORD_VISIBILITY"        => "Записи Видимость",
    "LBL_ADD_FIELDS"               => "Добавить поля",
    "LBL_READ_AND_WRITE"           => "Чтение и запись",
    "LBL_READ_ONLY"                => "Только для чтения",
    "LBL_PORTAL_FIELDS_PRIVILEGES" => "Портал Поля и привилегии",
    "LBL_RECENT"                   => "Последний",
    "LBL_REC_WIDGET"               => "Запись Виджет",
    "LBL_CHARTS"                   => "Диаграммы",
    "LBL_ANNOUNCEMENT"             => "Объявление",
    "LBL_SHORTCUTS"                => "Ярлыки",
    "LBL_SHOW"                     => "Видимый",
    "History"                      => "Обновления",
    "LBL_VISIBILITY"               => "видимость",
    "LBL_RECORD_PERMISSIONS"       => "Запись Разрешения",
    "LBL_CREATE_RECORD"            => "Создать запись",
    "LBL_EDIT_RECORD"              => "Редактировать запись",

    'LBL_CREATE_CASE'            => 'Создать Чехол',
    'LBL_OPEN_CASES'             => 'Открытые Обращения',
    'OpenCasesByPriority'        => 'Открытых дел по приоритету',
    'CasesClosureTimeByPriority' => 'Случаи временного разрешения по приоритету',
    'SINGLE_CustomerPortal' => 'Клиентский портал',
    'LBL_PORTAL_UPLOADS' => 'Файлы, загруженные с портала',
    'LBL_PORTAL_UPLOAD_MAX_SIZE' => 'Максимальный размер файла',
    'LBL_PORTAL_UPLOAD_MAX_SIZE_MESSAGE' => 'Наибольший размер одного файла, который клиент может загрузить на портале, например как вложение к комментарию. Не может превышать лимит CRM в %s МБ.',
    'LBL_PORTAL_UPLOAD_MAX_FILES' => 'Максимум файлов за раз',
    'LBL_PORTAL_UPLOAD_EXTENSIONS' => 'Разрешённые типы файлов',
    'LBL_PORTAL_UPLOAD_EXTENSIONS_MESSAGE' => 'Расширения файлов через запятую, например pdf, jpg, docx. Типы, запрещённые в CRM, не разрешаются никогда.',
    'LBL_PORTAL_USER' => 'Пользователь API портала',
    'LBL_PORTAL_USER_MESSAGE' => 'Все запросы клиентского портала выполняются от имени этого пользователя CRM, поэтому его профиль ограничивает, что портал может видеть и изменять. Это должен быть активный пользователь, не являющийся администратором.',
    'LBL_PORTAL_USER_NOT_SET' => 'Клиентский портал не работает, пока не выбран пользователь API портала. Выберите пользователя или создайте его кнопкой.',
    'LBL_CREATE_PORTAL_USER' => 'Создать или обновить пользователя портала',
    'LBL_PORTAL_PRIVATE_SHARING' => 'Записи этих модулей портала являются частными (Настройки → Совместный доступ): %s. Пользователь портала видит только записи, доступ к которым предоставлен его роли, поэтому добавьте правила общего доступа для роли Customer Portal API.',
    'LBL_PORTAL_PROFILE_SHARED' => 'Профиль «%s» используется и другими пользователями (в том числе неактивными), поэтому он не был обновлён. Измените его в разделе Настройки → Профили или назначьте другим пользователям другой профиль.',
    'LBL_PORTAL_PERMISSION_CONFLICT' => 'Настройки %s не соответствуют настройкам портала: %s.',
    'LBL_PORTAL_USER_INVALID' => 'Выберите активного пользователя, не являющегося администратором.',
    'LBL_PORTAL_USER_NOT_CREATED' => 'Не удалось создать пользователя портала.',
    'LBL_PORTAL_USER_NAME_TAKEN' => 'Имя пользователя %s принадлежит администратору или неактивному пользователю. Переименуйте этого пользователя или выберите другого пользователя портала.',
    'LBL_PORTAL_PROFILE_DESCRIPTION' => 'Права пользователя API клиентского портала: просмотр модулей портала, создание и изменение там, где это разрешает портал, без удаления.',
];
$jsLanguageStrings = [
    'JS_PORTAL_INFO_SAVED'        => 'Настройки Портал для клиентов сохраняются',
    "LBL_ADD_DOCUMENT"            => "Добавить документ",
    "LBL_OPEN_TICKETS"            => "Открытые Билеты",
    "LBL_CREATE_TICKET"           => "Создать билетов",
    "JS_SELECT_SHORTCUT"          => "Выберите ярлык",
    "JS_ADD_FIELD"                => "Добавление полей",
    "JS_SHOW"                     => "Видимый",
    "JS_HIDE"                     => "Скрывать",
    "JS_NUMBERS"                  => "Принимать только целое положительное число с ДО четырьмя цифрами.",
    "JS_MANDATORY_FIELDS_MISSING" => "Поля, которые не могут быть saved.Please выбрать все обязательные поля.",
    'JS_PORTAL_USER_NOT_CREATED' => 'Не удалось создать пользователя портала.',
];