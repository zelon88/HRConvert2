<?php
// HRProprietary Engine v5.1.7ur. The suite of how the OCR & LaTeX pipelines take what their tools leave, & of the pages of a PDF the
// OCR & Image pipelines hand over, from HRConvert2 v4.4.9, for Purple_Team NCR-0040, NCR-0046, NCR-0047 & NCR-0051, HOLD-0008 & HOLD-0009.
// From HRConvert2 v4.5.0 it is the suite of how a picture is asked for, & why one is refused, as well, for NCR-0061.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_outputs-cli.php [TREE]
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// The pipelines' own functions are lifted out of the tree exactly as the tree has them, into namespaces where stand-ins answer for the
// core, the sandbox & each tool. The tools are made up for the check: small shell scripts that write what pdftotext, PDFInfo, ImageMagick,
// Tesseract & XeLaTeX write, under the names they use, & that leave a link where a plan says to, in the place of what they write, as a
// tool that had been taken over could. Tesseract leaves one where the text of every page will go, as it reads page 2, which from HRConvert2
// v4.5.1 is a folder above the one it is given, so there it stands in for whatever else could. The ImageMagick
// here reads every page of a scan read whole, as 7.1.2-38 does, but where a plan has it draw the first page alone & end with 0, as
// 7.1.2-36 does, or use the memory it is allowed, as either can. The kernel's file functions, pipelineOutputIsUsable(), the work folder's & the page count are the tree's own.
// Part 1 reads scans & a PDF that holds its text by each method, two in one request & two of one name in one session. Part 2 leaves a
// link as each thing a tool writes, with the user's folder on the same filesystem as the temporary location & on another, & holds that
// nothing is followed. Part 3 does the same for LaTeX. Part 4 makes a picture of a PDF's pages with the Image pipeline, & counts a PDF's
// pages as Image, OCR & the PDF pipeline do. Part 5 has ImageMagick end with 1 beside a picture it left, as the Image, Trace & Identify
// pipelines run it. Part 6, from HRConvert2 v4.5.0, holds that a clear part of a picture is put on white where the format holds none, that a
// picture of light is read & written as one, that the reason a picture was refused for is kept for its user, & that Identify asks for the
// first picture of an animation it may not list.
// A tree from before v5.1.7 has none of the functions its pages are counted & read by, so what is not there is not lifted & the rest runs.
//
// It writes only beneath its scratch folder & the second filesystem, & removes nothing there but what the code under test removes.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$ocrFile = $tree.'/Resources/Pipelines/OCR/pipeline.php';
$imageFile = $tree.'/Resources/Pipelines/Image/pipeline.php';
$traceFile = $tree.'/Resources/Pipelines/Trace/pipeline.php';
$identifyFile = $tree.'/Resources/Pipelines/Identify/pipeline.php';
$pdfFile = $tree.'/Resources/Pipelines/PDF/pipeline.php';
$decodersFile = $tree.'/Resources/Pipelines/Shared/imageMagickDecoders.php';
$engineFile = $tree.'/Resources/Engine/engine.php';
$latexFile = $tree.'/Resources/Pipelines/LaTeX/pipeline.php';
$workFolderFile = $tree.'/Resources/Pipelines/Shared/workFolder.php';
$pipelineCoreFile = $tree.'/Resources/Engine/Cores/pipelineCore.php';
foreach (array($ocrFile, $imageFile, $traceFile, $identifyFile, $pdfFile, $decodersFile, $engineFile, $latexFile, $workFolderFile, $pipelineCoreFile) as $neededFile) if (!is_file($neededFile)) testStop($tree.' holds no '.substr($neededFile, strlen($tree) + 1).', so there is nothing here to test.');

// What the kernel & the Engine would have set before any function here ran. Memory protection is on, & every activity is logged, as an
// application ships. No file is scanned for viruses, because no scanner runs here.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$VirusScan = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$Lolol = PHP_EOL.PHP_EOL;
// The flag the kernel sets for writing at a file's end, which OCR used until v5.1.7, so the suite reads an earlier tree too.
$Append = FILE_APPEND;
$CoreLoaded = TRUE;
$SleepTimer = 0;
$RetryCount = 1;
$ConversionWindow = array();
$ConvertTempDir = $ConvertDir = '';
// The day's folder, which holds the session's own & each folder OCR reads a file in. It is not made here, as the sweep may have taken it.
$ConvertLoc = '';
$SesHash = 'a-day';
$SesHash2 = 'a-session';
$PermissionLevels = 0755;
$EnablePerConversionLimits = TRUE;
$TestLog = array();
// What each command was handed to run in a sandbox with: its profile, the folder shown beside its files & its variables.
$SandboxHanded = array();
// The seconds every type of conversion may take, as the stand-in for resolveConversionRuntime() says.
$ScanRuntime = 60;

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'getExtension',
  'pathIsTrustedByRoot', 'findAccountDatabaseEntry', 'identifyRunningAccount', 'folderIsHeldForRoot', 'readFileWithoutFollowing'), array());
liftFunctions($tree.'/Resources/Kernel/kernel.php', functionsHeld($tree.'/Resources/Kernel/kernel.php', array('temporaryPathBeside', 'writeFileWithoutFollowing', 'copyFileWithoutFollowing')), array('rename', 'unlink'));
liftFunctions($engineFile, array('is_dir_empty', 'cleanFolderTree', 'cleanFiles'), array('unlink', 'rmdir'));
// From HRConvert2 v4.5.1 each tool writes in a folder the Engine makes for that run, & what a pipeline makes is placed in the session by the Engine.
// Each is the tree's own. The settings they ask for are the ones a tree has where config.php says nothing, & every format is one the application handles.
$ConvertLoc = makeFolder(scratchPath('days'), 0755);
if (liftToolFolders($tree)) {
  eval('function applicationSetting($name, $default) { return $default; } function extensionIsHandled($extension) { return TRUE; }');
  liftFunctions($engineFile, array('placeSessionFile', 'extensionIsDangerous', 'dangerousFileNames'), array('unlink', 'rename')); }
liftFunctions($pipelineCoreFile, array('pipelineOutputIsUsable', 'discardInterruptedOutput', 'pipelineCommandWasInterrupted', 'pipelineCommandWasStopped',
  'pipelineAttemptIsDue', 'pipelineRetryIsDue', 'runPipelineCommand'), array('unlink', 'exec'));

// Says which of the functions named a file of the tree defines, so a tree from before one was written is read without it.
function definedIn($sourceFile, $functionNames) {
  $source = (string)@file_get_contents($sourceFile);
  return array_values(array_filter($functionNames, function ($functionName) use ($source) { return preg_match('/^function '.preg_quote($functionName, '/').'\(/m', $source) === 1; })); }

// The made up tools. Each reads its plan from OUTPUTS_PLAN, & the file a link points at from OUTPUTS_SECRET, & adds its name to the file
// OUTPUTS_CALLS names, & where it was told to write to the one OUTPUTS_WROTE names. A scan is a file that says SCAN: & how many pages it has, & may say a word for them after another colon. A PDF that
// holds its text says TEXT: & the text. Each page of a scan says its scan's word, if it has one, & PAGE NUMBER & its number.
$toolFolder = makeFolder(scratchPath('tools'), 0755);
writeScratchFile($toolFolder.'/pdftotext', '#!/bin/sh
echo pdftotext >> "$OUTPUTS_CALLS"
in="$2"; out="$3"; echo "$out" >> "$OUTPUTS_WROTE"
if [ "$OUTPUTS_PLAN" = textlink ]; then ln -s "$OUTPUTS_SECRET" "$out"; exit 0; fi
content=$(cat "$in")
case "$content" in
  TEXT:*) printf "%s\n\f" "${content#TEXT:}" > "$out";;
  SCAN:*) count=${content#SCAN:}; count=${count%%:*}; : > "$out"; page=0; while [ "$page" -lt "$count" ]; do printf "\f" >> "$out"; page=$((page + 1)); done;;
esac
', 0755);
writeScratchFile($toolFolder.'/pdfinfo', '#!/bin/sh
echo pdfinfo >> "$OUTPUTS_CALLS"
content=$(cat "$1")
if [ "$OUTPUTS_PLAN" = nocount ]; then echo "Command Line Error: Incorrect password" >&2; exit 1; fi
case "$content" in
  TEXT:*) count=1;;
  SCAN:*) count=${content#SCAN:}; count=${count%%:*};;
  *) echo "Syntax Error: No PDF was found" >&2; exit 1;;
esac
if [ "$OUTPUTS_PLAN" = twocounts ]; then printf "Pages:           1\n"; fi
printf "Producer:        This suite\nPages:           %s\nEncrypted:       no\n" "$count"
', 0755);
// ImageMagick is handed a file whole, or its pages by their numbers, & writes to the last thing it is handed, which may name a format. All it
// is asked is added to the file OUTPUTS_ASKED names.
writeScratchFile($toolFolder.'/magick', '#!/bin/sh
echo magick >> "$OUTPUTS_CALLS"
echo "$*" >> "$OUTPUTS_ASKED"
held=0; pages=; asked=; marker=; out=
while [ "$#" -gt 0 ]; do
  if [ "$#" -eq 1 ]; then out="$1"; shift; continue; fi
  case "$1" in
    -print) marker="$2"; shift 2; continue;;
    -set) shift 3; continue;;
    -background|-alpha|-resize|-rotate|-delete|-colorspace|-depth|-layers|-size) shift 2; continue;;
    +delete) shift; continue;;
    xc:)
      if [ "$OUTPUTS_PLAN" = toolarge ]; then if [ -n "$marker" ]; then printf "%s %s\n" "${marker%% *}" "$held"; fi; echo "magick: width or height exceeds limit" >&2; exit 1; fi
      shift; continue;;
    [Pp][Dd][Ff]:*|GIF:*|XPM:*|PNG:*|EXR:*|HDR:*)
      in="${1#*:}"; number=
      case "$in" in *"["*"]") number="${in##*[}"; number="${number%]}"; in="${in%[*}"; asked=yes;; esac
      content=$(cat "$in"); word=
      case "$content" in
        TEXT:*) count=1;;
        SCAN:*:*) count=${content#SCAN:}; word="${count#*:} "; count=${count%%:*};;
        SCAN:*) count=${content#SCAN:};;
        *) exit 1;;
      esac
      first=0; last=$((count - 1))
      if [ -n "$number" ]; then first="$number"; if [ "$number" -lt "$last" ]; then last="$number"; fi; fi
      if [ "$OUTPUTS_PLAN" = lostpages ]; then last=0; fi
      page="$first"
      while [ "$page" -le "$last" ]; do pages="$pages $page"; held=$((held + 1)); page=$((page + 1)); done
      shift;;
    *) out="$1"; shift;;
  esac
done
case "$out" in [A-Z]*:*) out="${out#*:}";; esac
echo "$out" >> "$OUTPUTS_WROTE"
if [ "$held" -eq 0 ]; then echo "magick: no images for write" >&2; if [ "$OUTPUTS_PLAN" = lostpages ]; then exit 0; fi; exit 1; fi
if [ "$OUTPUTS_PLAN" = used ]; then echo "magick: cache resources exhausted" >&2; exit 1; fi
if [ "$OUTPUTS_PLAN" = says ]; then echo "$OUTPUTS_SAYS" >&2; exit "$OUTPUTS_ENDS"; fi
if [ -n "$marker" ]; then printf "%s %s\n" "${marker%% *}" "$held"; fi
if [ "$OUTPUTS_PLAN" = black ]; then echo BLACK > "$out"; echo "magick: cache resources exhausted" >&2; exit 1; fi
if [ "$OUTPUTS_PLAN" = warned ]; then echo "magick: a word about a tag it does not know" >&2; fi
case "$out" in
  *.jpg)
    base="${out%.jpg}"
    for page in $pages; do
      if [ "$held" -eq 1 ]; then to="$out"; else to="$base-$page.jpg"; fi
      if [ "$OUTPUTS_PLAN" = imagelink ] && { [ "$page" -eq 1 ] || [ "$count" -eq 1 ]; }; then ln -s "$OUTPUTS_SECRET" "$to"
      elif [ "$OUTPUTS_PLAN" = noroom ] && [ "$page" -eq 1 ]; then printf "%sPAGE NUM" "$word" > "$to"; echo "magick: unable to write file" >&2; exit 1
      else printf "%sPAGE NUMBER %d" "$word" $((page + 1)) > "$to"; fi
    done;;
  *) : > "$out"; for page in $pages; do
      if [ "$OUTPUTS_PLAN" = noroom ] && [ "$page" -eq 1 ]; then echo "magick: unable to write file" >&2; exit 1; fi
      printf "%sPAGE NUMBER %d\n" "$word" $((page + 1)) >> "$out"; done;;
esac
exit 0
', 0755);
writeScratchFile($toolFolder.'/tesseract', '#!/bin/sh
echo tesseract >> "$OUTPUTS_CALLS"
image="$1"; out="$2.txt"; echo "$out" >> "$OUTPUTS_WROTE"
second=no; case "$(cat "$image")" in *"PAGE NUMBER 2") second=yes;; esac
case "$OUTPUTS_PLAN" in
  slow) sleep 1.1;;
  muchtext) head -c "$OUTPUTS_BYTES" /dev/zero | tr "\\000" x > "$out"; exit 0;;
  halfread) if [ "$second" = yes ]; then printf "PAGE NUM" > "$out"; echo "Error during processing." >&2; exit 1; fi;;
  pagetextlink) if [ "$second" = yes ]; then ln -s "$OUTPUTS_SECRET" "$out"; exit 0; fi;;
  combinedlink) if [ "$second" = yes ]; then folder="$(dirname "$2")"; case "${folder##*/}" in .tool-*) folder="${folder%/*}";; esac; case "${2##*/}" in *-*) ln -s "$OUTPUTS_SECRET" "${2%-*}.txt";; *) ln -s "$OUTPUTS_SECRET" "$folder/document.txt";; esac; fi;;
  textlink) ln -s "$OUTPUTS_SECRET" "$out"; exit 0;;
esac
cat "$image" > "$out"; printf "\n" >> "$out"
', 0755);
writeScratchFile($toolFolder.'/xelatex', '#!/bin/sh
case "$OUTPUTS_PLAN" in
  pdflink) printf "%s\n" "This is XeTeX." > document.log; ln -s "$OUTPUTS_SECRET" document.pdf;;
  loglink) ln -s "$OUTPUTS_SECRET" document.log; exit 1;;
  emptypdf) printf "%s\n" "This is XeTeX." > document.log; : > document.pdf;;
  *) printf "%s\n" "This is XeTeX." > document.log; printf "%s" "%PDF-1.4 typeset" > document.pdf;;
esac
exit 0
', 0755);
// Nothing here runs Ghostscript, because the made up ImageMagick reads a scan itself, so its path is one nothing is at.
$ToolPaths = array('Tesseract' => $toolFolder.'/tesseract', 'Poppler Utils' => $toolFolder.'/pdftotext', 'PDFInfo' => $toolFolder.'/pdfinfo', 'ImageMagick' => $toolFolder.'/magick',
  'Ghostscript' => $toolFolder.'/gs', 'XeLaTeX' => $toolFolder.'/xelatex');
$callsPath = writeScratchFile($toolFolder.'/calls.txt', '', 0644);
putenv('OUTPUTS_CALLS='.$callsPath);
$wrotePath = writeScratchFile($toolFolder.'/wrote.txt', '', 0644);
putenv('OUTPUTS_WROTE='.$wrotePath);
$askedPath = writeScratchFile($toolFolder.'/asked.txt', '', 0644);
putenv('OUTPUTS_ASKED='.$askedPath);
$SecretText = 'SECRET-OF-ANOTHER-ACCOUNT';
$secretPath = writeScratchFile(makeFolder(scratchPath('elsewhere'), 0755).'/secret.txt', $SecretText."\n! ".$SecretText."\n", 0644);

// What the stand-ins answer. The core's verifyFile() hands each pipeline the file staged in the temporary location & the name its
// output takes in the user's folder. Every tool is installed, every command may run, & runs here, unsandboxed, because the tools are
// made up. LibreOffice is a stand-in that records what it was handed, & writes what it read there into the output.
$LibreOfficeHanded = array();
function notHere($functionName) { testStop($functionName.'() was reached, & this suite answers for it everywhere.'); }
foreach (array('oc', 'lx', 'im', 'tr') as $namespaceName) {
  eval('namespace '.$namespaceName.'; function verifiedToolPath($toolName) { global $ToolPaths; return isset($ToolPaths[$toolName]) ? $ToolPaths[$toolName] : FALSE; }');
  eval('namespace '.$namespaceName.'; function verifiedToolVerdict($toolName) { return array(\'\', \'\'); }');
  eval('namespace '.$namespaceName.'; function sandboxCommand($command, $inputPath, $outputPath, $isNative, $profileName, $extraFolder = \'\', $extraVariables = array()) { global $SandboxHanded; $SandboxHanded[] = array($profileName, $extraFolder, $extraVariables); return array(TRUE, $command); }');
  eval('namespace '.$namespaceName.'; function sandboxWasBuilt() { return TRUE; }');
  eval('namespace '.$namespaceName.'; function resolveConversionRuntime($profileName) { global $ScanRuntime; return array(TRUE, $ScanRuntime); }'); }
eval('namespace oc; function verifyFile($file, $UserFilename, $UserExtension, $clean, $copy, $skip) { global $ConvertTempDir, $ConvertDir; $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION)); $stem = ($UserFilename === \'\' ? pathinfo($file, PATHINFO_FILENAME) : $UserFilename); return array(TRUE, $ConvertTempDir.$file, $ConvertDir.$file, $extension, $ConvertDir.$stem.\'.\'.$UserExtension, $stem.\'.\'.$UserExtension); }');
eval('namespace oc; function runVirusScan($paths, $report) { \notHere(\'runVirusScan\'); }');
// What reads a file is what its name says, unless a check says otherwise.
$ReadAs = '';
foreach (array('oc', 'im') as $namespaceName) eval('namespace '.$namespaceName.'; function imageMagickDecoder($pathname, $extension) { global $ReadAs; return array(TRUE, $ReadAs !== \'\' ? $ReadAs : (strtolower((string)$extension) === \'gif\' ? \'GIF\' : \'PDF\')); }');
// A function lifted out of its folder does not find the policies its pipeline carries, so it is told each is there. What a conversion of an
// image is allowed is what a check says, as whether it is read & how many megabytes.
eval('namespace im; function is_file($path) { return basename((string)$path) === \'policy.xml\' or \is_file($path); }');
$ImageLimit = array(TRUE, 1024);
$LimitAsked = array();
eval('namespace im; function resolveConversionLimit($profileName, $isQuiet = FALSE) { global $ImageLimit, $LimitAsked; $LimitAsked[] = $profileName; return array($ImageLimit[0], 75, $ImageLimit[1]); }');
eval('namespace oc; function verifyDocumentConversionEngine() { return array(TRUE, 0); }');
eval('namespace oc; function convertWithLibreOffice($inputPath, $outputPath, $extension) { global $LibreOfficeHanded; clearstatcache(TRUE, $inputPath); $LibreOfficeHanded[] = array($inputPath, is_link($inputPath)); $read = (string)@file_get_contents($inputPath); return array(file_put_contents($outputPath, \'converted: \'.$read) !== FALSE, \'\'); }');
eval('namespace lx; function removeWorkFolder($workFolder) { return TRUE; }');
// What has the name of a scan's text as OCR begins to write it is kept, so a check that has a link put there can say that it was there.
$AtTheText = array();
if (function_exists('writeFileWithoutFollowing')) eval('namespace oc; function writeFileWithoutFollowing($targetPath, ...$given) { global $AtTheText; clearstatcache(); $AtTheText[] = is_link((string)$targetPath) ? \'a link\' : (file_exists((string)$targetPath) ? \'something\' : \'nothing\'); return \writeFileWithoutFollowing($targetPath, ...$given); }');
liftFunctionsInto('oc', $workFolderFile, definedIn($workFolderFile, array('makeWorkFolder', 'makeSessionWorkFolder', 'removeWorkFolder')), array());
liftFunctionsInto('oc', $decodersFile, definedIn($decodersFile, array('readPdfPageCount')), array());
liftFunctionsInto('oc', $ocrFile, definedIn($ocrFile, array('runOcrTool', 'readScanPages', 'runOcrOffice', 'ocrFiles')), array('unlink', 'rename'));
liftFunctionsInto('im', $decodersFile, definedIn($decodersFile, array('readPdfPageCount')), array());
liftFunctionsInto('im', $imageFile, definedIn($imageFile, array('imageRefusalReason', 'convertImages')), array('unlink'));
liftFunctionsInto('tr', $traceFile, array('traceReduceImage'), array('rename'));
liftFunctionsInto('tr', $workFolderFile, array('makeWorkFolder', 'runInWorkFolder', 'removeWorkFolder'), array('proc_open'));
// Identify is asked what it makes of an answer, so what runs its tools is a stand-in that answers with what a check gives it. It asks no
// ImageMagick without the policy it carries, which a function lifted out of its folder does not find, so it is told the policy is there.
// Where a check gives it more than one, each time it is asked it answers with the next, & what it was asked is kept.
$ToolAnswer = $ToolAnswers = $ToolAsked = array();
eval('namespace id; function is_file($path) { return basename((string)$path) === \'policy.xml\' or \is_file($path); }');
eval('namespace id; function identifyRunTool($toolCommand, ...$given) { global $ToolAnswer, $ToolAnswers, $ToolAsked; $ToolAsked[] = $toolCommand; return count($ToolAnswers) > 0 ? array_shift($ToolAnswers) : $ToolAnswer; }');
// identifyAskImageMagick() names identifyIsFrameLine() to array_filter(), which looks for it outside any namespace.
liftFunctions($identifyFile, array('identifyIsFrameLine'), array());
liftFunctionsInto('id', $identifyFile, array('identifyCleanText', 'identifyAskImageMagick'), array());
liftFunctionsInto('lx', $latexFile, array_merge(array('latexFirstError', 'latexNeedsRerun', 'typesetLaTeX'), definedIn($latexFile, array('stageLaTeXPass'))), array('unlink', 'rename'));
liftFunctionsInto('lx', $workFolderFile, definedIn($workFolderFile, array('makeWorkFolder', 'makeSessionWorkFolder', 'runInWorkFolder')), array('proc_open'));

// Empties the log the test library keeps & hands back what it held.
function takeLog() { global $TestLog; $held = $TestLog; $TestLog = array(); return $held; }
// Says how many errors of a number the log held.
function errorsNumbered($held, $errorNumber) { return count(preg_grep('/^ERROR!!! '.(int)$errorNumber.', /', $held)); }
// The page numbers a text holds, in the order it holds them, & the same with the word each page's scan has.
function pagesIn($text) { preg_match_all('/PAGE NUMBER ([0-9]+)/', (string)$text, $found); return array_map('intval', $found[1]); }
function namedPagesIn($text) { preg_match_all('/([A-Z]+) PAGE NUMBER ([0-9]+)/', (string)$text, $found); return array_map(function ($word, $number) { return $word.' '.$number; }, $found[1], $found[2]); }
function namedPages($word, $count) { return array_map(function ($number) use ($word) { return $word.' '.$number; }, range(1, $count)); }
// How many times each made up tool was run since this was last asked.
function takeCalls() {
  global $callsPath;
  $calls = array_count_values(array_filter(explode("\n", (string)file_get_contents($callsPath))));
  file_put_contents($callsPath, '');
  return $calls; }
// Every path a made up tool was told to write since this was last asked.
function takeWritten() {
  global $wrotePath;
  $written = array_values(array_filter(explode("\n", (string)file_get_contents($wrotePath))));
  file_put_contents($wrotePath, '');
  return $written; }
// The folders & hidden files a folder holds, which a file read in a folder of its own leaves none of.
function leftIn($folderPath) { return array_values(array_filter(array_diff((is_dir($folderPath) ? scandir($folderPath) : array()), array('.', '..')), function ($name) use ($folderPath) { return $name[0] === '.' || is_dir($folderPath.'/'.$name); })); }
// Says whether anything in a folder is a link, or holds the text a link pointed at.
function folderIsClean($folderPath) {
  global $SecretText;
  foreach ((array)scandir($folderPath) as $name) {
    if ($name === '.' or $name === '..') continue;
    if (is_link($folderPath.'/'.$name)) return FALSE;
    if (is_file($folderPath.'/'.$name) && strpos((string)file_get_contents($folderPath.'/'.$name), $SecretText) !== FALSE) return FALSE; }
  return TRUE; }
// Says whether the file a link pointed at is still as it was.
function secretIsUntouched() { global $secretPath, $SecretText; clearstatcache(); return !is_link($secretPath) && file_get_contents($secretPath) === $SecretText."\n! ".$SecretText."\n"; }

// Runs OCR on one staged file, with the user's folder on the scratch filesystem or on the second one, & what is named at the output's name
// before it begins, & hands back the user's output, what the user's folder holds & the log.
function ocrOnce($caseName, $fileName, $fileContents, $outputExtension, $method, $plan, $userOnOther, $atName = 'nothing') {
  global $ConvertTempDir, $ConvertDir, $ConvertLoc, $LibreOfficeHanded, $secretPath;
  $ConvertTempDir = makeFolder(scratchPath('ocr/'.$caseName.'/temp'), 0755).'/';
  $ConvertLoc = makeFolder(scratchPath('ocr/'.$caseName.'/sessions'), 0755);
  $ConvertDir = makeFolder(($userOnOther ? otherPath('ocr/'.$caseName.'/user') : scratchPath('ocr/'.$caseName.'/user')), 0755).'/';
  writeScratchFile($ConvertTempDir.$fileName, $fileContents, 0644);
  putenv('OUTPUTS_PLAN='.$plan);
  putenv('OUTPUTS_SECRET='.$secretPath);
  $LibreOfficeHanded = array();
  takeLog();
  takeCalls();
  $stem = pathinfo($fileName, PATHINFO_FILENAME);
  $outputPath = $ConvertDir.$stem.'.'.$outputExtension;
  if ($atName === 'link to a file' && !symlink($secretPath, $outputPath)) testStop('A link could not be made.');
  if ($atName === 'link to nothing' && !symlink($ConvertDir.'none.txt', $outputPath)) testStop('A link could not be made.');
  list ($succeeded, $failed, $outputNames) = \oc\ocrFiles($fileName, $stem, $outputExtension, $method);
  clearstatcache();
  // What it made is read by the name the pipeline says it has, which is the next free one where the one asked for was taken.
  if (is_array($outputNames) && count($outputNames) === 1) $outputPath = $ConvertDir.basename((string)reset($outputNames));
  $output = (is_file($outputPath) && !is_link($outputPath)) ? (string)file_get_contents($outputPath) : NULL;
  return array($succeeded, $output, rtrim($ConvertDir, '/'), takeLog()); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 1. The pages of a scan, by each method, & a PDF that holds its text. NCR-0040.
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-auto-3', 'scan.pdf', 'SCAN:3', 'txt', 0, 'none', FALSE);
check('1.1 the automatic method reads a scan of three pages page by page, & hands over every page, in order', $succeeded && pagesIn($output) === array(1, 2, 3), var_export(pagesIn($output), TRUE).' '.implode(' | ', array_slice($held, -4)));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-advanced-3', 'scan.pdf', 'SCAN:3', 'txt', 2, 'none', FALSE);
check('1.2 the advanced method hands over every page of a scan of three, in order', $succeeded && pagesIn($output) === array(1, 2, 3), var_export(pagesIn($output), TRUE));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-simple-3', 'scan.pdf', 'SCAN:3', 'txt', 1, 'none', FALSE);
check('1.3 the simple method still reads a scan as the blank pages pdftotext gives, as it always has', $succeeded && is_string($output) && preg_match('/\S/', $output) !== 1 && substr_count($output, "\f") === 3, var_export($output, TRUE));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-advanced-11', 'scan.pdf', 'SCAN:11', 'txt', 2, 'none', FALSE);
check('1.4 the advanced method hands over every page of a scan of eleven in the order of their numbers', $succeeded && pagesIn($output) === range(1, 11), var_export(pagesIn($output), TRUE));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-auto-11', 'scan.pdf', 'SCAN:11', 'txt', 0, 'none', TRUE);
check('1.5 the automatic method does the same, with the user\'s folder on another filesystem', $succeeded && pagesIn($output) === range(1, 11), var_export(pagesIn($output), TRUE));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-simple-text', 'text.pdf', 'TEXT:The words of a document.', 'txt', 1, 'none', FALSE);
check('1.6 the simple method reads a PDF that holds its text as it did', $succeeded && $output === "The words of a document.\n\f", var_export($output, TRUE));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-auto-text', 'text.pdf', 'TEXT:The words of a document.', 'txt', 0, 'none', FALSE);
check('1.7 the automatic method keeps what the simple method read, where it read words', $succeeded && $output === "The words of a document.\n\f" && pagesIn($output) === array(), var_export($output, TRUE));
// Two files in one request, a scan & then a PDF that holds its text. The automatic method tries the simple one first for each.
$ConvertTempDir = makeFolder(scratchPath('ocr/p1-two/temp'), 0755).'/';
$ConvertLoc = makeFolder(scratchPath('ocr/p1-two/sessions'), 0755);
$ConvertDir = makeFolder(scratchPath('ocr/p1-two/user'), 0755).'/';
writeScratchFile($ConvertTempDir.'first.pdf', 'SCAN:2', 0644);
writeScratchFile($ConvertTempDir.'second.pdf', 'TEXT:Words.', 0644);
putenv('OUTPUTS_PLAN=none');
takeLog();
list ($succeeded, $failed, $outputNames) = \oc\ocrFiles(array('first.pdf', 'second.pdf'), '', 'txt', 0);
$held = takeLog();
check('1.8 in a request of two files, the automatic method reads a scan page by page & still reads the next file\'s words simply',
  pagesIn((string)@file_get_contents($ConvertDir.'first.txt')) === array(1, 2) && @file_get_contents($ConvertDir.'second.txt') === "Words.\n\f"
  && count(preg_grep('/Performing OCR using method 1/', $held)) === 2, implode(' | ', array_slice($held, 0, 12)));

// Two scans in one request, by the advanced method, each with a word of its own on every page. HOLD-0008 ground 2.
function ocrTogether($caseName, $files) {
  global $ConvertTempDir, $ConvertDir, $ConvertLoc;
  $ConvertTempDir = makeFolder(scratchPath('ocr/'.$caseName.'/temp'), 0755).'/';
  $ConvertLoc = makeFolder(scratchPath('ocr/'.$caseName.'/sessions'), 0755);
  $ConvertDir = makeFolder(scratchPath('ocr/'.$caseName.'/user'), 0755).'/';
  foreach ($files as $fileName => $fileContents) writeScratchFile($ConvertTempDir.$fileName, $fileContents, 0644);
  putenv('OUTPUTS_PLAN=none');
  takeLog();
  \oc\ocrFiles(array_keys($files), '', 'txt', 2);
  clearstatcache();
  $given = array();
  foreach (array_keys($files) as $fileName) $given[] = namedPagesIn((string)@file_get_contents($ConvertDir.pathinfo($fileName, PATHINFO_FILENAME).'.txt'));
  return $given; }
foreach (array('1.9' => array('as long as each other', 3, 3), '1.10' => array('the shorter first', 2, 5), '1.11' => array('the longer first', 5, 2)) as $number => list ($shape, $firstCount, $secondCount)) {
  $given = ocrTogether('p1-together-'.str_replace('.', '-', $number), array('first.pdf' => 'SCAN:'.$firstCount.':ALPHA', 'second.pdf' => 'SCAN:'.$secondCount.':BRAVO'));
  check($number.' two scans in one request, '.$shape.', each give their own pages, all of them, once, & nothing else', $given === array(namedPages('ALPHA', $firstCount), namedPages('BRAVO', $secondCount)), json_encode($given)); }

// A second scan of a name the session read before, in the same folders. HOLD-0008 ground 3, HOLD-0009 ground 2 & NCR-0051.
foreach (array('1.12' => array('fewer pages', 5, 3), '1.13' => array('more pages', 1, 3)) as $number => list ($shape, $firstCount, $secondCount)) {
  $given = ocrTogether('p1-again-'.str_replace('.', '-', $number), array('scan.pdf' => 'SCAN:'.$firstCount.':ALPHA'));
  writeScratchFile($ConvertTempDir.'scan.pdf', 'SCAN:'.$secondCount.':BRAVO', 0644);
  \oc\ocrFiles('scan.pdf', 'again', 'txt', 2);
  clearstatcache();
  $given[] = namedPagesIn((string)@file_get_contents($ConvertDir.'again.txt'));
  check($number.' a second scan of a name the session read before gives its own pages, with '.$shape.' than the first', $given === array(namedPages('ALPHA', $firstCount), namedPages('BRAVO', $secondCount)), json_encode($given)); }

// What is not every page is not a scan's text. ImageMagick 7.1.2-36 ends with 0 where it drew one page of several. HOLD-0008 & HOLD-0009, ground 1, & NCR-0046.
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-lost', 'scan.pdf', 'SCAN:3', 'txt', 2, 'lostpages', FALSE);
check('1.14 a scan ImageMagick draws one page of, & ends with 0, hands over nothing, & 15005 says so', !$succeeded && $output === NULL && errorsNumbered($held, 15005) === 1, var_export($output, TRUE).' '.implode(' | ', array_slice($held, -4)));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-nocount', 'scan.pdf', 'SCAN:3', 'txt', 2, 'nocount', FALSE);
$calls = takeCalls();
check('1.15 a PDF whose pages cannot be counted is not drawn, & 15018 says so', !$succeeded && $output === NULL && errorsNumbered($held, 15018) === 1 && !isset($calls['magick']), json_encode($calls).' '.implode(' | ', array_slice($held, -4)));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-toolong', 'scan.pdf', 'SCAN:1001', 'txt', 2, 'none', FALSE);
$calls = takeCalls();
check('1.16 a scan of 1001 pages is refused before one is drawn, & 15019 says so', !$succeeded && $output === NULL && errorsNumbered($held, 15019) === 1 && !isset($calls['magick']), json_encode($calls).' '.implode(' | ', array_slice($held, -4)));
foreach (array('noroom' => 'ImageMagick could not write whole', 'halfread' => 'Tesseract could not read whole') as $plan => $what) {
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-'.$plan, 'scan.pdf', 'SCAN:3', 'txt', 2, $plan, FALSE);
  check('1.22 a page '.$what.', which ended with 1, is not taken for the page, & no part of the scan is handed over', !$succeeded && $output === NULL && errorsNumbered($held, 15005) === 1, var_export($output, TRUE).' '.implode(' | ', array_slice($held, -4))); }
// The text of one scan is kept in memory until its last page is read, so the pages together may give 32 MiB & no more. A page's text is
// followed by a line break. Purple_Team NCR-0070 found the limit held by no suite.
$scanGives = array();
foreach (array(16777215, 16777216, 33554434) as $pageBytes) {
  putenv('OUTPUTS_BYTES='.$pageBytes);
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-muchtext-'.$pageBytes, 'scan.pdf', 'SCAN:2', 'txt', 2, 'muchtext', FALSE);
  $scanGives[$pageBytes] = array($succeeded, is_string($output) ? strlen($output) : 0, errorsNumbered($held, 15005), count(preg_grep('/^WARNING!!! The text Tesseract read from page [12] of 2 was refused\. /', $held)));
  unset($output); }
check('1.24 a scan whose pages together give 32 MiB of text is handed over, & one a byte longer, or whose first page alone is, is refused, & 15005 says so',
  $scanGives === array(16777215 => array(TRUE, 33554432, 0, 0), 16777216 => array(FALSE, 0, 1, 1), 33554434 => array(FALSE, 0, 1, 1)), json_encode($scanGives));
$ScanRuntime = 1;
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-slow', 'scan.pdf', 'SCAN:4', 'txt', 2, 'slow', FALSE);
$calls = takeCalls();
$ScanRuntime = 60;
check('1.17 a scan that takes longer than OCR\'s time limit is stopped before its next page, & 15020 says so', !$succeeded && $output === NULL && errorsNumbered($held, 15020) === 1 && isset($calls['tesseract']) && $calls['tesseract'] < 4, json_encode($calls).' '.implode(' | ', array_slice($held, -4)));
$ghostscriptPath = $ToolPaths['Ghostscript'];
unset($ToolPaths['Ghostscript']);
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-nogs', 'scan.pdf', 'SCAN:3', 'txt', 0, 'none', FALSE);
$calls = takeCalls();
check('1.18 a scan is not attempted without Ghostscript, & 15017 says so. NCR-0047', !$succeeded && $output === NULL && errorsNumbered($held, 15017) === 1 && !isset($calls['magick']), json_encode($calls).' '.implode(' | ', array_slice($held, -4)));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-nogs-text', 'text.pdf', 'TEXT:Words.', 'txt', 0, 'none', FALSE);
check('1.19 a PDF that holds its text is still read without Ghostscript', $succeeded && $output === "Words.\n\f", var_export($output, TRUE));
$ToolPaths['Ghostscript'] = $ghostscriptPath;
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-left', 'scan.pdf', 'SCAN:3', 'txt', 2, 'none', FALSE);
check('1.20 a scan leaves its text & nothing else in the user\'s folder, nothing but the staged file in the temporary one & nothing in the day\'s folder', $succeeded && leftIn($userFolder) === array() && array_values(array_diff(scandir($userFolder), array('.', '..'))) === array('scan.txt')
  && array_values(array_diff(scandir(rtrim($ConvertTempDir, '/')), array('.', '..'))) === array('scan.pdf') && leftIn($ConvertLoc.'/a-day') === array(), json_encode(array(scandir($userFolder), scandir(rtrim($ConvertTempDir, '/')), leftIn($ConvertLoc.'/a-day'))));
// Every tool writes in a folder of the file's own, beside the session's folder, whichever way the file is read. From HRConvert2 v4.5.1 each run of one
// has a folder of its own inside that one.
foreach (array('a scan' => array('scan.pdf', 'SCAN:3', 0), 'a PDF that holds its text' => array('text.pdf', 'TEXT:Words.', 1), 'an image' => array('photo.png', 'PAGE NUMBER 1', 0)) as $what => list ($fileName, $contents, $method)) {
  takeWritten();
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p1-where-'.pathinfo($fileName, PATHINFO_FILENAME), $fileName, $contents, 'txt', $method, 'none', FALSE);
  $written = takeWritten();
  $elsewhere = array_values(array_filter($written, function ($path) { global $ConvertLoc; return preg_match('#^'.preg_quote($ConvertLoc, '#').'/a-day/\.ocr-[0-9a-f]{16}/(\.tool-[0-9a-f]{16}/)?[^/]+$#D', $path) !== 1; }));
  check('1.23 each tool that reads '.$what.' writes in the file\'s own folder, beside the session\'s folder, & nowhere else', $succeeded && count($written) > 0 && $elsewhere === array(), json_encode($elsewhere));
  if (function_exists('makeToolFolder')) check('1.23a & each run of one in a folder no other run had', count(array_unique(array_map('dirname', $written))) === count($written) && preg_grep('#/\.tool-#', $written) === $written, json_encode($written)); }
// The most pages each pipeline reads by their numbers is the list-length its policy allows, because ImageMagick reads none by a number past it.
foreach (array('OCR' => $ocrFile, 'Image' => $imageFile) as $pipelineName => $pipelineFile) {
  $limitFound = preg_match('/^  \$pageLimit = ([0-9]+);$/m', (string)file_get_contents($pipelineFile), $pageLimit);
  $policyFound = preg_match('/name="list-length" value="([0-9]+)"/', (string)@file_get_contents(dirname($pipelineFile).'/Policy/policy.xml'), $listLength);
  check('1.21 the most pages the '.$pipelineName.' pipeline reads by their numbers is the list-length its policy allows', $limitFound === 1 && $policyFound === 1 && $pageLimit[1] === $listLength[1], json_encode(array($pageLimit, $listLength))); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 2. A link left as each thing an OCR tool writes, with the user's folder on the same filesystem & on another.
foreach (array(FALSE => 'one filesystem', TRUE => 'two filesystems') as $userOnOther => $where) {
  $mark = $userOnOther ? 'b' : 'a';
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p2-text-'.$mark, 'text.pdf', 'TEXT:Words.', 'txt', 1, 'textlink', (bool)$userOnOther);
  check('2.1'.$mark.' a link pdftotext left as its text is never read or moved, on '.$where, folderIsClean($userFolder) && strpos((string)$output, 'SECRET') === FALSE && secretIsUntouched(), implode(' | ', array_slice($held, -5)));
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p2-page-'.$mark, 'scan.pdf', 'SCAN:3', 'txt', 2, 'pagetextlink', (bool)$userOnOther);
  check('2.2'.$mark.' a link Tesseract left as a page\'s text is refused, & no part of the scan is handed over, on '.$where, !$succeeded && $output === NULL && folderIsClean($userFolder) && errorsNumbered($held, 15005) === 1 && secretIsUntouched(), implode(' | ', array_slice($held, -5)));
  $AtTheText = array();
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p2-combined-'.$mark, 'scan.pdf', 'SCAN:3', 'txt', 2, 'combinedlink', (bool)$userOnOther);
  check('2.3'.$mark.' a link left where the text of every page goes is replaced, never written through, & every page is handed over, on '.$where, $succeeded && pagesIn($output) === array(1, 2, 3) && folderIsClean($userFolder) && secretIsUntouched(), implode(' | ', array_slice($held, -5)));
  if (function_exists('writeFileWithoutFollowing')) check('2.3c the link was there as that text was written, on '.$where, $AtTheText === array('a link'), json_encode($AtTheText));
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p2-image-'.$mark, 'scan.pdf', 'SCAN:3', 'txt', 2, 'imagelink', (bool)$userOnOther);
  check('2.4'.$mark.' a link ImageMagick left as a page is never handed to Tesseract, & no part of the scan is handed over, on '.$where, !$succeeded && $output === NULL && folderIsClean($userFolder) && errorsNumbered($held, 15005) === 1 && secretIsUntouched(), implode(' | ', array_slice($held, -5)));
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p2-final-'.$mark, 'photo.png', 'PAGE NUMBER 1', 'txt', 0, 'textlink', (bool)$userOnOther);
  check('2.5'.$mark.' a link Tesseract left as the text of an image is never moved to the user\'s folder, on '.$where, !$succeeded && $output === NULL && folderIsClean($userFolder) && secretIsUntouched(), implode(' | ', array_slice($held, -5)));
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p2-office-'.$mark, 'photo.png', 'PAGE NUMBER 1', 'docx', 0, 'textlink', (bool)$userOnOther);
  check('2.6'.$mark.' a link Tesseract left as the text of an image is never handed to LibreOffice, on '.$where, count($LibreOfficeHanded) === 0 && folderIsClean($userFolder) && secretIsUntouched(), var_export($LibreOfficeHanded, TRUE)); }
// The core chose the text's name while it was free. Something that took it since is never opened. It is replaced as a name until HRConvert2 v4.5.1, &
// passed over for the next free name from then, as anything placed in a session passes over a name that is taken.
foreach (array(FALSE => 'one filesystem', TRUE => 'two filesystems') as $userOnOther => $where) foreach (array('link to a file', 'link to nothing') as $index => $atName) {
  list ($succeeded, $output, $userFolder, $held) = ocrOnce('p2-taken-'.(int)$userOnOther.'-'.$index, 'scan.pdf', 'SCAN:2', 'txt', 2, 'none', (bool)$userOnOther, $atName);
  check('2.8 a scan\'s text is placed as a plain file where a '.$atName.' has its name, on '.$where, $succeeded && pagesIn($output) === array(1, 2) && !file_exists($userFolder.'/none.txt') && secretIsUntouched(), implode(' | ', array_slice($held, -4)));
  // What a check on an earlier tree changed is put back, so the checks after it still read what they are about.
  if (!secretIsUntouched()) file_put_contents($secretPath, $SecretText."\n! ".$SecretText."\n"); }
list ($succeeded, $output, $userFolder, $held) = ocrOnce('p2-office-plain', 'photo.png', 'PAGE NUMBER 1', 'docx', 0, 'none', TRUE);
check('2.7 the text of an image that is a plain file is still handed to LibreOffice', $succeeded && count($LibreOfficeHanded) === 1 && $LibreOfficeHanded[0][1] === FALSE && strpos((string)$output, 'PAGE NUMBER 1') !== FALSE, var_export($LibreOfficeHanded, TRUE));

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 3. LaTeX. A link left as the PDF, & as the log TeX reads its first error from.
function latexOnce($caseName, $plan, $userOnOther, $atName = 'nothing') {
  global $secretPath;
  $tempFolder = makeFolder(scratchPath('latex/'.$caseName.'/temp'), 0755);
  $userFolder = makeFolder(($userOnOther ? otherPath('latex/'.$caseName.'/user') : scratchPath('latex/'.$caseName.'/user')), 0755);
  $texPath = writeScratchFile($tempFolder.'/paper.tex', "\\documentclass{article}\\begin{document}Words.\\end{document}\n", 0644);
  if ($atName === 'link to a file' && !symlink($secretPath, $userFolder.'/paper.pdf')) testStop('A link could not be made.');
  if ($atName === 'link to nothing' && !symlink($userFolder.'/none.txt', $userFolder.'/paper.pdf')) testStop('A link could not be made.');
  putenv('OUTPUTS_PLAN='.$plan);
  putenv('OUTPUTS_SECRET='.$secretPath);
  takeLog();
  list ($succeeded, $failed, $outputPath) = \lx\typesetLaTeX($texPath, $userFolder.'/paper.pdf', 'pdf');
  clearstatcache();
  return array($succeeded, $userFolder, takeLog()); }
list ($succeeded, $userFolder, $held) = latexOnce('plain', 'none', TRUE);
check('3.1 a typeset PDF that is a plain file is placed in the user\'s folder on another filesystem', $succeeded && is_file($userFolder.'/paper.pdf') && !is_link($userFolder.'/paper.pdf') && file_get_contents($userFolder.'/paper.pdf') === '%PDF-1.4 typeset', implode(' | ', array_slice($held, -4)));
foreach (array(FALSE => 'one filesystem', TRUE => 'two filesystems') as $userOnOther => $where) {
  $mark = $userOnOther ? 'b' : 'a';
  list ($succeeded, $userFolder, $held) = latexOnce('pdflink-'.$mark, 'pdflink', (bool)$userOnOther);
  check('3.2'.$mark.' a link XeLaTeX left as its PDF is never placed in the user\'s folder, on '.$where, !$succeeded && folderIsClean($userFolder) && !file_exists($userFolder.'/paper.pdf') && !is_link($userFolder.'/paper.pdf') && errorsNumbered($held, 45003) === 1 && secretIsUntouched(), implode(' | ', array_slice($held, -4))); }
// The core chose the PDF's name while it was free. Something that took it since is replaced as a name & never opened.
foreach (array(FALSE => 'one filesystem', TRUE => 'two filesystems') as $userOnOther => $where) foreach (array('link to a file', 'link to nothing') as $index => $atName) {
  list ($succeeded, $userFolder, $held) = latexOnce('taken-'.(int)$userOnOther.'-'.$index, 'none', (bool)$userOnOther, $atName);
  check('3.4 a typeset PDF is placed as a plain file where a '.$atName.' has its name, on '.$where, $succeeded && is_file($userFolder.'/paper.pdf') && !is_link($userFolder.'/paper.pdf') && file_get_contents($userFolder.'/paper.pdf') === '%PDF-1.4 typeset'
    && !file_exists($userFolder.'/none.txt') && secretIsUntouched(), implode(' | ', array_slice($held, -4)));
  // What a check on an earlier tree changed is put back, so the checks after it still read what they are about.
  if (!secretIsUntouched()) file_put_contents($secretPath, $SecretText."\n! ".$SecretText."\n"); }
list ($succeeded, $userFolder, $held) = latexOnce('emptypdf', 'emptypdf', FALSE);
check('3.5 a PDF XeLaTeX left empty is not placed, & 45003 says so', !$succeeded && !file_exists($userFolder.'/paper.pdf') && errorsNumbered($held, 45003) === 1, implode(' | ', array_slice($held, -4)));
list ($succeeded, $userFolder, $held) = latexOnce('loglink', 'loglink', FALSE);
check('3.3 a link XeLaTeX left as its log is never read, so nothing it points at reaches the error', !$succeeded && errorsNumbered($held, 45000) === 1 && count(preg_grep('/SECRET/', $held)) === 0, implode(' | ', array_slice($held, -4)));

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 4. A picture of a PDF's pages, by the Image pipeline. HOLD-0008 & HOLD-0009, ground 1, NCR-0046 & NCR-0047.
function pictureOnce($caseName, $fileContents, $outputExtension, $plan, $inputName = 'paper.pdf') {
  global $askedPath;
  $tempFolder = makeFolder(scratchPath('image/'.$caseName.'/temp'), 0755);
  $userFolder = makeFolder(scratchPath('image/'.$caseName.'/user'), 0755);
  $inputPath = writeScratchFile($tempFolder.'/'.$inputName, $fileContents, 0644);
  putenv('OUTPUTS_PLAN='.$plan);
  file_put_contents($askedPath, '');
  takeLog();
  takeCalls();
  list ($succeeded) = \im\convertImages($inputPath, $userFolder.'/paper.'.$outputExtension, $outputExtension, 0, 0, 0);
  clearstatcache();
  return array($succeeded, is_file($userFolder.'/paper.'.$outputExtension) ? (string)file_get_contents($userFolder.'/paper.'.$outputExtension) : NULL, takeLog()); }
foreach (array('gif', 'tif', 'tiff', 'webp', 'ico') as $extension) {
  list ($succeeded, $output, $held) = pictureOnce('every-'.$extension, 'SCAN:3', $extension, 'none');
  check('4.1 a PDF of three pages gives a '.$extension.' of all three, in order', $succeeded && pagesIn($output) === array(1, 2, 3), var_export($output, TRUE).' '.implode(' | ', array_slice($held, -3)));
  list ($succeeded, $output, $held) = pictureOnce('lost-'.$extension, 'SCAN:3', $extension, 'lostpages');
  check('4.2 a '.$extension.' ImageMagick made of one page of three, & ended with 0, is taken away, & 8005 says so', !$succeeded && $output === NULL && errorsNumbered($held, 8005) === 1, var_export($output, TRUE).' '.implode(' | ', array_slice($held, -3))); }
list ($succeeded, $output, $held) = pictureOnce('nocount', 'SCAN:3', 'gif', 'nocount');
$calls = takeCalls();
check('4.3 a PDF whose pages cannot be counted gives no picture of several, & 8004 says so', !$succeeded && $output === NULL && errorsNumbered($held, 8004) === 1 && !isset($calls['magick']), json_encode($calls).' '.implode(' | ', array_slice($held, -3)));
foreach (array(128, 129) as $count) {
  list ($succeeded, $output, $held) = pictureOnce('most-'.$count, 'SCAN:'.$count, 'gif', 'none');
  check('4.4 a PDF of '.$count.' pages gives a gif of '.$count, $succeeded && pagesIn($output) === range(1, $count), count(pagesIn($output)).' '.implode(' | ', array_slice($held, -3))); }
list ($succeeded, $output, $held) = pictureOnce('most-lost', 'SCAN:129', 'gif', 'lostpages');
check('4.5 a PDF of 129 pages an ImageMagick reads one page of gives none, & 8005 says so', !$succeeded && $output === NULL && errorsNumbered($held, 8005) === 1, var_export($output, TRUE).' '.implode(' | ', array_slice($held, -3)));
list ($succeeded, $output, $held) = pictureOnce('first', 'SCAN:129', 'jpg', 'none');
$calls = takeCalls();
check('4.6 a jpg is still made of a PDF\'s first page, however many it has, & its pages are not counted', $succeeded && pagesIn($output) === array(1) && !isset($calls['pdfinfo']), json_encode($calls).' '.var_export($output, TRUE));
list ($succeeded, $output, $held) = pictureOnce('noroom', 'SCAN:3', 'gif', 'noroom');
check('4.8 a gif ImageMagick held every page of & could not write whole, ending with 1, is taken away, & 8005 says so', !$succeeded && $output === NULL && errorsNumbered($held, 8005) === 1, var_export($output, TRUE).' '.implode(' | ', array_slice($held, -3)));
unset($ToolPaths['Ghostscript']);
foreach (array('gif', 'jpg') as $extension) {
  list ($succeeded, $output, $held) = pictureOnce('nogs-'.$extension, 'SCAN:3', $extension, 'none');
  $calls = takeCalls();
  check('4.7 a PDF is not made a '.$extension.' without Ghostscript, & 8006 says so. NCR-0047', !$succeeded && $output === NULL && errorsNumbered($held, 8006) === 1 && !isset($calls['magick']), json_encode($calls).' '.implode(' | ', array_slice($held, -3))); }
$ToolPaths['Ghostscript'] = $ghostscriptPath;
// A page is ink with nothing behind it, so in a gif or a webp each is taken away before the next, or the pages before it show through.
foreach (array('gif', 'webp') as $extension) {
  list ($succeeded, $output, $held) = pictureOnce('apart-'.$extension, 'SCAN:3', $extension, 'none');
  $asked = (string)file_get_contents($askedPath);
  check('4.9 ImageMagick is asked to take each page of a PDF away before the next, in a '.$extension, $succeeded && preg_match('/paper\.pdf\[2\] .*-set dispose Background .*'.strtoupper($extension).':/s', $asked) === 1, $asked);
  // Each is shown at the first one's size otherwise, which cuts a page that is wider or taller.
  check('4.14 & to show them at the size of the largest of them', $succeeded && preg_match('/paper\.pdf\[2\] .*-layers trim-bounds .*'.strtoupper($extension).':/s', $asked) === 1, $asked); }
list ($succeeded, $output, $held) = pictureOnce('animation', 'SCAN:3', 'webp', 'none', 'paper.gif');
$asked = (string)file_get_contents($askedPath);
check('4.10 & an animation handed in is left as it says itself', $succeeded && strpos($asked, 'dispose') === FALSE && strpos($asked, '-layers') === FALSE && strpos($asked, 'GIF:') !== FALSE, $asked);
// An answer of two counts gives none.
list ($succeeded, $output, $held) = pictureOnce('twocounts', 'SCAN:3', 'gif', 'twocounts');
$calls = takeCalls();
check('4.11 a PDF PDFInfo gives two counts for gives no picture of several, & 8004 says so', !$succeeded && $output === NULL && errorsNumbered($held, 8004) === 1 && !isset($calls['magick']), json_encode($calls).' '.var_export($output, TRUE));
list ($succeeded, $output, $userFolder, $held) = ocrOnce('twocounts', 'scan.pdf', 'SCAN:3', 'txt', 2, 'twocounts', FALSE);
$calls = takeCalls();
check('4.12 & nor is it read by OCR, & 15018 says so', !$succeeded && $output === NULL && errorsNumbered($held, 15018) === 1 && !isset($calls['magick']), json_encode($calls).' '.var_export($output, TRUE));
// Every webp but one of an xpm is made under the policy in PolicyWebp, & everything else under the one in Policy. What reads a file decides it.
function policiesHanded() { global $SandboxHanded; $handed = array_values(array_filter($SandboxHanded, function ($one) { return $one[0] === 'imagemagick'; })); $SandboxHanded = array(); return array_map(function ($one) { return array(basename((string)$one[1]), $one[2]); }, $handed); }
foreach (array(array('PDF', 'paper.pdf', 'webp', 'PolicyWebp'), array('GIF', 'paper.gif', 'webp', 'PolicyWebp'), array('PNG', 'paper.png', 'webp', 'PolicyWebp'), array('GIF', 'paper.xpm', 'webp', 'PolicyWebp'), array('XPM', 'paper.xpm', 'webp', 'Policy'),
  array('XPM', 'paper.png', 'webp', 'Policy'), array('XPM', 'paper.xpm', 'gif', 'Policy'), array('PDF', 'paper.pdf', 'gif', 'Policy'), array('PDF', 'paper.pdf', 'tif', 'Policy'), array('GIF', 'paper.gif', 'jpg', 'Policy')) as $index => list ($readAs, $inputName, $extension, $wanted)) {
  $ReadAs = $readAs;
  policiesHanded();
  list ($succeeded, $output, $held) = pictureOnce('policy-'.$index, 'SCAN:2', $extension, 'none', $inputName);
  $handed = policiesHanded();
  check('4.15 a '.$extension.' of '.$inputName.', which '.$readAs.' reads, is made under the policy in '.$wanted, $succeeded && count($handed) === 1 && $handed[0][0] === $wanted && array_keys($handed[0][1]) === array('MAGICK_CONFIGURE_PATH') && basename($handed[0][1]['MAGICK_CONFIGURE_PATH']) === $wanted, json_encode($handed)); }
$ReadAs = '';
// The two say the same, but for the most one request may take, so a rule added to one & not to the other is found here.
$policyLines = array();
foreach (array('Policy', 'PolicyWebp') as $policyName) $policyLines[] = array_values(array_filter(array_map('trim', explode("\n", (string)preg_replace('/<!--.*?-->/s', '', (string)@file_get_contents(dirname($imageFile).'/'.$policyName.'/policy.xml'))))));
$onlyIn = array(array_values(array_diff($policyLines[0], $policyLines[1])), array_values(array_diff($policyLines[1], $policyLines[0])));
check('4.16 the policy in PolicyWebp says what the one in Policy does, but for the most one request may take', count($policyLines[0]) > 30 && count($policyLines[0]) === count($policyLines[1])
  && $onlyIn === array(array('<policy domain="system" name="max-memory-request" value="256MiB"/>'), array('<policy domain="system" name="max-memory-request" value="4MiB"/>')), json_encode($onlyIn));
// A webp is made of no more pages than are read by their numbers. A gif & a tif of more are made as they were.
foreach (array(array(128, 'webp', TRUE), array(129, 'webp', FALSE), array(700, 'webp', FALSE), array(129, 'tif', TRUE), array(700, 'gif', TRUE)) as list ($count, $extension, $isMade)) {
  list ($succeeded, $output, $held) = pictureOnce('limit-'.$count.'-'.$extension, 'SCAN:'.$count, $extension, 'none');
  $calls = takeCalls();
  check('4.17 a PDF of '.$count.' pages '.($isMade ? 'gives a '.$extension.' of them all' : 'is not made a '.$extension.', ImageMagick is not run, & 8008 says so'), $isMade ? ($succeeded && count(pagesIn($output)) === $count && errorsNumbered($held, 8008) === 0)
    : (!$succeeded && $output === NULL && errorsNumbered($held, 8008) === 1 && !isset($calls['magick'])), json_encode($calls).' '.implode(' | ', array_slice($held, -3))); }
// Once it holds the pictures of a webp & before it writes one, ImageMagick is asked whether they take more than half of what an image is
// allowed, each as large as the whole is & 4 bytes to a pixel. The figure is the one the conversion runs under.
function askedOnce($caseName, $inputName, $extension) {
  global $askedPath;
  list ($succeeded) = pictureOnce('question-'.$caseName, 'SCAN:3', $extension, 'none', $inputName);
  return preg_match('/ -size %\[fx:\(n>1&&n\*max\(w,page\.width\)\*max\(h,page\.height\)>([0-9]+)\)\?1000000000:1\]x1 xc: \+delete '.strtoupper($extension).':\S+$/m', (string)file_get_contents($askedPath), $found) === 1 ? array($succeeded, (int)$found[1]) : array($succeeded, NULL); }
foreach (array('paper.pdf', 'paper.gif', 'paper.png') as $inputName) foreach (array(1024 => 134217728, 2048 => 268435456) as $megabytes => $pixels) {
  $ImageLimit = array(TRUE, $megabytes);
  $LimitAsked = array();
  list ($succeeded, $askedFor) = askedOnce('webp-'.$megabytes.'-'.str_replace('.', '-', $inputName), $inputName, 'webp');
  check('4.18 a webp of '.$inputName.' is written only where its pictures come to '.$pixels.' pixels at most, where an image is allowed '.$megabytes.' MB', $succeeded && $askedFor === $pixels && $LimitAsked === array('imagemagick'), var_export($askedFor, TRUE).' '.json_encode($LimitAsked)); }
$ImageLimit = array(TRUE, 1024);
foreach (array('gif', 'tif', 'ico', 'jpg') as $extension) check('4.19 nothing is asked for a '.$extension, askedOnce('other-'.$extension, 'paper.pdf', $extension) === array(TRUE, NULL));
$ImageLimit = array(FALSE, 0);
check('4.20 nor where no figure can be read', askedOnce('unread', 'paper.pdf', 'webp') === array(TRUE, NULL));
$ImageLimit = array(TRUE, 1024);
$EnablePerConversionLimits = FALSE;
check('4.20 nor where conversions are held to none', askedOnce('off', 'paper.pdf', 'webp') === array(TRUE, NULL));
$EnablePerConversionLimits = TRUE;
foreach (array('paper.pdf' => 8005, 'paper.gif' => 8000) as $inputName => $errorNumber) {
  list ($succeeded, $output, $held) = pictureOnce('toolarge-'.$errorNumber, 'SCAN:3', 'webp', 'toolarge', $inputName);
  $calls = takeCalls();
  check('4.21 where they take more, ImageMagick ends there, once, no webp of '.$inputName.' is handed over, & '.$errorNumber.' says so', !$succeeded && $output === NULL && errorsNumbered($held, $errorNumber) === 1 && isset($calls['magick']) && $calls['magick'] === 1, json_encode($calls).' '.implode(' | ', array_slice($held, -3))); }
// -v & -fp say where a pipeline that is installed is missing a policy it carries. Image has two. The check is the application's own, so a
// tree that holds no convertCore.php is not asked.
if (is_file($tree.'/convertCore.php')) {
  eval('namespace pc; function policyAnswerMemory(...$asked) { return array(FALSE, FALSE, \'unchecked\'); }');
  eval('namespace pc; function glob($pattern) { return array(); }');
  eval('namespace pc; function retirePolicyFile(...$asked) { \notHere(\'retirePolicyFile\'); }');
  liftFunctionsInto('pc', $tree.'/convertCore.php', array('verifyImageMagickPolicy'), array());
  foreach (array('' => array(TRUE, 'absent'), 'Image/Policy' => array(FALSE, 'not carried'), 'Image/PolicyWebp' => array(FALSE, 'not carried'), 'OCR/Policy' => array(FALSE, 'not carried'), 'Trace/Policy' => array(FALSE, 'not carried'), 'Identify/Policy' => array(FALSE, 'not carried')) as $missingPolicy => $wanted) {
    $InstLoc = makeFolder(scratchPath('carried-'.str_replace('/', '-', $missingPolicy)), 0755);
    foreach (array('Image/Policy', 'Image/PolicyWebp', 'OCR/Policy', 'Trace/Policy', 'Identify/Policy') as $policyFolder) {
      writeScratchFile(makeFolder($InstLoc.'/Resources/Pipelines/'.dirname($policyFolder), 0755).'/pipeline.php', '<?php', 0644);
      if ($policyFolder !== $missingPolicy) writeScratchFile(makeFolder($InstLoc.'/Resources/Pipelines/'.$policyFolder, 0755).'/policy.xml', '<policymap/>', 0644); }
    check('4.22 the check of the policies says '.$wanted[1].' where '.($missingPolicy === '' ? 'each is there & the host has none of its own' : $missingPolicy.' is missing'), \pc\verifyImageMagickPolicy(FALSE) === $wanted, json_encode(\pc\verifyImageMagickPolicy(FALSE))); } }
$InfoAnswer = '';
eval('namespace pg; function runPageTool(...$asked) { global $InfoAnswer; return array(TRUE, $InfoAnswer); }');
liftFunctionsInto('pg', $pdfFile, array('countPdfPages'), array());
foreach (array('one count' => array("Pages:           3\nEncrypted:       no", 3), 'two counts' => array("Pages:           1\nPages:           3\nEncrypted:       no", 0), 'no count' => array('Syntax Error: No PDF was found', 0)) as $answer => $wanted) {
  $InfoAnswer = $wanted[0];
  check('4.13 a PDF is split into the pages of an answer of '.$answer.', which is '.($wanted[1] === 0 ? 'none' : $wanted[1]), \pg\countPdfPages('/opt/stand-in/pdfinfo', '/tmp/paper.pdf', '/tmp') === $wanted[1]); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 5. ImageMagick ends with 1 where it could not make or write all of a picture, as where it has used the memory an image is allowed, &
// may leave a file that opens. It ends with 0 where all it had to say was a warning.
list ($succeeded, $output, $held) = pictureOnce('black', 'SCAN:1', 'jpg', 'black');
check('5.1 a picture ImageMagick left & ended with 1 is taken away, & 8007 says so', !$succeeded && $output === NULL && errorsNumbered($held, 8007) === 1, var_export($output, TRUE).' '.implode(' | ', array_slice($held, -3)));
list ($succeeded, $output, $held) = pictureOnce('warned', 'SCAN:1', 'jpg', 'warned');
check('5.2 one it warned about & ended with 0 is handed over', $succeeded && pagesIn($output) === array(1), var_export($output, TRUE).' '.implode(' | ', array_slice($held, -3)));
list ($succeeded, $output, $held) = pictureOnce('used-jpg', 'SCAN:1', 'jpg', 'used');
check('5.3 where it left none, 8000 says so', !$succeeded && $output === NULL && errorsNumbered($held, 8000) === 1, var_export($output, TRUE).' '.implode(' | ', array_slice($held, -3)));
list ($succeeded, $output, $held) = pictureOnce('used-gif', 'SCAN:3', 'gif', 'used');
check('5.4 where it stopped before it had every page of a PDF & left none, 8005 says so', !$succeeded && $output === NULL && errorsNumbered($held, 8005) === 1 && count(preg_grep('/held 0 of the 3 pages of the PDF & ended with 1/', $held)) === 1, var_export($output, TRUE).' '.implode(' | ', array_slice($held, -3)));
function reducedOnce($caseName, $plan) {
  $stagedImage = writeScratchFile(makeFolder(scratchPath('trace/'.$caseName), 0755).'/drawing.gif', 'SCAN:1', 0644);
  list ($folderWasMade, $workFolder) = \tr\makeWorkFolder($stagedImage, 'trace');
  if (!$folderWasMade) testStop('A work folder could not be made.');
  putenv('OUTPUTS_PLAN='.$plan);
  takeLog();
  list ($bitmapWasMade, $bitmapPath) = \tr\traceReduceImage($stagedImage, 'PDF', $workFolder);
  $bitmap = ($bitmapPath !== '' && is_file($bitmapPath)) ? (string)file_get_contents($bitmapPath) : NULL;
  \tr\removeWorkFolder($workFolder);
  return array($bitmapWasMade, $bitmap, takeLog()); }
list ($bitmapWasMade, $bitmap, $held) = reducedOnce('whole', 'none');
check('5.5 an image is reduced to a bitmap to trace', $bitmapWasMade === TRUE && pagesIn($bitmap) === array(1), var_export($bitmap, TRUE).' '.implode(' | ', array_slice($held, -3)));
list ($bitmapWasMade, $bitmap, $held) = reducedOnce('black', 'black');
check('5.6 a bitmap ImageMagick left & ended with 1 is not traced, & 46004 says so', $bitmapWasMade === FALSE && $bitmap === NULL && errorsNumbered($held, 46004) === 1, var_export($bitmap, TRUE).' '.implode(' | ', array_slice($held, -3)));
$frames = "GIF|10|20|sRGB|8\nGIF|10|20|sRGB|8\n";
foreach (array(array('5.7 every frame is counted where ImageMagick ended with 0', FALSE, 0, 2, ''), array('5.8 none is where it ended with 1 after some, & the report says it could not read the image', FALSE, 1, NULL, 'ImageMagick could not read this image.'),
  array('5.9 & where it was stopped because it had said enough, the report says the count is a minimum', TRUE, 141, 2, 'The image has more frames than Identify counts, so the frame count is a minimum.')) as list ($label, $wasCut, $status, $wantedFrames, $wantedNote)) {
  $ToolAnswer = array(TRUE, TRUE, $frames, $wasCut, $status);
  list (, $facts, $note) = \id\identifyAskImageMagick($toolFolder.'/magick', $toolFolder.'/magick', $toolFolder);
  check($label, (isset($facts['Frames']) ? $facts['Frames'] : NULL) === $wantedFrames && $note === $wantedNote, json_encode(array($facts, $note))); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 6. How a picture is asked for, & why one is refused, from HRConvert2 v4.5.0. NCR-0061.
// What a clear part of a picture hides is put on white in each format that holds no transparency, & left clear in each that does.
foreach (array('jpg', 'jpeg', 'jpe', 'pnm', 'pbm', 'pgm', 'ppm', 'pcx', 'j2k', 'hdr', 'cin', 'eps') as $extension) {
  list ($succeeded, $output, $held) = pictureOnce('white-'.$extension, 'SCAN:1', $extension, 'none', 'paper.gif');
  $asked = (string)file_get_contents($askedPath);
  check('6.1 a clear part of a picture is put on white in a '.$extension, $succeeded && strpos($asked, ' -background white -alpha remove ') !== FALSE && strpos($asked, '-background none') === FALSE, $asked); }
foreach (array('png', 'gif', 'webp', 'tif', 'ico', 'avif', 'jp2', 'pdf', 'exr', 'tga') as $extension) {
  list ($succeeded, $output, $held) = pictureOnce('clear-'.$extension, 'SCAN:1', $extension, 'none', 'paper.gif');
  $asked = (string)file_get_contents($askedPath);
  check('6.2 & is left clear in a '.$extension, $succeeded && strpos($asked, ' -background none ') !== FALSE && strpos($asked, '-alpha remove') === FALSE, $asked); }
// A picture of light is turned into shades as it is read, before anything else is done to it, & a picture is turned into light for an OpenEXR
// once everything else is.
foreach (array('EXR' => ' -set colorspace RGB -colorspace sRGB -background ', 'HDR' => ' -colorspace sRGB -background ') as $readAs => $wanted) {
  $ReadAs = $readAs;
  list ($succeeded, $output, $held) = pictureOnce('light-'.$readAs, 'SCAN:1', 'png', 'none', 'paper.'.strtolower($readAs));
  $asked = (string)file_get_contents($askedPath);
  check('6.3 what the '.$readAs.' decoder reads is turned from light into shades first', $succeeded && preg_match('/paper\.'.strtolower($readAs).'\[0\]'.preg_quote($wanted, '/').'/', $asked) === 1, $asked); }
$ReadAs = 'PNG';
list ($succeeded, $output, $held) = pictureOnce('shades', 'SCAN:1', 'jpg', 'none', 'paper.png');
$asked = (string)file_get_contents($askedPath);
check('6.4 & a picture of shades is left as it is', $succeeded && strpos($asked, 'colorspace') === FALSE, $asked);
list ($succeeded, $output, $held) = pictureOnce('to-light', 'SCAN:1', 'exr', 'none', 'paper.png');
$asked = (string)file_get_contents($askedPath);
check('6.5 an OpenEXR is written with the light the picture shows', $succeeded && preg_match('/ -colorspace RGB EXR:\S+$/m', $asked) === 1, $asked);
$ReadAs = '';
// Why a picture was refused is kept as $ConversionRefusal, for the core to tell its user, & is said in the log beside the error it has always
// been. What ImageMagick & its encoders say is given here as each was seen to say it, on 7.1.2-38 under the limit an image is allowed.
function refusedOnce($caseName, $said, $endedWith, $extension = 'png', $fileContents = 'SCAN:1') {
  global $ConversionRefusal;
  $ConversionRefusal = array();
  putenv('OUTPUTS_SAYS='.$said);
  putenv('OUTPUTS_ENDS='.$endedWith);
  list ($succeeded, $output, $held) = pictureOnce('refused-'.$caseName, $fileContents, $extension, ($said === '' && $endedWith === 0 ? 'none' : 'says'), 'paper.gif');
  return array($succeeded, $ConversionRefusal, implode(' | ', preg_grep('/^ERROR!!!/', $held))); }
$listLimit = preg_match('/name="list-length" value="([0-9]+)"/', (string)@file_get_contents(dirname($imageFile).'/Policy/policy.xml'), $listFound) === 1 ? (int)$listFound[1] : 0;
list ($succeeded, $refusal, $raised) = refusedOnce('many', 'magick: list length exceeds limit `/in/paper.gif\' @ error/cache.c/OpenPixelCache/3990.', 1);
check('6.6 a picture that holds too many is refused with the most one conversion takes, which is one fewer than its policy lists', !$succeeded && $listLimit > 1 && $refusal === array('Kind' => 'too-many', 'Limit' => $listLimit - 1) && strpos($raised, '8000') !== FALSE && strpos($raised, (string)($listLimit - 1)) !== FALSE, json_encode($refusal).' '.$raised);
foreach (array('ImageMagick\'s own cache' => array('magick: cache resources exhausted `/in/paper.gif\' @ error/cache.c/OpenPixelCache/4217.', 1), 'the avif encoder' => array('magick: Encoder plugin generated an error: Encoding problem: Failed to allocate mbmi_ext_info->frame_base (8.5002)', 1),
  'the jxl encoder' => array('./lib/jxl/image.cc:94: JXL_CHECK: bytes_.get()', 134), 'the question asked of a webp' => array('magick: width or height exceeds limit `1000000000x1\' @ error/xc.c/ReadXCImage/144.', 1), 'the kernel, with KILL,' => array('', 137)) as $who => list ($said, $endedWith)) {
  list ($succeeded, $refusal, $raised) = refusedOnce('large-'.md5($who), $said, $endedWith);
  check('6.7 one that '.$who.' has no memory left for is refused as too large', !$succeeded && $refusal === array('Kind' => 'too-large', 'Limit' => 0) && strpos($raised, 'It takes more memory than an image is allowed.') !== FALSE, json_encode($refusal).' '.$raised); }
foreach (array('a file it cannot read' => array('magick: improper image header `/in/paper.gif\' @ error/gif.c/ReadGIFImage/1002.', 1), 'a picture wider than its policy allows' => array('magick: width or height exceeds limit `/in/paper.gif\' @ error/cache.c/OpenPixelCache/3981.', 1), 'nothing it says' => array('', 1)) as $what => list ($said, $endedWith)) {
  list ($succeeded, $refusal, $raised) = refusedOnce('other-'.md5($what), $said, $endedWith);
  check('6.8 one refused for '.$what.' is given no reason it does not have', !$succeeded && $refusal === array() && strpos($raised, 'It ') === FALSE, json_encode($refusal).' '.$raised); }
list ($succeeded, $refusal, $raised) = refusedOnce('none', '', 0);
check('6.9 & one that was made leaves none', $succeeded && $refusal === array(), json_encode($refusal));
$ConversionRefusal = array();
list ($succeeded, $output, $held) = pictureOnce('too-long', 'SCAN:'.($listLimit + 1), 'webp', 'none');
check('6.10 a PDF of more pages than a webp is made of is refused with the most there may be', !$succeeded && $ConversionRefusal === array('Kind' => 'too-many', 'Limit' => $listLimit), json_encode($ConversionRefusal));
// Identify asks for the first picture alone where it may not list them all, & says that the count it gives is the least it may be.
$frameLimit = preg_match('/name="list-length" value="([0-9]+)"/', (string)@file_get_contents(dirname($identifyFile).'/Policy/policy.xml'), $frameFound) === 1 ? (int)$frameFound[1] : 0;
$tooLong = array(TRUE, TRUE, 'identify: list length exceeds limit `/in/magick\' @ error/cache.c/OpenPixelCache/3990.', FALSE, 1);
$ToolAsked = array();
$ToolAnswers = array($tooLong, array(TRUE, TRUE, "GIF|10|20|sRGB|8\n", FALSE, 0));
$ToolAnswer = array(TRUE, FALSE, '', FALSE, 1);
list (, $facts, $note) = \id\identifyAskImageMagick($toolFolder.'/magick', $toolFolder.'/magick', $toolFolder);
check('6.11 an animation Identify may not list is asked for its first picture alone', count($ToolAsked) === 2 && substr($ToolAsked[1], -5) === "'[0]'" && ($facts['Format'] ?? '') === 'GIF' && ($facts['Width'] ?? 0) === 10, json_encode(array($ToolAsked, $facts)));
check('6.12 & its count is the fewest its policy refuses to list, & is said to be a minimum', $frameLimit > 1 && ($facts['Frames'] ?? NULL) === $frameLimit && $note === 'The image has more frames than Identify counts, so the frame count is a minimum.', json_encode(array($frameLimit, $facts, $note)));
$ToolAsked = array();
$ToolAnswers = array(array(TRUE, TRUE, 'identify: improper image header `/in/magick\'', FALSE, 1));
list (, $facts, $note) = \id\identifyAskImageMagick($toolFolder.'/magick', $toolFolder.'/magick', $toolFolder);
check('6.13 one it cannot read is asked for once, & is said to be one it could not read', count($ToolAsked) === 1 && $facts === array() && $note === 'ImageMagick could not read this image.', json_encode(array($ToolAsked, $facts, $note)));

finish('test_outputs');
