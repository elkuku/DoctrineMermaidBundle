<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests;

use KuKu\DoctrineMermaidBundle\KuKuDoctrineMermaidBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;

final class BundleTest extends TestCase
{
    public function testItRegistersTheCommandWithTheConfiguration(): void
    {
        $extension = (new KuKuDoctrineMermaidBundle())->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);
        self::assertSame('kuku_doctrine_mermaid', $extension->getAlias());

        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', \sys_get_temp_dir());

        $extension->load([['exclude' => ['sessions'], 'output' => '/app/README.md', 'title' => 'App', 'direction' => 'LR']], $container);

        $command = $container->getDefinition('kuku_doctrine_mermaid.command');
        self::assertTrue($command->hasTag('console.command'));
        self::assertNull($command->getArgument(3));
        self::assertSame(['sessions'], $command->getArgument(4));
        self::assertSame('/app/README.md', $command->getArgument(5));
        self::assertSame(['App', 'LR', null], $container->getDefinition('kuku_doctrine_mermaid.options')->getArguments());
    }
}
