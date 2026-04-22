<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use DateTimeImmutable;

/**
 * A history entry payload (outbound).
 *
 * The /api/history endpoint is write-only; the response contains only an ID
 * so the read fields are all optional. Present for symmetry with other DTOs.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433191
 */
final class HistoryEntryDTO extends AbstractDTO
{
    public function __construct(
        public readonly ?int            $id          = null,
        public readonly ?string         $content     = null,
        public readonly ?DateTimeImmutable $dateTime = null,
        public readonly ?bool           $isOutgoing  = null,
        public readonly ?bool           $isHtml      = null,
        public readonly ?string         $project     = null,
        public readonly ?int            $projectId   = null,
        public readonly ?string         $contact     = null,
        public readonly int|string|null $contactId   = null,
        public readonly ?string         $user        = null,
        public readonly int|string|null $userId      = null,
        /** Comma-separated list, e.g. "Document_33834,Document_33770". */
        public readonly ?string         $documentIds = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id:          self::intOrNull($data, 'Id'),
            content:     self::stringOrNull($data, 'Content'),
            dateTime:    self::dateOrNull($data, 'DateTime'),
            isOutgoing:  self::boolOrNull($data, 'IsOutgoing'),
            isHtml:      self::boolOrNull($data, 'IsHTML'),
            project:     self::stringOrNull($data, 'Project'),
            projectId:   self::intOrNull($data, 'ProjectId'),
            contact:     self::stringOrNull($data, 'Contact'),
            contactId:   self::idOrNull($data, 'ContactId'),
            user:        self::stringOrNull($data, 'User'),
            userId:      self::idOrNull($data, 'UserId'),
            documentIds: self::stringOrNull($data, 'DocumentIds'),
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'          => $this->id,
            'Content'     => $this->content,
            'DateTime'    => $this->dateTime,
            'IsOutgoing'  => $this->isOutgoing,
            'IsHTML'      => $this->isHtml,
            'Project'     => $this->project,
            'ProjectId'   => $this->projectId,
            'Contact'     => $this->contact,
            'ContactId'   => $this->contactId,
            'User'        => $this->user,
            'UserId'      => $this->userId,
            'DocumentIds' => $this->documentIds,
        ]);
    }
}
