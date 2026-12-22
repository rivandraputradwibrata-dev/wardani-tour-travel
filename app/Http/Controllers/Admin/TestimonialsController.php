<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialsController extends Controller
{
    public function index(Request $request)
    {
        $list = Testimonial::latest()->get();
        return view('admin.testimonials.index', compact('list'));
    }

    public function destroy(Request $request, Testimonial $testimonial)
    {
        $name = $testimonial->name;
        $testimonial->delete();

        log_activity('delete_testimonial', 'Testimonial', $testimonial->id,
            'Ulasan dari "' . $name . '" dihapus');

        return redirect()->route('admin.testimonials.index')
            ->with('notice', 'Ulasan dari "' . $name . '" dihapus.');
    }
}
