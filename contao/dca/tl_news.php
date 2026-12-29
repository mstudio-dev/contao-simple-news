<?php

declare(strict_types=1);

use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Contao\System;

// 1. Teaser-Verarbeitungs-Flag (nur Anzeige im Backend)
$GLOBALS['TL_DCA']['tl_news']['fields']['teaser_processed'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50 m12',
        'disabled' => true,
        'isBoolean' => true,
    ],
    'sql' => "char(1) NOT NULL default ''",
];

// 2. Galerie-Bilder inkl. Drag-&-Drop-Sortierung
$GLOBALS['TL_DCA']['tl_news']['fields']['news_images'] = [
    'exclude' => true,
    'inputType' => 'fileTree',
    'eval' => [
        'multiple' => true,
        'fieldType' => 'checkbox',
        'orderField' => 'news_images_order',
        'filesOnly' => true,
        'isGallery' => true,
        'extensions' => '%contao.image.valid_extensions%',
        'tl_class' => 'clr',
        'mandatory' => false,
    ],
    'sql' => 'blob NULL',
];

$GLOBALS['TL_DCA']['tl_news']['fields']['news_images_order'] = [
    'sql' => 'blob NULL',
];

$GLOBALS['TL_DCA']['tl_news']['fields']['news_gallery_size'] = [
    'exclude' => true,
    'inputType' => 'imageSize',
    'reference' => &$GLOBALS['TL_LANG']['MSC'],
    'eval' => [
        'rgxp' => 'natural',
        'includeBlankOption' => true,
        'nospace' => true,
        'helpwizard' => true,
        'tl_class' => 'w50',
    ],
    'options_callback' => static fn (): array => System::getContainer()->get('contao.image.sizes')->getAllOptions(),
    'sql' => "varchar(128) NOT NULL default ''",
];

// 3. Felder in die Paletten einfügen
PaletteManipulator::create()
    ->addField('teaser_processed', 'teaser_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_news');

PaletteManipulator::create()
    ->addLegend('news_gallery_legend', 'image_legend', PaletteManipulator::POSITION_AFTER)
    ->addField(['news_images', 'news_gallery_size'], 'news_gallery_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_news')
    ->applyToPalette('internal', 'tl_news')
    ->applyToPalette('article', 'tl_news')
    ->applyToPalette('external', 'tl_news');
