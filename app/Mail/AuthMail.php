<?php

namespace App\Mail;

use App\Notifications\Auth\ResetPassword;
use App\Notifications\Auth\VerifyEmail;
use Illuminate\Auth\Notifications\ResetPassword as FrameworkResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail as FrameworkVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\Mime\Email;

class AuthMail
{
    /**
     * Fortify and first-party authentication route names.
     *
     * @var list<string>
     */
    private const AUTH_ROUTE_NAMES = [
        'login',
        'login.store',
        'logout',
        'register',
        'register.store',
        'password.request',
        'password.email',
        'password.reset',
        'password.update',
        'password.confirm',
        'password.confirm.store',
        'password.confirmation',
        'verification.notice',
        'verification.verify',
        'verification.send',
        'two-factor.login',
        'two-factor.login.store',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.disable',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'two-factor.regenerate-recovery-codes',
        'passkey.login-options',
        'passkey.login',
        'passkey.confirm-options',
        'passkey.confirm',
        'passkey.registration-options',
        'passkey.store',
        'passkey.destroy',
        'user-password.update',
        'user-profile-information.update',
        'socialite.redirect',
        'socialite.callback',
    ];

    /**
     * Determine whether the current request is a Fortify or auth route.
     */
    public function isAuthRequest(Request $request): bool
    {
        if ($request->routeIs(self::AUTH_ROUTE_NAMES)) {
            return true;
        }

        return $request->is([
            'login',
            'logout',
            'register',
            'forgot-password',
            'reset-password',
            'reset-password/*',
            'email/verify',
            'email/verify/*',
            'email/verification-notification',
            'two-factor-challenge',
            'user/confirm-password',
            'user/confirmed-password-status',
            'user/password',
            'user/profile-information',
            'user/two-factor-authentication',
            'user/confirmed-two-factor-authentication',
            'user/two-factor-qr-code',
            'user/two-factor-secret-key',
            'user/two-factor-recovery-codes',
            'user/passkeys',
            'user/passkeys/*',
            'passkeys/*',
            'auth/*',
        ]);
    }

    /**
     * Determine whether a sending message is authentication mail.
     *
     * @param  array<string, mixed>  $data
     */
    public function isAuthMessage(?Email $message = null, array $data = []): bool
    {
        $notification = $data['__laravel_notification'] ?? null;

        if (is_string($notification) && $this->isAuthNotification($notification)) {
            return true;
        }

        if ($message === null) {
            return false;
        }

        return $this->looksLikeAuthContent(
            $message->getSubject(),
            $this->stringBody($message->getHtmlBody()),
            $this->stringBody($message->getTextBody()),
        );
    }

    /**
     * Determine whether a stored log looks like authentication mail.
     */
    public function looksLikeAuthContent(?string $subject, ?string $htmlBody, ?string $textBody): bool
    {
        $haystack = strtolower(trim(($subject ?? '')."\n".($htmlBody ?? '')."\n".($textBody ?? '')));

        if ($haystack === '') {
            return false;
        }

        foreach ([
            'reset password',
            'reset your password',
            'password reset',
            'verify email',
            'verify your email',
            '/reset-password/',
            '/email/verify/',
            'password.reset',
        ] as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return (bool) preg_match('/[?&](token|signature|expires)=/i', $haystack);
    }

    /**
     * Determine whether a notification class sends authentication mail.
     */
    public function isAuthNotification(string $notification): bool
    {
        return in_array($notification, [
            ResetPassword::class,
            VerifyEmail::class,
            FrameworkResetPassword::class,
            FrameworkVerifyEmail::class,
        ], true);
    }

    /**
     * Normalize a Symfony body value to a string.
     */
    private function stringBody(mixed $body): ?string
    {
        return is_string($body) ? $body : null;
    }
}
