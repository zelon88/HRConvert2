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
// / The glTF gate program, which the Gate Core runs on a gltf or a glb before a pipeline that names it opens the file. It converts nothing.
// / A glTF names its buffers & images by uri, & a reader opens what a uri names & reads it into the model it makes, so a buffer must
// / be held in the glTF itself, as a data URI, & an image must be that or a plain file name, which finds nothing beside a glTF alone
// / in its folder. A glb's header & chunk lengths must each end inside the file.
// / It reads a glTF as Assimp does.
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
// / getAcceptedGatePrograms(). It judges gltf & glb, by gateGltfModel(), & never rewrites a file.
$GateProgramVersion = 'v5.1.6';
$GateProgramFormats = array('gltf', 'glb');
$GateProgramEntryPoint = 'gateGltfModel';
$GateProgramRewrites = FALSE;
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to say what is unsafe about the uri a glTF gives one buffer or one image, from v5.1.6.
// / Accepts the uri's first 512 bytes, whether the uri is longer than that & whether it is a buffer's, in that order.
// / Returns what is wrong with it, which is empty where nothing is.
// / A data URI holds what it names. Its header, everything before its first comma, must be shorter than 128 bytes, because a longer
// / one reaches a read outside the header's buffer in an Assimp without pull request #7029, CVE-2026-129478.
// / Its header must end ;base64, which is how a glTF writer writes one, because a reader may read any other as a path.
// / A buffer must be a data URI, because a buffer is the geometry & one named by a path is read from that path into the model made.
// / An image may also be a plain file name, which finds nothing beside a model alone in its folder.
// / Assimp reads a uri as a data URI where it begins with data: in lower case, & as a path otherwise, so only that spelling is one.
function gateGltfUnsafeUri($uriHead, $uriIsLonger, $uriIsBuffer) {
  // / Set variables.
  global $EnableMemoryProtection;
  $UnsafeReason = '';
  $commaAt = FALSE;
  if (strncmp((string)$uriHead, 'data:', 5) === 0) {
    $commaAt = strpos((string)$uriHead, ',');
    if ($commaAt === FALSE or $commaAt >= 128) $UnsafeReason = 'a data URI whose header is 128 bytes or longer';
    // / The shortest that is base64 is data:;base64, whose comma is its thirteenth byte.
    else if ($commaAt < 12 or substr((string)$uriHead, $commaAt - 7, 7) !== ';base64') $UnsafeReason = 'a data URI that is not base64'; }
  else if ($uriIsBuffer) $UnsafeReason = 'named by a path, where a buffer must be held in a data URI';
  else if ($uriIsLonger) $UnsafeReason = 'named by a path longer than 512 bytes';
  else if (!gatePlainName($uriHead)) $UnsafeReason = 'named by a path, where an image must be a data URI or a plain file name';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $commaAt, $uriHead, $uriIsLonger, $uriIsBuffer);
  return $UnsafeReason; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The glTF gate program's entry point. A function to judge what a glTF names outside itself, from v5.1.6.
// / Accepts the staged gltf or glb & the path a copy would be written to, which this program never uses, in that order.
// / Returns the verdict & its reason, in that order. The verdict is pass or refuse, or unable where the file could not be read.
// / A glb's header must say glTF 2, & its length, its JSON's & its binary chunk's must each end inside the file, because Assimp trusts
// / the length of the chunk it reads. Each buffer & each image is judged by gateGltfUnsafeUri(). A glb's first buffer may name
// / nothing, because it is the glb's own binary chunk.
// / The JSON is read whole by gateReadJson(), which refuses a key named twice in one object, & one larger than gateReadBudget() is
// / refused. A glb keeps its geometry outside its JSON, so it converts at any size.
// / The function is longer than most, so its first return value is its sanity check.
function gateGltfModel($stagedPath, $copyPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $GateVerdict = 'refuse';
  $GateReason = '';
  $fileSize = $jsonOffset = $jsonLength = $chunkEnd = $readBudget = $entryIndex = 0;
  $modelExtension = $glbHeader = $chunkHeader = $jsonText = $collectionName = $uriReason = '';
  $headerValues = $chunkValues = array();
  $gltfRoot = $entryValue = NULL;
  $fileIsRead = FALSE;
  $modelExtension = strtolower(pathinfo((string)$stagedPath, PATHINFO_EXTENSION));
  clearstatcache(TRUE, (string)$stagedPath);
  $fileIsRead = (is_file((string)$stagedPath) && is_readable((string)$stagedPath));
  $fileSize = (int)@filesize((string)$stagedPath);
  if (!$fileIsRead) {
    $GateVerdict = 'unable';
    $GateReason = 'it could not be read'; }
  else if ($modelExtension !== 'glb') $jsonLength = $fileSize;
  else {
    $glbHeader = (string)@file_get_contents((string)$stagedPath, FALSE, NULL, 0, 20);
    if (strlen($glbHeader) === 20) $headerValues = unpack('a4Magic/VVersion/VLength/VJsonLength/a4JsonType', $glbHeader);
    if (strlen($glbHeader) !== 20 or !is_array($headerValues)) $GateReason = 'it is shorter than the header a glb begins with';
    else if ($headerValues['Magic'] !== 'glTF') $GateReason = 'it does not begin with glTF, as a glb does';
    else if ((int)$headerValues['Version'] !== 2) $GateReason = 'its header says glTF '.(int)$headerValues['Version'].', & only glTF 2 is read';
    else if ((int)$headerValues['Length'] < 20 or (int)$headerValues['Length'] > $fileSize) $GateReason = 'its header says it is '.(int)$headerValues['Length'].' bytes long, & it is '.$fileSize;
    else if ($headerValues['JsonType'] !== 'JSON') $GateReason = 'its first chunk is not its JSON';
    else if ((int)$headerValues['JsonLength'] < 2 or 20 + (int)$headerValues['JsonLength'] > (int)$headerValues['Length']) $GateReason = 'its JSON chunk ends past the end its header gives';
    else {
      $jsonOffset = 20;
      $jsonLength = (int)$headerValues['JsonLength'];
      $chunkEnd = 20 + $jsonLength;
      if ((int)$headerValues['Length'] - $chunkEnd >= 8) {
        $chunkHeader = (string)@file_get_contents((string)$stagedPath, FALSE, NULL, $chunkEnd, 8);
        if (strlen($chunkHeader) === 8) $chunkValues = unpack('VChunkLength/a4ChunkType', $chunkHeader);
        if (strlen($chunkHeader) !== 8 or !is_array($chunkValues) or $chunkEnd + 8 + (int)$chunkValues['ChunkLength'] > (int)$headerValues['Length']) $GateReason = 'its binary chunk ends past the end its header gives'; }
      else if ((int)$headerValues['Length'] !== $chunkEnd) $GateReason = 'it ends part way through the header of a chunk'; } }
  if ($fileIsRead && $GateReason === '') {
    $readBudget = gateReadBudget();
    if ($jsonLength > $readBudget) $GateReason = 'its JSON is '.round($jsonLength / 1048576, 1).' MiB, & this request has room to read '.round($readBudget / 1048576, 1).' MiB of it';
    else {
      $jsonText = (string)@file_get_contents((string)$stagedPath, FALSE, NULL, $jsonOffset, $jsonLength);
      if (strlen($jsonText) !== $jsonLength) $GateReason = 'its JSON could not be read';
      else list ($gltfRoot, $GateReason) = gateReadJson($jsonText);
      if ($GateReason === '') {
        foreach (array('buffers', 'images') as $collectionName) {
          if ($GateReason !== '' or !isset($gltfRoot->$collectionName)) continue;
          if (!is_array($gltfRoot->$collectionName)) $GateReason = 'its '.$collectionName.' are not a list';
          else foreach ($gltfRoot->$collectionName as $entryIndex => $entryValue) {
            if ($GateReason !== '') break;
            if (!is_object($entryValue)) $GateReason = substr($collectionName, 0, -1).' '.$entryIndex.' is not an object';
            // / A buffer naming nothing is a glb's own binary chunk, which only the glb's first buffer may be.
            else if (!isset($entryValue->uri)) {
              if ($collectionName === 'buffers' && !($entryIndex === 0 && $modelExtension === 'glb')) $GateReason = 'buffer '.$entryIndex.' names nothing to read'; }
            else if (!is_string($entryValue->uri)) $GateReason = substr($collectionName, 0, -1).' '.$entryIndex.' gives a uri that is not text';
            else {
              $uriReason = gateGltfUnsafeUri(substr($entryValue->uri, 0, 512), (strlen($entryValue->uri) > 512), ($collectionName === 'buffers'));
              if ($uriReason !== '') $GateReason = substr($collectionName, 0, -1).' '.$entryIndex.' is '.$uriReason; } } }
        if ($GateReason === '') $GateVerdict = 'pass'; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fileSize, $jsonOffset, $jsonLength, $chunkEnd, $readBudget, $entryIndex, $modelExtension, $glbHeader, $chunkHeader, $jsonText, $collectionName, $uriReason, $headerValues, $chunkValues, $gltfRoot, $entryValue, $fileIsRead, $stagedPath, $copyPath);
  return array($GateVerdict, $GateReason); }
// / -----------------------------------------------------------------------------------
?>
