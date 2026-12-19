<?php

namespace Database\Seeders\Concerns;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pembantu seeder data contoh. Data yang sudah ada tidak diubah atau dihapus,
 * jadi semua seeder yang memakainya aman dijalankan berulang.
 */
trait SeedsDemoData
{
    /** @var array<string, Collection<int, User>> */
    private array $people = [];

    private function skipInProduction(): bool
    {
        if (app()->isProduction()) {
            $this->command?->warn('Dilewati: data contoh tidak boleh dibuat di production.');

            return true;
        }

        return false;
    }

    private function person(string $role, int $turn = 0): User
    {
        $people = $this->people[$role] ??= User::withStatus('active')->whereHas('roles', fn ($q) => $q->where('code', $role)->whereNull('user_roles.revoked_at'))->orderBy('id')->get();
        if ($people->isEmpty()) {
            throw new \RuntimeException("Belum ada akun dengan role {$role}. Jalankan dulu RoleAccountsSeeder.");
        }

        return $people[$turn % $people->count()];
    }

    /**
     * Buat data bila belum ada. Mengembalikan null bila sudah ada.
     *
     * @template T of Model
     *
     * @param  class-string<T>  $class
     * @param  array<string, mixed>  $unique
     * @param  array<string, mixed>  $data
     * @return T|null
     */
    private function createOnce(string $class, array $unique, array $data, ?\DateTimeInterface $at = null): ?Model
    {
        return $class::where($unique)->exists() ? null : $this->createAt($class, $unique + $data, $at);
    }

    /**
     * @template T of Model
     *
     * @param  class-string<T>  $class
     * @param  array<string, mixed>  $data
     * @return T
     */
    private function createAt(string $class, array $data, ?\DateTimeInterface $at = null): Model
    {
        $at = CarbonImmutable::instance($at ?? now());
        $model = new $class($data);
        $model->timestamps = false;
        $model->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        $model->timestamps = true;

        return $model;
    }

    /**
     * Lampirkan PDF contoh yang benar-benar bisa dibuka. Dilewati bila datanya sudah punya lampiran.
     *
     * @param  list<string>  $lines
     */
    private function attachPdf(Model $model, User $uploader, string $title, array $lines): void
    {
        if ($model->documents()->exists()) {
            return;
        }
        $pdf = $this->pdf([$title, '', ...$lines, '', 'Dokumen contoh untuk latihan, bukan dokumen resmi.']);
        $path = 'contoh/'.Str::kebab(class_basename($model)).'-'.$model->getKey().'.pdf';
        Storage::disk('local')->put($path, $pdf);
        $model->documents()->create([
            'title' => $title, 'disk' => 'local', 'path' => $path, 'original_filename' => Str::slug($title).'.pdf',
            'mime_type' => 'application/pdf', 'file_size_bytes' => strlen($pdf), 'uploaded_by_user_id' => $uploader->id,
        ]);
    }

    /** @param  list<string>  $lines */
    private function pdf(array $lines): string
    {
        $text = "BT /F1 12 Tf 60 780 Td 20 TL\n";
        foreach ($lines as $line) {
            $text .= '('.addcslashes(Str::ascii(Str::limit($line, 80)), '()\\').") Tj T*\n";
        }
        $text .= 'ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($text)." >>\nstream\n{$text}\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = '';
        foreach ($objects as $i => $object) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $start = strlen($pdf);

        return $pdf."xref\n0 6\n0000000000 65535 f \n{$offsets}trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$start}\n%%EOF\n";
    }
}
