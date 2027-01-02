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
$CoreError = 'שגיאה!!! HRConvert2-2, קובץ זה אינו יכול לעבד את הבקשה שלך! אנא שלח את הקובץ שלך אל convertCore.php במקום זאת!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'המר הכל!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
if (!is_numeric($FileCount)) $FileCount = 'מספר לא ידוע של';
$FCPlural1 = 'קבצים תקינים';
$FCPlural2 = 'הקבצים שלך מוכנים כעת';
if ($FileCount == 1) {
  $FCPlural1 = 'קובץ תקין';
  $FCPlural2 = 'הקובץ שלך מוכן כעת'; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'לחץ, הקש, או גרור קבצים לכאן כדי להעלות.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'שפה';
// / 'Color'
$GuiSelectorText2 = 'צבע';
// / 'Interface'
$GuiSelectorText3 = 'ממשק';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'הצג אפשרויות שפה, צבע וממשק';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'ממיר, מחלץ ומדחס קבצים מקוון';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com\'>HRConvert2</a> by <a href=\'https://github.com\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = $ApplicationName.' מבוסס על אפליקציית הרשת בקוד פתוח <a href=\'https://github.com\'>HRConvert2</a> מאת <a href=\'https://github.com\'>Zelon88</a> שממירה קבצים מבלי לעקוב אחר משתמשים ברשת או להפר את הקניין הרוחני שלך.';
// / 'More Info ...'
$Gui1Text3 = 'עוד מידע ...';
// / 'Less Info ...'
$Gui1Text4 = 'פחות מידע ...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'כל הנתונים המסופקים על ידי המשתמש נמחקים אוטומטית, כך שאינך צריך לדאוג לגבי ויתור על המידע האישי או הרכוש שלך בזמן השימוש בשירותים שלנו.';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'כעת '.$ApplicationName.' תומך ב-'.$SupportedFormatCount.' פורמטי קבצים שונים, כולל מסמכים, גיליונות אלקטרוניים, תמונות, מדיה, מודלים בתלת-ממד, שרטוטי CAD, קובצי וקטור, ארכיונים, אימג׳ים של דיסקים ועוד.';
// / 'View Supported Formats ...'
$Gui1Text7 = 'הצג פורמטים נתמכים ...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'הסתר פורמטים נתמכים ...';
// / 'Supported Formats'
$Gui1Text9 = 'פורמטים נתמכים';
// / 'Audio Formats'
$Gui1Text10 = 'פורמטי אודיו';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'תומך בקצב נתונים (Bitrate) ספציפי.';
// / 'Video Formats'
$Gui1Text12 = 'פורמטי וידאו';
// / 'Stream Formats'
$Gui1Text13 = 'פורמטי סטרימינג';
// / 'Document Formats'
$Gui1Text14 = 'פורמטי מסמכים';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'פורמטי גיליונות אלקטרוניים';
// / 'Presentation Formats'
$Gui1Text16 = 'פורמטי מצגות';
// / 'Archive Formats'
$Gui1Text17 = 'פורמטי ארכיון';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'יכול להמיר בין פורמטי ארכיון נבחרים לבין פורמטי אימג׳ של דיסקים.';
// / 'Image Formats'
$Gui1Text19 = 'פורמטי תמונות';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'יכול להמיר תמונות של מסמכים לפורמטים של מסמכים.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'תומך בשינוי גודל וסיבוב.';
// / '3D Model Formats'
$Gui1Text22 = 'פורמטי מודלים בתלת-ממד';
// / 'Drawing Formats'
$Gui1Text23 = 'פורמטי שרטוט';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'יכול להמיר פורמטי שרטוט לפורמטי תמונות.';
// / 'OCR Support'
$Gui1Text25 = 'תמיכת OCR';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'פעולות OCR תומכות בפורמטי הקלט הבאים...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'פעולות OCR תומכות בפורמטי הפלט הבאים...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'בחר קבצים על ידי לחיצה, הקשה או גרירתם לתיבה למטה.';
// / 'Continue ...'
$Gui1Text29 = 'המשך ...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'יכול להמיר פורמטי סטרימינג לפורמטי וידאו.';
// / 'Subtitle Formats'
$Gui1Text31 = 'פורמטי כתוביות';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'פורמטי OpenSCAD';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'מרנדר מקור OpenSCAD לפורמטים של מודלים בתלת-ממד.';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'הפניות לקבצים בתוך מקורות שהועלו מוסרות אלא אם כן השרת מאפשר לפתור אותן.';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'למחוק את כל הקבצים שהועלו ולהתחיל הפעלה חדשה?';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'התחל מחדש';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'רענן';
// / 'Data Formats'
$Gui1Text38 = 'פורמטי נתונים';
// / 'Email Formats'
$Gui1Text39 = 'פורמטי דואר אלקטרוני';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'יכול להמיר תמונות לשרטוטים וקטוריים באמצעות מעקב.';
// / 'Graph Formats'
$Gui1Text41 = 'פורמטי גרפים';
// / 'Vector Formats'
$Gui1Text42 = 'פורמטים וקטוריים';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'אפשרויות המרת קבצים';
// / 'Download'
$Gui2Text5 = 'הורד';
// / 'Share'
$Gui2Text6 = 'שתף';
// / 'Close Share Options'
$Gui2Text7 = 'סגור אפשרויות שיתוף';
// / 'Virus Scan'
$Gui2Text8 = 'סריקת וירוסים';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'סגור אפשרויות סריקת וירוסים';
// / 'Archive'
$Gui2Text10 = 'ארכיון';
// / 'Close Archive Options'
$Gui2Text11 = 'סגור אפשרויות ארכיון';
// / 'OCR'
$Gui2Text12 = 'OCR';
// / 'Close OCR Options'
$Gui2Text13 = 'סגור אפשרויות OCR';
// / 'Convert'
$Gui2Text14 = 'המר';
// / 'Close Convert Options'
$Gui2Text15 = 'סגור אפשרויות המרה';
// / 'Archive This File'
$Gui2Text16 = 'ארכב קובץ זה';
// / 'Specify Filename: '
$Gui2Text17 = 'ציין שם קובץ: ';
// / 'Format'
$Gui2Text18 = 'פורמט';
// / 'Share This File'
$Gui2Text23 = 'שתף קובץ זה';
// / 'Link Status: '
$Gui2Text24 = 'סטטוס קישור: ';
// / 'Not Generated'
$Gui2Text25 = 'לא נוצר';
// / 'Generated'
$Gui2Text26 = 'נוצר';
// / 'Clipboard Status: '
$Gui2Text27 = 'סטטוס לוח גזירים: ';
// / 'Copied'
$Gui2Text28 = 'הועתק';
// / 'File Link: '
$Gui2Text29 = 'קישור לקובץ: ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = 'העלית '.$FileCount.' '.$FCPlural1.' אל '.$ApplicationName.'.';
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = $FCPlural2.' להמרה באמצעות האפשרויות שלהלן.';
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'צור קישור והעתק ללוח הגזירים';
// / 'Generate Link'
$Gui2Text33 = 'צור קישור';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'סרוק קובץ זה לאיתור וירוסים';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'סרוק קובץ באמצעות ScanCore';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'סרוק קובץ באמצעות ClamAV';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'סרוק קובץ באמצעות ScanCore ו-ClamAV';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'בצע זיהוי תווים אופטי (OCR) על קובץ זה';
// / 'Method'
$Gui2Text39 = 'שיטה';
// / 'Simple'
$Gui2Text40 = 'פשוטה';
// / 'Advanced'
$Gui2Text41 = 'מתקדמת';
// / 'Convert This Archive'
$Gui2Text42 = 'המר ארכיון זה';
// / 'Convert This Document'
$Gui2Text43 = 'המר מסמך זה';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'המר גיליון אלקטרוני זה';
// / 'Convert This Audio'
$Gui2Text45 = 'המר אודיו זה';
// / 'Convert This Video'
$Gui2Text46 = 'המר וידאו זה';
// / 'Convert This Stream'
$Gui2Text47 = 'המר סטרימינג זה';
// / 'Convert This 3D Model'
$Gui2Text48 = 'המר מודל תלת-ממד זה';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'המר שרטוט טכני או קובץ וקטור זה';
// / 'Convert This Image'
$Gui2Text50 = 'המר תמונה זו';
// / 'Archive File'
$Gui2Text51 = 'ארכב קובץ';
// / 'Convert Into Document'
$Gui2Text52 = 'המר למסמך';
// / 'Archive Files'
$Gui2Text53 = 'ארכב קבצים';
// / 'Convert Document'
$Gui2Text54 = 'המר מסמך';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'המר גיליון אלקטרוני';
// / 'Convert Presentation'
$Gui2Text56 = 'המר מצגת';
// / 'Convert Audio'
$Gui2Text57 = 'המר אודיו';
// / 'Convert Video'
$Gui2Text58 = 'המר וידאו';
// / 'Convert Stream'
$Gui2Text59 = 'המר סטרימינג';
// / 'Convert Model'
$Gui2Text60 = 'המר מודל';
// / 'Convert Drawing'
$Gui2Text61 = 'המר שרטוט';
// / 'Convert Image'
$Gui2Text62 = 'המר תמונה';
// / 'Width & Height'
$Gui2Text64 = 'רוחב וגובה: ';
// / 'Rotate: '
$Gui2Text65 = 'סובב: ';
// / 'Bitrate: '
$Gui2Text66 = 'קצב נתונים: ';
// / 'Delete'
$Gui2Text67 = 'מחק';
// / 'Close Delete Options'
$Gui2Text68 = 'סגור אפשרויות מחיקה';
// / 'Delete This File'
$Gui2Text69 = 'מחק קובץ זה';
// / 'Confirm Delete'
$Gui2Text70 = 'אשר מחיקה';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'לא ניתן להמיר קובץ זה! נסה לשנות את השם.';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'לא ניתן לבצע סריקת וירוסים בקובץ זה!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'הקישור לקובץ הועתק ללוח הגזירים!';
// / 'Operation Failed!'
$Gui2Text74 = 'הפעולה נכשלה!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'המר כתוביות אלו';
// / 'Convert Subtitles'
$Gui2Text76 = 'המר כתוביות';
// / 'Convert This Presentation'
$Gui2Text77 = 'המר מצגת זו';
// / 'Convert This XPS File'
$Gui2Text78 = 'המר קובץ XPS זה';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'רנדר מודל OpenSCAD זה';
// / 'Render Model'
$Gui2Text80 = 'רנדר מודל';
// / 'Convert This E-Book'
$Gui2Text81 = 'המר ספר אלקטרוני זה';
// / 'Convert E-Book'
$Gui2Text82 = 'המר ספר אלקטרוני';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'כתובת המקור של רשימת ההשמעה, נדרשת רק אם היא משתמשת בנתיבים יחסיים';
// / 'Download A File From A URL'
$Gui2Text84 = 'הורדת קובץ מכתובת URL';
// / 'Fetch'
$Gui2Text85 = 'הבא';
// / 'Identify'
$Gui2Text86 = 'זיהוי';
// / 'Close Identify Options'
$Gui2Text87 = 'סגור אפשרויות זיהוי';
// / 'Identify This File'
$Gui2Text88 = 'זהה קובץ זה';
// / 'Size: '
$Gui2Text89 = 'גודל: ';
// / 'Modified: '
$Gui2Text90 = 'שונה: ';
// / 'Type: '
$Gui2Text91 = 'סוג: ';
// / 'MIME Type: '
$Gui2Text92 = 'סוג MIME: ';
// / 'Character Set: '
$Gui2Text93 = 'ערכת תווים: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'הסיומת תואמת לתוכן: ';
// / 'Details: '
$Gui2Text95 = 'פרטים: ';
// / 'Notes: '
$Gui2Text96 = 'הערות: ';
// / 'Save report as file'
$Gui2Text97 = 'שמור דוח כקובץ';
// / 'Yes'
$Gui2Text100 = 'כן';
// / 'No'
$Gui2Text101 = 'לא';
// / 'Unknown'
$Gui2Text102 = 'לא ידוע';
// / 'Cannot identify this file!'
$Gui2Text103 = 'לא ניתן לזהות קובץ זה!';
// / 'Sort By: '
$Gui2Text104 = 'מיין לפי: ';
// / 'Name'
$Gui2Text105 = 'שם';
// / 'Size'
$Gui2Text106 = 'גודל';
// / 'Date'
$Gui2Text107 = 'תאריך';
// / 'Type'
$Gui2Text108 = 'סוג';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'בחר';
// / 'Select All'
$Gui2Text110 = 'בחר הכל';
// / 'Select None'
$Gui2Text111 = 'בטל בחירה';
// / 'Select By Type'
$Gui2Text112 = 'בחר לפי סוג';
// / 'Selected: '
$Gui2Text113 = 'נבחרו: ';
// / 'Documents'
$Gui2Text114 = 'מסמכים';
// / 'Spreadsheets'
$Gui2Text115 = 'גיליונות אלקטרוניים';
// / 'Presentations'
$Gui2Text116 = 'מצגות';
// / 'Images'
$Gui2Text117 = 'תמונות';
// / 'Audio'
$Gui2Text118 = 'אודיו';
// / 'Video'
$Gui2Text119 = 'וידאו';
// / 'Archives'
$Gui2Text120 = 'ארכיונים';
// / 'E-Books'
$Gui2Text121 = 'ספרים אלקטרוניים';
// / '3D Models'
$Gui2Text122 = 'מודלים בתלת-ממד';
// / 'Drawings'
$Gui2Text123 = 'שרטוטים';
// / 'Vector Images'
$Gui2Text124 = 'תמונות וקטוריות';
// / 'Subtitles'
$Gui2Text125 = 'כתוביות';
// / 'OpenSCAD Files'
$Gui2Text126 = 'קובצי OpenSCAD';
// / 'Streams'
$Gui2Text127 = 'סטרימינג';
// / 'Workflows'
$Gui2Text128 = 'תהליכי עבודה';
// / 'Selected Files'
$Gui2Text129 = 'קבצים נבחרים';
// / 'Select files in the list below.'
$Gui2Text130 = 'בחר קבצים ברשימה שלמטה.';
// / 'Select By Name: '
$Gui2Text131 = 'בחר לפי שם: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = 'השתמש ב-* וב-? כתווים כלליים, או כתוב ביטוי רגולרי בין שני לוכסנים.';
// / 'Workflow'
$Gui2Text133 = 'תהליך עבודה';
// / 'Choose a workflow'
$Gui2Text134 = 'בחר תהליך עבודה';
// / 'Run'
$Gui2Text135 = 'הפעל';
// / 'Stop'
$Gui2Text136 = 'עצור';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'קבצים נבחרים שניתן להשתמש בהם: {fit} מתוך {count}.';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'שלב {step} מתוך {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'קובץ {done} מתוך {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'ממתין לשרת.';
// / 'Starting.'
$Gui2Text141 = 'מתחיל.';
// / 'Finished.'
$Gui2Text142 = 'הסתיים.';
// / 'Stopping.'
$Gui2Text143 = 'עוצר.';
// / 'Stopped.'
$Gui2Text144 = 'נעצר.';
// / 'Files made: '
$Gui2Text145 = 'קבצים שנוצרו: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'תהליכי עבודה אינם זמינים בשרת זה.';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'לא מותקנים תהליכי עבודה בשרת זה.';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'תהליך העבודה הזה כבר אינו זמין.';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'תהליך עבודה זה אינו יכול להשתמש באף אחד מהקבצים שנבחרו.';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'נבחרו יותר מדי קבצים לתהליך עבודה אחד.';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'השרת עסוק. נסה שוב בעוד כמה דקות.';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'תהליך עבודה כבר פועל בהפעלה זו.';
// / 'The workflow could not be started.'
$Gui2Text153 = 'לא ניתן היה להתחיל את תהליך העבודה.';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'שלב בתהליך העבודה נכשל.';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'נמצא וירוס, ולכן תהליך העבודה נעצר.';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'הזמן של תהליך העבודה נגמר.';
// / 'The workflow made too many files.'
$Gui2Text157 = 'תהליך העבודה יצר יותר מדי קבצים.';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'השרת היה עסוק מכדי להשלים את תהליך העבודה.';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'פעולה שתהליך עבודה זה זקוק לה אינה זמינה.';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'תהליך העבודה נעצר באופן בלתי צפוי.';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'צינורות זמינים';
// / 'Select a pipeline above...'
$Gui2Text162 = 'בחר צינור למעלה...';
// / 'Select Pipeline...'
$Gui2Text163 = 'בחירת צינור...';
// / 'Select Files...'
$Gui2Text164 = 'בחירת קבצים...';
// / 'Add a step'
$Gui2Text165 = 'הוסף שלב';
// / 'Options'
$Gui2Text166 = 'אפשרויות';
// / 'Back'
$Gui2Text167 = 'חזרה';
// / 'Take: '
$Gui2Text168 = 'קלט: ';
// / 'the selected files'
$Gui2Text169 = 'הקבצים הנבחרים';
// / 'the files step {step} made'
$Gui2Text170 = 'הקבצים ששלב {step} יצר';
// / 'each file on its own'
$Gui2Text171 = 'כל קובץ בנפרד';
// / 'all files together'
$Gui2Text172 = 'כל הקבצים יחד';
// / 'Only these kinds: '
$Gui2Text173 = 'רק הסוגים האלה: ';
// / 'Only these extensions: '
$Gui2Text174 = 'רק הסיומות האלה: ';
// / 'Smallest size: '
$Gui2Text175 = 'גודל מינימלי: ';
// / 'Largest size: '
$Gui2Text176 = 'גודל מרבי: ';
// / 'In the order they arrive'
$Gui2Text177 = 'לפי סדר ההגעה';
// / 'all files'
$Gui2Text178 = 'כל הקבצים';
// / 'all {kind}'
$Gui2Text179 = 'כל הקבצים: {kind}';
// / 'Width: '
$Gui2Text180 = 'רוחב: ';
// / 'Height: '
$Gui2Text181 = 'גובה: ';
// / 'My workflow'
$Gui2Text182 = 'תהליך העבודה שלי';
// / 'New'
$Gui2Text183 = 'חדש';
// / 'Import'
$Gui2Text184 = 'ייבוא';
// / 'Export'
$Gui2Text185 = 'ייצוא';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'שרת זה אינו יכול להריץ את תהליך העבודה הזה.';
// / 'The file could not be read.'
$Gui2Text187 = 'לא ניתן היה לקרוא את הקובץ.';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'בונה תהליכי העבודה אינו זמין בשרת זה.';
// / 'Status'
$Gui2Text189 = 'מצב';
// / 'A workflow is running.'
$Gui2Text190 = 'תהליך עבודה פועל.';
// / 'No workflow is running.'
$Gui2Text191 = 'אין תהליך עבודה פועל.';
// / 'Extract'
$Gui2Text192 = 'חלץ';
// / 'Close Extract Options'
$Gui2Text193 = 'סגור אפשרויות חילוץ';
// / 'Extract This Archive'
$Gui2Text194 = 'חלץ ארכיון זה';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'כל קובץ שבו מצטרף לקבצים שלך, בשמו שלו או בשם הפנוי הבא.';
// / 'Extract Files'
$Gui2Text196 = 'חלץ קבצים';
// / 'to {format}'
$Gui2Text197 = 'אל {format}';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'תהליך עבודה זה מוחק קבצים. אי אפשר לשחזר קובץ שנמחק.';
// / 'Delete & Run'
$Gui2Text199 = 'מחק והפעל';
// / 'Cancel'
$Gui2Text200 = 'ביטול';
// / 'Rename'
$Gui2Text201 = 'שנה שם';
// / 'Close Rename Options'
$Gui2Text202 = 'סגור אפשרויות שינוי שם';
// / 'Rename This File'
$Gui2Text203 = 'שנה את שם הקובץ';
// / 'New Name'
$Gui2Text204 = 'שם חדש';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'השתמש ב־{name} לשמו הנוכחי, ב־{n} למקומו בין הקבצים הנבחרים וב־{date} לתאריך של היום. הסיומת שלו נשמרת.';
// / 'Strip Metadata'
$Gui2Text206 = 'הסר מטא־נתונים';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'סגור אפשרויות מטא־נתונים';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'הסר את המטא־נתונים מקובץ זה';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'לצדו נוצר עותק בלי מחברים, מקומות, תאריכים והתוכנה שיצרה אותו. מה שהוא מציג נשאר כפי שהיה.';
// / 'Merge PDFs'
$Gui2Text210 = 'מזג קובצי PDF';
// / 'Split PDF'
$Gui2Text211 = 'פצל PDF';
// / 'Merge Or Split'
$Gui2Text212 = 'מזג או פצל';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'סגור אפשרויות מיזוג ופיצול';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'מזג את קובצי ה־PDF הנבחרים לאחד';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'הדפים שלהם באים זה אחר זה לפי הסדר שבו נבחרו קובצי ה־PDF.';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'בחר שני קובצי PDF או יותר כדי למזג אותם.';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'צור PDF מכל דף';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'כל קובץ נבחר נמחק יחד איתו: {count} קבצים.';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'שמו של כל קובץ נבחר משתנה יחד איתו: {count} קבצים.';
// / 'Library'
$Gui2Text220 = 'ספרייה';
// / 'from Selected Files'
$Gui2Text221 = 'מתוך הקבצים הנבחרים';
// / 'from Step {step}'
$Gui2Text222 = 'משלב {step}';
// / 'Preview'
$Gui2Text223 = 'תצוגה מקדימה';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'אם תהליך העבודה היה רץ עכשיו, כל שלב היה לוקח:';
// / 'Left out: '
$Gui2Text225 = 'הושמטו: ';
// / 'No files.'
$Gui2Text226 = 'אין קבצים.';
// / 'every file in the list when it runs'
$Gui2Text227 = 'כל קובץ ברשימה בזמן שהשלב רץ';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'תהליך עבודה זה מוחק את הקבצים האלה. אי אפשר לשחזר קובץ שנמחק.';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'בשלב אחד היו שגיאות, ולכן תהליך העבודה נעצר לפני השלב שמוחק קבצים.';
// / 'Install for all users'
$Gui2Text230 = 'התקנה לכל המשתמשים';
// / 'Description, shown to every user'
$Gui2Text231 = 'תיאור, שמוצג לכל משתמש';
// / 'Descriptions in other languages'
$Gui2Text232 = 'תיאורים בשפות אחרות';
// / 'Stage for root to install'
$Gui2Text233 = 'הכנה להתקנה על ידי root';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'הוכן. יש להריץ את זה בשרת כ-root כדי להתקין אותו לכל המשתמשים:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'הוא יחליף את {name} לכל המשתמשים.';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'לא ניתן היה להכין את תהליך העבודה.';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'תיאור ארוך מ-500 תווים, או שיש בו תו שאי אפשר להציג.';
// / 'Passed on unchanged: '
$Gui2Text238 = 'הועברו ללא שינוי: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'חשודים, אך הדבקה לא אושרה: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'לא נסרקו במלואם: ';
// / 'Convert This Data File'
$Gui2Text241 = 'המר קובץ נתונים זה';
// / 'Convert Data File'
$Gui2Text242 = 'המר קובץ נתונים';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'המר מסמך LaTeX זה';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'המר תמונה זו לשרטוט וקטורי באמצעות מעקב';
// / 'Trace Image'
$Gui2Text245 = 'מעקב אחר תמונה';
// / 'Convert This Email'
$Gui2Text246 = 'המר דואר אלקטרוני זה';
// / 'Convert Email'
$Gui2Text247 = 'המר דואר אלקטרוני';
// / 'Convert This Markup Document'
$Gui2Text248 = 'המר מסמך סימון זה';
// / 'Data Files'
$Gui2Text249 = 'קבצי נתונים';
// / 'LaTeX Documents'
$Gui2Text250 = 'מסמכי LaTeX';
// / 'Emails'
$Gui2Text251 = 'הודעות דואר אלקטרוני';
// / 'Markup Documents'
$Gui2Text252 = 'מסמכי סימון';
// / 'Convert This Graph'
$Gui2Text253 = 'המר גרף זה';
// / 'Convert Graph'
$Gui2Text254 = 'המר גרף';
// / 'Graphs'
$Gui2Text255 = 'גרפים';
// / 'Preview'
$Gui2Text256 = 'תצוגה מקדימה';
// / 'Close Preview Options'
$Gui2Text257 = 'סגור אפשרויות תצוגה מקדימה';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'צייר תמונה של מודל זה';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'לצדו מצוירת תמונה שלו, מלמעלה ומהצד. Workbench מהיר ופשוט, ו־Cycles מואר ומוצלל, אך איטי יותר.';
// / 'Renderer'
$Gui2Text260 = 'מנוע עיבוד';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = '{file} הומר בדרך שנייה, כי הדרך הראשונה נכשלה. ייתכן שחסרה בו {lack}.';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = '{file} הומר בדרך שנייה, כי הדרך הראשונה נכשלה. ייתכן שהוא שונה ממה שהדרך הראשונה יוצרת.';
// / 'the model's animation'
$Gui2Text263 = 'ההנפשה של המודל';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = '{file} נגוע, ולכן לא הומר.';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = '{file} מכיל יותר תמונות או עמודים ממה שהמרה אחת מקבלת. המרב הוא {limit}.';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = '{file} דורש יותר זיכרון ממה ששרת זה מאפשר לתמונה אחת, ולכן לא הומר.';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = '{file} גדול ממה ששרת זה מוריד, ולכן נשמר רק חלקו הראשון.';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = '{file} כבר לא נמצא כאן או שלא ניתן היה להשתמש בו, ולכן הושמט.';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'הקבצים ששלב {step} העביר';
// / 'Infected: '
$Gui2Text270 = 'נגועים: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'שרת זה לא הצליח לבנות את ארגז החול (sandbox) שבו הכלים שלו פועלים, ולכן הבקשה נדחתה. על מנהל המערכת להפעיל את המכולה (container) כפי שמוסבר ב-README.md. שגיאה {errors}.';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'שרת זה לא הצליח לבנות את ארגז החול (sandbox) שבו הכלים שלו פועלים, ולכן הבקשה נדחתה. על מנהל המערכת להתקין או לתקן את Bubblewrap כפי שמוסבר ב-README.md. שגיאה {errors}.';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'לא נסרקו, ולכן לא הועברו: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'הדפדפן שלך אינו תומך בהעתקה ללוח הגזירים!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'עיין ב<a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>תנאי השירות</a> וב<a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>מדיניות הפרטיות</a> שלנו';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'כניסה';
// / 'Sign out'
$GuiAuthText2 = 'יציאה';
// / 'Create an account'
$GuiAuthText3 = 'יצירת חשבון';
// / 'Username'
$GuiAuthText4 = 'שם משתמש';
// / 'Password'
$GuiAuthText5 = 'סיסמה';
// / 'Email address'
$GuiAuthText6 = 'כתובת דוא"ל';
// / 'Code'
$GuiAuthText7 = 'קוד';
// / 'New password'
$GuiAuthText8 = 'סיסמה חדשה';
// / 'Confirm your account'
$GuiAuthText9 = 'אשרו את החשבון';
// / 'Recover your account'
$GuiAuthText10 = 'שחזרו את החשבון';
// / 'Choose a new password'
$GuiAuthText11 = 'בחרו סיסמה חדשה';
// / 'Send the code again'
$GuiAuthText12 = 'שליחת הקוד שוב';
// / 'Forgot your password?'
$GuiAuthText13 = 'שכחתם את הסיסמה?';
// / 'Have a code?'
$GuiAuthText14 = 'יש לכם קוד?';
// / 'Back to sign in'
$GuiAuthText15 = 'חזרה לכניסה';
// / 'Continue without signing in'
$GuiAuthText16 = 'המשך בלי להיכנס';
// / 'Signed in as'
$GuiAuthText17 = 'מחובר בתור';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'הכניסה לשרת זה אינה זמינה כרגע.';
// / 'Confirm'
$GuiAuthText19 = 'אישור';
// / 'Send a code'
$GuiAuthText20 = 'שליחת קוד';
// / 'Change password'
$GuiAuthText21 = 'שינוי סיסמה';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'שם המשתמש או הסיסמה שגויים.';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'יותר מדי ניסיונות. המתינו כמה דקות ונסו שוב.';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'אשרו קודם את החשבון בקוד ששלחנו אליכם בדוא"ל.';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'חשבון זה אינו יכול להיכנס. פנו למנהל המערכת.';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'לא ניתן ליצור כאן חשבונות חדשים. פנו למנהל המערכת.';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'שם משתמש כולל 3 עד 64 אותיות, ספרות, נקודות, מקפים או קווים תחתונים, ומתחיל באות או בספרה.';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'שם המשתמש תפוס. בחרו שם אחר.';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'לא ניתן להשתמש בכתובת דוא"ל זו.';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'מספר התווים המזערי בסיסמה:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'החשבון נוצר. שלחנו אליכם בדוא"ל קוד לאישורו.';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'החשבון נוצר, אך שרת זה לא הצליח לשלוח אליכם את הקוד. פנו למנהל המערכת.';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'החשבון נוצר. אפשר להיכנס עכשיו.';
// / 'That code is not right.'
$GuiAuthText34 = 'הקוד אינו נכון.';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'לא ניתן עוד להשתמש בקוד זה. בקשו קוד חדש.';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'החשבון אושר. אפשר להיכנס עכשיו.';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'אם החשבון ממתין לאישור, קוד חדש בדרך.';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'אם החשבון קיים, קוד בדרך לכתובת הדוא"ל שלו.';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'הסיסמה שונתה. אפשר להיכנס עכשיו.';
// / 'You have been signed out.'
$GuiAuthText40 = 'יצאתם מהמערכת.';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'יצאתם מהמערכת כי הכניסה שלכם שימשה במקום אחר.';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'השרת לא ענה. נסו שוב.';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'שחזור חשבונות אינו זמין בשרת זה.';
// / 'Delete my files'
$GuiAuthText44 = 'מחיקת הקבצים שלי';
// / 'Never'
$GuiAuthText45 = 'אף פעם';
// / 'After 1 hour'
$GuiAuthText46 = 'אחרי שעה';
// / 'After 1 day'
$GuiAuthText47 = 'אחרי יום';
// / 'After 1 week'
$GuiAuthText48 = 'אחרי שבוע';
// / 'After 30 days'
$GuiAuthText49 = 'אחרי 30 יום';
// / 'Save'
$GuiAuthText50 = 'שמירה';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'קובץ נמחק ברגע שלא השתנה במשך זמן זה.';
// / 'Saved.'
$GuiAuthText52 = 'נשמר.';
// / 'It could not be saved.'
$GuiAuthText53 = 'לא ניתן היה לשמור.';
// / -----------------------------------------------------------------------------------