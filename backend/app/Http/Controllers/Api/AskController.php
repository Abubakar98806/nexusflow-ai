<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AskRequest;
use App\Http\Resources\AnswerResource;
use App\Services\Ai\ConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AskController extends Controller
{
    public function __construct(private ConversationService $conversations) {}

    public function __invoke(AskRequest $request): JsonResponse
    {
        $answer = $this->conversations->ask(
            $request->user(),
            trim($request->validated('question')),
            $request->validated('conversation_id'),
        );

        return AnswerResource::make($answer)->response()->setStatusCode(Response::HTTP_OK);
    }
}
