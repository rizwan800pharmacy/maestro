<?php

namespace App\Services\Logisti;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WorkflowDefinitions
{
    /** Retrieve the current active definition. Do not cache it across customer sessions. */
    public function active(string $slug): array
    {
        if (! preg_match('/^[a-z0-9][a-z0-9-]{0,159}$/', $slug)) {
            throw new RuntimeException('Invalid workflow identifier.');
        }

        $url = rtrim((string) config('services.logisti.identity_url'), '/');
        $token = (string) config('services.logisti.integration_token');
        if ($url === '' || $token === '') {
            throw new RuntimeException('LOGISTI workflow integration is not configured.');
        }

        $response = Http::timeout(8)->acceptJson()
            ->withHeaders(['X-Support-Integration-Token' => $token])
            ->get($url.'/api/v1/integrations/support/workflows/'.rawurlencode($slug))
            ->throw();
        $workflow = $response->json('data');
        if (! is_array($workflow) || ! is_array(data_get($workflow, 'definition.nodes'))) {
            throw new RuntimeException('LOGISTI returned an invalid workflow definition.');
        }

        return $workflow;
    }
}
