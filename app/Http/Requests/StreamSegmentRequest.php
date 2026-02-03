<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Video;
use App\Models\ViewingSession;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

final class StreamSegmentRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json(
                ['error' => $validator->errors()->first()],
                Response::HTTP_BAD_REQUEST,
            )
        );
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string|Closure>>
     */
    public function rules(): array
    {
        return [
            'segment' => [
                'required',
                'integer',
                'min:0',
                $this->validateSegmentRange(),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'segment' => $this->route('segment'),
        ]);
    }

    private function validateSegmentRange(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $video = $this->getVideo();

            if ($video?->segments_count !== null && $value >= $video->segments_count) {
                $fail('Invalid segment number');
            }
        };
    }

    private function getVideo(): ?Video
    {
        /** @var ViewingSession|null $session */
        $session = $this->attributes->get('viewing_session');

        return $session?->video;
    }
}
