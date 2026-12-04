<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Diagram;

/**
 * A table in the diagram.
 *
 * @internal
 */
final class Table
{
    /**
     * @var array<string, Column>
     */
    private array $columns = [];

    /**
     * @param string|null $label the entity's name, shown next to the table name
     */
    public function __construct(
        public readonly string $name,
        public ?string $label = null,
    ) {
    }

    /**
     * Adds a column, or returns the column with that name if the table has it already.
     */
    public function addColumn(string $name, string $type, bool $nullable): Column
    {
        return $this->columns[$name] ??= new Column($name, $type, $nullable);
    }

    /**
     * The primary key columns first, then the others in mapping order.
     *
     * @return list<Column>
     */
    public function getColumns(): array
    {
        $primary = \array_filter($this->columns, static fn (Column $column): bool => \in_array('PK', $column->getKeys(), true));

        return [...\array_values($primary), ...\array_values(\array_diff_key($this->columns, $primary))];
    }
}
