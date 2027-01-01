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
$CoreError = 'BŁĄD!!! HRConvert2-2, Ten plik nie może przetworzyć Twojego żądania! Proszę przesłać swój plik do convertCore.php!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'Konwertuj Wszystko!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
if (!is_numeric($FileCount)) $FileCount = 'nieznaną liczbę';
$FCPlural1 = 'prawidłowych plików';
$FCPlural2 = 'Twoje pliki są gotowe do konwersji przy użyciu poniższych opcji.';
if (is_numeric($FileCount) && $FileCount % 10 >= 2 && $FileCount % 10 <= 4 && ($FileCount % 100 < 12 or $FileCount % 100 > 14)) $FCPlural1 = 'prawidłowe pliki';
if ($FileCount === 1) {
  $FCPlural1 = 'prawidłowy plik';
  $FCPlural2 = 'Twój plik jest gotowy do konwersji przy użyciu poniższych opcji.'; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'Kliknij, Dotknij lub Upuść pliki tutaj, aby przesłać.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'Język';
// / 'Color'
$GuiSelectorText2 = 'Kolor';
// / 'Interface'
$GuiSelectorText3 = 'Interfejs';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'Pokaż opcje języka, koloru i interfejsu';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'Konwerter Plików, Ekstraktor, Kompresor Online';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com\'>HRConvert2</a> by <a href=\'https://github.com\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = $ApplicationName.' bazuje na otwartej aplikacji internetowej <a href=\'https://github.com\'>HRConvert2</a> autorstwa <a href=\'https://github.com\'>Zelon88</a>, która konwertuje pliki bez śledzenia użytkowników w sieci i bez naruszania Twojej własności intelektualnej.';
// / 'More Info ...'
$Gui1Text3 = 'Więcej Informacji ...';
// / 'Less Info ...'
$Gui1Text4 = 'Mniej Informacji ...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'Wszystkie dane dostarczone przez użytkownika są usuwane automatycznie, więc nie musisz się martwić o utratę swoich danych osobowych lub własności podczas korzystania z naszych usług.';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'Obecnie '.$ApplicationName.' obsługuje '.$SupportedFormatCount.' różnych formatów plików, w tym dokumenty, arkusze kalkulacyjne, obrazy, multimedia, modele 3D, rysunki CAD, pliki wektorowe, archiwa, obrazy płyt i inne.';
// / 'View Supported Formats ...'
$Gui1Text7 = 'Zobacz Obsługiwane Formaty ...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'Ukryj Obsługiwane Formaty ...';
// / 'Supported Formats'
$Gui1Text9 = 'Obsługiwane Formaty';
// / 'Audio Formats'
$Gui1Text10 = 'Formaty Audio';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'Obsługuje określony bitrate.';
// / 'Video Formats'
$Gui1Text12 = 'Formaty Wideo';
// / 'Stream Formats'
$Gui1Text13 = 'Formaty Strumieni';
// / 'Document Formats'
$Gui1Text14 = 'Formaty Dokumentów';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'Formaty Arkuszy Kalkulacyjnych';
// / 'Presentation Formats'
$Gui1Text16 = 'Formaty Prezentacji';
// / 'Archive Formats'
$Gui1Text17 = 'Formaty Archiwów';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'Może konwertować między wybranymi formatami archiwów a formatami obrazów płyt.';
// / 'Image Formats'
$Gui1Text19 = 'Formaty Obrazów';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'Może konwertować zdjęcia dokumentów na formaty dokumentów.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'Obsługuje zmianę rozmiaru i obracanie.';
// / '3D Model Formats'
$Gui1Text22 = 'Formaty Modeli 3D';
// / 'Drawing Formats'
$Gui1Text23 = 'Formaty Rysunków';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'Może konwertować formaty rysunków na formaty obrazów.';
// / 'OCR Support'
$Gui1Text25 = 'Obsługa OCR';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'Operacje OCR obsługują następujące formaty wejściowe...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'Operacje OCR obsługują następujące formaty wyjściowe...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'Wybierz pliki klikając, dotykając lub upuszczając je w poniższym polu.';
// / 'Continue ...'
$Gui1Text29 = 'Kontynuuj ...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'Może konwertować formaty strumieni na formaty wideo.';
// / 'Subtitle Formats'
$Gui1Text31 = 'Formaty Napisów';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'Formaty OpenSCAD';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'Renderuje źródło OpenSCAD do formatów modeli 3D.';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'Odniesienia do plików w przesłanych źródłach są usuwane, chyba że serwer pozwala na ich sprawdzanie.';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'Usunąć wszystkie przesłane pliki i rozpocząć nową sesję?';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'Zacznij Od Nowa';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'Odśwież';
// / 'Data Formats'
$Gui1Text38 = 'Formaty Danych';
// / 'Email Formats'
$Gui1Text39 = 'Formaty Wiadomości E-mail';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'Może obrysowywać obrazy jako rysunki wektorowe.';
// / 'Graph Formats'
$Gui1Text41 = 'Formaty Grafów';
// / 'Vector Formats'
$Gui1Text42 = 'Formaty Wektorowe';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'Opcje Konwersji Plików';
// / 'Download'
$Gui2Text5 = 'Pobierz';
// / 'Share'
$Gui2Text6 = 'Udostępnij';
// / 'Close Share Options'
$Gui2Text7 = 'Zamknij Opcje Udostępniania';
// / 'Virus Scan'
$Gui2Text8 = 'Skanowanie Antywirusowe';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'Zamknij Opcje Skanowania Antywirusowego';
// / 'Archive'
$Gui2Text10 = 'Archiwum';
// / 'Close Archive Options'
$Gui2Text11 = 'Zamknij Opcje Archiwum';
// / 'OCR'
$Gui2Text12 = 'OCR';
// / 'Close OCR Options'
$Gui2Text13 = 'Zamknij Opcje OCR';
// / 'Convert'
$Gui2Text14 = 'Konwertuj';
// / 'Close Convert Options'
$Gui2Text15 = 'Zamknij Opcje Konwersji';
// / 'Archive This File'
$Gui2Text16 = 'Zarchiwizuj Ten Plik';
// / 'Specify Filename: '
$Gui2Text17 = 'Określ Nazwę Pliku: ';
// / 'Format'
$Gui2Text18 = 'Format';
// / 'Share This File'
$Gui2Text23 = 'Udostępnij Ten Plik';
// / 'Link Status: '
$Gui2Text24 = 'Status Linku: ';
// / 'Not Generated'
$Gui2Text25 = 'Nie Wygenerowano';
// / 'Generated'
$Gui2Text26 = 'Wygenerowano';
// / 'Clipboard Status: '
$Gui2Text27 = 'Status Schowka: ';
// / 'Copied'
$Gui2Text28 = 'Skopiowano';
// / 'File Link: '
$Gui2Text29 = 'Link do Pliku: ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = 'Przesłano '.$FileCount.' '.$FCPlural1.' do '.$ApplicationName.'.';
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = $FCPlural2;
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'Wygeneruj Link i Skopiuj do Schowka';
// / 'Generate Link'
$Gui2Text33 = 'Wygeneruj Link';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'Skanuj Ten Plik w Poszukiwaniu Wirusów';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'Skanuj Plik za Pomocą ScanCore';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'Skanuj Plik za Pomocą ClamAV';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'Skanuj Plik za Pomocą ScanCore i ClamAV';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'Wykonaj Optyczne Rozpoznawanie Znaków na Tym Pliku';
// / 'Method'
$Gui2Text39 = 'Metoda';
// / 'Simple'
$Gui2Text40 = 'Prosta';
// / 'Advanced'
$Gui2Text41 = 'Zaawansowana';
// / 'Convert This Archive'
$Gui2Text42 = 'Konwertuj To Archiwum';
// / 'Convert This Document'
$Gui2Text43 = 'Konwertuj Ten Dokument';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'Konwertuj Ten Arkusz Kalkulacyjny';
// / 'Convert This Audio'
$Gui2Text45 = 'Konwertuj Ten Plik Audio';
// / 'Convert This Video'
$Gui2Text46 = 'Konwertuj Ten Plik Wideo';
// / 'Convert This Stream'
$Gui2Text47 = 'Konwertuj Ten Strumień';
// / 'Convert This 3D Model'
$Gui2Text48 = 'Konwertuj Ten Model 3D';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'Konwertuj Ten Rysunek Techniczny lub Plik Wektorowy';
// / 'Convert This Image'
$Gui2Text50 = 'Konwertuj Ten Obraz';
// / 'Archive File'
$Gui2Text51 = 'Zarchiwizuj Plik';
// / 'Convert Into Document'
$Gui2Text52 = 'Konwertuj na Dokument';
// / 'Archive Files'
$Gui2Text53 = 'Zarchiwizuj Pliki';
// / 'Convert Document'
$Gui2Text54 = 'Konwertuj Dokument';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'Konwertuj Arkusz Kalkulacyjny';
// / 'Convert Presentation'
$Gui2Text56 = 'Konwertuj Prezentację';
// / 'Convert Audio'
$Gui2Text57 = 'Konwertuj Audio';
// / 'Convert Video'
$Gui2Text58 = 'Konwertuj Wideo';
// / 'Convert Stream'
$Gui2Text59 = 'Konwertuj Strumień';
// / 'Convert Model'
$Gui2Text60 = 'Konwertuj Model';
// / 'Convert Drawing'
$Gui2Text61 = 'Konwertuj Rysunek';
// / 'Convert Image'
$Gui2Text62 = 'Konwertuj Obraz';
// / 'Width & Height'
$Gui2Text64 = 'Szerokość i Wysokość: ';
// / 'Rotate: '
$Gui2Text65 = 'Obróć: ';
// / 'Bitrate: '
$Gui2Text66 = 'Bitrate: ';
// / 'Delete'
$Gui2Text67 = 'Usuń';
// / 'Close Delete Options'
$Gui2Text68 = 'Zamknij Opcje Usuwania';
// / 'Delete This File'
$Gui2Text69 = 'Usuń Ten Plik';
// / 'Confirm Delete'
$Gui2Text70 = 'Potwierdź Usunięcie';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'Nie można przekonwertować tego pliku! Spróbuj zmienić nazwę.';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'Nie można wykonać skanowania antywirusowego tego pliku!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'Link do Pliku Skopiowany do Schowka!';
// / 'Operation Failed!'
$Gui2Text74 = 'Operacja Nie Powiodła Się!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'Konwertuj Te Napisy';
// / 'Convert Subtitles'
$Gui2Text76 = 'Konwertuj Napisy';
// / 'Convert This Presentation'
$Gui2Text77 = 'Konwertuj Tę Prezentację';
// / 'Convert This XPS File'
$Gui2Text78 = 'Konwertuj Ten Plik XPS';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'Renderuj Ten Model OpenSCAD';
// / 'Render Model'
$Gui2Text80 = 'Renderuj Model';
// / 'Convert This E-Book'
$Gui2Text81 = 'Konwertuj ten e-book';
// / 'Convert E-Book'
$Gui2Text82 = 'Konwertuj e-book';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'Adres URL playlisty, potrzebny tylko gdy playlista używa ścieżek względnych';
// / 'Download A File From A URL'
$Gui2Text84 = 'Pobierz plik z adresu URL';
// / 'Fetch'
$Gui2Text85 = 'Pobierz';
// / 'Identify'
$Gui2Text86 = 'Identyfikuj';
// / 'Close Identify Options'
$Gui2Text87 = 'Zamknij Opcje Identyfikacji';
// / 'Identify This File'
$Gui2Text88 = 'Identyfikuj Ten Plik';
// / 'Size: '
$Gui2Text89 = 'Rozmiar: ';
// / 'Modified: '
$Gui2Text90 = 'Zmodyfikowano: ';
// / 'Type: '
$Gui2Text91 = 'Typ: ';
// / 'MIME Type: '
$Gui2Text92 = 'Typ MIME: ';
// / 'Character Set: '
$Gui2Text93 = 'Zestaw Znaków: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'Rozszerzenie Zgodne z Zawartością: ';
// / 'Details: '
$Gui2Text95 = 'Szczegóły: ';
// / 'Notes: '
$Gui2Text96 = 'Uwagi: ';
// / 'Save report as file'
$Gui2Text97 = 'Zapisz raport jako plik';
// / 'Yes'
$Gui2Text100 = 'Tak';
// / 'No'
$Gui2Text101 = 'Nie';
// / 'Unknown'
$Gui2Text102 = 'Nieznany';
// / 'Cannot identify this file!'
$Gui2Text103 = 'Nie można zidentyfikować tego pliku!';
// / 'Sort By: '
$Gui2Text104 = 'Sortuj Według: ';
// / 'Name'
$Gui2Text105 = 'Nazwa';
// / 'Size'
$Gui2Text106 = 'Rozmiar';
// / 'Date'
$Gui2Text107 = 'Data';
// / 'Type'
$Gui2Text108 = 'Typ';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'Zaznacz';
// / 'Select All'
$Gui2Text110 = 'Zaznacz Wszystko';
// / 'Select None'
$Gui2Text111 = 'Odznacz Wszystko';
// / 'Select By Type'
$Gui2Text112 = 'Zaznacz Według Typu';
// / 'Selected: '
$Gui2Text113 = 'Zaznaczone: ';
// / 'Documents'
$Gui2Text114 = 'Dokumenty';
// / 'Spreadsheets'
$Gui2Text115 = 'Arkusze Kalkulacyjne';
// / 'Presentations'
$Gui2Text116 = 'Prezentacje';
// / 'Images'
$Gui2Text117 = 'Obrazy';
// / 'Audio'
$Gui2Text118 = 'Audio';
// / 'Video'
$Gui2Text119 = 'Wideo';
// / 'Archives'
$Gui2Text120 = 'Archiwa';
// / 'E-Books'
$Gui2Text121 = 'E-booki';
// / '3D Models'
$Gui2Text122 = 'Modele 3D';
// / 'Drawings'
$Gui2Text123 = 'Rysunki';
// / 'Vector Images'
$Gui2Text124 = 'Grafiki Wektorowe';
// / 'Subtitles'
$Gui2Text125 = 'Napisy';
// / 'OpenSCAD Files'
$Gui2Text126 = 'Pliki OpenSCAD';
// / 'Streams'
$Gui2Text127 = 'Strumienie';
// / 'Workflows'
$Gui2Text128 = 'Przepływy Pracy';
// / 'Selected Files'
$Gui2Text129 = 'Zaznaczone Pliki';
// / 'Select files in the list below.'
$Gui2Text130 = 'Zaznacz pliki na liście poniżej.';
// / 'Select By Name: '
$Gui2Text131 = 'Zaznacz Według Nazwy: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = 'Użyj * i ? jako symboli wieloznacznych lub wpisz wyrażenie regularne między ukośnikami.';
// / 'Workflow'
$Gui2Text133 = 'Przepływ Pracy';
// / 'Choose a workflow'
$Gui2Text134 = 'Wybierz przepływ pracy';
// / 'Run'
$Gui2Text135 = 'Uruchom';
// / 'Stop'
$Gui2Text136 = 'Zatrzymaj';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'Zaznaczone pliki, których można użyć: {fit} z {count}.';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'Krok {step} z {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'Plik {done} z {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'Oczekiwanie na serwer.';
// / 'Starting.'
$Gui2Text141 = 'Uruchamianie.';
// / 'Finished.'
$Gui2Text142 = 'Zakończono.';
// / 'Stopping.'
$Gui2Text143 = 'Zatrzymywanie.';
// / 'Stopped.'
$Gui2Text144 = 'Zatrzymano.';
// / 'Files made: '
$Gui2Text145 = 'Utworzone pliki: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'Przepływy pracy nie są dostępne na tym serwerze.';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'Na tym serwerze nie zainstalowano żadnych przepływów pracy.';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'Ten przepływ pracy nie jest już dostępny.';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'Żaden z zaznaczonych plików nie może zostać użyty przez ten przepływ pracy.';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'Zaznaczono zbyt wiele plików dla jednego przepływu pracy.';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'Serwer jest zajęty. Spróbuj ponownie za kilka minut.';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'W tej sesji działa już przepływ pracy.';
// / 'The workflow could not be started.'
$Gui2Text153 = 'Nie można uruchomić przepływu pracy.';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'Jeden z kroków przepływu pracy nie powiódł się.';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'Wykryto wirusa, więc przepływ pracy został zatrzymany.';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'Przepływowi pracy skończył się czas.';
// / 'The workflow made too many files.'
$Gui2Text157 = 'Przepływ pracy utworzył zbyt wiele plików.';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'Serwer był zbyt zajęty, aby ukończyć przepływ pracy.';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'Operacja wymagana przez ten przepływ pracy jest niedostępna.';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'Przepływ pracy nieoczekiwanie się zatrzymał.';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'Dostępne Potoki';
// / 'Select a pipeline above...'
$Gui2Text162 = 'Wybierz potok powyżej...';
// / 'Select Pipeline...'
$Gui2Text163 = 'Wybierz Potok...';
// / 'Select Files...'
$Gui2Text164 = 'Wybierz Pliki...';
// / 'Add a step'
$Gui2Text165 = 'Dodaj krok';
// / 'Options'
$Gui2Text166 = 'Opcje';
// / 'Back'
$Gui2Text167 = 'Wstecz';
// / 'Take: '
$Gui2Text168 = 'Weź: ';
// / 'the selected files'
$Gui2Text169 = 'zaznaczone pliki';
// / 'the files step {step} made'
$Gui2Text170 = 'pliki utworzone w kroku {step}';
// / 'each file on its own'
$Gui2Text171 = 'każdy plik osobno';
// / 'all files together'
$Gui2Text172 = 'wszystkie pliki razem';
// / 'Only these kinds: '
$Gui2Text173 = 'Tylko te rodzaje: ';
// / 'Only these extensions: '
$Gui2Text174 = 'Tylko te rozszerzenia: ';
// / 'Smallest size: '
$Gui2Text175 = 'Najmniejszy rozmiar: ';
// / 'Largest size: '
$Gui2Text176 = 'Największy rozmiar: ';
// / 'In the order they arrive'
$Gui2Text177 = 'W kolejności, w jakiej przychodzą';
// / 'all files'
$Gui2Text178 = 'wszystkie pliki';
// / 'all {kind}'
$Gui2Text179 = 'wszystkie pliki: {kind}';
// / 'Width: '
$Gui2Text180 = 'Szerokość: ';
// / 'Height: '
$Gui2Text181 = 'Wysokość: ';
// / 'My workflow'
$Gui2Text182 = 'Mój przepływ pracy';
// / 'New'
$Gui2Text183 = 'Nowy';
// / 'Import'
$Gui2Text184 = 'Importuj';
// / 'Export'
$Gui2Text185 = 'Eksportuj';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'Ten serwer nie może uruchomić tego przepływu pracy.';
// / 'The file could not be read.'
$Gui2Text187 = 'Nie można odczytać pliku.';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'Edytor przepływów pracy nie jest dostępny na tym serwerze.';
// / 'Status'
$Gui2Text189 = 'Stan';
// / 'A workflow is running.'
$Gui2Text190 = 'Działa przepływ pracy.';
// / 'No workflow is running.'
$Gui2Text191 = 'Żaden przepływ pracy nie działa.';
// / 'Extract'
$Gui2Text192 = 'Wypakuj';
// / 'Close Extract Options'
$Gui2Text193 = 'Zamknij Opcje Wypakowania';
// / 'Extract This Archive'
$Gui2Text194 = 'Wypakuj To Archiwum';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'Każdy plik, który zawiera, dołącza do Twoich plików pod własną nazwą lub pod następną wolną nazwą.';
// / 'Extract Files'
$Gui2Text196 = 'Wypakuj Pliki';
// / 'to {format}'
$Gui2Text197 = 'do {format}';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'Ten przepływ pracy usuwa pliki. Usuniętego pliku nie można przywrócić.';
// / 'Delete & Run'
$Gui2Text199 = 'Usuń I Uruchom';
// / 'Cancel'
$Gui2Text200 = 'Anuluj';
// / 'Rename'
$Gui2Text201 = 'Zmień Nazwę';
// / 'Close Rename Options'
$Gui2Text202 = 'Zamknij Opcje Zmiany Nazwy';
// / 'Rename This File'
$Gui2Text203 = 'Zmień Nazwę Tego Pliku';
// / 'New Name'
$Gui2Text204 = 'Nowa Nazwa';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'Użyj {name} dla obecnej nazwy, {n} dla jego miejsca wśród zaznaczonych plików i {date} dla dzisiejszej daty. Rozszerzenie zostaje zachowane.';
// / 'Strip Metadata'
$Gui2Text206 = 'Usuń Metadane';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'Zamknij Opcje Metadanych';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'Usuń Metadane Z Tego Pliku';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'Obok powstaje kopia bez autorów, miejsc, dat i programu, który go utworzył. To, co pokazuje, pozostaje bez zmian.';
// / 'Merge PDFs'
$Gui2Text210 = 'Scal Pliki PDF';
// / 'Split PDF'
$Gui2Text211 = 'Podziel PDF';
// / 'Merge Or Split'
$Gui2Text212 = 'Scal Lub Podziel';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'Zamknij Opcje Scalania I Dzielenia';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'Scal Zaznaczone Pliki PDF W Jeden';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'Ich strony następują po sobie w kolejności, w jakiej zaznaczono pliki PDF.';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'Zaznacz co najmniej dwa pliki PDF, aby je scalić.';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'Utwórz PDF Z Każdej Strony';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'Każdy zaznaczony plik zostanie usunięty razem z nim. Liczba plików: {count}.';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'Każdy zaznaczony plik zmieni nazwę razem z nim. Liczba plików: {count}.';
// / 'Library'
$Gui2Text220 = 'Biblioteka';
// / 'from Selected Files'
$Gui2Text221 = 'z Zaznaczonych Plików';
// / 'from Step {step}'
$Gui2Text222 = 'z Kroku {step}';
// / 'Preview'
$Gui2Text223 = 'Podgląd';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'Gdyby przepływ pracy uruchomiono teraz, każdy krok wziąłby:';
// / 'Left out: '
$Gui2Text225 = 'Pominięte: ';
// / 'No files.'
$Gui2Text226 = 'Brak plików.';
// / 'every file in the list when it runs'
$Gui2Text227 = 'wszystkie pliki z listy w chwili uruchomienia kroku';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'Ten przepływ pracy usuwa te pliki. Usuniętego pliku nie można przywrócić.';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'Jeden z kroków miał błędy, więc przepływ pracy zatrzymał się przed krokiem, który usuwa pliki.';
// / 'Install for all users'
$Gui2Text230 = 'Zainstaluj dla wszystkich użytkowników';
// / 'Description, shown to every user'
$Gui2Text231 = 'Opis widoczny dla każdego użytkownika';
// / 'Descriptions in other languages'
$Gui2Text232 = 'Opisy w innych językach';
// / 'Stage for root to install'
$Gui2Text233 = 'Przygotuj do instalacji przez roota';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'Przygotowano. Uruchom to na serwerze jako root, aby zainstalować go dla każdego użytkownika:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'Zastępuje {name} dla każdego użytkownika.';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'Nie udało się przygotować przepływu pracy.';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'Opis ma więcej niż 500 znaków lub zawiera znak, którego nie można wyświetlić.';
// / 'Passed on unchanged: '
$Gui2Text238 = 'Przekazane bez zmian: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'Podejrzane, ale bez potwierdzonej infekcji: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'Nieprzeskanowane w całości: ';
// / 'Convert This Data File'
$Gui2Text241 = 'Konwertuj Ten Plik Danych';
// / 'Convert Data File'
$Gui2Text242 = 'Konwertuj Plik Danych';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'Konwertuj Ten Dokument LaTeX';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'Obrysuj Ten Obraz Jako Rysunek Wektorowy';
// / 'Trace Image'
$Gui2Text245 = 'Obrysuj Obraz';
// / 'Convert This Email'
$Gui2Text246 = 'Konwertuj Tę Wiadomość E-mail';
// / 'Convert Email'
$Gui2Text247 = 'Konwertuj Wiadomość E-mail';
// / 'Convert This Markup Document'
$Gui2Text248 = 'Konwertuj Ten Dokument Znacznikowy';
// / 'Data Files'
$Gui2Text249 = 'Pliki Danych';
// / 'LaTeX Documents'
$Gui2Text250 = 'Dokumenty LaTeX';
// / 'Emails'
$Gui2Text251 = 'Wiadomości E-mail';
// / 'Markup Documents'
$Gui2Text252 = 'Dokumenty Znacznikowe';
// / 'Convert This Graph'
$Gui2Text253 = 'Konwertuj Ten Graf';
// / 'Convert Graph'
$Gui2Text254 = 'Konwertuj Graf';
// / 'Graphs'
$Gui2Text255 = 'Grafy';
// / 'Preview'
$Gui2Text256 = 'Podgląd';
// / 'Close Preview Options'
$Gui2Text257 = 'Zamknij Opcje Podglądu';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'Narysuj Obraz Tego Modelu';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'Obok rysowany jest jego obraz, z góry i z boku. Workbench jest szybki i prosty, a Cycles jest oświetlony i cieniowany, ale wolniejszy.';
// / 'Renderer'
$Gui2Text260 = 'Silnik Renderujący';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = 'Plik {file} przekonwertowano drugim sposobem, ponieważ pierwszy zawiódł. Może w nim brakować {lack}.';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = 'Plik {file} przekonwertowano drugim sposobem, ponieważ pierwszy zawiódł. Może się różnić od tego, co tworzy pierwszy sposób.';
// / 'the model's animation'
$Gui2Text263 = 'animacji modelu';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = 'Plik {file} jest zainfekowany, więc nie został przekonwertowany.';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = 'Plik {file} zawiera więcej obrazów lub stron, niż przyjmuje jedna konwersja. Maksimum to {limit}.';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = 'Plik {file} wymaga więcej pamięci, niż ten serwer przydziela na jeden obraz, więc nie został przekonwertowany.';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = 'Plik {file} jest większy, niż ten serwer pobiera, więc zachowano tylko jego pierwszą część.';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = 'Pliku {file} już tu nie ma lub nie można było go użyć, więc został pominięty.';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'pliki przekazane przez krok {step}';
// / 'Infected: '
$Gui2Text270 = 'Zainfekowane: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'Ten serwer nie mógł utworzyć piaskownicy, w której działają jego narzędzia, więc żądanie odrzucono. Administrator musi uruchomić kontener tak, jak opisuje to README.md. Błąd {errors}.';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'Ten serwer nie mógł utworzyć piaskownicy, w której działają jego narzędzia, więc żądanie odrzucono. Administrator musi zainstalować lub naprawić Bubblewrap tak, jak opisuje to README.md. Błąd {errors}.';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'Nieprzeskanowane, więc nieprzekazane: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'Twoja przeglądarka nie obsługuje kopiowania do schowka!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'Zapoznaj się z naszymi <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Warunkami Świadczenia Usług</a> oraz <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Polityką Prywatności';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'Zaloguj się';
// / 'Sign out'
$GuiAuthText2 = 'Wyloguj się';
// / 'Create an account'
$GuiAuthText3 = 'Utwórz konto';
// / 'Username'
$GuiAuthText4 = 'Nazwa użytkownika';
// / 'Password'
$GuiAuthText5 = 'Hasło';
// / 'Email address'
$GuiAuthText6 = 'Adres e-mail';
// / 'Code'
$GuiAuthText7 = 'Kod';
// / 'New password'
$GuiAuthText8 = 'Nowe hasło';
// / 'Confirm your account'
$GuiAuthText9 = 'Potwierdź konto';
// / 'Recover your account'
$GuiAuthText10 = 'Odzyskaj konto';
// / 'Choose a new password'
$GuiAuthText11 = 'Wybierz nowe hasło';
// / 'Send the code again'
$GuiAuthText12 = 'Wyślij kod ponownie';
// / 'Forgot your password?'
$GuiAuthText13 = 'Nie pamiętasz hasła?';
// / 'Have a code?'
$GuiAuthText14 = 'Masz kod?';
// / 'Back to sign in'
$GuiAuthText15 = 'Wróć do logowania';
// / 'Continue without signing in'
$GuiAuthText16 = 'Kontynuuj bez logowania';
// / 'Signed in as'
$GuiAuthText17 = 'Zalogowano jako';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'Logowanie na tym serwerze jest teraz niedostępne.';
// / 'Confirm'
$GuiAuthText19 = 'Potwierdź';
// / 'Send a code'
$GuiAuthText20 = 'Wyślij kod';
// / 'Change password'
$GuiAuthText21 = 'Zmień hasło';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'Nazwa użytkownika lub hasło są nieprawidłowe.';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'Zbyt wiele prób. Odczekaj kilka minut i spróbuj ponownie.';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'Najpierw potwierdź konto kodem, który wysłaliśmy e-mailem.';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'To konto nie może się zalogować. Skontaktuj się z administratorem.';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'Nie można tu tworzyć nowych kont. Skontaktuj się z administratorem.';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'Nazwa użytkownika ma od 3 do 64 znaków: liter, cyfr, kropek, myślników lub podkreśleń, i zaczyna się literą lub cyfrą.';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'Ta nazwa użytkownika jest zajęta. Wybierz inną.';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'Tego adresu e-mail nie można użyć.';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'Najmniejsza dozwolona liczba znaków hasła:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'Konto zostało utworzone. Wysłaliśmy e-mailem kod, aby je potwierdzić.';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'Konto zostało utworzone, ale ten serwer nie mógł wysłać kodu. Skontaktuj się z administratorem.';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'Konto zostało utworzone. Możesz się teraz zalogować.';
// / 'That code is not right.'
$GuiAuthText34 = 'Ten kod jest nieprawidłowy.';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'Tego kodu nie można już użyć. Poproś o nowy.';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'Konto zostało potwierdzone. Możesz się teraz zalogować.';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'Jeśli to konto czeka na potwierdzenie, nowy kod jest w drodze.';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'Jeśli to konto istnieje, kod jest w drodze na jego adres e-mail.';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'Hasło zostało zmienione. Możesz się teraz zalogować.';
// / 'You have been signed out.'
$GuiAuthText40 = 'Wylogowano.';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'Wylogowano, ponieważ Twoje logowanie zostało użyte gdzie indziej.';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'Serwer nie odpowiedział. Spróbuj ponownie.';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'Odzyskiwanie kont jest na tym serwerze niedostępne.';
// / 'Delete my files'
$GuiAuthText44 = 'Usuwaj moje pliki';
// / 'Never'
$GuiAuthText45 = 'Nigdy';
// / 'After 1 hour'
$GuiAuthText46 = 'Po 1 godzinie';
// / 'After 1 day'
$GuiAuthText47 = 'Po 1 dniu';
// / 'After 1 week'
$GuiAuthText48 = 'Po 1 tygodniu';
// / 'After 30 days'
$GuiAuthText49 = 'Po 30 dniach';
// / 'Save'
$GuiAuthText50 = 'Zapisz';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'Plik jest usuwany, gdy przez tyle czasu pozostaje niezmieniony.';
// / 'Saved.'
$GuiAuthText52 = 'Zapisano.';
// / 'It could not be saved.'
$GuiAuthText53 = 'Nie udało się zapisać.';
// / -----------------------------------------------------------------------------------