<?php

namespace App\Enums;

enum UserRole: string
{
    case Masyarakat = 'masyarakat';
    case Petugas = 'petugas';
    case AdminKecamatan = 'admin_kecamatan';
    case AdminKabupaten = 'admin_kabupaten';

    public function label(): string
    {
        return match ($this) {
            self::Masyarakat => 'Masyarakat',
            self::Petugas => 'Petugas Lapangan',
            self::AdminKecamatan => 'Admin Kecamatan',
            self::AdminKabupaten => 'Admin Kabupaten',
        };
    }

    /**
     * Route-name prefix of the admin panel for this role, if any.
     */
    public function panelPrefix(): ?string
    {
        return match ($this) {
            self::Petugas => 'petugas',
            self::AdminKecamatan => 'kecamatan',
            self::AdminKabupaten => 'kabupaten',
            self::Masyarakat => null,
        };
    }

    /**
     * Named route a user of this role lands on after logging in.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Masyarakat => 'dashboard',
            self::Petugas => 'petugas.beranda',
            self::AdminKecamatan => 'kecamatan.dashboard',
            self::AdminKabupaten => 'kabupaten.dashboard',
        };
    }

    /**
     * Is this role part of the officer (non-citizen) accounts?
     */
    public function isOfficer(): bool
    {
        return $this !== self::Masyarakat;
    }
}
