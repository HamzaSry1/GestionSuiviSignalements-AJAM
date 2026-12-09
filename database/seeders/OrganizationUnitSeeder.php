<?php

namespace Database\Seeders;

use App\Enums\OrganizationUnitType;
use App\Models\OrganizationUnit;
use Illuminate\Database\Seeder;

/**
 * Liste officielle des unités (php artisan db:seed --class=OrganizationUnitSeeder).
 *
 * @author Hamza SRAIDI
 */
class OrganizationUnitSeeder extends Seeder
{
    /**
     * Les 12 cours régionales des comptes (nommées d'après leur région) et les 5 chambres.
     * Peut être relancé sans risque : les unités sont retrouvées par leur code.
     */
    public function run(): void
    {
        $regions = [
            'tanger-tetouan-al-hoceima' => ['Tanger-Tétouan-Al Hoceïma', 'طنجة تطوان الحسيمة'],
            'oriental' => ['Oriental', 'الشرق'],
            'fes-meknes' => ['Fès-Meknès', 'فاس مكناس'],
            'rabat-sale-kenitra' => ['Rabat-Salé-Kénitra', 'الرباط سلا القنيطرة'],
            'beni-mellal-khenifra' => ['Béni Mellal-Khénifra', 'بني ملال خنيفرة'],
            'casablanca-settat' => ['Casablanca-Settat', 'الدار البيضاء سطات'],
            'marrakech-safi' => ['Marrakech-Safi', 'مراكش آسفي'],
            'draa-tafilalet' => ['Drâa-Tafilalet', 'درعة تافيلالت'],
            'souss-massa' => ['Souss-Massa', 'سوس ماسة'],
            'guelmim-oued-noun' => ['Guelmim-Oued Noun', 'كلميم واد نون'],
            'laayoune-sakia-el-hamra' => ['Laâyoune-Sakia El Hamra', 'العيون الساقية الحمراء'],
            'dakhla-oued-ed-dahab' => ['Dakhla-Oued Ed-Dahab', 'الداخلة وادي الذهب'],
        ];

        $position = 0;
        foreach ($regions as $code => [$nameFr, $nameAr]) {
            $this->upsert(OrganizationUnitType::RegionalCourt, 'crc-'.$code, $nameFr, $nameAr, ++$position);
        }

        for ($number = 1; $number <= 5; $number++) {
            $this->upsert(OrganizationUnitType::Chamber, 'chambre-'.$number, 'Chambre '.$number, 'الغرفة '.$number, $number);
        }
    }

    private function upsert(OrganizationUnitType $type, string $code, string $nameFr, string $nameAr, int $position): void
    {
        OrganizationUnit::query()->updateOrCreate(
            ['code' => $code],
            ['type' => $type, 'name_fr' => $nameFr, 'name_ar' => $nameAr, 'position' => $position],
        );
    }
}
