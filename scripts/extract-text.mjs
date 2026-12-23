/**
 * Reads a PDF and prints its text as JSON: every line with its place on the page.
 *
 * Usage: node scripts/extract-text.mjs <file.pdf> <max pages>
 *
 * Boxes are [left, top, width, height] as shares of the page (0–1), so the browser can draw them at any size.
 */
import { readFile } from 'node:fs/promises';
import { getDocument, VerbosityLevel } from 'pdfjs-dist/legacy/build/pdf.mjs';

const EXIT_CODE_BY_ERROR = { InvalidPDFException: 2, PasswordException: 3 };

const [path, maxPages] = process.argv.slice(2);

try {
    const pdf = await getDocument({
        data: new Uint8Array(await readFile(path)),
        verbosity: VerbosityLevel.ERRORS,
        isEvalSupported: false,
    }).promise;
    const pages = [];

    if (pdf.numPages <= Number(maxPages)) {
        for (let number = 1; number <= pdf.numPages; number++) {
            pages.push(await readPage(await pdf.getPage(number)));
        }
    }

    process.stdout.write(JSON.stringify({ pageCount: pdf.numPages, pages }));
} catch (error) {
    process.stderr.write(`${error.name}: ${error.message}`);
    process.exitCode = EXIT_CODE_BY_ERROR[error.name] ?? 1;
}

async function readPage(page) {
    const viewport = page.getViewport({ scale: 1 });
    const { items } = await page.getTextContent();
    const lines = [];
    let line = null;

    for (const item of items) {
        const [, , , , left, baseline] = item.transform;
        const [x, y] = viewport.convertToViewportPoint(left, baseline);

        // Cells of one table row arrive as separate items at the same height.
        if (item.str.trim() !== '') {
            if (!line || Math.abs(line.baseline - y) > item.height * 0.5) {
                line = { text: '', baseline: y, left: x, right: x, height: 0 };
                lines.push(line);
            }

            line.text += (x - line.right > item.height ? ' | ' : '') + item.str;
            line.left = Math.min(line.left, x);
            line.right = Math.max(line.right, x + item.width);
            line.height = Math.max(line.height, item.height);
        } else if (line && !line.text.endsWith(' ')) {
            line.text += ' ';
        }
    }

    return {
        number: page.pageNumber,
        lines: lines.map(({ text, baseline, left, right, height }) => ({
            text: text.replaceAll('\u0000', '').replace(/\s+/g, ' ').trim(),
            size: round(height, 1),
            box: [
                round(left / viewport.width),
                // The baseline is the foot of the letters; a fifth of the height hangs below it.
                round((baseline - height * 0.95) / viewport.height),
                round((right - left) / viewport.width),
                round((height * 1.2) / viewport.height),
            ],
        })),
    };
}

function round(number, digits = 4) {
    return Number(number.toFixed(digits));
}
