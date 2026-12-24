<?php

namespace App\Mail;

use App\Enums\EmailLogOrigin;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;

class EmailLogOriginResolver
{
    public function __construct(
        private TenantContext $context,
        private Request $request,
    ) {}

    /**
     * Resolve the origin stamp for the current send.
     *
     * Tenant mail is stamped only from TenantContext. A tenant request that
     * cannot resolve a tenant is skipped so it is never guessed as central.
     *
     * @return array{origin: EmailLogOrigin, team_id: int|null}|null
     */
    public function resolve(): ?array
    {
        if ($this->context->hasTenant()) {
            return [
                'origin' => EmailLogOrigin::Tenant,
                'team_id' => $this->context->id(),
            ];
        }

        if ($this->context->isolationRequired() && $this->requestHasTeamParameter()) {
            return null;
        }

        return [
            'origin' => EmailLogOrigin::Central,
            'team_id' => null,
        ];
    }

    /**
     * Determine whether the current request is bound to a tenant route.
     */
    private function requestHasTeamParameter(): bool
    {
        $route = $this->request->route();

        if ($route === null) {
            return false;
        }

        return $route->hasParameter('current_team') || $route->hasParameter('team');
    }
}
