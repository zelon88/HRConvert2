<?php
// HRProprietary Engine v5.1.7ur. The suite of a PDF's pages, from v5.1.7. It installs the application, serves it, sends it scans & reads what
// it hands over, with the ImageMagick, Ghostscript, PDFInfo & Tesseract this machine has. Purple_Team HOLD-0009, NCR-0046 & NCR-0051.
//
//   bash Documentation/Build/Tests/assemble-example.sh /path/to/a/new/folder
//   cd /path/to/a/new/folder
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_pdf_pages-cli.php
// Run it from the root of the assembled Example, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// Every other suite of the pipelines has a stand-in for each converter, so that it runs anywhere & a fault can be made to happen. None
// can say what the ImageMagick an application builds does with a PDF, & 7.1.2-36 read one page of any. So this one runs the real tools, &
// its first check names the ImageMagick that ran. It copies the tree to /var/www/html/HRProprietary, writes its configuration with
// --config --repair, installs it with -fp, each as root, as an administrator would, & serves it with PHP's own web server as the web
// server account, on the loopback alone. Everything after is asked as a page asks it: a file is uploaded, & OCR or a conversion is asked for.
// Each scan is made here, by Ghostscript, from a page this suite writes, as a picture that holds no text. Each of its pages says the scan's
// own word & its number in words, so a page that is missing, twice, out of order or another scan's is seen. A picture's own pages are
// read back with Tesseract the same way. One PDF is uploaded as it is drawn, ink alone on pages of three sizes, & the gif & the webp made
// of it are read as a viewer shows them. It takes about three minutes, most of them in Part 4.
// An application whose entry point takes no such request is held to that alone.
//
// It removes nothing. The web server it starts is stopped, & what it wrote is memory that is gone when the contained run ends.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & serves it, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
$contractText = (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php');
if (preg_match('/^\$EngineApplicationName = \'([A-Za-z0-9]+)\';$/m', $contractText, $nameMatch) !== 1) testStop($tree.' holds no contract that names its application.');
$applicationName = $nameMatch[1];
$entryPoint = testEntryPoint($tree);
$entryText = (string)@file_get_contents($tree.'/'.$entryPoint);
if (strpos($entryText, '$_POST[\'pdfworkSelected\']') === FALSE or strpos($entryText, '$_POST[\'convertSelected\']') === FALSE) {
  check('the '.$applicationName.' takes no request to read or convert a file, so nothing here is asked of it', is_file($tree.'/'.$entryPoint));
  finish('test_pdf_pages'); }

// Gives the first program of a name found in the folders the Engine looks in, in their order, or nothing.
function firstProgram($programName) {
  foreach (array('/usr/local/bin', '/usr/local/sbin', '/usr/bin', '/usr/sbin', '/bin', '/sbin') as $folder) if (is_file($folder.'/'.$programName) && is_executable($folder.'/'.$programName)) return $folder.'/'.$programName;
  return ''; }
foreach (array('magick', 'gs', 'pdfinfo', 'pdftotext', 'tesseract', 'bwrap', 'setpriv', 'setsid') as $programName) if (firstProgram($programName) === '') testStop($programName.' is not installed here, & this suite asks what the real one does. Nothing was run.');
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Nothing was run.');
requireSandboxAs($webAccount['uid'], $webAccount['gid'], 'www-data');

$scanFolder = makeFolder(scratchPath('scans'), 0700);
$frameFolder = makeFolder(scratchPath('frames'), 0700);
// The words a page's number is said in, one for each of its digits, because Tesseract reads a word of large letters more surely than a digit.
$digitWords = array('ZERO', 'ONE', 'TWO', 'THREE', 'FOUR', 'FIVE', 'SIX', 'SEVEN', 'EIGHT', 'NINE');

// Says a page's number as the words of its digits, as ONE TWO SEVEN for 127.
function numberSaid($pageNumber) {
  global $digitWords;
  return implode(' ', array_map(function ($digit) use ($digitWords) { return $digitWords[(int)$digit]; }, str_split((string)$pageNumber))); }

// What is drawn on a page that says a word, PAGE & its number in words, a line for each, in letters of the size named, from the place named
// down by the step named.
function pageSaying($pageWord, $pageNumber, $letterSize, $left, $top, $step) {
  return 'BT /F1 '.$letterSize.' Tf '.$left.' '.$top.' Td ('.$pageWord.') Tj 0 -'.$step.' Td (PAGE) Tj 0 -'.$step.' Td ('.numberSaid($pageNumber).') Tj ET'; }

// Draws a PDF of text, with a page for each entry, which holds the page's width, its height & what is drawn on it. Gives back its contents.
function drawPdf($pagesDrawn) {
  $objects = array(1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>');
  $pageNames = '';
  foreach (array_values($pagesDrawn) as $page => list ($pageWidth, $pageHeight, $drawn)) {
    $objects[4 + $page * 2] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$pageWidth.' '.$pageHeight.'] /Resources << /Font << /F1 3 0 R >> >> /Contents '.(5 + $page * 2).' 0 R >>';
    $objects[5 + $page * 2] = '<< /Length '.strlen($drawn).' >>'."\nstream\n".$drawn."\nendstream";
    $pageNames .= (4 + $page * 2).' 0 R '; }
  $objects[2] = '<< /Type /Pages /Count '.count($pagesDrawn).' /Kids [ '.$pageNames.'] >>';
  ksort($objects);
  $drawing = "%PDF-1.4\n";
  $places = array();
  foreach ($objects as $number => $object) {
    $places[$number] = strlen($drawing);
    $drawing .= $number." 0 obj\n".$object."\nendobj\n"; }
  $crossReference = strlen($drawing);
  $drawing .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
  foreach ($places as $place) $drawing .= sprintf('%010d 00000 n ', $place)."\n";
  $drawing .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$crossReference."\n%%EOF\n";
  return $drawing; }

// Makes a scan: a PDF whose pages are pictures alone, each saying the word named, PAGE & its number in words. Gives back its contents.
// A page is a Letter page, or a small one, for a scan so long that Letter pages would take more memory than an image is allowed.
function makeScan($scanWord, $pageCount, $isSmall = FALSE) {
  global $scanFolder;
  static $scansMade = 0;
  $scansMade++;
  $drawnPath = writeScratchFile($scanFolder.'/drawn-'.$scansMade.'.pdf', drawPdf(array_map(function ($number) use ($scanWord, $isSmall) {
    return $isSmall ? array(360, 200, pageSaying($scanWord, $number, 30, 30, 150, 45)) : array(612, 792, pageSaying($scanWord, $number, 56, 70, 560, 110)); }, range(1, $pageCount))), 0600);
  $scanPath = $scanFolder.'/scan-'.$scansMade.'.pdf';
  list ($status, $said) = runCommand(array(firstProgram('gs'), '-q', '-dSAFER', '-dBATCH', '-dNOPAUSE', '-sDEVICE=pdfimage8', '-r100', '-sOutputFile='.$scanPath, $drawnPath));
  list ($textStatus, $textSaid) = runCommand(array(firstProgram('pdftotext'), $scanPath, '-'));
  list ($countStatus, $countSaid) = runCommand(array(firstProgram('pdfinfo'), $scanPath));
  if ($status !== 0 or trim($textSaid, " \n\f") !== '' or preg_match('/^Pages:\s+'.$pageCount.'$/m', $countSaid) !== 1) testStop('A scan of '.$pageCount.' page(s) that holds no text could not be made here. '.$said.$textSaid.$countSaid);
  return (string)file_get_contents($scanPath); }

// Sends the application one request, as a page sends a form, with the files named, & gives back the status & the answer.
function ask($fields, $files = array()) {
  global $served, $applicationName, $entryPoint, $tokenOne, $tokenTwo;
  list ($status, $headerLines, $answer) = askServed($served, '/HRProprietary/'.$applicationName.'/'.$entryPoint.'?noGui=1', array_merge(array('Token1' => $tokenOne, 'Token2' => $tokenTwo), $fields), $files);
  return array($status, $answer); }

// Finds the newest file of a name anywhere in the application's sessions, & gives back its path, or nothing.
function inSession($fileName) {
  global $ConvertLoc;
  $found = '';
  clearstatcache();
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ConvertLoc.'/Sessions', FilesystemIterator::SKIP_DOTS)) as $sessionFile) if ($sessionFile->getFilename() === $fileName && is_file($sessionFile->getPathname()) && !is_link($sessionFile->getPathname())
    && ($found === '' or filemtime($sessionFile->getPathname()) >= filemtime($found))) $found = $sessionFile->getPathname();
  return $found; }

// Reads which pages a text holds, in order, each as its scan's word & its number.
function pagesSaid($text) {
  global $digitWords;
  $digitPattern = '(?:'.implode('|', $digitWords).')';
  preg_match_all('/([A-Z]+)\s+PAGE\s+('.$digitPattern.'(?:\s+'.$digitPattern.')*)/', strtoupper((string)$text), $pageMatches);
  return array_map(function ($word, $number) { return $word.' '.preg_replace('/\s+/', ' ', $number); }, $pageMatches[1], $pageMatches[2]); }
// What pagesSaid() gives for every page of a scan.
function everyPage($scanWord, $pageCount) { return array_map(function ($number) use ($scanWord) { return $scanWord.' '.numberSaid($number); }, range(1, $pageCount)); }

// The lines the application logged since this was last asked.
function newLines() {
  global $ConvertLoc, $LinesRead;
  $lines = '';
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ConvertLoc.'/Logs', FilesystemIterator::SKIP_DOTS)) as $logFile) if (is_file($logFile->getPathname())) {
    $logText = (string)file_get_contents($logFile->getPathname());
    $lines .= substr($logText, isset($LinesRead[$logFile->getPathname()]) ? $LinesRead[$logFile->getPathname()] : 0);
    $LinesRead[$logFile->getPathname()] = strlen($logText); }
  return $lines; }
// Those of them that are a warning or an error, for a check that fails to show. No listener runs here, so what the application says of that is
// left out.
function newFaults() { return implode(' | ', array_slice(preg_grep('/Core Manager listener/', preg_grep('/WARNING!!!|ERROR!!!/', explode("\n", newLines())), PREG_GREP_INVERT), -4)); }

// Uploads one scan & asks for its text by the method named. Gives back the pages the text says, or nothing where no text was made.
// An application may write over a file of the name, or keep the scan under the next free one & answer with it, as HRConvert2 does from its v4.5.0.
function readScan($fileName, $scanContents, $textName, $method) {
  list ($uploadStatus, $uploadSaid) = ask(array(), array($fileName => $scanContents));
  if (preg_match('/^'.preg_quote(pathinfo($fileName, PATHINFO_FILENAME), '/').'_[0-9]+\.'.preg_quote(pathinfo($fileName, PATHINFO_EXTENSION), '/').'$/m', $uploadSaid, $keptMatch) === 1) $fileName = $keptMatch[0];
  if ($uploadStatus !== 200 or inSession($fileName) === '' or file_get_contents(inSession($fileName)) !== $scanContents) testStop('A scan could not be uploaded. The application answered '.$uploadStatus.': '.substr($uploadSaid, 0, 300).' '.newFaults());
  ask(array('pdfworkSelected' => $fileName, 'pdfextension' => 'txt', 'userpdfconvertfilename' => $textName, 'method' => (string)$method));
  $textPath = inSession($textName.'.txt');
  return ($textPath === '') ? array() : pagesSaid(file_get_contents($textPath)); }


// The application is installed & served, as an administrator would.
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', (string)@file_get_contents($hosted.'/Resources/config.php'), $locationMatch) !== 1) testStop('The configuration names no data location this suite can read.');
$ConvertLoc = mustBeInstallFolder($locationMatch[1]);
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
if (!is_file($ConvertLoc.'/Application/'.$entryPoint)) testStop('The application could not be installed. '.substr($fixSaid, -1500));
list ($tokenOne, $tokenTwo) = issueTokens($tree, readInstallSecret($ConvertLoc.'/Secrets/'.$applicationName.'-secret.php'));
$LinesRead = array();
$served = startServing($webAccount);


// Part 1. The tools that run, & a scan of every shape the holds & the nonconformances name, by the method a page offers first & by the advanced one.
list ($magickStatus, $magickSaid) = runCommand(array(firstProgram('magick'), '-version'));
$magickVersion = (preg_match('/^Version: ImageMagick (7\.\S+)/m', $magickSaid, $versionMatch) === 1) ? $versionMatch[1] : '';
check('1.1 the ImageMagick that runs here is '.$magickVersion.', at '.firstProgram('magick'), $magickVersion !== '', $magickSaid);
foreach (array('1.2' => array(3, 0, 'automatic'), '1.3' => array(3, 2, 'advanced'), '1.4' => array(11, 0, 'automatic'), '1.5' => array(11, 2, 'advanced')) as $number => list ($pageCount, $method, $methodName)) {
  newLines();
  $pages = readScan('pages'.str_replace('.', '', $number).'.pdf', makeScan('ALPHA', $pageCount), 'read'.str_replace('.', '', $number), $method);
  check($number.' a scan of '.$pageCount.' pages by the '.$methodName.' method gives every page, in order', $pages === everyPage('ALPHA', $pageCount), json_encode($pages).' '.newFaults()); }

// Part 2. Two scans of one name in one session. The second gives its own pages, all of them & nothing else.
foreach (array('2.1' => array('fewer', 5, 2), '2.2' => array('more', 1, 3)) as $number => list ($shape, $firstCount, $secondCount)) {
  $scanName = 'again'.str_replace('.', '', $number);
  newLines();
  $first = readScan($scanName.'.pdf', makeScan('ALPHA', $firstCount), $scanName.'-first', 2);
  $second = readScan($scanName.'.pdf', makeScan('BRAVO', $secondCount), $scanName.'-second', 2);
  check($number.' a second scan of a name the session read before, with '.$shape.' pages, gives its own pages alone', $first === everyPage('ALPHA', $firstCount) && $second === everyPage('BRAVO', $secondCount), json_encode(array($first, $second)).' '.newFaults()); }

// Part 3. A picture of a PDF's pages, in each format that holds several. Each page of the picture is read back.
$pictured = makeScan('ALPHA', 3);
ask(array(), array('picture.pdf' => $pictured));
if (inSession('picture.pdf') === '') testStop('A scan could not be uploaded to make a picture of. '.newFaults());
foreach (array('3.1' => 'tif', '3.2' => 'tiff', '3.3' => 'gif') as $number => $format) {
  newLines();
  ask(array('convertSelected' => 'picture.pdf', 'extension' => $format, 'userconvertfilename' => 'made'));
  $madePath = inSession('made.'.$format);
  $pages = array();
  if ($madePath !== '') {
    list ($countStatus, $countSaid) = runCommand(array(firstProgram('magick'), 'identify', '-format', '%s ', $madePath));
    foreach (array_filter(explode(' ', trim($countSaid)), 'ctype_digit') as $pageIndex) {
      $pagePicture = $frameFolder.'/'.$format.'-'.$pageIndex.'.png';
      runCommand(array(firstProgram('magick'), $madePath.'['.$pageIndex.']', $pagePicture));
      list ($readStatus, $readSaid) = runCommand(array(firstProgram('tesseract'), $pagePicture, 'stdout'));
      $pages[] = implode(' & ', pagesSaid($readSaid)); } }
  check($number.' a PDF of 3 pages gives a '.$format.' of 3, each the page it should be', $pages === everyPage('ALPHA', 3), json_encode($pages).' '.newFaults()); }
// A page made on a computer is ink with nothing behind it, & the pages of a PDF may differ in size. A gif & a webp show their pictures one after
// another in one place, so each is drawn here as a viewer shows it, on white, & read back. Its own page's words are there, all of them, & no other's.
ask(array(), array('inked.pdf' => drawPdf(array(array(360, 200, pageSaying('CHARLIE', 1, 30, 30, 150, 45)), array(612, 792, pageSaying('CHARLIE', 2, 56, 70, 560, 110)), array(500, 400, pageSaying('CHARLIE', 3, 40, 220, 160, 55))))));
if (inSession('inked.pdf') === '') testStop('A PDF could not be uploaded to make a picture of. '.newFaults());
foreach (array('3.4' => 'gif', '3.5' => 'webp') as $number => $format) {
  newLines();
  ask(array('convertSelected' => 'inked.pdf', 'extension' => $format, 'userconvertfilename' => 'shown'));
  $madePath = inSession('shown.'.$format);
  $pages = array();
  if ($madePath !== '') {
    list ($shownStatus, $shownSaid) = runCommand(array(firstProgram('magick'), $madePath, '-coalesce', '-background', 'white', '-alpha', 'remove', '-resize', '300%', $frameFolder.'/shown-'.$format.'-%d.png'));
    foreach (glob($frameFolder.'/shown-'.$format.'-*.png') as $pagePicture) {
      list ($readStatus, $readSaid) = runCommand(array(firstProgram('tesseract'), $pagePicture, 'stdout'));
      $pages[] = implode(' & ', pagesSaid($readSaid)); } }
  check($number.' a PDF whose pages are ink alone & differ in size gives a '.$format.' that shows each page whole & by itself', $pages === everyPage('CHARLIE', 3), json_encode($pages).' '.newFaults()); }

// Part 4. Longer PDFs, of 127, 128 & 130 pages, through both pipelines, because 128 pages are the most ImageMagick reads by their numbers under
// the Image pipeline's policy. Purple_Team WO-0018. The tif is read back with Tesseract, page by page, because the policy the build script
// installs lets no tool of ImageMagick's read a list so long. 7.1.2-36 reads no PDF of more than 128 pages whole, so there the user is told
// & nothing is handed over.
foreach (array('4.1' => 127, '4.2' => 128, '4.3' => 130) as $number => $pageCount) {
  $longScan = makeScan('BRAVO', $pageCount, TRUE);
  newLines();
  $pages = readScan('long'.$pageCount.'.pdf', $longScan, 'long'.$pageCount, 2);
  check($number.' a scan of '.$pageCount.' pages gives every page, in order', $pages === everyPage('BRAVO', $pageCount), count($pages).' pages, the last '.json_encode(end($pages)).' '.newFaults());
  newLines();
  list ($answerStatus, $answer) = ask(array('convertSelected' => 'long'.$pageCount.'.pdf', 'extension' => 'tif', 'userconvertfilename' => 'long'.$pageCount));
  $madePath = inSession('long'.$pageCount.'.tif');
  $pages = array();
  if ($madePath !== '') {
    list ($readStatus, $readSaid) = runCommand(array(firstProgram('tesseract'), $madePath, 'stdout'));
    $pages = pagesSaid($readSaid); }
  $lines = newLines();
  $wasRefused = ($madePath === '' && strpos($answer, 'ERROR!!!') !== FALSE && preg_match('/ERROR!!!.*-8005, .* held 1 of the '.$pageCount.' pages of the PDF/', $lines) === 1);
  if ($magickVersion === '7.1.2-36' && $pageCount > 128) check($number.' & as a tif it is refused, because this ImageMagick read one page of it, & the user is told', $wasRefused, substr($answer, 0, 300).' '.$madePath);
  else check($number.' & gives a tif of every page, in order', $pages === everyPage('BRAVO', $pageCount), count($pages).' pages, the last '.json_encode(end($pages)).' '.substr($answer, 0, 300)); }


// The web server is stopped, with what it started.
$raised = stopServing($served);
check('5.1 PHP raised nothing of its own while the application answered', $raised === '', $raised);

// Which ImageMagick ran is part of what this suite says, because a check of a PDF's pages holds for that one alone.
$scriptText = (string)@file_get_contents($tree.'/Documentation/Build/build-imagemagick-v7.sh');
fwrite(STDOUT, 'ImageMagick '.$magickVersion.', at '.firstProgram('magick').', is the one that ran.'.((preg_match('/^IM_VERSION="([^"]+)"$/m', $scriptText, $scriptMatch) === 1) ? ' The script this tree carries builds '.$scriptMatch[1].'.' : '').PHP_EOL);
finish('test_pdf_pages');
