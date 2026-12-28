# Mana Clinic product policy

- Until the user explicitly changes this policy, do not display service prices,
  tariffs, price ranges, discounts, or numeric fees on public pages, therapist
  profiles, service cards, articles, SEO metadata, or structured data.
- Keep existing authenticated appointment accounting and payment flows intact.
  Do not interpret SEO or conversion improvements as permission to publish prices.
- Publish only verified clinic credentials, staff roles, medical reviewers,
  article references, and real photos. Do not invent missing trust information.

## Publishing site changes

- For requested Mana Clinic site changes, completing the task includes updating
  the laptop workspace, publishing the scoped commit to GitHub main, and
  verifying the deployment at manaclinic.org. Follow any instructions to keep
  a particular change local.
- Base the release commit on the live GitHub main ref and include only files
  and hunks for the current task. If the working tree has other edits, keep
  those edits in place and prepare the release in an isolated checkout.
- After testing, run `python tools/publish-cpanel.py --base <previous-main> --target <release-commit> --apply`
  from the laptop. For an isolated release repository, pass `--repo <path>`.
  The command lints changed PHP, compares live files before publishing, backs
  up the files it replaces, pushes to GitHub, and checks the public and
  authenticated entry points. Run without `--apply` for preflight only.
- The command uses the laptop's GitHub CLI login and existing private cPanel
  login configuration. If live files have diverged, compare and reconcile the
  affected files before deploying. Production smoke checks use unauthenticated
  GET requests only.
