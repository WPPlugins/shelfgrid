<?php
/**
 * Starter sliders, registered as block patterns (Patterns tab of the inserter,
 * category "ShelfGrid Slider") and used as the default content of a new slider.
 * Original designs; layer timing shows off the animation sequence.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Patterns {

	const CATEGORY = 'shelfgrid-prime-slider';

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ], 20 );
		add_filter( 'default_content', [ __CLASS__, 'default_content' ], 10, 2 );
	}

	public static function register() {
		if ( ! function_exists( 'register_block_pattern' ) ) {
			return;
		}
		register_block_pattern_category( self::CATEGORY, [ 'label' => 'ShelfGrid Slider' ] );
		foreach ( self::all() as $slug => $p ) {
			register_block_pattern(
				'shelfgrid-prime-slider/' . $slug,
				[
					'title'       => $p['title'],
					'description' => $p['description'],
					'categories'  => [ self::CATEGORY ],
					'keywords'    => [ 'slider', 'hero', 'carousel', 'prime' ],
					'blockTypes'  => [ 'shelfgrid/prime-slider' ],
					'content'     => $p['content'],
				]
			);
		}
	}

	/**
	 * A new slider starts as the "Aurora" hero.
	 *
	 * @param string   $content Default content.
	 * @param \WP_Post $post    Post.
	 * @return string
	 */
	public static function default_content( $content, $post ) {
		if ( $post && Post_Type::NAME === $post->post_type && '' === $content ) {
			return self::all()['aurora']['content'];
		}
		return $content;
	}

	/* ------------------------------------------------------------------ */
	/* Tiny serializer                                                     */
	/* ------------------------------------------------------------------ */

	private static function block( $name, array $attrs = [], $inner = '' ) {
		if ( 0 === strpos( $name, 'shelfgrid/' ) && empty( $attrs['_id'] ) ) {
			// Fresh instance ids per request: saved content keeps them, so the static CSS
			// file and the render agree on {{WRAPPER}}, and two sliders never share one.
			$attrs = [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ) ] + $attrs;
		}
		$json = $attrs ? ' ' . serialize_block_attributes( $attrs ) : '';
		$name = 0 === strpos( $name, 'core/' ) ? substr( $name, 5 ) : $name;
		if ( '' === $inner ) {
			return "<!-- wp:{$name}{$json} /-->\n";
		}
		return "<!-- wp:{$name}{$json} -->\n{$inner}\n<!-- /wp:{$name} -->\n";
	}

	private static function layer( $anim, $delay, $duration = 900, array $extra = [] ) {
		return [ 'shelfgridLayer' => array_merge( [ 'anim' => $anim, 'delay' => $delay, 'duration' => $duration ], $extra ) ];
	}

	/** @var bool A line() call puts an accent line on the next heading. */
	private static $line_next = false;

	/**
	 * Slider Heading layer. Class names map to the block's Style presets.
	 */
	private static function heading( $text, $level, $class, array $layer = [] ) {
		$preset = [ 'shelfgrid-sl-title' => 'title', 'shelfgrid-sl-title--xl' => 'display' ][ $class ] ?? 'subtitle';
		$attrs  = [
			'title'  => str_replace( [ '<span class="shelfgrid-sl-accent">', '</span>' ], [ '<em>', '</em>' ], $text ),
			'preset' => $preset,
			'tag'    => 'h' . (int) $level,
		];
		if ( self::$line_next ) {
			$attrs['accent_line'] = 'above';
			self::$line_next      = false;
		}
		return self::block( 'shelfgrid/ps-heading', array_merge( $attrs, $layer ) );
	}

	/**
	 * Kicker (Slider Heading, kicker preset) or Slider Text layer.
	 */
	private static function para( $text, $class, array $layer = [] ) {
		if ( 'shelfgrid-sl-kicker' === $class ) {
			return self::block( 'shelfgrid/ps-heading', array_merge( [ 'title' => $text, 'preset' => 'kicker', 'tag' => 'p' ], $layer ) );
		}
		return self::block( 'shelfgrid/ps-text', array_merge( [ 'text' => $text, 'size' => 'shelfgrid-sl-text' === $class ? 'lead' : 'body' ], $layer ) );
	}

	private static function line( array $layer = [] ) {
		self::$line_next = true;
		return '';
	}

	/**
	 * Slider Buttons layer: first button filled, the rest outline.
	 */
	private static function buttons( array $items, array $layer = [] ) {
		$rows = [];
		foreach ( $items as $i => $label ) {
			$rows[] = [
				'_id'     => substr( md5( wp_generate_uuid4() ), 0, 7 ),
				'text'    => $label,
				'link'    => [ 'url' => '#' ],
				'variant' => 0 === $i ? 'filled' : 'outline',
			];
		}
		return self::block( 'shelfgrid/ps-buttons', array_merge( [ 'buttons' => $rows ], $layer ) );
	}

	/**
	 * Slider Social layer pinned to the left edge, with the block's default icons.
	 */
	private static function social( array $attrs = [] ) {
		return self::block( 'shelfgrid/ps-social', array_merge( [ 'position' => 'left', 'caption' => 'Follow' ], $attrs ) );
	}

	/**
	 * Downloaded nature photo n (0-based, cycles through nature-1..3), used as
	 * the background of every photo starter. Empty media while not imported.
	 */
	private static function nature( $n ) {
		$media = get_option( 'shelfgrid_ps_framed_media', [] );
		$key   = 'nature-' . ( ( (int) $n % 3 ) + 1 ) . '.jpg';
		return is_array( $media ) && isset( $media[ $key ]['id'] ) ? [ 'id' => (int) $media[ $key ]['id'], 'url' => (string) $media[ $key ]['url'] ] : [ 'id' => 0, 'url' => '' ];
	}

	/** @var int Cycles the nature photos across the photo() calls. */
	private static $photo_n = 0;

	/**
	 * Slide background: the next downloaded nature photo (cover), with the
	 * old gradient's colour as the fallback while the photo is missing.
	 */
	private static function photo( $fallback ) {
		return [
			'bg_background' => 'classic',
			'bg_color'      => $fallback,
			'bg_image'      => self::nature( self::$photo_n++ ),
			'bg_size'       => 'cover',
			'bg_position'   => 'center center',
		];
	}

	/** Flat overlay that keeps text readable over a photo. */
	private static function shade( $opacity = 0.4, $color = '#000000' ) {
		return [
			'overlay_background' => 'classic',
			'overlay_color'      => $color,
			'overlay_opacity'    => [ 'unit' => 'px', 'size' => $opacity ],
		];
	}

	private static function slide( $title, array $attrs, $inner ) {
		return self::block( 'shelfgrid/prime-slide', array_merge( [ 'title' => $title ], $attrs ), $inner );
	}

	private static function gradient( $a, $b, $angle = 135 ) {
		return [
			'bg_background'     => 'gradient',
			'bg_color'          => $a,
			'bg_color_b'        => $b,
			'bg_gradient_angle' => [ 'unit' => 'deg', 'size' => $angle ],
		];
	}

	private static function glow( $color, $pos = 'top right' ) {
		return [
			'overlay_background'        => 'gradient',
			'overlay_gradient_type'     => 'radial',
			'overlay_gradient_position' => $pos,
			'overlay_color'             => $color,
			'overlay_color_b'           => 'rgba(0,0,0,0)',
			'overlay_color_b_stop'      => [ 'unit' => '%', 'size' => 60 ],
			'overlay_opacity'           => [ 'unit' => 'px', 'size' => 0.9 ],
		];
	}

	/* ------------------------------------------------------------------ */
	/* Patterns                                                            */
	/* ------------------------------------------------------------------ */

	/** @return array[] slug => [ title, description, content ] */
	public static function all() {
		static $all = null;
		if ( null !== $all ) {
			return $all;
		}
		$all = [];

		/* Aurora: centred hero, fade, dots + progress ----------------- */
		$s  = self::slide(
			'Launch',
			self::photo( '#2a1a5e' ) + self::shade() + [ 'accent_color' => '#ffb547', 'ken_burns' => 'zoom-in' ],
			self::para( 'New season · 2026', 'shelfgrid-sl-kicker', self::layer( 'fade-down', 150, 700 ) )
			. self::heading( 'Ideas that <span class="shelfgrid-sl-accent">move</span> people', 1, 'shelfgrid-sl-title', self::layer( 'fade-up', 350, 1000, [ 'split' => 'words', 'stagger' => 70 ] ) )
			. self::para( 'Build bold hero sliders from ordinary blocks. Every heading, paragraph and button is a layer with its own entrance.', 'shelfgrid-sl-text', self::layer( 'fade-up', 900, 900 ) )
			. self::buttons( [ 'Get started', 'See examples' ], self::layer( 'zoom-in', 1200, 800 ) )
		);
		$s .= self::slide(
			'Craft',
			self::photo( '#0b4d46' ) + self::shade() + [ 'accent_color' => '#2ee6ba', 'ken_burns' => 'pan-left' ],
			self::para( 'Layer sequence', 'shelfgrid-sl-kicker', self::layer( 'reveal-left', 150, 700 ) )
			. self::heading( 'Time every layer to the millisecond', 2, 'shelfgrid-sl-title', self::layer( 'blur-in', 350, 1100 ) )
			. self::para( 'Pick an entrance, a delay and a duration per block, or let the slide auto-sequence them for you.', 'shelfgrid-sl-text', self::layer( 'fade-up', 900, 900 ) )
			. self::buttons( [ 'Start building' ], self::layer( 'fade-up', 1150, 800 ) )
		);
		$s .= self::slide(
			'Scale',
			self::photo( '#7a1f2b' ) + self::shade() + [ 'accent_color' => '#ff9a6b', 'ken_burns' => 'zoom-out' ],
			self::para( 'Splide inside', 'shelfgrid-sl-kicker', self::layer( 'fade', 150, 700 ) )
			. self::heading( 'Fast, accessible, swipe-ready', 2, 'shelfgrid-sl-title', self::layer( 'flip-x', 300, 1000 ) )
			. self::para( 'Keyboard, touch and screen-reader friendly. Fade, slide, loop or vertical, with arrows, dots, numbers or a fraction counter.', 'shelfgrid-sl-text', self::layer( 'fade-up', 850, 900 ) )
			. self::buttons( [ 'Read the docs', 'Contact us' ], self::layer( 'bounce-in', 1150, 900 ) )
		);
		$all['aurora'] = [
			'title'       => 'ShelfGrid Slider: Aurora (centred hero)',
			'description' => 'Full-width hero, fade transition, centred layers, dots and progress bar.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[ 'align' => 'full', 'transition' => 'fade', 'pagination' => 'lines', 'arrows_position' => 'sides', 'auto_anim' => '', 'height' => [ 'size' => 680, 'unit' => 'px' ] ],
				$s
			),
		];

		/* Meridian: split left, fraction, bottom arrows ---------------- */
		$left = [ 'content_h' => 'flex-start', 'text_align' => 'left', 'content_width' => [ 'size' => 620, 'unit' => 'px' ] ];
		$s    = self::slide(
			'Strategy',
			self::photo( '#e6dccb' ) + self::shade( 0.7, '#ffffff' ) + $left + [ 'text_color' => '#1b1b1f', 'accent_color' => '#c2410c' ],
			self::para( '01 — Strategy', 'shelfgrid-sl-kicker', self::layer( 'fade-right', 100, 800 ) )
			. self::line( self::layer( 'reveal-left', 250, 700 ) )
			. self::heading( 'Design that earns attention', 1, 'shelfgrid-sl-title', self::layer( 'mask-up', 400, 1000 ) )
			. self::para( 'A split layout with the copy on the left and room for imagery on the right. Swap the background for a photo in the slide settings.', 'shelfgrid-sl-text', self::layer( 'fade-right', 850, 900 ) )
			. self::buttons( [ 'Book a call', 'Our work' ], self::layer( 'fade-right', 1100, 800 ) )
		);
		$s   .= self::slide(
			'Product',
			self::photo( '#d3deec' ) + self::shade( 0.7, '#ffffff' ) + $left + [ 'text_color' => '#0f1b2d', 'accent_color' => '#2563eb' ],
			self::para( '02 — Product', 'shelfgrid-sl-kicker', self::layer( 'fade-right', 100, 800 ) )
			. self::line( self::layer( 'reveal-left', 250, 700 ) )
			. self::heading( 'Ship faster with a steady system', 2, 'shelfgrid-sl-title', self::layer( 'mask-up', 400, 1000 ) )
			. self::para( 'Reusable slides, consistent motion and one place to edit: the Sliders menu.', 'shelfgrid-sl-text', self::layer( 'fade-right', 850, 900 ) )
			. self::buttons( [ 'Explore' ], self::layer( 'fade-right', 1100, 800 ) )
		);
		$s   .= self::slide(
			'Growth',
			self::photo( '#d6e3cf' ) + self::shade( 0.7, '#ffffff' ) + $left + [ 'text_color' => '#14251a', 'accent_color' => '#15803d' ],
			self::para( '03 — Growth', 'shelfgrid-sl-kicker', self::layer( 'fade-right', 100, 800 ) )
			. self::line( self::layer( 'reveal-left', 250, 700 ) )
			. self::heading( 'Measure, learn, repeat', 2, 'shelfgrid-sl-title', self::layer( 'mask-up', 400, 1000 ) )
			. self::para( 'Every slide keeps its own colours, so a slider can walk through a story chapter by chapter.', 'shelfgrid-sl-text', self::layer( 'fade-right', 850, 900 ) )
			. self::buttons( [ 'Get in touch' ], self::layer( 'fade-right', 1100, 800 ) )
		);
		$all['meridian'] = [
			'title'       => 'ShelfGrid Slider: Meridian (split, light)',
			'description' => 'Light split layout, copy on the left, slide transition, fraction counter and bottom arrows.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'               => 'full',
					'transition'          => 'slide',
					'speed'               => 1000,
					'pagination'          => 'fraction',
					'pagination_position' => 'bottom-right',
					'arrows_position'     => 'bottom-left',
					'arrow_shape'         => 'rounded',
					'arrow_color'         => '#1b1b1f',
					'arrow_border'        => 'rgba(0,0,0,0.25)',
					'arrow_bg'            => 'rgba(255,255,255,0.6)',
					'dot_color'           => 'rgba(0,0,0,0.4)',
					'dot_active'          => '#1b1b1f',
					'progress_color'      => '#1b1b1f',
					'progress_track'      => 'rgba(0,0,0,0.08)',
					'auto_anim'           => '',
					'height'              => [ 'size' => 620, 'unit' => 'px' ],
				],
				$s
			),
		];

		/* Monolith: big type, vertical numbers ------------------------- */
		$bl = [ 'content_h' => 'flex-start', 'content_v' => 'flex-end', 'text_align' => 'left', 'content_width' => [ 'size' => 1100, 'unit' => 'px' ], 'content_padding' => [ 'top' => 96, 'right' => 96, 'bottom' => 110, 'left' => 96, 'unit' => 'px', 'isLinked' => false ] ];
		$s  = self::slide(
			'Monolith 1',
			self::photo( '#1f1f1f' ) + self::shade() + $bl + [ 'accent_color' => '#ffd600' ],
			self::para( 'Studio / 2026', 'shelfgrid-sl-kicker', self::layer( 'typewriter', 100, 1, [ 'stagger' => 45 ] ) )
			. self::heading( 'Make it bold', 1, 'shelfgrid-sl-title--xl', self::layer( 'fade-up', 600, 1100, [ 'split' => 'chars', 'stagger' => 35, 'distance' => 80 ] ) )
			. self::para( 'Oversized type, letter-by-letter entrances and nothing else in the way.', 'shelfgrid-sl-text', self::layer( 'fade', 1500, 900 ) )
		);
		$s .= self::slide(
			'Monolith 2',
			self::photo( '#1b2140' ) + self::shade() + $bl + [ 'accent_color' => '#00c8ff' ],
			self::para( 'Chapter two', 'shelfgrid-sl-kicker', self::layer( 'typewriter', 100, 1, [ 'stagger' => 45 ] ) )
			. self::heading( 'Say less', 2, 'shelfgrid-sl-title--xl', self::layer( 'fade-up', 600, 1100, [ 'split' => 'chars', 'stagger' => 35, 'distance' => 80 ] ) )
			. self::para( 'Use the slide\'s Layer Sequence panel to retime everything at once.', 'shelfgrid-sl-text', self::layer( 'fade', 1400, 900 ) )
		);
		$s .= self::slide(
			'Monolith 3',
			self::photo( '#3d1414' ) + self::shade() + $bl + [ 'accent_color' => '#ff5050' ],
			self::para( 'Chapter three', 'shelfgrid-sl-kicker', self::layer( 'typewriter', 100, 1, [ 'stagger' => 45 ] ) )
			. self::heading( 'Mean more', 2, 'shelfgrid-sl-title--xl', self::layer( 'fade-up', 600, 1100, [ 'split' => 'chars', 'stagger' => 35, 'distance' => 80 ] ) )
			. self::buttons( [ 'Start a project' ], self::layer( 'fade-up', 1400, 800 ) )
		);
		$all['monolith'] = [
			'title'       => 'ShelfGrid Slider: Monolith (big type)',
			'description' => 'Dark, oversized uppercase titles animated letter by letter, numbered pagination on the right.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'               => 'full',
					'transition'          => 'fade',
					'speed'               => 1200,
					'interval'            => 7000,
					'pagination'          => 'numbers',
					'pagination_position' => 'right',
					'arrows_position'     => 'bottom-right',
					'arrow_shape'         => 'plain',
					'progress_position'   => 'top',
					'auto_anim'           => '',
					'height'              => [ 'size' => 92, 'unit' => 'vh' ],
				],
				$s
			),
		];

		/* Cascade: vertical slider -------------------------------------- */
		$s = '';
		$colors = [ [ '#14213d', '#1d3461', 'rgba(252,163,17,0.35)', '#fca311', 'Plan' ], [ '#1b263b', '#415a77', 'rgba(224,225,221,0.3)', '#e0e1dd', 'Build' ], [ '#22223b', '#4a4e69', 'rgba(242,233,228,0.3)', '#f2e9e4', 'Launch' ] ];
		foreach ( $colors as $i => $c ) {
			$s .= self::slide(
				$c[4],
				self::photo( $c[1] ) + self::shade() + [ 'accent_color' => $c[3] ],
				self::para( 'Step ' . ( $i + 1 ) . ' of 3', 'shelfgrid-sl-kicker', self::layer( 'fade-down', 200, 700 ) )
				. self::heading( $c[4], 2, 'shelfgrid-sl-title', self::layer( 'zoom-in-up', 400, 1000 ) )
				. self::para( 'A vertical slider: scroll the mouse wheel or swipe up and down.', 'shelfgrid-sl-text', self::layer( 'fade-up', 800, 900 ) )
			);
		}
		$all['cascade'] = [
			'title'       => 'ShelfGrid Slider: Cascade (vertical)',
			'description' => 'Top-to-bottom slider with mouse-wheel support and vertical dots.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'               => 'full',
					'transition'          => 'slide',
					'direction'           => 'ttb',
					'wheel'               => 'yes',
					'pagination'          => 'dots',
					'pagination_position' => 'right',
					'arrows'              => '',
					'auto_anim'           => '',
					'height'              => [ 'size' => 600, 'unit' => 'px' ],
				],
				$s
			),
		];

		/* Mosaic: card carousel, auto-animated layers ------------------- */
		$s     = '';
		$cards = [
			[ '#ff6b6b', '#c44569', 'Strategy' ],
			[ '#4facfe', '#00c6fb', 'Design' ],
			[ '#43e97b', '#38a169', 'Engineering' ],
			[ '#f6d365', '#fda085', 'Growth' ],
			[ '#a18cd1', '#6f5bd6', 'Support' ],
		];
		foreach ( $cards as $c ) {
			$s .= self::slide(
				$c[2],
				self::photo( $c[1] ) + self::shade() + [ 'content_h' => 'flex-start', 'content_v' => 'flex-end', 'text_align' => 'left', 'content_padding' => [ 'top' => 32, 'right' => 32, 'bottom' => 32, 'left' => 32, 'unit' => 'px', 'isLinked' => true ], 'layer_gap' => [ 'size' => 10, 'unit' => 'px' ] ],
				self::heading( $c[2], 3, '', [] )
				. self::para( 'Cards use the slider\'s auto-animate setting: no per-layer timing needed.', '', [] )
			);
		}
		$all['mosaic'] = [
			'title'       => 'ShelfGrid Slider: Mosaic (card carousel)',
			'description' => 'Three cards per view on desktop, infinite loop, rounded cards, auto-animated layers.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'          => 'wide',
					'transition'     => 'loop',
					'per_page'       => 3,
					'per_page_tablet' => 2,
					'per_page_mobile' => 1,
					'gap'            => [ 'size' => 24, 'unit' => 'px' ],
					'speed'          => 700,
					'interval'       => 4000,
					'progress'       => '',
					'pagination'     => 'dots',
					'arrow_shape'    => 'circle',
					'arrow_bg'       => '#ffffff',
					'arrow_color'    => '#111111',
					'dot_color'      => 'rgba(0,0,0,0.25)',
					'dot_active'     => '#111111',
					'pag_offset'     => [ 'size' => -36, 'unit' => 'px' ],
					'radius'         => [ 'top' => 20, 'right' => 20, 'bottom' => 20, 'left' => 20, 'unit' => 'px', 'isLinked' => true ],
					'auto_anim'      => 'fade-up',
					'auto_start'     => 150,
					'auto_step'      => 120,
					'height'         => [ 'size' => 400, 'unit' => 'px' ],
					'_margin'        => [ 'top' => '', 'right' => '', 'bottom' => 48, 'left' => '', 'unit' => 'px', 'isLinked' => false ],
				],
				$s
			),
		];

		/* Summit: frame zoom + parallax + pinned social ---------------- */
		$s      = '';
		$scenes = [
			[ '#16302b', '#3b6e5a', 'rgba(214, 233, 160, 0.35)', '#d6e9a0', 'Nature', 'Masterpiece', 'An awe-inspiring view of towering peaks above calm green valleys.', 'Explore the trail' ],
			[ '#1d2a44', '#4b5d8a', 'rgba(255, 196, 140, 0.35)', '#ffc48c', 'Height', 'Mountains', 'Foothills, glaciers and the quiet of untouched summits at dawn.', 'Plan a journey' ],
			[ '#2e1f2f', '#6d3b58', 'rgba(255, 170, 200, 0.32)', '#ffaac8', 'Wild', 'Horizons', 'Every ridge opens a new view. Take the long way round.', 'See the routes' ],
		];
		$enter  = function ( $delay ) {
			return self::layer( 'fade-left', $delay, 1200, [ 'distance' => 300 ] );
		};
		// Navigation bar, fixed over the slider (Advanced › Position › Fixed Over Slider):
		// arrows left, numbers centre, social right. It lives in the first slide only.
		$px  = function ( $v ) {
			return [ 'size' => $v, 'unit' => 'px' ];
		};
		$bar = self::block( 'shelfgrid/ps-nav-arrows', array_merge( [ '_position' => 'absolute', '_pos_left' => $px( 40 ), '_pos_bottom' => $px( 36 ), '_ps_fixed' => 'yes', 'size' => $px( 46 ), 'gap' => $px( 12 ) ], self::layer( 'fade-up', 1000, 800 ) ) )
			. self::block( 'shelfgrid/ps-nav-pagination', array_merge( [ 'style' => 'counter', '_position' => 'absolute', '_pos_left' => [ 'size' => 50, 'unit' => '%' ], '_pos_bottom' => $px( 48 ), '_pos_center' => 'x', '_ps_fixed' => 'yes' ], self::layer( 'fade-up', 1100, 800 ) ) )
			. self::social( array_merge( [ 'position' => 'flow', 'caption' => 'Follow Us', 'tooltips' => '', '_position' => 'absolute', '_pos_right' => $px( 40 ), '_pos_bottom' => $px( 50 ), '_ps_fixed' => 'yes' ], self::layer( 'fade-up', 1200, 800 ) ) );
		foreach ( $scenes as $i => $c ) {
			$s .= self::slide(
				$c[5],
				self::photo( $c[1] ) + self::shade() + [ 'accent_color' => $c[3], 'content_width' => [ 'size' => 1100, 'unit' => 'px' ] ],
				( 0 === $i ? $bar : '' )
				. self::block( 'shelfgrid/ps-heading', array_merge( [ 'title' => $c[4], 'preset' => 'kicker', 'tag' => 'p', 'typography_font_size' => [ 'size' => 18, 'unit' => 'px' ], 'typography_letter_spacing' => [ 'size' => 8, 'unit' => 'px' ] ], $enter( 100 ) ) )
				. self::block( 'shelfgrid/ps-heading', array_merge( [ 'title' => $c[5], 'preset' => 'display', 'tag' => 'h2', 'typography_font_size' => [ 'size' => 76, 'unit' => 'px' ], 'typography_font_size_tablet' => [ 'size' => 56, 'unit' => 'px' ], 'typography_font_size_mobile' => [ 'size' => 34, 'unit' => 'px' ], 'typography_letter_spacing' => [ 'size' => 8, 'unit' => 'px' ], 'typography_letter_spacing_mobile' => [ 'size' => 3, 'unit' => 'px' ] ], $enter( 200 ) ) )
				. self::block( 'shelfgrid/ps-text', array_merge( [ 'text' => $c[6], 'size' => 'lead' ], $enter( 300 ) ) )
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'       => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => $c[7], 'link' => [ 'url' => '#' ], 'variant' => 'outline' ] ],
							'radius'        => [ 'size' => 0, 'unit' => 'px' ],
							'outline_color' => $c[3],
						],
						$enter( 400 )
					)
				)
			);
		}
		$all['summit'] = [
			'title'       => 'ShelfGrid Slider: Summit (frame zoom)',
			'description' => 'Frame zoom transition with background parallax, and a fixed bar: Slider Arrows left, Slider Pagination numbers centre, Slider Social right.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'               => 'full',
					'transition'          => 'slide',
					'speed'               => 700,
					'easing'              => 'cubic-bezier(0.22, 1, 0.36, 1)',
					'interval'            => 6000,
					'effect'              => 'frame',
					'effect_duration'     => 350,
					'effect_color'        => '#0f1a17',
					'bg_parallax'         => 'yes',
					'pagination'          => '', // Slider Pagination block instead.
					'arrows'              => '', // Slider Arrows block instead.
					'progress'            => '',
					'auto_anim'           => '',
					'height'              => [ 'size' => 640, 'unit' => 'px' ],
				],
				$s
			),
		];

		/* Panorama: curved 3D carousel ---------------------------------- */
		$s     = '';
		$cards = [
			[ '#c8a98a', '#7b5a43', 'Linen', 'Summer edit' ],
			[ '#e6d8c6', '#a8896b', 'Ivory', 'Evening' ],
			[ '#2b2b2b', '#5a5049', 'Noir', 'Signature' ],
			[ '#b9a089', '#5f4a3b', 'Sand', 'Resort' ],
			[ '#d9c3a5', '#8e7254', 'Dune', 'Tailoring' ],
			[ '#3a332e', '#7a6656', 'Umber', 'Atelier' ],
			[ '#cbb59c', '#6d5644', 'Oat', 'Weekend' ],
			[ '#e9dfd2', '#b39b80', 'Cream', 'Essentials' ],
		];
		foreach ( $cards as $c ) {
			$s .= self::slide(
				$c[2],
				self::photo( $c[1] ) + [
					'overlay_background'        => 'gradient',
					'overlay_color'             => 'rgba(0,0,0,0)',
					'overlay_color_b'           => 'rgba(0,0,0,0.55)',
					'overlay_color_stop'        => [ 'unit' => '%', 'size' => 45 ],
					'overlay_opacity'           => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'                 => 'flex-start',
					'content_v'                 => 'flex-end',
					'text_align'                => 'left',
					'content_padding'           => [ 'top' => 24, 'right' => 22, 'bottom' => 24, 'left' => 22, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_tablet'    => [ 'top' => 20, 'right' => 18, 'bottom' => 20, 'left' => 18, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_mobile'    => [ 'top' => 16, 'right' => 14, 'bottom' => 16, 'left' => 14, 'unit' => 'px', 'isLinked' => false ],
					'layer_gap'                 => [ 'size' => 4, 'unit' => 'px' ],
					'accent_color'              => '#f1e4d3',
				],
				self::block( 'shelfgrid/ps-heading', array_merge( [ 'title' => $c[3], 'preset' => 'kicker', 'tag' => 'p', 'typography_font_size' => [ 'size' => 11, 'unit' => 'px' ] ], self::layer( 'fade-up', 150, 700, [ 'distance' => 20 ] ) ) )
				. self::block( 'shelfgrid/ps-heading', array_merge( [ 'title' => $c[2], 'preset' => 'subtitle', 'tag' => 'h3' ], self::layer( 'fade-up', 250, 800, [ 'distance' => 24 ] ) ) )
			);
		}
		$all['panorama'] = [
			'title'       => 'ShelfGrid Slider: Panorama (curved 3D carousel)',
			'description' => 'Cards bent around a cylinder: 4 per view on desktop, centred infinite loop, swipe to spin.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'transition'      => 'loop',
					'carousel_3d'     => 'panorama',
					'per_page'        => 4,
					'per_page_tablet' => 3,
					'per_page_mobile' => 2,
					'gap'             => [ 'size' => 0, 'unit' => 'px' ],
					'speed'           => 600,
					'easing'          => 'cubic-bezier(0.22, 1, 0.36, 1)',
					'interval'        => 3500,
					'progress'        => '',
					'arrows'          => '',
					'pagination'      => 'dots',
					'pag_offset'      => [ 'size' => -42, 'unit' => 'px' ],
					'dot_size'        => [ 'size' => 8, 'unit' => 'px' ],
					'dot_color'       => 'rgba(255,255,255,0.55)',
					'dot_active'      => '#ffffff',
					'radius'          => [ 'top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8, 'unit' => 'px', 'isLinked' => true ],
					'auto_anim'       => '',
					// Card heights of the ShelfGrid Slider Panorama demo (it boxes the slider at 1474px).
					'height'          => [ 'size' => 378, 'unit' => 'px' ],
					'height_tablet'   => [ 'size' => 308, 'unit' => 'px' ],
					'height_mobile'   => [ 'size' => 260, 'unit' => 'px' ],
					// The frosted panel around it: 1592px box = 1474px slider + 59px sides.
					'_width'                  => [ 'size' => 1592, 'unit' => 'px' ],
					'_padding'                => [ 'top' => 56, 'right' => 59, 'bottom' => 72, 'left' => 59, 'unit' => 'px', 'isLinked' => false ],
					'_padding_mobile'         => [ 'top' => 32, 'right' => 14, 'bottom' => 56, 'left' => 14, 'unit' => 'px', 'isLinked' => false ],
					'_margin'                 => [ 'top' => 32, 'right' => '', 'bottom' => 48, 'left' => '', 'unit' => 'px', 'isLinked' => false ],
					'_background_background'  => 'gradient',
					'_background_color'       => '#cdbfae',
					'_background_color_b'     => '#a89582',
					'_background_gradient_angle' => [ 'size' => 160, 'unit' => 'deg' ],
					'_border_radius'          => [ 'top' => 24, 'right' => 24, 'bottom' => 24, 'left' => 24, 'unit' => 'px', 'isLinked' => true ],
					'_custom_css'             => 'selector { margin-left: auto; margin-right: auto; }',
				],
				$s
			),
		];

		/* Fiestar: centred 5-up carousel, active card grows ------------- */
		$s     = '';
		$px    = function ( $v ) {
			return [ 'size' => $v, 'unit' => 'px' ];
		};
		$ease  = 'cubic-bezier(0.65, 0, 0.35, 1)';
		$items = [
			[ '#3b3b3f', '#121214', 'Folio', 'The Glow Of Elegance' ],
			[ '#4a4a4f', '#18181b', 'Portrait', 'The Beauty Of Contrast' ],
			[ '#2e2e33', '#0e0e10', 'Studio', 'Shadows And Silk' ],
			[ '#55555a', '#1c1c1f', 'Folio', 'Quiet Confidence' ],
			[ '#36363b', '#111113', 'Editorial', 'A Study In Monochrome' ],
			[ '#44444a', '#151517', 'Portrait', 'Light Finds Her' ],
			[ '#3f3f44', '#131315', 'Studio', 'Timeless Lines' ],
		];
		foreach ( $items as $c ) {
			$s .= self::slide(
				$c[3],
				self::photo( $c[1] ) + [
					// Red rising from the bottom, shown on the active card only.
					'overlay_background'     => 'gradient',
					'overlay_color'          => '#d90429',
					'overlay_color_stop'     => [ 'unit' => '%', 'size' => 0 ],
					'overlay_color_b'        => 'rgba(217,4,41,0)',
					'overlay_color_b_stop'   => [ 'unit' => '%', 'size' => 45 ],
					'overlay_gradient_angle' => [ 'unit' => 'deg', 'size' => 0 ],
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'              => 'center',
					'content_v'              => 'flex-end',
					'text_align'             => 'center',
					'content_padding'        => [ 'top' => 20, 'right' => 20, 'bottom' => 50, 'left' => 20, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_tablet' => [ 'top' => 20, 'right' => 20, 'bottom' => 30, 'left' => 20, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_mobile' => [ 'top' => 0, 'right' => 15, 'bottom' => 30, 'left' => 15, 'unit' => 'px', 'isLinked' => false ],
					'layer_gap'              => $px( 15 ),
					'accent_color'           => '#d90429',
					'text_color'             => '#edf2f4',
				],
				self::block( 'shelfgrid/ps-heading', array_merge( [ 'title' => $c[2], 'preset' => 'pill', 'tag' => 'p' ], self::layer( 'fade-up', 0, 500, [ 'distance' => 100, 'easing' => $ease ] ) ) )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $c[3],
							'preset'                      => 'none',
							'tag'                         => 'h3',
							'typography_font_family'      => 'Cormorant Garamond',
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 25 ),
							'typography_font_size_tablet' => $px( 20 ),
							'typography_font_size_mobile' => $px( 26 ),
							'typography_line_height'      => [ 'size' => 1.1, 'unit' => 'em' ],
							'color'                       => '#edf2f4',
						],
						self::layer( 'fade-up', 60, 500, [ 'distance' => 100, 'easing' => $ease ] )
					)
				)
			);
		}
		$all['fiestar'] = [
			'title'       => 'ShelfGrid Slider: Fiestar (centred cards, active grows)',
			'description' => 'Five cards per view, the centred one scales up and reveals its tag, title and red gradient; red arrows with a swipe hover.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'               => 'full',
					'transition'          => 'loop',
					'per_page'            => 5,
					'per_page_tablet'     => 3,
					'per_page_mobile'     => 1,
					'gap'                 => $px( 20 ),
					'focus_center'        => 'yes',
					'speed'               => 900,
					'easing'              => $ease,
					'interval'            => 5000,
					'progress'            => '',
					'pagination'          => '',
					'arrows'              => 'yes',
					'arrows_position'     => 'sides',
					'arrow_offset'        => [ 'size' => 8, 'unit' => '%' ],
					'arrow_offset_mobile' => [ 'size' => 2, 'unit' => '%' ],
					'arrow_shape'         => 'circle',
					'arrow_size'          => $px( 48 ),
					'arrow_icon_size'     => $px( 16 ),
					'arrow_color'         => '#ffffff',
					'arrow_bg'            => '#d90429',
					'arrow_border'        => 'rgba(0,0,0,0)',
					'arrow_color_hover'   => '#ffffff',
					'arrow_bg_hover'      => '#98001a',
					'arrow_hover_fx'      => 'swipe',
					'active_scale'        => 1.3,
					'active_scale_tablet' => 1.3,
					'active_scale_mobile' => 1,
					'inactive_style'      => 'hide',
					'auto_anim'           => '',
					'height'              => $px( 550 ),
					'height_tablet'       => $px( 420 ),
					'height_mobile'       => $px( 380 ),
					'radius'              => [ 'top' => 20, 'right' => 20, 'bottom' => 20, 'left' => 20, 'unit' => 'px', 'isLinked' => true ],
					'radius_mobile'       => [ 'top' => 5, 'right' => 5, 'bottom' => 5, 'left' => 5, 'unit' => 'px', 'isLinked' => true ],
					// Room above and below for the grown card, on a dark red backdrop.
					'_padding'            => [ 'top' => 84, 'right' => 0, 'bottom' => 84, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'_padding_tablet'     => [ 'top' => 62, 'right' => 0, 'bottom' => 62, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'_padding_mobile'     => [ 'top' => 30, 'right' => 0, 'bottom' => 30, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'_background_background'    => 'gradient',
					'_background_gradient_type' => 'radial',
					'_background_gradient_position' => 'center center',
					'_background_color'   => '#5c0a17',
					'_background_color_b' => '#120709',
					'_background_color_b_stop' => [ 'unit' => '%', 'size' => 75 ],
					// Cards boxed at 1280px (as in the demo), backdrop full width.
					'_custom_css'         => 'selector .shelfgrid-ps-splide { max-width: 1280px; margin-inline: auto; }',
				],
				$s
			),
		];

		/* Panorama Gallery: curve + caption panels (Panorama demo 02) ---- */
		$s     = '';
		$works = [
			[ '#1b2f6e', '#e8c547', 'Starry Night', 'Leo Hart Muse', 135 ],
			[ '#3e6b4a', '#c7d7a4', 'Water Lilies', 'Zara Flint Muse', 200 ],
			[ '#a3361f', '#f2b04a', 'Vibrant Vision', 'Nico Vale Drift', 160 ],
			[ '#3b7fbf', '#e9e2b8', 'Wheat Field', 'Aria Vale Stone', 180 ],
			[ '#1c1c1c', '#d9472b', 'Composition VIII', 'Mila Skye Noir', 120 ],
			[ '#5a3d7a', '#f0a7a0', 'Evening Bloom', 'Ivo Lark Reed', 150 ],
			[ '#204e4a', '#d9c28a', 'Quiet Harbour', 'Tess Moor Vale', 170 ],
			[ '#6b2b3a', '#f2d0a4', 'Golden Hour', 'Remy Ash Wilde', 140 ],
		];
		foreach ( $works as $w ) {
			$caption = self::block(
				'shelfgrid/container',
				[
					'content_width'     => 'full',
					'flex_direction'    => 'column',
					'flex_align_items'  => 'center',
					'flex_gap'          => [ 'row' => 4, 'column' => 4, 'unit' => 'px', 'isLinked' => true ],
					'padding'           => [ 'top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'unit' => 'px', 'isLinked' => true ],
					'background_background' => 'classic',
					'background_color'  => '#f4f0eb',
					'border_radius'     => [ 'top' => 0, 'right' => 0, 'bottom' => 4, 'left' => 4, 'unit' => 'px', 'isLinked' => false ],
				],
				self::block(
					'shelfgrid/ps-heading',
					[
						'title'                       => $w[2],
						'preset'                      => 'none',
						'tag'                         => 'h3',
						'color'                       => '#1a1a1a',
						'typography_font_family'      => 'Playfair Display',
						'typography_font_weight'      => '400',
						'typography_font_size'        => $px( 23 ),
						'typography_font_size_mobile' => $px( 15 ),
						'typography_line_height'      => [ 'size' => 1.2, 'unit' => 'em' ],
					]
				)
				. self::block(
					'shelfgrid/ps-text',
					[
						'text'                   => $w[3],
						'size'                   => 'body',
						'color'                  => '#908268',
						'typography_font_family' => 'Open Sans',
						'typography_font_size'   => $px( 16 ),
						'typography_font_size_mobile' => $px( 13 ),
						'typography_line_height' => [ 'size' => 1.2, 'unit' => 'em' ],
					]
				)
			);
			$s .= self::slide(
				$w[2],
				self::photo( $w[1] ) + self::shade() + [
					'content_h'       => 'center',
					'content_v'       => 'flex-end',
					'text_align'      => 'center',
					'content_width'   => [ 'size' => 100, 'unit' => '%' ],
					'content_padding' => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'content_padding_tablet' => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'content_padding_mobile' => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
				],
				$caption
			);
		}
		$all['panorama-gallery'] = [
			'title'       => 'ShelfGrid Slider: Panorama Gallery (curve + captions)',
			'description' => 'Full-width curved carousel; every card has a cream caption panel with a title and a subtitle.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'           => 'full',
					'transition'      => 'loop',
					'carousel_3d'     => 'panorama',
					'per_page'        => 4,
					'per_page_tablet' => 3,
					'per_page_mobile' => 2,
					'gap'             => $px( 0 ),
					'speed'           => 600,
					'easing'          => 'cubic-bezier(0.22, 1, 0.36, 1)',
					'autoplay'        => '',
					'arrows'          => '',
					'pagination'      => 'dots',
					'pag_offset'      => $px( -50 ),
					'dot_size'        => $px( 8 ),
					'dot_color'       => 'rgba(0,0,0,0.3)',
					'dot_active'      => '#000000',
					'radius'          => [ 'top' => 4, 'right' => 4, 'bottom' => 4, 'left' => 4, 'unit' => 'px', 'isLinked' => true ],
					'auto_anim'       => '',
					'height'          => $px( 376 ),
					'height_tablet'   => $px( 256 ),
					'height_mobile'   => $px( 251 ),
					'_padding'        => [ 'top' => 91, 'right' => 0, 'bottom' => 91, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'_padding_tablet' => [ 'top' => 27, 'right' => 0, 'bottom' => 60, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'_padding_mobile' => [ 'top' => 0, 'right' => 0, 'bottom' => 56, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'_background_background' => 'classic',
					'_background_color'      => '#e9e2d8',
					// Cards boxed at 1600px, as in the demo; backdrop full width.
					'_custom_css'            => 'selector .shelfgrid-ps-splide { max-width: 1600px; margin-inline: auto; }',
				],
				$s
			),
		];

		/* Avatar: Hero Grow Slider (container repeater) ------------------ */
		$s      = '';
		$ease2  = 'cubic-bezier(0.65, 0, 0.35, 1)';
		$places = [
			[ '#0f3b4c', '#f2c6a8', 'Ocean', 'Escape', 'Immerse yourself in paradise, a destination designed for relaxation and unforgettable moments.', 'Plan Your Escape' ],
			[ '#0b5563', '#9ee0e3', 'Paradise', 'Awaits', 'Experience the turquoise water, soft white sand and slow sunsets of the islands.', 'Plan Your Escape' ],
			[ '#173f5f', '#c9e4f2', 'Serene', 'Shores', 'Discover the quiet beaches where the only schedule is the tide.', 'Plan Your Escape' ],
			[ '#4a2c4f', '#f6b89a', 'Island', 'Glow', 'Golden evenings over the lagoon, from the deck of your own villa.', 'Plan Your Escape' ],
		];
		foreach ( $places as $p ) {
			$s .= self::block(
				'shelfgrid/ps-hero-item',
				[
					'title'      => $p[2] . ' ' . $p[3],
					'image'      => self::nature( self::$photo_n++ ),
					'fallback_a' => $p[0],
					'fallback_b' => $p[1],
				],
				self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $p[2] . ' ' . $p[3],
							'preset'                      => 'none',
							'tag'                         => 'h2',
							'typography_font_family'      => 'Proza Libre',
							'typography_font_weight'      => '600',
							'typography_font_size'        => $px( 58 ),
							'typography_font_size_tablet' => $px( 44 ),
							'typography_font_size_mobile' => $px( 30 ),
							'typography_line_height'      => [ 'size' => 1.1, 'unit' => 'em' ],
						],
						self::layer( 'reveal-up', 50, 500, [ 'split' => 'words', 'stagger' => 70, 'easing' => $ease2 ] )
					)
				)
				. self::block( 'shelfgrid/ps-text', array_merge( [ 'text' => $p[4], 'size' => 'lead', 'max_width' => $px( 420 ), 'typography_font_family' => 'Raleway' ], self::layer( 'mask-up', 350, 500, [ 'distance' => 18, 'easing' => $ease2 ] ) ) )
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'            => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => $p[5], 'link' => [ 'url' => '#' ], 'variant' => 'filled' ] ],
							'filled_bg'          => '#ffffff',
							'filled_color'       => '#111111',
							'filled_bg_hover'    => '#00e7ff',
							'filled_color_hover' => '#ffffff',
							'typography_font_family' => 'Raleway',
							'typography_font_size'   => $px( 16 ),
							'typography_font_weight' => '500',
						],
						self::layer( 'mask-up', 500, 500, [ 'distance' => 18, 'easing' => $ease2 ] )
					)
				)
			);
		}
		$all['avatar'] = [
			'title'       => 'ShelfGrid Slider: Avatar (Hero Grow Slider)',
			'description' => 'Full-frame hero; the next items wait as thumbnails and the chosen one grows into the frame. Each item is an image plus any blocks.',
			'content'     => self::block(
				'shelfgrid/ps-hero',
				[
					'align'       => 'wide',
					'height'      => $px( 700 ),
					'height_tablet' => $px( 580 ),
					'height_mobile' => $px( 480 ),
					'_margin'     => [ 'top' => 32, 'right' => '', 'bottom' => 48, 'left' => '', 'unit' => 'px', 'isLinked' => false ],
					'_custom_css' => 'selector { max-width: 1400px; margin-left: auto; margin-right: auto; } selector .shelfgrid-phs { box-shadow: 0 30px 80px rgba(0,0,0,.25); }',
				],
				$s
			),
		];

		/* Paranoia: Arch Slider (image in the repeater, content from blocks) */
		$s     = '';
		$group = function ( $inner ) use ( $px ) {
			return self::block(
				'shelfgrid/container',
				[
					'content_width'    => 'full',
					'flex_direction'   => 'column',
					'flex_align_items' => 'center',
					'flex_gap'         => [ 'row' => 14, 'column' => 14, 'unit' => 'px', 'isLinked' => true ],
					'padding'          => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
				],
				$inner
			);
		};
		$arrow = [ 'library' => 'bootstrap', 'value' => 'arrow-right', 'svg' => '<path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$looks = [
			[ '#f2b705', '#d98e04', 'Explore', 'Effortless', 'Celebrate timeless grace with a stunning off-shoulder dress, featuring bold puffed sleeves.' ],
			[ '#f28aa0', '#c2456a', 'Discover', 'Radiance', 'Soft tailoring and warm tones for evenings that ask for something special.' ],
			[ '#4cb8a8', '#1d6f6a', 'Embrace', 'Serenity', 'Light layers in cool shades, cut for long summer days by the sea.' ],
		];
		foreach ( $looks as $l ) {
			$s .= self::block(
				'shelfgrid/ps-arch-item',
				[
					'title'          => $l[3],
					'image'          => self::nature( self::$photo_n++ ),
					'fallback_a'     => $l[0],
					'fallback_b'     => $l[1],
					'padding'        => [ 'top' => 50, 'right' => 20, 'bottom' => 70, 'left' => 20, 'unit' => 'px', 'isLinked' => false ],
					'padding_mobile' => [ 'top' => 40, 'right' => 16, 'bottom' => 50, 'left' => 16, 'unit' => 'px', 'isLinked' => false ],
				],
				$group(
					self::block( 'shelfgrid/ps-heading', [ 'title' => $l[2], 'preset' => 'kicker', 'tag' => 'p', 'color' => '#dddddd', 'typography_font_size' => $px( 20 ), 'typography_font_size_mobile' => $px( 12 ), 'typography_letter_spacing' => $px( 10 ), 'typography_font_weight' => '500' ] )
					. self::block(
						'shelfgrid/ps-heading',
						[
							'title'                       => $l[3],
							'preset'                      => 'none',
							'tag'                         => 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Cinzel Decorative',
							'typography_font_size'        => $px( 130 ),
							'typography_font_size_tablet' => $px( 100 ),
							'typography_font_size_mobile' => $px( 36 ),
							'typography_line_height'      => [ 'size' => 1, 'unit' => 'em' ],
							'typography_text_transform'   => 'uppercase',
						]
					)
				)
				. $group(
					self::block( 'shelfgrid/ps-text', [ 'text' => $l[4], 'size' => 'body', 'color' => '#ffffff', 'max_width' => $px( 560 ), 'typography_font_size' => $px( 19 ), 'typography_font_size_mobile' => $px( 15 ) ] )
					. self::block(
						'shelfgrid/ps-buttons',
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Read More', 'link' => [ 'url' => '#' ], 'variant' => 'expand', 'icon' => $arrow, 'icon_after' => 'yes' ] ],
							'filled_bg'              => '#3779f2',
							'filled_color'           => '#ffffff',
							'typography_font_size'   => $px( 15 ),
							'typography_font_weight' => '600',
						]
					)
				)
			);
		}
		$all['paranoia'] = [
			'title'       => 'ShelfGrid Slider: Paranoia (Arch Slider)',
			'description' => 'Image in a central arch with prev / next pills; content built from blocks (kicker, big title, text, button).',
			'content'     => self::block(
				'shelfgrid/ps-arch',
				[
					'align'                         => 'full',
					'height'                        => $px( 700 ),
					'height_tablet'                 => $px( 580 ),
					'height_mobile'                 => $px( 480 ),
					'_background_background'        => 'gradient',
					'_background_gradient_type'     => 'radial',
					'_background_gradient_position' => 'center center',
					'_background_color'             => '#5a2a14',
					'_background_color_b'           => '#120806',
					'_background_color_b_stop'      => [ 'unit' => '%', 'size' => 80 ],
				],
				$s
			),
		];

		/* Omatic: coverflow image, text over the frame edges, Slider Arrows block */
		$s    = '';
		$pf   = 'Playfair Display';
		$fade = function ( $delay ) {
			return self::layer( 'fade-up', $delay, 300, [ 'distance' => 20, 'easing' => 'ease' ] );
		};
		$nav  = self::block(
			'shelfgrid/ps-nav-arrows',
			array_merge(
				[
					'direction'   => 'column',
					'next_first'  => 'yes',
					'shape'       => 'plain',
					'hover_fx'    => 'spin',
					'icon_size'   => $px( 16 ),
					'gap'         => $px( 20 ),
					'color'       => '#ffffff',
					'color_hover' => '#f0abfc',
					'_position'   => 'absolute',
					'_pos_right'  => $px( 0 ),
					'_pos_bottom' => $px( 0 ),
					'_ps_fixed'   => 'yes',
				],
				$fade( 900 )
			)
		);
		$looks = [
			[ '#55666a', '#b8a493', 'Embrace', 'Crimson', 'In Hues', 'Let your style speak volumes with this captivating red look.' ],
			[ '#4b5560', '#c9b8a6', 'Confidence', 'Grace', 'In Bloom', 'Unleash your power with this bold and graceful look.' ],
			[ '#5a4a55', '#d4b3a3', 'Turning', 'Elegance', 'In Motion', 'A masterpiece of fashion and colour, made to be noticed.' ],
		];
		foreach ( $looks as $i => $l ) {
			$s .= self::slide(
				$l[3] . ' ' . $l[4],
				self::photo( $l[1] ) + self::shade() + [
					'bg_inset_x'        => [ 'size' => 7.8, 'unit' => '%' ],
					'bg_inset_x_mobile' => [ 'size' => 6, 'unit' => '%' ],
					'content_h'         => 'flex-start',
					'content_v'         => 'center',
					'text_align'        => 'left',
					'content_width'     => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'content_padding_tablet' => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'content_padding_mobile' => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'layer_gap'         => $px( 10 ),
					'accent_color'      => '#f0abfc',
					'text_color'        => '#ffffff',
				],
				( 0 === $i ? $nav : '' )
				. self::block( 'shelfgrid/ps-heading', array_merge( [ 'title' => $l[2], 'preset' => 'none', 'tag' => 'p', 'accent_line' => 'after', 'color' => '#dadada', 'typography_font_family' => $pf, 'typography_font_size' => $px( 20 ), 'typography_font_size_mobile' => $px( 14 ) ], $fade( 500 ) ) )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => '<em>' . $l[3] . '</em> ' . $l[4],
							'preset'                      => 'none',
							'tag'                         => 'h2',
							'color'                       => '#ffffff',
							'highlight_color'             => '#f0abfc',
							'typography_font_family'      => $pf,
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 80 ),
							'typography_font_size_tablet' => $px( 72 ),
							'typography_font_size_mobile' => $px( 32 ),
							'typography_line_height'      => [ 'size' => 1.2, 'unit' => 'em' ],
						],
						$fade( 700 )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                        => $l[5],
							'size'                        => 'body',
							'line_above'                  => 'yes',
							'color'                       => '#ffffff',
							'typography_font_size'        => $px( 20 ),
							'typography_font_size_mobile' => $px( 14 ),
							'max_width'                   => $px( 400 ),
							'max_width_mobile'            => $px( 220 ),
							'_position'                   => 'absolute',
							'_pos_right'                  => $px( 0 ),
							'_pos_bottom'                 => $px( 90 ),
							'_pos_bottom_mobile'          => $px( 66 ),
						],
						$fade( 800 )
					)
				)
			);
		}
		$all['omatic'] = [
			'title'       => 'ShelfGrid Slider: Omatic (coverflow, text over the frame)',
			'description' => 'Inset image with a coverflow tilt; kicker and two-colour title over the left edge, text bottom right, stacked Slider Arrows block.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'                         => 'full',
					'transition'                    => 'loop',
					'carousel_3d'                   => 'coverflow',
					'per_page'                      => 1,
					'speed'                         => 900,
					'easing'                        => 'cubic-bezier(0.22, 1, 0.36, 1)',
					'interval'                      => 5000,
					'arrows'                        => '', // Slider Arrows block instead.
					'pagination'                    => '',
					'progress'                      => '',
					'inactive_style'                => 'hide',
					'auto_anim'                     => '',
					'height'                        => $px( 700 ),
					'height_tablet'                 => $px( 580 ),
					'height_mobile'                 => $px( 300 ),
					'_padding'                      => [ 'top' => 40, 'right' => 0, 'bottom' => 40, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'_background_background'        => 'gradient',
					'_background_gradient_type'     => 'radial',
					'_background_gradient_position' => 'center center',
					'_background_color'             => '#3a2633',
					'_background_color_b'           => '#0f161c',
					'_background_color_b_stop'      => [ 'unit' => '%', 'size' => 85 ],
					'_custom_css'                   => 'selector .shelfgrid-ps-splide { max-width: 1300px; margin-inline: auto; }',
				],
				$s
			),
		];

		/* Coral: Slider Thumb Nav (arrows + thumb + numbers) + square dots */
		$s     = '';
		$amber = '#f6b55e';
		$fix   = function ( array $a ) {
			return array_merge( [ '_position' => 'absolute', '_ps_fixed' => 'yes' ], $a );
		};
		$navs  = self::block(
			'shelfgrid/ps-nav-pagination',
			$fix( [
				'style'       => 'squares',
				'direction'   => 'column',
				'gap'         => [ 'size' => 18, 'unit' => 'px' ],
				'color'       => '#ffffff',
				'active'      => $amber,
				'_pos_left'   => [ 'size' => 7, 'unit' => '%' ],
				'_pos_top'    => [ 'size' => 50, 'unit' => '%' ],
				'_pos_center' => 'y',
			] )
		)
		. self::block(
			'shelfgrid/ps-nav-thumb',
			$fix( [
				'arrow_bg'          => $amber,
				'arrow_color'       => '#111111',
				'arrow_bg_hover'    => '#fe506c',
				'arrow_color_hover' => '#ffffff',
				'_pos_right'        => [ 'size' => 0, 'unit' => 'px' ],
				'_pos_top'          => [ 'size' => 50, 'unit' => '%' ],
				'_pos_center'       => 'y',
				'_hide_mobile'      => 'yes',
			] )
		);
		$places = [
			[ '#1d2b44', '#c2532f', 'Embracing', 'the Beauty of Places' ],
			[ '#16324a', '#4f8a83', 'Chasing', 'the Light of Dawn' ],
			[ '#2a1d3a', '#d08b3a', 'Finding', 'Calm in the Wild' ],
		];
		foreach ( $places as $i => $pl ) {
			$s .= self::slide(
				$pl[2] . ' ' . $pl[3],
				[
					'bg_background'          => 'classic',
					'bg_color'               => $pl[1],
					'bg_image'               => self::nature( $i ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'overlay_background'     => 'gradient',
					'overlay_color'          => 'rgba(0,0,0,0.55)',
					'overlay_color_b'        => 'rgba(0,0,0,0)',
					'overlay_color_b_stop'   => [ 'unit' => '%', 'size' => 70 ],
					'overlay_gradient_angle' => [ 'unit' => 'deg', 'size' => 90 ],
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'center',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 480, 'unit' => 'px' ],
					'content_padding'        => [ 'top' => 60, 'right' => 240, 'bottom' => 60, 'left' => 200, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_tablet' => [ 'top' => 60, 'right' => 200, 'bottom' => 60, 'left' => 110, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_mobile' => [ 'top' => 40, 'right' => 24, 'bottom' => 40, 'left' => 60, 'unit' => 'px', 'isLinked' => false ],
					'layer_gap'              => [ 'size' => 24, 'unit' => 'px' ],
					'accent_color'           => $amber,
					'text_color'             => '#ffffff',
				],
				( 0 === $i ? $navs : '' )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => '<em>' . $pl[2] . '</em> ' . $pl[3],
							'preset'                      => 'none',
							'tag'                         => 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Oswald',
							'typography_font_weight'      => '600',
							'typography_font_size'        => [ 'size' => 52, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 32, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 1.2, 'unit' => 'em' ],
						],
						self::layer( 'fade-up', 150, 700, [ 'distance' => 40 ] )
					)
				)
				. self::block( 'shelfgrid/ps-text', array_merge( [ 'text' => 'Phasellus justo lacus, mattis at elit eu, laoreet vestibulum mi. Fusce consectetur nec ligula non fermentum.', 'size' => 'small', 'color' => '#ffffff', 'max_width' => [ 'size' => 330, 'unit' => 'px' ], 'typography_font_family' => 'Raleway', 'typography_font_size' => [ 'size' => 15, 'unit' => 'px' ] ], self::layer( 'fade-up', 300, 700, [ 'distance' => 30 ] ) ) )
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                     => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Explore More', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => [ 'library' => 'bootstrap', 'value' => 'arrow-right', 'svg' => '<path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ], 'icon_after' => 'yes' ] ],
							'filled_bg'                   => $amber,
							'filled_color'                => '#111111',
							'filled_bg_hover'             => '#ffffff',
							'radius'                      => [ 'size' => 0, 'unit' => 'px' ],
							'padding'                     => [ 'top' => 18, 'right' => 26, 'bottom' => 18, 'left' => 26, 'unit' => 'px', 'isLinked' => false ],
							'typography_font_size'        => [ 'size' => 13, 'unit' => 'px' ],
							'typography_text_transform'   => 'uppercase',
							'typography_font_weight'      => '600',
						],
						self::layer( 'fade-up', 450, 700, [ 'distance' => 30 ] )
					)
				)
			);
		}
		$all['coral'] = [
			'title'       => 'ShelfGrid Slider: Coral (thumb nav + square dots)',
			'description' => 'Fade slider with a Slider Thumb Nav (counter, next-slide thumbnail, stacked arrows) on the right and square dots on the left.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'          => 'full',
					'transition'     => 'fade',
					'speed'          => 900,
					'interval'       => 6000,
					'arrows'         => '', // Slider Thumb Nav block instead.
					'pagination'     => '', // Slider Pagination (squares) instead.
					'progress'       => '',
					'auto_anim'      => '',
					'height'         => [ 'size' => 680, 'unit' => 'px' ],
					'height_tablet'  => [ 'size' => 580, 'unit' => 'px' ],
					'height_mobile'  => [ 'size' => 480, 'unit' => 'px' ],
					'_custom_css'    => 'selector { max-width: 1300px; margin-left: auto; margin-right: auto; }',
				],
				$s
			),
		];


		/* Sniper: image window on the right, sliding outlined title track, grid lines */
		$s    = '';
		$blue = '#a6d2ff';
		$fix  = function ( array $a ) {
			return array_merge( [ '_position' => 'absolute', '_ps_fixed' => 'yes' ], $a );
		};
		$navs = self::block(
			'shelfgrid/ps-nav-titles',
			$fix( [
				'per_view'                    => 3.5,
				'per_view_tablet'             => 2.5,
				'per_view_mobile'             => 1.5,
				'typography_font_family'      => 'Oswald',
				'typography_font_weight'      => '700',
				'typography_text_transform'   => 'uppercase',
				'typography_font_size'        => [ 'size' => 62, 'unit' => 'px' ],
				'typography_font_size_tablet' => [ 'size' => 44, 'unit' => 'px' ],
				'typography_font_size_mobile' => [ 'size' => 30, 'unit' => 'px' ],
				'typography_line_height'      => [ 'size' => 1.2, 'unit' => 'em' ],
				'hl_color'                    => '#93c98e',
				'hl_active'                   => $blue,
				'_pos_left'                   => [ 'size' => 0, 'unit' => 'px' ],
				'_pos_top'                    => [ 'size' => 50, 'unit' => '%' ],
				'_pos_center'                 => 'y',
				'_custom_css'                 => 'selector { width: 100% !important; }',
			] )
		)
		. self::block(
			'shelfgrid/ps-nav-arrows',
			$fix( [
				'shape'       => 'plain',
				'size'        => [ 'size' => 50, 'unit' => 'px' ],
				'icon_size'   => [ 'size' => 22, 'unit' => 'px' ],
				'gap'         => [ 'size' => 30, 'unit' => 'px' ],
				'color'       => $blue,
				'color_hover' => '#ffffff',
				'_pos_left'   => [ 'size' => 30, 'unit' => '%' ],
				'_pos_top'    => [ 'size' => 37, 'unit' => '%' ],
				'_pos_center' => 'x',
				'_hide_mobile' => 'yes',
			] )
		)
		. self::block(
			'shelfgrid/ps-nav-pagination',
			$fix( [
				'style'       => 'fraction-bar',
				'color'       => '#ffffff',
				'active'      => '#ffffff',
				'_pos_right'  => [ 'size' => 50, 'unit' => 'px' ],
				'_pos_bottom' => [ 'size' => 50, 'unit' => 'px' ],
			] )
		);
		$scenes = [
			[ 'Lady Blossom', '#3d5a3a', '#c9a77c', 160 ],
			[ 'Morning Yoga', '#24453f', '#9cc5a1', 135 ],
			[ 'Female Yoga', '#2d4a5c', '#8fb6c9', 120 ],
			[ 'Yoga Hills', '#36502f', '#d8c48a', 150 ],
			[ 'Lotus Lady', '#4a3b52', '#e0a6a0', 140 ],
		];
		foreach ( $scenes as $i => $sc ) {
			$s .= self::slide(
				$sc[0],
				[
					'bg_background'      => 'classic',
					'bg_color'           => $sc[2],
					'bg_image'           => self::nature( $i ),
					'bg_size'            => 'cover',
					'bg_position'        => 'center center',
					'overlay_background' => 'classic',
					'overlay_color'      => 'rgba(16,26,32,0.25)',
					'overlay_opacity'    => [ 'unit' => 'px', 'size' => 1 ],
				],
				0 === $i ? $navs : ''
			);
		}
		$all['sniper'] = [
			'title'       => 'ShelfGrid Slider: Sniper (title track + image window)',
			'description' => 'Images play in a window on the right with grid lines; a Slider Title Track of outlined titles glides across the whole slider, with arrows and a fraction + bar counter.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'                => 'full',
					'transition'           => 'loop',
					'speed'                => 900,
					'interval'             => 5000,
					'bg_parallax'          => 'yes',
					'bg_parallax_distance' => 300,
					'arrows'               => '', // Slider Arrows block instead.
					'pagination'           => '', // Slider Pagination (fraction + bar) instead.
					'progress'             => '',
					'auto_anim'            => '',
					'height'               => [ 'size' => 700, 'unit' => 'px' ],
					'height_tablet'        => [ 'size' => 560, 'unit' => 'px' ],
					'height_mobile'        => [ 'size' => 460, 'unit' => 'px' ],
					'window_start'         => [ 'size' => 30, 'unit' => '%' ],
					'window_start_tablet'  => [ 'size' => 20, 'unit' => '%' ],
					'window_start_mobile'  => [ 'size' => 0, 'unit' => '%' ],
					'frame_bg'             => '#1f2d35',
					'grid_lines'           => 4,
					'grid_color'           => 'rgba(166,210,255,0.26)',
				],
				$s
			),
		];


		/* Archin: full-screen inner-parallax slider (themescamp Archin "Architecture") */
		$s     = '';
		$fix   = function ( array $a ) {
			return array_merge( [ '_position' => 'absolute', '_ps_fixed' => 'yes' ], $a );
		};
		$bi    = function ( $name, $path ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$navs  = self::block(
			'shelfgrid/ps-nav-pagination',
			$fix( [
				'style'                  => 'fraction',
				'direction'              => 'column',
				'color'                  => '#ffffff',
				'active'                 => '#ffffff',
				'typography_font_family' => 'Inter',
				'typography_font_weight' => '400',
				'typography_font_size'   => [ 'size' => 30, 'unit' => 'px' ],
				'_pos_left'              => [ 'size' => 77, 'unit' => 'px' ],
				'_pos_bottom'            => [ 'size' => 120, 'unit' => 'px' ],
				'_hide_mobile'           => 'yes',
			] )
		)
		. self::block(
			'shelfgrid/ps-nav-arrows',
			$fix( [
				'shape'       => 'plain',
				'hover_fx'    => 'nudge',
				'prev_icon'   => $bi( 'chevron-left', '<path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0"/>' ),
				'next_icon'   => $bi( 'chevron-right', '<path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"/>' ),
				'size'        => [ 'size' => 44, 'unit' => 'px' ],
				'icon_size'   => [ 'size' => 30, 'unit' => 'px' ],
				'gap'         => [ 'size' => 34, 'unit' => 'px' ],
				'color'       => '#ffffff',
				'color_hover' => '#ffffff',
				'_pos_right'  => [ 'size' => 60, 'unit' => 'px' ],
				'_pos_bottom' => [ 'size' => 140, 'unit' => 'px' ],
			] )
		);
		$arrow_ur = $bi( 'arrow-up-right', '<path fill-rule="evenodd" d="M14 2.5a.5.5 0 0 0-.5-.5h-6a.5.5 0 0 0 0 1h4.793L2.146 13.146a.5.5 0 0 0 .708.708L13 3.707V8.5a.5.5 0 0 0 1 0z"/>' );
		$works = [
			[ 'archin', 'Architecture Design<br>Studio', '#2a3442', '#c98a52', 170 ],
			[ 'time', 'Sustainable Material<br>Resource', '#1f2a24', '#9aa58c', 160 ],
			[ 'shape', 'Architecture Language<br>Signature', '#2b2622', '#b9a48c', 200 ],
		];
		foreach ( $works as $i => $wk ) {
			$left  = self::block(
				'shelfgrid/container',
				[
					'content_width'  => 'full',
					'flex_direction' => 'column',
					'flex_gap'       => [ 'row' => 30, 'column' => 30, 'unit' => 'px', 'isLinked' => true ],
					'padding'        => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'width'          => [ 'size' => 60, 'unit' => '%' ],
					'width_mobile'   => [ 'size' => 100, 'unit' => '%' ],
				],
				self::block(
					'shelfgrid/ps-heading',
					[
						'title'                       => $wk[0],
						'preset'                      => 'none',
						'tag'                         => 'h2',
						'color'                       => '#ffffff',
						'typography_font_family'      => 'Inter',
						'typography_font_weight'      => '500',
						'typography_font_size'        => [ 'size' => 250, 'unit' => 'px' ],
						'typography_font_size_tablet' => [ 'size' => 150, 'unit' => 'px' ],
						'typography_font_size_mobile' => [ 'size' => 90, 'unit' => 'px' ],
						'typography_line_height'      => [ 'size' => 1, 'unit' => 'em' ],
						'typography_letter_spacing'   => [ 'size' => -4, 'unit' => 'px' ],
						'_ps_shift'                   => -2000,
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                       => $wk[1],
						'preset'                      => 'none',
						'tag'                         => 'h5',
						'color'                       => '#ffffff',
						'typography_font_family'      => 'Inter',
						'typography_font_weight'      => '400',
						'typography_font_size'        => [ 'size' => 30, 'unit' => 'px' ],
						'typography_font_size_mobile' => [ 'size' => 22, 'unit' => 'px' ],
						'typography_line_height'      => [ 'size' => 1.2, 'unit' => 'em' ],
					]
				)
			);
			$right = self::block(
				'shelfgrid/container',
				[
					'content_width'  => 'full',
					'flex_direction' => 'column',
					'flex_align_items' => 'flex-start',
					'flex_gap'       => [ 'row' => 30, 'column' => 30, 'unit' => 'px', 'isLinked' => true ],
					'padding'        => [ 'top' => 0, 'right' => 0, 'bottom' => 30, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'width'          => [ 'size' => 402, 'unit' => 'px' ],
					'width_mobile'   => [ 'size' => 100, 'unit' => '%' ],
				],
				self::block( 'shelfgrid/ps-text', [ 'text' => 'We collaborate with clients to create buildings and environments in dialogue with culture and place. And become one of the country\'s leading architectural practices', 'size' => 'body', 'color' => '#ffffff', 'typography_font_family' => 'Inter', 'typography_font_weight' => '300', 'typography_font_size' => [ 'size' => 17, 'unit' => 'px' ], 'typography_line_height' => [ 'size' => 1.6, 'unit' => 'em' ] ] )
				. self::block(
					'shelfgrid/ps-buttons',
					[
						'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Our Services', 'link' => [ 'url' => '#' ], 'variant' => 'outline', 'icon' => $arrow_ur, 'icon_after' => 'yes' ] ],
						'outline_color'          => '#ffffff',
						'outline_fill_hover'     => '#ffffff',
						'outline_text_hover'     => '#111111',
						'radius'                 => [ 'size' => 800, 'unit' => 'px' ],
						'padding'                => [ 'top' => 15, 'right' => 40, 'bottom' => 15, 'left' => 40, 'unit' => 'px', 'isLinked' => false ],
						'typography_font_family' => 'Inter',
						'typography_font_weight' => '400',
						'typography_font_size'   => [ 'size' => 15, 'unit' => 'px' ],
					]
				)
			);
			$s .= self::slide(
				ucfirst( $wk[0] ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => $wk[3],
					'bg_image'               => self::nature( $i ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'overlay_background'     => 'classic',
					'overlay_color'          => 'rgba(0,0,0,0.3)',
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-end',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => [ 'top' => 140, 'right' => 228, 'bottom' => 118, 'left' => 377, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_tablet' => [ 'top' => 140, 'right' => 60, 'bottom' => 70, 'left' => 80, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_mobile' => [ 'top' => 100, 'right' => 24, 'bottom' => 60, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
					'text_color'             => '#ffffff',
				],
				( 0 === $i ? $navs : '' )
				. self::block(
					'shelfgrid/container',
					[
						'content_width'        => 'full',
						'flex_direction'       => 'row',
						'flex_direction_mobile' => 'column',
						'flex_justify_content' => 'space-between',
						'flex_align_items'     => 'flex-end',
						'flex_align_items_mobile' => 'flex-start',
						'flex_gap'             => [ 'row' => 40, 'column' => 40, 'unit' => 'px', 'isLinked' => true ],
						'padding'              => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					],
					$left . $right
				)
			);
		}
		$all['archin'] = [
			'title'       => 'ShelfGrid Slider: Archin (full-screen inner parallax)',
			'description' => 'Full-screen slider: each image moves slower than its slide, the giant title moves faster, vertical 1/3 counter and chevron arrows.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'                => 'full',
					'transition'           => 'loop',
					'speed'                => 1500,
					'easing'               => 'cubic-bezier(0.25, 1, 0.5, 1)',
					'interval'             => 6000,
					'bg_parallax'          => 'yes',
					'bg_parallax_mode'     => 'inner',
					'bg_parallax_strength' => 75,
					'arrows'               => '',
					'pagination'           => '',
					'progress'             => '',
					'auto_anim'            => '',
					'height'               => [ 'size' => 100, 'unit' => 'vh' ],
					'height_tablet'        => [ 'size' => 100, 'unit' => 'vh' ],
					'height_mobile'        => [ 'size' => 100, 'unit' => 'vh' ],
				],
				$s
			),
		];


		/* Gymex: vertical inner-parallax slider + vertical circle dots */
		$s    = '';
		$lime = '#eefb13';
		$dots = self::block(
			'shelfgrid/ps-nav-pagination',
			array_merge(
				[ '_position' => 'absolute', '_ps_fixed' => 'yes' ],
				[
					'style'       => 'circles',
					'direction'   => 'column',
					'size'        => [ 'size' => 12, 'unit' => 'px' ],
					'gap'         => [ 'size' => 5, 'unit' => 'px' ],
					'color'       => 'rgba(255,255,255,0.5)',
					'active'      => '#ffffff',
					'_pos_right'  => [ 'size' => 240, 'unit' => 'px' ],
					'_pos_right_tablet' => [ 'size' => 40, 'unit' => 'px' ],
					'_pos_right_mobile' => [ 'size' => 16, 'unit' => 'px' ],
					'_pos_top'    => [ 'size' => 50, 'unit' => '%' ],
					'_pos_center' => 'y',
				]
			)
		);
		$gym  = [
			[ 'Anytime Energy', 'Power<br>your workout', '#14170f', '#4a4f36', 'Shop Now' ],
			[ 'Premium Supplements.', 'Your favorites<br>are back!', '#101418', '#3b4a57', 'Shop Now' ],
			[ 'Ignite Your Passion.', 'Even more<br>savings: 10%', '#1a1210', '#5a3b2c', 'Shop Now' ],
		];
		foreach ( $gym as $i => $g ) {
			$s .= self::slide(
				wp_strip_all_tags( str_replace( '<br>', ' ', $g[1] ) ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => $g[2],
					'bg_image'               => self::nature( $i ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'overlay_background'     => 'gradient',
					'overlay_color'          => 'rgba(0,0,0,0.6)',
					'overlay_color_b'        => 'rgba(0,0,0,0.1)',
					'overlay_color_b_stop'   => [ 'unit' => '%', 'size' => 75 ],
					'overlay_gradient_angle' => [ 'unit' => 'deg', 'size' => 90 ],
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'center',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 600, 'unit' => 'px' ],
					'content_padding'        => [ 'top' => 80, 'right' => 40, 'bottom' => 170, 'left' => 253, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_tablet' => [ 'top' => 80, 'right' => 100, 'bottom' => 80, 'left' => 60, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_mobile' => [ 'top' => 60, 'right' => 60, 'bottom' => 60, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
					'layer_gap'              => [ 'size' => 20, 'unit' => 'px' ],
					'text_color'             => '#ffffff',
				],
				( 0 === $i ? $dots : '' )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $g[0],
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Outfit',
							'typography_font_weight'    => '400',
							'typography_text_transform' => 'uppercase',
							'typography_font_size'      => [ 'size' => 16, 'unit' => 'px' ],
							'typography_letter_spacing' => [ 'size' => 2, 'unit' => 'px' ],
						],
						self::layer( 'fade-up', 200, 800, [ 'distance' => 30 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $g[1],
							'preset'                      => 'none',
							'tag'                         => 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Bebas Neue',
							'typography_font_weight'      => '400',
							'typography_text_transform'   => 'uppercase',
							'typography_font_size'        => [ 'size' => 89, 'unit' => 'px' ],
							'typography_font_size_tablet' => [ 'size' => 70, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 52, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 0.89, 'unit' => 'em' ],
							'typography_letter_spacing'   => [ 'size' => 5, 'unit' => 'px' ],
							'_ps_shift'                   => -300,
						],
						self::layer( 'fade-up', 350, 900, [ 'distance' => 40 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                   => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => $g[4], 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => [ 'library' => 'bootstrap', 'value' => 'chevron-right', 'svg' => '<path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ], 'icon_after' => 'yes' ] ],
							'filled_bg'                 => $lime,
							'filled_color'              => '#000000',
							'filled_bg_hover'           => '#ffffff',
							'radius'                    => [ 'size' => 0, 'unit' => 'px' ],
							'padding'                   => [ 'top' => 14, 'right' => 30, 'bottom' => 14, 'left' => 40, 'unit' => 'px', 'isLinked' => false ],
							'typography_font_family'    => 'Outfit',
							'typography_font_weight'    => '500',
							'typography_text_transform' => 'uppercase',
							'typography_font_size'      => [ 'size' => 13, 'unit' => 'px' ],
							'typography_letter_spacing' => [ 'size' => 2, 'unit' => 'px' ],
						],
						self::layer( 'fade-up', 500, 800, [ 'distance' => 30 ] )
					)
				)
			);
		}
		$all['gymex'] = [
			'title'       => 'ShelfGrid Slider: Gymex (vertical parallax + circle dots)',
			'description' => 'Slides travel up and down while each background lags behind (inner parallax); vertical circle dots on the right.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'                => 'full',
					'transition'           => 'loop',
					'direction'            => 'ttb',
					'speed'                => 1200,
					'easing'               => 'cubic-bezier(0.65, 0, 0.35, 1)',
					'interval'             => 6000,
					'bg_parallax'          => 'yes',
					'bg_parallax_mode'     => 'inner',
					'bg_parallax_strength' => 70,
					'wheel'                => '',
					'arrows'               => '',
					'pagination'           => '',
					'progress'             => '',
					'auto_anim'            => '',
					'height'               => [ 'size' => 782, 'unit' => 'px' ],
					'height_tablet'        => [ 'size' => 640, 'unit' => 'px' ],
					'height_mobile'        => [ 'size' => 560, 'unit' => 'px' ],
				],
				$s
			),
		];


		/* Grenada: Hover Title Slider (repeater) + separate numbered pagination */
		$rows = [
			[ 'Sonya', 'Fashion', '#3a4148' ],
			[ 'Novaroom', 'Interior', '#5b4a3a' ],
			[ 'Gold Man', 'Editorial', '#6d5a2c' ],
			[ 'Born Wild', 'Lifestyle', '#2f4a3d' ],
			[ 'Comfort', 'Furniture', '#4a3f52' ],
			[ 'Warrior', 'Campaign', '#5a2f2f' ],
			[ 'Ride Free', 'Motion', '#2d3e55' ],
		];
		$items = [];
		foreach ( $rows as $k => $row ) {
			$items[] = [ '_id' => substr( md5( 'gr' . $k . wp_generate_uuid4() ), 0, 7 ), 'title' => $row[0], 'pretitle' => $row[1], 'image' => self::nature( $k ), 'color' => $row[2], 'link' => [ 'url' => '#' ] ];
		}
		$all['grenada'] = [
			'title'       => 'ShelfGrid Slider: Grenada (hover titles + numbered pagination)',
			'description' => 'Hover Title Slider: big titles with pretitles over an image panel; hovering a title zooms in its image. A separate Slider Pagination (counter) follows it.',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'_custom_css'   => 'selector { position: relative; }',
				],
				self::block(
					'shelfgrid/ps-hover',
					[
						'items'                       => $items,
						'title_typography_typography' => 'custom',
						'title_typography_font_family' => 'Poppins',
						'title_typography_font_weight' => '600',
						'title_typography_font_size'   => [ 'size' => 80, 'unit' => 'px' ],
						'title_typography_font_size_tablet' => [ 'size' => 60, 'unit' => 'px' ],
						'title_typography_font_size_mobile' => [ 'size' => 44, 'unit' => 'px' ],
					]
				)
				. self::block(
					'shelfgrid/ps-nav-pagination',
					[
						'style'                  => 'counter',
						'size'                   => [ 'size' => 15, 'unit' => 'px' ],
						'color'                  => 'rgba(255,255,255,0.6)',
						'active'                 => '#ffffff',
						'typography_font_family' => 'Poppins',
						'typography_font_weight' => '600',
						'typography_font_size'   => [ 'size' => 12, 'unit' => 'px' ],
						'_position'              => 'absolute',
						'_pos_left'              => [ 'size' => 80, 'unit' => 'px' ],
						'_pos_left_mobile'       => [ 'size' => 30, 'unit' => 'px' ],
						'_pos_bottom'            => [ 'size' => 124, 'unit' => 'px' ],
						'_pos_z'                 => 5,
					]
				)
			),
		];


		/* Grenada centered: same Hover Title Slider, Layout = Centered */
		$centered = $all['grenada']['content'];
		$centered = preg_replace_callback(
			'/"_id":"[0-9a-f]{7}"/',
			function () {
				return '"_id":"' . substr( md5( wp_generate_uuid4() ), 0, 7 ) . '"';
			},
			$centered
		);
		$centered = str_replace( '<!-- wp:shelfgrid/ps-hover {', '<!-- wp:shelfgrid/ps-hover {"layout":"center",', $centered );
		$all['grenada-center'] = [
			'title'       => 'ShelfGrid Slider: Grenada Centered (hover titles, framed image)',
			'description' => 'Hover Title Slider with Layout = Centered: the active title sits in the middle over a framed, shadowed image.',
			'content'     => $centered,
		];


		/* Grenada fullscreen: same Hover Title Slider, Layout = Fullscreen */
		$full = preg_replace_callback(
			'/"_id":"[0-9a-f]{7}"/',
			function () {
				return '"_id":"' . substr( md5( wp_generate_uuid4() ), 0, 7 ) . '"';
			},
			$all['grenada']['content']
		);
		$full = str_replace( '<!-- wp:shelfgrid/ps-hover {', '<!-- wp:shelfgrid/ps-hover {"layout":"full","shade":{"size":0.35,"unit":"px"},', $full );
		$all['grenada-full'] = [
			'title'       => 'ShelfGrid Slider: Grenada Fullscreen (hover titles over a full image)',
			'description' => 'Hover Title Slider with Layout = Fullscreen: the image fills the slider behind the titles.',
			'content'     => $full,
		];


		/* Hervin: Vertical Parallax Slider (repeater: title, subtitle, image) */
		$vrows = [
			[ 'SNEAKERS', 'Branding', '#4a5a24' ],
			[ 'EVEREST', 'Design', '#2e4458' ],
			[ 'RED ROOM', 'Photography', '#6a2626' ],
			[ 'ONLY DANCE', 'Motion', '#4e2c5a' ],
			[ 'FOREST', 'Nature', '#24503a' ],
			[ 'BLACK BOOK', 'Editorial', '#3a3a3a' ],
			[ 'HANNAH', 'Portrait', '#6a4a2e' ],
		];
		$vitems = [];
		foreach ( $vrows as $k => $row ) {
			$vitems[] = [ '_id' => substr( md5( 'hv' . $k . wp_generate_uuid4() ), 0, 7 ), 'title' => $row[0], 'subtitle' => $row[1], 'image' => self::nature( $k ), 'color' => $row[2], 'link' => [ 'url' => '#' ] ];
		}
		$all['hervin'] = [
			'title'       => 'ShelfGrid Slider: Hervin (fullscreen vertical parallax)',
			'description' => 'Vertical Parallax Slider: full-screen images that lag behind as slides move up and down, a solid / outlined title column, subtitles and up / down arrows.',
			'content'     => self::block(
				'shelfgrid/ps-vertical',
				[
					'align'                        => 'full',
					'items'                        => $vitems,
					'title_typography_typography'  => 'custom',
					'title_typography_font_family' => 'Oswald',
					'title_typography_font_weight' => '700',
					'title_typography_font_size'   => [ 'size' => 86, 'unit' => 'px' ],
					'title_typography_font_size_tablet' => [ 'size' => 64, 'unit' => 'px' ],
					'title_typography_font_size_mobile' => [ 'size' => 44, 'unit' => 'px' ],
					'sub_typography_typography'    => 'custom',
					'sub_typography_font_family'   => 'Poppins',
					'sub_typography_font_weight'   => '300',
					'sub_typography_font_size'     => [ 'size' => 14, 'unit' => 'px' ],
				]
			),
		];


		/* Pile: fullscreen fade + scroll parallax, arrows on both sides, numbered pagination */
		$s    = '';
		$pink = '#ff5566';
		$fix  = function ( array $a ) {
			return array_merge( [ '_position' => 'absolute', '_ps_fixed' => 'yes' ], $a );
		};
		$navs = self::block(
			'shelfgrid/ps-nav-arrows',
			$fix( [
				'direction'   => 'spread',
				'shape'       => 'circle',
				'hover_fx'    => 'nudge',
				'size'        => [ 'size' => 60, 'unit' => 'px' ],
				'icon_size'   => [ 'size' => 20, 'unit' => 'px' ],
				'color'       => '#ffffff',
				'bg'          => 'rgba(255,255,255,0)',
				'border'      => 'rgba(255,255,255,0)',
				'color_hover' => '#ffffff',
				'bg_hover'    => 'rgba(255,255,255,0.18)',
				'border_hover' => 'rgba(255,255,255,0)',
				'_pos_left'   => [ 'size' => 25, 'unit' => 'px' ],
				'_pos_right'  => [ 'size' => 25, 'unit' => 'px' ],
				'_pos_left_mobile'  => [ 'size' => 8, 'unit' => 'px' ],
				'_pos_right_mobile' => [ 'size' => 8, 'unit' => 'px' ],
				'_pos_top'    => [ 'size' => 50, 'unit' => '%' ],
				'_pos_center' => 'y',
			] )
		)
		. self::block(
			'shelfgrid/ps-nav-pagination',
			$fix( [
				'style'                     => 'numbers',
				'gap'                       => [ 'size' => 18, 'unit' => 'px' ],
				'color'                     => '#ffffff',
				'active'                    => $pink,
				'typography_font_family'    => 'Montserrat',
				'typography_font_weight'    => '600',
				'typography_font_size'      => [ 'size' => 15, 'unit' => 'px' ],
				'typography_letter_spacing' => [ 'size' => 3, 'unit' => 'px' ],
				'_pos_left'                 => [ 'size' => 50, 'unit' => '%' ],
				'_pos_bottom'               => [ 'size' => 37, 'unit' => 'px' ],
				'_pos_center'               => 'x',
			] )
		);
		$piles = [
			[ 'Crafting Digital<br>Experiences', 'The work <em>of</em> designer Frank Lucas', '#c23a6a', '#2a1630' ],
			[ 'Stories Told<br>In Colour', 'Branding <em>and</em> identity since 2009', '#8a3a8a', '#1e1530' ],
			[ 'Design That<br>Feels Human', 'Products <em>for</em> people who care', '#d0603a', '#2a1518' ],
		];
		foreach ( $piles as $i => $pl ) {
			$s .= self::slide(
				wp_strip_all_tags( str_replace( '<br>', ' ', $pl[0] ) ),
				[
					'bg_background'      => 'classic',
					'bg_color'           => $pl[3],
					'bg_image'           => self::nature( $i ),
					'bg_size'            => 'cover',
					'bg_position'        => 'center center',
					'overlay_background' => 'classic',
					'overlay_color'      => '#000000',
					'overlay_opacity'    => [ 'unit' => 'px', 'size' => 0.35 ],
					'content_h'          => 'center',
					'content_v'          => 'center',
					'text_align'         => 'center',
					'content_width'      => [ 'size' => 1100, 'unit' => 'px' ],
					'layer_gap'          => [ 'size' => 36, 'unit' => 'px' ],
					'text_color'         => '#ffffff',
				],
				( 0 === $i ? $navs : '' )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $pl[0],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Montserrat',
							'typography_font_weight'      => '700',
							'typography_font_size'        => [ 'size' => 104, 'unit' => 'px' ],
							'typography_font_size_tablet' => [ 'size' => 72, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 44, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 1.2, 'unit' => 'em' ],
							'typography_letter_spacing'   => [ 'size' => -3, 'unit' => 'px' ],
						],
						self::layer( 'fade-up', 150, 900, [ 'distance' => 50, 'split' => 'words', 'stagger' => 90 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => $pl[1],
							'size'                   => 'lead',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Montserrat',
							'typography_font_weight' => '300',
							'typography_font_size'   => [ 'size' => 27.5, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 18, 'unit' => 'px' ],
						],
						self::layer( 'fade-up', 600, 800, [ 'distance' => 30 ] )
					)
				)
			);
		}
		$all['pile'] = [
			'title'       => 'ShelfGrid Slider: Pile (fullscreen fade, scroll parallax, arrows on both sides)',
			'description' => 'Full-screen fade slider whose backgrounds move slower than the page, Slider Arrows on both sides and numbered Slider Pagination at the bottom.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'                => 'full',
					'transition'           => 'fade',
					'speed'                => 1000,
					'easing'               => 'ease',
					'rewind'               => 'yes',
					'autoplay'             => '',
					'bg_parallax'          => 'yes',
					'bg_parallax_mode'     => 'scroll',
					'bg_parallax_strength' => 75,
					'arrows'               => '',
					'pagination'           => '',
					'progress'             => '',
					'auto_anim'            => '',
					'height'               => [ 'size' => 100, 'unit' => 'vh' ],
					'height_tablet'        => [ 'size' => 100, 'unit' => 'vh' ],
					'height_mobile'        => [ 'size' => 100, 'unit' => 'vh' ],
				],
				$s
			),
		];


		/* Avo: loop + inner parallax; Slider Arrows on both sides, fraction counter bottom right, social bottom left */
		$s   = '';
		$fix = function ( array $a ) {
			return array_merge( [ '_position' => 'absolute', '_ps_fixed' => 'yes' ], $a );
		};
		$bi  = function ( $name, $path ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$navs = self::block(
			'shelfgrid/ps-nav-arrows',
			$fix( [
				'direction'    => 'spread',
				'shape'        => 'circle',
				'hover_fx'     => 'nudge',
				'prev_icon'    => $bi( 'chevron-left', '<path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0"/>' ),
				'next_icon'    => $bi( 'chevron-right', '<path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"/>' ),
				'size'         => [ 'size' => 55, 'unit' => 'px' ],
				'icon_size'    => [ 'size' => 13, 'unit' => 'px' ],
				'color'        => '#cccccc',
				'bg'           => 'rgba(255,255,255,0)',
				'border'       => 'rgba(255,255,255,0.3)',
				'color_hover'  => '#ffffff',
				'bg_hover'     => 'rgba(255,255,255,0)',
				'border_hover' => '#ffffff',
				'_pos_left'    => [ 'size' => 30, 'unit' => 'px' ],
				'_pos_right'   => [ 'size' => 30, 'unit' => 'px' ],
				'_pos_left_mobile'  => [ 'size' => 10, 'unit' => 'px' ],
				'_pos_right_mobile' => [ 'size' => 10, 'unit' => 'px' ],
				'_pos_top'     => [ 'size' => 53.5, 'unit' => '%' ],
				'_pos_center'  => 'y',
			] )
		)
		. self::block(
			'shelfgrid/ps-nav-pagination',
			$fix( [
				'style'                  => 'fraction',
				'pad'                    => '',
				'color'                  => '#ffffff',
				'active'                 => '#ffffff',
				'typography_font_family' => 'Barlow Condensed',
				'typography_font_weight' => '500',
				'typography_font_size'   => [ 'size' => 40, 'unit' => 'px' ],
				'cur_size'               => [ 'size' => 60, 'unit' => 'px' ],
				'cur_outline'            => 'yes',
				'cur_stroke'             => [ 'size' => 0.5, 'unit' => 'px' ],
				'sep_size'               => [ 'size' => 12, 'unit' => 'px' ],
				'_pos_right'             => [ 'size' => 40, 'unit' => 'px' ],
				'_pos_bottom'            => [ 'size' => 40, 'unit' => 'px' ],
			] )
		)
		. self::social( [
			'position'    => 'flow',
			'caption'     => '',
			'tooltips'    => '',
			'shape'       => 'plain',
			'icon_size'   => [ 'size' => 13, 'unit' => 'px' ],
			'color'       => '#ffffff',
			'_position'   => 'absolute',
			'_pos_left'   => [ 'size' => 40, 'unit' => 'px' ],
			'_pos_bottom' => [ 'size' => 40, 'unit' => 'px' ],
			'_ps_fixed'   => 'yes',
			'_hide_mobile' => 'yes',
		] );
		$avo = [
			[ 'Unique<br>Brand Stories', '#3d4a52', '#1a1f24' ],
			[ 'Digital<br>Design Awards', '#55504a', '#1f1d1a' ],
			[ 'Original<br>Solutions', '#3a4a40', '#171d19' ],
		];
		foreach ( $avo as $i => $av ) {
			$s .= self::slide(
				wp_strip_all_tags( str_replace( '<br>', ' ', $av[0] ) ),
				[
					'bg_background'      => 'classic',
					'bg_color'           => $av[2],
					'bg_image'           => self::nature( $i ),
					'bg_size'            => 'cover',
					'bg_position'        => 'center center',
					'overlay_background' => 'classic',
					'overlay_color'      => '#000000',
					'overlay_opacity'    => [ 'unit' => 'px', 'size' => 0.4 ],
					'content_h'          => 'center',
					'content_v'          => 'center',
					'text_align'         => 'center',
					'content_width'      => [ 'size' => 670, 'unit' => 'px' ],
					'content_padding'    => [ 'top' => 93, 'right' => 24, 'bottom' => 100, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
					'layer_gap'          => [ 'size' => 15, 'unit' => 'px' ],
					'text_color'         => '#ffffff',
				],
				( 0 === $i ? $navs : '' )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $av[0],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Poppins',
							'typography_font_weight'      => '700',
							'typography_font_size'        => [ 'size' => 65, 'unit' => 'px' ],
							'typography_font_size_tablet' => [ 'size' => 50, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 36, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 1.4, 'unit' => 'em' ],
							'typography_letter_spacing'   => [ 'size' => 4, 'unit' => 'px' ],
						],
						self::layer( 'fade-up', 200, 900, [ 'distance' => 40 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'If you need to redesign your new project, new visual strategy, ux structure or you do have some cool ideas for collaboration.',
							'size'                   => 'body',
							'color'                  => '#eeeeee',
							'typography_font_family' => 'Poppins',
							'typography_font_weight' => '300',
							'typography_font_size'   => [ 'size' => 15, 'unit' => 'px' ],
							'typography_line_height' => [ 'size' => 2, 'unit' => 'em' ],
						],
						self::layer( 'fade-up', 400, 800, [ 'distance' => 30 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Look More', 'link' => [ 'url' => '#' ], 'variant' => 'outline' ] ],
							'outline_color'          => '#ffffff',
							'outline_fill_hover'     => '#ffffff',
							'outline_text_hover'     => '#111111',
							'radius'                 => [ 'size' => 0, 'unit' => 'px' ],
							'padding'                => [ 'top' => 18, 'right' => 35, 'bottom' => 18, 'left' => 35, 'unit' => 'px', 'isLinked' => false ],
							'typography_font_family' => 'Poppins',
							'typography_font_weight' => '400',
							'typography_font_size'   => [ 'size' => 16, 'unit' => 'px' ],
							'_custom_css'            => 'selector { margin-top: 15px !important; } selector .shelfgrid-ps-btn--outline { border-width: 2px; }',
						],
						self::layer( 'fade-up', 600, 800, [ 'distance' => 30 ] )
					)
				)
			);
		}
		$all['avo'] = [
			'title'       => 'ShelfGrid Slider: Avo (parallax, arrows both sides, outlined counter)',
			'description' => 'Full-screen loop with inner parallax, Slider Arrows on both sides, a fraction counter with an outlined current number (bottom right) and social icons (bottom left).',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'                => 'full',
					'transition'           => 'loop',
					'speed'                => 1000,
					'easing'               => 'ease',
					'interval'             => 5000,
					'bg_parallax'          => 'yes',
					'bg_parallax_mode'     => 'inner',
					'bg_parallax_strength' => 75,
					'arrows'               => '',
					'pagination'           => '',
					'progress'             => '',
					'auto_anim'            => '',
					'height'               => [ 'size' => 100, 'unit' => 'vh' ],
					'height_tablet'        => [ 'size' => 100, 'unit' => 'vh' ],
					'height_mobile'        => [ 'size' => 100, 'unit' => 'vh' ],
				],
				$s
			),
		];


		/* Kimono: fullscreen fade, two-button hero, Slider Prev · Dots · Next bar */
		$s     = '';
		$red   = '#b90808';
		$ur    = [ 'library' => 'bootstrap', 'value' => 'arrow-up-right', 'svg' => '<path fill-rule="evenodd" d="M14 2.5a.5.5 0 0 0-.5-.5h-6a.5.5 0 0 0 0 1h4.793L2.146 13.146a.5.5 0 0 0 .708.708L13 3.707V8.5a.5.5 0 0 0 1 0z"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$kbtn  = function ( $text, $bg, $color, $hover_bg, $hover_color ) use ( $ur ) {
			return self::block(
				'shelfgrid/ps-buttons',
				[
					'buttons'                    => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => $text, 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $ur, 'icon_after' => 'yes' ] ],
					'filled_bg'                  => $bg,
					'filled_color'               => $color,
					'filled_bg_hover'            => $hover_bg,
					'filled_color_hover'         => $hover_color,
					'radius'                     => [ 'size' => 0, 'unit' => 'px' ],
					'padding'                    => [ 'top' => 15, 'right' => 35, 'bottom' => 14, 'left' => 35, 'unit' => 'px', 'isLinked' => false ],
					'typography_font_family'     => 'Sora',
					'typography_font_weight'     => '500',
					'typography_font_size'       => [ 'size' => 14, 'unit' => 'px' ],
					'typography_letter_spacing'  => [ 'size' => 0.8, 'unit' => 'px' ],
				]
			);
		};
		$bar = self::block(
			'shelfgrid/ps-nav-bar',
			[
				'_position'                  => 'absolute',
				'_ps_fixed'                  => 'yes',
				'_pos_left'                  => [ 'size' => 50, 'unit' => '%' ],
				'_pos_bottom'                => [ 'size' => 20, 'unit' => 'px' ],
				'_pos_center'                => 'x',
				'btn_gap'                    => [ 'size' => 106, 'unit' => 'px' ],
				'label_typography_typography' => 'custom',
				'label_typography_font_family' => 'Sora',
				'label_typography_font_weight' => '600',
				'label_typography_font_size'   => [ 'size' => 13, 'unit' => 'px' ],
				'label_typography_text_transform' => 'uppercase',
			]
		);
		$kim = [
			[ 'Photography Agency', 'Make Portfolio With<br>Kimono Studio', '#8f1010', '#2a0606' ],
			[ 'Fashion & Portrait', 'Every Frame Tells<br>A Bold Story', '#7a1a2a', '#22070c' ],
			[ 'Studio & Outdoor', 'Light, Colour And<br>Character', '#9a2a12', '#2a0a05' ],
			[ 'Award-winning Team', 'Capture Moments<br>That Matter', '#6e0f1e', '#1c0508' ],
			[ 'Book A Session', 'Your Story, Shot<br>By Kimono', '#a01818', '#2c0707' ],
		];
		foreach ( $kim as $i => $k ) {
			$s .= self::slide(
				wp_strip_all_tags( str_replace( '<br>', ' ', $k[1] ) ),
				[
					'bg_background'      => 'classic',
					'bg_color'           => $k[3],
					'bg_image'           => self::nature( $i ),
					'bg_size'            => 'cover',
					'bg_position'        => 'center center',
					'overlay_background' => 'classic',
					'overlay_color'      => '#000000',
					'overlay_opacity'    => [ 'unit' => 'px', 'size' => 0.3 ],
					'content_h'          => 'flex-start',
					'content_v'          => 'center',
					'text_align'         => 'left',
					'content_width'      => [ 'size' => 760, 'unit' => 'px' ],
					'content_padding'    => [ 'top' => 80, 'right' => 40, 'bottom' => 90, 'left' => 318, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_tablet' => [ 'top' => 80, 'right' => 40, 'bottom' => 120, 'left' => 60, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_mobile' => [ 'top' => 60, 'right' => 20, 'bottom' => 120, 'left' => 20, 'unit' => 'px', 'isLinked' => false ],
					'layer_gap'          => [ 'size' => 10, 'unit' => 'px' ],
					'text_color'         => '#ffffff',
				],
				( 0 === $i ? $bar : '' )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $k[0],
							'preset'                    => 'none',
							'tag'                       => 'h6',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Sora',
							'typography_font_weight'    => '500',
							'typography_text_transform' => 'uppercase',
							'typography_font_size'      => [ 'size' => 16, 'unit' => 'px' ],
							'typography_line_height'    => [ 'size' => 30, 'unit' => 'px' ],
						],
						self::layer( 'fade-right', 300, 900, [ 'distance' => 40 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $k[1],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Sora',
							'typography_font_weight'      => '500',
							'typography_font_size'        => [ 'size' => 70, 'unit' => 'px' ],
							'typography_font_size_tablet' => [ 'size' => 52, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 36, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 76, 'unit' => 'px' ],
							'typography_line_height_mobile' => [ 'size' => 44, 'unit' => 'px' ],
							'typography_letter_spacing'   => [ 'size' => -1, 'unit' => 'px' ],
						],
						self::layer( 'fade-right', 500, 900, [ 'distance' => 60 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'The talent at kimono runs wide and deep. Across many markets &amp; typologies, our team members',
							'size'                   => 'lead',
							'color'                  => '#dddddd',
							'max_width'              => [ 'size' => 734, 'unit' => 'px' ],
							'typography_font_family' => 'Sora',
							'typography_font_weight' => '400',
							'typography_font_size'   => [ 'size' => 22, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 17, 'unit' => 'px' ],
							'typography_line_height' => [ 'size' => 34, 'unit' => 'px' ],
							'_custom_css'            => 'selector { margin-top: 25px !important; }',
						],
						self::layer( 'fade-right', 700, 900, [ 'distance' => 60 ] )
					)
				)
				. self::block(
					'shelfgrid/container',
					array_merge(
						[
							'content_width'  => 'full',
							'flex_direction' => 'row',
							'flex_wrap'      => 'wrap',
							'flex_gap'       => [ 'row' => 16, 'column' => 34, 'unit' => 'px', 'isLinked' => false ],
							'padding'        => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
							'_custom_css'    => 'selector { margin-top: 40px !important; }',
						],
						self::layer( 'fade-up', 900, 800, [ 'distance' => 30 ] )
					),
					$kbtn( 'Book Kimono', '#ffffff', '#151515', $red, '#ffffff' )
					. $kbtn( 'Explore Now', $red, '#ffffff', '#ffffff', '#151515' )
				)
			);
		}
		$all['kimono'] = [
			'title'       => 'ShelfGrid Slider: Kimono (fullscreen fade + Prev · Dots · Next)',
			'description' => 'Full-screen fade slider with kicker, title, text and two buttons, and the Slider Prev · Dots · Next bar at the bottom centre.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'       => 'full',
					'transition'  => 'fade',
					'speed'       => 1500,
					'easing'      => 'ease',
					'interval'    => 5000,
					'rewind'      => 'yes',
					'arrows'      => '',
					'pagination'  => '',
					'progress'    => '',
					'auto_anim'   => '',
					'height'        => [ 'size' => 100, 'unit' => 'vh' ],
					'height_tablet' => [ 'size' => 100, 'unit' => 'vh' ],
					'height_mobile' => [ 'size' => 100, 'unit' => 'vh' ],
				],
				$s
			),
		];


		/* Kimono partial view (index-16): auto-width cards in a framed page, Prev · Dots · Next below */
		$s   = '';
		$ur  = [ 'library' => 'bootstrap', 'value' => 'arrow-up-right', 'svg' => '<path fill-rule="evenodd" d="M14 2.5a.5.5 0 0 0-.5-.5h-6a.5.5 0 0 0 0 1h4.793L2.146 13.146a.5.5 0 0 0 .708.708L13 3.707V8.5a.5.5 0 0 0 1 0z"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$cards = [
			[ 'Sinking Green Silk Linen', 'Fashion Portfolio', 568, '#3a4a3a', '#141a16' ],
			[ 'Golden Hour Portraits', 'Portrait Session', 1135, '#6a3a2a', '#1e110c' ],
			[ 'Crimson Street Story', 'Editorial', 688, '#7a1818', '#220707' ],
			[ 'Studio Light Series', 'Studio', 900, '#2e3a4a', '#0f141b' ],
			[ 'Wild Flower Fields', 'Outdoor', 760, '#5a4a28', '#1b160b' ],
		];
		foreach ( $cards as $i => $cd ) {
			$s .= self::slide(
				$cd[0],
				[
					'bg_background'          => 'classic',
					'bg_color'               => $cd[4],
					'bg_image'               => self::nature( $i ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'slide_w'                => [ 'size' => $cd[2], 'unit' => 'px' ],
					'slide_w_tablet'         => [ 'size' => 70, 'unit' => 'vw' ],
					'slide_w_mobile'         => [ 'size' => 82, 'unit' => 'vw' ],
					'overlay_background'     => 'gradient',
					'overlay_color'          => 'rgba(0,0,0,0)',
					'overlay_color_b'        => 'rgba(0,0,0,0.55)',
					'overlay_color_b_stop'   => [ 'unit' => '%', 'size' => 100 ],
					'overlay_gradient_angle' => [ 'unit' => 'deg', 'size' => 180 ],
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-end',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 460, 'unit' => 'px' ],
					'content_padding'        => [ 'top' => 40, 'right' => 40, 'bottom' => 90, 'left' => 85, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_mobile' => [ 'top' => 30, 'right' => 24, 'bottom' => 40, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
					'layer_gap'              => [ 'size' => 10, 'unit' => 'px' ],
					'text_color'             => '#ffffff',
				],
				self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $cd[1],
							'preset'                    => 'none',
							'tag'                       => 'h6',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Sora',
							'typography_font_weight'    => '500',
							'typography_text_transform' => 'uppercase',
							'typography_font_size'      => [ 'size' => 15, 'unit' => 'px' ],
							'typography_line_height'    => [ 'size' => 21, 'unit' => 'px' ],
						],
						self::layer( 'fade-up', 200, 800, [ 'distance' => 30 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $cd[0],
							'preset'                      => 'none',
							'tag'                         => 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Sora',
							'typography_font_weight'      => '500',
							'typography_font_size'        => [ 'size' => 38, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 28, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 46, 'unit' => 'px' ],
							'typography_line_height_mobile' => [ 'size' => 34, 'unit' => 'px' ],
							'typography_letter_spacing'   => [ 'size' => -1, 'unit' => 'px' ],
						],
						self::layer( 'fade-up', 350, 800, [ 'distance' => 40 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                   => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Explore Now', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $ur, 'icon_after' => 'yes' ] ],
							'filled_bg'                 => 'rgba(255,255,255,0.1)',
							'filled_color'              => '#ffffff',
							'filled_bg_hover'           => '#ffffff',
							'filled_color_hover'        => '#151515',
							'radius'                    => [ 'size' => 0, 'unit' => 'px' ],
							'padding'                   => [ 'top' => 15, 'right' => 35, 'bottom' => 14, 'left' => 35, 'unit' => 'px', 'isLinked' => false ],
							'typography_font_family'    => 'Sora',
							'typography_font_weight'    => '500',
							'typography_font_size'      => [ 'size' => 14, 'unit' => 'px' ],
							'typography_letter_spacing' => [ 'size' => 0.8, 'unit' => 'px' ],
							'_custom_css'               => 'selector { margin-top: 20px !important; }',
						],
						self::layer( 'fade-up', 500, 800, [ 'distance' => 30 ] )
					)
				)
			);
		}
		$abs = function ( array $a ) {
			return array_merge( [ '_position' => 'absolute', '_pos_z' => 5 ], $a );
		};
		$all['kimono-cards'] = [
			'title'       => 'ShelfGrid Slider: Kimono Cards (partial view, auto width)',
			'description' => 'Rounded image cards of different widths in a framed page: the next card peeks in, "Our Works" on the left, social icons on the right and the Slider Prev · Dots · Next bar below.',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'          => 'full',
					'content_width'  => 'full',
					'padding'        => [ 'top' => 100, 'right' => 100, 'bottom' => 100, 'left' => 100, 'unit' => 'px', 'isLinked' => true ],
					'padding_mobile' => [ 'top' => 20, 'right' => 16, 'bottom' => 100, 'left' => 16, 'unit' => 'px', 'isLinked' => false ],
					'_custom_css'    => 'selector { position: relative; background: #ffffff; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'loop',
						'auto_width'    => 'yes',
						'gap'           => [ 'size' => 35, 'unit' => 'px' ],
						'gap_mobile'    => [ 'size' => 16, 'unit' => 'px' ],
						'speed'         => 1200,
						'easing'        => 'cubic-bezier(0.65, 0, 0.35, 1)',
						'interval'      => 4000,
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'radius'        => [ 'top' => 40, 'right' => 40, 'bottom' => 40, 'left' => 40, 'unit' => 'px', 'isLinked' => true ],
						'radius_mobile' => [ 'top' => 20, 'right' => 20, 'bottom' => 20, 'left' => 20, 'unit' => 'px', 'isLinked' => true ],
						'height'        => [ 'size' => 745, 'unit' => 'px' ],
						'height_tablet' => [ 'size' => 600, 'unit' => 'px' ],
						'height_mobile' => [ 'size' => 480, 'unit' => 'px' ],
					],
					$s
				)
				. self::block(
					'shelfgrid/ps-heading',
					$abs( [
						'title'                     => 'Our Works',
						'preset'                    => 'none',
						'tag'                       => 'h6',
						'color'                     => '#000000',
						'typography_font_family'    => 'DM Sans',
						'typography_font_weight'    => '500',
						'typography_text_transform' => 'uppercase',
						'typography_font_size'      => [ 'size' => 18, 'unit' => 'px' ],
						'_pos_left'                 => [ 'size' => 37, 'unit' => 'px' ],
						'_pos_top'                  => [ 'size' => 50, 'unit' => '%' ],
						'_pos_center'               => 'y',
						'_hide_mobile'              => 'yes',
						'_custom_css'               => 'selector { writing-mode: vertical-rl; rotate: 180deg; }',
					] )
				)
				. self::social( $abs( [
					'position'     => 'flow',
					'direction'    => 'column',
					'caption'      => '',
					'tooltips'     => '',
					'shape'        => 'square',
					'box_size'     => [ 'size' => 32, 'unit' => 'px' ],
					'icon_size'    => [ 'size' => 12, 'unit' => 'px' ],
					'gap'          => [ 'size' => 10, 'unit' => 'px' ],
					'color'        => '#000000',
					'bg'           => 'rgba(0,0,0,0.05)',
					'color_hover'  => '#ffffff',
					'bg_hover'     => '#000000',
					'_pos_right'   => [ 'size' => 34, 'unit' => 'px' ],
					'_pos_top'     => [ 'size' => 50, 'unit' => '%' ],
					'_pos_center'  => 'y',
					'_hide_mobile' => 'yes',
				] ) )
				. self::block(
					'shelfgrid/ps-nav-bar',
					$abs( [
						'color'                        => '#000000',
						'line_color'                   => 'rgba(0,0,0,0.3)',
						'btn_gap'                      => [ 'size' => 106, 'unit' => 'px' ],
						'label_typography_typography'  => 'custom',
						'label_typography_font_family' => 'Sora',
						'label_typography_font_weight' => '600',
						'label_typography_font_size'   => [ 'size' => 13, 'unit' => 'px' ],
						'label_typography_text_transform' => 'uppercase',
						'_pos_left'                    => [ 'size' => 50, 'unit' => '%' ],
						'_pos_bottom'                  => [ 'size' => 20, 'unit' => 'px' ],
						'_pos_center'                  => 'x',
					] )
				)
			),
		];


		/* Wox: fullscreen inner parallax + Ken Burns settle; dots left, play/pause + arrows right */
		$s   = '';
		$fix = function ( array $a ) {
			return array_merge( [ '_position' => 'absolute', '_ps_fixed' => 'yes' ], $a );
		};
		$bi  = function ( $name, $path ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$navs = self::block(
			'shelfgrid/ps-nav-pagination',
			$fix( [
				'style'        => 'dots',
				'direction'    => 'column',
				'size'         => [ 'size' => 6, 'unit' => 'px' ],
				'gap'          => [ 'size' => 16, 'unit' => 'px' ],
				'active_scale' => 2.4,
				'color'        => '#ffffff',
				'active'       => '#ffffff',
				'_pos_left'    => [ 'size' => 50, 'unit' => 'px' ],
				'_pos_left_mobile' => [ 'size' => 20, 'unit' => 'px' ],
				'_pos_bottom'  => [ 'size' => 104, 'unit' => 'px' ],
			] )
		)
		. self::block(
			'shelfgrid/ps-nav-arrows',
			$fix( [
				'play_pause'   => 'before',
				'shape'        => 'circle',
				'hover_fx'     => 'nudge',
				'prev_icon'    => $bi( 'chevron-left', '<path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0"/>' ),
				'next_icon'    => $bi( 'chevron-right', '<path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"/>' ),
				'size'         => [ 'size' => 50, 'unit' => 'px' ],
				'icon_size'    => [ 'size' => 14, 'unit' => 'px' ],
				'gap'          => [ 'size' => 10, 'unit' => 'px' ],
				'color'        => '#111111',
				'bg'           => '#ffffff',
				'border'       => '#ffffff',
				'color_hover'  => '#ffffff',
				'bg_hover'     => '#111111',
				'border_hover' => '#111111',
				'play_color'   => '#ffffff',
				'ring_color'   => '#e0e0e0',
				'ring_track'   => 'rgba(255,255,255,0.2)',
				'_custom_css'  => 'selector .shelfgrid-ps-nav-arrow--play { background: transparent; border-color: transparent; } selector .shelfgrid-ps-nav-arrow--play:hover { background: rgba(255,255,255,0.12) !important; border-color: transparent !important; }',
				'_pos_right'   => [ 'size' => 51, 'unit' => 'px' ],
				'_pos_right_mobile' => [ 'size' => 16, 'unit' => 'px' ],
				'_pos_bottom'  => [ 'size' => 115, 'unit' => 'px' ],
				'_pos_bottom_mobile' => [ 'size' => 40, 'unit' => 'px' ],
			] )
		);
		$wox = [
			[ 'Everyone Needs a', 'Line', '#4a4640', '#1a1916' ],
			[ 'Stories Behind', 'Light', '#3a4652', '#13171b' ],
			[ 'Moments Worth', 'Keeping', '#52443a', '#1b1612' ],
			[ 'Always Chasing', 'Colour', '#3e4a3c', '#141814' ],
		];
		foreach ( $wox as $i => $w ) {
			$s .= self::slide(
				$w[1],
				[
					'bg_background'      => 'classic',
					'bg_color'           => $w[3],
					'bg_image'           => self::nature( $i ),
					'bg_size'            => 'cover',
					'bg_position'        => 'center center',
					'ken_burns'          => 'settle',
					'ken_burns_duration' => [ 'size' => 2, 'unit' => 's' ],
					'ken_burns_delay'    => [ 'size' => 0.7, 'unit' => 's' ],
					'ken_burns_scale'    => 1.15,
					'overlay_background' => 'classic',
					'overlay_color'      => '#000000',
					'overlay_opacity'    => [ 'unit' => 'px', 'size' => 0.4 ],
					'content_h'          => 'center',
					'content_v'          => 'center',
					'text_align'         => 'center',
					'content_width'      => [ 'size' => 100, 'unit' => '%' ],
					'layer_gap'          => [ 'size' => 2, 'unit' => 'px' ],
					'text_color'         => '#ffffff',
				],
				( 0 === $i ? $navs : '' )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $w[0],
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Oswald',
							'typography_font_weight'    => '400',
							'typography_text_transform' => 'uppercase',
							'typography_font_size'      => [ 'size' => 17, 'unit' => 'px' ],
							'typography_letter_spacing' => [ 'size' => 0.85, 'unit' => 'px' ],
							'typography_line_height'    => [ 'size' => 1, 'unit' => 'em' ],
						],
						self::layer( 'fade-up', 600, 900, [ 'distance' => 30 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $w[1],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Oswald',
							'typography_font_weight'      => '700',
							'typography_text_transform'   => 'uppercase',
							'typography_font_size'        => [ 'size' => 155, 'unit' => 'px' ],
							'typography_font_size_tablet' => [ 'size' => 110, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 70, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 1, 'unit' => 'em' ],
							'_ps_shift'                   => -400,
						],
						self::layer( 'fade-up', 800, 1000, [ 'distance' => 60 ] )
					)
				)
			);
		}
		$all['wox'] = [
			'title'       => 'ShelfGrid Slider: Wox (fullscreen parallax + Ken Burns, play / pause)',
			'description' => 'Full-screen slider: backgrounds lag behind the slides (inner parallax 50%) and settle from a zoom (Ken Burns); vertical dots on the left, play / pause with a progress ring and arrows on the right.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'                => 'full',
					'transition'           => 'slide',
					'rewind'               => 'yes',
					'speed'                => 1200,
					'easing'               => 'cubic-bezier(0.645, 0.045, 0.355, 1)',
					'autoplay'             => 'yes',
					'interval'             => 4000,
					'pause_hover'          => '',
					'bg_parallax'          => 'yes',
					'bg_parallax_mode'     => 'inner',
					'bg_parallax_strength' => 50,
					'arrows'               => '',
					'pagination'           => '',
					'progress'             => '',
					'auto_anim'            => '',
					'height'               => [ 'size' => 100, 'unit' => 'vh' ],
					'height_tablet'        => [ 'size' => 100, 'unit' => 'vh' ],
					'height_mobile'        => [ 'size' => 100, 'unit' => 'vh' ],
				],
				$s
			),
		];


		/* PhotoHub: Thumb Sync Slider (container repeater: full-size image + thumbnail) */
		$ph = [
			[ 'Portrait', 'Golden Hands', 'Fine-art portraits in light and shadow', '#4a3a22', '#050505' ],
			[ 'Wildlife', 'Silent Wings', 'Close encounters with the natural world', '#2a3a44', '#070a0c' ],
			[ 'Landscape', 'Quiet Shores', 'Long exposures from the coast at dawn', '#2a4038', '#060908' ],
			[ 'Motion', 'In The Field', 'Films and stills from the road', '#3a2a40', '#08060a' ],
			[ 'Fashion', 'Red Velvet', 'Editorial work for independent labels', '#5a2228', '#0a0506' ],
			[ 'Street', 'City Lines', 'Everyday geometry of the city', '#3a3a3a', '#070707' ],
			[ 'Contact', 'Say Hello', 'Bookings, prints and collaborations', '#22344a', '#05070a' ],
		];
		$items = '';
		foreach ( $ph as $i => $p ) {
			$items .= self::block(
				'shelfgrid/ps-thumbsync-item',
				[
					'title'      => $p[1],
					'image'      => self::nature( $i ),
					'fallback_a' => $p[3],
					'fallback_b' => $p[4],
					'content_v'  => 'center',
				],
				self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $p[0],
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Poppins',
							'typography_font_weight'    => '500',
							'typography_text_transform' => 'uppercase',
							'typography_font_size'      => [ 'size' => 14, 'unit' => 'px' ],
							'typography_letter_spacing' => [ 'size' => 4, 'unit' => 'px' ],
						],
						self::layer( 'fade-up', 150, 800, [ 'distance' => 20 ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $p[1],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Poppins',
							'typography_font_weight'      => '700',
							'typography_font_size'        => [ 'size' => 72, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 40, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 1.1, 'unit' => 'em' ],
						],
						self::layer( 'fade-up', 300, 900, [ 'distance' => 40 ] )
					)
				)
				. self::block( 'shelfgrid/ps-text', array_merge( [ 'text' => $p[2], 'size' => 'body', 'color' => 'rgba(255,255,255,0.75)', 'typography_font_family' => 'Poppins', 'typography_font_size' => [ 'size' => 16, 'unit' => 'px' ] ], self::layer( 'fade-up', 450, 800, [ 'distance' => 20 ] ) ) )
			);
		}
		$all['photohub'] = [
			'title'       => 'ShelfGrid Slider: PhotoHub (fullscreen thumb sync)',
			'description' => 'Thumb Sync Slider: full-screen items piled on top of each other with a synced strip of thumbnails at the bottom centre.',
			'content'     => self::block(
				'shelfgrid/ps-thumbsync',
				[
					'align'    => 'full',
					'effect'   => 'pile',
					'duration' => 700,
					'zoom'     => 1.06,
					'wheel'    => 'yes',
					'shade'    => [ 'size' => 0.15, 'unit' => 'px' ],
				],
				$items
			),
		];


		/* Odry: fullscreen fade; giant title rises from below, cut-out portrait fades in from the right */
		$media = get_option( 'shelfgrid_ps_odry_media', [] );
		$m     = function ( $file ) use ( $media ) {
			$row = is_array( $media ) && isset( $media[ $file ]['id'] ) ? $media[ $file ] : null;
			return $row ? [ 'id' => (int) $row['id'], 'url' => (string) $row['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$bi  = function ( $name, $path ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$s     = '';
		$odry  = [
			[ 'Agency', '#f4f4f4', 'rev_slider_01.png', 'rev_slider_img_01.png', 35.6, '#e9e9e9' ],
			[ 'Photo', '#eee8e4', 'rev_slider_02.png', 'rev_slider_img_02.png', 29.5, '#e6ded8' ],
			[ 'Shoot', '#939c96', 'rev_slider_03.png', 'rev_slider_img_03.png', 28.3, '#8a948e' ],
		];
		$nav = self::block(
			'shelfgrid/ps-nav-arrows',
			[
				'_position'    => 'absolute',
				'_ps_fixed'    => 'yes',
				'direction'    => 'spread',
				'shape'        => 'square',
				'hover_fx'     => 'nudge',
				'prev_icon'    => $bi( 'chevron-left', '<path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0"/>' ),
				'next_icon'    => $bi( 'chevron-right', '<path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"/>' ),
				'size'         => [ 'size' => 32, 'unit' => 'px' ],
				'icon_size'    => [ 'size' => 12, 'unit' => 'px' ],
				'color'        => '#ffffff',
				'bg'           => 'rgba(30,30,30,0.75)',
				'border'       => 'rgba(30,30,30,0)',
				'color_hover'  => '#ffffff',
				'bg_hover'     => '#111111',
				'border_hover' => '#111111',
				'_pos_left'    => [ 'size' => 0, 'unit' => 'px' ],
				'_pos_right'   => [ 'size' => 0, 'unit' => 'px' ],
				'_pos_top'     => [ 'size' => 52, 'unit' => '%' ],
				'_pos_center'  => 'y',
				'_pos_z'       => 5,
			]
		);
		foreach ( $odry as $i => $o ) {
			$s .= self::slide(
				$o[0],
				[
					'bg_background' => 'classic',
					'bg_color'      => $o[5],
					'bg_image'      => self::nature( $i ),
					'bg_size'       => 'cover',
					'bg_position'   => 'center center',
					'content_padding' => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'text_color'    => '#ffffff',
				],
				( 0 === $i ? $nav : '' )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $o[0],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => $o[1],
							'typography_font_family'      => 'Livvic',
							'typography_font_weight'      => '700',
							'typography_text_transform'   => 'uppercase',
							'typography_font_size'        => [ 'size' => 387, 'unit' => 'px' ],
							'typography_font_size_tablet' => [ 'size' => 220, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 110, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 1, 'unit' => 'em' ],
							'_position'                   => 'absolute',
							'_pos_left'                   => [ 'size' => 50, 'unit' => '%' ],
							'_pos_top'                    => [ 'size' => 50, 'unit' => '%' ],
							'_pos_center'                 => 'both',
							'_custom_css'                 => 'selector { white-space: nowrap; max-width: none !important; }',
						],
						self::layer( 'rise', 100, 900, [ 'distance' => 690, 'easing' => 'cubic-bezier(0.22, 1, 0.36, 1)' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'            => $m( $o[3] ),
							'image_size'       => 'full',
							'alt'              => $o[0],
							'_position'        => 'absolute',
							'_pos_left'        => [ 'size' => $o[4], 'unit' => '%' ],
							'_pos_left_mobile' => [ 'size' => 50, 'unit' => '%' ],
							'_pos_bottom'      => [ 'size' => 0, 'unit' => 'px' ],
							'_custom_css'      => 'selector { top: 0; height: 100%; width: auto !important; max-width: none !important; } selector .shelfgrid-ps-image__inner { height: 100%; } selector .shelfgrid-ps-image__img { height: 100% !important; width: auto !important; max-width: none !important; max-height: none !important; object-fit: contain; object-position: bottom; } @media (max-width: 767px) { selector { translate: -50% 0; } }',
						],
						self::layer( 'fade-left', 300, 1000, [ 'distance' => 50, 'easing' => 'cubic-bezier(0.22, 1, 0.36, 1)' ] )
					)
				)
			);
		}
		$all['odry'] = [
			'title'       => 'ShelfGrid Slider: Odry (rising title behind a cut-out portrait)',
			'description' => 'Full-screen fade slider: a giant title rises from below behind a cut-out portrait that fades in from the right (demo images imported to the media library).',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'         => 'full',
					'transition'    => 'fade',
					'speed'         => 600,
					'easing'        => 'ease',
					'rewind'        => 'yes',
					'autoplay'      => 'yes',
					'interval'      => 5000,
					'arrows'        => '',
					'pagination'    => '',
					'progress'      => '',
					'auto_anim'     => '',
					'height'        => [ 'size' => 100, 'unit' => 'vh' ],
					'height_tablet' => [ 'size' => 100, 'unit' => 'vh' ],
					'height_mobile' => [ 'size' => 100, 'unit' => 'vh' ],
				],
				$s
			),
		];


		/* Oshine v50: Hover Title Slider, fullscreen, centred title carousel moved by drag (demo images imported) */
		$media = get_option( 'shelfgrid_ps_oshine_media', [] );
		$orows = [
			[ 'Nike', 'nike.jpg', '#a0101c' ],
			[ 'Garuda', 'flight-app.jpg', '#2b3a8f' ],
			[ 'Hubble', 'hubble-contacts.jpg', '#1d3c5a' ],
			[ 'Larq', 'larq.jpg', '#2c5a6a' ],
			[ 'Hektor', 'hektor-pink.jpg', '#c0607a' ],
			[ 'Dose', 'oshine-portfolio-13.jpg', '#4a3a2e' ],
			[ 'Doctors Orders', 'dcord.jpg', '#2e2e3a' ],
			[ 'Morpave', 'morpave.jpg', '#3a4a3a' ],
			[ 'Great Jamaican', 'oshine-portfolio-16.jpg', '#5a4a20' ],
		];
		$items = [];
		foreach ( $orows as $k => $row ) {
			$img     = is_array( $media ) && isset( $media[ $row[1] ]['id'] ) ? [ 'id' => (int) $media[ $row[1] ]['id'], 'url' => (string) $media[ $row[1] ]['url'] ] : [ 'id' => 0, 'url' => '' ];
			$img     = self::nature( $k );
			$items[] = [ '_id' => substr( md5( 'os' . $k . wp_generate_uuid4() ), 0, 7 ), 'title' => $row[0], 'pretitle' => '', 'image' => $img, 'color' => $row[2], 'link' => [ 'url' => '#' ] ];
		}
		$all['oshine'] = [
			'title'       => 'ShelfGrid Slider: Oshine (fullscreen title carousel)',
			'description' => 'Hover Title Slider, Layout = Fullscreen: a centred carousel of big titles (active solid, the rest outlined) moved by drag; the full-screen photo cross-fades and settles from a slight zoom.',
			'content'     => self::block(
				'shelfgrid/ps-hover',
				[
					'align'                             => 'full',
					'items'                             => $items,
					'numbers'                           => '',
					'activate'                          => 'slide',
					'focus'                             => 'center',
					'loop'                              => '',
					'wheel'                             => '',
					'drag'                              => 'yes',
					'speed'                             => 700,
					'fade'                              => 350,
					'zoom_in'                           => [ 'size' => 1.05, 'unit' => 'px' ],
					'zoom_hover'                        => [ 'size' => 1, 'unit' => 'px' ],
					'zoom_time'                         => 350,
					'layout'                            => 'full',
					'item_space'                         => [ 'size' => 60, 'unit' => 'px' ],
					'item_space_mobile'                        => [ 'size' => 24, 'unit' => 'px' ],
					'bg'                                => '#0b0b0b',
					'shade'                             => [ 'size' => 0, 'unit' => 'px' ],
					'title_color'                       => '#ffffff',
					'inactive'                          => 'outline',
					'stroke'                            => [ 'size' => 1, 'unit' => 'px' ],
					'title_typography_typography'       => 'custom',
					'title_typography_font_family'      => 'Inter',
					'title_typography_font_weight'      => '700',
					'title_typography_font_size'        => [ 'size' => 120, 'unit' => 'px' ],
					'title_typography_font_size_tablet' => [ 'size' => 84, 'unit' => 'px' ],
					'title_typography_font_size_mobile' => [ 'size' => 52, 'unit' => 'px' ],
					'title_typography_line_height'      => [ 'size' => 1.2, 'unit' => 'em' ],
				]
			),
		];


		/* Norebro demo7: Split Scroll Slider (container repeater) + separate vertical number pagination */
		$media = get_option( 'shelfgrid_ps_norebro_media', [] );
		$nm    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$plus  = [ 'library' => 'bootstrap', 'value' => 'plus-lg', 'svg' => '<path fill-rule="evenodd" d="M8 2a.5.5 0 0 1 .5.5v5h5a.5.5 0 0 1 0 1h-5v5a.5.5 0 0 1-1 0v-5h-5a.5.5 0 0 1 0-1h5v-5A.5.5 0 0 1 8 2"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$nrows = [
			[ 'Architecture', 'Crafted för Perfection', 'dm7__projects_01-min.jpg', '#8a1a1a' ],
			[ 'Interior', 'Vérgarden Stock', 'dm7__projects_02-min.jpg', '#4a3e36' ],
			[ 'Interior', 'Spacé Decor Restore', 'dm7__projects_03-min.jpg', '#3a4450' ],
			[ 'Interior', 'Righteous Besét', 'dm7__projects_04-min.jpg', '#5a4a3a' ],
			[ 'Interior', 'Shambles för Venison', 'dm7__projects_05-min.jpg', '#2e3a34' ],
		];
		$items = '';
		foreach ( $nrows as $i => $r ) {
			$items .= self::block(
				'shelfgrid/ps-split-item',
				[
					'title'          => $r[1],
					'image'          => self::nature( $i ),
					'fallback_a'     => $r[3],
					'link'           => [ 'url' => '#' ],
					'padding'        => [ 'top' => 80, 'right' => 80, 'bottom' => 80, 'left' => 174, 'unit' => 'px', 'isLinked' => false ],
					'padding_tablet' => [ 'top' => 60, 'right' => 90, 'bottom' => 60, 'left' => 60, 'unit' => 'px', 'isLinked' => false ],
					'padding_mobile' => [ 'top' => 30, 'right' => 24, 'bottom' => 30, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
					'gap'            => [ 'size' => 15, 'unit' => 'px' ],
					'content_w'      => [ 'size' => 570, 'unit' => 'px' ],
					'text_color'     => '#282828',
				],
				self::block(
					'shelfgrid/ps-heading',
					[
						'title'                     => $r[0],
						'preset'                    => 'pill-outline',
						'tag'                       => 'p',
						'color'                     => '#282828',
						'typography_font_family'    => 'Rubik',
						'typography_font_weight'    => '500',
						'typography_font_size'      => [ 'size' => 12, 'unit' => 'px' ],
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                       => $r[1],
						'preset'                      => 'none',
						'tag'                         => 0 === $i ? 'h1' : 'h2',
						'color'                       => '#282828',
						'typography_font_family'      => 'Poppins',
						'typography_font_weight'      => '600',
						'typography_font_size'        => [ 'size' => 70, 'unit' => 'px' ],
						'typography_font_size_tablet' => [ 'size' => 52, 'unit' => 'px' ],
						'typography_font_size_mobile' => [ 'size' => 34, 'unit' => 'px' ],
						'typography_line_height'      => [ 'size' => 1, 'unit' => 'em' ],
						'typography_letter_spacing'   => [ 'size' => -1.4, 'unit' => 'px' ],
					]
				)
				. self::block(
					'shelfgrid/ps-buttons',
					[
						'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'View Project', 'link' => [ 'url' => '#' ], 'variant' => 'text', 'icon' => $plus, 'icon_after' => 'yes' ] ],
						'typography_font_family' => 'Poppins',
						'typography_font_weight' => '600',
						'typography_font_size'   => [ 'size' => 16, 'unit' => 'px' ],
						'outline_color'          => '#282828',
						'_custom_css'            => 'selector .shelfgrid-ps-btn { box-shadow: none; gap: 14px; } selector .shelfgrid-ps-btn__text { background: linear-gradient(currentColor, currentColor) 0 100% / 0 1px no-repeat; transition: background-size 0.3s ease; } selector .shelfgrid-ps-btn:hover .shelfgrid-ps-btn__text { background-size: 100% 1px; } selector .shelfgrid-ps-btn__icon { color: #174ee2; font-size: 26px; }',
					]
				)
			);
		}
		$all['norebro'] = [
			'title'       => 'ShelfGrid Slider: Norebro (split scroll)',
			'description' => 'Split Scroll Slider: content on the left, image on the right; on scroll the halves move in opposite directions. A separate vertical number pagination sits at the split.',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'_custom_css'   => 'selector { position: relative; }',
				],
				self::block(
					'shelfgrid/ps-split',
					[
						'align'    => 'full',
						'opposite' => 'yes',
						'speed'    => 700,
						'wheel'    => 'yes',
						'drag'     => 'yes',
					],
					$items
				)
				. self::block(
					'shelfgrid/ps-nav-pagination',
					[
						'style'                  => 'numbers',
						'direction'              => 'column',
						'gap'                    => [ 'size' => 9, 'unit' => 'px' ],
						'color'                  => '#282828',
						'active'                 => '#282828',
						'num_scale'              => 0.69,
						'num_line'               => [ 'size' => 1, 'unit' => 'px' ],
						'typography_font_family' => 'Poppins',
						'typography_font_weight' => '600',
						'typography_font_size'   => [ 'size' => 18, 'unit' => 'px' ],
						'_position'              => 'absolute',
						'_pos_left'              => [ 'size' => 50, 'unit' => '%' ],
						'_pos_top'               => [ 'size' => 50, 'unit' => '%' ],
						'_pos_center'            => 'y',
						'_pos_z'                 => 5,
						'_custom_css'            => 'selector { margin-left: -64px !important; } @media (max-width: 767px) { selector { display: none; } }',
					]
				)
			),
		];


		/* Bifrost projects carousel: three full-height cards per view, title + italic category at the bottom */
		$media = get_option( 'shelfgrid_ps_bifrost_media', [] );
		$bm    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$arrow = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$brows = [
			[ 'Landsort', 'Interactive', 'portfolio-carousel-1.jpg', '#c9c9c7' ],
			[ 'Stockholm', 'Motion', 'portfolio-carousel-6-1.jpg', '#050505' ],
			[ 'Huskvarna', 'Motion', 'portfolio-carousel-5-1.jpg', '#b4b4b4' ],
			[ 'Marstrand', 'Interactive', 'portfolio-carousel-4-1.jpg', '#6d6d6d' ],
			[ 'Arvika', 'Interactive', 'portfolio-carousel-3.jpg', '#9a9a9a' ],
			[ 'Snorum', 'Motion', 'portfolio-carousel-2-1.jpg', '#3a3a3a' ],
			[ 'Ronneby', 'Motion', 'portfolio-carousel-1-1.jpg', '#7a7a7a' ],
		];
		$s = '';
		foreach ( $brows as $i => $r ) {
			$s .= self::slide(
				$r[0],
				[
					'link'               => [ 'url' => '#' ],
					'bg_background'      => 'classic',
					'bg_color'           => $r[3],
					'bg_image'           => self::nature( $i ),
					'bg_size'            => 'cover',
					'bg_position'        => 'center center',
					'overlay_background' => 'classic',
					'overlay_color'      => '#000000',
					'overlay_opacity'    => [ 'size' => 0.15, 'unit' => 'px' ],
					'content_h'          => 'center',
					'content_v'          => 'flex-end',
					'text_align'         => 'center',
					'content_width'      => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'    => [ 'top' => 32, 'right' => 32, 'bottom' => 32, 'left' => 32, 'unit' => 'px', 'isLinked' => true ],
					'layer_gap'          => [ 'size' => 0, 'unit' => 'px' ],
					'text_color'         => '#ffffff',
				],
				self::block(
					'shelfgrid/ps-heading',
					[
						'title'                  => $r[0],
						'preset'                 => 'none',
						'tag'                    => 'h3',
						'color'                  => '#ffffff',
						'typography_font_family' => 'Roboto',
						'typography_font_weight' => '700',
						'typography_font_size'   => [ 'size' => 25, 'unit' => 'px' ],
						'typography_line_height' => [ 'size' => 35, 'unit' => 'px' ],
					]
				)
				. self::block(
					'shelfgrid/ps-text',
					[
						'text'                   => $r[1],
						'size'                   => 'body',
						'color'                  => '#ffffff',
						'typography_font_family' => 'Roboto',
						'typography_font_weight' => '400',
						'typography_font_style'  => 'italic',
						'typography_font_size'   => [ 'size' => 17, 'unit' => 'px' ],
						'typography_line_height' => [ 'size' => 32, 'unit' => 'px' ],
					]
				)
			);
		}
		$all['bifrost'] = [
			'title'       => 'ShelfGrid Slider: Bifrost (projects carousel)',
			'description' => 'Full-height carousel, three image cards per view moving one at a time; title and italic category at the bottom; square arrows appear on hover.',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'              => 'full',
					'transition'         => 'slide',
					'per_page'           => 3,
					'per_page_tablet'    => 2,
					'per_page_mobile'    => 1,
					'gap'                => [ 'size' => 0, 'unit' => 'px' ],
					'speed'              => 450,
					'easing'             => 'ease',
					'rewind'             => '',
					'drag'               => 'yes',
					'autoplay'           => '',
					'arrows'             => 'yes',
					'arrows_position'    => 'sides',
					'arrows_reveal'      => 'yes',
					'arrow_prev'         => $arrow( 'arrow-left', 'M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8' ),
					'arrow_next'         => $arrow( 'arrow-right', 'M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8' ),
					'arrow_shape'        => 'square',
					'arrow_size'         => [ 'size' => 42, 'unit' => 'px' ],
					'arrow_icon_size'    => [ 'size' => 22, 'unit' => 'px' ],
					'arrow_offset'       => [ 'size' => 10, 'unit' => 'px' ],
					'arrow_color'        => '#ffffff',
					'arrow_bg'           => '#000000',
					'arrow_border'       => '#000000',
					'arrow_color_hover'  => '#ffffff',
					'arrow_bg_hover'     => '#000000',
					'arrow_border_hover' => '#000000',
					'pagination'         => '',
					'progress'           => '',
					'auto_anim'          => '',
					'height'             => [ 'size' => 100, 'unit' => 'vh' ],
					'height_tablet'      => [ 'size' => 100, 'unit' => 'vh' ],
					'height_mobile'      => [ 'size' => 80, 'unit' => 'vh' ],
				],
				$s
			),
		];


		/* Framed wedding: Pop-out Slider (container repeater), blurred page background */
		$media = get_option( 'shelfgrid_ps_framed_media', [] );
		$fm    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$frows = [
			[ 'Paul & Jennifer', 'Polished finish elegant court shoe work duty stretchy slingback strap mid kitten heel this ladylike design slingback strap mid kitten heel this ladylike design.', 'nature-1.jpg', '#6f7f8a' ],
			[ 'Nick & Lauren', 'Salvia esse nihil, flexitarian Truffaut synth art party deep v chillwave. Seitan High Life reprehenderit consectetur cupidatat kogi. Et leggings fanny pack.', 'nature-2.jpg', '#5f6f5a' ],
			[ 'John & Sarah', 'Exercitation photo booth stumptown tote bag Banksy, elit small batch freegan sed. Craft beer elit seitan exercitation, photo booth et 8-bit kale chips proident chillwave deep v laborum.', 'nature-3.jpg', '#3f5a4a' ],
		];
		$items = '';
		foreach ( $frows as $i => $r ) {
			$items .= self::block(
				'shelfgrid/ps-popout-item',
				[
					'title'      => $r[0],
					'image'      => $fm( $r[2] ),
					'fallback_a' => $r[3],
				],
				self::block(
					'shelfgrid/ps-heading',
					[
						'title'                       => $r[0],
						'preset'                      => 'none',
						'tag'                         => 0 === $i ? 'h1' : 'h2',
						'color'                       => '#ffffff',
						'typography_font_family'      => 'Jost',
						'typography_font_weight'      => '400',
						'typography_font_size'        => [ 'size' => 120, 'unit' => 'px' ],
						'typography_font_size_tablet' => [ 'size' => 84, 'unit' => 'px' ],
						'typography_font_size_mobile' => [ 'size' => 48, 'unit' => 'px' ],
						'typography_line_height'      => [ 'size' => 1.1, 'unit' => 'em' ],
						'_custom_css'                 => 'selector .shelfgrid-ps-heading__title { text-shadow: 0 0.375vh 0.75vh rgba(0,0,0,0.1); }',
					]
				)
				. self::block(
					'shelfgrid/ps-text',
					[
						'text'                   => $r[1],
						'size'                   => 'body',
						'color'                  => '#ffffff',
						'max_width'              => [ 'size' => 940, 'unit' => 'px' ],
						'typography_font_family' => 'Jost',
						'typography_font_weight' => '400',
						'typography_font_size'   => [ 'size' => 22, 'unit' => 'px' ],
						'typography_font_size_mobile' => [ 'size' => 16, 'unit' => 'px' ],
						'typography_line_height' => [ 'size' => 1.8, 'unit' => 'em' ],
						'_custom_css'            => 'selector { padding: 22px 0 !important; }',
					]
				)
				. self::block(
					'shelfgrid/ps-buttons',
					[
						'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'View Gallery', 'link' => [ 'url' => '#' ], 'variant' => 'text' ] ],
						'typography_font_family' => 'Jost',
						'typography_font_weight' => '400',
						'typography_font_size'   => [ 'size' => 22, 'unit' => 'px' ],
						'outline_color'          => '#ffffff',
						'_custom_css'            => 'selector { margin-top: 20px !important; } selector .shelfgrid-ps-btn { padding: 0; box-shadow: inset 0 -1px 0 currentColor; line-height: 1.45; }',
					]
				)
			);
		}
		$all['framed'] = [
			'title'       => 'ShelfGrid Slider: Framed (pop-out slider, blurred page background)',
			'description' => 'Pop-out Slider: the photo sits in a frame over a blurred copy that is also the page background; slides grow, slide across and pop out again.',
			'content'     => self::block(
				'shelfgrid/ps-popout',
				[
					'align'    => 'full',
					'backdrop' => 'body',
					'next'     => 'yes',
					'wheel'    => 'yes',
				],
				$items
			),
		];


		/* Arven home-5: Swiper-style coverflow, 4 per view, text on the active card only (reuses the Bifrost images) */
		$media = get_option( 'shelfgrid_ps_bifrost_media', [] );
		$am    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$icon  = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$arows = [
			[ 'Memories in a snap.', 'Every frame keeps a moment that will never happen the same way again.', 'portfolio-carousel-1.jpg', '#c9c9c7' ],
			[ 'An image story is unique.', 'Light, place and people meet once, and the picture remembers it.', 'portfolio-carousel-6-1.jpg', '#151515' ],
			[ 'More than image.', 'We look for the feeling behind the scene, not only the scene.', 'portfolio-carousel-5-1.jpg', '#b4b4b4' ],
			[ 'Go extreme.', 'Bold colour, hard light and honest moments, straight from the shoot.', 'portfolio-carousel-4-1.jpg', '#6d6d6d' ],
			[ 'Candid. Artistic. Joyful.', 'Real people, real places, photographed the way they are.', 'portfolio-carousel-3.jpg', '#9a9a9a' ],
		];
		$s = '';
		foreach ( $arows as $i => $r ) {
			$s .= self::slide(
				wp_strip_all_tags( $r[0] ),
				[
					'bg_background'      => 'classic',
					'bg_color'           => $r[3],
					'bg_image'           => self::nature( $i ),
					'bg_size'            => 'cover',
					'bg_position'        => 'center center',
					'overlay_background' => 'classic',
					'overlay_color'      => '#191919',
					'overlay_opacity'    => [ 'size' => 0.4, 'unit' => 'px' ],
					'content_h'          => 'center',
					'content_v'          => 'center',
					'text_align'         => 'center',
					'content_width'      => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'    => [ 'top' => 40, 'right' => 32, 'bottom' => 40, 'left' => 32, 'unit' => 'px', 'isLinked' => false ],
					'layer_gap'          => [ 'size' => 16, 'unit' => 'px' ],
					'text_color'         => '#ffffff',
				],
				self::block(
					'shelfgrid/ps-heading',
					[
						'title'                  => 'Arven Studio',
						'preset'                 => 'none',
						'tag'                    => 'p',
						'color'                  => 'rgba(255,255,255,0.8)',
						'typography_font_family' => 'Source Sans 3',
						'typography_font_weight' => '600',
						'typography_font_size'   => [ 'size' => 16, 'unit' => 'px' ],
						'typography_line_height' => [ 'size' => 1, 'unit' => 'em' ],
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                       => $r[0],
						'preset'                      => 'none',
						'tag'                         => 0 === $i ? 'h1' : 'h2',
						'color'                       => '#ffffff',
						'typography_font_family'      => 'Roboto',
						'typography_font_weight'      => '300',
						'typography_font_size'        => [ 'size' => 80, 'unit' => 'px' ],
						'typography_font_size_tablet' => [ 'size' => 60, 'unit' => 'px' ],
						'typography_font_size_mobile' => [ 'size' => 44, 'unit' => 'px' ],
						'typography_line_height'      => [ 'size' => 92, 'unit' => 'px' ],
						'typography_line_height_mobile' => [ 'size' => 1.1, 'unit' => 'em' ],
						'typography_letter_spacing'   => [ 'size' => -1.6, 'unit' => 'px' ],
					]
				)
				. self::block(
					'shelfgrid/ps-text',
					[
						'text'                   => $r[1],
						'size'                   => 'body',
						'color'                  => 'rgba(255,255,255,0.8)',
						'typography_font_family' => 'Source Sans 3',
						'typography_font_weight' => '500',
						'typography_font_size'   => [ 'size' => 18, 'unit' => 'px' ],
						'typography_line_height' => [ 'size' => 28, 'unit' => 'px' ],
						'_custom_css'            => 'selector { margin-top: 8px !important; }',
					]
				)
				. self::block(
					'shelfgrid/ps-buttons',
					[
						'buttons'                   => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'See the Gallery', 'link' => [ 'url' => '#' ], 'variant' => 'outline' ] ],
						'typography_font_family'    => 'Source Sans 3',
						'typography_font_weight'    => '700',
						'typography_font_size'      => [ 'size' => 11.2, 'unit' => 'px' ],
						'typography_letter_spacing' => [ 'size' => 2.24, 'unit' => 'px' ],
						'typography_text_transform' => 'uppercase',
						'padding'                   => [ 'top' => 16, 'right' => 24, 'bottom' => 16, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
						'radius'                    => [ 'size' => 150, 'unit' => 'px' ],
						'border_width'              => [ 'size' => 2, 'unit' => 'px' ],
						'outline_color'             => '#ffffff',
						'outline_fill_hover'        => '#ffffff',
						'outline_text_hover'        => '#111111',
						'_custom_css'               => 'selector { margin-top: 48px !important; } selector .shelfgrid-ps-btn--outline { border-color: rgba(255,255,255,0.2); }',
					]
				)
			);
		}
		$all['arven'] = [
			'title'       => 'ShelfGrid Slider: Arven (coverflow carousel)',
			'description' => 'Coverflow carousel, four cards per view: each card turns 50° and sinks back per step away from the centre, with shadows; only the active card shows its text.',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => [ 'top' => 144, 'right' => 0, 'bottom' => 144, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'padding_mobile' => [ 'top' => 60, 'right' => 0, 'bottom' => 60, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'background_background' => 'classic',
					'background_color'      => '#111111',
					'custom_css'    => 'selector { background-color: #111111; overflow: hidden; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'        => 'loop',
						'per_page'          => 4,
						'per_page_tablet'   => 3,
						'per_page_mobile'   => 1,
						'gap'               => [ 'size' => 0, 'unit' => 'px' ],
						'focus_center'      => 'yes',
						'carousel_3d'       => 'coverflow',
						'coverflow_rotate'  => 50,
						'coverflow_depth'   => 100,
						'coverflow_target'  => 'slide',
						'coverflow_shadows' => 'yes',
						'inactive_style'    => 'layers',
						'speed'             => 1000,
						'easing'            => 'ease',
						'drag'              => 'yes',
						'autoplay'          => '',
						'arrows'            => 'yes',
						'arrows_position'   => 'sides',
						'arrow_prev'        => $icon( 'arrow-left', 'M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8' ),
						'arrow_next'        => $icon( 'arrow-right', 'M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8' ),
						'arrow_shape'       => 'circle',
						'arrow_size'        => [ 'size' => 48, 'unit' => 'px' ],
						'arrow_icon_size'   => [ 'size' => 16, 'unit' => 'px' ],
						'arrow_offset'      => [ 'size' => 64, 'unit' => 'px' ],
						'arrow_offset_mobile' => [ 'size' => 16, 'unit' => 'px' ],
						'arrow_color'       => '#666666',
						'arrow_bg'          => '#ffffff',
						'arrow_border'      => '#ffffff',
						'arrow_color_hover' => '#111111',
						'arrow_bg_hover'    => '#ffffff',
						'arrow_border_hover' => '#ffffff',
						'pagination'        => '',
						'progress'          => '',
						'auto_anim'         => '',
						'height'            => [ 'size' => 657, 'unit' => 'px' ],
						'height_tablet'     => [ 'size' => 560, 'unit' => 'px' ],
						'height_mobile'     => [ 'size' => 520, 'unit' => 'px' ],
					],
					$s
				)
			),
		];


		/* Metobuild hero (themexriver.com/wp/metobuild, node c8f1cfa): fade, cut-out worker slides in from the right edge, words pop in turn (demo images imported) */
		$media = get_option( 'shelfgrid_ps_metobuild_media', [] );
		$mm    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$ease  = 'cubic-bezier(0.77, 0, 0.175, 1)';
		$dbl   = [ 'library' => 'bootstrap', 'value' => 'chevron-double-right', 'svg' => '<path fill-rule="evenodd" d="M3.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L9.293 8 3.646 2.354a.5.5 0 0 1 0-.708"/><path fill-rule="evenodd" d="M7.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L13.293 8 7.646 2.354a.5.5 0 0 1 0-.708"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$mrows = [
			[ 'Building the<br>future through<br>innovation.', 'h1-img-1.webp' ],
			[ 'Smart solution<br>for modern<br>builds.', 'h1-img-2.webp' ],
			[ 'Reliable<br>construction<br>lasting impact.', 'h1-img-3.webp' ],
		];
		$mark = self::block(
			'shelfgrid/ps-image',
			[
				'image'       => $mm( 'h1-favicon.webp' ),
				'image_size'  => 'full',
				'alt'         => '',
				'_position'   => 'absolute',
				'_ps_fixed'   => 'yes',
				'_pos_right'  => [ 'size' => 0, 'unit' => 'px' ],
				'_pos_bottom' => [ 'size' => 0, 'unit' => 'px' ],
				'_pos_z'      => 4,
				'_custom_css' => 'selector { width: 30% !important; max-width: none !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: 100% !important; height: auto !important; max-width: none !important; display: block; }',
			]
		);
		$s = '';
		foreach ( $mrows as $i => $r ) {
			$s .= self::slide(
				wp_strip_all_tags( str_replace( '<br>', ' ', $r[0] ) ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => 'rgba(0,0,0,0)',
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'_custom_css'            => 'selector { --mb-gx: 40px; padding-left: max(var(--mb-gx), calc((100% - 1400px) / 2)) !important; padding-right: max(var(--mb-gx), calc((100% - 1400px) / 2)) !important; } @media (max-width: 767px) { selector { --mb-gx: 20px; } }',
					'content_padding'        => [ 'top' => 269, 'right' => 0, 'bottom' => 80, 'left' => 0, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_tablet' => [ 'top' => 200, 'right' => 40, 'bottom' => 120, 'left' => 40, 'unit' => 'px', 'isLinked' => false ],
					'content_padding_mobile' => [ 'top' => 150, 'right' => 20, 'bottom' => 120, 'left' => 20, 'unit' => 'px', 'isLinked' => false ],
					'layer_gap'              => [ 'size' => 0, 'unit' => 'px' ],
					'text_color'             => '#ffffff',
				],
				( 0 === $i ? $mark : '' )
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $mm( $r[1] ),
							'image_size'  => 'full',
							'alt'         => '',
							'_position'   => 'absolute',
							'_pos_right'  => [ 'size' => 0, 'unit' => 'px' ],
							'_pos_bottom' => [ 'size' => 0, 'unit' => 'px' ],
							'_pos_z'      => 0,
							'_custom_css' => 'selector { top: 0; width: 70% !important; max-width: none !important; } selector .shelfgrid-ps-image__inner { height: 100%; display: flex; justify-content: flex-end; align-items: flex-end; } selector .shelfgrid-ps-image__img { height: 100% !important; width: auto !important; max-width: 100% !important; max-height: none !important; object-fit: contain; object-position: right bottom; } @media (max-width: 767px) { selector { width: 100% !important; top: 35%; opacity: .45; } }',
						],
						self::layer( 'slide-in-right', 500, 1000, [ 'easing' => $ease ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                  => sprintf( '%02d <span class="shelfgrid-mb-of">/ %02d</span>', $i + 1, count( $mrows ) ),
							'preset'                 => 'none',
							'tag'                    => 'p',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Roboto',
							'typography_font_weight' => '400',
							'typography_font_size'   => [ 'size' => 18, 'unit' => 'px' ],
							'typography_line_height' => [ 'size' => 26, 'unit' => 'px' ],
							'_custom_css'            => 'selector { margin-bottom: 22px !important; transform-origin: left center; } selector .shelfgrid-mb-of { opacity: .4; }',
						],
						self::layer( 'settle-in', 100, 1000, [ 'easing' => $ease ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $r[0],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Teko',
							'typography_font_weight'      => '600',
							'typography_text_transform'   => 'uppercase',
							'typography_font_size'        => [ 'size' => 108, 'unit' => 'px' ],
							'typography_font_size_tablet' => [ 'size' => 70, 'unit' => 'px' ],
							'typography_font_size_mobile' => [ 'size' => 52, 'unit' => 'px' ],
							'typography_line_height'      => [ 'size' => 0.814, 'unit' => 'em' ],
							'typography_letter_spacing'   => [ 'size' => -2.16, 'unit' => 'px' ],
							'_custom_css'                 => 'selector { max-width: 700px !important; margin-bottom: 10px !important; }',
						],
						self::layer( 'pop-alt', 0, 1000, [ 'split' => 'words', 'stagger' => 30, 'easing' => 'cubic-bezier(0.22, 1, 0.36, 1)' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'Top Construction Service Innovates with Advanced Technology, Reducing Costs and Improving Project Timelines.',
							'size'                   => 'body',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Roboto',
							'typography_font_weight' => '400',
							'typography_font_size'   => [ 'size' => 18, 'unit' => 'px' ],
							'typography_line_height' => [ 'size' => 26, 'unit' => 'px' ],
							'_custom_css'            => 'selector { max-width: 600px !important; margin-bottom: 32px !important; transform-origin: left center; }',
						],
						self::layer( 'settle-in', 400, 1000, [ 'easing' => $ease ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Discover More', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $dbl, 'icon_after' => 'yes' ] ],
							'typography_font_family' => 'Roboto',
							'typography_font_weight' => '500',
							'typography_font_size'   => [ 'size' => 16, 'unit' => 'px' ],
							'typography_line_height' => [ 'size' => 16, 'unit' => 'px' ],
							'padding'                => [ 'top' => 6, 'right' => 6, 'bottom' => 6, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
							'radius'                 => [ 'size' => 4, 'unit' => 'px' ],
							'border_width'           => [ 'size' => 0, 'unit' => 'px' ],
							'filled_color'           => '#ffffff',
							'filled_bg'              => '#ff602f',
							'filled_color_hover'     => '#ffffff',
							'filled_bg_hover'        => '#111111',
							'_custom_css'            => 'selector { transform-origin: left center; } selector .shelfgrid-ps-btn { gap: 16px; } selector .shelfgrid-ps-btn__icon { width: 44px; height: 44px; border-radius: 4px; background: #000; color: #fff; display: inline-flex; align-items: center; justify-content: center; transition: background .3s; } selector .shelfgrid-ps-btn__icon svg { width: 16px; height: 16px; } selector .shelfgrid-ps-btn:hover .shelfgrid-ps-btn__icon { background: #ff602f; }',
						],
						self::layer( 'settle-in', 400, 1000, [ 'easing' => $ease ] )
					)
				)
			);
		}
		$all['metobuild'] = [
			'title'       => 'ShelfGrid Slider: Metobuild (construction hero)',
			'description' => 'Fade hero over one blurred site photo: the cut-out worker slides in from the right edge, the title words pop in turn (grow / shrink), number, text and button settle from 1.2; brand mark fixed bottom right (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'                 => 'full',
					'content_width'         => 'full',
					'padding'               => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ],
					'background_background' => 'classic',
					'background_color'      => '#000000',
					'background_image'      => $mm( 'h1-bg-img.webp' ),
					'background_size'       => 'cover',
					'background_position'   => 'center center',
					'custom_css'            => 'selector { position: relative; overflow: hidden; } selector::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 209px; background: linear-gradient(#000, rgba(0,0,0,0)); z-index: 1; pointer-events: none; } selector::after { content: ""; position: absolute; left: 0; bottom: 101px; width: 80%; height: 1px; background: #fff; opacity: .32; z-index: 1; pointer-events: none; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'speed'         => 500,
						'easing'        => 'ease',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 5000,
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => [ 'size' => 1003, 'unit' => 'px' ],
						'height_tablet' => [ 'size' => 860, 'unit' => 'px' ],
						'height_mobile' => [ 'size' => 760, 'unit' => 'px' ],
					],
					$s
				)
			),
		];


		/* Marpixel home 2 (themexriver.com/wp/marpixel/home-2-2, node 679db7b): fade, glass SVG shape intro, pointer drift, blur-in words (demo images imported) */
		$media = get_option( 'shelfgrid_ps_marpixel_media', [] );
		$mp    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$glass = (string) @file_get_contents( SHELFGRID_PS_PATH . 'assets/shapes/marpixel-glass.svg' );
		$btn   = function ( $text, $bg, $hover, $size, $weight, $lh, array $pad, $radius, array $layer = [] ) use ( $px ) {
			return self::block(
				'shelfgrid/ps-buttons',
				array_merge(
					[
						'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => $text, 'link' => [ 'url' => '#' ], 'variant' => 'filled' ] ],
						'typography_font_family' => 'Figtree',
						'typography_font_weight' => (string) $weight,
						'typography_font_size'   => $px( $size ),
						'typography_line_height' => $px( $lh ),
						'padding'                => $pad,
						'radius'                 => $px( $radius ),
						'border_width'           => $px( 0 ),
						'filled_color'           => '#ffffff',
						'filled_bg'              => $bg,
						'filled_color_hover'     => '#ffffff',
						'filled_bg_hover'        => $hover,
					],
					$layer
				)
			);
		};
		$author = self::block(
			'shelfgrid/container',
			[
				'content_width'       => 'full',
				'width'               => [ 'size' => 100, 'unit' => '%' ],
				'padding'             => $box( 0, 0, 0, 0 ),
				'flex_direction'      => 'row',
				'flex_wrap'           => 'nowrap',
				'flex_align_items'    => 'stretch',
				'flex_gap'            => [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ],
			],
			self::block(
				'shelfgrid/ps-image',
				[
					'image'       => $mp( 'authore.jpg' ),
					'image_size'  => 'full',
					'alt'         => 'Ralph Edwards',
					'_custom_css' => 'selector { flex: 0 0 124px; width: 124px !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { width: 124px !important; height: 100% !important; min-height: 166px; max-width: none !important; object-fit: cover; border: 6px solid #d9dde5; border-radius: 16px; box-sizing: border-box; display: block; }',
				]
			)
			. self::block(
				'shelfgrid/container',
				[
					'content_width'         => 'full',
					'width'                 => [ 'size' => 100, 'unit' => '%' ],
					'padding'               => $box( 20, 28, 20, 28 ),
					'flex_direction'        => 'column',
					'flex_align_items'      => 'flex-start',
					'flex_gap'              => [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ],
					'background_background' => 'classic',
					'background_color'      => 'rgba(255,255,255,0.84)',
					'border_radius'         => [ 'top' => 16, 'right' => 16, 'bottom' => 16, 'left' => 16, 'unit' => 'px', 'isLinked' => true ],
					'custom_css'            => 'selector { position: relative; overflow: hidden; z-index: 1; }',
				],
				self::block(
					'shelfgrid/ps-heading',
					[
						'title'                  => 'Team Lead<span class="shelfgrid-mp-at">at axisory</span>',
						'preset'                 => 'none',
						'tag'                    => 'p',
						'color'                  => '#050519',
						'typography_font_family' => 'Figtree',
						'typography_font_weight' => '500',
						'typography_font_size'   => $px( 18 ),
						'typography_line_height' => [ 'size' => 1.09, 'unit' => 'em' ],
						'_custom_css'            => 'selector { margin: 0 0 17px !important; } selector .shelfgrid-mp-at { display: block; font-size: 14px; opacity: .72; margin-top: 5px; }',
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                  => 'Ralph Edwards',
						'preset'                 => 'none',
						'tag'                    => 'h4',
						'color'                  => '#050519',
						'typography_font_family' => 'Figtree',
						'typography_font_weight' => '500',
						'typography_font_size'   => $px( 24 ),
						'typography_line_height' => [ 'size' => 1.09, 'unit' => 'em' ],
						'_custom_css'            => 'selector { margin: 0 0 15px !important; }',
					]
				)
				. $btn( 'Let’s Talk', '#050519', '#e85728', 14, 500, 15.26, $box( 6, 15, 6, 15 ), 4 )
				. self::block(
					'shelfgrid/ps-image',
					[
						'image'       => $mp( 'logo-icon.png' ),
						'image_size'  => 'full',
						'alt'         => '',
						'_position'   => 'absolute',
						'_pos_right'  => $px( -22 ),
						'_pos_bottom' => $px( -9 ),
						'_custom_css' => 'selector { width: 37% !important; max-width: none !important; z-index: -1 !important; pointer-events: none; margin: 0 !important; } selector .shelfgrid-ps-image__img { width: 100% !important; height: auto !important; display: block; }',
					]
				)
			)
		);
		$s = '';
		foreach ( [ 'slider-01.jpg', 'slider-001.jpg', 'slider-002.jpg', 'slider-003.jpg' ] as $i => $file ) {
			$s .= self::slide(
				'Powerful Marketing Solutions ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#020241',
					'bg_image'               => $mp( $file ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'overlay_background'     => 'classic',
					'overlay_color'          => '#020241',
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 0.12 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-end',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 0, 0, 80, 0 ),
					'content_padding_mobile' => $box( 0, 0, 60, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector { --mp-gx: 40px; padding-left: max(var(--mp-gx), calc((100% - 1400px) / 2)) !important; padding-right: max(var(--mp-gx), calc((100% - 1400px) / 2)) !important; } selector > .shelfgrid-ps-bg::after { content: ""; position: absolute; inset: 0; -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px); -webkit-mask-image: radial-gradient(circle, transparent 35%, #000 65%); mask-image: radial-gradient(circle, transparent 35%, #000 65%); pointer-events: none; } @media (max-width: 767px) { selector { --mp-gx: 20px; } }',
				],
				self::block(
					'shelfgrid/ps-shape',
					[
						'svg'    => $glass,
						'fit'    => 'cover',
						'scale'  => 1.05,
						'magnet' => 30,
						'intro'  => 'yes',
					]
				)
				. self::block(
					'shelfgrid/container',
					[
						'content_width'        => 'full',
						'width'                => [ 'size' => 100, 'unit' => '%' ],
						'padding'              => $box( 0, 0, 0, 0 ),
						'flex_direction'       => 'row',
						'flex_wrap'            => 'wrap',
						'flex_justify_content' => 'space-between',
						'flex_align_items'     => 'flex-end',
						'flex_gap'             => [ 'row' => 50, 'column' => 50, 'unit' => 'px', 'isLinked' => true ],
						'custom_css'           => 'selector { position: relative; z-index: 2; }',
					],
					self::block(
						'shelfgrid/container',
						[
							'content_width'    => 'full',
							'width'            => [ 'size' => 711, 'unit' => 'px' ],
							'padding'          => $box( 0, 0, 0, 0 ),
							'flex_direction'   => 'column',
							'flex_align_items' => 'flex-start',
							'flex_gap'         => [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ],
							'custom_css'       => 'selector { max-width: 100%; }',
						],
						self::block(
							'shelfgrid/ps-heading',
							array_merge(
								[
									'title'                       => 'Powerful Marketing Solutions For Modern Brands.',
									'preset'                      => 'none',
									'tag'                         => 0 === $i ? 'h1' : 'h2',
									'color'                       => '#ffffff',
									'typography_font_family'      => 'Figtree',
									'typography_font_weight'      => '700',
									'typography_font_size'        => $px( 72 ),
									'typography_font_size_tablet' => $px( 56 ),
									'typography_font_size_mobile' => $px( 40 ),
									'typography_line_height'      => [ 'size' => 1.055, 'unit' => 'em' ],
									'typography_letter_spacing'   => $px( -0.72 ),
									'_custom_css'                 => 'selector { max-width: 711px !important; margin: 0 0 44px !important; }',
								],
								self::layer( 'blur-fade', 500, 500, [ 'split' => 'words', 'stagger' => 300, 'easing' => 'ease' ] )
							)
						)
						. $btn( 'View Case Studies', '#e85728', '#050519', 16, 600, 20.8, $box( 16, 25, 16, 25 ), 8 )
					)
					. self::block(
						'shelfgrid/container',
						[
							'content_width'    => 'full',
							'width'            => [ 'size' => 420, 'unit' => 'px' ],
							'padding'          => $box( 0, 0, 0, 0 ),
							'flex_direction'   => 'column',
							'flex_align_items' => 'stretch',
							'flex_gap'         => [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ],
							'custom_css'       => 'selector { max-width: 100%; }',
						],
						self::block(
							'shelfgrid/ps-text',
							[
								'text'                   => 'We help businesses maximize profits, manage risks, optimize cash flow, and achieve sustainable financial success today.',
								'size'                   => 'body',
								'color'                  => '#ffffff',
								'typography_font_family' => 'Inter',
								'typography_font_weight' => '400',
								'typography_font_size'   => $px( 18 ),
								'typography_line_height' => $px( 28 ),
								'_custom_css'            => 'selector { max-width: none !important; margin: 0 0 35px !important; }',
							]
						)
						. $author
					)
				)
			);
		}
		$all['marpixel'] = [
			'title'       => 'ShelfGrid Slider: Marpixel (glass shape hero)',
			'description' => 'Fade hero: blurred-edge photo drifting against the pointer, a glass SVG shape (Slider Shape block) whose lines turn into place and colour fades in, blur-in title words, and an author card (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'                 => 'full',
					'content_width'         => 'full',
					'padding'               => $box( 0, 0, 0, 0 ),
					'background_background' => 'classic',
					'background_color'      => '#020241',
					'border_radius'         => [ 'top' => 0, 'right' => 0, 'bottom' => 48, 'left' => 48, 'unit' => 'px', 'isLinked' => false ],
					'custom_css'            => 'selector { position: relative; overflow: hidden; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'speed'         => 500,
						'easing'        => 'ease',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 6000,
						'mouse_drift'   => -30,
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 920 ),
						'height_tablet' => $px( 900 ),
						'height_mobile' => $px( 860 ),
					],
					$s
				)
			),
		];

		/* Forgex index-2 (html.themexriver.com/forgex, .fx-hero-2-area): slide loop, cut-out pushed in from the right, masked line-up text, vertical track pagination (demo images imported) */
		$media = get_option( 'shelfgrid_ps_forgex_media', [] );
		$fx    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$cube  = 'cubic-bezier(0.55, 0.085, 0, 0.99)';
		$chev  = [ 'library' => 'bootstrap', 'value' => 'chevron-right', 'svg' => '<path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$fpag  = self::block(
			'shelfgrid/ps-nav-pagination',
			[
				'style'       => 'track',
				'direction'   => 'column',
				'size'        => $px( 4 ),
				'bar_width'   => $px( 300 ),
				'bar_track'   => 'rgba(255,255,255,0.2)',
				'active'      => '#ffffff',
				'_position'   => 'absolute',
				'_ps_fixed'   => 'yes',
				'_pos_right'  => [ 'size' => 14.5, 'unit' => 'vw' ],
				'_pos_right_tablet' => [ 'size' => 2.5, 'unit' => 'vw' ],
				'_pos_top'    => [ 'size' => 57, 'unit' => '%' ],
				'_pos_center' => 'y',
				'_pos_z'      => 5,
			]
		);
		$frows = [ 'h2-img-1.png', 'h2-img-2.png' ];
		$s     = '';
		foreach ( $frows as $i => $file ) {
			$s .= self::slide(
				'Construction Innovations ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => 'rgba(0,0,0,0)',
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 270, 0, 164, 0 ),
					'content_padding_mobile' => $box( 160, 0, 100, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector { --fx-gx: 40px; padding-left: max(var(--fx-gx), calc((100% - 1240px) / 2)) !important; padding-right: max(var(--fx-gx), calc((100% - 1240px) / 2)) !important; } @media (max-width: 767px) { selector { --fx-gx: 20px; } }',
				],
				( 0 === $i ? $fpag : '' )
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $fx( $file ),
							'image_size'  => 'full',
							'alt'         => '',
							'_position'   => 'absolute',
							'_pos_top'    => $px( 0 ),
							'_pos_z'      => 0,
							'_custom_css' => 'selector { right: max(0px, calc((100% - 1540px) / 2)); bottom: 0; width: auto !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__inner { height: 100%; } selector .shelfgrid-ps-image__img { height: 100% !important; width: auto !important; max-width: none !important; max-height: none !important; object-fit: cover; object-position: left top; display: block; } @media (max-width: 767px) { selector { display: none !important; } }',
						],
						self::layer( 'push-left', 200, 1000, [ 'distance' => 330, 'easing' => $cube ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                  => sprintf( '%02d <span class="shelfgrid-fx-of">/</span> <span class="shelfgrid-fx-of">%02d</span>', $i + 1, count( $frows ) ),
						'preset'                 => 'none',
						'tag'                    => 'p',
						'color'                  => '#ffffff',
						'typography_font_family' => 'Roboto',
						'typography_font_weight' => '500',
						'typography_font_size'   => $px( 18 ),
						'typography_line_height' => $px( 28 ),
						'_custom_css'            => 'selector { margin: 0 0 23px !important; } selector .shelfgrid-fx-of { opacity: .4; }',
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => 'Construction Innovations Drive Future.',
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Teko',
							'typography_font_weight'      => '600',
							'typography_text_transform'   => 'uppercase',
							'typography_font_size'        => $px( 90 ),
							'typography_font_size_tablet' => $px( 70 ),
							'typography_font_size_mobile' => $px( 50 ),
							'typography_line_height'      => [ 'size' => 0.76, 'unit' => 'em' ],
							'typography_letter_spacing'   => $px( -2 ),
							'_custom_css'                 => 'selector { max-width: 510px !important; margin: 0 0 12px !important; }',
						],
						self::layer( 'line-up', 500, 1000, [ 'split' => 'words', 'stagger' => 0, 'easing' => $cube ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'Top Construction Service Innovates with Advanced Technology, Reducing Costs and Improving Project Timelines.',
							'size'                   => 'body',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Roboto',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => $px( 28 ),
							'_custom_css'            => 'selector { max-width: 510px !important; margin: 0 0 25px !important; }',
						],
						self::layer( 'line-up', 800, 1000, [ 'easing' => $cube ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Discover More', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $chev, 'icon_after' => 'yes' ] ],
							'typography_font_family' => 'Roboto',
							'typography_font_weight' => '500',
							'typography_font_size'   => $px( 16 ),
							'typography_line_height' => [ 'size' => 1, 'unit' => 'em' ],
							'padding'                => $box( 19, 27, 19, 27 ),
							'radius'                 => $px( 8 ),
							'border_width'           => $px( 0 ),
							'filled_color'           => '#ffffff',
							'filled_bg'              => '#fc5220',
							'filled_color_hover'     => '#fc5220',
							'filled_bg_hover'        => '#ffffff',
							'_custom_css'            => 'selector .shelfgrid-ps-btn { gap: 10px; } selector .shelfgrid-ps-btn__icon svg { width: 13px; height: 13px; }',
						],
						self::layer( 'line-up', 1000, 1000, [ 'easing' => $cube ] )
					)
				)
			);
		}
		$all['forgex'] = [
			'title'       => 'ShelfGrid Slider: Forgex (construction hero 2)',
			'description' => 'Slide loop over one blurred site photo: the cut-out pushes in from the right inside its box, title lines, text and button rise out of their own lines, a vertical track pagination marks the slide (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'                 => 'full',
					'content_width'         => 'full',
					'padding'               => $box( 0, 0, 0, 0 ),
					'background_background' => 'classic',
					'background_color'      => '#111111',
					'background_image'      => $fx( 'h2-bg-1.png' ),
					'background_size'       => 'cover',
					'background_position'   => 'center center',
					'border_radius'         => [ 'top' => 0, 'right' => 0, 'bottom' => 32, 'left' => 32, 'unit' => 'px', 'isLinked' => false ],
					'custom_css'            => 'selector { position: relative; overflow: hidden; } selector::after { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 270px; background: linear-gradient(180deg, #000 0%, rgba(0,0,0,0) 100%); z-index: 1; pointer-events: none; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'loop',
						'speed'         => 500,
						'easing'        => 'ease',
						'autoplay'      => 'yes',
						'interval'      => 4000,
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 838 ),
						'height_tablet' => $px( 760 ),
						'height_mobile' => $px( 640 ),
					],
					$s
				)
			),
		];


		/* Tekz index-1 (html.themexriver.com/tekz, #tz-hero-slider): fade, orbiting dot on a big circle, ring + blob drop in, tilted photo collage, stacked up/down arrows (no numbers) (demo images imported) */
		$media = get_option( 'shelfgrid_ps_tekz_media', [] );
		$tz    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$pc    = function ( $n ) {
			return [ 'size' => $n, 'unit' => '%' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$zero  = [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ];
		$swing = 'cubic-bezier(0.61, -0.63, 0.46, 1.48)';
		$bi    = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$orbit = '<svg viewBox="0 0 1040 1040" fill="none" xmlns="http://www.w3.org/2000/svg"><circle class="shape-path" cx="520" cy="520" r="518.5" stroke="url(#shelfgrid-tz-ring-grad)" stroke-width="3"/><defs><linearGradient id="shelfgrid-tz-ring-grad" x1="925" y1="227.5" x2="194.5" y2="945.5" gradientUnits="userSpaceOnUse"><stop stop-color="#CBBAFF"/><stop offset="0.259607" stop-color="#7A7099" stop-opacity="0"/></linearGradient></defs><g class="shape-orbit"><circle r="12" fill="#683BF2" stroke="#683BF2"/><circle r="8.5" fill="white"/></g></svg>';
		$ring  = '<svg viewBox="0 0 782 782" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="391" cy="391" r="331" stroke="#EDE7FF" stroke-width="120"/></svg>';
		$deco  = function ( $file, array $pos, $css, array $layer = [] ) use ( $tz ) {
			$w = [ 's-shape1.png' => 1180, 's-shape2.png' => 1787, 's-shape3.png' => 1203 ][ $file ] ?? 600;
			return self::block(
				'shelfgrid/ps-image',
				array_merge(
					[
						'image'      => $tz( $file ),
						'image_size' => 'full',
						'alt'        => '',
						'_position'  => 'absolute',
						'_pos_z'     => 0,
						'_custom_css' => 'selector { width: ' . $w . 'px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__inner { width: 100%; } selector .shelfgrid-ps-image__img { width: ' . $w . 'px !important; height: auto !important; max-width: none !important; display: block; } ' . $css,
					] + $pos,
					$layer
				)
			);
		};
		$photo = function ( $file, array $pos, $w, $h, $css, array $layer ) use ( $tz, $px ) {
			return self::block(
				'shelfgrid/ps-image',
				array_merge(
					[
						'image'      => $tz( $file ),
						'image_size' => 'full',
						'alt'        => '',
						'_position'  => 'absolute',
						'_custom_css' => 'selector { width: ' . $w . 'px !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { width: ' . $w . 'px !important; height: ' . $h . 'px !important; max-width: none !important; object-fit: cover; display: block; } ' . $css,
					] + $pos,
					$layer
				)
			);
		};
		$avatars = '';
		foreach ( [ 'tst1.jpg', 'tst2.jpg', 'tst3.jpg', 'tst4.jpg', 'tst5.jpg', 'tst6.jpg' ] as $k => $f ) {
			$avatars .= self::block(
				'shelfgrid/ps-image',
				[
					'image'       => $tz( $f ),
					'image_size'  => 'full',
					'alt'         => '',
					'_custom_css' => 'selector { flex: 0 0 54px; width: 54px !important; max-width: none !important; margin: 0 0 0 ' . ( $k ? '-20px' : '0' ) . ' !important; transition: transform .4s ease-in-out; } selector:hover { transform: scale(1.1); } selector .shelfgrid-ps-image__img { width: 54px !important; height: 54px !important; max-width: none !important; object-fit: cover; border: 2px solid #fff; border-radius: 50%; box-sizing: border-box; display: block; }',
				]
			);
		}
		$avatars .= self::block(
			'shelfgrid/ps-heading',
			[
				'title'                  => '+',
				'preset'                 => 'none',
				'tag'                    => 'span',
				'color'                  => '#ffffff',
				'typography_font_family' => 'Inter',
				'typography_font_weight' => '400',
				'typography_font_size'   => $px( 24 ),
				'_custom_css'            => 'selector { flex: 0 0 54px; width: 54px !important; height: 54px; margin: 0 0 0 -20px !important; border: 2px solid #fff; border-radius: 50%; background: #683bf2; display: flex; align-items: center; justify-content: center; box-sizing: border-box; } selector .shelfgrid-ps-heading__title { line-height: .75; margin: 0; }',
			]
		);
		$collage = self::block(
			'shelfgrid/container',
			[
				'content_width' => 'full',
				'width'         => $px( 629 ),
				'min_height'    => $px( 554 ),
				'padding'       => $box( 0, 0, 0, 0 ),
				'custom_css'    => 'selector { position: relative; max-width: 100%; flex: 0 0 auto; } @media (max-width: 1199px) { selector { margin: 0 auto; } }',
			],
			$photo( 'hs3.jpg', [ '_pos_left' => $px( 0 ), '_pos_bottom' => $px( 0 ) ], 316, 397, 'selector { transform-origin: top right; } selector .shelfgrid-ps-image__img { border-radius: 15px; }', self::layer( 'tilt-in', 800, 700, [ 'distance' => 20, 'easing' => 'ease-in-out' ] ) )
			. $photo( 'hs2.jpg', [ '_pos_right' => $px( 0 ), '_pos_top' => $px( 0 ) ], 350, 448, 'selector { transform-origin: top right; } selector .shelfgrid-ps-image__img { border-radius: 15px; }', self::layer( 'tilt-in-ccw', 1000, 700, [ 'distance' => 20, 'easing' => 'ease-in-out' ] ) )
			. $photo( 'hs1.png', [ '_pos_left' => $px( 135 ), '_pos_top' => $px( 40 ) ], 173, 144, 'selector { z-index: 3 !important; } selector .shelfgrid-ps-image__img { border: 2px solid #fff; border-radius: 21px; box-shadow: 0 10px 24px rgba(0,0,0,.12); box-sizing: border-box; }', self::layer( 'spin-in', 1300, 700, [ 'easing' => 'ease-in-out' ] ) )
			. self::block(
				'shelfgrid/container',
				array_merge(
					[
						'content_width'        => 'full',
						'width'                => $px( 305 ),
						'min_height'           => $px( 96 ),
						'padding'              => $box( 0, 0, 0, 0 ),
						'flex_direction'       => 'row',
						'flex_wrap'            => 'nowrap',
						'flex_justify_content' => 'center',
						'flex_align_items'     => 'center',
						'flex_gap'             => $zero,
						'custom_css'           => 'selector { position: absolute !important; right: 0; bottom: 0; z-index: 3; border: 1px solid #fff; border-radius: 15px; -webkit-backdrop-filter: blur(100px); backdrop-filter: blur(100px); } @media (max-width: 1199px) { selector { left: 0; margin: 0 auto; } }',
					],
					self::layer( 'fade-left', 1200, 1000, [ 'distance' => 50, 'easing' => $swing ] )
				),
				$avatars
			)
		);
		$text = self::block(
			'shelfgrid/container',
			[
				'content_width'    => 'full',
				'width'            => $px( 575 ),
				'padding'          => $box( 0, 0, 0, 0 ),
				'flex_direction'   => 'column',
				'flex_align_items' => 'flex-start',
				'flex_gap'         => $zero,
				'custom_css'       => 'selector { max-width: 100%; } @media (max-width: 1199px) { selector { align-items: center; text-align: center; } }',
			],
			self::block(
				'shelfgrid/ps-heading',
				array_merge(
					[
						'title'                     => '<span class="shelfgrid-tz-bolt"></span>Welcome to Tekz IT Solution',
						'preset'                    => 'none',
						'tag'                       => 'p',
						'color'                     => '#683bf2',
						'typography_font_family'    => 'Inter',
						'typography_font_weight'    => '700',
						'typography_font_size'      => $px( 14 ),
						'typography_line_height'    => $px( 30 ),
						'typography_text_transform' => 'uppercase',
						'_custom_css'               => 'selector { margin: 0 0 22px !important; } selector .shelfgrid-ps-heading__title { display: flex; align-items: center; gap: 15px; } selector .shelfgrid-tz-bolt { flex: 0 0 30px; width: 30px; height: 30px; border-radius: 50%; background: #683bf2; position: relative; } selector .shelfgrid-tz-bolt::before { content: ""; position: absolute; inset: 7px; background: #fff; -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 16 16%27%3E%3Cpath d=%27M11.251.068a.5.5 0 0 1 .227.58L9.677 6.5H13a.5.5 0 0 1 .364.843l-8 8.5a.5.5 0 0 1-.842-.49L6.323 9.5H3a.5.5 0 0 1-.364-.843l8-8.5a.5.5 0 0 1 .615-.09z%27/%3E%3C/svg%3E") center / contain no-repeat; mask: url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 16 16%27%3E%3Cpath d=%27M11.251.068a.5.5 0 0 1 .227.58L9.677 6.5H13a.5.5 0 0 1 .364.843l-8 8.5a.5.5 0 0 1-.842-.49L6.323 9.5H3a.5.5 0 0 1-.364-.843l8-8.5a.5.5 0 0 1 .615-.09z%27/%3E%3C/svg%3E") center / contain no-repeat; }',
					],
					self::layer( 'fade-left', 700, 700, [ 'distance' => 50, 'easing' => 'ease-in-out' ] )
				)
			)
			. self::block(
				'shelfgrid/ps-heading',
				array_merge(
					[
						'title'                       => 'We Build Ideas Driven by the Future.',
						'preset'                      => 'none',
						'tag'                         => 'h1',
						'color'                       => '#1a1a1a',
						'typography_font_family'      => 'Inter',
						'typography_font_weight'      => '700',
						'typography_font_size'        => $px( 54 ),
						'typography_font_size_tablet' => $px( 45 ),
						'typography_font_size_mobile' => $px( 40 ),
						'typography_line_height'      => [ 'size' => 1.333, 'unit' => 'em' ],
						'_custom_css'                 => 'selector { max-width: 575px !important; margin: 0 !important; }',
					],
					self::layer( 'line-grow', 700, 1000, [ 'split' => 'wordlines', 'stagger' => 200, 'easing' => $swing ] )
				)
			)
			. self::block(
				'shelfgrid/ps-text',
				array_merge(
					[
						'text'                   => 'we understand the importance of financial planning for individuals and businesses alike.',
						'size'                   => 'body',
						'color'                  => '#74787c',
						'typography_font_family' => 'Inter',
						'typography_font_weight' => '400',
						'typography_font_size'   => $px( 18 ),
						'typography_line_height' => $px( 28 ),
						'_custom_css'            => 'selector { max-width: 575px !important; margin: 18px 0 0 !important; transform-origin: left; }',
					],
					self::layer( 'fade-up', 1200, 1200, [ 'distance' => 20, 'easing' => $swing ] )
				)
			)
			. self::block(
				'shelfgrid/ps-buttons',
				array_merge(
					[
						'buttons'                => [
							[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Get Started', 'link' => [ 'url' => '#' ], 'variant' => 'filled' ],
							[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Hotline: +(733)-860-2906', 'link' => [ 'url' => 'tel:+7338602906' ], 'variant' => 'text' ],
						],
						'typography_font_family' => 'Inter',
						'typography_font_weight' => '700',
						'typography_font_size'   => $px( 16 ),
						'typography_line_height' => [ 'size' => 1.555, 'unit' => 'em' ],
						'padding'                => $box( 15, 35, 15, 35 ),
						'radius'                 => $px( 100 ),
						'border_width'           => $px( 0 ),
						'filled_color'           => '#ffffff',
						'filled_bg'              => '#683bf2',
						'filled_color_hover'     => '#ffffff',
						'filled_bg_hover'        => '#1a1a1a',
						'_custom_css'            => 'selector { margin: 35px 0 0 !important; } selector .shelfgrid-ps-buttons__list, selector > div { gap: 15px 30px; } selector .shelfgrid-ps-btn--text { padding: 0 !important; color: #1a1a1a; text-decoration: none !important; border: 0 !important; background: none !important; box-shadow: none !important; } selector .shelfgrid-ps-btn--text::before, selector .shelfgrid-ps-btn--text::after { display: none !important; } selector .shelfgrid-ps-btn--text:hover { color: #683bf2; }',
					],
					self::layer( 'fade-left', 1500, 1200, [ 'distance' => 50, 'easing' => $swing ] )
				)
			)
		);
		$arrows = self::block(
			'shelfgrid/ps-nav-arrows',
			[
				'direction'    => 'column',
				'next_first'   => 'yes',
				'shape'        => 'circle',
				'prev_icon'    => $bi( 'arrow-down', 'M8 1a.5.5 0 0 1 .5.5v11.793l3.146-3.147a.5.5 0 0 1 .708.708l-4 4a.5.5 0 0 1-.708 0l-4-4a.5.5 0 0 1 .708-.708L7.5 13.293V1.5A.5.5 0 0 1 8 1' ),
				'next_icon'    => $bi( 'arrow-up', 'M8 15a.5.5 0 0 0 .5-.5V2.707l3.146 3.147a.5.5 0 0 0 .708-.708l-4-4a.5.5 0 0 0-.708 0l-4 4a.5.5 0 1 0 .708.708L7.5 2.707V14.5a.5.5 0 0 0 .5.5' ),
				'size'         => $px( 50 ),
				'icon_size'    => $px( 20 ),
				'gap'          => $px( 30 ),
				'color'        => '#683bf2',
				'bg'           => 'rgba(241,237,255,0)',
				'border'       => 'rgba(241,237,255,0)',
				'color_hover'  => '#ffffff',
				'bg_hover'     => '#683bf2',
				'border_hover' => '#683bf2',
				'_position'    => 'absolute',
				'_ps_fixed'    => 'yes',
				'_pos_left'    => $px( 0 ),
				'_pos_top'     => $pc( 50 ),
				'_pos_center'  => 'y',
				'_pos_z'       => 6,
				'_custom_css'  => 'selector { width: 105px !important; padding: 58px 0; display: flex; justify-content: center; background: #fff; border-radius: 0 20px 20px 0; box-shadow: 0 4px 36px rgba(24,17,44,.22); } @media (max-width: 1199px) { selector { display: none !important; } }',
			]
		);
		$s = '';
		for ( $i = 0; $i < 3; $i++ ) {
			$s .= self::slide(
				'Tekz ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#ffffff',
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => $pc( 100 ),
					'content_padding'        => $box( 268, 0, 122, 0 ),
					'content_padding_tablet' => $box( 200, 0, 60, 0 ),
					'content_padding_mobile' => $box( 160, 0, 40, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#1a1a1a',
					'_custom_css'            => 'selector { --tz-gx: 40px; padding-left: max(var(--tz-gx), calc((100% - 1290px) / 2)) !important; padding-right: max(var(--tz-gx), calc((100% - 1290px) / 2)) !important; } @media (max-width: 767px) { selector { --tz-gx: 15px; } }',
				],
				( 0 === $i ? $arrows : '' )
				. self::block(
					'shelfgrid/ps-shape',
					[
						'svg'         => $orbit,
						'fit'         => 'inline',
						'width'       => $px( 1040 ),
						'orbit'       => 14,
						'intro'       => '',
						'_position'   => 'absolute',
						'_pos_left'   => $px( 30 ),
						'_pos_top'    => $px( 30 ),
						'_pos_z'      => 0,
						'_custom_css' => 'selector { width: 1040px !important; max-width: none !important; margin: 0 !important; pointer-events: none; }',
					]
				)
				. self::block(
					'shelfgrid/ps-shape',
					array_merge(
						[
							'svg'         => $ring,
							'fit'         => 'inline',
							'width'       => $px( 782 ),
							'intro'       => '',
							'_position'   => 'absolute',
							'_pos_left'   => $pc( -8 ),
							'_pos_top'    => $pc( -36 ),
							'_pos_z'      => 0,
							'_custom_css' => 'selector { width: 782px !important; max-width: none !important; margin: 0 !important; pointer-events: none; }',
						],
						self::layer( 'drop-in', 0, 1500, [ 'distance' => 620, 'easing' => $swing ] )
					)
				)
				. $deco( 's-shape2.png', [ '_pos_right' => $pc( -15 ), '_pos_bottom' => $pc( -80 ) ], '' )
				. $deco( 's-shape3.png', [ '_pos_right' => $pc( -5 ), '_pos_bottom' => $pc( -14 ) ], '' )
				. $deco( 's-shape1.png', [ '_pos_right' => $pc( -1 ), '_pos_bottom' => $pc( -10 ) ], 'selector .shelfgrid-ps-image__img { opacity: .05; mix-blend-mode: soft-light; }', self::layer( 'rise', 0, 1500, [ 'distance' => 872, 'easing' => $swing ] ) )
				. self::block(
					'shelfgrid/container',
					[
						'content_width'        => 'full',
						'width'                => $pc( 100 ),
						'padding'              => $box( 0, 0, 0, 0 ),
						'flex_direction'       => 'row',
						'flex_wrap'            => 'wrap',
						'flex_justify_content' => 'space-between',
						'flex_align_items'     => 'center',
						'flex_gap'             => [ 'row' => 30, 'column' => 40, 'unit' => 'px', 'isLinked' => false ],
						'custom_css'           => 'selector { position: relative; z-index: 2; } @media (max-width: 1199px) { selector { justify-content: center; } }',
					],
					$text . $collage
				)
			);
		}
		$all['tekz'] = [
			'title'       => 'ShelfGrid Slider: Tekz (IT hero, orbit + collage)',
			'description' => 'Light fade hero: a dot orbits a big gradient circle (Slider Shape, Orbit Time), a ring and a blob drop in, title lines grow up one after another, two photos swing upright, a chart card spins in, an avatar bar slides in; stacked up/down arrows on a white tab, no numbers (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'                 => 'full',
					'content_width'         => 'full',
					'padding'               => $box( 0, 0, 0, 0 ),
					'background_background' => 'classic',
					'background_color'      => '#ffffff',
					'custom_css'            => 'selector { position: relative; overflow: hidden; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'speed'         => 1000,
						'easing'        => 'ease',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 4000,
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 969 ),
						'height_tablet' => $px( 1180 ),
						'height_mobile' => $px( 1100 ),
					],
					$s
				)
			),
		];


		/* Tekz index-4 (#tz-hero4) + index-5 (#tz-hero5): shared helpers */
		$media = get_option( 'shelfgrid_ps_tekz45_media', [] );
		$t45   = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$swing = 'cubic-bezier(0.61, -0.63, 0.46, 1.48)';
		$bi    = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$shade = [
			'overlay_background'     => 'gradient',
			'overlay_color'          => 'rgba(5,9,26,0)',
			'overlay_color_stop'     => [ 'unit' => '%', 'size' => 0 ],
			'overlay_color_b'        => '#05091a',
			'overlay_color_b_stop'   => [ 'unit' => '%', 'size' => 100 ],
			'overlay_gradient_angle' => [ 'unit' => 'deg', 'size' => 270 ],
			'overlay_opacity'        => [ 'unit' => 'px', 'size' => 1 ],
		];
		$pill  = function ( $text, $pad, array $extra, array $layer ) use ( $px ) {
			return self::block(
				'shelfgrid/ps-buttons',
				array_merge(
					[
						'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => $text, 'link' => [ 'url' => '#' ], 'variant' => 'filled' ] + $extra ],
						'typography_font_family' => 'Inter',
						'typography_font_weight' => '700',
						'typography_font_size'   => $px( 16 ),
						'typography_line_height' => [ 'size' => 1.555, 'unit' => 'em' ],
						'padding'                => $pad,
						'radius'                 => $px( 100 ),
						'border_width'           => $px( 0 ),
						'filled_color'           => '#ffffff',
						'filled_bg'              => '#683bf2',
						'filled_color_hover'     => '#683bf2',
						'filled_bg_hover'        => '#ffffff',
					],
					$layer
				)
			);
		};

		/* Tekz 4: fade; photo spins & settles, purple ring rises at bottom-left, title lines unblur from a stretch; no number pagination (user) */
		$ring4 = '<svg viewBox="0 0 917 917" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="458.5" cy="458.5" r="383.5" stroke="#683BF2" stroke-width="150"/></svg>';
		$s = '';
		foreach ( [ 'hero-4_1.jpg', 'hero-3_1.jpg', 'hero-3_2.jpg' ] as $i => $file ) {
			$s .= self::slide(
				'Digital Transformation ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#05091a',
					'bg_image'               => $t45( $file ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'ken_burns'              => 'spin-settle',
					'ken_burns_scale'        => 1.5,
					'ken_burns_duration'     => [ 'size' => 1.5, 'unit' => 's' ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 340, 0, 178, 0 ),
					'content_padding_tablet' => $box( 280, 0, 120, 0 ),
					'content_padding_mobile' => $box( 200, 0, 140, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector { --t4-gx: 40px; padding-left: max(var(--t4-gx), calc((100% - 1420px) / 2)) !important; padding-right: max(var(--t4-gx), calc((100% - 1420px) / 2)) !important; } @media (max-width: 767px) { selector { --t4-gx: 15px; } }',
				] + $shade,
				self::block(
					'shelfgrid/ps-shape',
					array_merge(
						[
							'svg'         => $ring4,
							'fit'         => 'inline',
							'intro'       => '',
							'_position'   => 'absolute',
							'_pos_left'   => [ 'size' => -10, 'unit' => '%' ],
							'_pos_bottom' => [ 'size' => -50, 'unit' => '%' ],
							'_pos_z'      => 1,
							'_custom_css' => 'selector { width: 917px !important; max-width: none !important; margin: 0 !important; pointer-events: none; mix-blend-mode: multiply; }',
						],
						self::layer( 'rise', 0, 1200, [ 'distance' => 502, 'easing' => $swing ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => 'Crafting Business From 1991',
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Inter',
							'typography_font_weight'    => '600',
							'typography_font_size'      => $px( 16 ),
							'typography_line_height'    => $px( 25 ),
							'typography_letter_spacing' => $px( 2 ),
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => 'selector { position: relative; z-index: 2; margin: 0 0 25px !important; } selector .shelfgrid-ps-heading__title { position: relative; display: inline-block; padding-bottom: 13px; } selector .shelfgrid-ps-heading__title::before { content: ""; position: absolute; left: 0; bottom: 0; height: 2px; width: 0; background: #c1ccee; transition: width .8s ease-in-out; } .is-active selector .shelfgrid-ps-heading__title::before { width: 100%; transition-delay: 1.5s; }',
						],
						self::layer( 'fade-left', 0, 1500, [ 'distance' => 50, 'easing' => 'ease-in-out' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => 'Digital Transformation with Cutting-Edge IT &amp; Cloud Solutions',
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Inter',
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 60 ),
							'typography_font_size_mobile' => $px( 36 ),
							'typography_line_height'      => [ 'size' => 1.367, 'unit' => 'em' ],
							'_custom_css'                 => 'selector { position: relative; z-index: 2; max-width: 695px !important; margin: 0 !important; }',
						],
						self::layer( 'blur-stretch', 700, 800, [ 'split' => 'wordlines', 'stagger' => 200, 'easing' => 'cubic-bezier(0.4, -0.5, 0.1, 1.48)' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'Our expert business consulting services drive sustainable growth, enhance operational efficiency, and provide strategic insights...',
							'size'                   => 'body',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Inter',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => $px( 28 ),
							'_custom_css'            => 'selector { position: relative; z-index: 2; max-width: 695px !important; margin: 20px 0 45px !important; }',
						],
						self::layer( 'fade-up', 1100, 1200, [ 'distance' => 80, 'easing' => $swing ] )
					)
				)
				. $pill(
					'View Our Services',
					$box( 16, 40, 16, 40 ),
					[ 'icon' => $bi( 'arrow-up-right', 'M14 2.5a.5.5 0 0 0-.5-.5h-6a.5.5 0 0 0 0 1h4.793L2.146 13.146a.5.5 0 0 0 .708.708L13 3.707V8.5a.5.5 0 0 0 1 0z' ), 'icon_after' => 'yes' ],
					array_merge( [ '_custom_css' => 'selector { position: relative; z-index: 2; } selector .shelfgrid-ps-btn { gap: 6px; white-space: nowrap; } selector .shelfgrid-ps-btn__icon svg { width: 13px; height: 13px; transition: transform .2s ease-in-out; } selector .shelfgrid-ps-btn:hover .shelfgrid-ps-btn__icon svg { transform: rotate(45deg) translateX(2px); }' ], self::layer( 'fade-up', 1200, 1200, [ 'distance' => 80, 'easing' => $swing ] ) )
				)
			);
		}
		$all['tekz-4'] = [
			'title'       => 'ShelfGrid Slider: Tekz 4 (spin-settle photo hero)',
			'description' => 'Dark fade hero: each photo spins back from 1.5× / 15° (Ken Burns "Spin & settle"), a purple ring rises at the bottom left, the slug underline draws, title lines unblur from a stretch; no pagination (demo images imported).',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'         => 'full',
					'transition'    => 'fade',
					'speed'         => 1000,
					'easing'        => 'ease',
					'rewind'        => 'yes',
					'autoplay'      => 'yes',
					'interval'      => 4000,
					'arrows'        => '',
					'pagination'    => '',
					'progress'      => '',
					'auto_anim'     => '',
					'height'        => $px( 1005 ),
					'height_tablet' => $px( 860 ),
					'height_mobile' => $px( 760 ),
				],
				$s
			),
		];

		/* Tekz 5: boxed fade (80px frame, top corners 20); photo unblurs & unstretches, title lines flip out, button grows up; white round arrows at the sides */
		$s = '';
		for ( $i = 0; $i < 3; $i++ ) {
			$s .= self::slide(
				'Make Business Unique ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#05091a',
					'bg_image'               => $t45( 'hero-5_1.jpg' ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'ken_burns'              => 'unblur',
					'ken_burns_duration'     => [ 'size' => 2, 'unit' => 's' ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 280, 0, 185, 0 ),
					'content_padding_tablet' => $box( 280, 0, 150, 0 ),
					'content_padding_mobile' => $box( 210, 0, 120, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector { --t5-gx: 40px; padding-left: max(var(--t5-gx), calc((100% - 1290px) / 2 - var(--t5-frame, 0px))) !important; padding-right: max(var(--t5-gx), calc((100% - 1290px) / 2)) !important; } @media (min-width: 1600px) { selector { --t5-frame: 0px; } } @media (max-width: 767px) { selector { --t5-gx: 15px; } }',
				] + $shade,
				( 0 === $i ? self::block(
					'shelfgrid/ps-nav-arrows',
					[
						'direction'    => 'spread',
						'shape'        => 'circle',
						'prev_icon'    => $bi( 'arrow-left', 'M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8' ),
						'next_icon'    => $bi( 'arrow-right', 'M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8' ),
						'size'         => $px( 60 ),
						'size_mobile'  => $px( 45 ),
						'icon_size'    => $px( 16 ),
						'color'        => '#74787c',
						'bg'           => '#ffffff',
						'border'       => '#ffffff',
						'color_hover'  => '#683bf2',
						'bg_hover'     => '#ffffff',
						'border_hover' => '#ffffff',
						'_position'    => 'absolute',
						'_ps_fixed'    => 'yes',
						'_pos_left'    => $px( 40 ),
						'_pos_right'   => $px( 40 ),
						'_pos_left_mobile'  => $px( 15 ),
						'_pos_right_mobile' => $px( 15 ),
						'_pos_top'     => [ 'size' => 50.7, 'unit' => '%' ],
						'_pos_center'  => 'y',
						'_pos_z'       => 6,
						'_custom_css'  => 'selector .shelfgrid-ps-nav-arrow { transition: transform .3s ease-in-out, color .3s; } selector .shelfgrid-ps-nav-arrow:hover { transform: scale(1.1); }',
					]
				) : '' )
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => '<span class="shelfgrid-t5-hi">Welcome!</span> Start Growing Your Business Today',
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Inter',
							'typography_font_weight'    => '600',
							'typography_font_size'      => $px( 14 ),
							'typography_line_height'    => $px( 22 ),
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => 'selector { margin: 0 0 12px !important; } selector .shelfgrid-t5-hi { color: #683bf2; font-weight: 700; }',
						],
						self::layer( 'fade-left', 0, 1500, [ 'distance' => 50, 'easing' => $swing ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => 'Make Business Unique With Great Ideas',
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Inter',
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 54 ),
							'typography_font_size_mobile' => $px( 40 ),
							'typography_line_height'      => [ 'size' => 1.435, 'unit' => 'em' ],
							'_custom_css'                 => 'selector { max-width: 610px !important; margin: 0 0 22px !important; }',
						],
						self::layer( 'flip-stretch', 700, 1200, [ 'split' => 'wordlines', 'stagger' => 200, 'easing' => 'cubic-bezier(0.55, 0.085, 0, 0.99)' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'Porttitor ornare fermentum aliquam pharetra facilisis gravida risus suscipit Dui feugiat fusce conubia ridiculus tristique parturient',
							'size'                   => 'body',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Inter',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 16 ),
							'typography_line_height' => [ 'size' => 1.555, 'unit' => 'em' ],
							'_custom_css'            => 'selector { max-width: 590px !important; margin: 0 0 45px !important; }',
						],
						self::layer( 'fade-up', 800, 800, [ 'distance' => 20, 'easing' => $swing ] )
					)
				)
				. $pill( 'Get Consultant', $box( 15, 35, 15, 35 ), [], array_merge( [ '_custom_css' => 'selector { transform-origin: bottom; }' ], self::layer( 'grow-up', 1200, 800, [ 'easing' => $swing ] ) ) )
			);
		}
		$all['tekz-5'] = [
			'title'       => 'ShelfGrid Slider: Tekz 5 (boxed unblur hero)',
			'description' => 'Boxed fade hero (80px frame on wide screens, rounded top corners): the photo unblurs and unstretches from the left (Ken Burns "Unblur & unstretch"), title lines flip out, the button grows up; white round arrows at both sides (demo image imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'          => 'full',
					'content_width'  => 'full',
					'padding'        => $box( 80, 80, 0, 80 ),
					'padding_laptop' => $box( 0, 0, 0, 0 ),
					'padding_tablet' => $box( 0, 0, 0, 0 ),
					'padding_mobile' => $box( 0, 0, 0, 0 ),
					'custom_css'     => 'selector > * { border-radius: 20px 20px 0 0; overflow: hidden; } @media (max-width: 1599px) { selector { padding: 0 !important; } selector > * { border-radius: 0; } }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'speed'         => 1000,
						'easing'        => 'ease',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 4000,
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 825 ),
						'height_tablet' => $px( 860 ),
						'height_mobile' => $px( 720 ),
					],
					$s
				)
			),
		];


		/* Choicy home-3 testimonial (.chy-testimonial-4-area): slide loop, a green circle swings in behind each quote, outlined round arrows outside the box (demo images imported) */
		$media = get_option( 'shelfgrid_ps_choicy_media', [] );
		$cy    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$zero  = [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ];
		$bi    = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$quote = 'When an unknown printer took A galley of type and scrambled it to make a type specimen Book. It has survived not only Five centuries.';
		$s     = '';
		foreach ( [ [ 'charli hapan', 't3-person-1.png' ], [ 'john week', 't3-person-2.png' ] ] as $i => $row ) {
			// Fixed slide id: Custom CSS "selector" becomes ".shelfgrid-prime-slider .shelfgrid-prime-slide.<id>", which a
			// ".is-active >" prefix can never match, so the active rule names the slide class directly.
			$sid = substr( md5( wp_generate_uuid4() ), 0, 7 );
			$s  .= self::slide(
				ucwords( $row[0] ),
				[
					'_id'                    => $sid,
					'bg_background'          => 'classic',
					'bg_color'               => 'rgba(0,0,0,0)',
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 60, 137, 30, 167 ),
					'content_padding_laptop' => $box( 60, 100, 30, 87 ),
					'content_padding_tablet' => $box( 60, 100, 30, 87 ),
					'content_padding_mobile' => $box( 60, 55, 30, 55 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#262524',
					'_custom_css'            => 'selector::after { content: ""; position: absolute; left: 500px; top: 0; z-index: 0; width: 500px; height: 500px; border-radius: 50%; background: #e5ffef; transform: scale(.5); transition: left 1s cubic-bezier(.76,.22,.39,.84), transform 1s cubic-bezier(.76,.22,.39,.84); pointer-events: none; } .splide__slide.is-active > .shelfgrid-psl-' . $sid . '::after { left: 70px; transform: scale(1); } @media (max-width: 991px) { selector::after { left: 200px; } } @media (max-width: 767px) { selector::after { width: 280px; height: 280px; } }',
				],
				self::block(
					'shelfgrid/container',
					[
						'content_width'    => 'full',
						'width'            => [ 'size' => 100, 'unit' => '%' ],
						'padding'          => $box( 0, 0, 0, 0 ),
						'flex_direction'   => 'row',
						'flex_wrap'        => 'nowrap',
						'flex_wrap_mobile' => 'wrap',
						'flex_align_items' => 'flex-start',
						'flex_gap'         => [ 'row' => 40, 'column' => 40, 'unit' => 'px', 'isLinked' => true ],
						'custom_css'       => 'selector { position: relative; z-index: 2; }',
					],
					self::block(
						'shelfgrid/ps-image',
						[
							'image'       => $cy( 't3-qoute.png' ),
							'image_size'  => 'full',
							'alt'         => '',
							'_custom_css' => 'selector { flex: 0 0 auto; width: 102px !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { width: 102px !important; height: auto !important; max-width: none !important; display: block; }',
						]
					)
					. self::block(
						'shelfgrid/container',
						[
							'content_width'    => 'full',
							'padding'          => $box( 0, 0, 0, 0 ),
							'flex_direction'   => 'column',
							'flex_align_items' => 'flex-start',
							'flex_gap'         => $zero,
							'custom_css'       => 'selector { flex: 1 1 0; min-width: 0; }',
						],
						self::block(
							'shelfgrid/ps-heading',
							[
								'title'                     => 'what prople say',
								'preset'                    => 'none',
								'tag'                       => 'span',
								'color'                     => '#262524',
								'typography_font_family'    => 'Urbanist',
								'typography_font_weight'    => '700',
								'typography_font_size'      => $px( 17 ),
								'typography_line_height'    => [ 'size' => 1, 'unit' => 'em' ],
								'typography_text_transform' => 'uppercase',
								'_custom_css'               => 'selector { margin: 0 0 10px !important; }',
							]
						)
						. self::block(
							'shelfgrid/ps-heading',
							[
								'title'                       => $quote,
								'preset'                      => 'none',
								'tag'                         => 'h3',
								'color'                       => '#262524',
								'typography_font_family'      => 'Urbanist',
								'typography_font_weight'      => '800',
								'typography_font_size'        => $px( 43 ),
								'typography_font_size_laptop' => $px( 33 ),
								'typography_font_size_tablet' => $px( 30 ),
								'typography_font_size_mobile' => $px( 22 ),
								'typography_line_height'      => [ 'size' => 1.51, 'unit' => 'em' ],
								'typography_text_transform'   => 'capitalize',
								'_custom_css'                 => 'selector { max-width: none !important; margin: 0 0 35px !important; }',
							]
						)
						. self::block(
							'shelfgrid/container',
							[
								'content_width'    => 'full',
								'padding'          => $box( 0, 0, 0, 0 ),
								'flex_direction'   => 'row',
								'flex_wrap'        => 'nowrap',
								'flex_align_items' => 'center',
								'flex_gap'         => [ 'row' => 15, 'column' => 15, 'unit' => 'px', 'isLinked' => true ],
							],
							self::block(
								'shelfgrid/ps-image',
								[
									'image'       => $cy( $row[1] ),
									'image_size'  => 'full',
									'alt'         => ucwords( $row[0] ),
									'_custom_css' => 'selector { flex: 0 0 85px; width: 85px !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { width: 85px !important; height: 85px !important; max-width: none !important; object-fit: cover; border-radius: 50%; display: block; }',
								]
							)
							. self::block(
								'shelfgrid/container',
								[
									'content_width'    => 'full',
									'padding'          => $box( 0, 0, 0, 0 ),
									'flex_direction'   => 'column',
									'flex_align_items' => 'flex-start',
									'flex_gap'         => $zero,
								],
								self::block(
									'shelfgrid/ps-heading',
									[
										'title'                     => $row[0],
										'preset'                    => 'none',
										'tag'                       => 'h4',
										'color'                     => '#0d0d0d',
										'typography_font_family'    => 'Urbanist',
										'typography_font_weight'    => '800',
										'typography_font_size'      => $px( 24 ),
										'typography_line_height'    => [ 'size' => 1, 'unit' => 'em' ],
										'typography_text_transform' => 'capitalize',
										'_custom_css'               => 'selector { margin: 0 0 9px !important; }',
									]
								)
								. self::block(
									'shelfgrid/ps-heading',
									[
										'title'                     => '★★★★★',
										'preset'                    => 'none',
										'tag'                       => 'span',
										'color'                     => '#ea9034',
										'typography_font_size'      => $px( 21 ),
										'typography_line_height'    => $px( 18 ),
										'typography_letter_spacing' => $px( 7 ),
										'_custom_css'               => 'selector { margin: 0 !important; } selector .shelfgrid-ps-heading__title { display: block; height: 18px; }',
									]
								)
							)
						)
					)
				)
			);
		}
		$arrow_css = 'selector .shelfgrid-ps-nav-arrow { border-width: 2px !important; transition: all 400ms ease; } @media (max-width: 1399px) { selector { left: 0 !important; right: 0 !important; } }';
		$all['choicy'] = [
			'title'       => 'ShelfGrid Slider: Choicy (testimonial, green circle)',
			'description' => 'Testimonial slide loop, boxed 1250px: quote icon, big Urbanist quote, avatar + name + stars; a pale green circle swings in behind each active quote; outlined round arrows outside the box (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 140, 15, 60, 15 ),
					'custom_css'    => 'selector { overflow: hidden; }',
				],
				self::block(
					'shelfgrid/container',
					[
						'content_width' => 'full',
						'padding'       => $box( 0, 0, 0, 0 ),
						'custom_css'    => 'selector { position: relative; width: 100%; max-width: 1250px; margin: 0 auto; }',
					],
					self::block(
						'shelfgrid/prime-slider',
						[
							'transition'    => 'loop',
							'speed'         => 500,
							'easing'        => 'ease',
							'autoplay'      => 'yes',
							'interval'      => 5000,
							'arrows'        => '',
							'pagination'    => '',
							'progress'      => '',
							'auto_anim'     => '',
							'height'        => $px( 497 ),
							'height_tablet' => $px( 480 ),
							'height_mobile' => $px( 560 ),
						],
						$s
					)
					. self::block(
						'shelfgrid/ps-nav-arrows',
						[
							'direction'    => 'spread',
							'shape'        => 'circle',
							'prev_icon'    => $bi( 'arrow-left', 'M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8' ),
							'next_icon'    => $bi( 'arrow-right', 'M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8' ),
							'size'         => $px( 80 ),
							'size_mobile'  => $px( 45 ),
							'icon_size'    => $px( 20 ),
							'color'        => '#000000',
							'bg'           => '#ffffff',
							'border'       => '#000000',
							'color_hover'  => '#000000',
							'bg_hover'     => '#27f67a',
							'border_hover' => 'rgba(0,0,0,0)',
							'_position'    => 'absolute',
							'_pos_left'    => $px( -45 ),
							'_pos_right'   => $px( -45 ),
							'_pos_top'     => [ 'size' => 50, 'unit' => '%' ],
							'_pos_center'  => 'y',
							'_pos_z'       => 3,
							'_custom_css'  => $arrow_css,
						]
					)
				)
			),
		];


		/* Cargozen home (themexriver.com/wp/cargozen, node 7f45e5d): fade with a vertical title-tab nav; rounded photo unblurs upward, curve line wipes in, plane swoops in; feature card under the photo (demo images imported) */
		$media = get_option( 'shelfgrid_ps_cargozen_media', [] );
		$cz    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$zero  = [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ];
		$soft  = 'cubic-bezier(0.4, -0.5, 0.1, 1.48)';
		$swing = 'cubic-bezier(0.61, -0.63, 0.46, 1.48)';
		$svg   = function ( $name ) {
			return (string) @file_get_contents( SHELFGRID_PS_PATH . 'assets/shapes/' . $name );
		};
		$rows = [ [ 'Air Freight', 'hero-1.1.webp' ], [ 'Ocean Freight', 'hero-1.webp' ], [ 'Road Freight', 'hero-1.webp' ] ];
		$s    = '';
		foreach ( $rows as $i => $row ) {
			$s .= self::slide(
				$row[0],
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#032532',
					'bg_image'               => $cz( $row[1] ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'ken_burns'              => 'unblur-up',
					'ken_burns_duration'     => [ 'size' => 2, 'unit' => 's' ],
					'overlay_background'     => 'classic',
					'overlay_image'          => $cz( 'bg-shape.webp' ),
					'overlay_size'           => 'cover',
					'overlay_position'       => 'center center',
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 220, 0, 210, 0 ),
					'content_padding_tablet' => $box( 250, 0, 180, 0 ),
					'content_padding_mobile' => $box( 180, 0, 100, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector { --cz-gx: 15px; overflow: visible; padding-left: max(var(--cz-gx), calc((100% - 1296px) / 2)) !important; padding-right: max(var(--cz-gx), calc((100% - 1296px) / 2)) !important; } selector > .shelfgrid-ps-bg, selector > .shelfgrid-ps-overlay { bottom: auto !important; height: 815px; border-radius: 23px; } @media (max-width: 1199px) { selector > .shelfgrid-ps-bg, selector > .shelfgrid-ps-overlay { height: 100%; border-radius: 0; } }',
				],
				self::block(
					'shelfgrid/ps-shape',
					array_merge(
						[
							'svg'         => $svg( 'cargozen-curve.svg' ),
							'fit'         => 'inline',
							'intro'       => '',
							'_position'   => 'absolute',
							'_pos_left'   => $px( 140 ),
							'_pos_top'    => $px( 20 ),
							'_pos_z'      => 1,
							'_custom_css' => 'selector { width: 1379px !important; max-width: none !important; margin: 0 !important; pointer-events: none; }',
						],
						self::layer( 'reveal-right', 1000, 1200, [ 'easing' => 'ease-in-out' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-shape',
					array_merge(
						[
							'svg'         => $svg( 'cargozen-plane.svg' ),
							'fit'         => 'inline',
							'intro'       => '',
							'_position'   => 'absolute',
							'_pos_left'   => $px( -55 ),
							'_pos_top'    => $px( 659 ),
							'_pos_z'      => 1,
							'_custom_css' => 'selector { width: 208px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector svg { opacity: .2; }',
						],
						self::layer( 'swoop-in', 1300, 1200, [ 'distance' => 85, 'easing' => 'ease-in-out' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                  => 'Safe Transportation &amp; Logistics',
							'preset'                 => 'none',
							'tag'                    => 'p',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Gorditas',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 16 ),
							'typography_line_height' => [ 'size' => 1.667, 'unit' => 'em' ],
							'_custom_css'            => 'selector { margin: 0 0 15px !important; }',
						],
						self::layer( 'fade-left', 0, 2000, [ 'distance' => 30, 'easing' => $soft ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => 'Providing Consistently Excellent <span class="cz-light">Logistics</span>',
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Space Grotesk',
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 72 ),
							'typography_font_size_mobile' => $px( 40 ),
							'typography_line_height'      => [ 'size' => 1.264, 'unit' => 'em' ],
							'_custom_css'                 => 'selector { max-width: 810px !important; margin: 0 0 12px !important; } selector .cz-light { font-weight: 400; }',
						],
						self::layer( 'grow-up', 300, 800, [ 'split' => 'words', 'stagger' => 100, 'easing' => $soft ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'In today\'s competitive business, the demand for efficient and cost-effective IT solutions has never been more critical.',
							'size'                   => 'body',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Plus Jakarta Sans',
							'typography_font_weight' => '500',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => [ 'size' => 1.667, 'unit' => 'em' ],
							'_custom_css'            => 'selector { max-width: 540px !important; margin: 0 0 38px !important; }',
						],
						self::layer( 'fade-up', 0, 1200, [ 'distance' => 30, 'easing' => $swing ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'View services', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => [ 'library' => 'bootstrap', 'value' => 'check-lg', 'svg' => '<path d="M12.736 3.97a.733.733 0 0 1 1.047 0c.286.289.29.756.01 1.05L7.88 12.01a.733.733 0 0 1-1.065.02L3.217 8.384a.757.757 0 0 1 0-1.06.733.733 0 0 1 1.047 0l3.052 3.093 5.4-6.425z"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ], 'icon_after' => 'yes' ] ],
							'typography_font_family' => 'Plus Jakarta Sans',
							'typography_font_weight' => '700',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => [ 'size' => 1.667, 'unit' => 'em' ],
							'padding'                => $box( 17, 16, 17, 40 ),
							'radius'                 => $px( 10 ),
							'border_width'           => $px( 0 ),
							'filled_color'           => '#032532',
							'filled_bg'              => '#0eb6bd',
							'filled_color_hover'     => '#ffffff',
							'filled_bg_hover'        => '#ff3346',
							'_custom_css'            => 'selector { transform-origin: bottom; } selector .shelfgrid-ps-btn { gap: 18px; } selector .shelfgrid-ps-btn__icon { width: 30px; height: 30px; border-radius: 3px; background: #fff; color: #0eb6bd; display: inline-flex; align-items: center; justify-content: center; } selector .shelfgrid-ps-btn__icon svg { width: 16px; height: 16px; }',
						],
						self::layer( 'grow-up', 0, 1200, [ 'easing' => $swing ] )
					)
				)
			);
		}
		$all['cargozen'] = [
			'title'       => 'ShelfGrid Slider: Cargozen (freight hero, title tabs)',
			'description' => 'Fade hero in a padded frame: the rounded photo unblurs upward (Ken Burns "Unblur & unsquash"), a curve line wipes in, a faint plane swoops in, title words grow up; Slider Pagination "Tabs" shows the slide titles (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'          => 'full',
					'content_width'  => 'full',
					'padding'        => $box( 75, 58, 0, 58 ),
					'padding_laptop' => $box( 75, 15, 0, 15 ),
					'padding_tablet' => $box( 0, 0, 0, 0 ),
					'padding_mobile' => $box( 0, 0, 0, 0 ),
					'custom_css'     => 'selector { overflow: hidden; } @media (min-width: 1200px) and (max-width: 1399px) { selector { padding: 0 !important; } }',
				],
				self::block(
					'shelfgrid/container',
					[
						'content_width' => 'full',
						'padding'       => $box( 0, 0, 0, 0 ),
						'custom_css'    => 'selector { position: relative; width: 100%; }',
					],
					self::block(
						'shelfgrid/prime-slider',
						[
							'transition'    => 'fade',
							'speed'         => 500,
							'easing'        => 'ease',
							'rewind'        => 'yes',
							'autoplay'      => 'yes',
							'interval'      => 6000,
							'arrows'        => '',
							'pagination'    => '',
							'progress'      => '',
							'auto_anim'     => '',
							'height'        => $px( 828 ),
							'height_laptop' => $px( 828 ),
							'height_tablet' => $px( 760 ),
							'height_mobile' => $px( 640 ),
						],
						$s
					)
					. self::block(
						'shelfgrid/ps-nav-pagination',
						[
							'style'       => 'tabs',
							'direction'   => 'column',
							'active'      => '#ff3346',
							'color'       => 'rgba(255,255,255,0.12)',
							'_position'   => 'absolute',
							'_pos_right'  => $px( 58 ),
							'_pos_right_tablet' => $px( 15 ),
							'_pos_top'    => [ 'size' => 40, 'unit' => '%' ],
							'_pos_center' => 'y',
							'_pos_z'      => 5,
							'gap'         => $px( 0 ),
							'_custom_css' => 'selector { font-family: "Plus Jakarta Sans", sans-serif; font-size: 16px; width: 190px !important; } selector .shelfgrid-ps-nav-pag__list { align-items: flex-start; } @media (max-width: 767px) { selector { display: none !important; } }',
						]
					)
				)
			),
		];


		/* Agenriver business agency (themexriver.com/wp/agenriver-demo/business-agency, node 521d9da1): framed fade; photo settles inside a cut-corner frame, title lines flip up, glass card wipes in, framed social icons, globe rises; ring-progress dots (demo images imported) */
		$media = get_option( 'shelfgrid_ps_agenriver_media', [] );
		$ag    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$zero  = [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ];
		$cube  = 'cubic-bezier(0.2, 0.8, 0.2, 1)';
		$globe = (string) @file_get_contents( SHELFGRID_PS_PATH . 'assets/shapes/agenriver-globe.svg' );
		$arrow = [ 'library' => 'bootstrap', 'value' => 'arrow-up-right', 'svg' => '<path fill-rule="evenodd" d="M14 2.5a.5.5 0 0 0-.5-.5h-6a.5.5 0 0 0 0 1h4.793L2.146 13.146a.5.5 0 0 0 .708.708L13 3.707V8.5a.5.5 0 0 0 1 0z"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$s     = '';
		foreach ( [ 'hero-1.webp', 'hero-1_3.webp', 'hero-1_2.webp', 'hero-1.webp' ] as $i => $file ) {
			$sid = substr( md5( wp_generate_uuid4() ), 0, 7 );
			$s  .= self::slide(
				'Strengthen Your Business ' . ( $i + 1 ),
				[
					'_id'                     => $sid,
					'bg_background'           => 'classic',
					'bg_color'                => '#121515',
					'bg_image'                => $ag( $file ),
					'bg_size'                 => 'cover',
					'bg_position'             => 'center center',
					'ken_burns'               => 'settle',
					'ken_burns_scale'         => 1.1,
					'ken_burns_duration'      => [ 'size' => 3.5, 'unit' => 's' ],
					'overlay_background'      => 'gradient',
					'overlay_color'           => 'rgba(18,21,21,0.4)',
					'overlay_color_stop'      => [ 'unit' => '%', 'size' => 0 ],
					'overlay_color_b'         => 'rgba(114,135,130,0)',
					'overlay_color_b_stop'    => [ 'unit' => '%', 'size' => 45 ],
					'overlay_gradient_angle'  => [ 'unit' => 'deg', 'size' => 90 ],
					'overlay_opacity'         => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'               => 'flex-start',
					'content_v'               => 'flex-start',
					'text_align'              => 'left',
					'content_width'           => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'         => $box( 195, 0, 56, 0 ),
					'content_padding_mobile'  => $box( 150, 0, 56, 0 ),
					'layer_gap'               => $px( 0 ),
					'text_color'              => '#ffffff',
					'_custom_css'             => 'selector { --ag-gx: 15px; border-radius: 20px; padding-left: max(var(--ag-gx), calc((100% - 1314px) / 2)) !important; padding-right: max(var(--ag-gx), calc((100% - 1314px) / 2)) !important; } selector > .shelfgrid-ps-bg { clip-path: polygon(98.723% 0%, 98.723% 0%, 98.93% 0.035%, 99.127% 0.135%, 99.31% 0.296%, 99.477% 0.512%, 99.626% 0.778%, 99.754% 1.087%, 99.857% 1.435%, 99.935% 1.816%, 99.983% 2.224%, 100% 2.655%, 100% 67.918%, 100% 67.918%, 99.996% 68.13%, 99.984% 68.339%, 99.964% 68.545%, 99.937% 68.746%, 99.902% 68.941%, 99.859% 69.13%, 99.81% 69.312%, 99.754% 69.486%, 99.691% 69.651%, 99.621% 69.806%, 92.513% 84.429%, 85.481% 99.212%, 85.481% 99.212%, 85.406% 99.357%, 85.327% 99.488%, 85.244% 99.605%, 85.156% 99.707%, 85.065% 99.795%, 84.971% 99.868%, 84.875% 99.925%, 84.776% 99.966%, 84.675% 99.992%, 84.573% 100%, 1.277% 100%, 1.277% 100%, 1.07% 99.965%, 0.873% 99.865%, 0.69% 99.704%, 0.523% 99.488%, 0.374% 99.222%, 0.246% 98.913%, 0.142% 98.565%, 0.065% 98.184%, 0.017% 97.776%, 0% 97.345%, 0% 2.655%, 0% 2.655%, 0.017% 2.224%, 0.065% 1.816%, 0.142% 1.435%, 0.246% 1.087%, 0.374% 0.778%, 0.523% 0.512%, 0.69% 0.296%, 0.873% 0.135%, 1.07% 0.035%, 1.277% 0%, 98.723% 0%, 100% 80.973%, 95.524% 90.35%, 90.851% 100%, 98.723% 100%, 98.723% 100%, 98.93% 99.965%, 99.127% 99.865%, 99.31% 99.704%, 99.477% 99.488%, 99.626% 99.222%, 99.754% 98.913%, 99.857% 98.565%, 99.935% 98.184%, 99.983% 97.776%, 100% 97.345%, 100% 80.973%); } selector::after { content: ""; position: absolute; left: 6.5%; bottom: 0; z-index: 1; width: 1px; height: 0; background: #baf6be; transition: height 1500ms ease-in-out; pointer-events: none; } .splide__slide.is-active > .shelfgrid-psl-' . $sid . '::after { height: 38%; }',
				],
				self::block(
					'shelfgrid/ps-shape',
					array_merge(
						[
							'svg'         => $globe,
							'fit'         => 'inline',
							'intro'       => '',
							'_position'   => 'absolute',
							'_pos_left'   => [ 'size' => 15, 'unit' => '%' ],
							'_pos_bottom' => [ 'size' => -10, 'unit' => '%' ],
							'_pos_z'      => 1,
							'_custom_css' => 'selector { width: 285px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector svg { opacity: .1; }',
						],
						self::layer( 'rise-grow', 1250, 1200, [ 'distance' => 233, 'easing' => 'ease-in-out' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-social',
					array_merge(
						[
							'items'       => [ [ '_id' => 'a1', 'icon' => [ 'library' => 'bootstrap', 'value' => 'facebook', 'svg' => '<path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"/>', 'id' => 0, 'url' => '' ], 'label' => 'Facebook', 'link' => [ 'url' => '#', 'is_external' => true, 'nofollow' => true ] ], [ '_id' => 'a2', 'icon' => [ 'library' => 'bootstrap', 'value' => 'twitter-x', 'svg' => '<path d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"/>', 'id' => 0, 'url' => '' ], 'label' => 'X', 'link' => [ 'url' => '#', 'is_external' => true, 'nofollow' => true ] ], [ '_id' => 'a3', 'icon' => [ 'library' => 'bootstrap', 'value' => 'linkedin', 'svg' => '<path d="M0 1.146C0 .513.526 0 1.175 0h13.65C15.474 0 16 .513 16 1.146v13.708c0 .633-.526 1.146-1.175 1.146H1.175C.526 16 0 15.487 0 14.854zm4.943 12.248V6.169H2.542v7.225zm-1.2-8.212c.837 0 1.358-.554 1.358-1.248-.015-.709-.52-1.248-1.342-1.248S2.4 3.226 2.4 3.934c0 .694.521 1.248 1.327 1.248zm4.908 8.212V9.359c0-.216.016-.432.08-.586.173-.431.568-.878 1.232-.878.869 0 1.216.662 1.216 1.634v3.865h2.401V9.25c0-2.22-1.184-3.252-2.764-3.252-1.274 0-1.845.7-2.165 1.193v.025h-.016l.016-.025V6.169h-2.4c.03.678 0 7.225 0 7.225z"/>', 'id' => 0, 'url' => '' ], 'label' => 'LinkedIn', 'link' => [ 'url' => '#', 'is_external' => true, 'nofollow' => true ] ], [ '_id' => 'a4', 'icon' => [ 'library' => 'bootstrap', 'value' => 'instagram', 'svg' => '<path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.998 0zm-.717 1.442h.718c2.136 0 2.389.007 3.232.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599s.453.546.598.92c.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92s.546-.453.92-.598c.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/>', 'id' => 0, 'url' => '' ], 'label' => 'Instagram', 'link' => [ 'url' => '#', 'is_external' => true, 'nofollow' => true ] ] ],
							'position'    => 'flow',
							'caption'     => '',
							'tooltips'    => '',
							'direction'   => 'column',
							'shape'       => 'plain',
							'box_size'    => $px( 40 ),
							'icon_size'   => $px( 16 ),
							'gap'         => $px( 20 ),
							'color'       => '#d9d9d9',
							'color_hover' => '#1e1e1e',
							'bg_hover'    => '#baf6be',
							'_position'   => 'absolute',
							'_pos_left'   => [ 'size' => 5.5, 'unit' => '%' ],
							'_pos_top'    => [ 'size' => 45, 'unit' => '%' ],
							'_pos_center' => 'y',
							'_pos_z'      => 3,
							'_custom_css' => 'selector .shelfgrid-ps-social__link { position: relative; width: 40px; height: 40px; border-radius: 4px; clip-path: polygon(82.343% 2.929%, 82.343% 2.929%, 81.761% 2.391%, 81.142% 1.904%, 80.49% 1.469%, 79.808% 1.088%, 79.099% 0.761%, 78.367% 0.491%, 77.614% 0.278%, 76.846% 0.125%, 76.064% 0.031%, 75.272% 0%, 10% 0%, 10% 0%, 8.378% 0.131%, 6.839% 0.51%, 5.404% 1.116%, 4.094% 1.929%, 2.929% 2.929%, 1.929% 4.094%, 1.116% 5.404%, 0.51% 6.839%, 0.131% 8.378%, 0% 10%, 0% 90%, 0% 90%, 0.131% 91.622%, 0.51% 93.161%, 1.116% 94.596%, 1.929% 95.906%, 2.929% 97.071%, 4.094% 98.071%, 5.404% 98.884%, 6.839% 99.49%, 8.378% 99.869%, 10% 100%, 90% 100%, 90% 100%, 91.622% 99.869%, 93.161% 99.49%, 94.596% 98.884%, 95.906% 98.071%, 97.071% 97.071%, 98.071% 95.906%, 98.884% 94.596%, 99.49% 93.161%, 99.869% 91.622%, 100% 90%, 100% 24.728%, 100% 24.728%, 99.969% 23.936%, 99.875% 23.154%, 99.722% 22.386%, 99.509% 21.633%, 99.239% 20.901%, 98.912% 20.192%, 98.531% 19.51%, 98.096% 18.858%, 97.609% 18.239%, 97.071% 17.657%, 90.953% 11.538%, 82.343% 2.929%); } selector .shelfgrid-ps-social__link::before { content: ""; position: absolute; inset: 0; background: url("data:image/svg+xml,%3Csvg width=%2740%27 height=%2740%27 viewBox=%270 0 40 40%27 fill=%27none%27 xmlns=%27http://www.w3.org/2000/svg%27%3E %3Cmask id=%27path-1-inside-1_3_2263%27 fill=%27white%27%3E %3Cpath fill-rule=%27evenodd%27 clip-rule=%27evenodd%27 d=%27M32.9372 1.17157C32.1871 0.421426 31.1696 0 30.1088 0H4C1.79086 0 0 1.79086 0 4V36C0 38.2091 1.79086 40 4 40H36C38.2091 40 40 38.2091 40 36V9.89123C40 8.83036 39.5786 7.81295 38.8284 7.0628L36.381 4.61538L32.9372 1.17157Z%27/%3E %3C/mask%3E %3Cpath d=%27M36.381 4.61538L35.6739 5.32249L35.6739 5.32249L36.381 4.61538ZM38.8284 7.0628L38.1213 7.76991L38.8284 7.0628ZM32.9372 1.17157L33.6443 0.464465L32.9372 1.17157ZM4 1H30.1088V-1H4V1ZM1 36V4H-1V36H1ZM36 39H4V41H36V39ZM39 9.89123V36H41V9.89123H39ZM39.5355 6.3557L37.0881 3.90828L35.6739 5.32249L38.1213 7.76991L39.5355 6.3557ZM37.0881 3.90828L33.6443 0.464465L32.2301 1.87868L35.6739 5.32249L37.0881 3.90828ZM41 9.89123C41 8.56515 40.4732 7.29338 39.5355 6.3557L38.1213 7.76991C38.6839 8.33252 39 9.09558 39 9.89123H41ZM36 41C38.7614 41 41 38.7614 41 36H39C39 37.6569 37.6569 39 36 39V41ZM-1 36C-1 38.7614 1.23858 41 4 41V39C2.34315 39 1 37.6569 1 36H-1ZM30.1088 1C30.9044 1 31.6675 1.31607 32.2301 1.87868L33.6443 0.464465C32.7066 -0.473217 31.4349 -1 30.1088 -1V1ZM4 -1C1.23858 -1 -1 1.23858 -1 4H1C1 2.34315 2.34315 1 4 1V-1Z%27 fill=%27white%27 mask=%27url%28%23path-1-inside-1_3_2263%29%27/%3E %3C/svg%3E") center / cover no-repeat; pointer-events: none; } @media (max-width: 1199px) { selector { display: none !important; } }',
						],
						self::layer( 'fade-up', 1200, 700, [ 'distance' => 30, 'easing' => 'cubic-bezier(0.26, 0.55, 0.78, 0.68)' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => 'Strengthen Your Business with Our Dedicated Agency.',
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Inter Tight',
							'typography_font_weight'      => '600',
							'typography_font_size'        => $px( 68 ),
							'typography_font_size_mobile' => $px( 42 ),
							'typography_line_height'      => [ 'size' => 1.085, 'unit' => 'em' ],
							'typography_letter_spacing'   => $px( -1 ),
							'_custom_css'                 => 'selector { max-width: 540px !important; margin: 0 !important; }',
						],
						self::layer( 'flip-up', 700, 800, [ 'split' => 'wordlines', 'stagger' => 200, 'easing' => $cube ] )
					)
				)
				. self::block(
					'shelfgrid/container',
					array_merge(
						[
							'content_width'         => 'full',
							'width'                 => $px( 352 ),
							'padding'               => $box( 54, 40, 47, 40 ),
							'flex_direction'        => 'column',
							'flex_align_items'      => 'flex-start',
							'flex_gap'              => $zero,
							'background_background' => 'classic',
							'background_color'      => 'rgba(223,224,223,0.24)',
							'custom_css'            => 'selector { align-self: flex-end; width: 352px !important; max-width: 100% !important; margin-left: auto !important; clip-path: polygon(100% 3.158%, 100% 3.158%, 99.955% 2.646%, 99.826% 2.16%, 99.619% 1.707%, 99.342% 1.293%, 99.001% 0.925%, 98.604% 0.609%, 98.158% 0.352%, 97.668% 0.161%, 97.144% 0.041%, 96.591% 0%, 3.409% 0%, 3.409% 0%, 2.856% 0.041%, 2.332% 0.161%, 1.842% 0.352%, 1.396% 0.609%, 0.998% 0.925%, 0.658% 1.293%, 0.381% 1.707%, 0.174% 2.16%, 0.045% 2.646%, 0% 3.158%, 0% 96.842%, 0% 96.842%, 0.045% 97.354%, 0.174% 97.84%, 0.381% 98.293%, 0.658% 98.707%, 0.998% 99.075%, 1.396% 99.391%, 1.842% 99.648%, 2.332% 99.839%, 2.856% 99.959%, 3.409% 100%, 82.083% 100%, 82.083% 100%, 82.358% 99.99%, 82.629% 99.959%, 82.895% 99.909%, 83.156% 99.84%, 83.409% 99.751%, 83.654% 99.645%, 83.89% 99.52%, 84.114% 99.378%, 84.327% 99.219%, 84.527% 99.044%, 94.195% 89.84%, 98.953% 85.607%, 98.953% 85.607%, 99.144% 85.421%, 99.318% 85.224%, 99.474% 85.014%, 99.61% 84.795%, 99.727% 84.567%, 99.824% 84.331%, 99.9% 84.088%, 99.955% 83.839%, 99.989% 83.586%, 100% 83.329%, 100% 3.158%); -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px); }',
						],
						self::layer( 'reveal-left', 700, 1800, [ 'easing' => 'ease-in-out' ] )
					),
					self::block(
						'shelfgrid/ps-text',
						[
							'text'                   => 'Strengthen your business with the expertise support of our dedicate agency. We offer tailored solution designed to boost your growth and maximize efficiency. Partner with us to elevate your company to the next level of success.',
							'size'                   => 'body',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Inter Tight',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => $px( 28 ),
							'_custom_css'            => 'selector { max-width: none !important; margin: 0 0 32px !important; }',
						]
					)
					. self::block(
						'shelfgrid/ps-buttons',
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Discover More', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $arrow, 'icon_after' => 'yes' ] ],
							'typography_font_family' => 'Inter Tight',
							'typography_font_weight' => '500',
							'typography_font_size'   => $px( 16 ),
							'typography_line_height' => [ 'size' => 1.555, 'unit' => 'em' ],
							'padding'                => $box( 15, 32, 15, 32 ),
							'radius'                 => $px( 0 ),
							'border_width'           => $px( 0 ),
							'filled_color'           => '#3d3d3d',
							'filled_bg'              => '#baf6be',
							'filled_color_hover'     => '#ffffff',
							'filled_bg_hover'        => '#2ca7ff',
							'_custom_css'            => 'selector .shelfgrid-ps-btn { gap: 6px; clip-path: polygon(100% 7.143%, 100% 7.143%, 99.973% 5.984%, 99.894% 4.885%, 99.767% 3.86%, 99.598% 2.924%, 99.39% 2.092%, 99.147% 1.378%, 98.874% 0.797%, 98.575% 0.364%, 98.255% 0.093%, 97.917% 0%, 2.083% 0%, 2.083% 0%, 1.745% 0.093%, 1.425% 0.364%, 1.126% 0.797%, 0.853% 1.378%, 0.61% 2.092%, 0.402% 2.924%, 0.233% 3.86%, 0.106% 4.885%, 0.027% 5.984%, 0% 7.143%, 0% 92.857%, 0% 92.857%, 0.027% 94.016%, 0.106% 95.115%, 0.233% 96.14%, 0.402% 97.076%, 0.61% 97.908%, 0.853% 98.622%, 1.126% 99.203%, 1.425% 99.636%, 1.745% 99.907%, 2.083% 100%, 88.277% 100%, 88.277% 100%, 88.432% 99.98%, 88.585% 99.921%, 88.736% 99.824%, 88.884% 99.69%, 89.028% 99.518%, 89.169% 99.311%, 89.305% 99.069%, 89.436% 98.792%, 89.561% 98.481%, 89.679% 98.138%, 95.874% 78.795%, 99.319% 68.037%, 99.319% 68.037%, 99.444% 67.614%, 99.557% 67.161%, 99.658% 66.679%, 99.746% 66.172%, 99.822% 65.643%, 99.885% 65.093%, 99.935% 64.527%, 99.971% 63.947%, 99.993% 63.356%, 100% 62.756%, 100% 7.143%); } selector .shelfgrid-ps-btn__icon svg { width: 14px; height: 14px; transition: transform .1s ease-in-out; } selector .shelfgrid-ps-btn:hover .shelfgrid-ps-btn__icon svg { transform: rotate(45deg); }',
						]
					)
				)
			);
		}
		$all['agenriver'] = [
			'title'       => 'ShelfGrid Slider: Agenriver (business agency hero)',
			'description' => 'Framed fade hero: the photo settles from 110% inside a cut-corner frame, a green line grows on the left, title lines flip up, a glass card wipes in from the left, framed social icons fade in, a faint globe rises; Slider Pagination "Ring" dots draw a progress ring (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'          => 'full',
					'content_width'  => 'full',
					'padding'        => $box( 15, 15, 0, 15 ),
					'padding_tablet' => $box( 0, 0, 0, 0 ),
					'padding_mobile' => $box( 0, 0, 0, 0 ),
				],
				self::block(
					'shelfgrid/container',
					[
						'content_width' => 'full',
						'padding'       => $box( 0, 0, 0, 0 ),
						'custom_css'    => 'selector { position: relative; width: 100%; }',
					],
					self::block(
						'shelfgrid/prime-slider',
						[
							'transition'    => 'fade',
							'speed'         => 500,
							'easing'        => 'ease',
							'rewind'        => 'yes',
							'autoplay'      => 'yes',
							'interval'      => 6000,
							'arrows'        => '',
							'pagination'    => '',
							'progress'      => '',
							'auto_anim'     => '',
							'height'        => $px( 932 ),
							'height_tablet' => $px( 820 ),
							'height_mobile' => $px( 860 ),
						],
						$s
					)
					. self::block(
						'shelfgrid/ps-nav-pagination',
						[
							'style'       => 'ring',
							'direction'   => 'column',
							'gap'         => $px( 3 ),
							'active'      => '#ffffff',
							'color'       => 'rgba(255,255,255,0.4)',
							'_position'   => 'absolute',
							'_pos_right'  => $px( 60 ),
							'_pos_top'    => [ 'size' => 50, 'unit' => '%' ],
							'_pos_center' => 'y',
							'_pos_z'      => 5,
							'_custom_css' => 'selector { width: 24px !important; --shelfgrid-ps-np-ring-dur: 7s; --shelfgrid-ps-np-ring-delay: 1s; }',
						]
					)
				)
			),
		];


		/* Pixify home-04 (themexriver.com/wp/pixify/home-04, node cb893df): fade; red-tinted photo drops in a circle that opens, title lines tilt up, rotating "discover more" badge; Slider Progress Tabs (ring + title) at the bottom (demo images imported) */
		$media = get_option( 'shelfgrid_ps_pixify_media', [] );
		$pf    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$zero  = [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ];
		$cube2 = 'cubic-bezier(0.216, 0.416, 0.25, 1)';
		$rows  = [ [ 'Strategic Planning', 'h2-img-1.webp' ], [ 'Brand Strategy', 'h2-img-2.webp' ], [ 'Digital Growth', 'h2-img-3.webp' ] ];
		$s     = '';
		foreach ( $rows as $i => $row ) {
			$s .= self::slide(
				$row[0],
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#170304',
					'bg_image'               => $pf( $row[1] ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'ken_burns'              => 'circle-reveal',
					'ken_burns_duration'     => [ 'size' => 1, 'unit' => 's' ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 275, 0, 260, 0 ),
					'content_padding_mobile' => $box( 200, 0, 150, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector { --pf-gx: 15px; --shelfgrid-ps-kb-tint: #ff2727; background: #170304; padding-left: max(var(--pf-gx), calc((100% - 1320px) / 2)) !important; padding-right: max(var(--pf-gx), calc((100% - 1320px) / 2)) !important; }',
				],
				self::block(
					'shelfgrid/container',
					[
						'content_width'    => 'full',
						'width'            => $px( 660 ),
						'padding'          => $box( 0, 0, 0, 0 ),
						'flex_direction'   => 'row',
						'flex_wrap'        => 'nowrap',
						'flex_wrap_mobile' => 'wrap',
						'flex_align_items' => 'flex-end',
						'flex_gap'         => [ 'row' => 28, 'column' => 28, 'unit' => 'px', 'isLinked' => true ],
						'custom_css'       => 'selector { width: 660px !important; max-width: 100%; position: relative; z-index: 2; }',
					],
					self::block(
						'shelfgrid/container',
						[
							'content_width'    => 'full',
							'padding'          => $box( 0, 0, 0, 0 ),
							'flex_direction'   => 'column',
							'flex_align_items' => 'flex-start',
							'flex_gap'         => $zero,
							'custom_css'       => 'selector { flex: 1 1 0; min-width: 0; }',
						],
						self::block(
							'shelfgrid/ps-heading',
							array_merge(
								[
									'title'                       => 'We Define, Build and Grow Digital Business Value.',
									'preset'                      => 'none',
									'tag'                         => 0 === $i ? 'h1' : 'h2',
									'color'                       => '#ffffff',
									'typography_font_family'      => 'Inter',
									'typography_font_weight'      => '900',
									'typography_font_size'        => $px( 64 ),
									'typography_font_size_tablet' => $px( 55 ),
									'typography_font_size_mobile' => $px( 40 ),
									'typography_line_height'      => [ 'size' => 0.906, 'unit' => 'em' ],
									'typography_text_transform'   => 'uppercase',
									'_custom_css'                 => 'selector { max-width: 470px !important; margin: 0 0 30px !important; overflow: hidden; }',
								],
								self::layer( 'tilt-up', 1500, 500, [ 'split' => 'wordlines', 'stagger' => 200, 'easing' => $cube2 ] )
							)
						)
						. self::block(
							'shelfgrid/ps-text',
							array_merge(
								[
									'text'                   => 'Our consulting service drives growth, enhances efficiency, and transforms businesses for lasting success.',
									'size'                   => 'body',
									'color'                  => '#ffffff',
									'typography_font_family' => 'Inter',
									'typography_font_weight' => '300',
									'typography_font_size'   => $px( 18 ),
									'typography_line_height' => $px( 28 ),
									'_custom_css'            => 'selector { max-width: 512px !important; margin: 0 !important; }',
								],
								self::layer( 'tilt-up', 2300, 500, [ 'easing' => $cube2 ] )
							)
						)
					)
					. self::block(
						'shelfgrid/container',
						array_merge(
							[
								'content_width'        => 'full',
								'width'                => $px( 120 ),
								'min_height'           => $px( 120 ),
								'padding'              => $box( 0, 0, 0, 0 ),
								'flex_direction'       => 'row',
								'flex_justify_content' => 'center',
								'flex_align_items'     => 'center',
								'background_background' => 'classic',
								'background_color'     => 'rgba(255,255,255,0.08)',
								'custom_css'           => 'selector { position: relative; flex: 0 0 120px; height: 120px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.24); -webkit-backdrop-filter: blur(24px); backdrop-filter: blur(24px); transition: border-color .3s; } selector:hover { border-color: #fff; }',
							],
							self::layer( 'fade-down', 1500, 1500, [ 'distance' => 240, 'easing' => $cube2 ] )
						),
						self::block(
							'shelfgrid/ps-image',
							[
								'image'       => $pf( 'circle-text-2.webp' ),
								'image_size'  => 'full',
								'alt'         => '',
								'_position'   => 'absolute',
								'_pos_left'   => $px( 4 ),
								'_pos_top'    => $px( 3 ),
								'_custom_css' => 'selector { width: 111px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: 111px !important; height: auto !important; max-width: none !important; display: block; animation: shelfgrid-ps-spin 4s linear infinite; } @keyframes shelfgrid-ps-spin { to { transform: rotate(360deg); } }',
							]
						)
						. self::block(
							'shelfgrid/ps-buttons',
							[
								'buttons'      => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Discover more', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => [ 'library' => 'bootstrap', 'value' => 'arrow-up-right', 'svg' => '<path fill-rule="evenodd" d="M14 2.5a.5.5 0 0 0-.5-.5h-6a.5.5 0 0 0 0 1h4.793L2.146 13.146a.5.5 0 0 0 .708.708L13 3.707V8.5a.5.5 0 0 0 1 0z"/>', 'id' => 0, 'url' => '' ], 'icon_after' => 'yes' ] ],
								'padding'      => $box( 0, 0, 0, 0 ),
								'radius'       => $px( 60 ),
								'border_width' => $px( 0 ),
								'filled_color' => '#ffffff',
								'filled_bg'    => '#ff2727',
								'filled_color_hover' => '#ffffff',
								'filled_bg_hover'    => '#ff2727',
								'_custom_css'  => 'selector { position: relative; z-index: 1; margin: 0 !important; } selector .shelfgrid-ps-btn { width: 60px; height: 60px; justify-content: center; gap: 0; transition: transform .3s cubic-bezier(.19,1,.22,1); } selector .shelfgrid-ps-btn:hover { transform: scale(.9); } selector .shelfgrid-ps-btn__text { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); } selector .shelfgrid-ps-btn__icon svg { width: 18px; height: 18px; }',
							]
						)
					)
				)
			);
		}
		$all['pixify'] = [
			'title'       => 'ShelfGrid Slider: Pixify (circle reveal, progress tabs)',
			'description' => 'Fade hero: the red-tinted photo drops in inside a small circle that then opens (Ken Burns "Circle reveal"), title lines tilt up, a rotating "Discover more" badge drops in; the new Slider Progress Tabs block shows each slide title with a filling ring (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'          => 'full',
					'content_width'  => 'full',
					'padding'        => $box( 12, 12, 0, 12 ),
					'padding_mobile' => $box( 0, 0, 0, 0 ),
				],
				self::block(
					'shelfgrid/container',
					[
						'content_width' => 'full',
						'padding'       => $box( 0, 0, 0, 0 ),
						'custom_css'    => 'selector { position: relative; width: 100%; }',
					],
					self::block(
						'shelfgrid/prime-slider',
						[
							'transition'    => 'fade',
							'speed'         => 500,
							'easing'        => 'ease',
							'rewind'        => 'yes',
							'autoplay'      => 'yes',
							'interval'      => 5000,
							'arrows'        => '',
							'pagination'    => '',
							'progress'      => '',
							'auto_anim'     => '',
							'height'        => $px( 969 ),
							'height_tablet' => $px( 860 ),
							'height_mobile' => $px( 760 ),
						],
						$s
					)
					. self::block(
						'shelfgrid/ps-nav-progress',
						[
							'ring_time'   => 8000,
							'_position'   => 'absolute',
							'_pos_left'   => $px( 32 ),
							'_pos_right'  => $px( 32 ),
							'_pos_bottom' => $px( 32 ),
							'_pos_z'      => 5,
							'_custom_css' => 'selector { width: auto !important; max-width: none !important; }',
						]
					)
				)
			),
		];


		/* Agenriver: shared helpers for the IT consulting / startup / financial heroes */
		$px   = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box  = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$zero = [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ];
		$smo  = 'cubic-bezier(0.2, 0.8, 0.2, 1)';
		$svgf = function ( $name ) {
			return (string) @file_get_contents( SHELFGRID_PS_PATH . 'assets/shapes/' . $name );
		};
		$mget = function ( $opt ) {
			$media = get_option( $opt, [] );
			return function ( $file ) use ( $media ) {
				return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
			};
		};
		$ico  = function ( $name, $path, $vb = '0 0 16 16' ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'viewbox' => $vb, 'id' => 0, 'url' => '' ];
		};
		$soc  = function ( array $extra ) use ( $ico ) {
			$list = [
				[ 'facebook', 'Facebook', '<path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"/>' ],
				[ 'twitter-x', 'X', '<path d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"/>' ],
				[ 'linkedin', 'LinkedIn', '<path d="M0 1.146C0 .513.526 0 1.175 0h13.65C15.474 0 16 .513 16 1.146v13.708c0 .633-.526 1.146-1.175 1.146H1.175C.526 16 0 15.487 0 14.854zm4.943 12.248V6.169H2.542v7.225zm-1.2-8.212c.837 0 1.358-.554 1.358-1.248-.015-.709-.52-1.248-1.342-1.248S2.4 3.226 2.4 3.934c0 .694.521 1.248 1.327 1.248zm4.908 8.212V9.359c0-.216.016-.432.08-.586.173-.431.568-.878 1.232-.878.869 0 1.216.662 1.216 1.634v3.865h2.401V9.25c0-2.22-1.184-3.252-2.764-3.252-1.274 0-1.845.7-2.165 1.193v.025h-.016l.016-.025V6.169h-2.4c.03.678 0 7.225 0 7.225z"/>' ],
			];
			$list[] = ! empty( $extra['_yt'] )
				? [ 'youtube', 'YouTube', '<path d="M8.051 1.999h.089c.822.003 4.987.033 6.11.335a2.01 2.01 0 0 1 1.415 1.42c.101.38.172.883.22 1.402l.01.104.022.26.008.104c.065.914.073 1.77.074 1.957v.075c-.001.194-.01 1.108-.082 2.06l-.008.105-.009.104c-.05.572-.124 1.14-.235 1.558a2.01 2.01 0 0 1-1.415 1.42c-1.16.312-5.569.334-6.18.335h-.142c-.309 0-1.587-.006-2.927-.052l-.17-.006-.087-.004-.171-.007-.171-.007c-1.11-.049-2.167-.128-2.654-.26a2.01 2.01 0 0 1-1.415-1.419c-.111-.417-.185-.986-.235-1.558L.09 9.82l-.008-.104A31 31 0 0 1 0 7.68v-.123c.002-.215.01-.958.064-1.778l.007-.103.003-.052.008-.104.022-.26.01-.104c.048-.519.119-1.023.22-1.402a2.01 2.01 0 0 1 1.415-1.42c.487-.13 1.544-.21 2.654-.26l.17-.007.172-.006.086-.003.171-.007A100 100 0 0 1 7.858 2zM6.4 5.209v4.818l4.157-2.408z"/>' ]
				: [ 'instagram', 'Instagram', '<path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.998 0zm-.717 1.442h.718c2.136 0 2.389.007 3.232.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599s.453.546.598.92c.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92s.546-.453.92-.598c.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/>' ];
			unset( $extra['_yt'] );
			$items = [];
			foreach ( $list as $k => $it ) {
				$items[] = [ '_id' => 'g' . $k, 'icon' => $ico( $it[0], $it[2] ), 'label' => $it[1], 'link' => [ 'url' => '#', 'is_external' => true, 'nofollow' => true ] ];
			}
			return self::block(
				'shelfgrid/ps-social',
				array_merge(
					[
						'items'        => $items,
						'position'     => 'flow',
						'caption'      => '',
						'tooltips'     => '',
						'direction'    => 'column',
						'shape'        => 'circle',
						'box_size'     => [ 'size' => 44, 'unit' => 'px' ],
						'icon_size'    => [ 'size' => 14, 'unit' => 'px' ],
						'gap'          => [ 'size' => 12, 'unit' => 'px' ],
						'color'        => 'rgba(32,32,32,0.64)',
						'bg'           => 'rgba(0,0,0,0)',
						'border_color' => 'rgba(32,32,32,0.12)',
						'_position'    => 'absolute',
						'_ps_fixed'    => 'yes',
						'_pos_center'  => 'y',
						'_pos_z'       => 5,
					],
					$extra
				)
			);
		};
		$dots = function ( $dot, $active, array $extra ) use ( $px ) {
			return self::block(
				'shelfgrid/ps-nav-pagination',
				array_merge(
					[
						'style'       => 'circles',
						'direction'   => 'column',
						'size'        => $px( 8 ),
						'ring_size'   => $px( 23 ),
						'gap'         => $px( 16 ),
						'color'       => $dot,
						'active'      => $active,
						'ring_color'  => $active,
						'_position'   => 'absolute',
						'_ps_fixed'   => 'yes',
						'_pos_right'  => $px( 30 ),
						'_pos_top'    => [ 'size' => 40, 'unit' => '%' ],
						'_pos_z'      => 5,
						'_custom_css' => 'selector .shelfgrid-ps-nav-pag__item.is-active { box-shadow: inset 0 0 0 2px ' . $active . ' !important; }',
					],
					$extra
				)
			);
		};

		/* ---- IT consulting agency (node 39952e4f): framed fade, photo settles, title lines stretch in, scroll badge spins up ---- */
		$it  = $mget( 'shelfgrid_ps_agn_it_media' );
		$s   = '';
		foreach ( [ 'hero-3.webp', 'hero-3_2.webp', 'hero-3_3.webp' ] as $i => $file ) {
			$s .= self::slide(
				'Forward-Thinking IT ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#efefef',
					'bg_image'               => $it( $file ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'ken_burns'              => 'settle',
					'ken_burns_scale'        => 1.2,
					'ken_burns_duration'     => [ 'size' => 3.5, 'unit' => 's' ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 295, 0, 315, 0 ),
					'content_padding_mobile' => $box( 180, 0, 220, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#2a3442',
					'_custom_css'            => 'selector { --it-gx: 15px; background: #efefef; clip-path: polygon(100% 2.308%, 100% 2.308%, 99.983% 1.933%, 99.935% 1.578%, 99.857% 1.247%, 99.754% 0.945%, 99.626% 0.676%, 99.477% 0.445%, 99.31% 0.258%, 99.127% 0.118%, 98.93% 0.03%, 98.723% 0%, 1.277% 0%, 1.277% 0%, 1.07% 0.03%, 0.873% 0.118%, 0.69% 0.258%, 0.523% 0.445%, 0.374% 0.676%, 0.246% 0.945%, 0.142% 1.247%, 0.065% 1.578%, 0.017% 1.933%, 0% 2.308%, 0% 88.077%, 0% 88.077%, 0.017% 88.451%, 0.065% 88.806%, 0.142% 89.137%, 0.246% 89.44%, 0.374% 89.709%, 0.523% 89.939%, 0.69% 90.127%, 0.873% 90.267%, 1.07% 90.354%, 1.277% 90.385%, 43.359% 90.385%, 43.359% 90.385%, 43.566% 90.415%, 43.762% 90.503%, 43.947% 90.644%, 44.118% 90.833%, 44.274% 91.063%, 44.415% 91.331%, 44.537% 91.631%, 44.64% 91.958%, 44.723% 92.307%, 44.784% 92.672%, 44.784% 92.672%, 44.994% 93.899%, 45.288% 95.049%, 45.659% 96.11%, 46.1% 97.068%, 46.604% 97.913%, 47.165% 98.632%, 47.776% 99.212%, 48.43% 99.642%, 49.122% 99.908%, 49.844% 100%, 49.844% 100%, 50.566% 99.908%, 51.257% 99.642%, 51.912% 99.212%, 52.523% 98.632%, 53.084% 97.913%, 53.588% 97.068%, 54.029% 96.11%, 54.399% 95.049%, 54.693% 93.899%, 54.904% 92.672%, 54.904% 92.672%, 54.964% 92.307%, 55.047% 91.958%, 55.151% 91.631%, 55.273% 91.331%, 55.413% 91.063%, 55.57% 90.833%, 55.741% 90.644%, 55.926% 90.503%, 56.122% 90.415%, 56.329% 90.385%, 98.723% 90.385%, 98.723% 90.385%, 98.93% 90.354%, 99.127% 90.267%, 99.31% 90.127%, 99.477% 89.939%, 99.626% 89.709%, 99.754% 89.44%, 99.857% 89.137%, 99.935% 88.806%, 99.983% 88.451%, 100% 88.077%, 100% 2.308%); padding-left: max(var(--it-gx), calc((100% - 1296px) / 2)) !important; padding-right: max(var(--it-gx), calc((100% - 1296px) / 2)) !important; }',
				],
				( 0 === $i ? $soc( [ '_pos_left' => $px( 80 ), '_pos_top' => [ 'size' => 40, 'unit' => '%' ], '_custom_css' => '@media (max-width: 1199px) { selector { display: none !important; } }' ] ) . $dots( '#65dc8d', '#65dc8d', [] ) : '' )
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $it( 'fav.png' ),
							'image_size'  => 'full',
							'alt'         => '',
							'_position'   => 'absolute',
							'_pos_left'   => $px( 0 ),
							'_pos_bottom' => $px( 100 ),
							'_pos_z'      => 1,
							'_custom_css' => 'selector { width: 209px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: 209px !important; height: auto !important; max-width: none !important; display: block; }',
						],
						self::layer( 'drift-right', 0, 1500, [ 'distance' => 1000, 'easing' => 'ease-in-out' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $it( 'circle.png' ),
							'image_size'  => 'full',
							'alt'         => '',
							'_position'   => 'absolute',
							'_pos_left'   => [ 'size' => 50, 'unit' => '%' ],
							'_pos_bottom' => $px( 15 ),
							'_pos_z'      => 3,
							'_custom_css' => 'selector { width: 148px !important; max-width: none !important; margin: 0 0 0 -76px !important; } selector .shelfgrid-ps-image__img { width: 148px !important; height: 148px !important; max-width: none !important; display: block; } selector::before { content: ""; position: absolute; left: 0; right: 0; top: 50%; width: 5px; height: 10px; margin: -5px auto 0; border-radius: 16px; background: #2a3442; animation: shelfgrid-ps-updown 1.5s infinite; } @keyframes shelfgrid-ps-updown { 0%, 100% { transform: translateY(-4px); } 50% { transform: translateY(4px); } }',
						],
						self::layer( 'spin-up', 1500, 1000, [ 'distance' => 185, 'easing' => $smo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                  => '<span class="it-star"></span><span>We Operate As</span><span class="it-star"></span>',
							'preset'                 => 'none',
							'tag'                    => 'p',
							'color'                  => '#2ca7ff',
							'typography_font_family' => 'Archivo',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 16 ),
							'typography_line_height' => $px( 28 ),
							'_custom_css'            => 'selector { margin: 0 0 16px !important; } selector .shelfgrid-ps-heading__title { display: flex; align-items: center; gap: 5px; } selector .it-star { flex: 0 0 12px; height: 20px; background: currentColor; -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2712%27 height=%2720%27 viewBox=%270 0 12 20%27 fill=%27none%27%3E%3Cpath d=%27M11.692 9.69409L9.84382 9.61554C8.95011 9.57834 8.1128 9.21869 7.48807 8.611C6.86334 8.00331 6.50325 7.19719 6.48156 6.3456L6.3167 0.29351C6.31236 0.128152 6.17354 0 6 0C5.82647 0 5.68764 0.128152 5.6833 0.29351L5.51844 6.3456C5.49675 7.19719 5.13666 8.00331 4.51193 8.611C3.8872 9.21869 3.04989 9.5742 2.15618 9.61554L0.308026 9.69409C0.13449 9.70236 0 9.83464 0 10C0 10.1654 0.13449 10.2976 0.308026 10.3059L2.15618 10.3845C3.04989 10.4217 3.8872 10.7813 4.51193 11.389C5.13666 11.9967 5.49675 12.8028 5.51844 13.6544L5.6833 19.7065C5.68764 19.8718 5.82647 20 6 20C6.17354 20 6.31236 19.8718 6.3167 19.7065L6.48156 13.6544C6.50325 12.8028 6.86334 11.9967 7.48807 11.389C8.1128 10.7813 8.95011 10.4258 9.84382 10.3845L11.692 10.3059C11.8655 10.2976 12 10.1654 12 10C12 9.83464 11.8612 9.70236 11.692 9.69409Z%27 fill=%27black%27%3E%3C/path%3E%3C/svg%3E") center / contain no-repeat; mask: url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2712%27 height=%2720%27 viewBox=%270 0 12 20%27 fill=%27none%27%3E%3Cpath d=%27M11.692 9.69409L9.84382 9.61554C8.95011 9.57834 8.1128 9.21869 7.48807 8.611C6.86334 8.00331 6.50325 7.19719 6.48156 6.3456L6.3167 0.29351C6.31236 0.128152 6.17354 0 6 0C5.82647 0 5.68764 0.128152 5.6833 0.29351L5.51844 6.3456C5.49675 7.19719 5.13666 8.00331 4.51193 8.611C3.8872 9.21869 3.04989 9.5742 2.15618 9.61554L0.308026 9.69409C0.13449 9.70236 0 9.83464 0 10C0 10.1654 0.13449 10.2976 0.308026 10.3059L2.15618 10.3845C3.04989 10.4217 3.8872 10.7813 4.51193 11.389C5.13666 11.9967 5.49675 12.8028 5.51844 13.6544L5.6833 19.7065C5.68764 19.8718 5.82647 20 6 20C6.17354 20 6.31236 19.8718 6.3167 19.7065L6.48156 13.6544C6.50325 12.8028 6.86334 11.9967 7.48807 11.389C8.1128 10.7813 8.95011 10.4258 9.84382 10.3845L11.692 10.3059C11.8655 10.2976 12 10.1654 12 10C12 9.83464 11.8612 9.70236 11.692 9.69409Z%27 fill=%27black%27%3E%3C/path%3E%3C/svg%3E") center / contain no-repeat; }',
						],
						self::layer( 'fade-left', 0, 1500, [ 'distance' => 50, 'easing' => 'ease-in-out' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => 'Forward-Thinking IT Solutions for the Future.',
							'preset'                    => 'none',
							'tag'                       => 0 === $i ? 'h1' : 'h2',
							'color'                     => '#2a3442',
							'typography_font_family'    => 'Archivo',
							'typography_font_weight'    => '700',
							'typography_font_size'      => $px( 64 ),
							'typography_font_size_mobile' => $px( 42 ),
							'typography_line_height'    => [ 'size' => 1.06, 'unit' => 'em' ],
							'typography_letter_spacing' => $px( -1 ),
							'_custom_css'               => 'selector { max-width: 540px !important; margin: 0 0 27px !important; }',
						],
						self::layer( 'stretch-in', 700, 1500, [ 'split' => 'wordlines', 'stagger' => 200, 'easing' => $smo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'Forward-thinking IT solutions for future empower businesses to adapt and thrive in an ever-evolving.',
							'size'                   => 'body',
							'color'                  => '#3b3b3b',
							'typography_font_family' => 'Inter',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => $px( 28 ),
							'_custom_css'            => 'selector { max-width: 540px !important; margin: 0 0 35px !important; }',
						],
						self::layer( 'fade-up', 1000, 3000, [ 'distance' => 50, 'easing' => $smo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Discover More', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $ico( 'arrow-right', '<path fill-rule="evenodd" clip-rule="evenodd" d="M14.2016 5.16589C12.2512 5.16589 10.4736 3.31505 10.4736 1.28255V0.449219H8.87356V1.28255C8.87356 2.76089 9.49596 4.14755 10.4728 5.16589H0.601562V6.83256H10.4728C9.49596 7.85089 8.87356 9.23756 8.87356 10.7159V11.5492H10.4736V10.7159C10.4736 8.68339 12.2512 6.83256 14.2016 6.83256H15.0016V5.16589H14.2016Z"/>', '0 0 15 12' ), 'icon_after' => 'yes' ] ],
							'typography_font_family'    => 'Archivo',
							'typography_font_weight'    => '600',
							'typography_font_size'      => $px( 16 ),
							'typography_line_height'    => $px( 28 ),
							'typography_letter_spacing' => $px( -1 ),
							'padding'                   => $box( 16, 28, 16, 28 ),
							'radius'                    => $px( 100 ),
							'border_width'              => $px( 0 ),
							'filled_color'              => '#2a3442',
							'filled_bg'                 => '#ffd0ad',
							'filled_color_hover'        => '#ffffff',
							'filled_bg_hover'           => '#65dc8d',
							'_custom_css'               => 'selector .shelfgrid-ps-btn { gap: 5px; } selector .shelfgrid-ps-btn__icon svg { width: 15px; height: 12px; }',
						],
						self::layer( 'fade-up', 1200, 3000, [ 'distance' => 50, 'easing' => $smo ] )
					)
				)
			);
		}
		$all['agenriver-it'] = [
			'title'       => 'ShelfGrid Slider: Agenriver IT consulting',
			'description' => 'Light framed fade hero: photo settles from 120%, a shape drifts in from the left, star slug, title lines stretch in, a rotating scroll badge spins up; circle social icons and green ring dots (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[ 'align' => 'full', 'content_width' => 'full', 'padding' => $box( 20, 20, 20, 20 ), 'padding_mobile' => $box( 0, 0, 0, 0 ) ],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition' => 'fade', 'speed' => 1000, 'easing' => 'ease', 'rewind' => 'yes', 'autoplay' => 'yes', 'interval' => 4000,
						'arrows' => '', 'pagination' => '', 'progress' => '', 'auto_anim' => '',
						'height' => $px( 1035 ), 'height_tablet' => $px( 900 ), 'height_mobile' => $px( 820 ),
					],
					$s
				)
			),
		];

		/* ---- Startup agency (node 3682d59f): photo spins back, red shape grows, team card flips in, man rises, red line draws ---- */
		$su  = $mget( 'shelfgrid_ps_agn_startup_media' );
		$avs = '';
		foreach ( [ 'ht1.webp', 'ht2.webp', 'ht3.webp', 'ht4.webp' ] as $f ) {
			$avs .= self::block(
				'shelfgrid/ps-image',
				[
					'image'       => $su( $f ),
					'image_size'  => 'full',
					'alt'         => '',
					'_custom_css' => 'selector { flex: 0 0 32px; width: 32px !important; max-width: none !important; margin: 0 2px 0 0 !important; } selector .shelfgrid-ps-image__img { width: 32px !important; height: 36px !important; max-width: none !important; object-fit: cover; border-radius: 2px; display: block; }',
				]
			);
		}
		$card = self::block(
			'shelfgrid/container',
			array_merge(
				[
					'content_width'    => 'full',
					'width'            => $px( 326 ),
					'min_height'       => $px( 231 ),
					'padding'          => $box( 16, 16, 16, 16 ),
					'flex_direction'   => 'column',
					'flex_align_items' => 'flex-start',
					'flex_gap'         => $zero,
					'custom_css'       => 'selector { position: relative; z-index: 3; flex: 0 0 auto; width: 326px !important; max-width: 326px !important; }',
				],
				self::layer( 'flip-3d', 400, 1000, [ 'easing' => 'ease-in-out' ] )
			),
			self::block(
				'shelfgrid/ps-shape',
				[
					'svg'         => $svgf( 'startup-card.svg' ),
					'fit'         => 'inline',
					'intro'       => '',
					'_position'   => 'absolute',
					'_pos_left'   => $px( 0 ),
					'_pos_top'    => $px( -3 ),
					'_pos_z'      => -1,
					'_custom_css' => 'selector { width: 326px !important; max-width: none !important; margin: 0 !important; z-index: -1 !important; pointer-events: none; }',
				]
			)
			. self::block(
				'shelfgrid/ps-text',
				[
					'text'                   => 'We have 40+ talented and skilled team members.',
					'size'                   => 'body',
					'color'                  => '#212326',
					'typography_font_family' => 'Inter',
					'typography_font_weight' => '500',
					'typography_font_size'   => $px( 16 ),
					'typography_line_height' => [ 'size' => 1.25, 'unit' => 'em' ],
					'_custom_css'            => 'selector { max-width: 161px !important; margin: 0 0 14px !important; }',
				]
			)
			. self::block(
				'shelfgrid/container',
				[ 'content_width' => 'full', 'padding' => $box( 0, 0, 0, 0 ), 'flex_direction' => 'row', 'flex_wrap' => 'nowrap', 'flex_gap' => $zero ],
				$avs
			)
			. self::block(
				'shelfgrid/ps-shape',
				[
					'svg'         => $svgf( 'startup-arrow.svg' ),
					'fit'         => 'inline',
					'intro'       => '',
					'_position'   => 'absolute',
					'_pos_right'  => $px( 112 ),
					'_pos_bottom' => $px( 70 ),
					'_custom_css' => 'selector { width: 40px !important; max-width: none !important; margin: 0 !important; pointer-events: none; }',
				]
			)
			. self::block(
				'shelfgrid/ps-heading',
				[
					'title'                     => '40+',
					'preset'                    => 'none',
					'tag'                       => 'p',
					'color'                     => '#ffffff',
					'typography_font_family'    => 'Inter',
					'typography_font_weight'    => '700',
					'typography_font_size'      => $px( 48 ),
					'typography_line_height'    => [ 'size' => 1.2, 'unit' => 'em' ],
					'typography_letter_spacing' => $px( -2 ),
					'_position'                 => 'absolute',
					'_pos_right'                => $px( 8 ),
					'_pos_bottom'               => $px( 8 ),
					'_custom_css'               => 'selector { width: 112px !important; height: 68px; margin: 0 !important; display: flex; align-items: center; justify-content: center; border-radius: 6px; background: #ffb884; } selector .shelfgrid-ps-heading__title { text-shadow: 2px 4px 8px rgba(0,0,0,.16); }',
				]
			)
		);
		$s   = '';
		foreach ( [ [ 'hero-4.webp', 'hero-4_4.webp' ], [ 'hero-4_2.webp', 'hero-4_6.png' ], [ 'hero-4_3.webp', 'hero-4_4-1.webp' ] ] as $i => $row ) {
			$sid = substr( md5( wp_generate_uuid4() ), 0, 7 );
			$s  .= self::slide(
				'Empowering Startups ' . ( $i + 1 ),
				[
					'_id'                    => $sid,
					'bg_background'          => 'classic',
					'bg_color'               => '#f6f2ec',
					'bg_image'               => $su( $row[0] ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'ken_burns'              => 'spin-settle',
					'ken_burns_scale'        => 1.5,
					'ken_burns_duration'     => [ 'size' => 2, 'unit' => 's' ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 168, 0, 120, 0 ),
					'content_padding_mobile' => $box( 120, 0, 100, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#212326',
					'_custom_css'            => 'selector { --su-gx: 15px; --shelfgrid-ps-kb-rot: -15deg; padding-left: max(var(--su-gx), calc((100% - 1296px) / 2)) !important; padding-right: max(var(--su-gx), calc((100% - 1296px) / 2)) !important; } selector::before { content: ""; position: absolute; left: 0; bottom: 214px; z-index: 1; width: 0; height: 1px; background: #f05757; transition: width 1800ms ease-in-out; pointer-events: none; } .splide__slide.is-active > .shelfgrid-psl-' . $sid . '::before { width: 100%; }',
				],
				( 0 === $i ? $dots( '#ffffff', '#f05757', [] ) : '' )
				. self::block(
					'shelfgrid/container',
					array_merge(
						[
							'content_width' => 'full',
							'padding'       => $box( 0, 0, 0, 0 ),
							'custom_css'    => 'selector { position: absolute !important; right: 130px; bottom: 0; width: 778px; height: 778px; z-index: 1; background: #f05757; clip-path: polygon(7.906% 72.402%, 57.243% 72.402%, 95.181% 30.484%, 95.181% 30.484%, 96.993% 28.126%, 98.364% 25.578%, 99.298% 22.893%, 99.797% 20.125%, 99.865% 17.326%, 99.503% 14.549%, 98.716% 11.848%, 97.505% 9.275%, 95.873% 6.884%, 93.824% 4.727%, 93.824% 4.727%, 91.453% 2.925%, 88.892% 1.561%, 86.194% 0.632%, 83.411% 0.135%, 80.597% 0.068%, 77.806% 0.428%, 75.091% 1.211%, 72.505% 2.416%, 70.101% 4.039%, 67.933% 6.078%, 7.906% 72.402%, 24.047% 108.878%, 21.908% 110.472%, 19.601% 111.718%, 17.168% 112.613%, 14.649% 113.155%, 12.085% 113.342%, 9.517% 113.172%, 6.984% 112.643%, 4.528% 111.752%, 2.19% 110.498%, 0.011% 108.878%, 0.011% 108.878%, 24.047% 108.878%); transform-origin: center; } @media (max-width: 1199px) { selector { display: none !important; } }',
						],
						self::layer( 'stretch-in', 500, 1500, [ 'easing' => 'ease-in-out' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $su( 'brand_mark.webp' ),
							'image_size'  => 'full',
							'alt'         => '',
							'_position'   => 'absolute',
							'_pos_right'  => $px( 0 ),
							'_pos_bottom' => $px( 0 ),
							'_pos_z'      => 1,
							'_custom_css' => 'selector { width: 300px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: 300px !important; height: auto !important; max-width: none !important; display: block; }',
						],
						self::layer( 'fade-left', 2000, 2000, [ 'distance' => 300, 'easing' => $smo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $su( $row[1] ),
							'image_size'  => 'full',
							'alt'         => '',
							'_position'   => 'absolute',
							'_pos_right'  => $px( 200 ),
							'_pos_bottom' => $px( 0 ),
							'_pos_z'      => 2,
							'_custom_css' => 'selector { width: auto !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { height: 960px !important; width: auto !important; max-width: none !important; display: block; } @media (max-width: 1199px) { selector { display: none !important; } }',
						],
						self::layer( 'rise', 800, 1500, [ 'distance' => 960, 'easing' => $smo ] )
					)
				)
				. $card
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => 'Empowering Startups to Shape the Future.',
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#212326',
							'typography_font_family'      => 'Inter',
							'typography_font_weight'      => '800',
							'typography_font_size'        => $px( 64 ),
							'typography_font_size_mobile' => $px( 40 ),
							'typography_line_height'      => [ 'size' => 1.14, 'unit' => 'em' ],
							'typography_text_transform'   => 'uppercase',
							'_custom_css'                 => 'selector { position: relative; z-index: 4; max-width: 730px !important; margin: 205px 0 0 !important; }',
						],
						self::layer( 'blur-stretch', 700, 1500, [ 'split' => 'words', 'stagger' => 150, 'easing' => $smo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'Empowering visionary startups with dynamic branding, cutting-edge design, and digital strategies.',
							'size'                   => 'body',
							'color'                  => '#3b3b3b',
							'typography_font_family' => 'Inter',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => $px( 28 ),
							'_custom_css'            => 'selector { position: relative; z-index: 4; max-width: 530px !important; margin: 65px 0 0 !important; }',
						],
						self::layer( 'stretch-in', 1600, 1500, [ 'easing' => $smo ] )
					)
				)
			);
		}
		$all['agenriver-startup'] = [
			'title'       => 'ShelfGrid Slider: Agenriver startup',
			'description' => 'Fade hero set in from the left: the photo spins back from 1.5× / −15°, a red diagonal shape grows, a team card flips in, the cut-out rises, a red line draws, title words unblur; red ring dots (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[ 'align' => 'full', 'content_width' => 'full', 'padding' => $box( 0, 0, 0, 92 ), 'padding_tablet' => $box( 0, 0, 0, 0 ), 'padding_mobile' => $box( 0, 0, 0, 0 ) ],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition' => 'fade', 'speed' => 1000, 'easing' => 'ease', 'rewind' => 'yes', 'autoplay' => 'yes', 'interval' => 4000,
						'arrows' => '', 'pagination' => '', 'progress' => '', 'auto_anim' => '',
						'height' => $px( 1064 ), 'height_tablet' => $px( 900 ), 'height_mobile' => $px( 820 ),
					],
					$s
				)
			),
		];

		/* ---- Financial agency (node 323662eb): masked curved-bottom fade, soft-focus photo, fanning cards + line, vertical 01 | 03 counter ---- */
		$fn  = $mget( 'shelfgrid_ps_agn_fin_media' );
		$mask = $fn( 'mask.png' );
		$cards = '';
		foreach ( [ [ 'master-card-1.webp', 0, 0 ], [ 'master-card-2.webp', 10, -1 ], [ 'master-card-3.webp', 20, -2 ] ] as $k => $cd ) {
			$cards .= self::block(
				'shelfgrid/ps-image',
				[
					'image'       => $fn( $cd[0] ),
					'image_size'  => 'full',
					'alt'         => '',
					'_custom_css' => 'selector { ' . ( $k ? 'position: absolute !important; left: 0; bottom: 0; ' : 'position: relative; ' ) . 'z-index: ' . $cd[2] . '; width: 123px !important; max-width: none !important; margin: 0 !important; transform-origin: bottom right; filter: drop-shadow(12px -4px 16px rgba(0,0,0,.4)); transition: rotate .6s cubic-bezier(0.2,0.8,0.2,1); } .is-active selector { rotate: ' . $cd[1] . 'deg; transition-delay: 1.5s; } selector .shelfgrid-ps-image__img { width: 123px !important; height: auto !important; max-width: none !important; display: block; }',
				]
			);
		}
		$s   = '';
		foreach ( [ 'h1-img-1.webp', 'h1-img-2.webp', 'h1-img-3.webp' ] as $i => $file ) {
			$s .= self::slide(
				'Empower Yourself ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#f2f3f3',
					'bg_image'               => $fn( $file ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'ken_burns'              => 'soft-focus',
					'ken_burns_scale'        => 1.1,
					'ken_burns_duration'     => [ 'size' => 2, 'unit' => 's' ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 285, 0, 285, 0 ),
					'content_padding_mobile' => $box( 180, 0, 200, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#3b3b3b',
					'_custom_css'            => 'selector { --fn-gx: 15px; padding-left: max(var(--fn-gx), calc((100% - 1312px) / 2)) !important; padding-right: max(var(--fn-gx), calc((100% - 1312px) / 2)) !important; }',
				],
				( 0 === $i
					? self::block(
						'shelfgrid/ps-shape',
						[
							'svg'         => $svgf( 'fin-arc.svg' ),
							'fit'         => 'inline',
							'intro'       => '',
							'_position'   => 'absolute',
							'_ps_fixed'   => 'yes',
							'_pos_left'   => $px( 0 ),
							'_pos_top'    => [ 'size' => 50, 'unit' => '%' ],
							'_pos_center' => 'y',
							'_pos_z'      => 4,
							'_custom_css' => 'selector { width: 106px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } @media (max-width: 1199px) { selector { display: none !important; } }',
						]
					)
					. $soc( [ '_yt' => true, '_pos_left' => $px( 46 ), '_pos_top' => [ 'size' => 50, 'unit' => '%' ], '_custom_css' => '@media (max-width: 1199px) { selector { display: none !important; } }' ] )
					. self::block(
						'shelfgrid/ps-nav-pagination',
						[
							'style'       => 'fraction',
							'direction'   => 'column',
							'pad'         => 'yes',
							'_position'   => 'absolute',
							'_ps_fixed'   => 'yes',
							'_pos_right'  => $px( 80 ),
							'_pos_top'    => [ 'size' => 50, 'unit' => '%' ],
							'_pos_center' => 'y',
							'_pos_z'      => 5,
							'_custom_css' => 'selector { width: auto !important; font-family: "Inter Tight", sans-serif; font-size: 16px; font-weight: 500; line-height: 1; } selector .shelfgrid-ps-nav-pag__fraction { display: flex; flex-direction: column; align-items: center; gap: 37px; position: relative; } selector .shelfgrid-ps-nav-pag__cur { color: #2dffa6; } selector .shelfgrid-ps-nav-pag__total { color: rgba(255,255,255,.6); } selector .shelfgrid-ps-nav-pag__sep { height: 16px; color: transparent; } selector .shelfgrid-ps-nav-pag__fraction::after { content: ""; position: absolute; left: 50%; top: 50%; width: 1px; height: 68px; transform: translate(-50%, -50%); background: #2dffa6; }',
						]
					)
					: '' )
				. self::block(
					'shelfgrid/container',
					[
						'content_width'    => 'full',
						'padding'          => $box( 0, 0, 0, 0 ),
						'flex_direction'   => 'row',
						'flex_wrap'        => 'nowrap',
						'flex_align_items' => 'flex-end',
						'flex_gap'         => $zero,
						'custom_css'       => 'selector { position: absolute !important; right: 0; bottom: 137px; width: 33% !important; z-index: 2; } selector::after { content: ""; position: absolute; right: 0; bottom: 31px; height: 1px; width: calc(100% - 123px - 10px); background: #ddf9d8; transform-origin: right; transform: scaleX(0); transition: transform 1s cubic-bezier(0.2,0.8,0.2,1); } .is-active selector::after { transform: scaleX(1); transition-delay: .5s; } @media (max-width: 1199px) { selector { display: none !important; } }',
					],
					self::block(
						'shelfgrid/container',
						[ 'content_width' => 'full', 'padding' => $box( 0, 0, 0, 0 ), 'custom_css' => 'selector { position: relative; flex: 0 0 123px; width: 123px !important; }' ],
						$cards
					)
					. self::block(
						'shelfgrid/ps-shape',
						array_merge(
							[
								'svg'         => $svgf( 'fin-dot.svg' ),
								'fit'         => 'inline',
								'intro'       => '',
								'_custom_css' => 'selector { flex: 0 0 48px; width: 48px !important; max-width: none !important; margin: 0 0 8px -24px !important; position: relative; z-index: 2; }',
							],
							self::layer( 'zoom-in', 1100, 1000, [ 'easing' => $smo ] )
						)
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => 'Empower Yourself Financially with Our Assistance.',
							'preset'                    => 'none',
							'tag'                       => 0 === $i ? 'h1' : 'h2',
							'color'                     => '#3b3b3b',
							'typography_font_family'    => 'Inter Tight',
							'typography_font_weight'    => '500',
							'typography_font_size'      => $px( 64 ),
							'typography_font_size_mobile' => $px( 42 ),
							'typography_line_height'    => [ 'size' => 1.062, 'unit' => 'em' ],
							'typography_letter_spacing' => $px( -0.8 ),
							'typography_text_transform' => 'capitalize',
							'_custom_css'               => 'selector { max-width: 560px !important; margin: 0 0 22px !important; }',
						],
						self::layer( 'fade-up', 300, 1000, [ 'distance' => 40, 'easing' => $smo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'Empower yourself financially with our expert guidance, providing the tools and support you need to achieve lasting success.',
							'size'                   => 'body',
							'color'                  => '#3d3d3d',
							'typography_font_family' => 'Inter Tight',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => $px( 28 ),
							'_custom_css'            => 'selector { max-width: 560px !important; margin: 0 0 32px !important; }',
						],
						self::layer( 'fade-up', 500, 1000, [ 'distance' => 40, 'easing' => $smo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                   => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'discover more', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $ico( 'arrow-right', '<path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8"/>' ), 'icon_after' => 'yes' ] ],
							'typography_font_family'    => 'Inter Tight',
							'typography_font_weight'    => '500',
							'typography_font_size'      => $px( 16 ),
							'typography_line_height'    => [ 'size' => 1.5, 'unit' => 'em' ],
							'typography_letter_spacing' => $px( 0.5 ),
							'typography_text_transform' => 'capitalize',
							'padding'                   => $box( 16, 28, 16, 28 ),
							'radius'                    => $px( 6 ),
							'border_width'              => $px( 0 ),
							'filled_color'              => '#ffffff',
							'filled_bg'                 => '#8811ff',
							'filled_color_hover'        => '#ffffff',
							'filled_bg_hover'           => '#1e1e1e',
							'_custom_css'               => 'selector .shelfgrid-ps-btn { gap: 8px; } selector .shelfgrid-ps-btn__icon svg { width: 18px; height: 14px; }',
						],
						self::layer( 'fade-up', 700, 1000, [ 'distance' => 40, 'easing' => $smo ] )
					)
				)
			);
		}
		$all['agenriver-financial'] = [
			'title'       => 'ShelfGrid Slider: Agenriver financial',
			'description' => 'Fade hero masked to a curved bottom: the photo settles out of a soft blur (Ken Burns "Soft focus"), text fades up, three cards fan out and a line draws to the edge; circle social icons on an arc and a vertical 01 | 03 counter (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 0, 0, 0 ),
					'custom_css'    => 'selector { overflow: hidden; -webkit-mask-image: url(' . esc_url_raw( $mask['url'] ) . '); mask-image: url(' . esc_url_raw( $mask['url'] ) . '); -webkit-mask-size: 100% 100%; mask-size: 100% 100%; -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition' => 'fade', 'speed' => 1000, 'easing' => 'ease', 'rewind' => 'yes', 'autoplay' => 'yes', 'interval' => 5000,
						'arrows' => '', 'pagination' => '', 'progress' => '', 'auto_anim' => '',
						'height' => $px( 940 ), 'height_tablet' => $px( 860 ), 'height_mobile' => $px( 760 ),
					],
					$s
				)
			),
		];


		/* Artisticx home-slider (themexriver.com/wp/artisticx/home-slider, node 44a1c11): fade; letters slide in, cut-out rises, sparkle-hover button, dots */
		$media = get_option( 'shelfgrid_ps_artisticx_media', [] );
		$ax    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$tex   = $ax( 'banner-bg.webp' );
		// Sparkles: [ size w, h, rest css, hover css ] (source .btn-shape1..6).
		$sparks = [
			[ 6, 16, 'left: 0; top: 0; rotate: 90deg;', 'top: -30px; rotate: 0deg;' ],
			[ 13, 11, 'left: 0; top: 0; rotate: 90deg;', 'top: -15px; left: -25px; rotate: 0deg;' ],
			[ 12, 12, 'left: 0; top: 0; rotate: 90deg;', 'top: 5px; left: -2px; rotate: 0deg;' ],
			[ 10, 14, 'right: 0; top: 0; rotate: -90deg;', 'rotate: 0deg;' ],
			[ 12, 13, 'right: 0; top: 0; rotate: -90deg;', 'top: 8px; right: -25px; rotate: 0deg;' ],
			[ 14, 9, 'right: 0; bottom: 0; rotate: -90deg;', 'bottom: -5px; right: -10px; rotate: 0deg;' ],
		];
		$sp_blocks = '';
		$sp_hover  = '';
		foreach ( $sparks as $k => $spk ) {
			$n          = $k + 1;
			$sp_blocks .= self::block(
				'shelfgrid/ps-shape',
				[
					'svg'          => (string) @file_get_contents( SHELFGRID_PS_PATH . 'assets/shapes/artisticx-spark-' . $n . '.svg' ),
					'fit'          => 'inline',
					'intro'        => '',
					'_css_classes' => 'ax-spark ax-spark-' . $n,
					'_custom_css'  => 'selector { position: absolute !important; ' . $spk[2] . ' width: ' . $spk[0] . 'px !important; max-width: none !important; margin: 0 !important; opacity: 0; pointer-events: none; transition: all .6s cubic-bezier(0.165, 0.84, 0.44, 1); }',
				]
			);
			$sp_hover  .= ' selector:hover .ax-spark-' . $n . ' { opacity: 1; ' . $spk[3] . ' }';
		}
		$s = '';
		foreach ( [ 'slide1.webp', 'slide1-9.webp', 'slide1-4.webp' ] as $i => $file ) {
			$s .= self::slide(
				'Innovative Solutions ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#e7eaf2',
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 285, 0, 205, 0 ),
					'content_padding_mobile' => $box( 180, 0, 360, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#261723',
					'_custom_css'            => 'selector { --ax-gx: 15px; padding-left: max(var(--ax-gx), calc((100% - 1226px) / 2)) !important; padding-right: max(var(--ax-gx), calc((100% - 1226px) / 2)) !important; } selector > .shelfgrid-ps-bg::after { content: ""; position: absolute; inset: 0; opacity: .05; background: url(' . esc_url_raw( $tex['url'] ) . ') center / cover no-repeat; }',
				],
				self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $ax( $file ),
							'image_size'  => 'full',
							'alt'         => '',
							'_position'   => 'absolute',
							'_pos_right'  => $px( 0 ),
							'_pos_bottom' => $px( 0 ),
							'_pos_z'      => 1,
							'_custom_css' => 'selector { width: auto !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { height: 837px !important; width: auto !important; max-width: none !important; display: block; } @media (max-width: 1199px) { selector .shelfgrid-ps-image__img { height: 520px !important; } }',
						],
						self::layer( 'rise', 1000, 1200, [ 'distance' => 837, 'easing' => 'ease' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => 'Innovative Solutions for Creative Success',
							'preset'                    => 'none',
							'tag'                       => 0 === $i ? 'h1' : 'h2',
							'color'                     => '#261723',
							'typography_font_family'    => 'Inter Tight',
							'typography_font_weight'    => '500',
							'typography_font_size'      => $px( 64 ),
							'typography_font_size_mobile' => $px( 42 ),
							'typography_line_height'    => [ 'size' => 1.03, 'unit' => 'em' ],
							'typography_letter_spacing' => $px( -2 ),
							'_custom_css'               => 'selector { position: relative; z-index: 3; max-width: 500px !important; margin: 0 0 22px !important; }',
						],
						self::layer( 'fade-left', 500, 1000, [ 'distance' => 50, 'split' => 'chars', 'stagger' => 10, 'easing' => 'cubic-bezier(0.34, 1.56, 0.64, 1)' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => 'Transforming Ideas into Reality with Cutting-Edge Solutions and Unmatched Creative Expertise - Your Success Awaits!',
							'size'                   => 'body',
							'color'                  => '#261723',
							'typography_font_family' => 'Inter Tight',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 17 ),
							'typography_line_height' => $px( 26 ),
							'_custom_css'            => 'selector { position: relative; z-index: 3; max-width: 500px !important; margin: 0 !important; padding-left: 22px; } selector::before { content: ""; position: absolute; left: 0; top: 0; width: 2px; height: 100%; background: #fff; }',
						],
						self::layer( 'fade-up', 800, 800, [ 'distance' => 25, 'easing' => 'ease' ] )
					)
				)
				. self::block(
					'shelfgrid/container',
					array_merge(
						[
							'content_width' => 'full',
							'padding'       => $box( 0, 0, 0, 0 ),
							'custom_css'    => 'selector { position: relative; z-index: 3; display: inline-flex !important; width: auto !important; margin-top: 35px !important; }' . $sp_hover,
						],
						self::layer( 'fade-up', 1200, 800, [ 'distance' => 30, 'easing' => 'ease' ] )
					),
					$sp_blocks
					. self::block(
						'shelfgrid/ps-buttons',
						[
							'buttons'                   => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Discover More', 'link' => [ 'url' => '#' ], 'variant' => 'filled' ] ],
							'typography_font_family'    => 'Inter Tight',
							'typography_font_weight'    => '600',
							'typography_font_size'      => $px( 16 ),
							'typography_line_height'    => [ 'size' => 1.6, 'unit' => 'em' ],
							'typography_text_transform' => 'uppercase',
							'padding'                   => $box( 15, 35, 15, 35 ),
							'radius'                    => $px( 4 ),
							'border_width'              => $px( 0 ),
							'filled_color'              => '#de4a28',
							'filled_bg'                 => '#ffffff',
							'filled_color_hover'        => '#ffffff',
							'filled_bg_hover'           => '#de4a28',
							'_custom_css'               => 'selector { margin: 0 !important; }',
						]
					)
				)
			);
		}
		$all['artisticx'] = [
			'title'       => 'ShelfGrid Slider: Artisticx (letter slide-in hero)',
			'description' => 'Light fade hero with rounded bottom corners: title letters slide in one by one with a slight overshoot, the cut-out portrait rises, text and button fade up; hovering the button pops six sparkles; dots at the bottom (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 0, 0, 0 ),
					'custom_css'    => 'selector { overflow: hidden; border-radius: 0 0 48px 48px; position: relative; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'speed'         => 1000,
						'easing'        => 'ease',
						'rewind'        => 'yes',
						'autoplay'      => '',
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 852 ),
						'height_tablet' => $px( 820 ),
						'height_mobile' => $px( 900 ),
					],
					$s
				)
				. self::block(
					'shelfgrid/ps-nav-pagination',
					[
						'style'        => 'dots',
						'size'         => $px( 10 ),
						'gap'          => $px( 8 ),
						'active_scale' => 1,
						'color'        => '#ffffff',
						'active'       => '#de4a28',
						'_position'    => 'absolute',
						'_pos_left'    => $px( 0 ),
						'_pos_right'   => $px( 0 ),
						'_pos_bottom'  => $px( 24 ),
						'_pos_z'       => 5,
						'_custom_css'  => 'selector { width: auto !important; max-width: none !important; } selector .shelfgrid-ps-nav-pag__list { justify-content: center; }',
					]
				)
			),
		];


		/* Appica electronics (store-react-tf.appica.dev/electronics): gradient fade per product, gradient title, glass card over the cut-out with a product row, pill-progress dots (demo images imported) */
		$media = get_option( 'shelfgrid_ps_appica_media', [] );
		$ap    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$zero  = [ 'row' => 0, 'column' => 0, 'unit' => 'px', 'isLinked' => true ];
		$ease  = 'cubic-bezier(0.22, 1, 0.36, 1)';
		$cart  = [ 'library' => 'bootstrap', 'value' => 'bag-plus', 'svg' => '<path fill-rule="evenodd" d="M8 7.5a.5.5 0 0 1 .5.5v1.5H10a.5.5 0 0 1 0 1H8.5V12a.5.5 0 0 1-1 0v-1.5H6a.5.5 0 0 1 0-1h1.5V8a.5.5 0 0 1 .5-.5"/><path d="M8 1a2.5 2.5 0 0 1 2.5 2.5V4h-5v-.5A2.5 2.5 0 0 1 8 1m3.5 3v-.5a3.5 3.5 0 1 0-7 0V4H1v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V4zM2 5h12v9a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z"/>', 'id' => 0, 'url' => '' ];
		$rows  = [
			[ 'QuietComfort Ultra', 'url("data:image/svg+xml,%3Csvg fill=%27%23000000%27 viewBox=%27-0.72 10.49 25.44 3.43%27 xmlns=%27http://www.w3.org/2000/svg%27%3E%3Cpath d=%27M14.052 10.589a.69.69 0 0 0-.588.332l-.54.915c-.114.19.036.399.235.399h1.873l-.336.568a.274.274 0 0 1-.24.139h-.29a.113.113 0 0 1-.102-.164c.035-.062.112-.19.112-.19h-1.699l-.246.418c-.115.194.038.405.232.405h3.174a.692.692 0 0 0 .598-.34c.12-.206.405-.69.527-.896.123-.205-.032-.41-.228-.41h-1.873l.347-.586a.276.276 0 0 1 .231-.123h.292c.095 0 .135.102.105.155-.03.053-.117.199-.117.199h1.696l.254-.43c.094-.16-.023-.392-.24-.392h-3.18.003zm-1.344 0H9.537c-.23 0-.47.12-.592.329-.124.207-1.13 1.911-1.24 2.096-.109.185.042.397.236.397h3.177c.255 0 .48-.141.592-.33.111-.188 1.13-1.915 1.237-2.094.106-.18-.03-.4-.24-.4v.002zm-1.598.636c-.045.076-.89 1.505-.936 1.585a.276.276 0 0 1-.236.134h-.295c-.094 0-.138-.102-.102-.163l.94-1.592a.274.274 0 0 1 .235-.13h.296c.085 0 .143.091.097.167l.001-.001zm-2.919-.636H4.61l-1.39 2.354H0v.47h6.598a.69.69 0 0 0 .596-.336l.41-.697c.085-.145-.004-.331-.164-.379a.703.703 0 0 0 .583-.329c.115-.193.298-.506.402-.682a.266.266 0 0 0-.234-.4v-.001zM6.29 12.402l-.243.411a.267.267 0 0 1-.233.132h-.9l.419-.708h.857a.11.11 0 0 1 .099.166zm.694-1.178-.242.41a.266.266 0 0 1-.233.131h-.9l.418-.708h.858c.09 0 .14.093.098.167h.001zm11.194-.635-1.667 2.823h4.042l.276-.469h-2.345l.418-.707h2.345l.278-.47H19.18l.418-.709H24v-.468h-5.822z%27/%3E%3C/svg%3E")', 68, 56, 12, 'Advanced noise cancellation and adaptive sound.', '349', '429.00', 'QuietComfort Ultra is built for those who value every beat and seek clarity in every second. <strong>It’s about owning the moment.</strong>', 'hero_bose-quietcomfort-ultra.webp', 'products_bose-quietcomfort-ultra_1.webp', 'Bose QuietComfort Ultra', 'rgb(82,150,214)', 'rgb(29,86,140)', 'rgb(142,197,255)' ],
			[ 'Oculus Quest 2', 'url("data:image/svg+xml,%3Csvg fill=%27%230467DF%27 role=%27img%27 viewBox=%270 0 24 24%27 xmlns=%27http://www.w3.org/2000/svg%27%3E%3Ctitle%3EMeta%3C/title%3E%3Cpath d=%27M6.915 4.03c-1.968 0-3.683 1.28-4.871 3.113C.704 9.208 0 11.883 0 14.449c0 .706.07 1.369.21 1.973a6.624 6.624 0 0 0 .265.86 5.297 5.297 0 0 0 .371.761c.696 1.159 1.818 1.927 3.593 1.927 1.497 0 2.633-.671 3.965-2.444.76-1.012 1.144-1.626 2.663-4.32l.756-1.339.186-.325c.061.1.121.196.183.3l2.152 3.595c.724 1.21 1.665 2.556 2.47 3.314 1.046.987 1.992 1.22 3.06 1.22 1.075 0 1.876-.355 2.455-.843a3.743 3.743 0 0 0 .81-.973c.542-.939.861-2.127.861-3.745 0-2.72-.681-5.357-2.084-7.45-1.282-1.912-2.957-2.93-4.716-2.93-1.047 0-2.088.467-3.053 1.308-.652.57-1.257 1.29-1.82 2.05-.69-.875-1.335-1.547-1.958-2.056-1.182-.966-2.315-1.303-3.454-1.303zm10.16 2.053c1.147 0 2.188.758 2.992 1.999 1.132 1.748 1.647 4.195 1.647 6.4 0 1.548-.368 2.9-1.839 2.9-.58 0-1.027-.23-1.664-1.004-.496-.601-1.343-1.878-2.832-4.358l-.617-1.028a44.908 44.908 0 0 0-1.255-1.98c.07-.109.141-.224.211-.327 1.12-1.667 2.118-2.602 3.358-2.602zm-10.201.553c1.265 0 2.058.791 2.675 1.446.307.327.737.871 1.234 1.579l-1.02 1.566c-.757 1.163-1.882 3.017-2.837 4.338-1.191 1.649-1.81 1.817-2.486 1.817-.524 0-1.038-.237-1.383-.794-.263-.426-.464-1.13-.464-2.046 0-2.221.63-4.535 1.66-6.088.454-.687.964-1.226 1.533-1.533a2.264 2.264 0 0 1 1.088-.285z%27/%3E%3C/svg%3E")', 24, 16, 16, 'Experience ultimate immersion and stunning visual clarity.', '199', '299.00', 'Oculus Quest 2 is made for those who seek to live outside the ordinary. It’s more than just viewing. <strong>Experience presence like never before.</strong>', 'hero_meta-oculus-quest-2.webp', 'products_oculus-quest-2_1.webp', 'Meta Oculus Quest 2', 'rgb(233,143,65)', 'rgb(151,72,35)', 'rgb(255,184,106)' ],
			[ 'AuraSound', 'url("data:image/svg+xml,%3Csvg viewBox=%27-0.72 -0.72 25.44 25.44%27 fill=%27none%27 xmlns=%27http://www.w3.org/2000/svg%27%3E%3Ccircle cx=%2712%27 cy=%2712%27 r=%2712%27 fill=%27%236FB1F7%27/%3E%3Cpath d=%27M6 13.33V10.33C6 10.07 6.11 9.81 6.29 9.63C6.48 9.44 6.73 9.33 7 9.33C7.27 9.33 7.52 9.44 7.71 9.63C7.89 9.81 8 10.07 8 10.33V15C8 15.27 8.11 15.52 8.29 15.71C8.48 15.89 8.73 16 9 16C9.27 16 9.52 15.89 9.71 15.71C9.89 15.52 10 15.27 10 15V7C10 6.73 10.11 6.48 10.29 6.29C10.48 6.11 10.73 6 11 6C11.27 6 11.52 6.11 11.71 6.29C11.89 6.48 12 6.73 12 7V17C12 17.27 12.11 17.52 12.29 17.71C12.48 17.89 12.73 18 13 18C13.27 18 13.52 17.89 13.71 17.71C13.89 17.52 14 17.27 14 17V9.67C14 9.4 14.11 9.15 14.29 8.96C14.48 8.77 14.73 8.67 15 8.67C15.27 8.67 15.52 8.77 15.71 8.96C15.89 9.15 16 9.4 16 9.67V14.33C16 14.6 16.11 14.85 16.29 15.04C16.48 15.23 16.73 15.33 17 15.33C17.27 15.33 17.52 15.23 17.71 15.04C17.89 14.85 18 14.6 18 14.33V12%27 stroke=%27%23fff%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27/%3E%3C/svg%3E")', 24, 24, 24, 'Tiny wireless earbuds with huge, dynamic sound.', '135', '249.00', 'Nova is crafted for those who crave deep bass and seek comfort in daily life. <strong>Tiny but powerful. It’s about true freedom.</strong>', 'hero_aurasound-nova-earbuds.webp', 'products_aurasound-nova-earbuds_deep-black_1.webp', 'AuraSound Nova In-Ear Earbuds', 'rgb(166,164,255)', 'rgb(54,56,95)', 'rgb(196,180,255)' ],
		];
		$grad  = 'background: linear-gradient(90deg, #fff 0%, rgba(255,255,255,.5) 100%); -webkit-background-clip: text; background-clip: text; color: transparent !important; -webkit-text-fill-color: transparent;';
		$s     = '';
		foreach ( $rows as $i => $r ) {
			$hero  = $ap( $r[9] );
			$s    .= self::slide(
				$r[0],
				[
					'bg_background'          => 'gradient',
					'bg_color'               => $r[12],
					'bg_color_stop'          => [ 'unit' => '%', 'size' => 2 ],
					'bg_color_b'             => $r[13],
					'bg_color_b_stop'        => [ 'unit' => '%', 'size' => 98 ],
					'bg_gradient_angle'      => [ 'unit' => 'deg', 'size' => 264 ],
					'overlay_background'     => 'classic',
					'overlay_image'          => $ap( 'hero_sheen.webp' ),
					'overlay_size'           => 'cover',
					'overlay_position'       => 'center center',
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 0.8 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 144, 0, 60, 0 ),
					'content_padding_mobile' => $box( 120, 0, 440, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector > .shelfgrid-ps-overlay { mix-blend-mode: luminosity; } selector { --apc-gx: 50px; padding-left: max(var(--apc-gx), calc((100% - 1320px) / 2)) !important; padding-right: max(var(--apc-gx), calc((100% - 1320px) / 2)) !important; } selector::before { content: ""; position: absolute; left: 34%; top: 55px; z-index: 1; width: 902px; height: 902px; pointer-events: none; background: radial-gradient(closest-side, rgba(255,255,255,.24) 0%, rgba(255,255,255,.19) 26%, rgba(255,255,255,.08) 52%, rgba(255,255,255,0) 72%); } @media (max-width: 767px) { selector { --apc-gx: 16px; } }',
				],
				self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                  => $r[0],
							'preset'                 => 'none',
							'tag'                    => 'p',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Geist',
							'typography_font_weight' => '500',
							'typography_font_size'   => $px( 14 ),
							'typography_line_height' => $px( 20 ),
							'_custom_css'            => 'selector { width: auto !important; margin: 0 0 16px !important; } selector .shelfgrid-ps-heading__title { display: inline-flex; align-items: center; gap: 8px; padding: 2px 12px 2px 2px; border: 1px solid rgba(255,255,255,.2); border-radius: 999px; } selector .shelfgrid-ps-heading__title::before { content: ""; flex: 0 0 ' . $r[2] . 'px; height: 24px; border-radius: 999px; background: #fff ' . $r[1] . ' center / ' . $r[3] . 'px ' . $r[4] . 'px no-repeat; }',
						],
						self::layer( 'fade-left', 0, 700, [ 'distance' => 40, 'easing' => $ease ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $r[5],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Geist',
							'typography_font_weight'      => '500',
							'typography_font_size'        => $px( 48 ),
							'typography_font_size_mobile' => $px( 34 ),
							'typography_line_height'      => [ 'size' => 1.15, 'unit' => 'em' ],
							'_custom_css'                 => 'selector { max-width: 618px !important; margin: 0 0 40px !important; } selector .shelfgrid-ps-heading__title { ' . $grad . ' }',
						],
						self::layer( 'fade-left', 80, 700, [ 'distance' => 40, 'easing' => $ease ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                  => '<span class="apc-now">$' . $r[6] . '<span class="apc-c">.00</span></span><span class="apc-was">$' . $r[7] . '</span>',
							'preset'                 => 'none',
							'tag'                    => 'p',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Geist',
							'typography_font_weight' => '600',
							'typography_font_size'   => $px( 24 ),
							'typography_line_height' => $px( 30 ),
							'_custom_css'            => 'selector { margin: 0 0 28px !important; } selector .apc-now { ' . $grad . ' } selector .apc-c { font-size: 16.8px; font-weight: 500; } selector .apc-was { margin-left: 8px; font-size: 16px; color: rgba(255,255,255,.75); text-decoration: line-through; }',
						],
						self::layer( 'fade-left', 160, 700, [ 'distance' => 40, 'easing' => $ease ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Shop now', 'link' => [ 'url' => '#' ], 'variant' => 'filled' ] ],
							'typography_font_family' => 'Geist',
							'typography_font_weight' => '500',
							'typography_font_size'   => $px( 16 ),
							'typography_line_height' => $px( 24 ),
							'padding'                => $box( 12, 24, 12, 24 ),
							'radius'                 => $px( 16 ),
							'border_width'           => $px( 0 ),
							'filled_color'           => '#111827',
							'filled_bg'              => '#ffffff',
							'filled_color_hover'     => '#ffffff',
							'filled_bg_hover'        => '#111827',
							'_custom_css'            => 'selector { margin: 0 0 80px !important; }',
						],
						self::layer( 'fade-left', 240, 700, [ 'distance' => 40, 'easing' => $ease ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => $r[8],
							'size'                   => 'body',
							'color'                  => 'rgba(255,255,255,0.8)',
							'typography_font_family' => 'Geist',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 14 ),
							'typography_line_height' => $px( 20 ),
							'_custom_css'            => 'selector { max-width: 368px !important; margin: 0 !important; } selector strong { color: #fff; font-weight: 600; }',
						],
						self::layer( 'fade-left', 320, 700, [ 'distance' => 40, 'easing' => $ease ] )
					)
				)
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $hero,
							'image_size'  => 'full',
							'alt'         => $r[11],
							'_position'   => 'absolute',
							'_pos_left'   => [ 'size' => 52.57, 'unit' => '%' ],
							'_pos_top'    => $px( 299 ),
							'_pos_z'      => 1,
							'_custom_css' => 'selector { width: auto !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { height: 509px !important; width: auto !important; max-width: none !important; display: block; } @media (max-width: 767px) { selector { left: 5% !important; top: auto !important; bottom: -80px; } selector .shelfgrid-ps-image__img { height: 380px !important; } }',
						],
						self::layer( 'fade-left', 100, 900, [ 'distance' => 120, 'easing' => $ease ] )
					)
				)
				. self::block(
					'shelfgrid/container',
					array_merge(
						[
							'content_width'    => 'full',
							'padding'          => $box( 0, 0, 0, 0 ),
							'flex_direction'   => 'column',
							'flex_justify_content' => 'flex-end',
							'flex_gap'         => $zero,
							'custom_css'       => 'selector { position: absolute !important; left: 60.88%; top: 313px; z-index: 2; width: 270px !important; height: 377px; overflow: hidden; border-radius: 24px; border: 1px solid rgba(255,255,255,.4); background: rgba(255,255,255,.2); } @media (max-width: 767px) { selector { display: none !important; } }',
						],
						self::layer( 'fade-up', 300, 900, [ 'distance' => 40, 'easing' => $ease ] )
					),
					self::block(
						'shelfgrid/ps-image',
						[
							'image'       => $hero,
							'image_size'  => 'full',
							'alt'         => '',
							'_position'   => 'absolute',
							'_pos_left'   => $px( -113 ),
							'_pos_top'    => $px( -14 ),
							'_custom_css' => 'selector { width: auto !important; max-width: none !important; margin: 0 !important; z-index: 0; pointer-events: none; } selector .shelfgrid-ps-image__img { height: 509px !important; width: auto !important; max-width: none !important; display: block; }',
						]
					)
					. self::block(
						'shelfgrid/container',
						[
							'content_width'         => 'full',
							'width'                 => [ 'size' => 100, 'unit' => '%' ],
							'min_height'            => $px( 64 ),
							'padding'               => $box( 11, 16, 11, 11 ),
							'flex_direction'        => 'row',
							'flex_wrap'             => 'nowrap',
							'flex_align_items'      => 'center',
							'flex_gap'              => [ 'row' => 10, 'column' => 10, 'unit' => 'px', 'isLinked' => true ],
							'background_background' => 'classic',
							'background_color'      => $r[14],
							'custom_css'            => 'selector { position: relative; z-index: 1; margin-top: auto !important; }',
						],
						self::block(
							'shelfgrid/ps-image',
							[
								'image'       => $ap( $r[10] ),
								'image_size'  => 'full',
								'alt'         => '',
								'_custom_css' => 'selector { flex: 0 0 42px; width: 42px !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { width: 42px !important; height: 42px !important; max-width: none !important; object-fit: contain; display: block; }',
							]
						)
						. self::block(
							'shelfgrid/ps-heading',
							[
								'title'                  => $r[11] . '<br><span class="apc-rp">$' . $r[6] . '<span class="apc-c">.00</span></span>',
								'preset'                 => 'none',
								'tag'                    => 'p',
								'color'                  => '#111827',
								'typography_font_family' => 'Geist',
								'typography_font_weight' => '500',
								'typography_font_size'   => $px( 12 ),
								'typography_line_height' => $px( 18 ),
								'_custom_css'            => 'selector { flex: 1 1 auto; min-width: 0; margin: 0 !important; } selector .shelfgrid-ps-heading__title { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } selector .apc-rp { font-weight: 600; } selector .apc-c { font-size: 9px; }',
							]
						)
						. self::block(
							'shelfgrid/ps-buttons',
							[
								'buttons'      => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Add ' . $r[11] . ' to cart', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $cart, 'icon_after' => 'yes' ] ],
								'padding'      => $box( 0, 0, 0, 0 ),
								'radius'       => $px( 10 ),
								'border_width' => $px( 0 ),
								'filled_color' => '#111827',
								'filled_bg'    => '#ffffff',
								'filled_color_hover' => '#ffffff',
								'filled_bg_hover'    => '#111827',
								'_custom_css'  => 'selector { flex: 0 0 29px; margin: 0 !important; } selector .shelfgrid-ps-btn { width: 29px; height: 29px; justify-content: center; gap: 0; } selector .shelfgrid-ps-btn__text { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); } selector .shelfgrid-ps-btn__icon svg { width: 16px; height: 16px; }',
							]
						)
					)
				)
			);
		}
		$s = str_replace( [ 'url("data:image/svg+xml,%3Csvg fill=%27%23000000%27 viewBox=%27-0.72 10.49 25.44 3.43%27 xmlns=%27http://www.w3.org/2000/svg%27%3E%3Cpath d=%27M14.052 10.589a.69.69 0 0 0-.588.332l-.54.915c-.114.19.036.399.235.399h1.873l-.336.568a.274.274 0 0 1-.24.139h-.29a.113.113 0 0 1-.102-.164c.035-.062.112-.19.112-.19h-1.699l-.246.418c-.115.194.038.405.232.405h3.174a.692.692 0 0 0 .598-.34c.12-.206.405-.69.527-.896.123-.205-.032-.41-.228-.41h-1.873l.347-.586a.276.276 0 0 1 .231-.123h.292c.095 0 .135.102.105.155-.03.053-.117.199-.117.199h1.696l.254-.43c.094-.16-.023-.392-.24-.392h-3.18.003zm-1.344 0H9.537c-.23 0-.47.12-.592.329-.124.207-1.13 1.911-1.24 2.096-.109.185.042.397.236.397h3.177c.255 0 .48-.141.592-.33.111-.188 1.13-1.915 1.237-2.094.106-.18-.03-.4-.24-.4v.002zm-1.598.636c-.045.076-.89 1.505-.936 1.585a.276.276 0 0 1-.236.134h-.295c-.094 0-.138-.102-.102-.163l.94-1.592a.274.274 0 0 1 .235-.13h.296c.085 0 .143.091.097.167l.001-.001zm-2.919-.636H4.61l-1.39 2.354H0v.47h6.598a.69.69 0 0 0 .596-.336l.41-.697c.085-.145-.004-.331-.164-.379a.703.703 0 0 0 .583-.329c.115-.193.298-.506.402-.682a.266.266 0 0 0-.234-.4v-.001zM6.29 12.402l-.243.411a.267.267 0 0 1-.233.132h-.9l.419-.708h.857a.11.11 0 0 1 .099.166zm.694-1.178-.242.41a.266.266 0 0 1-.233.131h-.9l.418-.708h.858c.09 0 .14.093.098.167h.001zm11.194-.635-1.667 2.823h4.042l.276-.469h-2.345l.418-.707h2.345l.278-.47H19.18l.418-.709H24v-.468h-5.822z%27/%3E%3C/svg%3E")', 'url("data:image/svg+xml,%3Csvg fill=%27%230467DF%27 role=%27img%27 viewBox=%270 0 24 24%27 xmlns=%27http://www.w3.org/2000/svg%27%3E%3Ctitle%3EMeta%3C/title%3E%3Cpath d=%27M6.915 4.03c-1.968 0-3.683 1.28-4.871 3.113C.704 9.208 0 11.883 0 14.449c0 .706.07 1.369.21 1.973a6.624 6.624 0 0 0 .265.86 5.297 5.297 0 0 0 .371.761c.696 1.159 1.818 1.927 3.593 1.927 1.497 0 2.633-.671 3.965-2.444.76-1.012 1.144-1.626 2.663-4.32l.756-1.339.186-.325c.061.1.121.196.183.3l2.152 3.595c.724 1.21 1.665 2.556 2.47 3.314 1.046.987 1.992 1.22 3.06 1.22 1.075 0 1.876-.355 2.455-.843a3.743 3.743 0 0 0 .81-.973c.542-.939.861-2.127.861-3.745 0-2.72-.681-5.357-2.084-7.45-1.282-1.912-2.957-2.93-4.716-2.93-1.047 0-2.088.467-3.053 1.308-.652.57-1.257 1.29-1.82 2.05-.69-.875-1.335-1.547-1.958-2.056-1.182-.966-2.315-1.303-3.454-1.303zm10.16 2.053c1.147 0 2.188.758 2.992 1.999 1.132 1.748 1.647 4.195 1.647 6.4 0 1.548-.368 2.9-1.839 2.9-.58 0-1.027-.23-1.664-1.004-.496-.601-1.343-1.878-2.832-4.358l-.617-1.028a44.908 44.908 0 0 0-1.255-1.98c.07-.109.141-.224.211-.327 1.12-1.667 2.118-2.602 3.358-2.602zm-10.201.553c1.265 0 2.058.791 2.675 1.446.307.327.737.871 1.234 1.579l-1.02 1.566c-.757 1.163-1.882 3.017-2.837 4.338-1.191 1.649-1.81 1.817-2.486 1.817-.524 0-1.038-.237-1.383-.794-.263-.426-.464-1.13-.464-2.046 0-2.221.63-4.535 1.66-6.088.454-.687.964-1.226 1.533-1.533a2.264 2.264 0 0 1 1.088-.285z%27/%3E%3C/svg%3E")', 'url("data:image/svg+xml,%3Csvg viewBox=%27-0.72 -0.72 25.44 25.44%27 fill=%27none%27 xmlns=%27http://www.w3.org/2000/svg%27%3E%3Ccircle cx=%2712%27 cy=%2712%27 r=%2712%27 fill=%27%236FB1F7%27/%3E%3Cpath d=%27M6 13.33V10.33C6 10.07 6.11 9.81 6.29 9.63C6.48 9.44 6.73 9.33 7 9.33C7.27 9.33 7.52 9.44 7.71 9.63C7.89 9.81 8 10.07 8 10.33V15C8 15.27 8.11 15.52 8.29 15.71C8.48 15.89 8.73 16 9 16C9.27 16 9.52 15.89 9.71 15.71C9.89 15.52 10 15.27 10 15V7C10 6.73 10.11 6.48 10.29 6.29C10.48 6.11 10.73 6 11 6C11.27 6 11.52 6.11 11.71 6.29C11.89 6.48 12 6.73 12 7V17C12 17.27 12.11 17.52 12.29 17.71C12.48 17.89 12.73 18 13 18C13.27 18 13.52 17.89 13.71 17.71C13.89 17.52 14 17.27 14 17V9.67C14 9.4 14.11 9.15 14.29 8.96C14.48 8.77 14.73 8.67 15 8.67C15.27 8.67 15.52 8.77 15.71 8.96C15.89 9.15 16 9.4 16 9.67V14.33C16 14.6 16.11 14.85 16.29 15.04C16.48 15.23 16.73 15.33 17 15.33C17.27 15.33 17.52 15.23 17.71 15.04C17.89 14.85 18 14.6 18 14.33V12%27 stroke=%27%23fff%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27/%3E%3C/svg%3E")' ], [ 'L_BOSE', 'L_META', 'L_AURA' ], $s );
		$all['appica'] = [
			'title'       => 'ShelfGrid Slider: Appica electronics (glass product card)',
			'description' => 'Product hero: the gradient background cross-fades per product, a brand pill, gradient title and price slide in, the cut-out arrives with a glass card that frames it and holds a product row; Slider Pagination "Pill" fills with the autoplay (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 0, 0, 0 ),
					'custom_css'    => 'selector { position: relative; overflow: hidden; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'speed'         => 700,
						'easing'        => 'cubic-bezier(0.4, 0, 0.2, 1)',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 6500,
						'pause_hover'   => '',
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 758 ),
						'height_tablet' => $px( 760 ),
						'height_mobile' => $px( 900 ),
					],
					$s
				)
				. self::block(
					'shelfgrid/ps-nav-pagination',
					[
						'style'       => 'pill',
						'size'        => $px( 6 ),
						'gap'         => $px( 8 ),
						'color'       => 'rgba(255,255,255,0.25)',
						'active'      => '#ffffff',
						'_position'   => 'absolute',
						'_pos_left'   => $px( 50 ),
						'_pos_bottom' => $px( 64 ),
						'_pos_z'      => 5,
						'_custom_css' => 'selector { --shelfgrid-ps-np-size: 6px; left: max(50px, calc((100% - 1320px) / 2)) !important; width: auto !important; } @media (max-width: 767px) { selector { left: 16px !important; } }',
					]
				)
			),
		];


		/* Milano Pets home (pets.wpmilano.com, node 29c21e2): rounded boxed fade, photo settles, text rises (slide 1) / zooms in (slide 2), hover arrows, ring dots */
		$media = get_option( 'shelfgrid_ps_pets_media', [] );
		$pt    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$bi    = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$rows  = [
			[ 'Best friends', 'Happy &amp; Healthy', 'pet_s1.webp', 'fade-up' ],
			[ 'Pet fahsion', 'Stylish Accessories', 'pet_s2.webp', 'zoom-in' ],
		];
		$s = '';
		foreach ( $rows as $i => $r ) {
			$anim = function ( $delay ) use ( $r ) {
				return self::layer( $r[3], $delay, 800, 'fade-up' === $r[3] ? [ 'distance' => 40, 'easing' => 'ease' ] : [ 'easing' => 'ease' ] );
			};
			$s .= self::slide(
				wp_strip_all_tags( html_entity_decode( $r[1] ) ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#9c90c8',
					'bg_image'               => $pt( $r[2] ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'ken_burns'              => 'settle',
					'ken_burns_scale'        => 1.1,
					'ken_burns_duration'     => [ 'size' => 1.2, 'unit' => 's' ],
					'overlay_background'     => 'classic',
					'overlay_color'          => 'rgba(0,0,0,0.1)',
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-end',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 40, 71, 60, 71 ),
					'content_padding_mobile' => $box( 40, 24, 70, 24 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector { border-radius: 15px; }',
				],
				self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $r[0],
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'DM Sans',
							'typography_font_weight'    => '400',
							'typography_font_size'      => $px( 14 ),
							'typography_line_height'    => [ 'size' => 1.21, 'unit' => 'em' ],
							'typography_letter_spacing' => $px( -0.476 ),
							'_custom_css'               => 'selector { margin: 0 0 5px !important; }',
						],
						$anim( 800 )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $r[1],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'DM Sans',
							'typography_font_weight'      => '600',
							'typography_font_size'        => $px( 50 ),
							'typography_font_size_mobile' => $px( 36 ),
							'typography_line_height'      => [ 'size' => 1.21, 'unit' => 'em' ],
							'typography_letter_spacing'   => $px( -1.7 ),
							'_custom_css'                 => 'selector { margin: 0 !important; }',
						],
						$anim( 1000 )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                   => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Shop Collection', 'link' => [ 'url' => '#' ], 'variant' => 'filled' ] ],
							'typography_font_family'    => 'DM Sans',
							'typography_font_weight'    => '600',
							'typography_font_size'      => $px( 15 ),
							'typography_line_height'    => $px( 18 ),
							'typography_letter_spacing' => $px( -0.36 ),
							'padding'                   => $box( 15, 55, 15, 55 ),
							'radius'                    => $px( 30 ),
							'border_width'              => $px( 1 ),
							'filled_color'              => '#111111',
							'filled_bg'                 => '#ffffff',
							'filled_color_hover'        => '#ffffff',
							'filled_bg_hover'           => '#111111',
							'_custom_css'               => 'selector { margin: 24px 0 0 !important; } selector .shelfgrid-ps-btn { border-color: #fff; transition: transform .3s ease, background-color .3s, color .3s; } selector .shelfgrid-ps-btn:hover { transform: translateY(-3px); border-color: #111; }',
						],
						$anim( 1200 )
					)
				)
			);
		}
		$all['pets'] = [
			'title'       => 'ShelfGrid Slider: Milano Pets (boxed fade)',
			'description' => 'Rounded boxed fade slider: each photo settles from 110%, the subheading, heading and pill button rise in (slide 2 zooms them in); round white arrows appear on hover, ring dots at the bottom (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 15, 0, 15 ),
					'custom_css'    => 'selector { position: relative; } selector > .shelfgrid-block { width: 100% !important; max-width: 1420px !important; margin-left: auto !important; margin-right: auto !important; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'         => 'fade',
						'speed'              => 600,
						'easing'             => 'ease',
						'rewind'             => 'yes',
						'autoplay'           => 'yes',
						'interval'           => 3000,
						'arrows'             => 'yes',
						'arrows_position'    => 'sides',
						'arrows_reveal'      => 'yes',
						'arrow_prev'         => $bi( 'chevron-left', 'M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0' ),
						'arrow_next'         => $bi( 'chevron-right', 'M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708' ),
						'arrow_shape'        => 'circle',
						'arrow_size'         => $px( 50 ),
						'arrow_icon_size'    => $px( 14 ),
						'arrow_offset'       => $px( 20 ),
						'arrow_color'        => '#111111',
						'arrow_bg'           => '#ffffff',
						'arrow_border'       => '#ebebeb',
						'arrow_color_hover'  => '#ffffff',
						'arrow_bg_hover'     => '#111111',
						'arrow_border_hover' => '#111111',
						'pagination'         => '',
						'progress'           => '',
						'auto_anim'          => '',
						'radius'             => $px( 15 ),
						'height'             => $px( 600 ),
						'height_tablet'      => $px( 520 ),
						'height_mobile'      => $px( 480 ),
						'_custom_css'        => 'selector .shelfgrid-ps-splide, selector .splide__track { border-radius: 15px; overflow: hidden; } @media (max-width: 767px) { selector .shelfgrid-ps-arrows { display: none !important; } }',
					],
					$s
					. ''
				)
				. self::block(
					'shelfgrid/ps-nav-pagination',
					[
						'style'       => 'circles',
						'size'        => $px( 5 ),
						'ring_size'   => $px( 25 ),
						'gap'         => $px( 0 ),
						'color'       => 'rgba(255,255,255,0.4)',
						'active'      => '#ffffff',
						'ring_color'  => '#ffffff',
						'_position'   => 'absolute',
						'_pos_left'   => [ 'size' => 50, 'unit' => '%' ],
						'_pos_bottom' => $px( 34 ),
						'_pos_center' => 'x',
						'_pos_z'      => 5,
						'_custom_css' => 'selector { width: auto !important; max-width: none !important; margin: 0 !important; }',
					]
				)
			),
		];


		/* Woomen index-43 (creativelayers.net/themes/woomen-html, .su-banner-43-zoom): parallax slide loop, fixed WOOMEN wordmark, two Shop Now buttons, prev · 1 / 4 · next pill */
		$media = get_option( 'shelfgrid_ps_woomen_media', [] );
		$wm    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$bi    = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$ne    = $bi( 'arrow-up-right', 'M14 2.5a.5.5 0 0 0-.5-.5h-6a.5.5 0 0 0 0 1h4.793L2.146 13.146a.5.5 0 0 0 .708.708L13 3.707V8.5a.5.5 0 0 0 1 0z' );
		$s     = '';
		foreach ( [ 'banner-1.jpg', 'banner-2.jpg', 'banner-3.jpg', 'banner-4.jpg' ] as $i => $file ) {
			$s .= self::slide(
				'Elevate Your Wardrobe ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#7b7369',
					'bg_image'               => $wm( $file ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'overlay_background'     => 'classic',
					'overlay_color'          => '#1d1d1d',
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 0.2 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-end',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 120, 0, 60, 0 ),
					'content_padding_mobile' => $box( 120, 0, 110, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector { --wm-gx: 20px; padding-left: max(var(--wm-gx), calc((100% - 1830px) / 2 + 55px)) !important; padding-right: max(var(--wm-gx), calc((100% - 1830px) / 2 + 15px)) !important; }',
				],
				( 0 === $i ? self::block(
					'shelfgrid/ps-heading',
					[
						'title'                       => 'Woomen',
						'preset'                      => 'none',
						'tag'                         => 'p',
						'color'                       => '#ffffff',
						'typography_font_family'      => 'Tenor Sans',
						'typography_font_weight'      => '400',
						'typography_font_size'        => [ 'size' => 202, 'unit' => 'px' ],
						'typography_font_size_tablet' => [ 'size' => 120, 'unit' => 'px' ],
						'typography_font_size_mobile' => [ 'size' => 64, 'unit' => 'px' ],
						'typography_line_height'      => [ 'size' => 1.1, 'unit' => 'em' ],
						'typography_letter_spacing'   => [ 'size' => -6.06, 'unit' => 'px' ],
						'typography_text_transform'   => 'uppercase',
						'_position'                   => 'absolute',
						'_ps_fixed'                   => 'yes',
						'_pos_left'                   => [ 'size' => 50, 'unit' => '%' ],
						'_pos_top'                    => [ 'size' => 35, 'unit' => '%' ],
						'_pos_center'                 => 'both',
						'_pos_z'                      => 4,
						'_custom_css'                 => 'selector { width: auto !important; max-width: none !important; margin: 0 !important; white-space: nowrap; pointer-events: none; }',
					]
				) : '' )
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                     => 'JUST ARRIVED',
						'preset'                    => 'none',
						'tag'                       => 'p',
						'color'                     => '#ffffff',
						'typography_font_family'    => 'Tenor Sans',
						'typography_font_weight'    => '400',
						'typography_font_size'      => $px( 16 ),
						'typography_line_height'    => $px( 22.4 ),
						'typography_letter_spacing' => $px( -0.48 ),
						'_custom_css'               => 'selector { margin: 0 0 10px !important; }',
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                       => 'Elevate Your <br>Wardrobe',
						'preset'                      => 'none',
						'tag'                         => 0 === $i ? 'h1' : 'h2',
						'color'                       => '#ffffff',
						'typography_font_family'      => 'Tenor Sans',
						'typography_font_weight'      => '400',
						'typography_font_size'        => [ 'size' => 3.12, 'unit' => 'vw' ],
						'typography_font_size_tablet' => $px( 44 ),
						'typography_font_size_mobile' => $px( 32 ),
						'typography_line_height'      => [ 'size' => 1.25, 'unit' => 'em' ],
						'typography_letter_spacing'   => [ 'size' => 0.03, 'unit' => 'em' ],
						'_custom_css'                 => 'selector { margin: 0 0 15px !important; } selector .shelfgrid-ps-heading__title { font-size: clamp(32px, 3.12vw, 70px); }',
					]
				)
				. self::block(
					'shelfgrid/ps-text',
					[
						'text'                   => 'The best of the season, handpicked by us',
						'size'                   => 'body',
						'color'                  => '#ffffff',
						'typography_font_family' => 'Jost',
						'typography_font_weight' => '400',
						'typography_font_size'   => $px( 16 ),
						'typography_line_height' => $px( 26 ),
						'_custom_css'            => 'selector { max-width: 440px !important; margin: 0 0 30px !important; }',
					]
				)
				. self::block(
					'shelfgrid/ps-buttons',
					[
						'buttons'                   => [
							[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'SHOP NOW', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $ne, 'icon_after' => 'yes' ],
							[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'SHOP NOW', 'link' => [ 'url' => '#' ], 'variant' => 'outline', 'icon' => $ne, 'icon_after' => 'yes' ],
						],
						'typography_font_family'    => 'Open Sans',
						'typography_font_weight'    => '500',
						'typography_font_size'      => $px( 13 ),
						'typography_line_height'    => [ 'size' => 1, 'unit' => 'em' ],
						'typography_letter_spacing' => $px( 0.26 ),
						'padding'                   => $box( 20, 36, 20, 36 ),
						'radius'                    => $px( 8 ),
						'border_width'              => $px( 1 ),
						'filled_color'              => '#1d1d1d',
						'filled_bg'                 => '#ffffff',
						'filled_color_hover'        => '#1d1d1d',
						'filled_bg_hover'           => '#ffffff',
						'outline_color'             => '#ffffff',
						'outline_fill_hover'        => '#ffffff',
						'outline_text_hover'        => '#1d1d1d',
						'_custom_css'               => 'selector .shelfgrid-ps-buttons__list, selector > div { gap: 10px; } selector .shelfgrid-ps-btn { gap: 10px; border-color: #fff; } selector .shelfgrid-ps-btn--outline { padding: 18px 38px !important; } selector .shelfgrid-ps-btn__icon { overflow: hidden; } selector .shelfgrid-ps-btn__icon svg { width: 10px; height: 10px; transition: transform .38s cubic-bezier(.37,.08,.02,.93); } selector .shelfgrid-ps-btn:hover .shelfgrid-ps-btn__icon svg { transform: translate(110%, -100%); }',
					]
				)
			);
		}
		$all['woomen'] = [
			'title'       => 'ShelfGrid Slider: Woomen (parallax slide, wordmark)',
			'description' => 'Rounded full-width slide loop with a deep background parallax: the WOOMEN wordmark stays fixed over the slides, JUST ARRIVED + Tenor title, two Shop Now buttons, and a white pill with prev · 1 / 4 · next at the bottom right (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 0, 0, 0 ),
					'custom_css'    => 'selector { position: relative; overflow: hidden; border-radius: 6px; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'           => 'loop',
						'speed'                => 1500,
						'easing'               => 'ease',
						'autoplay'             => 'yes',
						'interval'             => 1500,
						'bg_parallax'          => 'yes',
						'bg_parallax_mode'     => 'inner',
						'bg_parallax_strength' => 52,
						'arrows'               => '',
						'pagination'           => '',
						'progress'             => '',
						'auto_anim'            => '',
						'height'               => $px( 931 ),
						'height_tablet'        => $px( 760 ),
						'height_mobile'        => $px( 640 ),
					],
					$s
				)
				. self::block(
					'shelfgrid/container',
					[
						'content_width'        => 'full',
						'padding'              => $box( 2, 14, 2, 14 ),
						'flex_direction'       => 'row',
						'flex_wrap'            => 'nowrap',
						'flex_justify_content' => 'center',
						'flex_align_items'     => 'center',
						'custom_css'           => 'selector { position: absolute !important; right: 160px; bottom: 60px; z-index: 5; width: 132px !important; height: 32px; background: #fff; border-radius: 120px; box-shadow: 0 4px 20px rgba(0,0,0,.05); } @media (max-width: 767px) { selector { right: 20px; bottom: 30px; } }',
					],
					self::block(
						'shelfgrid/ps-nav-arrows',
						[
							'direction'    => 'spread',
							'shape'        => 'none',
							'prev_icon'    => $bi( 'chevron-left', 'M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0' ),
							'next_icon'    => $bi( 'chevron-right', 'M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708' ),
							'size'         => $px( 24 ),
							'icon_size'    => $px( 11 ),
							'color'        => '#1d1d1d',
							'bg'           => 'rgba(255,255,255,0)',
							'border'       => 'rgba(255,255,255,0)',
							'color_hover'  => '#7b7369',
							'bg_hover'     => 'rgba(255,255,255,0)',
							'border_hover' => 'rgba(255,255,255,0)',
							'_position'    => 'absolute',
							'_pos_left'    => $px( 4 ),
							'_pos_right'   => $px( 4 ),
							'_pos_top'     => [ 'size' => 50, 'unit' => '%' ],
							'_pos_center'  => 'y',
							'_custom_css'  => 'selector { margin: 0 !important; }',
						]
					)
					. self::block(
						'shelfgrid/ps-nav-pagination',
						[
							'style'       => 'fraction',
							'pad'         => '',
							'_custom_css' => 'selector { width: 90px !important; margin: 0 !important; font-family: Jost, sans-serif; font-size: 14px; line-height: 28px; color: #1d1d1d; } selector .shelfgrid-ps-nav-pag__list { justify-content: center; position: relative; } selector .shelfgrid-ps-nav-pag__list::before, selector .shelfgrid-ps-nav-pag__list::after { content: ""; position: absolute; top: 0; bottom: 0; width: 1px; background: #e5e5e5; } selector .shelfgrid-ps-nav-pag__list::before { left: 15px; } selector .shelfgrid-ps-nav-pag__list::after { right: 15px; } selector .shelfgrid-ps-nav-pag__fraction { gap: 4px; color: #1d1d1d; } selector .shelfgrid-ps-nav-pag__cur, selector .shelfgrid-ps-nav-pag__total, selector .shelfgrid-ps-nav-pag__sep { color: #1d1d1d; font-size: 14px; }',
						]
					)
				)
			),
		];


		/* Formrest home-v2 (formrest.ecomnius.com/home-v2, node fr2HeroW): rounded boxed fade, photo settles, title lines rise out of masks, frosted ← 01/03 → pill */
		$media = get_option( 'shelfgrid_ps_formrest_media', [] );
		$fr    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$bi    = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$right = $bi( 'arrow-right', 'M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8' );
		$left  = $bi( 'arrow-left', 'M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8' );
		$expo  = 'cubic-bezier(0.22, 1, 0.36, 1)';
		$rows  = [
			[ 'The living edit', 'Room for<br>the everyday.', 'Pieces to settle into.<br>Space to make your own.', 'Explore seating', 'formrest-scene-morning.jpg' ],
			[ 'A corner of your own', 'Stay a little<br>longer.', 'A favourite seat.<br>A quiet moment, just for you.', 'Meet Cove', 'formrest-hero-colour-v1-02-cove-blue.jpg' ],
			[ 'Made for gathering', 'Good things<br>come together.', 'From the first coffee<br>to the last conversation.', 'Explore tables', 'formrest-hero-colour-v1-03-gather-clay.jpg' ],
		];
		$s = '';
		foreach ( $rows as $i => $r ) {
			$s .= self::slide(
				$r[0],
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#8a7f73',
					'bg_image'               => $fr( $r[4] ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'ken_burns'              => 'settle',
					'ken_burns_scale'        => 1.055,
					'ken_burns_duration'     => [ 'size' => 1.8, 'unit' => 's' ],
					'overlay_background'     => 'gradient',
					'overlay_color'          => 'rgba(0,0,0,0.55)',
					'overlay_color_stop'     => [ 'unit' => '%', 'size' => 0 ],
					'overlay_color_b'        => 'rgba(0,0,0,0)',
					'overlay_color_b_stop'   => [ 'unit' => '%', 'size' => 90 ],
					'overlay_gradient_angle' => [ 'unit' => 'deg', 'size' => 90 ],
					'overlay_opacity'        => [ 'unit' => 'px', 'size' => 1 ],
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 137, 32, 120, 56 ),
					'content_padding_mobile' => $box( 80, 20, 120, 20 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#fbfaf8',
					'_custom_css'            => 'selector { border-radius: 24px; }',
				],
				self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                  => $r[0],
							'preset'                 => 'none',
							'tag'                    => 'p',
							'color'                  => '#fbfaf8',
							'typography_font_family' => 'Instrument Sans',
							'typography_font_weight' => '500',
							'typography_font_size'   => $px( 14 ),
							'typography_line_height' => [ 'size' => 1.15, 'unit' => 'em' ],
							'_custom_css'            => 'selector { margin: 0 0 24px !important; }',
						],
						self::layer( 'fade-up', 0, 900, [ 'distance' => 32, 'easing' => $expo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $r[1],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#fbfaf8',
							'typography_font_family'      => 'Manrope',
							'typography_font_weight'      => '400',
							'typography_font_size'        => $px( 80 ),
							'typography_font_size_tablet' => $px( 64 ),
							'typography_font_size_mobile' => $px( 52 ),
							'typography_line_height'      => [ 'size' => 1.05, 'unit' => 'em' ],
							'typography_letter_spacing'   => [ 'size' => -0.055, 'unit' => 'em' ],
							'_custom_css'                 => 'selector { max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-heading__title { white-space: nowrap; }',
						],
						self::layer( 'line-up', 100, 1100, [ 'split' => 'wordlines', 'stagger' => 160, 'easing' => $expo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => $r[2],
							'size'                   => 'body',
							'color'                  => '#fbfaf8',
							'typography_font_family' => 'Instrument Sans',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => [ 'size' => 1.6, 'unit' => 'em' ],
							'_custom_css'            => 'selector { max-width: 431px !important; margin: 24px 0 0 !important; }',
						],
						self::layer( 'fade-up', 330, 900, [ 'distance' => 32, 'easing' => $expo ] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => $r[3], 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $right, 'icon_after' => 'yes' ] ],
							'typography_font_family' => 'Instrument Sans',
							'typography_font_weight' => '500',
							'typography_font_size'   => $px( 18 ),
							'typography_line_height' => $px( 27 ),
							'padding'                => $box( 16, 24, 16, 24 ),
							'radius'                 => $px( 60 ),
							'border_width'           => $px( 1 ),
							'filled_color'           => '#243e32',
							'filled_bg'              => '#ffffff',
							'filled_color_hover'     => '#ffffff',
							'filled_bg_hover'        => '#243e32',
							'_custom_css'            => 'selector { margin: 23px 0 0 !important; } selector .shelfgrid-ps-btn { gap: 12px; border-color: #fff; } selector .shelfgrid-ps-btn__icon svg { width: 14px; height: 14px; transition: transform .3s; } selector .shelfgrid-ps-btn:hover .shelfgrid-ps-btn__icon svg { transform: translateX(4px); }',
						],
						self::layer( 'fade-up', 460, 900, [ 'distance' => 32, 'easing' => $expo ] )
					)
				)
			);
		}
		$all['formrest'] = [
			'title'       => 'ShelfGrid Slider: Formrest (boxed fade, frosted controls)',
			'description' => 'Rounded boxed fade hero with a left shade: the photo settles from 105.5%, eyebrow and text rise, title lines rise out of their own masks; a frosted pill holds the arrows and 01 / 03 (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 15, 0, 15 ),
					'custom_css'    => 'selector { position: relative; } selector > .shelfgrid-block { width: 100% !important; max-width: 1440px !important; margin-left: auto !important; margin-right: auto !important; }',
				],
				self::block(
					'shelfgrid/container',
					[
						'content_width' => 'full',
						'padding'       => $box( 0, 0, 0, 0 ),
						'custom_css'    => 'selector { position: relative; overflow: hidden; border-radius: 24px; }',
					],
					self::block(
						'shelfgrid/prime-slider',
						[
							'transition'    => 'fade',
							'speed'         => 680,
							'easing'        => 'ease-in-out',
							'rewind'        => 'yes',
							'autoplay'      => '',
							'arrows'        => '',
							'pagination'    => '',
							'progress'      => '',
							'auto_anim'     => '',
							'height'        => $px( 680 ),
							'height_tablet' => $px( 620 ),
							'height_mobile' => $px( 600 ),
						],
						$s
					)
					. self::block(
						'shelfgrid/container',
						[
							'content_width'        => 'full',
							'padding'              => $box( 8, 8, 8, 8 ),
							'flex_direction'       => 'row',
							'flex_wrap'            => 'nowrap',
							'flex_justify_content' => 'center',
							'flex_align_items'     => 'center',
							'custom_css'           => 'selector { position: absolute !important; right: 32px; bottom: 32px; z-index: 5; width: 202px !important; height: 62px; background: rgba(255,255,255,.92); border: 1px solid rgba(255,255,255,.6); border-radius: 60px; -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); } @media (max-width: 767px) { selector { right: 20px; bottom: 20px; } }',
						],
						self::block(
							'shelfgrid/ps-nav-arrows',
							[
								'direction'    => 'spread',
								'shape'        => 'circle',
								'prev_icon'    => $left,
								'next_icon'    => $right,
								'size'         => $px( 44 ),
								'icon_size'    => $px( 16 ),
								'color'        => '#243e32',
								'bg'           => 'rgba(255,255,255,0.86)',
								'border'       => 'rgba(255,255,255,0)',
								'color_hover'  => '#ffffff',
								'bg_hover'     => '#243e32',
								'border_hover' => '#243e32',
								'_position'    => 'absolute',
								'_pos_left'    => $px( 8 ),
								'_pos_right'   => $px( 8 ),
								'_pos_top'     => [ 'size' => 50, 'unit' => '%' ],
								'_pos_center'  => 'y',
								'_custom_css'  => 'selector { margin: 0 !important; }',
							]
						)
						. self::block(
							'shelfgrid/ps-nav-pagination',
							[
								'style'       => 'fraction',
								'pad'         => 'yes',
								'_custom_css' => 'selector { width: auto !important; margin: 0 !important; font-family: "Instrument Sans", sans-serif; font-size: 14px; line-height: 14px; } selector .shelfgrid-ps-nav-pag__fraction { gap: 8px; } selector .shelfgrid-ps-nav-pag__cur, selector .shelfgrid-ps-nav-pag__total { color: #243e32; font-size: 14px; } selector .shelfgrid-ps-nav-pag__sep { color: rgba(36,62,50,.4); font-size: 14px; }',
							]
						)
					)
				)
			),
		];


		/* Palse home testimonials (palse.wpbingosite.com, node b50b705): Swiper cards deck, dark / red cards, outline round arrows */
		$media = get_option( 'shelfgrid_ps_palse_media', [] );
		$pl    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$bi    = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$quote = (string) @file_get_contents( SHELFGRID_PS_PATH . 'assets/shapes/palse-quote.svg' );
		$rows  = [
			[ '“Good selection of bikes and cycling accessorie and great service with professional staff. I always enjoy visiting the store.”', 'tes-1.jpg', 'B. Gordon', '#252525' ],
			[ '“I’ve been a loyal customer for a while now. The staff always goes above and beyond to help me find the right gear. It’s always a pleasure visiting the store.”', 'tes-2.jpg', 'selena gomez', '#ff421d' ],
			[ '“Excellent variety of cycling accessories and top-notch customer service. The team is professional, friendly, and truly passionate about what they do.”', 'tes-3.jpg', 'L. Yamal', '#252525' ],
			[ '“Highly recommend this shop! They have a great stock of high-quality bikes and accessories, backed by professional and welcoming service.”', 'tes-3.jpg', 'j. bieber', '#ff421d' ],
		];
		$s = '';
		foreach ( $rows as $i => $r ) {
			$s .= self::slide(
				ucwords( $r[2] ),
				[
					'bg_background'   => 'classic',
					'bg_color'        => $r[3],
					'content_h'       => 'flex-start',
					'content_v'       => 'flex-start',
					'text_align'      => 'left',
					'content_width'   => [ 'size' => 100, 'unit' => '%' ],
					'content_padding' => $box( 66, 60, 66, 60 ),
					'layer_gap'       => $px( 0 ),
					'text_color'      => '#ffffff',
					'_custom_css'     => 'selector { border-radius: 10px; }',
				],
				self::block(
					'shelfgrid/ps-shape',
					[
						'svg'         => $quote,
						'fit'         => 'inline',
						'intro'       => '',
						'_custom_css' => 'selector { width: 60px !important; max-width: none !important; margin: 0 0 26px !important; } selector svg path { fill: #fff; }',
					]
				)
				. self::block(
					'shelfgrid/ps-text',
					[
						'text'                   => $r[0],
						'size'                   => 'body',
						'color'                  => '#ffffff',
						'typography_font_family' => 'Inter',
						'typography_font_weight' => '600',
						'typography_font_size'   => $px( 16 ),
						'typography_line_height' => $px( 24 ),
						'_custom_css'            => 'selector { max-width: 280px !important; margin: 0 0 20px !important; }',
					]
				)
				. self::block(
					'shelfgrid/container',
					[
						'content_width'    => 'full',
						'padding'          => $box( 0, 0, 0, 0 ),
						'flex_direction'   => 'row',
						'flex_wrap'        => 'nowrap',
						'flex_align_items' => 'center',
						'flex_gap'         => [ 'row' => 10, 'column' => 10, 'unit' => 'px', 'isLinked' => true ],
						'custom_css'       => 'selector { width: auto !important; margin-top: auto !important; }',
					],
					self::block(
						'shelfgrid/ps-image',
						[
							'image'       => $pl( $r[1] ),
							'image_size'  => 'full',
							'alt'         => ucwords( $r[2] ),
							'_custom_css' => 'selector { flex: 0 0 60px; width: 60px !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { width: 60px !important; height: 60px !important; max-width: none !important; object-fit: cover; border-radius: 50%; display: block; }',
						]
					)
					. self::block(
						'shelfgrid/ps-heading',
						[
							'title'                     => $r[2] . '<br><span class="pl-job">CEO Founder, Archin Studio</span>',
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Inter',
							'typography_font_weight'    => '600',
							'typography_font_size'      => $px( 14 ),
							'typography_line_height'    => $px( 21 ),
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => 'selector { margin: 0 !important; } selector .pl-job { font-size: 12px; font-weight: 400; line-height: 18px; text-transform: none; }',
						]
					)
				)
			);
		}
		$all['palse'] = [
			'title'       => 'ShelfGrid Slider: Palse (stacked testimonial cards)',
			'description' => 'Testimonial deck with the new Cards transition (Swiper cards effect): later cards peek out to the right, each turned 2° and set 100px back with a soft shade; next/prev move the front card into the stack; dark and red cards, outline round arrows.',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 60, 15, 60, 15 ),
					'custom_css'    => 'selector > .shelfgrid-block { width: 100% !important; max-width: 646px !important; margin-left: auto !important; margin-right: auto !important; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'         => 'cards',
						'cards_width'        => $px( 400 ),
						'cards_offset'       => 8,
						'cards_rotate'       => 2,
						'cards_depth'        => 100,
						'cards_shadow'       => 0.15,
						'speed'              => 500,
						'easing'             => 'ease',
						'rewind'             => '',
						'autoplay'           => '',
						'drag'               => 'yes',
						'arrows'             => 'yes',
						'arrows_position'    => 'sides',
						'arrow_prev'         => $bi( 'chevron-left', 'M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0' ),
						'arrow_next'         => $bi( 'chevron-right', 'M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708' ),
						'arrow_shape'        => 'circle',
						'arrow_size'         => $px( 50 ),
						'arrow_icon_size'    => $px( 12 ),
						'arrow_offset'       => $px( 3 ),
						'arrow_color'        => '#000000',
						'arrow_bg'           => '#ffffff',
						'arrow_border'       => 'rgba(0,0,0,0.1)',
						'arrow_color_hover'  => '#ffffff',
						'arrow_bg_hover'     => '#ff421d',
						'arrow_border_hover' => '#ff421d',
						'pagination'         => '',
						'progress'           => '',
						'auto_anim'          => '',
						'height'             => $px( 435 ),
						'height_tablet'      => $px( 435 ),
						'height_mobile'      => $px( 435 ),
					],
					$s
				)
			),
		];


		/* Palse home hero (palse.wpbingosite.com, node 1841ab7, Slider Revolution 7): pastel fade, brand word grows in, shoe rises, title slides in, vertical social links, 01/03 counter */
		$media = get_option( 'shelfgrid_ps_palse_hero_media', [] );
		$ph    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$io    = 'cubic-bezier(0.65, 0, 0.35, 1)';
		$rows  = [
			// [ title, subtitle, word png, product png, word right, word width, product right, product bottom, product width ] (source grid × 0.992).
			[ 'Nike air<br>huarache', 'Physical Benefits', 'slider-1-2.png', 'slider-1-1.png', 397, 805, 397, 79, 992 ],
			[ 'Winter<br>freeride', 'Extreme Snow Performance', 'slider-1-4.png', 'slider-1-3.png', 419, 792, 496, 0, 819 ],
			[ 'Court<br>dominance', 'Built for Power &amp; Accuracy', 'slider-1-6.png', 'slider-1-5.png', 361, 844, 342, 0, 853 ],
		];
		$social = function () use ( $px, $io ) {
			$out = '';
			foreach ( [ [ 'Instagram', 253, 1100 ], [ 'Twitter', 396, 1300 ], [ 'Facebook', 512, 1500 ] ] as $sl ) {
				$out .= self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $sl[0],
							'preset'                    => 'none',
							'tag'                       => 'p',
							'link'                      => [ 'url' => '#', 'is_external' => true, 'nofollow' => true ],
							'color'                     => '#8e8e8e',
							'typography_font_family'    => 'Inter',
							'typography_font_weight'    => '600',
							'typography_font_size'      => $px( 16 ),
							'typography_line_height'    => $px( 25 ),
							'typography_text_transform' => 'uppercase',
							'_position'                 => 'absolute',
							'_pos_top'                  => $px( $sl[1] ),
							'_pos_z'                    => 3,
							'_custom_css'               => 'selector { right: max(20px, calc((100% - 1440px) / 2)); width: 25px !important; max-width: none !important; margin: 0 !important; overflow: hidden; } selector .shelfgrid-ps-heading__title { writing-mode: vertical-rl; rotate: 180deg; white-space: nowrap; } selector a { color: inherit; text-decoration: none; transition: color .3s; } selector a:hover { color: #ff421d; } @media (max-width: 1024px) { selector { display: none !important; } }',
						],
						self::layer( 'line-up', $sl[2], 1000, [ 'easing' => $io ] )
					)
				);
			}
			return $out;
		};
		$s = '';
		foreach ( $rows as $i => $r ) {
			$s .= self::slide(
				wp_strip_all_tags( str_replace( '<br>', ' ', $r[0] ) ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#e6eef6',
					'bg_image'               => $ph( 'slider-1.jpg' ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 139, 0, 60, 0 ),
					'content_padding_tablet' => $box( 110, 0, 60, 0 ),
					'content_padding_mobile' => $box( 60, 0, 60, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#000000',
					'_custom_css'            => 'selector { --ph-gx: 20px; padding-left: max(var(--ph-gx), calc((100% - 1440px) / 2)) !important; padding-right: max(var(--ph-gx), calc((100% - 1440px) / 2)) !important; }',
				],
				self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $ph( $r[2] ),
							'image_size'  => 'full',
							'alt'         => '',
							'_position'   => 'absolute',
							'_pos_right'  => $px( $r[4] ),
							'_pos_top'    => $px( 135 ),
							'_pos_z'      => 1,
							'_custom_css' => 'selector { width: ' . $r[5] . 'px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: 100% !important; height: auto !important; max-width: none !important; display: block; } @media (max-width: 1024px) { selector { width: 500px !important; right: 150px !important; } } @media (max-width: 767px) { selector { width: 80% !important; right: 10% !important; top: 125px !important; } }',
						],
						self::layer( 'zoom-in', 880, 1000, [ 'easing' => $io ] )
					)
				)
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $ph( $r[3] ),
							'image_size'  => 'full',
							'alt'         => wp_strip_all_tags( str_replace( '<br>', ' ', $r[0] ) ),
							'_position'   => 'absolute',
							'_pos_right'  => $px( $r[6] ),
							'_pos_bottom' => $px( $r[7] ),
							'_pos_z'      => 2,
							'_custom_css' => 'selector { width: ' . $r[8] . 'px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: 100% !important; height: auto !important; max-width: none !important; display: block; } @media (max-width: 1024px) { selector { width: 600px !important; right: 150px !important; bottom: 75px !important; } } @media (max-width: 767px) { selector { width: 100% !important; right: 0 !important; bottom: 0 !important; } }',
						],
						self::layer( 'fade-up', 750, 1000, [ 'distance' => 100, 'easing' => $io ] )
					)
				)
				. ( 0 === $i ? '' : '' )
				. $social()
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $r[0],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#000000',
							'typography_font_family'      => 'Bebas Neue',
							'typography_font_weight'      => '400',
							'typography_font_size'        => $px( 99 ),
							'typography_font_size_tablet' => $px( 70 ),
							'typography_font_size_mobile' => $px( 52 ),
							'typography_line_height'      => [ 'size' => 1.2, 'unit' => 'em' ],
							'typography_text_transform'   => 'uppercase',
							'_custom_css'                 => 'selector { position: relative; z-index: 3; margin: 0 0 8px !important; }',
						],
						self::layer( 'fade-right', 1000, 1000, [ 'distance' => 50, 'easing' => $io ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $r[1],
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#8e8e8e',
							'typography_font_family'    => 'Inter',
							'typography_font_weight'    => '600',
							'typography_font_size'      => $px( 18 ),
							'typography_line_height'    => $px( 18 ),
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => 'selector { position: relative; z-index: 3; margin: 0 0 0 3px !important; }',
						],
						self::layer( 'fade-right', 1250, 1000, [ 'distance' => 50, 'easing' => $io ] )
					)
				)
			);
		}
		$all['palse-hero'] = [
			'title'       => 'ShelfGrid Slider: Palse hero (brand word + product)',
			'description' => 'Pastel fade hero (Slider Revolution rebuild): a big brand word grows in behind the product, the product rises, a Bebas title and subtitle slide in from the left, vertical social links rise out of masks; 01/03 counter at the bottom right (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 0, 0, 0 ),
					'custom_css'    => 'selector { position: relative; overflow: hidden; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'speed'         => 1000,
						'easing'        => 'cubic-bezier(0.45, 0, 0.55, 1)',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 9000,
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 853 ),
						'height_tablet' => $px( 600 ),
						'height_mobile' => $px( 550 ),
					],
					$s
				)
				. self::block(
					'shelfgrid/ps-nav-pagination',
					[
						'style'       => 'fraction',
						'pad'         => 'yes',
						'_position'   => 'absolute',
						'_pos_bottom' => $px( 59 ),
						'_pos_z'      => 5,
						'_custom_css' => 'selector { right: max(20px, calc((100% - 1440px) / 2 + 6px)); width: auto !important; margin: 0 !important; font-family: Inter, sans-serif; font-weight: 600; color: #000; } selector .shelfgrid-ps-nav-pag__fraction { align-items: baseline; gap: 0; } selector .shelfgrid-ps-nav-pag__cur { font-size: 30px; line-height: 16px; color: #000; margin-right: 4px; } selector .shelfgrid-ps-nav-pag__sep, selector .shelfgrid-ps-nav-pag__total { font-size: 16px; line-height: 16px; color: #000; }',
					]
				)
			),
		];


		/* Printop home-02 testimonials (printopwp.wowtheme7.com/home-02, node 821829f): Swiper creative fan, 9 cards in an arc from 6 slides, active card turns green, line pagination */
		$media = get_option( 'shelfgrid_ps_printop_media', [] );
		$pt    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$say   = 'Highly recommend this copywriting team. Their quality of writing has greatly enhanced our brands message.';
		$rows  = [
			[ 'Shophia Smith', 'Managing Director', 'testimonials-img1.png' ],
			[ 'Michael Miller', 'Product Manager', 'testimonials-img3.png' ],
			[ 'Olivia Braun', 'Managing Director', 'testimonials-img4.png' ],
			[ 'Allex Smith', 'CEO of Printop', 'testimonials-img2.png' ],
			[ 'John Allen', 'Managing Director', 'testimonials-img5.png' ],
			[ 'Allex Smith', 'CEO of Printop', 'testimonials-img2.png' ],
		];
		$s = '';
		foreach ( $rows as $r ) {
			$s .= self::slide(
				$r[0],
				[
					'bg_background'   => 'classic',
					'bg_color'        => '#ffffff',
					'content_h'       => 'flex-start',
					'content_v'       => 'flex-start',
					'text_align'      => 'left',
					'content_width'   => [ 'size' => 100, 'unit' => '%' ],
					'content_padding' => $box( 36, 24, 60, 24 ),
					'layer_gap'       => $px( 0 ),
					'text_color'      => '#212121',
					'_custom_css'     => 'selector { border-radius: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.075); }',
				],
				self::block(
					'shelfgrid/ps-image',
					[
						'image'       => $pt( $r[2] ),
						'image_size'  => 'full',
						'alt'         => $r[0],
						'_custom_css' => 'selector { width: 49px !important; max-width: none !important; margin: 0 0 16px !important; } selector .shelfgrid-ps-image__img { width: 49px !important; height: 49px !important; max-width: none !important; object-fit: cover; border-radius: 50%; display: block; }',
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                  => $r[0] . '<br><span class="pt-role">' . $r[1] . '</span>',
						'preset'                 => 'none',
						'tag'                    => 'p',
						'color'                  => '#212121',
						'typography_font_family' => 'Gabarito',
						'typography_font_weight' => '600',
						'typography_font_size'   => $px( 16 ),
						'typography_line_height' => $px( 23 ),
						'_custom_css'            => 'selector { margin: 0 0 21px !important; } selector .pt-role { font-weight: 500; }',
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                  => '★★★★★',
						'preset'                 => 'none',
						'tag'                    => 'p',
						'color'                  => '#2ebd78',
						'typography_font_size'   => $px( 18 ),
						'typography_line_height' => $px( 18 ),
						'_custom_css'            => 'selector { margin: 0 0 20px !important; letter-spacing: 2px; }',
					]
				)
				. self::block(
					'shelfgrid/ps-text',
					[
						'text'                   => $say,
						'size'                   => 'body',
						'color'                  => '#4d4d4d',
						'typography_font_family' => 'Gabarito',
						'typography_font_weight' => '500',
						'typography_font_size'   => $px( 18 ),
						'typography_line_height' => [ 'size' => 1.7, 'unit' => 'em' ],
						'_custom_css'            => 'selector { margin: 0 !important; }',
					]
				)
			);
		}
		$all['printop'] = [
			'title'       => 'ShelfGrid Slider: Printop (testimonial fan)',
			'description' => 'Looping testimonial fan (Swiper creative effect): cards spread 90% apart, drop 5%, tilt and turn 10° each from their bottom centre, nine cards show from six slides; the front card turns green; click a side card to bring it forward; line pagination (demo avatars imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 0, 100, 0 ),
					'custom_css'    => 'selector { position: relative; overflow: hidden; } selector > .shelfgrid-block { width: 100% !important; max-width: 1620px !important; margin-left: auto !important; margin-right: auto !important; } selector .shelfgrid-ps-splide { perspective: 1200px; perspective-origin: 50% 249.5px; } selector .shelfgrid-prime-slide .shelfgrid-ps-bg { transition: background-color .5s; } selector .splide__slide.is-active > .shelfgrid-prime-slide .shelfgrid-ps-bg { background-color: #2ebd78 !important; } selector .splide__slide.is-active .shelfgrid-ps-heading__title { transition: color .5s; } selector .splide__slide.is-active .shelfgrid-ps-heading__title, selector .splide__slide.is-active .shelfgrid-ps-text, selector .splide__slide.is-active .shelfgrid-ps-text * { color: #fff !important; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'cards',
						'cards_style'   => 'fan',
						'cards_width'   => $px( 324 ),
						'cards_depth'   => 50,
						'fan_spread'    => 90,
						'fan_lift'      => 5,
						'fan_tilt'      => 2,
						'fan_turn'      => 10,
						'fan_visible'   => 4,
						'speed'         => 1000,
						'easing'        => 'ease',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 3000,
						'drag'          => 'yes',
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 399 ),
						'height_tablet' => $px( 399 ),
						'height_mobile' => $px( 399 ),
					],
					$s
				)
				. self::block(
					'shelfgrid/ps-nav-pagination',
					[
						'style'       => 'lines',
						'color'       => '#d9d9d9',
						'active'      => '#2ebd78',
						'_position'   => 'absolute',
						'_pos_bottom' => $px( 4 ),
						'_pos_left'   => [ 'size' => 50, 'unit' => '%' ],
						'_pos_center' => 'x',
						'_pos_z'      => 5,
						'_custom_css' => 'selector { width: auto !important; margin: 0 !important; --shelfgrid-ps-np-gap: 12px; } selector .shelfgrid-ps-nav-pag__list { gap: 12px !important; } selector .shelfgrid-ps-nav-pag__item { width: 50px !important; height: 6px !important; margin: 0 !important; border-radius: 800px !important; opacity: 1 !important; background: #d9d9d9 !important; transition: width .3s, background-color .3s; } selector .shelfgrid-ps-nav-pag__item.is-active { width: 80px !important; background: #2ebd78 !important; }',
					]
				)
			),
		];


		/* Mateshoes 03 hero (mateshoes.risingbamboo.com/mateshoes-03, Slick fade, widget f7686ca): blue wave background, animate.css entrances (fade / slide / bounce sets per slide), shoe bounces in from the right and drifts against the pointer */
		$media = get_option( 'shelfgrid_ps_mateshoes_media', [] );
		$ms    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$play  = [ 'library' => 'bootstrap', 'value' => 'play-fill', 'svg' => '<path d="m11.596 8.697-6.363 3.692c-.54.313-1.233-.066-1.233-.697V4.308c0-.63.692-1.01 1.233-.696l6.363 3.692a.802.802 0 0 1 0 1.393"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$desc  = 'This Mate Shoes remakes a classic with new colours and textures, giving you a fresh look with a familiar feel. Premium materials and accents give modern expression to an all-time favourite.';
		// [ sub, title, image, width, bottom, [ sub anim, title anim, desc anim, buttons anim ] as [ name, distance ] ]
		$rows  = [
			[ 'New arrivals', 'Mate shoes', 's-img-1.png', 774, 220, [ [ 'fade-left', 20 ], [ 'fade-right', 20 ], [ 'fade-down', 20 ], [ 'fade-up', 20 ] ] ],
			[ 'Running shoes', 'Hyperflex', 's-img-2.png', 705, 39, [ [ 'fade-left', 2000 ], [ 'fade-right', 2000 ], [ 'fade-down', 2000 ], [ 'bounce-in-up', 2000 ] ] ],
			[ 'New arrivals', 'Mate shoes', 's-img-3.png', 820, 218, [ [ 'bounce-in-right', 2000 ], [ 'bounce-in-left', 2000 ], [ 'bounce-in-down', 2000 ], [ 'bounce-in-up', 2000 ] ] ],
		];
		$an    = function ( $a ) {
			return self::layer( $a[0], 0, 1250, [ 'distance' => $a[1], 'easing' => 'ease' ] );
		};
		$s = '';
		foreach ( $rows as $i => $r ) {
			$s .= self::slide(
				$r[1],
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#0a1f8f',
					'bg_image'               => $ms( 's-1.jpg' ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'content_h'              => 'flex-start',
					'content_v'              => 'center',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 0, 0, 0, 0 ),
					'content_padding_mobile' => $box( 60, 0, 0, 0 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => 'selector { padding-left: max(35px, calc((100% - 1320px) / 2 + 15px)) !important; padding-right: max(20px, calc((100% - 1320px) / 2)) !important; } @media (max-width: 767px) { selector { padding-left: 20px !important; padding-right: 20px !important; justify-content: flex-start !important; } }',
				],
				self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $ms( $r[2] ),
							'image_size'  => 'full',
							'alt'         => ucwords( $r[1] ),
							'_position'   => 'absolute',
							'_pos_bottom' => $px( $r[4] ),
							'_pos_z'      => 1,
							'_ps_magnet'  => -26,
							'_custom_css' => 'selector { right: max(20px, calc((100% - 1320px) / 2)); width: ' . $r[3] . 'px !important; max-width: 62% !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: 100% !important; height: auto !important; max-width: none !important; display: block; } @media (max-width: 767px) { selector { max-width: 90% !important; bottom: 40px !important; } }',
						],
						self::layer( 'bounce-in-right', 0, 1250, [ 'distance' => 2000, 'easing' => 'ease' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $r[0],
							'preset'                      => 'none',
							'tag'                         => 'h3',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Oswald',
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 24 ),
							'typography_font_size_mobile' => $px( 18 ),
							'typography_line_height'      => [ 'size' => 1.333, 'unit' => 'em' ],
							'typography_text_transform'   => 'uppercase',
							'_custom_css'                 => 'selector { position: relative; z-index: 2; width: 660px !important; max-width: 100% !important; margin: 0 !important; }',
						],
						$an( $r[5][0] )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $r[1],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Oswald',
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 72 ),
							'typography_font_size_tablet' => $px( 48 ),
							'typography_font_size_mobile' => $px( 30 ),
							'typography_line_height'      => [ 'size' => 1.5, 'unit' => 'em' ],
							'typography_text_transform'   => 'uppercase',
							'_custom_css'                 => 'selector { position: relative; z-index: 2; width: 660px !important; max-width: 100% !important; margin: 0 0 8px !important; }',
						],
						$an( $r[5][1] )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => $desc,
							'size'                   => 'body',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Jost',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 16 ),
							'typography_line_height' => $px( 24 ),
							'_custom_css'            => 'selector { position: relative; z-index: 2; max-width: 490px !important; margin: 0 0 40px !important; } @media (max-width: 767px) { selector { max-width: 280px !important; } }',
						],
						$an( $r[5][2] )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                   => [
								[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Buy now', 'link' => [ 'url' => '#' ], 'variant' => 'filled' ],
								[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Watch Video', 'link' => [ 'url' => '#' ], 'variant' => 'text', 'icon' => $play, 'icon_after' => '' ],
							],
							'gap'                       => $px( 32 ),
							'typography_font_family'    => 'Oswald',
							'typography_font_weight'    => '700',
							'typography_font_size'      => $px( 14 ),
							'typography_line_height'    => $px( 14 ),
							'typography_text_transform' => 'uppercase',
							'padding'                   => $box( 21, 50, 21, 50 ),
							'radius'                    => $px( 100 ),
							'border_width'              => $px( 0 ),
							'filled_color'              => '#000000',
							'filled_bg'                 => '#60ff00',
							'filled_color_hover'        => '#ffffff',
							'filled_bg_hover'           => '#000000',
							'_custom_css'               => 'selector { position: relative; z-index: 2; margin: 0 !important; } selector .shelfgrid-ps-buttons__list { align-items: center; } selector .shelfgrid-ps-btn { transition: background-color .3s, color .3s; } selector .shelfgrid-ps-btn--text { padding: 0 !important; gap: 12px; color: #fff !important; background: none !important; box-shadow: none !important; text-decoration: none; } selector .shelfgrid-ps-btn--text .shelfgrid-ps-btn__icon { position: relative; flex: 0 0 56px; width: 56px; height: 56px; box-sizing: border-box; border: 8px solid transparent; border-radius: 50%; background: #fff padding-box; color: #000; transform: rotate(-45deg); display: inline-flex; align-items: center; justify-content: center; } selector .shelfgrid-ps-btn--text .shelfgrid-ps-btn__icon::after { content: ""; position: absolute; inset: -8px; border: 8px solid transparent; border-top-color: #60ff00; border-left-color: #60ff00; border-radius: 100%; transition: transform 1s; } selector .shelfgrid-ps-btn--text .shelfgrid-ps-btn__icon:hover::after { transform: rotate(1turn); } selector .shelfgrid-ps-btn--text .shelfgrid-ps-btn__icon svg { width: 18px; height: 18px; fill: currentColor; transform: rotate(45deg); }',
						],
						$an( $r[5][3] )
					)
				)
			);
		}
		$all['mateshoes'] = [
			'title'       => 'ShelfGrid Slider: Mateshoes (animate.css hero)',
			'description' => 'Shoe-store fade hero on a blue wave: each slide uses its own animate.css set (fade in 20px, slide in 2000px, bounce in 2000px with a 30px overshoot), the shoe bounces in from the right and drifts against the pointer; green Buy Now pill and a Watch Video play button with a spinning half ring (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 0, 0, 0 ),
					'custom_css'    => 'selector { position: relative; overflow: hidden; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'speed'         => 500,
						'easing'        => 'ease',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 8000,
						'pause_hover'   => 'yes',
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 1100 ),
						'height_tablet' => $px( 800 ),
						'height_mobile' => $px( 700 ),
					],
					$s
				)
			),
		];


		/* Nurfia home-2 (klbtheme.com/nurfia/home-2, node ccdd00c, Swiper slide + parallax 50%): fashion photo slides with the photo lagging half the travel, Cormorant title, frosted product card, arrows slide in on hover, small dots */
		$media = get_option( 'shelfgrid_ps_nurfia_media', [] );
		$nf    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$bi    = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$gut   = 'max(20px, calc((100% - 1600px) / 2))';
		$rows  = [
			[ 'New Trends Collections', 'Choose your summer style', 'slider-02.webp', '01-2-200x300.webp', 'Asymmetric tulle midi dress', '$59.99' ],
			[ 'New Season Edit', 'Define your summer look', 'slider-03.webp', '01-200x300.jpg', 'Bermuda jogging shorts', '$12.66 – $24.40' ],
		];
		$s = '';
		foreach ( $rows as $i => $r ) {
			$s .= self::slide(
				$r[1],
				array_merge(
					[
						'bg_background'          => 'classic',
						'bg_color'               => '#b9ab9f',
						'bg_image'               => $nf( $r[2] ),
						'bg_size'                => 'cover',
						'bg_position'            => 'center center',
						'content_h'              => 'flex-start',
						'content_v'              => 'flex-end',
						'text_align'             => 'left',
						'content_width'          => [ 'size' => 100, 'unit' => '%' ],
						'content_padding'        => $box( 0, 0, 156, 0 ),
						'content_padding_tablet' => $box( 0, 0, 200, 0 ),
						'content_padding_mobile' => $box( 0, 0, 170, 0 ),
						'layer_gap'              => $px( 0 ),
						'text_color'             => '#ffffff',
						'_custom_css'            => 'selector { padding-left: ' . $gut . ' !important; padding-right: ' . $gut . ' !important; }',
					],
					self::shade( 0.1 )
				),
				self::block(
					'shelfgrid/ps-heading',
					[
						'title'                     => $r[0],
						'preset'                    => 'none',
						'tag'                       => 'h4',
						'color'                     => '#ffffff',
						'typography_font_family'    => 'Instrument Sans',
						'typography_font_weight'    => '600',
						'typography_font_size'      => $px( 12 ),
						'typography_line_height'    => $px( 18 ),
						'typography_letter_spacing' => [ 'size' => 0.6, 'unit' => 'px' ],
						'typography_text_transform' => 'uppercase',
						'_custom_css'               => 'selector { margin: 0 0 18px !important; }',
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                       => $r[1],
						'preset'                      => 'none',
						'tag'                         => 0 === $i ? 'h1' : 'h2',
						'color'                       => '#ffffff',
						'typography_font_family'      => 'Cormorant',
						'typography_font_weight'      => '500',
						'typography_font_size'        => $px( 126 ),
						'typography_font_size_tablet' => $px( 84 ),
						'typography_font_size_mobile' => $px( 54 ),
						'typography_line_height'      => [ 'size' => 1.1, 'unit' => 'em' ],
						'typography_letter_spacing'   => [ 'size' => -0.025, 'unit' => 'em' ],
						'typography_text_transform'   => 'uppercase',
						'_custom_css'                 => 'selector { max-width: 960px !important; margin: 0 0 8px !important; }',
					]
				)
				. self::block(
					'shelfgrid/ps-text',
					[
						'text'                        => 'Effortless silhouettes designed for warm days. Light textures, modern cuts, and a refined summer attitude.',
						'size'                        => 'body',
						'color'                       => '#ffffff',
						'typography_font_family'      => 'Instrument Sans',
						'typography_font_weight'      => '400',
						'typography_font_size'        => $px( 20 ),
						'typography_font_size_mobile' => $px( 16 ),
						'typography_line_height'      => [ 'size' => 1.6, 'unit' => 'em' ],
						'typography_letter_spacing'   => [ 'size' => -0.16, 'unit' => 'px' ],
						'_custom_css'                 => 'selector { max-width: 768px !important; margin: 0 !important; }',
					]
				)
				. self::block(
					'shelfgrid/container',
					[
						'html_tag'         => 'a',
						'link'             => [ 'url' => '#' ],
						'content_width'    => 'full',
						'padding'          => $box( 20, 20, 20, 20 ),
						'flex_direction'   => 'row',
						'flex_wrap'        => 'nowrap',
						'flex_align_items' => 'center',
						'flex_gap'         => [ 'row' => 20, 'column' => 20, 'unit' => 'px', 'isLinked' => true ],
						'custom_css'       => 'selector { position: absolute !important; right: ' . $gut . '; bottom: 140px; z-index: 3; width: 290px !important; box-sizing: border-box; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2); -webkit-backdrop-filter: blur(20px); backdrop-filter: blur(20px); color: #fff; text-decoration: none; } selector .nf-name { text-decoration: underline; text-decoration-color: transparent; text-underline-offset: 3px; transition: text-decoration-color .3s; } selector:hover .nf-name { text-decoration-color: currentColor; } @media (max-width: 767px) { selector { right: 20px; bottom: 40px; width: 260px !important; } }',
					],
					self::block(
						'shelfgrid/ps-image',
						[
							'image'       => $nf( $r[3] ),
							'image_size'  => 'full',
							'alt'         => $r[4],
							'_custom_css' => 'selector { flex: 0 0 56px; width: 56px !important; max-width: none !important; margin: 0 !important; } selector .shelfgrid-ps-image__img { width: 56px !important; height: 84px !important; max-width: none !important; object-fit: cover; display: block; }',
						]
					)
					. self::block(
						'shelfgrid/ps-heading',
						[
							'title'                     => '<span class="nf-name">' . $r[4] . '</span><br><span class="nf-price">' . $r[5] . '</span>',
							'preset'                    => 'none',
							'tag'                       => 'h4',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Instrument Sans',
							'typography_font_weight'    => '500',
							'typography_font_size'      => $px( 14 ),
							'typography_line_height'    => [ 'size' => 1.55, 'unit' => 'em' ],
							'typography_letter_spacing' => [ 'size' => -0.28, 'unit' => 'px' ],
							'_custom_css'               => 'selector { flex: 1 1 auto; min-width: 0; margin: 0 !important; } selector .nf-price { display: inline-block; margin-top: 3px; font-weight: 600; }',
						]
					)
				)
			);
		}
		$all['nurfia'] = [
			'title'       => 'ShelfGrid Slider: Nurfia (fashion parallax + product card)',
			'description' => 'Full-width fashion slider: slides travel 1.2s while each photo lags at half speed (inner parallax 50%), a Cormorant two-line title, a frosted product card at the bottom right, thin chevrons that slide in on hover and small dots (demo images imported).',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'                => 'full',
					'transition'           => 'loop',
					'speed'                => 1200,
					'easing'               => 'ease',
					'autoplay'             => '',
					'bg_parallax'          => 'yes',
					'bg_parallax_mode'     => 'inner',
					'bg_parallax_strength' => 50,
					'arrows'               => 'yes',
					'arrows_position'      => 'sides',
					'arrows_reveal'        => 'yes',
					'arrow_prev'           => $bi( 'chevron-left', 'M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0' ),
					'arrow_next'           => $bi( 'chevron-right', 'M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708' ),
					'arrow_shape'          => 'plain',
					'arrow_size'           => $px( 32 ),
					'arrow_icon_size'      => $px( 28 ),
					'arrow_offset'         => $px( 16 ),
					'arrow_color'          => '#ffffff',
					'arrow_bg'             => 'rgba(0,0,0,0)',
					'arrow_border'         => 'rgba(0,0,0,0)',
					'arrow_color_hover'    => '#ffffff',
					'arrow_bg_hover'       => 'rgba(0,0,0,0)',
					'arrow_border_hover'   => 'rgba(0,0,0,0)',
					'pagination'           => 'dots',
					'dot_size'             => $px( 6 ),
					'dot_gap'              => $px( 4 ),
					'dot_color'            => 'rgba(255,255,255,0.3)',
					'dot_active'           => '#ffffff',
					'pag_offset'           => $px( 16 ),
					'progress'             => '',
					'auto_anim'            => '',
					'height'               => $px( 1024 ),
					'height_tablet'        => $px( 800 ),
					'height_mobile'        => $px( 700 ),
					'_custom_css'          => 'selector .shelfgrid-ps-arrows .splide__arrow--prev { translate: 10px 0; } selector .shelfgrid-ps-arrows .splide__arrow--next { translate: -10px 0; } selector .shelfgrid-ps-arrows .splide__arrow { transition: opacity .3s cubic-bezier(.4,0,.2,1), translate .3s cubic-bezier(.4,0,.2,1) !important; } selector:hover .shelfgrid-ps-arrows .splide__arrow { translate: 0 0; } selector .splide__pagination__page, selector .splide__pagination__page.is-active { transform: none !important; }',
				],
				$s
			),
		];


		/* Floomi home (floomi.wpbingosite.com, node 22b154f, Slider Revolution 6): 1920×880 grid that scales with the width (four RS levels via container queries), random 5×5 boxes fade, oval bouquet + spray float, vertical outline-ish words */
		$media = get_option( 'shelfgrid_ps_floomi_media', [] );
		$fl    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$quart = 'cubic-bezier(0.77, 0, 0.175, 1)';
		$cubic = 'cubic-bezier(0.645, 0.045, 0.355, 1)';
		$arrow = [ 'library' => 'bootstrap', 'value' => 'arrow-right', 'svg' => '<path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		// Every layer reads its place from variables the container sets per RS level; u = one grid pixel.
		$abs   = function ( $css ) {
			return 'selector { position: absolute !important; margin: 0 !important; max-width: none !important; text-align: left; ' . $css . ' } selector .shelfgrid-ps-heading__title { text-align: left !important; font-size: inherit !important; line-height: inherit !important; letter-spacing: inherit !important; margin: 0 !important; }';
		};
		$rows  = [
			[ 'Romance Blossoms with Fresh Blooms', 'The Art of Fresh<br>Blooms', 'I’m very happy with my purchase and will<br>definitely return for future occasions.” I’m<br>very happy with my purchase and will definitely<br>return for future occasions.”', 'slider-1-1.jpg', 'slider-1-1-1.png' ],
			[ 'Fresh Flowers, Eternal Feelings', 'Happiness in Every<br>Bouquet', 'Florists typically sell cut flowers, bouquets,<br>vase arrangements, and sometimes even<br>small plants. In addition to flowers, they<br>often include accessories...', 'slider-1-2.jpg', 'slider-1-2-1.png' ],
			[ 'Sophistication in Every Petal', 'Pure Freshness in<br>Every Petal', 'It is necessary to have a reliable source of<br>fresh flowers: from wholesale flower<br>markets, from local farms, or import if the<br>flowers are special....', 'slider-1-3.jpg', 'slider-1-3-1.png' ],
		];
		$s = '';
		foreach ( $rows as $i => $r ) {
			$s .= self::slide(
				wp_strip_all_tags( str_replace( '<br>', ' ', $r[1] ) ),
				[
					'bg_background'   => 'classic',
					'bg_color'        => '#3d4224',
					'bg_image'        => $fl( $r[3] ),
					'bg_size'         => 'cover',
					'bg_position'     => 'center center',
					'content_padding' => $box( 0, 0, 0, 0 ),
					'layer_gap'       => $px( 0 ),
					'text_color'      => '#ffffff',
				],
				// small vertical line
				self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $r[0],
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'DM Sans',
							'typography_font_weight'    => '500',
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => $abs( 'right: calc(var(--fl-g) + var(--fl-l0x) * var(--u)); top: calc(50% + var(--fl-l0y) * var(--u)); translate: 0 -50%; rotate: 90deg; width: max-content !important; white-space: nowrap; font-size: calc(14 * var(--u)) !important; line-height: calc(14 * var(--u)) !important; letter-spacing: calc(var(--fl-l0ls) * var(--u)); z-index: 2; display: var(--fl-l0d, block) !important;' ),
						],
						self::layer( 'line-down', 1000, 1200, [ 'easing' => $quart ] )
					)
				)
				// spray of flowers (top right of the oval)
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $fl( 'slider-1-1-2.png' ),
							'image_size'  => 'full',
							'alt'         => '',
							'_custom_css' => $abs( 'right: calc(var(--fl-g) + var(--fl-l1x) * var(--u)); top: calc(var(--fl-l1y) * var(--u)); width: calc(var(--fl-l1w) * var(--u)) !important; z-index: 3; pointer-events: none;' ) . ' selector .shelfgrid-ps-image__img { width: 100% !important; height: auto !important; max-width: none !important; display: block; animation: shelfgrid-fl-bob 6s cubic-bezier(0.37, 0, 0.63, 1) infinite alternate; }',
						],
						self::layer( 'grow-in', 630, 1000, [ 'easing' => $cubic ] )
					)
				)
				// big vertical "Fresh Flowers"
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => 'Fresh Flowers',
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => 'rgba(255,255,255,0.06)',
							'typography_font_family'    => 'Cormorant',
							'typography_font_weight'    => '500',
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => $abs( 'right: calc(var(--fl-g) + var(--fl-l3x) * var(--u)); top: 50%; translate: 0 -50%; rotate: 90deg; width: max-content !important; white-space: nowrap; font-size: calc(var(--fl-l3s) * var(--u)) !important; line-height: calc(var(--fl-l3s) * var(--u)) !important; z-index: 1; display: var(--fl-l3d, block) !important;' ),
						],
						self::layer( 'line-up-half', 1000, 1200, [ 'easing' => $quart ] )
					)
				)
				// oval bouquet photo
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $fl( $r[4] ),
							'image_size'  => 'full',
							'alt'         => wp_strip_all_tags( str_replace( '<br>', ' ', $r[1] ) ),
							'_custom_css' => $abs( 'left: var(--fl-l7l); right: var(--fl-l7r, auto); top: 50%; translate: var(--fl-l7tx, -50%) -50%; width: calc(var(--fl-l7w) * var(--u)) !important; z-index: 2; pointer-events: none;' ) . ' selector .shelfgrid-ps-image__img { width: 100% !important; height: auto !important; max-width: none !important; display: block; animation: shelfgrid-fl-bob 6s cubic-bezier(0.37, 0, 0.63, 1) infinite alternate; }',
						],
						self::layer( 'grow-in', 630, 1000, [ 'easing' => $cubic ] )
					)
				)
				// quote / text
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $r[2],
							'preset'                    => 'none',
							'tag'                       => 'p',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'DM Sans',
							'typography_font_weight'    => '400',
							'typography_text_transform' => 'capitalize',
							'_custom_css'               => $abs( 'left: calc(var(--fl-g) + var(--fl-l5x) * var(--u)); top: calc(var(--fl-l5y) * var(--u)); width: max-content !important; white-space: nowrap; font-size: calc(var(--fl-l5s) * var(--u)) !important; line-height: calc(var(--fl-l5h) * var(--u)) !important; z-index: 4; display: var(--fl-l5d, block) !important;' ),
						],
						self::layer( 'fade-right', 0, 1500, [ 'distance' => 100, 'easing' => $quart ] )
					)
				)
				// title
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => $r[1],
							'preset'                    => 'none',
							'tag'                       => 0 === $i ? 'h1' : 'h2',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Cormorant',
							'typography_font_weight'    => '500',
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => $abs( 'left: calc(var(--fl-g) + var(--fl-l4x) * var(--u)); top: calc(var(--fl-l4y) * var(--u)); width: max-content !important; white-space: nowrap; font-size: calc(var(--fl-l4s) * var(--u)) !important; line-height: calc(var(--fl-l4h) * var(--u)) !important; z-index: 4;' ),
						],
						self::layer( 'fade-right', 630, 1000, [ 'distance' => 50, 'easing' => $quart ] )
					)
				)
				// Shop Now pill with a gold arrow circle
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                => [ [ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Shop Now', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $arrow, 'icon_after' => 'yes' ] ],
							'typography_font_family' => 'DM Sans',
							'typography_font_weight' => '500',
							'padding'                => $box( 0, 0, 0, 0 ),
							'radius'                 => $px( 100 ),
							'border_width'           => $px( 0 ),
							'filled_color'           => '#000000',
							'filled_bg'              => '#ffffff',
							'filled_color_hover'     => '#000000',
							'filled_bg_hover'        => '#ffffff',
							'_custom_css'            => $abs( 'left: calc(var(--fl-g) + var(--fl-l6x) * var(--u)); top: calc(var(--fl-l6y) * var(--u)); width: max-content !important; z-index: 4;' ) . ' selector .shelfgrid-ps-buttons__list { justify-content: flex-start !important; } selector .shelfgrid-ps-btn { width: calc(var(--fl-l6w) * var(--u)); height: calc(42px + 11 * var(--u)); box-sizing: border-box; padding: 0 calc(5.5 * var(--u)) 0 0 !important; justify-content: flex-end; gap: 5px; font-size: calc(var(--fl-l6s) * var(--u)) !important; line-height: 1 !important; text-transform: capitalize; } selector .shelfgrid-ps-btn__icon { flex: 0 0 42px; width: 42px; height: 42px; border-radius: 50%; background: #b89e2e; color: #fff; display: inline-flex; align-items: center; justify-content: center; transform: rotate(-45deg); transition: .3s; } selector .shelfgrid-ps-btn__icon svg { width: 12px; height: 12px; } selector .shelfgrid-ps-btn:hover .shelfgrid-ps-btn__icon { background: #000; transform: rotate(0deg); color: #b89e2e; }',
						],
						self::layer( 'fade-right', 1200, 1000, [ 'distance' => 50, 'easing' => $quart ] )
					)
				)
			);
		}
		// RS levels: window ≥1240 → 1920×880, ≥778 → 1024×600, ≥480 → 778×550, else 480×550.
		$lv = function ( $gw, $gh, $v ) {
			$o = '--u: min(1px, 100cqw / ' . $gw . '); --fl-g: calc((100cqw - ' . $gw . ' * var(--u)) / 2); --fl-h: calc(' . $gh . ' * var(--u));';
			foreach ( $v as $k => $val ) {
				$o .= ' --fl-' . $k . ': ' . $val . ';';
			}
			return $o;
		};
		$l1 = $lv( 1920, 880, [ 'l0x' => 388, 'l0y' => 0, 'l0ls' => 2.5, 'l1x' => 650, 'l1y' => 42, 'l1w' => 295, 'l3x' => 126, 'l3s' => 116, 'l4x' => 330, 'l4y' => 470, 'l4s' => 70, 'l4h' => 70, 'l5x' => 333, 'l5y' => 337, 'l5s' => 16, 'l5h' => 26, 'l6x' => 333, 'l6y' => 657, 'l6w' => 174, 'l6s' => 16, 'l7w' => 510, 'l7l' => 'calc(50% - 15 * var(--u))' ] );
		$l2 = $lv( 1024, 600, [ 'l0x' => 30, 'l0ls' => 2.5, 'l1x' => 316, 'l1y' => 0, 'l1w' => 200, 'l3x' => -93, 'l3s' => 80, 'l4x' => 30, 'l4y' => 335, 'l4s' => 50, 'l4h' => 50, 'l5x' => 30, 'l5y' => 225, 'l5s' => 14, 'l5h' => 24, 'l6x' => 30, 'l6y' => 460, 'l6w' => 170, 'l6s' => 15, 'l7w' => 360 ] );
		$l3 = $lv( 778, 550, [ 'l0x' => -60, 'l0ls' => 1, 'l1x' => 139, 'l1w' => 180, 'l3x' => -160, 'l3s' => 70, 'l4x' => 30, 'l4y' => 270, 'l4s' => 45, 'l4h' => 45, 'l5d' => 'none', 'l6x' => 30, 'l6y' => 390, 'l7w' => 330, 'l7l' => 'calc(50% + 60 * var(--u))' ] );
		$l4 = $lv( 480, 550, [ 'l0d' => 'none', 'l3d' => 'none', 'l1x' => -15, 'l1y' => 25, 'l4x' => 15, 'l4y' => 230, 'l4s' => 40, 'l4h' => 45, 'l6x' => 15, 'l6y' => 350, 'l7w' => 280, 'l7l' => 'auto', 'l7r' => 'calc(var(--fl-g) + 15 * var(--u))', 'l7tx' => '0' ] );
		$all['floomi'] = [
			'title'       => 'ShelfGrid Slider: Floomi (Slider Revolution flower hero)',
			'description' => 'Slider Revolution 6 rebuild on a 1920×880 grid that scales with the width (four responsive levels): new backgrounds fade in as 5×5 random boxes, an oval bouquet and a flower spray grow in and float, vertical words drop out of their masks, title and text slide in; Shop Now pill with a gold arrow circle (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 0, 0, 0 ),
					'custom_css'    => 'selector { container: shelfgridfl / inline-size; position: relative; overflow: hidden; } selector .shelfgrid-prime-slider { ' . $l1 . ' } selector .shelfgrid-prime-slide { min-height: var(--fl-h) !important; height: var(--fl-h); } @container shelfgridfl (max-width: 1239px) { selector .shelfgrid-prime-slider { ' . $l2 . ' } } @container shelfgridfl (max-width: 777px) { selector .shelfgrid-prime-slider { ' . $l3 . ' } } @container shelfgridfl (max-width: 479px) { selector .shelfgrid-prime-slider { ' . $l4 . ' } } @keyframes shelfgrid-fl-bob { from { translate: 0 calc(-10 * var(--u)); } to { translate: 0 calc(10 * var(--u)); } }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'fade_boxes'    => 'yes',
						'boxes_rows'    => 5,
						'boxes_cols'    => 5,
						'boxes_scale'   => 1.1,
						'boxes_time'    => 600,
						'speed'         => 1000,
						'easing'        => 'ease-in-out',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 8000,
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 600 ),
						'height_tablet' => $px( 600 ),
						'height_mobile' => $px( 550 ),
					],
					$s
				)
			),
		];


		/* Skylink 05 (skylink.risingbamboo.com/skylink-05, node 4e3cc0f, Slick fade): drone photos, centred title / text / two pills, slide-title tabs along the bottom (text centred, the active tab gets a frosted background instead of the source's top line) */
		$media = get_option( 'shelfgrid_ps_skylink_media', [] );
		$sk    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$an    = function ( $name, $d ) {
			return self::layer( $name, 0, 1250, [ 'distance' => $d, 'easing' => 'ease' ] );
		};
		$rows  = [
			[ 'Akero Vision X168 Pro', 'The Akero Vision X168 Pro is a powerful drone with a 4K camera and advanced flight features for stunning aerial photography.', 'slider5-1-scaled.avif' ],
			[ 'Nova Vortex Z500+', 'Perfect for professionals. Featuring a high-resolution 4K camera and 20MP photos, it captures stunning visuals with exceptional clarity.', 'slider5-2-scaled.avif' ],
			[ 'Skyhawk Falcon X1', 'High-performance drone designed for both adventure seekers and professional filmmakers. With its robust features and user-friendly design.', 'slider5-3-scaled.avif' ],
		];
		$s = '';
		foreach ( $rows as $i => $r ) {
			$s .= self::slide(
				$r[0],
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#9fb0c6',
					'bg_image'               => $sk( $r[2] ),
					'bg_size'                => 'cover',
					'bg_position'            => 'top left',
					'content_h'              => 'center',
					'content_v'              => 'flex-start',
					'text_align'             => 'center',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 64, 20, 0, 20 ),
					'content_padding_mobile' => $box( 40, 20, 0, 20 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
				],
				self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => $r[0],
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#ffffff',
							'typography_font_family'      => 'Urbanist',
							'typography_font_weight'      => '600',
							'typography_font_size'        => $px( 40 ),
							'typography_font_size_mobile' => $px( 30 ),
							'typography_line_height'      => [ 'size' => 1.5, 'unit' => 'em' ],
							'_custom_css'                 => 'selector { max-width: 540px !important; margin: 0 auto 9px !important; }',
						],
						$an( 'fade-left', 20 )
					)
				)
				. self::block(
					'shelfgrid/ps-text',
					array_merge(
						[
							'text'                   => $r[1],
							'size'                   => 'body',
							'color'                  => '#ffffff',
							'typography_font_family' => 'Urbanist',
							'typography_font_weight' => '400',
							'typography_font_size'   => $px( 16 ),
							'typography_line_height' => [ 'size' => 1.9, 'unit' => 'em' ],
							'_custom_css'            => 'selector { max-width: 540px !important; margin: 0 auto 32px !important; text-align: center; }',
						],
						$an( 'fade-up', 20 )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                => [
								[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Shop Now', 'link' => [ 'url' => '#' ], 'variant' => 'filled' ],
								[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Learn More', 'link' => [ 'url' => '#' ], 'variant' => 'outline' ],
							],
							'align'                  => 'center',
							'gap'                    => $px( 10 ),
							'typography_font_family' => 'Urbanist',
							'typography_font_weight' => '500',
							'typography_font_size'   => $px( 14 ),
							'typography_line_height' => $px( 24 ),
							'padding'                => $box( 12, 20, 12, 20 ),
							'radius'                 => $px( 50 ),
							'border_width'           => $px( 1 ),
							'filled_color'           => '#000000',
							'filled_bg'              => '#ffffff',
							'filled_color_hover'     => '#ffffff',
							'filled_bg_hover'        => '#0074e0',
							'outline_color'          => '#ffffff',
							'outline_fill_hover'     => '#0074e0',
							'outline_text_hover'     => '#ffffff',
							'_custom_css'            => 'selector { margin: 0 auto !important; } selector .shelfgrid-ps-buttons__list { justify-content: center; } selector .shelfgrid-ps-btn { min-width: 144px; min-height: 50px; box-sizing: border-box; justify-content: center; } selector .shelfgrid-ps-btn--filled { border-color: #fff; } selector .shelfgrid-ps-btn--outline:hover { border-color: transparent; }',
						],
						$an( 'bounce-in-up', 2000 )
					)
				)
			);
		}
		$all['skylink'] = [
			'title'       => 'ShelfGrid Slider: Skylink (drone hero + title tabs)',
			'description' => 'Fade hero with centred product title, text and two pills (animate.css fade / bounce entrances); the slide titles sit as tabs along the bottom, text centred, and the active tab gets a frosted background (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 0, 0, 0 ),
					'custom_css'    => 'selector { position: relative; overflow: hidden; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'    => 'fade',
						'speed'         => 500,
						'easing'        => 'ease',
						'rewind'        => 'yes',
						'autoplay'      => 'yes',
						'interval'      => 5000,
						'pause_hover'   => 'yes',
						'arrows'        => '',
						'pagination'    => '',
						'progress'      => '',
						'auto_anim'     => '',
						'height'        => $px( 850 ),
						'height_tablet' => $px( 650 ),
						'height_mobile' => $px( 560 ),
					],
					$s
				)
				. self::block(
					'shelfgrid/ps-nav-pagination',
					[
						'style'       => 'tabs',
						'_position'   => 'absolute',
						'_pos_bottom' => $px( 0 ),
						'_pos_left'   => [ 'size' => 50, 'unit' => '%' ],
						'_pos_center' => 'x',
						'_pos_z'      => 5,
						'_custom_css' => 'selector { width: min(1470px, calc(100% - 30px)) !important; margin: 0 !important; } selector .shelfgrid-ps-nav-pag__list { display: flex; width: 100%; gap: 0; align-items: stretch; border-top: 1px solid rgba(255,255,255,.3); } selector .shelfgrid-ps-nav-pag__list > li { flex: 1 1 0; display: flex; min-width: 0; margin: 0; } selector .shelfgrid-ps-nav-pag__item, selector .shelfgrid-ps-nav-pag__item.is-active { flex: 1 1 0; width: 100%; height: auto; min-height: 60px; padding: 18px 12px; justify-content: center; text-align: center; transform: none; border-radius: 0; background: transparent; color: #fff; font-family: Urbanist, sans-serif; font-size: 16px; font-weight: 500; line-height: 24px; cursor: pointer; transition: background-color .4s, -webkit-backdrop-filter .4s, backdrop-filter .4s; } selector .shelfgrid-ps-nav-pag__item.is-active { background: rgba(255,255,255,.16); -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px); } selector .shelfgrid-ps-nav-pag__label { max-width: none; opacity: .3; line-height: 24px; transition: opacity .3s; } selector .shelfgrid-ps-nav-pag__item:hover .shelfgrid-ps-nav-pag__label, selector .shelfgrid-ps-nav-pag__item.is-active .shelfgrid-ps-nav-pag__label { opacity: 1; } selector .shelfgrid-ps-nav-pag__label::before { display: none; } @media (max-width: 767px) { selector .shelfgrid-ps-nav-pag__item, selector .shelfgrid-ps-nav-pag__item.is-active { min-height: 44px; padding: 10px 6px; font-size: 12px; line-height: 16px; } selector .shelfgrid-ps-nav-pag__label { line-height: 16px; } }',
					]
				)
			),
		];


		/* Nutrasupps home (nutrasupps.cubewp.net, node 29d56332, Slick fade 1500ms linear, autoplay 2s): 1800px rounded banner (mint panel + gym photo baked into each background), same copy on every slide, product pack pinned over the split, arrows with ringed dots between them */
		$media = get_option( 'shelfgrid_ps_nutrasupps_media', [] );
		$ns    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$fa    = function ( $name, $d ) {
			return [ 'library' => 'fa-solid', 'value' => 'fas fa-' . $name, 'svg' => '<path d="' . $d . '"/>', 'viewbox' => '0 0 320 512', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$s = '';
		foreach ( [ 'banner.png', 'banner-slider-01-scaled-1.png', 'Banner-slider-02-scaled-1.png', 'Banner-Slider-03-scaled-1.png' ] as $i => $bg ) {
			$s .= self::slide(
				'Slide ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#f0f8f0',
					'bg_image'               => $ns( $bg ),
					'bg_size'                => 'cover',
					'bg_position'            => 'center center',
					'bg_position_mobile'     => 'center left',
					'content_h'              => 'flex-start',
					'content_v'              => 'flex-start',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 205, 20, 0, 100 ),
					'content_padding_tablet' => $box( 120, 20, 0, 35 ),
					'content_padding_mobile' => $box( 60, 20, 0, 20 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#11272d',
				],
				self::block(
					'shelfgrid/ps-heading',
					[
						'title'                  => 'STANCE SUPPLEMENTS',
						'preset'                 => 'none',
						'tag'                    => 'h3',
						'color'                  => '#11272d',
						'typography_font_family' => 'Montserrat',
						'typography_font_weight' => '600',
						'typography_font_size'   => $px( 14 ),
						'typography_line_height' => $px( 14 ),
						'_custom_css'            => 'selector { margin: 0 0 18px !important; }',
					]
				)
				. self::block(
					'shelfgrid/ps-heading',
					[
						'title'                         => 'Your Favorite<br>Whole Food Protein',
						'preset'                        => 'none',
						'tag'                           => 0 === $i ? 'h1' : 'h2',
						'color'                         => '#11272d',
						'typography_font_family'        => 'Montserrat',
						'typography_font_weight'        => '600',
						'typography_font_size'          => $px( 50 ),
						'typography_font_size_tablet'   => $px( 45 ),
						'typography_font_size_mobile'   => $px( 32 ),
						'typography_line_height'        => $px( 58 ),
						'typography_line_height_tablet' => $px( 50 ),
						'typography_line_height_mobile' => $px( 38 ),
						'_custom_css'                   => 'selector { max-width: 516px !important; margin: 0 0 15px !important; } @media (max-width: 1024px) { selector { max-width: 360px !important; } }',
					]
				)
				. self::block(
					'shelfgrid/ps-text',
					[
						'text'                   => 'Hardcore mass gainer perfect for bodybuilders',
						'size'                   => 'body',
						'color'                  => '#11272d',
						'typography_font_family' => 'Montserrat',
						'typography_font_weight' => '400',
						'typography_font_size'   => $px( 15 ),
						'typography_line_height' => $px( 26 ),
						'_custom_css'            => 'selector { max-width: 516px !important; margin: 0 0 30px !important; }',
					]
				)
				. self::block(
					'shelfgrid/ps-buttons',
					[
						'buttons'                => [
							[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'SHOP OFFER', 'link' => [ 'url' => '#' ], 'variant' => 'filled' ],
						],
						'typography_font_family' => 'Montserrat',
						'typography_font_weight' => '600',
						'typography_font_size'   => $px( 13 ),
						'typography_line_height' => $px( 13 ),
						'padding'                => $box( 17, 35, 17, 35 ),
						'radius'                 => $px( 120 ),
						'border_width'           => $px( 1 ),
						'filled_color'           => '#ffffff',
						'filled_bg'              => '#11272d',
						'filled_color_hover'     => '#11272d',
						'filled_bg_hover'        => '#abfc7a',
						'_custom_css'            => 'selector { margin: 0 !important; } selector .shelfgrid-ps-btn--filled { border-color: #11272d; transition: background-color .3s, color .3s, border-color .3s; } selector .shelfgrid-ps-btn--filled:hover { border-color: #abfc7a; }',
					]
				)
				. self::block(
					'shelfgrid/ps-image',
					[
						'image'       => $ns( 'image-903.png' ),
						'image_size'  => 'full',
						'alt'         => 'Whey protein, BCAA, creatine and shaker',
						'_position'   => 'absolute',
						'_pos_left'   => $px( 590 ),
						'_pos_top'    => $px( 395 ),
						'_pos_z'      => 1,
						'_custom_css' => 'selector { width: 378px !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: 100% !important; height: auto !important; max-width: none !important; display: block; } @media (max-width: 1024px) { selector { left: 300px !important; top: 300px !important; } } @media (max-width: 767px) { selector { left: auto !important; right: 10px !important; top: auto !important; bottom: 10px !important; width: 220px !important; } }',
					]
				)
			);
		}
		$all['nutrasupps'] = [
			'title'       => 'ShelfGrid Slider: Nutrasupps (supplement banner)',
			'description' => 'Rounded 1800px banner that cross-fades (1.5s linear, every 2s) between four mint-panel gym photos while the copy, Shop Offer pill and product pack stay put; chevron arrows sit either side of ringed dots (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 0, 15, 0, 15 ),
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'          => 'fade',
						'speed'               => 1500,
						'easing'              => 'linear',
						'rewind'              => 'yes',
						'autoplay'            => 'yes',
						'interval'            => 2000,
						'pause_hover'         => '',
						'arrows'              => 'yes',
						'arrows_position'     => 'bottom-left',
						'arrow_prev'          => $fa( 'chevron-left', 'M34.52 239.03L228.87 44.69c9.37-9.37 24.57-9.37 33.94 0l22.67 22.67c9.36 9.36 9.37 24.52.04 33.9L131.49 256l154.02 154.75c9.34 9.38 9.32 24.54-.04 33.9l-22.67 22.67c-9.37 9.37-24.57 9.37-33.94 0L34.52 272.97c-9.37-9.37-9.37-24.57 0-33.94z' ),
						'arrow_next'          => $fa( 'chevron-right', 'M285.48 272.97L91.13 467.31c-9.37 9.37-24.57 9.37-33.94 0l-22.67-22.67c-9.36-9.36-9.38-24.52-.04-33.9L188.51 256 34.48 101.26c-9.34-9.38-9.32-24.54.04-33.9l22.67-22.67c9.37-9.37 24.57-9.37 33.94 0L285.48 239.03c9.37 9.37 9.37 24.57 0 33.94z' ),
						'arrow_shape'         => 'plain',
						'arrow_size'          => $px( 18 ),
						'arrow_icon_size'     => $px( 10 ),
						'arrow_color'         => '#000000',
						'arrow_bg'            => 'rgba(0,0,0,0)',
						'arrow_border'        => 'rgba(0,0,0,0)',
						'arrow_color_hover'   => '#000000',
						'arrow_bg_hover'      => 'rgba(0,0,0,0)',
						'arrow_border_hover'  => 'rgba(0,0,0,0)',
						'pagination'          => 'dots',
						'pagination_position' => 'bottom-left',
						'dot_size'            => $px( 6 ),
						'dot_color'           => '#000000',
						'dot_active'          => '#000000',
						'progress'            => '',
						'auto_anim'           => '',
						'height'              => $px( 700 ),
						'height_tablet'       => $px( 600 ),
						'height_mobile'       => $px( 560 ),
						'_custom_css'         => 'selector { max-width: 1800px; margin: 0 auto; border-radius: 20px; overflow: hidden; } selector .shelfgrid-ps-arrows { left: 100px; bottom: 68px; width: 138px; justify-content: space-between; gap: 0; } selector .splide__pagination { left: 135px !important; right: auto !important; bottom: 74px !important; width: auto; padding: 0 !important; gap: 15px; justify-content: flex-start; } selector .splide__pagination li { margin: 0; line-height: 0; } selector .splide__pagination__page { margin: 0; opacity: 1; outline: 1px solid transparent; outline-offset: 4px; transition: outline-color .3s; } selector .splide__pagination__page.is-active { transform: none; outline-color: #161616; } @media (max-width: 1024px) { selector .shelfgrid-ps-arrows { left: 50px; } selector .splide__pagination { left: 85px !important; } } @media (max-width: 767px) { selector .shelfgrid-ps-arrows { left: 20px; bottom: 24px; } selector .splide__pagination { left: 55px !important; bottom: 29px !important; } }',
					],
					$s
				)
			),
		];


		/* Eleglance home (eleglance.cubewp.net, node 28eaa9c8, Slick slide 700ms linear, no autoplay): olive left half with a centred photo card + Discover Now link (draw-border hover), photo right half, outlined "New Collection" wordmark fading in across both, ringed dots */
		$media = get_option( 'shelfgrid_ps_eleglance_media', [] );
		$el    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$arrow = [ 'library' => 'bootstrap', 'value' => 'arrow-up-right', 'svg' => '<path d="M11.6725 1.69189H3.57657C3.46054 1.69189 3.34926 1.73799 3.26721 1.82004C3.18516 1.90208 3.13907 2.01336 3.13907 2.12939C3.13907 2.24543 3.18516 2.35671 3.26721 2.43875C3.34926 2.5208 3.46054 2.56689 3.57657 2.56689H10.8146L1.83751 11.5444C1.79411 11.5843 1.75924 11.6326 1.73499 11.6864C1.71074 11.7402 1.6976 11.7983 1.69638 11.8572C1.69516 11.9162 1.70587 11.9748 1.72788 12.0295C1.74988 12.0843 1.78273 12.134 1.82443 12.1757C1.86613 12.2174 1.91584 12.2502 1.97056 12.2722C2.02528 12.2942 2.08389 12.3049 2.14285 12.3037C2.20182 12.3025 2.25993 12.2894 2.31369 12.2651C2.36745 12.2408 2.41575 12.206 2.4557 12.1626L11.4332 3.18508V10.4235C11.4332 10.5396 11.4793 10.6508 11.5613 10.7329C11.6434 10.8149 11.7547 10.861 11.8707 10.861C11.9867 10.861 12.098 10.8149 12.1801 10.7329C12.2621 10.6508 12.3082 10.5396 12.3082 10.4235V2.32802C12.308 2.15946 12.2409 1.99786 12.1218 1.87862C12.0026 1.75939 11.8411 1.69224 11.6725 1.69189Z"/>', 'viewbox' => '0 0 14 14', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$draw  = 'selector .shelfgrid-ps-btn--text { position: relative; padding: 10px !important; gap: 10px; color: #fff !important; background: none !important; box-shadow: none !important; text-decoration: none; } selector .shelfgrid-ps-btn--text .shelfgrid-ps-btn__icon svg { width: 14px; height: 14px; fill: currentColor; } selector .shelfgrid-ps-btn--text::before, selector .shelfgrid-ps-btn--text::after { content: ""; position: absolute; width: 0; height: 0; box-sizing: border-box; border: 2px solid transparent; pointer-events: none; } selector .shelfgrid-ps-btn--text::before { top: 0; left: 0; transition: width .1s .1s, height .1s, border-color 0s .2s; } selector .shelfgrid-ps-btn--text::after { bottom: 0; right: 0; transition: width .1s .1s, height .1s, border-color 0s .2s; } selector .shelfgrid-ps-btn--text:hover::before, selector .shelfgrid-ps-btn--text:focus-visible::before { width: 100%; height: 100%; border-top-color: #fff; border-right-color: #fff; transition: width .1s, height .1s .1s; } selector .shelfgrid-ps-btn--text:hover::after, selector .shelfgrid-ps-btn--text:focus-visible::after { width: 100%; height: 100%; border-bottom-color: #fff; border-left-color: #fff; transition: width .1s .2s, height .1s .3s; }';
		$rows  = [
			[ 'woomen-jewelry-2342134-2.webp', 'woomen-jewelry-2342134.webp', 'Diamond rings on a hand' ],
			[ 'woomen-jewelry-2543354-2.webp', 'woomen-jewelry-2543354-scaled-1.webp', 'Jewellery close-up' ],
		];
		$s = '';
		foreach ( $rows as $i => $r ) {
			$s .= self::slide(
				'New Collection ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#414830',
					'content_h'              => 'center',
					'content_v'              => 'center',
					'text_align'             => 'center',
					'content_width'          => [ 'size' => 100, 'unit' => '%' ],
					'content_padding'        => $box( 88, 0, 0, 0 ),
					'content_padding_mobile' => $box( 88, 20, 60, 20 ),
					'layer_gap'              => $px( 10 ),
					'text_color'             => '#ffffff',
					'_custom_css'            => '@media (min-width: 768px) { selector { padding-right: 50% !important; } }',
				],
				self::block(
					'shelfgrid/ps-image',
					[
						'image'       => $el( $r[1] ),
						'image_size'  => 'full',
						'alt'         => '',
						'_position'   => 'absolute',
						'_pos_top'    => $px( 0 ),
						'_pos_z'      => 1,
						'_custom_css' => 'selector { right: 0; width: 50% !important; max-width: none !important; height: 100%; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__inner { height: 100%; } selector .shelfgrid-ps-image__img { width: 100% !important; height: 100% !important; max-width: none !important; object-fit: cover; object-position: center; display: block; } @media (max-width: 767px) { selector { display: none; } }',
					]
				)
				. self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $el( 'New-Collection.png' ),
							'image_size'  => 'full',
							'alt'         => 'New Collection',
							'_position'   => 'absolute',
							'_pos_left'   => [ 'size' => 4, 'unit' => '%' ],
							'_pos_top'    => [ 'size' => 68, 'unit' => '%' ],
							'_pos_z'      => 2,
							'_custom_css' => 'selector { width: auto !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: auto !important; height: 182px !important; max-width: none !important; display: block; } @media (max-width: 1024px) { selector .shelfgrid-ps-image__img { height: 110px !important; } } @media (max-width: 767px) { selector { top: auto !important; bottom: 90px; } selector .shelfgrid-ps-image__img { height: 60px !important; } }',
						],
						self::layer( 'fade', 0, 1500, [ 'easing' => 'linear' ] )
					)
				)
				. self::block(
					'shelfgrid/ps-image',
					[
						'image'       => $el( $r[0] ),
						'image_size'  => 'full',
						'alt'         => $r[2],
						'_pos_z'      => 3,
						'_custom_css' => 'selector { margin: 4px 0 0 !important; } selector .shelfgrid-ps-image__img { width: 480px !important; max-width: 100% !important; height: auto !important; display: block; } @media (max-width: 1024px) { selector .shelfgrid-ps-image__img { width: 380px !important; height: 400px !important; object-fit: cover; } }',
					]
				)
				. self::block(
					'shelfgrid/ps-buttons',
					[
						'buttons'                   => [
							[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Discover Now', 'link' => [ 'url' => '#' ], 'variant' => 'text', 'icon' => $arrow, 'icon_after' => 'yes' ],
						],
						'align'                     => 'center',
						'typography_font_family'    => 'DM Sans',
						'typography_font_weight'    => '500',
						'typography_font_size'      => $px( 13 ),
						'typography_line_height'    => $px( 16 ),
						'typography_letter_spacing' => [ 'size' => 0.3, 'unit' => 'px' ],
						'typography_text_transform' => 'uppercase',
						'padding'                   => $box( 10, 10, 10, 10 ),
						'radius'                    => $px( 0 ),
						'_pos_z'                    => 3,
						'_custom_css'               => 'selector { margin: 5px 0 !important; } selector .shelfgrid-ps-buttons__list { justify-content: center; } ' . $draw,
					]
				)
			);
		}
		$all['eleglance'] = [
			'title'       => 'ShelfGrid Slider: Eleglance (jewellery split hero)',
			'description' => 'Full-screen jewellery hero that slides (700ms linear, drag, no autoplay): an olive half with a centred photo card and a Discover Now link whose white border draws itself on hover, a photo half, an outlined "New Collection" wordmark fading in across both, and ringed dots (demo images imported).',
			'content'     => self::block(
				'shelfgrid/prime-slider',
				[
					'align'               => 'full',
					'transition'          => 'loop',
					'speed'               => 700,
					'easing'              => 'linear',
					'autoplay'            => '',
					'arrows'              => '',
					'pagination'          => 'dots',
					'dot_size'            => $px( 6 ),
					'dot_color'           => '#ffffff',
					'dot_active'          => '#ffffff',
					'progress'            => '',
					'auto_anim'           => '',
					'height'              => $px( 960 ),
					'height_tablet'       => $px( 960 ),
					'height_mobile'       => $px( 760 ),
					'_custom_css'         => 'selector .splide__pagination { left: calc(48% + 11px) !important; right: auto !important; bottom: 44px !important; width: auto; padding: 0 !important; gap: 32px; transform: none !important; justify-content: flex-start; } selector .splide__pagination li { margin: 0; line-height: 0; } selector .splide__pagination__page { margin: 0; opacity: 1; outline: 1px solid transparent; outline-offset: 10px; transition: outline-color .3s; } selector .splide__pagination__page.is-active { transform: none; outline-color: #fff; } @media (max-width: 767px) { selector .splide__pagination { left: 50% !important; transform: translateX(-50%) !important; bottom: 30px !important; } }',
				],
				$s
			),
		];


		/* Sportfy home-02 (radiustheme.com/demo/wordpress/themes/sportfy/home-02, node 51ac5d5, Swiper slide 1000ms, no autoplay, no loop): grey band, Unbounded title over a green bar, struck-through price, lime Shop Now with a white sweep, shoe PNG (dots + square baked in) on the right, 01 — 02 03 counter */
		$media = get_option( 'shelfgrid_ps_sportfy_media', [] );
		$sf    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$up    = function ( $delay ) {
			return self::layer( 'fade-up', $delay, 500, [ 'distance' => 30, 'easing' => 'ease' ] );
		};
		$dash  = [ 'library' => 'bootstrap', 'value' => 'dash', 'svg' => '<path d="M1 7.25h14v1.5H1z"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$bolt  = "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M5.52.359A.5.5 0 0 1 6 0h4a.5.5 0 0 1 .474.658L8.694 6H12.5a.5.5 0 0 1 .395.807l-7 9a.5.5 0 0 1-.873-.454L6.823 9.5H3.5a.5.5 0 0 1-.48-.641zM6.374 1 4.168 8.5H7.5a.5.5 0 0 1 .478.647L6.78 13.04 11.478 7H8a.5.5 0 0 1-.474-.658L9.306 1z'/%3E%3C/svg%3E\")";
		$rows  = [
			[ '$59.00', '$39.00', 'h2-hero-banner-min.png' ],
			[ '$79.00', '$59.00', 'h2-hero-banner2-min.png' ],
			[ '$99.00', '$89.00', 'h2-hero-banner-min.png' ],
		];
		$s = '';
		foreach ( $rows as $i => $r ) {
			$s .= self::slide(
				'0' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => 'rgba(0,0,0,0)',
					'content_h'              => 'flex-start',
					'content_v'              => 'center',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 513, 'unit' => 'px' ],
					'content_padding'        => $box( 0, 12, 0, 12 ),
					'content_padding_mobile' => $box( 30, 12, 0, 12 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#111111',
					'_custom_css'            => '@media (max-width: 767px) { selector { justify-content: flex-start !important; } }',
				],
				self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $sf( $r[2] ),
							'image_size'  => 'full',
							'alt'         => 'Running shoe',
							'_position'   => 'absolute',
							'_pos_top'    => $px( 0 ),
							'_pos_z'      => 1,
							'_custom_css' => 'selector { right: 12px; width: auto !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: auto !important; height: auto !important; max-width: 747px !important; max-height: 466px; display: block; } @media (max-width: 1024px) { selector .shelfgrid-ps-image__img { max-width: 52vw !important; } } @media (max-width: 767px) { selector { top: auto !important; bottom: 50px; } selector .shelfgrid-ps-image__img { max-width: calc(100vw - 40px) !important; max-height: 260px; } }',
						],
						$up( 1000 )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => 'Sports Shoes',
							'preset'                    => 'none',
							'tag'                       => 'h4',
							'color'                     => '#111111',
							'typography_font_family'    => 'Syne',
							'typography_font_weight'    => '700',
							'typography_font_size'      => $px( 15 ),
							'typography_line_height'    => $px( 18 ),
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => 'selector { margin: 0 0 19px !important; } selector .shelfgrid-ps-heading__title { position: relative; padding-left: 16px; } selector .shelfgrid-ps-heading__title::before { content: ""; position: absolute; left: 0; top: 1px; width: 11px; height: 16px; background: currentColor; -webkit-mask: ' . $bolt . ' center / contain no-repeat; mask: ' . $bolt . ' center / contain no-repeat; }',
						],
						$up( 900 )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => 'Running<br><span class="sf-small">Shoes</span>',
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#111111',
							'typography_font_family'      => 'Unbounded',
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 70 ),
							'typography_font_size_tablet' => $px( 56 ),
							'typography_font_size_mobile' => $px( 40 ),
							'typography_line_height'      => [ 'size' => 1, 'unit' => 'em' ],
							'typography_text_transform'   => 'uppercase',
							'_custom_css'                 => 'selector { margin: 0 0 20px !important; } selector .shelfgrid-ps-heading__title { position: relative; z-index: 0; height: 2em; } selector .shelfgrid-ps-heading__title::after { content: ""; position: absolute; left: 5px; top: 58px; width: 220px; height: 12px; background: #9ef01a; z-index: -1; } selector .sf-small { font-size: 50px; } @media (max-width: 1024px) { selector .shelfgrid-ps-heading__title::after { top: 46px; width: 176px; height: 10px; } selector .sf-small { font-size: 40px; } } @media (max-width: 767px) { selector .shelfgrid-ps-heading__title::after { top: 32px; width: 126px; height: 8px; } selector .sf-small { font-size: 30px; } }',
						],
						$up( 1100 )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                  => '<span class="sf-old">' . $r[0] . '</span><span class="sf-new">' . $r[1] . '</span>',
							'preset'                 => 'none',
							'tag'                    => 'div',
							'color'                  => '#111111',
							'typography_font_family' => 'Syne',
							'typography_font_weight' => '600',
							'typography_font_size'   => $px( 36 ),
							'typography_line_height' => $px( 28 ),
							'_custom_css'            => 'selector { margin: 0 0 35px !important; } selector .shelfgrid-ps-heading__title { display: flex; align-items: center; gap: 12px; } selector .sf-old, selector .sf-new { line-height: 28px; } selector .sf-old { font-size: 24px; font-weight: 400; color: #8a8a8a; text-decoration: line-through; }',
						],
						$up( 1300 )
					)
				)
				. self::block(
					'shelfgrid/ps-buttons',
					array_merge(
						[
							'buttons'                   => [
								[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => 'Shop Now', 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $dash, 'icon_after' => 'yes' ],
							],
							'typography_font_family'    => 'Syne',
							'typography_font_weight'    => '600',
							'typography_font_size'      => $px( 15 ),
							'typography_line_height'    => $px( 18 ),
							'typography_text_transform' => 'uppercase',
							'padding'                   => $box( 16, 32, 16, 32 ),
							'radius'                    => $px( 0 ),
							'border_width'              => $px( 0 ),
							'filled_color'              => '#111111',
							'filled_bg'                 => '#9ef01a',
							'filled_color_hover'        => '#111111',
							'filled_bg_hover'           => '#9ef01a',
							'_custom_css'               => 'selector { margin: 0 !important; } selector .shelfgrid-ps-btn--filled { position: relative; z-index: 0; overflow: hidden; gap: 10px; box-shadow: none !important; transform: none !important; } selector .shelfgrid-ps-btn--filled::before { content: ""; position: absolute; left: 0; top: 0; width: 0; height: 100%; background: #fff; z-index: -1; transition: width .532s; } selector .shelfgrid-ps-btn--filled:hover::before { width: 100%; } selector .shelfgrid-ps-btn__icon { transition: transform .52s; } selector .shelfgrid-ps-btn__icon svg { width: 15px; height: 16px; fill: currentColor; } selector .shelfgrid-ps-btn--filled:hover .shelfgrid-ps-btn__icon { transform: translateX(5px); }',
						],
						$up( 1600 )
					)
				)
			);
		}
		$all['sportfy'] = [
			'title'       => 'ShelfGrid Slider: Sportfy (shoe store hero + counter)',
			'description' => 'Boxed shoe-store hero on a grey band that slides (1s) between products: Unbounded title over a lime bar, struck-through price, lime Shop Now whose white fill sweeps in on hover, shoe artwork on the right, animate.css fade-up entrances staggered 0.9–1.6s and a 01 — 02 03 counter whose line grows after the current number (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 80, 15, 80, 15 ),
					'custom_css'    => 'selector { background: #f0f0f0; } @media (max-width: 767px) { selector { padding-top: 40px !important; padding-bottom: 40px !important; } }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'          => 'slide',
						'speed'               => 1000,
						'easing'              => 'ease',
						'rewind'              => '',
						'autoplay'            => '',
						'arrows'              => '',
						'pagination'          => 'numbers',
						'pagination_position' => 'bottom-right',
						'dot_color'           => '#8a8a8a',
						'dot_active'          => '#111111',
						'progress'            => '',
						'auto_anim'           => '',
						'height'              => $px( 466 ),
						'height_tablet'       => $px( 466 ),
						'height_mobile'       => $px( 640 ),
						'_custom_css'         => 'selector { max-width: 1314px; margin: 0 auto; } selector .splide__pagination { left: auto !important; right: 0 !important; bottom: 24px !important; width: auto; padding: 0 !important; gap: 10px; transform: none !important; } selector .splide__pagination li { margin: 0; line-height: 0; } selector .splide__pagination__page { position: relative; box-sizing: border-box; width: 30px; margin: 0 4px; padding: 0; border: 0; text-align: left; font-family: Syne, sans-serif; font-size: 24px; font-weight: 400; line-height: 28px; letter-spacing: 0; color: #8a8a8a; opacity: 1; transition: color .3s, width .7s; } selector .splide__pagination__page::after { content: ""; position: absolute; left: 37px; top: 13px; width: 0; height: 2px; background: #111; transition: width .7s; } selector .splide__pagination__page.is-active { width: 50px; color: #111; border: 0; } selector .splide__pagination__page.is-active::after { left: 33px; width: 24px; } @media (max-width: 767px) { selector .splide__pagination { right: 12px !important; bottom: 12px !important; } selector .splide__pagination__page { font-size: 18px; } }',
					],
					$s
				)
			),
		];


		/* Sportfy home-03 (node 1580e59, RT hero slider layout-2 = Swiper slide 1000ms loop, no autoplay): boxed photo slides, outlined Kumbh Sans WORKOUT over a filled second line, lime Shop Now, square white arrows bottom right that turn lime */
		$media = get_option( 'shelfgrid_ps_sportfy_media', [] );
		$sf    = function ( $file ) use ( $media ) {
			return is_array( $media ) && isset( $media[ $file ]['id'] ) ? [ 'id' => (int) $media[ $file ]['id'], 'url' => (string) $media[ $file ]['url'] ] : [ 'id' => 0, 'url' => '' ];
		};
		$px    = function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$box   = function ( $t, $r, $b, $l ) {
			return [ 'top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l, 'unit' => 'px', 'isLinked' => false ];
		};
		$up    = function ( $delay ) {
			return self::layer( 'fade-up', $delay, 500, [ 'distance' => 30, 'easing' => 'ease' ] );
		};
		$dash  = [ 'library' => 'bootstrap', 'value' => 'dash', 'svg' => '<path d="M1 7.25h14v1.5H1z"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		$bi    = function ( $name, $d ) {
			return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => '<path fill-rule="evenodd" d="' . $d . '"/>', 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
		};
		$sfbtn = function ( $text, $delay ) use ( $px, $box, $dash, $up ) {
			return self::block(
				'shelfgrid/ps-buttons',
				array_merge(
					[
						'buttons'                   => [
							[ '_id' => substr( md5( wp_generate_uuid4() ), 0, 7 ), 'text' => $text, 'link' => [ 'url' => '#' ], 'variant' => 'filled', 'icon' => $dash, 'icon_after' => 'yes' ],
						],
						'typography_font_family'    => 'Syne',
						'typography_font_weight'    => '600',
						'typography_font_size'      => $px( 15 ),
						'typography_line_height'    => $px( 18 ),
						'typography_text_transform' => 'uppercase',
						'padding'                   => $box( 16, 32, 16, 32 ),
						'radius'                    => $px( 0 ),
						'border_width'              => $px( 0 ),
						'filled_color'              => '#111111',
						'filled_bg'                 => '#9ef01a',
						'filled_color_hover'        => '#111111',
						'filled_bg_hover'           => '#9ef01a',
						'_custom_css'               => 'selector { margin: 0 !important; } selector .shelfgrid-ps-btn--filled { position: relative; z-index: 0; overflow: hidden; gap: 10px; box-shadow: none !important; transform: none !important; } selector .shelfgrid-ps-btn--filled::before { content: ""; position: absolute; left: 0; top: 0; width: 0; height: 100%; background: #fff; z-index: -1; transition: width .532s; } selector .shelfgrid-ps-btn--filled:hover::before { width: 100%; } selector .shelfgrid-ps-btn__icon { transition: transform .52s; } selector .shelfgrid-ps-btn__icon svg { width: 15px; height: 16px; fill: currentColor; } selector .shelfgrid-ps-btn--filled:hover .shelfgrid-ps-btn__icon { transform: translateX(5px); }',
					],
					$up( $delay )
				)
			);
		};
		$sfprice = function ( $old, $new, $delay, $old_color, $new_color ) use ( $px, $up ) {
			return self::block(
				'shelfgrid/ps-heading',
				array_merge(
					[
						'title'                  => '<span class="sf-old">' . $old . '</span><span class="sf-new">' . $new . '</span>',
						'preset'                 => 'none',
						'tag'                    => 'div',
						'color'                  => $new_color,
						'typography_font_family' => 'Syne',
						'typography_font_weight' => '600',
						'typography_font_size'   => $px( 36 ),
						'typography_line_height' => $px( 28 ),
						'_custom_css'            => 'selector { margin: 0 0 35px !important; } selector .shelfgrid-ps-heading__title { display: flex; align-items: center; gap: 12px; } selector .sf-old, selector .sf-new { line-height: 28px; } selector .sf-old { font-size: 24px; font-weight: 400; color: ' . $old_color . '; text-decoration: line-through; }',
					],
					$up( $delay )
				)
			);
		};
		$s = '';
		foreach ( [ 'h3-hero-banner-min.jpg', 'h3-hero-banner2-min.jpg' ] as $i => $bg ) {
			$s .= self::slide(
				'Workout ' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => '#3a3a3a',
					'bg_image'               => $sf( $bg ),
					'bg_size'                => 'cover',
					'bg_position'            => 'top center',
					'content_h'              => 'flex-start',
					'content_v'              => 'center',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 640, 'unit' => 'px' ],
					'content_padding'        => $box( 0, 20, 0, 112 ),
					'content_padding_tablet' => $box( 0, 20, 0, 50 ),
					'content_padding_mobile' => $box( 0, 20, 0, 20 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#ffffff',
				],
				self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => 'Weight Lifting',
							'preset'                    => 'none',
							'tag'                       => 'h4',
							'color'                     => '#ffffff',
							'typography_font_family'    => 'Syne',
							'typography_font_weight'    => '700',
							'typography_font_size'      => $px( 15 ),
							'typography_line_height'    => $px( 18 ),
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => 'selector { margin: 0 0 19px !important; }',
						],
						$up( 1000 )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => 'Workout<br><span class="sf-fill">Shape Your Body !</span>',
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => 'rgba(255,255,255,0)',
							'typography_font_family'      => 'Kumbh Sans',
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 70 ),
							'typography_font_size_mobile' => $px( 44 ),
							'typography_line_height'      => $px( 55 ),
							'typography_line_height_mobile' => $px( 40 ),
							'typography_text_transform'   => 'uppercase',
							'_custom_css'                 => 'selector { margin: 0 0 20px !important; } selector .shelfgrid-ps-heading__title { height: 113px; -webkit-text-stroke: 1px #fff; } selector .sf-fill { font-size: 36px; line-height: 36px; color: #fff; } @media (max-width: 767px) { selector .shelfgrid-ps-heading__title { height: auto; } selector .sf-fill { font-size: 24px; } }',
						],
						$up( 1200 )
					)
				)
				. $sfprice( '$59.00', '$39.00', 1300, '#e6e6e6', '#ffffff' )
				. $sfbtn( 'Shop Now', 1600 )
			);
		}
		$all['sportfy-3'] = [
			'title'       => 'ShelfGrid Slider: Sportfy 3 (gym photo hero, outlined title)',
			'description' => 'Boxed 1290px photo slider that loops sideways (1s): outlined WORKOUT over a filled second line, struck-through price, lime Shop Now with a white sweep, animate.css fade-up entrances staggered 1.0–1.6s and square white arrows at the bottom right that turn lime on hover (demo images imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 20, 15, 20, 15 ),
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'         => 'loop',
						'speed'              => 1000,
						'easing'             => 'ease',
						'autoplay'           => '',
						'arrows'             => 'yes',
						'arrows_position'    => 'bottom-right',
						'arrow_prev'         => $bi( 'chevron-left', 'M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0' ),
						'arrow_next'         => $bi( 'chevron-right', 'M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708' ),
						'arrow_shape'        => 'square',
						'arrow_size'         => $px( 50 ),
						'arrow_icon_size'    => $px( 14 ),
						'arrow_offset'       => $px( 0 ),
						'arrow_color'        => '#111111',
						'arrow_bg'           => '#ffffff',
						'arrow_border'       => '#111111',
						'arrow_color_hover'  => '#111111',
						'arrow_bg_hover'     => '#9ef01a',
						'arrow_border_hover' => '#9ef01a',
						'pagination'         => '',
						'progress'           => '',
						'auto_anim'          => '',
						'height'             => $px( 620 ),
						'height_tablet'      => $px( 560 ),
						'height_mobile'      => $px( 520 ),
						'_custom_css'        => 'selector { width: 100%; max-width: 1290px; margin: 0 auto; } selector .shelfgrid-ps-arrows { right: 0 !important; bottom: 0 !important; gap: 1px; } selector .shelfgrid-ps-arrows .splide__arrow { border-radius: 0; border-width: 1px; border-style: solid; box-shadow: none; transition: background-color .52s, border-color .52s, color .52s; }',
					],
					$s
				)
			),
		];

		/* Sportfy home-04 (node 74ebaed, RT hero slider layout-1 = Swiper slide 1000ms, no loop/autoplay): pale green band, cyclist PNG (mountain sketch baked in) on the right, Unbounded MOUNTAIN / BICYCLE over a lime bar, vertical 01 — 02 03 counter on the right */
		$s = '';
		for ( $i = 0; $i < 3; $i++ ) {
			$s .= self::slide(
				'0' . ( $i + 1 ),
				[
					'bg_background'          => 'classic',
					'bg_color'               => 'rgba(0,0,0,0)',
					'content_h'              => 'flex-start',
					'content_v'              => 'center',
					'text_align'             => 'left',
					'content_width'          => [ 'size' => 400, 'unit' => 'px' ],
					'content_padding'        => $box( 0, 12, 0, 12 ),
					'content_padding_mobile' => $box( 30, 12, 0, 12 ),
					'layer_gap'              => $px( 0 ),
					'text_color'             => '#111111',
					'_custom_css'            => '@media (max-width: 767px) { selector { justify-content: flex-start !important; } }',
				],
				self::block(
					'shelfgrid/ps-image',
					array_merge(
						[
							'image'       => $sf( 'h4-hero-banner-min.png' ),
							'image_size'  => 'full',
							'alt'         => 'Cyclist on a road bike',
							'_position'   => 'absolute',
							'_pos_bottom' => $px( 0 ),
							'_pos_z'      => 1,
							'_custom_css' => 'selector { right: 12px; width: auto !important; max-width: none !important; margin: 0 !important; pointer-events: none; } selector .shelfgrid-ps-image__img { width: auto !important; height: auto !important; max-width: 882px !important; max-height: 680px; display: block; } @media (max-width: 1024px) { selector .shelfgrid-ps-image__img { max-width: 60vw !important; } } @media (max-width: 767px) { selector .shelfgrid-ps-image__img { max-width: calc(100vw - 40px) !important; max-height: 300px; } }',
						],
						$up( 1000 )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                     => 'Adventure',
							'preset'                    => 'none',
							'tag'                       => 'h4',
							'color'                     => '#111111',
							'typography_font_family'    => 'Syne',
							'typography_font_weight'    => '700',
							'typography_font_size'      => $px( 15 ),
							'typography_line_height'    => $px( 18 ),
							'typography_text_transform' => 'uppercase',
							'_custom_css'               => 'selector { margin: 0 0 9px !important; }',
						],
						$up( 900 )
					)
				)
				. self::block(
					'shelfgrid/ps-heading',
					array_merge(
						[
							'title'                       => '<span class="sf-small">Mountain</span><br>BiCycle',
							'preset'                      => 'none',
							'tag'                         => 0 === $i ? 'h1' : 'h2',
							'color'                       => '#111111',
							'typography_font_family'      => 'Unbounded',
							'typography_font_weight'      => '700',
							'typography_font_size'        => $px( 70 ),
							'typography_font_size_tablet' => $px( 56 ),
							'typography_font_size_mobile' => $px( 40 ),
							'typography_line_height'      => [ 'size' => 1.2, 'unit' => 'em' ],
							'typography_text_transform'   => 'uppercase',
							'_custom_css'                 => 'selector { margin: 0 0 20px !important; } selector .shelfgrid-ps-heading__title { position: relative; z-index: 0; height: 2.4em; } selector .shelfgrid-ps-heading__title::after { content: ""; position: absolute; left: 3px; top: 66px; width: 130px; height: 12px; background: #9ef01a; z-index: -1; } selector .sf-small { font-size: 45px; line-height: 45px; } @media (max-width: 1024px) { selector .shelfgrid-ps-heading__title::after { top: 52px; width: 104px; height: 10px; } selector .sf-small { font-size: 36px; } } @media (max-width: 767px) { selector .shelfgrid-ps-heading__title::after { top: 36px; width: 74px; height: 8px; } selector .sf-small { font-size: 26px; } }',
						],
						$up( 1100 )
					)
				)
				. $sfprice( '$15000.00', '$9,999.00', 1300, '#8a8a8a', '#111111' )
				. $sfbtn( 'See All Collections', 1600 )
			);
		}
		$all['sportfy-4'] = [
			'title'       => 'ShelfGrid Slider: Sportfy 4 (cyclist hero, vertical counter)',
			'description' => 'Boxed product hero on a pale green band that slides (1s): Unbounded MOUNTAIN / BICYCLE over a lime bar, struck-through price, lime See All Collections with a white sweep, cyclist artwork on the right, animate.css fade-up entrances staggered 0.9–1.6s and a vertical 01 — 02 03 counter whose line grows after the current number (demo image imported).',
			'content'     => self::block(
				'shelfgrid/container',
				[
					'align'         => 'full',
					'content_width' => 'full',
					'padding'       => $box( 40, 15, 0, 15 ),
					'custom_css'    => 'selector { background: #f5f9ef; }',
				],
				self::block(
					'shelfgrid/prime-slider',
					[
						'transition'          => 'slide',
						'speed'               => 1000,
						'easing'              => 'ease',
						'rewind'              => '',
						'autoplay'            => '',
						'arrows'              => '',
						'pagination'          => 'numbers',
						'pagination_position' => 'right',
						'dot_color'           => '#8a8a8a',
						'dot_active'          => '#111111',
						'progress'            => '',
						'auto_anim'           => '',
						'height'              => $px( 680 ),
						'height_tablet'       => $px( 600 ),
						'height_mobile'       => $px( 680 ),
						'_custom_css'         => 'selector { width: 100%; max-width: 1314px; margin: 0 auto; background: url(' . esc_url( $sf( 'h4-hero-banner-shape.png' )['url'] ) . ') no-repeat right calc(50% - 20px) / 822px auto; } @media (max-width: 1024px) { selector { background-size: 60% auto; } } selector .splide__pagination { left: auto !important; right: 26px !important; top: calc(50% - 20px) !important; bottom: auto !important; transform: translateY(-50%) !important; width: auto; padding: 0 !important; gap: 15px; flex-direction: column; align-items: flex-start; } selector .splide__pagination li { margin: 0; line-height: 0; } selector .splide__pagination__page { position: relative; box-sizing: border-box; width: 40px; height: 28px; margin: 0; padding: 0; border: 0; text-align: left; font-family: Syne, sans-serif; font-size: 24px; font-weight: 400; line-height: 28px; letter-spacing: 0; color: #8a8a8a; opacity: 1; transform: none !important; transition: color .3s; } selector .splide__pagination__page::after { content: ""; position: absolute; left: 32px; top: 13px; width: 0; height: 2px; background: #111; transition: width .7s, left .7s; } selector .splide__pagination__page.is-active { color: #111; border: 0; } selector .splide__pagination__page.is-active::after { left: 28px; width: 24px; } @media (max-width: 767px) { selector .splide__pagination { right: 12px !important; top: 24px !important; transform: none !important; } selector .splide__pagination__page { font-size: 18px; } }',
					],
					$s
				)
			),
		];

		return $all;
	}
}
