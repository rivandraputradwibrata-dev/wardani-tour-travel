<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index()
    {
        return view('admin.blog.index', ['list' => BlogPost::orderByDesc('created_at')->get()]);
    }

    public function create()
    {
        return view('admin.blog.form', ['item' => new BlogPost()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['title']);

        if ($data['published']) {
            $data['published_at'] = now();
        }
        $post = BlogPost::create($data);

        log_activity('create_post', 'BlogPost', $post->id,
            'Artikel "' . $post->title . '" ditambahkan');

        return redirect()->route('admin.blog.index')
            ->with('notice', 'Artikel "' . $data['title'] . '" ditambahkan.');
    }

    public function edit(BlogPost $post)
    {
        return view('admin.blog.form', ['item' => $post]);
    }

    public function update(Request $request, BlogPost $post)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['title']);

        if ($data['published']) {
            $data['published_at'] = $post->published_at ?? now();
        } else {
            $data['published_at'] = null;
        }
        $post->update($data);

        log_activity('update_post', 'BlogPost', $post->id,
            'Artikel "' . $post->title . '" diperbarui');

        return redirect()->route('admin.blog.index')
            ->with('notice', 'Artikel "' . $data['title'] . '" diperbarui.');
    }

    public function destroy(BlogPost $post)
    {
        $title = $post->title;
        $post->delete();

        log_activity('delete_post', 'BlogPost', $post->id,
            'Artikel "' . $title . '" dihapus');

        return redirect()->route('admin.blog.index')
            ->with('notice', 'Artikel "' . $title . '" dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title'     => 'required|string|max:200',
            'category'  => 'nullable|string|max:40',
            'image'     => 'nullable|string|max:200',
            'excerpt'   => 'nullable|string|max:400',
            'body'      => 'required|string|min:10',
            'published' => 'nullable|boolean',
        ]);
    }

    private function slugify(string $title): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $title), '-'));
        return $slug !== '' ? $slug : 'berita-' . now()->timestamp;
    }
}
