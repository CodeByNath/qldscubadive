<?php

namespace QSD\Platform\Modules\StudioHost\Connections;

/**
 * Capability — what a WEX release may be allowed to do on this website, in QSD's
 * own words: the closed list that an approval can be given for. A release never
 * describes itself to the administrator and can add nothing here.
 *
 * `contract` is the producer contract a capability stands for and `terms` counts
 * QSD's description of it. An approval is for both. Raise `terms` whenever the
 * capability can reach, read or send more than the approved text said: it is then
 * asked for again, and is not used until it is approved. A new release with the
 * same contract needs neither.
 *
 * `about` has the names of WEX's contract for a Studio that shows it (ADR 0064), and
 * `ifDeclined` says what stopping does too. The names are no part of the terms.
 */
final class Capability
{
    public const SCROLL = 'scroll';

    public const KNOWN = [
        self::SCROLL => [
            'contract' => 'wex-website@1/scroll',
            'terms'    => 2,
            'name'     => 'Moving Header and full screen menu',
            'about'    => [
                'provider'    => 'WEX, the maker of this Studio.',
                'purpose'     => 'A Header that stays on screen, shrinks, moves to the bottom or hides at the footer while a page is scrolled, and a menu that fills the screen.',
                'resources'   => 'One script from the Studio release this website already draws with. QSD checks that it is exactly the script of that release and serves its own copy. Visitors load nothing from WEX.',
                'runs'        => 'In the visitor\'s browser, on public pages that show a published Header or Footer, and on the test page. Never in the Station, the Studio or the WordPress admin.',
                'permissions' => 'WEX describes it as reading and moving only the Header, the menus and the scroll position of the page it is on, and as storing and sending nothing. QSD does not enforce that: it runs as a trusted script of this website, not shut off from the page, and could do what any script on that page can. Approve it only if you trust WEX. It is given no keys.',
                'ifApproved'  => 'Templates that need it can be published, and pages that show a published Header or Footer load it. Later releases that keep to this description do not ask again.',
                'ifDeclined'  => 'Everything else works as before. A Header that needs it can be saved but not published, and one already published stands still at the top of the page. You can stop at any time: a page opened after that does not load it, and one already open keeps it until it is left or loaded again.',
            ],
        ],
    ];
}
