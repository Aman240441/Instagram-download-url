<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PdfController extends Controller
{
    public function index(): View
    {
        $tools = self::catalog();
        return view('pages.pdf-studio', [
            'tools' => $tools,
            'seoTitle' => 'PDF Studio — All Your PDF Tools in One Place',
            'seoDescription' => 'Convert, organize, optimize, edit, and secure your PDFs directly in your browser with zero server uploads.',
        ]);
    }

    public function tool(string $slug): View
    {
        $tools = self::catalog();
        abort_unless(isset($tools[$slug]), 404);
        $tool = $tools[$slug];

        $related = array_values(array_filter(
            $tools,
            fn ($t) => $t['category'] === $tool['category'] && $t['slug'] !== $slug
        ));

        return view('tools.pdf.' . $slug, [
            'tool' => $tool,
            'relatedTools' => array_slice($related, 0, 5),
            'allTools' => $tools,
            'seoTitle' => $tool['seo_title'],
            'seoDescription' => $tool['seo_description'],
        ]);
    }

    public static function catalog(): array
    {
        return [
            // ORGANIZE PDF
            'merge-pdf' => [
                'slug' => 'merge-pdf', 'name' => 'Merge PDF', 'category' => 'organize',
                'desc' => 'Combine multiple PDF files into one unified document in your preferred order.',
                'accept' => '.pdf,application/pdf', 'multiple' => true, 'mode' => 'merge',
                'color' => '#7C22F5', 'bg' => '#F3E8FF',
                'seo_title' => 'Merge PDF Online — Combine PDF Files Privately',
                'seo_description' => 'Merge multiple PDF files in your browser with drag-and-drop page ordering and zero server uploads.',
            ],
            'split-pdf' => [
                'slug' => 'split-pdf', 'name' => 'Split PDF', 'category' => 'organize',
                'desc' => 'Separate one PDF into multiple files by page ranges, intervals, or single pages.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'split',
                'color' => '#EA580C', 'bg' => '#FFEDD5',
                'seo_title' => 'Split PDF — Extract Ranges & Pages in Browser',
                'seo_description' => 'Split PDF documents by custom ranges, fixed intervals, or individual pages with ZIP export.',
            ],
            'organize-pdf' => [
                'slug' => 'organize-pdf', 'name' => 'Organize PDF', 'category' => 'organize',
                'desc' => 'Reorder, rotate, duplicate, delete, or insert blank and external PDF pages.',
                'accept' => '.pdf,application/pdf', 'multiple' => true, 'mode' => 'organize',
                'color' => '#0284C7', 'bg' => '#E0F2FE',
                'seo_title' => 'Organize PDF Pages — Reorder, Rotate & Manage',
                'seo_description' => 'Visually organize, reorder, rotate, duplicate, and delete PDF pages in your browser.',
            ],
            'remove-pdf-pages' => [
                'slug' => 'remove-pdf-pages', 'name' => 'Remove PDF Pages', 'category' => 'organize',
                'desc' => 'Select and delete unwanted pages from your PDF document in one click.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'remove_pages',
                'color' => '#DC2626', 'bg' => '#FEE2E2',
                'seo_title' => 'Remove PDF Pages — Delete Pages Online',
                'seo_description' => 'Remove unwanted pages from a PDF document locally in your browser.',
            ],
            'extract-pdf-pages' => [
                'slug' => 'extract-pdf-pages', 'name' => 'Extract PDF Pages', 'category' => 'organize',
                'desc' => 'Select specific pages and save them as a clean new PDF document.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'extract_pages',
                'color' => '#0D9488', 'bg' => '#CCFBF1',
                'seo_title' => 'Extract PDF Pages — Save Selected Pages',
                'seo_description' => 'Extract chosen pages from any PDF into a new document privately.',
            ],
            'rotate-pdf' => [
                'slug' => 'rotate-pdf', 'name' => 'Rotate PDF', 'category' => 'organize',
                'desc' => 'Rotate individual PDF pages or the entire document by 90°, 180°, or 270°.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'rotate',
                'color' => '#2563EB', 'bg' => '#DBEAFE',
                'seo_title' => 'Rotate PDF Pages — Fix Page Orientation',
                'seo_description' => 'Rotate individual or all PDF pages cleanly in your browser.',
            ],
            'duplicate-pdf-pages' => [
                'slug' => 'duplicate-pdf-pages', 'name' => 'Duplicate PDF Pages', 'category' => 'organize',
                'desc' => 'Clone selected pages within your PDF document quickly and accurately.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'duplicate_pages',
                'color' => '#9333EA', 'bg' => '#F3E8FF',
                'seo_title' => 'Duplicate PDF Pages Online',
                'seo_description' => 'Duplicate selected PDF pages directly in your browser.',
            ],
            'reverse-pdf-order' => [
                'slug' => 'reverse-pdf-order', 'name' => 'Reverse PDF Order', 'category' => 'organize',
                'desc' => 'Flip the page sequence of your PDF document from last page to first.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'reverse_order',
                'color' => '#4F46E5', 'bg' => '#E0E7FF',
                'seo_title' => 'Reverse PDF Page Order',
                'seo_description' => 'Reverse the page order of any PDF document in seconds.',
            ],

            // OPTIMIZE PDF
            'compress-pdf' => [
                'slug' => 'compress-pdf', 'name' => 'Compress PDF', 'category' => 'optimize',
                'desc' => 'Reduce PDF file size with High, Balanced, or Quality presets and target size.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'compress',
                'color' => '#16A34A', 'bg' => '#DCFCE7',
                'seo_title' => 'Compress PDF — Reduce PDF File Size Privately',
                'seo_description' => 'Compress PDF files in your browser with configurable quality, DPI, and target file size.',
            ],
            'resize-pdf' => [
                'slug' => 'resize-pdf', 'name' => 'Resize PDF', 'category' => 'optimize',
                'desc' => 'Change PDF page dimensions to A3, A4, A5, Letter, Legal, or custom sizes.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'resize_pdf',
                'color' => '#059669', 'bg' => '#D1FAE5',
                'seo_title' => 'Resize PDF Page Dimensions',
                'seo_description' => 'Resize PDF pages to A4, Letter, Legal, or custom millimeter/inch/pixel sizes.',
            ],
            'optimize-pdf-images' => [
                'slug' => 'optimize-pdf-images', 'name' => 'Optimize PDF Images', 'category' => 'optimize',
                'desc' => 'Downsample and recompress heavy PDF pages to reduce storage footprint.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'compress',
                'color' => '#10B981', 'bg' => '#D1FAE5',
                'seo_title' => 'Optimize PDF Images Online',
                'seo_description' => 'Optimize PDF image resolution and compression quality in your browser.',
            ],
            'flatten-pdf' => [
                'slug' => 'flatten-pdf', 'name' => 'Flatten PDF', 'category' => 'optimize',
                'desc' => 'Flatten interactive form fields and annotations into static, uneditable pages.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'flatten',
                'color' => '#65A30D', 'bg' => '#ECFCCB',
                'seo_title' => 'Flatten PDF Forms & Annotations',
                'seo_description' => 'Flatten PDF form fields and annotations cleanly in your browser.',
            ],

            // CONVERT PDF
            'image-to-pdf' => [
                'slug' => 'image-to-pdf', 'name' => 'Image to PDF', 'category' => 'convert',
                'desc' => 'Convert JPG, PNG, WEBP, and AVIF images into a customized PDF document.',
                'accept' => 'image/*,.jpg,.jpeg,.png,.webp,.avif', 'multiple' => true, 'mode' => 'image_to_pdf',
                'color' => '#E11D48', 'bg' => '#FFE4E6',
                'seo_title' => 'Image to PDF Converter — Custom Page Size & Margins',
                'seo_description' => 'Convert JPG, PNG, WEBP, and AVIF images to PDF with custom dimensions, margins, and DPI.',
            ],
            'jpg-to-pdf' => [
                'slug' => 'jpg-to-pdf', 'name' => 'JPG to PDF', 'category' => 'convert',
                'desc' => 'Combine one or more JPG/JPEG photos into a clean, print-ready PDF.',
                'accept' => '.jpg,.jpeg,image/jpeg', 'multiple' => true, 'mode' => 'image_to_pdf',
                'color' => '#F43F5E', 'bg' => '#FFE4E6',
                'seo_title' => 'JPG to PDF Converter — Fast & Private',
                'seo_description' => 'Convert JPG images to PDF with A4/Letter/custom page sizes in your browser.',
            ],
            'png-to-pdf' => [
                'slug' => 'png-to-pdf', 'name' => 'PNG to PDF', 'category' => 'convert',
                'desc' => 'Convert transparent or opaque PNG graphics into a high-clarity PDF.',
                'accept' => '.png,image/png', 'multiple' => true, 'mode' => 'image_to_pdf',
                'color' => '#DB2777', 'bg' => '#FCE7F3',
                'seo_title' => 'PNG to PDF Converter Online',
                'seo_description' => 'Convert PNG images to PDF with custom margins and orientation.',
            ],
            'webp-to-pdf' => [
                'slug' => 'webp-to-pdf', 'name' => 'WEBP to PDF', 'category' => 'convert',
                'desc' => 'Turn modern WEBP images into universally compatible PDF files.',
                'accept' => '.webp,image/webp', 'multiple' => true, 'mode' => 'image_to_pdf',
                'color' => '#C026D3', 'bg' => '#FAE8FF',
                'seo_title' => 'WEBP to PDF Converter',
                'seo_description' => 'Convert WEBP images to PDF directly in your browser.',
            ],
            'avif-to-pdf' => [
                'slug' => 'avif-to-pdf', 'name' => 'AVIF to PDF', 'category' => 'convert',
                'desc' => 'Convert next-gen AVIF images into shareable PDF documents.',
                'accept' => '.avif,image/avif', 'multiple' => true, 'mode' => 'image_to_pdf',
                'color' => '#9333EA', 'bg' => '#F3E8FF',
                'seo_title' => 'AVIF to PDF Converter',
                'seo_description' => 'Convert AVIF images to PDF privately in your browser.',
            ],
            'text-to-pdf' => [
                'slug' => 'text-to-pdf', 'name' => 'Text to PDF', 'category' => 'convert',
                'desc' => 'Convert plain text or Markdown notes into a cleanly formatted PDF.',
                'accept' => '.txt,.md,text/plain', 'multiple' => false, 'mode' => 'text_to_pdf',
                'color' => '#475569', 'bg' => '#F1F5F9',
                'seo_title' => 'Text to PDF Converter',
                'seo_description' => 'Convert plain text files or pasted text into formatted PDF documents.',
            ],
            'html-to-pdf' => [
                'slug' => 'html-to-pdf', 'name' => 'HTML to PDF', 'category' => 'convert',
                'desc' => 'Render clean HTML markup or local HTML files into a multi-page PDF.',
                'accept' => '.html,.htm,text/html', 'multiple' => false, 'mode' => 'html_to_pdf',
                'color' => '#EA580C', 'bg' => '#FFEDD5',
                'seo_title' => 'HTML to PDF Converter',
                'seo_description' => 'Convert HTML snippets or files into PDF locally in your browser.',
            ],
            'pdf-to-jpg' => [
                'slug' => 'pdf-to-jpg', 'name' => 'PDF to JPG', 'category' => 'convert',
                'desc' => 'Render PDF pages into crisp JPG images at 72 to 600 DPI.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'pdf_to_image', 'default_img_fmt' => 'jpg',
                'color' => '#D97706', 'bg' => '#FEF3C7',
                'seo_title' => 'PDF to JPG Converter — High DPI & ZIP Export',
                'seo_description' => 'Convert PDF pages to JPG images with selectable DPI and ZIP download.',
            ],
            'pdf-to-png' => [
                'slug' => 'pdf-to-png', 'name' => 'PDF to PNG', 'category' => 'convert',
                'desc' => 'Export PDF pages as lossless PNG images with optional transparency.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'pdf_to_image', 'default_img_fmt' => 'png',
                'color' => '#CA8A04', 'bg' => '#FEF9C3',
                'seo_title' => 'PDF to PNG Converter Online',
                'seo_description' => 'Convert PDF pages to lossless PNG images in your browser.',
            ],
            'pdf-to-webp' => [
                'slug' => 'pdf-to-webp', 'name' => 'PDF to WEBP', 'category' => 'convert',
                'desc' => 'Convert PDF pages into lightweight WEBP images for fast web use.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'pdf_to_image', 'default_img_fmt' => 'webp',
                'color' => '#0891B2', 'bg' => '#CFFAFE',
                'seo_title' => 'PDF to WEBP Converter',
                'seo_description' => 'Convert PDF pages to WEBP images with custom resolution and DPI.',
            ],
            'pdf-to-text' => [
                'slug' => 'pdf-to-text', 'name' => 'PDF to Text', 'category' => 'convert',
                'desc' => 'Extract readable text content from PDF pages and save as a .txt file.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'pdf_to_text',
                'color' => '#334155', 'bg' => '#F1F5F9',
                'seo_title' => 'PDF to Text Extractor — Extract Text Privately',
                'seo_description' => 'Extract text from PDF documents using PDF.js in your browser.',
            ],
            'extract-images-from-pdf' => [
                'slug' => 'extract-images-from-pdf', 'name' => 'Extract PDF Images', 'category' => 'convert',
                'desc' => 'Render and export high-resolution page images from any PDF as a ZIP.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'pdf_to_image', 'default_img_fmt' => 'png',
                'color' => '#0284C7', 'bg' => '#E0F2FE',
                'seo_title' => 'Extract Images from PDF',
                'seo_description' => 'Export high-resolution images from PDF pages directly in your browser.',
            ],

            // EDIT PDF
            'edit-pdf' => [
                'slug' => 'edit-pdf', 'name' => 'Edit PDF', 'category' => 'edit',
                'desc' => 'Add text, images, drawings, highlights, shapes, and signatures to PDFs.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'editor',
                'color' => '#7C22F5', 'bg' => '#F3E8FF',
                'seo_title' => 'Edit PDF Online — Add Text, Shapes, Draw & Sign',
                'seo_description' => 'Edit PDF documents in your browser by adding text, images, highlights, shapes, and signatures.',
            ],
            'crop-pdf' => [
                'slug' => 'crop-pdf', 'name' => 'Crop PDF', 'category' => 'edit',
                'desc' => 'Trim margins and crop PDF pages using an interactive crop box.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'crop',
                'color' => '#6D28D9', 'bg' => '#EDE9FE',
                'seo_title' => 'Crop PDF Pages Online',
                'seo_description' => 'Crop PDF page margins visually in your browser.',
            ],
            'add-text-pdf' => [
                'slug' => 'add-text-pdf', 'name' => 'Add Text to PDF', 'category' => 'edit',
                'desc' => 'Place custom text overlays with chosen font, size, color, and opacity.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'editor', 'default_editor_tool' => 'text',
                'color' => '#2563EB', 'bg' => '#DBEAFE',
                'seo_title' => 'Add Text to PDF Online',
                'seo_description' => 'Add customizable text annotations onto PDF pages in your browser.',
            ],
            'add-images-pdf' => [
                'slug' => 'add-images-pdf', 'name' => 'Add Images to PDF', 'category' => 'edit',
                'desc' => 'Insert logos, stamps, or photos anywhere on your PDF pages.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'editor', 'default_editor_tool' => 'image',
                'color' => '#0D9488', 'bg' => '#CCFBF1',
                'seo_title' => 'Add Images to PDF Online',
                'seo_description' => 'Insert and position images on PDF pages privately.',
            ],
            'watermark-pdf' => [
                'slug' => 'watermark-pdf', 'name' => 'Add Watermark', 'category' => 'edit',
                'desc' => 'Stamp text or image watermarks with custom opacity, rotation, and range.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'watermark',
                'color' => '#7C3AED', 'bg' => '#EDE9FE',
                'seo_title' => 'Watermark PDF — Add Text or Image Watermark',
                'seo_description' => 'Add customizable text or image watermarks to PDF pages in your browser.',
            ],
            'add-page-numbers' => [
                'slug' => 'add-page-numbers', 'name' => 'Add Page Numbers', 'category' => 'edit',
                'desc' => 'Insert formatted page numbers with custom start number, position, and margins.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'page_numbers',
                'color' => '#4F46E5', 'bg' => '#E0E7FF',
                'seo_title' => 'Add Page Numbers to PDF',
                'seo_description' => 'Number PDF pages with custom format, position, and starting index.',
            ],
            'annotate-pdf' => [
                'slug' => 'annotate-pdf', 'name' => 'Annotate PDF', 'category' => 'edit',
                'desc' => 'Add rectangles, circles, lines, arrows, and callout notes to PDFs.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'editor', 'default_editor_tool' => 'rect',
                'color' => '#0891B2', 'bg' => '#CFFAFE',
                'seo_title' => 'Annotate PDF Online',
                'seo_description' => 'Annotate PDF documents with shapes, arrows, and notes in your browser.',
            ],
            'highlight-pdf' => [
                'slug' => 'highlight-pdf', 'name' => 'Highlight PDF', 'category' => 'edit',
                'desc' => 'Highlight important sections on PDF pages with translucent markers.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'editor', 'default_editor_tool' => 'highlight',
                'color' => '#EAB308', 'bg' => '#FEF9C3',
                'seo_title' => 'Highlight PDF Online',
                'seo_description' => 'Highlight sections of a PDF document directly in your browser.',
            ],
            'draw-on-pdf' => [
                'slug' => 'draw-on-pdf', 'name' => 'Draw on PDF', 'category' => 'edit',
                'desc' => 'Sketch freehand annotations and markups directly onto PDF pages.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'editor', 'default_editor_tool' => 'draw',
                'color' => '#EC4899', 'bg' => '#FCE7F3',
                'seo_title' => 'Draw on PDF Online',
                'seo_description' => 'Freehand draw and mark up PDF pages in your browser.',
            ],
            'sign-pdf' => [
                'slug' => 'sign-pdf', 'name' => 'Sign PDF', 'category' => 'edit',
                'desc' => 'Draw or upload your signature and place it cleanly onto any PDF page.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'editor', 'default_editor_tool' => 'sign',
                'color' => '#16A34A', 'bg' => '#DCFCE7',
                'seo_title' => 'Sign PDF Online — Electronic Signature',
                'seo_description' => 'Sign PDF documents by drawing or uploading a signature in your browser.',
            ],

            // PDF SECURITY
            'unlock-pdf' => [
                'slug' => 'unlock-pdf', 'name' => 'Unlock PDF', 'category' => 'security',
                'desc' => 'Remove password protection from a PDF using your authorized password.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'unlock',
                'color' => '#059669', 'bg' => '#D1FAE5',
                'seo_title' => 'Unlock PDF with Authorized Password',
                'seo_description' => 'Remove password protection from your PDF using the authorized password.',
            ],
            'remove-pdf-metadata' => [
                'slug' => 'remove-pdf-metadata', 'name' => 'Remove Metadata', 'category' => 'security',
                'desc' => 'Strip author, creator, producer, keywords, and timestamps from your PDF.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'remove_metadata',
                'color' => '#475569', 'bg' => '#F1F5F9',
                'seo_title' => 'Remove PDF Metadata & Properties',
                'seo_description' => 'Strip hidden document metadata and properties from PDF files.',
            ],
            'redact-pdf' => [
                'slug' => 'redact-pdf', 'name' => 'Permanently Redact PDF', 'category' => 'security',
                'desc' => 'Permanently black out and flatten sensitive areas so text cannot be recovered.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'redact',
                'color' => '#B91C1C', 'bg' => '#FEE2E2',
                'seo_title' => 'Permanently Redact PDF — Irreversible Content Removal',
                'seo_description' => 'Permanently redact sensitive PDF content by burning redactions into rasterized pages.',
            ],
            'view-pdf-info' => [
                'slug' => 'view-pdf-info', 'name' => 'View PDF Info', 'category' => 'security',
                'desc' => 'Inspect PDF page count, dimensions, metadata fields, and encryption status.',
                'accept' => '.pdf,application/pdf', 'multiple' => false, 'mode' => 'view_info',
                'color' => '#2563EB', 'bg' => '#DBEAFE',
                'seo_title' => 'View PDF Information & Metadata',
                'seo_description' => 'Inspect PDF document metadata, page sizes, and properties privately.',
            ],
        ];
    }
}
