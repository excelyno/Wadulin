<?php

namespace App\Support;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Deret harian dan perbandingan periode untuk grafik dashboard admin. Hari dihitung dalam WIB;
 * semua angka lewat Complaint::visibleTo, jadi admin kecamatan hanya melihat kecamatannya.
 */
final class DashboardTrends
{
    public const PERIODS = [7, 30, 90];

    public const TIMEZONE = 'Asia/Jakarta';

    private const SPARKLINE_DAYS = 14;

    public function __construct(private User $user, private int $days) {}

    public static function periodFrom(?string $input): int
    {
        return in_array((int) $input, self::PERIODS, true) && (string) (int) $input === $input ? (int) $input : 30;
    }

    /**
     * @return array{labels: list<string>, masuk: list<int>, selesai: list<int>}
     */
    public function daily(): array
    {
        return [
            'labels' => array_map(fn (Carbon $day): string => $day->translatedFormat('d M'), $this->dayRange($this->days)),
            'masuk' => $this->perDay('created_at', $this->days),
            'selesai' => $this->perDay('resolved_at', $this->days, $this->resolved()),
        ];
    }

    /**
     * @return array{total: list<int>, selesai: list<int>, eskalasi: list<int>, overdue: list<int>}
     */
    public function sparklines(): array
    {
        return [
            'total' => $this->perDay('created_at', self::SPARKLINE_DAYS),
            'selesai' => $this->perDay('resolved_at', self::SPARKLINE_DAYS, $this->resolved()),
            'eskalasi' => $this->perDay('escalated_at', self::SPARKLINE_DAYS),
            'overdue' => $this->perDay('due_at', self::SPARKLINE_DAYS, $this->overdue()),
        ];
    }

    /**
     * Persen perubahan periode sekarang dibanding periode sebelumnya yang sama panjang; null bila sebelumnya 0.
     *
     * @return array{total: ?int, selesai: ?int, eskalasi: ?int, overdue: ?int}
     */
    public function changes(): array
    {
        $series = [
            'total' => ['created_at', null],
            'selesai' => ['resolved_at', $this->resolved()],
            'eskalasi' => ['escalated_at', null],
            'overdue' => ['due_at', $this->overdue()],
        ];

        return array_map(function (array $definition): ?int {
            [$column, $scope] = $definition;
            $counts = $this->perDay($column, $this->days * 2, $scope);
            $previous = array_sum(array_slice($counts, 0, $this->days));
            $current = array_sum(array_slice($counts, $this->days));

            return $previous === 0 ? null : (int) round(($current - $previous) / $previous * 100);
        }, $series);
    }

    /**
     * Jumlah aduan per status (tanpa Dibatalkan) yang masuk dalam periode.
     *
     * @return array<string, int>
     */
    public function statusBreakdown(): array
    {
        $counts = $this->complaints()
            ->where('created_at', '>=', $this->dayRange($this->days)[0]->copy()->utc())
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $breakdown = [];
        foreach (ComplaintStatus::cases() as $status) {
            if ($status !== ComplaintStatus::Dibatalkan) {
                $breakdown[$status->value] = (int) ($counts[$status->value] ?? 0);
            }
        }

        return $breakdown;
    }

    /**
     * Hitungan per hari WIB untuk satu kolom waktu, hari terakhir = hari ini; hari kosong bernilai 0.
     *
     * @param  (Closure(Builder<Complaint>): void)|null  $scope
     * @return list<int>
     */
    private function perDay(string $column, int $days, ?Closure $scope = null): array
    {
        $range = $this->dayRange($days);
        $query = $this->complaints()
            ->whereNotNull($column)
            ->where($column, '>=', $range[0]->copy()->utc())
            ->where($column, '<', end($range)->copy()->addDay()->utc());
        if ($scope) {
            $scope($query);
        }

        // shortcut: mengambil satu kolom waktu lalu mengelompokkan di PHP agar hari WIB benar di SQLite maupun MySQL; pindah ke GROUP BY dengan konversi zona bila aduan per 90 hari mencapai ratusan ribu.
        $perDate = $query->toBase()->pluck($column)
            ->countBy(fn (string $timestamp): string => Carbon::parse($timestamp, 'UTC')->timezone(self::TIMEZONE)->toDateString());

        return array_map(fn (Carbon $day): int => (int) ($perDate[$day->toDateString()] ?? 0), $range);
    }

    /**
     * @return list<Carbon>
     */
    private function dayRange(int $days): array
    {
        $today = now(self::TIMEZONE)->startOfDay();

        return array_map(fn (int $offset): Carbon => $today->copy()->subDays($offset), range($days - 1, 0));
    }

    /**
     * @return Builder<Complaint>
     */
    private function complaints(): Builder
    {
        return Complaint::query()->visibleTo($this->user);
    }

    /**
     * @return Closure(Builder<Complaint>): void
     */
    private function resolved(): Closure
    {
        return fn (Builder $query) => $query->where('status', ComplaintStatus::Selesai);
    }

    /**
     * @return Closure(Builder<Complaint>): void
     */
    private function overdue(): Closure
    {
        return fn (Builder $query) => $query->whereIn('status', ComplaintStatus::open())->where('due_at', '<', now());
    }
}
