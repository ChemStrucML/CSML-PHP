<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Renderer;

use ChemStrucML\Csml\Config\RenderConfig;
use ChemStrucML\Csml\Layout\GeometryUtil;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Model\Ring;

final readonly class RingRenderer
{
    public function __construct(
        private RenderConfig $config,
    ) {
    }

    public function render(Ring $ring, Molecule $molecule, SvgDocument $svg): void
    {
        if (! $ring->aromatic) {
            return;
        }

        // Calculate ring center
        $positions = [];
        foreach ($ring->members as $memberId) {
            $atom = $molecule->getAtom($memberId);
            if ($atom?->position instanceof \ChemStrucML\Csml\Model\Point) {
                $positions[] = $atom->position;
            }
        }

        if (count($positions) < 3) {
            return;
        }

        $center = GeometryUtil::centroid(...$positions);

        // Calculate average distance to center for radius
        $avgDist = 0.0;
        foreach ($positions as $pos) {
            $avgDist += GeometryUtil::distance($center, $pos);
        }
        $avgDist /= count($positions);

        $circleRadius = $avgDist * $this->config->aromaticCircleRatio;

        $svg->circle($center->x, $center->y, $circleRadius, [
            'fill' => 'none',
            'stroke' => $this->config->defaultBondColor,
            'stroke-width' => sprintf('%.1f', $this->config->bondWidth),
        ]);
    }
}
