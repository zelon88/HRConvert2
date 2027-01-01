# -----------------------------------------------------------------------------------
# COPYRIGHT INFORMATION ...
# HRConvert2, Copyright on 8/25/2026 by Justin Grimes, www.github.com/zelon88
#
# LICENSE INFORMATION ...
# This project is protected by the GNU GPLv3 Open-Source license.
# https://www.gnu.org/licenses/gpl-3.0.html
#
# APPLICATION INFORMATION ...
# This application is designed to provide a web-interface for converting file formats
# on a server for users of any web browser without authentication.
#
# FILE INFORMATION ...
# v4.5.1.
# This file contains the Docker build file for the project.
#
# Build this from the repository root, not from this directory.
#   docker build -t hrconvert2 -f Documentation/Build/Dockerfile .
#
# Run this with...
#   docker run -d -p 8080:80 --security-opt seccomp=unconfined --security-opt apparmor=unconfined hrconvert2
#
# THE BUILD CONTEXT IS THE SOURCE. THIS FILE DOES NOT CLONE.
# An earlier version fetched the repository from GitHub & checked out a reference passed
# in as a build argument. That meant the image never contained the code being built. A
# pull request could not be tested at all, because the merge commit a pull request builds
# against exists only in the fork's pull refs & not in the repository a clone reaches.
# Uncommitted work was never tested either, & the build needed the network to reach
# GitHub halfway through. The context is copied instead, so the image contains exactly
# what the build was handed.
#
# .git & .github ARE LEFT OUT, FROM v4.5.1. .dockerignore at the repository root names both, so Docker hands
# the build neither & no layer holds them. A checkout may keep the token it was made with in .git, & whoever
# pulls an image can read every layer of it. Until then there was no such file, & the image held both.
# Keep it at the root of whatever this is built from. Purple_Team NCR-0104.
#
# BOTH OPTIONS ARE REQUIRED FOR THE SANDBOX.
# HRConvert2 runs its file converters inside a bubblewrap sandbox, & Docker's own seccomp
# profile & its AppArmor profile each refuse one. The options take those two off the container
# & leave Docker's cover over /proc & /sys. Without them the sandbox is unavailable, so every
# conversion & every scan that runs a tool is refused, from v4.5.1, & the page, the log & -v each
# say why & how to start the container. --Require Sandbox On Docker-- in config.php decides
# that, & ships TRUE. An image built with it FALSE has a few tools run without a sandbox, & a
# file crafted to take over a converter runs with everything the application can reach there,
# every user's files, its settings & data, & the network.
# The options give the container no capability, & no process that converts or serves a user's
# file holds one. Until v4.5.0 this said --cap-add SYS_ADMIN, with which no container builds the sandbox.
# A container makes no copy of bubblewrap & writes no AppArmor profile. The host's kernel
# decides both, so a restricting host, as Ubuntu 24.04 is, is corrected on the host. See
# Documentation/INSTALLATION_INSTRUCTIONS.txt, STEP 1.
#
# DEPENDENCY REQUIREMENTS ...
# Nothing is listed here on purpose. The manifest is Resources/Engine/depends.php for the Engine &
# Resources/Contract/depends.php for the application, & this file installs from both, so a
# dependency added to either arrives here without editing this file.
#
# <3 Open-Source
# -----------------------------------------------------------------------------------

FROM php:8.5-apache-bookworm

# / Everything the bootstrap needs to reach the point where it can take over.
# / ca-certificates so package fetches can verify, sudo & procps for the setup routines,
# / curl for the health check. Every conversion dependency is installed by the manifest,
# / so this list does not grow when the manifest does.
# / libzip-dev is the one exception. This image builds a PHP extension with docker-php-ext-install,
# / & the zip extension the manifest requires will not build without the libzip headers.
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
      ca-certificates sudo procps curl libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# / THE WEB ROOT IS ROOT'S, because the official PHP image leaves it to www-data with mode 1777
# / so that any account can run the image. Root will not work beneath a folder another account
# / can change, so -fp could correct nothing below it & would leave the application in the web
# / root rather than install it & publish its loader. This image runs its entrypoint as root &
# / its web server as www-data, & neither has to write the web root itself.
RUN chown root:root /var/www/html && chmod 755 /var/www/html

WORKDIR /var/www/html/HRProprietary/HRConvert2

# / THE MANIFEST ARRIVES BEFORE THE REST OF THE SOURCE, & THAT ORDERING IS THE CACHE.
# / Installing every conversion dependency is by far the longest step in this build.
# / Copying the whole tree first would invalidate that layer whenever any source file
# / changed, so a one line comment edit would rebuild LibreOffice, Calibre & the rest.
# / The core & the manifest are enough to run a dependency install, so they are copied on
# / their own & the install is cached against them. It re-runs when either half of the manifest
# / changes, which is exactly when it should. The Engine's half arrives with the Engine directory, from v4.2.4.
# / THE ENGINE MOVED AT v3.9.3 & these paths moved with it.
# / depends.php was Resources/Engine/Contract/depends.php. Setup Core & Dependency Core are
# / Resources/Engine/Cores. The Engine directory is copied whole rather than file by file,
# / because the Cores now reach into engine.php & a partial copy fails at load rather than
# / at the missing file, which is a much harder error to read.
# / It is 680K against a 6.3M tree. UI & Documentation are 4.5M of that & arrive later, so
# / the cache still does its job.
# / THE KERNEL BECAME A FILE OF ITS OWN AT v3.9.9 & it is copied here for the same reason.
# / convertCore.php requires Resources/Kernel/kernel.php before it does anything at all, so the
# / RUN below would die at the first line without it. That failure would be swallowed by the
# / echo after the RUN, & the image would build green with no dependencies installed.
# / THE CONTRACT LEFT THE ENGINE AT v3.9.9 & it is copied here for the same reason again.
# / depends.php is Resources/Contract/depends.php now, beside the application's other two
# / contract files, so the Engine directory holds nothing but the Engine. Without this copy
# / the RUN below finds no manifest, installs nothing & the image builds green.
COPY convertCore.php ./convertCore.php
COPY Resources/versionInfo.php ./Resources/versionInfo.php
COPY Resources/config.php ./Resources/config.php
COPY Resources/Kernel ./Resources/Kernel
COPY Resources/Contract ./Resources/Contract
COPY Resources/Engine ./Resources/Engine
# / THE BUILD SCRIPTS ARRIVE WITH THE MANIFEST, because the manifest runs them.
# / FFMPEG, FFprobe, ImageMagick & this application's own 7-Zip are built by scripts in Documentation/Build.
# / Without them every one of those builds fails here, & the full install below builds them again after the rest of the source.
COPY Documentation/Build ./Documentation/Build

# / Every run of the core as root makes an install secret where there is none, & NO INSTALL SECRET SHIPS below says why each
# / step that runs it takes that away again itself.
RUN php ./convertCore.php --setup --install-depends -y \
    || echo "Dependency installation reported problems. The image will still build & -v will report what is missing."; \
    rm -f /DATA/HRConvert2/Secrets/*-secret.php /DATA/HRConvert2/*-secret.php /DATA/HRConvert2/secret.php

# / The rest of the source. Everything after this layer rebuilds on any source change,
# / which is why the expensive step above is not one of them.
COPY . .

# / The data location lives outside the web root, so conversions are never served directly
# / by the web server.
RUN mkdir -p /DATA/HRConvert2

# / NOTHING IS HANDED TO THE WEB SERVER ACCOUNT HERE. Until v4.0.1 this chowned /var/www &
# / /DATA to it, so the account that serves the web could rewrite the code root runs at every
# / container start. The source is root's as copied, & setup below gives each location the
# / owner its role in the contract names. The data location is root's; only the Sessions, Cache,
# / Logs & Sockets folders below it, & the DATA staging tree, are the web server account's.

# / THE INSTALL IS THE SAME ONE A BARE METAL HOST RUNS.
# / --install-complete creates the data locations, corrects permissions, writes the PHP
# / drop in & verifies the result. Nothing is written into ImageMagick's configuration. Each
# / pipeline that runs it carries its own policy into every conversion's sandbox, & none of them
# / runs it without one, from v4.3.1. The image's own is ImageMagick's secure policy, from
# / v4.3.0, which decides for ImageMagick run by hand in the container.
# / The dependency stage above has already run, so it finds every dependency present & moves on.
# / -y answers the confirmation, because a build has nobody to ask.
# / The listener service unit is not installed. A container has no systemd & the entrypoint
# / starts the listener directly when the configuration asks for one.
# / -v reports what the image actually ended up with. This output is part of the build log &
# / is the record of what this image can convert.
# /
# / NO INSTALL SECRET SHIPS IN THE IMAGE. Every root run creates one where there is none, & until
# / v4.0.1 it stayed in this layer. Every container started from the published
# / image without a volume of its own was seeded with the same secret, & anyone could read it
# / from the image. The entrypoint's -fp creates a fresh one, in the container's own volume,
# / the first time the container starts. A container from an older image keeps the shared one
# / until  php convertCore.php --rotate-secret -y  is run inside it once.
# / The secret is kept in Secrets from v4.0.4, with a copy carrying the same key at the top of
# / the data location, so both places are emptied. The Secrets folder itself stays, with its role.
# / Each step that runs the core removes its own, from v4.5.1. Until then a later step removed it, & what a later step
# / removes is still in the layer of the one that made it, where anyone could read it. No container used that one.
# / Purple_Team NCR-0104.
RUN php ./convertCore.php --setup --install-complete -y \
    || echo "Setup reported problems. The image will still build & -v will report what is missing."; \
    php ./convertCore.php -v; \
    rm -f /DATA/HRConvert2/Secrets/*-secret.php /DATA/HRConvert2/*-secret.php /DATA/HRConvert2/secret.php

# / THE IMAGE KEEPS THE RELEASE IN THE WEB ROOT, & THE ENTRYPOINT INSTALLS IT.
# / Since v4.0.1 -fp installs the application into Application in the data location & leaves
# / only its loader in the web root, & the setup above has done exactly that inside this image.
# / The data location is a volume, though, & a volume kept from an older container hides this
# / image's copy, so its loader would run the release that volume already held. So the release
# / is copied into the web root again, the copy setup installed is removed, & the entrypoint's
# / -fp installs this image's release into whatever volume the container starts with.
# / The protection file setup wrote in DATA goes too, from v4.5.1, so the web root holds the release & nothing else. The entrypoint's
# / -fp writes it again, & Apache's own configuration protects DATA besides.
COPY . .
RUN rm -rf /DATA/HRConvert2/Application /DATA/HRConvert2/Last-Installed-Version && rm -f ./DATA/.htaccess

# / The container serves the application from the web root it was copied into.
RUN a2enmod rewrite headers || true

# / THE VOLUME IS DECLARED LAST, & THAT POSITION MATTERS.
# / Docker discards every change a later layer makes to a declared volume path. Declaring
# / this before the setup above meant its work was thrown away, so a container started from
# / the image found an empty directory owned by root & the entrypoint had to redo the work on
# / every cold start. Declared here, the layers above are kept. It is also why the secret is
# / removed above rather than left for the volume, which would have copied it in.
VOLUME /DATA/HRConvert2

EXPOSE 80

# / A liveness probe that does NOT touch the application.
# / A request to convertCore.php issues a session on arrival, so probing it every thirty
# / seconds would leave a session directory behind every thirty seconds, forever. Opening
# / the port answers the only question a health check needs to ask.
HEALTHCHECK --interval=30s --timeout=5s --start-period=90s --retries=3 \
  CMD php -r 'exit(@fsockopen("127.0.0.1", 80, $e, $s, 3) ? 0 : 1);' || exit 1

# / Copy the entrypoint script from the repository into the root of the Docker filesystem.
COPY ./Documentation/Build/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

ENTRYPOINT ["/entrypoint.sh"]
CMD ["apache2-foreground"]