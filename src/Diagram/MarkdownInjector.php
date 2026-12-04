<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Diagram;

/**
 * Puts a diagram into a markdown text, between two marker comments.
 */
final class MarkdownInjector
{
    public const START = '<!-- doctrine-mermaid:start -->';

    public const END = '<!-- doctrine-mermaid:end -->';

    /**
     * Wraps a diagram in a "mermaid" code fence, which GitHub and GitLab show as a picture.
     */
    public static function fence(string $diagram): string
    {
        return "```mermaid\n".\rtrim($diagram, "\n")."\n```\n";
    }

    /**
     * Replaces whatever is between the markers with the diagram.
     *
     * @throws \InvalidArgumentException when the markers are missing
     */
    public function inject(string $markdown, string $diagram): string
    {
        $start = \strpos($markdown, self::START);
        $end = false === $start ? false : \strpos($markdown, self::END, $start);

        if (false === $start || false === $end) {
            throw new \InvalidArgumentException(\sprintf('Add the lines "%s" and "%s" where the diagram should go.', self::START, self::END));
        }

        $before = \substr($markdown, 0, $start + \strlen(self::START));
        $after = \substr($markdown, $end);

        return $before."\n".self::fence($diagram).$after;
    }
}
