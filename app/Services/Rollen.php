<?php

namespace App\Services;

/**
 * Wie mag wat zien. Toegang kijkt naar ALLE dashboardrollen van de gebruiker (volgens CORE),
 * de ACTIEVE rol bepaalt alleen wat standaard wordt getoond (bv. "mijn contracten" voor binnendienst).
 */
class Rollen
{
    /** Heeft de gebruiker één van deze rollen (ongeacht welke actief is)? */
    public static function heeft(array $rollen): bool
    {
        $mijn = (array) session('rollen', []);
        if ($a = actieve_rol()) {
            $mijn[] = $a;
        }

        return (bool) array_intersect($rollen, $mijn);
    }

    public static function magAvi(?string $rol = null): bool
    {
        return $rol ? in_array($rol, ['binnendienst', 'area_manager', 'bu_manager', 'admin'], true) || self::heeft(['area_manager', 'bu_manager', 'admin']) : self::heeft(['binnendienst', 'area_manager', 'bu_manager', 'admin']);
    }

    public static function magFactuurrun(?string $rol = null): bool
    {
        return self::heeft(['binnendienst', 'area_manager', 'bu_manager', 'admin', 'servicedesk']);
    }

    public static function magTeam(?string $rol = null): bool
    {
        return self::heeft(config('core.team_rollen', []));
    }

    public static function magNotitie(?string $rol = null): bool
    {
        return self::heeft(['binnendienst', 'expeditie', 'area_manager', 'bu_manager', 'admin', 'servicedesk']);
    }

    /** Voorraadcheck en vlootmeters: iedereen met een dashboardrol. */
    public static function magVoorraad(): bool
    {
        if (self::alleenWerkplaats()) {
            return false;
        }

        return self::heeft(array_keys(config('core.rollen', [])));
    }

    /** Aanvragen bij collega-depots versturen/afhandelen. */
    public static function magAanvragen(): bool
    {
        return self::heeft(['binnendienst', 'servicedesk', 'expeditie', 'area_manager', 'bu_manager', 'vlootmanager', 'admin']);
    }

    /** Minimale voorraad instellen (werkplaats, vloot, managers). */
    public static function magMinimum(): bool
    {
        return self::heeft(['werkplaats', 'vlootmanager', 'area_manager', 'bu_manager', 'admin']);
    }

    /**
     * Alleen de monteursrol (werkplaats) en verder niets: dan ziet iemand alleen het werkplaatsbord en Mijn werk,
     * geen voorraad, vloot, planning of cijfers (Wim 04-12-2026). De werkplaatschef valt hier sinds 09-12-2026 NIET meer
     * onder: die ziet ook de voorraadcheck, stockplanner en vlootmeters (Wim: Erik van Bregt, werkplaatschef 759).
     */
    public static function alleenWerkplaats(): bool
    {
        if (! empty(core_gebruiker()['is_super_admin'])) {
            return false;
        }
        $mijn = array_values(array_filter((array) session('rollen', [])));

        return $mijn !== [] && ! array_diff($mijn, ['werkplaats']);
    }

    /** Werkplaatsbord bekijken (Wim 04-12-2026). */
    public static function magWerkplaatsbord(): bool
    {
        return self::heeft(['werkplaats', 'werkplaatschef', 'vlootmanager', 'binnendienst', 'expeditie', 'servicedesk', 'area_manager', 'bu_manager', 'admin']);
    }

    /** Werkplaatsbord: subgroepen toewijzen aan monteurs en de TV-link beheren. */
    public static function magToewijzen(): bool
    {
        return self::heeft(['werkplaatschef', 'vlootmanager', 'admin']);
    }

    /** Werkplaatsbord: zelf starten en "nagekeken" melden (monteur = rol werkplaats). */
    public static function magNakijken(): bool
    {
        return self::heeft(['werkplaats', 'werkplaatschef', 'admin']);
    }

    /** employee_id van de ingelogde gebruiker volgens CORE (/api/me). */
    public static function eigenEmployeeId(): ?int
    {
        $id = core_gebruiker()['employee_id'] ?? null;

        return $id ? (int) $id : null;
    }
}
