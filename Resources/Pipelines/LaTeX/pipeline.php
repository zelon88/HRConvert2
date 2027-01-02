<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 11/16/2026 by Justin Grimes, www.github.com/zelon88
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
// / v5.1.7ur.
// / The LaTeX pipeline's converter. pipelineCore.php loads it only to dispatch a LaTeX conversion.
// / Error block 45000 through 45005 belongs to this pipeline.
// / XeLaTeX comes from verifiedToolPath().
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline converter cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to read why TeX stopped, from the log it wrote.
// / Accepts the path of the log. Returns the first line TeX marked as an error, cleaned to print, or an empty string where there is none.
// / TeX marks an error with an exclamation mark at the start of a line, or, with -file-line-error, with the file & the line it stopped at.
// / A document that typeset to nothing logs that it had no pages, which is said in the same way, because it is why there is no PDF.
// / What a document says is in that line, so a control character becomes a space & the line is cut at 200 characters before anything prints it.
// / The log is read only where it is a plain file with one name, from v5.1.7, by the kernel's readFileWithoutFollowing(), because TeX writes it
// / in a folder a document can write in too. A log that is something else is named in a warning.
function latexFirstError($logPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FirstError = '';
  $logText = $logLine = $readNotice = '';
  $logWasRead = FALSE;
  $logLines = array();
  list ($logWasRead, $logText, $readNotice) = readFileWithoutFollowing((string)$logPath, 1048576);
  if (!$logWasRead && (file_exists((string)$logPath) or is_link((string)$logPath))) warningEntry('TeX\'s log was not read, so why it stopped is not known. '.$readNotice);
  $logLines = preg_split('/\R/', (string)$logText);
  foreach ($logLines as $logLine) {
    if (preg_match('/^(!|[^\s:]+:[0-9]+: |No pages of output\.)/', $logLine) === 1) {
      $FirstError = substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', $logLine)), 0, 200);
      break; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $logText, $logLine, $logLines, $logWasRead, $readNotice, $logPath);
  return $FirstError; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a typeset document needs a second pass.
// / Accepts the work folder. Returns TRUE where the log asks for one, or a table of contents or a list of figures or tables was written.
// / A cross reference, a table of contents & hyperref's bookmarks are read from the auxiliary files the pass before wrote, so the first pass leaves them empty.
// / Two passes settle almost every document, so a second asks for no third.
// / The log & each list count only where they are plain files, from v5.1.7. The log is read by the kernel's readFileWithoutFollowing(), as
// / latexFirstError() reads it, & a list is measured where it lies.
function latexNeedsRerun($workFolder) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $RerunIsNeeded = $logWasRead = FALSE;
  $logText = $listName = '';
  $listStatus = array();
  list ($logWasRead, $logText) = readFileWithoutFollowing($workFolder.$DirSep.'document.log', 4194304);
  if ($logWasRead && preg_match('/Rerun to get|Label\(s\) may have changed|Warning: File `[^\']*\' has changed/', (string)$logText) === 1) $RerunIsNeeded = TRUE;
  foreach (array('toc', 'lof', 'lot') as $listName) {
    clearstatcache(TRUE, $workFolder.$DirSep.'document.'.$listName);
    $listStatus = @lstat($workFolder.$DirSep.'document.'.$listName);
    if (is_array($listStatus) && ((int)$listStatus['mode'] & 0170000) === 0100000 && (int)$listStatus['size'] > 0) $RerunIsNeeded = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $logText, $logWasRead, $listName, $listStatus, $workFolder);
  return $RerunIsNeeded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put the document where TeX is to typeset it, from HRConvert2 v4.5.1.
// / Accepts the staged document, the work folder & whether TeX has just run a first pass there, in that order. Returns whether it is ready to be typeset.
// / Each pass is a run of its own, so it is given a new folder. After a first pass renewToolFolder() makes it, & what that pass wrote is carried into it,
// / because a second pass reads the cross references & the contents the first wrote beside the PDF.
// / TeX is set paranoid, so it writes no hidden file & makes no folder, & neither is carried. The document is copied again each time, so no pass typesets
// / one another pass changed.
function stageLaTeXPass($pathname, $workFolder, $passWasRun) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $PassIsReady = FALSE;
  $folderIsReady = TRUE;
  $carriedNames = array();
  $entryName = '';
  if ($passWasRun) {
    foreach ((array)@scandir($workFolder) as $entryName) if (is_string($entryName) && $entryName !== '' && $entryName[0] !== '.' && $entryName !== 'document.tex' && is_file($workFolder.$DirSep.$entryName)) $carriedNames[] = $entryName;
    $folderIsReady = renewToolFolder($workFolder, $carriedNames); }
  if ($folderIsReady) $PassIsReady = @copy((string)$pathname, $workFolder.$DirSep.'document.tex');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderIsReady, $carriedNames, $entryName, $pathname, $workFolder, $passWasRun);
  return $PassIsReady; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to typeset a LaTeX document into a PDF with XeLaTeX.
// / The document is copied into a folder of the conversion's own & typeset there, so the auxiliary files & the log TeX writes beside the PDF
// / never reach a user's folder, & only the PDF is moved out. runInWorkFolder() runs each pass there, & names the document by its name alone,
// / because paranoid TeX refuses a document named by an absolute path. TeX writes all it has to say to its log, so what it prints is not kept.
// / stageLaTeXPass() gives each pass, & each attempt, a new folder with the document in it, from HRConvert2 v4.5.1.
// / TeX is a programming language, so a document is a program. It runs in the sandbox, & is set paranoid, with openin_any & openout_any, so it
// / refuses a file named by an absolute path, a hidden file & a path above its folder, for reading & for writing, & with shell_escape off &
// / -no-shell-escape, so it runs no command. The settings are passed with the command rather than kept in the xelatex sandbox profile, because
// / they must hold where no sandbox could be built too. The Engine's time limit for LaTeX stops each pass, because a document can loop for
// / ever. It is --Maximum Per Conversion Runtime--'s from v5.1.7, & --LaTeX Conversion Timeout-- is retired.
// / A document is typeset alone, so one that includes another file, an image or a bibliography fails, & the error says the file was not found.
// / The function is longer than most, so it returns the six value contract, whose first value is its sanity check.
function typesetLaTeX($pathname, $newPathname, $extension) {
  // / Set variables.
  global $Verbose, $Lol, $DirSep, $SleepTimer, $EnableMemoryProtection;
  // / The six value pipeline contract. Success, errors, path, extension, filename & PID.
  $OutputFilename = basename($newPathname);
  $WorkerPID = 0;
  $ConversionSuccess = $ConversionErrors = $commandMayRun = $folderWasMade = $pdfWasPlaced = $timedOut = $texFinished = $pdfIsUsable = FALSE;
  $latexBinary = FALSE;
  $workFolder = $texPath = $pdfPath = $latexCommand = $toolStatus = $toolOutput = $firstError = $passOutput = $outputNotice = $copyNotice = '';
  $latexEnvironment = array();
  $exitStatus = -1;
  $stopper = $passNumber = $timeoutSeconds = 0;
  $limitSetting = '';
  $sleepTime = $SleepTimer;
  // / Locate & verify XeLaTeX. A path is returned only when both succeeded.
  $latexBinary = verifiedToolPath('XeLaTeX');
  if ($latexBinary === FALSE) {
    $ConversionErrors = TRUE;
    list ($toolStatus, $toolOutput) = verifiedToolVerdict('XeLaTeX');
    errorEntry('The installed XeLaTeX version is missing, unidentifiable, or too old!'.($toolStatus !== '' ? ' It is '.$toolStatus.($toolOutput !== '' ? ': '.$toolOutput : '.') : ''), 45001, FALSE); }
  else {
    // / The document is typeset as document.tex, so what TeX writes is named document & nothing a user named reaches a command.
    list ($folderWasMade, $workFolder) = makeSessionWorkFolder('latex');
    $texPath = $workFolder.$DirSep.'document.tex';
    $pdfPath = $workFolder.$DirSep.'document.pdf';
    if (!$folderWasMade or !stageLaTeXPass($pathname, $workFolder, FALSE)) {
      $ConversionErrors = TRUE;
      errorEntry('Could not stage '.basename((string)$pathname).' for typesetting!', 45004, FALSE); } }
  if (!$ConversionErrors) {
    // / Build & sandbox the command once. It does not change between passes or retries.
    // / The document & the PDF share the work folder, so the sandbox mounts it once, writable, as the folder TeX runs in.
    // / The document is named by its name alone, which is all paranoid TeX opens, so the sandbox has no path to rewrite.
    $latexEnvironment = array('openin_any' => 'p', 'openout_any' => 'p', 'shell_escape' => 'f');
    $latexCommand = escapeshellarg($latexBinary).' -no-shell-escape -interaction=nonstopmode -halt-on-error -file-line-error document.tex';
    list ($commandMayRun, $latexCommand) = sandboxCommand($latexCommand, $texPath, $pdfPath, FALSE, 'xelatex', '', $latexEnvironment);
    if (!$commandMayRun) {
      $ConversionErrors = TRUE;
      errorEntry('Bubblewrap is missing or non functional, so this LaTeX document cannot be typeset in isolation! '.answerSandboxRefusal(45002), 45002, FALSE); }
    else {
      if ($Verbose) logEntry('Typesetting a LaTeX document.');
      // / Attempt the typesetting, & stop at the first attempt that leaves a PDF. From v5.1.7 a converter that ran to its end
      // / & left none is not asked again, because it would leave none again, & one a signal stopped is, as pipelineRetryIsDue() decides.
      // / A document that ran out of time is not attempted again, because it would run out of time again, & one TeX finished with an
      // / error or with no pages is not attempted again either, because TeX would stop at the same line.
      while (!$timedOut && !$texFinished && pipelineRetryIsDue($pdfPath, $stopper, $exitStatus)) {
        // / If the last attempt failed, wait a moment before trying again. The folder is a new one by now, so the document is put in it.
        if ($stopper !== 0) sleep($sleepTime++);
        if ($stopper !== 0 && !stageLaTeXPass($pathname, $workFolder, FALSE)) break;
        // / The first pass always runs, & the second only where the first wrote a PDF & asks for one.
        for ($passNumber = 1; $passNumber <= 2; $passNumber++) {
          if ($passNumber === 2 && (!file_exists($pdfPath) or !latexNeedsRerun($workFolder) or !stageLaTeXPass($pathname, $workFolder, TRUE))) break;
          list ($exitStatus, $passOutput) = runInWorkFolder($latexCommand, $workFolder);
          // / TeX ends with a status other than 0 where it stopped, & a PDF it had begun is not the document, so it is removed.
          // / An exit status of 124 is the Engine's time limit reporting that it stopped TeX.
          if ($exitStatus !== 0) {
            @unlink($pdfPath);
            if ($exitStatus === 124) $timedOut = TRUE;
            break; } }
        // / The first error TeX logged names the cause, such as a package this server does not have, so it is said with the failure.
        if (!$timedOut && !file_exists($pdfPath)) {
          redeclare($firstError, latexFirstError($workFolder.$DirSep.'document.log'));
          if ($firstError !== '') $texFinished = TRUE; }
        // / Count the number of attempts to avoid infinite loops.
        $stopper++; }
      if ($Verbose && $firstError !== '') logEntry('XeLaTeX stopped at the following: '.$Lol.'  '.$firstError);
      if ($timedOut) {
        $ConversionErrors = TRUE;
        list ($timeoutSeconds, $limitSetting) = lastCommandLimit();
        errorEntry('The LaTeX typesetter was stopped after '.$timeoutSeconds.' seconds, as '.$limitSetting.' allows!', 45005, FALSE); }
      else if (!file_exists($pdfPath)) {
        $ConversionErrors = TRUE;
        errorEntry('The LaTeX typesetter produced no PDF after '.$stopper.' attempt(s)!'.($firstError !== '' ? ' '.$firstError : ''), 45000, FALSE); }
      // / Only the PDF leaves the work folder, & only as a plain file, from v5.1.7. The Engine's pipelineOutputIsUsable() holds it to one,
      // / & the kernel's copyFileWithoutFollowing() copies it out of the file it examined, so a name swapped in between is refused. The
      // / work folder goes with the copy TeX left, as it goes with everything else TeX wrote.
      else {
        list ($pdfIsUsable, $outputNotice) = pipelineOutputIsUsable($pdfPath);
        if (!$pdfIsUsable) warningEntry('The PDF TeX left was refused, so it was not moved to '.basename((string)$newPathname).'. '.$outputNotice);
        else {
          list ($pdfWasPlaced, $copyNotice) = copyFileWithoutFollowing($pdfPath, (string)$newPathname, 0666 & ~umask());
          if (!$pdfWasPlaced) warningEntry('The PDF TeX left could not be copied as a plain file to '.basename((string)$newPathname).'. '.$copyNotice); }
        if (!$pdfWasPlaced) {
          $ConversionErrors = TRUE;
          errorEntry('Could not move the typeset PDF to '.basename((string)$newPathname).'!', 45003, FALSE); } }
      // / The output file is the only verdict on whether the conversion produced anything.
      if ($pdfWasPlaced && file_exists($newPathname)) $ConversionSuccess = TRUE; } }
  if ($folderWasMade) removeWorkFolder($workFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $commandMayRun, $folderWasMade, $pdfWasPlaced, $pdfIsUsable, $timedOut, $texFinished, $latexBinary, $workFolder, $texPath, $pdfPath, $latexCommand, $toolStatus, $toolOutput, $firstError, $passOutput, $outputNotice, $copyNotice, $latexEnvironment, $exitStatus, $stopper, $passNumber, $sleepTime, $timeoutSeconds, $limitSetting, $pathname);
  return array($ConversionSuccess, $ConversionErrors, $newPathname, $extension, $OutputFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------

?>
