<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\LocationResource;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Http\JsonResponse;

class MetaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'categories' => CategoryResource::collection(Category::query()->orderBy('name')->get())->resolve(),
            'locations' => LocationResource::collection(Location::query()->orderBy('name')->get())->resolve(),
            'types' => [
                ['value' => 'lost', 'label' => 'Hilang'],
                ['value' => 'found', 'label' => 'Ditemukan'],
            ],
            'statuses' => [
                ['value' => 'open', 'label' => 'Terbuka'],
                ['value' => 'in_verification', 'label' => 'Verifikasi'],
                ['value' => 'awaiting_handover', 'label' => 'Menunggu serah terima'],
                ['value' => 'resolved', 'label' => 'Selesai'],
                ['value' => 'closed', 'label' => 'Ditutup'],
            ],
        ]);
    }
}
