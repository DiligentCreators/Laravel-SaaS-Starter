<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Api\IssueApiToken;
use App\Enums\ApiTokenAbility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreApiTokenRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApiTokenController extends Controller
{
    public function __construct(private IssueApiToken $issueApiToken) {}

    /**
     * Show the API token settings page.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('settings/api-tokens', [
            'tokens' => $request->user()
                ->tokens()
                ->latest()
                ->get()
                ->map(fn ($token) => [
                    'id' => $token->id,
                    'name' => $token->name,
                    'abilities' => $token->abilities,
                    'lastUsedAt' => $token->last_used_at?->toISOString(),
                    'expiresAt' => $token->expires_at?->toISOString(),
                ]),
            'abilities' => collect(ApiTokenAbility::cases())->map(fn (ApiTokenAbility $ability) => [
                'value' => $ability->value,
                'label' => $ability->label(),
            ]),
            'plainTextToken' => $request->session()->get('plainTextToken'),
            'tokenLifetimeDays' => (int) config('api.token_lifetime_days'),
        ]);
    }

    /**
     * Create a personal access token for the authenticated user.
     */
    public function store(StoreApiTokenRequest $request): RedirectResponse
    {
        $token = $this->issueApiToken->handle(
            $request->user(),
            $request->validated('token_name'),
            $request->validated('abilities'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('API token created.')]);

        return to_route('api-tokens.index')->with('plainTextToken', $token->plainTextToken);
    }

    /**
     * Revoke one of the authenticated user's personal access tokens.
     */
    public function destroy(Request $request, int $token): RedirectResponse
    {
        $deleted = $request->user()->tokens()->whereKey($token)->delete();

        abort_if($deleted === 0, 404);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('API token revoked.')]);

        return to_route('api-tokens.index');
    }
}
