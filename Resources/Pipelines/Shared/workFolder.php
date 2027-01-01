<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 11/16/2026 by Justin Grimes, www.github.com/zelon88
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
// / v5.1.7ur.
// / The work folder shared module, which is not a pipeline & converts nothing on its own.
// / It gives one conversion a folder of its own, runs a command in it, & takes it away again.
// / The Archive, Archiver, Data, Extractor, Identify, LaTeX, Metadata, Model, ModelBlender, OCR, PDF, Preview, Scad, Scan & Trace pipelines each need one
// / beside the session's own folder, for what they work on before anything is placed. The two scanners each need one where their scratch is.
// / The Engine makes & removes each, from HRConvert2 v4.5.1, so one run of one tool writes in it & no other.
// / A command run in it finds its files by name alone, which LaTeX needs, because paranoid TeX opens a file named by its name & nothing else.
// / A user's own folder never holds one, & two conversions never share one.
// / It is version pinned exactly as a pipeline is, by the table in Resources/Contract/app-engine-config.php.
// / It is loaded once per request, before the first pipeline that declared it.
// / It raises no error of its own. A pipeline that cannot have a folder raises its own, because it knows what it was for.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The version of this shared module. Read without executing this file, then matched
// / exactly against the pin in getAcceptedSharedModules().
$SharedModuleVersion = 'v5.1.7';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to make a folder for one conversion beside the file it converts.
// / Accepts the staged input's path & a short word naming what the folder is for, in that order.
// / Returns whether the folder was made & its path, in that order. The path is empty where none was made.
// / The Engine's makeToolFolder() makes it, from HRConvert2 v4.5.1, so it is new, only the account running the conversion can open it, its name begins with
// / a dot & ends in sixteen random hex digits, & one run of a tool may be handed it. None is made where the staged input's folder is not there.
// / The staged input is in the temporary location, so a user's own folder never holds the work. No pipeline of the library asks for one there any
// / more, because makeSessionWorkFolder()'s is on the disk the sessions are on, & the sweep looks there first.
function makeWorkFolder($stagedPath, $workPurpose) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderWasMade = FALSE;
  $WorkFolder = '';
  if (is_dir(dirname((string)$stagedPath))) list ($FolderWasMade, $WorkFolder) = makeToolFolder(dirname((string)$stagedPath), $workPurpose);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stagedPath, $workPurpose);
  return array($FolderWasMade, $WorkFolder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a folder for one operation beside the session's own, from v5.1.7.
// / Accepts a short word naming what the folder is for. Returns whether the folder was made & its path, as makeWorkFolder() does.
// / A session's folder holds the user's files, so what an operation is still working on is kept out of it. The folder is in the day's folder, which
// / holds every session of that day & is given to no tool. The Engine's makeToolFolder() makes it, from HRConvert2 v4.5.1, & says the rest.
// / One run of a tool may be handed it. A pipeline that runs two makes a folder in it for each, & hands out neither it nor one of them twice.
function makeSessionWorkFolder($workPurpose) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderWasMade = FALSE;
  $WorkFolder = '';
  list ($FolderWasMade, $WorkFolder) = makeToolFolder('', $workPurpose);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workPurpose);
  return array($FolderWasMade, $WorkFolder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run a command in a work folder & keep what it says.
// / Accepts the finished command & the work folder, in that order. Returns the exit status & what the command printed, in that order.
// / The exit status is -1 where the command could not be started, which is warned about, because PHP may have proc_open disabled.
// / What the command printed on either stream is kept up to 65536 bytes, & read to the end, so the command never stalls writing it.
// / A sandbox runs a command in /work, which is the work folder, & where no sandbox could be built the command runs in the work folder
// / itself, so a command that names its files by name alone finds them either way.
// / The Engine's renewCommandTime() has the listener let it take its own time first, from HRConvert2 v4.5.1, because it may have been built a while ago.
function runInWorkFolder($commandToRun, $workFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ExitStatus = -1;
  $CommandOutput = '';
  $processHandle = FALSE;
  $processPipes = array();
  $outputChunk = '';
  renewCommandTime((string)$commandToRun);
  // / Standard error is the same pipe as standard output, so what every part of the command says on either stream is kept.
  $processHandle = @proc_open($commandToRun, array(0 => array('file', '/dev/null', 'r'), 1 => array('pipe', 'w'), 2 => array('redirect', 1)), $processPipes, $workFolder);
  if (!is_resource($processHandle)) warningEntry('A command could not be started in the work folder '.basename((string)$workFolder).'. PHP may have proc_open disabled.');
  else {
    while (isset($processPipes[1]) && is_resource($processPipes[1]) && !feof($processPipes[1])) {
      $outputChunk = (string)fread($processPipes[1], 8192);
      if (strlen($CommandOutput) < 65536) $CommandOutput = $CommandOutput.substr($outputChunk, 0, 65536 - strlen($CommandOutput)); }
    if (isset($processPipes[1]) && is_resource($processPipes[1])) fclose($processPipes[1]);
    $ExitStatus = (int)proc_close($processHandle); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $processHandle, $processPipes, $outputChunk, $commandToRun, $workFolder);
  return array($ExitStatus, $CommandOutput); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away a folder makeWorkFolder() or makeSessionWorkFolder() made, & everything in it.
// / Accepts the folder's path. Returns whether nothing is left at that path.
// / The Engine's removeToolFolder() does it, from HRConvert2 v4.5.1, & warns of one it could not remove. One a pipeline never came back to goes as the
// / request ends, or at the sweep where the request was killed.
function removeWorkFolder($workFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderWasRemoved = FALSE;
  $FolderWasRemoved = removeToolFolder($workFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workFolder);
  return $FolderWasRemoved; }
// / -----------------------------------------------------------------------------------

?>
