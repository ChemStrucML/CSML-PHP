<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model\Enum;

enum CopolymerPattern: string
{
    case Alternating = 'alternating';
    case Random = 'random';
    case Block = 'block';
    case Graft = 'graft';
}
