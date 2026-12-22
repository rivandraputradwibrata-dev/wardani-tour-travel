<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Http\Controllers\Controller;

class LayananController extends Controller
{
    public function index()
    {
        if (auth()->check() && auth()->user()->isStaff()) {
            return redirect()->route('admin.home');
        }

        $services = Service::withCount('packages')->orderBy('label')->get();

        return view('layanan', ['services' => $services]);
    }

    public function show(string $slug)
    {
        if (auth()->check() && auth()->user()->isStaff()) {
            return redirect()->route('admin.home');
        }

        $service = Service::where('slug', $slug)->firstOrFail();
        $packages = $service->packages()->get();

        return view('layanan-detail', [
            'service'  => $service,
            'packages' => $packages,
        ]);
    }
}
