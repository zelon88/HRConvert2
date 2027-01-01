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
// / This file contains the Turkish (tr) language strings.
// / Turkish does not pluralize a noun that follows a numeral, so the plural helpers are empty.
// / Turkish uses vowel harmony, so a suffix cannot be appended to a variable safely.
// / Every sentence here is written so no suffix ever attaches to interpolated content.
// / This file must be saved as UTF-8 without a byte order mark.
// / A byte order mark emits three bytes before any output & will break header delivery.
// / This file contains the dotted & dotless Turkish letters. Do not process it with a
// / case changing routine that is not Turkish locale aware.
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
$CoreError = 'ERROR!!! HRConvert2-2, Bu dosya isteğinizi işleyemez. Lütfen dosyanızı bunun yerine convertCore.php adresine gönderin.';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2';
if (!isset($ApplicationTitle)) $ApplicationTitle = 'Her Şeyi Dönüştür!';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
// / Turkish does not pluralize a noun that follows a numeral, so the sentence that counts the files takes no helper.
// / Bes dosya is correct & bes dosyalar is not, whatever the count happens to be.
if (!is_numeric($FileCount)) $FileCount = 'belirsiz sayıda';
// / The sentence that follows it has no numeral, so its noun is plural unless one file was uploaded.
$FCPlural1 = '';
$FCPlural2 = 'Dosyalarınız';
if ($FileCount === 1) $FCPlural2 = 'Dosyanız';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = 'Yüklemek için dosyaları buraya tıklayın, dokunun veya sürükleyip bırakın.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = 'Dil';
// / 'Color'
$GuiSelectorText2 = 'Renk';
// / 'Interface'
$GuiSelectorText3 = 'Arayüz';
// / 'Display language, color and interface options'
$GuiSelectorText4 = 'Dil, renk ve arayüz seçeneklerini göster';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = 'Çevrimiçi Dosya Dönüştürücü, Ayıklayıcı ve Sıkıştırıcı';
// / $ApplicationName.' is based off the open-source web-app HRConvert2 by Zelon88 that converts files without tracking users across the net or infringing on your intellectual property.'
// / The application name is followed by a comma rather than a suffix, because a Turkish
// / suffix must agree with the vowels of the word before it & that word is configurable.
$Gui1Text2 = $ApplicationName.', <a href=\'https://github.com/zelon88\'>Zelon88</a> tarafından geliştirilen açık kaynaklı web uygulaması <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> temel alınarak hazırlanmıştır. Kullanıcıları internette takip etmeden veya fikri mülkiyetinizi ihlal etmeden dosyaları dönüştürür.';
// / 'More Info ...'
$Gui1Text3 = 'Daha Fazla Bilgi ...';
// / 'Less Info ...'
$Gui1Text4 = 'Bilgiyi Gizle ...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = 'Kullanıcı tarafından gönderilen tüm veriler otomatik olarak silinir. Bu nedenle hizmetlerimizi kullanırken kişisel bilgilerinizi veya mülkiyetinizi kaybetme endişesi taşımanıza gerek yoktur.';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = 'Şu anda '.$ApplicationName.' uygulaması '.$SupportedFormatCount.' farklı dosya biçimini desteklemektedir. Bunlara belgeler, hesap tabloları, görüntüler, ortam dosyaları, 3B modeller, CAD çizimleri, vektör dosyaları, arşivler, disk kalıpları ve daha fazlası dahildir.';
// / 'View Supported Formats ...'
$Gui1Text7 = 'Desteklenen Biçimleri Görüntüle ...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = 'Desteklenen Biçimleri Gizle ...';
// / 'Supported Formats'
$Gui1Text9 = 'Desteklenen Biçimler';
// / 'Audio Formats'
$Gui1Text10 = 'Ses Biçimleri';
// / 'Supports specific bitrate.'
$Gui1Text11 = 'Belirli bit hızını destekler.';
// / 'Video Formats'
$Gui1Text12 = 'Video Biçimleri';
// / 'Stream Formats'
$Gui1Text13 = 'Akış Biçimleri';
// / 'Document Formats'
$Gui1Text14 = 'Belge Biçimleri';
// / 'Spreadsheet Formats'
$Gui1Text15 = 'Hesap Tablosu Biçimleri';
// / 'Presentation Formats'
$Gui1Text16 = 'Sunum Biçimleri';
// / 'Archive Formats'
$Gui1Text17 = 'Arşiv Biçimleri';
// / 'Can convert between select archive formats & disk image formats.'
$Gui1Text18 = 'Belirli arşiv biçimleri ile disk kalıbı biçimleri arasında dönüştürme yapabilir.';
// / 'Image Formats'
$Gui1Text19 = 'Görüntü Biçimleri';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = 'Belge fotoğraflarını belge biçimlerine dönüştürebilir.';
// / 'Supports resize & rotate.'
$Gui1Text21 = 'Yeniden boyutlandırma ve döndürme desteklenir.';
// / '3D Model Formats'
$Gui1Text22 = '3B Model Biçimleri';
// / 'Drawing Formats'
$Gui1Text23 = 'Çizim Biçimleri';
// / 'Can convert drawing formats to image formats.'
$Gui1Text24 = 'Çizim biçimlerini görüntü biçimlerine dönüştürebilir.';
// / 'OCR Support'
$Gui1Text25 = 'OCR Desteği';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'OCR işlemleri aşağıdaki giriş biçimlerini destekler ...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'OCR işlemleri aşağıdaki çıkış biçimlerini destekler ...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = 'Aşağıdaki kutuya tıklayarak, dokunarak veya dosyaları sürükleyip bırakarak seçim yapın.';
// / 'Continue ...'
$Gui1Text29 = 'Devam Et ...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = 'Akış biçimlerini video biçimlerine dönüştürebilir.';
// / 'Subtitle Formats'
$Gui1Text31 = 'Altyazı Biçimleri';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'OpenSCAD Biçimleri';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = 'OpenSCAD kaynak kodunu 3B model biçimlerine dönüştürür.';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = 'Sunucu çözümlemeye izin vermediği sürece, yüklenen kaynak dosyalarındaki dosya referansları kaldırılır.';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = 'Yüklenen tüm dosyalar silinip yeni bir oturum başlatılsın mı?';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = 'Baştan Başla';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = 'Yenile';
// / 'Data Formats'
$Gui1Text38 = 'Veri Biçimleri';
// / 'Email Formats'
$Gui1Text39 = 'E-posta Biçimleri';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = 'Görüntüleri izleyerek vektör çizimlere dönüştürebilir.';
// / 'Graph Formats'
$Gui1Text41 = 'Çizge Biçimleri';
// / 'Vector Formats'
$Gui1Text42 = 'Vektör Biçimleri';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = 'Dosya Dönüştürme Seçenekleri';
// / 'Download'
$Gui2Text5 = 'İndir';
// / 'Share'
$Gui2Text6 = 'Paylaş';
// / 'Close Share Options'
$Gui2Text7 = 'Paylaşım Seçeneklerini Kapat';
// / 'Virus Scan'
$Gui2Text8 = 'Virüs Taraması';
// / 'Close Virus Scan Options'
$Gui2Text9 = 'Virüs Tarama Seçeneklerini Kapat';
// / 'Archive'
$Gui2Text10 = 'Arşivle';
// / 'Close Archive Options'
$Gui2Text11 = 'Arşiv Seçeneklerini Kapat';
// / 'OCR'
$Gui2Text12 = 'OCR';
// / 'Close OCR Options'
$Gui2Text13 = 'OCR Seçeneklerini Kapat';
// / 'Convert'
$Gui2Text14 = 'Dönüştür';
// / 'Close Convert Options'
$Gui2Text15 = 'Dönüştürme Seçeneklerini Kapat';
// / 'Archive This File'
$Gui2Text16 = 'Bu Dosyayı Arşivle';
// / 'Specify Filename: '
$Gui2Text17 = 'Dosya Adı Belirtin: ';
// / 'Format'
$Gui2Text18 = 'Biçim';
// / 'Share This File'
$Gui2Text23 = 'Bu Dosyayı Paylaş';
// / 'Link Status: '
$Gui2Text24 = 'Bağlantı Durumu: ';
// / 'Not Generated'
$Gui2Text25 = 'Oluşturulmadı';
// / 'Generated'
$Gui2Text26 = 'Oluşturuldu';
// / 'Clipboard Status: '
$Gui2Text27 = 'Pano Durumu: ';
// / 'Copied'
$Gui2Text28 = 'Kopyalandı';
// / 'File Link: '
$Gui2Text29 = 'Dosya Bağlantısı: ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
// / The application name is placed before the verb so that no suffix has to attach to it.
$Gui2Text30 = $ApplicationName.' uygulamasına '.$FileCount.' geçerli dosya yüklediniz.'.$FCPlural1;
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = $FCPlural2.' artık aşağıdaki seçenekler kullanılarak dönüştürülmeye hazır.';
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = 'Bağlantı Oluştur ve Panoya Kopyala';
// / 'Generate Link'
$Gui2Text33 = 'Bağlantı Oluştur';
// / 'Scan This File For Viruses'
$Gui2Text34 = 'Bu Dosyayı Virüse Karşı Tara';
// / 'Scan File With ScanCore'
$Gui2Text35 = 'Dosyayı ScanCore ile Tara';
// / 'Scan File With ClamAV'
$Gui2Text36 = 'Dosyayı ClamAV ile Tara';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = 'Dosyayı ScanCore ve ClamAV ile Tara';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = 'Bu Dosyada Optik Karakter Tanıma Uygula';
// / 'Method'
$Gui2Text39 = 'Yöntem';
// / 'Simple'
$Gui2Text40 = 'Basit';
// / 'Advanced'
$Gui2Text41 = 'Gelişmiş';
// / 'Convert This Archive'
$Gui2Text42 = 'Bu Arşivi Dönüştür';
// / 'Convert This Document'
$Gui2Text43 = 'Bu Belgeyi Dönüştür';
// / 'Convert This Spreadsheet'
$Gui2Text44 = 'Bu Hesap Tablosunu Dönüştür';
// / 'Convert This Audio'
$Gui2Text45 = 'Bu Ses Dosyasını Dönüştür';
// / 'Convert This Video'
$Gui2Text46 = 'Bu Videoyu Dönüştür';
// / 'Convert This Stream'
$Gui2Text47 = 'Bu Akışı Dönüştür';
// / 'Convert This 3D Model'
$Gui2Text48 = 'Bu 3B Modeli Dönüştür';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = 'Bu Teknik Çizimi veya Vektör Dosyasını Dönüştür';
// / 'Convert This Image'
$Gui2Text50 = 'Bu Görüntüyü Dönüştür';
// / 'Archive File'
$Gui2Text51 = 'Dosyayı Arşivle';
// / 'Convert Into Document'
$Gui2Text52 = 'Belgeye Dönüştür';
// / 'Archive Files'
$Gui2Text53 = 'Dosyaları Arşivle';
// / 'Convert Document'
$Gui2Text54 = 'Belgeyi Dönüştür';
// / 'Convert Spreadsheet'
$Gui2Text55 = 'Hesap Tablosunu Dönüştür';
// / 'Convert Presentation'
$Gui2Text56 = 'Sunumu Dönüştür';
// / 'Convert Audio'
$Gui2Text57 = 'Sesi Dönüştür';
// / 'Convert Video'
$Gui2Text58 = 'Videoyu Dönüştür';
// / 'Convert Stream'
$Gui2Text59 = 'Akışı Dönüştür';
// / 'Convert Model'
$Gui2Text60 = 'Modeli Dönüştür';
// / 'Convert Drawing'
$Gui2Text61 = 'Çizimi Dönüştür';
// / 'Convert Image'
$Gui2Text62 = 'Görüntüyü Dönüştür';
// / NOTE. There is no $Gui2Text63 in any language pack. The gap exists in the English
// / original & is preserved here deliberately so every pack stays index compatible.
// / 'Width & Height: '
$Gui2Text64 = 'Genişlik ve Yükseklik: ';
// / 'Rotate: '
$Gui2Text65 = 'Döndür: ';
// / 'Bitrate: '
$Gui2Text66 = 'Bit Hızı: ';
// / 'Delete'
$Gui2Text67 = 'Sil';
// / 'Close Delete Options'
$Gui2Text68 = 'Silme Seçeneklerini Kapat';
// / 'Delete This File'
$Gui2Text69 = 'Bu Dosyayı Sil';
// / 'Confirm Delete'
$Gui2Text70 = 'Silmeyi Onayla';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = 'Bu dosya dönüştürülemiyor. Adını değiştirmeyi deneyin.';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = 'Bu dosyada virüs taraması yapılamıyor.';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = 'Dosya bağlantısı panoya kopyalandı.';
// / 'Operation Failed!'
$Gui2Text74 = 'İşlem başarısız oldu.';
// / 'Convert These Subtitles'
$Gui2Text75 = 'Bu Altyazıları Dönüştür';
// / 'Convert Subtitles'
$Gui2Text76 = 'Altyazıları Dönüştür';
// / 'Convert This Presentation'
$Gui2Text77 = 'Bu Sunumu Dönüştür';
// / 'Convert This XPS File'
$Gui2Text78 = 'Bu XPS Dosyasını Dönüştür';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = 'Bu OpenSCAD Modelini İşle';
// / 'Render Model'
$Gui2Text80 = 'Modeli İşle';
// / 'Convert This E-Book'
$Gui2Text81 = 'Bu E-Kitabı Dönüştür';
// / 'Convert E-Book'
$Gui2Text82 = 'E-Kitap Dönüştür';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = 'Oynatma listesinin kaynak URL adresi, yalnızca göreli yollar kullanılıyorsa gerekir';
// / 'Download A File From A URL'
$Gui2Text84 = 'Bir URL adresinden dosya indir';
// / 'Fetch'
$Gui2Text85 = 'Getir';
// / 'Identify'
$Gui2Text86 = 'Tanımla';
// / 'Close Identify Options'
$Gui2Text87 = 'Tanımlama Seçeneklerini Kapat';
// / 'Identify This File'
$Gui2Text88 = 'Bu Dosyayı Tanımla';
// / 'Size: '
$Gui2Text89 = 'Boyut: ';
// / 'Modified: '
$Gui2Text90 = 'Değiştirilme: ';
// / 'Type: '
$Gui2Text91 = 'Tür: ';
// / 'MIME Type: '
$Gui2Text92 = 'MIME Türü: ';
// / 'Character Set: '
$Gui2Text93 = 'Karakter Kümesi: ';
// / 'Extension Matches Content: '
$Gui2Text94 = 'Uzantı İçerikle Eşleşiyor: ';
// / 'Details: '
$Gui2Text95 = 'Ayrıntılar: ';
// / 'Notes: '
$Gui2Text96 = 'Notlar: ';
// / 'Save report as file'
$Gui2Text97 = 'Raporu dosya olarak kaydet';
// / 'Yes'
$Gui2Text100 = 'Evet';
// / 'No'
$Gui2Text101 = 'Hayır';
// / 'Unknown'
$Gui2Text102 = 'Bilinmiyor';
// / 'Cannot identify this file!'
$Gui2Text103 = 'Bu dosya tanımlanamıyor.';
// / 'Sort By: '
$Gui2Text104 = 'Sıralama Ölçütü: ';
// / 'Name'
$Gui2Text105 = 'Ad';
// / 'Size'
$Gui2Text106 = 'Boyut';
// / 'Date'
$Gui2Text107 = 'Tarih';
// / 'Type'
$Gui2Text108 = 'Tür';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = 'Seç';
// / 'Select All'
$Gui2Text110 = 'Tümünü Seç';
// / 'Select None'
$Gui2Text111 = 'Seçimi Kaldır';
// / 'Select By Type'
$Gui2Text112 = 'Türe Göre Seç';
// / 'Selected: '
$Gui2Text113 = 'Seçilen: ';
// / 'Documents'
$Gui2Text114 = 'Belgeler';
// / 'Spreadsheets'
$Gui2Text115 = 'Hesap Tabloları';
// / 'Presentations'
$Gui2Text116 = 'Sunumlar';
// / 'Images'
$Gui2Text117 = 'Görüntüler';
// / 'Audio'
$Gui2Text118 = 'Ses';
// / 'Video'
$Gui2Text119 = 'Video';
// / 'Archives'
$Gui2Text120 = 'Arşivler';
// / 'E-Books'
$Gui2Text121 = 'E-Kitaplar';
// / '3D Models'
$Gui2Text122 = '3B Modeller';
// / 'Drawings'
$Gui2Text123 = 'Çizimler';
// / 'Vector Images'
$Gui2Text124 = 'Vektör Görüntüler';
// / 'Subtitles'
$Gui2Text125 = 'Altyazılar';
// / 'OpenSCAD Files'
$Gui2Text126 = 'OpenSCAD Dosyaları';
// / 'Streams'
$Gui2Text127 = 'Akışlar';
// / 'Workflows'
$Gui2Text128 = 'İş Akışları';
// / 'Selected Files'
$Gui2Text129 = 'Seçili Dosyalar';
// / 'Select files in the list below.'
$Gui2Text130 = 'Aşağıdaki listeden dosya seçin.';
// / 'Select By Name: '
$Gui2Text131 = 'Ada Göre Seç: ';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = 'Joker karakter olarak * ve ? kullanın ya da eğik çizgiler arasına bir düzenli ifade yazın.';
// / 'Workflow'
$Gui2Text133 = 'İş Akışı';
// / 'Choose a workflow'
$Gui2Text134 = 'Bir iş akışı seçin';
// / 'Run'
$Gui2Text135 = 'Çalıştır';
// / 'Stop'
$Gui2Text136 = 'Durdur';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = 'Kullanılabilecek seçili dosyalar: {count} dosyanın {fit} tanesi.';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = 'Adım {step} / {steps}: {operation}';
// / 'File {done} of {total}'
$Gui2Text139 = 'Dosya {done} / {total}';
// / 'Waiting for the server.'
$Gui2Text140 = 'Sunucu bekleniyor.';
// / 'Starting.'
$Gui2Text141 = 'Başlatılıyor.';
// / 'Finished.'
$Gui2Text142 = 'Tamamlandı.';
// / 'Stopping.'
$Gui2Text143 = 'Durduruluyor.';
// / 'Stopped.'
$Gui2Text144 = 'Durduruldu.';
// / 'Files made: '
$Gui2Text145 = 'Oluşturulan dosyalar: ';
// / 'Workflows are not available on this server.'
$Gui2Text146 = 'İş akışları bu sunucuda kullanılamıyor.';
// / 'No workflows are installed on this server.'
$Gui2Text147 = 'Bu sunucuda yüklü iş akışı yok.';
// / 'That workflow is no longer available.'
$Gui2Text148 = 'Bu iş akışı artık kullanılamıyor.';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = 'Seçili dosyaların hiçbiri bu iş akışı tarafından kullanılamıyor.';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = 'Tek bir iş akışı için çok fazla dosya seçildi.';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = 'Sunucu meşgul. Birkaç dakika sonra yeniden deneyin.';
// / 'A workflow is already running in this session.'
$Gui2Text152 = 'Bu oturumda zaten çalışan bir iş akışı var.';
// / 'The workflow could not be started.'
$Gui2Text153 = 'İş akışı başlatılamadı.';
// / 'A step of the workflow failed.'
$Gui2Text154 = 'İş akışının bir adımı başarısız oldu.';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = 'Bir virüs bulundu, bu yüzden iş akışı durduruldu.';
// / 'The workflow ran out of time.'
$Gui2Text156 = 'İş akışının süresi doldu.';
// / 'The workflow made too many files.'
$Gui2Text157 = 'İş akışı çok fazla dosya oluşturdu.';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = 'Sunucu, iş akışını bitiremeyecek kadar meşguldü.';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = 'Bu iş akışının ihtiyaç duyduğu bir işlem kullanılamıyor.';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = 'İş akışı beklenmedik şekilde durdu.';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = 'Kullanılabilir İşlem Hatları';
// / 'Select a pipeline above...'
$Gui2Text162 = 'Yukarıdan bir işlem hattı seçin...';
// / 'Select Pipeline...'
$Gui2Text163 = 'İşlem Hattı Seç...';
// / 'Select Files...'
$Gui2Text164 = 'Dosya Seç...';
// / 'Add a step'
$Gui2Text165 = 'Adım ekle';
// / 'Options'
$Gui2Text166 = 'Seçenekler';
// / 'Back'
$Gui2Text167 = 'Geri';
// / 'Take: '
$Gui2Text168 = 'Al: ';
// / 'the selected files'
$Gui2Text169 = 'seçili dosyalar';
// / 'the files step {step} made'
$Gui2Text170 = '{step}. adımın oluşturduğu dosyalar';
// / 'each file on its own'
$Gui2Text171 = 'her dosya ayrı ayrı';
// / 'all files together'
$Gui2Text172 = 'tüm dosyalar birlikte';
// / 'Only these kinds: '
$Gui2Text173 = 'Yalnızca bu türler: ';
// / 'Only these extensions: '
$Gui2Text174 = 'Yalnızca bu uzantılar: ';
// / 'Smallest size: '
$Gui2Text175 = 'En küçük boyut: ';
// / 'Largest size: '
$Gui2Text176 = 'En büyük boyut: ';
// / 'In the order they arrive'
$Gui2Text177 = 'Geliş sırasına göre';
// / 'all files'
$Gui2Text178 = 'tüm dosyalar';
// / 'all {kind}'
$Gui2Text179 = 'tüm {kind}';
// / 'Width: '
$Gui2Text180 = 'Genişlik: ';
// / 'Height: '
$Gui2Text181 = 'Yükseklik: ';
// / 'My workflow'
$Gui2Text182 = 'İş akışım';
// / 'New'
$Gui2Text183 = 'Yeni';
// / 'Import'
$Gui2Text184 = 'İçe Aktar';
// / 'Export'
$Gui2Text185 = 'Dışa Aktar';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = 'Bu sunucu bu iş akışını çalıştıramaz.';
// / 'The file could not be read.'
$Gui2Text187 = 'Dosya okunamadı.';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = 'İş akışı düzenleyicisi bu sunucuda kullanılamıyor.';
// / 'Status'
$Gui2Text189 = 'Durum';
// / 'A workflow is running.'
$Gui2Text190 = 'Bir iş akışı çalışıyor.';
// / 'No workflow is running.'
$Gui2Text191 = 'Çalışan bir iş akışı yok.';
// / 'Extract'
$Gui2Text192 = 'Çıkart';
// / 'Close Extract Options'
$Gui2Text193 = 'Çıkartma Seçeneklerini Kapat';
// / 'Extract This Archive'
$Gui2Text194 = 'Bu Arşivi Çıkart';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = 'İçindeki her dosya, kendi adıyla ya da sıradaki boş adla dosyalarınıza eklenir.';
// / 'Extract Files'
$Gui2Text196 = 'Dosyaları Çıkart';
// / 'to {format}'
$Gui2Text197 = '{format} biçimine';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = 'Bu iş akışı dosyaları siler. Silinen bir dosya geri getirilemez.';
// / 'Delete & Run'
$Gui2Text199 = 'Sil Ve Çalıştır';
// / 'Cancel'
$Gui2Text200 = 'İptal';
// / 'Rename'
$Gui2Text201 = 'Yeniden Adlandır';
// / 'Close Rename Options'
$Gui2Text202 = 'Yeniden Adlandırma Seçeneklerini Kapat';
// / 'Rename This File'
$Gui2Text203 = 'Bu Dosyayı Yeniden Adlandır';
// / 'New Name'
$Gui2Text204 = 'Yeni Ad';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = 'Mevcut adı için {name}, seçili dosyalar arasındaki sırası için {n} ve bugünün tarihi için {date} kullanın. Uzantısı korunur.';
// / 'Strip Metadata'
$Gui2Text206 = 'Üst Verileri Kaldır';
// / 'Close Strip Metadata Options'
$Gui2Text207 = 'Üst Veri Seçeneklerini Kapat';
// / 'Strip The Metadata From This File'
$Gui2Text208 = 'Bu Dosyanın Üst Verilerini Kaldır';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = 'Yanına yazarları, yerleri, tarihleri ve onu oluşturan yazılım olmadan bir kopya oluşturulur. Gösterdiği şey olduğu gibi kalır.';
// / 'Merge PDFs'
$Gui2Text210 = 'PDF\'leri Birleştir';
// / 'Split PDF'
$Gui2Text211 = 'PDF\'yi Böl';
// / 'Merge Or Split'
$Gui2Text212 = 'Birleştir Veya Böl';
// / 'Close Merge & Split Options'
$Gui2Text213 = 'Birleştirme Ve Bölme Seçeneklerini Kapat';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = 'Seçili PDF\'leri Tek Dosyada Birleştir';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = 'Sayfaları, PDF\'lerin seçildiği sırayla birbirini izler.';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = 'Birleştirmek için iki veya daha fazla PDF seçin.';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = 'Her Sayfadan Bir PDF Oluştur';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = 'Seçili her dosya onunla birlikte silinir: {count} dosya.';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = 'Seçili her dosya onunla birlikte yeniden adlandırılır: {count} dosya.';
// / 'Library'
$Gui2Text220 = 'Kitaplık';
// / 'from Selected Files'
$Gui2Text221 = 'Seçili Dosyalardan';
// / 'from Step {step}'
$Gui2Text222 = '{step}. adımdan';
// / 'Preview'
$Gui2Text223 = 'Önizleme';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = 'İş akışı şimdi çalışsaydı her adımın alacağı dosyalar:';
// / 'Left out: '
$Gui2Text225 = 'Dışarıda bırakılan: ';
// / 'No files.'
$Gui2Text226 = 'Dosya yok.';
// / 'every file in the list when it runs'
$Gui2Text227 = 'adım çalıştığında listedeki tüm dosyalar';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = 'Bu iş akışı bu dosyaları siler. Silinen bir dosya geri getirilemez.';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = 'Bir adımda hatalar oldu, bu yüzden iş akışı dosyaları silen adımdan önce durdu.';
// / 'Install for all users'
$Gui2Text230 = 'Tüm kullanıcılar için yükle';
// / 'Description, shown to every user'
$Gui2Text231 = 'Her kullanıcıya gösterilen açıklama';
// / 'Descriptions in other languages'
$Gui2Text232 = 'Diğer dillerdeki açıklamalar';
// / 'Stage for root to install'
$Gui2Text233 = 'root tarafından yüklenmek üzere hazırla';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = 'Hazırlandı. Her kullanıcı için yüklemek üzere bunu sunucuda root olarak çalıştırın:';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = 'Her kullanıcı için {name} iş akışının yerini alır.';
// / 'The workflow could not be staged.'
$Gui2Text236 = 'İş akışı hazırlanamadı.';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = 'Bir açıklama 500 karakterden uzun veya gösterilemeyen bir karakter içeriyor.';
// / 'Passed on unchanged: '
$Gui2Text238 = 'Değiştirilmeden aktarılanlar: ';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = 'Şüpheli, ancak virüslü olduğu doğrulanmadı: ';
// / 'Not scanned in full: '
$Gui2Text240 = 'Tamamen taranamayanlar: ';
// / 'Convert This Data File'
$Gui2Text241 = 'Bu Veri Dosyasını Dönüştür';
// / 'Convert Data File'
$Gui2Text242 = 'Veri Dosyasını Dönüştür';
// / 'Convert This LaTeX Document'
$Gui2Text243 = 'Bu LaTeX Belgesini Dönüştür';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = 'Bu Görüntüyü İzleyerek Vektör Çizime Dönüştür';
// / 'Trace Image'
$Gui2Text245 = 'Görüntüyü Vektörleştir';
// / 'Convert This Email'
$Gui2Text246 = 'Bu E-postayı Dönüştür';
// / 'Convert Email'
$Gui2Text247 = 'E-postayı Dönüştür';
// / 'Convert This Markup Document'
$Gui2Text248 = 'Bu İşaretleme Belgesini Dönüştür';
// / 'Data Files'
$Gui2Text249 = 'Veri Dosyaları';
// / 'LaTeX Documents'
$Gui2Text250 = 'LaTeX Belgeleri';
// / 'Emails'
$Gui2Text251 = 'E-postalar';
// / 'Markup Documents'
$Gui2Text252 = 'İşaretleme Belgeleri';
// / 'Convert This Graph'
$Gui2Text253 = 'Bu Çizgeyi Dönüştür';
// / 'Convert Graph'
$Gui2Text254 = 'Çizgeyi Dönüştür';
// / 'Graphs'
$Gui2Text255 = 'Çizgeler';
// / 'Preview'
$Gui2Text256 = 'Önizleme';
// / 'Close Preview Options'
$Gui2Text257 = 'Önizleme Seçeneklerini Kapat';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = 'Bu Modelin Bir Resmini Çiz';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = 'Yanına yukarıdan ve yandan görülen bir resmi çizilir. Workbench hızlı ve sadedir, Cycles ise ışıklı ve gölgelidir ama daha yavaştır.';
// / 'Renderer'
$Gui2Text260 = 'İşleyici';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = '{file} ikinci bir yolla dönüştürüldü, çünkü ilki başarısız oldu. {lack} eksik olabilir.';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = '{file} ikinci bir yolla dönüştürüldü, çünkü ilki başarısız oldu. İlk yolun oluşturduğundan farklı olabilir.';
// / 'the model's animation'
$Gui2Text263 = 'Modelin animasyonu';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = '{file} virüslü olduğu için dönüştürülmedi.';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = '{file}, tek bir dönüştürmenin kabul ettiğinden daha fazla görüntü veya sayfa içeriyor. En fazla {limit} olabilir.';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = '{file}, bu sunucunun tek bir görüntü için izin verdiğinden daha fazla bellek gerektirdiği için dönüştürülmedi.';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = '{file}, bu sunucunun getirdiği boyuttan büyük olduğu için yalnızca ilk bölümü saklandı.';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = '{file} artık burada olmadığı veya kullanılamadığı için atlandı.';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = '{step}. adımın aktardığı dosyalar';
// / 'Infected: '
$Gui2Text270 = 'Virüslü: ';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = 'Bu sunucu, araçlarının çalıştığı korumalı alanı (sandbox) oluşturamadığı için bu istek reddedildi. Yönetici, kapsayıcıyı README.md dosyasında anlatıldığı gibi başlatmalıdır. Hata {errors}.';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = 'Bu sunucu, araçlarının çalıştığı korumalı alanı (sandbox) oluşturamadığı için bu istek reddedildi. Yönetici, Bubblewrap\'i README.md dosyasında anlatıldığı gibi kurmalı veya onarmalıdır. Hata {errors}.';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = 'Taranmadığı için aktarılmayanlar: ';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = 'Tarayıcınız panoya kopyalamayı desteklemiyor.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / The closing anchor tag for this string lives in footer.php & must NOT be repeated here.
// / 'Check out our Terms of Service and Privacy Policy'
$GuiFooterText1 = '<a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Hizmet Şartlarımıza</a> ve <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Gizlilik Politikamıza göz atın';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = 'Oturum aç';
// / 'Sign out'
$GuiAuthText2 = 'Oturumu kapat';
// / 'Create an account'
$GuiAuthText3 = 'Hesap oluştur';
// / 'Username'
$GuiAuthText4 = 'Kullanıcı adı';
// / 'Password'
$GuiAuthText5 = 'Parola';
// / 'Email address'
$GuiAuthText6 = 'E-posta adresi';
// / 'Code'
$GuiAuthText7 = 'Kod';
// / 'New password'
$GuiAuthText8 = 'Yeni parola';
// / 'Confirm your account'
$GuiAuthText9 = 'Hesabınızı onaylayın';
// / 'Recover your account'
$GuiAuthText10 = 'Hesabınızı kurtarın';
// / 'Choose a new password'
$GuiAuthText11 = 'Yeni bir parola seçin';
// / 'Send the code again'
$GuiAuthText12 = 'Kodu yeniden gönder';
// / 'Forgot your password?'
$GuiAuthText13 = 'Parolanızı mı unuttunuz?';
// / 'Have a code?'
$GuiAuthText14 = 'Kodunuz var mı?';
// / 'Back to sign in'
$GuiAuthText15 = 'Oturum açmaya dön';
// / 'Continue without signing in'
$GuiAuthText16 = 'Oturum açmadan devam et';
// / 'Signed in as'
$GuiAuthText17 = 'Oturum açan:';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = 'Bu sunucuda şu anda oturum açılamıyor.';
// / 'Confirm'
$GuiAuthText19 = 'Onayla';
// / 'Send a code'
$GuiAuthText20 = 'Kod gönder';
// / 'Change password'
$GuiAuthText21 = 'Parolayı değiştir';
// / 'The username or password is incorrect.'
$GuiAuthText22 = 'Kullanıcı adı veya parola yanlış.';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = 'Çok fazla deneme. Lütfen birkaç dakika bekleyip yeniden deneyin.';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = 'Önce hesabınızı size e-postayla gönderdiğimiz kodla onaylayın.';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = 'Bu hesap oturum açamaz. Yöneticiye başvurun.';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = 'Burada yeni hesap oluşturulamaz. Yöneticiye başvurun.';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = 'Kullanıcı adı 3 ile 64 arasında harf, rakam, nokta, tire veya alt çizgiden oluşur ve bir harf ya da rakamla başlar.';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = 'Bu kullanıcı adı alınmış. Başka bir tane seçin.';
// / 'That email address cannot be used.'
$GuiAuthText29 = 'Bu e-posta adresi kullanılamaz.';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = 'Bir parolanın en az karakter sayısı:';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = 'Hesabınız oluşturuldu. Onaylamanız için size e-postayla bir kod gönderdik.';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = 'Hesabınız oluşturuldu, ancak bu sunucu kodunuzu e-postayla gönderemedi. Yöneticiye başvurun.';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = 'Hesabınız oluşturuldu. Artık oturum açabilirsiniz.';
// / 'That code is not right.'
$GuiAuthText34 = 'Bu kod doğru değil.';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = 'Bu kod artık kullanılamaz. Yeni bir kod isteyin.';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = 'Hesabınız onaylandı. Artık oturum açabilirsiniz.';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = 'Bu hesap onay bekliyorsa yeni bir kod yolda.';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = 'Bu hesap varsa, e-posta adresine bir kod gönderiliyor.';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = 'Parolanız değiştirildi. Artık oturum açabilirsiniz.';
// / 'You have been signed out.'
$GuiAuthText40 = 'Oturumunuz kapatıldı.';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = 'Oturumunuz başka bir yerde kullanıldığı için kapatıldı.';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = 'Sunucu yanıt vermedi. Lütfen yeniden deneyin.';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = 'Bu sunucuda hesap kurtarma kullanılamıyor.';
// / 'Delete my files'
$GuiAuthText44 = 'Dosyalarımı sil';
// / 'Never'
$GuiAuthText45 = 'Asla';
// / 'After 1 hour'
$GuiAuthText46 = '1 saat sonra';
// / 'After 1 day'
$GuiAuthText47 = '1 gün sonra';
// / 'After 1 week'
$GuiAuthText48 = '1 hafta sonra';
// / 'After 30 days'
$GuiAuthText49 = '30 gün sonra';
// / 'Save'
$GuiAuthText50 = 'Kaydet';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = 'Bir dosya, bu kadar süre değişmeden kaldığında silinir.';
// / 'Saved.'
$GuiAuthText52 = 'Kaydedildi.';
// / 'It could not be saved.'
$GuiAuthText53 = 'Kaydedilemedi.';
// / -----------------------------------------------------------------------------------