<?php

namespace Tests\Feature;

use App\Models\District;
use App\Support\JemberMap;
use Database\Seeders\DistrictSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JemberMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_paths_cover_every_district_with_a_boundary(): void
    {
        $this->seed(DistrictSeeder::class);

        $paths = JemberMap::paths();

        $this->assertCount(31, $paths);
        foreach ($paths as $path) {
            $this->assertStringStartsWith('M', $path['d']);
        }
        $this->assertLessThan(60000, strlen(implode('', array_column($paths, 'd'))));
    }

    public function test_district_without_boundary_is_skipped(): void
    {
        District::factory()->create(['boundary' => null]);
        $square = District::factory()->create(['boundary' => [
            'type' => 'Polygon',
            'coordinates' => [[[113.6, -8.2], [113.7, -8.2], [113.7, -8.1], [113.6, -8.1], [113.6, -8.2]]],
        ]]);

        $paths = JemberMap::paths();

        $this->assertSame([$square->id], array_column($paths, 'id'));
    }

    public function test_all_points_fit_the_viewbox(): void
    {
        $this->seed(DistrictSeeder::class);

        foreach (JemberMap::paths() as $path) {
            preg_match_all('/-?\d+(?:\.\d+)?/', $path['d'], $numbers);
            foreach (array_chunk($numbers[0], 2) as [$x, $y]) {
                $this->assertTrue($x >= 0 && $x <= JemberMap::WIDTH && $y >= 0 && $y <= JemberMap::HEIGHT, "{$path['name']}: ({$x}, {$y}) di luar viewBox");
            }
        }
    }
}
