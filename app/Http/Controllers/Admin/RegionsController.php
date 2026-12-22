<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;

class RegionsController extends Controller
{
    public function index()
    {
        $list = Region::withCount('packages')->orderBy('label')->get();
        return view('admin.regions.index', ['list' => $list]);
    }

    public function create()
    {
        return view('admin.regions.form', ['item' => new Region()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label'       => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
        ]);
        $data['slug'] = $this->slugify($data['label']);

        $region = Region::create($data);

        log_activity('create_region', 'Region', $region->id,
            'Wilayah "' . $region->label . '" ditambahkan');

        return redirect()->route('admin.regions.index')
            ->with('notice', 'Wilayah "' . $region->label . '" ditambahkan.');
    }

    public function edit(Region $region)
    {
        return view('admin.regions.form', ['item' => $region]);
    }

    public function update(Request $request, Region $region)
    {
        $data = $request->validate([
            'label'       => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
        ]);
        $region->update($data);

        log_activity('update_region', 'Region', $region->id,
            'Wilayah "' . $region->label . '" diperbarui');

        return redirect()->route('admin.regions.index')
            ->with('notice', 'Wilayah "' . $region->label . '" diperbarui.');
    }

    public function destroy(Region $region)
    {
        if ($region->packages()->count() > 0) {
            return redirect()->route('admin.regions.index')
                ->with('error', 'Gagal hapus. Wilayah ini masih memiliki paket.');
        }

        $label = $region->label;
        $region->delete();

        log_activity('delete_region', 'Region', $label,
            'Wilayah "' . $label . '" dihapus');

        return redirect()->route('admin.regions.index')
            ->with('notice', 'Wilayah "' . $label . '" dihapus.');
    }

    private function slugify(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        return $slug !== '' ? $slug : 'wilayah-' . now()->timestamp;
    }
}
