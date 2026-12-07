<?php

/**
 * Verifikasi end-to-end alur "petugas lapangan + audit admin kecamatan".
 *
 * Memakai Guzzle langsung (bukan Laravel HTTP client) karena wrapper Laravel
 * membuang body multipart ketika ->withHeaders() dipanggil setelah ->asMultipart().
 *
 * Jalankan (butuh server di port 8899):
 *   1) php artisan serve --port=8899
 *   2) php tests/Manual/e2e_check.php
 */

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\District;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Contracts\Console\Kernel;

$base = 'http://127.0.0.1:8899';
$ok = 0;
$fail = 0;

function check(string $label, bool $passed, string $detail = ''): void
{
    global $ok, $fail;
    $passed ? $ok++ : $fail++;
    echo str_pad($label, 34).': '.($passed ? 'OK' : 'GAGAL').($detail !== '' ? ' — '.$detail : '')."\n";
}

function token_from(string $body): string
{
    if (preg_match('/name="csrf-token" content="([^"]+)"/', $body, $m)) {
        return $m[1];
    }
    if (preg_match('/name="_token" value="([^"]+)"/', $body, $m)) {
        return $m[1];
    }

    return '';
}

function session(string $base, string $email, string $password): Client
{
    $client = new Client(['cookies' => new CookieJar, 'allow_redirects' => false, 'http_errors' => false]);

    $loginPage = (string) $client->get($base.'/login')->getBody();
    $client->post($base.'/login', [
        'form_params' => ['_token' => token_from($loginPage), 'email' => $email, 'password' => $password],
    ]);

    return $client;
}

function get(Client $client, string $url): array
{
    $res = $client->get($url);

    return [$res->getStatusCode(), (string) $res->getBody()];
}

/**
 * Kirim form multipart dan kembalikan [status, body].
 */
function submitFull(Client $client, string $url, array $form, array $files = []): array
{
    $multipart = [];
    foreach ($form as $name => $value) {
        $multipart[] = ['name' => $name, 'contents' => $value];
    }
    foreach ($files as $name => $path) {
        $multipart[] = [
            'name' => $name,
            'contents' => fopen($path, 'r'),
            'filename' => basename($path),
            'headers' => ['Content-Type' => 'image/jpeg'],
        ];
    }

    $res = $client->post($url, ['multipart' => $multipart]);

    return [$res->getStatusCode(), (string) $res->getBody(), $res->getHeaderLine('Location')];
}

/**
 * Sama seperti submitFull, tetapi untuk form method PATCH (spoofed).
 */
function patchFull(Client $client, string $url, array $form): array
{
    $res = $client->post($url, [
        'form_params' => [...$form, '_method' => 'PATCH'],
    ]);

    return [$res->getStatusCode(), (string) $res->getBody(), $res->getHeaderLine('Location')];
}

function submit(Client $client, string $url, array $form, array $files = []): int
{
    $multipart = [];
    foreach ($form as $name => $value) {
        $multipart[] = ['name' => $name, 'contents' => $value];
    }
    foreach ($files as $name => $path) {
        $multipart[] = [
            'name' => $name,
            'contents' => fopen($path, 'r'),
            'filename' => basename($path),
            'headers' => ['Content-Type' => 'image/jpeg'],
        ];
    }

    return $client->post($url, ['multipart' => $multipart])->getStatusCode();
}

function patch(Client $client, string $url, array $form): int
{
    return $client->post($url, [
        'form_params' => [...$form, '_method' => 'PATCH'],
    ])->getStatusCode();
}

echo "=== PERSIAPAN ===\n";
$patrang = District::where('name', 'Patrang')->firstOrFail();
$adminKec = User::where('email', 'patrang@wadulin.test')->firstOrFail();
$lapangan = User::where('email', 'lapangan.patrang@wadulin.test')->firstOrFail();
$warga = User::where('email', 'warga@wadulin.test')->firstOrFail();
echo "admin kecamatan : {$adminKec->name}\n";
echo "petugas lapangan: {$lapangan->name} (role {$lapangan->role->value})\n";

$complaint = Complaint::factory()->create([
    'district_id' => $patrang->id,
    'user_id' => $warga->id,
    'status' => ComplaintStatus::Pending,
]);
$complaint->statusHistories()->create([
    'changed_by' => $warga->id,
    'from_status' => null,
    'to_status' => ComplaintStatus::Pending,
]);
$ticket = $complaint->ticket_code;
echo "pengaduan uji   : {$ticket} (status {$complaint->status->value})\n\n";

$admin = session($base, 'patrang@wadulin.test', 'password');
$petugas = session($base, 'lapangan.patrang@wadulin.test', 'password');

echo "=== LANGKAH 1: ADMIN KECAMATAN MENUGASKAN PETUGAS ===\n";
[$status, $body] = get($admin, "$base/kecamatan/pengaduan/{$ticket}");
check('Admin buka detail', $status === 200);
check('Panel penugasan tampil', str_contains($body, 'Tugaskan petugas lapangan'));

$code = submitFull($admin, "$base/kecamatan/pengaduan/{$ticket}/tugaskan", [
    '_token' => token_from($body),
    'assigned_officer_id' => $lapangan->id,
]);
$complaint->refresh();
check('Penugasan diterima', $code[0] === 302);
check('Status otomatis Diproses', $complaint->status === ComplaintStatus::Diproses, $complaint->status->value);
check('assigned_officer_id terisi', $complaint->assigned_officer_id === $lapangan->id);
check('Notification petugas terkirim', $lapangan->notifications()->count() > 0);

echo "\n=== LANGKAH 2: PETUGAS LAPANGAN MENGERJAKAN TUGAS ===\n";
[$status, $body] = get($petugas, "$base/petugas");
check('Beranda petugas terbuka', $status === 200);
check('Sapaan petugas tampil', str_contains($body, 'Halo,'));

[$status, $body] = get($petugas, "$base/petugas/tugas");
check('Daftar tugas terbuka', $status === 200);
check('Tiket muncul di daftar', str_contains($body, $ticket));

[$status, $body] = get($petugas, "$base/petugas/tugas/{$ticket}");
check('Detail tugas terbuka', $status === 200);
check('Form kirim hasil tampil', str_contains($body, 'Kirim hasil kerja'));
$taskToken = token_from($body);

echo "\n=== LANGKAH 3: BATASAN HAK AKSES ===\n";
[$status] = get($petugas, "$base/kecamatan/pengaduan");
check('Petugas ditolak dari panel admin', $status === 403, "HTTP {$status}");

$bypass = patchFull($petugas, "$base/kecamatan/pengaduan/{$ticket}/status", [
    '_token' => token_from(get($petugas, "$base/petugas/tugas")[1]),
    'status' => 'selesai',
]);
check('Petugas tak bisa set Selesai', $bypass[0] === 403, "HTTP {$bypass[0]}");
check('Status tetap Diproses', $complaint->refresh()->status === ComplaintStatus::Diproses);

$otherOfficer = User::factory()->petugas($patrang)->create();
$foreign = Complaint::factory()->assignedTo($otherOfficer)->create(['district_id' => $patrang->id]);
[$status] = get($petugas, "$base/petugas/tugas/{$foreign->ticket_code}");
check('Tugas petugas lain ditolak', $status === 403, "HTTP {$status}");

echo "\n=== LANGKAH 4: PETUGAS KIRIM BUKTI HASIL KERJA ===\n";
// Tanpa foto -> harus ditolak: status tetap, tidak ada foto tersimpan.
// Laravel membalas 302 redirect-back + flash error (bukan 422), jadi yang
// diperiksa adalah efek sampingnya, bukan kode HTTP-nya.
$before = $complaint->status;
$photoCountBefore = $complaint->attachments()->where('type', 'hasil')->count();
submitFull($petugas, "$base/petugas/tugas/{$ticket}/hasil", [
    '_token' => $taskToken,
    'field_note' => 'Pekerjaan sudah selesai dikerjakan.',
]);
$complaint->refresh();
check('Submit tanpa foto ditolak', $complaint->status === $before, "status tetap {$complaint->status->value}");
check('Tidak ada foto tersimpan', $complaint->attachments()->where('type', 'hasil')->count() === $photoCountBefore);

// Dengan foto -> berhasil.
$tmp = tempnam(sys_get_temp_dir(), 'wdl').'.jpg';
file_put_contents($tmp, base64_decode(
    '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0a'.
    'HBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAHwAAAQUBAQEB'.
    'AQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE'.
    '1FhJxKBsRVGh0cM8f/aAAwDAQACEQMRAD8A0vhX/9k='
));

$taskToken = token_from(get($petugas, "$base/petugas/tugas/{$ticket}")[1]);
$withPhoto = submitFull($petugas, "$base/petugas/tugas/{$ticket}/hasil", [
    '_token' => $taskToken,
    'field_note' => 'Lubang sudah ditambal aspal dan permukaan jalan rata kembali.',
], ['photos[]' => $tmp]);

$complaint->refresh();
check('Submit dengan foto diterima', $withPhoto[0] === 302, "HTTP {$withPhoto[0]}");
check('Status Menunggu Verifikasi', $complaint->status === ComplaintStatus::MenungguVerifikasi, $complaint->status->value);
check('Foto hasil tersimpan', $complaint->attachments()->where('type', 'hasil')->count() === 1);
check('Waktu submit tercatat', $complaint->field_result_submitted_at !== null);
check('Admin kecamatan dinotifikasi', $adminKec->notifications()->count() > 0);

echo "\n=== LANGKAH 5: ADMIN KECAMATAN MENGAUDIT ===\n";
[$status, $body] = get($admin, "$base/kecamatan/pengaduan/{$ticket}");
check('Detail admin terbuka', $status === 200);
check('Panel audit tampil', str_contains($body, 'Audit hasil kerja lapangan'));
check('Nama petugas tampil', str_contains($body, $lapangan->name));

$verify = patchFull($admin, "$base/kecamatan/pengaduan/{$ticket}/verifikasi", [
    '_token' => token_from($body),
    'action' => 'terima',
]);
$complaint->refresh();
check('Verifikasi diterima', $verify[0] === 302, "HTTP {$verify[0]}");
check('Status menjadi Selesai', $complaint->status === ComplaintStatus::Selesai, $complaint->status->value);
check('verified_by terisi', $complaint->verified_by === $adminKec->id);
check('resolved_at terisi', $complaint->resolved_at !== null);

echo "\n=== LANGKAH 6: WARGA MELIHAT HASIL ===\n";
$wargaClient = session($base, 'warga@wadulin.test', 'password');
[$status, $body] = get($wargaClient, "$base/lacak?kode={$ticket}");
check('Halaman lacak terbuka', $status === 200);
check('Status Selesai tampil', str_contains($body, 'Selesai'));

[$status, $body] = get($wargaClient, "$base/dashboard");
check('Notifikasi warga tampil', str_contains($body, 'selesai dan diverifikasi'));

echo "\n=== LANGKAH 7: ALUR REVISI ===\n";
$revisi = Complaint::factory()->menungguVerifikasi($lapangan)->create(['district_id' => $patrang->id]);
[$status, $body] = get($admin, "$base/kecamatan/pengaduan/{$revisi->ticket_code}");

patchFull($admin, "$base/kecamatan/pengaduan/{$revisi->ticket_code}/verifikasi", [
    '_token' => token_from($body),
    'action' => 'revisi',
]);
$revisi->refresh();
check('Revisi tanpa alasan ditolak', $revisi->status === ComplaintStatus::MenungguVerifikasi, "status {$revisi->status->value}");

[$status, $body] = get($admin, "$base/kecamatan/pengaduan/{$revisi->ticket_code}");
$withReason = patchFull($admin, "$base/kecamatan/pengaduan/{$revisi->ticket_code}/verifikasi", [
    '_token' => token_from($body),
    'action' => 'revisi',
    'note' => 'Foto hasil kurang jelas, mohon ulangi dari sudut berbeda.',
]);
$revisi->refresh();
check('Revisi dengan alasan diterima', $withReason[0] === 302, "HTTP {$withReason[0]}");
check('Status kembali Diproses', $revisi->status === ComplaintStatus::Diproses, $revisi->status->value);
check('Waktu submit direset', $revisi->field_result_submitted_at === null);

echo "\n=== LANGKAH 8: PETA PUBLIK & MASTER DATA ===\n";
$feed = json_decode((string) (new Client(['http_errors' => false]))->get($base.'/peta/data')->getBody(), true);
$statuses = collect($feed['markers'] ?? [])->pluck('status')->unique()->values()->all();
check('Feed peta memuat status baru', in_array('menunggu_verifikasi', $statuses, true), implode(',', $statuses));

$kabupaten = session($base, 'kabupaten@wadulin.test', 'password');
[$status, $body] = get($kabupaten, "$base/kabupaten/petugas");
check('Halaman petugas kabupaten', $status === 200);
check('Role Petugas Lapangan tampil', str_contains($body, 'Petugas Lapangan'));

echo "\n=== LANGKAH 9: MIDDLEWARE UNTUK TAMU ===\n";
$guest = new Client(['cookies' => new CookieJar, 'allow_redirects' => false, 'http_errors' => false]);
$res = $guest->get($base.'/petugas');
check('Tamu diarahkan ke login', $res->getStatusCode() === 302 && str_contains($res->getHeaderLine('Location'), 'login'),
    'HTTP '.$res->getStatusCode().' -> '.$res->getHeaderLine('Location'));

@unlink($tmp);

echo "\n=== HASIL AKHIR: {$ok} OK, {$fail} GAGAL ===\n";
exit($fail === 0 ? 0 : 1);
