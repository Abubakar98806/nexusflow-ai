<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/**
 * Accepts the text itself (content) or an uploaded .txt / .md file.
 */
class StoreKnowledgeRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:60'],
            'content' => ['required_without:file', 'prohibits:file', 'string', 'max:'.config('nexusflow.knowledge.max_content_characters')],
            'file' => [
                'required_without:content',
                'file',
                'extensions:txt,md,markdown',
                'max:'.config('nexusflow.knowledge.max_upload_kilobytes'),
            ],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $field = $this->hasFile('file') ? 'file' : 'content';
                $text = $this->text();
                $limit = (int) config('nexusflow.knowledge.max_content_characters');

                if (! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0")) {
                    $validator->errors()->add($field, 'The document must be plain UTF-8 text.');
                } elseif (trim($text) === '') {
                    $validator->errors()->add($field, 'The document is empty.');
                } elseif (mb_strlen($text) > $limit) {
                    $validator->errors()->add($field, "The document must not be longer than {$limit} characters.");
                }
            },
        ];
    }

    public function text(): string
    {
        $file = $this->file('file');
        $text = $file instanceof UploadedFile ? $file->getContent() : (string) $this->input('content');

        // Some editors save a byte order mark, which would hide the first heading.
        return str_starts_with($text, "\u{FEFF}") ? substr($text, 3) : $text;
    }
}
