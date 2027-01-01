# WorkTimeFlow dependency license review

Reviewed on 2027-01-01 on `chore/php-dependency-updates`.
The SHA-256 of `composer.lock` was `ee60d821538c9e00403569f65e820c2525a36f63f296597b9b9090fa31692ac3`.

## Decision for the maintainers

All 17 bundles registered in [config/bundles.php](../config/bundles.php) declare MIT.
All 149 locked Composer packages declare open source licenses. No package-level
license identified here requires replacing a bundle to release the application
code under MIT. Third-party components retain their own terms.

The [README](../README.md) already describes an MIT release. [composer.json](../composer.json)
declares `proprietary`. There is no tracked root license file. Commit `4f8a8b5`
removed `LICENSE.md`. The previous MIT notice named “Hest Test” in 2025.
Verify the rights holder, dates, prior notices and contributor permissions before
choosing the final notice. Preserve any valid earlier grants and attributions.
If MIT is confirmed, publish the complete MIT text at the root and align the
README and Composer metadata. This review does not change the project's license.

## Add-on policy

Use MIT-licensed Symfony bundles and frontend add-ons. The 17 registered
bundles and the npm packages in the import map declare MIT. Existing Twig
(BSD-3-Clause), PHPWord (LGPL-3.0-only) and BSD development libraries remain
separate licensing considerations. PHPUnit 13.4.8 avoids the additional
BSD-licensed sebastian/version-requirement dependency in 13.5.7.

## Scope and evidence

| Composer group | MIT | BSD-3-Clause | LGPL-3.0-only | Total |
| --- | ---: | ---: | ---: | ---: |
| Standard install excluding dev | 109 | 1 | 1 | 111 |
| Additional development and test packages | 14 | 24 | 0 | 38 |
| Total | 123 | 25 | 1 | 149 |

Compared names and versions in [composer.lock](../composer.lock) with
`vendor/composer/installed.json`, checked package manifests and screened the
top-level license texts for the declared license family. The tables below link
to the corresponding upstream license paths at locked source revisions. Links
are generated from lock metadata and local filenames. The evidence comes from
the local files. The bundle table is a subset of the 149 packages.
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
| Tailwind CSS | 4.3.5 | MIT | [npm](https://registry.npmjs.org/tailwindcss/4.3.5) |
| Symfony Stimulus loader | v3.9.0 | MIT | Local `vendor/symfony/stimulus-bundle/assets/LICENSE` |

The Stimulus loader is part of the Composer bundle. The local Symfony UX Turbo
assets also carry an MIT file. The editor uses Tiptap 3.35.4 and Prism 1.30.0. All 35 additional npm
packages declared MIT in their pinned npm manifests. The import map also lists
subpaths and stylesheets from the same packages. Symfony UX Dropzone assets
are delivered by the MIT bundle below.

## Registered Symfony bundles (17)

| Package | Version | Dependency | License |
| --- | --- | --- | --- |
| babdev/pagerfanta-bundle | v4.8.0 | Direct | [MIT](https://github.com/BabDev/PagerfantaBundle/blob/2a7d73990d6974c78907f4f63a2970970e0edd90/LICENSE) |
| doctrine/doctrine-bundle | 3.4.2 | Direct | [MIT](https://github.com/doctrine/DoctrineBundle/blob/467740778a47d0bb9833dd94ee5d4e5151f7c70f/LICENSE) |
| doctrine/doctrine-migrations-bundle | 4.0.1 | Direct | [MIT](https://github.com/doctrine/DoctrineMigrationsBundle/blob/43e9212c7441178e3748580e53f88c08f4e70e5f/LICENSE) |
| symfony/framework-bundle | v8.2.3 | Direct | [MIT](https://github.com/symfony/framework-bundle/blob/be24d6880440357f53cffe02df39dc891324b343/LICENSE) |
| symfony/monolog-bundle | v4.1.0 | Direct | [MIT](https://github.com/symfony/monolog-bundle/blob/a22de65db405738364af77310761fdd0dce7a40e/LICENSE) |
| symfony/security-bundle | v8.2.3 | Direct | [MIT](https://github.com/symfony/security-bundle/blob/c860cd015489a4abec2c24239994d9bc389a8b9e/LICENSE) |
| symfony/stimulus-bundle | v3.9.0 | Direct | [MIT](https://github.com/symfony/stimulus-bundle/blob/dde5cb42fedf8e0496ef7e29c73dc831f50b651e/LICENSE) |
| symfony/twig-bundle | v8.2.3 | Direct | [MIT](https://github.com/symfony/twig-bundle/blob/2d802f176f30ffac33ab26274c7ddb4b8e73f71e/LICENSE) |
| symfony/ux-dropzone | v3.9.0 | Direct | [MIT](https://github.com/symfony/ux-dropzone/blob/7b159197fa18f320645a86d993b5dc524ea5b9e3/LICENSE) |
| symfony/ux-icons | v3.9.1 | Direct | [MIT](https://github.com/symfony/ux-icons/blob/898bc7b89fc58db8ac86f40c3ba5ae731636af62/LICENSE) |
| symfony/ux-turbo | v3.9.1 | Direct | [MIT](https://github.com/symfony/ux-turbo/blob/56c01d9a854dfbb039f73f8f78e5757eae2ae586/LICENSE) |
| symfonycasts/tailwind-bundle | v1.0.0 | Direct | [MIT](https://github.com/SymfonyCasts/tailwind-bundle/blob/9b0afba9144e5f8fbffe01282c054e835bedd0a0/LICENSE) |
| twig/extra-bundle | v3.32.0 | Direct | [MIT](https://github.com/twigphp/twig-extra-bundle/blob/6e062c19896ef8f4976e0bce5e3fc052ca7d7590/LICENSE) |
| doctrine/doctrine-fixtures-bundle | 4.3.1 | Direct dev | [MIT](https://github.com/doctrine/DoctrineFixturesBundle/blob/9e013ed10d49bf7746b07204d336384a7d9b5a4d/LICENSE) |
| symfony/debug-bundle | v8.2.0 | Direct dev | [MIT](https://github.com/symfony/debug-bundle/blob/87a86ad560d11c6489923e772bd3ee69a5a56291/LICENSE) |
| symfony/maker-bundle | 1.68.0 | Direct dev | [MIT](https://github.com/symfony/maker-bundle/blob/1b0fb459594fdeb1d183065451c5e954babeb16c/LICENSE) |
| symfony/web-profiler-bundle | v8.2.3 | Direct dev | [MIT](https://github.com/symfony/web-profiler-bundle/blob/9b77bade646b253c8be812adfacd2dcc3236c1be/LICENSE) |

## Other standard packages (98)

| Package | Version | Dependency | License |
| --- | --- | --- | --- |
| composer/semver | 3.6.2 | Transitive | [MIT](https://github.com/composer/semver/blob/b3f93f75858c53e9f064d1eacc6a8a00949ea643/LICENSE) |
| doctrine/collections | 3.1.1 | Transitive | [MIT](https://github.com/doctrine/collections/blob/9cc6668eac8bea1b5f2f3d35e73b0e9370836d0c/LICENSE) |
| doctrine/dbal | 4.6.0 | Transitive | [MIT](https://github.com/doctrine/dbal/blob/1b56fbfb22704712786fea81ff4bb156fcc6427e/LICENSE) |
| doctrine/deprecations | 1.2.0 | Transitive | [MIT](https://github.com/doctrine/deprecations/blob/d2e16653a734c8784c1851ad68b02f997b53ca82/LICENSE) |
| doctrine/event-manager | 2.1.1 | Transitive | [MIT](https://github.com/doctrine/event-manager/blob/dda33921b198841ca8dbad2eaa5d4d34769d18cf/LICENSE) |
| doctrine/inflector | 2.1.1 | Transitive | [MIT](https://github.com/doctrine/inflector/blob/46351b6812b7b6d52b82c3efa5dfb786a198ec88/LICENSE) |
| doctrine/instantiator | 2.2.0 | Transitive | [MIT](https://github.com/doctrine/instantiator/blob/bf3870fbe25c1b5f4febaf281be76d1e2d86df30/LICENSE) |
| doctrine/lexer | 3.0.3 | Transitive | [MIT](https://github.com/doctrine/lexer/blob/71d305eaa6480d3d3460c7d053d1da7749fa9cca/LICENSE) |
| doctrine/migrations | 3.10.0 | Transitive | [MIT](https://github.com/doctrine/migrations/blob/46f6d36c55f0ae64da7e47f7bd49396b5f3cd5ae/LICENSE) |
| doctrine/orm | 3.8.0 | Direct | [MIT](https://github.com/doctrine/orm/blob/243f25157055d553da52d7c4bbe73c4623dadc61/LICENSE) |
| doctrine/persistence | 4.2.1 | Transitive | [MIT](https://github.com/doctrine/persistence/blob/d8293831c5b99449b2f63eb1e1bbdc202118daa6/LICENSE) |
| doctrine/sql-formatter | 1.5.4 | Transitive | [MIT](https://github.com/doctrine/sql-formatter/blob/9563949f5cd3bd12a17d12fb980528bc141c5806/LICENSE.txt) |
| egulias/email-validator | 4.0.7 | Transitive | [MIT](https://github.com/egulias/EmailValidator/blob/e5e9c9f956ab8539002cc7c5569f119cd7b599b5/LICENSE) |
| league/uri | 7.10.1 | Transitive | [MIT](https://github.com/thephpleague/uri/blob/c376d3a2e99e6dee74708116fa8424dbec77021b/LICENSE) |
| league/uri-interfaces | 7.10.1 | Transitive | [MIT](https://github.com/thephpleague/uri-interfaces/blob/fc6586f439980add067357477e4f6d7be4209ab0/LICENSE) |
| monolog/monolog | 3.14.0 | Transitive | [MIT](https://github.com/Seldaek/monolog/blob/e371dd283fca4d46506428fef72ba85f49b60530/LICENSE) |
| pagerfanta/core | v4.12.0 | Transitive | [MIT](https://github.com/Pagerfanta/core/blob/f77157ff2154b6e053ba0601dabf1a8058ab914e/LICENSE) |
| pagerfanta/doctrine-orm-adapter | v4.12.0 | Direct | [MIT](https://github.com/Pagerfanta/doctrine-orm-adapter/blob/08ba31c350a51ce0602ecddc1824398655c57fd0/LICENSE) |
| pagerfanta/twig | v4.12.0 | Direct | [MIT](https://github.com/Pagerfanta/twig/blob/07fa8b93c697a38262876f65e2ead107379ec0f3/LICENSE) |
| phpdocumentor/reflection-common | 2.2.1 | Transitive | [MIT](https://github.com/phpDocumentor/ReflectionCommon/blob/ee15a5a2022c8383906b225055e9496a6a5e6e3b/LICENSE) |
| phpdocumentor/reflection-docblock | 6.0.3 | Direct | [MIT](https://github.com/phpDocumentor/ReflectionDocBlock/blob/7bae67520aa9f5ecc506d646810bd40d9da54582/LICENSE) |
| phpdocumentor/type-resolver | 2.1.1 | Transitive | [MIT](https://github.com/phpDocumentor/TypeResolver/blob/9c80abdc54a571f4d7ab5edd7a9e54115a2568f6/LICENSE) |
| phpoffice/math | 0.3.0 | Transitive | [MIT](https://github.com/PHPOffice/Math/blob/fc31c8f57a7a81f962cbf389fd89f4d9d06fc99a/LICENSE) |
| phpoffice/phpword | 1.4.0 | Direct | [LGPL-3.0-only](https://github.com/PHPOffice/PHPWord/blob/6d75328229bc93790b37e93741adf70646cea958/LICENSE) |
| phpstan/phpdoc-parser | 2.6.1 | Direct | [MIT](https://github.com/phpstan/phpdoc-parser/blob/1bc0488cf416c438c4b2194bebf57840f16c1eb6/LICENSE) |
| psr/cache | 3.0.0 | Transitive | [MIT](https://github.com/php-fig/cache/blob/aa5030cfa5405eccfdcb1083ce040c2cb8d253bf/LICENSE.txt) |
| psr/clock | 1.0.0 | Transitive | [MIT](https://github.com/php-fig/clock/blob/e41a24703d4560fd0acb709162f73b8adfc3aa0d/LICENSE) |
| psr/container | 2.0.2 | Transitive | [MIT](https://github.com/php-fig/container/blob/c71ecc56dfe541dbd90c5360474fbc405f8d5963/LICENSE) |
| psr/event-dispatcher | 1.0.0 | Transitive | [MIT](https://github.com/php-fig/event-dispatcher/blob/dbefd12671e8a14ec7f180cab83036ed26714bb0/LICENSE) |
| psr/http-factory | 1.1.0 | Transitive | [MIT](https://github.com/php-fig/http-factory/blob/2b4765fddfe3b508ac62f829e852b1501d3f6e8a/LICENSE) |
| psr/http-message | 2.0 | Transitive | [MIT](https://github.com/php-fig/http-message/blob/402d35bcb92c70c026d1a6a9883f06b2ead23d71/LICENSE) |
| psr/link | 2.0.1 | Transitive | [MIT](https://github.com/php-fig/link/blob/84b159194ecfd7eaa472280213976e96415433f7/LICENSE.md) |
| psr/log | 3.0.2 | Transitive | [MIT](https://github.com/php-fig/log/blob/f16e1d5863e37f8d8c2a01719f5b34baa2b714d3/LICENSE) |
| symfony/asset | v8.2.3 | Direct | [MIT](https://github.com/symfony/asset/blob/2ae757f4b25d9d5425404220b4b1e441a147b286/LICENSE) |
| symfony/asset-mapper | v8.2.3 | Direct | [MIT](https://github.com/symfony/asset-mapper/blob/089e1e7e4785ddbd488d7179b94decb503c1f9c5/LICENSE) |
| symfony/cache | v8.2.3 | Transitive | [MIT](https://github.com/symfony/cache/blob/f86aad5c60e01f19469f129f2cd8c78d376b84a3/LICENSE) |
| symfony/cache-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/cache-contracts/blob/af26a91232085b7edd4e04be62f75e7c25159ece/LICENSE) |
| symfony/clock | v8.2.3 | Transitive | [MIT](https://github.com/symfony/clock/blob/edbe94a5a8e5002cb0e8f627c664ed438151c98a/LICENSE) |
| symfony/config | v8.2.3 | Transitive | [MIT](https://github.com/symfony/config/blob/94a8cf1d6a0dbf5cbea62eec00a63a5ca66b4eca/LICENSE) |
| symfony/console | v8.2.3 | Direct | [MIT](https://github.com/symfony/console/blob/e118ac57813062a47ec6aa20e9a11c08f0aa850c/LICENSE) |
| symfony/dependency-injection | v8.2.3 | Transitive | [MIT](https://github.com/symfony/dependency-injection/blob/3b74c07998e5c299b4eede0d03915e95804242b6/LICENSE) |
| symfony/deprecation-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/deprecation-contracts/blob/feb1edf4e546af3b85c5caebe8359a20db230ca3/LICENSE) |
| symfony/doctrine-bridge | v8.2.3 | Transitive | [MIT](https://github.com/symfony/doctrine-bridge/blob/c9376775283fb88253470f406a669db6f4ff217e/LICENSE) |
| symfony/doctrine-messenger | v8.2.3 | Direct | [MIT](https://github.com/symfony/doctrine-messenger/blob/c0a0d5a33b0727cf76c097cfe42b6b9a83c43883/LICENSE) |
| symfony/dotenv | v8.2.3 | Direct | [MIT](https://github.com/symfony/dotenv/blob/b94ed27e2f747c848860262f69e746cc3f172949/LICENSE) |
| symfony/error-handler | v8.2.3 | Transitive | [MIT](https://github.com/symfony/error-handler/blob/4e5cfd4c43ef004b0438c12abeed9899f3df868b/LICENSE) |
| symfony/event-dispatcher | v8.2.1 | Transitive | [MIT](https://github.com/symfony/event-dispatcher/blob/9ccf0f4703ad971e669055ef23312cce6800f830/LICENSE) |
| symfony/event-dispatcher-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/event-dispatcher-contracts/blob/658e29751424da3ef4758c60f769e59d1b2981eb/LICENSE) |
| symfony/expression-language | v8.2.3 | Direct | [MIT](https://github.com/symfony/expression-language/blob/284396b655fd21e93f46a18034a8826eeef6b3ba/LICENSE) |
| symfony/filesystem | v8.2.3 | Transitive | [MIT](https://github.com/symfony/filesystem/blob/e07f57c3bb3ac9251ac60ac18fbb6bc92c139411/LICENSE) |
| symfony/finder | v8.2.3 | Transitive | [MIT](https://github.com/symfony/finder/blob/df0eafa2bb500673bbaf31f3ec1bc4a2f7c96752/LICENSE) |
| symfony/flex | v2.12.0 | Direct | [MIT](https://github.com/symfony/flex/blob/3d37e8597c2290c095433b4260563986f857a274/LICENSE) |
| symfony/form | v8.2.3 | Direct | [MIT](https://github.com/symfony/form/blob/e2281d349accad748b7f3bd61a08dc0daa24cdac/LICENSE) |
| symfony/html-sanitizer | v8.2.3 | Direct | [MIT](https://github.com/symfony/html-sanitizer/blob/411cd671762ebbfb00c2bd437019c0d48aeda511/LICENSE) |
| symfony/http-client | v8.2.3 | Direct | [MIT](https://github.com/symfony/http-client/blob/020afd9d29ab335de99ba997346a900f8f983d5f/LICENSE) |
| symfony/http-client-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/http-client-contracts/blob/f9f94260f787446c6fd430b2ae1969fe41ae1ba8/LICENSE) |
| symfony/http-foundation | v8.2.3 | Transitive | [MIT](https://github.com/symfony/http-foundation/blob/05abdb74eecea2528f001bcd8fb710f6de8483b5/LICENSE) |
| symfony/http-kernel | v8.2.3 | Transitive | [MIT](https://github.com/symfony/http-kernel/blob/51bbbde0bc6db7e8546d60fadaf89b58d6cd2142/LICENSE) |
| symfony/intl | v8.2.3 | Direct | [MIT](https://github.com/symfony/intl/blob/1d0a62ecfef4e7cbc7ec6b8fb45a0220e70effff/LICENSE) |
| symfony/mailer | v8.2.3 | Direct | [MIT](https://github.com/symfony/mailer/blob/491edfc54ac655c6edb77b2fff9b0314dd5313b8/LICENSE) |
| symfony/messenger | v8.2.3 | Transitive | [MIT](https://github.com/symfony/messenger/blob/e3dd54289bec597c505ad375932385ca52ee58b0/LICENSE) |
| symfony/mime | v8.2.3 | Direct | [MIT](https://github.com/symfony/mime/blob/f42731916f2706b42e3f8081f30eabb445508380/LICENSE) |
| symfony/monolog-bridge | v8.2.3 | Transitive | [MIT](https://github.com/symfony/monolog-bridge/blob/dba559df9931ae001a764ff4c85666ef71b8b428/LICENSE) |
| symfony/notifier | v8.2.3 | Direct | [MIT](https://github.com/symfony/notifier/blob/54861e069222caddcd06d9a08f53f32956339081/LICENSE) |
| symfony/options-resolver | v8.2.0 | Transitive | [MIT](https://github.com/symfony/options-resolver/blob/0a2aa769aced59924bbf5a370aa3def83c836a0f/LICENSE) |
| symfony/password-hasher | v8.2.0 | Transitive | [MIT](https://github.com/symfony/password-hasher/blob/464fff1b1e3d2c7e0af29392a55e6abc0928ec5d/LICENSE) |
| symfony/polyfill-deepclone | v1.44.1 | Transitive | [MIT](https://github.com/symfony/polyfill-deepclone/blob/cd7a13b7105f67b3a4c72fc1ba7809053804353a/LICENSE) |
| symfony/polyfill-intl-grapheme | v1.44.1 | Transitive | [MIT](https://github.com/symfony/polyfill-intl-grapheme/blob/68f4e4ee12c3f5195dc32ba01e9a2fb56c998ea9/LICENSE) |
| symfony/polyfill-intl-icu | v1.44.1 | Transitive | [MIT](https://github.com/symfony/polyfill-intl-icu/blob/db3908fddc18608cda2443a800ec8b0d1549ce06/LICENSE) |
| symfony/polyfill-intl-idn | v1.43.0 | Transitive | [MIT](https://github.com/symfony/polyfill-intl-idn/blob/533d68cf99c8f8ee2e8893c59ed59192e92cfd74/LICENSE) |
| symfony/polyfill-intl-normalizer | v1.43.0 | Transitive | [MIT](https://github.com/symfony/polyfill-intl-normalizer/blob/ebd57ccc7edb93d632e184efbe7693d2517bab3b/LICENSE) |
| symfony/polyfill-mbstring | v1.44.1 | Transitive | [MIT](https://github.com/symfony/polyfill-mbstring/blob/405fab322b57b5de45db8af1b1ef00d2190c8637/LICENSE) |
| symfony/polyfill-php85 | v1.44.0 | Transitive | [MIT](https://github.com/symfony/polyfill-php85/blob/94c794cb5ba51784bc259f11e9f128593297d8dc/LICENSE) |
| symfony/polyfill-php86 | v1.44.1 | Transitive | [MIT](https://github.com/symfony/polyfill-php86/blob/f21550b79a9ab7aafc90c05837329890eed078af/LICENSE) |
| symfony/process | v8.2.3 | Direct | [MIT](https://github.com/symfony/process/blob/3c4db0b39b5a401d2093e164e33983e550791201/LICENSE) |
| symfony/property-access | v8.2.3 | Direct | [MIT](https://github.com/symfony/property-access/blob/a4e6d1800d5ec59f726698e48e7b1cbfce7a6d7d/LICENSE) |
| symfony/property-info | v8.2.3 | Direct | [MIT](https://github.com/symfony/property-info/blob/f804e540baf2d86e3b1011d15e929430908983a2/LICENSE) |
| symfony/routing | v8.2.3 | Transitive | [MIT](https://github.com/symfony/routing/blob/4d29273abfdd2e10edc187ce27b04791bd5026bd/LICENSE) |
| symfony/runtime | v8.2.1 | Direct | [MIT](https://github.com/symfony/runtime/blob/f73948381537bee9c97662d36ffe17d5658c9131/LICENSE) |
| symfony/security-core | v8.2.3 | Transitive | [MIT](https://github.com/symfony/security-core/blob/38c107481bf15c5c4a66834fae4dd74fdd179fd7/LICENSE) |
| symfony/security-csrf | v8.2.0 | Transitive | [MIT](https://github.com/symfony/security-csrf/blob/1accd7935b9e0113141e21903ebb8e8748825e1d/LICENSE) |
| symfony/security-http | v8.2.3 | Transitive | [MIT](https://github.com/symfony/security-http/blob/0dfb8074a793165c1981f4a430688ed8eb1823bf/LICENSE) |
| symfony/serializer | v8.2.3 | Direct | [MIT](https://github.com/symfony/serializer/blob/5e0d623dda57b23991523a3bb72925022ea4f3f7/LICENSE) |
| symfony/service-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/service-contracts/blob/052852a96fd5e5ebdb617dba22031e41a3300fb5/LICENSE) |
| symfony/stopwatch | v8.2.0 | Direct dev | [MIT](https://github.com/symfony/stopwatch/blob/b9fd34eddfe49284ff011f1d1b8a64e2fc50fe3e/LICENSE) |
| symfony/string | v8.2.3 | Direct | [MIT](https://github.com/symfony/string/blob/693fc199ccb4549df25d488665e397a68913b5ce/LICENSE) |
| symfony/translation | v8.2.3 | Direct | [MIT](https://github.com/symfony/translation/blob/4d9794b72c7e1c069e44af642083b8b3ada141ea/LICENSE) |
| symfony/translation-contracts | v3.8.1 | Transitive | [MIT](https://github.com/symfony/translation-contracts/blob/0a3ae917402632fcba2aeddae9c98332f3d7dd05/LICENSE) |
| symfony/twig-bridge | v8.2.3 | Transitive | [MIT](https://github.com/symfony/twig-bridge/blob/08dcc55123b3f061171e338d664b99b31b3041b6/LICENSE) |
| symfony/type-info | v8.2.3 | Transitive | [MIT](https://github.com/symfony/type-info/blob/3452f44fd719e6157add9530114f2c8123e4fef6/LICENSE) |
| symfony/validator | v8.2.3 | Direct | [MIT](https://github.com/symfony/validator/blob/44e91d1f0505c52ed416b2b7c205747e2a80aa87/LICENSE) |
| symfony/var-dumper | v8.2.3 | Transitive | [MIT](https://github.com/symfony/var-dumper/blob/ed72342217888314fc29dd200b119a49cc9be73e/LICENSE) |
| symfony/var-exporter | v8.2.2 | Transitive | [MIT](https://github.com/symfony/var-exporter/blob/c92a25ec1bd1533bf3459ef1f7e20453c61f903a/LICENSE) |
| symfony/web-link | v8.2.3 | Direct | [MIT](https://github.com/symfony/web-link/blob/8ecb8aea28722ee40a9accbb7e03477cafa3c018/LICENSE) |
| symfony/yaml | v8.2.3 | Direct | [MIT](https://github.com/symfony/yaml/blob/3ea6ccdf20fb24765487c6e2dfc80c4b29121466/LICENSE) |
| twig/html-extra | v3.32.0 | Transitive | [MIT](https://github.com/twigphp/html-extra/blob/1831727b582e0e12f4bf57dd81a80735c8d887df/LICENSE) |
| twig/twig | v3.32.1 | Direct | [BSD-3-Clause](https://github.com/twigphp/Twig/blob/8e37d923b298a6a82023b741ec49db46bf443689/LICENSE) |
| webmozart/assert | 2.6.0 | Transitive | [MIT](https://github.com/webmozarts/assert/blob/b0d359fa709f74e89a1bd1e83c502aed6209f4eb/LICENSE) |

## Other development and test packages (34)

| Package | Version | Dependency | License |
| --- | --- | --- | --- |
| dbrekelmans/bdi | 1.4.1 | Direct dev | [MIT](https://github.com/dbrekelmans/bdi/blob/c2b77127d7aa3fad25d57575c207b54b108ab300/LICENSE) |
| doctrine/data-fixtures | 2.3.0 | Transitive | [MIT](https://github.com/doctrine/data-fixtures/blob/dbd26375ff0ad85f9cc80647e470290a9702e86d/LICENSE) |
| myclabs/deep-copy | 1.14.0 | Transitive | [MIT](https://github.com/myclabs/DeepCopy/blob/8680aa248f8e07bc8fb43f56f0f5fc77a0c96aae/LICENSE) |
| nikic/php-parser | v5.10.0 | Transitive | [BSD-3-Clause](https://github.com/nikic/PHP-Parser/blob/95d3450d7b8421795182fb4e310aa3c949423fa7/LICENSE) |
| phar-io/manifest | 2.0.4 | Transitive | [BSD-3-Clause](https://github.com/phar-io/manifest/blob/54750ef60c58e43759730615a392c31c80e23176/LICENSE) |
| phar-io/version | 3.2.1 | Transitive | [BSD-3-Clause](https://github.com/phar-io/version/blob/4f7fd7836c6f332bb2933569e566a0d6c4cbed74/LICENSE) |
| php-webdriver/webdriver | 1.16.0 | Transitive | [MIT](https://github.com/php-webdriver/php-webdriver/blob/ac0662863aa120b4f645869f584013e4c4dba46a/LICENSE.md) |
| phpunit/php-code-coverage | 14.7.3 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-code-coverage/blob/f67d86d0fb16dc2cb23b32fd2aa80f2f279a4b2c/LICENSE) |
| phpunit/php-file-iterator | 7.0.2 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-file-iterator/blob/9bb4e6c58b62c1e043be995c66abec7c97307aae/LICENSE) |
| phpunit/php-invoker | 7.0.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-invoker/blob/42e5c5cae0c65df12d1b1a3ab52bf3f50f244d88/LICENSE) |
| phpunit/php-text-template | 6.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-text-template/blob/97107691cb2b6c743b5e0c44be19e983cb337a02/LICENSE) |
| phpunit/php-timer | 9.0.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/php-timer/blob/a0e12065831f6ab0d83120dc61513eb8d9a966f6/LICENSE) |
| phpunit/phpunit | 13.4.8 | Direct dev | [BSD-3-Clause](https://github.com/sebastianbergmann/phpunit/blob/291e66a76eb39f2fb8f880d38edc30dbd7acd9a2/LICENSE) |
| sebastian/cli-parser | 5.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/cli-parser/blob/eeb759ad3146b7096fb59c3195d39e071cd409e3/LICENSE) |
| sebastian/comparator | 8.4.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/comparator/blob/30c8991bd39dfa61c4d6b55ea520441cd900c475/LICENSE) |
| sebastian/complexity | 6.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/complexity/blob/d05bccb05f67b04812d6a3194f7c9c839075c931/LICENSE) |
| sebastian/diff | 9.0.2 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/diff/blob/c5e302c86672a6b553d10100c558553583dc22de/LICENSE) |
| sebastian/environment | 9.3.3 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/environment/blob/d4dd10267a11055066a2a78ae04583d8ddd4f595/LICENSE) |
| sebastian/exporter | 8.2.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/exporter/blob/24a3b69bba4a12ab615fca9d34680c5598d9ab7a/LICENSE) |
| sebastian/file-filter | 1.0.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/file-filter/blob/33a26f394330f6faa7684bb9cc73afb7727aae93/LICENSE) |
| sebastian/git-state | 1.1.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/git-state/blob/31a565f463686f0eefa85f899549256bf5805985/LICENSE) |
| sebastian/global-state | 9.0.3 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/global-state/blob/4ea9e9a1af3cdab9ed0129c6e96fe10af5e0a946/LICENSE) |
| sebastian/lines-of-code | 5.0.2 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/lines-of-code/blob/d1b6f8fce682505dbd048977f1abedf1b8ad3ff8/LICENSE) |
| sebastian/object-enumerator | 8.1.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/object-enumerator/blob/511064ecde82bd747e2ba2fab3dda8d977b59576/LICENSE) |
| sebastian/object-reflector | 6.1.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/object-reflector/blob/f71bbcdc4f95456b4622810bec64eb06372e25b2/LICENSE) |
| sebastian/recursion-context | 8.0.1 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/recursion-context/blob/32dba72f2b4642d6a93db22d6c0a9280ff2e3ca0/LICENSE) |
| sebastian/type | 7.0.2 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/type/blob/bd1df467864cb95140414059a535b2d906173fcf/LICENSE) |
| sebastian/version | 7.1.0 | Transitive | [BSD-3-Clause](https://github.com/sebastianbergmann/version/blob/08e41d0c7e146bfc8cef7e63989b1294453a6d6a/LICENSE) |
| staabm/side-effects-detector | 1.0.6 | Transitive | [MIT](https://github.com/staabm/side-effects-detector/blob/8436dff88fffa0ad10c9cb00adc79d2ce258032f/LICENSE) |
| symfony/browser-kit | v8.2.3 | Direct dev | [MIT](https://github.com/symfony/browser-kit/blob/564dcffa214b5eeb064fc04d544a83e3fa377aa2/LICENSE) |
| symfony/css-selector | v8.2.3 | Direct dev | [MIT](https://github.com/symfony/css-selector/blob/1e9328bee5948ed2b04ceda6cc405b11a575c8ba/LICENSE) |
| symfony/dom-crawler | v8.2.3 | Transitive | [MIT](https://github.com/symfony/dom-crawler/blob/290646cd436bc41087ed07c3fab23e1fad63b195/LICENSE) |
| symfony/panther | v2.4.0 | Direct dev | [MIT](https://github.com/symfony/panther/blob/2d810395942e71aea2f7ea8e8b5f82326bb4b8b4/LICENSE) |
| symfony/phpunit-bridge | v8.2.1 | Direct dev | [MIT](https://github.com/symfony/phpunit-bridge/blob/f8bbe317938491822a03b3939b677b9a31d4ced7/LICENSE) |
