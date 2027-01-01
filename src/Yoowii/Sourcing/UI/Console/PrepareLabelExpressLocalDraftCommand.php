<?php

declare(strict_types=1);

namespace App\Yoowii\Sourcing\UI\Console;

use App\Yoowii\Sourcing\Application\LabelExpressLocalDraftCreator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'yoowii:labelexpress:prepare-local', description: 'Prépare un brouillon d’étiquettes dans une base locale de développement.')]
final class PrepareLabelExpressLocalDraftCommand extends Command
{
    public function __construct(private readonly LabelExpressLocalDraftCreator $creator)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('channel', null, InputOption::VALUE_REQUIRED, 'Code du canal EUR de test.', 'WEB_EUR');
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Créer les données de brouillon après les contrôles.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $channel = $input->getOption('channel');
        if (!is_string($channel)) {
            $output->writeln('<error>Le code du canal est invalide.</error>');

            return Command::FAILURE;
        }

        try {
            $plan = $this->creator->inspect($channel);
            $output->writeln(sprintf('Canal : %s ; fournisseur : %s ; référence interne : %s.', $plan['channel'], 'create' === $plan['supplier'] ? 'à créer' : 'à réutiliser', 'create' === $plan['reference'] ? 'à créer' : 'à réutiliser'));
            $output->writeln('Produit PRINT_LABELS et variante désactivés ; route active ; mapping non publié ; aucun prix de canal.');
            if (!$input->getOption('apply')) {
                $output->writeln('Aucune donnée créée. Ajouter --apply pour créer ce brouillon.');

                return Command::SUCCESS;
            }
            $this->creator->create($channel);
            $output->writeln('<info>Brouillon local créé. Complétez le prix de canal et activez le produit et sa variante avant de tester et publier le mapping.</info>');

            return Command::SUCCESS;
        } catch (\DomainException|\InvalidArgumentException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');
        } catch (\Throwable) {
            $output->writeln('<error>La préparation locale a échoué ; aucune publication n’a été effectuée.</error>');
        }

        return Command::FAILURE;
    }
}
