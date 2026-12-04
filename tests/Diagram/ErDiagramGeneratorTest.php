<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Diagram;

use KuKu\DoctrineMermaidBundle\Diagram\ErDiagramGenerator;
use KuKu\DoctrineMermaidBundle\Tests\Fixtures\EntityManagerFactory;
use PHPUnit\Framework\TestCase;

final class ErDiagramGeneratorTest extends TestCase
{
    public function testItDrawsAllEntities(): void
    {
        self::assertStringEqualsFile(__DIR__.'/../Fixtures/expected.mmd', $this->generate());
    }

    public function testItLeavesOutExcludedTablesAndTheirRelations(): void
    {
        $diagram = $this->generate(['post_tag', 'user']);

        self::assertStringNotContainsString('post_tag', $diagram);
        self::assertStringNotContainsString('user {', $diagram);
        self::assertStringNotContainsString('user ||', $diagram);
        self::assertStringContainsString('Tag {', $diagram);
    }

    public function testNullableForeignKeysMakeTheParentOptional(): void
    {
        $diagram = $this->generate();

        self::assertStringContainsString('user ||--o{ Post : "author"', $diagram);
        self::assertStringContainsString('user |o--o{ Post : "editor"', $diagram);
        self::assertStringContainsString('user |o--o| Profile : "user"', $diagram);
    }

    public function testSingleTableSubclassesShareOneTable(): void
    {
        $diagram = $this->generate();

        self::assertStringNotContainsString('Car {', $diagram);
        self::assertStringContainsString('integer seats "nullable"', $diagram);
        self::assertStringContainsString('string kind "discriminator"', $diagram);
    }

    public function testJoinedSubclassesGetTheirOwnTable(): void
    {
        $diagram = $this->generate();

        self::assertStringContainsString("Dog {\n        integer id PK, FK\n        boolean goodBoy\n    }", $diagram);
        self::assertStringContainsString('Animal ||--o| Dog : "extends"', $diagram);
    }

    public function testNamesMermaidCannotShowGetAnAlias(): void
    {
        $diagram = (new ErDiagramGenerator())->generate([]);
        self::assertSame("erDiagram\n", $diagram);

        $method = new \ReflectionMethod(ErDiagramGenerator::class, 'entityName');
        self::assertSame('app_user["app.user"]', $method->invoke(new ErDiagramGenerator(), 'app.user'));
        self::assertSame('_2fa["2fa"]', $method->invoke(new ErDiagramGenerator(), '2fa'));
    }

    /**
     * @param list<string> $exclude
     */
    private function generate(array $exclude = []): string
    {
        $metadata = EntityManagerFactory::create()->getMetadataFactory()->getAllMetadata();

        return (new ErDiagramGenerator())->generate($metadata, $exclude);
    }
}
