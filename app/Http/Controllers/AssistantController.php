<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssistantChatRequest;
use App\Services\GeminiChatService;
use Illuminate\Http\JsonResponse;

class AssistantController extends Controller
{
    public function chat(AssistantChatRequest $request, GeminiChatService $service): JsonResponse
    {
        return response()->json([
            'reply' => $service->reply(
                $request->validated('message'),
                $request->validated('history') ?? [],
            ),
        ]);
    }
}
