<?php
// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRConvert2, Copyright on 5/12/2026 by Justin Grimes, www.github.com/zelon88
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
// / v3.8.2.
// / The files in this UI were submitted by Github user hernandito in Issue #85. Thank you!
// / https://github.com/hernandito
// / This file contains language specific GUI elements to be displayed at the top of pages.
// / This file was created by Github user hernandito as part of his forked repo, available 
// / at https://github.com/hernandito/HRConvert2/tree/master. Thank you, hernandito!
// /
// / HARDWARE REQUIREMENTS ...
// / This application requires at least a Raspberry Pi Model B+ or greater.
// / This application will run on just about any x86 or x64 computer.
// /
// / DEPENDENCY REQUIREMENTS ...
// / The authoritative list of dependencies is Resources/Contract/depends.php & nothing else.
// / Run  php convertCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set a flag to tell that the UI has been displayed.
$HeaderDisplayed = TRUE;
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die('ERROR!!! HRConvert2-2, This file cannot process your request! Please submit your file to convertCore.php instead!');
// / Set required resource file related variables.
$FaviconPath = $GuiImageDir.'favicon.ico';
$JqueryPath = $GuiJSDir.'jquery-4.0.0.min.js';
$JsLibraryPath = $GuiJSDir.'HRC2-Functions.js';
$WorkflowsJsPath = $GuiJSDir.'HRC2-Workflows.js';
$DropzonePath = $GuiJSDir.'dropzone.js';
$StylesheetPath = $GuiCSSDir.'HRConvert2.css';
$DropzoneStylesheetPath = $GuiCSSDir.'dropzone.css';
// / -----------------------------------------------------------------------------------
// / A page is generated every request. The files beside it are CACHED for as long as a
// / browser likes. Those two facts DISAGREE every time either file is edited.
// /
// / An interface page carries values & calls into the script library for behaviour, so a
// / new page running against an old cached library is a new caller talking to functions
// / that do not exist yet. That does not degrade. It throws on the first call & the
// / interface stops, & the page looks broken to a user who did nothing wrong. An ordinary
// / reload does not fix it either, because a reload revalidates the document & keeps
// / serving the script from cache.
// /
// / Appending the file's modification time gives the file a NEW URL the moment its
// / contents change & the same URL for as long as they do not. A browser therefore
// / refetches exactly when there is something new to fetch & caches normally otherwise.
// / This is the whole fix for that class of fault. No cache clearing, no version to
// / remember to bump by hand, & nothing to explain to whoever installs this next.
// /
// / Only the files this project edits are stamped. jQuery & Dropzone are third party & are
// / replaced by swapping the file for a differently named one.
// / A missing file is left alone so that a broken path still reports as a plain 404
// / rather than as a 404 with a confusing query string attached to it.
if (file_exists($JsLibraryPath)) $JsLibraryPath .= '?v='.filemtime($JsLibraryPath);
if (file_exists($WorkflowsJsPath)) $WorkflowsJsPath .= '?v='.filemtime($WorkflowsJsPath);
if (file_exists($StylesheetPath)) $StylesheetPath .= '?v='.filemtime($StylesheetPath);
// / The page names its language, from v4.4.6, so a screen reader reads it in that language's voice & a browser offers to translate
// / it only where the reader's own differs. The pack's folder is named by its language's code, as each choice in the settings is.
// / -----------------------------------------------------------------------------------
?>
<html lang='<?php echo htmlspecialchars((string)$LanguageToUse, ENT_QUOTES, 'UTF-8'); ?>' dir='<?php echo $GUIDirection; ?>'>
  <head>
    <meta charset="UTF-8">
    <link rel='shortcut icon' href='<?php echo $FaviconPath; ?>'/>
    <link rel='stylesheet' href='<?php echo $DropzoneStylesheetPath; ?>'/>
    <link rel='stylesheet' href='<?php echo $StylesheetPath; ?>'/>
    <?php // / The words the drop zone shows are a pack's, so they are written as a JSON string, from v4.4.6, & an apostrophe in them cannot
          // / end the script. Until then they were written between single quotes. ?>
    <script type='text/javascript'>var dropzoneText = <?php echo json_encode((string)$GuiHeaderText1, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>;</script>
    <script type='text/javascript' src='<?php echo $JsLibraryPath; ?>'></script>
    <?php
    // / The Workflows library is loaded only where workflows are on, & does nothing until a page configures it.
    if ($EnableWorkflows) { ?>
    <script type='text/javascript' src='<?php echo $WorkflowsJsPath; ?>'></script>
    <?php } ?>
    <?php
    // / The sign in library is loaded only where accounts are on, & does nothing until the footer starts it.
    // / It is stamped with its modification time, as the other libraries this project edits are, so an edited copy is fetched at once.
    $signInJsPath = $GuiJSDir.'HRC2-SignIn.js';
    if (file_exists($signInJsPath)) $signInJsPath .= '?v='.filemtime($signInJsPath);
    if (isset($EnginePageState) && is_array($EnginePageState) && !empty($EnginePageState['Enabled'])) { ?>
    <script type='text/javascript' src='<?php echo htmlspecialchars($signInJsPath, ENT_QUOTES, 'UTF-8'); ?>'></script>
    <?php }
    $signInJsPath = NULL;
    unset($signInJsPath); ?>
    <script type='text/javascript' src='<?php echo $DropzonePath; ?>'></script>
    <style>
      body {
        font-family: <?php echo $Font; ?>; }
        <?php if (isset($ButtonCode)) echo $ButtonCode; ?>
    </style>
    <?php
    // / The dropdown arrow is placed by the LANGUAGE PACK, which knows its own reading
    // / direction. This rule comes after the stylesheets on purpose, so the cascade puts
    // / the arrow at the end of the control a reader of this language finishes on.
    // / It overrides only the POSITION. The image, the size & the colour behind it stay as
    // / the colour scheme set them, & a shorthand here would silently discard all three.
    // / A pack that sets nothing falls back to the left to right position rather than
    // / emitting an empty value, because a malformed shorthand is dropped whole by every
    // / browser & would take the arrow & its background with it.
    ?>
    <style type='text/css'>select { background-position: <?php echo (isset($SelectArrowSide) && trim((string)$SelectArrowSide) !== '') ? htmlspecialchars($SelectArrowSide, ENT_QUOTES, 'UTF-8') : '96%'; ?> center; }</style>
    <title><?php echo htmlspecialchars($ApplicationName.' - '.$ApplicationTitle, ENT_QUOTES, 'UTF-8'); ?></title>
  </head>