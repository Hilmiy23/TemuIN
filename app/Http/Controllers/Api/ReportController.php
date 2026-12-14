<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemReportRequest;
use App\Models\Item;
use App\Models\ItemReport;
use App\Models\User;
use App\Notifications\AbuseReported;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function store(StoreItemReportRequest $request, Item $item): JsonResponse
    {
        Gate::authorize('create', [ItemReport::class, $item]);

        try {
            $report = DB::transaction(fn (): ItemReport => ItemReport::create([
                'item_id' => $item->id,
                'reporter_id' => $request->user()->id,
                'reason' => $request->validated('reason'),
                'details' => $request->validated('details'),
                'status' => 'pending',
            ]));
        } catch (QueryException $exception) {
            if ($this->isDuplicateReport($exception)) {
                throw ValidationException::withMessages([
                    'reason' => 'Anda sudah mengadukan laporan ini.',
                ]);
            }

            throw $exception;
        }

        Notification::send(
            User::query()->where('role', 'admin')->get(),
            new AbuseReported($report->loadMissing('item')),
        );

        return response()->json([
            'message' => 'Pengaduan dikirim. Tim moderator akan meninjau laporan ini.',
            'report' => [
                'id' => $report->id,
                'status' => $report->status,
            ],
        ], 201);
    }

    private function isDuplicateReport(QueryException $exception): bool
    {
        return str_contains($exception->getMessage(), 'UNIQUE')
            || str_contains($exception->getMessage(), 'Duplicate');
    }
}
