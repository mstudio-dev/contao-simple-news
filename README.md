# Contao Simple News

Vereinfachte News-Verwaltung für **Contao 5.7 LTS & Contao 6.x** (`^5.6 || ^6.0`) mit automatischem Teaser-Kürzen, automatischem Teaserbild und integrierter Bildgalerie direkt im News-Datensatz.

## Features

- **Automatisches Teaser-Kürzen:** Lange Teaser (Standard: > 300 Zeichen) werden beim Speichern sauber gekürzt (`…`) und der vollständige Text automatisch als `text`-Inhaltselement angelegt – inklusive Rückmeldung im Backend.
- **Integrierte Bildgalerie mit Sortierung:** Bilder direkt in `tl_news` auswählen und per Drag & Drop sortieren (`news_images` + `news_images_order`).
- **Automatisches Teaserbild:** Ist noch kein Titelbild gesetzt, wird automatisch das erste Galerie-Bild als Teaserbild (`addImage` + `singleSRC`) übernommen.
- **Automatische Detail-Galerie:** Bei 2 oder mehr gewählten Bildern wird in der Detailansicht automatisch ein `gallery`-Inhaltselement angelegt bzw. bei Änderungen synchron gehalten.
- **Contao 5.7 & 6.x bereit:** Modernes Symfony-`AbstractBundle`, `#[AsCallback]`, Doctrine DBAL und `$dc->getCurrentRecord()` (ohne veraltete `activeRecord`- oder `label_callback`-Overrides).

## Installation

```bash
composer require mstudio-dev/contao-simple-news
php vendor/bin/contao-console contao:migrate
php vendor/bin/contao-console cache:clear
```

## Konfiguration (optional)

In `config/config.yaml`:

```yaml
mstudio_contao_simple_news:
  teaser_max_length: 300      # Zeichenlimit für automatisches Kürzen
  auto_teaser_image: true     # Erstes Galerie-Bild als Teaserbild setzen
  auto_gallery_element: true  # Galerie-Inhaltselement automatisch anlegen/aktualisieren
  gallery_per_row: 3          # Spaltenanzahl der erzeugten Galerie
  gallery_fullsize: true      # Großansicht/Lightbox aktivieren
```

## Lizenz

MIT – © Markus Schnagl, [mstudio.de](https://mstudio.de)
