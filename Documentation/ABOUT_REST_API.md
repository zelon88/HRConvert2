# 🛠️ HRConvert2 REST API Reference Manual

Welcome to the official developer reference manual for the **HRConvert2 REST API**. This document details how to programmatically interact with the core conversion engine without relying on the default browser graphical interfaces.

---

## 🛠️ Core Infrastructure Specifications

### Legal & Distribution
* **Intellectual Property:** HRConvert2 is Copyright © 2026 by Justin Grimes ([GitHub](https://www.github.com/zelon88)).
* **Licensing Model:** Protected under the strict terms of the **GNU GPLv3 Open-Source License**. Refer to the [Official License Portal](https://www.gnu.org/licenses/gpl-3.0.html) for distribution requirements.

### System Intent
This application provides a highly accessible, unauthenticated web interface enabling file conversions directly on a server infrastructure using any modern web browser.

| Metric | Minimum Operational Requirements |
| :--- | :--- |
| **Hardware** | See the application's README, where its requirements are kept & checked. |
| **Environment** | Debian Linux + Apache Web Server v2.4 + PHP v8.1 or greater |

> ⚙️ **Core Dependencies:** The authoritative list of dependencies is `Resources/Contract/depends.php` and nothing else. Run `php convertCore.php -v` to see what this installation has.

---

## 📂 1. File Sharing Operations

File sharing can be implemented entirely client-side by submitting a `download` POST request with the session's tokens. This returns the address of each file it names, which can be copied directly to the user's clipboard. Whoever holds an address can fetch the file until the file is removed.

---

## ⚙️ 2. The Core REST API

The engine supports inputs through explicit **POST** and **GET** requests.

### 🛑 Integration Requirements:
* **Target Endpoint**: All programmatic requests must be submitted directly to `convertCore.php`.
* **Payload Encoding**: All POST requests must be strictly encoded as `"multipart/form-data"`.
* **Sanitization Engine**: All API inputs are automatically sanitized by the core engine for special characters to prevent malicious or unintentional code injection. **As a result of sanitization, the target filename may change after upload.**

### 🔄 What Answers A Request:
* A request that asks for **no operation** is answered with a page: `convertGui1.php`, prompting for file uploads, or `convertGui2.php`, providing conversion options, where the address carries `showFiles`. The tokens do not choose the page. They say whose files it lists.
* A request that asks for **an operation** is answered in lines of text and never with a page. The first line is the document type.
* If `Token1` and `Token2` do not verify, or are not submitted, a page is drawn in a new session with a pair of its own. From v4.5.0 a request that works on files is refused with error 38 and does nothing. A signed in user's request goes on, because those files are the user's.
* *Note*: The included browser UIs make extensive use of JQuery + Ajax to submit requests & process responses. GUI files cannot handle direct API requests and will throw an error if they receive raw API requests.

### 🚀 Programmatic Execution Pipeline:
1. **Retrieve Session Tokens**: Submit a blank GET request to `convertCore.php` to fetch the active values of `Token1` and `Token2`.
2. **Upload Target Payload**: Submit a file upload along with `Token1` and `Token2` to `convertCore.php` via POST input.
3. **Execute Job Task**: Submit the uploaded filename, a new filename, a file extension, `Token1`, `Token2`, and a valid set of conversion options to `convertCore.php` via POST input.
4. **Read The Result**: The core returns the name of the file it created, or an error that can be checked against `ERROR_DESCRIPTIONS.txt`.
5. **Request A Download**: Submit a `download` request for the filename the core returned, along with `Token1` and `Token2`.
6. **Fetch The File**: The core returns the address of the file, from v4.5.0, on a line of its own. It is relative to the address of `convertCore.php` and stays valid until the deletion threshold set in `config.php`, after which the file is removed. Fetch it with a GET request.

Every request in steps 2, 3 and 5 carries both tokens. One without them is refused with error 38. A pair names one session for as long as its files are kept, from v4.5.0. Until then the server's midnight began an empty one for it.

Where every visitor must sign in, a request for an operation that signs nobody in is refused with error 40, from v4.5.0. See **Signing In** below.

---

## 📥 3. User Supplied GET Requests

GET inputs modify structural application flags. While some can be specified via POST requests, **GET inputs will always take precedence**.

| Parameter | Application Context | Supported Values & Functional Behavior |
| :--- | :--- | :--- |
| `noGui` | GUI Operation Modifying Flag | Displays minimal GUI elements. Removes header images and introduction text. Triggered by setting this input to **any value**. |
| `showFiles` | GUI State Override | Tells the system to display uploaded files (`convertGui2.php`). If not specified, defaults to the upload page (`convertGui1.php`). The files listed are those of the session whose tokens are supplied via POST along with this request. |
| `fileListOnly` | File List Refresh | Returns the list of uploaded files rather than a whole page. The interface uses it after an upload. The files listed are those of the session whose tokens are supplied via POST along with this request. |
| `gui` | UI Interface Selector | Selects the active UI theme. Theme must be installed to the UI folder and defined inside `config.php` (can be enabled/disabled via config). |
| `language` | Localization Engine | Sets the system language. Input must match an installed code inside the `--Supported Languages--` section of `config.php`. Uses **ISO 639-1** two-letter codes (Except Aramaic which utilizes **ISO 639-3** codes `'aii'` & `'arc'`). |
| `color` | Visual Palette Selector | Selects active UI color scheme. Input must map to a supported color scheme configuration defined inside `config.php`. |
| `sort` | File List Order | Two digits. The first is what the list is sorted by, `1` name, `2` size, `3` the time a file changed & `4` its type. The second is the direction, `1` ascending & `2` descending. `11` is the default. Ties are listed by name. Anything else lists by name & is logged as a warning. Every link an interface draws carries it. **GET only.** |

---

## 📤 4. User Supplied POST Requests

POST inputs are organized into distinct functional operational blocks based on processing cycles.

### 🔑 A. General Session Authentication
* `Token1` *(String)*
  * Used whenever a user intends to communicate with HRConvert2.
  * Provided via a hidden form field.
  * Must be stored & resubmitted with every subsequent request that is part of the same session.
  * *Value*: Match a hidden form field of the page possessing a `name` of `'Token1'`.
* `Token2` *(String)*
  * Used whenever a user intends to communicate with HRConvert2.
  * Provided via a hidden form field.
  * Must be stored & resubmitted with every subsequent request that is part of the same session.
  * *Value*: Match a hidden form field of the page possessing a `name` of `'Token2'`.

### 🔐 A2. Signing In
Where the administrator has turned accounts on, a caller may sign in and present its key with every request after, and where every visitor must sign in, it must. Every action is answered with one line of JSON under the key `SignIn`, after the doctype line that opens every reply: `{"SignIn":{"Outcome":"signed-in","Key":"<96 hexadecimal digits>","Life":30,"Interval":6}}`. `Key` is empty unless the outcome is `signed-in` or `exchanged`. Any action may also be answered `unavailable`. `ABOUT_AUTHENTICATION.txt` describes accounts.

| `SignInAction` | Sent with | Outcomes |
| --- | --- | --- |
| `signin` | `SignInUsername`, `SignInPassword` | `signed-in`, `credentials-wrong`, `too-many`, `unconfirmed`, `disabled` |
| `exchange` | `SignInKey`, & from v4.4.7 `SignInNonce` | `exchanged` with a new key, `signed-out` for a key that is unknown or over, `ended` for a key traded already. A trade asked again with the same key & `SignInNonce`, where no answer came, is answered with the same key while it lives & has not been traded. From v4.4.7 |
| `pass` | `SignInKey` | `pass`, with a pass for one upload as `Pass`, or `signed-out` for a key that signs nobody in. From v4.4.7 |
| `signout` | `SignInKey` | `signed-out` |
| `register` | `SignInUsername`, `SignInEmail`, `SignInPassword` | `registered-confirm`, `registered-unsent`, `registered-ready`, `registration-closed`, `too-many`, `username-invalid`, `email-invalid`, `password-short`, `username-taken` |
| `confirm` | `SignInUsername`, `SignInCode` | `confirmed`, `code-wrong`, `code-expired`, `too-many` |
| `resend` | `SignInUsername` | `resent`, `too-many`, whether or not the account exists |
| `recover` | `SignInUsername` | `recovery-sent`, `too-many`, whether or not the account exists |
| `reset` | `SignInUsername`, `SignInCode`, `SignInPassword` | `reset-done`, `code-wrong`, `code-expired`, `password-short`, `too-many` |
| `lifetime` | `SignInKey`, `SignInFileLifetime` | `lifetime-saved`, `signed-out` for a key that signs nobody in, `lifetime-invalid` for a lifetime not offered. From v4.2.3 |
| `page` | `SignInPage` | Draws `signin`, `register`, `confirm`, `recover` or `reset` as HTML |

* `SignInKey` *(String, 96 hexadecimal digits)*
  * **A signed in caller sends it with every request**, an upload and an operation alike. The newest key inside its life signs a request in, and so does the key before it for a short grace. A request without one is anonymous.
  * Trade it with `exchange` every `Interval` seconds and always use the newest. Presenting a key does not spend it, and trading one does. A key traded twice ends the sign in.
* `SignInNonce` *(String, 32 lower case hexadecimal digits)*, from v4.4.7. Make a new one at random for each trade and keep it until the trade is answered, because a trade asked again must carry the same one. A trade sent without one cannot be asked again.
* `SignInPass` *(String, 96 hexadecimal digits)*, from v4.4.7, as the action `pass` gives it.
  * Ask for one just before each upload, and send it with the upload beside `SignInKey`. An upload whose key no longer signs it in, because the caller traded its key while the upload was sent, is signed in by its pass where it began within `--Sign In Upload Pass Window--` seconds of the pass being given, 5 by default, however long it takes.
  * A pass is spent as its upload is judged. An upload that sends a pass and is signed in by neither it nor its key is refused with HTTP status 403 and answered `signed-out`, and nothing of it is kept.
* `SignInPassword` is sent as typed and is never sanitized. One longer than 1024 bytes is refused.
* `SignInFileLifetime` *(Integer, seconds)* is `0`, `3600`, `86400`, `604800` or `2592000`, from v4.2.3. The account keeps its files that long, and a file unchanged for longer is deleted, unless a workflow is running. `0` keeps them until they are deleted.

### 🗄️ B. General File Operations
* `file` *(Multipart file field, or `file[]` for several)*
  * An upload happens whenever a file is posted with valid tokens. No other input is needed to trigger it.
  * From v4.5.0 the reply answers each file in a line of its own, in the order they were sent. A file that was kept is answered with the name it was kept under, which is the next free one, such as `name_1.txt`, where the session holds a file of its name. One that was not is answered with a line of markup that says why. See **Lines Of Markup** below. An upload of which no file was kept ends with error 18.
  * An upload fails with error 18 when the listener refuses it, because the disk holding the session has `--Storage Reserve--` megabytes free or less, or would have once it was written, or because it would take a signed in user past `--User Storage Quota--`.
* `download` *(String or JSON Array)*
  * Used at any time to download user files or generate file URLs for sharing operations.
  * *Value*: A target name or string list of names to use for input files.
  * The reply names the address of each file, one to a line, from v4.5.0, such as `DATA/<two names of 18 characters, with a slash between them>/report%20one.pdf`. An address is relative to that of `convertCore.php`, and its last part is written as an address is.
  * A file that is gone, or could not be prepared, is named in a line of markup after them. Where no file could be, the reply ends with error 19.
  * The reply to a Stream Conversion names its file as the stream begins, and the file is in the session once the stream has ended, from v4.5.1. A download that names it before then is answered once it is there. One request waits so, for as long as `--Stream Duration Timeout--` allows, and any other is told there is no file.
* `filesToDelete` *(String or JSON Array)*
  * Used at any time to purge user files immediately from temporary hosting storage.
  * *Value*: A target name or string list of names to use for input files.

### 🔄 C. File Conversion Operations (Standard)
* `convertSelected` *(String or JSON Array)*
  * Used during standard File Conversions (excluding OCR & bulk archiving workflows).
  * *Value*: A target name or string list of names to use for input files.
* `extension` *(String)*
  * Used during standard File Conversions (excluding OCR & bulk archiving workflows).
  * *Value*: The target extension to use for the output file.
* `userconvertfilename` *(String)*
  * Used during standard File Conversions (excluding OCR & bulk archiving workflows).
  * *Value*: The custom filename string to use for the output file.
  * A name already in the session is given the next free one, such as `name_1`, & the reply names the file that was written.
* `conversionFamily` *(String, optional, from v4.2.8)*
  * Used during standard File Conversions (excluding OCR & bulk archiving workflows).
  * *Value*: The conversion family to convert with, such as `Document`, `Markup`, `Ebook`, `Image`, `SVG`, `Audio` or `Video`, as each menu of the interface sends its own.
  * Several families convert some pairs, & not equally well. docx to pptx is the Document family's & the Markup family's, & only Pandoc makes it.
  * A request that names none, or names a family that does not convert the pair, is converted by the first family whose pipeline does, & the second is warned of in the log.
* *The reply to a conversion* names each file written, one per line, among lines of markup, as every reply does.
  * A file that was not converted for a reason its user can act on is named in a line of markup, from v4.5.0. Where nothing was converted the reply ends with error 21, after those lines.
  * An infected file is removed from the session, unless `--User Virus Scanning--` is `TRUE`, and the others go on.

### 🏷️ C2. Lines Of Markup
A caller that reads only the lines that name a file, and passes by every line holding a tag, needs none of these. In each, `NAME` is the file's name, with `&`, quotes, `<`, `>` & `!` written as entities.
* `<hrc2-notice data-kind="second-choice" data-file="NAME" data-lacks="WORD"></hrc2-notice>`
  * A conversion's reply, from v4.4.9. Two pipelines convert the pair, the first failed on the file, and the second made it. It follows the names. `WORD` is what the file may lack, such as `animation`, and is empty where the pipeline names nothing.
* `<hrc2-notice data-kind="left-out" data-file="NAME" data-lacks=""></hrc2-notice>`
  * The reply to a download, a conversion or any other operation, from v4.5.0. The operation went on without the file, because it is no longer in the session or could not be used. It follows the names. Until v4.5.0 a file that was gone ended the whole request.
* `<hrc2-notice data-kind="KIND" data-file="NAME" data-limit="NUMBER"></hrc2-notice>`
  * From v4.5.0. `NUMBER` is the most there may be, and is empty where no number belongs to the reason. `KIND` is one of these, and a caller that meets another takes it as `failed`.

| `KIND` | The reply to | Why |
| :--- | :--- | :--- |
| `unsupported` | An upload | The file is of a type this server does not take. |
| `failed` | An upload | The file was not kept for another reason, which is in the server's log. |
| `infected` | An upload or a conversion | The scanner found the file infected. |
| `too-many` | A conversion | The file holds more pictures or pages than the `NUMBER` one conversion takes. |
| `too-large` | A conversion | The file takes more memory than an image is allowed. |
| `cut-short` | A fetch | The file is larger than the `NUMBER` of bytes this server fetches, and the first part of it was kept. |
| `no-sandbox-container` | Anything a tool was to do | From v4.5.1. This server is a container that can build no sandbox, so the tool was not run. `NAME` is no file's, but the number of each error the server's log has for it, with a comma and a space between two. Whoever runs the server starts the container as README.md says. |
| `no-sandbox` | Anything a tool was to do | The same on a server that is no container, whose administrator installs or repairs Bubblewrap. An upload that could not be scanned for it, an identification and a scan are answered with this line as well. A fetch says it in error 39. |

### 🖼️ D. Image Conversions
* `height` *(Integer)*
  * Used during Image Conversion jobs to override vertical sizing dimensions.
  * *Value*: Image height in total number of pixels. **Set to 0 to preserve the original image height.**
* `width` *(Integer)*
  * Used during Image Conversion jobs to override horizontal sizing dimensions.
  * *Value*: Image width in total number of pixels. **Set to 0 to preserve the original image width.**
* `rotate` *(Integer)*
  * Used during Image Conversion jobs to manipulate file spatial orientation.
  * *Value*: Number of degrees to rotate the target image clockwise. **Set to 0 to bypass rotation.**

### 🎵 E. Audio Conversions
* `bitrate` *(Integer)*
  * Used during Audio Conversion processing pipelines to define audio quality bandwidth constraints.
  * *Value*: Target bitrate to use for the output file. **Set to 0 to enable automatic bitrate detection.**

### 📦 F. Archive Operations (Excluding Conversions)
* `archive` *(String)*
  * The included interfaces send it with an archive request. It triggers nothing. `filesToArchive` does.
* `userfilename` *(String)*
  * Specifies output branding for target packages.
  * *Value*: The designated text name to apply to the generated output file.
  * A name already in the session is given the next free one, such as `name_1`, & the reply names the file that was written.
* `archextension` *(String)*
  * Defines packaging type compression envelopes.
  * *Value*: The explicit archive extension to use for the output file. It is one `--Supported Archive Formats--` in `config.php` lists that the Archiver pipeline writes.
* `filesToArchive` *(String or JSON Array)*
  * Selects specific items to pack inside the container matrix, and is what triggers an archive.
  * *Value*: A target name or structured string list of filenames to use for input files.

### 📂 F2. Extract Operations
* `filesToExtract` *(String or JSON Array)*, from v4.1.7.
  * The archives in the session to extract.
  * *Value*: A name or list of names of archives in the session.
  * Every file each archive holds is placed in the session, under its own name or the next free one, & the reply names every file placed, one per line.
  * An archive refused for a password, its size, its count of files or its format places nothing & is named in a warning. A request that placed nothing ends with error 32.

### ✏️ F3. Rename, Strip Metadata, Merge, Split & Preview Operations
* `filesToRename` *(String or JSON Array)* & `renamepattern` *(String, up to 64 characters)*
  * Renames each file from the pattern. `{name}` is its name without its extension, `{n}` its place in `filesToRename` counting from 1, & `{date}` the day it is renamed, as 2026-11-13. From v4.5.0 a character is one in every alphabet. Until then the 64 were bytes, so a pattern in Japanese held 21.
  * The extension is never changed, a taken name is given the next free one, & no file is ever written over. The reply names the name each file now has, one per line. A request that renamed nothing ends with error 33.
* `filesToStrip` *(String or JSON Array)*
  * Makes a copy of each file beside it without its metadata, named by `userfilename` or the file's own name, & the next free name when that is taken. The reply names every copy, one per line. A request that made nothing ends with error 34.
* `filesToMerge` *(String or JSON Array)*
  * Puts the PDFs named into one, in the order given, named by `userfilename` or `Merged`. The reply names it. A request that merged nothing ends with error 35.
* `filesToSplit` *(String or JSON Array)*
  * Makes a PDF of each page, `report-1.pdf`, `report-2.pdf` & so on, held to `--Maximum Extracted Files--` & `--Maximum Extracted Size--`. The reply names every page made. A request that made nothing ends with error 36.
* `filesToPreview` *(String or JSON Array)*, with `extension` & `method`, from v4.4.8
  * Blender draws a picture of each model beside it, named by `userfilename` or the model's own name, & the next free name when that is taken. `extension` is `jpg` or `webp`, `jpg` by default, & `method` is the renderer, `workbench` or `cycles`, `workbench` by default. The reply names every picture, one per line. A request that drew nothing ends with error 37.

### 🔍 G. Optical Character Recognition (OCR) Operations
* `pdfworkSelected` *(String or JSON Array)*
  * Targets documents for data scanning and textual processing layers.
  * *Value*: A target name or string list of names to use for input files. A file whose format `--Supported OCR Formats--` in `config.php` does not list is left out and named in a line of markup, and the rest are read.
* `userpdfconvertfilename` *(String)*
  * Names the extracted data file product.
  * *Value*: A designated custom name string to use for the output file.
  * A name already in the session is given the next free one, such as `name_1`, & the reply names the file that was written.
* `pdfextension` *(String)*
  * Controls text envelope generation formats.
  * *Value*: An explicit extension string to use for the final output document. It is `pdf`, or one `--Supported Document Output Formats--` in `config.php` lists.
* `method` *(Integer: 0, 1 or 2)*
  * Determines the method used for character extraction, as the page names them.
  * *Value = 1*: The simple method, which reads a PDF that holds its text, & cannot read a scan.
  * *Value = 2*: The advanced method, which reads each page of a scan as a picture, & is slower.
  * *Value = 0*, or none: The automatic choice, which is the simple method, & the advanced one where the simple one finds nothing but white space, from v4.4.9. Until then this said 0 was simple & 1 advanced, which the code never did.

### 🛡️ H. Virus Scanning Operations
* `scantype` *(String: 'clamav' | 'scancore' | 'all')*
  * Targets a specific isolated file for anti-malware verification.
  * *Value = 'clamav'*: Executes a malware scan utilizing the **ClamAV Virus Scanner**.
  * *Value = 'scancore'*: Executes a malware scan utilizing the **ScanCore Virus Scanner**.
  * *Value = 'all'*: Runs **every installed scanner**.
* `filesToScan` *(String or JSON Array)*
  * Sets targets for the anti-malware scanning engines, and is what triggers a scan.
  * *Value*: A target name or string list of names to use for input files.
  * The reply to a scan names nothing. What it found is in `User_Consolidated_Virus_Scan_Report.txt`, which it writes in the session. A file the scanner gave no verdict is said there to be one that was not scanned, and never one that is clean. An encrypted archive of a kind its scanner reads is said there to be one that was not scanned in full, and so, from v4.5.1, is one ScanCore scanned of any other kind HRConvert2 opens than a zip, a gzip and a tar. ABOUT_WORKFLOWS.txt says which kinds each reads, and how to have one read as a zip.
  * Requires `--User Virus Scanning--` in `config.php`. When it is off, the reply is the sentence *Scanning files is disabled on this server.* from v4.5.0. Until then it was empty.

> ℹ️ The interface's scan buttons post `scantype` and `filesToScan` and nothing else. To scan every file, name every file. The button names `clamscanbutton`, `scancorebutton` and `scanallbutton` are not read by the core.

### 🌐 I. Remote File Operations
* `userURLDownload` *(String)*
  * Fetches a file from a remote address into the session. Requires `--Allow User URL Download--` in `config.php`.
  * *Value*: The address. It is read as an address rather than sanitized as a filename, and every check a stream address receives is applied before anything is fetched.
  * From v4.5.0 the reply is the name of the file, on a line of its own, or error 39 with the reason. A file larger than `--URL Download Maximum Bytes--` is cut there, and a line of markup says so. Until then the reply was a sentence and a whole page.
* `streamBaseURL` *(String)*
  * Used during Stream Conversions to resolve relative playlist entries.
  * *Value*: The base address. It is rebuilt from its parsed parts at the point of use.

### 🔎 J. File Identification Operations
* `filesToIdentify` *(String or JSON Array)*
  * Identifies files, and is what triggers it. Identifying changes no file. Each one is hashed, and the tools installed say what it holds.
  * *Value*: A target name or string list of names to use for input files. A name the session does not hold is skipped and logged.
  * Requires `--User File Identification--` in `config.php`. When it is off, the reply is the sentence *Identifying files is disabled on this server.*
* `identifyreport` *(String: '0' | '1')*
  * *Value = '1'*: Also writes a text report of every file identified into the session.
  * Anything else writes no report, and the reply alone describes the files.
* `identifyfilename` *(String)*
  * The report's name, without its extension. A report is always `txt`. `User_Identify_Report` is used when it is empty.
  * A name already in the session is given the next free one, such as `name_1`, & the reply names the file that was written.

> ℹ️ The reply is one line of JSON after the doctype line that opens every reply: `{"Identify":{"Complete":true,"Errors":false,"Report":"","Records":[...]}}`. `Complete` is false when no file was identified, or a report was asked for and not written, and error 31 follows the JSON. `Errors` is true when anything was skipped or failed. `Report` names the report written, or is empty. Each record holds `Name`, `Size`, `SizeText`, `Modified`, `Description`, `MimeType`, `Charset`, `ExtensionMatches` (`yes`, `no` or `unknown`), `ExpectedExtensions`, `SHA256`, `SHA1`, `MD5`, `Details` and `Notes`, and where they apply `Text`, `Image`, `Media`, `Pdf` and `Archive`. `ABOUT_REST_API.txt` describes each one. Every character that means something in HTML is escaped, and so is the exclamation mark, so nothing a file carries can spell the error tag.

### 🧭 K. Workflow Operations
Every reply is one line of JSON under the key `Workflow`, after the doctype line that opens every reply. A server with `--Enable Workflows--` off, or without the Workflow Core, answers every one of them with `{"Workflow":{"Available":false}}` and says why only in its log. `ABOUT_WORKFLOWS.txt` describes the format, the operations and how a workflow runs.
* `workflowLibrary` *(1)*
  * Lists the workflows this session may run, each with `Id`, `Name`, `Description`, `Steps`, `AcceptsAll` and `Accepts`, the extensions its first step reads, `NeedsSelection`, which is `false` when a Select step finds files of its own, and `Deletes`, which is `true` when a step deletes files, so a page asks before it runs the workflow. From v4.2.2 each carries `Descriptions`, a list of `Language` and `Text` an administrator wrote, in the order written. A page shows the one in its language, or else the first, or else `Description`.
* `workflowRun` *(String)* with `workflowFiles[]` *(one for each file)*
  * Starts the workflow with that identifier on those files, in that order, and returns as soon as its worker starts: `{"Workflow":{"Started":true,"JobId":"...","Reason":""}}`.
  * A run that does not start says why in `Reason`, asked in this order: `disabled`, `unknown`, `busy`, `files`, `nothing`, `server` or `start`.
* `workflowStatus` *(1)*
  * Reports this session's workflow. `State` is `none`, `starting`, `running`, `finished`, `stopped`, `failed` or `interrupted`, with the step, the file, every file it made and the reason it ended.
  * From v4.2.3 `Suspicious` names every file a step found suspicious, and the workflow went on. Each step's `Kept` counts the files it passed on unchanged, which are not in `Produced`.
  * From v4.2.3 `Incomplete` names every file a step could not scan in full, such as a zip holding an encrypted member, and the workflow went on. Such a file is not known to be clean. It is not the `Reason` `incomplete`. From v4.5.1 an encrypted archive ClamAV met is named there as well, where it is of a kind ClamAV reads, and so is an archive ScanCore met of any other kind HRConvert2 opens than a zip, a gzip and a tar. Until then each but a bzip2 was called clean.
  * From v4.5.1 `NotScanned` names every file no scanner gave an answer on. The next step is not given it.
  * From v4.5.1 `Infected` names every file a step found infected. `State` is then `failed` and `Reason` `threat`, and no later step ran.
  * From v4.5.1 `RefusedAs` holds the number of each error a step was refused with because this server could build no sandbox, and `InContainer` whether it is a container, which decides what puts it right, as the two notices above do.
  * While it is `starting` or `running`, `Document` holds the workflow in canonical form, so a page loaded again can draw what is running. It is empty once the workflow has ended.
  * **An ended workflow is reported once.** The request that reads it removes it, so the session may start another.
* `workflowStop` *(1)*
  * Asks the running workflow to stop before its next operation. `Stop` is `stopping`, `cleared` or `none`. Read `workflowStatus` until it says `stopped`.
* `workflowDocument` *(String)* with `workflowFiles[]` *(one for each file)*
  * Starts a workflow a page built, sent as its JSON text, and replies as `workflowRun` does. It is checked exactly as a library's workflow is and held to every limit. `Reason` may also be `builder`, when the builder is off, or `invalid`, with `Problems` naming everything to fix in the server's words, which are English. From v4.2.1 a choice this server does not offer, such as a format no installed tool writes, is `invalid` too.
* `workflowPreview` *(String)* with `workflowFiles[]` *(one for each file)*
  * Names the files each step of that workflow would take were it run now on those files, and runs nothing, takes no budget and keeps nothing: `{"Workflow":{"Previewed":true,"Reason":"","Steps":[{"Operation":"Convert","From":["selection"],"Known":true,"Takes":["notes.docx"],"Keeps":["alpha.pdf"],"LeftOut":1,"Unknown":[],"Consumes":"","Passes":false}]}}`.
  * `Reason` is what a run would be refused for now, `files` or `nothing`, and is empty when it would start. A preview that is not made says `disabled`, `unknown` or `files`. A step taking what an operation makes is not `Known` until it runs, and `Unknown` names those references. `Consumes` is `deleted` for a step that deletes what it takes. From v4.2.3 `Keeps` names the files a step would pass on unchanged, such as a pdf a conversion to pdf is handed, and they are not in `Takes`. From v4.5.1 `Passes` is `true` for a step that hands on the files it took and not what it made, as a Scan does.
* `workflowPreviewDocument` *(String)* with `workflowFiles[]` *(one for each file)*
  * Previews a workflow a page built, sent as its JSON text, and replies as `workflowPreview` does, with `builder` and `invalid` as `workflowDocument` gives them. A request naming a preview and a run is answered as the preview and runs nothing.
* `workflowOperations` *(1)*
  * Describes what a page's builder may build from: `Builder`, `ImportExport`, `MaxSteps`, `MaxFiles`, the `Operations` this server has on, each with its `Modes`, its `Options` and `Consumes`, which is `deleted` for Delete, `renamed` for Rename & empty otherwise, and, from v4.5.1, `Passes`, which is `true` for Scan, whose next step takes the files it passed and not its report, and the `Kinds` a filter may name. An option whose choices are sorted by kind of file carries `Groups`, a list of `Name` & `Choices`. From v4.2.1 an option's `Choices` are only those this server offers. `Operations` and `Kinds` are empty unless the builder is on. From v4.2.2 `Stage` is `true` where the request is signed in to an administrator's account, and a page then offers to stage what its builder holds.
* `workflowCheck` *(String)*
  * Checks a workflow sent as JSON text, and runs and keeps nothing: `Allowed`, `Valid`, `Usable`, `Problems`, and the workflow in canonical form as `Document`, with the `FileName` an export saves it under.
* `workflowExport` *(String)*
  * Gives a workflow from the library as a `Document` in canonical form, with its `FileName`. Only a workflow this session is offered is `Found`.
* `workflowCheck` and `workflowExport` are `Allowed` when the builder or import and export is on. `ABOUT_WORKFLOWS.txt` describes the canonical form.
* `workflowStage` *(String)* with `workflowStageDescriptions` *(String)*
  * From v4.2.2. Stages a workflow sent as JSON text, and what describes it, a JSON object keyed by language code, for root to install for every user: `{"Workflow":{"Available":true,"Allowed":true,"Staged":true,"Id":"My-workflow","Command":"sudo php convertCore.php --workflow --install-staged=My-workflow","Replaces":""}}`.
  * `Allowed` is `true` only for a request signed in to an account whose role is admin, where the builder and import and export are on. A workflow that is not staged says why in `Reason`: `invalid` or `descriptions`, with `Problems`, or `server`. `Id` is the identifier of the library's workflow of the same name, or else the one the name gives it. `Replaces` names the workflow the install takes the place of. No path is ever given. `ABOUT_WORKFLOWS.txt` describes staging.

> ℹ️ Every character that means something in HTML is escaped in every reply, and so is the exclamation mark.
