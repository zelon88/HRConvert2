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
// / The 3DS gate program, which the Gate Core runs on a 3ds before a pipeline that names it opens the file. It converts nothing.
// / It walks a 3DS's chunks as lib3ds, which MeshLab reads one with, walks them, & passes only one whose chunks fill the chunks that
// / hold them, whose meshes name only points they hold, & whose keyframer nodes form a tree. ABOUT_THE_GATE.txt says what it holds a file to.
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
// / getAcceptedGatePrograms(). It judges 3ds, by gate3dsModel(), & never rewrites a file.
$GateProgramVersion = 'v5.1.6';
$GateProgramFormats = array('3ds');
$GateProgramEntryPoint = 'gate3dsModel';
$GateProgramRewrites = FALSE;
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to find the end of a name a 3DS chunk begins with, from v5.1.6.
// / Accepts the open handle, where the name starts, where its chunk ends & how many bytes lib3ds reads the name into, in that order.
// / Returns whether the name ends inside both, & where the first byte after its terminating NUL is, in that order.
// / lib3ds reads a name until its NUL, into a buffer of the size given, so the NUL must be inside the buffer & inside the chunk.
function gate3dsReadName($modelHandle, $nameStart, $chunkEnd, $nameLimit) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsRead = FALSE;
  $NameEnd = 0;
  $nameBytes = FALSE;
  $nulAt = FALSE;
  $nameBytes = gateReadBytes($modelHandle, (int)$nameStart, max(0, min((int)$nameLimit, (int)$chunkEnd - (int)$nameStart)));
  if (is_string($nameBytes)) $nulAt = strpos($nameBytes, "\0");
  if ($nulAt !== FALSE) {
    $NameIsRead = TRUE;
    $NameEnd = (int)$nameStart + $nulAt + 1; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $nameBytes, $nulAt, $modelHandle, $nameStart, $chunkEnd, $nameLimit);
  return array($NameIsRead, $NameEnd); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge one mesh of a 3DS, from v5.1.6.
// / Accepts the open handle, where the mesh's own data starts & where the mesh ends, in that order.
// / Returns whether the mesh is sound & what is wrong with it, which is empty where nothing is, in that order.
// / A mesh's chunks must fill it. Its points, point flags, texture coordinates & faces are each a count & a list, which must fit its
// / chunk, & a mesh may hold one of each. Each face names three points the mesh holds. The chunks after a face list's faces must fill
// / the rest of it, a material group must name its faces within the list, & a smoothing list must hold a group for every face. A
// / mesh's texture coordinates & point flags, where it has them, number its points, & its matrix is 48 bytes.
// / The function is longer than most, so its first return value is its sanity check.
function gate3dsJudgeMesh($modelHandle, $meshStart, $meshEnd) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MeshIsSound = FALSE;
  $MeshProblem = '';
  $chunksAreWhole = FALSE;
  $meshChunks = $faceChunks = $meshChunk = $faceChunk = $listsSeen = $faceValues = $groupValues = array();
  $chunkId = $dataStart = $chunkEnd = $dataSize = $listCount = $pointCount = $faceCount = $highestPoint = $valueAt = $nameEnd = $groupCount = 0;
  $texelCount = $flagCount = -1;
  $countBytes = $listBytes = FALSE;
  $nameIsRead = FALSE;
  // / Each list's chunk & the bytes one entry of it takes.
  $entryBytes = array(0x4110 => 12, 0x4111 => 2, 0x4120 => 8, 0x4140 => 8);
  list ($chunksAreWhole, $meshChunks, $MeshProblem) = gateListChunks($modelHandle, $meshStart, $meshEnd, '3ds');
  foreach ($meshChunks as $meshChunk) {
    if ($MeshProblem !== '') break;
    list ($chunkId, , $dataStart, $chunkEnd) = $meshChunk;
    $dataSize = $chunkEnd - $dataStart;
    if ($chunkId === 0x4160 && $dataSize < 48) $MeshProblem = 'a mesh\'s matrix is shorter than the 48 bytes it reads';
    if (!isset($entryBytes[$chunkId]) or $MeshProblem !== '') continue;
    $countBytes = gateReadBytes($modelHandle, $dataStart, 2);
    $listCount = ($countBytes === FALSE ? 0 : (int)unpack('v', $countBytes)[1]);
    if (isset($listsSeen[$chunkId])) $MeshProblem = 'a mesh holds two lists of one kind';
    else if ($countBytes === FALSE or $dataSize < 2 + ($listCount * $entryBytes[$chunkId])) $MeshProblem = 'a mesh\'s list is longer than the chunk that holds it';
    if ($MeshProblem !== '') continue;
    $listsSeen[$chunkId] = TRUE;
    if ($chunkId === 0x4110) $pointCount = $listCount;
    else if ($chunkId === 0x4111) $flagCount = $listCount;
    else if ($chunkId === 0x4140) $texelCount = $listCount;
    else {
      $faceCount = $listCount;
      // / Each face is three point indices & a flags word.
      $listBytes = ($faceCount === 0 ? '' : gateReadBytes($modelHandle, $dataStart + 2, $faceCount * 8));
      $faceValues = ($listBytes === '' || $listBytes === FALSE ? array() : array_values(unpack('v*', $listBytes)));
      for ($valueAt = 0; $valueAt < count($faceValues); $valueAt = $valueAt + 4) $highestPoint = max($highestPoint, $faceValues[$valueAt], $faceValues[$valueAt + 1], $faceValues[$valueAt + 2]);
      list ($chunksAreWhole, $faceChunks, $MeshProblem) = gateListChunks($modelHandle, $dataStart + 2 + ($faceCount * 8), $chunkEnd, '3ds');
      foreach ($faceChunks as $faceChunk) {
        if ($MeshProblem !== '') break;
        // / A material group is a name, a count & that many face indices. A smoothing list is a four byte group for each face.
        if ($faceChunk[0] === 0x4150 && $faceChunk[3] - $faceChunk[2] < $faceCount * 4) $MeshProblem = 'a mesh\'s smoothing list holds fewer groups than it has faces';
        if ($faceChunk[0] !== 0x4130 or $MeshProblem !== '') continue;
        list ($nameIsRead, $nameEnd) = gate3dsReadName($modelHandle, $faceChunk[2], $faceChunk[3], 64);
        $countBytes = ($nameIsRead ? gateReadBytes($modelHandle, $nameEnd, 2) : FALSE);
        $groupCount = ($countBytes === FALSE ? 0 : (int)unpack('v', $countBytes)[1]);
        $listBytes = ($groupCount === 0 ? '' : gateReadBytes($modelHandle, $nameEnd + 2, $groupCount * 2));
        $groupValues = ($listBytes === '' || $listBytes === FALSE ? array() : array_values(unpack('v*', $listBytes)));
        if (!$nameIsRead) $MeshProblem = 'a material group\'s name does not end within the 64 bytes lib3ds reads it into';
        else if ($countBytes === FALSE or $listBytes === FALSE or $nameEnd + 2 + ($groupCount * 2) > $faceChunk[3]) $MeshProblem = 'a material group is longer than the chunk that holds it';
        else if ($groupValues !== array() && max($groupValues) >= $faceCount) $MeshProblem = 'a material group names a face the mesh does not hold'; } } }
  if ($MeshProblem === '' && $highestPoint >= $pointCount) $MeshProblem = 'a face names a point the mesh does not hold';
  else if ($MeshProblem === '' && $texelCount >= 0 && $texelCount !== $pointCount) $MeshProblem = 'a mesh gives '.$texelCount.' texture coordinates for its '.$pointCount.' points';
  else if ($MeshProblem === '' && $flagCount >= 0 && $flagCount !== $pointCount) $MeshProblem = 'a mesh gives '.$flagCount.' point flags for its '.$pointCount.' points';
  if ($MeshProblem === '') $MeshIsSound = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $chunksAreWhole, $meshChunks, $faceChunks, $meshChunk, $faceChunk, $listsSeen, $faceValues, $groupValues, $chunkId, $dataStart, $chunkEnd, $dataSize, $listCount, $pointCount, $faceCount, $highestPoint, $valueAt, $nameEnd, $groupCount, $texelCount, $flagCount, $countBytes, $listBytes, $nameIsRead, $entryBytes, $modelHandle, $meshStart, $meshEnd);
  return array($MeshIsSound, $MeshProblem); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge one keyframer node of a 3DS, from v5.1.6.
// / Accepts the open handle, where the node's own data starts & where the node ends, in that order.
// / Returns whether the node is sound, what is wrong with it, its id & its parent's id, in that order. An id is -1 where the node gives none.
// / A node's chunks must fill it. It may give its id once, as a word, & its header once, as a name & three words, the last of them
// / its parent's id. Each track is a flags word, two dwords & its key count, & must hold that many keys at their smallest size.
// / The function is longer than most, so its first return value is its sanity check.
function gate3dsJudgeNode($modelHandle, $nodeStart, $nodeEnd) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NodeIsSound = FALSE;
  $NodeProblem = '';
  $NodeId = $ParentId = -1;
  $chunksAreWhole = $nameIsRead = FALSE;
  $nodeChunks = $nodeChunk = array();
  $chunkId = $dataSize = $nameEnd = $keyCount = 0;
  $wordBytes = FALSE;
  // / The smallest a key of each track can be, as lib3ds counts them.
  $keyBytes = array(0xB020 => 18, 0xB021 => 22, 0xB022 => 18, 0xB023 => 10, 0xB024 => 10, 0xB025 => 18, 0xB026 => 7, 0xB027 => 10, 0xB028 => 10, 0xB029 => 6);
  list ($chunksAreWhole, $nodeChunks, $NodeProblem) = gateListChunks($modelHandle, $nodeStart, $nodeEnd, '3ds');
  foreach ($nodeChunks as $nodeChunk) {
    if ($NodeProblem !== '') break;
    $chunkId = $nodeChunk[0];
    $dataSize = $nodeChunk[3] - $nodeChunk[2];
    if ($chunkId === 0xB030) {
      $wordBytes = gateReadBytes($modelHandle, $nodeChunk[2], 2);
      if ($NodeId !== -1) $NodeProblem = 'a keyframer node gives its id twice';
      else if ($wordBytes === FALSE or $dataSize < 2) $NodeProblem = 'a keyframer node\'s id is shorter than the word it reads';
      else $NodeId = (int)unpack('v', $wordBytes)[1]; }
    else if ($chunkId === 0xB010) {
      list ($nameIsRead, $nameEnd) = gate3dsReadName($modelHandle, $nodeChunk[2], $nodeChunk[3], 64);
      $wordBytes = ($nameIsRead ? gateReadBytes($modelHandle, $nameEnd + 4, 2) : FALSE);
      if ($ParentId !== -1) $NodeProblem = 'a keyframer node gives its header twice';
      else if (!$nameIsRead) $NodeProblem = 'a keyframer node\'s name does not end within the 64 bytes lib3ds reads it into';
      else if ($wordBytes === FALSE or $nameEnd + 6 > $nodeChunk[3]) $NodeProblem = 'a keyframer node\'s header is shorter than the words it reads';
      else $ParentId = (int)unpack('v', $wordBytes)[1]; }
    else if (isset($keyBytes[$chunkId])) {
      $wordBytes = ($dataSize >= 14 ? gateReadBytes($modelHandle, $nodeChunk[2] + 10, 4) : FALSE);
      $keyCount = ($wordBytes === FALSE ? 0 : (int)unpack('V', $wordBytes)[1]);
      if ($wordBytes === FALSE) $NodeProblem = 'a keyframer track is shorter than the 14 bytes it begins with';
      else if ($keyCount > intdiv($dataSize - 14, $keyBytes[$chunkId])) $NodeProblem = 'a keyframer track counts '.$keyCount.' keys, more than its chunk holds'; } }
  if ($NodeProblem === '') $NodeIsSound = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $chunksAreWhole, $nameIsRead, $nodeChunks, $nodeChunk, $chunkId, $dataSize, $nameEnd, $keyCount, $wordBytes, $keyBytes, $modelHandle, $nodeStart, $nodeEnd);
  return array($NodeIsSound, $NodeProblem, $NodeId, $ParentId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The 3DS gate program's entry point. A function to check a 3DS before lib3ds opens it, from v5.1.6.
// / Accepts the staged 3ds & the path a copy would be written to, which this program never uses, in that order.
// / Returns the verdict & its reason, in that order. The verdict is pass or refuse, or unable where the file could not be read.
// / The file is one main chunk, which a 3ds file's, a material library's or a project's magic begins, or a scene's. The chunks lib3ds
// / walks into, which are the main chunk, the scene, the named objects, the keyframer & the nodes & meshes they hold, must each be
// / filled exactly by the chunks they hold, as gateListChunks() lists them. A named object begins with a name that ends within 64
// / bytes. Each mesh is judged by gate3dsJudgeMesh() & each node by gate3dsJudgeNode(). No two nodes may give one id, & no node may
// / be its own ancestor.
// / The function is longer than most, so its first return value is its sanity check.
function gate3dsModel($stagedPath, $copyPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $GateVerdict = 'refuse';
  $GateReason = '';
  $modelHandle = FALSE;
  $chunksAreWhole = $nameIsRead = $meshIsSound = $nodeIsSound = $chainMark = FALSE;
  $topChunks = $chunkStack = $chunkEntry = $childChunks = $childChunk = $nodeParents = $chainSeen = $chainsEnded = array();
  $fileSize = $childStart = $nodeId = $parentId = $chainId = 0;
  $nodeProblem = '';
  clearstatcache(TRUE, (string)$stagedPath);
  $fileSize = (int)@filesize((string)$stagedPath);
  $modelHandle = @fopen((string)$stagedPath, 'rb');
  if ($modelHandle === FALSE) {
    $GateVerdict = 'unable';
    $GateReason = 'it could not be read'; }
  else {
    list ($chunksAreWhole, $topChunks, $GateReason) = gateListChunks($modelHandle, 0, $fileSize, '3ds');
    if ($GateReason === '' && (count($topChunks) !== 1 or !in_array($topChunks[0][0], array(0x4D4D, 0x3DAA, 0xC23D, 0x3D3D), TRUE))) $GateReason = 'it is not one main chunk of a kind lib3ds reads';
    else if ($GateReason === '') $chunkStack[] = $topChunks[0]; }
  // / The chunks lib3ds walks into are walked in turn. A main chunk holds scenes & a keyframer, a scene holds named objects, a named
  // / object holds meshes, & a keyframer holds nodes.
  while ($GateReason === '' && $chunkStack !== array()) {
    $chunkEntry = array_pop($chunkStack);
    $childStart = $chunkEntry[2];
    if ($chunkEntry[0] === 0x4000) list ($nameIsRead, $childStart) = gate3dsReadName($modelHandle, $chunkEntry[2], $chunkEntry[3], 64);
    if ($chunkEntry[0] === 0x4000 && !$nameIsRead) $GateReason = 'a named object\'s name does not end within the 64 bytes lib3ds reads it into';
    else list ($chunksAreWhole, $childChunks, $GateReason) = gateListChunks($modelHandle, $childStart, $chunkEntry[3], '3ds');
    foreach ($childChunks as $childChunk) {
      if ($GateReason !== '') break;
      if (($chunkEntry[0] !== 0x3D3D && $chunkEntry[0] !== 0x4000 && $chunkEntry[0] !== 0xB000 && ($childChunk[0] === 0x3D3D or $childChunk[0] === 0xB000)) or ($chunkEntry[0] === 0x3D3D && $childChunk[0] === 0x4000)) $chunkStack[] = $childChunk;
      else if ($chunkEntry[0] === 0x4000 && $childChunk[0] === 0x4100) list ($meshIsSound, $GateReason) = gate3dsJudgeMesh($modelHandle, $childChunk[2], $childChunk[3]);
      else if ($chunkEntry[0] === 0xB000 && $childChunk[0] >= 0xB001 && $childChunk[0] <= 0xB007) {
        list ($nodeIsSound, $nodeProblem, $nodeId, $parentId) = gate3dsJudgeNode($modelHandle, $childChunk[2], $childChunk[3]);
        if (!$nodeIsSound) $GateReason = $nodeProblem;
        else if ($nodeId >= 0 && $nodeId !== 65535 && isset($nodeParents[$nodeId])) $GateReason = 'two keyframer nodes give the id '.$nodeId;
        else if ($nodeId >= 0 && $nodeId !== 65535) $nodeParents[$nodeId] = $parentId; } }
    $childChunks = array(); }
  // / Each node's parents are followed until one is not a node, or is one an earlier walk already followed to its end, & a node met
  // / twice on one walk is its own ancestor. A node is walked once in all, so a chain of every node costs what one walk does.
  foreach ($nodeParents as $nodeId => $parentId) {
    if ($GateReason !== '') break;
    $chainSeen = array();
    for ($chainId = $nodeId; $GateReason === '' && isset($nodeParents[$chainId]) && !isset($chainsEnded[$chainId]); $chainId = $nodeParents[$chainId]) {
      if (isset($chainSeen[$chainId])) $GateReason = 'keyframer node '.$chainId.' is its own ancestor';
      $chainSeen[$chainId] = TRUE; }
    foreach ($chainSeen as $chainId => $chainMark) $chainsEnded[$chainId] = $chainMark; }
  if ($modelHandle !== FALSE && $GateReason === '') $GateVerdict = 'pass';
  if ($modelHandle !== FALSE) fclose($modelHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $modelHandle, $chunksAreWhole, $nameIsRead, $meshIsSound, $nodeIsSound, $chainMark, $topChunks, $chunkStack, $chunkEntry, $childChunks, $childChunk, $nodeParents, $chainSeen, $chainsEnded, $fileSize, $childStart, $nodeId, $parentId, $chainId, $nodeProblem, $stagedPath, $copyPath);
  return array($GateVerdict, $GateReason); }
// / -----------------------------------------------------------------------------------
?>
