<?php

namespace Tests\Unit;

use App\Shared\Pagination\CollectionPage;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;

final class CollectionPageTest extends TestCase
{
    public function test_each_list_has_its_own_page_and_links_preserve_filters(): void
    {
        $this->app->instance('request', Request::create('/calidad/brechas?periodo=4&requisitos=2&indicadores=3'));

        $requisitos = CollectionPage::make(collect(range(1, 25)), 10, 'requisitos');
        $indicadores = CollectionPage::make(collect(range(31, 55)), 10, 'indicadores');

        $this->assertSame(range(11, 20), array_values($requisitos->items()));
        $this->assertSame(range(51, 55), array_values($indicadores->items()));
        $this->assertSame(25, $requisitos->total());
        parse_str(parse_url($requisitos->nextPageUrl(), PHP_URL_QUERY), $query);
        $this->assertSame(['periodo' => '4', 'indicadores' => '3', 'requisitos' => '3'], $query);
    }

    public function test_an_outdated_page_still_shows_existing_results(): void
    {
        $this->app->instance('request', Request::create('/calidad/indicadores/unt?page=8'));

        $page = CollectionPage::make(collect(range(1, 11)), 10);

        $this->assertSame(2, $page->currentPage());
        $this->assertSame([11], array_values($page->items()));
    }
}
