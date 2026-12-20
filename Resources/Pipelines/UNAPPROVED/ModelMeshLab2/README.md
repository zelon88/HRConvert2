# The 3D Model pipeline

The 3D Model pipeline converts files. It accepts 7 input format(s) & produces 14 output format(s).

This file is written by `Documentation/Build/hrconvert2-approvals.py --readme`.
It is rewritten from the pipeline's own declarations & from the dependency manifest,
so it cannot drift from either. Do not edit it by hand.

## What it declares

- **Version** v4.4.8
- **Kind** conversion
- **Family** Model
- **Entry point** convertModels
- **Subsystem** 3D Models
- **Available to** every surface
- **Offered where** Assimp is installed

## Formats

**Accepts** obj, fbx, gltf, glb, stl, ply, off

**Produces** obj, stl, ply, dae, fbx, gltf, glb, x3d, off, 3ds, assbin, json, 3mf, x

## Dependencies

- **Assimp** (optional, 6.0.6 or newer, BSD-3-Clause). Converts between 3D model formats.
- **Bubblewrap** (required, 0.4 or newer, LGPL-2.0). Isolates every conversion from the host & the network.
- **Grep** (optional, GPL-3.0). Picks the versions a version source offers out of what it prints, for Python 3.14 & pip 3.14.
- **NumPy 3.14** (optional, BSD-3-Clause). Imported by trimesh. On arm pip often has no wheel & compiles it, which takes a long time on a small board.
- **Python 3.14** (optional, 3.14 or newer, PSF-2.0). Runs trimesh, which reads & writes stl, ply & off for the Model pipeline.
- **pip 3.14** (optional, 21.0 or newer, MIT). Installs the python packages this application needs. Bundled with CPython through ensurepip.
- **pymeshlab2** (optional, 2026.12.1 or newer, GPL-3.0). Reads stl, ply & off, & writes stl, ply & off, for the Model pipeline with MeshLab 2.

## Approval

`DEPENDENCY_APPROVALS.txt` beside this file is the official record for every
dependency listed above. It holds the approval status, the approval & expiry dates,
& the audit answers. That record is authoritative & this README is a summary of it.

The procedure behind it is `Documentation/ABOUT_DEPENDENCIES.txt`.
