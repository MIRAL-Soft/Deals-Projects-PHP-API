<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use DateTimeImmutable;

/**
 * A document record attached to a contact, person and/or project.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433186
 */
final class DocumentDTO extends AbstractDTO
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly ?int            $id          = null,
        public readonly ?string         $title       = null,
        public readonly ?string         $fileName    = null,
        public readonly ?DateTimeImmutable $dateTime = null,
        public readonly ?string         $user        = null,
        public readonly ?int            $userId      = null,
        public readonly ?string         $contact     = null,
        public readonly int|string|null $contactId   = null,
        public readonly ?string         $person      = null,
        public readonly int|string|null $personId    = null,
        public readonly ?string         $project     = null,
        public readonly ?int            $projectId   = null,
        public readonly ?bool           $isOutbound  = null,
        public readonly ?string         $downloadUrl = null,
        public readonly array           $raw         = [],
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id:          self::intOrNull($data, 'Id'),
            title:       self::stringOrNull($data, 'Title'),
            fileName:    self::stringOrNull($data, 'FileName'),
            dateTime:    self::dateOrNull($data, 'DateTime'),
            user:        self::stringOrNull($data, 'User'),
            userId:      self::intOrNull($data, 'UserId'),
            contact:     self::stringOrNull($data, 'Contact'),
            contactId:   self::idOrNull($data, 'ContactId'),
            person:      self::stringOrNull($data, 'Person'),
            personId:    self::idOrNull($data, 'PersonId'),
            project:     self::stringOrNull($data, 'Project'),
            projectId:   self::intOrNull($data, 'ProjectId'),
            isOutbound:  self::boolOrNull($data, 'IsOutbound'),
            downloadUrl: self::stringOrNull($data, 'DownloadUrl'),
            raw:         $data,
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'          => $this->id,
            'Title'       => $this->title,
            'FileName'    => $this->fileName,
            'DateTime'    => $this->dateTime,
            'User'        => $this->user,
            'UserId'      => $this->userId,
            'Contact'     => $this->contact,
            'ContactId'   => $this->contactId,
            'Person'      => $this->person,
            'PersonId'    => $this->personId,
            'Project'     => $this->project,
            'ProjectId'   => $this->projectId,
            'IsOutbound'  => $this->isOutbound,
            'DownloadUrl' => $this->downloadUrl,
        ]);
    }
}
