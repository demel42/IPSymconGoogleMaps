# IPSymconGoogleMaps

[![IPS-Version](https://img.shields.io/badge/Symcon_Version-8.2+-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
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

 - Symcon ab Version 8.2<br>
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

### Entfernung und Reisedauer-Berechnung (Routes API bzw. Distance Matrix API)

`GoogleMaps_GetDistanceMatrix(integer $InstanzID, string $jsonData)`

Im Gegensatz zu den anderen Funktionen wird nicht eine URL bzw. HTML, sondern das Ergebnis der Abfrage (JSON) zurückgeliefert; bei einem Fehler ein leerer String.

Die Abfrage läuft je nach Einstellung _use_routes_api_ über die _Routes API_ (Vorgabe für neue Instanzen) oder die _Distance Matrix API_ (bisheriger Weg, bestehende Instanzen bleiben nach dem Update dabei). Das Ergebnis hat in beiden Fällen das Format der _Distance Matrix API_ (`rows` → `elements` mit `distance`, `duration`, ggfs. `duration_in_traffic`, und `status`), vorhandene Scripte laufen also weiter. Unterschiede bei der _Routes API_:
- `origin_addresses`/`destination_addresses` enthalten die Angaben der Anfrage, nicht die von Google aufgelöste Adresse,
- `arrival_time` gibt es nur bei `mode` = `transit`, eine `departure_time` in der Vergangenheit nur bei `transit`,
- `mode` = `flying` gibt es nicht (es wird `driving` verwendet).

Die verkehrsabhängige Reisedauer (`departure_time` bei `driving`) rechnet Google höher ab als die einfache Abfrage.

`GoogleMaps_GetRouteMatrix(integer $InstanzID, string $jsonData)`

Angaben wie bei _GetDistanceMatrix_, die Abfrage läuft immer über die _Routes API_; geliefert wird deren Antwort unverändert (JSON-Liste der Elemente mit `originIndex`, `destinationIndex`, `condition`, `distanceMeters`, `duration`, `staticDuration`, `localizedValues`).

API-Dokumentation: https://developers.google.com/maps/documentation/routes/compute_route_matrix, https://developers.google.com/maps/documentation/distance-matrix/intro<br>
Beispiel: [docs/GoogleMaps_GetDistanceMatrix.php](docs/GoogleMaps_GetDistanceMatrix.php)

## 5. Konfiguration

### Variablen

| Eigenschaft               | Typ      | Standardwert | Beschreibung |
| :-----------------------: | :-----:  | :----------: | :------------------------------------------------------------------: |
| api_key                   | string   |              | API-Key von GoogleMaps; wird im Browser verwendet (dynamische, statische und eingebettete Karte), verdeckt angezeigt, lesbar mit _einblenden_ |
| api_key_server            | string   |              | optionaler zweiter API-Key für Abfragen, die der Server selbst macht (_GetDistanceMatrix_); leer: es wird _api_key_ verwendet |
| use_routes_api            | boolean  | true         | _Routes API_ verwenden: für _GetDistanceMatrix_ statt der _Distance Matrix API_, für Routen in der dynamischen Karte (`directions`) statt der _Directions API_; bestehende Instanzen behalten nach dem Update `false` |
| signing_secret            | string   |              | optionales Signatur-Geheimnis (_URL signing secret_) der Maps Static API; ist es angegeben, signiert _GenerateStaticMap_ die URL (`&signature=…`); verdeckt angezeigt |

Bei ungültigen Daten (_$jsonData_ ist kein gültiges JSON) liefern alle Funktionen einen leeren String und schreiben eine Warnung ins Log.

Zur Unterstützung der Konfiguration gibt es die Schaltfläche _Prüfe Konfiguration_, die versucht, einen entsprechenden HTTP-Call zu machen und so den API-Key und die Berechtigungen zu testen (StaticMap und EmbededMap mit der Connect-Adresse als Referrer, damit ein auf Websites eingeschränkter Key passt). Für __GoogleMaps_GenerateDynamicMap__ gibt es leider keine einfache Möglichkeit.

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

Hinweis: Google führt die _DistanceMatrix API_ und die _Directions API_ (wird von der dynamischen Karte für Routen genutzt) inzwischen als „Legacy“; in neuen Projekten lassen sie sich nicht mehr aktivieren. _GetDistanceMatrix_ und die Routen der dynamischen Karte können daher die _Routes API_ verwenden (_use_routes_api_); dafür muss die _Routes API_ bei beiden Keys freigegeben sein.

Routen in der dynamischen Karte über die _Routes API_: die Angaben in `directions` bleiben gleich (sie werden umgesetzt). Die Route wird als Linie gezeichnet, Start, Zwischenziele und Ziel als Markierungen A, B, …; Alternativen (`provideRouteAlternatives`, nur ohne `waypoints`) erscheinen blasser. Die Linie lässt sich mit `polyline_options` in `directions` gestalten (wie bei `paths`). Eine `departureTime` in der Vergangenheit wird bei `driving` ignoriert (es gilt „jetzt“).

Achtung: diese Informationen stellen nur meine Meinung dar und natürlich übernehme ich keine Gewähr für die Richtigkeit!

Der API-Key kann hier https://developers.google.com/maps/documentation/javascript/get-api-key?hl=de erstellt werden.

Für die Karten muss man die benötigten API's (siehe unten) aktivieren und ggfs in dem Projekt unter API-Beschränkungen eintragen.

**Absicherung der API-Keys:** Der Key der Karten steht zwangsläufig im HTML, das der Browser lädt; wer ihn ausliest, könnte ihn auf fremde Kosten verwenden. Daher in der Google Cloud Console
- unter _API-Einschränkungen_ nur die benötigten APIs freigeben: für den Key der Karten _Maps JavaScript API_, _Maps Static API_, _Maps Embed API_ und – für Routen in der dynamischen Karte, die der Browser berechnet – _Routes API_ (bzw. _Directions API_, wenn _use_routes_api_ aus ist); für den Key der Server-Abfragen nur _Routes API_ (bzw. _Distance Matrix API_, wenn _use_routes_api_ aus ist),
- unter _Anwendungseinschränkungen_ den Key für die Karten auf _Websites_ einschränken, z. B. `https://<connect-id>.ipmagic.de/*` und die lokalen Adressen der Visualisierung (`http://<IP/Name>:3777/*`),
- für Abfragen, die Symcon selbst macht (_GetDistanceMatrix_), einen zweiten Key verwenden (_API-Key für Server-Abfragen_): diese Abfragen senden keinen Referrer und funktionieren daher nicht mit einem auf Websites eingeschränkten Key; bei fester IP-Adresse lässt er sich auf diese einschränken,
- unter _Kontingente_ Tageslimits setzen und ein Budget mit Benachrichtigung einrichten – das begrenzt den Schaden auch dann, wenn ein Key missbraucht wird. Das gilt besonders für die _Maps Static API_: Google lässt Anfragen ohne Referrer dort auch bei einem auf Websites eingeschränkten Key zu.
- für die _Maps Static API_ das Signatur-Geheimnis verwenden: in der Google Cloud Console unter _Google Maps Platform_ → _Schlüssel und Anmeldedaten_ oben die API _Maps Static API_ auswählen; im Abschnitt _URL-Signatur-Secret_ steht das _Aktuelle Secret_. Dieses im Modul als _Signatur-Geheimnis_ eintragen. Das Geheimnis bleibt auf dem Server, im Browser steht nur die fertige Signatur. Danach unter _Google Maps Platform_ → _Kontingente_ bei der _Maps Static API_ den Wert _Unsigned requests (if URL signing secret is defined) per day_ auf 0 setzen; Google lehnt unsignierte Anfragen dann mit _403 Forbidden_ ab, ein ausgelesener Key ist für statische Karten wertlos. Die Schaltfläche _Nutzung ohne Signatur zulassen_ bei dem Secret nicht verwenden: sie lässt unsignierte Anfragen wieder zu und deaktiviert das Secret nach 24 Stunden endgültig. Eine signierte URL lässt sich nicht verändern (z. B. andere Größe oder Position), sie gilt nur genau so, wie sie erzeugt wurde.

Eine Karte nicht über einen WebHook ausliefern, sondern das HTML direkt in eine HTMLBox-Variable schreiben (siehe _docs/GoogleMaps_GenerateDynamicMap_HtmlBox.php_): ein WebHook ist über die Connect-Adresse für jeden erreichbar, der die Adresse kennt.

![API-Library](docs/API-Library.png?raw=true "Bibliothek")
![API-Accesscontrol](docs/API-Accesscontrol.png?raw=true "Übersicht")
![API-Limitations](docs/API-Limitations.png?raw=true "Beschränkungen")

## 7. Versions-Historie

Siehe [CHANGELOG.md](CHANGELOG.md).
