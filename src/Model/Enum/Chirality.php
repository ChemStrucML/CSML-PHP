<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model\Enum;

enum Chirality: string
{
    case R = 'R';
    case S = 'S';
    case None = 'none';
}
