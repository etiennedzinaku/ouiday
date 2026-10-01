<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Modèle de fichier d'import des invités, avec deux lignes d'exemple.
 */
class GuestTemplateExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return ['nom', 'nom_affiché', 'téléphone', 'accompagnants_max', 'table'];
    }

    public function array(): array
    {
        return [
            ['Afi Lawson', 'Afi', '90 12 34 56', 1, 'Table 1'],
            ['Famille Mensah Kodjo', 'Famille Mensah', '+228 91 23 45 67', 3, ''],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
