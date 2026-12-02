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
    'LBL_SENDING_OPTIONS' => 'Sending options',
    'LBL_PDF_TEMPLATES' => 'PDF Maker templates',
    'LBL_PDF_TEMPLATES_HINT' => 'Sent as PDF attachments with this e-mail: the send window preselects them, and the user can remove them or add others. Only active templates of the same module are offered.',
    'LBL_SELECT_PDF_TEMPLATES' => 'Select PDF templates',
];

$jsLanguageStrings = [];

$languageStrings += [
    'LBL_AUTOMATIC_RECIPIENTS' => 'Automatic recipients',
    'LBL_RECIPIENT_OWNER' => 'Record owner',
    'LBL_RECIPIENT_SENDER' => 'Sender',
    'LBL_RECIPIENT_SOURCE' => 'Recipient source',
    'LBL_RECIPIENT_HINT' => 'Recipients are resolved for each record. Empty or unavailable addresses are skipped. You can change copies before sending.',
];
