<?php

namespace App\Models;

use App\Enums\AttachmentType;
use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use Database\Factories\ComplaintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

#[Fillable([
    'ticket_code',
    'user_id',
    'category_id',
    'district_id',
    'qr_location_id',
    'title',
    'description',
    'address',
    'latitude',
    'longitude',
    'status',
    'is_anonymous',
    'due_at',
    'escalated_at',
    'resolved_at',
    'rating',
    'feedback',
    'assigned_officer_id',
    'assigned_at',
    'field_result_submitted_at',
    'verified_by',
    'verified_at',
])]
class Complaint extends Model
{
    /** @use HasFactory<ComplaintFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ComplaintStatus::class,
            'is_anonymous' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'due_at' => 'datetime',
            'escalated_at' => 'datetime',
            'resolved_at' => 'datetime',
            'rating' => 'integer',
            'assigned_at' => 'datetime',
            'field_result_submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ticket_code';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * @return BelongsTo<QrLocation, $this>
     */
    public function qrLocation(): BelongsTo
    {
        return $this->belongsTo(QrLocation::class);
    }

    /**
     * Petugas lapangan yang ditugaskan menangani pengaduan ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_officer_id');
    }

    /**
     * Admin kecamatan yang memverifikasi hasil kerja lapangan.
     *
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<ComplaintAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class);
    }

    /**
     * @return HasMany<ComplaintStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(ComplaintStatusHistory::class);
    }

    /**
     * @return HasMany<ComplaintDisposition, $this>
     */
    public function dispositions(): HasMany
    {
        return $this->hasMany(ComplaintDisposition::class);
    }

    /**
     * Limit the query to complaints the given user is allowed to see.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        match ($user->role) {
            UserRole::AdminKabupaten => null,
            UserRole::AdminKecamatan => $query->where('district_id', $user->district_id),
            UserRole::Petugas => $query->where('assigned_officer_id', $user->id),
            UserRole::Masyarakat => $query->where('user_id', $user->id),
        };
    }

    /**
     * Open complaints whose SLA deadline has passed.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereIn('status', ComplaintStatus::open())->where('due_at', '<', now());
    }

    /**
     * Limit the query to complaints assigned to the given field officer.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAssignedTo(Builder $query, User $officer): void
    {
        $query->where('assigned_officer_id', $officer->id);
    }

    /**
     * Task counters for a field officer's panel, in one query.
     *
     * @return array{dikerjakan: int, menunggu: int, selesai: int}
     */
    public static function taskCountsFor(User $officer): array
    {
        $counts = static::query()
            ->assignedTo($officer)
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'dikerjakan' => (int) ($counts[ComplaintStatus::Diproses->value] ?? 0),
            'menunggu' => (int) ($counts[ComplaintStatus::MenungguVerifikasi->value] ?? 0),
            'selesai' => (int) ($counts[ComplaintStatus::Selesai->value] ?? 0),
        ];
    }

    /**
     * Field result photos split into the latest submission and earlier rounds that
     * were sent back for revision, so an audit never mixes rejected and new proof.
     *
     * @return array{latest: Collection<int, ComplaintAttachment>, earlier: Collection<int, ComplaintAttachment>}
     */
    public function fieldPhotoRounds(): array
    {
        $photos = $this->attachments->filter(fn (ComplaintAttachment $photo): bool => $photo->type === AttachmentType::Hasil);
        $submittedAt = $this->field_result_submitted_at;

        if ($submittedAt === null) {
            return ['latest' => $photos->values(), 'earlier' => collect()];
        }

        [$latest, $earlier] = $photos->partition(fn (ComplaintAttachment $photo): bool => $photo->created_at->gte($submittedAt));

        return ['latest' => $latest->values(), 'earlier' => $earlier->values()];
    }

    /**
     * Was this complaint handed to a field officer?
     */
    public function isAssigned(): bool
    {
        return $this->assigned_officer_id !== null;
    }

    /**
     * Is the field officer still working (assigned, not yet submitted)?
     */
    public function isAwaitingFieldResult(): bool
    {
        return $this->status === ComplaintStatus::Diproses
            && $this->assigned_officer_id !== null;
    }

    /**
     * Is the complaint waiting for the district admin's audit?
     */
    public function isAwaitingVerification(): bool
    {
        return $this->status === ComplaintStatus::MenungguVerifikasi;
    }

    /**
     * Assign the complaint to a field officer and start handling it.
     *
     * Status bergerak otomatis Pending -> Diproses, sehingga petugas langsung
     * bisa bekerja tanpa admin harus mengubah status secara manual.
     */
    public function assignTo(User $officer, User $actor): void
    {
        if (! in_array($this->status, [ComplaintStatus::Pending, ComplaintStatus::Diproses], true)) {
            throw new InvalidArgumentException('Hanya pengaduan berstatus Pending atau Diproses yang dapat ditugaskan.');
        }

        if ($officer->role !== UserRole::Petugas) {
            throw new InvalidArgumentException('Pengaduan hanya dapat ditugaskan kepada petugas lapangan.');
        }

        if ($officer->district_id !== $this->district_id) {
            throw new InvalidArgumentException('Petugas harus berasal dari kecamatan yang sama dengan lokasi pengaduan.');
        }

        DB::transaction(function () use ($officer, $actor): void {
            $this->assigned_officer_id = $officer->id;
            $this->assigned_at = now();
            $this->field_result_submitted_at = null;
            $this->verified_by = null;
            $this->verified_at = null;

            $this->recordStatusChange(
                ComplaintStatus::Diproses,
                $actor,
                "Ditugaskan kepada petugas lapangan {$officer->name}.",
                true,
                $officer,
            );
        });
    }

    /**
     * The field officer submits proof of work; the district admin now audits it.
     *
     * Status bergerak otomatis Diproses -> Menunggu Verifikasi.
     */
    public function submitFieldResult(User $officer, string $note): void
    {
        if ($this->assigned_officer_id !== $officer->id) {
            throw new InvalidArgumentException('Pengaduan ini bukan tugas Anda.');
        }

        if (! $this->status->canFieldTransitionTo(ComplaintStatus::MenungguVerifikasi)) {
            throw new InvalidArgumentException('Hasil kerja hanya dapat dikirim saat pengaduan berstatus Diproses.');
        }

        DB::transaction(function () use ($officer, $note): void {
            $this->field_result_submitted_at = now();

            $this->recordStatusChange(
                ComplaintStatus::MenungguVerifikasi,
                $officer,
                $note,
                true,
            );
        });
    }

    /**
     * The district admin accepts the field result and closes the complaint.
     */
    public function verifyBy(User $admin, ?string $note = null, bool $isPublicNote = true): void
    {
        $this->ensureAwaitingVerification('Hasil kerja hanya dapat diverifikasi saat status Menunggu Verifikasi.');

        DB::transaction(function () use ($admin, $note, $isPublicNote): void {
            $this->verified_by = $admin->id;
            $this->verified_at = now();

            $this->recordStatusChange(
                ComplaintStatus::Selesai,
                $admin,
                $note ?? 'Hasil kerja lapangan telah diperiksa dan sesuai.',
                $isPublicNote,
            );
        });
    }

    /**
     * The district admin rejects the field result and sends it back for revision.
     */
    public function rejectFieldResultBy(User $admin, string $reason): void
    {
        $this->ensureAwaitingVerification('Hasil kerja hanya dapat dikembalikan saat status Menunggu Verifikasi.');

        if (trim($reason) === '') {
            throw new InvalidArgumentException('Alasan revisi wajib diisi.');
        }

        DB::transaction(function () use ($admin, $reason): void {
            $this->field_result_submitted_at = null;
            $this->verified_by = null;
            $this->verified_at = null;

            $this->recordStatusChange(
                ComplaintStatus::Diproses,
                $admin,
                "Perlu revisi: {$reason}",
                true,
            );
        });
    }

    /**
     * Guard shared by the verification actions.
     */
    private function ensureAwaitingVerification(string $message): void
    {
        if (! $this->isAwaitingVerification()) {
            throw new InvalidArgumentException($message);
        }
    }

    public function isEscalated(): bool
    {
        return $this->escalated_at !== null && ! $this->status->isFinal();
    }

    /**
     * Four public progress steps for the tracking page. A rejected or cancelled complaint ends
     * after its last reached step with one red/grey step instead of the remaining ones.
     *
     * @return list<array{key: string, label: string, state: string, at: ?Carbon}>
     */
    public function trackingSteps(): array
    {
        $steps = [
            ['key' => 'masuk', 'label' => 'Masuk', 'at' => $this->created_at, 'reached' => true],
            ['key' => 'verifikasi', 'label' => 'Verifikasi', 'at' => $this->assigned_at, 'reached' => $this->assigned_at !== null],
            ['key' => 'ditangani', 'label' => 'Ditangani', 'at' => $this->field_result_submitted_at, 'reached' => $this->field_result_submitted_at !== null],
            ['key' => 'selesai', 'label' => 'Selesai', 'at' => $this->status === ComplaintStatus::Selesai ? $this->resolved_at : null, 'reached' => $this->status === ComplaintStatus::Selesai],
        ];
        $withoutReached = fn (array $step, string $state): array => ['key' => $step['key'], 'label' => $step['label'], 'state' => $state, 'at' => $step['at']];

        if (in_array($this->status, [ComplaintStatus::Ditolak, ComplaintStatus::Dibatalkan], true)) {
            $isRejected = $this->status === ComplaintStatus::Ditolak;
            $reached = array_filter($steps, fn (array $step): bool => $step['reached']);

            return [
                ...array_map(fn (array $step): array => $withoutReached($step, 'done'), array_values($reached)),
                [
                    'key' => $this->status->value,
                    'label' => $isRejected ? 'Ditolak' : 'Dibatalkan',
                    'state' => $isRejected ? 'rejected' : 'cancelled',
                    'at' => $this->statusHistories()->where('to_status', $this->status)->latest()->first()?->created_at ?? $this->resolved_at ?? $this->updated_at,
                ],
            ];
        }

        $currentIndex = match ($this->status) {
            ComplaintStatus::Pending => 0,
            ComplaintStatus::Diproses => 2,
            ComplaintStatus::MenungguVerifikasi => 3,
            default => count($steps),
        };

        return array_map(fn (array $step, int $index): array => $withoutReached(
            $step,
            $index < $currentIndex ? 'done' : ($index === $currentIndex ? 'current' : 'upcoming'),
        ), $steps, array_keys($steps));
    }

    /**
     * Build the next ticket code for the current year, e.g. WDL-2026-000123.
     */
    public static function nextTicketCode(): string
    {
        $prefix = 'WDL-'.now()->year.'-';

        $lastCode = static::withTrashed()
            ->where('ticket_code', 'like', $prefix.'%')
            ->orderByDesc('ticket_code')
            ->value('ticket_code');

        $nextNumber = $lastCode === null ? 1 : ((int) substr($lastCode, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Add the configured number of working days (Mon-Fri) to a moment.
     */
    public static function calculateDueAt(Carbon $from): Carbon
    {
        return $from->copy()->addWeekdays(config('wadulin.sla_working_days'));
    }

    /**
     * Move the complaint to a new status and record it in the audit trail.
     */
    public function transitionTo(ComplaintStatus $target, User $actor, ?string $note = null, bool $isPublicNote = true): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw new InvalidArgumentException("Transisi status {$this->status->value} ke {$target->value} tidak diizinkan.");
        }

        $this->recordStatusChange($target, $actor, $note, $isPublicNote);
    }

    /**
     * Let the reporter withdraw a complaint that no officer has picked up yet.
     */
    public function cancelBy(User $reporter, ?string $reason = null): void
    {
        if ($this->status !== ComplaintStatus::Pending) {
            throw new InvalidArgumentException('Hanya pengaduan berstatus Pending yang dapat dibatalkan.');
        }

        $this->recordStatusChange(ComplaintStatus::Dibatalkan, $reporter, $reason, true);
    }

    /**
     * Persist a status change together with its audit trail entry.
     */
    private function recordStatusChange(
        ComplaintStatus $target,
        User $actor,
        ?string $note,
        bool $isPublicNote,
        ?User $assignedOfficer = null,
    ): void {
        DB::transaction(function () use ($target, $actor, $note, $isPublicNote, $assignedOfficer): void {
            $fromStatus = $this->status;

            $this->status = $target;

            if ($target->isFinal()) {
                $this->resolved_at = now();
                $this->escalated_at = null;
            }

            $this->save();

            $this->statusHistories()->create([
                'changed_by' => $actor->id,
                'assigned_officer_id' => $assignedOfficer?->id,
                'from_status' => $fromStatus,
                'to_status' => $target,
                'note' => $note,
                'is_public' => $isPublicNote,
            ]);
        });
    }

    /**
     * Hand the complaint over to another district and restart its SLA.
     */
    public function disposeTo(District $targetDistrict, User $actor, string $reason): void
    {
        if ($targetDistrict->is($this->district)) {
            throw new InvalidArgumentException('Kecamatan tujuan sama dengan kecamatan saat ini.');
        }

        DB::transaction(function () use ($targetDistrict, $actor, $reason): void {
            $this->dispositions()->create([
                'from_district_id' => $this->district_id,
                'to_district_id' => $targetDistrict->id,
                'moved_by' => $actor->id,
                'reason' => $reason,
            ]);

            $this->district()->associate($targetDistrict);
            $this->due_at = static::calculateDueAt(now());
            $this->escalated_at = null;
            $this->save();
        });
    }
}
