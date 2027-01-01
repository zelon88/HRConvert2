<?php
// HRProprietary Engine, from v5.1.0ur. The suite of the Gate Core, which judges what a file holds before the pipeline that
// will read it opens it, & of the Pipeline Core's side of the gate.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_gate-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// The Gate Core is loaded from the tree exactly as the tree has it. Its blocks read files this suite writes beneath its scratch folder,
// each made to sit at the edge of a rule. Gate programs made up for the check are written into a tree of their own, so what a program
// declares, how one is loaded, refused & reported, & what gateUpload() does with each verdict are tested without an application's own
// programs. The Pipeline Core's readPipelineGates() & judgeInputAtGate() are lifted out of the tree, & runConversion() into a namespace
// where a stand-in loads each candidate & records what it is handed.
// An application's own gate programs are its own suites' to test. HRConvert2's judge seven model formats, & its own gate suite holds
// each to every rule it has.
//
// It writes only beneath its scratch folder, & removes nothing there but the folders the Gate Core makes & takes away itself.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
if (!is_file($tree.'/Resources/Engine/Cores/gateCore.php')) testStop($tree.' holds no Resources/Engine/Cores/gateCore.php, so there is no Gate Core to test.');

// What the kernel & the Engine would have set before any function here ran. Memory protection is on, & every activity is logged, as an
// application ships, because purgeSensitiveMemory() writes a line for each object it drops & a block must not flood the log with them.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$CoreLoaded = TRUE;
$InstLoc = $tree;
$TestLog = array();
$Pipelines = array();

// Empties the log the test library keeps & hands back what it held.
function takeLog() { global $TestLog; $held = $TestLog; $TestLog = array(); return $held; }
// Says whether what the log held has a line of one tier with exactly this text.
function logHas($held, $tier, $text) { return in_array(($tier === 'LOG' ? 'Op-Act: ' : 'WARNING!!! ').$text, $held, TRUE); }
// Hands back the text of each warning the log held, in order.
function warningsIn($held) { $found = array(); foreach ($held as $entry) if (strpos($entry, 'WARNING!!! ') === 0) $found[] = substr($entry, 11); return $found; }
// Counts the lines purgeSensitiveMemory() wrote for objects it dropped, however it words one.
function purgeLinesIn($held) { $count = 0; foreach ($held as $entry) if (strpos($entry, 'Op-Act: Dropped ') === 0) $count++; return $count; }
// Sets PHP's memory limit, & stops the suite where it could not be set.
function setMemoryLimit($limitText) { if (ini_set('memory_limit', $limitText) === FALSE) testStop('memory_limit could not be set to '.$limitText.'.'); }
// Says whether a reason is a phrase a warning can carry: printable, one line & of a sensible length.
function reasonIsPrintable($reason) { return (is_string($reason) && strlen($reason) <= 400 && preg_match('/^[\x20-\x7E]*$/D', $reason) === 1); }
// Runs a second PHP & hands back its exit status & everything it printed. The command is a list, so no shell reads it.
function runSecondPhp($arguments) { return runCommand(array_merge(array(PHP_BINARY), $arguments)); }
// Writes a file beneath the scratch folder whole, making the folder it goes in.
function scratchFile($relativePath, $fileContents) {
  $filePath = scratchPath($relativePath);
  makeFolder(dirname($filePath), 0755);
  return writeScratchFile($filePath, $fileContents, 0644); }
// Gives one chunk laid out as a 3DS file lays one out, a two byte identifier & a four byte length that counts its own header.
function chunk3ds($chunkId, $chunkData) { return pack('vV', $chunkId, 6 + strlen($chunkData)).$chunkData; }

setMemoryLimit('512M');
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('purgeSensitiveMemory', 'redeclare', 'getChildFunction', 'sanitize', 'sanitizeString'), array());
liftFunctions($tree.'/Resources/Engine/engine.php', array('cleanFiles', 'cleanFolderTree', 'is_dir_empty'), array('unlink', 'rmdir'));
liftFunctions($tree.'/Resources/Engine/Cores/pipelineCore.php', array('filterAllowlist', 'readPipelineGates', 'judgeInputAtGate'), array());
liftFunctionsInto('NoGate', $tree.'/Resources/Engine/Cores/pipelineCore.php', array('judgeInputAtGate'), array());
// The count of how a job's work ended is the Pipeline Core's own, from v5.1.8. Nobody is told here which pipeline runs.
liftFunctions($tree.'/Resources/Engine/Cores/pipelineCore.php', functionsHeld($tree.'/Resources/Engine/Cores/pipelineCore.php', array('countJobOutcome')), array());
$JobOutcomes = array();
function nameRunningJob($pipelineName) { return TRUE; }
require $tree.'/Resources/Engine/Cores/gateCore.php';


// Part 1. The Gate Core's version & its guard.
check('1.1 the Gate Core carries a version, with any lineage mark it may carry', isset($GateCoreVersion) && preg_match('/^v\d+\.\d+\.\d+(r|ur)?$/D', (string)$GateCoreVersion) === 1, (string)($GateCoreVersion ?? ''));
list ($exitStatus, $printed) = runSecondPhp(array('-r', 'require $argv[1];', $tree.'/Resources/Engine/Cores/gateCore.php'));
check('1.2 the Gate Core loaded directly says so & stops', strpos($printed, 'ERROR!!! Engine-35000, A core component cannot be loaded directly!') !== FALSE && strpos($printed, 'GateCoreVersion') === FALSE, $printed);


// Part 2. The blocks, each alone.
// gateReadBytes()
$bytesPath = scratchFile('blocks/bytes.bin', '0123456789');
$handle = fopen($bytesPath, 'rb');
check('2.1 gateReadBytes() reads an exact run', gateReadBytes($handle, 2, 3) === '234');
check('2.2 gateReadBytes() reads to the very end', gateReadBytes($handle, 8, 2) === '89');
check('2.3 gateReadBytes() refuses a run past the end', gateReadBytes($handle, 8, 3) === FALSE);
check('2.4 gateReadBytes() reads nothing at the end', gateReadBytes($handle, 10, 0) === '');
check('2.5 gateReadBytes() refuses a negative offset', gateReadBytes($handle, -1, 1) === FALSE);
check('2.6 gateReadBytes() refuses a negative count', gateReadBytes($handle, 0, -1) === FALSE);
check('2.7 gateReadBytes() refuses something that is not a handle', gateReadBytes('not a handle', 0, 1) === FALSE);
fclose($handle);
$largePath = scratchFile('blocks/large.bin', str_repeat('a', 1048570).'0123456789ABCDEFGHIJ'.str_repeat('b', 2097152));
$handle = fopen($largePath, 'rb');
check('2.8 gateReadBytes() reads a run across a megabyte', gateReadBytes($handle, 1048570, 20) === '0123456789ABCDEFGHIJ');
check('2.9 gateReadBytes() reads three megabytes whole', strlen((string)gateReadBytes($handle, 0, 3145742)) === 3145742);
fclose($handle);
// gateNextLine()
$handle = fopen(scratchFile('blocks/lines.txt', "abc\nabcde\nabcdef\nab"), 'rb');
check('2.10 gateNextLine() reads a line & its newline', gateNextLine($handle, 5) === array('abc', 'newline'));
check('2.11 gateNextLine() reads a line exactly as long as the limit', gateNextLine($handle, 5) === array('abcde', 'newline'));
check('2.12 gateNextLine() says a longer line is long', gateNextLine($handle, 5) === array('abcdef', 'long'));
gateNextLine($handle, 5);
check('2.13 gateNextLine() says the end of the file ended a line', gateNextLine($handle, 5) === array('ab', 'end'));
check('2.14 gateNextLine() says nothing was left', gateNextLine($handle, 5) === array('', 'none'));
fclose($handle);
// gatePlainName()
foreach (array('model.mtl', '', 'a b.png', 'a..b', '...', 'x%41') as $plainName) check('2.15 gatePlainName() passes '.json_encode($plainName), gatePlainName($plainName) === TRUE);
foreach (array('.', '..', 'a/b', '/etc/x', 'a\\b', 'c:x', 'http://x/y', "a\0b", '%2e%2e', '%2E', 'a%2fb', 'a%5cb', '%3a', '%00') as $pathName) check('2.16 gatePlainName() refuses '.json_encode($pathName), gatePlainName($pathName) === FALSE);
// gateReadBudget()
setMemoryLimit('512M');
$expected = intdiv(536870912 - memory_get_usage(TRUE), 4);
check('2.17 gateReadBudget() is a quarter of what memory_limit leaves', abs(gateReadBudget() - $expected) <= 2097152, gateReadBudget().' & '.$expected);
setMemoryLimit('-1');
check('2.18 gateReadBudget() is 256 MiB where PHP sets no limit', gateReadBudget() === 268435456);
setMemoryLimit('1G');
check('2.19 gateReadBudget() reads a limit in G', abs(gateReadBudget() - intdiv(1073741824 - memory_get_usage(TRUE), 4)) <= 2097152);
setMemoryLimit('393216K');
check('2.20 gateReadBudget() reads a limit in K', abs(gateReadBudget() - intdiv(402653184 - memory_get_usage(TRUE), 4)) <= 2097152);
setMemoryLimit('512M');
// gateCountJsonKeys()
check('2.21 gateCountJsonKeys() counts every key at every depth', gateCountJsonKeys(json_decode('{"a":1,"b":{"c":[{"d":1},{"e":2,"f":3}],"g":[]}}')) === 7);
check('2.22 gateCountJsonKeys() counts none in a list of numbers', gateCountJsonKeys(json_decode('[1,2,3]')) === 0);
$deepValue = json_decode(str_repeat('[', 60).implode(',', range(1, 20000)).str_repeat(']', 60));
takeLog();
$startedAt = microtime(TRUE);
$keyCount = gateCountJsonKeys($deepValue);
$tookSeconds = microtime(TRUE) - $startedAt;
check('2.23 gateCountJsonKeys() takes 20,000 numbers 60 lists deep in under 0.2 s', $keyCount === 0 && $tookSeconds < 0.2, round($tookSeconds, 3).' s');
check('2.24 gateCountJsonKeys() writes no line for each list', purgeLinesIn(takeLog()) <= 3);
$manyObjects = json_decode('['.implode(',', array_fill(0, 2000, '{"a":{"b":1}}')).']');
takeLog();
check('2.25 gateCountJsonKeys() counts 4,000 keys in 4,000 objects', gateCountJsonKeys($manyObjects) === 4000);
check('2.26 gateCountJsonKeys() writes no line for each object', purgeLinesIn(takeLog()) <= 3);
unset($deepValue, $manyObjects);
// gateReadJson()
check('2.27 gateReadJson() refuses a key named twice in one object', gateReadJson('{"a":1,"a":2}') === array(NULL, 'its JSON names a key twice in one object, & a reader may read the first where PHP reads the last'));
check('2.28 gateReadJson() passes one key named in two objects', gateReadJson('{"a":{"x":1},"b":{"x":2}}')[1] === '');
check('2.29 gateReadJson() reads a key holding a quote it escapes', gateReadJson('{"a\\"":1,"b":"x\\":y"}')[1] === '');
check('2.30 gateReadJson() reads a key ending in an escaped backslash', gateReadJson('{"a\\\\":1,"a":2}')[1] === '');
check('2.31 gateReadJson() refuses a list', gateReadJson('[1,2]') === array(NULL, 'its JSON is not an object'));
check('2.32 gateReadJson() refuses what is not JSON, in PHP\'s words', gateReadJson('{"a":') === array(NULL, 'its JSON could not be read, because of syntax error'));
check('2.33 gateReadJson() passes what it read, with each object an object', is_object(gateReadJson('{"a":{"b":1}}')[0]->a));
setMemoryLimit('64M');
$heavyJson = '{"a":['.str_repeat('0,', 400000).'0]}';
list ($jsonValue, $jsonProblem) = gateReadJson($heavyJson);
check('2.34 gateReadJson() refuses JSON that would take more than the budget once decoded', $jsonValue === NULL && preg_match('/^its JSON would take about [0-9.]+ MiB once read, & this request has room for [0-9.]+ MiB$/D', $jsonProblem) === 1, $jsonProblem);
setMemoryLimit('512M');
check('2.35 gateReadJson() reads the same JSON where the budget holds it', gateReadJson($heavyJson)[1] === '');
unset($heavyJson);
// gateReadXml()
list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchFile('blocks/sound.xml', '<?xml version="1.0"?><a><b c="1">text</b></a>'));
check('2.36 gateReadXml() reads a sound document', $xmlDocument instanceof DOMDocument && $xmlProblem === '' && $xmlIsJudged === TRUE, $xmlProblem);
foreach (array('doctype' => '<?xml version="1.0"?><!DOCTYPE a><a/>', 'lowercase doctype' => '<?xml version="1.0"?><!doctype a><a/>', 'entity' => '<?xml version="1.0"?><a><!ENTITY x "y"></a>') as $caseName => $caseText) {
  list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchFile('blocks/'.str_replace(' ', '-', $caseName).'.xml', $caseText));
  check('2.37 gateReadXml() refuses a '.$caseName.' before it parses', $xmlDocument === NULL && $xmlProblem === 'it declares a document type, which a model does not need' && $xmlIsJudged === TRUE, $xmlProblem); }
list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchFile('blocks/broken.xml', "<?xml version=\"1.0\"?>\n<a>\n<WARNING_FORGED>text</a>\n"));
check('2.38 gateReadXml() refuses a broken document with libxml\'s number & line', $xmlDocument === NULL && preg_match('/^its XML could not be read, & libxml gave error \d+ on line \d+$/D', $xmlProblem) === 1 && $xmlIsJudged === TRUE, $xmlProblem);
check('2.39 gateReadXml() quotes nothing of the document', strpos($xmlProblem, 'FORGED') === FALSE);
list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchFile('blocks/namespace.xml', '<?xml version="1.0"?><a xmlns:x="&#10;WARNING!!! a forged line"><x:b/></a>'));
check('2.40 gateReadXml() refuses a document libxml read with a warning', $xmlDocument === NULL && preg_match('/^its XML could not be read, & libxml gave error \d+ on line \d+$/D', $xmlProblem) === 1, $xmlProblem);
check('2.41 gateReadXml() writes no line a document chose', strpos($xmlProblem, 'forged') === FALSE && reasonIsPrintable($xmlProblem));
list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchPath('blocks/no-such-file.xml'));
check('2.42 gateReadXml() says it could not judge a file that is not there', $xmlDocument === NULL && $xmlProblem === 'it could not be read' && $xmlIsJudged === FALSE, $xmlProblem);
$hugeText = '<?xml version="1.0"?><a><b>'.str_repeat("0.125 0.25 0.5\r\n", 800000).'</b></a>';
list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchFile('blocks/huge.xml', $hugeText));
check('2.43 gateReadXml() reads a text longer than 10 MB in pieces, in huge mode', $xmlDocument instanceof DOMDocument && $xmlProblem === '', $xmlProblem.' at '.strlen($hugeText).' bytes');
unset($hugeText, $xmlDocument);
list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchFile('blocks/deep.xml', '<?xml version="1.0"?>'.str_repeat('<a>', 1000).str_repeat('</a>', 1000)));
check('2.44 gateReadXml() reads elements nested 1,000 deep, & leaves the depth to the program', $xmlDocument instanceof DOMDocument && $xmlProblem === '', $xmlProblem);
list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchFile('blocks/wide.xml', '<?xml version="1.0"?><a>'.str_repeat('<b/>', 650000).'</a>'));
check('2.45 gateReadXml() weighs a tree before libxml builds it, & refuses one larger than the budget', $xmlDocument === NULL && preg_match('/^it would take about [0-9.]+ MiB once read, & this request has room for [0-9.]+ MiB$/D', $xmlProblem) === 1, $xmlProblem);
list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchFile('blocks/wide-small.xml', '<?xml version="1.0"?><a>'.str_repeat('<b/>', 65000).'</a>'));
check('2.46 gateReadXml() reads the same tree where the budget holds it', $xmlProblem === '', $xmlProblem);
setMemoryLimit('64M');
list ($xmlDocument, $xmlProblem, $xmlIsJudged) = gateReadXml(scratchFile('blocks/big.xml', '<?xml version="1.0"?><a>'.str_repeat('x', 16000000).'</a>'));
check('2.47 gateReadXml() refuses a document larger than the budget, unread', $xmlDocument === NULL && preg_match('/^it is [0-9.]+ MiB, & this request has room to read [0-9.]+ MiB of it$/D', $xmlProblem) === 1 && $xmlIsJudged === TRUE, $xmlProblem);
setMemoryLimit('512M');
// PHP's XML extension is shared on most hosts, so a second PHP that reads no php.ini runs without it. Where a build has it compiled in,
// there is no PHP without it to run, & that is said rather than counted.
list ($exitStatus, $printed) = runSecondPhp(array('-n', '-r', 'echo class_exists("DOMDocument") ? "with" : "without";'));
if (trim($printed) === 'without') {
  $noXml = '$CoreLoaded = TRUE; $EnableMemoryProtection = FALSE; function purgeSensitiveMemory(...$values) { return TRUE; } require $argv[1]; var_export(gateReadXml($argv[2]));';
  list ($exitStatus, $printed) = runSecondPhp(array('-n', '-r', $noXml, $tree.'/Resources/Engine/Cores/gateCore.php', scratchPath('blocks/sound.xml')));
  check('2.48 gateReadXml() says it could not judge a document where PHP\'s XML extension is missing', strpos($printed, "'PHP\\'s XML extension, which reads it, is not installed'") !== FALSE && strpos($printed, 'false') !== FALSE, $printed); }
else fwrite(STDOUT, '      2.48 was not run, because this PHP has its XML extension compiled in, & no PHP without it can be run.'.PHP_EOL);
// gateListChunks()
$handle = fopen(scratchFile('blocks/chunks.bin', chunk3ds(0x0001, 'ab').chunk3ds(0x0002, '')), 'rb');
list ($chunksAreWhole, $chunkList, $chunkProblem) = gateListChunks($handle, 0, 14, '3ds');
check('2.49 gateListChunks() lists chunks that fill a region exactly', $chunksAreWhole === TRUE && $chunkList === array(array(1, 0, 6, 8), array(2, 8, 14, 14)) && $chunkProblem === '', json_encode($chunkList));
fclose($handle);
$chunkCases = array(
  'five-short' => array(pack('vV', 0x1234, 5).'x', 'its chunk 0x1234 at 0 says it is 5 bytes long, shorter than its own header'),
  'zero-short' => array(pack('vV', 0x1234, 0).'xxxx', 'its chunk 0x1234 at 0 says it is 0 bytes long, shorter than its own header'),
  'past' => array(pack('vV', 0x4D4D, 100).'xxxx', 'its chunk 0x4D4D at 0 says it is 100 bytes long & runs past the chunk that holds it'),
  'tail' => array(chunk3ds(0x0001, '').'abc', 'it holds 3 bytes at 6 that make no chunk'));
foreach ($chunkCases as $caseName => $caseParts) {
  $handle = fopen(scratchFile('blocks/chunk-'.$caseName.'.bin', $caseParts[0]), 'rb');
  list ($chunksAreWhole, $chunkList, $chunkProblem) = gateListChunks($handle, 0, strlen($caseParts[0]), '3ds');
  check('2.50 gateListChunks() refuses '.$caseName, $chunksAreWhole === FALSE && $chunkProblem === $caseParts[1], $chunkProblem);
  fclose($handle); }
$handle = fopen(scratchPath('blocks/chunks.bin'), 'rb');
check('2.51 gateListChunks() knows no layout but 3ds', gateListChunks($handle, 0, 14, 'riff')[2] === 'the gate knows no chunk layout called riff');
fclose($handle);
setMemoryLimit('64M');
$chunkCap = intdiv(gateReadBudget(), 512);
$handle = fopen(scratchFile('blocks/chunk-many.bin', str_repeat(chunk3ds(0x0001, ''), $chunkCap + 10)), 'rb');
list ($chunksAreWhole, $chunkList, $chunkProblem) = gateListChunks($handle, 0, 6 * ($chunkCap + 10), '3ds');
check('2.52 gateListChunks() refuses a region of more chunks than the budget has room to list', $chunksAreWhole === FALSE && preg_match('/^it holds more than \d+ chunks in one place, & this request has room to list no more$/D', $chunkProblem) === 1, $chunkProblem);
fclose($handle);
setMemoryLimit('512M');


// Part 3. What a program declares, the allowlist, loading & what -v reports, over programs made up for the check.
check('3.1 readGateDeclarations() reads all four', readGateDeclarations("\$GateProgramVersion = 'v1.2.3';\n\$GateProgramFormats = array('abc', 'de');\n\$GateProgramEntryPoint = 'fakeEntry';\n\$GateProgramRewrites = TRUE;\n") === array('v1.2.3', 'fakeEntry', array('abc', 'de'), TRUE));
check('3.2 readGateDeclarations() keeps only plain lowercase formats', readGateDeclarations("\$GateProgramFormats = array('ABC', 'a b', 'ok', 'abcdefghijklmnopq', 'ok');")[2] === array('ok'));
check('3.3 readGateDeclarations() reads no rewrite where none is declared TRUE', readGateDeclarations("\$GateProgramRewrites = FALSE;\n// \$GateProgramRewrites = TRUE\n")[3] === FALSE);
check('3.4 readGateDeclarations() reads nothing from a file that declares nothing', readGateDeclarations('<?php echo 1; ?>') === array('', '', array(), FALSE));
check('3.5 readGateDeclarations() refuses an entry point that is not a name', readGateDeclarations("\$GateProgramEntryPoint = 'a-b';")[1] === '');
$EngineAcceptedGates = array('ok.php' => 'v1.0', '../x.php' => 'v1', 'x.txt' => 'v1', 'y.php' => 'one', '.hidden.php' => 'v1');
takeLog();
check('3.6 getAcceptedGatePrograms() keeps a plain name pinned to a version', getAcceptedGatePrograms() === array('ok.php' => 'v1.0'));
$held = warningsIn(takeLog());
check('3.7 getAcceptedGatePrograms() refuses a name that is not plain', in_array('The application\'s list of accepted gate programs names ../x.php, which is not a plain name. It was refused.', $held, TRUE) && in_array('The application\'s list of accepted gate programs names x.txt, which is not a plain name. It was refused.', $held, TRUE) && in_array('The application\'s list of accepted gate programs names .hidden.php, which is not a plain name. It was refused.', $held, TRUE), implode(' | ', $held));
check('3.8 getAcceptedGatePrograms() refuses a pin that is not a version', in_array('The application\'s list of accepted gate programs pins y.php to something that is not a version. It was refused.', $held, TRUE));
$EngineAcceptedGates = 'ok.php';
check('3.9 getAcceptedGatePrograms() accepts nothing from a list that is not one', getAcceptedGatePrograms() === array() && warningsIn(takeLog()) === array('The application\'s list of accepted gate programs is not a list, so nothing in it was accepted.'));
unset($EngineAcceptedGates);
check('3.10 getAcceptedGatePrograms() accepts nothing where the contract names none', getAcceptedGatePrograms() === array() && takeLog() === array());
// A tree of made-up programs.
$fakeTree = scratchPath('fake');
$fakeGates = $fakeTree.'/Resources/Pipelines/Gates';
makeFolder($fakeGates, 0755);
$programHead = "<?php\nif (!isset(\$CoreLoaded) or \$CoreLoaded !== TRUE) die('guard');\n";
$fakePrograms = array(
  'noversion.php' => $programHead."\$GateProgramFormats = array('nv');\n\$GateProgramEntryPoint = 'fakeNoVersion';\nfunction fakeNoVersion(\$a, \$b) { return array('pass', ''); }\n",
  'wrongversion.php' => $programHead."\$GateProgramVersion = 'v2.0.0';\n\$GateProgramFormats = array('wv');\n\$GateProgramEntryPoint = 'fakeWrongVersion';\nfunction fakeWrongVersion(\$a, \$b) { return array('pass', ''); }\n",
  'noentry.php' => $programHead."\$GateProgramVersion = 'v1.0.0';\n\$GateProgramFormats = array('ne');\n",
  'noformat.php' => $programHead."\$GateProgramVersion = 'v1.0.0';\n\$GateProgramEntryPoint = 'fakeNoFormat';\nfunction fakeNoFormat(\$a, \$b) { return array('pass', ''); }\n",
  'taken.php' => $programHead."\$GateProgramVersion = 'v1.0.0';\n\$GateProgramFormats = array('tk');\n\$GateProgramEntryPoint = 'strlen';\n",
  'ghost.php' => $programHead."\$GateProgramVersion = 'v1.0.0';\n\$GateProgramFormats = array('gh');\n\$GateProgramEntryPoint = 'fakeGhostEntry';\n",
  'empty.php' => '',
  'bareversion.php' => $programHead."\$GateProgramVersion = '1.0.0';\n\$GateProgramFormats = array('bv');\n\$GateProgramEntryPoint = 'fakeBareVersion';\nfunction fakeBareVersion(\$a, \$b) { return array('pass', ''); }\n",
  'fakepass.php' => $programHead."\$GateProgramVersion = 'v1.0.0';\n\$GateProgramFormats = array('pas', 'pa2');\n\$GateProgramEntryPoint = 'fakePass';\n\$GateProgramRewrites = FALSE;\nfunction fakePass(\$a, \$b) { global \$FakeCalls; \$FakeCalls[] = array('fakePass', \$a, \$b); return array('pass', ''); }\n",
  'fakerefuse.php' => $programHead."\$GateProgramVersion = 'v1.0.0';\n\$GateProgramFormats = array('ref', 'rf2');\n\$GateProgramEntryPoint = 'fakeRefuse';\nfunction fakeRefuse(\$a, \$b) { return array('refuse', (substr(\$a, -3) === 'rf2' ? '' : 'its made-up rule was broken')); }\n",
  'fakerewrite.php' => $programHead."\$GateProgramVersion = 'v1.0.0';\n\$GateProgramFormats = array('rew', 'nocopy', 'rwpass');\n\$GateProgramEntryPoint = 'fakeRewrite';\n\$GateProgramRewrites = TRUE;\nfunction fakeRewrite(\$a, \$b) { global \$FakeCalls; \$FakeCalls[] = array('fakeRewrite', \$a, \$b); if (substr(\$a, -6) === 'rwpass') { file_put_contents(dirname(\$b).'/left-behind', 'x'); return array('pass', ''); } if (substr(\$a, -6) === 'nocopy') return array('rewrite', 'wrote nothing'); file_put_contents(\$b, 'the copy'); return array('rewrite', 'had a line left out'); }\n",
  'fakeunable.php' => $programHead."\$GateProgramVersion = 'v1.0.0';\n\$GateProgramFormats = array('una', 'un2');\n\$GateProgramEntryPoint = 'fakeUnable';\nfunction fakeUnable(\$a, \$b) { return array('unable', (substr(\$a, -3) === 'un2' ? '' : 'it could not be read')); }\n",
  'fakeodd.php' => $programHead."\$GateProgramVersion = 'v1.0.0';\n\$GateProgramFormats = array('odd', 'arr', 'num');\n\$GateProgramEntryPoint = 'fakeOdd';\nfunction fakeOdd(\$a, \$b) { if (substr(\$a, -3) === 'arr') return 'pass'; if (substr(\$a, -3) === 'num') return array('pass', 5); return array('maybe', 'it is not sure'); }\n");
foreach ($fakePrograms as $programName => $programText) writeScratchFile($fakeGates.'/'.$programName, $programText, 0644);
$InstLoc = $fakeTree;
$EngineAcceptedGates = array('missing.php' => 'v1.0.0');
foreach (array_keys($fakePrograms) as $programName) $EngineAcceptedGates[$programName] = 'v1.0.0';
takeLog();
$loadCases = array(
  'nope.php' => 'A pipeline named the gate program nope.php, which this application does not accept.',
  'missing.php' => 'The gate program missing.php is not installed at '.$fakeGates.'/missing.php.',
  'empty.php' => 'The gate program empty.php could not be read.',
  'noversion.php' => 'The gate program noversion.php reports no version & was refused.',
  'wrongversion.php' => 'The gate program wrongversion.php reports v2.0.0 & this application requires v1.0.0. It was refused.',
  'noentry.php' => 'The gate program noentry.php declares no entry point or no format it judges, & was refused.',
  'noformat.php' => 'The gate program noformat.php declares no entry point or no format it judges, & was refused.',
  'taken.php' => 'The gate program taken.php declares the entry point strlen, which something else already defines. It was refused.',
  'ghost.php' => 'The gate program ghost.php does not define its entry point fakeGhostEntry & was refused.');
foreach ($loadCases as $programName => $expectedWarning) {
  list ($programIsReady, $programRecord) = loadGateProgram($programName);
  $held = warningsIn(takeLog());
  check('3.11 loadGateProgram() refuses '.$programName, $programIsReady === FALSE && $programRecord === array() && $held === array($expectedWarning), implode(' | ', $held)); }
list ($programIsReady, $programRecord) = loadGateProgram('bareversion.php');
check('3.12 loadGateProgram() matches a version with or without its v', $programIsReady === TRUE, implode(' | ', warningsIn(takeLog())));
list ($programIsReady, $programRecord) = loadGateProgram('fakepass.php');
$held = takeLog();
check('3.13 loadGateProgram() loads a program & keeps its record', $programIsReady === TRUE && $programRecord === array('Name' => 'fakepass.php', 'EntryPoint' => 'fakePass', 'Formats' => array('pas', 'pa2'), 'Rewrites' => FALSE) && logHas($held, 'LOG', 'Loaded the gate program fakepass.php.'), json_encode($programRecord));
writeScratchFile($fakeGates.'/fakepass.php', $programHead."\$GateProgramVersion = 'v9.0.0';\n", 0644);
list ($programIsReady, $programRecord) = loadGateProgram('fakepass.php');
$held = takeLog();
check('3.14 loadGateProgram() loads a program once in a request, & reads it no more', $programIsReady === TRUE && $programRecord['EntryPoint'] === 'fakePass' && $held === array());
writeScratchFile($fakeGates.'/fakepass.php', $fakePrograms['fakepass.php'], 0644);
$gateReports = reportGatePrograms();
$reportText = array();
foreach ($gateReports as $gateReport) $reportText[$gateReport[0]] = array($gateReport[1], $gateReport[2]);
check('3.15 reportGatePrograms() says a missing program is not installed', field($reportText, 'missing.php') === array(FALSE, 'NOT INSTALLED, so no file it judges is converted'));
check('3.16 reportGatePrograms() says a program of another version failed', field($reportText, 'wrongversion.php') === array(FALSE, 'FAILED, reports 2.0.0, requires v1.0.0'));
check('3.17 reportGatePrograms() says a program with no version failed', field($reportText, 'noversion.php') === array(FALSE, 'FAILED, reports no version, requires v1.0.0'));
check('3.18 reportGatePrograms() says a program declaring no entry point is refused', field($reportText, 'noentry.php') === array(FALSE, 'REFUSED, it declares no entry point or no format'));
check('3.19 reportGatePrograms() says what a sound program judges', field($reportText, 'fakerewrite.php') === array(TRUE, 'OK, 1.0.0, judges rew nocopy rwpass & may rewrite') && field($reportText, 'fakepass.php') === array(TRUE, 'OK, 1.0.0, judges pas pa2'));
check('3.20 reportGatePrograms() loads nothing & logs nothing', !function_exists('fakeRefuse') && takeLog() === array());


// Part 4. gateUpload() over the programs made up for Part 3.
$FakeCalls = array();
$stageFolder = makeFolder(scratchPath('stage'), 0755);
$fakeRecord = array('Folder' => 'Fake', 'Gates' => array('pas' => 'fakepass.php', 'pa2' => 'fakepass.php', 'ref' => 'fakerefuse.php', 'rf2' => 'fakerefuse.php', 'rew' => 'fakerewrite.php', 'nocopy' => 'fakerewrite.php', 'rwpass' => 'fakerewrite.php', 'una' => 'fakeunable.php', 'un2' => 'fakeunable.php', 'odd' => 'fakeodd.php', 'arr' => 'fakeodd.php', 'num' => 'fakeodd.php', 'nv' => 'noversion.php', 'xyz' => 'fakepass.php'));
$stagedFiles = array();
foreach (array('pas', 'pa2', 'ref', 'rf2', 'rew', 'nocopy', 'rwpass', 'una', 'un2', 'odd', 'arr', 'num', 'nv', 'xyz', 'open') as $caseExtension) $stagedFiles[$caseExtension] = writeScratchFile($stageFolder.'/upload.'.$caseExtension, 'the upload', 0644);
takeLog();
check('4.1 gateUpload() opens an input the pipeline names no program for', gateUpload($fakeRecord, $stagedFiles['open'], 'open') === array('open', $stagedFiles['open'], '') && takeLog() === array());
check('4.2 gateUpload() opens every input of a pipeline that names none', gateUpload(array('Folder' => 'Plain'), $stagedFiles['pas'], 'pas') === array('open', $stagedFiles['pas'], ''));
check('4.3 gateUpload() reads the extension in any case & with a dot', gateUpload($fakeRecord, $stagedFiles['pas'], '.PAS')[0] === 'pass');
takeLog();
$FakeCalls = array();
$gateAnswer = gateUpload($fakeRecord, $stagedFiles['pas'], 'pas');
$held = takeLog();
check('4.4 gateUpload() passes what the program passed, & reads the staged file', $gateAnswer === array('pass', $stagedFiles['pas'], ''));
check('4.5 gateUpload() gives a program that may not rewrite no path for a copy', $FakeCalls === array(array('fakePass', $stagedFiles['pas'], '')));
check('4.6 gateUpload() logs a pass', logHas($held, 'LOG', 'The gate program fakepass.php passed upload.pas for the Fake pipeline.') && warningsIn($held) === array());
$gateAnswer = gateUpload($fakeRecord, $stagedFiles['ref'], 'ref');
check('4.7 gateUpload() refuses what the program refused, with its reason', $gateAnswer === array('refuse', $stagedFiles['ref'], '') && warningsIn(takeLog()) === array('The upload upload.ref was not converted, because its made-up rule was broken. The Fake pipeline never opened it.'));
gateUpload($fakeRecord, $stagedFiles['rf2'], 'rf2');
check('4.8 gateUpload() names the program where a refusal gives no reason', warningsIn(takeLog()) === array('The upload upload.rf2 was not converted, because the gate program fakerefuse.php refused it. The Fake pipeline never opened it.'));
$FakeCalls = array();
list ($gateOutcome, $gatedPath, $gateFolder) = gateUpload($fakeRecord, $stagedFiles['rew'], 'rew');
$held = warningsIn(takeLog());
check('4.9 gateUpload() hands the pipeline the copy a program rewrote', $gateOutcome === 'rewrite' && $gatedPath === $gateFolder.'/upload.rew' && is_file($gatedPath) && file_get_contents($gatedPath) === 'the copy');
check('4.10 gateUpload() makes the copy\'s folder beside the staged file, as .gate- & sixteen hex digits', dirname($gateFolder) === $stageFolder && preg_match('/^\.gate-[0-9a-f]{16}$/D', basename($gateFolder)) === 1, $gateFolder);
check('4.11 gateUpload() makes the copy\'s folder for its own account alone', (fileperms($gateFolder) & 0777) === 0700, decoct(fileperms($gateFolder) & 0777));
check('4.12 gateUpload() gives a rewriting program the copy\'s path', $FakeCalls === array(array('fakeRewrite', $stagedFiles['rew'], $gateFolder.'/upload.rew')));
check('4.13 gateUpload() warns of a rewrite, with its reason', $held === array('upload.rew had a line left out. The Fake pipeline read the copy the gate program fakerewrite.php made.'), implode(' | ', $held));
check('4.14 removeGateFolder() takes the copy & its folder away', removeGateFolder($gateFolder) === TRUE && !file_exists($gateFolder) && takeLog() === array());
check('4.15 removeGateFolder() counts a folder already gone as removed', removeGateFolder($gateFolder) === TRUE && takeLog() === array());
list ($gateOutcome, $gatedPath, $gateFolder) = gateUpload($fakeRecord, $stagedFiles['nocopy'], 'nocopy');
check('4.16 gateUpload() counts a rewrite with no copy as no verdict', $gateOutcome === 'unavailable' && $gatedPath === $stagedFiles['nocopy'] && $gateFolder === '' && warningsIn(takeLog()) === array('The gate program fakerewrite.php gave upload.nocopy no verdict it may give, so the Fake pipeline was not given it.'));
list ($gateOutcome, $gatedPath, $gateFolder) = gateUpload($fakeRecord, $stagedFiles['rwpass'], 'rwpass');
$leftFolders = glob($stageFolder.'/.gate-*');
check('4.17 gateUpload() takes the folder away after a pass, with anything a program left in it', $gateOutcome === 'pass' && $gateFolder === '' && $leftFolders === array(), json_encode($leftFolders));
takeLog();
check('4.18 gateUpload() gives unable as unavailable, with the program\'s reason', gateUpload($fakeRecord, $stagedFiles['una'], 'una')[0] === 'unavailable' && warningsIn(takeLog()) === array('The gate program fakeunable.php could not judge upload.una, because it could not be read.'));
gateUpload($fakeRecord, $stagedFiles['un2'], 'un2');
check('4.19 gateUpload() says where unable gave no reason', warningsIn(takeLog()) === array('The gate program fakeunable.php could not judge upload.un2, because it gave no reason.'));
foreach (array('odd' => 'a verdict it may not give', 'arr' => 'an answer that is not a list', 'num' => 'a reason that is not text') as $caseExtension => $caseName) {
  check('4.20 gateUpload() counts '.$caseName.' as no verdict', gateUpload($fakeRecord, $stagedFiles[$caseExtension], $caseExtension)[0] === 'unavailable' && warningsIn(takeLog()) === array('The gate program fakeodd.php gave upload.'.$caseExtension.' no verdict it may give, so the Fake pipeline was not given it.')); }
check('4.21 gateUpload() gives a program that will not load as unavailable', gateUpload($fakeRecord, $stagedFiles['nv'], 'nv')[0] === 'unavailable' && warningsIn(takeLog()) === array('The gate program noversion.php reports no version & was refused.'));
check('4.22 gateUpload() refuses a program for a format it does not judge', gateUpload($fakeRecord, $stagedFiles['xyz'], 'xyz')[0] === 'unavailable' && warningsIn(takeLog()) === array('The Fake pipeline names the gate program fakepass.php for xyz, which it does not judge.'));
$lostStaged = scratchPath('stage/missing-folder/upload.rew');
list ($gateOutcome, $gatedPath, $gateFolder) = gateUpload($fakeRecord, $lostStaged, 'rew');
check('4.23 gateUpload() gives a rewrite it has no folder for as unavailable', $gateOutcome === 'unavailable' && $gateFolder === '' && warningsIn(takeLog()) === array('The gate could not make a folder beside upload.rew for the gate program fakerewrite.php to write a copy in.'));


// Part 5. The Pipeline Core's side: readPipelineGates(), judgeInputAtGate() & runConversion(), over pipelines made up for the check.
takeLog();
check('5.1 readPipelineGates() reads nothing from a pipeline that declares nothing', readPipelineGates('Plain', NULL, array('a')) === array() && takeLog() === array());
check('5.2 readPipelineGates() reads nothing from a declaration that is not a list, & says so', readPipelineGates('Odd', 'fakepass.php', array('pas')) === array() && warningsIn(takeLog()) === array('The Odd pipeline declares $PipelineGates as something other than an array, so none of its inputs is judged by the gate.'));
check('5.3 readPipelineGates() leaves out an entry for an input the pipeline does not read, & says so', readPipelineGates('Fake', array('pas' => 'fakepass.php', 'abc' => 'x.php'), array('pas')) === array('pas' => 'fakepass.php') && warningsIn(takeLog()) === array('The Fake pipeline names a gate program for abc, which it does not read. The entry was left out.'));
check('5.4 readPipelineGates() reads an extension in any case & with a dot', readPipelineGates('Fake', array('.PAS' => ' fakepass.php '), array('pas')) === array('pas' => 'fakepass.php'));
check('5.5 readPipelineGates() keeps an entry that names nothing, so its input is refused', readPipelineGates('Fake', array('pas' => '', 'ref' => 5), array('pas', 'ref')) === array('pas' => '(none named)', 'ref' => '(none named)'));
$fakeDeclaration = array('pas' => 'fakepass.php', 'rew' => 'fakerewrite.php', 'ref' => 'fakerefuse.php', 'una' => 'fakeunable.php');
$Pipelines = array('Fake' => array('Folder' => 'Fake', 'Gates' => $fakeDeclaration), 'Second' => array('Folder' => 'Second', 'Gates' => $fakeDeclaration), 'Plain' => array('Folder' => 'Plain'));
$dispatchFolder = makeFolder(scratchPath('dispatch'), 0755);
$passFile = writeScratchFile($dispatchFolder.'/upload.pas', 'the upload', 0644);
check('5.6 judgeInputAtGate() opens an input of a pipeline it does not know', judgeInputAtGate('Unknown', $passFile, 'pas') === array('open', $passFile, ''));
check('5.7 judgeInputAtGate() opens an input its pipeline names no program for', judgeInputAtGate('Plain', $passFile, 'pas') === array('open', $passFile, '') && judgeInputAtGate('Fake', $passFile, 'zzz')[0] === 'open');
takeLog();
check('5.8 judgeInputAtGate() hands a named input to the gate', judgeInputAtGate('Fake', $passFile, 'PAS') === array('pass', $passFile, ''));
standInFor('NoGate', array('function_exists'));
setHooks(array('function_exists' => function ($arguments, $callCount) { return ($arguments[0] === 'gateUpload') ? array('answer', FALSE) : NULL; }));
takeLog();
check('5.9 judgeInputAtGate() refuses a named input where no Gate Core is loaded', \NoGate\judgeInputAtGate('Fake', $passFile, 'pas') === array('unavailable', $passFile, '') && warningsIn(takeLog()) === array('The Fake pipeline names the gate program fakepass.php for pas, & no Gate Core is loaded to run it.'));
check('5.10 judgeInputAtGate() still opens what is not named where no Gate Core is loaded', \NoGate\judgeInputAtGate('Plain', $passFile, 'pas')[0] === 'open');
setHooks(array());
// The real runConversion(), with the candidates a stand-in names, each of whose entry points records what it is handed.
liftFunctionsInto('Dispatch', $tree.'/Resources/Engine/Cores/pipelineCore.php', array('runConversion'), array('unlink'));
// The dispatcher asks these of its own Pipeline Core from v5.1.8, & each is lifted exactly as the tree has it. Nothing here claims a pair
// by its declaration, so no window opens, & every candidate here succeeds or is never handed the file, so nothing is ever removed.
$dispatchFile = $tree.'/Resources/Engine/Cores/pipelineCore.php';
liftFunctionsInto('Dispatch', $dispatchFile, functionsHeld($dispatchFile, array('readDeclaredPair', 'openConversionWindow', 'beginWindowTurn', 'listFolderNames', 'removeFailedAttempt', 'removeAttemptPath', 'gltfBufferNames')), array('unlink', 'rmdir'));
// From HRConvert2 v4.5.1 each candidate writes in a folder of its own, & what it made is placed in the session after it. test_tool_folders-cli.php &
// test_fallback-cli.php hold both, so here the folders are the tree's own & a file counts as placed.
$ConvertLoc = makeFolder(scratchPath('data'), 0755);
$SesHash = 'day';
$PermissionLevels = 0755;
liftToolFolders($tree);
liftFunctionsInto('Dispatch', $tree.'/Resources/Kernel/kernel.php', array('getExtension'), array());
eval('namespace Dispatch;
  function resolvePipelineCandidates($family, $inputExtension, $outputExtension) { global $DispatchCandidates; return array(TRUE, $DispatchCandidates); }
  function loadPipelineCore($folderName) { return array(TRUE, "Dispatch\\\\recordInput"); }
  function pipelineOutputIsUsable($outputPath) { return array(TRUE, ""); }
  function placeConvertedFile($finishedPath, $outputName) { return array(TRUE, $outputName); }
  function recordInput($inputPath, $outputPath, $extension, $height, $width, $rotate, $bitrate) {
    global $DispatchHanded;
    $DispatchHanded[] = array($inputPath, (is_file($inputPath) ? file_get_contents($inputPath) : NULL));
    return array(TRUE, FALSE, $outputPath, $extension, basename($outputPath), 0); }');
$DispatchCandidates = array('Fake');
$DispatchHanded = array();
$rewriteFile = writeScratchFile($dispatchFolder.'/upload.rew', 'the upload', 0644);
takeLog();
$dispatchResult = \Dispatch\runConversion('Fake', $rewriteFile, scratchPath('dispatch/rewrite-out.out'), 'out', '', '', '', '');
$held = takeLog();
check('5.11 runConversion() hands the pipeline the copy the gate wrote, & not the upload', count($DispatchHanded) === 1 && $DispatchHanded[0][0] !== $rewriteFile && strpos($DispatchHanded[0][0], '/.gate-') !== FALSE && $DispatchHanded[0][1] === 'the copy', json_encode($DispatchHanded));
check('5.12 runConversion() takes the copy & its folder away once the pipeline is done', count($DispatchHanded) === 1 && !file_exists($DispatchHanded[0][0]) && !file_exists(dirname($DispatchHanded[0][0])) && $dispatchResult[0] === TRUE);
check('5.13 runConversion() warns that the pipeline read the copy', in_array('upload.rew had a line left out. The Fake pipeline read the copy the gate program fakerewrite.php made.', warningsIn($held), TRUE), json_encode(warningsIn($held)));
$DispatchHanded = array();
$dispatchResult = \Dispatch\runConversion('Fake', $passFile, scratchPath('dispatch/pass-out.out'), 'out', '', '', '', '');
check('5.14 runConversion() hands the pipeline an upload the gate passed as it is', count($DispatchHanded) === 1 && $DispatchHanded[0][0] === $passFile && $dispatchResult[0] === TRUE, json_encode($DispatchHanded));
// A refusal ends the conversion with a warning, & no other candidate is handed the file.
$DispatchCandidates = array('Fake', 'Second');
$DispatchHanded = array();
$refuseFile = writeScratchFile($dispatchFolder.'/upload.ref', 'the upload', 0644);
takeLog();
$JobOutcomes = array();
$dispatchResult = \Dispatch\runConversion('Fake', $refuseFile, scratchPath('dispatch/refuse-out.out'), 'out', '', '', '', '');
$held = takeLog();
check('5.15 runConversion() never hands a refused upload to any candidate', $DispatchHanded === array() && $dispatchResult[0] === FALSE && $dispatchResult[1] === TRUE, json_encode($DispatchHanded));
check('5.16 runConversion() leaves a refusal as the gate\'s warning, & raises no error', in_array('The upload upload.ref was not converted, because its made-up rule was broken. The Fake pipeline never opened it.', warningsIn($held), TRUE) && preg_grep('/^ERROR!!! /', $held) === array(), json_encode($held));
check('5.16a a refusal is counted as refused by the gate, once, & not as failed as well', array_filter($JobOutcomes) === array('GateRefused' => 1), json_encode($JobOutcomes));
// An upload no candidate's gate could judge is tried with the next candidate, & is 34011 once none is left. No candidate is handed it.
$DispatchHanded = $JobOutcomes = array();
$unableFile = writeScratchFile($dispatchFolder.'/upload.una', 'the upload', 0644);
takeLog();
$dispatchResult = \Dispatch\runConversion('Fake', $unableFile, scratchPath('dispatch/unable-out.out'), 'out', '', '', '', '');
$held = takeLog();
check('5.17 runConversion() tries the next candidate where a gate could not judge an upload', in_array('The gate could not judge upload.una for the Fake pipeline, so the next pipeline that claims the conversion is tried.', warningsIn($held), TRUE), json_encode($held));
check('5.18 runConversion() raises 34011 once no candidate\'s gate could judge it, & hands it to none', $DispatchHanded === array() && $dispatchResult[0] === FALSE && count(preg_grep('/^ERROR!!! 34011, /', $held)) === 1, json_encode($held));
check('5.18a & it is counted as failed, because the file was never refused', array_filter($JobOutcomes) === array('Failed' => 1), json_encode($JobOutcomes));
// An input no candidate names a program for is handed over as it is.
$DispatchCandidates = array('Plain');
$DispatchHanded = array();
$dispatchResult = \Dispatch\runConversion('Fake', $passFile, scratchPath('dispatch/plain-out.out'), 'out', '', '', '', '');
check('5.19 runConversion() hands an input its pipeline names no program for over as it is', count($DispatchHanded) === 1 && $DispatchHanded[0][0] === $passFile && $dispatchResult[0] === TRUE, json_encode($DispatchHanded));

finish('test_gate');
?>
