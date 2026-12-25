<?php

declare(strict_types=1);

namespace Bfsgradar\Widerrufsbutton\Controller;

use Bfsgradar\Widerrufsbutton\Widerrufe;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

final class WiderrufController extends ActionController
{
    private string $sprache = 'de';

    public function __construct(private readonly Widerrufe $widerrufe, private readonly LoggerInterface $log)
    {
    }

    /**
     * Zeigt das Formular und nimmt es entgegen. Ohne Sitzung und ohne Token: Der Widerruf soll auch dann gelingen,
     * wenn die Seite lange offen war. Das Formular braucht keine Anmeldung und löst nichts im Namen eines Kontos aus.
     */
    public function formularAction(): ResponseInterface
    {
        $site = $this->request->getAttribute('site');
        $this->sprache = $this->request->getAttribute('language')->getLocale()->getLanguageCode();
        $roh = $this->request->getMethod() === 'POST' ? ($this->request->getParsedBody()['widerruf'] ?? null) : null;
        if (!\is_array($roh)) {
            return $this->seite();
        }

        $daten = [
            'name' => $this->zeile($roh['name'] ?? '', 100),
            'vertrag' => $this->zeile($roh['vertrag'] ?? '', 100),
            'email' => $this->zeile($roh['email'] ?? '', 200),
            'umfang' => mb_substr(trim((string) preg_replace('/[\x00-\x09\x0b-\x1f\x7f]+/', ' ', str_replace("\r\n", "\n", $this->text($roh['umfang'] ?? '')))), 0, 1000),
        ];

        // Ob es den Vertrag gibt, wird absichtlich nicht geprüft: Ein Tippfehler darf den Widerruf nicht verhindern.
        $fehler = [];
        foreach (['name', 'vertrag'] as $feld) {
            if ($daten[$feld] === '') {
                $fehler[$feld] = $this->t($feld . '_fehlt');
            }
        }
        if (!filter_var($daten['email'], FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE)) {
            $fehler['email'] = $this->t('email_fehlt');
        }
        if ($fehler !== []) {
            return $this->seite($daten, $fehler);
        }

        // Erst speichern, dann mailen. Honeypot und Limit verwerfen nichts, nur die automatische Mail entfällt.
        try {
            $ip = hash_hmac('sha256', $this->request->getAttribute('normalizedParams')->getRemoteAddress(), (string) $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey']);
            $verdacht = $this->text($roh['website'] ?? '') !== '' || $this->widerrufe->anzahlLetzteStunde($ip) >= (int) Widerrufe::einstellung($site, 'limit', 10);
            $w = $this->widerrufe->speichern($daten + [
                'pid' => $this->request->getAttribute('frontend.page.information')->getId(),
                'eingang' => time(),
                'sprache' => $this->sprache,
                'verdacht' => (int) $verdacht,
                'ip_hash' => $ip,
            ]);
        } catch (\Throwable $e) {
            $this->log->error('Widerruf nicht gespeichert: {klasse}', ['klasse' => $e::class]);

            return $this->seite($daten, [], $this->t('stoerung'));
        }

        $bestaetigt = !$verdacht && $this->widerrufe->bestaetigen($w);
        $this->widerrufe->melden($w, $bestaetigt);

        return $this->seite(erfolg: $this->t('eingegangen', Widerrufe::zeitpunkt($w, $site)) . ' ' . $this->t($bestaetigt ? 'mail_unterwegs' : 'mail_folgt', $w['email']));
    }

    /**
     * @param array<string, string> $daten
     * @param array<string, string> $fehler
     */
    private function seite(array $daten = [], array $fehler = [], string $stoerung = '', string $erfolg = ''): ResponseInterface
    {
        $felder = [];
        foreach (['name' => ['text', 'name'], 'vertrag' => ['text', 'off'], 'email' => ['email', 'email']] as $name => [$typ, $auto]) {
            $felder[] = ['name' => $name, 'typ' => $typ, 'auto' => $auto, 'label' => $this->t($name), 'wert' => $daten[$name] ?? '', 'fehler' => $fehler[$name] ?? ''];
        }
        $t = ['einleitung' => $this->t('einleitung', Widerrufe::firma($this->request->getAttribute('site')))];
        foreach (['fehler_liste', 'umfang', 'leer_lassen', 'button'] as $k) {
            $t[$k] = $this->t($k);
        }
        $this->view->assignMultiple(compact('daten', 'fehler', 'stoerung', 'erfolg', 'felder', 't') + ['ziel' => $this->uriBuilder->reset()->build()]);

        return $this->htmlResponse();
    }

    private function t(string $schluessel, string ...$werte): string
    {
        return Widerrufe::t($schluessel, $this->sprache, ...$werte);
    }

    private function text(mixed $wert): string
    {
        return \is_string($wert) ? mb_scrub($wert) : '';
    }

    private function zeile(mixed $wert, int $laenge): string
    {
        return mb_substr(trim((string) preg_replace('/[\x00-\x1f\x7f]+/', ' ', $this->text($wert))), 0, $laenge);
    }
}
