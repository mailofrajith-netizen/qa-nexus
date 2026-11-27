<?php

namespace Tests\Feature;

use Tests\TestCase;

class DocsTest extends TestCase
{
    public function test_docs_index_lists_every_doc_without_login(): void
    {
        $this->get('/docs')->assertOk()
            ->assertSee('data-testid="doc-link-test-cases"', false)
            ->assertSee('data-testid="doc-link-phase1-shortlist"', false);
    }

    public function test_known_docs_are_served_as_html(): void
    {
        $this->get('/docs/test-cases')->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertSee('<title>QA Nexus Test Cases</title>', false);
        $this->get('/docs/phase1-shortlist')->assertOk()->assertSee('<title>Phase 1 Shortlist</title>', false);
    }

    public function test_unknown_or_traversal_slugs_return_404(): void
    {
        $this->get('/docs/unknown')->assertNotFound();
        $this->get('/docs/..%2F.env')->assertNotFound();
    }
}
