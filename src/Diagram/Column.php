<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Diagram;

/**
 * One column of a table in the diagram.
 *
 * @internal
 */
final class Column
{
    /**
     * @var array<'PK'|'FK'|'UK', true>
     */
    private array $keys = [];

    /**
     * @var array<string, true>
     */
    private array $notes = [];

    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public bool $nullable = false,
    ) {
    }

    /**
     * @param 'PK'|'FK'|'UK' $key
     */
    public function addKey(string $key): self
    {
        $this->keys[$key] = true;

        return $this;
    }

    /**
     * @return list<'PK'|'FK'|'UK'>
     */
    public function getKeys(): array
    {
        // Always in the same order: PK, FK, UK.
        return \array_values(\array_filter(['PK', 'FK', 'UK'], fn (string $key): bool => isset($this->keys[$key])));
    }

    public function addNote(?string $note): self
    {
        if (null !== $note && '' !== $note) {
            $this->notes[$note] = true;
        }

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getNotes(): array
    {
        return [...($this->nullable ? ['nullable'] : []), ...\array_keys($this->notes)];
    }
}
