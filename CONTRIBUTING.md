# Contributing

Thank you for helping. This plugin handles untrusted input from the internet, so every change has to keep the guarantees in [docs/security-model.md](docs/security-model.md).

1. **Open an issue first** if you want to change a rule, the data format or the trust model. Rules are defined in [bizcity-platform](https://github.com/hoanganh8389/bizcity-platform) (`docs/standard/BIZCITY-LIBRARY-ACTIVITY-v1.md`) and change there first, with new vectors.
2. **Keep parity.** `tests/run.php` must pass on PHP 7.4 and 8.2 against the current bizcity-platform `main`.
3. **Add a test** for every bug fix: a vector upstream if it is a rule bug, or a case in `tests/run.php` if it is in the WordPress layer.
4. **No new dependencies.** The plugin uses only PHP and WordPress core (sodium comes with WordPress).
5. **Never put real data in tests or issues.** Use the fake ids from the vectors (`gh:<number>`, `demo-org/demo`).

Read [AGENTS.md](AGENTS.md) for the full rules. Report bugs at https://github.com/hoanganh8389/tracking-open-library/issues.
