# Putting the Model pipeline with MeshLab 2 in service

This is the Model pipeline of HRConvert2 v4.4.6, with trimesh's half given to MeshLab 2, version v4.4.8. HRConvert2 v4.4.8 built it, & it has never been approved, so nothing here runs. MeshLab 2 is MeshLab's own team's rewrite of MeshLab, & its Python module, pymeshlab2, does what trimesh does in the pipeline v4.4.8 ships: it reads stl, ply & off, & writes stl, ply & off.

**Putting it in service runs dependencies that hold no approval.** `DEPENDENCY_APPROVALS.txt` beside this file names every dependency as not yet audited. Whether MeshLab 2 counts as MeshLab, which the Owner did not renew under Purple_Team MN-0003, is the Owner's to decide. Read `../README.md` first.

## What it runs on

- HRConvert2 v4.4.8, with the Engine v5.1.2ur.
- pymeshlab2 2026.12.1, MeshLab 2's fourth preview, as the one Linux wheel its release on GitHub carries: `pymeshlab2-2026.12.1-cp312-abi3-manylinux_2_34_x86_64.whl`, SHA-256 `3e0d17549011a2414605c9e99dbeaeecfb1bf6c8141ccd2253eae177267e3df9`. It is for x86_64 alone, needs glibc 2.34 or later, & installs as 407 MB, with Qt 6.11.2 & the libraries Qt needs, & no Qt Network. It needs NumPy 1.23 or later.
- Python 3.14, pip 3.14 & NumPy 3.14, as the Model pipeline of v4.4.8 uses them.
- HRConvert2's own build of Assimp, & the gate programs for stl, ply & off, which were written for MeshLab's readers. MeshLab 2's readers for those three are vcglib's, as MeshLab's were.

## What was seen, & what was not

On 12/18/2026, in the HRConvert2 chat's workspace, Ubuntu 24.04 on x86_64, pymeshlab2 2026.12.1 ran inside bubblewrap with no network, no display, a read only input & an empty folder to write in. It converted each of stl, ply, off & obj into each of stl, ply, off, obj, glb, gltf & 3mf, in about 0.1 s each. A glb holding two meshes was read as one. It needed no `QT_QPA_PLATFORM`.

Nothing hostile reached it, & nothing ran on arm64, for which there is no wheel. The address space the pipeline allows a model was not tried with it, & its wheel maps more than trimesh's. The wheel carries `pymeshlab2/mcp.py`, a server for AI assistants, & three helper programs, & the pipeline runs none of them. The audit should fuzz its stl, ply & off readers, as the v4.3.4 review did MeshLab's.

## Putting it in service, on an installation of v4.4.8

It replaces the Model pipeline of v4.4.8. Both are named Model & both define `convertModels()`, so only one may be in place. Every step is a root's.

1. Move `Resources/Pipelines/Model` out of `Resources/Pipelines`, & keep it to put back.
2. Copy this folder to `Resources/Pipelines/Model`, & take `.parked` off `pipeline.php.parked` & `pipelineConfig.php.parked`.
3. In `Resources/Contract/app-engine-config.php`, pin it at its own version: `'Model' => 'v4.4.8',`.
4. In `Resources/Contract/depends.php`, take trimesh's entry out of the 3D Models section, & keep it to put back. Put the pymeshlab2 entry below in its place.
5. In `convertCore.php`, put the pymeshlab2 profile below into the sandbox profiles, beside the trimesh profile, which may stay.
6. In `convertCore.php`, in `applicationVersionReport()`, change four words, so `-v` asks after pymeshlab2 where it asked after trimesh:
   - `toolPath('trimesh')` becomes `toolPath('pymeshlab2')`.
   - `verifiedToolVerdict('trimesh')` becomes `verifiedToolVerdict('pymeshlab2')`.
   - `toolShortfall('trimesh')` becomes `toolShortfall('pymeshlab2')`.
   - `'trimesh, models'` becomes `'MeshLab 2, models'`.
7. In `Documentation/ERROR_DESCRIPTIONS.txt`, change the first line of three entries, as below. Their descriptions speak of trimesh, & mean MeshLab 2 while this pipeline serves.
8. Run `php convertCore.php --setup --install-depends --subsystem="3D Models"`, then `php convertCore.php -fp`.

The code checker passes the PHP of a tree with these steps made, & the documentation checker passes it once step 7 is made.

To undo it, put the v4.4.8 folder back in place of this one, `'Model' => 'v4.4.6',` back in the pin, trimesh's entry back in place of pymeshlab2's, & the four words & three lines back as they were. pip leaves pymeshlab2 installed, & nothing asks for it.

## The pymeshlab2 entry

```php
  // / PYMESHLAB2 IS MESHLAB 2'S PYTHON MODULE, for the Model pipeline kept in Resources/Pipelines/UNAPPROVED/ModelMeshLab2, from
  // / HRConvert2 v4.4.8. MeshLab 2 is MeshLab's own team's rewrite of MeshLab, & 2026.12.1 is its fourth preview. Its one Linux wheel
  // / is for x86_64 & needs glibc 2.34 or later, which means Ubuntu 22.04, Debian 12 or later. It carries Qt 6 & the libraries Qt
  // / needs, & no Qt Network. Another architecture has no pymeshlab2, & that pipeline converts only what Assimp reads & writes there.
  // / pip installs the wheel from MeshLab 2's release on GitHub by its address, & checks it against the SHA-256 pinned here before it
  // / installs anything. --require-hashes refuses it without one, --isolated keeps the host's pip settings out, & --no-deps keeps pip
  // / from fetching anything else, because NumPy, its one requirement, is an entry of its own. --force-reinstall puts the pinned wheel
  // / in place of any copy of the same version installed from elsewhere.
  // / 2026.12.2 is the first version refused, so a release the audit has not seen is never run. A preview's Python API may change
  // / between releases, as MeshLab 2's notes say.
  array('Name' => 'pymeshlab2', 'Binary' => '', 'Type' => 'source', 'Package' => '',
    'MinimumVersion' => '2026.12.1', 'MaximumVersion' => '2026.12.2', 'VersionCommand' => 'python3.14 -I -c '.escapeshellarg('import importlib.metadata, pymeshlab2; print("pymeshlab2 " + importlib.metadata.version("pymeshlab2"))'),
    'VersionPattern' => '/pymeshlab2 (\d+\.\d+\.\d+)/',
    'BuildCommand' => 'python3.14 -m pip install --isolated --require-hashes --no-deps --force-reinstall '.escapeshellarg('https://github.com/cnr-isti-vclab/meshlab2/releases/download/2026.12.1/pymeshlab2-2026.12.1-cp312-abi3-manylinux_2_34_x86_64.whl#sha256=3e0d17549011a2414605c9e99dbeaeecfb1bf6c8141ccd2253eae177267e3df9'),
    'Architectures' => array('x86_64'),
    'Required' => FALSE, 'Subsystem' => '3D Models', 'Requires' => array('Python 3.14', 'pip 3.14', 'NumPy 3.14'),
    'License' => 'GPL-3.0', 'Source' => 'https://github.com/cnr-isti-vclab/meshlab2', 'Purpose' => 'Reads stl, ply & off, & writes stl, ply & off, for the Model pipeline with MeshLab 2.'),
```

## The pymeshlab2 profile

```php
    // / pymeshlab2, MeshLab 2's Python module, reads a model an upload holds & writes into a folder of the conversion's own, for the
    // / Model pipeline kept in Resources/Pipelines/UNAPPROVED/ModelMeshLab2. Its readers of stl, ply & off are vcglib's, in C++. It
    // / renders nothing, so it is shown no display & no Mesa, & runs as the Engine's own account rather than as root. It never runs
    // / without a sandbox, & each of its processes is held to the memory a model is allowed.
    'pymeshlab2' => array(
      'OperationType' => 'Model',
      'RequireSandbox' => TRUE,
      'AddressSpaceLimit' => TRUE,
      'Reason' => 'A model read by MeshLab 2\'s pymeshlab2, with no display & as no root, its address space held to the memory a model is allowed.'),
```

## The three lines of ERROR_DESCRIPTIONS.txt

```
  ERROR!!! <TIMESTAMP>, <APPLICATION_NAME>-9002, <SESSION_IDENTIFIER>: MeshLab 2 is not usable, so no model it reads or writes can be converted! <REASON>.
  ERROR!!! <TIMESTAMP>, <APPLICATION_NAME>-9004, <SESSION_IDENTIFIER>: Neither Assimp nor MeshLab 2 can write the <FILE_TYPE> format!
  ERROR!!! <TIMESTAMP>, <APPLICATION_NAME>-9005, <SESSION_IDENTIFIER>: Neither Assimp nor MeshLab 2 reads the <FILE_TYPE> format here!
```

## Its record & README

`DEPENDENCY_APPROVALS.txt` & `README.md` were written by `Documentation/Build/hrconvert2-approvals.py` & `--readme`, on a copy of the v4.4.8 tree with the steps above made. The record names each dependency not yet audited, & is the one the dependency approval chat fills in if the Owner asks for an audit. The approvals tool reads neither here, so neither is refreshed until this folder stands in `Resources/Pipelines/Model`.
