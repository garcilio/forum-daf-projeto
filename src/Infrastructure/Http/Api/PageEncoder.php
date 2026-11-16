<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api;

use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use Slick\JSONAPI\Document\DocumentEncoder;
use Slick\JSONAPI\Object\Links;
use Slick\JSONAPI\Object\Meta;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * PageEncoder
 *
 * Encodes a page of a list as a JSON:API document: the resources, the `page` member of the
 * top level `meta` (number, size, total and pages), and the `self`, `first`, `last`, `prev`
 * and `next` links, which keep the filter the list was asked for.
 *
 * @package App\Infrastructure\Http\Api
 */
final readonly class PageEncoder
{
    /**
     * @param DocumentEncoder $encoder Encodes the resources.
     * @param string $serverUrl The URL the links of the API start with.
     */
    public function __construct(
        private DocumentEncoder $encoder,
        #[Autowire('%json_api.server_url%')]
        private string $serverUrl,
    ) {
    }

    /**
     * Encodes a page.
     *
     * @param object $collection The `#[AsResourceCollection]` object that iterates the resources of the page.
     * @param Page<object> $page The page the collection shows.
     * @param string $path The path of the list.
     * @param array<string, mixed> $query The query parameters, besides the page ones, that the
     *                                    links keep (the filter).
     *
     * @return string The JSON:API document.
     */
    public function encode(object $collection, Page $page, string $path, array $query = []): string
    {
        $pagination = $page->pagination();

        $links = new Links($this->serverUrl);
        $links->add('self', self::href($path, $query, $pagination, $pagination->number));
        $links->add('first', self::href($path, $query, $pagination, $pagination->first()));
        $links->add('last', self::href($path, $query, $pagination, $pagination->last()));
        if (($previous = $pagination->previous()) !== null) {
            $links->add('prev', self::href($path, $query, $pagination, $previous));
        }
        if (($next = $pagination->next()) !== null) {
            $links->add('next', self::href($path, $query, $pagination, $next));
        }

        // The document is built for this page alone: the encoder is shared, and what is set in
        // it with withMeta() or withLinks() would stay for the pages that come after.
        $document = $this->encoder->documentFor($collection)
            ->withMeta(new Meta(['page' => [
                'number' => $pagination->number,
                'size' => $pagination->size,
                'total' => $pagination->total,
                'pages' => $pagination->pages(),
            ]]))
            ->withLinks($links);

        return $this->encoder->encode($document);
    }

    /**
     * @param array<string, mixed> $query
     */
    private static function href(string $path, array $query, Pagination $pagination, int $number): string
    {
        $query['page'] = ['number' => $number, 'size' => $pagination->size];

        return $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
