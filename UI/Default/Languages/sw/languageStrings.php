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
$CoreError = 'HITILAFU!!! HRConvert2-2, Faili hili haliwezi kushughulikia ombi lako! Tafadhali wasilisha faili lako kwa convertCore.php badala yake!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'Badili Kitu Chochote!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
if (!is_numeric($FileCount)) $FileCount = 'idadi isiyojulikana ya';
$FCPlural1 = '';
$FCPlural2 = ' zako sasa ziko';
if ($FileCount == 1) {
  $FCPlural1 = '';
  $FCPlural2 = ' lako sasa liko'; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'Bofya, Gusa, au Angusha faili hapa ili kupakia.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'Lugha';
// / 'Color'
$GuiSelectorText2 = 'Rangi';
// / 'Interface'
$GuiSelectorText3 = 'Kiolesura';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'Onyesha chaguo za lugha, rangi na kiolesura';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'Kigeuzi, Kichujaji, na Kikandamizaji cha Faili Mtandaoni';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com\'>HRConvert2</a> by <a href=\'https://github.com\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = $ApplicationName.' inatokana na programu ya wavuti ya chanzo huru <a href=\'https://github.com\'>HRConvert2</a> iliyoundwa na <a href=\'https://github.com\'>Zelon88</a> ambayo hubadilisha faili bila kufuatilia watumiaji kwenye mtandao au kukiuka hakimiliki yako.';
// / 'More Info ...'
$Gui1Text3 = 'Maelezo Zaidi ...';
// / 'Less Info ...'
$Gui1Text4 = 'Maelezo Machache ...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'Data zote zinazotolewa na mtumiaji hufutwa kiotomatiki, kwa hivyo huna haja ya kuwa na wasiwasi kuhusu kupoteza taarifa zako za kibinafsi au mali unapotumia huduma zetu.';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'Kwa sasa '.$ApplicationName.' inasaidia miundo ya faili tofauti '.$SupportedFormatCount.', ikijumuisha nyaraka, lahajakazi, picha, vyombo vya habari, mifano ya 3D, michoro ya CAD, faili za vekta, kumbukumbu, picha za diski, na zaidi.';
// / 'View Supported Formats ...'
$Gui1Text7 = 'Angalia Miundo Inayoungwa Mkono ...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'Ficha Miundo Inayoungwa Mkono ...';
// / 'Supported Formats'
$Gui1Text9 = 'Miundo Inayoungwa Mkono';
// / 'Audio Formats'
$Gui1Text10 = 'Miundo ya Sauti';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'Inasaidia viwango maalum vya bitrate.';
// / 'Video Formats'
$Gui1Text12 = 'Miundo ya Video';
// / 'Stream Formats'
$Gui1Text13 = 'Miundo ya Kutiririsha';
// / 'Document Formats'
$Gui1Text14 = 'Miundo ya Nyaraka';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'Miundo ya Lahajakazi';
// / 'Presentation Formats'
$Gui1Text16 = 'Miundo ya Wasilisho';
// / 'Archive Formats'
$Gui1Text17 = 'Miundo ya Kumbukumbu';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'Inaweza kubadilisha kati ya miundo roshani ya kumbukumbu na miundo ya picha za diski.';
// / 'Image Formats'
$Gui1Text19 = 'Miundo ya Picha';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'Inaweza kubadilisha picha za nyaraka kuwa miundo ya nyaraka.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'Inasaidia kubadilisha ukubwa na kuzungusha.';
// / '3D Model Formats'
$Gui1Text22 = 'Miundo ya Mifano ya 3D';
// / 'Drawing Formats'
$Gui1Text23 = 'Miundo ya Michoro';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'Inaweza kubadilisha miundo ya michoro kuwa miundo ya picha.';
// / 'OCR Support'
$Gui1Text25 = 'Usaidizi wa OCR';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'Uendeshaji wa OCR unasaidia miundo ifuatayo ya kuingiza...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'Uendeshaji wa OCR unasaidia miundo ifuatayo ya kutoa...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'Chagua faili kwa kubofya, kugusa, au kuziangusha kwenye kisanduku hapa chini.';
// / 'Continue ...'
$Gui1Text29 = 'Endelea ...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'Inaweza kubadilisha miundo ya kutiririsha kuwa miundo ya video.';
// / 'Subtitle Formats'
$Gui1Text31 = 'Miundo ya Manukuu';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'Miundo ya OpenSCAD';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'Inatoa chanzo cha OpenSCAD kuwa miundo ya mfano wa 3D.';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'Marejeleo ya faili ndani ya vyanzo vilivyopakuliwa huondolewa isipokuwa seva inaruhusu kuzitatua.';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'Futa faili zote zilizopakiwa na uanze kipindi kipya?';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'Anza Upya';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'Onyesha Upya';
// / 'Data Formats'
$Gui1Text38 = 'Miundo ya Data';
// / 'Email Formats'
$Gui1Text39 = 'Miundo ya Barua Pepe';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'Inaweza kufuatilia picha na kuzigeuza kuwa michoro ya vekta.';
// / 'Graph Formats'
$Gui1Text41 = 'Miundo ya Grafu';
// / 'Vector Formats'
$Gui1Text42 = 'Miundo ya Vekta';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'Chaguzi za Kubadilisha Faili';
// / 'Download'
$Gui2Text5 = 'Pakua';
// / 'Share'
$Gui2Text6 = 'Shiriki';
// / 'Close Share Options'
$Gui2Text7 = 'Funga Chaguzi za Kushiriki';
// / 'Virus Scan'
$Gui2Text8 = 'Uchanganuzi wa Virusi';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'Funga Chaguzi za Uchanganuzi wa Virusi';
// / 'Archive'
$Gui2Text10 = 'Hifadhi Kumbukumbu';
// / 'Close Archive Options'
$Gui2Text11 = 'Funga Chaguzi za Hifadhi ya Kumbukumbu';
// / 'OCR'
$Gui2Text12 = 'OCR';
// / 'Close OCR Options'
$Gui2Text13 = 'Funga Chaguzi za OCR';
// / 'Convert'
$Gui2Text14 = 'Badilisha';
// / 'Close Convert Options'
$Gui2Text15 = 'Funga Chaguzi za Kubadilisha';
// / 'Archive This File'
$Gui2Text16 = 'Hifadhi Faili Hili kwenye Kumbukumbu';
// / 'Specify Filename: '
$Gui2Text17 = 'Taja Jina la Faili: ';
// / 'Format'
$Gui2Text18 = 'Muundo';
// / 'Share This File'
$Gui2Text23 = 'Shiriki Faili Hili';
// / 'Link Status: '
$Gui2Text24 = 'Hali ya Kiungo: ';
// / 'Not Generated'
$Gui2Text25 = 'Haijaundwa';
// / 'Generated'
$Gui2Text26 = 'Imeundwa';
// / 'Clipboard Status: '
$Gui2Text27 = 'Hali ya Ubao wa Nakala: ';
// / 'Copied'
$Gui2Text28 = 'Imenakiliwa';
// / 'File Link: '
$Gui2Text29 = 'Kiungo cha Faili: ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = 'Umepakia '.$FileCount.' faili halali'.$FCPlural1.' kwenye '.$ApplicationName.'.';
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = 'Faili'.$FCPlural2.' tayari kubadilishwa kwa kutumia chaguzi hapa chini.';
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'Unda Kiungo & Nakili kwenye Ubao wa Nakala';
// / 'Generate Link'
$Gui2Text33 = 'Unda Kiungo';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'Changanua Faili Hili kwa Ajili ya Virusi';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'Changanua Faili kwa ScanCore';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'Changanua Faili kwa ClamAV';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'Changanua Faili kwa ScanCore & ClamAV';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'Fanya Utambuzi wa herufi kwa Njia ya Macho Kwenye Faili Hili';
// / 'Method'
$Gui2Text39 = 'Njia';
// / 'Simple'
$Gui2Text40 = 'Rahisi';
// / 'Advanced'
$Gui2Text41 = 'Iliyobobea';
// / 'Convert This Archive'
$Gui2Text42 = 'Badilisha Kumbukumbu Hii';
// / 'Convert This Document'
$Gui2Text43 = 'Badilisha Nyaraka Hii';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'Badilisha Lahajakazi Hii';
// / 'Convert This Audio'
$Gui2Text45 = 'Badilisha Sauti Hii';
// / 'Convert This Video'
$Gui2Text46 = 'Badilisha Video Hii';
// / 'Convert This Stream'
$Gui2Text47 = 'Badilisha Mtiririko Huu';
// / 'Convert This 3D Model'
$Gui2Text48 = 'Badilisha Mfano Huu wa 3D';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'Badilisha Mchoro Huu wa Kiufundi au Faili ya Vekta';
// / 'Convert This Image'
$Gui2Text50 = 'Badilisha Picha Hii';
// / 'Archive File'
$Gui2Text51 = 'Hifadhi Faili kwenye Kumbukumbu';
// / 'Convert Into Document'
$Gui2Text52 = 'Badilisha Kuwa Nyaraka';
// / 'Archive Files'
$Gui2Text53 = 'Hifadhi Faili kwenye Kumbukumbu';
// / 'Convert Document'
$Gui2Text54 = 'Badilisha Nyaraka';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'Badilisha Lahajakazi';
// / 'Convert Presentation'
$Gui2Text56 = 'Badilisha Wasilisho';
// / 'Convert Audio'
$Gui2Text57 = 'Badilisha Sauti';
// / 'Convert Video'
$Gui2Text58 = 'Badilisha Video';
// / 'Convert Stream'
$Gui2Text59 = 'Badilisha Mtiririko';
// / 'Convert Model'
$Gui2Text60 = 'Badilisha Mfano';
// / 'Convert Drawing'
$Gui2Text61 = 'Badilisha Mchoro';
// / 'Convert Image'
$Gui2Text62 = 'Badilisha Picha';
// / 'Width & Height'
$Gui2Text64 = 'Upana & Urefu: ';
// / 'Rotate: '
$Gui2Text65 = 'Zungusha: ';
// / 'Bitrate: '
$Gui2Text66 = 'Bitrate: ';
// / 'Delete'
$Gui2Text67 = 'Futa';
// / 'Close Delete Options'
$Gui2Text68 = 'Funga Chaguzi za Kufuta';
// / 'Delete This File'
$Gui2Text69 = 'Futa Faili Hili';
// / 'Confirm Delete'
$Gui2Text70 = 'Thibitisha Kufuta';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'Haiwezi kubadilisha faili hili! Jaribu kubadilisha jina.';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'Haiwezi kufanya uchanganuzi wa virusi kwenye faili hili!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'Kiungo cha Faili Kimenakiliwa kwenye Ubao wa Nakala!';
// / 'Operation Failed!'
$Gui2Text74 = 'Uendeshaji Umeshindwa!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'Badilisha Manukuu Haya';
// / 'Convert Subtitles'
$Gui2Text76 = 'Badilisha Manukuu';
// / 'Convert This Presentation'
$Gui2Text77 = 'Badilisha Wasilisho Hili';
// / 'Convert This XPS File'
$Gui2Text78 = 'Badilisha Faili Hili la XPS';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'Toa Mfano Huu wa OpenSCAD';
// / 'Render Model'
$Gui2Text80 = 'Toa Mfano';
// / 'Convert This E-Book'
$Gui2Text81 = 'Badilisha Kitabu Hiki Cha Kielektroniki';
// / 'Convert E-Book'
$Gui2Text82 = 'Badilisha Kitabu Cha Kielektroniki';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'URL ya chanzo cha orodha, inahitajika tu ikiwa orodha inatumia njia za jamaa';
// / 'Download A File From A URL'
$Gui2Text84 = 'Pakua faili kutoka URL';
// / 'Fetch'
$Gui2Text85 = 'Leta';
// / 'Identify'
$Gui2Text86 = 'Tambua';
// / 'Close Identify Options'
$Gui2Text87 = 'Funga Chaguzi za Utambuzi';
// / 'Identify This File'
$Gui2Text88 = 'Tambua Faili Hili';
// / 'Size: '
$Gui2Text89 = 'Ukubwa: ';
// / 'Modified: '
$Gui2Text90 = 'Ilibadilishwa: ';
// / 'Type: '
$Gui2Text91 = 'Aina: ';
// / 'MIME Type: '
$Gui2Text92 = 'Aina ya MIME: ';
// / 'Character Set: '
$Gui2Text93 = 'Seti ya Herufi: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'Kiendelezi Kinalingana na Maudhui: ';
// / 'Details: '
$Gui2Text95 = 'Maelezo: ';
// / 'Notes: '
$Gui2Text96 = 'Vidokezo: ';
// / 'Save report as file'
$Gui2Text97 = 'Hifadhi ripoti kama faili';
// / 'Yes'
$Gui2Text100 = 'Ndiyo';
// / 'No'
$Gui2Text101 = 'Hapana';
// / 'Unknown'
$Gui2Text102 = 'Haijulikani';
// / 'Cannot identify this file!'
$Gui2Text103 = 'Haiwezi kutambua faili hili!';
// / 'Sort By: '
$Gui2Text104 = 'Panga Kwa: ';
// / 'Name'
$Gui2Text105 = 'Jina';
// / 'Size'
$Gui2Text106 = 'Ukubwa';
// / 'Date'
$Gui2Text107 = 'Tarehe';
// / 'Type'
$Gui2Text108 = 'Aina';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'Chagua';
// / 'Select All'
$Gui2Text110 = 'Chagua Zote';
// / 'Select None'
$Gui2Text111 = 'Ondoa Uteuzi Wote';
// / 'Select By Type'
$Gui2Text112 = 'Chagua Kwa Aina';
// / 'Selected: '
$Gui2Text113 = 'Zilizochaguliwa: ';
// / 'Documents'
$Gui2Text114 = 'Nyaraka';
// / 'Spreadsheets'
$Gui2Text115 = 'Lahajedwali';
// / 'Presentations'
$Gui2Text116 = 'Mawasilisho';
// / 'Images'
$Gui2Text117 = 'Picha';
// / 'Audio'
$Gui2Text118 = 'Sauti';
// / 'Video'
$Gui2Text119 = 'Video';
// / 'Archives'
$Gui2Text120 = 'Kumbukumbu';
// / 'E-Books'
$Gui2Text121 = 'Vitabu vya Kielektroniki';
// / '3D Models'
$Gui2Text122 = 'Mifano ya 3D';
// / 'Drawings'
$Gui2Text123 = 'Michoro';
// / 'Vector Images'
$Gui2Text124 = 'Picha za Vekta';
// / 'Subtitles'
$Gui2Text125 = 'Manukuu';
// / 'OpenSCAD Files'
$Gui2Text126 = 'Faili za OpenSCAD';
// / 'Streams'
$Gui2Text127 = 'Faili za Kutiririsha';
// / 'Workflows'
$Gui2Text128 = 'Mitiririko ya Kazi';
// / 'Selected Files'
$Gui2Text129 = 'Faili Zilizochaguliwa';
// / 'Select files in the list below.'
$Gui2Text130 = 'Chagua faili kwenye orodha iliyo hapa chini.';
// / 'Select By Name: '
$Gui2Text131 = 'Chagua Kwa Jina: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = 'Tumia * na ? kama herufi mbadala, au andika usemi wa kawaida kati ya mikwaju.';
// / 'Workflow'
$Gui2Text133 = 'Mtiririko wa Kazi';
// / 'Choose a workflow'
$Gui2Text134 = 'Chagua mtiririko wa kazi';
// / 'Run'
$Gui2Text135 = 'Endesha';
// / 'Stop'
$Gui2Text136 = 'Simamisha';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'Faili zilizochaguliwa zinazoweza kutumika: {fit} kati ya {count}.';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'Hatua {step} kati ya {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'Faili {done} kati ya {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'Inasubiri seva.';
// / 'Starting.'
$Gui2Text141 = 'Inaanza.';
// / 'Finished.'
$Gui2Text142 = 'Imekamilika.';
// / 'Stopping.'
$Gui2Text143 = 'Inasimama.';
// / 'Stopped.'
$Gui2Text144 = 'Imesimamishwa.';
// / 'Files made: '
$Gui2Text145 = 'Faili zilizoundwa: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'Mitiririko ya kazi haipatikani kwenye seva hii.';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'Hakuna mitiririko ya kazi iliyosakinishwa kwenye seva hii.';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'Mtiririko huo wa kazi haupatikani tena.';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'Hakuna faili kati ya zilizochaguliwa inayoweza kutumiwa na mtiririko huu wa kazi.';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'Faili nyingi mno zimechaguliwa kwa mtiririko mmoja wa kazi.';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'Seva ina shughuli nyingi. Jaribu tena baada ya dakika chache.';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'Mtiririko wa kazi tayari unaendeshwa katika kipindi hiki.';
// / 'The workflow could not be started.'
$Gui2Text153 = 'Mtiririko wa kazi haukuweza kuanzishwa.';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'Hatua moja ya mtiririko wa kazi imeshindwa.';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'Virusi vimepatikana, kwa hiyo mtiririko wa kazi umesimamishwa.';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'Muda wa mtiririko wa kazi umeisha.';
// / 'The workflow made too many files.'
$Gui2Text157 = 'Mtiririko wa kazi umeunda faili nyingi mno.';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'Seva ilikuwa na shughuli nyingi mno kumaliza mtiririko wa kazi.';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'Operesheni inayohitajika na mtiririko huu wa kazi haipatikani.';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'Mtiririko wa kazi umesimama bila kutarajiwa.';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'Mikondo ya Uchakataji Inayopatikana';
// / 'Select a pipeline above...'
$Gui2Text162 = 'Chagua mkondo hapo juu...';
// / 'Select Pipeline...'
$Gui2Text163 = 'Chagua Mkondo...';
// / 'Select Files...'
$Gui2Text164 = 'Chagua Faili...';
// / 'Add a step'
$Gui2Text165 = 'Ongeza hatua';
// / 'Options'
$Gui2Text166 = 'Chaguo';
// / 'Back'
$Gui2Text167 = 'Rudi';
// / 'Take: '
$Gui2Text168 = 'Chukua: ';
// / 'the selected files'
$Gui2Text169 = 'faili zilizochaguliwa';
// / 'the files step {step} made'
$Gui2Text170 = 'faili zilizoundwa na hatua {step}';
// / 'each file on its own'
$Gui2Text171 = 'kila faili peke yake';
// / 'all files together'
$Gui2Text172 = 'faili zote pamoja';
// / 'Only these kinds: '
$Gui2Text173 = 'Aina hizi tu: ';
// / 'Only these extensions: '
$Gui2Text174 = 'Viendelezi hivi tu: ';
// / 'Smallest size: '
$Gui2Text175 = 'Ukubwa wa chini: ';
// / 'Largest size: '
$Gui2Text176 = 'Ukubwa wa juu: ';
// / 'In the order they arrive'
$Gui2Text177 = 'Kwa mpangilio zinavyofika';
// / 'all files'
$Gui2Text178 = 'faili zote';
// / 'all {kind}'
$Gui2Text179 = '{kind} zote';
// / 'Width: '
$Gui2Text180 = 'Upana: ';
// / 'Height: '
$Gui2Text181 = 'Urefu: ';
// / 'My workflow'
$Gui2Text182 = 'Mtiririko wangu wa kazi';
// / 'New'
$Gui2Text183 = 'Mpya';
// / 'Import'
$Gui2Text184 = 'Leta';
// / 'Export'
$Gui2Text185 = 'Hamisha';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'Seva hii haiwezi kuendesha mtiririko huu wa kazi.';
// / 'The file could not be read.'
$Gui2Text187 = 'Faili haikuweza kusomwa.';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'Kiunda mtiririko wa kazi hakipatikani kwenye seva hii.';
// / 'Status'
$Gui2Text189 = 'Hali';
// / 'A workflow is running.'
$Gui2Text190 = 'Mtiririko wa kazi unaendeshwa.';
// / 'No workflow is running.'
$Gui2Text191 = 'Hakuna mtiririko wa kazi unaoendeshwa.';
// / 'Extract'
$Gui2Text192 = 'Toa Yaliyomo';
// / 'Close Extract Options'
$Gui2Text193 = 'Funga Chaguzi za Kutoa Yaliyomo';
// / 'Extract This Archive'
$Gui2Text194 = 'Toa Yaliyomo ya Kumbukumbu Hii';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'Kila faili lililomo huongezwa kwenye faili zako, kwa jina lake au jina huru linalofuata.';
// / 'Extract Files'
$Gui2Text196 = 'Toa Faili';
// / 'to {format}'
$Gui2Text197 = 'kuwa {format}';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'Mtiririko huu wa kazi unafuta faili. Faili lililofutwa haliwezi kurejeshwa.';
// / 'Delete & Run'
$Gui2Text199 = 'Futa & Endesha';
// / 'Cancel'
$Gui2Text200 = 'Ghairi';
// / 'Rename'
$Gui2Text201 = 'Badilisha Jina';
// / 'Close Rename Options'
$Gui2Text202 = 'Funga Chaguzi za Kubadilisha Jina';
// / 'Rename This File'
$Gui2Text203 = 'Badilisha Jina la Faili Hili';
// / 'New Name'
$Gui2Text204 = 'Jina Jipya';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'Tumia {name} kwa jina lake la sasa, {n} kwa nafasi yake kati ya faili zilizochaguliwa na {date} kwa tarehe ya leo. Kiendelezi chake kinabaki.';
// / 'Strip Metadata'
$Gui2Text206 = 'Ondoa Metadata';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'Funga Chaguzi za Metadata';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'Ondoa Metadata Kwenye Faili Hili';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'Nakala inaundwa kando yake bila waandishi, mahali, tarehe na programu iliyoliunda. Kinachoonyeshwa kinabaki kama kilivyokuwa.';
// / 'Merge PDFs'
$Gui2Text210 = 'Unganisha PDF';
// / 'Split PDF'
$Gui2Text211 = 'Gawanya PDF';
// / 'Merge Or Split'
$Gui2Text212 = 'Unganisha au Gawanya';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'Funga Chaguzi za Kuunganisha & Kugawanya';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'Unganisha PDF Zilizochaguliwa Kuwa Moja';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'Kurasa zake zinafuatana kwa mpangilio ambao PDF zilichaguliwa.';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'Chagua PDF mbili au zaidi ili kuziunganisha.';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'Unda PDF ya Kila Ukurasa';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'Kila faili lililochaguliwa linafutwa pamoja nalo: faili {count}.';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'Kila faili lililochaguliwa linabadilishwa jina pamoja nalo: faili {count}.';
// / 'Library'
$Gui2Text220 = 'Maktaba';
// / 'from Selected Files'
$Gui2Text221 = 'kutoka Faili Zilizochaguliwa';
// / 'from Step {step}'
$Gui2Text222 = 'kutoka Hatua {step}';
// / 'Preview'
$Gui2Text223 = 'Hakiki';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'Mtiririko wa kazi ukiendeshwa sasa, kila hatua ingechukua:';
// / 'Left out: '
$Gui2Text225 = 'Zilizoachwa: ';
// / 'No files.'
$Gui2Text226 = 'Hakuna faili.';
// / 'every file in the list when it runs'
$Gui2Text227 = 'kila faili kwenye orodha wakati hatua inapoendeshwa';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'Mtiririko huu wa kazi unafuta faili hizi. Faili lililofutwa haliwezi kurejeshwa.';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'Hatua moja ilikuwa na hitilafu, kwa hivyo mtiririko wa kazi ulisimama kabla ya hatua inayofuta faili.';
// / 'Install for all users'
$Gui2Text230 = 'Sakinisha kwa watumiaji wote';
// / 'Description, shown to every user'
$Gui2Text231 = 'Maelezo, yanayoonyeshwa kwa kila mtumiaji';
// / 'Descriptions in other languages'
$Gui2Text232 = 'Maelezo kwa lugha nyingine';
// / 'Stage for root to install'
$Gui2Text233 = 'Andaa kwa ajili ya root kusakinisha';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'Imeandaliwa. Endesha hii kwenye seva kama root ili kuusakinisha kwa kila mtumiaji:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'Unachukua nafasi ya {name} kwa kila mtumiaji.';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'Mtiririko wa kazi haukuweza kuandaliwa.';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'Maelezo moja yana herufi zaidi ya 500, au yana herufi isiyoweza kuonyeshwa.';
// / 'Passed on unchanged: '
$Gui2Text238 = 'Zimepitishwa bila kubadilishwa: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'Zinatiliwa shaka, lakini hazijathibitishwa kuambukizwa: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'Hazijachanganuliwa kikamilifu: ';
// / 'Convert This Data File'
$Gui2Text241 = 'Badilisha Faili Hii ya Data';
// / 'Convert Data File'
$Gui2Text242 = 'Badilisha Faili ya Data';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'Badilisha Nyaraka Hii ya LaTeX';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'Fuatilia Picha Hii Kuwa Mchoro wa Vekta';
// / 'Trace Image'
$Gui2Text245 = 'Fuatilia Picha';
// / 'Convert This Email'
$Gui2Text246 = 'Badilisha Barua Pepe Hii';
// / 'Convert Email'
$Gui2Text247 = 'Badilisha Barua Pepe';
// / 'Convert This Markup Document'
$Gui2Text248 = 'Badilisha Nyaraka Hii ya Markup';
// / 'Data Files'
$Gui2Text249 = 'Faili za Data';
// / 'LaTeX Documents'
$Gui2Text250 = 'Nyaraka za LaTeX';
// / 'Emails'
$Gui2Text251 = 'Barua Pepe';
// / 'Markup Documents'
$Gui2Text252 = 'Nyaraka za Markup';
// / 'Convert This Graph'
$Gui2Text253 = 'Badilisha Grafu Hii';
// / 'Convert Graph'
$Gui2Text254 = 'Badilisha Grafu';
// / 'Graphs'
$Gui2Text255 = 'Grafu';
// / 'Preview'
$Gui2Text256 = 'Onyesho';
// / 'Close Preview Options'
$Gui2Text257 = 'Funga Chaguzi za Onyesho';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'Chora Picha ya Muundo Huu';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'Picha yake huchorwa kando yake, kutoka juu na upande mmoja. Workbench ni ya haraka na rahisi, na Cycles ina mwanga na vivuli, lakini ni polepole zaidi.';
// / 'Renderer'
$Gui2Text260 = 'Kichakataji Picha';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = '{file} imegeuzwa kwa njia ya pili, kwa sababu njia ya kwanza ilishindwa. Huenda ikakosa {lack}.';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = '{file} imegeuzwa kwa njia ya pili, kwa sababu njia ya kwanza ilishindwa. Huenda ikatofautiana na kile njia ya kwanza hutengeneza.';
// / 'the model's animation'
$Gui2Text263 = 'uhuishaji wa modeli';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = '{file} imeambukizwa virusi, kwa hiyo haikugeuzwa.';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = '{file} ina picha au kurasa nyingi kuliko ubadilishaji mmoja unavyokubali. Kiwango cha juu ni {limit}.';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = '{file} inahitaji kumbukumbu zaidi ya ile ambayo seva hii inaruhusu kwa picha moja, kwa hiyo haikugeuzwa.';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = '{file} ni kubwa kuliko faili ambazo seva hii huleta, kwa hiyo sehemu yake ya kwanza tu imehifadhiwa.';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = '{file} haipo tena hapa au haikuweza kutumika, kwa hiyo imeachwa nje.';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'faili zilizopitishwa na hatua {step}';
// / 'Infected: '
$Gui2Text270 = 'Zimeambukizwa virusi: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'Seva hii haikuweza kutengeneza sandbox ambamo zana zake huendeshwa, kwa hiyo ombi hili limekataliwa. Msimamizi wake lazima aanzishe kontena kama README.md inavyosema. Hitilafu {errors}.';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'Seva hii haikuweza kutengeneza sandbox ambamo zana zake huendeshwa, kwa hiyo ombi hili limekataliwa. Msimamizi wake lazima asakinishe au arekebishe Bubblewrap kama README.md inavyosema. Hitilafu {errors}.';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'Hazijachanganuliwa, kwa hiyo hazikupitishwa: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'Kivinjari chako hakiauni unakili kwenye ubao wa nakala!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'Angalia <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Masharti yetu ya Huduma</a> na <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Sera ya Faragha';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'Ingia';
// / 'Sign out'
$GuiAuthText2 = 'Toka';
// / 'Create an account'
$GuiAuthText3 = 'Fungua akaunti';
// / 'Username'
$GuiAuthText4 = 'Jina la mtumiaji';
// / 'Password'
$GuiAuthText5 = 'Nenosiri';
// / 'Email address'
$GuiAuthText6 = 'Anwani ya barua pepe';
// / 'Code'
$GuiAuthText7 = 'Msimbo';
// / 'New password'
$GuiAuthText8 = 'Nenosiri jipya';
// / 'Confirm your account'
$GuiAuthText9 = 'Thibitisha akaunti yako';
// / 'Recover your account'
$GuiAuthText10 = 'Rejesha akaunti yako';
// / 'Choose a new password'
$GuiAuthText11 = 'Chagua nenosiri jipya';
// / 'Send the code again'
$GuiAuthText12 = 'Tuma msimbo tena';
// / 'Forgot your password?'
$GuiAuthText13 = 'Umesahau nenosiri?';
// / 'Have a code?'
$GuiAuthText14 = 'Una msimbo?';
// / 'Back to sign in'
$GuiAuthText15 = 'Rudi kuingia';
// / 'Continue without signing in'
$GuiAuthText16 = 'Endelea bila kuingia';
// / 'Signed in as'
$GuiAuthText17 = 'Umeingia kama';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'Kuingia hakupatikani kwenye seva hii kwa sasa.';
// / 'Confirm'
$GuiAuthText19 = 'Thibitisha';
// / 'Send a code'
$GuiAuthText20 = 'Tuma msimbo';
// / 'Change password'
$GuiAuthText21 = 'Badilisha nenosiri';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'Jina la mtumiaji au nenosiri si sahihi.';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'Majaribio mengi mno. Tafadhali subiri dakika chache kisha ujaribu tena.';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'Kwanza thibitisha akaunti yako kwa msimbo tuliokutumia kwa barua pepe.';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'Akaunti hii haiwezi kuingia. Wasiliana na msimamizi.';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'Akaunti mpya haziwezi kufunguliwa hapa. Wasiliana na msimamizi.';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'Jina la mtumiaji lina herufi, tarakimu, nukta, vistari au vistari vya chini kati ya 3 na 64, na huanza kwa herufi au tarakimu.';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'Jina hilo la mtumiaji limeshachukuliwa. Chagua jingine.';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'Anwani hiyo ya barua pepe haiwezi kutumika.';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'Idadi ndogo kabisa ya herufi za nenosiri:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'Akaunti yako imefunguliwa. Tumekutumia msimbo kwa barua pepe ili kuithibitisha.';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'Akaunti yako imefunguliwa, lakini seva hii haikuweza kukutumia msimbo. Wasiliana na msimamizi.';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'Akaunti yako imefunguliwa. Sasa unaweza kuingia.';
// / 'That code is not right.'
$GuiAuthText34 = 'Msimbo huo si sahihi.';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'Msimbo huo hauwezi kutumika tena. Omba mpya.';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'Akaunti yako imethibitishwa. Sasa unaweza kuingia.';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'Ikiwa akaunti hiyo inasubiri kuthibitishwa, msimbo mpya uko njiani.';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'Ikiwa akaunti hiyo ipo, msimbo uko njiani kwenda kwenye anwani yake ya barua pepe.';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'Nenosiri lako limebadilishwa. Sasa unaweza kuingia.';
// / 'You have been signed out.'
$GuiAuthText40 = 'Umetoka.';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'Umetolewa kwa sababu kuingia kwako kulitumika mahali pengine.';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'Seva haikujibu. Tafadhali jaribu tena.';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'Kurejesha akaunti hakupatikani kwenye seva hii.';
// / 'Delete my files'
$GuiAuthText44 = 'Futa faili zangu';
// / 'Never'
$GuiAuthText45 = 'Kamwe';
// / 'After 1 hour'
$GuiAuthText46 = 'Baada ya saa 1';
// / 'After 1 day'
$GuiAuthText47 = 'Baada ya siku 1';
// / 'After 1 week'
$GuiAuthText48 = 'Baada ya wiki 1';
// / 'After 30 days'
$GuiAuthText49 = 'Baada ya siku 30';
// / 'Save'
$GuiAuthText50 = 'Hifadhi';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'Faili hufutwa mara inapokaa bila kubadilishwa kwa muda huo.';
// / 'Saved.'
$GuiAuthText52 = 'Imehifadhiwa.';
// / 'It could not be saved.'
$GuiAuthText53 = 'Haikuweza kuhifadhiwa.';
// / -----------------------------------------------------------------------------------