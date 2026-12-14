<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Item;
use App\Notifications\NewCommentPosted;
use Illuminate\Http\RedirectResponse;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Item $item): RedirectResponse
    {
        if ($item->is_taken_down) {
            abort(404);
        }

        $comment = $item->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        if ($item->user_id !== $request->user()->id) {
            $item->user->notify(new NewCommentPosted($comment->loadMissing(['item', 'user'])));
        }

        return back()->with('status', 'Komentar ditambahkan.');
    }
}
