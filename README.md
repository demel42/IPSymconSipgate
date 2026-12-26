# IPSymconSipgate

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

Dieses Modul benutzt die Sipgate-API V2 und stellt Funktionen für die folgende Punkte zur Verfügung:
 - Kontostand
 - Anrufhistorie abrufen
 - SMS verschicken<br>
Hierzu muss im sipgate die Funktion _SMS versenden_ aktivert werden. Die Funktion an sich ist (zur Zeit) kostenlos, es wird pro SMS bezahlt.<br>
Besonderheit: wird die SMS an ein Festnetzanschluss geschickt, ruft Sipgate diese Nummer an und liest den Text vor.
 - Status der Umleitung abrufen und einstellen (nur mit API-Version _Classic_, die Sipgate-API bietet für _Neo_ keine Umleitungen an)

## 2. Voraussetzungen

 - Symcon ab Version 8.2
 - Sipgate Basic-Account, ggfs Freischaltung bestimmter Funktionen

Hinweis: Die Statusvariablen werden ausschließlich vom Modul beschrieben; ein `SetValue()` aus eigenen Skripten auf diese Variablen ist nicht möglich (ab Version 3.0).

## 3. Installation

### a. Laden des Moduls

Die Webconsole von IP-Symcon mit _http://\<IP-Symcon IP\>:3777/console/_ öffnen.

Den **Modulstore** öffnen und im Suchfeld nun `Sipgate-Client` eingeben, das Modul auswählen und auf _Installieren_ auswählen.
Alternativ kann das Modul auch über **ModulControl** (im Objektbaum innerhalb _Kern Instanzen_ die Instanz _Modules_) installiert werden,
als URL muss `https://github.com/demel42/IPSymconSipgate` angegeben werden.

### b. Einrichtung in IPS

In IP-Symcon nun unterhalb des Wurzelverzeichnisses die Funktion _Instanz hinzufügen_ auswählen, als Gerät _Sipgate Basic_ auswählen.

In dem Konfigurationsdialog siehe **Anmeldung bei Sipgate**.

## 4. Funktionsreferenz

### zentrale Funktion

`boolean Sipgate_InitiateCall(integer $InstanzID, string Telno)`<br>
Leitet einen Anruf an die angegebene Nummer ein.

`boolean Sipgate_SendSMS(integer $InstanzID, string Telno, string Message)`<br>
Sendet eine SMS an die angegebene Nummer. Die Länge der SMS wird ggfs auf 160 Zeichen verkürzt.
Der Rückgabewert ist __*true*__, wenn die SMS an Sipgate abgesendet werden konnte, eine Information, ob die SMS den Empfänger erreicht hat, gibt es (leider) nicht.

`string Sipgate_GetHistory(integer $InstanzID)`<br>
liefert einen String mit einer kodierte JSON-Struktur zurück mit den Daten der Anruf-Historie.<br>
Beispiel siehe Funktion _TestHistory()_ in _modul.php_.

`string Sipgate_GetCallList(integer $InstanzID)`<br>
liefert einen String mit einer kodierte JSON-Struktur zurück mit der Gesprächsliste.<br>
Beispiel siehe Funktion _ShowCallList()_ in _modul.php_.

`string Sipgate_GetForwardings(integer $InstanzID, string $deviceId)`<br>
liefert einen String mit einer kodierte JSON-Struktur mit den aktuellen Umleitungen des angegebenen Telefons.<br>
Beispiel siehe Funktion _ShowForwardings()_ in _modul.php_.<br>
Nur mit API-Version _Classic_; bei _Neo_ wird _false_ zurückgegeben.

`boolean Sipgate_SetForwarding(integer $InstanzID, string $destination, int $timeout, bool $active, string $deviceId)`<br>
setzt/löscht die Umleitung des angegebenen Telefons.
Beispiel siehe Funktion _TestForwarding()_ in _modul.php_.<br>
Nur mit API-Version _Classic_; bei _Neo_ wird _false_ zurückgegeben.

## 5. Konfiguration:

### Variablen

| Eigenschaft            | Typ     | Standardwert | Beschreibung |
| :--------------------- | :------ | :----------- | :----------- |
| Instanz deaktivieren   | boolean | false        | Instanz temporär deaktivieren |
| API-Version            | integer | 0            | _Classic_ (0) oder _Neo_ (1), je nach Sipgate-Konto; Umleitungen gibt es nur bei _Classic_ |
| Aktualisierungsintervall | integer | 24         | Aktualisierungsintervall, Angabe in Stunden |
| use_presentation       | boolean | _[1]_        | Darstellungen statt Variablenprofilen verwenden (ab Symcon 9.0) _[1]_ |

_[1]_: Darstellungen statt Variablenprofilen<br>
Die Variable _Guthaben_ erhält statt des Variablenprofils `Sipgate.Currency` eine Darstellung (_Wertanzeige_ mit Suffix ` €`, zwei Nachkommastellen, Symbol; negative Werte in roter Schrift).
Bei Darstellungen legt das Modul keine Variablenprofile an; vorhandene bleiben erhalten und lassen sich im Experten-Bereich mit „Nicht mehr benutzte Variablenprofile löschen“ entfernen (nur Profile, die keine Variable mehr verwendet; Verwendung z. B. in Skripten wird nicht geprüft).
Voreinstellung: bei einer neu angelegten Instanz Darstellungen, bei bestehenden Instanzen weiterhin Variablenprofile. Eine eigene Darstellung bzw. ein eigenes Profil an einer Variable hat Vorrang. Unter Symcon < 9.0 ist die Einstellung nicht sichtbar.

### Schaltflächen

| Bezeichnung             | Beschreibung |
| :---------------------- | :----------- |
| Aktualisiere Daten      | führt eine sofortige Aktualisierung durch |
| Zugangsdaten überprüfen | Testet die Zugangsdaten und gibt Account-Details aus |
| bei Sipgate anmelden    | Anmeldung bei Sipgate (OAuth) |
| Experten-Bereich        | Token löschen, Variablenprofile (erneut einrichten bzw. nicht mehr benutzte löschen) |
| Modul-Informationen, Ressourcenverbrauch | Panel _Protokollierung und Debug_ |

Token und OAuth-Code erscheinen im Debug normalerweise maskiert (`***`). Im Panel „Protokollierung und Debug“ lassen sie sich für eine einstellbare Zeit im Klartext anzeigen.

### Variablenprofile

Es werden folgende Variablenprofile angelegt:

* Float<br>
Sipgate.Currency

## 6. Anhang

GUIDs
- Modul: `{A110B4EA-FE52-4351-8922-B2B751179BAD}`
- Instanzen:
  - Sipgate: `{D8C71279-8E04-4466-8996-04B6B6CF2B1D}`

API-Dokumentation: https://api.sipgate.com/v2/doc bzw. https://developer.sipgate.io/rest-api/api-reference/

## 7. Versions-Historie

Siehe [CHANGELOG.md](CHANGELOG.md).
