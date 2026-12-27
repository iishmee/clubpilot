# ClubPilot browser acceptance

The browser harness uses Playwright 1.66.1 and installed Chrome. It changes no Composer or application npm dependencies. All identities, payments, receipts and uploads are fictional. Fresh databases, keys, passwords, logs and upload storage are created under a new temporary directory; no existing application database is reset.

The final evidence committed under `docs/visual-acceptance/` was produced using this harness against the same three independent viewport fixture copies. The confirmed application fixes are presentation-only. See `docs/VISUAL_ACCEPTANCE_REPORT.md` for scope, actual results and before/after evidence.

## Reproduce on macOS

Ensure ports 8770–8772 are free, PHP/Composer dependencies are installed, and Chrome is installed. From the repository root:

```sh
npm install --prefix /private/tmp/clubpilot-visual-tools playwright@1.66.1
export CLUBPILOT_VISUAL_DIR="$(python3 tests/Browser/setup.py)"
export PLAYWRIGHT_MODULE_PATH=/private/tmp/clubpilot-visual-tools/node_modules/playwright
```

The setup script prints only its temporary workspace path. Credentials remain in mode-0600 settings files outside Git. It starts three local servers and records their PIDs in that workspace. Wait for each server's `server.log` to confirm it is listening before starting the tests. The `CLUBPILOT_VISUAL_ACCEPTANCE=1` fixture guard and exact `clubpilot_demo.sqlite` filename prevent accidental fixture execution on the normal application database.

Run each workflow once on its independent fixture snapshot:

```sh
VISUAL_VIEWPORT=desktop VISUAL_RUN_LABEL=accepted ACCEPTANCE_BASE_URL=http://127.0.0.1:8770 ACCEPTANCE_SETTINGS="$CLUBPILOT_VISUAL_DIR/accepted-desktop/settings.json" node tests/Browser/workflows.mjs
VISUAL_VIEWPORT=tablet VISUAL_RUN_LABEL=accepted ACCEPTANCE_BASE_URL=http://127.0.0.1:8771 ACCEPTANCE_SETTINGS="$CLUBPILOT_VISUAL_DIR/accepted-tablet/settings.json" node tests/Browser/workflows.mjs
VISUAL_VIEWPORT=mobile VISUAL_RUN_LABEL=accepted ACCEPTANCE_BASE_URL=http://127.0.0.1:8772 ACCEPTANCE_SETTINGS="$CLUBPILOT_VISUAL_DIR/accepted-mobile/settings.json" node tests/Browser/workflows.mjs
VISUAL_PHASE=final ACCEPTANCE_BASE_URL=http://127.0.0.1:8770 node tests/Browser/visual-acceptance.mjs
ACCEPTANCE_BASE_URL=http://127.0.0.1:8770 node tests/Browser/navigation.mjs
```

Each workflow signs all six roles in through the real login form. The scheduled-publication check invokes the actual Artisan command with the corresponding isolated database environment. Test times are derived from the current clock; the operating-system/application clock is not changed. Each workflow is stateful: use a new setup workspace for a full rerun. Screenshots, downloads and JSON results are written under `$CLUBPILOT_VISUAL_DIR/artifacts`.

Full-page screenshots preserve each configured viewport's layout and show content below its initial height. Sticky headers/toasts in workflow screenshots may reflect the current scroll position; the gallery captures navigated pages at their initial position. Responsive tables intentionally scroll inside their containers. This is Chrome viewport emulation, not a claim of native Safari/Android testing or a formal accessibility audit.

Stop only the local server processes recorded by this setup when finished. Retain or remove the disposable workspace through your normal local file-management process; do not substitute an application database into these commands. Never commit the workspace's settings, cookies or database files.
