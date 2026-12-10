# W6D5 – CIA Mentor Review Prompts

> **Status:** `PENDING USER SUBMISSION` — Copy and submit these two prompts into your Cynaris CIA Full Stack / Role Mentor Mode, then apply any suggested feedback before merging your Final PR.

---

## Interaction 1: Technical Documentation, README, Deployment & Architecture Review

Copy and paste into CIA Mentor Mode:

```text
Act as a Senior Full Stack Developer and DevOps Mentor reviewing my Week 6 Day 5 (W6D5) EspoCRM internship submission on branch `feat/w6d5-3m-iranna`.

Please review:
1. Root `README.md` (completeness across setup, Week 5-6 feature summary, architecture diagram, environment variables, Render + Neon PostgreSQL deployment steps, live URL verification, known limitations, and EspoCRM AGPLv3 attribution).
2. Container & cloud startup configuration (`Dockerfile`, `docker-compose.yml`, `.dockerignore`, `docker/railway-entrypoint.sh`, `docker/bootstrap-existing-db.php`, and `week6/day4/DEPLOYMENT.md`).
3. Project directory hygiene (`custom/Espo/Custom/`, `client/custom/src/`, `week5/`, `week6/`, `docs/w6d5/`).

Identify any missing technical details, security risks, or documentation gaps, and tell me what edits to make before my final submission.
```

### Checklist of Possible Feedback to Address After Interaction 1
- [ ] Verify no sensitive hostnames, passwords, or `.env` keys appear anywhere in `README.md` or `DEPLOYMENT.md`.
- [ ] Confirm all internal relative links in `README.md` resolve cleanly on GitHub.
- [ ] Confirm browser-verified live production screenshots are attached under `docs/w6d5/evidence/`.

---

## Interaction 2: Git Workflow, Commits, Evidence & Final PR Review

Copy and paste into CIA Mentor Mode:

```text
Act as a GitHub Code Reviewer evaluating my Week 6 Day 5 (W6D5) Final Pull Request on repository `https://github.com/Irannakumbar/espocrm` (`feat/w6d5-3m-iranna -> master`).

Please review:
1. Git commit history and conventional commit messages (`docs(w6d5): add comprehensive technical documentation` and `docs(w6d5): add demo script and project evidence`), plus upstream sync strategy (`upstream/master` vs internship branches).
2. W6D5 evidence collection (`docs/w6d5/evidence/`), automated test results (PHPUnit Custom: 83 tests / 437 assertions, Core API: 21 tests / 50 assertions, PHPStan level 8: 0 errors), and 180-second demo script (`docs/w6d5/DEMO_SCRIPT.md`).
3. Final PR title (`docs: Complete W6D5 Technical Documentation and Demo Submission`) and PR description completeness (overview, deployment status, features, tests, evidence, demo video link status, and known limitations).

Flag any commit hygiene issues, missing evidence, or PR improvements I should fix before final evaluation.
```

### Checklist of Possible Feedback to Address After Interaction 2
- [ ] Confirm demo video link in the PR description is updated once recorded and uploaded.
- [ ] Confirm earlier open PRs (`PR #1` / `PR #2`) are cleaned up or documented cleanly so there are no conflicting submissions.
- [ ] Confirm untracked local helper files (`cron.bat`, `week5/day4/*reference.txt`) remain excluded from W6D5 commits.
