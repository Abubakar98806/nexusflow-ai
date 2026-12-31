<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListLeadsRequest;
use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Http\Resources\LeadResource;
use App\Models\Lead;
use App\Services\Leads\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class LeadController extends Controller
{
    public function __construct(private LeadService $leads) {}

    /**
     * Highest score first unless another sort is chosen.
     */
    public function index(ListLeadsRequest $request): AnonymousResourceCollection
    {
        return LeadResource::collection($this->leads->list($request->validated())->withQueryString());
    }

    public function store(StoreLeadRequest $request): JsonResponse
    {
        return LeadResource::make($this->leads->create($request->attributesToSave(), $request->user()))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateLeadRequest $request, Lead $lead): LeadResource
    {
        return LeadResource::make($this->leads->update($lead, $request->attributesToSave(), $request->user()));
    }
}
