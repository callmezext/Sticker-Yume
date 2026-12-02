<?php

namespace App\Trait;

use App\Models\Sticker;
use App\Support\StickerOwnership;
use Illuminate\Http\Request;

trait EnsureOwnerTrait
{
    private function ensureOwner(Request $request, Sticker $sticker): void
    {
        abort_unless(
            StickerOwnership::allows($request->user()->id, $sticker->user_id),
            403,
            'Stiker ini hanya dapat diakses atau diubah oleh pemiliknya.'
        );
    }
}
