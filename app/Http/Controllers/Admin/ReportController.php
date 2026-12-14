<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewReportRequest;
use App\Models\ItemReport;
use App\Notifications\ItemModerated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        $reports = ItemReport::query()
            ->with(['item', 'reporter', 'reviewer'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports.index', [
            'reports' => $reports,
            'status' => $status,
        ]);
    }

    public function review(ReviewReportRequest $request, ItemReport $report): RedirectResponse
    {
        $action = $request->validated('action');
        $note = $request->validated('note');
        $takedown = $action === 'reviewed' && $request->boolean('takedown');

        DB::transaction(function () use ($request, $report, $action, $note, $takedown): void {
            $report->update([
                'status' => $action,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            if ($takedown) {
                $report->item->update([
                    'is_taken_down' => true,
                    'takedown_reason' => 'Ditindaklanjuti dari pengaduan #'.$report->id.'. '.($note ?? ''),
                ]);
            }
        });

        if ($takedown) {
            $report->item->user->notify(new ItemModerated($report->item, false));
        }

        return back()->with('status', match (true) {
            $takedown => 'Pengaduan sudah ditinjau dan laporan diturunkan.',
            $action === 'dismissed' => 'Pengaduan ditutup tanpa tindakan.',
            default => 'Pengaduan sudah ditinjau.',
        });
    }
}
