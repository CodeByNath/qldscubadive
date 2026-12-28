<?php

namespace QSD\Platform\Modules\StudioHost\Website;

/**
 * WebsiteContent — one type of content that has pages on the website, as
 * Display Conditions name it: its code, its categories and tags, how one of it
 * is found by name and by id, and whether a visitor can open it. This class is
 * for ordinary WordPress content, whose ids are WordPress's own.
 */
class WebsiteContent
{
    public const MOST = 20;

    /**
     * @param list<array{taxonomy: string, code: string, name: string, plural: string, nested: bool}> $groups
     */
    public function __construct(
        public readonly string $postType,
        public readonly string $code,
        public readonly string $title,
        public readonly string $plural,
        public readonly array $groups = []
    ) {}

    /** @return list<array{id: string, name: string}> */
    public function search(string $words): array
    {
        // WordPress would otherwise leave out what follows a minus sign.
        $literal = static fn(): string => '';
        add_filter('wp_query_search_exclusion_prefix', $literal);
        try {
            $posts = get_posts([
                'post_type'      => $this->postType,
                'post_status'    => ['publish', 'future', 'draft', 'pending', 'private', 'inherit'],
                's'              => $words,
                'search_columns' => ['post_title'],
                'orderby'        => 'title',
                'order'          => 'ASC',
                'numberposts'    => $this->mostRead(),
            ]);
        } finally {
            remove_filter('wp_query_search_exclusion_prefix', $literal);
        }

        return self::named($posts, $this->idOf(...), static fn(\WP_Post $post): string => $post->post_title);
    }

    /** @return list<array{id: string, name: string}> */
    public function searchTerms(string $taxonomy, string $words): array
    {
        // WordPress stores a term's name with its special characters escaped.
        $terms = get_terms(['taxonomy' => $taxonomy, 'name__like' => esc_html($words), 'hide_empty' => false, 'orderby' => 'name', 'number' => $this->mostRead()]);

        return self::named(is_array($terms) ? $terms : [], $this->termId(...), static fn(\WP_Term $term): string => $term->name);
    }

    /** The one with this id when a visitor can open it, otherwise null. */
    public function find(string $id): ?\WP_Post
    {
        $post = self::isNumber($id) ? get_post((int) $id) : null;

        return $post instanceof \WP_Post && $post->post_type === $this->postType && is_post_publicly_viewable($post) ? $post : null;
    }

    public function findTerm(string $taxonomy, string $id): ?\WP_Term
    {
        $term = self::isNumber($id) ? get_term((int) $id, $taxonomy) : null;

        return $term instanceof \WP_Term ? $term : null;
    }

    /** Empty for one that cannot be chosen. */
    public function idOf(\WP_Post $post): string
    {
        return (string) $post->ID;
    }

    /** Empty for one that cannot be chosen. */
    public function termId(\WP_Term $term): string
    {
        return (string) $term->term_id;
    }

    /** How many are read to find the most that are answered. */
    protected function mostRead(): int
    {
        return self::MOST;
    }

    public static function isNumber(string $id): bool
    {
        return preg_match('/^[1-9][0-9]{0,18}\z/', $id) === 1;
    }

    /**
     * At most twenty as WEX takes them. WEX refuses a whole answer for one name
     * that is empty, too long or still has HTML in it.
     *
     * @template T
     * @param T[] $found @param callable(T): string $id @param callable(T): string $name
     * @return list<array{id: string, name: string}>
     */
    public static function named(array $found, callable $id, callable $name): array
    {
        $items = [];
        foreach ($found as $one) {
            $key = $id($one);
            if ($key !== '') {
                $items[] = ['id' => $key, 'name' => self::text($name($one), 300) ?: "(no title) {$key}"];
            }
        }

        return array_slice($items, 0, self::MOST);
    }

    /** A name from WordPress as plain text, no longer than `$longest` as the browser counts. */
    public static function text(string $name, int $longest): string
    {
        $text = html_entity_decode(wp_strip_all_tags($name), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        // Half as many characters always fit, whichever they are.
        return \QSD\Platform\Modules\StudioHost\StudioRecordValidator::length($text) <= $longest
            ? $text
            : (string) preg_replace('/^(.{' . intdiv($longest, 2) . '}).*\z/su', '$1', $text);
    }
}
