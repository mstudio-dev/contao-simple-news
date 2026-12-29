<?php

declare(strict_types=1);

namespace Mstudio\ContaoSimpleNews\EventListener;

use Contao\ContentModel;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Message;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;

/**
 * Vereinfacht die News-Pflege für Redaktionen beim Speichern eines Beitrags:
 *  1. Lange Teaser (> $teaserMaxLength Zeichen) werden gekürzt und als Volltext-Inhaltselement angelegt.
 *  2. Das erste gewählte Galerie-Bild wird automatisch als Teaserbild gesetzt (falls noch keines vorhanden).
 *  3. Bei ≥ 2 Galerie-Bildern wird automatisch ein Galerie-Inhaltselement angelegt bzw. aktualisiert.
 */
final class NewsTeaserListener
{
    public function __construct(
        private readonly Connection $connection,
        private readonly int $teaserMaxLength = 300,
        private readonly bool $autoTeaserImage = true,
        private readonly bool $autoGalleryElement = true,
        private readonly int $galleryPerRow = 3,
        private readonly bool $galleryFullsize = true,
    ) {
    }

    #[AsCallback(table: 'tl_news', target: 'config.onsubmit')]
    public function onSubmitNews(DataContainer $dc): void
    {
        $record = $dc->getCurrentRecord();
        if (null === $record || empty($record['id'])) {
            return;
        }

        $newsId = (int) $record['id'];

        $this->processTeaser($dc, $record, $newsId);
        $this->processGallery($record, $newsId);
    }

    /**
     * @param array<string, mixed> $record
     */
    private function processTeaser(DataContainer $dc, array $record, int $newsId): void
    {
        $teaser = (string) ($record['teaser'] ?? '');
        $processed = !empty($record['teaser_processed']);

        $plain = html_entity_decode(strip_tags($teaser), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim((string) preg_replace('/\s+/u', ' ', $plain));

        if (mb_strlen($plain) > $this->teaserMaxLength) {
            if ($processed) {
                return;
            }

            $shortTeaser = $this->shortenTeaserHtml($teaser, $this->teaserMaxLength);

            // Nur ein Text-Element anlegen, falls der Beitrag noch keinen Volltext hat
            $existingTextCount = (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM tl_content WHERE ptable = 'tl_news' AND pid = :pid AND type = 'text'",
                ['pid' => $newsId]
            );

            if (0 === $existingTextCount) {
                $content = new ContentModel();
                $content->pid = $newsId;
                $content->ptable = 'tl_news';
                $content->type = 'text';
                $content->text = $teaser;
                $content->tstamp = time();
                $content->sorting = 128;
                $content->save();
            }

            $dc->createNewVersion = false;
            $this->connection->update('tl_news', [
                'teaser' => $shortTeaser,
                'teaser_processed' => '1',
            ], ['id' => $newsId]);

            Message::addInfo(
                sprintf(
                    'Der Teaser war länger als %d Zeichen, wurde automatisch gekürzt und als vollständiger Beitragstext angelegt.',
                    $this->teaserMaxLength
                )
            );
        } elseif ($processed) {
            $this->connection->update('tl_news', [
                'teaser_processed' => '',
            ], ['id' => $newsId]);
        }
    }

    /**
     * @param array<string, mixed> $record
     */
    private function processGallery(array $record, int $newsId): void
    {
        $images = $this->resolveOrderedImages($record);
        if ([] === $images) {
            return;
        }

        // 1. Erstes Bild automatisch als Teaserbild setzen, wenn noch keines gewählt ist
        if ($this->autoTeaserImage && (empty($record['addImage']) || empty($record['singleSRC']))) {
            $this->connection->update('tl_news', [
                'addImage' => '1',
                'singleSRC' => $images[0],
            ], ['id' => $newsId]);
        }

        // 2. Bei mehreren Bildern automatisch ein Galerie-Element in der Detailansicht pflegen
        if (!$this->autoGalleryElement || count($images) < 2) {
            return;
        }

        $multiSrc = serialize($images);
        $gallerySize = (string) ($record['news_gallery_size'] ?? '');

        $existingGalleryId = $this->connection->fetchOne(
            "SELECT id FROM tl_content WHERE ptable = 'tl_news' AND pid = :pid AND type = 'gallery' ORDER BY sorting ASC LIMIT 1",
            ['pid' => $newsId]
        );

        if (false !== $existingGalleryId) {
            $this->connection->update('tl_content', [
                'multiSRC' => $multiSrc,
                'orderSRC' => $multiSrc,
                'size' => $gallerySize,
                'tstamp' => time(),
            ], ['id' => (int) $existingGalleryId]);

            return;
        }

        $maxSorting = (int) $this->connection->fetchOne(
            "SELECT COALESCE(MAX(sorting), 128) FROM tl_content WHERE ptable = 'tl_news' AND pid = :pid",
            ['pid' => $newsId]
        );

        $gallery = new ContentModel();
        $gallery->pid = $newsId;
        $gallery->ptable = 'tl_news';
        $gallery->type = 'gallery';
        $gallery->multiSRC = $multiSrc;
        $gallery->orderSRC = $multiSrc;
        $gallery->sortBy = 'custom';
        $gallery->size = $gallerySize;
        $gallery->perRow = $this->galleryPerRow;
        $gallery->fullsize = $this->galleryFullsize ? '1' : '';
        $gallery->tstamp = time();
        $gallery->sorting = $maxSorting + 128;
        $gallery->save();
    }

    /**
     * Gibt die gewählten Bild-UUIDs in der per Drag & Drop festgelegten Reihenfolge zurück.
     *
     * @param array<string, mixed> $record
     * @return list<string>
     */
    private function resolveOrderedImages(array $record): array
    {
        $rawImages = StringUtil::deserialize($record['news_images'] ?? null, true);
        if ([] === $rawImages) {
            return [];
        }

        $order = StringUtil::deserialize($record['news_images_order'] ?? null, true);
        if ([] === $order) {
            return array_values(array_filter($rawImages, static fn (mixed $v): bool => is_string($v) && '' !== $v));
        }

        $ordered = [];
        foreach ($order as $uuid) {
            if (is_string($uuid) && in_array($uuid, $rawImages, true)) {
                $ordered[] = $uuid;
            }
        }
        foreach ($rawImages as $uuid) {
            if (is_string($uuid) && '' !== $uuid && !in_array($uuid, $ordered, true)) {
                $ordered[] = $uuid;
            }
        }

        return $ordered;
    }

    private function shortenTeaserHtml(string $html, int $maxLength): string
    {
        $short = trim(StringUtil::substrHtml($html, $maxLength));
        if ('' === $short) {
            return $short;
        }

        // Auslassungspunkte sauber vor einem abschließenden </p> einfügen
        if (preg_match('/<\/p>\s*$/i', $short)) {
            return (string) preg_replace('/\s*<\/p>\s*$/i', ' …</p>', $short);
        }

        return $short . ' …';
    }
}
