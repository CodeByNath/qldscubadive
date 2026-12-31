<?php

namespace QSD\Platform\Modules\StudioHost\Connections;

/**
 * Capability — what a WEX release may be allowed to do on this website, in QSD's
 * own words: the closed list that an approval can be given for. A release never
 * describes itself to the administrator and can add nothing here.
 *
 * `contract` is the producer contract a capability stands for and `terms` counts
 * QSD's description of it. An approval is for both. Raise `terms` whenever the
 * capability is to reach, read or send more than the text below says: it is then
 * asked for again, and is not used until it is approved. A new release with the
 * same contract needs neither.
 */
final class Capability
{
    public const SCROLL = 'scroll';

    public const KNOWN = [
        self::SCROLL => [
            'contract' => 'wex-website@1/scroll',
            'terms'    => 1,
            'name'     => 'Moving Header and full screen menu',
            'about'    => [
                'Provider'             => 'WEX, the maker of this Studio.',
                'What it is for'       => 'A Header that stays on screen, shrinks, moves to the bottom or hides at the footer while a page is scrolled, and a menu that fills the screen.',
                'What it uses'         => 'One script from the Studio release this website already draws with. QSD checks it against that release and serves its own copy. Visitors load nothing from WEX.',
                'Where it runs'        => 'In the visitor\'s browser, on public pages that show a published Header or Footer, and on the test page. Never in the Station, the Studio or the WordPress admin.',
                'Data and permissions' => 'It reads the Header, the menus and the scroll position of the page it is on. As supplied, it stores nothing, sends nothing and has no access to accounts, bookings or keys.',
                'If you approve'       => 'Templates that need it can be published, and pages that show a published Header or Footer load it. Later releases that keep to this description do not ask again.',
                'If you do not'        => 'Everything else works as before. A Header that needs it can be saved but not published, and one already published stands still at the top of the page.',
            ],
        ],
    ];
}
