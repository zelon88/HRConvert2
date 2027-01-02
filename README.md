<p align="center">
  <img src="UI/Default/Resources/Image/convert-banner.png" alt="HRConvert2" width="560"/>
</p>

<p align="center">
  <strong>Convert almost anything, on your own server.</strong><br>
  A self-hosted file converter, built for the public internet.
</p>

<p align="center">
  <strong>530+ formats</strong> · <strong>26 languages</strong> · <strong>Docker image for amd64 and arm64</strong><br>
  <strong><a href="#-workflows-that-save-the-clicking">multi-step workflows</a></strong> · <strong><a href="#-optional-accounts-still-no-cookies">optional accounts</a></strong> · <strong>no cookies, database or analytics</strong>
</p>

<p align="center">
  <a href="#-quick-start"><strong>Get Started</strong></a> ·
  <a href="https://hub.docker.com/r/zelon88/hrconvert2">Docker Image</a> ·
  <a href="Documentation">Documentation</a> ·
  <a href="Documentation/SECURITY.md">Security Policy</a>
</p>

<p align="center">
  <img src="Documentation/Screenshots/v4-themes.png" alt="The file list in the blue, dark and green colour schemes, the last one in Arabic, each with its bar of controls at the top" width="100%"/>
  <br><sub>Seven colour schemes, two interfaces and 26 languages, with right-to-left layouts where a language needs one.</sub>
</p>

---

## 🔒 Why HRConvert2?

Free online converters are paid for with your files. Upload a contract, a medical scan or a client's CAD drawing and it now sits on a stranger's server, next to an ad network.

**HRConvert2 gives you the same convenience with none of that.** Drag a file in, pick a format, download the result. The conversion happens on hardware you control, your visitors need no account, and their files are deleted on a schedule you set.

| Promise | What it means |
| :--- | :--- |
| 🏠 **No analytics or telemetry** | HRConvert2 uses no cookies, no database, no CDN, no analytics and no telemetry. |
| 👤 **No cookies, no account needed** | Each visitor gets an isolated folder nobody else can see. Optional accounts, off by default, let a user keep files of their own, still without a cookie. |
| 🗑️ **Files expire** | Uploads and results are deleted automatically after an age you choose, unless a signed-in user keeps them. |
| 🧱 **Sandboxed converters** | HRConvert2 runs its file converters inside a bubblewrap sandbox. A server or a container that cannot build the sandbox refuses every conversion and scan that runs a tool, and says why. In Docker, start the container with the two `--security-opt` options the [Quick Start](#-docker) gives so it can build the sandbox. |
| 🌍 **Built for strangers** | Designed to be put on the public internet and attacked, and documented that way. |

---

## ✨ How It Works

<table>
<tr>
<td width="42%" valign="top">
  <img src="Documentation/Screenshots/v4-convert.png" alt="The file list: a box beside each file, the ticked ones numbered in the order they were ticked, and a photo's conversion panel open" width="100%"/>
</td>
<td valign="top">

1. **Drop files in.** Any number, any mix of types. Archives, photos, documents, 3D models, video.
2. **Choose what to do with each one.** Convert, compress, extract, run OCR, identify, virus scan, strip metadata, merge or split PDFs, draw a picture of a 3D model, rename, share or delete. Only the options that make sense for that file, and that your server has the tools for, appear.
3. **Do it to many at once.** Tick several files to convert or archive them together, or hand them to a **[workflow](#-workflows-that-save-the-clicking)** that runs several steps in a row.
4. **Download the result and walk away.** Files expire on their own, unless you signed in to keep them.

</td>
</tr>
</table>

A conversion travels this path, on a server that can build the sandbox:

```mermaid
flowchart LR
    A["Browser<br/>no cookie"] -->|upload| B["HRConvert2"]
    B --> C["Pipeline<br/>image, video, document, 3D ..."]
    C --> E
    subgraph S["bubblewrap sandbox"]
        E["ImageMagick, FFmpeg,<br/>LibreOffice, OpenSCAD ..."]
    end
```

The result comes back the same way, and expires on the schedule you set.

---

## 🔗 Workflows That Save the Clicking

A **workflow** is a list of steps, each one something you could already do with a button. *Convert every document to PDF, then put the PDFs in one zip* is a workflow of two steps. Start it once and it does every step. Each step runs the same code as its button, under the same limits, so a workflow can do nothing a visitor could not already do by hand.

<p align="center">
  <img src="Documentation/Screenshots/v4-workflows.png" alt="The Workflows panel: a tab for each operation, two step boxes reading Convert to pdf and Archive to zip, and a preview naming the files each step would take, with the photo left out of the first" width="600"/>
</p>

- **📚 Start from the library.** Seven ship with HRConvert2, from *Scan every file* to *Documents to PDF, in one zip*. An administrator stages their own for every user from the page, with a description in each language, and root installs it with one command.
- **🗂️ Build your own, no code.** Add a step for any operation, from Convert to Delete. Each step takes the files you ticked or what an earlier step made, filtered by kind, name, extension or size.
- **👀 Preview before it runs.** See which files each step would take. A workflow that deletes files names them and asks first.
- **🏃 Let it run.** Each workflow gets a background process of its own, so no web request's time limit cuts it short. A status panel shows the step, the file and the progress. Stop ends the run before its next step, and reloading the page picks it up again.
- **📤 Share it as a file.** Export a workflow to a small JSON file and import it on any HRConvert2 server that allows importing and has the operations it uses. It carries the steps, never your files, sessions or paths.
- **✅ Yours to limit.** The server checks every workflow, whoever built it, before its first step. You cap the steps, the files, the runtime and how many run at the same time, or switch the builder off.

<details>
<summary><strong>What a workflow file looks like</strong></summary>

```json
{
  "Format": "HRProprietary Workflow",
  "Version": 1,
  "Name": "Documents to PDF, in one zip",
  "Description": "Converts every selected document, spreadsheet & presentation to PDF, then puts the PDFs in one zip archive.",
  "Steps": [
    { "Operation": "Convert",
      "Filter": { "Types": ["Document", "Spreadsheet", "Presentation"] },
      "Options": { "Extension": "pdf" } },
    { "Operation": "Archive", "Mode": "together",
      "Options": { "Extension": "zip", "Filename": "Documents" } }
  ]
}
```

</details>

See [ABOUT_WORKFLOWS](Documentation/ABOUT_WORKFLOWS.txt) for the format, the libraries and every limit.

---

## 👤 Optional Accounts, Still No Cookies

Accounts are **off by default**, and an installation that leaves them off works exactly as it always has. Turn them on and your users can sign in and keep their files between visits.

<p align="center">
  <img src="Documentation/Screenshots/v4-accounts.png" alt="The sign-in page, and beside it a page signed in, with the user's name at the end of the bar opening a panel that offers Sign out and Delete my files" width="100%"/>
</p>

- **🍪 No cookie, ever.** A signed-in page keeps a short-lived key in its own memory and the tab's `window.name`, never in a cookie, site storage, a URL or a log. The page trades it for a new one every few seconds. A stolen copy soon expires, and since each key can be traded only once, trading it signs out both the thief and the user. Close the tab and you are signed out.
- **🗄️ No database.** Accounts are files outside the web root, named by hashes, so a listing shows no username or email address. Passwords are hashed with Argon2id where PHP has it, and only a hash of each key is kept.
- **📁 Files that stay.** A signed-in user's uploads go to a private folder that automatic expiry never touches, up to a quota you set. A workflow they start works on their files.
- **🚦 Guessing goes nowhere.** Failed attempts are limited for each network address and each account. A wrong username is refused exactly like a wrong password, and takes just as long.
- **📧 Codes, not links.** Confirming an email address and recovering a password use a short emailed code, handed to your server's own mail system. HRConvert2 connects to no mail service itself. No mail system? Make accounts and reset passwords from the terminal.
- **🚪 You decide who comes in.** Turned on, anyone may register, and visitors who do not sign in work as before. Close registration and make every account yourself, or require everyone to sign in.

```mermaid
%%{init: {"sequence": {"mirrorActors": false}}}%%
sequenceDiagram
    participant T as Your browser tab
    participant H as HRConvert2
    T->>H: Sign in
    H-->>T: A key that lives 30 s
    loop Every 6 s, by default
        T->>H: Trade the key
        H-->>T: A new key
    end
    Note over T,H: Kept in the tab, never in a cookie
```

Serve HRConvert2 over HTTPS, then turn accounts on with `sudo php convertCore.php --config`, under **Enable Authentication**. [ABOUT_AUTHENTICATION](Documentation/ABOUT_AUTHENTICATION.txt) says what accounts defend against, and what they do not.

---

## ⚡ Quick Start

### 🧩 Install on Debian or Ubuntu
```bash
sudo git clone https://github.com/zelon88/HRConvert2 /opt/HRConvert2
sudo bash /opt/HRConvert2/Documentation/Build/hrconvert2-setup.sh
```

Two commands. Clone where only root can change it, such as `/opt`, because root will not install a tree another account could change. The installer pulls every dependency, creates the storage, sets up the AppArmor profile, PHP and the systemd units, installs HRConvert2 beside its storage, outside the web root, puts in the web root only what a browser needs, then tells you exactly what is working. Add `-y` to skip the confirmations.

Then open `http://your-server/HRProprietary/HRConvert2/convertCore.php` and start converting.

### 🐳 Docker
```bash
docker run -d -p 8080:80 \
  --security-opt seccomp=unconfined --security-opt apparmor=unconfined \
  -v hrconvert2-data:/DATA/HRConvert2 zelon88/hrconvert2
```

The two `--security-opt` options let the container build the sandbox HRConvert2 runs its converters in, which Docker's own filters refuse. They take two of Docker's protections off this one container: its filter on the calls a program may make to the host's kernel, and its AppArmor profile. Docker's cover over `/proc` and `/sys` stays, and the options give the container no capability. Without them the container cannot build the sandbox, so every conversion and scan that runs a tool is refused, and the page, the log and `-v` each say why and how to start the container. No process that converts or serves a user's file holds a capability. Run `php convertCore.php -v` inside the container to confirm the sandbox works.

**On an Ubuntu host, 24.04 or later,** the host refuses the sandbox as well, whatever the options, until it is told to allow it. Run this once on the host, as root, and give the container `--security-opt apparmor=hrconvert2-docker` in place of `apparmor=unconfined`:

```bash
cat > /etc/apparmor.d/hrconvert2-docker <<'END'
abi <abi/4.0>,
include <tunables/global>
profile hrconvert2-docker flags=(unconfined) {
  userns,
}
END
apparmor_parser -r /etc/apparmor.d/hrconvert2-docker
```

The named volume keeps everything of yours when you replace the container to update: your settings, sessions, accounts and their files, installed workflows and the install secret. A setting the new release adds is added at its default. A list you changed goes back to the new release's, as an update on a server does, and the container's log names it.

**Before v4.5.1 a replaced container lost its settings,** and came up without accounts and open to anyone. If you ever replaced one, check that `config.php` holds what you set. [DOCKER_BUILD_INSTRUCTIONS](Documentation/DOCKER_BUILD_INSTRUCTIONS.txt) says where your own is kept and how to put it back.

**A volume an older image filled keeps its own `--Require Sandbox On Docker--`,** which is `FALSE` unless you changed it. A container on it that cannot build the sandbox still runs some tools without one, which compromises the host's security. Start it with the two options above and set that setting to `TRUE`, as [INSTALLATION_INSTRUCTIONS](Documentation/INSTALLATION_INSTRUCTIONS.txt) says under *UPDATING*.

The image is built on Debian 12, whose Blender is older than HRConvert2 accepts, so the image draws no model previews and converts none of the formats only Blender reads.

### 🩺 When Something Is Wrong
```bash
cd /var/www/html/HRProprietary/HRConvert2
sudo php convertCore.php -v     # Check every component & say what is wrong
sudo php convertCore.php -fp    # Repair permissions & the web server setup
```

**If the sandbox failed,** conversions and scans are refused until it can be built, and `-v` names the errors they are refused with. In Docker, start the container again as the [Quick Start](#-docker) says, because nothing inside a container can change that. On a server, install or repair Bubblewrap:

```bash
sudo php convertCore.php --setup --install-depends    # Install Bubblewrap, & the copy of it a restricting kernel needs
sudo php convertCore.php -fp                          # Install the AppArmor profile that copy runs under
sudo php convertCore.php -v                           # Confirm the sandbox works
```

`-fp` and `-v` name what still stops it. [INSTALLATION_INSTRUCTIONS](Documentation/INSTALLATION_INSTRUCTIONS.txt) says more, under *When something is wrong*.

---

## 📦 530+ Formats

| Category | Examples |
| :--- | :--- |
| **Documents** | doc, docx, odt, rtf, txt, pdf, WordPerfect wpd, Apple pages |
| **Spreadsheets** | xls, xlsx, xlsm, ods, csv, to pdf |
| **Presentations** | ppt, pptx, odp |
| **Images** | jpg, png, gif, webp, heic, avif, jxl, psd, tga, ico, tiff, exr, camera raw cr2, nef, arw & dng |
| **Video** | mp4, mkv, avi, mov, webm, flv, and 50+ more |
| **Audio** | mp3, flac, aac, wav, opus, wma, the sound of a video, and 30+ more |
| **Subtitles** | srt, vtt, ass, sub, sbv, ttml, and more |
| **E-Books** | epub, mobi, azw, azw3, azw4, htmlz |
| **Archives** | zip, rar, 7z, tar, gz, bz2, xz, cab, arj, deb, rpm |
| **Extract** | Every file an archive holds, placed beside it, within the size & count limits you set |
| **3D Models** | obj, fbx, gltf, glb, stl, ply, off, 3ds, x3d, wrl & dxf, into obj, fbx, gltf, glb, stl, ply, off, 3ds, x3d, dxf, Blender's blend, collada, 3mf & x, keeping animation between glb, gltf & fbx. OpenSCAD sources too |
| **Drawings & Vectors** | dxf, dia, vdx, svg, ai, emf, CorelDRAW cdr, Visio vsd |
| **Tracing** | Trace a logo, a signature or a scanned drawing into svg, dxf, pdf or eps outlines |
| **Data Files** | json, yaml, toml, xml & csv, into one another |
| **LaTeX** | Typeset a tex document into a pdf |
| **Markup** | md, rst, adoc, jira, textile, org, mediawiki, typst, docx, epub, ipynb, and more, into one another |
| **Email** | Outlook msg into eml or mbox |
| **Graphs** | Draw a Graphviz gv graph as svg, png, pdf, jpg, gif, webp, eps or ps |
| **Bootable Disk Images** | ISOs that boot by BIOS from a CD, and hybrids that also boot from a USB disk |
| **OCR** | Extract text from images and PDFs |
| **Identify** | Size, type, character set & hashes of any file, and whether its name matches what it holds |
| **Strip Metadata** | A copy of a photo, PDF, office document, ebook, song or video without its authors, places, dates or the software that made it |
| **Merge & Split PDFs** | Put several PDFs into one, or make a PDF of each page |
| **Model Previews** | A picture of a 3D model, as jpg or webp, drawn by Blender with Workbench or Cycles |
| **Rename & Delete** | Rename one file or every selected file from a pattern, keeping each extension, or delete a selection |
| **Workflows** | Any of the above, chained into one run. See [Workflows](#-workflows-that-save-the-clicking). |
| **Live Streams** | Capture and convert m3u8 playlists |
| **Remote Files** | Fetch a file from a URL. Off by default. |

---

## 🛡️ Security You Can Read

HRConvert2 assumes every tool that parses a hostile file can be exploited. So the sandbox is the security boundary, and everything else is a layer on top of it.

- **🧱 Sandboxed converters.** HRConvert2 runs its file converters inside a bubblewrap sandbox. A server or a container that cannot build the sandbox refuses every conversion and scan that runs a tool, and says why. In Docker, start the container with the two `--security-opt` options the [Quick Start](#-docker) gives so it can build the sandbox. `--Require Sandbox--`, or `--Require Sandbox On Docker--` in a container, decides that, and both ship TRUE. Turning one off compromises the host's security: a file crafted to take over a converter then runs with everything the application can reach, every user's files, its settings and data, and the network. Most converters are refused without a sandbox even then.
- **🧼 Hostile inputs disarmed.** OpenSCAD sources are rewritten before they render. Archives are listed before they are opened & measured while they are extracted, & their links are pruned before they reach anything. Stream URLs are inspected before FFmpeg sees them. Every model but an fbx, an x3d, a wrl or a dxf is judged by a gate program for its format before the reader that converts it opens it. From v4.4.8 Blender reads those four with no gate program, inside the sandbox. A model is converted in a folder of its own. Fetched files are checked before they are placed.
- **📋 A supply chain you can check.** Every dependency is declared in one manifest, many with a minimum version and some with a maximum. Every pipeline carries a record for each dependency it uses, which says whether it has been audited and approved yet, and an approval expires every year. Where a distribution's package is too old, or carries more than HRConvert2 should run, HRConvert2 builds its own, pinned by commit or checksum: Assimp with three reviewed importers, 7-Zip, ImageMagick and FFmpeg.
- **🏆 Reports are welcome and credited.** Every advisory is accepted, and every reporter is credited publicly once the fix ships. Two were credited in v4.0.0. See the [Security Policy](Documentation/SECURITY.md).
- **🔍 Checked by machine as well as by hand.** Two independent linters, in Python and Bash, check every change, and each check is proven against faults planted on purpose. Every error the application can raise is documented with its cause and its fix.
- **🔑 No guessable secrets.** Sessions derive from a per-install secret, and updates need shell access.
- **🔐 Accounts that resist theft.** The accounts folder holds only hashes of passwords and keys, so a stolen copy signs nobody in. Over HTTPS, in any current browser, no other site can plant a key in a tab or read one from it.

---

## 🌐 26 Languages

Visitors switch language from the page. Nothing to install.

<p align="center">
English · Français · Español · 中文 · हिन्दी · العربية · Русский · Українська · বাংলা<br>
Deutsch · 한국어 · Italiano · Português · Tiếng Việt · Türkçe · 日本語 · Bahasa Indonesia<br>
Polski · Nederlands · Kiswahili · မြန်မာ · اردو · فارسی · עברית · ܣܘܪܝܝܐ · ܐܪܡܝܐ
</p>

Arabic, Hebrew, Persian, Urdu and both Syriac script languages get proper right-to-left layouts. A new language is one folder, with no change to the core.

---

## 🚀 Built for Administrators

- **🧩 Built on the HRProprietary Engine.** HRConvert2 is a thin application on a reusable engine. The engine provides sandboxing, dependency management, self-repairing configuration, resource budgets, workflows, accounts and data protection. Every conversion, scan and file operation is a version-pinned **pipeline** you can inspect with `--pipeline`.
- **🔎 Honest about your server.** Each pipeline declares the tools it cannot run without, and a page offers only what your server has the tools for. `-v` names every pipeline it cannot offer, and what it is missing.
- **⚙️ Resource-aware.** Optional processor and memory budgets keep a busy server responsive, and runaway conversions are stopped. Storage can span several disks, round-robin, least-active or as a standby, and work stops before any of them fills. A missing budget never stops a conversion.
- **🔄 Updates that roll back.** `php convertCore.php -u` stages a release, swaps it in, and validates it. If the new version can't run, it rolls back on its own. Your settings are kept. A list you changed goes back to the new release's, and the update names it. It's off until you turn on `--Enable Automatic Updates--`.
- **🎨 Yours to brand.** Each interface and each language is a folder. Fork one, restyle it, and lock your visitors' choices in `config.php`.

Everything is manageable from the terminal, as root:

```bash
php convertCore.php -v                              # Check every component, dependency & feature
php convertCore.php --status                        # System state & the listener
php convertCore.php --config                        # Interactive configuration
php convertCore.php --config --repair               # Add any setting the configuration is missing
php convertCore.php --setup --check-depends         # Audit every dependency
php convertCore.php --pipeline --verify             # Confirm every pipeline loaded
php convertCore.php --workflow --list               # List workflows, & why any is not offered
php convertCore.php --workflow --install=FILE       # Check a workflow & offer it to every user
php convertCore.php --workflow --install-staged=ID  # Install a workflow an admin staged from the page
php convertCore.php --workflow --discard-staged=ID  # Turn a staged workflow down & install nothing
php convertCore.php --workflow --export=ID          # Print a workflow as a file a page can import
php convertCore.php --account --list                # List accounts, roles & last sign-ins
php convertCore.php --account --add NAME EMAIL      # Make an account & show its password once
php convertCore.php --account --password NAME       # Give an account a new password & show it once
php convertCore.php -u=latest                       # Update to the newest release, once updates are on
php convertCore.php -c                              # Clean every expired session now
```

Every command exits with a status a script can act on. See the [full command reference](Documentation/ABOUT_COMMAND_LINE_ARGUMENTS.txt).

---

## 🧾 Requirements

| | Minimum |
| :--- | :--- |
| **OS** | Debian or Ubuntu Linux |
| **Web server** | Apache 2.4 |
| **PHP** | 8.1 or later |
| **Hardware** | HRConvert2 is developed and tested on x86_64, on Ubuntu 24.04. |
| **Docker image** | Built for linux/amd64 and linux/arm64. |
| **Sandbox** | Bubblewrap |
| **3D scenes & model previews** | Blender 4.0, which Ubuntu 24.04 carries. Debian 12's and Ubuntu 22.04's are older, and refused. |
| **Email** | Optional. A local mail system, for confirming email addresses and recovering passwords. HRConvert2 installs none. |

The installer handles every dependency. The authoritative list is the manifest, in two halves: [the Engine's](Resources/Engine/depends.php) and [HRConvert2's](Resources/Contract/depends.php).

---

## 🤝 Contributing

- **🌍 Translations.** Add a folder.
- **🎨 Interfaces.** Fork a UI folder and make it yours.
- **🔗 Workflows.** Export one you are proud of and share the file.
- **🐛 Bug reports.** Include the steps that reproduce it and the output of `php convertCore.php -v`.
- **🔐 Security reports.** Report them privately from the **Security** tab, never in an issue. Every report is accepted, and every reporter is credited once the fix ships. See the [Security Policy](Documentation/SECURITY.md).

---

## 📜 License

[GNU General Public License v3.0](Documentation/LICENSE). Free to use, free to modify, free to self-host. If you improve it, send it back.

<p align="center">
  <sub>Built by <a href="https://github.com/zelon88">@zelon88</a> for people who would rather not hand their files to strangers.</sub>
</p>
