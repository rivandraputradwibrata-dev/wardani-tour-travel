<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'from' => 'required|string|max:80',
            'text' => 'required|string|min:10',
            'trip' => 'nullable|string|max:200',
        ]);
        $data['user_id'] = auth()->id();
        Testimonial::create($data);

        return back()->with('notice', 'Terima kasih! Ulasanmu sudah kami terima.');
    }
}
