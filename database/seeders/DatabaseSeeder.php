<?php

namespace Database\Seeders;

use App\Enums\ComplaintStatus;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\District;
use App\Models\QrLocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo complaints per district, so every district account has something to work on.
     */
    private const COMPLAINTS_PER_DISTRICT = 3;

    /**
     * Statuses handed out in turn, so every stage of the workflow shows up in the demo.
     */
    private const STATUS_CYCLE = [
        ComplaintStatus::Pending,
        ComplaintStatus::Diproses,
        ComplaintStatus::MenungguVerifikasi,
        ComplaintStatus::Selesai,
        ComplaintStatus::Pending,
        ComplaintStatus::Selesai,
        ComplaintStatus::Ditolak,
    ];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([DistrictSeeder::class, CategorySeeder::class, FaqSeeder::class]);

        $districts = District::orderBy('name')->get();

        // Akun demo, semua dengan kata sandi "password". Email kecamatan dibentuk dari namanya:
        // admin "sumbersari@wadulin.test", petugas lapangan "lapangan.sumbersari@wadulin.test".
        $kabupaten = User::factory()->adminKabupaten()->create([
            'name' => 'Admin Kabupaten Jember',
            'email' => 'kabupaten@wadulin.test',
        ]);

        $districtAdmins = [];
        $fieldOfficers = [];

        foreach ($districts as $district) {
            $slug = Str::slug($district->name);

            $districtAdmins[$district->id] = User::factory()->adminKecamatan($district)->create([
                'name' => "Admin Kec. {$district->name}",
                'email' => "{$slug}@wadulin.test",
            ]);

            $fieldOfficers[$district->id] = User::factory()->petugas($district)->create([
                'name' => "Petugas Lapangan {$district->name}",
                'email' => "lapangan.{$slug}@wadulin.test",
            ]);
        }

        $warga = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'warga@wadulin.test',
        ]);

        $this->seedComplaints($districts, $warga, $districtAdmins, $fieldOfficers);

        $patrang = $districts->firstWhere('name', 'Patrang');

        QrLocation::create([
            'district_id' => $patrang->id,
            'code' => QrLocation::generateCode(),
            'name' => 'Taman Kota Patrang',
            'address' => 'Jl. Kaliurang, Patrang',
            'latitude' => -8.1436,
            'longitude' => 113.7187,
            'created_by' => $kabupaten->id,
        ]);

        Announcement::create([
            'title' => 'WADUL GUS E resmi diluncurkan',
            'slug' => 'wadul-gus-e-resmi-diluncurkan',
            'excerpt' => 'Kini warga Jember bisa melapor masalah layanan publik langsung dari ponsel.',
            'body' => 'Pemerintah Kabupaten Jember meluncurkan WADUL GUS E, wadah aduan digital untuk seluruh warga.

Setiap pengaduan mendapat kode tiket, ditangani petugas kecamatan, dan dipantau kabupaten bila melewati batas waktu.',
            'is_published' => true,
            'published_at' => now(),
            'author_id' => $kabupaten->id,
        ]);
    }

    /**
     * Seed complaints in every district. Each one sits inside its district on the map and
     * has the same history the app itself would write: Diproses only through an assignment,
     * Selesai only through the district admin's verification.
     *
     * @param  Collection<int, District>  $districts
     * @param  array<int, User>  $districtAdmins  keyed by district id
     * @param  array<int, User>  $fieldOfficers  keyed by district id
     */
    private function seedComplaints(Collection $districts, User $warga, array $districtAdmins, array $fieldOfficers): void
    {
        $categories = Category::all();
        $citizens = User::factory()->count(10)->create()->push($warga);
        $sequence = 0;

        foreach ($districts as $district) {
            $admin = $districtAdmins[$district->id];
            $officer = $fieldOfficers[$district->id];

            foreach (range(1, self::COMPLAINTS_PER_DISTRICT) as $ignored) {
                $status = self::STATUS_CYCLE[$sequence % count(self::STATUS_CYCLE)];
                [$latitude, $longitude] = $this->randomPointIn($district);

                $complaint = Complaint::factory()->create([
                    'ticket_code' => 'WDL-'.now()->year.'-'.str_pad((string) ++$sequence, 6, '0', STR_PAD_LEFT),
                    'user_id' => $citizens->random()->id,
                    'category_id' => $categories->random()->id,
                    'district_id' => $district->id,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ]);

                $this->playHistory($complaint, $status, $admin, $officer);
            }
        }
    }

    /**
     * Walk a fresh Pending complaint to the given status, writing the audit trail on the way.
     */
    private function playHistory(Complaint $complaint, ComplaintStatus $status, User $admin, User $officer): void
    {
        // Laporan yang baru masuk tidak boleh punya langkah di masa depan.
        $at = fn (int $hoursAfterReport) => $complaint->created_at->copy()->addHours($hoursAfterReport)->min(now());

        $assign = [ComplaintStatus::Diproses, $admin, "Ditugaskan kepada petugas lapangan {$officer->name}.", $officer];
        $submit = [ComplaintStatus::MenungguVerifikasi, $officer, 'Pekerjaan selesai dikerjakan, foto hasil kerja terlampir.', null];
        $verify = [ComplaintStatus::Selesai, $admin, 'Hasil kerja lapangan telah diperiksa dan sesuai.', null];

        $steps = match ($status) {
            ComplaintStatus::Diproses => [$assign],
            ComplaintStatus::MenungguVerifikasi => [$assign, $submit],
            ComplaintStatus::Selesai => [$assign, $submit, $verify],
            ComplaintStatus::Ditolak => [[ComplaintStatus::Ditolak, $admin, 'Lokasi bukan merupakan aset pemerintah daerah.', null]],
            default => [],
        };

        $complaint->statusHistories()->create([
            'changed_by' => $complaint->user_id,
            'from_status' => null,
            'to_status' => ComplaintStatus::Pending,
            'created_at' => $complaint->created_at,
        ]);

        $from = ComplaintStatus::Pending;
        foreach ($steps as $index => [$to, $actor, $note, $assignedOfficer]) {
            $complaint->statusHistories()->create([
                'changed_by' => $actor->id,
                'assigned_officer_id' => $assignedOfficer?->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'created_at' => $at(($index + 1) * 12),
            ]);
            $from = $to;
        }

        $isAssigned = in_array($status, [ComplaintStatus::Diproses, ComplaintStatus::MenungguVerifikasi, ComplaintStatus::Selesai], true);
        $isOverdue = in_array($status, ComplaintStatus::open(), true) && $complaint->due_at->isPast();

        $complaint->update([
            'status' => $status,
            'assigned_officer_id' => $isAssigned ? $officer->id : null,
            'assigned_at' => $isAssigned ? $at(12) : null,
            'field_result_submitted_at' => in_array($status, [ComplaintStatus::MenungguVerifikasi, ComplaintStatus::Selesai], true) ? $at(24) : null,
            'verified_by' => $status === ComplaintStatus::Selesai ? $admin->id : null,
            'verified_at' => $status === ComplaintStatus::Selesai ? $at(36) : null,
            'resolved_at' => $status->isFinal() ? $at(count($steps) * 12) : null,
            'escalated_at' => $isOverdue ? $complaint->due_at->copy()->addHour() : null,
            'rating' => $status === ComplaintStatus::Selesai ? fake()->optional(0.6)->numberBetween(3, 5) : null,
        ]);
    }

    /**
     * A random point inside the district boundary, so a demo pin lands in its own district.
     *
     * @return array{0: float, 1: float} latitude, longitude
     */
    private function randomPointIn(District $district): array
    {
        $positions = collect($district->boundary['coordinates'] ?? [])->flatten(1);
        while ($positions->isNotEmpty() && ! is_numeric($positions->first()[0])) {
            $positions = $positions->flatten(1);
        }

        if ($positions->isEmpty()) {
            return [-8.1724, 113.7008];
        }

        $longitudes = $positions->pluck(0);
        $latitudes = $positions->pluck(1);

        do {
            $latitude = fake()->randomFloat(7, $latitudes->min(), $latitudes->max());
            $longitude = fake()->randomFloat(7, $longitudes->min(), $longitudes->max());
        } while (! $district->contains($latitude, $longitude));

        return [$latitude, $longitude];
    }
}
