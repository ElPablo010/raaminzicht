<?php

use App\Models\Page;
use Database\Seeders\SeoStap1Seeder;

/**
 * SEO stap 1: boventitel als hoofdkop, blok "Waar we werken", premiepagina en
 * het concept van de gemeentepagina. De seeder mag twee keer draaien.
 */
function seoPage(string $slug, array $sections): Page
{
    $page = Page::create(['title' => $slug, 'slug' => $slug, 'published' => true, 'meta_title' => 'Oud | Raaminzicht']);

    foreach ($sections as $i => [$type, $content]) {
        $page->sections()->create(['section_type' => $type, 'position' => $i, 'content' => $content]);
    }

    return $page;
}

it('shows the eyebrow as the h1 when the option is on, and the heading otherwise', function () {
    seoPage('zonwering', [['hero', ['eyebrow' => 'Zonwering op maat', 'heading' => 'Koel binnen', 'eyebrow_as_heading' => true]]]);
    seoPage('gewoon', [['hero', ['eyebrow' => 'Boven', 'heading' => 'Grote titel']]]);

    $html = $this->get('/zonwering')->assertOk()->getContent();
    expect(preg_match_all('/<h1\b/', $html))->toBe(1);
    expect($html)->toMatch('/<h1[^>]*>.*?Zonwering op maat\s*<\/h1>/s')
        ->and($html)->toMatch('/<p[^>]*>Koel binnen<\/p>/');

    expect($this->get('/gewoon')->assertOk()->getContent())->toMatch('/<h1[^>]*>Grote titel<\/h1>/');
});

it('updates the product pages, the premiums page and creates the local draft, idempotently', function () {
    seoPage('zonwering', [
        ['hero', ['eyebrow' => 'Zonwering', 'heading' => 'Koel binnen, ook bij volle zon', 'subtitle' => '<p>Op maat van je ramen, geplaatst door ons eigen team.</p>']],
        ['faq', ['heading' => 'Vragen', 'items' => []]],
        ['form', ['heading' => 'Offerte', 'form_type' => 'offerte', 'section_id' => 'offerte']],
        ['cta', ['heading' => 'Slot']],
    ]);
    seoPage('ramen-en-deuren', [
        ['hero', ['eyebrow' => 'Ramen & deuren', 'heading' => 'Ramen en deuren op maat']],
        ['form', ['heading' => 'Offerte', 'form_type' => 'offerte']],
    ]);
    seoPage('premies', [
        ['hero', ['eyebrow' => 'Premies & subsidies', 'heading' => 'Bespaar op je investering']],
        ['faq', ['heading' => 'Vragen', 'items' => [['question' => 'Oud?', 'answer' => '<p>Oud</p>']]]],
    ]);

    $this->seed(SeoStap1Seeder::class);
    $this->seed(SeoStap1Seeder::class);

    $zonwering = Page::where('slug', 'zonwering')->with('sections')->first();
    expect($zonwering->meta_title)->toBe('Zonwering op maat: screens en rolluiken | Raaminzicht')
        ->and($zonwering->sections->pluck('section_type')->all())->toBe(['hero', 'faq', 'text', 'form', 'cta'])
        ->and($zonwering->sections[0]->content['eyebrow'])->toBe('Zonwering op maat')
        ->and($zonwering->sections[0]->content['eyebrow_as_heading'])->toBeTrue()
        ->and($zonwering->sections[0]->content['subtitle'])->toContain('Zonwering op maat van je ramen')
        ->and($zonwering->sections[2]->content['section_id'])->toBe('werkgebied');

    // Ramen en deuren: de grote titel is al het zoekwoord en blijft de hoofdkop.
    $ramen = Page::where('slug', 'ramen-en-deuren')->with('sections')->first();
    expect($ramen->sections[0]->content['eyebrow'])->toBe('Ramen & deuren')
        ->and($ramen->sections[0]->content)->not->toHaveKey('eyebrow_as_heading');

    $premies = Page::where('slug', 'premies')->with('sections')->first();
    expect($premies->meta_title)->toContain('2027')
        ->and(collect($premies->sections[1]->content['items'])->pluck('question')->all())->toContain('Wat zijn de inkomensgrenzen in 2027?');

    $local = Page::where('slug', SeoStap1Seeder::LOCAL_SLUG)->get();
    expect($local)->toHaveCount(1)
        ->and($local[0]->published)->toBeFalse();

    $this->get('/zonwering')->assertOk()->assertSee('Waar we werken');
    $this->get('/premies')->assertOk()->assertSee('inkomenscategorie 3 of 4');
    // Concept: bezoekers zien de pagina nog niet.
    $this->get('/'.SeoStap1Seeder::LOCAL_SLUG)->assertNotFound();
});

it('renders the local draft for a logged-in editor', function () {
    seoPage('ramen-en-deuren', [['hero', ['eyebrow' => 'Ramen & deuren', 'heading' => 'Ramen en deuren op maat']]]);
    $this->seed(SeoStap1Seeder::class);

    $this->actingAs(\App\Models\User::factory()->create())
        ->get('/'.SeoStap1Seeder::LOCAL_SLUG)
        ->assertOk()
        ->assertSee('Ramen en deuren in Heist-op-den-Berg')
        ->assertSee('Komen jullie gratis opmeten in Heist-op-den-Berg?');
});

it('creates every local page once, as a draft, with its own text', function () {
    seoPage('ramen-en-deuren', [['hero', ['eyebrow' => 'Ramen & deuren', 'heading' => 'Ramen en deuren op maat']]]);

    $this->seed(\Database\Seeders\GemeentePaginasSeeder::class);
    $this->seed(\Database\Seeders\GemeentePaginasSeeder::class);

    $slugs = \Database\Seeders\GemeentePaginasSeeder::slugs();
    $pages = Page::whereIn('slug', $slugs)->with('sections')->get();

    // Zonder realisaties in de testdatabase heeft geen enkele pagina eigen
    // projecten: alles blijft concept.
    expect($slugs)->toHaveCount(14)
        ->and($pages)->toHaveCount(14)
        ->and($pages->where('published', true))->toHaveCount(0)
        // Geen twee pagina's met dezelfde titel, beschrijving of lokale alinea.
        ->and($pages->pluck('meta_title')->unique())->toHaveCount(14)
        ->and($pages->pluck('meta_description')->unique())->toHaveCount(14);

    $intros = $pages->filter(fn ($p) => str_starts_with($p->slug, 'ramen-en-deuren-'))
        ->map(fn ($p) => $p->sections->firstWhere('section_type', 'text_media')->content['intro']);
    expect($intros->unique())->toHaveCount(9);

    // Zonder realisaties uit de gemeente: geen valse claim in de kop.
    $olen = $pages->firstWhere('slug', 'ramen-en-deuren-olen');
    expect($olen->sections->firstWhere('section_type', 'gallery')->content['heading'])->toBe('Ons werk in de buurt');

    $editor = \App\Models\User::factory()->create();
    foreach (['ramen-en-deuren-olen', 'zonwering-westerlo', 'verandabouw-aarschot'] as $slug) {
        $this->get('/'.$slug)->assertNotFound();
        $this->actingAs($editor)->get('/'.$slug)->assertOk()->assertSee('Komen jullie gratis opmeten');
        auth()->logout();
    }
});

it('puts online only the chosen pages that have projects from their own town', function () {
    seoPage('ramen-en-deuren', [
        ['hero', ['eyebrow' => 'Ramen & deuren', 'heading' => 'Ramen en deuren op maat']],
        ['form', ['heading' => 'Offerte', 'form_type' => 'offerte']],
    ]);
    \App\Models\Redirect::create(['from' => '/ramen-en-deuren-*', 'to' => '/ramen-en-deuren', 'status_code' => 301]);

    $category = \App\Models\RealisatieCategory::create(['name' => 'Ramen en deuren', 'slug' => 'ramen-en-deuren']);
    foreach (['Aarschot', 'Olen'] as $plaats) {
        \App\Models\Realisatie::create([
            'title' => 'Renovatie', 'slug' => 'renovatie-'.strtolower($plaats), 'location' => $plaats, 'published' => true,
            'photos' => [['src' => '/images/placeholders/realisatie-1.jpg', 'alt' => 'x']],
        ])->categories()->attach($category);
    }

    $this->seed(SeoStap1Seeder::class);
    $this->seed(SeoStap1Seeder::class);

    // Aarschot: gekozen én eigen project. Olen: eigen project maar niet gekozen.
    // Herentals: gekozen maar geen project.
    $this->get('/ramen-en-deuren-aarschot')->assertOk()->assertSee('Ons werk in Aarschot');
    $this->get('/ramen-en-deuren-olen')->assertRedirect('/ramen-en-deuren');
    $this->get('/ramen-en-deuren-herentals')->assertRedirect('/ramen-en-deuren');
    // Een oude gemeente zonder pagina blijft doorverwijzen.
    $this->get('/ramen-en-deuren-geel')->assertRedirect('/ramen-en-deuren');

    expect(\App\Models\Redirect::where('from', '/ramen-en-deuren-aarschot')->count())->toBe(1);

    $this->get('/ramen-en-deuren')->assertOk()
        ->assertSee('<a href="/ramen-en-deuren-aarschot">Aarschot</a>', false)
        ->assertDontSee('href="/ramen-en-deuren-olen"', false);
    $this->get('/sitemap.xml')->assertOk()->assertSee('/ramen-en-deuren-aarschot')->assertDontSee('/ramen-en-deuren-olen');
});

it('never publishes a page on that address that someone else made', function () {
    seoPage('ramen-en-deuren', [['hero', ['eyebrow' => 'Ramen & deuren', 'heading' => 'Ramen en deuren op maat']]]);
    \App\Models\Redirect::create(['from' => '/ramen-en-deuren-*', 'to' => '/ramen-en-deuren', 'status_code' => 301]);

    $category = \App\Models\RealisatieCategory::create(['name' => 'Ramen en deuren', 'slug' => 'ramen-en-deuren']);
    \App\Models\Realisatie::create([
        'title' => 'Renovatie', 'slug' => 'renovatie-aarschot', 'location' => 'Aarschot', 'published' => true,
        'photos' => [['src' => '/images/placeholders/realisatie-1.jpg', 'alt' => 'x']],
    ])->categories()->attach($category);

    // Concept van de SEO-bot op hetzelfde adres.
    $bot = seoPage('ramen-en-deuren-aarschot', [['hero', ['heading' => 'Botconcept']], ['gallery', ['heading' => 'Werk']]]);
    $bot->update(['published' => false]);

    $this->seed(SeoStap1Seeder::class);

    expect($bot->fresh()->published)->toBeFalse()
        ->and($bot->fresh()->sections)->toHaveCount(2)
        ->and(\App\Models\Redirect::where('from', '/ramen-en-deuren-aarschot')->exists())->toBeFalse();
    $this->get('/ramen-en-deuren-aarschot')->assertRedirect('/ramen-en-deuren');
    $this->get('/ramen-en-deuren')->assertOk()->assertDontSee('href="/ramen-en-deuren-aarschot"', false);
});
