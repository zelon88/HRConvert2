<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 11/12/2026 by Justin Grimes, www.github.com/zelon88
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
// / The Scan pipeline. pipelineCore.php loads it only to dispatch a Scan operation.
// / Error blocks 16000 through 16003, 17000 & 17001, 19000 & 19001, & 20000 & 20001 belong to this pipeline.
// / Scan is an operation pipeline. It takes the files a user asked to have scanned & changes none of them.
// / It scans each one with ClamAV, ScanCore or both, through runVirusScan(), & writes the report a user downloads.
// / It returns three values, the third being whether any file was found infected, which were found suspicious, which were not scanned in full
// / & where the report is.
// / A pipeline never prints. See contract 6.
// / It is dispatched by runOperationPipeline('Scan'), never through convert().
// / Until v4.1.6 this was userVirusScan() & its helpers in convertCore.php, & every error number they raised came with them.
// / Each scanner keeps a log, which is placed in the session's folder once it is whole, & the report joins them in the session's temporary folder.
// / Their paths are worked out here from the session's folders, & each helper is handed the path it writes.
// / verifyFile() is the Engine's.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to add text to a log or a report of a scan, from v5.1.7.
// / Accepts the path & the text, in that order. Returns TRUE when all of it was written.
// / It is opened as the kernel's openFileWithoutFollowing() opens a file, so a new one is made new & only a plain file is added to.
function addToScanLog($logPath, $logText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TextWasAdded = FALSE;
  $logHandle = $logWasCreated = FALSE;
  $openNotice = '';
  list ($logHandle, $logWasCreated, $openNotice) = openFileWithoutFollowing((string)$logPath, 0666 & ~umask());
  if ($logHandle === FALSE) warningEntry('A scan could not write its log or its report. '.$openNotice);
  else {
    $TextWasAdded = (@fwrite($logHandle, (string)$logText) === strlen((string)$logText));
    @fclose($logHandle); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $logHandle, $logWasCreated, $openNotice, $logPath, $logText);
  return $TextWasAdded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to begin a log or a report of a scan, from v5.1.7, in the place of any that has its name.
// / Accepts the path & the text it begins with, in that order.
// / Returns whether whatever had the name is gone & whether the file was begun, in that order. The caller raises its own error for either.
// / Whatever has the name is removed as a name, & the new file is made new.
function beginScanLog($logPath, $firstText) {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  $StaleIsGone = $LogWasBegun = FALSE;
  $removalNotice = '';
  clearstatcache(TRUE, (string)$logPath);
  if ($Verbose && is_array(@lstat((string)$logPath))) logEntry('Deleting stale file '.$logPath.'.');
  list ($StaleIsGone, $removalNotice) = removeFileWithoutFollowing((string)$logPath);
  if ($StaleIsGone) $LogWasBegun = addToScanLog($logPath, $firstText);
  if ($Verbose && $LogWasBegun) logEntry('Created a file at '.$logPath.'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $removalNotice, $logPath, $firstText);
  return array($StaleIsGone, $LogWasBegun); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a scanner's log for the report, from v5.1.7. Accepts its path. Returns what it holds, or nothing where it is not a
// / plain file.
function readScanLog($logPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LogText = $readNotice = '';
  $logWasRead = FALSE;
  list ($logWasRead, $LogText, $readNotice) = readFileWithoutFollowing((string)$logPath, PHP_INT_MAX);
  if (!$logWasRead) warningEntry('A scan could not read a scanner\'s log for its report. '.$readNotice);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LogText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $logWasRead, $readNotice, $logPath);
  return $LogText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to start a fresh log for each scanner a scan will run.
// / Accepts the scan type, which is clamav, scancore or all, & the paths of the ClamAV & ScanCore logs, in that order.
// / Returns TRUE when every log the scan needs was started.
// / A scan with every scanner resets both logs, so its report carries no earlier scan's lines.
// / A log is written in a folder of the scan's own, from HRConvert2 v4.5.1, & takes its name in the session once the scan is over, as
// / placeScanLogs() says. The one an earlier scan placed there goes first, as it always has.
function verifyUserVirusLogs($type, $clamLogPath, $scanCoreLogPath) {
  // / Set variables.
  global $Time, $SesHash3, $Lol, $ConvertDir, $EnableMemoryProtection;
  $LogsExist = $earlierIsGone = $staleIsGone = $logWasBegun = FALSE;
  $removalNotice = '';
  // / Begin the User ClamAV Virus Log file if needed.
  if ($type === 'clamav' or $type === 'all') {
    list ($earlierIsGone, $removalNotice) = removeFileWithoutFollowing($ConvertDir.basename((string)$clamLogPath));
    list ($staleIsGone, $logWasBegun) = beginScanLog($clamLogPath, 'Op-Act, '.$Time.', '.$SesHash3.': Created a User Clam Log File.'.$Lol);
    // / Make sure that a stale file was deleted if required or creating a new one will cause problems.
    if (!$earlierIsGone or !$staleIsGone) errorEntry('Could not delete stale file '.$clamLogPath.'!', 16000, TRUE);
    else if (!$logWasBegun) errorEntry('Could not create a file at '.$clamLogPath.'!', 16001, TRUE);
    else $LogsExist = TRUE; }
  // / Begin the User ScanCore Virus Log file if needed.
  if ($type === 'scancore' or $type === 'all') {
    list ($earlierIsGone, $removalNotice) = removeFileWithoutFollowing($ConvertDir.basename((string)$scanCoreLogPath));
    list ($staleIsGone, $logWasBegun) = beginScanLog($scanCoreLogPath, 'Op-Act, '.$Time.', '.$SesHash3.': Created a User ScanCore Log File.'.$Lol);
    // / Make sure that a stale file was deleted if required or creating a new one will cause problems.
    if (!$earlierIsGone or !$staleIsGone) errorEntry('Could not delete stale file '.$scanCoreLogPath.'!', 16002, TRUE);
    else if (!$logWasBegun) errorEntry('Could not create a file at '.$scanCoreLogPath.'!', 16003, TRUE);
    else $LogsExist = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $earlierIsGone, $staleIsGone, $logWasBegun, $removalNotice, $type, $clamLogPath, $scanCoreLogPath);
  return $LogsExist; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to place each scanner's log in the session once a scan is over, from HRConvert2 v4.5.1.
// / Accepts the scan type, which is clamav, scancore or all, & the paths of the ClamAV & ScanCore logs, in that order.
// / Returns TRUE when every log the scan wrote was placed. The report is made of them first, because placing one moves it.
// / Until v4.5.1 each was written in the session, so a user's list showed a log that was still being written.
function placeScanLogs($type, $clamLogPath, $scanCoreLogPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LogsWerePlaced = TRUE;
  $logPath = $placedName = '';
  $logPaths = array();
  $logWasPlaced = $nameWasRefused = FALSE;
  if ($type === 'clamav' or $type === 'all') $logPaths[] = (string)$clamLogPath;
  if ($type === 'scancore' or $type === 'all') $logPaths[] = (string)$scanCoreLogPath;
  foreach ($logPaths as $logPath) {
    // / The values before them are shredded first, as redeclare() would, because a list() cannot pass through redeclare().
    purgeSensitiveMemory($EnableMemoryProtection, $logWasPlaced, $placedName, $nameWasRefused);
    list ($logWasPlaced, $placedName, $nameWasRefused) = placeSessionFile($logPath, basename($logPath));
    if (!$logWasPlaced) {
      $LogsWerePlaced = FALSE;
      warningEntry('The scanner\'s log '.basename($logPath).' could not be placed in the session. The report a user reads holds what it says.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $logPath, $placedName, $logPaths, $logWasPlaced, $nameWasRefused, $type, $clamLogPath, $scanCoreLogPath);
  return $LogsWerePlaced; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to format a log entry & write it to a scanner's log.
// / Accepts the entry & the path of the log it belongs in, in that order.
// / Returns TRUE when the entry was written.
function userVirusLogEntry($Entry, $logPath) {
  // / Set variables.
  global $Time, $SesHash3, $Lol, $EnableMemoryProtection;
  $LogWritten = FALSE;
  // / Format the input string into a log entry & write it to the scanner's log.
  $LogWritten = addToScanLog($logPath, 'Op-Act, '.$Time.', '.$SesHash3.': '.$Entry.$Lol);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $logPath);
  return $LogWritten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to scan user supplied files on demand with one scanner.
// / Accepts the files to scan, the scanner's name as runVirusScan knows it, the name a user reads
// / & the path of that scanner's log, in that order.
// / Returns whether any file was given a verdict, whether anything went wrong, whether any
// / file was found infected, the files found suspicious, the files found infected, the files the scanner could not read in full, the files it reached a
// / verdict on, the files it gave no answer on & why it ended before its last file, in that order. The last three are from HRConvert2 v4.5.1.
// / Every scan goes through runVirusScan, the dispatcher that uploads, fetched files & the OCR pipeline already use.
// / The user is told a verdict for each of their own files, which is infected, suspicious, not scanned in full, clean or not scanned.
// / Suspicious is ScanCore's word for a match that is not a hash, from v4.2.3, & a suspicious file is not an infected one.
// / Incomplete is a scanner's own word for a file it could not read all of, such as an encrypted archive, & such a file is not known to be clean.
// / Under each verdict is what the scanner said about the file, where it says it for a user, as ScanCore does from v4.2.3.
// / ScanCore names what it matched & what a file may contain, executable code or a file or URL handler, & each line names the file as the user does.
// / Until v4.2.3 everything a scanner said was counted for the administrator's log & discarded, so a suspicious file read as clean.
// / Each file is judged on its own.
// / A file the scanner gave no verdict is reported as one that was not scanned, with the reason, from HRConvert2 v4.5.0, & never as clean.
// / One the scanner gave no answer on, because it failed or was stopped for its time, was not scanned, & is returned apart from one it could not read in full, from
// / HRConvert2 v4.5.1, so a user is told of it outside the report & nothing that comes after the scan is given it.
// / One ClamAV stopped reading at a limit of its own was read in part, so it is reported as not scanned in full, with the limit, from HRConvert2
// / v4.5.1. Until then the report said that no verdict was reached, as it does of one no scanner could read any of.
// / A scanner that failed after it named a threat has still named one, from HRConvert2 v4.5.1. Until then such a file was reported as not scanned.
// / Each file is a scan of its own, & runVirusScan() gives each a scan's time, from HRConvert2 v4.5.1. Until then a group was held to the running
// / time of one conversion, & one that took longer was ended with its workflow. Purple_Team NCR-0094.
// / A workflow that was asked to stop, or has run too long, ends the scan before its next file, & the report says so. Why is stopped or runtime.
function userScanWithScanner($FilesToScan, $scannerName, $scannerLabel, $logPath) {
  // / Set variables.
  global $Verbose, $ConvertDir, $EnableMemoryProtection;
  $OperationSuccessful = $OperationErrors = $UserVirusFound = FALSE;
  $SuspiciousFiles = $InfectedFiles = $IncompleteFiles = $JudgedFiles = $UnansweredFiles = array();
  $EndReason = '';
  $userFilename = $userExtension = $clean = $copy = $variableIsSanitized = $fileIsVerified = FALSE;
  $scanCompleted = $threatWasFound = $wasReadInPart = FALSE;
  $skip = TRUE;
  $scanFindings = $scanVerdicts = $scannerLines = array();
  $file = $txt = $scannerUsed = $pathname = $oldPathname = $oldExtension = $newPathname = $verifiedFilename = $fileVerdict = $scannerLine = '';
  $sanitizeError = $verifyError = 0;
  // / Each scanner keeps the error numbers it has always had, so a log still says which one.
  $sanitizeError = ($scannerName === 'clamav') ? 17000 : 19000;
  $verifyError = ($scannerName === 'clamav') ? 17001 : 19001;
  $txt = 'Initiating User Virus Scan with '.$scannerLabel.'.';
  userVirusLogEntry($txt, $logPath);
  if ($Verbose) logEntry($txt);
  if (!is_array($FilesToScan)) $FilesToScan = array($FilesToScan);
  foreach ($FilesToScan as $file) {
    // / A user who stops a workflow, or an administrator who limits one, does not wait for every file of a group.
    if (function_exists('workflowMustEnd')) redeclare($EndReason, workflowMustEnd());
    if ($EndReason !== '') {
      $OperationErrors = TRUE;
      redeclare($txt, 'The scan ended before '.printableText((string)$file, TRUE).', because the workflow '.($EndReason === 'stopped' ? 'was asked to stop.' : 'had run as long as one may.'));
      logEntry($txt);
      userVirusLogEntry($txt, $logPath);
      break; }
    list ($file, $variableIsSanitized) = sanitize($file, TRUE);
    if (!$variableIsSanitized or !is_string($file) or $file === '' or $file === '.' or $file === '..' or $file === 'index.html') {
      $OperationErrors = TRUE;
      errorEntry('Could not sanitize the input file!', $sanitizeError, FALSE);
      continue; }
    if ($Verbose) logEntry('User selected to perform a '.$scannerLabel.' scan on file '.$file.'.');
    list ($fileIsVerified, $pathname, $oldPathname, $oldExtension, $newPathname, $verifiedFilename) = verifyFile($file, $userFilename, $userExtension, $clean, $copy, $skip);
    if (!$fileIsVerified) {
      $OperationErrors = TRUE;
      $UnansweredFiles[] = $file;
      errorEntry('Could not verify the input file.', $verifyError, FALSE);
      continue; }
    $txt = 'Scanning '.$file.'.';
    if ($Verbose) logEntry($txt);
    userVirusLogEntry($txt, $logPath);
    list ($scanCompleted, $threatWasFound, $scanFindings, $scannerUsed, $scanVerdicts) = runVirusScan(array($ConvertDir.$file), $scannerName);
    if ($Verbose) logEntry($scannerLabel.' reported '.count($scanFindings).' finding(s) for '.$file.'.');
    // / A detection is a detection whatever a verdict says, so the verdict is read only where nothing was found.
    // / A file the scanner gave no verdict has none here, from HRConvert2 v4.5.0, & is reported below as one that was not scanned.
    redeclare($fileVerdict, $threatWasFound ? 'infected' : (string)($scanVerdicts[$ConvertDir.$file]['Verdict'] ?? ''));
    redeclare($scannerLines, (isset($scanVerdicts[$ConvertDir.$file]['Lines']) && is_array($scanVerdicts[$ConvertDir.$file]['Lines'])) ? $scanVerdicts[$ConvertDir.$file]['Lines'] : array());
    redeclare($wasReadInPart, ($fileVerdict === 'incomplete' && ($scanVerdicts[$ConvertDir.$file]['ReadInPart'] ?? FALSE) === TRUE));
    if (($scanCompleted or $wasReadInPart) && $fileVerdict !== '') $JudgedFiles[] = $file;
    // / A scan that did not finish is not a clean result & is never reported as one.
    if (!$scanCompleted) $OperationErrors = TRUE;
    if (!$scanCompleted && !$wasReadInPart && $fileVerdict !== 'infected') {
      $UnansweredFiles[] = $file;
      warningEntry($scannerLabel.' could not scan '.$file.' for a user.');
      userVirusLogEntry($file.' could not be scanned. No verdict was reached.', $logPath); }
    else if ($fileVerdict === 'infected') {
      $OperationSuccessful = $UserVirusFound = TRUE;
      $InfectedFiles[] = $file;
      $txt = 'Potentially infected file detected at '.$file.'!';
      warningEntry($txt);
      userVirusLogEntry($txt, $logPath); }
    else if ($fileVerdict === 'suspicious') {
      $OperationSuccessful = TRUE;
      $SuspiciousFiles[] = $file;
      warningEntry('Suspicious file detected at '.$file.'.');
      userVirusLogEntry('Suspicious file detected at '.$file.'. A suspicious file is not confirmed infected.', $logPath); }
    else if ($fileVerdict === 'incomplete') {
      $OperationSuccessful = TRUE;
      $IncompleteFiles[] = $file;
      warningEntry($scannerLabel.' could not inspect all of '.$file.'.');
      userVirusLogEntry($file.' was not scanned in full. A file not scanned in full is not known to be clean.', $logPath); }
    else if ($fileVerdict === 'clean') {
      $OperationSuccessful = TRUE;
      $txt = 'No infection detected in '.$file.'.';
      if ($Verbose) logEntry($txt);
      userVirusLogEntry($txt, $logPath); }
    // / Only a file its scanner called clean is reported so, from HRConvert2 v4.5.0. A scanner passes over a file that is not there & gives
    // / it no verdict, & until then that was read as clean, so a user was told that a file their session no longer held was not infected.
    // / Purple_Team NCR-0075.
    else {
      $OperationErrors = TRUE;
      $UnansweredFiles[] = $file;
      clearstatcache(TRUE, $ConvertDir.$file);
      redeclare($txt, $file.' was not scanned, because '.(file_exists($ConvertDir.$file) ? $scannerLabel.' gave no verdict on it.' : 'it is no longer in this session.'));
      warningEntry('A user asked for a scan of a file & no verdict was reached. '.$txt);
      userVirusLogEntry($txt, $logPath); }
    if ($scanCompleted or $wasReadInPart or $fileVerdict === 'infected') foreach ($scannerLines as $scannerLine) userVirusLogEntry($scannerLine, $logPath); }
  // / A scan that gave no file a verdict does not get to end with the word Complete, nor does one that ended before its last file.
  $txt = $scannerLabel.' Virus Scan '.(!$OperationSuccessful ? 'DID NOT RUN.' : (($EndReason !== '') ? 'DID NOT FINISH.' : 'Complete.'));
  if ($Verbose) logEntry($txt);
  userVirusLogEntry($txt, $logPath);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $userFilename, $userExtension, $clean, $copy, $variableIsSanitized, $fileIsVerified, $scanCompleted, $threatWasFound, $wasReadInPart, $skip, $scanFindings, $scanVerdicts, $scannerLines, $file, $txt, $scannerUsed, $pathname, $oldPathname, $oldExtension, $newPathname, $verifiedFilename, $fileVerdict, $scannerLine, $sanitizeError, $verifyError, $scannerName, $scannerLabel, $logPath);
  return array($OperationSuccessful, $OperationErrors, $UserVirusFound, $SuspiciousFiles, $InfectedFiles, $IncompleteFiles, $JudgedFiles, $UnansweredFiles, $EndReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to process the results of a User Virus Scan & check for any failures or errors.
// / Type can be either 'clamav', 'scancore', or 'all'.
function checkUserVirusScanResults($type, $scan1Complete, $scan1Errors, $scan2Complete, $scan2Errors) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ScanComplete = $ScanErrors = FALSE;
  // / Check that all the input check results are valid.
  if (!is_bool($scan1Complete)) $scan1Complete = FALSE;
  if (!is_bool($scan1Errors)) $scan1Errors = FALSE;
  if (!is_bool($scan2Complete)) $scan2Complete = FALSE;
  if (!is_bool($scan2Errors)) $scan2Errors = FALSE;
  // / A scanner's report is always delivered, even one saying the scan did not run, so the operation is complete & the errors flag carries a failure.
  // / A scanner that gave no file a verdict has already set its own errors flag.
  // / Both scanners are held to that in 'all' mode too.
  if ($type == 'all') {
    $ScanComplete = TRUE;
    if ($scan1Errors or $scan2Errors) $ScanErrors = TRUE; }
  // / Set results using only ClamAV output.
  if ($type == 'clamav') {
    $ScanComplete = TRUE;
    if ($scan1Errors) $ScanErrors = TRUE; }
  // / Set results using only ScanCore output.
  if ($type == 'scancore') {
    $ScanComplete = TRUE;
    if ($scan2Errors) $ScanErrors = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $type, $scan1Complete, $scan1Errors, $scan2Complete, $scan2Errors);
  return array($ScanComplete, $ScanErrors); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to start a fresh report.
// / Accepts the path the report is written to. Returns TRUE when an empty report is in place.
function verifyConsolidatedLogFile($reportPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConsolidatedLogsExist = $staleIsGone = FALSE;
  // / Remove the old Consolidated Virus Log file if one already exists, & begin an empty one.
  list ($staleIsGone, $ConsolidatedLogsExist) = beginScanLog($reportPath, '');
  // / Make sure that a stale file was deleted if required or creating a new one will cause problems.
  if (!$staleIsGone) errorEntry('Could not delete stale file '.$reportPath.'!', 20000, TRUE);
  else if (!$ConsolidatedLogsExist) errorEntry('Could not create a file at '.$reportPath.'!', 20001, TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $staleIsGone, $reportPath);
  return $ConsolidatedLogsExist; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to gather each scanner's log into the one report a user reads.
// / Accepts the scan type, which is clamav, scancore or all, the paths of the ClamAV & ScanCore logs & the report's path, in that order.
// / Returns whether the report exists & whether anything went wrong writing it, in that order.
function consolidateLogs($type, $clamLogPath, $scanCoreLogPath, $reportPath) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $ConsolidatedLogsExist = $ConsolidatedLogErrors = $logWrittenA = $logWrittenB = $logWrittenC = $logWrittenD = $logWrittenE = FALSE;
  $userClamLogData = $userScanCoreLogData = $txt = '';
  $spacer = '----------';
  $ConsolidatedLogsExist = verifyConsolidatedLogFile($reportPath);
  if ($type === 'clamav') {
    // / Load the User Clam Log File into memory.
    $userClamLogData = readScanLog($clamLogPath);
    $logWrittenA = addToScanLog($reportPath, $userClamLogData.$Lol.$spacer.$Lol); }
  if ($type === 'scancore') {
    // / Load the User Scan Core Log File into memory.
    $userScanCoreLogData = readScanLog($scanCoreLogPath);
    $logWrittenB = addToScanLog($reportPath, $userScanCoreLogData.$Lol.$spacer.$Lol); }
  if ($type === 'all') {
    // / Head the report, then append both scanners' logs beneath it.
    $txt = 'User selected to scan files with all available scanners.';
    $logWrittenC = addToScanLog($reportPath, $txt.$Lol.$spacer.$Lol);
    $userClamLogData = readScanLog($clamLogPath);
    $logWrittenD = addToScanLog($reportPath, $userClamLogData.$Lol.$spacer.$Lol);
    $userScanCoreLogData = readScanLog($scanCoreLogPath);
    $logWrittenE = addToScanLog($reportPath, $userScanCoreLogData.$Lol.$spacer.$Lol); }
  // / Check to be sure that the report was written.
  if ($type === 'clamav' && $logWrittenA === FALSE) $ConsolidatedLogErrors = TRUE;
  if ($type === 'scancore' && $logWrittenB === FALSE) $ConsolidatedLogErrors = TRUE;
  if ($type === 'all' && ($logWrittenC === FALSE or $logWrittenD === FALSE or $logWrittenE === FALSE)) $ConsolidatedLogErrors = TRUE;
  if (file_exists($reportPath)) $ConsolidatedLogsExist = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $type, $txt, $spacer, $logWrittenA, $logWrittenB, $logWrittenC, $logWrittenD, $logWrittenE, $userClamLogData, $userScanCoreLogData, $clamLogPath, $scanCoreLogPath, $reportPath);
  return array($ConsolidatedLogsExist, $ConsolidatedLogErrors); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to scan the files a user selected with ClamAV, ScanCore or both, & write the report they read.
// / Accepts the files, the report's name, an extension, which is not read, & the scan type, which is all, clamav or scancore, in that order.
// / Returns whether a verdict was reached, whether anything went wrong & what the scan found, in that order.
// / What it found holds Threat, which is TRUE when any file was found infected, Report, the report's path, & ReportName, its name.
// / It holds Suspicious too, from v4.2.3, the files a scanner found suspicious & no scanner found infected, & Incomplete, the files a scanner
// / could not read in full that no scanner found infected or suspicious.
// / It holds Infected as well, the files any scanner found infected, Passed, the files at least one scanner reached a verdict on & none found infected, in
// / the order they were handed over, & Ended, stopped or runtime where a workflow ended the scan before its last file, from HRConvert2 v4.5.1.
// / It holds NotScanned as well, from HRConvert2 v4.5.1, the files no scanner gave an answer on. Nothing is known of one, so it is not in Passed, & it is not in Incomplete,
// / which is what a scanner says of a file it could not read all of. One a scanner answered on & another failed on is judged by the answer, & the report names the failure.
// / A detection from either scanner is a detection.
// / Each scanner reports into its own variable & the user is given the OR of them, because the two carry different definitions, which is the reason for offering both.
// / Each scanner is run once, over the whole list, because a virus scan draws on a resource budget & runs under a ceiling.
// / A report name that is not a plain name is replaced by the one HRConvert2 has always used, with a warning, rather than written somewhere else.
function scanSelection($FilesToScan, $UserFilename, $UserExtension, $Method) {
  // / Set variables.
  global $DirSep, $ConvertTempDir, $EnableMemoryProtection;
  $ScanComplete = $ScanErrors = FALSE;
  $ScanFindings = array('Threat' => FALSE, 'Report' => '', 'ReportName' => '', 'Suspicious' => array(), 'Incomplete' => array(), 'Infected' => array(), 'Passed' => array(), 'NotScanned' => array(), 'Ended' => '');
  $clamSuspicious = $scanCoreSuspicious = $clamInfected = $scanCoreInfected = $clamIncomplete = $scanCoreIncomplete = $suspiciousFiles = array();
  $clamJudged = $scanCoreJudged = $clamUnanswered = $scanCoreUnanswered = $infectedFiles = $judgedFiles = array();
  $clamEnded = $scanCoreEnded = '';
  $scan1Complete = $scan1Errors = $scan2Complete = $scan2Errors = $logsExist = $logsWerePlaced = $reportExists = $reportErrors = $nameIsSanitized = $folderWasMade = FALSE;
  $clamVirusFound = $scanCoreVirusFound = $virusWasFound = $clamIsInstalled = $scanCoreIsInstalled = FALSE;
  $type = $reportName = $logFolder = $clamLogPath = $scanCoreLogPath = $reportPath = '';
  $defaultReportName = 'User_Consolidated_Virus_Scan_Report.txt';
  // / Check that the scan type is valid.
  $type = strtolower((string)$Method);
  if ($type !== 'all' && $type !== 'clamav' && $type !== 'scancore') $type = 'all';
  // / All is every scanner this server has, as the bundled workflows describe it, from v4.2.1.
  // / A scanner whose tools are not installed is left out, rather than reported as a scan that did not run, & where neither is installed both are asked & each says so.
  if ($type === 'all' && function_exists('scannerIsInstalled')) {
    $clamIsInstalled = scannerIsInstalled('clamav');
    $scanCoreIsInstalled = scannerIsInstalled('scancore');
    if ($clamIsInstalled && !$scanCoreIsInstalled) redeclare($type, 'clamav');
    if ($scanCoreIsInstalled && !$clamIsInstalled) redeclare($type, 'scancore'); }
  // / The report is named by the caller, & a name that sanitize() changes is not a plain name.
  list ($reportName, $nameIsSanitized) = sanitize((string)$UserFilename, TRUE);
  if (!$nameIsSanitized or !is_string($reportName) or $reportName === '' or $reportName !== (string)$UserFilename or strtolower(substr($reportName, -4)) !== '.txt') {
    warningEntry('A scan was asked to write a report under a name that is not a plain text file\'s name, so it was written as '.$defaultReportName.'.');
    redeclare($reportName, $defaultReportName); }
  // / Each log is written in a folder beside the session's, from HRConvert2 v4.5.1. Where there is none a log cannot be begun, & the scan says so.
  list ($folderWasMade, $logFolder) = makeToolFolder('', 'scan');
  $clamLogPath = $logFolder.$DirSep.'User_ClamScan_Virus_Scan_Report.txt';
  $scanCoreLogPath = $logFolder.$DirSep.'User_ScanCore_Virus_Scan_Report.txt';
  $reportPath = $ConvertTempDir.$reportName;
  // / Make sure the input files are formatted into an array.
  if (!is_array($FilesToScan)) $FilesToScan = array($FilesToScan);
  $logsExist = verifyUserVirusLogs($type, $clamLogPath, $scanCoreLogPath);
  if ($type === 'clamav' or $type === 'all') {
    list ($scan1Complete, $scan1Errors, $clamVirusFound, $clamSuspicious, $clamInfected, $clamIncomplete, $clamJudged, $clamUnanswered, $clamEnded) = userScanWithScanner($FilesToScan, 'clamav', 'ClamAV', $clamLogPath);
    if ($clamVirusFound) $virusWasFound = TRUE; }
  if ($type === 'scancore' or $type === 'all') {
    list ($scan2Complete, $scan2Errors, $scanCoreVirusFound, $scanCoreSuspicious, $scanCoreInfected, $scanCoreIncomplete, $scanCoreJudged, $scanCoreUnanswered, $scanCoreEnded) = userScanWithScanner($FilesToScan, 'scancore', 'ScanCore', $scanCoreLogPath);
    if ($scanCoreVirusFound) $virusWasFound = TRUE; }
  // / Check the results of the virus scan for failures or errors.
  list ($ScanComplete, $ScanErrors) = checkUserVirusScanResults($type, $scan1Complete, $scan1Errors, $scan2Complete, $scan2Errors);
  // / Gather each scanner's log into the report the user reads.
  list ($reportExists, $reportErrors) = consolidateLogs($type, $clamLogPath, $scanCoreLogPath, $reportPath);
  $logsWerePlaced = placeScanLogs($type, $clamLogPath, $scanCoreLogPath);
  if ($folderWasMade) removeToolFolder($logFolder);
  // / Verify that all operations are complete.
  if ($ScanErrors or $reportErrors) $ScanErrors = TRUE;
  if (!$reportExists) $ScanComplete = FALSE;
  // / A file is named under the strongest verdict any scanner gave it, so one found infected is neither suspicious nor incomplete, & one found suspicious is not incomplete.
  $infectedFiles = array_values(array_unique(array_merge((array)$clamInfected, (array)$scanCoreInfected)));
  $judgedFiles = array_values(array_unique(array_merge((array)$clamJudged, (array)$scanCoreJudged)));
  $suspiciousFiles = array_values(array_diff(array_unique(array_merge((array)$clamSuspicious, (array)$scanCoreSuspicious)), $infectedFiles));
  $ScanFindings = array('Threat' => $virusWasFound, 'Report' => $reportExists ? $reportPath : '', 'ReportName' => $reportExists ? $reportName : '', 'Suspicious' => $suspiciousFiles,
    'Incomplete' => array_values(array_diff(array_unique(array_merge((array)$clamIncomplete, (array)$scanCoreIncomplete)), $infectedFiles, $suspiciousFiles)),
    'Infected' => $infectedFiles, 'Passed' => array_values(array_diff(array_intersect(array_filter($FilesToScan, 'is_string'), $judgedFiles), $infectedFiles)),
    'NotScanned' => array_values(array_diff(array_unique(array_merge((array)$clamUnanswered, (array)$scanCoreUnanswered)), $judgedFiles, $infectedFiles)),
    'Ended' => ($clamEnded !== '') ? $clamEnded : $scanCoreEnded);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $clamSuspicious, $scanCoreSuspicious, $clamInfected, $scanCoreInfected, $clamIncomplete, $scanCoreIncomplete, $suspiciousFiles, $clamJudged, $scanCoreJudged, $clamUnanswered, $scanCoreUnanswered, $infectedFiles, $judgedFiles, $clamEnded, $scanCoreEnded, $scan1Complete, $scan1Errors, $scan2Complete, $scan2Errors, $logsExist, $logsWerePlaced, $folderWasMade, $logFolder, $reportExists, $reportErrors, $nameIsSanitized, $clamVirusFound, $scanCoreVirusFound, $virusWasFound, $clamIsInstalled, $scanCoreIsInstalled, $type, $reportName, $clamLogPath, $scanCoreLogPath, $reportPath, $defaultReportName, $FilesToScan, $UserFilename, $UserExtension, $Method);
  return array($ScanComplete, $ScanErrors, $ScanFindings); }
// / -----------------------------------------------------------------------------------
?>
