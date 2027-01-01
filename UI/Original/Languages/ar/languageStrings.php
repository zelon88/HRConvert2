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
$CoreError = 'خطأ!!! HRConvert2-2 ، لا يمكن لهذا الملف معالجة طلبك! يرجى إرسال ملفك إلى convertCore.php بدلاً من ذلك!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'تحويل أي شيء!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
$FCPlural1 = '';
if (!is_numeric($FileCount)) $FileCount = 'عدد غير معروف من';
if ($FileCount === 0) $FCPlural1 = 'لقد قمت بتحميل 0 ملفات صالحة إلى '.$ApplicationName.'.';
if ($FileCount === 1) $FCPlural1 = 'لقد قمت بتحميل ملف واحد صالح إلى '.$ApplicationName.'.'; 
if ($FileCount === 2) $FCPlural1 = 'لقد قمت بتحميل ملفين صالحين إلى '.$ApplicationName.'.';
if ($FileCount >= 3) $FCPlural1 = 'لقد قمت بتحميل '.$FileCount.' ملفات صالحة إلى '.$ApplicationName.'.';
if ($FileCount >= 11) $FCPlural1 = 'لقد قمت بتحميل '.$FileCount.' ملفًا صالحًا إلى '.$ApplicationName.'.';
if ($FileCount === 100) $FCPlural1 = 'لقد قمت بتحميل '.$FileCount.' ملف صالح إلى '.$ApplicationName.'.';
if ($FileCount >= 101) $FCPlural1 = 'لقد قمت بتحميل '.$FileCount.' ملفًا صالحًا إلى '.$ApplicationName.'.';
$FCPlural2 = 'ملفاتك جاهزة الآن للتحويل باستخدام الخيارات أدناه.';
if ($FileCount === 1) $FCPlural2 = 'ملفك جاهز الآن للتحويل باستخدام الخيارات أدناه.';
if ($FileCount === 2) $FCPlural2 = 'ملفاك جاهزان الآن للتحويل باستخدام الخيارات أدناه.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'انقر أو اضغط أو أفلت الملفات هنا للتحميل.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'اللغة';
// / 'Color'
$GuiSelectorText2 = 'اللون';
// / 'Interface'
$GuiSelectorText3 = 'الواجهة';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'عرض خيارات اللغة واللون والواجهة';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'محول الملفات عبر الإنترنت ، النازع ، الضاغط';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> by <a href=\'https://github.com/zelon88\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = 'يعتمد '.$ApplicationName.' على تطبيق الويب المفتوح المصدر HRConvert2 بواسطة Zelon88 الذي يحول الملفات دون تتبع المستخدمين عبر الشبكة أو انتهاك حقوق الملكية الفكرية الخاصة بك.';
// / 'More Info ...'
$Gui1Text3 = 'مزيد من المعلومات ...';
// / 'Less Info ...'
$Gui1Text4 = 'معلومات أقل ...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'يتم مسح جميع البيانات التي يوفرها المستخدم تلقائيًا ، لذلك لا داعي للقلق بشأن مصادرة معلوماتك الشخصية أو ممتلكاتك أثناء استخدام خدماتنا.';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'يدعم '.$ApplicationName.' حاليًا '.$SupportedFormatCount.' تنسيقًا مختلفًا للملفات ، بما في ذلك المستندات وجداول البيانات والصور والوسائط والنماذج ثلاثية الأبعاد ورسومات CAD والملفات المتجهة والمحفوظات وصور القرص والمزيد.';
// / 'View Supported Formats ...'
$Gui1Text7 = 'عرض التنسيقات المدعومة ...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'إخفاء التنسيقات المدعومة ...';
// / 'Supported Formats'
$Gui1Text9 = 'التنسيقات المدعومة';
// / 'Audio Formats'
$Gui1Text10 = 'تنسيقات الصوت';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'يدعم معدل بت معين.';
// / 'Video Formats'
$Gui1Text12 = 'تنسيقات الفيديو';
// / 'Stream Formats'
$Gui1Text13 = 'تنسيقات الدفق';
// / 'Document Formats'
$Gui1Text14 = 'تنسيقات المستندات';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'تنسيقات جداول البيانات';
// / 'Presentation Formats'
$Gui1Text16 = 'تنسيقات العرض';
// / 'Archive Formats'
$Gui1Text17 = 'تنسيقات الأرشيف';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'يمكن التحويل بين تنسيقات أرشيف مختارة وتنسيقات صور القرص.';
// / 'Image Formats'
$Gui1Text19 = 'تنسيقات الصور';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'يمكن تحويل صور المستندات إلى تنسيقات المستندات.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'يدعم تغيير الحجم والتدوير.';
// / '3D Model Formats'
$Gui1Text22 = 'تنسيقات النماذج ثلاثية الأبعاد';
// / 'Drawing Formats'
$Gui1Text23 = 'تنسيقات الرسم';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'يمكن تحويل صيغ الرسم إلى صيغ الصور.';
// / 'OCR Support'
$Gui1Text25 = 'دعم التعرف البصري على الأحرف';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'تدعم عمليات التعرف الضوئي على الحروف تنسيقات الإدخال التالية ...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'تدعم عمليات التعرف الضوئي على الأحرف تنسيقات الإخراج التالية ...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'حدد الملفات بالنقر فوقها أو الضغط عليها أو إسقاطها في المربع أدناه.';
// / 'Continue ...'
$Gui1Text29 = 'يكمل ...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'يمكن تحويل صيغ الدفق إلى صيغ الفيديو.';
// / 'Subtitle Formats'
$Gui1Text31 = 'تنسيقات الترجمة';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'صيغ OpenSCAD';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'يحوّل شفرة OpenSCAD المصدرية إلى صيغ نماذج ثلاثية الأبعاد.';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'تُزال مراجع الملفات الموجودة داخل الملفات المصدرية المرفوعة ما لم يسمح الخادم بمعالجتها.';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'هل تريد حذف جميع الملفات المرفوعة وبدء جلسة جديدة؟';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'ابدأ من جديد';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'تحديث';
// / 'Data Formats'
$Gui1Text38 = 'تنسيقات البيانات';
// / 'Email Formats'
$Gui1Text39 = 'تنسيقات البريد الإلكتروني';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'يمكن تتبع الصور وتحويلها إلى رسومات متجهة.';
// / 'Graph Formats'
$Gui1Text41 = 'تنسيقات المخططات';
// / 'Vector Formats'
$Gui1Text42 = 'تنسيقات المتجهات';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'خيارات تحويل الملف';
// / 'Download'
$Gui2Text5 = 'تحميل';
// / 'Share'
$Gui2Text6 = 'يشارك';
// / 'Close Share Options'
$Gui2Text7 = 'إغلاق خيارات المشاركة';
// / 'Virus Scan'
$Gui2Text8 = 'فحص الفيروسات';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'أغلق خيارات فحص الفيروسات';
// / 'Archive'
$Gui2Text10 = 'أرشيف';
// / 'Close Archive Options'
$Gui2Text11 = 'إغلاق خيارات الأرشيف';
// / 'OCR'
$Gui2Text12 = 'التعرف الضوئي على الحروف';
// / 'Close OCR Options'
$Gui2Text13 = 'أغلق خيارات OCR';
// / 'Convert'
$Gui2Text14 = 'يتحول';
// / 'Close Convert Options'
$Gui2Text15 = 'أغلق خيارات التحويل';
// / 'Archive This File'
$Gui2Text16 = 'أرشفة هذا الملف';
// / 'Specify Filename: '
$Gui2Text17 = 'حدد اسم الملف: ';
// / 'Format'
$Gui2Text18 = 'شكل';
// / 'Share This File'
$Gui2Text23 = 'شارك هذا الملف';
// / 'Link Status: '
$Gui2Text24 = 'حالة الارتباط: ';
// / 'Not Generated'
$Gui2Text25 = 'غير مولود';
// / 'Generated'
$Gui2Text26 = 'ولدت';
// / 'Clipboard Status: '
$Gui2Text27 = 'حالة الحافظة: ';
// / 'Copied'
$Gui2Text28 = 'نسخ';
// / 'File Link: '
$Gui2Text29 = 'رابط الملف: ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = $FCPlural1;
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = $FCPlural2;
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'إنشاء ارتباط والنسخ إلى الحافظة';
// / 'Generate Link'
$Gui2Text33 = 'إنشاء ارتباط';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'افحص هذا الملف بحثًا عن الفيروسات';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'مسح الملف باستخدام ScanCore';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'مسح الملف باستخدام ClamAV';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'مسح الملف باستخدام ScanCore & ClamAV';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'قم بإجراء التعرف الضوئي على الأحرف في هذا الملف';
// / 'Method'
$Gui2Text39 = 'طريقة';
// / 'Simple'
$Gui2Text40 = 'بسيط';
// / 'Advanced'
$Gui2Text41 = 'متقدم';
// / 'Convert This Archive'
$Gui2Text42 = 'تحويل هذا الأرشيف';
// / 'Convert This Document'
$Gui2Text43 = 'تحويل هذا المستند';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'تحويل جدول البيانات هذا';
// / 'Convert This Audio'
$Gui2Text45 = 'تحويل هذا الصوت';
// / 'Convert This Video'
$Gui2Text46 = 'تحويل هذا الفيديو';
// / 'Convert This Stream'
$Gui2Text47 = 'تحويل هذا التدفق';
// / 'Convert This 3D Model'
$Gui2Text48 = 'تحويل هذا النموذج ثلاثي الأبعاد';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'قم بتحويل هذا الرسم الفني أو ملف المتجه';
// / 'Convert This Image'
$Gui2Text50 = 'تحويل هذه الصورة';
// / 'Archive File'
$Gui2Text51 = 'ملف الأرشيف';
// / 'Convert Into Document'
$Gui2Text52 = 'تحويل إلى مستند';
// / 'Archive Files'
$Gui2Text53 = 'أرشفة الملفات';
// / 'Convert Document'
$Gui2Text54 = 'تحويل المستند';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'تحويل جدول البيانات';
// / 'Convert Presentation'
$Gui2Text56 = 'تحويل العرض التقديمي';
// / 'Convert Audio'
$Gui2Text57 = 'تحويل الصوت';
// / 'Convert Video'
$Gui2Text58 = 'تحويل الفيديو';
// / 'Convert Stream'
$Gui2Text59 = 'تحويل تيار';
// / 'Convert Model'
$Gui2Text60 = 'تحويل النموذج';
// / 'Convert Drawing'
$Gui2Text61 = 'تحويل الرسم';
// / 'Convert Image'
$Gui2Text62 = 'تحويل الصورة';
// / 'Width & Height'
$Gui2Text64 = 'عرض ارتفاع:';
// / 'Rotate: '
$Gui2Text65 = 'استدارة: ';
// / 'Bitrate: '
$Gui2Text66 = 'معدل البت: ';
// / 'Delete'
$Gui2Text67 = 'يمسح';
// / 'Close Delete Options'
$Gui2Text68 = 'أغلق خيارات الحذف';
// / 'Delete This File'
$Gui2Text69 = 'حذف هذا الملف';
// / 'Confirm Delete'
$Gui2Text70 = 'تأكيد الحذف';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'لا يمكن تحويل هذا الملف! حاول تغيير الاسم.';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'لا يمكن إجراء فحص فيروسات على هذا الملف!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'تم نسخ ارتباط الملف إلى الحافظة!';
// / 'Operation Failed!'
$Gui2Text74 = 'فشلت العملية!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'تحويل هذه الترجمات';
// / 'Convert Subtitles'
$Gui2Text76 = 'تحويل الترجمة';
// / 'Convert This Presentation'
$Gui2Text77 = 'تحويل هذا العرض التقديمي';
// / 'Convert This XPS File'
$Gui2Text78 = 'تحويل ملف XPS هذا';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'إنشاء نموذج OpenSCAD هذا';
// / 'Render Model'
$Gui2Text80 = 'إنشاء النموذج';
// / 'Convert This E-Book'
$Gui2Text81 = 'تحويل هذا الكتاب الإلكتروني';
// / 'Convert E-Book'
$Gui2Text82 = 'تحويل الكتاب الإلكتروني';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'عنوان URL لمصدر قائمة التشغيل، مطلوب فقط إذا كانت تستخدم مسارات نسبية';
// / 'Download A File From A URL'
$Gui2Text84 = 'تنزيل ملف من عنوان URL';
// / 'Fetch'
$Gui2Text85 = 'جلب';
// / 'Identify'
$Gui2Text86 = 'تعرّف';
// / 'Close Identify Options'
$Gui2Text87 = 'أغلق خيارات التعرّف';
// / 'Identify This File'
$Gui2Text88 = 'تعرّف على هذا الملف';
// / 'Size: '
$Gui2Text89 = 'الحجم: ';
// / 'Modified: '
$Gui2Text90 = 'آخر تعديل: ';
// / 'Type: '
$Gui2Text91 = 'النوع: ';
// / 'MIME Type: '
$Gui2Text92 = 'نوع MIME: ';
// / 'Character Set: '
$Gui2Text93 = 'مجموعة المحارف: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'الامتداد يطابق المحتوى: ';
// / 'Details: '
$Gui2Text95 = 'التفاصيل: ';
// / 'Notes: '
$Gui2Text96 = 'ملاحظات: ';
// / 'Save report as file'
$Gui2Text97 = 'حفظ التقرير كملف';
// / 'Yes'
$Gui2Text100 = 'نعم';
// / 'No'
$Gui2Text101 = 'لا';
// / 'Unknown'
$Gui2Text102 = 'غير معروف';
// / 'Cannot identify this file!'
$Gui2Text103 = 'لا يمكن التعرّف على هذا الملف!';
// / 'Sort By: '
$Gui2Text104 = 'فرز حسب: ';
// / 'Name'
$Gui2Text105 = 'الاسم';
// / 'Size'
$Gui2Text106 = 'الحجم';
// / 'Date'
$Gui2Text107 = 'التاريخ';
// / 'Type'
$Gui2Text108 = 'النوع';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'تحديد';
// / 'Select All'
$Gui2Text110 = 'تحديد الكل';
// / 'Select None'
$Gui2Text111 = 'إلغاء تحديد الكل';
// / 'Select By Type'
$Gui2Text112 = 'التحديد حسب النوع';
// / 'Selected: '
$Gui2Text113 = 'المحدد: ';
// / 'Documents'
$Gui2Text114 = 'المستندات';
// / 'Spreadsheets'
$Gui2Text115 = 'جداول البيانات';
// / 'Presentations'
$Gui2Text116 = 'العروض التقديمية';
// / 'Images'
$Gui2Text117 = 'الصور';
// / 'Audio'
$Gui2Text118 = 'الصوت';
// / 'Video'
$Gui2Text119 = 'الفيديو';
// / 'Archives'
$Gui2Text120 = 'الأرشيفات';
// / 'E-Books'
$Gui2Text121 = 'الكتب الإلكترونية';
// / '3D Models'
$Gui2Text122 = 'النماذج ثلاثية الأبعاد';
// / 'Drawings'
$Gui2Text123 = 'الرسومات';
// / 'Vector Images'
$Gui2Text124 = 'الصور المتجهة';
// / 'Subtitles'
$Gui2Text125 = 'الترجمات النصية';
// / 'OpenSCAD Files'
$Gui2Text126 = 'ملفات OpenSCAD';
// / 'Streams'
$Gui2Text127 = 'البث';
// / 'Workflows'
$Gui2Text128 = 'مسارات العمل';
// / 'Selected Files'
$Gui2Text129 = 'الملفات المحددة';
// / 'Select files in the list below.'
$Gui2Text130 = 'حدد الملفات من القائمة أدناه.';
// / 'Select By Name: '
$Gui2Text131 = 'التحديد حسب الاسم: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = 'استخدم * و ? كأحرف بدل، أو اكتب تعبيرًا نمطيًا بين شرطتين مائلتين.';
// / 'Workflow'
$Gui2Text133 = 'سير العمل';
// / 'Choose a workflow'
$Gui2Text134 = 'اختر سير عمل';
// / 'Run'
$Gui2Text135 = 'تشغيل';
// / 'Stop'
$Gui2Text136 = 'إيقاف';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'الملفات المحددة القابلة للاستخدام: {fit} من {count}.';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'الخطوة {step} من {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'الملف {done} من {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'في انتظار الخادم.';
// / 'Starting.'
$Gui2Text141 = 'جارٍ البدء.';
// / 'Finished.'
$Gui2Text142 = 'اكتمل.';
// / 'Stopping.'
$Gui2Text143 = 'جارٍ الإيقاف.';
// / 'Stopped.'
$Gui2Text144 = 'توقف.';
// / 'Files made: '
$Gui2Text145 = 'الملفات المُنشأة: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'مسارات العمل غير متاحة على هذا الخادم.';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'لا توجد مسارات عمل مثبتة على هذا الخادم.';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'سير العمل هذا لم يعد متاحًا.';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'لا يمكن لسير العمل هذا استخدام أي من الملفات المحددة.';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'تم تحديد ملفات كثيرة جدًا لسير عمل واحد.';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'الخادم مشغول. حاول مرة أخرى بعد بضع دقائق.';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'يوجد سير عمل قيد التشغيل بالفعل في هذه الجلسة.';
// / 'The workflow could not be started.'
$Gui2Text153 = 'تعذر بدء سير العمل.';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'فشلت إحدى خطوات سير العمل.';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'تم العثور على فيروس، لذا توقف سير العمل.';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'نفد الوقت المتاح لسير العمل.';
// / 'The workflow made too many files.'
$Gui2Text157 = 'أنشأ سير العمل ملفات كثيرة جدًا.';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'كان الخادم مشغولًا جدًا لإكمال سير العمل.';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'إحدى العمليات التي يحتاجها سير العمل هذا غير متاحة.';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'توقف سير العمل بشكل غير متوقع.';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'خطوط المعالجة المتاحة';
// / 'Select a pipeline above...'
$Gui2Text162 = 'اختر خط معالجة من الأعلى...';
// / 'Select Pipeline...'
$Gui2Text163 = 'اختيار خط معالجة...';
// / 'Select Files...'
$Gui2Text164 = 'اختيار الملفات...';
// / 'Add a step'
$Gui2Text165 = 'إضافة خطوة';
// / 'Options'
$Gui2Text166 = 'الخيارات';
// / 'Back'
$Gui2Text167 = 'رجوع';
// / 'Take: '
$Gui2Text168 = 'المدخلات: ';
// / 'the selected files'
$Gui2Text169 = 'الملفات المحددة';
// / 'the files step {step} made'
$Gui2Text170 = 'الملفات التي أنشأتها الخطوة {step}';
// / 'each file on its own'
$Gui2Text171 = 'كل ملف على حدة';
// / 'all files together'
$Gui2Text172 = 'كل الملفات معًا';
// / 'Only these kinds: '
$Gui2Text173 = 'هذه الأنواع فقط: ';
// / 'Only these extensions: '
$Gui2Text174 = 'هذه الامتدادات فقط: ';
// / 'Smallest size: '
$Gui2Text175 = 'أصغر حجم: ';
// / 'Largest size: '
$Gui2Text176 = 'أكبر حجم: ';
// / 'In the order they arrive'
$Gui2Text177 = 'بترتيب الوصول';
// / 'all files'
$Gui2Text178 = 'كل الملفات';
// / 'all {kind}'
$Gui2Text179 = 'كل الملفات: {kind}';
// / 'Width: '
$Gui2Text180 = 'العرض: ';
// / 'Height: '
$Gui2Text181 = 'الارتفاع: ';
// / 'My workflow'
$Gui2Text182 = 'سير عملي';
// / 'New'
$Gui2Text183 = 'جديد';
// / 'Import'
$Gui2Text184 = 'استيراد';
// / 'Export'
$Gui2Text185 = 'تصدير';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'لا يستطيع هذا الخادم تشغيل سير العمل هذا.';
// / 'The file could not be read.'
$Gui2Text187 = 'تعذرت قراءة الملف.';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'منشئ سير العمل غير متاح على هذا الخادم.';
// / 'Status'
$Gui2Text189 = 'الحالة';
// / 'A workflow is running.'
$Gui2Text190 = 'يوجد سير عمل قيد التشغيل.';
// / 'No workflow is running.'
$Gui2Text191 = 'لا يوجد سير عمل قيد التشغيل.';
// / 'Extract'
$Gui2Text192 = 'استخراج';
// / 'Close Extract Options'
$Gui2Text193 = 'إغلاق خيارات الاستخراج';
// / 'Extract This Archive'
$Gui2Text194 = 'استخراج هذا الأرشيف';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'يُضاف كل ملف يحتويه إلى ملفاتك، باسمه أو بأول اسم متاح بعده.';
// / 'Extract Files'
$Gui2Text196 = 'استخراج الملفات';
// / 'to {format}'
$Gui2Text197 = 'إلى {format}';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'يحذف سير العمل هذا ملفات. لا يمكن استعادة الملف المحذوف.';
// / 'Delete & Run'
$Gui2Text199 = 'احذف وشغّل';
// / 'Cancel'
$Gui2Text200 = 'إلغاء';
// / 'Rename'
$Gui2Text201 = 'إعادة تسمية';
// / 'Close Rename Options'
$Gui2Text202 = 'إغلاق خيارات إعادة التسمية';
// / 'Rename This File'
$Gui2Text203 = 'إعادة تسمية هذا الملف';
// / 'New Name'
$Gui2Text204 = 'الاسم الجديد';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'استخدم {name} لاسمه الحالي، و{n} لترتيبه بين الملفات المحددة، و{date} لتاريخ اليوم. يبقى امتداده كما هو.';
// / 'Strip Metadata'
$Gui2Text206 = 'إزالة البيانات الوصفية';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'إغلاق خيارات البيانات الوصفية';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'إزالة البيانات الوصفية من هذا الملف';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'تُنشأ نسخة بجانبه دون مؤلفيه وأماكنه وتواريخه والبرنامج الذي أنشأه. يبقى ما يعرضه كما كان.';
// / 'Merge PDFs'
$Gui2Text210 = 'دمج ملفات PDF';
// / 'Split PDF'
$Gui2Text211 = 'تقسيم PDF';
// / 'Merge Or Split'
$Gui2Text212 = 'دمج أو تقسيم';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'إغلاق خيارات الدمج والتقسيم';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'دمج ملفات PDF المحددة في ملف واحد';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'تتتابع صفحاتها بالترتيب الذي حُددت به ملفات PDF.';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'حدد ملفي PDF أو أكثر لدمجها.';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'إنشاء PDF لكل صفحة';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'يُحذف معه كل ملف محدد. عدد الملفات: {count}.';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'يُعاد معه تسمية كل ملف محدد. عدد الملفات: {count}.';
// / 'Library'
$Gui2Text220 = 'المكتبة';
// / 'from Selected Files'
$Gui2Text221 = 'من الملفات المحددة';
// / 'from Step {step}'
$Gui2Text222 = 'من الخطوة {step}';
// / 'Preview'
$Gui2Text223 = 'معاينة';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'لو شُغّل سير العمل الآن، لأخذت كل خطوة:';
// / 'Left out: '
$Gui2Text225 = 'المستبعدة: ';
// / 'No files.'
$Gui2Text226 = 'لا توجد ملفات.';
// / 'every file in the list when it runs'
$Gui2Text227 = 'كل ملف في القائمة عند تشغيل الخطوة';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'يحذف سير العمل هذا هذه الملفات. لا يمكن استعادة الملف المحذوف.';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'حدثت أخطاء في إحدى الخطوات، لذلك توقف سير العمل قبل الخطوة التي تحذف الملفات.';
// / 'Install for all users'
$Gui2Text230 = 'التثبيت لجميع المستخدمين';
// / 'Description, shown to every user'
$Gui2Text231 = 'الوصف الذي يُعرض على كل مستخدم';
// / 'Descriptions in other languages'
$Gui2Text232 = 'الأوصاف بلغات أخرى';
// / 'Stage for root to install'
$Gui2Text233 = 'تجهيز للتثبيت بواسطة root';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'تم التجهيز. شغّل هذا على الخادم بصفة root لتثبيته لكل المستخدمين:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'يحل محل {name} لكل المستخدمين.';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'تعذّر تجهيز سير العمل.';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'يتجاوز أحد الأوصاف 500 حرف، أو يحتوي على حرف لا يمكن عرضه.';
// / 'Passed on unchanged: '
$Gui2Text238 = 'مُمرَّرة دون تغيير: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'مشبوهة، لكن لم تُؤكَّد إصابتها: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'لم تُفحَص بالكامل: ';
// / 'Convert This Data File'
$Gui2Text241 = 'تحويل ملف البيانات هذا';
// / 'Convert Data File'
$Gui2Text242 = 'تحويل ملف البيانات';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'تحويل مستند LaTeX هذا';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'تتبع هذه الصورة وتحويلها إلى رسم متجه';
// / 'Trace Image'
$Gui2Text245 = 'تتبع الصورة';
// / 'Convert This Email'
$Gui2Text246 = 'تحويل هذا البريد الإلكتروني';
// / 'Convert Email'
$Gui2Text247 = 'تحويل البريد الإلكتروني';
// / 'Convert This Markup Document'
$Gui2Text248 = 'تحويل مستند الترميز هذا';
// / 'Data Files'
$Gui2Text249 = 'ملفات البيانات';
// / 'LaTeX Documents'
$Gui2Text250 = 'مستندات LaTeX';
// / 'Emails'
$Gui2Text251 = 'رسائل البريد الإلكتروني';
// / 'Markup Documents'
$Gui2Text252 = 'مستندات الترميز';
// / 'Convert This Graph'
$Gui2Text253 = 'تحويل هذا المخطط';
// / 'Convert Graph'
$Gui2Text254 = 'تحويل المخطط';
// / 'Graphs'
$Gui2Text255 = 'المخططات';
// / 'Preview'
$Gui2Text256 = 'معاينة';
// / 'Close Preview Options'
$Gui2Text257 = 'إغلاق خيارات المعاينة';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'رسم صورة لهذا النموذج';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'تُرسم صورة له بجانبه، من الأعلى ومن جانب واحد. Workbench سريع وبسيط، وCycles مضاء ومظلل، لكنه أبطأ.';
// / 'Renderer'
$Gui2Text260 = 'محرك العرض';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = 'تم تحويل {file} بطريقة ثانية، لأن الطريقة الأولى فشلت. قد ينقصه {lack}.';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = 'تم تحويل {file} بطريقة ثانية، لأن الطريقة الأولى فشلت. قد يختلف عمّا تنتجه الطريقة الأولى.';
// / 'the model's animation'
$Gui2Text263 = 'تحريك النموذج';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = 'الملف {file} مصاب بفيروس، لذا لم يُحوَّل.';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = 'يحتوي {file} على صور أو صفحات أكثر مما يقبله تحويل واحد. الحد الأقصى هو {limit}.';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = 'يحتاج {file} إلى ذاكرة أكبر مما يسمح به هذا الخادم لصورة واحدة، لذا لم يُحوَّل.';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = '{file} أكبر مما يجلبه هذا الخادم، لذا احتُفظ بالجزء الأول منه فقط.';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = 'الملف {file} لم يعد موجودًا هنا أو تعذّر استخدامه، لذا جرى تخطّيه.';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'الملفات التي مرّرتها الخطوة {step}';
// / 'Infected: '
$Gui2Text270 = 'مصابة بفيروس: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'تعذّر على هذا الخادم إنشاء البيئة المعزولة (sandbox) التي تعمل فيها أدواته، لذا رُفض هذا الطلب. على المسؤول تشغيل الحاوية كما يوضّح README.md. الخطأ {errors}.';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'تعذّر على هذا الخادم إنشاء البيئة المعزولة (sandbox) التي تعمل فيها أدواته، لذا رُفض هذا الطلب. على المسؤول تثبيت Bubblewrap أو إصلاحه كما يوضّح README.md. الخطأ {errors}.';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'لم تُفحَص، لذا لم تُمرَّر: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'متصفحك لا يدعم النسخ إلى الحافظة.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'تحقق من <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>وسياسة الخصوصية</a> و <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>شروط الخدمة</a> الخاصة بنا';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'تسجيل الدخول';
// / 'Sign out'
$GuiAuthText2 = 'تسجيل الخروج';
// / 'Create an account'
$GuiAuthText3 = 'إنشاء حساب';
// / 'Username'
$GuiAuthText4 = 'اسم المستخدم';
// / 'Password'
$GuiAuthText5 = 'كلمة المرور';
// / 'Email address'
$GuiAuthText6 = 'عنوان البريد الإلكتروني';
// / 'Code'
$GuiAuthText7 = 'الرمز';
// / 'New password'
$GuiAuthText8 = 'كلمة مرور جديدة';
// / 'Confirm your account'
$GuiAuthText9 = 'أكّد حسابك';
// / 'Recover your account'
$GuiAuthText10 = 'استعد حسابك';
// / 'Choose a new password'
$GuiAuthText11 = 'اختر كلمة مرور جديدة';
// / 'Send the code again'
$GuiAuthText12 = 'أرسل الرمز مرة أخرى';
// / 'Forgot your password?'
$GuiAuthText13 = 'هل نسيت كلمة المرور؟';
// / 'Have a code?'
$GuiAuthText14 = 'لديك رمز؟';
// / 'Back to sign in'
$GuiAuthText15 = 'العودة إلى تسجيل الدخول';
// / 'Continue without signing in'
$GuiAuthText16 = 'المتابعة دون تسجيل الدخول';
// / 'Signed in as'
$GuiAuthText17 = 'مسجّل الدخول باسم';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'تسجيل الدخول غير متاح على هذا الخادم الآن.';
// / 'Confirm'
$GuiAuthText19 = 'تأكيد';
// / 'Send a code'
$GuiAuthText20 = 'أرسل رمزًا';
// / 'Change password'
$GuiAuthText21 = 'تغيير كلمة المرور';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'محاولات كثيرة جدًا. يُرجى الانتظار بضع دقائق ثم المحاولة مرة أخرى.';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'أكّد حسابك أولًا بالرمز الذي أرسلناه إلى بريدك الإلكتروني.';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'لا يمكن لهذا الحساب تسجيل الدخول. تواصل مع المسؤول.';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'لا يمكن إنشاء حسابات جديدة هنا. تواصل مع المسؤول.';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'يتكوّن اسم المستخدم من 3 إلى 64 من الحروف أو الأرقام أو النقاط أو الشرطات أو الشرطات السفلية، ويبدأ بحرف أو رقم.';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'اسم المستخدم هذا مستخدم بالفعل. اختر اسمًا آخر.';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'لا يمكن استخدام عنوان البريد الإلكتروني هذا.';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'أقل عدد من الأحرف لكلمة المرور:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'تم إنشاء حسابك. أرسلنا إلى بريدك الإلكتروني رمزًا لتأكيده.';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'تم إنشاء حسابك، لكن هذا الخادم تعذّر عليه إرسال الرمز إليك. تواصل مع المسؤول.';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'تم إنشاء حسابك. يمكنك تسجيل الدخول الآن.';
// / 'That code is not right.'
$GuiAuthText34 = 'هذا الرمز غير صحيح.';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'لم يعد بالإمكان استخدام هذا الرمز. اطلب رمزًا جديدًا.';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'تم تأكيد حسابك. يمكنك تسجيل الدخول الآن.';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'إن كان هذا الحساب بانتظار التأكيد، فرمز جديد في طريقه إليه.';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'إن كان هذا الحساب موجودًا، فرمز في طريقه إلى عنوان بريده الإلكتروني.';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'تم تغيير كلمة المرور. يمكنك تسجيل الدخول الآن.';
// / 'You have been signed out.'
$GuiAuthText40 = 'تم تسجيل خروجك.';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'تم تسجيل خروجك لأن تسجيل دخولك استُخدم في مكان آخر.';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'لم يستجب الخادم. يُرجى المحاولة مرة أخرى.';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'استعادة الحسابات غير متاحة على هذا الخادم.';
// / 'Delete my files'
$GuiAuthText44 = 'حذف ملفاتي';
// / 'Never'
$GuiAuthText45 = 'أبدًا';
// / 'After 1 hour'
$GuiAuthText46 = 'بعد ساعة واحدة';
// / 'After 1 day'
$GuiAuthText47 = 'بعد يوم واحد';
// / 'After 1 week'
$GuiAuthText48 = 'بعد أسبوع واحد';
// / 'After 30 days'
$GuiAuthText49 = 'بعد 30 يومًا';
// / 'Save'
$GuiAuthText50 = 'حفظ';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'يُحذف الملف بمجرد أن يبقى دون تغيير طوال هذه المدة.';
// / 'Saved.'
$GuiAuthText52 = 'تم الحفظ.';
// / 'It could not be saved.'
$GuiAuthText53 = 'تعذّر الحفظ.';
// / -----------------------------------------------------------------------------------