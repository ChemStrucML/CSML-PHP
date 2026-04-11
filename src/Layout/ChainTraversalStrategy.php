<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Layout;

use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Model\Point;

final readonly class ChainTraversalStrategy
{
    public function __construct(
        private ChainLayoutStrategy $chainLayout,
        private BranchLayoutStrategy $branchLayout,
    ) {
    }

    public function traverse(Molecule $molecule, LayoutContext $context): void
    {
        $bondLength = $context->bondLength;

        $visited = [];
        $zigzagCounter = [];

        if ($context->getAllPositions() === []) {
            $firstAtom = array_key_first($molecule->atoms);
            if ($firstAtom !== null) {
                $context->place($firstAtom, new Point(0.0, 0.0));
            }
        }

        $maxIterations = count($molecule->atoms) + 1;
        $iteration = 0;

        while ($iteration++ < $maxIterations) {
            $progress = false;

            foreach (array_keys($molecule->atoms) as $atomId) {
                if (! $context->isPlaced($atomId)) {
                    continue;
                }
                if (isset($visited[$atomId])) {
                    continue;
                }
                $visited[$atomId] = true;

                $neighbors = $molecule->getNeighbors($atomId);
                $fromPos = $context->getPosition($atomId);
                if (!$fromPos instanceof Point) {
                    continue;
                }

                $existingAngles = [];
                foreach ($neighbors as $neighborId) {
                    $neighborPos = $context->getPosition($neighborId);
                    if ($neighborPos instanceof Point) {
                        $existingAngles[] = GeometryUtil::angleBetween($fromPos, $neighborPos);
                    }
                }

                $unplacedNeighbors = [];
                foreach ($neighbors as $neighborId) {
                    if (! $context->isPlaced($neighborId)) {
                        $unplacedNeighbors[] = $neighborId;
                    }
                }

                if ($unplacedNeighbors === []) {
                    continue;
                }

                $doubleBondNeighbors = [];
                $chainNeighbors = [];
                foreach ($unplacedNeighbors as $neighborId) {
                    if ($this->isMultiBond($molecule, $atomId, $neighborId)) {
                        $doubleBondNeighbors[] = $neighborId;
                    } else {
                        $chainNeighbors[] = $neighborId;
                    }
                }

                // Place chain neighbors first using only the pre-existing angles, so a
                // chain continuation isn't perturbed by a double-bond substituent placed
                // in the same iteration.
                if (count($chainNeighbors) === 1 && count($existingAngles) < 2) {
                    $neighborId = $chainNeighbors[0];
                    $zigzagCounter[$atomId] ??= 0;
                    $newPos = $this->chainLayout->placeNext(
                        $fromPos,
                        $context,
                        $existingAngles,
                        $zigzagCounter[$atomId],
                    );
                    $context->place($neighborId, $newPos);
                    $zigzagCounter[$neighborId] = $zigzagCounter[$atomId] + 1;
                    $existingAngles[] = GeometryUtil::angleBetween($fromPos, $newPos);
                    $progress = true;
                } elseif ($chainNeighbors !== []) {
                    foreach ($chainNeighbors as $neighborId) {
                        $angle = $this->branchLayout->findBranchAngle($existingAngles);
                        $newPos = $this->branchLayout->placeBranch($fromPos, $angle, $bondLength);
                        $context->place($neighborId, $newPos);
                        $existingAngles[] = $angle;
                        $progress = true;
                    }
                }

                foreach ($doubleBondNeighbors as $neighborId) {
                    $angles = $existingAngles;

                    // Chain-end carbonyls (one real bond, no continuation): pretend the
                    // chain continues in zigzag, so the bisector lands on the "outside"
                    // of the imagined three-carbon bond angle (straight up at a peak).
                    if (count($angles) === 1) {
                        $zigzagCounter[$atomId] ??= 0;
                        $imaginedNext = $this->chainLayout->placeNext(
                            $fromPos,
                            $context,
                            $angles,
                            $zigzagCounter[$atomId],
                        );
                        $angles[] = GeometryUtil::angleBetween($fromPos, $imaginedNext);
                    }

                    $newPos = $this->placeDoubleBondNeighbor($fromPos, $bondLength, $angles);
                    $context->place($neighborId, $newPos);
                    $existingAngles[] = GeometryUtil::angleBetween($fromPos, $newPos);
                    $progress = true;
                }
            }

            if (! $progress) {
                foreach (array_keys($molecule->atoms) as $atomId) {
                    if (! $context->isPlaced($atomId)) {
                        $allPositions = $context->getAllPositions();
                        $maxX = 0.0;
                        foreach ($allPositions as $pos) {
                            $maxX = max($maxX, $pos->x);
                        }
                        $context->place($atomId, new Point($maxX + $bondLength * 2, 0.0));
                        $progress = true;
                        break;
                    }
                }
                if (! $progress) {
                    break;
                }
            }
        }
    }

    private function isMultiBond(Molecule $molecule, string $atomId, string $neighborId): bool
    {
        foreach ($molecule->getBondsForAtom($atomId) as $bond) {
            $matches = ($bond->from === $atomId && $bond->to === $neighborId)
                    || ($bond->to === $atomId && $bond->from === $neighborId);
            if ($matches) {
                return $bond->order === BondOrder::Double || $bond->order === BondOrder::Triple;
            }
        }

        return false;
    }

    /**
     * @param list<float> $existingAngles
     */
    private function placeDoubleBondNeighbor(Point $from, float $bondLength, array $existingAngles): Point
    {
        if ($existingAngles === []) {
            return GeometryUtil::pointAtAngle($from, -M_PI / 2, $bondLength);
        }

        // Branch into the largest angular gap so the double-bond substituent points
        // radially outward (radial outward of a ring, or straight up at a chain peak
        // once the imagined chain continuation has been folded into the angle list).
        $angle = $this->branchLayout->findBranchAngle($existingAngles);

        return GeometryUtil::pointAtAngle($from, $angle, $bondLength);
    }
}
