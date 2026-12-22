<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServicesController extends Controller
{
    public function index()
    {
        $list = Service::withCount('packages')->orderBy('label')->get();
        return view('admin.services.index', ['list' => $list]);
    }

    public function create()
    {
        return view('admin.services.form', ['item' => new Service()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label'       => 'required|string|max:120',
            'tagline'     => 'nullable|string|max:300',
            'description' => 'nullable|string|max:3000',
            'notes_raw'   => 'nullable|string|max:3000',
        ]);

        $data['slug'] = $this->slugify($data['label']);
        $data['notes'] = $this->rawToList($data['notes_raw'] ?? null);
        unset($data['notes_raw']);

        $service = Service::create($data);

        log_activity('create_service', 'Service', $service->id,
            'Layanan "' . $service->label . '" ditambahkan');

        return redirect()->route('admin.services.index')
            ->with('notice', 'Layanan "' . $service->label . '" ditambahkan.');
    }

    public function edit(Service $service)
    {
        $item = $service;
        $item->notes_raw = $service->notes ? implode("\n", $service->notes) : null;
        return view('admin.services.form', ['item' => $item]);
    }

    public function update(Request $request, Service $service)
    {
        $data = $request->validate([
            'label'       => 'required|string|max:120',
            'tagline'     => 'nullable|string|max:300',
            'description' => 'nullable|string|max:3000',
            'notes_raw'   => 'nullable|string|max:3000',
        ]);

        $data['notes'] = $this->rawToList($data['notes_raw'] ?? null);
        unset($data['notes_raw']);

        $label = $data['label'];
        $service->update($data);

        log_activity('update_service', 'Service', $service->id,
            'Layanan "' . $label . '" diperbarui');

        return redirect()->route('admin.services.index')
            ->with('notice', 'Layanan "' . $label . '" diperbarui.');
    }

    public function destroy(Service $service)
    {
        if ($service->packages()->count() > 0) {
            return redirect()->route('admin.services.index')
                ->with('error', 'Gagal hapus. Layanan ini masih ditautkan ke paket.');
        }

        $label = $service->label;
        $service->delete();

        log_activity('delete_service', 'Service', $label,
            'Layanan "' . $label . '" dihapus');

        return redirect()->route('admin.services.index')
            ->with('notice', 'Layanan "' . $label . '" dihapus.');
    }

    private function slugify(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        return $slug !== '' ? $slug : 'layanan-' . now()->timestamp;
    }

    private function rawToList(?string $raw): ?array
    {
        if ($raw === null || $raw === '') return null;
        $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), fn ($l) => $l !== ''));
        return $lines !== [] ? $lines : null;
    }
}
