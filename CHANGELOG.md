# Versions-Historie

- 3.0.3 @ 01.01.2027 13:36
  - update submodule CommonStubs
    - Konstanten `OBJECTID_INVALID`/`OBJECTID_MIN`/`OBJECTID_MAX`, Stand der Umstellung in `Migrate()`
    - Übersetzung: Schaltfläche „Update abschließen“
    - nur noch IPSModuleStrict
    - Fix: Maskierung in Debug-Ausgaben

- 3.0.2 @ 26.12.2026 15:49
  - Änderung: Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_ im Panel „Protokollierung und Debug“ statt im Experten-Bereich
  - interne Änderungen
    - `curl_close()` entfernt (ohne Wirkung seit PHP 8.0)
    - Antwort-Header über `http_get_last_response_headers()` mit Weiche über die PHP-Version
    - Übersetzungsdateien: eindeutige Gliederungs-Marker (gültiges JSON)
  - update submodule CommonStubs
    - Zuordnung des WebHooks prüfbar, Listen im Formular (Referenzen, Ressourcenverbrauch) 5 bis 20 Zeilen hoch

- 3.0.1 @ 22.12.2026 11:15
  - Fix: ein Aufruf der OAuth-Rückmeldung ohne oder mit ungültigem Code verwirft eine bestehende Anmeldung nicht mehr
  - update submodule CommonStubs

- 3.0 @ 20.12.2026 13:33
  - Änderung: Umstellung auf die Basisklasse `IPSModuleStrict`
    - die Statusvariablen sind schreibgeschützt, `SetValue()` aus eigenen Skripten ist nicht mehr möglich
    - OAuth werden direkt bei Symcon registriert; die bisherigen Einträge in der OAuth-Control werden automatisch entfernt
  - Änderung: Mindestversion Symcon 8.2
  - interne Änderungen
  - update submodule CommonStubs
    - Unterstützung von `IPSModuleStrict`

- 2.15 @ 18.12.2026 11:22
  - Neu: optional Darstellungen statt Variablenprofilen (ab Symcon 9.0; Voreinstellung bei neuen Instanzen); bei Darstellungen werden keine Variablenprofile mehr angelegt, nicht mehr benutzte lassen sich im Experten-Bereich löschen
  - Änderung: Konfigurationsformular: Panel „Protokollierung und Debug“ (Geheimnisse im Debug anzeigen), Modul-Informationen und Ressourcenverbrauch im Experten-Bereich, Version in der Kopfzeile
  - Änderung: Variablenprofile werden erst beim Übernehmen der Konfiguration angelegt
  - Änderung: Mindestversion Symcon 8.0
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen
    - Formular: Panel „Protokollierung und Debug“, Modul-Informationen als Dialog und auch im Debug
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 2.14 @ 07.12.2026 12:32
  - Änderung: Token und OAuth-Code werden im Debug maskiert; im Panel „Information“ lassen sie sich für eine begrenzte Zeit einblenden
  - Fix: keine Token-Daten mehr in einer Log-Meldung bei fehlerhafter Antwort des OAuth-Servers
  - update submodule CommonStubs
    - MaskSecrets(), optional unmaskierte Ausgabe im Panel „Information“
    - GetOAuthState(), CheckOAuthState(), ClearOAuthState(), UnregisterOAuth()
    - Fix UnregisterHook()

- 2.13.2 @ 29.11.2026 17:31
  - Fix: SMS senden und Umleitung setzen lieferten seit 2.13 immer einen Fehler (Antwort ohne Inhalt, HTTP 204)
  - Fix: ein vorübergehender Fehler beim Erneuern des Tokens führte zu „nicht angemeldet“ und stoppte die automatische Aktualisierung
  - Fix: fehlerhafter Endpunkt in _GetForwardings()_
  - Fix: _toE164()_ verursachte bei ungültiger Rufnummer einen Fehler (TypeError); die Funktion ist jetzt intern (kein _Sipgate_toE164()_ mehr)
  - Änderung: Umleitungen (_GetForwardings()_, _SetForwarding()_, Anzeige) gibt es in der Sipgate-API nur für Classic; bei Neo liefern die Funktionen _false_ bzw. einen Hinweis
  - Fix: _InitiateCall()_ und _SetForwarding()_ lieferten auch bei Erfolg _false_ (Antwort HTTP 200 statt 204)
  - Fix: _GetForwardings()_ setzte die Instanz auch bei einem Fehler auf „aktiv“
  - Fix: SMS mit Umlauten konnte beim Kürzen auf 160 Zeichen einen Fehler (TypeError) auslösen
  - Fix: nach der Anmeldung bei Sipgate wurde die automatische Aktualisierung nicht gestartet; Fehler (TypeError) bei fehlgeschlagener Anmeldung
  - Fix: „aktuelle Anrufe anzeigen“ gab Stumm/Aufzeichnung/Warten falsch aus
  - Fix: „Zugangsdaten überprüfen“ verlor die Kopfzeile, wenn eine Firma eingetragen ist
  - Änderung: „keine Daten“ gilt jetzt als vorübergehender Fehler, die Abfrage wird beim nächsten Durchlauf wiederholt
  - Fix: robustere Auswertung der API-Antworten (fehlende Felder führen nicht mehr zu Warnungen oder Abbrüchen)
  - interne Änderungen
    - GitHub-Action (Style-Check) entfernt
  - Versions-Historie aus README.md nach CHANGELOG.md verschoben
  - README korrigiert (Eigenschaften inkl. API-Version, Variablenprofil, Mindestversion 6.2)
  - update submodule CommonStubs
    - Fix: _GetArrayElem()_ liefert den Default, wenn die Daten kein Array sind
    - GitHub-Action und Submodul .style entfernt

- 2.13.1 @ 19.11.2026 15:07
  - Neu: Funktion "Token löschen" sowie fehlertolerantere Handhabung der Token

- 2.13 @ 12.11.2026 14:34
  - Neu: Option zur Umstellung auf die NEO-API

- 2.12 @ 11.05.2026 15:02
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 2.11 @ 29.03.2026 15:00
  - Fix: Anpassung für IPS 9
  - interne Änderung
  - update submodule CommonStubs

- 2.10 @ 18.01.2025 09:17
  - Neu: Anruf einleiten via _InitiateCall()_ (Dank an @thomas für die Implementierung)

- 2.9 @ 02.01.2025 14:28
  - interne Änderung
  - update submodule CommonStubs

- 2.8 @ 29.01.2024 10:46
  - Änderung: Medien-Objekte haben zur eindeutigen Identifizierung jetzt ebenfalls ein Ident
  - Neu: Schalter, um Daten zu API-Aufrufen zu sammeln
    Die API-Aufruf-Daten stehen nun in einem Medienobjekt zur Verfügung
  - update submodule CommonStubs

- 2.7 @ 03.11.2023 11:06
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - update submodule CommonStubs

- 2.6 @ 04.07.2023 14:44
  - Vorbereitung auf IPS 7 / PHP 8.2
  - update submodule CommonStubs
    - Absicherung bei Zugriff auf Objekte und Inhalte

- 2.5.1  @ 07.10.2022 13:59
  - update submodule CommonStubs
    Fix: Update-Prüfung wieder funktionsfähig

- 2.5 @ 05.07.2022 15:47
  - Verbesserung: IPS-Status wird nur noch gesetzt, wenn er sich ändert
  - update submodule CommonStubs
    Fix: RegisterOAuth()

- 2.4.1 @ 22.06.2022 10:33
  - Fix: Angabe der Kompatibilität auf 6.2 korrigiert

- 2.4 @ 29.05.2022 15:31
  - update submodule CommonStubs
    Fix: Ausgabe des nächsten Timer-Zeitpunkts
  - einige Funktionen (GetFormElements, GetFormActions) waren fehlerhafterweise "protected" und nicht "private"
  - interne Funktionen sind nun entweder private oder nur noch via IPS_RequestAction() erreichbar

- 2.3.4 @ 17.05.2022 15:38
  - update submodule CommonStubs
    Fix: Absicherung gegen fehlende Objekte

- 2.3.3 @ 10.05.2022 15:06
  - update submodule CommonStubs

- 2.3.2 @ 29.04.2022 12:31
  - Überlagerung von Translate und Aufteilung von locale.json in 3 translation.json (Modul, libs und CommonStubs)

- 2.3.1 @ 26.04.2022 12:20
  - Korrektur: self::$IS_DEACTIVATED wieder IS_INACTIVE
  - IPS-Version ist nun minimal 6.0

- 2.3 @ 25.04.2022 15:36
  - Übersetzung vervollständigt
  - Implememtierung einer Update-Logik
  - diverse interne Änderungen

- 2.2.1 @ 13.04.2022 15:31
  - potentieller Namenskonflikt behoben (trait CommonStubs)
  - Aktualisierung von submodule CommonStubs

- 2.2 @ 25.03.2022 18:31
  - automatische Abfrage des Kontostands aktviert
  - libs/common.php -> submodule CommonStubs
  - Anzeige der Referenzen der Instanz

- 2.1 @ 10.02.2022 17:45
  - Aktion "SMS senden" hinzugefügt

- 2.0 @ 01.02.2022 10:58
  - Umstellung auf Anmeldung per OAuth

- 1.5 @ 18.12.2020 14:57
  - PHP_CS_FIXER_IGNORE_ENV=1 in github/workflows/style.yml eingefügt
  - LICENSE.md hinzugefügt

- 1.4 @ 30.12.2019 10:56
  - Anpassungen an IPS 5.3
    - Formular-Elemente: 'label' in 'caption' geändert

- 1.3 @ 10.10.2019 17:27
  - Anpassungen an IPS 5.2
    - IPS_SetVariableProfileValues(), IPS_SetVariableProfileDigits() nur bei INTEGER, FLOAT
    - Dokumentation-URL in module.json
  - Umstellung auf strict_types=1
  - Umstellung von StyleCI auf php-cs-fixer 

- 1.2 @ 28.04.2019 14:24
  - Dokumentation überarbeitet

- 1.1 @ 29.03.2019 16:19
  - SetValue() abgesichert

- 1.0 @ 20.03.2019 14:56
  - Anpassungen IPS 5, Abspaltung von Branch _ips_4.4_
