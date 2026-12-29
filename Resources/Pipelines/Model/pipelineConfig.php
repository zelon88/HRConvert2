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
// / v5.1.8.
// / This file declares what the Model conversion pipeline is & what it can do.
// / It is read by pipelineCore.php on every request & it must stay cheap.
// / It assigns variables & does nothing else, with no functions, no logic & no output.
// / Error block 9000 through 9008 belongs to this pipeline.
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

// / What this pipeline is dispatched as. A conversion pipeline takes one file & returns
// / the six value contract. An operation pipeline takes a selection & returns its own
// / shape. An undeclared kind is a conversion pipeline.
$PipelineKind = 'conversion';

// / The family this implementation serves. The interface groups controls by this name.
$PipelineFamily = 'Model';

// / The English fallback label. A language pack may translate it. Nothing breaks if none does.
$PipelineDisplayName = '3D Model';

// / Lower runs first when two implementations both claim a conversion.
// / No other family currently claims a mesh format, so this number only has to be stable.
$PipelinePriority = 450;

// / The function dispatch calls, whose name must be unique across every installed pipeline.
// / It is defined in pipeline.php beside this file.
$PipelineEntryPoint = 'convertModels';

// / The depends.php subsystem this pipeline needs. Dependency Core owns installation.
// / This string must match a Subsystem name in depends.php exactly.
// / Naming the subsystem rather than the package keeps one source of truth for the version.
// / Two programs serve this family & both are in this subsystem.
// / Assimp converts between scene formats & trimesh, from v5.1.7, handles what Assimp will not, as MeshLab did until then. The pipeline
// / asks the manifest for each it needs through verifiedToolPath(), & for trimesh, a library, through its verdict.
$PipelineSubsystem = '3D Models';

// / Shared modules this pipeline needs, loaded before its converter is loaded.
// / workFolder.php makes the folder each conversion runs in, from v5.1.7, so a converter is shown a copy of the upload & an empty
// / folder to write in, & never the user's own folder.
$PipelineSharedModules = array('workFolder.php');

// / The request fields this pipeline actually reads.
// / A mesh conversion is decided entirely by the output extension. A height, a width, a
// / rotation & a bitrate are all handed over by dispatch & all four are discarded by PHP.
$PipelineRequestFields = array('Extension');

// / What this pipeline can read & what it can write.
// / These lists are informational while $SupportedFormatDetectionType is hardcoded-only.
// / config.php is authoritative in that mode, so an omission here cannot delete a
// / conversion. They become authoritative in the detected modes.
// / Each input is read by one program, from v5.1.7. Assimp, which is the application's own build with three importers, reads obj, fbx,
// / gltf & glb, & trimesh, from v5.1.7, reads stl, ply & off. Until then MeshLab read stl, ply, off & 3ds, & Assimp nearly everything
// / else, with every importer a distribution builds, & blend, lwo, ms3d, ac, b3d, q3d, irr, md2, md3, md5mesh, smd, ase & raw were
// / declared here as well.
// / x, 3mf, x3d, 3ds & dae are written & not read, from v5.1.7, because neither program here has a reader for any of them.
// / dxf, wrl & ctm were written by MeshLab until v5.1.7. Neither program here writes one, & the ModelBlender pipeline writes a dxf.
// / An older config.php keeps them, & a conversion that asks for one is refused with error 9005 or 9004 before anything runs.
$Capabilities = array(
  'Input' => array(
    'obj', 'fbx', 'gltf', 'glb',
    'stl', 'ply', 'off'),
  // / A format here that neither Assimp nor trimesh can write is refused at conversion time with error 9004.
  // / The writer lists live in pipeline.php beside the route selection that consults them.
  // / 3mf, x, 3ds & dae are written by Assimp, & stl, ply & off by trimesh, from v5.1.7.
  // / A format that works most of the time is worse than one never offered.
  'Output' => array(
    'obj', 'stl', 'ply', 'dae', 'fbx', 'gltf', 'glb', 'x3d', 'off', '3ds', 'assbin', 'json',
    '3mf', 'x'));

// / Pairs removed from the cross product above, written as 'input>output'.
// / A conversion that produces the format it was handed is not a conversion.
$PipelineExclude = array(
    'obj>obj', 'stl>stl', 'ply>ply', 'fbx>fbx', 'gltf>gltf', 'glb>glb',
    // / A format that is only an output cannot pair with itself, so adding one as an input adds a line here.
    // / x, 3mf, dxf, x3d, ctm, 3ds & dae are outputs alone, or no format at all, from v5.1.7, so their pairs are gone.
    'off>off');

// / What this pipeline shells out to, from v4.3.4. Names must match the manifest exactly.
// / Assimp's own build reads & writes most models, & trimesh reads stl, ply & off & writes what Assimp cannot, under Python 3.14
// / with NumPy 3.14, from v5.1.7. Bubblewrap is named because neither runs outside the sandbox. Until v5.1.7 this named PyMeshLab,
// / MeshLab, Xvfb & the distribution's Python 3, which the pipeline parked in Resources/Pipelines/UNAPPROVED/ModelMeshLab ran.
$PipelineDependencies = array('Assimp', 'trimesh', 'Python 3.14', 'NumPy 3.14', 'Bubblewrap');

// / What this pipeline's result may lack where it converts a file after the ModelBlender pipeline failed on it, from v5.1.8.
// / Blender goes first on these four because it keeps a model's animation across them. Where it fails & this pipeline answers, the
// / animation may be gone, so the user is told so. Each word is put into the user's language by the interface.
$PipelineMayLack = array(
    'fbx>gltf' => 'animation', 'fbx>glb' => 'animation', 'gltf>fbx' => 'animation', 'glb>fbx' => 'animation');

// / The tools this pipeline cannot run without, by their names in depends.php, from v4.2.1.
// / A pipeline is offered only where one tool of each entry is installed. An array in it names tools any one of which will do.
// / Assimp reads or writes almost every model this pipeline converts, so it is offered only where Assimp is installed.
// / trimesh, from v5.1.7, reads what Assimp's own build does not & writes what it cannot, & a format neither reads or writes is
// / refused with its own error, as is a route that needs trimesh where it cannot be verified.
$PipelineRequiredDependencies = array('Assimp');
// / The gate program that judges each input before this pipeline is handed it, from v5.1.6, by its name in the Gates folder.
// / The Gate Core runs it at dispatch, & this pipeline is never handed an input named here unjudged. See Documentation/ABOUT_THE_GATE.txt.
// / An application that accepts this pipeline accepts each program in $EngineAcceptedGates & pins the Gate Core, or the gate fails
// / closed, & this pipeline converts no input named here.
// / An input named by none, fbx among them, reaches its reader as it was uploaded, & the sandbox is its boundary. Assimp reads fbx.
// / The obj program may hand this pipeline a copy without the lines that name a material library by a path or by the OBJ's own name.
// / The stl, ply & off programs were written for MeshLab's readers, & judge each file before trimesh reads it, from v5.1.7. 3ds & dae
// / are read by nothing from v5.1.7, so their programs stay in the Gates folder & judge nothing here.
$PipelineGates = array(
  'obj' => 'obj.php', 'gltf' => 'gltf.php', 'glb' => 'gltf.php',
  'stl' => 'stl.php', 'ply' => 'ply.php', 'off' => 'off.php');
// / -----------------------------------------------------------------------------------
?>
