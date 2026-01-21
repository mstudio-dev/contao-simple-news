<?php

use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Contao\System;

// 1. Teaser-Verarbeitungs-Feld
$GLOBALS['TL_DCA']['tl_news']['fields']['teaser_processed'] = [
    'label'     => ['Teaser verarbeitet', 'Der Teaser wurde bereits gekürzt und der volle Text in die Details verschoben.'],
    'exclude'   => true,
    'inputType' => 'checkbox',
    'eval'      => ['tl_class' => 'w50 m12', 'disabled' => true, 'isBoolean' => true],
    'sql'       => "char(1) NOT NULL default ''"
];

// 2. Galerie-Felder
$GLOBALS['TL_DCA']['tl_news']['fields']['news_images'] = [
    'label'     => ['Galerie-Bilder', 'Wählen Sie mehrere Bilder aus. Das erste Bild wird im Teaser angezeigt, alle Bilder erscheinen in der Detail-Ansicht als Galerie.'],
    'exclude'   => true,
    'inputType' => 'fileTree',
    'eval'      => [
        'multiple'      => true,
        'fieldType'     => 'checkbox',
        'filesOnly'     => true,
        'extensions'    => 'jpg,jpeg,png,gif,webp,svg',
        'tl_class'      => 'clr',
        'mandatory'     => false
    ],
    'sql'       => "blob NULL"
];

$GLOBALS['TL_DCA']['tl_news']['fields']['news_gallery_size'] = [
    'label'     => ['Bildgröße Galerie', 'Bildgröße für die Galerie in der Detail-Ansicht.'],
    'exclude'   => true,
    'inputType' => 'imageSize',
    'reference' => &$GLOBALS['TL_LANG']['MSC'],
    'eval'      => [
        'rgxp'                  => 'natural',
        'includeBlankOption'    => true,
        'nospace'               => true,
        'helpwizard'            => true,
        'tl_class'              => 'w50'
    ],
    'options_callback' => static fn () => System::getContainer()->get('contao.image.sizes')->getAllOptions(),
    'sql'       => "varchar(128) NOT NULL default ''"
];

// 3. Felder in die Palette einfügen
PaletteManipulator::create()
    ->addField('teaser_processed', 'teaser_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_news');

// Galerie-Felder nach der image_legend einfügen
PaletteManipulator::create()
    ->addLegend('news_gallery_legend', 'image_legend', PaletteManipulator::POSITION_AFTER)
    ->addField(['news_images', 'news_gallery_size'], 'news_gallery_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_news')
    ->applyToPalette('internal', 'tl_news')
    ->applyToPalette('article', 'tl_news')
    ->applyToPalette('external', 'tl_news');

// 3. Das Feld in der Listenansicht anzeigen (Label-Callback)
// Wir hängen uns an den bestehenden Label-Callback von Contao an
$GLOBALS['TL_DCA']['tl_news']['list']['label']['label_callback'] = [
    'Mstudio\ContaoSimpleNews\EventListener\NewsTeaserListener', 
    'addProcessedFlagToList'
];

// 4. onsubmit Callback für die automatische Teaser-Verarbeitung
$GLOBALS['TL_DCA']['tl_news']['config']['onsubmit_callback'][] = [
    'Mstudio\ContaoSimpleNews\EventListener\NewsTeaserListener',
    'onSubmmitCallback'
];

];