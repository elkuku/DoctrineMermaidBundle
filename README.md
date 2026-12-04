# Doctrine Mermaid Bundle

Draws an ER diagram of your Doctrine entities as [Mermaid](https://mermaid.js.org/syntax/entityRelationshipDiagram.html) and keeps it in your README, where GitHub and GitLab show it as a picture.

- Reads the Doctrine mapping only: no database, no Java, no PlantUML server.
- The diagram is text, so changes to it show up in your diffs.
- Columns with their type and `PK`, `FK`, `UK` keys, nullable columns, one-to-one, many-to-one and many-to-many relations (with their join tables), single table and joined inheritance, embeddables and mapped superclasses.

## Install

```shell
composer require --dev elkuku/doctrine-mermaid-bundle
```

Without Symfony Flex, register the bundle in `config/bundles.php`:

```php
KuKu\DoctrineMermaidBundle\KuKuDoctrineMermaidBundle::class => ['dev' => true],
```

## Use

Print the diagram:

```shell
bin/console doctrine:mermaid
```

To keep it in your README, add these two lines where the diagram should go:

```markdown
<!-- doctrine-mermaid:start -->
<!-- doctrine-mermaid:end -->
```

and run:

```shell
bin/console doctrine:mermaid --output=README.md
```

The command replaces everything between the two lines with the diagram, in a ` ```mermaid ` block. Run it again whenever your entities change.

Any other file name gets the bare diagram, for example `--output=docs/schema.mmd`.

### Options

| Option | |
| --- | --- |
| `--output`, `-o` | A `.md` file gets the diagram between its marker lines, any other file gets the bare diagram, `-` prints it. |
| `--exclude`, `-x` | A table to leave out, with its relations. Repeat it for more tables. |
| `--em` | The entity manager to read. |

## Configuration

All settings are optional. Options given to the command win over them.

```yaml
# config/packages/kuku_doctrine_mermaid.yaml
when@dev:
    kuku_doctrine_mermaid:
        # Where "doctrine:mermaid" writes the diagram (default: print it)
        output: '%kernel.project_dir%/README.md'
        # Tables to leave out
        exclude: []
        # The entity manager to read (default: the default one)
        entity_manager: null
```

## Example

```mermaid
erDiagram
    Post {
        integer id PK
        text body
        integer author_id FK
        integer editor_id FK "nullable"
    }
    Tag {
        integer id PK
        string name UK
    }
    post_tag {
        integer post_id PK, FK
        integer tag_id PK, FK
    }
    user {
        integer id PK
        string email UK
        string nickname "nullable"
    }
    Post ||--o{ post_tag : "tags"
    Tag ||--o{ post_tag : "tags"
    user |o--o{ Post : "editor"
    user ||--o{ Post : "author"
```

## Development

```shell
composer ci   # PHP CS Fixer, Rector, PHPStan and PHPUnit
```
