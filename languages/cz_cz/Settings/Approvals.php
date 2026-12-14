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
    'Approvals' => 'Schvalování',
    'LBL_APPROVALS' => 'Schvalování',
    'LBL_APPROVALS_DESCRIPTION' => 'Schvalování nabídek, objednávek a faktur před odesláním',
    'LBL_APPROVALS_INTRO' => 'Pro každý modul nastavte, které doklady vyžadují schválení, kdo je schvaluje a co není dostupné do schválení.',
    'LBL_MODULE' => 'Modul',
    'LBL_STATUS' => 'Stav',
    'LBL_ACTIVE' => 'Aktivní',
    'LBL_INACTIVE' => 'Neaktivní',
    'LBL_EDIT' => 'Upravit',
    'LBL_SAVE' => 'Uložit',
    'LBL_CANCEL' => 'Zrušit',
    'LBL_HOW_IT_WORKS' => 'Jak to funguje',
    'LBL_HOW_IT_WORKS_1' => 'Uživatel připravuje doklad; dokud není schválen, akce vybrané pro fázi „Neschválená“ (např. PDF, e-mail, vytvoření objednávky) nejsou dostupné.',
    'LBL_HOW_IT_WORKS_2' => 'Když doklad přejde do stavu, který spouští schvalování, spustí se kontrola. Pokud splňuje pravidlo, schválí se automaticky.',
    'LBL_HOW_IT_WORKS_3' => 'Jinak vznikne žádost o schválení a schvalovatelé dostanou e-mail. Schválí ji nebo zamítnou tlačítkem v detailu dokladu.',
    'LBL_HOW_IT_WORKS_4' => 'Změna položek, cen, měny nebo partnera po schválení schválení zruší a doklad se zkontroluje znovu.',
    'LBL_SECTION_BASIC' => 'Základní nastavení',
    'LBL_RULE_ACTIVE' => 'Schvalování je pro tento modul zapnuté',
    'LBL_VALID_FROM' => 'Platí pro záznamy vytvořené od',
    'LBL_VALID_FROM_INFO' => 'Starší záznamy se nekontrolují, takže již odeslané doklady fungují jako dosud.',
    'LBL_APPROVERS' => 'Schvalovatelé',
    'LBL_APPROVERS_INFO' => 'Schválit může kterýkoli z vybraných uživatelů. Administrátor schvaluje, jen pokud je mezi vybranými.',
    'LBL_NOTIFY' => 'Posílat e-maily o žádostech a rozhodnutích',
    'LBL_SECTION_STATUS' => 'Stavy',
    'LBL_SECTION_STATUS_INFO' => 'Schvalování se řídí stavem záznamu. Záznam ve stavu, který vyžaduje schválení, a bez platného schválení se při uložení zkontroluje.',
    'LBL_STATUS_FIELD' => 'Pole stavu',
    'LBL_TRIGGER_VALUES' => 'Stav, který spouští schvalování',
    'LBL_TRIGGER_VALUES_INFO' => 'Záznam schválený automaticky v tomto stavu přejde do stavu po schválení.',
    'LBL_REQUIRED_VALUES' => 'Další stavy, které vyžadují schválení',
    'LBL_REQUIRED_VALUES_INFO' => 'Např. „Odeslaná“, „Přijatá“. Pokryje kopie, import a přímou změnu stavu. Spouštěcí stav, stav při čekání a stav po schválení se přidají automaticky.',
    'LBL_PENDING_VALUE' => 'Stav při čekání',
    'LBL_PENDING_VALUE_INFO' => 'Nastaví se při vytvoření žádosti.',
    'LBL_APPROVED_VALUE' => 'Stav po schválení',
    'LBL_APPROVED_VALUE_INFO' => 'Nastaví se po schválení žádosti.',
    'LBL_REJECTED_VALUE' => 'Stav po zamítnutí',
    'LBL_REJECTED_VALUE_INFO' => 'Nastaví se po zamítnutí nebo stažení žádosti; záznam se vrátí do přípravy. Povinné.',
    'LBL_KEEP_STATUS' => 'Ponechat stav',
    'LBL_SECTION_CHECK' => 'Kdy je potřeba schválení',
    'LBL_CHECK' => 'Kontrola',
    'LBL_CHECK_INFO' => 'Pokud schválení není potřeba, záznam se schválí automaticky.',
    'LBL_CHECK_ALWAYS' => 'Vždy',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Sleva položky nad limit',
    'LBL_ITEM_DISCOUNT_INFO' => 'Sleva položky se porovnává s ceníkovou cenou produktu; zahrnuje sníženou jednotkovou cenu i celkovou slevu.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'Limit položky je maximální sleva (max. %) její buňky v matici slev; výjimka nebo akce s vyšší slevou ho zvyšuje. Položka bez maxima a bez výjimky se nekontroluje a doklady modulů bez automatických slev se nekontrolují vůbec.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Nastavit limity v matici slev',
    'LBL_ZERO_PRICE_INFO' => 'Produkty bez ceníkové ceny (cena na dotaz) se nekontrolují nikdy.',
    'LBL_SECTION_RESTRICTIONS' => 'Nedostupné ve fázích schvalování',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Označené akce nejsou ve fázi dostupné nikomu (ani administrátorovi). Omezení se zobrazují v detailu záznamu.',
    'LBL_ACTION' => 'Akce',
    'LBL_ERROR_STATUS_FIELD' => 'Vyberte pole stavu.',
    'LBL_ERROR_REJECTED_VALUE' => 'Vyberte stav po zamítnutí; nesmí vyžadovat schválení.',
    'LBL_INITIAL_VALUE' => 'Stav nového záznamu a kopie',
    'LBL_INITIAL_VALUE_INFO' => 'Nový záznam i kopie začne v tomto stavu; jiný stav se při vytvoření nenabídne ani neuloží.',
    'LBL_ANY_STATUS' => 'Libovolný stav',
    'LBL_CONVERT_VALUES' => 'Vytvoření dalšího dokladu až ve stavu',
    'LBL_CONVERT_VALUES_INFO' => 'Schválený záznam lze převést na jiný doklad (např. objednávku) jen v těchto stavech. Prázdné = hned po schválení.',
    'LBL_SYSTEM_VALUES_INFO' => 'Stav při čekání a stav po schválení nastavuje schvalování, uživatelé je ručně vybrat nemohou. Stavy vyžadující schválení lze nastavit, až když má doklad produkty.',
    'LBL_ERROR_INITIAL_VALUE' => 'Stav nového záznamu nesmí vyžadovat schválení.',
    'LBL_ERROR_APPROVERS' => 'Vyberte alespoň jednoho schvalovatele.',
];

$jsLanguageStrings = [];
