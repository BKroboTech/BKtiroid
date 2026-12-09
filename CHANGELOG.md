# Değişiklik Günlüğü

Bu projedeki tüm önemli değişiklikler bu dosyada belgelenir.

Biçim [Keep a Changelog](https://keepachangelog.com/tr-TR/1.1.0/) esas alınır ve proje
[Semantik Sürümleme](https://semver.org/lang/tr/) kullanır.

## [Yayınlanmamış]

## [0.0.0] - 2026-12-09

### Eklendi
- Depo iskeleti ve klasör yapısı (SPEC §6.3).
- `.gitignore`, `.gitattributes` (LF satır sonları, release zip hariç tutmaları).
- `composer.json` (PHP ≥ 8.2, PSR-4 `App\` otomatik yükleme, PHPUnit), `phpunit.xml.dist`.
- `config/config.example.php` — yalnızca yer tutucular.
- Tasarım değişkenleri: `public/assets/css/tokens.css` (açık/koyu tema, otomatik + elle seçim).
- Dil dosyası iskeleti: `lang/tr.json`, `lang/en.json`, `lang/de.json`.
- PWA manifest (`public/manifest.webmanifest`) ve hazır uygulama simgeleri (`public/assets/icons/`).
- BKroboTech marka logosu (`public/assets/brand/`).
- CI iskeleti (`.github/workflows/ci.yml`): composer doğrulama, PHP sözdizimi, JSON doğrulama, testler, gitleaks gizli bilgi taraması.
- `README.md` taslağı, `CLAUDE.md`, `docs/SPEC.md` (proje planı), `VERSION`.

[Yayınlanmamış]: https://github.com/BKroboTech/BKtiroid/compare/v0.0.0...HEAD
[0.0.0]: https://github.com/BKroboTech/BKtiroid/releases/tag/v0.0.0
