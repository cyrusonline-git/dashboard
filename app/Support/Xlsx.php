<?php

namespace App\Support;

/** Excel-download (.xlsx, oranje kop, vastgezet, autofilter); zonder ZipArchive een CSV. Kolommen: zie xlsx_maak.php. */
class Xlsx
{
    public static function download(string $naam, string $blad, array $kolommen, array $rijen, array $rijKleuren = [])
    {
        require_once __DIR__.'/xlsx_maak.php';
        $tmp = xlsxMaak($blad, $kolommen, $rijen, $rijKleuren);
        if ($tmp === null) {
            return Csv::download($naam, array_column($kolommen, 'titel'), array_map(fn ($r) => array_map(fn ($v) => is_array($v) ? ($v['url'] ?? '') : $v, $r), $rijen));
        }

        return response()->download($tmp, $naam.'-'.now()->format('Ymd-Hi').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
