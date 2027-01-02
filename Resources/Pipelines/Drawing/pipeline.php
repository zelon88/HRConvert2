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
// / The Drawing pipeline's converter. pipelineCore.php loads it only to dispatch a Drawing conversion.
// / Error block 10000 through 10002 belongs to this pipeline.
// / Dia comes from verifiedToolPath().
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline converter cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to convert 2D vector drawing formats.
// / Dia handles diagram formats such as dxf, fig, vdx & wpg.
// / convertSVG() handles SVG with Inkscape, because Dia exports SVG without truly rendering it.
// / The binary comes from verifiedToolPath(), so the version verified is the version that runs.
// / Dia is a GTK application.
// / A conversion that fails inside a working sandbox points first to a missing display.
// / The sandbox's private /tmp hides any X socket outside it.
// / Dia draws the icon of a shape in a png beside it, which the shape names. The core places both, under the names the shape was made with. So the name of
// / the icon is chosen free in the session before Dia runs, from HRConvert2 v4.5.1, as a gltf's buffer's is. Until then Dia wrote the icon in the session,
// / over a png of the user's that had its name.
function convertDrawings($pathname, $newPathname, $extension) {
  // / Set variables.
  global $Verbose, $Lol, $Lolol, $DirSep, $SleepTimer, $EnableMemoryProtection;
  // / The six value pipeline contract. Success, errors, path, extension, filename & PID.
  // / The last two keep their defaults, & $WorkerPID stays 0 unless a detached process is supervised.
  $OutputFilename = basename($newPathname);
  $WorkerPID = 0;
  $ConversionSuccess = $ConversionErrors = $commandMayRun = $nameWasFound = FALSE;
  $drawingBinary = FALSE;
  $returnData = $diaCommand = $drawnPath = $freeName = '';
  $stopper = $exitStatus = 0;
  $sleepTime = $SleepTimer;
  // / Locate & verify Dia. A path is returned only when both succeeded.
  $drawingBinary = verifiedToolPath('Dia');
  if ($drawingBinary === FALSE) {
    $ConversionErrors = TRUE;
    errorEntry('The installed Dia version is missing, unidentifiable, or too old!', 10002, FALSE); }
  else {
    // / A shape is drawn under a name whose png is free, & has its own name again once Dia is done. Every other format is drawn under its own.
    if (strtolower((string)pathinfo($newPathname, PATHINFO_EXTENSION)) === 'shape') list ($nameWasFound, $freeName) = findCompanionName(pathinfo($newPathname, PATHINFO_FILENAME), 'png');
    $drawnPath = ($nameWasFound ? dirname($newPathname).$DirSep.$freeName.'.shape' : $newPathname);
    // / Build & sandbox the command once. It does not change between retries.
    $diaCommand = escapeshellarg($drawingBinary).' '.escapeshellarg($pathname).' -e '.escapeshellarg($drawnPath);
    list ($commandMayRun, $diaCommand) = sandboxCommand($diaCommand, $pathname, $drawnPath, FALSE, 'dia');
    if (!$commandMayRun) {
      $ConversionErrors = TRUE;
      errorEntry('Bubblewrap is missing or non functional, so this drawing conversion cannot be isolated! '.answerSandboxRefusal(10001), 10001, FALSE); }
    else {
      if ($Verbose) logEntry('Converting drawing.');
      // / Attempt the conversion, & stop at the first attempt that leaves a file. From v5.1.7 a converter that ran to its end
      // / & left none is not asked again, because it would leave none again, & one a signal stopped is, as pipelineRetryIsDue() decides.
      while (pipelineRetryIsDue($drawnPath, $stopper, $exitStatus)) {
        // / If the last conversion attempt failed, wait a moment before trying again.
        if ($stopper !== 0) sleep($sleepTime++);
        list ($returnData, $exitStatus) = runPipelineCommand($diaCommand);
        // / Count the number of conversions to avoid infinite loops.
        $stopper++; }
      if ($drawnPath !== $newPathname && is_file($drawnPath) && !is_link($drawnPath)) @rename($drawnPath, $newPathname);
      // / Log the output of the operation to the logfile, if it is not blank.
      if ($Verbose && trim($returnData) !== '') logEntry('Dia returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData)))));
      // / Every attempt was made & none left a file.
      // / What the converter printed is logged above, with --Enhanced Logging Verbosity-- on.
      if (!file_exists($newPathname)) {
        $ConversionErrors = TRUE;
        errorEntry('The drawing converter produced no file after '.$stopper.' attempt(s)!', 10000, FALSE); }
      // / The output file is the only verdict on whether the conversion produced anything.
      // / This check must stay inside the gates, or a stale output file from an earlier
      // / attempt would report success for a conversion that was refused & never ran.
      if (file_exists($newPathname)) $ConversionSuccess = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $returnData, $stopper, $exitStatus, $pathname, $sleepTime, $diaCommand, $drawnPath, $freeName, $nameWasFound, $drawingBinary, $commandMayRun);
  return array($ConversionSuccess, $ConversionErrors, $newPathname, $extension, $OutputFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------

?>
