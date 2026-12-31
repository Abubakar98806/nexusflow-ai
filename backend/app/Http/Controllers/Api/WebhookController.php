<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReceiveWebhookRequest;
use App\Services\Workflows\AutomationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class WebhookController extends Controller
{
    /**
     * Starts a workflow with the data another system sends.
     */
    public function __invoke(ReceiveWebhookRequest $request, string $token, AutomationService $automation): JsonResponse
    {
        $automation->receive($token, $request->payload());

        return response()->json(['status' => 'accepted'], Response::HTTP_ACCEPTED);
    }
}
