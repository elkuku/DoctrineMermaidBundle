<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Diagram;

/**
 * A relation between two tables, read as: one row of $parent has $many rows of $child.
 *
 * @internal
 */
final readonly class Relation
{
    public function __construct(
        public string $parent,
        public string $child,
        public string $label,
        public bool $parentOptional = false,
        public bool $many = true,
    ) {
    }
}
