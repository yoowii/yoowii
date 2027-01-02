<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\UI\Console;

use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

#[AsCommand(name: 'yoowii:labelexpress:check-quote', description: 'Vérifie un devis étiquette de base depuis un serveur autorisé.')]
final class CheckLabelExpressQuoteCommand extends Command
{
    public function __construct(private readonly MessageBusInterface $bus)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $envelope = $this->bus->dispatch(new CalculateLabelExpressBasicQuote(30, 30, 12000, 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED'));
            $stamp = $envelope->last(HandledStamp::class);
            $result = $stamp?->getResult();
            $offer = is_array($result) && is_array($result['offers'] ?? null) ? ($result['offers'][0] ?? null) : null;
            if (!is_array($result) || 'EUR' !== ($result['currency'] ?? null) || !is_array($offer) || 12000 !== ($offer['quantity'] ?? null) || !is_int($offer['total'] ?? null)) {
                throw new \RuntimeException('Invalid quote result.');
            }
            $output->writeln(sprintf('Devis HT Yoowii pour 12 000 étiquettes : %d.%02d EUR', intdiv($offer['total'], 100), $offer['total'] % 100));

            return Command::SUCCESS;
        } catch (\Throwable) {
            $output->writeln('<error>Devis indisponible : vérifier la configuration et l’accès autorisé à la WebAPI.</error>');

            return Command::FAILURE;
        }
    }
}
