<?php

namespace App\Notifications;

use App\Models\ItemReport;
use Illuminate\Notifications\Notification;

class AbuseReported extends Notification
{
    public function __construct(public ItemReport $report) {}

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
        $report = $this->report->loadMissing('item');

        return [
            'title' => 'Pengaduan baru',
            'message' => 'Periksa pengaduan tentang “'.$report->item->title.'” dengan alasan “'.$report->reasonLabel().'”.',
            'url' => route('admin.reports.index'),
            'report_id' => $report->id,
            'item_id' => $report->item_id,
        ];
    }
}
