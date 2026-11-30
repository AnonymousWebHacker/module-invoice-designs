# Invoice Designs

- This InvoiceShelf module owns the gallery, visual editor, design revision data and PDF presets. Read the upstream SDK README when changing the manifest or release workflow.
- Keep the host integration generic. The InvoiceShelf patch must work without the module present.
- Register the editor through the host extension API and use the host's Vue runtime and HTTP client. Restrict writes and PDF preview to the global administrator.
- Rebuild `dist/` after frontend changes. The host loads these files directly.
- Run the package and source checks in CONTRIBUTING.md. Run the host integration tests for changes to rendering and data persistence.
