<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 9/22/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v4.3.1ur.
// / This file scans files with ClamAV & reports what it found.
// /
// / It changes nothing.
// / It does not delete, quarantine or log a finding, & returns findings & a verdict on each path for the caller to judge.
// / What happens to an infected file is application policy, so it is never the scanner's decision.
// / It names no application. The folder it unpacks into is read through the kernel's applicationSetting(), as ScannerScratchFolder.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline cannot be loaded directly!');
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to size ClamAV's limits for one path.
// / Accepts the path & the processor share the scan runs under, as a percentage of one processor.
// / Returns the size limit in megabytes, the most files one archive may hold & the time limit in milliseconds.
// / ClamAV skips a file past any limit & reports it clean, so the limits are sized to the file.
// / Its defaults are 100M for one file, 400M for everything one file unpacks to, 10000 files & 120 seconds.
// / The size limit is four times the file, because an archive expands.
// / It is never below 400M, & never above 2047M, the largest file ClamAV can scan.
// / It bounds one file & everything unpacked from it alike.
// / The file count & the time limit grow by the same factor.
// / The time limit also stretches by however far the share falls short of one processor.
// / ClamAV scans on one thread, & its defaults assume a whole processor.
// / Memory is not sized here, because the signature database decides it & the Scan ceiling covers it.
function clamAVLimitsFor($pathToScan, $processorShare) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SizeLimit = 400;
  $FileLimit = 10000;
  $TimeLimit = 120000;
  $fileMegabytes = 0;
  $growthFactor = $shareFactor = 1;
  // / A directory has no one size to measure, so it is given the most ClamAV can scan.
  if (is_dir($pathToScan)) $SizeLimit = 2047;
  else {
    $fileMegabytes = (int)ceil((int)@filesize($pathToScan) / 1048576);
    $SizeLimit = min(2047, max(400, 4 * $fileMegabytes)); }
  $growthFactor = $SizeLimit / 400;
  if ((int)$processorShare > 0 && (int)$processorShare < 100) $shareFactor = 100 / (int)$processorShare;
  $FileLimit = (int)ceil(10000 * $growthFactor);
  $TimeLimit = (int)ceil(120000 * $growthFactor * $shareFactor);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fileMegabytes, $growthFactor, $shareFactor, $pathToScan, $processorShare);
  return array($SizeLimit, $FileLimit, $TimeLimit); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read ClamAV's verdict from what it printed.
// / Accepts the lines ClamAV printed & the path it was handed, in that order.
// / Returns whether it found a threat, the limit it reached, the lines naming each threat, the lines a user may read & whether it met an encrypted archive, in that order.
// / The limit is ClamAV's own name for it, such as MaxScanSize, or empty.
// / An encrypted archive is one ClamAV could not read, & no threat, from HRConvert2 v4.5.1. ClamAV names one as Heuristics.Encrypted & its kind, where runClamAV() asks it to.
// / A verdict is the text after the last colon & space on a line ending in FOUND.
// / Everything before it is the path, which whoever made the file names.
// / A file called Heuristics.Limits.Exceeded.exe therefore cannot turn a detection into a limit.
// / A threat outranks a limit & an encrypted archive, so a folder holding one of each is infected.
// / A line a user may read opens with Infected, names the scanned path by its own name & what is below it, & ends with the signature in brackets.
// / ClamAV names the path it was handed as the sandbox shows it, /in or /work & the name, or as it is where nothing sandboxes it.
// / A line naming any other path names nothing the caller handed over, so its path is left out of what a user reads, & its detection still counts.
// / A signature is kept only as the letters, digits, dots, dashes & underscores ClamAV writes one with. No more than 100 lines are kept.
function readClamAVVerdict($commandOutput, $pathToScan) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ThreatWasFound = $SomeIsEncrypted = FALSE;
  $LimitReached = '';
  $ThreatLines = $UserLines = array();
  $outputLine = $verdictText = $foundPath = $seenPath = $pathName = $shownPath = $userLine = '';
  $verdictAt = FALSE;
  $seenPaths = array();
  $pathName = basename(rtrim((string)$pathToScan, '/'));
  $seenPaths = array(rtrim((string)$pathToScan, '/'), '/in/'.$pathName, '/work/'.$pathName);
  foreach ((array)$commandOutput as $outputLine) {
    $outputLine = rtrim((string)$outputLine);
    if (substr($outputLine, -6) !== ' FOUND') continue;
    $verdictAt = strrpos($outputLine, ': ');
    if ($verdictAt === FALSE) continue;
    $verdictText = substr($outputLine, $verdictAt + 2, -6);
    if (strpos($verdictText, 'Heuristics.Limits.Exceeded') === 0) {
      $LimitReached = ltrim(substr($verdictText, 26), '.');
      // / A limit ClamAV reports without naming is still a limit.
      if ($LimitReached === '') $LimitReached = 'Unnamed'; }
    else if (preg_match('/^Heuristics\.Encrypted(\.[A-Za-z0-9-]+)?$/D', $verdictText) === 1) $SomeIsEncrypted = TRUE;
    else {
      $ThreatWasFound = TRUE;
      $ThreatLines[] = printableText($outputLine, TRUE);
      redeclare($foundPath, substr($outputLine, 0, $verdictAt));
      redeclare($shownPath, $pathName);
      foreach ($seenPaths as $seenPath) if ($seenPath !== '' && strpos($foundPath, $seenPath) === 0 && in_array(substr($foundPath, strlen($seenPath), 1), array('', '/'), TRUE)) redeclare($shownPath, $pathName.substr($foundPath, strlen($seenPath)));
      redeclare($userLine, printableText('Infected: '.$shownPath.' ('.preg_replace('/[^A-Za-z0-9._-]/', '', $verdictText).')', TRUE));
      if (!in_array($userLine, $UserLines, TRUE) && count($UserLines) < 100) $UserLines[] = $userLine; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $outputLine, $verdictText, $foundPath, $seenPath, $pathName, $shownPath, $userLine, $verdictAt, $seenPaths, $commandOutput, $pathToScan);
  return array($ThreatWasFound, $LimitReached, $ThreatLines, $UserLines, $SomeIsEncrypted); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run ClamAV once on one path, from HRConvert2 v4.5.1, where scanWithClamAV() did it until then.
// / Accepts the program, the path, the megabytes, files & milliseconds clamAVLimitsFor() allows it & whether it is to name each encrypted archive, in that order.
// / Returns why it was not run, or an empty string where it was, the lines it printed & the status it ended with, in that order.
// / ClamAV is sandboxed with the path bound read only. Its only writable place is a private folder for what it unpacks, in the folder the application maps to
// / ScannerScratchFolder. The Engine's makeToolFolder() makes a new one for each run & removeToolFolder() takes it away.
function runClamAV($clamBinary, $pathToScan, $sizeLimit, $fileLimit, $timeLimit, $encryptedIsNamed) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $SkipReason = '';
  $CommandOutput = array();
  $CommandExitCode = 0;
  $scratchFolder = $scratchDir = $scratchTemp = $scanCommand = $pathName = '';
  $folderWasMade = $commandMayRun = FALSE;
  $pathName = printableText(basename((string)$pathToScan), TRUE);
  $scratchFolder = (string)applicationSetting('ScannerScratchFolder', '');
  // / What ClamAV unpacks goes to a folder of its own in the folder the application gives scanners.
  // / It is the sandbox's only writable mount.
  if ($scratchFolder === '' or !is_dir($scratchFolder)) $SkipReason = 'ClamAV had no temporary location, so '.$pathName.' was not scanned.';
  else {
    list ($folderWasMade, $scratchDir) = makeToolFolder(rtrim($scratchFolder, $DirSep), 'clamav');
    $scratchTemp = $scratchDir.$DirSep.'tmp';
    if (!$folderWasMade or !@mkdir($scratchTemp, 0700)) $SkipReason = 'ClamAV could not create a temporary folder, so '.$pathName.' was not scanned.'; }
  if ($SkipReason === '') {
    // / --no-summary keeps the output to one line per file that matters.
    // / 2>&1 because a scanner reports trouble on stderr & a finding nobody sees is not a finding.
    // / --exclude-dir keeps a scan of a folder holding the temporary folder from reading
    // / ClamAV's own files while it writes & removes them.
    // / Without --alert-encrypted-archive an encrypted archive prints OK & exits 0, like a clean one.
    $scanCommand = escapeshellarg($clamBinary).' -r --no-summary --alert-exceeds-max=yes'
      .($encryptedIsNamed ? ' --alert-encrypted-archive=yes' : '')
      .' --max-filesize='.(int)$sizeLimit.'M --max-scansize='.(int)$sizeLimit.'M'
      .' --max-files='.(int)$fileLimit.' --max-scantime='.(int)$timeLimit
      .' --tempdir='.escapeshellarg($scratchTemp)
      .' --exclude-dir='.escapeshellarg(basename($scratchDir))
      .' '.escapeshellarg($pathToScan);
    // / sandboxCommand returns whether the command may run & the command, in that order.
    list ($commandMayRun, $scanCommand) = sandboxCommand($scanCommand, $pathToScan, $scratchTemp, FALSE, 'clamav');
    // / A refusal has an error of its own, from v4.5.1, & the report says what puts it right too, because a user may have nothing else to read.
    if (!$commandMayRun) {
      $SkipReason = 'ClamAV could not be sandboxed, so '.$pathName.' was not scanned. '.describeSandboxFix();
      errorEntry('ClamAV could not be sandboxed, so '.$pathName.' was not scanned! '.answerSandboxRefusal(507), 507, FALSE); }
    // / The scanner reads nothing from whoever started the scan. At a terminal that is the terminal, which a program that
    // / parses hostile files could otherwise read from & write to.
    else exec($scanCommand.' </dev/null 2>&1', $CommandOutput, $CommandExitCode); }
  // / ClamAV removes what it unpacks when it finishes. A scan that was killed cannot, so
  // / the folder is emptied here whatever happened, & nothing a scan unpacked outlives it.
  if ($folderWasMade) removeToolFolder($scratchDir);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scratchFolder, $scratchDir, $scratchTemp, $scanCommand, $pathName, $folderWasMade, $commandMayRun, $clamBinary, $pathToScan, $sizeLimit, $fileLimit, $timeLimit, $encryptedIsNamed);
  return array($SkipReason, $CommandOutput, $CommandExitCode); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to scan paths with ClamAV.
// / Accepts a list of paths.
// / Returns whether the scan completed, whether anything was found, the findings & a verdict for each path, in that order.
// / The findings are one string per line an operator should read. Each verdict is keyed by its path & holds Verdict,
// / infected, incomplete or clean, & Lines, what a user may read about it. It holds ReadInPart too, from HRConvert2 v4.5.1, which is TRUE where
// / ClamAV answered that it could not read all of the file, & FALSE where it could not be run on it or failed, so that nothing is known of it.
// / A file ClamAV could not finish has no verdict of its own, & is never reported clean. It is incomplete.
// / Without --alert-exceeds-max a file past any limit prints OK & exits 0, like a clean file.
// / With it ClamAV names the limit, & the scan is reported as incomplete.
// / So is an encrypted archive, or a file that holds one, from HRConvert2 v4.5.1, as ScanCore reports one. The scan of it was completed, as ScanCore's is, so the file
// / is treated as one whichever scanner ran. Until then ClamAV was not asked, & said it was clean. Purple_Team NCR-0097.
// / ClamAV names one thing it found in a file, & may name the encryption where there was a weaker match too, such as a message that looks like phishing. So where
// / that is all it named it is run once more without being asked, which is what it was until then, & a threat it names now is one.
// / A path that no longer exists is passed over & given no verdict, because there is nothing to say about it.
function scanWithClamAV($pathsToScan) {
  // / Set variables.
  global $Verbose, $EnablePerConversionLimits, $EnableMemoryProtection;
  $ScanCompleted = FALSE;
  $ThreatWasFound = FALSE;
  $ScanFindings = $ScanVerdicts = array();
  $clamBinary = FALSE;
  $pathToScan = $pathName = $outputLine = $skipReason = $limitReached = $pathVerdict = '';
  $commandOutput = $threatLines = $userLines = $limitDescriptions = array();
  $commandExitCode = $processorShare = $sizeLimit = $fileLimit = $timeLimit = 0;
  $limitIsValid = $threatFound = $someIsEncrypted = FALSE;
  // / ClamAV's names for its limits, said the way an operator reads them. A name not listed
  // / here is reported as one of its limits rather than repeated, because ClamAV shares that
  // / naming with its signature database & a database is not this pipeline's to quote.
  $limitDescriptions = array(
    'MaxFileSize' => 'its limit on the size of one file',
    'MaxScanSize' => 'its limit on how much one file may unpack to',
    'MaxFiles' => 'its limit on how many files one archive may hold',
    'MaxRecursion' => 'its limit on how deeply archives may nest',
    'MaxScanTime' => 'its time limit');
  if (!is_array($pathsToScan)) $pathsToScan = array($pathsToScan);
  $clamBinary = verifiedToolPath('ClamAV');
  if ($clamBinary === FALSE) {
    errorEntry('ClamAV is missing, too old, or unusable, so nothing was scanned!', 502, FALSE);
    $ScanFindings[] = 'ClamAV is not usable on this host. Nothing was scanned.'; }
  else {
    $ScanCompleted = TRUE;
    // / The processor share stretches the time limit. It is the same share the scan's scope
    // / is about to be given, resolved the same way, so the two cannot disagree.
    if ($EnablePerConversionLimits && function_exists('resolveConversionLimit')) list ($limitIsValid, $processorShare) = resolveConversionLimit('clamav');
    if (!$limitIsValid) $processorShare = 0;
    foreach ($pathsToScan as $pathToScan) {
      if (!file_exists($pathToScan)) continue;
      $commandOutput = $threatLines = $userLines = array();
      $commandExitCode = 0;
      $skipReason = $limitReached = '';
      $pathVerdict = 'clean';
      $threatFound = $someIsEncrypted = FALSE;
      redeclare($pathName, printableText(basename($pathToScan), TRUE));
      list ($sizeLimit, $fileLimit, $timeLimit) = clamAVLimitsFor($pathToScan, $processorShare);
      // / A file ClamAV cannot scan is refused here, before a signature database over a
      // / gigabyte is loaded only to report that.
      if (is_file($pathToScan) && (int)@filesize($pathToScan) > 2047 * 1048576) {
        $skipReason = 'ClamAV cannot scan a file as large as '.$pathName.'.';
        warningEntry('ClamAV cannot scan a file larger than 2047M, so '.$pathName.' was not scanned & has no verdict.'); }
      else {
        if ($Verbose) logEntry('ClamAV Limits: '.$pathName.', '.$sizeLimit.'M per file & unpacked, '.$fileLimit.' files, '.(int)ceil($timeLimit / 1000).' seconds'.(((int)$processorShare > 0 && (int)$processorShare < 100) ? ' at '.(int)$processorShare.'% of a processor' : '').'.');
        list ($skipReason, $commandOutput, $commandExitCode) = runClamAV($clamBinary, $pathToScan, $sizeLimit, $fileLimit, $timeLimit, TRUE);
        if ($skipReason === '') list ($threatFound, $limitReached, $threatLines, $userLines, $someIsEncrypted) = readClamAVVerdict($commandOutput, $pathToScan);
        if ($someIsEncrypted && !$threatFound) {
          list ($skipReason, $commandOutput, $commandExitCode) = runClamAV($clamBinary, $pathToScan, $sizeLimit, $fileLimit, $timeLimit, FALSE);
          if ($skipReason === '') list ($threatFound, $limitReached, $threatLines, $userLines) = readClamAVVerdict($commandOutput, $pathToScan); } }
      if ($skipReason !== '') {
        $ScanCompleted = FALSE;
        $pathVerdict = 'incomplete';
        $userLines[] = $skipReason;
        $ScanFindings[] = $skipReason; }
      else {
        // / ClamAV exits 0 when it found nothing, 1 when it found something & 2 when it
        // / could not run. A status of 1 with no line to read is still a detection, because
        // / reading a verdict nobody could parse as clean is the one mistake a scanner must not make.
        if (!$threatFound && $limitReached === '' && $commandExitCode === 1) {
          $threatFound = TRUE;
          $userLines[] = 'Infected: '.$pathName.' (ClamAV named no signature)'; }
        if ($threatFound) {
          $ThreatWasFound = TRUE;
          $pathVerdict = 'infected';
          foreach ($threatLines as $outputLine) $ScanFindings[] = trim($outputLine); }
        else if ($limitReached !== '') {
          $ScanCompleted = FALSE;
          $pathVerdict = 'incomplete';
          $userLines[] = 'Incomplete: '.$pathName.' (ClamAV reached '.(isset($limitDescriptions[$limitReached]) ? $limitDescriptions[$limitReached] : 'one of its limits').')';
          $ScanFindings[] = 'ClamAV could not scan all of '.$pathName.' within its limits.';
          warningEntry('ClamAV reached '.(isset($limitDescriptions[$limitReached]) ? $limitDescriptions[$limitReached] : 'one of its limits').' scanning '.$pathName.', so it stopped early & reached no verdict. The limits were '.$sizeLimit.'M per file & unpacked, '.$fileLimit.' files & '.(int)ceil($timeLimit / 1000).' seconds.'.($limitReached === 'MaxScanTime' ? ' A larger processor share for Scan in --Maximum Per Conversion Resources-- gives a scan more time.' : '')); }
        // / Any other status is a scan that never finished, such as a file it could not open, a
        // / signal or a resource ceiling. Flattening it into a verdict loses the difference
        // / between a clean scan & a scan that never happened.
        else if ($commandExitCode !== 0) {
          $ScanCompleted = FALSE;
          $pathVerdict = 'incomplete';
          $userLines[] = 'Incomplete: '.$pathName.' (ClamAV could not read all of it)';
          $ScanFindings[] = 'ClamAV could not scan '.$pathName.'.';
          // / The status is the scanner's & names nothing a scanned file wrote, so the operator
          // / is told it. 137 is a kill, & a kill during a scan is almost always the memory
          // / ceiling, because the signature database alone is over a gigabyte once loaded.
          warningEntry('ClamAV exited '.$commandExitCode.' scanning '.$pathName.', which is not a verdict.'.($commandExitCode === 137 ? ' It was killed, most often by the memory ceiling. Raise the memory figure for Scan in --Maximum Per Conversion Resources--.' : '')); }
        // / ClamAV finished, & what is encrypted it could not read, so nothing says that is clean. It is said beside a limit too, because both are true.
        if ($someIsEncrypted && !$threatFound && ($limitReached !== '' or $commandExitCode === 0)) {
          $pathVerdict = 'incomplete';
          $userLines[] = 'Incomplete: '.$pathName.' (some or all of it is encrypted, & ClamAV cannot read that)';
          $ScanFindings[] = 'ClamAV could not scan all of '.$pathName.', because some or all of it is encrypted.';
          if ($Verbose) logEntry('ClamAV met an encrypted archive scanning '.$pathName.', so it was not scanned in full.'); } }
      $ScanVerdicts[$pathToScan] = array('Verdict' => $pathVerdict, 'Lines' => $userLines, 'ReadInPart' => ($pathVerdict === 'incomplete' && $skipReason === '' && ($limitReached !== '' or $commandExitCode === 0))); }
    if ($Verbose) logEntry('ClamAV examined '.count($pathsToScan).' path(s) & reported '.count($ScanFindings).' finding(s).'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $clamBinary, $pathToScan, $pathName, $outputLine, $skipReason, $limitReached, $pathVerdict, $commandOutput, $threatLines, $userLines, $limitDescriptions, $commandExitCode, $processorShare, $sizeLimit, $fileLimit, $timeLimit, $limitIsValid, $threatFound, $someIsEncrypted, $pathsToScan);
  return array($ScanCompleted, $ThreatWasFound, $ScanFindings, $ScanVerdicts); }
// / -----------------------------------------------------------------------------------
?>
