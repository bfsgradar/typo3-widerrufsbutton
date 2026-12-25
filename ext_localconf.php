<?php

use Bfsgradar\Widerrufsbutton\Controller\WiderrufController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') || die();

// Nicht zwischengespeichert: Die Seite enthält Eingaben des Besuchers.
ExtensionUtility::configurePlugin('Widerrufsbutton', 'Formular', [WiderrufController::class => 'formular'], [WiderrufController::class => 'formular'], 'CType');
