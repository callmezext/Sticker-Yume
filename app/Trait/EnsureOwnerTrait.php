<?php

namespace App\Trait;

use App\Models\Blog;
use App\Support\BlogOwnership;
use Illuminate\Http\Request;

trait EnsureOwnerTrait
{
    private function ensureOwner(Request $request, Blog $blog): void
    {
        abort_unless(
            BlogOwnership::allows($request->user()->id, $blog->user_id),
            403,
            'Blog ini hanya dapat diakses oleh pemiliknya.'
        );
    }
}
