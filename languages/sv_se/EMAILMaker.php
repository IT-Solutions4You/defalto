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
    'LBL_SENDING_OPTIONS' => 'Sändningsalternativ',
    'LBL_PDF_TEMPLATES' => 'PDF Maker-mallar',
    'LBL_PDF_TEMPLATES_HINT' => 'Skickas som PDF-bilagor med detta e-postmeddelande: sändningsfönstret förväljer dem, och användaren kan ta bort dem eller lägga till andra. Endast aktiva mallar för samma modul erbjuds.',
    'LBL_SELECT_PDF_TEMPLATES' => 'Välj PDF-mallar',
];

$jsLanguageStrings = [];

$languageStrings += [
    'LBL_AUTOMATIC_RECIPIENTS' => 'Automatiska mottagare',
    'LBL_RECIPIENT_OWNER' => 'Postens tilldelade användare',
    'LBL_RECIPIENT_SENDER' => 'Avsändare',
    'LBL_RECIPIENT_SOURCE' => 'Mottagarkälla',
    'LBL_RECIPIENT_HINT' => 'Mottagare bestäms för varje post. Tomma eller otillgängliga adresser hoppas över. Du kan ändra kopior före sändning.',
];
