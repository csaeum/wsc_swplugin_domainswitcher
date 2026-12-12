# WSC | Domain Switcher

WSC | Domain Switcher

## Geo-Banner und HTTP-Cache

Shopware cacht Seiten und den ESI-Header für alle Besucher. Der Geo-Banner steckt deshalb nicht in der Seite:

- Die Seite enthält nur einen leeren, versteckten Platzhalter (`data-geo-banner`).
- Das Storefront-JavaScript fragt die nicht gecachte Route `/wsc/geo-banner` ab. Sie ermittelt das Land des Besuchers (Matomo, serverseitig, Token bleibt auf dem Server) und liefert den Banner oder `204`.
- Besucher-IP, Land und Matomo-Antwort stehen nie im HTML. Mit aktivem Debug-Modus werden sie nur ins Shopware-Log geschrieben (`var/log/`).
- Testen: Debug-Modus einschalten und `?wsc_geo_test=AT` an die URL hängen.

Umschalter und `hreflang` hängen nur von Seite und Verkaufskanal ab und bleiben deshalb im Cache.

## Lizenz

Copyright (C) 2026 Christian Säum – web-seo-consulting.eu

Dieses Projekt steht unter der GNU Affero General Public License, Version 3 oder
(nach deiner Wahl) einer späteren Version (`AGPL-3.0-or-later`). Der
vollständige Lizenztext steht in der Datei [`LICENSE`](LICENSE).

Du darfst die Software nutzen, weitergeben und – auch kommerziell – verkaufen.
Gibst du eine veränderte Fassung weiter, muss deren Quellcode ebenfalls unter
der `AGPL-3.0-or-later` verfügbar sein. Der Copyright-Hinweis und die Nennung
des ursprünglichen Autors dürfen nicht entfernt werden.
