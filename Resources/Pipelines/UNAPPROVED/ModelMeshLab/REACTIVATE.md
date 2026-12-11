# Bringing back the Model pipeline with MeshLab

This is the Model pipeline HRConvert2 v4.4.5 shipped, version v4.3.9, kept whole. It converted 3D models with HRConvert2's own build of Assimp, & with MeshLab's readers & writers through HRConvert2's own build of PyMeshLab. v4.4.6 retired it, because the Owner did not renew MeshLab or PyMeshLab, Purple_Team MN-0003 & WO-0007, & gave MeshLab's half to trimesh.

**Bringing it back runs dependencies that hold no current approval.** PyMeshLab's approval lapses on 01/01/2027. Read `../README.md` first.

## What it did that v4.4.6 does not

- It read 3ds & dae, & wrote dxf, wrl & ctm. Nothing in v4.4.6 reads or writes any of them.
- MeshLab read stl, ply & off, & wrote stl, ply & off, which trimesh does from v4.4.6.

## What it last ran on

- HRConvert2 v4.4.5, with the Engine v5.1.2ur & the application's manifest v4.4.1.
- HRConvert2's build of PyMeshLab, `hrconvert2-2025.7.post1-1`, published as a release of the fork at https://github.com/zelon88/PyMeshLab, with Python 3.14, pip, NumPy, libGL & libOpenGL. Its wheels need glibc 2.35 or later, on x86_64 or arm64.
- HRConvert2's own build of Assimp 6.0.6, which v4.4.6 keeps.
- The gate programs for stl, ply, off, 3ds & dae in `Resources/Pipelines/Gates`, which v4.4.6 keeps. Its record, `DEPENDENCY_APPROVALS.txt`, is v4.4.5's, & its `README.md` is the one the approvals tool wrote for it then.

## Bringing it back, on an installation of v4.4.6

It replaces the Model pipeline of v4.4.6. Both are named Model & both define `convertModels()`, so only one may be in place. Every step is a root's.

1. Move `Resources/Pipelines/Model` out of `Resources/Pipelines`, & keep it to put back.
2. Copy this folder to `Resources/Pipelines/Model`, & take `.parked` off `pipeline.php.parked` & `pipelineConfig.php.parked`.
3. In `Resources/Contract/app-engine-config.php`, pin it at its own version: `'Model' => 'v4.3.9',`.
4. In `Resources/Contract/depends.php`, put the three entries below into the 3D Models section, as they were. trimesh's entry may stay, & nothing will ask for it. PyMeshLab requires libOpenGL, which v4.4.6 declares under Ebooks, so install Ebooks as well, or set libOpenGL's Subsystem back to 3D Models.
5. In `convertCore.php`, put the pymeshlab profile below into the sandbox profiles, beside the assimp profile. `-v` asks after trimesh where v4.4.5 asked after PyMeshLab, so its 3D Models line reads ready only where trimesh is installed. The lines v4.4.5 used are below, for `applicationVersionReport()`.
6. In `config.php`, add 3ds & dae back to `--Supported Model Formats--` & `--Supported Model Input Formats--`, & dxf, wrl & ctm to `--Supported Model Output Formats--`.
7. Run `php convertCore.php --setup --install-depends --subsystem="3D Models"`, then `php convertCore.php -fp`.

To undo it, put the v4.4.6 folder back in place of this one, & `'Model' => 'v4.4.6',` back in the pin.

## The three manifest entries, as v4.4.5 held them

```php
  // / PHP's XML extension reads a Collada document for the DAE gate program, from v4.3.9. The gate reads a dae with it before
  // / MeshLab opens one, & says it could not judge the file where the extension is missing, so no dae converts without it.
  // / It is asked for by name, as every PHP extension is. Debian & Ubuntu package dom, xml, simplexml, xmlreader & xmlwriter as php-xml.
  array('Name' => 'PHP XML', 'Binary' => '', 'Type' => 'php-extension', 'Package' => 'xml',
    'MinimumVersion' => '', 'VersionCommand' => 'php -r "exit(extension_loaded(\'dom\') ? 0 : 1);"', 'VersionPattern' => '',
    'Required' => FALSE, 'Subsystem' => '3D Models', 'Requires' => array('PHP'),
    'License' => 'PHP-3.01', 'Source' => 'https://www.php.net/manual/en/book.dom.php', 'Purpose' => 'Reads a Collada document for the DAE gate program. Without it no dae is converted.'),
  // / libGL.so.1, the GL dispatch library libglvnd builds & libgl1 ships, is linked by HRConvert2's build of PyMeshLab & is not in
  // / its wheel, from v4.3.8. MeshLab's package brought libgl1 with it until v4.3.7 retired that package, so a host that installs
  // / 3D Models alone had none, & PyMeshLab read as absent with a line naming libGL.so.1.
  // / It is a library, so its version command is the whole of the evidence. Python 3.14 opens it by its name, through the
  // / dynamic linker, as PyMeshLab's import does, & fails where it is missing. It needs no version, so none is read.
  // / --uninstall-depends --subsystem="3D Models" removes libgl1, & the package manager then removes every package that needs
  // / it. On a desktop that is most of the desktop, & on a server running HRConvert2 it includes Calibre & OpenSCAD. See
  // / INSTALLATION_INSTRUCTIONS.txt before removing 3D Models from a host that runs anything else.
  array('Name' => 'libGL', 'Binary' => '', 'Type' => 'apt', 'Package' => 'libgl1',
    'MinimumVersion' => '', 'VersionCommand' => 'python3.14 -I -c '.escapeshellarg('import ctypes; ctypes.CDLL("libGL.so.1")'), 'VersionPattern' => '',
    'Required' => FALSE, 'Subsystem' => '3D Models', 'Requires' => array('Python 3.14'),
    'License' => 'MIT', 'Source' => 'https://gitlab.freedesktop.org/glvnd/libglvnd', 'Purpose' => 'Gives HRConvert2\'s build of PyMeshLab the libGL.so.1 it links & does not carry.'),
  // / PYMESHLAB IS HRCONVERT2'S OWN BUILD, from v4.3.7: PyMeshLab 2025.7.post1 with patches to its readers, built by the workflow of
  // / the fork at https://github.com/zelon88/PyMeshLab, & published there as a release of one wheel for each architecture.
  // / pip installs the wheel this host's architecture names, by its address, & checks it against the SHA-256 pinned here before it
  // / installs anything. --require-hashes refuses it without one, as pip's approval asks, --isolated keeps the host's pip settings
  // / out, & --no-deps keeps pip from fetching anything else, because NumPy is an entry of its own. --force-reinstall puts the build
  // / in place of PyPI's, which carries the same version number.
  // / HRCONVERT2_BUILD.txt inside the package names the build, & the version read here is that build's number. A PyMeshLab without
  // / the file, PyPI's among them, answers with no version, so it is absent here & refused by the Model pipeline, & --install-depends
  // / installs the build in its place. A build carrying more patches carries a higher number, & raising MinimumVersion to it has
  // / --update-depends install it. PyPI's returns once a release there carries the fixes.
  // / The wheels need glibc 2.35 or newer, which means Ubuntu 22.04, Debian 12 or later. An older host, or another architecture, has
  // / no PyMeshLab, & the Model pipeline converts only what Assimp reads & writes there, because meshlabserver is no longer run.
  // / The build needs no display & no Qt setting to load or to convert, so it is probed & run as it is, by an isolated interpreter.
  // / libGL.so.1 is required at runtime & is not in the wheel. The libGL entry below gives it, from v4.3.8, so PyMeshLab requires it.
  array('Name' => 'PyMeshLab', 'Binary' => '', 'Type' => 'source', 'Package' => '',
    'MinimumVersion' => '1', 'VersionCommand' => 'python3.14 -I -c '.escapeshellarg('import os, sys, pymeshlab; marker = os.path.join(os.path.dirname(pymeshlab.__file__), "HRCONVERT2_BUILD.txt"); print(open(marker).readline().strip()) if os.path.isfile(marker) else sys.exit("This PyMeshLab carries no HRCONVERT2_BUILD.txt, so it is not the one HRConvert2 builds.")'),
    'VersionPattern' => '/HRConvert2\'s build (\d+) of PyMeshLab /',
    'BuildCommand' => 'python3.14 -m pip install --isolated --require-hashes --no-deps --force-reinstall '.escapeshellarg('https://github.com/zelon88/PyMeshLab/releases/download/hrconvert2-2025.7.post1-1/pymeshlab-2025.7.post1-cp314-cp314-manylinux_2_35_x86_64.whl#sha256=f785d05f780d59cb01bccde97369c214153ec3c2c2791e1d77d84e270c478664'),
    'Architectures' => array('x86_64', 'arm64'),
    'ArchitectureOverrides' => array(
      'arm64' => array('BuildCommand' => 'python3.14 -m pip install --isolated --require-hashes --no-deps --force-reinstall '.escapeshellarg('https://github.com/zelon88/PyMeshLab/releases/download/hrconvert2-2025.7.post1-1/pymeshlab-2025.7.post1-cp314-cp314-manylinux_2_35_aarch64.whl#sha256=e3a5a940a481d25af8349283c0effb49d4012ccd552533f82c0484375fcc9c05'))),
    'Required' => FALSE, 'Subsystem' => '3D Models', 'Requires' => array('Assimp', 'Python 3.14', 'pip 3.14', 'NumPy 3.14', 'libGL', 'libOpenGL'),
    'License' => 'GPL-3.0', 'Source' => 'https://github.com/zelon88/PyMeshLab', 'Purpose' => 'Reads stl, ply, off, 3ds & dae, & writes stl, ply, off, dxf, wrl & ctm, as HRConvert2\'s own build of MeshLab\'s readers & writers.'),
```

## The pymeshlab profile, as v4.4.5 held it

```php
    // / PyMeshLab reads a model an upload holds, from v4.3.7 as HRConvert2's own build alone, & writes into a folder of the conversion's
    // / own. It renders nothing & starts no X server, so it is shown no display, no Mesa & nothing of MeshLab's, & runs as the Engine's own
    // / account rather than as root. MeshLab's readers are not HRConvert2's to review whole, so it never runs without a sandbox, & each of
    // / its processes is held to the memory a model is allowed. A million triangles convert well inside the Model figure.
    // / meshlabserver ran under a meshlab profile until v4.3.7, as root of its namespace & with an X server, because it initialized GLEW
    // / whatever it was asked to do. Neither is run now, & the profile is gone with it.
    'pymeshlab' => array(
      'OperationType' => 'Model',
      'RequireSandbox' => TRUE,
      'AddressSpaceLimit' => TRUE,
      'Reason' => 'A model read by HRConvert2\'s build of PyMeshLab, with no display & as no root, its address space held to the memory a model is allowed.'),
```

## What -v asked, as v4.4.5 asked it

```php
  $pythonBinary = toolPath('Python 3.14');
  if ($pythonBinary !== FALSE && function_exists('verifiedToolVerdict')) {
    $pyMeshLabPath = toolPath('PyMeshLab');
    list ($pyMeshLabStatus, $pyMeshLabOutput) = verifiedToolVerdict('PyMeshLab'); }
  $pyMeshLabIsValid = ($pythonBinary !== FALSE && $pyMeshLabStatus === 'ok');
  $modelsAreValid = ($assimpBinary !== FALSE && $pyMeshLabIsValid);
  $pyMeshLabShortfall = ($pythonBinary === FALSE ? 'Python 3.14 '.toolShortfall('Python 3.14') : ($pyMeshLabStatus === 'absent' ? 'HRConvert2\'s build is not installed' : 'HRConvert2\'s build, '.toolShortfall('PyMeshLab')));
    'PyMeshLab, models' => array($pyMeshLabIsValid, $pyMeshLabShortfall, FALSE),
```
