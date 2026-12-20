# UNAPPROVED pipelines

Nothing in this folder runs. Each folder here holds a pipeline that has no current approval: one that shipped & was retired, or one that was built & never approved. It is kept whole, with what it last ran on & what brings it back, so its code is never lost & anyone may try it.

HRConvert2 keeps this folder from v4.4.6, at the Owner's request. It is an Engine convention HRConvert2 builds first, & `Documentation/ENGINE_RECONCILIATION_HRCONVERT2.txt` asks canon to take it in.

## Why nothing here can load

- The Pipeline Core loads only the pipelines `$EngineAcceptedPipelines` names, in `Resources/Contract/app-engine-config.php`, & refuses a name with a slash in it. So a pipeline in this folder cannot load, even if it is named there by mistake.
- Each parked file of PHP ends in `.parked`, so no tool reads it as PHP & nothing includes it by its usual name. Otherwise the linters would report a parked pipeline's functions as defined twice, & its version as one nothing pins.
- The approvals tool & the documentation checker read a pipeline's record one folder down only. So a record kept here is never refreshed or checked, & `-v` never reports it.

## The rules

1. **Frozen, not maintained.** Each pipeline is kept as it last ran, & says which release & which Engine that was. It drops into that Engine. A later Engine may need it ported first.
2. **Bringing one back does not skip its approval.** Its `REACTIVATE.md` puts back its folder, its pin, its manifest entries & its sandbox profile, & nothing else. `-v` still reports its dependencies as lapsed or never audited, & `--Require Current Dependency Approvals--` still refuses it. A pipeline brought back runs outside the approved setup until each of its dependencies is audited & approved again.
3. **Nothing here is embargoed.** Only what is already public is kept. A finding still under coordinated disclosure stays out, & is written in only once it is disclosed.

## What is here

| Folder | Pipeline | Status | Last shipped in |
| :--- | :--- | :--- | :--- |
| `ModelMeshLab` | The Model pipeline with MeshLab's readers & writers, through HRConvert2's own build of PyMeshLab, version v4.3.9 | Retired in v4.4.6. The Owner did not renew MeshLab or PyMeshLab, Purple_Team MN-0003, & PyMeshLab's approval lapses on 01/01/2027 | HRConvert2 v4.4.5, with the Engine v5.1.2ur. The tag v4.4.4 holds the same pipeline with its older record |
| `ModelMeshLab2` | The Model pipeline with MeshLab 2, MeshLab's own team's rewrite, in trimesh's place, through its Python module pymeshlab2 2026.12.1, version v4.4.8 | Built in v4.4.8 & never approved. Whether MeshLab 2 counts as MeshLab under MN-0003 is the Owner's to decide | Never shipped. Built for HRConvert2 v4.4.8, with the Engine v5.1.2ur. Its `ACTIVATE.md` says what puts it in service |

To add one, move its folder here whole, end each of its PHP files in `.parked`, write its `REACTIVATE.md` from what it took out of the contract, the manifest & the profiles, & add a row above. A pipeline built & never approved has an `ACTIVATE.md` instead, from what it would add to them, from v4.4.8.
