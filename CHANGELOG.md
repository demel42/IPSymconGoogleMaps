# Versions-Historie

- 3.3 @ 29.12.2026 14:56
  - Neu: _GetDistanceMatrix_ kann die _Routes API_ verwenden (Einstellung _use_routes_api_, Vorgabe für neue Instanzen); die _Distance Matrix API_ lässt sich in neuen Google-Projekten nicht mehr aktivieren. Das Ergebnis bleibt im bisherigen Format, bestehende Instanzen bleiben bei der _Distance Matrix API_
  - Neu: Funktion _GetRouteMatrix_ liefert die Antwort der _Routes API_ unverändert
  - Neu: Routen in der dynamischen Karte über die _Routes API_ (`Route.computeRoutes()`), wenn _use_routes_api_ gesetzt ist; die Angaben in `directions` bleiben gleich
  - Änderung: Beispiele – _docs/GoogleMaps_GetDistanceMatrix.php_ mit Auswertung des Ergebnisses, _docs/GoogleMaps_GenerateDynamicMapDirections_WebHook.php_ mit `polyline_options` und berichtigten Werten
  - Fix: Beispiel _docs/GoogleMaps_GetDistanceMatrix.php_ (Tippfehler `strtotime`)
  - update submodule CommonStubs
    - `MigrateGetVersion()`/`MigrateSetVersion()`, Konstanten `OBJECTID_INVALID`, `OBJECTID_MIN`, `OBJECTID_MAX`

- 3.2 @ 27.12.2026 18:33
  - Neu: optionales Signatur-Geheimnis für statische Karten (_GenerateStaticMap_ signiert die URL); damit lassen sich in der Google Cloud Console unsignierte Anfragen sperren

- 3.1.1 @ 26.12.2026 16:28
  - interne Änderungen
    - Übersetzungsdateien: eindeutige Gliederungs-Marker (gültiges JSON)
  - update submodule CommonStubs
    - Zuordnung des WebHooks prüfbar, Listen im Formular (Referenzen, Ressourcenverbrauch) 5 bis 20 Zeilen hoch

- 3.1 @ 22.12.2026 15:20
  - Neu: optionaler zweiter API-Key für Server-Abfragen (_GetDistanceMatrix_), damit der Key der Karten auf Websites eingeschränkt werden kann
  - Neu: _Prüfe Konfiguration_ sendet die Connect-Adresse als Referrer
  - Änderung: API-Keys werden verdeckt angezeigt (_einblenden_)
  - Änderung: Konfigurationsformular – Modul-Informationen und Ressourcenverbrauch im Panel „Protokollierung und Debug“
  - Änderung: README – Hinweise zur Absicherung der API-Keys; Beispiel _docs/GoogleMaps_GenerateDynamicMap_HtmlBox.php_ schreibt die Karte direkt in die HTMLBox statt über einen WebHook
  - interne Änderungen
  - update submodule CommonStubs

- 3.0 @ 19.12.2026 14:17
  - Änderung: Umstellung auf die Basisklasse `IPSModuleStrict`
  - Änderung: Mindestversion Symcon 8.2
  - interne Änderungen
  - update submodule CommonStubs
    - Unterstützung von `IPSModuleStrict`

- 2.13 @ 18.12.2026 15:11
  - Änderung: Konfigurationsformular: Panel „Protokollierung und Debug“ (Geheimnisse im Debug), Modul-Informationen und Ressourcenverbrauch im Experten-Bereich, Version in der Kopfzeile
  - Änderung: Mindestversion Symcon 8.0
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen
    - Formular: Panel „Protokollierung und Debug“, Modul-Informationen als Dialog und auch im Debug
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 2.12.1 @ 02.12.2026 12:56
  - Neu: im Panel "Information" lassen sich Geheimnisse (z. B. der API-Key) für eine einstellbare Zeit (in Stunden) unmaskiert im Debug anzeigen; ein Neustart setzt das zurück
  - update submodule CommonStubs
    - MaskSecrets(): optional unmaskierte Ausgabe pro Instanz (SetUnmaskSecrets(), Schalter über GetInformationFormAction(true))
    - Eingabefeld der Dauer schmaler
    - README überarbeitet
    - UnegisterOAuth() → UnregisterOAuth()
    - Fix: UnregisterHook() entfernte den Hook nicht

- 2.12 @ 02.12.2026 11:35
  - Fix: HTTP-Fehler (außer 403 und 5xx), z. B. bei fehlerhaften Anfragen, führten zu einem PHP-Fehler
  - Fix: GenerateDynamicMap(): Infofenster ("info" eines Marker-Punktes) wurden nicht angezeigt
  - Fix: GetDistanceMatrix() liefert bei einem Fehler einen leeren String (bisher die Fehlerantwort bzw. false)
  - Fix: "Prüfe Konfiguration" meldete DistanceMatrix immer als "ok", nun wird der Status der Antwort ausgewertet (z. B. "REQUEST_DENIED")
  - Fix: GenerateStaticMap(): "skip_points" kleiner 1 führte zu einem Fehler; bei "restrict_points" wird ein Pfad mit zu langer Stil-Angabe übersprungen, statt alle folgenden Pfade zu verwerfen; Anzahl der Punkte im Debug korrigiert
  - Fix: GenerateDynamicMap(): Zeitangaben bei Routen werden korrekt maskiert; ungültiges HTML korrigiert
  - Änderung: ungültiges JSON in $jsonData führt zu einem leeren Ergebnis und einer Warnung im Log (bisher stillschweigend ignoriert)
  - Änderung: nach einem erfolgreichen Abruf wird ein vorheriger Fehlerstatus (z. B. "Zugriff verboten") zurückgesetzt
  - Änderung: der API-Key wird im Konfigurationsdialog verdeckt und im Debug nicht mehr angezeigt
  - Änderung: Versions-Historie aus README.md in CHANGELOG.md verschoben
  - Änderung: README korrigiert und ergänzt (GetDistanceMatrix, Mindestversion 6.2, Hinweis auf „Legacy“-APIs)
  - interne Änderungen
  - update submodule CommonStubs
    - GetArrayElem() liefert bei Nicht-Array den Default
    - GitHub-Action und Submodul .style entfernt
    - neu: GetOAuthState(), CheckOAuthState(), ClearOAuthState()
    - neu: MaskSecrets() zum Ausblenden von Geheimnissen (Token, Keys, Passwörter) in Debug-Ausgaben

- 2.11 @ 09.05.2026 11:36
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 2.10 @ 27.03.2026 09:51
  - Fix: Anpassung für IPS 9
  - interne Änderung
  - update submodule CommonStubs

- 2.9 @ 02.01.2025 14:28
  - interne Änderung
  - update submodule CommonStubs

- 2.8 @ 06.02.2024 09:46
  - Verbesserung: Angleichung interner Bibliotheken anlässlich IPS 7
  - update submodule CommonStubs

- 2.7 @ 03.11.2023
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - update submodule CommonStubs

- 2.6 @ 04.07.2023 14:44
  - Vorbereitung auf IPS 7 / PHP 8.2
  - update submodule CommonStubs
    - Absicherung bei Zugriff auf Objekte und Inhalte

- 2.5 @ 19.12.2022 12:09
  - update submodule CommonStubs

- 2.4.2 @ 19.10.2022 09:16
  - Fix: README
  - update submodule CommonStubs

- 2.4.1 @ 07.10.2022 13:59
  - update submodule CommonStubs
    Fix: Update-Prüfung wieder funktionsfähig

- 2.4 @ 07.09.2022 15:48
  - Fix: Statuscodes falsch nummeriert
  - update submodule CommonStubs

- 2.3 @ 06.07.2022 17:21
  - interne Funktionen sind nun private und ggfs nur noch via IPS_RequestAction() erreichbar
  - Fix: Angabe der Kompatibilität auf 6.2 korrigiert
  - Verbesserung: IPS-Status wird nur noch gesetzt, wenn er sich ändert
  - update submodule CommonStubs

- 2.2.3 @ 17.05.2022 15:38
  - update submodule CommonStubs
    Fix: Absicherung gegen fehlende Objekte

- 2.2.2 @ 10.05.2022 15:06
  - update submodule CommonStubs

- 2.2.1 @ 29.04.2022 18:22
  - Überlagerung von Translate und Aufteilung von locale.json in 3 translation.json (Modul, libs und CommonStubs)

- 2.2 @ 26.04.2022 15:52
  - Implememtierung einer Update-Logik
  - IPS-Version ist nun minimal 6.0
  - Übersetzung vervollständigt
  - diverse interne Änderungen

- 2.1 @ 16.04.2022 11:54
  - Namenskonflikt (trait CommonStubs)
  - Aktualisierung von submodule CommonStubs

- 2.0 @ 13.04.2022 10:47
  - GoogleMaps_GenerateStaticMap() ergänzt um 'restrict_points' und 'skip_points'
  - Anzeige der Referenzen der Instanz incl. Statusvariablen und Instanz-Timer
  - common.php -> libs/CommonStubs

- 1.18 @ 22.12.2020 16:21
  - PHP_CS_FIXER_IGNORE_ENV=1 in github/workflows/style.yml eingefügt
  - GetDistanceMatrix(): Fix wegen strict_types=1

- 1.17 @ 23.07.2020 15:34
  - LICENSE.md hinzugefügt
  - intere Funktionen sind nun "private"
  - define's durch statische Klassen-Variablen ersetzt
  - library.php in local.php umbenannt
  - lokale Funktionen aus common.php in locale.php verlagert

- 1.16 @ 08.04.2020 11:01
  - define's durch statische Klassen-Variablen ersetzt

- 1.15 @ 30.12.2019 10:56
  - Anpassungen an IPS 5.3
    - Formular-Elemente: 'label' in 'caption' geändert
  - Fix in CreateVarProfile()

- 1.14 @ 12.12.2019 11:45
  - GenerateDynamicMap() kann nun auch _DirectionServices_ (siehe `docs/GoogleMaps_GenerateDynamicMapDirections_WebHook.php`)

- 1.13 @ 10.12.2019 09:10
  - mit 'Prüfe Konfiguration' wird ggfs. der Modulstatus ('Zugriff verboten' etc) korrigiert

- 1.12 @ 26.10.2019 04:47
  - Fix wegen strict_types=1

- 1.11 @ 21.10.2019 10:21
  - Fix in GenerateDynamicMap(): Berücksichtigen der 'marker_options' pro 'marker_poit'
  - Anpassungen an IPS 5.2
    - IPS_SetVariableProfileValues(), IPS_SetVariableProfileDigits() nur bei INTEGER, FLOAT
    - Dokumentation-URL in module.json
  - Umstellung auf strict_types=1
  - Umstellung von StyleCI auf php-cs-fixer

- 1.10 @ 09.08.2019 14:32
  - Schreibfehler korrigiert

- 1.9 @ 25.04.2019 15:52
  - Schreibfehler korrigiert (Goole -> Google)

- 1.8 @ 05.04.2019 11:55
  - Fix zu 1.6

- 1.7 @ 29.03.2019 16:19
  - SetValue() abgesichert

- 1.6 @ 21.03.2019 17:04
  - Anpassungen IPS 5, Abspaltung von Branch _ips_4.4_
  - Korrektur: GetDistanceMatrix() liefert als einzige Funktion die Ergebnisse, nicht die URL zurück, daher klappte der Test-Button nicht mehr

- 1.5 @ 23.01.2019 18:18
  - curl_errno() abfragen

- 1.4 @ 04.11.2018 17:50
  - offizielle defines der Status-Codes verwendet sowie eigenen Status-Codes relativ zu _IS_EBASE_ angelegt

- 1.3 @ 28.10.2018 12:07
  - API _DistanceMatrix_ hinzugefügt
  - Korrektur von GenerateStaticMap() und GenerateEmbededMap(): Fehler bei der Formatierung von Longitude und Latitude

- 1.2 @ 08.10.2018 22:32
  - Korrektur des Zugriffs auf _Location_

- 1.1 @ 06.09.2018 18:48
  - Versionshistorie dazu
  - define's der Variablentypen
  - Schaltfläche mit Link zu README.md im Konfigurationsdialog
