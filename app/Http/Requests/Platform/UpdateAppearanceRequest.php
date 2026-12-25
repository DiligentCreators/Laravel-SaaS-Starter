<?php

namespace App\Http\Requests\Platform;

use App\Enums\ThemePreset;
use App\Rules\ValidThemeColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppearanceRequest extends FormRequest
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
        $color = ['required', 'string', new ValidThemeColor];
        $optionalColor = ['nullable', 'string', new ValidThemeColor];

        return [
            'preset' => ['required', 'string', Rule::enum(ThemePreset::class)],
            'light_primary' => $color,
            'light_accent' => $color,
            'light_canvas' => $color,
            'light_sidebar' => $color,
            'dark_primary' => $optionalColor,
            'dark_accent' => $optionalColor,
            'dark_canvas' => $optionalColor,
            'dark_sidebar' => $optionalColor,
            'allow_workspace_theme_override' => ['required', 'boolean'],
        ];
    }

    /**
     * Prepare checkbox and color input for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'allow_workspace_theme_override' => $this->boolean('allow_workspace_theme_override'),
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
            'preset.required' => 'Choose a theme preset.',
            'preset.enum' => 'Choose a supported theme preset.',
            'light_primary.required' => 'Enter the light primary color.',
            'light_accent.required' => 'Enter the light accent color.',
            'light_canvas.required' => 'Enter the light canvas color.',
            'light_sidebar.required' => 'Enter the light sidebar color.',
        ];
    }
}
