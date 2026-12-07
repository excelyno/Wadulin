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
     * Does the path belong to the part of the app this role works in? Staff work
     * inside their own panel, citizens anywhere outside the staff panels.
     */
    public function worksIn(string $path): bool
    {
        $path = '/'.trim($path, '/');
        $isPanelOf = fn (self $role): bool => $role->panelPrefix() !== null
            && ($path === '/'.$role->panelPrefix() || str_starts_with($path, '/'.$role->panelPrefix().'/'));

        return $this->isOfficer() ? $isPanelOf($this) : ! array_any(self::cases(), $isPanelOf);
    }

    /**
     * Is this role part of the officer (non-citizen) accounts?
     */
    public function isOfficer(): bool
    {
        return $this !== self::Masyarakat;
    }
}
