# 🏛️ HRConvert2 Governance

**Status:** EFFECTIVE once the Owner merges it. Read against the records on 2026-12-18.

This file says who makes decisions about HRConvert2, how a release is approved or held, how security reports are handled, and where each decision is written down. It summarizes HonestRepair's [Quality Manual](https://github.com/zelon88/Purple_Team/blob/HEAD/QUALITY_MANUAL.md), QM-001, and the procedures it names. All of them are public in [zelon88/Purple_Team](https://github.com/zelon88/Purple_Team). Where this file and those records differ, the records win.

---

## 👥 Who Does What

HRConvert2 has one human maintainer, Justin Grimes ([@zelon88](https://github.com/zelon88)). The other roles are carried out by AI model sessions, each confined to one role at a time. The models & effort they must run at are set by [WI-002](https://github.com/zelon88/Purple_Team/blob/HEAD/WI/WI-002_QUALIFIED_MODELS.md). None of them makes a decision reserved for the Owner.

| Role | Who | Responsible for |
| :--- | :--- | :--- |
| **Owner** | Justin Grimes | Accountable for every decision. Approves procedures, releases, tags, dependency approvals & disclosure dates. |
| **Orchestrator** | The Owner, today | Chooses the next job & hands it to a session. Written as a role, not a person, so it can change hands. |
| **Product team** | The HRConvert2 session | Builds & tests HRConvert2, & makes the change a finding calls for in the code it owns. |
| **Canon** | The HRProprietary Engine session | The Engine HRConvert2 is built on. Engine changes made in HRConvert2 are reconciled there. |
| **Purple Team: Quality Manager** | The Purple Team session | Writes the procedures & keeps the records. Ships no product code. |
| **Purple Team: Inspector** | A fresh session for each release | Inspects one release it did not build, records PASS or HOLD, & fixes nothing. |
| **Town_Crier** | The marketing session | Speaks about HonestRepair in public. It may state a security or privacy claim only in the words a Purple Team clearance record gives, word for word. |

The team that builds a release is never the team that inspects it. That separation is procedural. Every role answers to the same Owner, & the Purple Team is HonestRepair's own quality function, not an outside auditor.

---

## 🔑 Decisions Only The Owner Makes

No session makes these. Reaching one is a halt: stop & ask the Owner.

- Choosing a MINOR or MAJOR version, skipping a number, or changing a published stamp. Ordinary version stamps follow a written rule.
- Cutting, moving or deleting a tag or a release.
- The timing & content of any disclosure, & publishing an advisory.
- Changing a repository's settings, permissions or integrations.
- Approving a procedure, or changing its status.
- Approving a dependency, or renewing an approval.
- Releasing a hold by concession.
- Deleting anything that cannot be restored.
- Spending money, or speaking for HonestRepair in public.

**The quality policy takes two keys.** A change to the Quality Manual, or one that removes or weakens a control in a procedure, needs both the Owner & the Quality Manager. If they disagree, the current text stands, & the disagreement is recorded. Replacing the Quality Manager is recorded with its reason.

---

## 🚀 How A Release Is Approved

Under [SOP-005](https://github.com/zelon88/Purple_Team/blob/HEAD/SOP/SOP-005_RELEASE.md) & [WI-003](https://github.com/zelon88/Purple_Team/blob/HEAD/WI/WI-003_RELEASE_INSPECTION.md):

1. **The product team** delivers the release as an archive over its base, with an Evidence section: every suite & its count, the faults planted to prove the checks can fail, the upgrade test, & the model & effort used.
2. **The Inspector**, in a fresh session, re-runs the gates & suites on that exact archive & writes PASS or HOLD in a public release record. A test counts as evidence only if it is registered & has been seen to fail on a planted fault ([SOP-007](https://github.com/zelon88/Purple_Team/blob/HEAD/SOP/SOP-007_TEST_AND_TOOL_REGISTRATION.md)).
3. **The Owner** tests by hand & writes, in his own words, what he tested, in the release pull request. A release gate refuses the merge unless the record says PASS, no hold is open, every checklist item is ticked, & that acceptance is written. It runs on every release pull request, & a branch ruleset requires it to pass, with no one able to bypass it, the Owner included.

**A tag is the real release.** Installations on the default update channel install the newest tag. Before a tag:

- the version passed inspection, & no hold is open on it;
- the Owner accepted it;
- it has been on the default branch for a week with no new Major or Critical nonconformance;
- the upgrade from the previous tag was tested.

A version carrying a security fix skips the week & is tagged as soon as it passes & is pushed.

---

## 🛑 How A Release Is Held

The Purple Team may place a **hold** on any release, at any time, when it has evidence that the release does not conform. While a hold is open, the release is not tagged, published or announced. The Purple Team may not hold a release for opinion, preference or priority.

A hold is lifted in one of two ways only:

1. **By correction.** The finding is fixed, a re-inspection shows it, & the Quality Manager closes the hold.
2. **By concession.** The Owner releases anyway. The concession is written into the public hold record, with the reason & the Owner's name, before the release goes out, & is never removed.

The Owner keeps the final say. What the Owner may not do is release without a record.

---

## 🔐 How Security Reports Are Handled

Under [SECURITY.md](https://github.com/zelon88/HRConvert2/blob/HEAD/Documentation/SECURITY.md) & [SOP-002](https://github.com/zelon88/Purple_Team/blob/HEAD/SOP/SOP-002_COORDINATED_DISCLOSURE.md):

1. **Report privately** through this repository's **Security** tab. Every report is accepted & answered. A finding of our own is handled the same way.
2. **The full record stays private** until disclosure. Public records hold only a stub, & an automated check fails if a stub carries more than it may.
3. **The fix ships first.** It reaches users without waiting for the disclosure date, with a brief changelog entry.
4. **The Owner sets the disclosure date.** Then the advisory, the documentation & the full record are published, & the changelog names the advisory.
5. **Reporters are credited** once the fix ships, unless they ask not to be.

Fixes are made for the latest tagged release, the latest Docker image & the default branch. Older tags get no backports.

---

## 📒 How Decisions Are Recorded

- **[zelon88/Purple_Team](https://github.com/zelon88/Purple_Team)**, public: nonconformance reports, corrective actions, holds, release records, audits, work orders & meeting notes. Each has an ID that is never reused. A closed record is never rewritten. A correction is appended & dated.
- **This repository:** `Documentation/CHANGELOG.txt`, one entry per version, & the git history.
- **Concessions** live in the hold record they release, permanently.
- **Records under coordinated disclosure** are public as stubs only, & are published in full when the Owner discloses.

HRConvert2 is free software under the [GPLv3](https://github.com/zelon88/HRConvert2/blob/HEAD/LICENSE).

---

## 🚧 Not Yet Written Down

These gaps are known & open:

- **One procedure cited here is a draft.** QM-001, SOP-002, SOP-003, SOP-005, WI-002 & WI-003 are `EFFECTIVE`. SOP-007 is still `DRAFT`, which means guidance, not procedure, until the Owner approves it.
- **Succession.** A successor is designated in the Owner's GitHub settings, which covers the repositories, & a succession plan is held privately by the Owner. A successor trustee & a legal instrument for the plan are still to come.
- **Outside contributions.** No procedure says how pull requests or issues from outside the project are reviewed & accepted.
- **Conduct.** There is no code of conduct.
- **Response times.** No target is set for acknowledging or fixing a security report.
- **Public statements.** Town_Crier's charter is `EFFECTIVE`, but the Quality Manual does not yet name it as a role.

<3 Open-Source
