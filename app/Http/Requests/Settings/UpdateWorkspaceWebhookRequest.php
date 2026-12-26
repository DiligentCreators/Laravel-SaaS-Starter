<?php

namespace App\Http\Requests\Settings;

use App\Models\Team;
use App\Models\WorkspaceWebhook;
use App\Rules\SafeWebhookUrl;
use App\Webhooks\WorkspaceWebhookEvents;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkspaceWebhookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $team = $this->route('current_team');
        $webhook = $this->route('webhook');

        return $team instanceof Team
            && $webhook instanceof WorkspaceWebhook
            && $webhook->team_id === $team->id
            && ($this->user()?->hasWorkspacePermission($team, 'settings.edit') ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:2048', new SafeWebhookUrl],
            'description' => ['nullable', 'string', 'max:255'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['required', 'string', Rule::in(app(WorkspaceWebhookEvents::class)->keys())],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
