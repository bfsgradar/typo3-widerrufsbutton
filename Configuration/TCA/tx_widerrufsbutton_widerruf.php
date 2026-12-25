<?php

$l = 'LLL:EXT:widerrufsbutton/Resources/Private/Language/locallang.xlf:';
$text = static fn (string $k, int $max): array => ['label' => $l . $k, 'config' => ['type' => 'input', 'max' => $max, 'readOnly' => true]];

// Nur lesbar: Der gespeicherte Widerruf ist ein Nachweis. Löschen bleibt möglich.
return [
    'ctrl' => [
        'title' => $l . 'tabelle',
        'label' => 'vertrag',
        'label_alt' => 'name,email',
        'label_alt_force' => true,
        'default_sortby' => 'eingang DESC',
        'iconIdentifier' => 'widerrufsbutton',
        'typeicon_classes' => ['default' => 'widerrufsbutton'],
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'types' => ['0' => ['showitem' => 'eingang,name,vertrag,email,umfang,bestaetigt,verdacht']],
    'columns' => [
        'eingang' => ['label' => $l . 'feld_eingang', 'config' => ['type' => 'datetime', 'readOnly' => true]],
        'name' => $text('mail_name', 100),
        'vertrag' => $text('mail_vertrag', 100),
        'email' => $text('mail_email', 200),
        'umfang' => ['label' => $l . 'mail_umfang', 'config' => ['type' => 'text', 'readOnly' => true]],
        'bestaetigt' => ['label' => $l . 'feld_bestaetigt', 'config' => ['type' => 'datetime', 'readOnly' => true]],
        'verdacht' => ['label' => $l . 'feld_verdacht', 'config' => ['type' => 'check', 'readOnly' => true]],
        'sprache' => ['label' => $l . 'feld_sprache', 'config' => ['type' => 'input', 'max' => 10, 'readOnly' => true]],
        'ip_hash' => ['label' => 'IP (Hash)', 'config' => ['type' => 'passthrough']],
    ],
];
