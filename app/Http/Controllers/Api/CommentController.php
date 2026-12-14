<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Item;
use App\Notifications\NewCommentPosted;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommentController extends Controller
{
    public function index(Item $item): AnonymousResourceCollection
    {
        if ($item->is_taken_down) {
            abort(404);
        }

        return CommentResource::collection(
            $item->comments()->with('user')->oldest()->paginate(20),
        );
    }

    public function store(StoreCommentRequest $request, Item $item): JsonResponse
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

        return (new CommentResource($comment->load('user')))
            ->response()
            ->setStatusCode(201);
    }
}
