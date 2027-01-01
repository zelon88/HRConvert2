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
$CoreError = 'गलती!!! HRConvert2-2, यह फ़ाइल आपके अनुरोध पर कार्रवाई नहीं कर सकती! इसके बजाय कृपया अपनी फ़ाइल convertCore.php पर सबमिट करें!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'कुछ भी रूपांतरित करें!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
if (!is_numeric($FileCount)) $FileCount = 'अज्ञात संख्या में';
$FCPlural1 = 'आपने '.$ApplicationName.' पर '.$FileCount.' मान्य फ़ाइलें अपलोड की हैं।';
$FCPlural2 = 'आपकी फ़ाइलें अब नीचे दिए गए विकल्पों का उपयोग करके कनवर्ट करने के लिए तैयार हैं।';
if ($FileCount === 1) {
  $FCPlural1 = 'आपने '.$ApplicationName.' पर 1 मान्य फ़ाइल अपलोड की है।';
  $FCPlural2 = 'आपकी फ़ाइल अब नीचे दिए गए विकल्पों का उपयोग करके कनवर्ट करने के लिए तैयार है।'; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'फ़ाइलों को अपलोड करने के लिए यहां क्लिक करें, टैप करें या ड्रॉप करें.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'भाषा';
// / 'Color'
$GuiSelectorText2 = 'रंग';
// / 'Interface'
$GuiSelectorText3 = 'इंटरफ़ेस';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'भाषा, रंग और इंटरफ़ेस विकल्प दिखाएँ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'ऑनलाइन फ़ाइल कन्वर्टर, एक्सट्रैक्टर, कंप्रेसर';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> by <a href=\'https://github.com/zelon88\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = $ApplicationName.' द्वारा ओपन-सोर्स वेब-ऐप <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> पर आधारित है <a href=\'https://github.com/zelon88\'>Zelon88</a> जो नेट पर उपयोगकर्ताओं को ट्रैक किए बिना या आपकी बौद्धिक संपदा का उल्लंघन किए बिना फ़ाइलों को परिवर्तित करता है।';
// / 'More Info ...'
$Gui1Text3 = 'अधिक जानकारी...';
// / 'Less Info ...'
$Gui1Text4 = 'कम जानकारी...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'उपयोगकर्ता द्वारा प्रदान किया गया सभी डेटा स्वचालित रूप से मिटा दिया जाता है, इसलिए आपको हमारी सेवाओं का उपयोग करते समय अपनी व्यक्तिगत जानकारी या संपत्ति को खोने के बारे में चिंता करने की आवश्यकता नहीं है।';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'वर्तमान में'.$ApplicationName.' समर्थन करता है '.$SupportedFormatCount.' दस्तावेजों, स्प्रेडशीट्स, छवियों, मीडिया, 3डी मॉडल, सीएडी आरेखण, वेक्टर फाइलों, अभिलेखागार, डिस्क छवियों, और अधिक सहित विभिन्न फ़ाइल स्वरूप।';
// / 'View Supported Formats ...'
$Gui1Text7 = 'समर्थित प्रारूप देखें...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'समर्थित प्रारूप छुपाएं...';
// / 'Supported Formats'
$Gui1Text9 = 'समर्थित प्रारूप';
// / 'Audio Formats'
$Gui1Text10 = 'ऑडियो प्रारूप';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'विशिष्ट बिटरेट का समर्थन करता है.';
// / 'Video Formats'
$Gui1Text12 = 'वीडियो प्रारूप';
// / 'Stream Formats'
$Gui1Text13 = 'स्ट्रीम प्रारूप';
// / 'Document Formats'
$Gui1Text14 = 'दस्तावेज़ प्रारूप';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'स्प्रेडशीट प्रारूप';
// / 'Presentation Formats'
$Gui1Text16 = 'प्रस्तुति प्रारूप';
// / 'Archive Formats'
$Gui1Text17 = 'संग्रह प्रारूप';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'चुनिंदा संग्रह प्रारूपों और डिस्क छवि प्रारूपों के बीच परिवर्तित कर सकते हैं।';
// / 'Image Formats'
$Gui1Text19 = 'छवि प्रारूप';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'दस्तावेज़ों के चित्रों को दस्तावेज़ स्वरूपों में बदल सकते हैं.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'आकार बदलने और घुमाने का समर्थन करता है.';
// / '3D Model Formats'
$Gui1Text22 = '3डी मॉडल प्रारूप';
// / 'Drawing Formats'
$Gui1Text23 = 'आरेखण प्रारूप';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'आरेखण प्रारूपों को छवि प्रारूपों में परिवर्तित कर सकते हैं.';
// / 'OCR Support'
$Gui1Text25 = 'ओसीआर समर्थन';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'ओसीआर संचालन निम्नलिखित इनपुट स्वरूपों का समर्थन करता है...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'ओसीआर संचालन निम्नलिखित आउटपुट स्वरूपों का समर्थन करता है...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'फ़ाइलों को क्लिक करके, टैप करके या उन्हें नीचे दिए बॉक्स में डालकर चुनें.';
// / 'Continue ...'
$Gui1Text29 = 'जारी रखें...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'स्ट्रीम प्रारूपों को वीडियो प्रारूपों में कनवर्ट कर सकते हैं.';
// / 'Subtitle Formats'
$Gui1Text31 = 'उपशीर्षक प्रारूप';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'OpenSCAD प्रारूप';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'OpenSCAD स्रोत कोड को 3D मॉडल प्रारूपों में परिवर्तित करता है।';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'अपलोड की गई स्रोत फ़ाइलों में मौजूद फ़ाइल संदर्भ हटा दिए जाते हैं, जब तक सर्वर उन्हें हल करने की अनुमति न दे।';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'सभी अपलोड की गई फ़ाइलें हटाकर नया सत्र शुरू करें?';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'फिर से शुरू करें';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'ताज़ा करें';
// / 'Data Formats'
$Gui1Text38 = 'डेटा प्रारूप';
// / 'Email Formats'
$Gui1Text39 = 'ईमेल प्रारूप';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'छवियों को ट्रेस करके वेक्टर चित्रों में बदल सकते हैं.';
// / 'Graph Formats'
$Gui1Text41 = 'ग्राफ़ प्रारूप';
// / 'Vector Formats'
$Gui1Text42 = 'वेक्टर प्रारूप';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'फ़ाइल रूपांतरण विकल्प';
// / 'Download'
$Gui2Text5 = 'डाउनलोड';
// / 'Share'
$Gui2Text6 = 'साझा करें';
// / 'Close Share Options'
$Gui2Text7 = 'शेयर विकल्प बंद करें';
// / 'Virus Scan'
$Gui2Text8 = 'वायरस स्कैन';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'वायरस स्कैन विकल्प बंद करें';
// / 'Archive'
$Gui2Text10 = 'आर्काइव';
// / 'Close Archive Options'
$Gui2Text11 = 'संग्रह विकल्प बंद करें';
// / 'OCR'
$Gui2Text12 = 'ओसीआर';
// / 'Close OCR Options'
$Gui2Text13 = 'ओसीआर विकल्प बंद करें';
// / 'Convert'
$Gui2Text14 = 'कन्वर्ट';
// / 'Close Convert Options'
$Gui2Text15 = 'कन्वर्ट विकल्प बंद करें';
// / 'Archive This File'
$Gui2Text16 = 'इस फ़ाइल को संग्रहीत करें';
// / 'Specify Filename: '
$Gui2Text17 = 'फ़ाइल का नाम निर्दिष्ट करें:';
// / 'Format'
$Gui2Text18 = 'प्रारूप';
// / 'Share This File'
$Gui2Text23 = 'इस फ़ाइल को साझा करें';
// / 'Link Status: '
$Gui2Text24 = 'लिंक स्थिति:';
// / 'Not Generated'
$Gui2Text25 = 'उत्पन्न नहीं हुआ';
// / 'Generated'
$Gui2Text26 = 'उत्पन्न';
// / 'Clipboard Status: '
$Gui2Text27 = 'क्लिपबोर्ड स्थिति:';
// / 'Copied'
$Gui2Text28 = 'कॉपी किया गया';
// / 'File Link: '
$Gui2Text29 = 'फ़ाइल लिंक:';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = $FCPlural1;
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = $FCPlural2;
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'लिंक जेनरेट करें और क्लिपबोर्ड पर कॉपी करें';
// / 'Generate Link'
$Gui2Text33 = 'लिंक जेनरेट करें';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'इस फ़ाइल को वायरस के लिए स्कैन करें';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'स्कैनकोर के साथ फ़ाइल स्कैन करें';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'क्लैमाव के साथ फ़ाइल स्कैन करें';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'स्कैनकोर और क्लैमएवी के साथ फ़ाइल स्कैन करें';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'इस फ़ाइल पर ऑप्टिकल वर्ण पहचान करें';
// / 'Method'
$Gui2Text39 = 'विधि';
// / 'Simple'
$Gui2Text40 = 'सरल';
// / 'Advanced'
$Gui2Text41 = 'उन्नत';
// / 'Convert This Archive'
$Gui2Text42 = 'इस संग्रह को रूपांतरित करें';
// / 'Convert This Document'
$Gui2Text43 = 'इस दस्तावेज़ को रूपांतरित करें';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'इस स्प्रैडशीट को रूपांतरित करें';
// / 'Convert This Audio'
$Gui2Text45 = 'इस ऑडियो को कन्वर्ट करें';
// / 'Convert This Video'
$Gui2Text46 = 'इस वीडियो को कन्वर्ट करें';
// / 'Convert This Stream'
$Gui2Text47 = 'इस स्ट्रीम को कनवर्ट करें';
// / 'Convert This 3D Model'
$Gui2Text48 = 'इस 3डी मॉडल को बदलें';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'इस तकनीकी आरेखण या वेक्टर फ़ाइल को रूपांतरित करें';
// / 'Convert This Image'
$Gui2Text50 = 'इस छवि को बदलें';
// / 'Archive File'
$Gui2Text51 = 'पुरालेख फ़ाइल';
// / 'Convert Into Document'
$Gui2Text52 = 'दस्तावेज़ में बदलें';
// / 'Archive Files'
$Gui2Text53 = 'संग्रह फ़ाइलें';
// / 'Convert Document'
$Gui2Text54 = 'दस्तावेज़ बदलें';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'स्प्रेडशीट बदलें';
// / 'Convert Presentation'
$Gui2Text56 = 'प्रस्तुतिकरण बदलें';
// / 'Convert Audio'
$Gui2Text57 = 'ऑडियो कन्वर्ट करें';
// / 'Convert Video'
$Gui2Text58 = 'वीडियो कन्वर्ट करें';
// / 'Convert Stream'
$Gui2Text59 = 'स्ट्रीम कनवर्ट करें';
// / 'Convert Model'
$Gui2Text60 = 'मॉडल बदलें';
// / 'Convert Drawing'
$Gui2Text61 = 'आरेखण रूपांतरित करें';
// / 'Convert Image'
$Gui2Text62 = 'छवि बदलें';
// / 'Width & Height'
$Gui2Text64 = 'चौड़ाई और ऊंचाई:';
// / 'Rotate: '
$Gui2Text65 = 'घुमाएँ:';
// / 'Bitrate: '
$Gui2Text66 = 'बिटरेट:';
// / 'Delete'
$Gui2Text67 = 'हटाएं';
// / 'Close Delete Options'
$Gui2Text68 = 'विकल्प हटाएं बंद करें';
// / 'Delete This File'
$Gui2Text69 = 'इस फ़ाइल को हटाएं';
// / 'Confirm Delete'
$Gui2Text70 = 'हटाने की पुष्टि करें';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'इस फ़ाइल को परिवर्तित नहीं किया जा सकता! नाम बदलने का प्रयास करें।';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'इस फ़ाइल पर वायरस स्कैन नहीं कर सकता!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'फ़ाइल लिंक क्लिपबोर्ड पर कॉपी किया गया!';
// / 'Operation Failed!'
$Gui2Text74 = 'ऑपरेशन विफल!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'इन उपशीर्षकों को बदलें';
// / 'Convert Subtitles'
$Gui2Text76 = 'उपशीर्षक बदलें';
// / 'Convert This Presentation'
$Gui2Text77 = 'इस प्रस्तुति को बदलें';
// / 'Convert This XPS File'
$Gui2Text78 = 'इस XPS फ़ाइल को बदलें';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'यह OpenSCAD मॉडल रेंडर करें';
// / 'Render Model'
$Gui2Text80 = 'मॉडल रेंडर करें';
// / 'Convert This E-Book'
$Gui2Text81 = 'इस ई-बुक को परिवर्तित करें';
// / 'Convert E-Book'
$Gui2Text82 = 'ई-बुक परिवर्तित करें';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'प्लेलिस्ट का स्रोत URL, केवल तभी आवश्यक जब प्लेलिस्ट सापेक्ष पथ का उपयोग करती हो';
// / 'Download A File From A URL'
$Gui2Text84 = 'URL से फ़ाइल डाउनलोड करें';
// / 'Fetch'
$Gui2Text85 = 'लाएँ';
// / 'Identify'
$Gui2Text86 = 'पहचानें';
// / 'Close Identify Options'
$Gui2Text87 = 'पहचान विकल्प बंद करें';
// / 'Identify This File'
$Gui2Text88 = 'इस फ़ाइल को पहचानें';
// / 'Size: '
$Gui2Text89 = 'आकार: ';
// / 'Modified: '
$Gui2Text90 = 'संशोधित: ';
// / 'Type: '
$Gui2Text91 = 'प्रकार: ';
// / 'MIME Type: '
$Gui2Text92 = 'MIME प्रकार: ';
// / 'Character Set: '
$Gui2Text93 = 'वर्ण सेट: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'एक्सटेंशन सामग्री से मेल खाता है: ';
// / 'Details: '
$Gui2Text95 = 'विवरण: ';
// / 'Notes: '
$Gui2Text96 = 'टिप्पणियाँ: ';
// / 'Save report as file'
$Gui2Text97 = 'रिपोर्ट को फ़ाइल के रूप में सहेजें';
// / 'Yes'
$Gui2Text100 = 'हाँ';
// / 'No'
$Gui2Text101 = 'नहीं';
// / 'Unknown'
$Gui2Text102 = 'अज्ञात';
// / 'Cannot identify this file!'
$Gui2Text103 = 'इस फ़ाइल को पहचाना नहीं जा सकता!';
// / 'Sort By: '
$Gui2Text104 = 'इसके अनुसार क्रमबद्ध करें: ';
// / 'Name'
$Gui2Text105 = 'नाम';
// / 'Size'
$Gui2Text106 = 'आकार';
// / 'Date'
$Gui2Text107 = 'दिनांक';
// / 'Type'
$Gui2Text108 = 'प्रकार';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'चुनें';
// / 'Select All'
$Gui2Text110 = 'सभी चुनें';
// / 'Select None'
$Gui2Text111 = 'कोई नहीं चुनें';
// / 'Select By Type'
$Gui2Text112 = 'प्रकार के अनुसार चुनें';
// / 'Selected: '
$Gui2Text113 = 'चयनित: ';
// / 'Documents'
$Gui2Text114 = 'दस्तावेज़';
// / 'Spreadsheets'
$Gui2Text115 = 'स्प्रेडशीट';
// / 'Presentations'
$Gui2Text116 = 'प्रस्तुतियाँ';
// / 'Images'
$Gui2Text117 = 'छवियाँ';
// / 'Audio'
$Gui2Text118 = 'ऑडियो';
// / 'Video'
$Gui2Text119 = 'वीडियो';
// / 'Archives'
$Gui2Text120 = 'संग्रह';
// / 'E-Books'
$Gui2Text121 = 'ई-बुक';
// / '3D Models'
$Gui2Text122 = '3डी मॉडल';
// / 'Drawings'
$Gui2Text123 = 'आरेखण';
// / 'Vector Images'
$Gui2Text124 = 'वेक्टर छवियाँ';
// / 'Subtitles'
$Gui2Text125 = 'उपशीर्षक';
// / 'OpenSCAD Files'
$Gui2Text126 = 'OpenSCAD फ़ाइलें';
// / 'Streams'
$Gui2Text127 = 'स्ट्रीम';
// / 'Workflows'
$Gui2Text128 = 'वर्कफ़्लो';
// / 'Selected Files'
$Gui2Text129 = 'चयनित फ़ाइलें';
// / 'Select files in the list below.'
$Gui2Text130 = 'नीचे दी गई सूची में फ़ाइलें चुनें।';
// / 'Select By Name: '
$Gui2Text131 = 'नाम के अनुसार चुनें: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = '* और ? को वाइल्डकार्ड के रूप में उपयोग करें, या स्लैश के बीच एक रेगुलर एक्सप्रेशन लिखें।';
// / 'Workflow'
$Gui2Text133 = 'वर्कफ़्लो';
// / 'Choose a workflow'
$Gui2Text134 = 'एक वर्कफ़्लो चुनें';
// / 'Run'
$Gui2Text135 = 'चलाएँ';
// / 'Stop'
$Gui2Text136 = 'रोकें';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'उपयोग की जा सकने वाली चयनित फ़ाइलें: {count} में से {fit}।';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'चरण {step} / {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'फ़ाइल {done} / {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'सर्वर की प्रतीक्षा की जा रही है।';
// / 'Starting.'
$Gui2Text141 = 'शुरू हो रहा है।';
// / 'Finished.'
$Gui2Text142 = 'पूरा हुआ।';
// / 'Stopping.'
$Gui2Text143 = 'रोका जा रहा है।';
// / 'Stopped.'
$Gui2Text144 = 'रोक दिया गया।';
// / 'Files made: '
$Gui2Text145 = 'बनाई गई फ़ाइलें: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'इस सर्वर पर वर्कफ़्लो उपलब्ध नहीं हैं।';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'इस सर्वर पर कोई वर्कफ़्लो स्थापित नहीं है।';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'वह वर्कफ़्लो अब उपलब्ध नहीं है।';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'चयनित फ़ाइलों में से किसी का भी उपयोग यह वर्कफ़्लो नहीं कर सकता।';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'एक वर्कफ़्लो के लिए बहुत अधिक फ़ाइलें चुनी गई हैं।';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'सर्वर व्यस्त है। कुछ मिनट बाद फिर से प्रयास करें।';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'इस सत्र में एक वर्कफ़्लो पहले से चल रहा है।';
// / 'The workflow could not be started.'
$Gui2Text153 = 'वर्कफ़्लो शुरू नहीं किया जा सका।';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'वर्कफ़्लो का एक चरण विफल हो गया।';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'एक वायरस मिला, इसलिए वर्कफ़्लो रोक दिया गया।';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'वर्कफ़्लो का समय समाप्त हो गया।';
// / 'The workflow made too many files.'
$Gui2Text157 = 'वर्कफ़्लो ने बहुत अधिक फ़ाइलें बनाईं।';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'सर्वर वर्कफ़्लो पूरा करने के लिए बहुत व्यस्त था।';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'इस वर्कफ़्लो के लिए आवश्यक एक कार्रवाई उपलब्ध नहीं है।';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'वर्कफ़्लो अप्रत्याशित रूप से रुक गया।';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'उपलब्ध पाइपलाइन';
// / 'Select a pipeline above...'
$Gui2Text162 = 'ऊपर एक पाइपलाइन चुनें...';
// / 'Select Pipeline...'
$Gui2Text163 = 'पाइपलाइन चुनें...';
// / 'Select Files...'
$Gui2Text164 = 'फ़ाइलें चुनें...';
// / 'Add a step'
$Gui2Text165 = 'एक चरण जोड़ें';
// / 'Options'
$Gui2Text166 = 'विकल्प';
// / 'Back'
$Gui2Text167 = 'वापस';
// / 'Take: '
$Gui2Text168 = 'लें: ';
// / 'the selected files'
$Gui2Text169 = 'चयनित फ़ाइलें';
// / 'the files step {step} made'
$Gui2Text170 = 'चरण {step} द्वारा बनाई गई फ़ाइलें';
// / 'each file on its own'
$Gui2Text171 = 'हर फ़ाइल अलग से';
// / 'all files together'
$Gui2Text172 = 'सभी फ़ाइलें एक साथ';
// / 'Only these kinds: '
$Gui2Text173 = 'केवल ये प्रकार: ';
// / 'Only these extensions: '
$Gui2Text174 = 'केवल ये एक्सटेंशन: ';
// / 'Smallest size: '
$Gui2Text175 = 'न्यूनतम आकार: ';
// / 'Largest size: '
$Gui2Text176 = 'अधिकतम आकार: ';
// / 'In the order they arrive'
$Gui2Text177 = 'जिस क्रम में वे आती हैं';
// / 'all files'
$Gui2Text178 = 'सभी फ़ाइलें';
// / 'all {kind}'
$Gui2Text179 = 'सभी {kind}';
// / 'Width: '
$Gui2Text180 = 'चौड़ाई: ';
// / 'Height: '
$Gui2Text181 = 'ऊंचाई: ';
// / 'My workflow'
$Gui2Text182 = 'मेरा वर्कफ़्लो';
// / 'New'
$Gui2Text183 = 'नया';
// / 'Import'
$Gui2Text184 = 'आयात करें';
// / 'Export'
$Gui2Text185 = 'निर्यात करें';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'यह सर्वर इस वर्कफ़्लो को नहीं चला सकता।';
// / 'The file could not be read.'
$Gui2Text187 = 'फ़ाइल पढ़ी नहीं जा सकी।';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'इस सर्वर पर वर्कफ़्लो बिल्डर उपलब्ध नहीं है।';
// / 'Status'
$Gui2Text189 = 'स्थिति';
// / 'A workflow is running.'
$Gui2Text190 = 'एक वर्कफ़्लो चल रहा है।';
// / 'No workflow is running.'
$Gui2Text191 = 'कोई वर्कफ़्लो नहीं चल रहा है।';
// / 'Extract'
$Gui2Text192 = 'निकालें';
// / 'Close Extract Options'
$Gui2Text193 = 'निकालने के विकल्प बंद करें';
// / 'Extract This Archive'
$Gui2Text194 = 'इस आर्काइव को निकालें';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'इसमें मौजूद हर फ़ाइल आपकी फ़ाइलों में जुड़ जाती है, अपने नाम से या अगले खाली नाम से।';
// / 'Extract Files'
$Gui2Text196 = 'फ़ाइलें निकालें';
// / 'to {format}'
$Gui2Text197 = '{format} में';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'यह वर्कफ़्लो फ़ाइलें हटाता है। हटाई गई फ़ाइल वापस नहीं लाई जा सकती।';
// / 'Delete & Run'
$Gui2Text199 = 'हटाएं और चलाएं';
// / 'Cancel'
$Gui2Text200 = 'रद्द करें';
// / 'Rename'
$Gui2Text201 = 'नाम बदलें';
// / 'Close Rename Options'
$Gui2Text202 = 'नाम बदलने के विकल्प बंद करें';
// / 'Rename This File'
$Gui2Text203 = 'इस फ़ाइल का नाम बदलें';
// / 'New Name'
$Gui2Text204 = 'नया नाम';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'मौजूदा नाम के लिए {name}, चयनित फ़ाइलों में उसके स्थान के लिए {n} और आज की तारीख के लिए {date} का उपयोग करें। उसका एक्सटेंशन बना रहता है।';
// / 'Strip Metadata'
$Gui2Text206 = 'मेटाडेटा हटाएं';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'मेटाडेटा विकल्प बंद करें';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'इस फ़ाइल से मेटाडेटा हटाएं';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'उसके बगल में एक प्रति बनती है, जिसमें लेखक, स्थान, तारीखें और उसे बनाने वाला सॉफ़्टवेयर नहीं होते। जो वह दिखाती है वह वैसा ही रहता है।';
// / 'Merge PDFs'
$Gui2Text210 = 'PDF जोड़ें';
// / 'Split PDF'
$Gui2Text211 = 'PDF विभाजित करें';
// / 'Merge Or Split'
$Gui2Text212 = 'जोड़ें या विभाजित करें';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'जोड़ने और विभाजित करने के विकल्प बंद करें';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'चयनित PDF को एक में जोड़ें';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'उनके पृष्ठ उसी क्रम में आते हैं जिस क्रम में PDF चुनी गई थीं।';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'जोड़ने के लिए दो या अधिक PDF चुनें।';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'हर पृष्ठ की एक PDF बनाएं';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'हर चयनित फ़ाइल भी साथ में हटाई जाएगी: {count}।';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'हर चयनित फ़ाइल का नाम भी साथ में बदला जाएगा: {count}।';
// / 'Library'
$Gui2Text220 = 'लाइब्रेरी';
// / 'from Selected Files'
$Gui2Text221 = 'चयनित फ़ाइलों से';
// / 'from Step {step}'
$Gui2Text222 = 'चरण {step} से';
// / 'Preview'
$Gui2Text223 = 'पूर्वावलोकन';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'अगर वर्कफ़्लो अभी चलाया जाए, तो हर चरण ये फ़ाइलें लेगा:';
// / 'Left out: '
$Gui2Text225 = 'छोड़ी गईं: ';
// / 'No files.'
$Gui2Text226 = 'कोई फ़ाइल नहीं।';
// / 'every file in the list when it runs'
$Gui2Text227 = 'चरण चलने के समय सूची की हर फ़ाइल';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'यह वर्कफ़्लो ये फ़ाइलें हटाता है। हटाई गई फ़ाइल वापस नहीं लाई जा सकती।';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'एक चरण में त्रुटियाँ हुईं, इसलिए वर्कफ़्लो फ़ाइलें हटाने वाले चरण से पहले रुक गया।';
// / 'Install for all users'
$Gui2Text230 = 'सभी उपयोगकर्ताओं के लिए इंस्टॉल करें';
// / 'Description, shown to every user'
$Gui2Text231 = 'विवरण, जो हर उपयोगकर्ता को दिखाया जाता है';
// / 'Descriptions in other languages'
$Gui2Text232 = 'अन्य भाषाओं में विवरण';
// / 'Stage for root to install'
$Gui2Text233 = 'root द्वारा इंस्टॉल किए जाने के लिए तैयार करें';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'तैयार है। हर उपयोगकर्ता के लिए इंस्टॉल करने हेतु सर्वर पर root के रूप में इसे चलाएँ:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'यह हर उपयोगकर्ता के लिए {name} की जगह लेता है।';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'वर्कफ़्लो तैयार नहीं किया जा सका।';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'कोई विवरण 500 अक्षरों से लंबा है, या उसमें ऐसा अक्षर है जिसे दिखाया नहीं जा सकता।';
// / 'Passed on unchanged: '
$Gui2Text238 = 'बिना बदले आगे भेजी गईं: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'संदिग्ध, पर संक्रमण की पुष्टि नहीं: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'पूरी तरह स्कैन नहीं की जा सकीं: ';
// / 'Convert This Data File'
$Gui2Text241 = 'इस डेटा फ़ाइल को रूपांतरित करें';
// / 'Convert Data File'
$Gui2Text242 = 'डेटा फ़ाइल बदलें';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'इस LaTeX दस्तावेज़ को रूपांतरित करें';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'इस छवि को ट्रेस करके वेक्टर चित्र बनाएँ';
// / 'Trace Image'
$Gui2Text245 = 'छवि ट्रेस करें';
// / 'Convert This Email'
$Gui2Text246 = 'इस ईमेल को रूपांतरित करें';
// / 'Convert Email'
$Gui2Text247 = 'ईमेल बदलें';
// / 'Convert This Markup Document'
$Gui2Text248 = 'इस मार्कअप दस्तावेज़ को रूपांतरित करें';
// / 'Data Files'
$Gui2Text249 = 'डेटा फ़ाइलें';
// / 'LaTeX Documents'
$Gui2Text250 = 'LaTeX दस्तावेज़';
// / 'Emails'
$Gui2Text251 = 'ईमेल';
// / 'Markup Documents'
$Gui2Text252 = 'मार्कअप दस्तावेज़';
// / 'Convert This Graph'
$Gui2Text253 = 'इस ग्राफ़ को रूपांतरित करें';
// / 'Convert Graph'
$Gui2Text254 = 'ग्राफ़ बदलें';
// / 'Graphs'
$Gui2Text255 = 'ग्राफ़';
// / 'Preview'
$Gui2Text256 = 'पूर्वावलोकन';
// / 'Close Preview Options'
$Gui2Text257 = 'पूर्वावलोकन विकल्प बंद करें';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'इस मॉडल का चित्र बनाएं';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'इसके बगल में ऊपर से और एक ओर से इसका चित्र बनाया जाता है। Workbench तेज़ और सादा है, और Cycles रोशनी और छाया वाला है, पर धीमा है।';
// / 'Renderer'
$Gui2Text260 = 'रेंडरर';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = '{file} को दूसरे तरीके से बदला गया, क्योंकि पहला तरीका विफल रहा। इसमें {lack} छूट सकता है।';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = '{file} को दूसरे तरीके से बदला गया, क्योंकि पहला तरीका विफल रहा। यह पहले तरीके से बनने वाली फ़ाइल से अलग हो सकती है।';
// / 'the model's animation'
$Gui2Text263 = 'मॉडल का एनिमेशन';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = '{file} संक्रमित है, इसलिए इसे बदला नहीं गया।';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = '{file} में उससे अधिक चित्र या पृष्ठ हैं जितने एक रूपांतरण में लिए जाते हैं। अधिकतम {limit} हैं।';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = '{file} को उससे अधिक मेमोरी चाहिए जितनी यह सर्वर एक चित्र के लिए देता है, इसलिए इसे बदला नहीं गया।';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = '{file} उससे बड़ी है जितनी बड़ी फ़ाइल यह सर्वर लाता है, इसलिए इसका केवल पहला भाग रखा गया।';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = '{file} अब यहाँ नहीं है या इसका उपयोग नहीं हो सका, इसलिए इसे छोड़ दिया गया।';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'चरण {step} द्वारा आगे भेजी गई फ़ाइलें';
// / 'Infected: '
$Gui2Text270 = 'संक्रमित: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'यह सर्वर वह सैंडबॉक्स नहीं बना सका जिसमें इसके टूल चलते हैं, इसलिए इसे अस्वीकार कर दिया गया। व्यवस्थापक को कंटेनर README.md में बताए अनुसार शुरू करना होगा। त्रुटि {errors}।';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'यह सर्वर वह सैंडबॉक्स नहीं बना सका जिसमें इसके टूल चलते हैं, इसलिए इसे अस्वीकार कर दिया गया। व्यवस्थापक को Bubblewrap को README.md में बताए अनुसार इंस्टॉल या ठीक करना होगा। त्रुटि {errors}।';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'स्कैन नहीं हुईं, इसलिए आगे नहीं भेजी गईं: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'आपका ब्राउज़र क्लिपबोर्ड पर कॉपी करने का समर्थन नहीं करता।';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'हमारी <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>सेवा की शर्तें</a> और <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>गोपनीयता नीति';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'साइन इन करें';
// / 'Sign out'
$GuiAuthText2 = 'साइन आउट करें';
// / 'Create an account'
$GuiAuthText3 = 'खाता बनाएँ';
// / 'Username'
$GuiAuthText4 = 'उपयोगकर्ता नाम';
// / 'Password'
$GuiAuthText5 = 'पासवर्ड';
// / 'Email address'
$GuiAuthText6 = 'ईमेल पता';
// / 'Code'
$GuiAuthText7 = 'कोड';
// / 'New password'
$GuiAuthText8 = 'नया पासवर्ड';
// / 'Confirm your account'
$GuiAuthText9 = 'अपने खाते की पुष्टि करें';
// / 'Recover your account'
$GuiAuthText10 = 'अपना खाता वापस पाएँ';
// / 'Choose a new password'
$GuiAuthText11 = 'नया पासवर्ड चुनें';
// / 'Send the code again'
$GuiAuthText12 = 'कोड फिर से भेजें';
// / 'Forgot your password?'
$GuiAuthText13 = 'पासवर्ड भूल गए?';
// / 'Have a code?'
$GuiAuthText14 = 'कोड है?';
// / 'Back to sign in'
$GuiAuthText15 = 'साइन इन पर वापस जाएँ';
// / 'Continue without signing in'
$GuiAuthText16 = 'साइन इन किए बिना जारी रखें';
// / 'Signed in as'
$GuiAuthText17 = 'इस रूप में साइन इन:';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'इस सर्वर पर अभी साइन इन उपलब्ध नहीं है।';
// / 'Confirm'
$GuiAuthText19 = 'पुष्टि करें';
// / 'Send a code'
$GuiAuthText20 = 'कोड भेजें';
// / 'Change password'
$GuiAuthText21 = 'पासवर्ड बदलें';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'उपयोगकर्ता नाम या पासवर्ड गलत है।';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'बहुत अधिक प्रयास। कृपया कुछ मिनट रुककर फिर से प्रयास करें।';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'पहले उस कोड से अपने खाते की पुष्टि करें जो हमने आपको ईमेल किया है।';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'यह खाता साइन इन नहीं कर सकता। व्यवस्थापक से संपर्क करें।';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'यहाँ नए खाते नहीं बनाए जा सकते। व्यवस्थापक से संपर्क करें।';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'उपयोगकर्ता नाम में 3 से 64 अक्षर, अंक, बिंदु, डैश या अंडरस्कोर होते हैं, और यह किसी अक्षर या अंक से शुरू होता है।';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'यह उपयोगकर्ता नाम पहले से लिया जा चुका है। कोई दूसरा चुनें।';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'इस ईमेल पते का उपयोग नहीं किया जा सकता।';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'पासवर्ड में कम से कम इतने वर्ण होने चाहिए:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'आपका खाता बन गया है। इसकी पुष्टि के लिए हमने आपको एक कोड ईमेल किया है।';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'आपका खाता बन गया है, पर यह सर्वर आपको कोड ईमेल नहीं कर सका। व्यवस्थापक से संपर्क करें।';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'आपका खाता बन गया है। अब आप साइन इन कर सकते हैं।';
// / 'That code is not right.'
$GuiAuthText34 = 'यह कोड सही नहीं है।';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'इस कोड का अब उपयोग नहीं हो सकता। नया कोड माँगें।';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'आपके खाते की पुष्टि हो गई है। अब आप साइन इन कर सकते हैं।';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'यदि वह खाता पुष्टि की प्रतीक्षा में है, तो एक नया कोड भेजा जा रहा है।';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'यदि वह खाता मौजूद है, तो उसके ईमेल पते पर एक कोड भेजा जा रहा है।';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'आपका पासवर्ड बदल दिया गया है। अब आप साइन इन कर सकते हैं।';
// / 'You have been signed out.'
$GuiAuthText40 = 'आप साइन आउट हो गए हैं।';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'आपको साइन आउट कर दिया गया, क्योंकि आपका साइन इन कहीं और उपयोग हुआ।';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'सर्वर ने उत्तर नहीं दिया। कृपया फिर से प्रयास करें।';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'इस सर्वर पर खाता वापस पाना उपलब्ध नहीं है।';
// / 'Delete my files'
$GuiAuthText44 = 'मेरी फ़ाइलें हटाएं';
// / 'Never'
$GuiAuthText45 = 'कभी नहीं';
// / 'After 1 hour'
$GuiAuthText46 = '1 घंटे बाद';
// / 'After 1 day'
$GuiAuthText47 = '1 दिन बाद';
// / 'After 1 week'
$GuiAuthText48 = '1 सप्ताह बाद';
// / 'After 30 days'
$GuiAuthText49 = '30 दिन बाद';
// / 'Save'
$GuiAuthText50 = 'सहेजें';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'कोई फ़ाइल इतने समय तक न बदली जाए तो उसे हटा दिया जाता है।';
// / 'Saved.'
$GuiAuthText52 = 'सहेजा गया।';
// / 'It could not be saved.'
$GuiAuthText53 = 'सहेजा नहीं जा सका।';
// / -----------------------------------------------------------------------------------