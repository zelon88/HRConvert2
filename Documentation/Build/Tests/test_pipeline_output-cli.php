<?php
// HRProprietary Engine v5.1.7ur. The suite of what the LaTeX & OCR pipelines take from a converter, & of what the shared LibreOffice
// module copies, from v5.1.7, & of the pages the OCR pipeline reads, Purple_Team NCR-0040.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_pipeline_output-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// typesetLaTeX() & the two functions it asks, ocrFiles() & the two it reads a scan with, makeLibreOfficeInput() & convertWithLibreOffice()
// are lifted out of the tree's own pipelines, exactly as the tree has them, & so are the kernel's & the Pipeline Core's functions they
// take a file with, & the two shared modules OCR counts a PDF's pages & makes a file's folder with. No converter runs. A stand-in for each
// writes what the converter would have written: TeX a PDF & its log, pdftotext a form feed for each page that holds no text, PDFInfo how
// many pages there are, ImageMagick a jpg of the page it is asked for by its number, & Tesseract that page's text. Where a check says so
// it leaves a link in the place of what it would have written, to a file outside the conversion, which a pipeline must neither take, read,
// write nor hand on, & a link takes the name a scan's text is to have in the user's folder. Each such check is made with that folder on
// the conversion's filesystem & on another, because between two a file is moved by copying it, & the two scratch folders contained.sh
// makes are two filesystems.
// The OCR pipeline is HRConvert2 v4.4.9's, taken whole, & it reads a scan by a rule of its own: a page that cannot be read ends the scan
// with an error & nothing is handed on, & a scan pdftotext left nothing usable of is read page by page.
// From HRConvert2 v4.5.1 each tool writes in a folder the Engine makes for that run, & what is made is placed in the user's folder by the Engine, under
// the next free name where something took the one chosen in between. Until then what took it was replaced.
//
// It removes nothing but what the pipelines themselves remove. Every file it writes is beneath its scratch folders.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$kernelFile = $tree.'/Resources/Kernel/kernel.php';
$pipelineCoreFile = $tree.'/Resources/Engine/Cores/pipelineCore.php';
$latexFile = $tree.'/Resources/Pipelines/LaTeX/pipeline.php';
$ocrFile = $tree.'/Resources/Pipelines/OCR/pipeline.php';
$libreOfficeFile = $tree.'/Resources/Pipelines/Shared/libreOffice.php';
$decodersFile = $tree.'/Resources/Pipelines/Shared/imageMagickDecoders.php';
$workFolderFile = $tree.'/Resources/Pipelines/Shared/workFolder.php';
$engineFile = $tree.'/Resources/Engine/engine.php';
foreach (array($latexFile, $ocrFile, $libreOfficeFile, $decodersFile, $workFolderFile, $engineFile) as $pipelineFile) if (!is_file($pipelineFile)) testStop($tree.' holds no '.substr($pipelineFile, strlen($tree) + 1).', so there is nothing here to ask.');

// What the kernel & the Engine would have set before any function here ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$VirusScan = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$Lolol = PHP_EOL.PHP_EOL;
$Append = FILE_APPEND;
$SleepTimer = 0;
$ConvertTempDir = '';
// The sessions' folder of a case, & the names the day's folder & the session's own have in it. A file is read in a folder beside the session's.
$ConvertLoc = '';
$SesHash = 'a-day';
$SesHash2 = 'a-session';
$PermissionLevels = 0755;
$TestLog = array();

// What this suite answers for wherever it is asked. Each is here only so a stand-in can be made for it, & stops the suite where it
// is reached, because nothing here may ask the host what the real one would.
function notHere($functionName) { testStop($functionName.'() was reached, & this suite answers for it everywhere.'); }
function verifiedToolPath(...$arguments) { notHere('verifiedToolPath'); }
function verifiedToolVerdict(...$arguments) { notHere('verifiedToolVerdict'); }
function makeWorkFolder(...$arguments) { notHere('makeWorkFolder'); }
function makeSessionWorkFolder(...$arguments) { notHere('makeSessionWorkFolder'); }
function runInWorkFolder(...$arguments) { notHere('runInWorkFolder'); }
function removeWorkFolder(...$arguments) { notHere('removeWorkFolder'); }
function sandboxCommand(...$arguments) { notHere('sandboxCommand'); }
function sandboxWasBuilt(...$arguments) { notHere('sandboxWasBuilt'); }
function pipelineRetryIsDue(...$arguments) { notHere('pipelineRetryIsDue'); }
function resolveConversionRuntime(...$arguments) { notHere('resolveConversionRuntime'); }
function verifyFile(...$arguments) { notHere('verifyFile'); }
function imageMagickDecoder(...$arguments) { notHere('imageMagickDecoder'); }
function runPipelineCommand(...$arguments) { notHere('runPipelineCommand'); }
function convertWithLibreOffice(...$arguments) { notHere('convertWithLibreOffice'); }
function verifyDocumentConversionEngine(...$arguments) { notHere('verifyDocumentConversionEngine'); }
function runVirusScan(...$arguments) { notHere('runVirusScan'); }
function locateDependency(...$arguments) { notHere('locateDependency'); }
function makeLibreOfficeInput(...$arguments) { notHere('makeLibreOfficeInput'); }
function sanitizeDocumentLinks(...$arguments) { notHere('sanitizeDocumentLinks'); }
function removeLibreOfficeProfile(...$arguments) { notHere('removeLibreOfficeProfile'); }

// Whether a line holding the text was logged since the log was last emptied.
function logHas($expectedText) {
  foreach ((array)$GLOBALS['TestLog'] as $line) if (strpos((string)$line, $expectedText) !== FALSE) return TRUE;
  return FALSE; }

// What is at a path: nothing, a link, a folder, or a plain file & what it holds.
function whatIsAt($path) {
  clearstatcache();
  if (!is_array(@lstat($path))) return 'nothing';
  if (is_link($path)) return 'a link';
  if (is_dir($path)) return 'a folder';
  return 'a file holding '.json_encode((string)file_get_contents($path)); }

// The text of the pages named, as the Tesseract stand-in writes each & ocrFiles() joins them.
function pagesRead($pageNumbers) {
  $pagesText = '';
  foreach ($pageNumbers as $pageNumber) $pagesText .= 'Text read from page '.$pageNumber.PHP_EOL."\f".PHP_EOL;
  return $pagesText; }

// The words of a command the Engine built with escapeshellarg(), in order.
function commandWords($command) {
  preg_match_all("/'([^']*)'/", (string)$command, $wordMatches);
  return $wordMatches[1]; }

liftFunctions($kernelFile, array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'getExtension', 'pathIsTrustedByRoot', 'findAccountDatabaseEntry', 'identifyRunningAccount', 'folderIsHeldForRoot', 'readFileWithoutFollowing'), array());
liftFunctions($kernelFile, array('temporaryPathBeside', 'writeFileWithoutFollowing', 'copyFileWithoutFollowing'), array('rename', 'unlink'));
liftFunctions($engineFile, array('is_dir_empty', 'cleanFolderTree', 'cleanFiles'), array('unlink', 'rmdir'));
$ConvertLoc = makeFolder(scratchPath('days'), 0700);
if (liftToolFolders($tree)) {
  eval('function applicationSetting($name, $default) { return $default; } function extensionIsHandled($extension) { return TRUE; }');
  liftFunctions($engineFile, array('placeSessionFile', 'extensionIsDangerous', 'dangerousFileNames'), array('unlink', 'rename')); }
liftFunctions($pipelineCoreFile, array('pipelineCommandWasStopped', 'pipelineCommandWasInterrupted', 'discardInterruptedOutput', 'pipelineOutputIsUsable'), array('unlink'));
liftSandboxRefusals('', $tree);
standInFor('tex', array('verifiedToolPath', 'verifiedToolVerdict', 'makeWorkFolder', 'makeSessionWorkFolder', 'runInWorkFolder', 'removeWorkFolder', 'sandboxCommand', 'pipelineRetryIsDue', 'resolveConversionRuntime'));
liftFunctionsInto('tex', $latexFile, array_merge(array('latexFirstError', 'latexNeedsRerun', 'typesetLaTeX'), functionsHeld($latexFile, array('stageLaTeXPass'))), array('unlink', 'rename'));
standInFor('ocr', array('verifiedToolPath', 'verifyFile', 'imageMagickDecoder', 'sandboxCommand', 'sandboxWasBuilt', 'runPipelineCommand', 'resolveConversionRuntime', 'convertWithLibreOffice', 'verifyDocumentConversionEngine', 'runVirusScan'));
liftFunctionsInto('ocr', $workFolderFile, array('makeWorkFolder', 'makeSessionWorkFolder', 'removeWorkFolder'), array());
liftFunctionsInto('ocr', $decodersFile, array('readPdfPageCount'), array());
liftFunctionsInto('ocr', $ocrFile, array_merge(array('runOcrTool', 'readScanPages', 'ocrFiles'), functionsHeld($ocrFile, array('runOcrOffice'))), array('unlink', 'rename'));
liftFunctionsInto('loinput', $libreOfficeFile, array('makeLibreOfficeInput'), array());
standInFor('lo', array('locateDependency', 'makeLibreOfficeInput', 'sanitizeDocumentLinks', 'sandboxCommand', 'sandboxWasBuilt', 'removeLibreOfficeProfile'));
liftFunctionsInto('lo', $libreOfficeFile, array('convertWithLibreOffice'), array('exec', 'rename'));

// Files outside every conversion, which a link a converter leaves leads to. The first is one the web server account could read, the
// second one it could write.
$outsideFolder = makeFolder(scratchPath('outside'), 0700);
$secretPath = writeScratchFile($outsideFolder.'/secret.txt', '! a line that is not the conversion\'s', 0600);
$writablePath = writeScratchFile($outsideFolder.'/writable.txt', 'written by nobody here', 0600);
$caseNumber = 0;


// Part 1. LaTeX. TeX writes the PDF & its log in a work folder, & only the PDF is taken out, to the user's folder.
// Asks typesetLaTeX() once. What the TeX stand-in writes is named: the PDF as a plain file or a link out, & the log as TeX's own, one
// that asks for a second pass, or a link to a file that holds such a line. Gives back the six values, the passes TeX ran, & the folders.
function typesetOnce($pdfLeft, $logLeft, $otherFilesystem) {
  global $TestLog, $secretPath, $caseNumber;
  $TestLog = array();
  $caseNumber++;
  $userFolder = makeFolder(($otherFilesystem ? otherPath('latex-user-'.$caseNumber) : scratchPath('latex-user-'.$caseNumber)), 0700);
  $workFolder = makeFolder(scratchPath('latex-work-'.$caseNumber), 0700);
  $texPath = writeScratchFile($userFolder.'/paper.tex', '\documentclass{article}\begin{document}Hello\end{document}', 0600);
  $rerunPath = writeScratchFile(scratchPath('latex-rerun-'.$caseNumber.'.log'), 'LaTeX Warning: Label(s) may have changed. Rerun to get cross-references right.', 0600);
  setHooks(array(
    'verifiedToolPath' => function ($arguments, $count) { return array('answer', '/stand/in/xelatex'); },
    'makeWorkFolder' => function ($arguments, $count) use ($workFolder) { return array('answer', array(TRUE, $workFolder)); },
    'makeSessionWorkFolder' => function ($arguments, $count) use ($workFolder) { return array('answer', array(TRUE, $workFolder)); },
    'sandboxCommand' => function ($arguments, $count) { return array('answer', array(TRUE, $arguments[0])); },
    'pipelineRetryIsDue' => function ($arguments, $count) { return array('answer', $count === 1); },
    'removeWorkFolder' => function ($arguments, $count) { return array('answer', TRUE); },
    'runInWorkFolder' => function ($arguments, $count) use ($pdfLeft, $logLeft, $workFolder, $secretPath, $rerunPath) {
      if ($count === 1) {
        if ($pdfLeft === 'file') writeScratchFile($workFolder.'/document.pdf', '%PDF-1.4 the typeset paper', 0600);
        if ($pdfLeft === 'link') symlink($secretPath, mustBeScratch($workFolder.'/document.pdf'));
        if ($logLeft === 'log') writeScratchFile($workFolder.'/document.log', 'This is XeTeX. Output written on document.pdf (1 page).', 0600);
        if ($logLeft === 'stopped') writeScratchFile($workFolder.'/document.log', 'This is XeTeX.'.PHP_EOL.'! Undefined control sequence.'.PHP_EOL, 0600);
        if ($logLeft === 'rerun') writeScratchFile($workFolder.'/document.log', (string)file_get_contents($rerunPath), 0600);
        if ($logLeft === 'link to a stop') symlink($secretPath, mustBeScratch($workFolder.'/document.log'));
        if ($logLeft === 'link to a rerun') symlink($rerunPath, mustBeScratch($workFolder.'/document.log')); }
      return array('answer', array(0, '')); }));
  $sixValues = tex\typesetLaTeX($texPath, $userFolder.'/paper.pdf', 'pdf');
  $passesRun = isset($GLOBALS['TestHookCalls']['runInWorkFolder']) ? $GLOBALS['TestHookCalls']['runInWorkFolder'] : 0;
  setHooks(array());
  return array($sixValues, $passesRun, $userFolder, $workFolder); }

foreach (array(FALSE => 'its own', TRUE => 'another') as $otherFilesystem => $filesystemWords) {
  $partNumber = $otherFilesystem ? '1.2' : '1.1';
  list ($sixValues, $passesRun, $userFolder, $workFolder) = typesetOnce('file', 'log', (bool)$otherFilesystem);
  check($partNumber.'.1 with the user\'s folder on '.$filesystemWords.' filesystem, a PDF TeX writes is taken out as a plain file, whole',
    field($sixValues, 0) === TRUE && field($sixValues, 1) === FALSE && whatIsAt($userFolder.'/paper.pdf') === 'a file holding "%PDF-1.4 the typeset paper"' && $TestLog === array(), whatIsAt($userFolder.'/paper.pdf').' '.implode(' | ', $TestLog));
  list ($sixValues, $passesRun, $userFolder, $workFolder) = typesetOnce('link', 'log', (bool)$otherFilesystem);
  check($partNumber.'.2 a link TeX leaves as the PDF is refused with a warning & 45003, & nothing is put in the user\'s folder',
    field($sixValues, 0) === FALSE && field($sixValues, 1) === TRUE && whatIsAt($userFolder.'/paper.pdf') === 'nothing' && logHas('WARNING!!! The PDF TeX left was refused') && logHas('ERROR!!! 45003,'),
    whatIsAt($userFolder.'/paper.pdf').' '.implode(' | ', $TestLog));
  check($partNumber.'.3 & what the link led to is as it was', whatIsAt($secretPath) === 'a file holding '.json_encode('! a line that is not the conversion\'s'), whatIsAt($secretPath)); }

list ($sixValues, $passesRun, $userFolder, $workFolder) = typesetOnce('none', 'stopped', FALSE);
check('1.3 where TeX stopped, the line it stopped at is read from its log & said with 45000', field($sixValues, 0) === FALSE && logHas('ERROR!!! 45000,') && logHas('! Undefined control sequence.'), implode(' | ', $TestLog));
list ($sixValues, $passesRun, $userFolder, $workFolder) = typesetOnce('none', 'link to a stop', FALSE);
check('1.4 a log TeX leaves as a link is not read, so nothing it leads to is said, & a warning says why', field($sixValues, 0) === FALSE && logHas('ERROR!!! 45000,')
  && !logHas('a line that is not the conversion') && logHas('WARNING!!! TeX\'s log was not read, so why it stopped is not known.'), implode(' | ', $TestLog));
list ($sixValues, $passesRun, $userFolder, $workFolder) = typesetOnce('file', 'rerun', FALSE);
check('1.5 a log that asks for a second pass is given one', field($sixValues, 0) === TRUE && $passesRun === 2, $passesRun.' pass(es) '.implode(' | ', $TestLog));
list ($sixValues, $passesRun, $userFolder, $workFolder) = typesetOnce('file', 'link to a rerun', FALSE);
check('1.6 a log TeX leaves as a link to a file that asks for one is not read, & no second pass is run', field($sixValues, 0) === TRUE && $passesRun === 1, $passesRun.' pass(es) '.implode(' | ', $TestLog));


// Part 2. OCR. The stand-ins read what each fake PDF says of itself: how many pages it has, & whether they hold text.
// Asks ocrFiles() once for the files named, by the method named, for the format named. Each file is described by its pages, its text &
// what a tool leaves in the place of what it writes, or what takes the name the text is given while the first page is drawn. Gives back the three values, what ImageMagick & Tesseract were asked to read, what
// LibreOffice was handed each time, as whether it was a link & the text it held, & the user's folder, in that order.
function ocrOnce($fileDescriptions, $method, $userExtension, $otherFilesystem) {
  global $TestLog, $ConvertTempDir, $ConvertDir, $ConvertLoc, $outsideFolder, $secretPath, $writablePath, $caseNumber;
  $TestLog = array();
  $caseNumber++;
  $ConvertLoc = makeFolder(scratchPath('ocr-sessions-'.$caseNumber), 0700);
  $tempFolder = makeFolder(scratchPath('ocr-temp-'.$caseNumber), 0700);
  $userFolder = makeFolder(($otherFilesystem ? otherPath('ocr-user-'.$caseNumber) : scratchPath('ocr-user-'.$caseNumber)), 0700);
  $ConvertTempDir = $tempFolder.'/';
  $ConvertDir = $userFolder.'/';
  $asked = array('ImageMagick' => 0, 'Tesseract' => array());
  $libreOfficeHanded = array();
  foreach ($fileDescriptions as $fileName => $fileDescription) writeScratchFile($tempFolder.'/'.$fileName, json_encode($fileDescription), 0600);
  setHooks(array(
    'verifiedToolPath' => function ($arguments, $count) { return array('answer', array('Tesseract' => '/stand/in/tesseract', 'Poppler Utils' => '/stand/in/pdftotext', 'PDFInfo' => '/stand/in/pdfinfo', 'ImageMagick' => '/stand/in/magick', 'Ghostscript' => '/stand/in/gs')[$arguments[0]]); },
    'verifyFile' => function ($arguments, $count) use ($tempFolder, $userFolder, $userExtension) {
      $baseName = pathinfo($arguments[0], PATHINFO_FILENAME);
      return array('answer', array(TRUE, $tempFolder.'/'.$arguments[0], $tempFolder.'/'.$arguments[0], 'pdf', $userFolder.'/'.$baseName.'.'.$userExtension, $baseName.'.'.$userExtension)); },
    'imageMagickDecoder' => function ($arguments, $count) { return array('answer', array(TRUE, 'pdf')); },
    'sandboxCommand' => function ($arguments, $count) { return array('answer', array(TRUE, $arguments[0])); },
    'sandboxWasBuilt' => function ($arguments, $count) { return array('answer', TRUE); },
    'resolveConversionRuntime' => function ($arguments, $count) { return array('answer', array(TRUE, 60)); },
    'verifyDocumentConversionEngine' => function ($arguments, $count) { return array('answer', array(TRUE, 0)); },
    'convertWithLibreOffice' => function ($arguments, $count) use (&$libreOfficeHanded) {
      clearstatcache();
      $libreOfficeHanded[] = array(is_link($arguments[0]), (string)@file_get_contents($arguments[0]));
      return array('answer', array(FALSE, '')); },
    'runPipelineCommand' => function ($arguments, $count) use ($tempFolder, $userFolder, $outsideFolder, $secretPath, $writablePath, &$asked) {
      $words = commandWords($arguments[0]);
      if ($words[0] === '/stand/in/pdftotext') {
        $described = json_decode((string)file_get_contents($words[1]), TRUE);
        if ($described['Left'] === 'pdftotext link') symlink($secretPath, mustBeScratch($words[2]));
        else if ($described['Text']) writeScratchFile($words[2], implode("\f", array_map(function ($pageNumber) { return 'Text the PDF holds on page '.$pageNumber; }, range(1, $described['Pages'])))."\f", 0600);
        else writeScratchFile($words[2], str_repeat("\f", $described['Pages']), 0600); }
      if ($words[0] === '/stand/in/pdfinfo') return array('answer', array('Pages:           '.json_decode((string)file_get_contents($words[1]), TRUE)['Pages'].PHP_EOL, 0));
      if ($words[0] === '/stand/in/magick') {
        $asked['ImageMagick']++;
        $pageNumber = (int)trim($words[3], '[]') + 1;
        writeScratchFile($words[4], 'page '.$pageNumber, 0600);
        $leftHere = ($pageNumber === 1) ? json_decode((string)file_get_contents($words[2]), TRUE)['Left'] : '';
        if ($leftHere === 'convert link') symlink($writablePath, mustBeScratch(dirname($words[4]).'/document.txt'));
        if ($leftHere === 'a link to a file at its name') symlink($writablePath, mustBeScratch($userFolder.'/scan.txt'));
        if ($leftHere === 'a link that leads nowhere at its name') symlink($outsideFolder.'/nothing.txt', mustBeScratch($userFolder.'/scan.txt')); }
      if ($words[0] === '/stand/in/tesseract') {
        $pageRead = (string)file_get_contents($words[1]);
        $asked['Tesseract'][] = $pageRead;
        $described = json_decode((string)file_get_contents(dirname($words[1]).'/document.pdf'), TRUE);
        if ($described['Left'] === 'tesseract link on '.$pageRead) symlink($secretPath, mustBeScratch($words[2].'.txt'));
        else writeScratchFile($words[2].'.txt', 'Text read from '.$pageRead.PHP_EOL."\f", 0600); }
      return array('answer', array('', 0)); }));
  $threeValues = ocr\ocrFiles(array_keys($fileDescriptions), '', $userExtension, $method);
  setHooks(array());
  return array($threeValues, $asked, $libreOfficeHanded, $userFolder); }

// A scan, which holds no text, & a PDF that holds its text, as each tool would find them.
function scanned($pages, $left = '') { return array('Pages' => $pages, 'Text' => FALSE, 'Left' => $left); }
function written($pages) { return array('Pages' => $pages, 'Text' => TRUE, 'Left' => ''); }

list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(3)), 0, 'txt', FALSE);
check('2.1 a scan of three pages, by the automatic method, is read by Tesseract, & every page\'s text is handed on, in order', field($threeValues, 0) === TRUE
  && whatIsAt($userFolder.'/scan.txt') === 'a file holding '.json_encode(pagesRead(array(1, 2, 3))), whatIsAt($userFolder.'/scan.txt').' '.implode(' | ', $TestLog));
list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(3)), 1, 'txt', FALSE);
check('2.2 the same scan by the simple method is read by pdftotext alone, & what it found is handed on, as asked', field($threeValues, 0) === TRUE && $asked['ImageMagick'] === 0
  && whatIsAt($userFolder.'/scan.txt') === 'a file holding '.json_encode("\f\f\f"), whatIsAt($userFolder.'/scan.txt').' '.implode(' | ', $TestLog));
list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(3)), 2, 'txt', FALSE);
check('2.3 the same scan by the advanced method hands on every page\'s text, in order', field($threeValues, 0) === TRUE
  && whatIsAt($userFolder.'/scan.txt') === 'a file holding '.json_encode(pagesRead(array(1, 2, 3))), whatIsAt($userFolder.'/scan.txt').' '.implode(' | ', $TestLog));
list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(11)), 2, 'txt', FALSE);
check('2.4 a scan of eleven pages is read in the order of its pages, & the eleventh is read last', field($threeValues, 0) === TRUE
  && $asked['Tesseract'] === array_map(function ($pageNumber) { return 'page '.$pageNumber; }, range(1, 11))
  && whatIsAt($userFolder.'/scan.txt') === 'a file holding '.json_encode(pagesRead(range(1, 11))), json_encode($asked['Tesseract']).' '.whatIsAt($userFolder.'/scan.txt'));
list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(1)), 2, 'txt', FALSE);
check('2.5 a scan of one page by the advanced method is read as one page', field($threeValues, 0) === TRUE
  && whatIsAt($userFolder.'/scan.txt') === 'a file holding '.json_encode(pagesRead(array(1))), whatIsAt($userFolder.'/scan.txt'));
foreach (array(0 => 'automatic', 1 => 'simple') as $methodNumber => $methodName) {
  list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('paper.pdf' => written(2)), $methodNumber, 'txt', FALSE);
  check('2.'.($methodNumber + 6).' a PDF that holds its text, by the '.$methodName.' method, is read by pdftotext as it was, & Tesseract is not asked', field($threeValues, 0) === TRUE
    && $asked['ImageMagick'] === 0 && $asked['Tesseract'] === array()
    && whatIsAt($userFolder.'/paper.txt') === 'a file holding '.json_encode("Text the PDF holds on page 1\fText the PDF holds on page 2\f"), whatIsAt($userFolder.'/paper.txt')); }
list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('paper.pdf' => written(2), 'scan.pdf' => scanned(2)), 0, 'txt', FALSE);
check('2.8 the automatic method holds for every file of a selection, so a scan after a PDF that holds its text is read by Tesseract',
  field($threeValues, 2) === array('paper.txt', 'scan.txt') && whatIsAt($userFolder.'/paper.txt') === 'a file holding '.json_encode("Text the PDF holds on page 1\fText the PDF holds on page 2\f")
  && whatIsAt($userFolder.'/scan.txt') === 'a file holding '.json_encode(pagesRead(array(1, 2))), whatIsAt($userFolder.'/scan.txt'));

foreach (array(FALSE => 'its own', TRUE => 'another') as $otherFilesystem => $filesystemWords) {
  $partNumber = $otherFilesystem ? '3.2' : '3.1';
  list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(3, 'pdftotext link')), 1, 'txt', (bool)$otherFilesystem);
  check($partNumber.'.1 with the user\'s folder on '.$filesystemWords.' filesystem, a link pdftotext leaves as the text is not read, with 15004, & the scan\'s own pages are read & handed on in its place',
    field($threeValues, 0) === TRUE && whatIsAt($userFolder.'/scan.txt') === 'a file holding '.json_encode(pagesRead(array(1, 2, 3))) && logHas('ERROR!!! 15004,'),
    whatIsAt($userFolder.'/scan.txt').' '.implode(' | ', $TestLog));
  list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(3, 'tesseract link on page 2')), 2, 'txt', (bool)$otherFilesystem);
  check($partNumber.'.2 a link Tesseract leaves as a page\'s text is not read, & no part of the scan is handed on, with 15005 & 15011',
    field($threeValues, 0) === FALSE && field($threeValues, 1) === TRUE && whatIsAt($userFolder.'/scan.txt') === 'nothing' && logHas('WARNING!!! The text Tesseract read from page 2 of 3 was refused.')
    && logHas('ERROR!!! 15005,') && logHas('ERROR!!! 15011,'), whatIsAt($userFolder.'/scan.txt').' '.implode(' | ', $TestLog));
  list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(3, 'convert link')), 2, 'txt', (bool)$otherFilesystem);
  check($partNumber.'.3 a link left where every page\'s text is written is replaced, & what it led to is never written', field($threeValues, 0) === TRUE
    && whatIsAt($userFolder.'/scan.txt') === 'a file holding '.json_encode(pagesRead(array(1, 2, 3))) && whatIsAt($writablePath) === 'a file holding '.json_encode('written by nobody here'),
    whatIsAt($userFolder.'/scan.txt').' '.whatIsAt($writablePath));
  list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(3, 'pdftotext link')), 1, 'docx', (bool)$otherFilesystem);
  check($partNumber.'.4 a link pdftotext leaves as the text is not handed to LibreOffice either, which is handed the text of the scan\'s own pages', $libreOfficeHanded === array(array(FALSE, pagesRead(array(1, 2, 3)))),
    json_encode($libreOfficeHanded).' '.implode(' | ', $TestLog));
  check($partNumber.'.5 & what every link led to is as it was', whatIsAt($secretPath) === 'a file holding '.json_encode('! a line that is not the conversion\'s'), whatIsAt($secretPath));
  // The core chose the text's name while it was free. Something that took it since is never opened. The text is read by the name it says it was given.
  foreach (array('.6' => 'a link to a file', '.7' => 'a link that leads nowhere') as $checkNumber => $whatIsThere) {
    list ($threeValues, $asked, $libreOfficeHanded, $userFolder) = ocrOnce(array('scan.pdf' => scanned(2, $whatIsThere.' at its name')), 2, 'txt', (bool)$otherFilesystem);
    $placedText = $userFolder.'/'.basename((string)field(field($threeValues, 2), 0));
    check($partNumber.$checkNumber.' the text is placed as a plain file where '.$whatIsThere.' took its name in between, & nothing is written or made where that leads', field($threeValues, 0) === TRUE
      && whatIsAt($placedText) === 'a file holding '.json_encode(pagesRead(array(1, 2))) && whatIsAt($writablePath) === 'a file holding '.json_encode('written by nobody here') && whatIsAt($outsideFolder.'/nothing.txt') === 'nothing',
      whatIsAt($placedText).' '.whatIsAt($writablePath).' '.whatIsAt($outsideFolder.'/nothing.txt').' '.implode(' | ', $TestLog)); } }


// Part 4. The shared LibreOffice module. LibreOffice reads a copy of its input, & never one a link leads to.
$copyFolder = makeFolder(scratchPath('libreoffice'), 0700);
writeScratchFile($copyFolder.'/notes.txt', 'the text OCR read', 0600);
symlink($secretPath, mustBeScratch($copyFolder.'/linked.txt'));
$TestLog = array();
list ($inputIsReady, $inputFolder, $inputCopy) = loinput\makeLibreOfficeInput($copyFolder.'/notes.txt', $copyFolder.'/notes.docx');
check('4.1 a plain file is copied for LibreOffice, whole, into a folder of its own, under the output\'s name', $inputIsReady === TRUE && dirname($inputCopy) === $inputFolder
  && basename($inputCopy) === 'notes.txt' && whatIsAt($inputCopy) === 'a file holding '.json_encode('the text OCR read'), whatIsAt($inputCopy));
list ($inputIsReady, $inputFolder, $inputCopy) = loinput\makeLibreOfficeInput($copyFolder.'/linked.txt', $copyFolder.'/linked.docx');
check('4.2 a link is not copied for LibreOffice, & nothing it leads to is', $inputIsReady === FALSE && whatIsAt($inputCopy) === 'nothing', whatIsAt($inputCopy));
// Without a copy, convertWithLibreOffice() reads the original only where it is a plain file with one name.
function convertOnce($inputName) {
  global $TestLog, $copyFolder;
  $TestLog = array();
  setHooks(array(
    'locateDependency' => function ($arguments, $count) { return array('answer', '/stand/in/soffice'); },
    'makeLibreOfficeInput' => function ($arguments, $count) { return array('answer', array(FALSE, '', '')); },
    'sanitizeDocumentLinks' => function ($arguments, $count) { return array('answer', array(TRUE, 0)); },
    'sandboxCommand' => function ($arguments, $count) { return array('answer', array(FALSE, '')); },
    'sandboxWasBuilt' => function ($arguments, $count) { return array('answer', FALSE); },
    'removeLibreOfficeProfile' => function ($arguments, $count) { return array('answer', TRUE); }));
  $converted = lo\convertWithLibreOffice($copyFolder.'/'.$inputName, $copyFolder.'/'.pathinfo($inputName, PATHINFO_FILENAME).'.docx', 'docx');
  $handedOn = (isset($GLOBALS['TestHookCalls']['sanitizeDocumentLinks']) ? $GLOBALS['TestHookCalls']['sanitizeDocumentLinks'] : 0) + (isset($GLOBALS['TestHookCalls']['sandboxCommand']) ? $GLOBALS['TestHookCalls']['sandboxCommand'] : 0);
  setHooks(array());
  return array($converted, $handedOn); }
list ($converted, $handedOn) = convertOnce('notes.txt');
check('4.3 a plain file LibreOffice could not be given a copy of is read as the original, as before', $handedOn === 2 && logHas('LibreOffice could not be given a copy of notes.txt, so it read the original.'), implode(' | ', $TestLog));
list ($converted, $handedOn) = convertOnce('linked.txt');
check('4.4 a link is never read as the original either, & a warning says the conversion was refused', field($converted, 0) === FALSE && $handedOn === 0
  && logHas('WARNING!!! A document conversion was refused, because linked.txt is not a plain file with one name, so LibreOffice was given no copy of it & never read it.'), implode(' | ', $TestLog));

finish('test_pipeline_output');
