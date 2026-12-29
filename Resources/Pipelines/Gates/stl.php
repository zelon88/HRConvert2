<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProprietary Engine, Copyright on 11/28/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v5.1.6.
// / The STL gate program, which the Gate Core runs on an stl before a pipeline that names it opens the file. It converts nothing.
// / It tells a binary STL from a text one as MeshLab's reader does, & holds each to what that reader then reads. ABOUT_THE_GATE.txt says what it holds a file to.
// / It is version pinned exactly by the table in Resources/Contract/app-engine-config.php, & loaded once per request, when it is first named.
// / See Documentation/ABOUT_THE_GATE.txt for the contract every gate program obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core. The refusal names the application as applicationLabel() would, which is not loaded
// / here: the name config.php gives it, else the name its entry point declares, else Application, as a file opened directly says.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! '.((isset($ApplicationName) && is_string($ApplicationName) && $ApplicationName !== '') ? $ApplicationName : ((isset($DefaultApplicationName) && is_string($DefaultApplicationName) && trim($DefaultApplicationName) !== '') ? trim($DefaultApplicationName) : 'Application')).'-34000, A pipeline component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / What this gate program is. Each is read without executing this file, & the version is matched exactly against the pin in
// / getAcceptedGatePrograms(). It judges stl, by gateStlModel(), & never rewrites a file.
$GateProgramVersion = 'v5.1.6';
$GateProgramFormats = array('stl');
$GateProgramEntryPoint = 'gateStlModel';
$GateProgramRewrites = FALSE;
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The STL gate program's entry point. A function to check an STL before a reader opens it, from v5.1.6.
// / Accepts the staged stl & the path a copy would be written to, which this program never uses, in that order.
// / Returns the verdict & its reason, in that order. The verdict is pass or refuse, or unable where the file could not be read.
// / An STL begins with an 80 byte label & a four byte count of its triangles, so one shorter than 84 bytes is refused, as the reader
// / refuses it. One exactly as long as its triangles take, 50 bytes each, is binary. One that is not, but has a byte above 127 in the
// / thousand after its count, is binary too, & it may be a twentieth of its length longer or shorter than its triangles take, so one
// / further off is refused, as the reader refuses it, & so is one shorter than its triangles take, which the reader would read past.
// / Any other STL is text, which the reader reads after skipping its first line, so its first line must end.
// / The function is longer than most, so its first return value is its sanity check.
function gateStlModel($stagedPath, $copyPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $GateVerdict = 'refuse';
  $GateReason = '';
  $stlHandle = FALSE;
  $fileSize = $triangleCount = $expectedSize = $sizeDifference = 0;
  $headerBytes = $sampleBytes = $readChunk = FALSE;
  $countValues = array();
  $sampleIsBinary = $newlineIsFound = $readFailed = FALSE;
  clearstatcache(TRUE, (string)$stagedPath);
  $fileSize = (int)@filesize((string)$stagedPath);
  $stlHandle = @fopen((string)$stagedPath, 'rb');
  if ($stlHandle === FALSE) {
    $GateVerdict = 'unable';
    $GateReason = 'it could not be read'; }
  else if ($fileSize < 84) $GateReason = 'it is '.$fileSize.' bytes long, shorter than the 84 bytes every STL begins with';
  else {
    $headerBytes = gateReadBytes($stlHandle, 0, 84);
    if ($headerBytes === FALSE) {
      $GateVerdict = 'unable';
      $GateReason = 'it could not be read'; }
    else {
      $countValues = unpack('VTriangles', substr($headerBytes, 80, 4));
      $triangleCount = (int)$countValues['Triangles'];
      $expectedSize = 84 + (50 * $triangleCount);
      if ($fileSize === $expectedSize) $GateVerdict = 'pass';
      // / The reader refuses a file with nothing after its count but the triangles it counts, & one with nothing after it at all.
      else if ($fileSize === 84) $GateReason = 'it ends at its count of '.$triangleCount.' triangles';
      else {
        // / The reader looks for a byte above 127 in the thousand bytes after the count, & reads the file as binary where it finds one.
        $sampleBytes = gateReadBytes($stlHandle, 84, min(1000, $fileSize - 84));
        if ($sampleBytes === FALSE) {
          $GateVerdict = 'unable';
          $GateReason = 'it could not be read'; }
        else {
          $sampleIsBinary = (preg_match('/[\x80-\xFF]/', $sampleBytes) === 1);
          $sizeDifference = abs($fileSize - $expectedSize);
          if ($sampleIsBinary && $sizeDifference > intdiv($fileSize, 20)) $GateReason = 'it is binary, & its '.$fileSize.' bytes are too far from the '.$expectedSize.' its '.$triangleCount.' triangles take';
          else if ($sampleIsBinary && $fileSize < $expectedSize) $GateReason = 'it is binary, & it ends before the '.$triangleCount.' triangles it counts';
          else if ($sampleIsBinary) $GateVerdict = 'pass';
          else {
            // / A text STL's first line is skipped to its newline, so the file is read until one is found.
            @fseek($stlHandle, 0, SEEK_SET);
            while (!$newlineIsFound && !$readFailed && !feof($stlHandle)) {
              $readChunk = @fread($stlHandle, 1048576);
              if (!is_string($readChunk)) $readFailed = TRUE;
              else if (strpos($readChunk, "\n") !== FALSE) $newlineIsFound = TRUE; }
            if ($readFailed) {
              $GateVerdict = 'unable';
              $GateReason = 'it could not be read'; }
            else if (!$newlineIsFound) $GateReason = 'it is text, & its first line never ends';
            else $GateVerdict = 'pass'; } } } } }
  if ($stlHandle !== FALSE) fclose($stlHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stlHandle, $fileSize, $triangleCount, $expectedSize, $sizeDifference, $headerBytes, $sampleBytes, $readChunk, $countValues, $sampleIsBinary, $newlineIsFound, $readFailed, $stagedPath, $copyPath);
  return array($GateVerdict, $GateReason); }
// / -----------------------------------------------------------------------------------
?>
