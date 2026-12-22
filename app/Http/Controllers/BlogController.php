<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index()
    {
        $posts = BlogPost::published()->orderByDesc('published_at')->get();
        $categories = $posts->pluck('category')->filter()->unique()->sort()->values();
        return view('blog.index', compact('posts', 'categories'));
    }

    public function show(Request $request, string $slug)
    {
        $post = BlogPost::where('slug', $slug)->where('published', 1)->firstOrFail();
        return view('blog.show', compact('post'));
    }
}
