<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api;

use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Infrastructure\Http\Api\PageEncoder;
use Mockery;
use Slick\JSONAPI\Document;
use Slick\JSONAPI\Document\DocumentEncoder;
use Slick\JSONAPI\Object\Links;
use Slick\JSONAPI\Object\Meta;
use stdClass;

const PAGES_URL = 'http://localhost:8086/api/users';

arch('it is immutable')
    ->expect(PageEncoder::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->encoder = Mockery::mock(DocumentEncoder::class);
    $this->document = Mockery::mock(Document::class);
    $this->collection = new stdClass();
    $this->meta = null;
    $this->links = null;

    /**
     * Encodes a page and keeps the meta and the links that were put in the document.
     *
     * @param array<string, mixed> $query
     */
    $this->encode = function (Page $page, string $path = '/api/users', array $query = [], string $server = 'http://localhost:8086') {
        $this->encoder->shouldReceive('documentFor')->once()->with($this->collection)->andReturn($this->document);
        $this->document->shouldReceive('withMeta')->once()
            ->with(Mockery::on(function (Meta $meta): bool {
                $this->meta = $meta;

                return true;
            }))
            ->andReturnSelf();
        $this->document->shouldReceive('withLinks')->once()
            ->with(Mockery::on(function (Links $links): bool {
                $this->links = $links;

                return true;
            }))
            ->andReturnSelf();
        $this->encoder->shouldReceive('encode')->once()->with($this->document)->andReturn('{"the":"document"}');

        return (new PageEncoder($this->encoder, $server))->encode($this->collection, $page, $path, $query);
    };
    $this->href = fn (string $rel): ?string => $this->links->get($rel)?->href();
});

afterEach(fn () => Mockery::close());

it('encodes the document of the collection and answers it', function () {
    $json = ($this->encode)(new Page([], new Pagination(1, 20, 0)));

    expect($json)->toBe('{"the":"document"}');
});

it('tells where the page is in the meta', function () {
    ($this->encode)(new Page(['a', 'b'], new Pagination(2, 2, 7)));

    expect($this->meta->get('page'))->toBe(['number' => 2, 'size' => 2, 'total' => 7, 'pages' => 4]);
});

it('links to the page, the first, the last, the one before and the one after', function () {
    ($this->encode)(new Page(['a'], new Pagination(3, 1, 5)));

    expect(($this->href)('self'))->toBe(PAGES_URL . '?page%5Bnumber%5D=3&page%5Bsize%5D=1')
        ->and(($this->href)('first'))->toBe(PAGES_URL . '?page%5Bnumber%5D=1&page%5Bsize%5D=1')
        ->and(($this->href)('last'))->toBe(PAGES_URL . '?page%5Bnumber%5D=5&page%5Bsize%5D=1')
        ->and(($this->href)('prev'))->toBe(PAGES_URL . '?page%5Bnumber%5D=2&page%5Bsize%5D=1')
        ->and(($this->href)('next'))->toBe(PAGES_URL . '?page%5Bnumber%5D=4&page%5Bsize%5D=1');
});

it('has no link to a page before the first one', function () {
    ($this->encode)(new Page(['a'], new Pagination(1, 1, 3)));

    expect($this->links->get('prev'))->toBeNull()
        ->and(($this->href)('next'))->toBe(PAGES_URL . '?page%5Bnumber%5D=2&page%5Bsize%5D=1');
});

it('has no link to a page after the last one', function () {
    ($this->encode)(new Page(['a'], new Pagination(3, 1, 3)));

    expect($this->links->get('next'))->toBeNull()
        ->and(($this->href)('prev'))->toBe(PAGES_URL . '?page%5Bnumber%5D=2&page%5Bsize%5D=1');
});

it('links only to itself, as the first and the last page, when the list is empty', function () {
    ($this->encode)(new Page([], new Pagination(1, 20, 0)));

    expect(($this->href)('self'))->toBe(PAGES_URL . '?page%5Bnumber%5D=1&page%5Bsize%5D=20')
        ->and(($this->href)('first'))->toBe(($this->href)('self'))
        ->and(($this->href)('last'))->toBe(($this->href)('self'))
        ->and($this->links->get('prev'))->toBeNull()
        ->and($this->links->get('next'))->toBeNull();
});

it('points back to the last page from a page that is after it', function () {
    ($this->encode)(new Page([], new Pagination(9, 10, 25)));

    expect(($this->href)('prev'))->toBe(PAGES_URL . '?page%5Bnumber%5D=3&page%5Bsize%5D=10')
        ->and($this->links->get('next'))->toBeNull();
});

it('keeps the query parameters of the filter in every link, before the page ones', function () {
    ($this->encode)(
        new Page(['a'], new Pagination(1, 5, 12)),
        '/api/users',
        ['filter' => ['text' => 'jo hn&co', 'admin' => 'true']],
    );

    $filter = 'filter%5Btext%5D=jo%20hn%26co&filter%5Badmin%5D=true';
    expect(($this->href)('self'))->toBe(PAGES_URL . '?' . $filter . '&page%5Bnumber%5D=1&page%5Bsize%5D=5')
        ->and(($this->href)('next'))->toBe(PAGES_URL . '?' . $filter . '&page%5Bnumber%5D=2&page%5Bsize%5D=5')
        ->and(($this->href)('last'))->toBe(PAGES_URL . '?' . $filter . '&page%5Bnumber%5D=3&page%5Bsize%5D=5');
});

it('starts the links with the URL of the server, once', function () {
    ($this->encode)(new Page([], new Pagination(1, 20, 0)), '/index.php/api/users', [], 'https://forum.example/');

    expect(($this->href)('self'))->toBe('https://forum.example/index.php/api/users?page%5Bnumber%5D=1&page%5Bsize%5D=20');
});