<?php

namespace App\Http\Requests\Settings;

use App\Models\Team;
use App\Rules\BrandingImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTeamLogoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $team = $this->route('current_team');

        return $team instanceof Team
            && $this->user()?->hasWorkspacePermission($team, 'settings.edit') === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:1024',
                'mimes:png,jpg,jpeg,webp,ico',
                'mimetypes:image/png,image/jpeg,image/jpg,image/webp,image/x-icon,image/vnd.microsoft.icon,image/ico,application/octet-stream',
                new BrandingImage(maxKilobytes: 1024, maxWidth: 2048, maxHeight: 2048, allowIcon: true),
            ],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a workspace logo to upload.',
            'file.mimes' => 'Upload a PNG, JPG, WebP, or ICO image. SVG files are not allowed.',
            'file.mimetypes' => 'Upload a PNG, JPG, WebP, or ICO image. SVG files are not allowed.',
            'file.max' => 'The workspace logo must be 1 MB or smaller.',
        ];
    }
}
