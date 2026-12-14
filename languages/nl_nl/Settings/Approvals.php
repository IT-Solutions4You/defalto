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
    'Approvals' => 'Goedkeuringen',
    'LBL_APPROVALS' => 'Goedkeuringen',
    'LBL_APPROVALS_DESCRIPTION' => 'Goedkeuring van offertes, orders en facturen vóór verzending',
    'LBL_APPROVALS_INTRO' => 'Stel per module in welke documenten goedkeuring nodig hebben, wie ze goedkeurt en wat tot de goedkeuring niet beschikbaar is.',
    'LBL_MODULE' => 'Module',
    'LBL_STATUS' => 'Status',
    'LBL_ACTIVE' => 'Actief',
    'LBL_INACTIVE' => 'Inactief',
    'LBL_EDIT' => 'Bewerken',
    'LBL_SAVE' => 'Opslaan',
    'LBL_CANCEL' => 'Annuleren',
    'LBL_HOW_IT_WORKS' => 'Hoe het werkt',
    'LBL_HOW_IT_WORKS_1' => 'De gebruiker bereidt het document voor; zolang het niet is goedgekeurd, zijn de acties die voor "Niet goedgekeurd" zijn geselecteerd (bijvoorbeeld PDF, e-mail, een order aanmaken) niet beschikbaar.',
    'LBL_HOW_IT_WORKS_2' => 'Wanneer het document naar een status gaat die de goedkeuring start, wordt de controle uitgevoerd. Valt het binnen de regel, dan wordt het document automatisch goedgekeurd.',
    'LBL_HOW_IT_WORKS_3' => 'Anders wordt een goedkeuringsverzoek aangemaakt en ontvangen de goedkeurders een e-mail. Zij keuren het goed of wijzen het af met de knop in de detailweergave van het document.',
    'LBL_HOW_IT_WORKS_4' => 'Een wijziging van regels, prijzen, valuta of partner na de goedkeuring trekt deze in en het document wordt opnieuw gecontroleerd.',
    'LBL_SECTION_BASIC' => 'Basisinstellingen',
    'LBL_RULE_ACTIVE' => 'Goedkeuringen zijn actief voor deze module',
    'LBL_VALID_FROM' => 'Geldt voor records aangemaakt vanaf',
    'LBL_VALID_FROM_INFO' => 'Oudere records worden niet gecontroleerd, zodat al verzonden documenten blijven werken.',
    'LBL_APPROVERS' => 'Goedkeurders',
    'LBL_APPROVERS_INFO' => 'Elk van de geselecteerde gebruikers kan goedkeuren. Beheerders keuren alleen goed als ze geselecteerd zijn.',
    'LBL_NOTIFY' => 'E-mails versturen over verzoeken en beslissingen',
    'LBL_SECTION_STATUS' => 'Statuswaarden',
    'LBL_SECTION_STATUS_INFO' => 'De goedkeuring volgt de status van het record. Een record met een status die goedkeuring vereist en zonder geldige goedkeuring wordt bij het opslaan gecontroleerd.',
    'LBL_STATUS_FIELD' => 'Statusveld',
    'LBL_TRIGGER_VALUES' => 'Status die de goedkeuring start',
    'LBL_TRIGGER_VALUES_INFO' => 'Een record dat in deze status automatisch wordt goedgekeurd, gaat naar de status na goedkeuring.',
    'LBL_REQUIRED_VALUES' => 'Andere statuswaarden die goedkeuring vereisen',
    'LBL_REQUIRED_VALUES_INFO' => 'Bijvoorbeeld "Verzonden", "Geaccepteerd". Dekt kopieën, imports en directe statuswijzigingen. De start-, wacht- en goedkeuringsstatus worden automatisch toegevoegd.',
    'LBL_PENDING_VALUE' => 'Status tijdens wachten',
    'LBL_PENDING_VALUE_INFO' => 'Ingesteld wanneer een verzoek wordt aangemaakt.',
    'LBL_APPROVED_VALUE' => 'Status na goedkeuring',
    'LBL_APPROVED_VALUE_INFO' => 'Ingesteld wanneer het verzoek wordt goedgekeurd.',
    'LBL_REJECTED_VALUE' => 'Status na afwijzing',
    'LBL_REJECTED_VALUE_INFO' => 'Ingesteld wanneer het verzoek wordt afgewezen of ingetrokken; het record gaat terug naar voorbereiding. Verplicht.',
    'LBL_KEEP_STATUS' => 'Status behouden',
    'LBL_SECTION_CHECK' => 'Wanneer goedkeuring nodig is',
    'LBL_CHECK' => 'Controle',
    'LBL_CHECK_INFO' => 'Is er geen goedkeuring nodig, dan wordt het record automatisch goedgekeurd.',
    'LBL_CHECK_ALWAYS' => 'Altijd',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Regelkorting boven de limiet',
    'LBL_ITEM_DISCOUNT_INFO' => 'De korting van een regel wordt vergeleken met de prijslijstprijs van het product; inclusief een verlaagde stukprijs en de totale korting.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'De limiet van een regel is de maximale korting (max. %) van zijn cel in de kortingsmatrix; een uitzondering of actie met een hogere korting verhoogt deze. Een regel zonder maximum en zonder uitzondering wordt niet gecontroleerd, en documenten van modules zonder automatische kortingen worden helemaal niet gecontroleerd.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Limieten instellen in de kortingsmatrix',
    'LBL_ZERO_PRICE_INFO' => 'Producten zonder prijslijstprijs (prijs op aanvraag) worden nooit gecontroleerd.',
    'LBL_SECTION_RESTRICTIONS' => 'Niet beschikbaar in de goedkeuringsfasen',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Aangevinkte acties zijn in de fase voor niemand beschikbaar (ook niet voor beheerders). De beperkingen worden in de detailweergave van het record getoond.',
    'LBL_ACTION' => 'Actie',
    'LBL_ERROR_STATUS_FIELD' => 'Selecteer het statusveld.',
    'LBL_ERROR_REJECTED_VALUE' => 'Selecteer de status na afwijzing; deze mag geen goedkeuring vereisen.',
    'LBL_INITIAL_VALUE' => 'Status van nieuwe records en kopieën',
    'LBL_INITIAL_VALUE_INFO' => 'Een nieuw record en een kopie beginnen in deze status; een andere status wordt bij het aanmaken niet aangeboden of opgeslagen.',
    'LBL_ANY_STATUS' => 'Elke status',
    'LBL_CONVERT_VALUES' => 'Ander document pas maken in status',
    'LBL_CONVERT_VALUES_INFO' => 'Een goedgekeurd record kan alleen in deze statussen worden omgezet naar een ander document (bijv. een order). Leeg = direct na de goedkeuring.',
    'LBL_SYSTEM_VALUES_INFO' => 'De status tijdens het wachten en na goedkeuring worden door het goedkeuringsproces ingesteld; gebruikers kunnen ze niet kiezen. Statussen die goedkeuring vereisen kunnen pas worden ingesteld als het document producten heeft.',
    'LBL_ERROR_INITIAL_VALUE' => 'De status van nieuwe records mag geen goedkeuring vereisen.',
    'LBL_ERROR_APPROVERS' => 'Selecteer ten minste één goedkeurder.',
];

$jsLanguageStrings = [];
