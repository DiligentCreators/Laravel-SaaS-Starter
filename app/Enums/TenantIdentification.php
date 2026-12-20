<?php

namespace App\Enums;

enum TenantIdentification: string
{
    case Path = 'path';
    case Subdomain = 'subdomain';
    case Custom = 'custom';
}
