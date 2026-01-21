<?php

namespace Mstudio\ContaoSimpleNews\EventListener;

use Contao\DataContainer;
use Contao\ContentModel;
use Contao\StringUtil;
use Contao\System;

class NewsTeaserListener
{
    public function onSubmitNews(DataContainer $dc): void
    {
        if (!$dc->activeRecord) {
            return;
        }

        $teaser = $dc->activeRecord->teaser;
        $cleanTeaser = strip_tags($teaser);

        // Nur verarbeiten, wenn Teaser länger als 300 Zeichen ist
        if (mb_strlen($cleanTeaser) > 300) {
            // Wenn bereits verarbeitet, nicht nochmal verarbeiten
            if ($dc->activeRecord->teaser_processed) {
                return;
            }

            $shortTeaser = StringUtil::substrHtml($teaser, 300);

            // Vollständigen Text als Content-Element speichern
            $objContent = new ContentModel();
            $objContent->pid = $dc->activeRecord->id;
            $objContent->ptable = 'tl_news';
            $objContent->type = 'text';
            $objContent->text = $teaser;
            $objContent->tstamp = time();
            $objContent->sorting = 128;
            $objContent->save();

            // Teaser kürzen und Flag setzen
            $dc->createNewVersion = false;
            $connection = System::getContainer()->get('database_connection');
            $connection->update('tl_news', [
                'teaser' => $shortTeaser,
                'teaser_processed' => '1'
            ], ['id' => $dc->id]);
        } else {
            // Teaser ist kurz genug, Flag zurücksetzen
            if ($dc->activeRecord->teaser_processed) {
                $connection = System::getContainer()->get('database_connection');
                $connection->update('tl_news', [
                    'teaser_processed' => ''
                ], ['id' => $dc->id]);
            }
        }
    }
    public function addProcessedFlagToList(array $row, string $label): string
    {
        if ($row['teaser_processed']) {
            $label .= ' <span style="color:#1eb27e; font-weight:bold; padding-left:10px;">[Teaser gekürzt ✓]</span>';
        }

        return $label;
    }
}