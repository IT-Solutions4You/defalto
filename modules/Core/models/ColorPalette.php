<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_ColorPalette_Model
{
    public static function getGroups(): array
    {
        $stylePath = Vtiger_Theme::getv7AppStylePath('base');

        if (!$stylePath) {
            throw new Exception('System stylesheet is unavailable.');
        }

        $stylesheet = file_get_contents($stylePath);
        // The application theme declares its global palette in plain :root blocks.
        $stylesheet = preg_replace('~/\*.*?\*/~s', '', $stylesheet);
        preg_match_all('/:root\s*\{([^}]+)\}/s', $stylesheet, $blocks);
        $definitions = [];

        foreach ($blocks[1] as $block) {
            preg_match_all('/(--[a-zA-Z0-9_-]+)\s*:\s*([^;{}]+);/', $block, $declarations, PREG_SET_ORDER);

            foreach ($declarations as $declaration) {
                $definitions[$declaration[1]] = trim($declaration[2]);
            }
        }

        $colors = [];

        foreach ($definitions as $variable => $definition) {
            if (!self::isDefaltoColorDefinition($variable, $definition)) {
                continue;
            }

            $rgbVariable = substr($variable, 0, -6) . '-rgb';
            $colors[] = [
                'variable' => $variable,
                'definition' => $definition,
                'rgb_variable' => isset($definitions[$rgbVariable]) ? $rgbVariable : '',
            ];
        }

        return $colors ? [['label' => 'LBL_DEFALTO', 'colors' => $colors]] : [];
    }

    private static function isDefaltoColorDefinition(string $variable, string $definition): bool
    {
        return str_starts_with($variable, '--dt-') && str_ends_with($variable, '-color')
            && (bool) preg_match('/^(?:#[0-9a-f]{3,8}\b|rgba?\(|white$|black$|transparent$|var\(--dt-)/i', $definition);
    }
}
