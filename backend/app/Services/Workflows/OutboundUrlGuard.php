<?php

namespace App\Services\Workflows;

/**
 * Keeps workflow HTTP calls away from internal services. The resolved address is
 * returned so the caller can pin it, which stops a second DNS answer from
 * pointing the request somewhere else.
 */
class OutboundUrlGuard
{
    /**
     * @return array{host: string, ip: string}
     *
     * @throws WorkflowStepException
     */
    public function inspect(string $url): array
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';

        if (($parts['scheme'] ?? '') !== 'https' || $host === '' || isset($parts['user']) || ($parts['port'] ?? 443) !== 443) {
            throw new WorkflowStepException('Only https:// addresses on the standard port are allowed.');
        }

        $addresses = $this->resolve($host);

        if ($addresses === []) {
            throw new WorkflowStepException("The host {$host} could not be found.");
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
                throw new WorkflowStepException('Requests to private or internal addresses are not allowed.');
            }
        }

        return ['host' => $host, 'ip' => $addresses[0]];
    }

    /**
     * @return list<string>
     */
    protected function resolve(string $host): array
    {
        return gethostbynamel($host) ?: [];
    }
}
