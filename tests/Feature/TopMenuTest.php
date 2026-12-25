<?php

it('opens top menu dropdowns on touch devices', function () {
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));

    expect($css)->toContain('.group-hover\:w-52')
        ->not->toMatch('/@media\s*\(hover:\s*hover\)/');
});

it('lists every page in the open file dialog', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="#open-file"', false)
        ->assertSee('<dialog id="open-file"', false)
        ->assertSee('href="'.route('about.awards').'"', false)
        ->assertSee('href="'.route('blog.index').'"', false);
});

it('shows a menu button on small screens that opens the page list', function () {
    $this->get('/')->assertSee('href="#open-file" aria-label="All pages"', false);
});

it('lists subpages under their parent page in the open file dialog', function () {
    $dialog = str($this->get('/')->getContent())->between('<dialog id="open-file"', '</dialog>');

    expect((string) $dialog)->toMatch('#href="'.preg_quote(route('about'), '#').'".*href="'.preg_quote(route('about.timeline'), '#').'".*href="'.preg_quote(route('interests'), '#').'".*href="'.preg_quote(route('interests.music'), '#').'".*href="'.preg_quote(route('now'), '#').'"#s');
});

it('labels pages by what they contain in the tabs, tree and open file dialog', function () {
    $this->get('/')
        ->assertSee('Career timeline')
        ->assertSee('Music and concerts')
        ->assertSee('Software projects')
        ->assertDontSee('timeline.md')
        ->assertDontSee('interests.md');
});

it('opens top menu dropdowns when a keyboard user focuses them', function () {
    $menu = str($this->get('/')->getContent())->between('<header', '</header>');

    expect(substr_count($menu, 'group-has-focus-visible:w-52'))->toBe(2);
});
