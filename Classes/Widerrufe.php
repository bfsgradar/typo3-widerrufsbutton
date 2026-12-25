<?php

declare(strict_types=1);

namespace Bfsgradar\Widerrufsbutton;

use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\MailMessage;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\MailUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/** Speichert Widerrufe und verschickt die Mails dazu. */
final class Widerrufe
{
    public const TABELLE = 'tx_widerrufsbutton_widerruf';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly MailerInterface $mailer,
        private readonly SiteFinder $sites,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function db(): Connection
    {
        return $this->pool->getConnectionForTable(self::TABELLE);
    }

    public static function t(string $schluessel, string $sprache, string ...$werte): string
    {
        return (string) LocalizationUtility::translate($schluessel, 'Widerrufsbutton', $werte, $sprache);
    }

    /** Einstellung der Site; ein leerer Wert zählt als nicht gesetzt. */
    public static function einstellung(Site $site, string $name, mixed $vorgabe): mixed
    {
        return $site->getSettings()->get('widerruf.' . $name) ?: $vorgabe;
    }

    public static function firma(Site $site): string
    {
        return (string) self::einstellung($site, 'firma', $site->getConfiguration()['websiteTitle'] ?? '');
    }

    /** Zeitpunkt des Eingangs für Anzeige und Mail, z. B. „26.12.2026 um 01:05 Uhr“ */
    public static function zeitpunkt(array $w, Site $site): string
    {
        return (new \DateTimeImmutable('@' . $w['eingang']))
            ->setTimezone(new \DateTimeZone((string) self::einstellung($site, 'zeitzone', 'Europe/Berlin')))
            ->format(self::t('datumsformat', $w['sprache']));
    }

    /**
     * @param array<string, int|string> $daten
     * @return array<string, mixed>
     */
    public function speichern(array $daten): array
    {
        $db = $this->db();
        $db->insert(self::TABELLE, $daten);

        return $daten + ['uid' => (int) $db->lastInsertId(), 'bestaetigt' => 0];
    }

    public function anzahlLetzteStunde(string $ipHash): int
    {
        $q = $this->db()->createQueryBuilder();

        return (int) $q->count('uid')->from(self::TABELLE)->where(
            $q->expr()->eq('ip_hash', $q->createNamedParameter($ipHash)),
            $q->expr()->gt('eingang', $q->createNamedParameter(time() - 3600, Connection::PARAM_INT)),
        )->executeQuery()->fetchOne();
    }

    /** Schickt die Eingangsbestätigung sofort. false, wenn der Versand scheitert; der Widerruf bleibt gespeichert. */
    public function bestaetigen(array $w): bool
    {
        try {
            $site = $this->sites->getSiteByPageId((int) $w['pid']);
            $s = $w['sprache'];
            $this->senden($w['email'], self::t('mail_betreff', $s, $w['vertrag']), implode("\n\n", [
                self::t('mail_anrede', $s, $w['name']),
                self::t('mail_eingang', $s, self::zeitpunkt($w, $site)),
                $this->angaben($w),
                self::t('mail_weiter', $s),
                self::t('mail_gruss', $s) . "\n" . self::firma($site),
            ]));
        } catch (\Throwable $e) {
            $this->logger->error('Eingangsbestätigung zu Widerruf {uid} nicht verschickt: {klasse}', ['uid' => $w['uid'], 'klasse' => $e::class]);

            return false;
        }
        try {
            $this->db()->update(self::TABELLE, ['bestaetigt' => time()], ['uid' => $w['uid']]);
        } catch (\Throwable $e) {
            $this->logger->error('Versand zu Widerruf {uid} nicht vermerkt: {klasse}', ['uid' => $w['uid'], 'klasse' => $e::class]);
        }

        return true;
    }

    /** Interne Meldung an den Händler. Ein Fehler ändert nichts an der Antwort für den Kunden. */
    public function melden(array $w, bool $bestaetigt): void
    {
        try {
            $site = $this->sites->getSiteByPageId((int) $w['pid']);
            $s = $w['sprache'];
            $this->senden(
                (string) self::einstellung($site, 'mailAn', MailUtility::getSystemFromAddress()),
                self::t($bestaetigt ? 'intern_betreff' : 'intern_betreff_offen', $s, $w['vertrag']),
                self::zeitpunkt($w, $site) . "\n\n" . $this->angaben($w) . ($bestaetigt ? '' : "\n\n" . self::t('intern_offen', $s, (string) $w['uid'])),
            );
        } catch (\Throwable $e) {
            $this->logger->error('Interne Meldung zu Widerruf {uid} nicht verschickt: {klasse}', ['uid' => $w['uid'], 'klasse' => $e::class]);
        }
    }

    private function angaben(array $w): string
    {
        $s = $w['sprache'];
        $zeilen = [self::t('mail_inhalt', $s)];
        foreach (['name', 'vertrag', 'email', 'umfang'] as $feld) {
            $zeilen[] = '- ' . self::t('mail_' . $feld, $s) . ': ' . ($w[$feld] !== '' ? $w[$feld] : self::t('mail_alles', $s));
        }

        return implode("\n", $zeilen);
    }

    private function senden(string $an, string $betreff, string $text): void
    {
        $this->mailer->send((new MailMessage())
            ->from(new Address(MailUtility::getSystemFromAddress(), (string) MailUtility::getSystemFromName()))
            ->to($an)->subject($betreff)->text($text));
    }
}
