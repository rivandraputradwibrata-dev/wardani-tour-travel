<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use Illuminate\Http\Request;

class DestinationsController extends Controller
{
    public function index()
    {
        return view('admin.destinations.index', ['list' => Destination::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.destinations.form', ['item' => new Destination()]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'image_file' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['name']);

        $ext = $request->file('image_file')->getClientOriginalExtension();
        $data['image'] = $data['slug'] . '_' . time() . '.' . $ext;
        $request->file('image_file')->move(public_path('assets/img'), $data['image']);

        $destination = Destination::create($data);

        log_activity('create_destination', 'Destination', $destination->id,
            'Destinasi "' . $destination->name . '" ditambahkan');

        return redirect()->route('admin.destinations.index')
            ->with('notice', 'Destinasi "' . $destination->name . '" ditambahkan.');
    }

    public function edit(Destination $destination)
    {
        return view('admin.destinations.form', ['item' => $destination]);
    }

    public function update(Request $request, Destination $destination)
    {
        $request->validate([
            'image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['name']);

        if ($request->hasFile('image_file')) {
            $ext = $request->file('image_file')->getClientOriginalExtension();
            $data['image'] = $data['slug'] . '_' . time() . '.' . $ext;
            $request->file('image_file')->move(public_path('assets/img'), $data['image']);
        }

        $destination->update($data);

        log_activity('update_destination', 'Destination', $destination->id,
            'Destinasi "' . $destination->name . '" diperbarui');

        return redirect()->route('admin.destinations.index')
            ->with('notice', 'Destinasi "' . $destination->name . '" diperbarui.');
    }

    public function destroy(Destination $destination)
    {
        $name = $destination->name;
        $destination->delete();

        log_activity('delete_destination', 'Destination', $destination->id,
            'Destinasi "' . $name . '" dihapus');

        return redirect()->route('admin.destinations.index')
            ->with('notice', 'Destinasi "' . $name . '" dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'   => 'required|string|max:120',
            'region' => 'required|string|max:80',
            'tag'    => 'required|string|max:60',
            'price'  => 'required|integer|min:0',
            'days'   => 'required|integer|min:1',
            'blurb'  => 'nullable|string|max:500',
        ]);
    }

    private function slugify(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        if ($slug === '') {
            $slug = 'destinasi-' . now()->timestamp;
        }
        return $slug;
    }
}
