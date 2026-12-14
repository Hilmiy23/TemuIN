<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;

class CommentController extends Controller
{
    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return back(fallback: route('items.show', $comment->item_id))
            ->withFragment('komentar')
            ->with('status', 'Komentar dihapus.');
    }
}
