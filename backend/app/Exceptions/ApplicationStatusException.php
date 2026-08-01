<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ApplicationStatus;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ditandai saat sebuah permohonan diminta berpindah ke status yang tidak
 * sah menurut alur bisnis, atau saat syarat perpindahannya belum terpenuhi.
 */
class ApplicationStatusException extends Exception
{
    public static function invalidTransition(ApplicationStatus $from, ApplicationStatus $to): self
    {
        return new self(sprintf(
            'Permohonan berstatus "%s" tidak dapat diubah menjadi "%s".',
            $from->label(),
            $to->label(),
        ));
    }

    public static function because(string $reason): self
    {
        return new self($reason);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => ['status' => [$this->getMessage()]],
        ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }
}
