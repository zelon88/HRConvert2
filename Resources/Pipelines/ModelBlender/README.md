# The 3D Model pipeline

The 3D Model pipeline converts files. It accepts 10 input format(s) & produces 10 output format(s).

This file is written by `Documentation/Build/hrconvert2-approvals.py --readme`.
It is rewritten from the pipeline's own declarations & from the dependency manifest,
so it cannot drift from either. Do not edit it by hand.

## What it declares

- **Version** v4.4.9
- **Kind** conversion
- **Family** Model
- **Entry point** convertModelsWithBlender
- **Subsystem** 3D Scenes
- **Available to** every surface
- **Offered where** Blender is installed

## Formats

**Accepts** x3d, wrl, 3ds, dxf, obj, ply, stl, fbx, gltf, glb

**Produces** blend, dxf, obj, ply, stl, fbx, gltf, glb, x3d, 3ds

## Dependencies

- **Blender** (optional, 4.0 or newer, GPL-2.0-or-later). Converts 3D scenes & models, & draws a picture of one.
- **Bubblewrap** (required, 0.4 or newer, LGPL-2.0). Isolates every conversion from the host & the network.
- **Mesa** (optional, MIT). Draws Blender's Workbench pictures in software, with no GPU & no display.
- **NumPy** (optional, 1.24 or newer, BSD-3-Clause). Imported by Blender's FBX & glTF importers & exporters. Without it Blender reads & writes no fbx, no glb & no gltf.
- **Python 3.12** (optional, 3.12 or newer, PSF-2.0). Runs Blender's programs & the add-ons that read & write every format here but obj, ply & blend.

## Approval

`DEPENDENCY_APPROVALS.txt` beside this file is the official record for every
dependency listed above. It holds the approval status, the approval & expiry dates,
& the audit answers. That record is authoritative & this README is a summary of it.

The procedure behind it is `Documentation/ABOUT_DEPENDENCIES.txt`.
