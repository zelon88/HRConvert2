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
$GUIDirection = 'rtl';
// / Set the side of the page to float elements to.
$GUIAlignment = 'right';
// / Which end of a dropdown the arrow sits at, as a percentage across the control.
// / This pack knows its own reading direction & is therefore the right place to decide.
// / A reader finishes at the left of a right to left line, so the arrow belongs there.
// / An arrow pinned to the right edge sits at the START of the box in this language &
// / reads as a stray icon rather than as the thing that opens the list.
$SelectArrowSide = ($GUIAlignment === 'right') ? '4%' : '96%';
// / Define an error message to display for if the core has not been loaded.
$CoreError = 'ܦܵܘܕܵܐ!!! HRConvert2-2، ܗܵܢܵܐ ܦܸܬܩܵܐ ܠܹܐ ܡܵܨܹܐ ܕܦܵܠܹܚ ܠܒܵܥܘܼܬܵܘܟ݂ܘܿܢ! ܒܒܵܥܘܼ ܫܲܕܸܪܘܼܢ ܦܸܬܩܵܘܟ݂ܘܿܢ ܠܕܘܼܟܬܵܐ ܕ-convertCore.php ܚܠܵܦ ܗܵܕܹܐ!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'ܫܲܚܠܸܦ ܟܠ ܡܸܢܕܝܼ!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
if (!is_numeric($FileCount)) $FileCount = 'ܡܸܢܝܵܢܵܐ ܠܵܐ ܝܕܝܼܥܵܐ ܕ';
$FCPlural1 = 'ܹܐ ܬܪܝܼܨܹܐ';
$FCPlural2 = 'ܹܐ ܕܝܼܵܘܟ݂ܘܿܢ ܝܼܠܵܗ̇ ܗܕܝܼܪܹܐ ܗܵܫܵܐ';
if ($FileCount == 1) {
  $FCPlural1 = 'ܵܐ ܬܪܝܼܨܵܐ';
  $FCPlural2 = 'ܵܐ ܕܝܼܵܘܟ݂ܘܿܢ ܝܼܠܹܗ ܗܕܝܼܪܵܐ ܗܵܫܵܐ'; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'ܢܩܘܿܫܘܼܢ، ܙܘܼܥܘܼܢ، ܐܵܘ ܐܲܪܡܘܼܢ ܦܸܬܩܹܐ ܠܗܵܪܟܵܐ ܠܡܲܣܩܘܼ.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'ܠܫܢܐ';
// / 'Color'
$GuiSelectorText2 = 'ܓܘܢܐ';
// / 'Interface'
$GuiSelectorText3 = 'ܚܙܘܐ';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'ܚܘܝ ܓܒܝܬܐ ܕܠܫܢܐ ܘܓܘܢܐ ܘܚܙܘܐ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'ܡܫܲܚܠܦܵܢܵܐ، ܡܦܸܩܵܢܵܐ، ܘܡܥܝܼܨܵܢܵܐ ܕܦܸܬܩܹܐ ܒܢܸܘܠܵܐ';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com\'>HRConvert2</a> by <a href=\'https://github.com\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = $ApplicationName.' ܟܹܐ ܡܸܫܬܲܬܸܣ ܥܲܠ ܬܘܼܩܵܢܵܐ ܕܢܸܘܠܵܐ ܕܡܲܥܝܵܢܵܐ ܦܬܝܼܚܵܐ <a href=\'https://github.com\'>HRConvert2</a> ܕܥܒ݂ܝܼܕܵܐ ܝܠܹܗ ܡܸܢ <a href=\'https://github.com\'>Zelon88</a> ܕܟܹܐ ܡܫܲܚܠܸܦ ܦܸܬܩܹܐ ܕܠܵܐ ܥܸܩܒܵܐ ܕܡܦܲܠܚܵܢܹܐ ܒܐܸܣܵܪܵܐ ܐܵܘ ܚܒܵܠܘܼܬܵܐ ܕܩܸܢܝܵܢܵܐ ܪܸܕܝܵܢܵܝܵܐ ܕܝܼܵܘܟ݂ܘܿܢ.';
// / 'More Info ...'
$Gui1Text3 = 'ܝܲܬܝܼܪ ܝܼܕܲܥܬܵܐ ...';
// / 'Less Info ...'
$Gui1Text4 = 'ܒܨܝܼܪ ܝܼܕܲܥܬܵܐ ...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'ܟܠܗܘܿܢ ܢܵܬܘܿܙܹܐ ܕܡܘܼܫܸܛܹܐ ܡܸܢ ܡܦܲܠܚܵܢܵܐ ܟܹܐ ܛܵܠܩܝܼ ܝܵܬܝܼܪܵܐܝܼܬ݂، ܗܵܕܟ݂ܵܐ ܠܵܐ ܙܵܕܸܩ ܠܵܘܟ݂ܘܿܢ ܕܨܵܦܘܼܢ ܥܲܠ ܐܲܒ݂ܕܵܢܵܐ ܕܝܼܕܲܥܬܵܐ ܕܝܼܠܵܢܵܝܬܵܐ ܐܵܘ ܩܸܢܝܵܢܵܐ ܕܝܼܵܘܟ݂ܘܿܢ ܟܲܕ ܡܦܲܠܚܝܼܬܘܿܢ ܬܸܫܡܸܫܬܵܬܹ̈ܐ ܕܝܼܠܲܢ.';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'ܗܵܫܵܐ ܛܲܟ݂ܣܵܐ ܕ-'.$ApplicationName.' ܟܹܐ ܡܣܲܝܸܥ ܠ-'.$SupportedFormatCount.' ܫܘܼܚܠܵܦܹܐ ܡܫܲܚܠܦܹܐ ܕܦܸܬܩܹܐ، ܒܗܸܠܹܝܢ ܟܬܝܼܒ݂ܵܬܹ̈ܐ، ܦܵܬܘܿܪܹܐ ܕܚܘܼܫܒܵܢܵܐ، ܨܘܼܪܵܬܹ̈ܐ، ܡܕܝܵܐ، ܛܘܼܦܸܣܹܐ ܕܬܠܵܬܵܐ ܡܫܘܼܚܝܼܢ، ܪܸܫܡܹܐ ܕ-CAD، ܦܸܬܩܹܐ ܘܩܸܛܘܿܪܝܹܐ، ܓܲܙܹܐ، ܨܘܼܪܵܬܹ̈ܐ ܕܕܝܼܣܩܹܐ، ܘܝܲܬܝܼܪ.';
// / 'View Supported Formats ...'
$Gui1Text7 = 'ܚܙܝܼ ܫܘܼܚܠܵܦܹܐ ܡܣܲܝܥܹܐ ...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'ܛܫܝܼ ܫܘܼܚܠܵܦܹܐ ...';
// / 'Supported Formats'
$Gui1Text9 = 'ܫܘܼܚܠܵܦܹܐ ܡܣܲܝܥܹܐ';
// / 'Audio Formats'
$Gui1Text10 = 'ܫܘܼܚܠܵܦܹܐ ܕܩܵܠܵܐ';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'ܟܹܐ ܡܣܲܝܸܥ ܠܦܸܨܠܵܐ ܕܢܵܬܘܿܙܹܐ (Bitrate) ܕܝܼܠܵܢܵܝܵܐ.';
// / 'Video Formats'
$Gui1Text12 = 'ܫܘܼܚܠܵܦܹܐ ܕܚܸܙܘܵܐ';
// / 'Stream Formats'
$Gui1Text13 = 'ܫܘܼܚܠܵܦܹܐ ܕܪܕܵܝܬܵܐ';
// / 'Document Formats'
$Gui1Text14 = 'ܫܘܼܚܠܵܦܹܐ ܕܟܬܝܼܒ݂ܵܬܹ̈ܐ';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'ܫܘܼܚܠܵܦܹܐ ܕܦܵܬܘܿܪܹܐ ܕܚܘܼܫܒܵܢܵܐ';
// / 'Presentation Formats'
$Gui1Text16 = 'ܫܘܼܚܠܵܦܹܐ ܕܚܘܼܘܵܝܵܐ';
// / 'Archive Formats'
$Gui1Text17 = 'ܫܘܼܚܠܵܦܹܐ ܕܓܲܙܹܐ';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'ܟܹܐ ܡܵܨܹܐ ܠܡܫܲܚܠܘܼܦܹܐ ܒܹܝܢ ܫܘܼܚܠܵܦܹܐ ܕܓܲܙܹܐ ܓܘܼܒܝܹܐ ܘܫܘܼܚܠܵܦܹܐ ܕܨܘܼܪܵܬܹ̈ܐ ܕܕܝܼܣܩܹܐ.';
// / 'Image Formats'
$Gui1Text19 = 'ܫܘܼܚܠܵܦܹܐ ܕܨܘܼܪܬܵܐ';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'ܟܹܐ ܡܵܨܹܐ ܠܡܫܲܚܠܘܼܦܹܐ ܨܘܼܪܵܬܹ̈ܐ ܕܟܬܝܼܒ݂ܵܬܹ̈ܐ ܠܫܘܼܚܠܵܦܹܐ ܕܟܬܝܼܒ݂ܵܬܹ̈ܐ.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'ܟܹܐ ܡܣܲܝܸܥ ܠܫܘܼܚܠܵܦ ܡܫܘܼܚܬܵܐ ܘܚܘܼܕܪܵܐ.';
// / '3D Model Formats'
$Gui1Text22 = 'ܫܘܼܚܠܵܦܹܐ ܕܛܘܼܦܸܣܹܐ ܕܬܠܵܬܵܐ ܡܫܘܼܚܝܼܢ';
// / 'Drawing Formats'
$Gui1Text23 = 'ܫܘܼܚܠܵܦܹܐ ܕܪܸܫܡܵܐ';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'ܟܹܐ ܡܵܨܹܐ ܠܡܫܲܚܠܘܼܦܹܐ ܦܸܬܩܹܐ ܕܪܸܫܡܵܐ ܠܫܘܼܚܠܵܦܹܐ ܕܨܘܼܪܬܵܐ.';
// / 'OCR Support'
$Gui1Text25 = 'ܡܣܲܝܥܵܢܘܼܬܵܐ ܕ-OCR';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'ܦܘܼܠܚܵܢܹܐ ܕ-OCR ܟܹܐ ܡܣܲܝܥܝܼ ܠܫܘܼܚܠܵܦܹܐ ܕܡܲܥܠܬܵܐ ܗܠܹܝܢ...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'ܦܘܼܠܚܵܢܹܐ ܕ-OCR ܟܹܐ ܡܣܲܝܥܝܼ ܠܫܘܼܚܠܵܦܹܐ ܕܡܲܦܩܬܵܐ ܗܠܹܝܢ...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'ܓܒܝܼ ܦܸܬܩܹܐ ܒܢܩܵܫܵܐ، ܙܘܼܥܵܐ، ܐܵܘ ܐܲܪܡܝܼܬܵܐ ܕܝܼܠܹܗܘܿܢ ܠܩܒܘܼܬܵܐ ܕܠܬܸܚܬ.';
// / 'Continue ...'
$Gui1Text29 = 'ܦܘܼܫ ܩܲܕܝܼܡܵܐ ...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'ܟܹܐ ܡܵܨܹܐ ܠܡܫܲܚܠܘܼܦܹܐ ܫܘܼܚܠܵܦܹܐ ܕܪܕܵܝܬܵܐ ܠܫܘܼܚܠܵܦܹܐ ܕܚܸܙܘܵܐ.';
// / 'Subtitle Formats'
$Gui1Text31 = 'ܫܘܼܚܠܵܦܹܐ ܕܟܬܝܼܒ݂ܬܵܐ ܕܠܬܸܚܬ';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'ܫܘܼܚܠܵܦܹܐ ܕ-OpenSCAD';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'ܟܹܐ ܡܥܲܒܸܕ ܡܲܥܝܵܢܵܐ ܕ-OpenSCAD ܠܫܘܼܚܠܵܦܹܐ ܕܛܘܼܦܸܣܵܐ ܕܬܠܵܬܵܐ ܡܫܘܼܚܝܼܢ.';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'ܐܸܣܵܪܹܐ ܕܦܸܬܩܹܐ ܒܓܵܘ ܡܲܥܝܵܢܹܐ ܕܐܲܣܩܘܼ ܟܹܐ ܡܸܫܬܲܩܠܝܼ ܐܸܠܵܐ ܐܸܢ ܫܵܒܸܩ ܡܫܲܡܫܵܢܵܐ ܠܡܸܫܪܵܐ ܐܸܢܘܿܢ.';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'ܛܠܘܿܩ ܟܠܗܘܿܢ ܦܸܬܩܹܐ ܕܐܲܣܩܘܼ ܘܫܲܪܹܐ ܡܵܘܬܒ݂ܵܐ ܚܲܕ݂ܬܵܐ؟';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'ܫܲܪܹܐ ܡܸܢ ܪܹܫܵܐ';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'ܚܲܕܸܬ';
// / 'Data Formats'
$Gui1Text38 = 'ܫܘܼܚܠܵܦܹܐ ܕܕܵܬܵܐ';
// / 'Email Formats'
$Gui1Text39 = 'ܫܘܼܚܠܵܦܹܐ ܕܐܝܼܡܹܝܠ';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'ܟܹܐ ܡܵܨܹܐ ܠܡܫܲܚܠܘܼܦܹܐ ܨܘܼܪܝܵܬܹ̈ܐ ܠܪܸܫܡܹܐ ܕܒܸܩܛܘܿܪ.';
// / 'Graph Formats'
$Gui1Text41 = 'ܫܘܼܚܠܵܦܹܐ ܕܓܪܵܦ';
// / 'Vector Formats'
$Gui1Text42 = 'ܫܘܼܚܠܵܦܹܐ ܕܒܸܩܛܘܿܪ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'ܓܘܼܒܵܝܹܐ ܕܫܘܼܚܠܵܦ ܦܸܬܩܹܐ';
// / 'Download'
$Gui2Text5 = 'ܨܵܚܸܒ';
// / 'Share'
$Gui2Text6 = 'ܫܵܪܸܟ';
// / 'Close Share Options'
$Gui2Text7 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܫܘܼܬܵܦܵܐ';
// / 'Virus Scan'
$Gui2Text8 = 'ܒܨܵܝܬܵܐ ܕܒܝܼܪܘܼܣܹܐ';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܒܨܵܝܬܵܐ ܕܒܝܼܪܘܼܣܹܐ';
// / 'Archive'
$Gui2Text10 = 'ܓܲܙܵܐ';
// / 'Close Archive Options'
$Gui2Text11 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܓܲܙܵܐ';
// / 'OCR'
$Gui2Text12 = 'OCR';
// / 'Close OCR Options'
$Gui2Text13 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕ-OCR';
// / 'Convert'
$Gui2Text14 = 'ܫܲܚܠܸܦ';
// / 'Close Convert Options'
$Gui2Text15 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܫܘܼܚܠܵܦܵܐ';
// / 'Archive This File'
$Gui2Text16 = 'ܓܙܝܼ ܗܵܢܵܐ ܦܸܬܩܵܐ';
// / 'Specify Filename: '
$Gui2Text17 = 'ܚܲܬܸܡ ܫܸܡܵܐ ܕܦܸܬܩܵܐ: ';
// / 'Format'
$Gui2Text18 = 'ܫܘܼܚܠܵܦܵܐ';
// / 'Share This File'
$Gui2Text23 = 'ܫܵܪܸܟ ܗܵܢܵܐ ܦܸܬܩܵܐ';
// / 'Link Status: '
$Gui2Text24 = 'ܐܲܝܟܲܢܵܝܘܼܬܵܐ ܕܐܸܣܵܪܵܐ: ';
// / 'Not Generated'
$Gui2Text25 = 'ܠܵܐ ܒܪܝܼܵܐ';
// / 'Generated'
$Gui2Text26 = 'ܒܪܝܼܵܐ';
// / 'Clipboard Status: '
$Gui2Text27 = 'ܐܲܝܟܲܢܵܝܘܼܬܵܐ ܕܕܲܦܵܐ ܕܢܩܵܫܵܐ: ';
// / 'Copied'
$Gui2Text28 = 'ܡܘܼܥܬܸܩܵܐ';
// / 'File Link: '
$Gui2Text29 = 'ܐܸܣܵܪܵܐ ܕܦܸܬܩܵܐ: ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = 'ܐܲܣܩܘܼܬܘܿܢ '.$FileCount.' ܦܸܬܩܵܐ'.$FCPlural1.' ܠ- '.$ApplicationName.'.';
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = 'ܦܸܬܩܵܐ'.$FCPlural2.' ܠܡܫܲܚܠܘܼܦܹܐ ܒܝܲܕ ܓܘܼܒܵܝܹܐ ܕܠܬܸܚܬ.';
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'ܒܪܝܼ ܐܸܣܵܪܵܐ ܘܲܐܥܬܸܩ ܠܕܲܦܵܐ ܕܢܩܵܫܵܐ';
// / 'Generate Link'
$Gui2Text33 = 'ܒܪܝܼ ܐܸܣܵܪܵܐ';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'ܒܨܝܼ ܗܵܢܵܐ ܦܸܬܩܵܐ ܠܒܝܼܪܘܼܣܹܐ';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'ܒܨܝܼ ܦܸܬܩܵܐ ܒܝܲܕ ScanCore';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'ܒܨܝܼ ܦܸܬܩܵܐ ܒܝܲܕ ClamAV';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'ܒܨܝܼ ܦܸܬܩܵܐ ܒܝܲܕ ScanCore ܘ-ClamAV';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'ܥܒܸܕ ܝܵܕܥܵܢܘܼܬܵܐ ܕܐܵܬܘܵܬܹ̈ܐ (OCR) ܥܲܠ ܗܵܢܵܐ ܦܸܬܩܵܐ';
// / 'Method'
$Gui2Text39 = 'ܐܘܼܪܚܵܐ';
// / 'Simple'
$Gui2Text40 = 'ܦܫܝܼܛܬܵܐ';
// / 'Advanced'
$Gui2Text41 = 'ܡܛܲܘܲܪܬܵܐ';
// / 'Convert This Archive'
$Gui2Text42 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܓܲܙܵܐ';
// / 'Convert This Document'
$Gui2Text43 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܟܬܝܼܒ݂ܬܵܐ';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܦܵܬܘܿܪܵܐ ܕܚܘܼܫܒܵܢܵܐ';
// / 'Convert This Audio'
$Gui2Text45 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܩܵܠܵܐ';
// / 'Convert This Video'
$Gui2Text46 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܚܸܙܘܵܐ';
// / 'Convert This Stream'
$Gui2Text47 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܪܕܵܝܬܵܐ';
// / 'Convert This 3D Model'
$Gui2Text48 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܛܘܼܦܸܣܵܐ ܕܬܠܵܬܵܐ ܡܫܘܼܚܝܼܢ';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܪܸܫܡܵܐ ܝܕܲܥܬܢܵܝܵܐ ܐܵܘ ܦܸܬܩܵܐ ܘܩܛܘܿܪܝܵܐ';
// / 'Convert This Image'
$Gui2Text50 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܨܘܼܪܬܵܐ';
// / 'Archive File'
$Gui2Text51 = 'ܓܙܝܼ ܦܸܬܩܵܐ';
// / 'Convert Into Document'
$Gui2Text52 = 'ܫܲܚܠܸܦ ܠܟܬܝܼܒ݂ܬܵܐ';
// / 'Archive Files'
$Gui2Text53 = 'ܓܙܝܼ ܦܸܬܩܹܐ';
// / 'Convert Document'
$Gui2Text54 = 'ܫܲܚܠܸܦ ܟܬܝܼܒ݂ܬܵܐ';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'ܫܲܚܠܸܦ ܦܵܬܘܿܪܵܐ ܕܚܘܼܫܒܵܢܵܐ';
// / 'Convert Presentation'
$Gui2Text56 = 'ܫܲܚܠܸܦ ܚܘܼܘܵܝܵܐ';
// / 'Convert Audio'
$Gui2Text57 = 'ܫܲܚܠܸܦ ܩܵܠܵܐ';
// / 'Convert Video'
$Gui2Text58 = 'ܫܲܚܠܸܦ ܚܸܙܘܵܐ';
// / 'Convert Stream'
$Gui2Text59 = 'ܫܲܚܠܸܦ ܪܕܵܝܬܵܐ';
// / 'Convert Model'
$Gui2Text60 = 'ܫܲܚܠܸܦ ܛܘܼܦܸܣܵܐ';
// / 'Convert Drawing'
$Gui2Text61 = 'ܫܲܚܠܸܦ ܪܸܫܡܵܐ';
// / 'Convert Image'
$Gui2Text62 = 'ܫܲܚܠܸܦ ܨܘܼܪܬܵܐ';
// / 'Width & Height'
$Gui2Text64 = 'ܦܸܬܘܵܐ ܘܪܵܡܘܼܬܵܐ: ';
// / 'Rotate: '
$Gui2Text65 = 'ܚܕܸܪ: ';
// / 'Bitrate: '
$Gui2Text66 = 'ܦܸܨܠܵܐ ܕܢܵܬܘܿܙܹܐ: ';
// / 'Delete'
$Gui2Text67 = 'ܛܠܘܿܩ';
// / 'Close Delete Options'
$Gui2Text68 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܛܠܵܩܵܐ';
// / 'Delete This File'
$Gui2Text69 = 'ܛܠܘܿܩ ܗܵܢܵܐ ܦܸܬܩܵܐ';
// / 'Confirm Delete'
$Gui2Text70 = 'ܚܲܬܸܡ ܛܠܵܩܵܐ';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'ܠܹܐ ܡܵܨܹܐ ܠܡܫܲܚܠܘܼܦܹܐ ܗܵܢܵܐ ܦܸܬܩܵܐ! ܓܪܘܼܒ ܫܲܚܠܸܦ ܫܸܡܵܐ.';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'ܠܹܐ ܡܵܨܹܐ ܠܡܸܥܒܲܕ ܒܨܵܝܬܵܐ ܕܒܝܼܪܘܼܣܹܐ ܥܲܠ ܗܵܢܵܐ ܦܸܬܩܵܐ!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'ܐܸܣܵܪܵܐ ܕܦܸܬܩܵܐ ܡܘܼܥܬܸܩܵܐ ܝܠܹܗ ܠܕܲܦܵܐ ܕܢܩܵܫܵܐ!';
// / 'Operation Failed!'
$Gui2Text74 = 'ܦܘܼܠܚܵܢܵܐ ܚܪܸܒ݂ܠܹܗ!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'ܫܲܚܠܸܦ ܟܬܝܼܒ݂ܬܵܐ ܕܠܬܸܚܬ ܗܠܹܝܢ';
// / 'Convert Subtitles'
$Gui2Text76 = 'ܫܲܚܠܸܦ ܟܬܝܼܒ݂ܬܵܐ ܕܠܬܸܚܬ';
// / 'Convert This Presentation'
$Gui2Text77 = 'ܫܲܚܠܸܦ ܚܘܼܘܵܝܵܐ ܗܵܢܵܐ';
// / 'Convert This XPS File'
$Gui2Text78 = 'ܫܲܚܠܸܦ ܦܸܬܩܵܐ ܕ-XPS ܗܵܢܵܐ';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'ܥܒܸܕ ܛܘܼܦܸܣܵܐ ܕ-OpenSCAD ܗܵܢܵܐ';
// / 'Render Model'
$Gui2Text80 = 'ܥܒܸܕ ܛܘܼܦܸܣܵܐ';
// / 'Convert This E-Book'
$Gui2Text81 = 'ܫܲܚܠܸܦ ܐܵܗܵܐ ܟܬܵܒ݂ܵܐ ܐܸܠܸܩܛܪܘܿܢܵܝܵܐ';
// / 'Convert E-Book'
$Gui2Text82 = 'ܫܲܚܠܸܦ ܟܬܵܒ݂ܵܐ ܐܸܠܸܩܛܪܘܿܢܵܝܵܐ';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'ܐܘܪܚܐ ܕܡܒܘܥܐ ܕܠܝܣܬܐ، ܣܢܝܩܐ ܐܢ ܠܝܣܬܐ ܟܡܚܫܚܐ ܐܘܪܚܬܐ ܢܣܝܒܬܐ';
// / 'Download A File From A URL'
$Gui2Text84 = 'ܡܚܬ ܦܝܠܐ ܡܢ ܐܘܪܚܐ';
// / 'Fetch'
$Gui2Text85 = 'ܡܝܬܐ';
// / 'Identify'
$Gui2Text86 = 'ܦܪܘܿܫ';
// / 'Close Identify Options'
$Gui2Text87 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܦܘܼܪܫܵܢܵܐ';
// / 'Identify This File'
$Gui2Text88 = 'ܦܪܘܿܫ ܗܵܢܵܐ ܦܸܬܩܵܐ';
// / 'Size: '
$Gui2Text89 = 'ܪܲܒ݂ܘܼܬܵܐ: ';
// / 'Modified: '
$Gui2Text90 = 'ܫܘܼܚܠܵܦܵܐ ܚܪܵܝܵܐ: ';
// / 'Type: '
$Gui2Text91 = 'ܐܕ݂ܫܵܐ: ';
// / 'MIME Type: '
$Gui2Text92 = 'ܐܕ݂ܫܵܐ ܕ-MIME: ';
// / 'Character Set: '
$Gui2Text93 = 'ܛܘܼܟܵܣܵܐ ܕܐܵܬ݂ܘܵܬܹ̈ܐ: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'ܫܘܼܠܵܡܵܐ ܕܫܸܡܵܐ ܫܵܘܝܵܐ ܠܡܸܕܸܡ ܕܒܓܵܘܹܗ: ';
// / 'Details: '
$Gui2Text95 = 'ܦܘܼܫܵܩܹ̈ܐ: ';
// / 'Notes: '
$Gui2Text96 = 'ܥܘܼܗܕܵܢܹ̈ܐ: ';
// / 'Save report as file'
$Gui2Text97 = 'ܢܛܘܿܪ ܡܘܼܕܥܵܢܘܼܬܵܐ ܐܲܝܟ ܦܸܬܩܵܐ';
// / 'Yes'
$Gui2Text100 = 'ܐܝܼܢ';
// / 'No'
$Gui2Text101 = 'ܠܵܐ';
// / 'Unknown'
$Gui2Text102 = 'ܠܵܐ ܝܼܕܝܼܥܵܐ';
// / 'Cannot identify this file!'
$Gui2Text103 = 'ܠܹܐ ܡܵܨܹܐ ܠܡܲܦܪܘܼܫܹܐ ܗܵܢܵܐ ܦܸܬܩܵܐ!';
// / 'Sort By: '
$Gui2Text104 = 'ܛܲܟܸܣ ܒܝܲܕ: ';
// / 'Name'
$Gui2Text105 = 'ܫܸܡܵܐ';
// / 'Size'
$Gui2Text106 = 'ܪܲܒ݂ܘܼܬܵܐ';
// / 'Date'
$Gui2Text107 = 'ܙܲܒ݂ܢܵܐ';
// / 'Type'
$Gui2Text108 = 'ܐܕ݂ܫܵܐ';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'ܓܒܝܼ';
// / 'Select All'
$Gui2Text110 = 'ܓܒܝܼ ܟܠ';
// / 'Select None'
$Gui2Text111 = 'ܛܠܘܿܩ ܓܒܝܼܬܵܐ';
// / 'Select By Type'
$Gui2Text112 = 'ܓܒܝܼ ܒܝܲܕ ܐܕ݂ܫܵܐ';
// / 'Selected: '
$Gui2Text113 = 'ܓܒܝܼܹܐ: ';
// / 'Documents'
$Gui2Text114 = 'ܟܬܝܼܒ݂ܵܬܹ̈ܐ';
// / 'Spreadsheets'
$Gui2Text115 = 'ܦܵܬܘܿܪܹܐ ܕܚܘܼܫܒܵܢܵܐ';
// / 'Presentations'
$Gui2Text116 = 'ܚܘܼܘܵܝܹܐ';
// / 'Images'
$Gui2Text117 = 'ܨܘܼܪܝܵܬܹ̈ܐ';
// / 'Audio'
$Gui2Text118 = 'ܩܵܠܵܐ';
// / 'Video'
$Gui2Text119 = 'ܚܸܙܘܵܐ';
// / 'Archives'
$Gui2Text120 = 'ܓܲܙܹܐ';
// / 'E-Books'
$Gui2Text121 = 'ܟܬܵܒ݂ܹܐ ܐܸܠܸܩܛܪܘܿܢܵܝܹܐ';
// / '3D Models'
$Gui2Text122 = 'ܛܘܼܦܸܣܹܐ ܕܬܠܵܬܵܐ ܡܫܘܼܚܝܼܢ';
// / 'Drawings'
$Gui2Text123 = 'ܪܸܫܡܹܐ';
// / 'Vector Images'
$Gui2Text124 = 'ܨܘܼܪܝܵܬܹ̈ܐ ܕܒܸܩܛܘܿܪ';
// / 'Subtitles'
$Gui2Text125 = 'ܟܬܝܼܒ݂ܬܵܐ ܕܠܬܸܚܬ';
// / 'OpenSCAD Files'
$Gui2Text126 = 'ܦܸܬܩܹܐ ܕ-OpenSCAD';
// / 'Streams'
$Gui2Text127 = 'ܪܕܵܝܵܬ݂ܵܐ';
// / 'Workflows'
$Gui2Text128 = 'ܡܲܪܕܝܵܬ݂ܵܐ ܕܦܘܼܠܚܵܢܵܐ';
// / 'Selected Files'
$Gui2Text129 = 'ܦܸܬܩܹܐ ܓܒܝܼܹܐ';
// / 'Select files in the list below.'
$Gui2Text130 = 'ܓܒܝܼ ܦܸܬܩܹܐ ܒܪܫܝܼܡܬܵܐ ܕܠܬܸܚܬ.';
// / 'Select By Name: '
$Gui2Text131 = 'ܓܒܝܼ ܒܝܲܕ ܫܸܡܵܐ: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = 'ܦܠܘܿܚ ܒ- * ܘ- ? ܐܲܝܟ ܐܵܬ݂ܘܵܬܹ̈ܐ ܕܚܘܼܠܵܦܵܐ، ܐܵܘ ܟܬܘܿܒ݂ ܡܲܡܠܵܐ ܩܵܢܘܿܢܵܝܵܐ (regex) ܒܲܝܢܵܬ ܬܪܹܝܢ ܣܲܪܛܹܐ ܣܡܝܼܟܹܐ.';
// / 'Workflow'
$Gui2Text133 = 'ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ';
// / 'Choose a workflow'
$Gui2Text134 = 'ܓܒܝܼ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ';
// / 'Run'
$Gui2Text135 = 'ܫܲܪܹܐ';
// / 'Stop'
$Gui2Text136 = 'ܟܠܝܼ';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'ܦܸܬܩܹܐ ܓܒܝܼܹܐ ܕܡܵܨܝܼ ܠܡܸܬܦܲܠܚܘܼ: {fit} ܡܸܢ {count}.';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'ܕܲܪܓܵܐ {step} ܡܸܢ {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'ܦܸܬܩܵܐ {done} ܡܸܢ {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'ܟܹܐ ܣܲܟܘܿܝܹܐ ܠܡܫܲܡܫܵܢܵܐ.';
// / 'Starting.'
$Gui2Text141 = 'ܟܹܐ ܫܲܪܹܐ.';
// / 'Finished.'
$Gui2Text142 = 'ܫܠܸܡ.';
// / 'Stopping.'
$Gui2Text143 = 'ܟܹܐ ܟܵܠܹܐ.';
// / 'Stopped.'
$Gui2Text144 = 'ܟܠܹܐ.';
// / 'Files made: '
$Gui2Text145 = 'ܦܸܬܩܹܐ ܕܥܒܝܼܕܹܐ: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'ܡܲܪܕܝܵܬ݂ܵܐ ܕܦܘܼܠܚܵܢܵܐ ܠܵܐ ܝܢܵܐ ܡܛܲܝܒܹܐ ܥܲܠ ܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ.';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'ܠܲܝܬ ܡܲܪܕܝܵܬ݂ܵܐ ܕܦܘܼܠܚܵܢܵܐ ܡܲܩܝܼܡܹܐ ܥܲܠ ܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ.';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'ܗܵܝ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܠܵܐ ܝܠܵܗ̇ ܡܛܲܝܒܬܵܐ ܒܬܲܪ ܗܵܕܵܐ.';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'ܚܲܕ ܡܸܢ ܦܸܬܩܹܐ ܓܒܝܼܹܐ ܠܵܐ ܡܵܨܹܐ ܠܡܸܬܦܲܠܚܘܼܬܹܐ ܒܗܵܕܹܐ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ.';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'ܦܸܬܩܹܐ ܓܒܝܼܹܐ ܣܲܓܝܼܐܹܐ ܝܢܵܐ ܛܲܒ ܩܵܐ ܚܕܵܐ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ.';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'ܡܫܲܡܫܵܢܵܐ ܛܪܝܼܕܵܐ ܝܠܹܗ. ܓܪܘܼܒ ܐܚܪܹܢ ܒܬܲܪ ܩܲܠܝܼܠ ܩܛܝܼܢܹܐ.';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'ܚܕܵܐ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܟܹܐ ܪܵܗܛܵܐ ܒܗܵܢܵܐ ܡܵܘܬܒ݂ܵܐ.';
// / 'The workflow could not be started.'
$Gui2Text153 = 'ܠܵܐ ܡܨܹܐ ܠܡܫܲܪܝܵܐ ܠܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ.';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'ܚܲܕ ܕܲܪܓܵܐ ܕܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܚܪܸܒ݂ܠܹܗ.';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'ܒܝܼܪܘܼܣ ܐܸܫܬܟܲܚ، ܡܸܛܠ ܗܵܕܹܐ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܟܠܝܼܠܵܗ̇.';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'ܙܲܒ݂ܢܵܐ ܕܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܚܠܸܨܠܹܗ.';
// / 'The workflow made too many files.'
$Gui2Text157 = 'ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܥܒ݂ܸܕܠܵܗ̇ ܦܸܬܩܹܐ ܣܲܓܝܼܐܹܐ ܛܲܒ.';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'ܡܫܲܡܫܵܢܵܐ ܛܪܝܼܕܵܐ ܝܘܵܐ ܛܲܒ ܩܵܐ ܡܫܲܠܡܘܼܬܵܐ ܕܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ.';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'ܦܘܼܠܚܵܢܵܐ ܕܣܢܝܼܩܵܐ ܠܹܗ ܗܵܕܹܐ ܡܲܪܕܝܼܬܵܐ ܠܵܐ ܝܠܹܗ ܡܛܲܝܒܵܐ.';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܟܠܝܼܠܵܗ̇ ܕܠܵܐ ܣܘܼܟܵܝܵܐ.';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'ܩܲܢܝܹܐ ܕܐܝܼܬ';
// / 'Select a pipeline above...'
$Gui2Text162 = 'ܓܒܝܼ ܩܲܢܝܵܐ ܠܥܸܠ...';
// / 'Select Pipeline...'
$Gui2Text163 = 'ܓܒܝܼ ܩܲܢܝܵܐ...';
// / 'Select Files...'
$Gui2Text164 = 'ܓܒܝܼ ܦܸܬܩܹܐ...';
// / 'Add a step'
$Gui2Text165 = 'ܐܵܘܣܸܦ ܕܲܪܓܵܐ';
// / 'Options'
$Gui2Text166 = 'ܓܒܝܼܵܬܹ̈ܐ';
// / 'Back'
$Gui2Text167 = 'ܠܒܸܣܬܪܵܐ';
// / 'Take: '
$Gui2Text168 = 'ܫܩܘܿܠ: ';
// / 'the selected files'
$Gui2Text169 = 'ܦܸܬܩܹܐ ܓܒܝܼܹܐ';
// / 'the files step {step} made'
$Gui2Text170 = 'ܦܸܬܩܹܐ ܕܥܒ݂ܸܕܠܹܗ ܕܲܪܓܵܐ {step}';
// / 'each file on its own'
$Gui2Text171 = 'ܟܠ ܦܸܬܩܵܐ ܒܓܵܢܹܗ';
// / 'all files together'
$Gui2Text172 = 'ܟܠ ܦܸܬܩܹܐ ܐܲܟ݂ܚܕܵܐ';
// / 'Only these kinds: '
$Gui2Text173 = 'ܗܵܠܝܼܢ ܐܕ݂ܫܹܐ ܒܲܣ: ';
// / 'Only these extensions: '
$Gui2Text174 = 'ܗܵܠܝܼܢ ܐܘܼܪܟܵܢܹܐ ܒܲܣ: ';
// / 'Smallest size: '
$Gui2Text175 = 'ܪܲܒܘܼܬܵܐ ܙܥܘܿܪܬܵܐ: ';
// / 'Largest size: '
$Gui2Text176 = 'ܪܲܒܘܼܬܵܐ ܪܲܒܬܵܐ: ';
// / 'In the order they arrive'
$Gui2Text177 = 'ܐܲܝܟ ܛܲܟ݂ܣܵܐ ܕܡܵܛܝܼ';
// / 'all files'
$Gui2Text178 = 'ܟܠ ܦܸܬܩܹܐ';
// / 'all {kind}'
$Gui2Text179 = 'ܟܠ {kind}';
// / 'Width: '
$Gui2Text180 = 'ܦܸܬܘܵܐ: ';
// / 'Height: '
$Gui2Text181 = 'ܪܵܡܘܼܬܵܐ: ';
// / 'My workflow'
$Gui2Text182 = 'ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܕܝܼܝܼ';
// / 'New'
$Gui2Text183 = 'ܚܲܕܬܵܐ';
// / 'Import'
$Gui2Text184 = 'ܡܲܥܠܵܢܘܼܬܵܐ';
// / 'Export'
$Gui2Text185 = 'ܡܲܦܩܵܢܘܼܬܵܐ';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'ܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ ܠܵܐ ܡܵܨܹܐ ܠܡܲܪܗܵܛܵܐ ܠܗܵܕܹܐ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ.';
// / 'The file could not be read.'
$Gui2Text187 = 'ܦܸܬܩܵܐ ܠܵܐ ܡܨܹܐ ܠܡܸܬܩܪܵܝܵܐ.';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'ܒܵܢܝܵܐ ܕܡܲܪܕܝܵܬ݂ܵܐ ܕܦܘܼܠܚܵܢܵܐ ܠܵܐ ܝܠܹܗ ܡܛܲܝܒܵܐ ܥܲܠ ܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ.';
// / 'Status'
$Gui2Text189 = 'ܚܵܠܵܐ';
// / 'A workflow is running.'
$Gui2Text190 = 'ܚܕܵܐ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܟܹܐ ܪܵܗܛܵܐ.';
// / 'No workflow is running.'
$Gui2Text191 = 'ܠܲܝܬ݂ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܕܪܵܗܛܵܐ.';
// / 'Extract'
$Gui2Text192 = 'ܐܲܦܸܩ';
// / 'Close Extract Options'
$Gui2Text193 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܡܲܦܩܵܢܘܼܬܵܐ';
// / 'Extract This Archive'
$Gui2Text194 = 'ܐܲܦܸܩ ܗܵܢܵܐ ܓܲܙܵܐ';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'ܟܠ ܦܸܬܩܵܐ ܕܐܝܼܬ݂ ܒܓܵܘܹܗ ܡܸܬܬܲܘܣܸܦ ܠܦܸܬܩܹ̈ܐ ܕܝܼܘܼܟ݂ ܒܫܡܹܗ ܕܝܼܠܹܗ ܝܲܢ ܒܫܡܵܐ ܚܹܐܪܵܐ ܕܒܵܬ݂ܪܹܗ.';
// / 'Extract Files'
$Gui2Text196 = 'ܐܲܦܸܩ ܦܸܬܩܹ̈ܐ';
// / 'to {format}'
$Gui2Text197 = 'ܠܘܵܬ݂ {format}';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'ܗܵܕܹܐ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܛܵܠܩܵܐ ܦܸܬܩܹܐ. ܦܸܬܩܵܐ ܛܠܝܼܩܵܐ ܠܵܐ ܡܵܨܹܐ ܕܗܵܦܹܟ݂.';
// / 'Delete & Run'
$Gui2Text199 = 'ܛܠܘܿܩ ܘܲܪܗܘܿܛ';
// / 'Cancel'
$Gui2Text200 = 'ܒܲܛܸܠ';
// / 'Rename'
$Gui2Text201 = 'ܫܲܚܠܸܦ ܫܸܡܵܐ';
// / 'Close Rename Options'
$Gui2Text202 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܫܘܼܚܠܵܦ ܫܸܡܵܐ';
// / 'Rename This File'
$Gui2Text203 = 'ܫܲܚܠܸܦ ܫܸܡܵܐ ܕܗܵܢܵܐ ܦܸܬܩܵܐ';
// / 'New Name'
$Gui2Text204 = 'ܫܸܡܵܐ ܚܲܕܬܵܐ';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'ܦܲܠܸܚ {name} ܠܫܸܡܵܐ ܕܐܝܼܬܠܹܗ، {n} ܠܕܘܼܟܬܹܗ ܒܝܼܢܵܬ ܦܸܬܩܹܐ ܓܒܝܼܹܐ ܘ {date} ܠܬܵܐܪܝܼܟ݂ ܕܐܝܼܕܵܐ ܝܵܘܡܵܐ. ܫܘܼܓܵܪܹܗ ܦܵܐܹܫ ܐܲܝܟ ܕܐܝܼܬܠܹܗ.';
// / 'Strip Metadata'
$Gui2Text206 = 'ܫܩܘܿܠ ܡܝܼܛܵܕܵܬܵܐ';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܡܝܼܛܵܕܵܬܵܐ';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'ܫܩܘܿܠ ܡܝܼܛܵܕܵܬܵܐ ܡܸܢ ܗܵܢܵܐ ܦܸܬܩܵܐ';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'ܢܘܼܣܚܵܐ ܒܵܪܹܐ ܥܲܠ ܓܸܢܒܹܗ ܕܠܵܐ ܟܵܬܘܿܒܹ̈ܐ، ܕܘܼܟܵܝܵܬܵܐ، ܬܵܐܪܝܼܟ݂ܹܐ ܘܡܲܢܓܢܘܿܢܘܼܬܵܐ ܕܒܪܹܐ ܠܹܗ. ܡܵܐ ܕܡܲܚܙܹܐ ܦܵܐܹܫ ܐܲܝܟ ܕܐܝܼܬܠܹܗ.';
// / 'Merge PDFs'
$Gui2Text210 = 'ܚܲܒܸܫ ܦܸܬܩܹܐ ܕPDF';
// / 'Split PDF'
$Gui2Text211 = 'ܦܲܠܸܓ PDF';
// / 'Merge Or Split'
$Gui2Text212 = 'ܚܲܒܸܫ ܐܵܘ ܦܲܠܸܓ';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܚܒܵܫܵܐ ܘܦܠܵܓܵܐ';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'ܚܲܒܸܫ ܦܸܬܩܹܐ ܕPDF ܓܒܝܼܹܐ ܠܚܲܕ';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'ܦܲܬܵܬܹܐ ܕܝܼܠܗܘܿܢ ܐܵܬܝܵܐ ܚܲܕ ܒܵܬ݂ܪ ܚܲܕ ܐܲܝܟ ܛܘܼܟܵܣܵܐ ܕܓܒܹܐ ܠܗܘܿܢ.';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'ܓܒܝܼ ܬܪܹܝܢ ܐܵܘ ܒܘܼܫ ܦܸܬܩܹܐ ܕPDF ܕܚܲܒܫܸܬ ܠܗܘܿܢ.';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'ܥܒܸܕ ܚܲܕ PDF ܡܸܢ ܟܠ ܦܲܬܵܐ';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'ܟܠ ܦܸܬܩܵܐ ܓܒܝܼܵܐ ܛܵܠܸܩ ܥܲܡܹܗ: {count}.';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'ܫܸܡܵܐ ܕܟܠ ܦܸܬܩܵܐ ܓܒܝܼܵܐ ܡܫܲܚܠܸܦ ܥܲܡܹܗ: {count}.';
// / 'Library'
$Gui2Text220 = 'ܒܹܝܬ݂ ܟܬܵܒ݂ܹܐ';
// / 'from Selected Files'
$Gui2Text221 = 'ܡܸܢ ܦܸܬܩܹܐ ܓܒܝܼܹܐ';
// / 'from Step {step}'
$Gui2Text222 = 'ܡܸܢ ܕܲܪܓܵܐ {step}';
// / 'Preview'
$Gui2Text223 = 'ܚܙܵܝܬܵܐ ܩܲܕܡܵܝܬܵܐ';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'ܐܸܢ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܫܵܪܝܵܐ ܗܵܫܵܐ، ܟܠ ܕܲܪܓܵܐ ܒܸܕ ܫܵܩܹܠ:';
// / 'Left out: '
$Gui2Text225 = 'ܫܒ݂ܝܼܩܹܐ: ';
// / 'No files.'
$Gui2Text226 = 'ܠܲܝܬ ܦܸܬܩܹܐ.';
// / 'every file in the list when it runs'
$Gui2Text227 = 'ܟܠ ܦܸܬܩܵܐ ܕܒܓܵܘ ܣܸܕܪܵܐ ܐܝܼܡܲܢ ܕܕܲܪܓܵܐ ܫܵܪܹܐ';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'ܗܵܕܹܐ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܛܵܠܩܵܐ ܗܵܢܝܼ ܦܸܬܩܹܐ. ܦܸܬܩܵܐ ܛܠܝܼܩܵܐ ܠܵܐ ܡܵܨܹܐ ܕܗܵܦܹܟ݂.';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'ܚܲܕ ܕܲܪܓܵܐ ܗܘܵܘ ܠܹܗ ܦܘܼܕܵܢܹ̈ܐ، ܡܸܛܠ ܗܵܕܹܐ ܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ ܟܠܝܼܠܵܗ̇ ܩܵܕܡ ܕܲܪܓܵܐ ܕܛܵܠܹܩ ܦܸܬܩܹܐ.';
// / 'Install for all users'
$Gui2Text230 = 'ܐܲܩܝܼܡ ܠܟܠ ܡܲܦܠܚܵܢܹ̈ܐ';
// / 'Description, shown to every user'
$Gui2Text231 = 'ܬܘܼܪܓܵܡܵܐ، ܕܡܸܬܚܙܹܐ ܠܟܠ ܡܲܦܠܚܵܢܵܐ';
// / 'Descriptions in other languages'
$Gui2Text232 = 'ܬܘܼܪܓܵܡܹ̈ܐ ܒܠܫܵܢܹ̈ܐ ܐܚܪܹ̈ܢܹܐ';
// / 'Stage for root to install'
$Gui2Text233 = 'ܛܲܝܸܒ ܕ root ܢܲܩܝܼܡ';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'ܡܛܲܝܒܵܐ ܝܠܵܗ̇. ܥܒܸܕ ܗܵܕܹܐ ܥܲܠ ܡܫܲܡܫܵܢܵܐ ܐܲܝܟ root ܕܡܲܩܝܼܡܹܬ ܠܵܗ̇ ܠܟܠ ܡܲܦܠܚܵܢܵܐ:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'ܗܵܕܹܐ ܫܵܩܠܵܐ ܕܘܼܟ݂ܬܵܐ ܕ{name} ܠܟܠ ܡܲܦܠܚܵܢܵܐ.';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'ܠܵܐ ܡܨܹܐ ܠܛܲܝܵܒܵܐ ܠܡܲܪܕܝܼܬܵܐ ܕܦܘܼܠܚܵܢܵܐ.';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'ܚܲܕ ܬܘܼܪܓܵܡܵܐ ܝܼܪܝܼܟ݂ ܝܠܹܗ ܡܢ 500 ܐܵܬܘܵܬܹܐ، ܐܵܘ ܐܝܼܬ ܒܹܗ ܐܵܬܘܵܬܵܐ ܕܠܵܐ ܡܵܨܝܵܐ ܠܡܸܬܚܙܵܝܵܐ.';
// / 'Passed on unchanged: '
$Gui2Text238 = 'ܫܕܝܼܪܹ̈ܐ ܕܠܵܐ ܫܘܼܚܠܵܦܵܐ: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'ܚܫܝܼܕܹ̈ܐ، ܐܸܠܵܐ ܠܵܐ ܫܪܝܼܪܵܐ ܝܠܵܗ̇ ܕܐܝܼܬ ܒܝܼܪܘܼܣ ܒܓܵܘܲܝܗܘܿܢ: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'ܠܵܐ ܒܚܝܼܢܹ̈ܐ ܓܡܝܼܪܵܐܝܼܬ݂: ';
// / 'Convert This Data File'
$Gui2Text241 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܦܸܬܩܵܐ ܕܕܵܬܵܐ';
// / 'Convert Data File'
$Gui2Text242 = 'ܫܲܚܠܸܦ ܦܸܬܩܵܐ ܕܕܵܬܵܐ';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܟܬܝܼܒ݂ܬܵܐ ܕ-LaTeX';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܨܘܼܪܬܵܐ ܠܪܸܫܡܵܐ ܕܒܸܩܛܘܿܪ';
// / 'Trace Image'
$Gui2Text245 = 'ܫܲܚܠܸܦ ܨܘܼܪܬܵܐ ܠܒܸܩܛܘܿܪ';
// / 'Convert This Email'
$Gui2Text246 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܐܝܼܡܹܝܠ';
// / 'Convert Email'
$Gui2Text247 = 'ܫܲܚܠܸܦ ܐܝܼܡܹܝܠ';
// / 'Convert This Markup Document'
$Gui2Text248 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܟܬܝܼܒ݂ܬܵܐ ܕ-Markup';
// / 'Data Files'
$Gui2Text249 = 'ܦܸܬܩܹܐ ܕܕܵܬܵܐ';
// / 'LaTeX Documents'
$Gui2Text250 = 'ܟܬܝܼܒ݂ܵܬܹ̈ܐ ܕ-LaTeX';
// / 'Emails'
$Gui2Text251 = 'ܐܝܼܡܹܝܠܹ̈ܐ';
// / 'Markup Documents'
$Gui2Text252 = 'ܟܬܝܼܒ݂ܵܬܹ̈ܐ ܕ-Markup';
// / 'Convert This Graph'
$Gui2Text253 = 'ܫܲܚܠܸܦ ܗܵܢܵܐ ܓܪܵܦ';
// / 'Convert Graph'
$Gui2Text254 = 'ܫܲܚܠܸܦ ܓܪܵܦ';
// / 'Graphs'
$Gui2Text255 = 'ܓܪܵܦܹ̈ܐ';
// / 'Preview'
$Gui2Text256 = 'ܚܙܵܝܬܵܐ ܩܲܕܡܵܝܬܵܐ';
// / 'Close Preview Options'
$Gui2Text257 = 'ܐܲܚܸܕ ܓܘܼܒܵܝܹܐ ܕܚܙܵܝܬܵܐ ܩܲܕܡܵܝܬܵܐ';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'ܨܘܼܪ ܨܘܼܪܬܵܐ ܕܗܵܢܵܐ ܛܘܼܦܣܵܐ';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'ܨܘܼܪܬܹܗ ܡܸܬܨܵܝܪܵܐ ܥܲܠ ܓܸܢܒܹܗ، ܡܸܢ ܠܥܸܠ ܘܡܸܢ ܓܸܢܒܵܐ. Workbench ܩܲܠܝܼܠܵܐ ܘܦܫܝܼܛܵܐ ܝܠܹܗ، ܘCycles ܢܘܼܗܪܵܐ ܘܛܸܠܵܠܵܐ ܐܝܼܬܠܹܗ، ܐܸܠܵܐ ܝܲܩܝܼܪܵܐ ܝܠܹܗ.';
// / 'Renderer'
$Gui2Text260 = 'ܡܲܥܒܕܵܢܵܐ ܕܨܘܼܪܬܵܐ';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = '{file} ܐܸܫܬܲܚܠܲܦ ܒܐܘܼܪܚܵܐ ܬܪܲܝܵܢܬܵܐ، ܣܵܒܵܒ ܐܘܼܪܚܵܐ ܩܲܕܡܵܝܬܵܐ ܠܵܐ ܡܨܹܐܠܵܗ̇. ܡܨܹܐ ܕܚܲܣܝܼܪܵܐ ܝܠܵܗ̇ ܡܸܢ {lack}.';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = '{file} ܐܸܫܬܲܚܠܲܦ ܒܐܘܼܪܚܵܐ ܬܪܲܝܵܢܬܵܐ، ܣܵܒܵܒ ܐܘܼܪܚܵܐ ܩܲܕܡܵܝܬܵܐ ܠܵܐ ܡܨܹܐܠܵܗ̇. ܡܨܹܐ ܕܦܪܝܼܫܵܐ ܝܠܵܗ̇ ܡܸܢ ܡܵܐ ܕܐܘܼܪܚܵܐ ܩܲܕܡܵܝܬܵܐ ܥܵܒ݂ܕܵܐ.';
// / 'the model's animation'
$Gui2Text263 = 'ܙܘܼܥܵܐ ܕܛܘܼܦܸܣܵܐ';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = '{file} ܐܝܼܬ ܒܓܵܘܹܗ ܒܝܼܪܘܼܣ، ܡܸܛܠ ܗܵܕܹܐ ܠܵܐ ܐܸܫܬܲܚܠܲܦ.';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = '{file} ܐܝܼܬ ܒܓܵܘܹܗ ܨܘܼܪܝܵܬܹ̈ܐ ܐܵܘ ܦܲܬܵܬܹܐ ܝܲܬܝܼܪ ܡܸܢ ܡܵܐ ܕܩܵܒܸܠ ܚܲܕ ܫܘܼܚܠܵܦܵܐ. ܬܚܘܼܡܵܐ ܝܠܹܗ {limit}.';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = '{file} ܣܢܝܼܩܵܐ ܝܠܹܗ ܥܲܠ ܥܘܼܗܕܵܢܵܐ ܝܲܬܝܼܪ ܡܸܢ ܡܵܐ ܕܫܵܒܸܩ ܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ ܠܚܕܵܐ ܨܘܼܪܬܵܐ، ܡܸܛܠ ܗܵܕܹܐ ܠܵܐ ܐܸܫܬܲܚܠܲܦ.';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = '{file} ܪܲܒܵܐ ܝܠܹܗ ܝܲܬܝܼܪ ܡܸܢ ܡܵܐ ܕܡܲܚܸܬ ܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ، ܡܸܛܠ ܗܵܕܹܐ ܐܸܬܢܛܲܪ ܡܸܢܹܗ ܐܲܚܟ݂ܝܼ ܡܢܵܬܵܐ ܩܲܕܡܵܝܬܵܐ.';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = '{file} ܠܵܐ ܝܠܹܗ ܗܵܪܟܵܐ ܒܬܲܪ ܗܵܕܵܐ ܐܵܘ ܠܵܐ ܡܨܹܐ ܠܡܸܬܦܲܠܚܘܼ، ܡܸܛܠ ܗܵܕܹܐ ܦܝܼܫܠܹܗ ܫܒ݂ܝܼܩܵܐ.';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'ܦܸܬܩܹܐ ܫܕܝܼܪܹ̈ܐ ܡܸܢ ܕܲܪܓܵܐ {step}';
// / 'Infected: '
$Gui2Text270 = 'ܐܝܼܬ ܒܝܼܪܘܼܣ ܒܓܵܘܲܝܗܘܿܢ: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'ܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ ܠܵܐ ܡܨܹܐ ܠܹܗ ܕܒܵܢܹܐ ܠܗܿܘ sandbox ܕܡܵܐܢܹ̈ܐ ܕܝܼܠܹܗ ܦܵܠܚܝܼ ܒܓܵܘܹܗ، ܡܸܛܠ ܗܵܕܹܐ ܠܵܐ ܐܸܬܩܲܒܲܠ. ܙܵܕܹܩ ܠܡܲܕܒܪܵܢܵܐ ܕܫܲܪܹܐ ܠܗܿܘ container ܐܲܝܟ݂ ܕܐܵܡܹܪ README.md. ܦܘܼܕܵܢܵܐ {errors}.';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'ܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ ܠܵܐ ܡܨܹܐ ܠܹܗ ܕܒܵܢܹܐ ܠܗܿܘ sandbox ܕܡܵܐܢܹ̈ܐ ܕܝܼܠܹܗ ܦܵܠܚܝܼ ܒܓܵܘܹܗ، ܡܸܛܠ ܗܵܕܹܐ ܠܵܐ ܐܸܬܩܲܒܲܠ. ܙܵܕܹܩ ܠܡܲܕܒܪܵܢܵܐ ܕܡܲܬܸܒ ܐܵܘ ܬܲܩܸܢ ܠ Bubblewrap ܐܲܝܟ݂ ܕܐܵܡܹܪ README.md. ܦܘܼܕܵܢܵܐ {errors}.';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'ܠܵܐ ܒܚܝܼܢܹ̈ܐ، ܡܸܛܠ ܗܵܕܹܐ ܠܵܐ ܫܕܝܼܪܹ̈ܐ: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'ܠܵܘܚܵܐ ܕܚܙܵܝܬܵܐ ܕܝܼܵܘܟ݂ܘܿܢ ܠܹܐ ܡܣܲܝܥܵܐ ܠܐܸܥܬܵܩܵܐ ܠܕܲܦܵܐ ܕܢܩܵܫܵܐ!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'ܚܙܝܼ <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>ܩܝܵܡܹܐ ܕܬܸܫܡܸܫܬܵܐ</a> ܘ<a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>ܕܝܼܠܵܢܵܝܘܼܬܵܐ ܕܦܘܼܪܩܵܢܵܐ</a> ܕܝܼܠܲܢ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'ܥܘܿܠ';
// / 'Sign out'
$GuiAuthText2 = 'ܦܘܿܩ';
// / 'Create an account'
$GuiAuthText3 = 'ܒܪܝܼ ܚܘܼܫܒܵܢܵܐ';
// / 'Username'
$GuiAuthText4 = 'ܫܸܡܵܐ ܕܡܲܦܠܚܵܢܵܐ';
// / 'Password'
$GuiAuthText5 = 'ܡܸܠܬܵܐ ܕܥܘܼܒܵܪܵܐ';
// / 'Email address'
$GuiAuthText6 = 'ܡܘܼܢܥܵܐ ܕܐܝܼܡܹܝܠ';
// / 'Code'
$GuiAuthText7 = 'ܪܸܡܙܵܐ';
// / 'New password'
$GuiAuthText8 = 'ܡܸܠܬܵܐ ܕܥܘܼܒܵܪܵܐ ܚܕܲܬܬܵܐ';
// / 'Confirm your account'
$GuiAuthText9 = 'ܚܲܬܸܡ ܚܘܼܫܒܵܢܘܼܟ݂';
// / 'Recover your account'
$GuiAuthText10 = 'ܦܲܢܝܼ ܚܘܼܫܒܵܢܘܼܟ݂';
// / 'Choose a new password'
$GuiAuthText11 = 'ܓܒܝܼ ܡܸܠܬܵܐ ܕܥܘܼܒܵܪܵܐ ܚܕܲܬܬܵܐ';
// / 'Send the code again'
$GuiAuthText12 = 'ܫܲܕܪ ܪܸܡܙܵܐ ܐܚܪܹܢ ܓܵܗ̇ܵܐ';
// / 'Forgot your password?'
$GuiAuthText13 = 'ܡܸܠܬܵܐ ܕܥܘܼܒܵܪܵܐ ܡܲܛܥܝܼܠܘܼܟ݂ ܝܠܵܗ̇؟';
// / 'Have a code?'
$GuiAuthText14 = 'ܐܝܼܬ ܠܘܼܟ݂ ܪܸܡܙܵܐ؟';
// / 'Back to sign in'
$GuiAuthText15 = 'ܕܥܘܿܪ ܠܥܘܼܠܵܐ';
// / 'Continue without signing in'
$GuiAuthText16 = 'ܡܲܫܸܟ ܕܠܵܐ ܥܘܼܠܵܐ';
// / 'Signed in as'
$GuiAuthText17 = 'ܥܠܝܼܠܵܐ ܐܲܝܟ';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'ܥܘܼܠܵܐ ܠܵܐ ܝܠܹܗ ܡܵܨܝܵܐ ܒܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ ܗܵܫܵܐ.';
// / 'Confirm'
$GuiAuthText19 = 'ܚܲܬܸܡ';
// / 'Send a code'
$GuiAuthText20 = 'ܫܲܕܪ ܪܸܡܙܵܐ';
// / 'Change password'
$GuiAuthText21 = 'ܫܲܚܠܸܦ ܡܸܠܬܵܐ ܕܥܘܼܒܵܪܵܐ';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'ܫܸܡܵܐ ܕܡܲܦܠܚܵܢܵܐ ܐܵܘ ܡܸܠܬܵܐ ܕܥܘܼܒܵܪܵܐ ܠܵܐ ܝܠܵܗ̇ ܬܪܝܼܨܬܵܐ.';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'ܣܲܓܝܼ ܢܸܣܝܘܿܢܹܐ. ܓܪܘܼܒ ܐܚܪܹܢ ܒܬܲܪ ܩܲܠܝܼܠ ܩܛܝܼܢܹܐ.';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'ܩܲܕܡܵܝܵܐ ܚܲܬܸܡ ܚܘܼܫܒܵܢܘܼܟ݂ ܒܪܸܡܙܵܐ ܕܫܲܕܪܲܚ ܠܘܼܟ݂ ܒܐܝܼܡܹܝܠ.';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'ܗܵܢܵܐ ܚܘܼܫܒܵܢܵܐ ܠܵܐ ܡܵܨܹܐ ܥܵܐܹܠ. ܡܲܚܒܸܪ ܥܲܡ ܡܲܕܒܪܵܢܵܐ.';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'ܚܘܼܫܒܵܢܹܐ ܚܕܲܬܹܐ ܠܵܐ ܡܵܨܝܼ ܕܡܸܬܒܪܹܝܢ ܗܵܪܟܵܐ. ܡܲܚܒܸܪ ܥܲܡ ܡܲܕܒܪܵܢܵܐ.';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'ܫܸܡܵܐ ܕܡܲܦܠܚܵܢܵܐ ܐܝܼܬ ܒܹܗ ܡܼܢ 3 ܗܲܠ 64 ܐܵܬܘܵܬܹܐ، ܡܸܢܝܵܢܹܐ، ܢܘܼܩܙܹܐ، ܣܲܪܛܹܐ ܐܵܘ ܣܲܪܛܹܐ ܬܚܵܝܹܐ، ܘܫܵܪܹܐ ܒܐܵܬܵܐ ܐܵܘ ܒܡܸܢܝܵܢܵܐ.';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'ܗܵܢܵܐ ܫܸܡܵܐ ܕܡܲܦܠܚܵܢܵܐ ܫܩܝܼܠܵܐ ܝܠܹܗ. ܓܒܝܼ ܚܲܕ ܐܚܹܪܹܢܵܐ.';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'ܗܵܢܵܐ ܡܘܼܢܥܵܐ ܕܐܝܼܡܹܝܠ ܠܵܐ ܡܵܨܹܐ ܕܡܸܬܦܲܠܚ.';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'ܡܸܢܝܵܢܵܐ ܙܥܘܿܪܵܐ ܕܐܵܬܘܵܬܹܐ ܕܡܸܠܬܵܐ ܕܥܘܼܒܵܪܵܐ:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'ܚܘܼܫܒܵܢܘܼܟ݂ ܒܪܹܐ ܠܹܗ. ܫܲܕܪܲܚ ܠܘܼܟ݂ ܪܸܡܙܵܐ ܒܐܝܼܡܹܝܠ ܕܚܲܬܡܲܬ ܠܹܗ.';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'ܚܘܼܫܒܵܢܘܼܟ݂ ܒܪܹܐ ܠܹܗ، ܐܵܢܵܐ ܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ ܠܵܐ ܡܨܹܐ ܠܹܗ ܕܫܵܕܹܪ ܠܘܼܟ݂ ܪܸܡܙܵܐ. ܡܲܚܒܸܪ ܥܲܡ ܡܲܕܒܪܵܢܵܐ.';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'ܚܘܼܫܒܵܢܘܼܟ݂ ܒܪܹܐ ܠܹܗ. ܗܵܫܵܐ ܡܵܨܹܬ ܥܵܐܹܠܵܬ.';
// / 'That code is not right.'
$GuiAuthText34 = 'ܗܵܢܵܐ ܪܸܡܙܵܐ ܠܵܐ ܝܠܹܗ ܬܪܝܼܨܵܐ.';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'ܗܵܢܵܐ ܪܸܡܙܵܐ ܠܵܐ ܡܵܨܹܐ ܕܡܸܬܦܲܠܚ ܐܚܪܹܢ. ܒܥܝܼ ܚܲܕ ܚܕܲܬܵܐ.';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'ܚܘܼܫܒܵܢܘܼܟ݂ ܚܬܝܼܡܵܐ ܝܠܹܗ. ܗܵܫܵܐ ܡܵܨܹܬ ܥܵܐܹܠܵܬ.';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'ܐܸܢ ܗܵܘ ܚܘܼܫܒܵܢܵܐ ܡܲܣܟܹܐ ܝܠܹܗ ܠܚܘܼܬܵܡܵܐ، ܪܸܡܙܵܐ ܚܕܲܬܵܐ ܒܐܘܼܪܚܵܐ ܝܠܹܗ.';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'ܐܸܢ ܗܵܘ ܚܘܼܫܒܵܢܵܐ ܐܝܼܬܵܘܗܝ، ܪܸܡܙܵܐ ܒܐܘܼܪܚܵܐ ܝܠܹܗ ܠܡܘܼܢܥܵܐ ܕܐܝܼܡܹܝܠ ܕܝܼܠܹܗ.';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'ܡܸܠܬܵܐ ܕܥܘܼܒܵܪܵܐ ܕܝܼܠܘܼܟ݂ ܫܚܝܼܠܦܵܐ ܝܠܵܗ̇. ܗܵܫܵܐ ܡܵܨܹܬ ܥܵܐܹܠܵܬ.';
// / 'You have been signed out.'
$GuiAuthText40 = 'ܦܸܩܠܘܼܟ݂.';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'ܦܸܩܠܘܼܟ݂، ܣܵܒܵܒ ܥܘܼܠܵܐ ܕܝܼܠܘܼܟ݂ ܦܠܝܼܚܵܐ ܝܠܹܗ ܒܕܘܼܟܬܵܐ ܐܚܹܪܬܵܐ.';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'ܡܫܲܡܫܵܢܵܐ ܠܵܐ ܡܘܼܦܢܝܼ ܠܹܗ. ܓܪܘܼܒ ܐܚܪܹܢ.';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'ܦܘܼܢܵܝܵܐ ܕܚܘܼܫܒܵܢܵܐ ܠܵܐ ܝܠܹܗ ܡܵܨܝܵܐ ܒܗܵܢܵܐ ܡܫܲܡܫܵܢܵܐ.';
// / 'Delete my files'
$GuiAuthText44 = 'ܛܠܘܿܩ ܦܸܬܩܹ̈ܐ ܕܝܼܝܼ';
// / 'Never'
$GuiAuthText45 = 'ܚܲܕ݂ ܓ݂ܵܗܵܐ ܠܵܐ';
// / 'After 1 hour'
$GuiAuthText46 = 'ܒܵܬ݂ܲܪ ܚܲܕ݂ ܫܵܥܬ݂ܵܐ';
// / 'After 1 day'
$GuiAuthText47 = 'ܒܵܬ݂ܲܪ ܚܲܕ݂ ܝܵܘܡܵܐ';
// / 'After 1 week'
$GuiAuthText48 = 'ܒܵܬ݂ܲܪ ܚܲܕ݂ ܫܵܒ݂ܘܿܥܵܐ';
// / 'After 30 days'
$GuiAuthText49 = 'ܒܵܬ݂ܲܪ 30 ܝܵܘܡܵܢܹ̈ܐ';
// / 'Save'
$GuiAuthText50 = 'ܢܛܘܿܪ';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'ܦܸܬܩܵܐ ܛܠܝܼܩܵܐ ܗܵܘܹܐ ܐܸܡܲܢ ܕܦܝܼܫܵܐ ܝܠܹܗ ܕܠܵܐ ܫܘܼܚܠܵܦܵܐ ܗܵܕܵܟ݂ ܙܲܒ݂ܢܵܐ.';
// / 'Saved.'
$GuiAuthText52 = 'ܢܛܝܼܪܵܐ ܝܠܵܗ̇.';
// / 'It could not be saved.'
$GuiAuthText53 = 'ܠܵܐ ܡܨܹܐ ܠܡܲܛܵܪܬܵܐ.';
// / -----------------------------------------------------------------------------------