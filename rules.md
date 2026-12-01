# RULES — Kortesitos Kids

Project rules. They apply to everyone (and every AI assistant) working on this repository. Everything in the project — code, comments, branches, docs — is written in **English**.

---

## 1. Code

### 1.1 Component size
- A component must have **approximately 400 lines of code at most**. If it grows past that, split it into smaller components or move logic into a composable/helper.
- One component, one responsibility.

### 1.2 Comments
- Comments are **prudent and precise**: explain the *why* or a non-obvious rule, not what the code already says.
- No commented-out code, no noise comments, no long essays.

### 1.3 Styles
- Colors, fonts and sizes come **only** from the variables defined in `styles.md` / `variables.css`. Never hard-code a color, font or size inside a component.

---

### 1.4 Approved libraries
Only the libraries listed here are used for these purposes. Adding another one requires agreement first.

| Purpose | Library |
|---|---|
| Framework / build | Vue 3, Vite |
| Routing | Vue Router |
| Styling | Tailwind CSS, with variables from `styles.md` |
| Font | `@fontsource/fredoka` |
| Icons | `@phosphor-icons/vue` (only the icons a requirement needs) |
| Smooth scroll | `lenis` |
| Floor map in the admin panel (canvas) | `konva` + `vue-konva` (core build, only the shapes used) |
| Pinned scroll sections (later, landing only) | GSAP + ScrollTrigger |
| PWA (at the end) | `vite-plugin-pwa` |

---

## 2. Git workflow

### 2.1 Branches
| Branch | Purpose |
|---|---|
| `production` | What is live. Protected: nothing is merged "just because". |
| `main` | All the up-to-date, audited code. |
| `scrum-<number>-<name>` | One branch per requirement. |

### 2.2 Branch naming
Each requirement is implemented in **its own branch**, named with the Scrum number followed by a short name, in lowercase and separated by hyphens:

```
scrum-100-login
scrum-101-service-catalog
scrum-102-booking-flow
```

One requirement = one branch. Do not mix requirements in the same branch.

### 2.3 Flow of a requirement
1. Create `scrum-<number>-<name>` and implement the requirement there.
2. **No pull request is opened until the branch and its implementation have been audited.**
3. The audit happens **in that same branch**: findings are fixed there.
4. Once audited and corrected, the branch is merged into `main` (pull request).
5. `main` holds all the updated code. Releases go from `main` to `production`.

```
scrum-100-login  --(audit + fixes in the branch)-->  main  -->  production
```

### 2.4 `production` rules
- `production` is **never** merged casually. It only receives code that already went through `main`, or a bug fix as described below.
- If a bug is found in production for a requirement, it is **fixed in that requirement's branch** (e.g. `scrum-100-login`), audited there, and then merged into `production`.
- After a production fix, the same branch is also merged into `main`, so `main` and `production` do not diverge.

### 2.5 Summary
- Requirement → its own branch (`scrum-N-name`) → audit and fixes in the branch → `main` → `production`.
- No direct work on `main` or `production`.
- No PR before the audit.

---

## 3. Pending (to be defined later)
- Folder structure and naming conventions.
- Commit message format.
- Audit checklist.
