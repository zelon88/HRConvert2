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
$CoreError = 'ERROR!!! HRConvert2-2, Цей файл не може обробити ваш запит! Натомість надішліть свій файл у convertCore.php!';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = 'Перетворіть будь-що!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
if (!is_numeric($FileCount)) $FileCount = 'невідому кількість';
$FCPlural1 = 'Ви завантажили '.$FileCount.' дійсних файлів до '.$ApplicationName.'.';
$FCPlural2 = 'Тепер ваші файли готові до конвертації за допомогою наведених нижче параметрів.';
if (is_numeric($FileCount) && $FileCount % 10 >= 2 && $FileCount % 10 <= 4 && ($FileCount % 100 < 12 or $FileCount % 100 > 14)) $FCPlural1 = 'Ви завантажили '.$FileCount.' дійсні файли до '.$ApplicationName.'.';
if (is_numeric($FileCount) && $FileCount % 10 === 1 && $FileCount % 100 !== 11) $FCPlural1 = 'Ви завантажили '.$FileCount.' дійсний файл до '.$ApplicationName.'.';
if ($FileCount === 1) $FCPlural2 = 'Тепер ваш файл готовий до конвертації за допомогою наведених нижче параметрів.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'Натисніть, торкніться або перетягніть файли сюди, щоб завантажити.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'Мова';
// / 'Color'
$GuiSelectorText2 = 'Колір';
// / 'Interface'
$GuiSelectorText3 = 'Інтерфейс';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'Показати параметри мови, кольору та інтерфейсу';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'Онлайн-конвертер файлів, екстрактор, компресор';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> by <a href=\'https://github.com/zelon88\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = $ApplicationName.' базується на веб-додатку з відкритим кодом <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> від <a href=\'https://github.com/zelon88\'>Zelon88</a>, який перетворює файли, не відстежуючи користувачів у мережі та не порушуючи вашу інтелектуальну власність.';
// / 'More Info ...'
$Gui1Text3 = 'Більше інформації ...';
// / 'Less Info ...'
$Gui1Text4 = 'Менше інформації...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'Усі надані користувачем дані видаляються автоматично, тож вам не потрібно турбуватися про втрату вашої особистої інформації чи власності під час використання наших послуг.';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'Наразі '.$ApplicationName.' підтримує '.$SupportedFormatCount.' різні формати файлів, включаючи документи, електронні таблиці, зображення, медіафайли, 3D-моделі, креслення САПР, векторні файли, архіви, зображення дисків тощо.';
// / 'View Supported Formats ...'
$Gui1Text7 = 'Переглянути підтримувані формати...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'Сховати підтримувані формати...';
// / 'Supported Formats'
$Gui1Text9 = 'Підтримувані формати';
// / 'Audio Formats'
$Gui1Text10 = 'Аудіоформати';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'Підтримує вказаний бітрейт.';
// / 'Video Formats'
$Gui1Text12 = 'Формати відео';
// / 'Stream Formats'
$Gui1Text13 = 'Формати потоку';
// / 'Document Formats'
$Gui1Text14 = 'Формати документів';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'Формати електронних таблиць';
// / 'Presentation Formats'
$Gui1Text16 = 'Формати презентацій';
// / 'Archive Formats'
$Gui1Text17 = 'Формати архівів';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = 'Може конвертувати між вибраними форматами архівів і форматами образів дисків.';
// / 'Image Formats'
$Gui1Text19 = 'Формати зображень';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'Може конвертувати зображення документів у формати документів.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'Підтримує зміну розміру та поворот.';
// / '3D Model Formats'
$Gui1Text22 = 'Формати 3D моделі';
// / 'Drawing Formats'
$Gui1Text23 = 'Формати малюнків';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = 'Може конвертувати формати малюнків у формати зображень.';
// / 'OCR Support'
$Gui1Text25 = 'Підтримка OCR';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'Операції OCR підтримують наступні формати введення...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'Операції OCR підтримують наступні вихідні формати...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'Виберіть файли, натиснувши, торкнувшись або опустивши їх у поле нижче.';
// / 'Continue ...'
$Gui1Text29 = 'продовжити...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'Може конвертувати формати потоку у формати відео.';
// / 'Subtitle Formats'
$Gui1Text31 = 'Формати субтитрів';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'Формати OpenSCAD';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'Перетворює вихідний код OpenSCAD у формати тривимірних моделей.';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'Посилання на файли всередині завантажених джерел вилучаються, якщо сервер не дозволяє їх підключення.';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'Видалити всі завантажені файли й почати новий сеанс?';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'Почати спочатку';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'Оновити';
// / 'Data Formats'
$Gui1Text38 = 'Формати даних';
// / 'Email Formats'
$Gui1Text39 = 'Формати електронної пошти';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'Може трасувати зображення у векторні малюнки.';
// / 'Graph Formats'
$Gui1Text41 = 'Формати графів';
// / 'Vector Formats'
$Gui1Text42 = 'Векторні формати';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'Параметри перетворення файлів';
// / 'Download'
$Gui2Text5 = 'Завантажити';
// / 'Share'
$Gui2Text6 = 'Поділіться';
// / 'Close Share Options'
$Gui2Text7 = 'Закрийте параметри спільного доступу';
// / 'Virus Scan'
$Gui2Text8 = 'Сканування на віруси';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'Закрийте параметри сканування на віруси';
// / 'Archive'
$Gui2Text10 = 'Архів';
// / 'Close Archive Options'
$Gui2Text11 = 'Закрийте параметри архіву';
// / 'OCR'
$Gui2Text12 = 'OCR';
// / 'Close OCR Options'
$Gui2Text13 = 'Закрийте параметри OCR';
// / 'Convert'
$Gui2Text14 = 'конвертувати';
// / 'Close Convert Options'
$Gui2Text15 = 'Закрийте параметри перетворення';
// / 'Archive This File'
$Gui2Text16 = 'Архівуйте цей файл';
// / 'Specify Filename: '
$Gui2Text17 = 'Вкажіть назву файлу: ';
// / 'Format'
$Gui2Text18 = 'Формат';
// / 'Share This File'
$Gui2Text23 = 'Поділитися цим файлом';
// / 'Link Status: '
$Gui2Text24 = 'Статус посилання: ';
// / 'Not Generated'
$Gui2Text25 = 'Не створено';
// / 'Generated'
$Gui2Text26 = 'Згенерований';
// / 'Clipboard Status: '
$Gui2Text27 = 'Статус буфера обміну: ';
// / 'Copied'
$Gui2Text28 = 'Скопійовано';
// / 'File Link: '
$Gui2Text29 = 'Посилання на файл: ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = $FCPlural1;
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = $FCPlural2;
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'Створити посилання та скопіювати в буфер обміну';
// / 'Generate Link'
$Gui2Text33 = 'Згенерувати посилання';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'Перевірте цей файл на наявність вірусів';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'Сканувати файл за допомогою ScanCore';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'Сканувати файл за допомогою ClamAV';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'Сканувати файл за допомогою ScanCore & ClamAV';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'Виконайте оптичне розпізнавання символів у цьому файлі';
// / 'Method'
$Gui2Text39 = 'метод';
// / 'Simple'
$Gui2Text40 = 'Простий';
// / 'Advanced'
$Gui2Text41 = 'Просунутий';
// / 'Convert This Archive'
$Gui2Text42 = 'Перетворити цей архів';
// / 'Convert This Document'
$Gui2Text43 = 'Перетворити цей документ';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'Перетворити цю електронну таблицю';
// / 'Convert This Audio'
$Gui2Text45 = 'Перетворити це аудіо';
// / 'Convert This Video'
$Gui2Text46 = 'Перетворити це відео';
// / 'Convert This Stream'
$Gui2Text47 = 'Перетворити цей потік';
// / 'Convert This 3D Model'
$Gui2Text48 = 'Перетворити цю 3D-модель';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'Перетворіть цей технічний малюнок або векторний файл';
// / 'Convert This Image'
$Gui2Text50 = 'Перетворити це зображення';
// / 'Archive File'
$Gui2Text51 = 'Архівний файл';
// / 'Convert Into Document'
$Gui2Text52 = 'Перетворити в документ';
// / 'Archive Files'
$Gui2Text53 = 'Архівні файли';
// / 'Convert Document'
$Gui2Text54 = 'Перетворити документ';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'Перетворення електронної таблиці';
// / 'Convert Presentation'
$Gui2Text56 = 'Конвертувати презентацію';
// / 'Convert Audio'
$Gui2Text57 = 'Перетворення аудіо';
// / 'Convert Video'
$Gui2Text58 = 'Перетворення аудіо';
// / 'Convert Stream'
$Gui2Text59 = 'Перетворити потік';
// / 'Convert Model'
$Gui2Text60 = 'Перетворити модель';
// / 'Convert Drawing'
$Gui2Text61 = 'Перетворити малюнок';
// / 'Convert Image'
$Gui2Text62 = 'Перетворити зображення';
// / 'Width & Height'
$Gui2Text64 = 'Ширина висота: ';
// / 'Rotate: '
$Gui2Text65 = 'Обертати: ';
// / 'Bitrate: '
$Gui2Text66 = 'Бітрейт: ';
// / 'Delete'
$Gui2Text67 = 'Видалити';
// / 'Close Delete Options'
$Gui2Text68 = 'Закрийте параметри видалення';
// / 'Delete This File'
$Gui2Text69 = 'Видалити цей файл';
// / 'Confirm Delete'
$Gui2Text70 = 'Підтвердьте видалення';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'Неможливо конвертувати цей файл! Спробуйте змінити назву.';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'Неможливо перевірити цей файл на віруси!';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'Посилання на файл скопійовано в буфер обміну!';
// / 'Operation Failed!'
$Gui2Text74 = 'Операція не виконана!';
// / 'Convert These Subtitles'
$Gui2Text75 = 'Перетворіть ці субтитри';
// / 'Convert Subtitles'
$Gui2Text76 = 'Перетворення субтитрів';
// / 'Convert This Presentation'
$Gui2Text77 = 'Перетворити цю презентацію';
// / 'Convert This XPS File'
$Gui2Text78 = 'Перетворити цей файл XPS';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'Побудувати цю модель OpenSCAD';
// / 'Render Model'
$Gui2Text80 = 'Побудувати модель';
// / 'Convert This E-Book'
$Gui2Text81 = 'Конвертувати цю електронну книгу';
// / 'Convert E-Book'
$Gui2Text82 = 'Конвертувати електронну книгу';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'Початковий URL плейлиста, потрібен лише якщо він використовує відносні шляхи';
// / 'Download A File From A URL'
$Gui2Text84 = 'Завантажити файл за URL';
// / 'Fetch'
$Gui2Text85 = 'Завантажити';
// / 'Identify'
$Gui2Text86 = 'Визначити';
// / 'Close Identify Options'
$Gui2Text87 = 'Закрийте параметри визначення';
// / 'Identify This File'
$Gui2Text88 = 'Визначити цей файл';
// / 'Size: '
$Gui2Text89 = 'Розмір: ';
// / 'Modified: '
$Gui2Text90 = 'Змінено: ';
// / 'Type: '
$Gui2Text91 = 'Тип: ';
// / 'MIME Type: '
$Gui2Text92 = 'Тип MIME: ';
// / 'Character Set: '
$Gui2Text93 = 'Кодування: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'Розширення відповідає вмісту: ';
// / 'Details: '
$Gui2Text95 = 'Подробиці: ';
// / 'Notes: '
$Gui2Text96 = 'Примітки: ';
// / 'Save report as file'
$Gui2Text97 = 'Зберегти звіт у файл';
// / 'Yes'
$Gui2Text100 = 'Так';
// / 'No'
$Gui2Text101 = 'Ні';
// / 'Unknown'
$Gui2Text102 = 'Невідомо';
// / 'Cannot identify this file!'
$Gui2Text103 = 'Неможливо визначити цей файл!';
// / 'Sort By: '
$Gui2Text104 = 'Сортувати за: ';
// / 'Name'
$Gui2Text105 = 'Ім’я';
// / 'Size'
$Gui2Text106 = 'Розмір';
// / 'Date'
$Gui2Text107 = 'Дата';
// / 'Type'
$Gui2Text108 = 'Тип';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'Вибрати';
// / 'Select All'
$Gui2Text110 = 'Вибрати все';
// / 'Select None'
$Gui2Text111 = 'Зняти вибір';
// / 'Select By Type'
$Gui2Text112 = 'Вибрати за типом';
// / 'Selected: '
$Gui2Text113 = 'Вибрано: ';
// / 'Documents'
$Gui2Text114 = 'Документи';
// / 'Spreadsheets'
$Gui2Text115 = 'Електронні таблиці';
// / 'Presentations'
$Gui2Text116 = 'Презентації';
// / 'Images'
$Gui2Text117 = 'Зображення';
// / 'Audio'
$Gui2Text118 = 'Аудіо';
// / 'Video'
$Gui2Text119 = 'Відео';
// / 'Archives'
$Gui2Text120 = 'Архіви';
// / 'E-Books'
$Gui2Text121 = 'Електронні книги';
// / '3D Models'
$Gui2Text122 = '3D-моделі';
// / 'Drawings'
$Gui2Text123 = 'Креслення';
// / 'Vector Images'
$Gui2Text124 = 'Векторні зображення';
// / 'Subtitles'
$Gui2Text125 = 'Субтитри';
// / 'OpenSCAD Files'
$Gui2Text126 = 'Файли OpenSCAD';
// / 'Streams'
$Gui2Text127 = 'Потоки';
// / 'Workflows'
$Gui2Text128 = 'Робочі процеси';
// / 'Selected Files'
$Gui2Text129 = 'Вибрані файли';
// / 'Select files in the list below.'
$Gui2Text130 = 'Виберіть файли у списку нижче.';
// / 'Select By Name: '
$Gui2Text131 = 'Вибрати за назвою: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = 'Використовуйте * і ? як символи підстановки або напишіть регулярний вираз між скісними рисками.';
// / 'Workflow'
$Gui2Text133 = 'Робочий процес';
// / 'Choose a workflow'
$Gui2Text134 = 'Виберіть робочий процес';
// / 'Run'
$Gui2Text135 = 'Запустити';
// / 'Stop'
$Gui2Text136 = 'Зупинити';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'Вибрані файли, які можна використати: {fit} з {count}.';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'Крок {step} з {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'Файл {done} з {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'Очікування сервера.';
// / 'Starting.'
$Gui2Text141 = 'Запуск.';
// / 'Finished.'
$Gui2Text142 = 'Готово.';
// / 'Stopping.'
$Gui2Text143 = 'Зупинка.';
// / 'Stopped.'
$Gui2Text144 = 'Зупинено.';
// / 'Files made: '
$Gui2Text145 = 'Створені файли: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'Робочі процеси недоступні на цьому сервері.';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'На цьому сервері не встановлено жодного робочого процесу.';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'Цей робочий процес більше недоступний.';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'Цей робочий процес не може використати жоден із вибраних файлів.';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'Для одного робочого процесу вибрано забагато файлів.';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'Сервер зайнятий. Спробуйте ще раз за кілька хвилин.';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'У цьому сеансі вже виконується робочий процес.';
// / 'The workflow could not be started.'
$Gui2Text153 = 'Не вдалося запустити робочий процес.';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'Один із кроків робочого процесу завершився помилкою.';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'Виявлено вірус, тому робочий процес зупинено.';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'Робочому процесу забракло часу.';
// / 'The workflow made too many files.'
$Gui2Text157 = 'Робочий процес створив забагато файлів.';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'Сервер був надто зайнятий, щоб завершити робочий процес.';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'Операція, потрібна цьому робочому процесу, недоступна.';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'Робочий процес несподівано зупинився.';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'Доступні конвеєри';
// / 'Select a pipeline above...'
$Gui2Text162 = 'Виберіть конвеєр вище...';
// / 'Select Pipeline...'
$Gui2Text163 = 'Вибрати конвеєр...';
// / 'Select Files...'
$Gui2Text164 = 'Вибрати файли...';
// / 'Add a step'
$Gui2Text165 = 'Додати крок';
// / 'Options'
$Gui2Text166 = 'Параметри';
// / 'Back'
$Gui2Text167 = 'Назад';
// / 'Take: '
$Gui2Text168 = 'Взяти: ';
// / 'the selected files'
$Gui2Text169 = 'вибрані файли';
// / 'the files step {step} made'
$Gui2Text170 = 'файли, створені кроком {step}';
// / 'each file on its own'
$Gui2Text171 = 'кожен файл окремо';
// / 'all files together'
$Gui2Text172 = 'усі файли разом';
// / 'Only these kinds: '
$Gui2Text173 = 'Лише ці види: ';
// / 'Only these extensions: '
$Gui2Text174 = 'Лише ці розширення: ';
// / 'Smallest size: '
$Gui2Text175 = 'Найменший розмір: ';
// / 'Largest size: '
$Gui2Text176 = 'Найбільший розмір: ';
// / 'In the order they arrive'
$Gui2Text177 = 'У порядку надходження';
// / 'all files'
$Gui2Text178 = 'усі файли';
// / 'all {kind}'
$Gui2Text179 = 'усі файли: {kind}';
// / 'Width: '
$Gui2Text180 = 'Ширина: ';
// / 'Height: '
$Gui2Text181 = 'Висота: ';
// / 'My workflow'
$Gui2Text182 = 'Мій робочий процес';
// / 'New'
$Gui2Text183 = 'Новий';
// / 'Import'
$Gui2Text184 = 'Імпорт';
// / 'Export'
$Gui2Text185 = 'Експорт';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'Цей сервер не може виконати цей робочий процес.';
// / 'The file could not be read.'
$Gui2Text187 = 'Не вдалося прочитати файл.';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'Редактор робочих процесів недоступний на цьому сервері.';
// / 'Status'
$Gui2Text189 = 'Стан';
// / 'A workflow is running.'
$Gui2Text190 = 'Виконується робочий процес.';
// / 'No workflow is running.'
$Gui2Text191 = 'Жоден робочий процес не виконується.';
// / 'Extract'
$Gui2Text192 = 'Видобути';
// / 'Close Extract Options'
$Gui2Text193 = 'Закрийте параметри видобування';
// / 'Extract This Archive'
$Gui2Text194 = 'Видобути цей архів';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'Кожен файл із нього додається до ваших файлів під власною назвою або під наступною вільною.';
// / 'Extract Files'
$Gui2Text196 = 'Видобути файли';
// / 'to {format}'
$Gui2Text197 = 'у {format}';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'Цей робочий процес видаляє файли. Видалений файл неможливо відновити.';
// / 'Delete & Run'
$Gui2Text199 = 'Видалити й запустити';
// / 'Cancel'
$Gui2Text200 = 'Скасувати';
// / 'Rename'
$Gui2Text201 = 'Перейменувати';
// / 'Close Rename Options'
$Gui2Text202 = 'Закрити параметри перейменування';
// / 'Rename This File'
$Gui2Text203 = 'Перейменувати цей файл';
// / 'New Name'
$Gui2Text204 = 'Нова назва';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'Використовуйте {name} для поточної назви, {n} для його місця серед вибраних файлів і {date} для сьогоднішньої дати. Розширення зберігається.';
// / 'Strip Metadata'
$Gui2Text206 = 'Видалити метадані';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'Закрити параметри метаданих';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'Видалити метадані з цього файлу';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'Поруч створюється копія без авторів, місць, дат і програми, яка його створила. Те, що він показує, залишається незмінним.';
// / 'Merge PDFs'
$Gui2Text210 = 'Об\'єднати PDF';
// / 'Split PDF'
$Gui2Text211 = 'Розділити PDF';
// / 'Merge Or Split'
$Gui2Text212 = 'Об\'єднати або розділити';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'Закрити параметри об\'єднання й розділення';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'Об\'єднати вибрані PDF в один';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'Їхні сторінки йдуть одна за одною в тому порядку, у якому вибрано PDF.';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'Виберіть два або більше PDF, щоб об\'єднати їх.';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'Зробити PDF з кожної сторінки';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'Разом із ним видаляється кожен вибраний файл: {count}.';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'Разом із ним перейменовується кожен вибраний файл: {count}.';
// / 'Library'
$Gui2Text220 = 'Бібліотека';
// / 'from Selected Files'
$Gui2Text221 = 'з вибраних файлів';
// / 'from Step {step}'
$Gui2Text222 = 'з кроку {step}';
// / 'Preview'
$Gui2Text223 = 'Попередній перегляд';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'Якби запустити робочий процес зараз, кожен крок узяв би:';
// / 'Left out: '
$Gui2Text225 = 'Пропущено: ';
// / 'No files.'
$Gui2Text226 = 'Немає файлів.';
// / 'every file in the list when it runs'
$Gui2Text227 = 'усі файли списку на момент запуску кроку';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'Цей робочий процес видаляє ці файли. Видалений файл неможливо відновити.';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'В одному з кроків були помилки, тому робочий процес зупинився перед кроком, що видаляє файли.';
// / 'Install for all users'
$Gui2Text230 = 'Встановити для всіх користувачів';
// / 'Description, shown to every user'
$Gui2Text231 = 'Опис, який бачить кожен користувач';
// / 'Descriptions in other languages'
$Gui2Text232 = 'Описи іншими мовами';
// / 'Stage for root to install'
$Gui2Text233 = 'Підготувати до встановлення від імені root';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'Підготовлено. Виконайте це на сервері від імені root, щоб установити його для всіх користувачів:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'Він замінить {name} для всіх користувачів.';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'Не вдалося підготувати робочий процес.';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'Опис довший за 500 символів або містить символ, який неможливо показати.';
// / 'Passed on unchanged: '
$Gui2Text238 = 'Передано без змін: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'Підозрілі, але зараження не підтверджено: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'Перевірено не повністю: ';
// / 'Convert This Data File'
$Gui2Text241 = 'Конвертувати цей файл даних';
// / 'Convert Data File'
$Gui2Text242 = 'Конвертувати файл даних';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'Конвертувати цей документ LaTeX';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'Трасувати це зображення у векторний малюнок';
// / 'Trace Image'
$Gui2Text245 = 'Трасувати зображення';
// / 'Convert This Email'
$Gui2Text246 = 'Конвертувати цей лист';
// / 'Convert Email'
$Gui2Text247 = 'Конвертувати лист';
// / 'Convert This Markup Document'
$Gui2Text248 = 'Конвертувати цей документ розмітки';
// / 'Data Files'
$Gui2Text249 = 'Файли даних';
// / 'LaTeX Documents'
$Gui2Text250 = 'Документи LaTeX';
// / 'Emails'
$Gui2Text251 = 'Електронні листи';
// / 'Markup Documents'
$Gui2Text252 = 'Документи розмітки';
// / 'Convert This Graph'
$Gui2Text253 = 'Конвертувати цей граф';
// / 'Convert Graph'
$Gui2Text254 = 'Конвертувати граф';
// / 'Graphs'
$Gui2Text255 = 'Графи';
// / 'Preview'
$Gui2Text256 = 'Попередній перегляд';
// / 'Close Preview Options'
$Gui2Text257 = 'Закрити параметри попереднього перегляду';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'Намалювати зображення цієї моделі';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'Поруч малюється її зображення, згори і збоку. Workbench швидкий і простий, а Cycles з освітленням і тінями, але повільніший.';
// / 'Renderer'
$Gui2Text260 = 'Рендерер';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = 'Файл {file} перетворено другим способом, бо перший не спрацював. У ньому може бракувати {lack}.';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = 'Файл {file} перетворено другим способом, бо перший не спрацював. Він може відрізнятися від того, що створює перший спосіб.';
// / 'the model's animation'
$Gui2Text263 = 'анімації моделі';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = 'Файл {file} заражено, тому його не перетворено.';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = 'У файлі {file} більше зображень або сторінок, ніж приймає одне перетворення. Максимум — {limit}.';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = 'Файл {file} потребує більше пам’яті, ніж цей сервер виділяє на одне зображення, тому його не перетворено.';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = 'Файл {file} більший, ніж завантажує цей сервер, тому збережено лише його першу частину.';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = 'Файлу {file} тут більше немає, або його не вдалося використати, тому його пропущено.';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = 'файли, передані кроком {step}';
// / 'Infected: '
$Gui2Text270 = 'Заражено: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'Цей сервер не зміг створити пісочницю, у якій працюють його інструменти, тому запит відхилено. Адміністратор має запустити контейнер так, як описано в README.md. Помилка {errors}.';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'Цей сервер не зміг створити пісочницю, у якій працюють його інструменти, тому запит відхилено. Адміністратор має встановити або виправити Bubblewrap так, як описано в README.md. Помилка {errors}.';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'Не перевірено, тому не передано: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'Ваш браузер не підтримує копіювання до буфера обміну.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = 'Перегляньте наші <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Загальні положення та умови</a> та <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Політика конфіденційності';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'Увійти';
// / 'Sign out'
$GuiAuthText2 = 'Вийти';
// / 'Create an account'
$GuiAuthText3 = 'Створити обліковий запис';
// / 'Username'
$GuiAuthText4 = 'Ім\'я користувача';
// / 'Password'
$GuiAuthText5 = 'Пароль';
// / 'Email address'
$GuiAuthText6 = 'Адреса електронної пошти';
// / 'Code'
$GuiAuthText7 = 'Код';
// / 'New password'
$GuiAuthText8 = 'Новий пароль';
// / 'Confirm your account'
$GuiAuthText9 = 'Підтвердіть обліковий запис';
// / 'Recover your account'
$GuiAuthText10 = 'Відновіть обліковий запис';
// / 'Choose a new password'
$GuiAuthText11 = 'Виберіть новий пароль';
// / 'Send the code again'
$GuiAuthText12 = 'Надіслати код ще раз';
// / 'Forgot your password?'
$GuiAuthText13 = 'Забули пароль?';
// / 'Have a code?'
$GuiAuthText14 = 'Маєте код?';
// / 'Back to sign in'
$GuiAuthText15 = 'Повернутися до входу';
// / 'Continue without signing in'
$GuiAuthText16 = 'Продовжити без входу';
// / 'Signed in as'
$GuiAuthText17 = 'Ви увійшли як';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'Вхід на цей сервер зараз недоступний.';
// / 'Confirm'
$GuiAuthText19 = 'Підтвердити';
// / 'Send a code'
$GuiAuthText20 = 'Надіслати код';
// / 'Change password'
$GuiAuthText21 = 'Змінити пароль';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'Неправильне ім\'я користувача або пароль.';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'Забагато спроб. Зачекайте кілька хвилин і спробуйте знову.';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'Спершу підтвердіть обліковий запис кодом, який ми надіслали вам поштою.';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'Цей обліковий запис не може увійти. Зверніться до адміністратора.';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'Тут не можна створювати нові облікові записи. Зверніться до адміністратора.';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'Ім\'я користувача складається з літер, цифр, крапок, дефісів або підкреслень, від 3 до 64 знаків, і починається з літери або цифри.';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'Це ім\'я користувача зайняте. Виберіть інше.';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'Цю адресу електронної пошти не можна використати.';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'Найменша допустима довжина пароля в знаках:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'Обліковий запис створено. Ми надіслали вам поштою код для його підтвердження.';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'Обліковий запис створено, але цей сервер не зміг надіслати вам код. Зверніться до адміністратора.';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'Обліковий запис створено. Тепер ви можете увійти.';
// / 'That code is not right.'
$GuiAuthText34 = 'Цей код неправильний.';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'Цей код більше не можна використати. Попросіть новий.';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'Обліковий запис підтверджено. Тепер ви можете увійти.';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'Якщо цей обліковий запис чекає на підтвердження, новий код уже в дорозі.';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'Якщо цей обліковий запис існує, код уже надіслано на його адресу електронної пошти.';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'Пароль змінено. Тепер ви можете увійти.';
// / 'You have been signed out.'
$GuiAuthText40 = 'Ви вийшли з системи.';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'Ви вийшли з системи, бо ваш вхід було використано деінде.';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'Сервер не відповів. Спробуйте ще раз.';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'Відновлення облікових записів на цьому сервері недоступне.';
// / 'Delete my files'
$GuiAuthText44 = 'Видаляти мої файли';
// / 'Never'
$GuiAuthText45 = 'Ніколи';
// / 'After 1 hour'
$GuiAuthText46 = 'Через 1 годину';
// / 'After 1 day'
$GuiAuthText47 = 'Через 1 день';
// / 'After 1 week'
$GuiAuthText48 = 'Через 1 тиждень';
// / 'After 30 days'
$GuiAuthText49 = 'Через 30 днів';
// / 'Save'
$GuiAuthText50 = 'Зберегти';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'Файл видаляється, якщо він не змінювався стільки часу.';
// / 'Saved.'
$GuiAuthText52 = 'Збережено.';
// / 'It could not be saved.'
$GuiAuthText53 = 'Не вдалося зберегти.';
// / -----------------------------------------------------------------------------------