# The Archiver pipeline

The Archiver pipeline is an operation. It takes a selection of files at once & decides what to do with each one.

This file is written by `Documentation/Build/hrconvert2-approvals.py --readme`.
It is rewritten from the pipeline's own declarations & from the dependency manifest,
so it cannot drift from either. Do not edit it by hand.

## What it declares

- **Version** v4.3.5
- **Kind** operation
- **Family** Archive
- **Entry point** archiveSelection
- **Subsystem** Archives
- **Available to** every surface
- **Offered where** 7-Zip or Zip or Tar or RAR or Genisoimage is installed

## Formats

**Produces** zip, rar, 7z, tar, tar.gz, tar.bz2, iso

## Dependencies

- **7-Zip** (required, 26.02 or newer, LGPL-2.1). Extracts every archive format offered.
- **Bubblewrap** (required, 0.4 or newer, LGPL-2.0). Isolates every conversion from the host & the network.
- **Genisoimage** (optional, 1.1 or newer, GPL-2.0). Builds ISO images from an archive.
- **RAR** (optional, 5.0 or newer, Proprietary). Creates RAR archives. Licence forbids redistribution. On arm64 fetch the arm64 build, not the package.
- **Tar** (required, 1.30 or newer, GPL-3.0). Unpacks the release an update fetches, & creates & extracts tar archives for an application that offers them.
- **Zip** (required, 3.0 or newer, Info-ZIP). Creates zip archives.

## Approval

`DEPENDENCY_APPROVALS.txt` beside this file is the official record for every
dependency listed above. It holds the approval status, the approval & expiry dates,
& the audit answers. That record is authoritative & this README is a summary of it.

The procedure behind it is `Documentation/ABOUT_DEPENDENCIES.txt`.
