<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TelemetryFilesController extends Controller
{
    private function getCsvPath(): string
    {
        return '/data/csv';
    }

    public function index()
    {
        $csvPath = $this->getCsvPath();
        $files = [];

        if (is_dir($csvPath) && is_readable($csvPath)) {
            $items = scandir($csvPath);
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $fullPath = $csvPath . '/' . $item;
                if (is_file($fullPath) && (str_ends_with($item, '.csv') || str_ends_with($item, '.xlsx'))) {
                    $files[] = [
                        'name' => $item,
                        'size' => filesize($fullPath),
                        'modified' => filemtime($fullPath),
                        'type' => str_ends_with($item, '.csv') ? 'CSV' : 'XLSX',
                    ];
                }
            }
            // Сортируем по дате изменения (новые первыми)
            usort($files, fn($a, $b) => $b['modified'] <=> $a['modified']);
        }

        return view('telemetry.files', [
            'files' => $files,
            'csvPath' => $csvPath,
        ]);
    }

    public function download(string $filename)
    {
        $csvPath = $this->getCsvPath();
        $filePath = $csvPath . '/' . basename($filename);

        // Проверка безопасности
        if (!str_ends_with($filename, '.csv') && !str_ends_with($filename, '.xlsx')) {
            abort(400, 'Недопустимый тип файла');
        }

        if (!file_exists($filePath) || !is_readable($filePath)) {
            abort(404, 'Файл не найден');
        }

        // Проверка, что файл находится в правильной директории (защита от path traversal)
        $realPath = realpath($filePath);
        $realCsvPath = realpath($csvPath);
        if (!$realPath || !$realCsvPath || !str_starts_with($realPath, $realCsvPath)) {
            abort(403, 'Доступ запрещен');
        }

        return response()->download($filePath, basename($filename));
    }
}

