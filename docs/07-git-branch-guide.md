# 07 — How to Use Git Branches (Fork + Pull Request Workflow)

**Central Repository:** `https://github.com/melakuastawosegn/smartschool-ethiopia`  
**Contract Version:** `SSE-LARAVEL-v1.3`

This guide uses the **Fork + Pull Request** workflow so every group leader can **add and manage their own teammates**, and teammates can **only push to their own group's fork** — never to another group's branch or the central repo.

---

## 1. Branch List

Each group works on its own branch inside its **leader's fork** and submits Pull Requests to the matching branch on the central repo:

| Group | Module Area | Branch Name | Owned Folders |
| :- | :--- | :--- | :--- |
| **G1** | Core Platform, Auth & Setup | `group-1/platform` | `backend/.../Platform`, `frontend/src/modules/platform`, `0001_plt_*` |
| **G2** | Student Lifecycle & Welfare | `group-2/students` | `backend/.../Students`, `frontend/src/modules/students`, `0002_stu_*` |
| **G3** | Teaching, Curriculum & Assessment | `group-3/academics` | `backend/.../Academics`, `frontend/src/modules/academics`, `0004_acd_*` |
| **G4** | Staff, HR & Payroll | `group-4/hr` | `backend/.../Hr`, `frontend/src/modules/hr`, `0003_hr_*` |
| **G5** | Finance, Fees & Accounting | `group-5/finance` | `backend/.../Finance`, `frontend/src/modules/finance`, `0005_fin_*` |
| **G6** | Portals, Communication & Learning | `group-6/portals` | `backend/.../Portals`, `frontend/src/modules/portals`, `0006_ptl_*` |
| **G7** | Library, Facilities & Operations | `group-7/operations` | `backend/.../Operations`, `frontend/src/modules/operations`, `0007_ops_*` |
| **G8** | Reporting, Security & Tech Ops | `group-8/tech` | `backend/.../TechOps`, `frontend/src/modules/tech`, `0008_tch_*` |

- **`main`** — Protected final releases only.
- **`fix/audit-remediation`** — Shared integration base that all 8 group branches were created from.

---

## 2. Group Leader One-Time Setup

1. Open `https://github.com/melakuastawosegn/smartschool-ethiopia`
2. Click **Fork** (top right) and **uncheck** *"Copy the default branch only"* so all `group-N/*` branches come across into your fork (`https://github.com/<leader-username>/smartschool-ethiopia`).
3. On **your fork**, go to **Settings → Collaborators → Add people** and invite **only your group's teammates**.
   - You control your own team completely — no approval needed from the central repo owner.
   - Your teammates can **only** push to **your fork** (never to other groups or the central repo).

---

## 3. Team Member Setup (Clone Your Leader's Fork)

Replace `<leader-username>` and `<your-branch>` (for example `abdulmajedtofik` and `group-8/tech`):

```bash
git clone -b <your-branch> https://github.com/<leader-username>/smartschool-ethiopia.git
cd smartschool-ethiopia
git remote add upstream https://github.com/melakuastawosegn/smartschool-ethiopia.git
```

Verify your branch before editing anything:

```bash
git branch --show-current
```

---

## 4. Daily Workflow (Inside Your Group's Fork)

### Step 1 — Pull latest updates from your group's fork
```bash
git pull origin <your-branch>
```

### Step 2 — Check changed files
```bash
git status
```
Confirm you did **not** touch another group's folders or stage `backend/.env`, `vendor/`, or `node_modules/`.

### Step 3 — Commit and push to your leader's fork
```bash
git add .
git commit -m "feat(tech): add audit log export filter"
git push origin <your-branch>
```

### Step 4 — Sync updates from the central repo (when notified)
```bash
git fetch upstream
git merge upstream/fix/audit-remediation
git push origin <your-branch>
```

---

## 5. Submitting Your Group's Work (Pull Request)

When your group finishes a milestone:
1. Open your fork on GitHub: `https://github.com/<leader-username>/smartschool-ethiopia`
2. Switch to `<your-branch>` and click **Contribute → Open pull request**
3. Set:
   - **Base repository:** `melakuastawosegn/smartschool-ethiopia` · **Base branch:** `<your-branch>`
   - **Head repository:** `<leader-username>/smartschool-ethiopia` · **Compare:** `<your-branch>`
4. Wait for automated **CI checks** to pass, then the central repo owner reviews and merges.

---

## 6. Teammates Working in Parallel (Avoid Conflicts)

Inside your group's fork, teammates can create short-lived feature branches:

```bash
git checkout <your-branch>
git pull origin <your-branch>
git checkout -b feature/g8-backup-panel

# ...make changes...
git add .
git commit -m "feat(tech): add backup verification screen"
git push -u origin feature/g8-backup-panel
```

Then open a Pull Request targeting **`<leader-username>/smartschool-ethiopia` → `<your-branch>`** for your group leader to merge.

---

## 7. Automated Checks (CI)

Every push or Pull Request runs `.github/workflows/ci.yml`:
1. **`composer validate --strict`**
2. **`php artisan migrate:fresh --seed`** on **MySQL 8.0**
3. **`php artisan test`** (includes migration ownership & order tests — fails if a group creates a table outside its prefix!)
4. **Hardcoded hex color check** (`0` hex colors allowed outside `frontend/src/styles/tokens.css`)
5. **Ethiopian calendar unit tests** (`npm run test:calendar`)
6. **Frontend production build** (`npm run build`)

---

## 8. Hard Rules

1. **Stay in your group's fork, branch, and folders.**
2. **Never create tables belonging to another group.** Use only your prefix (`plt_`, `stu_`, `acd_`, `hr_`, `fin_`, `ptl_`, `ops_`, `tch_`).
3. **Never commit secrets.** Keep passwords and keys in your local `backend/.env` only (already gitignored).
4. **Never hardcode hex colors.** Use CSS variables from `frontend/src/styles/tokens.css` (`var(--color-*)`).
5. **Never force-push (`git push --force`)** on your group's shared branch.
6. **No silent forks.** Coordinate any shared column, role, or `/external/*` endpoint change in the shared class channel first.

---

## 9. Quick Troubleshooting

| Problem | Fix |
| :--- | :--- |
| `rejected — non-fast-forward` when pushing | Run `git pull --rebase origin <your-branch>`, resolve conflicts, then `git push origin <your-branch>` |
| Edited the wrong branch before committing | Run `git stash`, switch with `git checkout <your-branch>`, then `git stash pop` |
| Undo uncommitted changes on one file | `git checkout -- path/to/file` |
| Forgot to uncheck "Copy default branch only" when forking | Run `git fetch upstream <your-branch>:<your-branch> && git push -u origin <your-branch>` |
| GitHub asks for password / permission denied | Run `gh auth login -h github.com` or ask your group leader to add you to their **fork** |
