# Contao Simple News

Vereinfachte News-Verwaltung für Contao 5 mit automatischem Teaser-Kürzen und integrierter Bildgalerie.

## Installation

1. Per Composer hinzufügen:
   ```bash
   composer require mstudio-dev/contao-simple-news
   ```

2. Datenbank migrieren:
   ```bash
   php vendor/bin/contao-console contao:migrate
   ```

## Features

- **Automatisches Teaser-Kürzen**: Kürzt lange Teaser auf 300 Zeichen und speichert den Volltext
- **Integrierte Bildgalerie**: Mehrere Bilder direkt in tl_news
- **Erstes Bild im Teaser**: Automatische Anzeige im Teaser
- **Galerie in Detailansicht**: Alle Bilder als Galerie
- **Direkt in tl_news**: Keine zusätzlichen Tabellen