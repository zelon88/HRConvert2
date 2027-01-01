<?php
// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRConvert2, Copyright on 8/17/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / APPLICATION INFORMATION ...
// / This application is designed to provide a web-interface for converting file formats
// / on a server for users of any web browser without authentication.
// /
// / FILE INFORMATION ...
// / v4.5.1.
// / This file contains language specific GUI related text for performing file conversions.
// /
// / HARDWARE REQUIREMENTS ...
// / See the application's README, where its requirements are kept & checked.
// /
// / DEPENDENCY REQUIREMENTS ...
// / The authoritative list of dependencies is Resources/Contract/depends.php & nothing else.
// / Run  php convertCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set a flag to tell that the UI has been displayed.
$LanguageStringsLoaded = TRUE;
// / The version of this language pack for compatibility checking.
// / Compatibility check takes place in convertCore.php, buildGui() function.
$LanguageVersion = 'v4.5.1';
$LanguageVersion = ltrim($LanguageVersion, 'vV');
// / Set the reading direction for text on the page.
$GUIDirection = 'ltr';
// / Set the side of the page to float elements to.
$GUIAlignment = 'left';
// / Which end of a dropdown the arrow sits at, as a percentage across the control.
// / This pack knows its own reading direction & is therefore the right place to decide.
// / A reader finishes at the left of a right to left line, so the arrow belongs there.
// / An arrow pinned to the right edge sits at the START of the box in this language &
// / reads as a stray icon rather than as the thing that opens the list.
$SelectArrowSide = ($GUIAlignment === 'right') ? '4%' : '96%';
// / Define an error message to display for if the core has not been loaded.
$CoreError = 'ERROR!!! HRConvert2-2, Diese Datei kann Ihre Anfrage nicht verarbeiten! Bitte senden Sie Ihre Datei stattdessen an convertCore.php!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'Konvertieren Sie alles!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
$FCPlural1 = '';
if ($FileCount === 0 or !is_numeric($FileCount)) $FCPlural1 = 'Sie haben 0 gültige Dateien auf '.$ApplicationName.' hochgeladen.';
if ($FileCount === 1) $FCPlural1 = 'Sie haben 1 gültige Datei auf '.$ApplicationName.' hochgeladen.'; 
if ($FileCount >= 2) $FCPlural1 = 'Sie haben '.$FileCount.' gültige Dateien auf '.$ApplicationName.' hochgeladen.';
$FCPlural2 = 'Ihre Dateien können jetzt mithilfe der folgenden Optionen konvertiert werden.';
if ($FileCount === 1) $FCPlural2 = 'Ihre Datei kann jetzt mithilfe der folgenden Optionen konvertiert werden.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'Dateien hier ablegen oder klicken, um sie hochzuladen.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'Sprache';
// / 'Color'
$GuiSelectorText2 = 'Farbe';
// / 'Interface'
$GuiSelectorText3 = 'Oberfläche';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'Optionen für Sprache, Farbe und Oberfläche anzeigen';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'Online-Dateikonverter, Extraktor, Kompressor';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> by <a href=\'https://github.com/zelon88\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = $ApplicationName.' basiert auf der Open-Source-Web-App HRConvert2 von <a href=\'https://github.com/zelon88\'>Zelon88</a>, die Dateien konvertiert, ohne Benutzer über das Internet zu verfolgen oder Ihr geistiges Eigentum zu verletzen.';
// / 'More Info ...'
$Gui1Text3 = 'Mehr Infos ...';
// / 'Less Info ...'
$Gui1Text4 = 'Weniger Infos ...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'Alle vom Benutzer bereitgestellten Daten werden automatisch gelöscht, sodass Sie sich keine Sorgen über den Verlust Ihrer persönlichen Daten oder Ihres Eigentums machen müssen, wenn Sie unsere Dienste nutzen.';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'Derzeit unterstützt '.$ApplicationName.' '.$SupportedFormatCount.' verschiedene Dateiformate, einschließlich Dokumente, Tabellenkalkulationen, Bilder, Medien, 3D-Modelle, CAD-Zeichnungen, Vektordateien, Archive, Disk-Images und mehr.';
// / 'View Supported Formats ...'
$Gui1Text7 = 'Unterstützte Formate anzeigen ...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'Unterstützte Formate ausblenden ...';
// / 'Supported Formats'
$Gui1Text9 = 'Unterstützte Formate';
// / 'Audio Formats'
$Gui1Text10 = 'Audio-Formate';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'Die Bitrate ist einstellbar.';
// / 'Video Formats'
$Gui1Text12 = 'Video-Formate';
// / 'Stream Formats'
$Gui1Text13 = 'Stream-Formate';
// / 'Document Formats'
$Gui1Text14 = 'Dokumenten-Formate';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'Tabellen-Formate';
// / 'Presentation Formats'
$Gui1Text16 = 'Präsentations-Formate';
// / 'Archive Formats'
$Gui1Text17 = 'Archiv-Formate';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'Kann zwischen ausgewählten Archivformaten und Disk-Image-Formaten konvertieren.';
// / 'Image Formats'
$Gui1Text19 = 'Bild-Formate';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'Kann Bilder von Dokumenten in Dokumentformate konvertieren.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'Unterstützt die Größenänderung und Drehung.';
// / '3D Model Formats'
$Gui1Text22 = 'Modell-Formate';
// / 'Drawing Formats'
$Gui1Text23 = 'Zeichnung-Formate';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'Kann Zeichnungsformate in Bildformate konvertieren.';
// / 'OCR Support'
$Gui1Text25 = 'Texterkennung (OCR)';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'Die Texterkennung (OCR) unterstützt die folgenden Eingabeformate ...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'Die Texterkennung (OCR) unterstützt die folgenden Ausgabeformate ...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'Wählen Sie Dateien aus, indem Sie sie anklicken, antippen oder in das unten stehende Feld ziehen.';
// / 'Continue ...'
$Gui1Text29 = 'Weiter ...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'Kann Stream-Formate in Videoformate konvertieren.';
// / 'Subtitle Formats'
$Gui1Text31 = 'Untertitel-Formate';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'OpenSCAD-Formate';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'Wandelt OpenSCAD-Quellcode in 3D-Modellformate um.';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'Dateiverweise in hochgeladenen Quelldateien werden entfernt, sofern der Server deren Auflösung nicht zulässt.';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'Alle hochgeladenen Dateien löschen und eine neue Sitzung starten?';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'Neu anfangen';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'Aktualisieren';
// / 'Data Formats'
$Gui1Text38 = 'Datenformate';
// / 'Email Formats'
$Gui1Text39 = 'E-Mail-Formate';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'Kann Bilder als Vektorzeichnungen nachzeichnen.';
// / 'Graph Formats'
$Gui1Text41 = 'Graphformate';
// / 'Vector Formats'
$Gui1Text42 = 'Vektorformate';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'Dateikonvertierungsoptionen';
// / 'Download'
$Gui2Text5 = 'Herunterladen';
// / 'Share'
$Gui2Text6 = 'Teilen';
// / 'Close Share Options'
$Gui2Text7 = 'Optionen zum Teilen schließen';
// / 'Virus Scan'
$Gui2Text8 = 'Virenscan';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'Virenscan-Optionen schließen';
// / 'Archive'
$Gui2Text10 = 'Archivieren';
// / 'Close Archive Options'
$Gui2Text11 = 'Archivoptionen schließen';
// / 'OCR'
$Gui2Text12 = 'Texterkennung (OCR)';
// / 'Close OCR Options'
$Gui2Text13 = 'Optionen der Texterkennung schließen';
// / 'Convert'
$Gui2Text14 = 'Konvertieren';
// / 'Close Convert Options'
$Gui2Text15 = 'Konvertierungsoptionen schließen';
// / 'Archive This File'
$Gui2Text16 = 'Diese Datei archivieren';
// / 'Specify Filename: '
$Gui2Text17 = 'Dateinamen angeben: ';
// / 'Format'
$Gui2Text18 = 'Format';
// / 'Share This File'
$Gui2Text23 = 'Diese Datei teilen';
// / 'Link Status: '
$Gui2Text24 = 'Link-Status: ';
// / 'Not Generated'
$Gui2Text25 = 'Noch nicht vorhanden';
// / 'Generated'
$Gui2Text26 = 'Erstellt';
// / 'Clipboard Status: '
$Gui2Text27 = 'Zwischenablagestatus: ';
// / 'Copied'
$Gui2Text28 = 'Kopiert';
// / 'File Link: '
$Gui2Text29 = 'Dateilink: ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = $FCPlural1;
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = $FCPlural2;
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'Link erstellen und in die Zwischenablage kopieren';
// / 'Generate Link'
$Gui2Text33 = 'Link erstellen';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'Diese Datei auf Viren prüfen';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'Datei mit ScanCore scannen';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'Datei mit ClamAV scannen';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'Datei mit ScanCore & ClamAV scannen';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'Text in dieser Datei erkennen (OCR)';
// / 'Method'
$Gui2Text39 = 'Methode';
// / 'Simple'
$Gui2Text40 = 'Einfach';
// / 'Advanced'
$Gui2Text41 = 'Erweitert';
// / 'Convert This Archive'
$Gui2Text42 = 'Dieses Archiv konvertieren';
// / 'Convert This Document'
$Gui2Text43 = 'Dieses Dokument konvertieren';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'Diese Tabelle konvertieren';
// / 'Convert This Audio'
$Gui2Text45 = 'Diese Audiodatei konvertieren';
// / 'Convert This Video'
$Gui2Text46 = 'Dieses Video konvertieren';
// / 'Convert This Stream'
$Gui2Text47 = 'Diesen Stream konvertieren';
// / 'Convert This 3D Model'
$Gui2Text48 = 'Dieses Modell konvertieren';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'Diese technische Zeichnung oder Vektordatei konvertieren';
// / 'Convert This Image'
$Gui2Text50 = 'Dieses Bild konvertieren';
// / 'Archive File'
$Gui2Text51 = 'Datei archivieren';
// / 'Convert Into Document'
$Gui2Text52 = 'In Dokument umwandeln';
// / 'Archive Files'
$Gui2Text53 = 'Dateien archivieren';
// / 'Convert Document'
$Gui2Text54 = 'Dokument konvertieren';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'Tabelle konvertieren';
// / 'Convert Presentation'
$Gui2Text56 = 'Präsentation konvertieren';
// / 'Convert Audio'
$Gui2Text57 = 'Audio konvertieren';
// / 'Convert Video'
$Gui2Text58 = 'Video konvertieren';
// / 'Convert Stream'
$Gui2Text59 = 'Stream konvertieren';
// / 'Convert Model'
$Gui2Text60 = 'Modell konvertieren';
// / 'Convert Drawing'
$Gui2Text61 = 'Zeichnung konvertieren';
// / 'Convert Image'
$Gui2Text62 = 'Bild konvertieren';
// / 'Width & Height'
$Gui2Text64 = 'Breite und Höhe: ';
// / 'Rotate: '
$Gui2Text65 = 'Drehen: ';
// / 'Bitrate: '
$Gui2Text66 = 'Bitrate: ';
// / 'Delete'
$Gui2Text67 = 'Löschen';
// / 'Close Delete Options'
$Gui2Text68 = 'Löschoptionen schließen';
// / 'Delete This File'
$Gui2Text69 = 'Diese Datei löschen';
// / 'Confirm Delete'
$Gui2Text70 = 'Löschen bestätigen';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'Diese Datei kann nicht konvertiert werden! Versuchen Sie, den Namen zu ändern.';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'Für diese Datei kann kein Virenscan durchgeführt werden!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'Dateilink in die Zwischenablage kopiert!';
// / 'Operation Failed!'
$Gui2Text74 = 'Vorgang fehlgeschlagen!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'Diese Untertitel konvertieren';
// / 'Convert Subtitles'
$Gui2Text76 = 'Untertitel konvertieren';
// / 'Convert This Presentation'
$Gui2Text77 = 'Diese Präsentation konvertieren';
// / 'Convert This XPS File'
$Gui2Text78 = 'XPS-Datei konvertieren';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'Dieses OpenSCAD-Modell rendern';
// / 'Render Model'
$Gui2Text80 = 'Modell rendern';
// / 'Convert This E-Book'
$Gui2Text81 = 'Dieses E-Book konvertieren';
// / 'Convert E-Book'
$Gui2Text82 = 'E-Book konvertieren';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'Quell-URL der Wiedergabeliste, nur nötig wenn die Liste relative Pfade verwendet';
// / 'Download A File From A URL'
$Gui2Text84 = 'Eine Datei von einer URL herunterladen';
// / 'Fetch'
$Gui2Text85 = 'Abrufen';
// / 'Identify'
$Gui2Text86 = 'Identifizieren';
// / 'Close Identify Options'
$Gui2Text87 = 'Identifizierungsoptionen schließen';
// / 'Identify This File'
$Gui2Text88 = 'Diese Datei identifizieren';
// / 'Size: '
$Gui2Text89 = 'Größe: ';
// / 'Modified: '
$Gui2Text90 = 'Geändert: ';
// / 'Type: '
$Gui2Text91 = 'Typ: ';
// / 'MIME Type: '
$Gui2Text92 = 'MIME-Typ: ';
// / 'Character Set: '
$Gui2Text93 = 'Zeichensatz: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'Endung passt zum Inhalt: ';
// / 'Details: '
$Gui2Text95 = 'Details: ';
// / 'Notes: '
$Gui2Text96 = 'Hinweise: ';
// / 'Save report as file'
$Gui2Text97 = 'Bericht als Datei speichern';
// / 'Yes'
$Gui2Text100 = 'Ja';
// / 'No'
$Gui2Text101 = 'Nein';
// / 'Unknown'
$Gui2Text102 = 'Unbekannt';
// / 'Cannot identify this file!'
$Gui2Text103 = 'Diese Datei kann nicht identifiziert werden!';
// / 'Sort By: '
$Gui2Text104 = 'Sortieren nach: ';
// / 'Name'
$Gui2Text105 = 'Name';
// / 'Size'
$Gui2Text106 = 'Größe';
// / 'Date'
$Gui2Text107 = 'Datum';
// / 'Type'
$Gui2Text108 = 'Typ';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'Auswählen';
// / 'Select All'
$Gui2Text110 = 'Alle auswählen';
// / 'Select None'
$Gui2Text111 = 'Keine auswählen';
// / 'Select By Type'
$Gui2Text112 = 'Nach Typ auswählen';
// / 'Selected: '
$Gui2Text113 = 'Ausgewählt: ';
// / 'Documents'
$Gui2Text114 = 'Dokumente';
// / 'Spreadsheets'
$Gui2Text115 = 'Tabellen';
// / 'Presentations'
$Gui2Text116 = 'Präsentationen';
// / 'Images'
$Gui2Text117 = 'Bilder';
// / 'Audio'
$Gui2Text118 = 'Audio';
// / 'Video'
$Gui2Text119 = 'Video';
// / 'Archives'
$Gui2Text120 = 'Archive';
// / 'E-Books'
$Gui2Text121 = 'E-Books';
// / '3D Models'
$Gui2Text122 = '3D-Modelle';
// / 'Drawings'
$Gui2Text123 = 'Zeichnungen';
// / 'Vector Images'
$Gui2Text124 = 'Vektorgrafiken';
// / 'Subtitles'
$Gui2Text125 = 'Untertitel';
// / 'OpenSCAD Files'
$Gui2Text126 = 'OpenSCAD-Dateien';
// / 'Streams'
$Gui2Text127 = 'Streams';
// / 'Workflows'
$Gui2Text128 = 'Workflows';
// / 'Selected Files'
$Gui2Text129 = 'Ausgewählte Dateien';
// / 'Select files in the list below.'
$Gui2Text130 = 'Wählen Sie Dateien in der Liste unten aus.';
// / 'Select By Name: '
$Gui2Text131 = 'Nach Name auswählen: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = 'Verwenden Sie * und ? als Platzhalter oder schreiben Sie einen regulären Ausdruck zwischen Schrägstrichen.';
// / 'Workflow'
$Gui2Text133 = 'Workflow';
// / 'Choose a workflow'
$Gui2Text134 = 'Workflow auswählen';
// / 'Run'
$Gui2Text135 = 'Ausführen';
// / 'Stop'
$Gui2Text136 = 'Stopp';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'Verwendbare ausgewählte Dateien: {fit} von {count}.';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'Schritt {step} von {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'Datei {done} von {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'Warte auf den Server.';
// / 'Starting.'
$Gui2Text141 = 'Wird gestartet.';
// / 'Finished.'
$Gui2Text142 = 'Fertig.';
// / 'Stopping.'
$Gui2Text143 = 'Wird angehalten.';
// / 'Stopped.'
$Gui2Text144 = 'Angehalten.';
// / 'Files made: '
$Gui2Text145 = 'Erstellte Dateien: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'Workflows sind auf diesem Server nicht verfügbar.';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'Auf diesem Server sind keine Workflows installiert.';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'Dieser Workflow ist nicht mehr verfügbar.';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'Keine der ausgewählten Dateien kann von diesem Workflow verwendet werden.';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'Für einen Workflow sind zu viele Dateien ausgewählt.';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'Der Server ist ausgelastet. Versuchen Sie es in ein paar Minuten erneut.';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'In dieser Sitzung läuft bereits ein Workflow.';
// / 'The workflow could not be started.'
$Gui2Text153 = 'Der Workflow konnte nicht gestartet werden.';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'Ein Schritt des Workflows ist fehlgeschlagen.';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'Ein Virus wurde gefunden, daher wurde der Workflow angehalten.';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'Die Zeit für den Workflow ist abgelaufen.';
// / 'The workflow made too many files.'
$Gui2Text157 = 'Der Workflow hat zu viele Dateien erstellt.';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'Der Server war zu ausgelastet, um den Workflow abzuschließen.';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'Eine Operation, die dieser Workflow benötigt, ist nicht verfügbar.';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'Der Workflow wurde unerwartet angehalten.';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'Verfügbare Pipelines';
// / 'Select a pipeline above...'
$Gui2Text162 = 'Wählen Sie oben eine Pipeline aus...';
// / 'Select Pipeline...'
$Gui2Text163 = 'Pipeline auswählen...';
// / 'Select Files...'
$Gui2Text164 = 'Dateien auswählen...';
// / 'Add a step'
$Gui2Text165 = 'Schritt hinzufügen';
// / 'Options'
$Gui2Text166 = 'Optionen';
// / 'Back'
$Gui2Text167 = 'Zurück';
// / 'Take: '
$Gui2Text168 = 'Verwenden: ';
// / 'the selected files'
$Gui2Text169 = 'die ausgewählten Dateien';
// / 'the files step {step} made'
$Gui2Text170 = 'die Dateien aus Schritt {step}';
// / 'each file on its own'
$Gui2Text171 = 'jede Datei einzeln';
// / 'all files together'
$Gui2Text172 = 'alle Dateien zusammen';
// / 'Only these kinds: '
$Gui2Text173 = 'Nur diese Arten: ';
// / 'Only these extensions: '
$Gui2Text174 = 'Nur diese Endungen: ';
// / 'Smallest size: '
$Gui2Text175 = 'Mindestgröße: ';
// / 'Largest size: '
$Gui2Text176 = 'Höchstgröße: ';
// / 'In the order they arrive'
$Gui2Text177 = 'In der Reihenfolge des Eingangs';
// / 'all files'
$Gui2Text178 = 'alle Dateien';
// / 'all {kind}'
$Gui2Text179 = 'alle {kind}';
// / 'Width: '
$Gui2Text180 = 'Breite: ';
// / 'Height: '
$Gui2Text181 = 'Höhe: ';
// / 'My workflow'
$Gui2Text182 = 'Mein Workflow';
// / 'New'
$Gui2Text183 = 'Neu';
// / 'Import'
$Gui2Text184 = 'Importieren';
// / 'Export'
$Gui2Text185 = 'Exportieren';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'Diesen Workflow kann dieser Server nicht ausführen.';
// / 'The file could not be read.'
$Gui2Text187 = 'Die Datei konnte nicht gelesen werden.';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'Der Workflow-Editor ist auf diesem Server nicht verfügbar.';
// / 'Status'
$Gui2Text189 = 'Status';
// / 'A workflow is running.'
$Gui2Text190 = 'Ein Workflow läuft.';
// / 'No workflow is running.'
$Gui2Text191 = 'Es läuft kein Workflow.';
// / 'Extract'
$Gui2Text192 = 'Entpacken';
// / 'Close Extract Options'
$Gui2Text193 = 'Entpackoptionen schließen';
// / 'Extract This Archive'
$Gui2Text194 = 'Dieses Archiv entpacken';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'Jede Datei darin kommt zu Ihren Dateien, unter ihrem eigenen Namen oder dem nächsten freien.';
// / 'Extract Files'
$Gui2Text196 = 'Dateien entpacken';
// / 'to {format}'
$Gui2Text197 = 'in {format}';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'Dieser Workflow löscht Dateien. Eine gelöschte Datei lässt sich nicht wiederherstellen.';
// / 'Delete & Run'
$Gui2Text199 = 'Löschen und ausführen';
// / 'Cancel'
$Gui2Text200 = 'Abbrechen';
// / 'Rename'
$Gui2Text201 = 'Umbenennen';
// / 'Close Rename Options'
$Gui2Text202 = 'Umbenennungsoptionen schließen';
// / 'Rename This File'
$Gui2Text203 = 'Diese Datei umbenennen';
// / 'New Name'
$Gui2Text204 = 'Neuer Name';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'Verwenden Sie {name} für den bisherigen Namen, {n} für die Position unter den ausgewählten Dateien und {date} für das heutige Datum. Die Dateiendung bleibt erhalten.';
// / 'Strip Metadata'
$Gui2Text206 = 'Metadaten entfernen';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'Metadatenoptionen schließen';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'Metadaten aus dieser Datei entfernen';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'Daneben wird eine Kopie ohne Autoren, Orte, Daten und die Software angelegt, mit der sie erstellt wurde. Was sie zeigt, bleibt unverändert.';
// / 'Merge PDFs'
$Gui2Text210 = 'PDFs zusammenführen';
// / 'Split PDF'
$Gui2Text211 = 'PDF aufteilen';
// / 'Merge Or Split'
$Gui2Text212 = 'Zusammenführen oder aufteilen';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'Optionen zum Zusammenführen und Aufteilen schließen';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'Die ausgewählten PDFs zu einer zusammenführen';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'Ihre Seiten folgen in der Reihenfolge aufeinander, in der die PDFs ausgewählt wurden.';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'Wählen Sie zwei oder mehr PDFs aus, um sie zusammenzuführen.';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'Aus jeder Seite eine PDF erstellen';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'Jede ausgewählte Datei wird mit gelöscht: {count} Dateien.';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'Jede ausgewählte Datei wird mit umbenannt: {count} Dateien.';
// / 'Library'
$Gui2Text220 = 'Bibliothek';
// / 'from Selected Files'
$Gui2Text221 = 'aus den ausgewählten Dateien';
// / 'from Step {step}'
$Gui2Text222 = 'aus Schritt {step}';
// / 'Preview'
$Gui2Text223 = 'Vorschau';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'Würde der Workflow jetzt ausgeführt, würde jeder Schritt Folgendes verwenden:';
// / 'Left out: '
$Gui2Text225 = 'Ausgelassen: ';
// / 'No files.'
$Gui2Text226 = 'Keine Dateien.';
// / 'every file in the list when it runs'
$Gui2Text227 = 'jede Datei der Liste, sobald der Schritt ausgeführt wird';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'Dieser Workflow löscht diese Dateien. Eine gelöschte Datei lässt sich nicht wiederherstellen.';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'Ein Schritt hatte Fehler, daher wurde der Workflow vor dem Schritt angehalten, der Dateien löscht.';
// / 'Install for all users'
$Gui2Text230 = 'Für alle Benutzer installieren';
// / 'Description, shown to every user'
$Gui2Text231 = 'Beschreibung, für jeden Benutzer sichtbar';
// / 'Descriptions in other languages'
$Gui2Text232 = 'Beschreibungen in anderen Sprachen';
// / 'Stage for root to install'
$Gui2Text233 = 'Zur Installation durch root bereitstellen';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'Bereitgestellt. Führen Sie dies auf dem Server als root aus, um ihn für jeden Benutzer zu installieren:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'Er ersetzt {name} für jeden Benutzer.';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'Der Workflow konnte nicht bereitgestellt werden.';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'Eine Beschreibung ist länger als 500 Zeichen oder enthält ein Zeichen, das nicht angezeigt werden kann.';
// / 'Passed on unchanged: '
$Gui2Text238 = 'Unverändert weitergegeben: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'Verdächtig, aber nicht als infiziert bestätigt: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'Nicht vollständig geprüft: ';
// / 'Convert This Data File'
$Gui2Text241 = 'Diese Datendatei konvertieren';
// / 'Convert Data File'
$Gui2Text242 = 'Datendatei konvertieren';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'Dieses LaTeX-Dokument konvertieren';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'Dieses Bild als Vektorzeichnung nachzeichnen';
// / 'Trace Image'
$Gui2Text245 = 'Bild nachzeichnen';
// / 'Convert This Email'
$Gui2Text246 = 'Diese E-Mail konvertieren';
// / 'Convert Email'
$Gui2Text247 = 'E-Mail konvertieren';
// / 'Convert This Markup Document'
$Gui2Text248 = 'Dieses Markup-Dokument konvertieren';
// / 'Data Files'
$Gui2Text249 = 'Datendateien';
// / 'LaTeX Documents'
$Gui2Text250 = 'LaTeX-Dokumente';
// / 'Emails'
$Gui2Text251 = 'E-Mails';
// / 'Markup Documents'
$Gui2Text252 = 'Markup-Dokumente';
// / 'Convert This Graph'
$Gui2Text253 = 'Diesen Graphen konvertieren';
// / 'Convert Graph'
$Gui2Text254 = 'Graph konvertieren';
// / 'Graphs'
$Gui2Text255 = 'Graphen';
// / 'Preview'
$Gui2Text256 = 'Vorschau';
// / 'Close Preview Options'
$Gui2Text257 = 'Vorschauoptionen schließen';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'Ein Bild dieses Modells zeichnen';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'Daneben wird ein Bild davon gezeichnet, von oben und von der Seite. Workbench ist schnell und schlicht, Cycles ist beleuchtet und schattiert, aber langsamer.';
// / 'Renderer'
$Gui2Text260 = 'Renderer';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = 'Die Datei {file} wurde auf einem zweiten Weg umgewandelt, weil der erste fehlschlug. Ihr fehlt möglicherweise {lack}.';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = 'Die Datei {file} wurde auf einem zweiten Weg umgewandelt, weil der erste fehlschlug. Sie kann von dem abweichen, was der erste Weg erzeugt.';
// / 'the model's animation'
$Gui2Text263 = 'die Animation des Modells';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = 'Die Datei {file} ist infiziert und wurde daher nicht umgewandelt.';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = 'Die Datei {file} enthält mehr Bilder oder Seiten, als eine Umwandlung annimmt. Höchstens {limit} sind möglich.';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = 'Die Datei {file} braucht mehr Speicher, als dieser Server für ein Bild erlaubt, und wurde daher nicht umgewandelt.';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = 'Die Datei {file} ist größer, als dieser Server abruft, daher wurde nur ihr erster Teil behalten.';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = 'Die Datei {file} ist nicht mehr vorhanden oder konnte nicht verwendet werden und wurde daher ausgelassen.';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'die von Schritt {step} weitergegebenen Dateien';
// / 'Infected: '
$Gui2Text270 = 'Infiziert: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'Dieser Server konnte die Sandbox, in der seine Werkzeuge laufen, nicht aufbauen, daher wurde dies abgelehnt. Der Administrator muss den Container so starten, wie es README.md beschreibt. Fehler {errors}.';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'Dieser Server konnte die Sandbox, in der seine Werkzeuge laufen, nicht aufbauen, daher wurde dies abgelehnt. Der Administrator muss Bubblewrap so installieren oder reparieren, wie es README.md beschreibt. Fehler {errors}.';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'Nicht geprüft, daher nicht weitergegeben: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'Ihr Browser unterstützt das Kopieren in die Zwischenablage nicht.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'Lesen Sie unsere <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Nutzungsbedingungen</a> und <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Datenschutzrichtlinie';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'Anmelden';
// / 'Sign out'
$GuiAuthText2 = 'Abmelden';
// / 'Create an account'
$GuiAuthText3 = 'Konto erstellen';
// / 'Username'
$GuiAuthText4 = 'Benutzername';
// / 'Password'
$GuiAuthText5 = 'Passwort';
// / 'Email address'
$GuiAuthText6 = 'E-Mail-Adresse';
// / 'Code'
$GuiAuthText7 = 'Code';
// / 'New password'
$GuiAuthText8 = 'Neues Passwort';
// / 'Confirm your account'
$GuiAuthText9 = 'Konto bestätigen';
// / 'Recover your account'
$GuiAuthText10 = 'Konto wiederherstellen';
// / 'Choose a new password'
$GuiAuthText11 = 'Neues Passwort wählen';
// / 'Send the code again'
$GuiAuthText12 = 'Code erneut senden';
// / 'Forgot your password?'
$GuiAuthText13 = 'Passwort vergessen?';
// / 'Have a code?'
$GuiAuthText14 = 'Haben Sie einen Code?';
// / 'Back to sign in'
$GuiAuthText15 = 'Zurück zur Anmeldung';
// / 'Continue without signing in'
$GuiAuthText16 = 'Ohne Anmeldung fortfahren';
// / 'Signed in as'
$GuiAuthText17 = 'Angemeldet als';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'Die Anmeldung ist auf diesem Server derzeit nicht verfügbar.';
// / 'Confirm'
$GuiAuthText19 = 'Bestätigen';
// / 'Send a code'
$GuiAuthText20 = 'Code senden';
// / 'Change password'
$GuiAuthText21 = 'Passwort ändern';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'Benutzername oder Passwort ist falsch.';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'Zu viele Versuche. Bitte warten Sie einige Minuten und versuchen Sie es erneut.';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'Bestätigen Sie Ihr Konto zuerst mit dem Code, den wir Ihnen per E-Mail geschickt haben.';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'Dieses Konto kann sich nicht anmelden. Wenden Sie sich an den Administrator.';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'Hier können keine neuen Konten erstellt werden. Wenden Sie sich an den Administrator.';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'Ein Benutzername besteht aus 3 bis 64 Buchstaben, Ziffern, Punkten, Bindestrichen oder Unterstrichen und beginnt mit einem Buchstaben oder einer Ziffer.';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'Dieser Benutzername ist vergeben. Wählen Sie einen anderen.';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'Diese E-Mail-Adresse kann nicht verwendet werden.';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'Mindestanzahl der Zeichen eines Passworts:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'Ihr Konto wurde erstellt. Wir haben Ihnen einen Code zur Bestätigung per E-Mail geschickt.';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'Ihr Konto wurde erstellt, aber dieser Server konnte Ihnen den Code nicht senden. Wenden Sie sich an den Administrator.';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'Ihr Konto wurde erstellt. Sie können sich jetzt anmelden.';
// / 'That code is not right.'
$GuiAuthText34 = 'Dieser Code ist nicht richtig.';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'Dieser Code kann nicht mehr verwendet werden. Fordern Sie einen neuen an.';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'Ihr Konto ist bestätigt. Sie können sich jetzt anmelden.';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'Falls dieses Konto auf seine Bestätigung wartet, ist ein neuer Code unterwegs.';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'Falls dieses Konto existiert, ist ein Code an seine E-Mail-Adresse unterwegs.';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'Ihr Passwort wurde geändert. Sie können sich jetzt anmelden.';
// / 'You have been signed out.'
$GuiAuthText40 = 'Sie wurden abgemeldet.';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'Sie wurden abgemeldet, weil Ihre Anmeldung anderswo verwendet wurde.';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'Der Server hat nicht geantwortet. Bitte versuchen Sie es erneut.';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'Die Wiederherstellung von Konten ist auf diesem Server nicht verfügbar.';
// / 'Delete my files'
$GuiAuthText44 = 'Meine Dateien löschen';
// / 'Never'
$GuiAuthText45 = 'Nie';
// / 'After 1 hour'
$GuiAuthText46 = 'Nach 1 Stunde';
// / 'After 1 day'
$GuiAuthText47 = 'Nach 1 Tag';
// / 'After 1 week'
$GuiAuthText48 = 'Nach 1 Woche';
// / 'After 30 days'
$GuiAuthText49 = 'Nach 30 Tagen';
// / 'Save'
$GuiAuthText50 = 'Speichern';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'Eine Datei wird gelöscht, sobald sie so lange unverändert geblieben ist.';
// / 'Saved.'
$GuiAuthText52 = 'Gespeichert.';
// / 'It could not be saved.'
$GuiAuthText53 = 'Das konnte nicht gespeichert werden.';
// / -----------------------------------------------------------------------------------