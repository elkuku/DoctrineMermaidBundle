<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Diagram;

use KuKu\DoctrineMermaidBundle\Diagram\MarkdownInjector;
use PHPUnit\Framework\TestCase;

final class MarkdownInjectorTest extends TestCase
{
    public function testItReplacesWhatIsBetweenTheMarkers(): void
    {
        $markdown = "# Readme\n\n<!-- doctrine-mermaid:start -->\nold diagram\n<!-- doctrine-mermaid:end -->\n\nMore text\n";

        self::assertSame(
            "# Readme\n\n<!-- doctrine-mermaid:start -->\n```mermaid\nerDiagram\n```\n<!-- doctrine-mermaid:end -->\n\nMore text\n",
            (new MarkdownInjector())->inject($markdown, "erDiagram\n"),
        );
    }

    public function testItFillsEmptyMarkers(): void
    {
        self::assertSame(
            "<!-- doctrine-mermaid:start -->\n```mermaid\nerDiagram\n```\n<!-- doctrine-mermaid:end -->",
            (new MarkdownInjector())->inject('<!-- doctrine-mermaid:start --><!-- doctrine-mermaid:end -->', 'erDiagram'),
        );
    }

    public function testItNeedsBothMarkers(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new MarkdownInjector())->inject("<!-- doctrine-mermaid:start -->\n", 'erDiagram');
    }
}
