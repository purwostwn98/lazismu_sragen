<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;

/**
 * One upload policy for every single-file form field: only PDF, JPG or PNG,
 * checked by BOTH the client-supplied extension and the real content type
 * (finfo on the temp file, via getMimeType()), and at most MAKS_UKURAN.
 *
 * Controllers call periksa() before saving anything, so a bad file stops the
 * whole request with a message instead of leaving a half-saved record, and
 * call aman() again right before move() as a last line of defence.
 */
class UploadGuard
{
    public const MAKS_UKURAN = 2097152; // 2 MB

    /** Allowed extensions => the mime types each may really be. */
    public const FORMAT = [
        'pdf'  => ['application/pdf'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
    ];

    /** Value for an <input type="file" accept="..."> matching FORMAT. */
    public const ACCEPT = '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png';

    /**
     * Checks the given fields of the current request. A field with no file
     * chosen is skipped (whether it is required is the caller's business).
     *
     * @param array<string, string> $fields field name => label shown to the user
     *
     * @return string[] error messages; empty when every uploaded file is fine
     */
    public static function periksa(IncomingRequest $request, array $fields): array
    {
        $galat = [];

        foreach ($fields as $field => $label) {
            $error = self::galat($request->getFile($field), $label);

            if ($error !== null) {
                $galat[] = $error;
            }
        }

        return $galat;
    }

    /** True only for a file that was uploaded, not yet moved, and passes the policy. */
    public static function aman(?UploadedFile $file): bool
    {
        return $file !== null
            && $file->getError() !== UPLOAD_ERR_NO_FILE
            && !$file->hasMoved()
            && self::galat($file, '') === null;
    }

    /** The error message for one file, or null when it is fine or absent. */
    private static function galat(?UploadedFile $file, string $label): ?string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $maksMb = self::MAKS_UKURAN / 1048576;

        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return "{$label} melebihi batas ukuran {$maksMb} MB.";
        }

        if (!$file->isValid()) {
            return "{$label} gagal diunggah, silakan coba lagi.";
        }

        $ext = strtolower($file->getClientExtension());

        if (!isset(self::FORMAT[$ext]) || !in_array($file->getMimeType(), self::FORMAT[$ext], true)) {
            return "{$label} harus berformat PDF, JPG, atau PNG.";
        }

        if ($file->getSize() > self::MAKS_UKURAN) {
            return "{$label} melebihi batas ukuran {$maksMb} MB.";
        }

        return null;
    }
}
