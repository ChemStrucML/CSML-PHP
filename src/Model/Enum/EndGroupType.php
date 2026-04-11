<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model\Enum;

enum EndGroupType: string
{
    case Open = 'open';
    case Capped = 'capped';
    case Cyclic = 'cyclic';
}
