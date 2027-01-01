# WorkTimeFlow dependency license review

Reviewed on 2027-01-01 at HEAD `cbacd05` with local profile changes.
The SHA-256 of `composer.lock` was `d69a861741d01f11b7e768824abdbcca64a8e6e4f9eef4db716ba24e470e2242`.

## Decision for the maintainers

All 17 bundles registered in [config/bundles.php](../config/bundles.php) declare MIT.
All 150 locked Composer packages declare open source licenses. No package-level
license identified here requires replacing a bundle to release the application
code under MIT. Third-party components retain their own terms.

The [README](../README.md) already describes an MIT release. [composer.json](../composer.json)
declares `proprietary`. There is no tracked root license file. Commit `4f8a8b5`
removed `LICENSE.md`. The previous MIT notice named “Hest Test” in 2025.
Verify the rights holder, dates, prior notices and contributor permissions before
choosing the final notice. Preserve any valid earlier grants and attributions.
If MIT is confirmed, publish the complete MIT text at the root and align the
README and Composer metadata. This review does not change the project's license.

## Scope and evidence

| Composer group | MIT | BSD-3-Clause | LGPL-3.0-only | Total |
| --- | ---: | ---: | ---: | ---: |
| Standard install excluding dev | 109 | 1 | 1 | 111 |
| Additional development and test packages | 14 | 25 | 0 | 39 |
| Total | 123 | 26 | 1 | 150 |

Compared names and versions in [composer.lock](../composer.lock) with
`vendor/composer/installed.json`, checked package manifests and screened the
top-level license texts for the declared license family. The tables below link
to the corresponding upstream license paths at locked source revisions. Links
are generated from lock metadata and local filenames. The evidence comes from
the local files. The bundle table is a subset of the 150 packages.
The Dockerfile requests `--no-dev`. A package in the standard install may still
be a build tool. No file-by-file provenance audit or image scan was performed.

## Release checklist

- **Source repository.** Keep the package manifests and lockfile. The repository
  does not track `vendor/`. Review copied code and assets that are committed
  directly. Include the project's own license and applicable third-party notices.
- **Packaged app, compiled frontend or Docker image.** Check the actual shipped
  files. Retain the copyright and permission notices for [MIT](https://opensource.org/license/mit)
  code. For [BSD-3-Clause](https://opensource.org/license/bsd-3-clause), preserve
  the notice, conditions and disclaimer in source and reproduce them in the
  documentation or other materials accompanying binaries. Do not imply endorsement.
  Include notices with generated JS and CSS when distributing substantial portions.
  This inventory alone does not supply the required license texts.
- **PHPWord 1.4.0.** Word import and export use this library. When distributing
  a combined work, prominently identify PHPWord and its license. Retain
  `vendor/phpoffice/phpword/{LICENSE,COPYING,COPYING.LESSER}`. Account for the
  source and replacement requirements of [LGPL v3, sections 2 and 4](https://opensource.org/license/lgpl-3-0).
  One practical route is to provide the corresponding application and library
  source with instructions for rebuilding with a modified library. Keep library
  modifications under the applicable license and allow debugging of those changes.
  If the app shows copyright notices at runtime, include the library notice and
  directions to the license texts there too. Review the final distribution format.
- **Build from a clean checkout.** The local vendor tree includes duplicate files
  such as `vendor/phpoffice/phpword/LICENSE 2` and `src 2`. The Docker build
  excludes local `vendor/` via `.dockerignore`. Avoid publishing that local tree.
- **Other material.** Verify provenance and redistribution rights for the 44
  tracked SVG, PNG and ICO files under `assets/icons` and `assets/images`, inline
  artwork, and three Word templates in `upload-templates/`. Check third-party
  brand guidelines separately. Review included data sets, fonts and other embedded
  resources before distribution. The development WebProfiler bundle includes
  Tabler icons under MIT and JetBrains Mono under SIL OFL 1.1 according to its
  `Resources/views/Icon/LICENSE.txt` and `Resources/fonts/LICENSE.txt`.
- **Infrastructure.** If distributing images or tools, inventory the final image
  layers and their own notices separately. This package review excludes PHP and
  extensions, OS packages, the FrankenPHP base, Composer executable, MariaDB,
  Mailpit, browser drivers and the contents of standalone build binaries.

## Frontend

The versions in [importmap.php](../importmap.php) and the installed AssetMapper
metadata agree. Tailwind is pinned in the bundle configuration and its generated
CSS banner reports the same version. The three npm release manifests declare MIT.

| Component | Version | License | Evidence |
| --- | --- | --- | --- |
| Hotwired Stimulus | 3.2.2 | MIT | [npm](https://registry.npmjs.org/@hotwired/stimulus/3.2.2) |
| Hotwired Turbo | 8.0.23 | MIT | [npm](https://registry.npmjs.org/@hotwired/turbo/8.0.23) |
| Tailwind CSS | 4.1.11 | MIT | [npm](https://registry.npmjs.org/tailwindcss/4.1.11) |
| Symfony Stimulus loader | v3.6.0 | MIT | Local `vendor/symfony/stimulus-bundle/assets/LICENSE` |

The Stimulus loader is part of the Composer bundle. The local Symfony UX Turbo
assets also carry an MIT file. The editor uses Tiptap 3.35.4 and Prism 1.30.0. All 35 additional npm
packages declared MIT in their pinned npm manifests. The import map also lists
subpaths and stylesheets from the same packages. Symfony UX Dropzone assets
are delivered by the MIT bundle below.

## Registered Symfony bundles (17)

| Package | Version | Dependency | License |
| --- | --- | --- | --- |
| babdev/pagerfanta-bundle | v4.7.0 | Direct | [MIT](https://github.com/BabDev/PagerfantaBundle/blob/11718785bb773e44da2ec295cdc3540706b1edf5/LICENSE) |
| doctrine/doctrine-bundle | 3.3.2 | Direct | [MIT](https://github.com/doctrine/DoctrineBundle/blob/e6cd6aca912a5701fdc9bf4f0ad8f18f3f1448ed/LICENSE) |
| doctrine/doctrine-migrations-bundle | 4.0.1 | Direct | [MIT](https://github.com/doctrine/DoctrineMigrationsBundle/blob/43e9212c7441178e3748580e53f88c08f4e70e5f/LICENSE) |
| symfony/framework-bundle | v8.1.15 | Direct | [MIT](https://github.com/symfony/framework-bundle/blob/8440cb1e1464709603e9709e04e220720b349822/LICENSE) |
| symfony/monolog-bundle | v4.1.0 | Direct | [MIT](https://github.com/symfony/monolog-bundle/blob/a22de65db405738364af77310761fdd0dce7a40e/LICENSE) |
| symfony/security-bundle | v8.1.15 | Direct | [MIT](https://github.com/symfony/security-bundle/blob/2e9c9c680d0df6f4d8d39af3f33b2ad3b471c4be/LICENSE) |
| symfony/stimulus-bundle | v3.6.0 | Direct | [MIT](https://github.com/symfony/stimulus-bundle/blob/3a042de9aff0ce706990c8cccd70661222c06e9e/LICENSE) |
| symfony/twig-bundle | v8.1.14 | Direct | [MIT](https://github.com/symfony/twig-bundle/blob/bfcb50ab0e7a5a93e4f73b2a600235578219e708/LICENSE) |
| symfony/ux-dropzone | v3.9.0 | Direct | [MIT](https://github.com/symfony/ux-dropzone/blob/7b159197fa18f320645a86d993b5dc524ea5b9e3/LICENSE) |
| symfony/ux-icons | v3.9.1 | Direct | [MIT](https://github.com/symfony/ux-icons/blob/898bc7b89fc58db8ac86f40c3ba5ae731636af62/LICENSE) |
| symfony/ux-turbo | v3.9.1 | Direct | [MIT](https://github.com/symfony/ux-turbo/blob/56c01d9a854dfbb039f73f8f78e5757eae2ae586/LICENSE) |
| symfonycasts/tailwind-bundle | v0.12.0 | Direct | [MIT](https://github.com/SymfonyCasts/tailwind-bundle/blob/17c85e25d3ceb54b8599e8ca4c5b67c485f2a48a/LICENSE) |
| twig/extra-bundle | v3.29.0 | Direct | [MIT](https://github.com/twigphp/twig-extra-bundle/blob/aaa2993e19293a99240c4c61aa461d743b0dd569/LICENSE) |
| doctrine/doctrine-fixtures-bundle | 4.3.1 | Direct dev | [MIT](https://github.com/doctrine/DoctrineFixturesBundle/blob/9e013ed10d49bf7746b07204d336384a7d9b5a4d/LICENSE) |
| symfony/debug-bundle | v8.1.0 | Direct dev | [MIT](https://github.com/symfony/debug-bundle/blob/2da1f202b38f646dbee032529cfd8e727cd12cd1/LICENSE) |
| symfony/maker-bundle | 1.68.0 | Direct dev | [MIT](https://github.com/symfony/maker-bundle/blob/1b0fb459594fdeb1d183065451c5e954babeb16c/LICENSE) |
| symfony/web-profiler-bundle | v8.1.9 | Direct dev | [MIT](https://github.com/symfony/web-profiler-bundle/blob/481a6d4b0b6bce7e83573576abcf01d9674cd934/LICENSE) |

## Other standard packages (98)

| Package | Version | Dependency | License |
| --- | --- | --- | --- |
| composer/semver | 3.5.2 | Transitive | [MIT](https://github.com/composer/semver/blob/9dfce66f1e97360ea5e6d3e38ab14277e4cc591e/LICENSE) |
| doctrine/collections | 3.1.0 | Transitive | [MIT](https://github.com/doctrine/collections/blob/7c2f25ed928553a3de389ccb99aa46c0eedb2d4d/LICENSE) |
| doctrine/dbal | 4.5.0 | Transitive | [MIT](https://github.com/doctrine/dbal/blob/c435cd7ea33e17d2a89288caf994cf3d4549b879/LICENSE) |
| doctrine/deprecations | 1.2.0 | Transitive | [MIT](https://github.com/doctrine/deprecations/blob/d2e16653a734c8784c1851ad68b02f997b53ca82/LICENSE) |
| doctrine/event-manager | 2.1.1 | Transitive | [MIT](https://github.com/doctrine/event-manager/blob/dda33921b198841ca8dbad2eaa5d4d34769d18cf/LICENSE) |
| doctrine/inflector | 2.1.0 | Transitive | [MIT](https://github.com/doctrine/inflector/blob/6d6c96277ea252fc1304627204c3d5e6e15faa3b/LICENSE) |
| doctrine/instantiator | 2.1.0 | Transitive | [MIT](https://github.com/doctrine/instantiator/blob/23da848e1a2308728fe5fdddabf4be17ff9720c7/LICENSE) |
| doctrine/lexer | 3.0.3 | Transitive | [MIT](https://github.com/doctrine/lexer/blob/71d305eaa6480d3d3460c7d053d1da7749fa9cca/LICENSE) |
| doctrine/migrations | 3.9.8 | Transitive | [MIT](https://github.com/doctrine/migrations/blob/eb0b9ce3f999d720fa73037bbd06977ea34b76a0/LICENSE) |
| doctrine/orm | 3.7.5 | Direct | [MIT](https://github.com/doctrine/orm/blob/00c2fd70da291cca1ec75f4dae5344fe3df588fa/LICENSE) |
| doctrine/persistence | 4.2.1 | Transitive | [MIT](https://github.com/doctrine/persistence/blob/d8293831c5b99449b2f63eb1e1bbdc202118daa6/LICENSE) |
| doctrine/sql-formatter | 1.5.4 | Transitive | [MIT](https://github.com/doctrine/sql-formatter/blob/9563949f5cd3bd12a17d12fb980528bc141c5806/LICENSE.txt) |
| egulias/email-validator | 4.0.5 | Transitive | [MIT](https://github.com/egulias/EmailValidator/blob/9bef884e12278a7b89b64adbfb9379c021d3c102/LICENSE) |
| league/uri | 7.10.1 | Transitive | [MIT](https://github.com/thephpleague/uri/blob/c376d3a2e99e6dee74708116fa8424dbec77021b/LICENSE) |
| league/uri-interfaces | 7.10.1 | Transitive | [MIT](https://github.com/thephpleague/uri-interfaces/blob/fc6586f439980add067357477e4f6d7be4209ab0/LICENSE) |
| monolog/monolog | 3.14.0 | Transitive | [MIT](https://github.com/Seldaek/monolog/blob/e371dd283fca4d46506428fef72ba85f49b60530/LICENSE) |
| pagerfanta/core | v4.10.0 | Transitive | [MIT](https://github.com/Pagerfanta/core/blob/5fceafafedf5a78080c4ee82ab36e32c6d614b8e/LICENSE) |
| pagerfanta/doctrine-orm-adapter | v4.10.0 | Direct | [MIT](https://github.com/Pagerfanta/doctrine-orm-adapter/blob/16db882fde8707ed7cd0f413a9d08969c8ff595d/LICENSE) |
| pagerfanta/twig | v4.10.0 | Direct | [MIT](https://github.com/Pagerfanta/twig/blob/bb752154488ed04ab3609f6819ae1dad93e043c2/LICENSE) |
| phpdocumentor/reflection-common | 2.2.1 | Transitive | [MIT](https://github.com/phpDocumentor/ReflectionCommon/blob/ee15a5a2022c8383906b225055e9496a6a5e6e3b/LICENSE) |
| phpdocumentor/reflection-docblock | 6.0.3 | Direct | [MIT](https://github.com/phpDocumentor/ReflectionDocBlock/blob/7bae67520aa9f5ecc506d646810bd40d9da54582/LICENSE) |
| phpdocumentor/type-resolver | 2.1.0 | Transitive | [MIT](https://github.com/phpDocumentor/TypeResolver/blob/dbe2133bb23e2e33a6834f4ed417f24a1b167769/LICENSE) |
| phpoffice/math | 0.3.0 | Transitive | [MIT](https://github.com/PHPOffice/Math/blob/fc31c8f57a7a81f962cbf389fd89f4d9d06fc99a/LICENSE) |
| phpoffice/phpword | 1.4.0 | Direct | [LGPL-3.0-only](https://github.com/PHPOffice/PHPWord/blob/6d75328229bc93790b37e93741adf70646cea958/LICENSE) |
| phpstan/phpdoc-parser | 2.3.6 | Direct | [MIT](https://github.com/phpstan/phpdoc-parser/blob/1427af4647235b4a73b13940b1f1258d3584f36e/LICENSE) |
| psr/cache | 3.0.0 | Transitive | [MIT](https://github.com/php-fig/cache/blob/aa5030cfa5405eccfdcb1083ce040c2cb8d253bf/LICENSE.txt) |
| psr/clock | 1.0.0 | Transitive | [MIT](https://github.com/php-fig/clock/blob/e41a24703d4560fd0acb709162f73b8adfc3aa0d/LICENSE) |
| psr/container | 2.0.2 | Transitive | [MIT](https://github.com/php-fig/container/blob/c71ecc56dfe541dbd90c5360474fbc405f8d5963/LICENSE) |
| psr/event-dispatcher | 1.0.0 | Transitive | [MIT](https://github.com/php-fig/event-dispatcher/blob/dbefd12671e8a14ec7f180cab83036ed26714bb0/LICENSE) |
| psr/http-factory | 1.1.0 | Transitive | [MIT](https://github.com/php-fig/http-factory/blob/2b4765fddfe3b508ac62f829e852b1501d3f6e8a/LICENSE) |
| psr/http-message | 2.0 | Transitive | [MIT](https://github.com/php-fig/http-message/blob/402d35bcb92c70c026d1a6a9883f06b2ead23d71/LICENSE) |
| psr/link | 2.0.1 | Transitive | [MIT](https://github.com/php-fig/link/blob/84b159194ecfd7eaa472280213976e96415433f7/LICENSE.md) |
| psr/log | 3.0.2 | Transitive | [MIT](https://github.com/php-fig/log/blob/f16e1d5863e37f8d8c2a01719f5b34baa2b714d3/LICENSE) |
| symfony/asset | v8.1.0 | Direct | [MIT](https://github.com/symfony/asset/blob/4bd4d143b7e53f40d45877df52eb2b18282bdac4/LICENSE) |
| symfony/asset-mapper | v8.1.9 | Direct | [MIT](https://github.com/symfony/asset-mapper/blob/0842b428dca2e1cff36226b5438807eb73484743/LICENSE) |
| symfony/cache | v8.1.15 | Transitive | [MIT](https://github.com/symfony/cache/blob/9955e25447bb1952be769edbd0915312343e0942/LICENSE) |
| symfony/cache-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/cache-contracts/blob/af26a91232085b7edd4e04be62f75e7c25159ece/LICENSE) |
| symfony/clock | v8.1.9 | Transitive | [MIT](https://github.com/symfony/clock/blob/945ea3b64d6da9c1c2c354fe5c07b27455df6442/LICENSE) |
| symfony/config | v8.1.15 | Transitive | [MIT](https://github.com/symfony/config/blob/6bd333b54b79bc5cce8129b59018bc0f179e9165/LICENSE) |
| symfony/console | v8.1.9 | Direct | [MIT](https://github.com/symfony/console/blob/630e74196a2635ec0f06c12bd3fb47cfedf85157/LICENSE) |
| symfony/dependency-injection | v8.1.15 | Transitive | [MIT](https://github.com/symfony/dependency-injection/blob/351e4d1b5688aa08b4dad69b237240306f0ce6f6/LICENSE) |
| symfony/deprecation-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/deprecation-contracts/blob/feb1edf4e546af3b85c5caebe8359a20db230ca3/LICENSE) |
| symfony/doctrine-bridge | v8.1.12 | Transitive | [MIT](https://github.com/symfony/doctrine-bridge/blob/00988ef7b0efd7dae2cddddb0f83daa3e7f4c1e1/LICENSE) |
| symfony/doctrine-messenger | v8.1.9 | Direct | [MIT](https://github.com/symfony/doctrine-messenger/blob/752f76a5c24fb783dd6be2cc9b2491a88ad19789/LICENSE) |
| symfony/dotenv | v8.1.6 | Direct | [MIT](https://github.com/symfony/dotenv/blob/4ea87b35c75f7052309ec9735c0eb5c1fd7d2182/LICENSE) |
| symfony/error-handler | v8.1.15 | Transitive | [MIT](https://github.com/symfony/error-handler/blob/364e9cf1a14921ec6fef3bda28a78a4edef28204/LICENSE) |
| symfony/event-dispatcher | v8.1.5 | Transitive | [MIT](https://github.com/symfony/event-dispatcher/blob/7458da64220376b2e0dc2d8451bf43382c1ad297/LICENSE) |
| symfony/event-dispatcher-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/event-dispatcher-contracts/blob/658e29751424da3ef4758c60f769e59d1b2981eb/LICENSE) |
| symfony/expression-language | v8.1.15 | Direct | [MIT](https://github.com/symfony/expression-language/blob/30652032b5eaf3a371f537235d2e33777ffaa689/LICENSE) |
| symfony/filesystem | v8.1.15 | Transitive | [MIT](https://github.com/symfony/filesystem/blob/b7c5246204a78326afd94d85e0b71eb0c28cb01e/LICENSE) |
| symfony/finder | v8.1.15 | Transitive | [MIT](https://github.com/symfony/finder/blob/7879d2c6571d6952f1bb88dad51c6fd959da1709/LICENSE) |
| symfony/flex | v2.11.0 | Direct | [MIT](https://github.com/symfony/flex/blob/4a6d98eea3ebc7f68d82810cb682eedca2649e99/LICENSE) |
| symfony/form | v8.1.15 | Direct | [MIT](https://github.com/symfony/form/blob/7d22c8b1510ba0910924b5bd6194424da8292bf6/LICENSE) |
| symfony/html-sanitizer | v8.1.16 | Direct | [MIT](https://github.com/symfony/html-sanitizer/blob/1af92e3557dee2a32686d32b73a51fd02c247fa9/LICENSE) |
| symfony/http-client | v8.1.15 | Direct | [MIT](https://github.com/symfony/http-client/blob/84fe6e9983e65ee327a63fe36a148e3f7fe73365/LICENSE) |
| symfony/http-client-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/http-client-contracts/blob/f9f94260f787446c6fd430b2ae1969fe41ae1ba8/LICENSE) |
| symfony/http-foundation | v8.1.15 | Transitive | [MIT](https://github.com/symfony/http-foundation/blob/0eabb884b775ca1a9013466573135ea94063c220/LICENSE) |
| symfony/http-kernel | v8.1.15 | Transitive | [MIT](https://github.com/symfony/http-kernel/blob/6fb79f02b108318714ef06c4f474e3a93784fc9a/LICENSE) |
| symfony/intl | v8.1.5 | Direct | [MIT](https://github.com/symfony/intl/blob/9a8ba3a0af4db32bf228ca841c319d5dc97f7d02/LICENSE) |
| symfony/mailer | v8.1.15 | Direct | [MIT](https://github.com/symfony/mailer/blob/ea806921effd40ebd06303d16c7a237567e61424/LICENSE) |
| symfony/messenger | v8.1.9 | Transitive | [MIT](https://github.com/symfony/messenger/blob/10cd7a8d31a3942c05d874225a05b9248e8e7626/LICENSE) |
| symfony/mime | v8.1.15 | Direct | [MIT](https://github.com/symfony/mime/blob/ca9fd32aa7db6c4040516e7162e7fb9cb60d92e1/LICENSE) |
| symfony/monolog-bridge | v8.1.15 | Transitive | [MIT](https://github.com/symfony/monolog-bridge/blob/fcef95457becede1c0cefc17b9fbc1f2344a13fc/LICENSE) |
| symfony/notifier | v8.1.5 | Direct | [MIT](https://github.com/symfony/notifier/blob/fdb4670b8b4183c3ff45381e93343823cb9e17ea/LICENSE) |
| symfony/options-resolver | v8.1.10 | Transitive | [MIT](https://github.com/symfony/options-resolver/blob/68cc43038d234c69d510c62f37bd0058b40d548a/LICENSE) |
| symfony/password-hasher | v8.1.0 | Transitive | [MIT](https://github.com/symfony/password-hasher/blob/6934d16beaa4677f2c4584229fff1b51099dd7af/LICENSE) |
| symfony/polyfill-deepclone | v1.44.1 | Transitive | [MIT](https://github.com/symfony/polyfill-deepclone/blob/cd7a13b7105f67b3a4c72fc1ba7809053804353a/LICENSE) |
| symfony/polyfill-intl-grapheme | v1.44.1 | Transitive | [MIT](https://github.com/symfony/polyfill-intl-grapheme/blob/68f4e4ee12c3f5195dc32ba01e9a2fb56c998ea9/LICENSE) |
| symfony/polyfill-intl-icu | v1.44.1 | Transitive | [MIT](https://github.com/symfony/polyfill-intl-icu/blob/db3908fddc18608cda2443a800ec8b0d1549ce06/LICENSE) |
| symfony/polyfill-intl-idn | v1.43.0 | Transitive | [MIT](https://github.com/symfony/polyfill-intl-idn/blob/533d68cf99c8f8ee2e8893c59ed59192e92cfd74/LICENSE) |
| symfony/polyfill-intl-normalizer | v1.43.0 | Transitive | [MIT](https://github.com/symfony/polyfill-intl-normalizer/blob/ebd57ccc7edb93d632e184efbe7693d2517bab3b/LICENSE) |
| symfony/polyfill-mbstring | v1.44.1 | Transitive | [MIT](https://github.com/symfony/polyfill-mbstring/blob/405fab322b57b5de45db8af1b1ef00d2190c8637/LICENSE) |
| symfony/polyfill-php85 | v1.44.0 | Transitive | [MIT](https://github.com/symfony/polyfill-php85/blob/94c794cb5ba51784bc259f11e9f128593297d8dc/LICENSE) |
| symfony/polyfill-php86 | v1.43.0 | Transitive | [MIT](https://github.com/symfony/polyfill-php86/blob/8840df45b24f33a49dc419fa18dc0057231ae1d8/LICENSE) |
| symfony/process | v8.1.15 | Direct | [MIT](https://github.com/symfony/process/blob/40b982efba3bbccf83995c31cd27d0dfa52b7335/LICENSE) |
| symfony/property-access | v8.1.15 | Direct | [MIT](https://github.com/symfony/property-access/blob/a4304cccffe1897a1c9785ddf359461f26b83cca/LICENSE) |
| symfony/property-info | v8.1.15 | Direct | [MIT](https://github.com/symfony/property-info/blob/923d71257b56972d3a4ce048ec2d12c48ffae3ea/LICENSE) |
| symfony/routing | v8.1.15 | Transitive | [MIT](https://github.com/symfony/routing/blob/dea9ec7d0c1d1aeec08a3fb83930c9c5e428f643/LICENSE) |
| symfony/runtime | v8.1.9 | Direct | [MIT](https://github.com/symfony/runtime/blob/8670c7b20dacb5b1bcc07891dc35546376685af1/LICENSE) |
| symfony/security-core | v8.1.15 | Transitive | [MIT](https://github.com/symfony/security-core/blob/2b2a739e65e653117095aab89ea577c9dc373a9a/LICENSE) |
| symfony/security-csrf | v8.1.0 | Transitive | [MIT](https://github.com/symfony/security-csrf/blob/c865a8ee0d30b14545d7e5349b8e443f4fa9dc3f/LICENSE) |
| symfony/security-http | v8.1.15 | Transitive | [MIT](https://github.com/symfony/security-http/blob/6bdf337c95ed16ea24e1ba47ae7c156ba80c0cc3/LICENSE) |
| symfony/serializer | v8.1.15 | Direct | [MIT](https://github.com/symfony/serializer/blob/d3c6a59688ad81cf4d5e3837b7111adb3e9563e4/LICENSE) |
| symfony/service-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/service-contracts/blob/052852a96fd5e5ebdb617dba22031e41a3300fb5/LICENSE) |
| symfony/stopwatch | v8.1.0 | Direct dev | [MIT](https://github.com/symfony/stopwatch/blob/21c07b026905d596e8379caeb115d87aa479499d/LICENSE) |
| symfony/string | v8.1.15 | Direct | [MIT](https://github.com/symfony/string/blob/03e3f45a4dfcd08cd6ea0577933961eb81cbc20b/LICENSE) |
| symfony/translation | v8.1.5 | Direct | [MIT](https://github.com/symfony/translation/blob/d9e1caba0d6b6f9a26710af8a2f88d37f001215a/LICENSE) |
| symfony/translation-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/translation-contracts/blob/0a3ae917402632fcba2aeddae9c98332f3d7dd05/LICENSE) |
| symfony/twig-bridge | v8.1.14 | Transitive | [MIT](https://github.com/symfony/twig-bridge/blob/9b7a2d4004001e9a5192b6b21cf8c3a22d5b2f04/LICENSE) |
| symfony/type-info | v8.1.14 | Transitive | [MIT](https://github.com/symfony/type-info/blob/b9a6dad93c9b3bc61fe3f0324250f842ffc30b42/LICENSE) |
| symfony/validator | v8.1.15 | Direct | [MIT](https://github.com/symfony/validator/blob/52f1475934438a00dce8a6b9748efab9e8423a04/LICENSE) |
| symfony/var-dumper | v8.1.14 | Transitive | [MIT](https://github.com/symfony/var-dumper/blob/94a23778c3908e3f212c1e8d9738fbb7298769df/LICENSE) |
| symfony/var-exporter | v8.1.15 | Transitive | [MIT](https://github.com/symfony/var-exporter/blob/b46ac404b583dff14b422810d5e824ac3077e925/LICENSE) |
| symfony/web-link | v8.1.0 | Direct | [MIT](https://github.com/symfony/web-link/blob/87ca04297acf837a1de25d3f6c31b9551235dcbd/LICENSE) |
| symfony/yaml | v8.1.11 | Direct | [MIT](https://github.com/symfony/yaml/blob/e8266f55160f674f290a5f567cb55e11e21f921b/LICENSE) |
| twig/html-extra | v3.32.0 | Transitive | [MIT](https://github.com/twigphp/html-extra/blob/1831727b582e0e12f4bf57dd81a80735c8d887df/LICENSE) |
| twig/twig | v3.32.1 | Direct | [BSD-3-Clause](https://github.com/twigphp/Twig/blob/8e37d923b298a6a82023b741ec49db46bf443689/LICENSE) |
| webmozart/assert | 2.5.0 | Transitive | [MIT](https://github.com/webmozarts/assert/blob/8a163706bbcac613733dba03f51e13b5eb1bb819/LICENSE) |

## Other development and test packages (35)

| Package | Version | Dependency | License |
| --- | --- | --- | --- |
| dbrekelmans/bdi | 1.4.1 | Direct dev | [MIT](https://github.com/dbrekelmans/bdi/blob/c2b77127d7aa3fad25d57575c207b54b108ab300/LICENSE) |
| doctrine/data-fixtures | 2.2.1 | Transitive | [MIT](https://github.com/doctrine/data-fixtures/blob/bf7ac3a050b54b261cedfb3d0a44733819062275/LICENSE) |
| myclabs/deep-copy | 1.14.0 | Transitive | [MIT](https://github.com/myclabs/DeepCopy/blob/8680aa248f8e07bc8fb43f56f0f5fc77a0c96aae/LICENSE) |
| nikic/php-parser | v5.9.0 | Transitive | [BSD-3-Clause](https://github.com/nikic/PHP-Parser/blob/9e33da9553fe7786f0962b35f4e4ecf01be89def/LICENSE) |
| phar-io/manifest | 2.0.4 | Transitive | [BSD-3-Clause](https://github.com/phar-io/manifest/blob/54750ef60c58e43759730615a392c31c80e23176/LICENSE) |
| phar-io/version | 3.2.1 | Transitive | [BSD-3-Clause](https://github.com/phar-io/version/blob/4f7fd7836c6f332bb2933569e566a0d6c4cbed74/LICENSE) |
| php-webdriver/webdriver | 1.16.0 | Transitive | [MIT](https://github.com/php-webdriver/php-webdriver/blob/ac0662863aa120b4f645869f584013e4c4dba46a/LICENSE.md) |
| phpunit/php-code-coverage | 14.4.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-code-coverage/blob/f1e54f06b6b4cea73cd6104ba3c0cfa0efa6d73f/LICENSE) |
| phpunit/php-file-iterator | 7.0.2 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-file-iterator/blob/9bb4e6c58b62c1e043be995c66abec7c97307aae/LICENSE) |
| phpunit/php-invoker | 7.0.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-invoker/blob/42e5c5cae0c65df12d1b1a3ab52bf3f50f244d88/LICENSE) |
| phpunit/php-text-template | 6.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-text-template/blob/97107691cb2b6c743b5e0c44be19e983cb337a02/LICENSE) |
| phpunit/php-timer | 9.0.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-timer/blob/a0e12065831f6ab0d83120dc61513eb8d9a966f6/LICENSE) |
| phpunit/phpunit | 13.4.5 | Direct dev | [BSD-3-Clause](https://github.com/sebastianbergmann/phpunit/blob/941457a4f147a60fe2074d40e1fce0d08ea8d930/LICENSE) |
| sebastian/cli-parser | 5.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/cli-parser/blob/eeb759ad3146b7096fb59c3195d39e071cd409e3/LICENSE) |
| sebastian/comparator | 8.4.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/comparator/blob/3b070e608146cba00fd6fd1f0ffba89e5a8897fb/LICENSE) |
| sebastian/complexity | 6.0.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/complexity/blob/c5651c795c98093480df79350cb050813fc7a2f3/LICENSE) |
| sebastian/diff | 9.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/diff/blob/a2df6626c1baf31d5a88674882a3072f151b5a26/LICENSE) |
| sebastian/environment | 9.3.3 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/environment/blob/d4dd10267a11055066a2a78ae04583d8ddd4f595/LICENSE) |
| sebastian/exporter | 8.2.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/exporter/blob/24a3b69bba4a12ab615fca9d34680c5598d9ab7a/LICENSE) |
| sebastian/file-filter | 1.0.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/file-filter/blob/33a26f394330f6faa7684bb9cc73afb7727aae93/LICENSE) |
| sebastian/git-state | 1.1.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/git-state/blob/31a565f463686f0eefa85f899549256bf5805985/LICENSE) |
| sebastian/global-state | 9.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/global-state/blob/ba68ba79da690cf7eddefd3ce5b78b20b9ba9945/LICENSE) |
| sebastian/lines-of-code | 5.0.2 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/lines-of-code/blob/d1b6f8fce682505dbd048977f1abedf1b8ad3ff8/LICENSE) |
| sebastian/object-enumerator | 8.1.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/object-enumerator/blob/511064ecde82bd747e2ba2fab3dda8d977b59576/LICENSE) |
| sebastian/object-reflector | 6.1.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/object-reflector/blob/f71bbcdc4f95456b4622810bec64eb06372e25b2/LICENSE) |
| sebastian/recursion-context | 8.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/recursion-context/blob/32dba72f2b4642d6a93db22d6c0a9280ff2e3ca0/LICENSE) |
| sebastian/type | 7.0.2 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/type/blob/bd1df467864cb95140414059a535b2d906173fcf/LICENSE) |
| sebastian/version | 7.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/version/blob/f1598cf1d8d1ca4c0f194a52f2fe72a559a7b0b1/LICENSE) |
| staabm/side-effects-detector | 1.0.5 | Transitive | [MIT](https://github.com/staabm/side-effects-detector/blob/d8334211a140ce329c13726d4a715adbddd0a163/LICENSE) |
| symfony/browser-kit | v8.1.15 | Direct dev | [MIT](https://github.com/symfony/browser-kit/blob/25ad23e250f2f5d38c6826ab7a35abf21845b644/LICENSE) |
| symfony/css-selector | v8.1.6 | Direct dev | [MIT](https://github.com/symfony/css-selector/blob/08e2905152a39cf3fd1745d83f8c483e258887d9/LICENSE) |
| symfony/dom-crawler | v8.1.15 | Transitive | [MIT](https://github.com/symfony/dom-crawler/blob/e21e858d572a998238335ea7eb99568a80eb6fcb/LICENSE) |
| symfony/panther | v2.4.0 | Direct dev | [MIT](https://github.com/symfony/panther/blob/2d810395942e71aea2f7ea8e8b5f82326bb4b8b4/LICENSE) |
| symfony/phpunit-bridge | v8.1.9 | Direct dev | [MIT](https://github.com/symfony/phpunit-bridge/blob/8a18197104d682fc3fa59718524ccca0d090f8ad/LICENSE) |
| theseer/tokenizer | 2.0.1 | Transitive | [BSD-3-Clause](https://github.com/theseer/tokenizer/blob/7989e43bf381af0eac72e4f0ca5bcbfa81658be4/LICENSE) |
