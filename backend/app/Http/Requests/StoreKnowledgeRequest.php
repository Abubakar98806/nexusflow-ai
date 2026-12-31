<?php

namespace App\Http\Requests;

use App\Services\Knowledge\TextExtractor;
use App\Services\Knowledge\UnreadableDocumentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/**
 * Accepts the text itself (content) or an uploaded text, markdown, PDF or Word file.
 */
class StoreKnowledgeRequest extends FormRequest
{
    private string $text = '';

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
                'extensions:'.implode(',', TextExtractor::EXTENSIONS),
                'max:'.config('nexusflow.knowledge.max_upload_kilobytes'),
            ],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(TextExtractor $extractor): array
    {
        return [
            function (Validator $validator) use ($extractor): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $file = $this->file('file');
                $field = $file instanceof UploadedFile ? 'file' : 'content';
                $limit = (int) config('nexusflow.knowledge.max_content_characters');

                try {
                    $text = $file instanceof UploadedFile
                        ? $extractor->extract($file->getRealPath(), $file->getClientOriginalExtension())
                        : TextExtractor::withoutByteOrderMark((string) $this->input('content'));
                } catch (UnreadableDocumentException $exception) {
                    $validator->errors()->add($field, $exception->getMessage());

                    return;
                }

                if (! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0")) {
                    $validator->errors()->add($field, 'The document must be plain UTF-8 text.');
                } elseif (trim($text) === '') {
                    $validator->errors()->add($field, 'The document is empty.');
                } elseif (mb_strlen($text) > $limit) {
                    $validator->errors()->add($field, "The document must not be longer than {$limit} characters.");
                }

                $this->text = $text;
            },
        ];
    }

    /**
     * The text of the document, available once the request is validated.
     */
    public function text(): string
    {
        return $this->text;
    }
}
