<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Diagram;

use KuKu\DoctrineMermaidBundle\Diagram\DiagramOptions;
use KuKu\DoctrineMermaidBundle\Diagram\ErDiagramGenerator;
use KuKu\DoctrineMermaidBundle\Diagram\Table;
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

        self::assertStringContainsString('user ||--o{ Post : "author / posts"', $diagram);
        self::assertStringContainsString('user |o--o{ Post : "editor"', $diagram);
        self::assertStringContainsString('user |o--o| Profile : "user"', $diagram);
    }

    public function testSingleTableSubclassesShareOneTable(): void
    {
        $diagram = $this->generate();

        self::assertStringNotContainsString('Car {', $diagram);
        self::assertStringContainsString('integer seats "nullable"', $diagram);
        self::assertStringContainsString('string(255) kind "discriminator"', $diagram);
    }

    public function testJoinedSubclassesGetTheirOwnTable(): void
    {
        $diagram = $this->generate();

        self::assertStringContainsString("Dog {\n        integer id PK, FK\n        boolean goodBoy\n    }", $diagram);
        self::assertStringContainsString('Animal ||--o| Dog : "extends"', $diagram);
    }

    public function testColumnsShowTheirSizeAndDetails(): void
    {
        $diagram = $this->generate();

        self::assertStringContainsString('integer id PK "generated"', $diagram);
        self::assertStringContainsString('string(50) nickname "nullable"', $diagram);
        self::assertStringContainsString('string(20) status "enum Status, default \'active\'"', $diagram);
        self::assertStringContainsString('decimal(10,2) balance "in USD"', $diagram);
        self::assertStringContainsString('boolean newsletter "default true"', $diagram);
    }

    public function testTablesShowTheirEntity(): void
    {
        $diagram = $this->generate();

        self::assertStringContainsString('user["User (user)"] {', $diagram);
        self::assertStringContainsString("    Post {\n", $diagram);
        self::assertStringContainsString("    post_tag {\n", $diagram);
    }

    public function testNamesMermaidCannotShowGetAnAlias(): void
    {
        self::assertSame("erDiagram\n", (new ErDiagramGenerator())->generate([]));

        $method = new \ReflectionMethod(ErDiagramGenerator::class, 'entityName');
        self::assertSame('app_user["app.user"]', $method->invoke(new ErDiagramGenerator(), new Table('app.user')));
        self::assertSame('_2fa["Code (2fa)"]', $method->invoke(new ErDiagramGenerator(), new Table('2fa', 'Code')));
    }

    public function testTheOptionsGoIntoTheFrontMatter(): void
    {
        $diagram = (new ErDiagramGenerator())->generate([], [], new DiagramOptions('My "app" DB', 'LR', 'neutral'));

        self::assertSame("---\ntitle: \"My \\\"app\\\" DB\"\nconfig:\n  theme: neutral\n  er:\n    layoutDirection: LR\n---\nerDiagram\n", $diagram);
    }

    public function testTheOptionsRejectUnknownValues(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new DiagramOptions(direction: 'up');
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
