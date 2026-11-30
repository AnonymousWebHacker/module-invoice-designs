import { copyFile } from 'node:fs/promises'

const root = new URL('../', import.meta.url)
await copyFile(new URL('node_modules/pdfjs-dist/build/pdf.worker.min.mjs', root), new URL('dist/pdf.worker.min.js', root))
await copyFile(new URL('node_modules/pdfjs-dist/LICENSE', root), new URL('dist/PDFJS-LICENSE.txt', root))
