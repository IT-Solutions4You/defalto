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
    'Approvals' => 'Freigaben',
    'LBL_APPROVALS' => 'Freigaben',
    'LBL_APPROVALS_DESCRIPTION' => 'Freigabe von Angeboten, Aufträgen und Rechnungen vor dem Versand',
    'LBL_APPROVALS_INTRO' => 'Legen Sie für jedes Modul fest, welche Belege eine Freigabe benötigen, wer sie freigibt und was bis zur Freigabe nicht verfügbar ist.',
    'LBL_MODULE' => 'Modul',
    'LBL_STATUS' => 'Status',
    'LBL_ACTIVE' => 'Aktiv',
    'LBL_INACTIVE' => 'Inaktiv',
    'LBL_EDIT' => 'Bearbeiten',
    'LBL_SAVE' => 'Speichern',
    'LBL_CANCEL' => 'Abbrechen',
    'LBL_HOW_IT_WORKS' => 'So funktioniert es',
    'LBL_HOW_IT_WORKS_1' => 'Der Benutzer bereitet den Beleg vor; solange er nicht freigegeben ist, sind die für „Nicht freigegeben“ ausgewählten Aktionen (z. B. PDF, E-Mail, Auftrag erstellen) nicht verfügbar.',
    'LBL_HOW_IT_WORKS_2' => 'Wechselt der Beleg in einen Status, der die Freigabe startet, wird die Prüfung ausgeführt. Liegt er innerhalb der Regel, wird er automatisch freigegeben.',
    'LBL_HOW_IT_WORKS_3' => 'Andernfalls wird eine Freigabeanfrage erstellt und die Freigeber erhalten eine E-Mail. Sie geben sie frei oder lehnen sie ab – per Schaltfläche in der Detailansicht des Belegs.',
    'LBL_HOW_IT_WORKS_4' => 'Eine Änderung von Positionen, Preisen, Währung oder Partner nach der Freigabe hebt diese auf, und der Beleg wird erneut geprüft.',
    'LBL_SECTION_BASIC' => 'Grundeinstellungen',
    'LBL_RULE_ACTIVE' => 'Freigaben sind für dieses Modul aktiv',
    'LBL_VALID_FROM' => 'Gilt für Datensätze, erstellt ab',
    'LBL_VALID_FROM_INFO' => 'Ältere Datensätze werden nicht geprüft, bereits versendete Belege funktionieren also wie bisher.',
    'LBL_APPROVERS' => 'Freigeber',
    'LBL_APPROVERS_INFO' => 'Jeder der ausgewählten Benutzer kann freigeben. Administratoren geben nur frei, wenn sie ausgewählt sind.',
    'LBL_NOTIFY' => 'E-Mails zu Anfragen und Entscheidungen senden',
    'LBL_SECTION_STATUS' => 'Statuswerte',
    'LBL_SECTION_STATUS_INFO' => 'Die Freigabe richtet sich nach dem Status des Datensatzes. Ein Datensatz in einem freigabepflichtigen Status ohne gültige Freigabe wird beim Speichern geprüft.',
    'LBL_STATUS_FIELD' => 'Statusfeld',
    'LBL_TRIGGER_VALUES' => 'Status, der die Freigabe startet',
    'LBL_TRIGGER_VALUES_INFO' => 'Ein in diesem Status automatisch freigegebener Datensatz wechselt in den Status nach Freigabe.',
    'LBL_REQUIRED_VALUES' => 'Weitere Statuswerte, die eine Freigabe erfordern',
    'LBL_REQUIRED_VALUES_INFO' => 'Z. B. „Versendet“, „Angenommen“. Deckt Kopien, Importe und direkte Statusänderungen ab. Start-, Warte- und Freigabestatus werden automatisch hinzugefügt.',
    'LBL_PENDING_VALUE' => 'Status während der Wartezeit',
    'LBL_PENDING_VALUE_INFO' => 'Wird beim Erstellen einer Anfrage gesetzt.',
    'LBL_APPROVED_VALUE' => 'Status nach Freigabe',
    'LBL_APPROVED_VALUE_INFO' => 'Wird gesetzt, wenn die Anfrage freigegeben wird.',
    'LBL_REJECTED_VALUE' => 'Status nach Ablehnung',
    'LBL_REJECTED_VALUE_INFO' => 'Wird gesetzt, wenn die Anfrage abgelehnt oder zurückgezogen wird; der Datensatz geht zurück in die Vorbereitung. Pflichtfeld.',
    'LBL_KEEP_STATUS' => 'Status beibehalten',
    'LBL_SECTION_CHECK' => 'Wann eine Freigabe nötig ist',
    'LBL_CHECK' => 'Prüfung',
    'LBL_CHECK_INFO' => 'Ist keine Freigabe nötig, wird der Datensatz automatisch freigegeben.',
    'LBL_CHECK_ALWAYS' => 'Immer',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Positionsrabatt über dem Limit',
    'LBL_ITEM_DISCOUNT_INFO' => 'Der Rabatt einer Position wird mit dem Listenpreis des Produkts verglichen; er umfasst einen reduzierten Stückpreis und den Gesamtrabatt.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'Das Limit einer Position ist der maximale Rabatt (max. %) ihrer Zelle in der Rabattmatrix; eine Ausnahme oder Aktion mit höherem Rabatt erhöht es. Eine Position ohne Maximum und ohne Ausnahme wird nicht geprüft, und Belege von Modulen ohne automatische Rabatte werden gar nicht geprüft.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Limits in der Rabattmatrix festlegen',
    'LBL_ZERO_PRICE_INFO' => 'Produkte ohne Listenpreis (Preis auf Anfrage) werden nie geprüft.',
    'LBL_SECTION_RESTRICTIONS' => 'Nicht verfügbar in den Freigabephasen',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Markierte Aktionen sind in der jeweiligen Phase für niemanden verfügbar (auch nicht für Administratoren). Die Einschränkungen werden in der Detailansicht des Datensatzes angezeigt.',
    'LBL_ACTION' => 'Aktion',
    'LBL_ERROR_STATUS_FIELD' => 'Wählen Sie das Statusfeld aus.',
    'LBL_ERROR_REJECTED_VALUE' => 'Wählen Sie den Status nach Ablehnung aus; er darf keine Freigabe erfordern.',
    'LBL_INITIAL_VALUE' => 'Status neuer Datensätze und Kopien',
    'LBL_INITIAL_VALUE_INFO' => 'Ein neuer Datensatz und eine Kopie beginnen in diesem Status; ein anderer Status wird beim Anlegen weder angeboten noch gespeichert.',
    'LBL_ANY_STATUS' => 'Beliebiger Status',
    'LBL_CONVERT_VALUES' => 'Weiteren Beleg erst im Status erstellen',
    'LBL_CONVERT_VALUES_INFO' => 'Ein freigegebener Datensatz kann nur in diesen Status in einen anderen Beleg (z. B. Auftrag) umgewandelt werden. Leer = sofort nach der Freigabe.',
    'LBL_SYSTEM_VALUES_INFO' => 'Den Status beim Warten und nach der Freigabe setzt die Freigabe; Benutzer können ihn nicht manuell wählen. Status, die eine Freigabe erfordern, sind erst möglich, wenn der Beleg Produkte hat.',
    'LBL_ERROR_INITIAL_VALUE' => 'Der Status neuer Datensätze darf keine Freigabe erfordern.',
    'LBL_ERROR_APPROVERS' => 'Wählen Sie mindestens einen Freigeber aus.',
];

$jsLanguageStrings = [];
