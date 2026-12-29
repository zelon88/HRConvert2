<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProprietary Engine, Copyright on 12/23/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v5.1.8.
// / This file is the looking glass. It draws what a running Engine is doing, about once a second, for --status --watch.
// /
// / It is not a manager in the sense the four the listener dispatches are. It opens no socket & runs as no role of its own.
// / The Engine pins it with them & loads it for that one command, so no request & no manager ever parses it.
// / One process draws & another asks. The one that draws is whoever ran the command, root included. The one that asks is always the web
// / server account's, holds no terminal, & hands each answer back down a pipe. The one that draws believes none of it until it is checked.
// /
// / Six rules hold everything here. Anyone may be shown it. It only looks. The instance does not feel it. Root's terminal stays root's.
// / It says what it does not know. The terminal is left as it was found.
// / See --About The Looking Glass-- in Documentation/ABOUT_MANAGERS.txt for each, & for what an application may add.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by an application.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! Engine-35000, A manager subcomponent cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The version of this manager. Read by the Engine WITHOUT executing this file.
$ManagerVersion = 'v5.1.8';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / What is handed over is checked here, before any of it is drawn.
// / A value is a whole number within its bounds or a word on a list in this file, & anything else is NULL, which is drawn as a dash.
// / So a value nobody listed shows nothing, & nobody else's text reaches a terminal root may be sitting at.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to accept a whole number within its bounds, & nothing else.
// / Accepts the value, the smallest it may be & the largest, in that order. Returns the number, or NULL where it is not one.
// / A number written as text is refused too, because nothing the Engine hands over writes one so.
function glassNumber($givenValue, $smallestValue, $largestValue) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AcceptedNumber = NULL;
  if (is_int($givenValue) && $givenValue >= $smallestValue && $givenValue <= $largestValue) $AcceptedNumber = $givenValue;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $givenValue, $smallestValue, $largestValue);
  return $AcceptedNumber; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to accept a word that is on a list, & nothing else.
// / Accepts the value & the list, in that order. Returns the word, or NULL where the list does not hold it.
function glassWord($givenValue, $acceptedWords) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AcceptedWord = NULL;
  if (is_string($givenValue) && in_array($givenValue, (array)$acceptedWords, TRUE)) $AcceptedWord = $givenValue;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $givenValue, $acceptedWords);
  return $AcceptedWord; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check the jobs & the disks a look names.
// / Accepts the look. Returns the jobs & the disks, in that order, each a list of what may be drawn.
// / A job is its pipeline's name, how long it has run & how long it may, & a disk is its free bytes, its size & its state.
// / A pipeline's name is drawn only where this application's contract accepts that pipeline. The Resource Manager asked the same before it
// / kept the name, & what it hands over is asked again here. A job that has named no pipeline hands over an empty name, & is drawn as Job.
// / Sixteen of each are read at most.
function checkedGlassLists($givenLook) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CheckedJobs = $CheckedDisks = array();
  $givenEntry = NULL;
  $jobName = $diskState = NULL;
  $longestTime = 31536000;
  $largestDisk = 1152921504606846976;
  if (isset($givenLook['Jobs']) && is_array($givenLook['Jobs'])) foreach (array_slice(array_values($givenLook['Jobs']), 0, 16) as $givenEntry) {
    if (!is_array($givenEntry)) $givenEntry = array();
    redeclare($jobName, NULL);
    if (isset($givenEntry['Name']) && $givenEntry['Name'] === '') $jobName = 'Job';
    else if (isset($givenEntry['Name']) && pipelineNameIsKnown($givenEntry['Name'])) $jobName = $givenEntry['Name'];
    $CheckedJobs[] = array('Name' => $jobName, 'Ran' => glassNumber($givenEntry['Ran'] ?? NULL, 0, $longestTime), 'May' => glassNumber($givenEntry['May'] ?? NULL, 1, $longestTime)); }
  if (isset($givenLook['Disks']) && is_array($givenLook['Disks'])) foreach (array_slice(array_values($givenLook['Disks']), 0, 16) as $givenEntry) {
    if (!is_array($givenEntry)) $givenEntry = array();
    redeclare($diskState, glassWord($givenEntry['State'] ?? NULL, array('ok', 'low', 'spent', 'unknown')));
    // / A disk nobody could measure has no figures, & the zeros that stand for that are never drawn.
    if ($diskState === NULL or $diskState === 'unknown') $CheckedDisks[] = array('Free' => NULL, 'Total' => NULL, 'State' => $diskState);
    else $CheckedDisks[] = array('Free' => glassNumber($givenEntry['Free'] ?? NULL, 0, $largestDisk), 'Total' => glassNumber($givenEntry['Total'] ?? NULL, 1, $largestDisk), 'State' => $diskState); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CheckedJobs & $CheckedDisks are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $givenEntry, $jobName, $diskState, $longestTime, $largestDisk, $givenLook);
  return array($CheckedJobs, $CheckedDisks); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check everything one look hands over.
// / Accepts what was handed over. Returns whether a look of a running listener is among it & what may be drawn, in that order.
// / Every value that may be drawn is named here, so what arrives under any other name is left out.
// / A look says nothing of a listener that is stopped or that runs an earlier release, so none is read for one.
function checkedLook($handedOver) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LookWasGiven = FALSE;
  $CheckedLook = array('Listener' => NULL, 'Up' => NULL, 'LookAge' => NULL, 'Managers' => array(), 'Since' => NULL, 'Budget' => NULL, 'Load' => NULL, 'Memory' => NULL, 'JobCount' => NULL, 'Jobs' => array(), 'Totals' => array(), 'Disks' => array());
  $givenLook = array();
  $managerName = $totalName = '';
  $longestTime = 315360000;
  $largestCount = 999999999999;
  $largestShare = 0;
  if (!is_array($handedOver)) $handedOver = array();
  $CheckedLook['Listener'] = glassWord($handedOver['Listener'] ?? NULL, array('running', 'stopped', 'earlier'));
  $CheckedLook['Up'] = glassNumber($handedOver['Up'] ?? NULL, 0, $longestTime);
  foreach (array('Core', 'Resource', 'Worker', 'Request') as $managerName) $CheckedLook['Managers'][$managerName] = glassWord($handedOver['Managers'][$managerName] ?? NULL, array('ok', 'late', 'frozen', 'gone'));
  if ($CheckedLook['Listener'] === 'running' && isset($handedOver['Look']) && is_array($handedOver['Look'])) {
    $LookWasGiven = TRUE;
    $givenLook = $handedOver['Look']; }
  $CheckedLook['LookAge'] = $LookWasGiven ? glassNumber($handedOver['LookAge'] ?? NULL, 0, $longestTime) : NULL;
  // / A manager's clock & this one are the same machine's, so what is counted since began before now.
  $CheckedLook['Since'] = glassNumber($givenLook['Since'] ?? NULL, 946684800, time() + 60);
  foreach (array('Budget' => 100, 'Memory' => 100, 'Load' => 100000) as $totalName => $largestShare) $CheckedLook[$totalName] = glassNumber($givenLook[$totalName] ?? NULL, 0, $largestShare);
  $CheckedLook['JobCount'] = glassNumber($givenLook['JobCount'] ?? NULL, 0, 1000000);
  foreach (array('Done', 'Failed', 'FellBack', 'GateRefused', 'Deferred', 'EndedByForce') as $totalName) $CheckedLook['Totals'][$totalName] = glassNumber($givenLook['Totals'][$totalName] ?? NULL, 0, $largestCount);
  list ($CheckedLook['Jobs'], $CheckedLook['Disks']) = checkedGlassLists($givenLook);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LookWasGiven & $CheckedLook are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $givenLook, $managerName, $totalName, $largestShare, $longestTime, $largestCount, $handedOver);
  return array($LookWasGiven, $CheckedLook); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the rows an application adds, from its contract.
// / Accepts nothing. Returns the rows that may be drawn, each keyed by its label & holding Kind, Function & Words.
// / $EngineLookingGlassRows names them, as engineConfig.php says. A label is fixed in the contract & drawn as it is, so it holds nothing but
// / letters, digits, spaces & a few marks. A row that is not fit to draw is left out with a warning, once, as the command starts.
// / Twelve rows are drawn at most.
function glassApplicationRows() {
  // / Set variables.
  global $EngineLookingGlassRows, $EnableMemoryProtection;
  $ApplicationRows = array();
  $rowLabel = $rowFault = $rowWord = '';
  $declaredRow = $declaredWords = array();
  if (isset($EngineLookingGlassRows) && is_array($EngineLookingGlassRows)) foreach ($EngineLookingGlassRows as $rowLabel => $declaredRow) {
    redeclare($rowFault, '');
    redeclare($declaredWords, (is_array($declaredRow) && isset($declaredRow['Words']) && is_array($declaredRow['Words'])) ? array_values($declaredRow['Words']) : array());
    if (!is_string($rowLabel) or preg_match('/^[A-Za-z0-9][A-Za-z0-9 .&-]{0,17}$/D', $rowLabel) !== 1) $rowFault = 'a label that is not 18 letters, digits, spaces, . & or - at most';
    else if (!is_array($declaredRow) or !in_array($declaredRow['Kind'] ?? NULL, array('count', 'share', 'time', 'length', 'word'), TRUE)) $rowFault = 'a kind that is not count, share, time, length or word';
    else if (!is_string($declaredRow['Function'] ?? NULL) or !function_exists($declaredRow['Function'])) $rowFault = 'a function that does not exist';
    else if ($declaredRow['Kind'] === 'word' && $declaredWords === array()) $rowFault = 'no words';
    else foreach ($declaredWords as $rowWord) if (!is_string($rowWord) or preg_match('/^[A-Za-z][A-Za-z ]{0,17}$/D', $rowWord) !== 1) $rowFault = 'a word that is not 18 letters & spaces at most';
    if ($rowFault === '' && count($ApplicationRows) >= 12) $rowFault = 'more than twelve rows';
    if ($rowFault !== '') warningEntry('A row this application adds to the looking glass was left out. $EngineLookingGlassRows gives it '.$rowFault.'.');
    else $ApplicationRows[$rowLabel] = array('Kind' => $declaredRow['Kind'], 'Function' => $declaredRow['Function'], 'Words' => $declaredWords); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ApplicationRows is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $rowLabel, $rowFault, $rowWord, $declaredRow, $declaredWords);
  return $ApplicationRows; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask an application for the value of one of its rows, & put it in the form it is drawn in.
// / Accepts the row, as glassApplicationRows() gives it. Returns the text to draw, which is a dash where the value may not be drawn.
// / The function is asked by the process that draws, which is root's where root runs the command, because what an application keeps may be
// / root's alone, as a scanner's is. It is the application's own code, as every provider its contract names is.
// / What it gives back is checked against the row's kind, so a name, a path or anything else given by mistake is a dash. Whatever it prints
// / is thrown away, & so is anything it throws.
function askApplicationRow($applicationRow) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RowText = '-';
  $rowFunction = (string)$applicationRow['Function'];
  $rowKind = (string)$applicationRow['Kind'];
  $givenValue = $rowProblem = NULL;
  ob_start();
  try { $givenValue = $rowFunction(); }
  catch (Throwable $rowProblem) { $givenValue = NULL; }
  ob_end_clean();
  // / What was thrown is let go by hand, because purgeSensitiveMemory() writes a line for each object it drops.
  $rowProblem = NULL;
  if ($rowKind === 'count' && glassNumber($givenValue, 0, 999999999999) !== NULL) $RowText = glassCount($givenValue, 20);
  else if ($rowKind === 'share' && glassNumber($givenValue, 0, 100) !== NULL) $RowText = $givenValue.'%';
  else if ($rowKind === 'time' && glassNumber($givenValue, 946684800, 4102444800) !== NULL) $RowText = date('m/d/Y H:i', $givenValue);
  else if ($rowKind === 'length' && glassNumber($givenValue, 0, 315360000) !== NULL) $RowText = glassLength($givenValue);
  else if ($rowKind === 'word' && glassWord($givenValue, $applicationRow['Words']) !== NULL) $RowText = $givenValue;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RowText is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $rowFunction, $rowKind, $givenValue, $rowProblem, $applicationRow);
  return $RowText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The frame. It is 44 columns wide, so it can be read on a phone, & it holds nothing but printable ASCII.
// / Words carry what it says. It has no color.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a count, with commas, in no more columns than it is given.
// / Accepts the count, or NULL, & the columns it may take, in that order. Returns the text, which is a dash for NULL.
// / A count too long for its columns is written in thousands, millions & so on, rounded down.
function glassCount($countValue, $columnCount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CountText = '-';
  $unitLetters = array('', 'K', 'M', 'G', 'T');
  $unitIndex = 0;
  if ($countValue !== NULL) {
    $CountText = number_format((int)$countValue);
    while (strlen($CountText) > (int)$columnCount && $unitIndex < count($unitLetters) - 1) {
      $unitIndex++;
      $countValue = intdiv((int)$countValue, 1000);
      $CountText = number_format($countValue).$unitLetters[$unitIndex]; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CountText is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $unitLetters, $unitIndex, $countValue, $columnCount);
  return $CountText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a length of time.
// / Accepts whole seconds, or NULL. Returns the text, which is a dash for NULL. It reads 0:42, 1:02:03 or 3d 04:12:55.
function glassLength($secondCount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LengthText = '-';
  if ($secondCount !== NULL && (int)$secondCount < 3600) $LengthText = sprintf('%d:%02d', intdiv((int)$secondCount, 60), (int)$secondCount % 60);
  else if ($secondCount !== NULL && (int)$secondCount < 86400) $LengthText = sprintf('%d:%02d:%02d', intdiv((int)$secondCount, 3600), intdiv((int)$secondCount, 60) % 60, (int)$secondCount % 60);
  else if ($secondCount !== NULL) $LengthText = sprintf('%dd %02d:%02d:%02d', intdiv((int)$secondCount, 86400), intdiv((int)$secondCount, 3600) % 24, intdiv((int)$secondCount, 60) % 60, (int)$secondCount % 60);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LengthText is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $secondCount);
  return $LengthText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to draw a bar.
// / Accepts the part that is full, the whole it is a part of & the columns between the brackets, in that order. Returns the bar.
// / A part larger than its whole, as a load above the processors is, fills it.
function glassBar($partValue, $wholeValue, $columnCount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BarText = '';
  $fullColumns = 0;
  $fullColumns = min((int)$columnCount, max(0, (int)floor(((float)$partValue / max(1, (int)$wholeValue)) * (int)$columnCount)));
  $BarText = '['.str_repeat('#', $fullColumns).str_repeat('-', (int)$columnCount - $fullColumns).']';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $BarText is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fullColumns, $partValue, $wholeValue, $columnCount);
  return $BarText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to draw two labels & what stands beside each on one line.
// / Accepts the first label, its text, the second label & its text, in that order. Returns the line, 44 columns wide.
function glassPair($firstLabel, $firstText, $secondLabel, $secondText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PairText = str_pad((string)$firstLabel, 10).str_pad((string)$firstText, 9, ' ', STR_PAD_LEFT).'   '.str_pad((string)$secondLabel, 14).str_pad((string)$secondText, 8, ' ', STR_PAD_LEFT);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PairText is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $firstLabel, $firstText, $secondLabel, $secondText);
  return $PairText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to draw the two lines every frame begins with, & what a reader has to be told of the listener.
// / Accepts what was checked, whether a look was given & whether this application has a listener to ask, in that order. Returns the lines.
// / The application's name is the one its code gives. $ApplicationName is a setting, & holds whatever an administrator wrote there.
// / An answer three seconds old or older says how old it is, because its figures are as old.
function glassHeading($checkedLook, $lookWasGiven, $listenerIsExpected) {
  // / Set variables.
  global $EngineVersion, $EnableMemoryProtection;
  $HeadingLines = array();
  $nameText = $stateText = '';
  $nameText = substr((string)preg_replace('/[^ -~]/', '', defaultApplicationName()), 0, 18).', Engine '.substr((string)preg_replace('/[^A-Za-z0-9.]/', '', (string)$EngineVersion), 0, 9);
  $HeadingLines[] = str_pad($nameText, 36).date('H:i:s');
  if (!$listenerIsExpected) $stateText = engineOpensSocket() ? 'Resource awareness is off.' : 'It runs no listener.';
  else if ($checkedLook['Listener'] === NULL) $stateText = 'Nobody could ask the listener.';
  else if ($checkedLook['Listener'] === 'stopped') $stateText = 'No listener is running.';
  else $stateText = 'Up '.glassLength($checkedLook['Up']);
  $HeadingLines[] = str_pad($stateText, 35).'view only';
  if ($listenerIsExpected && $checkedLook['Listener'] === 'earlier') {
    $HeadingLines[] = 'The listener runs an earlier release.';
    $HeadingLines[] = 'Restart it to see inside.'; }
  else if ($listenerIsExpected && $checkedLook['Listener'] === 'running' && !$lookWasGiven) $HeadingLines[] = 'The listener has not answered yet.';
  else if ($lookWasGiven && $checkedLook['LookAge'] !== NULL && $checkedLook['LookAge'] >= 3) $HeadingLines[] = 'It answered '.glassLength($checkedLook['LookAge']).' ago, & not since.';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeadingLines is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $nameText, $stateText, $checkedLook, $lookWasGiven, $listenerIsExpected);
  return $HeadingLines; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to draw what a listener holds, from the budget to the disks.
// / Accepts what was checked. Returns the lines.
// / A figure nobody measured is a dash & never a zero, so a listener that is stopped is all dashes.
function glassListenerLines($checkedLook) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ListenerLines = array('', 'ENGINE');
  $rowName = $shareUnit = $timeText = '';
  $shareValue = $shownJob = $shownDisk = NULL;
  $jobsDrawn = $diskNumber = $timeColumns = 0;
  foreach (array('Budget' => '% used', 'Load' => '%', 'Memory' => '%') as $rowName => $shareUnit) {
    $shareValue = $checkedLook[$rowName];
    $ListenerLines[] = str_pad($rowName, 10).($shareValue === NULL ? '-' : glassBar($shareValue, 100, 19).str_pad((string)$shareValue, 5, ' ', STR_PAD_LEFT).$shareUnit); }
  $ListenerLines[] = '';
  $ListenerLines[] = 'JOBS NOW  '.glassCount($checkedLook['JobCount'], 10);
  // / Every bar is as long as the longest time beside one leaves room for, so they end in one column.
  foreach (array_slice($checkedLook['Jobs'], 0, 10) as $shownJob) $timeColumns = max($timeColumns, strlen(glassLength($shownJob['Ran']).' of '.glassLength($shownJob['May'])));
  foreach (array_slice($checkedLook['Jobs'], 0, 10) as $shownJob) {
    redeclare($timeText, glassLength($shownJob['Ran']).' of '.glassLength($shownJob['May']));
    $ListenerLines[] = str_pad(substr((string)($shownJob['Name'] ?? '-'), 0, 12), 13).(($shownJob['Ran'] === NULL or $shownJob['May'] === NULL) ? '' : glassBar($shownJob['Ran'], $shownJob['May'], max(4, 27 - $timeColumns))).'  '.$timeText;
    $jobsDrawn++; }
  if ($checkedLook['JobCount'] !== NULL && $checkedLook['JobCount'] > $jobsDrawn) $ListenerLines[] = '& '.glassCount($checkedLook['JobCount'] - $jobsDrawn, 10).' more';
  $ListenerLines[] = '';
  $ListenerLines[] = 'SINCE '.($checkedLook['Since'] === NULL ? '-' : date('m/d H:i', $checkedLook['Since']));
  $ListenerLines[] = glassPair('Done', glassCount($checkedLook['Totals']['Done'], 9), 'Failed', glassCount($checkedLook['Totals']['Failed'], 8));
  $ListenerLines[] = glassPair('Fell back', glassCount($checkedLook['Totals']['FellBack'], 9), 'Gate refused', glassCount($checkedLook['Totals']['GateRefused'], 8));
  $ListenerLines[] = glassPair('Deferred', glassCount($checkedLook['Totals']['Deferred'], 9), 'Ended by force', glassCount($checkedLook['Totals']['EndedByForce'], 8));
  $ListenerLines[] = '';
  $ListenerLines[] = 'MANAGERS';
  $ListenerLines[] = glassPair('Core', $checkedLook['Managers']['Core'] ?? '-', 'Resource', $checkedLook['Managers']['Resource'] ?? '-');
  $ListenerLines[] = glassPair('Worker', $checkedLook['Managers']['Worker'] ?? '-', 'Request', $checkedLook['Managers']['Request'] ?? '-');
  $ListenerLines[] = '';
  $ListenerLines[] = 'DISKS';
  if ($checkedLook['Disks'] === array()) $ListenerLines[] = '-';
  foreach ($checkedLook['Disks'] as $shownDisk) {
    $diskNumber++;
    $ListenerLines[] = str_pad('Disk '.$diskNumber, 10).str_pad(($shownDisk['Free'] === NULL or $shownDisk['Total'] === NULL) ? '-' : describeByteCount($shownDisk['Free']).' free of '.describeByteCount($shownDisk['Total']), 26).str_pad($shownDisk['State'] ?? '-', 8, ' ', STR_PAD_LEFT); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ListenerLines is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $rowName, $shareUnit, $timeText, $shareValue, $shownJob, $shownDisk, $jobsDrawn, $diskNumber, $timeColumns, $checkedLook);
  return $ListenerLines; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to draw one whole frame.
// / Accepts what was handed over, or NULL, the application's rows & whether there is a listener to ask, in that order.
// / Returns whether a look of a running listener is in the frame & the frame's lines, in that order.
function lookingGlassFrame($handedOver, $applicationRows, $listenerIsExpected) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LookWasGiven = FALSE;
  $FrameLines = array();
  $checkedLook = $applicationRow = array();
  $rowLabel = '';
  list ($LookWasGiven, $checkedLook) = checkedLook($handedOver);
  $FrameLines = glassHeading($checkedLook, $LookWasGiven, $listenerIsExpected);
  if ($listenerIsExpected) $FrameLines = array_merge($FrameLines, glassListenerLines($checkedLook));
  if ($applicationRows !== array()) {
    $FrameLines[] = '';
    $FrameLines[] = strtoupper(substr((string)preg_replace('/[^ -~]/', '', defaultApplicationName()), 0, 44));
    foreach ($applicationRows as $rowLabel => $applicationRow) $FrameLines[] = str_pad((string)$rowLabel, 20).str_pad(askApplicationRow($applicationRow), 24, ' ', STR_PAD_LEFT); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LookWasGiven & $FrameLines are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $checkedLook, $applicationRow, $rowLabel, $handedOver, $applicationRows, $listenerIsExpected);
  return array($LookWasGiven, $FrameLines); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The side that asks. It is always the web server account's, because the sockets & the state beside them are that account's alone.
// / It asks the Resource Manager & no other, straight, because the Core Manager waits on whoever it asks for a job, & a job would wait behind
// / a look. One question is out at a time, however long the answer takes, so a manager that is busy or held up is asked nothing more.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say in one word how a manager is, from its process.
// / Accepts its process identifier. Returns ok, frozen, where it is stopped & not ended, or gone.
function glassManagerWord($processId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ManagerWord = 'gone';
  $processState = '';
  $stateMatches = array();
  if ((int)$processId > 1) $processState = (string)@file_get_contents('/proc/'.(int)$processId.'/stat');
  if (preg_match('/^.*\)\s+(\S)/s', $processState, $stateMatches) === 1) {
    if ($stateMatches[1] === 'T' or $stateMatches[1] === 't') $ManagerWord = 'frozen';
    else if ($stateMatches[1] !== 'Z' && $stateMatches[1] !== 'X') $ManagerWord = 'ok'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ManagerWord is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $processState, $stateMatches, $processId);
  return $ManagerWord; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask the Resource Manager for a look, or go on waiting for the one it was asked for.
// / Accepts what is kept between looks, by reference, & how many seconds to wait, in that order. Returns whether an answer came.
// / A question is written whole as its connection opens, so it never holds a manager waiting, & its connection is closed once it is answered.
// / A manager that knows no such question answers without a look, which is how a listener of an earlier release is told. It is not asked again
// / until another process takes its place, because an earlier release may write each question it is asked in its log.
// / A manager that closes the connection without a word was too late for the question, so the next look asks it again.
function askForGlassLook(&$keptLook, $waitSeconds) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AnswerCame = $replyIsValid = FALSE;
  $questionText = $rawReply = $socketPath = $connectText = '';
  $replyPayload = $readyStreams = $noStreams = array();
  $connectNumber = $streamsReady = 0;
  if (!is_resource($keptLook['Question']) && $keptLook['EarlierPid'] !== $keptLook['Pid']) {
    $socketPath = buildManagerSocketPath('resource-manager');
    $questionText = encryptManagerMessage(array('RequestType' => 'look'), 'internal');
    if ($questionText !== '' && file_exists($socketPath)) $keptLook['Question'] = @stream_socket_client('unix://'.$socketPath, $connectNumber, $connectText, 1.0);
    if (is_resource($keptLook['Question'])) {
      $keptLook['AskedAt'] = microtime(TRUE);
      @fwrite($keptLook['Question'], $questionText.PHP_EOL); } }
  if (is_resource($keptLook['Question'])) {
    $readyStreams = array($keptLook['Question']);
    $streamsReady = (int)@stream_select($readyStreams, $noStreams, $noStreams, (int)floor($waitSeconds), (int)(fmod((float)$waitSeconds, 1.0) * 1000000));
    if ($streamsReady > 0) {
      stream_set_timeout($keptLook['Question'], 1);
      $rawReply = (string)@fgets($keptLook['Question'], 65536);
      @fclose($keptLook['Question']);
      $keptLook['Question'] = FALSE;
      if (trim($rawReply) !== '') list ($replyIsValid, $replyPayload) = decryptManagerMessage($rawReply, 'internal');
      if ($replyIsValid && isset($replyPayload['Look']) && is_array($replyPayload['Look'])) {
        $AnswerCame = TRUE;
        $keptLook['Look'] = $replyPayload['Look'];
        $keptLook['AnsweredAt'] = microtime(TRUE); }
      else if ($replyIsValid) $keptLook['EarlierPid'] = $keptLook['Pid']; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AnswerCame is not purged, because it is a return value, & what is kept between looks is the caller's.
  purgeSensitiveMemory($EnableMemoryProtection, $questionText, $rawReply, $socketPath, $connectText, $replyIsValid, $replyPayload, $readyStreams, $noStreams, $connectNumber, $streamsReady, $waitSeconds);
  return $AnswerCame; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take one look at the listener.
// / Accepts what is kept between looks, by reference, & how many seconds to wait for an answer, in that order. Returns what is handed over.
// / Which managers run, & since when the listener has, is read from the state the Core Manager keeps & from each process, so it is known
// / while a manager is held up. Everything else is the Resource Manager's answer, handed over with its age.
// / What a manager that is gone answered goes with it, because the one that takes its place begins its counts again.
function lookAtListener(&$keptLook, $waitSeconds) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HandedOver = array('Listener' => 'stopped', 'Up' => NULL, 'Managers' => array(), 'Look' => NULL, 'LookAge' => NULL);
  $managerState = $subordinatePids = array();
  $stateWasRead = $answerCame = FALSE;
  $resourcePid = 0;
  list ($stateWasRead, $managerState) = readManagerState('managers');
  if ($stateWasRead && isset($managerState['CoreManagerPid']) && managerProcessIsAlive((int)$managerState['CoreManagerPid'])) {
    $subordinatePids = (isset($managerState['Subordinates']) && is_array($managerState['Subordinates'])) ? $managerState['Subordinates'] : array();
    $resourcePid = (int)($subordinatePids['resource-manager'] ?? 0);
    $HandedOver['Listener'] = 'running';
    if (isset($managerState['StartTime'])) $HandedOver['Up'] = max(0, time() - (int)$managerState['StartTime']);
    $HandedOver['Managers'] = array('Core' => glassManagerWord((int)$managerState['CoreManagerPid']), 'Resource' => glassManagerWord($resourcePid), 'Worker' => glassManagerWord((int)($subordinatePids['worker-manager'] ?? 0)), 'Request' => glassManagerWord((int)($subordinatePids['request-manager'] ?? 0))); }
  if ($resourcePid !== $keptLook['Pid'] or ($HandedOver['Managers']['Resource'] ?? 'gone') === 'gone') {
    if (is_resource($keptLook['Question'])) @fclose($keptLook['Question']);
    $keptLook = array('Pid' => $resourcePid, 'EarlierPid' => 0, 'Question' => FALSE, 'AskedAt' => 0.0, 'Look' => NULL, 'AnsweredAt' => 0.0); }
  if (($HandedOver['Managers']['Resource'] ?? 'gone') !== 'gone') {
    $answerCame = askForGlassLook($keptLook, $waitSeconds);
    if ($keptLook['EarlierPid'] === $resourcePid) $HandedOver['Listener'] = 'earlier';
    // / An answer two seconds late says so beside the manager, whose process may be busy rather than held up.
    if (!$answerCame && is_resource($keptLook['Question']) && $HandedOver['Managers']['Resource'] === 'ok' && microtime(TRUE) - $keptLook['AskedAt'] >= 2.0) $HandedOver['Managers']['Resource'] = 'late';
    if ($keptLook['Look'] !== NULL) {
      $HandedOver['Look'] = $keptLook['Look'];
      $HandedOver['LookAge'] = max(0, (int)floor(microtime(TRUE) - $keptLook['AnsweredAt'])); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HandedOver is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $managerState, $subordinatePids, $stateWasRead, $answerCame, $resourcePid, $waitSeconds);
  return $HandedOver; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer the side that draws for as long as it asks.
// / Accepts this side's end of the pipe. Returns how many looks it handed over, once the other end is closed.
// / It takes a look only when it is asked for one, so a frame nobody is drawing asks a manager nothing.
// / Each look is one line of JSON.
function answerGlassQuestions($askerEnd) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LooksHandedOver = 0;
  $keepAnswering = TRUE;
  $keptLook = array('Pid' => 0, 'EarlierPid' => 0, 'Question' => FALSE, 'AskedAt' => 0.0, 'Look' => NULL, 'AnsweredAt' => 0.0);
  $readyStreams = $noStreams = array();
  $askedText = $lookText = '';
  while ($keepAnswering) {
    redeclare($readyStreams, array($askerEnd));
    if ((int)@stream_select($readyStreams, $noStreams, $noStreams, 60) < 1) continue;
    redeclare($askedText, (string)@fread($askerEnd, 64));
    if ($askedText === '') $keepAnswering = FALSE;
    else {
      redeclare($lookText, (string)json_encode(lookAtListener($keptLook, 0.5)));
      if (@fwrite($askerEnd, $lookText.PHP_EOL) === FALSE) $keepAnswering = FALSE;
      else $LooksHandedOver++; } }
  if (is_resource($keptLook['Question'])) @fclose($keptLook['Question']);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LooksHandedOver is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $keepAnswering, $keptLook, $readyStreams, $noStreams, $askedText, $lookText, $askerEnd);
  return $LooksHandedOver; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this process holds a terminal on any handle at all.
// / Accepts nothing. Returns TRUE where it does, or where its handles cannot be listed.
// / PHP closes only the handles it opened or was told of. A program that starts a shell may leave the shell a terminal on another, which every
// / command after it is handed too, & PHP has no way to close that one.
function glassHoldsTerminal() {
  // / Set variables.
  global $EnableMemoryProtection;
  $TerminalIsHeld = FALSE;
  $handleNumbers = @scandir('/proc/self/fd');
  $handleNumber = '';
  if (!is_array($handleNumbers)) $TerminalIsHeld = TRUE;
  else foreach ($handleNumbers as $handleNumber) if (ctype_digit($handleNumber) && @posix_isatty((int)$handleNumber)) $TerminalIsHeld = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TerminalIsHeld is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $handleNumbers, $handleNumber);
  return $TerminalIsHeld; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to start the process that asks.
// / Accepts nothing. Returns whether it was started, this side's end of the pipe & its process identifier, in that order.
// / It is a fork of this process that closes every handle it was given but its end of the pipe, leaves this terminal's session & where root
// / runs the command becomes the web server account for good, as runAsAccount() has a command do. So no process of that account ever holds
// / root's terminal, where it could read what root types. It asks nothing until it is that account & nothing more, & where a terminal is
// / still open on a handle it cannot close it ends while it is still root, so nobody asks & the frame says so.
// / It exits 1 where it could not become the account, 2 where it held a terminal & 0 otherwise.
// / It ends when this side's end of the pipe closes, however this side ends.
function startGlassAsker() {
  // / Set variables.
  global $RunningAsRoot, $CurrentUser, $ApacheUser, $EnableMemoryProtection;
  $AskerWasStarted = $askerIsReady = FALSE;
  $DrawerEnd = FALSE;
  $AskerPid = -1;
  $pipeEnds = $accountRecord = $nullHandles = array();
  $askerStatus = 1;
  $signalNumber = 0;
  if ($RunningAsRoot) $accountRecord = posix_getpwnam((string)$ApacheUser);
  if ($RunningAsRoot && !is_array($accountRecord)) warningEntry('The account '.$ApacheUser.' does not exist on this host, so nothing can ask the listener for the looking glass.');
  else $pipeEnds = @stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
  if (is_array($pipeEnds) && count($pipeEnds) === 2) $AskerPid = pcntl_fork();
  if ($AskerPid === 0) {
    foreach (array(SIGINT, SIGTERM, SIGHUP, SIGQUIT, SIGTSTP) as $signalNumber) pcntl_signal($signalNumber, SIG_DFL);
    $nullHandles = closeInheritedStreams($pipeEnds[1]);
    if (!$RunningAsRoot) $askerIsReady = (posix_setsid() !== -1);
    else if (glassHoldsTerminal()) $askerStatus = 2;
    else $askerIsReady = becomeAccountForGood($accountRecord, (string)$ApacheUser);
    if ($askerIsReady) {
      $askerStatus = 0;
      $RunningAsRoot = FALSE;
      $CurrentUser = (string)$ApacheUser;
      answerGlassQuestions($pipeEnds[1]); }
    exit($askerStatus); }
  if ($AskerPid > 0) {
    $AskerWasStarted = TRUE;
    $DrawerEnd = $pipeEnds[0];
    @fclose($pipeEnds[1]);
    stream_set_blocking($DrawerEnd, FALSE); }
  else warningEntry('The process that asks the listener for the looking glass could not be started.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / The three return values are not purged. This side's end of the pipe is one of them, & letting go of the pair leaves it open.
  purgeSensitiveMemory($EnableMemoryProtection, $askerIsReady, $askerStatus, $accountRecord, $nullHandles, $signalNumber, $pipeEnds);
  return array($AskerWasStarted, $DrawerEnd, $AskerPid); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The side that draws.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask the other side for a look & wait for it.
// / Accepts what is kept of the other side, by reference, & how many seconds to wait, in that order.
// / Returns whether a look was handed over & the look, in that order.
// / What arrives is that account's, so no more than 128 KiB of it is ever held, & what is not a line of JSON is thrown away.
// / A side that has gone is marked so, & runLookingGlass() starts another.
function takeGlassLook(&$glassAsker, $waitSeconds) {
  // / Set variables.
  global $LookingGlassIsEnding, $EnableMemoryProtection;
  $LookWasTaken = FALSE;
  $HandedOver = NULL;
  $waitUntil = microtime(TRUE) + (float)$waitSeconds;
  $secondsLeft = 0.0;
  $readyStreams = $noStreams = array();
  $arrivedText = '';
  if (!$glassAsker['IsAsked'] && is_resource($glassAsker['End'])) $glassAsker['IsAsked'] = (@fwrite($glassAsker['End'], '?') === 1);
  while (!$LookWasTaken && $LookingGlassIsEnding !== TRUE && is_resource($glassAsker['End']) && ($secondsLeft = $waitUntil - microtime(TRUE)) > 0) {
    redeclare($readyStreams, array($glassAsker['End']));
    if ((int)@stream_select($readyStreams, $noStreams, $noStreams, (int)floor($secondsLeft), (int)(fmod($secondsLeft, 1.0) * 1000000)) < 1) continue;
    redeclare($arrivedText, (string)@fread($glassAsker['End'], 65536));
    if (($arrivedText === '' && feof($glassAsker['End'])) or strlen($glassAsker['Held']) + strlen($arrivedText) > 131072) {
      @fclose($glassAsker['End']);
      $glassAsker['End'] = FALSE;
      $glassAsker['Held'] = ''; }
    else $glassAsker['Held'] = $glassAsker['Held'].$arrivedText;
    if (strpos($glassAsker['Held'], "\n") !== FALSE) {
      $LookWasTaken = TRUE;
      $glassAsker['IsAsked'] = FALSE;
      $HandedOver = json_decode((string)strstr($glassAsker['Held'], "\n", TRUE), TRUE, 8);
      $glassAsker['Held'] = ''; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LookWasTaken & $HandedOver are not purged, because they are return values, & what is kept of the other side is the caller's.
  purgeSensitiveMemory($EnableMemoryProtection, $waitUntil, $secondsLeft, $readyStreams, $noStreams, $arrivedText, $waitSeconds);
  return array($LookWasTaken, $HandedOver); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to note that the looking glass was told to end.
// / Accepts the signal number, which PHP hands every signal handler. Returns TRUE, which PHP does not read.
// / A signal can arrive between any two instructions, so this only notes it, as noteCoreManagerStop() does.
function noteLookingGlassEnd($signalNumber) {
  // / Set variables.
  global $LookingGlassIsEnding;
  $LookingGlassIsEnding = TRUE;
  $signalNumber = NULL;
  unset($signalNumber);
  return $LookingGlassIsEnding; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put the terminal back as it was found.
// / Accepts nothing. Returns whether there was a screen to leave.
// / It is registered to run however the process ends, so a stop signal & an error of PHP's leave the terminal as Ctrl-C does. It runs once, &
// / only in the process that opened the screen, because a forked child runs what its parent registered.
function closeGlassScreen() {
  // / Set variables.
  global $GlassScreenOwner;
  $ScreenWasClosed = FALSE;
  if (isset($GlassScreenOwner) && $GlassScreenOwner === getmypid()) {
    $GlassScreenOwner = 0;
    $ScreenWasClosed = TRUE;
    @fwrite(STDOUT, "\r\n\x1b[?25h\x1b[?1049l"); }
  return $ScreenWasClosed; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether what is drawn goes to a terminal that can be drawn on over & over.
// / Accepts nothing. Returns TRUE where it does.
// / A terminal that names itself nothing, or dumb, is given one plain frame, as a file or a pipe is.
function glassScreenIsLive() {
  // / Set variables.
  global $EnableMemoryProtection;
  $ScreenIsLive = FALSE;
  $terminalName = strtolower(trim((string)getenv('TERM')));
  $ScreenIsLive = ($terminalName !== '' && $terminalName !== 'dumb' && defined('STDOUT') && @stream_isatty(STDOUT) && function_exists('pcntl_signal') && function_exists('pcntl_async_signals'));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $terminalName);
  return $ScreenIsLive; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open the screen & have every way of ending leave it.
// / Accepts nothing. Returns whether every signal that ends it is answered.
// / It draws on the terminal's second screen, so what was on the first is there again once it ends, & hides the cursor.
// / Ctrl-Z would leave the second screen in front of a shell, so it does nothing here.
function openGlassScreen() {
  // / Set variables.
  global $GlassScreenOwner, $EnableMemoryProtection;
  $SignalsAreAnswered = TRUE;
  $signalNumber = 0;
  pcntl_async_signals(TRUE);
  foreach (array(SIGINT, SIGTERM, SIGHUP, SIGQUIT) as $signalNumber) if (!pcntl_signal($signalNumber, 'noteLookingGlassEnd', FALSE)) $SignalsAreAnswered = FALSE;
  pcntl_signal(SIGTSTP, SIG_IGN);
  $GlassScreenOwner = getmypid();
  register_shutdown_function('closeGlassScreen');
  @fwrite(STDOUT, "\x1b[?1049h\x1b[?25l\x1b[2J");
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $signalNumber);
  return $SignalsAreAnswered; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what is typed until a time, & throw it away.
// / Accepts the time, as microtime() gives it. Returns whether what was typed ends the looking glass.
// / q & Enter does, & so does Ctrl-D. Everything typed is read, so no line typed while it runs is left for the shell to run once it ends.
// / Nothing is read where the input is no terminal, because what waits there is another command's.
function readGlassTyping($readUntil) {
  // / Set variables.
  global $LookingGlassIsEnding, $EnableMemoryProtection;
  $TypingEndsIt = $linesWait = FALSE;
  $inputIsTerminal = (defined('STDIN') && is_resource(STDIN) && @stream_isatty(STDIN));
  $secondsLeft = 0.0;
  $readyStreams = $noStreams = array();
  $typedLine = '';
  do {
    // / Once it is ending only what is already typed is read, so it ends at once.
    $secondsLeft = ($TypingEndsIt or $LookingGlassIsEnding === TRUE) ? 0.0 : max(0.0, (float)$readUntil - microtime(TRUE));
    $linesWait = FALSE;
    if (!$inputIsTerminal && $secondsLeft > 0) usleep((int)min(250000, $secondsLeft * 1000000));
    else if ($inputIsTerminal) {
      redeclare($readyStreams, array(STDIN));
      if ((int)@stream_select($readyStreams, $noStreams, $noStreams, (int)floor($secondsLeft), (int)(fmod($secondsLeft, 1.0) * 1000000)) > 0) {
        redeclare($typedLine, @fgets(STDIN, 4096));
        $linesWait = is_string($typedLine);
        if (!$linesWait or strtolower(trim($typedLine)) === 'q') $TypingEndsIt = TRUE; } } }
  while ($linesWait or (!$TypingEndsIt && $LookingGlassIsEnding !== TRUE && microtime(TRUE) < (float)$readUntil));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TypingEndsIt is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $linesWait, $inputIsTerminal, $secondsLeft, $readyStreams, $noStreams, $typedLine, $readUntil);
  return $TypingEndsIt; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep somebody asking, for as long as the looking glass is open.
// / Accepts what is kept of the other side, by reference. Returns whether there is another side to ask.
// / The process that asks is the web server account's, & --kill-every-worker ends every process of that account's, so another is started
// / where one has gone, no sooner than five seconds after the last.
function keepGlassAsker(&$glassAsker) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AskerIsReady = is_resource($glassAsker['End']);
  $childStatus = 0;
  if (!$AskerIsReady && microtime(TRUE) - $glassAsker['StartedAt'] >= 5.0) {
    if ($glassAsker['Pid'] > 0) pcntl_waitpid($glassAsker['Pid'], $childStatus, WNOHANG);
    $glassAsker = array('End' => FALSE, 'Pid' => 0, 'Held' => '', 'IsAsked' => FALSE, 'StartedAt' => microtime(TRUE));
    list ($AskerIsReady, $glassAsker['End'], $glassAsker['Pid']) = startGlassAsker(); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AskerIsReady is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $childStatus);
  return $AskerIsReady; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to end the process that asks.
// / Accepts what is kept of the other side. Returns whether it has gone.
// / Closing this end of the pipe ends it. One that has not gone within two seconds is ended.
// / One that asked nothing says why by how it exits, as startGlassAsker() says, & is warned of here, because it holds no log of its own.
function stopGlassAsker($glassAsker) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AskerHasGone = ($glassAsker['Pid'] < 1);
  $childStatus = $exitStatus = $waitedTenths = 0;
  if (is_resource($glassAsker['End'])) @fclose($glassAsker['End']);
  while (!$AskerHasGone && $waitedTenths < 20) {
    $AskerHasGone = (pcntl_waitpid($glassAsker['Pid'], $childStatus, WNOHANG) !== 0);
    if (!$AskerHasGone) usleep(100000);
    $waitedTenths++; }
  if (!$AskerHasGone) {
    posix_kill($glassAsker['Pid'], SIGKILL);
    $AskerHasGone = (pcntl_waitpid($glassAsker['Pid'], $childStatus) !== 0); }
  if ($glassAsker['Pid'] > 0 && pcntl_wifexited($childStatus)) $exitStatus = (int)pcntl_wexitstatus($childStatus);
  if ($exitStatus === 1) warningEntry('The process that asks for the looking glass could not become the web server account & nothing more, so the listener was asked nothing.');
  else if ($exitStatus === 2) warningEntry('This command was handed a terminal on a handle PHP cannot close, so nobody was let ask the listener for the looking glass, because the web server account must never hold root\'s terminal. Run it from another shell.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AskerHasGone is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $childStatus, $exitStatus, $waitedTenths, $glassAsker);
  return $AskerHasGone; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to draw what is seen, about once a second, until it is told to end.
// / Accepts what is kept of the other side, or NULL where nobody is asked, & the application's rows, in that order.
// / Returns whether a frame was drawn.
// / Each pass asks once, waits no more than a second for the answer, draws, & waits for whatever is left of the second.
function drawLookingGlass($glassAsker, $applicationRows) {
  // / Set variables.
  global $LookingGlassIsEnding, $EnableMemoryProtection;
  $FrameWasDrawn = $lookWasTaken = $lookWasGiven = FALSE;
  $listenerIsExpected = is_array($glassAsker);
  $handedOver = $newestLook = NULL;
  $frameLines = array();
  $passBegan = $newestAt = 0.0;
  openGlassScreen();
  while ($LookingGlassIsEnding !== TRUE) {
    $passBegan = microtime(TRUE);
    $lookWasTaken = FALSE;
    if ($listenerIsExpected && keepGlassAsker($glassAsker)) list ($lookWasTaken, $handedOver) = takeGlassLook($glassAsker, 1.0);
    if ($lookWasTaken) {
      $newestLook = $handedOver;
      $newestAt = microtime(TRUE); }
    // / Where no newer one came, the one before is shown again & is as much older.
    else if (is_array($newestLook) && isset($newestLook['LookAge']) && is_int($newestLook['LookAge'])) {
      $newestLook['LookAge'] = $newestLook['LookAge'] + (int)round(microtime(TRUE) - $newestAt);
      $newestAt = microtime(TRUE); }
    // / Nothing is known where nobody could ask, so what was known is not shown as though it still held.
    if ($listenerIsExpected && !is_resource($glassAsker['End'])) $newestLook = NULL;
    list ($lookWasGiven, $frameLines) = lookingGlassFrame($newestLook, $applicationRows, $listenerIsExpected);
    $frameLines[] = '';
    $frameLines[] = 'Ctrl-C ends this, & so does q & Enter. ';
    if (@fwrite(STDOUT, "\x1b[H".implode("\x1b[K\r\n", $frameLines)."\x1b[K\x1b[J") === FALSE) $LookingGlassIsEnding = TRUE;
    else $FrameWasDrawn = TRUE;
    if (readGlassTyping($passBegan + 1.0)) $LookingGlassIsEnding = TRUE; }
  // / A line typed as it ended is read too, so it never reaches the shell.
  readGlassTyping(0.0);
  closeGlassScreen();
  if ($listenerIsExpected) stopGlassAsker($glassAsker);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FrameWasDrawn is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $lookWasTaken, $lookWasGiven, $listenerIsExpected, $handedOver, $newestLook, $newestAt, $frameLines, $passBegan, $applicationRows, $glassAsker);
  return $FrameWasDrawn; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to print one plain frame, with no control characters, & end.
// / Accepts what is kept of the other side, or NULL where nobody is asked, whether this process may ask for itself & the application's rows,
// / in that order. Returns whether the frame was printed.
// / It waits up to three seconds for the listener to answer, & prints what it knows by then.
function printLookingGlass($glassAsker, $askItself, $applicationRows) {
  // / Set variables.
  global $Lol, $LookingGlassIsEnding, $EnableMemoryProtection;
  $FrameWasPrinted = $lookWasTaken = $lookWasGiven = FALSE;
  $handedOver = NULL;
  $keptLook = array('Pid' => 0, 'EarlierPid' => 0, 'Question' => FALSE, 'AskedAt' => 0.0, 'Look' => NULL, 'AnsweredAt' => 0.0);
  $frameLines = array();
  $waitUntil = microtime(TRUE) + 3.0;
  if ($askItself) $handedOver = lookAtListener($keptLook, 3.0);
  // / The other side says how the listener is at once, & what it holds once it answers, so it is asked again until it has or time is up.
  else while (is_array($glassAsker) && is_resource($glassAsker['End']) && $LookingGlassIsEnding !== TRUE && microtime(TRUE) < $waitUntil && (!is_array($handedOver) or (($handedOver['Listener'] ?? '') === 'running' && !isset($handedOver['Look'])))) {
    list ($lookWasTaken, $handedOver) = takeGlassLook($glassAsker, 1.0);
    if (is_array($handedOver) && !isset($handedOver['Look'])) usleep(100000); }
  if (is_array($glassAsker)) stopGlassAsker($glassAsker);
  list ($lookWasGiven, $frameLines) = lookingGlassFrame($handedOver, $applicationRows, ($askItself or is_array($glassAsker)));
  print(implode($Lol, $frameLines).$Lol);
  $FrameWasPrinted = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FrameWasPrinted is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $lookWasTaken, $lookWasGiven, $handedOver, $keptLook, $frameLines, $waitUntil, $glassAsker, $askItself, $applicationRows);
  return $FrameWasPrinted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run the looking glass, for --status --watch.
// / Accepts nothing. Returns the exit status, which is 0 once a frame was drawn or printed.
// / The Engine loads this file & calls this only for root & the web server account, as it does the listener's own commands.
// / An application that hands its work downward opens no listener, & one whose resource awareness is off has none to ask. Either is shown
// / with the application's own rows alone, & nobody is asked anything.
// / The process that asks is started before the screen is opened, so it is handed nothing the screen registered.
// / Where PHP has no Pcntl extension the web server account asks for itself & is shown one plain frame. Root is refused, because root would
// / have to ask as itself.
function runLookingGlass() {
  // / Set variables.
  global $RunningAsRoot, $ApacheUser, $ResourceAwarenessActive, $LookingGlassIsEnding, $Lol, $EnableMemoryProtection;
  $CommandStatus = 1;
  $LookingGlassIsEnding = FALSE;
  $listenerIsExpected = $askerIsNeeded = $canFork = $frameWasShown = FALSE;
  $applicationRows = array();
  $glassAsker = NULL;
  $listenerIsExpected = (engineOpensSocket() && $ResourceAwarenessActive);
  $canFork = (function_exists('pcntl_fork') && function_exists('pcntl_waitpid') && function_exists('posix_setsid') && function_exists('posix_setuid') && function_exists('posix_initgroups'));
  $askerIsNeeded = ($listenerIsExpected && ($RunningAsRoot or $canFork));
  $applicationRows = glassApplicationRows();
  if ($askerIsNeeded && !$canFork) print($Lol.'This PHP has no Pcntl or Posix extension, so root cannot have '.$ApacheUser.' ask the listener. Run it as '.$ApacheUser.' instead.'.$Lol.$Lol);
  else {
    if ($askerIsNeeded) {
      $glassAsker = array('End' => FALSE, 'Pid' => 0, 'Held' => '', 'IsAsked' => FALSE, 'StartedAt' => 0.0);
      keepGlassAsker($glassAsker); }
    if (glassScreenIsLive() && ($askerIsNeeded or !$listenerIsExpected)) $frameWasShown = drawLookingGlass($glassAsker, $applicationRows);
    else $frameWasShown = printLookingGlass($glassAsker, ($listenerIsExpected && !$askerIsNeeded), $applicationRows);
    if ($frameWasShown) $CommandStatus = 0; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CommandStatus is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $listenerIsExpected, $askerIsNeeded, $canFork, $frameWasShown, $applicationRows, $glassAsker);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------
?>
