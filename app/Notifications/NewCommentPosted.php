<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Notifications\Notification;

class NewCommentPosted extends Notification
{
    public function __construct(public Comment $comment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $comment = $this->comment->loadMissing(['item', 'user']);

        return [
            'title' => 'Komentar baru',
            'message' => $comment->user->name.' menulis komentar di laporan “'.$comment->item->title.'”.',
            'url' => route('items.show', $comment->item_id).'#komentar',
            'item_id' => $comment->item_id,
            'comment_id' => $comment->id,
        ];
    }
}
