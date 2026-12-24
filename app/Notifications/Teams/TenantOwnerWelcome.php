<?php

namespace App\Notifications\Teams;

use App\Models\Team;
use App\Notifications\Concerns\RespectsMailDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantOwnerWelcome extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsMailDelivery;

    /**
     * Welcome mail queues by default until platform settings change delivery.
     */
    protected function queuesMailByDefault(): bool
    {
        return true;
    }

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Team $team,
        public bool $ownerCreated,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('You are the owner of :teamName', ['teamName' => $this->team->name]))
            ->line(__('You have been assigned as the owner of :teamName.', [
                'teamName' => $this->team->name,
            ]));

        if ($this->ownerCreated) {
            $message->line(__('Sign in with your email address. If you need to choose a new password, use the password reset form. This email never includes a password.'));
        } else {
            $message->line(__('Sign in with your existing account to open the tenant.'));
        }

        return $message
            ->action(__('Log in'), route('login'))
            ->line(__('Password reset: :url', ['url' => route('password.request')]));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'team_id' => $this->team->id,
            'team_name' => $this->team->name,
            'owner_created' => $this->ownerCreated,
        ];
    }
}
