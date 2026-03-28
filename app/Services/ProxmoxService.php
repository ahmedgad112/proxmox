<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Central client for Proxmox VE REST API (api2/json).
 * Uses API token auth and disables SSL verification for self-signed certs.
 */
class ProxmoxService
{
    protected string $baseUrl;

    protected string $node;

    protected string $authHeader;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.proxmox.url'), '/');
        $tokenId = (string) config('services.proxmox.token_id');
        $secret = (string) config('services.proxmox.secret');
        $this->node = (string) config('services.proxmox.node', 'pve');
        // PVEAPIToken=TOKEN_ID=SECRET
        $this->authHeader = 'PVEAPIToken='.$tokenId.'='.$secret;
    }

    /**
     * Shared HTTP client: no SSL verify, JSON, API token header.
     */
    protected function client()
    {
        return Http::withoutVerifying()
            ->withHeaders([
                'Authorization' => $this->authHeader,
            ])
            ->acceptJson();
    }

    /**
     * HTTP client with configurable timeout (used for bulk sync calls).
     */
    protected function syncHttpClient()
    {
        $timeout = (int) config('services.proxmox.timeout', 60);

        return $this->client()->timeout($timeout);
    }

    /**
     * GET /cluster/resources?type=vm — all QEMU VMs and LXC containers in the cluster.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws \RuntimeException on HTTP errors or connection/timeout failures
     */
    public function syncAllResources(): array
    {
        try {
            $response = $this->syncHttpClient()->get($this->baseUrl.'/cluster/resources', [
                'type' => 'vm',
            ]);
        } catch (ConnectionException $e) {
            throw new \RuntimeException(
                'Proxmox API unreachable (timeout or connection error): '.$e->getMessage(),
                0,
                $e
            );
        }

        $this->throwUnlessSuccessful($response, 'syncAllResources()');

        return $response->json('data') ?? [];
    }

    /**
     * Raise a readable exception when the API returns an error.
     */
    protected function throwUnlessSuccessful(Response $response, string $context): void
    {
        if ($response->successful()) {
            return;
        }

        $body = $response->body();
        $message = sprintf(
            '%s failed: HTTP %s — %s',
            $context,
            $response->status(),
            $body !== '' ? $body : 'empty response'
        );

        throw new \RuntimeException($message);
    }

    /**
     * GET /cluster/resources — optional type: vm | node | storage | ...
     */
    public function getClusterResources(string $type): array
    {
        $response = $this->client()->get($this->baseUrl.'/cluster/resources', [
            'type' => $type,
        ]);
        $this->throwUnlessSuccessful($response, 'getClusterResources('.$type.')');

        return $response->json('data') ?? [];
    }

    /**
     * GET /nodes/{node}/status — CPU load, memory, uptime, etc.
     *
     * @param  string|null  $node  Defaults to configured PROXMOX_NODE
     */
    public function getNodeStatus(?string $node = null): array
    {
        $n = $node ?? $this->node;
        $response = $this->client()->get($this->baseUrl.'/nodes/'.rawurlencode($n).'/status');
        $this->throwUnlessSuccessful($response, 'getNodeStatus('.$n.')');

        return $response->json('data') ?? [];
    }

    /**
     * GET /nodes/{node}/ceph/status — cluster health summary.
     */
    public function getCephStatus(?string $node = null): array
    {
        $n = $node ?? $this->node;
        $response = $this->client()->get($this->baseUrl.'/nodes/'.rawurlencode($n).'/ceph/status');
        $this->throwUnlessSuccessful($response, 'getCephStatus('.$n.')');

        return $response->json('data') ?? [];
    }

    /**
     * GET /nodes/{node}/ceph/osd — OSD list and states.
     */
    public function getCephOsds(?string $node = null): array
    {
        $n = $node ?? $this->node;
        $response = $this->client()->get($this->baseUrl.'/nodes/'.rawurlencode($n).'/ceph/osd');
        $this->throwUnlessSuccessful($response, 'getCephOsds('.$n.')');

        return $response->json('data') ?? [];
    }

    /**
     * GET /nodes/{node}/ceph/pools — pool replication, PG counts, usage.
     */
    public function getCephPools(?string $node = null): array
    {
        $n = $node ?? $this->node;
        $response = $this->client()->get($this->baseUrl.'/nodes/'.rawurlencode($n).'/ceph/pools');
        $this->throwUnlessSuccessful($response, 'getCephPools('.$n.')');

        return $response->json('data') ?? [];
    }

    /**
     * GET /nodes/{node}/qemu/{vmid}/config — hardware / QEMU configuration.
     *
     * @param  int|string  $vmid
     */
    public function getVMConfig($vmid, ?string $node = null): array
    {
        $n = $node ?? $this->node;
        $url = sprintf(
            '%s/nodes/%s/qemu/%s/config',
            $this->baseUrl,
            rawurlencode($n),
            rawurlencode((string) $vmid)
        );
        $response = $this->client()->get($url);
        $this->throwUnlessSuccessful($response, 'getVMConfig('.$vmid.')');

        return $response->json('data') ?? [];
    }

    /**
     * GET /nodes/{node}/qemu/{vmid}/status/current — real-time CPU/RAM/disk usage.
     *
     * @param  int|string  $vmid
     */
    public function getVMStatusDetails($vmid, ?string $node = null): array
    {
        $n = $node ?? $this->node;
        $url = sprintf(
            '%s/nodes/%s/qemu/%s/status/current',
            $this->baseUrl,
            rawurlencode($n),
            rawurlencode((string) $vmid)
        );
        $response = $this->client()->get($url);
        $this->throwUnlessSuccessful($response, 'getVMStatusDetails('.$vmid.')');

        return $response->json('data') ?? [];
    }

    /**
     * @param  int|string  $vmid
     */
    public function getVMStatus($vmid, ?string $node = null): array
    {
        return $this->getVMStatusDetails($vmid, $node);
    }

    /**
     * Guest agent: network interfaces (IPs) when qemu-guest-agent is active.
     * Returns empty array if agent unavailable or request fails.
     *
     * @param  int|string  $vmid
     */
    public function getVMAgentNetworkInterfaces($vmid, ?string $node = null): array
    {
        $n = $node ?? $this->node;
        $url = sprintf(
            '%s/nodes/%s/qemu/%s/agent/network-get-interfaces',
            $this->baseUrl,
            rawurlencode($n),
            rawurlencode((string) $vmid)
        );
        try {
            $response = $this->client()->get($url);
            if (! $response->successful()) {
                return [];
            }

            return $response->json('data') ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * POST /nodes/{node}/qemu/{vmid}/status/{action}
     * Actions: start, stop, reboot, shutdown, suspend, resume, reset, ...
     *
     * @param  int|string  $vmid
     */
    public function controlVM($vmid, string $action, ?string $node = null): array
    {
        $n = $node ?? $this->node;
        $url = sprintf(
            '%s/nodes/%s/qemu/%s/status/%s',
            $this->baseUrl,
            rawurlencode($n),
            rawurlencode((string) $vmid),
            rawurlencode($action)
        );
        // Proxmox accepts empty POST body for these tasks
        $response = $this->client()->asForm()->post($url, []);
        $this->throwUnlessSuccessful($response, 'controlVM('.$vmid.', '.$action.')');

        return $response->json('data') ?? [];
    }

    public function getConfiguredNode(): string
    {
        return $this->node;
    }

    /**
     * GET /cluster/nextid — next free guest ID in the cluster.
     */
    public function getClusterNextId(): int
    {
        $response = $this->client()->get($this->baseUrl.'/cluster/nextid');
        $this->throwUnlessSuccessful($response, 'getClusterNextId()');
        $raw = $response->json('data');

        return (int) $raw;
    }

    /**
     * POST /nodes/{node}/qemu|lxc/{sourceId}/clone
     *
     * @param  'qemu'|'lxc'  $type
     * @return array<string, mixed> API JSON (includes task UPID in `data` when async)
     */
    public function cloneInstance(
        string $node,
        int $sourceId,
        int $newId,
        string $name,
        int $fullClone = 1,
        string $type = 'qemu',
        ?string $storage = null
    ): array {
        $segment = $type === 'lxc' ? 'lxc' : 'qemu';
        $url = sprintf(
            '%s/nodes/%s/%s/%s/clone',
            $this->baseUrl,
            rawurlencode($node),
            $segment,
            rawurlencode((string) $sourceId)
        );

        $payload = [
            'newid' => $newId,
            'name' => $name,
            'full' => $fullClone,
        ];

        if ($storage !== null && $storage !== '') {
            $payload['storage'] = $storage;
        }

        $response = $this->client()->asForm()->post($url, $payload);
        $this->throwUnlessSuccessful($response, 'cloneInstance('.$sourceId.' → '.$newId.')');

        return $response->json() ?? [];
    }

    /**
     * POST /nodes/{node}/qemu|lxc/{vmid}/config
     *
     * @param  'qemu'|'lxc'  $type
     * @param  array<string, scalar|null>  $params  e.g. memory (MiB), cores, sockets (QEMU)
     */
    public function updateInstanceConfig(string $node, int $vmid, string $type, array $params): array
    {
        $segment = $type === 'lxc' ? 'lxc' : 'qemu';
        $url = sprintf(
            '%s/nodes/%s/%s/%s/config',
            $this->baseUrl,
            rawurlencode($node),
            $segment,
            rawurlencode((string) $vmid)
        );

        $response = $this->client()->asForm()->post($url, $params);
        $this->throwUnlessSuccessful($response, 'updateInstanceConfig('.$vmid.')');

        return $response->json() ?? [];
    }

    /**
     * PUT /nodes/{node}/qemu|lxc/{vmid}/resize
     *
     * @param  'qemu'|'lxc'  $type
     * @param  string  $disk  e.g. scsi0, virtio0, rootfs (LXC)
     * @param  string  $size  e.g. 32G (absolute size)
     */
    public function resizeInstanceDisk(string $node, int $vmid, string $type, string $disk, string $size): array
    {
        $segment = $type === 'lxc' ? 'lxc' : 'qemu';
        $url = sprintf(
            '%s/nodes/%s/%s/%s/resize',
            $this->baseUrl,
            rawurlencode($node),
            $segment,
            rawurlencode((string) $vmid)
        );

        $response = $this->client()->asForm()->put($url, [
            'disk' => $disk,
            'size' => $size,
        ]);
        $this->throwUnlessSuccessful($response, 'resizeInstanceDisk('.$vmid.', '.$disk.')');

        return $response->json() ?? [];
    }

    /**
     * POST /nodes/{node}/qemu|lxc/{vmid}/status/start
     *
     * @param  'qemu'|'lxc'  $type
     */
    public function startInstance(string $node, int $vmid, string $type = 'qemu'): array
    {
        $segment = $type === 'lxc' ? 'lxc' : 'qemu';
        $url = sprintf(
            '%s/nodes/%s/%s/%s/status/start',
            $this->baseUrl,
            rawurlencode($node),
            $segment,
            rawurlencode((string) $vmid)
        );
        $response = $this->client()->asForm()->post($url, []);
        $this->throwUnlessSuccessful($response, 'startInstance('.$vmid.')');

        return $response->json() ?? [];
    }

    /**
     * Poll GET /nodes/{node}/tasks/{upid}/status until the task stops or timeout.
     *
     * @throws \RuntimeException on failed exit status or timeout
     */
    public function waitForTask(string $node, string $upid, int $timeoutSeconds = 600): void
    {
        $url = sprintf(
            '%s/nodes/%s/tasks/%s/status',
            $this->baseUrl,
            rawurlencode($node),
            rawurlencode($upid)
        );

        $deadline = time() + $timeoutSeconds;

        while (time() < $deadline) {
            $response = $this->client()->get($url);

            if (! $response->successful()) {
                sleep(2);

                continue;
            }

            $data = $response->json('data');
            if (! is_array($data)) {
                sleep(2);

                continue;
            }

            $status = isset($data['status']) ? (string) $data['status'] : '';

            if ($status === 'stopped') {
                $exit = isset($data['exitstatus']) ? (string) $data['exitstatus'] : '';
                if ($exit !== '' && strtoupper($exit) !== 'OK') {
                    throw new \RuntimeException('Proxmox task failed ('.$upid.'): exitstatus='.$exit);
                }

                return;
            }

            sleep(2);
        }

        throw new \RuntimeException('Proxmox task timed out: '.$upid);
    }

    /**
     * Extract async task UPID from API response body (clone, start, etc.).
     */
    public function extractTaskUpid(array $apiResponse): ?string
    {
        $data = $apiResponse['data'] ?? null;
        if (is_string($data) && str_starts_with($data, 'UPID:')) {
            return $data;
        }

        return null;
    }
}
