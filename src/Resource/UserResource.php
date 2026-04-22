<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use miralsoft\dealsandprojects\api\DTO\UserDTO;

/**
 * Read-only access to the Deals & Projects user directory.
 *
 * The official documentation exposes only GET /api/user without query
 * parameters or a single-record variant, so this resource intentionally
 * offers only {@see list()}.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433193
 *
 * @extends AbstractResource<UserDTO>
 */
final class UserResource extends AbstractResource
{
    /**
     * Returns every user in the Deals & Projects installation.
     *
     * @return list<UserDTO>
     */
    public function list(): array
    {
        return $this->fetchList('/api/user', UserDTO::class);
    }
}
