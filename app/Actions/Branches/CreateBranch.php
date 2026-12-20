<?php

namespace App\Actions\Branches;

use App\Models\Branch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateBranch
{
    /**
     * Create a branch and optionally assign the given users.
     *
     * @param  list<User>  $members
     */
    public function handle(Team $team, string $name, bool $isDefault = false, array $members = []): Branch
    {
        return DB::transaction(function () use ($team, $name, $isDefault, $members) {
            $branch = $team->branches()->create([
                'name' => $name,
                'is_default' => $isDefault,
            ]);

            foreach ($members as $member) {
                $branch->members()->syncWithoutDetaching([
                    $member->id => ['team_id' => $team->id],
                ]);
            }

            return $branch;
        });
    }
}
