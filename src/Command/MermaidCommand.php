<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Command;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use KuKu\DoctrineMermaidBundle\Diagram\DiagramOptions;
use KuKu\DoctrineMermaidBundle\Diagram\ErDiagramGenerator;
use KuKu\DoctrineMermaidBundle\Diagram\MarkdownInjector;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'doctrine:mermaid',
    description: 'Generates a Mermaid ER diagram of your Doctrine entities',
)]
final class MermaidCommand extends Command
{
    /**
     * @param list<string> $exclude
     */
    public function __construct(
        private readonly ManagerRegistry $registry,
        private readonly ErDiagramGenerator $generator,
        private readonly MarkdownInjector $injector,
        private readonly ?string $entityManager = null,
        private readonly array $exclude = [],
        private readonly ?string $output = null,
        private readonly DiagramOptions $options = new DiagramOptions(),
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('em', null, InputOption::VALUE_REQUIRED, 'The entity manager to read (default: the configured one)')
            ->addOption('exclude', 'x', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'A table to leave out (default: the configured list)')
            ->addOption('title', null, InputOption::VALUE_REQUIRED, 'A title above the diagram')
            ->addOption('direction', null, InputOption::VALUE_REQUIRED, 'The layout direction: '.\implode(', ', DiagramOptions::DIRECTIONS))
            ->addOption('theme', null, InputOption::VALUE_REQUIRED, 'The Mermaid theme: '.\implode(', ', DiagramOptions::THEMES).'. Without it, GitHub follows the reader\'s light or dark mode')
            ->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Where to write the diagram: a .md file gets it between its marker comments, any other file gets the bare diagram, "-" prints it (default: the configured file, else print)')
            ->setHelp(<<<'HELP'
                The <info>%command.name%</info> command reads the Doctrine mapping, so it needs no database.

                Print the diagram:
                  <info>php %command.full_name%</info>

                Put it into your readme, between these two lines (GitHub shows it as a picture):
                  <comment><!-- doctrine-mermaid:start --></comment>
                  <comment><!-- doctrine-mermaid:end --></comment>
                  <info>php %command.full_name% --output=README.md</info>
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        /** @var string|null $emName */
        $emName = $input->getOption('em') ?? $this->entityManager;
        $entityManager = $this->registry->getManager($emName);
        if (!$entityManager instanceof EntityManagerInterface) {
            $io->error('The entity manager is not a Doctrine ORM entity manager.');

            return Command::FAILURE;
        }

        /** @var list<string> $exclude */
        $exclude = $input->getOption('exclude');
        // An option that was not given is an empty list: only then use the configured list.
        $exclude = [] === $exclude ? $this->exclude : $exclude;

        try {
            $options = new DiagramOptions(
                $this->stringOption($input, 'title') ?? $this->options->title,
                $this->stringOption($input, 'direction') ?? $this->options->direction,
                $this->stringOption($input, 'theme') ?? $this->options->theme,
            );
        } catch (\InvalidArgumentException $invalidArgumentException) {
            $io->error($invalidArgumentException->getMessage());

            return Command::INVALID;
        }

        $diagram = $this->generator->generate($entityManager->getMetadataFactory()->getAllMetadata(), $exclude, $options);

        /** @var string|null $target */
        $target = $input->getOption('output') ?? $this->output;
        if (null === $target || '-' === $target) {
            $output->write($diagram, false, OutputInterface::OUTPUT_RAW);

            return Command::SUCCESS;
        }

        if (\str_ends_with(\strtolower($target), '.md')) {
            $markdown = \is_file($target) ? \file_get_contents($target) : false;
            if (false === $markdown) {
                $io->error(\sprintf('Cannot read "%s".', $target));

                return Command::FAILURE;
            }
            try {
                $diagram = $this->injector->inject($markdown, $diagram);
            } catch (\InvalidArgumentException $invalidArgumentException) {
                $io->error(\sprintf('%s: %s', $target, $invalidArgumentException->getMessage()));

                return Command::FAILURE;
            }
        }

        $directory = \dirname($target);
        if (!\is_dir($directory) && !\mkdir($directory, 0o777, true) && !\is_dir($directory)) {
            $io->error(\sprintf('Cannot create the directory "%s".', $directory));

            return Command::FAILURE;
        }
        if (false === \file_put_contents($target, $diagram)) {
            $io->error(\sprintf('Cannot write "%s".', $target));

            return Command::FAILURE;
        }

        $io->success(\sprintf('Wrote the diagram to %s.', $target));

        return Command::SUCCESS;
    }

    private function stringOption(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);

        return \is_string($value) ? $value : null;
    }
}
