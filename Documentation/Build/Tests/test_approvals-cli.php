<?php
// HRProprietary Engine, from v5.1.0ur. The suite of the dependency approval records, as the Engine reads them & acts on them.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_approvals-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// The Dependency Core's reading of a record, namesInSentence(), approvalRecordLabels(), stripApprovalText(), readApprovalDate(),
// parseApprovalRecord(), approvalState(), readApprovalRecord(), applicationApprovalRecordPath(), checkApprovals() &
// showApprovalFindings(), is lifted out of the tree exactly as the tree has it, & reads records this suite writes beneath its scratch
// folder, each written to be hard to read in its own way. The approvals tool, Documentation/Build/engine-approvals.py, is run as a
// program with --states on the same records & on every record in the tree, & the two must judge every approval alike. Its labels,
// its reading of a date & Python's str.strip() are held to the Engine's the same way.
// The Pipeline Core's pipelineApprovalsAreCurrent(), pipelineMayBeOffered(), approvalsLetPipelineRun(), loadPipelineCore(),
// scannerPipelineFolder() & scannerIsInstalled() are lifted into a namespace where a stand-in says whether the Dependency Core loaded,
// whether a pipeline's tools are installed & whether a shared module loads, so what --Require Current Dependency Approvals-- offers,
// refuses & warns of is tested without a pipeline. runConversion() is lifted into another, where a stand-in loads each candidate.
// engine.php's approvalRecordsInUse() & printApprovalSection() print -v's section over records this suite writes.
//
// It writes only beneath its scratch folder, removes nothing, & runs only the approvals tool & Python.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();

// What the kernel & the Engine would have set before any function here ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$InstLoc = $tree;
$CoreLoaded = TRUE;
$RequiredDependsVersion = 'v0.0.0';
$RequireCurrentDependencyApprovals = FALSE;
$EngineActiveSurface = '';
$Pipelines = array();
$TestLog = array();
$dependencyFile = $tree.'/Resources/Engine/Cores/dependencyCore.php';
$pipelineFile = $tree.'/Resources/Engine/Cores/pipelineCore.php';
$engineFile = $tree.'/Resources/Engine/engine.php';
$approvalsTool = $tree.'/Documentation/Build/engine-approvals.py';
if (!is_file($approvalsTool)) testStop($tree.' holds no Documentation/Build/engine-approvals.py, so the Engine\'s reading has nothing to be held to.');
// Both readers judge an approval by the date in UTC, from v5.1.8, so that is this suite's today as well.
$today = gmdate('Y-m-d');

// What the Engine would answer for an application named Suite App.
function engineApplicationName() { return 'Suite App'; }

// The functions a stand-in answers for. None may run for real here.
// A stand-in in a namespace below answers in each one's place, & the suite stops if a call ever reaches one of these.
function refuseRealCall($functionName) { testStop('The real '.$functionName.'() was reached. A stand-in should have answered.'); }
foreach (array('verifyDependsManifest', 'loadDependencyKnowledge', 'pipelineToolsAreInstalled', 'loadSharedModule', 'getExtension', 'resolvePipelineCandidates', 'loadPipelineCore',
  'judgeInputAtGate', 'removeGateFolder', 'pipelineOutputIsUsable') as $placeholderName) eval('function '.$placeholderName.'(...$arguments) { refuseRealCall(\''.$placeholderName.'\'); }');

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize'), array());
// The Dependency Core's reading is lifted beside everything else, because the Pipeline Core & engine.php ask function_exists() for it.
liftFunctions($dependencyFile, array('namesInSentence', 'approvalRecordLabels', 'stripApprovalText', 'readApprovalDate', 'parseApprovalRecord', 'approvalsToday', 'approvalState', 'readApprovalRecord',
  'applicationApprovalRecordPath', 'checkApprovals', 'showApprovalFindings'), array());
// How --subsystem names one, from v5.1.8. A tree from before is held to what it has.
liftFunctions($dependencyFile, functionsHeld($dependencyFile, array('subsystemIsNamed')), array());
liftFunctions($pipelineFile, array('pipelineApprovalRecordPath'), array());
liftFunctions($engineFile, array('approvalRecordsInUse', 'printApprovalSection'), array());
// checkApprovals() reads the manifest only where it is given a subsystem, so it is lifted again where a stand-in answers for the manifest.
standInFor('chk', array('verifyDependsManifest'));
liftFunctionsInto('chk', $dependencyFile, array('checkApprovals'), array());
standInFor('pipe', array('loadDependencyKnowledge', 'pipelineToolsAreInstalled', 'loadSharedModule'));
liftFunctionsInto('pipe', $pipelineFile, array('pipelineApprovalsAreCurrent', 'pipelineMayBeOffered', 'approvalsLetPipelineRun', 'loadPipelineCore', 'scannerPipelineFolder', 'scannerIsInstalled'), array());
standInFor('conv', array('getExtension', 'resolvePipelineCandidates', 'loadPipelineCore', 'judgeInputAtGate', 'removeGateFolder', 'pipelineOutputIsUsable'));
// The dispatcher counts how each conversion ended & says which pipeline runs, from v5.1.8. test_fallback-cli.php holds both, & nothing here rests on either.
liftFunctions($pipelineFile, functionsHeld($pipelineFile, array('countJobOutcome')), array());
function nameRunningJob($pipelineName) { return TRUE; }
// runConversion() unlinks what an earlier candidate left at the output path, & nothing is ever there here.
liftFunctionsInto('conv', $pipelineFile, array('runConversion'), array('unlink'));
// The dispatcher asks these of its own Pipeline Core from v5.1.8, & each is lifted exactly as the tree has it. No candidate here claims a
// pair by its declaration, so no window opens, & no candidate that is handed the file fails, so nothing is ever removed.
liftFunctionsInto('conv', $pipelineFile, functionsHeld($pipelineFile, array('readDeclaredPair', 'openConversionWindow', 'beginWindowTurn', 'listFolderNames', 'removeFailedAttempt', 'removeAttemptPath', 'gltfBufferNames')), array('unlink', 'rmdir'));
// From HRConvert2 v4.5.1 each candidate writes in a folder of its own, & what it made is placed in the session after it. test_tool_folders-cli.php &
// test_fallback-cli.php hold both, so here the folders are the tree's own & a file counts as placed.
$ConvertLoc = makeFolder(scratchPath('data'), 0755);
$SesHash = 'day';
$PermissionLevels = 0755;
liftToolFolders($tree);
eval('namespace conv; function placeConvertedFile($finishedPath, $outputName) { return array(TRUE, $outputName); }');

// The entry point a pipeline this suite makes declares, & one that converts, for runConversion().
function approvalsEntryPoint(...$arguments) { return TRUE; }
function approvalsConverter($inputPath, $outputPath, $outputExtension) { return array(TRUE, FALSE, $outputPath, $outputExtension, basename($outputPath), 0); }

// Gives a labelled line of a record, as the approvals tool writes one.
function recordField($fieldLabel, $fieldValue) {
  return '    '.str_pad($fieldLabel, 46).$fieldValue; }

// Gives a line that continues the field above it, as the approvals tool indents one.
function recordContinuation($continuedText) {
  return str_repeat(' ', 50).$continuedText; }

// Gives the text of a record, as the approvals tool lays one out, with each section's lines as given & the facts a section ends with.
// Where $aboutSection is FALSE the record opens with no About This Record, as no record the tool writes does.
function recordText($recordSections, $aboutSection = TRUE) {
  $rule = str_repeat('-', 160);
  $lines = array($rule, 'COPYRIGHT INFORMATION ...', 'Made by test_approvals-cli.php.', '', 'FILE INFORMATION ...', 'v4.3.4.', $rule);
  if ($aboutSection) $lines = array_merge($lines, array('', $rule, '--About This Record--', '', 'These are the dependencies this test made up.', $rule));
  foreach ($recordSections as $sectionHeading => $sectionLines) {
    $lines = array_merge($lines, array('', $rule, (strpos($sectionHeading, '--') === 0 ? $sectionHeading : '--'.$sectionHeading.'--'), '', '  Approval record'), $sectionLines,
      array('', '  Manifest facts, read from Resources/Contract/depends.php', recordField('Binary', 'tool'), recordField('Purpose', 'Does what the test needs.'), $rule)); }
  return implode("\n", $lines)."\n"; }

// Gives the two fields of an approval that decide it, with any lines after them.
function approvalLines($statusValue, $expiryValue, $moreLines = array()) {
  $lines = array();
  if ($statusValue !== NULL) $lines[] = recordField('Status', $statusValue);
  $lines[] = recordField('Approved on', '01/01/2026');
  if ($expiryValue !== NULL) $lines[] = recordField('Expires on', $expiryValue);
  return array_merge($lines, array(recordField('Audited by', 'A tester')), $moreLines); }

// Runs the approvals tool with --states on the records named, or on every record of the tree where none is, in the host's own time zone or
// in the one named. Gives each line it printed, as the record, the dependency, the state & the expiry, keyed by the record & then the
// dependency.
function toolStates($recordPaths, $hostZone = '') {
  global $approvalsTool;
  list ($toolStatus, $toolSaid) = runCommand(array_merge(($hostZone === '' ? array('env') : array('env', 'TZ='.$hostZone)), array('python3', '-I', '-B', $approvalsTool, '--states'), $recordPaths));
  if ($toolStatus !== 0) testStop('The approvals tool\'s --states exited '.$toolStatus.'. '.substr($toolSaid, 0, 600));
  $states = array();
  foreach (explode("\n", trim($toolSaid)) as $stateLine) {
    $stateFields = json_decode($stateLine, TRUE);
    if (!is_array($stateFields) or count($stateFields) !== 4) testStop('The approvals tool printed a line --states should not: '.$stateLine);
    $states[(string)$stateFields[0]][(string)$stateFields[1]] = array((string)$stateFields[2], (string)$stateFields[3]); }
  return $states; }

// Gives what the Engine makes of a record, keyed by dependency, in the shape toolStates() gives, with a record it does not read as unread.
function engineStates($recordPath) {
  global $today;
  list ($recordWasRead, $recordApprovals) = readApprovalRecord($recordPath, $today);
  if (!$recordWasRead) return array('' => array('unread', ''));
  $states = array();
  foreach ($recordApprovals as $dependencyName => $approvalRecord) $states[(string)$dependencyName] = array((string)$approvalRecord['State'], (string)$approvalRecord['Expires']);
  return $states; }

// Runs Python on a program this suite wrote, with the approvals tool loaded as a module, & gives back what it printed, decoded from JSON.
function pythonAnswer($programText, $inputValue) {
  global $approvalsTool;
  static $programCount = 0;
  $programCount++;
  $programPath = writeScratchFile(scratchPath('python-'.$programCount.'.py'), "import importlib.util, json, sys\n"
    ."spec = importlib.util.spec_from_file_location('approvals', sys.argv[1])\ntool = importlib.util.module_from_spec(spec)\nspec.loader.exec_module(tool)\n"
    ."given = json.load(open(sys.argv[2], encoding='utf-8'))\n".$programText."\n", 0644);
  $inputPath = writeScratchFile(scratchPath('python-'.$programCount.'.json'), json_encode($inputValue), 0644);
  list ($pythonStatus, $pythonSaid) = runCommand(array('python3', '-I', '-B', $programPath, $approvalsTool, $inputPath));
  if ($pythonStatus !== 0) testStop('Python exited '.$pythonStatus.'. '.substr($pythonSaid, 0, 600));
  return json_decode($pythonSaid, TRUE); }

// Runs a function & gives back what it printed beside what it returned.
function printedBy($callable) {
  ob_start();
  $returned = call_user_func($callable);
  return array($returned, (string)ob_get_clean()); }

// Gives the warnings logged since the log was last emptied.
function warningsLogged() {
  global $TestLog;
  return array_values(array_filter((array)$TestLog, function ($logLine) { return strpos($logLine, 'WARNING!!! ') === 0; })); }

$future = gmdate('m/d/Y', strtotime('+400 days'));
$futureIso = gmdate('Y-n-j', strtotime('+400 days'));
$todayWritten = gmdate('m/d/Y');
$yesterday = gmdate('m/d/Y', strtotime('-1 day'));
$farYear = (int)gmdate('Y') + 2;


// Part 1. The labels, the dates, the whitespace & a list of names, each held to the approvals tool or to Python.
$toolLabels = pythonAnswer("print(json.dumps(sorted(tool.ANSWER_LABELS)))", array());
$engineLabels = approvalRecordLabels();
$sortedLabels = $engineLabels;
sort($sortedLabels);
check('1.1 approvalRecordLabels() names exactly the approvals tool\'s ANSWER_LABELS', is_array($toolLabels) && $sortedLabels === $toolLabels, implode(' | ', array_diff((array)$toolLabels, $engineLabels)).' / '.implode(' | ', array_diff($engineLabels, (array)$toolLabels)));
$labelsAreLongestFirst = TRUE;
for ($labelIndex = 1; $labelIndex < count($engineLabels); $labelIndex++) if (strlen($engineLabels[$labelIndex]) > strlen($engineLabels[$labelIndex - 1])) $labelsAreLongestFirst = FALSE;
check('1.2 approvalRecordLabels() gives them longest first', $labelsAreLongestFirst && count($engineLabels) === 25);
$writtenDates = array('1/1/2027', '01/01/2027', '2027-01-01', '2027-1-1', '1/ 5/2027', ' 1/5/2027', '1/5/2027 ', '13/01/2027', '2/30/2027', '2/29/2028', '2/29/2027', '0000-01-01',
  '0001-01-01', '9999-12-31', '1/5/27', '2027/01/01', '01-01-2027', '2027-01-01x', '', 'NOT APPLICABLE', "1/1/2027\nx", '1/1/٢٠٢٧', '００１/１/２０２７', '00/10/2027', '10/00/2027',
  '1/32/2027', '12/31/2027', '2027-12-31', '2027-13-01', '2027-00-10', '10/10/10000', '+1/1/2027', '1/1/-2027', '2027-02- 9', '2027- 2-09', '12/ 1/2027', '1/01/2027', '01/1/2027',
  '27-01-01', '207-01-01', '02027-01-01', '1/1/207');
$toolDates = pythonAnswer("print(json.dumps([(lambda found: found.isoformat() if found else '')(tool.read_date(written)) for written in given]))", $writtenDates);
$engineDates = array_map('readApprovalDate', $writtenDates);
check('1.3 readApprovalDate() reads each of '.count($writtenDates).' dates exactly as the tool\'s read_date() does', is_array($toolDates) && $engineDates === $toolDates,
  implode(' | ', array_map(function ($dateIndex) use ($writtenDates, $engineDates, $toolDates) { return json_encode($writtenDates[$dateIndex]).' '.$engineDates[$dateIndex].'/'.($toolDates[$dateIndex] ?? '?'); },
  array_keys(array_filter(array_keys($writtenDates), function ($dateIndex) use ($engineDates, $toolDates) { return $engineDates[$dateIndex] !== ($toolDates[$dateIndex] ?? NULL); })))));
check('1.4 a date reads as YYYY-MM-DD, & one the calendar lacks or another script writes reads as nothing', readApprovalDate('1/5/2027') === '2027-01-05' && readApprovalDate('2/30/2027') === ''
  && readApprovalDate('1/1/٢٠٢٧') === '' && readApprovalDate("1/1/2027\n") === '');
$spacedTexts = array('  plain  ', "\t\nboth\r\x0B\x0C", "\x1C sep \x1F", "\xC2\xA0nbsp\xC2\xA0", "\xE2\x80\x83em\xE3\x80\x80", "\xC2\x85nel\xE2\x80\xA8", "in\xE2\x80\xAFside", "\x00nul\x00",
  "\xE2\x80\x8Bzero width\xE2\x80\x8B", " \xC2\xA0 \xE2\x81\x9F mixed \xE1\x9A\x80 ", "\xE2\x80\x8A\xE2\x80\x80", '', "-\xC2\xA0", 'ADOPTED'."\xC2\xA0");
$toolStripped = pythonAnswer("print(json.dumps([text.strip() for text in given]))", $spacedTexts);
check('1.5 stripApprovalText() strips each of '.count($spacedTexts).' texts exactly as Python\'s str.strip() does', is_array($toolStripped) && array_map('stripApprovalText', $spacedTexts) === $toolStripped,
  json_encode(array_map('stripApprovalText', $spacedTexts)).' / '.json_encode($toolStripped));
check('1.6 namesInSentence() names none, one, two & three as a sentence does', namesInSentence(array()) === '' && namesInSentence(array('Calibre')) === 'Calibre'
  && namesInSentence(array('Calibre', 'libEGL')) === 'Calibre & libEGL' && namesInSentence(array('Calibre', 'libEGL', 'XZ Utils')) === 'Calibre, libEGL & XZ Utils');


// Part 2. Records written to be hard to read, each section judged as the record says.
$recordFolder = makeFolder(scratchPath('records'), 0755);
$hardSections = array(
  'Current Future' => approvalLines('ADOPTED', $future),
  'Current Today' => approvalLines('ADOPTED', $todayWritten),
  'Lapsed Yesterday' => approvalLines('ADOPTED', $yesterday),
  'Placeholder Status' => approvalLines('NOT YET AUDITED', 'NOT YET AUDITED'),
  'No Status Line' => approvalLines(NULL, $future),
  'Rejected' => approvalLines('REJECTED', $future),
  'Lowercase Status' => approvalLines('adopted', $future),
  'Owned Forever' => approvalLines('OWNED', 'NOT APPLICABLE, OWNED'),
  'Adopted Forever' => approvalLines('ADOPTED', 'NOT APPLICABLE'),
  'No Expiry' => approvalLines('ADOPTED', NULL),
  'Bad Expiry' => approvalLines('ADOPTED', '13/01/2027'),
  'Iso Single Digits' => approvalLines('ADOPTED', $futureIso),
  'Status Continued' => array(recordField('Status', 'ADOPTED'), recordContinuation('still adopted'), recordField('Expires on', $future)),
  'Expiry Continued' => array(recordField('Status', 'ADOPTED'), recordField('Expires on', $future), recordContinuation('until further notice')),
  'Note Begins Expires' => approvalLines('ADOPTED', $future, array(recordField('Notes or Conditions', 'Approved under the sandbox.'), recordContinuation('Expires on 01/01/1999 if the sandbox goes.'))),
  'Fact Then Expiry' => array_merge(approvalLines('ADOPTED', $future), array('', '  Manifest facts, read from Resources/Contract/depends.php', recordField('Purpose', 'Converts things.'), recordContinuation('Expires on 01/01/1999'))),
  'No Gap' => array('    StatusADOPTED', recordField('Expires on', $future)),
  'Tab Indented' => array("\tStatus\tADOPTED", recordField('Expires on', $future)),
  '--  Spaced Name  --' => approvalLines('ADOPTED', $future),
  'Duplicate' => approvalLines('ADOPTED', $future),
  'Nbsp Status' => approvalLines("ADOPTED\xC2\xA0", $future),
  'Unicode Digits' => approvalLines('ADOPTED', '1/1/٢٠٢٩'),
  'Space Day' => approvalLines('ADOPTED', '1/ 5/'.$farYear),
  'Lowercase Labels' => array('    status    ADOPTED', '    expires on    '.$future),
  'Blank Then Indented' => array(recordField('Status', 'ADOPTED'), '', recordContinuation('NOT CONTINUED'), recordField('Expires on', $future)),
  'Rule Ends Field' => array(recordField('Status', 'ADOPTED'), str_repeat('-', 20), recordContinuation('STILL STATUS'), recordField('Expires on', $future)),
  'Answered Placeholder' => approvalLines('NOT YET ANSWERED', $future),
  'Owned Dated' => approvalLines('OWNED', $yesterday),
  'Year Zero' => approvalLines('ADOPTED', '0000-01-01'),
  'Label In Answer' => approvalLines('ADOPTED', $future, array(recordField('1a Security design is amenable to ours', 'Yes.'), recordContinuation('Status REJECTED is not this field.'))));
$hardText = recordText($hardSections);
// A second section with a name already used is the same dependency, & what it says last is what is read.
$hardText .= implode("\n", array('', str_repeat('-', 160), '--Duplicate--', '', '  Approval record', recordField('Expires on', $yesterday), str_repeat('-', 160)))."\n";
$hardRecord = writeScratchFile($recordFolder.'/hard.txt', $hardText, 0644);
$expectedStates = array('Current Future' => 'current', 'Current Today' => 'current', 'Lapsed Yesterday' => 'lapsed', 'Placeholder Status' => 'unaudited', 'No Status Line' => 'unaudited',
  'Rejected' => 'invalid', 'Lowercase Status' => 'current', 'Owned Forever' => 'current', 'Adopted Forever' => 'invalid', 'No Expiry' => 'invalid', 'Bad Expiry' => 'invalid',
  'Iso Single Digits' => 'current', 'Status Continued' => 'invalid', 'Expiry Continued' => 'invalid', 'Note Begins Expires' => 'current', 'Fact Then Expiry' => 'lapsed', 'No Gap' => 'current',
  'Tab Indented' => 'unaudited', 'Spaced Name' => 'current', 'Duplicate' => 'lapsed', 'Nbsp Status' => 'current', 'Unicode Digits' => 'invalid', 'Space Day' => 'current',
  'Lowercase Labels' => 'current', 'Blank Then Indented' => 'current', 'Rule Ends Field' => 'current', 'Answered Placeholder' => 'unaudited', 'Owned Dated' => 'lapsed', 'Year Zero' => 'invalid',
  'Label In Answer' => 'current');
$hardStates = engineStates($hardRecord);
check('2.1 the Engine reads every section of the record, once each, in the order written', array_keys($hardStates) === array_keys($expectedStates), implode(', ', array_keys($hardStates)));
foreach ($expectedStates as $sectionName => $expectedState) check('2.2 '.$sectionName.' is '.$expectedState, (string)field(field($hardStates, $sectionName), 0) === $expectedState, json_encode(field($hardStates, $sectionName)));
check('2.3 an expiry is given as written, & one over two lines is both', field(field($hardStates, 'Current Future'), 1) === $future && field(field($hardStates, 'Expiry Continued'), 1) === $future."\nuntil further notice");
list (, $hardApprovals) = readApprovalRecord($hardRecord, $today);
check('2.4 an invalid approval says why', strpos((string)field(field($hardApprovals, 'Rejected'), 'Reason'), 'REJECTED') !== FALSE && strpos((string)field(field($hardApprovals, 'Adopted Forever'), 'Reason'), 'never expires') !== FALSE
  && strpos((string)field(field($hardApprovals, 'Bad Expiry'), 'Reason'), '13/01/2027') !== FALSE && strpos((string)field(field($hardApprovals, 'Status Continued'), 'Reason'), 'Status on more than one line') !== FALSE
  && strpos((string)field(field($hardApprovals, 'Expiry Continued'), 'Reason'), 'Expires on on more than one line') !== FALSE && strpos((string)field(field($hardApprovals, 'No Expiry'), 'Reason'), 'no Expires on') !== FALSE,
  json_encode(field($hardApprovals, 'Rejected')));
check('2.5 the same record a day later holds what expired today as lapsed, & the request kept each day apart',
  field(field(readApprovalRecord($hardRecord, gmdate('Y-m-d', strtotime('+1 day')))[1], 'Current Today'), 'State') === 'lapsed' && field(field(readApprovalRecord($hardRecord, $today)[1], 'Current Today'), 'State') === 'current');
$smallSections = array('Kept Current' => approvalLines('ADOPTED', $future), 'Kept Lapsed' => approvalLines('ADOPTED', $yesterday), 'Kept Unaudited' => approvalLines(NULL, NULL));
$smallText = recordText($smallSections);
$otherRecords = array(
  'crlf' => writeScratchFile($recordFolder.'/crlf.txt', str_replace("\n", "\r\n", $smallText), 0644),
  'cr' => writeScratchFile($recordFolder.'/cr.txt', str_replace("\n", "\r", $smallText), 0644),
  'bom' => writeScratchFile($recordFolder.'/bom.txt', "\xEF\xBB\xBF".$smallText, 0644),
  'notrecord' => writeScratchFile($recordFolder.'/notrecord.txt', recordText($smallSections, FALSE), 0644),
  'empty' => writeScratchFile($recordFolder.'/empty.txt', '', 0644),
  'missing' => $recordFolder.'/missing.txt',
  'nothing' => writeScratchFile($recordFolder.'/nothing.txt', recordText(array()), 0644));
$smallStates = array('Kept Current' => array('current', $future), 'Kept Lapsed' => array('lapsed', $yesterday), 'Kept Unaudited' => array('unaudited', ''));
check('2.6 a record written with CRLF reads as one written with LF', engineStates($otherRecords['crlf']) === $smallStates, json_encode(engineStates($otherRecords['crlf'])));
check('2.7 a record written with CR alone reads the same', engineStates($otherRecords['cr']) === $smallStates, json_encode(engineStates($otherRecords['cr'])));
check('2.8 a record that opens with a byte order mark reads the same', engineStates($otherRecords['bom']) === $smallStates, json_encode(engineStates($otherRecords['bom'])));
check('2.9 a text with no About This Record, an empty file & a missing one are each no record', engineStates($otherRecords['notrecord']) === array('' => array('unread', ''))
  && engineStates($otherRecords['empty']) === array('' => array('unread', '')) && engineStates($otherRecords['missing']) === array('' => array('unread', '')));
check('2.10 a record of no dependency is read, & holds nothing', readApprovalRecord($otherRecords['nothing'], $today) === array(TRUE, array()));


// Part 3. The approvals tool's --states judges each approval as the Engine does, on every record above & on every record in the tree.
$toolOnMadeUp = toolStates(array_merge(array($hardRecord), array_values($otherRecords)));
foreach (array_merge(array('hard' => $hardRecord), $otherRecords) as $recordName => $recordPath) {
  // The tool prints nothing for a record of no dependency, as the Engine reads nothing from one.
  check('3.1 the tool & the Engine judge the '.$recordName.' record alike', ($toolOnMadeUp[$recordPath] ?? array()) === engineStates($recordPath),
    json_encode($toolOnMadeUp[$recordPath] ?? NULL).' / '.json_encode(engineStates($recordPath))); }
$toolOnTree = toolStates(array());
$treeAgrees = TRUE;
$treeDisagreements = array();
$treeStateCounts = array();
foreach ($toolOnTree as $recordPath => $recordStates) {
  if (engineStates($recordPath) !== $recordStates) {
    $treeAgrees = FALSE;
    $treeDisagreements[] = $recordPath; }
  foreach ($recordStates as $recordState) $treeStateCounts[$recordState[0]] = ($treeStateCounts[$recordState[0]] ?? 0) + 1; }
check('3.2 the tool & the Engine judge every one of the '.count($toolOnTree).' records the tree should hold alike', $treeAgrees && count($toolOnTree) > 0, implode(', ', $treeDisagreements));
check('3.3 the tree\'s records were read rather than found missing', !isset($treeStateCounts['unread']) && array_sum($treeStateCounts) > 0, json_encode($treeStateCounts));
list ($checkStatus, $checkSaid) = runCommand(array('python3', '-I', '-B', $approvalsTool, '--check'));
// --check reads the dependencies the tool plans for each record, & --states every section a record holds, which are the same once the
// tool has refreshed the records for the tree's manifest. A tree whose records were written for another manifest, as a kit's Starter
// is, holds sections its plan does not name, & --check is not asked about those. So the plan is read from the tool itself, & every
// approval it plans that --states finds unaudited, lapsed or invalid must be a finding --check prints.
list ($planStatus, $planSaid) = runCommand(array('python3', '-I', '-B', '-c', "import importlib.util, json, sys\nspec = importlib.util.spec_from_file_location('approvals', sys.argv[1])\n"
  ."tool = importlib.util.module_from_spec(spec)\nspec.loader.exec_module(tool)\nprint(json.dumps([[planned[0], name] for planned in tool.plan_records(sys.argv[2]) for name in planned[3]]))", $approvalsTool, $tree));
$plannedPairs = json_decode(trim($planSaid), TRUE);
$unreportedPairs = array();
$reportablePairs = 0;
if (is_array($plannedPairs)) foreach ($plannedPairs as $plannedPair) {
  if (!in_array($toolOnTree[$plannedPair[0]][$plannedPair[1]][0] ?? '', array('unaudited', 'lapsed', 'invalid'), TRUE)) continue;
  $reportablePairs++;
  $shownRecord = substr($plannedPair[0], strlen($tree) + 1);
  if (preg_match('/^  [A-Z]+ +'.preg_quote($shownRecord, '/').' :: '.preg_quote($plannedPair[1], '/').'( |$)/m', $checkSaid) !== 1) $unreportedPairs[] = $shownRecord.' :: '.$plannedPair[1]; }
check('3.4 --check names every approval it plans that --states finds unaudited, lapsed or invalid in the tree',
  $planStatus === 0 && is_array($plannedPairs) && count($plannedPairs) > 0 && $unreportedPairs === array(), $reportablePairs.' to report. '.implode(' | ', array_slice($unreportedPairs, 0, 4)).' '.substr($planSaid, 0, 300));

// The two judge by one date, UTC's, wherever each runs, from v5.1.8, Purple_Team NCR-0017. The host is put a day ahead of UTC or a day behind
// it & PHP on the other side, & at any hour one of the two has another date than UTC's. What expired yesterday has lapsed for both, & what
// expires today has for neither.
$zonesDiffer = FALSE;
$phpZone = date_default_timezone_get();
$midnightRecord = writeScratchFile($recordFolder.'/midnight.txt', recordText(array('Yesterday' => approvalLines('ADOPTED', $yesterday), 'Today' => approvalLines('ADOPTED', $todayWritten), 'Tomorrow' => approvalLines('ADOPTED', gmdate('m/d/Y', strtotime('+1 day'))))), 0644);
$midnightStates = array('Yesterday' => 'lapsed', 'Today' => 'current', 'Tomorrow' => 'current');
foreach (array('ahead' => array('AHD-14', 'Etc/GMT+12'), 'behind' => array('BHD+12', 'Etc/GMT-14')) as $hostSide => $zonePair) {
  if (!date_default_timezone_set($zonePair[1])) testStop('This PHP does not know '.$zonePair[1].', so its clock cannot be put on the other side of UTC.');
  if (date('Y-m-d') !== gmdate('Y-m-d')) $zonesDiffer = TRUE;
  $toolFound = array_map(function ($foundState) { return $foundState[0]; }, (array)(toolStates(array($midnightRecord), $zonePair[0])[$midnightRecord] ?? array()));
  $engineFound = array();
  foreach (checkApprovals(array('Midnight' => $midnightRecord), '') as $approvalFinding) $engineFound[$approvalFinding['Name']] = $approvalFinding['State'];
  check('3.5 with the host '.$hostSide.' of UTC & PHP on the other side, the tool judges by UTC\'s date', $toolFound === $midnightStates, json_encode($toolFound));
  check('3.6 & so does the Engine, for what --check-depends prints', $engineFound === $midnightStates, json_encode($engineFound));
  setHooks(array('loadDependencyKnowledge' => function ($arguments) { return array('answer', array(TRUE, TRUE)); }));
  $InstLoc = makeFolder(scratchPath('midnight'), 0755);
  writeScratchFile(makeFolder($InstLoc.'/Resources/Pipelines/Midnight', 0755).'/DEPENDENCY_APPROVALS.txt', (string)file_get_contents($midnightRecord), 0644);
  list ($approvalsAreCurrent, $lackingApprovals, $recordWasRead) = \pipe\pipelineApprovalsAreCurrent('Midnight');
  check('3.7 & for what a pipeline is offered by', $approvalsAreCurrent === FALSE && $recordWasRead === TRUE && array_keys($lackingApprovals) === array('Yesterday'), json_encode($lackingApprovals));
  setHooks(array());
  $InstLoc = $tree; }
date_default_timezone_set($phpZone);
check('3.8 one of the two had another date than UTC\'s, so the two were told apart', $zonesDiffer);

// When an approval may expire, MN-0006's rule, from v5.1.8, WO-0008. Each line is the day it was given, the day it expires & whether --check says
// that is outside the policy. The seventh is PyMeshLab's, a final approval that ends on the next 1 January although it might have run on.
$policyLines = array(array('11/01/2026', '01/01/2028', FALSE), array('10/31/2026', '01/01/2028', TRUE), array('10/31/2026', '01/01/2027', FALSE), array('12/31/2026', '01/01/2028', FALSE), array('12/31/2026', '01/01/2029', TRUE),
  array('01/01/2027', '01/01/2028', FALSE), array('12/10/2026', '01/01/2027', FALSE), array('12/10/2026', '12/31/2027', TRUE), array('06/01/2026', '06/01/2027', TRUE), array('12/10/2026', '01/01/2026', TRUE), array('01/01/2027', '01/01/2027', TRUE),
  array('2026-11-01', '2028-01-01', FALSE), array('12/01/9998', '01/01/9999', FALSE), array('12/01/9999', '01/01/9999', TRUE));
$policyAnswers = pythonAnswer("import io, contextlib, datetime\nanswers = []\nfor approved, expires, outside in given:\n  said = io.StringIO()\n  with contextlib.redirect_stdout(said):\n"
  ."    tool.check_approval('record', 'Tool', {'Status': 'ADOPTED', 'Approved on': approved, 'Expires on': expires, 'Audited by': 'A tester'}, datetime.date(2026, 12, 15))\n  answers.append(said.getvalue())\nprint(json.dumps(answers))", $policyLines);
$policyWrong = array();
foreach ($policyLines as $lineIndex => $policyLine) if ((strpos((string)($policyAnswers[$lineIndex] ?? 'OFFPOLICY none'), 'OFFPOLICY') !== FALSE) !== $policyLine[2]) $policyWrong[] = $policyLine[0].' to '.$policyLine[1].': '.($policyAnswers[$lineIndex] ?? '');
check('3.9 an approval given from November runs to 1 January of the year after next at the latest, one given before to the next, & either may end sooner', is_array($policyAnswers) && $policyWrong === array(), implode(' | ', $policyWrong));
check('3.10 & the finding names both days & the latest the approval may run to', strpos((string)($policyAnswers[1] ?? ''), 'OFFPOLICY record :: Tool expires on 01/01/2028. An approval given on 10/31/2026 expires on a 1 January after that, & no later than 01/01/2027.') !== FALSE, (string)($policyAnswers[1] ?? ''));

// What --check judged of what the records hold, from v5.1.8, so a part is never taken for the whole. The plan was read from the tool above.
$heldCount = array_sum(array_map('count', $toolOnTree));
$judgedCount = 0;
if (is_array($plannedPairs)) foreach ($plannedPairs as $plannedPair) if (isset($toolOnTree[$plannedPair[0]][$plannedPair[1]])) $judgedCount++;
check('3.11 --check says how many of the approvals the records hold it judged, & where others were not looked at', strpos($checkSaid, 'Judged '.$judgedCount.' of the '.$heldCount.' approval(s) these records hold, on '.$today.' in UTC.') !== FALSE
  && ($judgedCount === $heldCount) === (strpos($checkSaid, ' were not looked at.') === FALSE), $judgedCount.' of '.$heldCount.'. '.substr($checkSaid, -400));


// Part 4. checkApprovals() & showApprovalFindings(), what --setup --check-depends prints.
$oneRecord = writeScratchFile($recordFolder.'/one.txt', recordText(array('Alpha' => approvalLines('ADOPTED', $future), 'Beta' => approvalLines('ADOPTED', '01/01/2020'), 'Gamma' => approvalLines(NULL, NULL))), 0644);
$twoRecord = writeScratchFile($recordFolder.'/two.txt', recordText(array('Beta' => approvalLines('ADOPTED', '01/01/2020'), 'Delta' => approvalLines('REJECTED', $future))), 0644);
$checkRecords = array('One' => $oneRecord, 'Two' => $twoRecord, 'Three' => $recordFolder.'/three.txt');
$approvalFindings = checkApprovals($checkRecords, '');
check('4.1 checkApprovals() gives one finding for each approval & one for the record it could not read', count($approvalFindings) === 6
  && array_map(function ($approvalFinding) { return $approvalFinding['Record'].':'.$approvalFinding['Name'].':'.$approvalFinding['State']; }, $approvalFindings)
    === array('One:Alpha:current', 'One:Beta:lapsed', 'One:Gamma:unaudited', 'Two:Beta:lapsed', 'Two:Delta:invalid', 'Three::unread'), json_encode($approvalFindings));
$RequireCurrentDependencyApprovals = FALSE;
list ($linesPrinted, $findingsText) = printedBy(function () use ($approvalFindings) { return showApprovalFindings($approvalFindings); });
check('4.2 the table names each that is not current once for each state & expiry, with every record that holds it so', $linesPrinted === 4
  && preg_match('/^APPROVAL\s+STATE\s+EXPIRES ON\s+RECORD$/m', $findingsText) === 1 && preg_match('/^Beta\s+lapsed\s+01\/01\/2020\s+One, Two$/m', $findingsText) === 1
  && preg_match('/^Gamma\s+not yet audited\s+-\s+One$/m', $findingsText) === 1 && preg_match('/^Delta\s+invalid\s+'.preg_quote($future, '/').'\s+Two$/m', $findingsText) === 1
  && preg_match('/^-\s+no record\s+-\s+Three$/m', $findingsText) === 1, $findingsText);
check('4.3 an invalid approval says why beneath it, & a record not read says where it is', strpos($findingsText, 'It has the status REJECTED, which approves nothing. A status is ADOPTED or OWNED.') !== FALSE
  && strpos($findingsText, $recordFolder.'/three.txt cannot be read, so it approves nothing.') !== FALSE, $findingsText);
check('4.4 the counts say what is current too, & that nothing is refused while the setting is FALSE',
  strpos($findingsText, 'Of 5 approval(s), 1 current, 2 lapsed, 1 invalid & 1 not yet audited. 1 record(s) could not be read.') !== FALSE
  && strpos($findingsText, '--Require Current Dependency Approvals-- is FALSE, so nothing is refused for them') !== FALSE, $findingsText);
$RequireCurrentDependencyApprovals = TRUE;
list (, $findingsText) = printedBy(function () use ($approvalFindings) { return showApprovalFindings($approvalFindings); });
check('4.5 with the setting TRUE it says a pipeline whose record holds one is not offered', strpos($findingsText, '--Require Current Dependency Approvals-- is TRUE, so a pipeline whose record holds one that is not current is not offered.') !== FALSE, $findingsText);
$RequireCurrentDependencyApprovals = FALSE;
setHooks(array('verifyDependsManifest' => function ($arguments) { return array('answer', array(TRUE, array(array('Name' => 'Alpha', 'Subsystem' => 'Ebooks'), array('Name' => 'Beta', 'Subsystem' => 'Archives'),
  array('Name' => 'Delta', 'Subsystem' => 'Ebooks')), 'v0.0.0')); }));
list ($linesPrinted, $findingsText) = printedBy(function () use ($checkRecords) { return showApprovalFindings(\chk\checkApprovals($checkRecords, 'nothing matches')); });
check('4.6 a filter that matches no subsystem keeps nothing, & says so', $linesPrinted === 0 && strpos($findingsText, 'No approval record names a dependency this checked.') !== FALSE, $findingsText);
$partFindings = \chk\checkApprovals($checkRecords, 'ebook');
$filteredFindings = \chk\checkApprovals($checkRecords, 'ebooks');
check('4.7 a filter keeps the approvals of the dependencies whose subsystem it names, in any case, & no record that was not read, & a part of a word names none', array_map(function ($approvalFinding) { return $approvalFinding['Record'].':'.$approvalFinding['Name']; }, $filteredFindings)
  === array('One:Alpha', 'Two:Delta') && $partFindings === array(), json_encode(array($filteredFindings, $partFindings)));
setHooks(array());
$currentRecord = writeScratchFile($recordFolder.'/current.txt', recordText(array('Alpha' => approvalLines('ADOPTED', '2999-01-01'), 'Omega' => approvalLines('OWNED', 'NOT APPLICABLE, OWNED'))), 0644);
list ($linesPrinted, $findingsText) = printedBy(function () use ($currentRecord) { return showApprovalFindings(checkApprovals(array('Current' => $currentRecord), '')); });
check('4.8 where every approval is current it prints no table & says so', $linesPrinted === 0 && trim($findingsText) === 'Every approval the records hold is current, 2 in all.', $findingsText);


// Part 5. The Pipeline Core: what a pipeline's record lets a page offer, & lets run.
$installFolder = makeFolder(scratchPath('install'), 0755);
$InstLoc = $installFolder;
$pipelineRecords = array('Fresh' => array('Fresh Tool' => approvalLines('ADOPTED', $future), 'Owned Tool' => approvalLines('OWNED', 'NOT APPLICABLE, OWNED')),
  'Stale' => array('Old Tool' => approvalLines('ADOPTED', $yesterday), 'Never' => approvalLines(NULL, NULL)),
  'Twice' => array('First Old' => approvalLines('ADOPTED', $yesterday), 'Second Old' => approvalLines('OWNED', '2020-06-01')),
  'Unaudited' => array('Never' => approvalLines(NULL, NULL)),
  'Scan' => array('Scan Tool' => approvalLines('ADOPTED', $future)), 'Badscan' => array('Never' => approvalLines(NULL, NULL)));
foreach ($pipelineRecords as $pipelineName => $recordSections) writeScratchFile(makeFolder($installFolder.'/Resources/Pipelines/'.$pipelineName, 0755).'/DEPENDENCY_APPROVALS.txt', recordText($recordSections), 0644);
makeFolder($installFolder.'/Resources/Pipelines/Norecord', 0755);
foreach (array('Fresh', 'Stale', 'Twice', 'Unaudited', 'Norecord', 'Scan', 'Badscan') as $pipelineName) $Pipelines[$pipelineName] = array('Folder' => $pipelineName, 'DisplayName' => $pipelineName.' Shown',
  'Kind' => (in_array($pipelineName, array('Scan', 'Badscan'), TRUE) ? 'scanner' : 'conversion'), 'Family' => ($pipelineName === 'Scan' ? 'goodscan' : ($pipelineName === 'Badscan' ? 'badscan' : $pipelineName)),
  'EntryPoint' => 'approvalsEntryPoint', 'HasConverter' => FALSE, 'ConverterPath' => '', 'SharedModules' => array('approvalsModule'), 'Usage' => array('web', 'gui'));
$toolsInstalled = TRUE;
$coreLoads = TRUE;
$baseHooks = array('loadDependencyKnowledge' => function ($arguments) { global $coreLoads; return array('answer', array(TRUE, $coreLoads)); },
  'pipelineToolsAreInstalled' => function ($arguments) { global $toolsInstalled; return array('answer', array($toolsInstalled, $toolsInstalled ? array() : array('Fresh Tool'))); },
  'loadSharedModule' => function ($arguments) { return array('answer', TRUE); });
setHooks($baseHooks);
check('5.1 pipelineApprovalRecordPath() names the record in the pipeline\'s folder', pipelineApprovalRecordPath('Fresh') === $installFolder.'/Resources/Pipelines/Fresh/DEPENDENCY_APPROVALS.txt');
check('5.2 applicationApprovalRecordPath() names the record in Documentation', applicationApprovalRecordPath() === $installFolder.'/Documentation/DEPENDENCY_APPROVALS.txt');
check('5.3 a record whose every approval is current approves the pipeline', \pipe\pipelineApprovalsAreCurrent('Fresh') === array(TRUE, array(), TRUE));
list ($approvalsAreCurrent, $lackingApprovals, $recordWasRead) = \pipe\pipelineApprovalsAreCurrent('Stale');
check('5.4 a record with an approval lapsed & one never given approves nothing, & names both', $approvalsAreCurrent === FALSE && $recordWasRead === TRUE
  && array_keys($lackingApprovals) === array('Old Tool', 'Never') && field(field($lackingApprovals, 'Old Tool'), 'State') === 'lapsed' && field(field($lackingApprovals, 'Never'), 'State') === 'unaudited', json_encode($lackingApprovals));
check('5.5 a pipeline with no record is approved by nothing', \pipe\pipelineApprovalsAreCurrent('Norecord') === array(FALSE, array(), FALSE));
$coreLoads = FALSE;
$ApprovalRecordCache = array();
check('5.6 where the Dependency Core cannot be loaded no record is read, & nothing is approved', \pipe\pipelineApprovalsAreCurrent('Fresh') === array(FALSE, array(), FALSE) && $ApprovalRecordCache === array());
$coreLoads = TRUE;
$RequireCurrentDependencyApprovals = FALSE;
$ApprovalRecordCache = array();
check('5.7 with the setting FALSE a pipeline is offered whatever its record says, & no record is read', \pipe\pipelineMayBeOffered('Stale') === array(TRUE, array(), array(), TRUE)
  && \pipe\pipelineMayBeOffered('Norecord') === array(TRUE, array(), array(), TRUE) && $ApprovalRecordCache === array());
$toolsInstalled = FALSE;
check('5.8 with the setting FALSE a pipeline whose tools are missing is not offered, as before', \pipe\pipelineMayBeOffered('Fresh') === array(FALSE, array('Fresh Tool'), array(), TRUE));
$toolsInstalled = TRUE;
$RequireCurrentDependencyApprovals = TRUE;
list ($pipelineIsOffered, $unmetRequirements, $lackingApprovals, $recordWasRead) = \pipe\pipelineMayBeOffered('Stale');
check('5.9 with the setting TRUE a pipeline whose record holds an approval that is not current is not offered, & names them', $pipelineIsOffered === FALSE && $unmetRequirements === array()
  && array_keys($lackingApprovals) === array('Old Tool', 'Never') && $recordWasRead === TRUE);
check('5.10 with the setting TRUE a pipeline its record approves is offered', \pipe\pipelineMayBeOffered('Fresh') === array(TRUE, array(), array(), TRUE));
check('5.11 with the setting TRUE a pipeline with no record is not offered', \pipe\pipelineMayBeOffered('Norecord') === array(FALSE, array(), array(), FALSE));
$toolsInstalled = FALSE;
check('5.12 with the setting TRUE a pipeline missing its tools is not offered, & says which', \pipe\pipelineMayBeOffered('Fresh') === array(FALSE, array('Fresh Tool'), array(), TRUE));
$toolsInstalled = TRUE;
// What an operation may take or make is the Pipeline Core's to say, from v5.1.8, & each product copied four functions that asked it until then.
liftFunctionsInto('pipe', $pipelineFile, array('pipelineIsOffered', 'operationFamilyFormats', 'metadataOperationFormats', 'previewOperationFormats'), array());
liftFunctions($tree.'/Resources/Kernel/kernel.php', array_values(array_filter(array('applicationSetting'), function ($name) { return !function_exists($name); })), array());
$keptPipelines = $Pipelines;
$keptState = array($PipelineCoreActive ?? NULL, $EngineSettingNames ?? NULL);
$PipelineCoreActive = TRUE;
$Pipelines = array('Fresh' => array('Kind' => 'operation', 'Family' => 'Preview', 'Input' => array('OBJ', 'stl', 'ply'), 'Output' => array('jpg')), 'Norecord' => array('Kind' => 'operation', 'Family' => 'Metadata', 'Input' => array('jpg', 'pdf'), 'Output' => array('jpg', 'pdf')),
  'Stale' => array('Kind' => 'conversion', 'Family' => 'Metadata', 'Input' => array('doc'), 'Output' => array('doc')));
$EngineSettingNames = array();
check('5.12a the formats of an operation are what the pipelines of its family declare, in lower case, & no conversion\'s, & of a pipeline that may not be offered none', \pipe\operationFamilyFormats('Preview', 'Input', TRUE) === array('obj', 'stl', 'ply') && \pipe\operationFamilyFormats('Preview', 'Output', TRUE) === array('jpg')
  && \pipe\metadataOperationFormats() === array() && \pipe\operationFamilyFormats('Metadata', 'Input', FALSE) === array('jpg', 'pdf'), json_encode(array(\pipe\operationFamilyFormats('Preview', 'Input', TRUE), \pipe\metadataOperationFormats())));
check('5.12b an application that maps no model formats has a picture drawn of every one the Preview pipeline reads', \pipe\previewOperationFormats() === array('obj', 'stl', 'ply'), json_encode(\pipe\previewOperationFormats()));
$ModelInputArray = array('STL', 'dae', 'obj');
$EngineSettingNames = array('ModelInputFormats' => 'ModelInputArray');
check('5.12c & one that maps them of no other', \pipe\previewOperationFormats() === array('obj', 'stl'), json_encode(\pipe\previewOperationFormats()));
$PipelineCoreActive = FALSE;
check('5.12d nothing is offered while the core has verified no pipeline', \pipe\operationFamilyFormats('Preview', 'Input', FALSE) === array());
$Pipelines = $keptPipelines;
list ($PipelineCoreActive, $EngineSettingNames) = $keptState;
$toolsInstalled = TRUE;
$RequireCurrentDependencyApprovals = FALSE;
$ApprovalWarningsGiven = array();
$TestLog = array();
check('5.13 with the setting FALSE a pipeline on a lapsed approval runs', \pipe\approvalsLetPipelineRun('Stale') === TRUE);
check('5.14 & says so once, naming what lapsed & not what was never given', warningsLogged() === array('WARNING!!! The Stale pipeline runs on a lapsed approval of Old Tool. Its DEPENDENCY_APPROVALS.txt is due a fresh audit.'), json_encode(warningsLogged()));
check('5.15 a second load in the request runs it again & says nothing more', \pipe\approvalsLetPipelineRun('Stale') === TRUE && count(warningsLogged()) === 1);
$TestLog = array();
check('5.16 two lapsed approvals are named together', \pipe\approvalsLetPipelineRun('Twice') === TRUE
  && warningsLogged() === array('WARNING!!! The Twice pipeline runs on lapsed approvals of First Old & Second Old. Its DEPENDENCY_APPROVALS.txt is due a fresh audit.'), json_encode(warningsLogged()));
$TestLog = array();
check('5.17 with the setting FALSE an approval never given, & a record that is missing, run & say nothing', \pipe\approvalsLetPipelineRun('Unaudited') === TRUE && \pipe\approvalsLetPipelineRun('Norecord') === TRUE
  && \pipe\approvalsLetPipelineRun('Fresh') === TRUE && warningsLogged() === array(), json_encode(warningsLogged()));
$RequireCurrentDependencyApprovals = TRUE;
$ApprovalWarningsGiven = array();
$TestLog = array();
check('5.18 with the setting TRUE a pipeline whose record holds one that is not current does not run', \pipe\approvalsLetPipelineRun('Stale') === FALSE);
check('5.19 & says why once, naming every one', warningsLogged() === array('WARNING!!! The Stale pipeline was refused, because --Require Current Dependency Approvals-- is TRUE & its record holds no current approval of Old Tool & Never.'), json_encode(warningsLogged()));
check('5.20 a second load in the request is refused again & says nothing more', \pipe\approvalsLetPipelineRun('Stale') === FALSE && count(warningsLogged()) === 1);
$TestLog = array();
check('5.21 with the setting TRUE a pipeline with no record does not run, & says its record cannot be read', \pipe\approvalsLetPipelineRun('Norecord') === FALSE
  && warningsLogged() === array('WARNING!!! The Norecord pipeline was refused, because --Require Current Dependency Approvals-- is TRUE & its DEPENDENCY_APPROVALS.txt cannot be read.'), json_encode(warningsLogged()));
$TestLog = array();
check('5.22 with the setting TRUE a pipeline its record approves runs & says nothing', \pipe\approvalsLetPipelineRun('Fresh') === TRUE && warningsLogged() === array());
$ApprovalWarningsGiven = array();
$TestLog = array();
setHooks($baseHooks);
check('5.23 loadPipelineCore() refuses a pipeline its approvals do not let run, before it loads a shared module', \pipe\loadPipelineCore('Stale') === array(FALSE, 'approvalsEntryPoint')
  && !isset($GLOBALS['TestHookCalls']['loadSharedModule']) && count(warningsLogged()) === 1, json_encode(warningsLogged()));
check('5.24 loadPipelineCore() loads a pipeline its record approves, & its shared modules', \pipe\loadPipelineCore('Fresh') === array(TRUE, 'approvalsEntryPoint') && ($GLOBALS['TestHookCalls']['loadSharedModule'] ?? 0) === 1);
$RequireCurrentDependencyApprovals = FALSE;
$ApprovalWarningsGiven = array();
$TestLog = array();
check('5.25 with the setting FALSE loadPipelineCore() loads a pipeline on a lapsed approval & warns once', \pipe\loadPipelineCore('Stale') === array(TRUE, 'approvalsEntryPoint')
  && \pipe\loadPipelineCore('Stale') === array(TRUE, 'approvalsEntryPoint') && count(warningsLogged()) === 1, json_encode(warningsLogged()));
$RequireCurrentDependencyApprovals = TRUE;
check('5.26 with the setting TRUE a scanner its record approves is installed, & one it does not approve is not', \pipe\scannerIsInstalled('goodscan') === TRUE && \pipe\scannerIsInstalled('badscan') === FALSE);
$RequireCurrentDependencyApprovals = FALSE;
check('5.27 with the setting FALSE both scanners are installed', \pipe\scannerIsInstalled('goodscan') === TRUE && \pipe\scannerIsInstalled('badscan') === TRUE);
setHooks(array());


// Part 6. A conversion whose pipeline would not load ends with what was refused, & never with 34003.
$conversionHooks = array('getExtension' => function ($arguments) { return array('answer', 'epub'); },
  'resolvePipelineCandidates' => function ($arguments) { global $candidateFolders; return array('answer', array(TRUE, $candidateFolders)); },
  'loadPipelineCore' => function ($arguments) { return array('answer', ((string)$arguments[0] === 'Loads' ? array(TRUE, 'approvalsConverter') : array(FALSE, 'approvalsEntryPoint'))); },
  'judgeInputAtGate' => function ($arguments) { return array('answer', array('open', (string)$arguments[1], '')); },
  'removeGateFolder' => function ($arguments) { return array('answer', TRUE); },
  'pipelineOutputIsUsable' => function ($arguments) { return array('answer', array(TRUE, '')); });
$candidateFolders = array('Refused');
$TestLog = array();
setHooks($conversionHooks);
$conversionResult = \conv\runConversion('Ebook', '/nowhere/in.epub', '/nowhere/out.pdf', 'pdf', 0, 0, 0, 0);
check('6.1 a conversion whose one pipeline would not load fails with errors', $conversionResult[0] === FALSE && $conversionResult[1] === TRUE, json_encode($conversionResult));
check('6.2 & raises no 34003, because the pipeline said why', count(array_filter($TestLog, function ($logLine) { return strpos($logLine, 'ERROR!!! 34003') === 0; })) === 0, json_encode($TestLog));
$candidateFolders = array('Refused', 'Loads');
$TestLog = array();
$conversionResult = \conv\runConversion('Ebook', '/nowhere/in.epub', '/nowhere/out.pdf', 'pdf', 0, 0, 0, 0);
check('6.3 where the next candidate loads, it converts & the conversion succeeds without errors', $conversionResult[0] === TRUE && $conversionResult[1] === FALSE && $conversionResult[2] === '/nowhere/out.pdf', json_encode($conversionResult));
setHooks(array());


// Part 7. -v's section, from engine.php's approvalRecordsInUse() & printApprovalSection().
writeScratchFile(makeFolder($installFolder.'/Documentation', 0755).'/DEPENDENCY_APPROVALS.txt', recordText(array('Engine Tool' => approvalLines(NULL, NULL), 'Shell Tool' => approvalLines('ADOPTED', $future))), 0644);
$Pipelines = array('Fresh' => array('DisplayName' => 'Same Name'), 'Stale' => array('DisplayName' => 'Same Name'), 'Norecord' => array('DisplayName' => 'No Record'),
  'Unaudited' => array('DisplayName' => 'Optical Character Recognition'));
check('7.1 approvalRecordsInUse() names the application first, then each verified pipeline, & tells two shown alike apart by folder', approvalRecordsInUse() === array('Suite App' => $installFolder.'/Documentation/DEPENDENCY_APPROVALS.txt',
  'Same Name' => $installFolder.'/Resources/Pipelines/Fresh/DEPENDENCY_APPROVALS.txt', 'Same Name (Stale)' => $installFolder.'/Resources/Pipelines/Stale/DEPENDENCY_APPROVALS.txt',
  'No Record' => $installFolder.'/Resources/Pipelines/Norecord/DEPENDENCY_APPROVALS.txt', 'Optical Character Recognition' => $installFolder.'/Resources/Pipelines/Unaudited/DEPENDENCY_APPROVALS.txt'),
  json_encode(approvalRecordsInUse()));
list ($sectionWasPrinted, $sectionText) = printedBy('printApprovalSection');
check('7.2 printApprovalSection() prints the section & counts what is current in every record', $sectionWasPrinted === TRUE && strpos($sectionText, PHP_EOL.'Dependency approvals'.PHP_EOL) === 0
  && preg_match('/^  Approvals {19}3 of 7 current, in 5 records$/m', $sectionText) === 1, $sectionText);
check('7.3 each record that holds one not current names them by state in a line of its own', preg_match('/^  Suite App {19}NOT YET AUDITED, Engine Tool$/m', $sectionText) === 1
  && preg_match('/^  Same Name \(Stale\) {11}LAPSED, Old Tool\. NOT YET AUDITED, Never$/m', $sectionText) === 1
  && preg_match('/^  No Record {19}NO RECORD, its DEPENDENCY_APPROVALS\.txt cannot be read$/m', $sectionText) === 1, $sectionText);
check('7.3a a name as long as the column is still followed by a space', preg_match('/^  Optical Character Recognition NOT YET AUDITED, Never$/m', $sectionText) === 1, $sectionText);
check('7.4 a record whose every approval is current has no line, & no line says FAILED', preg_match('/^  Same Name {19}/m', $sectionText) === 0 && strpos($sectionText, 'FAILED') === FALSE, $sectionText);

// Part 8. The approvals tool's --refresh & --readme leave as it is what names a dependency the tree's manifest does not hold, from v5.1.0.
// A tree that carries pipelines it does not accept, as the kit's Starter does, has a manifest that does not hold what their records name.
// A refresh there dropped every such section & the approval in it, & HRCloud3 lost 27 records' sections that way. This tree is made up.
$refreshTree = scratchPath('refresh-tree');
foreach (array('Documentation/Build', 'Resources/Engine', 'Resources/Contract', 'Resources/Pipelines/Known', 'Resources/Pipelines/Carried') as $refreshFolder) makeFolder($refreshTree.'/'.$refreshFolder, 0755);
writeScratchFile($refreshTree.'/Documentation/Build/engine-approvals.py', (string)file_get_contents($approvalsTool), 0644);
writeScratchFile($refreshTree.'/Resources/Engine/depends.php', (string)file_get_contents($tree.'/Resources/Engine/depends.php'), 0644);
writeScratchFile($refreshTree.'/Resources/Contract/depends.php', "<?php\n\$DependsManifest = array(\n  array('Name' => 'Known Tool', 'Binary' => 'knowntool', 'Type' => 'apt', 'Package' => 'knowntool', 'MinimumVersion' => '',\n"
  ."    'VersionCommand' => 'knowntool --version', 'Subsystem' => 'Suite Things', 'Required' => FALSE, 'License' => 'MIT',\n    'Source' => 'https://example.com/known', 'Purpose' => 'Is known to this tree.'));\n", 0644);
foreach (array('Known' => array('Known Tool', 'Suite Things'), 'Carried' => array('Absent Tool', 'Absent Things')) as $refreshPipeline => $refreshFacts) {
  writeScratchFile($refreshTree.'/Resources/Pipelines/'.$refreshPipeline.'/pipelineConfig.php', "<?php\n\$PipelineVersion = 'v1.0.0';\n\$PipelineDisplayName = '".$refreshPipeline."';\n"
    ."\$PipelineSubsystem = '".$refreshFacts[1]."';\n\$PipelineDependencies = array('".$refreshFacts[0]."');\n", 0644);
  writeScratchFile($refreshTree.'/Resources/Pipelines/'.$refreshPipeline.'/README.md', 'A README written by hand for '.$refreshPipeline.".\n", 0644); }
$carriedRecord = recordText(array('Absent Tool' => approvalLines('ADOPTED', $future)));
$knownRecord = str_replace('Does what the test needs.', 'A fact the manifest no longer says.', recordText(array('Known Tool' => approvalLines('ADOPTED', $future))));
writeScratchFile($refreshTree.'/Resources/Pipelines/Carried/DEPENDENCY_APPROVALS.txt', $carriedRecord, 0644);
writeScratchFile($refreshTree.'/Resources/Pipelines/Known/DEPENDENCY_APPROVALS.txt', $knownRecord, 0644);
list ($refreshStatus, $refreshSaid) = runCommand(array('python3', '-I', '-B', $refreshTree.'/Documentation/Build/engine-approvals.py', '--refresh'));
$carriedAfter = (string)file_get_contents($refreshTree.'/Resources/Pipelines/Carried/DEPENDENCY_APPROVALS.txt');
$knownAfter = (string)file_get_contents($refreshTree.'/Resources/Pipelines/Known/DEPENDENCY_APPROVALS.txt');
check('8.1 a refresh leaves byte for byte a record that names a dependency the manifest does not hold, & says which', $refreshStatus === 0 && $carriedAfter === $carriedRecord
  && strpos($refreshSaid, "Left Resources/Pipelines/Carried/DEPENDENCY_APPROVALS.txt as it is, because this tree's manifest does not hold Absent Tool.") !== FALSE, $refreshSaid);
check('8.2 a record whose every dependency the manifest holds is rewritten from it, & keeps its approval', $knownAfter !== $knownRecord && strpos($knownAfter, 'Is known to this tree.') !== FALSE
  && strpos($knownAfter, 'A fact the manifest no longer says.') === FALSE && engineStates($refreshTree.'/Resources/Pipelines/Known/DEPENDENCY_APPROVALS.txt') === array('Known Tool' => array('current', $future)),
  json_encode(engineStates($refreshTree.'/Resources/Pipelines/Known/DEPENDENCY_APPROVALS.txt')));
list ($readmeStatus, $readmeSaid) = runCommand(array('python3', '-I', '-B', $refreshTree.'/Documentation/Build/engine-approvals.py', '--readme'));
check('8.3 --readme leaves the README of a pipeline that declares a dependency the manifest does not hold, & says so, & writes the other',
  $readmeStatus === 0 && (string)file_get_contents($refreshTree.'/Resources/Pipelines/Carried/README.md') === "A README written by hand for Carried.\n"
  && (string)file_get_contents($refreshTree.'/Resources/Pipelines/Known/README.md') !== "A README written by hand for Known.\n"
  && strpos($readmeSaid, "Left Resources/Pipelines/Carried/README.md as it is, because this tree's manifest does not hold Absent Tool.") !== FALSE, $readmeSaid);

// An argument the tool does not know is refused with nothing written, from v5.1.8, Purple_Team NCR-0012. With none it writes what is missing,
// so each way of asking wrongly is asked of a tree with a record missing.
$missingRecord = $refreshTree.'/Documentation/DEPENDENCY_APPROVALS.txt';
if (file_exists($missingRecord)) setAside($missingRecord);
$knownBefore = (string)file_get_contents($refreshTree.'/Resources/Pipelines/Known/DEPENDENCY_APPROVALS.txt');
foreach (array('--halp' => array('--halp'), 'a word' => array('refresh'), 'a second option' => array('--check', '--refresh'), 'an option after --states' => array('--states', '--refresh'), 'an empty one' => array('')) as $wrongName => $wrongArguments) {
  list ($wrongStatus, $wrongSaid) = runCommand(array_merge(array('python3', '-I', '-B', $refreshTree.'/Documentation/Build/engine-approvals.py'), $wrongArguments));
  check('8.4 '.$wrongName.' is refused with 2 & the usage, & nothing is written', $wrongStatus === 2 && strpos($wrongSaid, 'Nothing was written.') !== FALSE && strpos($wrongSaid, 'Usage: python3 Documentation/Build/engine-approvals.py [OPTION]') !== FALSE
    && !file_exists($missingRecord) && (string)file_get_contents($refreshTree.'/Resources/Pipelines/Known/DEPENDENCY_APPROVALS.txt') === $knownBefore, $wrongStatus.' '.$wrongSaid); }
foreach (array(array('--help'), array('-h'), array('--refresh', '--help')) as $helpArguments) {
  list ($helpStatus, $helpSaid) = runCommand(array_merge(array('python3', '-I', '-B', $refreshTree.'/Documentation/Build/engine-approvals.py'), $helpArguments));
  check('8.5 '.implode(' ', $helpArguments).' prints the usage & writes nothing', $helpStatus === 0 && strpos($helpSaid, 'Usage: python3 ') === 0 && !file_exists($missingRecord)
    && (string)file_get_contents($refreshTree.'/Resources/Pipelines/Known/DEPENDENCY_APPROVALS.txt') === $knownBefore, $helpStatus.' '.$helpSaid); }
list ($partStatus, $partSaid) = runCommand(array('python3', '-I', '-B', $refreshTree.'/Documentation/Build/engine-approvals.py', '--check'));
check('8.6 --check on a tree that carries a pipeline it does not declare says the approval it did not look at', $partStatus === 1 && strpos($partSaid, 'Judged 1 of the 2 approval(s) these records hold') !== FALSE
  && strpos($partSaid, 'This tree\'s manifest declares no more of them, so 1 were not looked at.') !== FALSE && strpos($partSaid, 'No finding') === FALSE, $partStatus.' '.$partSaid);
list ($writeStatus, $writeSaid) = runCommand(array('python3', '-I', '-B', $refreshTree.'/Documentation/Build/engine-approvals.py'));
check('8.7 with no argument it writes the record that is missing & no other', $writeStatus === 0 && is_file($missingRecord) && strpos($writeSaid, 'Wrote 1 record(s).') !== FALSE, $writeSaid);

finish('test_approvals');
