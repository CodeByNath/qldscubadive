<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\Admin\Support\CategoryMeta;
use QSD\Platform\Modules\Service\Support\ServiceSchema;
use QSD\Platform\PlatformIdentifier\PlatformIdentifierStation;

/**
 * ServiceContent — QSD's Services as places of the website. It only reads: the
 * name, the permanent Platform ID and the status that the Service and Category
 * Stations own. Conditions keep the Platform ID, never a WordPress number, so
 * they stay with the same record for good.
 *
 * What is in a bin is not offered, and only an active Service counts as a page a
 * visitor can open. Services have no archive on the website.
 */
final class ServiceContent extends WebsiteContent
{
    private const BINS = ServiceSchema::BIN_STATUSES;

    public function __construct(private PlatformIdentifierStation $identifiers = new PlatformIdentifierStation())
    {
        parent::__construct(ServiceSchema::POST_TYPE, 'service', 'Service', 'Services', [
            ['taxonomy' => ServiceSchema::CATEGORY_TAXONOMY, 'code' => 'category', 'name' => 'Category', 'plural' => 'Categories', 'nested' => true],
        ]);
    }

    public function find(string $id): ?\WP_Post
    {
        $native = $this->native('service', $id);
        $post   = $native === null ? null : get_post($native);

        return $post instanceof \WP_Post && $post->post_type === $this->postType && self::status($post) === 'active' ? $post : null;
    }

    public function findTerm(string $taxonomy, string $id): ?\WP_Term
    {
        $native = $this->native('category', $id);
        $term   = $native === null ? null : get_term($native, $taxonomy);

        return $term instanceof \WP_Term ? $term : null;
    }

    public function idOf(\WP_Post $post): string
    {
        $id = in_array(self::status($post), self::BINS, true) ? '' : get_post_meta($post->ID, ServiceSchema::PLATFORM_ID_META, true);

        return is_string($id) ? $id : '';
    }

    public function termId(\WP_Term $term): string
    {
        return in_array(CategoryMeta::status($term->term_id), self::BINS, true) ? '' : CategoryMeta::platformId($term->term_id);
    }

    /** More than are answered, as those in a bin are then left out. */
    protected function mostRead(): int
    {
        return 5 * self::MOST;
    }

    private static function status(\WP_Post $post): string
    {
        $meta = get_post_meta($post->ID, ServiceSchema::META_KEY, true);

        return ServiceSchema::resolvePlatformStatus(is_array($meta) ? $meta : [], $post->post_status);
    }

    private function native(string $entity, string $id): ?int
    {
        $binding = $this->identifiers->resolve($id);

        return $binding !== null && $binding->isBound() && $binding->entityType() === $entity ? (int) $binding->nativeReference() : null;
    }
}
