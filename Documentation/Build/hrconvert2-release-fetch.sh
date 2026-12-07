#!/bin/bash
# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRConvert2, Copyright on 11/16/2026 by Justin Grimes, www.github.com/zelon88
# /
# / License Information ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / File Information ...
# / v5.1.0.
# / Fetches one program a project publishes as a release binary, checks it & installs it beneath one prefix.
# /
# / Resources/Contract/depends.php names this script as the Fallback of every entry whose own copy is the
# / project's own release binary rather than a build from source. Those are Dasel, yq, Pandoc, Resvg & Calibre.
# / Dependency Core runs it where the package manager's copy is missing or outside the window the entry
# / declares, & hands it three values, exactly as it hands them to build-7zip.sh.
# /   DEPENDENCY_PREFIX   The folder to install into. The program goes to bin/<program> beneath it.
# /   DEPENDENCY_VERSION  The release to fetch, such as 3.11.2.
# /   DEPENDENCY_SHA256   The SHA-256 of that release's file for this architecture.
# / The entry gives the program's name, the address of the file with {version} where the version goes,
# / & the path of the program inside the file when the file is an archive rather than the program. An
# / archive is a tar.gz or tgz, or a tar.xz or txz from v5.1.0.
# / Nothing is fetched without all of them, & a file whose checksum differs is never unpacked or installed.
# / A fourth argument, tree, installs the whole archive, from v5.1.0, for a program that runs only from
# / the folder its release unpacks into, as Calibre does. The archive goes to tree/ beneath the prefix, &
# / bin/<program> is a script that starts the program it names inside, wherever the prefix is renamed to.
# / No member may be absolute or climb out with .., each link inside is replaced by a copy of what it
# / names, & one that leads out of the tree refuses the install, because Dependency Core trusts a build
# / only where it holds no link. A device, a pipe or a socket refuses it too. Every file is made root's
# / to change & everybody's to read.
# / Dependency Core asks what was installed for its version before it is put in service.
# / A host that cannot reach the project's release may be handed the file instead, by its absolute path, as DEPENDENCY_SOURCE.
# / It is checked exactly as a download is.
# /
# / Usage, as root:
# /   DEPENDENCY_PREFIX=/opt/dasel DEPENDENCY_VERSION=3.11.2 DEPENDENCY_SHA256=<checksum> \
# /     bash hrconvert2-release-fetch.sh dasel 'https://github.com/TomWright/dasel/releases/download/v{version}/dasel_linux_amd64'
# /   DEPENDENCY_PREFIX=/opt/pandoc DEPENDENCY_VERSION=3.10.1 DEPENDENCY_SHA256=<checksum> \
# /     bash hrconvert2-release-fetch.sh pandoc 'https://github.com/jgm/pandoc/releases/download/{version}/pandoc-{version}-linux-amd64.tar.gz' 'pandoc-{version}/bin/pandoc'
# /   DEPENDENCY_PREFIX=/opt/calibre DEPENDENCY_VERSION=9.13.0 DEPENDENCY_SHA256=<checksum> \
# /     bash hrconvert2-release-fetch.sh ebook-convert 'https://download.calibre-ebook.com/{version}/calibre-{version}-x86_64.txz' ebook-convert tree
# / Through the application, with the file at hand:
# /   sudo DEPENDENCY_SOURCE=/root/dasel_linux_amd64 php convertCore.php --setup --install-depends --subsystem="Structured Data"
# / -----------------------------------------------------------------------------------

set -euo pipefail

# / -----------------------------------------------------------------------------------
# / What was asked for. Each value is checked for the shape it must have before anything is
# / fetched, because each ends up in a path, an address or a comparison.
PROGRAM="${1:-}"
ADDRESS_TEMPLATE="${2:-}"
MEMBER_TEMPLATE="${3:-}"
MODE="${4:-}"
PREFIX="${DEPENDENCY_PREFIX:-}"
VERSION="${DEPENDENCY_VERSION:-}"
CHECKSUM="${DEPENDENCY_SHA256:-}"
SOURCE="${DEPENDENCY_SOURCE:-}"
if [[ ! "$PROGRAM" =~ ^[A-Za-z0-9][A-Za-z0-9._+-]*$ ]]; then
  echo "Refusing to fetch. The first argument must name the program, such as dasel."
  exit 1
fi
if [[ ! "$ADDRESS_TEMPLATE" =~ ^https://[A-Za-z0-9./_{}+-]+$ ]] || [[ "$ADDRESS_TEMPLATE" == *..* ]]; then
  echo "Refusing to fetch. The second argument must be an https address."
  exit 1
fi
if [ -n "$MEMBER_TEMPLATE" ] && { [[ ! "$MEMBER_TEMPLATE" =~ ^[A-Za-z0-9._{}+/-]+$ ]] || [[ "$MEMBER_TEMPLATE" == *..* ]] || [[ "$MEMBER_TEMPLATE" == /* ]]; }; then
  echo "Refusing to fetch. The third argument must be a relative path inside the archive."
  exit 1
fi
if [ -n "$MODE" ] && { [ "$MODE" != "tree" ] || [ -z "$MEMBER_TEMPLATE" ]; }; then
  echo "Refusing to fetch. The fourth argument may only be tree, & then the third must name the program inside the archive."
  exit 1
fi
if [[ ! "$PREFIX" =~ ^/[A-Za-z0-9._/-]+$ ]] || [[ "$PREFIX" == *..* ]]; then
  echo "Refusing to fetch. DEPENDENCY_PREFIX must be an absolute path."
  exit 1
fi
if [[ ! "$VERSION" =~ ^[0-9]+(\.[0-9]+){1,3}$ ]]; then
  echo "Refusing to fetch. DEPENDENCY_VERSION must name a release, such as 3.11.2."
  exit 1
fi
if [[ ! "$CHECKSUM" =~ ^[0-9a-f]{64}$ ]]; then
  echo "Refusing to fetch. DEPENDENCY_SHA256 must be the SHA-256 of the release's file."
  exit 1
fi
if [ -n "$SOURCE" ] && { [[ "$SOURCE" != /* ]] || [ ! -f "$SOURCE" ]; }; then
  echo "Refusing to fetch. DEPENDENCY_SOURCE must name the release's file by its absolute path."
  exit 1
fi
# / The version goes wherever the templates say, & nowhere else.
ADDRESS="${ADDRESS_TEMPLATE//\{version\}/$VERSION}"
MEMBER="${MEMBER_TEMPLATE//\{version\}/$VERSION}"
FILE_NAME="${ADDRESS##*/}"
# / The archive's compression is read from its name, & an archive of any other kind is refused before it is fetched.
UNPACK_FLAG=""
if [ -n "$MEMBER" ]; then
  case "$FILE_NAME" in
    *.tar.gz|*.tgz) UNPACK_FLAG="-z" ;;
    *.tar.xz|*.txz) UNPACK_FLAG="-J" ;;
    *) echo "Refusing to fetch. $FILE_NAME is not a tar.gz, tgz, tar.xz or txz archive."
       exit 1 ;;
  esac
fi
echo "Fetching $PROGRAM $VERSION."
# / -----------------------------------------------------------------------------------


# / -----------------------------------------------------------------------------------
# / What the fetch needs. curl is needed only to download, so a host handing the file over needs none.
for TOOL in sha256sum install mktemp; do
  if ! command -v "$TOOL" > /dev/null 2>&1; then
    echo "Cannot install $PROGRAM, because $TOOL is not installed."
    exit 1
  fi
done
if [ -n "$MEMBER" ] && ! command -v tar > /dev/null 2>&1; then
  echo "Cannot install $PROGRAM, because tar is not installed."
  exit 1
fi
if [ "$UNPACK_FLAG" = "-J" ] && ! command -v xz > /dev/null 2>&1; then
  echo "Cannot install $PROGRAM, because xz, which tar unpacks a tar.xz with, is not installed."
  exit 1
fi
if [ "$MODE" = "tree" ]; then
  for TOOL in find readlink cp chmod mv; do
    if ! command -v "$TOOL" > /dev/null 2>&1; then
      echo "Cannot install $PROGRAM, because $TOOL is not installed."
      exit 1
    fi
  done
fi
# / The work folder is new, under /var/tmp or TMPDIR, only root can open it, & it is removed
# / however the script ends.
WORK="$(mktemp -d "${TMPDIR:-/var/tmp}/hrconvert2-release.XXXXXXXX")"
trap 'rm -rf "$WORK"' EXIT
# / -----------------------------------------------------------------------------------


# / -----------------------------------------------------------------------------------
# / Fetch & verify.
# / A file handed over is tried first, then the project's release. Each is copied or downloaded into
# / the work folder & checked there, so what is installed is what was checked. Only HTTPS is accepted,
# / for the request & for every redirect it follows.
VERIFIED=0
for ORIGIN in ${SOURCE:+"$SOURCE"} "$ADDRESS"; do
  rm -f "$WORK/$FILE_NAME"
  if [[ "$ORIGIN" == /* ]]; then
    cp -- "$ORIGIN" "$WORK/$FILE_NAME" || { echo "Could not read $ORIGIN."; continue; }
  elif ! command -v curl > /dev/null 2>&1; then
    echo "Could not fetch $FILE_NAME from $ORIGIN, because curl is not installed."
    continue
  elif ! curl --proto '=https' --proto-redir '=https' --tlsv1.2 -fsSL --retry 5 --retry-delay 5 --connect-timeout 20 -o "$WORK/$FILE_NAME" "$ORIGIN"; then
    echo "Could not fetch $FILE_NAME from $ORIGIN."
    continue
  fi
  if echo "$CHECKSUM  $WORK/$FILE_NAME" | sha256sum -c --status -; then
    VERIFIED=1
    echo "Took $FILE_NAME from $ORIGIN, & its checksum matches."
    break
  fi
  echo "The file from $ORIGIN does not match the checksum & was discarded."
done
if [ "$VERIFIED" -ne 1 ]; then
  echo "No file matching the checksum could be had, so nothing was installed."
  exit 1
fi
# / -----------------------------------------------------------------------------------


# / -----------------------------------------------------------------------------------
# / Unpack where the file is an archive, & install.
# / Only the one member the entry names is taken out of an archive, into a folder of its own, & it
# / must arrive as a plain file. Nothing else the archive holds is unpacked, except for a tree.
CANDIDATE="$WORK/$FILE_NAME"
if [ -n "$MEMBER" ] && [ "$MODE" != "tree" ]; then
  mkdir "$WORK/unpacked"
  tar "$UNPACK_FLAG" -xf "$WORK/$FILE_NAME" -C "$WORK/unpacked" --no-same-owner --no-same-permissions -- "$MEMBER"
  CANDIDATE="$WORK/unpacked/$MEMBER"
fi
# / A tree is unpacked whole. Its member names are read first, & one that is absolute or climbs out with .. refuses the install.
if [ "$MODE" = "tree" ]; then
  if tar "$UNPACK_FLAG" -tf "$WORK/$FILE_NAME" | grep -E -q '(^/|(^|/)\.\.(/|$))'; then
    echo "The release's file names a member outside the folder it unpacks into, so nothing was installed."
    exit 1
  fi
  mkdir "$WORK/unpacked"
  tar "$UNPACK_FLAG" -xf "$WORK/$FILE_NAME" -C "$WORK/unpacked" --no-same-owner --no-same-permissions
  # / A release is files, folders & links. tar run by root makes a device, a pipe or a socket as the archive names it, so one refuses the install.
  if [ -n "$(find "$WORK/unpacked" ! -type f ! -type d ! -type l -print -quit)" ]; then
    echo "The release's file holds something that is not a file, a folder or a link, so nothing was installed."
    exit 1
  fi
  # / A link is replaced by a copy of what it names, which must be inside the tree. One that names nothing there refuses the install.
  # / A folder a link names may hold links of its own, which its copy keeps, so the tree is gone over again until none is left.
  TREE_ROOT="$(readlink -f -- "$WORK/unpacked")"
  PASSES=0
  while [ -n "$(find "$WORK/unpacked" -type l -print -quit)" ]; do
    PASSES=$((PASSES + 1))
    if [ "$PASSES" -gt 8 ]; then
      echo "The release's file still holds links after 8 passes, so nothing was installed."
      exit 1
    fi
    while IFS= read -r -d '' LINK_PATH; do
      [ -L "$LINK_PATH" ] || continue
      LINK_TARGET="$(readlink -f -- "$LINK_PATH" || true)"
      if [ -z "$LINK_TARGET" ] || [[ "$LINK_TARGET" != "$TREE_ROOT"/* ]] || [ ! -e "$LINK_TARGET" ]; then
        echo "The release's file holds a link, ${LINK_PATH#"$WORK/unpacked/"}, that leads out of it, so nothing was installed."
        exit 1
      fi
      rm -f -- "$LINK_PATH"
      cp -a -- "$LINK_TARGET" "$LINK_PATH"
    done < <(find "$WORK/unpacked" -type l -print0)
  done
  chmod -R u+rwX,go+rX,go-w,a-st "$WORK/unpacked"
  CANDIDATE="$WORK/unpacked/$MEMBER"
fi
if [ -L "$CANDIDATE" ] || [ ! -f "$CANDIDATE" ]; then
  echo "The release's file holds no program at ${MEMBER:-$FILE_NAME}, so nothing was installed."
  exit 1
fi
if [ "$MODE" = "tree" ] && [ ! -x "$CANDIDATE" ]; then
  echo "The program at $MEMBER inside the release's file cannot be run, so nothing was installed."
  exit 1
fi
# / The prefix is made only where Dependency Core has not made it already, so a folder it made
# / private stays private until what was installed has answered for itself.
if [ ! -d "$PREFIX" ]; then install -d -m 0755 "$PREFIX"; fi
install -d -m 0755 "$PREFIX/bin"
if [ "$MODE" != "tree" ]; then
  install -m 0755 "$CANDIDATE" "$PREFIX/bin/$PROGRAM"
  echo "$PROGRAM $VERSION installed at $PREFIX/bin/$PROGRAM."
else
  if [ -e "$PREFIX/tree" ] || [ -L "$PREFIX/tree" ]; then
    echo "$PREFIX/tree is there already, so nothing was installed."
    exit 1
  fi
  mv -- "$WORK/unpacked" "$PREFIX/tree"
  chmod 0755 "$PREFIX/tree"
  # / The script finds the tree from where it is, so it still starts the program once Dependency Core renames the prefix into service.
  # / exec leaves no shell between the caller & the program, so a signal or a time limit reaches the program itself.
  printf '%s\n' '#!/bin/sh' \
    "# Written by hrconvert2-release-fetch.sh for $PROGRAM $VERSION. Starts the program the release keeps in tree/ beside bin/." \
    'SELF="$(readlink -f -- "$0")" || exit 127' \
    "exec \"\${SELF%/bin/*}/tree/$MEMBER\" \"\$@\"" > "$WORK/$PROGRAM.start"
  install -m 0755 "$WORK/$PROGRAM.start" "$PREFIX/bin/$PROGRAM"
  echo "$PROGRAM $VERSION installed at $PREFIX/bin/$PROGRAM, which starts $PREFIX/tree/$MEMBER."
fi
# / -----------------------------------------------------------------------------------
