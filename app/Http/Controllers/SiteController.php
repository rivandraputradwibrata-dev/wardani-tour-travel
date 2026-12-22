<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function home()
    {
        $packages = Package::all();

        // Gambar slideshow: dari setting admin dulu; fallback ke paket ber-gambar.
        $raw = \App\Models\SiteSetting::get('hero_slideshow_images', []);
        $slides = is_array($raw) ? $raw : json_decode((string) $raw, true);
        $slides = is_array($slides) ? array_values(array_filter($slides)) : [];
        if (empty($slides)) {
            $slides = $packages->filter(fn ($p) => !empty($p->image))
                ->map(fn ($p) => ['image' => $p->image, 'level' => $p->level ?? 'Paket wisata', 'name' => $p->name])
                ->values()
                ->all();
        }
        // Normalisasi: setiap slide harus array [image, level, name] + url.
        $slides = array_map(function ($s) {
            if (is_string($s)) {
                $s = ['image' => $s, 'level' => '', 'name' => ''];
            }
            $s['url'] = site_image_url($s['image'] ?? '', asset('assets/img/hero.jpg'));
            return $s;
        }, $slides);

        return view('home', [
            'packages'     => $packages,
            'heroSlides'   => $slides,
            'testimonials' => Testimonial::latest()->take(5)->get(),
            'latestTestimonials' => Testimonial::latest()->take(3)->get(),
            'services'     => Service::withCount('packages')->orderBy('label')->get(),
        ]);
    }

    public function paket()
    {
        if (auth()->check() && auth()->user()->isStaff()) {
            return redirect()->route('admin.home');
        }

        $regions = \App\Models\Region::withCount('packages')->get();
        return view('paket', [
            'regions'  => $regions,
            'packages' => Package::with('region')->get(),
        ]);
    }

    public function paketDetail(string $lokasi)
    {
        if (auth()->check() && auth()->user()->isStaff()) {
            return redirect()->route('admin.home');
        }

        $region = \App\Models\Region::with('packages')
            ->where('slug', $lokasi)
            ->firstOrFail();

        $others = \App\Models\Region::where('slug', '!=', $lokasi)
            ->withCount('packages')
            ->take(3)
            ->get()
            ->map(function ($r) {
                return [
                    'key'   => $r->slug,
                    'label' => $r->label,
                    'desc'  => $r->description,
                    'image' => $r->packages()->first()?->image,
                ];
            })
            ->filter(fn ($o) => $o['image'] !== null)
            ->values();

        return view('paket-detail', [
            'lokasi'   => $region->slug,
            'loc'      => [
                'label'  => $region->label,
                'desc'   => $region->description,
            ],
            'packages' => $region->packages,
            'others'   => $others,
        ]);
    }

    public function gallery()
    {
        if (auth()->check() && auth()->user()->isStaff()) {
            return redirect()->route('admin.home');
        }

        $dir = public_path('assets/img/Gallery');
        // Ambil semua ekstensi yang sama dengan admin gallery (jpeg, jpg, png, webp, gif)
        $files = [];
        foreach (['jpeg', 'jpg', 'png', 'webp', 'gif'] as $ext) {
            $found = glob($dir . "/*." . $ext);
            $files = array_merge($files, $found ?: []);
        }
        $photos = array_map(fn ($f) => basename($f), $files);
        sort($photos);

        return view('gallery', ['photos' => $photos]);
    }

    public function tentang()
    {
        if (auth()->check() && auth()->user()->isStaff()) {
            return redirect()->route('admin.home');
        }

        $settings = \App\Models\SiteSetting::allSettings();

        // Helper: ambil nilai DB; bila kosong/null pakai default.
        $get = function (string $key, string $default = ''): string {
            $val = $settings[$key] ?? null;
            return is_array($val) ? '' : (is_string($val) && $val !== '' ? $val : $default);
        };

        $companyName = $get('general_company_name', config('wardani.site.name', 'Wardani Tour & Travel'));
        $tagline     = $get('general_tagline', config('wardani.site.tagline', ''));

        $aboutShort = $get('general_about_short', 'Wardani Tour & Travel adalah biro perjalanan wisata yang berdiri sejak 8 Agustus 2016 di Depok, Jawa Barat, dan merupakan bagian dari Dipo Group. Dengan dukungan pengalaman di industri perjalanan wisata selama hampir dua dekade, kami hadir untuk memberikan layanan perjalanan yang profesional, nyaman, dan sesuai dengan kebutuhan pelanggan.');
        $aboutBody  = $get('general_about_body', "Kami melayani berbagai kebutuhan perjalanan wisata, dengan konsentrasi utama pada study tour, KKL, dan kegiatan perjalanan edukatif. Bagi kami, perjalanan memiliki nilai lebih dari sekadar rekreasi. Setiap perjalanan dapat menjadi kesempatan untuk belajar, mengenal budaya, eksplorasi kekayaan alam Indonesia, serta menciptakan pengalaman yang berkesan.\n\nDidukung oleh tim yang berpengalaman dan profesional, Wardani Tour & Travel berkomitmen untuk memberikan pelayanan terbaik mulai dari perencanaan perjalanan hingga perjalanan selesai. Kami berupaya menjadi partner perjalanan yang dapat diandalkan oleh sekolah, institusi pendidikan, maupun berbagai kalangan yang ingin menjelajahi destinasi wisata Indonesia.\n\nKami percaya bahwa perjalanan yang baik dimulai dari perencanaan yang baik dan pelayanan yang sepenuh hati.");
        $aboutPhoto = (string) ($settings['general_about_photo'] ?? '');
        $visionText = $get('vision_mission_vision_text', 'Menjadi biro perjalanan wisata yang terpercaya, profesional, dan inovatif dalam menghadirkan pengalaman perjalanan yang nyaman, edukatif, dan berkesan bagi seluruh pelanggan.');
        $missionRaw  = $get('vision_mission_mission_items', '');
        $strengthRaw = $get('strengths_strength_items', '');

        $missionDefaults = "Memberikan pelayanan terbaik dengan mengutamakan kenyamanan, keamanan, dan kepuasan pelanggan.\nMenyediakan perjalanan wisata yang berkualitas dengan perencanaan yang matang dan pelayanan yang profesional.\nMendukung kegiatan pendidikan melalui layanan study tour, KKL, dan perjalanan edukatif yang informatif serta menyenangkan.\nMemperkenalkan kekayaan Indonesia melalui perjalanan yang mengangkat potensi alam, budaya, sejarah, dan destinasi wisata nusantara.\nMengembangkan layanan secara berkelanjutan sesuai dengan kebutuhan dan perkembangan industri pariwisata.\nMembangun hubungan jangka panjang dengan pelanggan melalui kepercayaan, integritas, dan pelayanan yang konsisten.";
        if ($missionRaw === '') {
            $missionRaw = $missionDefaults;
        }

        $strengthDefaults = "Berpengalaman di Bidang Travel | Didukung pengalaman Dipo Group selama hampir dua dekade di bidang jasa perjalanan wisata, kami memahami kebutuhan dan tantangan dalam menyelenggarakan perjalanan secara profesional.
Fokus pada Wisata Edukatif | Kami memiliki perhatian khusus pada kebutuhan dunia pendidikan, terutama kegiatan study tour dan KKL, dengan konsep perjalanan yang memadukan rekreasi dan edukasi.
Tim Profesional dan Berpengalaman | Setiap perjalanan didukung oleh sumber daya manusia yang berpengalaman, responsif, dan memahami pentingnya pelayanan kepada pelanggan.
Perjalanan yang Terencana | Kami membantu pelanggan mempersiapkan perjalanan secara menyeluruh agar kegiatan wisata dapat berlangsung secara teratur, nyaman, dan sesuai dengan kebutuhan.
Destinasi Wisata Indonesia | Kami membantu pelanggan mengeksplorasi berbagai destinasi favorit di Indonesia sekaligus mengenal kekayaan alam, budaya, dan potensi wisata nusantara.
Mengutamakan Kepuasan Pelanggan | Kepuasan pelanggan menjadi salah satu prioritas utama kami. Kami berusaha memberikan pelayanan yang ramah, profesional, dan dapat diandalkan dalam setiap perjalanan.
Partner Perjalanan yang Dapat Diandalkan | Bagi kami, pelanggan bukan sekadar pengguna jasa, tetapi merupakan partner dalam menciptakan perjalanan yang aman, nyaman, dan berkesan.";
        if ($strengthRaw === '') {
            $strengthRaw = $strengthDefaults;
        }

        $missions = array_values(array_filter(array_map('trim', explode("\n", $missionRaw))));
        $strengths = array_values(array_filter(array_map(function ($line) {
            $parts = array_map('trim', explode('|', $line, 2));
            return $parts[0] !== '' ? $parts : false;
        }, explode("\n", $strengthRaw))));

        return view('tentang', [
            'companyName'  => $companyName,
            'tagline'      => $tagline,
            'aboutShort'   => $aboutShort,
            'aboutBody'    => $aboutBody,
            'aboutPhoto'   => $aboutPhoto,
            'visionText'   => $visionText,
            'missions'     => $missions,
            'strengths'    => $strengths,
        ]);
    }
}
