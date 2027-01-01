<?php
// / -----------------------------------------------------------------------------------
// / Copyright information ...
// / HRConvert2, Copyright on 9/22/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application information ...
// / This application is designed to provide a web-interface for converting file formats
// / on a server for users of any web browser without authentication.
// /
// / Fileinformation ...
// / v5.1.8ur.
// / HRConvert2 Setup Core.
// / A detachable installation & configuration component. convertCore.php runs without it.
// / This file defines functions only. convertCore.php dispatches into them.
// / Everything that installs, configures, updates or repairs an installation belongs here.
// /
// / Hardware requirements ...
// / See the application's README, where its requirements are kept & checked.
// /
// / Dependency requirements ...
// / The authoritative list of dependencies is Resources/Engine/depends.php & Resources/Contract/depends.php, the Engine's half & the application's, & nothing else.
// / Run  php convertCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Refuse direct execution. This file is a component & has no standalone context.
// / This halt cannot use quickDie. Reaching this line means convertCore.php was never
// / loaded, so quickDie is not defined & calling it would replace a clear refusal with an
// / undefined function error.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! Engine-35000, A core component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The component version. convertCore.php reads this without executing the file.
$SetupCoreVersion = 'v5.1.8';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to sort the settings of a configuration file into its sections, from v5.1.8.
// / Accepts the file's contents. Returns a success boolean & an array of sections, in that order.
// / parseConfigFile() hands it a file as it is read, & applyConfigChanges() hands it the text it is changing, so both are read one way.
// /
// / Every setting is found by readConfigSettings(), which reads as PHP does. So a value ends where PHP ends it, whatever stands behind it.
// / A setting's record holds its value, the comment block above it, the first & the last line it is on, counted from 0, the offsets
// / it begins & ends at, the offset the comment behind its value ends at, & every line that assigns it, counted from 1.
// / PHP takes the last assignment of a setting, so a setting assigned twice is recorded once, as its last one.
// / A line any part of a setting is on is that setting's, & is never read as a header or as a comment block.
// /
// / A section header is three dashes either side of the name.
// /   // / ---General Information---
// / A variable label is TWO dashes, indented by two spaces.
// /   // /  --Application Name--
// / Those two are unambiguous & are the only forms this relies on.
// /
// / A third form, two dashes indented by one space, is ambiguous & is resolved against the model.
// / An older config.php uses it both for the Supported File Format Information header & for two mistyped labels.
// / A name the model recognizes is a section, & anything else is a label, which folds a mistyped label into the section it belongs to.
// /
// / The file header is not a section, & its lines, such as COPYRIGHT INFORMATION ..., match neither form.
function readConfigSections($configContents) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SectionsWereRead = FALSE;
  $DetectedSections = array();
  $configSettings = $configSetting = $configLines = $headerMatch = $knownSections = $settingSections = $assignedLines = array();
  $currentSection = $currentComment = $lineText = $candidateName = $settingName = '';
  $lineIndex = $lineStart = $lineEnd = $settingIndex = $heldTo = 0;
  $lineIsHeld = FALSE;
  // / The model decides what an ambiguous marker means, so the two are never out of step.
  $knownSections = array_keys(collectConfigModel());
  list ($SectionsWereRead, $configSettings) = readConfigSettings($configContents);
  if ($SectionsWereRead) {
    $currentSection = 'Unsectioned';
    $DetectedSections[$currentSection] = array('Variables' => array(), 'FirstLine' => 0);
    $configLines = explode("\n", (string)$configContents);
    foreach ($configLines as $lineIndex => $lineText) {
      $lineEnd = $lineStart + strlen($lineText);
      // / A line that the setting before it runs on into is still that setting's.
      $lineIsHeld = ($heldTo > $lineStart);
      // / Every setting that begins on this line, because a line may hold more than one.
      while (isset($configSettings[$settingIndex]) && $configSettings[$settingIndex]['Begin'] < $lineEnd) {
        $configSetting = $configSettings[$settingIndex];
        $settingName = $configSetting['Name'];
        $assignedLines[$settingName][] = $lineIndex + 1;
        if (isset($settingSections[$settingName])) unset($DetectedSections[$settingSections[$settingName]]['Variables'][$settingName]);
        $settingSections[$settingName] = $currentSection;
        $DetectedSections[$currentSection]['Variables'][$settingName] = array(
          'Value' => $configSetting['Text'],
          'Comment' => $currentComment,
          'StartLine' => $lineIndex,
          'EndLine' => $lineIndex + substr_count((string)substr((string)$configContents, $configSetting['Begin'], $configSetting['End'] - $configSetting['Begin']), "\n"),
          'Begin' => $configSetting['Begin'],
          'End' => $configSetting['End'],
          'CommentEnd' => $configSetting['CommentEnd'],
          'AssignedLines' => $assignedLines[$settingName]);
        $currentComment = '';
        $heldTo = $configSetting['CommentEnd'];
        $lineIsHeld = TRUE;
        $settingIndex++; }
      if (!$lineIsHeld) {
        // / An unambiguous section header. Three dashes either side.
        // / A separator line is all dashes & would otherwise match, so a section name is
        // / required to begin with a letter & to carry no dashes of its own.
        if (preg_match('/^\/\/ \/ ---([A-Za-z][A-Za-z0-9 &]*)---\s*$/', $lineText, $headerMatch)) {
          $currentSection = trim($headerMatch[1]);
          if (!isset($DetectedSections[$currentSection])) $DetectedSections[$currentSection] = array('Variables' => array(), 'FirstLine' => $lineIndex + 1);
          $currentComment = ''; }
        // / The ambiguous form. A name the model knows is a section, anything else a label.
        else if (preg_match('/^\/\/ \/ --([A-Za-z][A-Za-z0-9 &]*)--\s*$/', $lineText, $headerMatch)) {
          $candidateName = trim($headerMatch[1]);
          if (in_array($candidateName, $knownSections, TRUE)) {
            $currentSection = $candidateName;
            if (!isset($DetectedSections[$currentSection])) $DetectedSections[$currentSection] = array('Variables' => array(), 'FirstLine' => $lineIndex + 1);
            $currentComment = ''; }
          else $currentComment = $candidateName; }
        // / A comment line belonging to whatever variable comes next.
        else if (preg_match('/^\/\/ \/(.*)$/', $lineText, $headerMatch)) {
          if (trim($headerMatch[1]) === '' or strpos($headerMatch[1], '-----') !== FALSE) $currentComment = '';
          else $currentComment = ($currentComment === '' ? trim($headerMatch[1]) : $currentComment.PHP_EOL.trim($headerMatch[1])); } }
      $lineStart = $lineEnd + 1; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $DetectedSections is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $configSettings, $configSetting, $configLines, $headerMatch, $knownSections, $settingSections, $assignedLines, $currentSection, $currentComment, $lineText, $candidateName, $settingName, $lineIndex, $lineStart, $lineEnd, $settingIndex, $heldTo, $lineIsHeld, $configContents);
  return array($SectionsWereRead, $DetectedSections); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a configuration file into sections, variables & comment blocks.
// / Accepts the absolute path of the file to read.
// / Returns a parse boolean & an array of sections, in that order, as readConfigSections() gives them.
// / A file that ends inside a value is not shaped the way this expects, & nothing is changed in one.
function parseConfigFile($configPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ParseSucceeded = FALSE;
  $DetectedSections = array();
  $configContents = '';
  if (!file_exists($configPath) or !is_readable($configPath)) warningEntry('The configuration file at '.$configPath.' could not be read.');
  else {
    $configContents = (string)@file_get_contents($configPath);
    if (trim($configContents) === '') warningEntry('The configuration file at '.$configPath.' is empty.');
    else if (!function_exists('token_get_all')) warningEntry('The configuration file at '.$configPath.' could not be read, because this PHP has no tokenizer.');
    else {
      list ($ParseSucceeded, $DetectedSections) = readConfigSections($configContents);
      if (!$ParseSucceeded) warningEntry('The configuration file at '.$configPath.' ends inside an unterminated assignment.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $configContents, $configPath);
  return array($ParseSucceeded, $DetectedSections); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say which settings a configuration file assigns more than once, from v5.1.8.
// / Accepts the detected sections. Returns a sentence for each such setting.
// / PHP takes the last assignment & nothing says so, so the line that counts is named. Every other one is a value nobody uses.
// / A repair before v5.1.8 could add a setting the file already had, below the administrator's own, so that one no longer counted.
function describeRepeatedSettings($detectedSections) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RepeatedSettings = array();
  $sectionRecord = $variableRecord = $assignedLines = array();
  $variableName = $timesText = '';
  $lastLine = 0;
  foreach ((array)$detectedSections as $sectionRecord) {
    foreach ($sectionRecord['Variables'] as $variableName => $variableRecord) {
      if (!isset($variableRecord['AssignedLines']) or count($variableRecord['AssignedLines']) < 2) continue;
      $assignedLines = array_values(array_unique($variableRecord['AssignedLines']));
      $timesText = (count($variableRecord['AssignedLines']) === 2) ? 'twice' : count($variableRecord['AssignedLines']).' times';
      $lastLine = (int)end($assignedLines);
      if (count($assignedLines) === 1) $RepeatedSettings[] = '$'.$variableName.' is set '.$timesText.' on line '.$lastLine.'. The last of them counts.';
      else $RepeatedSettings[] = '$'.$variableName.' is set '.$timesText.', on lines '.implode(', ', array_slice($assignedLines, 0, -1)).' & '.$lastLine.'. Line '.$lastLine.' counts.'; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RepeatedSettings is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $sectionRecord, $variableRecord, $assignedLines, $variableName, $timesText, $lastLine, $detectedSections);
  return $RepeatedSettings; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a parsed configuration file can be trusted.
// / Accepts the model & the detected sections, in that order.
// / Returns a trust boolean & an array of findings, in that order.
// / A section holding fewer than half, or more than one & a half times, the variables this utility expects is treated as a parse failure.
// / The tolerance is wide, so a release that adds a few settings does not stop the utility before the model is updated.
// / Nothing is written anywhere if any section fails, because a file that cannot be read correctly cannot be edited safely.
function validateConfigSections($configModel, $detectedSections) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SectionsAreTrusted = TRUE;
  $ValidationFindings = array();
  $sectionName = $variableName = '';
  $sectionModel = $sectionDetected = array();
  $expectedCount = $detectedCount = 0;
  $lowerBound = $upperBound = 0.0;
  foreach ($configModel as $sectionName => $sectionModel) {
    if (!isset($detectedSections[$sectionName])) {
      $ValidationFindings[] = array('Section' => $sectionName, 'Status' => 'MISSING', 'Detail' => 'This section is not present in the configuration file.');
      continue; }
    $expectedCount = count($sectionModel['Variables']);
    $detectedCount = count($detectedSections[$sectionName]['Variables']);
    // / A section this utility knows nothing about cannot be range checked.
    if ($expectedCount < 1) $ValidationFindings[] = array('Section' => $sectionName, 'Status' => 'UNMODELLED', 'Detail' => $detectedCount.' variable(s) present. This utility holds no model for them.');
    else {
      $lowerBound = $expectedCount * 0.5;
      $upperBound = $expectedCount * 1.5;
      if ($detectedCount < $lowerBound or $detectedCount > $upperBound) {
        $SectionsAreTrusted = FALSE;
        $ValidationFindings[] = array('Section' => $sectionName, 'Status' => 'FAILED', 'Detail' => 'Expected about '.$expectedCount.' variable(s) & found '.$detectedCount.'. Parsing is not trustworthy.'); }
      else $ValidationFindings[] = array('Section' => $sectionName, 'Status' => 'OK', 'Detail' => $detectedCount.' of about '.$expectedCount.' variable(s) present.'); } }
  // / Report a section in the file that this utility has never heard of.
  foreach ($detectedSections as $sectionName => $sectionDetected) {
    if ($sectionName !== 'Unsectioned' && !isset($configModel[$sectionName])) $ValidationFindings[] = array('Section' => $sectionName, 'Status' => 'UNACCOUNTED', 'Detail' => count($sectionDetected['Variables']).' variable(s) present. This section is newer than this utility.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sectionName, $variableName, $sectionModel, $sectionDetected, $expectedCount, $detectedCount, $lowerBound, $upperBound, $configModel, $detectedSections);
  return array($SectionsAreTrusted, $ValidationFindings); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check that dependent variables agree with one another.
// / Accepts the model & the detected sections, in that order.
// / Returns a coherence boolean & an array of findings, in that order.
// / A setting that is meaningless without another is reported when the other is off.
// / A bool is off when it is FALSE & an int is off at 0 or below, which is how the code reads each.
// / A bool that is itself FALSE is not reported, because a feature left off is not being ignored.
// / A setting whose model carries a Conflict is not ignored at all, so its finding is a contradiction & says what follows from it.
// / A setting whose model carries NamedWhenChanged is named only once its value differs from its default, so a feature with many
// / settings that most installations leave off names only what an administrator changed.
// / Each finding carries a Kind of conflict or inert, so the two can be printed apart.
// / This never blocks anything. It tells an administrator that a value they set is being
// / ignored, which is otherwise invisible & is the single most common configuration
// / mistake there is.
function validateConfigDependencies($configModel, $detectedSections) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfigIsCoherent = TRUE;
  $DependencyFindings = array();
  $sectionName = $variableName = $dependsOn = $dependsValue = $variableValue = $conflictText = '';
  $sectionModel = $variableModel = array();
  $flatValues = $modelTypes = array();
  $parentIsOff = FALSE;
  foreach ($detectedSections as $sectionName => $sectionModel) {
    foreach ($sectionModel['Variables'] as $variableName => $variableModel) $flatValues[$variableName] = $variableModel['Value']; }
  // / The setting depended on may sit in another section, so its type is looked up across the whole model.
  foreach ($configModel as $sectionName => $sectionModel) {
    foreach ($sectionModel['Variables'] as $variableName => $variableModel) $modelTypes[$variableName] = (string)$variableModel['Type']; }
  foreach ($configModel as $sectionName => $sectionModel) {
    foreach ($sectionModel['Variables'] as $variableName => $variableModel) {
      redeclare($dependsOn, (string)$variableModel['Depends']);
      if ($dependsOn === '' or !isset($flatValues[$variableName]) or !isset($flatValues[$dependsOn])) continue;
      // / Each value is read as the file writes it, so a finding names the parent's value exactly.
      redeclare($dependsValue, strtoupper(trim((string)$flatValues[$dependsOn], " '\"")));
      redeclare($variableValue, strtoupper(trim((string)$flatValues[$variableName], " '\"")));
      if (isset($modelTypes[$dependsOn]) && $modelTypes[$dependsOn] === 'int') redeclare($parentIsOff, (is_numeric($dependsValue) && (float)$dependsValue <= 0));
      else redeclare($parentIsOff, in_array($dependsValue, array('FALSE', '0', 'NULL', ''), TRUE));
      if (!$parentIsOff) continue;
      if ((string)$variableModel['Type'] === 'bool' && in_array($variableValue, array('FALSE', '0', 'NULL', ''), TRUE)) continue;
      if (!empty($variableModel['NamedWhenChanged']) && isset($variableModel['Default']) && $variableValue === strtoupper(trim((string)$variableModel['Default'], " '\""))) continue;
      $ConfigIsCoherent = FALSE;
      redeclare($conflictText, (isset($variableModel['Conflict']) ? trim((string)$variableModel['Conflict']) : ''));
      if ($conflictText !== '') $DependencyFindings[] = array('Variable' => $variableName, 'Depends' => $dependsOn, 'Kind' => 'conflict', 'Detail' => '$'.$variableName.' is '.((string)$variableModel['Type'] === 'bool' ? 'TRUE' : 'set').' & $'.$dependsOn.' is '.$dependsValue.', '.$conflictText);
      else $DependencyFindings[] = array('Variable' => $variableName, 'Depends' => $dependsOn, 'Kind' => 'inert', 'Detail' => '$'.$variableName.' has no effect, because $'.$dependsOn.' is '.$dependsValue.'.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sectionName, $variableName, $dependsOn, $dependsValue, $variableValue, $conflictText, $sectionModel, $variableModel, $flatValues, $modelTypes, $parentIsOff, $configModel, $detectedSections);
  return array($ConfigIsCoherent, $DependencyFindings); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find what the Engine's own state makes of a configuration, beyond what one setting says of another.
// / Accepts the detected sections. Returns the findings, each with a Kind of conflict or inert & a Detail worded as validateConfigDependencies() words its own.
// / Accounts that are on with the Email Core missing, or with a host that cannot send email, is a contradiction. Confirming an address &
// / recovering an account are impossible, & signing in with valid credentials still works.
// / Requiring confirmation where no email can be sent leaves every account a visitor registers unconfirmed until an administrator confirms it.
// / A quota where the listener is off, & accounts this application does not offer, have no effect.
// / An application that offers libraries keeps the quota for every write to one, listener or not, so its quota is never named, from v5.0.0.
// / The Email Core is judged by its file & its pin, & loaded only to ask whether the host can send, so --config needs no account of its own.
function findEngineConfigContradictions($detectedSections) {
  // / Set variables.
  global $RequiredEmailCoreVersion, $EngineEnableAuthentication, $EnableMemoryProtection;
  $EngineFindings = array();
  $foundSection = $emailVersion = $emailReason = '';
  $foundRecord = $settingValues = array();
  $settingName = '';
  $emailCoreIsInstalled = $emailCoreIsLoaded = $hostCanSend = FALSE;
  foreach (array('EnableAuthentication', 'AllowRegistration', 'RequireEmailConfirmation', 'UserStorageQuota', 'EnableResourceAwareness') as $settingName) {
    list ($foundSection, $foundRecord) = findConfigVariable($detectedSections, $settingName);
    $settingValues[$settingName] = strtoupper(trim((string)($foundRecord['Value'] ?? ''), " '\"")); }
  if ($settingValues['EnableAuthentication'] === 'TRUE') {
    $emailVersion = ltrim((string)readComponentVersion('Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'emailCore.php', 'EmailCoreVersion'), 'vV');
    $emailCoreIsInstalled = ($emailVersion !== '' && $emailVersion === ltrim((string)$RequiredEmailCoreVersion, 'vV'));
    if ($emailCoreIsInstalled && !function_exists('emailIsAvailable')) list ($emailCoreIsLoaded, $emailVersion) = verifyCoreComponent('Email Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'emailCore.php', 'EmailCoreVersion', (string)$RequiredEmailCoreVersion);
    if ($emailCoreIsInstalled && function_exists('emailIsAvailable')) list ($hostCanSend, $emailReason) = emailIsAvailable();
    if (!$emailCoreIsInstalled) $EngineFindings[] = array('Kind' => 'conflict', 'Detail' => '$EnableAuthentication is TRUE & the Email Core is missing or does not match this release, so no address can be confirmed & no account recovered. Signing in with valid credentials still works. Restore Resources/Engine/Cores/emailCore.php from this release.');
    else if (!$hostCanSend) $EngineFindings[] = array('Kind' => 'conflict', 'Detail' => '$EnableAuthentication is TRUE & this host cannot send email, so no address can be confirmed & no account recovered. Signing in with valid credentials still works. '.$emailReason);
    if (!$hostCanSend && $settingValues['AllowRegistration'] === 'TRUE' && $settingValues['RequireEmailConfirmation'] === 'TRUE') $EngineFindings[] = array('Kind' => 'conflict', 'Detail' => '$RequireEmailConfirmation is TRUE & no email can be sent, so every account a visitor registers stays unconfirmed until an administrator runs --account --confirm.');
    if (is_numeric($settingValues['UserStorageQuota']) && (float)$settingValues['UserStorageQuota'] > 0 && !(function_exists('storageIsOffered') && storageIsOffered()) && in_array($settingValues['EnableResourceAwareness'], array('FALSE', '0', 'NULL', ''), TRUE)) $EngineFindings[] = array('Kind' => 'inert', 'Detail' => '$UserStorageQuota has no effect, because the listener keeps it & $EnableResourceAwareness is '.$settingValues['EnableResourceAwareness'].'.');
    if (isset($EngineEnableAuthentication) && $EngineEnableAuthentication === FALSE) $EngineFindings[] = array('Kind' => 'inert', 'Detail' => '$EnableAuthentication has no effect, because this application does not offer the Engine\'s accounts.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $foundSection, $emailVersion, $emailReason, $foundRecord, $settingValues, $settingName, $emailCoreIsInstalled, $emailCoreIsLoaded, $hostCanSend, $detectedSections);
  return $EngineFindings; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to word what each setting needs from the setting it depends on.
// / Accepts the model. Returns the model with a Needs text beside every Depends.
// / The text follows the type of the setting depended on, which may sit in another section.
// / A bool must be TRUE & an int must be above 0, which are the values validateConfigDependencies() reads as on.
// / A setting depended on that the model does not hold is named & nothing more is said of it.
// / showConfigSection() & updateConfigSection() print the text, & neither is handed the whole model.
function describeConfigDependencies($configModel) {
  // / Set variables.
  global $EnableMemoryProtection;
  $DescribedModel = $configModel;
  $modelTypes = $sectionModel = $variableModel = array();
  $sectionName = $variableName = $dependsOn = $dependsType = '';
  foreach ($configModel as $sectionName => $sectionModel) {
    foreach ($sectionModel['Variables'] as $variableName => $variableModel) $modelTypes[$variableName] = (string)$variableModel['Type']; }
  foreach ($configModel as $sectionName => $sectionModel) {
    foreach ($sectionModel['Variables'] as $variableName => $variableModel) {
      redeclare($dependsOn, (string)$variableModel['Depends']);
      if ($dependsOn === '') continue;
      redeclare($dependsType, (isset($modelTypes[$dependsOn]) ? $modelTypes[$dependsOn] : ''));
      if ($dependsType === 'bool') $DescribedModel[$sectionName]['Variables'][$variableName]['Needs'] = '$'.$dependsOn.' to be TRUE';
      else if ($dependsType === 'int') $DescribedModel[$sectionName]['Variables'][$variableName]['Needs'] = '$'.$dependsOn.' above 0';
      else $DescribedModel[$sectionName]['Variables'][$variableName]['Needs'] = '$'.$dependsOn; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $DescribedModel is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $modelTypes, $sectionModel, $variableModel, $sectionName, $variableName, $dependsOn, $dependsType, $configModel);
  return $DescribedModel; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to copy a configuration file somewhere safe.
// / Accepts the source path & the destination path, in that order.
// / Returns TRUE when the copy exists & matches the source byte for byte.
// / A backup runs as whoever invoked this utility, not as the web server user, because the
// / destination belongs to the administrator taking the backup.
function backupConfigFile($configPath, $backupPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BackupSucceeded = FALSE;
  $backupDirectory = '';
  $backupDirectory = dirname($backupPath);
  if (!file_exists($configPath)) errorEntry('A configuration backup was requested but the source does not exist!', 32000, FALSE);
  else if (!is_dir($backupDirectory) or !is_writable($backupDirectory)) errorEntry('A configuration backup was requested but '.$backupDirectory.' is not writable by this account!', 32001, FALSE);
  else if (file_exists($backupPath)) errorEntry('A configuration backup was requested but '.$backupPath.' already exists. Nothing was overwritten!', 32002, FALSE);
  else {
    @copy($configPath, $backupPath);
    // / A backup keeps the owner of whoever took it, & one root takes is root's.
    if (file_exists($backupPath)) @chmod($backupPath, 0640);
    if (file_exists($backupPath) && filesize($backupPath) === filesize($configPath)) {
      $BackupSucceeded = TRUE;
      logEntry('The configuration at '.$configPath.' was backed up to '.$backupPath.'.'); }
    else errorEntry('A configuration backup to '.$backupPath.' did not complete!', 32003, FALSE); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $backupDirectory, $configPath, $backupPath);
  return $BackupSucceeded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a new configuration beside the one it is to replace, & to check that PHP can read it.
// / Accepts the path of the configuration it is to replace & the complete new contents, in that order.
// / Returns whether it is ready & where it is, in that order. One that does not parse is discarded.
// / A configuration that does not parse never reaches the installation.
// / config.php is code root runs, so the file is root's & 0644.
// / The web server account reads it & cannot change it.
function stageConfigFile($configPath, $configContents) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StageIsReady = FALSE;
  $StagedPath = '';
  $lintOutput = array();
  $lintExitCode = 1;
  $bytesWritten = 0;
  $StagedPath = $configPath.'.'.engineApplicationSlug().'-pending';
  $bytesWritten = @file_put_contents($StagedPath, $configContents);
  if ($bytesWritten !== strlen($configContents)) errorEntry('A configuration could not be staged at '.$StagedPath.'!', 32004, FALSE);
  else {
    // / Refuse to install a configuration that will not parse. There is no recovering from
    // / a syntax error in config.php from a web request.
    // / This does not use sandboxCommand(), because the point is to ask THIS interpreter, with
    // / the extensions & version this installation actually runs, whether the file it is about
    // / to load will parse. An answer from a different environment would not be the answer.
    // / php -l is the interpreter already running this code rather than a managed
    // / dependency, & the only path it is given was written by the line above from a model
    // / this file owns. No part of it comes from a user.
    exec(escapeshellarg(configLoaderProgram()).' -l '.escapeshellarg($StagedPath).' 2>&1', $lintOutput, $lintExitCode);
    if ($lintExitCode !== 0) {
      @unlink($StagedPath);
      errorEntry('The staged configuration does not parse & was discarded. '.implode(' ', $lintOutput), 32005, FALSE); }
    else {
      @chmod($StagedPath, 0644);
      $StageIsReady = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $lintOutput, $lintExitCode, $bytesWritten, $configPath, $configContents);
  return array($StageIsReady, $StagedPath); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to move a staged configuration into place.
// / Accepts where stageConfigFile() put it & the path it is to replace, in that order. Returns TRUE when it was moved.
function placeConfigFile($stagedPath, $configPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfigWasPlaced = FALSE;
  if (@rename($stagedPath, $configPath)) {
    $ConfigWasPlaced = TRUE;
    logEntry('The configuration at '.$configPath.' was rewritten.'); }
  else {
    @unlink($stagedPath);
    errorEntry('A staged configuration could not be moved into place at '.$configPath.'!', 32006, FALSE); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stagedPath, $configPath);
  return $ConfigWasPlaced; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a configuration file safely.
// / Accepts the destination path & the complete new contents, in that order.
// / Returns TRUE when the file was replaced & the replacement parses as PHP.
// / The new contents are written beside the original, checked, & only then moved into place.
// / It writes a whole file where there is none to keep anything of. A change to one that is there is applyConfigChanges()'s,
// / which looks at what PHP makes of both before the new one is moved.
function writeConfigFile($configPath, $configContents) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WriteSucceeded = $stageIsReady = FALSE;
  $stagedPath = '';
  list ($stageIsReady, $stagedPath) = stageConfigFile($configPath, $configContents);
  if ($stageIsReady) $WriteSucceeded = placeConfigFile($stagedPath, $configPath);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stageIsReady, $stagedPath, $configPath, $configContents);
  return $WriteSucceeded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the PHP a configuration file is checked & loaded with, from v5.1.8.
// / Accepts nothing. Returns the program, which is the one running this code, or php where PHP cannot say which that is.
function configLoaderProgram() {
  // / Set variables.
  $LoaderProgram = 'php';
  if ((string)PHP_BINARY !== '') $LoaderProgram = (string)PHP_BINARY;
  return $LoaderProgram; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find what PHP sets when it loads a configuration file, from v5.1.8.
// / Accepts the file's path.
// / Returns whether PHP loaded it, a SHA-256 of each setting's value by name & what PHP said where it did not, in that order.
// / A PHP process of its own loads the file as the application does, so what it sets is PHP's answer & not a reading of its text.
// / Each value stays in that process & only its hash comes back, because two values are compared here & neither is ever shown.
// / The process prints each hash on a line of its own & ends with their count, so an answer cut short is no answer.
// / Root has loaded the installation's own config.php by the time any command runs, so it loads that file & the one staged beside it here.
// / A file from anywhere else may be another account's, so the web server user loads it, as it would once the file was in use.
// / One no other account could have changed is not another account's, so root loads that as well, from HRConvert2 v4.5.1, as it is where root
// / alone may enter the folder a release is staged in.
function loadConfigSettings($configPath) {
  // / Set variables.
  global $InstLoc, $RunningAsRoot, $ApacheUser, $EnableMemoryProtection;
  $SettingsWereLoaded = FALSE;
  $SettingHashes = array();
  $LoadNotice = '';
  $loaderCode = $loaderCommand = $outputLine = '';
  $loaderOutput = $lineMatch = array();
  $loaderExitCode = 1;
  $fileIsOurs = FALSE;
  $loaderCode = '$CoreLoaded = TRUE; $heldNames = array_flip(array("_SERVER", "_ENV", "_REQUEST", "_SESSION")); $heldNames = array_merge($heldNames, get_defined_vars()); '
    .'ob_start(); include $argv[1]; while (ob_get_level() > 0) ob_end_clean(); '
    .'$settingValues = array_diff_key(get_defined_vars(), $heldNames); foreach ($settingValues as $settingName => $settingValue) { '
    .'try { $settingHash = hash("sha256", serialize($settingValue)); } catch (Throwable $loadFailure) { $settingHash = hash("sha256", gettype($settingValue)); } '
    .'print(PHP_EOL.$settingName." ".$settingHash); } print(PHP_EOL.count($settingValues)." settings".PHP_EOL);';
  // / This does not use sandboxCommand(), because the program is the PHP already running this code & the file is the one this
  // / application loads with every request. A sandbox would answer for another environment, & a host with none must still be configured.
  $loaderCommand = escapeshellarg(configLoaderProgram()).' -d display_errors=stderr -d log_errors=0 -d html_errors=0 -d max_execution_time=30 -r '.escapeshellarg($loaderCode).' -- '.escapeshellarg((string)$configPath).' 2>&1';
  $fileIsOurs = ((string)@realpath(dirname((string)$configPath)) === (string)@realpath($InstLoc.DIRECTORY_SEPARATOR.'Resources'));
  if (!$fileIsOurs && $RunningAsRoot && function_exists('pathIsTrustedByRoot')) list ($fileIsOurs) = pathIsTrustedByRoot((string)$configPath);
  if ($fileIsOurs or !$RunningAsRoot) exec($loaderCommand, $loaderOutput, $loaderExitCode);
  else list ($loaderOutput, $loaderExitCode) = runAsAccount($loaderCommand, $ApacheUser);
  foreach ($loaderOutput as $outputLine) {
    if (preg_match('/^([^ ]+) ([0-9a-f]{64})$/D', $outputLine, $lineMatch) === 1) $SettingHashes[$lineMatch[1]] = $lineMatch[2];
    else if (preg_match('/^([0-9]+) settings$/D', $outputLine, $lineMatch) === 1) $SettingsWereLoaded = ($loaderExitCode === 0 && (int)$lineMatch[1] === count($SettingHashes));
    else if (trim($outputLine) !== '' && strlen($LoadNotice) < 400) $LoadNotice = trim($LoadNotice.' '.trim($outputLine)); }
  if (!$SettingsWereLoaded && $LoadNotice === '') $LoadNotice = 'PHP said nothing & ended with status '.(int)$loaderExitCode.'.';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SettingHashes is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $loaderCode, $loaderCommand, $outputLine, $loaderOutput, $lineMatch, $loaderExitCode, $fileIsOurs, $configPath);
  return array($SettingsWereLoaded, $SettingHashes, $LoadNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the settings whose values are written from others, from v5.1.8.
// / Accepts the settings readConfigSettings() found & the names of those that change, in that order.
// / Returns the names of those that change with them.
// / $LogDir is written from $ConvertLoc, so it moves where $ConvertLoc does. A setting written from one of these is listed as well.
function listFollowingSettings($configSettings, $changedNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FollowingNames = array();
  $configSetting = $movingNames = array();
  $namesWereAdded = TRUE;
  $movingNames = array_values((array)$changedNames);
  while ($namesWereAdded) {
    $namesWereAdded = FALSE;
    foreach ($configSettings as $configSetting) {
      if (in_array($configSetting['Name'], $movingNames, TRUE) or count(array_intersect($configSetting['Uses'], $movingNames)) === 0) continue;
      $FollowingNames[] = $configSetting['Name'];
      $movingNames[] = $configSetting['Name'];
      $namesWereAdded = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $configSetting, $movingNames, $namesWereAdded, $configSettings, $changedNames);
  return $FollowingNames; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to prove that a staged configuration changes what was asked for & nothing else, from v5.1.8.
// / Accepts the path of the configuration in place, the path of the staged one, the names of the settings whose values were to change & of
// / those that were to be added, in that order.
// / Returns whether it is so, a sentence that says why it is not & the settings that changed with one that was asked for, in that order.
// / PHP loads each of the two, & every setting the one in place has is compared, however the file writes it & whether or not this
// / utility can see it. A setting that was to be added must be one the staged file sets.
// / So a repair keeps every value the file had, whatever the reading above it made of the file, & says so because it was looked at.
// / A staged file that is not proven is discarded, & the configuration in place is untouched.
function proveConfigChange($configPath, $stagedPath, $changedNames, $addedNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChangeIsProven = FALSE;
  $ProofNotice = '';
  $FollowingNames = array();
  $configIsLoaded = $stagedIsLoaded = $settingsWereRead = FALSE;
  $configHashes = $stagedHashes = $configSettings = $permittedNames = $unaskedNames = $unsetNames = array();
  $settingName = $settingHash = $configNotice = $stagedNotice = '';
  list ($configIsLoaded, $configHashes, $configNotice) = loadConfigSettings($configPath);
  list ($stagedIsLoaded, $stagedHashes, $stagedNotice) = loadConfigSettings($stagedPath);
  if (!$configIsLoaded or !$stagedIsLoaded) {
    $ProofNotice = 'PHP could not load '.($configIsLoaded ? 'the new file. '.$stagedNotice : 'the file as it is. '.$configNotice);
    errorEntry('A staged configuration could not be compared with '.$configPath.' & was discarded! '.$ProofNotice, 32018, FALSE); }
  else {
    // / A setting written from one that changes changes with it, & was not asked for by name.
    list ($settingsWereRead, $configSettings) = readConfigSettings((string)@file_get_contents($configPath));
    $permittedNames = listFollowingSettings($configSettings, $changedNames);
    foreach ($configHashes as $settingName => $settingHash) {
      if (in_array((string)$settingName, $changedNames, TRUE) or (isset($stagedHashes[$settingName]) && $stagedHashes[$settingName] === $settingHash)) continue;
      if (in_array((string)$settingName, $permittedNames, TRUE) && isset($stagedHashes[$settingName])) $FollowingNames[] = (string)$settingName;
      else $unaskedNames[] = (string)$settingName; }
    foreach (array_merge($changedNames, $addedNames) as $settingName) if (!isset($stagedHashes[$settingName])) $unsetNames[] = (string)$settingName;
    if (!empty($unaskedNames)) $ProofNotice = 'It would have changed $'.implode(' & $', $unaskedNames).', which was not asked for.';
    if (!empty($unsetNames)) $ProofNotice = trim($ProofNotice.' It would not have set $'.implode(' & $', $unsetNames).'.');
    if ($ProofNotice === '') $ChangeIsProven = TRUE;
    else errorEntry('A staged configuration was discarded, because of what PHP makes of it! '.$ProofNotice, 32019, FALSE); }
  if (!$ChangeIsProven) @unlink($stagedPath);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $configIsLoaded, $stagedIsLoaded, $settingsWereRead, $configHashes, $stagedHashes, $configSettings, $permittedNames, $unaskedNames, $unsetNames, $settingName, $settingHash, $configNotice, $stagedNotice, $configPath, $stagedPath, $changedNames, $addedNames);
  return array($ChangeIsProven, $ProofNotice, $FollowingNames); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find where in a configuration file a setting added to it goes.
// / Accepts the file's contents, the name of the section the setting belongs to & the detected sections, in that order.
// / Returns the offset the setting is added at, which is the end of a line.
// / The end of a section is the end of the line its last setting ends on, with any comment behind that, so a file keeps the shape its author gave it.
// / A section with no settings, or no section at all, means the end of the file.
// / The end of the file is not the end of the php block, & a setting written after the closing tag is text the interpreter never reads.
function configAdditionOffset($configContents, $sectionName, $detectedSections) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AdditionOffset = $sectionEnd = $tokenOffset = 0;
  $closingOffset = -1;
  $lineBreak = FALSE;
  $variableRecord = $configTokens = array();
  $configToken = NULL;
  if (isset($detectedSections[$sectionName]) && isset($detectedSections[$sectionName]['Variables'])) {
    foreach ($detectedSections[$sectionName]['Variables'] as $variableRecord) $sectionEnd = max($sectionEnd, (int)$variableRecord['CommentEnd']); }
  if ($sectionEnd > 0) $lineBreak = strpos($configContents, "\n", $sectionEnd);
  else if (substr($configContents, -1) === "\n") $lineBreak = strlen($configContents) - 1;
  $AdditionOffset = ($lineBreak === FALSE) ? strlen($configContents) : (int)$lineBreak;
  // / A closing tag with nothing opened after it ends the PHP, & only the lines above its own are PHP to the end.
  if (strpos($configContents, '?>') !== FALSE) {
    $configTokens = token_get_all((string)$configContents);
    foreach ($configTokens as $configToken) {
      if (is_array($configToken) && $configToken[0] === T_CLOSE_TAG) $closingOffset = $tokenOffset;
      else if (is_array($configToken) && in_array($configToken[0], array(T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO), TRUE)) $closingOffset = -1;
      $tokenOffset = $tokenOffset + strlen(is_array($configToken) ? $configToken[1] : $configToken); } }
  if ($closingOffset > -1 && $AdditionOffset > $closingOffset) $AdditionOffset = (int)strrpos((string)substr($configContents, 0, $closingOffset), "\n");
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sectionEnd, $tokenOffset, $closingOffset, $lineBreak, $variableRecord, $configTokens, $configToken, $configContents, $sectionName, $detectedSections);
  return $AdditionOffset; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ADD a setting that the configuration file does not contain.
// / Accepts the file's contents, the setting name, its formatted value & the name of the section it belongs to, in that order.
// / Returns whether the setting was added & the contents, in that order.
// /
// / replaceConfigAssignment() rewrites a line that exists. This writes one that does not,
// / & the difference is what makes a configuration self healing rather than merely
// / correctable.
// / A release that adds a required setting leaves every existing file short of it. Without
// / this, the only remedies were editing by hand or adopting the shipped file & losing
// / every local value, which is not a remedy an automated tool can use.
// /
// / The setting is placed at the END of the section it belongs to, so a file keeps the
// / shape its author gave it. A section that is not in the file gets one, appended at the
// / end with its own header, because a setting written into no section reads as though it
// / belongs to whichever section happens to precede it.
// / The header is three dashes either side of the name, which is the form readConfigSections() reads as a section.
// / The contents are read here, as they stand once the settings added before this one are in them, from v5.1.8.
// / The default is written with a comment saying it was added & when. A value that appeared
// / on its own with no explanation is the thing an administrator finds a year later &
// / cannot account for.
function appendConfigAssignment($configContents, $variableName, $newValue, $sectionName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AssignmentWasAdded = FALSE;
  $ChangedContents = (string)$configContents;
  $sectionsWereRead = FALSE;
  $detectedSections = $newLines = array();
  $additionOffset = 0;
  list ($sectionsWereRead, $detectedSections) = readConfigSections($configContents);
  if ($sectionsWereRead) {
    $additionOffset = configAdditionOffset($configContents, $sectionName, $detectedSections);
    // / The first two are the end of the line above & an empty line.
    $newLines = array('', '');
    if (!isset($detectedSections[$sectionName])) {
      $newLines[] = '// / ------------------------------';
      $newLines[] = '// / ---'.$sectionName.'---'; }
    $newLines[] = '// /   Added automatically on '.date('F j, Y').' because this release requires it.';
    $newLines[] = '// /   The value below is the shipped default. Read the documentation for this setting';
    $newLines[] = '// /   before relying on it.';
    $newLines[] = '$'.$variableName.' = '.$newValue.';';
    if ($additionOffset === strlen($configContents)) $newLines[] = '';
    $ChangedContents = substr_replace($configContents, implode(PHP_EOL, $newLines), $additionOffset, 0);
    $AssignmentWasAdded = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ChangedContents is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $sectionsWereRead, $detectedSections, $newLines, $additionOffset, $configContents, $variableName, $newValue, $sectionName);
  return array($AssignmentWasAdded, $ChangedContents); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to replace the value of one variable in a configuration file.
// / Accepts the file's contents, the detected variable record, the variable's name, its new value & whether it is a reset, in that order.
// / Returns whether the assignment was replaced & the contents, in that order.
// / The comment block above the variable is never touched, because it describes the setting whatever its value is.
// / The assignment is replaced from its dollar sign to its semicolon, so one on several lines collapses to a single line.
// / A comment behind the value describes that value, so a reset takes it out with it. A value set by hand & the stamp a repair raises keep it.
// / Nothing else is touched, from v5.1.8, so a second setting on the line stays where it is.
function replaceConfigAssignment($configContents, $variableRecord, $variableName, $newValue, $isReset) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AssignmentWasReplaced = FALSE;
  $ChangedContents = (string)$configContents;
  $replacedTo = 0;
  if (isset($variableRecord['Begin']) && isset($variableRecord['End']) && substr($ChangedContents, (int)$variableRecord['Begin'], strlen((string)$variableName) + 1) === '$'.$variableName) {
    $replacedTo = ($isReset ? (int)$variableRecord['CommentEnd'] : (int)$variableRecord['End']);
    $ChangedContents = substr_replace($ChangedContents, '$'.$variableName.' = '.$newValue.';', (int)$variableRecord['Begin'], $replacedTo - (int)$variableRecord['Begin']);
    $AssignmentWasReplaced = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ChangedContents is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $replacedTo, $configContents, $variableRecord, $variableName, $newValue, $isReset);
  return array($AssignmentWasReplaced, $ChangedContents); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to escape a value for a single quoted PHP string.
// / Accepts the raw value. Returns the escaped value, without its surrounding quotes.
// / A single quoted PHP string recognizes two escapes & they must be applied in order.
// / A backslash is escaped FIRST & the quote second. Escaping only the quote left a value
// / ending in a backslash producing a trailing pair that PHP reads as an escaped quote, so
// / the string never closed. A Windows style path typed by an administrator was enough to
// / do it, & the result is a config.php that fails to parse on the very next request.
// / The same omission let a crafted value close the string & append its own statements to
// / the file the application requires on every request.
function escapeConfigString($rawValue) {
  // / Set variables.
  global $EnableMemoryProtection;
  $EscapedValue = '';
  $EscapedValue = str_replace(array('\\', "'"), array('\\\\', "\\'"), (string)$rawValue);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $rawValue);
  return $EscapedValue; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to format a value for writing into a configuration file.
// / Accepts the declared type & the value, in that order.
// / Returns a validity boolean & the formatted value, in that order.
// / A value that does not suit its declared type is refused rather than written badly.
// / A default comes from the template as it is written there, so a quoted value arrives with its quotes, & '' is an empty one.
// / A quoted value is read as the literal it is, & the value between the quotes is the one written, so it is never quoted twice.
// / An administrator who types a value with quotes around it is read the same way.
// / An expression is written as it is, from v5.1.0, where it is a quoted value, or a setting the file holds alone or joined to
// / quoted values with a dot, which are the forms the templates use. Until then it was written as a quoted value, so a reset of $LogDir
// / wrote the text $ConvertLoc.'/Logs' as the folder, & a reset of $SpinnerColor the text $ButtonStyle as the colour.
function formatConfigValue($valueType, $rawValue) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ValueIsValid = FALSE;
  $FormattedValue = '';
  $literalMatch = array();
  $cleanValue = trim((string)$rawValue);
  if (in_array($valueType, array('path', 'string', 'csv', 'version'), TRUE) && preg_match('/^\'((?:[^\'\\\\]|\\\\.)*)\'$/s', $cleanValue, $literalMatch) === 1) $cleanValue = preg_replace('/\\\\([\\\\\'])/', '$1', $literalMatch[1]);
  if ($valueType === 'bool') {
    if (strtoupper($cleanValue) === 'TRUE' or $cleanValue === '1') { $FormattedValue = 'TRUE'; $ValueIsValid = TRUE; }
    else if (strtoupper($cleanValue) === 'FALSE' or $cleanValue === '0') { $FormattedValue = 'FALSE'; $ValueIsValid = TRUE; } }
  else if ($valueType === 'int') {
    if (ctype_digit(ltrim($cleanValue, '-')) && $cleanValue !== '' && $cleanValue !== '-') { $FormattedValue = (string)(int)$cleanValue; $ValueIsValid = TRUE; } }
  else if ($valueType === 'array') {
    // / An array is written exactly as typed, because this utility cannot know its shape.
    if (strpos($cleanValue, 'array(') === 0 or strpos($cleanValue, '[') === 0) { $FormattedValue = $cleanValue; $ValueIsValid = TRUE; } }
  else if ($valueType === 'path') {
    if ($cleanValue !== '' && strpos($cleanValue, "\n") === FALSE) { $FormattedValue = "'".escapeConfigString(rtrim($cleanValue, '/'))."'"; $ValueIsValid = TRUE; } }
  else if ($valueType === 'expression') {
    if (strpos($cleanValue, "\n") === FALSE && preg_match('/^(?:\'(?:[^\'\\\\]|\\\\.)*\'|\$[A-Za-z_][A-Za-z0-9_]*(?:\s*\.\s*\'(?:[^\'\\\\]|\\\\.)*\')*)$/', $cleanValue) === 1) { $FormattedValue = $cleanValue; $ValueIsValid = TRUE; } }
  else {
    // / string, csv & version are all written as quoted strings.
    if (strpos($cleanValue, "\n") === FALSE) { $FormattedValue = "'".escapeConfigString($cleanValue)."'"; $ValueIsValid = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanValue, $literalMatch, $valueType, $rawValue);
  return array($ValueIsValid, $FormattedValue); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a setting is changed only by editing config.php, from v5.1.0.
// / Accepts the setting's model. Returns TRUE where the model marks it ByHand.
// / The utility shows such a setting & never sets or resets it, & a repair still adds it where it is missing, as it adds a setting to a
// / section the utility only displays. Each lets the application change itself or the host without a person, or decides what keeps a
// / conversion off the host, so turning one on is a decision made in the file.
function configVariableIsByHand($variableModel) {
  // / Set variables.
  global $EnableMemoryProtection;
  $VariableIsByHand = FALSE;
  $VariableIsByHand = (is_array($variableModel) && isset($variableModel['ByHand']) && $variableModel['ByHand'] === TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $variableModel);
  return $VariableIsByHand; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to display one section & everything known about it.
// / Accepts the section name, the model for that section & the detected variables.
// / Returns the number of variables displayed.
// / A variable this utility has no default for is still shown & is still editable. It is
// / labelled so the operator knows a reset cannot restore it.
function showConfigSection($sectionName, $sectionModel, $detectedVariables) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $VariablesDisplayed = 0;
  $variableName = $currentValue = $defaultValue = $dependsNote = $statusNote = '';
  $variableModel = array();
  print($Lol.'== '.$sectionName.' =='.$Lol);
  if (!$sectionModel['Writable']) print('   Display only. This utility never writes this section.'.$Lol);
  foreach ($detectedVariables as $variableName => $variableRecord) {
    $currentValue = (string)$variableRecord['Value'];
    if (strlen($currentValue) > 58) $currentValue = substr($currentValue, 0, 55).'...';
    $defaultValue = 'none known';
    $dependsNote = '';
    $statusNote = '  UNACCOUNTED';
    if (isset($sectionModel['Variables'][$variableName])) {
      $variableModel = $sectionModel['Variables'][$variableName];
      $statusNote = (configVariableIsByHand($variableModel) ? '  BY HAND' : '');
      if ((string)$variableModel['Default'] !== '') $defaultValue = (string)$variableModel['Default'];
      if ((string)$variableModel['Depends'] !== '') $dependsNote = ' [needs '.(isset($variableModel['Needs']) ? $variableModel['Needs'] : '$'.$variableModel['Depends']).']'; }
    print('   $'.str_pad($variableName, 36).$currentValue.$statusNote.$Lol);
    print('   '.str_pad('', 36).'default: '.$defaultValue.$dependsNote.$Lol);
    $VariablesDisplayed++; }
  // / A variable this utility expects & the file does not carry is worth naming.
  foreach ($sectionModel['Variables'] as $variableName => $variableModel) {
    if (!isset($detectedVariables[$variableName])) print('   $'.str_pad($variableName, 36).'ABSENT FROM THIS FILE'.$Lol); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $variableRecord, $variableName, $currentValue, $defaultValue, $dependsNote, $statusNote, $variableModel, $sectionName, $sectionModel, $detectedVariables);
  return $VariablesDisplayed; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to walk one section with the operator & collect their changes.
// / Accepts the section name, its model, its detected variables & the pending change set.
// / Returns the number of changes added to the pending set.
// / Nothing is written here. Every change is collected & applied in one write at the end,
// / so an operator who changes their mind halfway has changed nothing.
function updateConfigSection($sectionName, $sectionModel, $detectedVariables, &$pendingChanges) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $ChangesCollected = $byHandCount = 0;
  $operatorChoice = $variableName = $newValue = $formattedValue = '';
  $variableModel = $variableRecord = array();
  $valueIsValid = FALSE;
  showConfigSection($sectionName, $sectionModel, $detectedVariables);
  if (!$sectionModel['Writable']) print($Lol.'   Nothing in this section can be changed here. Edit config.php directly.'.$Lol);
  else {
    print($Lol.'   show info                    Display the comment block for every variable.'.$Lol);
    print('   show comment block <Var>     Display the comment block for one variable.'.$Lol);
    print('   reset all                    Reset every variable in this section to its default.'.$Lol);
    print('   reset <Variable>             Reset one variable to its default.'.$Lol);
    print('   set <Variable>               Enter a new value for one variable.'.$Lol);
    print('   done                         Keep everything as it is & move on.'.$Lol);
    // / A setting marked BY HAND is named once, beneath the commands, so the mark above is never a puzzle.
    foreach ($sectionModel['Variables'] as $variableName => $variableModel) if (configVariableIsByHand($variableModel)) $byHandCount++;
    if ($byHandCount > 0) print('   A setting marked BY HAND is changed only by editing config.php.'.$Lol);
    $operatorChoice = 'start';
    while ($operatorChoice !== 'done' && $operatorChoice !== 'exit') {
      $operatorChoice = strtolower(promptOperator($Lol.'   '.$sectionName.' > '));
      if ($operatorChoice === '') $operatorChoice = 'done';
      // / One variable, in full. Tested before show info so the longer command wins, &
      // / before reset & set so a name beginning with either word is not mistaken for one.
      else if (strpos($operatorChoice, 'show comment block ') === 0 or (strpos($operatorChoice, 'show ') === 0 && $operatorChoice !== 'show info')) {
        $variableName = trim(substr($operatorChoice, (strpos($operatorChoice, 'show comment block ') === 0 ? 19 : 5)));
        $variableName = configVariableCase($variableName, $sectionModel, $detectedVariables);
        if ($variableName === '' or !isset($detectedVariables[$variableName])) print('   $'.$variableName.' is not present in this configuration file.'.$Lol);
        else {
          print($Lol.'   $'.$variableName.$Lol);
          if (trim((string)$detectedVariables[$variableName]['Comment']) !== '') print('     '.str_replace(PHP_EOL, PHP_EOL.'     ', trim((string)$detectedVariables[$variableName]['Comment'])).$Lol);
          else print('     No comment block was found above this variable.'.$Lol);
          print('     current: '.$detectedVariables[$variableName]['Value'].$Lol);
          // / What this utility knows is worth saying beside what the file says, because a
          // / variable it holds no model for cannot be reset & the operator should know.
          if (!isset($sectionModel['Variables'][$variableName])) print('     This utility holds no model for this variable. It can be set but not reset.'.$Lol);
          else {
            print('     type:    '.$sectionModel['Variables'][$variableName]['Type'].$Lol);
            print('     default: '.((string)$sectionModel['Variables'][$variableName]['Default'] === '' ? 'none known' : (string)$sectionModel['Variables'][$variableName]['Default']).$Lol);
            if ((string)$sectionModel['Variables'][$variableName]['Depends'] !== '') print('     needs:   '.(isset($sectionModel['Variables'][$variableName]['Needs']) ? $sectionModel['Variables'][$variableName]['Needs'] : '$'.$sectionModel['Variables'][$variableName]['Depends']).$Lol); } } }
      else if ($operatorChoice === 'show info') {
        foreach ($detectedVariables as $variableName => $variableRecord) {
          print($Lol.'   $'.$variableName.$Lol);
          if (trim((string)$variableRecord['Comment']) !== '') print('     '.str_replace(PHP_EOL, PHP_EOL.'     ', trim((string)$variableRecord['Comment'])).$Lol);
          else print('     No comment block was found above this variable.'.$Lol); } }
      else if ($operatorChoice === 'reset all') {
        foreach ($sectionModel['Variables'] as $variableName => $variableModel) {
          if ((string)$variableModel['Default'] === '' or !isset($detectedVariables[$variableName]) or configVariableIsByHand($variableModel)) continue;
          list ($valueIsValid, $formattedValue) = formatConfigValue($variableModel['Type'], $variableModel['Default']);
          if ($valueIsValid) {
            $pendingChanges[$variableName] = array('Section' => $sectionName, 'Value' => $formattedValue, 'Record' => $detectedVariables[$variableName], 'IsReset' => TRUE);
            $ChangesCollected++; } }
        print('   Queued '.$ChangesCollected.' reset(s). Nothing is written until you finish.'.$Lol); }
      else if (strpos($operatorChoice, 'reset ') === 0) {
        $variableName = trim(substr($operatorChoice, 6));
        $variableName = configVariableCase($variableName, $sectionModel, $detectedVariables);
        if (!isset($sectionModel['Variables'][$variableName])) print('   $'.$variableName.' has no default known to this utility. Use set instead.'.$Lol);
        else if (configVariableIsByHand($sectionModel['Variables'][$variableName])) print('   $'.$variableName.' is changed only by editing config.php. Nothing queued.'.$Lol);
        else if (!isset($detectedVariables[$variableName])) print('   $'.$variableName.' is not present in this configuration file.'.$Lol);
        else {
          list ($valueIsValid, $formattedValue) = formatConfigValue($sectionModel['Variables'][$variableName]['Type'], $sectionModel['Variables'][$variableName]['Default']);
          if (!$valueIsValid) print('   The default for $'.$variableName.' could not be formatted. Nothing queued.'.$Lol);
          else {
            $pendingChanges[$variableName] = array('Section' => $sectionName, 'Value' => $formattedValue, 'Record' => $detectedVariables[$variableName], 'IsReset' => TRUE);
            $ChangesCollected++;
            print('   Queued $'.$variableName.' = '.$formattedValue.$Lol); } } }
      else if (strpos($operatorChoice, 'set ') === 0) {
        $variableName = trim(substr($operatorChoice, 4));
        $variableName = configVariableCase($variableName, $sectionModel, $detectedVariables);
        if (!isset($detectedVariables[$variableName])) print('   $'.$variableName.' is not present in this configuration file.'.$Lol);
        else if (isset($sectionModel['Variables'][$variableName]) && configVariableIsByHand($sectionModel['Variables'][$variableName])) print('   $'.$variableName.' is changed only by editing config.php. Nothing queued.'.$Lol);
        else {
          if (trim((string)$detectedVariables[$variableName]['Comment']) !== '') print('     '.str_replace(PHP_EOL, PHP_EOL.'     ', trim((string)$detectedVariables[$variableName]['Comment'])).$Lol);
          print('     current: '.$detectedVariables[$variableName]['Value'].$Lol);
          if (isset($sectionModel['Variables'][$variableName])) $newValue = promptOperator('     new value ('.$sectionModel['Variables'][$variableName]['Type'].') > ');
          else {
            print('     This utility holds no model for this variable, so it cannot be validated.'.$Lol);
            $newValue = promptOperator('     new value, written exactly as typed > '); }
          if ($newValue === '') print('     Nothing entered. Left alone.'.$Lol);
          else {
            if (isset($sectionModel['Variables'][$variableName])) list ($valueIsValid, $formattedValue) = formatConfigValue($sectionModel['Variables'][$variableName]['Type'], $newValue);
            else { $valueIsValid = TRUE; $formattedValue = $newValue; }
            if (!$valueIsValid) print('     That value does not suit the declared type'.($sectionModel['Variables'][$variableName]['Type'] === 'expression' ? '. Type a quoted value, such as \'BLUE\', or a setting, such as $ButtonStyle' : '').'. Nothing queued.'.$Lol);
            else {
              $pendingChanges[$variableName] = array('Section' => $sectionName, 'Value' => $formattedValue, 'Record' => $detectedVariables[$variableName]);
              $ChangesCollected++;
              print('     Queued $'.$variableName.' = '.$formattedValue.$Lol); } } } }
      else if ($operatorChoice !== 'done' && $operatorChoice !== 'exit') print('   Unrecognized. Type done to move on.'.$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $byHandCount, $operatorChoice, $variableName, $newValue, $formattedValue, $variableModel, $variableRecord, $valueIsValid, $sectionName, $sectionModel, $detectedVariables);
  return $ChangesCollected; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to resolve a variable name an operator typed to the one that exists.
// / Accepts the typed name, the section model & the detected variables, in that order.
// / Returns the correctly cased name, or the typed name when nothing matches.
// / An operator typing a name at a prompt should not have to match capitalization, & a
// / leading dollar sign is accepted because everybody types one.
function configVariableCase($typedName, $sectionModel, $detectedVariables) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ResolvedName = ltrim(trim((string)$typedName), '$');
  $candidateName = '';
  $variableRecord = array();
  foreach ($detectedVariables as $candidateName => $variableRecord) {
    if (strtolower($candidateName) === strtolower($ResolvedName)) $ResolvedName = $candidateName; }
  foreach ($sectionModel['Variables'] as $candidateName => $variableRecord) {
    if (strtolower($candidateName) === strtolower($ResolvedName)) $ResolvedName = $candidateName; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $candidateName, $variableRecord, $typedName, $sectionModel, $detectedVariables);
  return $ResolvedName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to apply a collected change set to a configuration file.
// / Accepts the file path & the pending change set, in that order.
// / Returns a success boolean & the number of assignments replaced or added, in that order.
// / A backup is taken first, always, without being asked for. An operator who wanted this
// / to be reversible & did not think to ask is the operator who most needs it to be.
// / A change with a Record names a setting the file holds, & its value is replaced where the file has it.
// / One with none names a setting the file does not contain, & it is ADDED rather than skipped. Skipping it is what made a repair do nothing.
// / Every change is placed by the text as it stands when it is made. The values are replaced from the end of the file backwards, so
// / each still is where it was read, & a setting added to a section goes after the one added before it, in the order the change set holds them.
// / The new file takes the place of the old one only once proveConfigChange() has PHP load both, from v5.1.8.
function applyConfigChanges($configPath, $pendingChanges) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $ChangesWereApplied = FALSE;
  $ChangesApplied = 0;
  $variableName = $backupPath = $backupStamp = $newContents = $stagedPath = $proofNotice = $foundSection = '';
  $changeRecord = $detectedSections = $foundRecord = $replacedAt = $changedNames = $addedNames = $followingNames = array();
  $backupSucceeded = $sectionsWereRead = $changeWasMade = $stageIsReady = $changeIsProven = FALSE;
  $backupNumber = $replacedOffset = 0;
  if (empty($pendingChanges)) print($Lol.'No changes were queued. Nothing was written.'.$Lol);
  else {
    // / Two changes made in one second each keep a backup of their own, from v5.1.0. Both were named for the second
    // / until then, so the second was refused with 32002 & a script that made two changes in a row lost the second.
    $backupStamp = $configPath.'.'.engineApplicationSlug().'-'.date('Y-m-d-His');
    $backupPath = $backupStamp.'.bak';
    for ($backupNumber = 2; $backupNumber <= 99 && (file_exists($backupPath) or is_link($backupPath)); $backupNumber++) $backupPath = $backupStamp.'-'.$backupNumber.'.bak';
    $backupSucceeded = backupConfigFile($configPath, $backupPath);
    if (!$backupSucceeded) print($Lol.'A backup could not be taken, so nothing was written.'.$Lol);
    else {
      $newContents = (string)@file_get_contents($configPath);
      list ($sectionsWereRead, $detectedSections) = readConfigSections($newContents);
      foreach ($pendingChanges as $variableName => $changeRecord) {
        list ($foundSection, $foundRecord) = findConfigVariable($detectedSections, $variableName);
        if (empty($changeRecord['Record'])) $addedNames[] = (string)$variableName;
        else {
          $changedNames[] = (string)$variableName;
          if ($foundSection !== '') $replacedAt[(int)$foundRecord['Begin']] = array((string)$variableName, $foundRecord); } }
      krsort($replacedAt);
      foreach ($replacedAt as $replacedOffset => $changeRecord) {
        list ($changeWasMade, $newContents) = replaceConfigAssignment($newContents, $changeRecord[1], $changeRecord[0], $pendingChanges[$changeRecord[0]]['Value'], !empty($pendingChanges[$changeRecord[0]]['IsReset']));
        if ($changeWasMade) $ChangesApplied++; }
      foreach ($addedNames as $variableName) {
        list ($changeWasMade, $newContents) = appendConfigAssignment($newContents, $variableName, $pendingChanges[$variableName]['Value'], $pendingChanges[$variableName]['Section']);
        if ($changeWasMade) $ChangesApplied++; }
      list ($stageIsReady, $stagedPath) = stageConfigFile($configPath, $newContents);
      if ($stageIsReady) list ($changeIsProven, $proofNotice, $followingNames) = proveConfigChange($configPath, $stagedPath, $changedNames, $addedNames);
      if ($changeIsProven && placeConfigFile($stagedPath, $configPath)) {
        $ChangesWereApplied = TRUE;
        print($Lol.'Wrote '.$ChangesApplied.' change(s) to '.$configPath.'.'.$Lol);
        if (!empty($followingNames)) print('$'.implode(' & $', $followingNames).' changed too, because the value is written from one that did.'.$Lol);
        print('PHP reads every other setting as it did before.'.$Lol);
        print('The previous configuration is at '.$backupPath.'.'.$Lol); }
      else {
        if ($proofNotice !== '') print($Lol.$proofNotice.$Lol.'Edit it by hand. Error 32018 or 32019 in Documentation/ERROR_DESCRIPTIONS.txt says what to look for.'.$Lol);
        print($Lol.'The configuration could not be written. The original is untouched.'.$Lol); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $variableName, $backupPath, $backupStamp, $backupNumber, $newContents, $stagedPath, $proofNotice, $foundSection, $changeRecord, $detectedSections, $foundRecord, $replacedAt, $replacedOffset, $changedNames, $addedNames, $followingNames, $backupSucceeded, $sectionsWereRead, $changeWasMade, $stageIsReady, $changeIsProven, $configPath, $pendingChanges);
  return array($ChangesWereApplied, $ChangesApplied); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to locate the configuration file this utility will operate on.
// / Accepts a path supplied on the command line, which may be empty.
// / Returns a resolution boolean & the absolute path, in that order.
// / A path supplied outright is used outright, so an administrator can stage an upgrade
// / outside the installation & configure it before it goes live.
// / With nothing supplied, the configuration belonging to this installation is used.
// / A call arriving from convertCore.php never supplies a path, so it can only ever
// / operate on the configuration that core is responsible for.
function resolveConfigTarget($suppliedPath) {
  // / Set variables.
  global $InstLoc, $DirSep, $EnableMemoryProtection;
  $TargetWasResolved = FALSE;
  $ConfigTarget = '';
  $candidatePath = '';
  if (trim((string)$suppliedPath) !== '') {
    $candidatePath = realpath(trim((string)$suppliedPath));
    if ($candidatePath === FALSE) errorEntry('The configuration file supplied on the command line does not exist!', 32007, FALSE);
    else if (!is_file($candidatePath)) errorEntry('The configuration path supplied on the command line is not a file!', 32008, FALSE);
    else { $ConfigTarget = $candidatePath; $TargetWasResolved = TRUE; } }
  else {
    $candidatePath = realpath($InstLoc.$DirSep.'Resources'.$DirSep.'config.php');
    if ($candidatePath === FALSE) errorEntry('This installation has no configuration file to operate on!', 32009, FALSE);
    else { $ConfigTarget = $candidatePath; $TargetWasResolved = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $candidatePath, $suppliedPath);
  return array($TargetWasResolved, $ConfigTarget); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to confirm a configuration file is one of ours before touching it.
// / Accepts the detected sections.
// / Returns an authenticity boolean & the version the file reports, in that order.
// / Authenticity is the presence of $ConfigVersion & nothing else. The version is READ &
// / REPORTED, never compared here. A file that is out of date is still a file this
// / utility can help with, & refusing to open it would strand the administrator who most
// / needs it.
function verifyConfigAuthenticity($detectedSections) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfigIsAuthentic = FALSE;
  $DetectedConfigVersion = '';
  $sectionName = '';
  $sectionRecord = array();
  foreach ($detectedSections as $sectionName => $sectionRecord) {
    if (isset($sectionRecord['Variables']['ConfigVersion'])) {
      $DetectedConfigVersion = trim((string)$sectionRecord['Variables']['ConfigVersion']['Value'], " '\"");
      $ConfigIsAuthentic = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sectionName, $sectionRecord, $detectedSections);
  return array($ConfigIsAuthentic, $DetectedConfigVersion); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the web server user its own systemd manager & cgroup controllers.
// / Accepts no arguments & must be run as root.
// / Returns a success boolean & the number of steps that succeeded, in that order.
// / It writes a systemd drop in & reloads the daemon, which is host setup, & the application decides whether to ask for it.
// / A user manager governs only the cgroup subtree systemd delegated to it & cannot start a unit as any other account.
// / So nothing granted here can be turned into privilege.
// / Granting the web server user manage-units on the system bus instead would let that account start a service with User=root.
// / Every step is idempotent & is safe to run again.
// / This does not use sandboxCommand(), because loginctl & systemctl change the host's own service manager, which is their whole purpose.
function enableConversionLimits() {
  // / Set variables.
  global $ApacheUser, $RunningAsRoot, $Lol, $EnableMemoryProtection;
  $LimitsWereEnabled = $limitsSystemdUsable = $dropInIsUnchanged = FALSE;
  $StepsCompleted = 0;
  $limitsSystemdReason = '';
  $dropInDirectory = $dropInFile = $dropInContents = '';
  $commandOutput = array();
  $commandExitCode = 1;
  $bytesWritten = 0;
  if (!$RunningAsRoot) errorEntry('Conversion limits can only be enabled while running as root!', 31011, FALSE);
  // / Ask whether systemd is RUNNING, not whether its tools are installed. A container
  // / ships the tools & runs something else as PID 1, & lingering there writes a file
  // / nothing will ever read.
  else if (!systemdIsUsable()[0]) {
    list ($limitsSystemdUsable, $limitsSystemdReason) = systemdIsUsable();
    print('  Skipped    '.$limitsSystemdReason.$Lol);
    print('             Per conversion limits fall back to scheduling priority & a data limit'.$Lol);
    print('             on each process.'.$Lol); }
  else {
    // / Lingering starts a user manager for the account at boot, with no login session.
    // / Without it there is no user bus for systemd-run --user to reach.
    // / systemd keeps a file for each account that lingers, so one that already does is left as it is.
    if (is_file('/var/lib/systemd/linger/'.$ApacheUser)) {
      $StepsCompleted++;
      print('  Present    Lingering for '.$ApacheUser.$Lol); }
    else {
      exec('loginctl enable-linger '.escapeshellarg($ApacheUser).' 2>&1', $commandOutput, $commandExitCode);
      if ($commandExitCode !== 0) print('  FAILED     Could not enable lingering for '.$ApacheUser.'.'.$Lol);
      else {
        $StepsCompleted++;
        print('  Enabled    Lingering for '.$ApacheUser.$Lol); } }
    // / Lingering is enabled & that is not the same as a limit being possible.
    // / A kernel that delegates no cgroup controllers cannot hold a per conversion limit no
    // / matter how the accounts are configured, & many NAS & appliance kernels are built
    // / that way deliberately.
    // / Saying so HERE, while an administrator is watching a repair run, is worth more than
    // / saying it in a log they read after a conversion behaved oddly.
    if (function_exists('cgroupDelegationIsAvailable') && !cgroupDelegationIsAvailable()) {
      print('  Note       No cgroup controllers are delegated. Per conversion limits cannot'.$Lol);
      print('             apply. Conversions are bounded by scheduling priority & a data limit'.$Lol);
      print('             on each process.'.$Lol);
      warningEntry('This kernel delegates no cgroup controllers, so per conversion limits fall back to scheduling priority & a data limit on each process.'); }
    // / A user manager is given the memory & pids controllers by default. The processor
    // / controller has to be delegated explicitly or CPUQuota is silently ignored.
    $dropInDirectory = '/etc/systemd/system/user@.service.d';
    $dropInFile = $dropInDirectory.'/'.engineApplicationSlug().'-delegate.conf';
    $dropInContents = '[Service]'.PHP_EOL.'Delegate=cpu cpuset io memory pids'.PHP_EOL;
    if (!is_dir($dropInDirectory)) @mkdir($dropInDirectory, 0755, TRUE);
    if (!is_dir($dropInDirectory)) print('  FAILED     Could not create '.$dropInDirectory.'.'.$Lol);
    // / A drop in that already says this is left alone, as the listener unit is.
    else if (is_file($dropInFile) && !is_link($dropInFile) && (string)@file_get_contents($dropInFile) === $dropInContents) {
      $StepsCompleted++;
      $dropInIsUnchanged = TRUE;
      print('  Unchanged  '.$dropInFile.$Lol); }
    else {
      $bytesWritten = @file_put_contents($dropInFile, $dropInContents);
      if ($bytesWritten !== strlen($dropInContents)) print('  FAILED     Could not write '.$dropInFile.'.'.$Lol);
      else {
        @chmod($dropInFile, 0644);
        $StepsCompleted++;
        print('  Wrote      '.$dropInFile.$Lol);
        exec('systemctl daemon-reload 2>&1', $commandOutput, $commandExitCode);
        if ($commandExitCode === 0) {
          $StepsCompleted++;
          print('  Reloaded   systemd unit configuration'.$Lol); }
        else print('  FAILED     Could not reload systemd. Reload it by hand.'.$Lol); } }
    if ($StepsCompleted >= 2) {
      $LimitsWereEnabled = TRUE;
      logEntry('Conversion limits were enabled for '.$ApacheUser.'. '.$StepsCompleted.' step(s) completed.');
      // / Only a drop in written just now needs a running user manager restarted.
      if (!$dropInIsUnchanged) {
        print('  Note       A running user manager must be restarted before delegation applies.'.$Lol);
        print('             systemctl restart user@$(id -u '.$ApacheUser.').service'.$Lol); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $dropInDirectory, $dropInFile, $dropInContents, $dropInIsUnchanged, $commandOutput, $commandExitCode, $bytesWritten, $limitsSystemdUsable, $limitsSystemdReason);
  return array($LimitsWereEnabled, $StepsCompleted); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give one installation tree, or a library, to root, with folders 0755 & files 0644.
// / Accepts the tree & the paths inside it that hold another role. Returns a success boolean.
// / A library holds no other role, so it is handed no paths.
// / The tree is walked by GNU find, which never follows a link & never leaves the filesystem it started on.
// / -execdir hands each command a name relative to a folder find already holds open, so a folder renamed during the walk cannot redirect a change.
// / Root's group is used, so the web server account reads the installation as everybody else does & can write none of it.
// / Nothing in an installation needs an execute bit, because every script it ships is run through its interpreter.
// / The caller has already refused a tree that another account could replace.
// /
// / The modes are set top down, one name at a time.
// / The owner pass leaves every folder root's, but a folder another account made writable to everybody stays writable until its mode is set, & chmod follows a link.
// / With one command per name, find sets a folder's mode before it reads what is inside, so every name is reached through a folder only root can change.
// / A file with more than one name is left alone, because changing the owner or the mode of one name changes every other.
// / It is named in a warning, & the trust check that ends -fp refuses the tree until it is removed.
// / This does not use sandboxCommand(), because find changes the owner & mode of the application's own files, which only the host can do.
function applyCodeRole($treePath, $prunedPaths) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RoleWasApplied = FALSE;
  $pruneExpression = $prunedPath = $findPrefix = '';
  $commandOutput = $linkedFiles = array();
  $ownerExitCode = $modeExitCode = $linkedExitCode = 1;
  // / A fixed PATH, because find refuses -execdir when PATH holds a relative entry.
  $findPrefix = 'PATH=/usr/sbin:/usr/bin:/sbin:/bin find '.escapeshellarg($treePath).' -xdev';
  // / -path reads a pattern, so a bracket, star or question mark in a real path is escaped.
  foreach ($prunedPaths as $prunedPath) $pruneExpression .= ' -path '.escapeshellarg(addcslashes((string)$prunedPath, '*?[]\\')).' -prune -o';
  exec($findPrefix.$pruneExpression.' -type f -links +1 -print 2>&1', $linkedFiles, $linkedExitCode);
  if (count($linkedFiles) > 0) warningEntry(count($linkedFiles).' file(s) in '.$treePath.' have more than one name & were left alone, because changing one name changes every other. Remove them & run -fp again. The first is '.$linkedFiles[0].'.');
  exec($findPrefix.$pruneExpression.' ! \( -type f -links +1 \) -execdir chown -h root:root {} + 2>&1', $commandOutput, $ownerExitCode);
  $commandOutput = array();
  exec($findPrefix.$pruneExpression.' -type d -execdir chmod 0755 {} \; -o -type f -links 1 -execdir chmod 0644 {} \; 2>&1', $commandOutput, $modeExitCode);
  if ($ownerExitCode === 0 && $modeExitCode === 0) $RoleWasApplied = TRUE;
  else warningEntry($treePath.' could not be given to root completely. '.implode(' ', array_slice($commandOutput, 0, 3)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pruneExpression, $prunedPath, $findPrefix, $commandOutput, $linkedFiles, $ownerExitCode, $modeExitCode, $linkedExitCode, $treePath, $prunedPaths);
  return $RoleWasApplied; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list, inside one installation, the paths the contract says no release ships.
// / Accepts the installation. Returns each path in full.
// / The contract names each in $EngineRetiredPaths, by its path below the installation. One that
// / is not a string, or is empty, is not a path. One that is absolute, or has a part that is
// / empty, . or .., could reach outside the installation. Each is refused & warned about, &
// / nothing is done for it.
function retiredPathsIn($treePath) {
  // / Set variables.
  global $EngineRetiredPaths, $EnableMemoryProtection;
  $RetiredPaths = array();
  $retiredPath = $pathPart = '';
  $pathParts = array();
  $pathIsValid = FALSE;
  $treePath = rtrim((string)$treePath, DIRECTORY_SEPARATOR);
  foreach (((isset($EngineRetiredPaths) && is_array($EngineRetiredPaths)) ? $EngineRetiredPaths : array()) as $retiredPath) {
    $pathIsValid = (is_string($retiredPath) && $retiredPath !== '' && substr($retiredPath, 0, 1) !== '/' && strpos($retiredPath, "\0") === FALSE && $treePath !== '');
    $pathParts = $pathIsValid ? explode('/', $retiredPath) : array();
    foreach ($pathParts as $pathPart) if ($pathPart === '' or $pathPart === '.' or $pathPart === '..') $pathIsValid = FALSE;
    if ($pathIsValid) $RetiredPaths[] = $treePath.DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, $pathParts);
    else warningEntry('The contract names '.(is_string($retiredPath) ? $retiredPath : gettype($retiredPath)).' among the paths no release ships, & it is not a path inside the installation, so nothing was done for it.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RetiredPaths is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $retiredPath, $pathPart, $pathParts, $pathIsValid, $treePath);
  return $RetiredPaths; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away, from an installation, the paths no release of this application ships.
// / Accepts the paths in full, as retiredPathsIn() lists them. Returns a sanity boolean, which is
// / TRUE when none of them is left.
// / Each is removed by removeTreeWithoutFollowing() in the Kernel, which follows nothing in it &
// / makes every folder in it root's alone before listing it. That needs the folder holding each
// / path to be root's alone already, so correctManagedLocations() calls this once applyCodeRole()
// / has given the rest of the installation to root, & leaves these paths out of that walk. Each
// / one taken away is printed, & each one left is warned about with what to do.
function removeRetiredPaths($retiredPaths) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $RetiredPathsAreGone = TRUE;
  $retiredPath = $removalNotice = '';
  $pathIsRemoved = FALSE;
  foreach ($retiredPaths as $retiredPath) {
    clearstatcache(TRUE, $retiredPath);
    if (!file_exists($retiredPath) && !is_link($retiredPath)) continue;
    list ($pathIsRemoved, $removalNotice) = removeTreeWithoutFollowing($retiredPath);
    if ($pathIsRemoved) {
      print('  '.str_pad('REMOVED', 12).$retiredPath.', which no release of '.engineApplicationName().' ships.'.$Lol);
      logEntry('Removed '.$retiredPath.' from the installation, because no release ships it.'); }
    else {
      $RetiredPathsAreGone = FALSE;
      print('  '.str_pad('NOT REMOVED', 12).$retiredPath.'. '.$removalNotice.$Lol);
      warningEntry($retiredPath.' is in the installation, no release ships it, & it could not be taken away. '.$removalNotice.' Remove it & run -fp again.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RetiredPathsAreGone is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $retiredPath, $removalNotice, $pathIsRemoved, $retiredPaths);
  return $RetiredPathsAreGone; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give one tree to root alone, with folders 0700 & files 0600.
// / Accepts the tree. Returns a success boolean.
// / The previous installation is kept here for an operator to restore by hand. Nothing else
// / needs to read it, so nothing else can. It is walked the same way as an installation, top
// / down & one name at a time, & a file with more than one name is left alone, for the reasons
// / given at applyCodeRole. The caller has already refused a tree another account could replace.
// / This does not use sandboxCommand(), because find changes the owner & mode of the application's own files, which only the host can do.
function applyRootOnlyRole($treePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RoleWasApplied = FALSE;
  $findPrefix = '';
  $commandOutput = $linkedFiles = array();
  $ownerExitCode = $modeExitCode = $linkedExitCode = 1;
  $findPrefix = 'PATH=/usr/sbin:/usr/bin:/sbin:/bin find '.escapeshellarg($treePath).' -xdev';
  exec($findPrefix.' -type f -links +1 -print 2>&1', $linkedFiles, $linkedExitCode);
  if (count($linkedFiles) > 0) warningEntry(count($linkedFiles).' file(s) at '.$treePath.' have more than one name & were left alone, because changing one name changes every other. The first is '.$linkedFiles[0].'.');
  exec($findPrefix.' ! \( -type f -links +1 \) -execdir chown -h root:root {} + 2>&1', $commandOutput, $ownerExitCode);
  $commandOutput = array();
  exec($findPrefix.' -type d -execdir chmod 0700 {} \; -o -type f -links 1 -execdir chmod 0600 {} \; 2>&1', $commandOutput, $modeExitCode);
  if ($ownerExitCode === 0 && $modeExitCode === 0) $RoleWasApplied = TRUE;
  else warningEntry('The location at '.$treePath.' could not be given to root alone completely. '.implode(' ', array_slice($commandOutput, 0, 3)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $findPrefix, $commandOutput, $linkedFiles, $ownerExitCode, $modeExitCode, $linkedExitCode, $treePath);
  return $RoleWasApplied; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give one folder to the web server account, & only the folder.
// / Accepts the folder & the account. Returns a success boolean.
// / Root does not walk it & does not change its mode by name.
// / The folder & everything in it is the web server account's, which can swap any name in it at any moment.
// / The owner is changed by changeOwnerWithoutFollowing, which changes the name itself & never what a link points at.
// / It does so only when a hard link to a root file cannot be swapped in.
// / The mode is set by the web server account through runAsAccount, so a swapped in link can only send the change to a file that account could already change.
// / Every session, upload & log inside is left as it is, as ABOUT_ENVIRONMENT_MANAGER.txt says a repair does.
function applyWebRole($folderPath, $ownerAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RoleWasApplied = $ownerWasChanged = FALSE;
  $folderStatus = $commandOutput = array();
  $modeExitCode = 1;
  $ownerNotice = '';
  clearstatcache(TRUE, $folderPath);
  $folderStatus = @lstat($folderPath);
  if (!is_array($folderStatus) or ((int)$folderStatus['mode'] & 0170000) !== 0040000) warningEntry('The location at '.$folderPath.' is not a folder, & a link is never followed, so it was left alone.');
  else {
    list ($ownerWasChanged, $ownerNotice) = changeOwnerWithoutFollowing($folderPath, (string)$ownerAccount, (string)$ownerAccount);
    if (!$ownerWasChanged) warningEntry('The location at '.$folderPath.' could not be given to '.$ownerAccount.'. '.$ownerNotice);
    // / The account sets its own mode, so a folder that is still root's is reported here too.
    else list ($commandOutput, $modeExitCode) = runAsAccount('chmod 0700 -- '.escapeshellarg($folderPath).' 2>&1', (string)$ownerAccount);
    if ($modeExitCode === 0) $RoleWasApplied = TRUE;
    else if ($ownerWasChanged) warningEntry('The location at '.$folderPath.' could not be made private to '.$ownerAccount.'. '.implode(' ', $commandOutput)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderStatus, $commandOutput, $modeExitCode, $ownerWasChanged, $ownerNotice, $folderPath, $ownerAccount);
  return $RoleWasApplied; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check a folder other software shares, & correct only the folder itself.
// / Accepts the folder & the web server account. Returns TRUE when nothing else can change it.
// / The HRProprietary folder holds every HRProprietary application & whatever else an operator keeps there.
// / It is never walked.
// / It is corrected only when the web server account could change it, which would let that account rename this installation aside & put its own in its place.
// / Only the folder's own owner & write bits change, & only when the folder above it is one only root can change.
function applySharedRole($folderPath, $webAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderIsSafe = FALSE;
  $folderStatus = $webRecord = array();
  $parentIsTrusted = $folderIsTrusted = $webCanWrite = $ownerWasChanged = $modeWasChanged = FALSE;
  $resolvedParent = $resolvedFolder = $trustNotice = $ownerNotice = '';
  clearstatcache(TRUE, $folderPath);
  $folderStatus = @lstat($folderPath);
  if (function_exists('posix_getpwnam')) $webRecord = @posix_getpwnam((string)$webAccount);
  if (!is_array($folderStatus) or ((int)$folderStatus['mode'] & 0170000) !== 0040000) warningEntry('The shared folder at '.$folderPath.' is not a folder & was left alone.');
  else {
    $webCanWrite = ((is_array($webRecord) && (int)$folderStatus['uid'] === (int)$webRecord['uid']) or ((int)$folderStatus['mode'] & 0022) !== 0);
    list ($parentIsTrusted, $resolvedParent, $trustNotice) = pathIsTrustedByRoot(dirname($folderPath));
    if ($webCanWrite && !$parentIsTrusted) warningEntry('The shared folder at '.$folderPath.' can be changed by another account & the folder above it cannot be trusted, so it was left alone. '.$trustNotice);
    // / The mode is changed only once the folder is root's, & only root can rename it, because the folder above it is root's.
    // / Each step is reported as it actually went.
    else if ($webCanWrite) {
      list ($ownerWasChanged, $ownerNotice) = changeOwnerWithoutFollowing($folderPath, 'root', '');
      if (!$ownerWasChanged) warningEntry('The location at '.$folderPath.' could not be given back to root. '.$ownerNotice);
      else $modeWasChanged = @chmod($folderPath, (((int)$folderStatus['mode'] & 07777) & ~0022));
      if ($ownerWasChanged && $modeWasChanged) warningEntry('The shared folder at '.$folderPath.' could be changed by another account. It now belongs to root & only root can write it. Nothing inside it was touched.');
      else if ($ownerWasChanged) warningEntry('The shared folder at '.$folderPath.' now belongs to root, & its group & other write permission could not be removed.'); }
    list ($folderIsTrusted, $resolvedFolder, $trustNotice) = pathIsTrustedByRoot($folderPath);
    if ($folderIsTrusted) $FolderIsSafe = TRUE;
    else warningEntry('The shared folder at '.$folderPath.' still cannot be trusted. '.$trustNotice); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderStatus, $webRecord, $parentIsTrusted, $folderIsTrusted, $webCanWrite, $ownerWasChanged, $modeWasChanged, $ownerNotice, $resolvedParent, $resolvedFolder, $trustNotice, $folderPath, $webAccount);
  return $FolderIsSafe; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the data root to root, as the folder every other data location hangs
// / off. Accepts the folder. Returns TRUE when it belongs to root & nothing else can write it.
// / Root owns it & does not walk it.
// / The data root is root:root & 0755, so every account may traverse it to a folder of its own below, & none but root may change what is in it.
// / The session, cache, log & socket folders below are the web server account's, root's secret & backup folders below are root's, & each is corrected by its own role.
// / This corrects only the root itself.
// / The owner is changed by changeOwnerWithoutFollowing, which never follows a link & refuses unless the folder above the root is one only root can change.
// / So a data location the web server account still owns is taken only where root could hold it.
function applyDataRootRole($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RoleWasApplied = $parentIsTrusted = $ownerWasChanged = $modeWasChanged = $folderIsTrusted = FALSE;
  $folderStatus = array();
  $ownerNotice = $resolvedParent = $resolvedFolder = $trustNotice = '';
  clearstatcache(TRUE, $folderPath);
  $folderStatus = @lstat($folderPath);
  list ($parentIsTrusted, $resolvedParent, $trustNotice) = pathIsTrustedByRoot(dirname($folderPath));
  if (!is_array($folderStatus) or ((int)$folderStatus['mode'] & 0170000) !== 0040000) warningEntry('The data root at '.$folderPath.' is not a folder, & a link is never followed, so it was left alone.');
  // / The folder above the root is checked before anything is changed, so a root refused for
  // / sitting where another account could replace it is left exactly as it was.
  else if (!$parentIsTrusted) warningEntry('The data root at '.$folderPath.' sits where another account could replace it, so it was left alone. '.$trustNotice);
  else {
    list ($ownerWasChanged, $ownerNotice) = changeOwnerWithoutFollowing($folderPath, 'root', 'root');
    if (!$ownerWasChanged) warningEntry('The data root at '.$folderPath.' could not be given back to root. '.$ownerNotice);
    // / The mode is set by name, which is safe because the folder above the root is one only
    // / root can change, so the root cannot be renamed aside between the owner change & this.
    else $modeWasChanged = @chmod($folderPath, 0755);
    if ($ownerWasChanged && !$modeWasChanged) warningEntry('The data root at '.$folderPath.' belongs to root, & its mode could not be set to 0755.');
    list ($folderIsTrusted, $resolvedFolder, $trustNotice) = pathIsTrustedByRoot($folderPath);
    if ($folderIsTrusted) $RoleWasApplied = TRUE;
    else warningEntry('The data root at '.$folderPath.' still cannot be trusted. '.$trustNotice); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderStatus, $parentIsTrusted, $ownerWasChanged, $modeWasChanged, $folderIsTrusted, $ownerNotice, $resolvedParent, $resolvedFolder, $trustNotice, $folderPath);
  return $RoleWasApplied; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the folder an application keeps its secrets in to root, so that only the
// / web server account's group may read what is in it.
// / Accepts the folder & the web server account. Returns TRUE when the folder has its role.
// / Root owns it & does not walk it.
// / The folder is root's, its group is the web server account's & it is 0750, so that account may read what root keeps there & change none of it.
// / No other account may list it.
// / Root writes each secret in it through the kernel, as a new file with the mode that secret needs, so only the folder itself is corrected here.
// / The owner & group are changed by changeOwnerWithoutFollowing, which never follows a link.
// / The mode is set by name, which is safe because the folder above it must be one only root can change, so it cannot be renamed aside in between.
// / A folder whose owner & group cannot both be given is left without its role, & its mode is not touched.
// / The application never reads a secret first from a folder without its role, so a secret that account cannot read is never the one it relies on.
function applySecretRole($folderPath, $webAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RoleWasApplied = $parentIsTrusted = $ownerWasChanged = $modeWasChanged = $folderIsTrusted = FALSE;
  $folderStatus = array();
  $ownerNotice = $resolvedParent = $resolvedFolder = $trustNotice = '';
  clearstatcache(TRUE, $folderPath);
  $folderStatus = @lstat($folderPath);
  list ($parentIsTrusted, $resolvedParent, $trustNotice) = pathIsTrustedByRoot(dirname($folderPath));
  if (!is_array($folderStatus) or ((int)$folderStatus['mode'] & 0170000) !== 0040000) warningEntry('The secrets folder at '.$folderPath.' is not a folder, & a link is never followed, so it was left alone.');
  // / The folder above is checked before anything is changed, so a folder refused for sitting
  // / where another account could replace it is left exactly as it was.
  else if (!$parentIsTrusted) warningEntry('The secrets folder at '.$folderPath.' sits where another account could replace it, so it was left alone. '.$trustNotice);
  else {
    list ($ownerWasChanged, $ownerNotice) = changeOwnerWithoutFollowing($folderPath, 'root', (string)$webAccount);
    if (!$ownerWasChanged) warningEntry($ownerNotice.' The web server account cannot read the secrets in it until it is.');
    else $modeWasChanged = @chmod($folderPath, 0750);
    if ($ownerWasChanged && !$modeWasChanged) warningEntry('The secrets folder at '.$folderPath.' belongs to root, & its mode could not be set to 0750.');
    list ($folderIsTrusted, $resolvedFolder, $trustNotice) = pathIsTrustedByRoot($folderPath);
    if ($ownerWasChanged && $modeWasChanged && $folderIsTrusted) $RoleWasApplied = TRUE;
    else if ($ownerWasChanged && $modeWasChanged) warningEntry('The secrets folder at '.$folderPath.' still cannot be trusted. '.$trustNotice); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderStatus, $parentIsTrusted, $ownerWasChanged, $modeWasChanged, $folderIsTrusted, $ownerNotice, $resolvedParent, $resolvedFolder, $trustNotice, $folderPath, $webAccount);
  return $RoleWasApplied; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a location differs from what its role makes it.
// / Accepts the location, its role, the web server account & the paths a walk leaves out, in that
// / order. Returns TRUE when anything the role would change is not so already.
// / -fp counts the locations it changed by this, so a run that changes nothing says so.
// / A tree a role walks is read by GNU find, which changes nothing, never follows a link & never
// / leaves the filesystem it started on, & stops at the first name that differs. A folder a role
// / does not walk is judged by itself. A role this does not know is taken to differ.
function locationDiffersFromRole($locationPath, $roleName, $webAccount, $prunedPaths) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LocationDiffers = TRUE;
  $folderStatus = $webRecord = $groupRecord = $commandOutput = array();
  $pruneExpression = $prunedPath = $findPrefix = $folderMode = $fileMode = '';
  $commandExitCode = 1;
  $webUid = $webGid = -1;
  $folderPermissions = 0;
  if (function_exists('posix_getpwnam')) $webRecord = @posix_getpwnam((string)$webAccount);
  if (function_exists('posix_getgrnam')) $groupRecord = @posix_getgrnam((string)$webAccount);
  if (is_array($webRecord) && isset($webRecord['uid'])) $webUid = (int)$webRecord['uid'];
  if (is_array($groupRecord) && isset($groupRecord['gid'])) $webGid = (int)$groupRecord['gid'];
  else if (is_array($webRecord) && isset($webRecord['gid'])) $webGid = (int)$webRecord['gid'];
  clearstatcache(TRUE, (string)$locationPath);
  $folderStatus = @lstat((string)$locationPath);
  if (is_array($folderStatus)) $folderPermissions = ((int)$folderStatus['mode'] & 07777);
  if (!is_array($folderStatus)) $LocationDiffers = TRUE;
  else if ($roleName === 'code' or $roleName === 'library' or $roleName === 'root-only') {
    $folderMode = ($roleName === 'root-only') ? '0700' : '0755';
    $fileMode = ($roleName === 'root-only') ? '0600' : '0644';
    $findPrefix = 'PATH=/usr/sbin:/usr/bin:/sbin:/bin find '.escapeshellarg((string)$locationPath).' -xdev';
    // / -path reads a pattern, so a bracket, star or question mark in a real path is escaped.
    foreach ((array)$prunedPaths as $prunedPath) $pruneExpression .= ' -path '.escapeshellarg(addcslashes((string)$prunedPath, '*?[]\\')).' -prune -o';
    // / The walk gives every name but a file with more than one name to root, & sets the mode of
    // / every folder & of every file with one name, so those are what is compared.
    // / This does not use sandboxCommand(), because find reads the owner & mode of the application's own files, which a sandbox would hide.
    exec($findPrefix.$pruneExpression.' \( \( ! \( -type f -links +1 \) \( ! -user 0 -o ! -group 0 \) \) -o \( -type d ! -perm '.$folderMode.' \) -o \( -type f -links 1 ! -perm '.$fileMode.' \) \) -print -quit 2>/dev/null', $commandOutput, $commandExitCode);
    $LocationDiffers = ($commandExitCode !== 0 or count($commandOutput) > 0); }
  else if ($roleName === 'data-root') $LocationDiffers = ((int)$folderStatus['uid'] !== 0 or (int)$folderStatus['gid'] !== 0 or $folderPermissions !== 0755);
  else if ($roleName === 'secret') $LocationDiffers = ((int)$folderStatus['uid'] !== 0 or (int)$folderStatus['gid'] !== $webGid or $folderPermissions !== 0750);
  else if ($roleName === 'web' or $roleName === 'served') $LocationDiffers = ((int)$folderStatus['uid'] !== $webUid or (int)$folderStatus['gid'] !== $webGid or $folderPermissions !== 0700);
  // / A shared folder is changed only where the web server account could change it.
  else if ($roleName === 'shared') $LocationDiffers = ((int)$folderStatus['uid'] === $webUid or ($folderPermissions & 0022) !== 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderStatus, $webRecord, $groupRecord, $commandOutput, $pruneExpression, $prunedPath, $findPrefix, $folderMode, $fileMode, $commandExitCode, $webUid, $webGid, $folderPermissions, $locationPath, $roleName, $webAccount, $prunedPaths);
  return $LocationDiffers; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give every location the application declares the owner & mode its role needs.
// / Accepts the web server account. Must be run as root.
// / Returns whether the pass ran, how many locations it changed & how many were refused.
// / A location that already had what its role gives it is not counted.
// /
// / The contract says what a location is, & this decides what that means.
// / An application names each location by the setting that holds it & gives it a role in $EngineManagedLocations.
// / Every owner & mode is fixed here & nowhere else, so an application cannot ask for one that undoes the rest of this.
// /   code       The installation. root, 0755 & 0644. The web server account reads it.
// /   data-root  The data location itself. root, 0755, & never walked.
// /   secret     The folder secrets are kept in. root, the web server account's group,
// /              0750, & never walked.
// /   web        One folder the web server account owns & writes. 0700, & never walked.
// /   served     A web folder the web server serves to browsers. Its owner & mode are the
// /              web role's, & verifyApacheConfiguration() gives it the rules that hand
// /              every file in it over as an inert download. One that is not inside the
// /              hosted location is refused.
// /   library    A folder root writes & the web server account reads, which no release replaces.
// /              root, 0755 & 0644. The workflows an administrator installs.
// /   root-only  root alone, 0700 & 0600. The previous installation kept for an operator.
// /   shared     A folder other software shares. Checked, never walked.
// / The data root comes before the installation, which sits inside it as Application, & before the secret role.
// / The folder above each must be root's before root walks it or sets its mode by name.
// /
// / It keeps two rules.
// / Root runs nothing the web server account can change, & root never works by name inside a folder the web server account can change.
// / See Documentation/ABOUT_MANAGED_LOCATIONS.txt.
// /
// / The installation is the one that is running.
// / A code location is accepted only when it is the folder this Engine is running from, so a wrong setting cannot hand some other tree to root.
// / It is never the filesystem root, a system folder, a shared folder or the folder above one.
// / A location with another role inside it is left out of the walk, & so is a path the contract names in $EngineRetiredPaths, which is taken away once the rest is root's.
function correctManagedLocations($webAccount) {
  // / Set variables.
  global $EngineManagedLocations, $RunningAsRoot, $Lol, $EnableMemoryProtection;
  $CorrectionRan = FALSE;
  $LocationsCorrected = $LocationsRefused = 0;
  $roleOrder = array('shared', 'data-root', 'code', 'library', 'secret', 'root-only', 'web', 'served');
  $locationRoles = $resolvedLocations = $prunedPaths = $sharedPaths = $otherLocation = $seenLocations = $servedPaths = $retiredPaths = array();
  $settingName = $locationRole = $roleName = $locationPath = $runningInstall = $configuredPath = $holdNotice = $retiredPath = '';
  $roleWasApplied = $treeIsHeld = $retiredPathsAreGone = $locationDiffered = FALSE;
  if (!$RunningAsRoot) warningEntry('Managed locations can only be corrected by root, so nothing was changed.');
  else if (!isset($EngineManagedLocations) or !is_array($EngineManagedLocations)) warningEntry('The contract declares no managed locations in $EngineManagedLocations, so nothing was corrected.');
  else {
    $CorrectionRan = TRUE;
    $runningInstall = (string)@realpath(dirname(__DIR__, 3));
    // / A served location is given its role only where it is served. classifyServedLocations() says where.
    $servedPaths = servedLocations();
    // / Every declared location is resolved once. A setting that is empty or names nothing
    // / that exists is skipped in silence, because a location may not be created yet.
    // / A location is acted on by the path configured, never by where a link leads.
    // / The web server account can put a link where a location inside one of its folders was, so a location whose path leads anywhere but itself is refused & named.
    foreach ($EngineManagedLocations as $settingName => $locationRole) {
      if (!in_array($locationRole, $roleOrder, TRUE)) {
        warningEntry('The managed location '.$settingName.' declares the role '.$locationRole.', which the Engine does not have. It was left alone.');
        $LocationsRefused++;
        continue; }
      $configuredPath = (isset($GLOBALS[$settingName]) && is_string($GLOBALS[$settingName])) ? rtrim((string)$GLOBALS[$settingName], DIRECTORY_SEPARATOR) : '';
      $locationPath = ($configuredPath === '') ? '' : (string)@realpath($configuredPath);
      // / Two settings that name the same folder with the same role, as $HomeLoc & $ConvertLoc
      // / do by default, are the same location & are corrected once.
      if ($locationPath === '' or in_array($locationPath.'|'.$locationRole, $seenLocations, TRUE)) continue;
      $seenLocations[] = $locationPath.'|'.$locationRole;
      if ($locationPath !== $configuredPath) {
        print('  '.str_pad('REFUSED', 12).$configuredPath.' leads to '.$locationPath.'. Set '.$settingName.' to the real path.'.$Lol);
        warningEntry('The managed location '.$settingName.' is '.$configuredPath.', which leads to '.$locationPath.'. A link is never followed, so it was refused.');
        $LocationsRefused++;
        continue; }
      $resolvedLocations[] = array($locationPath, $locationRole, $settingName); }
    // / A shared folder & the folder above it are never walked by root, whatever else names them.
    foreach ($resolvedLocations as $locationRoles) {
      if ($locationRoles[1] !== 'shared') continue;
      $sharedPaths[] = $locationRoles[0];
      $sharedPaths[] = dirname($locationRoles[0]); }
    foreach ($roleOrder as $roleName) {
      foreach ($resolvedLocations as $locationRoles) {
        if ($locationRoles[1] !== $roleName) continue;
        $locationPath = $locationRoles[0];
        $roleWasApplied = FALSE;
        // / Nothing walked by root may resolve to a system folder or a folder other software shares.
        if (($roleName === 'code' or $roleName === 'library' or $roleName === 'root-only') && (!pathIsSafeToModifyRecursively($locationPath) or in_array($locationPath, $sharedPaths, TRUE))) {
          print('  '.str_pad('REFUSED', 12).$locationPath.' is a system or shared folder & will not be changed recursively.'.$Lol);
          warningEntry('The managed location '.$locationRoles[2].' resolved to a system or shared folder & was refused: '.$locationPath);
          $LocationsRefused++;
          continue; }
        if ($roleName === 'served' && !in_array($locationPath, $servedPaths, TRUE)) {
          print('  '.str_pad('REFUSED', 12).$locationPath.' has the served role & is not inside the hosted location, so it is not served.'.$Lol);
          warningEntry('The managed location '.$locationRoles[2].' at '.$locationPath.' has the served role & is not inside the hosted location, so it was refused. Nothing is written for it & its exposure is not tested.');
          $LocationsRefused++;
          continue; }
        if ($roleName === 'code' && $locationPath !== $runningInstall) {
          print('  '.str_pad('REFUSED', 12).$locationPath.' is not the installation that is running, '.$runningInstall.'.'.$Lol);
          warningEntry('The managed location '.$locationRoles[2].' is '.$locationPath.', which is not the installation that is running, '.$runningInstall.'. It was refused.');
          $LocationsRefused++;
          continue; }
        // / Root walks a code or root-only tree, so the tree must be one nothing else can replace partway through, which means every folder above it is root's.
        // / The shared & data-root roles run first, so an installation whose folder was given away has it back by now.
        if ($roleName === 'code' or $roleName === 'library' or $roleName === 'root-only') list ($treeIsHeld, $holdNotice) = folderIsHeldForRoot($locationPath);
        // / A root-only tree that is not held is skipped & left as it is, because root keeps nothing & walks nothing where another account could replace it.
        // / That is not a fault in any location, so --setup goes on, & the updater keeps no backup there.
        if ($roleName === 'root-only' && !$treeIsHeld) {
          print('  '.str_pad('SKIPPED', 12).$locationPath.' could be replaced by another account. Left as it is. '.$holdNotice.$Lol);
          warningEntry('The managed location '.$locationRoles[2].' at '.$locationPath.' could be replaced by another account, so root did not walk it & keeps nothing there. '.$holdNotice);
          continue; }
        if (($roleName === 'code' or $roleName === 'library') && !$treeIsHeld) {
          print('  '.str_pad('REFUSED', 12).$locationPath.' could be replaced by another account & was not walked. '.$holdNotice.$Lol);
          warningEntry('The managed location '.$locationRoles[2].' at '.$locationPath.' could be replaced by another account, so root did not walk it. '.$holdNotice);
          $LocationsRefused++;
          continue; }
        // / Whether anything is about to change is read first, because once the role is given it is too late.
        $locationDiffered = ($roleName === 'code') ? FALSE : locationDiffersFromRole($locationPath, $roleName, $webAccount, array());
        if ($roleName === 'shared') $roleWasApplied = applySharedRole($locationPath, $webAccount);
        else if ($roleName === 'data-root') $roleWasApplied = applyDataRootRole($locationPath);
        else if ($roleName === 'secret') $roleWasApplied = applySecretRole($locationPath, $webAccount);
        else if ($roleName === 'code') {
          // / Every other declared location inside the installation keeps its own role.
          $prunedPaths = array();
          foreach ($resolvedLocations as $otherLocation) {
            if ($otherLocation[0] !== $locationPath && strpos($otherLocation[0].DIRECTORY_SEPARATOR, $locationPath.DIRECTORY_SEPARATOR) === 0) $prunedPaths[] = $otherLocation[0]; }
          // / What no release ships is left out of the walk, & is taken away once the rest is root's.
          // / Walking it first would spend the time on a tree about to go, & a tree an earlier build left can hold links & files with more than one name.
          $retiredPaths = retiredPathsIn($locationPath);
          foreach ($retiredPaths as $retiredPath) $prunedPaths[] = $retiredPath;
          // / A path no release ships is about to be taken away, which is a change too.
          $locationDiffered = locationDiffersFromRole($locationPath, $roleName, $webAccount, $prunedPaths);
          foreach ($retiredPaths as $retiredPath) if (file_exists($retiredPath) or is_link($retiredPath)) $locationDiffered = TRUE;
          $roleWasApplied = applyCodeRole($locationPath, $prunedPaths);
          $retiredPathsAreGone = removeRetiredPaths($retiredPaths);
          // / An installation still holding one is not root's alone, so the location is incomplete.
          if (!$retiredPathsAreGone) $roleWasApplied = FALSE; }
        // / A library is walked as the installation is, with nothing inside it holding another role.
        else if ($roleName === 'library') $roleWasApplied = applyCodeRole($locationPath, array());
        else if ($roleName === 'root-only') $roleWasApplied = applyRootOnlyRole($locationPath);
        // / A served location is owned & moded exactly as a web one. What makes it served is the
        // / Apache configuration, which is written from the same contract.
        else $roleWasApplied = applyWebRole($locationPath, $webAccount);
        if (!$roleWasApplied) $LocationsRefused++;
        else if ($locationDiffered) $LocationsCorrected++; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $roleOrder, $locationRoles, $resolvedLocations, $prunedPaths, $sharedPaths, $otherLocation, $seenLocations, $servedPaths, $retiredPaths, $settingName, $locationRole, $roleName, $locationPath, $runningInstall, $configuredPath, $holdNotice, $retiredPath, $roleWasApplied, $treeIsHeld, $retiredPathsAreGone, $locationDiffered, $webAccount);
  return array($CorrectionRan, $LocationsCorrected, $LocationsRefused); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read one half of the configuration template into what comes before its sections, its sections & what comes after them.
// / Accepts the template. Returns whether it was read & what it holds, as Preamble, Sections & Trailing, in that order.
// / Only what follows the template's COPY FROM HERE marker is read, because what precedes it explains the template & is never copied.
// / A section opens with a separator & a header of three dashes either side of its name, & closes at the next separator.
// / Each section keeps the line after its header apart from its settings as Lead, so the two halves of one section join under one header.
// / The blank lines between sections are not kept, because the file written puts one between every two.
function readConfigTemplate($templatePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TemplateWasRead = FALSE;
  $TemplateParts = array('Preamble' => array(), 'Sections' => array(), 'Trailing' => array());
  $templateText = $sectionName = '';
  $templateLines = $headerMatch = array();
  $markerPosition = FALSE;
  $lineIndex = $lineCount = $closingIndex = 0;
  $sectionSeparator = '// / ------------------------------';
  $templateText = (string)@file_get_contents((string)$templatePath);
  if ($templateText !== '') {
    $TemplateWasRead = TRUE;
    $markerPosition = strpos($templateText, '// / Copy from here down.');
    if ($markerPosition !== FALSE) $templateText = substr($templateText, $markerPosition + strlen('// / Copy from here down.') + 1);
    $templateLines = explode("\n", str_replace("\r\n", "\n", $templateText));
    $lineCount = count($templateLines);
    while ($lineIndex < $lineCount) {
      // / A header is preceded by the separator that opens its section, which is the section's & not the preamble's.
      if (preg_match('/^\/\/ \/ ---([A-Za-z][A-Za-z0-9 &]*)---\s*$/', $templateLines[$lineIndex], $headerMatch) && $lineIndex > 0 && $templateLines[$lineIndex - 1] === $sectionSeparator) {
        if (empty($TemplateParts['Sections'])) array_pop($TemplateParts['Preamble']);
        $sectionName = trim($headerMatch[1]);
        $closingIndex = $lineIndex + 2;
        while ($closingIndex < $lineCount && $templateLines[$closingIndex] !== $sectionSeparator) $closingIndex++;
        $TemplateParts['Sections'][$sectionName] = array('Lead' => (string)($templateLines[$lineIndex + 1] ?? '// /'), 'Body' => array_slice($templateLines, $lineIndex + 2, $closingIndex - $lineIndex - 2));
        // / Whatever follows the last section is the trailing part, & is found once no header follows.
        $TemplateParts['Trailing'] = array();
        $lineIndex = $closingIndex + 1;
        continue; }
      if (empty($TemplateParts['Sections'])) $TemplateParts['Preamble'][] = $templateLines[$lineIndex];
      else $TemplateParts['Trailing'][] = $templateLines[$lineIndex];
      $lineIndex++; }
    // / A trailing part that only separates two sections is not trailing, & the lines between them are not kept.
    while (!empty($TemplateParts['Trailing']) && trim((string)end($TemplateParts['Trailing'])) === '') array_pop($TemplateParts['Trailing']);
    while (!empty($TemplateParts['Trailing']) && trim((string)reset($TemplateParts['Trailing'])) === '') array_shift($TemplateParts['Trailing']); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $templateText, $sectionName, $templateLines, $headerMatch, $markerPosition, $lineIndex, $lineCount, $closingIndex, $sectionSeparator, $templatePath);
  return array($TemplateWasRead, $TemplateParts); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the Engine's settings the defaults an application gives them.
// / Accepts the lines of one section of the Engine's half of the template & the defaults, keyed by setting, in that order.
// / Returns the lines, with each setting the defaults name assigned its default instead.
// / An assignment may run across several lines, as an array does, & the whole of it is replaced by one line.
// / It ends at the first line ending in a semicolon, which is how every template writes one.
// / A default is a value written as config.php writes it, so a string carries its quotes.
function applySettingDefaults($sectionLines, $settingDefaults) {
  // / Set variables.
  global $EnableMemoryProtection;
  $DefaultedLines = array();
  $orderedLines = $assignmentMatch = array();
  $lineIndex = $lineCount = $closingIndex = 0;
  $orderedLines = array_values((array)$sectionLines);
  $lineCount = count($orderedLines);
  while ($lineIndex < $lineCount) {
    if (is_array($settingDefaults) && preg_match('/^\$([A-Za-z_][A-Za-z0-9_]*)(\s*=\s*)/', (string)$orderedLines[$lineIndex], $assignmentMatch) && isset($settingDefaults[$assignmentMatch[1]])) {
      $closingIndex = $lineIndex;
      while ($closingIndex < $lineCount - 1 && preg_match('/;\s*$/', (string)$orderedLines[$closingIndex]) !== 1) $closingIndex++;
      $DefaultedLines[] = '$'.$assignmentMatch[1].$assignmentMatch[2].trim((string)$settingDefaults[$assignmentMatch[1]]).';';
      $lineIndex = $closingIndex + 1;
      continue; }
    $DefaultedLines[] = (string)$orderedLines[$lineIndex];
    $lineIndex++; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $orderedLines, $assignmentMatch, $lineIndex, $lineCount, $closingIndex, $sectionLines, $settingDefaults);
  return $DefaultedLines; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write the text of config.php from the two halves of the configuration template.
// / Accepts what readConfigTemplate() read of the Engine's half & of the application's, & the defaults the application gives the Engine's settings, in that order.
// / Returns the text.
// / The application's half supplies what comes before the first section, the header & the guard a config.php opens with, & $ConfigVersion.
// / Each section the two share is written once, under one header, with the Engine's settings first, because a setting of the
// / application's may be an expression of one of the Engine's, as a folder is of the data location.
// / The Engine's sections come in the Engine's order, & a section only the application has follows them in its own.
// / A default the application gives one of the Engine's settings replaces the Engine's value as it is written, & applySettingDefaults() says how.
// / A default named for a setting of the application's is not applied, here or in a reset, & check thirteen reports it.
function composeConfigFile($engineParts, $applicationParts, $settingDefaults) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfigText = '';
  $configLines = $sectionNames = $engineBody = $applicationBody = array();
  $sectionName = $sectionLead = '';
  $sectionSeparator = '// / ------------------------------';
  $configLines = array_merge(array('<?php'), (array)$applicationParts['Preamble']);
  while (!empty($configLines) && trim((string)end($configLines)) === '') array_pop($configLines);
  $sectionNames = array_unique(array_merge(array_keys((array)$engineParts['Sections']), array_keys((array)$applicationParts['Sections'])));
  foreach ($sectionNames as $sectionName) {
    $engineBody = isset($engineParts['Sections'][$sectionName]) ? (array)$engineParts['Sections'][$sectionName]['Body'] : array();
    $applicationBody = isset($applicationParts['Sections'][$sectionName]) ? (array)$applicationParts['Sections'][$sectionName]['Body'] : array();
    $sectionLead = isset($engineParts['Sections'][$sectionName]) ? (string)$engineParts['Sections'][$sectionName]['Lead'] : (string)$applicationParts['Sections'][$sectionName]['Lead'];
    while (!empty($engineBody) && trim((string)end($engineBody)) === '') array_pop($engineBody);
    while (!empty($applicationBody) && trim((string)end($applicationBody)) === '') array_pop($applicationBody);
    $engineBody = applySettingDefaults($engineBody, $settingDefaults);
    $configLines[] = '';
    $configLines[] = $sectionSeparator;
    $configLines[] = '// / ---'.$sectionName.'---';
    $configLines[] = $sectionLead;
    $configLines = array_merge($configLines, $engineBody, $applicationBody);
    $configLines[] = $sectionSeparator; }
  $configLines = array_merge($configLines, (array)$applicationParts['Trailing']);
  $ConfigText = implode(PHP_EOL, $configLines).PHP_EOL;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $configLines, $sectionNames, $engineBody, $applicationBody, $sectionName, $sectionLead, $sectionSeparator, $engineParts, $applicationParts, $settingDefaults);
  return $ConfigText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a config.php is the one a release ships, unchanged, from HRConvert2 v4.5.1.
// / Accepts the file & the root of the release's tree, in that order. Returns TRUE where the file is the defaults that generateConfigFile() writes
// / from the two halves of the configuration template in the tree, to the byte. A file somebody changed is not, & nor is any file of a release
// / that ships another.
function configIsTheReleases($configPath, $treePath) {
  // / Set variables.
  global $EngineSettingDefaults, $EnableMemoryProtection;
  $ConfigIsUnchanged = $engineWasRead = $applicationWasRead = $configWasRead = FALSE;
  $engineTemplate = $applicationTemplate = $configText = $readNotice = '';
  $engineParts = $applicationParts = array();
  list ($engineTemplate, $applicationTemplate) = configurationTemplatePaths($treePath);
  list ($engineWasRead, $engineParts) = readConfigTemplate($engineTemplate);
  list ($applicationWasRead, $applicationParts) = readConfigTemplate($applicationTemplate);
  list ($configWasRead, $configText, $readNotice) = readFileWithoutFollowing((string)$configPath, 16777216);
  if ($engineWasRead && $applicationWasRead && $configWasRead) $ConfigIsUnchanged = ($configText === composeConfigFile($engineParts, $applicationParts, (isset($EngineSettingDefaults) && is_array($EngineSettingDefaults)) ? $EngineSettingDefaults : array()));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $engineWasRead, $applicationWasRead, $configWasRead, $engineTemplate, $applicationTemplate, $configText, $readNotice, $engineParts, $applicationParts, $configPath, $treePath);
  return $ConfigIsUnchanged; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a complete configuration file from the two halves of the configuration template.
// / Accepts the path to write. Returns whether it was written & how many settings it holds.
// /
// / An installation that has lost its config.php, or never had one, gets a working default here rather than a download.
// / It is PHP rather than a build script in another language, so deleting config.php & running --config --repair is enough.
// / It writes defaults & knows nothing of any existing file, because merging what an administrator set is what repair does for a file that exists.
// / The templates keep every expression as source, so $LogDir stays $ConvertLoc with a suffix & the two still move together.
// / The templates are copied, not rebuilt from a description of themselves.
// / Each is already a real config.php at defaults, & rebuilding one from a model would be a translation where the two can disagree.
// / Their paths are the kernel's to give, in configurationTemplatePaths(), because the kernel reads the same two for the names config.php must hold.
// / The application gives the Engine's settings any default of its own in its contract, as $EngineSettingDefaults.
function generateConfigFile($configPath) {
  // / Set variables.
  global $InstLoc, $EngineSettingDefaults, $EnableMemoryProtection;
  $FileWasWritten = FALSE;
  $SettingsWritten = 0;
  $engineTemplate = $applicationTemplate = $configText = '';
  $engineWasRead = $applicationWasRead = FALSE;
  $engineParts = $applicationParts = $matchedSettings = array();
  list ($engineTemplate, $applicationTemplate) = configurationTemplatePaths($InstLoc);
  list ($engineWasRead, $engineParts) = readConfigTemplate($engineTemplate);
  list ($applicationWasRead, $applicationParts) = readConfigTemplate($applicationTemplate);
  if (!$engineWasRead) errorEntry('The configuration template at '.$engineTemplate.' is missing or unreadable!', 28004, FALSE);
  else if (!$applicationWasRead) errorEntry('The configuration template at '.$applicationTemplate.' is missing or unreadable!', 28004, FALSE);
  else {
    $configText = composeConfigFile($engineParts, $applicationParts, (isset($EngineSettingDefaults) && is_array($EngineSettingDefaults)) ? $EngineSettingDefaults : array());
    preg_match_all('/^\$([A-Za-z_][A-Za-z0-9_]*)\s*=/m', $configText, $matchedSettings);
    $SettingsWritten = isset($matchedSettings[1]) ? count($matchedSettings[1]) : 0;
    // / The same staged write every configuration change uses, so a file that would not
    // / parse never reaches the path an installation loads.
    $FileWasWritten = writeConfigFile($configPath, $configText);
    if ($FileWasWritten) logEntry('A configuration holding '.$SettingsWritten.' setting(s) was written from '.$engineTemplate.' & '.$applicationTemplate.'.');
    else errorEntry('A configuration file could not be written to '.$configPath.'!', 28002, FALSE); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $engineTemplate, $applicationTemplate, $configText, $engineWasRead, $applicationWasRead, $engineParts, $applicationParts, $matchedSettings, $configPath);
  return array($FileWasWritten, $SettingsWritten); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide what a repair leaves missing & whether it raises the configuration's version stamp.
// / Accepts the configuration model, the detected sections, the settings the repair adds & the stamp the file carries, in that order.
// / Returns the settings the repair cannot add, whether the stamp is raised & the change that raises it, in that order.
// / A repair adds a setting only into a section the file has, & only one the model holds a default for.
// / Every section is looked at, one this utility only displays included, from v4.2.5, so a setting missing from one is named & the stamp kept.
// / The stamp names the release in which the file last gained or lost a setting.
// / A repair that leaves every modelled setting in the file brings it to the version the core requires, so the stamp says so.
// / A file the repair cannot complete keeps its stamp, because it still lacks what the core requires.
// / A stamp at or above the requirement is never touched, so a file from a newer release is never lowered.
function planConfigRepairOutcome($configModel, $detectedSections, $addedSettings, $detectedConfigVersion) {
  // / Set variables.
  global $RequiredConfigVersion, $EnableMemoryProtection;
  $SettingsLeftMissing = $StampChange = array();
  $StampIsRaised = FALSE;
  $valueIsValid = FALSE;
  $sectionName = $variableName = $foundSection = $stampSection = $formattedValue = '';
  $sectionModel = $variableModel = $foundRecord = $stampRecord = array();
  foreach ($configModel as $sectionName => $sectionModel) {
    foreach ($sectionModel['Variables'] as $variableName => $variableModel) {
      list ($foundSection, $foundRecord) = findConfigVariable($detectedSections, $variableName);
      if ($foundSection === '' && !isset($addedSettings[$variableName])) $SettingsLeftMissing[] = $variableName; } }
  list ($stampSection, $stampRecord) = findConfigVariable($detectedSections, 'ConfigVersion');
  if (empty($SettingsLeftMissing) && $stampSection !== '' && !compareVersionMinimum($detectedConfigVersion, (string)$RequiredConfigVersion)) {
    list ($valueIsValid, $formattedValue) = formatConfigValue('version', 'v'.ltrim((string)$RequiredConfigVersion, 'vV'));
    if ($valueIsValid) {
      $StampIsRaised = TRUE;
      $StampChange = array('Section' => $stampSection, 'Value' => $formattedValue, 'Record' => $stampRecord); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $valueIsValid, $sectionName, $variableName, $foundSection, $stampSection, $formattedValue, $sectionModel, $variableModel, $foundRecord, $stampRecord, $configModel, $detectedSections, $addedSettings, $detectedConfigVersion);
  return array($SettingsLeftMissing, $StampIsRaised, $StampChange); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run the configuration utility.
// / Accepts the supplied path, the mode, the target of that mode & a confirmation boolean.
// / Returns TRUE when the utility completed without refusing.
// / Modes are interactive, view, reset-all, reset-section, reset-variable, repair & backup.
// / Every mode except backup requires root.
// / A backup is permitted to any account whose destination it can write, because taking a copy damages nothing.
// / Nothing is written if any section failed validation, because a file that cannot be parsed correctly cannot be edited safely.
// / With no path a release works on its own config.php, as it did, & one that is not installed says which settings are in force, from HRConvert2 v4.5.1,
// / because installing it keeps those.
function runConfigUtility($suppliedPath, $utilityMode, $modeTarget, $operatorConfirmed) {
  // / Set variables.
  global $RunningAsRoot, $CurrentUser, $Lol, $RequiredConfigVersion, $EnableMemoryProtection, $InstLoc, $InstalledConfigFile, $DirSep;
  $generatedOk = FALSE;
  $generatedCount = 0;
  $UtilityCompleted = FALSE;
  $configTarget = $detectedConfigVersion = $sectionName = $variableName = $operatorChoice = '';
  $configModel = $detectedSections = $validationFindings = $dependencyFindings = $engineFindings = $pendingChanges = array();
  $sectionModel = $variableModel = $finding = array();
  $targetWasResolved = $parseSucceeded = $configIsAuthentic = $sectionsAreTrusted = $configIsCoherent = FALSE;
  $valueIsValid = $changesWereApplied = $stampIsRaised = $byHandRefused = FALSE;
  $formattedValue = '';
  $changesApplied = 0;
  $stampChange = $settingsLeftMissing = array();
  $conflictLines = $inertLines = $repeatedSettings = array();
  list ($targetWasResolved, $configTarget) = resolveConfigTarget($suppliedPath);
  // / A missing file is every setting missing, so repair is the mode that answers it, with a working default.
  // / Any other mode has nothing to work on & says so.
  // / So an operator who deleted config.php gets it back with the tool they already have.
  if (!$targetWasResolved && $utilityMode === 'repair' && $RunningAsRoot) {
    print($Lol.'No config.php was found. Writing the defaults from the template.'.$Lol);
    list ($generatedOk, $generatedCount) = generateConfigFile($suppliedPath !== '' ? $suppliedPath : $InstLoc.$DirSep.'Resources'.$DirSep.'config.php');
    if ($generatedOk) {
      $UtilityCompleted = TRUE;
      print($Lol.'Wrote '.$generatedCount.' setting(s), all defaults. Change them with --config.'.$Lol.$Lol); }
    else print($Lol.'A configuration file could not be written. See the log.'.$Lol.$Lol); }
  else if (!$targetWasResolved) print($Lol.'No configuration file could be resolved. Nothing was done.'.$Lol.$Lol);
  // / A backup damages nothing, so it is the one mode a standard user may run.
  else if ($utilityMode === 'backup') {
    if (backupConfigFile($configTarget, $modeTarget)) {
      $UtilityCompleted = TRUE;
      print($Lol.'Backed up '.$configTarget.$Lol.'        to '.$modeTarget.$Lol.$Lol); }
    else print($Lol.'The backup did not complete. See the log.'.$Lol.$Lol); }
  else if (!$RunningAsRoot) {
    print($Lol.'The configuration utility must be run as root.'.$Lol);
    print('You are running as '.($CurrentUser === '' ? 'an unidentified user' : $CurrentUser).'.'.$Lol);
    print($Lol.'  sudo php '.engineApplicationEntryPoint().' --config'.$Lol);
    print($Lol.'A backup may be taken by any account that can write the destination.'.$Lol);
    print('  php '.engineApplicationEntryPoint().' --config --backup=/tmp/config.php.bak'.$Lol.$Lol); }
  else {
    // / Every setting that depends on another carries a Needs text, so a section shown alone can say what it needs.
    $configModel = describeConfigDependencies(collectConfigModel());
    list ($parseSucceeded, $detectedSections) = parseConfigFile($configTarget);
    if (!$parseSucceeded) print($Lol.'The configuration file could not be parsed. Nothing was done.'.$Lol.$Lol);
    else {
      list ($configIsAuthentic, $detectedConfigVersion) = verifyConfigAuthenticity($detectedSections);
      if (!$configIsAuthentic) print($Lol.$configTarget.$Lol.'does not declare a $ConfigVersion & is not an '.engineApplicationName().' configuration file.'.$Lol.'Nothing was done.'.$Lol.$Lol);
      else {
        print($Lol.engineApplicationName().' Configuration Utility'.$Lol);
        print('File      '.$configTarget.$Lol);
        if ((string)$suppliedPath === '' && isset($InstalledConfigFile) && (string)$InstalledConfigFile !== '') print('NOTE      This release is not installed. The settings in force are in '.$InstalledConfigFile.', & installing it keeps those.'.$Lol);
        print('Reports   v'.ltrim($detectedConfigVersion, 'vV').$Lol);
        print('Core needs v'.ltrim((string)$RequiredConfigVersion, 'vV').$Lol);
        // / The version is reported & never enforced. An out of date file is exactly the
        // / file an administrator has opened this utility to fix.
        // / It is a minimum, compared by number, so a stamp from a newer release is not warned about.
        if (!compareVersionMinimum($detectedConfigVersion, (string)$RequiredConfigVersion)) print('WARNING   This configuration is older than the core requires.'.$Lol);
        list ($sectionsAreTrusted, $validationFindings) = validateConfigSections($configModel, $detectedSections);
        print($Lol.'Sections'.$Lol);
        foreach ($validationFindings as $finding) print('  '.str_pad($finding['Status'], 13).str_pad($finding['Section'], 36).$finding['Detail'].$Lol);
        // / A setting set twice is named, from v5.1.8, because PHP takes the last & the other reads as though it counted.
        $repeatedSettings = describeRepeatedSettings($detectedSections);
        if (!empty($repeatedSettings)) print($Lol.'Settings set more than once'.$Lol.'  '.implode($Lol.'  ', $repeatedSettings).$Lol);
        list ($configIsCoherent, $dependencyFindings) = validateConfigDependencies($configModel, $detectedSections);
        // / What the Engine's own state makes of the file is printed with what one setting says of another, as accounts without email are.
        $engineFindings = findEngineConfigContradictions($detectedSections);
        if (!empty($engineFindings)) list ($configIsCoherent, $dependencyFindings) = array(FALSE, array_merge($dependencyFindings, $engineFindings));
        // / A contradiction is printed first & apart, because it changes what the application does, & a setting with no effect changes nothing.
        if (!$configIsCoherent) {
          foreach ($dependencyFindings as $finding) {
            if (isset($finding['Kind']) && $finding['Kind'] === 'conflict') $conflictLines[] = '  '.$finding['Detail'];
            else $inertLines[] = '  '.$finding['Detail']; }
          if (!empty($conflictLines)) print($Lol.'Settings that contradict each other'.$Lol.implode($Lol, $conflictLines).$Lol);
          if (!empty($inertLines)) print($Lol.'Settings with no effect'.$Lol.implode($Lol, $inertLines).$Lol); }
        if (!$sectionsAreTrusted) {
          print($Lol.'ONE OR MORE SECTIONS FAILED VALIDATION.'.$Lol);
          print('This file does not have the expected shape. Nothing was written.'.$Lol);
          print('Edit it by hand, or restore a backup.'.$Lol.$Lol); }
        else {
          // / Every mode below writes. Each one collects a change set & applies it once.
          if ($utilityMode === 'view') {
            foreach ($configModel as $sectionName => $sectionModel) {
              if (isset($detectedSections[$sectionName])) showConfigSection($sectionName, $sectionModel, $detectedSections[$sectionName]['Variables']); }
            print($Lol);
            $UtilityCompleted = TRUE; }
          else if ($utilityMode === 'reset-all' or $utilityMode === 'reset-section' or $utilityMode === 'repair') {
            foreach ($configModel as $sectionName => $sectionModel) {
              // / A section this utility only displays is never reset, & a repair adds to it all the same, from v4.2.5, because adding
              // / a missing setting changes no value already there. Each format list v4.2.5 added is in such a section.
              // / A section the file does not hold is added by a repair too, from v5.0.0, because appendConfigAssignment() gives it its
              // / header, & a release that adds a section would otherwise leave every older file unable to start until it was edited by hand.
              if ((!$sectionModel['Writable'] && $utilityMode !== 'repair') or (!isset($detectedSections[$sectionName]) && $utilityMode !== 'repair')) continue;
              if ($utilityMode === 'reset-section' && strtolower($sectionName) !== strtolower((string)$modeTarget)) continue;
              foreach ($sectionModel['Variables'] as $variableName => $variableModel) {
                if ((string)$variableModel['Default'] === '') continue;
                // / A setting changed only by hand is never reset, from v5.1.0, & a repair still adds it where it is missing.
                if ($utilityMode !== 'repair' && configVariableIsByHand($variableModel)) continue;
                // / A repair touches only what is absent or unreadable, & a reset touches everything.
                // / Adding what is missing is the point of a repair, so a coherent file crosses a release that added a required setting without one existing value changing.
                // / Presence is looked for across the whole file, so a setting an administrator moved, or one filed under another heading, is present either way.
                // / Appending a second copy of such a setting is not a repair.
                list ($foundSection, $foundRecord) = findConfigVariable($detectedSections, $variableName);
                if ($utilityMode === 'repair' && $foundSection !== '') continue;
                if ($utilityMode !== 'repair' && $foundSection === '') continue;
                list ($valueIsValid, $formattedValue) = formatConfigValue($variableModel['Type'], $variableModel['Default']);
                // / A repair reaches here for a setting the file does NOT contain, so there
                // / is no record to attach & an empty one is passed instead.
                // / Reading it unconditionally raised an undefined key warning naming the
                // / very setting that was missing, which read like a fault in the utility
                // / rather than the thing it had correctly found.
                // / applyConfigChanges treats an empty record as a setting to ADD.
                if ($valueIsValid) $pendingChanges[$variableName] = array('Section' => $sectionName, 'Value' => $formattedValue, 'Record' => $foundRecord, 'IsReset' => ($utilityMode !== 'repair')); } }
            // / A repair that completes the file raises its stamp too, & one that cannot names what it leaves missing, as planConfigRepairOutcome() decides.
            if ($utilityMode === 'repair') list ($settingsLeftMissing, $stampIsRaised, $stampChange) = planConfigRepairOutcome($configModel, $detectedSections, $pendingChanges, $detectedConfigVersion);
            // / The core refuses to run until every one of them is in the file, so each is named.
            if (!empty($settingsLeftMissing)) print($Lol.count($settingsLeftMissing).' setting(s) cannot be added, because config.php has no section for them or this release holds no default.'.$Lol.'  $'.implode($Lol.'  $', $settingsLeftMissing).$Lol);
            if ($utilityMode === 'reset-section' && empty($pendingChanges)) print($Lol.'No writable section named '.$modeTarget.' was found. Nothing was done.'.$Lol.$Lol);
            // / A repair with nothing to add & no stamp to raise has nothing left to do, or nothing it can do, & says which.
            else if ($utilityMode === 'repair' && empty($pendingChanges) && !$stampIsRaised) {
              if (!empty($settingsLeftMissing)) print($Lol.'Nothing was written.'.$Lol.$Lol);
              else {
                print($Lol.'Every setting is present. Nothing was written.'.$Lol.$Lol);
                $UtilityCompleted = TRUE; } }
            else if (!$operatorConfirmed) {
              // / A repair ADDS & a reset REWRITES, & the prompt says which. An operator asked to
              // / confirm a rewrite of a setting that is not in the file has been told the wrong
              // / thing about what is going to happen to their configuration.
              // / The names are listed, because a count on its own does not let anybody decide.
              // / The stamp is the one existing value a repair changes, & the prompt names it.
              if ($utilityMode === 'repair' && empty($pendingChanges)) print($Lol.'Every setting is present in '.$configTarget.'.'.$Lol);
              else print($Lol.'This will '.($utilityMode === 'repair' ? 'ADD ' : 'rewrite ').count($pendingChanges).' setting(s) in '.$configTarget.'.'.$Lol);
              foreach ($pendingChanges as $changeName => $changeRecord) print('  $'.$changeName.' = '.$changeRecord['Value'].$Lol);
              if ($stampIsRaised) print('The version stamp moves from v'.ltrim($detectedConfigVersion, 'vV').' to v'.ltrim((string)$RequiredConfigVersion, 'vV').'.'.$Lol);
              print($Lol.($utilityMode !== 'repair' ? 'A backup is written first.' : ($stampIsRaised ? 'No other value is changed. A backup is written first.' : 'No existing value is changed. A backup is written first.')).$Lol);
              $operatorChoice = promptOperator('Type YES to continue. Anything else cancels. ');
              if ($operatorChoice !== 'YES') print($Lol.'Cancelled. Nothing was written.'.$Lol.$Lol);
              else {
                if ($stampIsRaised) $pendingChanges['ConfigVersion'] = $stampChange;
                list ($changesWereApplied, $changesApplied) = applyConfigChanges($configTarget, $pendingChanges);
                // / A repair that leaves a setting missing has not repaired the file, whatever it wrote.
                $UtilityCompleted = ($changesWereApplied && empty($settingsLeftMissing)); } }
            else {
              if ($stampIsRaised) {
                print($Lol.'The version stamp moves from v'.ltrim($detectedConfigVersion, 'vV').' to v'.ltrim((string)$RequiredConfigVersion, 'vV').'.'.$Lol);
                $pendingChanges['ConfigVersion'] = $stampChange; }
              list ($changesWereApplied, $changesApplied) = applyConfigChanges($configTarget, $pendingChanges);
              $UtilityCompleted = ($changesWereApplied && empty($settingsLeftMissing)); } }
          else if ($utilityMode === 'reset-variable') {
            $variableName = ltrim(trim((string)$modeTarget), '$');
            foreach ($configModel as $sectionName => $sectionModel) {
              if (!$sectionModel['Writable'] or !isset($sectionModel['Variables'][$variableName]) or !isset($detectedSections[$sectionName]['Variables'][$variableName])) continue;
              if ((string)$sectionModel['Variables'][$variableName]['Default'] === '') continue;
              if (configVariableIsByHand($sectionModel['Variables'][$variableName])) {
                $byHandRefused = TRUE;
                continue; }
              list ($valueIsValid, $formattedValue) = formatConfigValue($sectionModel['Variables'][$variableName]['Type'], $sectionModel['Variables'][$variableName]['Default']);
              if ($valueIsValid) $pendingChanges[$variableName] = array('Section' => $sectionName, 'Value' => $formattedValue, 'Record' => $detectedSections[$sectionName]['Variables'][$variableName], 'IsReset' => TRUE); }
            if ($byHandRefused) print($Lol.'$'.$variableName.' is changed only by editing config.php.'.$Lol.'Nothing was done.'.$Lol.$Lol);
            else if (empty($pendingChanges)) print($Lol.'$'.$variableName.' is unknown to this utility, has no default, or is not in this file.'.$Lol.'Nothing was done.'.$Lol.$Lol);
            else { list ($changesWereApplied, $changesApplied) = applyConfigChanges($configTarget, $pendingChanges); $UtilityCompleted = $changesWereApplied; } }
          else {
            // / Interactive. Walk every section, collect changes, apply once at the end.
            print($Lol.'Walk each section & queue changes. Nothing is written until the end.'.$Lol);
            foreach ($configModel as $sectionName => $sectionModel) {
              if (!isset($detectedSections[$sectionName])) continue;
              updateConfigSection($sectionName, $sectionModel, $detectedSections[$sectionName]['Variables'], $pendingChanges); }
            if (empty($pendingChanges)) { print($Lol.'No changes were queued. Nothing was written.'.$Lol.$Lol); $UtilityCompleted = TRUE; }
            else {
              print($Lol.count($pendingChanges).' change(s) are queued.'.$Lol);
              foreach ($pendingChanges as $variableName => $sectionModel) print('  $'.str_pad($variableName, 36).$sectionModel['Value'].$Lol);
              $operatorChoice = promptOperator($Lol.'Type YES to write them. Anything else cancels. ');
              if ($operatorChoice !== 'YES') print($Lol.'Cancelled. Nothing was written.'.$Lol.$Lol);
              else { list ($changesWereApplied, $changesApplied) = applyConfigChanges($configTarget, $pendingChanges); $UtilityCompleted = $changesWereApplied; } } } } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $generatedOk, $generatedCount, $foundSection, $foundRecord, $changeName, $changeRecord, $configTarget, $detectedConfigVersion, $sectionName, $variableName, $operatorChoice, $configModel, $detectedSections, $validationFindings, $dependencyFindings, $engineFindings, $repeatedSettings, $pendingChanges, $sectionModel, $variableModel, $finding, $targetWasResolved, $parseSucceeded, $configIsAuthentic, $sectionsAreTrusted, $configIsCoherent, $valueIsValid, $changesWereApplied, $byHandRefused, $formattedValue, $changesApplied, $stampIsRaised, $stampChange, $settingsLeftMissing, $conflictLines, $inertLines, $suppliedPath, $utilityMode, $modeTarget, $operatorConfirmed);
  return $UtilityCompleted; }
// / -----------------------------------------------------------------------------------
// / A function to find a setting anywhere in a configuration file.
// / Accepts the detected sections & the setting name. Returns the section it was found in
// / & its record, in that order. The section is an empty string when it is not there.
// /
// / Presence is a property of the file rather than of a section.
// / A setting an administrator moved, or one a release filed under another heading, would otherwise look absent & be appended twice.
// / A duplicate assignment is not harmless, because PHP takes the last one & the file then says two things.
function findConfigVariable($detectedSections, $variableName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FoundSection = '';
  $FoundRecord = array();
  $sectionName = '';
  $sectionRecord = array();
  foreach ($detectedSections as $sectionName => $sectionRecord) {
    if (!isset($sectionRecord['Variables'][$variableName])) continue;
    $FoundSection = $sectionName;
    $FoundRecord = $sectionRecord['Variables'][$variableName];
    break; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sectionName, $sectionRecord, $detectedSections, $variableName);
  return array($FoundSection, $FoundRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to create one folder beneath a folder only root can replace.
// / Accepts the folder. Returns TRUE when it exists afterwards.
// / mkdir never follows the name it creates, but it does follow every folder above it, so the
// / first existing ancestor must be one nothing but root can change before a folder is created
// / below it. The folders above a missing one are created 0755 so every account may traverse
// / them, & the folder itself 0700. correctManagedLocations gives it its owner & final mode.
// / More than one folder is made only in a folder root alone can write.
// / An ancestor another account owns is safe for the one name made in it, but that account could swap each folder made between for a link before the next is made in it.
// / A deeper folder below one another account can write, as /var/log is for syslog on Ubuntu, is made by hand.
// / Only root is judged, as folderIsHeldForRoot() judges only root.
function createHeldFolder($folderPath) {
  // / Set variables.
  global $DirSep, $RunningAsRoot, $EnableMemoryProtection;
  $FolderExists = $ancestorIsHeld = $ancestorIsTrusted = FALSE;
  $existingAncestor = $holdNotice = $resolvedAncestor = $trustNotice = '';
  if ((string)$folderPath === '' or is_dir($folderPath)) $FolderExists = (is_dir($folderPath));
  else {
    $existingAncestor = dirname($folderPath);
    while ($existingAncestor !== $DirSep && $existingAncestor !== '.' && !file_exists($existingAncestor) && !is_link($existingAncestor)) $existingAncestor = dirname($existingAncestor);
    list ($ancestorIsHeld, $holdNotice) = folderIsHeldForRoot($existingAncestor);
    if ($ancestorIsHeld && $RunningAsRoot && $existingAncestor !== dirname($folderPath)) {
      list ($ancestorIsTrusted, $resolvedAncestor, $trustNotice) = pathIsTrustedByRoot($existingAncestor);
      if (!$ancestorIsTrusted) {
        $ancestorIsHeld = FALSE;
        $holdNotice = 'More than one folder would be made below '.$existingAncestor.', which another account could change. Make it by hand. '.$trustNotice; }
      else if ($resolvedAncestor !== $existingAncestor) {
        $ancestorIsHeld = FALSE;
        $holdNotice = 'More than one folder would be made below '.$existingAncestor.', which leads to '.$resolvedAncestor.'. Name the real path, or make it by hand.'; } }
    if ($ancestorIsHeld) {
      @mkdir(dirname($folderPath), 0755, TRUE);
      @mkdir($folderPath, 0700); }
    if (is_dir($folderPath)) $FolderExists = TRUE;
    else warningEntry('The folder at '.$folderPath.' could not be created. '.($ancestorIsHeld ? '' : $holdNotice)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $ancestorIsHeld, $ancestorIsTrusted, $existingAncestor, $holdNotice, $resolvedAncestor, $trustNotice, $folderPath);
  return $FolderExists; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name some of a list of names in one sentence.
// / Accepts the names. Returns a sentence naming up to ten of them, or nothing for none.
// / A folder can hold thousands of names, & a log line that lists them all is never read.
function namesToList($entryNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameSentence = '';
  $shownNames = array();
  if (is_array($entryNames) && count($entryNames) > 0) {
    $shownNames = array_slice(array_values($entryNames), 0, 10);
    $NameSentence = (count($entryNames) > count($shownNames) ? 'The first '.count($shownNames).' are ' : 'They are ').implode(', ', $shownNames).'.'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NameSentence is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $shownNames, $entryNames);
  return $NameSentence; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to create the data root's folders & move an older layout's sessions into them.
// / Accepts the web server account. Must run as root. Returns whether the primary folders are
// / present & how many session directories were moved, in that order.
// / The data root is owned by root, & each kind of file lives in a folder of its own below it.
// / This creates the primary folders, which are Sessions, Cache, Logs, Engine, Secrets, Workflows & the socket folder.
// / It also creates every folder the application declares directly below the data root in $EngineManagedLocations, under a setting of its own.
// / correctManagedLocations gives them their roles, & runs straight after this in both --setup & -fp.
// / Each additional data location is a root of its own the contract does not name, so its root & its Sessions folder are created & given their roles here.
// / Nothing is put in Secrets here.
// / The application keeps its own secrets there, & copies an older release's key in from the top of the root, because only the application knows how to read one.
// / A session directory at the top of a data root, where an older release kept it, is moved into that root's Sessions folder, so no open session is lost.
// / Each moved directory keeps the web server account's ownership it already had.
// / Only a folder that is a session is moved, & every other is named, as is anything in Sessions the sweep cannot remove.
// / A capability cache at the primary root is moved into the cache folder, & one left anywhere else is removed.
// / Each root is given back to root before anything is moved below it, because a rename follows a link in the folder it moves into.
// / A move is made only into a folder folderIsHeldForRoot holds, which is a real folder in a root no other account can change.
// / A folder that is not held is named, & nothing is moved into it.
function provisionAndMigrateDataRoot($webAccount) {
  // / Set variables.
  global $DataRootLoc, $SessionLoc, $CacheLoc, $LogDir, $EngineDir, $SecretLoc, $WorkflowLoc, $AccountLoc, $UserLoc, $WorkflowStageLoc, $EngineEnableAuthentication, $EngineManagedLocations, $ManagerSocketDir, $AdditionalConvertLocs, $DirSep, $Lol, $RunningAsRoot, $EnableMemoryProtection;
  $FoldersAreReady = TRUE;
  $MovedCount = 0;
  $primaryFolders = $additionalEntry = $additionalRoots = $rootEntries = $sessionEntries = $cacheStatus = $foreignEntries = $sessionNames = $strangerEntries = $entryStatus = $webRecord = array();
  $folderPath = $additionalRoot = $rootToMigrate = $sessionTarget = $rootEntry = $entryPath = $holdNotice = $cacheSource = $cacheTarget = $sessionName = $removalNotice = '';
  $targetIsHeld = $cacheIsHeld = $rootWasTaken = $cacheWasRemoved = FALSE;
  $webUid = -1;
  $reservedNames = array('.', '..', 'Sessions', 'Cache', 'Logs', 'Sockets', 'Engine', 'Secrets', 'Workflows', 'Accounts', 'Users', 'Staged', 'Last-Installed-Version', 'Application', 'lost+found', '.cache', '.config');
  $engineSettings = array('ProprietaryLoc', 'InstLoc', 'DataRootLoc', 'SessionLoc', 'CacheLoc', 'LogDir', 'EngineDir', 'SecretLoc', 'ManagerSocketDir', 'WorkflowLoc', 'AccountLoc', 'UserLoc', 'WorkflowStageLoc', 'BackupLoc');
  $declaredSetting = $declaredRole = $declaredPath = '';
  if (!$RunningAsRoot) { warningEntry('The data root can only be provisioned while running as root, so nothing was created or moved.'); $FoldersAreReady = FALSE; }
  else {
    // / Create the primary root & give it back to root first, so every folder below it is
    // / created, & every session moved, beneath a folder no other account can change.
    if ((string)$DataRootLoc !== '' && createHeldFolder($DataRootLoc)) $rootWasTaken = applyDataRootRole($DataRootLoc);
    $primaryFolders = array($DataRootLoc, $SessionLoc, $CacheLoc, $LogDir, $EngineDir, $SecretLoc, $ManagerSocketDir);
    // / The installed workflow library is made only where the application names one, because an application without workflows has none.
    if (isset($WorkflowLoc) && is_string($WorkflowLoc) && $WorkflowLoc !== '') $primaryFolders[] = $WorkflowLoc;
    // / The accounts & the users' files are made only where the application offers accounts, from v4.2.0, & their role makes them the web server account's.
    // / Both are made whether or not an administrator has turned accounts on, so turning them on later needs nothing else.
    if ((!isset($EngineEnableAuthentication) or $EngineEnableAuthentication === TRUE) && isset($AccountLoc, $UserLoc) && is_string($AccountLoc) && is_string($UserLoc) && $AccountLoc !== '' && $UserLoc !== '') array_push($primaryFolders, $AccountLoc, $UserLoc);
    // / The staging folder is made where the application offers accounts & names an installed library, from v4.2.2, because only an administrator's account stages a workflow for root to install.
    if ((!isset($EngineEnableAuthentication) or $EngineEnableAuthentication === TRUE) && isset($WorkflowLoc, $WorkflowStageLoc) && is_string($WorkflowLoc) && is_string($WorkflowStageLoc) && $WorkflowLoc !== '' && $WorkflowStageLoc !== '') $primaryFolders[] = $WorkflowStageLoc;
    // / A location the contract declares directly below the data root, under a setting the Engine does not keep itself, is the application's own folder.
    // / It is made here with the rest, & its name is known from here on, so an application neither makes it itself nor reads of it as a folder that does not belong.
    // / The Engine's own settings are left out, because each of theirs is made above or, as the backup is, only when there is something to keep in it.
    if (isset($EngineManagedLocations) && is_array($EngineManagedLocations)) foreach ($EngineManagedLocations as $declaredSetting => $declaredRole) {
      if (in_array((string)$declaredSetting, $engineSettings, TRUE)) continue;
      $declaredPath = (isset($GLOBALS[(string)$declaredSetting]) && is_string($GLOBALS[(string)$declaredSetting])) ? rtrim((string)$GLOBALS[(string)$declaredSetting], $DirSep) : '';
      if ($declaredPath === '' or dirname($declaredPath) !== rtrim((string)$DataRootLoc, $DirSep)) continue;
      if (!in_array($declaredPath, $primaryFolders, TRUE)) $primaryFolders[] = $declaredPath;
      if (!in_array(basename($declaredPath), $reservedNames, TRUE)) $reservedNames[] = basename($declaredPath); }
    foreach ($primaryFolders as $folderPath) {
      if ((string)$folderPath === '') continue;
      if (!createHeldFolder($folderPath)) $FoldersAreReady = FALSE; }
    // / Every additional data location is a root of its own. Its root & its Sessions folder are
    // / created & given their roles here, because the contract names only the primary.
    // / An additional data location sits on a mount the operator provides, such as a second
    // / disk. Its own folder & its Sessions folder are created & given their roles here only
    // / when that mount already exists, never created on top of a mount that failed, for the same
    // / reason the primary refuses to create itself on a missing one. The pool path carries the
    // / Sessions suffix, so the root is one level up & the mount is one above that.
    $additionalRoots = array();
    if (is_array($AdditionalConvertLocs)) {
      foreach ($AdditionalConvertLocs as $additionalEntry) {
        if (is_array($additionalEntry) && isset($additionalEntry[0]) && trim((string)$additionalEntry[0]) !== '') {
          $additionalRoot = rtrim(dirname(rtrim(trim((string)$additionalEntry[0]), $DirSep)), $DirSep);
          if ($additionalRoot !== '' && !in_array($additionalRoot, $additionalRoots, TRUE) && is_dir(dirname($additionalRoot))) $additionalRoots[] = $additionalRoot; } } }
    foreach ($additionalRoots as $additionalRoot) {
      if (createHeldFolder($additionalRoot) && applyDataRootRole($additionalRoot) && createHeldFolder($additionalRoot.$DirSep.'Sessions')) applyWebRole($additionalRoot.$DirSep.'Sessions', $webAccount); }
    // / Move an older layout's sessions into each root's Sessions folder. The primary root &
    // / every additional root is swept once. A session is moved by rename, which never crosses a
    // / filesystem & never copies, so a large session moves in an instant & intact.
    if (function_exists('posix_getpwnam')) $webRecord = @posix_getpwnam((string)$webAccount);
    if (is_array($webRecord) && isset($webRecord['uid'])) $webUid = (int)$webRecord['uid'];
    foreach (array_merge(array($DataRootLoc), $additionalRoots) as $rootToMigrate) {
      $sessionTarget = $rootToMigrate.$DirSep.'Sessions';
      $rootEntries = @scandir($rootToMigrate);
      if (!is_array($rootEntries)) continue;
      // / The installation is a folder at the root, & a name beginning with a dot is never a session, so a staged installation an install left is passed over.
      // / A link is never followed into & is left where it is, as is any plain file.
      // / A plain file at the root is the Environment Manager's state, or an older release's install secret or capability cache.
      // / A session is a folder the web server account made, named as the core names a day, with twelve or eighteen hexadecimal digits.
      // / Every other folder is named & left where it is.
      $sessionEntries = $foreignEntries = array();
      foreach ($rootEntries as $rootEntry) {
        if (in_array($rootEntry, $reservedNames, TRUE) or strpos((string)$rootEntry, '.') === 0) continue;
        $entryPath = $rootToMigrate.$DirSep.$rootEntry;
        clearstatcache(TRUE, $entryPath);
        $entryStatus = @lstat($entryPath);
        if (!is_array($entryStatus) or ((int)$entryStatus['mode'] & 0170000) !== 0040000) continue;
        if ($webUid >= 0 && (int)$entryStatus['uid'] === $webUid && preg_match('/^([0-9a-f]{12}|[0-9a-f]{18})$/', (string)$rootEntry) === 1) $sessionEntries[] = $rootEntry;
        else $foreignEntries[] = $rootEntry; }
      if (count($foreignEntries) > 0) warningEntry(count($foreignEntries).' folder(s) at the top of '.$rootToMigrate.' are not sessions, so they were left where they are. '.namesToList($foreignEntries).' Move them out of the data location.');
      // / Sessions must be a real folder in a root only root can change, or nothing is moved. A
      // / primary root that could not be given back is never moved into, & applyDataRootRole has
      // / already said why.
      list ($targetIsHeld, $holdNotice) = folderIsHeldForRoot($sessionTarget);
      $targetIsHeld = ($targetIsHeld && ($rootToMigrate !== $DataRootLoc or $rootWasTaken));
      if (count($sessionEntries) > 0 && !$targetIsHeld) warningEntry(count($sessionEntries).' older session directory or directories at the top of '.$rootToMigrate.' were not moved into Sessions, because root moves nothing into a folder another account could replace. '.$holdNotice);
      else foreach ($sessionEntries as $rootEntry) {
        $entryPath = $rootToMigrate.$DirSep.$rootEntry;
        if (@rename($entryPath, $sessionTarget.$DirSep.$rootEntry)) $MovedCount++;
        else warningEntry('A session directory at '.$entryPath.' could not be moved into '.$sessionTarget.'. It was left where it is.'); }
      // / Anything in Sessions the web server account does not own is beyond the sweep, which runs as that account, so it is named here where root sees it.
      // / Names are read & nothing is changed, because the folder is that account's.
      $sessionNames = @scandir($sessionTarget);
      $strangerEntries = array();
      if (is_array($sessionNames) && $webUid >= 0) foreach ($sessionNames as $sessionName) {
        if ($sessionName === '.' or $sessionName === '..') continue;
        $entryStatus = @lstat($sessionTarget.$DirSep.$sessionName);
        if (is_array($entryStatus) && (int)$entryStatus['uid'] !== $webUid) $strangerEntries[] = (string)$sessionName; }
      if (count($strangerEntries) > 0) warningEntry(count($strangerEntries).' name(s) in '.$sessionTarget.' are not '.$webAccount.'\'s, so the sweep leaves them. '.namesToList($strangerEntries).' Remove them.');
      // / A capability cache an older release wrote at the root moves into the cache folder, where this release reads & writes it.
      // / It moves only when it is a plain file & the cache folder is held.
      // / One at the top of any other root, or one the cache folder already holds a cache for, is a copy nothing reads, & is removed.
      $cacheSource = $rootToMigrate.$DirSep.'capability-cache.php';
      $cacheTarget = $CacheLoc.$DirSep.'capability-cache.php';
      clearstatcache(TRUE, $cacheSource);
      $cacheStatus = @lstat($cacheSource);
      if (is_array($cacheStatus) && ((int)$cacheStatus['mode'] & 0170000) === 0100000) {
        if ($rootToMigrate === $DataRootLoc && !file_exists($cacheTarget) && !is_link($cacheTarget)) {
          list ($cacheIsHeld, $holdNotice) = folderIsHeldForRoot($CacheLoc);
          if ($cacheIsHeld) @rename($cacheSource, $cacheTarget);
          else warningEntry('The capability cache at '.$cacheSource.' was not moved into '.$CacheLoc.', because root moves nothing into a folder another account could replace. '.$holdNotice); }
        else {
          list ($cacheWasRemoved, $removalNotice) = removeFileWithoutFollowing($cacheSource);
          if ($cacheWasRemoved) logEntry('Removed the capability cache an older release left at '.$cacheSource.'. Nothing reads it.');
          else warningEntry('The capability cache an older release left at '.$cacheSource.' could not be removed. '.$removalNotice); } } }
    if ($MovedCount > 0) logEntry($MovedCount.' session directory or directories were moved into a Sessions folder during the data root migration.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $primaryFolders, $additionalEntry, $additionalRoots, $rootEntries, $sessionEntries, $cacheStatus, $foreignEntries, $sessionNames, $strangerEntries, $entryStatus, $webRecord, $folderPath, $additionalRoot, $rootToMigrate, $sessionTarget, $rootEntry, $entryPath, $holdNotice, $cacheSource, $cacheTarget, $sessionName, $removalNotice, $targetIsHeld, $cacheIsHeld, $rootWasTaken, $cacheWasRemoved, $webUid, $reservedNames, $engineSettings, $declaredSetting, $declaredRole, $declaredPath, $webAccount);
  return array($FoldersAreReady, $MovedCount); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to create the data locations an installation cannot start without.
// / Accepts no arguments & must be run as root.
// / Returns a success boolean & the number of directories created, in that order.
// / verifyRequiredDirs refuses to create the data location itself & raises error 1000 when it is absent.
// / That is correct at runtime, because a data location that vanished is a mount that failed, & an empty one on top would hide the fault.
// / At install time there is nothing to hide, so this creates it once, & verifyRequiredDirs creates everything below it as normal.
// / A location is only created here, & correctManagedLocations gives it its owner & mode at the end.
// / A created folder is 0700 & the folders created above it are 0755, so the web server account can reach it.
function prepareDataLocations() {
  // / Set variables.
  global $ApacheUser, $RunningAsRoot, $Lol, $EnableMemoryProtection;
  $LocationsAreReady = TRUE;
  $LocationsCreated = 0;
  $foldersAreReady = $locationPassRan = FALSE;
  $servedAreReady = TRUE;
  $policyFindings = $policyFinding = $servedPaths = array();
  $servedPath = '';
  $locationsCreated = $locationsCorrected = $locationsRefused = 0;
  if (!$RunningAsRoot) errorEntry('Data locations can only be created while running as root!', 32010, FALSE);
  else {
    // / The data root & the folders below it — Sessions, Cache, Logs, Engine, Secrets & the socket
    // / folder — are created here, & an older layout's sessions are moved into Sessions, by the one
    // / function -fp uses for the same, so a fresh install & an upgrade reach the same shape.
    // / Each location's owner & mode come from its role, through correctManagedLocations below,
    // / which is the one place a primary location gets either. The backup is not made here. It
    // / is root-only & the updater makes it when it keeps one, beneath a folder root holds.
    list ($foldersAreReady, $locationsCreated) = provisionAndMigrateDataRoot($ApacheUser);
    if (!$foldersAreReady) {
      $LocationsAreReady = FALSE;
      errorEntry('A required data location could not be created!', 32011, FALSE); }
    $LocationsCreated = $locationsCreated;
    // / A served location is the one kind that lives inside the web root.
    // / Every other location is outside it & is reachable only by this application.
    // / A served location is served straight to browsers, so it needs a protection file before the first upload.
    // / HRConvert2 serves one, DATA in its hosted location.
    // / Root makes one only beneath a folder no other account can change, & createHeldFolder says why.
    $servedPaths = servedLocations();
    foreach ($servedPaths as $servedPath) {
      if (!is_dir($servedPath)) {
        if (createHeldFolder($servedPath)) {
          $LocationsCreated++;
          print('  '.str_pad('Created', 12).$servedPath.$Lol); } }
      else print('  '.str_pad('Present', 12).$servedPath.$Lol);
      if (!is_dir($servedPath)) {
        $LocationsAreReady = $servedAreReady = FALSE;
        print('  '.str_pad('FAILED', 12).$servedPath.$Lol);
        errorEntry('The web served '.basename($servedPath).' location could not be created at '.$servedPath.'!', 32014, FALSE); } }
    if ($servedAreReady) {
      // / Every location gets its owner & mode from its role before the protection below is
      // / written, because that protection is written into the served locations. An application
      // / that serves nothing still has its other locations given their roles here.
      list ($locationPassRan, $locationsCorrected, $locationsRefused) = correctManagedLocations($ApacheUser);
      if (!$locationPassRan or $locationsRefused > 0) $LocationsAreReady = FALSE;
      // / The protection file & the live exposure of each served location.
      if (count($servedPaths) > 0) {
        print($Lol.servedLocationNames().' directory protection.'.$Lol);
        $policyFindings = collectDataPolicyFindings();
        foreach ($policyFindings as $policyFinding) {
          if (isset($policyFinding['Label'])) print('  '.str_pad((string)$policyFinding['Label'], 22).str_pad((string)$policyFinding['Status'], 14).(string)$policyFinding['Detail'].$Lol);
          else print((string)$policyFinding['Text'].$Lol); } } }
    if ($LocationsAreReady) logEntry('Prepared the data root & its folders. '.$LocationsCreated.' session directory or directories were moved from an older layout.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $policyFindings, $policyFinding, $servedPaths, $servedPath, $servedAreReady, $foldersAreReady, $locationPassRan, $locationsCreated, $locationsCorrected, $locationsRefused);
  return array($LocationsAreReady, $LocationsCreated); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the copy of the application a service unit runs.
// / Accepts nothing. Returns the folder of the installed copy when there is one, & the folder this
// / command runs from when there is not.
// / A unit names the installed copy, not wherever -fp happened to be run from.
// / A release unpacked somewhere to be installed is a copy -fp installs & leaves behind, & every later run uses the installed copy.
// / A tree with no installed copy yet is named itself, & the copy -fp installs as it ends writes the units again.
function serviceEntryFolder() {
  // / Set variables.
  global $InstLoc, $ApplicationLoc, $DirSep, $EnableMemoryProtection;
  $EntryFolder = '';
  $EntryFolder = rtrim((string)$InstLoc, $DirSep);
  if (trim((string)$ApplicationLoc) !== '' && is_file(rtrim((string)$ApplicationLoc, $DirSep).$DirSep.engineApplicationEntryPoint())) $EntryFolder = rtrim((string)$ApplicationLoc, $DirSep);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $EntryFolder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build a service unit from the live configuration.
// / Accepts no arguments.
// / Returns the complete unit file contents.
// / Every path in the unit is read from this installation, never typed.
// / systemd cannot read config.php, so a unit written by hand duplicates the data location,
// / the installation path & the web server user, & nothing checks that the copies still
// / agree. Generating it here means moving the data location moves the unit with it.
// / The application it runs is the installed copy, which serviceEntryFolder() names.
function generateListenerService() {
  // / Set variables.
  global $DataRootLoc, $ConvertLoc, $ApacheUser, $DirSep, $EnableMemoryProtection;
  $ServiceContents = '';
  $dataLocation = $entryFolder = $corePath = $documentationPath = $webServerUnit = '';
  // / The data root, not a session area, because the socket folder the listener binds hangs off
  // / the root. $PrimaryConvertLoc is the session area now, so the root is read directly.
  $dataLocation = (string)$DataRootLoc !== '' ? (string)$DataRootLoc : (string)$ConvertLoc;
  $entryFolder = serviceEntryFolder();
  $corePath = $entryFolder.$DirSep.engineApplicationEntryPoint();
  $documentationPath = $entryFolder.$DirSep.'Documentation'.$DirSep.'ABOUT_RESOURCE_RATE_LIMITING.txt';
  // / Order after whichever web server is actually installed. Both are Wants rather than
  // / Requires, because HRConvert2 fails open & a listener is useful without a web server.
  $webServerUnit = 'apache2.service';
  if (locateDependency('apache2') === '' && locateDependency('httpd') !== '') $webServerUnit = 'httpd.service';
  $ServiceContents = '# / Written by '.engineApplicationName().' v'.ltrim(engineApplicationVersion(), 'vV').'. Do not edit by hand.'.PHP_EOL
    .'# / Every path here was read from this installation. Re-run the following to rewrite it'.PHP_EOL
    .'# / after moving the data location or the installation.'.PHP_EOL
    .'# /   sudo php '.$corePath.' --setup --install-service'.PHP_EOL
    .'# /'.PHP_EOL
    .'# / --run-core-manager does NOT fork, so systemd watches the real Core Manager process,'.PHP_EOL
    .'# / restarts it when it dies & reports its true state. Core Manager supervises its three'.PHP_EOL
    .'# / subordinates itself, so one restart restores a whole listener.'.PHP_EOL
    .'# /'.PHP_EOL
    .'# / Once enabled this unit OWNS the listener. The -l argument detects it & starts the'.PHP_EOL
    .'# / listener through systemctl rather than beside it, so there is only ever one.'.PHP_EOL
    .PHP_EOL
    .'[Unit]'.PHP_EOL
    .'Description='.engineApplicationName().' Resource Listener'.PHP_EOL
    .'Documentation=file:'.$documentationPath.PHP_EOL
    .'# / The data location must be mounted before a socket can be bound inside it.'.PHP_EOL
    .'RequiresMountsFor='.$dataLocation.PHP_EOL
    .'After=network.target local-fs.target '.$webServerUnit.PHP_EOL
    .'Wants='.$webServerUnit.PHP_EOL
    .PHP_EOL
    .'[Service]'.PHP_EOL
    .'# / The process stays in the foreground, so systemd owns the lifecycle properly.'.PHP_EOL
    .'Type=simple'.PHP_EOL
    .'# / Every socket must be owned by the account the workers run as, or no conversion can'.PHP_EOL
    .'# / reach the listener. Running this unit as root breaks it.'.PHP_EOL
    .'User='.$ApacheUser.PHP_EOL
    .'Group='.$ApacheUser.PHP_EOL
    .'ExecStart='.locateDependency('php').' '.$corePath.' --run-core-manager'.PHP_EOL
    .'# / A listener that dies takes resource awareness with it & every conversion then runs'.PHP_EOL
    .'# / unmetered. Bring it back rather than leaving the server unprotected.'.PHP_EOL
    .'Restart=on-failure'.PHP_EOL
    .'RestartSec=10'.PHP_EOL
    .'StartLimitBurst=5'.PHP_EOL
    .'StartLimitIntervalSec=120'.PHP_EOL
    .'# / Core Manager stops its subordinates when told to, so give it room to unwind.'.PHP_EOL
    .'KillMode=mixed'.PHP_EOL
    .'TimeoutStopSec=30'.PHP_EOL
    .'ProtectSystem=full'.PHP_EOL
    .'ProtectHome=yes'.PHP_EOL
    .'NoNewPrivileges=yes'.PHP_EOL
    .'# / PrivateTmp must stay off. A conversion sandbox binds a real path into its namespace.'.PHP_EOL
    .'PrivateTmp=no'.PHP_EOL
    .PHP_EOL
    .'[Install]'.PHP_EOL
    .'WantedBy=multi-user.target'.PHP_EOL;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $dataLocation, $entryFolder, $corePath, $documentationPath, $webServerUnit);
  return $ServiceContents; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the Environment Manager timer & the service the timer starts.
// / Accepts nothing. Returns the service text & the timer text, in that order.
// /
// / TWO units, because systemd separates what runs from when it runs. The service is
// / Type=oneshot & is never enabled on its own. The timer is what an administrator enables
// / & it is the only thing that starts the service.
// /
// / This unit runs as ROOT & the listener unit deliberately does not. That is not an
// / inconsistency. The listener owns sockets that the web server account must reach, & root
// / would break it. This one reads AppArmor policies & kernel settings that only root can
// / read, & anything less cannot do the job at all.
// / Because it is root it is confined harder than the listener is. It gets a private tmp,
// / no new privileges, and a read only view of everything it does not need to write.
// / The application it runs is the installed copy, which serviceEntryFolder() names.
function generateEnvironmentTimer() {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $ServiceContents = $TimerContents = '';
  $entryFolder = $corePath = $documentationPath = '';
  $entryFolder = serviceEntryFolder();
  $corePath = $entryFolder.$DirSep.engineApplicationEntryPoint();
  $documentationPath = $entryFolder.$DirSep.'Documentation'.$DirSep.'ABOUT_ENVIRONMENT_MANAGER.txt';
  $ServiceContents = '# / -----------------------------------------------------------------------------------'.PHP_EOL
    .'# / '.engineApplicationName().' Environment Manager. Written by --setup --install-service.'.PHP_EOL
    .'# / Do not edit this by hand. Re-run the command above to rewrite it.'.PHP_EOL
    .'# /'.PHP_EOL
    .'# / This runs as root & is started ONLY by '.engineApplicationSlug().'-environment.timer. It looks at the'.PHP_EOL
    .'# / host, records what it found & exits. It opens no socket & accepts nothing from'.PHP_EOL
    .'# / anywhere, so there is no way to ask it to do something.'.PHP_EOL
    .'# /'.PHP_EOL
    .'# / It reports & does not repair, unless --Environment Manager May Repair-- is TRUE in'.PHP_EOL
    .'# / config.php. Read what it reports before turning that on.'.PHP_EOL
    .PHP_EOL
    .'[Unit]'.PHP_EOL
    .'Description='.engineApplicationName().' Environment Manager'.PHP_EOL
    .'Documentation=file:'.$documentationPath.PHP_EOL
    .'After=local-fs.target'.PHP_EOL
    .PHP_EOL
    .'[Service]'.PHP_EOL
    .'# / It wakes, works & exits. Nothing stays resident.'.PHP_EOL
    .'Type=oneshot'.PHP_EOL
    .'# / Root is required & is the whole reason this unit exists apart from the listener.'.PHP_EOL
    .'User=root'.PHP_EOL
    .'Group=root'.PHP_EOL
    .'ExecStart='.locateDependency('php').' '.$corePath.' --run-environment-manager'.PHP_EOL
    .'# / A pass that hangs must not hold a root process open until the next one starts.'.PHP_EOL
    .'TimeoutStartSec=300'.PHP_EOL
    .'# / A root process gets confined harder than the listener, not less.'.PHP_EOL
    .'NoNewPrivileges=yes'.PHP_EOL
    .'PrivateTmp=yes'.PHP_EOL
    .'ProtectHome=yes'.PHP_EOL
    .'ProtectKernelTunables=no'.PHP_EOL
    .'RestrictSUIDSGID=yes'.PHP_EOL
    .'# / ProtectSystem is deliberately NOT full. A permitted repair writes to /etc, & a'.PHP_EOL
    .'# / read only /etc would make every repair fail in a way nobody could diagnose.'.PHP_EOL
    .'ProtectSystem=no'.PHP_EOL
    .PHP_EOL
    .'[Install]'.PHP_EOL
    .'# / Deliberately empty of WantedBy. The TIMER is what an administrator enables.'.PHP_EOL
    .'# / Enabling this service on its own would run one pass at boot & never again.'.PHP_EOL;
  $TimerContents = '# / -----------------------------------------------------------------------------------'.PHP_EOL
    .'# / '.engineApplicationName().' Environment Manager timer. Written by --setup --install-service.'.PHP_EOL
    .'# / Do not edit this by hand. Re-run the command above to rewrite it.'.PHP_EOL
    .'# /'.PHP_EOL
    .'# / Enable it with:  sudo systemctl enable --now '.engineApplicationSlug().'-environment.timer'.PHP_EOL
    .'# / See what it last found with:  sudo systemctl status '.engineApplicationSlug().'-environment'.PHP_EOL
    .PHP_EOL
    .'[Unit]'.PHP_EOL
    .'Description='.engineApplicationName().' Environment Manager schedule'.PHP_EOL
    .'Documentation=file:'.$documentationPath.PHP_EOL
    .PHP_EOL
    .'[Timer]'.PHP_EOL
    .'# / Hourly is often enough to catch drift & rare enough that a root process is not a'.PHP_EOL
    .'# / constant presence. A distribution upgrade that replaces a policy is found within'.PHP_EOL
    .'# / the hour rather than at the next failed conversion.'.PHP_EOL
    .'OnCalendar=hourly'.PHP_EOL
    .'# / A host that was off runs the pass it missed rather than skipping it silently.'.PHP_EOL
    .'Persistent=true'.PHP_EOL
    .'# / Every installation on a fleet would otherwise wake on the same second.'.PHP_EOL
    .'RandomizedDelaySec=300'.PHP_EOL
    .'Unit='.engineApplicationSlug().'-environment.service'.PHP_EOL
    .PHP_EOL
    .'[Install]'.PHP_EOL
    .'WantedBy=timers.target'.PHP_EOL;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryFolder, $corePath, $documentationPath);
  return array($ServiceContents, $TimerContents); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to install the listener service unit.
// / Accepts a boolean permitting the unit to be enabled & a boolean permitting a stopped listener to be started, in that order.
// / Returns a success boolean & a status word, in that order.
// / The status is 'installed', 'unchanged', 'skipped' or 'failed'.
// / A unit that already matches what would be written is left alone, so this is safe on every update & never restarts a healthy listener.
// / Nothing is installed when resource awareness is disabled, because a listener the configuration does not want runs for no reason.
// / Enabling writes the boot state, while starting overrides the state an administrator has the service in now.
// / Setup & -fp start a stopped listener, because an installation with no listener running is not installed.
// / The Environment Manager does not, so a stopped listener is reported rather than restarted underneath somebody who is looking at it.
function installListenerService($enableService, $startIfStopped = FALSE) {
  // / Set variables.
  global $EnableResourceAwareness, $RunningAsRoot, $Lol, $EnableMemoryProtection;
  $ServiceWasInstalled = $serviceSystemdUsable = FALSE;
  $ServiceStatus = 'skipped';
  $serviceSystemdReason = '';
  $unitPath = $unitContents = $existingContents = '';
  $commandOutput = array();
  $commandExitCode = 1;
  $bytesWritten = 0;
  $unitPath = '/etc/systemd/system/'.engineApplicationSlug().'-listener.service';
  if (!$RunningAsRoot) {
    $ServiceStatus = 'failed';
    errorEntry('A service unit can only be installed while running as root!', 32012, FALSE); }
  else if (!$EnableResourceAwareness) print('  '.str_pad('Skipped', 12).'Resource awareness is disabled.'.$Lol);
  // / A unit file written where systemd is not running is a file nothing reads, & worse,
  // / it makes the listener defer to a service manager that will never answer. Ask whether
  // / systemd is RUNNING rather than whether its tools happen to be installed.
  else if (!systemdIsUsable()[0]) {
    list ($serviceSystemdUsable, $serviceSystemdReason) = systemdIsUsable();
    print('  '.str_pad('Skipped', 12).$serviceSystemdReason.$Lol);
    print('  '.str_pad('', 12).'No unit is written. -l starts the listener without one.'.$Lol); }
  else if (!is_dir('/etc/systemd/system')) print('  '.str_pad('Skipped', 12).'/etc/systemd/system does not exist.'.$Lol);
  else {
    $unitContents = generateListenerService();
    if (file_exists($unitPath)) $existingContents = (string)@file_get_contents($unitPath);
    // / An identical unit is left alone. Rewriting it would reload systemd & bounce a
    // / listener that is working perfectly well.
    if ($existingContents === $unitContents) {
      $ServiceWasInstalled = TRUE;
      $ServiceStatus = 'unchanged';
      print('  '.str_pad('Unchanged', 12).$unitPath.$Lol); }
    else {
      $bytesWritten = @file_put_contents($unitPath, $unitContents);
      if ($bytesWritten !== strlen($unitContents)) {
        $ServiceStatus = 'failed';
        errorEntry('The listener service unit could not be written to '.$unitPath.'!', 32013, FALSE); }
      else {
        @chmod($unitPath, 0644);
        // / Each of these two does not use sandboxCommand(), & convention 22 requires the reason to be said.
        // / systemctl changes the state of the host, which is the whole purpose of running
        // / it, & a namespace that isolated it from the host would leave it nothing to do.
        // / Neither command takes an argument that came from anywhere but this file.
        exec('systemctl daemon-reload 2>&1', $commandOutput, $commandExitCode);
        print('  '.str_pad(($existingContents === '' ? 'Installed' : 'Updated'), 12).$unitPath.$Lol);
        if ($enableService) {
          $commandOutput = array();
          // / --now is what starts it, & it is passed only when starting was asked for.
          // / enable alone writes the boot state & leaves a stopped service stopped.
          // / This does not use sandboxCommand(), for the reason above.
          exec('systemctl enable '.($startIfStopped ? '--now ' : '').engineApplicationSlug().'-listener 2>&1', $commandOutput, $commandExitCode);
          if ($commandExitCode === 0) {
            $ServiceWasInstalled = TRUE;
            $ServiceStatus = 'installed';
            print('  '.str_pad('Enabled', 12).engineApplicationSlug().'-listener, starting at boot & running now'.$Lol);
            // / enable --now starts a stopped listener & leaves a running one as it is, & a running
            // / one keeps the unit & the release it started with. It is not restarted here, because
            // / a listener started again within thirty seconds mints the startup keys it just spent
            // / & refuses them as replays, so the administrator is told instead.
            if ($existingContents !== '') print('  '.str_pad('Note', 12).'A listener already running keeps the old unit until restarted.'.$Lol.'  '.str_pad('', 12).'systemctl restart '.engineApplicationSlug().'-listener'.$Lol);
            logEntry('The listener service unit was installed & enabled.'); }
          else {
            $ServiceStatus = 'failed';
            print('  '.str_pad('FAILED', 12).'systemctl enable --now '.engineApplicationSlug().'-listener'.$Lol);
            print('  '.str_pad('', 12).implode($Lol.'  '.str_pad('', 12), $commandOutput).$Lol);
            warningEntry('The listener service unit was written but could not be enabled.'); } }
        else {
          $ServiceWasInstalled = TRUE;
          $ServiceStatus = 'installed';
          print('  '.str_pad('Ready', 12).'systemctl enable --now '.engineApplicationSlug().'-listener'.$Lol); } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $startIfStopped, $unitPath, $unitContents, $existingContents, $commandOutput, $commandExitCode, $bytesWritten, $serviceSystemdUsable, $serviceSystemdReason, $enableService);
  return array($ServiceWasInstalled, $ServiceStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to install the Environment Manager timer & the service it starts.
// / Accepts whether the timer should be enabled. Returns whether it was installed & a
// / status word, in that order.
// /
// / The timer is written & NOT enabled unless asked. An administrator should read what a
// / pass reports before putting a root process on a schedule, & this is the last moment
// / anybody is looking.
// / systemd is required. A host without it gets nothing, & that is not a failure. The
// / manager still runs by hand, which is the documented alternative.
// / This does not use sandboxCommand(), because systemctl changes the state of the host's own service manager, which is its whole purpose.
function installEnvironmentTimer($enableTimer) {
  // / Set variables.
  global $RunningAsRoot, $Lol, $EnableMemoryProtection;
  $TimerWasInstalled = FALSE;
  $TimerStatus = 'skipped';
  $timerSystemdUsable = FALSE;
  $timerSystemdReason = $servicePath = $timerPath = $serviceContents = $timerContents = '';
  $existingService = $existingTimer = '';
  $commandOutput = array();
  $commandExitCode = 1;
  $servicePath = '/etc/systemd/system/'.engineApplicationSlug().'-environment.service';
  $timerPath = '/etc/systemd/system/'.engineApplicationSlug().'-environment.timer';
  if (!$RunningAsRoot) {
    $TimerStatus = 'failed';
    errorEntry('The Environment Manager timer can only be installed while running as root!', 32017, FALSE); }
  else if (!systemdIsUsable()[0]) {
    list ($timerSystemdUsable, $timerSystemdReason) = systemdIsUsable();
    print('  '.str_pad('Skipped', 12).$timerSystemdReason.$Lol);
    print('  '.str_pad('', 12).'Run the manager by hand instead. See ABOUT_ENVIRONMENT_MANAGER.txt.'.$Lol); }
  else if (!is_dir('/etc/systemd/system')) print('  '.str_pad('Skipped', 12).'/etc/systemd/system does not exist.'.$Lol);
  else {
    list ($serviceContents, $timerContents) = generateEnvironmentTimer();
    if (file_exists($servicePath)) $existingService = (string)@file_get_contents($servicePath);
    if (file_exists($timerPath)) $existingTimer = (string)@file_get_contents($timerPath);
    if ($existingService === $serviceContents && $existingTimer === $timerContents) {
      $TimerWasInstalled = TRUE;
      $TimerStatus = 'unchanged';
      print('  '.str_pad('Unchanged', 12).$timerPath.$Lol); }
    else if (@file_put_contents($servicePath, $serviceContents) !== strlen($serviceContents) or @file_put_contents($timerPath, $timerContents) !== strlen($timerContents)) {
      $TimerStatus = 'failed';
      errorEntry('The Environment Manager timer could not be written to '.$timerPath.'!', 32015, FALSE); }
    else {
      @chmod($servicePath, 0644);
      @chmod($timerPath, 0644);
      exec('systemctl daemon-reload 2>&1', $commandOutput, $commandExitCode);
      $TimerWasInstalled = TRUE;
      $TimerStatus = 'installed';
      print('  '.str_pad(($existingTimer === '' ? 'Installed' : 'Updated'), 12).$timerPath.$Lol);
      logEntry('The Environment Manager timer was written to '.$timerPath.'.'); } }
  // / Enabling is separate & is never implied by writing the file.
  if ($TimerWasInstalled && $enableTimer) {
    $commandOutput = array();
    exec('systemctl enable --now '.engineApplicationSlug().'-environment.timer 2>&1', $commandOutput, $commandExitCode);
    if ($commandExitCode === 0) {
      $TimerStatus = 'enabled';
      print('  '.str_pad('Enabled', 12).engineApplicationSlug().'-environment.timer, hourly from now'.$Lol);
      warningEntry('The Environment Manager timer was enabled. A root process now runs hourly.'); }
    else {
      $TimerStatus = 'failed';
      errorEntry('The Environment Manager timer was written & could not be enabled!', 32016, FALSE); } }
  else if ($TimerWasInstalled && $TimerStatus !== 'unchanged') {
    print('  '.str_pad('', 12).'The timer is NOT enabled. Read one pass before scheduling root.'.$Lol);
    print('  '.str_pad('', 12).'  sudo php '.engineApplicationEntryPoint().' --run-environment-manager'.$Lol);
    print('  '.str_pad('', 12).'  sudo systemctl enable --now '.engineApplicationSlug().'-environment.timer'.$Lol); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $timerSystemdUsable, $timerSystemdReason, $servicePath, $timerPath, $serviceContents, $timerContents, $existingService, $existingTimer, $commandOutput, $commandExitCode, $enableTimer);
  return array($TimerWasInstalled, $TimerStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether systemd reads a string as a calendar, from v4.3.1.
// / Accepts the string. Returns TRUE when it does.
// / A calendar is written into a unit root runs, on a line of its own, so it is held to the
// / characters a calendar is made of before anything is asked about it. A line break in it
// / would be a directive of the unit, & a percent sign is where systemd begins a name of its own.
// / Where systemd-analyze is installed it is then asked, because only systemd knows what it
// / reads. Where it is not, the characters are all that is known, & they are believed.
function applicationCalendarIsReadable($calendarText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CalendarIsReadable = FALSE;
  $analyzeBinary = '';
  $commandOutput = array();
  $commandExitCode = 1;
  if (is_string($calendarText) && preg_match('/^[A-Za-z0-9*][A-Za-z0-9 :*,.\/~_-]{0,63}$/D', $calendarText) === 1) {
    $CalendarIsReadable = TRUE;
    $analyzeBinary = locateDependency('systemd-analyze');
    if ($analyzeBinary !== '') {
      // / This does not use sandboxCommand(), & convention 22 requires the reason to be said.
      // / It asks the host's own systemd what it reads, which nothing in a namespace could answer.
      // / It reads no file & changes nothing, & the one value it is handed is held to the characters above & escaped.
      exec(escapeshellarg($analyzeBinary).' calendar '.escapeshellarg($calendarText).' 2>&1', $commandOutput, $commandExitCode);
      $CalendarIsReadable = ($commandExitCode === 0); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $analyzeBinary, $commandOutput, $commandExitCode, $calendarText);
  return $CalendarIsReadable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hold one timer an application asks for to what a unit root runs may be made of, from v4.3.1.
// / Accepts the name of the timer & its record, in that order.
// / Returns whether the timer is accepted, the record as it will be written & what an
// / administrator should be told, in that order. What is told is a warning in the log as well.
// /
// / --Engine Timer Provider-- in engineConfig.php says what each field is.
// / Every field ends up in a unit, so each is held to the characters it may have, & nothing is made fit.
// / A timer with a field that is refused is refused whole, because a unit written from half of
// / what was asked would run something nobody asked for.
// / The calendar is the one field an administrator's configuration usually supplies. One
// / systemd cannot read falls back to daily, & that is said, so a mistyped setting still leaves
// / the command on a schedule. The fallback is a local, so no configuration can replace it.
function examineApplicationTimer($timerKey, $timerRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TimerIsAccepted = FALSE;
  $AcceptedRecord = array();
  $TimerNotice = '';
  $defaultCalendar = 'daily';
  $shownKey = $calendarText = $documentName = $refusalReason = '';
  $successReason = 'its Success is not a list of exit statuses from 1 to 255, eight at most';
  $successStatuses = array();
  $successStatus = 0;
  $shownKey = printableText(is_scalar($timerKey) ? (string)$timerKey : '', TRUE);
  if (!applicationTimerNameIsValid($timerKey)) $refusalReason = 'its name is not one a timer of an application may have';
  else if (!is_array($timerRecord)) $refusalReason = 'what it was given is no record';
  else if (!isset($timerRecord['Description']) or !is_string($timerRecord['Description']) or preg_match('/^[A-Za-z0-9][A-Za-z0-9 ,.&-]{0,79}$/D', $timerRecord['Description']) !== 1) $refusalReason = 'its Description is not one a unit may carry';
  else if (!isset($timerRecord['Argument']) or !is_string($timerRecord['Argument']) or preg_match('/^--app-[a-z0-9][a-z0-9-]{0,47}$/D', $timerRecord['Argument']) !== 1) $refusalReason = 'its Argument is not one argument beginning --app-';
  else if (isset($timerRecord['Document']) && (!is_string($timerRecord['Document']) or ($timerRecord['Document'] !== '' && preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/D', $timerRecord['Document']) !== 1))) $refusalReason = 'its Document is not the name of a file';
  else if (!isset($timerRecord['Reach']) or !in_array($timerRecord['Reach'], array('confined', 'host'), TRUE)) $refusalReason = 'its Reach is neither confined nor host';
  else if (isset($timerRecord['Success']) && (!is_array($timerRecord['Success']) or count($timerRecord['Success']) > 8)) $refusalReason = $successReason;
  else {
    $TimerIsAccepted = TRUE;
    if (isset($timerRecord['Success'])) foreach ($timerRecord['Success'] as $successStatus) {
      if (!is_int($successStatus) or $successStatus < 1 or $successStatus > 255) $TimerIsAccepted = FALSE;
      else if (!in_array($successStatus, $successStatuses, TRUE)) $successStatuses[] = $successStatus; }
    if (!$TimerIsAccepted) $refusalReason = $successReason;
    else {
      sort($successStatuses);
      $calendarText = (isset($timerRecord['Calendar']) && is_string($timerRecord['Calendar'])) ? trim($timerRecord['Calendar']) : '';
      $documentName = isset($timerRecord['Document']) ? $timerRecord['Document'] : '';
      if (!applicationCalendarIsReadable($calendarText)) {
        $TimerNotice = 'The calendar of the timer '.$shownKey.', '.($calendarText === '' ? 'which is empty' : printableText($calendarText, TRUE)).', is not one systemd reads, so the timer runs '.$defaultCalendar.'.';
        warningEntry($TimerNotice);
        $calendarText = $defaultCalendar; }
      $AcceptedRecord = array('Description' => $timerRecord['Description'], 'Argument' => $timerRecord['Argument'], 'Calendar' => $calendarText, 'Document' => $documentName, 'Reach' => $timerRecord['Reach'], 'Success' => $successStatuses); } }
  if (!$TimerIsAccepted) {
    $TimerNotice = 'The timer '.$shownKey.' was refused, because '.$refusalReason.'.';
    warningEntry($TimerNotice); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AcceptedRecord is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $defaultCalendar, $shownKey, $calendarText, $documentName, $refusalReason, $successReason, $successStatuses, $successStatus, $timerKey, $timerRecord);
  return array($TimerIsAccepted, $AcceptedRecord, $TimerNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the timers the application asks for, & to refuse each that is not fit to be a unit root runs, from v4.3.1.
// / Accepts nothing. Returns whether the application names a provider, the timers that were
// / accepted, each keyed by its name, & what an administrator should be told, in that order.
// /
// / The application names the provider in --Engine Timer Provider--. One that names none has
// / no timers, & nothing is said.
// / A provider that is named & not defined, or that answers with no list, is a warning, as a
// / sandbox provider that is not defined is. An application asks for sixteen timers at most.
// / examineApplicationTimer() holds each record to what a unit may be made of. What it says
// / of a timer it has logged as a warning, & it is handed back so the command that asked can print it.
function readApplicationTimers() {
  // / Set variables.
  global $EngineTimerProvider, $EnableMemoryProtection;
  $ProviderIsNamed = $timerIsAccepted = FALSE;
  $ApplicationTimers = $TimerNotices = $providedTimers = $timerRecord = $acceptedRecord = array();
  $providerName = $timerNotice = $timerKey = $missingNotice = $shapeNotice = $countNotice = '';
  $timersExamined = 0;
  $providerName = (isset($EngineTimerProvider) && is_string($EngineTimerProvider)) ? trim($EngineTimerProvider) : '';
  $ProviderIsNamed = ($providerName !== '');
  if ($ProviderIsNamed && !function_exists($providerName)) {
    $missingNotice = 'A timer provider named '.printableText($providerName, TRUE).' was declared & does not exist. The application puts nothing on a schedule.';
    warningEntry($missingNotice);
    $TimerNotices[] = $missingNotice; }
  else if ($ProviderIsNamed) {
    $providedTimers = $providerName();
    if (!is_array($providedTimers)) {
      $shapeNotice = 'The timer provider named '.printableText($providerName, TRUE).' answered with no list. The application puts nothing on a schedule.';
      warningEntry($shapeNotice);
      $TimerNotices[] = $shapeNotice; }
    else foreach ($providedTimers as $timerKey => $timerRecord) {
      if ($timersExamined >= 16) {
        $countNotice = 'An application asks for sixteen timers at most, so every one after the sixteenth was refused.';
        warningEntry($countNotice);
        $TimerNotices[] = $countNotice;
        break; }
      $timersExamined++;
      list ($timerIsAccepted, $acceptedRecord, $timerNotice) = examineApplicationTimer($timerKey, $timerRecord);
      if ($timerIsAccepted === TRUE) $ApplicationTimers[(string)$timerKey] = $acceptedRecord;
      if ((string)$timerNotice !== '') $TimerNotices[] = (string)$timerNotice; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ApplicationTimers & $TimerNotices are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $timerIsAccepted, $providedTimers, $timerRecord, $acceptedRecord, $providerName, $timerNotice, $timerKey, $missingNotice, $shapeNotice, $countNotice, $timersExamined);
  return array($ProviderIsNamed, $ApplicationTimers, $TimerNotices); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the service & the timer for one command of an application's, from v4.3.1.
// / Accepts the name of the timer & its record as readApplicationTimers() accepted it, in that order.
// / Returns whether the two were built, the service text, the timer text & why they were not built, in that order.
// /
// / TWO units, as the Environment Manager has, because systemd separates what runs from when
// / it runs. The service is Type=oneshot & is never enabled on its own. The timer is what an
// / administrator enables, & it is the only thing that starts the service.
// / The service runs the installed copy, which serviceEntryFolder() names, as root, with the
// / one argument the record holds. Nothing else of the record reaches the line that is run.
// / A unit splits that line at a space & reads a percent sign & a dollar sign as its own, so a
// / path to PHP or to the application that holds anything but letters, digits, dots, dashes,
// / underscores & slashes is not written into one. Nothing is built then, & the reason is a warning & is handed back.
// / A unit of the confined reach is given what the Environment Manager's own unit is given.
// / A unit of the host reach is given nothing & has nothing taken from it, because its command
// / must see the whole server, & a directive that hides a folder would have it call that folder clean.
// / The start of a unit is given no limit, so a command runs for as long as its work takes, which a scan of a server does.
// / A command an application puts on a schedule must therefore end itself.
// / Neither text names a version, so a release that changes neither leaves both as they are.
// / The name is asked about again here, because it is written into both, & nothing is built for one that is refused.
function generateApplicationTimer($timerKey, $timerRecord) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $UnitsWereBuilt = FALSE;
  $ServiceContents = $TimerContents = $BuildNotice = '';
  $entryFolder = $corePath = $phpBinary = $unitName = $documentationLine = $successLine = $reachLines = $buildReason = '';
  $entryFolder = serviceEntryFolder();
  $corePath = $entryFolder.$DirSep.engineApplicationEntryPoint();
  $phpBinary = locateDependency('php');
  if ($phpBinary === '') $phpBinary = (string)PHP_BINARY;
  $unitName = engineApplicationSlug().'-'.(is_string($timerKey) ? $timerKey : '');
  if (!applicationTimerNameIsValid($timerKey)) $buildReason = 'its name is not one a timer of an application may have';
  else if (!is_array($timerRecord) or !isset($timerRecord['Description'], $timerRecord['Argument'], $timerRecord['Calendar'], $timerRecord['Document'], $timerRecord['Reach'], $timerRecord['Success']) or !is_array($timerRecord['Success'])) $buildReason = 'its record is not whole';
  else if (preg_match('/^\/[A-Za-z0-9_.\/-]+$/D', $phpBinary) !== 1) $buildReason = 'the path to PHP, '.printableText($phpBinary, TRUE).', holds something a unit cannot carry';
  else if (preg_match('/^\/[A-Za-z0-9_.\/-]+$/D', $corePath) !== 1) $buildReason = 'the path to the application, '.printableText($corePath, TRUE).', holds something a unit cannot carry';
  else {
    $UnitsWereBuilt = TRUE;
    if ($timerRecord['Document'] !== '') $documentationLine = 'Documentation=file:'.$entryFolder.$DirSep.'Documentation'.$DirSep.$timerRecord['Document'].PHP_EOL;
    if (count($timerRecord['Success']) > 0) $successLine = '# / Each of these exit statuses means the command did its work, as 0 does.'.PHP_EOL
      .'SuccessExitStatus='.implode(' ', array_map('intval', $timerRecord['Success'])).PHP_EOL;
    if ($timerRecord['Reach'] === 'confined') $reachLines = '# / A root process is confined, as the Environment Manager\'s is.'.PHP_EOL
      .'NoNewPrivileges=yes'.PHP_EOL
      .'PrivateTmp=yes'.PHP_EOL
      .'ProtectHome=yes'.PHP_EOL
      .'RestrictSUIDSGID=yes'.PHP_EOL;
    else $reachLines = '# / This command reaches the whole host, as its application asked. Nothing is hidden'.PHP_EOL
      .'# / from it & nothing is taken from it, so it runs as it does for root at a terminal.'.PHP_EOL;
    $ServiceContents = '# / -----------------------------------------------------------------------------------'.PHP_EOL
      .'# / '.engineApplicationName().' '.$timerRecord['Description'].'. Written by --setup --install-service.'.PHP_EOL
      .'# / Do not edit this by hand. Re-run the command above, or -fp, to rewrite it.'.PHP_EOL
      .'# /'.PHP_EOL
      .'# / This runs as root & is started ONLY by '.$unitName.'.timer. It runs one command'.PHP_EOL
      .'# / of '.engineApplicationName().'\'s own & exits. It opens no socket & accepts nothing from anywhere.'.PHP_EOL
      .PHP_EOL
      .'[Unit]'.PHP_EOL
      .'Description='.engineApplicationName().' '.$timerRecord['Description'].PHP_EOL
      .$documentationLine
      .'After=local-fs.target'.PHP_EOL
      .PHP_EOL
      .'[Service]'.PHP_EOL
      .'# / It wakes, works & exits. Nothing stays resident.'.PHP_EOL
      .'Type=oneshot'.PHP_EOL
      .'User=root'.PHP_EOL
      .'Group=root'.PHP_EOL
      .'ExecStart='.$phpBinary.' '.$corePath.' '.$timerRecord['Argument'].PHP_EOL
      .'# / The command runs for as long as its work takes. Nothing here ends it but the command.'.PHP_EOL
      .'TimeoutStartSec=infinity'.PHP_EOL
      .$successLine
      .$reachLines
      .PHP_EOL
      .'[Install]'.PHP_EOL
      .'# / Deliberately empty of WantedBy. The TIMER is what an administrator enables.'.PHP_EOL
      .'# / Enabling this service on its own would run the command once at boot & never again.'.PHP_EOL;
    $TimerContents = '# / -----------------------------------------------------------------------------------'.PHP_EOL
      .'# / '.engineApplicationName().' '.$timerRecord['Description'].' timer. Written by --setup --install-service.'.PHP_EOL
      .'# / Do not edit this by hand. Re-run the command above, or -fp, to rewrite it.'.PHP_EOL
      .'# /'.PHP_EOL
      .'# / Enable it with:  sudo systemctl enable --now '.$unitName.'.timer'.PHP_EOL
      .'# / See when it runs next with:  systemctl list-timers '.$unitName.'.timer'.PHP_EOL
      .'# / See what its last run said with:  sudo journalctl -u '.$unitName.'.service'.PHP_EOL
      .PHP_EOL
      .'[Unit]'.PHP_EOL
      .'Description='.engineApplicationName().' '.$timerRecord['Description'].' timer'.PHP_EOL
      .$documentationLine
      .PHP_EOL
      .'[Timer]'.PHP_EOL
      .'OnCalendar='.$timerRecord['Calendar'].PHP_EOL
      .'# / A host that was off runs the pass it missed rather than skipping it silently.'.PHP_EOL
      .'Persistent=true'.PHP_EOL
      .'# / Every installation on a fleet would otherwise wake on the same second.'.PHP_EOL
      .'RandomizedDelaySec=300'.PHP_EOL
      .'Unit='.$unitName.'.service'.PHP_EOL
      .PHP_EOL
      .'[Install]'.PHP_EOL
      .'WantedBy=timers.target'.PHP_EOL; }
  if (!$UnitsWereBuilt) {
    $BuildNotice = 'The timer '.printableText(is_scalar($timerKey) ? (string)$timerKey : '', TRUE).' was not built, because '.$buildReason.'.';
    warningEntry($BuildNotice); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryFolder, $corePath, $phpBinary, $unitName, $documentationLine, $successLine, $reachLines, $buildReason, $timerKey, $timerRecord);
  return array($UnitsWereBuilt, $ServiceContents, $TimerContents, $BuildNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write the two units of one timer of an application's, where they differ from what is installed, from v4.3.1.
// / Accepts the name of the timer, the service text & the timer text, in that order.
// / Returns whether both are now as they should be, a status word & the path of the timer, in that order.
// / The status is 'unchanged', 'installed', 'updated' or 'failed'.
// / Units that already match are left alone, so this is safe on every repair & changes nothing systemd holds.
// / Each is written by the kernel's writeFileWithoutFollowing(), whole or not at all, & is never written through a link.
// / Neither is written where either is a link. An administrator masks a unit by putting a link where it was, & the kernel
// / would put the new unit in the place of that link, which would take the mask away without a word.
// / A unit that cannot be written is a warning that says why, & the other is not written after it.
// / The name is asked about again here, because it is part of both paths, & nothing is written for one that is refused.
// / systemd is not told here. The caller reloads it once, after every timer it writes.
function writeApplicationTimer($timerKey, $serviceContents, $timerContents) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $TimerIsCurrent = $fileWasWritten = FALSE;
  $TimerStatus = 'failed';
  $TimerPath = $servicePath = $existingService = $existingTimer = $writeNotice = $shownName = '';
  $nameIsValid = FALSE;
  $nameIsValid = applicationTimerNameIsValid($timerKey);
  $shownName = printableText(is_scalar($timerKey) ? (string)$timerKey : '', TRUE);
  // / Until the name is known to be one a timer may have, the folder is all that is named.
  $TimerPath = systemdUnitFolder();
  if ($nameIsValid) {
    $servicePath = systemdUnitFolder().$DirSep.engineApplicationSlug().'-'.$timerKey.'.service';
    $TimerPath = systemdUnitFolder().$DirSep.engineApplicationSlug().'-'.$timerKey.'.timer';
    clearstatcache(TRUE);
    if (is_file($servicePath)) $existingService = (string)@file_get_contents($servicePath);
    if (is_file($TimerPath)) $existingTimer = (string)@file_get_contents($TimerPath); }
  if (!$nameIsValid) $writeNotice = 'Its name is not one a timer of an application may have.';
  else if (!is_string($serviceContents) or !is_string($timerContents) or $serviceContents === '' or $timerContents === '') $writeNotice = 'There was nothing to write.';
  else if ($existingService === $serviceContents && $existingTimer === $timerContents) {
    $TimerIsCurrent = TRUE;
    $TimerStatus = 'unchanged'; }
  // / A link that leads to units which are already as they should be was left alone above. Any other link is an administrator's, & stays.
  else if (is_link($servicePath) or is_link($TimerPath)) $writeNotice = 'One of its two units is a link, as a unit an administrator masked is, so neither was written.';
  else {
    list ($fileWasWritten, $writeNotice) = writeFileWithoutFollowing($servicePath, $serviceContents, 0644);
    if ($fileWasWritten) list ($fileWasWritten, $writeNotice) = writeFileWithoutFollowing($TimerPath, $timerContents, 0644);
    if ($fileWasWritten) {
      $TimerIsCurrent = TRUE;
      $TimerStatus = ($existingTimer === '') ? 'installed' : 'updated';
      logEntry('The timer '.$shownName.' was written to '.$TimerPath.'.'); } }
  if (!$TimerIsCurrent) warningEntry('The timer '.$shownName.' could not be written to '.$TimerPath.'. '.$writeNotice);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TimerPath is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fileWasWritten, $nameIsValid, $servicePath, $existingService, $existingTimer, $writeNotice, $shownName, $timerKey, $serviceContents, $timerContents);
  return array($TimerIsCurrent, $TimerStatus, $TimerPath); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to install the timers an application asks for, or to write again the ones that are installed, from v4.3.1.
// / Accepts whether a timer that is not installed yet is to be installed.
// / Returns whether nothing failed & a status word for each timer that was accepted, keyed by its name, in that order.
// / A status is 'unchanged', 'installed', 'updated', 'failed', 'refused', 'skipped' or 'not installed'.
// /
// / --setup --install-service & --setup --install-complete install every timer. -fp writes
// / again only the ones that are installed, so they name the installed copy & hold the calendar
// / config.php now asks for, as it does for the Environment Manager's.
// / No timer is ever enabled here. A timer puts a root process on a schedule, & that is an
// / administrator's to decide. What enables each is printed where one is installed.
// / Whether a timer runs is left as it was where one is written again, & what an administrator
// / runs to be sure a running timer holds a new calendar is printed.
// / An application with no timer to write prints nothing here, & one whose timer is refused has
// / the refusal printed, whichever command asked.
// / systemd is required. A host without it gets no unit, & that is not a failure, because the
// / command a timer runs is still run by hand or by a scheduler of the administrator's own.
// / systemd is told to read its units again once, after everything is written.
function installApplicationTimers($installMissing) {
  // / Set variables.
  global $RunningAsRoot, $DirSep, $Lol, $EnableMemoryProtection;
  $NothingFailed = TRUE;
  $TimerStatuses = array();
  $providerIsNamed = $systemdIsReady = $unitsWereBuilt = $timerIsCurrent = $unitsWereWritten = $headingWasPrinted = FALSE;
  $applicationTimers = $timerNotices = $timerRecord = $commandOutput = array();
  $timerKey = $timerNotice = $systemdReason = $serviceContents = $timerContents = $buildNotice = $timerStatus = $timerPath = $timerUnit = '';
  $commandExitCode = 1;
  list ($providerIsNamed, $applicationTimers, $timerNotices) = readApplicationTimers();
  list ($systemdIsReady, $systemdReason) = systemdIsUsable();
  if (($installMissing === TRUE && count($applicationTimers) > 0) or count($timerNotices) > 0) {
    print($Lol.engineApplicationName().' schedules'.$Lol);
    $headingWasPrinted = TRUE; }
  foreach ($timerNotices as $timerNotice) print('  '.str_pad('Note', 12).$timerNotice.$Lol);
  if (count($applicationTimers) > 0 && !$RunningAsRoot) {
    // / -fp & --setup are root's, so this is insurance. A repair that is not root's writes nothing & says nothing, as refreshEnvironmentTimer() does.
    if ($installMissing === TRUE) {
      $NothingFailed = FALSE;
      warningEntry('The timers of '.engineApplicationName().' can only be written while running as root.');
      print('  '.str_pad('FAILED', 12).'A timer can only be written by root.'.$Lol); } }
  else if (count($applicationTimers) > 0 && (!$systemdIsReady or !is_dir(systemdUnitFolder()))) {
    if ($headingWasPrinted) print('  '.str_pad('Skipped', 12).($systemdIsReady ? systemdUnitFolder().' does not exist.' : $systemdReason).$Lol);
    foreach ($applicationTimers as $timerKey => $timerRecord) {
      $TimerStatuses[(string)$timerKey] = 'skipped';
      if ($headingWasPrinted) print('  '.str_pad('', 12).'Nothing here runs  '.engineApplicationEntryPoint().' '.$timerRecord['Argument'].'  on a schedule.'.$Lol); } }
  else foreach ($applicationTimers as $timerKey => $timerRecord) {
    redeclare($timerUnit, engineApplicationSlug().'-'.(string)$timerKey.'.timer');
    clearstatcache(TRUE);
    if ($installMissing !== TRUE && !is_file(systemdUnitFolder().$DirSep.$timerUnit)) {
      $TimerStatuses[(string)$timerKey] = 'not installed';
      continue; }
    if (!$headingWasPrinted) {
      print($Lol.engineApplicationName().' schedules'.$Lol);
      $headingWasPrinted = TRUE; }
    list ($unitsWereBuilt, $serviceContents, $timerContents, $buildNotice) = generateApplicationTimer($timerKey, $timerRecord);
    if (!$unitsWereBuilt) {
      $NothingFailed = FALSE;
      $TimerStatuses[(string)$timerKey] = 'refused';
      print('  '.str_pad('FAILED', 12).$buildNotice.$Lol);
      continue; }
    list ($timerIsCurrent, $timerStatus, $timerPath) = writeApplicationTimer($timerKey, $serviceContents, $timerContents);
    $TimerStatuses[(string)$timerKey] = $timerStatus;
    if (!$timerIsCurrent) {
      $NothingFailed = FALSE;
      print('  '.str_pad('FAILED', 12).$timerPath.' could not be written. The log says why.'.$Lol);
      continue; }
    if ($timerStatus !== 'unchanged') $unitsWereWritten = TRUE;
    print('  '.str_pad(ucfirst($timerStatus), 12).$timerPath.$Lol);
    print('  '.str_pad('', 12).$timerRecord['Description'].'. Calendar: '.$timerRecord['Calendar'].$Lol);
    if ($timerStatus === 'installed') {
      print('  '.str_pad('', 12).'The timer is NOT enabled. Run the command by hand before scheduling root.'.$Lol);
      print('  '.str_pad('', 12).'  sudo php '.engineApplicationEntryPoint().' '.$timerRecord['Argument'].$Lol);
      print('  '.str_pad('', 12).'  sudo systemctl enable --now '.$timerUnit.$Lol); }
    else if ($timerStatus === 'updated') {
      print('  '.str_pad('', 12).'Whether it is enabled is unchanged. To be sure a running timer holds a new calendar:'.$Lol);
      print('  '.str_pad('', 12).'  sudo systemctl restart '.$timerUnit.$Lol);
      print('  '.str_pad('', 12).'systemd may start the command at once, where the new calendar names a time since its last run.'.$Lol); } }
  if ($unitsWereWritten) {
    // / This does not use sandboxCommand(), as no systemctl call does, because reloading the host's service
    // / manager is its whole purpose. It takes no argument from anywhere.
    exec('systemctl daemon-reload 2>&1', $commandOutput, $commandExitCode);
    if ($commandExitCode !== 0) warningEntry('The timers of '.engineApplicationName().' were written & systemd could not be told to read them again. '.printableText(implode(' ', $commandOutput), TRUE)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TimerStatuses is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $providerIsNamed, $systemdIsReady, $unitsWereBuilt, $timerIsCurrent, $unitsWereWritten, $headingWasPrinted, $applicationTimers, $timerNotices, $timerRecord, $commandOutput, $timerKey, $timerNotice, $systemdReason, $serviceContents, $timerContents, $buildNotice, $timerStatus, $timerPath, $timerUnit, $commandExitCode, $installMissing);
  return array($NothingFailed, $TimerStatuses); }
// / -----------------------------------------------------------------------------------
// / A function to perform a complete installation.
// / Accepts the dependency authorization token & a confirmation boolean, in that order.
// / Returns a completion boolean & the number of stages that succeeded, in that order.
// / Seven stages, in the order an installation actually depends on.
// /   1  Dependencies. Nothing below can be verified until the tools exist.
// /   2  Data locations. A policy cannot be written into a directory that is not there.
// /   3  Permissions & policies. A converter cannot run until its policy permits it.
// /   4  Configuration. Written as a file the web server user has to read.
// /   5  Service unit. Generated from the configuration stage four just settled.
// /   6  Permissions again. Stages four & five both write files.
// /   7  Verification. Report what actually works rather than what was attempted.
// / The total is one local, $stageTotal, & every line that states it reads that local.
// / A stage that fails stops the ones after it. Continuing past a failed dependency install
// / produces an installation that looks finished & is not.
// / WITH -y NOTHING PROMPTS. Stage four keeps whatever config.php already declares, which
// / for a fresh clone is the shipped defaults. Run --config afterwards to change them.
// / Where there is an installation already, stage four walks that installation's settings, from HRConvert2 v4.5.1, because the release is installed with them.
function runCompleteInstall($authorizationToken, $operatorConfirmed) {
  // / Set variables.
  global $InstLoc, $InstalledConfigFile, $DirSep, $Lol, $EnableMemoryProtection;
  $InstallCompleted = FALSE;
  $StagesCompleted = 0;
  $stageSucceeded = $permissionsWereFixed = $locationsAreReady = $serviceWasInstalled = FALSE;
  $dependenciesReady = FALSE;
  $schedulesAreCurrent = TRUE;
  $scheduleStatuses = array();
  // / A missing Dependency Core is recorded rather than returned from, so this function keeps one exit.
  $componentIsAvailable = TRUE;
  $stageCount = $pathsCorrected = $locationsCreated = $optionalProblems = 0;
  $stageTotal = 7;
  $operatorChoice = $serviceStatus = $configInForce = '';
  $dependencyFindings = array();
  if (isset($InstalledConfigFile)) $configInForce = (string)$InstalledConfigFile;
  print($Lol.engineApplicationName().' Complete Installation'.$Lol);
  print($stageTotal.' stages. Dependencies, locations, permissions, configuration, service,'.$Lol);
  print('permissions again, checks.'.$Lol);
  // / Stage one lives in Dependency Core. The --setup gate loads it before this is reached,
  // / so this is insurance rather than a check that is expected to fire. A missing function
  // / is a fatal error with a stack trace, & a component that is simply absent should be
  // / reported the same way every other absent component is.
  if (!function_exists('installDepends')) {
    print($Lol.'The Dependency Core component is unavailable, so dependencies cannot be installed.'.$Lol);
    print('Install it, or run the stages by hand with -fp & --config.'.$Lol.$Lol);
    warningEntry('A complete installation was requested without the Dependency Core component.');
    $componentIsAvailable = FALSE; }
  if ($componentIsAvailable && !$operatorConfirmed) {
    print($Lol.'This installs packages, creates directories, writes system policy files,'.$Lol);
    print('rewrites config.php & installs a service unit.'.$Lol);
    $operatorChoice = promptOperator($Lol.'Type YES to continue. Anything else cancels. ');
    if ($operatorChoice !== 'YES') print($Lol.'Cancelled. Nothing was done.'.$Lol.$Lol); }
  if ($componentIsAvailable && ($operatorConfirmed or $operatorChoice === 'YES')) {
    // / Stage one. Dependencies, in manifest order.
    print($Lol.'Stage 1 of '.$stageTotal.'. Dependencies.'.$Lol);
    list ($stageSucceeded, $stageCount) = installDepends($authorizationToken, '', TRUE);
    if (!$stageSucceeded) print($Lol.'Dependency installation did not complete. Stopping here.'.$Lol.'Run --setup --check-depends to see what is missing.'.$Lol.$Lol);
    else {
      $StagesCompleted++;
      // / Stage two. The data locations everything below writes into.
      print($Lol.'Stage 2 of '.$stageTotal.'. Data locations.'.$Lol);
      list ($locationsAreReady, $locationsCreated) = prepareDataLocations();
      if (!$locationsAreReady) print($Lol.'One or more data locations could not be created or given their roles. Stopping here.'.$Lol.$Lol);
      else {
        $StagesCompleted++;
        // / Stage three. Ownership, permissions & the policy files those packages need.
        print($Lol.'Stage 3 of '.$stageTotal.'. Permissions & policies.'.$Lol);
        list ($permissionsWereFixed, $pathsCorrected) = repairInstallation();
        if (!$permissionsWereFixed) print($Lol.'Permissions could not be corrected. Stopping here.'.$Lol.$Lol);
        else {
          $StagesCompleted++;
          // / Stage four. Configuration. Interactive unless the operator pre confirmed,
          // / because an unattended install must not stop for a question.
          print($Lol.'Stage 4 of '.$stageTotal.'. Configuration.'.$Lol);
          if ($operatorConfirmed) {
            $StagesCompleted++;
            print('  Keeping the configuration this installation already declares.'.$Lol);
            print('  Run the following to change anything.'.$Lol);
            print('    sudo php '.($configInForce === '' ? $InstLoc : dirname(dirname($configInForce))).$DirSep.engineApplicationEntryPoint().' --config'.$Lol); }
          else if (runConfigUtility($configInForce, 'interactive', '', FALSE)) $StagesCompleted++;
          else print('  Configuration was cancelled. No setting was changed.'.$Lol);
          // / Stage five. The service unit, generated from the configuration above.
          print($Lol.'Stage 5 of '.$stageTotal.'. Listener service.'.$Lol);
          // / TRUE, TRUE. An installation with no listener running is not installed yet.
          list ($serviceWasInstalled, $serviceStatus) = installListenerService(TRUE, TRUE);
          if ($serviceWasInstalled or $serviceStatus === 'skipped') $StagesCompleted++;
          // / The Environment Manager timer is written here & is deliberately NOT enabled.
          // / The listener is enabled because nothing works without it. This one puts a ROOT
          // / process on a schedule, & that is a decision an administrator makes after reading
          // / what one pass reports rather than something a setup wizard does on their behalf.
          print($Lol.'Environment Manager schedule.'.$Lol);
          installEnvironmentTimer(FALSE);
          // / The timers the application asks for are written with it, from v4.3.1, & are NOT enabled either, for the same reason.
          // / One that could not be written has been logged & printed, & the stage is not failed for it, as it is not for the manager's.
          list ($schedulesAreCurrent, $scheduleStatuses) = installApplicationTimers(TRUE);
          if (!$schedulesAreCurrent) print('  '.str_pad('', 12).'Run  --setup --install-service  again once what stopped it is mended.'.$Lol);
          // / Stage six. Permissions again, because stages four & five both wrote files.
          // / Stage three cannot be the last word on ownership when work happens after it.
          // / writeConfigFile() leaves config.php root's & 0644 as it renames it into place, &
          // / backupConfigFile() keeps a copy that is root's & 0640. This pass applies every role again,
          // / so anything those stages left is put right by the same rules -fp uses. It is
          // / idempotent, so running it twice costs a walk of the installation & nothing else.
          print($Lol.'Stage 6 of '.$stageTotal.'. Permissions, second pass.'.$Lol);
          list ($permissionsWereFixed, $pathsCorrected) = repairInstallation();
          if ($permissionsWereFixed) $StagesCompleted++;
          else warningEntry('The second permissions pass did not complete. Files written by the configuration & service stages may be owned by root.');
          // / Stage seven. Report what actually works. An installation that says it finished
          // / & then refuses every conversion has helped nobody.
          print($Lol.'Stage 7 of '.$stageTotal.'. Verification.'.$Lol);
          list ($dependenciesReady, $dependencyFindings, $optionalProblems) = checkDepends('');
          showDependencyFindings($dependencyFindings);
          $StagesCompleted++;
          $InstallCompleted = TRUE;
          logEntry('A complete installation finished '.$StagesCompleted.' of '.$stageTotal.' stages.');
          print($Lol.'Installation complete. '.$StagesCompleted.' of '.$stageTotal.' stages finished.'.$Lol);
          if (!$dependenciesReady) print($Lol.'One or more REQUIRED dependencies are still missing. Conversions using them will refuse.'.$Lol);
          if ($optionalProblems > 0) print($Lol.($optionalProblems === 1 ? '1 OPTIONAL dependency is missing. Its subsystem refuses until it is installed.' : $optionalProblems.' OPTIONAL dependencies are missing. Their subsystems refuse until they are installed.').$Lol);
          print($Lol.'  php '.$InstLoc.$DirSep.engineApplicationEntryPoint().' -v          Confirm every dependency & subsystem.'.$Lol);
          print('  php '.$InstLoc.$DirSep.engineApplicationEntryPoint().' --status    Confirm the listener.'.$Lol);
          print('  sudo php '.$InstLoc.$DirSep.engineApplicationEntryPoint().' --config    Change any setting.'.$Lol);
          print($Lol.'Not set by the installer.'.$Lol);
          print('  The public URL, for share links. Set it with --config.'.$Lol);
          print('  A web server virtual host, if the installation is not served yet.'.$Lol.$Lol); } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $componentIsAvailable, $stageSucceeded, $permissionsWereFixed, $locationsAreReady, $serviceWasInstalled, $dependenciesReady, $stageCount, $pathsCorrected, $locationsCreated, $optionalProblems, $operatorChoice, $serviceStatus, $configInForce, $dependencyFindings, $schedulesAreCurrent, $scheduleStatuses, $authorizationToken, $operatorConfirmed, $stageTotal);
  return array($InstallCompleted, $StagesCompleted); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to install or repair the dependencies HRConvert2 converts with.
// / Accepts a confirmation boolean.
// / Returns TRUE when every dependency was installed.
// / It is not yet implemented, & is declared so the argument exists & refuses cleanly.
function runDependencyInstall($operatorConfirmed) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $DependenciesInstalled = FALSE;
  print($Lol.'Dependency installation is not yet implemented in this release.'.$Lol);
  print('Run the -v argument to see which dependencies are missing or too old.'.$Lol.$Lol);
  warningEntry('A dependency installation was requested & is not implemented in this release.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $operatorConfirmed);
  return $DependenciesInstalled; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to reinstall an existing installation in place.
// / Accepts the target version & a confirmation boolean, in that order.
// / Returns TRUE when the reinstallation completed.
// / It is not yet implemented, because updateApplication refuses the version that is already installed.
function runReinstallExisting($targetVersion, $operatorConfirmed) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $ReinstallCompleted = FALSE;
  print($Lol.'Reinstallation is not yet implemented in this release.'.$Lol);
  print('Use the -u argument, which performs the same operation today.'.$Lol.$Lol);
  warningEntry('A reinstallation was requested & is not implemented in this release.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $targetVersion, $operatorConfirmed);
  return $ReinstallCompleted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write the loader the web server runs in place of the application.
// / Accepts the path of the application's entry point in its installed folder.
// / Returns the contents of the loader.
// /
// / The application lives outside the web root, & this is the only code left inside it.
// / It carries the entry point's name, so every URL, form, bookmark & command an operator knows reaches the same file.
// / It does one thing, which is hand the request to the installed application.
// / The path in it is written from the installation, never typed.
// / Root refuses to go on when the entry point or its folder could have been changed by another account, because the entry point runs before anything can check its tree.
// / Root is identified as the kernel identifies it, by ID, from posix_geteuid or /proc/self/status, because the kernel is not loaded yet.
// / An account whose ID cannot be read may be root, so it is refused with 28010, & a browser is told only that the application is unavailable.
// / The loader's two globals are unset before the entry point is required, so the application inherits neither.
// / A missing application is refused with a plain message & exit status one.
// / A browser is told only that the application is unavailable, because the path would tell a stranger where the data location is.
function applicationLoaderContents($applicationEntry) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LoaderContents = '';
  $quotedEntry = $quotedFolder = $applicationName = $entryName = '';
  $quotedEntry = var_export((string)$applicationEntry, TRUE);
  $quotedFolder = var_export(dirname((string)$applicationEntry), TRUE);
  $applicationName = engineApplicationName();
  $entryName = engineApplicationEntryPoint();
  $LoaderContents = '<?php'.PHP_EOL
    .'// / -----------------------------------------------------------------------------------'.PHP_EOL
    .'// / The '.$applicationName.' loader. '.strtoupper(engineApplicationSlug()).'-LOADER-MARKER'.PHP_EOL
    .'// / Written by '.$entryName.' -fp as root, which writes it again whenever it differs.'.PHP_EOL
    .'// / '.$applicationName.' is installed outside the web root, in the folder named below. This file'.PHP_EOL
    .'// / hands every request & every command to it, & is the only PHP the web server runs here.'.PHP_EOL
    .'// / -----------------------------------------------------------------------------------'.PHP_EOL
    .'if (!is_file('.$quotedEntry.')) {'.PHP_EOL
    .'  if (PHP_SAPI === \'cli\') print(\''.$applicationName.' is not installed at \'.'.$quotedEntry.'.\', so this loader has nothing to run. Unpack a release beside this file & run  sudo php '.$entryName.' -fp  to install it.\'.PHP_EOL);'.PHP_EOL
    .'  else {'.PHP_EOL
    .'    http_response_code(503);'.PHP_EOL
    .'    print(\''.$applicationName.' is unavailable.\'); }'.PHP_EOL
    .'  exit(1); }'.PHP_EOL
    .'// / The account is identified as the kernel identifies it, from posix_geteuid or /proc/self/status, & never by another program.'.PHP_EOL
    .'// / An account that cannot be identified may be root, so it is refused.'.PHP_EOL
    .'$LoaderAccountId = -1;'.PHP_EOL
    .'$LoaderStatusMatch = array();'.PHP_EOL
    .'if (function_exists(\'posix_geteuid\')) $LoaderAccountId = (int)posix_geteuid();'.PHP_EOL
    .'else if (preg_match(\'/^Uid:\s+[0-9]+\s+([0-9]+)/m\', (string)@file_get_contents(\'/proc/self/status\'), $LoaderStatusMatch) === 1) $LoaderAccountId = (int)$LoaderStatusMatch[1];'.PHP_EOL
    .'if ($LoaderAccountId === -1) {'.PHP_EOL
    .'  if (PHP_SAPI === \'cli\') print(\'ERROR!!! '.$applicationName.'-28010, The account running this loader could not be identified, so \'.'.$quotedEntry.'.\' was not run. Enable the posix extension in PHP.\'.PHP_EOL);'.PHP_EOL
    .'  else {'.PHP_EOL
    .'    http_response_code(503);'.PHP_EOL
    .'    print(\''.$applicationName.' is unavailable.\'); }'.PHP_EOL
    .'  exit(1); }'.PHP_EOL
    .'if ($LoaderAccountId === 0 && (@fileowner('.$quotedEntry.') !== 0 or (@fileperms('.$quotedEntry.') & 0022) !== 0 or @fileowner('.$quotedFolder.') !== 0 or (@fileperms('.$quotedFolder.') & 0022) !== 0)) {'.PHP_EOL
    .'  print(\'ERROR!!! '.$applicationName.'-28008, Root refused to run \'.'.$quotedEntry.'.\', because an account other than root could have changed it. Run  sudo php \'.'.$quotedEntry.'.\' -fp  to give it back to root.\'.PHP_EOL);'.PHP_EOL
    .'  exit(1); }'.PHP_EOL
    .'unset($LoaderAccountId, $LoaderStatusMatch);'.PHP_EOL
    .'require '.$quotedEntry.';'.PHP_EOL;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LoaderContents is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $quotedEntry, $quotedFolder, $applicationName, $entryName, $applicationEntry);
  return $LoaderContents; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a file is a loader this Engine wrote.
// / Accepts the path. Returns TRUE when the file carries the loader's marker.
// / The marker is the application's own name, so another application's loader is not this one.
function fileIsApplicationLoader($filePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileIsLoader = $fileWasRead = FALSE;
  $fileContents = $readNotice = '';
  list ($fileWasRead, $fileContents, $readNotice) = readFileWithoutFollowing($filePath, 65536);
  if ($fileWasRead && strpos($fileContents, strtoupper(engineApplicationSlug()).'-LOADER-MARKER') !== FALSE) $FileIsLoader = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fileWasRead, $fileContents, $readNotice, $filePath);
  return $FileIsLoader; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to copy one entry of an application tree, & everything inside it.
// / Accepts the source & the destination. Returns whether it was copied, how many files were
// / copied & the reason it was not, in that order.
// / The destination is inside a folder only root can enter, which installApplicationTree creates 0700 beside the installation, so nothing can be swapped in while this writes.
// / The source is a tree root already trusts.
// / A link anywhere in it stops the copy, because an installation that leads somewhere else is not one tree.
// / Folders are 0755 & files 0644, as the code role leaves them, because nothing in an installation is run except through its interpreter.
function copyApplicationEntry($sourcePath, $targetPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $EntryWasCopied = FALSE;
  $FilesCopied = 0;
  $CopyNotice = '';
  $entryStatus = $childNames = array();
  $entryType = $childFiles = 0;
  $childName = $childNotice = '';
  $childWasCopied = FALSE;
  clearstatcache(TRUE, (string)$sourcePath);
  $entryStatus = @lstat((string)$sourcePath);
  if (is_array($entryStatus)) $entryType = ((int)$entryStatus['mode'] & 0170000);
  if (!is_array($entryStatus)) $CopyNotice = $sourcePath.' does not exist.';
  else if ($entryType === 0120000) $CopyNotice = $sourcePath.' is a link, & an installation is copied only as plain files & folders.';
  else if ($entryType === 0100000) {
    if (@copy((string)$sourcePath, (string)$targetPath) && @chmod((string)$targetPath, 0644)) {
      $EntryWasCopied = TRUE;
      $FilesCopied = 1; }
    else $CopyNotice = $sourcePath.' could not be copied.'; }
  else if ($entryType !== 0040000) $CopyNotice = $sourcePath.' is neither a file nor a folder.';
  else if (!@mkdir((string)$targetPath, 0755) or !@chmod((string)$targetPath, 0755)) $CopyNotice = $targetPath.' could not be created.';
  else {
    $childNames = @scandir((string)$sourcePath);
    if (!is_array($childNames)) $CopyNotice = $sourcePath.' could not be read.';
    else {
      $EntryWasCopied = TRUE;
      foreach (array_diff($childNames, array('.', '..')) as $childName) {
        list ($childWasCopied, $childFiles, $childNotice) = copyApplicationEntry($sourcePath.DIRECTORY_SEPARATOR.$childName, $targetPath.DIRECTORY_SEPARATOR.$childName);
        $FilesCopied = $FilesCopied + (int)$childFiles;
        if (!$childWasCopied) {
          $EntryWasCopied = FALSE;
          $CopyNotice = $childNotice;
          break; } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryStatus, $childNames, $entryType, $childFiles, $childName, $childNotice, $childWasCopied, $sourcePath, $targetPath);
  return array($EntryWasCopied, $FilesCopied, $CopyNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to move the installation an application folder holds out of the way of the one replacing it.
// / Accepts the application folder & the backup location. Returns whether it was kept & a
// / sentence saying what happened, in that order.
// / It is kept as the backup when the folder the backup lives in is one only root can change,
// / the backup is not a system folder, & the backup is not the application folder, inside it or
// / holding it. Otherwise it is not kept, & that is said, because the new installation must go in.
// / One that is not kept waits beside the application folder, at oldInstallationPath(), until the new one is in place.
// / installApplicationTree() removes it then, or puts it back where the new one cannot be put in place.
// / Until v4.3.2 it was removed here, so a new installation that could not be put in place left none.
// / Whatever happens, the application folder holding anything afterwards means the installation was not moved.
function retireApplicationTree($applicationPath, $backupLoc) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TreeWasKept = FALSE;
  $RetireNotice = '';
  $backupPath = $resolvedParent = $trustNotice = $oldPath = $removalNotice = '';
  $parentIsTrusted = $backupIsUsable = $backupOverlaps = $leftoverWasRemoved = FALSE;
  $applicationPath = rtrim((string)$applicationPath, DIRECTORY_SEPARATOR);
  $backupPath = rtrim((string)$backupLoc, DIRECTORY_SEPARATOR);
  if ($backupPath !== '') list ($parentIsTrusted, $resolvedParent, $trustNotice) = pathIsTrustedByRoot(dirname($backupPath));
  // / A backup that is the application folder, is inside it or holds it would take the installation with it when it is emptied.
  // / Both folders above them are root's & hold no link, so their names are compared as they are.
  $backupOverlaps = ($backupPath !== '' && (strpos($backupPath.DIRECTORY_SEPARATOR, $applicationPath.DIRECTORY_SEPARATOR) === 0 or strpos($applicationPath.DIRECTORY_SEPARATOR, $backupPath.DIRECTORY_SEPARATOR) === 0));
  if ($backupOverlaps) $trustNotice = $backupPath.' is the application folder, is inside it, or holds it.';
  $backupIsUsable = ($parentIsTrusted && $resolvedParent === dirname($backupPath) && !$backupOverlaps);
  // / The backup before it is removed first. A link there is removed as a link, & a folder only
  // / when it is not a system folder, because a misconfigured backup would empty that instead.
  // / This does not use sandboxCommand(), because it removes the application's own backup, which only the host can reach.
  if ($backupIsUsable && (is_link($backupPath) or (file_exists($backupPath) && pathIsSafeToModifyRecursively($backupPath)))) exec('rm -rf '.escapeshellarg($backupPath).' 2>&1');
  if ($backupIsUsable && !file_exists($backupPath) && !is_link($backupPath) && @rename($applicationPath, $backupPath)) {
    $TreeWasKept = TRUE;
    $RetireNotice = 'The installation it replaced is kept at '.$backupPath.'.'; }
  // / What an earlier run left where the installation waits is removed before it is moved there, because a rename never replaces a
  // / folder that holds anything. A system folder is never moved, because a misconfigured application folder would move that instead.
  if (!$TreeWasKept && $applicationPath !== '') {
    $oldPath = oldInstallationPath($applicationPath);
    list ($leftoverWasRemoved, $removalNotice) = removeTreeWithoutFollowing($oldPath);
    if (!$leftoverWasRemoved) warningEntry('What an earlier installation or update left at '.$oldPath.' could not be removed, so the installation at '.$applicationPath.' was not moved aside. '.$removalNotice);
    else if (pathIsSafeToModifyRecursively($applicationPath)) @rename($applicationPath, $oldPath); }
  if (!$TreeWasKept) $RetireNotice = 'The installation it replaced was not kept'.($backupPath === '' ? ', because no backup location is configured.' : ', because '.$backupPath.' could not hold it.'.($trustNotice === '' ? '' : ' '.$trustNotice));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $backupPath, $resolvedParent, $trustNotice, $oldPath, $removalNotice, $parentIsTrusted, $backupIsUsable, $backupOverlaps, $leftoverWasRemoved, $applicationPath, $backupLoc);
  return array($TreeWasKept, $RetireNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder an installation waits in while the one replacing it is put in place.
// / Accepts the application folder. Returns the folder beside it, which is empty where the application folder is.
// / It is the name an update moves the installation it replaces to, so a run of either clears what a crashed run of the other left.
// / It is in the folder the application lives in, which installApplicationTree() requires only root can change.
function oldInstallationPath($applicationPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $OldPath = '';
  $applicationPath = rtrim((string)$applicationPath, DIRECTORY_SEPARATOR);
  if ($applicationPath !== '') $OldPath = $applicationPath.'.old';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $OldPath is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $applicationPath);
  return $OldPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put a staged installation in place, or to put back the installation it was to replace.
// / Accepts the staged copy, the application folder & the folder the installation it replaces was moved to, which is empty where
// / there was none, in that order. Returns whether the staged copy is in place & a word saying what happened, in that order.
// / The word is placed, restored where the installation it was to replace was put back, unrestored where that could not be put back,
// / & failed where there was none.
// /
// / The staged copy is beside the application folder, so one rename puts it in place, & either it has the name or nothing does.
// / Where nothing does, the installation that was moved aside is moved back, as an update moves back the one it replaces.
// / Only a folder is moved back, because only a folder is moved aside, & only where nothing has the name.
// / A mode that could not be set on a copy in place is warned about & is not a failure, because the installed copy's -fp sets it.
function placeStagedTree($stagedPath, $applicationPath, $asidePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TreeIsPlaced = FALSE;
  $PlaceStatus = 'failed';
  $stagedPath = (string)$stagedPath;
  $applicationPath = (string)$applicationPath;
  $asidePath = (string)$asidePath;
  if ($stagedPath !== '' && $applicationPath !== '' && @rename($stagedPath, $applicationPath)) {
    $TreeIsPlaced = TRUE;
    $PlaceStatus = 'placed';
    if (!@chmod($applicationPath, 0755)) warningEntry('The installation at '.$applicationPath.' is in place, & its mode could not be set to 0755. The installed copy\'s -fp sets it.'); }
  else if ($asidePath !== '' && is_dir($asidePath) && !is_link($asidePath) && !file_exists($applicationPath) && !is_link($applicationPath) && @rename($asidePath, $applicationPath)) $PlaceStatus = 'restored';
  else if ($asidePath !== '') $PlaceStatus = 'unrestored';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TreeIsPlaced & $PlaceStatus are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $stagedPath, $applicationPath, $asidePath);
  return array($TreeIsPlaced, $PlaceStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the code an installation holds that a tree about to replace it lacks.
// / Accepts the installed tree & the tree about to be installed.
// / Returns whether the installed tree was read whole & the paths the other tree lacks, each
// / relative to the tree, in that order.
// /
// / A drop-in is not a release.
// / An update that carries only the files that changed runs nothing on its own, & unpacked where older releases went, -fp would install it in place of the whole application.
// / So every PHP file the installation holds in Resources & UI must be in the tree that replaces it.
// / Documentation is not compared, because a release may drop a document.
// / A release that drops code on purpose names it in $EngineRetiredPaths, & from v5.1.0 nothing at or beneath a path the running
// / contract retires is looked for in the tree, because -fp takes those paths away itself. Until then a release that retired code was
// / refused where it was unpacked over the hosted location, naming what it retired, & installed once the installation it replaces
// / had been moved aside by hand, as one that drops code without naming it still does.
// / The installed tree is root's & is walked with lstat, so no link is followed.
function codeMissingFromTree($installedTree, $candidateTree) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TreeWasRead = TRUE;
  $MissingCode = array();
  $installedPath = $candidatePath = $topFolder = $currentFolder = $folderEntry = $entryPath = $relativePath = $retiredPath = '';
  $pendingFolders = $folderEntries = $entryStatus = $retiredPaths = array();
  $entryIsRetired = FALSE;
  $installedPath = rtrim((string)$installedTree, DIRECTORY_SEPARATOR);
  $candidatePath = rtrim((string)$candidateTree, DIRECTORY_SEPARATOR);
  $retiredPaths = retiredPathsIn($installedPath);
  foreach (array('Resources', 'UI') as $topFolder) {
    $entryStatus = @lstat($installedPath.DIRECTORY_SEPARATOR.$topFolder);
    if (is_array($entryStatus) && ((int)$entryStatus['mode'] & 0170000) === 0040000) $pendingFolders[] = $installedPath.DIRECTORY_SEPARATOR.$topFolder; }
  while (count($pendingFolders) > 0) {
    $currentFolder = (string)array_pop($pendingFolders);
    $folderEntries = @scandir($currentFolder);
    if (!is_array($folderEntries)) $TreeWasRead = FALSE;
    else foreach ($folderEntries as $folderEntry) {
      if ($folderEntry === '.' or $folderEntry === '..') continue;
      $entryPath = $currentFolder.DIRECTORY_SEPARATOR.$folderEntry;
      $entryIsRetired = FALSE;
      foreach ($retiredPaths as $retiredPath) if ($entryPath === $retiredPath or strpos($entryPath, $retiredPath.DIRECTORY_SEPARATOR) === 0) $entryIsRetired = TRUE;
      if ($entryIsRetired) continue;
      $entryStatus = @lstat($entryPath);
      if (!is_array($entryStatus)) $TreeWasRead = FALSE;
      else if (((int)$entryStatus['mode'] & 0170000) === 0040000) $pendingFolders[] = $entryPath;
      else if (((int)$entryStatus['mode'] & 0170000) === 0100000 && strtolower(substr($folderEntry, -4)) === '.php') {
        $relativePath = substr($entryPath, strlen($installedPath) + 1);
        if (!is_file($candidatePath.DIRECTORY_SEPARATOR.$relativePath)) $MissingCode[] = $relativePath; } } }
  sort($MissingCode);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TreeWasRead & $MissingCode are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $installedPath, $candidatePath, $topFolder, $currentFolder, $folderEntry, $entryPath, $relativePath, $pendingFolders, $folderEntries, $entryStatus, $retiredPaths, $retiredPath, $entryIsRetired, $installedTree, $candidateTree);
  return array($TreeWasRead, $MissingCode); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether two trees hold the same release, as far as its settings go, from HRConvert2 v4.5.1.
// / Accepts the root of each. Returns TRUE where the version file & both halves of the configuration template are the same in both, to the byte.
// / So a release built again under one version, with another default in it, is not the same release.
function treesHoldOneRelease($firstTree, $secondTree) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReleaseIsOne = TRUE;
  $firstPaths = $secondPaths = array();
  $pathIndex = 0;
  $versionPath = DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'versionInfo.php';
  $firstPaths = array_merge(array(rtrim((string)$firstTree, DIRECTORY_SEPARATOR).$versionPath), configurationTemplatePaths($firstTree));
  $secondPaths = array_merge(array(rtrim((string)$secondTree, DIRECTORY_SEPARATOR).$versionPath), configurationTemplatePaths($secondTree));
  for ($pathIndex = 0; $pathIndex < count($firstPaths); $pathIndex++) if (!filesAreIdentical($firstPaths[$pathIndex], $secondPaths[$pathIndex])) $ReleaseIsOne = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $firstPaths, $secondPaths, $pathIndex, $versionPath, $firstTree, $secondTree);
  return $ReleaseIsOne; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a staged release the settings of the installation it is to replace, from HRConvert2 v4.5.1.
// / Accepts the installation's config.php, the staged tree & the config.php of the tree it was staged from, in that order.
// / Returns whether the settings were kept, why they were not, whether config.php went across whole & the lines that tell an administrator what
// / was done, each a label & a text, in that order.
// /
// / Until then an install put the release's own config.php in place, so installing a whole release over a server, & replacing a container, which
// / installs one, turned authentication off & let anybody in & register. Purple_Team NCR-0098 & NCR-0101.
// / The settings are kept as an update keeps them. mergeConfigFile() carries every value over, takes the release's own list where the two differ & names it,
// / & a setting only the release knows takes its default. A release that brings no config.php is given the installation's whole.
// / So is the release that is installed already, because an update to that one puts nothing back. A container made again from one image, however
// / often, keeps each list its administrator changed.
// / What decides who may come in is then proven rather than assumed. PHP loads both files, & where either cannot be loaded, or one of the three settings
// / that open a server reads otherwise than it did, the release is not installed. A config.php can set them in ways a merge cannot carry, as inside an if.
function keepInstalledConfig($installedConfig, $stagedTree, $releaseConfig) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SettingsAreKept = $ConfigIsCarried = FALSE;
  $KeepNotice = '';
  $KeepLines = array();
  $stagedConfig = $settingName = $installedNotice = $stagedNotice = '';
  $installedIsLoaded = $stagedIsLoaded = FALSE;
  $keptNames = $putBackNames = $droppedNames = $addedNames = $installedHashes = $stagedHashes = $openedNames = $changedNames = array();
  $stagedConfig = rtrim((string)$stagedTree, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php';
  $ConfigIsCarried = (@lstat($stagedConfig) === FALSE or treesHoldOneRelease(dirname(dirname((string)$installedConfig)), $stagedTree));
  if ($ConfigIsCarried) $SettingsAreKept = carryConfigFile($installedConfig, $stagedConfig);
  else list ($SettingsAreKept, $keptNames, $putBackNames, $droppedNames) = mergeConfigFile($installedConfig, $stagedConfig);
  if (!$SettingsAreKept) $KeepNotice = 'The error above says why.';
  else {
    list ($installedIsLoaded, $installedHashes, $installedNotice) = loadConfigSettings($installedConfig);
    list ($stagedIsLoaded, $stagedHashes, $stagedNotice) = loadConfigSettings($stagedConfig);
    foreach ($installedHashes as $settingName => $installedNotice) if ($settingName !== 'ConfigVersion' && !in_array($settingName, $putBackNames, TRUE) && isset($stagedHashes[$settingName]) && $stagedHashes[$settingName] !== $installedNotice) $changedNames[] = (string)$settingName;
    $addedNames = array_keys(array_diff_key($stagedHashes, $installedHashes));
    $openedNames = array_values(array_intersect($changedNames, array('EnableAuthentication', 'AllowAnonymousVisitors', 'AllowRegistration')));
    if (!$installedIsLoaded or !$stagedIsLoaded) $KeepNotice = 'PHP could not load '.($installedIsLoaded ? 'the release\'s config.php once it held them. '.$stagedNotice : $installedConfig.'.');
    else if (count($openedNames) > 0) $KeepNotice = 'PHP would read $'.implode(' & $', $openedNames).' otherwise, because '.$installedConfig.' sets '.(count($openedNames) === 1 ? 'it' : 'them').' by more than a line of '.(count($openedNames) === 1 ? 'its' : 'their').' own. Write each as one line there, as the release\'s config.php does.';
    if ($KeepNotice !== '') $SettingsAreKept = FALSE; }
  if ($SettingsAreKept) {
    $KeepLines[] = array('Settings', $ConfigIsCarried ? 'config.php was kept as it was.' : 'Kept. '.count($keptNames).' of them '.(count($keptNames) === 1 ? 'is' : 'are').' not this release\'s default.');
    if (!$ConfigIsCarried && count($addedNames) > 0) $KeepLines[] = array('Added', 'The following settings are new in this release, & each is at its default. $'.implode(', $', $addedNames));
    if (count($putBackNames) > 0) $KeepLines[] = array('Put back', 'The following lists are the new release\'s, as an update leaves them. Set again what you had changed. $'.implode(', $', $putBackNames));
    if (count($droppedNames) > 0) $KeepLines[] = array('Dropped', 'The following settings are not in this release. $'.implode(', $', $droppedNames));
    if (count($changedNames) > 0) $KeepLines[] = array('Look at', 'PHP reads the following otherwise than it did. $'.implode(', $', $changedNames));
    // / A release somebody configured before installing it is one whose settings they expect. They are not used, so that is said.
    // / One whose comments or layout alone were changed sets nothing of theirs, so there is nothing to say of it.
    if ((string)$releaseConfig !== '' && is_file((string)$releaseConfig) && !configHoldsTheDefaults($releaseConfig, dirname(dirname((string)$releaseConfig))) && !filesAreIdentical($releaseConfig, $installedConfig)) {
      $KeepLines[] = array('Not used', $releaseConfig.' was changed before it was installed. The settings of the installation were kept instead. Change them with --config.');
      warningEntry($releaseConfig.' was changed before the release it came with was installed, & was not used, because the settings of the installation were kept.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stagedConfig, $settingName, $installedNotice, $stagedNotice, $installedIsLoaded, $stagedIsLoaded, $keptNames, $putBackNames, $droppedNames, $addedNames, $installedHashes, $stagedHashes, $openedNames, $changedNames, $installedConfig, $stagedTree, $releaseConfig);
  return array($SettingsAreKept, $KeepNotice, $ConfigIsCarried, $KeepLines); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep the config.php of a tree that was put aside, before that tree is removed, from HRConvert2 v4.5.1.
// / Accepts the tree, which is the backup most often, & a config.php that stays & may be the same, in that order.
// / Returns whether nothing is lost with the tree, why something would be & where a copy was put, in that order. The last is empty where none was needed.
// /
// / Until then an install put a release's defaults over an administrator's config.php & left theirs in the backup alone, where the next install or
// / update removed it. Purple_Team NCR-0098 & NCR-0101. So the one there may be the only copy of a server's settings.
// / The copy is root's & 0600 in root's own folder, Engine, named for the time it was made. No copy is made of a file whose bytes the one that stays holds,
// / or that Engine holds already, so a container replaced every night adds nothing. None is ever removed here.
function keepSetAsideConfig($asideTree, $stayingConfig) {
  // / Set variables.
  global $EngineDir, $EnableMemoryProtection;
  $NothingIsLost = TRUE;
  $LossNotice = $KeptPath = '';
  $asideConfig = $asideText = $readNotice = $writeNotice = $keptStamp = $heldName = '';
  $asideWasRead = $copyWasWritten = $copyIsHeld = FALSE;
  $heldNames = array();
  $copyNumber = 0;
  $asideConfig = rtrim((string)$asideTree, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php';
  if (trim((string)$asideTree) !== '' && (file_exists($asideConfig) or is_link($asideConfig))) {
    // / config.php is some tens of kilobytes, so 16 MiB is more than any will be.
    list ($asideWasRead, $asideText, $readNotice) = readFileWithoutFollowing($asideConfig, 16777216);
    $copyIsHeld = filesAreIdentical($asideConfig, (string)$stayingConfig);
    if (isset($EngineDir) && is_string($EngineDir) && $EngineDir !== '') $heldNames = @scandir($EngineDir);
    if (is_array($heldNames)) foreach ($heldNames as $heldName) if (!$copyIsHeld && preg_match('/^config-[0-9-]+\.php$/D', (string)$heldName) === 1) $copyIsHeld = filesAreIdentical($asideConfig, $EngineDir.DIRECTORY_SEPARATOR.$heldName);
    if (!$asideWasRead) list ($NothingIsLost, $LossNotice) = array(FALSE, $readNotice);
    else if (!$copyIsHeld) {
      $keptStamp = (string)$EngineDir.DIRECTORY_SEPARATOR.'config-'.date('Y-m-d-His');
      $KeptPath = $keptStamp.'.php';
      for ($copyNumber = 2; $copyNumber <= 99 && (file_exists($KeptPath) or is_link($KeptPath)); $copyNumber++) $KeptPath = $keptStamp.'-'.$copyNumber.'.php';
      list ($copyWasWritten, $writeNotice) = writeFileWithoutFollowing($KeptPath, $asideText, 0600);
      if (!$copyWasWritten) list ($NothingIsLost, $LossNotice, $KeptPath) = array(FALSE, $writeNotice, ''); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / None of $NothingIsLost, $LossNotice & $KeptPath is purged, because all three are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $asideConfig, $asideText, $readNotice, $writeNotice, $keptStamp, $heldName, $asideWasRead, $copyWasWritten, $copyIsHeld, $heldNames, $copyNumber, $asideTree, $stayingConfig);
  return array($NothingIsLost, $LossNotice, $KeptPath); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to note which mounted config.php an installation was last given, from HRConvert2 v4.5.1.
// / Accepts the text of the file. Returns whether it was noted. Without a text nothing is written, & it returns whether there is a note & the sum in it, in that order.
// / The note is the sum of its bytes, in root's own folder, Engine. takeMountedConfig() asks it whether the file on the host was changed since.
function mountedConfigNote($configText = NULL) {
  // / Set variables.
  global $EngineDir, $EnableMemoryProtection;
  $NoteIsThere = FALSE;
  $NotedSum = '';
  $notePath = $noteNotice = '';
  $notePath = rtrim((string)$EngineDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'mounted-config.txt';
  if ((string)$EngineDir !== '' && is_dir((string)$EngineDir)) {
    if ($configText !== NULL) list ($NoteIsThere, $noteNotice) = writeFileWithoutFollowing($notePath, hash('sha256', (string)$configText).PHP_EOL, 0600);
    else if (is_file($notePath)) {
      list ($NoteIsThere, $NotedSum, $noteNotice) = readFileWithoutFollowing($notePath, 4096);
      $NotedSum = trim($NotedSum); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $notePath, $noteNotice, $configText);
  return array($NoteIsThere, $NotedSum); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the installation the config.php its administrator mounted over a container image's, where that was changed since it was last given it, from
// / HRConvert2 v4.5.1.
// / Accepts the hosted location & the application folder, in that order.
// / Returns whether the installation was given it, whether it should have been & was not, & the lines that say so, each a label & a text, in that order.
// /
// / A container made anew holds the whole release in the hosted location, & installs it with the mounted config.php. One that is started again holds the loader there
// / & the mounted config.php, which nobody can remove while it is mounted, so what was changed on the host is found here.
// / Nothing is taken where configIsTheAdministrators() says that it sets only what the release ships. Nor is it where it is the one the installation was last given, so
// / a setting changed in the container with --config stays until the file on the host is changed.
// / One that is not root's is made root's first, as -fp makes the running tree root's. Root runs what is in it, so one that cannot be is not taken, & nor is one PHP
// / cannot load. The one it replaces is kept as keepSetAsideConfig() keeps one. The note is written before the file is, so a start that cannot write either never goes round again.
function takeMountedConfig($hostedLoc, $applicationLoc) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfigWasTaken = $TakingFailed = FALSE;
  $TakeLines = array();
  $mountedConfig = $installedConfig = $configText = $readNotice = $resolvedPath = $trustNotice = $failNotice = $notedSum = $keptPath = '';
  $configWasRead = $configIsTrusted = $configIsLoaded = $noteIsThere = $nothingIsLost = FALSE;
  $settingHashes = $addedSettings = array();
  $configIsComplete = FALSE;
  $mountedConfig = rtrim((string)$hostedLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php';
  $installedConfig = rtrim((string)$applicationLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php';
  if ((string)@realpath((string)$hostedLoc) !== (string)@realpath((string)$applicationLoc) && configIsTheAdministrators($mountedConfig, $hostedLoc, $applicationLoc) && !filesAreIdentical($mountedConfig, $installedConfig)) {
    list ($configWasRead, $configText, $readNotice) = readFileWithoutFollowing($mountedConfig, 16777216);
    list ($noteIsThere, $notedSum) = mountedConfigNote();
    if (!$configWasRead) $failNotice = $readNotice;
    else if ($notedSum !== hash('sha256', $configText)) {
      list ($configIsTrusted, $resolvedPath, $trustNotice) = pathIsTrustedByRoot($mountedConfig);
      if (!$configIsTrusted) {
        changeOwnerWithoutFollowing($mountedConfig, 'root', 'root');
        @chmod($mountedConfig, 0644);
        purgeSensitiveMemory($EnableMemoryProtection, $resolvedPath, $trustNotice);
        list ($configIsTrusted, $resolvedPath, $trustNotice) = pathIsTrustedByRoot($mountedConfig); }
      if (!$configIsTrusted) $failNotice = $trustNotice.' Make it root\'s on the host, & one no other account may write.';
      else {
        list ($configIsLoaded, $settingHashes, $readNotice) = loadConfigSettings($mountedConfig);
        if (!$configIsLoaded) $failNotice = 'PHP could not load it. '.$readNotice;
        else {
          list ($nothingIsLost, $readNotice, $keptPath) = keepSetAsideConfig($applicationLoc, $mountedConfig);
          if (!$nothingIsLost) $failNotice = 'The one it was to replace could not be kept. '.$readNotice;
          else {
            list ($noteIsThere) = mountedConfigNote($configText);
            if ($noteIsThere) $ConfigWasTaken = carryConfigFile($mountedConfig, $installedConfig);
            if (!$ConfigWasTaken) $failNotice = 'It could not be written into '.$applicationLoc.'.'; } } } }
    if ($ConfigWasTaken) {
      $TakeLines[] = array('Settings', 'config.php is the one mounted at '.$mountedConfig.', which was changed on the host.');
      list ($configIsComplete, $addedSettings) = completeCarriedConfig($applicationLoc, $configText);
      if (count($addedSettings) > 0) $TakeLines[] = array('Added', 'This release needs setting(s) it lacked, so each was added at its default. $'.implode(', $', $addedSettings));
      if ($keptPath !== '') $TakeLines = array_merge($TakeLines, describeSetAsideConfig($keptPath, $mountedConfig, TRUE)); }
    else if ($failNotice !== '') {
      $TakingFailed = TRUE;
      $TakeLines[] = array('Not used', $mountedConfig.' was changed on the host, & could not be used, so the settings are as they were. '.$failNotice);
      warningEntry('The config.php mounted at '.$mountedConfig.' was changed, & could not be used, so the settings are as they were. '.$failNotice); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TakeLines is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $mountedConfig, $installedConfig, $configText, $readNotice, $resolvedPath, $trustNotice, $failNotice, $notedSum, $keptPath, $configWasRead, $configIsTrusted, $configIsLoaded, $noteIsThere, $nothingIsLost, $settingHashes, $addedSettings, $configIsComplete, $hostedLoc, $applicationLoc);
  return array($ConfigWasTaken, $TakingFailed, $TakeLines); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what a config.php that was put aside sets otherwise than the one in use, from HRConvert2 v4.5.1.
// / Accepts the copy keepSetAsideConfig() made, the config.php in use & whether that is one an administrator mounted over a container image's, in that order.
// / Returns the lines that tell an administrator, each a label & a text.
// / Both are read as text & neither is run. A setting only one of the two has is not named, & nor is the version stamp.
// / A mounted one is put right on the host, because each new container is given it again.
function describeSetAsideConfig($keptPath, $configInUse, $useIsMounted = FALSE) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AsideLines = array();
  $asideWasRead = $currentWasRead = FALSE;
  $asideSettings = $currentSettings = $asideValues = $differingNames = $settingRecord = array();
  list ($asideWasRead, $asideSettings) = readConfigSettings((string)@file_get_contents((string)$keptPath));
  list ($currentWasRead, $currentSettings) = readConfigSettings((string)@file_get_contents((string)$configInUse));
  foreach ($asideSettings as $settingRecord) $asideValues[$settingRecord['Name']] = $settingRecord['Plain'];
  foreach ($currentSettings as $settingRecord) if ($settingRecord['Name'] !== 'ConfigVersion' && isset($asideValues[$settingRecord['Name']]) && $asideValues[$settingRecord['Name']] !== $settingRecord['Plain']) $differingNames[$settingRecord['Name']] = '$'.$settingRecord['Name'];
  $AsideLines[] = array('Put aside', 'The config.php an install or update put aside is kept as '.$keptPath.'.');
  if (!$asideWasRead or !$currentWasRead) $AsideLines[] = array('', 'It could not be compared with the one in use. Read it, if you once lost your settings.');
  else if (count($differingNames) === 0) $AsideLines[] = array('', 'It sets nothing otherwise than the one in use.');
  else {
    $AsideLines[] = array('', 'It sets '.count($differingNames).' setting(s) otherwise than the one in use. '.implode(', ', $differingNames).'.');
    if ($useIsMounted) $AsideLines[] = array('', 'If those are your settings, set them in the file on the host that is mounted at '.$configInUse.'.');
    else $AsideLines[] = array('', 'If those are your settings, copy it over '.$configInUse.', then run --config --repair & -fp.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $asideWasRead, $currentWasRead, $asideSettings, $currentSettings, $asideValues, $differingNames, $settingRecord, $keptPath, $configInUse, $useIsMounted);
  return $AsideLines; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to install the tree that is running into the application folder.
// / Accepts the running tree, the application folder & the backup location, in that order.
// / Returns whether it was installed, a sentence saying what happened, the lines that say what became of the settings & whether config.php went
// / across whole, in that order.
// /
// / The application lives in the data location, outside the web root, & is root's.
// / Only the entries the contract names in $EngineApplicationLayout are copied, so nothing else in the folder a release was unpacked into is taken along.
// / The DATA tree stays where the web server serves it.
// / The copy is made in a folder only root can enter, beside the application folder, & renamed into place, so the application folder holds the whole old installation or the whole new one.
// / The one it replaces is kept as the backup, as an update keeps one. One the backup cannot hold waits beside the application folder
// / until the new one is in place, & is removed then. Where the new one cannot be put in place, the one it replaces is put back.
// / Nothing is removed from the application folder before the new installation is in place.
// / The running tree must be one root trusts, & the folder the application lives in must be one only root can change, or nothing is copied.
// / The settings of the installation it replaces are kept, from HRConvert2 v4.5.1, & the release's own config.php is installed only where there is no
// / installation to keep any of. The kernel found that installation as this process started, & keepInstalledConfig() gives its settings to the staged copy, so the
// / installation is never in place without them. Where they cannot be kept nothing is installed.
// / The config.php the backup holds is kept before the backup is replaced, or nothing is installed. keepSetAsideConfig() says why.
// / A config.php its administrator mounted over a container image's & changed is installed with the release, as it always was, & the one it replaces is kept the same way.
// / The kernel names it in $MountedConfigFile, & adopts no other then.
function installApplicationTree($sourceTree, $applicationLoc, $backupLoc) {
  // / Set variables.
  global $EngineApplicationLayout, $InstalledConfigFile, $InstalledConfigNotice, $MountedConfigFile, $RunningAsRoot, $EnableMemoryProtection;
  $TreeWasInstalled = $ConfigIsCarried = FALSE;
  $InstallNotice = '';
  $SettingLines = array();
  $installedConfig = $keepNotice = $asidePathKept = '';
  $settingsAreKept = $nothingIsLost = FALSE;
  $sourcePath = $applicationPath = $applicationParent = $resolvedParent = $trustNotice = $treeNotice = $stagedPath = $layoutEntry = $entryNotice = $retireNotice = $installFailure = '';
  $asidePath = $placeStatus = $removalNotice = '';
  $parentIsTrusted = $treeIsTrusted = $entryWasCopied = $treeWasKept = $oldWasRemoved = FALSE;
  $filesCopied = $entryFiles = 0;
  $layoutEntries = $missingCode = array();
  $installedWasRead = FALSE;
  $sourcePath = rtrim((string)$sourceTree, DIRECTORY_SEPARATOR);
  $applicationPath = rtrim((string)$applicationLoc, DIRECTORY_SEPARATOR);
  $applicationParent = dirname($applicationPath);
  if (isset($EngineApplicationLayout) && is_array($EngineApplicationLayout)) $layoutEntries = $EngineApplicationLayout;
  if (!$RunningAsRoot) $InstallNotice = 'Only root installs the application.';
  else if (count($layoutEntries) === 0) $InstallNotice = 'The contract names no application layout in $EngineApplicationLayout, so nothing was installed.';
  else if ($sourcePath === '' or $applicationPath === '' or (string)@realpath($sourcePath) === $applicationPath) $InstallNotice = 'The running tree is the installed one, so there is nothing to install.';
  else {
    list ($parentIsTrusted, $resolvedParent, $trustNotice) = pathIsTrustedByRoot($applicationParent);
    if ($parentIsTrusted && $resolvedParent !== $applicationParent) $trustNotice = $applicationParent.' leads to '.$resolvedParent.'.';
    list ($treeIsTrusted, $treeNotice) = treeIsTrustedByRoot($sourcePath, array($sourcePath.DIRECTORY_SEPARATOR.'DATA'));
    // / A tree that lacks code the installation holds is not installed in its place, so a drop-in cannot replace the whole application.
    if ($parentIsTrusted && $treeIsTrusted && is_dir($applicationPath) && !is_link($applicationPath)) {
      list ($installedWasRead, $missingCode) = codeMissingFromTree($applicationPath, $sourcePath);
      if (!$installedWasRead) warningEntry('Part of the installation at '.$applicationPath.' could not be read, so the tree at '.$sourcePath.' was compared with the rest of it.'); }
    // / Each reason an installation that was attempted failed is kept apart from the notices above, & is the one that is warned about.
    if (!$parentIsTrusted or $resolvedParent !== $applicationParent) $installFailure = 'The folder the application lives in, '.$applicationParent.', can be changed by an account other than root, so nothing was installed. '.$trustNotice;
    else if (!$treeIsTrusted) $installFailure = 'The running tree at '.$sourcePath.' can be changed by an account other than root, so it was not installed. '.$treeNotice;
    else if (count($missingCode) > 0) $installFailure = 'The tree at '.$sourcePath.' lacks '.count($missingCode).' file(s) of code the installation at '.$applicationPath.' holds, '.$missingCode[0].' among them, so it was not installed. A drop-in holds only the files that changed. Unpack it into '.$applicationPath.' & run -fp there.';
    else if (is_link($applicationPath) or (file_exists($applicationPath) && !is_dir($applicationPath))) $installFailure = $applicationPath.' is not a folder, so nothing was installed.';
    else if ((string)$InstalledConfigNotice !== '') $installFailure = 'The settings of the installation it was to replace could not be read, so nothing was installed. '.$InstalledConfigNotice.' Look at that file, give it back to root with -fp run in that installation, & run this again.';
    else {
      $installedConfig = (string)$InstalledConfigFile;
      $stagedPath = $applicationParent.DIRECTORY_SEPARATOR.'.'.basename($applicationPath).'-install-'.bin2hex(random_bytes(8));
      if (!@mkdir($stagedPath, 0700) or !@chmod($stagedPath, 0700)) $installFailure = 'A folder to stage the installation in could not be created beside '.$applicationPath.'.';
      else {
        // / Each entry is a name at the top of the tree. A name that walks out of it is ignored,
        // / & an entry a release does not carry is skipped rather than refused.
        foreach ($layoutEntries as $layoutEntry) {
          $layoutEntry = basename((string)$layoutEntry);
          if ($layoutEntry === '' or $layoutEntry === '.' or $layoutEntry === '..' or (!file_exists($sourcePath.DIRECTORY_SEPARATOR.$layoutEntry) && !is_link($sourcePath.DIRECTORY_SEPARATOR.$layoutEntry))) continue;
          list ($entryWasCopied, $entryFiles, $entryNotice) = copyApplicationEntry($sourcePath.DIRECTORY_SEPARATOR.$layoutEntry, $stagedPath.DIRECTORY_SEPARATOR.$layoutEntry);
          $filesCopied = $filesCopied + (int)$entryFiles;
          if (!$entryWasCopied) {
            $installFailure = 'The running tree was not installed. '.$entryNotice;
            break; } }
        if ($installFailure === '' && !is_file($stagedPath.DIRECTORY_SEPARATOR.engineApplicationEntryPoint())) $installFailure = 'The running tree holds no '.engineApplicationEntryPoint().', so it was not installed.';
        if ($installFailure === '' && $installedConfig !== '') {
          list ($settingsAreKept, $keepNotice, $ConfigIsCarried, $SettingLines) = keepInstalledConfig($installedConfig, $stagedPath, $sourcePath.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php');
          if (!$settingsAreKept) $installFailure = 'The settings of the installation it was to replace could not be kept, so nothing was installed. '.$keepNotice; }
        if ($installFailure === '' && is_dir($applicationPath) && file_exists(rtrim((string)$backupLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php')) {
          list ($nothingIsLost, $keepNotice, $asidePathKept) = keepSetAsideConfig($backupLoc, $applicationPath.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php');
          if (!$nothingIsLost) $installFailure = 'The config.php an earlier install put aside in '.$backupLoc.' could not be kept, so nothing was installed. '.$keepNotice.' Move it out of there by hand, & run this again.';
          else if ($asidePathKept !== '') $SettingLines = array_merge($SettingLines, describeSetAsideConfig($asidePathKept, $applicationPath.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php')); }
        // / The one in the data location gives way to one its administrator mounted, so it is kept too.
        if ($installFailure === '' && (string)$MountedConfigFile !== '') {
          purgeSensitiveMemory($EnableMemoryProtection, $keepNotice, $asidePathKept);
          list ($nothingIsLost, $keepNotice, $asidePathKept) = keepSetAsideConfig($applicationPath, $MountedConfigFile);
          if (!$nothingIsLost) $installFailure = 'The config.php of the installation it was to replace could not be kept, so nothing was installed. '.$keepNotice;
          else {
            // / It is the installation's from here on, so it is given what this release needs that it lacks, as one that was carried across is.
            $ConfigIsCarried = TRUE;
            $SettingLines[] = array('Settings', 'config.php is the one mounted at '.$MountedConfigFile.', because it sets something otherwise than this release does.');
            if ($asidePathKept !== '') $SettingLines = array_merge($SettingLines, describeSetAsideConfig($asidePathKept, $MountedConfigFile, TRUE)); } }
        // / The installation it replaces is moved aside first, to the backup or beside the application folder.
        if ($installFailure === '' && is_dir($applicationPath)) {
          list ($treeWasKept, $retireNotice) = retireApplicationTree($applicationPath, $backupLoc);
          $asidePath = $treeWasKept ? rtrim((string)$backupLoc, DIRECTORY_SEPARATOR) : oldInstallationPath($applicationPath); }
        if ($installFailure === '' && (file_exists($applicationPath) or is_link($applicationPath))) $installFailure = 'The installation at '.$applicationPath.' could not be moved aside, so the new one was not put in its place.';
        else if ($installFailure === '') {
          list ($TreeWasInstalled, $placeStatus) = placeStagedTree($stagedPath, $applicationPath, $asidePath);
          if ($TreeWasInstalled) $InstallNotice = 'Installed '.$filesCopied.' file(s) from '.$sourcePath.' into '.$applicationPath.'.'.($retireNotice === '' ? '' : ' '.$retireNotice);
          else if ($placeStatus === 'restored') $installFailure = 'The staged installation could not be moved into '.$applicationPath.', so the installation it would have replaced was put back.';
          else if ($placeStatus === 'unrestored') $installFailure = 'The staged installation could not be moved into '.$applicationPath.', & the installation it would have replaced could not be put back from '.$asidePath.'. Move it back by hand.';
          else $installFailure = 'The staged installation could not be moved into '.$applicationPath.'.';
          // / One the backup could not hold is removed only once the new one is in place, & once its config.php is kept, from HRConvert2 v4.5.1, where the
          // / new one was not given it whole. A list an update puts back is in no other file.
          if ($TreeWasInstalled && !$treeWasKept && $asidePath !== '' && $installedConfig !== '') {
            purgeSensitiveMemory($EnableMemoryProtection, $keepNotice, $asidePathKept);
            list ($nothingIsLost, $keepNotice, $asidePathKept) = keepSetAsideConfig($asidePath, $applicationPath.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php');
            if ($asidePathKept !== '') $SettingLines = array_merge($SettingLines, describeSetAsideConfig($asidePathKept, $applicationPath.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php')); }
          if ($TreeWasInstalled && !$treeWasKept && $asidePath !== '' && ($nothingIsLost or $installedConfig === '')) list ($oldWasRemoved, $removalNotice) = removeTreeWithoutFollowing($asidePath);
          else if ($TreeWasInstalled && !$treeWasKept && $asidePath !== '') $removalNotice = 'Its config.php could not be kept elsewhere. '.$keepNotice;
          if ($TreeWasInstalled && !$treeWasKept && $asidePath !== '' && !$oldWasRemoved) warningEntry('The installation it replaced is left at '.$asidePath.', & could not be removed. '.$removalNotice.' Remove it by hand.'); }
        // / A staged copy that was not moved into place is removed. It is root's & only root can enter it.
        // / This does not use sandboxCommand(), because it removes the application's own staged tree, which only the host can reach.
        if (!$TreeWasInstalled && is_dir($stagedPath)) exec('rm -rf '.escapeshellarg($stagedPath).' 2>&1'); } } }
  // / A failure is set only where installing was attempted, & it is the notice the caller is handed.
  if ($installFailure !== '') {
    $InstallNotice = $installFailure;
    warningEntry($installFailure); }
  else if ($TreeWasInstalled) logEntry($InstallNotice);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $installedWasRead, $missingCode, $sourcePath, $applicationPath, $applicationParent, $resolvedParent, $trustNotice, $treeNotice, $stagedPath, $layoutEntry, $entryNotice, $retireNotice, $installFailure, $asidePath, $placeStatus, $removalNotice, $parentIsTrusted, $treeIsTrusted, $entryWasCopied, $treeWasKept, $oldWasRemoved, $filesCopied, $entryFiles, $layoutEntries, $installedConfig, $keepNotice, $asidePathKept, $settingsAreKept, $nothingIsLost, $sourceTree, $applicationLoc, $backupLoc);
  return array($TreeWasInstalled, $InstallNotice, $SettingLines, $ConfigIsCarried); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list what the hosted location should hold, apart from DATA.
// / Accepts the application folder. Returns the files by their path below the hosted location,
// / each with the path it is copied from or an empty string for the loader, & the folders they
// / need, parents first, in that order.
// / A browser fetches the static files of the folders the contract names in
// / $EngineHostedAssetFolders, so each file of a type $EngineHostedAssetTypes names is copied.
// / Nothing else is. The application is read & never written, & a link in it is passed over.
function hostedLocationPlan($applicationLoc) {
  // / Set variables.
  global $EngineHostedAssetFolders, $EngineHostedAssetTypes, $EnableMemoryProtection;
  $PlannedFiles = $PlannedFolders = array();
  $applicationPath = $assetFolder = $currentFolder = $childName = $childPath = $relativePath = '';
  $pendingFolders = $childNames = $childStatus = $assetTypes = array();
  $applicationPath = rtrim((string)$applicationLoc, DIRECTORY_SEPARATOR);
  $PlannedFiles[engineApplicationEntryPoint()] = '';
  if (is_file($applicationPath.DIRECTORY_SEPARATOR.'index.html') && !is_link($applicationPath.DIRECTORY_SEPARATOR.'index.html')) $PlannedFiles['index.html'] = $applicationPath.DIRECTORY_SEPARATOR.'index.html';
  if (isset($EngineHostedAssetTypes) && is_array($EngineHostedAssetTypes)) $assetTypes = array_map('strtolower', $EngineHostedAssetTypes);
  if (isset($EngineHostedAssetFolders) && is_array($EngineHostedAssetFolders)) {
    foreach ($EngineHostedAssetFolders as $assetFolder) {
      $assetFolder = basename((string)$assetFolder);
      if ($assetFolder === '' or $assetFolder === '.' or $assetFolder === '..') continue;
      $pendingFolders = array($assetFolder);
      while (count($pendingFolders) > 0) {
        $currentFolder = array_shift($pendingFolders);
        clearstatcache(TRUE, $applicationPath.DIRECTORY_SEPARATOR.$currentFolder);
        $childStatus = @lstat($applicationPath.DIRECTORY_SEPARATOR.$currentFolder);
        if (!is_array($childStatus) or ((int)$childStatus['mode'] & 0170000) !== 0040000) continue;
        $childNames = @scandir($applicationPath.DIRECTORY_SEPARATOR.$currentFolder);
        if (!is_array($childNames)) continue;
        foreach (array_diff($childNames, array('.', '..')) as $childName) {
          $relativePath = $currentFolder.DIRECTORY_SEPARATOR.$childName;
          $childPath = $applicationPath.DIRECTORY_SEPARATOR.$relativePath;
          clearstatcache(TRUE, $childPath);
          $childStatus = @lstat($childPath);
          if (!is_array($childStatus)) continue;
          if (((int)$childStatus['mode'] & 0170000) === 0040000) $pendingFolders[] = $relativePath;
          else if (((int)$childStatus['mode'] & 0170000) === 0100000 && in_array(strtolower(pathinfo($childName, PATHINFO_EXTENSION)), $assetTypes, TRUE)) $PlannedFiles[$relativePath] = $childPath; } } } }
  // / The folders are the ones the files need & no others, each listed before what it holds.
  foreach (array_keys($PlannedFiles) as $relativePath) {
    for ($currentFolder = dirname($relativePath); $currentFolder !== '.' && $currentFolder !== DIRECTORY_SEPARATOR && $currentFolder !== ''; $currentFolder = dirname($currentFolder)) $PlannedFolders[] = $currentFolder; }
  $PlannedFolders = array_values(array_unique($PlannedFolders));
  usort($PlannedFolders, function($firstFolder, $secondFolder) { return substr_count($firstFolder, DIRECTORY_SEPARATOR) - substr_count($secondFolder, DIRECTORY_SEPARATOR); });
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / Neither $PlannedFiles nor $PlannedFolders is purged, because both are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $applicationPath, $assetFolder, $currentFolder, $childName, $childPath, $relativePath, $pendingFolders, $childNames, $childStatus, $assetTypes, $applicationLoc);
  return array($PlannedFiles, $PlannedFolders); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether two files hold the same bytes.
// / Accepts both paths. Returns TRUE when both are plain files & their contents match.
// / Both are read through the kernel, so a link or a FIFO in either place is never followed.
function filesAreIdentical($firstPath, $secondPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FilesMatch = $firstWasRead = $secondWasRead = FALSE;
  $firstContents = $secondContents = $readNotice = '';
  if (@filesize((string)$firstPath) === @filesize((string)$secondPath)) {
    list ($firstWasRead, $firstContents, $readNotice) = readFileWithoutFollowing($firstPath, 268435456);
    if ($firstWasRead) list ($secondWasRead, $secondContents, $readNotice) = readFileWithoutFollowing($secondPath, 268435456);
    $FilesMatch = ($firstWasRead && $secondWasRead && $firstContents === $secondContents); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $firstWasRead, $secondWasRead, $firstContents, $secondContents, $readNotice, $firstPath, $secondPath);
  return $FilesMatch; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove from the hosted location what is only a copy of the installed application.
// / Accepts the hosted path, the matching path in the application, the path below the hosted
// / location, the files the hosted location keeps & a boolean permitting removal, in that order.
// / Returns how many names were removed, & how many were left because they differ, in that order.
// /
// / A name is removed only when the application holds the same bytes under the same name.
// / What an administrator keeps there, & a release unpacked there & not installed, is never removed, because neither has a copy anywhere else.
// / The config.php a release brought is removed as well where it is the one the installed release ships, from HRConvert2 v4.5.1, because an
// / install keeps the installation's settings & leaves the release's behind. One somebody changed is left, & where it sets anything otherwise the install
// / has said it was not used.
// / A folder is entered only when root alone can change it, & is removed only once it is empty.
// / The hosted location's own files are kept.
function removeHostedCopies($hostedPath, $applicationPath, $relativePath, $keptFiles, $mayRepair) {
  // / Set variables.
  global $RunningInContainer, $EnableMemoryProtection;
  $NamesRemoved = $NamesLeft = 0;
  $entryStatus = $childNames = array();
  $childName = $resolvedPath = $trustNotice = $removalNotice = $keptPath = '';
  $childRemoved = $childLeft = 0;
  $folderIsTrusted = $nameWasRemoved = $folderIsNeeded = FALSE;
  clearstatcache(TRUE, (string)$hostedPath);
  $entryStatus = @lstat((string)$hostedPath);
  if (!is_array($entryStatus) or array_key_exists((string)$relativePath, $keptFiles)) $NamesLeft = 0;
  // / A config.php mounted over a container image's cannot be removed, & is its administrator's or the image's own, from HRConvert2 v4.5.1.
  else if ((string)$relativePath === 'Resources'.DIRECTORY_SEPARATOR.'config.php' && !empty($RunningInContainer) && fileIsMountedOver((string)$hostedPath, dirname(dirname((string)$hostedPath)))) $NamesLeft = 0;
  else if (((int)$entryStatus['mode'] & 0170000) === 0040000) {
    list ($folderIsTrusted, $resolvedPath, $trustNotice) = pathIsTrustedByRoot((string)$hostedPath);
    $childNames = $folderIsTrusted ? @scandir((string)$hostedPath) : FALSE;
    if (!is_array($childNames)) $NamesLeft = 1;
    else {
      foreach (array_diff($childNames, array('.', '..')) as $childName) {
        list ($childRemoved, $childLeft) = removeHostedCopies($hostedPath.DIRECTORY_SEPARATOR.$childName, $applicationPath.DIRECTORY_SEPARATOR.$childName, $relativePath.DIRECTORY_SEPARATOR.$childName, $keptFiles, $mayRepair);
        $NamesRemoved = $NamesRemoved + $childRemoved;
        $NamesLeft = $NamesLeft + $childLeft; }
      // / A folder the hosted location still needs stays, even emptied, & so does one with
      // / anything left in it. rmdir refuses a folder that is not empty.
      foreach (array_keys($keptFiles) as $keptPath) if (strpos((string)$keptPath, $relativePath.DIRECTORY_SEPARATOR) === 0) $folderIsNeeded = TRUE;
      if ($mayRepair && !$folderIsNeeded && count(array_diff((array)@scandir((string)$hostedPath), array('.', '..'))) === 0 && @rmdir((string)$hostedPath)) $NamesRemoved++; } }
  else if (((int)$entryStatus['mode'] & 0170000) === 0100000 && (filesAreIdentical($hostedPath, $applicationPath) or ((string)$relativePath === 'Resources'.DIRECTORY_SEPARATOR.'config.php' && configIsTheReleases($hostedPath, dirname(dirname((string)$applicationPath)))))) {
    if ($mayRepair) list ($nameWasRemoved, $removalNotice) = removeFileWithoutFollowing((string)$hostedPath);
    if ($nameWasRemoved) $NamesRemoved = 1;
    else $NamesLeft = 1; }
  else $NamesLeft = 1;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryStatus, $childNames, $childName, $resolvedPath, $trustNotice, $removalNotice, $keptPath, $childRemoved, $childLeft, $folderIsTrusted, $nameWasRemoved, $folderIsNeeded, $hostedPath, $applicationPath, $relativePath, $keptFiles, $mayRepair);
  return array($NamesRemoved, $NamesLeft); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove static files the hosted location no longer needs.
// / Accepts the hosted location, the application folder, the files the hosted location keeps,
// / the folders they need & a boolean permitting removal, in that order.
// / Returns how many names were removed & how many would have been, in that order.
// / A static file in one of those folders that the application no longer has at all was copied
// / there by an earlier release, so it is this application's to remove. Anything else is left.
function removeStaleHostedAssets($hostedLoc, $applicationLoc, $plannedFiles, $plannedFolders, $mayRepair) {
  // / Set variables.
  global $EngineHostedAssetTypes, $EnableMemoryProtection;
  $AssetsRemoved = $AssetsStale = 0;
  $plannedFolder = $childName = $relativePath = $removalNotice = $resolvedPath = $trustNotice = '';
  $childNames = $childStatus = $assetTypes = array();
  $folderIsTrusted = $nameWasRemoved = FALSE;
  if (isset($EngineHostedAssetTypes) && is_array($EngineHostedAssetTypes)) $assetTypes = array_map('strtolower', $EngineHostedAssetTypes);
  foreach ($plannedFolders as $plannedFolder) {
    list ($folderIsTrusted, $resolvedPath, $trustNotice) = pathIsTrustedByRoot($hostedLoc.DIRECTORY_SEPARATOR.$plannedFolder);
    $childNames = $folderIsTrusted ? @scandir($hostedLoc.DIRECTORY_SEPARATOR.$plannedFolder) : FALSE;
    if (!is_array($childNames)) continue;
    foreach (array_diff($childNames, array('.', '..')) as $childName) {
      $relativePath = $plannedFolder.DIRECTORY_SEPARATOR.$childName;
      clearstatcache(TRUE, $hostedLoc.DIRECTORY_SEPARATOR.$relativePath);
      $childStatus = @lstat($hostedLoc.DIRECTORY_SEPARATOR.$relativePath);
      if (!is_array($childStatus) or ((int)$childStatus['mode'] & 0170000) !== 0100000 or array_key_exists($relativePath, $plannedFiles)) continue;
      if (!in_array(strtolower(pathinfo($childName, PATHINFO_EXTENSION)), $assetTypes, TRUE) or file_exists($applicationLoc.DIRECTORY_SEPARATOR.$relativePath) or is_link($applicationLoc.DIRECTORY_SEPARATOR.$relativePath)) continue;
      $AssetsStale++;
      $nameWasRemoved = FALSE;
      if ($mayRepair) list ($nameWasRemoved, $removalNotice) = removeFileWithoutFollowing($hostedLoc.DIRECTORY_SEPARATOR.$relativePath);
      if ($nameWasRemoved) $AssetsRemoved++; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $plannedFolder, $childName, $relativePath, $removalNotice, $resolvedPath, $trustNotice, $childNames, $childStatus, $assetTypes, $folderIsTrusted, $nameWasRemoved, $hostedLoc, $applicationLoc, $plannedFiles, $plannedFolders, $mayRepair);
  return array($AssetsRemoved, $AssetsStale); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give one hosted folder to root, & only the folder.
// / Accepts the folder & a boolean permitting repair. Returns whether it is root's & 0755 now,
// / & whether anything had to change, in that order.
// / The folder above it is already root's, because the hosted location is put right from the
// / top down, so the name cannot be swapped while its owner & mode are set. A name that is not
// / a folder where a folder belongs is removed first, & the folder is made.
function holdHostedFolder($folderPath, $mayRepair) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderIsHeld = $FolderChanged = FALSE;
  $folderStatus = array();
  $folderType = 0;
  $ownerNotice = $removalNotice = '';
  $ownerWasChanged = $nameWasRemoved = FALSE;
  clearstatcache(TRUE, (string)$folderPath);
  $folderStatus = @lstat((string)$folderPath);
  if (is_array($folderStatus)) $folderType = ((int)$folderStatus['mode'] & 0170000);
  if (is_array($folderStatus) && $folderType === 0040000 && (int)$folderStatus['uid'] === 0 && (int)$folderStatus['gid'] === 0 && ((int)$folderStatus['mode'] & 07777) === 0755) $FolderIsHeld = TRUE;
  else if ($mayRepair) {
    $FolderChanged = TRUE;
    if (is_array($folderStatus) && $folderType !== 0040000) list ($nameWasRemoved, $removalNotice) = removeFileWithoutFollowing((string)$folderPath);
    if (!is_array($folderStatus) or $nameWasRemoved) @mkdir((string)$folderPath, 0755);
    else if ($folderType === 0040000 && ((int)$folderStatus['uid'] !== 0 or (int)$folderStatus['gid'] !== 0)) list ($ownerWasChanged, $ownerNotice) = changeOwnerWithoutFollowing((string)$folderPath, 'root', 'root');
    clearstatcache(TRUE, (string)$folderPath);
    $folderStatus = @lstat((string)$folderPath);
    if (is_array($folderStatus) && ((int)$folderStatus['mode'] & 0170000) === 0040000 && (int)$folderStatus['uid'] === 0) $FolderIsHeld = @chmod((string)$folderPath, 0755); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderStatus, $folderType, $ownerNotice, $removalNotice, $ownerWasChanged, $nameWasRemoved, $folderPath, $mayRepair);
  return array($FolderIsHeld, $FolderChanged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep the hosted location in step with the installed application.
// / Accepts the hosted location, the application folder & a boolean permitting repair.
// / Returns the status word, a sentence explaining it, & how many names were written & removed,
// / in that order.
// /
// / The hosted location is what the web server serves, & it holds nothing but what it must.
// / That is the loader in place of the entry point, the protection page, the static files a browser fetches, & DATA, which is the web server account's & is never entered here.
// / Every file is written by root through the kernel, so each is root's & 0644, & every folder the files need is root's & 0755.
// / It is changed only when it is recognizably this application's.
// / Its entry point must be the loader, the installed application's own entry point as it is straight after an install, or absent.
// / Any other entry point is a release unpacked there & not installed yet, & it is reported & left as it is, because running -fp from it is what installs it.
// / Nothing is removed unless the application holds the same bytes under the same name, so whatever else an administrator keeps there stays.
// / With repair forbidden it only reports, which is what the listener & -v ask for.
// / What a release left in it or beside it is named, & never removed.
// / A release unpacked or cloned there brings .git & .github, & a failed update of an older release can leave .old beside it.
// / The Apache configuration refuses all three, & a location otherwise in step is kept, which is benign, with them named.
function publishHostedLocation($hostedLoc, $applicationLoc, $mayRepair) {
  // / Set variables.
  global $EngineApplicationLayout, $RunningAsRoot, $EnableMemoryProtection;
  $PublishStatus = 'ok';
  $PublishDetail = '';
  $NamesWritten = $NamesRemoved = 0;
  $hostedPath = $applicationPath = $entryName = $hostedEntry = $applicationEntry = $loaderContents = $plannedPath = $sourcePath = $plannedFolder = $holdNotice = $writeNotice = $readNotice = $wantedContents = $hostedContents = $layoutEntry = $leftoverPath = '';
  $plannedFiles = $plannedFolders = $fileStatus = $layoutEntries = $leftoverPaths = array();
  $repairIsAllowed = $locationsOverlap = $hostedIsHeld = $entryIsOurs = $folderIsHeld = $folderChanged = $fileWasWritten = $wantedWasRead = $hostedWasRead = FALSE;
  $namesDiffering = $namesLeft = $namesFailed = $entryRemoved = $entryLeft = $assetsRemoved = $assetsStale = 0;
  $hostedPath = rtrim((string)$hostedLoc, DIRECTORY_SEPARATOR);
  $applicationPath = rtrim((string)$applicationLoc, DIRECTORY_SEPARATOR);
  $entryName = engineApplicationEntryPoint();
  $hostedEntry = $hostedPath.DIRECTORY_SEPARATOR.$entryName;
  $applicationEntry = $applicationPath.DIRECTORY_SEPARATOR.$entryName;
  $repairIsAllowed = ($mayRepair && $RunningAsRoot);
  $locationsOverlap = ($hostedPath === $applicationPath or strpos($hostedPath.DIRECTORY_SEPARATOR, $applicationPath.DIRECTORY_SEPARATOR) === 0 or strpos($applicationPath.DIRECTORY_SEPARATOR, $hostedPath.DIRECTORY_SEPARATOR) === 0);
  if (isset($EngineApplicationLayout) && is_array($EngineApplicationLayout)) $layoutEntries = $EngineApplicationLayout;
  // / The hosted location is made when it is missing, with any folder missing above it, below the
  // / first folder that exists & only root can change. createHeldFolder makes it 0700 & it is
  // / opened to 0755 at once, because the web server serves it.
  if ($hostedPath !== '' && $repairIsAllowed && !$locationsOverlap && is_file($applicationEntry) && !file_exists($hostedPath) && !is_link($hostedPath) && createHeldFolder($hostedPath) && @chmod($hostedPath, 0755)) $NamesWritten++;
  if ($hostedPath !== '') list ($hostedIsHeld, $holdNotice) = folderIsHeldForRoot($hostedPath);
  if ($hostedPath === '') {
    $PublishStatus = 'UNCONFIGURED';
    $PublishDetail = 'No hosted location is configured.'; }
  else if (!is_file($applicationEntry)) {
    $PublishStatus = 'NOT INSTALLED';
    $PublishDetail = 'Nothing is installed at '.$applicationPath.' yet, so there is nothing to serve.'; }
  else if ($locationsOverlap) {
    $PublishStatus = 'REFUSED';
    $PublishDetail = 'The hosted location '.$hostedPath.' & the installation '.$applicationPath.' overlap, so neither was changed.'; }
  else if (is_link($hostedPath)) {
    $PublishStatus = 'REFUSED';
    $PublishDetail = $hostedPath.' is a link, so it was left as it is.'; }
  else if (!is_dir($hostedPath)) {
    $PublishStatus = 'MISSING';
    $PublishDetail = $hostedPath.' does not exist, so the web server has nothing to serve. Run -fp as root to make it.'; }
  else if (!$hostedIsHeld or !pathIsSafeToModifyRecursively($hostedPath)) {
    $PublishStatus = 'REFUSED';
    $PublishDetail = $hostedPath.' is a system folder or could be replaced by another account, so it was left as it is. '.$holdNotice; }
  else {
    $entryIsOurs = ((!file_exists($hostedEntry) && !is_link($hostedEntry)) or fileIsApplicationLoader($hostedEntry) or filesAreIdentical($hostedEntry, $applicationEntry));
    if (!$entryIsOurs) {
      $PublishStatus = 'UNINSTALLED';
      $PublishDetail = $hostedEntry.' belongs to a release that is not installed, so the hosted location was left as it is. Run  sudo php '.$hostedEntry.' -fp  to install it.'; }
    else {
      list ($plannedFiles, $plannedFolders) = hostedLocationPlan($applicationPath);
      $loaderContents = applicationLoaderContents($applicationEntry);
      // / The hosted location itself first, then every folder the files need, parents first, so
      // / each is root's before anything inside it is touched. Then the static files a release no
      // / longer ships are removed, then every copy of the application, & then the files are written.
      list ($folderIsHeld, $folderChanged) = holdHostedFolder($hostedPath, $repairIsAllowed);
      if ($folderChanged && !$folderIsHeld) $namesFailed++;
      else if (!$folderIsHeld) $namesDiffering++;
      foreach ($plannedFolders as $plannedFolder) {
        list ($folderIsHeld, $folderChanged) = holdHostedFolder($hostedPath.DIRECTORY_SEPARATOR.$plannedFolder, $repairIsAllowed);
        if ($folderChanged && !$folderIsHeld) $namesFailed++;
        else if (!$folderIsHeld) $namesDiffering++; }
      list ($assetsRemoved, $assetsStale) = removeStaleHostedAssets($hostedPath, $applicationPath, $plannedFiles, $plannedFolders, $repairIsAllowed);
      $NamesRemoved = $NamesRemoved + $assetsRemoved;
      foreach ($layoutEntries as $layoutEntry) {
        $layoutEntry = basename((string)$layoutEntry);
        if ($layoutEntry === '' or $layoutEntry === '.' or $layoutEntry === '..') continue;
        list ($entryRemoved, $entryLeft) = removeHostedCopies($hostedPath.DIRECTORY_SEPARATOR.$layoutEntry, $applicationPath.DIRECTORY_SEPARATOR.$layoutEntry, $layoutEntry, $plannedFiles, $repairIsAllowed);
        $NamesRemoved = $NamesRemoved + $entryRemoved;
        $namesLeft = $namesLeft + $entryLeft; }
      foreach ($plannedFiles as $plannedPath => $sourcePath) {
        $wantedWasRead = $hostedWasRead = $fileWasWritten = FALSE;
        $wantedContents = $hostedContents = '';
        if ($sourcePath === '') {
          $wantedWasRead = TRUE;
          $wantedContents = $loaderContents; }
        else list ($wantedWasRead, $wantedContents, $readNotice) = readFileWithoutFollowing($sourcePath, 268435456);
        clearstatcache(TRUE, $hostedPath.DIRECTORY_SEPARATOR.$plannedPath);
        $fileStatus = @lstat($hostedPath.DIRECTORY_SEPARATOR.$plannedPath);
        if (is_array($fileStatus) && ((int)$fileStatus['mode'] & 0170000) === 0100000 && (int)$fileStatus['nlink'] === 1 && (int)$fileStatus['uid'] === 0 && ((int)$fileStatus['mode'] & 07777) === 0644) list ($hostedWasRead, $hostedContents, $readNotice) = readFileWithoutFollowing($hostedPath.DIRECTORY_SEPARATOR.$plannedPath, 268435456);
        if (!$wantedWasRead) $namesFailed++;
        else if ($hostedWasRead && $hostedContents === $wantedContents) continue;
        else if (!$repairIsAllowed) $namesDiffering++;
        else {
          list ($fileWasWritten, $writeNotice) = writeFileWithoutFollowing($hostedPath.DIRECTORY_SEPARATOR.$plannedPath, $wantedContents, 0644);
          if ($fileWasWritten) $NamesWritten++;
          else $namesFailed++; } }
      // / Without repair a stale static file is counted among what was left, & with it the file is
      // / gone before anything was counted.
      if (!$repairIsAllowed) $namesDiffering = $namesDiffering + $namesLeft;
      if ($namesFailed > 0) {
        $PublishStatus = 'FAILED';
        $PublishDetail = $namesFailed.' name(s) in '.$hostedPath.' could not be written. The log says which.'; }
      else if ($namesDiffering > 0) {
        $PublishStatus = 'DIFFERS';
        $PublishDetail = $namesDiffering.' name(s) in '.$hostedPath.' differ from what the installation at '.$applicationPath.' serves. Run -fp as root.'; }
      else if ($namesLeft > 0) {
        $PublishStatus = 'STRAY';
        $PublishDetail = $namesLeft.' name(s) in '.$hostedPath.' are not part of the installation & differ from it, so they were left. Remove them by hand.'; }
      else if ($NamesWritten > 0 or $NamesRemoved > 0) {
        $PublishStatus = 'repaired';
        $PublishDetail = 'Wrote '.$NamesWritten.' & removed '.$NamesRemoved.' name(s). Serves the loader & '.(count($plannedFiles) - 1).' other file(s).'; }
      else $PublishDetail = 'Serves the loader & '.(count($plannedFiles) - 1).' other file(s) from '.$applicationPath.'.'; } }
  if ($PublishStatus === 'ok' or $PublishStatus === 'repaired') {
    foreach (array($hostedPath.DIRECTORY_SEPARATOR.'.git', $hostedPath.DIRECTORY_SEPARATOR.'.github', $hostedPath.'.old') as $leftoverPath) if (file_exists($leftoverPath) or is_link($leftoverPath)) $leftoverPaths[] = $leftoverPath;
    if (count($leftoverPaths) > 0) {
      if ($PublishStatus === 'ok') $PublishStatus = 'kept';
      $PublishDetail = $PublishDetail.' Move '.implode(' & ', $leftoverPaths).' out of the web root. The Apache configuration refuses '.(count($leftoverPaths) === 1 ? 'it' : 'them').'.'; } }
  if (in_array($PublishStatus, array('FAILED', 'REFUSED', 'UNINSTALLED', 'STRAY'), TRUE) && $repairIsAllowed) warningEntry('The hosted location reported '.$PublishStatus.'. '.$PublishDetail);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $hostedPath, $applicationPath, $entryName, $hostedEntry, $applicationEntry, $loaderContents, $plannedPath, $sourcePath, $plannedFolder, $holdNotice, $writeNotice, $readNotice, $wantedContents, $hostedContents, $layoutEntry, $leftoverPath, $leftoverPaths, $plannedFiles, $plannedFolders, $fileStatus, $layoutEntries, $repairIsAllowed, $locationsOverlap, $hostedIsHeld, $entryIsOurs, $folderIsHeld, $folderChanged, $fileWasWritten, $wantedWasRead, $hostedWasRead, $namesDiffering, $namesLeft, $namesFailed, $entryRemoved, $entryLeft, $assetsRemoved, $assetsStale, $hostedLoc, $applicationLoc, $mayRepair);
  return array($PublishStatus, $PublishDetail, $NamesWritten, $NamesRemoved); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The Apache configuration that makes the hosted location run only the loader, every served location hand out inert downloads, & every data location refuse every request.
// / Only root writes it, so it lives here beside the rest of the repair.
// / The rules come from what the contract says each location is & from the hosted location it maps, so the contract can name a served location & can never write a rule.
// / Rules are written only for a served location inside the hosted location, & classifyServedLocations() says why.
// / The checks that prove the rules are in force are in Environment Core, which every request loads.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the rules that refuse every data location outright.
// / Accepts nothing. Returns the rules & the data locations that could not be refused, in that order.
// /
// / A data location is never served.
// / Its sessions, caches & logs belong to the web server account, which is the account that serves files, so one inside the document root hands them to anybody who guesses a name.
// / One outside it is still granted wherever the host grants a folder above it, as Debian grants all of /var/www, & is one Alias or one wider document root away from being served.
// / So each one is refused outright, as it is written & as it resolves, & no .htaccess inside it is read.
// / A data location that holds the hosted location is not refused, because that would refuse the application, & it is returned so the caller can say so.
// / A served location below one keeps the grant its own deeper block gives it, & one that is a data location is refused with it, as the data location's MISPLACED line explains.
// / The installation is inside the data location & is refused with it, because nothing in it is ever meant to be fetched.
function apacheDataLocationRules() {
  // / Set variables.
  global $EnableMemoryProtection;
  $LocationRules = '';
  $UnrefusedRoots = array();
  $dataRoot = $rootForm = $hostedLocation = '';
  // / The hosted location is the application's, read through the map as HostedLocation.
  $hostedLocation = (string)applicationSetting('HostedLocation', '');
  foreach (dataLocationRoots() as $dataRoot) {
    if (pathHoldsPath($dataRoot, $hostedLocation)) $UnrefusedRoots[] = $dataRoot;
    else foreach (pathForms($dataRoot) as $rootForm) $LocationRules = $LocationRules.'<Directory '.escapeApacheConfigPath($rootForm).'>'.PHP_EOL
      .'  Require all denied'.PHP_EOL
      .'  AllowOverride None'.PHP_EOL
      .'  Options None'.PHP_EOL
      .'</Directory>'.PHP_EOL; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / Neither $LocationRules nor $UnrefusedRoots is purged, because both are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $dataRoot, $rootForm, $hostedLocation);
  return array($LocationRules, $UnrefusedRoots); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the web server is running.
// / Accepts the Apache control program. Returns running, stopped or unknown.
// /
// / apachectl -k graceful starts a server that is not running.
// / So a reload is asked for only while the server is running, & a stopped one reads the configuration when it starts.
// / The server names its own pid file in its run configuration.
// / The process that file names must still be a web server, because a pid file outlives a crash & its number is used again.
function apacheIsRunning($controlBinary) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ServerState = 'unknown';
  $commandOutput = $pathMatch = array();
  $commandExitCode = 1;
  $processId = 0;
  $outputLine = $serverRoot = $pidPath = $pidFolder = $pidText = $processName = $readNotice = '';
  $pidWasRead = FALSE;
  // / This does not use sandboxCommand(), because it asks the web server how it runs, which nothing in a namespace could answer.
  exec(escapeshellarg((string)$controlBinary).' -t -D DUMP_RUN_CFG 2>/dev/null', $commandOutput, $commandExitCode);
  foreach ($commandOutput as $outputLine) {
    if (preg_match('/^ServerRoot: "(.+)"$/', trim((string)$outputLine), $pathMatch) === 1) $serverRoot = $pathMatch[1];
    if (preg_match('/^PidFile: "(.+)"$/', trim((string)$outputLine), $pathMatch) === 1) $pidPath = $pathMatch[1]; }
  // / A relative pid file is relative to the server root.
  if ($pidPath !== '' && $pidPath[0] !== DIRECTORY_SEPARATOR) $pidPath = rtrim($serverRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$pidPath;
  // / /var/run leads to /run almost everywhere & the kernel reads nothing through a link, so the
  // / folder is resolved first. A server that is not running leaves no pid file behind.
  if ($commandExitCode === 0 && $pidPath !== '') {
    $pidFolder = (string)@realpath(dirname($pidPath));
    if ($pidFolder === '') $ServerState = 'stopped';
    else {
      list ($pidWasRead, $pidText, $readNotice) = readFileWithoutFollowing($pidFolder.DIRECTORY_SEPARATOR.basename($pidPath), 64);
      if (!$pidWasRead && !is_array(@lstat($pidFolder.DIRECTORY_SEPARATOR.basename($pidPath)))) $ServerState = 'stopped';
      else if ($pidWasRead) {
        $processId = (int)trim($pidText);
        if ($processId > 1) $processName = trim((string)@file_get_contents('/proc/'.$processId.'/comm'));
        $ServerState = (preg_match('/^(apache2|httpd)/', $processName) === 1) ? 'running' : 'stopped'; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $commandOutput, $pathMatch, $commandExitCode, $processId, $outputLine, $serverRoot, $pidPath, $pidFolder, $pidText, $processName, $readNotice, $pidWasRead, $controlBinary);
  return $ServerState; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write & activate the Apache configuration the application needs.
// / Accepts a boolean permitting repair.
// / Returns a validity boolean & the number of locations written, in that order.
// /
// / The served location rules belong here, & the .htaccess is the fallback.
// / A .htaccess is read only where AllowOverride permits it, & Debian, Ubuntu & the php apache container ship AllowOverride None for /var/www.
// / A directive the override level does not allow makes the whole tree return 500, while server configuration drops & refuses nothing.
// /
// / Every path in this block is read from this installation, never typed, for the reason generateListenerService() gives.
// / A block naming a folder that no longer exists protects nothing while looking like it does.
// /
// / The data locations are refused in the same file, & apacheDataLocationRules() says why.
// /
// / The configuration is tested before it takes effect.
// / apachectl configtest runs on the written file, & a configuration that does not pass is withdrawn before anything reloads.
// / What was there before is put back exactly, & the test runs again to prove it.
// /
// / Root reads & writes this file through the kernel, as it does every other file it writes.
// / The write is atomic, so the web server never starts against half a file, & nothing is written through a link at the name.
// / A name the kernel cannot read as a plain file is left as it is & reported, because a file never examined cannot be put back.
// / Only a running server is reloaded, & apacheIsRunning() says why.
// / The file, the loader it lets run & the words it prints are named for the application.
// / This does not use sandboxCommand(), because it asks the web server to test its own configuration & to reload it, which only the host can do.
function verifyApacheConfiguration($mayRepair) {
  // / Set variables.
  global $RunningAsRoot, $Lol, $Verbose, $EnableMemoryProtection, $DirSep;
  $ConfigurationIsValid = TRUE;
  $ConfigurationsWritten = 0;
  $dropInContents = $dropInPath = $existingContents = $candidateDir = $enabledDir = $enabledPath = $configName = $servedNames = $rulesName = $servedPath = $servedRules = '';
  $controlBinary = $configTestOutput = $reloadOutput = $locationRules = $unrefusedRoot = $readNotice = $writeNotice = $restoreNotice = $serverState = '';
  $candidateDirectories = $unrefusedRoots = $previousContents = $servedPaths = array();
  $commandOutput = array();
  $commandExitCode = 0;
  $configTestPassed = $baselineTestPassed = $linkWasMade = $writtenThisRun = $moduleIsLoaded = FALSE;
  $dropInExists = $existingWasRead = $dropInWasWritten = $restoreWorked = FALSE;
  $moduleStatus = $hostedLocation = '';
  $configName = engineApplicationSlug().'.conf';
  // / The hosted location is the application's, read through the map as HostedLocation.
  $hostedLocation = (string)applicationSetting('HostedLocation', '');
  $servedPaths = servedLocations();
  $servedNames = servedLocationNames();
  // / What the rules are called in what this prints. HRConvert2's are the DATA rules, as they always
  // / were. An application that serves no location still has its loader & its data locations to
  // / guard, & its rules are only the Apache rules.
  $rulesName = ($servedNames === '') ? 'Apache' : $servedNames;
  // / An application with no hosted location is not served by a web server, so there is nothing to write.
  if ($hostedLocation === '') {
    $ConfigurationIsValid = FALSE;
    warningEntry('No hosted location is set, so the Apache configuration could not be built.'); }
  else {
    list ($locationRules, $unrefusedRoots) = apacheDataLocationRules();
    // / One block for each served location, each holding the same rules.
    foreach ($servedPaths as $servedPath) $servedRules = $servedRules.PHP_EOL
      .'# / THIS TREE HOLDS USER SUPPLIED BYTES & IS SERVED DIRECTLY BY THE WEB SERVER.'.PHP_EOL
      .'# / Every file a user uploads or converts is staged here so a browser can fetch it,'.PHP_EOL
      .'# / which means the server hands out attacker chosen content from this origin. For any'.PHP_EOL
      .'# / format a browser treats as ACTIVE that content is code; an SVG is served as'.PHP_EOL
      .'# / image/svg+xml & a <script> inside it executes.'.PHP_EOL
      .'# /'.PHP_EOL
      .'# / Content-Disposition closes that by handing the file over as a download, so it is'.PHP_EOL
      .'# / never rendered as a document. The CSP closes it a second time & independently.'.PHP_EOL
      .'# / X-Content-Type-Options does NOT close it; the type here is already correct, so'.PHP_EOL
      .'# / there is nothing to sniff. It is set for the neighbouring ambiguous type case only.'.PHP_EOL
      .'<Directory '.escapeApacheConfigPath($servedPath).'>'.PHP_EOL
      .'  # / A .htaccess in this tree cannot loosen what is set here.'.PHP_EOL
      .'  AllowOverride None'.PHP_EOL
      .'  Require all granted'.PHP_EOL
      .'  # / No listing, & nothing here is ever a program.'.PHP_EOL
      .'  # / No link here is followed, whoever owns it & whatever it names. Every file served'.PHP_EOL
      .'  # / from this tree is a plain file written into it, so a request for a link is'.PHP_EOL
      .'  # / answered 403. FollowSymLinks is the default on most builds, so both are named.'.PHP_EOL
      .'  Options -Indexes -ExecCGI -FollowSymLinks -SymLinksIfOwnerMatch'.PHP_EOL
      .'  # / index.html is the ONLY index. Without this, a request for the directory'.PHP_EOL
      .'  # / falls to whatever the server was configured to prefer, which on a default'.PHP_EOL
      .'  # / installation is index.php first. That name is refused by this application'.PHP_EOL
      .'  # / & cannot be staged, so the effect today is a 403 rather than a listing.'.PHP_EOL
      .'  # / Naming it explicitly serves the protection page instead of the 403, & stops'.PHP_EOL
      .'  # / this depending on what a server happens to prefer.'.PHP_EOL
      .'  # / A directive whose module is not loaded does not parse, & then this whole file is'.PHP_EOL
      .'  # / withdrawn, Header rules included. So each one that needs a module is guarded by it.'.PHP_EOL
      .'  <IfModule mod_dir.c>'.PHP_EOL
      .'    DirectoryIndex index.html'.PHP_EOL
      .'  </IfModule>'.PHP_EOL
      .'  <IfModule mod_headers.c>'.PHP_EOL
      .'    # / index.html is the document root protection page & is the one file here meant'.PHP_EOL
      .'    # / to render. It cannot be user supplied, because the application refuses to'.PHP_EOL
      .'    # / stage a file by that name.'.PHP_EOL
      .'    <FilesMatch "^(?!index\.html$).*$">'.PHP_EOL
      .'      Header always set Content-Disposition "attachment"'.PHP_EOL
      .'      Header always set X-Content-Type-Options "nosniff"'.PHP_EOL
      .'      Header always set Content-Security-Policy "default-src \'none\'; sandbox"'.PHP_EOL
      .'      Header always set Referrer-Policy "no-referrer"'.PHP_EOL
      .'    </FilesMatch>'.PHP_EOL
      .'  </IfModule>'.PHP_EOL
      .'  # / php_flag is legal here because server configuration is not subject to an'.PHP_EOL
      .'  # / override level. It must NEVER be written into a .htaccess, where it returns 500'.PHP_EOL
      .'  # / wherever AllowOverride does not grant Options.'.PHP_EOL
      .'  <IfModule mod_php.c>'.PHP_EOL
      .'    php_flag engine off'.PHP_EOL
      .'  </IfModule>'.PHP_EOL
      .'  <IfModule mod_mime.c>'.PHP_EOL
      .'    RemoveHandler .php .phtml .phps .php3 .php4 .php5 .php7 .php8 .phar .cgi .pl .py .sh'.PHP_EOL
      .'  </IfModule>'.PHP_EOL
      .'</Directory>'.PHP_EOL;
    $dropInContents = '# / Written by '.engineApplicationName().'. Do not edit by hand.'.PHP_EOL
      .'# / '.enginePolicyMarker().PHP_EOL
      .'# / Re-run  sudo php '.engineApplicationEntryPoint().' -fp  to rewrite this file.'.PHP_EOL
      .'# / Paths are read from this installation, so moving it moves these rules with it.'.PHP_EOL
      .PHP_EOL
      .'# / THE HOSTED LOCATION RUNS ONE PHP FILE, THE LOADER. '.engineApplicationName().' is installed outside the'.PHP_EOL
      .'# / web root, & everything else the web server serves from here is a static file, so a'.PHP_EOL
      .'# / PHP file anybody leaves here is refused rather than run.'.PHP_EOL
      .'<Directory '.escapeApacheConfigPath($hostedLocation).'>'.PHP_EOL
      .'  Options -Indexes'.PHP_EOL
      .'  <FilesMatch "\.(?i:php[0-9]?|phtml|phps|phar)$">'.PHP_EOL
      .'    Require all denied'.PHP_EOL
      .'  </FilesMatch>'.PHP_EOL
      .'  <Files "'.engineApplicationEntryPoint().'">'.PHP_EOL
      .'    Require all granted'.PHP_EOL
      .'  </Files>'.PHP_EOL
      .'  # / Uploads are capped here & in PHP at the same size. Apache 2.4.54 & later cap them at 1 GiB otherwise.'.PHP_EOL
      .'  LimitRequestBody '.(uploadCeilingMegabytes() * 1048576).PHP_EOL
      .'</Directory>'.PHP_EOL
      .PHP_EOL
      .'# / NOTHING A RELEASE LEFT IN OR BESIDE THE HOSTED LOCATION IS SERVED. A release unpacked or cloned'.PHP_EOL
      .'# / there brings .git & .github. Until v4.0.1 the updater moved the previous installation'.PHP_EOL
      .'# / aside beside it as .old, PHP files & all, & an update that failed left it there.'.PHP_EOL
      .'# / -fp names each one it finds, & removes none of them.'.PHP_EOL
      .'<Directory '.escapeApacheConfigPath(rtrim($hostedLocation, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'.git').'>'.PHP_EOL
      .'  Require all denied'.PHP_EOL
      .'</Directory>'.PHP_EOL
      .'<Directory '.escapeApacheConfigPath(rtrim($hostedLocation, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'.github').'>'.PHP_EOL
      .'  Require all denied'.PHP_EOL
      .'</Directory>'.PHP_EOL
      .'<Directory '.escapeApacheConfigPath(rtrim($hostedLocation, DIRECTORY_SEPARATOR).'.old').'>'.PHP_EOL
      .'  Require all denied'.PHP_EOL
      .'</Directory>'.PHP_EOL
      .$servedRules
      .($locationRules === '' ? '' : PHP_EOL
      .'# / THE DATA LOCATION IS NEVER SERVED, WHEREVER IT IS. Its sessions, caches & logs belong'.PHP_EOL
      .'# / to the account that serves files, so each data location is refused outright.'.PHP_EOL
      .$locationRules);
    // / Every layout this host might be running. Debian & Ubuntu separate available from
    // / enabled & need the link made; every other layout includes its directory outright.
    if (is_dir('/etc/apache2/conf-available')) $candidateDirectories[] = '/etc/apache2/conf-available';
    else if (is_dir('/etc/apache2/conf.d')) $candidateDirectories[] = '/etc/apache2/conf.d';
    if (is_dir('/etc/httpd/conf.d')) $candidateDirectories[] = '/etc/httpd/conf.d';
    if (empty($candidateDirectories)) {
      // / Not a failure. An installation may be behind a web server this application does
      // / not configure, & the exposure check is what establishes whether that matters.
      warningEntry('No Apache configuration directory was found, so the '.$rulesName.' rules were not written there.'.(count($servedPaths) === 0 ? '' : ' The '.$servedNames.'/.htaccess is the fallback & the exposure check reports whether it is in force.'));
      print('  '.str_pad('Skipped', 12).'No Apache configuration directory on this host.'.$Lol); }
    else {
      // / A data location that holds the application cannot be refused without refusing it too.
      foreach ($unrefusedRoots as $unrefusedRoot) {
        print('  '.str_pad('Skipped', 12).$unrefusedRoot.' holds what the web server serves. Not refused.'.$Lol);
        warningEntry('The data location '.$unrefusedRoot.' holds the hosted location, so the Apache configuration cannot refuse it without refusing '.engineApplicationName().' as well. Move the data location outside the web root.'); }
      // / The rules for a served location are Header directives, so the module they need is
      // / confirmed & enabled before the configuration that depends on it is written. Enabling it
      // / here means the single reload at the end of this function covers both. An application
      // / that serves no location writes no Header directive & needs no module.
      if (count($servedPaths) > 0) {
        list ($moduleIsLoaded, $moduleStatus) = verifyApacheModule('headers_module', $mayRepair);
        print('  '.str_pad(($moduleStatus === 'enabled' ? 'Enabled' : ($moduleStatus === 'ok' ? 'Present' : 'MISSING')), 12).'headers_module'.($moduleStatus === 'missing' ? ', the '.$servedNames.' rules will be skipped without it' : '').$Lol); }
      // / Establish whether this host's configuration parsed BEFORE we touched it, so a
      // / pre-existing fault is never mistaken for one of ours.
      $controlBinary = locateDependency('apachectl');
      if ($controlBinary === '') $controlBinary = locateDependency('apache2ctl');
      if ($controlBinary !== '') {
        exec(escapeshellarg($controlBinary).' configtest 2>&1', $commandOutput, $commandExitCode);
        $baselineTestPassed = ($commandExitCode === 0);
        $commandOutput = array(); }
      foreach ($candidateDirectories as $candidateDir) {
        $dropInPath = $candidateDir.$DirSep.$configName;
        clearstatcache(TRUE, $dropInPath);
        $dropInExists = is_array(@lstat($dropInPath));
        $existingWasRead = FALSE;
        $existingContents = $readNotice = '';
        if ($dropInExists) list ($existingWasRead, $existingContents, $readNotice) = readFileWithoutFollowing($dropInPath, 1048576);
        // / Nothing the application writes comes near a megabyte, & a file cut short cannot be put back.
        if ($existingWasRead && strlen($existingContents) >= 1048576) {
          $existingWasRead = FALSE;
          $readNotice = $dropInPath.' is far larger than anything '.engineApplicationName().' writes.'; }
        if ($dropInExists && !$existingWasRead) {
          $ConfigurationIsValid = FALSE;
          print('  '.str_pad('FAILED', 12).$dropInPath.' could not be examined & was left as it is.'.$Lol);
          warningEntry('The Apache configuration at '.$dropInPath.' could not be examined, so it was left as it is. Remove it & run the -fp argument again. '.$readNotice); }
        else if ($existingContents === $dropInContents) print('  '.str_pad('Unchanged', 12).$dropInPath.$Lol);
        else if (!$mayRepair or !$RunningAsRoot) {
          $ConfigurationIsValid = FALSE;
          print('  '.str_pad(($dropInExists ? 'Differs' : 'Missing'), 12).$dropInPath.$Lol); }
        else {
          list ($dropInWasWritten, $writeNotice) = writeFileWithoutFollowing($dropInPath, $dropInContents, 0644);
          if (!$dropInWasWritten) {
            $ConfigurationIsValid = FALSE;
            print('  '.str_pad('FAILED', 12).$dropInPath.$Lol);
            warningEntry('The Apache configuration could not be written. '.$writeNotice); }
          else {
            // / What was there is kept, so a configuration that fails its test can be put back exactly.
            $previousContents[$dropInPath] = ($dropInExists ? $existingContents : NULL);
            $ConfigurationsWritten++;
            $writtenThisRun = TRUE;
            print('  '.str_pad(($dropInExists ? 'Updated' : 'Written'), 12).$dropInPath.$Lol); } }
        // / Debian keeps enabled configuration as links. Made directly rather than through
        // / a2enconf, because a2enconf is a Debian script & this has to work without it.
        $enabledDir = '/etc/apache2/conf-enabled';
        if ($candidateDir === '/etc/apache2/conf-available' && is_dir($enabledDir)) {
          $enabledPath = $enabledDir.$DirSep.$configName;
          if (!file_exists($enabledPath) && $mayRepair && $RunningAsRoot) {
            $linkWasMade = @symlink('../conf-available/'.$configName, $enabledPath);
            if ($linkWasMade) print('  '.str_pad('Enabled', 12).$enabledPath.$Lol);
            else {
              $ConfigurationIsValid = FALSE;
              print('  '.str_pad('FAILED', 12).$enabledPath.$Lol);
              warningEntry('The '.engineApplicationName().' Apache configuration was written but could not be enabled at '.$enabledPath.'.'); } }
          else if (file_exists($enabledPath)) print('  '.str_pad('Enabled', 12).$enabledPath.$Lol); } }
      // / Prove it parses before anything reloads, & undo it if it does not.
      // / A configuration that does not parse takes the whole server down on the next
      // / restart, which would be a far worse outcome than the exposure this closes.
      if ($writtenThisRun or $moduleStatus === 'enabled') {
        $controlBinary = locateDependency('apachectl');
        if ($controlBinary === '') $controlBinary = locateDependency('apache2ctl');
        if ($controlBinary === '') {
          warningEntry('The Apache configuration was written but apachectl could not be found, so it was not tested. Run a configuration test & reload the web server by hand.');
          print('  '.str_pad('Note', 12).'apachectl not found. Test & reload the web server by hand.'.$Lol); }
        else {
          exec(escapeshellarg($controlBinary).' configtest 2>&1', $commandOutput, $commandExitCode);
          $configTestOutput = implode(' ', $commandOutput);
          $configTestPassed = ($commandExitCode === 0);
          // / Only withdraw for a fault that is ours.
          // / A host whose configuration ALREADY did not parse before this ran would
          // / otherwise have a perfectly good file removed & be told, wrongly, that
          // / the application wrote something invalid. The baseline was captured before the
          // / write for exactly this reason; a test that was already failing stays the
          // / administrator's problem & is reported as theirs.
          if (!$configTestPassed && !$baselineTestPassed) {
            warningEntry('The Apache configuration on this host did not parse BEFORE '.engineApplicationName().' wrote anything, so its file was kept & the pre-existing fault was left for the administrator. apachectl reported: '.trim($configTestOutput));
            print('  '.str_pad('Note', 12).'The Apache configuration did not parse before this ran.'.$Lol);
            print('  '.str_pad('', 12).'The '.engineApplicationName().' file was kept. Fix the existing fault & reload.'.$Lol); }
          else if (!$configTestPassed) {
            // / Put back exactly what was found. A file this run created is removed, a file it
            // / replaced is written back as it was, & the link goes only when this run made it.
            foreach ($previousContents as $dropInPath => $existingContents) {
              if ($existingContents === NULL) list ($restoreWorked, $restoreNotice) = removeFileWithoutFollowing($dropInPath);
              else list ($restoreWorked, $restoreNotice) = writeFileWithoutFollowing($dropInPath, $existingContents, 0644);
              if (!$restoreWorked) warningEntry('The Apache configuration at '.$dropInPath.' could not be put back as it was. '.$restoreNotice); }
            if ($linkWasMade) {
              list ($restoreWorked, $restoreNotice) = removeFileWithoutFollowing('/etc/apache2/conf-enabled/'.$configName);
              if (!$restoreWorked) warningEntry('The link that enabled the '.engineApplicationName().' Apache configuration could not be removed. '.$restoreNotice); }
            $ConfigurationIsValid = FALSE;
            $ConfigurationsWritten = 0;
            print('  '.str_pad('WITHDRAWN', 12).'Failed the syntax test. The previous configuration is back.'.$Lol);
            print('  '.str_pad('', 12).trim($configTestOutput).$Lol);
            errorEntry('The Apache configuration '.engineApplicationName().' wrote did not pass apachectl configtest & was withdrawn. The test reported: '.trim($configTestOutput), 504, FALSE);
            // / The test passed before anything was written, so it must pass again now. It is run
            // / again to prove that rather than to assume it.
            $commandOutput = array();
            exec(escapeshellarg($controlBinary).' configtest 2>&1', $commandOutput, $commandExitCode);
            if ($commandExitCode === 0) print('  '.str_pad('Tested', 12).'The previous configuration parses.'.$Lol);
            else {
              warningEntry('The Apache configuration still does not parse after '.engineApplicationName().' withdrew its file. Fix what apachectl configtest reports before the web server next starts. It reported: '.trim(implode(' ', $commandOutput)));
              print('  '.str_pad('Note', 12).'The configuration still does not parse. See the log.'.$Lol); } }
          else {
            print('  '.str_pad('Tested', 12).'The configuration parses.'.$Lol);
            // / A graceful reload finishes the requests already in flight & then picks up
            // / the new configuration. It cannot drop a connection & it cannot fail closed,
            // / because the test above already proved the configuration parses.
            $serverState = apacheIsRunning($controlBinary);
            if ($serverState === 'stopped') print('  '.str_pad('Not running', 12).'The web server was left stopped. It reads this configuration when it starts.'.$Lol);
            else if ($serverState !== 'running') {
              warningEntry('The Apache configuration was written & tested, but whether the web server is running could not be told, so it was not reloaded. Reload it by hand for the '.$rulesName.' rules to take effect.');
              print('  '.str_pad('Note', 12).'Could not tell whether the web server is running. Reload it by hand.'.$Lol); }
            else {
              $commandOutput = array();
              exec(escapeshellarg($controlBinary).' -k graceful 2>&1', $commandOutput, $commandExitCode);
              $reloadOutput = implode(' ', $commandOutput);
              if ($commandExitCode === 0) print('  '.str_pad('Reloaded', 12).'The web server picked up the new configuration.'.$Lol);
              else {
                warningEntry('The Apache configuration was written & tested but the web server could not be reloaded. Reload it by hand for the '.$rulesName.' rules to take effect.');
                print('  '.str_pad('Note', 12).'Could not reload the web server. Reload it by hand.'.$Lol); } } } } }
      if ($ConfigurationsWritten > 0) logEntry('Wrote Apache configuration to '.$ConfigurationsWritten.' location(s) for '.(count($servedPaths) === 0 ? $hostedLocation : implode(' & ', $servedPaths)).'.'); } }
  if ($Verbose) logEntry('Apache Configuration: '.count($candidateDirectories).' location(s) examined, '.$ConfigurationsWritten.' written.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $dropInContents, $dropInPath, $existingContents, $candidateDir, $enabledDir, $enabledPath, $configName, $servedNames, $rulesName, $servedPath, $servedRules, $controlBinary, $configTestOutput, $reloadOutput, $locationRules, $unrefusedRoot, $readNotice, $writeNotice, $restoreNotice, $serverState, $candidateDirectories, $unrefusedRoots, $previousContents, $servedPaths, $commandOutput, $commandExitCode, $configTestPassed, $baselineTestPassed, $linkWasMade, $writtenThisRun, $moduleIsLoaded, $dropInExists, $existingWasRead, $dropInWasWritten, $restoreWorked, $moduleStatus, $hostedLocation, $mayRepair);
  return array($ConfigurationIsValid, $ConfigurationsWritten); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to download an update package to a temporary location.
// / curl is used rather than wget, because GitHub redirects a tarball request twice & curl -L follows the chain.
// / The download is bounded by size & by time, so a hostile or broken source cannot fill the disk or hold the process open.
function downloadUpdatePackage($targetURL, $downloadPath) {
  // / Set variables.
  global $Verbose, $MaxUpdatePackageSize, $UpdateConnectionTimeout, $EnableMemoryProtection;
  $PackageDownloaded = FALSE;
  $curlCommand = '';
  $curlOutput = array();
  $curlExitCode = 1;
  if ($Verbose) logEntry('Downloading update package.');
  // / -q reads no .curlrc & has to come first, so no configuration file changes this request.
  // / -L follows redirects. -f fails on an HTTP error rather than writing the error page.
  // / --max-filesize refuses a package larger than the configured ceiling.
  // / --max-time bounds the whole transfer, not just the connection.
  $curlCommand = 'curl -q -L -f -s'
    .' --max-time '.(int)$UpdateConnectionTimeout
    .' --max-filesize '.(int)$MaxUpdatePackageSize
    .' -H '.escapeshellarg('User-Agent: '.engineApplicationName().'-Updater')
    .' -o '.escapeshellarg($downloadPath)
    .' '.escapeshellarg($targetURL).' 2>/dev/null';
// / This does not use sandboxCommand(), because it fetches the application's update over the network, which a sandbox with no network cannot reach.
  exec($curlCommand, $curlOutput, $curlExitCode);
  // / curl exits 22 on an HTTP error, which for a tag means the tag does not exist.
  if ($curlExitCode === 22) errorEntry('The requested update version does not exist at the update source!', 29002, FALSE);
  else if ($curlExitCode === 63) errorEntry('The update package is larger than the configured maximum!', 29003, FALSE);
  else if ($curlExitCode !== 0) errorEntry('Could not download the update package! Curl exited with code '.$curlExitCode.'.', 29004, FALSE);
  else if (!file_exists($downloadPath) or filesize($downloadPath) < 1024) errorEntry('The downloaded update package is empty or too small to be valid!', 29005, FALSE);
  else $PackageDownloaded = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $curlCommand, $curlOutput, $curlExitCode, $targetURL, $downloadPath);
  return $PackageDownloaded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find every setting a configuration file assigns, from v5.1.7.
// / Accepts the file's contents. Returns whether the file could be read & the settings it assigns, in that order.
// / Each setting is a record of its name, where its value starts, the value's length in bytes, the value as it is written, the
// / value without its comments & spaces, & whether it is an array. They are listed in the order the file assigns them.
// / From v5.1.8 a record says too where the statement begins, at its dollar sign, & ends, after its semicolon, where the comment
// / behind it on the same line ends, which is where the statement does if there is none, & which settings its value names.
// /
// / The file is read with PHP's tokenizer & never run, so a value written on several lines is found whole, & a semicolon, a
// / dollar sign or a brace inside a string or a comment is never taken for code.
// / A setting is an assignment that begins a statement outside every brace, which is how config.php writes each one.
// / The value without its comments & spaces is what two files are compared by, so a comment or an alignment that differs
// / is never taken for a different value.
function readConfigSettings($configContents) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SettingsWereRead = FALSE;
  $Settings = array();
  $configTokens = $settingRecord = array();
  $configToken = NULL;
  $tokenType = $tokenText = $settingName = $plainValue = $readingState = '';
  $byteOffset = $braceDepth = $valueDepth = $valueStart = $valueEnd = 0;
  $statementStart = 0;
  $valueUses = array();
  $valueIsArray = $tokenIsQuiet = $commentIsAwaited = FALSE;
  if (function_exists('token_get_all')) {
    $configTokens = token_get_all((string)$configContents);
    $SettingsWereRead = TRUE;
    // / A statement begins the file, & each begins again after a semicolon, a brace, a closing tag or text outside PHP.
    $readingState = 'statement';
    foreach ($configTokens as $configToken) {
      $tokenType = is_array($configToken) ? $configToken[0] : $configToken;
      $tokenText = is_array($configToken) ? $configToken[1] : $configToken;
      $tokenIsQuiet = (is_array($configToken) && in_array($configToken[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG), TRUE));
      // / Each comment behind a setting is that setting's, up to the end of the line or to whatever comes next on it.
      // / PHP before 8 counts the line break into a comment that ends with one, & that break is not the comment's.
      if ($commentIsAwaited && in_array($tokenType, array(T_COMMENT, T_DOC_COMMENT), TRUE)) $Settings[count($Settings) - 1]['CommentEnd'] = $byteOffset + strlen(rtrim($tokenText, "\r\n"));
      if ($commentIsAwaited && (!$tokenIsQuiet or preg_match('/^[ \t]*[\r\n]|[\r\n]$/', $tokenText) === 1)) $commentIsAwaited = FALSE;
      // / A value is read to the semicolon that closes it, whatever it holds & however many lines it takes.
      if ($readingState === 'value') {
        // / An assignment with nothing before its semicolon assigns nothing, & is not a setting.
        if (!$tokenIsQuiet && $tokenType === ';' && $valueDepth === 0 && $valueStart === -1) $readingState = 'statement';
        else if (!$tokenIsQuiet && $tokenType === ';' && $valueDepth === 0) {
          $settingRecord = array('Name' => $settingName, 'Start' => $valueStart, 'Length' => $valueEnd - $valueStart, 'Text' => (string)substr((string)$configContents, $valueStart, $valueEnd - $valueStart), 'Plain' => $plainValue, 'IsArray' => $valueIsArray, 'Begin' => $statementStart, 'End' => $byteOffset + 1, 'CommentEnd' => $byteOffset + 1, 'Uses' => array_values(array_unique($valueUses)));
          array_push($Settings, $settingRecord);
          $commentIsAwaited = TRUE;
          $readingState = 'statement'; }
        else if (!$tokenIsQuiet) {
          if ($valueStart === -1) {
            $valueStart = $byteOffset;
            $valueIsArray = ($tokenType === T_ARRAY or $tokenType === '['); }
          if (in_array($tokenType, array('(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), TRUE)) $valueDepth++;
          else if (in_array($tokenType, array(')', ']', '}'), TRUE)) $valueDepth--;
          if (in_array($tokenType, array(T_VARIABLE, T_STRING_VARNAME), TRUE)) $valueUses[] = ltrim($tokenText, '$');
          $plainValue = $plainValue.$tokenText;
          $valueEnd = $byteOffset + strlen($tokenText); } }
      else if (!$tokenIsQuiet) {
        // / Only a statement outside every brace can be a setting.
        if ($readingState === 'statement' && $braceDepth === 0 && $tokenType === T_VARIABLE) {
          $settingName = (string)substr($tokenText, 1);
          $statementStart = $byteOffset;
          $readingState = 'name'; }
        else if ($readingState === 'name' && $tokenType === '=') {
          $readingState = 'value';
          $valueStart = -1;
          $valueEnd = $valueDepth = 0;
          $plainValue = '';
          $valueUses = array();
          $valueIsArray = FALSE; }
        else {
          if (in_array($tokenType, array('{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), TRUE)) $braceDepth++;
          else if ($tokenType === '}') $braceDepth = max(0, $braceDepth - 1);
          if (in_array($tokenType, array(';', '{', '}', T_CLOSE_TAG, T_INLINE_HTML), TRUE)) $readingState = 'statement';
          else $readingState = 'other'; } }
      $byteOffset = $byteOffset + strlen($tokenText); }
    // / A value with no semicolon after it is not a setting, & says the file is not what config.php is.
    if ($readingState === 'value') $SettingsWereRead = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $Settings is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $configTokens, $settingRecord, $configToken, $tokenType, $tokenText, $settingName, $plainValue, $readingState, $byteOffset, $braceDepth, $valueDepth, $valueStart, $valueEnd, $statementStart, $valueUses, $valueIsArray, $tokenIsQuiet, $commentIsAwaited, $configContents);
  return array($SettingsWereRead, $Settings); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to merge the live configuration into a freshly downloaded one.
// / The NEW file provides the structure, the comments & the set of settings that exist.
// / The OLD file provides the values, for every setting that exists in both.
// / A setting that is new in this release keeps the new default.
// / A setting that was removed in this release is discarded with the old file, & is named, from v5.1.7.
// / A setting whose name was corrected is treated as a removal & an addition. No attempt
// / is made to guess that two differently spelled names mean the same thing.
// /
// / Arrays are not merged, so the new default is kept & the difference is reported.
// / An array cannot be rewritten without reformatting it, which would destroy the alignment & comments in the new file.
// / The administrator is told which arrays differed, so an intentional change can be reapplied by hand.
// / Each file is read by readConfigSettings(), from v5.1.7, so a setting written on several lines is found as one on a line is.
// / Until v5.1.7 a pattern needing the whole setting on one line was used, & an array on several lines was reset unnamed.
// / A value is replaced where it is written, & nothing else in the new file is touched, so every comment & alignment survives.
// / Returns whether it worked, the values carried over, the arrays reset & the settings dropped, in that order.
function mergeConfigFile($oldConfigPath, $newConfigPath) {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  $ConfigMerged = FALSE;
  $ChangedArrays = $PreservedSettings = $RetiredSettings = array();
  $oldSettings = $newSettings = $oldValues = $newNames = $replacements = $oldSetting = $newSetting = $replacement = array();
  $oldContents = $newContents = $mergedContents = $settingName = '';
  $oldWasRead = $newWasRead = FALSE;
  $bytesWritten = 0;
  // / Read every setting out of both files without executing either.
  // / The old file is trusted PHP, but reading it as tokens avoids any side effect &
  // / avoids polluting this scope with seventy variables.
  $oldContents = @file_get_contents($oldConfigPath);
  $newContents = @file_get_contents($newConfigPath);
  if ($oldContents === FALSE or $newContents === FALSE) errorEntry('Could not read a configuration file during the merge!', 29006, FALSE);
  else {
    list ($oldWasRead, $oldSettings) = readConfigSettings($oldContents);
    list ($newWasRead, $newSettings) = readConfigSettings($newContents);
    if (!$oldWasRead or !$newWasRead or count($newSettings) === 0) errorEntry('Could not merge the configuration file!', 29007, FALSE);
    else {
      // / A setting assigned twice takes its last value, as PHP would.
      foreach ($oldSettings as $oldSetting) $oldValues[$oldSetting['Name']] = $oldSetting;
      foreach ($newSettings as $newSetting) $newNames[$newSetting['Name']] = TRUE;
      // / A setting the old file has & the new one does not is retired. Its value is dropped, so it is named.
      foreach ($oldValues as $settingName => $oldSetting) if (!isset($newNames[$settingName])) array_push($RetiredSettings, $settingName);
      foreach ($newSettings as $newSetting) {
        $settingName = $newSetting['Name'];
        // / The stamp is the new file's, because it names the release whose settings the new file holds.
        // / A setting that does not exist in the old file keeps the new default.
        if ($settingName === 'ConfigVersion' or !isset($oldValues[$settingName])) continue;
        $oldSetting = $oldValues[$settingName];
        // / An array keeps the new default. Report it only if the old value differed.
        if ($newSetting['IsArray'] or $oldSetting['IsArray']) {
          if ($oldSetting['Plain'] !== $newSetting['Plain']) array_push($ChangedArrays, $settingName); }
        // / A value takes the old one, as it was written.
        else if ($oldSetting['Plain'] !== $newSetting['Plain']) {
          array_push($PreservedSettings, $settingName);
          array_push($replacements, array($newSetting['Start'], $newSetting['Length'], $oldSetting['Text'])); } }
      // / Values are replaced from the end of the file backwards, so each start still points where it did.
      $mergedContents = $newContents;
      foreach (array_reverse($replacements) as $replacement) $mergedContents = substr_replace($mergedContents, $replacement[2], $replacement[0], $replacement[1]);
      $ChangedArrays = array_values(array_unique($ChangedArrays));
      $PreservedSettings = array_values(array_unique($PreservedSettings));
      $bytesWritten = @file_put_contents($newConfigPath, $mergedContents, LOCK_EX);
      if ($bytesWritten === strlen($mergedContents)) $ConfigMerged = TRUE;
      else errorEntry('Could not write the merged configuration file!', 29008, FALSE); } }
  if ($Verbose && $ConfigMerged) logEntry('Configuration merged. '.count($PreservedSettings).' setting(s) carried over. '.count($ChangedArrays).' array(s) reset to the new default. '.count($RetiredSettings).' retired setting(s) dropped.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $oldSettings, $newSettings, $oldValues, $newNames, $replacements, $oldSetting, $newSetting, $replacement, $oldContents, $newContents, $mergedContents, $settingName, $oldWasRead, $newWasRead, $bytesWritten, $oldConfigPath, $newConfigPath);
  return array($ConfigMerged, $PreservedSettings, $ChangedArrays, $RetiredSettings); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a release that brings no config.php the installation's own, from v5.1.8.
// / Accepts the installation's config.php & the path it takes in the release, which nothing may be at. Returns TRUE where the copy is whole.
// / An application may ship none on purpose, so that unpacking a release over an installation leaves the one there. Its update does the same:
// / the file goes across whole, its arrays, its comments & everything else an administrator wrote in it included, & the release's own
// / --config --repair then adds what the release needs that the file lacks. Purple_Team NCR-0042.
// / Each is read & written without following a link, as root reads & writes any file. The copy is root's & 0644, as config.php is.
function carryConfigFile($installedPath, $releasePath) {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  $ConfigWasCarried = $configWasRead = $configWasWritten = FALSE;
  $configText = $readNotice = $writeNotice = '';
  // / config.php is some tens of kilobytes, so 16 MiB is more than any will be.
  list ($configWasRead, $configText, $readNotice) = readFileWithoutFollowing((string)$installedPath, 16777216);
  if (!$configWasRead or $configText === '') errorEntry('Could not read a configuration file during the merge!', 29006, FALSE);
  else {
    list ($configWasWritten, $writeNotice) = writeFileWithoutFollowing((string)$releasePath, $configText, 0644);
    if ($configWasWritten) $ConfigWasCarried = TRUE;
    else errorEntry('Could not write the merged configuration file!', 29008, FALSE); }
  if ($Verbose) logEntry('Configuration carried across: '.($ConfigWasCarried ? 'WHOLE' : 'FAILED. '.trim($readNotice.' '.$writeNotice)).'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $configWasRead, $configWasWritten, $configText, $readNotice, $writeNotice, $installedPath, $releasePath);
  return $ConfigWasCarried; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to have a release that was given a config.php whole add each setting it needs that the file lacks.
// / Accepts the application folder the release is in now & the text of config.php as it was, in that order.
// / Returns whether the release could & the settings it added, in that order.
// / The release says which settings it needs, through its own --config --repair, & refuses every other command until it has them.
// / What it added is read out of the two, because the utility says how many it wrote & not which.
// / It was a part of updateApplication() until HRConvert2 v4.5.1, from which an install may give a release a config.php whole as well.
// / This does not use sandboxCommand(), because it runs the installed release's own entry point, which is not a dependency.
function completeCarriedConfig($applicationPath, $previousText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfigIsComplete = FALSE;
  $AddedSettings = array();
  $repairOutput = $previousSettings = $completedSettings = array();
  $repairExitCode = 1;
  $previousWasRead = $completedWasRead = FALSE;
  exec('php '.escapeshellarg((string)$applicationPath.DIRECTORY_SEPARATOR.engineApplicationEntryPoint()).' --config --repair -y 2>&1', $repairOutput, $repairExitCode);
  if ($repairExitCode === 0) $ConfigIsComplete = TRUE;
  else warningEntry('The new release could not add the settings it needs to config.php. Its --config --repair said: '.implode(' ', array_slice(array_filter($repairOutput), -3)));
  list ($previousWasRead, $previousSettings) = readConfigSettings((string)$previousText);
  list ($completedWasRead, $completedSettings) = readConfigSettings((string)@file_get_contents((string)$applicationPath.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php'));
  if ($previousWasRead && $completedWasRead) $AddedSettings = array_values(array_unique(array_diff(array_column($completedSettings, 'Name'), array_column($previousSettings, 'Name'))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $repairOutput, $previousSettings, $completedSettings, $repairExitCode, $previousWasRead, $completedWasRead, $applicationPath, $previousText);
  return array($ConfigIsComplete, $AddedSettings); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to update the application in place.
// / Called by the -u & --update command line arguments, & never reachable from the web.
// / Replacing application code needs write access to the installation, which shell access already implies.
// / An HTTP endpoint protected by a secret would turn that into one guessable string.
// /
// / The sequence is stage, swap, validate, & roll back on failure.
// / Nothing touches the live installation until a complete & correct replacement exists.
// / The previous installation is kept until the next update runs, so an administrator who finds a problem later still has something to restore by hand.
// /
// / Nothing the update touches is ever the web server account's.
// / The work happens beside the installation, in a folder only root can change, & the update refuses to start when that folder is not one.
// / The staged copy is root's & 0700 until it is in place, so nothing serves it early.
// / The archive's own owners are ignored, so a release cannot hand a file to another account.
// /
// / A release that brings a config.php has the installation's settings merged into it by mergeConfigFile(), & one that brings none is given the
// / installation's whole by carryConfigFile(), from v5.1.8. Once it is in place its own --config --repair adds each setting it needs that the
// / file lacks, & changes no other. Until v5.1.8 such an application could not be updated here at all.
// /
// / This does not use sandboxCommand(), because it replaces the installation itself. It unpacks the project's own release, moves & removes the application's own trees, & runs the new entry point's -fp.
function updateApplication($requestedVersion) {
  // / Set variables.
  global $InstLoc, $ProprietaryLoc, $DirSep, $EngineApplicationVersion, $AutoUpdateTargetVersion, $EnableAutoUpdates, $BackupLoc, $PermissionLevels, $Lol, $EnableMemoryProtection;
  $UpdateSucceeded = $targetResolved = $packageDownloaded = $configMerged = $configIsCarried = $installationIsValid = FALSE;
  $updatePermissionsFixed = $alreadyInstalled = $binaryIsReady = FALSE;
  $binaryStatus = $binaryDetail = '';
  $updateRepairExitCode = 1;
  $swapCompleted = $rolledBack = FALSE;
  $targetVersion = $targetURL = $workDir = $downloadPath = $extractedDir = $stagedDir = $oldDir = $backupOutput = '';
  $preservedSettings = $changedArrays = $retiredSettings = $addedSettings = $extractOutput = $extractedRoots = $settingLines = $settingLine = array();
  $retiredSetting = $addedSetting = $lossNotice = $keptConfig = '';
  $configIsComplete = $nothingIsLost = FALSE;
  $extractExitCode = $backupExitCode = 1;
  $parentIsTrusted = $backupIsHeld = FALSE;
  $resolvedParent = $trustNotice = $resolvedBackupParent = $backupNotice = '';
  $backupStatus = array();
  // / An update must be explicitly enabled. A server that does not want this cannot get it.
  // / It is off by default from v4.2.3, so the refusal says how to turn it on, with this installation's own path.
  // / --config named it too until v5.1.0, from which the setting is changed only by editing config.php.
  if (!$EnableAutoUpdates) {
    errorEntry('Automatic updates are disabled in config.php!', 29009, FALSE);
    print($Lol.'Automatic updates are off on this server. Nothing was downloaded or changed.'.$Lol
      .'Turn them on by setting  $EnableAutoUpdates = TRUE;  in'.$Lol
      .$InstLoc.$DirSep.'Resources'.$DirSep.'config.php. Then run -u again.'.$Lol
      .'See error 29009 in Documentation/ERROR_DESCRIPTIONS.txt.'.$Lol.$Lol); }
  else {
    // / The command line argument overrides the configured default when one is supplied.
    if ($requestedVersion === '') $requestedVersion = $AutoUpdateTargetVersion;
    list ($targetResolved, $targetVersion, $targetURL) = resolveUpdateTarget($requestedVersion);
    // / Refuse to reinstall the version that is already running.
    // / edge is always fetched, because the default branch moves without the version stamp changing.
    if ($targetResolved && $targetVersion !== 'edge' && ltrim($targetVersion, 'vV') === ltrim($EngineApplicationVersion, 'vV')) {
      $targetResolved = FALSE;
      print($Lol.'Version '.$targetVersion.' is already installed. Nothing to do.'.$Lol.$Lol);
      logEntry('Update requested but '.$targetVersion.' is already installed.');
      // / The requested version is installed when this returns, which is what success means.
      // / Nothing was installed, so every step below, which assumes a new release arrived, is gated on this as well.
      // / Without it a no-op would repair permissions, report an update & name a backup.
      $UpdateSucceeded = $alreadyInstalled = TRUE; } }
  // / The folder the swap happens in must be one only root can change, or the web server
  // / account could rename the installation aside & put its own in its place.
  if ($targetResolved && !$alreadyInstalled) {
    list ($parentIsTrusted, $resolvedParent, $trustNotice) = pathIsTrustedByRoot(dirname($InstLoc));
    if ($parentIsTrusted && dirname($InstLoc) !== rtrim((string)$ProprietaryLoc, $DirSep)) list ($parentIsTrusted, $resolvedParent, $trustNotice) = pathIsTrustedByRoot($ProprietaryLoc);
    if (!$parentIsTrusted) {
      $targetResolved = FALSE;
      errorEntry('The update was refused, because the folder it would happen in can be changed by an account other than root. '.$trustNotice, 31023, FALSE);
      print($Lol.'The update was refused. '.$trustNotice.$Lol.'Run  sudo php '.engineApplicationEntryPoint().' -fp  & try again. A folder above '.$ProprietaryLoc.' is not'.$Lol.'this application\'s & -fp leaves it alone. See error 31023 in Documentation/ERROR_DESCRIPTIONS.txt.'.$Lol.$Lol); } }
  // / Download & stage the release.
  if ($targetResolved && !$alreadyInstalled) {
    $workDir = dirname($InstLoc).$DirSep.'.'.basename($InstLoc).'-update-'.bin2hex(random_bytes(8));
    $downloadPath = $workDir.$DirSep.'package.tar.gz';
    $stagedDir = $workDir.$DirSep.'staged';
    if (!@mkdir($workDir, $PermissionLevels, TRUE)) errorEntry('Could not create a working directory for the update!', 29010, FALSE);
    else {
      print($Lol.'Downloading '.$targetVersion.' ...'.$Lol);
      $packageDownloaded = downloadUpdatePackage($targetURL, $downloadPath); } }
  // / Extract the package & locate the single directory GitHub wraps every archive in.
  // / GITHUB'S ARCHIVES CARRY 0664 & 0775, because git archive applies umask 002. Extracted as
  // / they are, every file in the new release could be written by root's group, root would
  // / refuse to run it, & every update would fail validation & roll back. The modes are taken
  // / through umask 022 instead, which is what a release built by hand already has.
  if ($packageDownloaded) {
    @mkdir($stagedDir, $PermissionLevels, TRUE);
    exec('umask 022 && tar --no-same-owner --no-same-permissions -xzf '.escapeshellarg($downloadPath).' -C '.escapeshellarg($stagedDir).' 2>&1', $extractOutput, $extractExitCode);
    if ($extractExitCode !== 0) errorEntry('Could not extract the update package!', 29011, FALSE);
    else {
      // / A GitHub tarball contains exactly one top level directory named for the ref.
      $extractedRoots = array_diff(scandir($stagedDir), array('.', '..'));
      if (count($extractedRoots) !== 1) errorEntry('The update package does not have the expected structure!', 29012, FALSE);
      else {
        $extractedDir = $stagedDir.$DirSep.reset($extractedRoots);
        // / A release that does not contain a core is not a release.
        if (!file_exists($extractedDir.$DirSep.engineApplicationEntryPoint())) errorEntry('The update package does not contain '.engineApplicationEntryPoint().'!', 29013, FALSE);
        else {
          // / A link at the name is something a release brings, so it is merged, which fails, & is never written through.
          $configIsCarried = (@lstat($extractedDir.$DirSep.'Resources'.$DirSep.'config.php') === FALSE);
          print(($configIsCarried ? 'Keeping' : 'Merging').' configuration ...'.$Lol);
          if ($configIsCarried) $configMerged = carryConfigFile($InstLoc.$DirSep.'Resources'.$DirSep.'config.php', $extractedDir.$DirSep.'Resources'.$DirSep.'config.php');
          else list ($configMerged, $preservedSettings, $changedArrays, $retiredSettings) = mergeConfigFile(
            $InstLoc.$DirSep.'Resources'.$DirSep.'config.php',
            $extractedDir.$DirSep.'Resources'.$DirSep.'config.php'); } } } }
  // / Carry the live data directory across & perform the swap.
  if ($configMerged) {
    $oldDir = $InstLoc.'.old';
    // / A previous update should not have left this behind, but a crashed one might have.
    if (is_dir($oldDir)) exec('rm -rf '.escapeshellarg($oldDir).' 2>&1');
    // / The staged copy must be on the same filesystem as the installation, or rename()
    // / is not atomic & may not work at all. It is moved beside the installation first.
    // / Beside it by name too, so the work folder, the staged copy & .old share one folder.
    $stagedDir = $InstLoc.'.new';
    if (is_dir($stagedDir)) exec('rm -rf '.escapeshellarg($stagedDir).' 2>&1');
    if (!@rename($extractedDir, $stagedDir)) {
      // / rename() across filesystems fails, so fall back to a copy.
      exec('cp -a '.escapeshellarg($extractedDir).' '.escapeshellarg($stagedDir).' 2>&1'); }
    if (!is_dir($stagedDir)) errorEntry('Could not stage the update beside the installation!', 29014, FALSE);
    else {
      // / Nothing serves the staged copy before it is in place.
      @chmod($stagedDir, 0700);
      // / DATA holds live user sessions & is moved rather than copied, & it stays the web server account's.
      // / Everything else in the new release is root's, & its own -fp sets its modes.
      // / The release ships a DATA folder of its own holding only its placeholder page, & a folder cannot be renamed over one that is not empty.
      // / So the release's own copy is removed first, & an update whose DATA cannot be moved stops here rather than going on without it.
      // / An installation in Application holds no DATA, because DATA stays in the hosted location, so there only the release's own copy is removed.
      if (is_dir($stagedDir.$DirSep.'DATA')) exec('rm -rf '.escapeshellarg($stagedDir.$DirSep.'DATA').' 2>&1');
      if (is_dir($InstLoc.$DirSep.'DATA') && !@rename($InstLoc.$DirSep.'DATA', $stagedDir.$DirSep.'DATA')) errorEntry('Could not move the DATA folder into the update, so the update was stopped & nothing was changed!', 29019, FALSE);
      else print('Swapping installation ...'.$Lol);
      // / Two atomic renames. There is no moment where the installation is incomplete.
      if (is_dir($InstLoc.$DirSep.'DATA')) $swapCompleted = FALSE;
      else if (!@rename($InstLoc, $oldDir)) {
        // / The live DATA is back where it came from, so an update that stops here loses nothing.
        @rename($stagedDir.$DirSep.'DATA', $InstLoc.$DirSep.'DATA');
        errorEntry('Could not move the existing installation aside!', 29015, FALSE); }
      else if (!@rename($stagedDir, $InstLoc)) {
        // / The installation is currently absent. Put it back immediately, & its DATA with it.
        @rename($oldDir, $InstLoc);
        @chmod($InstLoc, 0755);
        @rename($stagedDir.$DirSep.'DATA', $InstLoc.$DirSep.'DATA');
        errorEntry('Could not move the update into place! The previous installation was restored.', 29016, FALSE); }
      else {
        // / The new installation is served from here on & the old one never again.
        @chmod($InstLoc, 0755);
        @chmod($oldDir, 0700);
        $swapCompleted = TRUE; } } }
  // / Validate the swapped installation & roll back if it cannot run.
  if ($swapCompleted) {
    // / The new release says which settings it needs, & adds those a config.php it did not bring lacks. It refuses every other command until it has
    // / them, so one that cannot be given them does not answer below, & is rolled back with the installation's own config.php as it was.
    if ($configIsCarried) list ($configIsComplete, $addedSettings) = completeCarriedConfig($InstLoc, (string)@file_get_contents($oldDir.$DirSep.'Resources'.$DirSep.'config.php'));
    print('Validating ...'.$Lol);
    $installationIsValid = validateInstallation($InstLoc);
    if (!$installationIsValid) {
      warningEntry('The updated installation failed validation. Rolling back.');
      // / Return the data directory to the installation being restored.
      if (is_dir($InstLoc.$DirSep.'DATA')) @rename($InstLoc.$DirSep.'DATA', $oldDir.$DirSep.'DATA');
      // / The installation is about to be REPLACED, so this deletes it. That is the single
      // / most destructive line in this application & it runs as root.
      // / A configuration pointing $InstLoc at a system directory would delete the operating
      // / system instead. The guard resolves symlinks & .. before judging.
      if (!pathIsSafeToModifyRecursively($InstLoc)) errorEntry('The installation location resolved to a system directory & was NOT deleted. Check $InstLoc in config.php. Path: '.$InstLoc.'.', 31018, TRUE);
      exec('rm -rf '.escapeshellarg($InstLoc).' 2>&1');
      // / Rollback is a single rename because the previous installation never left the
      // / filesystem it lived on. This is the reason .old exists at all.
      if (@rename($oldDir, $InstLoc)) {
        // / The old installation was closed to the web server when it was moved aside.
        @chmod($InstLoc, 0755);
        $rolledBack = TRUE;
        errorEntry('The updated installation failed validation & was rolled back!', 29017, FALSE); }
      else errorEntry('The updated installation failed validation & COULD NOT be rolled back!', 29018, TRUE); }
    else $UpdateSucceeded = TRUE; }
  // / Preserve the previous installation in the backup location, then remove it from beside the installation.
  // / .old sits beside the installation, because rename() is only atomic within one filesystem.
  // / Beside an installation in Application that is the data location, which is never served.
  // / Beside one still in the hosted location it is a folder Apache serves, where a stale convertCore.php would answer requests over HTTP.
  // / The backup location is inside the data location & is never served.
  // / DATA is excluded, because it holds live user sessions & a copy of it would be swept on the delete threshold anyway.
  if ($UpdateSucceeded && !$alreadyInstalled && is_dir($oldDir)) {
    // / Root keeps a backup only where nothing else can replace it.
    // / Emptying, copying into & pruning the backup all work by name, so every folder above it must be root's & the backup itself must not be a link.
    // / A backup whose folder is not held is skipped, & a warning says so.
    list ($backupIsHeld, $resolvedBackupParent, $backupNotice) = pathIsTrustedByRoot(dirname((string)$BackupLoc));
    if ($backupIsHeld && $resolvedBackupParent !== dirname((string)$BackupLoc)) $backupIsHeld = FALSE;
    clearstatcache(TRUE, (string)$BackupLoc);
    $backupStatus = @lstat((string)$BackupLoc);
    if ($backupIsHeld && is_array($backupStatus) && ((int)$backupStatus['mode'] & 0170000) !== 0040000) {
      $backupIsHeld = FALSE;
      $backupNotice = $BackupLoc.' is not a folder.'; }
    if (!$backupIsHeld) warningEntry('The previous installation was not preserved, because the backup location at '.$BackupLoc.' sits where another account could replace it. '.$backupNotice.' The update itself is unaffected.');
    // / The backup location is emptied before a new backup is written into it.
    // / A misconfigured $BackupLoc would empty whatever it points at instead.
    else if (is_dir($BackupLoc) && !pathIsSafeToModifyRecursively($BackupLoc)) errorEntry('The backup location resolved to a system directory & was NOT emptied. Check $BackupLoc in config.php. Path: '.$BackupLoc.'.', 31019, TRUE);
    // / The config.php in it is kept first, from HRConvert2 v4.5.1, because an install before then may have left an administrator's there alone.
    // / Where it cannot be, the backup is left as it is rather than emptied.
    else list ($nothingIsLost, $lossNotice, $keptConfig) = keepSetAsideConfig($BackupLoc, $oldDir.$DirSep.'Resources'.$DirSep.'config.php');
    if ($backupIsHeld && !$nothingIsLost) warningEntry('The previous installation was not preserved, because the config.php an earlier one left in '.$BackupLoc.' could not be kept. '.$lossNotice.' Move it out of there by hand. The update itself is unaffected.');
    else if ($backupIsHeld) {
      if ($keptConfig !== '') $settingLines = describeSetAsideConfig($keptConfig, $InstLoc.$DirSep.'Resources'.$DirSep.'config.php');
      if (is_dir($BackupLoc)) exec('rm -rf '.escapeshellarg($BackupLoc).' 2>&1');
      exec('cp -a '.escapeshellarg($oldDir).' '.escapeshellarg($BackupLoc).' 2>&1', $backupOutput, $backupExitCode);
      if ($backupExitCode === 0 && is_dir($BackupLoc)) {
        if (is_dir($BackupLoc.$DirSep.'DATA')) exec('rm -rf '.escapeshellarg($BackupLoc.$DirSep.'DATA').' 2>&1');
        // / The backup is root's alone, & -fp below gives it its root-only role.
        logEntry('Previous installation preserved at '.$BackupLoc.'.'); }
      else warningEntry('Could not preserve the previous installation at '.$BackupLoc.'. It will be discarded.'); }
    // / The previous installation is not left beside the installation under any outcome.
    exec('rm -rf '.escapeshellarg($oldDir).' 2>&1'); }
  // / Everything the new files arrived with is corrected here.
  // / An update ships a fresh tree owned by whoever unpacked it, & a release that changes a policy, a service unit or a required version leaves the installed copies behind.
  // / The new release repairs itself, as its own process, because this process is the old release & its exact pins refuse the new Setup Core.
  // / The new release knows its own locations & roles, which is also the only way a release can change them.
  if ($UpdateSucceeded && !$alreadyInstalled) {
    print($Lol.'Correcting permissions, policies & the service unit for the new release.'.$Lol);
    // / An update is one of the two times this application's own copy of bubblewrap changes, so it is brought up to date before the new release's -fp.
    // / That -fp installs only the profile it carries.
    // / The answer is not acted on, because installSandboxBinary() prints the copy's line & warns where it is not ready, & the -fp that follows reports what that leaves.
    if (function_exists('installSandboxBinary')) list ($binaryIsReady, $binaryStatus, $binaryDetail) = installSandboxBinary(12);
    passthru('php '.escapeshellarg($InstLoc.$DirSep.engineApplicationEntryPoint()).' -fp', $updateRepairExitCode);
    $updatePermissionsFixed = ($updateRepairExitCode === 0);
    if (!$updatePermissionsFixed) warningEntry('The update completed but the new release could not correct its permissions & policies. Run  sudo php '.engineApplicationEntryPoint().' -fp  by hand.'); }
  // / Report the outcome.
  if ($UpdateSucceeded && !$alreadyInstalled) {
    logEntry('Application updated to '.$targetVersion.' from '.$EngineApplicationVersion.'.');
    print($Lol.'Updated to '.$targetVersion.'.'.$Lol);
    print('The previous installation is preserved at '.$BackupLoc.'.'.$Lol);
    // / What an earlier install or update had put aside there is kept elsewhere, from HRConvert2 v4.5.1, & where is said.
    foreach ($settingLines as $settingLine) print($settingLine[1].$Lol);
    // / A config.php the release did not bring is the installation's, with nothing reset & nothing dropped, so only what was added is named.
    if ($configIsCarried) print($Lol.'config.php was kept as it was.'.(count($addedSettings) === 0 ? '' : ' This release needs '.count($addedSettings).' setting(s) it lacked, so each was added at its default.').$Lol);
    foreach ($addedSettings as $addedSetting) print('  $'.$addedSetting.$Lol);
    if (count($preservedSettings) > 0) print($Lol.count($preservedSettings).' configuration setting(s) were carried over.'.$Lol);
    if (count($changedArrays) > 0) {
      print($Lol.'The following array settings were RESET to the new defaults.'.$Lol);
      print('Reapply any intentional changes by hand.'.$Lol);
      foreach ($changedArrays as $changedArray) print('  $'.$changedArray.$Lol); }
    // / A setting this release no longer has is named as well, from v5.1.7, because its value was dropped.
    if (count($retiredSettings) > 0) {
      print($Lol.'The following settings are not in this release, so they were dropped.'.$Lol);
      print('The previous installation at '.$BackupLoc.' still holds them.'.$Lol);
      foreach ($retiredSettings as $retiredSetting) print('  $'.$retiredSetting.$Lol); }
    print($Lol.'Run  php '.engineApplicationEntryPoint().' -v  to confirm the new installation.'.$Lol.$Lol); }
  else if ($rolledBack) print($Lol.'The update failed validation & was rolled back. The previous version is running.'.$Lol.$Lol);
  // / An update that stopped sooner says so as well, from v5.1.8, because its error is in the log alone. One refused above has said why already.
  else if (!$UpdateSucceeded && $EnableAutoUpdates && $trustNotice === '') print($Lol.'The update was not installed, & the installation is as it was. The logfile says why.'.$Lol.$Lol);
  // / Remove the temporary working directory whatever the outcome.
  if ($workDir !== '' && is_dir($workDir)) exec('rm -rf '.escapeshellarg($workDir).' 2>&1');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $configIsCarried, $configIsComplete, $addedSettings, $addedSetting, $settingLines, $settingLine, $lossNotice, $keptConfig, $nothingIsLost, $backupExitCode, $backupOutput, $changedArray, $retiredSettings, $retiredSetting, $targetResolved, $packageDownloaded, $configMerged, $installationIsValid, $swapCompleted, $rolledBack, $targetVersion, $targetURL, $workDir, $downloadPath, $extractedDir, $stagedDir, $oldDir, $preservedSettings, $changedArrays, $extractOutput, $extractedRoots, $extractExitCode, $requestedVersion, $updatePermissionsFixed, $updateRepairExitCode, $alreadyInstalled, $binaryIsReady, $binaryStatus, $binaryDetail, $parentIsTrusted, $resolvedParent, $trustNotice, $backupIsHeld, $resolvedBackupParent, $backupNotice, $backupStatus);
  return $UpdateSucceeded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove the build & development environments when config.php asks for it.
// / Accepts nothing & is run by root from the -fp argument.
// / Returns a success boolean, then whether the build environment & the development
// / documentation are gone, in that order. Gone means gone, whoever removed them.
// / These paths live under the application directory, not part of the regular cleanup routine.
// /
// / Root removes by name here, so every name goes through removeFileWithoutFollowing(), & the Build folder is not entered until root trusts it.
// / Before -fp first gives the code to root, the web server account can put a link to /etc where the Build folder belongs.
function cleanBuildEnvironment() {
  // / Set variables.
  global $Verbose, $DeleteBuildEnvironment, $DeleteDevelopmentDocumentation, $DirSep, $EnableMemoryProtection, $RunningAsRoot;
  $BuildEnvCleaned = TRUE;
  $BuildEnvDeleted = $DevDocsDeleted = $buildDirIsTrusted = $entryWasRemoved = FALSE;
  $removalTargets = array();
  $buildDirContents = FALSE;
  $buildDirEntry = $removalTarget = $removalNotice = $resolvedBuildDir = $trustNotice = '';
  // / The installation this file belongs to is three folders above it, as correctManagedLocations() finds it.
  // / PHP resolves every link in __DIR__, so none of the names below is reached through one.
  $installDir = dirname(__DIR__, 3);
  $dockerFile = $installDir.$DirSep.'Documentation'.$DirSep.'Build'.$DirSep.'Dockerfile';
  $changelogFile = $installDir.$DirSep.'Documentation'.$DirSep.'CHANGELOG.txt';
  $readmeFile = $installDir.$DirSep.'README.md';
  // / The Build folder in the installation directory, as config.php describes it.
  $buildDir = $installDir.$DirSep.'Build';
  clearstatcache();
  $buildDirStatus = @lstat($buildDir);
  if (!$RunningAsRoot && ($DeleteBuildEnvironment or $DeleteDevelopmentDocumentation)) {
    $BuildEnvCleaned = FALSE;
    warningEntry('The build environment was not removed. Only root removes it, from the -fp argument.'); }
  // / Delete the build environment if specified by config.php.
  else if ($DeleteBuildEnvironment) {
    if ($Verbose) logEntry('Removing the build environment.');
    $removalTargets = array($dockerFile);
    // / A Build that is not a folder, a link included, is one name & is removed as one.
    if (is_array($buildDirStatus) && ((int)$buildDirStatus['mode'] & 0170000) !== 0040000) $removalTargets[] = $buildDir;
    // / A Build folder is emptied one name at a time, & only once root trusts it.
    else if (is_array($buildDirStatus)) {
      list ($buildDirIsTrusted, $resolvedBuildDir, $trustNotice) = pathIsTrustedByRoot($buildDir);
      if ($buildDirIsTrusted && $resolvedBuildDir === $buildDir) $buildDirContents = @scandir($buildDir);
      else warningEntry('The Build folder was left as it is, because root does not trust it. '.($trustNotice !== '' ? $trustNotice : $buildDir.' leads to '.$resolvedBuildDir.'.'));
      if (is_array($buildDirContents)) foreach (array_diff($buildDirContents, array('.', '..')) as $buildDirEntry) $removalTargets[] = $buildDir.$DirSep.$buildDirEntry; }
    foreach ($removalTargets as $removalTarget) {
      list ($entryWasRemoved, $removalNotice) = removeFileWithoutFollowing($removalTarget);
      if (!$entryWasRemoved) warningEntry('Part of the build environment could not be removed. '.$removalNotice); }
    // / A folder left inside Build keeps it in place, which is the documented behaviour.
    if (is_array($buildDirContents)) @rmdir($buildDir);
    // / Confirm the build environment is actually gone before reporting success.
    clearstatcache();
    if (@lstat($dockerFile) === FALSE && @lstat($buildDir) === FALSE) $BuildEnvDeleted = TRUE;
    else {
      $BuildEnvCleaned = FALSE;
      errorEntry('Could not remove the build environment!', 26000, FALSE); }
    if ($Verbose && $BuildEnvDeleted) logEntry('Removed the build environment.'); }
  // / Delete the development documentation if specified by config.php.
  if ($RunningAsRoot && $DeleteDevelopmentDocumentation) {
    if ($Verbose) logEntry('Removing the development documentation.');
    $removalTargets = array($changelogFile, $readmeFile);
    foreach ($removalTargets as $removalTarget) {
      list ($entryWasRemoved, $removalNotice) = removeFileWithoutFollowing($removalTarget);
      if (!$entryWasRemoved) warningEntry('Part of the development documentation could not be removed. '.$removalNotice); }
    // / Confirm the development documentation is actually gone before reporting success.
    clearstatcache();
    if (@lstat($changelogFile) === FALSE && @lstat($readmeFile) === FALSE) $DevDocsDeleted = TRUE;
    else {
      $BuildEnvCleaned = FALSE;
      errorEntry('Could not remove the development documentation!', 26001, FALSE); }
    if ($Verbose && $DevDocsDeleted) logEntry('Removed the development documentation.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $installDir, $dockerFile, $changelogFile, $readmeFile, $buildDir, $buildDirStatus, $buildDirContents, $buildDirEntry, $buildDirIsTrusted, $resolvedBuildDir, $trustNotice, $removalTargets, $removalTarget, $removalNotice, $entryWasRemoved);
  return array($BuildEnvCleaned, $BuildEnvDeleted, $DevDocsDeleted); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write the Environment Manager's units again, wherever they are installed.
// / Accepts nothing. Returns 'not installed', 'unchanged', 'updated' or 'failed'.
// / --setup --install-complete installs them, & may run from a copy it then installs.
// / -fp calls this, so the installed copy's own -fp writes them for the installed copy, as it writes the listener's.
// / Units that are not installed are not installed here.
// / Nothing is enabled, started or said to be disabled, because whether the timer runs is the administrator's & is left as it was.
function refreshEnvironmentTimer() {
  // / Set variables.
  global $RunningAsRoot, $Lol, $EnableMemoryProtection;
  $TimerStatus = 'not installed';
  $servicePath = $timerPath = $serviceContents = $timerContents = '';
  $commandOutput = array();
  $commandExitCode = 1;
  $servicePath = '/etc/systemd/system/'.engineApplicationSlug().'-environment.service';
  $timerPath = '/etc/systemd/system/'.engineApplicationSlug().'-environment.timer';
  if ($RunningAsRoot && is_file($timerPath)) {
    print($Lol.'Environment Manager schedule'.$Lol);
    list ($serviceContents, $timerContents) = generateEnvironmentTimer();
    if ((string)@file_get_contents($servicePath) === $serviceContents && (string)@file_get_contents($timerPath) === $timerContents) {
      $TimerStatus = 'unchanged';
      print('  '.str_pad('Unchanged', 12).$timerPath.$Lol); }
    else if (@file_put_contents($servicePath, $serviceContents) !== strlen($serviceContents) or @file_put_contents($timerPath, $timerContents) !== strlen($timerContents)) {
      $TimerStatus = 'failed';
      errorEntry('The Environment Manager timer could not be written to '.$timerPath.'!', 32015, FALSE); }
    else {
      @chmod($servicePath, 0644);
      @chmod($timerPath, 0644);
      // / This does not use sandboxCommand(), as no systemctl call does, because reloading the host's service
      // / manager is its whole purpose. It takes no argument from anywhere.
      exec('systemctl daemon-reload 2>&1', $commandOutput, $commandExitCode);
      $TimerStatus = 'updated';
      print('  '.str_pad('Updated', 12).$timerPath.'. Runs '.serviceEntryFolder().'. Enabled state unchanged.'.$Lol);
      logEntry('The Environment Manager timer was written again to '.$timerPath.'.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $servicePath, $timerPath, $serviceContents, $timerContents, $commandOutput, $commandExitCode);
  return $TimerStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to install the tree a root command ran from, & hand the rest to the installed copy.
// / Accepts the exit status the command earned. Returns the exit status to leave with.
// /
// / -fp & --setup --install-complete install the application when they run from a tree that is not the one in Application in the data location, as a release unpacked anywhere runs.
// / It happens as the command ends & never part way through, because the hosted location may be about to hold only the loader, & nothing may still run from it.
// / By then the command has given the tree to root & made the data location root's, which installing needs.
// / The installed copy then runs -fp, which serves it from the hosted location & repeats every other repair from the installed tree.
// / Its exit status is the one this leaves with.
// / A tree that cannot be installed leaves with status one, because what -fp is for is not done, & the application goes on running from where it is.
// / Where there is an installation it runs with that installation's settings until then, from HRConvert2 v4.5.1, & that is said.
// / Where the installed copy is what ran, takeMountedConfig() looks for a config.php mounted over a container image's that was changed on the host, from HRConvert2 v4.5.1,
// / & where it gives the installation one, -fp runs again with it.
// / A tree whose config.php names another data location than the one the hosted location is served from is not installed, from HRConvert2 v4.5.1. It would
// / take the hosted location away from that installation, with a release's defaults in the place of its settings. Which of the two is meant is
// / the administrator's to say. An installation whose own config.php names a new data location moves there as it always has.
// / A listener running as the tree is installed still runs the release it started with, & is said to.
// / The installed copy's -fp says so only when it changes the unit, & the unit names the installed copy either way, so it is said here when the unit did not change.
// / It is not restarted, for the reason installListenerService() gives.
// / A command that moves the installation, which -u does as well, says where it left the operator's shell, from v5.1.0.
// / The folder the shell was in is the kernel's $OperatorFolder, & is named where what is at that path is no longer the folder the
// / shell holds, by device & inode. A shell inside the installation holds the installation it replaced, or no folder at all once a
// / later run has removed that, & the prompt still names the old path either way.
function handOverToApplication($commandStatus) {
  // / Set variables.
  global $RunningAsRoot, $RunningFromCLI, $InstLoc, $HostedLoc, $ApplicationLoc, $BackupLoc, $InstalledConfigFile, $MountedConfigFile, $OperatorFolder, $OperatorFolderStatus, $Lol, $EnableMemoryProtection;
  $ExitStatus = (int)$commandStatus;
  $cliArguments = $commandOutput = $folderNow = array();
  $cliArgumentCount = $childStatus = 0;
  $commandExitCode = 1;
  $cliCommand = $cliTarget = $cliSecondTarget = $installNotice = $phpBinary = $listenerUnitPath = $listenerUnitBefore = $binaryStatus = $binaryDetail = $servedPath = $servedNotice = $previousText = '';
  $servedIsKnown = FALSE;
  $cliConfirmed = $cliVectorParsed = $commandInstalls = $commandMoves = $folderWasMoved = $folderIsSetAside = $treeWasInstalled = $listenerWasRunning = $binaryIsReady = $configIsCarried = $configIsComplete = $configWasTaken = $takingFailed = FALSE;
  $settingLines = $settingLine = $addedSettings = array();
  if ($RunningAsRoot && $RunningFromCLI) {
    list ($cliArguments, $cliArgumentCount, $cliCommand, $cliTarget, $cliSecondTarget, $cliConfirmed, $cliVectorParsed) = parseArgumentVector(isset($_SERVER['argv']) ? $_SERVER['argv'] : array());
    $commandInstalls = ($cliCommand === '-fp' or $cliCommand === '--fix-permissions' or ($cliCommand === '--setup' && $cliTarget === '--install-complete'));
    $commandMoves = ($commandInstalls or $cliCommand === '-u' or $cliCommand === '--update'); }
  if ($commandInstalls && (string)@realpath($InstLoc) !== (string)@realpath($ApplicationLoc) && function_exists('installApplicationTree')) {
    print($Lol.'Installation'.$Lol);
    list ($servedPath, $servedNotice) = installationServedFrom($HostedLoc, engineApplicationEntryPoint());
    // / The installation the settings were taken from is the one being replaced, wherever its config.php would have it be from now on.
    $servedIsKnown = ($servedPath === '' or in_array((string)@realpath($servedPath), array((string)@realpath($ApplicationLoc), (string)@realpath($InstLoc)), TRUE) or ((string)$InstalledConfigFile !== '' && (string)@realpath($servedPath) === (string)@realpath(dirname(dirname((string)$InstalledConfigFile)))));
    // / What config.php holds is read before the installation that holds it is moved, because nothing says where it is afterwards.
    if ((string)$InstalledConfigFile !== '' or (string)$MountedConfigFile !== '') $previousText = (string)@file_get_contents((string)$MountedConfigFile !== '' ? (string)$MountedConfigFile : (string)$InstalledConfigFile);
    if (!$servedIsKnown) {
      $installNotice = $HostedLoc.' is served from the installation at '.$servedPath.', & this release\'s config.php names '.dirname($ApplicationLoc).' as its data location, so nothing was installed. To replace that installation set --Data Storage Directory-- in '.$InstLoc.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php to '.dirname($servedPath).'. To install a second one set --Installation Directory-- there to a folder of its own.';
      warningEntry($installNotice); }
    else list ($treeWasInstalled, $installNotice, $settingLines, $configIsCarried) = installApplicationTree($InstLoc, $ApplicationLoc, $BackupLoc);
    print('  '.str_pad(($treeWasInstalled ? 'Installed' : 'NOT DONE'), 12).$installNotice.$Lol);
    if (!$treeWasInstalled) {
      $ExitStatus = 1;
      if ((string)$InstalledConfigFile !== '') print('  '.str_pad('', 12).'Until it is installed it runs from '.$InstLoc.', with the settings in '.$InstalledConfigFile.'.'.$Lol); }
    else {
      // / A config.php that went across whole is given each setting this release needs that it lacks, as an update gives it. Nothing is reset & nothing is dropped, so only what was added is named.
      if ($configIsCarried) list ($configIsComplete, $addedSettings) = completeCarriedConfig($ApplicationLoc, $previousText);
      if ((string)$MountedConfigFile !== '') mountedConfigNote($previousText);
      if (count($addedSettings) > 0) $settingLines[] = array('Added', 'This release needs setting(s) config.php lacked, so each was added at its default. $'.implode(', $', $addedSettings));
      foreach ($settingLines as $settingLine) print('  '.str_pad((string)$settingLine[0], 12).(string)$settingLine[1].$Lol);
      $phpBinary = ((string)PHP_BINARY !== '') ? (string)PHP_BINARY : 'php';
      $listenerUnitPath = '/etc/systemd/system/'.engineApplicationSlug().'-listener.service';
      $listenerUnitBefore = is_file($listenerUnitPath) ? (string)@file_get_contents($listenerUnitPath) : '';
      // / This does not use sandboxCommand(), as no systemctl call does, because it reads the host's own
      // / service state. It takes no argument but this application's own unit name.
      if ($listenerUnitBefore !== '' && systemdIsUsable()[0]) {
        exec('systemctl is-active --quiet '.escapeshellarg(engineApplicationSlug().'-listener').' 2>&1', $commandOutput, $commandExitCode);
        $listenerWasRunning = ($commandExitCode === 0); }
      // / Installing this tree is an application update, one of the two times this application's own copy of bubblewrap changes, with a dependency update the other.
      // / So the copy is brought up to date here, by this release, before the installed copy's -fp, which installs only the profile it carries.
      // / The answer is not acted on, because installSandboxBinary() prints the copy's line & warns where it is not ready, & the installed copy's -fp reports what that leaves.
      if (function_exists('installSandboxBinary')) list ($binaryIsReady, $binaryStatus, $binaryDetail) = installSandboxBinary(12);
      print('  '.str_pad('Running', 12).$ApplicationLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint().' -fp'.$Lol);
      // / This does not use sandboxCommand(), because it runs the installed copy's own entry point, which is not a dependency.
      passthru(escapeshellarg($phpBinary).' '.escapeshellarg($ApplicationLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint()).' -fp', $childStatus);
      $ExitStatus = (int)$childStatus;
      if ($listenerWasRunning && (string)@file_get_contents($listenerUnitPath) === $listenerUnitBefore) print($Lol.'  '.str_pad('Note', 12).'The listener still runs the release it started with. Restart it.'.$Lol.'  '.str_pad('', 12).'systemctl restart '.engineApplicationSlug().'-listener'.$Lol); } }
  else if ($commandInstalls && (string)@realpath($InstLoc) === (string)@realpath($ApplicationLoc)) {
    list ($configWasTaken, $takingFailed, $settingLines) = takeMountedConfig($HostedLoc, $ApplicationLoc);
    if (count($settingLines) > 0) print($Lol.'Installation'.$Lol);
    foreach ($settingLines as $settingLine) print('  '.str_pad((string)$settingLine[0], 12).(string)$settingLine[1].$Lol);
    if ($takingFailed) $ExitStatus = 1;
    if ($configWasTaken) {
      $phpBinary = ((string)PHP_BINARY !== '') ? (string)PHP_BINARY : 'php';
      print('  '.str_pad('Running', 12).$ApplicationLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint().' -fp'.$Lol);
      // / This does not use sandboxCommand(), because it runs the installed copy's own entry point, which is not a dependency.
      passthru(escapeshellarg($phpBinary).' '.escapeshellarg($ApplicationLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint()).' -fp', $childStatus);
      $ExitStatus = (int)$childStatus; } }
  // / The shell's folder is compared with what its path holds now. A folder that is gone, or one where the installation a run moved
  // / aside is kept, sends the operator to the installation, & any other is entered again by its own path.
  if ($commandMoves && is_string($OperatorFolder) && $OperatorFolder !== '' && is_array($OperatorFolderStatus) && isset($OperatorFolderStatus['dev'], $OperatorFolderStatus['ino'])) {
    clearstatcache(TRUE, $OperatorFolder);
    $folderNow = @stat($OperatorFolder);
    $folderWasMoved = (!is_array($folderNow) or $folderNow['dev'] !== $OperatorFolderStatus['dev'] or $folderNow['ino'] !== $OperatorFolderStatus['ino']);
    $folderIsSetAside = ((trim((string)$BackupLoc) !== '' && pathHoldsPath((string)$BackupLoc, $OperatorFolder)) or pathHoldsPath(oldInstallationPath((string)$ApplicationLoc), $OperatorFolder));
    if ($folderWasMoved) print($Lol.'  '.str_pad('Note', 12).'This shell\'s folder, '.$OperatorFolder.', was moved or removed by this run.'.$Lol.'  '.str_pad('', 12).'cd '.((is_dir($OperatorFolder) && !$folderIsSetAside) ? $OperatorFolder : $ApplicationLoc).$Lol.$Lol); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $servedPath, $servedNotice, $servedIsKnown, $previousText, $configIsCarried, $configIsComplete, $configWasTaken, $takingFailed, $settingLines, $settingLine, $addedSettings, $cliArguments, $commandOutput, $folderNow, $cliArgumentCount, $childStatus, $commandExitCode, $cliCommand, $cliTarget, $cliSecondTarget, $installNotice, $phpBinary, $listenerUnitPath, $listenerUnitBefore, $binaryStatus, $binaryDetail, $cliConfirmed, $cliVectorParsed, $commandInstalls, $commandMoves, $folderWasMoved, $folderIsSetAside, $treeWasInstalled, $listenerWasRunning, $binaryIsReady, $commandStatus);
  return $ExitStatus; }
// / -----------------------------------------------------------------------------------
