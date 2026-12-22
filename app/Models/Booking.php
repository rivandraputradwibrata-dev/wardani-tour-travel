<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'code', 'user_id', 'status', 'package_slug', 'package_id', 'package_name', 'package_days',
        'price_per_pax', 'pax', 'service_id', 'date', 'nama', 'email', 'wa', 'catatan',
        'total',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    protected $casts = [
        'price_per_pax' => 'integer',
        'pax'           => 'integer',
        'date'          => 'date:Y-m-d',
        'total'         => 'integer',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    public static function generateCode(): string
    {
        do {
            $code = 'JN-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public static function statusLabels(): array
    {
        return [
            'menunggu_konfirmasi' => 'Menunggu konfirmasi',
            'konfirmasi'         => 'Konfirmasi',
            'lunas'              => 'Lunas',
            'dibatalkan'         => 'Dibatalkan',
        ];
    }

    /**
     * Status yang "di-normalisasi" — legacy data di DB otomatis
     * dipetakan ke salah satu dari 4 status baru, sehingga
     * tampilan & filter selalu konsisten.
     */
    public function effectiveStatus(): string
    {
        return self::normalizeStatus($this->status);
    }

    public function statusLabel(): string
    {
        $eff = $this->effectiveStatus();
        return self::statusLabels()[$eff] ?? $eff;
    }

    /** Status "menunggu tindakan admin" — dipakai KPI & filter. */
    public static function pendingStatuses(): array
    {
        return ['menunggu_konfirmasi'];
    }

    /** Status pembayaran selesai — dipakai KPI revenue. */
    public static function paidStatuses(): array
    {
        return ['lunas'];
    }

    /**
     * Mapping legacy → status baru. Dipakai untuk:
     *  - display: status lama di DB tampil dengan label yang benar
     *  - filter: saat filter status baru, baris legacy-nya ikut dihitung
     */
    private const LEGACY_MAP = [
        'belum_bayar'         => 'konfirmasi',
        'sudah_bayar'         => 'lunas',
        'menunggu_dp'         => 'konfirmasi',
        'menunggu_verifikasi' => 'konfirmasi',
        'dp_lunas'            => 'lunas',
        'selesai'             => 'lunas',
        'ditolak'             => 'dibatalkan',
    ];

    public static function normalizeStatus(?string $status): ?string
    {
        if ($status === null) return null;
        if (isset(self::statusLabels()[$status])) return $status;
        return self::LEGACY_MAP[$status] ?? $status;
    }

    /** Daftar status lama yang setara dengan $newStatus — untuk filter. */
    public static function legacyStatusesFor(string $newStatus): array
    {
        return array_values(array_keys(self::LEGACY_MAP, $newStatus));
    }

}
