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
// / The Archive pipeline's converter. pipelineCore.php loads it only to dispatch an Archive conversion.
// / Error block 13000, 13006 through 13011, 13013, 13014, 13105 through 13110 belongs to this pipeline.
// / The Archiver pipeline raises 13012, & shares 13006, 13008, 13009 & 13010 with this one.
// / It also raises 39000 through 39003, which belong to the archiveExtraction.php shared module it extracts with, from v4.1.7.
// / archiveBringsBootFile(), verifyIsoBootloaders() & generateBootableIsoCommand() live here, because only this converter calls them.
// / Its tools come from verifiedToolPath(), as the Archiver pipeline's do & as -v asks for them.
// / This is the only pipeline that renames its own output.
// / An extraction is named differently from what was asked for, which the fifth value of the contract carries.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline converter cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to say whether an archive brings a boot file of its own, from v5.1.7.
// / Accepts the staging folder the archive was extracted into & the path of the boot file in it, with slashes, in that order.
// / Returns TRUE where that is a plain file with something in it.
// / For BIOS that is isolinux/isolinux.bin. For UEFI it is boot/grub/efi.img, the image of a FAT file system that holds the loader. Neither is looked
// / for anywhere else.
// / Mkisofs makes an image of an empty file as well, & says nothing, so one is not taken for a boot file. What the file holds is not read.
function archiveBringsBootFile($safedir2, $bootFile) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $BootFileIsBrought = FALSE;
  $bootPath = '';
  $bootStatus = array();
  $bootPath = (string)$safedir2.$DirSep.str_replace('/', $DirSep, (string)$bootFile);
  clearstatcache(TRUE, $bootPath);
  $bootStatus = @lstat($bootPath);
  $BootFileIsBrought = (is_array($bootStatus) && ((int)$bootStatus['mode'] & 0170000) === 0100000 && (int)$bootStatus['size'] > 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $bootPath, $bootStatus, $safedir2, $bootFile);
  return $BootFileIsBrought; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to cryptographically validate the integrity of the bundled boot assets.
// / Accepts the requested bootable extension & the staging folder the image is built from.
// / Returns TRUE when every asset of ours this image is given is present & matches its pinned hash.
// / A boot file the archive brings is not ours to pin, so the image that is given it needs none of ours in its place.
// / Returns FALSE when a bundled asset is missing or corrupt, or the extension is not one this validates.
// / A hybrid image carries an isolinux record & an EFI record, so both assets must pass. The first is always ours, & the second is where the
// / archive brings no UEFI loader. Until v5.1.7 an archive that brought one had neither asset of ours checked, & was given both.
// / A UEFI image is given nothing of ours, from v5.1.7. The loader in each of our four is an empty file, so an image made of one starts nothing,
// / as none has since v3.7.3. Purple_Team NCR-0062. An archive that brings no loader is refused here too, though the caller has done so before.
// / ldlinux.c32 is not pinned, because it is optional & the builder handles its absence.
// / A hash of all zeroes means the asset is not pinned yet, & the image is refused.
// / An unpinned bootloader is worse than none.
function verifyIsoBootloaders($extension, $safedir2) {
  // / Set variables.
  global $DirSep, $BootloadersDir, $EnableMemoryProtection;
  $BootloadersOK = FALSE;
  $bundledPath = $computedHash = $requiredAsset = '';
  $assetMap = $requiredAssets = array();
  // / Every bundled asset & the hash it must carry.
  // / isolinux.bin lives in its own subdirectory alongside the extra folder it ships with.
  // / No image is made of the four that begin with uefi, from v5.1.7. Each is shipped & pinned as it was, until it has a loader to hold.
  $assetMap = array(
    'isolinux'   => array('asset' => 'isolinux'.$DirSep.'isolinux.bin', 'hash' => 'f0f645e52bbe18bf7a4ac07be9afa985e21d8eb8c9c57938bdaf5b868a0e0e7f'),
    'blank_efi'  => array('asset' => 'blank_efi_2880.img',              'hash' => 'fd2b9e5cd6323786193088344e4d02754431c5fdcda6e396145e42686d1f10a2'),
    'uefi_ia32'  => array('asset' => 'uefi_ia32.img',                   'hash' => 'bc6e4399eab62623c7b200f2422618d3ff3ec32f613bffbcec4ebfb07a8540cc'),
    'uefi_x64'   => array('asset' => 'uefi_x64.img',                    'hash' => 'b74ab9b632ca5d33694befc2646eaba202c0a5a8b268784bad20f1e8e1952cd2'),
    'uefi_arm'   => array('asset' => 'uefi_arm.img',                    'hash' => 'f2b5fcfac8f1bff9f58228fc449c4d795ed8c213e02346620873acc8a21abd94'),
    'uefi_arm64' => array('asset' => 'uefi_arm64.img',                  'hash' => '925ebcf62a396f6c737269fe1c5f74d03e528a5ff7ecedb1be51699a5f71581c'));
  // / Which assets of ours each bootable format is given. An extension this function does not recognize is refused rather than assumed safe.
  // / The builder makes the same decisions from the same paths, so both functions agree on which set is in play.
  $BootloadersOK = TRUE;
  if ($extension === 'iso_mbr-boot') $requiredAssets = (archiveBringsBootFile($safedir2, 'isolinux/isolinux.bin') ? array() : array('isolinux'));
  else if ($extension === 'iso_gpt-boot') $requiredAssets = (archiveBringsBootFile($safedir2, 'boot/grub/efi.img') ? array('isolinux') : array('isolinux', 'blank_efi'));
  else if (in_array($extension, array('iso_gpt-boot-x86', 'iso_gpt-boot-x86-64', 'iso_gpt-boot-arm32', 'iso_gpt-boot-arm64'), TRUE)) $BootloadersOK = archiveBringsBootFile($safedir2, 'boot/grub/efi.img');
  else $BootloadersOK = FALSE;
  // / Validate every bundled asset this image is given. All of them must pass.
  foreach ($requiredAssets as $requiredAsset) {
    redeclare($bundledPath, $BootloadersDir.$DirSep.$assetMap[$requiredAsset]['asset']);
    if (!file_exists($bundledPath)) {
      $BootloadersOK = FALSE;
      continue; }
    redeclare($computedHash, hash_file('sha256', $bundledPath));
    // / An empty or unpinned hash fails. An asset nobody has pinned is not validated.
    if (empty($assetMap[$requiredAsset]['hash']) or $computedHash !== $assetMap[$requiredAsset]['hash']) $BootloadersOK = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $extension, $safedir2, $bundledPath, $computedHash, $requiredAsset, $assetMap, $requiredAssets);
  return $BootloadersOK; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to generate a bootable ISO image configuration command.
// / Accepts the bootable extension, the output path, the staging folder & the two binaries it may need.
// / Returns the mkisofs command, the normalized extension, the corrected output path & an isohybrid command.
// / The isohybrid command is empty for every image that does not need one.
// / Returns FALSE as the first value when no usable boot configuration could be assembled.
// / The two commands must not be joined with &&, because bwrap execs one command without a shell.
// / The outer shell would run isohybrid outside the namespace, so the caller sandboxes each command alone.
// / The boot files an image needs of ours are injected into the staging folder. Each is written whole by the kernel's writeFileWithoutFollowing(),
// / from v5.1.7, before it takes its name. An iso_mbr-boot image keeps the isolinux.bin an archive brings, & a hybrid is always given ours.
// / A UEFI loader an archive brings starts a UEFI image, which has no other, & is the UEFI half of a hybrid, from v5.1.7. A hybrid of an archive
// / that brings none has a blank image there, so it starts a computer by BIOS alone.
// / An application that ships no boot files of its own makes every image that needs none of them, from v5.1.8, & verifyIsoBootloaders() refuses the
// / rest. Purple_Team NCR-0070.
// / Both commands write .image.iso beside the staging folder, from v5.1.7, & the caller gives the finished image the returned path. Mkisofs writes
// / where the image begins into isolinux.bin as it makes one, so the staging folder & the image are in one folder it may write in, which the caller has
// / makeToolFolder() make for it, from HRConvert2 v4.5.1. Until v5.1.7
// / the staging folder was read only to it, so it failed part way, & an image that boots nothing was handed over. Purple_Team NCR-0062.
// / The intent suffix is stripped from the returned path, so everything downstream sees an ordinary iso.
// / That is a different name from the one verifyFile() found free, so where it is taken in the session the core places the image under the next free one.
function generateBootableIsoCommand($extension, $newPathname, $safedir2, $mkisofsBinary, $isoHybridBinary) {
  // / Set variables.
  global $DirSep, $BootloadersDir, $EnableMemoryProtection;
  $bootData = $isoCanBeBuilt = $isoNameWasFound = FALSE;
  $CleanNewPathname = $HybridCommand = $baseFlags = $bootFlags = $command = $userBin = $targetIsoLinuxDir = '';
  $bundledBin = $bundledC32 = $bundledImg = $targetEfiName = $targetEfiPath = $imagePath = '';
  $normalizedPathname = $freeIsoPathname = $freeIsoName = '';
  $loaderIsBrought = $ownFilesAreThere = FALSE;
  // / Basic validation checks to ensure filesystems and binaries exist.
  $isoCanBeBuilt = ($mkisofsBinary !== FALSE && file_exists($mkisofsBinary) && is_dir($safedir2));
  // / Whether the application ships boot files of its own, which is asked of only where an image is given one.
  $ownFilesAreThere = (!empty($BootloadersDir) && is_dir($BootloadersDir));
  if ($isoCanBeBuilt) {
    // / Normalize the target filename right away to end in a standard .iso extension.
    $normalizedPathname = str_replace($extension, 'iso', $newPathname);
    clearstatcache(TRUE, $normalizedPathname);
    if (file_exists($normalizedPathname) or is_link($normalizedPathname)) {
      list ($isoNameWasFound, $freeIsoPathname, $freeIsoName) = findFreeOutputName(dirname($normalizedPathname).$DirSep, pathinfo($normalizedPathname, PATHINFO_FILENAME), 'iso');
      if (!$isoNameWasFound) {
        $isoCanBeBuilt = FALSE;
        errorEntry('No free name was found for the bootable image '.basename($normalizedPathname).', so it was not written!', 13108, FALSE); } }
    // / The normalized name & a free one are held under names of their own, so the path handed back is set once.
    // / With no free name it is the one asked for, which holds nothing, so the image already there is never taken for this one.
    if ($isoNameWasFound) $CleanNewPathname = $freeIsoPathname;
    else if ($isoCanBeBuilt) $CleanNewPathname = $normalizedPathname;
    else $CleanNewPathname = $newPathname; }
  if ($isoCanBeBuilt) {
    $imagePath = dirname($safedir2).$DirSep.'.image.iso';
    $loaderIsBrought = archiveBringsBootFile($safedir2, 'boot/grub/efi.img');
    // / Base compatibility flags for modern cross platform systems.
    $baseFlags = '-R -J -joliet-long';
    // / Handle the Legacy MBR Bootstrap implementation.
    if ($extension === 'iso_mbr-boot') {
      $userBin = 'isolinux'.$DirSep.'isolinux.bin';
      if (archiveBringsBootFile($safedir2, 'isolinux/isolinux.bin')) {
        // / An archive may hold its boot file as read only, as one made of a disc does.
        @chmod($safedir2.$DirSep.$userBin, 0644);
        $bootFlags = '-b '.escapeshellarg('isolinux/isolinux.bin').' -c '.escapeshellarg('isolinux/boot.cat').' -no-emul-boot -boot-load-size 4 -boot-info-table'; }
      else {
        $targetIsoLinuxDir = $safedir2.$DirSep.'isolinux';
        if (!is_dir($targetIsoLinuxDir)) @mkdir($targetIsoLinuxDir, 0755, TRUE);
        $bundledBin = $BootloadersDir.$DirSep.'isolinux'.$DirSep.'isolinux.bin';
        $bundledC32 = $BootloadersDir.$DirSep.'isolinux'.$DirSep.'extra'.$DirSep.'ldlinux.c32';
        if ($ownFilesAreThere && file_exists($bundledBin)) {
          writeFileWithoutFollowing($targetIsoLinuxDir.$DirSep.'isolinux.bin', (string)@file_get_contents($bundledBin), 0666 & ~umask());
          if (file_exists($bundledC32)) writeFileWithoutFollowing($targetIsoLinuxDir.$DirSep.'ldlinux.c32', (string)@file_get_contents($bundledC32), 0666 & ~umask());
          $bootFlags = '-b '.escapeshellarg('isolinux/isolinux.bin').' -c '.escapeshellarg('isolinux/boot.cat').' -no-emul-boot -boot-load-size 4 -boot-info-table'; } } }
    // / Handle the Universal Multi-Boot Hybrid ISO implementation.
    // / The bundled assets live in the isolinux subdirectory, as the MBR branch expects them.
    else if ($extension === 'iso_gpt-boot') {
      $targetIsoLinuxDir = $safedir2.$DirSep.'isolinux';
      if (!is_dir($targetIsoLinuxDir)) @mkdir($targetIsoLinuxDir, 0755, TRUE);
      $bundledBin = $BootloadersDir.$DirSep.'isolinux'.$DirSep.'isolinux.bin';
      $bundledC32 = $BootloadersDir.$DirSep.'isolinux'.$DirSep.'extra'.$DirSep.'ldlinux.c32';
      $bundledImg = $BootloadersDir.$DirSep.'blank_efi_2880.img';
      $targetEfiName = ($loaderIsBrought ? 'boot/grub/efi.img' : 'efi.img');
      $targetEfiPath = $safedir2.$DirSep.'efi.img';
      if ($ownFilesAreThere && file_exists($bundledBin) && ($loaderIsBrought or file_exists($bundledImg))) {
        writeFileWithoutFollowing($targetIsoLinuxDir.$DirSep.'isolinux.bin', (string)@file_get_contents($bundledBin), 0666 & ~umask());
        if (file_exists($bundledC32)) writeFileWithoutFollowing($targetIsoLinuxDir.$DirSep.'ldlinux.c32', (string)@file_get_contents($bundledC32), 0666 & ~umask());
        if (!$loaderIsBrought) writeFileWithoutFollowing($targetEfiPath, (string)@file_get_contents($bundledImg), 0666 & ~umask());
        // / Map BOTH el torito records simultaneously so the image presents a valid hybrid topology.
        $bootFlags = '-b '.escapeshellarg('isolinux/isolinux.bin').' -c '.escapeshellarg('isolinux/boot.cat').' -no-emul-boot -boot-load-size 4 -boot-info-table -eltorito-alt-boot -e '.escapeshellarg($targetEfiName).' -no-emul-boot'; } }
    // / Handle the Explicit Target Architecture UEFI Bootstrap implementations.
    // / Each is started by the loader the archive brings, & by nothing else.
    else if ($loaderIsBrought) $bootFlags = '-eltorito-alt-boot -e '.escapeshellarg('boot/grub/efi.img').' -no-emul-boot';
    // / Build the resulting instruction string only when valid parameters were injected.
    if ($bootFlags !== '') {
      $command = escapeshellarg($mkisofsBinary).' '.$baseFlags.' '.$bootFlags.' -o '.escapeshellarg($imagePath).' '.escapeshellarg($safedir2);
      $bootData = $command;
      // / Only the generic hybrid image is post processed.
      // / It carries both an isolinux record & an EFI record, & isohybrid writes the MBR that points at the first.
      // / An architecture specific UEFI image has no isolinux record, so it never passes through isohybrid.
      // / This is tested before the extension is normalized below, which leaves every extension as iso.
      if ($extension === 'iso_gpt-boot' && $isoHybridBinary !== FALSE) $HybridCommand = escapeshellarg($isoHybridBinary).' --uefi '.escapeshellarg($imagePath); } }
  // / Reset the extension to iso without the bootable architecture flag so the rest of the
  // / core will use the correct filename.
  $extension = 'iso';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $newPathname, $safedir2, $mkisofsBinary, $isoHybridBinary, $baseFlags, $bootFlags, $command, $userBin, $targetIsoLinuxDir, $bundledBin, $bundledC32, $loaderIsBrought, $ownFilesAreThere, $bundledImg, $targetEfiName, $targetEfiPath, $imagePath, $isoCanBeBuilt, $isoNameWasFound, $normalizedPathname, $freeIsoPathname, $freeIsoName);
  return array($bootData, $extension, $CleanNewPathname, $HybridCommand); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove every link in an extracted archive that does not resolve inside it.
// / Accepts the folder to walk & the approved root a link must resolve inside.
// / Returns whether the walk finished & how many links it removed.
// / A link to a file inside the folder is kept, & every other link is removed.
// / An archiver follows a link reaching outside, so /etc/passwd would be copied into the output.
// / A link resolving nowhere survives cleanup & leaves a directory that cannot be removed.
// / Every archiver here follows a link to a directory, which can cycle or repeat files until Zip gives up.
// / The walk tests for a link before descending, so it never follows one.
// / realpath resolves a whole chain, & a chain it cannot resolve returns FALSE & is removed.
function pruneEscapingLinks($stagingPath, $approvedRoot) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $WalkCompleted = TRUE;
  $LinksRemoved = 0;
  $defaultApps = array('.', '..');
  $directoryListing = $directoryContents = array();
  $directoryEntry = $childPath = '';
  $resolvedTarget = $resolvedRoot = FALSE;
  $childIsContained = FALSE;
  $childWalkCompleted = TRUE;
  $childLinksRemoved = 0;
  $resolvedRoot = realpath($approvedRoot);
  // / A root that will not resolve is not a root this walk may act under.
  // / A folder that cannot be read is a walk that did not finish. scandir() returns FALSE for one, & handing FALSE to array_diff() is a fatal error in PHP 8.
  if ($resolvedRoot !== FALSE && is_dir($stagingPath)) $directoryListing = @scandir($stagingPath);
  if ($resolvedRoot === FALSE or !is_dir($stagingPath) or !is_array($directoryListing)) $WalkCompleted = FALSE;
  else {
    $directoryContents = array_diff($directoryListing, $defaultApps);
    foreach ($directoryContents as $directoryEntry) {
      $childPath = $stagingPath.$DirSep.$directoryEntry;
      // / A link is judged by where it resolves & is never followed by this walk.
      if (is_link($childPath)) {
        $resolvedTarget = realpath($childPath);
        $childIsContained = ($resolvedTarget !== FALSE && ($resolvedTarget === $resolvedRoot or strpos($resolvedTarget, $resolvedRoot.$DirSep) === 0) && is_file($resolvedTarget));
        if (!$childIsContained) {
          logEntry('Removing archive member link '.$directoryEntry.' because it does not resolve to a file inside the extracted folder.');
          if (@unlink($childPath)) $LinksRemoved = $LinksRemoved + 1;
          else $WalkCompleted = FALSE; } }
      // / A real directory is descended into. A link to a directory was handled above.
      else if (is_dir($childPath)) {
        list ($childWalkCompleted, $childLinksRemoved) = pruneEscapingLinks($childPath, $approvedRoot);
        if (!$childWalkCompleted) $WalkCompleted = FALSE;
        $LinksRemoved = $LinksRemoved + $childLinksRemoved; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stagingPath, $approvedRoot, $defaultApps, $directoryListing, $directoryContents, $directoryEntry, $childPath, $resolvedTarget, $resolvedRoot, $childIsContained, $childWalkCompleted, $childLinksRemoved);
  return array($WalkCompleted, $LinksRemoved); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to convert archive & disk image formats.
// / The source is extracted into a staging folder & the staging folder is re-archived.
// / 7-Zip is the only extractor, so every input format depends on it.
// / The extraction is extractArchiveContained(), in the archiveExtraction.php shared module, which the Extractor pipeline uses too, from v4.1.7.
// / It lists the archive first, holds it to --Maximum Extracted Size-- & --Maximum Extracted Files-- as it is written, & gives up the files a .tar.gz holds rather than the tar.
// / The staging folder is the archive's own name, inside a folder makeSessionWorkFolder() makes beside the session's & removeWorkFolder() takes away,
// / from v5.1.7. 7-Zip extracts into a folder makeToolFolder() makes inside that one, from HRConvert2 v4.5.1, which is given the archive's name once 7-Zip
// / has ended, so no archiver writes in the folder that holds it.
// / Each output format gates on its own creator alone, so a missing mkisofs does not stop a zip conversion.
// / An extraction that produces nothing is refused, because an empty folder would re-archive & pass.
// / A bootable ISO carries its architecture in the extension, such as iso_gpt-boot-x86-64.
// / generateBootableIsoCommand() normalizes it to iso & corrects the output path.
// / A generic hybrid image takes two sandboxed steps.
// / Mkisofs writes the image & isohybrid then rewrites its MBR in place.
// / A bootable image is made beside the staging folder, from v5.1.7, as generateBootableIsoCommand() says. The two are in a folder of mkisofs' own, & only the
// / image is in the one isohybrid is handed, from HRConvert2 v4.5.1. The Pipeline Core places the image, as it places every output.
// / Mkisofs & isohybrid each say they failed in their exit status alone, & leave what they had written, so what a run that failed left is not kept,
// / from v5.1.7.
function convertArchives($pathname, $newPathname, $extension) {
  // / Set variables.
  global $Verbose, $DirSep, $Lol, $Lolol, $SleepTimer, $PermissionLevels, $AllowBootableIsoImage, $BootableIsoArray, $EnableMemoryProtection;
  // / The six value pipeline contract. $UserFilename is this converter's fifth value,
  // / because an archive extraction renames what the user is given.
  $WorkerPID = 0;
  $ConversionSuccess = $ConversionErrors = $commandMayRun = FALSE;
  $archiveToolsAreValid = $bootloadersAreValid = FALSE;
  $limitsAreConfigured = $extractionSucceeded = $folderWasMade = $contentsWereMade = $imageFolderWasMade = FALSE;
  $sevenZipBinary = $rarBinary = $tarBinary = $mkisofsBinary = $isoHybridBinary = FALSE;
  $returnData = $archiveCommand = $hybridCommand = $extractionRefusal = $UserFilename = '';
  $stagingRoot = $contentsFolder = $safedir2 = $unwrapFolder = $imageFolder = $archivePath = '';
  $stopper = $exitStatus = $byteLimit = $entryLimit = $extractedBytes = $extractedEntries = 0;
  $linkWalkCompleted = TRUE;
  $linksRemoved = 0;
  $sleepTime = $SleepTimer;
  $oldExtension = getExtension($pathname);
  // / The number a failure to archive is raised with is the format's, & is set where the format is chosen below.
  $archiveError = 0;
  $filename = (string)pathinfo($pathname, PATHINFO_FILENAME);
  if ($filename === '') $filename = 'archive';
  $array7zo = array('7z', 'cbz', 'cbr', 'wim');
  $arrayzipo = array('zip');
  $array7zo2 = array('vhd', 'vdi', 'iso');
  // / Each tar this pipeline writes, & the flags that write it. A tar is written uncompressed, & each other one compressed as its extension names.
  $arraytaro = array('tar' => '-cf', 'gz' => '-czf', 'tgz' => '-czf', 'bz2' => '-cjf', 'xz' => '-cJf');
  $arrayraro = array('rar');
  $array7zo3 = array();
  // / Only populate the list of supported bootable iso formats if config.php enables it.
  if ($AllowBootableIsoImage) $array7zo3 = $BootableIsoArray;
  // / Verify every archive utility before anything is read or written.
  // / Each tool by its manifest name. RAR is fetched & is not part of validity, because it is optional & an installation without it still archives.
  // / Zip is not fetched, because 7-Zip writes this pipeline's zip archives.
  $sevenZipBinary = verifiedToolPath('7-Zip');
  $rarBinary = verifiedToolPath('RAR');
  $tarBinary = verifiedToolPath('Tar');
  $mkisofsBinary = verifiedToolPath('Genisoimage');
  $archiveToolsAreValid = ($sevenZipBinary !== FALSE && $tarBinary !== FALSE && $mkisofsBinary !== FALSE);
  if ($sevenZipBinary === FALSE) {
    $ConversionErrors = TRUE;
    errorEntry('The installed 7-Zip version is missing, unidentifiable, or too old!', 13008, FALSE); }
  else {
    // / Create a folder for 7-Zip to extract into, beside the one a compressed tar is unwrapped in.
    // / No sanitized name begins with a dot, so neither .unwrap nor .image.iso is ever the archive's own name.
    // / A folder that could not be made is reported by the extraction, which refuses anything but an empty folder of its own.
    list ($folderWasMade, $stagingRoot) = makeSessionWorkFolder('archive');
    if ($folderWasMade) {
      $safedir2 = $stagingRoot.$DirSep.$filename;
      $unwrapFolder = $stagingRoot.$DirSep.'.unwrap';
      list ($contentsWereMade, $contentsFolder) = makeToolFolder($stagingRoot, 'contents'); }
    if (!$contentsWereMade) $ConversionErrors = TRUE;
    // / Extract the source archive into the staging folder, within the limits config.php sets.
    // / The extraction mounts the folder made for it writable & nothing else, & the folder holding the archive read only,
    // / so everything 7-Zip can write is inside the folder pruneEscapingLinks() walks next.
    // / Why an archive was refused is logged where it was decided, & the conversion then fails with error 13000 below.
    list ($limitsAreConfigured, $byteLimit, $entryLimit) = extractionLimits();
    if ($Verbose) logEntry('Extracting file '.$pathname.' to '.$safedir2.'.');
    list ($extractionSucceeded, $extractionRefusal, $extractedBytes, $extractedEntries) = extractArchiveContained($pathname, $contentsFolder, $unwrapFolder, $byteLimit, $entryLimit);
    // / What was extracted is given the archive's own name, which every archive made of it holds, & the permissions any folder here is made with.
    if ($extractionSucceeded) $extractionSucceeded = (@chmod($contentsFolder, $PermissionLevels & ~umask()) && @rename($contentsFolder, $safedir2));
    if ($Verbose && $extractionSucceeded) logEntry('Extracted '.$extractedEntries.' file(s) & folder(s) holding '.describeByteCount($extractedBytes).' from '.basename($pathname).'.');
    // / Links are pruned before anything else reads the staging folder, because every later
    // / step follows them. The archiver copies the bytes of whatever a link points at, & the
    // / cleanup that follows this conversion cannot remove a link that resolves nowhere.
    // / This runs before the empty test below on purpose. An archive whose only member was an
    // / unsafe link leaves an empty folder & is then refused as an extraction that produced nothing.
    if ($extractionSucceeded) {
      list ($linkWalkCompleted, $linksRemoved) = pruneEscapingLinks($safedir2, $safedir2);
      if ($linksRemoved > 0) warningEntry('Removed '.$linksRemoved.' link(s) from the extracted archive because they did not resolve to a file inside it.'); }
    // / An archive the extraction refused is not re-archived.
    if (!$extractionSucceeded) $ConversionErrors = TRUE;
    // / A walk that could not finish leaves links this conversion cannot account for, so the
    // / archive is refused rather than packaged while it may still reach outside the folder.
    else if (!$linkWalkCompleted) {
      $ConversionErrors = TRUE;
      errorEntry('The extracted archive could not be checked for unsafe links, so it was not re-archived!', 13014, FALSE); }
    // / An extraction that produced nothing must not be re-archived.
    else if (is_dir_empty($safedir2)) {
      $ConversionErrors = TRUE;
      errorEntry('The extractor produced no files from the source archive!', 13007, FALSE); }
    else {
      if ($Verbose) logEntry('Archiving file '.$safedir2.' to '.$newPathname.'.');
      // / Select the archiver for the requested output format & confirm it is usable.
      if (in_array($extension, $array7zo)) {
        $archiveCommand = escapeshellarg($sevenZipBinary).' a -t'.escapeshellarg($extension).' '.escapeshellarg($newPathname).' '.escapeshellarg($safedir2);
        $archiveError = 13001; }
      // / A bootable disk image. The requested extension names the target architecture.
      else if (in_array($extension, $array7zo3)) {
        $archiveError = 13100;
        // / isohybrid is only needed by the generic hybrid image, so its absence is fatal
        // / to that one format & irrelevant to every other bootable one.
        $isoHybridBinary = verifiedToolPath('Syslinux Utils');
        if ($mkisofsBinary === FALSE) errorEntry('Mkisofs is missing, unidentifiable, or too old!', 13009, FALSE);
        else if ($extension === 'iso_gpt-boot' && $isoHybridBinary === FALSE) errorEntry('A hybrid bootable image requires the isohybrid utility from syslinux-utils, which is missing or too old!', 13107, FALSE);
        // / A UEFI image is refused where the archive brings no loader for it, from v5.1.7, because this application has none to give. Until then
        // / it was given one that is an empty file, & an image that starts nothing was handed over. Purple_Team NCR-0062.
        else if (strpos($extension, 'iso_gpt-boot-') === 0 && !archiveBringsBootFile($safedir2, 'boot/grub/efi.img')) errorEntry('The archive '.basename($pathname).' brings no boot/grub/efi.img for an '.$extension.' image to start from, so none was made!', 13110, FALSE);
        else {
          // / Confirm the bundled boot assets are intact before any of them are copied.
          $bootloadersAreValid = verifyIsoBootloaders($extension, $safedir2);
          if (!$bootloadersAreValid) errorEntry('Cryptographic validation failed for internal boot assets! Files are missing or corrupted.', 13105, FALSE);
          else {
            // / What was extracted is moved into the folder mkisofs is handed, because it writes into it as it makes the image beside it.
            list ($imageFolderWasMade, $imageFolder) = makeToolFolder($stagingRoot, 'image');
            if ($imageFolderWasMade && @rename($safedir2, $imageFolder.$DirSep.$filename)) redeclare($safedir2, $imageFolder.$DirSep.$filename);
            // / The requested extension is normalized back to iso here & the output path is
            // / corrected to match, so everything downstream sees an ordinary iso.
            list ($archiveCommand, $extension, $newPathname, $hybridCommand) = generateBootableIsoCommand($extension, $newPathname, $safedir2, $mkisofsBinary, $isoHybridBinary);
            if ($archiveCommand === FALSE) {
              $archiveCommand = '';
              errorEntry('Could not generate required bootloader assets!', 13106, FALSE); } } } }
      else if (in_array($extension, $array7zo2)) {
        if ($mkisofsBinary === FALSE) errorEntry('Mkisofs is missing, unidentifiable, or too old!', 13009, FALSE);
        else $archiveCommand = escapeshellarg($mkisofsBinary).' -o '.escapeshellarg($newPathname).' '.escapeshellarg($safedir2);
        $archiveError = 13002; }
      // / 7-Zip writes a zip as it writes a 7z, so the folders an archive held are kept, & two files of one name in different folders are both kept.
      else if (in_array($extension, $arrayzipo)) {
        $archiveCommand = escapeshellarg($sevenZipBinary).' a -tzip '.escapeshellarg($newPathname).' '.escapeshellarg($safedir2);
        $archiveError = 13003; }
      else if (isset($arraytaro[$extension])) {
        if ($tarBinary === FALSE) errorEntry('Tar is missing, unidentifiable, or too old!', 13011, FALSE);
        else $archiveCommand = escapeshellarg($tarBinary).' '.$arraytaro[$extension].' '.escapeshellarg($newPathname).' -C '.escapeshellarg($safedir2).' .';
        $archiveError = 13004; }
      else if (in_array($extension, $arrayraro)) {
        // / 7-Zip cannot create rar archives. RAR compression is proprietary & 7-Zip reads
        // / the format without being able to write it, so there is NO fallback here.
        if ($rarBinary === FALSE) errorEntry('Rar output requires the rar utility, which is missing or too old!', 13013, FALSE);
        else $archiveCommand = escapeshellarg($rarBinary).' a -ep1 -r '.escapeshellarg($newPathname).' '.escapeshellarg($safedir2);
        $archiveError = 13005; }
      // / Perform the archive operation. The loop exits as soon as the output exists. Without that test it always ran the
      // / full count & always reported a timeout, even on a conversion that succeeded.
      if ($archiveCommand !== '') {
        // / An archive is written under its own name, & a bootable image beside the staging folder.
        $archivePath = ($archiveError === 13100 ? $imageFolder.$DirSep.'.image.iso' : $newPathname);
        list ($commandMayRun, $archiveCommand) = sandboxCommand($archiveCommand, $safedir2, $archivePath, FALSE, 'archive');
        if (!$commandMayRun) {
          $ConversionErrors = TRUE;
          errorEntry('Bubblewrap is missing or non functional, so this archive operation cannot be isolated! '.answerSandboxRefusal(13006), 13006, FALSE); }
        else {
          // / Attempt the operation, & stop at the first attempt that leaves an archive. From v5.1.7 a converter that ran to its end
          // / & left none is not asked again, because it would leave none again, & one a signal stopped is, as pipelineRetryIsDue() decides.
          // / Mkisofs finds what it makes a bootable image of in its new folder again.
          while (pipelineRetryIsDue($archivePath, $stopper, $exitStatus, ($archiveError === 13100 ? array($filename) : array()))) {
            // / If the last attempt failed, wait a moment before trying again.
            if ($stopper !== 0) sleep($sleepTime++);
            list ($returnData, $exitStatus) = runPipelineCommand($archiveCommand);
            // / Log the output of the archive operation to the logfile, if it is not blank.
            if ($Verbose && trim($returnData) !== '') logEntry('The archiver returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData)))));
            // / Count the number of attempts to avoid infinite loops.
            $stopper++; }
          // / What mkisofs left where it failed is part of an image & never one.
          if (in_array($archiveError, array(13002, 13100), TRUE) && $exitStatus !== 0) @unlink($archivePath);
          clearstatcache(TRUE, $archivePath);
          // / Post process a hybrid image so it also boots from a USB stick presenting an MBR.
          // / This is a SEPARATE sandboxed invocation rather than a compound statement joined
          // / to the mkisofs command with &&. Bwrap execs one command & does not run a shell,
          // / so an && would be parsed by the outer shell & isohybrid would run OUTSIDE the
          // / namespace against a path that only exists inside it.
          // / isohybrid modifies the image IN PLACE, so the input & the output are the same
          // / file & sandboxCommand() mounts their shared directory once at /work.
          // / It is a run of its own, so it is handed a new folder with the image in it & nothing else, from HRConvert2 v4.5.1. An image it could not be
          // / handed is not the hybrid that was asked for.
          if ($hybridCommand !== '' && file_exists($archivePath) && !renewToolFolder($imageFolder, array(basename($archivePath)))) @unlink($archivePath);
          clearstatcache(TRUE, $archivePath);
          if ($hybridCommand !== '' && file_exists($archivePath)) {
            if ($Verbose) logEntry('Post processing the hybrid image with isohybrid.');
            list ($commandMayRun, $hybridCommand) = sandboxCommand($hybridCommand, $archivePath, $archivePath, FALSE, 'archive');
            if (!$commandMayRun) {
              $ConversionErrors = TRUE;
              errorEntry('Bubblewrap is missing or non functional, so this archive operation cannot be isolated! '.answerSandboxRefusal(13006), 13006, FALSE); }
            else {
              // / isohybrid runs through runPipelineCommand(), from v5.1.7, because an image it was changing when the time limit stopped it or a
              // / signal ended it is neither the image mkisofs wrote nor the one asked for, so discardInterruptedOutput() removes it.
              list ($returnData, $exitStatus) = runPipelineCommand($hybridCommand);
              discardInterruptedOutput($archivePath, $exitStatus);
              // / An image it failed on is not the hybrid that was asked for.
              if ($exitStatus !== 0) @unlink($archivePath);
              // / Log the output of the operation to the logfile, if it is not blank.
              if ($Verbose && trim($returnData) !== '') logEntry('Isohybrid returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData))))); } }
          clearstatcache(TRUE, $archivePath);
          // / Every attempt was made & none left an archive.
          // / What the archiver printed is logged above, with --Enhanced Logging Verbosity-- on.
          if (!file_exists($archivePath)) {
            $ConversionErrors = TRUE;
            errorEntry('The archiver produced no archive after '.$stopper.' attempt(s)!', $archiveError, FALSE); }
          // / A finished bootable image is moved to where the core looks for it, under the name it is to have. A link is not one.
          else if ($archiveError === 13100 && (is_link($archivePath) or !@rename($archivePath, $newPathname))) {
            $ConversionErrors = TRUE;
            errorEntry('Could not move the bootable image '.basename($newPathname).' out of the folder it was made in!', 13109, FALSE); } } } } }
  // / The output file is the only verdict on whether the conversion produced anything.
  // / An archiver that ran & left nothing has said so above, under its format's own number.
  // / This names only a failure nothing has named yet.
  if (!file_exists($newPathname)) {
    $ConversionErrors = TRUE;
    if ($stopper === 0) errorEntry('The archiver failed to produce an archive!', 13000, FALSE); }
  else $ConversionSuccess = TRUE;
  // / An ordinary archive keeps whatever filename the caller already worked out.
  // / Only a bootable image is given another, because only a bootable image renames the output.
  $UserFilename = basename($newPathname);
  // / Code to clean up temporary files & directories. A folder that was never made has nothing to remove.
  if ($folderWasMade) removeWorkFolder($stagingRoot);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $linkWalkCompleted, $linksRemoved, $filename, $stagingRoot, $contentsFolder, $safedir2, $unwrapFolder, $imageFolder, $archivePath, $oldExtension, $returnData, $pathname, $array7zo, $arrayzipo, $array7zo2, $array7zo3, $arraytaro, $arrayraro, $sleepTime, $stopper, $exitStatus, $archiveCommand, $hybridCommand, $archiveError, $commandMayRun, $archiveToolsAreValid, $bootloadersAreValid, $limitsAreConfigured, $extractionSucceeded, $extractionRefusal, $folderWasMade, $contentsWereMade, $imageFolderWasMade, $byteLimit, $entryLimit, $extractedBytes, $extractedEntries, $sevenZipBinary, $rarBinary, $tarBinary, $mkisofsBinary, $isoHybridBinary);
  return array($ConversionSuccess, $ConversionErrors, $newPathname, $extension, $UserFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------

?>
