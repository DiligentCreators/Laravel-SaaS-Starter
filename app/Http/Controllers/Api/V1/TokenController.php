<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Api\IssueApiToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IssueApiTokenRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Sanctum\PersonalAccessToken;

class TokenController extends Controller
{
    public function __construct(
        private IssueApiToken $issueApiToken,
        private TwoFactorAuthenticationProvider $twoFactorAuthenticationProvider,
    ) {}

    /**
     * Exchange valid credentials for a personal access token.
     */
    public function store(IssueApiTokenRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('The provided credentials are incorrect.')],
            ]);
        }

        abort_unless($user->hasVerifiedEmail(), 403, __('Your email address is not verified.'));

        $this->ensureTwoFactorCodeIsValid($user, $request->validated('two_factor_code'));

        $token = $this->issueApiToken->handle(
            $user,
            $request->validated('token_name'),
            $request->validated('abilities'),
        );

        return response()->json([
            'token' => $token->plainTextToken,
            'abilities' => $token->accessToken->abilities,
            'expires_at' => $token->accessToken->expires_at?->toISOString(),
        ], 201);
    }

    /**
     * Revoke the token used to authenticate the current request.
     */
    public function destroy(Request $request): Response
    {
        $token = $request->user()?->currentAccessToken();

        abort_unless($token instanceof PersonalAccessToken, 403);

        $token->delete();

        return response()->noContent();
    }

    /**
     * Require a valid two-factor code when the user has confirmed two-factor authentication.
     */
    private function ensureTwoFactorCodeIsValid(User $user, ?string $code): void
    {
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return;
        }

        if (! is_string($code) || $code === '') {
            throw ValidationException::withMessages([
                'two_factor_code' => [__('A two-factor authentication code is required.')],
            ]);
        }

        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

        if (! $this->twoFactorAuthenticationProvider->verify($secret, $code)) {
            throw ValidationException::withMessages([
                'two_factor_code' => [__('The provided two factor authentication code was invalid.')],
            ]);
        }
    }
}
