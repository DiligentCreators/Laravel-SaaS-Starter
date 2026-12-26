<?php

namespace App\Mail;

use App\Enums\MailDriver;
use App\Models\Team;
use App\Models\TeamMailSetting;
use App\Tenancy\TenantContext;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

class ApplyTenantMailSettings
{
    public function __construct(
        private TenantContext $tenantContext,
        private TeamMailSettings $teamMailSettings,
        private SmtpHostGuard $smtpHostGuard,
    ) {}

    /**
     * Resolve the current workspace mail settings when an override is allowed.
     */
    public function currentOverride(): ?TeamMailSetting
    {
        $team = $this->tenantContext->tenant();

        if (! $team instanceof Team || ! $this->teamMailSettings->overridesAllowed()) {
            return null;
        }

        $settings = $this->teamMailSettings->current($team);

        if (! $settings instanceof TeamMailSetting || ! $settings->usesCustomProvider()) {
            return null;
        }

        return $settings;
    }

    /**
     * Build an isolated mailer for a workspace provider without mutating global config.
     */
    public function mailerFor(TeamMailSetting $settings): Mailer
    {
        $config = $this->configuration($settings);
        $mailer = Mail::build($config);

        if (filled($settings->from_address)) {
            $mailer->alwaysFrom($settings->from_address, $settings->from_name);
        }

        $this->pinSmtpPeerName($mailer, $settings);

        return $mailer;
    }

    /**
     * Build the transport configuration for a workspace provider.
     *
     * @return array<string, mixed>
     */
    public function configuration(TeamMailSetting $settings): array
    {
        $mailer = $settings->mailer ?? MailDriver::Log;

        if ($mailer === MailDriver::Smtp) {
            $reason = $this->smtpHostGuard->reason((string) $settings->smtp_host, $settings->smtp_port, true);

            if ($reason !== null) {
                return $this->blockedSmtpConfiguration();
            }
        }

        if (app()->environment('testing') && config('mail.default') === 'array') {
            return [
                'name' => 'workspace-'.$mailer->value,
                'transport' => 'array',
            ];
        }

        return match ($mailer) {
            MailDriver::Log => [
                'name' => 'workspace-log',
                'transport' => 'log',
                'channel' => config('mail.mailers.log.channel'),
            ],
            MailDriver::Smtp => $this->smtpConfiguration($settings),
            MailDriver::Postmark => [
                'name' => 'workspace-postmark',
                'transport' => 'smtp',
                'scheme' => 'smtp',
                'host' => 'smtp.postmarkapp.com',
                'port' => 587,
                'username' => $settings->postmark_token,
                'password' => $settings->postmark_token,
                'timeout' => SmtpHostGuard::TIMEOUT_SECONDS,
                'local_domain' => config('mail.mailers.smtp.local_domain'),
                'message_stream_id' => $settings->postmark_message_stream,
            ],
            MailDriver::Mailgun => [
                'name' => 'workspace-mailgun',
                'transport' => 'smtp',
                'scheme' => 'smtp',
                'host' => ($settings->mailgun_region === 'eu') ? 'smtp.eu.mailgun.org' : 'smtp.mailgun.org',
                'port' => 587,
                'username' => $settings->mailgun_username,
                'password' => $settings->mailgun_secret,
                'timeout' => SmtpHostGuard::TIMEOUT_SECONDS,
                'local_domain' => $settings->mailgun_domain,
            ],
            MailDriver::Ses => [
                'name' => 'workspace-ses',
                'transport' => 'ses',
                'key' => $settings->ses_key,
                'secret' => $settings->ses_secret,
                'region' => $settings->ses_region ?: 'us-east-1',
            ],
        };
    }

    /**
     * Build SMTP configuration that connects to a checked IP with the original TLS name.
     *
     * @return array<string, mixed>
     */
    private function smtpConfiguration(TeamMailSetting $settings): array
    {
        $host = (string) $settings->smtp_host;
        $port = (int) $settings->smtp_port;
        $reason = $this->smtpHostGuard->reason($host, $port, true);

        if ($reason !== null) {
            return $this->blockedSmtpConfiguration();
        }

        $pinned = $this->smtpHostGuard->pinnedAddress($host);

        if ($pinned === null) {
            return $this->blockedSmtpConfiguration();
        }

        return [
            'name' => 'workspace-smtp',
            'transport' => 'smtp',
            'scheme' => $settings->smtp_scheme,
            'host' => $pinned,
            'port' => $port,
            'username' => $settings->smtp_username,
            'password' => $settings->smtp_password,
            'timeout' => SmtpHostGuard::TIMEOUT_SECONDS,
            'local_domain' => config('mail.mailers.smtp.local_domain'),
            'peer_name' => $host,
        ];
    }

    /**
     * Refuse the send through a transport that never contacts the SMTP host.
     *
     * @return array<string, mixed>
     */
    private function blockedSmtpConfiguration(): array
    {
        return [
            'name' => 'workspace-smtp-blocked',
            'transport' => RejectedWorkspaceMailTransport::NAME,
        ];
    }

    /**
     * Keep TLS certificate checks bound to the original hostname after pinning the IP.
     */
    private function pinSmtpPeerName(Mailer $mailer, TeamMailSetting $settings): void
    {
        if ($settings->mailer !== MailDriver::Smtp || ! filled($settings->smtp_host)) {
            return;
        }

        $transport = $mailer->getSymfonyTransport();

        if (! $transport instanceof EsmtpTransport) {
            return;
        }

        $stream = $transport->getStream();

        if (! $stream instanceof SocketStream) {
            return;
        }

        $options = $stream->getStreamOptions();
        $options['ssl']['peer_name'] = $settings->smtp_host;
        $options['ssl']['verify_peer'] = true;
        $options['ssl']['verify_peer_name'] = true;
        $stream->setStreamOptions($options);
        $stream->setTimeout((float) SmtpHostGuard::TIMEOUT_SECONDS);
    }
}
