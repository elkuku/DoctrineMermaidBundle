<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle;

use KuKu\DoctrineMermaidBundle\Command\MermaidCommand;
use KuKu\DoctrineMermaidBundle\Diagram\ErDiagramGenerator;
use KuKu\DoctrineMermaidBundle\Diagram\MarkdownInjector;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class KuKuDoctrineMermaidBundle extends AbstractBundle
{
    protected string $extensionAlias = 'kuku_doctrine_mermaid';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('entity_manager')
                    ->info('The entity manager to read. Null is the default one.')
                    ->defaultNull()
                ->end()
                ->arrayNode('exclude')
                    ->info('Tables to leave out of the diagram.')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()
                ->scalarNode('output')
                    ->info('Where "doctrine:mermaid" writes the diagram. A .md file gets it between its marker comments; null prints it.')
                    ->example('%kernel.project_dir%/README.md')
                    ->defaultNull()
                ->end()
            ->end()
        ;
    }

    /**
     * @param array{entity_manager: string|null, exclude: list<string>, output: string|null} $config the processed configuration, see configure()
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $services->set('kuku_doctrine_mermaid.generator', ErDiagramGenerator::class);
        $services->set('kuku_doctrine_mermaid.injector', MarkdownInjector::class);

        $services
            ->set('kuku_doctrine_mermaid.command', MermaidCommand::class)
            ->args([
                service('doctrine'),
                service('kuku_doctrine_mermaid.generator'),
                service('kuku_doctrine_mermaid.injector'),
                $config['entity_manager'],
                $config['exclude'],
                $config['output'],
            ])
            ->tag('console.command');
    }
}
