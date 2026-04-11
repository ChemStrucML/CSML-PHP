<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Layout;

use ChemStrucML\Csml\Config\RenderConfig;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Model\Point;

final readonly class LayoutEngine
{
    private RingLayoutStrategy $ringLayout;

    private FusedRingLayoutStrategy $fusedRingLayout;

    private ChainTraversalStrategy $chainTraversal;

    private float $bondLength;

    public function __construct(
        private RenderConfig $config = new RenderConfig(),
    ) {
        $this->bondLength = $this->config->bondLength;
        $this->ringLayout = new RingLayoutStrategy();
        $this->fusedRingLayout = new FusedRingLayoutStrategy();
        $this->chainTraversal = new ChainTraversalStrategy(
            new ChainLayoutStrategy(),
            new BranchLayoutStrategy(),
        );
    }

    public function layout(Molecule $molecule): void
    {
        $context = new LayoutContext(bondLength: $this->bondLength);

        // Step 1: Apply any pre-assigned coordinates
        foreach ($molecule->atoms as $atom) {
            if ($atom->position !== null) {
                $context->place($atom->id, $atom->position);
            }
        }

        // Step 2: Layout rings first
        $this->layoutRings($molecule, $context);

        // Step 3: Layout fused rings
        $this->layoutFusedRings($molecule, $context);

        // Step 4: Layout remaining atoms via chain/branch traversal
        $this->chainTraversal->traverse($molecule, $context);

        // Step 5: Apply positions back to atoms
        foreach ($molecule->atoms as $atom) {
            $pos = $context->getPosition($atom->id);
            if ($pos instanceof \ChemStrucML\Csml\Model\Point) {
                $atom->position = $pos;
            }
        }
    }

    private function layoutRings(Molecule $molecule, LayoutContext $context): void
    {
        // First pass: layout non-fused rings and the first ring of each fused system
        foreach ($molecule->rings as $ring) {
            // Skip if all members are already placed
            $allPlaced = true;
            foreach ($ring->members as $memberId) {
                if (! $context->isPlaced($memberId)) {
                    $allPlaced = false;
                    break;
                }
            }
            if ($allPlaced) {
                continue;
            }

            // Check if any member is already placed (partially placed ring from fusion)
            $anyPlaced = false;
            foreach ($ring->members as $memberId) {
                if ($context->isPlaced($memberId)) {
                    $anyPlaced = true;
                    break;
                }
            }

            if ($anyPlaced) {
                continue; // Will be handled by fused ring layout
            }

            // Find center position: offset from already-placed rings to avoid overlap
            $center = $this->findRingCenter($context);

            // If this ring participates in a fused system, orient it so the shared edge
            // faces right — that way the partner ring extends sideways (horizontal layout)
            // rather than ending up at the bottom.
            $startAngle = $this->computeFusedStartAngle($ring, $molecule);

            $positions = $this->ringLayout->layout($ring, $context, $center, $startAngle);
            foreach ($positions as $atomId => $position) {
                $context->place($atomId, $position);
            }
        }
    }

    private function computeFusedStartAngle(\ChemStrucML\Csml\Model\Ring $ring, Molecule $molecule): ?float
    {
        $sharedIndices = [];
        foreach ($molecule->fusedRings as $fused) {
            if (! in_array($ring->id, $fused->ringIds, true)) {
                continue;
            }
            foreach ($fused->sharedAtoms as $sharedAtomId) {
                $idx = array_search($sharedAtomId, $ring->members, true);
                if ($idx !== false) {
                    $sharedIndices[] = $idx;
                }
            }
        }

        if ($sharedIndices === []) {
            return null;
        }

        $step = 2 * M_PI / $ring->size;
        $avgIndex = array_sum($sharedIndices) / count($sharedIndices);

        // RingLayoutStrategy places member i at angle (start + i*step). We want the
        // shared atoms' midpoint to land at angle 0 (pointing right).
        return -$avgIndex * $step;
    }

    private function findRingCenter(LayoutContext $context): Point
    {
        $allPositions = $context->getAllPositions();
        if ($allPositions === []) {
            return new Point(0.0, 0.0);
        }

        // Place new ring to the right of existing atoms
        $maxX = -PHP_FLOAT_MAX;
        foreach ($allPositions as $pos) {
            $maxX = max($maxX, $pos->x);
        }

        return new Point($maxX + $this->bondLength * 3, 0.0);
    }

    private function layoutFusedRings(Molecule $molecule, LayoutContext $context): void
    {
        foreach ($molecule->fusedRings as $fused) {
            foreach ($fused->ringIds as $ringId) {
                $ring = $molecule->rings[$ringId] ?? null;
                if ($ring === null) {
                    continue;
                }

                // Check if this ring still needs placement
                $needsPlacement = false;
                foreach ($ring->members as $memberId) {
                    if (! $context->isPlaced($memberId)) {
                        $needsPlacement = true;
                        break;
                    }
                }

                if (! $needsPlacement) {
                    continue;
                }

                $positions = $this->fusedRingLayout->layout($ring, $fused, $context);
                foreach ($positions as $atomId => $position) {
                    if (! $context->isPlaced($atomId)) {
                        $context->place($atomId, $position);
                    }
                }
            }
        }
    }

}
