<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage; // <--- JANGAN LUPA INI

class PostController extends Controller
{
    // 1. Tampilkan Semua Data
    public function index()
    {
        $posts = Post::all();

        // Tambahkan URL gambar lengkap agar bisa diakses frontend
        $posts->each(function ($post) {
            if ($post->image) {
                $post->image_url = url('storage/' . $post->image);
            }
        });

        return response()->json($posts);
    }

    // 2. Simpan Data (Termasuk Gambar)
    public function store(Request $request)
    {
        $request->validate([
            'title'   => 'required|string|max:255',
            'author'  => 'required|string|max:255',
            'article' => 'required',
            'image'   => 'nullable|image|mimes:jpg,jpeg,png|max:2048', // Validasi file
        ]);

        $data = $request->only(['title', 'author', 'article']);

        // Cek apakah ada file gambar yang diupload
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '.' . $image->getClientOriginalExtension();
            // Simpan ke folder 'public/posts'
            $imagePath = $image->storeAs('posts', $imageName, 'public');
            $data['image'] = $imagePath;
        }

        $post = Post::create($data);

        if ($post->image) {
            $post->image_url = url('storage/' . $post->image);
        }

        return response()->json($post, 201);
    }

    // 3. Update Data
    public function update(Request $request, $id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        $request->validate([
            'title'   => 'string|max:255',
            'author'  => 'string|max:255',
            'article' => 'nullable',
            'image'   => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $data = $request->only(['title', 'author', 'article']);

        // Logic Update Gambar
        if ($request->hasFile('image')) {
            // Hapus gambar lama jika ada
            if ($post->image && Storage::disk('public')->exists($post->image)) {
                Storage::disk('public')->delete($post->image);
            }

            // Upload gambar baru
            $image = $request->file('image');
            $imageName = time() . '.' . $image->getClientOriginalExtension();
            $imagePath = $image->storeAs('posts', $imageName, 'public');
            $data['image'] = $imagePath;
        }

        $post->update($data);

        if ($post->image) {
            $post->image_url = url('storage/' . $post->image);
        }

        return response()->json($post);
    }

    // 4. Hapus Data
    public function destroy($id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        // Hapus file gambar dari penyimpanan agar tidak menumpuk
        if ($post->image && Storage::disk('public')->exists($post->image)) {
            Storage::disk('public')->delete($post->image);
        }

        $post->delete();

        return response()->json(['message' => 'Post deleted successfully']);
    }

    // 5. Show Detail (Tambahan biar lengkap)
    public function show($id)
    {
        $post = Post::find($id);
        if ($post && $post->image) {
            $post->image_url = url('storage/' . $post->image);
        }
        return response()->json($post);
    }
}