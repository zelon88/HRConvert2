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
// / The PLY gate program, which the Gate Core runs on a ply before a pipeline that names it opens the file. It converts nothing.
// / It reads a PLY's header & body as MeshLab's reader reads them, & passes only one whose every value is where its header puts it,
// / & whose every vertex index names a vertex read before it. ABOUT_THE_GATE.txt says what it holds a file to.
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
// / getAcceptedGatePrograms(). It judges ply, by gatePlyModel(), & never rewrites a file.
$GateProgramVersion = 'v5.1.6';
$GateProgramFormats = array('ply');
$GateProgramEntryPoint = 'gatePlyModel';
$GateProgramRewrites = FALSE;
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to read a PLY's header as MeshLab's reader reads it, from v5.1.6.
// / Accepts the PLY's open handle, at the start of the file. Leaves the handle at the first byte of the body.
// / Returns whether the header was read whole, what is wrong with it, the body's format, the elements, & the grid's columns & rows
// / its comments give, which are -1 where none is given, in that order.
// / MeshLab reads each header line as up to 509 bytes & its newline, & splits it at spaces, tabs & carriage returns.
// / The first line is ply. Only comments come between it & the format line. Every later line is a comment, an obj_info line, an
// / element with a name & a count, a property of the element before it, or end_header, which ends the header.
// / A blank line, a NUL byte, an element named twice, a property named twice in one element & a header longer than 1 MiB are refused.
// / The function is longer than most, so its first return value is its sanity check.
function gatePlyReadHeader($plyHandle) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeaderIsRead = FALSE;
  $HeaderProblem = $BodyFormat = '';
  $PlyElements = array();
  $GridSize = array(-1, -1);
  $lineText = $lineEnding = $keyword = $commentText = '';
  $lineTokens = $gridMatch = $newProperty = $elementNames = $propertyNames = array();
  $lineNumber = 0;
  $typeNames = array('char', 'int8', 'uchar', 'uint8', 'short', 'int16', 'ushort', 'uint16', 'int', 'int32', 'uint', 'uint32', 'float', 'float32', 'double', 'float64');
  while ($HeaderProblem === '' && !$HeaderIsRead) {
    list ($lineText, $lineEnding) = gateNextLine($plyHandle, 509);
    $lineNumber++;
    if ($lineEnding === 'long') $HeaderProblem = 'line '.$lineNumber.' of its header is longer than the 509 bytes MeshLab reads of a line';
    else if ($lineEnding !== 'newline') $HeaderProblem = 'its header ends before its end_header line';
    else if (strpos($lineText, "\0") !== FALSE) $HeaderProblem = 'line '.$lineNumber.' of its header holds a NUL byte';
    else if ((int)@ftell($plyHandle) > 1048576) $HeaderProblem = 'its header is longer than 1 MiB';
    if ($HeaderProblem !== '') continue;
    $lineTokens = preg_split('/[ \t\r]+/', $lineText, -1, PREG_SPLIT_NO_EMPTY);
    $keyword = (isset($lineTokens[0]) ? $lineTokens[0] : '');
    if ($lineNumber === 1) {
      if (rtrim($lineText, " \t\r") !== 'ply') $HeaderProblem = 'its first line is not ply'; }
    // / A comment is kept from the byte after the one that follows its keyword, as MeshLab keeps it, & a grid's size is read from one.
    else if ($keyword === 'comment' or ($keyword === 'obj_info' && $BodyFormat !== '')) {
      $commentText = (string)substr($lineText, strspn($lineText, " \t\r") + strlen($keyword) + 1);
      if (strncmp($commentText, 'num_cols', 8) === 0 or strncmp($commentText, 'num_rows', 8) === 0) {
        if (!preg_match('/^num_(cols|rows)[ \t]+(\d{1,9})[ \t\r]*$/D', $commentText, $gridMatch)) $HeaderProblem = 'line '.$lineNumber.' of its header gives its grid\'s size as something other than a whole number';
        else $GridSize[($gridMatch[1] === 'cols' ? 0 : 1)] = (int)$gridMatch[2]; } }
    else if ($BodyFormat === '') {
      if ($keyword !== 'format' or count($lineTokens) < 3 or !in_array($lineTokens[1], array('ascii', 'binary_little_endian', 'binary_big_endian'), TRUE)) $HeaderProblem = 'its format line, which only comments may come before, is missing or names a format MeshLab does not read';
      else $BodyFormat = $lineTokens[1]; }
    else if ($keyword === 'end_header') $HeaderIsRead = TRUE;
    else if ($keyword === 'element') {
      if (count($lineTokens) < 3 or !preg_match('/^\+?\d{1,10}$/D', $lineTokens[2]) or (int)$lineTokens[2] > 2147483647) $HeaderProblem = 'line '.$lineNumber.' of its header is an element without a name & a count MeshLab reads';
      else if (isset($elementNames[$lineTokens[1]])) $HeaderProblem = 'its header names one element twice';
      else {
        $elementNames[$lineTokens[1]] = TRUE;
        $propertyNames = array();
        $PlyElements[] = array('Name' => $lineTokens[1], 'Count' => (int)$lineTokens[2], 'Properties' => array()); } }
    else if ($keyword === 'property') {
      $newProperty = array();
      if ($PlyElements === array()) $HeaderProblem = 'line '.$lineNumber.' of its header is a property before any element';
      else if (isset($lineTokens[1]) && $lineTokens[1] === 'list') {
        if (count($lineTokens) < 5 or !in_array($lineTokens[2], $typeNames, TRUE) or !in_array($lineTokens[3], $typeNames, TRUE)) $HeaderProblem = 'line '.$lineNumber.' of its header is a list without two types MeshLab knows & a name';
        else $newProperty = array('Name' => $lineTokens[4], 'IsList' => TRUE, 'Type' => $lineTokens[3], 'CountType' => $lineTokens[2]); }
      else if (count($lineTokens) < 3 or !in_array($lineTokens[1], $typeNames, TRUE)) $HeaderProblem = 'line '.$lineNumber.' of its header is a property without a type MeshLab knows & a name';
      else $newProperty = array('Name' => $lineTokens[2], 'IsList' => FALSE, 'Type' => $lineTokens[1], 'CountType' => '');
      if ($newProperty !== array() && isset($propertyNames[$newProperty['Name']])) $HeaderProblem = 'its header names one property twice in one element';
      else if ($newProperty !== array()) {
        $propertyNames[$newProperty['Name']] = TRUE;
        $PlyElements[count($PlyElements) - 1]['Properties'][] = $newProperty; } }
    else $HeaderProblem = 'line '.$lineNumber.' of its header is not a comment, an element, a property or the header\'s end'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $lineText, $lineEnding, $keyword, $commentText, $lineTokens, $gridMatch, $newProperty, $elementNames, $propertyNames, $lineNumber, $typeNames, $plyHandle);
  return array($HeaderIsRead, $HeaderProblem, $BodyFormat, $PlyElements, $GridSize); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to plan how a PLY's body is walked, & refuse elements MeshLab's reader would read wrongly, from v5.1.6.
// / Accepts the elements gatePlyReadHeader() read, the body's format & the grid's size, in that order.
// / Returns whether the plan was made, what is wrong where it was not, & a plan for each element, in that order.
// / MeshLab reads vertex indices from a face's one vertex_indices or vertex_index list, in the pairs of value & count types its
// / importer names, & from an edge's vertex1 & vertex2, each an int or a uint. It reads a tristrips element's int vertex_indices,
// / counted by an int, only where the file has no face element, & a range_grid element's int vertex_indices, counted by a uchar,
// / only where it has neither, & it reads both elements in every file, so each is refused where it would not be read as one.
// / A grid's columns times its rows, from its comments, must be the number of cells it holds.
// / In a binary body MeshLab reads the count of an int list of indices it reads in the type the header gives the count, & the count
// / of every other list as one byte, so any other list counted by a wider type is refused. A list stored in place holds 255 values.
// / Each value's plan holds its size, the code unpack() reads it by, the first index its type cannot hold, & its least & most value.
// / The function is longer than most, so its first return value is its sanity check.
function gatePlyPlanElements($plyElements, $bodyFormat, $gridSize) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PlanIsMade = FALSE;
  $PlanProblem = '';
  $ElementPlans = array();
  $plyElement = $plyProperty = $elementPlan = $typeEntry = $countEntry = $judgedNames = $elementNames = array();
  $elementNumber = $judgedCount = 0;
  $elementRole = $valueType = $countType = $typeForm = '';
  $countIsDeclared = FALSE;
  $isBigEndian = ($bodyFormat === 'binary_big_endian');
  // / Each type's size, its little & big endian codes for unpack(), the first index it cannot hold, its least & most value, & whether it is whole.
  $typeTable = array(
    'char' => array(1, 'C', 'C', 128, -128, 127, TRUE), 'uchar' => array(1, 'C', 'C', 256, 0, 255, TRUE),
    'short' => array(2, 'v', 'n', 32768, -32768, 32767, TRUE), 'ushort' => array(2, 'v', 'n', 65536, 0, 65535, TRUE),
    'int' => array(4, 'V', 'N', 2147483648, -2147483648, 2147483647, TRUE), 'uint' => array(4, 'V', 'N', 2147483648, 0, 4294967295, TRUE),
    'float' => array(4, '', '', 0, 0, 0, FALSE), 'double' => array(8, '', '', 0, 0, 0, FALSE));
  $typeAliases = array('int8' => 'char', 'uint8' => 'uchar', 'int16' => 'short', 'uint16' => 'ushort', 'int32' => 'int', 'uint32' => 'uint', 'float32' => 'float', 'float64' => 'double');
  // / The value & count types MeshLab's importer reads vertex indices by, for each element & property it reads them from.
  $indexForms = array(
    'face vertex_indices' => array('int uchar', 'int char', 'int int', 'uint uchar', 'uint char', 'uint int', 'uint ushort', 'short char', 'short uchar', 'short int'),
    'face vertex_index' => array('int uchar', 'int char', 'int int'), 'edge vertex1' => array('int', 'uint'), 'edge vertex2' => array('int', 'uint'),
    'tristrips vertex_indices' => array('int int'), 'range_grid vertex_indices' => array('int uchar'));
  foreach ((array)$plyElements as $plyElement) $elementNames[$plyElement['Name']] = TRUE;
  foreach ((array)$plyElements as $plyElement) {
    if ($PlanProblem !== '') break;
    $elementNumber++;
    $judgedCount = 0;
    $elementRole = (in_array($plyElement['Name'], array('vertex', 'face', 'edge', 'tristrips', 'range_grid'), TRUE) ? $plyElement['Name'] : '');
    $judgedNames = array('face' => array('vertex_indices', 'vertex_index'), 'edge' => array('vertex1', 'vertex2'), 'tristrips' => array('vertex_indices'), 'range_grid' => array('vertex_indices'));
    $judgedNames = (isset($judgedNames[$elementRole]) ? $judgedNames[$elementRole] : array());
    $elementPlan = array('Number' => $elementNumber, 'Count' => (int)$plyElement['Count'], 'Role' => $elementRole, 'FixedSize' => 0, 'FloatsOnly' => TRUE, 'IsJudged' => FALSE, 'Properties' => array());
    foreach ($plyElement['Properties'] as $plyProperty) {
      $valueType = (isset($typeAliases[$plyProperty['Type']]) ? $typeAliases[$plyProperty['Type']] : $plyProperty['Type']);
      $countType = (isset($typeAliases[$plyProperty['CountType']]) ? $typeAliases[$plyProperty['CountType']] : $plyProperty['CountType']);
      $typeForm = trim($valueType.' '.$countType);
      $typeEntry = $typeTable[$valueType];
      $plyProperty['IsJudged'] = in_array($plyProperty['Name'], $judgedNames, TRUE);
      if ($plyProperty['IsJudged']) $judgedCount++;
      // / Only an int list of the indices MeshLab reads has its count read in the type the header gives it.
      $countIsDeclared = ($plyProperty['IsJudged'] && $plyProperty['IsList'] && $valueType === 'int');
      $countEntry = ($plyProperty['IsList'] ? $typeTable[($countIsDeclared ? $countType : 'uchar')] : array(0, '', '', 0, 0, 0, TRUE));
      if ($plyProperty['IsJudged'] && $elementPlan['Count'] > 0 && !in_array($typeForm, $indexForms[$elementRole.' '.$plyProperty['Name']], TRUE)) $PlanProblem = 'its '.$elementRole.' element names its vertices in a form MeshLab does not read them in';
      else if ($plyProperty['IsList'] && $bodyFormat !== 'ascii' && !$countIsDeclared && $typeTable[$countType][0] !== 1) $PlanProblem = 'element '.$elementNumber.' of its header counts a list by more than the one byte MeshLab reads its count from';
      if ($PlanProblem !== '') break;
      $elementPlan['FixedSize'] = ($plyProperty['IsList'] or $elementPlan['FixedSize'] < 0) ? -1 : $elementPlan['FixedSize'] + $typeEntry[0];
      $elementPlan['FloatsOnly'] = ($elementPlan['FloatsOnly'] && !$plyProperty['IsList'] && !$typeEntry[6]);
      $elementPlan['IsJudged'] = ($elementPlan['IsJudged'] or $plyProperty['IsJudged']);
      $elementPlan['Properties'][] = array('IsList' => $plyProperty['IsList'], 'Size' => $typeEntry[0], 'Code' => $typeEntry[($isBigEndian ? 2 : 1)], 'IndexLimit' => $typeEntry[3], 'Least' => $typeEntry[4], 'Most' => $typeEntry[5], 'IsWhole' => $typeEntry[6], 'IsJudged' => $plyProperty['IsJudged'],
        'CountBytes' => $countEntry[0], 'CountCode' => $countEntry[($isBigEndian ? 2 : 1)], 'CountMost' => $countEntry[5], 'CountIsSigned' => ($countEntry[4] < 0), 'ListMost' => (($elementRole === 'tristrips' && $plyProperty['IsJudged']) ? 2147483647 : 255)); }
    // / An element MeshLab reads vertex indices from must hold them in one form it reads, & be one it reads as such.
    if ($PlanProblem === '' && $elementPlan['Count'] > 0 && $judgedNames !== array()) {
      if ($judgedCount !== ($elementRole === 'edge' ? 2 : 1)) $PlanProblem = 'its '.$elementRole.' element does not name its vertices in one way MeshLab reads';
      else if (($elementRole === 'tristrips' or $elementRole === 'range_grid') && isset($elementNames['face'])) $PlanProblem = 'its '.$elementRole.' element is one MeshLab does not read in a file with a face element';
      else if ($elementRole === 'range_grid' && isset($elementNames['tristrips'])) $PlanProblem = 'its range_grid element is one MeshLab does not read in a file with a tristrips element';
      else if ($elementRole === 'range_grid' && ($gridSize[0] < 0 or $gridSize[1] < 0 or $gridSize[0] * $gridSize[1] !== $elementPlan['Count'])) $PlanProblem = 'its grid\'s columns times its rows, from its comments, are not the '.$elementPlan['Count'].' cells it holds'; }
    $ElementPlans[] = $elementPlan; }
  if ($PlanProblem === '') $PlanIsMade = TRUE;
  else $ElementPlans = array();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $plyElement, $plyProperty, $elementPlan, $typeEntry, $countEntry, $judgedNames, $elementNames, $elementNumber, $judgedCount, $elementRole, $valueType, $countType, $typeForm, $countIsDeclared, $isBigEndian, $typeTable, $typeAliases, $indexForms, $plyElements, $bodyFormat, $gridSize);
  return array($PlanIsMade, $PlanProblem, $ElementPlans); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge the vertex indices of one triangle strip or one grid cell, as MeshLab reads them, from v5.1.6.
// / Accepts the element's role, the indices in the order the file gives them & the first index the vertices before them do not hold.
// / Returns what is wrong, which is empty where nothing is.
// / A grid cell names one vertex or none. A strip is read in threes: each triangle's first vertex must be held, & a -1 two places on
// / ends the strip, where otherwise the triangle's other two vertices must be held too.
function gatePlyJudgeList($elementRole, $listValues, $indexBound) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ListProblem = '';
  $valueCount = $stripAt = 0;
  $valueCount = count((array)$listValues);
  if ($elementRole === 'range_grid') {
    if ($valueCount > 1) $ListProblem = 'names more than one vertex';
    else if ($valueCount === 1 && ($listValues[0] < 0 or $listValues[0] >= $indexBound)) $ListProblem = 'names a vertex the vertices before it do not hold'; }
  else for ($stripAt = 0; $ListProblem === '' && $stripAt < $valueCount - 2; $stripAt++) {
    if ($listValues[$stripAt] < 0 or $listValues[$stripAt] >= $indexBound) $ListProblem = 'names a vertex the vertices before it do not hold';
    // / A binary int of -1 is read without its sign as 4294967295.
    else if ($listValues[$stripAt + 2] === -1 or $listValues[$stripAt + 2] === 4294967295) $stripAt = $stripAt + 2;
    else if (min($listValues[$stripAt + 1], $listValues[$stripAt + 2]) < 0 or max($listValues[$stripAt + 1], $listValues[$stripAt + 2]) >= $indexBound) $ListProblem = 'names a vertex the vertices before it do not hold'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $valueCount, $stripAt, $elementRole, $listValues, $indexBound);
  return $ListProblem; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the next values of a text PLY's body, from v5.1.6.
// / Accepts the PLY's open handle, the values the gate has not used yet & the part of a value the last read cut off, in that order.
// / Returns the values with up to 256 KiB more read onto them, where the next is, how many there are, the part of a value this read
// / cut off, whether the file has ended & what is wrong, in that order.
// / MeshLab reads each value with fscanf(), which a space, a tab, a newline, a carriage return, a vertical tab & a form feed each end,
// / so the body is split at those. Every value must be a number in a form fscanf() reads whole, & none may be longer than 4 KiB.
function gatePlyNextValues($plyHandle, $valuesLeft, $carriedText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ValueList = array();
  $ValueAt = $ValueCount = 0;
  $CarriedText = $ReadProblem = '';
  $FileHasEnded = FALSE;
  $readText = '';
  $readValues = array();
  $readText = @fread($plyHandle, 262144);
  $FileHasEnded = feof($plyHandle);
  if (!is_string($readText) or ($readText === '' && !$FileHasEnded)) $ReadProblem = 'it could not be read';
  else {
    redeclare($readText, $carriedText.$readText);
    $readValues = preg_split('/[ \t\n\r\x0B\x0C]+/', $readText, -1, PREG_SPLIT_NO_EMPTY);
    // / A value this read cut part way through is carried to the next, unless the file has ended.
    if (!$FileHasEnded && $readValues !== array() && strpbrk(substr($readText, -1), " \t\n\r\x0B\x0C") === FALSE) $CarriedText = (string)array_pop($readValues);
    if (strlen($CarriedText) > 4096) $ReadProblem = 'a value in it is longer than 4 KiB';
    else if (preg_grep('/^[+-]?(?:(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?|nan|inf|infinity)$/iD', $readValues, PREG_GREP_INVERT) !== array()) $ReadProblem = 'its body holds something other than a number';
    else {
      $ValueList = array_merge(array_values((array)$valuesLeft), $readValues);
      $ValueCount = count($ValueList); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $readText, $readValues, $plyHandle, $valuesLeft, $carriedText);
  return array($ValueList, $ValueAt, $ValueCount, $CarriedText, $FileHasEnded, $ReadProblem); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to walk a text PLY's body, from v5.1.6.
// / Accepts the PLY's open handle, at the start of the body, & the plans gatePlyPlanElements() made, in that order.
// / Returns whether the body was walked whole, what is wrong, & whether it could not be read, in that order.
// / A list's count is a whole number, as MeshLab reads it, of no more than 255 where the list is stored in place. A whole type's value
// / is a whole number its type holds, because fscanf() would stop part way through any other. Each face names 3 or more vertices,
// / & every vertex index must name a vertex read before it. Nothing may follow the last value the header counts.
// / A list whose values are kept, which only a strip can make long, is refused where this request has no room to hold it.
// / The values are topped up whenever fewer than 512 are left, so a list of 255 & its count are always held whole.
// / The function is longer than most, so its first return value is its sanity check.
function gatePlyWalkText($plyHandle, $elementPlans) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WalkIsDone = $ReadFailed = FALSE;
  $WalkProblem = '';
  $valueList = $elementPlan = $propertyPlan = $listValues = array();
  $carriedText = $valueText = $readProblem = $recordName = '';
  $valueAt = $valueCount = $vertexTotal = $recordNumber = $listLength = $valueNumber = $valuesLeft = $valuesTaken = $indexBound = $readBudget = 0;
  $fileHasEnded = FALSE;
  $readBudget = gateReadBudget();
  foreach ((array)$elementPlans as $elementPlan) {
    if ($WalkProblem !== '') break;
    // / An element of float values alone is counted past, because every value was already found to be a number.
    $valuesLeft = ($elementPlan['FloatsOnly'] ? $elementPlan['Count'] * count($elementPlan['Properties']) : 0);
    while ($WalkProblem === '' && $valuesLeft > 0) {
      if ($valueCount - $valueAt < 512 && !$fileHasEnded && $readProblem === '') list ($valueList, $valueAt, $valueCount, $carriedText, $fileHasEnded, $readProblem) = gatePlyNextValues($plyHandle, array_slice($valueList, $valueAt), $carriedText);
      $valuesTaken = min($valuesLeft, $valueCount - $valueAt);
      if ($readProblem !== '') $WalkProblem = $readProblem;
      else if ($valuesTaken < 1) $WalkProblem = 'it ends before the values of element '.$elementPlan['Number'].' its header counts';
      $valueAt = $valueAt + max(0, $valuesTaken);
      $valuesLeft = $valuesLeft - max(0, $valuesTaken); }
    for ($recordNumber = 0; $WalkProblem === '' && !$elementPlan['FloatsOnly'] && $recordNumber < $elementPlan['Count']; $recordNumber++) {
      $recordName = ($elementPlan['Role'] === '' ? 'value '.$recordNumber.' of element '.$elementPlan['Number'] : str_replace(array('tristrips', 'range_grid'), array('strip', 'grid cell'), $elementPlan['Role']).' '.$recordNumber);
      foreach ($elementPlan['Properties'] as $propertyPlan) {
        $listLength = ($propertyPlan['IsList'] ? 0 : 1);
        $listValues = array();
        for ($valueNumber = -1; $WalkProblem === '' && $valueNumber < $listLength; $valueNumber++) {
          // / The count of a list comes first, & a value of anything else is its only value.
          if ($valueNumber === -1 && !$propertyPlan['IsList']) continue;
          if ($valueCount - $valueAt < 512 && !$fileHasEnded && $readProblem === '') list ($valueList, $valueAt, $valueCount, $carriedText, $fileHasEnded, $readProblem) = gatePlyNextValues($plyHandle, array_slice($valueList, $valueAt), $carriedText);
          if ($readProblem !== '') $WalkProblem = $readProblem;
          else if ($valueAt >= $valueCount) $WalkProblem = 'it ends before '.$recordName;
          else $valueText = $valueList[$valueAt++];
          if ($WalkProblem !== '') break;
          if ($valueNumber === -1) {
            if (strpbrk($valueText, '.eEnNiI') !== FALSE or strlen($valueText) > 11 or (int)$valueText < 0 or (int)$valueText > $propertyPlan['ListMost']) $WalkProblem = $recordName.' counts a list by something other than a whole number from 0 to '.$propertyPlan['ListMost'];
            // / A list whose values are kept is held at 64 bytes a value at most, so it is kept only where the budget holds that.
            else if ($propertyPlan['IsJudged'] && 64 * (int)$valueText > $readBudget) $WalkProblem = $recordName.' is longer than this request has room to read';
            else $listLength = (int)$valueText; }
          else if ($propertyPlan['IsWhole'] && (strpbrk($valueText, '.eEnNiI') !== FALSE or strlen($valueText) > 11 or (int)$valueText < $propertyPlan['Least'] or (int)$valueText > $propertyPlan['Most'])) $WalkProblem = $recordName.' holds a value that is not a whole number its type holds';
          else if ($propertyPlan['IsJudged']) $listValues[] = (int)$valueText; }
        if ($WalkProblem === '' && $propertyPlan['IsJudged']) {
          $indexBound = min($vertexTotal, $propertyPlan['IndexLimit']);
          if ($elementPlan['Role'] === 'face' && count($listValues) < 3) $WalkProblem = $recordName.' names fewer than 3 vertices';
          else if (($elementPlan['Role'] === 'face' or $elementPlan['Role'] === 'edge') && (min($listValues) < 0 or max($listValues) >= $indexBound)) $WalkProblem = $recordName.' names a vertex the vertices before it do not hold';
          else if ($elementPlan['Role'] === 'tristrips' or $elementPlan['Role'] === 'range_grid') {
            $WalkProblem = gatePlyJudgeList($elementPlan['Role'], $listValues, $indexBound);
            if ($WalkProblem !== '') $WalkProblem = $recordName.' '.$WalkProblem; } }
        if ($WalkProblem !== '') break; } }
    if ($elementPlan['Role'] === 'vertex') $vertexTotal = $elementPlan['Count']; }
  // / Nothing may follow the last value the header counts.
  while ($WalkProblem === '' && $valueAt >= $valueCount && !$fileHasEnded && $readProblem === '') list ($valueList, $valueAt, $valueCount, $carriedText, $fileHasEnded, $readProblem) = gatePlyNextValues($plyHandle, array(), $carriedText);
  if ($WalkProblem === '' && $readProblem !== '') $WalkProblem = $readProblem;
  else if ($WalkProblem === '' && $valueAt < $valueCount) $WalkProblem = 'it holds more values than its header counts';
  if ($WalkProblem === '') $WalkIsDone = TRUE;
  else if ($readProblem === 'it could not be read') $ReadFailed = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $valueList, $elementPlan, $propertyPlan, $listValues, $carriedText, $valueText, $readProblem, $recordName, $valueAt, $valueCount, $vertexTotal, $recordNumber, $listLength, $valueNumber, $valuesLeft, $valuesTaken, $indexBound, $readBudget, $fileHasEnded, $plyHandle, $elementPlans);
  return array($WalkIsDone, $WalkProblem, $ReadFailed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to top up the part of a binary PLY's body the gate holds, from v5.1.6.
// / Accepts the PLY's open handle, the bytes held, where the next of them to read is, where in the file they start & how many bytes
// / are wanted from the next one on, in that order.
// / Returns the bytes held, where the next of them to read is, where in the file they start & whether a read failed, in that order.
// / The bytes already read are let go, & the file is read a megabyte at a time until the bytes wanted are held or the file ends.
function gatePlyFillBuffer($plyHandle, $bufferText, $bufferAt, $bufferStart, $bytesWanted) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BufferText = (string)substr((string)$bufferText, (int)$bufferAt);
  $BufferAt = 0;
  $BufferStart = (int)$bufferStart + (int)$bufferAt;
  $ReadFailed = FALSE;
  $readText = '';
  while (!$ReadFailed && strlen($BufferText) < (int)$bytesWanted && !feof($plyHandle)) {
    $readText = @fread($plyHandle, max(1048576, (int)$bytesWanted - strlen($BufferText)));
    if (!is_string($readText) or ($readText === '' && !feof($plyHandle))) $ReadFailed = TRUE;
    else $BufferText .= $readText; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $readText, $plyHandle, $bufferText, $bufferAt, $bufferStart, $bytesWanted);
  return array($BufferText, $BufferAt, $BufferStart, $ReadFailed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to walk a binary PLY's body, from v5.1.6.
// / Accepts the PLY's open handle, at the start of the body, the plans gatePlyPlanElements() made & the file's size, in that order.
// / Returns whether the body was walked whole, what is wrong, & whether it could not be read, in that order.
// / An element whose values all have one size & that names no vertex is passed over whole. Every other is read a value at a time,
// / each list's count as its plan says MeshLab reads it. A count below 0 & one past the most its list holds are refused, & so is a
// / list this request has no room to hold, which only a strip can be. Each face names 3 or more vertices, & every vertex index must
// / name a vertex read before it. The body must end where its last element does.
// / The function is longer than most, so its first return value is its sanity check.
function gatePlyWalkBinary($plyHandle, $elementPlans, $fileSize) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WalkIsDone = $ReadFailed = FALSE;
  $WalkProblem = '';
  $elementPlan = $propertyPlan = $listValues = array();
  $bufferText = $recordName = '';
  $bufferAt = $bufferStart = $vertexTotal = $recordNumber = $listLength = $valueBytes = $skipTo = $indexBound = $readBudget = 0;
  $countIsHeld = $listIsHeld = FALSE;
  $bufferStart = (int)@ftell($plyHandle);
  $readBudget = gateReadBudget();
  foreach ((array)$elementPlans as $elementPlan) {
    if ($WalkProblem !== '' or $ReadFailed) break;
    // / An element whose values all have one size & that names no vertex is passed over whole.
    if ($elementPlan['FixedSize'] >= 0 && !$elementPlan['IsJudged']) {
      $skipTo = $bufferStart + $bufferAt + ($elementPlan['Count'] * $elementPlan['FixedSize']);
      if ($skipTo > (int)$fileSize) $WalkProblem = 'it ends before the '.$elementPlan['Count'].' values of element '.$elementPlan['Number'].' its header counts';
      else if ($skipTo <= $bufferStart + strlen($bufferText)) $bufferAt = $skipTo - $bufferStart;
      else {
        $bufferText = '';
        $bufferAt = 0;
        $bufferStart = $skipTo;
        if (@fseek($plyHandle, $skipTo, SEEK_SET) !== 0) $ReadFailed = TRUE; } }
    for ($recordNumber = 0; $WalkProblem === '' && !$ReadFailed && ($elementPlan['FixedSize'] < 0 or $elementPlan['IsJudged']) && $recordNumber < $elementPlan['Count']; $recordNumber++) {
      $recordName = ($elementPlan['Role'] === '' ? 'value '.$recordNumber.' of element '.$elementPlan['Number'] : str_replace(array('tristrips', 'range_grid'), array('strip', 'grid cell'), $elementPlan['Role']).' '.$recordNumber);
      foreach ($elementPlan['Properties'] as $propertyPlan) {
        // / The buffer is topped up whenever fewer than 4 KiB are left, so a list of 255 & its count are held whole.
        if (strlen($bufferText) - $bufferAt < 4096 && !feof($plyHandle)) list ($bufferText, $bufferAt, $bufferStart, $ReadFailed) = gatePlyFillBuffer($plyHandle, $bufferText, $bufferAt, $bufferStart, 4096);
        $listLength = 1;
        $countIsHeld = (!$propertyPlan['IsList'] or strlen($bufferText) - $bufferAt >= $propertyPlan['CountBytes']);
        if ($propertyPlan['IsList'] && $countIsHeld) {
          $listLength = ($propertyPlan['CountBytes'] === 1 ? ord($bufferText[$bufferAt]) : unpack($propertyPlan['CountCode'], substr($bufferText, $bufferAt, $propertyPlan['CountBytes']))[1]);
          if ($propertyPlan['CountIsSigned'] && $listLength > $propertyPlan['CountMost']) $listLength = $listLength - (2 * ($propertyPlan['CountMost'] + 1));
          $bufferAt = $bufferAt + $propertyPlan['CountBytes']; }
        $valueBytes = max(0, $listLength) * $propertyPlan['Size'];
        // / A list is held twice as bytes & once as values, at 64 bytes a value at most, so it is read only where the budget holds that.
        $listIsHeld = ((2 * $valueBytes) + (64 * max(0, $listLength)) <= $readBudget);
        // / Only a strip may be longer than the bytes held, so only one is topped up further.
        if ($countIsHeld && $listLength <= $propertyPlan['ListMost'] && $listIsHeld && strlen($bufferText) - $bufferAt < $valueBytes && !feof($plyHandle)) list ($bufferText, $bufferAt, $bufferStart, $ReadFailed) = gatePlyFillBuffer($plyHandle, $bufferText, $bufferAt, $bufferStart, $valueBytes);
        if ($ReadFailed) break;
        if (!$countIsHeld) $WalkProblem = 'it ends before '.$recordName;
        else if ($listLength < 0) $WalkProblem = $recordName.' counts a list by a number below 0';
        else if ($listLength > $propertyPlan['ListMost']) $WalkProblem = $recordName.' counts a list of more than '.$propertyPlan['ListMost'].' values';
        else if (!$listIsHeld) $WalkProblem = $recordName.' is longer than this request has room to read';
        else if (strlen($bufferText) - $bufferAt < $valueBytes) $WalkProblem = 'it ends before '.$recordName;
        else if ($propertyPlan['IsJudged']) {
          $listValues = ($valueBytes === 0 ? array() : array_values(unpack($propertyPlan['Code'].'*', substr($bufferText, $bufferAt, $valueBytes))));
          // / Each index is read without its sign, so the first index its type cannot hold also refuses a negative one.
          $indexBound = min($vertexTotal, $propertyPlan['IndexLimit']);
          if ($elementPlan['Role'] === 'face' && $listLength < 3) $WalkProblem = $recordName.' names fewer than 3 vertices';
          else if (($elementPlan['Role'] === 'face' or $elementPlan['Role'] === 'edge') && max($listValues) >= $indexBound) $WalkProblem = $recordName.' names a vertex the vertices before it do not hold';
          else if ($elementPlan['Role'] === 'tristrips' or $elementPlan['Role'] === 'range_grid') {
            $WalkProblem = gatePlyJudgeList($elementPlan['Role'], $listValues, $indexBound);
            if ($WalkProblem !== '') $WalkProblem = $recordName.' '.$WalkProblem; } }
        $bufferAt = $bufferAt + $valueBytes;
        if ($WalkProblem !== '') break; } }
    if ($elementPlan['Role'] === 'vertex') $vertexTotal = $elementPlan['Count']; }
  if ($WalkProblem === '' && !$ReadFailed && $bufferStart + $bufferAt !== (int)$fileSize) $WalkProblem = 'it holds '.((int)$fileSize - $bufferStart - $bufferAt).' bytes more than its header counts';
  if ($ReadFailed) $WalkProblem = 'it could not be read';
  else if ($WalkProblem === '') $WalkIsDone = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $elementPlan, $propertyPlan, $listValues, $bufferText, $recordName, $bufferAt, $bufferStart, $vertexTotal, $recordNumber, $listLength, $valueBytes, $skipTo, $indexBound, $readBudget, $countIsHeld, $listIsHeld, $plyHandle, $elementPlans, $fileSize);
  return array($WalkIsDone, $WalkProblem, $ReadFailed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The PLY gate program's entry point. A function to check a PLY before MeshLab's reader opens it, from v5.1.6.
// / Accepts the staged ply & the path a copy would be written to, which this program never uses, in that order.
// / Returns the verdict & its reason, in that order. The verdict is pass or refuse, or unable where the file could not be read.
// / The header is read by gatePlyReadHeader(), planned by gatePlyPlanElements(), & the body walked by gatePlyWalkText() or
// / gatePlyWalkBinary(), as its format line says.
function gatePlyModel($stagedPath, $copyPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $GateVerdict = 'refuse';
  $GateReason = '';
  $plyHandle = FALSE;
  $headerIsRead = $planIsMade = $walkIsDone = $readFailed = FALSE;
  $headerProblem = $bodyFormat = $planProblem = '';
  $plyElements = $gridSize = $elementPlans = array();
  $fileSize = 0;
  clearstatcache(TRUE, (string)$stagedPath);
  $fileSize = (int)@filesize((string)$stagedPath);
  $plyHandle = @fopen((string)$stagedPath, 'rb');
  if ($plyHandle === FALSE) {
    $GateVerdict = 'unable';
    $GateReason = 'it could not be read'; }
  else {
    list ($headerIsRead, $headerProblem, $bodyFormat, $plyElements, $gridSize) = gatePlyReadHeader($plyHandle);
    if (!$headerIsRead) $GateReason = $headerProblem;
    else list ($planIsMade, $planProblem, $elementPlans) = gatePlyPlanElements($plyElements, $bodyFormat, $gridSize);
    if ($headerIsRead && !$planIsMade) $GateReason = $planProblem;
    else if ($planIsMade && $bodyFormat === 'ascii') list ($walkIsDone, $GateReason, $readFailed) = gatePlyWalkText($plyHandle, $elementPlans);
    else if ($planIsMade) list ($walkIsDone, $GateReason, $readFailed) = gatePlyWalkBinary($plyHandle, $elementPlans, $fileSize);
    if ($walkIsDone) $GateVerdict = 'pass';
    else if ($readFailed) $GateVerdict = 'unable';
    fclose($plyHandle); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $plyHandle, $headerIsRead, $planIsMade, $walkIsDone, $readFailed, $headerProblem, $bodyFormat, $planProblem, $plyElements, $gridSize, $elementPlans, $fileSize, $stagedPath, $copyPath);
  return array($GateVerdict, $GateReason); }
// / -----------------------------------------------------------------------------------
?>
