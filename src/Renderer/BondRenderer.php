<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Renderer;

use ChemStrucML\Csml\Config\RenderConfig;
use ChemStrucML\Csml\Layout\GeometryUtil;
use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\Enum\BondDisplay;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Point;

final readonly class BondRenderer
{
    public function __construct(
        private RenderConfig $config,
    ) {
    }

    public function render(
        Bond $bond,
        Point $from,
        Point $to,
        SvgDocument $svg,
        float $shortenFromAmount = 0.0,
        float $shortenToAmount = 0.0,
    ): void {
        $p1 = $this->shorten($from, $to, $shortenFromAmount);
        $p2 = $this->shorten($to, $from, $shortenToAmount);

        if ($bond->display === BondDisplay::Wedge) {
            $this->renderWedge($p1, $p2, $svg);

            return;
        }

        if ($bond->display === BondDisplay::Hatch) {
            $this->renderHatch($p1, $p2, $svg);

            return;
        }

        if ($bond->display === BondDisplay::Dashed || $bond->order === BondOrder::Hydrogen) {
            $this->renderDashed($p1, $p2, $svg);

            return;
        }

        match ($bond->order) {
            BondOrder::Single, BondOrder::Aromatic, BondOrder::Dative, BondOrder::Any => $this->renderSingle($p1, $p2, $svg),
            BondOrder::Double => $this->renderDouble($p1, $p2, $svg),
            BondOrder::Triple => $this->renderTriple($p1, $p2, $svg),
        };
    }

    private function renderSingle(Point $from, Point $to, SvgDocument $svg): void
    {
        $svg->line($from->x, $from->y, $to->x, $to->y, [
            'stroke' => $this->config->defaultBondColor,
            'stroke-width' => sprintf('%.1f', $this->config->bondWidth),
            'stroke-linecap' => 'round',
        ]);
    }

    private function renderDouble(Point $from, Point $to, SvgDocument $svg): void
    {
        $normal = GeometryUtil::normalVector($from, $to);
        $offset = $this->config->doubleBondSpacing;

        $svg->line(
            $from->x + $normal->x * $offset,
            $from->y + $normal->y * $offset,
            $to->x + $normal->x * $offset,
            $to->y + $normal->y * $offset,
            [
                'stroke' => $this->config->defaultBondColor,
                'stroke-width' => sprintf('%.1f', $this->config->bondWidth),
                'stroke-linecap' => 'round',
            ],
        );

        $svg->line(
            $from->x - $normal->x * $offset,
            $from->y - $normal->y * $offset,
            $to->x - $normal->x * $offset,
            $to->y - $normal->y * $offset,
            [
                'stroke' => $this->config->defaultBondColor,
                'stroke-width' => sprintf('%.1f', $this->config->bondWidth),
                'stroke-linecap' => 'round',
            ],
        );
    }

    private function renderTriple(Point $from, Point $to, SvgDocument $svg): void
    {
        $normal = GeometryUtil::normalVector($from, $to);
        $offset = $this->config->doubleBondSpacing * 1.2;

        // Center line
        $this->renderSingle($from, $to, $svg);

        // Outer lines
        $svg->line(
            $from->x + $normal->x * $offset,
            $from->y + $normal->y * $offset,
            $to->x + $normal->x * $offset,
            $to->y + $normal->y * $offset,
            [
                'stroke' => $this->config->defaultBondColor,
                'stroke-width' => sprintf('%.1f', $this->config->bondWidth),
                'stroke-linecap' => 'round',
            ],
        );

        $svg->line(
            $from->x - $normal->x * $offset,
            $from->y - $normal->y * $offset,
            $to->x - $normal->x * $offset,
            $to->y - $normal->y * $offset,
            [
                'stroke' => $this->config->defaultBondColor,
                'stroke-width' => sprintf('%.1f', $this->config->bondWidth),
                'stroke-linecap' => 'round',
            ],
        );
    }

    private function renderDashed(Point $from, Point $to, SvgDocument $svg): void
    {
        $svg->line($from->x, $from->y, $to->x, $to->y, [
            'stroke' => $this->config->defaultBondColor,
            'stroke-width' => sprintf('%.1f', $this->config->bondWidth),
            'stroke-dasharray' => '4,3',
            'stroke-linecap' => 'round',
        ]);
    }

    private function renderWedge(Point $from, Point $to, SvgDocument $svg): void
    {
        $normal = GeometryUtil::normalVector($from, $to);
        $wedgeWidth = $this->config->bondWidth * 3;

        $points = sprintf(
            '%.2f,%.2f %.2f,%.2f %.2f,%.2f',
            $from->x,
            $from->y,
            $to->x + $normal->x * $wedgeWidth,
            $to->y + $normal->y * $wedgeWidth,
            $to->x - $normal->x * $wedgeWidth,
            $to->y - $normal->y * $wedgeWidth,
        );

        $svg->polygon($points, [
            'fill' => $this->config->defaultBondColor,
            'stroke' => 'none',
        ]);
    }

    private function renderHatch(Point $from, Point $to, SvgDocument $svg): void
    {
        $normal = GeometryUtil::normalVector($from, $to);
        $numLines = 6;
        $maxWidth = $this->config->bondWidth * 3;

        for ($i = 1; $i <= $numLines; $i++) {
            $t = $i / ($numLines + 1);
            $px = $from->x + ($to->x - $from->x) * $t;
            $py = $from->y + ($to->y - $from->y) * $t;
            $w = $maxWidth * $t;

            $svg->line(
                $px + $normal->x * $w,
                $py + $normal->y * $w,
                $px - $normal->x * $w,
                $py - $normal->y * $w,
                [
                    'stroke' => $this->config->defaultBondColor,
                    'stroke-width' => sprintf('%.1f', $this->config->bondWidth * 0.8),
                ],
            );
        }
    }

    /**
     * Moves `$from` toward `$to` by `$amount` pixels along the segment.
     * Returns `$from` unchanged when the amount is non-positive or the
     * segment is degenerate. Public so other renderers (e.g. the
     * repeat-unit continuation bonds) share a single implementation.
     */
    public function shortenedEndpoint(Point $from, Point $to, float $amount): Point
    {
        return $this->shorten($from, $to, $amount);
    }

    private function shorten(Point $from, Point $to, float $amount): Point
    {
        if ($amount <= 0) {
            return $from;
        }

        $dist = GeometryUtil::distance($from, $to);
        if ($dist < 1e-10) {
            return $from;
        }

        $ratio = $amount / $dist;

        return new Point(
            $from->x + ($to->x - $from->x) * $ratio,
            $from->y + ($to->y - $from->y) * $ratio,
        );
    }
}
