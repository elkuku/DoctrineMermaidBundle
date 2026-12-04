<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Diagram;

/**
 * How the diagram looks. Null leaves the choice to Mermaid.
 */
final readonly class DiagramOptions
{
    public const DIRECTIONS = ['TB', 'BT', 'LR', 'RL'];

    public const THEMES = ['default', 'neutral', 'dark', 'forest', 'base'];

    /**
     * @param string|null $direction one of DIRECTIONS
     * @param string|null $theme     one of THEMES
     */
    public function __construct(
        public ?string $title = null,
        public ?string $direction = null,
        public ?string $theme = null,
    ) {
        if (null !== $direction && !\in_array($direction, self::DIRECTIONS, true)) {
            throw new \InvalidArgumentException(\sprintf('The direction must be one of %s, "%s" given.', \implode(', ', self::DIRECTIONS), $direction));
        }
        if (null !== $theme && !\in_array($theme, self::THEMES, true)) {
            throw new \InvalidArgumentException(\sprintf('The theme must be one of %s, "%s" given.', \implode(', ', self::THEMES), $theme));
        }
    }
}
