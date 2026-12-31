<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\StudioConditionsValidator;

/**
 * WebsitePlaces — the places of this website, for Display Conditions (WEX ADR
 * 0053): the list the Studio offers, the search for one of them by name, and
 * every place that one page is, for `WebsiteConditions`.
 *
 * Codes that WEX's contract names keep its meaning. Content types that WordPress
 * has besides posts, pages and media get the same set under their own name;
 * QSD's own content is given by a `WebsiteContent` that knows it. Only reads.
 */
final class WebsitePlaces
{
    private const RESERVED = ['all', 'author', 'date', 'search', 'child', 'any-child', 'by-author', 'front-page', 'not-found', 'category', 'tag', 'media'];

    /** @var WebsiteContent[]|null by code, once WordPress has registered them */
    private ?array $content = null;

    /** @param WebsiteContent[]|null $own content that WordPress does not show by itself; QSD's Services when not given */
    public function __construct(private ?array $own = null) {}

    /** What `conditions.places()` returns: exactly WEX's fields. */
    public function all(): array
    {
        $archive = [
            self::group(null, [['all', 'All archives', false], ['author', 'Author archive', true], ['date', 'Date archive', false], ['search', 'Search results', false]]),
        ];
        $singular = [self::group(null, [['all', 'All singular', false], ['front-page', 'Front page', false]])];
        $seen     = [];
        foreach ($this->content() as $content) {
            $types = $this->hasArchive($content) ? [[$content->code, "{$content->plural} archive", false]] : [];
            foreach ($this->archivesOf($content) as $group) {
                if (isset($seen[$group['code']])) {
                    continue;
                }
                $seen[$group['code']] = true;
                $types[] = [$group['code'], $group['plural'], true];
                if ($group['nested']) {
                    $types[] = ["{$group['code']}-child", "Direct child {$group['name']} of", true];
                    $types[] = ["{$group['code']}-any-child", "Any child {$group['name']} of", true];
                }
            }
            if ($types !== []) {
                $archive[] = self::group("{$content->plural} archive", $types);
            }

            $types = [[$content->code, $content->plural, true]];
            foreach ($content->groups as $group) {
                $types[] = ["{$content->code}-in-{$group['code']}", "In {$group['name']}", true];
                if ($group['nested']) {
                    $types[] = ["{$content->code}-in-{$group['code']}-child", "In child {$group['plural']}", true];
                }
            }
            $types[]    = ["{$content->code}-by-author", "{$content->plural} by author", true];
            $singular[] = self::group($content->title, $types);
        }
        $singular[] = self::group(null, [['child', 'Direct child of', true], ['any-child', 'Any child of', true], ['by-author', 'By author', true], ['not-found', '404 page', false]]);

        return ['archive' => $archive, 'singular' => $singular];
    }

    /**
     * What `conditions.search()` returns.
     *
     * @return list<array{id: string, name: string}>|null null when nothing of this sort can be chosen
     */
    public function search(string $type, string $words): ?array
    {
        $words   = trim($words);
        $content = $this->content();
        $find    = match ($type) {
            'child', 'any-child' => static fn(): array => $content['page']->search($words),
            'author'             => fn(): array => $this->authors([$content['post']], $words),
            'by-author'          => fn(): array => $this->authors($content, $words),
            default              => $this->searchIn($type, $words),
        };

        return $find === null || $words === '' ? ($find === null ? null : []) : $find();
    }

    /** Whether `at()` can say what is there: one sort of page, with an id where it needs one. */
    public function isAddress(mixed $address): bool
    {
        if (!is_array($address) || !in_array($address['where'] ?? null, ['singular', 'archive'], true) || !StudioConditionsValidator::isType($address['type'] ?? null)) {
            return false;
        }
        $needsId = $this->needsId($address['where'], $address['type']);
        $id      = $address['id'] ?? null;

        return $needsId === true ? is_string($id) && $id !== '' && strlen($id) <= 120 : $needsId === false && $id === null;
    }

    /**
     * The address of the page that WordPress is answering with, for `at()`, or
     * null when it is no page of the website: a preview, or a sort that is not
     * among the places. Asked in the order in which WordPress picks a template.
     *
     * @return array{where: string, type: string, id?: string}|null
     */
    public function addressOf(\WP_Query $query): ?array
    {
        $one     = $query->get_queried_object();
        $address = match (true) {
            $query->is_preview()           => null,
            $query->is_404()               => ['singular', 'not-found'],
            $query->is_search()            => ['archive', 'search'],
            $query->is_front_page()        => ['singular', 'front-page'],
            $query->is_home()              => ['archive', 'post'],
            $query->is_post_type_archive() => $one instanceof \WP_Post_Type ? ['archive', $this->contentOf($one->name)?->code] : null,
            $query->is_singular()          => $one instanceof \WP_Post ? ['singular', $this->contentOf($one->post_type)?->code, $this->contentOf($one->post_type)?->idOf($one)] : null,
            $one instanceof \WP_Term       => $this->addressOfTerm($one),
            $query->is_author()            => $one instanceof \WP_User ? ['archive', 'author', (string) $one->ID] : null,
            $query->is_date()              => ['archive', 'date'],
            default                        => null,
        };
        if ($address === null) {
            return null;
        }
        $address = ['where' => $address[0], 'type' => $address[1], ...(isset($address[2]) ? ['id' => $address[2]] : [])];

        return $this->isAddress($address) ? $address : null;
    }

    private function contentOf(string $postType): ?WebsiteContent
    {
        foreach ($this->content() as $content) {
            if ($content->postType === $postType) {
                return $content;
            }
        }

        return null;
    }

    /** @return array{0: string, 1: string, 2: string}|null */
    private function addressOfTerm(\WP_Term $term): ?array
    {
        foreach ($this->content() as $content) {
            foreach ($this->archivesOf($content) as $group) {
                if ($group['taxonomy'] === $term->taxonomy) {
                    return ['archive', $group['code'], $content->termId($term)];
                }
            }
        }

        return null;
    }

    /**
     * Every place that one page of the website is. Null when no visitor can open
     * it: it was deleted, or is not public.
     *
     * @param array{where: string, type: string, id?: string} $address accepted by `isAddress()`
     * @return array<string, array{0: string, 1: string[]}>|null
     */
    public function at(array $address): ?array
    {
        ['where' => $where, 'type' => $type] = $address;
        $id = $address['id'] ?? '';
        if ($where === 'singular') {
            if ($type === 'not-found') {
                return self::places('singular', ['not-found' => [WebsiteConditions::ONLY, []]]);
            }
            if ($type !== 'front-page') {
                return $this->single($this->content()[$type], $id);
            }
            $front = self::places('singular', ['front-page' => [WebsiteConditions::ONLY, []]]);

            return get_option('show_on_front') === 'page' && (int) get_option('page_on_front') > 0
                ? ($this->single($this->content()['page'], (string) get_option('page_on_front')) ?? $front)
                // The front page is then also the list of posts.
                : $front + $this->listOf('post');
        }
        if ($type === 'search' || $type === 'date') {
            return self::places('archive', [$type => [$type === 'search' ? WebsiteConditions::ONLY : WebsiteConditions::GROUP, []]]);
        }
        if ($type === 'author') {
            return WebsiteContent::isNumber($id) && get_userdata((int) $id) !== false
                ? self::places('archive', ['author' => [WebsiteConditions::GROUP, [$id]]])
                : null;
        }
        $found = $this->archiveOf($type);
        if ($found === null) {
            return $this->listOf($type);
        }
        [$content, $group] = $found;
        $term = $content->findTerm($group['taxonomy'], $id);

        return $term === null ? null : self::places('archive', self::nested($type, "{$type}-child", "{$type}-any-child", [$id], $this->above($content, $term, true), $this->above($content, $term, false)));
    }

    /** @return array<string, array{0: string, 1: string[]}>|null */
    private function single(WebsiteContent $content, string $id): ?array
    {
        $post = $content->find($id);
        if ($post === null) {
            return null;
        }
        if ($content->code === 'page' && get_option('show_on_front') === 'page') {
            if ($post->ID === (int) get_option('page_for_posts')) {
                return $this->listOf('post');
            }
            $isFront = $post->ID === (int) get_option('page_on_front');
        }
        $places = [
            $content->code => [WebsiteConditions::WHOLE, [$id]],
            ...(($isFront ?? false) ? ['front-page' => [WebsiteConditions::ONLY, []]] : []),
        ];
        foreach ($content->groups as $group) {
            $terms  = get_the_terms($post, $group['taxonomy']);
            $direct = [];
            $above  = [];
            foreach (is_array($terms) ? $terms : [] as $term) {
                $direct[] = $content->termId($term);
                array_push($above, ...$this->above($content, $term, false));
            }
            $type    = "{$content->code}-in-{$group['code']}";
            $places += self::nested($type, "{$type}-child", null, $direct, $group['nested'] ? $above : [], []);
        }
        if ($content->code === 'page') {
            $parents = array_map('strval', array_map('intval', get_post_ancestors($post)));
            $places += self::nested('child', 'any-child', null, array_slice($parents, 0, 1), $parents, []);
        }
        if ((int) $post->post_author > 0) {
            $author  = [WebsiteConditions::GROUP, [(string) (int) $post->post_author]];
            $places += ["{$content->code}-by-author" => $author, 'by-author' => $author];
        }

        return self::places('singular', $places);
    }

    /** Up to three sorts of a group, each only when the page has any of it. */
    private static function nested(string $one, string $two, ?string $three, array $ones, array $twos, array $threes): array
    {
        $places = [];
        foreach ([$one => $ones, $two => $twos, ...($three === null ? [] : [$three => $threes])] as $type => $ids) {
            $ids = array_values(array_unique(array_filter($ids, static fn(string $id): bool => $id !== '')));
            if ($ids !== []) {
                $places[$type] = [WebsiteConditions::GROUP, $ids];
            }
        }

        return $places;
    }

    /** @return string[] the ids of what a category is under */
    private function above(WebsiteContent $content, \WP_Term $term, bool $directly): array
    {
        $ids = [];
        foreach (get_ancestors($term->term_id, $term->taxonomy, 'taxonomy') as $ancestor) {
            $parent = get_term($ancestor, $term->taxonomy);
            if ($parent instanceof \WP_Term) {
                $ids[] = $content->termId($parent);
            }
            if ($directly) {
                break;
            }
        }

        return $ids;
    }

    /** The list of everything of one type, as an archive. */
    private function listOf(string $code): array
    {
        return self::places('archive', [$code => [WebsiteConditions::WHOLE, []]]);
    }

    /** @param array<string, array{0: string, 1: string[]}> $types */
    private static function places(string $where, array $types): array
    {
        $places = ["{$where}/all" => [WebsiteConditions::ALL, []]];
        foreach ($types as $type => $place) {
            $places["{$where}/{$type}"] = $place;
        }

        return $places;
    }

    /** Null when this is no sort of page, only a way to choose several. */
    private function needsId(string $where, string $type): ?bool
    {
        if ($where === 'singular') {
            return in_array($type, ['front-page', 'not-found'], true) ? false : (isset($this->content()[$type]) ? true : null);
        }
        if (in_array($type, ['search', 'date'], true)) {
            return false;
        }
        if ($type === 'author' || $this->archiveOf($type) !== null) {
            return true;
        }
        $content = $this->content()[$type] ?? null;

        return $content !== null && $this->hasArchive($content) ? false : null;
    }

    /** @return (\Closure(): array)|null */
    private function searchIn(string $type, string $words): ?\Closure
    {
        foreach ($this->content() as $content) {
            if ($type === $content->code) {
                return static fn(): array => $content->search($words);
            }
            if ($type === "{$content->code}-by-author") {
                return fn(): array => $this->authors([$content], $words);
            }
            foreach ($content->groups as $group) {
                $in = "{$content->code}-in-{$group['code']}";
                if ($type === $in || ($group['nested'] && $type === "{$in}-child")) {
                    return static fn(): array => $content->searchTerms($group['taxonomy'], $words);
                }
            }
        }
        $code  = (string) preg_replace('/-(?:any-)?child\z/', '', $type);
        $found = $this->archiveOf($type) ?? $this->archiveOf($code);

        return $found === null || ($code !== $type && !$found[1]['nested'])
            ? null
            : static fn(): array => $found[0]->searchTerms($found[1]['taxonomy'], $words);
    }

    /**
     * Only those who have made something of these types, so no other user is named.
     *
     * @param WebsiteContent[] $content
     */
    private function authors(array $content, string $words): array
    {
        global $wpdb;
        $types = array_values(array_map(static fn(WebsiteContent $one): string => $one->postType, $content));
        $ids   = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT post_author FROM {$wpdb->posts}
              WHERE post_type IN (" . implode(', ', array_fill(0, count($types), '%s')) . ") AND post_status NOT IN ('trash', 'auto-draft') AND post_author > 0",
            ...$types
        ));

        return $ids === [] ? [] : WebsiteContent::named(
            get_users(['include' => $ids, 'search' => "*{$words}*", 'search_columns' => ['display_name'], 'orderby' => 'display_name', 'number' => WebsiteContent::MOST]),
            static fn(\WP_User $user): string => (string) $user->ID,
            static fn(\WP_User $user): string => $user->display_name
        );
    }

    /** @return array{0: WebsiteContent, 1: array}|null the category or tag whose own archives have this code */
    private function archiveOf(string $code): ?array
    {
        foreach ($this->content() as $content) {
            foreach ($this->archivesOf($content) as $group) {
                if ($group['code'] === $code) {
                    return [$content, $group];
                }
            }
        }

        return null;
    }

    /** Its categories and tags that have a page of their own. */
    private function archivesOf(WebsiteContent $content): array
    {
        return array_filter($content->groups, static fn(array $group): bool => is_taxonomy_viewable($group['taxonomy']));
    }

    private function hasArchive(WebsiteContent $content): bool
    {
        return $content->code === 'post' || (is_post_type_viewable($content->postType) && (bool) get_post_type_object($content->postType)?->has_archive);
    }

    /** @param list<array{0: string, 1: string, 2: bool}> $types */
    private static function group(?string $title, array $types): array
    {
        return [
            'title' => $title === null ? null : WebsiteContent::text($title, 120),
            'types' => array_map(static fn(array $type): array => ['code' => $type[0], 'name' => WebsiteContent::text($type[1], 120), 'items' => $type[2]], $types),
        ];
    }

    /** @return array<string, WebsiteContent> */
    private function content(): array
    {
        if ($this->content !== null) {
            return $this->content;
        }
        $category = ['taxonomy' => 'category', 'code' => 'category', 'name' => 'Category', 'plural' => 'Categories', 'nested' => true];
        $tag      = ['taxonomy' => 'post_tag', 'code' => 'tag', 'name' => 'Tag', 'plural' => 'Tags', 'nested' => false];
        $content  = [
            'post' => new WebsiteContent('post', 'post', 'Post', 'Posts', [$category, $tag]),
            'page' => new WebsiteContent('page', 'page', 'Page', 'Pages'),
        ];
        // WordPress sends a picture's page on to its file unless this is on.
        if ((string) get_option('wp_attachment_pages_enabled') === '1') {
            $content['media'] = new WebsiteContent('attachment', 'media', 'Media', 'Media');
        }
        $own = [];
        foreach ($this->own ?? [new ServiceContent()] as $one) {
            $own[$one->code] = $one;
        }
        $types = array_diff(array_keys(array_filter(get_post_types(['_builtin' => false]), is_post_type_viewable(...))), array_column($own, 'postType'));
        $taken = [...self::RESERVED, ...array_keys($content), ...array_keys($own), ...$types];
        foreach ($types as $type) {
            // Its code would mean something else, or WEX would refuse it.
            if (isset($content[$type]) || isset($own[$type]) || in_array($type, self::RESERVED, true) || !StudioConditionsValidator::isType($type)) {
                continue;
            }
            $groups = [];
            foreach (get_object_taxonomies($type, 'objects') as $name => $taxonomy) {
                $known = ['category' => $category, 'post_tag' => $tag][$name] ?? null;
                if ($known !== null) {
                    $groups[] = $known;
                } elseif (is_taxonomy_viewable($taxonomy) && !in_array($name, $taken, true) && StudioConditionsValidator::isType($name)) {
                    $groups[] = ['taxonomy' => $name, 'code' => $name, 'name' => $taxonomy->labels->singular_name ?: $name, 'plural' => $taxonomy->labels->name ?: $name, 'nested' => $taxonomy->hierarchical];
                }
            }
            $object         = get_post_type_object($type);
            $content[$type] = new WebsiteContent($type, $type, $object->labels->singular_name ?: $type, $object->labels->name ?: $type, $groups);
        }

        return $this->content = $content + $own;
    }
}
