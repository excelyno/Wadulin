<?php

namespace App\Models;

use Database\Factories\DistrictFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'boundary'])]
class District extends Model
{
    /** @use HasFactory<DistrictFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'boundary' => 'array',
        ];
    }

    /**
     * Is the point inside this district's boundary? Outer rings only, the same rule as the map picker.
     */
    public function contains(float $latitude, float $longitude): bool
    {
        if ($this->boundary === null) {
            return false;
        }

        $polygons = $this->boundary['type'] === 'Polygon' ? [$this->boundary['coordinates']] : $this->boundary['coordinates'];

        foreach ($polygons as $rings) {
            if (self::isInsideRing($longitude, $latitude, $rings[0])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ray casting: count how often a ray from the point crosses the ring's edges.
     *
     * @param  list<array{0: float, 1: float}>  $ring  GeoJSON positions, [longitude, latitude]
     */
    private static function isInsideRing(float $longitude, float $latitude, array $ring): bool
    {
        $inside = false;

        for ($i = 0, $j = count($ring) - 1; $i < count($ring); $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];

            if (($yi > $latitude) !== ($yj > $latitude) && $longitude < ($xj - $xi) * ($latitude - $yi) / ($yj - $yi) + $xi) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /**
     * @return HasMany<Complaint, $this>
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function officers(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<QrLocation, $this>
     */
    public function qrLocations(): HasMany
    {
        return $this->hasMany(QrLocation::class);
    }
}
