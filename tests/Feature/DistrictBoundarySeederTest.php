<?php

namespace Tests\Feature;

use App\Models\District;
use Database\Seeders\DistrictSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistrictBoundarySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_fills_boundary_for_all_31_districts(): void
    {
        $this->seed(DistrictSeeder::class);
        $this->seed(DistrictSeeder::class);

        $this->assertSame(31, District::count());
        $this->assertSame(0, District::whereNull('boundary')->count());
        $this->assertContains(District::where('name', 'Gumukmas')->sole()->boundary['type'], ['Polygon', 'MultiPolygon']);
    }
}
