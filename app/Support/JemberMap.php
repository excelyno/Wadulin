<?php

namespace App\Support;

use App\Models\District;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Batas kecamatan (GeoJSON di districts.boundary) sebagai path SVG ringan untuk gambar hero beranda.
 */
final class JemberMap
{
    public const WIDTH = 600;

    public const HEIGHT = 500;

    public const CACHE_KEY = 'jember-map:paths';

    private const PADDING = 8;

    /**
     * Toleransi penyederhanaan garis dalam piksel viewBox; cukup halus di ukuran hero, tetap di bawah 60 KB.
     */
    private const TOLERANCE = 0.8;

    /**
     * @return list<array{id: int, name: string, d: string}>
     */
    public static function paths(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => self::build(
            District::query()->whereNotNull('boundary')->orderBy('name')->get(['id', 'name', 'boundary'])
        ));
    }

    /**
     * @param  Collection<int, District>  $districts
     * @return list<array{id: int, name: string, d: string}>
     */
    private static function build(Collection $districts): array
    {
        $outerRings = $districts->mapWithKeys(fn (District $district): array => [
            $district->id => array_map(
                fn (array $polygon): array => $polygon[0],
                $district->boundary['type'] === 'Polygon' ? [$district->boundary['coordinates']] : $district->boundary['coordinates'],
            ),
        ]);

        $points = $outerRings->flatten(2);
        if ($points->isEmpty()) {
            return [];
        }

        $longitudes = $points->pluck(0);
        $latitudes = $points->pluck(1);
        $xStretch = cos(deg2rad(($latitudes->min() + $latitudes->max()) / 2));
        $spanX = max(($longitudes->max() - $longitudes->min()) * $xStretch, 1e-9);
        $spanY = max($latitudes->max() - $latitudes->min(), 1e-9);
        $scale = min((self::WIDTH - 2 * self::PADDING) / $spanX, (self::HEIGHT - 2 * self::PADDING) / $spanY);
        $offsetX = (self::WIDTH - $spanX * $scale) / 2;
        $offsetY = (self::HEIGHT - $spanY * $scale) / 2;

        $project = fn (array $coordinate): array => [
            $offsetX + ($coordinate[0] - $longitudes->min()) * $xStretch * $scale,
            $offsetY + ($latitudes->max() - $coordinate[1]) * $scale,
        ];

        return $districts->map(fn (District $district): array => [
            'id' => $district->id,
            'name' => $district->name,
            'd' => collect($outerRings[$district->id])
                ->map(fn (array $ring): string => self::ringPath(self::simplify(array_map($project, $ring))))
                ->implode(''),
        ])->values()->all();
    }

    /**
     * @param  list<array{0: float, 1: float}>  $points
     */
    private static function ringPath(array $points): string
    {
        $format = fn (array $point): string => round($point[0], 1).' '.round($point[1], 1);

        return 'M'.$format($points[0]).collect(array_slice($points, 1))->map(fn (array $point): string => 'L'.$format($point))->implode('').'Z';
    }

    /**
     * Douglas–Peucker: buang titik yang menyimpang kurang dari TOLERANCE dari garis lurus.
     *
     * @param  list<array{0: float, 1: float}>  $points
     * @return list<array{0: float, 1: float}>
     */
    private static function simplify(array $points): array
    {
        if (count($points) < 3) {
            return $points;
        }

        [$first, $last] = [$points[0], $points[array_key_last($points)]];
        $farthestIndex = 0;
        $farthestDistance = 0.0;
        foreach (array_slice($points, 1, -1, true) as $index => $point) {
            $distance = self::distanceToSegment($point, $first, $last);
            if ($distance > $farthestDistance) {
                [$farthestIndex, $farthestDistance] = [$index, $distance];
            }
        }

        if ($farthestDistance <= self::TOLERANCE) {
            return [$first, $last];
        }

        return [
            ...array_slice(self::simplify(array_slice($points, 0, $farthestIndex + 1)), 0, -1),
            ...self::simplify(array_slice($points, $farthestIndex)),
        ];
    }

    /**
     * @param  array{0: float, 1: float}  $point
     * @param  array{0: float, 1: float}  $start
     * @param  array{0: float, 1: float}  $end
     */
    private static function distanceToSegment(array $point, array $start, array $end): float
    {
        [$dx, $dy] = [$end[0] - $start[0], $end[1] - $start[1]];
        $lengthSquared = $dx * $dx + $dy * $dy;
        $t = $lengthSquared === 0.0 ? 0.0 : max(0.0, min(1.0, (($point[0] - $start[0]) * $dx + ($point[1] - $start[1]) * $dy) / $lengthSquared));

        return hypot($point[0] - ($start[0] + $t * $dx), $point[1] - ($start[1] + $t * $dy));
    }
}
