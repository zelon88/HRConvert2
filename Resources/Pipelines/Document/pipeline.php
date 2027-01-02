<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 8/17/2026 by Justin Grimes, www.github.com/zelon88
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
// / The Document pipeline's converter. pipelineCore.php loads it only to dispatch a Document conversion.
// / Error block 2005, 7000 through 7002 belongs to this pipeline.
// / It declares the LibreOffice shared module, which Pipeline Core loads before it.
// / The XPS branch runs the xpstopdf GXPS Utils verified, from v5.1.7, under the gxps profile. It ran xpstopdf by name until then.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to convert document formats.
function convertDocuments($pathname, $newPathname, $extension) {
  // / Set variables.
  global $Verbose, $Lol, $Lolol, $SleepTimer, $EnableMemoryProtection;
  // / The six value pipeline contract. Success, errors, path, extension, filename & PID.
  // / The last two keep their defaults, & $WorkerPID stays 0 unless a detached process is supervised.
  $OutputFilename = basename($newPathname);
  $WorkerPID = 0;
  $ConversionSuccess = $ConversionErrors = $documentEngineStarted = $conversionCompleted = $commandMayRun = $converterWasRefused = $converterWasStopped = FALSE;
  // / This initializes TRUE, because a converter is taken to have run until it is refused.
  $converterRan = TRUE;
  $xpsBinary = FALSE;
  $returnData = $xpsCommand = $sandboxedCommand = '';
  $stopper = $documentEnginePID = $xpsExitCode = 0;
  $xpsOutput = array();
  $sleepTime = $SleepTimer;
  $arrayxpsi = array('xps', 'oxps');
  $oldExtension = getExtension($pathname);
  // / The following code verifies that the Document Conversion Engine is installed & usable.
  list ($documentEngineStarted, $documentEnginePID) = verifyDocumentConversionEngine();
  if (!$documentEngineStarted) {
    $ConversionErrors = TRUE;
    errorEntry('Could not verify the Document Conversion Engine!', 7000, FALSE); }
  else if ($Verbose) logEntry('Verified the Document Conversion Engine.');
  // / The following code performs the actual document conversion.
  if ($documentEngineStarted) {
    if ($Verbose) logEntry('Converting document.');
    // / An XPS file is converted by GXPS Utils, which is verified once, as every tool is, from v5.1.7. One that is missing or unusable
    // / refuses the conversion before any attempt, so it is written once & 7001 does not follow it.
    if (in_array(strtolower($oldExtension), $arrayxpsi)) {
      $xpsBinary = verifiedToolPath('GXPS Utils');
      if ($xpsBinary === FALSE) {
        $converterWasRefused = TRUE;
        errorEntry('GXPS Utils is missing, unidentifiable, or unusable, so this XPS conversion cannot run!', 7002, FALSE); } }
    // / Attempt the conversion, & stop at the first attempt that leaves a file.
    // / A converter that ran to its end & left no file is not asked again, from v4.3.0, because it would leave none again. LibreOffice has
    // / no filter for many pairs, & a document it cannot open it cannot open twice. Only one something outside it stopped, as a memory
    // / ceiling or a supervisor stops one, is asked again, as many times as --File Operation Retry Count-- allows. One that crashed is
    // / not, from v5.0.0, because it would crash again, as pipelineCommandWasStopped() decides. Until v4.3.0 every attempt
    // / was made, & each waited a second longer than the last, so a pair LibreOffice has no filter for was refused after a quarter minute.
    // / A converter that was refused is not asked again, from v4.2.8, because it would be refused again. A conversion no sandbox could
    // / be built for was refused & warned of once for every attempt, & then reported as producing no file after every one of them.
    while (!$converterWasRefused && ($stopper === 0 or $converterWasStopped) && pipelineAttemptIsDue($newPathname, $stopper)) {
      // / If the last conversion attempt failed, wait a moment before trying again.
      if ($stopper !== 0) sleep($sleepTime++);
      // / An XPS file is handled by xpstopdf, which is also sandboxed & also has no network.
      // / Every argument is escaped. An unescaped filename here was a command injection.
      // / The gxps profile never runs it without a sandbox, from v5.1.7, whatever --Require Sandbox-- says. Poppler's did until then.
      if (in_array(strtolower($oldExtension), $arrayxpsi)) {
        $xpsCommand = escapeshellarg((string)$xpsBinary).' '.escapeshellarg($pathname).' '.escapeshellarg($newPathname);
        list ($commandMayRun, $sandboxedCommand) = sandboxCommand($xpsCommand, $pathname, $newPathname, FALSE, 'gxps');
        redeclare($converterRan, $commandMayRun);
        if (!$commandMayRun) errorEntry('An XPS conversion was refused because no sandbox could be built! '.answerSandboxRefusal(2005), 2005, FALSE);
        // / Its exit code is kept, so one a signal stopped is told from one that ran to its end, from v4.3.0.
        else {
          redeclare($xpsOutput, array());
          exec($sandboxedCommand.' 2>&1', $xpsOutput, $xpsExitCode);
          redeclare($returnData, implode(PHP_EOL, $xpsOutput));
          // / What an xpstopdf the time limit stopped or a signal ended left is not the document, from v5.1.7, so it is removed.
          discardInterruptedOutput($newPathname, $xpsExitCode);
          redeclare($converterWasStopped, pipelineCommandWasStopped($xpsExitCode)); } }
      // / Everything else goes to LibreOffice, one sandboxed process per conversion.
      // / The shared module says why it did not run, so nothing more is said of it here.
      else list ($conversionCompleted, $returnData, $converterRan, $converterWasStopped) = convertWithLibreOffice($pathname, $newPathname, $extension);
      if (!$converterRan) $converterWasRefused = TRUE;
      if ($Verbose && $converterWasStopped) logEntry('The document converter was stopped before it finished, so it is asked again where --File Operation Retry Count-- allows.');
      // / Count the number of conversions to avoid infinite loops.
      $stopper++; }
    // / Log the output of the operation to the logfile, if it is not blank.
    if ($Verbose && trim((string)$returnData) !== '') logEntry('The document converter returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim((string)$returnData)))));
    // / Every attempt was made & none left a file.
    // / What the converter printed is logged above, with --Enhanced Logging Verbosity-- on.
    // / A LibreOffice its ceiling killed is named in a warning above, by the shared module.
    // / A converter that was refused has said why already, so the conversion fails without a second error.
    if (!file_exists($newPathname)) {
      $ConversionErrors = TRUE;
      if (!$converterWasRefused) errorEntry('The document converter produced no file after '.$stopper.' attempt(s)!', 7001, FALSE); } }
  if (file_exists($newPathname)) $ConversionSuccess = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stopper, $pathname, $returnData, $documentEngineStarted, $documentEnginePID, $conversionCompleted, $commandMayRun, $converterRan, $converterWasRefused, $converterWasStopped, $xpsBinary, $xpsCommand, $xpsOutput, $xpsExitCode, $sandboxedCommand, $sleepTime, $oldExtension, $arrayxpsi);
  return array($ConversionSuccess, $ConversionErrors, $newPathname, $extension, $OutputFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------

?>
