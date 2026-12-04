# Changelog

## Unreleased

- `Yahe` input widget: renders a textarea that [yahe](https://github.com/Sandritsch91/yahe) turns into a
  WYSIWYG editor; works with `ActiveForm`.
- The editor's language follows the application language; the translations are only loaded for languages
  other than English.
- `imageUploadUrl` and `fileUploadUrl` take routes and send the CSRF token along.
- `clientEvents` for yahe's editor events.
- `defaultClientOptions` for options shared by every editor, set through the DI container in the application
  config.
- Optional Bootstrap 5 theme (`bootstrapTheme`, `bootstrapAsset`).
