<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Renderer;

use ChemStrucML\Csml\Config\RenderConfig;
use ChemStrucML\Csml\Layout\GeometryUtil;
use ChemStrucML\Csml\Model\Atom;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Model\Point;
use ChemStrucML\Csml\Model\RepeatUnit;
use ChemStrucML\Csml\Renderer\Internal\RepeatUnitEndpoint;

final readonly class RepeatUnitRenderer
{
    public function __construct(
        private RenderConfig $config,
        private AtomRenderer $atomRenderer,
        private BondRenderer $bondRenderer,
    ) {
    }

    public function render(RepeatUnit $repeatUnit, Molecule $molecule, SvgDocument $svg): void
    {
        if ($repeatUnit->connectors === []) {
            return;
        }

        // Bracket height spans the vertical extent of all atoms in the repeat unit.
        $minY = PHP_FLOAT_MAX;
        $maxY = -PHP_FLOAT_MAX;
        foreach ($repeatUnit->atoms as $atomStub) {
            $pos = $molecule->getAtom($atomStub->id)?->position;
            if (!$pos instanceof Point) {
                continue;
            }
            $minY = min($minY, $pos->y);
            $maxY = max($maxY, $pos->y);
        }
        if ($minY === PHP_FLOAT_MAX) {
            return;
        }

        $bracketPadding = $this->config->fontSize * 1.2;
        $bracketHeight  = ($maxY - $minY) + $bracketPadding * 2.0;
        $bracketTop     = $minY - $bracketPadding;

        $connector = $repeatUnit->connectors[0];
        $headPartner = $molecule->getAtom($connector->tail);
        $tailPartner = $molecule->getAtom($connector->head);
        $head = $this->computeEndpoint($repeatUnit, $molecule, $connector->head, $headPartner?->element, $bracketPadding);
        $tail = $this->computeEndpoint($repeatUnit, $molecule, $connector->tail, $tailPartner?->element, $bracketPadding);

        if (!$head instanceof RepeatUnitEndpoint || !$tail instanceof RepeatUnitEndpoint) {
            return;
        }

        // Draw chain-continuation bonds (for C endpoints) so the zigzag
        // protrudes through the brackets — the standard polymer convention.
        foreach ([[$connector->head, $head], [$connector->tail, $tail]] as [$atomId, $endpoint]) {
            if (!$endpoint->continuation instanceof Point) {
                continue;
            }
            $start = $this->continuationStart($molecule, $atomId, $endpoint->atom, $endpoint->continuation);
            $svg->line(
                $start->x,
                $start->y,
                $endpoint->continuation->x,
                $endpoint->continuation->y,
                [
                    'stroke'         => $this->config->defaultBondColor,
                    'stroke-width'   => sprintf('%.1f', $this->config->bondWidth),
                    'stroke-linecap' => 'round',
                ],
            );
        }

        $leftX  = min($head->bracketX, $tail->bracketX);
        $rightX = max($head->bracketX, $tail->bracketX);

        $this->renderBracket($leftX, $bracketTop, $bracketHeight, true, $svg);
        $this->renderBracket($rightX, $bracketTop, $bracketHeight, false, $svg);

        // Subscript n — hangs from the bottom-right of the closing bracket.
        $svg->text($repeatUnit->n, $rightX + 2.0, $bracketTop + $bracketHeight, [
            'font-family'        => $this->config->fontFamily,
            'font-size'          => sprintf('%.1f', $this->config->fontSize * 0.7),
            'font-style'         => 'italic',
            'fill'               => $this->config->defaultBondColor,
            'text-anchor'        => 'start',
            'dominant-baseline'  => 'hanging',
        ]);
    }

    private function computeEndpoint(
        RepeatUnit $repeatUnit,
        Molecule $molecule,
        string $atomId,
        ?string $partnerElement,
        float $bracketPadding,
    ): ?RepeatUnitEndpoint {
        $atom = $molecule->getAtom($atomId);
        if (!$atom?->position instanceof Point) {
            return null;
        }

        $atomPos = $atom->position;

        // Find a single-bond chain neighbor inside the repeat unit to
        // establish the zigzag direction. Multi-bond neighbors (e.g. C=O)
        // are excluded so carbonyl substituents don't disturb the angle.
        $chainNeighborPos = null;
        foreach ($molecule->getBondsForAtom($atomId) as $bond) {
            if ($bond->order !== BondOrder::Single) {
                continue;
            }
            $otherId = $bond->from === $atomId ? $bond->to : $bond->from;
            if (!isset($repeatUnit->atoms[$otherId])) {
                continue;
            }
            $otherAtom = $molecule->getAtom($otherId);
            if ($otherAtom?->position instanceof Point) {
                $chainNeighborPos = $otherAtom->position;
                break;
            }
        }

        if (!$chainNeighborPos instanceof Point) {
            return new RepeatUnitEndpoint(
                atom: $atomPos,
                bracketX: $atomPos->x + $bracketPadding,
                continuation: null,
            );
        }

        $outwardSign = $atomPos->x >= $chainNeighborPos->x ? 1.0 : -1.0;

        // Draw the zigzag continuation whenever the connector bond lands on
        // a C vertex on either side — either this endpoint atom is a bare C
        // vertex, or the partner atom in the adjacent repeat unit is. In both
        // cases the polymer chain continues as an unlabeled C-C zigzag that
        // should visibly protrude through the bracket.
        $drawContinuation = $atom->element === 'C' || $partnerElement === 'C';

        if (!$drawContinuation) {
            return new RepeatUnitEndpoint(
                atom: $atomPos,
                bracketX: $atomPos->x + $outwardSign * $bracketPadding,
                continuation: null,
            );
        }

        // Zigzag continuation: rotate the back-direction by ±60°, then pick
        // the candidate whose y lies on the same side of the atom as the
        // chain neighbor (so the zigzag alternation continues naturally).
        $incomingAngle = GeometryUtil::angleBetween($atomPos, $chainNeighborPos);
        $cand1 = GeometryUtil::pointAtAngle($atomPos, $incomingAngle + M_PI + M_PI / 3, $this->config->bondLength);
        $cand2 = GeometryUtil::pointAtAngle($atomPos, $incomingAngle + M_PI - M_PI / 3, $this->config->bondLength);
        $expectedSign = $chainNeighborPos->y - $atomPos->y;
        $continuation = (($cand1->y - $atomPos->y) * $expectedSign > 0) ? $cand1 : $cand2;

        return new RepeatUnitEndpoint(
            atom: $atomPos,
            bracketX: ($atomPos->x + $continuation->x) / 2,
            continuation: $continuation,
        );
    }

    private function continuationStart(Molecule $molecule, string $atomId, Point $from, Point $to): Point
    {
        $atom = $molecule->getAtom($atomId);
        if (!$atom instanceof Atom) {
            return $from;
        }
        $amount = $this->atomRenderer->getShorteningAmount($atom, $molecule, $to);

        return $this->bondRenderer->shortenedEndpoint($from, $to, $amount);
    }

    private function renderBracket(float $x, float $y, float $height, bool $isLeft, SvgDocument $svg): void
    {
        // Hook (foot) width: the horizontal serifs at top and bottom of the bracket
        $hookWidth = $this->config->fontSize * 0.5;
        $direction = $isLeft ? 1.0 : -1.0;

        $d = sprintf(
            'M %.2f,%.2f L %.2f,%.2f L %.2f,%.2f L %.2f,%.2f',
            $x + $hookWidth * $direction,
            $y,
            $x,
            $y,
            $x,
            $y + $height,
            $x + $hookWidth * $direction,
            $y + $height,
        );

        $svg->path($d, [
            'fill'             => 'none',
            'stroke'           => $this->config->defaultBondColor,
            'stroke-width'     => sprintf('%.1f', max(2.0, $this->config->bondWidth)),
            'stroke-linejoin'  => 'miter',
            'stroke-linecap'   => 'square',
        ]);
    }
}
