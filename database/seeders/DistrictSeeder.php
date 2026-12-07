<?php

namespace Database\Seeders;

use App\Models\District;
use App\Support\JemberMap;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DistrictSeeder extends Seeder
{
    /**
     * Seed the 31 districts of Kabupaten Jember (Lampiran B.1).
     */
    public function run(): void
    {
        $names = [
            'Ajung', 'Ambulu', 'Arjasa', 'Balung', 'Bangsalsari', 'Gumukmas', 'Jelbuk', 'Jenggawah',
            'Jombang', 'Kalisat', 'Kaliwates', 'Kencong', 'Ledokombo', 'Mayang', 'Mumbulsari', 'Pakusari',
            'Panti', 'Patrang', 'Puger', 'Rambipuji', 'Semboro', 'Silo', 'Sukorambi', 'Sukowono',
            'Sumberbaru', 'Sumberjambe', 'Sumbersari', 'Tanggul', 'Tempurejo', 'Umbulsari', 'Wuluhan',
        ];

        foreach ($names as $index => $name) {
            District::updateOrCreate(
                ['name' => $name],
                [
                    'code' => 'JBR-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    'boundary' => $this->boundaries()[mb_strtolower($name)] ?? null,
                ],
            );
        }

        Cache::forget(JemberMap::CACHE_KEY);
    }

    /**
     * Batas kecamatan dari GADM 4.1, dikunci dengan nama huruf kecil.
     *
     * shortcut: GADM meleset ratusan meter di pusat kota, ganti file dengan data BIG sebelum rilis.
     *
     * @return array<string, array{type: string, coordinates: array<mixed>}>
     */
    private function boundaries(): array
    {
        static $boundaries = null;

        if ($boundaries === null) {
            $features = json_decode(file_get_contents(database_path('data/jember-kecamatan.geojson')), true)['features'];
            $boundaries = collect($features)
                ->mapWithKeys(fn (array $feature): array => [mb_strtolower($feature['properties']['NAME_3']) => $feature['geometry']])
                ->all();
        }

        return $boundaries;
    }
}
