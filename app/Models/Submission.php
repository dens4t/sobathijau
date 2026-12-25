<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

final class Submission extends Model
{
    private const SENSITIVE_TOKENS = ['nik', 'kontak', 'telepon', 'telp', 'whatsapp', 'no_hp', '_wa'];

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'formData' => 'array',
        'timeline' => 'array',
    ];

    protected static function booted(): void
    {
        // Exclude legacy fixtures from operational queries without removing stored records.
        self::addGlobalScope('operational', static function (Builder $query): void {
            $query->whereNot(static function (Builder $demo): void {
                $demo->where('serviceId', 'magang')->whereIn('id', [
                    'SH-MG-2026-001', 'SH-MG-2026-002', 'SH-MG-2026-003', 'SH-MG-2026-004',
                ]);
            });
        });

        // Hapus notifikasi yatim + berkas lampiran saat berkas dihapus (data hygiene).
        self::deleting(static function (Submission $sub): void {
            AppNotification::where('submissionId', $sub->id)->delete();

            $lampiran = is_array($sub->formData) ? ($sub->formData['lampiran'] ?? null) : null;
            if (is_array($lampiran) && isset($lampiran['id'])) {
                $disk = Storage::disk('local');
                foreach ($disk->files('uploads') as $f) {
                    if (str_starts_with(basename($f), $lampiran['id'].'.')) {
                        $disk->delete($f);
                    }
                }
                foreach ([storage_path('app/uploads'), storage_path('app/private/uploads')] as $dir) {
                    foreach (glob($dir.'/'.$lampiran['id'].'.*') ?: [] as $f) {
                        @unlink($f);
                    }
                }
            }
        });
    }

    /**
     * Sembunyikan nilai sensitif (NIK, kontak) untuk respons publik.
     * Admin tetap mendapat data penuh lewat endpoint ber-token.
     *
     * @return array<string, mixed>
     */
    public function maskedFormData(): array
    {
        $formData = (array) $this->formData;

        foreach ($formData as $key => $value) {
            $k = mb_strtolower((string) $key);
            $sensitive = in_array($k, ['hp', 'wa'], true)
                || str_contains($k, 'nik')
                || str_contains($k, 'kontak')
                || str_contains($k, 'telepon')
                || str_contains($k, 'telp')
                || str_contains($k, 'whatsapp')
                || str_contains($k, 'no_hp')
                || str_contains($k, '_wa');

            $isName = str_contains($k, 'nama') || str_contains($k, 'pemohon') || str_contains($k, 'pelapor');
            $isPrivate = $isName
                || str_contains($k, 'alamat')
                || str_contains($k, 'email')
                || str_contains($k, 'ktp')
                || str_contains($k, 'lahir');

            if ($sensitive && is_string($value) && $value !== '') {
                $formData[$key] = self::maskValue($value);
            } elseif ($isPrivate && is_string($value) && $value !== '') {
                $formData[$key] = $isName ? self::maskName($value) : self::maskValue($value);
            }
        }

        return $formData;
    }

    private static function maskValue(string $value): string
    {
        $len = mb_strlen($value);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        $head = max(2, (int) floor($len * 0.25));
        $tail = min(2, $len - $head);

        return mb_substr($value, 0, $head).str_repeat('*', $len - $head - $tail).mb_substr($value, -$tail);
    }

    public static function maskName(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $masked = array_map(static function (string $w): string {
            $len = mb_strlen($w);
            if ($len <= 2) {
                return str_repeat('*', $len);
            }

            return mb_substr($w, 0, 2).str_repeat('*', $len - 2);
        }, $words);

        return implode(' ', $masked);
    }

    /**
     * @return array<string, mixed>
     */
    public function forPublicTracking(): array
    {
        return [
            'id' => $this->id,
            'serviceId' => $this->serviceId,
            'serviceName' => $this->serviceName,
            'applicantName' => self::maskName((string) $this->applicantName),
            'status' => $this->status,
            'submittedAt' => $this->submittedAt,
            'timeline' => $this->timeline,
            'formData' => $this->maskedFormData(),
        ];
    }
}
