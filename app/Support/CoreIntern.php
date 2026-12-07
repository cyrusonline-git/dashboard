<?php

namespace App\Support;

/**
 * Sleutel voor de interne CORE-koppelingen (/api/internal/*), Wim 07-12-2026. CORE zet de sleutel in een bestand buiten
 * alle websites (<domains>/.core-intern-sleutel); apps op hetzelfde hostingaccount sturen hem mee als header.
 * Lokaal (geen bestand) → geen header; CORE accepteert tijdens de overgang dan nog de oude IP-controle.
 */
class CoreIntern
{
    public const APP = 'dashboard';

    public static function sleutel(): string
    {
        static $k = null;
        if ($k !== null) {
            return $k;
        }
        $basis = strstr(__DIR__, '/domains/', true);
        $pad = $basis !== false ? $basis.'/domains/.core-intern-sleutel' : null;

        return $k = ($pad && is_readable($pad)) ? trim((string) @file_get_contents($pad)) : '';
    }

    /** @return array<string, string> */
    public static function headers(): array
    {
        return array_filter(['X-Core-Intern' => self::sleutel(), 'X-Core-App' => self::APP]);
    }
}
