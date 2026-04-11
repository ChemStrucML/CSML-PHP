<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Config;

final readonly class RenderConfig
{
    public function __construct(
        public float $bondLength = 60.0,
        public float $bondWidth = 1.5,
        public float $doubleBondSpacing = 4.0,
        public float $fontSize = 14.0,
        public string $fontFamily = 'Arial, Helvetica, sans-serif',
        public float $padding = 20.0,
        public bool $showAllCarbons = false,
        public bool $showImplicitHydrogens = true,
        public bool $useColoredAtoms = false,
        public string $backgroundColor = 'transparent',
        public string $defaultBondColor = '#000000',
        public float $aromaticCircleRatio = 0.6,
    ) {
    }
}
