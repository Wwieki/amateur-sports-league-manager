<?php

declare(strict_types=1);

class LeagueIconService
{
    public const MAX_SIZE_BYTES = 2097152; // 2 MB
    public const UPLOAD_REL_DIR = 'public/uploads/leagues';

    public static function validatePngFile(string $filePath): ?string
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return 'Nie można odczytać przesłanego pliku.';
        }

        $size = filesize($filePath);
        if ($size === false || $size <= 0) {
            return 'Przesłany plik jest pusty.';
        }

        if ($size > self::MAX_SIZE_BYTES) {
            return 'Ikona ligi nie może przekraczać 2 MB.';
        }

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            return 'Nie można zweryfikować nagłówka pliku.';
        }
        $header = fread($handle, 8);
        fclose($handle);

        if ($header !== "\x89PNG\r\n\x1a\n") {
            return 'Dozwolone są wyłącznie pliki w formacie PNG.';
        }

        $info = @getimagesize($filePath);
        if ($info === false || ($info[2] ?? 0) !== IMAGETYPE_PNG) {
            return 'Plik nie jest prawidłowym obrazem PNG.';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $file
     * @return array{success: bool, path: ?string, error: ?string}
     */
    public static function uploadPng(array $file, string $projectRoot): array
    {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return [
                'success' => false,
                'path' => null,
                'error' => 'Błąd podczas przesyłania ikony PNG.',
            ];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $validationError = self::validatePngFile($tmpPath);
        if ($validationError !== null) {
            return [
                'success' => false,
                'path' => null,
                'error' => $validationError,
            ];
        }

        $targetDir = rtrim($projectRoot, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::UPLOAD_REL_DIR);
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return [
                'success' => false,
                'path' => null,
                'error' => 'Nie udało się utworzyć katalogu na ikony lig.',
            ];
        }

        $filename = 'league_' . bin2hex(random_bytes(8)) . '.png';
        $destPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return [
                'success' => false,
                'path' => null,
                'error' => 'Nie udało się zapisać ikony ligi na serwerze.',
            ];
        }

        return [
            'success' => true,
            'path' => self::UPLOAD_REL_DIR . '/' . $filename,
            'error' => null,
        ];
    }

    public static function deleteIcon(?string $iconPath, string $projectRoot): void
    {
        if ($iconPath === null || $iconPath === '') {
            return;
        }

        if (str_contains($iconPath, '..')
            || !str_starts_with($iconPath, self::UPLOAD_REL_DIR . '/')
            || !str_ends_with($iconPath, '.png')) {
            return;
        }

        $fullPath = rtrim($projectRoot, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $iconPath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public static function renderIconHtml(League $league, string $sizeClass = 'league-icon-md'): string
    {
        $sizeEsc = htmlspecialchars($sizeClass, ENT_QUOTES, 'UTF-8');
        $nameEsc = htmlspecialchars($league->name, ENT_QUOTES, 'UTF-8');

        if ($league->iconPath !== null && $league->iconPath !== '') {
            $projectRoot = dirname(__DIR__, 2);
            $fullPath = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $league->iconPath);
            if (is_file($fullPath)) {
                $srcEsc = htmlspecialchars($league->iconPath, ENT_QUOTES, 'UTF-8');
                return '<img src="' . $srcEsc . '" alt="Ikona ' . $nameEsc . '" class="league-icon ' . $sizeEsc . '">';
            }
        }

        $trimmed = trim($league->name);
        $initials = $trimmed !== '' ? mb_strtoupper(mb_substr($trimmed, 0, 2)) : 'LG';
        $initialsEsc = htmlspecialchars($initials, ENT_QUOTES, 'UTF-8');

        return '<span class="league-icon league-icon-fallback ' . $sizeEsc . '" aria-hidden="true">' . $initialsEsc . '</span>';
    }
}
