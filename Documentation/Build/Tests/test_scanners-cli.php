<?php
// HRProprietary Engine, from HRConvert2 v4.5.1. The suite of what the scanners themselves say of a file, & of what is made of it. Purple_Team NCR-0097 & NCR-0094.
//
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_scanners-cli.php
// Run it from the application's root, inside contained-install.sh, where /DATA, /var/www/html & /var/lib/clamav are memory made for the run. It needs bubblewrap & ClamAV, & no network. It
// makes a locked 7z, & has one converted, where the application finds its 7-Zip, & says so where it does not. It takes about three minutes.
//
// test_scans-cli.php has a stand-in in ScanCore's place. This one runs the application's own ScanCore & this machine's ClamAV, on files it makes itself. An archive nobody can read without its
// password is scanned with ClamAV, with ScanCore & with both: from the list, in a workflow, as it arrives & as something is made of it. Each must say that it was not read in full, ClamAV of a kind it
// reads & ScanCore of every kind, & each must be treated alike whichever ran. Until HRConvert2 v4.5.1 ClamAV was not asked, & called one clean. A clean file, one that is infected, one that is suspicious &
// one past a limit of ClamAV's are judged as they were.
// ScanCore reads inside a zip, a gzip & a tar. One archive of every kind config.php lists is scanned with it, locked or not, & none it cannot read inside may be called clean. Until HRConvert2 v4.5.1 every
// one but a bzip2 was. Then a workflow makes a zip of one & scans that, & what was inside is found.
// Then each scanner is made to fail on one file of a group, & to take longer than a scan may on another. Nothing is known of either, so neither goes on.
//
// ClamAV knows the few signatures this suite writes for it, so nothing here is, or looks like, anything harmful. What it starts is stopped.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & serves it, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
$scratch = requireContainment();
require 'Documentation/Build/Tests/testtools-cli.php';
$entryPoint = testEntryPoint($tree);
$entryText = (string)@file_get_contents($tree.'/'.$entryPoint);
if (strpos($entryText, '$_POST[\'filesToScan\']') === FALSE or strpos($entryText, '$_POST[\'workflowDocument\']') === FALSE or !is_dir($tree.'/Resources/Pipelines/ClamAV')) {
  check('the application takes no request to scan a file, or runs no ClamAV, so nothing is scanned here', is_file($tree.'/'.$entryPoint));
  finish('test_scanners'); }
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Nothing was run.');
requireSandboxAs($webAccount['uid'], $webAccount['gid'], 'www-data');
list ($whichStatus, $clamScan) = runCommand(array('sh', '-c', 'readlink -f "$(command -v clamscan)"'));
$clamScan = trim($clamScan);
if (!is_file($clamScan) or !is_dir('/var/lib/clamav')) testStop('ClamAV is not installed on this machine, & this suite is of what it says. Nothing was run.');


// What is scanned. Every file is made here, & every archive by its own bytes, so no tool is needed to make one & no password opens it.
// A zip of members that are stored as they are, each its name, what it holds & whether it says that it is encrypted.
function storedZip($members) {
  $files = $directory = '';
  foreach ($members as list ($memberName, $contents, $isEncrypted)) {
    $held = ($isEncrypted ? random_bytes(12) : '').$contents;
    $fields = pack('vvvvvVVV', 20, $isEncrypted ? 1 : 0, 0, 0, 23297, crc32($contents), strlen($held), strlen($contents));
    $directory .= "PK\x01\x02".pack('v', 20).$fields.pack('vvvvvVV', strlen($memberName), 0, 0, 0, 0, 0, strlen($files)).$memberName;
    $files .= "PK\x03\x04".$fields.pack('vv', strlen($memberName), 0).$memberName.$held; }
  return $files.$directory."PK\x05\x06".pack('vvvvVVv', 0, 0, count($members), count($members), strlen($directory), strlen($files), 0); }
// A RAR as WinRAR 4 writes one, & as WinRAR 5 does, of one member that is stored as it is. Its member may be encrypted, or everything but its first block.
function rarOfFour($whatIsLocked, $contents = '') {
  $block = function ($kind, $flags, $body) { $head = pack('Cvv', $kind, $flags, 7 + strlen($body)).$body; return pack('v', crc32($head) & 0xffff).$head; };
  $rar = "Rar!\x1a\x07\x00".$block(0x73, ($whatIsLocked === 'all of it') ? 0x80 : 0, str_repeat("\0", 6));
  if ($whatIsLocked === 'all of it') return $rar.random_bytes(72);
  if ($whatIsLocked === 'nothing') return $rar.$block(0x74, 0x8000, pack('VVCVVCCvV', strlen($contents), strlen($contents), 3, crc32($contents), 0x5a21a000, 20, 0x30, 9, 0100644).'plain.txt').$contents.$block(0x7b, 0x4000, '');
  return $rar.$block(0x74, 0x8404, pack('VVCVVCCvV', 32, 20, 3, 0, 0x5a21a000, 29, 0x30, 9, 0100644).'plain.txt'.random_bytes(8)).random_bytes(32).$block(0x7b, 0x4000, ''); }
function rarOfFive($whatIsLocked, $contents = '') {
  $number = function ($value) { $bytes = ''; do { $bytes .= chr(($value & 127) | ($value > 127 ? 128 : 0)); $value >>= 7; } while ($value > 0); return $bytes; };
  $block = function ($kind, $body, $extra, $data) use ($number) {
    $head = $number($kind).$number(($extra !== '' ? 1 : 0) | ($data !== '' ? 2 : 0)).($extra !== '' ? $number(strlen($extra)) : '').($data !== '' ? $number(strlen($data)) : '').$body.$extra;
    $head = $number(strlen($head)).$head;
    return pack('V', crc32($head)).$head.$data; };
  $rar = "Rar!\x1a\x07\x01\x00";
  if ($whatIsLocked === 'all of it') return $rar.$block(4, $number(0).$number(0).chr(15).random_bytes(16), '', '').random_bytes(80);
  if ($whatIsLocked === 'nothing') return $rar.$block(1, $number(0), '', '').$block(2, $number(4).$number(strlen($contents)).$number(0100644).pack('V', crc32($contents)).$number(0).$number(1).$number(9).'plain.txt', '', $contents).$block(5, $number(0), '', '');
  $lock = $number(1).$number(0).$number(0).chr(15).random_bytes(32);
  return $rar.$block(1, $number(0), '', '').$block(2, $number(4).$number(20).$number(0100644).pack('V', 0).$number(0).$number(1).$number(9).'plain.txt', $number(strlen($lock)).$lock, random_bytes(32)).$block(5, $number(0), '', ''); }
// A 7z of one member that is stored as it is, of 127 bytes at most, & a tar of one.
function sevenZipOf($memberName, $contents) {
  $name = "\0".implode('', array_map(function ($letter) { return $letter."\0"; }, str_split($memberName)))."\0\0";
  $header = "\x01\x04\x06\x00\x01\x09".chr(strlen($contents))."\x00\x07\x0B\x01\x00\x01\x01\x00\x0C".chr(strlen($contents))."\x0A\x01".pack('V', crc32($contents))."\x00\x08\x00\x00\x05\x01\x11".chr(strlen($name)).$name."\x00\x00";
  $start = pack('PPV', strlen($contents), strlen($header), crc32($header));
  return "7z\xBC\xAF\x27\x1C\x00\x04".pack('V', crc32($start)).$start.$contents.$header; }
function tarOf($memberName, $contents) {
  $header = str_pad($memberName, 100, "\0").sprintf("%07o\0%07o\0%07o\0%011o\0%011o\0", 0644, 0, 0, strlen($contents), 1000000000).'        0'.str_repeat("\0", 100)."ustar\x0000".str_repeat("\0", 247);
  return substr_replace($header, sprintf("%06o\0 ", array_sum(unpack('C*', $header))), 148, 8).$contents.str_repeat("\0", (512 - strlen($contents) % 512) % 512 + 1024); }
// An archive of each kind this application's config.php lists, by the format it lists, & whether ScanCore reads inside it. A kind that takes more than a line to make whole only begins as one.
function oneOfEachKind($contents) {
  $tar = tarOf('plain.txt', $contents);
  $zip = storedZip(array(array('plain.txt', $contents, FALSE)));
  // What xz, LZMA & bzip2 each make of a line of text.
  list ($xz, $lzma, $bzip2) = array_map('base64_decode', array('/Td6WFoAAAFpIt42AgAhARYAAAB0L+WjAQAMYSBjbGVhbiBmaWxlCgAAAAD6opP5AAEhDXXcqNKQQpkNAQAAAAABWVo=', 'XQAAgAD//////////wAwiAhnA73VvH/gPLUxhd1rRX//2f0AAA==', 'QlpoOTFBWSZTWdY1YtAAAAHRAAAQQAArJSAAIgZD1CDJiGhJkVwHi7kinChIaxqxaAA='));
  return array('zip' => array($zip, TRUE), 'cbz' => array($zip, TRUE), 'tar' => array($tar, TRUE), 'gz' => array(gzencode($contents), TRUE), 'tgz' => array(gzencode($tar), TRUE), 'tar.gz' => array(gzencode($tar), TRUE),
    '7z' => array(sevenZipOf('plain.txt', $contents), FALSE), 'rar' => array(rarOfFour('nothing', $contents), FALSE), 'cbr' => array(rarOfFive('nothing', $contents), FALSE), 'bz' => array($bzip2, FALSE), 'bz2' => array($bzip2, FALSE), 'tbz' => array($bzip2, FALSE), 'tar.bz2' => array($bzip2, FALSE),
    'xz' => array($xz, FALSE), 'txz' => array($xz, FALSE), 'lzma' => array($lzma, FALSE), 'z' => array("\x1F\x9D\x90a", FALSE), 'iso' => array(str_repeat("\0", 32768)."\x01CD001\x01".str_repeat("\0", 2041), FALSE), 'vhd' => array(str_repeat("\0", 1024).str_pad('conectix', 512, "\0"), FALSE),
    'vdi' => array(str_pad("<<< Oracle VM VirtualBox Disk Image >>>\n", 64, "\0")."\x7F\x10\xDA\xBE".str_repeat("\0", 444), FALSE), 'cpio' => array('070701'.str_repeat('0', 88).'0000000B'.str_repeat('0', 8)."TRAILER!!!\0", FALSE),
    'deb' => array("!<arch>\ndebian-binary   1000000000  0     0     100644  4         `\n2.0\n", FALSE), 'rpm' => array("\xED\xAB\xEE\xDB\x03".str_repeat("\0", 91), FALSE), 'wim' => array("MSWIM\0\0\0".pack('V', 208).str_repeat("\0", 196), FALSE),
    'arj' => array("\x60\xEA".pack('v', 41)."\x1E\x0B\x01\x02\x10\x00\x02".str_repeat("\0", 40), FALSE), 'cab' => array("MSCF\0\0\0\0".pack('V', 80).str_repeat("\0", 68), FALSE), 'lzh' => array("\x21\xA5-lh0-".str_repeat("\0", 30), FALSE)); }
// What every scanner is told to know: a line of text made for this run.
$flaggedText = 'A line this suite made up '.bin2hex(random_bytes(12));
$doubtedText = 'Another line this suite made up '.bin2hex(random_bytes(12));
$lockedZip = storedZip(array(array('inside.txt', 'nothing here can be read', TRUE)));
$deepZip = storedZip(array(array('last.txt', 'a clean file', FALSE)));
for ($depth = 0; $depth < 40; $depth++) $deepZip = storedZip(array(array('deeper.zip', $deepZip, FALSE)));
$message = "From: someone@far.example\nTo: you@near.example\nSubject: Your account\nMIME-Version: 1.0\nContent-Type: multipart/mixed; boundary=\"part\"\n\n--part\nContent-Type: text/html\n\n"
  .'<html><body><a href="http://far.example/sign-in">https://www.bank.example/sign-in</a></body></html>'."\n--part\nContent-Type: application/zip; name=\"locked.zip\"\nContent-Transfer-Encoding: base64\nContent-Disposition: attachment; filename=\"locked.zip\"\n\n".chunk_split(base64_encode($lockedZip), 76, "\n")."--part--\n";
$Files = array('letter.txt' => 'Nothing in this letter is harmful.', 'table.csv' => "a,b\n1,2\n", 'flagged.txt' => $flaggedText, 'doubted.txt' => $doubtedText, 'deep.zip' => $deepZip, 'packed.zip' => storedZip(array(array('flagged.txt', $flaggedText, FALSE))),
  'mixed.zip' => storedZip(array(array('inside.txt', 'nothing here can be read', TRUE), array('flagged.txt', $flaggedText, FALSE))), 'message.msg' => $message,
  'locked.zip' => $lockedZip, 'partly.zip' => storedZip(array(array('plain.txt', 'a clean file', FALSE), array('inside.txt', 'nothing here can be read', TRUE))), 'nested.zip' => storedZip(array(array('locked.zip', $lockedZip, FALSE))),
  'locked.rar' => rarOfFour('its member'), 'hidden.rar' => rarOfFour('all of it'), 'locked-5.rar' => rarOfFive('its member'), 'hidden-5.rar' => rarOfFive('all of it'),
  'open.7z' => sevenZipOf('plain.txt', 'a clean file'), 'open.rar' => rarOfFour('nothing', 'a clean file'), 'open-5.rar' => rarOfFive('nothing', 'a clean file'), 'packed.7z' => sevenZipOf('flagged.txt', $flaggedText), 'packed.rar' => rarOfFour('nothing', $flaggedText));
$filesFolder = makeFolder(scratchPath('files'), 0755);
foreach ($Files as $fileName => $contents) writeScratchFile($filesFolder.'/'.$fileName, $contents, 0644);
list ($hasSevenZip) = runCommand(array('sh', '-c', 'command -v 7z'));
if ($hasSevenZip === 0) foreach (array('locked.7z' => array(), 'hidden.7z' => array('-mhe=on')) as $fileName => $howItIsLocked) {
  mustRun(array_merge(array('7z', 'a', '-pa suite\'s'), $howItIsLocked, array($filesFolder.'/'.$fileName, $filesFolder.'/letter.txt')));
  $Files[$fileName] = (string)file_get_contents($filesFolder.'/'.$fileName); }
// ClamAV's signatures, & whose links are looked at for one that says another address than it leads to.
if (file_put_contents('/var/lib/clamav/suite.ndb', 'Suite.Flagged:0:*:'.bin2hex($flaggedText)."\n") === FALSE or file_put_contents('/var/lib/clamav/suite.pdb', "H:www.bank.example\n") === FALSE) testStop('ClamAV could not be given its signatures.');
// Which kinds of locked archive this ClamAV reads. One that has no library for RAR says nothing of any.
$LockedFiles = array('locked.zip', 'partly.zip', 'nested.zip', 'locked.7z', 'hidden.7z', 'locked.rar', 'hidden.rar', 'locked-5.rar', 'hidden-5.rar');
$OpenFiles = array('open.7z', 'open.rar', 'open-5.rar');
$ClamAVReads = array();
foreach ($LockedFiles as $fileName) if (isset($Files[$fileName]) && strpos(runCommand(array($clamScan, '--no-summary', '--alert-encrypted-archive=yes', $filesFolder.'/'.$fileName))[1], ': Heuristics.Encrypted.') !== FALSE) $ClamAVReads[] = $fileName;
fwrite(STDOUT, 'NOTE  This ClamAV can tell that these are locked: '.implode(', ', $ClamAVReads).'. It says nothing of: '.(implode(', ', array_diff(array_intersect($LockedFiles, array_keys($Files)), $ClamAVReads)) ?: 'none').'. Not made here: '.(implode(', ', array_diff($LockedFiles, array_keys($Files))) ?: 'none').'.'.PHP_EOL);
// ScanCore reads inside a zip, & sees the lock itself. The pipeline names any other of them for what it is, locked or not.
$ScanCoreReads = array('locked.zip', 'partly.zip', 'nested.zip');


// Part 1. The application is installed & served. Each scanner is itself, but one that is handed a file whose name says so fails, or takes longer than a scan may.
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
giveSettings($hosted.'/Resources/config.php', array('VirusScan' => 'FALSE', 'AllowUserVirusScan' => 'TRUE', 'EnableWorkflows' => 'TRUE', 'EnableWorkflowBuilder' => 'TRUE', 'EnableResourceAwareness' => 'FALSE', 'Verbose' => 'TRUE'));
$configPath = $hosted.'/Resources/config.php';
$configText = preg_replace('/(\'Scan\' *=> *)[0-9]+(, *\n *\'LaTeX\')/', '${1}20${2}', (string)file_get_contents($configPath), 1, $changed);
if ($changed !== 1 or file_put_contents($configPath, $configText) !== strlen($configText)) testStop('A scan could not be given 20 seconds.');
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', $configText, $locationMatch) !== 1) testStop('The configuration names no data location this suite can read.');
$ConvertLoc = mustBeInstallFolder($locationMatch[1]);
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
$installed = $ConvertLoc.'/Application';
$scanCoreFolder = mustBeInstallFolder($installed.'/Resources/Pipelines/ScanCore/ScanCore');
if (!is_file($installed.'/'.$entryPoint) or !is_file($scanCoreFolder.'/ScanCore.php')) testStop('The application could not be installed. '.substr($fixSaid, -1500));
mustRun(array('mount', '-t', 'tmpfs', '-o', 'mode=0755', 'tmpfs', '/usr/local/sbin'));
mustRun(array('cp', $clamScan, '/usr/local/sbin/clamscan-itself'));
$inItsPlace = "#!/bin/sh\nfor last; do :; done\ncase \"\$last\" in\n  */fails*|*/clam-fails*) echo 'ERROR: This was made to fail'; exit 2 ;;\n  */slow*) sleep 90 ;;\nesac\nexec /usr/local/sbin/clamscan-itself \"\$@\"\n";
if (file_put_contents('/usr/local/sbin/clamscan-in-its-place', $inItsPlace) !== strlen($inItsPlace) or !chmod('/usr/local/sbin/clamscan-in-its-place', 0755)) testStop('Nothing could be put in ClamAV\'s place.');
mustRun(array('mount', '--bind', '/usr/local/sbin/clamscan-in-its-place', $clamScan));
mustRun(array('mv', $scanCoreFolder.'/ScanCore.php', $scanCoreFolder.'/ScanCoreItself.php'));
$inItsPlace = "<?php\nif (preg_match('/^(fails|core-fails)/', basename((string)\$argv[1])) === 1) exit(3);\nif (strpos(basename((string)\$argv[1]), 'slow') === 0) sleep(90);\nrequire __DIR__.'/ScanCoreItself.php';\n";
if (file_put_contents($scanCoreFolder.'/ScanCore.php', $inItsPlace) !== strlen($inItsPlace)) testStop('Nothing could be put in ScanCore\'s place.');
// ScanCore is told of the same line by its hash, & of the other as one that is a match & no proof.
$definitions = $scanCoreFolder.'/ScanCore_Combined_Definitions.def';
$definitionsText = (string)file_get_contents($definitions)."\nsha256 Suite.Flagged = ".hash('sha256', $flaggedText)." src=suite added=2026-12-30 confidence=high\nsha256 Suite.Doubted = ".hash('sha256', $doubtedText)." src=suite added=2026-12-30 confidence=low\n";
if (file_put_contents($definitions, $definitionsText) !== strlen($definitionsText)) testStop('ScanCore could not be given its definitions.');
$secretKey = readInstallSecret($ConvertLoc.'/Secrets/'.$applicationName.'-secret.php');
$pagePath = '/HRProprietary/'.$applicationName.'/'.$entryPoint.'?noGui=1';
$served = startServing($webAccount);

// A session of its own for each thing asked, so no report or name of one is another's. Gives back its tokens, its folder & its temporary folder.
function newSession($fileNames) {
  global $tree, $secretKey, $served, $pagePath, $ConvertLoc, $hosted, $Files;
  list ($tokenOne, $tokenTwo) = issueTokens($tree, $secretKey);
  $session = array('Tokens' => array('Token1' => $tokenOne, 'Token2' => $tokenTwo), 'Folder' => '', 'Temporary' => '', 'Answer' => '');
  $foldersBefore = (array)glob($ConvertLoc.'/Sessions/*/*', GLOB_ONLYDIR);
  list (, , $session['Answer']) = askServed($served, $pagePath, $session['Tokens'], array_intersect_key($Files, array_flip($fileNames)));
  $foldersNow = array_values(array_diff((array)glob($ConvertLoc.'/Sessions/*/*', GLOB_ONLYDIR), $foldersBefore));
  if (count($foldersNow) !== 1) testStop('A session could not be made. The application answered: '.substr($session['Answer'], 0, 300));
  $session['Folder'] = $foldersNow[0];
  $session['Temporary'] = $hosted.'/DATA/'.basename(dirname($foldersNow[0])).'/'.basename($foldersNow[0]);
  return $session; }
function mustHold($session, $fileNames) { if (array_diff($fileNames, namesIn($session['Folder'])) !== array()) testStop(implode(', ', $fileNames).' could not be uploaded. The application answered: '.substr($session['Answer'], 0, 300)); return $session; }
function ask($session, $fields) { global $served, $pagePath; return askServed($served, $pagePath, array_merge($session['Tokens'], $fields))[2]; }
// Scans files as a user does from the list, & gives back the report's lines, each without its time & session.
function scanFromList($session, $fileNames, $scanner) {
  ask($session, array_merge(selected('filesToScan', $fileNames), array('scantype' => $scanner)));
  return preg_replace('/^Op-Act, .*?, [0-9a-f]+\/[0-9a-f]+: /', '', explode("\n", trim((string)@file_get_contents($session['Temporary'].'/User_Consolidated_Virus_Scan_Report.txt')))); }
// What a report says of one file, in a word for each scanner that said something of it.
function wordsFor($report, $fileName) {
  $words = array();
  $name = preg_quote($fileName, '/');
  foreach (array('clean' => 'No infection detected in '.$name.'\.', 'infected' => 'Potentially infected file detected at '.$name.'!', 'suspicious' => 'Suspicious file detected at '.$name.'\.', 'incomplete' => $name.' was not scanned in full\.', 'no answer' => $name.' (could not be scanned\.|was not scanned, )') as $word => $pattern)
    foreach (preg_grep('/^'.$pattern.'/', $report) as $line) $words[] = $word;
  return implode(' & ', $words); }
// Runs a workflow on files of a session & waits for it to end. Gives back the status it ended with.
function runWorkflow($session, $steps, $fileNames) {
  $document = json_encode(array('Format' => 'HRProprietary Workflow', 'Version' => 1, 'Name' => 'A suite\'s', 'Steps' => $steps));
  $read = function ($answer) { return preg_match('/^\{"Workflow".*$/m', $answer, $line) === 1 ? (array)json_decode($line[0], TRUE)['Workflow'] : array('State' => 'refused', 'Answer' => substr($answer, 0, 300)); };
  $status = $read(ask($session, array_merge(array('workflowDocument' => $document), selected('workflowFiles', $fileNames))));
  for ($attempt = 0; $attempt < 600 && in_array(isset($status['State']) ? $status['State'] : 'starting', array('starting', 'running'), TRUE); $attempt++) {
    usleep(300000);
    $status = $read(ask($session, array('workflowStatus' => '1'))); }
  return $status; }
function ended($status) { return trim(field($status, 'State').' '.field($status, 'Reason')).implode('', array_map(function ($step) { return ', '.$step['Operation'].' '.$step['State'].' '.$step['Inputs'].'/'.$step['Kept'].'/'.$step['Produced'].($step['Errors'] ? ' with errors' : ''); }, (array)field($status, 'Steps'))); }
check('1.1 the application is installed & served, & this ClamAV can tell that each locked zip is one', array_diff($ScanCoreReads, $ClamAVReads) === array(), implode(', ', $ClamAVReads));


// Part 2. What each scanner says of each file, from the list.
$scanners = array('clamav' => 'ClamAV', 'scancore' => 'ScanCore', 'all' => 'every scanner');
$judged = array('letter.txt' => array('clean', 'clean', 'clean & clean'), 'flagged.txt' => array('infected', 'infected', 'infected & infected'), 'doubted.txt' => array('clean', 'suspicious', 'clean & suspicious'),
  'packed.zip' => array('infected', 'infected', 'infected & infected'), 'mixed.zip' => array('infected', 'infected', 'infected & infected'), 'message.msg' => array('infected', 'clean', 'clean & infected'));
$number = 1;
foreach (array_keys($scanners) as $index => $scanner) {
  $session = mustHold(newSession(array_keys($judged)), array_keys($judged));
  $report = scanFromList($session, array_keys($judged), $scanner);
  $said = $wanted = array();
  foreach ($judged as $fileName => $words) list ($said[$fileName], $wanted[$fileName]) = array(wordsFor($report, $fileName), $words[$index]);
  check('2.'.$number++.' '.$scanners[$scanner].' judges a clean file, one that is infected, one that is suspicious, one infected inside, one that is locked & infected, & a message with a false link & a locked archive as before', $said === $wanted, json_encode(array_diff_assoc($said, $wanted)).' '.substr(implode(' | ', $report), -700));
  // ScanCore calls a zip that is inside so many others a bomb, & ClamAV says that it stopped at its limit, from v4.5.1.
  if ($scanner === 'scancore') continue;
  $report = scanFromList(mustHold(newSession(array('deep.zip')), array('deep.zip')), array('deep.zip'), $scanner);
  check('2.'.$number++.' & where it stops at a limit of its own it says which', wordsFor($report, 'deep.zip') === ($scanner === 'all' ? 'infected & incomplete' : 'incomplete')
    && count(preg_grep('/^Incomplete: deep\.zip \(ClamAV reached its limit on how deeply archives may nest\)$/', $report)) === 1, implode(' | ', preg_grep('/deep/', $report))); }
$noted = array();
foreach (array_keys($scanners) as $scanner) foreach (array_merge($LockedFiles, $OpenFiles) as $fileName) {
  if (!isset($Files[$fileName])) continue;
  $clamAVSays = in_array($fileName, $ClamAVReads, TRUE);
  $report = scanFromList(mustHold(newSession(array($fileName)), array($fileName)), array($fileName), $scanner);
  $said = wordsFor($report, $fileName);
  if ($scanner === 'clamav' && !$clamAVSays) { $noted[] = $fileName.' '.$said; continue; }
  // What each of the two that were asked says of it: that it is encrypted, or that ScanCore reads inside none of its kind.
  $itsLine = '/^Incomplete: '.preg_quote($fileName, '/').' \((%s)\)$/';
  $isSaid = ($scanner === 'scancore' or !$clamAVSays or count(preg_grep(sprintf($itsLine, 'some or all of it is encrypted, & ClamAV cannot read that'), $report)) === 1)
    && ($scanner === 'clamav' or count(preg_grep(sprintf($itsLine, in_array($fileName, $ScanCoreReads, TRUE) ? 'an encrypted member cannot be inspected' : 'ScanCore cannot read inside a (7z|RAR) archive; convert it to a zip & scan the zip'), $report)) === 1);
  check('2.'.$number++.' '.$scanners[$scanner].' says that '.$fileName.' was not read in full, & why', $said === (($scanner !== 'all') ? 'incomplete' : ($clamAVSays ? 'incomplete & incomplete' : 'clean & incomplete')) && $isSaid, $said.' | '.implode(' | ', $report)); }
fwrite(STDOUT, 'NOTE  ClamAV says of the others, each locked in a way it cannot tell or not locked: '.implode(', ', $noted).'.'.PHP_EOL);
// One archive of every kind this application's own list names. What ScanCore cannot read inside it may not call clean, & the one line about it says what it is. Of a bzip2 ScanCore says so itself.
if (preg_match('/^\$UserDearchiveArray = array\(([^)]*)\);/m', (string)file_get_contents($installed.'/Resources/config.php'), $listed) !== 1) testStop('The configuration lists no archive formats this suite can read.');
$listedFormats = array_map(function ($format) { return trim($format, ' \''); }, explode(',', $listed[1]));
$oneOfEach = oneOfEachKind('a clean file');
$wrong = array_map(function ($format) { return $format.' has no sample here'; }, array_values(array_diff($listedFormats, array_keys($oneOfEach))));
foreach (array_chunk(array_intersect($listedFormats, array_keys($oneOfEach)), 12) as $formats) {
  // Each name begins with its format, because a report's line about a tar would otherwise begin as one about a tar.gz does.
  $fileNames = array_map(function ($format) { return str_replace('.', '-', $format).'-made.'.$format; }, $formats);
  foreach ($formats as $index => $format) $Files[$fileNames[$index]] = $oneOfEach[$format][0];
  $report = scanFromList(mustHold(newSession($fileNames), $fileNames), $fileNames, 'scancore');
  foreach ($formats as $index => $format) {
    $said = wordsFor($report, $fileNames[$index]);
    $itsLines = preg_grep('/^Incomplete: '.preg_quote($fileNames[$index], '/').' \((ScanCore cannot read inside an? .+; convert it to a zip & scan the zip|a bzip2 stream is not read)\)$/', $report);
    if ($said !== ($oneOfEach[$format][1] ? 'clean' : 'incomplete') or count($itsLines) !== ($oneOfEach[$format][1] ? 0 : 1)) $wrong[] = $format.' '.$said.' '.implode(' ', $itsLines); } }
check('2.'.$number++.' ScanCore calls no archive clean but one it reads inside, of the '.count($listedFormats).' kinds config.php lists, & of each other one it is said what it is & what to do', $wrong === array() && count($listedFormats) > 20, implode(' | ', $wrong));


// Part 3. A workflow scans a group & hands on what it passed. A locked archive goes on & is named, whichever scanner ran, & nothing else is said of it.
$renamed = array(array('Operation' => 'Scan'), array('Operation' => 'Rename', 'Input' => 'previous', 'Options' => array('Pattern' => '{name}-taken')));
$group = array('letter.txt', 'locked.zip', 'table.csv');
$statuses = array();
$number = 1;
foreach (array_keys($scanners) as $scanner) {
  $session = mustHold(newSession($group), $group);
  $renamed[0]['Options'] = array('Scanner' => $scanner);
  $status = runWorkflow($session, $renamed, $group);
  $statuses[$scanner] = array(ended($status), field($status, 'Infected'), field($status, 'Suspicious'), field($status, 'Incomplete'), field($status, 'NotScanned'), array_values(preg_grep('/-taken/', namesIn($session['Folder']))));
  check('3.'.$number++.' a workflow that scans a locked zip with '.$scanners[$scanner].' finishes, names it under Incomplete & hands it on', $statuses[$scanner] === array('finished, Scan done 3/3/1, Rename done 3/0/3', array(), array(), array('locked.zip'), array(), array('letter-taken.txt', 'locked-taken.zip', 'table-taken.csv')), json_encode($statuses[$scanner])); }
check('3.'.$number++.' so one archive has one treatment, whichever scanner ran', count(array_unique(array_map('json_encode', $statuses))) === 1, json_encode($statuses));
// So has one of each kind that this ClamAV can tell is locked, which ScanCore cannot read inside but in a zip.
$group = array_merge(array('letter.txt'), array_values(array_intersect(array('locked.zip', 'locked.7z', 'hidden.7z', 'locked.rar', 'locked-5.rar'), $ClamAVReads)));
$statuses = array();
foreach (array_keys($scanners) as $scanner) {
  $renamed[0]['Options'] = array('Scanner' => $scanner);
  $status = runWorkflow(mustHold(newSession($group), $group), $renamed, $group);
  $statuses[$scanner] = array(ended($status), field($status, 'Infected'), field($status, 'Suspicious'), field($status, 'Incomplete'), field($status, 'NotScanned')); }
check('3.'.$number++.' & so has one of every other kind this ClamAV can tell is locked', count(array_unique(array_map('json_encode', $statuses))) === 1 && $statuses['scancore'] === array('finished, Scan done '.count($group).'/'.count($group).'/1, Rename done '.count($group).'/0/'.count($group), array(), array(), array_slice($group, 1), array()), json_encode($statuses));
// What no password locks is read inside once it is a zip, so a workflow makes one of it & scans that, as the documents say to. An application that has no 7-Zip makes none.
$asZip = array(array('Operation' => 'Convert', 'Options' => array('Extension' => 'zip', 'Filename' => 'made')), array('Operation' => 'Scan', 'Input' => 'previous', 'Options' => array('Scanner' => 'scancore')));
$hasNoSevenZip = FALSE;
foreach (array('packed.7z' => 'open.7z', 'packed.rar' => 'open.rar') as $infectedFile => $cleanFile) {
  $status = runWorkflow(mustHold(newSession(array($infectedFile)), array($infectedFile)), array_slice($asZip, 0, 1), array($infectedFile));
  foreach ((array)glob($ConvertLoc.'/Logs/*.txt') as $logPath) if (strpos((string)file_get_contents($logPath), 'The installed 7-Zip version is missing, unidentifiable, or too old') !== FALSE) $hasNoSevenZip = TRUE;
  if ($hasNoSevenZip) break;
  $statuses = array();
  foreach (array('alone' => array($infectedFile, array(array('Operation' => 'Scan', 'Options' => array('Scanner' => 'scancore')))), 'as a zip' => array($infectedFile, $asZip), 'a clean one as a zip' => array($cleanFile, $asZip)) as $how => list ($fileName, $steps)) {
    $status = runWorkflow(mustHold(newSession(array($fileName)), array($fileName)), $steps, array($fileName));
    $statuses[$how] = array(field($status, 'State'), field($status, 'Reason'), field($status, 'Infected'), field($status, 'Incomplete')); }
  check('3.'.$number++.' what is infected inside '.$infectedFile.' is not seen there, & the file is named, & a workflow that makes a zip of it & scans that finds it', $statuses === array('alone' => array('finished', '', array(), array($infectedFile)), 'as a zip' => array('failed', 'threat', array('made.zip'), array()), 'a clean one as a zip' => array('finished', '', array(), array())), json_encode($statuses)); }
// One that is inside a zip is not for ScanCore to name until it is extracted, & then it is scanned by itself.
if (!$hasNoSevenZip) {
  $Files['holds.zip'] = storedZip(array(array('inside.7z', $Files['packed.7z'], FALSE), array('beside.txt', 'a clean file', FALSE)));
  $status = runWorkflow(mustHold(newSession(array('holds.zip')), array('holds.zip')), array(array('Operation' => 'Extract'), $asZip[1]), array('holds.zip'));
  check('3.'.$number++.' & one that was inside a zip is named once a workflow has extracted it', field($status, 'State') === 'finished' && field($status, 'Incomplete') === array('inside.7z') && field($status, 'Infected') === array(), ended($status).' '.json_encode(field($status, 'Incomplete'))); }
if ($hasNoSevenZip) fwrite(STDOUT, 'NOTE  The application finds no 7-Zip it may use here, so no archive was made a zip, or extracted, to be scanned.'.PHP_EOL);
// One file each scanner fails on, one it takes too long over & one only the other of the two can judge.
$Files = array_merge($Files, array('fails.txt' => 'a clean file', 'slow.txt' => 'a clean file', 'clam-fails.txt' => 'a clean file', 'core-fails.txt' => 'a clean file'));
$renamed[] = array('Operation' => 'Rename', 'Input' => 'selection', 'Options' => array('Pattern' => '{name}-selected'));
foreach (array('clamav' => 'clam-fails.txt', 'scancore' => 'core-fails.txt', 'all' => 'core-fails.txt') as $scanner => $alsoFails) {
  // Only ClamAV stops at a limit of its own on the deep one & says nothing worse of it.
  $notInFull = ($scanner === 'clamav') ? array('locked.zip', 'deep.zip') : array('locked.zip', 'nested.zip');
  $group = array_merge(array('letter.txt', 'fails.txt'), $notInFull, array('slow.txt', $alsoFails, 'table.csv'));
  $session = mustHold(newSession($group), $group);
  $renamed[0]['Options'] = array('Scanner' => $scanner);
  $status = runWorkflow($session, array_slice($renamed, 0, 2), $group);
  $wanted = ($scanner === 'all') ? array('fails.txt', 'slow.txt') : array('fails.txt', 'slow.txt', $alsoFails);
  $handedOn = array_values(array_diff($group, $wanted));
  $names = namesIn($session['Folder']);
  $taken = array_map(function ($fileName) { return pathinfo($fileName, PATHINFO_FILENAME).'-taken.'.pathinfo($fileName, PATHINFO_EXTENSION); }, $handedOn);
  check('3.'.$number++.' '.$scanners[$scanner].' fails on one file of a group & is stopped for its time on another. Neither is handed on, & the rest are', ended($status) === 'finished, Scan done 7/'.count($handedOn).'/1 with errors, Rename done '.count($handedOn).'/0/'.count($handedOn)
    && array_diff($taken, $names) === array() && array_diff($wanted, $names) === array(), ended($status).' '.json_encode($names));
  check('3.'.$number++.' & the status names both apart from the two that were not read in full, which went on'.($scanner === 'all' ? ', & says of the one that a scanner did judge neither' : ''), field($status, 'NotScanned') === $wanted && field($status, 'Incomplete') === $notInFull && field($status, 'Infected') === array(), json_encode($status)); }


// Part 4. A file is scanned as it arrives, & again before something is made of it, where --Virus Scanning-- is on. What a scanner cannot read is let in, as ScanCore's always was.
$number = 1;
$treated = array();
foreach (array('clamav', 'scancore') as $scanner) {
  giveSettings($installed.'/Resources/config.php', array('VirusScan' => 'TRUE', 'AllowUserVirusScan' => 'FALSE', 'DefaultVirusScanner' => '\''.$scanner.'\''));
  $kept = array();
  foreach (array('letter.txt', 'locked.zip', 'nested.zip', 'locked.rar', 'open.7z', 'open.rar', 'flagged.txt', 'mixed.zip') as $fileName) {
    $session = newSession(array($fileName));
    $kept[$fileName] = is_file($session['Folder'].'/'.$fileName); }
  check('4.'.$number++.' where '.$scanners[$scanner].' scans what arrives, a clean file & an archive that is locked or that it cannot read inside are kept, & what is infected is not, locked or not', $kept === array('letter.txt' => TRUE, 'locked.zip' => TRUE, 'nested.zip' => TRUE, 'locked.rar' => TRUE, 'open.7z' => TRUE, 'open.rar' => TRUE, 'flagged.txt' => FALSE, 'mixed.zip' => FALSE), json_encode($kept));
  $group = array('locked.zip', 'locked.rar', 'open.7z', 'letter.txt');
  $session = mustHold(newSession($group), $group);
  $answer = ask($session, array_merge(selected('filesToArchive', $group), array('archextension' => 'tar', 'userfilename' => 'made')));
  $treated[$scanner] = array(preg_replace('/^.*?(?=made|ERROR|Operation|\z)/s', '', $answer), is_file($session['Folder'].'/made.tar'), array_diff($group, namesIn($session['Folder']))); }
check('4.'.$number++.' & such an archive is made something of whichever scanner looks at it first, & alike', $treated['clamav'] === $treated['scancore'] && $treated['clamav'][1] === TRUE && $treated['clamav'][2] === array(), json_encode($treated));
$raised = stopServing($served);
check('4.'.$number++.' PHP raised nothing while the application answered', $raised === '', $raised);

finish('test_scanners');
?>
