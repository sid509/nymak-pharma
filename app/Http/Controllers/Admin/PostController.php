<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PostRequest;
use App\Models\Post;
use App\Support\ImageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Posts/Index', [
            'posts' => Post::query()
                ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                    ->where('title', 'like', "%{$s}%")->orWhere('category', 'like', "%{$s}%")))
                ->when($request->status === 'published', fn ($q) => $q->published())
                ->when($request->status === 'draft', fn ($q) => $q->whereNull('published_at'))
                ->latest('published_at')->latest('created_at')
                ->paginate(20)
                ->withQueryString(),
            'filters' => $request->only('q', 'status'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Posts/Form');
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['cover_image', 'i18n']);
        if ($file = $request->file('cover_image')) {
            $data['cover_image'] = ImageUpload::store($file, 'covers', $data['slug']);
        }

        $record = Post::create($data);
        foreach (['fr', 'es'] as $locale) {
            $record->setTranslations($locale, (array) $request->input("i18n.{$locale}", []));
        }
        $record->save();

        return redirect()->route('admin.posts.index')->with('success', 'Article created.');
    }

    public function edit(Post $post): Response
    {
        return Inertia::render('Admin/Posts/Form', [
            'post' => $post->only('id', 'title', 'slug', 'category', 'excerpt', 'body',
                'cover_image', 'linkedin_url', 'medium_url', 'meta_title', 'meta_description', 'published_at', 'i18n'),
        ]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $data = $request->safe()->except(['cover_image', 'i18n']);
        if ($file = $request->file('cover_image')) {
            ImageUpload::delete($post->cover_image);
            $data['cover_image'] = ImageUpload::store($file, 'covers', $data['slug']);
        }

        $post->update($data);

        $record = $post;
        foreach (['fr', 'es'] as $locale) {
            $record->setTranslations($locale, (array) $request->input("i18n.{$locale}", []));
        }
        $record->save();

        return redirect()->route('admin.posts.index')->with('success', 'Article updated.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        ImageUpload::delete($post->cover_image);
        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', 'Article deleted.');
    }
}
