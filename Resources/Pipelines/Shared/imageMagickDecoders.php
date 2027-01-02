<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 11/19/2026 by Justin Grimes, www.github.com/zelon88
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
// / The ImageMagick decoder shared module, which is not a pipeline & converts nothing on its own.
// / It names the decoder ImageMagick reads an image with, which a command puts before the image's path, as DECODER:path.
// / It counts a PDF's pages too, from v5.1.7, so a pipeline can hold what ImageMagick gave to every page.
// / It covers the policy the installed ImageMagick reads with the one a pipeline carries, from v5.1.8, which each application did for itself.
// / The Identify, Image, OCR & Trace pipelines each hand ImageMagick a file a user gave, or one made of it, so none of them owns it.
// / It is version pinned exactly as a pipeline is, by the table in Resources/Contract/app-engine-config.php.
// / It is loaded once per request, before the first pipeline that declared it.
// / It raises no error of its own. A pipeline whose file is refused raises its own, because it knows what it was converting.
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
$SharedModuleVersion = 'v5.1.8';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to name the decoder ImageMagick reads one image with, from v4.3.0.
// / Accepts the image's path & its extension, in that order.
// / Returns whether a decoder is named, which is FALSE only where the file is refused, & the decoder's name without its colon, in that order.
// / ImageMagick otherwise reads a file by what it holds, so PostScript named png reached Ghostscript & an SVG named png the SVG coder.
// / The policy each pipeline carries refuses those coders in its sandbox, & a host's own policy decides them outside one. A decoder named
// / on the command line is the only one ImageMagick uses, whatever either policy says.
// / The decoder is named by what the file holds, so a photograph named for the wrong format is still read, & by its extension where what
// / it holds says nothing, as a TGA's header does not. A camera raw file holds a TIFF's header, so its own decoder is named from its extension.
// / Nothing a file holds names the PDF decoder, because Ghostscript reads PostScript as readily as a PDF. A file named pdf is read as one
// / only where its first bytes are a PDF's header, as ImageMagick's own test is, & is refused otherwise, which is the one refusal this
// / function makes.
// / A file holding something else under an image's name is handed to that image's decoder, which fails to read it.
function imageMagickDecoder($imagePath, $imageExtension) {
  // / Set variables.
  global $EnableMemoryProtection;
  $DecoderIsNamed = FALSE;
  $ImageDecoder = '';
  $fileHead = $cleanExtension = $contentDecoder = $isoBrand = '';
  $rawDecoders = array('cr2' => 'CR2', 'nef' => 'NEF', 'arw' => 'ARW', 'dng' => 'DNG');
  $extensionDecoders = array('jpg' => 'JPEG', 'jpe' => 'JPEG', 'jpeg' => 'JPEG', 'tif' => 'TIFF', 'tiff' => 'TIFF');
  $cleanExtension = strtolower(trim((string)$imageExtension, '. '));
  // / Every header asked about is in a file's first bytes.
  if (is_file((string)$imagePath) && is_readable((string)$imagePath)) $fileHead = (string)@file_get_contents((string)$imagePath, FALSE, NULL, 0, 64);
  if (strncmp($fileHead, "\xFF\xD8\xFF", 3) === 0) $contentDecoder = 'JPEG';
  else if (strncmp($fileHead, "\x89PNG\r\n\x1A\n", 8) === 0) $contentDecoder = 'PNG';
  else if (strncmp($fileHead, 'GIF87a', 6) === 0 or strncmp($fileHead, 'GIF89a', 6) === 0) $contentDecoder = 'GIF';
  else if (strncmp($fileHead, 'RIFF', 4) === 0 && substr($fileHead, 8, 4) === 'WEBP') $contentDecoder = 'WEBP';
  else if (strncmp($fileHead, 'BM', 2) === 0) $contentDecoder = 'BMP';
  else if (strncmp($fileHead, "II*\x00", 4) === 0 or strncmp($fileHead, "MM\x00*", 4) === 0) $contentDecoder = (isset($rawDecoders[$cleanExtension]) ? $rawDecoders[$cleanExtension] : 'TIFF');
  else if (strncmp($fileHead, "\x00\x00\x01\x00", 4) === 0) $contentDecoder = 'ICO';
  else if (strncmp($fileHead, '8BPS', 4) === 0) $contentDecoder = 'PSD';
  else if (substr($fileHead, 4, 4) === 'ftyp') {
    $isoBrand = substr($fileHead, 8, 4);
    if (in_array($isoBrand, array('avif', 'avis'), TRUE)) $contentDecoder = 'AVIF';
    else if (in_array($isoBrand, array('heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'hevm', 'hevs', 'mif1', 'msf1'), TRUE)) $contentDecoder = ($cleanExtension === 'avif' ? 'AVIF' : 'HEIC'); }
  else if (strncmp($fileHead, "\xFF\x0A", 2) === 0 or strncmp($fileHead, "\x00\x00\x00\x0CJXL \r\n\x87\n", 12) === 0) $contentDecoder = 'JXL';
  else if (strncmp($fileHead, "\x00\x00\x00\x0CjP  \r\n\x87\n", 12) === 0) $contentDecoder = 'JP2';
  else if (strncmp($fileHead, "\xFF\x4F\xFF\x51", 4) === 0) $contentDecoder = 'J2K';
  else if (strncmp($fileHead, "\x76\x2F\x31\x01", 4) === 0) $contentDecoder = 'EXR';
  else if (strncmp($fileHead, '#?RADIANCE', 10) === 0 or strncmp($fileHead, '#?RGBE', 6) === 0) $contentDecoder = 'HDR';
  else if (strncmp($fileHead, 'SDPX', 4) === 0 or strncmp($fileHead, 'XPDS', 4) === 0) $contentDecoder = 'DPX';
  else if (strncmp($fileHead, "\x80\x2A\x5F\xD7", 4) === 0 or strncmp($fileHead, "\xD7\x5F\x2A\x80", 4) === 0) $contentDecoder = 'CIN';
  else if (strncmp($fileHead, 'DDS ', 4) === 0) $contentDecoder = 'DDS';
  else if (preg_match('/^P[1-7]\s/', $fileHead) === 1) $contentDecoder = 'PNM';
  else if (strncmp($fileHead, '/* XPM */', 9) === 0) $contentDecoder = 'XPM';
  else if (preg_match('/^#define\s/', $fileHead) === 1) $contentDecoder = 'XBM';
  // / A PCX header is a single byte & two small numbers, so it is the last thing a file is taken to be.
  else if (strlen($fileHead) > 2 && $fileHead[0] === "\x0A" && in_array(ord($fileHead[1]), array(0, 2, 3, 4, 5), TRUE) && ord($fileHead[2]) === 1) $contentDecoder = 'PCX';
  // / A file named pdf is read as a PDF only where it holds one. Anything that begins as a PDF does under another name is read by its own.
  if ($cleanExtension === 'pdf') $ImageDecoder = ($contentDecoder !== '' ? $contentDecoder : (strncmp($fileHead, '%PDF-', 5) === 0 ? 'PDF' : ''));
  else if ($contentDecoder !== '') $ImageDecoder = $contentDecoder;
  else if (isset($extensionDecoders[$cleanExtension])) $ImageDecoder = $extensionDecoders[$cleanExtension];
  else if (isset($rawDecoders[$cleanExtension])) $ImageDecoder = $rawDecoders[$cleanExtension];
  else if (preg_match('/^[a-z0-9]{1,10}$/', $cleanExtension) === 1) $ImageDecoder = strtoupper($cleanExtension);
  $DecoderIsNamed = ($ImageDecoder !== '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fileHead, $cleanExtension, $contentDecoder, $isoBrand, $rawDecoders, $extensionDecoders, $imagePath, $imageExtension);
  return array($DecoderIsNamed, $ImageDecoder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to count the pages of a PDF ImageMagick is to read, from v5.1.7.
// / Accepts the PDF's path. PDFInfo writes nothing, so it is given no folder to write in, from HRConvert2 v4.5.1. Until then a second path named one.
// / Returns whether the pages were counted, how many there are & why they were not, in that order. The reason is empty where they were.
// / ImageMagick ends with 0 where it gave fewer pages than a PDF holds, & says nothing of it. 7.1.2-36 reads one page of a PDF read whole,
// / & no version reads a page by a number past the list-length a pipeline's policy allows. So a pipeline holds what it was given to this
// / count. Purple_Team NCR-0046.
// / PDFInfo reads the PDF a user gave, so it runs only in a sandbox, under the poppler profile, & never where none could be built.
// / A PDF PDFInfo cannot read, because it is damaged or locked, has no count, & a caller refuses it rather than promise pages it cannot see.
// / A count is taken only where one line alone of what PDFInfo prints gives one.
function readPdfPageCount($pdfPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PagesWereCounted = $commandMayRun = $sandboxIsBuilt = FALSE;
  $PageCount = 0;
  $CountNotice = $infoCommand = $infoOutput = '';
  $pdfInfoBinary = FALSE;
  $exitStatus = -1;
  $pageMatch = array();
  $pdfInfoBinary = verifiedToolPath('PDFInfo');
  if ($pdfInfoBinary === FALSE) $CountNotice = 'PDFInfo is missing, unidentifiable, or too old, so the pages could not be counted.';
  else {
    $infoCommand = escapeshellarg((string)$pdfInfoBinary).' '.escapeshellarg((string)$pdfPath);
    list ($commandMayRun, $infoCommand) = sandboxCommand($infoCommand, (string)$pdfPath, '', FALSE, 'poppler');
    $sandboxIsBuilt = ($commandMayRun && sandboxWasBuilt());
    if (!$sandboxIsBuilt) $CountNotice = 'No sandbox could be built, so PDFInfo was not asked to count the pages. '.describeSandboxFix();
    else {
      list ($infoOutput, $exitStatus) = runPipelineCommand($infoCommand);
      if ((int)$exitStatus === 0 && preg_match_all('/^Pages:/m', (string)$infoOutput) === 1 && preg_match('/^Pages:\s+([0-9]{1,9})\s*$/m', (string)$infoOutput, $pageMatch) === 1 && (int)$pageMatch[1] > 0) {
        $PagesWereCounted = TRUE;
        $PageCount = (int)$pageMatch[1]; }
      else $CountNotice = 'PDFInfo could not count the pages, & ended with '.(int)$exitStatus.'. A PDF that is damaged or locked has no count.'; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $commandMayRun, $sandboxIsBuilt, $infoCommand, $infoOutput, $pdfInfoBinary, $exitStatus, $pageMatch, $pdfPath);
  return array($PagesWereCounted, $PageCount, $CountNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask ImageMagick where its configuration actually lives.
// / Accepts no arguments.
// / Returns the absolute configuration directory, or an empty string when none is found.
// / A distribution package puts policy.xml in /etc/ImageMagick-7, & a build from source puts it under its prefix, usually /usr/local/etc/ImageMagick-7.
// / ImageMagick reports its own configuration path, so it is asked rather than guessed.
// / Nothing is written there, & it is asked so the policy an earlier release wrote there is found & put back.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function resolveImageMagickConfigDir() {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  static $cachedDirectory = NULL;
  $ConfigDirectory = '';
  $magickBinary = $outputLine = '';
  $commandOutput = $pathMatches = $candidateDirectories = array();
  $commandExitCode = 1;
  $candidateDirectory = '';
  if ($cachedDirectory !== NULL) $ConfigDirectory = $cachedDirectory;
  else {
    $magickBinary = locateDependency('magick');
    if ($magickBinary === '') $magickBinary = locateDependency('convert');
    // / -list configure prints CONFIGURE_PATH, which is where this build reads policy.xml.
    if ($magickBinary !== '') {
      // / This does not use sandboxCommand(), because it asks ImageMagick where its configuration lives, which only the tool where it actually lives can answer.
      exec(escapeshellarg($magickBinary).' -list configure 2>&1', $commandOutput, $commandExitCode);
      if ($commandExitCode === 0) {
        foreach ($commandOutput as $outputLine) {
          if ($ConfigDirectory === '' && preg_match('/^CONFIGURE_PATH\s+(\S.*?)\s*$/', (string)$outputLine, $pathMatches)) $ConfigDirectory = rtrim(trim($pathMatches[1]), DIRECTORY_SEPARATOR); } } }
    // / A build that will not say is looked for in the usual places, newest first.
    if ($ConfigDirectory === '') {
      $candidateDirectories = array('/usr/local/etc/ImageMagick-7', '/etc/ImageMagick-7', '/usr/local/etc/ImageMagick-6', '/etc/ImageMagick-6');
      foreach ($candidateDirectories as $candidateDirectory) {
        if ($ConfigDirectory === '' && is_dir($candidateDirectory)) $ConfigDirectory = $candidateDirectory; }
      if ($ConfigDirectory !== '') warningEntry('ImageMagick would not report its configuration path, so '.$ConfigDirectory.' was located by search. Confirm it is the directory this build actually reads.'); }
    if ($Verbose) logEntry('ImageMagick configuration path: '.($ConfigDirectory === '' ? 'NOT FOUND' : $ConfigDirectory).'.');
    $cachedDirectory = $ConfigDirectory; }
  // / The static is never purged. The answer is kept for the life of the process, because ImageMagick is asked by
  // / running it, & purging a static empties it. It holds a path & nothing secret.
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $magickBinary, $outputLine, $commandOutput, $pathMatches, $candidateDirectories, $commandExitCode, $candidateDirectory);
  return $ConfigDirectory; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to cover the policy.xml the installed ImageMagick reads, inside one sandbox profile.
// / Accepts the sandbox profile a conversion is about to run under.
// / Returns TRUE when that profile now covers the file, & FALSE when ImageMagick named no folder.
// / The profiles name where a package or a build from source keeps the policy. A build with another
// / prefix keeps it somewhere else, so ImageMagick is asked, as it is everywhere else, & the answer
// / joins the profile's Overlays. It is asked as a conversion that needs the answer is about to run,
// / because asking as every request starts would run ImageMagick for requests that convert nothing.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function coverResolvedImageMagickPolicy($sandboxProfile) {
  // / Set variables.
  global $EngineSandboxProfiles, $DirSep, $EnableMemoryProtection;
  $PolicyIsCovered = FALSE;
  $configDirectory = $policyPath = '';
  $configDirectory = resolveImageMagickConfigDir();
  if ($configDirectory !== '' && is_array($EngineSandboxProfiles) && isset($EngineSandboxProfiles[$sandboxProfile]) && is_array($EngineSandboxProfiles[$sandboxProfile])) {
    $policyPath = $configDirectory.$DirSep.'policy.xml';
    if (!isset($EngineSandboxProfiles[$sandboxProfile]['Overlays']) or !is_array($EngineSandboxProfiles[$sandboxProfile]['Overlays'])) $EngineSandboxProfiles[$sandboxProfile]['Overlays'] = array();
    if (!isset($EngineSandboxProfiles[$sandboxProfile]['Overlays'][$policyPath])) $EngineSandboxProfiles[$sandboxProfile]['Overlays'][$policyPath] = 'policy.xml';
    $PolicyIsCovered = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $configDirectory, $policyPath, $sandboxProfile);
  return $PolicyIsCovered; }
// / -----------------------------------------------------------------------------------

?>
