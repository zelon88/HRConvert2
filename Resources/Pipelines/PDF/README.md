# The PDF Pages pipeline

The PDF Pages pipeline is an operation. It takes a selection of files at once & decides what to do with each one.

This file is written by `Documentation/Build/hrconvert2-approvals.py --readme`.
It is rewritten from the pipeline's own declarations & from the dependency manifest,
so it cannot drift from either. Do not edit it by hand.

## What it declares

- **Version** v4.4.9
- **Kind** operation
- **Family** PDF
- **Entry point** operateOnPages
- **Subsystem** Documents & OCR
- **Available to** every surface
- **Offered where** PDFUnite, PDFSeparate & PDFInfo are installed

## Formats

**Accepts** pdf

**Produces** pdf

## Dependencies

- **Bubblewrap** (required, 0.4 or newer, LGPL-2.0). Isolates every conversion from the host & the network.
- **PDFInfo** (optional, 20.09 or newer, GPL-2.0). Reads the page count, the version & the encryption of a PDF for Identify, & counts the pages Image & OCR read.
- **PDFSeparate** (optional, 20.09 or newer, GPL-2.0). Makes a PDF of each page of a PDF for Split.
- **PDFUnite** (optional, 20.09 or newer, GPL-2.0). Puts several PDFs into one for Merge.
- **Poppler Utils** (optional, 20.09 or newer, GPL-2.0). Extracts the text of a PDF.

## Approval

`DEPENDENCY_APPROVALS.txt` beside this file is the official record for every
dependency listed above. It holds the approval status, the approval & expiry dates,
& the audit answers. That record is authoritative & this README is a summary of it.

The procedure behind it is `Documentation/ABOUT_DEPENDENCIES.txt`.
