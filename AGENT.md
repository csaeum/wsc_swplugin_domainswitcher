# WSC_SWPlugin_DomainSwitcher

## Projektbeschreibung
Shopware 6 Plugin für den Wechsel zwischen mehreren Storefronts (Länder/Sprachen).
Zeigt dem Kunden Flaggen oder Text-Links zur gleichen Seite in anderen Storefronts.
Unterstützt Konfiguration von Storefront-Gruppen und belieferten Ländern pro Storefront.

## Technologie-Stack
- Shopware: 6.7.8.2
- PHP: gemäß DDEV-Konfiguration
- Plugin-Namespace: WSC_SWPlugin_DomainSwitcher

## Verzeichnisse
- **Plugin-Quellcode (nur hier editieren):**
  ~/Entwicklungsumgebung/PHPStorm/SW-Plugins/WSC_SWPlugin_DomainSwitcher
- **DDEV Test-Shop (nur lesen/testen, NIEMALS direkt editieren):**
  ~/Entwicklungsumgebung/ddev/sw6-plugin
- **Deployment-Zielpfad im DDEV-Shop:**
  ~/Entwicklungsumgebung/ddev/sw6-plugin/custom/plugins/WSC_SWPlugin_DomainSwitcher
  Claude kopiert geänderte Dateien vom Plugin-Quellcode dorthin.
  Niemals direkt im DDEV-Shop editieren.

## DDEV-Befehle
Für ddev-Befehle immer zuerst in das DDEV-Verzeichnis wechseln:
cd ~/Entwicklungsumgebung/ddev/sw6-plugin

## Plugin-Struktur
Basis-Struktur wurde über bin/console generate:plugin nach Shopware Best Practice erstellt.
Nicht benötigte Verzeichnisse und Dateien aus der generierten Struktur dürfen gelöscht
werden, wenn sie für dieses Plugin nicht benötigt werden.

## Fachliche Anforderungen
1. **Storefront-Gruppen:** Im Admin-Konfigurationsmenü definierbar, welche Storefronts
   zusammengehören (z.B. .de, .at, .ch, .international).
2. **Seiten-Weiterleitung:** Klick auf Flagge/Text leitet auf dieselbe Seite im
   Ziel-Storefront weiter (Produkt, Impressum usw.).
3. **Belieferte Länder:** Werden aus der bestehenden Shopware-Storefront-Konfiguration
   (Sales Channel → Länder) ausgelesen. Keine separate Konfiguration im Plugin.
4. **Warenkorb-Hinweis:** Erweiterung am Warenkorb-Button zeigt alle anderen
   Storefronts mit ihren belieferten Ländern – als Hinweis für den Kunden
   (z.B. "Für Italien bestellen? Wechseln Sie zu unserem .at-Shop").
5. **Inaktive Storefronts:** Storefronts im Wartungsmodus oder inaktiv werden
   nicht angezeigt.
6. **Aktueller Storefront:** Der aktuelle Storefront wird im Hinweis nicht angezeigt,
   nur die anderen der Gruppe.
7. **Snippets:** Flaggen und Texte werden über Shopware-Snippets eingebunden.

## Verbotene Aktionen (projektspezifisch)
- NIEMALS Dateien direkt im DDEV-Shop bearbeiten
- NIEMALS Shopware-Migrationen ohne Bestätigung ausführen
- NIEMALS Plugin-Konfigurationsfelder umbenennen (bricht bestehende Konfigurationen)

## Die Grunderstellung ist abgeschlossen. Bitte immer auf meinen Prompt warten und nichts machen!