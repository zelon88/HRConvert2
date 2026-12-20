<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 11/28/2026 by Justin Grimes, www.github.com/zelon88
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
// / v4.4.8.
// / The OBJ gate program, which the Gate Core runs on an obj before a pipeline that names it opens the file. It converts nothing.
// / An OBJ names its material libraries on mtllib lines, & a reader opens each from beside the OBJ & writes what it reads into the
// / model it makes. A plain file name finds nothing there but the OBJ, which is alone in its folder, so it is kept unless it is the
// / OBJ's own. A line naming a path, a drive, a scheme, the folder above or the OBJ itself is left out of a copy the pipeline reads
// / instead, & the gate says how many were.
// / It was the Model pipeline's copyObjForAssimp() & judgeObjText() from v4.3.2 until v4.3.9, & reads an OBJ as Assimp does, & each
// / line's library as Blender reads it too, from v4.4.8.
// / It is version pinned exactly by the table in Resources/Contract/app-engine-config.php, & loaded once per request, when it is first named.
// / See Documentation/ABOUT_THE_GATE.txt for the contract every gate program obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / What this gate program is. Each is read without executing this file, & the version is matched exactly against the pin in
// / getAcceptedGatePrograms(). It judges obj, by gateObjModel(), & may hand a pipeline a copy it rewrote.
$GateProgramVersion = 'v4.4.8';
$GateProgramFormats = array('obj');
$GateProgramEntryPoint = 'gateObjModel';
$GateProgramRewrites = TRUE;
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to say whether the library one mtllib line names may be kept, from v4.4.8.
// / Accepts the name as Assimp reads it, the rest of the line after mtllib as far as its newline, & the OBJ's own file name, in that order.
// / Returns TRUE where every reading of the name is a plain file name & none is the OBJ's own, & FALSE otherwise.
// / The name is read as Assimp reads it, & as Blender reads it, which is to the newline, past a carriage return, a NUL or a form feed,
// / & without the quotes around it. Each reading loses every byte up to 0x20 at either end.
// / A reading must be a plain file name as written, & again without its quotes. It is the OBJ's own name where the two match with no
// / quotes in either, in any case, as written or as a URL would decode it.
function gateObjLibraryIsSafe($assimpName, $lineRest, $objName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LibraryIsSafe = TRUE;
  $readName = $nameForm = $bareName = $ownName = '';
  $readNames = array();
  $ownName = strtolower(trim(str_replace('"', '', (string)$objName), "\x00..\x20"));
  $readNames = array(trim((string)$assimpName, "\x00..\x20"), trim((string)$lineRest, "\x00..\x20"));
  foreach ($readNames as $readName) {
    foreach (array($readName, rawurldecode($readName)) as $nameForm) {
      $bareName = trim(str_replace('"', '', $nameForm), "\x00..\x20");
      if (!gatePlainName($nameForm) or !gatePlainName($bareName)) $LibraryIsSafe = FALSE;
      if ($ownName !== '' && strtolower($bareName) === $ownName) $LibraryIsSafe = FALSE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $readName, $nameForm, $bareName, $ownName, $readNames, $assimpName, $lineRest, $objName);
  return $LibraryIsSafe; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge the material libraries one piece of an OBJ names, from v4.3.2.
// / Accepts a piece of the OBJ that ends with the newline that ends a line or at the end of the file, whether the piece is wanted
// / without the unsafe ones, & the OBJ's own file name, in that order. The last is from v4.4.8.
// / Returns whether the piece was judged, how many libraries it names that may not be kept, the piece as Assimp reads it with those
// / lines left out, which is empty unless it was wanted, & why it was not judged, in that order.
// / The piece is read as Assimp reads it. A backslash before the end of a line joins the next line on, from the end of the line to
// / the next newline, & a carriage return, a NUL & a form feed each end a line as a newline does. So the joins are made first, & any
// / of the four begins a line. Assimp reads the byte just after a join as it is, so a backslash there before the end of a line is
// / one no program writes. So is a backslash before the end of a line with no newline after it, which only the end of the OBJ can
// / hold, & a backslash that ends the OBJ. Each is refused, & a join is made only where a newline follows it.
// / An mtllib line is found in any case, after white space & a byte order mark, where Assimp needs it in lower case at the start of its
// / line, so a line Assimp would not have read may be left out, & none it would have read is kept. White space is every byte up to
// / 0x20 that ends no line, from v4.4.8, before mtllib & after it, where it was a space or a tab, because Blender reads any of them as
// / one. Its name is the rest of the line, & gateObjLibraryIsSafe() judges it as each reader reads it.
// / The piece Assimp is given has its joins made & every line ended with a newline, so Assimp reads its lines exactly as they were judged.
// / Each mtllib line found is held with its place, at less than 1 KiB, so the lines are counted before any is held, & a piece naming
// / more than gateReadBudget() has room to hold is refused. A piece is cut only at a newline, so one piece can hold many lines.
// / It was the Model pipeline's judgeObjText() until v4.3.9.
function gateObjJudgeText($objText, $copyIsWanted, $objName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TextIsJudged = FALSE;
  $UnsafeCount = 0;
  $CopyText = $JudgeProblem = '';
  $libraryName = $lineRest = '';
  $lineMatches = $lineMatch = array();
  $keptFrom = $lineStart = $libraryCount = $tailStart = 0;
  $joinIsUsed = $joinIsOpen = FALSE;
  // / The lookahead holds the rest of the line as Blender reads it, & the group after it the name as Assimp reads it.
  $libraryPattern = '/(?:^|[\r\n\x00\x0c])(?:\xEF\xBB\xBF)?[\x01-\x09\x0b\x0e-\x20]*mtllib(?=([^\n]*))(?:[\x01-\x09\x0b\x0e-\x20]([^\r\n\x00\x0c]*))?(?=[\r\n\x00\x0c]|$)/i';
  $objText = (string)$objText;
  // / Only the last line of the OBJ can be without a newline, so only it can hold a join that no newline ends.
  $tailStart = (strrpos($objText, "\n") === FALSE ? 0 : strrpos($objText, "\n") + 1);
  $joinIsOpen = (preg_match('/\\\\(?:[\r\x00\x0c]|\z)/', substr($objText, $tailStart)) === 1);
  $joinIsUsed = (preg_match('/\\\\[\r\n\x00\x0c]/', $objText) === 1);
  // / A backslash just after a join, & the byte after it, are kept, so one before the end of a line is found below & refused.
  if ($joinIsUsed && !$joinIsOpen) redeclare($objText, preg_replace('/\\\\(?:\n|[\r\x00\x0c][^\n]*+\n)(\\\\[\r\n\x00\x0c])?/', '$1', $objText));
  // / Each library line found is held with its place, at less than 1 KiB, so the lines are counted before any is held.
  if (is_string($objText)) $libraryCount = (int)preg_match_all($libraryPattern, $objText);
  if (!is_string($objText)) $JudgeProblem = 'it could not be read as text';
  else if ($joinIsOpen or ($joinIsUsed && preg_match('/\\\\[\r\n\x00\x0c]/', $objText) === 1)) $JudgeProblem = 'a backslash in it joins its lines in a way no program writes';
  else if ($libraryCount * 1024 > gateReadBudget()) $JudgeProblem = 'it names more material libraries than this request has room to judge';
  else if (preg_match_all($libraryPattern, $objText, $lineMatches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) === FALSE) $JudgeProblem = 'it could not be read as text';
  else {
    $TextIsJudged = TRUE;
    foreach ($lineMatches as $lineMatch) {
      $lineRest = (isset($lineMatch[1][0]) ? (string)$lineMatch[1][0] : '');
      $libraryName = (isset($lineMatch[2][0]) ? (string)$lineMatch[2][0] : '');
      if (gateObjLibraryIsSafe($libraryName, $lineRest, $objName)) continue;
      $UnsafeCount++;
      // / The line is left out & the end of the line before it is kept, so the lines either side of it stay apart.
      $lineStart = $lineMatch[0][1] + (strpos("\r\n\x00\x0c", substr((string)$lineMatch[0][0], 0, 1)) !== FALSE ? 1 : 0);
      // / The copy is added to where it is, so it is never copied whole for each line left out.
      if ($copyIsWanted) $CopyText .= substr($objText, $keptFrom, $lineStart - $keptFrom);
      $keptFrom = $lineMatch[0][1] + strlen((string)$lineMatch[0][0]); }
    if ($copyIsWanted) {
      $CopyText .= substr($objText, $keptFrom);
      $CopyText = strtr($CopyText, "\r\x00\x0c", "\n\n\n"); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryName, $lineRest, $lineMatches, $lineMatch, $keptFrom, $lineStart, $libraryCount, $tailStart, $joinIsUsed, $joinIsOpen, $libraryPattern, $objText, $copyIsWanted, $objName);
  return array($TextIsJudged, $UnsafeCount, $CopyText, $JudgeProblem); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The OBJ gate program's entry point. A function to judge an OBJ's material libraries, & leave out of a copy any it may not read.
// / Accepts the staged OBJ & the path the copy is to be written to, in that order.
// / Returns the verdict & its reason, in that order. The verdict is pass where every library may be kept, rewrite where the copy was
// / written without the lines of those that may not, refuse where the OBJ could not be judged, & unable where it could not be read or
// / the copy could not be written.
// / A library is judged against the staged OBJ's own name, which a pipeline reads it by, & which the copy keeps, from v4.4.8.
// / The OBJ is read a megabyte at a time & cut after the last newline that ends a line, so every line is judged whole, as Assimp
// / joins it, & one longer than 8 MiB is refused. A backslash just before a newline, or just before a carriage return, a NUL or a
// / form feed with the newline later on its line, joins the next line on, so the newline that ends a line joined so ends no line.
// / The lines read are looked at from the last back until one is found that no join carries on, & a joined line is looked at once.
// / The first pass only reads. An OBJ with nothing to leave out is passed as it is, & only one with a line to leave out is read a
// / second time & written, as gateObjJudgeText() reads it. The copy is made only where nothing is, so nothing is ever written through
// / a name something else holds, & a copy that was begun & not finished is taken away.
// / It was the Model pipeline's copyObjForAssimp() until v4.3.9.
// / The function is longer than most, so its first return value is its sanity check.
function gateObjModel($stagedPath, $copyPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $GateVerdict = 'unable';
  $GateReason = '';
  $sourceHandle = $copyHandle = FALSE;
  $pendingText = $copyText = $judgeProblem = $refusalReason = '';
  $passNumber = $cutAt = $unsafeCount = $pendingLength = $linesLeftOut = $joinedTo = $lineBegins = 0;
  $lineEnd = $lastLineEnd = FALSE;
  $copyIsWanted = $sourceIsRead = $textIsJudged = $readFailed = $writeFailed = $passIsDone = $copyIsBegun = $lineIsJoined = FALSE;
  for ($passNumber = 1; $passNumber <= 2 && $refusalReason === '' && !$readFailed && !$writeFailed && !$passIsDone; $passNumber++) {
    $copyIsWanted = ($passNumber === 2);
    $linesLeftOut = $joinedTo = 0;
    $sourceIsRead = FALSE;
    $sourceHandle = @fopen((string)$stagedPath, 'rb');
    if ($sourceHandle === FALSE) $readFailed = TRUE;
    // / The copy is made only where nothing is, so nothing is ever written through a name something else holds.
    else if ($copyIsWanted) {
      $copyHandle = ((string)$copyPath === '' ? FALSE : @fopen((string)$copyPath, 'xb'));
      if ($copyHandle === FALSE) $writeFailed = TRUE;
      else $copyIsBegun = TRUE; }
    while (!$readFailed && !$writeFailed && $refusalReason === '' && !$sourceIsRead) {
      // / Each read joins what was left of the last, & the whole lines in it are judged. A read that adds nothing before the end is a failure.
      $pendingLength = strlen($pendingText);
      $pendingText .= (string)fread($sourceHandle, 1048576);
      $sourceIsRead = feof($sourceHandle);
      if (!$sourceIsRead && strlen($pendingText) === $pendingLength) $readFailed = TRUE;
      if ($readFailed) break;
      // / Where every byte is read the piece is cut after the last. Otherwise each line not looked at before is looked at from the last
      // / back, until one is found that no join carries on. The joined lines after it are not looked at again.
      $cutAt = ($sourceIsRead ? strlen($pendingText) : 0);
      $lastLineEnd = $lineEnd = ($sourceIsRead ? FALSE : strrpos($pendingText, "\n"));
      while ($lineEnd !== FALSE && $lineEnd >= $joinedTo && $cutAt === 0) {
        $lineBegins = ($lineEnd === 0 ? FALSE : strrpos($pendingText, "\n", $lineEnd - strlen($pendingText) - 1));
        $lineBegins = ($lineBegins === FALSE ? 0 : $lineBegins + 1);
        $lineIsJoined = ($lineEnd > $lineBegins && ($pendingText[$lineEnd - 1] === '\\' or preg_match('/\\\\[\r\x00\x0c]/', substr($pendingText, $lineBegins, $lineEnd - $lineBegins)) === 1));
        if (!$lineIsJoined) $cutAt = $lineEnd + 1;
        else $lineEnd = ($lineBegins === 0 ? FALSE : $lineBegins - 1); }
      $joinedTo = ($lastLineEnd === FALSE ? 0 : $lastLineEnd + 1 - $cutAt);
      if ($cutAt === 0 && strlen($pendingText) > 8388608) $refusalReason = 'a line in it is longer than 8 MiB';
      else if ($cutAt > 0) {
        list ($textIsJudged, $unsafeCount, $copyText, $judgeProblem) = gateObjJudgeText(substr($pendingText, 0, $cutAt), $copyIsWanted, basename((string)$stagedPath));
        if (!$textIsJudged) $refusalReason = $judgeProblem;
        else {
          $linesLeftOut = $linesLeftOut + $unsafeCount;
          if ($copyIsWanted && @fwrite($copyHandle, $copyText) !== strlen($copyText)) $writeFailed = TRUE; }
        redeclare($copyText, '');
        redeclare($pendingText, (string)substr($pendingText, $cutAt)); } }
    if (is_resource($sourceHandle)) fclose($sourceHandle);
    if (is_resource($copyHandle)) fclose($copyHandle);
    redeclare($pendingText, '');
    // / An OBJ with nothing to leave out is passed as it is, & one with a line to leave out is read again & written.
    if ($passNumber === 1 && !$readFailed && $refusalReason === '' && $linesLeftOut === 0) {
      $GateVerdict = 'pass';
      $passIsDone = TRUE; }
    else if ($passNumber === 2 && !$readFailed && !$writeFailed && $refusalReason === '') {
      $GateVerdict = 'rewrite';
      $GateReason = 'names '.$linesLeftOut.' material librar'.($linesLeftOut === 1 ? 'y' : 'ies').' it may not read, & the copy leaves '.($linesLeftOut === 1 ? 'that line' : 'those lines').' out';
      $passIsDone = TRUE; } }
  if ($refusalReason !== '') {
    $GateVerdict = 'refuse';
    $GateReason = $refusalReason; }
  else if ($readFailed) $GateReason = 'it could not be read';
  else if ($writeFailed) $GateReason = 'the copy without the lines naming a material library it may not read could not be written';
  // / A copy that was begun & not finished is never read. Only a copy this program began is taken away, so a file it found at the
  // / copy's path, which it refused to write through, is left as it was.
  if ($GateVerdict !== 'rewrite' && $copyIsBegun && is_file((string)$copyPath) && !is_link((string)$copyPath)) @unlink((string)$copyPath);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sourceHandle, $copyHandle, $pendingText, $copyText, $judgeProblem, $refusalReason, $passNumber, $cutAt, $unsafeCount, $pendingLength, $linesLeftOut, $joinedTo, $lineBegins, $lineEnd, $lastLineEnd, $copyIsWanted, $sourceIsRead, $textIsJudged, $readFailed, $writeFailed, $passIsDone, $copyIsBegun, $lineIsJoined, $stagedPath, $copyPath);
  return array($GateVerdict, $GateReason); }
// / -----------------------------------------------------------------------------------
?>
