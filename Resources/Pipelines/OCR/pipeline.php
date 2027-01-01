<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 9/22/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application Information ...
// / This application is designed to provide a web-interface for converting file formats on
// / a server for users of any web browser without authentication.
// /
// / File Information ...
// / v5.1.8ur.
// / The OCR pipeline. pipelineCore.php loads it only to dispatch an OCR operation.
// / Error block 15000 through 15020 belongs to this pipeline.
// / It also raises 8001 for ImageMagick.
// / OCR is an operation pipeline, which takes a selection of files & decides a route per file.
// / It returns three values, the third being the filenames it produced, which the core prints.
// / A pipeline never prints. See contract 6.
// / It is dispatched by runOperationPipeline('OCR'), never through convert().
// / It declares the LibreOffice shared module, as the Document pipeline does, & one request loads it once.
// / It declares the work folder shared module, from v5.1.7, & reads every file in a folder of that file's own.
// / Tesseract, Poppler Utils, PDFInfo, ImageMagick & Ghostscript come from verifiedToolPath().
// / Files are scanned through runVirusScan(), & verifyFile() is the Engine's.
// / This pipeline carries its own ImageMagick policy, in Policy/policy.xml beside this file.
// / It covers the page split that hands Tesseract an image, & nothing is written into the host.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to run one of OCR's tools in the sandbox, from v5.1.7.
// / Accepts the finished command, the path it reads, the path it is told to write, the file that gives, the name its output
// / is logged under, & the ImageMagick policy folder & its variables, which only ImageMagick is given, in that order.
// / Returns whether the command was let run, what it printed & how it ended, in that order.
// / The tool writes in a folder makeToolFolder() makes for this run, from HRConvert2 v4.5.1, so the command is told that folder's path in the place of the one it
// / was written with. The file it leaves is moved to the path given, by its name & whatever it is, & the folder goes with anything else it left. So a page is
// / drawn, or read, where nothing an earlier page's tool left is.
// / Every tool runs under the tesseract profile, which is never run without a sandbox, so a command no sandbox could be built for is
// / never run, & its caller raises 15012. What a tool the time limit stopped or a signal ended left is removed before anything reads it.
// / Until v5.1.7 each of the six commands carried these lines of its own.
function runOcrTool($toolCommand, $readPath, $writePath, $outputPath, $converterName, $policyFolder, $policyVariables) {
  // / Set variables.
  global $Verbose, $Lol, $Lolol, $EnableMemoryProtection;
  $ToolMayRun = FALSE;
  $ToolOutput = '';
  $ExitStatus = -1;
  $sandboxedCommand = $toolFolder = $ownWritePath = $ownOutputPath = '';
  $folderWasMade = FALSE;
  list ($folderWasMade, $toolFolder) = makeToolFolder(dirname((string)$writePath), 'tool');
  $ownWritePath = $toolFolder.DIRECTORY_SEPARATOR.basename((string)$writePath);
  $ownOutputPath = $toolFolder.DIRECTORY_SEPARATOR.basename((string)$outputPath);
  if ($folderWasMade) list ($ToolMayRun, $sandboxedCommand) = sandboxCommand(str_replace(escapeshellarg((string)$writePath), escapeshellarg($ownWritePath), (string)$toolCommand), (string)$readPath, $ownWritePath, FALSE, 'tesseract', (string)$policyFolder, (array)$policyVariables);
  if ($ToolMayRun) {
    list ($ToolOutput, $ExitStatus) = runPipelineCommand($sandboxedCommand);
    discardInterruptedOutput($ownOutputPath, $ExitStatus);
    @rename($ownOutputPath, (string)$outputPath);
    // / Log the output of the operation to the logfile, if it is not blank.
    if ($Verbose && trim((string)$ToolOutput) !== '') logEntry('The converter ('.$converterName.') returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim((string)$ToolOutput))))); }
  if ($folderWasMade) removeToolFolder($toolFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sandboxedCommand, $toolFolder, $ownWritePath, $ownOutputPath, $folderWasMade, $toolCommand, $readPath, $writePath, $outputPath, $converterName, $policyFolder, $policyVariables);
  return array($ToolMayRun, $ToolOutput, $ExitStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to have LibreOffice convert one file for OCR in a folder of its own, from HRConvert2 v4.5.1.
// / Accepts the path it reads, the name of the file it is to write, that file's extension & the path the file is moved to, in that order.
// / Returns what it printed. Whether a file is at that path is the verdict on whether it wrote one, as it is for every tool here.
// / LibreOffice names what it writes after the output it is given, so the name is the one the user's file is to have.
function runOcrOffice($readPath, $outputName, $targetExtension, $finishedPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ToolOutput = $officeFolder = '';
  $folderWasMade = $documentConverted = FALSE;
  list ($folderWasMade, $officeFolder) = makeToolFolder(dirname((string)$finishedPath), 'office');
  if ($folderWasMade) list ($documentConverted, $ToolOutput) = convertWithLibreOffice($readPath, $officeFolder.DIRECTORY_SEPARATOR.$outputName, $targetExtension);
  if ($documentConverted) @rename($officeFolder.DIRECTORY_SEPARATOR.$outputName, (string)$finishedPath);
  if ($folderWasMade) removeToolFolder($officeFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $officeFolder, $folderWasMade, $documentConverted, $readPath, $outputName, $targetExtension, $finishedPath);
  return $ToolOutput; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a scan page by page, the advanced method, from v5.1.7.
// / Accepts the work folder, the PDF in it, the path its text is written to, ImageMagick, Tesseract, Ghostscript, & the ImageMagick
// / policy folder & its variables, in that order.
// / Returns whether every page was read & the text of all of them written, & whether anything went wrong, in that order.
// / The PDF's pages are counted first, by readPdfPageCount(). Then each page is drawn by its number, read, & its picture & text taken
// / away before the next, so a long scan is never on disk or in memory as pictures whole, & ImageMagick 7.1.2-36, which reads one page of
// / a PDF read whole, gives every page as well. ImageMagick ends with 0 where it drew nothing, so each page must come as a plain file.
// / Either tool that ends with anything but 0 may have left part of a page, as one that ran out of room does, so that page is refused too.
// / A page that does not come, or whose text cannot be read, ends the scan with 15005 & nothing is handed on, so a text short of a page is
// / never called a success. Purple_Team NCR-0040 & NCR-0046.
// / A small PDF can hold a great many pages, & each takes two commands with a time limit of its own. So a scan of more than $pageLimit
// / pages is refused before one is drawn, & the pages of one together are given no longer than OCR's own time limit.
// / $pageLimit is the list-length Policy/policy.xml allows, because ImageMagick counts the pages before the one asked for against it.
// / Every page's text is kept in memory, in the order of the pages, & written once, as writeFileWithoutFollowing() writes a file.
// / What a tool left is read only where it is a plain file, as pipelineOutputIsUsable() decides, & read as readFileWithoutFollowing() reads.
function readScanPages($workFolder, $pdfPath, $textPath, $imageBinary, $tesseractBinary, $ghostscriptBinary, $policyFolder, $policyVariables) {
  // / Set variables.
  global $Verbose, $DirSep, $Lol, $EnableMemoryProtection;
  $ScanWasRead = $ScanErrors = FALSE;
  $pageDecoderIsNamed = $splitMayRun = $pagesWereCounted = $pagesWereRead = $toolMayRun = $pageIsUsable = $pageWasRead = $textWasWritten = $scanIsTimed = FALSE;
  $pageDecoder = $pagePath = $pageTextPath = $pagePrefix = $splitCommand = $readCommand = $countNotice = $pageNotice = $pageText = $combinedText = $textNotice = $toolOutput = $probeCommand = '';
  $pageCount = $pageNumber = $scanSeconds = $scanOpened = 0;
  $exitStatus = -1;
  // / The most pages one scan may hold, & the most text they may give, kept in memory as they are read. A thousand pages give a few megabytes.
  $pageLimit = 1000;
  $ocrTextLimit = 33554432;
  $pagePath = $workFolder.$DirSep.'page.jpg';
  $pageTextPath = $workFolder.$DirSep.'page.txt';
  $pagePrefix = $workFolder.$DirSep.'page';
  // / The PDF is read with the decoder imageMagickDecoder() names, from v4.3.0, & with no other, whatever a policy says. A file
  // / named pdf is read as one only where it holds one, because Ghostscript would read PostScript, & is refused otherwise.
  list ($pageDecoderIsNamed, $pageDecoder) = imageMagickDecoder($pdfPath, 'pdf');
  if ($imageBinary === FALSE) errorEntry('The installed ImageMagick version is missing, unidentifiable, or too old!', 8001, FALSE);
  else if ($tesseractBinary === FALSE) errorEntry('The installed Tesseract version is missing, unidentifiable, or too old!', 15013, FALSE);
  else if (!$pageDecoderIsNamed) errorEntry('A file named pdf that holds no PDF was refused, so ImageMagick never read it!', 15015, FALSE);
  // / ImageMagick reads no PDF itself & runs Ghostscript to, so a scan is not attempted without it, from v5.1.7. Until then every page
  // / failed, & only ImageMagick's own line in the log said why. Purple_Team NCR-0047.
  else if ($ghostscriptBinary === FALSE) errorEntry('The installed Ghostscript version is missing, unidentifiable, or too old, & ImageMagick reads a PDF through it!', 15017, FALSE);
  else {
    // / The page split is refused where no sandbox can be built, from v5.0.0, as every other step is, & is asked first, so nothing is
    // / counted or drawn where nothing could be. The decoder & the page number are escaped apart from the path, so the sandbox finds it.
    // / What is asked about is never run, so it is given no folder to write in, from HRConvert2 v4.5.1.
    $probeCommand = escapeshellarg($imageBinary).' '.escapeshellarg($pageDecoder.':').escapeshellarg($pdfPath).escapeshellarg('[0]').' '.escapeshellarg($pagePath);
    list ($splitMayRun, $probeCommand) = sandboxCommand($probeCommand, $pdfPath, '', FALSE, 'tesseract', $policyFolder, $policyVariables);
    if (!$splitMayRun) errorEntry('Bubblewrap is missing or non functional, so this OCR operation cannot be isolated! '.answerSandboxRefusal(15012), 15012, FALSE);
    else {
      list ($pagesWereCounted, $pageCount, $countNotice) = readPdfPageCount($pdfPath);
      if (!$pagesWereCounted) errorEntry('The pages of a PDF could not be counted, so it was not read page by page! '.$countNotice, 15018, FALSE);
      else if ($pageCount > $pageLimit) errorEntry('A PDF of '.$pageCount.' pages holds more than the '.$pageLimit.' pages one scan may hold here, so none was read!', 15019, FALSE);
      else {
        if ($Verbose) logEntry('Performing OCR on '.$pageCount.' page(s) using method 2.');
        list ($scanIsTimed, $scanSeconds) = resolveConversionRuntime('tesseract');
        $scanOpened = microtime(TRUE);
        $pagesWereRead = TRUE;
        for ($pageNumber = 0; $pageNumber < $pageCount; $pageNumber++) {
          if ($scanIsTimed && microtime(TRUE) - $scanOpened >= (int)$scanSeconds) {
            $pagesWereRead = FALSE;
            errorEntry('A scan was stopped after '.(int)$scanSeconds.' seconds with '.$pageNumber.' of its '.$pageCount.' pages read, as --Maximum Per Conversion Runtime-- allows!', 15020, FALSE);
            break; }
          // / Draw the page, & hand it to Tesseract only where ImageMagick left it as a plain file.
          $splitCommand = escapeshellarg($imageBinary).' '.escapeshellarg($pageDecoder.':').escapeshellarg($pdfPath).escapeshellarg('['.$pageNumber.']').' '.escapeshellarg($pagePath);
          list ($toolMayRun, $toolOutput, $exitStatus) = runOcrTool($splitCommand, $pdfPath, $pagePath, $pagePath, 'IM-1', $policyFolder, $policyVariables);
          if (!$toolMayRun) {
            $pagesWereRead = FALSE;
            errorEntry('Bubblewrap is missing or non functional, so this OCR operation cannot be isolated! '.answerSandboxRefusal(15012), 15012, FALSE);
            break; }
          list ($pageIsUsable, $pageNotice) = pipelineOutputIsUsable($pagePath);
          if ($pageIsUsable && (int)$exitStatus !== 0) {
            $pageIsUsable = FALSE;
            $pageNotice = 'ImageMagick ended with '.(int)$exitStatus.', so what it left may be part of the page.'; }
          if (!$pageIsUsable) {
            $pagesWereRead = FALSE;
            warningEntry('ImageMagick did not draw page '.($pageNumber + 1).' of '.$pageCount.' as a plain file. '.$pageNotice);
            errorEntry('Could not complete the conversion using method 2.', 15005, FALSE);
            break; }
          // / Tesseract appends .txt to the output argument, so what is passed is a prefix rather than a filename.
          $readCommand = escapeshellarg($tesseractBinary).' '.escapeshellarg($pagePath).' '.escapeshellarg($pagePrefix);
          list ($toolMayRun, $toolOutput, $exitStatus) = runOcrTool($readCommand, $pagePath, $pagePrefix, $pageTextPath, 'T-1', '', array());
          if (!$toolMayRun) {
            $pagesWereRead = FALSE;
            errorEntry('Bubblewrap is missing or non functional, so this OCR operation cannot be isolated! '.answerSandboxRefusal(15012), 15012, FALSE);
            break; }
          // / The text file is the verdict on this page, not the image it was read from. It is read only where it is a plain file.
          $pageWasRead = FALSE;
          list ($pageIsUsable, $pageNotice) = pipelineOutputIsUsable($pageTextPath);
          if ($pageIsUsable && (int)$exitStatus !== 0) {
            $pageIsUsable = FALSE;
            $pageNotice = 'Tesseract ended with '.(int)$exitStatus.', so what it left may be part of the page.'; }
          if ($pageIsUsable) list ($pageWasRead, $pageText, $pageNotice) = readFileWithoutFollowing($pageTextPath, $ocrTextLimit - strlen($combinedText) + 1);
          if ($pageWasRead && strlen($combinedText) + strlen($pageText) > $ocrTextLimit) {
            $pageWasRead = FALSE;
            $pageNotice = 'The pages hold more than '.$ocrTextLimit.' bytes of text, which is more than one file\'s text may be.'; }
          if (!$pageWasRead) {
            $pagesWereRead = FALSE;
            warningEntry('The text Tesseract read from page '.($pageNumber + 1).' of '.$pageCount.' was refused. '.$pageNotice);
            errorEntry('Could not complete the conversion using method 2.', 15005, FALSE);
            break; }
          $combinedText .= $pageText.$Lol;
          // / The page's picture & text are taken away before the next page is drawn. Removing a name never follows it.
          @unlink($pagePath);
          @unlink($pageTextPath); }
        // / The text of every page is handed over, from v5.1.7. It is written where nothing can take its name first, & nothing is handed
        // / over where any page was not read.
        if ($pagesWereRead) {
          list ($textWasWritten, $textNotice) = writeFileWithoutFollowing($textPath, $combinedText, 0666 & ~umask());
          if (!$textWasWritten) {
            warningEntry('The text of every page could not be written. '.$textNotice);
            errorEntry('Could not OCR file!', 15006, FALSE); }
          else if ($Verbose) logEntry('Read every page of the scan, '.$pageCount.' in all.'); } } } }
  $ScanWasRead = ($pagesWereRead && $textWasWritten);
  $ScanErrors = !$ScanWasRead;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pageDecoderIsNamed, $splitMayRun, $pagesWereCounted, $pagesWereRead, $toolMayRun, $pageIsUsable, $pageWasRead, $textWasWritten, $pageDecoder, $pagePath, $pageTextPath, $pagePrefix, $splitCommand, $readCommand, $countNotice, $pageNotice, $pageText, $combinedText, $textNotice, $toolOutput, $probeCommand,
    $pageCount, $pageNumber, $exitStatus, $ocrTextLimit, $pageLimit, $scanIsTimed, $scanSeconds, $scanOpened, $workFolder, $pdfPath, $textPath, $imageBinary, $tesseractBinary, $ghostscriptBinary, $policyFolder, $policyVariables);
  return array($ScanWasRead, $ScanErrors); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to OCR a selection of files.
// / A PDF is read directly by pdftotext, or rasterized & read page by page by Tesseract.
// / A document is converted to PDF by LibreOffice, through the shared module.
// / An image is read directly by Tesseract, or converted to PDF & read by pdftotext.
// / Every route produces a text file, which is then converted to the requested output.
// / Every binary comes from verifiedToolPath(), so the version verified is the version that runs.
// / Every tool is sandboxed, & an operation that cannot be isolated is refused.
// / Every tool runs through runPipelineCommand(), from v5.1.7, so how it ended is known, & what a tool the time limit stopped or a signal
// / ended left is removed by discardInterruptedOutput() before the next step can read it.
// / What a tool left is taken only where it is a plain file, from v5.1.7, as pipelineOutputIsUsable() decides, before it is read, moved or
// / handed to the next tool.
// / A PDF or an image is read in a folder of its own, from v5.1.7, which makeSessionWorkFolder() makes for it & removeWorkFolder() takes away, &
// / the tools are handed a copy of it named document, so nothing a user named reaches their commands. Until then every file's tools wrote
// / in one folder, & the pages of a scan were found there by their names, so a scan read the pages of an earlier PDF of its name.
// / Purple_Team HOLD-0009 & NCR-0051.
// / Each run of a tool writes in a folder of its own inside that one, from HRConvert2 v4.5.1, as runOcrTool() & runOcrOffice() say, & the finished file is
// / placed in the session by the Engine's placeSessionFile(). Until then LibreOffice wrote it in the session itself.
function ocrFiles($PDFWorkSelected, $UserFilename, $UserExtension, $Method) {
  // / Set variables.
  global $Verbose, $VirusScan, $Lol, $Lolol, $DirSep, $EnableMemoryProtection;
  $OperationSuccessful = $OperationErrors = $virusFound = $skip = $variableIsSanitized = FALSE;
  $fileIsVerified = $scanComplete = $documentEngineStarted = $toolMayRun = $anyFileSucceeded = $loopCheck = FALSE;
  $ocrToolsAreValid = $methodIsAutomatic = $textIsUsable = $textWasRead = $textHasWords = $folderWasMade = $inputWasStaged = $textRouteRan = $pdfIsUsable = $scanWasRead = $scanFailed = $fileWasPlaced = $nameWasRefused = FALSE;
  $tesseractBinary = $pdftotextBinary = $imageBinary = $ghostscriptBinary = FALSE;
  $clean = $copy = TRUE;
  $returnData = $file = $pathname = $oldPathname = $oldExtension = $inputExtension = $newPathname = $verifiedFilename = '';
  $workFolder = $workInput = $workText = $workPrefix = $workPdf = $workFinished = $placedName = '';
  $ocrCommand = $policyFolder = $textNotice = $pageText = $stageNotice = $pdfNotice = '';
  $policyVariables = array();
  $documentEnginePID = $exitStatus = 0;
  // / The method asked for is each file's own, from v5.1.7, so the automatic choice tries the simple method first for every file.
  // / Until then the method one file fell back to was used for every file after it.
  $requestedMethod = $Method;
  // / The names of every file this operation produced, in the order they were produced.
  // / The core prints these once this function has returned. See contract 6.
  $OutputFilenames = array();
  $doc1array = array('txt', 'pages', 'doc', 'xls', 'xlsx', 'docx', 'rtf', 'odt', 'ods');
  $img1array = array('jpg', 'jpeg', 'bmp', 'webp', 'png', 'gif');
  $pdf1array = array('pdf');
  $allowedOCR = array('txt', 'doc', 'docx', 'rtf', 'xls', 'xlsx', 'ods', 'odt', 'jpg', 'jpeg', 'bmp', 'webp', 'png', 'gif', 'pdf', 'abw');
  // / Locate & verify every OCR utility before anything is read.
  // / Each route gates on the specific tool it uses rather than on the overall verdict.
  // / A missing pdftotext does not prevent an image from being read by Tesseract.
  // / Each tool by its manifest name. Both are required, matching the check it replaces.
  $tesseractBinary = verifiedToolPath('Tesseract');
  $pdftotextBinary = verifiedToolPath('Poppler Utils');
  $ocrToolsAreValid = ($tesseractBinary !== FALSE && $pdftotextBinary !== FALSE);
  // / ImageMagick rasterizes a PDF page for the advanced route, through Ghostscript, & each is verified separately.
  $imageBinary = verifiedToolPath('ImageMagick');
  $ghostscriptBinary = verifiedToolPath('Ghostscript');
  // / The policy this pipeline carries goes with every ImageMagick command. In the sandbox it is the only ImageMagick configuration there
  // / is, & outside one MAGICK_CONFIGURE_PATH has it read first.
  $policyFolder = dirname(__FILE__).$DirSep.'Policy';
  if (is_file($policyFolder.$DirSep.'policy.xml')) $policyVariables = array('MAGICK_CONFIGURE_PATH' => $policyFolder);
  else $policyFolder = '';
  // / Make sure the input files are formatted into an array.
  if (!is_array($PDFWorkSelected)) $PDFWorkSelected = array($PDFWorkSelected);
  // / Iterate through the array of input files.
  foreach ($PDFWorkSelected as $file) {
    $loopCheck = $methodIsAutomatic = $textIsUsable = $folderWasMade = $inputWasStaged = $textRouteRan = $scanWasRead = $fileWasPlaced = FALSE;
    $workFolder = $workInput = $workText = $workPrefix = $workPdf = $workFinished = $stageNotice = '';
    $Method = $requestedMethod;
    // / Make sure the file is sanitized before processing it.
    list ($file, $variableIsSanitized) = sanitize($file, TRUE);
    if (!$variableIsSanitized or !is_string($file) or $file === '' or $file === '.' or $file === '..' or $file === 'index.html') {
      $OperationErrors = TRUE;
      errorEntry('Could not sanitize the input file!', 15000, FALSE);
      continue; }
    if ($Verbose) logEntry('User selected to perform OCR on file '.$file.'.');
    // / Verify the file before performing any operations on it.
    // / The name verifyFile returns belongs to this file alone, so the next file is still handed the name the user asked for.
    // / The name the file before it was given is shredded first, as redeclare() would, because a list() cannot pass through redeclare().
    purgeSensitiveMemory($EnableMemoryProtection, $verifiedFilename);
    list ($fileIsVerified, $pathname, $oldPathname, $oldExtension, $newPathname, $verifiedFilename) = verifyFile($file, $UserFilename, $UserExtension, $clean, $copy, $skip);
    if (!$fileIsVerified) {
      $OperationErrors = TRUE;
      errorEntry('Could not verify the input file.', 15001, FALSE);
      continue; }
    else if ($Verbose) logEntry('Verified file '.$newPathname.'.');
    // / The file is scanned through runVirusScan() before any OCR tool reads it, when $VirusScan is set.
    // / An infected file is refused here, not deleted.
    // / Deleting is the application's policy, set by $AllowUserVirusScan, which a pipeline cannot read.
    // / Every file is also scanned when it lands, which is where the application deletes one.
    if ($VirusScan) {
      if ($Verbose) logEntry('Starting virus scan.');
      list ($scanComplete, $virusFound) = runVirusScan(array($pathname), '');
      if (!$scanComplete) errorEntry('Could not perform a virus scan!', 15002, TRUE);
      if ($virusFound) errorEntry('Virus detected!', 15003, TRUE);
      if ($Verbose) logEntry('Virus scan complete.'); }
    $inputExtension = strtolower((string)$oldExtension);
    // / Only an input format this function knows how to read is attempted.
    if (in_array($inputExtension, $allowedOCR)) {
      // / The file is read in a folder of its own, as document & its extension, & the tools that read it write there & nowhere else, from
      // / v5.1.7. What is read is a copy of the staged file, because that is the one the virus scan saw.
      list ($folderWasMade, $workFolder) = makeSessionWorkFolder('ocr');
      $workInput = $workFolder.$DirSep.'document.'.$inputExtension;
      $workText = $workFolder.$DirSep.'document.txt';
      $workPrefix = $workFolder.$DirSep.'document';
      $workPdf = $workFolder.$DirSep.'document.pdf';
      // / The finished file has a name no user can give one, so it is never taken for one of the files above.
      $workFinished = $workFolder.$DirSep.'.finished';
      if ($folderWasMade) list ($inputWasStaged, $stageNotice) = copyFileWithoutFollowing($pathname, $workInput, 0666 & ~umask());
      if (!$folderWasMade or !$inputWasStaged) {
        $OperationErrors = TRUE;
        errorEntry('Could not stage '.$file.' for OCR in a folder of its own! '.$stageNotice, 15016, FALSE); }
      else {
        // / Code to convert a PDF to a document.
        if (in_array($inputExtension, $pdf1array) && in_array($UserExtension, $doc1array)) {
          $textRouteRan = TRUE;
          // / Method 0 is the automatic choice. It attempts the simple route first &
          // / falls back to the advanced one only if the simple route produces nothing.
          if ($Method === 0 or $Method === '0' or $Method === '') {
            $Method = 1;
            $methodIsAutomatic = TRUE; }
          // / Method 1 is the simple route. Pdftotext reads a PDF that already holds text.
          // / It is fast & exact, & produces nothing at all on a scanned page.
          if ($Method === 1 or $Method === '1') {
            if ($pdftotextBinary === FALSE) {
              $OperationErrors = TRUE;
              errorEntry('The installed pdftotext version is missing, unidentifiable, or too old!', 15014, FALSE);
              $Method = 2; }
            else {
              if ($Verbose) logEntry('Performing OCR using method 1.');
              // / Perform the conversion using PDFTOTEXT. pdftotext has no native control of its own, so an unavailable sandbox leaves
              // / no boundary at all & the operation is refused rather than run without one.
              $ocrCommand = escapeshellarg($pdftotextBinary).' -layout '.escapeshellarg($workInput).' '.escapeshellarg($workText);
              list ($toolMayRun, $returnData, $exitStatus) = runOcrTool($ocrCommand, $workInput, $workText, $workText, 'PTT-1', '', array());
              if (!$toolMayRun) {
                $OperationErrors = TRUE;
                errorEntry('Bubblewrap is missing or non functional, so this OCR operation cannot be isolated! '.answerSandboxRefusal(15012), 15012, FALSE); }
              else {
                // / Check if the conversion was successful and retry with method 2 if required.
                list ($textIsUsable, $textNotice) = pipelineOutputIsUsable($workText);
                if (!$textIsUsable) {
                  errorEntry('Could not complete the conversion using method 1. Reattempting using method 2.', 15004, FALSE);
                  $Method = 2; }
                // / pdftotext leaves a file for a scan as well, holding nothing but white space, a form feed for each page. So the automatic
                // / choice reads the start of what it left, & goes on to method 2 where that is all it holds, from v5.1.7. Until then it went
                // / on only where pdftotext left no file, which it always leaves, so a scan was handed over as blank pages.
                else if ($methodIsAutomatic) {
                  list ($textWasRead, $pageText, $textNotice) = readFileWithoutFollowing($workText, 1048576);
                  $textHasWords = (preg_match('/\S/', (string)$pageText) === 1);
                  if (!$textWasRead or !$textHasWords) {
                    @unlink($workText);
                    if ($Verbose) logEntry('Method 1 found no text, so method 2 reads the pages.');
                    $Method = 2; } } } } }
          // / Method 2 is the advanced route. Each page is drawn & read by Tesseract, one at a time.
          // / It reads a scanned page that holds no text layer, & is considerably slower.
          if ($Method === 2 or $Method === '2') {
            if ($policyFolder === '') warningEntry('The ImageMagick policy the OCR pipeline carries is missing, so this page split runs under the host\'s own. Restore the pipeline from the release this installation came from.');
            // / The policy.xml the installed ImageMagick reads is covered too, wherever its build keeps it.
            if ($policyFolder !== '' && function_exists('coverResolvedImageMagickPolicy')) coverResolvedImageMagickPolicy('tesseract');
            list ($scanWasRead, $scanFailed) = readScanPages($workFolder, $workInput, $workText, $imageBinary, $tesseractBinary, $ghostscriptBinary, $policyFolder, $policyVariables);
            if ($scanFailed) $OperationErrors = TRUE; } }
        // / Code to convert a document to a PDF.
        if (in_array($inputExtension, $doc1array) && in_array($UserExtension, $pdf1array)) {
          // / The following code verifies that the Document Conversion Engine is installed & usable.
          list ($documentEngineStarted, $documentEnginePID) = verifyDocumentConversionEngine();
          if (!$documentEngineStarted) {
            $OperationErrors = TRUE;
            errorEntry('Could not verify the Document Conversion Engine!', 15007, FALSE); }
          else {
            // / Perform the conversion with LibreOffice, sandboxed, one process per file.
            $returnData = runOcrOffice($pathname, basename($newPathname), 'pdf', $workFinished);
            // / Log the output of the operation to the logfile, if it is not blank.
            if ($Verbose && trim($returnData) !== '') logEntry('The converter (U-1) returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData))))); } }
        // / Code to convert an image to text.
        if (in_array($inputExtension, $img1array)) {
          $textRouteRan = TRUE;
          if ($tesseractBinary === FALSE) {
            $OperationErrors = TRUE;
            errorEntry('The installed Tesseract version is missing, unidentifiable, or too old!', 15013, FALSE); }
          else {
            if ($Verbose) logEntry('Reading the image with Tesseract.');
            // / Perform the conversion using Tesseract. It appends .txt to the prefix it is given.
            $ocrCommand = escapeshellarg($tesseractBinary).' '.escapeshellarg($workInput).' '.escapeshellarg($workPrefix);
            list ($toolMayRun, $returnData, $exitStatus) = runOcrTool($ocrCommand, $workInput, $workPrefix, $workText, 'T-3', '', array());
            if (!$toolMayRun) {
              $OperationErrors = TRUE;
              errorEntry('Bubblewrap is missing or non functional, so this OCR operation cannot be isolated! '.answerSandboxRefusal(15012), 15012, FALSE); } }
          // / An image Tesseract could not read is converted to PDF & read by pdftotext instead.
          if (!file_exists($workText) && !is_link($workText)) {
            // / The following code verifies that the Document Conversion Engine is installed & usable.
            list ($documentEngineStarted, $documentEnginePID) = verifyDocumentConversionEngine();
            if (!$documentEngineStarted) {
              $OperationErrors = TRUE;
              errorEntry('Could not verify the Document Conversion Engine!', 15008, FALSE); }
            else if ($pdftotextBinary === FALSE) {
              $OperationErrors = TRUE;
              errorEntry('The installed pdftotext version is missing, unidentifiable, or too old!', 15014, FALSE); }
            else {
              if ($Verbose) logEntry('Tesseract produced nothing. Converting the image to PDF instead.');
              // / Perform the conversion with LibreOffice, sandboxed, one process per file.
              $returnData = runOcrOffice($workInput, basename($workPdf), 'pdf', $workPdf);
              // / Log the output of the operation to the logfile, if it is not blank.
              if ($Verbose && trim($returnData) !== '') logEntry('The converter (U-2) returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData)))));
              // / Perform the conversion using PDFTOTEXT. What LibreOffice left is handed to it only where it is a plain file, from v5.1.7.
              list ($pdfIsUsable, $pdfNotice) = pipelineOutputIsUsable($workPdf);
              if (!$pdfIsUsable) {
                $OperationErrors = TRUE;
                warningEntry('What LibreOffice left as a PDF of the image was refused. '.$pdfNotice); }
              else {
                $ocrCommand = escapeshellarg($pdftotextBinary).' -layout '.escapeshellarg($workPdf).' '.escapeshellarg($workText);
                list ($toolMayRun, $returnData, $exitStatus) = runOcrTool($ocrCommand, $workPdf, $workText, $workText, 'PTT-2', '', array());
                if (!$toolMayRun) {
                  $OperationErrors = TRUE;
                  errorEntry('Bubblewrap is missing or non functional, so this OCR operation cannot be isolated! '.answerSandboxRefusal(15012), 15012, FALSE); } } } }
          if ($Verbose && file_exists($workText)) logEntry('Created an intermediate file at '.$workText.'.');
          if (!file_exists($workText) && !is_link($workText)) {
            $OperationErrors = TRUE;
            errorEntry('Could not create an intermediate file at '.$workText.'!', 15009, FALSE); } }
        // / The text the tools left is placed in the user's folder, or handed to LibreOffice, only where it is a plain file, from v5.1.7.
        if ($textRouteRan) {
          clearstatcache(TRUE, $workText);
          $textIsUsable = FALSE;
          if (file_exists($workText) or is_link($workText)) {
            list ($textIsUsable, $textNotice) = pipelineOutputIsUsable($workText);
            if (!$textIsUsable) {
              $OperationErrors = TRUE;
              warningEntry('The text OCR read was refused. '.$textNotice); } }
          // / If the output file is a txt file it is finished as it is.
          if ($textIsUsable && $UserExtension === 'txt') @rename($workText, $workFinished);
          // / If the output file is not a txt file it is converted with LibreOffice.
          else if ($textIsUsable) {
            // / The following code verifies that the Document Conversion Engine is installed & usable.
            list ($documentEngineStarted, $documentEnginePID) = verifyDocumentConversionEngine();
            if (!$documentEngineStarted) {
              $OperationErrors = TRUE;
              errorEntry('Could not verify the Document Conversion Engine!', 15010, FALSE); }
            else {
              // / Perform the conversion with LibreOffice, sandboxed, one process per file.
              $returnData = runOcrOffice($workText, basename($newPathname), $UserExtension, $workFinished);
              // / Log the output of the operation to the logfile, if it is not blank.
              if ($Verbose && trim($returnData) !== '') logEntry('The converter (U-3) returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData))))); } } } }
      // / The finished file is given its name in the session, or the next free one.
      if ($folderWasMade && file_exists($workFinished)) {
        // / The values before them are shredded first, as redeclare() would, because a list() cannot pass through redeclare().
        purgeSensitiveMemory($EnableMemoryProtection, $fileWasPlaced, $placedName, $nameWasRefused);
        list ($fileWasPlaced, $placedName, $nameWasRefused) = placeSessionFile($workFinished, $verifiedFilename); }
      // / The folder is taken away whatever happened in it, so nothing a tool left outlives the file it read.
      if ($folderWasMade) removeWorkFolder($workFolder);
      // / Error handler for if the output file does not exist.
      if ($fileWasPlaced) {
        $loopCheck = TRUE;
        if ($Verbose) logEntry('Placed what OCR made of '.$file.' as '.$placedName.'.');
        // / A pipeline never prints, because the core decides what the interface receives.
        // / A stray warning printed here would be read by the interface as another output filename.
        array_push($OutputFilenames, $placedName); }
      else errorEntry('Could not create a file at '.$newPathname.'!', 15011, FALSE); }
    // / Record that at least one file in this request succeeded.
    // / $loopCheck is reset on every iteration, so without this the result would reflect
    // / only the LAST file rather than the whole request.
    if ($loopCheck) $anyFileSucceeded = TRUE; }
  // / Error handler for if any failures happened during file loops.
  if ($anyFileSucceeded) $OperationSuccessful = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $exitStatus, $file, $pathname, $oldPathname, $oldExtension, $inputExtension, $newPathname, $doc1array, $img1array, $pdf1array, $clean, $copy, $skip, $allowedOCR, $variableIsSanitized, $loopCheck, $anyFileSucceeded, $ocrCommand, $toolMayRun, $fileIsVerified, $scanComplete, $virusFound, $documentEngineStarted, $documentEnginePID, $returnData,
    $ocrToolsAreValid, $tesseractBinary, $pdftotextBinary, $imageBinary, $ghostscriptBinary, $policyFolder, $policyVariables, $PDFWorkSelected, $UserFilename, $UserExtension, $Method, $verifiedFilename, $methodIsAutomatic, $textIsUsable, $textWasRead, $textHasWords,
    $folderWasMade, $inputWasStaged, $textRouteRan, $pdfIsUsable, $scanWasRead, $scanFailed, $fileWasPlaced, $placedName, $nameWasRefused, $workFolder, $workInput, $workText, $workPrefix, $workPdf, $workFinished, $textNotice, $pageText, $stageNotice, $pdfNotice, $requestedMethod);
  return array($OperationSuccessful, $OperationErrors, $OutputFilenames); }
// / -----------------------------------------------------------------------------------

?>
