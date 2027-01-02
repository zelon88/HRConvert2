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
// / The Image pipeline's converter. pipelineCore.php loads it only to dispatch an Image conversion.
// / Error block 8000 through 8008 belongs to this pipeline.
// / The OCR pipeline raises 8001 for the same ImageMagick.
// / ImageMagick comes from verifiedToolPath().
// / This pipeline carries its own ImageMagick policies, in Policy/policy.xml &, for a webp, from v5.1.7, in PolicyWebp/policy.xml beside this file.
// / Each conversion takes one into its sandbox, where it covers the host's.
// / Nothing is written into the host.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline converter cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to say why ImageMagick made no whole picture, where what it said or how it ended tells, from HRConvert2 v4.5.0.
// / Accepts what it printed, its exit status & the most pictures it holds at once, in that order.
// / Returns the reason as $ConversionRefusal holds one, which is empty where none is known, & a sentence for the log, in that order.
// / A user can act on two. The picture holds more pictures than ImageMagick holds at once under the policies this pipeline carries, or it
// / takes more memory than an image is allowed. Until then either was refused with an error that named neither. Purple_Team NCR-0061.
// / The second shows as ImageMagick or one of its encoders saying that it was refused memory, as the kernel stopping it with KILL, or as
// / the end a webp comes to at the question this pipeline asks of one, which names a width of 1000000000.
// / An encoder that gives no reason of its own, as OpenJPEG's gives none, leaves none to tell.
function imageRefusalReason($toolOutput, $exitStatus, $pictureLimit) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RefusalReason = array();
  $ReasonSentence = '';
  if (stripos((string)$toolOutput, 'list length exceeds limit') !== FALSE) {
    $RefusalReason = array('Kind' => 'too-many', 'Limit' => (int)$pictureLimit);
    $ReasonSentence = ' It holds more pictures than the '.(int)$pictureLimit.' one conversion takes.'; }
  else if ((int)$exitStatus === 137 or preg_match('/cache resources exhausted|memory allocation failed|failed to allocate|cannot allocate|out of memory|not enough memory|bad_alloc|JXL_CHECK: bytes_|exceeds limit `1000000000x/i', (string)$toolOutput) === 1) {
    $RefusalReason = array('Kind' => 'too-large', 'Limit' => 0);
    $ReasonSentence = ' It takes more memory than an image is allowed.'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $toolOutput, $exitStatus, $pictureLimit);
  return array($RefusalReason, $ReasonSentence); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to convert image formats.
// / The binary is supplied by verifiedToolPath() rather than hardcoded, so the version
// / that was verified is provably the version that runs.
// / A dimension of zero is omitted from the geometry rather than written, so the other
// / dimension scales to it. ImageMagick treats WxH as a bounding box & preserves the
// / aspect ratio, so an exclamation mark is added when the user supplied both & therefore
// / asked for both exactly.
// / A file holding several images is read whole only into a format that holds several, from v4.2.8, & the output's format is named.
// / A PDF is read into a format that holds several page by page, by each page's number, from v5.1.7, & what ImageMagick held is counted
// / against the pages PDFInfo counts. ImageMagick 7.1.2-36 reads one page of a PDF read whole & ends with 0, so a picture of one page was
// / handed over as the whole. Purple_Team NCR-0046.
function convertImages($pathname, $newPathname, $extension, $height, $width, $rotate) {
  // / Set variables.
  global $Verbose, $Lol, $Lolol, $SleepTimer, $DirSep, $EnablePerConversionLimits, $ConversionRefusal, $EnableMemoryProtection;
  // / The six value pipeline contract. Success, errors, path, extension, filename & PID.
  // / The last two keep their defaults, & $WorkerPID stays 0 unless a detached process is supervised.
  $OutputFilename = basename($newPathname);
  $WorkerPID = 0;
  $ConversionSuccess = $ConversionErrors = $commandMayRun = $limitIsValid = FALSE;
  $imageBinary = FALSE;
  $returnData = $wh = $wxh = $bgSwitch = $outputExt = $inputExt = $inputFrame = $outputFormat = $magickCommand = $policyFolder = $iconLimit = $inputDecoder = '';
  $inputImages = $pagesDispose = $pagesPrint = $pagesMarker = $countNotice = $picturesAsked = $readLight = $writeLight = $reasonSentence = '';
  $decoderIsNamed = $ghostscriptIsMissing = $pagesAreCounted = $pagesWereCounted = $pagesAreTooMany = FALSE;
  $pageCount = $pageNumber = $pagesHeld = $memoryMegabytes = 0;
  $pagesMatch = $refusalReason = array();
  // / The most pages that are read by their numbers, & the most a webp is made of. It is the list-length both policies allow, because no
  // / version of ImageMagick reads a page by a number past it.
  $pageLimit = 128;
  $policyVariables = array();
  // / The formats this pipeline writes that hold several images, as pages, frames or sizes.
  $multiImageOutputs = array('gif', 'tif', 'tiff', 'pdf', 'webp', 'ico');
  // / The formats this pipeline writes that hold no transparency. A pcx is one, because ImageMagick writes its transparency as a fourth plane,
  // / which Pillow for one refuses to open, & so is a j2k, because nothing in one says which of its parts is transparency.
  $opaqueOutputs = array('jpg', 'jpeg', 'jpe', 'pnm', 'pbm', 'pgm', 'ppm', 'pcx', 'j2k', 'hdr', 'cin', 'eps');
  $stopper = $exitStatus = 0;
  $sleepTime = $SleepTimer;
  // / Locate & verify ImageMagick. A path is returned only when both succeeded.
  $imageBinary = verifiedToolPath('ImageMagick');
  if ($imageBinary === FALSE) {
    $ConversionErrors = TRUE;
    errorEntry('The installed ImageMagick version is missing, unidentifiable, or too old!', 8001, FALSE); }
  else {
    // / Validate the height, width & rotate arguments.
    if (!is_numeric($height) or $height === FALSE) $height = 0;
    if (!is_numeric($width) or $width === FALSE) $width = 0;
    if (!is_numeric($rotate) or (int)$rotate === 0) $rotate = '';
    else $rotate = '-rotate '.escapeshellarg($rotate).' ';
    // / An omitted dimension is unconstrained & the other scales to fit it.
    // / An exclamation mark demands exact dimensions & accepts the distortion, which is
    // / only correct when the user supplied both & therefore asked for both.
    $wxh = (($width > 0) ? $width : '').'x'.(($height > 0) ? $height : '');
    if ($width > 0 && $height > 0) $wxh = $wxh.'!';
    if ($wxh === 'x') $wh = '';
    else $wh = '-resize '.escapeshellarg($wxh).' ';
    // / Isolate the output extension to determine if it lacks native alpha channel support.
    $outputExt = strtolower(pathinfo($newPathname, PATHINFO_EXTENSION));
    // / Flatten transparent pixels against white when exporting to a format with no alpha.
    // / Without this a transparent PNG becomes a black JPEG rather than a white one.
    // / Until HRConvert2 v4.5.0 only a jpg & a jpeg were, & the others showed what the transparency hid. Purple_Team NCR-0061.
    if (in_array($outputExt, $opaqueOutputs, TRUE)) $bgSwitch = '-background white -alpha remove ';
    else $bgSwitch = '-background none ';
    // / An icon holds nothing over 256 pixels a side, & ImageMagick leaves an empty file for a larger one.
    // / A larger image is shrunk to fit, after any size the user asked for.
    // / A smaller one is left as it is.
    if ($outputExt === 'ico') $iconLimit = '-resize '.escapeshellarg('256x256>').' ';
    // / A layered PSD, a PDF of several pages, an animated GIF or a TIFF of several pages holds several images. Read whole into a
    // / format that holds one, ImageMagick writes a numbered file for each & never the file asked for, so the conversion failed.
    // / Such an output is made from the first image. A PSD is always read as its first, which is the image its layers flatten to.
    // / The frame is escaped apart from the path, so the sandbox finds the path it rewrites & no shell reads the brackets as a pattern.
    $inputExt = strtolower(pathinfo($pathname, PATHINFO_EXTENSION));
    if ($inputExt === 'psd' or !in_array($outputExt, $multiImageOutputs, TRUE)) $inputFrame = escapeshellarg('[0]');
    // / The input is read with the decoder imageMagickDecoder() names, from v4.3.0, & with no other, whatever a policy says, so PostScript,
    // / an SVG or an MVG named as an image is handed to that image's decoder, which cannot read it. The decoder is escaped apart from the
    // / path, as the frame is, so the sandbox finds the path it rewrites.
    list ($decoderIsNamed, $inputDecoder) = imageMagickDecoder($pathname, $inputExt);
    // / An OpenEXR & a Radiance HDR hold the light of a scene, & every other format here the shades a screen shows. So each is turned into
    // / shades as it is read, from HRConvert2 v4.5.0, & an OpenEXR back into light as it is written. ImageMagick turns a Radiance HDR into
    // / light as it writes one, but takes the numbers an OpenEXR holds for shades, & writes the light of either into another format as it is.
    // / Each came out far too dark, its shadows most, & an OpenEXR made here was far too bright in any other program. Purple_Team NCR-0061.
    if ($inputDecoder === 'EXR') $readLight = '-set colorspace RGB -colorspace sRGB ';
    else if ($inputDecoder === 'HDR') $readLight = '-colorspace sRGB ';
    if ($outputExt === 'exr') $writeLight = '-colorspace RGB ';
    // / The output is written in the format its extension names, & ImageMagick is told so. Asked for a format it cannot write, it
    // / otherwise warns & writes the format it read under the name asked for, so a host without an AVIF encoder handed out a PNG named avif.
    $outputFormat = escapeshellarg(strtoupper($outputExt).':');
    // / A PDF read into a format that holds several is read page by page, each by its number, as both 7.1.2-36 & 7.1.2-38 read every page
    // / so. A PDF of more pages than that allows is read whole, as 7.1.2-38 reads every page of one & 7.1.2-36 does not. Either way
    // / ImageMagick prints how many images it held, after a word of this conversion's own, to be held to the PDF's pages.
    $inputImages = escapeshellarg($inputDecoder.':').escapeshellarg($pathname).$inputFrame;
    // / ImageMagick reads no PDF itself & runs Ghostscript to, so a PDF is not attempted without it, from v5.1.7. Until then it left nothing,
    // / & only ImageMagick's own line in the log said why. Purple_Team NCR-0047.
    $ghostscriptIsMissing = ($decoderIsNamed && $inputDecoder === 'PDF' && verifiedToolPath('Ghostscript') === FALSE);
    $pagesAreCounted = ($decoderIsNamed && !$ghostscriptIsMissing && $inputDecoder === 'PDF' && $inputFrame === '' && in_array($outputExt, $multiImageOutputs, TRUE));
    if ($pagesAreCounted) {
      list ($pagesWereCounted, $pageCount, $countNotice) = readPdfPageCount($pathname);
      $pagesAreTooMany = ($pagesWereCounted && $outputExt === 'webp' && $pageCount > $pageLimit);
      if ($pagesWereCounted && $pageCount <= $pageLimit) {
        $inputImages = '';
        for ($pageNumber = 0; $pageNumber < $pageCount; $pageNumber++) $inputImages = $inputImages.($pageNumber > 0 ? ' ' : '').escapeshellarg('PDF:').escapeshellarg($pathname).escapeshellarg('['.$pageNumber.']'); }
      $pagesMarker = 'pages'.bin2hex(random_bytes(8));
      $pagesPrint = '-print '.escapeshellarg($pagesMarker.' %n\n').' ';
      // / A page is ink with nothing behind it, so each page of a gif or a webp is taken away before the next is shown, or the pages before it
      // / show through. An animation handed in keeps what it says itself, because one saved as what changes needs the picture before.
      // / What the pages are shown on is then made as large as the largest of them. Each page keeps its own size, & a gif or a webp is shown at
      // / its first one's, so a page wider or taller than the first was cut to it.
      $pagesDispose = '-set dispose Background -layers trim-bounds '; }
    // / A webp of several pictures is written only where they take no more than half of what an image is allowed, each as large as the whole
    // / is & 4 bytes to a pixel, from v5.1.7. ImageMagick is asked once it holds them all, for a picture of one row that is wider than any may
    // / be where they take more, so it ends with 1 there & writes nothing. The figure is the Engine's, & where it holds conversions to none
    // / nothing is asked.
    if ($outputExt === 'webp' && $EnablePerConversionLimits) {
      list ($limitIsValid, , $memoryMegabytes) = resolveConversionLimit('imagemagick', TRUE);
      if ($limitIsValid) $picturesAsked = '-size '.escapeshellarg('%[fx:(n>1&&n*max(w,page.width)*max(h,page.height)>'.((int)$memoryMegabytes * 131072).')?1000000000:1]x1').' '.escapeshellarg('xc:').' +delete '; }
    // / Build & sandbox the command once. It does not change between retries.
    // / The input comes FIRST. -alpha remove is an operation & needs an image already
    // / loaded, so a settings block placed before the input fails with no images found.
    $magickCommand = escapeshellarg($imageBinary).' '.$inputImages.' '.$readLight.$bgSwitch.$wh.$rotate.$iconLimit.$pagesDispose.$pagesPrint.$picturesAsked.$writeLight.$outputFormat.escapeshellarg($newPathname);
    // / The policy folder is the sandbox's read only resource, where the profile's Overlays put its
    // / policy.xml in place of the host's, & it is named in MAGICK_CONFIGURE_PATH, which ImageMagick
    // / reads before its own configuration, so a host whose policy sits somewhere else still loads
    // / this one first.
    // / A webp is made under the policy in PolicyWebp, from v5.1.7. One made of an xpm is not, because an xpm is read whole & that policy
    // / refuses a large one. What reads the file decides it, not what the file is called.
    $policyFolder = dirname(__FILE__).$DirSep.(($outputExt === 'webp' && $inputDecoder !== 'XPM') ? 'PolicyWebp' : 'Policy');
    if (is_file($policyFolder.$DirSep.'policy.xml')) $policyVariables = array('MAGICK_CONFIGURE_PATH' => $policyFolder);
    else {
      $policyFolder = '';
      warningEntry('The ImageMagick policy the Image pipeline carries is missing, so this conversion runs under the host\'s own. Restore the pipeline from the release this installation came from.'); }
    // / The policy.xml the installed ImageMagick reads is covered too, wherever its build keeps it.
    if ($policyFolder !== '' && function_exists('coverResolvedImageMagickPolicy')) coverResolvedImageMagickPolicy('imagemagick');
    list ($commandMayRun, $magickCommand) = sandboxCommand($magickCommand, $pathname, $newPathname, FALSE, 'imagemagick', $policyFolder, $policyVariables);
    // / A file named pdf that holds no PDF is the one file no decoder is named for, because Ghostscript would read it as PostScript.
    if (!$decoderIsNamed) {
      $ConversionErrors = TRUE;
      errorEntry('A file named pdf that holds no PDF was refused, so ImageMagick never read it!', 8003, FALSE); }
    else if (!$commandMayRun) {
      $ConversionErrors = TRUE;
      errorEntry('Bubblewrap is missing or non functional, so this image conversion cannot be isolated! '.answerSandboxRefusal(8002), 8002, FALSE); }
    else if ($ghostscriptIsMissing) {
      $ConversionErrors = TRUE;
      errorEntry('The installed Ghostscript version is missing, unidentifiable, or too old, & ImageMagick reads a PDF through it!', 8006, FALSE); }
    else if ($pagesAreCounted && !$pagesWereCounted) {
      $ConversionErrors = TRUE;
      errorEntry('The pages of a PDF could not be counted, so no picture of every page was made! '.$countNotice, 8004, FALSE); }
    // / A PDF that holds more pages than a webp is made of is refused before ImageMagick is run. A gif & a tif of one are made as ever.
    else if ($pagesAreTooMany) {
      $ConversionErrors = TRUE;
      $ConversionRefusal = array('Kind' => 'too-many', 'Limit' => $pageLimit);
      errorEntry('The PDF holds '.$pageCount.' pages & a webp is made of '.$pageLimit.' at most, so none was made!', 8008, FALSE); }
    else {
      if ($Verbose) logEntry('Converting image.');
      // / Attempt the conversion, & stop at the first attempt that leaves a file. From v5.1.7 a converter that ran to its end
      // / & left none is not asked again, because it would leave none again, & one a signal stopped is, as pipelineRetryIsDue() decides.
      while (pipelineRetryIsDue($newPathname, $stopper, $exitStatus)) {
        // / If the last conversion attempt failed, wait a moment before trying again.
        if ($stopper !== 0) sleep($sleepTime++);
        list ($returnData, $exitStatus) = runPipelineCommand($magickCommand);
        // / Count the number of conversions to avoid infinite loops.
        $stopper++; }
      // / Log the output of the operation to the logfile, if it is not blank.
      if ($Verbose && trim($returnData) !== '') logEntry('ImageMagick returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData)))));
      // / What the converter printed is logged above, with --Enhanced Logging Verbosity-- on.
      // / Where it says why it made no whole picture, each error below says so too, & so is the user told, from HRConvert2 v4.5.0.
      if (!file_exists($newPathname) or (int)$exitStatus !== 0) list ($refusalReason, $reasonSentence) = imageRefusalReason($returnData, $exitStatus, $pageLimit - 1);
      // / A picture is handed over only where ImageMagick ended with 0, & is taken away otherwise, from v5.1.7. It ends with 1 where it
      // / could not make or write all of it, as where it has used the memory an image is allowed or there is no room left, & what it leaves
      // / then may open & be black, or hold the pictures it did write. It ends with 0 where all it had to say was a warning.
      // / One of a PDF is handed over only where ImageMagick held every page the PDF holds as well. It says how many it held before it
      // / writes them, so where it stopped before that it is taken to have held none.
      if ($pagesAreCounted) {
        $pagesHeld = (preg_match('/'.$pagesMarker.' ([0-9]{1,9})/', (string)$returnData, $pagesMatch) === 1 ? (int)$pagesMatch[1] : 0);
        if (!file_exists($newPathname) or $pagesHeld !== $pageCount or (int)$exitStatus !== 0) {
          $ConversionErrors = TRUE;
          if (file_exists($newPathname)) @unlink($newPathname);
          errorEntry('ImageMagick held '.$pagesHeld.' of the '.$pageCount.' pages of the PDF & ended with '.(int)$exitStatus.', so no picture of it was handed over!'.$reasonSentence, 8005, FALSE); } }
      // / Every attempt was made & none left a file.
      else if (!file_exists($newPathname)) {
        $ConversionErrors = TRUE;
        errorEntry('The image converter produced no file after '.$stopper.' attempt(s)!'.$reasonSentence, 8000, FALSE); }
      else if ((int)$exitStatus !== 0) {
        $ConversionErrors = TRUE;
        @unlink($newPathname);
        errorEntry('ImageMagick ended with '.(int)$exitStatus.', so the picture it left was not handed over!'.$reasonSentence, 8007, FALSE); }
      // / The output file is the only verdict on whether the conversion produced anything.
      // / This check must stay inside the gates, or a stale output file from an earlier
      // / attempt would report success for a conversion that was refused & never ran.
      if (file_exists($newPathname)) $ConversionSuccess = TRUE;
      else if (count($refusalReason) > 0) $ConversionRefusal = $refusalReason; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $returnData, $stopper, $exitStatus, $pathname, $height, $width, $wxh, $rotate, $wh, $sleepTime, $outputExt, $inputExt, $inputFrame, $outputFormat, $multiImageOutputs, $opaqueOutputs, $bgSwitch, $iconLimit, $imageBinary, $magickCommand, $commandMayRun, $policyFolder, $policyVariables, $decoderIsNamed, $inputDecoder,
    $inputImages, $pagesDispose, $pagesPrint, $pagesMarker, $countNotice, $ghostscriptIsMissing, $pagesAreCounted, $pagesWereCounted, $pagesAreTooMany, $pageCount, $pageNumber, $pagesHeld, $pagesMatch, $pageLimit, $picturesAsked, $readLight, $writeLight, $refusalReason, $reasonSentence, $limitIsValid, $memoryMegabytes);
  return array($ConversionSuccess, $ConversionErrors, $newPathname, $extension, $OutputFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------

?>
