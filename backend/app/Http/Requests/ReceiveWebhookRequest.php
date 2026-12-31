<?php

namespace App\Http\Requests;

use App\Services\Workflows\Nodes\HttpRequestNode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;
use Illuminate\Validation\Validator;

/**
 * Data from another system, as JSON or as a posted form. Which fields it holds
 * is up to the workflow, so only the size is checked.
 */
class ReceiveWebhookRequest extends FormRequest
{
    private const MAX_FIELDS = 100;

    /**
     * A workflow that calls a webhook of this API could end up calling itself.
     */
    protected function prepareForValidation(): void
    {
        abort_if(
            $this->hasHeader(HttpRequestNode::ORIGIN_HEADER),
            Response::HTTP_LOOP_DETECTED,
            'A workflow cannot be started by the HTTP request of another workflow.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $payload = $this->payload();
                $limit = (int) config('nexusflow.workflows.max_payload_characters');

                if (count($payload) > self::MAX_FIELDS) {
                    $validator->errors()->add('payload', 'The payload must not have more than '.self::MAX_FIELDS.' fields.');
                } elseif (strlen((string) json_encode($payload)) > $limit) {
                    $validator->errors()->add('payload', "The payload must not be larger than {$limit} characters.");
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return $this->isJson() ? $this->json()->all() : $this->request->all();
    }
}
