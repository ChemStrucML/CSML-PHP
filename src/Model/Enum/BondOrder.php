<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model\Enum;

enum BondOrder: string
{
    case Single = 'single';
    case Double = 'double';
    case Triple = 'triple';
    case Aromatic = 'aromatic';
    case Dative = 'dative';
    case Hydrogen = 'hydrogen';
    case Any = 'any';

    public function lineCount(): int
    {
        return match ($this) {
            self::Single, self::Aromatic, self::Dative, self::Hydrogen, self::Any => 1,
            self::Double => 2,
            self::Triple => 3,
        };
    }
}
