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
// / v5.1.7ur.
// / The LibreOffice shared module, which is not a pipeline & converts nothing on its own.
// / It holds the code the Document & OCR pipelines both need, so neither depends on the other.
// / It is version pinned exactly as a pipeline is, by the table in Resources/Contract/app-engine-config.php.
// / It is loaded once per request, before the first pipeline that declared it.
// / Error block 2000 through 2004 & 2007 belongs to this module. 2006 was raised until v5.1.7.
// / 2005 belongs to the Document pipeline's XPS branch.
// / LibreOffice comes from verifiedToolPath(), so the manifest alone owns its minimum.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The version of this shared module. Read WITHOUT executing this file, then matched
// / EXACTLY against the pin in getAcceptedSharedModules().
$SharedModuleVersion = 'v5.1.7';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to neutralize external references inside an uploaded document.
// / Accepts the absolute path of the document to sanitize.
// / Returns a sanitization boolean & the number of references neutralized, in that order.
// / LibreOffice resolves a linked image, an INCLUDEPICTURE field & an external relationship
// / target by fetching the URL, which turns a document upload into a server side request.
// / The sandbox is what actually stops that fetch, & LibreOffice never runs without one, from v5.1.7.
// / This runs in front of it as a second control, so a reference is gone before the sandbox is asked
// / to hold it. Until v5.1.7 it was all that stood in front of a conversion an operator ran unsandboxed.
// / A reference is blanked rather than removed, because deleting the element that carries it
// / leaves a dangling identifier & some readers refuse the whole file.
// / A format this function does not recognize is reported as unsanitized rather than clean.
function sanitizeDocumentLinks($documentPath) {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  $DocumentIsSanitized = FALSE;
  $ReferencesRemoved = 0;
  $documentExtension = $entryName = $entryContents = $cleanContents = $flatContents = '';
  $zipArchive = FALSE;
  $entryIndex = $entryCount = $replacementCount = 0;
  $packagedFormats = array('docx', 'docm', 'dotx', 'dotm', 'xlsx', 'xlsm', 'xltx', 'xltm', 'pptx', 'pptm', 'potx', 'potm', 'odt', 'ods', 'odp', 'odg', 'odf', 'ott', 'ots', 'otp');
  $flatFormats = array('fodt', 'fods', 'fodp', 'xml', 'rtf');
  $documentExtension = strtolower((string)pathinfo($documentPath, PATHINFO_EXTENSION));
  // / A packaged format is a zip. Every part that can carry a reference is rewritten in place.
  if (in_array($documentExtension, $packagedFormats, TRUE)) {
    if (!class_exists('ZipArchive')) warningEntry('The PHP zip extension is unavailable, so '.basename($documentPath).' could not be checked for external references. The sandbox remains the only protection.');
    else {
      $zipArchive = new ZipArchive();
      if ($zipArchive->open($documentPath) !== TRUE) warningEntry('Could not open '.basename($documentPath).' to check it for external references.');
      else {
        $entryCount = $zipArchive->numFiles;
        while ($entryIndex < $entryCount) {
          $entryName = (string)$zipArchive->getNameIndex($entryIndex);
          // / Only the XML parts carry references. Media & binary parts are left untouched.
          if (substr($entryName, -4) === '.xml' or substr($entryName, -5) === '.rels') {
            $entryContents = (string)$zipArchive->getFromIndex($entryIndex);
            $cleanContents = neutralizeDocumentReferences($entryContents, $replacementCount);
            if ($cleanContents !== $entryContents) {
              $zipArchive->addFromString($entryName, $cleanContents);
              $ReferencesRemoved = $ReferencesRemoved + $replacementCount; } }
          $entryIndex++; }
        $zipArchive->close();
        $DocumentIsSanitized = TRUE; } } }
  // / A flat format is a single file. The same rewrite applies to the whole of it.
  else if (in_array($documentExtension, $flatFormats, TRUE)) {
    $flatContents = (string)@file_get_contents($documentPath);
    if ($flatContents === '') warningEntry('Could not read '.basename($documentPath).' to check it for external references.');
    else {
      $cleanContents = neutralizeDocumentReferences($flatContents, $replacementCount);
      if ($cleanContents !== $flatContents) {
        @file_put_contents($documentPath, $cleanContents, LOCK_EX);
        $ReferencesRemoved = $replacementCount; }
      $DocumentIsSanitized = TRUE; } }
  // / Every other format reaches the converter unexamined & relies on the sandbox alone.
  else $DocumentIsSanitized = FALSE;
  if ($Verbose) logEntry('Document Sanitization: '.basename($documentPath).', Format: '.($documentExtension === '' ? 'NONE' : $documentExtension).', Examined: '.($DocumentIsSanitized ? 'YES' : 'NO').', References Neutralized: '.$ReferencesRemoved.'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $zipArchive, $documentExtension, $entryName, $entryContents, $cleanContents, $flatContents, $entryIndex, $entryCount, $replacementCount, $packagedFormats, $flatFormats, $documentPath);
  return array($DocumentIsSanitized, $ReferencesRemoved); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to blank every external reference in one XML or flat document part.
// / Accepts the part contents & a counter that receives the number of replacements made.
// / Returns the rewritten contents.
// / Three carriers are handled. An OOXML relationship marked external, a field instruction
// / that names a fetching command & an ODF or SVG style link attribute.
// / A relative target is left alone, because it cannot leave the document package.
function neutralizeDocumentReferences($partContents, &$replacementCount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CleanContents = (string)$partContents;
  $runningCount = $stepCount = 0;
  $remoteSchemes = 'https?|ftps?|file|smb|ldap|gopher|dict|jar|mailto';
  // / An OOXML relationship that declares itself external. The target is emptied in place.
  $CleanContents = preg_replace('/(<Relationship\b(?=[^>]*TargetMode\s*=\s*"External")[^>]*?\sTarget\s*=\s*")[^"]*(")/i', '$1$2', $CleanContents, -1, $stepCount);
  $runningCount = $runningCount + (int)$stepCount;
  // / A relationship target carrying a remote scheme, whether or not it declares itself external.
  $CleanContents = preg_replace('/(<Relationship\b[^>]*?\sTarget\s*=\s*")(?:'.$remoteSchemes.'):[^"]*(")/i', '$1$2', $CleanContents, -1, $stepCount);
  $runningCount = $runningCount + (int)$stepCount;
  // / A field instruction that tells the renderer to go and fetch something.
  // / The instruction text is emptied & the element is left in place so the run stays valid.
  $CleanContents = preg_replace('/(<w:instrText\b[^>]*>)[^<]*\b(?:INCLUDEPICTURE|INCLUDETEXT|IMPORT|LINK|DDEAUTO|DDE|HYPERLINK)\b[^<]*(<\/w:instrText>)/i', '$1$2', $CleanContents, -1, $stepCount);
  $runningCount = $runningCount + (int)$stepCount;
  // / The same instruction expressed as an attribute rather than as element text.
  $CleanContents = preg_replace('/(\sw:instr\s*=\s*")[^"]*\b(?:INCLUDEPICTURE|INCLUDETEXT|IMPORT|LINK|DDEAUTO|DDE)\b[^"]*(")/i', '$1$2', $CleanContents, -1, $stepCount);
  $runningCount = $runningCount + (int)$stepCount;
  // / An ODF, SVG or generic xlink reference pointing off the machine.
  $CleanContents = preg_replace('/(\sxlink:href\s*=\s*")(?:'.$remoteSchemes.'):[^"]*(")/i', '$1$2', $CleanContents, -1, $stepCount);
  $runningCount = $runningCount + (int)$stepCount;
  // / A spreadsheet external workbook reference.
  $CleanContents = preg_replace('/(<externalReference\b[^>]*\sr:id\s*=\s*")[^"]*(")/i', '$1$2', $CleanContents, -1, $stepCount);
  $runningCount = $runningCount + (int)$stepCount;
  $replacementCount = $runningCount;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CleanContents is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $runningCount, $stepCount, $remoteSchemes, $partContents);
  return $CleanContents; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify that the Document Conversion Engine is installed & usable.
// / LibreOffice is version checked here, because every document conversion depends on it.
// / Nothing is started, because each conversion is its own sandboxed LibreOffice process.
function verifyDocumentConversionEngine() {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  $DocEnginePID = 0;
  $DocumentEngineStarted = $libreOfficeVersionIsValid = FALSE;
  $sofficeBinary = '';
  // / LibreOffice is the engine behind every document, spreadsheet & presentation conversion.
  $libreOfficeVersionIsValid = (verifiedToolPath('LibreOffice') !== FALSE);
  if (!$libreOfficeVersionIsValid) errorEntry('The installed LibreOffice version is missing, unidentifiable, or too old!', 2001, TRUE);
  else {
    $sofficeBinary = locateDependency('soffice');
    if ($sofficeBinary === '') $sofficeBinary = locateDependency('libreoffice');
    if ($sofficeBinary === '') errorEntry('Could not locate the LibreOffice binary!', 2000, TRUE);
    else $DocumentEngineStarted = TRUE; }
  // / Report a leftover listener. It is an open parsing surface that nothing needs any more.
  // / This does not use sandboxCommand(), because it asks the host whether a LibreOffice listener is running, & runs nothing a user sent.
  $DocEnginePID = (int)trim((string)shell_exec('pgrep soffice.bin | head -n 1'));
  if ($DocEnginePID > 0) warningEntry('A persistent LibreOffice listener is running as process '.$DocEnginePID.'. It is no longer used & is an unsandboxed parsing surface. Remove it from rc.local or the container entrypoint.');
  if ($Verbose && $DocumentEngineStarted) logEntry('Verified the Document Conversion Engine. Conversions run sandboxed, one process each.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libreOfficeVersionIsValid, $sofficeBinary);
  return array($DocumentEngineStarted, $DocEnginePID); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give LibreOffice a copy of its input, named after the output it is to write.
// / Accepts the input path & the output path. Returns a readiness boolean, the folder made & the copy's path, in that order.
// / LibreOffice names what it writes after what it reads, & replaces a file that already has that name.
// / Reading a copy named after the output means the only name it writes is the output's own.
// / The copy is made in a folder of its own beside the input, with a name nobody can predict.
// / mkdir() fails on a name that already exists, so a planted folder is never adopted.
// / Only a plain file with one name is copied, from v5.1.7, by the kernel's copyFileWithoutFollowing(), from the file it examined, so the
// / copy LibreOffice reads is the file it was handed & nothing a name was swapped for.
function makeLibreOfficeInput($inputPath, $outputPath) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $InputIsReady = $folderIsMade = FALSE;
  $InputFolder = $InputCopy = $candidateFolder = $copyNotice = '';
  $attempt = 0;
  // / Each name tried replaces the last through redeclare(), so a name that could not be made is shredded rather than left behind.
  while (!$folderIsMade && $attempt < 3) {
    $attempt++;
    redeclare($candidateFolder, dirname($inputPath).$DirSep.'libreoffice-'.bin2hex(random_bytes(16)));
    $folderIsMade = (@mkdir($candidateFolder, 0700) && is_dir($candidateFolder) && !is_link($candidateFolder)); }
  if ($folderIsMade) {
    $InputFolder = $candidateFolder;
    $InputCopy = $InputFolder.$DirSep.pathinfo($outputPath, PATHINFO_FILENAME).'.'.pathinfo($inputPath, PATHINFO_EXTENSION);
    list ($InputIsReady, $copyNotice) = copyFileWithoutFollowing($inputPath, $InputCopy, 0600); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderIsMade, $candidateFolder, $attempt, $copyNotice, $inputPath, $outputPath);
  return array($InputIsReady, $InputFolder, $InputCopy); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove a folder that makeLibreOfficeInput() made.
// / It removed the private profile an unsandboxed conversion was given as well, until v5.1.7, & keeps its name.
// / Accepts the folder's path. Returns TRUE when nothing of it is left.
// / A link inside the folder is removed as a link & never followed, so removing a folder
// / can only ever delete what is inside it.
function removeLibreOfficeProfile($profileFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ProfileIsRemoved = FALSE;
  $profileEntries = $profileEntry = NULL;
  if (is_string($profileFolder) && $profileFolder !== '' && is_dir($profileFolder) && !is_link($profileFolder)) {
    $profileEntries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($profileFolder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($profileEntries as $profileEntry) {
      if ($profileEntry->isDir() && !$profileEntry->isLink()) @rmdir($profileEntry->getPathname());
      else @unlink($profileEntry->getPathname()); }
    @rmdir($profileFolder); }
  $ProfileIsRemoved = !file_exists($profileFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $profileFolder, $profileEntries, $profileEntry);
  return $ProfileIsRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to convert one document with LibreOffice inside a sandbox.
// / Accepts the input path, the intended output path & the target extension, in that order.
// / Returns a completion boolean, whatever the converter printed, whether LibreOffice ran at all & whether something outside it stopped
// / it, in that order.
// / LibreOffice that never ran was refused, as a conversion no sandbox could be built for is, & would be refused again, so a caller
// / that retries stops, from v4.2.8. A caller that reads only the first two values is answered as it was.
// / LibreOffice that ran to its end & wrote nothing would write nothing again, because it has no filter for the pair or cannot open the
// / document, & it exits 0 either way. One something outside it stopped, as a memory ceiling or a supervisor stops it, exits 137 or
// / 143, & may finish when asked again, so it is said to have been stopped, from v4.3.0, & a caller retries only that. One that
// / crashed is not, from v5.0.0, because it would crash again on the same document, as pipelineCommandWasStopped() decides.
// / Each conversion is its own LibreOffice process inside sandboxCommand, with no network.
// / That closes every URL handler a hostile document could reach.
// / LibreOffice reads a copy of the input named after the output, so it writes the output's own name.
// / Without that copy it reads the original only when the name it would write is free, & the result is renamed.
// / Nor does it read the original where that is something other than a plain file with one name, from v5.1.7, because the copy is
// / refused for that, & reading the original would not be.
// / The output directory is a bare dot, because sandboxCommand changes into the writable mount first.
// / LibreOffice never runs without a sandbox, from v5.1.7, whatever its profile & --Require Sandbox-- say. sandboxWasBuilt() says whether
// / one was built, from v5.0.0.
function convertWithLibreOffice($inputPath, $outputPath, $targetExtension) {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection, $DirSep;
  $ConversionCompleted = $LibreOfficeRan = $LibreOfficeWasStopped = FALSE;
  $ReturnData = '';
  $sofficeBinary = $sofficeFlags = $importFlag = $targetFormat = $sofficeCommand = $sandboxedCommand = $producedPath = $cleanExtension = '';
  $inputFolder = $copyPath = $readPath = $derivedPath = '';
  $commandMayRun = $commandIsSandboxed = $documentIsSanitized = FALSE;
  $inputIsCopied = $readPathIsSafe = $inputIsPlain = FALSE;
  $commandOutput = $inputStatus = array();
  $writerTargets = array('doc', 'docx', 'odt', 'ott', 'fodt', 'rtf', 'xml');
  $referencesRemoved = $commandExitCode = 0;
  // / A filter may be appended to a format with a colon, so a colon is permitted here.
  $cleanExtension = preg_replace('/[^A-Za-z0-9_:.\-]/', '', (string)$targetExtension);
  $sofficeBinary = locateDependency('soffice');
  if ($sofficeBinary === '') $sofficeBinary = locateDependency('libreoffice');
  if ($sofficeBinary === '') errorEntry('LibreOffice could not be located for a document conversion!', 2002, FALSE);
  else if ($cleanExtension === '') errorEntry('A document conversion was requested with an unusable target format!', 2003, FALSE);
  else {
    $targetFormat = strtolower(explode(':', $cleanExtension)[0]);
    // / LibreOffice writes beside the output, & replaces a file that already has the name it writes.
    // / It reads a copy named after the output, so the only name it writes is the one the output was given.
    list ($inputIsCopied, $inputFolder, $copyPath) = makeLibreOfficeInput($inputPath, $outputPath);
    // / Without a copy it reads the original, which is safe only while nothing holds the name it would write.
    // / The copy & the original are held under names of their own, so the path LibreOffice reads is set once.
    $readPath = ($inputIsCopied ? $copyPath : $inputPath);
    if (!$inputIsCopied) {
      $derivedPath = dirname($outputPath).$DirSep.pathinfo($inputPath, PATHINFO_FILENAME).'.'.$targetFormat;
      // / The original is read only where it is a plain file with one name, or nothing at all, which LibreOffice cannot read.
      clearstatcache(TRUE, $inputPath);
      $inputStatus = @lstat($inputPath);
      $inputIsPlain = (!is_array($inputStatus) or (((int)$inputStatus['mode'] & 0170000) === 0100000 && (int)$inputStatus['nlink'] === 1));
      $readPathIsSafe = ($inputIsPlain && ($derivedPath === $outputPath or (!file_exists($derivedPath) && !is_link($derivedPath))));
      if ($readPathIsSafe) warningEntry('LibreOffice could not be given a copy of '.basename($inputPath).', so it read the original. Nothing held the name it writes, so nothing was replaced.');
      else if (!$inputIsPlain) warningEntry('A document conversion was refused, because '.basename($inputPath).' is not a plain file with one name, so LibreOffice was given no copy of it & never read it.');
      else errorEntry('A document conversion was refused, because LibreOffice could not be given a copy of '.basename($inputPath).' & would have replaced '.basename($derivedPath).'!', 2007, FALSE); }
    if ($inputIsCopied or $readPathIsSafe) {
      // / Neutralize external references before the converter ever opens the file.
      list ($documentIsSanitized, $referencesRemoved) = sanitizeDocumentLinks($readPath);
      if ($referencesRemoved > 0) warningEntry('Document Sanitization neutralized '.$referencesRemoved.' external reference(s) in '.basename($inputPath).' before conversion. A document requesting a remote resource is worth investigating.');
      // / Every flag here suppresses a prompt, a lock file or a recovery dialog that would hang a headless process.
      // / The user profile is written inside the sandbox tmpfs, so no state survives & no two conversions share one.
      // / LibreOffice never runs without a sandbox, from v5.1.7, so no profile is written outside one.
      $sofficeFlags = ' --headless --norestore --invisible --nolockcheck --nodefault --nofirststartwizard --nologo';
      // / LibreOffice opens a PDF in Draw, & Draw writes no word processing format.
      // / Writer's PDF import keeps the text for these targets.
      // / It leaves plain text & EPUB empty & HTML as pictures, so those are not given it.
      if (getExtension($inputPath) === 'pdf' && in_array($targetFormat, $writerTargets, TRUE)) $importFlag = ' --infilter=writer_pdf_import';
      $sofficeCommand = escapeshellarg($sofficeBinary).$sofficeFlags.$importFlag
        .' -env:UserInstallation=file:///tmp/hrc2-libreoffice'
        .' --convert-to '.escapeshellarg($cleanExtension)
        .' --outdir .'
        .' '.escapeshellarg($readPath);
      list ($commandMayRun, $sandboxedCommand) = sandboxCommand($sofficeCommand, $readPath, $outputPath, FALSE, 'libreoffice');
      // / sandboxCommand() limits a command it could not sandbox as well, so the two commands always differ, & the Engine is
      // / asked instead, from v5.0.0. Until then a command run with per conversion limits was taken for a sandboxed one, so
      // / LibreOffice wrote into the folder PHP was running in & used the shared profile.
      $commandIsSandboxed = sandboxWasBuilt();
      // / LibreOffice is refused wherever no sandbox could be built, from v5.1.7, whatever its profile & --Require Sandbox-- say, by the Owner's
      // / word. It reads a file an upload names, & a document carries macros, links & objects it may follow, so its sandbox is the boundary.
      // / Until v5.1.7 an application whose profile did not require one had it run unsandboxed, limited & with a private profile.
      if (!$commandMayRun or !$commandIsSandboxed) {
        $commandMayRun = FALSE;
        errorEntry('A document conversion was refused because no sandbox could be built! '.answerSandboxRefusal(2004), 2004, FALSE); }
      if ($commandMayRun) {
        exec('LANG=C.UTF-8 LC_ALL=C.UTF-8 '.$sandboxedCommand.' 2>&1', $commandOutput, $commandExitCode);
        $LibreOfficeRan = TRUE;
        $ReturnData = implode(PHP_EOL, $commandOutput);
        // / A process a signal ended exits 128 plus the signal's number. The Pipeline Core says which statuses those are, from v5.0.0.
        $LibreOfficeWasStopped = pipelineCommandWasStopped($commandExitCode);
        // / A LibreOffice that was killed exits 137, which is 128 plus the number of the signal that kills.
        // / Inside a per conversion ceiling that is almost always its memory.
        if ($commandExitCode === 137) warningEntry('LibreOffice was killed while it converted '.basename($inputPath).'. One killed inside a per conversion ceiling has almost always run out of the memory it was given. With --Enhanced Logging Verbosity-- on, the Conversion Limit entry names that ceiling, & --Maximum Per Conversion Resources-- in config.php sets the most each type may be given.');
        // / LibreOffice derives the output name from what it read, so rename when that differs.
        $producedPath = dirname($outputPath).$DirSep.pathinfo($readPath, PATHINFO_FILENAME).'.'.$cleanExtension;
        // / What a LibreOffice the time limit stopped or a signal ended left is not the document, from v5.1.7, so it is removed before it
        // / can be renamed, & a conversion a ceiling stopped is asked again rather than having its part kept.
        discardInterruptedOutput($producedPath, $commandExitCode);
        if ($producedPath !== $outputPath && file_exists($producedPath) && !file_exists($outputPath)) @rename($producedPath, $outputPath);
        if (file_exists($outputPath)) $ConversionCompleted = TRUE; } }
    // / The copy goes whatever happened, because it is a second copy of a user's file.
    if ($inputFolder !== '' && !removeLibreOfficeProfile($inputFolder)) warningEntry('A copy LibreOffice read could not be removed from '.$inputFolder.'.'); }
  // / The answer is read from the flag sandboxWasBuilt() keeps, because sandboxCommand() returns a command either way.
  if ($Verbose) logEntry('LibreOffice Conversion: '.basename($inputPath).' to '.$cleanExtension.', Sandboxed: '.($commandIsSandboxed ? 'YES' : 'NO').', Result: '.($ConversionCompleted ? 'OK' : 'FAILED').'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ReturnData, $LibreOfficeRan & $LibreOfficeWasStopped are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $sofficeBinary, $sofficeCommand, $sandboxedCommand, $producedPath, $cleanExtension, $commandMayRun, $documentIsSanitized, $referencesRemoved, $inputPath, $outputPath, $targetExtension, $sofficeFlags, $importFlag, $targetFormat, $writerTargets, $commandIsSandboxed, $commandOutput, $commandExitCode, $inputFolder, $copyPath, $readPath, $derivedPath, $inputIsCopied, $readPathIsSafe, $inputIsPlain, $inputStatus);
  return array($ConversionCompleted, $ReturnData, $LibreOfficeRan, $LibreOfficeWasStopped); }
// / -----------------------------------------------------------------------------------

?>
