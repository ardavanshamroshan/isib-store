<?php

use App\Services\Admin\ProjectDocService;
use Livewire\Livewire;
use Modules\User\Models\User;

/**
 * @return list<string>
 */
function docAnchors(string $locale): array
{
    $anchors = [];

    foreach (app(ProjectDocService::class)->render($locale)['sections'] as $section) {
        $anchors[] = $section['anchor'];

        foreach ($section['children'] as $child) {
            $anchors[] = $child['anchor'];
        }
    }

    return $anchors;
}

test('guests are redirected from the docs page', function () {
    $this->get(route('admin.docs'))->assertRedirect(route('login'));
});

test('non-admins cannot read the project docs', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.docs'))
        ->assertForbidden();
});

test('admins see the english readme left to right by default', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.docs'))
        ->assertOk()
        ->assertSee('data-test="doc-toc"', escape: false)
        ->assertSee('data-test="doc-body"', escape: false)
        ->assertSee('markdown-doc-en', escape: false)
        ->assertSee('dir="ltr"', escape: false)
        ->assertSee('id="installation"', escape: false)
        ->assertSee('href="#payment-webhook-security"', escape: false);
});

test('the sidebar marks the guide as the current page', function () {
    $content = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.docs'))
        ->assertOk()
        ->getContent();

    preg_match('/<a[^>]*href="\/docs"[^>]*>/', (string) $content, $matches);

    expect($matches[0] ?? '')->toContain('data-current');
});

test('each readme section renders as its own block', function () {
    $sections = app(ProjectDocService::class)->render('en')['sections'];
    $titles = array_column($sections, 'title');

    expect(count($sections))->toBeGreaterThan(10)
        ->and($titles)->toContain('Installation')
        ->and($titles)->toContain('Queue architecture')
        // The inline list is replaced by the sidebar navigation.
        ->and($titles)->not->toContain('Contents');

    foreach ($sections as $section) {
        expect($section['html'])->not->toContain('<h2');
    }
});

test('the intro drops the file to file language links', function () {
    foreach (['en', 'fa'] as $locale) {
        $intro = app(ProjectDocService::class)->render($locale)['intro'];

        expect($intro)->toContain('<table>')
            ->not->toContain('README.md')
            ->not->toContain('README.fa.md');
    }
});

test('switching to persian renders the fa readme right to left', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test('pages::admin.docs')
        ->assertSet('locale', 'en')
        ->call('switchLocale', 'fa')
        ->assertSet('locale', 'fa')
        ->assertSee('markdown-doc-fa', escape: false)
        ->assertSee('نصب')
        ->assertSee('استراتژی همزمانی');
});

test('an unknown language falls back to english', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test('pages::admin.docs')
        ->call('switchLocale', 'de')
        ->assertSet('locale', 'en');
});

test('both documents exist and expose their reading direction', function () {
    $docs = app(ProjectDocService::class);

    expect($docs->exists('en'))->toBeTrue()
        ->and($docs->exists('fa'))->toBeTrue()
        ->and($docs->direction('en'))->toBe('ltr')
        ->and($docs->direction('fa'))->toBe('rtl')
        ->and(collect($docs->languages())->pluck('locale')->all())->toBe(['en', 'fa']);
});

test('english headings get github compatible anchors', function () {
    $anchors = docAnchors('en');

    expect($anchors)->toContain('installation')
        ->and($anchors)->toContain('scaling-100k-ordersday')
        ->and($anchors)->toContain('api-surface-quick-ref')
        // Duplicate "Database" heading must not collide.
        ->and($anchors)->toContain('database')
        ->and($anchors)->toContain('database-1');
});

test('persian headings keep readable unicode anchors', function () {
    $doc = app(ProjectDocService::class)->render('fa');

    expect($doc['dir'])->toBe('rtl')
        ->and(docAnchors('fa'))->toContain('نصب')
        ->and(docAnchors('fa'))->toContain('معماری');
});

test('sub headings keep anchors inside the rendered section', function () {
    $sections = collect(app(ProjectDocService::class)->render('en')['sections'])
        ->keyBy('title');

    $security = $sections->get('Security');

    expect($security)->not->toBeNull()
        ->and(array_column($security['children'], 'anchor'))->toContain('hmac-validation')
        ->and($security['html'])->toContain('id="hmac-validation"');
});

test('rendered docs keep tables and code blocks', function () {
    foreach (['en', 'fa'] as $locale) {
        $html = collect(app(ProjectDocService::class)->render($locale)['sections'])
            ->pluck('html')
            ->implode('');

        expect($html)->toContain('<table>')->toContain('<pre>');
    }
});
