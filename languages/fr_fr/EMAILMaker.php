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
    'LBL_SENDING_OPTIONS' => 'Options d\'envoi',
    'LBL_PDF_TEMPLATES' => 'Modèles PDF Maker',
    'LBL_PDF_TEMPLATES_HINT' => 'Envoyés en pièces jointes PDF avec cet e-mail : la fenêtre d\'envoi les présélectionne, et l\'utilisateur peut les retirer ou en ajouter d\'autres. Seuls les modèles actifs du même module sont proposés.',
    'LBL_SELECT_PDF_TEMPLATES' => 'Sélectionner les modèles PDF',
];

$jsLanguageStrings = [];

$languageStrings += [
    'LBL_AUTOMATIC_RECIPIENTS' => 'Destinataires automatiques',
    'LBL_RECIPIENT_OWNER' => 'Utilisateur affecté à la fiche',
    'LBL_RECIPIENT_SENDER' => 'Expéditeur',
    'LBL_RECIPIENT_SOURCE' => 'Source du destinataire',
    'LBL_RECIPIENT_HINT' => 'Les destinataires sont déterminés pour chaque fiche. Les adresses vides ou indisponibles sont ignorées. Vous pouvez modifier les copies avant l’envoi.',
];
