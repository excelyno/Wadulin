<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Pending = 'pending';
    case Diproses = 'diproses';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Diproses => 'Diproses',
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Final statuses can never change again.
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Selesai, self::Ditolak, self::Dibatalkan], true);
    }

    /**
     * Statuses an officer may move a complaint to from the current status.
     *
     * Catatan: `menunggu_verifikasi` sengaja TIDAK bisa dicapai dari sini.
     * Hanya petugas lapangan yang boleh mengirim hasil kerja, lewat
     * Complaint::submitFieldResult().
     *
     * @return list<self>
     */
    public function officerTransitions(): array
    {
        return match ($this) {
            // Diproses hanya lewat penugasan petugas, agar selalu ada yang mengerjakan.
            self::Pending => [self::Ditolak],
            self::Diproses => [self::Ditolak],
            self::MenungguVerifikasi => [],
            default => [],
        };
    }

    /**
     * Statuses a field officer may move a complaint to from the current status.
     *
     * @return list<self>
     */
    public function fieldTransitions(): array
    {
        return match ($this) {
            self::Diproses => [self::MenungguVerifikasi],
            default => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->officerTransitions(), true);
    }

    public function canFieldTransitionTo(self $target): bool
    {
        return in_array($target, $this->fieldTransitions(), true);
    }

    /**
     * Statuses that still count against the SLA.
     *
     * `menunggu_verifikasi` tidak dihitung: tugas petugas sudah selesai dan
     * pengaduan sedang menunggu audit admin kecamatan.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Diproses];
    }

    /**
     * Statuses that guests may see on the public map.
     *
     * @return list<self>
     */
    public static function publicMap(): array
    {
        return [self::Pending, self::Diproses, self::MenungguVerifikasi, self::Selesai];
    }

    /**
     * Human readable label for guests on the public map.
     */
    public function publicLabel(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            default => $this->label(),
        };
    }

    /** Hex color for map markers. */
    public function hexColor(): string
    {
        return match ($this) {
            self::Pending => '#B45309',
            self::Diproses => '#1D4ED8',
            self::MenungguVerifikasi => '#7C3AED',
            self::Selesai => '#15803D',
            self::Ditolak => '#B91C1C',
            self::Dibatalkan => '#475569',
        };
    }
}
