<?php

namespace App\Enums;

enum EscalationType: string
{
    case Sla = 'sla';
    case Volume = 'volume';
}
