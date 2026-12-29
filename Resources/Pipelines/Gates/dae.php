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
// / The DAE gate program, which the Gate Core runs on a dae before a pipeline that names it opens the file. It converts nothing.
// / It reads a Collada document as MeshLab's reader reads one, & passes only one whose every index names a value its list holds,
// / whose every list is as long as what it serves, & whose nodes form a tree. ABOUT_THE_GATE.txt says what it holds a file to.
// / It reads XML with PHP's XML extension, through gateReadXml(), which refuses a document type & reads nothing from the network.
// / It walks the document once, without recursion, & keeps what it finds as numbers & text, never as the document's own objects, so
// / the time it takes & the memory it holds grow with the document & no faster, on every PHP version it runs on.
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
// / getAcceptedGatePrograms(). It judges dae, by gateDaeModel(), & never rewrites a file.
$GateProgramVersion = 'v5.1.6';
$GateProgramFormats = array('dae');
$GateProgramEntryPoint = 'gateDaeModel';
$GateProgramRewrites = FALSE;
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to read the counts of a Collada polylist's vcount, from v5.1.6.
// / Accepts the vcount's text.
// / Returns whether every count is a whole number of up to 9 digits, how many counts were read, the fewest corners a count gives,
// / which is -1 where none does, the corners every count gives together, & whether every count is written 3, in that order.
// / The text is split at the spaces, tabs, newlines, carriage returns, vertical tabs & form feeds MeshLab's reader splits it at, &
// / read a count at a time, so no list of counts is held. A count that is not a whole number ends the reading, & is counted.
function gateDaeReadCounts($countText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CountsAreWhole = $AllAreThree = TRUE;
  $CountsRead = $CornerTotal = 0;
  $FewestCorners = -1;
  $countValue = $countDigits = '';
  $countValue = strtok((string)$countText, " \t\n\r\x0B\x0C");
  while ($CountsAreWhole && $countValue !== FALSE) {
    $CountsRead++;
    $countDigits = ($countValue[0] === '+' ? (string)substr($countValue, 1) : $countValue);
    if (!ctype_digit($countDigits) or strlen($countDigits) > 9) {
      $CountsAreWhole = $AllAreThree = FALSE;
      continue; }
    $CornerTotal = $CornerTotal + (int)$countDigits;
    $FewestCorners = ($FewestCorners < 0 ? (int)$countDigits : min($FewestCorners, (int)$countDigits));
    if ($countValue !== '3') $AllAreThree = FALSE;
    $countValue = strtok(" \t\n\r\x0B\x0C"); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $countValue, $countDigits, $countText);
  return array($CountsAreWhole, $CountsRead, $FewestCorners, $CornerTotal, $AllAreThree); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find what the source an input names holds, from v5.1.6.
// / Accepts the input's source attribute. The document's sources are $GateDaeSources, keyed by id, which gateDaeCollect() fills.
// / Returns whether a source has the id, how many values its first float_array holds, the stride its first accessor gives, which is
// / -1 where it has none, & how many params that accessor holds, in that order. A count is -1 where no source has the id, & where
// / the values are not plain.
// / An input names its source after one character, as MeshLab's reader reads it.
function gateDaeSource($sourceReference) {
  // / Set variables.
  global $EnableMemoryProtection, $GateDaeSources;
  $SourceIsKnown = FALSE;
  $ValueCount = $AccessorStride = -1;
  $ParamCount = 0;
  $sourceId = '';
  $sourceId = (string)substr((string)$sourceReference, 1);
  if (isset($GateDaeSources[$sourceId])) {
    $SourceIsKnown = TRUE;
    list ($ValueCount, $AccessorStride, $ParamCount) = $GateDaeSources[$sourceId]; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sourceId, $sourceReference);
  return array($SourceIsKnown, $ValueCount, $AccessorStride, $ParamCount); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to walk one list of indices of a Collada primitive, from v5.1.6.
// / Accepts the list's text, how many indices each corner takes, how many of the list's indices are read, & the checks, in that order.
// / Returns what is wrong, which is empty where nothing is.
// / Each check is the place among a corner's indices it applies to, what an index there is multiplied by & what is added to it, the
// / first value the result may not reach, & what the gate says where one does. Every index must be a whole number of 0 or more.
function gateDaeJudgeIndices($listText, $cornerStride, $valuesRead, $indexChecks) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IndicesProblem = '';
  $valueText = $valueDigits = '';
  $valueAt = $indexValue = $cornerPlace = 0;
  $indexCheck = array();
  $valueText = strtok((string)$listText, " \t\n\r\x0B\x0C");
  while ($IndicesProblem === '' && $valueText !== FALSE && $valueAt < (int)$valuesRead) {
    $valueDigits = (($valueText[0] === '+' or $valueText[0] === '-') ? substr($valueText, 1) : $valueText);
    $indexValue = (int)$valueText;
    $cornerPlace = $valueAt % max(1, (int)$cornerStride);
    if (!ctype_digit($valueDigits) or strlen($valueDigits) > 10) $IndicesProblem = 'an index list holds something other than a whole number';
    else foreach ((array)$indexChecks as $indexCheck) if ($IndicesProblem === '' && $indexCheck[0] === $cornerPlace && ($indexValue < 0 or ($indexValue * $indexCheck[1]) + $indexCheck[2] >= $indexCheck[3])) $IndicesProblem = $indexCheck[4];
    $valueAt++;
    $valueText = strtok(" \t\n\r\x0B\x0C"); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $valueText, $valueDigits, $valueAt, $indexValue, $cornerPlace, $indexCheck, $listText, $cornerStride, $valuesRead, $indexChecks);
  return $IndicesProblem; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge one primitive of a Collada geometry, as MeshLab's reader reads it, from v5.1.6.
// / Accepts what gateDaeCollect() kept of the triangles or polylist element, whether it is read as triangles & the number of vertices
// / the geometry holds, in that order.
// / Returns whether the primitive is sound & what is wrong with it, in that order.
// / A list read as triangles takes as many indices for each corner as its highest offset plus one, & holds three corners for each
// / triangle its count gives. Any other polylist takes one index for each of its inputs, which must each give an offset below that,
// / & each polygon its vcount gives must have 3 corners or more, & all of them must fit in the list.
// / A corner's first index names a vertex. A normal is 3 values. A colour is the stride its source's accessor gives, or 3 where it has
// / none, which must be 3 or 4. A texture coordinate is that stride, or 2, which must be 2 or more. Each must be in its source.
// / The function is longer than most, so its first return value is its sanity check.
function gateDaeJudgePrimitive($primitiveFacts, $readAsTriangles, $vertexTotal) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PrimitiveIsSound = FALSE;
  $PrimitiveProblem = $countText = $semanticName = '';
  $indexChecks = $countFacts = array();
  $cornerStride = $valuesHeld = $valuesRead = $inputOffset = $attributeStride = $valueCount = $accessorStride = $paramCount = 0;
  $sourceIsKnown = FALSE;
  $valuesHeld = (int)preg_match_all('/[^ \t\n\r\x0B\x0C]+/', (string)$primitiveFacts['Text']);
  $cornerStride = ($readAsTriangles ? $primitiveFacts['HighestOffset'] + 1 : $primitiveFacts['Inputs']);
  if ($primitiveFacts['OffsetIsBad']) $PrimitiveProblem = 'a primitive gives an input an offset that is not a whole number of 0 or more';
  else if (!$primitiveFacts['TextIsPlain']) $PrimitiveProblem = 'a primitive\'s index list holds something other than whole numbers';
  else if ($readAsTriangles) {
    $countText = (string)$primitiveFacts['Count'];
    if (preg_match('/^\+?\d{1,9}$/D', $countText) !== 1) $PrimitiveProblem = 'a triangle list\'s count is not a whole number';
    else if ($valuesHeld !== 3 * (int)$countText * $cornerStride) $PrimitiveProblem = 'a triangle list holds '.$valuesHeld.' indices, where its count of '.(int)$countText.' takes '.(3 * (int)$countText * $cornerStride);
    $valuesRead = $valuesHeld; }
  else {
    // / A polylist is read only where it holds indices & a vcount.
    $countFacts = $primitiveFacts['Counts'];
    if ($valuesHeld === 0 or $countFacts[1] === 0) $valuesRead = 0;
    else if (!$primitiveFacts['CountsArePlain'] or !$countFacts[0]) $PrimitiveProblem = 'a polylist\'s vcount holds something other than whole numbers';
    else if ($countFacts[2] < 3) $PrimitiveProblem = 'a polylist names a polygon of fewer than 3 corners';
    else if ($primitiveFacts['HighestOffset'] >= $primitiveFacts['Inputs']) $PrimitiveProblem = 'a polylist gives an input an offset past the indices each corner takes';
    else if ($countFacts[3] * $primitiveFacts['Inputs'] > $valuesHeld) $PrimitiveProblem = 'a polylist\'s vcount names more corners than its index list holds';
    $valuesRead = (($PrimitiveProblem === '' && $valuesHeld !== 0 && $countFacts[1] !== 0) ? $countFacts[3] * $primitiveFacts['Inputs'] : 0); }
  // / Each corner's first index names a vertex, & each attribute MeshLab reads from a corner names a value in its source.
  if ($PrimitiveProblem === '' && $valuesRead > 0) {
    $indexChecks[] = array(0, 1, 0, $vertexTotal, 'a primitive names a vertex its geometry does not hold');
    foreach (array('NORMAL' => 3, 'COLOR' => 3, 'TEXCOORD' => 2) as $semanticName => $attributeStride) {
      if (!isset($primitiveFacts['Firsts'][$semanticName]) or $PrimitiveProblem !== '') continue;
      list ($sourceIsKnown, $valueCount, $accessorStride, $paramCount) = gateDaeSource($primitiveFacts['Firsts'][$semanticName][0]);
      if ($semanticName !== 'NORMAL') $attributeStride = ($accessorStride >= 0 ? $accessorStride : $attributeStride);
      $inputOffset = $primitiveFacts['Firsts'][$semanticName][1];
      if ($semanticName === 'COLOR' && $attributeStride !== 3 && $attributeStride !== 4) $PrimitiveProblem = 'a primitive\'s colours are '.$attributeStride.' values each, where MeshLab reads 3 or 4';
      else if ($semanticName === 'TEXCOORD' && $attributeStride < 2) $PrimitiveProblem = 'a primitive\'s texture coordinates are '.$attributeStride.' values each, where MeshLab reads 2 or more';
      else if ($valueCount < 0) $PrimitiveProblem = 'a source a primitive reads holds something other than plain numbers';
      else $indexChecks[] = array($inputOffset, $attributeStride, ($semanticName === 'TEXCOORD' ? 1 : $attributeStride - 1), $valueCount, 'a primitive names a '.strtolower(str_replace(array('TEXCOORD', 'COLOR'), array('texture coordinate', 'colour'), $semanticName)).' its source does not hold'); }
    if ($PrimitiveProblem === '') $PrimitiveProblem = gateDaeJudgeIndices($primitiveFacts['Text'], $cornerStride, $valuesRead, $indexChecks); }
  if ($PrimitiveProblem === '') $PrimitiveIsSound = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $countText, $semanticName, $indexChecks, $countFacts, $cornerStride, $valuesHeld, $valuesRead, $inputOffset, $attributeStride, $valueCount, $accessorStride, $paramCount, $sourceIsKnown, $primitiveFacts, $readAsTriangles, $vertexTotal);
  return array($PrimitiveIsSound, $PrimitiveProblem); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge one geometry of a Collada document, as MeshLab's reader reads it, from v5.1.6.
// / Accepts what gateDaeCollect() kept of the geometry element, & whether every count its first polylist's vcount gives is 3, which
// / is TRUE where it has no polylist or its first has no vcount, in that order.
// / Returns whether the geometry is sound, what is wrong with it, the number of vertices it holds, whether its polylists are read as
// / triangles & whether its primitives are read at all, in that order.
// / A geometry without a mesh is not read. One with a mesh holds one vertices element, whose positions are three values each. Its
// / normals, texture coordinates & colours, where it has them, hold a value for every vertex: 3, 2, & the 3 or 4 params of their
// / accessor. Its polylists are read as triangles where it has no triangles & its first polylist's polygons are all triangles.
// / The function is longer than most, so its first return value is its sanity check.
function gateDaeJudgeGeometry($geometryFacts, $firstCountsAreThree) {
  // / Set variables.
  global $EnableMemoryProtection;
  $GeometryIsSound = $PolylistsAsTriangles = $MeshIsRead = FALSE;
  $GeometryProblem = '';
  $VertexTotal = 0;
  $semanticName = '';
  $valuesWanted = $valueCount = $accessorStride = $paramCount = 0;
  $sourceIsKnown = FALSE;
  if ($geometryFacts['HasMesh']) {
    $MeshIsRead = TRUE;
    if ($geometryFacts['Vertices'] !== 1) $GeometryProblem = 'a geometry holds '.$geometryFacts['Vertices'].' vertices elements, where MeshLab reads 1';
    if ($GeometryProblem === '' && isset($geometryFacts['Inputs']['POSITION'])) list ($sourceIsKnown, $valueCount, $accessorStride, $paramCount) = gateDaeSource($geometryFacts['Inputs']['POSITION']);
    if ($GeometryProblem === '' && !$sourceIsKnown) $GeometryProblem = 'a geometry names no positions';
    else if ($GeometryProblem === '' && ($valueCount < 0 or $valueCount % 3 !== 0)) $GeometryProblem = 'a geometry\'s positions are not plain numbers in threes';
    else if ($GeometryProblem === '') $VertexTotal = intdiv($valueCount, 3);
    // / A geometry's own normals, texture coordinates & colours hold a value for every vertex.
    foreach (array('NORMAL' => 3, 'TEXCOORD' => 2, 'COLOR' => 0) as $semanticName => $valuesWanted) {
      if ($GeometryProblem !== '' or !isset($geometryFacts['Inputs'][$semanticName])) continue;
      list ($sourceIsKnown, $valueCount, $accessorStride, $paramCount) = gateDaeSource($geometryFacts['Inputs'][$semanticName]);
      if ($semanticName === 'COLOR') $valuesWanted = $paramCount;
      if ($semanticName === 'COLOR' && $valuesWanted !== 3 && $valuesWanted !== 4) $GeometryProblem = 'a geometry\'s vertex colours are not 3 or 4 values each';
      else if ($valueCount < $valuesWanted * $VertexTotal) $GeometryProblem = 'a geometry\'s vertex '.strtolower(str_replace(array('TEXCOORD', 'COLOR'), array('texture coordinate', 'colour'), $semanticName)).'s are fewer than its vertices'; }
    // / Where a geometry has no triangles & its first polylist's polygons are all triangles, every polylist is read as triangles.
    $PolylistsAsTriangles = (!$geometryFacts['HasTriangles'] && $firstCountsAreThree); }
  if ($GeometryProblem === '') $GeometryIsSound = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $semanticName, $valuesWanted, $valueCount, $accessorStride, $paramCount, $sourceIsKnown, $geometryFacts, $firstCountsAreThree);
  return array($GeometryIsSound, $GeometryProblem, $VertexTotal, $PolylistsAsTriangles, $MeshIsRead); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to walk a Collada document once & keep what the gate judges it by, from v5.1.6.
// / Accepts the document gateReadXml() read.
// / Returns whether nothing wrong was found, what was, each node's edges, each geometry's facts & each primitive's facts, in that
// / order. The sources' facts go into $GateDaeSources, keyed by id: how many values each one's first float_array holds, which is -1
// / where they are not plain, & the stride & params of its first accessor.
// / The walk goes from each element to its first child, its next sibling or back up, with no recursion, & reads each element's text
// / from the element's own children, so it takes time in proportion to the document on every PHP version. It keeps nothing of the
// / document's own, & refuses a document holding more nodes, sources, geometries & primitives than gateReadBudget() has room for.
// / No two sources, geometries, controllers, visual scenes or nodes may share an id, because MeshLab's reader looks each up by it.
// / No source may hold a source, no geometry a geometry & no primitive a primitive, & no element may be nested more than 256 deep.
// / A node's own translate, rotate & matrix hold exactly 3, 4 & 16 plain numbers. A node's edges are its own child nodes & the
// / nodes its own instance_node elements name. The text MeshLab's reader reads from an element is its first child that is not
// / blank text, & nothing where that child is an element. Text is plain where it holds no byte past ASCII.
// / The function is longer than most, so its first return value is its sanity check.
function gateDaeCollect($daeDocument) {
  // / Set variables.
  global $EnableMemoryProtection, $GateDaeSources;
  $CollectionIsDone = FALSE;
  $CollectionProblem = '';
  $NodeEdges = $GeometryList = $PrimitiveList = array();
  $walkNode = $finishedNode = $textNode = NULL;
  $openElements = $parentEntry = $leftEntry = $idsSeen = $nodeIds = $nodeLinks = $nodeLink = array();
  $tagName = $elementId = $valueText = $openSourceId = $semanticName = $offsetText = '';
  $openSource = $openGeometry = $openPrimitive = $openVertices = -1;
  $nodeCount = $factsHeld = $factsAllowed = $nodePlace = $paramCount = 0;
  $textIsPlain = $isFirstVertices = $sourceHasValues = $sourceHasAccessor = FALSE;
  $factsAllowed = intdiv(gateReadBudget(), 1024);
  $walkNode = ($daeDocument instanceof DOMDocument ? $daeDocument->documentElement : NULL);
  while ($walkNode !== NULL && $CollectionProblem === '') {
    if ($walkNode->nodeType === XML_ELEMENT_NODE) {
      $tagName = (string)$walkNode->nodeName;
      $parentEntry = ($openElements === array() ? array('', -1, FALSE) : $openElements[count($openElements) - 1]);
      $nodePlace = -1;
      $isFirstVertices = FALSE;
      $elementId = '';
      // / The last element's text is shredded before the next is read, because it can be most of the document.
      if ($valueText !== '') redeclare($valueText, '');
      $textIsPlain = TRUE;
      // / An element whose text is read has it read now, from its own children.
      if (($tagName === 'float_array' && $openSource >= 0 && !$sourceHasValues) or ($tagName === 'p' && $openPrimitive >= 0 && !$PrimitiveList[$openPrimitive]['HasList']) or ($tagName === 'vcount' && $openPrimitive >= 0 && !$PrimitiveList[$openPrimitive]['HasCounts']) or (in_array($tagName, array('translate', 'rotate', 'matrix'), TRUE) && $parentEntry[0] === 'node')) {
        $textNode = $walkNode->firstChild;
        while ($textNode !== NULL && $textNode->nodeType === XML_TEXT_NODE && trim((string)$textNode->nodeValue, " \t\n\r\x0B\x0C") === '') $textNode = $textNode->nextSibling;
        if ($textNode !== NULL && $textNode->nodeType !== XML_ELEMENT_NODE) $valueText = (string)$textNode->nodeValue;
        $textIsPlain = (preg_match('/[\x80-\xFF]/', $valueText) !== 1); }
      // / Every element MeshLab's reader looks up by id is counted, & no two of one kind may share an id.
      if (in_array($tagName, array('source', 'geometry', 'controller', 'visual_scene', 'node'), TRUE)) {
        $factsHeld++;
        $elementId = (string)$walkNode->getAttribute('id');
        if ($elementId !== '' && isset($idsSeen[$tagName][$elementId])) $CollectionProblem = 'two of its '.array('source' => 'sources', 'geometry' => 'geometries', 'controller' => 'controllers', 'visual_scene' => 'visual scenes', 'node' => 'nodes')[$tagName].' share an id';
        else if ($elementId !== '') $idsSeen[$tagName][$elementId] = TRUE; }
      if ($CollectionProblem !== '') continue;
      if ($tagName === 'source') {
        if ($openSource >= 0) $CollectionProblem = 'one of its sources holds another source';
        $openSource = 1;
        $openSourceId = (($elementId !== '' && !isset($GateDaeSources[$elementId])) ? $elementId : '');
        if ($openSourceId !== '') $GateDaeSources[$openSourceId] = array(0, -1, 0);
        $sourceHasValues = $sourceHasAccessor = FALSE; }
      else if ($tagName === 'float_array' && $openSource >= 0 && !$sourceHasValues) {
        $sourceHasValues = TRUE;
        if ($openSourceId !== '') $GateDaeSources[$openSourceId][0] = ($textIsPlain ? (int)preg_match_all('/[^ \t\n\r\x0B\x0C]+/', $valueText) : -1); }
      else if ($tagName === 'accessor' && $openSource >= 0 && !$sourceHasAccessor) {
        $sourceHasAccessor = TRUE;
        $paramCount = 0;
        for ($textNode = $walkNode->firstChild; $textNode !== NULL; $textNode = $textNode->nextSibling) if (($textNode->nodeType !== XML_TEXT_NODE && $textNode->nodeType !== XML_CDATA_SECTION_NODE) or trim((string)$textNode->nodeValue, " \t\n\r\x0B\x0C") !== '') $paramCount++;
        if ($openSourceId !== '') $GateDaeSources[$openSourceId] = array($GateDaeSources[$openSourceId][0], (preg_match('/^\+?\d{1,9}$/D', (string)$walkNode->getAttribute('stride')) === 1 ? (int)$walkNode->getAttribute('stride') : 0), $paramCount); }
      // / A node's edges are its child nodes & the nodes its instance_node elements name, & its transforms hold what MeshLab reads.
      else if ($tagName === 'node') {
        $nodePlace = $nodeCount++;
        $NodeEdges[$nodePlace] = array();
        if ($elementId !== '' && !isset($nodeIds[$elementId])) $nodeIds[$elementId] = $nodePlace;
        if ($parentEntry[0] === 'node') $NodeEdges[$parentEntry[1]][] = $nodePlace; }
      else if ($tagName === 'instance_node' && $parentEntry[0] === 'node') {
        $factsHeld++;
        $nodeLinks[] = array($parentEntry[1], (string)substr((string)$walkNode->getAttribute('url'), 1)); }
      else if (in_array($tagName, array('translate', 'rotate', 'matrix'), TRUE) && $parentEntry[0] === 'node') {
        if (!$textIsPlain or (int)preg_match_all('/[^ \t\n\r\x0B\x0C]+/', $valueText) !== array('translate' => 3, 'rotate' => 4, 'matrix' => 16)[$tagName]) $CollectionProblem = 'a node\'s '.$tagName.' does not hold the '.array('translate' => 3, 'rotate' => 4, 'matrix' => 16)[$tagName].' plain numbers MeshLab reads from it'; }
      // / A geometry's mesh, its vertices & the inputs of its first vertices element.
      else if ($tagName === 'geometry') {
        if ($openGeometry >= 0) $CollectionProblem = 'a geometry holds another geometry';
        $openGeometry = count($GeometryList);
        $GeometryList[] = array('HasMesh' => FALSE, 'Vertices' => 0, 'Inputs' => array(), 'HasTriangles' => FALSE, 'FirstPolylist' => -1, 'Primitives' => array()); }
      else if ($tagName === 'mesh' && $openGeometry >= 0) $GeometryList[$openGeometry]['HasMesh'] = TRUE;
      else if ($tagName === 'vertices' && $openGeometry >= 0) {
        $GeometryList[$openGeometry]['Vertices']++;
        if ($GeometryList[$openGeometry]['Vertices'] === 1) {
          $isFirstVertices = TRUE;
          $openVertices = $openGeometry; } }
      else if ($tagName === 'input') {
        $semanticName = (string)$walkNode->getAttribute('semantic');
        if ($openVertices >= 0 && in_array($semanticName, array('POSITION', 'NORMAL', 'TEXCOORD', 'COLOR'), TRUE) && !isset($GeometryList[$openVertices]['Inputs'][$semanticName])) $GeometryList[$openVertices]['Inputs'][$semanticName] = (string)$walkNode->getAttribute('source');
        if ($openPrimitive >= 0) {
          $offsetText = (string)$walkNode->getAttribute('offset');
          $PrimitiveList[$openPrimitive]['Inputs']++;
          if ($walkNode->hasAttribute('offset') && preg_match('/^\+?\d{1,4}$/D', $offsetText) !== 1) $PrimitiveList[$openPrimitive]['OffsetIsBad'] = TRUE;
          $PrimitiveList[$openPrimitive]['HighestOffset'] = max($PrimitiveList[$openPrimitive]['HighestOffset'], ($walkNode->hasAttribute('offset') ? (int)$offsetText : -1));
          if (in_array($semanticName, array('NORMAL', 'COLOR', 'TEXCOORD'), TRUE) && !isset($PrimitiveList[$openPrimitive]['Firsts'][$semanticName])) $PrimitiveList[$openPrimitive]['Firsts'][$semanticName] = array((string)$walkNode->getAttribute('source'), (int)$offsetText); } }
      // / A geometry's triangles & polylists, each with its first p & its first vcount.
      else if (($tagName === 'triangles' or $tagName === 'polylist') && $openGeometry >= 0) {
        $factsHeld++;
        if ($openPrimitive >= 0) $CollectionProblem = 'a primitive holds another primitive';
        $openPrimitive = count($PrimitiveList);
        $PrimitiveList[] = array('Kind' => $tagName, 'Count' => trim((string)$walkNode->getAttribute('count')), 'Inputs' => 0, 'HighestOffset' => -1, 'OffsetIsBad' => FALSE, 'Firsts' => array(),
          'HasList' => FALSE, 'Text' => '', 'TextIsPlain' => TRUE, 'HasCounts' => FALSE, 'Counts' => array(TRUE, 0, -1, 0, TRUE), 'CountsArePlain' => TRUE);
        $GeometryList[$openGeometry]['Primitives'][] = $openPrimitive;
        if ($tagName === 'triangles') $GeometryList[$openGeometry]['HasTriangles'] = TRUE;
        else if ($GeometryList[$openGeometry]['FirstPolylist'] < 0) $GeometryList[$openGeometry]['FirstPolylist'] = $openPrimitive; }
      else if ($tagName === 'p' && $openPrimitive >= 0 && !$PrimitiveList[$openPrimitive]['HasList']) {
        $PrimitiveList[$openPrimitive]['HasList'] = TRUE;
        $PrimitiveList[$openPrimitive]['Text'] = $valueText;
        $PrimitiveList[$openPrimitive]['TextIsPlain'] = $textIsPlain; }
      else if ($tagName === 'vcount' && $openPrimitive >= 0 && !$PrimitiveList[$openPrimitive]['HasCounts']) {
        $PrimitiveList[$openPrimitive]['HasCounts'] = TRUE;
        $PrimitiveList[$openPrimitive]['Counts'] = gateDaeReadCounts($valueText);
        $PrimitiveList[$openPrimitive]['CountsArePlain'] = $textIsPlain; }
      $openElements[] = array($tagName, $nodePlace, $isFirstVertices);
      if ($CollectionProblem === '' && count($openElements) > 256) $CollectionProblem = 'its elements are nested more than 256 deep';
      else if ($CollectionProblem === '' && $factsHeld > $factsAllowed) $CollectionProblem = 'it holds more than '.$factsAllowed.' nodes, sources, geometries & primitives, & this request has room to judge no more';
      // / An element with children is walked into.
      if ($CollectionProblem === '' && $walkNode->firstChild !== NULL) {
        $walkNode = $walkNode->firstChild;
        continue; } }
    // / A node with no children is finished, & so is each parent the walk climbs back to from its last child. An element is left as
    // / it is finished, & the walk goes on from the next sibling of the last node finished.
    $finishedNode = $walkNode;
    $walkNode = NULL;
    while ($finishedNode !== NULL && $CollectionProblem === '') {
      if ($finishedNode->nodeType === XML_ELEMENT_NODE) {
        $leftEntry = array_pop($openElements);
        if ($leftEntry[0] === 'source') $openSource = -1;
        else if ($leftEntry[0] === 'geometry') $openGeometry = $openVertices = -1;
        else if ($leftEntry[0] === 'triangles' or $leftEntry[0] === 'polylist') $openPrimitive = -1;
        else if ($leftEntry[2]) $openVertices = -1; }
      if ($finishedNode->nextSibling !== NULL) {
        $walkNode = $finishedNode->nextSibling;
        $finishedNode = NULL; }
      else {
        $finishedNode = $finishedNode->parentNode;
        if (!($finishedNode instanceof DOMElement)) $finishedNode = NULL; } } }
  // / The nodes an instance_node names are known once every node is.
  foreach ($nodeLinks as $nodeLink) if (isset($nodeIds[$nodeLink[1]])) $NodeEdges[$nodeLink[0]][] = $nodeIds[$nodeLink[1]];
  if ($CollectionProblem === '') $CollectionIsDone = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / The three lists are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $walkNode, $finishedNode, $textNode, $openElements, $parentEntry, $leftEntry, $idsSeen, $nodeIds, $nodeLinks, $nodeLink, $tagName, $elementId, $valueText, $openSourceId, $semanticName, $offsetText, $openSource, $openGeometry, $openPrimitive, $openVertices, $nodeCount, $factsHeld, $factsAllowed, $nodePlace, $paramCount, $textIsPlain, $isFirstVertices, $sourceHasValues, $sourceHasAccessor, $daeDocument);
  return array($CollectionIsDone, $CollectionProblem, $NodeEdges, $GeometryList, $PrimitiveList); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The DAE gate program's entry point. A function to check a Collada document before MeshLab's reader opens it, from v5.1.6.
// / Accepts the staged dae & the path a copy would be written to, which this program never uses, in that order.
// / Returns the verdict & its reason, in that order. The verdict is pass or refuse, or unable where the document could not be read
// / or PHP's XML extension is missing.
// / The document is read by gateReadXml() & walked by gateDaeCollect(), & let go before the rest is judged. No node may hold itself,
// / through its own nodes or the nodes its instance_node elements name. Each geometry is judged by gateDaeJudgeGeometry(), & each of
// / its primitives after it by gateDaeJudgePrimitive(), in the order the document gives them.
// / The function is longer than most, so its first return value is its sanity check.
function gateDaeModel($stagedPath, $copyPath) {
  // / Set variables.
  global $EnableMemoryProtection, $GateDaeSources;
  $GateVerdict = 'refuse';
  $GateReason = '';
  $daeDocument = NULL;
  $documentIsJudged = $collectionIsDone = $geometryIsSound = $primitiveIsSound = $polylistsAsTriangles = $meshIsRead = FALSE;
  $GateDaeSources = array();
  $nodeEdges = $geometryList = $primitiveList = $geometryFacts = $nodeStates = $graphStack = array();
  $nodePlace = $edgePlace = $targetPlace = $vertexTotal = $primitivePlace = 0;
  list ($daeDocument, $GateReason, $documentIsJudged) = gateReadXml($stagedPath);
  if (!$documentIsJudged) $GateVerdict = 'unable';
  if ($daeDocument !== NULL && $GateReason === '') list ($collectionIsDone, $GateReason, $nodeEdges, $geometryList, $primitiveList) = gateDaeCollect($daeDocument);
  // / The document is let go, because nothing below reads it, & libxml holds its tree outside PHP's memory limit.
  redeclare($daeDocument, NULL);
  // / The nodes are walked depth first, & a node met again while it is still being walked holds itself.
  $nodeStates = array_fill(0, count($nodeEdges), 0);
  foreach (array_keys($nodeEdges) as $nodePlace) {
    if ($GateReason !== '' or $nodeStates[$nodePlace] !== 0) continue;
    $graphStack = array(array($nodePlace, 0));
    $nodeStates[$nodePlace] = 1;
    while ($GateReason === '' && $graphStack !== array()) {
      list ($targetPlace, $edgePlace) = $graphStack[count($graphStack) - 1];
      if (!isset($nodeEdges[$targetPlace][$edgePlace])) {
        $nodeStates[$targetPlace] = 2;
        array_pop($graphStack);
        continue; }
      $graphStack[count($graphStack) - 1][1] = $edgePlace + 1;
      $targetPlace = $nodeEdges[$targetPlace][$edgePlace];
      if ($nodeStates[$targetPlace] === 1) $GateReason = 'one of its nodes holds itself';
      else if ($nodeStates[$targetPlace] === 0) {
        $nodeStates[$targetPlace] = 1;
        $graphStack[] = array($targetPlace, 0); } } }
  // / Each geometry is judged, & then each of its primitives, as MeshLab's reader reads them.
  foreach ($geometryList as $geometryFacts) {
    if ($GateReason !== '') break;
    list ($geometryIsSound, $GateReason, $vertexTotal, $polylistsAsTriangles, $meshIsRead) = gateDaeJudgeGeometry($geometryFacts, ($geometryFacts['FirstPolylist'] < 0 or $primitiveList[$geometryFacts['FirstPolylist']]['Counts'][4]));
    if ($meshIsRead) foreach ($geometryFacts['Primitives'] as $primitivePlace) if ($GateReason === '') list ($primitiveIsSound, $GateReason) = gateDaeJudgePrimitive($primitiveList[$primitivePlace], ($primitiveList[$primitivePlace]['Kind'] === 'triangles' or $polylistsAsTriangles), $vertexTotal); }
  if ($documentIsJudged && $GateReason === '') $GateVerdict = 'pass';
  // / The sources are let go, because nothing reads them once the document is judged.
  redeclare($GateDaeSources, array());
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $daeDocument, $documentIsJudged, $collectionIsDone, $geometryIsSound, $primitiveIsSound, $polylistsAsTriangles, $meshIsRead, $nodeEdges, $geometryList, $primitiveList, $geometryFacts, $nodeStates, $graphStack, $nodePlace, $edgePlace, $targetPlace, $vertexTotal, $primitivePlace, $stagedPath, $copyPath);
  return array($GateVerdict, $GateReason); }
// / -----------------------------------------------------------------------------------
?>
