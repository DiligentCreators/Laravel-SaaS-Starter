<?php

namespace App\Http\Requests\Platform;

use App\Rules\BrandingImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBrandingAssetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPlatformAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $asset = (string) $this->route('asset');
        $favicon = $asset === 'favicon';

        return [
            'asset' => ['required', 'string', Rule::in(['logo-light', 'logo-dark', 'favicon'])],
            'file' => [
                'required',
                'file',
                'max:'.($favicon ? 256 : 1024),
                'mimes:png,jpg,jpeg,webp,ico',
                'mimetypes:image/png,image/jpeg,image/jpg,image/webp,image/x-icon,image/vnd.microsoft.icon,image/ico,application/octet-stream',
                new BrandingImage(
                    maxKilobytes: $favicon ? 256 : 1024,
                    maxWidth: $favicon ? 512 : 2048,
                    maxHeight: $favicon ? 512 : 2048,
                    allowIcon: true,
                ),
            ],
        ];
    }

    /**
     * Include the route asset in validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'asset' => $this->route('asset'),
        ]);
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose an image to upload.',
            'file.mimes' => 'Upload a PNG, JPG, WebP, or ICO image. SVG files are not allowed.',
            'file.mimetypes' => 'Upload a PNG, JPG, WebP, or ICO image. SVG files are not allowed.',
            'file.max' => 'The image is too large.',
        ];
    }
}
