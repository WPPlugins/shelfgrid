/**
 * ShelfGrid ShelfGrid Slider — layer animation engine (Web Animations API).
 *
 * Shared by the frontend (slider.js) and the editor ("Play layers" preview).
 *
 *   ShelfGridPSLayers.collect( slideEl, auto )   -> [ { el, cfg } ] in play order
 *   ShelfGridPSLayers.play( slideEl, auto )      -> plays every layer of a slide
 *   ShelfGridPSLayers.reset( slideEl )           -> cancels them (back to hidden)
 *   ShelfGridPSLayers.animate( el, cfg )         -> one element (editor preview)
 *
 * cfg = { anim, delay, duration, easing, distance, split, stagger }
 */
( function ( win ) {
	'use strict';

	var DEFAULT_EASE = 'cubic-bezier(0.22, 1, 0.36, 1)';
	var DECOR = /(^|\s)(shelfgrid-ps-bg|shelfgrid-ps-overlay|shelfgrid-ps-link|block-list-appender|shelfgrid-ps-ed-deco)(\s|$)/;

	function reducedMotion() {
		return !! ( win.matchMedia && win.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	/** Keyframes for an animation name. d = travel distance in px. */
	function keyframes( name, d ) {
		d = isFinite( d ) ? d : 60;
		var o0 = { opacity: 0 };
		var o1 = { opacity: 1 };
		function t( a, b ) {
			return [ assign( { transform: a }, o0 ), assign( { transform: b }, o1 ) ];
		}
		switch ( name ) {
			case 'fade':
				return [ o0, o1 ];
			case 'fade-up':
				return t( 'translate3d(0,' + d + 'px,0)', 'none' );
			case 'rise':
				return [ { opacity: 1, transform: 'translate3d(0,' + d + 'px,0)' }, { opacity: 1, transform: 'none' } ];
			case 'fade-down':
				return t( 'translate3d(0,' + -d + 'px,0)', 'none' );
			case 'fade-left':
				return t( 'translate3d(' + d + 'px,0,0)', 'none' );
			case 'fade-right':
				return t( 'translate3d(' + -d + 'px,0,0)', 'none' );
			case 'zoom-in':
				return t( 'scale(0.6)', 'none' );
			case 'zoom-out':
				return t( 'scale(1.35)', 'none' );
			case 'zoom-in-up':
				return t( 'translate3d(0,' + d + 'px,0) scale(0.8)', 'none' );
			case 'flip-x':
				return t( 'perspective(900px) rotateX(85deg)', 'perspective(900px) rotateX(0deg)' );
			case 'flip-y':
				return t( 'perspective(900px) rotateY(85deg)', 'perspective(900px) rotateY(0deg)' );
			case 'rotate-in':
				return t( 'rotate(-12deg) scale(0.85)', 'none' );
			case 'skew-in':
				return t( 'translate3d(' + -d + 'px,0,0) skewX(-18deg)', 'none' );
			case 'blur-in':
				return [ { opacity: 0, filter: 'blur(14px)', transform: 'scale(1.06)' }, { opacity: 1, filter: 'blur(0)', transform: 'none' } ];
			case 'bounce-in':
				return [
					{ opacity: 0, transform: 'scale(0.3)', offset: 0 },
					{ opacity: 1, transform: 'scale(1.08)', offset: 0.55 },
					{ opacity: 1, transform: 'scale(0.96)', offset: 0.78 },
					{ opacity: 1, transform: 'none', offset: 1 }
				];
			case 'reveal-left':
				return [ { opacity: 1, clipPath: 'inset(0 100% 0 0)' }, { opacity: 1, clipPath: 'inset(0 0 0 0)' } ];
			case 'reveal-right':
				return [ { opacity: 1, clipPath: 'inset(0 0 0 100%)' }, { opacity: 1, clipPath: 'inset(0 0 0 0)' } ];
			case 'reveal-up':
				return [ { opacity: 1, clipPath: 'inset(100% 0 0 0)' }, { opacity: 1, clipPath: 'inset(0 0 0 0)' } ];
			case 'reveal-down':
				return [ { opacity: 1, clipPath: 'inset(0 0 100% 0)' }, { opacity: 1, clipPath: 'inset(0 0 0 0)' } ];
			case 'mask-up':
				return [ { opacity: 1, clipPath: 'inset(100% 0 0 0)', transform: 'translate3d(0,' + Math.round( d * 0.6 ) + 'px,0)' }, { opacity: 1, clipPath: 'inset(0 0 0 0)', transform: 'none' } ];
			case 'blur-fade':
				return [ { opacity: 0, filter: 'blur(5px)' }, { opacity: 1, filter: 'blur(0px)' } ];
			case 'line-up':
				return [ { opacity: 1, transform: 'translate3d(0,100%,0)', clipPath: 'inset(-20% -20% 100% -20%)' }, { opacity: 1, transform: 'none', clipPath: 'inset(-20% -20% -20% -20%)' } ];
			case 'push-left':
				return [ { opacity: 1, transform: 'translate3d(' + d + 'px,0,0)', clipPath: 'inset(0 ' + d + 'px 0 0)' }, { opacity: 1, transform: 'none', clipPath: 'inset(0 0px 0 0)' } ];
			case 'line-grow':
				return [ { opacity: 0, transform: 'translate3d(0,100%,0) scaleY(0)' }, { opacity: 1, transform: 'none' } ];
			case 'drop-in':
				return [ { opacity: 1, transform: 'translate3d(0,' + -d + 'px,0)' }, { opacity: 1, transform: 'none' } ];
			case 'tilt-in':
				return t( 'rotate(' + d + 'deg)', 'rotate(0deg)' );
			case 'tilt-in-ccw':
				return t( 'rotate(' + -d + 'deg)', 'rotate(0deg)' );
			case 'spin-in':
				return [ { opacity: 1, transform: 'scale(0) rotate(360deg)' }, { opacity: 1, transform: 'none' } ];
			case 'blur-stretch':
				return [ { opacity: 0, filter: 'blur(5px)', transform: 'scaleX(1.2)' }, { opacity: 1, filter: 'blur(0px)', transform: 'none' } ];
			case 'flip-stretch':
				return [ { opacity: 0, transform: 'translateX(-20%) scaleX(-0.3)' }, { opacity: 1, transform: 'none' } ];
			case 'stretch-in':
				return t( 'scaleX(0)', 'none' );
			case 'drift-right':
				return [ { opacity: 1, transform: 'translate3d(' + -d + 'px,0,0)' }, { opacity: 1, transform: 'none' } ];
			case 'spin-up':
				return t( 'translate3d(0,' + d + 'px,0) rotate(360deg)', 'none' );
			case 'flip-3d':
				return t( 'rotate3d(1,1,1,120deg)', 'rotate3d(1,1,1,0deg)' );
			case 'tilt-up':
				return [ { opacity: 0, transform: 'translate3d(0,100%,0) rotate(7deg)' }, { opacity: 1, transform: 'none' } ];
			case 'flip-up':
				return [ { opacity: 0, transform: 'translate3d(0,100%,0) scaleY(-0.6)' }, { opacity: 1, transform: 'none' } ];
			case 'rise-grow':
				return [ { opacity: 1, transform: 'translate3d(0,' + d + 'px,0) scale(0.5)' }, { opacity: 1, transform: 'none' } ];
			case 'swoop-in':
				return [ { opacity: 1, transform: 'translate3d(' + -d + 'px,' + Math.round( d * 0.88 ) + 'px,0) rotate(-100deg)' }, { opacity: 1, transform: 'none' } ];
			case 'grow-up':
				return t( 'scaleY(0)', 'none' );
			case 'settle-in':
				return t( 'scale(1.2)', 'none' );
			case 'slide-in-right':
				return [ { opacity: 1, transform: 'translate3d(100%,0,0)' }, { opacity: 1, transform: 'none' } ];
			case 'line-down':
				return [ { opacity: 1, transform: 'translate3d(0,-100%,0)', clipPath: 'inset(100% -20% -20% -20%)' }, { opacity: 1, transform: 'none', clipPath: 'inset(-20% -20% -20% -20%)' } ];
			case 'line-up-half':
				return [ { opacity: 1, transform: 'translate3d(0,50%,0)', clipPath: 'inset(-20% -20% 50% -20%)' }, { opacity: 1, transform: 'none', clipPath: 'inset(-20% -20% -20% -20%)' } ];
			case 'grow-in':
				return t( 'scale(0.9)', 'none' );
			case 'bounce-in-right':
			case 'bounce-in-left':
			case 'bounce-in-down':
			case 'bounce-in-up':
				// animate.css (classic): from Distance away, overshoot 30px at 60%,
				// back 10px at 80%, settle; the easing runs per segment like CSS.
				var bs = 'bounce-in-right' === name || 'bounce-in-up' === name ? 1 : -1;
				var bx = /right|left/.test( name );
				var bt = function ( v ) {
					return bx ? 'translate3d(' + v + 'px,0,0)' : 'translate3d(0,' + v + 'px,0)';
				};
				var bf = [
					{ opacity: 0, transform: bt( bs * d ), offset: 0 },
					{ opacity: 1, transform: bt( -bs * 30 ), offset: 0.6 },
					{ opacity: 1, transform: bt( bs * 10 ), offset: 0.8 },
					{ opacity: 1, transform: bt( 0 ), offset: 1 }
				];
				bf.segmented = true;
				return bf;
			case 'pop-alt':
				return t( 'scale(0)', 'none' );
			case 'typewriter':
				return [ o0, o1 ];
			default:
				return [ o0, o1 ];
		}
	}

	function assign( a, b ) {
		for ( var k in b ) {
			if ( Object.prototype.hasOwnProperty.call( b, k ) ) {
				a[ k ] = b[ k ];
			}
		}
		return a;
	}

	function num( v, d ) {
		var n = parseFloat( v );
		return isFinite( n ) ? n : d;
	}

	/** Layer config read from data-shelfgrid-* attributes (set by PHP render_block). */
	function readCfg( el ) {
		var ds = el.dataset;
		if ( ! ds.shelfgridAnim ) {
			return null;
		}
		return {
			anim: ds.shelfgridAnim,
			delay: num( ds.shelfgridDelay, 0 ),
			duration: num( ds.shelfgridDur, 900 ),
			easing: ds.shelfgridEase || DEFAULT_EASE,
			distance: num( ds.shelfgridDist, 60 ),
			split: ds.shelfgridSplit || '',
			stagger: num( ds.shelfgridStagger, 40 )
		};
	}

	/* ---------------------------------------------------------------- */
	/* Text splitting                                                    */
	/* ---------------------------------------------------------------- */

	function splitNode( node, mode, doc ) {
		var kids = Array.prototype.slice.call( node.childNodes );
		kids.forEach( function ( child ) {
			if ( child.nodeType === 3 ) {
				var text = child.nodeValue;
				if ( ! text.trim() ) {
					return;
				}
				var frag = doc.createDocumentFragment();
				var parts = text.split( /(\s+)/ );
				parts.forEach( function ( part ) {
					if ( part === '' ) {
						return;
					}
					if ( /^\s+$/.test( part ) ) {
						frag.appendChild( doc.createTextNode( part ) );
						return;
					}
					var word = doc.createElement( 'span' );
					word.className = 'shelfgrid-ps-word shelfgrid-d-inline-block';
					if ( mode === 'chars' ) {
						Array.from( part ).forEach( function ( ch ) {
							var c = doc.createElement( 'span' );
							c.className = 'shelfgrid-ps-unit shelfgrid-d-inline-block shelfgrid-ps-char';
							c.textContent = ch;
							word.appendChild( c );
						} );
					} else {
						word.className += ' shelfgrid-ps-unit shelfgrid-d-inline-block';
						word.textContent = part;
					}
					frag.appendChild( word );
				} );
				node.replaceChild( frag, child );
			} else if ( child.nodeType === 1 && ! /^(SCRIPT|STYLE|SVG|IMG|BR|svg)$/.test( child.tagName ) ) {
				splitNode( child, mode, doc );
			}
		} );
	}

	/** Units of a split layer (splits it the first time). */
	function units( el, mode ) {
		if ( mode === 'lines' ) {
			return Array.prototype.slice.call( el.children );
		}
		if ( ! el.__shelfgridSplit ) {
			el.__shelfgridSplit = true;
			splitNode( el, mode === 'chars' ? 'chars' : 'words', el.ownerDocument );
		}
		return Array.prototype.slice.call( el.querySelectorAll( '.shelfgrid-ps-unit' ) );
	}

	/* ---------------------------------------------------------------- */
	/* Playing                                                           */
	/* ---------------------------------------------------------------- */

	function track( el, anim ) {
		( el.__shelfgridAnims || ( el.__shelfgridAnims = [] ) ).push( anim );
		return anim;
	}

	/**
	 * Animate one element. With a split mode the element shows at once and its
	 * words / letters / children animate one after another.
	 *
	 * @param {Element} el
	 * @param {Object}  cfg
	 * @param {Object}  [opts] { noSplit: true } (editor: never touch React DOM)
	 */
	function animate( el, cfg, opts ) {
		if ( ! el || ! el.animate || ! cfg || ! cfg.anim ) {
			return;
		}
		opts = opts || {};
		cancel( el );
		var timing = {
			duration: Math.max( 0, cfg.duration ),
			delay: Math.max( 0, cfg.delay ),
			easing: cfg.easing || DEFAULT_EASE,
			fill: 'both'
		};
		var frames = keyframes( cfg.anim, cfg.distance );
		if ( frames.segmented ) {
			// CSS keyframe timing: the easing applies to each segment, not the whole run.
			frames.forEach( function ( f ) {
				f.easing = timing.easing;
			} );
			timing.easing = 'linear';
		}
		var split = cfg.anim === 'typewriter' ? 'chars' : cfg.split;

		if ( split && ! opts.noSplit ) {
			var list = units( el, split );
			if ( list.length ) {
				track( el, el.animate( [ { opacity: 1 }, { opacity: 1 } ], { duration: 1, fill: 'both' } ) );
				var stagger = Math.max( 0, cfg.stagger );
				var unitFrames = cfg.anim === 'typewriter' ? [ { opacity: 0 }, { opacity: 1 } ] : frames;
				// wordlines: words that share a text line share a delay step.
				var lineOf = null;
				if ( split === 'wordlines' ) {
					var tops = [];
					lineOf = list.map( function ( u ) {
						var top = Math.round( u.offsetTop );
						var k = tops.indexOf( top );
						if ( k < 0 ) {
							tops.push( top );
							k = tops.length - 1;
						}
						return k;
					} );
				}
				list.forEach( function ( u, i ) {
					// pop-alt: even units grow from 0, odd units shrink from 2 (GSAP hero "scale: i % 2 ? 2 : 0").
					var f = cfg.anim === 'pop-alt' ? [ { opacity: 0, transform: i % 2 ? 'scale(2)' : 'scale(0)' }, { opacity: 1, transform: 'none' } ] : unitFrames;
					track(
						el,
						u.animate( f, {
							duration: cfg.anim === 'typewriter' ? 1 : timing.duration,
							delay: timing.delay + ( lineOf ? lineOf[ i ] : i ) * stagger,
							easing: timing.easing,
							fill: 'both'
						} )
					);
				} );
				return;
			}
		}
		track( el, el.animate( frames, timing ) );
	}

	function cancel( el ) {
		( el.__shelfgridAnims || [] ).forEach( function ( a ) {
			try {
				a.cancel();
			} catch ( e ) {} // eslint-disable-line no-empty
		} );
		el.__shelfgridAnims = [];
	}

	/** Direct children of a slide that are layers (not the decoration). */
	function slideChildren( slide ) {
		return Array.prototype.filter.call( slide.children, function ( c ) {
			return ! DECOR.test( c.className || '' ) && c.tagName !== 'STYLE' && c.tagName !== 'SCRIPT';
		} );
	}

	/**
	 * Layers of a slide in play order: explicit layers (data-shelfgrid-anim,
	 * any depth) plus, when the slider auto-animates, every direct child that
	 * has no animation of its own (delays start + i * step).
	 */
	function collect( slide, auto ) {
		var out = [];
		var seen = [];
		Array.prototype.forEach.call( slide.querySelectorAll( '[data-shelfgrid-anim]' ), function ( el ) {
			// Skip layers that belong to a slider nested inside this slide.
			var owner = el.parentElement && el.parentElement.closest( '.shelfgrid-prime-slide' );
			if ( owner && owner !== slide ) {
				return;
			}
			var cfg = readCfg( el );
			if ( cfg ) {
				out.push( { el: el, cfg: cfg } );
				seen.push( el );
			}
		} );
		if ( auto && auto.anim ) {
			var i = 0;
			slideChildren( slide ).forEach( function ( el ) {
				if ( seen.indexOf( el ) !== -1 || el.querySelector( '[data-shelfgrid-anim]' ) ) {
					return;
				}
				out.push( {
					el: el,
					cfg: {
						anim: auto.anim,
						delay: auto.start + i * auto.step,
						duration: auto.duration,
						easing: DEFAULT_EASE,
						distance: 60,
						split: '',
						stagger: 0
					}
				} );
				i++;
			} );
		}
		return out;
	}

	function play( slide, auto, opts ) {
		if ( ! slide ) {
			return;
		}
		var layers = collect( slide, auto );
		if ( reducedMotion() ) {
			layers.forEach( function ( l ) {
				cancel( l.el );
				track( l.el, l.el.animate ? l.el.animate( [ { opacity: 1 }, { opacity: 1 } ], { duration: 1, fill: 'both' } ) : null );
			} );
			return;
		}
		layers.forEach( function ( l ) {
			animate( l.el, l.cfg, opts );
		} );
	}

	function reset( slide, auto ) {
		if ( ! slide ) {
			return;
		}
		collect( slide, auto ).forEach( function ( l ) {
			cancel( l.el );
		} );
	}

	win.ShelfGridPSLayers = {
		keyframes: keyframes,
		readCfg: readCfg,
		collect: collect,
		animate: animate,
		cancel: cancel,
		play: play,
		reset: reset,
		DEFAULT_EASE: DEFAULT_EASE
	};
} )( window );
