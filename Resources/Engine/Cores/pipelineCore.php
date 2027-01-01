<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 9/22/2026 by Justin Grimes, www.github.com/zelon88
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
// / v5.1.8ur.
// / The Pipeline Core, one of the Engine's cores.
// / It verifies, describes & dispatches the pipelines under Resources/Pipelines, each at the exact version the application pins.
// / Which pipelines are accepted is the application's decision, read from its contract, so this file names none of them.
// / The application pins it exactly via $RequiredPipelineCoreVersion, & the Engine's startEngine() loads it as the Engine starts, from v4.2.4.
// / Without an Engine nothing converts, so nothing needs the pipeline list without one either.
// / A pipeline names the gate program that judges each of its inputs, & the Gate Core runs it at dispatch, before the pipeline opens
// / the file, from v5.1.0. See Documentation/ABOUT_THE_GATE.txt.
// / A pipeline's folder holds the record of who approved what it runs, & where --Require Current Dependency Approvals-- is TRUE a
// / pipeline is offered & run only while that record holds a current approval of each, from v5.1.0. See ABOUT_DEPENDENCIES.txt.
// / Where two or more pipelines convert a pair, the next is tried when one fails, with a place in the order for each pair, a window of time
// / every attempt shares, nothing a failed attempt wrote left behind & the user told, from v5.1.8, in HRConvert2 v4.4.9.
// / Error block 34000 through 34019 is reserved, & 34001 through 34008, 34010, 34011, 34013 & 34014 are used here.
// / 34000 is the direct load guard of every pipeline file, which stay outside the Engine.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file enforces.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by an application.
// / quickDie is not available here, because a component loaded directly has no core to
// / provide it. This is the one documented exception to quickDie being the only halt.
// / It names the Engine, as every other Engine core does.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! Engine-35000, A core component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The version of this component. Read by convertCore.php WITHOUT executing this file.
$PipelineCoreVersion = 'v5.1.8';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to keep the well formed entries of one of the application's allowlists.
// / Accepts the list, the pattern a name must match & what the list is called, in order.
// / Returns the accepted entries, keyed by name & valued by exact version.
// / The lists are the application's data, & a name becomes a path, so a name that is not plain is refused first.
// / A bad entry costs that entry & nothing else.
function filterAllowlist($allowlistEntries, $namePattern, $allowlistName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AcceptedEntries = array();
  $entryName = $entryVersion = '';
  if (!is_array($allowlistEntries)) warningEntry('The application\'s '.$allowlistName.' is not a list, so nothing in it was accepted.');
  else foreach ($allowlistEntries as $entryName => $entryVersion) {
    if (!is_string($entryName) or !preg_match($namePattern, $entryName)) warningEntry('The application\'s '.$allowlistName.' names '.(string)$entryName.', which is not a plain name. It was refused.');
    else if (!is_string($entryVersion) or !preg_match('/^v?[0-9]+(\.[0-9]+)*$/', trim($entryVersion))) warningEntry('The application\'s '.$allowlistName.' pins '.$entryName.' to something that is not a version. It was refused.');
    else $AcceptedEntries[$entryName] = trim($entryVersion); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryName, $entryVersion, $allowlistEntries, $namePattern, $allowlistName);
  return $AcceptedEntries; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report which pipeline folders this application accepts & at what version.
// / Accepts no arguments. Returns an array keyed by folder name, valued by exact version.
// / This list is an allowlist & not a convenience.
// / A folder present under Resources/Pipelines that is not named here is never read, never
// / required & never enumerated. A directory scan would hand code execution to anybody able
// / to write a folder, so the pin list is what keeps an unexpected folder inert.
// / The list is the application's & is read from $EngineAcceptedPipelines, which its
// / contract sets. Accepting a community pipeline is one line there & nothing here.
function getAcceptedPipelines() {
  // / Set variables.
  global $EngineAcceptedPipelines;
  $AcceptedPipelines = array();
  $AcceptedPipelines = filterAllowlist(isset($EngineAcceptedPipelines) ? $EngineAcceptedPipelines : array(), '/^[A-Za-z0-9][A-Za-z0-9_-]*$/', 'list of accepted pipelines');
  // / An application that accepts no pipeline converts nothing, which is a shape an application may have & no failure, from v4.3.2.
  // / Until v4.3.2 it was a warning followed by error 34001 on every command, & -v counted it as a failed check.
  // / -v says NONE, so a list an application meant to fill & did not is still seen.
  if (empty($AcceptedPipelines)) logEntry('This application accepts no pipeline, so it converts nothing. Each is named in $EngineAcceptedPipelines, which '.contractPath('app-engine-config.php').' sets.');
  return $AcceptedPipelines; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report which shared modules this application accepts & at what version.
// / Accepts no arguments. Returns an array keyed by file name, valued by exact version.
// / A shared module is not a pipeline. It converts nothing & is never dispatched to.
// / It holds code two or more pipelines need & neither can own, such as convertWithLibreOffice() for Document & OCR.
// / This is an allowlist for the same reason getAcceptedPipelines() is one, so a file not named here is never read.
// / It is read from $EngineAcceptedSharedModules, which the application's contract sets.
function getAcceptedSharedModules() {
  // / Set variables.
  global $EngineAcceptedSharedModules;
  $AcceptedSharedModules = array();
  $AcceptedSharedModules = filterAllowlist(isset($EngineAcceptedSharedModules) ? $EngineAcceptedSharedModules : array(), '/^[A-Za-z0-9][A-Za-z0-9_-]*\.php$/', 'list of accepted shared modules');
  return $AcceptedSharedModules; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load one shared module after checking its version without executing it.
// / Accepts the module file name. Returns a readiness boolean.
// / The version is read with the same file_get_contents & regex approach used for a
// / pipeline, so a module built for another manager is judged before it is loaded.
// / require_once is correct here & require is not. A module defines functions & is
// / declared by more than one pipeline on purpose, so a second load would be a fatal
// / redeclare in a request a user is waiting on. Document & OCR in one request load
// / libreOffice.php once between them.
function loadSharedModule($sharedModuleName) {
  // / Set variables.
  global $InstLoc, $CoreLoaded, $Verbose, $EnableMemoryProtection, $DirSep;
  $ModuleIsReady = FALSE;
  $acceptedModules = $versionMatches = array();
  $modulePath = $moduleContents = $detectedVersion = $cleanDetected = $cleanRequired = '';
  $acceptedModules = getAcceptedSharedModules();
  if (!isset($acceptedModules[$sharedModuleName])) warningEntry('A pipeline asked for the shared module '.$sharedModuleName.', which this Pipeline Core does not accept.');
  else {
    $modulePath = $InstLoc.$DirSep.'Resources'.$DirSep.'Pipelines'.$DirSep.'Shared'.$DirSep.$sharedModuleName;
    if (!file_exists($modulePath)) warningEntry('The shared module '.$sharedModuleName.' is not installed at '.$modulePath.'.');
    else {
      $moduleContents = @file_get_contents($modulePath);
      if (!is_string($moduleContents) or $moduleContents === '') warningEntry('The shared module '.$sharedModuleName.' could not be read.');
      else {
        if (preg_match('/\$SharedModuleVersion\s*=\s*\'([^\']+)\'/', $moduleContents, $versionMatches)) $detectedVersion = $versionMatches[1];
        $cleanDetected = ltrim(trim($detectedVersion), 'vV');
        $cleanRequired = ltrim(trim((string)$acceptedModules[$sharedModuleName]), 'vV');
        // / A module that reports no version is refused. An unknown build cannot be cleared.
        if ($cleanDetected === '') warningEntry('The shared module '.$sharedModuleName.' reports no version & was refused.');
        else if ($cleanDetected !== $cleanRequired) warningEntry('The shared module '.$sharedModuleName.' reports v'.$cleanDetected.' & this manager requires v'.$cleanRequired.'. It was refused.');
        else {
          require_once ($modulePath);
          $ModuleIsReady = TRUE;
          if ($Verbose) logEntry('Loaded the shared module '.$sharedModuleName.'.'); } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $acceptedModules, $versionMatches, $modulePath, $moduleContents, $detectedVersion, $cleanDetected, $cleanRequired, $sharedModuleName);
  return $ModuleIsReady; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify one pipeline folder & read its declarations without running it.
// / Accepts the folder name & the version this manager requires, in that order.
// / Returns an availability boolean & the declaration record, in that order.
// / The version is read from pipelineConfig.php WITHOUT executing it, the same way
// / readComponentVersion() reads a core component. A pipeline built for another manager may
// / declare an entry point whose arguments have moved.
// / pipelineConfig.php is required with require & NOT require_once, because enumeration &
// / dispatch run in different scopes & each needs the declarations in its own scope.
// / Every declaration is nulled immediately before the require.
// / Enumeration loops, so each config lands in the same function scope as the last one. A
// / config that forgets a declaration would otherwise silently inherit the previous
// / pipeline's value & be credited with capabilities it does not have.
function verifyPipelineComponent($pipelineFolderName, $requiredPipelineVersion) {
  // / Set variables.
  global $InstLoc, $CoreLoaded, $EnableMemoryProtection, $DirSep;
  $PipelineIsAvailable = FALSE;
  $PipelineRecord = array();
  $pipelineFolder = $configPath = $converterPath = $configContents = '';
  $detectedVersion = $cleanDetected = $cleanRequired = '';
  $versionMatches = $pairPriorities = $pairsExcluded = array();
  $declarationsAreValid = $pairPlacesAreRead = FALSE;
  $pipelineFolder = $InstLoc.$DirSep.'Resources'.$DirSep.'Pipelines'.$DirSep.$pipelineFolderName;
  $configPath = $pipelineFolder.$DirSep.'pipelineConfig.php';
  // / The converter beside the declaration is pipeline.php.
  // / It was pipelineCore.php until the vocabulary settled. A Core owns a domain & is
  // / called on demand by the application. A converter is neither of those things, & the
  // / name also collided with this file, so two entirely different roles shared a basename
  // / & no grep could tell them apart.
  $converterPath = $pipelineFolder.$DirSep.'pipeline.php';
  if (!is_dir($pipelineFolder)) warningEntry('The '.$pipelineFolderName.' pipeline is not installed at '.$pipelineFolder.'.');
  else if (!file_exists($configPath)) warningEntry('The '.$pipelineFolderName.' pipeline has no pipelineConfig.php at '.$configPath.'.');
  else {
    $configContents = @file_get_contents($configPath);
    if (!is_string($configContents) or $configContents === '') warningEntry('The '.$pipelineFolderName.' pipeline configuration at '.$configPath.' could not be read.');
    else {
      if (preg_match('/\$PipelineVersion\s*=\s*\'([^\']+)\'/', $configContents, $versionMatches)) $detectedVersion = $versionMatches[1];
      $cleanDetected = ltrim(trim($detectedVersion), 'vV');
      $cleanRequired = ltrim(trim((string)$requiredPipelineVersion), 'vV');
      // / A pipeline that reports no version is refused. An unknown build cannot be cleared.
      if ($cleanDetected === '') warningEntry('The '.$pipelineFolderName.' pipeline reports no version & was refused.');
      else if ($cleanDetected !== $cleanRequired) warningEntry('The '.$pipelineFolderName.' pipeline reports v'.$cleanDetected.' & this manager requires v'.$cleanRequired.'. It was refused.');
      else {
        // / Clear every declaration so a config that omits one cannot inherit the last one.
        $PipelineVersion = $PipelineFamily = $PipelineDisplayName = $PipelineEntryPoint = $PipelineSubsystem = NULL;
        $PipelinePriority = $PipelineRequestFields = $Capabilities = $PipelineExclude = NULL;
        $PipelineKind = $PipelineSharedModules = $PipelineUsage = $PipelineDependencies = $PipelineRequiredDependencies = $PipelineGates = NULL;
        $PipelinePairPriority = $PipelineMayLack = NULL;
        require ($configPath);
        list ($declarationsAreValid, $PipelineRecord) = validatePipelineDeclarations($pipelineFolderName, $converterPath, $PipelineFamily, $PipelineDisplayName, $PipelinePriority, $PipelineEntryPoint, $PipelineSubsystem, $PipelineRequestFields, $Capabilities, $PipelineExclude, $PipelineKind, $PipelineSharedModules, $PipelineUsage, $PipelineDependencies);
        // / The place a pipeline takes in the order for a pair of its own, from v5.1.8. A declaration that cannot say which pairs it
        // / places refuses the pipeline, & an entry that cannot be read excludes its pair, as readPipelinePairPriorities() explains.
        if ($declarationsAreValid) list ($pairPlacesAreRead, $pairPriorities, $pairsExcluded) = readPipelinePairPriorities($pipelineFolderName, $PipelinePairPriority, $PipelineRecord);
        if ($declarationsAreValid && $pairPlacesAreRead) {
          $PipelineRecord['Version'] = $cleanDetected;
          $PipelineRecord['PairPriority'] = $pairPriorities;
          $PipelineRecord['Exclude'] = array_values(array_unique(array_merge($PipelineRecord['Exclude'], $pairsExcluded)));
          // / What the pipeline cannot run without, from v4.2.1. It decides where the pipeline is offered & never whether it is verified.
          $PipelineRecord['Required'] = readPipelineRequirements($pipelineFolderName, $PipelineRequiredDependencies);
          // / The gate program that judges each input before the pipeline opens it, from v5.1.0.
          $PipelineRecord['Gates'] = readPipelineGates($pipelineFolderName, $PipelineGates, $PipelineRecord['Input']);
          // / What its result may lack where it answers after another pipeline failed, from v5.1.8. It is read after the pairs it
          // / excludes are final, so it names none of them.
          $PipelineRecord['MayLack'] = readPipelineMayLack($pipelineFolderName, $PipelineMayLack, $PipelineRecord);
          $PipelineIsAvailable = TRUE; } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PipelineRecord is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineFolder, $configPath, $converterPath, $configContents, $detectedVersion, $cleanDetected, $cleanRequired, $versionMatches, $declarationsAreValid, $pairPlacesAreRead, $pairPriorities, $pairsExcluded, $PipelineVersion, $PipelineFamily, $PipelineDisplayName, $PipelinePriority, $PipelineEntryPoint, $PipelineSubsystem, $PipelineRequestFields, $Capabilities, $PipelineExclude, $PipelineKind, $PipelineSharedModules, $PipelineUsage, $PipelineDependencies, $PipelineRequiredDependencies, $PipelineGates, $PipelinePairPriority, $PipelineMayLack, $pipelineFolderName, $requiredPipelineVersion);
  return array($PipelineIsAvailable, $PipelineRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check that a pipeline declared everything it is required to declare.
// / Accepts the folder name, the path to its core file & every declaration, in order.
// / Returns a validity boolean & the assembled declaration record, in that order.
// / A refusal names the folder & the declaration that was wrong, because a pipeline author
// / reading only that the pipeline was refused cannot correct anything.
function validatePipelineDeclarations($pipelineFolderName, $pipelineConverterPath, $declaredFamily, $declaredDisplayName, $declaredPriority, $declaredEntryPoint, $declaredSubsystem, $declaredRequestFields, $declaredCapabilities, $declaredExclusions, $declaredKind, $declaredSharedModules, $declaredUsage, $declaredDependencies) {
  // / Set variables.
  global $EnableMemoryProtection;
  $dependencyEntry = '';
  $acceptedUsage = array();
  $usageEntry = '';
  $DeclarationsAreValid = FALSE;
  $PipelineRecord = array();
  $inputExtensions = $outputExtensions = $cleanExclusions = array();
  if (!is_string($declaredFamily) or trim((string)$declaredFamily) === '') warningEntry('The '.$pipelineFolderName.' pipeline declared no family & was refused.');
  else if (!is_string($declaredEntryPoint) or !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string)$declaredEntryPoint)) warningEntry('The '.$pipelineFolderName.' pipeline declared an unusable entry point name & was refused.');
  else if (!is_array($declaredCapabilities) or !isset($declaredCapabilities['Input']) or !isset($declaredCapabilities['Output'])) warningEntry('The '.$pipelineFolderName.' pipeline declared no usable capabilities & was refused.');
  else if (!is_array($declaredCapabilities['Input']) or !is_array($declaredCapabilities['Output'])) warningEntry('The '.$pipelineFolderName.' pipeline declared capabilities that are not arrays & was refused.');
    // / A scanner or a file pipeline declares NO FORMATS on purpose.
    // / A file pipeline moves, lists, deletes or shares a file & does not care what is in
    // / it. Upload, download & delete are the same operation whatever the extension says,
    // / which is why an empty capability list is the honest declaration for one.
    // / Every scanner claims every file, so there is nothing for an extension to decide &
    // / an empty list is the honest declaration rather than an omission.
    // / This rule was written when every pipeline converted something. It refused both
    // / scanner pipelines silently, so they were pinned, installed, syntactically valid &
    // / never enumerated, & the version report counted zero of them without saying why.
    // / An operation may read every file, as Identify does, & an empty input list is how it says so.
    // / An operation may write whatever the files it reads hold, as the Extractor does, & an empty output list is how it says so.
    // / It must still declare one of them, so an operation that declares nothing at all is refused as a conversion is.
  else if (($declaredKind === 'operation' && count($declaredCapabilities['Input']) === 0 && count($declaredCapabilities['Output']) === 0) or (!in_array($declaredKind, array('scanner', 'file', 'operation'), TRUE) && (count($declaredCapabilities['Input']) === 0 or count($declaredCapabilities['Output']) === 0))) warningEntry('The '.$pipelineFolderName.' pipeline declared an empty capability list & was refused.');
  else {
    // / Extensions are compared lowercased everywhere else, so they are lowercased here once.
    $inputExtensions = array_map('strtolower', $declaredCapabilities['Input']);
    $outputExtensions = array_map('strtolower', $declaredCapabilities['Output']);
    if (is_array($declaredExclusions)) $cleanExclusions = array_map('strtolower', $declaredExclusions);
    $PipelineRecord['Folder'] = $pipelineFolderName;
    $PipelineRecord['ConverterPath'] = $pipelineConverterPath;
    $PipelineRecord['Family'] = trim((string)$declaredFamily);
    $PipelineRecord['DisplayName'] = (is_string($declaredDisplayName) && trim((string)$declaredDisplayName) !== '') ? trim((string)$declaredDisplayName) : trim((string)$declaredFamily);
    $PipelineRecord['Priority'] = is_numeric($declaredPriority) ? (int)$declaredPriority : 500;
    $PipelineRecord['EntryPoint'] = (string)$declaredEntryPoint;
    $PipelineRecord['Subsystem'] = is_string($declaredSubsystem) ? (string)$declaredSubsystem : '';
    $PipelineRecord['RequestFields'] = is_array($declaredRequestFields) ? $declaredRequestFields : array();
    $PipelineRecord['Input'] = $inputExtensions;
    $PipelineRecord['Output'] = $outputExtensions;
    $PipelineRecord['Exclude'] = $cleanExclusions;
    // / A conversion pipeline & an operation pipeline are verified identically & dispatched differently.
    // / A conversion pipeline takes one file, returns the six value contract & is dispatched by convert().
    // / An operation pipeline takes a selection of files, decides its own route, returns its own shape & is dispatched by the core.
    // / An undeclared kind is a conversion pipeline.
    // / There are three kinds, & the difference is what a pipeline is asked to do.
    // / A conversion reads one format & writes another, & is chosen by the extensions it declares.
    // / An operation does something to a file that is not a format change, as OCR does.
    // / A scanner inspects a file & reports on it, & is chosen by name, because every scanner claims every file.
    // / A scanner returns findings rather than an output path, so it is never offered as a conversion.
      // / Where a pipeline may run is a separate question from its kind.
      // / Kind says what a pipeline does, & usage says which doors it may be reached through.
      // / A conversion safe to offer a browser is not automatically safe for a command line running as root.
      // / Declaring nothing means web & gui, & a pipeline that wants a command line must say so.
      // / What a pipeline needs installed is declared rather than discovered, so a pipeline brings its requirements with it.
      // / Names must match the manifest exactly, because that is what a comparison is.
      $PipelineRecord['Dependencies'] = array();
      if (is_array($declaredDependencies)) foreach ($declaredDependencies as $dependencyEntry) {
        if (is_string($dependencyEntry) && trim($dependencyEntry) !== '') $PipelineRecord['Dependencies'][] = trim($dependencyEntry); }
      $PipelineRecord['Usage'] = array('web', 'gui');
      if (is_array($declaredUsage)) {
        $acceptedUsage = array();
        foreach ($declaredUsage as $usageEntry) if (in_array(trim(strtolower((string)$usageEntry)), array('cli', 'web', 'gui'), TRUE)) $acceptedUsage[] = trim(strtolower((string)$usageEntry));
        if (!empty($acceptedUsage)) $PipelineRecord['Usage'] = array_values(array_unique($acceptedUsage));
        else warningEntry('The '.$pipelineFolderName.' pipeline declared a usage naming nothing recognized. It was left at web & gui.'); }
    $PipelineRecord['Kind'] = (is_string($declaredKind) && in_array(trim((string)$declaredKind), array('operation', 'scanner', 'file'), TRUE)) ? trim((string)$declaredKind) : 'conversion';
    $PipelineRecord['SharedModules'] = is_array($declaredSharedModules) ? $declaredSharedModules : array();
    // / A pipeline with no converter beside it is one whose entry point is defined elsewhere, which is a supported arrangement rather than a fault.
    // / A folder holding a converter under the pipelineCore.php name reads as having none, so the entry point check below reports it rather than loading a file by a name this release does not use.
    $PipelineRecord['HasConverter'] = file_exists($pipelineConverterPath);
    $DeclarationsAreValid = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PipelineRecord is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $declaredDependencies, $dependencyEntry, $declaredUsage, $acceptedUsage, $usageEntry, $inputExtensions, $outputExtensions, $cleanExclusions, $pipelineFolderName, $pipelineConverterPath, $declaredFamily, $declaredDisplayName, $declaredPriority, $declaredEntryPoint, $declaredSubsystem, $declaredRequestFields, $declaredCapabilities, $declaredExclusions, $declaredKind, $declaredSharedModules);
  return array($DeclarationsAreValid, $PipelineRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what a pipeline says it cannot run without.
// / Accepts the folder name & the $PipelineRequiredDependencies the pipeline declared, in that order.
// / Returns the requirements as a list of groups, each a list of manifest names, any one of which will do.
// / A name on its own is a group of one, & an array of names is a group of them, as ClamAV or ScanCore would be.
// / A pipeline that declares nothing requires nothing, & is offered wherever it is installed, as every pipeline was before v4.2.1.
// / A malformed entry is left out with a warning, so a mistake in a declaration never hides a pipeline that works.
function readPipelineRequirements($pipelineFolderName, $declaredRequirements) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RequirementGroups = $requirementGroup = array();
  $requirementEntry = $groupMember = NULL;
  if ($declaredRequirements !== NULL && !is_array($declaredRequirements)) warningEntry('The '.$pipelineFolderName.' pipeline declares $PipelineRequiredDependencies as something other than an array, so it requires nothing.');
  else if (is_array($declaredRequirements)) foreach ($declaredRequirements as $requirementEntry) {
    redeclare($requirementGroup, array());
    if (is_string($requirementEntry) && trim($requirementEntry) !== '') $requirementGroup[] = trim($requirementEntry);
    else if (is_array($requirementEntry)) foreach ($requirementEntry as $groupMember) if (is_string($groupMember) && trim($groupMember) !== '') $requirementGroup[] = trim($groupMember);
    if (empty($requirementGroup)) warningEntry('The '.$pipelineFolderName.' pipeline declares a required dependency that names no tool. It was left out.');
    else $RequirementGroups[] = array_values(array_unique($requirementGroup)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RequirementGroups is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $requirementGroup, $requirementEntry, $groupMember, $pipelineFolderName, $declaredRequirements);
  return $RequirementGroups; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read which gate program a pipeline names for each of its inputs, from v5.1.0.
// / Accepts the folder name, the $PipelineGates the pipeline declared & the inputs it declared, in that order.
// / Returns the programs keyed by input extension, lowercased.
// / A pipeline that declares nothing has every input open, as every pipeline was before v5.1.0, & an input it names no program for is open.
// / An entry for an extension the pipeline does not read is left out with a warning, because nothing would ever be judged by it.
// / An entry for an input it does read is kept whatever it names, so a program it names wrongly is refused when the gate loads it &
// / the input is refused with it. Leaving such an entry out would hand that input to the pipeline unjudged.
function readPipelineGates($pipelineFolderName, $declaredGates, $inputExtensions) {
  // / Set variables.
  global $EnableMemoryProtection;
  $GatePrograms = array();
  $gateExtension = $cleanExtension = $programName = NULL;
  if ($declaredGates !== NULL && !is_array($declaredGates)) warningEntry('The '.$pipelineFolderName.' pipeline declares $PipelineGates as something other than an array, so none of its inputs is judged by the gate.');
  else if (is_array($declaredGates)) foreach ($declaredGates as $gateExtension => $programName) {
    $cleanExtension = strtolower(trim((string)$gateExtension, '. '));
    if (!is_array($inputExtensions) or !in_array($cleanExtension, $inputExtensions, TRUE)) warningEntry('The '.$pipelineFolderName.' pipeline names a gate program for '.$cleanExtension.', which it does not read. The entry was left out.');
    else $GatePrograms[$cleanExtension] = ((is_string($programName) && trim($programName) !== '') ? trim($programName) : '(none named)'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $GatePrograms is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $gateExtension, $cleanExtension, $programName, $pipelineFolderName, $declaredGates, $inputExtensions);
  return $GatePrograms; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read one pair of formats as a pipeline's declaration names one, input>output, from v5.1.8.
// / Accepts the pair as it was declared & the pipeline's record, in that order.
// / Returns the pair lowercased, whether it is a pair at all & whether the pipeline converts it, in that order.
// / A pair is written as $PipelineExclude writes one. The pipeline converts it where it reads the input, writes the output & does
// / not exclude the two together.
function readDeclaredPair($declaredPair, $pipelineRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CleanPair = '';
  $PairIsWritten = $PairIsConverted = FALSE;
  $pairParts = array();
  $CleanPair = strtolower(trim((string)$declaredPair));
  $PairIsWritten = (preg_match('/^([a-z0-9][a-z0-9.]{0,15})>([a-z0-9][a-z0-9.]{0,15})$/D', $CleanPair, $pairParts) === 1);
  if ($PairIsWritten && is_array($pipelineRecord) && isset($pipelineRecord['Input'], $pipelineRecord['Output'], $pipelineRecord['Exclude'])) $PairIsConverted = (in_array($pairParts[1], (array)$pipelineRecord['Input'], TRUE) && in_array($pairParts[2], (array)$pipelineRecord['Output'], TRUE) && !in_array($CleanPair, (array)$pipelineRecord['Exclude'], TRUE));
  // / A pair that is not written as one is not repeated in a warning, because it may be anything at all.
  if (!$PairIsWritten) $CleanPair = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / The three return values are not purged.
  purgeSensitiveMemory($EnableMemoryProtection, $pairParts, $declaredPair, $pipelineRecord);
  return array($CleanPair, $PairIsWritten, $PairIsConverted); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the place a pipeline takes in the order for each pair it names, from v5.1.8.
// / Accepts the folder name, the $PipelinePairPriority the pipeline declared & its record, in that order.
// / Returns whether the declaration could be read, the places keyed by pair, & the pairs to exclude, in that order.
// / A pipeline takes one place, $PipelinePriority, for every pair it converts. A pair named here takes the place given here instead,
// / & lower runs first, as it does for $PipelinePriority. So a pipeline can go first for some pairs & after another for the rest.
// / Until v5.1.8 a pipeline had one place, so one that should go after another for some pairs had to give those pairs up.
// / A declaration that is not a list cannot say which pairs it meant to place, so the pipeline is refused, as one whose capabilities are
// / not lists is. An entry whose place is not a whole number from 0 to 999999 excludes its pair, so a mistake never puts a pipeline
// / ahead of the one that should go first. An entry for a pair the pipeline does not convert places nothing, & is left out with a warning.
function readPipelinePairPriorities($pipelineFolderName, $declaredPairPriorities, $pipelineRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PlacesAreRead = TRUE;
  $PairPriorities = $PairsExcluded = array();
  $declaredPair = $declaredPlace = NULL;
  $cleanPair = '';
  $pairIsWritten = $pairIsConverted = $placeIsWhole = FALSE;
  if ($declaredPairPriorities !== NULL && !is_array($declaredPairPriorities)) {
    $PlacesAreRead = FALSE;
    warningEntry('The '.$pipelineFolderName.' pipeline declares $PipelinePairPriority as something other than an array, so it cannot say which pairs it places, & was refused.'); }
  else if (is_array($declaredPairPriorities)) foreach ($declaredPairPriorities as $declaredPair => $declaredPlace) {
    list ($cleanPair, $pairIsWritten, $pairIsConverted) = readDeclaredPair($declaredPair, $pipelineRecord);
    $placeIsWhole = ((is_int($declaredPlace) && $declaredPlace >= 0 && $declaredPlace <= 999999) or (is_string($declaredPlace) && preg_match('/^[0-9]{1,6}$/D', trim($declaredPlace)) === 1));
    if (!$pairIsWritten) warningEntry('The '.$pipelineFolderName.' pipeline gives a place in the order to something that is not a pair of formats, written input>output. The entry was left out.');
    else if (!$pairIsConverted) warningEntry('The '.$pipelineFolderName.' pipeline gives a place in the order to '.$cleanPair.', which it does not convert. The entry was left out.');
    else if (!$placeIsWhole) {
      $PairsExcluded[] = $cleanPair;
      warningEntry('The '.$pipelineFolderName.' pipeline gives '.$cleanPair.' a place in the order that is not a whole number from 0 to 999999, so it does not convert '.$cleanPair.'.'); }
    else $PairPriorities[$cleanPair] = (int)trim((string)$declaredPlace); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / The three return values are not purged.
  purgeSensitiveMemory($EnableMemoryProtection, $declaredPair, $declaredPlace, $cleanPair, $pairIsWritten, $pairIsConverted, $placeIsWhole, $pipelineFolderName, $declaredPairPriorities, $pipelineRecord);
  return array($PlacesAreRead, $PairPriorities, $PairsExcluded); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what a pipeline's result may lack for each pair it names, where it answers after another pipeline failed, from v5.1.8.
// / Accepts the folder name, the $PipelineMayLack the pipeline declared & its record, in that order.
// / Returns one word for each pair, keyed by pair, such as animation, which an interface puts into words of its own.
// / A word is lowercase, 1 to 24 letters & dashes, beginning with a letter. An entry that is not one, or that names a pair the pipeline
// / does not convert, is left out with a warning, & a user is then told only that the file may differ from what the first choice makes.
function readPipelineMayLack($pipelineFolderName, $declaredMayLack, $pipelineRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MayLack = array();
  $declaredPair = $declaredWord = NULL;
  $cleanPair = $cleanWord = '';
  $pairIsWritten = $pairIsConverted = FALSE;
  if ($declaredMayLack !== NULL && !is_array($declaredMayLack)) warningEntry('The '.$pipelineFolderName.' pipeline declares $PipelineMayLack as something other than an array, so it names nothing its result may lack.');
  else if (is_array($declaredMayLack)) foreach ($declaredMayLack as $declaredPair => $declaredWord) {
    list ($cleanPair, $pairIsWritten, $pairIsConverted) = readDeclaredPair($declaredPair, $pipelineRecord);
    redeclare($cleanWord, (is_string($declaredWord) ? strtolower(trim($declaredWord)) : ''));
    if (!$pairIsWritten) warningEntry('The '.$pipelineFolderName.' pipeline names what its result may lack for something that is not a pair of formats, written input>output. The entry was left out.');
    else if (!$pairIsConverted) warningEntry('The '.$pipelineFolderName.' pipeline names what its result may lack for '.$cleanPair.', which it does not convert. The entry was left out.');
    else if (preg_match('/^[a-z][a-z-]{0,23}$/D', $cleanWord) !== 1) warningEntry('The '.$pipelineFolderName.' pipeline names what its result may lack for '.$cleanPair.' in something other than one lowercase word. The entry was left out.');
    else $MayLack[$cleanPair] = $cleanWord; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $MayLack is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $declaredPair, $declaredWord, $cleanPair, $cleanWord, $pairIsWritten, $pairIsConverted, $pipelineFolderName, $declaredMayLack, $pipelineRecord);
  return $MayLack; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to count how the work of the job that is running ended, from v5.1.8.
// / Accepts what is counted & how many to add, in that order. Returns the count as it now stands.
// / Done, Failed, FellBack & GateRefused are what the looking glass adds up. Begun is how many conversions & operations have begun & are not
// / judged yet, which goes back to 0 as each is. The Engine's takeJobOutcomes() hands the counts to the listener with the job's budget.
// / A conversion is counted once, as done, as failed or as refused by the gate. One that fell back is done too. An operation is counted once,
// / however many files it was handed, & each file its gate refuses is counted as well.
function countJobOutcome($outcomeName, $addedCount) {
  // / Set variables.
  global $JobOutcomes, $EnableMemoryProtection;
  $OutcomeCount = 0;
  if (!isset($JobOutcomes) or !is_array($JobOutcomes)) $JobOutcomes = array();
  $OutcomeCount = max(0, (int)($JobOutcomes[$outcomeName] ?? 0) + (int)$addedCount);
  $JobOutcomes[$outcomeName] = $OutcomeCount;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $outcomeName, $addedCount);
  return $OutcomeCount; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to have the gate judge one input for one pipeline, before that pipeline opens it, from v5.1.0.
// / Accepts the pipeline's folder name, the input's path & its extension, in that order.
// / Returns the gate's outcome, the path the pipeline is to read & the gate's folder, in that order, as gateUpload() gives them.
// / An input the pipeline names no program for is open, & read where it is. One it names a program for where no Gate Core is loaded
// / is unavailable, so a pipeline is never handed a file its own declaration says must be judged first, unjudged.
function judgeInputAtGate($pipelineFolderName, $inputPath, $inputExtension) {
  // / Set variables.
  global $Pipelines, $EnableMemoryProtection;
  $GateOutcome = 'open';
  $GatedPath = (string)$inputPath;
  $GateFolder = '';
  $pipelineRecord = array();
  $cleanExtension = '';
  $cleanExtension = strtolower(trim((string)$inputExtension, '. '));
  if (is_array($Pipelines) && isset($Pipelines[(string)$pipelineFolderName]) && is_array($Pipelines[(string)$pipelineFolderName])) $pipelineRecord = $Pipelines[(string)$pipelineFolderName];
  if (isset($pipelineRecord['Gates']) && is_array($pipelineRecord['Gates']) && isset($pipelineRecord['Gates'][$cleanExtension])) {
    if (!function_exists('gateUpload')) {
      $GateOutcome = 'unavailable';
      warningEntry('The '.(string)$pipelineFolderName.' pipeline names the gate program '.(string)$pipelineRecord['Gates'][$cleanExtension].' for '.$cleanExtension.', & no Gate Core is loaded to run it.'); }
    else list ($GateOutcome, $GatedPath, $GateFolder) = gateUpload($pipelineRecord, $inputPath, $cleanExtension); }
  if ($GateOutcome === 'refuse') countJobOutcome('GateRefused', 1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / The three return values are not purged.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineRecord, $cleanExtension, $pipelineFolderName, $inputPath, $inputExtension);
  return array($GateOutcome, $GatedPath, $GateFolder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify & read every pipeline this manager accepts.
// / Accepts no arguments. Returns a completion boolean, the pipeline records & the count.
// / No pipeline code is executed here. Only declarations are read.
// / This runs once per request & the result is carried forward. Rebuilding it for the
// / interface & again for dispatch would double the file reads for nothing.
// / An entry point name claimed twice is refused on the second claim, because loading both
// / would fatally redeclare the function during a request a user is waiting on.
function enumeratePipelines() {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  $EnumerationComplete = FALSE;
  $Pipelines = array();
  $PipelineCount = 0;
  $acceptedPipelines = $claimedEntryPoints = array();
  $pipelineIsAvailable = FALSE;
  $pipelineRecord = array();
  $acceptedPipelines = getAcceptedPipelines();
  foreach ($acceptedPipelines as $folderName => $requiredVersion) {
    list ($pipelineIsAvailable, $pipelineRecord) = verifyPipelineComponent($folderName, $requiredVersion);
    if (!$pipelineIsAvailable) continue;
    // / Two pipelines cannot share an entry point. The second one to claim it is refused.
    if (isset($claimedEntryPoints[$pipelineRecord['EntryPoint']])) {
      errorEntry('The '.$folderName.' pipeline declared the entry point '.$pipelineRecord['EntryPoint'].', which the '.$claimedEntryPoints[$pipelineRecord['EntryPoint']].' pipeline already claimed. It was refused.', 34004, FALSE);
      continue; }
    $claimedEntryPoints[$pipelineRecord['EntryPoint']] = $folderName;
    $Pipelines[$folderName] = $pipelineRecord;
    $PipelineCount++; }
  // / Enumeration is complete where a pipeline verified, & where none was accepted, because an application that accepts none converts nothing.
  // / A list whose every pipeline was refused is the failure 34001 names.
  if ($PipelineCount > 0 or count($acceptedPipelines) === 0) $EnumerationComplete = TRUE;
  if (!$EnumerationComplete) errorEntry('The Pipeline Core could not verify a single conversion pipeline!', 34001, FALSE);
  else if ($Verbose) logEntry('Verified '.$PipelineCount.' conversion pipeline(s).');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $Pipelines is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $folderName, $requiredVersion, $acceptedPipelines, $claimedEntryPoints, $pipelineIsAvailable, $pipelineRecord);
  return array($EnumerationComplete, $Pipelines, $PipelineCount); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask the capability cache what a subsystem can do with two extensions.
// / Accepts the subsystem name, the input extension & the output extension, in that order.
// / Returns whether reading is known, whether writing is known, whether the input can be
// / read & whether the output can be written, in that order.
// / The two known flags are the point. A caller must be able to tell a tool saying no from
// / a tool that was never asked, & most tools were never asked. LibreOffice, Inkscape, Dia
// / & OpenSCAD have no format list command in any released version, so reading their
// / silence as a refusal would remove every document, drawing & vector conversion from a
// / machine where all four work perfectly.
// / A missing cache, a refused cache & a subsystem the cache has never heard of all resolve
// / to not known, which leaves the declaration standing.
// / The cache is read ONCE per request & carried, because a conversion of ten files would
// / otherwise read the same file ten times.
function capabilityVerdict($subsystemName, $inputExtension, $outputExtension) {
  // / Set variables.
  global $CapabilityRecords, $CapabilityCacheWasRead, $EnableMemoryProtection;
  $ReadIsKnown = $WriteIsKnown = $CanReadInput = $CanWriteOutput = FALSE;
  $cacheIsAvailable = FALSE;
  $subsystemRecord = array();
  if (!$CapabilityCacheWasRead) {
    $CapabilityCacheWasRead = TRUE;
    if (function_exists('readCapabilityCache')) list ($cacheIsAvailable, $CapabilityRecords) = readCapabilityCache();
    else $CapabilityRecords = array(); }
  // / A subsystem serves several pipelines & several dependencies may serve one subsystem.
  // / The first record naming this subsystem & reporting a state answers for it.
  if (is_array($CapabilityRecords)) {
    foreach ($CapabilityRecords as $subsystemRecord) {
      if (!isset($subsystemRecord['Subsystem']) or (string)$subsystemRecord['Subsystem'] !== (string)$subsystemName) continue;
      if (isset($subsystemRecord['ReadState']) && (string)$subsystemRecord['ReadState'] === 'detected') {
        $ReadIsKnown = TRUE;
        if (in_array($inputExtension, (array)$subsystemRecord['CanRead'], TRUE)) $CanReadInput = TRUE; }
      if (isset($subsystemRecord['WriteState']) && (string)$subsystemRecord['WriteState'] === 'detected') {
        $WriteIsKnown = TRUE;
        if (in_array($outputExtension, (array)$subsystemRecord['CanWrite'], TRUE)) $CanWriteOutput = TRUE; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cacheIsAvailable, $subsystemRecord, $subsystemName, $inputExtension, $outputExtension);
  return array($ReadIsKnown, $WriteIsKnown, $CanReadInput, $CanWriteOutput); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report whether one pipeline claims one conversion.
// / Accepts a pipeline record, the input extension & the output extension, in that order.
// / Returns a claim boolean.
// / Capability is the cross product of the declared input & output lists, narrowed by the
// / declared exclusion pairs. Full pair enumeration would make a forty format pipeline
// / unreadable & the exclusion list keeps the nonsense pairs honest at a fraction of the cost.
function pipelineClaimsConversion($pipelineRecord, $inputExtension, $outputExtension) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PipelineClaimsIt = FALSE;
  $cleanInput = $cleanOutput = $excludedPair = $detectionType = $configuredDetection = '';
  $warnOnMismatch = FALSE;
  $readIsKnown = $writeIsKnown = $toolReadsInput = $toolWritesOutput = $declarationAllows = $detectionAllows = FALSE;
  $cleanInput = strtolower(trim((string)$inputExtension));
  $cleanOutput = strtolower(trim((string)$outputExtension));
  $excludedPair = $cleanInput.'>'.$cleanOutput;
  // / Initialize a local fallback that configuration cannot overwrite. An administrator who
  // / has not got this setting at all, or who typed something this manager does not know,
  // / gets the behaviour the application has always had rather than a refused conversion.
  $detectionType = 'hardcoded-only';
  // / Both settings are the Engine's, in its half of config.php, & are read through the map by the names the Pipeline Core knows them by.
  $configuredDetection = (string)applicationSetting('FormatDetectionType', '');
  $warnOnMismatch = (bool)applicationSetting('WarnOnCapabilityMismatch', FALSE);
  if (in_array($configuredDetection, array('hardcoded-only', 'detected-advisory', 'detected-restrictive', 'detected-additive'), TRUE)) $detectionType = $configuredDetection;
  // / Under hardcoded-only, config.php is authoritative & a pipeline may not narrow it.
  // / convertFiles() has already tested this pair against the administrator's format arrays, so it is approved by now.
  // / Testing it again against a declaration would let an incomplete $Capabilities list delete a working conversion.
  // / So the declared lists are informational here, & only the exclusions are enforced, because those only remove a failing pair.
  // / The declared lists become authoritative in the narrowing modes, which is why they are still required, validated & carried.
  // /
  // / detected-advisory decides exactly what hardcoded-only decides.
  // / It lets detection run & report every disagreement without costing anybody a conversion while the alias tables fill in.
  // / A mode that reported problems & also acted on them would give an administrator no safe way to try detection.
  if (!in_array($excludedPair, $pipelineRecord['Exclude'], TRUE)) {
    if ($detectionType === 'hardcoded-only') $PipelineClaimsIt = TRUE;
    else {
      // / Detection asks whether the tool behind this pipeline actually reads the input &
      // / writes the output. It answers detected, unknown or unavailable, & only detected
      // / is allowed to remove anything.
      list ($readIsKnown, $writeIsKnown, $toolReadsInput, $toolWritesOutput) = capabilityVerdict($pipelineRecord['Subsystem'], $cleanInput, $cleanOutput);
      $declarationAllows = (in_array($cleanInput, $pipelineRecord['Input'], TRUE) && in_array($cleanOutput, $pipelineRecord['Output'], TRUE));
      $detectionAllows = ((!$readIsKnown or $toolReadsInput) && (!$writeIsKnown or $toolWritesOutput));
      // / Advisory decides what hardcoded-only decides & reports what the other modes would
      // / have done. That is the whole of its behaviour & the reason it is the default.
      if ($detectionType === 'detected-advisory') {
        $PipelineClaimsIt = TRUE;
        if (!$detectionAllows && $warnOnMismatch) warningEntry('Capability mismatch. The '.$pipelineRecord['Family'].' pipeline claims '.$cleanInput.' to '.$cleanOutput.' & '.$pipelineRecord['Subsystem'].' reports it cannot. A narrowing mode would refuse this conversion. Check the alias table in depends.php before enabling one.'); }
      // / Restrictive keeps a pair only when the declaration allows it & detection has not
      // / contradicted it. Unknown never contradicts anything.
      else if ($detectionType === 'detected-restrictive') $PipelineClaimsIt = ($declarationAllows && $detectionAllows);
      // / Additive keeps a pair the declaration allows even where config.php omitted it,
      // / which convertFiles() has already decided by the time anything reaches here. It is
      // / still bounded by the declaration & still refused by a contradiction.
      else $PipelineClaimsIt = ($declarationAllows && $detectionAllows); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanInput, $cleanOutput, $excludedPair, $detectionType, $configuredDetection, $warnOnMismatch, $readIsKnown, $writeIsKnown, $toolReadsInput, $toolWritesOutput, $declarationAllows, $detectionAllows, $pipelineRecord, $inputExtension, $outputExtension);
  return $PipelineClaimsIt; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report every family that can do something with one input extension.
// / Accepts the input extension. Returns a completion boolean & the description records.
// / This is for the interface & it never resolves to one answer.
// / An rtf file is claimed by Document & by Ebook & BOTH are offered, each with its own
// / options panel & its own format list. A file supported by ImageMagick & by 7z shows an
// / image menu & an archive menu. Offering every available conversion is the design.
// / Two implementations of one family are merged into one entry whose output list is the
// / union of both, because a user choosing a format should never have to choose a converter.
function describePipelineCapabilities($inputExtension) {
  // / Set variables.
  global $Pipelines, $EnableMemoryProtection;
  $DescriptionComplete = FALSE;
  $CapabilityDescriptions = array();
  $cleanInput = $familyKey = '';
  $mergedOutputs = array();
  $cleanInput = strtolower(trim((string)$inputExtension));
  if (is_array($Pipelines)) {
    foreach ($Pipelines as $pipelineRecord) {
      if (!in_array($cleanInput, $pipelineRecord['Input'], TRUE)) continue;
      $familyKey = $pipelineRecord['Family'];
      if (!isset($CapabilityDescriptions[$familyKey])) {
        $CapabilityDescriptions[$familyKey] = array();
        $CapabilityDescriptions[$familyKey]['Family'] = $pipelineRecord['Family'];
        $CapabilityDescriptions[$familyKey]['DisplayName'] = $pipelineRecord['DisplayName'];
        $CapabilityDescriptions[$familyKey]['RequestFields'] = $pipelineRecord['RequestFields'];
        $CapabilityDescriptions[$familyKey]['Output'] = array(); }
      // / The union of both implementations, with anything either one excludes for this
      // / input removed, so a menu never offers a pair no installed implementation claims.
      $mergedOutputs = array();
      foreach ($pipelineRecord['Output'] as $candidateOutput) if (!in_array($cleanInput.'>'.$candidateOutput, $pipelineRecord['Exclude'], TRUE)) array_push($mergedOutputs, $candidateOutput);
      redeclare($CapabilityDescriptions[$familyKey]['Output'], array_values(array_unique(array_merge($CapabilityDescriptions[$familyKey]['Output'], $mergedOutputs)))); }
    $DescriptionComplete = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CapabilityDescriptions is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $candidateOutput, $pipelineRecord, $cleanInput, $familyKey, $mergedOutputs, $inputExtension);
  return array($DescriptionComplete, $CapabilityDescriptions); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the union of every format every verified pipeline can handle.
// / Accepts no arguments. Returns a completion boolean, the input union & the output union.
// / The application builds its list of allowed extensions from what it enables, & rejects an upload
// / of any extension missing from it, so a pipeline declared format that never reaches that list
// / cannot be uploaded & can therefore never be converted. This is what feeds that.
function buildPipelineFormatArrays() {
  // / Set variables.
  global $Pipelines, $EnableMemoryProtection;
  $FormatArraysAreBuilt = FALSE;
  $PipelineInputFormats = $PipelineOutputFormats = array();
  if (is_array($Pipelines)) {
    foreach ($Pipelines as $pipelineRecord) {
      redeclare($PipelineInputFormats, array_merge($PipelineInputFormats, $pipelineRecord['Input']));
      redeclare($PipelineOutputFormats, array_merge($PipelineOutputFormats, $pipelineRecord['Output'])); }
    redeclare($PipelineInputFormats, array_values(array_unique($PipelineInputFormats)));
    redeclare($PipelineOutputFormats, array_values(array_unique($PipelineOutputFormats)));
    $FormatArraysAreBuilt = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineRecord);
  return array($FormatArraysAreBuilt, $PipelineInputFormats, $PipelineOutputFormats); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to rank every implementation that can serve one conversion.
// / Accepts the family, the input extension & the output extension, in that order.
// / Returns a resolution boolean & the ordered candidate folder names, in that order.
// / This is for dispatch & it does resolve, unlike describePipelineCapabilities().
// / By the time a conversion arrives the user has already chosen an output format from one
// / specific menu, so the family, input & output together usually name one implementation.
// / More than one candidate means an alternative implementation of the same family is
// / installed, which is what makes fallback possible.
// / Ordering is by declared priority & then by folder name, so the result never depends on
// / the order a filesystem happened to return.
function resolvePipelineCandidates($conversionFamily, $inputExtension, $outputExtension) {
  // / Set variables.
  global $Pipelines, $EnableMemoryProtection;
  $CandidatesAreResolved = FALSE;
  $CandidateFolders = array();
  $candidateRanking = array();
  $sortKey = $pairName = '';
  $candidatePriority = 0;
  $pairName = strtolower(trim((string)$inputExtension)).'>'.strtolower(trim((string)$outputExtension));
  if (is_array($Pipelines)) {
    foreach ($Pipelines as $folderName => $pipelineRecord) {
      if ($pipelineRecord['Family'] !== $conversionFamily) continue;
      // / An operation pipeline is never a conversion candidate. OCR shares this manager
      // / with the conversion pipelines & has an entirely different signature, so reaching
      // / it from convert() would call it with the wrong arguments & a wrong return shape.
      if ($pipelineRecord['Kind'] !== 'conversion') continue;
      if (!pipelineClaimsConversion($pipelineRecord, $inputExtension, $outputExtension)) continue;
      // / A pair the pipeline gives a place of its own sorts by that place, & every other pair by the pipeline's priority, from v5.1.8.
      redeclare($candidatePriority, ((isset($pipelineRecord['PairPriority']) && is_array($pipelineRecord['PairPriority']) && isset($pipelineRecord['PairPriority'][$pairName])) ? (int)$pipelineRecord['PairPriority'][$pairName] : (int)$pipelineRecord['Priority']));
      // / The key sorts numerically by priority & alphabetically within a priority.
      // / Padding keeps 40 below 400 without a second comparison pass.
      $sortKey = str_pad((string)$candidatePriority, 6, '0', STR_PAD_LEFT).'-'.$folderName;
      $candidateRanking[$sortKey] = $folderName; }
    ksort($candidateRanking);
    $CandidateFolders = array_values($candidateRanking);
    if (count($CandidateFolders) > 0) $CandidatesAreResolved = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CandidateFolders is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $folderName, $pipelineRecord, $candidateRanking, $sortKey, $pairName, $candidatePriority, $conversionFamily, $inputExtension, $outputExtension);
  return array($CandidatesAreResolved, $CandidateFolders); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report whether any installed pipeline serves one specific conversion.
// / Accepts the family, the input extension & the output extension, in that order.
// / Returns a boolean & nothing else. It reads declarations & loads no pipeline code.
// /
// / The core asks this before it dispatches & that ordering is the whole point.
// / A manager that verified one pipeline is active, & being active says nothing about
// / whether it can serve the conversion in front of it. A core that asked only whether the
// / manager had loaded would hand it every conversion & lose the ones no pipeline claims,
// / on an installation whose built in converter for that family works perfectly.
// /
// / This is deliberately cheap. It re-runs the same resolution dispatch will run rather
// / than caching a verdict, because the answer is a scan of arrays already in memory & a
// / cached verdict is one more thing that can disagree with the code that acts on it.
function familyHasPipeline($conversionFamily, $inputExtension, $outputExtension) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FamilyIsServed = FALSE;
  $candidateFolders = array();
  list ($FamilyIsServed, $candidateFolders) = resolvePipelineCandidates($conversionFamily, $inputExtension, $outputExtension);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $candidateFolders, $conversionFamily, $inputExtension, $outputExtension);
  return $FamilyIsServed; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load one pipeline's converter & confirm its entry point exists.
// / Accepts the pipeline folder name. Returns a readiness boolean & the entry point name.
// / pipeline.php is required with require_once & NEVER require, because it defines
// / functions & a second load is a fatal redeclare in a request a user is waiting on.
// / A pipeline with no core file is a pipeline whose entry point still lives in the core.
// / That is supported & is how a pipeline is migrated out of convertCore.php one step at a
// / time, so the entry point is tested rather than the file.
function loadPipelineCore($pipelineFolderName) {
  // / Set variables.
  global $Pipelines, $CoreLoaded, $Verbose, $EnableMemoryProtection, $EngineActiveSurface;
  $PipelineIsReady = FALSE;
  $PipelineEntryPointName = '';
  $pipelineRecord = array();
  // / Declared rather than left to the foreach that may not run. A pipeline declaring no
  // / shared modules never enters that loop, & purging a variable the loop never created is
  // / a warning on every scan.
  $activeSurface = $sharedModuleName = '';
  if (!isset($Pipelines[$pipelineFolderName])) warningEntry('Dispatch asked for the '.$pipelineFolderName.' pipeline, which was never verified.');
  else {
    $pipelineRecord = $Pipelines[$pipelineFolderName];
    $PipelineEntryPointName = $pipelineRecord['EntryPoint'];
    // / A pipeline is refused from a surface it does not permit.
    // / Usage was declared & displayed & never checked, which made it documentation.
    // / A scanner is useful from a terminal & from a schedule. A download has no meaning
    // / from a terminal at all. Those are different answers & the declaration is where an
    // / application says which it wants.
    // / An EMPTY $EngineActiveSurface enforces nothing. An application that has not said
    // / how it was reached gets every pipeline, which is what happened before this existed
    // / & is the only safe default for one that has not been wired up.
    // / The refusal is a WARNING rather than an error. Asking from the wrong surface is a
    // / caller mistake, & the caller is told without it taking anything else down.
    $activeSurface = (isset($EngineActiveSurface) && is_string($EngineActiveSurface)) ? trim(strtolower($EngineActiveSurface)) : '';
    if ($activeSurface !== '' && !empty($pipelineRecord['Usage']) && !in_array($activeSurface, $pipelineRecord['Usage'], TRUE)) warningEntry('The '.$pipelineFolderName.' pipeline permits '.implode(', ', $pipelineRecord['Usage']).' & was asked for from '.$activeSurface.'. It was refused.');
    // / A pipeline whose approvals do not let it run is refused here, from v5.1.0, so a request for one no page offered is
    // / refused as well. approvalsLetPipelineRun() has said why.
    else if (!approvalsLetPipelineRun($pipelineFolderName)) $PipelineIsReady = FALSE;
    else {
    // / Shared modules load FIRST. A converter that calls into one would otherwise be
    // / parsed & called before the functions it depends on exist. A module that refuses to
    // / load only warns here, because the entry point check below is what actually decides
    // / whether this pipeline can run & a converter may declare a module it barely uses.
    foreach ($pipelineRecord['SharedModules'] as $sharedModuleName) loadSharedModule($sharedModuleName);
    if ($pipelineRecord['HasConverter']) require_once ($pipelineRecord['ConverterPath']);
    // / The entry point is the only thing that decides whether this pipeline can run,
    // / whether it arrived from its own folder or was already present in the core.
    // / The message names the file the converter is expected in, because the commonest way
    // / to reach this line is a folder whose converter is still called pipelineCore.php.
    // / That name belonged to this file until the vocabulary settled, so a pipeline written
    // / against an earlier release looks to this code like a pipeline with no converter.
    if (!function_exists($PipelineEntryPointName)) errorEntry('The '.$pipelineFolderName.' pipeline declared the entry point '.$PipelineEntryPointName.', which does not exist! Its converter is expected at '.$pipelineRecord['ConverterPath'].'.', 34002, FALSE);
    else {
      $PipelineIsReady = TRUE;
      if ($Verbose) logEntry('Loaded the '.$pipelineFolderName.' pipeline, entry point '.$PipelineEntryPointName.'.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
    // / Closes the surface check above.
    }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PipelineEntryPointName is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $activeSurface, $sharedModuleName, $pipelineRecord, $pipelineFolderName);
  return array($PipelineIsReady, $PipelineEntryPointName); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a pipeline's approvals let it run, & to say where they fall short, from v5.1.0.
// / Accepts the pipeline's folder name. Returns TRUE where it may run.
// / Where --Require Current Dependency Approvals-- is TRUE, a pipeline runs only where every dependency its record names holds a current
// / approval, & one that is refused says why. Where it is FALSE, every pipeline runs, & one whose record holds an approval that has
// / lapsed says that it runs on it. An approval never given does not, because -v & --setup --check-depends report it, & an installation
// / would otherwise warn on every conversion for an audit nobody has begun.
// / Each warning is written once a request for each pipeline, & $ApprovalWarningsGiven keeps which, because a request that converts
// / many files loads the same pipeline for each of them.
function approvalsLetPipelineRun($pipelineFolderName) {
  // / Set variables.
  global $RequireCurrentDependencyApprovals, $ApprovalWarningsGiven, $EnableMemoryProtection;
  $PipelineMayRun = TRUE;
  $approvalsAreCurrent = $recordWasRead = $warningIsDue = FALSE;
  $lackingApprovals = $approvalRecord = $lackingNames = $lapsedNames = array();
  $dependencyName = '';
  if (!isset($ApprovalWarningsGiven) or !is_array($ApprovalWarningsGiven)) $ApprovalWarningsGiven = array();
  $warningIsDue = !isset($ApprovalWarningsGiven[(string)$pipelineFolderName]);
  list ($approvalsAreCurrent, $lackingApprovals, $recordWasRead) = pipelineApprovalsAreCurrent($pipelineFolderName);
  foreach ($lackingApprovals as $dependencyName => $approvalRecord) {
    $lackingNames[] = (string)$dependencyName;
    if ((string)$approvalRecord['State'] === 'lapsed') $lapsedNames[] = (string)$dependencyName; }
  if (isset($RequireCurrentDependencyApprovals) && $RequireCurrentDependencyApprovals === TRUE && !$approvalsAreCurrent) {
    $PipelineMayRun = FALSE;
    if ($warningIsDue && !$recordWasRead) warningEntry('The '.$pipelineFolderName.' pipeline was refused, because --Require Current Dependency Approvals-- is TRUE & its DEPENDENCY_APPROVALS.txt cannot be read.');
    else if ($warningIsDue) warningEntry('The '.$pipelineFolderName.' pipeline was refused, because --Require Current Dependency Approvals-- is TRUE & its record holds no current approval of '.namesInSentence($lackingNames).'.'); }
  else if ($warningIsDue && count($lapsedNames) > 0) warningEntry('The '.$pipelineFolderName.' pipeline runs on '.(count($lapsedNames) === 1 ? 'a lapsed approval' : 'lapsed approvals').' of '.namesInSentence($lapsedNames).'. Its DEPENDENCY_APPROVALS.txt is due a fresh audit.');
  $ApprovalWarningsGiven[(string)$pipelineFolderName] = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $approvalsAreCurrent, $recordWasRead, $warningIsDue, $lackingApprovals, $approvalRecord, $lackingNames, $lapsedNames, $dependencyName, $pipelineFolderName);
  return $PipelineMayRun; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the dependency manifest & the Dependency Core where a request has not loaded them.
// / Accepts nothing. Returns whether the manifest is loaded & whether the Dependency Core is, in that order.
// / The manifest is loaded by the Dependency Core & the Dependency Core only loads for --setup, so on a request both are loaded here.
// / verifyCoreComponent requires once, so asking on every call costs nothing, & it honours the version pin, which a bare require would not.
// / The Engine's loadDependsManifest() reads both halves of the manifest through the Dependency Core, from v4.2.4, & keeps what it read.
function loadDependencyKnowledge() {
  // / Set variables.
  global $DirSep, $RequiredDependencyCoreVersion, $EnableMemoryProtection;
  $ManifestIsLoaded = $DependencyCoreIsLoaded = $dependencyCoreLoaded = FALSE;
  $dependencyCoreVersion = '';
  if (function_exists('loadDependsManifest')) $ManifestIsLoaded = loadDependsManifest();
  if (!function_exists('resolveDependencyState') && function_exists('verifyCoreComponent')) list ($dependencyCoreLoaded, $dependencyCoreVersion) = verifyCoreComponent('Dependency Core', 'Engine'.$DirSep.'Cores'.$DirSep.'dependencyCore.php', 'DependencyCoreVersion', (string)$RequiredDependencyCoreVersion);
  $DependencyCoreIsLoaded = function_exists('resolveDependencyChoice');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $dependencyCoreLoaded, $dependencyCoreVersion);
  return array($ManifestIsLoaded, $DependencyCoreIsLoaded); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find a dependency's entry in the manifest by the name the manifest spells it.
// / Accepts the name. Returns whether an entry has that name & the first entry that does, in that order.
// / The manifest must already be loaded, which loadDependencyKnowledge() does. An unloaded manifest has no entry.
function manifestEntryNamed($manifestName) {
  // / Set variables.
  global $DependsManifest, $EnableMemoryProtection;
  $EntryWasFound = FALSE;
  $ManifestEntry = $candidateEntry = array();
  if (isset($DependsManifest) && is_array($DependsManifest)) foreach ($DependsManifest as $candidateEntry) {
    if (!is_array($candidateEntry) or (string)($candidateEntry['Name'] ?? '') !== (string)$manifestName) continue;
    $ManifestEntry = $candidateEntry;
    $EntryWasFound = TRUE;
    break; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $candidateEntry, $manifestName);
  return array($EntryWasFound, $ManifestEntry); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the tools a pipeline cannot run without are installed.
// / Accepts the pipeline's folder name. Returns whether they are & each requirement that is not met, in that order.
// / Each requirement is a group of tools, any one of which will do, & a group with no tool installed is not met.
// / No tool is run. dependencyIsInstalled() looks where a conversion would find each tool, so a page asks on every load & stays quick.
// / A tool that is installed but too old is believed, because only running it could say, & its pipeline says why when it is refused the tool.
// / Where the manifest or the Dependency Core cannot be loaded, or the manifest has no entry by a name, the requirement is believed met,
// / so a fault in finding out never hides a pipeline that works.
// / The answer is kept for the request in $PipelineToolAnswers, because a page asks about one pipeline for every file it lists.
function pipelineToolsAreInstalled($pipelineFolderName) {
  // / Set variables.
  global $Pipelines, $PipelineToolAnswers, $Verbose, $EnableMemoryProtection;
  $ToolsAreInstalled = TRUE;
  $UnmetRequirements = $requirementGroups = $requirementGroup = $manifestEntry = array();
  $manifestIsLoaded = $dependencyCoreIsLoaded = $groupIsMet = $entryWasFound = FALSE;
  $toolName = '';
  if (!isset($PipelineToolAnswers) or !is_array($PipelineToolAnswers)) $PipelineToolAnswers = array();
  if (isset($PipelineToolAnswers[(string)$pipelineFolderName])) list ($ToolsAreInstalled, $UnmetRequirements) = $PipelineToolAnswers[(string)$pipelineFolderName];
  else {
    $requirementGroups = (is_array($Pipelines) && isset($Pipelines[(string)$pipelineFolderName]['Required']) && is_array($Pipelines[(string)$pipelineFolderName]['Required'])) ? $Pipelines[(string)$pipelineFolderName]['Required'] : array();
    if (!empty($requirementGroups)) list ($manifestIsLoaded, $dependencyCoreIsLoaded) = loadDependencyKnowledge();
    if (!empty($requirementGroups) && (!$manifestIsLoaded or !$dependencyCoreIsLoaded or !function_exists('dependencyIsInstalled'))) {
      if ($Verbose) logEntry('The tools the '.$pipelineFolderName.' pipeline cannot run without could not be looked for, so it is offered.'); }
    else foreach ($requirementGroups as $requirementGroup) {
      redeclare($groupIsMet, FALSE);
      foreach ($requirementGroup as $toolName) {
        list ($entryWasFound, $manifestEntry) = manifestEntryNamed($toolName);
        if (!$entryWasFound) warningEntry('The '.$pipelineFolderName.' pipeline cannot run without '.$toolName.', which the dependency manifest does not name, so it is believed installed.');
        if (!$entryWasFound or dependencyIsInstalled($manifestEntry)) {
          $groupIsMet = TRUE;
          break; } }
      if (!$groupIsMet) {
        $ToolsAreInstalled = FALSE;
        $UnmetRequirements[] = implode(' or ', $requirementGroup); } }
    if (!$ToolsAreInstalled && $Verbose) logEntry('The '.$pipelineFolderName.' pipeline is not offered, because '.implode(' & ', $UnmetRequirements).' '.(count($UnmetRequirements) === 1 ? 'is' : 'are').' not installed.');
    $PipelineToolAnswers[(string)$pipelineFolderName] = array($ToolsAreInstalled, $UnmetRequirements); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $UnmetRequirements is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $requirementGroups, $requirementGroup, $manifestEntry, $manifestIsLoaded, $dependencyCoreIsLoaded, $groupIsMet, $entryWasFound, $toolName, $pipelineFolderName);
  return array($ToolsAreInstalled, $UnmetRequirements); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the dependency approval record a pipeline carries, from v5.1.0.
// / Accepts the pipeline's folder name. Returns the path of the DEPENDENCY_APPROVALS.txt in its folder, which may not exist.
// / A pipeline is detachable, so the record of what it runs & who approved it travels in its folder. See ABOUT_DEPENDENCIES.txt.
function pipelineApprovalRecordPath($pipelineFolderName) {
  // / Set variables.
  global $InstLoc, $DirSep, $EnableMemoryProtection;
  $RecordPath = '';
  $RecordPath = $InstLoc.$DirSep.'Resources'.$DirSep.'Pipelines'.$DirSep.(string)$pipelineFolderName.$DirSep.'DEPENDENCY_APPROVALS.txt';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineFolderName);
  return $RecordPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether every dependency a pipeline's record names holds a current approval, from v5.1.0.
// / Accepts the pipeline's folder name.
// / Returns whether every one does, each approval that is not current keyed by the dependency's name, & whether the record was read,
// / in that order. Each approval holds its State, Reason & Expires, as the Dependency Core's readApprovalRecord() gives them.
// / The record is the pipeline's own, & its sections are its dependencies, as the approvals tool wrote them from what it runs.
// / A record that cannot be read approves nothing, & neither does one where the Dependency Core cannot be loaded to read it.
function pipelineApprovalsAreCurrent($pipelineFolderName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ApprovalsAreCurrent = $RecordWasRead = FALSE;
  $LackingApprovals = array();
  $recordApprovals = $approvalRecord = array();
  $dependencyName = '';
  $manifestIsLoaded = $dependencyCoreIsLoaded = FALSE;
  list ($manifestIsLoaded, $dependencyCoreIsLoaded) = loadDependencyKnowledge();
  if ($dependencyCoreIsLoaded && function_exists('readApprovalRecord')) list ($RecordWasRead, $recordApprovals) = readApprovalRecord(pipelineApprovalRecordPath($pipelineFolderName), approvalsToday());
  if ($RecordWasRead) {
    $ApprovalsAreCurrent = TRUE;
    foreach ($recordApprovals as $dependencyName => $approvalRecord) {
      if ((string)$approvalRecord['State'] === 'current') continue;
      $ApprovalsAreCurrent = FALSE;
      $LackingApprovals[(string)$dependencyName] = $approvalRecord; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LackingApprovals is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $recordApprovals, $approvalRecord, $dependencyName, $manifestIsLoaded, $dependencyCoreIsLoaded, $pipelineFolderName);
  return array($ApprovalsAreCurrent, $LackingApprovals, $RecordWasRead); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a pipeline may be offered, from v5.1.0.
// / Accepts the pipeline's folder name.
// / Returns whether it may be, each requirement that is not installed, each approval that is not current keyed by the dependency's name,
// / & whether its record was read, in that order. The approvals are empty, & the record is said to be read, where they were not asked.
// / A pipeline is offered where the tools it cannot run without are installed, as pipelineToolsAreInstalled() says, & where
// / --Require Current Dependency Approvals-- is TRUE, only where every dependency its record names holds a current approval as well.
// / The record is read only where that setting is TRUE, so a page reads none unless the approvals decide what it offers.
function pipelineMayBeOffered($pipelineFolderName) {
  // / Set variables.
  global $RequireCurrentDependencyApprovals, $EnableMemoryProtection;
  $PipelineMayBeOffered = FALSE;
  $RecordWasRead = TRUE;
  $UnmetRequirements = $LackingApprovals = array();
  $toolsAreInstalled = FALSE;
  $approvalsAreCurrent = TRUE;
  list ($toolsAreInstalled, $UnmetRequirements) = pipelineToolsAreInstalled($pipelineFolderName);
  if (isset($RequireCurrentDependencyApprovals) && $RequireCurrentDependencyApprovals === TRUE) list ($approvalsAreCurrent, $LackingApprovals, $RecordWasRead) = pipelineApprovalsAreCurrent($pipelineFolderName);
  $PipelineMayBeOffered = ($toolsAreInstalled && $approvalsAreCurrent);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $UnmetRequirements & $LackingApprovals are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $toolsAreInstalled, $approvalsAreCurrent, $pipelineFolderName);
  return array($PipelineMayBeOffered, $UnmetRequirements, $LackingApprovals, $RecordWasRead); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a verified pipeline may be offered to a user.
// / Accepts the pipeline's folder name. Returns TRUE where the tools it cannot run without are installed, from v4.2.1.
// / It answers from what the pipeline declares in $PipelineRequiredDependencies, & never runs a tool to answer.
// / From v5.1.7 it answers through pipelineMayBeOffered(), so where --Require Current Dependency Approvals-- is TRUE a pipeline is
// / offered only while its record approves everything it runs as well.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function pipelineIsOffered($pipelineFolderName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PipelineIsOffered = FALSE;
  $recordWasRead = FALSE;
  $unmetRequirements = $lackingApprovals = array();
  list ($PipelineIsOffered, $unmetRequirements, $lackingApprovals, $recordWasRead) = pipelineMayBeOffered($pipelineFolderName);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $unmetRequirements, $lackingApprovals, $recordWasRead, $pipelineFolderName);
  return $PipelineIsOffered; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the formats the operation pipelines of one family read or write.
// / Accepts the family, the list to read, which is Input or Output, & whether to leave out a pipeline that may not be offered, in that order.
// / Returns every format those pipelines declare in that list, lowercased & each once.
// / A workflow is checked against every format a family declares & runs only those it may be offered, from v4.2.1,
// / so a step naming a format whose tool is not installed here is a workflow this server cannot run, & not a mistake in the workflow.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function operationFamilyFormats($operationFamily, $formatList, $offeredOnly) {
  // / Set variables.
  global $PipelineCoreActive, $Pipelines, $EnableMemoryProtection;
  $FamilyFormats = $pipelineRecord = array();
  $folderName = '';
  if (!empty($PipelineCoreActive) && is_array($Pipelines)) foreach ($Pipelines as $folderName => $pipelineRecord) {
    if (is_array($pipelineRecord) && (string)($pipelineRecord['Kind'] ?? '') === 'operation' && (string)($pipelineRecord['Family'] ?? '') === (string)$operationFamily && is_array($pipelineRecord[(string)$formatList] ?? NULL) && ($offeredOnly !== TRUE or pipelineIsOffered($folderName))) redeclare($FamilyFormats, array_merge($FamilyFormats, $pipelineRecord[(string)$formatList])); }
  $FamilyFormats = array_values(array_unique(array_map('strtolower', array_map('strval', $FamilyFormats))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineRecord, $folderName, $operationFamily, $formatList, $offeredOnly);
  return $FamilyFormats; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the formats metadata may be stripped from.
// / Accepts nothing. Returns the formats the installed Metadata pipeline says it reads, & none without it or without the tools it cannot run without, MAT2 among them.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function metadataOperationFormats() {
  // / Set variables.
  $MetadataFormats = array();
  $MetadataFormats = operationFamilyFormats('Metadata', 'Input', TRUE);
  return $MetadataFormats; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the formats a picture may be drawn of, from v5.1.7.
// / Accepts nothing. Returns the formats the installed Preview pipeline says it reads that the list the contract maps to ModelInputFormats
// / names too, & none without it or without Blender. An application that maps no list has every format that pipeline reads.
// / A format an administrator takes out of an application's model input formats is neither converted nor drawn, so a reader can be turned
// / off in one place.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function previewOperationFormats() {
  // / Set variables.
  global $EnableMemoryProtection;
  $PreviewFormats = $modelFormats = array();
  $modelFormats = applicationSetting('ModelInputFormats', NULL);
  $PreviewFormats = operationFamilyFormats('Preview', 'Input', TRUE);
  if (is_array($modelFormats)) $PreviewFormats = array_values(array_intersect($PreviewFormats, array_values(array_unique(array_map('strtolower', $modelFormats)))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PreviewFormats is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $modelFormats);
  return $PreviewFormats; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand a pipeline a verified tool by manifest name.
// / Accepts the name as the dependency manifest spells it. Returns the path to the binary,
// / or FALSE when it is missing, too old or unusable.
// /
// / A pipeline asks this rather than carrying its own check, so a pipeline copied into another application still runs.
// / The manifest already carries VersionCommand, VersionPattern & MinimumVersion for every tool a pipeline uses.
// / It asks the Dependency Core rather than probing, so a pipeline gets the answer --setup --check-depends gives.
// / That includes the architecture rules, the version window & the policy gates, so a gated tool is refused here too.
// / FALSE means do not run, & every caller must treat it that way.
// / The verdict is kept, so verifiedToolVerdict() can say why a tool was refused, & verifiedToolCommand() starts what was verified.
function verifiedToolPath($manifestName) {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection, $ToolVerdicts;
  $VerifiedPath = FALSE;
  $dependencyStatus = $detectedVersion = $rawOutput = $binaryPath = $binaryOrigin = '';
  $manifestEntry = array();
  $entryWasFound = $dependencyIsPresent = $manifestIsLoaded = $dependencyCoreIsLoaded = $toolIsRequired = FALSE;
  list ($manifestIsLoaded, $dependencyCoreIsLoaded) = loadDependencyKnowledge();
  if (!$manifestIsLoaded) warningEntry('The dependency manifest could not be read, so '.(string)$manifestName.' could not be verified.');
  else if (!$dependencyCoreIsLoaded) warningEntry('The Dependency Core is unavailable, so '.(string)$manifestName.' could not be verified.');
  else {
    list ($entryWasFound, $manifestEntry) = manifestEntryNamed($manifestName);
    if ($entryWasFound) {
      // / SIX values & the status is THIRD. Guessing the shape returned the presence flag
      // / as the status, so every tool reported as status 1 & was refused.
      // / The path is FIFTH & is the program that answered inside the window, which is this
      // / application's own build where it has one, so the program verified is the program run.
      list ($dependencyIsPresent, $detectedVersion, $dependencyStatus, $rawOutput, $binaryPath, $binaryOrigin) = resolveDependencyChoice($manifestEntry);
      // / The verdict is kept for verifiedToolVerdict(), so a pipeline that is refused a tool can say why.
      // / The version found is kept third, from v5.1.0, so -v can say what it found, through the Engine's toolShortfall().
      if (!isset($ToolVerdicts) or !is_array($ToolVerdicts)) $ToolVerdicts = array();
      $ToolVerdicts[(string)$manifestName] = array((string)$dependencyStatus, (string)$rawOutput, (string)$detectedVersion);
      // / ok is the only status a pipeline may run on. absent, outdated, too-new,
      // / unsupported, misconfigured & refused all mean the same thing to a caller.
      if ($dependencyStatus === 'ok') {
        $VerifiedPath = $binaryPath;
        if ($VerifiedPath === '') $VerifiedPath = FALSE;
        else if ($Verbose) logEntry((string)$manifestName.' verified at '.$VerifiedPath.', version '.$detectedVersion.($binaryOrigin === 'own' ? ', '.engineApplicationName().'\'s own build' : '').'.'); }
      // / A missing OPTIONAL tool is logged, not warned. RAR is optional to archiving, & a warning on every request
      // / for a tool nobody needs is noise.
      // / The old checks only logged these. A pipeline that truly needs a tool raises its own error
      // / when it gets FALSE, so nothing actionable is lost by logging here instead.
      // / Required is read from the manifest, which already says which tools the application needs.
      else {
        $toolIsRequired = (isset($manifestEntry['Required']) && $manifestEntry['Required'] === TRUE);
        if ($toolIsRequired) warningEntry((string)$manifestName.' is '.$dependencyStatus.' & will not be used.');
        else logEntry((string)$manifestName.' is '.$dependencyStatus.' & will not be used.'); } }
    else warningEntry('No manifest entry is named '.(string)$manifestName.', so it could not be verified.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $toolIsRequired, $manifestIsLoaded, $dependencyCoreIsLoaded, $dependencyIsPresent, $dependencyStatus, $detectedVersion, $rawOutput, $binaryPath, $binaryOrigin, $manifestEntry, $entryWasFound, $manifestName);
  return $VerifiedPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand a pipeline the command that starts a tool verifiedToolPath() verified.
// / Accepts the name as the dependency manifest spells it & the path verifiedToolPath() returned for it.
// / Returns the command, quoted for the shell, or an empty string where no path was given.
// / The tool is started as the Dependency Core asked its version, through dependencyInterpreterCommand(),
// / so the program that runs is started as the program that was verified. A tool whose entry names no interpreter is started by its path.
function verifiedToolCommand($manifestName, $verifiedPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ToolCommand = '';
  $interpreterCommand = '';
  $manifestEntry = array();
  $entryWasFound = FALSE;
  if (is_string($verifiedPath) && $verifiedPath !== '') {
    $ToolCommand = escapeshellarg($verifiedPath);
    list ($entryWasFound, $manifestEntry) = manifestEntryNamed($manifestName);
    if ($entryWasFound && function_exists('dependencyInterpreterCommand')) {
      $interpreterCommand = dependencyInterpreterCommand($manifestEntry, $verifiedPath);
      if ($interpreterCommand !== '') $ToolCommand = $interpreterCommand; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $interpreterCommand, $manifestEntry, $entryWasFound, $manifestName, $verifiedPath);
  return $ToolCommand; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say why verifiedToolPath() last refused a tool.
// / Accepts the name as the dependency manifest spells it.
// / Returns the status the Dependency Core gave it & the line of its output that says the most, in that order,
// / or two empty strings where the tool was never asked for or the Dependency Core could not be asked.
// / A pipeline names both in the error it raises, so the error says what to fix.
function verifiedToolVerdict($manifestName) {
  // / Set variables.
  global $ToolVerdicts, $EnableMemoryProtection;
  $VerdictStatus = $VerdictOutput = '';
  if (isset($ToolVerdicts) && is_array($ToolVerdicts) && isset($ToolVerdicts[(string)$manifestName]) && is_array($ToolVerdicts[(string)$manifestName])) {
    $VerdictStatus = (string)($ToolVerdicts[(string)$manifestName][0] ?? '');
    $VerdictOutput = (string)($ToolVerdicts[(string)$manifestName][1] ?? ''); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $manifestName);
  return array($VerdictStatus, $VerdictOutput); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a pipeline runs its converter once more.
// / Accepts the path the converter writes & how many attempts were made, in that order.
// / Returns TRUE while nothing is at that path & an attempt remains.
// / --File Operation Retry Count-- is how many attempts are made, & one always is.
// / Every pipeline that retries asks this, so they all count alike.
// / The setting is the Engine's, in its half of config.php, from v4.2.4. It was the application's $StopCounter until then. Where it is unset one attempt is made.
// / The folder an attempt wrote in is not the next one's, from HRConvert2 v4.5.1, so before another is made renewToolFolder() puts a new folder at the path
// / the last one had, & the command runs again as it was built. The names given last are what the next attempt finds in it again, & are left out where
// / it needs nothing but its input. Where no new folder can be made, which is warned about, no further attempt is.
function pipelineAttemptIsDue($outputPath, $attemptsMade, $carriedNames = array()) {
  // / Set variables.
  global $RetryCount, $EnableMemoryProtection;
  $AttemptIsDue = FALSE;
  $attemptLimit = max(1, (int)(isset($RetryCount) ? $RetryCount : 1));
  clearstatcache(TRUE, (string)$outputPath);
  $AttemptIsDue = ((int)$attemptsMade < $attemptLimit && !file_exists((string)$outputPath) && !is_link((string)$outputPath));
  if ($AttemptIsDue && (int)$attemptsMade > 0) $AttemptIsDue = renewToolFolder(dirname((string)$outputPath), $carriedNames);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $attemptLimit, $outputPath, $attemptsMade, $carriedNames);
  return $AttemptIsDue; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a pipeline asks its converter once more, from v5.0.0.
// / Accepts the path the converter writes, how many attempts were made, the exit status of the last one &, from HRConvert2 v4.5.1, the names the next one
// / finds in its new folder, in that order. pipelineAttemptIsDue() says what the last are.
// / Returns TRUE before the first attempt, & after it only where something outside the converter stopped the last one &
// / pipelineAttemptIsDue() allows another.
// / A converter that ran to its end & left no file would leave none again, because it would be given the same file. A pipeline that
// / asks pipelineAttemptIsDue() alone asks again anyway, as many times as --File Operation Retry Count-- allows, & waits a second longer
// / before each attempt than the last, so a file a converter cannot read is refused after five attempts & six seconds of waiting.
// / One a memory ceiling or a supervisor stopped was stopped from outside, which says nothing of the file, so that one is asked
// / again. One that crashed is not, because it would crash again on the same file. pipelineCommandWasStopped() says which.
// / One the time limit stopped is not either, because it would run out of time again. Whatever an attempt that ended before
// / it finished left is removed before anything is decided, as discardInterruptedOutput() explains.
function pipelineRetryIsDue($outputPath, $attemptsMade, $lastExitStatus, $carriedNames = array()) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RetryIsDue = FALSE;
  // / What an attempt that ended before it finished left is removed first, so it is never taken for a result, & a
  // / converter a ceiling stopped part way through its file is asked again rather than having its part kept.
  if ((int)$attemptsMade > 0) discardInterruptedOutput($outputPath, $lastExitStatus);
  $RetryIsDue = (((int)$attemptsMade === 0 or pipelineCommandWasStopped($lastExitStatus)) && pipelineAttemptIsDue($outputPath, $attemptsMade, $carriedNames));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $outputPath, $attemptsMade, $lastExitStatus, $carriedNames);
  return $RetryIsDue; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether something outside a command stopped it, from v5.0.0.
// / Accepts the command's exit status. Returns TRUE where KILL or TERM stopped it.
// / A process a signal ended exits 128 plus the signal's number, as Bubblewrap & the shell both report one. A memory ceiling & a
// / supervisor stop a converter with KILL, 9, or TERM, 15, so only 137 & 143 say something outside it stopped it, & an attempt made
// / again may finish.
// / A converter that crashed was stopped by a signal of its own making, SEGV, ABRT, BUS, FPE or ILL, & is given the same file again,
// / so it would crash again. Its 139, 134, 135, 136 or 132 is not stopped. Were 129 through 159 counted, a model that crashed Assimp
// / would be converted & would crash it again as many times as --File Operation Retry Count-- allows.
// / A converter that ran to its end may exit with more. FFMPEG from 6.1 exits with 183 where it reads nothing it knows, 234 where it
// / refuses an argument, 254 where it finds no file & 255 where it may not open one, & msgconvert's Perl exits with 255 where it dies.
// / FFMPEG & 7-Zip exit with 255 after catching a signal too, which cannot be told from that failure, so neither is asked again.
// / One that never ran exits with 127 or less, because the shell could not find it or could not start it.
// / Every pipeline & shared module that tells the two apart asks this, so none of them holds the numbers.
function pipelineCommandWasStopped($exitStatus) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CommandWasStopped = FALSE;
  $CommandWasStopped = ((int)$exitStatus === 128 + 9 or (int)$exitStatus === 128 + 15);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $exitStatus);
  return $CommandWasStopped; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a command ended before it finished, from v5.0.0.
// / Accepts the command's exit status. Returns TRUE where the time limit stopped it or a signal ended it.
// / timeout exits 124 where the time limit stopped a command, & limitCommand() gives every command one. A command a signal ended exits
// / 128 plus the signal's number, 129 through 159, whether something outside stopped it or it crashed.
// / What such a command left was never finished, so it is never a result. A command that ran to its end may exit with more, as FFMPEG's
// / 183, 234, 254 & 255 are, & none of those is counted, as pipelineCommandWasStopped() explains.
// / A converter that exits 124 itself cannot be told from one the time limit stopped. None this application runs is known to.
function pipelineCommandWasInterrupted($exitStatus) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CommandWasInterrupted = FALSE;
  $CommandWasInterrupted = ((int)$exitStatus === 124 or ((int)$exitStatus >= 128 + 1 && (int)$exitStatus <= 128 + 31));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $exitStatus);
  return $CommandWasInterrupted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove what a command left where it ended before it finished, from v5.0.0.
// / Accepts the path the command writes & its exit status, in that order. Returns TRUE where a file was removed.
// / A converter the time limit stopped, a ceiling killed or that crashed may have written part of its file, & a part is not the
// / result. It must never be offered as one, & it must never stop pipelineAttemptIsDue() from asking again where it should.
// / A file is removed. A folder or a link is left for the sweep, as pipelineOutputIsUsable() leaves one, & is never a result.
// / A command the time limit stopped is warned of whatever it left, because only the operator can give a type more time.
// / One a signal ended is warned of where it left something, because a pipeline that asks again says nothing of what it found.
// / pipelineRetryIsDue() asks this after every attempt, so a pipeline that retries through it needs nothing more. A pipeline that
// / runs a command any other way asks this itself, with the exit status, before it takes what the command left.
function discardInterruptedOutput($outputPath, $exitStatus) {
  // / Set variables.
  global $ConversionWindow, $EnableMemoryProtection;
  $OutputWasDiscarded = FALSE;
  $outputStatus = array();
  $outputType = 0;
  if (pipelineCommandWasInterrupted($exitStatus)) {
    clearstatcache(TRUE, (string)$outputPath);
    $outputStatus = @lstat((string)$outputPath);
    if (is_array($outputStatus)) $outputType = ((int)$outputStatus['mode'] & 0170000);
    if ($outputType === 0100000) $OutputWasDiscarded = @unlink((string)$outputPath);
    if ((int)$exitStatus === 124) {
      warningEntry('A converter ran out of time & was stopped'.($OutputWasDiscarded ? ', & what it left at '.basename((string)$outputPath).' was removed' : '').'. '.describeRuntimeLimit());
      // / A command in the window every attempt at a conversion shares may have been stopped by its turn running out, from v5.1.8, so that setting is named too.
      if (is_array($ConversionWindow) && isset($ConversionWindow['Opened'])) warningEntry('Every attempt at this conversion shares one window of time, & that converter\'s turn in it may be what ran out. --Maximum Fallback Runtime-- sets how long the window is.'); }
    else if ($OutputWasDiscarded) warningEntry('A converter ended on signal '.((int)$exitStatus - 128).' before it finished, so what it left at '.basename((string)$outputPath).' was removed.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $outputStatus, $outputType, $outputPath, $exitStatus);
  return $OutputWasDiscarded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run a converter's command once, from v5.0.0.
// / Accepts the command, ready to run. Returns what it printed on either stream & its exit status, in that order.
// / A pipeline asks this rather than shell_exec(), which says nothing of how a command ended, so pipelineRetryIsDue() can tell a
// / converter a signal stopped from one that ran to its end. Bubblewrap & the shell both report a signal as 128 plus its number.
// / Standard error is sent to standard output here, & a command that already sends it there is unchanged by the second redirect.
// / The listener is asked for the command's own time first, from HRConvert2 v4.5.1, because a pipeline may have built it a while ago, & for --Default Expected Runtime--
// / once it has ended, where less is left, because a command may use up all it was given.
function runPipelineCommand($pipelineCommand) {
  // / Set variables.
  global $DefaultExpectedRuntime, $EnableMemoryProtection;
  $CommandOutput = '';
  $ExitStatus = 0;
  $outputLines = array();
  renewCommandTime((string)$pipelineCommand);
  exec((string)$pipelineCommand.' 2>&1', $outputLines, $ExitStatus);
  renewOperationBudget((int)$DefaultExpectedRuntime);
  $CommandOutput = implode(PHP_EOL, $outputLines);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CommandOutput & $ExitStatus are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $outputLines, $pipelineCommand);
  return array($CommandOutput, (int)$ExitStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether what a converter left is a result.
// / Accepts the path the converter wrote. Returns whether a file is there that may be offered, & a
// / sentence saying why not, in that order. The caller decides whether that is an error.
// / A result is a file, & it has something in it.
// / A converter that fails part way can leave an empty file, as ImageMagick does for an icon, or a folder, as Calibre does for oeb.
// / An empty file is removed, & a folder or a link is left for the sweep.
// / A plain text format may hold nothing, because a document or an image with no text in it converts to an empty one.
function pipelineOutputIsUsable($outputPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $OutputIsUsable = FALSE;
  $OutputNotice = '';
  $outputStatus = array();
  $outputType = 0;
  $outputExtension = '';
  $emptyIsUsable = array('txt', 'csv', 'tsv', 'md', 'srt', 'vtt', 'sub', 'sbv', 'lrc');
  clearstatcache(TRUE, (string)$outputPath);
  $outputStatus = @lstat((string)$outputPath);
  $outputExtension = strtolower(pathinfo((string)$outputPath, PATHINFO_EXTENSION));
  if (is_array($outputStatus)) $outputType = ((int)$outputStatus['mode'] & 0170000);
  // / A converter that says it succeeded & left nothing at all is named too, because nothing else will.
  if (!is_array($outputStatus)) $OutputNotice = 'The converter reported success & left nothing at '.basename((string)$outputPath).', so the conversion failed!';
  else if ($outputType === 0100000 && ((int)$outputStatus['size'] > 0 or in_array($outputExtension, $emptyIsUsable, TRUE))) $OutputIsUsable = TRUE;
  else if ($outputType === 0100000) {
    @unlink((string)$outputPath);
    $OutputNotice = 'The converter left '.basename((string)$outputPath).' empty, so the conversion failed & the empty file was removed!'; }
  else $OutputNotice = 'The converter left '.basename((string)$outputPath).' as something other than a file, so the conversion failed!';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $OutputIsUsable & $OutputNotice are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $outputStatus, $outputType, $outputExtension, $emptyIsUsable, $outputPath);
  return array($OutputIsUsable, $OutputNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep only the verdicts a scanner pipeline may hand on, from v4.2.3.
// / Accepts what the scanner returned as its verdicts. Returns them keyed by path, each holding Verdict, Lines & ReadInPart.
// / A verdict is infected, suspicious, incomplete or clean, & its lines are text, no more than 100 of them, each no longer than 2000 bytes.
// / ReadInPart is TRUE where the scanner says that it read some of the path before a limit of its own stopped it, from HRConvert2 v4.5.1. One that
// / says nothing of it is read as not having.
// / Anything else is left out, so a scanner's mistake never reaches a user.
function cleanScanVerdicts($scannerVerdicts) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CleanVerdicts = array();
  $scannedPath = $verdictLine = NULL;
  $verdictRecord = $cleanLines = array();
  if (is_array($scannerVerdicts)) foreach ($scannerVerdicts as $scannedPath => $verdictRecord) {
    if (!is_string($scannedPath) or $scannedPath === '' or !is_array($verdictRecord) or !in_array($verdictRecord['Verdict'] ?? NULL, array('infected', 'suspicious', 'incomplete', 'clean'), TRUE)) continue;
    redeclare($cleanLines, array());
    if (isset($verdictRecord['Lines']) && is_array($verdictRecord['Lines'])) foreach ($verdictRecord['Lines'] as $verdictLine) if (is_string($verdictLine) && $verdictLine !== '' && strlen($verdictLine) <= 2000 && count($cleanLines) < 100) $cleanLines[] = $verdictLine;
    $CleanVerdicts[$scannedPath] = array('Verdict' => $verdictRecord['Verdict'], 'Lines' => $cleanLines, 'ReadInPart' => (($verdictRecord['ReadInPart'] ?? FALSE) === TRUE)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scannedPath, $verdictLine, $verdictRecord, $cleanLines, $scannerVerdicts);
  return $CleanVerdicts; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run a virus scan through a scanner pipeline.
// / Accepts the paths to scan & the scanner name, or an empty name for the configured
// / default. Returns whether the scan completed, whether anything was found, the findings,
// / the name of the scanner that ran & its verdict on each path, in that order.
// / A scanner may return a verdict on each path as a fourth value, from v4.2.3, as ScanCore does, & one that does not hands on none.
// /
// / A scanner is chosen by name & not by extension, because every scanner claims every file.
// / An administrator picks one, & a user may pick another if the interface offers it.
// / An operation is selected by what it does & a scanner by which one is wanted, so scanner is a kind of its own.
// / A scanner never changes the file it was given, because what happens to an infected file is the application's decision.
// / The findings come back as a list of strings, one per line an operator should read.
// / The caller writes them to the worker log & the user facing log, so a scanner never writes to a log itself.
// / A scan has a time of its own, whatever asked for it, from HRConvert2 v4.5.1, as every command an operation runs has. Until then one inside an operation had
// / what was left of the operation's, so a scan of a group was ended part way with its worker, & so was a conversion whose scan took long, which left
// / what the scanner wrote behind. renewOperationBudget() asks the listener for the time of one command, & each caller hands over one path.
function runVirusScan($pathsToScan, $requestedScanner) {
  // / Set variables.
  global $DefaultExpectedRuntime, $Verbose, $EnableMemoryProtection;
  $ScanCompleted = FALSE;
  $ThreatWasFound = FALSE;
  $ScanFindings = $ScanVerdicts = array();
  $ScannerUsed = '';
  $chosenFolder = $chosenScanner = $entryPointName = '';
  $pipelineIsReady = FALSE;
  // / With no scanner named, the application's default is read by the name the Pipeline Core knows it by.
  $chosenScanner = (is_string($requestedScanner) && trim($requestedScanner) !== '') ? strtolower(trim($requestedScanner)) : strtolower(trim((string)applicationSetting('DefaultScanner', '')));
  if ($chosenScanner === '') {
    errorEntry('A virus scan was requested & no scanner was named or configured!', 34007, FALSE);
    $ScanFindings[] = 'No scanner was named & no default is configured.'; }
  else {
    $chosenFolder = scannerPipelineFolder($chosenScanner);
    if ($chosenFolder === '') {
      errorEntry('The '.$chosenScanner.' scanner was requested & no pipeline provides it!', 34008, FALSE);
      $ScanFindings[] = 'The '.$chosenScanner.' scanner is not installed.'; }
    else {
      list ($pipelineIsReady, $entryPointName) = loadPipelineCore($chosenFolder);
      if (!$pipelineIsReady) $ScanFindings[] = 'The '.$chosenScanner.' scanner could not be loaded.';
      else {
        if ($Verbose) logEntry('Dispatching a virus scan to the '.$chosenFolder.' scanner.');
        list ($ScanCompleted, $ThreatWasFound, $ScanFindings, $ScanVerdicts) = array_pad((array)$entryPointName($pathsToScan), 4, array());
        renewOperationBudget((int)$DefaultExpectedRuntime);
        $ScannerUsed = $chosenScanner;
        if (!is_array($ScanFindings)) $ScanFindings = array();
        $ScanVerdicts = cleanScanVerdicts($ScanVerdicts); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $chosenFolder, $chosenScanner, $entryPointName, $pipelineIsReady, $pathsToScan, $requestedScanner);
  return array($ScanCompleted, $ThreatWasFound, $ScanFindings, $ScannerUsed, $ScanVerdicts); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder of the scanner pipeline that provides a scanner.
// / Accepts the scanner's name, as runVirusScan() is handed it, such as clamav or scancore.
// / Returns the folder of the first installed scanner pipeline of that family, or an empty string where none provides it.
function scannerPipelineFolder($scannerName) {
  // / Set variables.
  global $Pipelines, $EnableMemoryProtection;
  $ScannerFolder = '';
  $folderName = '';
  $pipelineRecord = array();
  if (is_array($Pipelines)) foreach ($Pipelines as $folderName => $pipelineRecord) {
    if (!is_array($pipelineRecord) or (string)($pipelineRecord['Kind'] ?? '') !== 'scanner') continue;
    if (strtolower((string)($pipelineRecord['Family'] ?? '')) !== strtolower(trim((string)$scannerName))) continue;
    $ScannerFolder = (string)$folderName;
    break; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderName, $pipelineRecord, $scannerName);
  return $ScannerFolder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a scanner is installed, with the tools it cannot run without.
// / Accepts the scanner's name, such as clamav or scancore. Returns TRUE where its pipeline is installed & may be offered, as pipelineMayBeOffered() says.
// / The Scan pipeline asks it, so all is every scanner this server has, & a scanner that is not installed is left out rather than reported as a scan that did not run.
function scannerIsInstalled($scannerName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ScannerIsInstalled = $recordWasRead = FALSE;
  $scannerFolder = '';
  $unmetRequirements = $lackingApprovals = array();
  $scannerFolder = scannerPipelineFolder($scannerName);
  // / A scanner is offered as any pipeline is, from v5.1.0, so one whose record does not approve what it runs is left out where approvals are required.
  if ($scannerFolder !== '') list ($ScannerIsInstalled, $unmetRequirements, $lackingApprovals, $recordWasRead) = pipelineMayBeOffered($scannerFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scannerFolder, $unmetRequirements, $lackingApprovals, $recordWasRead, $scannerName);
  return $ScannerIsInstalled; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to dispatch an operation to the installed pipeline of the family named.
// / Accepts the family, the selected files, the requested filename, the requested extension
// / & the method, in that order. Returns an operation boolean, an errors boolean & what the
// / operation produced, in that order.
// / What an operation produced is its own shape. OCR returns the filenames it wrote, & Identify returns its records & the name of any report.
// / It is returned rather than printed, because neither a pipeline nor this function prints. See contract 6.
// / This is not runConversion().
// / An operation takes a selection of files, chooses a route per file & reports one verdict for the batch, which six values cannot hold.
// / Fallback across implementations is not attempted, because a half completed batch has already written files & spent budget.
// / The first installed pipeline of the family is the one that runs, & the family is the caller's to name.
// / A family is any name a pipeline declares, so the messages name it after the word the, which reads for every name, Archive & Scan included.
function runOperationPipeline($operationFamily, $selectedFiles, $userFilename, $userExtension, $operationMethod) {
  // / Set variables.
  global $Pipelines, $Verbose, $EnableMemoryProtection;
  $OperationSuccessful = $OperationErrors = FALSE;
  $OperationOutput = array();
  $pipelineIsReady = FALSE;
  $entryPointName = $chosenFolder = '';
  countJobOutcome('Begun', 1);
  if (is_array($Pipelines)) {
    foreach ($Pipelines as $folderName => $pipelineRecord) {
      if ((string)$pipelineRecord['Family'] !== (string)$operationFamily) continue;
      if ($pipelineRecord['Kind'] !== 'operation') continue;
      $chosenFolder = $folderName;
      break; } }
  if ($chosenFolder === '') {
    $OperationErrors = TRUE;
    errorEntry('The '.$operationFamily.' operation was requested but no pipeline provides it!', 34006, FALSE); }
  else {
    list ($pipelineIsReady, $entryPointName) = loadPipelineCore($chosenFolder);
    if (!$pipelineIsReady) $OperationErrors = TRUE;
    else {
      if ($Verbose) logEntry('Dispatching the '.$operationFamily.' operation to the '.$chosenFolder.' pipeline.');
      // / The listener is told what this job runs now, from v5.1.8, & nothing waits for it to hear.
      nameRunningJob($chosenFolder);
      list ($OperationSuccessful, $OperationErrors, $OperationOutput) = $entryPointName($selectedFiles, $userFilename, $userExtension, $operationMethod); } }
  countJobOutcome('Begun', -1);
  countJobOutcome($OperationSuccessful ? 'Done' : 'Failed', 1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $selectedFiles is not purged, because the caller still holds the selection.
  // / $OperationOutput is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $operationFamily, $folderName, $pipelineRecord, $selectedFiles, $pipelineIsReady, $entryPointName, $chosenFolder, $userFilename, $userExtension, $operationMethod);
  return array($OperationSuccessful, $OperationErrors, $OperationOutput); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open the window that every attempt at one conversion shares, from v5.1.8.
// / Accepts how many of the pipelines that claim the conversion count, as runConversion() says. Returns whether a window was opened.
// / Where two or more pipelines convert a pair, every attempt at it together takes no more than --Maximum Fallback Runtime-- times the
// / time limit of the type of the first command run in it, from when that command starts. Until v5.1.8 each command had a limit & the conversion had none, so every
// / pipeline tried after another added its whole limit to the wait.
// / A conversion only one pipeline converts opens none, & each of its commands keeps its type's limit, as before. A pipeline that claims
// / the pair without converting it, as every pipeline does where config.php's lists decide, or whose tools are missing, refuses the file
// / before it runs anything, so it is not counted.
// / --Maximum Fallback Runtime-- of 0 opens none. One that cannot be read is warned of, & 2 is used.
function openConversionWindow($candidateCount) {
  // / Set variables.
  global $MaximumFallbackRuntime, $ConversionWindow, $Verbose, $EnableMemoryProtection;
  $WindowIsOpen = FALSE;
  $windowMultiple = 0;
  $defaultMultiple = 2;
  $ConversionWindow = array();
  if ((int)$candidateCount > 1) {
    if (isset($MaximumFallbackRuntime) && ((is_int($MaximumFallbackRuntime) && $MaximumFallbackRuntime >= 0) or (is_string($MaximumFallbackRuntime) && ctype_digit(trim($MaximumFallbackRuntime))))) $windowMultiple = (int)trim((string)$MaximumFallbackRuntime);
    else {
      $windowMultiple = $defaultMultiple;
      warningEntry('--Maximum Fallback Runtime-- is missing or is not a whole number, so '.$defaultMultiple.' is used.'); }
    // / A multiple too large to mean anything is held at 1000, so the window's length is always a whole number of seconds.
    if ($windowMultiple > 1000) $windowMultiple = 1000;
    if ($windowMultiple > 0) {
      $ConversionWindow = array('Opened' => microtime(TRUE), 'Multiple' => $windowMultiple, 'Seconds' => 0, 'Candidates' => (int)$candidateCount, 'Turn' => 0, 'TurnOpened' => 0.0);
      $WindowIsOpen = TRUE; }
    if ($Verbose) logEntry('Fallback Window: '.(int)$candidateCount.' pipelines can convert this pair here, '.($WindowIsOpen ? 'so every attempt at it shares '.$windowMultiple.' times its type\'s time limit.' : 'and --Maximum Fallback Runtime-- is 0, so each command keeps its own limit.')); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $WindowIsOpen is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $windowMultiple, $defaultMultiple, $candidateCount);
  return $WindowIsOpen; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to begin one pipeline's turn in the window that every attempt at a conversion shares, from v5.1.8.
// / Accepts whether the pipeline takes a turn. Returns whether any of the window's time is left, & the seconds left, in that order.
// / A pipeline that counts takes its turn whether or not it is ready, so one that cannot run leaves its share to the ones after it.
// / One that does not count, as runConversion() says, takes no turn, because it refuses the file before it runs anything, & is only told
// / whether any time is left.
// / A window whose length is not known yet, because no command has run in it, has all of its time left, & so does no window at all.
// / Less than half a second is no time, because a command is given its time to the nearest second, as windowRuntime() says.
function beginWindowTurn($pipelineTakesTurn) {
  // / Set variables.
  global $ConversionWindow, $EnableMemoryProtection;
  $TimeIsLeft = TRUE;
  $SecondsLeft = 0;
  $windowEnds = $timeNow = 0.0;
  if (is_array($ConversionWindow) && isset($ConversionWindow['Opened'])) {
    $timeNow = microtime(TRUE);
    if ($pipelineTakesTurn) {
      $ConversionWindow['Turn'] = (int)$ConversionWindow['Turn'] + 1;
      $ConversionWindow['TurnOpened'] = $timeNow; }
    if ((int)$ConversionWindow['Seconds'] > 0) {
      $windowEnds = (float)$ConversionWindow['Opened'] + (int)$ConversionWindow['Seconds'];
      $SecondsLeft = (int)floor($windowEnds - $timeNow);
      $TimeIsLeft = (($windowEnds - $timeNow) >= 0.5); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TimeIsLeft & $SecondsLeft are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $windowEnds, $timeNow, $pipelineTakesTurn);
  return array($TimeIsLeft, $SecondsLeft); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give one command no more of the window than its pipeline's turn has left, from v5.1.8.
// / Accepts whether the command's type is limited & its type's limit in seconds, in that order, as resolveConversionRuntime() found them.
// / Returns whether the command is limited & the seconds it is given, in that order.
// / The first command run in a window sets its length, --Maximum Fallback Runtime-- times its type's limit, & the window is timed from it.
// / A turn is an even share of what is left of the window when it begins, shared with each pipeline after it, so the last pipeline always
// / has a fair try.
// / Each command is given the smaller of its type's limit & what its turn has left, to the nearest second, & never less than one, because
// / timeout reads 0 as no limit at all. A type with no limit has no window either, so a command of one runs as it did before.
function windowRuntime($runtimeIsLimited, $runtimeSeconds) {
  // / Set variables.
  global $ConversionWindow, $Verbose, $EnableMemoryProtection;
  $RuntimeIsLimited = (bool)$runtimeIsLimited;
  $RuntimeSeconds = (int)$runtimeSeconds;
  $windowEnds = $turnEnds = 0.0;
  $turnsLeft = $secondsLeft = 0;
  if ($RuntimeIsLimited && $RuntimeSeconds > 0 && is_array($ConversionWindow) && isset($ConversionWindow['Opened']) && (int)$ConversionWindow['Turn'] > 0) {
    // / The window is timed from its first command, so what was done before anything ran, such as a gate's judging, costs no command its time.
    if ((int)$ConversionWindow['Seconds'] === 0) {
      $ConversionWindow['Seconds'] = (int)$ConversionWindow['Multiple'] * $RuntimeSeconds;
      $ConversionWindow['Opened'] = $ConversionWindow['TurnOpened'] = microtime(TRUE); }
    $windowEnds = (float)$ConversionWindow['Opened'] + (int)$ConversionWindow['Seconds'];
    $turnsLeft = max(1, (int)$ConversionWindow['Candidates'] - (int)$ConversionWindow['Turn'] + 1);
    $turnEnds = (float)$ConversionWindow['TurnOpened'] + (($windowEnds - (float)$ConversionWindow['TurnOpened']) / $turnsLeft);
    $secondsLeft = max(1, (int)round($turnEnds - microtime(TRUE)));
    if ($secondsLeft < $RuntimeSeconds) {
      $RuntimeSeconds = $secondsLeft;
      if ($Verbose) logEntry('Fallback Window: this pipeline\'s turn leaves the command '.$RuntimeSeconds.' seconds.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RuntimeIsLimited & $RuntimeSeconds are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $windowEnds, $turnEnds, $turnsLeft, $secondsLeft, $runtimeIsLimited, $runtimeSeconds);
  return array($RuntimeIsLimited, $RuntimeSeconds); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the names of the buffers a gltf keeps beside it, from v5.1.8.
// / Accepts the gltf's path. Returns the names, each one a plain file name, which is a file in the gltf's own folder.
// / A buffer held inside the gltf, as a data uri does, or anywhere but beside it, has no name here, & neither has one in a gltf that is
// / not a plain file of 16 MiB or less, or is not JSON. A gltf that large holds its buffers, so it names none beside it.
function gltfBufferNames($gltfPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BufferNames = array();
  $gltfStatus = array();
  $gltfText = FALSE;
  $gltfData = $bufferEntry = NULL;
  $bufferName = '';
  clearstatcache(TRUE, (string)$gltfPath);
  $gltfStatus = @lstat((string)$gltfPath);
  if (is_array($gltfStatus) && ((int)$gltfStatus['mode'] & 0170000) === 0100000 && (int)$gltfStatus['size'] <= 16777216) $gltfText = @file_get_contents((string)$gltfPath);
  if (is_string($gltfText) && $gltfText !== '') $gltfData = json_decode($gltfText, TRUE);
  if (is_array($gltfData) && isset($gltfData['buffers']) && is_array($gltfData['buffers'])) foreach ($gltfData['buffers'] as $bufferEntry) {
    if (!is_array($bufferEntry) or !isset($bufferEntry['uri']) or !is_string($bufferEntry['uri'])) continue;
    redeclare($bufferName, rawurldecode($bufferEntry['uri']));
    if ($bufferName !== '' && strlen($bufferName) <= 255 && preg_match('/^[^.\/\\\\:\x00-\x1F\x7F][^\/\\\\:\x00-\x1F\x7F]*$/D', $bufferName) === 1 && !in_array($bufferName, $BufferNames, TRUE)) $BufferNames[] = $bufferName; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $BufferNames is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $gltfStatus, $gltfText, $gltfData, $bufferEntry, $bufferName, $gltfPath);
  return $BufferNames; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the files an output keeps beside it, from HRConvert2 v4.5.1.
// / Accepts the output's path. Returns the names, each one a file in the output's own folder, as the output has it.
// / A gltf keeps its buffers so. gltfBufferNames() reads none in a gltf that is too large for it, so what is beside such a one & ends in bin is taken to
// / be its buffer. A shape Dia writes keeps its icon so, a png it names. An output of any other format goes alone.
function outputCompanionNames($finishedPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CompanionNames = array();
  $outputFormat = $shapeText = $besideName = '';
  $besideNames = array();
  $outputFormat = strtolower((string)pathinfo((string)$finishedPath, PATHINFO_EXTENSION));
  if ($outputFormat === 'gltf' or $outputFormat === 'shape') $besideNames = (array)@scandir(dirname((string)$finishedPath));
  if ($outputFormat === 'gltf') {
    $CompanionNames = gltfBufferNames($finishedPath);
    if (count($CompanionNames) === 0) foreach ($besideNames as $besideName) if (is_string($besideName) && strtolower(pathinfo($besideName, PATHINFO_EXTENSION)) === 'bin') $CompanionNames[] = $besideName; }
  if ($outputFormat === 'shape') {
    // / A shape opens with its name & its icon's, so no more of it is read than holds them.
    $shapeText = (string)@file_get_contents((string)$finishedPath, FALSE, NULL, 0, 65536);
    foreach ($besideNames as $besideName) if (is_string($besideName) && strtolower(pathinfo($besideName, PATHINFO_EXTENSION)) === 'png' && strpos($shapeText, '<icon>'.htmlspecialchars($besideName, ENT_NOQUOTES).'</icon>') !== FALSE) $CompanionNames[] = $besideName; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CompanionNames is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $outputFormat, $shapeText, $besideName, $besideNames, $finishedPath);
  return $CompanionNames; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to place what a conversion made in the session, from HRConvert2 v4.5.1.
// / Accepts the path of the finished file & the name it is to have, in that order. Returns whether it was placed & the name it was placed under, in that
// / order. The name is the one asked for, or the next free one, as placeSessionFile() decides, which places it.
// / What it keeps beside it, as outputCompanionNames() says, is placed first, under the name the output has for it. Where that name cannot be had the output
// / is not placed, because it would name a file that is not its own, & nothing that goes with one that was not placed stays in the session.
// / Nothing else a converter left beside its output is placed, so a user never sees it. The folder it is in takes it away.
function placeConvertedFile($finishedPath, $outputName) {
  // / Set variables.
  global $ConvertDir, $DirSep, $EnableMemoryProtection;
  $FileWasPlaced = FALSE;
  $PlacedName = '';
  $companionNames = $placedCompanions = array();
  $companionName = $companionPath = $placedCompanion = '';
  $everyCompanionWasPlaced = TRUE;
  $companionWasPlaced = $nameWasRefused = FALSE;
  $companionNames = outputCompanionNames($finishedPath);
  foreach ($companionNames as $companionName) {
    redeclare($companionPath, dirname((string)$finishedPath).$DirSep.$companionName);
    // / A buffer the gltf names & its converter never wrote is the converter's own fault, & is no reason to keep the gltf from the user.
    if (!$everyCompanionWasPlaced or !is_file($companionPath)) continue;
    // / What the one before it left is shredded first, as redeclare() would, because a list() cannot pass through redeclare().
    purgeSensitiveMemory($EnableMemoryProtection, $companionWasPlaced, $placedCompanion, $nameWasRefused);
    list ($companionWasPlaced, $placedCompanion, $nameWasRefused) = placeSessionFile($companionPath, $companionName, TRUE);
    if ($companionWasPlaced) $placedCompanions[] = $placedCompanion;
    else $everyCompanionWasPlaced = FALSE; }
  if ($everyCompanionWasPlaced) list ($FileWasPlaced, $PlacedName, $nameWasRefused) = placeSessionFile($finishedPath, $outputName);
  if (!$FileWasPlaced) foreach ($placedCompanions as $placedCompanion) @unlink($ConvertDir.$placedCompanion);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $companionNames, $placedCompanions, $companionName, $companionPath, $placedCompanion, $everyCompanionWasPlaced, $companionWasPlaced, $nameWasRefused, $finishedPath, $outputName);
  return array($FileWasPlaced, $PlacedName); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to dispatch one conversion to the best implementation that will take it.
// / Accepts the family, the input path, the output path, the target extension & the four
// / optional request fields, in that order.
// / Returns the six value pipeline contract. Success, errors, path, extension, filename & PID.
// /
// / Every argument is passed to every pipeline & PHP discards what the pipeline did not
// / DECLARE. An entry point taking three parameters is called with seven & ignores four.
// / This is what lets a pipeline author add a converter without touching the core or
// / config.php. $PipelineRequestFields documents what a pipeline reads & is the basis of
// / its own sanity check. It is not a dispatch mechanism.
// /
// / A subsystem that can fall back must fall back before it errors.
// / Candidates are tried in priority order. A failure warns & moves to the next one. Error
// / 34003 fires only once the LAST candidate has also failed.
// /
// / Each candidate is handed the name & the extension that were asked for, from v5.1.8. Until then a candidate was handed
// / what the one before it returned.
// /
// / Each candidate is handed that name in a folder makeToolFolder() makes for it, from HRConvert2 v4.5.1, never in the session. Its
// / tool can change no file of the user's from there, & what it is making is nowhere a user is shown. What it leaves is
// / judged there, placeConvertedFile() gives it its name in the session, & the folder goes, with whatever else is in it.
// / So nothing a failed attempt wrote is ever beside the user's files, & none is ever taken for the next one's result. A
// / file the pipeline leaves anywhere else is not a result. Until then a candidate was handed the path in the session itself.
// /
// / A pipeline that hands back a process that is still writing leaves its folder to finishDetachedWorkers(), which places what
// / it made once it has ended. The name it is to have is held for it until then, as holdSessionName() says.
// /
// / Each candidate has its input judged by the gate program it names for the format, before it
// / opens the file, from v5.1.0. A refusal ends the conversion, because the file is
// / what was wrong & the next candidate would be handed the same file. A gate that could not judge
// / the file costs that candidate the conversion as a missing tool does, so it is a warning while
// / another candidate is behind it, & error 34011 once none is. A copy the gate rewrote is what the
// / candidate reads, & its folder goes once the candidate returns. Whoever made a file can make one
// / candidate fail on it, & so choose the next, so every candidate is gated & sandboxed alike.
// /
// / A candidate counts, from v5.1.8, where its declaration says it reads the input, writes the output & does
// / not exclude the two together, & where pipelineMayBeOffered() says the tools it cannot run without are
// / installed & its approvals let it run. Where config.php's lists decide, every pipeline of the family claims
// / every pair it does not exclude, so a candidate may claim a pair it does not convert, & refuse the file
// / itself. One whose tools are missing is still tried, as before, & fails itself. Neither counts.
// /
// / Where two or more candidates count, every attempt shares one window of time, from v5.1.8, as
// / openConversionWindow() explains. Once none of it is left, no further candidate is tried.
// /
// / A candidate that answers after one that counts failed is recorded in $ConversionFallback, with the word
// / its declaration gives for what its result may lack, from v5.1.8, so the user can be told. So a
// / conversion only one installed pipeline can run is as quiet as it was before.
// / $ConversionFallback is emptied as each conversion begins.
function runConversion($conversionFamily, $pathname, $newPathname, $extension, $height, $width, $rotate, $bitrate) {
  // / Set variables.
  global $Pipelines, $ConversionWindow, $ConversionFallback, $DetachedWorkers, $DirSep, $Verbose, $EnableMemoryProtection;
  $ConversionSuccess = $ConversionErrors = FALSE;
  $NewPathname = $newPathname;
  $Extension = $extension;
  $OutputFilename = basename($newPathname);
  $WorkerPID = 0;
  $candidatesAreResolved = $pipelineIsReady = $outputIsUsable = $windowIsOpen = $timeIsLeft = $folderWasMade = $outputWasPlaced = $earlierAttemptFailed = $candidateCounts = FALSE;
  $candidateFolders = $countingFolders = array();
  $entryPointName = $inputExtension = $outputNotice = $gateOutcome = $gatedPath = $gateFolder = $pairName = $attemptFolder = $placedName = '';
  $attemptCount = $secondsLeft = 0;
  $candidateFolder = '';
  $ConversionFallback = array();
  countJobOutcome('Begun', 1);
  $inputExtension = getExtension($pathname);
  $pairName = strtolower(trim((string)$inputExtension)).'>'.strtolower(trim((string)$extension));
  list ($candidatesAreResolved, $candidateFolders) = resolvePipelineCandidates($conversionFamily, $inputExtension, $extension);
  // / The core calls familyHasPipeline() before it dispatches, so this branch is defensive
  // / rather than expected. Reaching it means something called this function directly
  // / without asking first, which is worth a warning naming the pair that was refused.
  if (!$candidatesAreResolved) warningEntry('The '.$conversionFamily.' pipeline dispatcher was called for '.$inputExtension.' to '.$extension.', which no installed pipeline claims.');
  else {
    foreach ($candidateFolders as $candidateFolder) if (isset($Pipelines[$candidateFolder]) && readDeclaredPair($pairName, $Pipelines[$candidateFolder])[2] && pipelineMayBeOffered($candidateFolder)[0]) $countingFolders[] = $candidateFolder;
    $windowIsOpen = openConversionWindow(count($countingFolders));
    foreach ($candidateFolders as $candidateFolder) {
      $attemptCount++;
      $candidateCounts = in_array($candidateFolder, $countingFolders, TRUE);
      // / A candidate's turn begins before it is loaded, so one that is not ready leaves its share of the window to the next.
      list ($timeIsLeft, $secondsLeft) = beginWindowTurn($candidateCounts);
      if (!$timeIsLeft) {
        $ConversionErrors = TRUE;
        warningEntry('The time every attempt at the '.$conversionFamily.' conversion of '.$inputExtension.' to '.$extension.' shares ran out, so the '.$candidateFolder.' pipeline & any after it were not tried. --Maximum Fallback Runtime-- sets how long the attempts at one conversion may take together.');
        break; }
      list ($pipelineIsReady, $entryPointName) = loadPipelineCore($candidateFolder);
      // / A candidate that is not ready has said why, as loadPipelineCore() always does, so from v5.1.0 it is a reason given,
      // / never the silence 34003 reports. A pipeline its approvals do not let run is one.
      if (!$pipelineIsReady) {
        $ConversionErrors = TRUE;
        continue; }
      // / The listener is told what this job runs now, from v5.1.8, & nothing waits for it to hear.
      nameRunningJob($candidateFolder);
      // / The gate judges the input before this candidate opens it. The gate has warned of a refusal & of why it could not judge.
      list ($gateOutcome, $gatedPath, $gateFolder) = judgeInputAtGate($candidateFolder, $pathname, $inputExtension);
      if ($gateOutcome === 'refuse') {
        $ConversionErrors = TRUE;
        break; }
      if ($gateOutcome !== 'open' && $gateOutcome !== 'pass' && $gateOutcome !== 'rewrite') {
        $ConversionErrors = TRUE;
        if ($candidateCounts) $earlierAttemptFailed = TRUE;
        if (count($candidateFolders) > $attemptCount) warningEntry('The gate could not judge '.basename((string)$pathname).' for the '.$candidateFolder.' pipeline, so the next pipeline that claims the conversion is tried.');
        else errorEntry('The '.$conversionFamily.' conversion of '.$inputExtension.' to '.$extension.' was not run, because no pipeline that claims it could have '.basename((string)$pathname).' judged by its gate!', 34011, FALSE);
        continue; }
      // / The folder this attempt writes in. The next candidate's would be on the same disk, so none is tried where it could not be made.
      list ($folderWasMade, $attemptFolder) = makeToolFolder('', 'convert');
      if (!$folderWasMade) {
        $ConversionErrors = TRUE;
        if ($gateFolder !== '') removeGateFolder($gateFolder);
        errorEntry('No folder could be made for the '.$candidateFolder.' pipeline to write in, so '.basename((string)$pathname).' was not converted!', 34013, FALSE);
        break; }
      if ($Verbose) logEntry('Dispatching a '.$conversionFamily.' conversion to the '.$candidateFolder.' pipeline.');
      list ($ConversionSuccess, $ConversionErrors, $NewPathname, $Extension, $OutputFilename, $WorkerPID) = $entryPointName($gatedPath, $attemptFolder.$DirSep.basename((string)$newPathname), $extension, $height, $width, $rotate, $bitrate);
      // / A copy the gate rewrote is the candidate's to read only while it runs. A stream supervised after this returns reads the staged
      // / input, because a stream's pipeline names no gate program.
      if ($gateFolder !== '') removeGateFolder($gateFolder);
      // / A pipeline that says it succeeded is held to what it left. A stream is still being written
      // / by the process it reports, so it is judged by that process instead. What it left is a
      // / warning while another implementation is behind it, & error 34010 once none is.
      if ($ConversionSuccess && (int)$WorkerPID === 0) {
        list ($outputIsUsable, $outputNotice) = pipelineOutputIsUsable($NewPathname);
        if ($outputIsUsable && dirname((string)$NewPathname) !== $attemptFolder) {
          $outputIsUsable = FALSE;
          $outputNotice = 'It was left outside the folder the pipeline was handed.'; }
        if (!$outputIsUsable) {
          $ConversionSuccess = FALSE;
          $ConversionErrors = TRUE;
          if (count($candidateFolders) > $attemptCount) warningEntry('The '.$candidateFolder.' pipeline\'s result was refused, so the next pipeline that claims the conversion is tried. '.$outputNotice);
          else errorEntry('The '.$candidateFolder.' pipeline\'s result was refused, & no other pipeline claims the conversion. '.$outputNotice, 34010, FALSE); } }
      // / A result is whole, so it is given its name in the session. What keeps one candidate's from having one would keep the next one's, so none is tried.
      if ($ConversionSuccess && (int)$WorkerPID === 0) {
        list ($outputWasPlaced, $placedName) = placeConvertedFile($NewPathname, basename((string)$NewPathname));
        if (!$outputWasPlaced) {
          $ConversionSuccess = FALSE;
          $ConversionErrors = TRUE;
          removeToolFolder($attemptFolder);
          errorEntry('What the '.$candidateFolder.' pipeline made could not be placed in the session, so '.basename((string)$pathname).' was not converted!', 34014, FALSE);
          break; }
        $OutputFilename = $placedName;
        $NewPathname = dirname((string)$newPathname).$DirSep.$placedName; }
      // / What a process is still writing is placed once it has ended, & its folder lasts until then.
      else if ($ConversionSuccess) {
        $OutputFilename = basename((string)$NewPathname);
        $DetachedWorkers[(int)$WorkerPID] = array('Folder' => $attemptFolder, 'Path' => $NewPathname, 'Name' => $OutputFilename, 'Hold' => holdSessionName($OutputFilename), 'Began' => time());
        $NewPathname = dirname((string)$newPathname).$DirSep.$OutputFilename; }
      if (!$ConversionSuccess or (int)$WorkerPID === 0) removeToolFolder($attemptFolder);
      if ($ConversionSuccess) {
        if ($earlierAttemptFailed) {
          $ConversionFallback = array('Pipeline' => (string)$candidateFolder, 'Pair' => $pairName, 'Lacks' => ((isset($Pipelines[$candidateFolder]['MayLack'][$pairName]) && is_string($Pipelines[$candidateFolder]['MayLack'][$pairName])) ? $Pipelines[$candidateFolder]['MayLack'][$pairName] : ''));
          if ($Verbose) logEntry('The '.$candidateFolder.' pipeline converted '.basename((string)$pathname).' after an earlier pipeline failed.'); }
        break; }
      if ($candidateCounts) $earlierAttemptFailed = TRUE;
      // / A failure that has another candidate behind it is a warning, never an error.
      // / The candidate already logged why it failed under its own name.
      if (count($candidateFolders) > $attemptCount) warningEntry('The '.$candidateFolder.' pipeline could not complete a '.$inputExtension.' to '.$extension.' conversion. Falling back to the next implementation.'); }
    // / The window belongs to this conversion alone, so it is closed once the attempts are over.
    $ConversionWindow = array();
    // / Every implementation has now been tried & none of them produced anything.
    // / A pipeline that reported a reason has already been heard, & a duplicate would misreport the origin.
    // / A refused stream is HRConvert2 working correctly, & the Stream pipeline has already said so under its own number.
    // / So 34003 fires only when a pipeline failed & said nothing at all about why, which is a defect worth its own number.
    // / A refusal by the gate has been warned of, & a gate that could not judge has been heard, so neither reaches 34003.
    if (!$ConversionSuccess) {
      if ($ConversionErrors) {
        if ($Verbose) logEntry('The '.$conversionFamily.' conversion of '.$inputExtension.' to '.$extension.' did not complete. The reason is logged above under the pipeline or the gate that reported it.'); }
      else {
        $ConversionErrors = TRUE;
        if (count($candidateFolders) > 1) errorEntry('All '.count($candidateFolders).' installed '.$conversionFamily.' pipelines failed to convert '.$inputExtension.' to '.$extension.' & none reported a reason!', 34003, FALSE);
        else errorEntry('The '.$conversionFamily.' pipeline failed to convert '.$inputExtension.' to '.$extension.' & reported no reason!', 34003, FALSE); } } }
  // / The conversion is judged, so it is counted, from v5.1.8. One the gate refused was counted as the gate refused it.
  countJobOutcome('Begun', -1);
  if ($ConversionSuccess) countJobOutcome('Done', 1);
  else if ($gateOutcome !== 'refuse') countJobOutcome('Failed', 1);
  if ($ConversionSuccess && $ConversionFallback !== array()) countJobOutcome('FellBack', 1);
  // / A conversion that failed has no result, so the caller is handed back the path it gave rather than one in a folder that is gone.
  if (!$ConversionSuccess) {
    $NewPathname = $newPathname;
    $OutputFilename = basename((string)$newPathname); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / The six contract values are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $candidateFolder, $candidatesAreResolved, $candidateFolders, $pipelineIsReady, $outputIsUsable, $outputNotice, $entryPointName, $inputExtension, $attemptCount, $gateOutcome, $gatedPath, $gateFolder, $windowIsOpen, $timeIsLeft, $secondsLeft, $folderWasMade, $attemptFolder, $outputWasPlaced, $placedName, $earlierAttemptFailed, $candidateCounts, $countingFolders, $pairName, $conversionFamily, $pathname, $newPathname, $extension, $height, $width, $rotate, $bitrate);
  return array($ConversionSuccess, $ConversionErrors, $NewPathname, $Extension, $OutputFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------
?>
