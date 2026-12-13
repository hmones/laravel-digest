# Contributing

Contributions are welcome and will be fully credited.

Contributions are accepted via Pull Requests on [Github](https://github.com/hmones/laravel-digest).

# Things you could do
If you want to contribute but do not know where to start, this list provides some starting points.
- Add compatibility with previous versions of Laravel
- Create more tests
- Add configuration options for changing where Facades are stored
- Add force option to override

## Development Setup

After cloning, enable the versioned git hooks so Pint runs before every push:

```bash
composer install
git config core.hooksPath .githooks
```

Useful scripts:

- `composer test` — run the PHPUnit suite
- `composer lint` — check code style (Pint, dry-run)
- `composer fix` — auto-apply code style fixes

CI runs Pint in `--test` mode and will fail the build on any style issue, so running `composer fix` before pushing (or relying on the pre-push hook) is recommended.

## Pull Requests

- **Add tests!** - Your patch won't be accepted if it doesn't have tests.

- **Document any change in behaviour** - Make sure the `readme.md` and any other relevant documentation are kept up-to-date.

- **Consider our release cycle** - We try to follow [SemVer v2.0.0](http://semver.org/). Randomly breaking public APIs is not an option.

- **One pull request per feature** - If you want to do more than one thing, send multiple pull requests.

- **Send coherent history** - Make sure each individual commit in your pull request is meaningful. If you had to make multiple intermediate commits while developing, please [squash them](http://www.git-scm.com/book/en/v2/Git-Tools-Rewriting-History#Changing-Multiple-Commit-Messages) before submitting.


**Happy coding**!