# 07 — How to Use Git Branches (All Eight Groups)

**Repository:** `https://github.com/melakuastawosegn/smartschool-ethiopia`  
**Contract Version:** `SSE-LARAVEL-v1.3`

This guide shows every group how to download, work on, and upload changes using its own branch without breaking another group's code.

---

## 1. Branch List

Every group has its own branch. **Work only on your group's branch** (or a short-lived `feature/` branch created from it).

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

- **`main`** — Protected final releases only. Never push directly to `main`.
- **`fix/audit-remediation`** — Current shared integration base that all 8 group branches were created from.

---

## 2. First-Time Setup (Clone Your Group's Branch)

Replace `<your-branch>` with your exact branch name from the table above (for example `group-2/students`).

```bash
git clone -b <your-branch> https://github.com/melakuastawosegn/smartschool-ethiopia.git
cd smartschool-ethiopia
```

Confirm you are on the right branch before editing anything:

```bash
git branch
```

You should see `* <your-branch>`.

### If You Already Cloned the Repo Earlier

```bash
git fetch origin
git checkout <your-branch>
git pull origin <your-branch>
```

---

## 3. Daily Workflow (Save & Upload Your Work)

### Step 1 — Pull the latest changes before you start
```bash
git pull origin <your-branch>
```

### Step 2 — Check which files you changed
```bash
git status
```
Make sure you did **not** accidentally edit another group's folders or commit `backend/.env`, `vendor/`, or `node_modules/`.

### Step 3 — Stage and commit with a clear message
```bash
git add .
git commit -m "feat(students): add admission registration form"
```
Good commit prefixes:
- `feat:` — new feature
- `fix:` — bug fix
- `docs:` — documentation update
- `test:` — new or updated test

### Step 4 — Push to your branch
```bash
git push origin <your-branch>
```

---

## 4. Working Inside a Single Group (Avoiding Conflicts Between Teammates)

If multiple members of the same group code at the same time, create a temporary feature branch from your group branch:

```bash
git checkout <your-branch>
git pull origin <your-branch>
git checkout -b feature/g2-attendance-sheet

# ...make changes...
git add .
git commit -m "feat(students): add admission inbox table"
git push -u origin feature/g2-attendance-sheet
```

Then open a **Pull Request (PR)** on GitHub targeting **`<your-branch>`** (not `main`) and ask a teammate to review and merge it.

---

## 5. Automated Checks (CI)

Every push to `group-*/**` automatically runs `.github/workflows/ci.yml`:
1. **`composer validate --strict`**
2. **`php artisan migrate:fresh --seed`** on **MySQL 8.0**
3. **`php artisan test`** (includes migration ownership & order tests — fails if a group creates a table outside its prefix!)
4. **Hardcoded hex color check** (must be `0` hex colors outside `frontend/src/styles/tokens.css`)
5. **Ethiopian calendar unit tests** (`npm run test:calendar`)
6. **Frontend production build** (`npm run build`)

Check the **Actions** tab on GitHub after pushing. If CI turns red, fix the issue on your branch and push again.

---

## 6. Hard Rules (Please Follow)

1. **Stay in your group's branch and folders.** Never push to another group's branch or `main`.
2. **Never create tables belonging to another group.** Use only your prefix (`plt_`, `stu_`, `acd_`, `hr_`, `fin_`, `ptl_`, `ops_`, `tch_`).
3. **Never commit secrets.** Keep passwords and keys in your local `backend/.env` only (already gitignored).
4. **Never hardcode hex colors.** Import from `frontend/src/styles/tokens.css` using `var(--color-*)`.
5. **Never force-push (`git push --force`)** on a shared group branch — it overwrites teammates' work.
6. **No silent forks.** If you need a new shared column, role, or `/external/*` endpoint, post it in the shared group channel first.

---

## 7. Quick Troubleshooting

| Problem | Fix |
| :--- | :--- |
| `rejected — non-fast-forward` when pushing | Run `git pull --rebase origin <your-branch>`, resolve any conflict, then `git push origin <your-branch>` |
| Edited the wrong branch before committing | Run `git stash`, switch with `git checkout <your-branch>`, then run `git stash pop` |
| Undo local uncommitted changes on one file | `git checkout -- path/to/file` |
| Need to check what branch you are on | `git branch --show-current` |
| GitHub asks for password / permission denied | Run `gh auth login -h github.com` or ask the repo owner to add you as a collaborator |
