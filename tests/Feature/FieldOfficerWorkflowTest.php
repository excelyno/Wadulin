<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\District;
use App\Models\User;
use App\Notifications\ComplaintAssigned;
use App\Notifications\ComplaintAwaitingVerification;
use App\Notifications\ComplaintUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FieldOfficerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function district(): District
    {
        return District::factory()->create();
    }

    private function fieldOfficerFor(District $district): User
    {
        return User::factory()->petugas($district)->create();
    }

    private function districtAdminFor(District $district): User
    {
        return User::factory()->adminKecamatan($district)->create();
    }

    public function test_district_admin_assigns_officer_and_status_becomes_diproses(): void
    {
        Notification::fake();

        $district = $this->district();
        $admin = $this->districtAdminFor($district);
        $officer = $this->fieldOfficerFor($district);
        $complaint = Complaint::factory()->create(['district_id' => $district->id]);

        $this->actingAs($admin)
            ->post(route('kecamatan.pengaduan.tugaskan', $complaint), ['assigned_officer_id' => $officer->id])
            ->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Diproses, $complaint->status);
        $this->assertSame($officer->id, $complaint->assigned_officer_id);
        $this->assertNotNull($complaint->assigned_at);

        Notification::assertSentTo($officer, ComplaintAssigned::class);
    }

    public function test_assignment_rejected_when_officer_belongs_to_another_district(): void
    {
        $district = $this->district();
        $admin = $this->districtAdminFor($district);
        $outsider = $this->fieldOfficerFor($this->district());
        $complaint = Complaint::factory()->create(['district_id' => $district->id]);

        $this->actingAs($admin)
            ->post(route('kecamatan.pengaduan.tugaskan', $complaint), ['assigned_officer_id' => $outsider->id])
            ->assertSessionHasErrors('assigned_officer_id');

        $this->assertSame(ComplaintStatus::Pending, $complaint->refresh()->status);
    }

    public function test_assignment_rejected_for_inactive_officer(): void
    {
        $district = $this->district();
        $admin = $this->districtAdminFor($district);
        $officer = User::factory()->petugas($district)->inactive()->create();
        $complaint = Complaint::factory()->create(['district_id' => $district->id]);

        $this->actingAs($admin)
            ->post(route('kecamatan.pengaduan.tugaskan', $complaint), ['assigned_officer_id' => $officer->id])
            ->assertSessionHasErrors('assigned_officer_id');
    }

    public function test_field_officer_only_sees_assigned_complaints(): void
    {
        $district = $this->district();
        $officer = $this->fieldOfficerFor($district);
        $otherOfficer = $this->fieldOfficerFor($district);

        $mine = Complaint::factory()->assignedTo($officer)->create(['district_id' => $district->id]);
        $theirs = Complaint::factory()->assignedTo($otherOfficer)->create(['district_id' => $district->id]);

        $this->actingAs($officer)
            ->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee($mine->ticket_code)
            ->assertDontSee($theirs->ticket_code);

        $this->actingAs($officer)->get(route('petugas.tugas.show', $theirs))->assertForbidden();
    }

    public function test_field_officer_sees_assigned_complaints_in_every_status(): void
    {
        $district = $this->district();
        $officer = $this->fieldOfficerFor($district);

        $diproses = Complaint::factory()->assignedTo($officer)->create(['district_id' => $district->id]);
        $menunggu = Complaint::factory()->menungguVerifikasi($officer)->create(['district_id' => $district->id]);
        $selesai = Complaint::factory()->assignedTo($officer)->withStatus(ComplaintStatus::Selesai)
            ->create(['district_id' => $district->id]);

        $this->actingAs($officer)
            ->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee($diproses->ticket_code)
            ->assertSee($menunggu->ticket_code)
            ->assertSee($selesai->ticket_code);
    }

    public function test_field_officer_cannot_submit_result_for_someone_elses_task(): void
    {
        Storage::fake('public');

        $district = $this->district();
        $officer = $this->fieldOfficerFor($district);
        $otherOfficer = $this->fieldOfficerFor($district);
        $complaint = Complaint::factory()->assignedTo($otherOfficer)->create(['district_id' => $district->id]);

        $this->actingAs($officer)
            ->post(route('petugas.tugas.hasil', $complaint), [
                'field_note' => 'Sudah dikerjakan dengan baik.',
                'photos' => [UploadedFile::fake()->create('hasil.jpg', 120, 'image/jpeg')],
            ])
            ->assertForbidden();
    }

    public function test_field_officer_cannot_set_status_selesai(): void
    {
        $district = $this->district();
        $officer = $this->fieldOfficerFor($district);
        $complaint = Complaint::factory()->assignedTo($officer)->create(['district_id' => $district->id]);

        // Jalur admin harus ditolak untuk petugas lapangan.
        $this->actingAs($officer)
            ->patch(route('kecamatan.pengaduan.status', $complaint), ['status' => 'selesai'])
            ->assertForbidden();

        $this->assertSame(ComplaintStatus::Diproses, $complaint->refresh()->status);
    }

    public function test_submit_requires_at_least_one_photo(): void
    {
        Storage::fake('public');

        $district = $this->district();
        $officer = $this->fieldOfficerFor($district);
        $complaint = Complaint::factory()->assignedTo($officer)->create(['district_id' => $district->id]);

        $this->actingAs($officer)
            ->post(route('petugas.tugas.hasil', $complaint), ['field_note' => 'Pekerjaan sudah selesai semua.'])
            ->assertSessionHasErrors('photos');
    }

    public function test_submit_moves_status_to_menunggu_verifikasi_and_notifies_district(): void
    {
        Storage::fake('public');
        Notification::fake();

        $district = $this->district();
        $officer = $this->fieldOfficerFor($district);
        $admin = $this->districtAdminFor($district);
        $complaint = Complaint::factory()->assignedTo($officer)->create(['district_id' => $district->id]);

        $this->actingAs($officer)
            ->post(route('petugas.tugas.hasil', $complaint), [
                'field_note' => 'Lubang sudah ditambal dan jalan bisa dilalui.',
                'photos' => [UploadedFile::fake()->create('hasil.jpg', 120, 'image/jpeg')],
            ])
            ->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::MenungguVerifikasi, $complaint->status);
        $this->assertNotNull($complaint->field_result_submitted_at);
        $this->assertSame(1, $complaint->attachments()->where('type', 'hasil')->count());

        Notification::assertSentTo($admin, ComplaintAwaitingVerification::class);
    }

    public function test_verification_accept_sets_selesai_and_resolved_at(): void
    {
        Notification::fake();

        $district = $this->district();
        $admin = $this->districtAdminFor($district);
        $officer = $this->fieldOfficerFor($district);
        $complaint = Complaint::factory()->menungguVerifikasi($officer)->create(['district_id' => $district->id]);

        $this->actingAs($admin)
            ->patch(route('kecamatan.pengaduan.verifikasi', $complaint), ['action' => 'terima'])
            ->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Selesai, $complaint->status);
        $this->assertSame($admin->id, $complaint->verified_by);
        $this->assertNotNull($complaint->verified_at);
        $this->assertNotNull($complaint->resolved_at);

        Notification::assertSentTo($complaint->user, ComplaintUpdated::class);
    }

    public function test_revision_request_requires_reason_and_returns_to_diproses(): void
    {
        Notification::fake();

        $district = $this->district();
        $admin = $this->districtAdminFor($district);
        $officer = $this->fieldOfficerFor($district);
        $complaint = Complaint::factory()->menungguVerifikasi($officer)->create(['district_id' => $district->id]);

        // Tanpa alasan -> ditolak.
        $this->actingAs($admin)
            ->patch(route('kecamatan.pengaduan.verifikasi', $complaint), ['action' => 'revisi'])
            ->assertSessionHasErrors('note');

        $this->assertSame(ComplaintStatus::MenungguVerifikasi, $complaint->refresh()->status);

        // Dengan alasan -> kembali ke Diproses.
        $this->actingAs($admin)
            ->patch(route('kecamatan.pengaduan.verifikasi', $complaint), [
                'action' => 'revisi',
                'note' => 'Foto hasil kurang jelas, mohon ulangi dari sudut berbeda.',
            ])
            ->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Diproses, $complaint->status);
        $this->assertNull($complaint->field_result_submitted_at);

        Notification::assertSentTo($officer, ComplaintAssigned::class);
    }

    public function test_admin_of_another_district_cannot_assign_or_verify(): void
    {
        $district = $this->district();
        $outsiderAdmin = $this->districtAdminFor($this->district());
        $officer = $this->fieldOfficerFor($district);
        $complaint = Complaint::factory()->create(['district_id' => $district->id]);

        $this->actingAs($outsiderAdmin)
            ->post(route('kecamatan.pengaduan.tugaskan', $complaint), ['assigned_officer_id' => $officer->id])
            ->assertForbidden();

        $complaint2 = Complaint::factory()->menungguVerifikasi($officer)->create(['district_id' => $district->id]);

        $this->actingAs($outsiderAdmin)
            ->patch(route('kecamatan.pengaduan.verifikasi', $complaint2), ['action' => 'terima'])
            ->assertForbidden();
    }

    public function test_field_officer_cannot_verify_own_result(): void
    {
        $district = $this->district();
        $officer = $this->fieldOfficerFor($district);
        $complaint = Complaint::factory()->menungguVerifikasi($officer)->create(['district_id' => $district->id]);

        $this->actingAs($officer)
            ->patch(route('petugas.tugas.show', $complaint), ['action' => 'terima'])
            ->assertStatus(405);

        $this->assertSame(ComplaintStatus::MenungguVerifikasi, $complaint->refresh()->status);
    }

    public function test_regency_may_only_verify_escalated_complaints(): void
    {
        $regency = User::factory()->adminKabupaten()->create();
        $officer = User::factory()->petugas()->create();

        $normal = Complaint::factory()->menungguVerifikasi($officer)->create();
        $this->actingAs($regency)
            ->patch(route('kabupaten.pengaduan.verifikasi', $normal), ['action' => 'terima'])
            ->assertForbidden();

        $escalated = Complaint::factory()->menungguVerifikasi($officer)->create([
            'district_id' => $normal->district_id,
            'escalated_at' => now()->subDay(),
        ]);
        $this->actingAs($regency)
            ->patch(route('kabupaten.pengaduan.verifikasi', $escalated), ['action' => 'terima'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ComplaintStatus::Selesai, $escalated->refresh()->status);
    }

    public function test_field_officer_panel_pages_render(): void
    {
        $district = $this->district();
        $officer = $this->fieldOfficerFor($district);
        $complaint = Complaint::factory()->assignedTo($officer)->create(['district_id' => $district->id]);

        $this->actingAs($officer)->get(route('petugas.beranda'))->assertOk();
        $this->actingAs($officer)->get(route('petugas.tugas.index'))->assertOk();
        $this->actingAs($officer)->get(route('petugas.tugas.show', $complaint))->assertOk();
    }

    public function test_menunggu_verifikasi_is_visible_on_public_map(): void
    {
        $officer = User::factory()->petugas()->create();
        $complaint = Complaint::factory()->menungguVerifikasi($officer)->create();

        $this->assertContains(ComplaintStatus::MenungguVerifikasi, ComplaintStatus::publicMap());

        $this->get(route('peta.data'))->assertOk()->assertSee($complaint->ticket_code);
    }

    public function test_menunggu_verifikasi_is_not_counted_against_sla(): void
    {
        $officer = User::factory()->petugas()->create();
        $complaint = Complaint::factory()->menungguVerifikasi($officer)->create([
            'due_at' => now()->subDays(3),
        ]);

        $this->assertTrue($complaint->status->isFinal() === false);
        $this->assertNotContains(ComplaintStatus::MenungguVerifikasi, ComplaintStatus::open());
        $this->assertSame(0, Complaint::query()->overdue()->count());
    }

    public function test_petugas_role_lands_on_its_own_panel_after_login(): void
    {
        $officer = User::factory()->petugas()->create(['password' => bcrypt('rahasia123')]);

        $this->assertSame('petugas.beranda', UserRole::Petugas->homeRoute());

        $this->post(route('login.store'), [
            'email' => $officer->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('petugas.beranda'));
    }
}
