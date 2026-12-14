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
    'Approvals' => 'Godkännanden',
    'LBL_APPROVALS' => 'Godkännanden',
    'LBL_APPROVALS_DESCRIPTION' => 'Godkännande av offerter, order och fakturor innan de skickas',
    'LBL_APPROVALS_INTRO' => 'Ange för varje modul vilka dokument som kräver godkännande, vem som godkänner dem och vad som inte är tillgängligt förrän de har godkänts.',
    'LBL_MODULE' => 'Modul',
    'LBL_STATUS' => 'Status',
    'LBL_ACTIVE' => 'Aktiv',
    'LBL_INACTIVE' => 'Inaktiv',
    'LBL_EDIT' => 'Redigera',
    'LBL_SAVE' => 'Spara',
    'LBL_CANCEL' => 'Avbryt',
    'LBL_HOW_IT_WORKS' => 'Så fungerar det',
    'LBL_HOW_IT_WORKS_1' => 'Användaren förbereder dokumentet; tills det är godkänt är de åtgärder som valts för ”Inte godkänd” (till exempel PDF, e-post, skapa en order) inte tillgängliga.',
    'LBL_HOW_IT_WORKS_2' => 'När dokumentet flyttas till en status som startar godkännandet körs kontrollen. Om det håller sig inom regeln godkänns dokumentet automatiskt.',
    'LBL_HOW_IT_WORKS_3' => 'Annars skapas en begäran om godkännande och godkännarna får ett e-postmeddelande. De godkänner eller avvisar den med knappen i dokumentets detaljvy.',
    'LBL_HOW_IT_WORKS_4' => 'En ändring av artiklar, priser, valuta eller partner efter godkännandet upphäver det och dokumentet kontrolleras igen.',
    'LBL_SECTION_BASIC' => 'Grundinställningar',
    'LBL_RULE_ACTIVE' => 'Godkännanden är aktiva för den här modulen',
    'LBL_VALID_FROM' => 'Gäller poster skapade från och med',
    'LBL_VALID_FROM_INFO' => 'Äldre poster kontrolleras inte, så redan skickade dokument fungerar som tidigare.',
    'LBL_APPROVERS' => 'Godkännare',
    'LBL_APPROVERS_INFO' => 'Vilken som helst av de valda användarna kan godkänna. Administratörer godkänner bara om de är valda.',
    'LBL_NOTIFY' => 'Skicka e-post om begäranden och beslut',
    'LBL_SECTION_STATUS' => 'Statusvärden',
    'LBL_SECTION_STATUS_INFO' => 'Godkännandet följer postens status. En post med en status som kräver godkännande och utan giltigt godkännande kontrolleras när den sparas.',
    'LBL_STATUS_FIELD' => 'Statusfält',
    'LBL_TRIGGER_VALUES' => 'Status som startar godkännandet',
    'LBL_TRIGGER_VALUES_INFO' => 'En post som godkänns automatiskt i den här statusen flyttas till statusen efter godkännande.',
    'LBL_REQUIRED_VALUES' => 'Andra statusvärden som kräver godkännande',
    'LBL_REQUIRED_VALUES_INFO' => 'Till exempel ”Skickad”, ”Accepterad”. Omfattar kopior, importer och direkta statusändringar. Start-, vänte- och godkännandestatus läggs till automatiskt.',
    'LBL_PENDING_VALUE' => 'Status under väntan',
    'LBL_PENDING_VALUE_INFO' => 'Sätts när en begäran skapas.',
    'LBL_APPROVED_VALUE' => 'Status efter godkännande',
    'LBL_APPROVED_VALUE_INFO' => 'Sätts när begäran godkänns.',
    'LBL_REJECTED_VALUE' => 'Status efter avvisning',
    'LBL_REJECTED_VALUE_INFO' => 'Sätts när begäran avvisas eller återkallas; posten går tillbaka till förberedelse. Obligatoriskt.',
    'LBL_KEEP_STATUS' => 'Behåll statusen',
    'LBL_SECTION_CHECK' => 'När godkännande krävs',
    'LBL_CHECK' => 'Kontroll',
    'LBL_CHECK_INFO' => 'Om inget godkännande behövs godkänns posten automatiskt.',
    'LBL_CHECK_ALWAYS' => 'Alltid',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Artikelrabatt över gränsen',
    'LBL_ITEM_DISCOUNT_INFO' => 'En artikels rabatt jämförs med produktens prislistepris; den inkluderar ett sänkt styckpris och den totala rabatten.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'En artikels gräns är den maximala rabatten (max. %) i dess cell i rabattmatrisen; ett undantag eller en kampanj med högre rabatt höjer den. En artikel utan maximum och utan undantag kontrolleras inte, och dokument i moduler utan automatiska rabatter kontrolleras inte alls.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Ange gränserna i rabattmatrisen',
    'LBL_ZERO_PRICE_INFO' => 'Produkter utan prislistepris (pris på begäran) kontrolleras aldrig.',
    'LBL_SECTION_RESTRICTIONS' => 'Inte tillgängligt i godkännandets faser',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Markerade åtgärder är inte tillgängliga för någon (inte heller administratörer) i fasen. Begränsningarna visas i postens detaljvy.',
    'LBL_ACTION' => 'Åtgärd',
    'LBL_ERROR_STATUS_FIELD' => 'Välj statusfältet.',
    'LBL_ERROR_REJECTED_VALUE' => 'Välj status efter avvisning; den får inte kräva godkännande.',
    'LBL_INITIAL_VALUE' => 'Status för nya poster och kopior',
    'LBL_INITIAL_VALUE_INFO' => 'En ny post och en kopia börjar i denna status; en annan status erbjuds eller sparas inte när posten skapas.',
    'LBL_ANY_STATUS' => 'Valfri status',
    'LBL_CONVERT_VALUES' => 'Skapa ett annat dokument först i status',
    'LBL_CONVERT_VALUES_INFO' => 'En godkänd post kan konverteras till ett annat dokument (t.ex. en order) endast i dessa statusar. Tomt = direkt efter godkännandet.',
    'LBL_SYSTEM_VALUES_INFO' => 'Status under väntan och status efter godkännande sätts av godkännandeprocessen; användarna kan inte välja dem. Statusar som kräver godkännande kan sättas först när dokumentet har produkter.',
    'LBL_ERROR_INITIAL_VALUE' => 'Status för nya poster får inte kräva godkännande.',
    'LBL_ERROR_APPROVERS' => 'Välj minst en godkännare.',
];

$jsLanguageStrings = [];
