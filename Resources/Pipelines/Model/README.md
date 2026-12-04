# The 3D Model pipeline

The 3D Model pipeline converts files. It accepts 9 input format(s) & produces 17 output format(s).

This file is written by `Documentation/Build/hrconvert2-approvals.py --readme`.
It is rewritten from the pipeline's own declarations & from the dependency manifest,
so it cannot drift from either. Do not edit it by hand.

## What it declares

- **Version** v4.3.9
- **Kind** conversion
- **Family** Model
- **Entry point** convertModels
- **Subsystem** 3D Models
- **Available to** every surface
- **Offered where** Assimp is installed

## Formats

**Accepts** obj, fbx, gltf, glb, stl, ply, off, 3ds, dae

**Produces** obj, stl, ply, dae, fbx, gltf, glb, x3d, off, 3ds, assbin, json, 3mf, x, ctm, dxf, wrl

## Dependencies

- **Assimp** (optional, 6.0.6 or newer, BSD-3-Clause). Converts between 3D model formats.
- **Bubblewrap** (required, 0.4 or newer, LGPL-2.0). Isolates every conversion from the host & the network.
- **Grep** (optional, GPL-3.0). Picks the versions a version source offers out of what it prints, for Python 3.14 & pip 3.14.
- **NumPy 3.14** (optional, BSD-3-Clause). Imported by PyMeshLab. On arm pip often has no wheel & compiles it, which takes a long time on a small board.
- **PHP XML** (optional, PHP-3.01). Reads a Collada document for the DAE gate program. Without it no dae is converted.
- **PyMeshLab** (optional, 1 or newer, GPL-3.0). Reads stl, ply, off, 3ds & dae, & writes stl, ply, off, dxf, wrl & ctm, as HRConvert2's own build of MeshLab's readers & writers.
- **Python 3.14** (optional, 3.14 or newer, PSF-2.0). Runs HRConvert2's build of PyMeshLab.
- **libGL** (optional, MIT). Gives HRConvert2's build of PyMeshLab the libGL.so.1 it links & does not carry.
- **libOpenGL** (optional, MIT). Gives the readers of HRConvert2's build of PyMeshLab the libOpenGL.so.0 they link & it does not carry.
- **pip 3.14** (optional, 21.0 or newer, MIT). Installs the python packages this application needs. Bundled with CPython through ensurepip.

## Approval

`DEPENDENCY_APPROVALS.txt` beside this file is the official record for every
dependency listed above. It holds the approval status, the approval & expiry dates,
& the audit answers. That record is authoritative & this README is a summary of it.

The procedure behind it is `Documentation/ABOUT_DEPENDENCIES.txt`.
