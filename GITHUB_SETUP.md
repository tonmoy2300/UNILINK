# Pushing UniLink to GitHub

This repo is already initialized locally as a git repository (`git init` was run at this folder — the one containing this file). This guide walks you through getting it onto GitHub so you can view it from any device.

> **Why this file exists:** the Laravel app used to carry its own `.git` folder (inside `laravel-app/`), but it was still pointed at the upstream `laravel/laravel` template repo and never actually tracked the real UniLink code. That's been replaced with a fresh, clean repo rooted here at `unilink_fixed/`, covering both the Laravel app and the original Python prototype.

## 1. The first commit is already done

Claude already ran `git init` and made the first few commits for you in this workspace, so **you don't need to run `git add` / `git commit` yourself right now** — that's why those commands "weren't working": there was nothing left to commit (`git commit` with no changes just says `nothing to commit, working tree clean`, which is normal, not an error).

Check the current state any time with:

```bash
git status
git log --oneline
```

`git status` should print `nothing to commit, working tree clean` when there's nothing new, and should **never** show `laravel-app/vendor/`, `laravel-app/node_modules/`, `laravel-app/.env`, `laravel-app/database/database.sqlite`, or `.venv/` — the `.gitignore` files already exclude all of these.

You'll use `git add -A` + `git commit` again in step 5 below, once you've made new changes of your own.

## 3. Create an empty repository on GitHub

1. Go to [github.com/new](https://github.com/new) (sign in first).
2. Repository name: `unilink` (or whatever you prefer).
3. Leave it **empty** — do **not** check "Add a README", "Add .gitignore", or "Choose a license". This repo already has all of that; adding them on GitHub too will cause a conflict when you push.
4. Choose Public or Private, then click **Create repository**.
5. GitHub will show you a page with a URL like `https://github.com/<your-username>/unilink.git` — copy it.

## 4. Connect your local repo to GitHub and push

```bash
git remote add origin https://github.com/<your-username>/unilink.git
git push -u origin main
```

The first push will prompt you to sign in to GitHub (a browser window or a credential prompt, depending on your git setup). Once it finishes, refresh the GitHub page — your code, including the `README.md`, will be viewable there from any browser or device.

### If you'd rather use the GitHub CLI instead of steps 3–4

`gh` (the GitHub CLI) isn't installed on this machine, but if you install it later ([cli.github.com](https://cli.github.com)) you can skip the web UI entirely:

```bash
gh auth login
gh repo create unilink --public --source=. --remote=origin --push
```

## 5. Keeping it updated later

Whenever you make more changes:

```bash
git add -A
git status          # sanity-check what's staged before committing
git commit -m "Describe what changed"
git push
```

## About viewing/running the app itself

- **Viewing the code and docs** works immediately on GitHub once pushed — no extra setup.
- **Running the live app online** (not just viewing code) requires deploying the Laravel app to a PHP-capable host — see [laravel-app/DEPLOYMENT.md](laravel-app/DEPLOYMENT.md) for that separate, optional step (a Dockerfile and docker-compose.yml are already included there).
