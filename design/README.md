# Design workbench

A stand-in application page with fixtures for the panel's HTTP API, to design and check the panel without Laravel. Not shipped with the package.

```sh
design/sync-tokens.sh          # refresh the UI system's tokens (needs ../dskripchenko-ui)
python3 design/serve.py 8765   # never cached, so an edit shows on reload
```

Open `http://127.0.0.1:8765/design/index.html` with any of:

| Parameter | Values |
|---|---|
| `theme` | `light`, `dark`, `none` (no UI system variables at all) |
| `role` | `admin`, `viewer`, `noconsole` |
| `state` | `normal`, `empty`, `error`, `many` (a long list), `slow` (late answers) |
