<?php

namespace App\Http\Controllers\Auth;

use App\Auth\AuthenticateSocialUser;
use App\Http\Controllers\Controller;
use App\Http\Responses\Concerns\RedirectsToCurrentTeam;
use App\Support\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class SocialiteController extends Controller
{
    use RedirectsToCurrentTeam;

    /**
     * Redirect the user to the social provider.
     */
    public function redirect(string $provider): SymfonyRedirectResponse|RedirectResponse
    {
        $this->ensureProviderIsAvailable($provider);

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Authenticate the user from the social provider callback.
     */
    public function callback(Request $request, string $provider, AuthenticateSocialUser $authenticateSocialUser): RedirectResponse
    {
        $this->ensureProviderIsAvailable($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
            $user = $authenticateSocialUser->handle($provider, $socialUser);
        } catch (ValidationException $exception) {
            return redirect()->route('login')->withErrors($exception->errors());
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => __('Social sign-in was cancelled or could not be completed.'),
            ]);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => false,
            ]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended($this->redirectPathForCurrentTeam($request, '/dashboard'));
    }

    /**
     * Abort when the provider is disabled or not configured.
     */
    private function ensureProviderIsAvailable(string $provider): void
    {
        abort_unless(in_array($provider, Product::socialProviders(), true), 404);
    }
}
