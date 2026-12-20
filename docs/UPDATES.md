# Getting a phpxe release into every site and app

phpxe is a library: a site or app has a copy of it in `vendor/`, pinned by its `composer.lock`. A new phpxe
reaches a project when that lock file changes, the project is rebuilt and tested, and it is deployed the way it
always is. Two GitHub Actions workflows in this repository make the first half of that happen on their own:

```
xe-deploy pushes the tag v0.1.4
  └─► phpxe: notify-consumers.yml  tells every consumer (a repository_dispatch "phpxe-release")
        └─► consumer: phpxe-update.yml  calls phpxe's update-phpxe.yml:
              composer update acidtumbleweed/phpxe → the tests → a pull request "Update phpxe to v0.1.4"
                └─► merged (by you, or at once with merge: true), then the project's own release path:
                      xepress sites: a release + the in-admin updater · desktop apps: xe-deploy → xe-market
```

Nothing deploys by itself. A pull request is the handover between "phpxe changed" and "this project ships it".

## One-time setup

**In phpxe**, the repository secret `PHPXE_UPDATES_TOKEN`: a fine-grained personal access token (GitHub →
Settings → Developer settings → Personal access tokens → Fine-grained) for all your repositories, with
*Contents: read and write* and *Metadata: read*. A `repository_dispatch` needs write access to the repository it
wakes, which is why the workflow token of phpxe itself can't do it. Nothing else is read with it.

**In each consumer**, the workflow below, and one of:

- Settings → Actions → General → *Workflow permissions*: tick **Allow GitHub Actions to create and approve pull
  requests**. The workflow then runs with the repository's own token: no secret to store.
- Or a repository secret with a personal token, passed as `secrets: token:`. The pull request is then opened
  by you rather than by `github-actions[bot]`, and the repository's own checks run on it (pull requests opened
  with the workflow token don't trigger other workflows).

phpxe is public, so reading it needs no token anywhere.

## Enrolling a repository

Add `.github/workflows/phpxe-update.yml` (xe-developer writes this file into every desktop app it makes, and adds it
to older ones with **Add release files**):

```yaml
# Opens a pull request that updates phpxe when a new version is released (phpxe's docs/UPDATES.md).
name: phpxe update

on:
  repository_dispatch:
    types: [phpxe-release]
  schedule:
    - cron: '17 6 * * 1'      # once a week: for a repository phpxe's own notice can't reach (below)
  workflow_dispatch:

jobs:
  update:
    uses: acidtumbleweed/phpxe/.github/workflows/update-phpxe.yml@main
    permissions:
      contents: write
      pull-requests: write
    with:
      version: ${{ github.event.client_payload.version || '' }}
      extensions: pdo_sqlite, mbstring, gd
      test: composer test
      merge: false
```

Then make phpxe tell it about releases: either add the repository to `.github/phpxe-consumers.txt` here, or give
it the GitHub topic `built-with-phpxe` (the repository's page → the gear next to *About* → Topics; xe-developer's
*Put it on GitHub* sets it). Topics need no change in phpxe, so a new project of ours enrols itself.

**Repositories of other people and organisations** aren't reached that way: the notice is a `repository_dispatch`,
which needs write access to the repository it wakes, and the workflow lists only the repositories of the account
whose token runs it. That's what the `schedule` above is for: the workflow runs once a week on its own, and a run
that finds `composer.lock` already up to date ends without doing anything. Nothing in phpxe has to know the
repository exists. (GitHub pauses scheduled workflows in a repository with no activity for 60 days; a push, or a run
by hand, starts them again.)

`workflow_dispatch` means you can also run it by hand from the repository's Actions tab, any time: it updates to
the newest phpxe the project's constraint allows.

### Inputs

| Input | Default | Meaning |
|---|---|---|
| `version` | `''` | The version announced; names the branch (`phpxe-update/v0.1.4`) and the pull request. Without it, the version in the lock file is used. |
| `packages` | `acidtumbleweed/phpxe` | What `composer update` is given. Add `acidtumbleweed/phpxe-bulma` to carry plugins along. |
| `php` | `8.3` | The PHP the tests run on. |
| `extensions` | `pdo_sqlite, mbstring, gd, zip, sodium, fileinfo` | PHP extensions to install. |
| `setup` | `''` | Shell to run after the update and before the tests: a build, a schema upgrade. |
| `test` | `composer test` | The test command. Its last 40 lines go into the pull request when it fails. |
| `directory` | `.` | Where composer.json is, for a repository whose project is in a sub-folder. |
| `merge` | `false` | Squash-merge the pull request as soon as the tests pass. |

### What happens on a release

1. `composer update <packages>`: if `composer.lock` doesn't change, the run ends ("already up to date"). A library
   that doesn't commit `composer.lock` (phpxe-bulma, for instance) has nothing to pin: the run installs fresh,
   which resolves to the newest phpxe the library allows, runs its tests against that and reports; no pull request.
2. `setup`, then `test`. A failing test doesn't stop the pull request: it's opened with "(tests failed)" in the
   title and the failure in its text, and never merged automatically.
3. The branch `phpxe-update/<version>` and the pull request. A version already proposed with passing tests is
   left alone. A proposal whose tests failed is replaced on the next run: fix the repository on its main branch,
   run "phpxe update" again from its Actions tab, and the old pull request is closed for the new one. A new
   proposal also closes the earlier ones still open (an older version's, or a dev-main one), so each repository
   has at most one phpxe update waiting.

The run's summary (the Actions page) lists the pull request, or why there was none.

## Which repositories, and which merge setting

`.github/phpxe-consumers.txt` lists the current consumers (ours; anyone else's repository updates itself on its
schedule, as above). The recommendation: `merge: false` everywhere that
serves real people (xepress, tcg-merchants), `merge: true` for tools whose test suites you trust to catch a bad
update (the xe-* apps), once the first few pull requests have shown the workflow does what you expect.

## The next step: version ranges

Every consumer requires `"acidtumbleweed/phpxe": "dev-main"`, so an update takes whatever `main` is at the
moment, which at release time is the tag. Pinning a range (`"^0.1"`) would make an update take exactly the release
and nothing newer, and let Composer refuse a breaking major on its own. It's one change per consumer, but
`phpxe-desktop`, `phpxe-bulma` and `phpxe-schema` also require `dev-main`, and Composer can't satisfy `dev-main`
and `^0.1` at once, so those three switch first (or get a branch alias), then the apps. Until then the workflow
works as it is.

## Related

- [AUDIT-2026-12.md](AUDIT-2026-12.md): what changed in the latest phpxe release and why.
- xe-deploy makes the release (the tag) that starts all this; a later xe-deploy feature could release every app
  whose lock file an update changed, in one go.
