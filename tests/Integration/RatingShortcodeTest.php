<?php
/**
 * Rating shortcode integration tests.
 *
 * @package Crowdsignal\Tests\Integration
 */

declare(strict_types=1);

namespace Crowdsignal\Tests\Integration;

/**
 * Rating shortcode integration tests.
 */
class RatingShortcodeTest extends TestCase {

	/**
	 * Set up the test environment.
	 */
	protected function setUp(): void {
		parent::setUp();

		$GLOBALS['content_width'] = 600;
	}

	/**
	 * Tear down the test environment.
	 */
	protected function tearDown(): void {
		$GLOBALS['post'] = null;
		unset( $GLOBALS['content_width'] );

		parent::tearDown();
	}

	/**
	 * Render the rating shortcode.
	 *
	 * @param string $attributes Additional shortcode attributes.
	 * @return string
	 */
	private function render_rating_shortcode( string $attributes = '' ): string {
		return do_shortcode( '[polldaddy rating="123" title="Test" permalink="https://example.org/test" ' . $attributes . ']' );
	}

	/**
	 * In a post context, the identifiers are derived from the post as before.
	 */
	public function test_rating_shortcode_uses_post_identifiers_in_post_context(): void {
		$post_id         = self::factory()->post->create();
		$GLOBALS['post'] = get_post( $post_id );

		$output = $this->render_rating_shortcode();

		$this->assertStringContainsString( '"unique_id":"wp-post-' . $post_id . '"', $output );
		$this->assertStringContainsString( '"item_id":"_post_' . $post_id . '"', $output );
	}

	/**
	 * Without a current post, the identifiers fall back to the queried term.
	 */
	public function test_rating_shortcode_uses_queried_term_without_current_post(): void {
		$term_id = self::factory()->category->create();

		$this->go_to( get_category_link( $term_id ) );
		$GLOBALS['post'] = null;

		$output = $this->render_rating_shortcode();

		$this->assertStringContainsString( '"unique_id":"wp-term-' . $term_id . '"', $output );
		$this->assertStringContainsString( '"item_id":"_term_' . $term_id . '"', $output );
		$this->assertStringNotContainsString( '"unique_id":""', $output );
		$this->assertStringNotContainsString( '"item_id":""', $output );
	}

	/**
	 * Without a current post or queried object, a deterministic site-level
	 * fallback is used instead of empty identifiers.
	 */
	public function test_rating_shortcode_uses_site_fallback_without_current_post_or_queried_object(): void {
		$this->go_to( home_url( '/' ) );
		$GLOBALS['post'] = null;

		$output = $this->render_rating_shortcode();

		$this->assertStringContainsString( '"unique_id":"wp-site-' . get_current_blog_id() . '"', $output );
		$this->assertStringContainsString( '"item_id":"_site_' . get_current_blog_id() . '"', $output );
	}

	/**
	 * Explicit identifiers are preserved when there is no current post.
	 */
	public function test_rating_shortcode_preserves_explicit_identifiers_without_current_post(): void {
		$this->go_to( home_url( '/' ) );
		$GLOBALS['post'] = null;

		$output = $this->render_rating_shortcode( 'unique_id="custom-rating" item_id="custom-item"' );

		$this->assertStringContainsString( '"unique_id":"custom-rating"', $output );
		$this->assertStringContainsString( '"item_id":"custom-item"', $output );
		$this->assertStringNotContainsString( 'wp-site-', $output );
	}
}
