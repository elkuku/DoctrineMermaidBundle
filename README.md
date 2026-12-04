# Doctrine Mermaid Bundle

Draws an ER diagram of your Doctrine entities as [Mermaid](https://mermaid.js.org/syntax/entityRelationshipDiagram.html) and keeps it in your README, where GitHub and GitLab show it as a picture.

- Reads the Doctrine mapping only: no database, no Java, no PlantUML server.
- The diagram is text, so changes to it show up in your diffs.
- Each table shows its entity, and each column its type and size (`string(100)`, `decimal(10,2)`), its `PK`, `FK` and `UK` keys, and notes: nullable, generated, enum class, default value and the column comment.
- Relations show both fields where the relation is bidirectional (`author / posts`).
- Supports one-to-one, many-to-one and many-to-many relations (with their join tables), single table and joined inheritance, embeddables and mapped superclasses.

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
| `--title` | A title above the diagram. |
| `--direction` | The layout direction: `TB` (Mermaid's default), `BT`, `LR` or `RL`. |
| `--theme` | The Mermaid theme: `default`, `neutral`, `dark`, `forest` or `base`. Without it, GitHub follows the reader's light or dark mode. |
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
        # A title above the diagram
        title: null
        # TB, BT, LR or RL (default: Mermaid's choice, top to bottom)
        direction: null
        # default, neutral, dark, forest or base (default: GitHub follows light or dark mode)
        theme: null
        # The entity manager to read (default: the default one)
        entity_manager: null
```

## Example

The diagram of this bundle's test entities:

```mermaid
---
title: Example
---
erDiagram
    Animal {
        integer id PK "generated"
        string(255) type "discriminator"
        string name
    }
    Dog {
        integer id PK, FK
        boolean goodBoy
    }
    Post {
        integer id PK "generated"
        text body
        integer author_id FK
        integer editor_id FK "nullable"
    }
    post_tag {
        integer post_id PK, FK
        integer tag_id PK, FK
    }
    Profile {
        integer id PK "generated"
        integer user_id FK, UK "nullable"
    }
    Tag {
        integer id PK "generated"
        string(30) name UK
    }
    user["User (user)"] {
        integer id PK "generated"
        datetime_immutable createdAt
        string email UK
        string(50) nickname "nullable"
        string(20) status "enum Status, default 'active'"
        decimal(10,2) balance "in USD"
        boolean newsletter "default true"
        string address_city "nullable"
    }
    Vehicle {
        integer id PK "generated"
        string(255) kind "discriminator"
        integer owner_id FK
        integer seats "nullable"
        float payload "nullable"
    }
    Animal ||--o| Dog : "extends"
    Post ||--o{ post_tag : "tags"
    Tag ||--o{ post_tag : "tags"
    user |o--o{ Post : "editor"
    user |o--o| Profile : "user"
    user ||--o{ Post : "author / posts"
    user ||--o{ Vehicle : "owner"
```

## Development

```shell
composer ci   # PHP CS Fixer, Rector, PHPStan and PHPUnit
```
