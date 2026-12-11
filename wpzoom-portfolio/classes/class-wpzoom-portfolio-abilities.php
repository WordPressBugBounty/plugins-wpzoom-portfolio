<?php
/**
 * WordPress abilities (WordPress 6.9+ Abilities API) for WPZOOM Portfolio, so AI assistants connected through any MCP
 * connector that runs abilities (WPZOOM AI Connect and others) can read portfolio items and categories, and change an
 * item's categories when the site owner allows it.
 *
 * Creating items is not here: WPZOOM AI Connect registers wpzoom/create-portfolio-item.
 *
 * Switch: Portfolio > Settings > AI, "Let AI change portfolio items" (wpzoom_portfolio_ai_write), off by default.
 *
 * @package WPZOOM_Portfolio
 * @since   1.4.39
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPZOOM_Portfolio_Abilities {

	const POST_TYPE = 'portfolio_item';
	const TAXONOMY  = 'portfolio';

	public static function init() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ), 5 );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
	}

	public static function register_category() {
		if ( wp_has_ability_category( 'wpzoom' ) ) {
			return;
		}
		wp_register_ability_category(
			'wpzoom',
			array(
				'label'       => __( 'WPZOOM', 'wpzoom-portfolio' ),
				'description' => __( 'Read and change content and settings of WPZOOM themes and plugins.', 'wpzoom-portfolio' ),
			)
		);
	}

	/** Ability meta in the WPZOOM framework's shape. */
	private static function meta( $readonly, $idempotent, $destructive = false ) {
		return array(
			'public'       => true,
			'show_in_rest' => true,
			'annotations'  => array(
				'readonly'    => $readonly,
				'destructive' => $destructive,
				'idempotent'  => $idempotent,
			),
			'mcp'          => array( 'public' => true ),
			'source'       => 'wpzoom-portfolio',
		);
	}

	/** A capability of the portfolio post type, falling back to the generic name. */
	private static function type_cap( $cap ) {
		$type = get_post_type_object( self::POST_TYPE );
		return ( $type && isset( $type->cap->$cap ) ) ? $type->cap->$cap : $cap;
	}

	/** Whether portfolio items exist on this site (the plugin's post type, or a WPZOOM theme's). */
	private static function available() {
		return post_type_exists( self::POST_TYPE ) && taxonomy_exists( self::TAXONOMY );
	}

	private static function unavailable() {
		return new WP_Error( 'wpzoom_portfolio_unavailable', __( 'Portfolio items are not available on this site.', 'wpzoom-portfolio' ) );
	}

	/** Who may read the portfolio: the users who see the Portfolio items screen. */
	public static function can_read() {
		return current_user_can( self::type_cap( 'edit_posts' ) );
	}

	/** The item id from an ability input. */
	private static function item_id( $input ) {
		return is_array( $input ) && isset( $input['item_id'] ) ? absint( $input['item_id'] ) : 0;
	}

	/** Whether the current user may edit the item in the input. */
	public static function can_edit_item( $input ) {
		$post = get_post( self::item_id( $input ) );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			// Let execute return "not found", but only to users who can edit portfolio items.
			return self::can_read();
		}
		return current_user_can( 'edit_post', $post->ID );
	}

	public static function register() {
		$object   = array(
			'type'                 => 'object',
			'additionalProperties' => true,
		);
		$item_id  = array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => __( 'Portfolio item ID, from wpzoom-portfolio/list-items.', 'wpzoom-portfolio' ),
		);
		$category = array(
			'type'        => 'string',
			'description' => __( 'A category ID, slug or name, from wpzoom-portfolio/list-categories.', 'wpzoom-portfolio' ),
		);

		wp_register_ability(
			'wpzoom-portfolio/list-items',
			array(
				'label'               => __( 'List portfolio items', 'wpzoom-portfolio' ),
				'description'         => __( 'Lists portfolio items (projects) with ID, title, status, date, categories, order, whether they have a featured image, and links. Filter by "category", "status" and "search". Use the IDs with wpzoom-portfolio/get-item.', 'wpzoom-portfolio' ),
				'category'            => 'wpzoom',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'category' => $category,
						'status'   => array(
							'type'    => 'string',
							'enum'    => array( 'any', 'publish', 'draft', 'pending', 'private', 'future' ),
							'default' => 'any',
						),
						'search'   => array(
							'type'        => 'string',
							'description' => __( 'Only items whose title or text contains this.', 'wpzoom-portfolio' ),
						),
						'limit'    => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 100,
							'default' => 50,
						),
						'offset'   => array(
							'type'    => 'integer',
							'minimum' => 0,
							'default' => 0,
						),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'total' => array( 'type' => 'integer' ),
						'items' => array(
							'type'  => 'array',
							'items' => $object,
						),
					),
					'additionalProperties' => true,
				),
				'execute_callback'    => array( __CLASS__, 'list_items' ),
				'permission_callback' => array( __CLASS__, 'can_read' ),
				'meta'                => self::meta( true, true ),
			)
		);

		wp_register_ability(
			'wpzoom-portfolio/list-categories',
			array(
				'label'               => __( 'List portfolio categories', 'wpzoom-portfolio' ),
				'description'         => __( 'All portfolio categories with ID, name, slug, parent, description and number of items.', 'wpzoom-portfolio' ),
				'category'            => 'wpzoom',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'hide_empty' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'categories' => array(
							'type'  => 'array',
							'items' => $object,
						),
					),
					'additionalProperties' => true,
				),
				'execute_callback'    => array( __CLASS__, 'list_categories' ),
				'permission_callback' => array( __CLASS__, 'can_read' ),
				'meta'                => self::meta( true, true ),
			)
		);

		wp_register_ability(
			'wpzoom-portfolio/get-item',
			array(
				'label'               => __( 'Get a portfolio item', 'wpzoom-portfolio' ),
				'description'         => __( 'One portfolio item in full: title, status, excerpt, content, categories, featured image, video, order and links.', 'wpzoom-portfolio' ),
				'category'            => 'wpzoom',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array( 'item_id' => $item_id ),
					'required'             => array( 'item_id' ),
					'additionalProperties' => false,
				),
				'output_schema'       => $object,
				'execute_callback'    => array( __CLASS__, 'get_item' ),
				'permission_callback' => array( __CLASS__, 'can_edit_item' ),
				'meta'                => self::meta( true, true ),
			)
		);

		wp_register_ability(
			'wpzoom-portfolio/set-item-categories',
			array(
				'label'               => __( 'Set portfolio item categories', 'wpzoom-portfolio' ),
				'description'         => __( 'Changes the categories of a portfolio item. "mode": replace (default) sets exactly these categories, add keeps the current ones, remove takes these off. Categories are IDs, slugs or names; with create_missing true, names that do not exist yet become new categories. Returns the categories before and after. Works only when the site owner turned on "Let AI change portfolio items" in Portfolio > Settings > AI. Live immediately, so confirm with the user first.', 'wpzoom-portfolio' ),
				'category'            => 'wpzoom',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'item_id'        => $item_id,
						'categories'     => array(
							'type'     => 'array',
							'items'    => $category,
							'minItems' => 1,
						),
						'mode'           => array(
							'type'    => 'string',
							'enum'    => array( 'replace', 'add', 'remove' ),
							'default' => 'replace',
						),
						'create_missing' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Create categories that do not exist yet (needs the right to manage categories).', 'wpzoom-portfolio' ),
						),
					),
					'required'             => array( 'item_id', 'categories' ),
					'additionalProperties' => false,
				),
				'output_schema'       => $object,
				'execute_callback'    => array( __CLASS__, 'set_item_categories' ),
				'permission_callback' => static function ( $input = null ) {
					if ( ! WPZOOM_Portfolio_AI::write_enabled() ) {
						return new WP_Error(
							'wpzoom_portfolio_write_off',
							__( 'Changing portfolio items is turned off. The site owner can allow it in WordPress under Portfolio > Settings > AI, "Let AI change portfolio items".', 'wpzoom-portfolio' ),
							array( 'status' => 403 )
						);
					}
					$taxonomy = get_taxonomy( self::TAXONOMY );
					return self::can_edit_item( $input ) && ( ! $taxonomy || current_user_can( $taxonomy->cap->assign_terms ) );
				},
				'meta'                => self::meta( false, true ),
			)
		);
	}

	/* ---------- callbacks ---------- */

	/** Categories of an item as id, name and slug. */
	private static function item_categories( $post_id ) {
		$terms = get_the_terms( $post_id, self::TAXONOMY );
		if ( ! is_array( $terms ) ) {
			return array();
		}
		return array_map(
			static function ( $term ) {
				return array(
					'id'   => $term->term_id,
					'name' => $term->name,
					'slug' => $term->slug,
				);
			},
			array_values( $terms )
		);
	}

	/** A category by ID, slug or name, or null. */
	private static function find_category( $ref ) {
		$ref = trim( (string) $ref );
		if ( '' === $ref ) {
			return null;
		}
		$term = ctype_digit( $ref ) ? get_term( (int) $ref, self::TAXONOMY ) : null;
		if ( ! $term || is_wp_error( $term ) ) {
			$term = get_term_by( 'slug', sanitize_title( $ref ), self::TAXONOMY );
		}
		if ( ! $term || is_wp_error( $term ) ) {
			$term = get_term_by( 'name', $ref, self::TAXONOMY );
		}
		return ( $term && ! is_wp_error( $term ) ) ? $term : null;
	}

	/** A post date as ISO 8601, from the GMT column, or the local one where GMT is empty (drafts). */
	private static function iso_date( $gmt, $local ) {
		return mysql2date( 'c', $gmt && '0000-00-00 00:00:00' !== $gmt ? $gmt : $local, false );
	}

	/** The fields both list-items and get-item return. */
	private static function summary( $post ) {
		return array(
			'id'                 => $post->ID,
			'title'              => get_the_title( $post ),
			'status'             => $post->post_status,
			'date'               => self::iso_date( $post->post_date_gmt, $post->post_date ),
			'modified'           => self::iso_date( $post->post_modified_gmt, $post->post_modified ),
			'order'              => (int) $post->menu_order,
			'categories'         => self::item_categories( $post->ID ),
			'has_featured_image' => has_post_thumbnail( $post ),
			'link'               => get_permalink( $post ),
			'edit_url'           => get_edit_post_link( $post->ID, 'raw' ),
		);
	}

	public static function list_items( $input = null ) {
		if ( ! self::available() ) {
			return self::unavailable();
		}
		$input  = is_array( $input ) ? $input : array();
		$status = isset( $input['status'] ) && 'any' !== $input['status'] ? array( sanitize_key( $input['status'] ) ) : array( 'publish', 'future', 'draft', 'pending', 'private' );
		$args   = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => $status,
			'posts_per_page' => isset( $input['limit'] ) ? max( 1, min( 100, (int) $input['limit'] ) ) : 50,
			'offset'         => isset( $input['offset'] ) ? max( 0, (int) $input['offset'] ) : 0,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
		);
		if ( ! empty( $input['search'] ) ) {
			$args['s'] = sanitize_text_field( $input['search'] );
		}
		if ( ! empty( $input['category'] ) ) {
			$term = self::find_category( $input['category'] );
			if ( ! $term ) {
				return new WP_Error( 'wpzoom_portfolio_no_category', __( 'No portfolio category matches "category". See wpzoom-portfolio/list-categories.', 'wpzoom-portfolio' ) );
			}
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => self::TAXONOMY,
					'field'    => 'term_id',
					'terms'    => $term->term_id,
				),
			);
		}
		$q     = new WP_Query( $args );
		$items = array();
		foreach ( $q->posts as $post ) {
			// Unpublished items of other people only for users who may edit them.
			if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$items[] = self::summary( $post );
		}
		return array(
			'total' => (int) $q->found_posts,
			'items' => $items,
		);
	}

	public static function list_categories( $input = null ) {
		if ( ! self::available() ) {
			return self::unavailable();
		}
		$input = is_array( $input ) ? $input : array();
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => ! empty( $input['hide_empty'] ),
			)
		);
		if ( is_wp_error( $terms ) ) {
			return $terms;
		}
		$out = array();
		foreach ( $terms as $term ) {
			$link  = get_term_link( $term );
			$out[] = array(
				'id'          => $term->term_id,
				'name'        => $term->name,
				'slug'        => $term->slug,
				'parent'      => $term->parent,
				'description' => $term->description,
				'count'       => $term->count,
				'link'        => is_wp_error( $link ) ? '' : $link,
			);
		}
		return array( 'categories' => $out );
	}

	public static function get_item( $input = null ) {
		if ( ! self::available() ) {
			return self::unavailable();
		}
		$post = get_post( self::item_id( $input ) );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'wpzoom_portfolio_not_found', __( 'Portfolio item not found.', 'wpzoom-portfolio' ), array( 'status' => 404 ) );
		}
		$out            = self::summary( $post );
		$out['excerpt'] = $post->post_excerpt;
		$out['content'] = $post->post_content;
		$thumb          = get_post_thumbnail_id( $post );
		if ( $thumb ) {
			$out['featured_image'] = array(
				'id'  => (int) $thumb,
				'url' => (string) wp_get_attachment_image_url( $thumb, 'full' ),
				'alt' => (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ),
			);
		}
		$video = (string) get_post_meta( $post->ID, '_wpzb_portfolio_video_url', true );
		if ( '' !== $video ) {
			$out['video'] = array(
				'type' => (string) get_post_meta( $post->ID, '_wpzb_portfolio_video_type', true ),
				'url'  => $video,
			);
		}
		return $out;
	}

	public static function set_item_categories( $input = null ) {
		if ( ! self::available() ) {
			return self::unavailable();
		}
		$input = is_array( $input ) ? $input : array();
		$post  = get_post( self::item_id( $input ) );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'wpzoom_portfolio_not_found', __( 'Portfolio item not found.', 'wpzoom-portfolio' ), array( 'status' => 404 ) );
		}
		$mode     = isset( $input['mode'] ) && in_array( $input['mode'], array( 'add', 'remove' ), true ) ? $input['mode'] : 'replace';
		$create   = ! empty( $input['create_missing'] ) && 'remove' !== $mode;
		$taxonomy = get_taxonomy( self::TAXONOMY );
		$ids      = array();
		$created  = array();
		$missing  = array();
		$to_make  = array();
		// First resolve every category, so nothing is created when the call is going to be refused.
		foreach ( isset( $input['categories'] ) ? (array) $input['categories'] : array() as $ref ) {
			$term = self::find_category( $ref );
			if ( $term ) {
				$ids[] = (int) $term->term_id;
				continue;
			}
			$name = sanitize_text_field( (string) $ref );
			if ( '' === $name ) {
				continue;
			}
			if ( ! $create || ctype_digit( $name ) ) {
				$missing[] = $name;
				continue;
			}
			$to_make[] = $name;
		}
		if ( $missing ) {
			return new WP_Error(
				'wpzoom_portfolio_no_category',
				sprintf( /* translators: %s: category names, comma-separated */ __( 'These categories do not exist: %s. Send create_missing true to create them, or use wpzoom-portfolio/list-categories.', 'wpzoom-portfolio' ), implode( ', ', $missing ) )
			);
		}
		if ( $to_make && ( ! current_user_can( $taxonomy->cap->manage_terms ) || ! current_user_can( $taxonomy->cap->edit_terms ) ) ) {
			return new WP_Error( 'wpzoom_portfolio_cannot_create', sprintf( /* translators: %s: category names, comma-separated */ __( 'These categories do not exist and you are not allowed to create categories: %s.', 'wpzoom-portfolio' ), implode( ', ', $to_make ) ), array( 'status' => 403 ) );
		}
		// Then create the new ones.
		foreach ( array_unique( $to_make ) as $name ) {
			$new = wp_insert_term( $name, self::TAXONOMY );
			if ( is_wp_error( $new ) ) {
				return $new;
			}
			$ids[]     = (int) $new['term_id'];
			$created[] = $name;
		}
		if ( ! $ids ) {
			return new WP_Error( 'wpzoom_portfolio_no_category', __( 'Send at least one category.', 'wpzoom-portfolio' ) );
		}
		$before = self::item_categories( $post->ID );
		if ( 'remove' === $mode ) {
			$result = wp_remove_object_terms( $post->ID, $ids, self::TAXONOMY );
		} else {
			$result = wp_set_object_terms( $post->ID, $ids, self::TAXONOMY, 'add' === $mode );
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		clean_post_cache( $post->ID );
		return array(
			'id'       => $post->ID,
			'title'    => get_the_title( $post ),
			'before'   => $before,
			'after'    => self::item_categories( $post->ID ),
			'created'  => $created,
			'edit_url' => get_edit_post_link( $post->ID, 'raw' ),
		);
	}
}

WPZOOM_Portfolio_Abilities::init();
