<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PackagesController extends Controller
{
    public function index()
    {
        $list = Package::orderBy('price')->get();
        return view('admin.packages.index', ['list' => $list]);
    }

    public function create()
    {
        return view('admin.packages.form', [
            'item' => new Package(),
            'regions' => \App\Models\Region::orderBy('label')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['name']);
        $data['includes'] = $this->parseIncludes($request->input('includes_raw', ''));
        $data['region_id'] = $request->input('region_id');
        $data['image'] = $this->storeImage($request);

        $package = Package::create($data);

        log_activity('create_package', 'Package', $package->id,
            'Paket "' . $package->name . '" ditambahkan');

        return redirect()->route('admin.packages.show', $package)
            ->with('notice', 'Paket "' . $package->name . '" ditambahkan.');
    }

    public function show(Package $package)
    {
        $package->load('region');
        return view('admin.packages.show', [
            'item'    => $package,
            'regions' => \App\Models\Region::orderBy('label')->get(),
        ]);
    }

    public function edit(Package $package)
    {
        return view('admin.packages.form', [
            'item'    => $package,
            'regions' => \App\Models\Region::orderBy('label')->get(),
        ]);
    }

    public function update(Request $request, Package $package)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['name']);
        $data['includes'] = $this->parseIncludes($request->input('includes_raw', ''));
        $data['region_id'] = $request->input('region_id');

        if ($request->hasFile('image')) {
            $this->deletePackageImage($package->image, $package->id);
            $data['image'] = $this->storeImage($request, $package->id);
        }

        $package->update($data);

        log_activity('update_package', 'Package', $package->id,
            'Paket "' . $package->name . '" diperbarui');

        return redirect()->route('admin.packages.show', $package)
            ->with('notice', 'Paket "' . $package->name . '" diperbarui.');
    }

    public function destroy(Package $package)
    {
        $name = $package->name;

        try {
            if (method_exists($package, 'softDelete')) {
                $package->softDelete();
            } else {
                $package->delete();
            }
        } catch (\Throwable $e) {
            $package->delete();
        }

        log_activity('delete_package', 'Package', $package->id,
            'Paket "' . $name . '" dihapus');

        return redirect()->route('admin.packages.index')
            ->with('notice', 'Paket "' . $name . '" dihapus.');
    }


    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'      => 'required|string|max:120',
            'level'     => 'required|string|max:40',
            'price'     => 'required|integer|min:0',
            'days'      => 'required|string|max:40',
            'people'    => 'required|string|max:60',
            'min_pax'   => 'nullable|integer|min:1',
            'max_pax'   => 'required|integer|min:1',
            'image'     => $request->isMethod('put') ? 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048' : 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'region_id' => 'nullable|exists:regions,id',
        ]);

        $data['min_pax'] = (int) ($data['min_pax'] ?? 1);
        $data['max_pax'] = max($data['max_pax'], $data['min_pax']);

        return $data;
    }

    private function storeImage(Request $request, ?int $packageId = null): string
    {
        $path = $request->file('image')->store('packages', 'public');

        if ($packageId && is_file(public_path('assets/img/' . $packageId . '-' . pathinfo($request->file('image')->getClientOriginalName(), PATHINFO_FILENAME) . '.' . $request->file('image')->getClientOriginalExtension()))) {
            // placeholder for old file deletion; actual deletion handled by deletePackageImage
        }

        $file = public_path('storage/' . $path);
        $dest = public_path('assets/img/pkg-' . ($packageId ?? Str::slug($request->input('name', 'paket'))) . '.' . pathinfo($file, PATHINFO_EXTENSION));

        if (is_file($dest)) {
            @unlink($dest);
        }

        if (is_dir(public_path('storage/' . dirname($path))) && is_file($file)) {
            rename($file, $dest);
        }

        return basename($dest);
    }

    private function deletePackageImage(?string $image, ?int $packageId = null): void
    {
        if (!$image) {
            return;
        }

        $old = public_path('assets/img/' . $image);
        if (is_file($old)) {
            @unlink($old);
        }
    }

    private function parseIncludes(string $raw): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", $raw))));
    }

    private function slugify(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        return $slug !== '' ? $slug : 'paket-' . now()->timestamp;
    }
}
