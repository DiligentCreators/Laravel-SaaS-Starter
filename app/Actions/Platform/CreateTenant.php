<?php

namespace App\Actions\Platform;

use App\Actions\Branches\CreateBranch;
use App\Actions\Teams\CreateTeam;
use App\Audit\AuditLogger;
use App\Enums\TeamRole;
use App\Models\Plan;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Teams\TenantOwnerWelcome;
use App\Routing\ReservedSlugs;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTenant
{
    public function __construct(
        private CreateTeam $createTeam,
        private CreateBranch $createBranch,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Create a tenant and assign an owner without switching the platform admin.
     *
     * @param  array{
     *     name: string,
     *     slug?: string|null,
     *     owner_mode: string,
     *     owner_name?: string|null,
     *     owner_email: string,
     *     owner_password?: string|null,
     *     send_welcome: bool
     * }  $data
     */
    public function handle(User $actor, array $data): Team
    {
        return DB::transaction(function () use ($actor, $data): Team {
            [$owner, $ownerCreated] = $this->resolveOwner($data);

            $attributes = [
                'name' => $data['name'],
                'is_personal' => false,
            ];

            if (filled($data['slug'] ?? null)) {
                $slug = strtolower((string) $data['slug']);

                if (app(ReservedSlugs::class)->isReservedForTenant($slug)) {
                    throw ValidationException::withMessages([
                        'slug' => __('This slug is reserved and cannot be used.'),
                    ]);
                }

                $attributes['slug'] = $slug;
            }

            $team = Team::create($attributes);

            $freePlan = Plan::query()->where('slug', 'free')->first();

            if ($freePlan !== null) {
                $team->forceFill(['plan_id' => $freePlan->id])->save();
            }

            $team->memberships()->create([
                'user_id' => $owner->id,
                'role' => TeamRole::Owner,
            ]);

            $this->createBranch->handle($team, 'Main', isDefault: true, members: [$owner]);

            if (! $owner->is($actor)) {
                $owner->switchTeam($team);
            }

            if ($data['send_welcome']) {
                $owner->notify(new TenantOwnerWelcome($team, $ownerCreated));
            }

            $this->auditLogger->record(
                $actor,
                $team,
                'platform.tenant.created',
                $team,
                [
                    'owner_id' => $owner->id,
                    'owner_email' => $owner->email,
                    'owner_created' => $ownerCreated,
                ],
            );

            return $team;
        });
    }

    /**
     * Create a new owner or link an existing user by exact email.
     *
     * @param  array{
     *     owner_mode: string,
     *     owner_name?: string|null,
     *     owner_email: string,
     *     owner_password?: string|null
     * }  $data
     * @return array{0: User, 1: bool}
     */
    private function resolveOwner(array $data): array
    {
        if ($data['owner_mode'] === 'existing') {
            $owner = User::query()->where('email', $data['owner_email'])->first();

            if ($owner === null) {
                throw ValidationException::withMessages([
                    'owner_email' => __('No user exists with that email address.'),
                ]);
            }

            return [$owner, false];
        }

        $existing = User::query()->where('email', $data['owner_email'])->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'owner_email' => __('A user with that email already exists. Link the existing account instead.'),
            ]);
        }

        $owner = User::create([
            'name' => (string) ($data['owner_name'] ?? ''),
            'email' => $data['owner_email'],
            'password' => (string) ($data['owner_password'] ?? ''),
        ]);

        $this->createTeam->handle($owner, $owner->name."'s Team", isPersonal: true);

        $owner->sendEmailVerificationNotification();

        return [$owner, true];
    }
}
