<?php

declare(strict_types=1);

namespace ChemStrucML\Csml;

use ChemStrucML\Csml\Config\RenderConfig;
use ChemStrucML\Csml\Layout\LayoutEngine;
use ChemStrucML\Csml\Model\Document;
use ChemStrucML\Csml\Parser\XmlParser;
use ChemStrucML\Csml\Renderer\SvgRenderer;

final readonly class CsmlRenderer
{
    private XmlParser $parser;

    private LayoutEngine $layoutEngine;

    private SvgRenderer $svgRenderer;

    public function __construct(
        private RenderConfig $config = new RenderConfig(),
    ) {
        $this->parser = new XmlParser();
        $this->layoutEngine = new LayoutEngine($this->config);
        $this->svgRenderer = new SvgRenderer($this->config);
    }

    public function parse(string $xml): Document
    {
        return $this->parser->parseString($xml);
    }

    public function parseFile(string $path): Document
    {
        return $this->parser->parseFile($path);
    }

    public function render(Document $document): string
    {
        foreach ($document->molecules as $molecule) {
            $this->layoutEngine->layout($molecule);
        }

        return $this->svgRenderer->render($document);
    }

    public function renderString(string $xml): string
    {
        return $this->render($this->parse($xml));
    }

    public function renderFile(string $path): string
    {
        return $this->render($this->parseFile($path));
    }
}
