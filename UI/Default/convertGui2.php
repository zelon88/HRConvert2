<?php
// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRConvert2, Copyright on 8/28/2026 by Justin Grimes, www.github.com/zelon88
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
// / v3.8.3.
// / The files in this UI were submitted by Github user hernandito in Issue #85. Thank you!
// / https://github.com/hernandito
// / This file contains the default UI for the application.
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
$UIDisplayed = TRUE;
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die('ERROR!!! HRConvert2-2, This file cannot process your request! Please submit your file to convertCore.php instead!');
// / Assign temporary variables.
$gui2AudArr = $gui2VidArr = $gui2StreamArr = $gui2DocArr = $gui2SpreadArr = $gui2PresArr = $gui2ArchArr = $gui2ImaArr = $gui2ModArr = $gui2SubArr = $gui2DraArr = $gui2OcrArr = $gui2XpsArr = $gui2ScadArr = $gui2SvgArr = $gui2ScadArr = $gui2EbookArr = $gui2LatexArr = $gui2DataArr = $gui2TraceArr = $gui2EmailArr = $gui2MarkupArr = $gui2GraphArr = array();
$selectorBase = 'convertCore.php?';
// / The bar at the top of the card is taskbar.php's, & it is told which page it is on.
$taskbarPage = 'files';
// / The scan panel draws a button only for a scanner this server has, & All only where it
// / has both. The core decides what is offered. This only decides what to draw.
$gui2ScanCore = in_array('scancore', $OfferedScanners, TRUE);
$gui2ScanClam = in_array('clamav', $OfferedScanners, TRUE);
$gui2ScanBoth = ($gui2ScanCore && $gui2ScanClam);
// / -----------------------------------------------------------------------------------
// / Carry the page state so a selection returns to the page the user was already on.
// /
// / $ShowFiles, $FileListOnly & $NoGui arrive from the core & are not read here.
// / verifyGlobals reads every superglobal this application accepts & buildGUI hands the
// / result to an interface as an ordinary variable. An interface that read $_GET for
// / itself would be defining API surface, which is not an interface's to define, & a
// / second interface reading a different parameter is how two GUIs stop agreeing about
// / what the application accepts.
// /
// / redeclare() rather than .= on every one of these. Appending in place leaves the old
// / string in the register underneath the new one, which is the whole thing
// / ABOUT_DEFENSIVE_MEMORY_MANAGEMENT exists to prevent. redeclare shreds the old value
// / before the new one is written.
if ($ShowFiles) redeclare($selectorBase, $selectorBase.'showFiles=1&');
// / A link inside the frame must keep the frame, or a language change loads the bare list
// / into the whole window instead of back into the panel it came from.
if ($FileListOnly) redeclare($selectorBase, $selectorBase.'fileListOnly=1&');
if ($NoGui) redeclare($selectorBase, $selectorBase.'noGui=TRUE&');
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The taskbar's buttons CARRY the session. They do not navigate the browser.
// /
// / Which page the core renders is decided by showFiles, & showFiles is read from GET
// / only. The session is carried by the token pair, & the token pair is read from POST
// / only. So a control that changes page while staying in the session is a form POST that
// / carries the tokens in its body & names the destination in its query string. That is
// / the same shape the settings' choices already use & is the only shape that works.
// /
// / window.history.back() did not do that. The page it returns to was itself the result of
// / a POST, so a browser either refuses to replay it, asks the user to confirm a
// / resubmission, or serves a cached copy carrying whatever tokens it was rendered with.
// / A user who landed on the upload page that way had no reliable way back to the files
// / they had already uploaded.
// / location.reload(true) had the same problem for the same reason.
// /
// / The current interface, language & colour ride along in the query string. A control
// / that dropped them would silently reset the user to the configured defaults, which
// / reads as the application forgetting the settings they just chose.
$sessionParams = '';
if ($NoGui) redeclare($sessionParams, $sessionParams.'noGui=TRUE&');
redeclare($sessionParams, $sessionParams.'gui='.$GuiToUse.'&language='.$LanguageToUse.'&color='.$ColorToUse);
// / The sort order rides along in a part of its own, so a sort control can name a different one beside everything else.
// / The core has already checked it, so it is always one of the codes the core understands.
$sortParams = '&sort='.rawurlencode((string)$SortToUse);
// / No showFiles, so the core renders the upload page & the session stays alive.
$backURL = 'convertCore.php?'.$sessionParams.$sortParams;
// / showFiles, so the core renders this page again. Never fileListOnly. That asks for a
// / fragment, & a fragment loaded into the whole window is a page with no header, no
// / footer & no script library.
$refreshURL = 'convertCore.php?showFiles=1&'.$sessionParams.$sortParams;
// / -----------------------------------------------------------------------------------
?>
        <?php if (!$FileListOnly) {
          // / A fragment opens no body & loads NO library.
          // / <body> belongs to the document & footer.php is what closes it. A fragment
          // / loads neither header nor footer, so opening a body here left an unclosed one
          // / inside the div the fragment gets injected into.
          // / The script tag was worse. $JqueryPath is assigned by header.php, which a
          // / fragment never loads, so a fragment emitted src='' & an EMPTY src resolves to
          // / the CURRENT PAGE. Every list refresh therefore had the browser fetch
          // / convertCore.php again & try to parse the returned HTML as javascript, which
          // / throws Unexpected token '<' & burns a whole extra core request doing it.
          // / The page that receives a fragment has already loaded jQuery. ?>
  <body>
    <script type='text/javascript' src='<?php echo $JqueryPath; ?>'></script>
        <?php
          // / The helper is defined ONCE, by the page, & never by a fragment.
          // / A fragment is injected INTO the page that already defines this. Sending a
          // / second copy redefines the object mid flight & re-runs its ready handler,
          // / which fetches the fragment again. That is a request loop, & every pass
          // / replaced the list & destroyed the click handlers the previous pass had just
          // / registered. The per file panels below still carry their own handlers, which
          // / is correct, because those belong to the markup being injected. ?>
        <script type='text/javascript'>
          // / THE PAGE SUPPLIES VALUES. HRC2-Functions.js SUPPLIES BEHAVIOUR.
          // / Everything below is something only PHP can know. A session token, a path
          // / built from a session hash, or a string from the language pack. No
          // / behaviour is written into this page & none should be added here.
          if (typeof HRC2 === 'undefined' || typeof HRC2.configure !== 'function') {
            if (window.console && window.console.error) window.console.error('HRConvert2. HRC2-Functions.js did not load, or is an older copy without configure(). The interface cannot run. Reload with a cleared cache.');
          } else {
            HRC2.configure(<?php echo json_encode(array(
              'tokens' => array('Token1' => (string)$Token1, 'Token2' => (string)$Token2),
              'dataPath' => 'DATA/'.$SesHash3.'/',
              'failureText' => $Gui2Text71,
              'scanFailureText' => $Gui2Text72,
              'operationFailedText' => $Gui2Text74,
              'clipboardUnsupportedText' => $GuiFunctionsText1,
              // / The file list is fetched by a SEPARATE request, so it has to be told the
              // / interface, language & colour as well. Without them the core answers with
              // / the configured defaults & the list returns in the wrong language, wearing
              // / the wrong colours, inside a page that is using the ones the user chose.
              // / fileListOnly asks for the fragment. showFiles is what selects this
              // / interface rather than the upload page.
              'fileListURL' => 'convertCore.php?showFiles=1&fileListOnly=1&'.$sessionParams.$sortParams,
              // / The core refuses some operations BEFORE attempting them & reports that
              // / refusal by printing an alert string with no error tag on it. A reply
              // / carrying one of these is a failure even though nothing in it is tagged.
              'failureStrings' => array($Alert3),
              // / What Identify writes into a panel in words, & what it says when it fails.
              'identifyText' => array('yes' => $Gui2Text100, 'no' => $Gui2Text101, 'unknown' => $Gui2Text102, 'failure' => $Gui2Text103),
              // / What the selection bar says, & what a control says when it acts on the selected files.
              'selectionText' => array('selected' => $Gui2Text113, 'usable' => $Gui2Text137, 'deleteCount' => $Gui2Text218, 'renameCount' => $Gui2Text219, 'mergeNeeds' => $Gui2Text216),
              // / What the page tells a user where a second choice made a file, & the words for what it may lack, from v4.4.9.
              'secondChoiceText' => array('lacks' => $Gui2Text261, 'differs' => $Gui2Text262, 'words' => array('animation' => $Gui2Text263)))); ?>);
            $(document).ready(function () { HRC2.init(); });
          }
        </script>
        <?php } // / End of the helper, which a fragment never carries. ?>

    <?php if (!$FileListOnly) { // / Skipped when only the file list is wanted. ?>
    <?php
    // / The card takes its colour from the scheme, through .file-list-card in
    // / styleCore.php. It was a hardcoded white on every scheme, which reads as a card
    // / on the grey blue page & as an unfinished rectangle on the coloured ones.
    ?>
<div class='file-list-card' style= 'margin: 20px; width: 500px; margin-left:auto; margin-right:auto; padding: 20px; border-radius: 12px; -webkit-box-shadow: 1px 1px 5px 1px rgba(0,0,0,.2);
box-shadow: 1px 1px 5px 5px rgba(0,0,0,.3);'>
      <?php // / THE BAR AT THE TOP OF THE CARD IS taskbar.php's, as the upload page's is.
            // / It holds Back, Refresh, Workflows, the settings & Sign in, & the panels the settings & a signed in name open.
            // / Workflows opens its panels below, beside the list they work on. The bar posts to the addresses set above.
            require($GuiTaskbarFile); ?>
      <?php
      // / The logo returns to this page carrying the language, colour & interface,
      // / unless --Logo URL-- names somewhere else. This application has no navigation,
      // / so a logo that leaves takes the session & the user's files with it.
      // / verifyInputs computes the address. Nothing is decided here.
      ?>
      <?php if (!$NoGui) { ?><h1><a href='<?php echo htmlspecialchars($ResolvedLogoURL, ENT_QUOTES, 'UTF-8'); ?>'><img src='<?php echo $GuiImageDir; ?>convert-banner.png' alt='<?php echo htmlspecialchars($ApplicationName, ENT_QUOTES, 'UTF-8'); ?>' style='max-height:72px; margin-right: 10px;'/></a><?php //echo $ApplicationName; ?></h1>
     <hr style="border: 1px solid #eeeeee;"/><?php } ?>
     <b><?php echo $Gui2Text1; ?></b><br>
     <?php echo $Gui2Text30; ?>
      <?php echo $Gui2Text31; ?><p>
   
    <div id='compressAll' style='max-width:<?php echo $GuiWidth; ?>; margin-left:auto; margin-right:auto; text-align:center;'>
      <?php
      // / The Workflows panel. HRC2-Workflows.js is its behaviour, & this page supplies its words & the places it draws.
      // / It opens as panels, with no divider before or after it & no heading repeating the button that opened it.
      // / The Pipelines panel, the box that runs the workflow & the Status panel stay where they are, & are framed to say so.
      // / The boxes between them are the files & each step, which come & go, & whichever needs attention next is highlighted.
      // / The boxes stay hidden, & the Status panel says workflows are unavailable, until the library has drawn them.
      // / So a page whose library did not load still says something true, & so does a server without the Workflow Core.
      // / A pattern is code in any language, so the box it is typed into reads left to right.
      // / Where the builder is on, the Pipelines panel offers a tab for the library & one for each operation, & the workflow's box becomes a box for each step.
      // / The box that runs them is split, & its add button adds a step to its left. The library draws the tabs, the steps & their options.
      // / Beneath the workflow's name an administrator's page is offered a staging box, from v4.2.2, which the library draws only where the server allows it.
      // / Its preview button asks which files each step would take, & the Status panel shows the answer, as it shows the question a workflow that deletes asks first.
      // / Each of its buttons is named beside it where the box has the room, & the name is a label, so pressing it presses the button.
      // / The Status panel says whether a workflow is running, how far it has got & how it ended, & a page loaded again while one runs draws it there.
      if ($EnableWorkflows) { ?>
      <div id='hrc2Workflows' class='hrc2-workflows' style='display:none;'>
        <div id='hrc2WfPipelines' class='hrc2-panel hrc2-wf-pipelines' hidden>
          <p class='hrc2-wf-label'><?php echo $Gui2Text161; ?></p>
          <div id='hrc2WfTabs' class='hrc2-wf-tabs' role='tablist' aria-label='<?php echo htmlspecialchars($Gui2Text161, ENT_QUOTES, 'UTF-8'); ?>'></div>
          <div id='hrc2WfTabPanel' class='hrc2-wf-tab-panel' role='tabpanel'></div>
          <div id='hrc2WfTools' class='hrc2-wf-tools'></div>
          <div id='hrc2WfStage' class='hrc2-wf-stage' hidden></div>
        </div>
        <div id='hrc2WfBoxes' class='hrc2-wf-boxes' hidden>
          <div id='hrc2WfFilesBox' class='hrc2-wf-box'>
            <p class='hrc2-wf-label hrc2-wf-head'><?php echo $Gui2Text129; ?></p>
            <div id='hrc2WfFiles' class='hrc2-wf-files'></div>
            <label class='hrc2-wf-pattern'><?php echo $Gui2Text131; ?><input type='text' id='hrc2WfPattern' name='hrc2WfPattern' dir='ltr' placeholder='*.jpg' title='<?php echo htmlspecialchars($Gui2Text132, ENT_QUOTES, 'UTF-8'); ?>' autocomplete='off' spellcheck='false'></label>
          </div>
          <div id='hrc2WfPickBox' class='hrc2-wf-box'>
            <p class='hrc2-wf-label hrc2-wf-head'><label for='hrc2WfSelect'><?php echo $Gui2Text133; ?></label></p>
            <select id='hrc2WfSelect' name='hrc2WfSelect' class='hrc2-wf-select'></select>
            <div id='hrc2WfAbout' class='hrc2-wf-about'></div>
          </div>
          <div id='hrc2WfRunBox' class='hrc2-panel hrc2-wf-run-box'>
            <div class='hrc2-wf-run-actions'>
              <button type='button' id='hrc2WfAdd' name='hrc2WfAdd' class='hrc2-wf-add' title='<?php echo htmlspecialchars($Gui2Text165, ENT_QUOTES, 'UTF-8'); ?>' aria-label='<?php echo htmlspecialchars($Gui2Text165, ENT_QUOTES, 'UTF-8'); ?>' aria-haspopup='menu' aria-expanded='false' aria-controls='hrc2WfAddMenu' hidden>+</button>
              <label for='hrc2WfAdd' class='hrc2-wf-caption'><?php echo $Gui2Text165; ?></label>
              <button type='button' id='hrc2WfPreview' name='hrc2WfPreview' class='hrc2-wf-preview' title='<?php echo htmlspecialchars($Gui2Text223, ENT_QUOTES, 'UTF-8'); ?>' aria-label='<?php echo htmlspecialchars($Gui2Text223, ENT_QUOTES, 'UTF-8'); ?>' disabled>&#9673;</button>
              <label for='hrc2WfPreview' class='hrc2-wf-caption'><?php echo $Gui2Text223; ?></label>
              <button type='button' id='hrc2WfRun' name='hrc2WfRun' class='hrc2-wf-run' title='<?php echo htmlspecialchars($Gui2Text135, ENT_QUOTES, 'UTF-8'); ?>' aria-label='<?php echo htmlspecialchars($Gui2Text135, ENT_QUOTES, 'UTF-8'); ?>' disabled>&#9654;</button>
              <label for='hrc2WfRun' class='hrc2-wf-caption'><?php echo $Gui2Text135; ?></label>
              <button type='button' id='hrc2WfStop' name='hrc2WfStop' class='hrc2-wf-stop' title='<?php echo htmlspecialchars($Gui2Text136, ENT_QUOTES, 'UTF-8'); ?>' aria-label='<?php echo htmlspecialchars($Gui2Text136, ENT_QUOTES, 'UTF-8'); ?>' hidden>&#9632;</button>
              <label for='hrc2WfStop' class='hrc2-wf-caption'><?php echo $Gui2Text136; ?></label>
            </div>
            <div id='hrc2WfAddMenu' class='hrc2-wf-add-menu' role='menu' hidden>
              <button type='button' role='menuitem' data-hrc2-add='pipeline'><?php echo $Gui2Text163; ?></button>
              <button type='button' role='menuitem' data-hrc2-add='files'><?php echo $Gui2Text164; ?></button>
            </div>
          </div>
        </div>
        <div id='hrc2WfStatusBox' class='hrc2-panel hrc2-wf-status-box'>
          <p class='hrc2-wf-label hrc2-wf-head'><?php echo $Gui2Text189; ?></p>
          <div id='hrc2WfStatus' class='hrc2-wf-status' role='status' aria-live='polite'><p><?php echo $Gui2Text146; ?></p></div>
        </div>
        <script type='text/javascript'>
          HRC2.startWorkflows(<?php echo json_encode(array(
            'builder' => ($EnableWorkflowBuilder === TRUE), 'importExport' => ($EnableWorkflowImportExport === TRUE),
            // / The page's language, & every language this server offers as a code & its name in itself, for an administrator's descriptions of a staged workflow.
            'language' => (string)$LanguageToUse, 'languages' => array_map(NULL, array_map('strval', array_keys((array)$SupportedLanguages)), array_map('strval', array_values((array)$SupportedLanguages))),
            'text' => array('selected' => $Gui2Text113, 'pickFiles' => $Gui2Text130, 'choose' => $Gui2Text134, 'usable' => $Gui2Text137, 'step' => $Gui2Text138, 'file' => $Gui2Text139,
              'waiting' => $Gui2Text140, 'starting' => $Gui2Text141, 'finished' => $Gui2Text142, 'stopping' => $Gui2Text143, 'stopped' => $Gui2Text144, 'made' => $Gui2Text145,
              'running' => $Gui2Text190, 'idle' => $Gui2Text191,
              'unavailable' => $Gui2Text146, 'empty' => $Gui2Text147,
              'library' => $Gui2Text220, 'pickPipeline' => $Gui2Text162, 'options' => $Gui2Text166, 'back' => $Gui2Text167, 'remove' => $Gui2Text67,
              'take' => $Gui2Text168, 'selectedFiles' => $Gui2Text169, 'stepFiles' => $Gui2Text170, 'sessionFiles' => $Gui2Text227, 'each' => $Gui2Text171, 'together' => $Gui2Text172,
              'fromSelection' => $Gui2Text221, 'fromStep' => $Gui2Text222, 'preview' => $Gui2Text223, 'previewHeadline' => $Gui2Text224, 'leftOut' => $Gui2Text225, 'nothingTaken' => $Gui2Text226,
              'keeps' => $Gui2Text238, 'suspicious' => $Gui2Text239, 'incomplete' => $Gui2Text240,
              'kinds' => $Gui2Text173, 'extensions' => $Gui2Text174, 'byName' => $Gui2Text131, 'patternHint' => $Gui2Text132, 'smallest' => $Gui2Text175, 'largest' => $Gui2Text176,
              'sortBy' => $Gui2Text104, 'arrival' => $Gui2Text177, 'nameOrder' => $Gui2Text105, 'allFiles' => $Gui2Text178, 'allKind' => $Gui2Text179,
              'name' => $Gui2Text105, 'untitled' => $Gui2Text182, 'newWorkflow' => $Gui2Text183, 'importFile' => $Gui2Text184, 'exportFile' => $Gui2Text185,
              'notWorkflow' => $Gui2Text186, 'unreadable' => $Gui2Text187,
              'stageTick' => $Gui2Text230, 'stageLegend' => $Gui2Text231, 'stageMore' => $Gui2Text232, 'stageButton' => $Gui2Text233,
              'staged' => $Gui2Text234, 'stageReplaces' => $Gui2Text235, 'stageFailed' => $Gui2Text236, 'stageDescriptions' => $Gui2Text237,
              'toFormat' => $Gui2Text197, 'confirmDelete' => $Gui2Text198, 'confirmRun' => $Gui2Text199, 'cancel' => $Gui2Text200, 'confirmDeleteFiles' => $Gui2Text228,
              'refused' => array('disabled' => $Gui2Text146, 'unknown' => $Gui2Text148, 'nothing' => $Gui2Text149, 'files' => $Gui2Text150, 'server' => $Gui2Text151, 'busy' => $Gui2Text152, 'start' => $Gui2Text153, 'builder' => $Gui2Text188, 'invalid' => $Gui2Text186),
              'failed' => array('operation' => $Gui2Text154, 'threat' => $Gui2Text155, 'runtime' => $Gui2Text156, 'files' => $Gui2Text157, 'budget' => $Gui2Text158, 'unavailable' => $Gui2Text159, 'halted' => $Gui2Text160, 'stopped' => $Gui2Text144, 'incomplete' => $Gui2Text229)),
            'operations' => array('Convert' => $Gui2Text14, 'Archive' => $Gui2Text10, 'Extract' => $Gui2Text192, 'OCR' => $Gui2Text12, 'Identify' => $Gui2Text86, 'Scan' => $Gui2Text8, 'Select' => $Gui2Text109,
              'Delete' => $Gui2Text67, 'Rename' => $Gui2Text201, 'StripMetadata' => $Gui2Text206, 'Merge' => $Gui2Text210, 'Split' => $Gui2Text211, 'Preview' => $Gui2Text256),
            'kinds' => array('Document' => $Gui2Text114, 'Spreadsheet' => $Gui2Text115, 'Presentation' => $Gui2Text116, 'Image' => $Gui2Text117, 'Audio' => $Gui2Text118, 'Video' => $Gui2Text119, 'Archive' => $Gui2Text120,
              'Ebook' => $Gui2Text121, 'Model' => $Gui2Text122, 'Drawing' => $Gui2Text123, 'Vector' => $Gui2Text124, 'Subtitle' => $Gui2Text125, 'Scad' => $Gui2Text126, 'Stream' => $Gui2Text127,
              'Data' => $Gui2Text249, 'LaTeX' => $Gui2Text250, 'Email' => $Gui2Text251, 'Markup' => $Gui2Text252, 'Graph' => $Gui2Text255),
            'optionLabels' => array('Extension' => $Gui2Text18, 'Filename' => $Gui2Text17, 'Width' => $Gui2Text180, 'Height' => $Gui2Text181, 'Rotate' => $Gui2Text65, 'Bitrate' => $Gui2Text66,
              'Method' => $Gui2Text39, 'Report' => $Gui2Text97, 'Scanner' => $Gui2Text8, 'Pattern' => $Gui2Text204, 'Renderer' => $Gui2Text260),
            // / A pattern's tokens are named where a pointer rests on its field, as they are in a file's Rename panel.
            'optionHints' => array('Pattern' => $Gui2Text205),
            // / OCR's methods are named as the OCR button names them, & each scanner as the button that scans with it.
            'choiceLabels' => array('Method' => array('0' => $Gui2Text39, '1' => $Gui2Text39.' 1 ('.$Gui2Text40.')', '2' => $Gui2Text39.' 2 ('.$Gui2Text41.')'),
              'Scanner' => array('all' => $Gui2Text37, 'clamav' => $Gui2Text36, 'scancore' => $Gui2Text35)))); ?>);
        </script>
      </div>
      <?php } ?>
    </div>
    <div id='utilityupper' align='center'>
      <?php // / Each status picture carries the words a reader is read in its place, from v4.4.6, from strings every pack holds.
            // / A picture with none was read by its file's name, & was an error to the Nu Html Checker. ?>
      <p><img id='loadingCommandDiv' name='loadingCommandDiv' src='<?php echo $PacmanLoc; ?>' style='max-width:24px; max-height:24px; display:none;' alt='<?php echo htmlspecialchars($Gui2Text140, ENT_QUOTES, 'UTF-8'); ?>'/>
      
      <img id='victoryCommandDiv' name='victoryCommandDiv' src='<?php echo $GuiImageDir; ?>checkmark.png' style='max-width:24px; max-height:24px; display:none;' alt='<?php echo htmlspecialchars($Gui2Text142, ENT_QUOTES, 'UTF-8'); ?>'/>

      <img id='failureCommandDiv' name='failureCommandDiv' src='<?php echo $GuiImageDir; ?>xcircle.png' style='max-width:24px; max-height:24px; display:none;' alt='<?php echo htmlspecialchars($Gui2Text74, ENT_QUOTES, 'UTF-8'); ?>'/></p>

      <a id='downloadTarget' href='about:blank' style='display: none;' download></a>
    </div>
    <br />
    <?php } // / End of the chrome region.
      // / The chrome opens one wrapper, & the full page closes it below the list's frame, before the footer.
      // / In list only mode that wrapper is skipped, so a plain one is opened in its place below, & the end of the list closes it.
      // / So each mode closes every element it opens, & the footer is drawn outside the card on this page as it is on the upload page.
      // / The wrapper was left for the footer to close & the footer never did, so every page ended with an element still open.
      // /
      // / The full page shows the list through a frame, so a conversion can refresh it in
      // / place without reloading the page & losing every panel the user had open. Nothing
      // / about the list itself changes. It is the same markup, loaded through its own
      // / request. In list only mode the frame is not emitted, because that IS the frame.
      if (!$FileListOnly) { ?>
    <!-- / THE FILE LIST IS FETCHED, NOT FRAMED.
       / An iframe cannot POST for itself, so loading one meant building a second way to
       / authenticate a request, & that second way did not work. The tokens either did not
       / arrive or did not survive, every load minted a fresh session, & each fresh session
       / landed in an empty directory it had just created.
       / HRC2.post already sends these tokens on every conversion & has never failed to.
       / Fetching the list through the same call reuses the request shape that is known to
       / work rather than inventing a parallel one to debug.
       / jQuery .html() executes the script blocks in what it injects, which the per file
       / panels depend on, & innerHTML would not. -->
    <?php
    // / A PLAIN container & it stays plain.
    // / The javascript fetches the file list from the server & injects it here, & what
    // / comes back already carries its own panel with its own border.
    // / Styling this as a panel too put a panel inside a panel & drew two borders, one
    // / just inside the other.
    ?>
    <div id='hrc2FileList'></div>
  </div>
    <?php } else {
      // / The else branch stays open through the entire file list & closes at the end of
      // / this file. The list belongs to list only mode. Closing here would end the branch
      // / immediately & print the list on the full page as well as inside the frame. ?>
    <div>
    <?php
    // / The panel takes its colour from the scheme, through .file-list-panel in
    // / styleCore.php, which defines one shade per scheme.
    // / It was a hardcoded cream here, so six of the seven schemes drew a pale panel on a
    // / page of an unrelated colour & the dark scheme drew a bright one.
    // / inherit was tried & was worse. A panel the same colour as the page behind it is not
    // / a panel, it is a border floating in the middle of nothing.
    // / Its frame is the one every panel that stays put is drawn with, from HRConvert2.css.
    ?>
    <div class='file-list-panel' style='max-width:500px; margin-left:auto; margin-right:auto; padding: 8px;'>
      <?php
      // / The list publishes the files it was drawn from, every time it is drawn.
      // / Start Over reads these when pressed, so it empties the files a user can see
      // / rather than the files the page held when it was first drawn.
      // / A name that is not UTF-8 is written with a stand in for what will not encode, from v4.4.6, as the footer writes its strings.
      // / Until then one such name left configure() with nothing, & Start Over with no files.
      ?>
      <script type='text/javascript'>
        HRC2.configure(<?php echo json_encode(array('sessionFiles' => array_values($Files)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>);
      </script>
      <?php
      // / The sort controls. Each one is a form submission, as the selector's are, because the
      // / session's tokens travel in a POST body & the order travels in the address.
      // / The order in force turns around when it is chosen again, & any other starts the way people
      // / usually want it, by name & by type from A, & by size & by date from the largest & the newest.
      // / The whole page is drawn again, because a list fetched on its own would leave every other
      // / link on the page naming the order it was drawn with.
      $sortCurrentKey = substr((string)$SortToUse, 0, 1);
      $sortCurrentWay = substr((string)$SortToUse, 1, 1);
      $sortChoices = array('1' => $Gui2Text105, '2' => $Gui2Text106, '3' => $Gui2Text107, '4' => $Gui2Text108);
      ?>
      <form id='sortForm' name='sortForm' class='sort-bar' method='post' action='<?php echo htmlspecialchars($refreshURL, ENT_QUOTES, 'UTF-8'); ?>'>
        <input type='hidden' name='Token1' value='<?php echo htmlspecialchars($Token1, ENT_QUOTES, 'UTF-8'); ?>'>
        <input type='hidden' name='Token2' value='<?php echo htmlspecialchars($Token2, ENT_QUOTES, 'UTF-8'); ?>'>
        <span><?php echo $Gui2Text104; ?></span>
        <?php foreach ($sortChoices as $sortKey => $sortLabel) {
          // / A numeric key is an integer to PHP, so it is compared as the string the code is made of.
          $sortIsCurrent = ((string)$sortKey === $sortCurrentKey);
          $sortNextWay = $sortIsCurrent ? (($sortCurrentWay === '2') ? '1' : '2') : (($sortKey === 2 or $sortKey === 3) ? '2' : '1');
          $sortURL = 'convertCore.php?showFiles=1&'.$sessionParams.'&sort='.$sortKey.$sortNextWay; ?>
        <button type='submit' id='sortButton<?php echo $sortKey; ?>' class='sort-button<?php if ($sortIsCurrent) echo ' sort-current'; ?>' formaction='<?php echo htmlspecialchars($sortURL, ENT_QUOTES, 'UTF-8'); ?>'<?php if ($sortIsCurrent) echo " aria-pressed='true'"; ?>><?php echo $sortLabel; ?><?php if ($sortIsCurrent) echo ($sortCurrentWay === '2') ? ' &#9660;' : ' &#9650;'; ?></button>
        <?php } ?>
      </form>
     

      <?php
      // / The selection bar, at the top of the column of boxes.
      // / Its box selects every file, or none when any are selected. The arrow beside it opens a menu that selects all, none, or every file of one kind.
      // / Only the kinds the list holds are offered, in the order the core names them.
      // / HRC2.bindSelection(), called below the list, binds the bar & draws the selection into it.
      $selectKinds = array('Document' => $Gui2Text114, 'Spreadsheet' => $Gui2Text115, 'Presentation' => $Gui2Text116, 'Image' => $Gui2Text117, 'Audio' => $Gui2Text118, 'Video' => $Gui2Text119, 'Archive' => $Gui2Text120,
        'Ebook' => $Gui2Text121, 'Model' => $Gui2Text122, 'Drawing' => $Gui2Text123, 'Vector' => $Gui2Text124, 'Subtitle' => $Gui2Text125, 'Scad' => $Gui2Text126, 'Stream' => $Gui2Text127,
        'Data' => $Gui2Text249, 'LaTeX' => $Gui2Text250, 'Email' => $Gui2Text251, 'Markup' => $Gui2Text252, 'Graph' => $Gui2Text255);
      $selectListed = array();
      $selectRows = 0;
      foreach ($Files as $selectFile) {
        if (!in_array(strtolower(getExtension($ConvertTempDir.'/'.$selectFile)), $Allowed)) continue;
        $selectRows++;
        if (isset($FileDetails[$selectFile]['Kinds'])) foreach ($FileDetails[$selectFile]['Kinds'] as $selectKind) $selectListed[$selectKind] = TRUE; }
      if ($selectRows > 0) { ?>
      <div id='hrc2SelectBar' class='hrc2-select-bar'>
        <label class='hrc2-pick' title='<?php echo htmlspecialchars($Gui2Text110, ENT_QUOTES, 'UTF-8'); ?>'><input type='checkbox' id='hrc2SelectAll' class='hrc2-pick-all' aria-label='<?php echo htmlspecialchars($Gui2Text110, ENT_QUOTES, 'UTF-8'); ?>'><span class='hrc2-pick-mark' aria-hidden='true'></span></label>
        <span id='hrc2SelectMenuWrap' class='hrc2-select-menu-wrap'>
          <button type='button' id='hrc2SelectMenuButton' class='hrc2-select-menu-button' title='<?php echo htmlspecialchars($Gui2Text112, ENT_QUOTES, 'UTF-8'); ?>' aria-label='<?php echo htmlspecialchars($Gui2Text112, ENT_QUOTES, 'UTF-8'); ?>' aria-expanded='false' aria-controls='hrc2SelectMenu'>&#9662;</button>
          <span id='hrc2SelectMenu' class='hrc2-select-menu' hidden>
            <button type='button' data-hrc2-select='all'><?php echo $Gui2Text110; ?></button>
            <?php foreach ($selectKinds as $selectKind => $selectLabel) if (isset($selectListed[$selectKind])) { ?>
            <button type='button' data-hrc2-select='kind:<?php echo $selectKind; ?>'><?php echo $selectLabel; ?></button>
            <?php } ?>
            <button type='button' data-hrc2-select='none'><?php echo $Gui2Text111; ?></button>
          </span>
        </span>
        <span id='hrc2SelectionCount' class='hrc2-selection-count' aria-live='polite'></span>
      </div>
      <?php } ?>

      <?php
      foreach ($Files as $File) {
        $extension = getExtension($ConvertTempDir.'/'.$File);
        $FileNoExt = str_replace($extension, '', $File);
        if (!in_array(strtolower($extension), $Allowed)) continue;
        $ConvertGuiCounter1++;
      ?>

      <?php // / No div or p of the list carries a name from v4.4.6. HTML allows none there, nothing found one by it, & each was an error to the Nu Html Checker. ?>
      <div id='file<?php echo $ConvertGuiCounter1; ?>' style='padding-top: 6px; '>

        <?php
        // / The file's box. It carries the file's name, its row & its kinds, which is all HRC2-Functions.js reads.
        // / The number of its place in the selection is drawn inside it, & it sits first in the row whichever way a language reads.
        ?>
        <label class='hrc2-pick' style='float:<?php echo $GUIAlignment; ?>;' title='<?php echo htmlspecialchars($Gui2Text109.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'><input type='checkbox' class='hrc2-pick-box' data-hrc2-file='<?php echo htmlspecialchars($File, ENT_QUOTES, 'UTF-8'); ?>' data-hrc2-row='<?php echo $ConvertGuiCounter1; ?>' data-hrc2-kinds='<?php echo htmlspecialchars(implode(' ', isset($FileDetails[$File]['Kinds']) ? $FileDetails[$File]['Kinds'] : array()), ENT_QUOTES, 'UTF-8'); ?>' aria-label='<?php echo htmlspecialchars($Gui2Text109.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'><span class='hrc2-pick-mark' aria-hidden='true'></span></label>
        <a style='float:<?php echo $GUIAlignment; ?>;'><strong><?php echo $ConvertGuiCounter1; ?>.</strong> <u style="color: #3d71b3;  font-weight: 700;  font-size: 18px;  text-decoration: none; "><?php echo $File; ?></u>&nbsp;&nbsp;</a>

          <?php // / A file's status pictures carry words as the page's do, from v4.4.6. ?>
          <img id='loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>' name='loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $PacmanLoc; ?>' style='float:<?php echo $GUIAlignment; ?>; max-width:24px; max-height:24px; display:none;' alt='<?php echo htmlspecialchars($Gui2Text140, ENT_QUOTES, 'UTF-8'); ?>'/>

          <img id='victoryCommandDiv<?php echo $ConvertGuiCounter1; ?>' name='victoryCommandDiv<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>checkmark.png' style='float:<?php echo $GUIAlignment; ?>; max-width:24px; max-height:24px; display:none;' alt='<?php echo htmlspecialchars($Gui2Text142, ENT_QUOTES, 'UTF-8'); ?>'/>

          <img id='failureCommandDiv<?php echo $ConvertGuiCounter1; ?>' name='failureCommandDiv<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>xcircle.png' style='float:<?php echo $GUIAlignment; ?>; max-width:24px; max-height:24px; display:none;' alt='<?php echo htmlspecialchars($Gui2Text74, ENT_QUOTES, 'UTF-8'); ?>'/>

        <?php
        // / The size & the time the file changed, which the core read when it drew the list, & what Identify says it is once it has been asked.
        // / Each one is isolated, so a language read from right to left keeps each value whole & puts them in its own order.
        ?>
        <div class='file-details'><?php if (isset($FileDetails[$File]) && $FileDetails[$File]['SizeText'] !== '') echo '<bdi>'.htmlspecialchars($FileDetails[$File]['SizeText'], ENT_QUOTES, 'UTF-8').'</bdi> · <bdi>'.htmlspecialchars($FileDetails[$File]['ModifiedText'], ENT_QUOTES, 'UTF-8').'</bdi>'; ?> <span id='identifySummary<?php echo $ConvertGuiCounter1; ?>' class='identify-summary' dir='auto'></span></div>
        <br>

        <?php // / A file's buttons may run onto a second line where it has many, so the row grows to hold them rather than spilling over the file below it. ?>
        <div id='buttonDiv<?php echo $ConvertGuiCounter1; ?>' style='min-height:45px; display:flow-root;'>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;&nbsp;&nbsp;&nbsp;</a>

          <img id='downloadfilebutton<?php echo $ConvertGuiCounter1; ?>' name='downloadfilebutton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>download.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' onclick='toggle_visibility("loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text5.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text5.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>

          <script type='text/javascript'>
            HRC2.bindDownload('downloadfilebutton<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', <?php echo json_encode($File); ?>);
          </script>

          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='deletefilebutton<?php echo $ConvertGuiCounter1; ?>' name='deletefilebutton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>delete.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("deletefileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("deletefilebutton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("deleteXfilebutton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text67.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text67.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='deleteXfilebutton<?php echo $ConvertGuiCounter1; ?>' name='deleteXfilebutton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("deletefileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("deletefilebutton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("deleteXfilebutton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text68, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text68, ENT_QUOTES, 'UTF-8'); ?>'/>

          <?php if ($OfferedOperations['Rename']) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='renamefileButton<?php echo $ConvertGuiCounter1; ?>' name='renamefileButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>rename.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("renamefileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("renamefileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("renamefileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text201.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text201.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='renamefileXButton<?php echo $ConvertGuiCounter1; ?>' name='renamefileXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("renamefileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("renamefileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("renamefileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text202, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text202, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } ?>

          <?php if ($AllowUserShare) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='sharefilebutton<?php echo $ConvertGuiCounter1; ?>' name='sharefilebutton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>link.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("sharefileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("sharefilebutton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("shareXfilebutton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text6.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text6.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='shareXfilebutton<?php echo $ConvertGuiCounter1; ?>' name='shareXfilebutton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("sharefileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("sharefilebutton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("shareXfilebutton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text7, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text7, ENT_QUOTES, 'UTF-8'); ?>'/>

          <?php } if ($OfferedOperations['Scan']) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='scanfilebutton<?php echo $ConvertGuiCounter1; ?>' name='scanfilebutton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>scan.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("scanfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("scanfilebutton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("scanfileXbutton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text8.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text8.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='scanfileXbutton<?php echo $ConvertGuiCounter1; ?>' name='scanfileXbutton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("scanfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("scanfilebutton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("scanfileXbutton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text9, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text9, ENT_QUOTES, 'UTF-8'); ?>'/>

          <?php } if ($OfferedOperations['Identify']) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='identifyfilebutton<?php echo $ConvertGuiCounter1; ?>' name='identifyfilebutton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>identify.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("identifyOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("identifyfilebutton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("identifyXfilebutton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text86.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text86.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='identifyXfilebutton<?php echo $ConvertGuiCounter1; ?>' name='identifyXfilebutton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("identifyOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("identifyfilebutton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("identifyXfilebutton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text87, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text87, ENT_QUOTES, 'UTF-8'); ?>'/>

          <?php } if ($OfferedOperations['Archive']) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='archfileButton<?php echo $ConvertGuiCounter1; ?>' name='archfileButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>archive.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("archfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("archfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("archfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text10.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text10.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='archfileXButton<?php echo $ConvertGuiCounter1; ?>' name='archfileXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("archfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("archfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("archfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text11, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text11, ENT_QUOTES, 'UTF-8'); ?>'/>

          <?php } if ($OfferedOperations['Extract'] && in_array($extension, $ExtractOperationArray)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='extractfileButton<?php echo $ConvertGuiCounter1; ?>' name='extractfileButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>extract.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("extractfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("extractfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("extractfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text192.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text192.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='extractfileXButton<?php echo $ConvertGuiCounter1; ?>' name='extractfileXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("extractfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("extractfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("extractfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text193, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text193, ENT_QUOTES, 'UTF-8'); ?>'/>

          <?php } if ($OfferedOperations['StripMetadata'] && in_array($extension, $MetadataOperationArray)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='stripfileButton<?php echo $ConvertGuiCounter1; ?>' name='stripfileButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>metadata.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("stripfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("stripfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("stripfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text206.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text206.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='stripfileXButton<?php echo $ConvertGuiCounter1; ?>' name='stripfileXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("stripfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("stripfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("stripfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text207, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text207, ENT_QUOTES, 'UTF-8'); ?>'/>

          <?php } if ($OfferedOperations['Preview'] && in_array($extension, $PreviewOperationArray)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='previewfileButton<?php echo $ConvertGuiCounter1; ?>' name='previewfileButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>photo.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("previewfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("previewfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("previewfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text256.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text256.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='previewfileXButton<?php echo $ConvertGuiCounter1; ?>' name='previewfileXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("previewfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("previewfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("previewfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text257, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text257, ENT_QUOTES, 'UTF-8'); ?>'/>

          <?php } if ($extension === 'pdf' && ($OfferedOperations['Merge'] or $OfferedOperations['Split'])) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          <img id='pagesfileButton<?php echo $ConvertGuiCounter1; ?>' name='pagesfileButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>pages.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("pagesfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("pagesfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("pagesfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text212.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text212.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='pagesfileXButton<?php echo $ConvertGuiCounter1; ?>' name='pagesfileXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("pagesfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("pagesfileButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("pagesfileXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text213, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text213, ENT_QUOTES, 'UTF-8'); ?>'/>

          <?php } if (in_array($extension, $PDFWorkArr) && $OfferedOperations['OCR']) { ?>          
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>
          
          <img id='docscanButton<?php echo $ConvertGuiCounter1; ?>' name='docscanButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>docscan.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("pdfOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("docscanButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("docscanXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text12.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text12.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id="docscanXButton<?php echo $ConvertGuiCounter1; ?>" name="docscanXButton<?php echo $ConvertGuiCounter1; ?>" src='<?php echo $GuiImageDir; ?>x.png' style="float:<?php echo $GUIAlignment; ?>; display:none;" 
           onclick="toggle_visibility('pdfOptionsDiv<?php echo $ConvertGuiCounter1; ?>'); toggle_visibility('docscanButton<?php echo $ConvertGuiCounter1; ?>'); toggle_visibility('docscanXButton<?php echo $ConvertGuiCounter1; ?>');" title='<?php echo htmlspecialchars($Gui2Text13, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text13, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $DearchiveArray) && in_array('Archive', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='archiveButton<?php echo $ConvertGuiCounter1; ?>' name='archiveButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>convert.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("archiveOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); <?php if ($AllowUserURLDownload) { ?>toggle_visibility("urlfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); <?php } ?> toggle_visibility("archiveButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("archiveXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id="archiveXButton<?php echo $ConvertGuiCounter1; ?>" name="archiveXButton<?php echo $ConvertGuiCounter1; ?>" src='<?php echo $GuiImageDir; ?>x.png' style="float:<?php echo $GUIAlignment; ?>; display:none;" 
           onclick="toggle_visibility('archiveOptionsDiv<?php echo $ConvertGuiCounter1; ?>'); <?php if ($AllowUserURLDownload) { ?>toggle_visibility('urlfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>'); <?php } ?> toggle_visibility('archiveButton<?php echo $ConvertGuiCounter1; ?>'); toggle_visibility('archiveXButton<?php echo $ConvertGuiCounter1; ?>');" title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $DocumentInputArray) && in_array('Document', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='documentButton<?php echo $ConvertGuiCounter1; ?>' name='documentButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>document.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("docOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("documentButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("documentXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id="documentXButton<?php echo $ConvertGuiCounter1; ?>" name="documentXButton<?php echo $ConvertGuiCounter1; ?>" src='<?php echo $GuiImageDir; ?>x.png' style="float:<?php echo $GUIAlignment; ?>; display:none;" 
           onclick="toggle_visibility('docOptionsDiv<?php echo $ConvertGuiCounter1; ?>'); toggle_visibility('documentButton<?php echo $ConvertGuiCounter1; ?>'); toggle_visibility('documentXButton<?php echo $ConvertGuiCounter1; ?>');" title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          // / Gated on Ebook, not Document, so it matches the panel it toggles.
          // / An administrator who removed Ebook from $SupportedConversionTypes, which
          // / config.php invites, drew this button with no panel underneath it.
          if (in_array($extension, $EbookInputArray) && in_array('Ebook', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='ebookButton<?php echo $ConvertGuiCounter1; ?>' name='ebookButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>document.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("ebookOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("ebookButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("ebookXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id="ebookXButton<?php echo $ConvertGuiCounter1; ?>" name="ebookXButton<?php echo $ConvertGuiCounter1; ?>" src='<?php echo $GuiImageDir; ?>x.png' style="float:<?php echo $GUIAlignment; ?>; display:none;" 
           onclick="toggle_visibility('ebookOptionsDiv<?php echo $ConvertGuiCounter1; ?>'); toggle_visibility('ebookButton<?php echo $ConvertGuiCounter1; ?>'); toggle_visibility('ebookXButton<?php echo $ConvertGuiCounter1; ?>');" title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $SpreadsheetInputArray) && in_array('Document', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='spreadsheetButton<?php echo $ConvertGuiCounter1; ?>' name='spreadsheetButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>spreadsheet.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("spreadOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("spreadsheetButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("spreadsheetXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id="spreadsheetXButton<?php echo $ConvertGuiCounter1; ?>" name="spreadsheetXButton<?php echo $ConvertGuiCounter1; ?>" src='<?php echo $GuiImageDir; ?>x.png' style="float:<?php echo $GUIAlignment; ?>; display:none;" 
           onclick="toggle_visibility('spreadOptionsDiv<?php echo $ConvertGuiCounter1; ?>'); toggle_visibility('spreadsheetButton<?php echo $ConvertGuiCounter1; ?>'); toggle_visibility('spreadsheetXButton<?php echo $ConvertGuiCounter1; ?>');" title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php }

          if (in_array($extension, $XPSInputArray) && in_array('Document', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='xpsButton<?php echo $ConvertGuiCounter1; ?>' name='xpsButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>document.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("xpsOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("xpsButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("xpsXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='xpsXButton<?php echo $ConvertGuiCounter1; ?>' name='xpsXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("xpsOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("xpsButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("xpsXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php }

          if (in_array($extension, $PresentationInputArray) && in_array('Document', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='presentationButton<?php echo $ConvertGuiCounter1; ?>' name='presentationButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>presentation.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("presentationOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("presentationButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("presentationXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='presentationXButton<?php echo $ConvertGuiCounter1; ?>' name='presentationXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("presentationOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("presentationButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("presentationXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php }

          if (in_array($extension, $ImageInputArray) && in_array('Image', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='imageButton<?php echo $ConvertGuiCounter1; ?>' name='imageButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>photo.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("imageOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("imageButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("imageXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id="imageXButton<?php echo $ConvertGuiCounter1; ?>" name="imageXButton<?php echo $ConvertGuiCounter1; ?>" src='<?php echo $GuiImageDir; ?>x.png' style="float:<?php echo $GUIAlignment; ?>; display:none;" 
           onclick='toggle_visibility("imageOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("imageButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("imageXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php }

          if (in_array($extension, $MediaInputArray) && in_array('Audio', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='mediaButton<?php echo $ConvertGuiCounter1; ?>' name='mediaButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>media.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("audioOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("mediaButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("mediaXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='mediaXButton<?php echo $ConvertGuiCounter1; ?>' name='mediaXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("audioOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("mediaButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("mediaXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $VideoInputArray) && in_array('Video', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='videoButton<?php echo $ConvertGuiCounter1; ?>' name='videoButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>video.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("videoOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("videoButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("videoXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='videoXButton<?php echo $ConvertGuiCounter1; ?>' name='videoXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("videoOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("videoButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("videoXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $StreamArray) && in_array('Stream', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='streamButton<?php echo $ConvertGuiCounter1; ?>' name='streamButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>stream.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("streamOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("streamButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("streamXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='streamXButton<?php echo $ConvertGuiCounter1; ?>' name='streamXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("streamOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("streamButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("streamXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $DrawingInputArray) && in_array('Drawing', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='drawingButton<?php echo $ConvertGuiCounter1; ?>' name='drawingButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>convert.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("drawingOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("drawingButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("drawingXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='drawingXButton<?php echo $ConvertGuiCounter1; ?>' name='drawingXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("drawingOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("drawingButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("drawingXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $SVGInputArray) && in_array('SVG', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='svgButton<?php echo $ConvertGuiCounter1; ?>' name='svgButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>convert.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("svgOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("svgButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("svgXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='svgXButton<?php echo $ConvertGuiCounter1; ?>' name='svgXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("svgOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("svgButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("svgXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $ModelInputArray) && in_array('Model', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='modelButton<?php echo $ConvertGuiCounter1; ?>' name='modelButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>convert.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("modelOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("modelButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("modelXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='modelXButton<?php echo $ConvertGuiCounter1; ?>' name='modelXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("modelOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("modelButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("modelXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $SCADInputArray) && in_array('Scad', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='scadButton<?php echo $ConvertGuiCounter1; ?>' name='scadButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>convert.png' style='float:<?php echo $GUIAlignment; ?>; display:block;'
           onclick='toggle_visibility("scadOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("scadButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("scadXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='scadXButton<?php echo $ConvertGuiCounter1; ?>' name='scadXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;'
           onclick='toggle_visibility("scadOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("scadButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("scadXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php }

          if (in_array($extension, $SubtitleInputArray) && in_array('Subtitle', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='subtitleButton<?php echo $ConvertGuiCounter1; ?>' name='subtitleButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>subtitle.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("subtitleOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("subtitleButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("subtitleXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text14.' '.$File, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='subtitleXButton<?php echo $ConvertGuiCounter1; ?>' name='subtitleXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("subtitleOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("subtitleButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("subtitleXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          // / The five families added in v4.2.5, in the order the core routes them. Each button is named for its panel, because a file a family
          // / shares with Document or Ebook would otherwise show three buttons alike.
          if (in_array($extension, $LaTeXInputArray) && in_array('LaTeX', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='latexButton<?php echo $ConvertGuiCounter1; ?>' name='latexButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>document.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("latexOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("latexButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("latexXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text243, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text243, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='latexXButton<?php echo $ConvertGuiCounter1; ?>' name='latexXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("latexOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("latexButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("latexXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $DataInputArray) && in_array('Data', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='dataButton<?php echo $ConvertGuiCounter1; ?>' name='dataButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>convert.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("dataOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("dataButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("dataXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text241, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text241, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='dataXButton<?php echo $ConvertGuiCounter1; ?>' name='dataXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("dataOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("dataButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("dataXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $TraceInputArray) && in_array('Trace', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='traceButton<?php echo $ConvertGuiCounter1; ?>' name='traceButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>convert.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("traceOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("traceButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("traceXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text244, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text244, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='traceXButton<?php echo $ConvertGuiCounter1; ?>' name='traceXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("traceOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("traceButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("traceXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $EmailInputArray) && in_array('Email', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='emailButton<?php echo $ConvertGuiCounter1; ?>' name='emailButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>document.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("emailOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("emailButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("emailXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text246, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text246, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='emailXButton<?php echo $ConvertGuiCounter1; ?>' name='emailXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("emailOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("emailButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("emailXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $MarkupInputArray) && in_array('Markup', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='markupButton<?php echo $ConvertGuiCounter1; ?>' name='markupButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>document.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("markupOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("markupButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("markupXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text248, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text248, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='markupXButton<?php echo $ConvertGuiCounter1; ?>' name='markupXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("markupOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("markupButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("markupXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } 

          if (in_array($extension, $GraphInputArray) && in_array('Graph', $OfferedConversionTypes)) { ?>
          <a style='float:<?php echo $GUIAlignment; ?>;'>&nbsp;|&nbsp;</a>

          <img id='graphButton<?php echo $ConvertGuiCounter1; ?>' name='graphButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>convert.png' style='float:<?php echo $GUIAlignment; ?>; display:block;' 
           onclick='toggle_visibility("graphOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("graphButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("graphXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text253, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text253, ENT_QUOTES, 'UTF-8'); ?>'/>
          <img id='graphXButton<?php echo $ConvertGuiCounter1; ?>' name='graphXButton<?php echo $ConvertGuiCounter1; ?>' src='<?php echo $GuiImageDir; ?>x.png' style='float:<?php echo $GUIAlignment; ?>; display:none;' 
           onclick='toggle_visibility("graphOptionsDiv<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("graphButton<?php echo $ConvertGuiCounter1; ?>"); toggle_visibility("graphXButton<?php echo $ConvertGuiCounter1; ?>");' title='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars($Gui2Text15, ENT_QUOTES, 'UTF-8'); ?>'/>
          <?php } ?>

        </div>

        <?php if ($OfferedOperations['Archive']) { ?>
        <div id='archfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style='max-width:750px; display:none;'>
          <p style='max-width:500px;'></p>
          <p><strong><?php echo $Gui2Text16; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type='text' id='userarchfilefilename<?php echo $ConvertGuiCounter1; ?>' name='userarchfilefilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='archfileextension<?php echo $ConvertGuiCounter1; ?>' name='archfileextension<?php echo $ConvertGuiCounter1; ?>'> 
            <option value='zip'><?php echo $Gui2Text18; ?></option>
            <?php foreach ($ArchiveOperationArray as $gui2ArchArr) { ?>
            <option value='<?php echo htmlspecialchars($gui2ArchArr, ENT_QUOTES, 'UTF-8'); ?>'><?php echo $gui2ArchArr; ?></option>
            <?php } ?>
          </select></p>
          
          <input type='submit' id='archfileSubmit<?php echo $ConvertGuiCounter1; ?>' name='archfileSubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text51, ENT_QUOTES, 'UTF-8'); ?>' onclick='toggle_visibility("loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>");'>
          <script type='text/javascript'>
            HRC2.bindRun('archfileSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('archive' => $File, 'filesToArchive' => $File)); ?>,
              <?php echo json_encode(array('archextension' => 'archfileextension'.$ConvertGuiCounter1, 'userfilename' => 'userarchfilefilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php } ?>

        <?php if ($OfferedOperations['Extract'] && in_array($extension, $ExtractOperationArray)) {
        // / What an archive holds joins the session, so the list is drawn again & nothing is downloaded.
        // / A selected selection of archives is extracted one after another, as a selected selection is converted.
        ?>
        <div id='extractfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style='max-width:750px; display:none;'>
          <p style='max-width:500px;'></p>
          <p><strong><?php echo $Gui2Text194; ?></strong></p>
          <p><?php echo $Gui2Text195; ?></p>
          <input type='submit' id='extractfileSubmit<?php echo $ConvertGuiCounter1; ?>' name='extractfileSubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text196, ENT_QUOTES, 'UTF-8'); ?>'>
          <script type='text/javascript'>
            HRC2.bindExtract('extractfileSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', <?php echo json_encode($File); ?>);
          </script>
        </div>
        <?php } ?>

        <?php if ($OfferedOperations['StripMetadata'] && in_array($extension, $MetadataOperationArray)) {
        // / A clean copy is made beside the file & downloaded, as a conversion is, & the file itself is kept.
        // / A selected file's button cleans every selected file whose own row offers it, one after another.
        ?>
        <div id='stripfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style='max-width:750px; display:none;'>
          <p style='max-width:500px;'></p>
          <p><strong><?php echo $Gui2Text208; ?></strong></p>
          <p><?php echo $Gui2Text209; ?></p>
          <input type='submit' id='stripfileSubmit<?php echo $ConvertGuiCounter1; ?>' name='stripfileSubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text206, ENT_QUOTES, 'UTF-8'); ?>'>
          <script type='text/javascript'>
            HRC2.bindRun('stripfileSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', <?php echo json_encode(array('filesToStrip' => $File)); ?>, {});
          </script>
        </div>
        <?php } ?>

        <?php if ($OfferedOperations['Preview'] && in_array($extension, $PreviewOperationArray)) {
        // / A picture of the model is drawn beside it & downloaded, as a conversion is, & the model itself is kept, from v4.4.8.
        // / A selected model's button draws every selected model whose own row offers it, one after another.
        // / The format reaches the core as extension & the renderer as method.
        ?>
        <div id='previewfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style='max-width:750px; display:none;'>
          <p style='max-width:500px;'></p>
          <p><strong><?php echo $Gui2Text258; ?></strong></p>
          <p><?php echo $Gui2Text259; ?></p>
          <p><label for='previewrenderer<?php echo $ConvertGuiCounter1; ?>'><?php echo $Gui2Text260; ?></label>
          <select id='previewrenderer<?php echo $ConvertGuiCounter1; ?>' name='previewrenderer<?php echo $ConvertGuiCounter1; ?>'>
            <option value='workbench'>Workbench</option>
            <option value='cycles'>Cycles</option>
          </select>
          <label for='previewextension<?php echo $ConvertGuiCounter1; ?>'><?php echo $Gui2Text18; ?></label>
          <select id='previewextension<?php echo $ConvertGuiCounter1; ?>' name='previewextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value='jpg'>jpg</option>
            <option value='webp'>webp</option>
          </select></p>
          <input type='submit' id='previewfileSubmit<?php echo $ConvertGuiCounter1; ?>' name='previewfileSubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text256, ENT_QUOTES, 'UTF-8'); ?>'>
          <script type='text/javascript'>
            HRC2.bindRun('previewfileSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', <?php echo json_encode(array('filesToPreview' => $File)); ?>,
              <?php echo json_encode(array('extension' => 'previewextension'.$ConvertGuiCounter1, 'method' => 'previewrenderer'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php } ?>

        <?php if ($extension === 'pdf' && ($OfferedOperations['Merge'] or $OfferedOperations['Split'])) {
        // / Merge puts every selected PDF into one, in the order they were selected, & downloads it, as an archive of a selection is.
        // / Split makes a PDF of each page, which stays in the session as what an archive holds does, because a PDF may have a great many pages.
        ?>
        <div id='pagesfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style='max-width:750px; display:none;'>
          <p style='max-width:500px;'></p>
          <?php if ($OfferedOperations['Merge']) { ?>
          <p><strong><?php echo $Gui2Text214; ?></strong></p>
          <p><?php echo $Gui2Text215; ?></p>
          <p><label for='mergefilename<?php echo $ConvertGuiCounter1; ?>'><?php echo $Gui2Text17; ?></label><input type='text' id='mergefilename<?php echo $ConvertGuiCounter1; ?>' name='mergefilename<?php echo $ConvertGuiCounter1; ?>' value='Merged' maxlength='64' dir='auto'></p>
          <p id='mergefileNote<?php echo $ConvertGuiCounter1; ?>' role='status'></p>
          <input type='submit' id='mergefileSubmit<?php echo $ConvertGuiCounter1; ?>' name='mergefileSubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text210, ENT_QUOTES, 'UTF-8'); ?>'>
          <script type='text/javascript'>
            HRC2.bindMerge('mergefileSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', <?php echo json_encode($File); ?>, 'mergefilename<?php echo $ConvertGuiCounter1; ?>', 'mergefileNote<?php echo $ConvertGuiCounter1; ?>');
          </script>
          <?php } if ($OfferedOperations['Split']) { ?>
          <p><strong><?php echo $Gui2Text217; ?></strong></p>
          <input type='submit' id='splitfileSubmit<?php echo $ConvertGuiCounter1; ?>' name='splitfileSubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text211, ENT_QUOTES, 'UTF-8'); ?>'>
          <script type='text/javascript'>
            HRC2.bindRun('splitfileSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', <?php echo json_encode(array('filesToSplit' => $File)); ?>, {}, { download: false });
          </script>
          <?php } ?>
        </div>
        <?php } ?>

        <?php if ($AllowUserShare) { ?>
        <div id='sharefileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:450px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text23; ?></strong></p>
          <p id='sharelinkStatus<?php echo $ConvertGuiCounter1; ?>'><?php echo $Gui2Text24; ?><i><?php echo $Gui2Text25; ?></i></p>
          <p id='shareclipStatus<?php echo $ConvertGuiCounter1; ?>'><?php echo $Gui2Text27; ?><i><?php echo $Gui2Text25; ?></i></p>
          <p id='sharelinkURL<?php echo $ConvertGuiCounter1; ?>'><?php echo $Gui2Text29; ?><i><?php echo $Gui2Text25; ?></i></p>
          <input type="submit" id="sharegeneratebutton<?php echo $ConvertGuiCounter1; ?>" name="sharegeneratebutton<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text32, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <input type="submit" id="sharecopybutton<?php echo $ConvertGuiCounter1; ?>" name="sharecopybutton<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text33, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindShare(<?php echo json_encode(array(
              'generateId' => 'sharegeneratebutton'.$ConvertGuiCounter1,
              'copyId' => 'sharecopybutton'.$ConvertGuiCounter1,
              'suffix' => (string)$ConvertGuiCounter1,
              'fileName' => $File,
              'shareBaseURL' => $FullURL.'/DATA/'.$SesHash3.'/',
              'linkGeneratedHtml' => $Gui2Text24.'<i>'.$Gui2Text26.'</i>',
              'clipCopiedHtml' => $Gui2Text27.'<i>'.$Gui2Text28.'</i>',
              'linkUrlPrefixHtml' => $Gui2Text29,
              'copiedText' => $Gui2Text73)); ?>);
          </script>

        </div>
        <?php } ?>

        <div id='deletefileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text69; ?></strong></p>
          <p id='deletefileNote<?php echo $ConvertGuiCounter1; ?>' role='status'></p>
          <input type='submit' id='confirmdeletefilebutton<?php echo $ConvertGuiCounter1; ?>' name='confirmdeletefilebutton<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text70, ENT_QUOTES, 'UTF-8'); ?>' onclick='toggle_visibility("loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>");'>
          <script type='text/javascript'>
            HRC2.bindDelete('confirmdeletefilebutton<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', <?php echo json_encode($File); ?>, 'deletefileNote<?php echo $ConvertGuiCounter1; ?>', 'deletefilebutton<?php echo $ConvertGuiCounter1; ?>');
          </script>
        </div>

        <?php if ($OfferedOperations['Rename']) {
        // / A file keeps what it holds & its extension, so the list is drawn again & nothing is downloaded.
        // / The field starts with the file's name, without its extension, which a tar.gz has two of.
        // / A selected file's Rename renames every selected file from the one pattern, & its panel says how many.
        ?>
        <div id='renamefileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style='max-width:750px; display:none;'>
          <p style='max-width:500px;'></p>
          <p><strong><?php echo $Gui2Text203; ?></strong></p>
          <p><label for='renamepattern<?php echo $ConvertGuiCounter1; ?>'><?php echo $Gui2Text204; ?></label> <input type='text' id='renamepattern<?php echo $ConvertGuiCounter1; ?>' name='renamepattern<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars((string)preg_replace('/\.(tar\.(?:gz|bz2|xz|zst)|[^.]+)$/i', '', $File), ENT_QUOTES, 'UTF-8'); ?>' maxlength='64' dir='auto'></p>
          <p><?php echo $Gui2Text205; ?></p>
          <p id='renamefileNote<?php echo $ConvertGuiCounter1; ?>' role='status'></p>
          <input type='submit' id='renamefileSubmit<?php echo $ConvertGuiCounter1; ?>' name='renamefileSubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text201, ENT_QUOTES, 'UTF-8'); ?>'>
          <script type='text/javascript'>
            HRC2.bindRename('renamefileSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', <?php echo json_encode($File); ?>, 'renamepattern<?php echo $ConvertGuiCounter1; ?>', 'renamefileNote<?php echo $ConvertGuiCounter1; ?>', 'renamefileButton<?php echo $ConvertGuiCounter1; ?>');
          </script>
        </div>
        <?php } ?>

        <?php if ($OfferedOperations['Scan']) { ?>
        <div id='scanfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text34; ?></strong></p>
          <?php
          // / A scanner gets a button only where this server has it, & All only where it has both.
          if ($gui2ScanCore) { ?>
          <input type="submit" id="scancorebutton<?php echo $ConvertGuiCounter1; ?>" name="scancorebutton<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text35, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <?php } if ($gui2ScanClam) { ?>
          <input type="submit" id="clamscanbutton<?php echo $ConvertGuiCounter1; ?>" name="clamscanbutton<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text36, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <?php } if ($gui2ScanBoth) { ?>
          <input type="submit" id="scanallbutton<?php echo $ConvertGuiCounter1; ?>" name="scanallbutton<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text37, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <?php } ?>
          <script type='text/javascript'>
            <?php $gui2ScanLog = json_encode($ConsolidatedLogFileName); $gui2ScanFile = json_encode($File);
            // / Only a button that was drawn is bound.
            if ($gui2ScanCore) { ?>
            HRC2.bindScan('scancorebutton<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', 'scancore', <?php echo $gui2ScanFile; ?>, <?php echo $gui2ScanLog; ?>);
            <?php } if ($gui2ScanClam) { ?>
            HRC2.bindScan('clamscanbutton<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', 'clamav', <?php echo $gui2ScanFile; ?>, <?php echo $gui2ScanLog; ?>);
            <?php } if ($gui2ScanBoth) { ?>
            HRC2.bindScan('scanallbutton<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>', 'all', <?php echo $gui2ScanFile; ?>, <?php echo $gui2ScanLog; ?>);
            <?php } ?>
          </script>

        </div>
        <?php }

        if ($OfferedOperations['Identify']) {
        // / What Identify read about this file. Opening the panel asks for it once, & the button asks again.
        // / Every value is written into the page as text by the script, & never as markup.
        // / A report is written only when the box is checked, & the name beside it is greyed out until it is.
        ?>
        <div id='identifyOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;" data-identify-file='<?php echo htmlspecialchars($File, ENT_QUOTES, 'UTF-8'); ?>' data-identify-suffix='<?php echo $ConvertGuiCounter1; ?>'>
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text88; ?></strong></p>
          <table class='identify-table'>
            <tr><th><?php echo $Gui2Text89; ?></th><td data-identify-field='Size'>&#8230;</td></tr>
            <tr><th><?php echo $Gui2Text90; ?></th><td data-identify-field='Modified'>&#8230;</td></tr>
            <tr><th><?php echo $Gui2Text91; ?></th><td data-identify-field='Description'>&#8230;</td></tr>
            <tr><th><?php echo $Gui2Text92; ?></th><td data-identify-field='MimeType'>&#8230;</td></tr>
            <tr><th><?php echo $Gui2Text93; ?></th><td data-identify-field='Charset'>&#8230;</td></tr>
            <tr><th><?php echo $Gui2Text94; ?></th><td data-identify-field='ExtensionMatches'>&#8230;</td></tr>
            <tr><th>SHA-256</th><td data-identify-field='SHA256' class='identify-hash'>&#8230;</td></tr>
            <tr><th>SHA-1</th><td data-identify-field='SHA1' class='identify-hash'>&#8230;</td></tr>
            <tr><th>MD5</th><td data-identify-field='MD5' class='identify-hash'>&#8230;</td></tr>
            <tr><th><?php echo $Gui2Text95; ?></th><td data-identify-field='Details' class='identify-lines'>&#8230;</td></tr>
            <tr><th><?php echo $Gui2Text96; ?></th><td data-identify-field='Notes' class='identify-lines'>&#8230;</td></tr>
          </table>
          <p><label><input type='checkbox' id='identifyreport<?php echo $ConvertGuiCounter1; ?>' name='identifyreport<?php echo $ConvertGuiCounter1; ?>'> <?php echo $Gui2Text97; ?></label></p>
          <p><?php echo $Gui2Text17; ?><input type='text' id='identifyfilename<?php echo $ConvertGuiCounter1; ?>' name='identifyfilename<?php echo $ConvertGuiCounter1; ?>' value='User_Identify_Report' disabled></p>
          <input type='submit' id='identifySubmit<?php echo $ConvertGuiCounter1; ?>' name='identifySubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text86, ENT_QUOTES, 'UTF-8'); ?>'>
          <script type='text/javascript'>
            HRC2.bindIdentify(<?php echo json_encode(array('openId' => 'identifyfilebutton'.$ConvertGuiCounter1, 'submitId' => 'identifySubmit'.$ConvertGuiCounter1, 'suffix' => (string)$ConvertGuiCounter1, 'fileName' => $File, 'reportId' => 'identifyreport'.$ConvertGuiCounter1, 'nameId' => 'identifyfilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php }

        if (in_array($extension, $PDFWorkArr) && $OfferedOperations['OCR']) { 
        ?>
        <div id='pdfOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text38; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userpdffilename<?php echo $ConvertGuiCounter1; ?>' name='userpdffilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='pdfmethod<?php echo $ConvertGuiCounter1; ?>' name='pdfmethod<?php echo $ConvertGuiCounter1; ?>'>   
            <option value="0"><?php echo $Gui2Text39; ?></option>  
            <option value="1"><?php echo $Gui2Text39; ?> 1 (<?php echo $Gui2Text40; ?>)</option>
            <option value="2"><?php echo $Gui2Text39; ?> 2 (<?php echo $Gui2Text41; ?>)</option>
          </select>
          <select id='pdfextension<?php echo $ConvertGuiCounter1; ?>' name='pdfextension<?php echo $ConvertGuiCounter1; ?>'>   
            <option value="pdf"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($DocumentOutputArray as $gui2OcrArr) { ?>
            <option value="<?php echo $gui2OcrArr; ?>"><?php echo $gui2OcrArr; ?></option>   
            <?php } ?>
          </select></p>
          <p><input type="submit" id='pdfconvertSubmit<?php echo $ConvertGuiCounter1; ?>' name='pdfconvertSubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text52, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');"></p>
          <script type='text/javascript'>
            HRC2.bindRun('pdfconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('pdfworkSelected' => $File)); ?>,
              <?php echo json_encode(array('method' => 'pdfmethod'.$ConvertGuiCounter1, 'pdfextension' => 'pdfextension'.$ConvertGuiCounter1, 'userpdfconvertfilename' => 'userpdffilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php } 

        // / This gate must MATCH the button that toggles it.
        // / The button above tests $DearchiveArray & this panel tested $ArchiveArray.
        // / config.php ships gz, bz, bz2, vhd, vdi, cbr, cbz, tar.gz & tar.bz2 in the
        // / first & not the second, so those files drew a button that toggled a panel
        // / which had never been emitted. That threw a TypeError & hid the button.
        // / $DearchiveArray is what the input can be READ from & is the correct gate.
        // / $ArchiveArray is what the output can be WRITTEN to & stays the list below.
        if (in_array($extension, $DearchiveArray) && in_array('Archive', $OfferedConversionTypes)) {
        ?>
        <div id='archiveOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text42; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userarchivefilename<?php echo $ConvertGuiCounter1; ?>' name='userarchivefilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='archiveextension<?php echo $ConvertGuiCounter1; ?>' name='archiveextension<?php echo $ConvertGuiCounter1; ?>'> 
            <option value="zip"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($ArchiveArray as $gui2ArchArr) { ?>
            <option value="<?php echo $gui2ArchArr; ?>"><?php echo $gui2ArchArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="archiveconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="archiveconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text53, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('archiveconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Archive')); ?>,
              <?php echo json_encode(array('extension' => 'archiveextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userarchivefilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>

        <?php if ($AllowUserURLDownload) { ?>
        <?php
        // / Fetching a URL into the session. Shown only when an administrator has enabled it,
        // / because this server has no authentication & a server that fetches any address a
        // / stranger names is an open proxy. See --Allow User URL Download-- in config.php.
        // / The address is not sanitized in the browser & is not meant to be. Every check is
        // / applied by the core, which rebuilds the URL & refuses anything that does not
        // / resolve to a publicly routable address.
        ?>
        <div id='urlfileOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo htmlspecialchars($Gui2Text84, ENT_QUOTES, 'UTF-8'); ?></strong></p>
          <p><input type="text" size="60" style="width:100%; max-width:520px; box-sizing:border-box;" id='userURLDownload<?php echo $ConvertGuiCounter1; ?>' name='userURLDownload<?php echo $ConvertGuiCounter1; ?>' value='' placeholder="https://example.com/file.m3u8"></p>
          <input type="submit" id="urlDownloadSubmit<?php echo $ConvertGuiCounter1; ?>" name="urlDownloadSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text85, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('urlDownloadSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array()); ?>,
              <?php echo json_encode(array('userURLDownload' => 'userURLDownload'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php } ?>
        <?php } 

        if (in_array($extension, $DocumentInputArray) && in_array('Document', $OfferedConversionTypes)) {
        ?>
        <div id='docOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text43; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userdocfilename<?php echo $ConvertGuiCounter1; ?>' name='userdocfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='docextension<?php echo $ConvertGuiCounter1; ?>' name='docextension<?php echo $ConvertGuiCounter1; ?>'> 
            <option value="txt"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($DocumentOutputArray as $gui2DocArr) { ?>
            <option value="<?php echo $gui2DocArr; ?>"><?php echo $gui2DocArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="docconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="docconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text54, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('docconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Document')); ?>,
              <?php echo json_encode(array('extension' => 'docextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userdocfilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php }

        if (in_array($extension, $EbookInputArray) && in_array('Ebook', $OfferedConversionTypes)) {
        ?>
        <div id='ebookOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text81; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userebookfilename<?php echo $ConvertGuiCounter1; ?>' name='userebookfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='ebookextension<?php echo $ConvertGuiCounter1; ?>' name='ebookextension<?php echo $ConvertGuiCounter1; ?>'> 
            <option value="epub"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($EbookOutputArray as $gui2EbookArr) { ?>
            <option value="<?php echo $gui2EbookArr; ?>"><?php echo $gui2EbookArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="ebookconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="ebookconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text82, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('ebookconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Ebook')); ?>,
              <?php echo json_encode(array('extension' => 'ebookextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userebookfilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php }

        if (in_array($extension, $SpreadsheetInputArray) && in_array('Document', $OfferedConversionTypes)) {
        ?>
        <div id='spreadOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text44; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userspreadfilename<?php echo $ConvertGuiCounter1; ?>' name='userspreadfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='spreadextension<?php echo $ConvertGuiCounter1; ?>' name='spreadextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="ods"><?php echo $Gui2Text18; ?></option> 
            <?php foreach ($SpreadsheetOutputArray as $gui2SpreadArr) { ?>
            <option value="<?php echo $gui2SpreadArr; ?>"><?php echo $gui2SpreadArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="spreadconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="spreadconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text55, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">        
          <script type='text/javascript'>
            HRC2.bindRun('spreadconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Document')); ?>,
              <?php echo json_encode(array('extension' => 'spreadextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userspreadfilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php }

        if (in_array($extension, $XPSInputArray) && in_array('Document', $OfferedConversionTypes)) {
        ?>
        <div id='xpsOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text78; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userxpsfilename<?php echo $ConvertGuiCounter1; ?>' name='userxpsfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='xpsextension<?php echo $ConvertGuiCounter1; ?>' name='xpsextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="pdf"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($XPSOutputArray as $gui2XpsArr) { ?>
            <option value="<?php echo $gui2XpsArr; ?>"><?php echo $gui2XpsArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="xpsconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="xpsconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text56, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('xpsconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Document')); ?>,
              <?php echo json_encode(array('extension' => 'xpsextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userxpsfilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php }
        if (in_array($extension, $PresentationInputArray) && in_array('Document', $OfferedConversionTypes)) {
        ?>
        <div id='presentationOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text77; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userpresentationfilename<?php echo $ConvertGuiCounter1; ?>' name='userpresentationfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='presentationextension<?php echo $ConvertGuiCounter1; ?>' name='presentationextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="odp"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($PresentationOutputArray as $gui2PresArr) { ?>
            <option value="<?php echo $gui2PresArr; ?>"><?php echo $gui2PresArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="presentationconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="presentationconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text56, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('presentationconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Document')); ?>,
              <?php echo json_encode(array('extension' => 'presentationextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userpresentationfilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php }

        if (in_array($extension, $MediaInputArray) && in_array('Audio', $OfferedConversionTypes)) {
        ?>
        <div id='audioOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text45; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='useraudiofilename<?php echo $ConvertGuiCounter1; ?>' name='useraudiofilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='audioextension<?php echo $ConvertGuiCounter1; ?>' name='audioextension<?php echo $ConvertGuiCounter1; ?>'> 
            <option value="mp3"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($MediaOutputArray as $gui2AudArr) { ?>
            <option value="<?php echo $gui2AudArr; ?>"><?php echo $gui2AudArr; ?></option>
            <?php } ?>
          </select></p>
          <?php // / No box for a number carries a size from v4.4.6. HTML allows one only on a box for text, & a browser drew none. ?>
          <p><?php echo $Gui2Text66; ?><input type="number" id='bitrate<?php echo $ConvertGuiCounter1; ?>' name='bitrate<?php echo $ConvertGuiCounter1; ?>' value="0" min="0" max="100000"></p>
          <input type="submit" id="audioconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="audioconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text57, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('audioconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Audio')); ?>,
              <?php echo json_encode(array('bitrate' => 'bitrate'.$ConvertGuiCounter1, 'extension' => 'audioextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'useraudiofilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php } 

        if (in_array($extension, $VideoInputArray) && in_array('Video', $OfferedConversionTypes)) {
        ?>
        <div id='videoOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text46; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='uservideofilename<?php echo $ConvertGuiCounter1; ?>' name='uservideofilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='videoextension<?php echo $ConvertGuiCounter1; ?>' name='videoextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="mp4"><?php echo $Gui2Text18; ?></option> 
            <?php foreach ($VideoOutputArray as $gui2VidArr) { ?>
            <option value="<?php echo $gui2VidArr; ?>"><?php echo $gui2VidArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="videoconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="videoconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text58, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('videoconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Video')); ?>,
              <?php echo json_encode(array('extension' => 'videoextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'uservideofilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php } 

        if (in_array($extension, $StreamArray) && in_array('Stream', $OfferedConversionTypes)) {
        ?>
        <div id='streamOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text47; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userstreamfilename<?php echo $ConvertGuiCounter1; ?>' name='userstreamfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='streamextension<?php echo $ConvertGuiCounter1; ?>' name='streamextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="mp4"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($StreamOutputArray as $gui2StreamArr) { ?>
            <option value="<?php echo $gui2StreamArr; ?>"><?php echo $gui2StreamArr; ?></option>
            <?php } ?>
          </select></p>
          <?php
          // / An uploaded playlist has no address, so a relative entry inside it resolves
          // / against nothing. A player fetching the same playlist from a website resolves
          // / against the address it fetched it from, & this field is how an operator supplies
          // / that address by hand.
          // / It is OPTIONAL & empty is the normal case. A playlist whose entries carry full
          // / https URLs needs nothing here.
            ?>
          <p><?php echo htmlspecialchars($Gui2Text83, ENT_QUOTES, 'UTF-8'); ?><br>
          <input type="text" size="60" style="width:100%; max-width:520px; box-sizing:border-box;" id='streamBaseURL<?php echo $ConvertGuiCounter1; ?>' name='streamBaseURL<?php echo $ConvertGuiCounter1; ?>' value='' placeholder="https://example.com/hls/master.m3u8"></p>
          <input type="submit" id="streamconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="streamconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text59, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('streamconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Stream')); ?>,
              <?php // / The base address is posted as streamBaseURL, which is the name the core reads. ?>
              <?php echo json_encode(array('extension' => 'streamextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userstreamfilename'.$ConvertGuiCounter1, 'streamBaseURL' => 'streamBaseURL'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php } 

        if (in_array($extension, $ModelInputArray) && in_array('Model', $OfferedConversionTypes)) {
        ?>
        <div id='modelOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text48; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='usermodelfilename<?php echo $ConvertGuiCounter1; ?>' name='usermodelfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='modelextension<?php echo $ConvertGuiCounter1; ?>' name='modelextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="3ds"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($ModelOutputArray as $gui2ModArr) { ?>
            <option value="<?php echo $gui2ModArr; ?>"><?php echo $gui2ModArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="modelconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="modelconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text60, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('modelconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Model')); ?>,
              <?php echo json_encode(array('extension' => 'modelextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'usermodelfilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php } 

        if (in_array($extension, $SCADInputArray) && in_array('Scad', $OfferedConversionTypes)) {
        ?>
        <div id='scadOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text79; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userscadfilename<?php echo $ConvertGuiCounter1; ?>' name='userscadfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='scadextension<?php echo $ConvertGuiCounter1; ?>' name='scadextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="<?php echo htmlspecialchars((string)current(array_diff($SCADOutputArray, array($extension))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($SCADOutputArray as $gui2ScadArr) { ?>
            <option value="<?php echo $gui2ScadArr; ?>"><?php echo $gui2ScadArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="scadconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="scadconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text80, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('scadconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Scad')); ?>,
              <?php echo json_encode(array('extension' => 'scadextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userscadfilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php }

        if (in_array($extension, $SubtitleInputArray) && in_array('Subtitle', $OfferedConversionTypes)) {
        ?>
        <div id='subtitleOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text75; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='usersubtitlefilename<?php echo $ConvertGuiCounter1; ?>' name='usersubtitlefilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='subtitleextension<?php echo $ConvertGuiCounter1; ?>' name='subtitleextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="<?php echo htmlspecialchars((string)current(array_diff($SubtitleOutputArray, array($extension))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($SubtitleOutputArray as $gui2SubArr) { ?>
            <option value="<?php echo $gui2SubArr; ?>"><?php echo $gui2SubArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="subtitleconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="subtitleconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text76, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('subtitleconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Subtitle')); ?>,
              <?php echo json_encode(array('extension' => 'subtitleextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'usersubtitlefilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php } 

        if (in_array($extension, $DrawingInputArray) && in_array('Drawing', $OfferedConversionTypes)) {
        ?>
        <div id='drawingOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text49; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userdrawingfilename<?php echo $ConvertGuiCounter1; ?>' name='userdrawingfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='drawingextension<?php echo $ConvertGuiCounter1; ?>' name='drawingextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="<?php echo htmlspecialchars((string)current(array_diff($DrawingOutputArray, array($extension))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($DrawingOutputArray as $gui2DraArr) { ?>
            <option value="<?php echo $gui2DraArr; ?>"><?php echo $gui2DraArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="drawingconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="drawingconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text61, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">     
          <script type='text/javascript'>
            HRC2.bindRun('drawingconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Drawing')); ?>,
              <?php echo json_encode(array('extension' => 'drawingextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userdrawingfilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php } 

        if (in_array($extension, $SVGInputArray) && in_array('SVG', $OfferedConversionTypes)) {
        ?>
        <div id='svgOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text49; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='svgfilename<?php echo $ConvertGuiCounter1; ?>' name='usersvgfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='svgextension<?php echo $ConvertGuiCounter1; ?>' name='svgextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="png"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($SVGOutputArray as $gui2SvgArr) { ?>
            <option value="<?php echo $gui2SvgArr; ?>"><?php echo $gui2SvgArr; ?></option>
            <?php } ?>
          </select></p>
          <p><?php echo $Gui2Text64; ?></p>
          <p><input type="number" value="0" id='width<?php echo $ConvertGuiCounter1; ?>' name='width<?php echo $ConvertGuiCounter1; ?>' min="0" max="10000"> X <input type="number" value="0" id="height<?php echo $ConvertGuiCounter1; ?>" name="height<?php echo $ConvertGuiCounter1; ?>" min="0"  max="10000"></p> 
          <input type="submit" id="svgconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="svgconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text61, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">     
          <script type='text/javascript'>
            HRC2.bindRun('svgconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'SVG')); ?>,
              <?php echo json_encode(array('width' => 'width'.$ConvertGuiCounter1, 'height' => 'height'.$ConvertGuiCounter1, 'extension' => 'svgextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'svgfilename'.$ConvertGuiCounter1)); ?>);
          </script>

        </div>
        <?php } 

        // / The five families added in v4.2.5. A choice a user has not made is the first format the file is not already, so it is never
        // / a conversion to the format the file has.
        if (in_array($extension, $LaTeXInputArray) && in_array('LaTeX', $OfferedConversionTypes)) {
        ?>
        <div id='latexOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text243; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userlatexfilename<?php echo $ConvertGuiCounter1; ?>' name='userlatexfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='latexextension<?php echo $ConvertGuiCounter1; ?>' name='latexextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="<?php echo htmlspecialchars((string)current(array_diff($LaTeXOutputArray, array($extension))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($LaTeXOutputArray as $gui2LatexArr) { ?>
            <option value="<?php echo $gui2LatexArr; ?>"><?php echo $gui2LatexArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="latexconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="latexconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text54, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('latexconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'LaTeX')); ?>,
              <?php echo json_encode(array('extension' => 'latexextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userlatexfilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php }

        if (in_array($extension, $DataInputArray) && in_array('Data', $OfferedConversionTypes)) {
        ?>
        <div id='dataOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text241; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userdatafilename<?php echo $ConvertGuiCounter1; ?>' name='userdatafilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='dataextension<?php echo $ConvertGuiCounter1; ?>' name='dataextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="<?php echo htmlspecialchars((string)current(array_diff($DataOutputArray, array($extension))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($DataOutputArray as $gui2DataArr) { ?>
            <option value="<?php echo $gui2DataArr; ?>"><?php echo $gui2DataArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="dataconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="dataconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text242, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('dataconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Data')); ?>,
              <?php echo json_encode(array('extension' => 'dataextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userdatafilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php }

        if (in_array($extension, $TraceInputArray) && in_array('Trace', $OfferedConversionTypes)) {
        ?>
        <div id='traceOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text244; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='usertracefilename<?php echo $ConvertGuiCounter1; ?>' name='usertracefilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='traceextension<?php echo $ConvertGuiCounter1; ?>' name='traceextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="<?php echo htmlspecialchars((string)current(array_diff($TraceOutputArray, array($extension))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($TraceOutputArray as $gui2TraceArr) { ?>
            <option value="<?php echo $gui2TraceArr; ?>"><?php echo $gui2TraceArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="traceconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="traceconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text245, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('traceconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Trace')); ?>,
              <?php echo json_encode(array('extension' => 'traceextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'usertracefilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php }

        if (in_array($extension, $EmailInputArray) && in_array('Email', $OfferedConversionTypes)) {
        ?>
        <div id='emailOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text246; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='useremailfilename<?php echo $ConvertGuiCounter1; ?>' name='useremailfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='emailextension<?php echo $ConvertGuiCounter1; ?>' name='emailextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="<?php echo htmlspecialchars((string)current(array_diff($EmailOutputArray, array($extension))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($EmailOutputArray as $gui2EmailArr) { ?>
            <option value="<?php echo $gui2EmailArr; ?>"><?php echo $gui2EmailArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="emailconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="emailconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text247, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('emailconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Email')); ?>,
              <?php echo json_encode(array('extension' => 'emailextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'useremailfilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php }

        if (in_array($extension, $MarkupInputArray) && in_array('Markup', $OfferedConversionTypes)) {
        ?>
        <div id='markupOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text248; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='usermarkupfilename<?php echo $ConvertGuiCounter1; ?>' name='usermarkupfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='markupextension<?php echo $ConvertGuiCounter1; ?>' name='markupextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="<?php echo htmlspecialchars((string)current(array_diff($MarkupOutputArray, array($extension))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($MarkupOutputArray as $gui2MarkupArr) { ?>
            <option value="<?php echo $gui2MarkupArr; ?>"><?php echo $gui2MarkupArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="markupconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="markupconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text54, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('markupconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Markup')); ?>,
              <?php echo json_encode(array('extension' => 'markupextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'usermarkupfilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php }

        if (in_array($extension, $GraphInputArray) && in_array('Graph', $OfferedConversionTypes)) {
        ?>
        <div id='graphOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:750px; display:none;">
          <p style="max-width:500px;"></p>
          <p><strong><?php echo $Gui2Text253; ?></strong></p>
          <p><?php echo $Gui2Text17; ?><input type="text" id='usergraphfilename<?php echo $ConvertGuiCounter1; ?>' name='usergraphfilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='graphextension<?php echo $ConvertGuiCounter1; ?>' name='graphextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="<?php echo htmlspecialchars((string)current(array_diff($GraphOutputArray, array($extension))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $Gui2Text18; ?></option>
            <?php foreach ($GraphOutputArray as $gui2GraphArr) { ?>
            <option value="<?php echo $gui2GraphArr; ?>"><?php echo $gui2GraphArr; ?></option>
            <?php } ?>
          </select></p>
          <input type="submit" id="graphconvertSubmit<?php echo $ConvertGuiCounter1; ?>" name="graphconvertSubmit<?php echo $ConvertGuiCounter1; ?>" value='<?php echo htmlspecialchars($Gui2Text254, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('graphconvertSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Graph')); ?>,
              <?php echo json_encode(array('extension' => 'graphextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'usergraphfilename'.$ConvertGuiCounter1)); ?>);
          </script>
        </div>
        <?php }

        if (in_array($extension, $ImageInputArray) && in_array('Image', $OfferedConversionTypes)) {
        ?>
        <div id='imageOptionsDiv<?php echo $ConvertGuiCounter1; ?>' class='file-operation-panel' style="max-width:450px; display:none;">
          
          <strong><?php echo $Gui2Text50; ?></strong>
          <p><?php echo $Gui2Text17; ?><input type="text" id='userphotofilename<?php echo $ConvertGuiCounter1; ?>' name='userphotofilename<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars(str_replace('.', '', $FileNoExt), ENT_QUOTES, 'UTF-8'); ?>'>
          <select id='photoextension<?php echo $ConvertGuiCounter1; ?>' name='photoextension<?php echo $ConvertGuiCounter1; ?>'>
            <option value="jpg"><?php echo $Gui2Text18; ?></option>
            <?php // / The converter accepts the output list & refuses anything else with error 5006.
                  // / Offering the combined list here advertised eleven formats it rejects. ?>
            <?php foreach ($ImageOutputArray as $gui2ImaArr) { ?>
            <option value="<?php echo $gui2ImaArr; ?>"><?php echo $gui2ImaArr; ?></option>
            <?php } ?>
          </select></p>
          <p><?php echo $Gui2Text64; ?></p>
          <p><input type="number" value="0" id='width<?php echo $ConvertGuiCounter1; ?>' name='width<?php echo $ConvertGuiCounter1; ?>' min="0" max="10000"> X <input type="number" value="0" id="height<?php echo $ConvertGuiCounter1; ?>" name="height<?php echo $ConvertGuiCounter1; ?>" min="0"  max="10000"></p> 
          <p><?php echo $Gui2Text65; ?><input type="number" id='rotate<?php echo $ConvertGuiCounter1; ?>' name='rotate<?php echo $ConvertGuiCounter1; ?>' value="0" min="0" max="359"></p>
          <input type="submit" id='convertPhotoSubmit<?php echo $ConvertGuiCounter1; ?>' name='convertPhotoSubmit<?php echo $ConvertGuiCounter1; ?>' value='<?php echo htmlspecialchars($Gui2Text62, ENT_QUOTES, 'UTF-8'); ?>' onclick="toggle_visibility('loadingCommandDiv<?php echo $ConvertGuiCounter1; ?>');">
          <script type='text/javascript'>
            HRC2.bindRun('convertPhotoSubmit<?php echo $ConvertGuiCounter1; ?>', '<?php echo $ConvertGuiCounter1; ?>',
              <?php echo json_encode(array('convertSelected' => $File, 'conversionFamily' => 'Image')); ?>,
              <?php echo json_encode(array('rotate' => 'rotate'.$ConvertGuiCounter1, 'width' => 'width'.$ConvertGuiCounter1, 'height' => 'height'.$ConvertGuiCounter1, 'extension' => 'photoextension'.$ConvertGuiCounter1, 'userconvertfilename' => 'userphotofilename'.$ConvertGuiCounter1)); ?>);
          </script>

          </div>
        <?php } ?>

        <div style="border-top: 1px solid #aaaaaa; "></div>
      </div>
      <?php
      // / A row closes where its divider ends. A row left open held every row after it, so the list nested one file inside another.
      } ?>
      <?php
      // / Every row is drawn, so the boxes & the bar are bound, & the selection is drawn into them.
      ?>
      <script type='text/javascript'>
        HRC2.bindSelection();
      </script>
    </div>
  </div>
    <?php } // / End of the file list. It renders only in list only mode, because the
      // / full page shows it through the frame above & would otherwise print it twice. ?>
    <?php
    // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
    $gui2AudArr = $gui2VidArr = $gui2StreamArr = $gui2DocArr = $gui2SpreadArr = $gui2XpsArr = $gui2PresArr = $gui2ArchArr = $gui2ImaArr = $gui2ModArr = $gui2SubArr = $gui2DraArr = $gui2OcrArr = $gui2ScadArr = $selectorBase = $taskbarPage = $gui2SvgArr = $gui2EbookArr = $gui2LatexArr = $gui2DataArr = $gui2TraceArr = $gui2EmailArr = $gui2MarkupArr = $gui2GraphArr = $sessionParams = $sortParams = $sortCurrentKey = $sortCurrentWay = $sortChoices = $sortKey = $sortLabel = $sortIsCurrent = $sortNextWay = $sortURL = $backURL = $refreshURL = $extension = $FileNoExt = $selectKinds = $selectListed = $selectRows = $selectFile = $selectKind = $selectLabel = $gui2ScanCore = $gui2ScanClam = $gui2ScanBoth = $gui2ScanLog = $gui2ScanFile = NULL;
    unset($gui2AudArr, $gui2VidArr, $gui2StreamArr, $gui2DocArr, $gui2SpreadArr, $gui2XpsArr, $gui2PresArr, $gui2ArchArr, $gui2ImaArr, $gui2ModArr, $gui2SubArr, $gui2DraArr, $gui2OcrArr, $gui2ScadArr, $gui2SvgArr, $selectorBase, $taskbarPage, $gui2EbookArr, $gui2LatexArr, $gui2DataArr, $gui2TraceArr, $gui2EmailArr, $gui2MarkupArr, $gui2GraphArr, $sessionParams, $sortParams, $sortCurrentKey, $sortCurrentWay, $sortChoices, $sortKey, $sortLabel, $sortIsCurrent, $sortNextWay, $sortURL, $backURL, $refreshURL, $extension, $FileNoExt, $selectKinds, $selectListed, $selectRows, $selectFile, $selectKind, $selectLabel, $gui2ScanCore, $gui2ScanClam, $gui2ScanBoth, $gui2ScanLog, $gui2ScanFile);