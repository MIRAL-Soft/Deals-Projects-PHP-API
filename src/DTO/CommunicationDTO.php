<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use miralsoft\dealsandprojects\api\Enum\CommunicationType;

/**
 * Thin wrapper around the `Communication` object used by contact / person
 * endpoints. The wire format is a flat object keyed by the communication type:
 *
 * ```json
 * {"PhoneMobile": "+49...", "EMailAddress": "a@b.com"}
 * ```
 *
 * Using this DTO is optional — resources also accept a plain `array<string, string>`
 * for `Communication` fields. The DTO simply adds enum-backed setters so
 * typos like `Email` vs `EMailAddress` are caught at compile time.
 */
final class CommunicationDTO extends AbstractDTO
{
    /** @param array<string, string> $channels */
    public function __construct(private array $channels = []) {}

    /**
     * Type-safe setter: pass a {@see CommunicationType} enum and the value.
     */
    public function set(CommunicationType $type, string $value): self
    {
        $this->channels[$type->value] = $value;
        return $this;
    }

    public function get(CommunicationType $type): ?string
    {
        return $this->channels[$type->value] ?? null;
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return $this->channels;
    }

    public static function fromArray(array $data): static
    {
        $channels = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && is_scalar($value)) {
                $channels[$key] = (string) $value;
            }
        }
        return new self($channels);
    }

    public function toArray(): array
    {
        return $this->channels;
    }
}
