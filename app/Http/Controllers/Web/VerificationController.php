<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Settings\SettingsService;
use Illuminate\Http\Response;

class VerificationController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {
    }

    public function serve(string $filename): Response
    {
        $configuredFilename = trim((string) $this->settings->get('payments.verification_filename', ''));
        $configuredContent = (string) $this->settings->get('payments.verification_content', '');

        if ($configuredFilename === '' || $configuredContent === '' || ! hash_equals($configuredFilename, $filename)) {
            abort(404);
        }

        return response($configuredContent, 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
