<?php

/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
$languageStrings = [
    'InventoryItem' => 'Inventory Item',
    'SINGLE_InventoryItem' => 'Inventory Item',
    'LBL_GENERAL_SETTING' => 'General Setting',
    'LBL_FIELDS_IN_ITEMS_BLOCK' => 'Fields in Items Block',
    'LBL_SELECT_VISIBLE_FIELDS' => 'Select Visible Fields',
    'LBL_CONVERSIONS' => 'Konvertierungen',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Legen Sie fest, wie Positionen kopiert werden, wenn ein Beleg aus einem anderen Beleg erstellt wird. Die Aktion kann ausgeblendet werden. Im Dialog kann der Benutzer vor dem Erstellen die Positionen und die aufgeführten Felder des neuen Belegs prüfen.',
    'LBL_CONVERSION' => 'Konvertierung',
    'LBL_CONVERSION_USE_MODAL' => 'Prüfung im Dialog',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Bearbeitbare Positionsfelder',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Felder des neuen Belegs',
    'LBL_NO_CONVERSIONS' => 'Es sind keine Konvertierungen registriert.',
    'LBL_CONVERSION_MAPPING' => 'Feldzuordnung',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Bearbeiten',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Feldzuordnung: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Felder mit demselben Namen werden automatisch kopiert. Fügen Sie eine Zeile hinzu, um ein anderes Feld zu kopieren, oder wählen Sie „Nicht kopiert“, damit das Feld im neuen Beleg leer bleibt.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Nach %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Von %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Zuordnung hinzufügen',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Nicht kopiert',
    'LBL_PRODUCT_BLOCK' => 'Produktblock',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Art des Produktblocks',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Standard-Produktblock',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Positionen werden in der Detailansicht des Datensatzes mit allen Positionsfeldern, Rabatten, Steuern und Preislisten hinzugefügt und bearbeitet.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Vereinfachter Produktblock',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Positionen werden in der Bearbeitungsansicht des Datensatzes hinzugefügt und bearbeitet. Angezeigt werden nur Positionsname, Menge, Einheit, Preis und Summe, die Detailansicht ist schreibgeschützt.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Der vereinfachte Produktblock hat feste Spalten, daher können die Felder der Positionen nicht geändert werden, solange er aktiv ist. Wechseln Sie zum Standard-Produktblock, um sie zu ändern.',
    'LBL_DISCOUNTS' => 'Rabatte',
    'LBL_DISCOUNT_FIELDS' => 'Matrixfelder',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Zeilen – Produktfeld',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Zeilen – Dienstleistungsfeld',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Spalten – Organisationsfeld',
    'LBL_DISCOUNT_NO_FIELD' => 'Nicht verwendet',
    'LBL_DISCOUNT_MODULES' => 'Belege mit automatischen Rabatten',
    'LBL_DISCOUNT_MATRIX' => 'Rabattmatrix',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'In jeder Zelle:',
    'LBL_DISCOUNT_AUTO' => 'automatisch %',
    'LBL_DISCOUNT_MAX' => 'max. %',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Position \\ Organisation',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Sonstige / Standard',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Standard',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'Standard',
    'LBL_DISCOUNT_SKIP_ROW' => 'Nicht anwenden',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Kein automatischer Rabatt und keine Limitprüfung für Positionen dieser Zeile',
    'LBL_DISCOUNT_SECTION_OFF' => 'Kein Feld ausgewählt, automatische Rabatte werden für diesen Abschnitt nicht verwendet.',
    'LBL_DISCOUNT_HELP' => 'Zeilen und Spalten sind die Werte der ausgewählten Auswahllisten. Ein Produkt, eine Dienstleistung oder eine Organisation mit leerem Wert oder einem Wert ohne eigene Zeile bzw. Spalte verwendet die Standardzeile bzw. -spalte. Eine leere Zelle bedeutet 0 %. Das Maximum in % wird vorerst nur gespeichert und später von der Rabattfreigabe verwendet. Rabatte werden nur für neue Positionen und geänderte Produkte vorgeschlagen, gespeicherte Belege werden nicht geändert.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Ungültige Rabatteinstellungen.',
    'LBL_DISCOUNT_DOCUMENT' => 'Dokument',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Gesperrte Status',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Das Dokument hat kein Statusfeld.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'In einem gesperrten Status werden die automatischen Rabatte der vorhandenen Artikel nicht neu berechnet: Das Dokument hat keine Schaltfläche „Automatische Rabatte neu berechnen“ und ein Kundenwechsel bietet keine Neuberechnung an. Neue Artikel erhalten weiterhin den automatischen Rabatt.',
];
$jsLanguageStrings = [
    'JS_PRODUCT_BLOCK_SAVED' => 'Einstellung des Produktblocks gespeichert',
    'JS_CONVERSIONS_SAVED' => 'Konvertierungseinstellungen gespeichert',
    'JS_DISCOUNTS_SAVED' => 'Rabatteinstellungen gespeichert',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Geben Sie einen Prozentsatz zwischen 0 und 100 ein.',
    'JS_DISCOUNT_MAX_LOWER' => 'Der maximale Rabatt darf nicht niedriger als der automatische Rabatt sein.',
];