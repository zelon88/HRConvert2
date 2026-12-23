# 💿 Creating Bootable ISO Images

HRConvert2 supports creating bootable system media using special operational intent suffix flags applied to target file selections.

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

## 🧭 About Bootable ISO Image Creation

When a user selects a bootable option from the application dropdown menu, the pipeline intercepts the request based on **six specific pseudo-extensions**:
* `*.iso_MBR-Boot`
* `*.iso_GPT-Boot`, which is a hybrid of both
* `*.iso_GPT-Boot-x86`
* `*.iso_GPT-Boot-x86-64`
* `*.iso_GPT-Boot-ARM32`
* `*.iso_GPT-Boot-ARM64`

### ⚙️ How It Works
1. **Intercept**: The core conversion engine processes the selected input archive or folder.
2. **Strip**: It strips away the custom tracking suffix from the destination path.
3. **Rectify**: It normalizes the filename to a pure standard `.iso` extension.
4. **Compile**: It builds a boot-compatible installation layout using a highly secure runtime sandbox.

> [!NOTE]
> By passing intent via file path naming structures, the state of the conversion remains standalone. The core application logic automatically drops the suffix tag immediately after processing, allowing downstream storage and execution procedures to complete without trailing extension artifacts.

---

## 🚦 What Boots, And How

An image boots where a computer starts the loader in it. What happens after that is up to the loader, and to what else the archive holds.

| Format | Boots By | From | The Loader |
| :--- | :--- | :--- | :--- |
| `*.iso_MBR-Boot` | BIOS | A CD | ISOLINUX, which HRConvert2 puts in, unless the archive brings an `isolinux/isolinux.bin` of its own |
| `*.iso_GPT-Boot` | BIOS, and UEFI where the archive brings a UEFI loader | A CD and a USB disk | ISOLINUX, which HRConvert2 puts in the place of any the archive brings. The UEFI half is the archive's own loader, or it is blank |
| `*.iso_GPT-Boot-x86`<br>`*.iso_GPT-Boot-x86-64`<br>`*.iso_GPT-Boot-ARM32`<br>`*.iso_GPT-Boot-ARM64` | UEFI, on a computer of the kind it is named for | A CD | The archive's own. HRConvert2 has none to put in |

> [!IMPORTANT]
> From v4.4.9 an archive that brings no UEFI loader is refused for the last four, and error 13110 says so. From v3.7.3 until then each was given a loader that is an empty file, and none of the four booted. Purple_Team NCR-0062.

### 📀 What An Archive Brings To Boot By BIOS
ISOLINUX reads `isolinux/isolinux.cfg`. Without one it says that it found no configuration file, and waits at its prompt.

### 💻 What An Archive Brings To Boot By UEFI
The loader is `boot/grub/efi.img`, which is where a Debian disc has it. It is an image of a FAT file system, and the program in it has the name the computer's firmware looks for:

| Format | The Program In `boot/grub/efi.img` |
| :--- | :--- |
| `*.iso_GPT-Boot-x86` | `EFI/BOOT/BOOTIA32.EFI` |
| `*.iso_GPT-Boot-x86-64` | `EFI/BOOT/BOOTX64.EFI` |
| `*.iso_GPT-Boot-ARM32` | `EFI/BOOT/BOOTARM.EFI` |
| `*.iso_GPT-Boot-ARM64` | `EFI/BOOT/BOOTAA64.EFI` |

HRConvert2 holds the archive to that file, as a plain one with something in it, and does not read it. So it does not notice a loader for another kind of computer, or a file that is no loader at all.

Both paths are from the top of the archive, and not from a folder the archive holds everything in.

### 🔬 How Each Was Seen To Boot
At v4.4.9 an image of each of the six was started in QEMU, those for UEFI by firmware for their own kind of computer. Each archive for UEFI brought GRUB 2.12, from Ubuntu 24.04's packages, and showed the menu in its own `boot/grub/grub.cfg`. None was started on a computer with Secure Boot on.

---

## 🛠️ The Bootloader Injection Pipeline

The creation process adapts to existing environment contents or injects static fallback files in place before the filesystem is packed.

### 📁 1. Source Decompression
The pipeline extracts the uploaded source archive into a dedicated workspace folder on the host system filesystem.

### 💾 2. Bootloader Resolution & Asset Injection
The application looks for a boot file of the archive's own inside the workspace folder. What an image needs besides is put in from the application's own folder of boot files (`$BootloadersDir`):

* **MBR Boot**  
  Leverages a shared real-mode 16-bit bootstrap execution setup (`isolinux.bin` and `ldlinux.c32`) that functions natively across **x86** and **x86-64**.
* **GPT / UEFI Boot**  
  Uses the loader the archive brings. The folder holds a FAT image for each kind of computer, with a loader by the name its firmware looks for, but each of those loaders is an empty file. So from v4.4.9 no image is made of them:
  * `BOOTIA32.EFI`
  * `BOOTX64.EFI`
  * `BOOTARM.EFI`
  * `BOOTAA64.EFI`

  A blank FAT image is the UEFI half of a hybrid whose archive brings no loader.

### 🔄 3. In-Place Rectification
All asset placement calculations occur on the host system side directly within the local scratch directory. This updates the workspace structure entirely in place without altering global dependencies or relying on dangerous loop device mounts.

### 🔒 4. Sandboxed Compiling
The final `mkisofs` shell invocation runs inside a restricted **Bubblewrap** container namespace, which holds one folder, made for the one conversion, and no other of the user's or of the server's.

From v4.4.9 the image is made in that folder, beside the workspace folder, and both may be written. `mkisofs` writes where the image begins into the boot file as it makes the image, so a boot file it may only read gives an image that does not boot. A boot file the source archive holds as read only is given the permission `mkisofs` needs.

> [!NOTE]
> From v4.1.7 to v4.4.8 the workspace folder was read only, and neither an `.iso_MBR-Boot` image nor the hybrid `.iso_GPT-Boot` one booted.

### 📌 5. Placing The Image
The image is given its name in the session once `mkisofs`, and `isohybrid` where the image is a hybrid, have ended with a status of 0. What either leaves as it fails is removed, and error 13100 says so.

