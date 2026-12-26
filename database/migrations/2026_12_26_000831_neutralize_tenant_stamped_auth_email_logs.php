<?php

use App\Enums\EmailLogOrigin;
use App\Mail\AuthMail;
use App\Mail\EmailBodyRedactor;
use App\Models\EmailLog;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Reclassify tenant-stamped authentication mail as Central and redact secrets.
     */
    public function up(): void
    {
        $authMail = app(AuthMail::class);
        $redactor = app(EmailBodyRedactor::class);

        EmailLog::query()
            ->where('origin', EmailLogOrigin::Tenant)
            ->orderBy('id')
            ->eachById(function (EmailLog $log) use ($authMail, $redactor): void {
                if (! $authMail->looksLikeAuthContent($log->subject, $log->html_body, $log->text_body)) {
                    return;
                }

                $log->forceFill([
                    'origin' => EmailLogOrigin::Central,
                    'team_id' => null,
                    'html_body' => $redactor->redact($log->html_body),
                    'text_body' => $redactor->redact($log->text_body),
                    'error' => filled($log->error) ? 'The mail provider could not send this message.' : $log->error,
                ])->save();
            });
    }

    /**
     * Authentication tokens cannot be restored after redaction.
     */
    public function down(): void
    {
        //
    }
};
