<?php

namespace Tests\Feature;

use Tests\TestCase;

class CanonicalHostTest extends TestCase
{
    public function test_www_requests_redirect_to_canonical_host_preserving_path_query_and_method(): void
    {
        foreach (['/', '/skills/example', '/prompts/example', '/prompts?category=writing&page=2', '/sitemap.xml', '/llms.txt', '/api/public/v1/skills?q=code%20review'] as $path) {
            $this->get('https://www.skillshunter.net'.$path)
                ->assertStatus(308)
                ->assertHeader('Location', 'https://skillshunter.net'.$path);
        }

        $this->post('https://www.skillshunter.net/reviews?source=test', [])
            ->assertStatus(308)
            ->assertHeader('Location', 'https://skillshunter.net/reviews?source=test');
    }

    public function test_unrelated_hosts_are_not_redirected(): void
    {
        $this->get('http://localhost/up')->assertOk();
        $this->get('https://www.skillshunter.net.example.com/up')->assertOk();
    }

    public function test_canonical_host_generates_https_urls_even_behind_an_http_proxy(): void
    {
        $this->get('http://skillshunter.net/how-we-list-skills')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://skillshunter.net/how-we-list-skills">', false);
    }
}
