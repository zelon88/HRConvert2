<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 9/7/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v5.1.8ur.
// / This file scans files with ScanCore & reports what it found.
// /
// / It changes nothing.
// / It does not delete, quarantine or log a finding.
// / It returns findings & a verdict for every path, infected, suspicious, incomplete or clean, with what ScanCore said about it,
// / each line with the scanned file's own name & no control character, so a caller may hand the lines on.
// / ScanCore writes a scratch log of its own, which is read back for findings. From HRConvert2 v4.5.1 it is in a folder made for that one
// / scan, by the workFolder.php shared module, which is all that ScanCore may write in & is taken away as the scan ends.
// / Until then it was in the application's temporary folder, so ScanCore could write in that, where the work folders of the session's
// / other conversions are made. Purple_Team NCR-0090.
// / An archive ScanCore cannot read inside is incomplete, & the line about it says what it is, from HRConvert2 v4.5.1. ScanCore says so of a bzip2 alone.
// / ScanCore ships in this pipeline's folder, at ScanCore/, from v5.0.0, so adopting the pipeline adopts the scanner.
// / Until then it was Resources/ScanCore, beside the Kernel & the Engine.
// / It names no application. What it needs is read through the kernel's applicationSetting(), as ScannerScratchFolder,
// / ScanCoreMemoryLimit, ScanCoreChunkSize, ScanCoreVerbose & ScanCoreDebug.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline cannot be loaded directly!');
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to size ScanCore's memory for the ceiling it is about to run under.
// / Accepts nothing. Returns the memory limit & the chunk size, in bytes, in that order.
// /
// / ScanCore sets its interpreter's memory limit to the figure it is given.
// / It reads a file larger than one chunk a chunk at a time, & holds about three chunks at once.
// / The chunk is held to a quarter of the limit, which leaves room for the definitions.
// / The limit is held inside the Scan ceiling, less 64M for the interpreter.
// / ScanCore therefore stops at a limit it knows about, rather than being killed by one it does not.
// / A file smaller than a chunk is read whole & needs no more than its own size.
// / The limit & the chunk size are the application's, read as ScanCoreMemoryLimit & ScanCoreChunkSize, & 256M & 64M where it maps neither.
function scanCoreFootprint() {
  // / Set variables.
  global $EnablePerConversionLimits, $Verbose, $EnableMemoryProtection;
  $MemoryLimit = max(65536, (int)applicationSetting('ScanCoreMemoryLimit', 268435456));
  $ChunkSize = (int)applicationSetting('ScanCoreChunkSize', 67108864);
  $limitIsValid = FALSE;
  $processorShare = $memoryMegabytes = $ceilingLimit = 0;
  // / The configured pair is checked before the ceiling is applied, because only the pair
  // / is the administrator's to correct.
  if ($ChunkSize > intdiv($MemoryLimit, 4)) warningEntry('The chunk size configured for ScanCore is more than a quarter of its memory limit. ScanCore holds about three chunks at once, so a file larger than one chunk would exhaust its memory. A quarter is used instead. Set the chunk size to a quarter of the memory limit or less in config.php.');
  if ($EnablePerConversionLimits && function_exists('resolveConversionLimit')) list ($limitIsValid, $processorShare, $memoryMegabytes) = resolveConversionLimit('scancore');
  if ($limitIsValid && (int)$memoryMegabytes > 0) {
    $ceilingLimit = max(65536, ((int)$memoryMegabytes - 64) * 1048576);
    if ($ceilingLimit < $MemoryLimit) $MemoryLimit = $ceilingLimit;
    else $ceilingLimit = 0; }
  if ($ChunkSize > intdiv($MemoryLimit, 4)) $ChunkSize = intdiv($MemoryLimit, 4);
  if ($ChunkSize < 4096) $ChunkSize = 4096;
  if ($Verbose) logEntry('ScanCore Memory: '.$MemoryLimit.' bytes in chunks of '.$ChunkSize.($ceilingLimit > 0 ? ', lowered to fit the '.(int)$memoryMegabytes.'M ceiling for Scan' : '').'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $limitIsValid, $processorShare, $memoryMegabytes, $ceilingLimit);
  return array($MemoryLimit, $ChunkSize); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what ScanCore said about one path.
// / Accepts the lines ScanCore wrote & the path it was handed. Returns the verdict & the lines a user may read, in that order.
// / The verdict is infected for an Infected line, which a hash, a definition marked high confidence or a decompression bomb earns,
// / suspicious for a Suspicious line, which any other match earns, incomplete for an Incomplete line, & clean otherwise.
// / ScanCore writes Incomplete where part of a file could not be read, such as an encrypted member, & a file it could not read
// / in full is not known to be clean. Its errors 600 & 610 are read as Incomplete too, because a read that failed partway & a file
// / skipped as unreadable were not scanned in full either. Each is logged as ERROR!!! ScanCore-600 or ScanCore-610 & names the path last,
// / so neither is handed on, & the verdict says the file was not scanned in full. A Classified line names what a file may contain,
// / executable code or a file or URL handler, & leaves the verdict as it was. Infected outranks Suspicious, & both outrank Incomplete.
// / A line's word is the first of the six it holds, & only before the first slash, because ScanCore writes it before the path, & a word
// / in a path or in a member's name, which both follow it, opens nothing.
// / ScanCore names the path it was handed, as the sandbox shows it, /in or /work & the name, or as it is where nothing sandboxes it.
// / That path becomes the scanned file's own name. A line naming any other path is not handed on, because it names nothing the caller handed over,
// / & a detection in it still counts, because ScanCore was handed this path alone.
// / The same line arrives on the console & in ScanCore's log & is kept once, & no more than 100 lines are kept for a path.
function readScanCoreLines($logLines, $pathToScan) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ScanVerdict = 'clean';
  $UserLines = array();
  $logLine = $lineWord = $candidateWord = $seenPath = $lineRemainder = $userLine = $pathName = '';
  $wordAt = $firstAt = $slashAt = FALSE;
  $seenPaths = array();
  $pathName = basename(rtrim((string)$pathToScan, '/'));
  $seenPaths = array(rtrim((string)$pathToScan, '/'), '/in/'.$pathName, '/work/'.$pathName);
  foreach ((array)$logLines as $logLine) {
    redeclare($lineWord, '');
    redeclare($firstAt, FALSE);
    foreach (array('Infected: ', 'Suspicious: ', 'Classified: ', 'Incomplete: ', 'ScanCore-600 ', 'ScanCore-610 ') as $candidateWord) {
      redeclare($wordAt, strpos((string)$logLine, $candidateWord));
      if ($wordAt !== FALSE && ($firstAt === FALSE or $wordAt < $firstAt)) list ($firstAt, $lineWord) = array($wordAt, $candidateWord); }
    redeclare($slashAt, strpos((string)$logLine, '/'));
    if ($lineWord === '' or ($slashAt !== FALSE && $slashAt < $firstAt)) continue;
    if ($lineWord === 'Infected: ') $ScanVerdict = 'infected';
    else if ($lineWord === 'Suspicious: ' && $ScanVerdict !== 'infected') $ScanVerdict = 'suspicious';
    else if (in_array($lineWord, array('Incomplete: ', 'ScanCore-600 ', 'ScanCore-610 '), TRUE) && $ScanVerdict === 'clean') $ScanVerdict = 'incomplete';
    redeclare($lineRemainder, rtrim(substr((string)$logLine, (int)$firstAt + strlen($lineWord))));
    redeclare($userLine, '');
    foreach ($seenPaths as $seenPath) if ($userLine === '' && $seenPath !== '' && strpos($lineRemainder, $seenPath) === 0 && in_array(substr($lineRemainder, strlen($seenPath), 1), array(' ', '/'), TRUE)) redeclare($userLine, printableText($lineWord.$pathName.substr($lineRemainder, strlen($seenPath)), TRUE));
    if ($userLine !== '' && !in_array($userLine, $UserLines, TRUE) && count($UserLines) < 100) $UserLines[] = $userLine; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $logLine, $lineWord, $candidateWord, $seenPath, $lineRemainder, $userLine, $pathName, $wordAt, $firstAt, $slashAt, $seenPaths, $logLines, $pathToScan);
  return array($ScanVerdict, $UserLines); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name what kind of archive a file is, where it is one ScanCore cannot read inside, from HRConvert2 v4.5.1.
// / Accepts the file's path. Returns whether its first bytes could be read & the kind with its article, such as a 7z archive, in that order. The kind is empty
// / where it is none of these.
// / ScanCore opens a zip, a gzip & a tar, & says Incomplete of a bzip2. It reads any other archive as the one file that it is, & says nothing of what is inside.
// / So every other kind this application opens is known here, each by the bytes it begins with, as ScanCore knows its own, & never by its name.
// / An archive that unpacks itself begins as the program it is, so it is not known for one. Nor is one inside a zip, a gzip or a tar, which only ScanCore sees.
// / The file is one somebody else supplied, so all that is done with it here is a few comparisons. It is opened without blocking, & read only where it is a plain file.
function unopenedArchiveKind($filePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeadWasRead = FALSE;
  $ArchiveKind = '';
  $fileHead = $fileTail = $kindMark = $kindName = '';
  $fileHandle = FALSE;
  $headSize = $nameSize = 0;
  $fileStatus = $sumMatch = array();
  // / Each of these marks is long enough that no file of another kind begins with it.
  $kindMarks = array("7z\xBC\xAF\x27\x1C" => 'a 7z archive', "Rar!\x1A\x07" => 'a RAR archive', 'RE~^' => 'a RAR archive', "\xFD7zXZ\x00" => 'an xz file', "\x28\xB5\x2F\xFD" => 'a zstd file', "\x04\x22\x4D\x18" => 'an LZ4 file', "LZIP\x01" => 'an lzip file',
    "\x89LZO\x00\r\n\x1A\n" => 'an lzop file', "MSCF\x00\x00\x00\x00" => 'a CAB archive', "!<arch>\ndebian-binary" => 'a DEB package', "!<arch>\n" => 'an ar archive', "\xED\xAB\xEE\xDB" => 'an RPM package', "MSWIM\x00\x00\x00" => 'a WIM image', 'conectix' => 'a VHD image');
  $fileHandle = @fopen((string)$filePath, 'rne');
  if ($fileHandle !== FALSE) {
    $fileStatus = @fstat($fileHandle);
    // / An ISO has its mark 32769 bytes in, & a VHD of a fixed size has its only one in its last 512 bytes.
    if (is_array($fileStatus) && ((int)$fileStatus['mode'] & 0170000) === 0100000) {
      $fileHead = (string)@stream_get_contents($fileHandle, 32774);
      $HeadWasRead = ($fileHead !== '' or (int)$fileStatus['size'] === 0);
      if ((int)$fileStatus['size'] > 512) $fileTail = (string)@stream_get_contents($fileHandle, 512, (int)$fileStatus['size'] - 512); }
    @fclose($fileHandle); }
  foreach ($kindMarks as $kindMark => $kindName) if ($ArchiveKind === '' && strncmp($fileHead, (string)$kindMark, strlen((string)$kindMark)) === 0) $ArchiveKind = $kindName;
  if ($ArchiveKind === '') {
    if (in_array(substr($fileHead, 32769, 5), array('CD001', 'BEA01'), TRUE)) $ArchiveKind = 'an ISO image';
    else if (substr($fileHead, 64, 4) === "\x7F\x10\xDA\xBE") $ArchiveKind = 'a VDI image';
    else if (strncmp($fileTail, 'conectix', 8) === 0) $ArchiveKind = 'a VHD image';
    // / These begin with a byte or two that files of other kinds begin with too, so what follows is looked at as well: the size an LZMA file says it has, the bits a
    // / Z file may use, the size & the kind of an ARJ's first header, an LZH's method, & the digits or the name of a CPIO's first header.
    else if (preg_match('/^\x5D\x00\x00..(\xFF{8}|.{5}\x00{3})/s', $fileHead) === 1) $ArchiveKind = 'an LZMA file';
    else if (preg_match('/^\x1F\x9D[\x09-\x10\x89-\x90]/', $fileHead) === 1) $ArchiveKind = 'a Z file';
    else if (preg_match('/^..-(lh[0-9dx]|lz[45s]|pm[0-2s])-/s', $fileHead) === 1) $ArchiveKind = 'an LZH archive';
    else if (preg_match('/^0707(0[12][0-9A-Fa-f]{104}|07[0-7]{70})/', $fileHead) === 1) $ArchiveKind = 'a CPIO archive';
    else if (strlen($fileHead) > 26 && strncmp($fileHead, "\x60\xEA", 2) === 0) {
      $headSize = (int)unpack('v', substr($fileHead, 2, 2))[1];
      if ($headSize >= 30 && $headSize <= 2600 && $fileHead[10] === "\x02") $ArchiveKind = 'an ARJ archive'; }
    else if (strlen($fileHead) > 26 && in_array(substr($fileHead, 0, 2), array("\xC7\x71", "\x71\xC7"), TRUE)) {
      $nameSize = (int)unpack(($fileHead[0] === "\xC7") ? 'v' : 'n', substr($fileHead, 20, 2))[1];
      if ($nameSize > 1 && $nameSize <= 4096 && substr($fileHead, 25 + $nameSize, 1) === "\x00") $ArchiveKind = 'a CPIO archive'; }
    // / A tar older than the ustar mark, which ScanCore looks for, is known by the sum of its first header's bytes, where the sum's own eight are counted as spaces.
    else if (strlen($fileHead) >= 512 && $fileHead[0] !== "\x00" && substr($fileHead, 257, 5) !== 'ustar' && preg_match('/^ *([0-7]{2,7})[ \x00]/', substr($fileHead, 148, 8), $sumMatch) === 1
      && octdec($sumMatch[1]) === array_sum(unpack('C*', substr($fileHead, 0, 148).str_repeat(' ', 8).substr($fileHead, 156, 356)))) $ArchiveKind = 'a tar archive of an old kind'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fileHead, $fileTail, $kindMark, $kindName, $fileHandle, $headSize, $nameSize, $fileStatus, $sumMatch, $kindMarks, $filePath);
  return array($HeadWasRead, $ArchiveKind); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what ScanCore was handed & could not read inside, from HRConvert2 v4.5.1.
// / Accepts the path it was handed. Returns a line for each archive unopenedArchiveKind() knows, 100 at most, written as ScanCore's own Incomplete line is.
// / The path may be a folder, as what an archive gave is scanned in one, & then every file below it is looked at. A link there is not followed.
// / Each line says what to do about it, because ScanCore reads inside the zip this application makes of any of them that no password locks.
function unopenedArchiveLines($pathToScan) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ArchiveLines = array();
  $scannedPath = $pathBelow = $entryName = $shownName = $archiveKind = '';
  $pathsToRead = $entryNames = array();
  $headWasRead = FALSE;
  $scannedPath = rtrim((string)$pathToScan, '/');
  $pathsToRead = array('');
  while (count($pathsToRead) > 0 && count($ArchiveLines) < 100) {
    redeclare($pathBelow, (string)array_pop($pathsToRead));
    if ($pathBelow !== '' && is_link($scannedPath.$pathBelow)) continue;
    if (is_dir($scannedPath.$pathBelow)) {
      // / The last name is put in first, because the last one put in is the next one taken out.
      redeclare($entryNames, @scandir($scannedPath.$pathBelow, SCANDIR_SORT_DESCENDING));
      foreach ((array)$entryNames as $entryName) if (is_string($entryName) && $entryName !== '.' && $entryName !== '..') $pathsToRead[] = $pathBelow.'/'.$entryName; }
    else if (is_file($scannedPath.$pathBelow)) {
      list ($headWasRead, $archiveKind) = unopenedArchiveKind($scannedPath.$pathBelow);
      redeclare($shownName, printableText(basename($scannedPath).$pathBelow, TRUE));
      if (!$headWasRead) $ArchiveLines[] = 'Incomplete: '.$shownName.' (what kind of file it is could not be read)';
      else if ($archiveKind !== '') $ArchiveLines[] = 'Incomplete: '.$shownName.' (ScanCore cannot read inside '.$archiveKind.'; convert it to a zip & scan the zip)'; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scannedPath, $pathBelow, $entryName, $shownName, $archiveKind, $pathsToRead, $entryNames, $headWasRead, $pathToScan);
  return $ArchiveLines; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to scan paths with ScanCore.
// / Accepts a list of paths. Returns whether the scan completed, whether anything was
// / found, the findings & a verdict for each path, in that order.
// / The findings are the Infected, Suspicious & Incomplete lines, as an operator reads them. Each verdict is keyed by its path & holds Verdict,
// / infected, suspicious, incomplete or clean, & Lines, every Infected, Suspicious, Classified & Incomplete line about it.
// / A path ScanCore could not be run against is incomplete, because a path nothing scanned is not known to be clean. So is one whose log
// / could not be read to its end, unless what ScanCore said on the console was worse, & so is an archive it cannot read inside, as unopenedArchiveLines() says.
// / A path that no longer exists is passed over & given no verdict, because there is nothing to say about it.
// /
// / ScanCore ships inside this pipeline's folder, so it needs no dependency check beyond the file existing.
// / It is still sandboxed, because it reads a file somebody else supplied.
// / Each switch is handed to ScanCore on its own, because ScanCore reads a switch whole & matches -rv to nothing.
function scanWithScanCore($pathsToScan) {
  // / Set variables.
  global $DirSep, $MaxLogSize, $Verbose, $EnableMemoryProtection;
  $ScanCompleted = FALSE;
  $ThreatWasFound = FALSE;
  $ScanFindings = $ScanVerdicts = array();
  $scanCoreFile = $scanCoreDir = $scanCommand = $pathToScan = $scratchFolder = $scanFolder = $scratchLog = $userLine = $pathVerdict = $skipReason = $logText = $logNotice = '';
  $scanVerbose = $scanDebug = '';
  $commandOutput = $logLines = $userLines = $archiveLines = array();
  $commandExitCode = $memoryLimit = $chunkSize = $logLimit = 0;
  $commandMayRun = $logWasRead = $folderWasMade = FALSE;
  if (!is_array($pathsToScan)) $pathsToScan = array($pathsToScan);
  $scanCoreDir = dirname(__FILE__).$DirSep.'ScanCore';
  $scanCoreFile = $scanCoreDir.$DirSep.'ScanCore.php';
  $scratchFolder = (string)applicationSetting('ScannerScratchFolder', '');
  if (!file_exists($scanCoreFile)) {
    errorEntry('ScanCore is not installed at '.$scanCoreFile.', so nothing was scanned!', 18000, FALSE);
    $ScanFindings[] = 'ScanCore is not installed. Nothing was scanned.'; }
  else {
    $ScanCompleted = TRUE;
    $scanVerbose = applicationSetting('ScanCoreVerbose', FALSE) ? ' -v' : '';
    $scanDebug = applicationSetting('ScanCoreDebug', FALSE) ? ' -d' : '';
    // / Sized once for every path, because every path runs under the same Scan ceiling.
    list ($memoryLimit, $chunkSize) = scanCoreFootprint();
    // / ScanCore begins another log where the next line would pass the size it is given, so a log is at most that & one line, & a line is far below a megabyte.
    $logLimit = max(4096, (int)$MaxLogSize) + 1048576;
    foreach ($pathsToScan as $pathToScan) {
      if (!file_exists($pathToScan)) continue;
      $commandOutput = $logLines = $userLines = array();
      $commandExitCode = 0;
      $skipReason = $scratchLog = $scanFolder = '';
      $folderWasMade = FALSE;
      $pathVerdict = 'clean';
      // / A scratch log of ScanCore's own, read back & then removed. The findings this
      // / function returns are what the caller presents, & nothing ScanCore writes reaches
      // / anybody without passing through here first.
      // / Without a temporary location nothing is scanned, rather than binding whatever an
      // / empty path resolves to as the writable half of the sandbox.
      if ($scratchFolder === '' or !is_dir($scratchFolder)) $skipReason = 'ScanCore had no temporary location, so '.printableText(basename($pathToScan), TRUE).' was not scanned.';
      else {
        // / The log goes in a folder made for this scan, which is the sandbox's only writable mount.
        list ($folderWasMade, $scanFolder) = makeWorkFolder(rtrim($scratchFolder, $DirSep).$DirSep.'scan', 'scancore');
        if (!$folderWasMade) $skipReason = 'ScanCore could not create a temporary folder, so '.printableText(basename($pathToScan), TRUE).' was not scanned.'; }
      if ($skipReason === '') {
        $scratchLog = $scanFolder.$DirSep.'scancore.log';
        // / ScanCore's directory is handed over as the read only resource, because the sandbox does not bind it.
        // / The escaped directory is what sandboxCommand rewrites, so the file name is appended outside it.
        // / It survives the rewrite as /res/ScanCore.php.
        $scanCommand = 'php '.escapeshellarg($scanCoreDir).$DirSep.'ScanCore.php'
          .' '.escapeshellarg($pathToScan)
          .' -m '.escapeshellarg((string)$memoryLimit)
          .' -c '.escapeshellarg((string)$chunkSize)
          .' -lf '.escapeshellarg($scratchLog)
          .' -ml '.escapeshellarg((string)$MaxLogSize)
          .' -r'.$scanVerbose.$scanDebug;
        // / sandboxCommand returns whether the command may run & the command, in that order.
        list ($commandMayRun, $scanCommand) = sandboxCommand($scanCommand, $pathToScan, $scratchLog, FALSE, 'scancore', $scanCoreDir);
        // / A refusal has an error of its own, from v4.5.1, & the report says what puts it right too, because a user may have nothing else to read.
        if (!$commandMayRun) {
          $skipReason = 'ScanCore could not be sandboxed, so '.printableText(basename($pathToScan), TRUE).' was not scanned. '.describeSandboxFix();
          errorEntry('ScanCore could not be sandboxed, so '.printableText(basename($pathToScan), TRUE).' was not scanned! '.answerSandboxRefusal(508), 508, FALSE); } }
      if ($skipReason === '') {
        // / The scanner reads nothing from whoever started the scan. At a terminal that is the terminal, which a program that
        // / parses hostile files could otherwise read from & write to.
        exec($scanCommand.' </dev/null 2>&1', $commandOutput, $commandExitCode);
        // / ScanCore exits 0 whether or not it found anything, & 1 when it could not scan. A
        // / scan that did not finish is not a verdict, & what it printed is an error rather
        // / than a finding, so nothing below reads it.
        if ($commandExitCode !== 0) {
          $skipReason = 'ScanCore could not scan '.printableText(basename($pathToScan), TRUE).'.';
          // / The status is the scanner's & names nothing a scanned file wrote, so the operator is told it.
          warningEntry('ScanCore exited '.$commandExitCode.' scanning '.printableText(basename($pathToScan), TRUE).', which is not a verdict.'.($commandExitCode === 137 ? ' It was killed, most often by the memory ceiling. Raise the memory figure for Scan in --Maximum Per Conversion Resources--.' : '')); } }
      if ($skipReason !== '') {
        $ScanCompleted = FALSE;
        $pathVerdict = 'incomplete';
        $userLines[] = $skipReason;
        $ScanFindings[] = $skipReason; }
      else {
        // / What ScanCore said on the console, then what it wrote to its own log.
        // / Both are read, because a scanner that cannot open its log still reports on stdout
        // / & a finding nobody reads is not a finding.
        $logLines = $commandOutput;
        $logWasRead = TRUE;
        clearstatcache(TRUE, $scratchLog);
        if (is_array(@lstat($scratchLog))) {
          list ($logWasRead, $logText, $logNotice) = readFileWithoutFollowing($scratchLog, $logLimit + 1);
          if ($logWasRead && strlen($logText) > $logLimit) list ($logWasRead, $logNotice) = array(FALSE, 'It is longer than ScanCore writes one.');
          if ($logWasRead) $logLines = array_merge($logLines, array_filter(explode("\n", $logText), 'strlen')); }
        // / ScanCore opens a line with a timestamp, then Infected for an exact match, Suspicious for a heuristic, Classified for what a file may contain
        // / or Incomplete for what it could not read. Only Infected is a threat, as ScanCore intends. Its summary, such as Found 0 infected files, is none of them.
        list ($pathVerdict, $userLines) = readScanCoreLines($logLines, $pathToScan);
        if ($pathVerdict === 'infected') $ThreatWasFound = TRUE;
        // / What ScanCore cannot read inside it says nothing of, & such a file is not known to be clean.
        redeclare($archiveLines, unopenedArchiveLines($pathToScan));
        if (count($archiveLines) > 0 && $pathVerdict === 'clean') $pathVerdict = 'incomplete';
        $userLines = array_slice(array_merge($userLines, $archiveLines), 0, 100);
        if (!$logWasRead) {
          $ScanCompleted = FALSE;
          if ($pathVerdict === 'clean') $pathVerdict = 'incomplete';
          $userLines[] = 'ScanCore\'s log of '.printableText(basename($pathToScan), TRUE).' could not be read, so it was not scanned in full.';
          warningEntry('The log ScanCore wrote as it scanned '.printableText(basename($pathToScan), TRUE).' could not be read, so what it found is not known in full. '.$logNotice); }
        foreach ($userLines as $userLine) if (strpos($userLine, 'Classified: ') !== 0 && !in_array($userLine, $ScanFindings, TRUE)) $ScanFindings[] = $userLine; }
      // / The folder goes with the scan, however it ended, & so does any other log ScanCore began in it.
      if ($folderWasMade) removeWorkFolder($scanFolder);
      $ScanVerdicts[$pathToScan] = array('Verdict' => $pathVerdict, 'Lines' => $userLines); }
    if ($Verbose) logEntry('ScanCore examined '.count($pathsToScan).' path(s) & reported '.count($ScanFindings).' finding(s).'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scanCoreFile, $scanCoreDir, $scanCommand, $pathToScan, $scratchFolder, $scanFolder, $scratchLog, $userLine, $pathVerdict, $skipReason, $logText, $logNotice, $logLimit, $logWasRead, $folderWasMade, $scanVerbose, $scanDebug, $commandOutput, $logLines, $userLines, $archiveLines, $commandExitCode, $commandMayRun, $memoryLimit, $chunkSize, $pathsToScan);
  return array($ScanCompleted, $ThreatWasFound, $ScanFindings, $ScanVerdicts); }
// / -----------------------------------------------------------------------------------
?>
