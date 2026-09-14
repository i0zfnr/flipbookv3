import { createCanvas } from '@napi-rs/canvas';
import * as pdfjsLib from 'pdfjs-dist/legacy/build/pdf.mjs';
import fs from 'fs';
import path from 'path';

/**
 * Generate a crisp book cover image from Page 1 of a PDF file.
 * Usage: node generate-pdf-cover.mjs <inputPdfPath> <outputImagePath> [scale]
 */
async function run() {
    const args = process.argv.slice(2);
    if (args.length < 2) {
        console.error(JSON.stringify({ success: false, error: 'Usage: node generate-pdf-cover.mjs <inputPdf> <outputImage>' }));
        process.exit(1);
    }

    const inputPdfPath = path.resolve(args[0]);
    const outputImagePath = path.resolve(args[1]);
    const targetScale = parseFloat(args[2] || '1.6');

    if (!fs.existsSync(inputPdfPath)) {
        console.error(JSON.stringify({ success: false, error: `PDF file not found: ${inputPdfPath}` }));
        process.exit(1);
    }

    try {
        const data = new Uint8Array(fs.readFileSync(inputPdfPath));
        const loadingTask = pdfjsLib.getDocument({
            data,
            cMapPacked: true,
            disableFontFace: false,
        });

        const pdfDoc = await loadingTask.promise;
        const totalPages = pdfDoc.numPages;

        if (totalPages < 1) {
            throw new Error('PDF has 0 pages.');
        }

        // Render Page 1 (Cover)
        const page = await pdfDoc.getPage(1);
        const viewport = page.getViewport({ scale: targetScale });

        const width = Math.round(viewport.width);
        const height = Math.round(viewport.height);

        const canvas = createCanvas(width, height);
        const ctx = canvas.getContext('2d');

        // Fill with white background first (prevents transparent PDF pages turning dark)
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, width, height);

        await page.render({
            canvasContext: ctx,
            viewport: viewport,
        }).promise;

        // Ensure parent directory exists
        const outDir = path.dirname(outputImagePath);
        if (!fs.existsSync(outDir)) {
            fs.mkdirSync(outDir, { recursive: true });
        }

        const buffer = canvas.toBuffer('image/jpeg', 92);
        fs.writeFileSync(outputImagePath, buffer);

        console.log(JSON.stringify({
            success: true,
            totalPages,
            width,
            height,
            sizeBytes: buffer.length,
            output: outputImagePath,
        }));
        process.exit(0);

    } catch (err) {
        console.error(JSON.stringify({
            success: false,
            error: err.message || String(err),
        }));
        process.exit(1);
    }
}

run();
