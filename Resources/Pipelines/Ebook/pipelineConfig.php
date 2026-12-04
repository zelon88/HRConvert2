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
// / v4.4.1.
// / This file declares what the Ebook conversion pipeline is & what it can do.
// / It is read by pipelineCore.php on every request & it must stay cheap.
// / It assigns variables & does nothing else, with no functions, no logic & no output.
// / Error block 30000 through 30002 belongs to this pipeline.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for what each declaration means.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline configuration cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The version of this pipeline folder. Read without executing this file, then matched
// / exactly against the pin in getAcceptedPipelines(). This version covers the whole
// / folder, so pipeline.php beside it ships & moves with this file.
$PipelineVersion = 'v4.4.1';

// / What this pipeline is dispatched as. A conversion pipeline takes one file & returns
// / the six value contract. An operation pipeline takes a selection & returns its own
// / shape. An undeclared kind is a conversion pipeline.
$PipelineKind = 'conversion';

// / The family this implementation serves. The interface groups controls by this name.
// / A second implementation of the same family declares this same string & is merged into
// / the same menu, then ranked against this one at dispatch.
$PipelineFamily = 'Ebook';

// / The English fallback label. A language pack may translate it. Nothing breaks if none does.
$PipelineDisplayName = 'E-Book';

// / Lower runs first when two implementations both claim a conversion.
// / Leave room between pipelines so an alternative can be slotted either side without
// / renumbering anything. Stream sits at 900 because its outputs are ordinary audio &
// / video formats & it must never claim a file an earlier family recognized.
$PipelinePriority = 400;

// / The function dispatch calls, whose name must be unique across every installed pipeline.
// / Two pipelines sharing a name would fatally redeclare the moment both load in one
// / request, which happens whenever an upload batch spans two families.
// / It is defined in pipeline.php beside this file.
$PipelineEntryPoint = 'convertEbooks';

// / The depends.php subsystem this pipeline needs. Dependency Core owns installation.
// / This string must match a Subsystem name in depends.php exactly.
// / Naming the subsystem rather than the package keeps one source of truth for the version.
// / Naming the subsystem here rather than restating the dependency keeps one source of truth.
$PipelineSubsystem = 'Ebooks';

// / Shared modules this pipeline needs, loaded before its converter is loaded.
// / This pipeline needs none.
$PipelineSharedModules = array();

// / The request fields this pipeline actually reads.
// / Dispatch passes every field regardless & PHP discards what the entry point did not
// / declare, so this is documentation & the basis of the pipeline's own sanity check.
// / It is NOT a dispatch mechanism & changing it does not change what gets passed.
$PipelineRequestFields = array('Extension');

// / What this pipeline can read & what it can write.
// / These lists are informational while $SupportedFormatDetectionType is hardcoded-only.
// / config.php is authoritative in that mode & $UserEbookInputArray with
// / $UserEbookOutputArray decide what is offered, so an omission here cannot delete a
// / conversion. They become authoritative in the detected modes.
// / They are treated as a CROSS PRODUCT. Every input is assumed convertible to every
// / output unless the pair appears in $PipelineExclude below.
// / Calibre reads pml & writes it only zipped, as pmlz, so pml is an input alone.
// / A recipe is not read, from v4.2.7, because it is a Python program calibre runs, & the core refuses one before it arrives.
// / azw4, fbz, prc, txt, rtf, odt, docx & pdf are read, from v4.2.8, as config.php has long offered.
$Capabilities = array(
  'Input' => array('epub', 'mobi', 'azw', 'azw3', 'azw4', 'fb2', 'fbz', 'lit', 'lrf', 'pdb', 'pml', 'prc', 'rb', 'snb', 'tcr', 'txt', 'txtz', 'rtf', 'odt', 'docx', 'pdf', 'htmlz', 'cbz', 'cbr', 'cbc', 'chm'),
  'Output' => array('epub', 'mobi', 'azw3', 'fb2', 'lit', 'lrf', 'pdb', 'pmlz', 'rb', 'snb', 'tcr', 'txtz', 'htmlz', 'txt', 'rtf', 'docx', 'pdf'));

// / Pairs removed from the cross product above, written as 'input>output'.
// / A conversion that produces the format it was handed is not a conversion. Calibre will
// / happily be asked to do it & will produce something, & that something is not what the
// / user asked for. Refusing the pair here means the menu never offers it.
// / txt, rtf, docx & pdf are excluded from v4.2.8. The Document family claims each first & refuses it, & until v4.2.8 the first family
// / that claimed a pair was the only one asked. The family that serves a pair is now asked before one that only claims it.
$PipelineExclude = array(
  'epub>epub', 'mobi>mobi', 'azw3>azw3', 'fb2>fb2', 'lit>lit', 'lrf>lrf',
  'pdb>pdb', 'pml>pml', 'rb>rb', 'snb>snb', 'tcr>tcr', 'txtz>txtz', 'htmlz>htmlz',
  'txt>txt', 'rtf>rtf', 'docx>docx', 'pdf>pdf');

// / What this pipeline shells out to, & what that needs, from v4.4.1. Names must match the manifest exactly.
// / Calibre is this application's own copy of the release Calibre publishes. Its Qt loads libEGL & libOpenGL, which the release does
// / not carry, & XZ Utils unpacks the release when it is fetched. Bubblewrap is named because Calibre runs in the sandbox.
$PipelineDependencies = array('Calibre', 'libEGL', 'libOpenGL', 'XZ Utils', 'Bubblewrap');

// / The tools this pipeline cannot run without, by their names in depends.php, from v4.2.1.
// / A pipeline is offered only where one tool of each entry is installed. An array in it names tools any one of which will do.
// / Calibre converts every ebook, so nothing is converted without it.
$PipelineRequiredDependencies = array('Calibre');
// / -----------------------------------------------------------------------------------
?>
