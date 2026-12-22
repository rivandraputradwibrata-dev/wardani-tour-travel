<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GalleryController extends Controller
{
    /** Daftar ekstensi gambar yang diperbolehkan (lowercase). */
    private const ALLOWED_EXTS = ['jpeg', 'jpg', 'png', 'webp', 'gif'];

    private function galleryDir()
    {
        $dir = public_path('assets/img/Gallery');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private function galleryFiles()
    {
        // GATHER: ambil semua ekstensi gambar yang diizinkan
        $files = [];
        foreach (self::ALLOWED_EXTS as $ext) {
            $found = glob($this->galleryDir() . "/*." . $ext);
            $files = array_merge($files, $found ?: []);
        }
        return array_map(fn ($f) => basename($f), $files);
    }

    /**
     * Kembalikan URL lengkap (encoded) untuk satu foto gallery.
     * Nama file mengandung spasi & kurung, jadi selalu encode.
     */
    public function photoUrl(string $name): string
    {
        return url('assets/img/Gallery/' . rawurlencode($name));
    }

    public function index()
    {
        $photos = $this->galleryFiles();
        sort($photos);
        return view('admin.gallery.index', compact('photos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'photos' => 'required|array',
            'photos.*' => 'image|mimes:jpeg,jpg,png,webp,gif|max:20480',
        ]);

        // $request->file('photos') → null jika tak ada, array jika ada.
        $files = $request->file('photos');
        $count = 0;

        if (is_array($files)) {
            foreach ($files as $file) {
                if (! $file->isValid()) {
                    continue;
                }
                $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                    . '_' . now()->timestamp . '_' . mt_rand(1000, 9999)
                    . '.' . strtolower($file->getClientOriginalExtension());
                $file->move($this->galleryDir(), $name);
                $count++;
            }
        }

        if ($count === 0) {
            return back()->with('error', 'Tidak ada file valid yang diunggah. Pastikan file berupa JPG/PNG/WebP/GIF dan di bawah 20 MB.');
        }

        return back()->with('success', "{$count} foto diunggah ke gallery.");
    }

    public function destroy(Request $request)
    {
        // JS mengirim nama file raw (mengandung spasi & kurung).
        // Decode dulu agar pathinfo() tidak salah potong.
        $file = rawurldecode($request->input('file', ''));

        if ($request->wantsJson()) {
            if (empty($file)) {
                return response()->json(['message' => 'Nama file tidak valid.'], 422);
            }

            $path = $this->galleryDir() . '/' . $file;
            if (!file_exists($path)) {
                return response()->json(['message' => 'File tidak ditemukan.'], 404);
            }

            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXTS, true)) {
                return response()->json(['message' => 'Tipe file tidak valid.'], 422);
            }

            unlink($path);
            log_activity('delete_gallery_photo', 'Gallery', $file, "Foto dihapus: $file");

            return response()->json(['message' => '1 foto berhasil dihapus.']);
        }

        if (empty($file)) {
            return back()->with('error', 'Nama file tidak valid.');
        }

        $path = $this->galleryDir() . '/' . $file;
        if (!file_exists($path)) {
            return back()->with('error', 'File tidak ditemukan.');
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTS, true)) {
            return back()->with('error', 'Tipe file tidak valid.');
        }

        unlink($path);
        log_activity('delete_gallery_photo', 'Gallery', $file, "Foto dihapus: $file");

        return back()->with('success', "Foto $file dihapus.");
    }
}
