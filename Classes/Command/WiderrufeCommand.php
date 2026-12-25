<?php

declare(strict_types=1);

namespace Bfsgradar\Widerrufsbutton\Command;

use Bfsgradar\Widerrufsbutton\Widerrufe;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class WiderrufeCommand extends Command
{
    public function __construct(private readonly Widerrufe $widerrufe)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('offen', null, InputOption::VALUE_NONE, 'Nur ohne verschickte Eingangsbestätigung; Exit-Code 1, wenn es welche gibt')
            ->addOption('bestaetigen', null, InputOption::VALUE_REQUIRED, 'Eingangsbestätigung für diese UID (erneut) senden')
            ->addOption('loeschen-aelter-als', null, InputOption::VALUE_REQUIRED, 'Widerrufe löschen, die älter sind als diese Zahl von Tagen');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $db = $this->widerrufe->db();

        foreach (['bestaetigen', 'loeschen-aelter-als'] as $option) {
            $wert = $input->getOption($option);
            if ($wert !== null && (!ctype_digit((string) $wert) || (int) $wert < 1)) {
                $io->error('--' . $option . ' braucht eine ganze Zahl ab 1.');

                return self::INVALID;
            }
        }
        if (($uid = $input->getOption('bestaetigen')) !== null) {
            $w = $db->select(['*'], Widerrufe::TABELLE, ['uid' => (int) $uid])->fetchAssociative();
            if ($w === false || !$this->widerrufe->bestaetigen($w)) {
                $io->error($w === false ? 'Nicht gefunden.' : 'Versand gescheitert, siehe Log.');

                return self::FAILURE;
            }
            $io->success('Eingangsbestätigung gesendet.');

            return self::SUCCESS;
        }
        if (($tage = $input->getOption('loeschen-aelter-als')) !== null) {
            $q = $db->createQueryBuilder();
            $n = $q->delete(Widerrufe::TABELLE)->where($q->expr()->lt('eingang', $q->createNamedParameter(time() - (int) $tage * 86400, \TYPO3\CMS\Core\Database\Connection::PARAM_INT)))->executeStatement();
            $io->success($n . ' gelöscht.');

            return self::SUCCESS;
        }

        $q = $db->createQueryBuilder();
        $q->select('*')->from(Widerrufe::TABELLE)->orderBy('eingang', 'DESC');
        if ($input->getOption('offen')) {
            $q->where($q->expr()->eq('bestaetigt', 0));
        }
        $zeilen = $q->executeQuery()->fetchAllAssociative();
        $io->table(['UID', 'Eingang (UTC)', 'Name', 'Vertrag', 'E-Mail', 'Bestätigung'], array_map(static fn (array $w): array => [
            $w['uid'], gmdate('Y-m-d H:i:s', (int) $w['eingang']), OutputFormatter::escape($w['name']), OutputFormatter::escape($w['vertrag']), OutputFormatter::escape($w['email']),
            $w['bestaetigt'] ? 'gesendet' : ($w['verdacht'] ? 'offen, bitte prüfen' : 'OFFEN'),
        ], $zeilen));

        return $input->getOption('offen') && $zeilen !== [] ? self::FAILURE : self::SUCCESS;
    }
}
