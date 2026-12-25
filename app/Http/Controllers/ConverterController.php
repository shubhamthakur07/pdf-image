<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Process;

class ConverterController extends Controller
{
    /**
     * Optional server-side adapter for converting Office files (.doc, .docx, .xls, .xlsx, .ppt, .pptx)
     * to PDF using LibreOffice (`soffice --headless --convert-to pdf`).
     * Falls back with a structured JSON status when LibreOffice is not installed.
     */
    public function officeToPdf(Request $request): BinaryFileResponse|JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:25600', 'mimes:doc,docx,xls,xlsx,ppt,pptx,odt,ods,odp,rtf,txt,csv'],
        ]);

        $binary = $this->findLibreOfficeBinary();

        if ($binary === null) {
            return response()->json([
                'ok' => false,
                'adapter' => 'libreoffice',
                'message' => 'Server-side LibreOffice binary (soffice) is not configured on this host. Use Browser Mode in the UI for instant zero-upload conversion of .docx, .txt, and .csv files.',
            ], 501);
        }

        $uploaded = $request->file('file');
        $workDir = storage_path('app/tmp/convert-'.Str::uuid());
        File::ensureDirectoryExists($workDir);

        $inputName = 'input.'.$uploaded->getClientOriginalExtension();
        $uploaded->move($workDir, $inputName);
        $inputPath = $workDir.DIRECTORY_SEPARATOR.$inputName;

        $process = new Process([
            $binary,
            '--headless',
            '--norestore',
            '--convert-to',
            'pdf',
            '--outdir',
            $workDir,
            $inputPath,
        ]);
        $process->setTimeout(60);
        $process->run();

        $outputPath = $workDir.DIRECTORY_SEPARATOR.'input.pdf';

        if (! $process->isSuccessful() || ! File::exists($outputPath)) {
            File::deleteDirectory($workDir);

            return response()->json([
                'ok' => false,
                'message' => 'LibreOffice conversion failed.',
                'details' => $process->getErrorOutput(),
            ], 422);
        }

        $downloadName = pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME).'.pdf';

        register_shutdown_function(static function () use ($workDir): void {
            File::deleteDirectory($workDir);
        });

        return response()->download($outputPath, $downloadName, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Optional server-side adapter for converting PDF to Word (.docx) using LibreOffice Writer.
     * In default privacy-first mode, the browser extracts text and generates .docx/.txt locally.
     */
    public function pdfToWord(Request $request): BinaryFileResponse|JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:25600', 'mimes:pdf'],
        ]);

        $binary = $this->findLibreOfficeBinary();

        if ($binary === null) {
            return response()->json([
                'ok' => false,
                'adapter' => 'libreoffice',
                'message' => 'Server-side LibreOffice binary (soffice) is not configured on this host. Browser Mode automatically extracts text into an editable .docx or .txt file without uploading.',
            ], 501);
        }

        $uploaded = $request->file('file');
        $workDir = storage_path('app/tmp/convert-'.Str::uuid());
        File::ensureDirectoryExists($workDir);

        $inputPath = $workDir.DIRECTORY_SEPARATOR.'input.pdf';
        $uploaded->move($workDir, 'input.pdf');

        $process = new Process([
            $binary,
            '--headless',
            '--infilter=writer_pdf_import',
            '--convert-to',
            'docx',
            '--outdir',
            $workDir,
            $inputPath,
        ]);
        $process->setTimeout(60);
        $process->run();

        $outputPath = $workDir.DIRECTORY_SEPARATOR.'input.docx';

        if (! $process->isSuccessful() || ! File::exists($outputPath)) {
            File::deleteDirectory($workDir);

            return response()->json([
                'ok' => false,
                'message' => 'LibreOffice PDF-to-Word conversion failed.',
            ], 422);
        }

        $downloadName = pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME).'.docx';

        register_shutdown_function(static function () use ($workDir): void {
            File::deleteDirectory($workDir);
        });

        return response()->download($outputPath, $downloadName);
    }

    /**
     * Check whether a server-side LibreOffice adapter is available.
     */
    public function capabilities(): JsonResponse
    {
        return response()->json([
            'libreoffice_available' => $this->findLibreOfficeBinary() !== null,
        ]);
    }

    private function findLibreOfficeBinary(): ?string
    {
        $configured = env('LIBREOFFICE_BINARY');
        if ($configured && is_executable($configured)) {
            return $configured;
        }

        $candidates = PHP_OS_FAMILY === 'Windows'
            ? [
                'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
                'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
            ]
            : ['/usr/bin/soffice', '/usr/bin/libreoffice', '/usr/local/bin/soffice'];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}
