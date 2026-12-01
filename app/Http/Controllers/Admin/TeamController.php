<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TeamController extends Controller
{
    /**
     * Menampilkan halaman kelola tim.
     */
    public function index()
    {
        $teams = Team::orderBy('urutan')
            ->orderBy('id')
            ->get();

        $totalAnggota = $teams->count();

        $aktif = $teams->where('status', 'aktif')->count();

        $nonaktif = $teams->where('status', 'nonaktif')->count();

        return view(
            'admin.pages.kelola-tim',
            compact('teams', 'totalAnggota', 'aktif', 'nonaktif')
        );
    }

    /**
     * Menambahkan anggota tim.
     */
    public function store(Request $request)
    {
        $validated = $this->validasi($request);

        // Status anggota baru otomatis aktif.
        $validated['status'] = 'aktif';

        // Upload foto.
        if ($request->hasFile('foto')) {
            $foto = $request->file('foto')->store('tim', 'public');

            if ($foto) {
                $validated['foto'] = $foto;
            }
        } else {
            unset($validated['foto']);
        }

        // Sosial media otomatis dikonversi menjadi JSON
        // melalui casting pada model Team.
        Team::create($validated);

        return redirect()
            ->route('admin.kelola-tim')
            ->with('success', 'Anggota tim berhasil ditambahkan.');
    }

    /**
     * Memperbarui anggota tim.
     */
    public function update(Request $request, Team $tim)
    {
        $validated = $this->validasi($request);

        $fotoLama = $tim->foto;

        // Upload foto baru jika dipilih.
        if ($request->hasFile('foto')) {
            $fotoBaru = $request->file('foto')->store('tim', 'public');

            if ($fotoBaru) {
                $validated['foto'] = $fotoBaru;
            }
        } else {
            // Jangan menghapus foto lama jika tidak upload foto baru.
            unset($validated['foto']);
        }

        // Update data anggota tim.
        $tim->update($validated);

        // Hapus foto lama setelah foto baru berhasil disimpan.
        if (
            !empty($validated['foto']) &&
            $fotoLama &&
            $fotoLama !== $validated['foto']
        ) {
            $this->hapusFotoLama($fotoLama);
        }

        return redirect()
            ->route('admin.kelola-tim')
            ->with('success', 'Data tim berhasil diperbarui.');
    }

    /**
     * Menghapus anggota tim.
     */
    public function destroy(Team $tim)
    {
        // Hapus foto dari storage.
        $this->hapusFotoLama($tim->foto);

        // Hapus data anggota tim.
        $tim->delete();

        return redirect()
            ->route('admin.kelola-tim')
            ->with('success', 'Anggota tim berhasil dihapus.');
    }

    /**
     * Validasi data anggota tim.
     */
    private function validasi(Request $request): array
    {
        /*
         * SOSIAL MEDIA
         *
         * Data dari Blade menggunakan:
         * sosial_media[]
         *
         * Jadi Laravel menerima data berupa array.
         */

        $links = $request->input('sosial_media', []);

        if ($links === null) {
            $links = [];
        }

        // Antisipasi jika data yang diterima bukan array.
        if (!is_array($links)) {
            $links = [$links];
        }

        $cleanLinks = [];

        foreach ($links as $link) {

            // Abaikan data yang bukan string.
            if (!is_string($link)) {
                continue;
            }

            $link = trim($link);

            // Abaikan input kosong.
            if ($link === '') {
                continue;
            }

            // Tambahkan https:// jika belum tersedia.
            if (!preg_match('#^https?://#i', $link)) {
                $link = 'https://' . $link;
            }

            $cleanLinks[] = $link;
        }

        /*
         * Jika tidak ada sosial media,
         * simpan sebagai NULL.
         */
        $request->merge([
            'sosial_media' => count($cleanLinks) > 0
                ? array_values($cleanLinks)
                : null,
        ]);

        /*
         * VALIDASI UTAMA
         */
        return $request->validate([

            'nama' => [
                'required',
                'string',
                'max:100',
            ],

            'jabatan' => [
                'required',
                'string',
                'max:100',
            ],

            // Maksimal 3 link sosial media.
            'sosial_media' => [
                'nullable',
                'array',
                'max:3',
            ],

            // Validasi setiap link.
            'sosial_media.*' => [
                'url',
                'max:255',
            ],

            // Validasi foto.
            'foto' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

        ], [

            'nama.required' =>
                'Nama anggota tim wajib diisi.',

            'jabatan.required' =>
                'Jabatan wajib dipilih atau diisi.',

            'sosial_media.array' =>
                'Format sosial media tidak valid.',

            'sosial_media.max' =>
                'Maksimal hanya 3 link sosial media.',

            'sosial_media.*.url' =>
                'Salah satu format link sosial media tidak valid.',

            'sosial_media.*.max' =>
                'Link sosial media maksimal 255 karakter.',

            'foto.image' =>
                'File yang diupload harus berupa gambar.',

            'foto.mimes' =>
                'Format foto harus JPG, JPEG, PNG, atau WEBP.',

            'foto.max' =>
                'Ukuran foto maksimal adalah 2MB.',

        ]);
    }

    /**
     * Menghapus foto lama dari storage.
     */
    private function hapusFotoLama(?string $path): void
    {
        if (
            $path &&
            Storage::disk('public')->exists($path)
        ) {
            Storage::disk('public')->delete($path);
        }
    }
}