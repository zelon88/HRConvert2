#!/bin/bash
# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRConvert2, Copyright on 9/6/2026 by Justin Grimes, www.github.com/zelon88
# /
# / License Information ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / Application Information ...
# / This application is designed to provide a web-interface for converting file formats
# / on a server for users of any web browser without authentication.
# /
# / File Information ...
# / v4.4.6.
# / This file proves the egress design end to end on THIS host.
# /
# / Usage, as the web server account:
# /   sudo -u www-data bash Documentation/Build/hrconvert2-test-egress.sh
# /   --help prints this, & any other argument is refused, from v4.4.6.
# /
# / It starts pasta, which gives an unshared namespace an interface, then bwrap, which
# / installs the egress filter & runs curl twice: once to a pinned address, which must
# / succeed, & once to an address that was not pinned, which must be refused.
# / Both results are printed & the exit code is zero only when both are as expected.
# / From v4.4.4 the second is judged by curl's exit status, not by the text it prints. A refused request prints 000 & exits
# / non-zero, so judging the text read 000 & the word REFUSED together, & failed a filter doing its job. Purple_Team NCR-0011.
# /
# / The filter half of this was proved in a container with no host privilege. The pasta
# / half could not be, because that container could not open a tap device. This script is
# / how the second half gets proved, & it must pass before sandboxCommand is taught any of
# / this.
# /
# / Hardware Requirements ...
# / This application requires at least a Raspberry Pi Model B+ or greater.
# / This application will run on just about any x86 or x64 computer.
# /
# / Dependency Requirements ...
# / This file requires bash, pasta, bubblewrap, nftables & curl.
# / It is run as the web server account.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
# / Prints how this file is used, which is its header from Usage to its hardware requirements, so the two never differ.
print_usage() { sed -n '/^# \/ Usage/,/^# \/ Hardware Requirements/p' "$0" | sed '$d' | sed -e 's/^# \/ //' -e 's/^# \/$//'; }
set -u
for argument in "$@"; do
  case "$argument" in
    --help|-h) print_usage; exit 0 ;;
    *) echo "Unrecognized argument: $argument"; print_usage; exit 2 ;;
  esac
done
cd "$(dirname "$0")/../.." || exit 2
for tool in pasta bwrap nft curl; do
  command -v "$tool" >/dev/null 2>&1 || { echo "  $tool is not installed"; exit 2; }
done
ALLOW=$(getent ahostsv4 github.com | awk '{print $1; exit}')
[ -n "$ALLOW" ] || { echo "  could not resolve a test address"; exit 2; }
echo "  pinned address: $ALLOW"
RESULT=$(timeout 60 pasta --config-net -4 --quiet -- \
  bwrap --unshare-ipc --unshare-pid --unshare-uts --cap-add CAP_NET_ADMIN \
    --ro-bind /usr /usr --ro-bind /lib /lib --ro-bind-try /lib64 /lib64 --ro-bind /bin /bin \
    --ro-bind /sbin /sbin --ro-bind /etc/ssl /etc/ssl --ro-bind-try /etc/nftables.conf /etc/nftables.conf \
    --ro-bind "$(pwd)/Documentation/Build/hrconvert2-egress.sh" /egress.sh \
    --proc /proc --dev /dev --tmpfs /tmp --setenv PINNED "$ALLOW" -- \
    /egress.sh sh -c "a=\$(curl -s -o /dev/null -w '%{http_code}' --resolve github.com:443:$ALLOW --max-time 10 https://github.com/); b=\$(curl -s -o /dev/null -w '%{http_code}' --max-time 5 http://1.1.1.1/); bs=\$?; echo \"\$a \$b \$bs\"" 2>&1 | tail -1)
ALLOWED=$(echo "$RESULT" | awk '{print $1}'); BLOCKED=$(echo "$RESULT" | awk '{print $2}'); BLOCKED_EXIT=$(echo "$RESULT" | awk '{print $3}')
echo "  pinned destination answered:   $ALLOWED   (want 200, 301 or 302)"
echo "  unpinned destination answered: $BLOCKED, curl exit $BLOCKED_EXIT   (want 000 & an exit that is not 0)"
case "$ALLOWED" in 200|301|302) ok1=1 ;; *) ok1=0 ;; esac
# / curl exits 0 whenever anything answered, whatever the status, so only an exit that is not 0 means nothing did.
case "$BLOCKED_EXIT" in [1-9]|[1-9][0-9]) ok2=1 ;; *) ok2=0 ;; esac
if [ "$ok1" = 1 ] && [ "$ok2" = 1 ]; then echo "  EGRESS FILTER PROVED ON THIS HOST"; exit 0; fi
echo "  not proved. Read the two lines above. pasta output follows."; echo "$RESULT"; exit 1
