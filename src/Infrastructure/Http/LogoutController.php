<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http;

use LogicException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * LogoutController
 *
 * Only gives the logout route its name: the firewall intercepts the request and signs the
 * user out before this controller would run.
 *
 * @package App\Infrastructure\Http
 */
final class LogoutController
{
    /**
     * @return never
     *
     * @throws LogicException Always, when the logout is not configured in the firewall.
     */
    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function __invoke(): never
    {
        throw new LogicException('The logout is handled by the "logout" key of the firewall in security.yaml.');
    }
}
