<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

/**
 * /v1/CTI/... — telephony integration endpoints.
 *
 * These are versioned separately from the rest of the API and live under
 * /v1/CTI/ rather than /api/. They accept a shared payload (`NewCallDTO`)
 * with `CallId`, `Number`, and optional `UserId` / `UserName`.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433192
 *
 * @extends AbstractResource<\miralsoft\dealsandprojects\api\DTO\AbstractDTO>
 */
final class CtiResource extends AbstractResource
{
    private const string PATH_NEW_CALL      = '/v1/CTI/NewCall';
    private const string PATH_CALL_ANSWERED = '/v1/CTI/CallAnswered';
    private const string PATH_CALL_HANGUP   = '/v1/CTI/CallHangup';

    /**
     * Signals that a new call has arrived.
     *
     * @param string      $callId    Unique identifier (GUID recommended).
     * @param string      $number    Phone number in a format the server understands (E.164 is safe).
     * @param int|null    $userId    Optional — the user identified by the backend.
     * @param string|null $userName  Optional — human-readable user label.
     */
    public function newCall(
        string $callId,
        string $number,
        ?int $userId = null,
        ?string $userName = null,
    ): void {
        $this->http->post(self::PATH_NEW_CALL, $this->payload($callId, $number, $userId, $userName));
    }

    /** Signals that the previously-announced call has been answered. */
    public function callAnswered(
        string $callId,
        string $number,
        ?int $userId = null,
        ?string $userName = null,
    ): void {
        $this->http->post(self::PATH_CALL_ANSWERED, $this->payload($callId, $number, $userId, $userName));
    }

    /** Signals that the call has ended (hangup). */
    public function callHangup(
        string $callId,
        string $number,
        ?int $userId = null,
        ?string $userName = null,
    ): void {
        $this->http->post(self::PATH_CALL_HANGUP, $this->payload($callId, $number, $userId, $userName));
    }

    /** @return array<string, int|string> */
    private function payload(string $callId, string $number, ?int $userId, ?string $userName): array
    {
        $out = [
            'CallId' => $callId,
            'Number' => $number,
        ];
        if ($userId !== null) {
            $out['UserId'] = $userId;
        }
        if ($userName !== null && $userName !== '') {
            $out['UserName'] = $userName;
        }
        return $out;
    }
}
