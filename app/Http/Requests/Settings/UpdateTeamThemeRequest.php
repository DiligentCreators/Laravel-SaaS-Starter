<?php

namespace App\Http\Requests\Settings;

use App\Enums\ThemeMode;
use App\Enums\ThemePreset;
use App\Rules\ValidThemeColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamThemeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $requiredWhenCustom = ['nullable', 'required_if:theme_mode,'.ThemeMode::Custom->value, 'string', new ValidThemeColor];
        $optionalColor = ['nullable', 'string', new ValidThemeColor];

        return [
            'theme_mode' => ['required', 'string', Rule::enum(ThemeMode::class)],
            'preset' => ['nullable', 'required_if:theme_mode,'.ThemeMode::Custom->value, 'string', Rule::enum(ThemePreset::class)],
            'light_primary' => $requiredWhenCustom,
            'light_accent' => $optionalColor,
            'light_canvas' => $optionalColor,
            'light_sidebar' => $optionalColor,
            'dark_primary' => $optionalColor,
            'dark_accent' => $optionalColor,
            'dark_canvas' => $optionalColor,
            'dark_sidebar' => $optionalColor,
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
            'theme_mode.required' => 'Choose whether this workspace inherits the Central theme.',
            'theme_mode.enum' => 'Choose inherit or a custom workspace theme.',
            'preset.required_if' => 'Choose a theme preset.',
            'light_primary.required_if' => 'Enter the workspace primary color.',
        ];
    }
}
