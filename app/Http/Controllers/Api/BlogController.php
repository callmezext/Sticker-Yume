<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBlogRequest;
use App\Http\Requests\Api\UpdateBlogRequest;
use App\Models\Blog;
use App\Support\BlogOwnership;
use App\Trait\EnsureOwnerTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    use EnsureOwnerTrait;

    public function browse(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $query = Blog::with('user:id,name')->latest();

        if ($request->boolean('mine')) {
            $query->where('user_id', $userId);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $blogs = $query->get()->map(function (Blog $blog) use ($userId): array {
            return [
                'id' => $blog->id,
                'title' => $blog->title,
                'content' => $blog->content,
                'date' => $blog->created_at?->diffForHumans(),
                'created_at' => $blog->created_at?->toIso8601String(),
                'is_owner' => BlogOwnership::allows($userId, $blog->user_id),
                'user' => [
                    'id' => $blog->user?->id,
                    'name' => $blog->user?->name,
                ],
            ];
        })->values();

        return response()->json([
            'data' => $blogs,
        ]);
    }

    public function read(int $id, Request $request): JsonResponse
    {
        $blog = Blog::with('user:id,name')->findOrFail($id);
        $this->ensureOwner($request, $blog);

        return response()->json([
            'message' => 'Detail blog berhasil ditampilkan',
            'data' => $blog,
        ]);
    }

    public function edit(int $id, UpdateBlogRequest $request): JsonResponse
    {
        $blog = Blog::findOrFail($id);
        $this->ensureOwner($request, $blog);

        $blog->update($request->validated());

        return response()->json([
            'message' => 'Blog berhasil diubah',
            'data' => $blog->fresh('user:id,name'),
        ]);
    }

    public function add(StoreBlogRequest $request): JsonResponse
    {
        $blog = Blog::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Blog berhasil ditambahkan',
            'data' => $blog->load('user:id,name'),
        ], 201);
    }

    public function delete(int $id, Request $request): JsonResponse
    {
        $blog = Blog::findOrFail($id);
        $this->ensureOwner($request, $blog);

        $blog->delete();

        return response()->json([
            'message' => 'Blog berhasil dihapus',
        ]);
    }
}
