<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Renderer;

final class SvgDocument
{
    private \DOMDocument $dom;

    private \DOMElement $root;

    private \DOMElement $currentGroup;

    private float $viewBoxWidth = 0.0;

    private float $viewBoxHeight = 0.0;

    public function __construct()
    {
        $this->dom = new \DOMDocument('1.0', 'UTF-8');
        $this->dom->formatOutput = true;

        $this->root = $this->dom->createElementNS('http://www.w3.org/2000/svg', 'svg');
        $this->dom->appendChild($this->root);
        $this->currentGroup = $this->root;
    }

    public function setViewBox(float $x, float $y, float $width, float $height): void
    {
        $this->root->setAttribute('viewBox', sprintf('%.2f %.2f %.2f %.2f', $x, $y, $width, $height));
        $this->root->setAttribute('width', sprintf('%.0f', $width));
        $this->root->setAttribute('height', sprintf('%.0f', $height));
        $this->viewBoxWidth = $width;
        $this->viewBoxHeight = $height;
    }

    public function setBackground(string $color): void
    {
        if ($color !== 'transparent') {
            $this->rect(0.0, 0.0, $this->viewBoxWidth, $this->viewBoxHeight, ['fill' => $color]);
        }
    }

    /**
     * @param array<string, string> $attrs
     */
    public function line(float $x1, float $y1, float $x2, float $y2, array $attrs = []): void
    {
        $el = $this->dom->createElement('line');
        $el->setAttribute('x1', sprintf('%.2f', $x1));
        $el->setAttribute('y1', sprintf('%.2f', $y1));
        $el->setAttribute('x2', sprintf('%.2f', $x2));
        $el->setAttribute('y2', sprintf('%.2f', $y2));

        foreach ($attrs as $key => $value) {
            $el->setAttribute($key, $value);
        }

        $this->currentGroup->appendChild($el);
    }

    /**
     * @param array<string, string> $attrs
     */
    public function circle(float $cx, float $cy, float $r, array $attrs = []): void
    {
        $el = $this->dom->createElement('circle');
        $el->setAttribute('cx', sprintf('%.2f', $cx));
        $el->setAttribute('cy', sprintf('%.2f', $cy));
        $el->setAttribute('r', sprintf('%.2f', $r));

        foreach ($attrs as $key => $value) {
            $el->setAttribute($key, $value);
        }

        $this->currentGroup->appendChild($el);
    }

    /**
     * @param array<string, string> $attrs
     */
    public function text(string $content, float $x, float $y, array $attrs = []): \DOMElement
    {
        $el = $this->dom->createElement('text');
        $el->setAttribute('x', sprintf('%.2f', $x));
        $el->setAttribute('y', sprintf('%.2f', $y));

        foreach ($attrs as $key => $value) {
            $el->setAttribute($key, $value);
        }

        $el->appendChild($this->dom->createTextNode($content));
        $this->currentGroup->appendChild($el);

        return $el;
    }

    /**
     * @param array<string, string> $attrs
     */
    public function tspan(string $content, \DOMElement $parent, array $attrs = []): void
    {
        $el = $this->dom->createElement('tspan');
        foreach ($attrs as $key => $value) {
            $el->setAttribute($key, $value);
        }
        $el->appendChild($this->dom->createTextNode($content));
        $parent->appendChild($el);
    }

    /**
     * @param array<string, string> $attrs
     */
    public function rect(float $x, float $y, float $width, float $height, array $attrs = []): void
    {
        $el = $this->dom->createElement('rect');
        $el->setAttribute('x', sprintf('%.2f', $x));
        $el->setAttribute('y', sprintf('%.2f', $y));
        $el->setAttribute('width', sprintf('%.2f', $width));
        $el->setAttribute('height', sprintf('%.2f', $height));

        foreach ($attrs as $key => $value) {
            $el->setAttribute($key, $value);
        }

        $this->currentGroup->appendChild($el);
    }

    /**
     * @param array<string, string> $attrs
     */
    public function polygon(string $points, array $attrs = []): void
    {
        $el = $this->dom->createElement('polygon');
        $el->setAttribute('points', $points);

        foreach ($attrs as $key => $value) {
            $el->setAttribute($key, $value);
        }

        $this->currentGroup->appendChild($el);
    }

    /**
     * @param array<string, string> $attrs
     */
    public function path(string $d, array $attrs = []): void
    {
        $el = $this->dom->createElement('path');
        $el->setAttribute('d', $d);

        foreach ($attrs as $key => $value) {
            $el->setAttribute($key, $value);
        }

        $this->currentGroup->appendChild($el);
    }

    /**
     * @param array<string, string> $attrs
     */
    public function group(array $attrs = []): self
    {
        $el = $this->dom->createElement('g');
        foreach ($attrs as $key => $value) {
            $el->setAttribute($key, $value);
        }
        $this->currentGroup->appendChild($el);

        $child = clone $this;
        $child->currentGroup = $el;

        return $child;
    }

    public function toString(): string
    {
        $xml = $this->dom->saveXML();
        if ($xml === false) {
            throw new \RuntimeException('Failed to serialize SVG document');
        }

        return $xml;
    }
}
