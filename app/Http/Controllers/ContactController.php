<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ContactController extends Controller
{
    /**
     * Menerima form Contact publik.
     * Route dilindungi throttle:3,10 (maksimal 3 request per 10 menit per IP).
     */
    public function send(Request $request)
    {
        // Honeypot: pengguna normal tidak akan melihat atau mengisi kolom ini.
        if (trim((string) $request->input('website', '')) !== '') {
            return response()->json([
                'message' => 'Permintaan tidak valid.',
            ], 422);
        }

        // Token dibuat saat halaman Contact dirender dan disimpan di session Laravel.
        $submittedToken = $request->input('_contact_token');
        $sessionToken = $request->session()->get('contact_form_token');
        $startedAt = (int) $request->session()->get('contact_form_started_at', 0);
        $age = $startedAt > 0 ? now()->timestamp - $startedAt : 0;

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken) ||
            $startedAt === 0 ||
            $age < 2 ||
            $age > 1800
        ) {
            return response()->json([
                'message' => 'Sesi formulir tidak valid atau sudah kedaluwarsa. Muat ulang halaman Contact lalu coba kembali.',
            ], 419);
        }

        $validated = $request->validate([
            'name'    => ['required', 'string', 'min:2', 'max:100'],
            'address' => ['required', 'string', 'min:3', 'max:255'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'address.required' => 'Alamat wajib diisi.',
            'address.min' => 'Alamat minimal 3 karakter.',
            'address.max' => 'Alamat maksimal 255 karakter.',
            'message.required' => 'Pesan wajib diisi.',
            'message.min' => 'Pesan minimal 5 karakter.',
            'message.max' => 'Pesan maksimal 2.000 karakter.',
        ]);

        // Turnstile bersifat opsional. Aktif otomatis jika kedua key di config tersedia.
        if (config('contact.turnstile.enabled')) {
            $turnstileToken = $request->input('cf-turnstile-response');

            if (!is_string($turnstileToken) || $turnstileToken === '' || strlen($turnstileToken) > 2048) {
                return response()->json([
                    'message' => 'Silakan selesaikan verifikasi keamanan terlebih dahulu.',
                ], 422);
            }

            try {
                $verification = Http::asForm()
                    ->timeout(8)
                    ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                        'secret'   => config('contact.turnstile.secret_key'),
                        'response' => $turnstileToken,
                        'remoteip' => $request->ip(),
                    ]);

                $verificationData = $verification->json();
                $validTurnstile = $verification->successful()
                    && is_array($verificationData)
                    && ($verificationData['success'] ?? false) === true
                    && ($verificationData['action'] ?? null) === 'contact'
                    && strtolower((string) ($verificationData['hostname'] ?? '')) === strtolower($request->getHost());

                if (!$validTurnstile) {
                    return response()->json([
                        'message' => 'Verifikasi keamanan gagal. Silakan ulangi pemeriksaan lalu kirim kembali.',
                    ], 422);
                }
            } catch (\Throwable $exception) {
                report($exception);

                // Fail closed: jangan teruskan pesan bila layanan verifikasi tidak dapat diperiksa.
                return response()->json([
                    'message' => 'Layanan verifikasi keamanan sedang tidak tersedia. Silakan coba kembali.',
                ], 503);
            }
        }

        $setting = SiteSetting::current();
        $rawNumber = preg_replace('/\D+/', '', (string) ($setting->wa_number ?? ''));

        if ($rawNumber === '') {
            $whatsappNumber = '6287762166795';
        } elseif (str_starts_with($rawNumber, '62')) {
            $whatsappNumber = $rawNumber;
        } elseif (str_starts_with($rawNumber, '0')) {
            $whatsappNumber = '62' . substr($rawNumber, 1);
        } else {
            $whatsappNumber = '62' . $rawNumber;
        }

        $name = trim($validated['name']);
        $address = trim($validated['address']);
        $message = trim($validated['message']);

        $whatsappMessage = implode("\n", [
            'Halo Tim *PT Astabrata Teknologi*,',
            '',
            'Saya ingin menyampaikan pesan melalui formulir kontak di website Anda, dengan rincian sebagai berikut:',
            '',
            '*Nama Lengkap :* ' . $name,
            '*Alamat :* ' . $address,
            '',
            '*Isi Pesan :*',
            $message,
            '',
            'Mohon tanggapan dan informasi lebih lanjut dari tim Bapak/Ibu. Terima kasih atas perhatiannya.',
            '',
            'Salam hormat,',
            $name,
        ]);

        // Token lama dikonsumsi; token baru disiapkan agar form dapat dipakai lagi setelah popup ditutup.
        $nextToken = Str::random(64);
        $request->session()->put('contact_form_token', $nextToken);
        $request->session()->put('contact_form_started_at', now()->timestamp);

        return response()->json([
            'success' => true,
            'message' => 'Pemeriksaan berhasil. Silakan lanjutkan melalui WhatsApp.',
            'whatsapp_url' => 'https://wa.me/' . $whatsappNumber . '?text=' . urlencode($whatsappMessage),
            'next_token' => $nextToken,
        ]);
    }
}
