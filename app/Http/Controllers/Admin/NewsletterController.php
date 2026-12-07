<?php

/**
 * app/Http/Controllers/Admin/NewsletterController.php
 *
 * Aksi admin untuk mengekspor seluruh pelanggan newsletter ke berkas CSV,
 * lengkap dengan proteksi terhadap CSV/formula injection.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyediakan ekspor data pelanggan newsletter untuk admin.
 */
class NewsletterController extends Controller
{
    /**
     * Mengunduh seluruh pelanggan newsletter sebagai CSV secara streaming.
     * Data dibaca per batch agar hemat memori untuk jumlah besar.
     *
     * @return StreamedResponse Unduhan CSV.
     */
    public function export(): StreamedResponse
    {
        $filename = 'newsletter-subscribers-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['email', 'source', 'confirmed_at', 'created_at']);

            NewsletterSubscriber::query()->orderBy('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $this->safeCsv($row->email),
                        $this->safeCsv($row->source),
                        $row->confirmed_at?->toIso8601String(),
                        $row->created_at?->toIso8601String(),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Cegah CSV/formula injection: sel yang dimulai dengan =, +, -, @, tab,
     * atau CR akan dieksekusi sebagai formula saat dibuka di Excel/Sheets.
     */
    private function safeCsv(?string $value): string
    {
        $value = (string) $value;

        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
