<?php

namespace App\Actions\Teams;

use App\Actions\Branches\CreateBranch;
use App\Enums\TeamRole;
use App\Models\Plan;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTeam
{
    /**
     * Create a new team and add the user as owner.
     */
    public function __construct(private CreateBranch $createBranch) {}

    public function handle(User $user, string $name, bool $isPersonal = false): Team
    {
        return DB::transaction(function () use ($user, $name, $isPersonal) {
            $team = Team::create([
                'name' => $name,
                'is_personal' => $isPersonal,
            ]);

            $freePlan = Plan::query()->where('slug', 'free')->first();

            if ($freePlan !== null) {
                $team->forceFill(['plan_id' => $freePlan->id])->save();
            }

            $team->memberships()->create([
                'user_id' => $user->id,
                'role' => TeamRole::Owner,
            ]);

            $this->createBranch->handle($team, 'Main', isDefault: true, members: [$user]);

            $user->switchTeam($team);

            return $team;
        });
    }
}
