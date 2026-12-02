# IPSymconGoogleMaps

[![IPS-Version](https://img.shields.io/badge/Symcon_Version-6.2+-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
![Code](https://img.shields.io/badge/Code-PHP-blue.svg)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)

## Dokumentation

**Inhaltsverzeichnis**

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Installation](#3-installation)
4. [Funktionsreferenz](#4-funktionsreferenz)
5. [Konfiguration](#5-konfiguration)
6. [Anhang](#6-anhang)
7. [Versions-Historie](#7-versions-historie)

## 1. Funktionsumfang

Erstellen von dynamischen, statischen und eingebetteten Karten von GoogleMaps.

a) dynamische Karten
bei diesen Karten sind alle bekannten Mechanismen (zoomen, verschieben) vorhanden sowie auch Routenplanung und Verkehrslage (noch in Arbeit)
Diese API setzt im Aufruf JavaScript voraus; nach meinen bisherigen Tests ist die Einbindung im IPS nur über den Umweg über ein WebHook oder eine HTML-Seite im User-Verzeichnis möglich

b) statische Karten
diese Art der Karte ist ein Image, in dem Markierungen und Pfade eingezeichnet sind.
Die typische Interaktion (z.B. zoomen, verschieben) ist nicht möglich. Die üblichen Sichten (Karte, Satellit ...) werden unterstützt, nicht aber Routenplanung, Verkehrslage etc.

Der Abruf erfolgt komplett über eine normale (wenn auch komplexe) URL, die Einbindung im IPS kann ganz normal über eine HTML-Box erfolgen.

c) eingebettete Karten
das sind Karten mit Sonderfunktion, zur Zeit wird nur __directions__ (Wegekarte) unterstützt

## 2. Voraussetzungen

 - IP-Symcon ab Version 6.2<br>
   Version 4.4 mit Branch _ips_4.4_ (nur noch Fehlerkorrekturen)
 - API von GoogleMaps (siehe [Anhang/GoogleMaps](#6-anhang))

## 3. Installation

### a. Laden des Moduls

Die Konsole von IP-Symcon öffnen. Im Objektbaum unter Kerninstanzen die Instanz _Modules_ durch einen doppelten Mausklick öffnen.

In der _Modules_ Instanz rechts oben auf den Button _Hinzufügen_ drücken.

In dem sich öffnenden Fenster folgende URL hinzufügen:

`https://github.com/demel42/IPSymconGoogleMaps.git`

und mit _OK_ bestätigen.

Anschließend erscheint ein Eintrag für das Modul in der Liste der Instanz _Modules_

### b. Einrichtung in IPS

In IP-Symcon nun _Instanz hinzufügen_ (_CTRL+1_) auswählen unter der Kategorie, unter der man die Instanz hinzufügen will, und Hersteller _(sonstiges)_ und als Gerät _GoogleMaps_ auswählen.

In dem Konfigurationsdialog den API-Key von GoogleMaps eintragen.

## 4. Funktionsreferenz

Alle Konfigurationen werden als json-encoded-String übergeben. Dabei werden, soweit möglich, die originalen Bezeichnungen als Element-Name verwendet. In der Javascript-API werden die entsprechenden Strukturen 1:1 weitergegeben, damit sind die in der Dokumentation beschriebenen Einstellungen möglich.
In den Beispielen sind die Strukturen soweit möglich erklärt, Details sind in den unten angegeben API-Dokumenten zu finden.

### dynamische Karte (Maps JavaScript API)

`GoogleMaps_GenerateDynamicMap(integer $InstanzID, string $jsonData)`

API-Dokumentation: https://developers.google.com/maps/documentation/javascript/tutorial,
https://developers.google.com/maps/documentation/javascript/reference/3/
<br>
Beispiel:
[docs/GoogleMaps_GenerateDynamicMap_HtmlBox.php](docs/GoogleMaps_GenerateDynamicMap_HtmlBox.php)
sowie
[docs/GoogleMaps_GenerateDynamicMap_WebHook.php](docs/GoogleMaps_GenerateDynamicMap_WebHook.php)
bzw
[docs/GoogleMaps_GenerateDynamicMapDirections_WebHook.php](docs/GoogleMaps_GenerateDynamicMapDirections_WebHook.php)

### statische Karte (Maps Static API)

`GoogleMaps_GenerateStaticMap(integer $InstanzID, string $jsonData)`

API-Dokumentation: https://developers.google.com/maps/documentation/maps-static/intro<br>
Beispiel: [docs/GoogleMaps_GenerateStaticMap.php](docs/GoogleMaps_GenerateStaticMap.php)

Zusatz-Angaben:
- da die Größe der URL auf 8Kb limitiert ist und dieser Wert bei einer größeren Anzahl von Punkten schnell erreicht werden kann, gibt es Zusatz-Optionen, die in _$jsonData_ mit übergeben werden können
  - `restrict_points`<br>
    es werden nur so viele Punkte verwendet, dass das Limit nicht überschritten wird
  - `skip_points`<br>
    eine Angabe > 1 bedeutet, dass nur jeder x'te Punkt verwendet wird - also 3 bedeutet nur jeder 3. Punkt -. Da Googlemaps ja interpoliert, kann das Ergebnis durchaus zufriedenstellend sein

  Falls das Ergebnis nicht zufriedenstellend ist, ist die DynamicMap zu empfehlen, die ist hier nicht limitiert.

### eingebettete Karte (Maps Embed API)

`GoogleMaps_GenerateEmbededMap(integer $InstanzID, string $jsonData)`

API-Dokumentation: https://developers.google.com/maps/documentation/embed/guide<br>
Beispiel: [docs/GoogleMaps_GenerateEmbededMap.php](docs/GoogleMaps_GenerateEmbededMap.php)

### Entfernung und Reisedauer-Berechnung (DistanceMatrix API)

`GoogleMaps_GetDistanceMatrix(integer $InstanzID, string $jsonData)`

Im Gegensatz zu den anderen Funktionen wird nicht eine URL bzw. HTML, sondern das Ergebnis der Abfrage (JSON) zurückgeliefert; bei einem Fehler ein leerer String.

API-Dokumentation: https://developers.google.com/maps/documentation/distance-matrix/intro<br>
Beispiel: [docs/GoogleMaps_GetDistanceMatrix.php](docs/GoogleMaps_GetDistanceMatrix.php)

## 5. Konfiguration

### Variablen

| Eigenschaft               | Typ      | Standardwert | Beschreibung |
| :-----------------------: | :-----:  | :----------: | :------------------------------------------------------------------: |
| api_key                   | string   |              | API-Key von GoogleMaps |

Bei ungültigen Daten (_$jsonData_ ist kein gültiges JSON) liefern alle Funktionen einen leeren String und schreiben eine Warnung ins Log.

Zur Unterstützung der Konfiguration gibt es die Schaltfläche _Prüfe Konfiguration_, die versucht, einen entsprechenden HTTP-Call zu machen und so den API-Key und die Berechtigungen zu testen. Für __GoogleMaps_GenerateDynamicMap__ gibt es leider keine einfache Möglichkeit.

## 6. Anhang

GUIDs

- Modul: `{B15FD42A-E24E-481E-9472-3D99CFF0EE0B}`
- Instanzen:
  - GoogleMaps: `{2C639155-4F49-4B9C-BBA5-1C7E62F1CF54}`

Verweise:
- https://console.cloud.google.com/home/dashboard, https://console.cloud.google.com/apis/dashboard
- https://developers.google.com/maps/documentation

GoogleMaps

Grundsätzlich ist nach den letzten Änderungen laut Dokumentation von Google ein Zugriff auf Karten von GoogleMaps nur noch mit einem API-Key möglich.
Bei den statischen Maps scheint der Zugriff aber noch ohne API-Key zu funktionieren.
Dieser API-Key setzt eine Registrierung bei Google voraus und die Angabe eines Zahlungsmittels. Die Abrufe sind kostenpflichtig, es gibt aber ein monatliches Freikontingent; die aktuellen Bedingungen stehen in der Preisliste von Google.
siehe https://cloud.google.com/maps-platform/pricing/?hl=de

Hinweis: Google führt die _DistanceMatrix API_ und die _Directions API_ (wird von der dynamischen Karte für Routen genutzt) inzwischen als „Legacy“; in neuen Projekten lassen sie sich ggfs. nicht mehr aktivieren.

Achtung: diese Informationen stellen nur meine Meinung dar und natürlich übernehme ich keine Gewähr für die Richtigkeit!

Der API-Key kann hier https://developers.google.com/maps/documentation/javascript/get-api-key?hl=de erstellt werden.

Für die Karten muss man die benötigten API's (siehe unten) aktivieren und ggfs in dem Projekt unter API-Beschränkungen eintragen.

![API-Library](docs/API-Library.png?raw=true "Bibliothek")
![API-Accesscontrol](docs/API-Accesscontrol.png?raw=true "Übersicht")
![API-Limitations](docs/API-Limitations.png?raw=true "Beschränkungen")

## 7. Versions-Historie

Siehe [CHANGELOG.md](CHANGELOG.md).
