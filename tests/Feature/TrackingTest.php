<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tracking_shows_progress_without_reporter_identity(): void
    {
        $reporter = User::factory()->create(['name' => 'Rahasia Pelapor']);
        $complaint = Complaint::factory()->for($reporter)->create(['title' => 'Lampu jalan mati di gang']);
        $complaint->statusHistories()->create(['changed_by' => $reporter->id, 'to_status' => ComplaintStatus::Pending, 'note' => 'Catatan publik']);
        $complaint->statusHistories()->create(['changed_by' => $reporter->id, 'to_status' => ComplaintStatus::Pending, 'note' => 'Catatan internal', 'is_public' => false]);

        $this->get(route('lacak', ['kode' => strtolower($complaint->ticket_code)]))
            ->assertOk()
            ->assertSee('Lampu jalan mati di gang')
            ->assertSee('Catatan publik')
            ->assertDontSee('Catatan internal')
            ->assertDontSee('Rahasia Pelapor');
    }

    public function test_unknown_ticket_shows_not_found_message(): void
    {
        $this->get(route('lacak', ['kode' => 'WDL-2026-999999']))
            ->assertOk()
            ->assertSee('Kode tiket tidak ditemukan');
    }

    public function test_tracking_steps_for_pending(): void
    {
        $complaint = Complaint::factory()->create();

        $steps = $complaint->trackingSteps();

        $this->assertSame(['masuk', 'verifikasi', 'ditangani', 'selesai'], array_column($steps, 'key'));
        $this->assertSame(['current', 'upcoming', 'upcoming', 'upcoming'], array_column($steps, 'state'));
        $this->assertTrue($steps[0]['at']->eq($complaint->created_at));
    }

    public function test_tracking_steps_for_diproses(): void
    {
        $complaint = Complaint::factory()->assignedTo(User::factory()->petugas()->create())->create();

        $steps = $complaint->trackingSteps();

        $this->assertSame(['done', 'done', 'current', 'upcoming'], array_column($steps, 'state'));
        $this->assertTrue($steps[1]['at']->eq($complaint->assigned_at));
    }

    public function test_tracking_steps_for_menunggu_verifikasi(): void
    {
        $complaint = Complaint::factory()->menungguVerifikasi(User::factory()->petugas()->create())->create();

        $steps = $complaint->trackingSteps();

        $this->assertSame(['done', 'done', 'done', 'current'], array_column($steps, 'state'));
        $this->assertTrue($steps[2]['at']->eq($complaint->field_result_submitted_at));
    }

    public function test_tracking_steps_for_selesai(): void
    {
        $complaint = Complaint::factory()->menungguVerifikasi(User::factory()->petugas()->create())
            ->create(['status' => ComplaintStatus::Selesai, 'resolved_at' => now()]);

        $steps = $complaint->trackingSteps();

        $this->assertSame(['done', 'done', 'done', 'done'], array_column($steps, 'state'));
        $this->assertTrue($steps[3]['at']->eq($complaint->resolved_at));
    }

    public function test_tracking_steps_for_ditolak(): void
    {
        $complaint = Complaint::factory()->withStatus(ComplaintStatus::Ditolak)->create();
        $complaint->statusHistories()->create(['changed_by' => $complaint->user_id, 'from_status' => ComplaintStatus::Pending, 'to_status' => ComplaintStatus::Ditolak, 'note' => 'Bukan wewenang kabupaten']);

        $steps = $complaint->trackingSteps();

        $this->assertSame(['masuk', 'ditolak'], array_column($steps, 'key'));
        $this->assertSame(['done', 'rejected'], array_column($steps, 'state'));
        $this->assertSame('Ditolak', $steps[1]['label']);
        $this->assertNotNull($steps[1]['at']);
    }

    public function test_tracking_steps_for_dibatalkan(): void
    {
        $complaint = Complaint::factory()->assignedTo(User::factory()->petugas()->create())
            ->create(['status' => ComplaintStatus::Dibatalkan, 'resolved_at' => now()]);

        $steps = $complaint->trackingSteps();

        $this->assertSame(['masuk', 'verifikasi', 'dibatalkan'], array_column($steps, 'key'));
        $this->assertSame(['done', 'done', 'cancelled'], array_column($steps, 'state'));
        $this->assertSame('Dibatalkan', $steps[2]['label']);
    }

    public function test_tracking_page_shows_steps_above_history(): void
    {
        $complaint = Complaint::factory()->create();
        $complaint->statusHistories()->create(['changed_by' => $complaint->user_id, 'to_status' => ComplaintStatus::Pending, 'note' => 'Catatan pertama']);

        $this->get(route('lacak', ['kode' => $complaint->ticket_code]))
            ->assertOk()
            ->assertSee('Pantau tiket pengaduan Anda')
            ->assertSeeInOrder(['Masuk', 'Verifikasi', 'Ditangani', 'Selesai', 'Riwayat', 'Catatan pertama']);
    }
}
