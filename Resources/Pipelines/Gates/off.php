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
// / The OFF gate program, which the Gate Core runs on an off before a pipeline that names it opens the file. It converts nothing.
// / It passes only the plainest OFF, read as MeshLab's reader reads one, & refuses every other. ABOUT_THE_GATE.txt says what passes.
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
// / getAcceptedGatePrograms(). It judges off, by gateOffModel(), & never rewrites a file.
$GateProgramVersion = 'v5.1.6';
$GateProgramFormats = array('off');
$GateProgramEntryPoint = 'gateOffModel';
$GateProgramRewrites = FALSE;
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The OFF gate program's entry point. A function to check an OFF before a reader opens it, from v5.1.6.
// / Accepts the staged off & the path a copy would be written to, which this program never uses, in that order.
// / Returns the verdict & its reason, in that order. The verdict is pass or refuse, or unable where the file could not be read.
// / Lines are skipped & split as MeshLab's reader skips & splits them.
// / A header of ST, C & N before OFF, in any order & each once at most, as MeshLab's reader reads one & its writer writes one, is
// / followed by three counts, then each vertex on a line of its own, then each face.
// / A face is a line naming 3 or 4 different vertices the file holds. A face's colour & a vertex's are 3 or 4 numbers or none.
// / Any other OFF is refused.
// / The function is longer than most, so its first return value is its sanity check.
function gateOffModel($stagedPath, $copyPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $GateVerdict = 'refuse';
  $GateReason = '';
  $headerMatch = $offCounts = $lineTokens = $faceIndices = array();
  $vertexTokens = $verticesRead = $facesRead = $cornerCount = 0;
  $lineText = '';
  $offHandle = @fopen((string)$stagedPath, 'rb');
  if ($offHandle === FALSE) {
    $GateVerdict = 'unable';
    $GateReason = 'it could not be read'; }
  // / Reading stops once the faces the header counts are read, as MeshLab's does.
  while ($offHandle !== FALSE && $GateReason === '' && ($offCounts === array() or $verticesRead < $offCounts[0] or $facesRead < $offCounts[1]) && ($lineText = fgets($offHandle, 4096)) !== FALSE) {
    if (substr($lineText, -1) !== "\n" && !feof($offHandle)) $GateReason = 'a line is longer than 4 KiB';
    $lineText = rtrim($lineText, "\n");
    // / An empty line & one starting with a hash or a carriage return are skipped. A carriage return is allowed only at a line's end.
    if ($GateReason !== '' or $lineText === '' or $lineText[0] === '#' or $lineText[0] === "\r") continue;
    if (substr($lineText, -1) === "\r") $lineText = substr($lineText, 0, -1);
    $lineTokens = preg_split('/[ \t]+/', $lineText, -1, PREG_SPLIT_NO_EMPTY);
    if (strpos($lineText, "\r") !== FALSE) $GateReason = 'a line holds a carriage return before its end';
    else if ($headerMatch === array()) {
      if (!preg_match('/^((?:ST|C|N)*)OFF$/D', (string)array_shift($lineTokens), $headerMatch) or substr_count($headerMatch[1], 'ST') > 1 or substr_count($headerMatch[1], 'C') > 1 or substr_count($headerMatch[1], 'N') > 1) $GateReason = 'its header is not ST, C & N before OFF, each once at most';
      else $vertexTokens = 3 + (2 * substr_count($headerMatch[1], 'ST')) + (3 * substr_count($headerMatch[1], 'N'));
      // / The counts may be on the header's line or the next.
      if ($lineTokens === array()) continue; }
    if ($GateReason !== '') continue;
    if ($offCounts === array()) {
      if (count($lineTokens) !== 3 or preg_grep('/^\d{1,9}$/', $lineTokens, PREG_GREP_INVERT)) $GateReason = 'its counts are not three whole numbers';
      else $offCounts = array_map('intval', $lineTokens); }
    else if ($verticesRead < $offCounts[0]) {
      if (!in_array(count($lineTokens) - $vertexTokens, (strpos($headerMatch[1], 'C') !== FALSE ? array(0, 3, 4) : array(0)), TRUE)) $GateReason = 'vertex '.$verticesRead.' is not a line of the numbers its header gives';
      $verticesRead++; }
    else {
      $cornerCount = (int)reset($lineTokens);
      $faceIndices = array_slice($lineTokens, 1, $cornerCount);
      if (!in_array((string)reset($lineTokens), array('3', '4'), TRUE) or preg_grep('/^\d{1,9}$/', $faceIndices, PREG_GREP_INVERT) or count(array_unique(array_map('intval', $faceIndices))) !== $cornerCount or max(array_map('intval', $faceIndices)) >= $offCounts[0] or !in_array(count($lineTokens) - $cornerCount - 1, array(0, 3, 4), TRUE)) $GateReason = 'face '.$facesRead.' is not 3 or 4 different vertices the file holds, with a colour of 3 or 4 numbers or none';
      $facesRead++; } }
  if ($offHandle !== FALSE && $GateReason === '' && ($offCounts === array() or $verticesRead < $offCounts[0] or $facesRead < $offCounts[1])) $GateReason = 'it ends before the vertices & faces its header counts';
  if ($offHandle !== FALSE && $GateReason === '') $GateVerdict = 'pass';
  if ($offHandle !== FALSE) fclose($offHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $offHandle, $lineText, $headerMatch, $offCounts, $lineTokens, $faceIndices, $vertexTokens, $verticesRead, $facesRead, $cornerCount, $stagedPath, $copyPath);
  return array($GateVerdict, $GateReason); }
// / -----------------------------------------------------------------------------------
?>
