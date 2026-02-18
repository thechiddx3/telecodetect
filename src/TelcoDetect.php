<?php

declare(strict_types=1);

namespace TelcoDetect;

/**
 * TelcoDetect — Nigerian Mobile Network Detector
 *
 * Detects which Nigerian mobile network a phone number belongs to
 * by matching its prefix against a known prefix map.
 *
 * Usage:
 *   $detector = new Detector();
 *   $result   = $detector->detect('08031234567');
 *   echo $result->network; // "MTN Nigeria"
 *
 * @package  TelcoDetect
 * @version  1.0.0
 * @license  MIT
 */

// ─── Value Object: Network ────────────────────────────────────────────────────

final class Network
{
    public function __construct(
        public readonly string $name,
        public readonly string $slug,
        public readonly string $logoFile,
    ) {}
}

// ─── Value Object: DetectionResult ───────────────────────────────────────────

final class DetectionResult
{
    public function __construct(
        public readonly Network $network,
        public readonly string  $prefix,
        public readonly string  $normalised,
        public readonly string  $original,
    ) {}

    /** Returns true — result is always a successful detection. */
    public function found(): bool { return true; }
}

// ─── Exception ───────────────────────────────────────────────────────────────

final class UnknownNetworkException extends \RuntimeException {}

// ─── Prefix Registry ─────────────────────────────────────────────────────────

final class PrefixRegistry
{
    /** @var array<string, Network> prefix → Network */
    private array $map = [];

    /** @internal Used by Detector only */
    public function register(Network $network, string ...$prefixes): void
    {
        foreach ($prefixes as $prefix) {
            $this->map[$prefix] = $network;
        }
    }

    public function find(string $prefix): ?Network
    {
        return $this->map[$prefix] ?? null;
    }
}

// ─── Normaliser ──────────────────────────────────────────────────────────────

final class Normaliser
{
    /**
     * Normalise a Nigerian phone number to local format (0XXXXXXXXXX).
     * Strips spaces, dashes, dots, parentheses.
     * Converts +234 / 234 prefix to 0.
     */
    public function normalise(string $number): string
    {
        // Strip non-numeric characters except leading +
        $number = preg_replace('/[^\d+]/', '', $number);

        if (str_starts_with($number, '+234')) {
            $number = '0' . substr($number, 4);
        } elseif (str_starts_with($number, '234') && strlen($number) === 13) {
            $number = '0' . substr($number, 3);
        }

        return $number;
    }
}

// ─── Detector ────────────────────────────────────────────────────────────────

final class Detector
{
    private PrefixRegistry $registry;
    private Normaliser     $normaliser;

    public function __construct()
    {
        $this->normaliser = new Normaliser();
        $this->registry   = self::defaultRegistry();
    }

    /**
     * Detect the network for a given Nigerian phone number.
     *
     * @throws UnknownNetworkException if no network matches the prefix.
     */
    public function detect(string $number): DetectionResult
    {
        $normalised = $this->normaliser->normalise($number);

        // Try longest prefix first (5 chars), then 4 chars
        foreach ([5, 4] as $len) {
            $prefix  = substr($normalised, 0, $len);
            $network = $this->registry->find($prefix);
            if ($network !== null) {
                return new DetectionResult(
                    network:    $network,
                    prefix:     $prefix,
                    normalised: $normalised,
                    original:   $number,
                );
            }
        }

        throw new UnknownNetworkException(
            "No Nigerian network found for number: {$number}"
        );
    }

    /**
     * Like detect(), but returns null instead of throwing on unknown numbers.
     */
    public function tryDetect(string $number): ?DetectionResult
    {
        try {
            return $this->detect($number);
        } catch (UnknownNetworkException) {
            return null;
        }
    }

    /**
     * Returns the shared registry so callers can inspect or extend it.
     * @internal
     */
    private function getRegistry(): PrefixRegistry
    {
        return $this->registry;
    }

    // ─── Default prefix map (NCC-sourced) ────────────────────────────────────

    private static function defaultRegistry(): PrefixRegistry
    {
        $registry = new PrefixRegistry();

        $mtn = new Network(
            name:     'MTN Nigeria',
            slug:     'mtn',
            logoFile: 'mtn.png',
        );
        $registry->register($mtn,
            '0803','0703','0903','0806','0706',
            '0813','0810','0814','0816','0906','0913',
        );

        $glo = new Network(
            name:     'Glo (Globacom)',
            slug:     'glo',
            logoFile: 'glo.png',
        );
        $registry->register($glo,
            '0805','0807','0705','0811','0815','0905','0915',
        );

        $airtel = new Network(
            name:     'Airtel Nigeria',
            slug:     'airtel',
            logoFile: 'airtel.png',
        );
        $registry->register($airtel,
            '0802','0808','0708','0701','0812',
            '0901','0902','0904','0907','0912',
        );

        $mobile9 = new Network(
            name:     '9mobile',
            slug:     '9mobile',
            logoFile: '9mobile.png',
        );
        $registry->register($mobile9,
            '0809','0817','0818','0908','0909',
        );

        $ntel = new Network(
            name:     'Ntel',
            slug:     'ntel',
            logoFile: 'ntel.png',
        );
        $registry->register($ntel, '0804');

        return $registry;
    }
}
