# Changelog

## 0.3.0 (2026-12-07)

First release.

- `Yahe` input widget: renders a textarea that [yahe](https://github.com/Sandritsch91/yahe) turns into a
  WYSIWYG editor; works with `ActiveForm`.
- `language` is passed to yahe as is and defaults to the application language; the translations are only
  loaded for languages other than English.
- `imageUploadUrl` and `fileUploadUrl` take routes and send the CSRF token along.
- `clientEvents` for yahe's editor events.
- `defaultClientOptions` for options shared by every editor, set through the DI container in the application
  config. Options are combined with `ArrayHelper::merge()`, later ones win: the application language,
  `defaultClientOptions`, `clientOptions`, then the widget's properties.
- Optional Bootstrap 5 theme (`bootstrapTheme`, `bootstrapAsset`).
