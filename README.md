# Category Issue

Show the issue number, year, and a link to the issue beside the page range in OJS category listings.

- Bulgarian: **Бр. 3 (2026) · 277–291**
- English: **No. 3 (2026) · 277–291**
- The issue label links to the published issue.
- When an article has no page range, the issue link appears below its authors.
- Missing, unpublished, and other-journal issues are omitted.
- Page-range formatting changes only the display, not the stored metadata.

The plugin uses the current publication's issue assignment. The label follows the active interface language. Bulgarian and English translations are included.

## Compatibility

- Supports **OJS 3.4.0-4** and **OJS 3.5.0.6**, with the **Default Theme**.
- Bulgarian (`bg`) and English (`en`) are included.
- Other patch releases and themes need separate testing.
- See [Compatibility checks](COMPATIBILITY.md) for environments, results, and test scope.

The theme must render `frontend/pages/catalogCategory.tpl` and the `Templates::Issue::Issue::Article` hook. Positioning uses `.obj_article_summary`, `.meta`, `.authors`, and `.pages`. Without JavaScript, the issue link remains at the end of the article summary.

## Installation

1. Download `categoryIssue-1.0.3.0.tar.gz` from [Releases](https://github.com/theVelislavKolesnichenko/ojs-category-issue/releases/latest).
2. Sign in to OJS as a site administrator.
3. Open **Settings → Website → Plugins → Installed Plugins → Upload a New Plugin**.
4. Upload the `.tar.gz` archive and save.
5. Enable **Issue in Categories** in the generic plugins list.

Use the attached installation archive. GitHub's automatic **Source code (zip/tar.gz)** downloads contain the repository layout and are not OJS installation packages.

If the plugin is already installed, use its upgrade action when available. Back up your installation before upgrading. No plugin settings are required.

Disabling the plugin removes its output on subsequent page loads. It does not change OJS core files, theme files, or stored publication data.

## Testing

Run with PHP 8.2 or 8.3:

```sh
php tests/plugin.php 3.4
php tests/plugin.php 3.5
node --check categoryIssue/js/categoryIssue.js
```

The tests use the actual issue classes from OJS 3.4.0-4 and OJS 3.5.0.6 and doubles for the surrounding framework. They cover issue labels in both languages, URL generation, journal boundaries, missing and unpublished issues, escaping, and repeated rendering.

The commands above run standalone tests. A separate OJS 3.5.0.6 integration check covered both languages, actual PostgreSQL queries, and the rendered issue, category, and archive pages. See [Compatibility checks](COMPATIBILITY.md).

## Building an installation archive

Python 3.9 or later is required; no third-party packages are needed.

```sh
python build.py
```

The archive and `SHA256SUMS.txt` are written to `dist/`. The build checks translation keys, archive paths, and packaged file contents. Tests and repository documentation are excluded from the installation archive.

## Support and contributions

Report problems through [GitHub Issues](https://github.com/theVelislavKolesnichenko/ojs-category-issue/issues). Include your OJS and PHP versions, theme name, steps to reproduce, and any relevant error message with credentials and personal data removed.

Maintainer: [Velislav Kolesnichenko](https://github.com/theVelislavKolesnichenko). Development used AI-assisted tools; the test scope and verified compatibility are described above.

## License

GNU General Public License, version 3 only (`GPL-3.0-only`). See [LICENSE](LICENSE) and [NOTICE](NOTICE).

## На български

Плъгинът показва номер и година на броя с връзка към него до страниците на статията в категориите: **Бр. 3 (2026) · 277–291**. Когато няма страници, връзката се показва под авторите.

Изтеглете готовия `.tar.gz` архив от **Releases**, качете го през **Настройки → Уебсайт → Плъгини** и включете **„Брой на публикацията в категориите“**. Етикетите на менюто може да се различават според превода.

Поддържа **OJS 3.4.0-4** и **OJS 3.5.0.6** със стандартната тема на български и английски. Проверените среди и обхватът на тестовете са описани в [COMPATIBILITY.md](COMPATIBILITY.md).
