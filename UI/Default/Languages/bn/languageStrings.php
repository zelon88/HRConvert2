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
$CoreError = 'ত্রুটি!!! HRConvert2-2, এই ফাইলটি আপনার অনুরোধ প্রক্রিয়া করতে পারে না! পরিবর্তে convertCore.php এ আপনার ফাইল জমা দিন!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'কিছু রূপান্তর!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
$FCPlural1 = '';
if (!is_numeric($FileCount)) $FileCount = 'একটি অজানা সংখ্যা';
if ($FileCount === 0) $FCPlural1 = 'আপনি '.$ApplicationName.' এ 0টি বৈধ ফাইল আপলোড করেছেন।';
if ($FileCount === 1) $FCPlural1 = 'আপনি '.$ApplicationName.' এ 1টি বৈধ ফাইল আপলোড করেছেন৷'; 
if ($FileCount === 2) $FCPlural1 = 'আপনি '.$ApplicationName.' এ 2টি বৈধ ফাইল আপলোড করেছেন৷';
if ($FileCount >= 3) $FCPlural1 = 'আপনি '.$ApplicationName.' এ '.$FileCount.'টি বৈধ ফাইল আপলোড করেছেন।';
$FCPlural2 = 'আপনার ফাইলগুলি এখন নীচের বিকল্পগুলি ব্যবহার করে রূপান্তর করার জন্য প্রস্তুত৷';
if ($FileCount === 1) $FCPlural2 = 'আপনার ফাইলটি এখন নীচের বিকল্পগুলি ব্যবহার করে রূপান্তর করার জন্য প্রস্তুত৷';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'আপলোড করতে এখানে ফাইলগুলিকে ক্লিক করুন, ট্যাপ করুন বা ড্রপ করুন৷';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'ভাষা';
// / 'Color'
$GuiSelectorText2 = 'রঙ';
// / 'Interface'
$GuiSelectorText3 = 'ইন্টারফেস';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'ভাষা, রঙ ও ইন্টারফেস বিকল্প দেখান';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'অনলাইন ফাইল কনভার্টার, এক্সট্র্যাক্টর, কম্প্রেসার';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> by <a href=\'https://github.com/zelon88\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = '<a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> <a href=\'https://github.com/zelon88\'>Zelon88</a> দ্বারা '.$ApplicationName.' নামের ওপেন-সোর্স অ্যাপ্লিকেশনের উপর ভিত্তি করে তৈরি. এটি ব্যবহারকারীদের ট্র্যাকিং না করে বা আপনার গোপনীয়তার অধিকার লঙ্ঘন না করে ফাইলগুলিকে রূপান্তর করার জন্য ডিজাইন করা হয়েছিল৷';
// / 'More Info ...'
$Gui1Text3 = 'অধিক তথ্য ...';
// / 'Less Info ...'
$Gui1Text4 = 'কম তথ্য ...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'সমস্ত ব্যবহারকারীর সরবরাহকৃত ডেটা স্বয়ংক্রিয়ভাবে মুছে ফেলা হয়, তাই আমাদের পরিষেবাগুলি ব্যবহার করার সময় আপনার ব্যক্তিগত তথ্য বা সম্পত্তি বাজেয়াপ্ত করার বিষয়ে আপনাকে চিন্তা করতে হবে না।';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'বর্তমানে '.$ApplicationName.' নথি, স্প্রেডশীট, ছবি, মিডিয়া, ত্রিমাত্রিক মডেল, অঙ্কন ফাইল, ভেক্টর ফাইল, সংরক্ষণাগার, ডিস্ক চিত্র এবং আরও অনেক কিছু সহ '.$SupportedFormatCount.'টি ভিন্ন ফাইল ফর্ম্যাট সমর্থন করে।';
// / 'View Supported Formats ...'
$Gui1Text7 = 'সমর্থিত ফরম্যাট দেখুন ...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'সমর্থিত বিন্যাস লুকান ...';
// / 'Supported Formats'
$Gui1Text9 = 'সমর্থিত ফরম্যাট';
// / 'Audio Formats'
$Gui1Text10 = 'অডিও ফরম্যাট';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'নির্দিষ্ট বিটরেট সমর্থন করে।';
// / 'Video Formats'
$Gui1Text12 = 'ভিডিও ফরম্যাট';
// / 'Stream Formats'
$Gui1Text13 = 'স্ট্রিম বিন্যাস';
// / 'Document Formats'
$Gui1Text14 = 'নথি বিন্যাস';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'স্প্রেডশীট বিন্যাস';
// / 'Presentation Formats'
$Gui1Text16 = 'উপস্থাপনা বিন্যাস';
// / 'Archive Formats'
$Gui1Text17 = 'সংরক্ষণাগার বিন্যাস';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'নির্বাচিত সংরক্ষণাগার বিন্যাস এবং ডিস্ক চিত্র বিন্যাস মধ্যে রূপান্তর করতে পারেন.';
// / 'Image Formats'
$Gui1Text19 = 'ইমেজ ফরম্যাট';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'নথির ছবি নথি বিন্যাসে রূপান্তর করতে পারেন.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'আকার পরিবর্তন এবং ঘোরানো সমর্থন করে।';
// / '3D Model Formats'
$Gui1Text22 = '3D থ্রি ডাইমেনশনাল মডেল ফরম্যাট';
// / 'Drawing Formats'
$Gui1Text23 = 'অঙ্কন বিন্যাস';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'অঙ্কন বিন্যাসকে চিত্র বিন্যাসে রূপান্তর করতে পারে।';
// / 'OCR Support'
$Gui1Text25 = 'অপটিক্যাল ক্যারেক্টার রিকগনিশন সাপোর্ট';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'অপটিক্যাল ক্যারেক্টার রিকগনিশন অপারেশন নিম্নলিখিত ইনপুট ফর্ম্যাটগুলিকে সমর্থন করে...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'অপটিক্যাল ক্যারেক্টার রিকগনিশন অপারেশন নিম্নলিখিত আউটপুট ফর্ম্যাটগুলিকে সমর্থন করে...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'নিচের বাক্সে ক্লিক করে, ট্যাপ করে বা ড্রপ করে ফাইলগুলি নির্বাচন করুন৷';
// / 'Continue ...'
$Gui1Text29 = 'চালিয়ে যান...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'স্ট্রিম ফর্ম্যাটগুলিকে ভিডিও ফর্ম্যাটে রূপান্তর করতে পারে৷';
// / 'Subtitle Formats'
$Gui1Text31 = 'সাবটাইটেল ফরম্যাট';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'OpenSCAD ফরম্যাট';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'OpenSCAD সোর্স কোডকে ত্রিমাত্রিক মডেল ফরম্যাটে রূপান্তর করে।';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'সার্ভার অনুমতি না দিলে আপলোড করা সোর্স ফাইলের ভিতরের ফাইল রেফারেন্স মুছে ফেলা হয়।';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'সব আপলোড করা ফাইল মুছে নতুন সেশন শুরু করবেন?';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'আবার শুরু করুন';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'রিফ্রেশ';
// / 'Data Formats'
$Gui1Text38 = 'ডেটা বিন্যাস';
// / 'Email Formats'
$Gui1Text39 = 'ইমেল বিন্যাস';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'চিত্রগুলি ট্রেস করে ভেক্টর অঙ্কনে রূপান্তর করতে পারে।';
// / 'Graph Formats'
$Gui1Text41 = 'গ্রাফ বিন্যাস';
// / 'Vector Formats'
$Gui1Text42 = 'ভেক্টর বিন্যাস';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'ফাইল রূপান্তর বিকল্প';
// / 'Download'
$Gui2Text5 = 'ডাউনলোড করুন';
// / 'Share'
$Gui2Text6 = 'শেয়ার করুন';
// / 'Close Share Options'
$Gui2Text7 = 'শেয়ার অপশন বন্ধ করুন';
// / 'Virus Scan'
$Gui2Text8 = 'ভাইরাস স্ক্যান';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'ভাইরাস স্ক্যান বিকল্পগুলি বন্ধ করুন';
// / 'Archive'
$Gui2Text10 = 'সংরক্ষণাগার';
// / 'Close Archive Options'
$Gui2Text11 = 'সংরক্ষণাগার বিকল্পগুলি বন্ধ করুন৷';
// / 'OCR'
$Gui2Text12 = 'অপটিক্যাল ক্যারেক্টার রেকগনিশন';
// / 'Close OCR Options'
$Gui2Text13 = 'অপটিক্যাল ক্যারেক্টার রিকগনিশন অপশন বন্ধ করুন';
// / 'Convert'
$Gui2Text14 = 'রূপান্তর করুন';
// / 'Close Convert Options'
$Gui2Text15 = 'রূপান্তর বিকল্পগুলি বন্ধ করুন';
// / 'Archive This File'
$Gui2Text16 = 'এই ফাইলটি আর্কাইভ করুন';
// / 'Specify Filename: '
$Gui2Text17 = 'ফাইলের নাম উল্লেখ করুন:';
// / 'Format'
$Gui2Text18 = 'বিন্যাস';
// / 'Share This File'
$Gui2Text23 = 'এই ফাইল শেয়ার করুন';
// / 'Link Status: '
$Gui2Text24 = 'লিঙ্ক স্থিতি:';
// / 'Not Generated'
$Gui2Text25 = 'জেনারেট করা হয়নি';
// / 'Generated'
$Gui2Text26 = 'উৎপন্ন';
// / 'Clipboard Status: '
$Gui2Text27 = 'ক্লিপবোর্ড স্থিতি:';
// / 'Copied'
$Gui2Text28 = 'কপি করা হয়েছে';
// / 'File Link: '
$Gui2Text29 = 'ফাইল লিঙ্ক:';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = $FCPlural1;
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = $FCPlural2;
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'লিঙ্ক তৈরি করুন এবং ক্লিপবোর্ডে অনুলিপি করুন';
// / 'Generate Link'
$Gui2Text33 = 'লিংক তৈরি করুন';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'ভাইরাসের জন্য এই ফাইলটি স্ক্যান করুন';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'ScanCore দিয়ে ফাইল স্ক্যান করুন';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'ClamAV দিয়ে ফাইল স্ক্যান করুন';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'ScanCore এবং ClamAV দিয়ে ফাইল স্ক্যান করুন';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'এই ফাইলে অপটিক্যাল ক্যারেক্টার রিকগনিশন সঞ্চালন করুন';
// / 'Method'
$Gui2Text39 = 'পদ্ধতি';
// / 'Simple'
$Gui2Text40 = 'সরল';
// / 'Advanced'
$Gui2Text41 = 'উন্নত';
// / 'Convert This Archive'
$Gui2Text42 = 'এই সংরক্ষণাগার রূপান্তর করুন';
// / 'Convert This Document'
$Gui2Text43 = 'এই নথিটি রূপান্তর করুন';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'এই স্প্রেডশীট রূপান্তর করুন';
// / 'Convert This Audio'
$Gui2Text45 = 'এই অডিও রূপান্তর করুন';
// / 'Convert This Video'
$Gui2Text46 = 'এই ভিডিওটি রূপান্তর করুন';
// / 'Convert This Stream'
$Gui2Text47 = 'এই স্ট্রীম রূপান্তর করুন';
// / 'Convert This 3D Model'
$Gui2Text48 = 'এই মডেল রূপান্তর করুন';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'এই প্রযুক্তিগত অঙ্কন বা ভেক্টর ফাইল রূপান্তর করুন';
// / 'Convert This Image'
$Gui2Text50 = 'এই চিত্রটি রূপান্তর করুন';
// / 'Archive File'
$Gui2Text51 = 'সংরক্ষণাগার ফাইল';
// / 'Convert Into Document'
$Gui2Text52 = 'নথিতে রূপান্তর করুন';
// / 'Archive Files'
$Gui2Text53 = 'সংরক্ষণাগার ফাইল';
// / 'Convert Document'
$Gui2Text54 = 'নথি রূপান্তর করুন';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'স্প্রেডশীট রূপান্তর করুন';
// / 'Convert Presentation'
$Gui2Text56 = 'উপস্থাপনা রূপান্তর করুন';
// / 'Convert Audio'
$Gui2Text57 = 'অডিও রূপান্তর করুন';
// / 'Convert Video'
$Gui2Text58 = 'ভিডিও রূপান্তর';
// / 'Convert Stream'
$Gui2Text59 = 'স্ট্রিম রূপান্তর করুন';
// / 'Convert Model'
$Gui2Text60 = 'রূপান্তর মডেল';
// / 'Convert Drawing'
$Gui2Text61 = 'অঙ্কন রূপান্তর';
// / 'Convert Image'
$Gui2Text62 = 'ছবি রূপান্তর করুন';
// / 'Width & Height'
$Gui2Text64 = 'প্রস্থ উচ্চতা:';
// / 'Rotate: '
$Gui2Text65 = 'আবর্তিত:';
// / 'Bitrate: '
$Gui2Text66 = 'বিটরেট:';
// / 'Delete'
$Gui2Text67 = 'মুছে ফেলা';
// / 'Close Delete Options'
$Gui2Text68 = 'মুছে ফেলার বিকল্পগুলি বন্ধ করুন';
// / 'Delete This File'
$Gui2Text69 = 'এই ফাইলটি মুছুন';
// / 'Confirm Delete'
$Gui2Text70 = 'নিশ্চিত বাতিল';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'এই ফাইলটি রূপান্তর করা যাবে না! নাম পরিবর্তন করার চেষ্টা করুন।';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'এই ফাইলে ভাইরাস স্ক্যান করা যাবে না!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'ফাইল লিঙ্ক ক্লিপবোর্ডে অনুলিপি করা হয়েছে!';
// / 'Operation Failed!'
$Gui2Text74 = 'অপারেশন ব্যর্থ হয়েছে!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'এই সাবটাইটেল রূপান্তর করুন';
// / 'Convert Subtitles'
$Gui2Text76 = 'সাবটাইটেল রূপান্তর করুন';
// / 'Convert This Presentation'
$Gui2Text77 = 'এই উপস্থাপনাটি রূপান্তর করুন';
// / 'Convert This XPS File'
$Gui2Text78 = 'এই XPS ফাইলটি রূপান্তর করুন';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'এই OpenSCAD মডেলটি রেন্ডার করুন';
// / 'Render Model'
$Gui2Text80 = 'মডেল রেন্ডার করুন';
// / 'Convert This E-Book'
$Gui2Text81 = 'এই ই-বুক রূপান্তর করুন';
// / 'Convert E-Book'
$Gui2Text82 = 'ই-বুক রূপান্তর করুন';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'প্লেলিস্টের উৎস URL, কেবল আপেক্ষিক পাথ ব্যবহার করলে প্রয়োজন';
// / 'Download A File From A URL'
$Gui2Text84 = 'URL থেকে ফাইল ডাউনলোড করুন';
// / 'Fetch'
$Gui2Text85 = 'আনুন';
// / 'Identify'
$Gui2Text86 = 'শনাক্ত করুন';
// / 'Close Identify Options'
$Gui2Text87 = 'শনাক্তকরণ বিকল্পগুলি বন্ধ করুন';
// / 'Identify This File'
$Gui2Text88 = 'এই ফাইলটি শনাক্ত করুন';
// / 'Size: '
$Gui2Text89 = 'আকার: ';
// / 'Modified: '
$Gui2Text90 = 'পরিবর্তিত: ';
// / 'Type: '
$Gui2Text91 = 'ধরন: ';
// / 'MIME Type: '
$Gui2Text92 = 'MIME ধরন: ';
// / 'Character Set: '
$Gui2Text93 = 'অক্ষর সেট: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'এক্সটেনশন বিষয়বস্তুর সাথে মেলে: ';
// / 'Details: '
$Gui2Text95 = 'বিস্তারিত: ';
// / 'Notes: '
$Gui2Text96 = 'টীকা: ';
// / 'Save report as file'
$Gui2Text97 = 'প্রতিবেদন ফাইল হিসেবে সংরক্ষণ করুন';
// / 'Yes'
$Gui2Text100 = 'হ্যাঁ';
// / 'No'
$Gui2Text101 = 'না';
// / 'Unknown'
$Gui2Text102 = 'অজানা';
// / 'Cannot identify this file!'
$Gui2Text103 = 'এই ফাইলটি শনাক্ত করা যাবে না!';
// / 'Sort By: '
$Gui2Text104 = 'যেভাবে সাজান: ';
// / 'Name'
$Gui2Text105 = 'নাম';
// / 'Size'
$Gui2Text106 = 'আকার';
// / 'Date'
$Gui2Text107 = 'তারিখ';
// / 'Type'
$Gui2Text108 = 'ধরন';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'নির্বাচন করুন';
// / 'Select All'
$Gui2Text110 = 'সব নির্বাচন করুন';
// / 'Select None'
$Gui2Text111 = 'নির্বাচন বাতিল করুন';
// / 'Select By Type'
$Gui2Text112 = 'ধরন অনুযায়ী নির্বাচন করুন';
// / 'Selected: '
$Gui2Text113 = 'নির্বাচিত: ';
// / 'Documents'
$Gui2Text114 = 'নথি';
// / 'Spreadsheets'
$Gui2Text115 = 'স্প্রেডশীট';
// / 'Presentations'
$Gui2Text116 = 'উপস্থাপনা';
// / 'Images'
$Gui2Text117 = 'ছবি';
// / 'Audio'
$Gui2Text118 = 'অডিও';
// / 'Video'
$Gui2Text119 = 'ভিডিও';
// / 'Archives'
$Gui2Text120 = 'সংরক্ষণাগার';
// / 'E-Books'
$Gui2Text121 = 'ই-বুক';
// / '3D Models'
$Gui2Text122 = '3D মডেল';
// / 'Drawings'
$Gui2Text123 = 'অঙ্কন';
// / 'Vector Images'
$Gui2Text124 = 'ভেক্টর ছবি';
// / 'Subtitles'
$Gui2Text125 = 'সাবটাইটেল';
// / 'OpenSCAD Files'
$Gui2Text126 = 'OpenSCAD ফাইল';
// / 'Streams'
$Gui2Text127 = 'স্ট্রিম';
// / 'Workflows'
$Gui2Text128 = 'ওয়ার্কফ্লো';
// / 'Selected Files'
$Gui2Text129 = 'নির্বাচিত ফাইল';
// / 'Select files in the list below.'
$Gui2Text130 = 'নিচের তালিকা থেকে ফাইল নির্বাচন করুন।';
// / 'Select By Name: '
$Gui2Text131 = 'নাম অনুযায়ী নির্বাচন করুন: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = '* এবং ? ওয়াইল্ডকার্ড হিসেবে ব্যবহার করুন, অথবা দুটি স্ল্যাশের মাঝে একটি রেগুলার এক্সপ্রেশন লিখুন।';
// / 'Workflow'
$Gui2Text133 = 'ওয়ার্কফ্লো';
// / 'Choose a workflow'
$Gui2Text134 = 'একটি ওয়ার্কফ্লো বেছে নিন';
// / 'Run'
$Gui2Text135 = 'চালান';
// / 'Stop'
$Gui2Text136 = 'থামান';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'ব্যবহারযোগ্য নির্বাচিত ফাইল: {count}টির মধ্যে {fit}টি।';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'ধাপ {step} / {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'ফাইল {done} / {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'সার্ভারের জন্য অপেক্ষা করা হচ্ছে।';
// / 'Starting.'
$Gui2Text141 = 'শুরু হচ্ছে।';
// / 'Finished.'
$Gui2Text142 = 'সম্পন্ন হয়েছে।';
// / 'Stopping.'
$Gui2Text143 = 'থামানো হচ্ছে।';
// / 'Stopped.'
$Gui2Text144 = 'থামানো হয়েছে।';
// / 'Files made: '
$Gui2Text145 = 'তৈরি করা ফাইল: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'এই সার্ভারে ওয়ার্কফ্লো উপলব্ধ নয়।';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'এই সার্ভারে কোনো ওয়ার্কফ্লো ইনস্টল করা নেই।';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'সেই ওয়ার্কফ্লোটি আর উপলব্ধ নেই।';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'নির্বাচিত কোনো ফাইলই এই ওয়ার্কফ্লো ব্যবহার করতে পারে না।';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'একটি ওয়ার্কফ্লোর জন্য খুব বেশি ফাইল নির্বাচন করা হয়েছে।';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'সার্ভার ব্যস্ত। কয়েক মিনিট পরে আবার চেষ্টা করুন।';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'এই সেশনে ইতিমধ্যে একটি ওয়ার্কফ্লো চলছে।';
// / 'The workflow could not be started.'
$Gui2Text153 = 'ওয়ার্কফ্লো শুরু করা যায়নি।';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'ওয়ার্কফ্লোর একটি ধাপ ব্যর্থ হয়েছে।';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'একটি ভাইরাস পাওয়া গেছে, তাই ওয়ার্কফ্লো থামানো হয়েছে।';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'ওয়ার্কফ্লোর সময় শেষ হয়ে গেছে।';
// / 'The workflow made too many files.'
$Gui2Text157 = 'ওয়ার্কফ্লো খুব বেশি ফাইল তৈরি করেছে।';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'সার্ভার এত ব্যস্ত ছিল যে ওয়ার্কফ্লো শেষ করা যায়নি।';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'এই ওয়ার্কফ্লোর প্রয়োজনীয় একটি অপারেশন উপলব্ধ নয়।';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'ওয়ার্কফ্লো অপ্রত্যাশিতভাবে থেমে গেছে।';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'উপলব্ধ পাইপলাইন';
// / 'Select a pipeline above...'
$Gui2Text162 = 'উপরে একটি পাইপলাইন নির্বাচন করুন...';
// / 'Select Pipeline...'
$Gui2Text163 = 'পাইপলাইন নির্বাচন করুন...';
// / 'Select Files...'
$Gui2Text164 = 'ফাইল নির্বাচন করুন...';
// / 'Add a step'
$Gui2Text165 = 'একটি ধাপ যোগ করুন';
// / 'Options'
$Gui2Text166 = 'বিকল্প';
// / 'Back'
$Gui2Text167 = 'ফিরে যান';
// / 'Take: '
$Gui2Text168 = 'নিন: ';
// / 'the selected files'
$Gui2Text169 = 'নির্বাচিত ফাইলগুলো';
// / 'the files step {step} made'
$Gui2Text170 = 'ধাপ {step} যে ফাইলগুলো তৈরি করেছে';
// / 'each file on its own'
$Gui2Text171 = 'প্রতিটি ফাইল আলাদাভাবে';
// / 'all files together'
$Gui2Text172 = 'সব ফাইল একসাথে';
// / 'Only these kinds: '
$Gui2Text173 = 'শুধু এই ধরনগুলো: ';
// / 'Only these extensions: '
$Gui2Text174 = 'শুধু এই এক্সটেনশনগুলো: ';
// / 'Smallest size: '
$Gui2Text175 = 'সর্বনিম্ন আকার: ';
// / 'Largest size: '
$Gui2Text176 = 'সর্বোচ্চ আকার: ';
// / 'In the order they arrive'
$Gui2Text177 = 'যে ক্রমে আসে';
// / 'all files'
$Gui2Text178 = 'সব ফাইল';
// / 'all {kind}'
$Gui2Text179 = 'সব {kind}';
// / 'Width: '
$Gui2Text180 = 'প্রস্থ: ';
// / 'Height: '
$Gui2Text181 = 'উচ্চতা: ';
// / 'My workflow'
$Gui2Text182 = 'আমার ওয়ার্কফ্লো';
// / 'New'
$Gui2Text183 = 'নতুন';
// / 'Import'
$Gui2Text184 = 'আমদানি';
// / 'Export'
$Gui2Text185 = 'রপ্তানি';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'এই সার্ভার এই ওয়ার্কফ্লো চালাতে পারে না।';
// / 'The file could not be read.'
$Gui2Text187 = 'ফাইলটি পড়া যায়নি।';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'এই সার্ভারে ওয়ার্কফ্লো নির্মাতা উপলব্ধ নয়।';
// / 'Status'
$Gui2Text189 = 'অবস্থা';
// / 'A workflow is running.'
$Gui2Text190 = 'একটি ওয়ার্কফ্লো চলছে।';
// / 'No workflow is running.'
$Gui2Text191 = 'কোনো ওয়ার্কফ্লো চলছে না।';
// / 'Extract'
$Gui2Text192 = 'এক্সট্র্যাক্ট করুন';
// / 'Close Extract Options'
$Gui2Text193 = 'এক্সট্র্যাক্ট বিকল্পগুলি বন্ধ করুন';
// / 'Extract This Archive'
$Gui2Text194 = 'এই আর্কাইভটি এক্সট্র্যাক্ট করুন';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'এতে থাকা প্রতিটি ফাইল আপনার ফাইলগুলিতে যোগ হয়, নিজের নামে অথবা পরবর্তী খালি নামে।';
// / 'Extract Files'
$Gui2Text196 = 'ফাইলগুলি এক্সট্র্যাক্ট করুন';
// / 'to {format}'
$Gui2Text197 = '{format}-এ';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'এই ওয়ার্কফ্লো ফাইল মুছে ফেলে। মুছে ফেলা ফাইল আর ফেরত আনা যায় না।';
// / 'Delete & Run'
$Gui2Text199 = 'মুছুন ও চালান';
// / 'Cancel'
$Gui2Text200 = 'বাতিল';
// / 'Rename'
$Gui2Text201 = 'নাম পরিবর্তন';
// / 'Close Rename Options'
$Gui2Text202 = 'নাম পরিবর্তনের বিকল্পগুলি বন্ধ করুন';
// / 'Rename This File'
$Gui2Text203 = 'এই ফাইলের নাম পরিবর্তন করুন';
// / 'New Name'
$Gui2Text204 = 'নতুন নাম';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'বর্তমান নামের জন্য {name}, নির্বাচিত ফাইলগুলোর মধ্যে এর অবস্থানের জন্য {n} এবং আজকের তারিখের জন্য {date} ব্যবহার করুন। এর এক্সটেনশন একই থাকে।';
// / 'Strip Metadata'
$Gui2Text206 = 'মেটাডেটা সরান';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'মেটাডেটা বিকল্পগুলি বন্ধ করুন';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'এই ফাইল থেকে মেটাডেটা সরান';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'এর পাশে একটি কপি তৈরি হয়, যাতে লেখক, স্থান, তারিখ এবং যে সফটওয়্যার এটি তৈরি করেছে তা থাকে না। এটি যা দেখায় তা আগের মতোই থাকে।';
// / 'Merge PDFs'
$Gui2Text210 = 'PDF একত্র করুন';
// / 'Split PDF'
$Gui2Text211 = 'PDF ভাগ করুন';
// / 'Merge Or Split'
$Gui2Text212 = 'একত্র বা ভাগ করুন';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'একত্র ও ভাগ করার বিকল্পগুলি বন্ধ করুন';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'নির্বাচিত PDF গুলো একটিতে একত্র করুন';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'পৃষ্ঠাগুলো সেই ক্রমেই আসে যে ক্রমে PDF গুলো নির্বাচন করা হয়েছিল।';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'একত্র করতে দুই বা তার বেশি PDF নির্বাচন করুন।';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'প্রতিটি পৃষ্ঠা থেকে একটি PDF তৈরি করুন';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'প্রতিটি নির্বাচিত ফাইলও সাথে মুছে যাবে: {count}টি।';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'প্রতিটি নির্বাচিত ফাইলের নামও সাথে বদলে যাবে: {count}টি।';
// / 'Library'
$Gui2Text220 = 'লাইব্রেরি';
// / 'from Selected Files'
$Gui2Text221 = 'নির্বাচিত ফাইল থেকে';
// / 'from Step {step}'
$Gui2Text222 = 'ধাপ {step} থেকে';
// / 'Preview'
$Gui2Text223 = 'প্রিভিউ';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'ওয়ার্কফ্লো এখন চালালে প্রতিটি ধাপ যা নেবে:';
// / 'Left out: '
$Gui2Text225 = 'বাদ পড়েছে: ';
// / 'No files.'
$Gui2Text226 = 'কোনো ফাইল নেই।';
// / 'every file in the list when it runs'
$Gui2Text227 = 'ধাপটি চলার সময় তালিকার প্রতিটি ফাইল';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'এই ওয়ার্কফ্লো এই ফাইলগুলো মুছে ফেলে। মুছে ফেলা ফাইল আর ফেরত আনা যায় না।';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'একটি ধাপে ত্রুটি হয়েছে, তাই ফাইল মোছার ধাপের আগেই ওয়ার্কফ্লো থেমে গেছে।';
// / 'Install for all users'
$Gui2Text230 = 'সব ব্যবহারকারীর জন্য ইনস্টল করুন';
// / 'Description, shown to every user'
$Gui2Text231 = 'বিবরণ, যা প্রত্যেক ব্যবহারকারী দেখবেন';
// / 'Descriptions in other languages'
$Gui2Text232 = 'অন্যান্য ভাষায় বিবরণ';
// / 'Stage for root to install'
$Gui2Text233 = 'root যাতে ইনস্টল করতে পারে তার জন্য প্রস্তুত করুন';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'প্রস্তুত। প্রত্যেক ব্যবহারকারীর জন্য ইনস্টল করতে সার্ভারে root হিসেবে এটি চালান:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'এটি প্রত্যেক ব্যবহারকারীর জন্য {name}-এর জায়গা নেবে।';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'ওয়ার্কফ্লো প্রস্তুত করা যায়নি।';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'একটি বিবরণ ৫০০ অক্ষরের বেশি, অথবা এতে এমন একটি অক্ষর আছে যা দেখানো যায় না।';
// / 'Passed on unchanged: '
$Gui2Text238 = 'অপরিবর্তিত অবস্থায় পাঠানো হয়েছে: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'সন্দেহজনক, তবে সংক্রমণ নিশ্চিত নয়: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'সম্পূর্ণ স্ক্যান করা যায়নি: ';
// / 'Convert This Data File'
$Gui2Text241 = 'এই ডেটা ফাইলটি রূপান্তর করুন';
// / 'Convert Data File'
$Gui2Text242 = 'ডেটা ফাইল রূপান্তর করুন';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'এই LaTeX নথিটি রূপান্তর করুন';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'এই চিত্রটি ট্রেস করে ভেক্টর অঙ্কনে পরিণত করুন';
// / 'Trace Image'
$Gui2Text245 = 'চিত্র ট্রেস করুন';
// / 'Convert This Email'
$Gui2Text246 = 'এই ইমেলটি রূপান্তর করুন';
// / 'Convert Email'
$Gui2Text247 = 'ইমেল রূপান্তর করুন';
// / 'Convert This Markup Document'
$Gui2Text248 = 'এই মার্কআপ নথিটি রূপান্তর করুন';
// / 'Data Files'
$Gui2Text249 = 'ডেটা ফাইল';
// / 'LaTeX Documents'
$Gui2Text250 = 'LaTeX নথি';
// / 'Emails'
$Gui2Text251 = 'ইমেল';
// / 'Markup Documents'
$Gui2Text252 = 'মার্কআপ নথি';
// / 'Convert This Graph'
$Gui2Text253 = 'এই গ্রাফটি রূপান্তর করুন';
// / 'Convert Graph'
$Gui2Text254 = 'গ্রাফ রূপান্তর করুন';
// / 'Graphs'
$Gui2Text255 = 'গ্রাফ';
// / 'Preview'
$Gui2Text256 = 'প্রিভিউ';
// / 'Close Preview Options'
$Gui2Text257 = 'প্রিভিউ বিকল্পগুলি বন্ধ করুন';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'এই মডেলের একটি ছবি আঁকুন';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'এর পাশে উপর থেকে ও এক পাশ থেকে এর একটি ছবি আঁকা হয়। Workbench দ্রুত ও সাধারণ, আর Cycles আলো ও ছায়াযুক্ত, তবে ধীর।';
// / 'Renderer'
$Gui2Text260 = 'রেন্ডারার';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = '{file} দ্বিতীয় উপায়ে রূপান্তর করা হয়েছে, কারণ প্রথম উপায়টি ব্যর্থ হয়েছে। এতে {lack} না-ও থাকতে পারে।';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = '{file} দ্বিতীয় উপায়ে রূপান্তর করা হয়েছে, কারণ প্রথম উপায়টি ব্যর্থ হয়েছে। প্রথম উপায়ে যা তৈরি হয় তার থেকে এটি আলাদা হতে পারে।';
// / 'the model's animation'
$Gui2Text263 = 'মডেলের অ্যানিমেশন';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = '{file} সংক্রমিত, তাই এটি রূপান্তর করা হয়নি।';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = '{file}-এ একবারের রূপান্তরে যত ছবি বা পৃষ্ঠা নেওয়া যায় তার চেয়ে বেশি আছে। সর্বোচ্চ {limit}টি।';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = 'এই সার্ভার একটি ছবির জন্য যত মেমোরি দেয়, {file}-এর তার চেয়ে বেশি লাগে, তাই এটি রূপান্তর করা হয়নি।';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = 'এই সার্ভার যত বড় ফাইল আনে, {file} তার চেয়ে বড়, তাই শুধু এর প্রথম অংশটি রাখা হয়েছে।';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = '{file} আর এখানে নেই বা ব্যবহার করা যায়নি, তাই এটি বাদ দেওয়া হয়েছে।';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'ধাপ {step} যে ফাইলগুলো পাঠিয়েছে';
// / 'Infected: '
$Gui2Text270 = 'সংক্রমিত: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'এই সার্ভার তার টুলগুলো যে স্যান্ডবক্সে চলে তা তৈরি করতে পারেনি, তাই এটি প্রত্যাখ্যান করা হয়েছে। প্রশাসককে README.md-এ যেভাবে বলা আছে সেভাবে কন্টেইনারটি চালু করতে হবে। ত্রুটি {errors}।';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'এই সার্ভার তার টুলগুলো যে স্যান্ডবক্সে চলে তা তৈরি করতে পারেনি, তাই এটি প্রত্যাখ্যান করা হয়েছে। প্রশাসককে README.md-এ যেভাবে বলা আছে সেভাবে Bubblewrap ইনস্টল বা মেরামত করতে হবে। ত্রুটি {errors}।';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'স্ক্যান করা যায়নি, তাই পাঠানো হয়নি: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'আপনার ব্রাউজার ক্লিপবোর্ডে কপি করা সমর্থন করে না।';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'আমাদের পরিষেবার <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>শর্তাবলী</a> এবং <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>গোপনীয়তা নীতি</a> দেখুন';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'সাইন ইন করুন';
// / 'Sign out'
$GuiAuthText2 = 'সাইন আউট করুন';
// / 'Create an account'
$GuiAuthText3 = 'অ্যাকাউন্ট তৈরি করুন';
// / 'Username'
$GuiAuthText4 = 'ব্যবহারকারীর নাম';
// / 'Password'
$GuiAuthText5 = 'পাসওয়ার্ড';
// / 'Email address'
$GuiAuthText6 = 'ইমেল ঠিকানা';
// / 'Code'
$GuiAuthText7 = 'কোড';
// / 'New password'
$GuiAuthText8 = 'নতুন পাসওয়ার্ড';
// / 'Confirm your account'
$GuiAuthText9 = 'আপনার অ্যাকাউন্ট নিশ্চিত করুন';
// / 'Recover your account'
$GuiAuthText10 = 'আপনার অ্যাকাউন্ট পুনরুদ্ধার করুন';
// / 'Choose a new password'
$GuiAuthText11 = 'নতুন পাসওয়ার্ড বেছে নিন';
// / 'Send the code again'
$GuiAuthText12 = 'কোড আবার পাঠান';
// / 'Forgot your password?'
$GuiAuthText13 = 'পাসওয়ার্ড ভুলে গেছেন?';
// / 'Have a code?'
$GuiAuthText14 = 'কোড আছে?';
// / 'Back to sign in'
$GuiAuthText15 = 'সাইন ইনে ফিরে যান';
// / 'Continue without signing in'
$GuiAuthText16 = 'সাইন ইন না করেই চালিয়ে যান';
// / 'Signed in as'
$GuiAuthText17 = 'যে নামে সাইন ইন:';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'এই সার্ভারে এখন সাইন ইন করা যাচ্ছে না।';
// / 'Confirm'
$GuiAuthText19 = 'নিশ্চিত করুন';
// / 'Send a code'
$GuiAuthText20 = 'কোড পাঠান';
// / 'Change password'
$GuiAuthText21 = 'পাসওয়ার্ড বদলান';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'ব্যবহারকারীর নাম বা পাসওয়ার্ড সঠিক নয়।';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'অনেক বেশি চেষ্টা হয়েছে। কয়েক মিনিট অপেক্ষা করে আবার চেষ্টা করুন।';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'প্রথমে আমাদের ইমেল করা কোড দিয়ে আপনার অ্যাকাউন্ট নিশ্চিত করুন।';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'এই অ্যাকাউন্ট সাইন ইন করতে পারবে না। প্রশাসকের সঙ্গে যোগাযোগ করুন।';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'এখানে নতুন অ্যাকাউন্ট তৈরি করা যায় না। প্রশাসকের সঙ্গে যোগাযোগ করুন।';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'ব্যবহারকারীর নামে ৩ থেকে ৬৪টি অক্ষর, অঙ্ক, বিন্দু, ড্যাশ বা আন্ডারস্কোর থাকে, এবং এটি একটি অক্ষর বা অঙ্ক দিয়ে শুরু হয়।';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'এই ব্যবহারকারীর নামটি আগেই নেওয়া হয়েছে। অন্য একটি বেছে নিন।';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'এই ইমেল ঠিকানা ব্যবহার করা যাবে না।';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'পাসওয়ার্ডে অন্তত এতগুলি অক্ষর থাকতে হবে:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'আপনার অ্যাকাউন্ট তৈরি হয়েছে। এটি নিশ্চিত করার জন্য আমরা আপনাকে একটি কোড ইমেল করেছি।';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'আপনার অ্যাকাউন্ট তৈরি হয়েছে, কিন্তু এই সার্ভার আপনাকে কোড ইমেল করতে পারেনি। প্রশাসকের সঙ্গে যোগাযোগ করুন।';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'আপনার অ্যাকাউন্ট তৈরি হয়েছে। এখন আপনি সাইন ইন করতে পারেন।';
// / 'That code is not right.'
$GuiAuthText34 = 'এই কোডটি সঠিক নয়।';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'এই কোডটি আর ব্যবহার করা যাবে না। নতুন একটি চেয়ে নিন।';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'আপনার অ্যাকাউন্ট নিশ্চিত হয়েছে। এখন আপনি সাইন ইন করতে পারেন।';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'সেই অ্যাকাউন্ট নিশ্চিতকরণের অপেক্ষায় থাকলে একটি নতুন কোড পাঠানো হচ্ছে।';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'সেই অ্যাকাউন্ট থাকলে তার ইমেল ঠিকানায় একটি কোড পাঠানো হচ্ছে।';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'আপনার পাসওয়ার্ড বদলানো হয়েছে। এখন আপনি সাইন ইন করতে পারেন।';
// / 'You have been signed out.'
$GuiAuthText40 = 'আপনি সাইন আউট হয়েছেন।';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'আপনাকে সাইন আউট করা হয়েছে, কারণ আপনার সাইন ইন অন্য কোথাও ব্যবহৃত হয়েছে।';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'সার্ভার সাড়া দেয়নি। আবার চেষ্টা করুন।';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'এই সার্ভারে অ্যাকাউন্ট পুনরুদ্ধার করা যায় না।';
// / 'Delete my files'
$GuiAuthText44 = 'আমার ফাইল মুছে ফেলুন';
// / 'Never'
$GuiAuthText45 = 'কখনও না';
// / 'After 1 hour'
$GuiAuthText46 = '১ ঘণ্টা পরে';
// / 'After 1 day'
$GuiAuthText47 = '১ দিন পরে';
// / 'After 1 week'
$GuiAuthText48 = '১ সপ্তাহ পরে';
// / 'After 30 days'
$GuiAuthText49 = '৩০ দিন পরে';
// / 'Save'
$GuiAuthText50 = 'সংরক্ষণ করুন';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'কোনো ফাইল এত সময় অপরিবর্তিত থাকলে তা মুছে ফেলা হয়।';
// / 'Saved.'
$GuiAuthText52 = 'সংরক্ষিত হয়েছে।';
// / 'It could not be saved.'
$GuiAuthText53 = 'সংরক্ষণ করা যায়নি।';
// / -----------------------------------------------------------------------------------