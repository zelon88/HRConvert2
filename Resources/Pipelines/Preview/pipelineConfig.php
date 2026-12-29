<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 12/18/2026 by Justin Grimes, www.github.com/zelon88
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
// / v5.1.8.
// / This file declares what the Preview operation pipeline is & what it can do, from v5.1.7.
// / It is read by pipelineCore.php on every request & it must stay cheap.
// / It assigns variables & does nothing else, with no functions, no logic & no output.
// / Error block 9200 through 9219 belongs to this pipeline.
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
$PipelineVersion = 'v5.1.8';

// / This is an operation pipeline, as the Metadata pipeline is.
// / It takes a selection of models & draws a picture of each one, with Blender, beside it in the session.
// / It returns the name of every picture it drew, which the conversion contract has no slot for, & a workflow hands them to the step after it.
// / It is dispatched by runOperationPipeline('Preview') from the point in convertCore.php where a request for a preview arrives, & convert()
// / can never reach it.
$PipelineKind = 'operation';

// / The family this implementation serves.
$PipelineFamily = 'Preview';

// / The English fallback label. A language pack may translate it. Nothing breaks if none does.
$PipelineDisplayName = 'Model Preview';

// / Lower runs first when two implementations both claim a conversion.
// / This is declared because every pipeline declares it & is not used for dispatch. An
// / operation pipeline is not ranked.
$PipelinePriority = 100;

// / The function dispatch calls, whose name must be unique across every installed pipeline.
// / It is defined in pipeline.php beside this file.
$PipelineEntryPoint = 'previewModels';

// / The depends.php subsystem this pipeline needs. Dependency Core owns installation.
// / This string must match a Subsystem name in depends.php exactly.
$PipelineSubsystem = '3D Scenes';

// / Shared modules this pipeline needs, loaded before its converter is loaded.
// / blender.php builds the command Blender runs, & holds the part of its program that reads a scene, which ModelBlender uses too.
// / workFolder.php gives an operation a folder of its own beside the session's, from v5.1.7.
$PipelineSharedModules = array('blender.php', 'workFolder.php');

// / The request fields this pipeline actually reads.
// / Filename names each picture, Extension is jpg or webp, & Method is the renderer, workbench or cycles.
$PipelineRequestFields = array('Filename', 'Extension', 'Method');

// / What this pipeline can read & what it can write.
// / It reads every format Blender reads here, as blenderFormats() lists them, & draws a picture in jpg or webp. It draws no blend, for
// / the reason blenderFormats() gives.
// / A format is offered only where the application's model input list names it too, as previewOperationFormats() says.
$Capabilities = array(
  'Input' => array('obj', 'ply', 'stl', 'fbx', 'gltf', 'glb', 'x3d', 'wrl', '3ds', 'dxf'),
  'Output' => array('jpg', 'webp'));

// / Pairs removed from the cross product above, written as 'input>output'.
// / Nothing is excluded, because a picture can be drawn of every model it reads.
$PipelineExclude = array();

// / The tools this pipeline asks for, by their names in depends.php.
// / Blender draws every picture, NumPy is imported by its FBX & glTF importers, Mesa draws Workbench's pictures, & Bubblewrap is named
// / because Blender never runs outside the sandbox.
$PipelineDependencies = array('Blender', 'NumPy', 'Mesa', 'Bubblewrap');

// / The tools this pipeline cannot run without, by their names in depends.php.
// / A pipeline is offered only where one tool of each entry is installed. Cycles draws where Mesa is missing, & a glb, a gltf or an fbx is
// / refused with its own error where NumPy is, so neither is one of them.
$PipelineRequiredDependencies = array('Blender');

// / The gate program that judges each input before Blender reads it, by its name in the Gates folder.
// / This pipeline asks the Gate Core itself, through judgeInputAtGate(), because an operation is not dispatched through convert().
// / x3d, wrl, dxf & fbx are judged by no program, so each is read by Blender's own reader as it arrives, inside the sandbox.
$PipelineGates = array(
  'obj' => 'obj.php', 'gltf' => 'gltf.php', 'glb' => 'gltf.php',
  'stl' => 'stl.php', 'ply' => 'ply.php', '3ds' => '3ds.php');
// / -----------------------------------------------------------------------------------
?>
