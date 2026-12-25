<?php

namespace App\Support;

class ToolCatalog
{
    public const CATEGORIES = [
        'All',
        'Sign & Edit',
        'Organize',
        'Optimize',
        'Convert',
        'Security',
    ];

    /**
     * Full catalog of tools with SEO metadata, how-to steps, FAQs, and UI styling.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            [
                'slug' => 'sign-pdf',
                'path' => '/sign-pdf',
                'component' => 'Tools/SignPdf',
                'name' => 'Sign PDF',
                'tagline' => 'E-sign PDFs or images with drawn, typed, or uploaded signatures.',
                'category' => 'Sign & Edit',
                'badge' => 'Flagship',
                'icon' => 'PenTool',
                'accent' => 'rose',
                'seo_title' => 'Sign PDF Online Free — Private Browser E-Signature | SignVault PDF',
                'seo_description' => 'E-sign PDF documents or images securely in your browser. Draw, type, or upload your signature, add initials, date stamps, text, and checkmarks with zero server uploads.',
                'how_to' => [
                    'Upload your PDF or image document directly from your device — nothing leaves your browser.',
                    'Create your signature by drawing with mouse/touch, typing in cursive fonts, or uploading an image with background removal.',
                    'Drag, resize, rotate, and place signatures, initials, date stamps, text fields, or checkmarks onto any page, then click Sign & Download.',
                ],
                'faqs' => [
                    [
                        'q' => 'Are my documents uploaded to a server when I sign them?',
                        'a' => 'No. All PDF rendering and signature embedding happens 100% locally inside your web browser using pdfjs-dist and pdf-lib.',
                    ],
                    [
                        'q' => 'Can I sign on my phone or tablet?',
                        'a' => 'Yes. Our signature pad and page placement canvas support smooth touch gestures on iOS, Android, and desktop devices.',
                    ],
                    [
                        'q' => 'Can I remove the white paper background from a photographed signature?',
                        'a' => 'Yes. When uploading a signature image, toggle the "Remove White Background" option to make it transparent automatically.',
                    ],
                ],
                'next_actions' => ['compress-pdf', 'protect-pdf', 'merge-pdf'],
            ],
            [
                'slug' => 'merge-pdf',
                'path' => '/merge-pdf',
                'component' => 'Tools/MergePdf',
                'name' => 'Merge PDF',
                'tagline' => 'Combine multiple PDFs and reorder files or individual pages.',
                'category' => 'Organize',
                'badge' => 'Popular',
                'icon' => 'Files',
                'accent' => 'indigo',
                'seo_title' => 'Merge PDF Files Online Free — Combine PDFs in Browser | SignVault PDF',
                'seo_description' => 'Combine multiple PDF files in seconds with drag-and-drop file and page reordering. Fast, free, and 100% private in your browser.',
                'how_to' => [
                    'Drop two or more PDF files into the upload zone.',
                    'Drag and drop files to set the merge order, or switch to page-level mode to reorder individual pages.',
                    'Click Merge & Download to generate your combined PDF instantly.',
                ],
                'faqs' => [
                    [
                        'q' => 'Is there a limit on how many PDFs I can merge?',
                        'a' => 'There is no artificial server cap — you can merge as many files as your browser memory comfortably handles.',
                    ],
                    [
                        'q' => 'Does merging reduce PDF quality?',
                        'a' => 'No. Vector text, fonts, and embedded images are copied losslessly using pdf-lib.',
                    ],
                ],
                'next_actions' => ['sign-pdf', 'compress-pdf', 'add-page-numbers'],
            ],
            [
                'slug' => 'split-pdf',
                'path' => '/split-pdf',
                'component' => 'Tools/SplitPdf',
                'name' => 'Split PDF',
                'tagline' => 'Split by page ranges, extract pages, or burst all pages as ZIP.',
                'category' => 'Organize',
                'badge' => null,
                'icon' => 'Scissors',
                'accent' => 'violet',
                'seo_title' => 'Split PDF Online Free — Extract Pages or Burst to ZIP | SignVault PDF',
                'seo_description' => 'Split any PDF by custom page ranges, extract specific pages, or burst every page into individual PDFs packed in a ZIP file.',
                'how_to' => [
                    'Upload the PDF document you want to split.',
                    'Choose Range Split (e.g., 1-3, 4-6), Extract Selected Pages, or Burst Every Page.',
                    'Click Process & Download to save a single PDF or a ZIP archive of split files.',
                ],
                'faqs' => [
                    [
                        'q' => 'How do I extract non-consecutive pages?',
                        'a' => 'Use Extract Mode and click the page thumbnails you want, or enter comma-separated pages like 1, 3, 5-8.',
                    ],
                ],
                'next_actions' => ['merge-pdf', 'organize-pdf', 'compress-pdf'],
            ],
            [
                'slug' => 'remove-pages',
                'path' => '/remove-pages',
                'component' => 'Tools/RemovePages',
                'name' => 'Remove Pages',
                'tagline' => 'Visually click thumbnails to delete unwanted pages from a PDF.',
                'category' => 'Organize',
                'badge' => null,
                'icon' => 'Trash2',
                'accent' => 'red',
                'seo_title' => 'Remove Pages from PDF Online Free | SignVault PDF',
                'seo_description' => 'Delete unwanted pages from any PDF visually using instant page thumbnails. Processed privately in your browser.',
                'how_to' => [
                    'Upload a PDF file to view thumbnails of every page.',
                    'Click any page thumbnail to mark it for removal (or enter page numbers in the sidebar).',
                    'Click Remove Pages & Download to save your cleaned PDF.',
                ],
                'faqs' => [
                    [
                        'q' => 'Can I undo a page selection before downloading?',
                        'a' => 'Yes. Simply click a marked page again to keep it, or click "Reset Selection" before processing.',
                    ],
                ],
                'next_actions' => ['organize-pdf', 'compress-pdf', 'sign-pdf'],
            ],
            [
                'slug' => 'organize-pdf',
                'path' => '/organize-pdf',
                'component' => 'Tools/OrganizePdf',
                'name' => 'Organize PDF',
                'tagline' => 'Drag-and-drop reorder pages, rotate individual pages, and save.',
                'category' => 'Organize',
                'badge' => null,
                'icon' => 'LayoutGrid',
                'accent' => 'blue',
                'seo_title' => 'Organize & Reorder PDF Pages Online Free | SignVault PDF',
                'seo_description' => 'Rearrange, rotate, or delete individual pages in your PDF using visual drag-and-drop thumbnails directly in your browser.',
                'how_to' => [
                    'Upload your PDF to render all page thumbnails.',
                    'Drag and drop pages into your desired order, or rotate/remove individual pages.',
                    'Click Save & Download to export the reorganized PDF.',
                ],
                'faqs' => [
                    [
                        'q' => 'Can I rotate just one sideways page while reordering?',
                        'a' => 'Yes. Each page card has quick rotate-left, rotate-right, and delete buttons.',
                    ],
                ],
                'next_actions' => ['sign-pdf', 'add-page-numbers', 'compress-pdf'],
            ],
            [
                'slug' => 'compress-pdf',
                'path' => '/compress-pdf',
                'component' => 'Tools/CompressPdf',
                'name' => 'Compress PDF',
                'tagline' => 'Shrink PDF file size with Low, Recommended, or Extreme presets.',
                'category' => 'Optimize',
                'badge' => 'Popular',
                'icon' => 'Minimize2',
                'accent' => 'emerald',
                'seo_title' => 'Compress PDF Online Free — Reduce PDF Size in Browser | SignVault PDF',
                'seo_description' => 'Reduce PDF file size locally in your browser with Low, Recommended, and Extreme compression presets and instant savings breakdown.',
                'how_to' => [
                    'Select or drop your PDF into the uploader.',
                    'Choose Low (lossless optimization), Recommended (balanced size & clarity), or Extreme (maximum reduction).',
                    'Click Compress & Download to see exact size savings and save your compressed PDF.',
                ],
                'faqs' => [
                    [
                        'q' => 'Which compression preset should I pick?',
                        'a' => 'Recommended works best for email and web uploads. Use Low to preserve selectable vector text, or Extreme for scanned/image-heavy files.',
                    ],
                ],
                'next_actions' => ['sign-pdf', 'protect-pdf', 'merge-pdf'],
            ],
            [
                'slug' => 'rotate-pdf',
                'path' => '/rotate-pdf',
                'component' => 'Tools/RotatePdf',
                'name' => 'Rotate PDF',
                'tagline' => 'Rotate single or all PDF pages 90°, 180°, or 270° with preview.',
                'category' => 'Optimize',
                'badge' => null,
                'icon' => 'RotateCw',
                'accent' => 'teal',
                'seo_title' => 'Rotate PDF Pages Online Free — 90°, 180°, 270° | SignVault PDF',
                'seo_description' => 'Fix upside-down or sideways PDF pages permanently. Rotate single pages or the entire document in your browser.',
                'how_to' => [
                    'Upload the PDF whose pages need rotation.',
                    'Rotate all pages at once from the sidebar or rotate specific pages individually.',
                    'Click Apply & Download to save the permanently rotated PDF.',
                ],
                'faqs' => [
                    [
                        'q' => 'Is the rotation saved permanently in the PDF?',
                        'a' => 'Yes. Page rotation metadata is updated inside the PDF file so every viewer opens it upright.',
                    ],
                ],
                'next_actions' => ['organize-pdf', 'crop-pdf', 'sign-pdf'],
            ],
            [
                'slug' => 'edit-pdf',
                'path' => '/edit-pdf',
                'component' => 'Tools/EditPdf',
                'name' => 'Edit PDF',
                'tagline' => 'Add text, highlights, shapes, and images directly onto PDF pages.',
                'category' => 'Sign & Edit',
                'badge' => null,
                'icon' => 'Edit3',
                'accent' => 'amber',
                'seo_title' => 'Edit PDF Online Free — Add Text, Highlights & Shapes | SignVault PDF',
                'seo_description' => 'Annotate and edit PDFs in your browser by adding custom text, highlight boxes, rectangles, circles, lines, and embedded images.',
                'how_to' => [
                    'Upload your PDF to open the interactive page editor.',
                    'Select Text, Highlight, Rectangle, Circle, Line, or Image from the toolbar and click or drag on the page.',
                    'Adjust colors, sizes, and positions, then click Export Edited PDF.',
                ],
                'faqs' => [
                    [
                        'q' => 'Are annotations baked into the downloaded PDF?',
                        'a' => 'Yes. Every text label, highlight, shape, and image is embedded cleanly onto the PDF page via pdf-lib.',
                    ],
                ],
                'next_actions' => ['sign-pdf', 'add-watermark', 'compress-pdf'],
            ],
            [
                'slug' => 'add-page-numbers',
                'path' => '/add-page-numbers',
                'component' => 'Tools/AddPageNumbers',
                'name' => 'Add Page Numbers',
                'tagline' => 'Insert customizable page numbers in top or bottom positions.',
                'category' => 'Sign & Edit',
                'badge' => null,
                'icon' => 'Hash',
                'accent' => 'sky',
                'seo_title' => 'Add Page Numbers to PDF Online Free | SignVault PDF',
                'seo_description' => 'Add clean page numbers to any PDF with custom position, starting number, format, font size, and margin controls.',
                'how_to' => [
                    'Upload your PDF document.',
                    'Pick a 6-point position, numbering format (e.g., 1, Page 1 of N), starting number, and font size.',
                    'Click Add Numbers & Download to save the numbered PDF.',
                ],
                'faqs' => [
                    [
                        'q' => 'Can I skip numbering the cover page?',
                        'a' => 'Yes. Set "Start numbering from page" to 2 to leave the cover page unnumbered.',
                    ],
                ],
                'next_actions' => ['add-watermark', 'sign-pdf', 'protect-pdf'],
            ],
            [
                'slug' => 'add-watermark',
                'path' => '/add-watermark',
                'component' => 'Tools/AddWatermark',
                'name' => 'Add Watermark',
                'tagline' => 'Stamp text or image watermarks with opacity, rotation, and tiling.',
                'category' => 'Sign & Edit',
                'badge' => null,
                'icon' => 'Stamp',
                'accent' => 'fuchsia',
                'seo_title' => 'Add Watermark to PDF Online Free — Text or Image | SignVault PDF',
                'seo_description' => 'Protect drafts and documents by adding customizable text or logo watermarks with opacity, rotation, and placement controls.',
                'how_to' => [
                    'Upload the PDF you want to watermark.',
                    'Choose Text or Image watermark and customize opacity, rotation angle, scale, and position.',
                    'Click Apply Watermark & Download to export.',
                ],
                'faqs' => [
                    [
                        'q' => 'Can I tile a watermark diagonally across every page?',
                        'a' => 'Yes. Choose the "Tiled" layout option with a 45° or -45° rotation and low opacity.',
                    ],
                ],
                'next_actions' => ['protect-pdf', 'sign-pdf', 'compress-pdf'],
            ],
            [
                'slug' => 'crop-pdf',
                'path' => '/crop-pdf',
                'component' => 'Tools/CropPdf',
                'name' => 'Crop PDF',
                'tagline' => 'Visual interactive crop box to trim margins on one or all pages.',
                'category' => 'Sign & Edit',
                'badge' => null,
                'icon' => 'Crop',
                'accent' => 'orange',
                'seo_title' => 'Crop PDF Online Free — Trim Page Margins Visually | SignVault PDF',
                'seo_description' => 'Trim white margins or crop specific areas of your PDF using an interactive visual crop box in your browser.',
                'how_to' => [
                    'Upload a PDF to display the interactive crop preview.',
                    'Drag the crop handles or enter exact Top/Right/Bottom/Left trim values.',
                    'Apply to the current page or all pages, then click Crop & Download.',
                ],
                'faqs' => [
                    [
                        'q' => 'Can I apply the same crop box to every page?',
                        'a' => 'Yes. Select "All Pages" in the sidebar to crop the entire document uniformly.',
                    ],
                ],
                'next_actions' => ['compress-pdf', 'rotate-pdf', 'sign-pdf'],
            ],
            [
                'slug' => 'jpg-to-pdf',
                'path' => '/jpg-to-pdf',
                'component' => 'Tools/JpgToPdf',
                'name' => 'JPG / PNG to PDF',
                'tagline' => 'Convert multiple images into a polished PDF with page size & margins.',
                'category' => 'Convert',
                'badge' => 'Popular',
                'icon' => 'ImagePlus',
                'accent' => 'cyan',
                'seo_title' => 'JPG & PNG to PDF Converter Online Free | SignVault PDF',
                'seo_description' => 'Convert JPG, PNG, and WebP images to a single PDF with custom orientation, margins, and A4/Letter sizing directly in your browser.',
                'how_to' => [
                    'Upload one or more JPG, PNG, or WebP images and drag to reorder them.',
                    'Select Page Size (A4, Letter, or Fit to Image), Orientation, and Margin width.',
                    'Click Convert to PDF & Download.',
                ],
                'faqs' => [
                    [
                        'q' => 'Are WebP images supported as well?',
                        'a' => 'Yes. WebP images are automatically decoded via HTML5 canvas and embedded cleanly into your PDF.',
                    ],
                ],
                'next_actions' => ['compress-pdf', 'sign-pdf', 'protect-pdf'],
            ],
            [
                'slug' => 'pdf-to-jpg',
                'path' => '/pdf-to-jpg',
                'component' => 'Tools/PdfToJpg',
                'name' => 'PDF to JPG / PNG',
                'tagline' => 'Render PDF pages as crisp PNG or JPG images individually or as ZIP.',
                'category' => 'Convert',
                'badge' => null,
                'icon' => 'Images',
                'accent' => 'teal',
                'seo_title' => 'PDF to JPG / PNG Converter Online Free — High DPI | SignVault PDF',
                'seo_description' => 'Convert PDF pages into high-resolution JPG or PNG images in your browser. Download individual pages or all pages in a ZIP archive.',
                'how_to' => [
                    'Upload a PDF file to preview all pages.',
                    'Choose output format (JPG or PNG), resolution scale (1x–3x), and select pages.',
                    'Download individual page images or export every page together as a ZIP file.',
                ],
                'faqs' => [
                    [
                        'q' => 'Which resolution should I choose?',
                        'a' => 'Use 2x (144 DPI) for sharp screens and presentations, or 3x (216 DPI) for print-ready graphics.',
                    ],
                ],
                'next_actions' => ['image-to-text', 'jpg-to-pdf', 'compress-pdf'],
            ],
            [
                'slug' => 'html-to-pdf',
                'path' => '/html-to-pdf',
                'component' => 'Tools/HtmlToPdf',
                'name' => 'HTML / Text to PDF',
                'tagline' => 'Convert formatted HTML or plain text into a clean multi-page PDF.',
                'category' => 'Convert',
                'badge' => null,
                'icon' => 'FileCode2',
                'accent' => 'blue',
                'seo_title' => 'HTML & Rich Text to PDF Converter Free | SignVault PDF',
                'seo_description' => 'Paste formatted HTML, notes, or document text, preview it live, and export a clean multi-page PDF in your browser.',
                'how_to' => [
                    'Paste HTML markup or write plain/formatted text in the editor.',
                    'Configure page size (A4 or Letter), margins, and font styling while viewing the live preview.',
                    'Click Generate & Download PDF.',
                ],
                'faqs' => [
                    [
                        'q' => 'Does it support headings, tables, and lists?',
                        'a' => 'Yes. Standard HTML headings, paragraphs, bold/italic styles, lists, and tables render cleanly into the PDF.',
                    ],
                ],
                'next_actions' => ['sign-pdf', 'add-page-numbers', 'protect-pdf'],
            ],
            [
                'slug' => 'office-to-pdf',
                'path' => '/office-to-pdf',
                'component' => 'Tools/OfficeToPdf',
                'name' => 'Office to PDF',
                'tagline' => 'Convert Word, Excel, PowerPoint, or text files to PDF.',
                'category' => 'Convert',
                'badge' => 'Adapter',
                'icon' => 'FileSpreadsheet',
                'accent' => 'indigo',
                'seo_title' => 'Word, Excel & PPT to PDF Converter | SignVault PDF',
                'seo_description' => 'Convert .docx, .xlsx, .pptx, .txt, and .csv files to PDF via browser parsing or optional server-side LibreOffice conversion.',
                'how_to' => [
                    'Upload a Word (.docx), Excel (.xlsx), PowerPoint (.pptx), or text/CSV file.',
                    'Choose Browser Mode (instant client-side extraction for .docx/.txt/.csv) or Server LibreOffice Adapter when configured.',
                    'Click Convert to PDF & Download.',
                ],
                'faqs' => [
                    [
                        'q' => 'How does Office to PDF work without uploading?',
                        'a' => 'Browser Mode unpacks .docx XML and .txt/.csv directly in JS using JSZip + jsPDF. For complex .xlsx/.pptx layouts, enable LibreOffice in ConverterController.',
                    ],
                ],
                'next_actions' => ['sign-pdf', 'compress-pdf', 'protect-pdf'],
            ],
            [
                'slug' => 'pdf-to-word',
                'path' => '/pdf-to-word',
                'component' => 'Tools/PdfToWord',
                'name' => 'PDF to Word',
                'tagline' => 'Extract PDF text into an editable Word (.docx) or .txt file.',
                'category' => 'Convert',
                'badge' => 'Client + Adapter',
                'icon' => 'FileText',
                'accent' => 'sky',
                'seo_title' => 'PDF to Word (.docx) Converter Online Free | SignVault PDF',
                'seo_description' => 'Extract structured text from PDFs into an editable .docx Word document or .txt file locally in your browser, with optional server adapter.',
                'how_to' => [
                    'Upload your PDF document.',
                    'Preview the extracted text per page directly in your browser.',
                    'Download as a genuine Word (.docx) file or plain text (.txt) instantly.',
                ],
                'faqs' => [
                    [
                        'q' => 'Does this work completely offline/in-browser?',
                        'a' => 'Yes. Browser mode extracts text with pdfjs-dist and packages a valid OpenXML .docx file using JSZip.',
                    ],
                ],
                'next_actions' => ['image-to-text', 'edit-pdf', 'compress-pdf'],
            ],
            [
                'slug' => 'image-to-text',
                'path' => '/image-to-text',
                'component' => 'Tools/ImageToText',
                'name' => 'Image to Text (OCR)',
                'tagline' => 'Extract text from JPG, PNG, or WebP images locally via Tesseract OCR.',
                'category' => 'Convert',
                'badge' => 'OCR',
                'icon' => 'ScanText',
                'accent' => 'purple',
                'seo_title' => 'Image to Text OCR Online Free — Browser Tesseract.js | SignVault PDF',
                'seo_description' => 'Extract editable text from images using client-side Tesseract OCR with multi-language support, progress tracking, copy, and .txt export.',
                'how_to' => [
                    'Upload a JPG, PNG, or WebP image containing printed or clear handwritten text.',
                    'Select the document language (English by default) and click Extract Text.',
                    'Edit the recognized text if needed, then click Copy Text or Download .txt.',
                ],
                'faqs' => [
                    [
                        'q' => 'Are my scanned receipts or IDs uploaded to any OCR API?',
                        'a' => 'Never. Tesseract.js runs WebAssembly OCR directly inside your browser.',
                    ],
                ],
                'next_actions' => ['html-to-pdf', 'text-to-image', 'jpg-to-pdf'],
            ],
            [
                'slug' => 'text-to-image',
                'path' => '/text-to-image',
                'component' => 'Tools/TextToImage',
                'name' => 'Text to Image',
                'tagline' => 'Create crisp quote cards and banners on HTML5 Canvas as PNG/JPG.',
                'category' => 'Convert',
                'badge' => 'Studio',
                'icon' => 'Type',
                'accent' => 'pink',
                'seo_title' => 'Text to Image Generator Free — Quote & Banner Maker | SignVault PDF',
                'seo_description' => 'Turn text into crisp social graphics, quote cards, or banners using custom fonts, gradients, alignments, and Square/Portrait/Landscape sizes.',
                'how_to' => [
                    'Type your headline or quote in the text box.',
                    'Pick a font family, text color, background solid/gradient, alignment, and canvas dimensions.',
                    'Preview live and download instantly as a high-res PNG or JPG.',
                ],
                'faqs' => [
                    [
                        'q' => 'Does this use an external AI image API?',
                        'a' => 'No. Graphics are rendered instantaneously on a crisp HTML5 Canvas in your browser.',
                    ],
                ],
                'next_actions' => ['jpg-to-pdf', 'image-to-text'],
            ],
            [
                'slug' => 'protect-pdf',
                'path' => '/protect-pdf',
                'component' => 'Tools/ProtectPdf',
                'name' => 'Protect PDF',
                'tagline' => 'Encrypt a PDF with password protection and permission controls.',
                'category' => 'Security',
                'badge' => 'Encrypted',
                'icon' => 'Lock',
                'accent' => 'slate',
                'seo_title' => 'Protect PDF with Password Online Free | SignVault PDF',
                'seo_description' => 'Add password encryption and printing/copying restrictions to any PDF directly in your browser with zero file uploads.',
                'how_to' => [
                    'Upload the PDF you want to secure.',
                    'Enter a strong open password and optionally configure owner password and permissions.',
                    'Click Encrypt & Download to save your password-protected PDF.',
                ],
                'faqs' => [
                    [
                        'q' => 'Can you recover my PDF password if I forget it?',
                        'a' => 'No. Because encryption runs purely in your browser, we never see your file or password.',
                    ],
                ],
                'next_actions' => ['unlock-pdf', 'add-watermark', 'sign-pdf'],
            ],
            [
                'slug' => 'unlock-pdf',
                'path' => '/unlock-pdf',
                'component' => 'Tools/UnlockPdf',
                'name' => 'Unlock PDF',
                'tagline' => 'Remove password protection from a PDF when you know the password.',
                'category' => 'Security',
                'badge' => null,
                'icon' => 'Unlock',
                'accent' => 'emerald',
                'seo_title' => 'Unlock PDF Online Free — Remove Known PDF Password | SignVault PDF',
                'seo_description' => 'Remove password prompts from PDFs you own when you know the current password. 100% client-side in your browser.',
                'how_to' => [
                    'Upload your password-protected PDF.',
                    'Enter the current PDF password to decrypt it locally in memory.',
                    'Click Unlock & Download to save an unprotected copy.',
                ],
                'faqs' => [
                    [
                        'q' => 'Can this tool crack an unknown password?',
                        'a' => 'No. You must enter the valid current password to decrypt and strip password protection.',
                    ],
                ],
                'next_actions' => ['sign-pdf', 'merge-pdf', 'compress-pdf'],
            ],
            [
                'slug' => 'compare-pdf',
                'path' => '/compare-pdf',
                'component' => 'Tools/ComparePdf',
                'name' => 'Compare PDF',
                'tagline' => 'Side-by-side visual viewer with optional pixel difference highlight.',
                'category' => 'Security',
                'badge' => null,
                'icon' => 'GitCompareArrows',
                'accent' => 'violet',
                'seo_title' => 'Compare PDF Files Side-by-Side Online Free | SignVault PDF',
                'seo_description' => 'Visually compare two PDF documents side-by-side with synchronized page navigation and pixel-difference highlighting in your browser.',
                'how_to' => [
                    'Upload the Original PDF on the left and the Revised PDF on the right.',
                    'Step through pages simultaneously with synchronized zoom and page controls.',
                    'Toggle "Highlight Differences" to inspect visual pixel changes.',
                ],
                'faqs' => [
                    [
                        'q' => 'Are confidential contracts safe when comparing?',
                        'a' => 'Yes. Both PDFs are rendered locally on HTML5 canvases and never leave your computer.',
                    ],
                ],
                'next_actions' => ['sign-pdf', 'protect-pdf', 'merge-pdf'],
            ],
            [
                'slug' => 'grayscale-pdf',
                'path' => '/grayscale-pdf',
                'component' => 'Tools/GrayscalePdf',
                'name' => 'Grayscale PDF',
                'tagline' => 'Convert colored PDFs to crisp black-and-white for printing.',
                'category' => 'Optimize',
                'badge' => null,
                'icon' => 'Contrast',
                'accent' => 'zinc',
                'seo_title' => 'Convert PDF to Grayscale / Black & White Free | SignVault PDF',
                'seo_description' => 'Convert color PDF documents into crisp black-and-white grayscale PDFs to save ink and reduce print costs locally in your browser.',
                'how_to' => [
                    'Upload your color PDF document.',
                    'Choose quality DPI and contrast/threshold options.',
                    'Click Convert to Grayscale & Download.',
                ],
                'faqs' => [
                    [
                        'q' => 'Why convert a PDF to grayscale before printing?',
                        'a' => 'Grayscale PDFs preview exactly how monochrome printers render charts and photos and prevent accidental color ink usage.',
                    ],
                ],
                'next_actions' => ['compress-pdf', 'protect-pdf', 'sign-pdf'],
            ],
        ];
    }

    public static function findBySlug(string $slug): ?array
    {
        foreach (self::all() as $tool) {
            if ($tool['slug'] === $slug) {
                return $tool;
            }
        }

        return null;
    }

    /**
     * Lightweight summary list for homepage grid and quick-action navigation.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function summaries(): array
    {
        return array_map(fn (array $tool) => [
            'slug' => $tool['slug'],
            'path' => $tool['path'],
            'name' => $tool['name'],
            'tagline' => $tool['tagline'],
            'category' => $tool['category'],
            'badge' => $tool['badge'],
            'icon' => $tool['icon'],
            'accent' => $tool['accent'],
        ], self::all());
    }
}
