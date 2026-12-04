<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Diagram;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\DiscriminatorColumnMapping;
use Doctrine\ORM\Mapping\FieldMapping;
use Doctrine\ORM\Mapping\JoinColumnMapping;
use Doctrine\ORM\Mapping\ManyToManyOwningSideMapping;
use Doctrine\ORM\Mapping\ToOneOwningSideMapping;

/**
 * Builds a Mermaid "erDiagram" from Doctrine ORM class metadata.
 *
 * Only the mapping is read; no database connection is needed.
 */
final class ErDiagramGenerator
{
    /**
     * @var array<string, ClassMetadata<object>>
     */
    private array $metadata = [];

    /**
     * @var array<string, Table>
     */
    private array $tables = [];

    /**
     * @var list<Relation>
     */
    private array $relations = [];

    /**
     * @param list<ClassMetadata<object>> $metadata
     * @param list<string>                $exclude  table names to leave out
     */
    public function generate(array $metadata, array $exclude = [], DiagramOptions $options = new DiagramOptions()): string
    {
        $this->metadata = [];
        $this->tables = [];
        $this->relations = [];

        foreach ($metadata as $classMetadata) {
            if ($classMetadata->isMappedSuperclass || $classMetadata->isEmbeddedClass) {
                continue;
            }
            $this->metadata[$classMetadata->getName()] = $classMetadata;
        }

        // Parents first, so their columns come first and set the shared columns of single table inheritance.
        $sorted = $this->metadata;
        \uasort($sorted, static fn (ClassMetadata $a, ClassMetadata $b): int => [\count($a->parentClasses), $a->name] <=> [\count($b->parentClasses), $b->name]);

        foreach ($sorted as $classMetadata) {
            $this->addEntity($classMetadata);
        }

        return $this->render($exclude, $options);
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function addEntity(ClassMetadata $metadata): void
    {
        $table = $this->getTable($metadata->getTableName());
        // All classes of a single table inheritance share the table: name it after the root class.
        $table->label ??= $this->shortName($metadata->isInheritanceTypeSingleTable() ? $metadata->rootEntityName : $metadata->name);
        $isJoinedChild = $metadata->isInheritanceTypeJoined() && $metadata->name !== $metadata->rootEntityName;
        // Columns of a single table subclass must allow NULL: rows of other classes don't fill them.
        $isSingleTableChild = $metadata->isInheritanceTypeSingleTable() && $metadata->name !== $metadata->rootEntityName;

        if ($isJoinedChild) {
            $this->addJoinedParent($metadata, $table);
        }

        if ($metadata->discriminatorColumn instanceof DiscriminatorColumnMapping && !$isJoinedChild) {
            $discriminator = $metadata->discriminatorColumn;
            $table->addColumn($discriminator->name, $this->formatType($discriminator->type, $discriminator->length), false)
                ->addNote('discriminator');
        }

        foreach ($metadata->fieldMappings as $field) {
            if ($isJoinedChild && null !== $field->inherited) {
                continue;
            }
            $nullable = ($isSingleTableChild && null === $field->inherited) || true === $field->nullable;
            $column = $table->addColumn($field->columnName, $this->formatType($field->type, $field->length, $field->precision, $field->scale), $nullable);
            if (true === $field->id) {
                $column->addKey('PK');
                $column->addNote($metadata->usesIdGenerator() ? 'generated' : null);
            }
            if (true === $field->unique) {
                $column->addKey('UK');
            }
            $this->addFieldNotes($column, $field);
        }

        foreach ($metadata->associationMappings as $association) {
            if ($isJoinedChild && null !== $association->inherited) {
                continue;
            }
            if ($association instanceof ToOneOwningSideMapping) {
                $this->addToOne($metadata, $association, $table, $isSingleTableChild && null === $association->inherited);
            } elseif ($association instanceof ManyToManyOwningSideMapping) {
                $this->addManyToMany($metadata, $association);
            }
        }
    }

    /**
     * A joined table subclass has its own table that shares the primary key with its parent's table.
     *
     * @param ClassMetadata<object> $metadata
     */
    private function addJoinedParent(ClassMetadata $metadata, Table $table): void
    {
        $parentClass = $metadata->parentClasses[0] ?? $metadata->rootEntityName;
        $parent = $this->metadata[$parentClass] ?? $this->metadata[$metadata->rootEntityName] ?? null;
        if (null === $parent) {
            return;
        }

        foreach ($metadata->getIdentifierColumnNames() as $columnName) {
            $table->addColumn($columnName, $this->getColumnType($parent, $columnName), false)
                ->addKey('PK')
                ->addKey('FK');
        }

        $this->relations[] = new Relation($parent->getTableName(), $table->name, 'extends', many: false);
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function addToOne(ClassMetadata $metadata, ToOneOwningSideMapping $association, Table $table, bool $forceNullable): void
    {
        $target = $this->metadata[$association->targetEntity] ?? null;
        $nullable = true;

        foreach ($association->joinColumns as $joinColumn) {
            $isNullable = $forceNullable || false !== $joinColumn->nullable;
            $nullable = $nullable && $isNullable;
            $column = $table->addColumn(
                $joinColumn->name,
                $this->getReferencedType($target, $joinColumn),
                $isNullable,
            );
            $column->addKey('FK');
            if (true === $association->id) {
                $column->addKey('PK');
            }
            if (true === $joinColumn->unique || $association->isOneToOne()) {
                $column->addKey('UK');
            }
        }

        if (null === $target) {
            return;
        }

        $this->relations[] = new Relation(
            $target->getTableName(),
            $metadata->getTableName(),
            $this->relationLabel($association->fieldName, $association->inversedBy),
            parentOptional: $nullable,
            many: !$association->isOneToOne(),
        );
    }

    /**
     * A many-to-many association adds its join table, which sits between both tables.
     *
     * @param ClassMetadata<object> $metadata
     */
    private function addManyToMany(ClassMetadata $metadata, ManyToManyOwningSideMapping $association): void
    {
        $target = $this->metadata[$association->targetEntity] ?? null;
        $joinTable = $this->getTable($association->joinTable->name);

        foreach ($association->joinTable->joinColumns as $joinColumn) {
            $joinTable->addColumn($joinColumn->name, $this->getReferencedType($metadata, $joinColumn), false)
                ->addKey('PK')
                ->addKey('FK');
        }
        foreach ($association->joinTable->inverseJoinColumns as $joinColumn) {
            $joinTable->addColumn($joinColumn->name, $this->getReferencedType($target, $joinColumn), false)
                ->addKey('PK')
                ->addKey('FK');
        }

        $this->relations[] = new Relation($metadata->getTableName(), $joinTable->name, $association->fieldName);
        if (null !== $target) {
            $this->relations[] = new Relation($target->getTableName(), $joinTable->name, $association->inversedBy ?? $association->fieldName);
        }
    }

    /**
     * @param ClassMetadata<object>|null $target
     */
    private function getReferencedType(?ClassMetadata $target, JoinColumnMapping $joinColumn): string
    {
        return $target instanceof ClassMetadata ? $this->getColumnType($target, $joinColumn->referencedColumnName) : 'integer';
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function getColumnType(ClassMetadata $metadata, string $columnName): string
    {
        $fieldName = $metadata->fieldNames[$columnName] ?? null;
        if (null !== $fieldName) {
            return $metadata->getFieldMapping($fieldName)->type;
        }

        // The column is itself a foreign key: follow it to the table it points to.
        foreach ($metadata->associationMappings as $association) {
            if (!$association instanceof ToOneOwningSideMapping) {
                continue;
            }
            foreach ($association->joinColumns as $joinColumn) {
                if ($joinColumn->name === $columnName) {
                    return $this->getReferencedType($this->metadata[$association->targetEntity] ?? null, $joinColumn);
                }
            }
        }

        return 'integer';
    }

    private function addFieldNotes(Column $column, FieldMapping $field): void
    {
        if (null !== $field->enumType) {
            $column->addNote('enum '.$this->shortName($field->enumType));
        }
        if (null !== $field->generated) {
            $column->addNote('generated');
        }

        $default = $field->default ?? $field->options['default'] ?? null;
        if (\is_scalar($default)) {
            $column->addNote('default '.match (true) {
                \is_bool($default) => $default ? 'true' : 'false',
                \is_string($default) => "'".$default."'",
                default => (string) $default,
            });
        }

        $comment = $field->options['comment'] ?? null;
        if (\is_string($comment)) {
            $column->addNote($comment);
        }
    }

    /**
     * The type with its size, such as "string(100)" or "decimal(10,2)".
     */
    private function formatType(string $type, ?int $length = null, ?int $precision = null, ?int $scale = null): string
    {
        if (null !== $precision && $precision > 0) {
            return \sprintf('%s(%d,%d)', $type, $precision, $scale ?? 0);
        }

        return null !== $length && $length > 0 ? \sprintf('%s(%d)', $type, $length) : $type;
    }

    /**
     * The owning field, and the inverse field where the relation has one.
     */
    private function relationLabel(string $fieldName, ?string $inversedBy): string
    {
        return null === $inversedBy ? $fieldName : $fieldName.' / '.$inversedBy;
    }

    private function shortName(string $className): string
    {
        $position = \strrpos($className, '\\');

        return false === $position ? $className : \substr($className, $position + 1);
    }

    private function getTable(string $name): Table
    {
        return $this->tables[$name] ??= new Table($name);
    }

    /**
     * @param list<string> $exclude
     */
    private function render(array $exclude, DiagramOptions $options): string
    {
        $tables = \array_filter($this->tables, static fn (Table $table): bool => !\in_array($table->name, $exclude, true));
        \ksort($tables, \SORT_STRING | \SORT_FLAG_CASE);

        $lines = [...$this->frontMatter($options), 'erDiagram'];

        foreach ($tables as $table) {
            $lines[] = '    '.$this->entityName($table).' {';
            foreach ($table->getColumns() as $column) {
                $line = '        '.$this->typeName($column->type).' '.$this->identifier($column->name);
                $keys = $column->getKeys();
                if ([] !== $keys) {
                    $line .= ' '.\implode(', ', $keys);
                }
                $notes = $column->getNotes();
                if ([] !== $notes) {
                    $line .= ' "'.\str_replace('"', "'", \implode(', ', $notes)).'"';
                }
                $lines[] = $line;
            }
            $lines[] = '    }';
        }

        $relations = [];
        foreach ($this->relations as $relation) {
            if (!isset($tables[$relation->parent], $tables[$relation->child])) {
                continue;
            }
            $relations[] = \sprintf(
                '    %s %s--%s %s : "%s"',
                $this->identifier($relation->parent),
                $relation->parentOptional ? '|o' : '||',
                $relation->many ? 'o{' : 'o|',
                $this->identifier($relation->child),
                \str_replace('"', "'", $relation->label),
            );
        }
        \sort($relations);

        return \implode("\n", [...$lines, ...\array_values(\array_unique($relations))])."\n";
    }

    /**
     * Mermaid's configuration block, which goes before the diagram.
     *
     * @return list<string>
     */
    private function frontMatter(DiagramOptions $options): array
    {
        $lines = [];
        if (null !== $options->title) {
            // A JSON string is a valid YAML string.
            $lines[] = 'title: '.\json_encode($options->title, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
        }
        if (null !== $options->theme || null !== $options->direction) {
            $lines[] = 'config:';
            if (null !== $options->theme) {
                $lines[] = '  theme: '.$options->theme;
            }
            if (null !== $options->direction) {
                $lines[] = '  er:';
                $lines[] = '    layoutDirection: '.$options->direction;
            }
        }

        return [] === $lines ? [] : ['---', ...$lines, '---'];
    }

    /**
     * The table's name for Mermaid, with a label that shows the entity and the real table name.
     */
    private function entityName(Table $table): string
    {
        $identifier = $this->identifier($table->name);
        $label = null === $table->label || $table->label === $table->name ? $table->name : \sprintf('%s (%s)', $table->label, $table->name);

        return $identifier === $label ? $identifier : \sprintf('%s["%s"]', $identifier, \str_replace('"', "'", $label));
    }

    /**
     * Like identifier(), plus the parentheses and comma of a size.
     */
    private function typeName(string $type): string
    {
        $name = (string) \preg_replace('/[^A-Za-z0-9_(),-]/', '_', $type);

        return 1 === \preg_match('/^[A-Za-z_]/', $name) ? $name : '_'.$name;
    }

    /**
     * Mermaid only takes letters, digits, "_" and "-" in names.
     */
    private function identifier(string $name): string
    {
        $identifier = (string) \preg_replace('/[^A-Za-z0-9_-]/', '_', $name);

        return 1 === \preg_match('/^[A-Za-z_]/', $identifier) ? $identifier : '_'.$identifier;
    }
}
