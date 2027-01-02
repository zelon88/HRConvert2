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
// / The Video pipeline's converter. pipelineCore.php loads it only to dispatch a Video conversion.
// / Error block 11000 through 11002 belongs to this pipeline.
// / Audio, Video, Subtitle & Stream share the FFMPEG subsystem.
// / Each asks verifiedToolPath(), so one minimum governs all four.
// / No pipeline carries its own version check, because two checks eventually disagree.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline converter cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to convert video formats.
function convertVideos($pathname, $newPathname, $extension) {
  // / Set variables.
  global $Verbose, $Lol, $Lolol, $SleepTimer, $EnableMemoryProtection;
  // / The six value pipeline contract. Success, errors, path, extension, filename & PID.
  // / The last two keep their defaults, & $WorkerPID stays 0 unless a detached process is supervised.
  $OutputFilename = basename($newPathname);
  $WorkerPID = 0;
  $ConversionSuccess = $ConversionErrors = $commandMayRun = FALSE;
  $ffmpegBinary = FALSE;
  $returnData = $ffmpegCommand = $outputExtension = $videoCodec = '';
  $stopper = $exitStatus = 0;
  $sleepTime = $SleepTimer;
  // / Locate & verify FFMPEG. A path is returned only when both succeeded.
  $ffmpegBinary = verifiedToolPath('FFMPEG');
  if ($ffmpegBinary === FALSE) {
    $ConversionErrors = TRUE;
    errorEntry('The installed FFMPEG version is missing, unidentifiable, or too old!', 11001, FALSE); }
  else {
    // / The codec follows the container.
    // / WebM takes VP9 & Opus, Ogg takes Theora & Vorbis, & neither takes H.264.
    // / Every other format is written with libx264.
    // / A 3gp's sound is written as AAC, from v4.3.0. Its own is AMR, which FFMPEG encodes only where it was built with an AMR encoder, &
    // / Ubuntu 24.04's is not, so a 3gp of a video with sound was never written there.
    // / VP9 is encoded in real time, on a thread per row, at a constant quality of 30, from v4.3.0. Its own settings took three times as
    // / long as a 720p video lasted on two cores, & these took a quarter of that & kept nearly all the quality, about as long as H.264.
    $outputExtension = strtolower(trim((string)$extension, '.'));
    if ($outputExtension === 'webm') $videoCodec = ' -c:v libvpx-vp9 -row-mt 1 -deadline realtime -cpu-used 7 -crf 30 -b:v 0 -c:a libopus';
    else if ($outputExtension === 'ogv') $videoCodec = ' -c:v libtheora -c:a libvorbis';
    else if ($outputExtension === '3gp') $videoCodec = ' -c:v libx264 -c:a aac';
    else $videoCodec = ' -c:v libx264';
    // / Standard error is captured, because FFMPEG reports everything there, failures included.
    // / FFMPEG reads the file only with a demuxer ffmpegDemuxerWhitelist() names, from v4.3.0, so a manifest or a list it is handed is
    // / refused, whatever it is called, & no file it names is read.
    $ffmpegCommand = escapeshellarg($ffmpegBinary).' -y -format_whitelist '.escapeshellarg(ffmpegDemuxerWhitelist(FALSE)).' -i '.escapeshellarg($pathname).$videoCodec.' '.escapeshellarg($newPathname).' 2>&1';
    list ($commandMayRun, $ffmpegCommand) = sandboxCommand($ffmpegCommand, $pathname, $newPathname, FALSE, 'ffmpeg');
    if (!$commandMayRun) {
      $ConversionErrors = TRUE;
      errorEntry('Bubblewrap is missing or non functional, so this video conversion cannot be isolated! '.answerSandboxRefusal(11002), 11002, FALSE); }
    else {
      if ($Verbose) logEntry('Converting video.');
      // / Attempt the conversion, & stop at the first attempt that leaves a file. From v5.1.7 a converter that ran to its end
      // / & left none is not asked again, because it would leave none again, & one a signal stopped is, as pipelineRetryIsDue() decides.
      while (pipelineRetryIsDue($newPathname, $stopper, $exitStatus)) {
        // / If the last conversion attempt failed, wait a moment before trying again.
        if ($stopper !== 0) sleep($sleepTime++);
        list ($returnData, $exitStatus) = runPipelineCommand($ffmpegCommand);
        // / Count the number of conversions to avoid infinite loops.
        $stopper++; }
      // / A converter that produced nothing at all is worth a line of its own.
      // / Testing for output & staying silent when there is none meant the one case that
      // / needed explaining was the one case that explained nothing.
      if (!file_exists($newPathname) && trim($returnData) === '') warningEntry('FFMPEG produced no output at all. The command was found & run, & it printed nothing.');
      // / Log the output of the operation to the logfile, if it is not blank.
      if ($Verbose && trim($returnData) !== '') logEntry('Ffmpeg returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData)))));
      // / Every attempt was made & none left a file.
      // / What the converter printed is logged above, with --Enhanced Logging Verbosity-- on.
      if (!file_exists($newPathname)) {
        $ConversionErrors = TRUE;
        errorEntry('The video converter produced no file after '.$stopper.' attempt(s)!', 11000, FALSE);
        // / The error on its own says only that something was tried repeatedly.
        // / The command is what was tried & is the only way to reproduce the failure.
        warningEntry('The command that produced no file was: '.trim($ffmpegCommand)); }
      // / The output file is the only verdict on whether the conversion produced anything.
      if (file_exists($newPathname)) $ConversionSuccess = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $outputExtension, $videoCodec, $returnData, $stopper, $exitStatus, $pathname, $sleepTime, $ffmpegBinary, $ffmpegCommand, $commandMayRun);
  return array($ConversionSuccess, $ConversionErrors, $newPathname, $extension, $OutputFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------

?>
