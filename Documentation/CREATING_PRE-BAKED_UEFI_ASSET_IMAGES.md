# 📦 Building Pre-Baked UEFI Asset Images

This guide describes how to generate the four architecture-specific `*.img` files HRConvert2 ships for UEFI, and the blank one a hybrid image is given.

> [!IMPORTANT]
> The script puts an empty file where the loader in each of the four belongs, so a computer finds nothing in one to start. From v4.4.9 no bootable image is made of them, and an archive brings a loader of its own. [ABOUT_CREATING_BOOTABLE_ISO_IMAGES.md](ABOUT_CREATING_BOOTABLE_ISO_IMAGES.md) says which. Purple_Team NCR-0062.

Because the target production server lacks `dosfstools`, we compile these static filesystem images **once on a development machine** and bundle them directly into the `$BootloadersDir` folder.

---

## 🛠️ Core Infrastructure Specifications

### Legal & Distribution
* **Intellectual Property:** HRConvert2 is Copyright © 2026 by Justin Grimes ([GitHub](https://www.github.com/zelon88)).
* **Licensing Model:** Protected under the strict terms of the **GNU GPLv3 Open-Source License**. Refer to the [Official License Portal](https://www.gnu.org/licenses/gpl-3.0.html) for distribution requirements.

### System Intent
This application provides a highly accessible, unauthenticated web interface enabling file conversions directly on a server infrastructure using any modern web browser.

| Metric | Minimum Operational Requirements |
| :--- | :--- |
| **Hardware** | Raspberry Pi Model B+ (or any standard x86 / x64 architecture computing platform) |
| **Environment** | Debian Linux + Apache Web Server v2.4 + PHP v8.0 or greater |

> ⚙️ **Core Dependencies:** The authoritative list of dependencies is `Resources/Contract/depends.php` and nothing else. Run `php convertCore.php -v` to see what this installation has.

---

## 🧰 Development Prerequisites

Ensure your development machine (Debian/Ubuntu) has the required tools installed to build loop images without root privileges:

```bash
sudo apt-get update && sudo apt-get install mtools dosfstools isolinux syslinux-common
```

---

## 🛠️ Step-by-Step Generation Script

You can save and run the following bash script on your development machine to build all four required assets automatically.

```bash
#!/usr/bin/env bash

# [generateBootloadersForBootableIsoSupport.sh]
# [Part of HRConvert2 by zelon88 - https://github.com/zelon88/HRConvert2]
# [Full File Available At 'Documentation/Build/generateBootloadersForBootableIsoSupport.sh']
# [Full Header Text Omitted]
# [Bootloader Generator - v3.7.2]

set -e

OUTPUT_DIR="/var/www/html/HRProprietary/HRConvert2/Resources/Bootloaders"
mkdir -p "$OUTPUT_DIR"

echo "Starting Legacy Boot Asset Build Process..."

# / Create the raw baseline floppy emulation file image.
dd if=/dev/zero of="$OUTPUT_DIR"/blank_efi_2880.img bs=1k count=2880 2>/dev/null
mkfs.vfat "$OUTPUT_DIR"/blank_efi_2880.img > /dev/null

# / Initialize the standard required internal UEFI file tree.
mmd -i "$OUTPUT_DIR"/blank_efi_2880.img ::/EFI
mmd -i "$OUTPUT_DIR"/blank_efi_2880.img ::/EFI/BOOT

declare -A ARCHITECTURES=(
    ["ia32"]="BOOTIA32.EFI"
    ["x64"]="BOOTX64.EFI"
    ["arm"]="BOOTARM.EFI"
    ["arm64"]="BOOTAA64.EFI"
)

echo "Starting UEFI Asset Build Process..."

for KEY in "${!ARCHITECTURES[@]}"; do
    IMG_NAME="uefi_${KEY}.img"
    EFI_FILE="${ARCHITECTURES[$KEY]}"
    IMG_PATH="${OUTPUT_DIR}/${IMG_NAME}"

    echo "Building Asset: $IMG_NAME (Target: $EFI_FILE)"

    dd if=/dev/zero of="$IMG_PATH" bs=1k count=2880 2>/dev/null
    mkfs.vfat "$IMG_PATH" > /dev/null

    mmd -i "$IMG_PATH" ::/EFI
    mmd -i "$IMG_PATH" ::/EFI/BOOT

    # / The stub is made by mktemp. A fixed name in /tmp could be made first by any account,
    # / & whatever it held would be copied into the image as its boot loader & then pinned.
    STUB_LOADER=$(mktemp)
    mcopy -i "$IMG_PATH" "$STUB_LOADER" "::/EFI/BOOT/${EFI_FILE}"
    rm -f "$STUB_LOADER"

    echo "Success: $IMG_NAME generated."
done

echo ""
echo "=========================================================================="
echo " THESE HASHES PIN THE IMAGES THIS RUN JUST WROTE."
echo " mkfs.vfat writes a new volume serial every time, so every run differs."
echo " Paste each into the matching 'hash' of \$assetMap in verifyIsoBootloaders(),"
echo " in Resources/Pipelines/Archive/pipeline.php. That changes the Archive"
echo " pipeline, so raise its \$PipelineVersion & its pin in"
echo " Resources/Contract/app-engine-config.php as well."
echo "=========================================================================="
echo ""

# / Extract SHA256 hashes cleanly using awk to cut the filename off.
HASH_BLANK=$(sha256sum "$OUTPUT_DIR/blank_efi_2880.img" | awk '{print $1}')
HASH_X86=$(sha256sum "$OUTPUT_DIR/uefi_ia32.img" | awk '{print $1}')
HASH_X64=$(sha256sum "$OUTPUT_DIR/uefi_x64.img" | awk '{print $1}')
HASH_ARM32=$(sha256sum "$OUTPUT_DIR/uefi_arm.img" | awk '{print $1}')
HASH_ARM64=$(sha256sum "$OUTPUT_DIR/uefi_arm64.img" | awk '{print $1}')

echo "  blank_efi    $HASH_BLANK"
echo "  uefi_ia32    $HASH_X86"
echo "  uefi_x64     $HASH_X64"
echo "  uefi_arm     $HASH_ARM32"
echo "  uefi_arm64   $HASH_ARM64"
echo ""
echo "=========================================================================="

```

---

## 📂 Bundled Distribution Layout

Once the script completes, verify that the output files are structured exactly as shown below.

Every bootloader file except `ldlinux.c32` must be hashed, and its hash pinned, before it can be used for generating bootable ISO images:

```text
\$BootloadersDir/
├── isolinux/isolinux.bin       <- Copy from your system's isolinux package
├── isolinux/extra/ldlinux.c32  <- Copy from your system's syslinux-common package
├── blank_efi_2880.img          <- 2.88MB FAT Image, the EFI half of a hybrid image
├── uefi_ia32.img               <- 2.88MB FAT Image (Contains \EFI\BOOT\BOOTIA32.EFI, which is empty)
├── uefi_x64.img                <- 2.88MB FAT Image (Contains \EFI\BOOT\BOOTX64.EFI, which is empty)
├── uefi_arm.img                <- 2.88MB FAT Image (Contains \EFI\BOOT\BOOTARM.EFI, which is empty)
└── uefi_arm64.img              <- 2.88MB FAT Image (Contains \EFI\BOOT\BOOTAA64.EFI, which is empty)
```

The isolinux/isolinux.bin file can be obtained from a linux machine with `isolinux` installed.
  1. It is located in `/usr/lib/ISOLINUX/`
  2. To find it, run `find / -name isolinux.bin 2>/dev/null`
  3. Copy `isolinux.bin` to `/var/www/html/HRProprietary/HRConvert2/Resources/Bootloaders/isolinux`
  4. Hash the isolinux file using the `sha256sum /var/www/html/HRProprietary/HRConvert2/Resources/Bootloaders/isolinux/isolinux.bin` command.
  5. Paste that hash into the `isolinux` entry of `$assetMap` in `verifyIsoBootloaders()`, in `Resources/Pipelines/Archive/pipeline.php`.


The isolinux/extra/ldlinux.c32 file can be obtained from a linux machine with `syslinux-common` installed.
  1. It is located in `/usr/lib/syslinux/modules/bios/`
  2. To find it, run `find / -name ldlinux.c32 2>/dev/null`
  3. Copy `ldlinux.c32` to `/var/www/html/HRProprietary/HRConvert2/Resources/Bootloaders/isolinux/extra`
  4. It is optional and is deliberately not pinned, so it needs no hash.

> 📌 **Where The Pins Live:** The hashes are pinned in the `$assetMap` of `verifyIsoBootloaders()`, in `Resources/Pipelines/Archive/pipeline.php`, rather than in a configuration file. The variable names the script prints are older than that map and name nothing that exists.

---

## 💡 Pipeline Operational Notes

### 🚫 An Empty Loader Starts Nothing
A computer that starts by UEFI looks in the FAT image for the `.EFI` program with its own name, and starts it. Where that is an empty file there is nothing to start, though `mkisofs` makes an image of it and says nothing. Until v4.4.9 this guide said that the right folders were enough. They are not.
