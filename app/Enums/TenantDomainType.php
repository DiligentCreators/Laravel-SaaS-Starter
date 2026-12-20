<?php

namespace App\Enums;

enum TenantDomainType: string
{
    case Subdomain = 'subdomain';
    case Custom = 'custom';
}
