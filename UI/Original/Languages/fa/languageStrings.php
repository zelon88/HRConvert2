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
$CoreError = 'خطا!!! HRConvert2-2، این فایل نمی‌تواند درخواست شما را پردازش کند! لطفاً فایل خود را به جای آن به convertCore.php ارسال کنید!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'هر چیزی را تبدیل کنید!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
if (!is_numeric($FileCount)) $FileCount = 'تعداد نامشخصی';
$FCPlural1 = ' عدد فایل معتبر';
$FCPlural2 = '‌های شما اکنون آماده تبدیل با استفاده از گزینه‌های زیر هستند';
if ($FileCount == 1) {
  $FCPlural1 = ' عدد فایل معتبر';
  $FCPlural2 = ' شما اکنون آماده تبدیل با استفاده از گزینه‌های زیر است'; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'برای بارگذاری، اینجا کلیک کنید، ضربه بزنید یا فایل‌ها را رها کنید.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'زبان';
// / 'Color'
$GuiSelectorText2 = 'رنگ';
// / 'Interface'
$GuiSelectorText3 = 'رابط کاربری';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'نمایش گزینه‌های زبان، رنگ و رابط کاربری';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'مبدل، استخراج‌کننده و فشرده‌ساز آنلاین فایل';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com\'>HRConvert2</a> by <a href=\'https://github.com\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = $ApplicationName.' بر اساس برنامه وب متن‌باز <a href=\'https://github.com\'>HRConvert2</a> اثر <a href=\'https://github.com\'>Zelon88</a> توسعه یافته است که فایل‌ها را بدون ردیابی کاربران در اینترنت یا نقض مالکیت معنوی شما تبدیل می‌کند.';
// / 'More Info ...'
$Gui1Text3 = 'اطلاعات بیشتر ...';
// / 'Less Info ...'
$Gui1Text4 = 'اطلاعات کمتر ...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'تمام داده‌های ارائه شده توسط کاربر به طور خودکار حذف می‌شوند، بنابراین نیازی نیست نگران از دست رفتن اطلاعات شخصی یا دارایی خود در هنگام استفاده از خدمات ما باشید.';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'در حال حاضر '.$ApplicationName.' از '.$SupportedFormatCount.' فرمت فایل مختلف پشتیبانی می‌کند، از جمله اسناد، صفحات گسترده، تصاویر، رسانه‌ها، مدل‌های سه‌بعدی، نقشه‌های CAD، فایل‌های برداری، بایگانی‌ها، ایمیج‌های دیسک و غیره.';
// / 'View Supported Formats ...'
$Gui1Text7 = 'مشاهده فرمت‌های پشتیبانی شده ...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'پنهان کردن فرمت‌های پشتیبانی شده ...';
// / 'Supported Formats'
$Gui1Text9 = 'فرمت‌های پشتیبانی شده';
// / 'Audio Formats'
$Gui1Text10 = 'فرمت‌های صوتی';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'از نرخ داده (Bitrate) مشخصی پشتیبانی می‌کند.';
// / 'Video Formats'
$Gui1Text12 = 'فرمت‌های ویدئویی';
// / 'Stream Formats'
$Gui1Text13 = 'فرمت‌های استریم';
// / 'Document Formats'
$Gui1Text14 = 'فرمت‌های سند';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'فرمت‌های صفحه گسترده';
// / 'Presentation Formats'
$Gui1Text16 = 'فرمت‌های ارائه';
// / 'Archive Formats'
$Gui1Text17 = 'فرمت‌های بایگانی';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'می‌تواند بین فرمت‌های بایگانی انتخاب شده و فرمت‌های ایمیج دیسک تبدیل انجام دهد.';
// / 'Image Formats'
$Gui1Text19 = 'فرمت‌های تصویر';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'می‌تواند تصاویر اسناد را به فرمت‌های متنی و سند تبدیل کند.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'از تغییر اندازه و چرخش پشتیبانی می‌کند.';
// / '3D Model Formats'
$Gui1Text22 = 'فرمت‌های مدل سه‌بعدی';
// / 'Drawing Formats'
$Gui1Text23 = 'فرمت‌های نقشه کشی';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'می‌تواند فرمت‌های نقشه‌کشی را به فرمت‌های تصویری تبدیل کند.';
// / 'OCR Support'
$Gui1Text25 = 'پشتیبانی از OCR';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'عملیات OCR از فرمت‌های ورودی زیر پشتیبانی می‌کند...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'عملیات OCR از فرمت‌های خروجی زیر پشتیبانی می‌کند...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'فایل‌ها را با کلیک کردن، ضربه زدن یا رها کردن آن‌ها در کادر زیر انتخاب کنید.';
// / 'Continue ...'
$Gui1Text29 = 'ادامه ...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'می‌تواند فرمت‌های استریم را به فرمت‌های ویدئویی تبدیل کند.';
// / 'Subtitle Formats'
$Gui1Text31 = 'فرمت‌های زیرنویس';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'فرمت‌های OpenSCAD';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'سورس OpenSCAD را به فرمت‌های مدل سه‌بعدی رندر می‌کند.';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'ارجاعات فایل در سورس‌های بارگذاری شده حذف می‌شوند، مگر اینکه سرور اجازه پردازش آن‌ها را بدهد.';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'همه فایل‌های بارگذاری‌شده حذف و نشست جدیدی آغاز شود؟';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'شروع دوباره';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'تازه‌سازی';
// / 'Data Formats'
$Gui1Text38 = 'فرمت‌های داده';
// / 'Email Formats'
$Gui1Text39 = 'فرمت‌های ایمیل';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'می‌تواند تصاویر را ردیابی کرده و به نقاشی‌های برداری تبدیل کند.';
// / 'Graph Formats'
$Gui1Text41 = 'فرمت‌های گراف';
// / 'Vector Formats'
$Gui1Text42 = 'فرمت‌های برداری';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'گزینه‌های تبدیل فایل';
// / 'Download'
$Gui2Text5 = 'دانلود';
// / 'Share'
$Gui2Text6 = 'اشتراک‌گذاری';
// / 'Close Share Options'
$Gui2Text7 = 'بستن گزینه‌های اشتراک‌گذاری';
// / 'Virus Scan'
$Gui2Text8 = 'اسکن ویروس';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'بستن گزینه‌های اسکن ویروس';
// / 'Archive'
$Gui2Text10 = 'بایگانی';
// / 'Close Archive Options'
$Gui2Text11 = 'بستن گزینه‌های بایگانی';
// / 'OCR'
$Gui2Text12 = 'OCR';
// / 'Close OCR Options'
$Gui2Text13 = 'بستن گزینه‌های OCR';
// / 'Convert'
$Gui2Text14 = 'تبدیل';
// / 'Close Convert Options'
$Gui2Text15 = 'بستن گزینه‌های تبدیل';
// / 'Archive This File'
$Gui2Text16 = 'بایگانی کردن این فایل';
// / 'Specify Filename: '
$Gui2Text17 = 'تعیین نام فایل: ';
// / 'Format'
$Gui2Text18 = 'فرمت';
// / 'Share This File'
$Gui2Text23 = 'اشتراک‌گذاری این فایل';
// / 'Link Status: '
$Gui2Text24 = 'وضعیت لینک: ';
// / 'Not Generated'
$Gui2Text25 = 'ایجاد نشده';
// / 'Generated'
$Gui2Text26 = 'ایجاد شده';
// / 'Clipboard Status: '
$Gui2Text27 = 'وضعیت کلیپ‌بورد: ';
// / 'Copied'
$Gui2Text28 = 'کپی شد';
// / 'File Link: '
$Gui2Text29 = 'لینک فایل: ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = 'شما تعداد '.$FileCount.$FCPlural1.' را در '.$ApplicationName.' بارگذاری کرده‌اید.';
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = 'فایل'.$FCPlural2.'.';
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'ایجاد لینک و کپی در کلیپ‌بورد';
// / 'Generate Link'
$Gui2Text33 = 'ایجاد لینک';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'اسکن این فایل برای ویروس';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'اسکن فایل با ScanCore';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'اسکن فایل با ClamAV';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'اسکن فایل با ScanCore و ClamAV';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'انجام تشخیص نوری نویسه‌ها (OCR) روی این فایل';
// / 'Method'
$Gui2Text39 = 'روش';
// / 'Simple'
$Gui2Text40 = 'ساده';
// / 'Advanced'
$Gui2Text41 = 'پیشرفته';
// / 'Convert This Archive'
$Gui2Text42 = 'تبدیل این فایل بایگانی';
// / 'Convert This Document'
$Gui2Text43 = 'تبدیل این سند';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'تبدیل این صفحه گسترده';
// / 'Convert This Audio'
$Gui2Text45 = 'تبدیل این فایل صوتی';
// / 'Convert This Video'
$Gui2Text46 = 'تبدیل این ویدئو';
// / 'Convert This Stream'
$Gui2Text47 = 'تبدیل این استریم';
// / 'Convert This 3D Model'
$Gui2Text48 = 'تبدیل این مدل سه‌بعدی';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'تبدیل این نقشه فنی یا فایل برداری';
// / 'Convert This Image'
$Gui2Text50 = 'تبدیل این تصویر';
// / 'Archive File'
$Gui2Text51 = 'بایگانی کردن فایل';
// / 'Convert Into Document'
$Gui2Text52 = 'تبدیل به سند';
// / 'Archive Files'
$Gui2Text53 = 'بایگانی کردن فایل‌ها';
// / 'Convert Document'
$Gui2Text54 = 'تبدیل سند';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'تبدیل صفحه گسترده';
// / 'Convert Presentation'
$Gui2Text56 = 'تبدیل ارائه';
// / 'Convert Audio'
$Gui2Text57 = 'تبدیل فایل صوتی';
// / 'Convert Video'
$Gui2Text58 = 'تبدیل ویدئو';
// / 'Convert Stream'
$Gui2Text59 = 'تبدیل استریم';
// / 'Convert Model'
$Gui2Text60 = 'تبدیل مدل';
// / 'Convert Drawing'
$Gui2Text61 = 'تبدیل نقشه';
// / 'Convert Image'
$Gui2Text62 = 'تبدیل تصویر';
// / 'Width & Height'
$Gui2Text64 = 'عرض و ارتفاع: ';
// / 'Rotate: '
$Gui2Text65 = 'چرخش: ';
// / 'Bitrate: '
$Gui2Text66 = 'نرخ داده: ';
// / 'Delete'
$Gui2Text67 = 'حذف';
// / 'Close Delete Options'
$Gui2Text68 = 'بستن گزینه‌های حذف';
// / 'Delete This File'
$Gui2Text69 = 'حذف این فایل';
// / 'Confirm Delete'
$Gui2Text70 = 'تایید حذف';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'امکان تبدیل این فایل وجود ندارد! نام آن را تغییر دهید.';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'امکان انجام اسکن ویروس روی این فایل وجود ندارد!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'لینک فایل در کلیپ‌بورد کپی شد!';
// / 'Operation Failed!'
$Gui2Text74 = 'عملیات ناموفق بود!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'تبدیل این زیرنویس‌ها';
// / 'Convert Subtitles'
$Gui2Text76 = 'تبدیل زیرنویس';
// / 'Convert This Presentation'
$Gui2Text77 = 'تبدیل این ارائه';
// / 'Convert This XPS File'
$Gui2Text78 = 'تبدیل این فایل XPS';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'رندر این مدل OpenSCAD';
// / 'Render Model'
$Gui2Text80 = 'رندر مدل';
// / 'Convert This E-Book'
$Gui2Text81 = 'تبدیل این کتاب الکترونیکی';
// / 'Convert E-Book'
$Gui2Text82 = 'تبدیل کتاب الکترونیکی';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'نشانی مبدأ فهرست پخش، تنها در صورت استفاده از مسیرهای نسبی لازم است';
// / 'Download A File From A URL'
$Gui2Text84 = 'دانلود یک فایل از نشانی اینترنتی';
// / 'Fetch'
$Gui2Text85 = 'دریافت';
// / 'Identify'
$Gui2Text86 = 'شناسایی';
// / 'Close Identify Options'
$Gui2Text87 = 'بستن گزینه‌های شناسایی';
// / 'Identify This File'
$Gui2Text88 = 'شناسایی این فایل';
// / 'Size: '
$Gui2Text89 = 'اندازه: ';
// / 'Modified: '
$Gui2Text90 = 'تاریخ تغییر: ';
// / 'Type: '
$Gui2Text91 = 'نوع: ';
// / 'MIME Type: '
$Gui2Text92 = 'نوع MIME: ';
// / 'Character Set: '
$Gui2Text93 = 'مجموعه نویسه: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'پسوند با محتوا مطابقت دارد: ';
// / 'Details: '
$Gui2Text95 = 'جزئیات: ';
// / 'Notes: '
$Gui2Text96 = 'یادداشت‌ها: ';
// / 'Save report as file'
$Gui2Text97 = 'ذخیره گزارش به‌صورت فایل';
// / 'Yes'
$Gui2Text100 = 'بله';
// / 'No'
$Gui2Text101 = 'خیر';
// / 'Unknown'
$Gui2Text102 = 'نامشخص';
// / 'Cannot identify this file!'
$Gui2Text103 = 'امکان شناسایی این فایل وجود ندارد!';
// / 'Sort By: '
$Gui2Text104 = 'مرتب‌سازی بر اساس: ';
// / 'Name'
$Gui2Text105 = 'نام';
// / 'Size'
$Gui2Text106 = 'اندازه';
// / 'Date'
$Gui2Text107 = 'تاریخ';
// / 'Type'
$Gui2Text108 = 'نوع';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'انتخاب';
// / 'Select All'
$Gui2Text110 = 'انتخاب همه';
// / 'Select None'
$Gui2Text111 = 'لغو انتخاب همه';
// / 'Select By Type'
$Gui2Text112 = 'انتخاب بر اساس نوع';
// / 'Selected: '
$Gui2Text113 = 'انتخاب‌شده: ';
// / 'Documents'
$Gui2Text114 = 'اسناد';
// / 'Spreadsheets'
$Gui2Text115 = 'صفحه‌گسترده‌ها';
// / 'Presentations'
$Gui2Text116 = 'ارائه‌ها';
// / 'Images'
$Gui2Text117 = 'تصاویر';
// / 'Audio'
$Gui2Text118 = 'صوت';
// / 'Video'
$Gui2Text119 = 'ویدئو';
// / 'Archives'
$Gui2Text120 = 'بایگانی‌ها';
// / 'E-Books'
$Gui2Text121 = 'کتاب‌های الکترونیکی';
// / '3D Models'
$Gui2Text122 = 'مدل‌های سه‌بعدی';
// / 'Drawings'
$Gui2Text123 = 'نقشه‌ها';
// / 'Vector Images'
$Gui2Text124 = 'تصاویر برداری';
// / 'Subtitles'
$Gui2Text125 = 'زیرنویس‌ها';
// / 'OpenSCAD Files'
$Gui2Text126 = 'فایل‌های OpenSCAD';
// / 'Streams'
$Gui2Text127 = 'استریم‌ها';
// / 'Workflows'
$Gui2Text128 = 'گردش‌کارها';
// / 'Selected Files'
$Gui2Text129 = 'فایل‌های انتخاب‌شده';
// / 'Select files in the list below.'
$Gui2Text130 = 'فایل‌ها را از فهرست زیر انتخاب کنید.';
// / 'Select By Name: '
$Gui2Text131 = 'انتخاب بر اساس نام: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = 'از * و ? به‌عنوان نویسه‌های جایگزین استفاده کنید، یا یک عبارت منظم را بین دو خط مورب بنویسید.';
// / 'Workflow'
$Gui2Text133 = 'گردش‌کار';
// / 'Choose a workflow'
$Gui2Text134 = 'یک گردش‌کار انتخاب کنید';
// / 'Run'
$Gui2Text135 = 'اجرا';
// / 'Stop'
$Gui2Text136 = 'توقف';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'فایل‌های انتخاب‌شدهٔ قابل استفاده: {fit} از {count}.';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'مرحله {step} از {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'فایل {done} از {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'در انتظار سرور.';
// / 'Starting.'
$Gui2Text141 = 'در حال شروع.';
// / 'Finished.'
$Gui2Text142 = 'تمام شد.';
// / 'Stopping.'
$Gui2Text143 = 'در حال توقف.';
// / 'Stopped.'
$Gui2Text144 = 'متوقف شد.';
// / 'Files made: '
$Gui2Text145 = 'فایل‌های ساخته‌شده: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'گردش‌کارها در این سرور در دسترس نیستند.';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'هیچ گردش‌کاری روی این سرور نصب نشده است.';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'آن گردش‌کار دیگر در دسترس نیست.';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'این گردش‌کار نمی‌تواند از هیچ‌یک از فایل‌های انتخاب‌شده استفاده کند.';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'برای یک گردش‌کار فایل‌های بیش از حد انتخاب شده است.';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'سرور مشغول است. چند دقیقهٔ دیگر دوباره تلاش کنید.';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'یک گردش‌کار هم‌اکنون در این نشست در حال اجراست.';
// / 'The workflow could not be started.'
$Gui2Text153 = 'گردش‌کار شروع نشد.';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'یکی از مراحل گردش‌کار ناموفق بود.';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'یک ویروس پیدا شد، بنابراین گردش‌کار متوقف شد.';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'زمان گردش‌کار به پایان رسید.';
// / 'The workflow made too many files.'
$Gui2Text157 = 'گردش‌کار فایل‌های بیش از حد ساخت.';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'سرور برای تمام کردن گردش‌کار بیش از حد مشغول بود.';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'عملیاتی که این گردش‌کار به آن نیاز دارد در دسترس نیست.';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'گردش‌کار به‌طور غیرمنتظره متوقف شد.';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'پایپ‌لاین‌های در دسترس';
// / 'Select a pipeline above...'
$Gui2Text162 = 'یک پایپ‌لاین را از بالا انتخاب کنید...';
// / 'Select Pipeline...'
$Gui2Text163 = 'انتخاب پایپ‌لاین...';
// / 'Select Files...'
$Gui2Text164 = 'انتخاب فایل‌ها...';
// / 'Add a step'
$Gui2Text165 = 'افزودن یک مرحله';
// / 'Options'
$Gui2Text166 = 'گزینه‌ها';
// / 'Back'
$Gui2Text167 = 'بازگشت';
// / 'Take: '
$Gui2Text168 = 'ورودی: ';
// / 'the selected files'
$Gui2Text169 = 'فایل‌های انتخاب‌شده';
// / 'the files step {step} made'
$Gui2Text170 = 'فایل‌هایی که مرحله {step} ساخت';
// / 'each file on its own'
$Gui2Text171 = 'هر فایل جداگانه';
// / 'all files together'
$Gui2Text172 = 'همه فایل‌ها با هم';
// / 'Only these kinds: '
$Gui2Text173 = 'فقط این انواع: ';
// / 'Only these extensions: '
$Gui2Text174 = 'فقط این پسوندها: ';
// / 'Smallest size: '
$Gui2Text175 = 'کمترین اندازه: ';
// / 'Largest size: '
$Gui2Text176 = 'بیشترین اندازه: ';
// / 'In the order they arrive'
$Gui2Text177 = 'به ترتیب رسیدن';
// / 'all files'
$Gui2Text178 = 'همه فایل‌ها';
// / 'all {kind}'
$Gui2Text179 = 'همهٔ {kind}';
// / 'Width: '
$Gui2Text180 = 'عرض: ';
// / 'Height: '
$Gui2Text181 = 'ارتفاع: ';
// / 'My workflow'
$Gui2Text182 = 'گردش‌کار من';
// / 'New'
$Gui2Text183 = 'جدید';
// / 'Import'
$Gui2Text184 = 'وارد کردن';
// / 'Export'
$Gui2Text185 = 'صادر کردن';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'این سرور نمی‌تواند این گردش‌کار را اجرا کند.';
// / 'The file could not be read.'
$Gui2Text187 = 'فایل خوانده نشد.';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'سازنده گردش‌کار در این سرور در دسترس نیست.';
// / 'Status'
$Gui2Text189 = 'وضعیت';
// / 'A workflow is running.'
$Gui2Text190 = 'یک گردش‌کار در حال اجراست.';
// / 'No workflow is running.'
$Gui2Text191 = 'هیچ گردش‌کاری در حال اجرا نیست.';
// / 'Extract'
$Gui2Text192 = 'استخراج';
// / 'Close Extract Options'
$Gui2Text193 = 'بستن گزینه‌های استخراج';
// / 'Extract This Archive'
$Gui2Text194 = 'استخراج این بایگانی';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'هر فایلی که در آن است به فایل‌های شما افزوده می‌شود، با نام خودش یا نخستین نام آزاد پس از آن.';
// / 'Extract Files'
$Gui2Text196 = 'استخراج فایل‌ها';
// / 'to {format}'
$Gui2Text197 = 'به {format}';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'این گردش‌کار فایل‌ها را حذف می‌کند. فایل حذف‌شده را نمی‌توان بازگرداند.';
// / 'Delete & Run'
$Gui2Text199 = 'حذف و اجرا';
// / 'Cancel'
$Gui2Text200 = 'لغو';
// / 'Rename'
$Gui2Text201 = 'تغییر نام';
// / 'Close Rename Options'
$Gui2Text202 = 'بستن گزینه‌های تغییر نام';
// / 'Rename This File'
$Gui2Text203 = 'تغییر نام این فایل';
// / 'New Name'
$Gui2Text204 = 'نام جدید';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'از {name} برای نام فعلی، از {n} برای جایگاه آن در میان فایل‌های انتخاب‌شده و از {date} برای تاریخ امروز استفاده کنید. پسوند آن حفظ می‌شود.';
// / 'Strip Metadata'
$Gui2Text206 = 'حذف فراداده';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'بستن گزینه‌های فراداده';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'حذف فراداده از این فایل';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'یک نسخه در کنار آن ساخته می‌شود، بدون نویسندگان، مکان‌ها، تاریخ‌ها و نرم‌افزاری که آن را ساخته است. آنچه نشان می‌دهد همان‌طور می‌ماند.';
// / 'Merge PDFs'
$Gui2Text210 = 'ادغام PDF‌ها';
// / 'Split PDF'
$Gui2Text211 = 'تقسیم PDF';
// / 'Merge Or Split'
$Gui2Text212 = 'ادغام یا تقسیم';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'بستن گزینه‌های ادغام و تقسیم';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'ادغام PDF‌های انتخاب‌شده در یک فایل';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'صفحه‌ها به همان ترتیبی می‌آیند که PDF‌ها انتخاب شده‌اند.';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'برای ادغام، دو PDF یا بیشتر انتخاب کنید.';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'ساخت یک PDF از هر صفحه';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'هر فایل انتخاب‌شده نیز همراه آن حذف می‌شود: {count} فایل.';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'نام هر فایل انتخاب‌شده نیز همراه آن تغییر می‌کند: {count} فایل.';
// / 'Library'
$Gui2Text220 = 'کتابخانه';
// / 'from Selected Files'
$Gui2Text221 = 'از فایل‌های انتخاب‌شده';
// / 'from Step {step}'
$Gui2Text222 = 'از مرحله {step}';
// / 'Preview'
$Gui2Text223 = 'پیش‌نمایش';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'اگر گردش‌کار الان اجرا شود، هر مرحله این فایل‌ها را برمی‌دارد:';
// / 'Left out: '
$Gui2Text225 = 'کنار گذاشته‌شده: ';
// / 'No files.'
$Gui2Text226 = 'هیچ فایلی نیست.';
// / 'every file in the list when it runs'
$Gui2Text227 = 'همه فایل‌های فهرست هنگام اجرای مرحله';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'این گردش‌کار این فایل‌ها را حذف می‌کند. فایل حذف‌شده را نمی‌توان بازگرداند.';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'یکی از مراحل خطا داشت، پس گردش‌کار پیش از مرحله‌ای که فایل‌ها را حذف می‌کند متوقف شد.';
// / 'Install for all users'
$Gui2Text230 = 'نصب برای همه کاربران';
// / 'Description, shown to every user'
$Gui2Text231 = 'توضیح، که به هر کاربر نشان داده می‌شود';
// / 'Descriptions in other languages'
$Gui2Text232 = 'توضیحات به زبان‌های دیگر';
// / 'Stage for root to install'
$Gui2Text233 = 'آماده‌سازی برای نصب توسط root';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'آماده شد. برای نصب برای همه کاربران، این را روی سرور به‌عنوان root اجرا کنید:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'این گردش‌کار برای همه کاربران جای {name} را می‌گیرد.';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'گردش‌کار آماده نشد.';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'یک توضیح بیش از ۵۰۰ نویسه است یا نویسه‌ای دارد که نمی‌توان نمایش داد.';
// / 'Passed on unchanged: '
$Gui2Text238 = 'بدون تغییر منتقل‌شده: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'مشکوک، اما آلودگی تأیید نشده: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'به‌طور کامل اسکن نشده: ';
// / 'Convert This Data File'
$Gui2Text241 = 'تبدیل این فایل داده';
// / 'Convert Data File'
$Gui2Text242 = 'تبدیل فایل داده';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'تبدیل این سند LaTeX';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'ردیابی این تصویر به یک نقاشی برداری';
// / 'Trace Image'
$Gui2Text245 = 'ردیابی تصویر';
// / 'Convert This Email'
$Gui2Text246 = 'تبدیل این ایمیل';
// / 'Convert Email'
$Gui2Text247 = 'تبدیل ایمیل';
// / 'Convert This Markup Document'
$Gui2Text248 = 'تبدیل این سند نشانه‌گذاری';
// / 'Data Files'
$Gui2Text249 = 'فایل‌های داده';
// / 'LaTeX Documents'
$Gui2Text250 = 'اسناد LaTeX';
// / 'Emails'
$Gui2Text251 = 'ایمیل‌ها';
// / 'Markup Documents'
$Gui2Text252 = 'اسناد نشانه‌گذاری';
// / 'Convert This Graph'
$Gui2Text253 = 'تبدیل این گراف';
// / 'Convert Graph'
$Gui2Text254 = 'تبدیل گراف';
// / 'Graphs'
$Gui2Text255 = 'گراف‌ها';
// / 'Preview'
$Gui2Text256 = 'پیش‌نمایش';
// / 'Close Preview Options'
$Gui2Text257 = 'بستن گزینه‌های پیش‌نمایش';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'کشیدن تصویری از این مدل';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'تصویری از آن در کنارش کشیده می‌شود، از بالا و از یک سو. Workbench سریع و ساده است، و Cycles نورپردازی و سایه‌زنی دارد، اما کندتر است.';
// / 'Renderer'
$Gui2Text260 = 'موتور رندر';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = '{file} به روش دوم تبدیل شد، چون روش اول ناموفق بود. ممکن است {lack} را نداشته باشد.';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = '{file} به روش دوم تبدیل شد، چون روش اول ناموفق بود. ممکن است با آنچه روش اول می‌سازد فرق داشته باشد.';
// / 'the model's animation'
$Gui2Text263 = 'پویانمایی مدل';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = '{file} آلوده است، بنابراین تبدیل نشد.';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = '{file} تصویر یا صفحهٔ بیشتری از آنچه یک تبدیل می‌پذیرد دارد. حداکثر {limit} است.';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = '{file} به حافظه‌ای بیش از آنچه این سرور برای یک تصویر مجاز می‌داند نیاز دارد، بنابراین تبدیل نشد.';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = '{file} بزرگ‌تر از آن است که این سرور دریافت می‌کند، بنابراین فقط بخش نخست آن نگه داشته شد.';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = '{file} دیگر اینجا نیست یا نمی‌شد از آن استفاده کرد، بنابراین کنار گذاشته شد.';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'فایل‌هایی که مرحله {step} منتقل کرد';
// / 'Infected: '
$Gui2Text270 = 'آلوده: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'این سرور نتوانست جعبهٔ شنی (sandbox) را که ابزارهایش در آن اجرا می‌شوند بسازد، بنابراین این درخواست رد شد. مدیر باید کانتینر را همان‌طور که README.md می‌گوید اجرا کند. خطای {errors}.';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'این سرور نتوانست جعبهٔ شنی (sandbox) را که ابزارهایش در آن اجرا می‌شوند بسازد، بنابراین این درخواست رد شد. مدیر باید Bubblewrap را همان‌طور که README.md می‌گوید نصب یا تعمیر کند. خطای {errors}.';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'اسکن نشده، بنابراین منتقل نشده: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'مرورگر شما از کپی کردن در کلیپ‌بورد پشتیبانی نمی‌کند!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'از <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>شرایط خدمات</a> و <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>سیاست حریم خصوصی</a> ما دیدن کنید';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'ورود';
// / 'Sign out'
$GuiAuthText2 = 'خروج';
// / 'Create an account'
$GuiAuthText3 = 'ساخت حساب';
// / 'Username'
$GuiAuthText4 = 'نام کاربری';
// / 'Password'
$GuiAuthText5 = 'گذرواژه';
// / 'Email address'
$GuiAuthText6 = 'نشانی ایمیل';
// / 'Code'
$GuiAuthText7 = 'کد';
// / 'New password'
$GuiAuthText8 = 'گذرواژه جدید';
// / 'Confirm your account'
$GuiAuthText9 = 'حساب خود را تأیید کنید';
// / 'Recover your account'
$GuiAuthText10 = 'حساب خود را بازیابی کنید';
// / 'Choose a new password'
$GuiAuthText11 = 'یک گذرواژه جدید انتخاب کنید';
// / 'Send the code again'
$GuiAuthText12 = 'ارسال دوباره کد';
// / 'Forgot your password?'
$GuiAuthText13 = 'گذرواژه را فراموش کرده‌اید؟';
// / 'Have a code?'
$GuiAuthText14 = 'کد دارید؟';
// / 'Back to sign in'
$GuiAuthText15 = 'بازگشت به ورود';
// / 'Continue without signing in'
$GuiAuthText16 = 'ادامه بدون ورود';
// / 'Signed in as'
$GuiAuthText17 = 'وارد شده با نام';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'ورود به این سرور در حال حاضر ممکن نیست.';
// / 'Confirm'
$GuiAuthText19 = 'تأیید';
// / 'Send a code'
$GuiAuthText20 = 'ارسال کد';
// / 'Change password'
$GuiAuthText21 = 'تغییر گذرواژه';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'نام کاربری یا گذرواژه نادرست است.';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'تلاش‌ها بیش از حد است. چند دقیقه صبر کنید و دوباره تلاش کنید.';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'ابتدا حساب خود را با کدی که برایتان ایمیل کردیم تأیید کنید.';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'این حساب نمی‌تواند وارد شود. با مدیر تماس بگیرید.';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'در اینجا نمی‌توان حساب تازه ساخت. با مدیر تماس بگیرید.';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'نام کاربری از ۳ تا ۶۴ حرف، رقم، نقطه، خط تیره یا زیرخط تشکیل می‌شود و با یک حرف یا رقم آغاز می‌شود.';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'این نام کاربری گرفته شده است. نام دیگری انتخاب کنید.';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'از این نشانی ایمیل نمی‌توان استفاده کرد.';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'کمترین تعداد نویسه‌های گذرواژه:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'حساب شما ساخته شد. کدی برای تأیید آن به ایمیلتان فرستادیم.';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'حساب شما ساخته شد، اما این سرور نتوانست کد را برایتان ایمیل کند. با مدیر تماس بگیرید.';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'حساب شما ساخته شد. اکنون می‌توانید وارد شوید.';
// / 'That code is not right.'
$GuiAuthText34 = 'این کد درست نیست.';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'این کد دیگر قابل استفاده نیست. کد تازه‌ای بخواهید.';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'حساب شما تأیید شد. اکنون می‌توانید وارد شوید.';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'اگر این حساب در انتظار تأیید باشد، کد تازه‌ای در راه است.';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'اگر این حساب وجود داشته باشد، کدی به نشانی ایمیل آن در راه است.';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'گذرواژه شما تغییر کرد. اکنون می‌توانید وارد شوید.';
// / 'You have been signed out.'
$GuiAuthText40 = 'از حساب خارج شدید.';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'از حساب خارج شدید، زیرا ورود شما در جای دیگری استفاده شد.';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'سرور پاسخ نداد. لطفاً دوباره تلاش کنید.';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'بازیابی حساب در این سرور در دسترس نیست.';
// / 'Delete my files'
$GuiAuthText44 = 'حذف فایل‌هایم';
// / 'Never'
$GuiAuthText45 = 'هرگز';
// / 'After 1 hour'
$GuiAuthText46 = 'پس از ۱ ساعت';
// / 'After 1 day'
$GuiAuthText47 = 'پس از ۱ روز';
// / 'After 1 week'
$GuiAuthText48 = 'پس از ۱ هفته';
// / 'After 30 days'
$GuiAuthText49 = 'پس از ۳۰ روز';
// / 'Save'
$GuiAuthText50 = 'ذخیره';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'هر فایلی که این مدت بدون تغییر بماند حذف می‌شود.';
// / 'Saved.'
$GuiAuthText52 = 'ذخیره شد.';
// / 'It could not be saved.'
$GuiAuthText53 = 'ذخیره نشد.';
// / -----------------------------------------------------------------------------------