<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Command;

use Doctrine\Persistence\ManagerRegistry;
use KuKu\DoctrineMermaidBundle\Command\MermaidCommand;
use KuKu\DoctrineMermaidBundle\Diagram\ErDiagramGenerator;
use KuKu\DoctrineMermaidBundle\Diagram\MarkdownInjector;
use KuKu\DoctrineMermaidBundle\Tests\Fixtures\EntityManagerFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class MermaidCommandTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = \sys_get_temp_dir().'/kuku_doctrine_mermaid_'.\bin2hex(\random_bytes(4));
        \mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (\glob($this->dir.'/*') ?: [] as $file) {
            \unlink($file);
        }
        \rmdir($this->dir);
    }

    public function testItPrintsTheDiagram(): void
    {
        $tester = $this->tester();

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringEqualsFile(__DIR__.'/../Fixtures/expected.mmd', $tester->getDisplay());
    }

    public function testTheExcludeOptionReplacesTheConfiguredList(): void
    {
        $tester = $this->tester(exclude: ['Tag']);

        $tester->execute([]);
        self::assertStringNotContainsString('Tag {', $tester->getDisplay());

        $tester->execute(['--exclude' => ['Post']]);
        self::assertStringContainsString('Tag {', $tester->getDisplay());
        self::assertStringNotContainsString('Post {', $tester->getDisplay());
    }

    public function testItWritesIntoAMarkdownFile(): void
    {
        $readme = $this->dir.'/README.md';
        \file_put_contents($readme, "# App\n<!-- doctrine-mermaid:start -->\n<!-- doctrine-mermaid:end -->\n");

        $tester = $this->tester(output: $readme);

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        $markdown = (string) \file_get_contents($readme);
        self::assertStringStartsWith("# App\n<!-- doctrine-mermaid:start -->\n```mermaid\nerDiagram\n", $markdown);
        self::assertStringEndsWith("```\n<!-- doctrine-mermaid:end -->\n", $markdown);
    }

    public function testItFailsOnAMarkdownFileWithoutMarkers(): void
    {
        $readme = $this->dir.'/README.md';
        \file_put_contents($readme, "# App\n");

        $tester = $this->tester();

        self::assertSame(Command::FAILURE, $tester->execute(['--output' => $readme]));
        self::assertStringContainsString('doctrine-mermaid:start', $tester->getDisplay());
        self::assertSame("# App\n", \file_get_contents($readme));
    }

    public function testItWritesTheBareDiagramToOtherFiles(): void
    {
        $file = $this->dir.'/schema.mmd';

        self::assertSame(Command::SUCCESS, $this->tester()->execute(['--output' => $file]));
        self::assertFileEquals(__DIR__.'/../Fixtures/expected.mmd', $file);
    }

    public function testADashPrintsEvenWhenAFileIsConfigured(): void
    {
        $tester = $this->tester(output: $this->dir.'/schema.mmd');

        $tester->execute(['--output' => '-']);

        self::assertStringStartsWith('erDiagram', $tester->getDisplay());
        self::assertFileDoesNotExist($this->dir.'/schema.mmd');
    }

    public function testTheOptionsReplaceTheConfiguredLook(): void
    {
        $tester = $this->tester();

        self::assertSame(Command::SUCCESS, $tester->execute(['--title' => 'Shop', '--direction' => 'LR']));
        self::assertStringStartsWith("---\ntitle: \"Shop\"\nconfig:\n  er:\n    layoutDirection: LR\n---\nerDiagram\n", $tester->getDisplay());

        self::assertSame(Command::INVALID, $tester->execute(['--theme' => 'pink']));
        self::assertStringContainsString('The theme must be one of', $tester->getDisplay());
    }

    /**
     * @param list<string> $exclude
     */
    private function tester(array $exclude = [], ?string $output = null): CommandTester
    {
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManager')->willReturn(EntityManagerFactory::create());

        return new CommandTester(new MermaidCommand(
            $registry,
            new ErDiagramGenerator(),
            new MarkdownInjector(),
            exclude: $exclude,
            output: $output,
        ));
    }
}
