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
// / v4.4.9.
// / This file declares what the ModelBlender conversion pipeline is & what it can do, from v4.4.8.
// / It is read by pipelineCore.php on every request & it must stay cheap.
// / It assigns variables & does nothing else, with no functions, no logic & no output.
// / Error block 9100 through 9119 belongs to this pipeline.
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
$PipelineVersion = 'v4.4.9';

// / What this pipeline is dispatched as. A conversion pipeline takes one file & returns
// / the six value contract.
$PipelineKind = 'conversion';

// / The family this implementation serves, which the Model pipeline serves too. The interface draws one Model menu of both, & dispatch
// / tries this one first for each pair it declares, & the Model pipeline after it where the pair is the Model pipeline's as well.
$PipelineFamily = 'Model';

// / The English fallback label. A language pack may translate it. Nothing breaks if none does.
$PipelineDisplayName = '3D Model';

// / Lower runs first when two implementations both claim a conversion. The Model pipeline is 450, so Blender is asked first for every
// / pair it declares, & Assimp & trimesh after it, where they convert that pair too. $PipelinePairPriority below puts it after them on
// / the pairs that are theirs first, from v4.4.9.
$PipelinePriority = 440;

// / The function dispatch calls, whose name must be unique across every installed pipeline.
// / It is defined in pipeline.php beside this file.
$PipelineEntryPoint = 'convertModelsWithBlender';

// / The depends.php subsystem this pipeline needs. Dependency Core owns installation.
// / This string must match a Subsystem name in depends.php exactly.
// / Blender, the Python it runs its add-ons with, the NumPy its FBX & glTF add-ons import, & Mesa, which only the Preview pipeline draws
// / with, are all four in it.
$PipelineSubsystem = '3D Scenes';

// / Shared modules this pipeline needs, loaded before its converter is loaded.
// / workFolder.php makes the folder each conversion runs in, so Blender is shown a copy of the upload & an empty folder to write in.
// / blender.php builds the command Blender runs, & holds the part of its program that reads a scene, which the Preview pipeline uses too.
$PipelineSharedModules = array('workFolder.php', 'blender.php');

// / The request fields this pipeline actually reads.
// / A conversion is decided by the output extension alone.
$PipelineRequestFields = array('Extension');

// / What this pipeline can read & what it can write, which is every format Blender reads & writes here, as blenderFormats() lists them.
// / blend is written & never read, for the reason blenderFormats() gives.
// / These lists are informational while $SupportedFormatDetectionType is hardcoded-only. config.php is authoritative in that mode, so a
// / format this pipeline reads or writes is offered only where config.php's model lists name it as well.
$Capabilities = array(
  'Input' => array(
    'x3d', 'wrl', '3ds', 'dxf',
    'obj', 'ply', 'stl', 'fbx', 'gltf', 'glb'),
  'Output' => array(
    'blend', 'dxf',
    'obj', 'ply', 'stl', 'fbx', 'gltf', 'glb', 'x3d', '3ds'));

// / Pairs removed from the cross product above, written as 'input>output'.
// / This pipeline goes first on the pairs nothing else converts, which are those that read x3d, wrl, 3ds or dxf & those that write blend
// / or dxf, & on four the Model pipeline converts too, gltf & glb to fbx & fbx to gltf & glb, because Blender keeps a model's animation
// / across them. On 22 of the Model pipeline's own it goes second, as $PipelinePairPriority below says, from v4.4.9.
// / The 14 it would read an obj or a ply for are the Model pipeline's alone, so they are removed here, because Blender's approval does not
// / let it read those two second. Nor does it let it convert a gltf to a glb or a glb to a gltf second, because between those two Blender
// / decodes the pictures a glTF carries with its image readers, which it does today only where a person asks for a preview, so those two
// / are removed too, as Purple_Team #95 says.
// / A conversion that produces the format it was handed is not a conversion.
$PipelineExclude = array(
    'x3d>x3d', '3ds>3ds', 'dxf>dxf', 'obj>obj', 'ply>ply', 'stl>stl', 'fbx>fbx',
    'gltf>gltf', 'glb>glb',
    // / The pairs the Model pipeline converts alone.
    'obj>ply', 'obj>stl', 'obj>fbx', 'obj>gltf', 'obj>glb', 'obj>x3d', 'obj>3ds',
    'ply>obj', 'ply>stl', 'ply>fbx', 'ply>gltf', 'ply>glb', 'ply>x3d', 'ply>3ds',
    'gltf>glb', 'glb>gltf');

// / The place this pipeline takes in the order for a pair of its own, from v4.4.9. Lower runs first, as it does for $PipelinePriority.
// / These are the Model pipeline's, which is 450, so Assimp & trimesh go first, & Blender converts the file only where they fail on it.
// / Until v4.4.9 a pipeline had one place for every pair, so Blender had to give these up, & a user whose file the Model pipeline failed
// / on was given an error, even where Blender was installed & could have converted it.
// / An entry the Pipeline Core cannot read removes its pair from this pipeline, so a mistake here never puts Blender first on one.
$PipelinePairPriority = array(
    'stl>obj' => 460, 'stl>ply' => 460, 'stl>fbx' => 460, 'stl>gltf' => 460, 'stl>glb' => 460, 'stl>x3d' => 460, 'stl>3ds' => 460,
    'fbx>obj' => 460, 'fbx>ply' => 460, 'fbx>stl' => 460, 'fbx>x3d' => 460, 'fbx>3ds' => 460,
    'gltf>obj' => 460, 'gltf>ply' => 460, 'gltf>stl' => 460, 'gltf>x3d' => 460, 'gltf>3ds' => 460,
    'glb>obj' => 460, 'glb>ply' => 460, 'glb>stl' => 460, 'glb>x3d' => 460, 'glb>3ds' => 460);

// / The tools this pipeline asks for, by their names in depends.php.
// / Blender converts every pair, NumPy is imported by its FBX & glTF importers & exporters, & Bubblewrap is named because Blender never
// / runs outside the sandbox.
$PipelineDependencies = array('Blender', 'NumPy', 'Bubblewrap');

// / The tools this pipeline cannot run without, by their names in depends.php.
// / A pipeline is offered only where one tool of each entry is installed. A pair that reads or writes a glb, a gltf or an fbx is refused
// / with its own error where NumPy is missing, & no other is, so NumPy is not one of them.
$PipelineRequiredDependencies = array('Blender');

// / The gate program that judges each input before this pipeline is handed it, by its name in the Gates folder.
// / The Gate Core runs it at dispatch, & a pipeline is never handed an input named here unjudged. See Documentation/ABOUT_THE_GATE.txt.
// / The obj, gltf, stl & ply programs judge a file as they do for the Model pipeline. The 3ds program, written for MeshLab's reader, judges
// / a 3ds again, from v4.4.8, before Blender's reads it. x3d, wrl, dxf & fbx are judged by no program, as fbx is for the Model pipeline,
// / so each is read by Blender's own reader as it arrives, inside the sandbox.
$PipelineGates = array(
  'obj' => 'obj.php', 'gltf' => 'gltf.php', 'glb' => 'gltf.php',
  'stl' => 'stl.php', 'ply' => 'ply.php', '3ds' => '3ds.php');
// / -----------------------------------------------------------------------------------
?>
