# Widerrufsbutton für TYPO3 (§ 356a BGB)

Elektronische Widerrufsfunktion für TYPO3-Websites, die Verträge mit Verbrauchern online schließen, zum Beispiel Shops, Kursbuchungen, Mitgliedschaften und Abos: Footer-Link „Vertrag widerrufen“, barrierefreies Formular, Speicherung mit Zeitstempel, sofortige Eingangsbestätigung per E-Mail. Für TYPO3 13.4 und 14.3, PHP ab 8.2, GPL-2.0-or-later.

*English: EU withdrawal button (Art. 11a Directive 2011/83/EU) for TYPO3, with German and English frontend texts. [README in English](README.en.md)*

![Formular „Vertrag widerrufen“ mit den Feldern Name, Bestell- oder Vertragsnummer, E-Mail und Umfang sowie dem Button „Widerruf bestätigen“](docs/formular.png)

## Einbauen

```sh
composer require bfsgradar/typo3-widerrufsbutton
vendor/bin/typo3 extension:setup
```

1. **Site-Set einbinden:** In der `config.yaml` Ihrer Site unter `dependencies` den Eintrag `bfsgradar/widerrufsbutton` ergänzen, oder im Backend in der Site-Konfiguration auswählen.
2. **Seite anlegen:** Neue Seite „Vertrag widerrufen“ mit dem Inhaltselement „Widerrufsbutton“ (Gruppe Formulare). Geben Sie dem Element eine Überschrift und wählen Sie als Typ H1, falls Ihr Layout den Seitentitel nicht selbst als H1 ausgibt.
3. **Einstellungen der Site** (Kategorie „Widerrufsbutton“): UID der Seite, Name des Unternehmens, Adresse für interne Meldungen.
4. **Footer-Link auf jeder Seite ausgeben**, im Fluid-Template:

```html
<f:cObject typoscriptObjectPath="lib.widerrufslink" />
```

Der Link ist ab Werk als Button hervorgehoben, weil ein grauer Textlink zwischen AGB und Impressum [bereits abgemahnt wurde](https://bfsgradar.de/ratgeber/widerrufsbutton-onlineshop?utm_source=github#hervorheben). Die Gestaltung ändern Sie über `lib.widerrufslink.typolink.ATagParams`.

Die Absenderadresse der Mails ist `MAIL/defaultMailFromAddress`. Hinter einem Reverse-Proxy muss `SYS/reverseProxyIP` stimmen, sonst zählt das Limit alle Kunden als eine Adresse.

## Offene Fälle überwachen

Alle Widerrufe stehen auf der Formularseite im Backend-Modul „Liste“ (Version 14: „Records“), nur lesbar. Dazu gibt es einen Befehl, auch für den Scheduler:

```sh
vendor/bin/typo3 widerrufsbutton:liste                             # alle Widerrufe
vendor/bin/typo3 widerrufsbutton:liste --offen                     # ohne Eingangsbestätigung, Exit-Code 1, wenn es welche gibt
vendor/bin/typo3 widerrufsbutton:liste --bestaetigen=17            # Bestätigung (erneut) senden
vendor/bin/typo3 widerrufsbutton:liste --loeschen-aelter-als=1095  # Tage; Frist nach Ihrem Löschkonzept
```

## Entscheidungen im Code

- **Erst speichern, dann mailen.** Scheitert das Speichern, sieht der Kunde einen Fehler. Scheitert nur die Mail, bleibt der Widerruf erhalten, und die Seite verspricht keine Mail, die nicht kommt. Mit einer Mail-Warteschlange (`transport_spool_type`) erkennt die Erweiterung spätere Fehler nicht.
- **Keine Sitzung, kein Token.** Der Widerruf gelingt auch, wenn die Seite lange offen war. Das Formular braucht keine Anmeldung und führt nichts im Namen eines Kontos aus.
- **Unbekannte Nummern werden angenommen.** Ein Tippfehler darf den Widerruf nicht verhindern.
- **Spam-Verdacht löscht nichts.** Honeypot und Limit (10 je IP-Adresse und Stunde) stoppen nur die automatische Mail. **Diese Fälle müssen Sie zeitnah selbst prüfen und bestätigen.**
- **Personenbezogene Daten:** Die Tabelle `tx_widerrufsbutton_widerruf` gehört in Ihre Datenschutzerklärung und Ihr Löschkonzept. Vergeben Sie das Leserecht nur an Benutzergruppen, die Widerrufe bearbeiten. Die IP-Adresse wird nur als Hashwert gespeichert.

## Geprüft

Am 26.12.2026 mit TYPO3 13.4.42 und 14.3.14 (Composer, PHP 8.3, SQLite; Einbau und Absenden mit 13.4 auch auf MariaDB 11): Formular, Fehlermeldungen und Erfolgsseite bei 320 und 1280 px mit axe (einziger Hinweis: fehlende H1, siehe Schritt 2), deutsche und englische Fassung, Mailausfall, Datenbankausfall, Limit, HTML in den Eingaben, Backend-Liste. Nicht geprüft: Installation ohne Composer, PostgreSQL, Mehrfach-Domains.

Ihre fertige Seite prüft der kostenlose [Widerrufsbutton-Prüfer](https://bfsgradar.de/tools/widerrufsbutton-pruefen?utm_source=github), für localhost und CI gibt es [pruefen.mjs](https://github.com/bfsgradar/widerrufsbutton#selbsttest-für-jeden-shop-localhost-staging-ci). Ob Sie den Button brauchen, steht im [Ratgeber](https://bfsgradar.de/ratgeber/widerrufsbutton-onlineshop?utm_source=github#digital).

## Mehrere Kunden-Websites betreuen

Der kostenlose [Referenz-Check](https://bfsgradar.de/agenturen/referenz-check?utm_source=github) sucht den Button in bis zu 10 Shops auf einmal und prüft sie auf Barrierefreiheit. Vorlagen für Angebot und Abnahmeprotokoll gibt es kostenpflichtig im [Agentur-Kit](https://bfsgradar.de/agentur-kit?utm_source=github#widerrufsbutton) (49 € netto).

## Kündigungsbutton

Bei Abos, Mitgliedschaften und anderen laufenden Verträgen brauchen Sie meist auch „Verträge hier kündigen“ (§ 312k BGB). Dafür gibt es die Schwester-Erweiterung [bfsgradar/typo3-kuendigungsbutton](https://github.com/bfsgradar/typo3-kuendigungsbutton).

Ebenfalls von uns: die [Barrierefreiheitserklärung für TYPO3](https://github.com/bfsgradar/typo3-barrierefreiheitserklaerung) (§ 14 BFSG, Inhaltselement und Footer-Link).

## Verwandt

- [Bilder ohne Alternativtext](https://github.com/bfsgradar/typo3-alternativtexte): Dashboard-Widget für TYPO3

## Hinweis

Technische Vorlage ohne Gewähr und keine Rechtsberatung. Texte und Ablauf stimmen Sie mit Ihrem Rechtstexte-Anbieter ab. In Österreich gilt § 13a FAGG; dort heißt das Widerrufsrecht Rücktrittsrecht, passen Sie die Texte über `locallangXMLOverride` an.

Gepflegt von [BFSG-Radar](https://bfsgradar.de/?utm_source=github). Fehler bitte als Issue melden.
