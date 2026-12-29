#!/usr/bin/env python3
# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRProprietary Engine, Copyright on 12/21/2026 by Justin Grimes, www.github.com/zelon88
# /
# / License Information ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / Application Information ...
# / The HRProprietary Engine provides a coherent application environment. It is bundled with
# / an application rather than installed beside one.
# /
# / File Information ...
# / v5.1.8.
# / hrconvert2-approvals.py is the name engine-approvals.py had until v5.1.7, kept so a command written with it still runs.
# / It runs engine-approvals.py with the same arguments, & exits as it does. It is taken away once every application runs the new name.
# / Purple_Team ASP-0005 gave the Engine's shared tools names of the Engine's own.
# / -----------------------------------------------------------------------------------
import os
import sys

os.execv(sys.executable, [sys.executable, os.path.join(os.path.dirname(os.path.abspath(__file__)), 'engine-approvals.py')] + sys.argv[1:])
