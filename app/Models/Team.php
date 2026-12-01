<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Team extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'jabatan',
        'sosial_media',
        'foto',
        'status',
        'urutan',
    ];

    /**
     * Casting tipe data.
     *
     * Sosial media disimpan sebagai JSON di database
     * dan otomatis dikembalikan menjadi array.
     */
    protected $casts = [
        'sosial_media' => 'array',
    ];

    /**
     * URL foto anggota tim.
     */
    public function getFotoUrlAttribute(): string
    {
        if ($this->foto && Storage::disk('public')->exists($this->foto)) {
            return Storage::url($this->foto);
        }

        return asset('image/profile.png');
    }

    /**
     * Mengambil host sosial media.
     * Jika ada beberapa link, gunakan link pertama
     * untuk accessor ikon dan label.
     */
    private function sosialMediaHost(): string
    {
        $socialMedia = $this->sosial_media;

        if (is_array($socialMedia)) {
            $socialMedia = $socialMedia[0] ?? '';
        }

        if (!is_string($socialMedia)) {
            $socialMedia = '';
        }

        $host = parse_url(trim($socialMedia), PHP_URL_HOST) ?: '';

        return strtolower(
            preg_replace('/^www\./', '', $host)
        );
    }

    /**
     * Ikon Boxicons sesuai platform.
     */
    public function getSosialMediaIconAttribute(): string
    {
        $host = $this->sosialMediaHost();

        return match (true) {
            str_contains($host, 'instagram') => 'bxl-instagram',
            str_contains($host, 'linkedin') => 'bxl-linkedin',
            str_contains($host, 'github') => 'bxl-github',
            str_contains($host, 'facebook'),
            $host === 'fb.com' => 'bxl-facebook',
            str_contains($host, 'tiktok') => 'bxl-tiktok',
            str_contains($host, 'youtube'),
            $host === 'youtu.be' => 'bxl-youtube',
            str_contains($host, 'twitter'),
            $host === 'x.com' => 'bxl-twitter',
            str_contains($host, 'wa.me'),
            str_contains($host, 'whatsapp') => 'bxl-whatsapp',
            default => 'bx-link',
        };
    }

    /**
     * Label sosial media.
     */
    public function getSosialMediaLabelAttribute(): string
    {
        $host = $this->sosialMediaHost();

        return match (true) {
            str_contains($host, 'instagram') => 'Instagram',
            str_contains($host, 'linkedin') => 'LinkedIn',
            str_contains($host, 'github') => 'GitHub',
            str_contains($host, 'facebook'),
            $host === 'fb.com' => 'Facebook',
            str_contains($host, 'tiktok') => 'TikTok',
            str_contains($host, 'youtube'),
            $host === 'youtu.be' => 'YouTube',
            str_contains($host, 'twitter'),
            $host === 'x.com' => 'X',
            str_contains($host, 'wa.me'),
            str_contains($host, 'whatsapp') => 'WhatsApp',
            default => $host ?: 'Sosial Media',
        };
    }

    /**
     * Scope untuk mengambil anggota tim aktif.
     */
    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }
}