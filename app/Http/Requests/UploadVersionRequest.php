<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadVersionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('uploadVersion', $this->route('asset')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::uploadRules();
    }

    public static function uploadRules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf,mp4,mov', 'extensions:jpg,jpeg,png,webp,gif,pdf,mp4,mov', 'max:51200'],
            'usage_rights' => ['required', 'string', 'max:500'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'submit_for_review' => ['sometimes', 'boolean'],
        ];
    }
}
