<?php

declare(strict_types=1);

namespace Mstudio\ContaoSimpleNews;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class MstudioContaoSimpleNewsBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->integerNode('teaser_max_length')
                    ->defaultValue(300)
                    ->min(50)
                    ->info('Zeichenlänge, ab der der Teaser automatisch gekürzt und als Volltext-Element angelegt wird.')
                ->end()
                ->booleanNode('auto_teaser_image')
                    ->defaultTrue()
                    ->info('Setzt das erste Galerie-Bild automatisch als Teaserbild, wenn noch keines gewählt ist.')
                ->end()
                ->booleanNode('auto_gallery_element')
                    ->defaultTrue()
                    ->info('Legt bei mehreren Galerie-Bildern automatisch ein Galerie-Inhaltselement im Beitrag an/aktualisiert es.')
                ->end()
                ->integerNode('gallery_per_row')
                    ->defaultValue(3)
                    ->min(1)
                    ->max(12)
                    ->info('Standard-Anzahl Bilder pro Reihe für die automatisch erzeugte Galerie.')
                ->end()
                ->booleanNode('gallery_fullsize')
                    ->defaultTrue()
                    ->info('Aktiviert Großansicht/Lightbox für die automatisch erzeugte Galerie.')
                ->end()
            ->end();
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('mstudio_contao_simple_news.teaser_max_length', $config['teaser_max_length'])
            ->set('mstudio_contao_simple_news.auto_teaser_image', $config['auto_teaser_image'])
            ->set('mstudio_contao_simple_news.auto_gallery_element', $config['auto_gallery_element'])
            ->set('mstudio_contao_simple_news.gallery_per_row', $config['gallery_per_row'])
            ->set('mstudio_contao_simple_news.gallery_fullsize', $config['gallery_fullsize']);

        $container->import('../config/services.yaml');
    }
}
