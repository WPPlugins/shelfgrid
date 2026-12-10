/**
 * ShelfGrid ShelfGrid Slider — frontend. Mounts Splide on every .shelfgrid-ps-splide and
 * plays each slide's layers (layers.js) when it becomes active.
 */
( function ( win, doc ) {
	'use strict';

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function parse( json ) {
		try {
			return JSON.parse( json || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function slideOf( slideObj ) {
		return slideObj && slideObj.slide ? slideObj.slide.querySelector( ':scope > .shelfgrid-prime-slide' ) : null;
	}

	var EASE_IN = 'cubic-bezier(0.22, 1, 0.36, 1)'; // easeOutQuint
	var EASE_OUT = 'cubic-bezier(0.25, 0.46, 0.45, 0.94)'; // easeOutQuad

	function reducedMotion() {
		return !! ( win.matchMedia && win.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	/**
	 * Zoom effect: "out" before a slide change, "in" after it.
	 *  frame: a border closes in around the slide (Astoria) and opens again.
	 *  scale: the whole track shrinks over the backdrop colour and grows back.
	 */
	function createZoom( root, effect ) {
		var frame = root.querySelector( '.shelfgrid-ps-frame' );
		var track = root.querySelector( '.splide__track' );
		var current = null;

		function run( out ) {
			if ( ! effect || reducedMotion() ) {
				return Promise.resolve();
			}
			var opts = { duration: effect.duration, easing: out ? EASE_IN : EASE_OUT, fill: 'forwards' };
			var anim;
			if ( effect.type === 'frame' && frame && frame.animate ) {
				var px = Math.round( root.offsetWidth * ( effect.size / 100 ) );
				var from = getComputedStyle( frame ).borderTopWidth;
				anim = frame.animate( [ { borderWidth: from }, { borderWidth: ( out ? px : 0 ) + 'px' } ], opts );
			} else if ( effect.type === 'scale' && track && track.animate ) {
				var s = Math.min( 0.99, Math.max( 0.5, effect.scale || 0.86 ) );
				var t0 = getComputedStyle( track ).transform;
				anim = track.animate( [ { transform: t0 === 'none' ? 'scale(1)' : t0 }, { transform: out ? 'scale(' + s + ')' : 'scale(1)' } ], opts );
			}
			if ( ! anim ) {
				return Promise.resolve();
			}
			if ( current && current !== anim ) {
				current.commitStyles && current.commitStyles();
				current.cancel();
			}
			current = anim;
			return anim.finished.then( function () {}, function () {} );
		}

		return {
			out: function () { return run( true ); },
			in: function () { return run( false ); },
			pulse: function () { return run( true ).then( function () { return run( false ); } ); }
		};
	}

	/**
	 * Splide transition component for slide / loop sliders: the stock slide
	 * transition (list transform + transitionend) wrapped in zoom out / zoom in.
	 */
	function zoomTransition( zoom ) {
		return function ( Splide, Components, options ) {
			var Move = Components.Move;
			var list = Components.Elements.list;
			var endCallback = null;

			function transition( value ) {
				list.style.transition = value;
			}

			function mount() {
				list.addEventListener( 'transitionend', function ( e ) {
					if ( e.target === list && endCallback ) {
						var cb = endCallback;
						endCallback = null;
						transition( '' );
						cb();
					}
				} );
			}

			function start( index, done ) {
				var dragged = Components.Drag && Components.Drag.isDragging && Components.Drag.isDragging();
				var before = dragged ? Promise.resolve() : zoom.out();
				before.then( function () {
					var destination = Move.toPosition( index, true );
					var finish = function () {
						done();
						zoom.in();
					};
					if ( Math.abs( destination - Move.getPosition() ) >= 1 && options.speed >= 1 ) {
						transition( 'transform ' + options.speed + 'ms ' + options.easing );
						Move.translate( destination, true );
						endCallback = finish;
					} else {
						Move.jump( index );
						finish();
					}
				} );
			}

			function cancel() {
				transition( '' );
			}

			return { mount: mount, start: start, cancel: cancel };
		};
	}

	/**
	 * Panorama: slides bent around the inside of a cylinder. Every frame while
	 * the list moves (transition or drag), each slide gets
	 *   d = distance from the centre in slide widths (positive = left)
	 *   m = 1 - cos(d · a/180 · π)
	 *   x = d · w/3 · m,  z = w/2 / sin(a/2) · m - depth,  rotateY = d · a
	 * so the centre slide sits back and the edges swing towards the viewer.
	 */
	function panorama( root, splide, cfg ) {
		var track = root.querySelector( '.splide__track' );
		var list = root.querySelector( '.splide__list' );
		var raf = 0;
		var until = 0;

		function curve() {
			var w = win.innerWidth;
			var bp = cfg.bp || {};
			if ( bp.mobile && w <= bp.mobile ) {
				return cfg.rotate.mobile;
			}
			if ( bp.tablet && w <= bp.tablet ) {
				return cfg.rotate.tablet;
			}
			return cfg.rotate.desktop;
		}

		function apply() {
			var a = Math.max( 1, curve() );
			var r = ( a * Math.PI ) / 360;
			var n = a / 180;
			var tr = track.getBoundingClientRect();
			var lr = list.getBoundingClientRect();
			var cx = tr.left + tr.width / 2;
			// Slides past this distance are hidden: further out the curve would put
			// them behind the camera, where they project as huge inverted shapes.
			var reach = ( splide.options.perPage || 1 ) / 2 + 1.5;
			// Absolute values, as the ShelfGrid Slider Panorama demo uses them (1200 / 150).
			var depth = isFinite( cfg.depth ) ? cfg.depth : 150;
			track.style.perspective = ( cfg.perspective || 1200 ) + 'px';
			splide.Components.Slides.forEach( function ( S ) {
				// Measure the Splide item (never transformed, so Splide's own maths stay
				// right) and bend the slide element inside it.
				var item = S.slide;
				var el = item.firstElementChild;
				if ( ! el ) {
					return;
				}
				var sw = item.offsetWidth || 1;
				var d = ( cx - ( lr.left + item.offsetLeft + sw / 2 ) ) / sw;
				if ( Math.abs( d ) > reach ) {
					el.style.visibility = 'hidden';
					el.style.transform = '';
					return;
				}
				el.style.visibility = '';
				var m = 1 - Math.cos( d * n * Math.PI );
				var x = d * ( sw / 3 ) * m;
				var z = ( 0.5 * sw / Math.sin( r ) ) * m - depth;
				el.style.transform = 'translateX(' + x.toFixed( 2 ) + 'px) translateZ(' + z.toFixed( 2 ) + 'px) rotateY(' + ( d * a ).toFixed( 3 ) + 'deg)';
			} );
		}

		function loop() {
			apply();
			if ( performance.now() < until ) {
				raf = win.requestAnimationFrame( loop );
			} else {
				raf = 0;
			}
		}

		function run( ms ) {
			until = Math.max( until, performance.now() + ms );
			if ( ! raf ) {
				raf = win.requestAnimationFrame( loop );
			}
		}

		splide.on( 'resized refresh updated moved shelfgrid:synced', apply );
		splide.on( 'move', function () {
			run( ( splide.options.speed || 600 ) + 120 );
		} );
		splide.on( 'drag dragging dragged', function () {
			run( 400 );
		} );
		win.addEventListener( 'resize', apply );
	}

	/**
	 * Coverflow (Omatic): as a slide moves away from the centre its background
	 * (and overlay) tilts and sinks back; the text layers stay flat.
	 *   d = distance from the centre in slide widths (positive = left)
	 *   rotateY = d · tilt, translateZ = -|d| · depth
	 */
	/**
	 * Cards (Swiper "cards" effect): every slide sits in one stack; slide i
	 * at distance p from the active one is pushed (offset - 0.75|p|)·p % to
	 * the side, turned p·rotate deg and depth·|p| px back. Later slides peek
	 * to the right, earlier ones to the left; the front card is on top.
	 */
	function cards( root, splide, cfg ) {
		root.classList.add( 'shelfgrid-ps--cards-on' );
		var speed = splide.options.speed || 500;
		var easing = splide.options.easing || 'ease';
		if ( cfg.style === 'fan' ) {
			return fan( root, splide, cfg, speed, easing );
		}
		function apply( index ) {
			var n = splide.length;
			splide.Components.Slides.forEach( function ( S ) {
				if ( S.isClone ) {
					return;
				}
				var item = S.slide;
				var card = item.firstElementChild;
				if ( ! card ) {
					return;
				}
				var p = S.index - index;
				var a = Math.abs( p );
				// Swiper cards: translate (perSlideOffset + 2 - 0.75|p|)·p % (measured 9.25 / 17 / 23.25 % for offset 8).
				var x = ( cfg.offset + 2 - a * 0.75 ) * p;
				card.style.transition = 'transform ' + speed + 'ms ' + easing;
				card.style.transform = a > 4 ? 'translate3d(0,0,' + ( -cfg.depth * 5 ) + 'px)' : 'translate3d(' + x.toFixed( 2 ) + '%,0,' + ( -cfg.depth * a ) + 'px) rotateZ(' + ( p * cfg.rotate ).toFixed( 2 ) + 'deg)';
				item.style.zIndex = String( n - a );
				var sh = card.querySelector( ':scope > .shelfgrid-ps-cards-shadow' );
				if ( ! sh ) {
					sh = doc.createElement( 'span' );
					sh.className = 'shelfgrid-ps-cards-shadow';
					sh.style.background = 'rgba(0,0,0,' + cfg.shadow + ')';
					card.appendChild( sh );
				}
				sh.style.transition = 'opacity ' + speed + 'ms ' + easing;
				sh.style.opacity = String( Math.min( a, 1 ) );
				item.classList.toggle( 'is-card-hidden', a > 4 );
			} );
		}
		splide.on( 'mounted', function () {
			apply( splide.index );
		} );
		splide.on( 'move', function ( index ) {
			apply( index );
		} );
	}

	/**
	 * Fade in boxes (Slider Revolution "random boxes"): the incoming slide shows
	 * at once with its background hidden; a rows × cols grid of tiles, each a
	 * window onto that background, fades in from a slight zoom in random order
	 * over the outgoing slide, which stays underneath until the last tile lands.
	 */
	function boxes( root, splide, cfg ) {
		root.classList.add( 'shelfgrid-ps--boxes-on' );
		var finish = null;
		var spread = splide.options.speed || 1000;
		var easing = splide.options.easing || 'ease';
		splide.on( 'move', function ( index, prev ) {
			if ( finish ) {
				finish();
			}
			var inS = splide.Components.Slides.getAt( index );
			var outS = splide.Components.Slides.getAt( prev );
			if ( ! inS || ! outS || index === prev || reducedMotion() ) {
				return;
			}
			var inLi = inS.slide;
			var outLi = outS.slide;
			var bg = inLi.querySelector( '.shelfgrid-prime-slide > .shelfgrid-ps-bg' );
			if ( ! bg ) {
				return;
			}
			var cs = getComputedStyle( bg );
			var W = bg.offsetWidth;
			var H = bg.offsetHeight;
			var grid = doc.createElement( 'div' );
			grid.className = 'shelfgrid-ps-boxes';
			grid.setAttribute( 'aria-hidden', 'true' );
			var n = cfg.rows * cfg.cols;
			var order = [];
			for ( var k = 0; k < n; k++ ) {
				order.push( k );
			}
			for ( var j = n - 1; j > 0; j-- ) {
				var q = Math.floor( Math.random() * ( j + 1 ) );
				var tmp = order[ j ];
				order[ j ] = order[ q ];
				order[ q ] = tmp;
			}
			var anims = [];
			for ( var r = 0; r < cfg.rows; r++ ) {
				for ( var c = 0; c < cfg.cols; c++ ) {
					var x = Math.floor( c * W / cfg.cols );
					var y = Math.floor( r * H / cfg.rows );
					var w = Math.ceil( ( c + 1 ) * W / cfg.cols ) - x;
					var h = Math.ceil( ( r + 1 ) * H / cfg.rows ) - y;
					var tile = doc.createElement( 'div' );
					tile.style.cssText = 'left:' + x + 'px;top:' + y + 'px;width:' + w + 'px;height:' + h + 'px';
					var img = doc.createElement( 'div' );
					img.style.cssText = 'left:' + -x + 'px;top:' + -y + 'px;width:' + W + 'px;height:' + H + 'px;background-color:' + cs.backgroundColor + ';background-image:' + cs.backgroundImage + ';background-size:' + cs.backgroundSize + ';background-position:' + cs.backgroundPosition + ';background-repeat:' + cs.backgroundRepeat + ';transform-origin:' + ( x + w / 2 ) + 'px ' + ( y + h / 2 ) + 'px';
					tile.appendChild( img );
					grid.appendChild( tile );
					var step = n > 1 ? order[ r * cfg.cols + c ] / ( n - 1 ) : 0;
					anims.push( img.animate(
						[ { opacity: 0, transform: 'scale(' + cfg.scale + ')' }, { opacity: 1, transform: 'none' } ],
						{ duration: cfg.time, delay: step * spread, easing: easing, fill: 'both' }
					) );
				}
			}
			bg.parentNode.insertBefore( grid, bg.nextSibling );
			bg.style.visibility = 'hidden';
			outLi.classList.add( 'is-boxes-under' );
			// Clean up when the tiles have really finished (a throttled tab can run
			// late); the timer is only a safety net.
			var timer = setTimeout( done, spread + cfg.time + 1500 );
			if ( win.Promise ) {
				Promise.all( anims.map( function ( a ) {
					return a.finished;
				} ) ).then( done, function () {} );
			}
			function done() {
				if ( finish !== done ) {
					return;
				}
				clearTimeout( timer );
				anims.forEach( function ( a ) {
					a.cancel();
				} );
				if ( grid.parentNode ) {
					grid.parentNode.removeChild( grid );
				}
				bg.style.visibility = '';
				outLi.classList.remove( 'is-boxes-under' );
				finish = null;
			}
			finish = done;
		} );
	}

	/**
	 * Fan (Swiper "creative" arc, loop): card at wrapped distance p sits at
	 * translate(spread·p %, lift·|p| %, −depth·|p| px) rotateX(tilt·|p|)
	 * rotateZ(turn·p) from its bottom centre. A ghost copy of every slide
	 * covers the other end of the arc, so a few slides still fill both sides.
	 * Cards that jump across the loop move without a transition.
	 */
	function fan( root, splide, cfg, speed, easing ) {
		root.classList.add( 'shelfgrid-ps--fan-on' );
		var list = root.querySelector( '.splide__list' );
		var items = [];
		function build() {
		splide.Components.Slides.forEach( function ( S ) {
			if ( S.isClone ) {
				return;
			}
			var ghost = S.slide.cloneNode( true );
			ghost.classList.remove( 'is-active', 'is-visible', 'is-prev', 'is-next' );
			ghost.classList.add( 'shelfgrid-ps-fan-ghost' );
			ghost.removeAttribute( 'id' );
			ghost.setAttribute( 'aria-hidden', 'true' );
			Array.prototype.forEach.call( ghost.querySelectorAll( 'a, button' ), function ( el ) {
				el.setAttribute( 'tabindex', '-1' );
			} );
			list.appendChild( ghost );
			items.push( { index: S.index, el: S.slide, p: null }, { index: S.index, el: ghost, ghost: true, p: null } );
		} );
		items.forEach( function ( it ) {
			it.el.addEventListener( 'click', function ( e ) {
				if ( it.el.classList.contains( 'is-active' ) && ! it.ghost ) {
					return;
				}
				e.preventDefault();
				splide.go( it.index );
			} );
		} );
		}
		function place( it, p ) {
			var card = it.el.firstElementChild;
			if ( ! card ) {
				return;
			}
			var a = Math.abs( p );
			var jump = it.p !== null && Math.abs( p - it.p ) > splide.length / 2;
			card.style.transition = jump ? 'none' : 'transform ' + speed + 'ms ' + easing;
			card.style.transform = 'translate3d(' + ( cfg.spread * p ).toFixed( 2 ) + '%,' + ( cfg.lift * a ).toFixed( 2 ) + '%,' + ( -cfg.depth * a ) + 'px) rotateX(' + ( cfg.tilt * a ) + 'deg) rotateZ(' + ( cfg.turn * p ) + 'deg)';
			it.el.style.zIndex = String( 50 - Math.round( a * 2 ) );
			it.el.classList.toggle( 'is-card-hidden', a > cfg.side );
			it.p = p;
		}
		function apply( index ) {
			var n = splide.length;
			// Each slide owns two arc positions, a (<= 0) and a + n (> 0). The real card
			// and its ghost take whichever keeps them closest to where they were, so the
			// only jumps happen between hidden positions at the far ends.
			for ( var k = 0; k < items.length; k += 2 ) {
				var real = items[ k ], ghost = items[ k + 1 ];
				var d = ( ( real.index - index ) % n + n ) % n;
				var a = 0 === d ? 0 : d - n, b = a + n;
				// The more central position goes to whichever copy is nearer to it.
				var c = Math.abs( b ) < Math.abs( a ) ? b : a, o = c === a ? b : a;
				var realTakesC = null === real.p || Math.abs( real.p - c ) <= Math.abs( ghost.p - c );
				place( real, realTakesC ? c : o );
				place( ghost, realTakesC ? o : c );
			}
		}
		splide.on( 'mounted', function () {
			build();
			apply( splide.index );
		} );
		splide.on( 'move', function ( index ) {
			apply( index );
		} );
	}

	function coverflow( root, splide, cfg ) {
		var track = root.querySelector( '.splide__track' );
		var list = root.querySelector( '.splide__list' );
		var raf = 0;
		var until = 0;

		function apply() {
			var tr = track.getBoundingClientRect();
			var lr = list.getBoundingClientRect();
			var cx = tr.left + tr.width / 2;
			splide.Components.Slides.forEach( function ( S ) {
				var item = S.slide;
				var slide = item.firstElementChild;
				if ( ! slide ) {
					return;
				}
				var sw = item.offsetWidth || 1;
				var d = ( cx - ( lr.left + item.offsetLeft + sw / 2 ) ) / sw;
				// Background-only mode flattens far slides; whole-slide mode keeps
				// turning them like Swiper (rotate · d, depth · |d|).
				var far = cfg.whole ? Math.abs( d ) > 8 : Math.abs( d ) > 2;
				var tf = far ? '' : 'translateZ(' + ( -Math.abs( d ) * cfg.depth ).toFixed( 1 ) + 'px) rotateY(' + ( d * cfg.rotate ).toFixed( 2 ) + 'deg)';
				if ( cfg.whole ) {
					slide.classList.add( 'shelfgrid-ps-cf-whole' );
					slide.style.transform = tf;
					item.style.zIndex = String( -Math.abs( Math.round( d ) ) + 10 );
				} else {
					Array.prototype.forEach.call( slide.querySelectorAll( ':scope > .shelfgrid-ps-bg, :scope > .shelfgrid-ps-overlay' ), function ( el ) {
						el.style.transform = tf;
					} );
				}
				if ( cfg.shadows ) {
					var host = slide.querySelector( ':scope > .shelfgrid-ps-bg' ) || slide;
					var l = host.querySelector( ':scope > .shelfgrid-ps-cf-shadow--l' );
					var r = host.querySelector( ':scope > .shelfgrid-ps-cf-shadow--r' );
					if ( ! l ) {
						l = doc.createElement( 'span' );
						l.className = 'shelfgrid-ps-cf-shadow shelfgrid-ps-cf-shadow--l';
						r = doc.createElement( 'span' );
						r.className = 'shelfgrid-ps-cf-shadow shelfgrid-ps-cf-shadow--r';
						host.appendChild( l );
						host.appendChild( r );
					}
					l.style.opacity = far ? '' : Math.max( 0, d ).toFixed( 3 );
					r.style.opacity = far ? '' : Math.max( 0, -d ).toFixed( 3 );
				}
			} );
		}

		function loop() {
			apply();
			raf = performance.now() < until ? win.requestAnimationFrame( loop ) : 0;
		}

		function run( ms ) {
			until = Math.max( until, performance.now() + ms );
			if ( ! raf ) {
				raf = win.requestAnimationFrame( loop );
			}
		}

		splide.on( 'mounted resized refresh updated moved shelfgrid:synced', apply );
		splide.on( 'move', function () {
			run( ( splide.options.speed || 600 ) + 120 );
		} );
		splide.on( 'drag dragging dragged', function () {
			run( 400 );
		} );
	}

	function mount( root ) {
		if ( root.__shelfgridps || ! win.Splide ) {
			return;
		}
		root.__shelfgridps = true;

		var run = parse( root.getAttribute( 'data-shelfgrid-ps' ) );
		var Layers = win.ShelfGridPSLayers;
		var fixedLayer = hoistFixed( root );
		var splide = new win.Splide( root );
		var isFade = splide.options.type === 'fade';
		if ( run.panorama && ! isFade ) {
			panorama( root, splide, run.panorama );
		}
		if ( run.boxes && isFade ) {
			boxes( root, splide, run.boxes );
		}
		if ( run.cards ) {
			cards( root, splide, run.cards );
		}
		if ( run.coverflow && ! isFade ) {
			coverflow( root, splide, run.coverflow );
		}
		if ( run.drift ) {
			root.classList.add( 'shelfgrid-ps--drift' );
			Array.prototype.forEach.call( root.querySelectorAll( '.shelfgrid-prime-slide > .shelfgrid-ps-bg' ), function ( bg ) {
				bg.setAttribute( 'data-shelfgrid-magnet', String( run.drift ) );
			} );
		}
		var zoom = run.effect ? createZoom( root, run.effect ) : null;
		// Layers wait for the zoom-out, so text enters with the slide.
		var layerWait = zoom && ! isFade && ! reducedMotion() ? run.effect.duration : 0;
		var mounted = false;
		var played = [];
		var fraction = root.querySelector( '.shelfgrid-ps-fraction__current' );
		var bar = root.querySelector( '.shelfgrid-ps-progress__bar' );

		/** Every slide element (real + clones) that shows slide `index`. */
		function slidesFor( index ) {
			var out = [];
			splide.Components.Slides.forEach( function ( s ) {
				var real = s.isClone ? s.slideIndex : s.index;
				if ( real === index ) {
					var el = slideOf( s );
					if ( el ) {
						out.push( el );
					}
				}
			} );
			return out;
		}

		function playIndex( index ) {
			if ( ! Layers ) {
				return;
			}
			if ( ! run.replay && played.indexOf( index ) !== -1 ) {
				return;
			}
			played.push( index );
			var go = function () {
				if ( mounted && splide.index !== index ) {
					return; // moved on during the wait.
				}
				slidesFor( index ).forEach( function ( el ) {
					Layers.play( el, run.auto );
				} );
			};
			if ( mounted && layerWait ) {
				// Keep the incoming layers hidden through the zoom-out.
				slidesFor( index ).forEach( function ( el ) {
					Layers.reset( el, run.auto );
				} );
				setTimeout( go, layerWait );
			} else {
				go();
			}
		}

		function resetIndex( index ) {
			if ( ! Layers || ! run.replay ) {
				return;
			}
			// Keep the outgoing layers on screen until the transition is over, so a
			// fade never shows an empty background; skip if the slide came back.
			setTimeout( function () {
				if ( splide.index === index ) {
					return;
				}
				slidesFor( index ).forEach( function ( el ) {
					Layers.reset( el, run.auto );
				} );
			}, ( splide.options.speed || 600 ) + layerWait + 50 );
		}

		// Several slides per view: layers follow visibility, unless the slider shows
		// content on the active slide only (Inactive Slides setting, Fiestar).
		var multi = function () {
			return ( splide.options.perPage || 1 ) > 1 && ! run.activeOnly;
		};

		// One slide per view: layers follow the active slide.
		splide.on( 'active', function ( s ) {
			if ( ! multi() ) {
				playIndex( s.isClone ? s.slideIndex : s.index );
			}
		} );
		splide.on( 'inactive', function ( s ) {
			if ( ! multi() ) {
				resetIndex( s.isClone ? s.slideIndex : s.index );
			}
		} );
		// Carousels: layers follow visibility.
		splide.on( 'visible', function ( s ) {
			if ( multi() ) {
				var el = slideOf( s );
				if ( el && Layers ) {
					Layers.play( el, run.auto );
				}
			}
		} );
		splide.on( 'hidden', function ( s ) {
			// Panorama shows half-visible cards at the edges: keep their layers.
			if ( multi() && run.replay && ! run.panorama ) {
				var el = slideOf( s );
				if ( el && Layers ) {
					Layers.reset( el, run.auto );
				}
			}
		} );

		// Numbers pagination: the buttons get 01, 02 …
		splide.on( 'pagination:mounted', function ( data ) {
			if ( run.pagination !== 'numbers' ) {
				return;
			}
			data.items.forEach( function ( item ) {
				item.button.textContent = pad( item.page + 1 );
			} );
		} );

		splide.on( 'mounted move', function ( newIndex ) {
			if ( fraction ) {
				var i = typeof newIndex === 'number' ? newIndex : splide.index;
				fraction.textContent = pad( i + 1 );
			}
		} );

		if ( bar ) {
			splide.on( 'autoplay:playing', function ( rate ) {
				bar.style.width = ( rate * 100 ).toFixed( 2 ) + '%';
			} );
		}

		// Fade sliders can't hold the change back: the zoom plays as a pulse.
		if ( zoom && isFade ) {
			splide.on( 'move', function () {
				zoom.pulse();
			} );
		}

		if ( run.inner && ! isFade ) {
			innerParallax( root, splide, run.inner );
		}
		if ( run.scrollPlx ) {
			scrollParallax( root, run.scrollPlx );
		}

		// Background parallax: the incoming background drifts in from the travel
		// direction (CSS `translate`, so it stacks with a Ken Burns transform).
		if ( run.parallax && ! isFade ) {
			splide.on( 'move', function ( newIndex, prevIndex, destIndex ) {
				if ( reducedMotion() ) {
					return;
				}
				var dir = destIndex > prevIndex ? 1 : -1;
				var opts = splide.options;
				if ( opts.direction === 'rtl' ) {
					dir = -dir;
				}
				var axis = opts.direction === 'ttb' ? 'Y' : 'X';
				var from = axis === 'X' ? dir * run.parallax + 'px 0' : '0 ' + dir * run.parallax + 'px';
				slidesFor( newIndex ).forEach( function ( el ) {
					var bg = el.querySelector( ':scope > .shelfgrid-ps-bg' );
					if ( bg && bg.animate ) {
						bg.animate( [ { translate: from }, { translate: '0 0' } ], {
							duration: ( opts.speed || 600 ) * 4,
							delay: layerWait,
							easing: EASE_IN,
							fill: 'backwards'
						} );
					}
				} );
			} );
		}

		// Loop sliders: the list position Splide measures while mounting can be off
		// by whole sets of clones (the post CSS that sizes slides may land after
		// the script). Re-sync to the current slide on the next frame, then let
		// Splide re-check which slides are visible.
		if ( splide.options.type === 'loop' ) {
			splide.on( 'mounted', function () {
				win.requestAnimationFrame( function () {
					var M = splide.Components.Move;
					if ( Math.abs( M.getPosition() - M.toPosition( splide.index, true ) ) >= 1 ) {
						M.jump( splide.index );
						if ( splide.Components.Slides.update ) {
							splide.Components.Slides.update();
						}
					}
					splide.emit( 'shelfgrid:synced' );
				} );
			} );
		}

		splide.on( 'mounted', function () {
			root.classList.add( 'shelfgrid-ps-ready' );
			// Splide fires 'active' for the first slide during mount, before our
			// listener could act on clones; make sure the first slide plays.
			playIndex( splide.index );
			// Panorama: every card (clones too) animates in once; edge cards stay labelled.
			if ( run.panorama && Layers ) {
				splide.Components.Slides.forEach( function ( S ) {
					var el = slideOf( S );
					if ( el ) {
						Layers.play( el, run.auto );
					}
				} );
			}
			// Fixed layers animate in once, with the first slide.
			if ( fixedLayer && Layers ) {
				Layers.play( fixedLayer, null );
			}
			mounted = true;
		} );

		if ( zoom && ! isFade ) {
			splide.mount( {}, zoomTransition( zoom ) );
		} else {
			splide.mount();
		}
		root.__shelfgridSplide = splide;
	}

	/* ---------------------------------------------------------------- */
	/* Fixed over slider: Advanced › Position › Fixed Over Slider        */
	/* ---------------------------------------------------------------- */

	/**
	 * Scroll parallax (Pile): as the page scrolls, every slide background is
	 * pushed back by `k` of the slider's offset from the top of the viewport,
	 * so the picture moves slower than the page. Runs on scroll / resize only.
	 */
	function scrollParallax( root, k ) {
		var ticking = false;
		root.classList.add( 'shelfgrid-ps--scroll-plx' );
		function update() {
			ticking = false;
			if ( reducedMotion() ) {
				root.style.setProperty( '--shelfgrid-ps-sp', '0px' );
				return;
			}
			var r = root.getBoundingClientRect();
			if ( r.bottom < -50 || r.top > win.innerHeight + 50 ) {
				return;
			}
			var off = Math.max( -r.height, Math.min( r.height, -r.top ) ) * k;
			root.style.setProperty( '--shelfgrid-ps-sp', off.toFixed( 1 ) + 'px' );
		}
		function request() {
			if ( ! ticking ) {
				ticking = true;
				win.requestAnimationFrame( update );
			}
		}
		win.addEventListener( 'scroll', request, { passive: true } );
		win.addEventListener( 'resize', request );
		update();
	}

	/**
	 * Inner parallax (Archin): while a slide travels, its background is pulled
	 * back by `k` of the distance (so it moves slower than the slide), and any
	 * layer with Advanced › Position › Parallax Shift moves by -progress × shift
	 * (Swiper's data-swiper-parallax maths: negative = faster). Runs only while
	 * the slider moves or is dragged.
	 */
	function innerParallax( root, splide, k ) {
		var track = root.querySelector( '.splide__track' );
		var ttb = splide.options.direction === 'ttb';
		var rtl = splide.options.direction === 'rtl';
		var items = [];
		var raf = 0;
		var until = 0;

		function collect() {
			items = [];
			Array.prototype.forEach.call( track.querySelectorAll( '.splide__slide' ), function ( li ) {
				var slide = li.querySelector( '.shelfgrid-prime-slide' );
				if ( ! slide ) {
					return;
				}
				var shifts = [];
				Array.prototype.forEach.call( slide.querySelectorAll( '*' ), function ( el ) {
					var v = parseFloat( getComputedStyle( el ).getPropertyValue( '--shelfgrid-ps-shift' ) );
					var pv = el.parentElement ? parseFloat( getComputedStyle( el.parentElement ).getPropertyValue( '--shelfgrid-ps-shift' ) ) : NaN;
					if ( v && v !== pv ) {
						el.classList.add( 'shelfgrid-ps-has-shift' );
						shifts.push( { el: el, v: v } );
					}
				} );
				items.push( { li: li, bg: slide.querySelector( ':scope > .shelfgrid-ps-bg' ), shifts: shifts } );
			} );
		}

		function frame() {
			var tr = track.getBoundingClientRect();
			var size = ttb ? tr.height : tr.width;
			if ( ! size ) {
				return;
			}
			items.forEach( function ( it ) {
				var r = it.li.getBoundingClientRect();
				var off = ttb ? r.top - tr.top : r.left - tr.left;
				var p = off / size;
				if ( rtl ) {
					p = -p;
				}
				if ( Math.abs( p ) > 1.5 ) {
					return;
				}
				var o = reducedMotion() ? 0 : off;
				if ( it.bg ) {
					it.bg.style.translate = ttb ? '0 ' + -o * k + 'px' : -o * k + 'px 0';
				}
				it.shifts.forEach( function ( s ) {
					var d = reducedMotion() ? 0 : ( -p * s.v ) + 'px';
					s.el.style.setProperty( ttb ? '--shelfgrid-ps-sy' : '--shelfgrid-ps-sx', d === 0 ? '0px' : d );
				} );
			} );
		}

		function loop() {
			frame();
			if ( performance.now() < until ) {
				raf = win.requestAnimationFrame( loop );
			} else {
				raf = 0;
			}
		}

		function run( ms ) {
			until = Math.max( until, performance.now() + ms );
			if ( ! raf ) {
				raf = win.requestAnimationFrame( loop );
			}
		}

		root.classList.add( 'shelfgrid-ps--inner-plx' );
		splide.on( 'mounted refresh updated', function () {
			collect();
			run( 100 );
		} );
		// Keep following until Splide says the move is over (its transition can
		// start a frame or two after `move`); the cap is only a safety net.
		splide.on( 'move', function () {
			run( ( splide.options.speed || 600 ) * 3 );
		} );
		splide.on( 'drag dragging', function () {
			run( 400 );
		} );
		splide.on( 'moved dragged', function () {
			frame(); // exact end state even if the browser skipped frames
			until = 0;
			run( 120 );
		} );
		root.addEventListener( 'shelfgrid:synced', function () {
			run( 100 );
		} );
		win.addEventListener( 'resize', function () {
			run( 100 );
		} );
	}

	/**
	 * Lift the "fixed" layers of the first slide into a layer over the whole
	 * slider (before Splide clones slides), and drop copies in other slides.
	 * They then stay put while slides change.
	 */
	function hoistFixed( root ) {
		var fixed = Array.prototype.filter.call( root.querySelectorAll( '.splide__slide .shelfgrid-ps-fixed-yes' ), function ( el ) {
			return el.closest( '.shelfgrid-ps-splide' ) === root && ! ( el.parentElement && el.parentElement.closest( '.shelfgrid-ps-fixed-yes' ) );
		} );
		if ( ! fixed.length ) {
			return null;
		}
		var first = root.querySelector( '.splide__slide' );
		var layer = doc.createElement( 'div' );
		layer.className = 'shelfgrid-ps-fixed-layer';
		// Mirror slide 1's side padding (written per device by its Padding control), so a Boxed
		// Content Width lines the hoisted layers up with the slide content (060-fixed-layer.css).
		var slideEl = first && ( first.matches( '.shelfgrid-prime-slide' ) ? first : first.querySelector( '.shelfgrid-prime-slide' ) );
		if ( slideEl ) {
			var syncPad = function () {
				var cs = win.getComputedStyle( slideEl );
				[ '--shelfgrid-ps-pad-l', '--shelfgrid-ps-pad-r' ].forEach( function ( v ) {
					var val = cs.getPropertyValue( v ).trim();
					if ( val ) {
						layer.style.setProperty( v, val );
					} else {
						layer.style.removeProperty( v );
					}
				} );
			};
			syncPad();
			win.addEventListener( 'resize', syncPad );
		}
		fixed.forEach( function ( el ) {
			if ( el.closest( '.splide__slide' ) === first ) {
				layer.appendChild( el );
			} else {
				el.remove();
			}
		} );
		root.appendChild( layer );
		return layer;
	}

	/* ---------------------------------------------------------------- */
	/* Slider Arrows / Slider Pagination blocks                          */
	/* ---------------------------------------------------------------- */

	/**
	 * The slider a navigation block drives: the one named by data-target,
	 * else the one it sits in, else the nearest one up the page structure.
	 */
	// Anything a nav block can drive: ShelfGrid Sliders, and other sliders that keep
	// a Splide-like object on root.__shelfgridSplide (Hover Title Slider).
	var NAV_HOST = '.shelfgrid-ps-splide, .shelfgrid-ps-navhost';

	function findSlider( el ) {
		var target = el.getAttribute( 'data-target' );
		if ( target ) {
			var named = doc.querySelector( '.' + target );
			if ( named ) {
				return named.matches( NAV_HOST ) ? named : named.querySelector( NAV_HOST );
			}
		}
		var inside = el.closest( NAV_HOST );
		if ( inside ) {
			return inside;
		}
		for ( var n = el.parentElement; n; n = n.parentElement ) {
			var found = n.querySelector( NAV_HOST );
			if ( found ) {
				return found;
			}
		}
		return null;
	}

	function bindArrows( box, splide ) {
		var prev = box.querySelector( '.shelfgrid-ps-nav-arrow--prev' );
		var next = box.querySelector( '.shelfgrid-ps-nav-arrow--next' );
		var C = splide.Components.Controller;
		if ( prev ) {
			prev.addEventListener( 'click', function () { splide.go( '<' ); } );
		}
		if ( next ) {
			next.addEventListener( 'click', function () { splide.go( '>' ); } );
		}
		function update() {
			if ( prev ) {
				prev.disabled = C.getPrev() < 0;
			}
			if ( next ) {
				next.disabled = C.getNext() < 0;
			}
		}
		splide.on( 'move refresh updated', update );
		update();

		// Play / pause with a progress ring (ShelfGrid Sliders with autoplay only).
		var play = box.querySelector( '.shelfgrid-ps-nav-arrow--play' );
		var A = splide.Components && splide.Components.Autoplay;
		if ( play ) {
			if ( ! A || ! splide.options || ! splide.options.autoplay ) {
				play.hidden = true;
			} else {
				var ring = play.querySelector( '.shelfgrid-ps-nav-ring__fill' );
				var sync = function () {
					var paused = A.isPaused();
					play.classList.toggle( 'is-paused', paused );
					play.setAttribute( 'aria-label', paused ? 'Play autoplay' : 'Pause autoplay' );
				};
				play.addEventListener( 'click', function () {
					if ( A.isPaused() ) {
						A.play();
					} else {
						A.pause();
					}
					sync();
				} );
				splide.on( 'autoplay:play autoplay:pause', sync );
				if ( ring ) {
					splide.on( 'autoplay:playing', function ( rate ) {
						ring.style.strokeDashoffset = ( 100 - rate * 100 ).toFixed( 2 );
					} );
					splide.on( 'move', function () {
						ring.style.strokeDashoffset = 100;
					} );
				}
				sync();
			}
		}
	}

	function bindPagination( list, splide ) {
		var style = list.getAttribute( 'data-shelfgrid-ps-pagination' ) || 'numbers';
		var num = list.getAttribute( 'data-pad' ) === '0' ? String : pad;
		var C = splide.Components.Controller;
		var items = [];

		function page() {
			return C.toPage ? C.toPage( splide.index ) : splide.index;
		}

		function build() {
			list.innerHTML = '';
			items = [];
			// One item per reachable position (Splide's own pagination count).
			var total = C.toPage ? C.toPage( C.getEnd() ) + 1 : C.getEnd() + 1;
			if ( style === 'counter' ) {
				// Mount: current —— total. All numbers stack in one cell; the
				// active one slides up into view, the rest fade out in place.
				var row = doc.createElement( 'li' );
				row.className = 'shelfgrid-ps-nav-pag__counter shelfgrid-d-inline-flex';
				var stack = doc.createElement( 'span' );
				stack.className = 'shelfgrid-ps-nav-pag__stack';
				stack.setAttribute( 'aria-live', 'polite' );
				for ( var d = 0; d < total; d++ ) {
					var digit = doc.createElement( 'span' );
					digit.className = 'shelfgrid-ps-nav-pag__digit shelfgrid-ps-nav-pag__num';
					digit.textContent = num( d + 1 );
					stack.appendChild( digit );
					items.push( digit );
				}
				row.appendChild( stack );
				row.insertAdjacentHTML( 'beforeend', '<span class="shelfgrid-ps-nav-pag__line" aria-hidden="true"></span><span class="shelfgrid-ps-nav-pag__total shelfgrid-ps-nav-pag__num">' + num( total ) + '</span>' );
				list.appendChild( row );
			} else if ( style === 'fraction-bar' ) {
				// Sniper: 01 on top, a short bar with a sliding segment, 05 below right.
				var fb = doc.createElement( 'li' );
				fb.className = 'shelfgrid-ps-nav-pag__fbar shelfgrid-d-grid';
				fb.style.setProperty( '--shelfgrid-ps-np-n', total );
				fb.innerHTML = '<span class="shelfgrid-ps-nav-pag__cur"></span><span class="shelfgrid-ps-nav-pag__bar" aria-hidden="true"><span class="shelfgrid-ps-nav-pag__fill"></span></span><span class="shelfgrid-ps-nav-pag__total">' + num( total ) + '</span>';
				list.appendChild( fb );
			} else if ( style === 'fraction' || style === 'current' ) {
				var li = doc.createElement( 'li' );
				li.className = 'shelfgrid-ps-nav-pag__fraction shelfgrid-d-inline-flex';
				li.innerHTML = style === 'current'
					? '<span class="shelfgrid-ps-nav-pag__line"></span><span class="shelfgrid-ps-nav-pag__cur"></span>'
					: '<span class="shelfgrid-ps-nav-pag__cur"></span><span class="shelfgrid-ps-nav-pag__sep">/</span><span class="shelfgrid-ps-nav-pag__total">' + num( total ) + '</span>';
				list.appendChild( li );
			} else {
				for ( var i = 0; i < total; i++ ) {
					var item = doc.createElement( 'li' );
					var btn = doc.createElement( 'button' );
					btn.type = 'button';
					btn.className = 'shelfgrid-ps-nav-pag__item';
					btn.setAttribute( 'aria-label', 'Go to slide ' + ( i + 1 ) );
					if ( style === 'numbers' ) {
						btn.innerHTML = '<span class="shelfgrid-ps-nav-pag__num">' + num( i + 1 ) + '</span>';
					} else if ( style === 'pill' ) {
						if ( i === 0 ) {
							list.style.setProperty( '--shelfgrid-ps-np-fill-dur', ( splide.options.autoplay ? splide.options.interval : 0 ) + 'ms' );
						}
					} else if ( style === 'progress' ) {
						var PS = splide.Components.Slides.getAt( C.toIndex ? C.toIndex( i ) : i );
						var pt = PS && PS.slide.querySelector( '.shelfgrid-ps-slide-title' );
						btn.className += ' shelfgrid-pspt__tab';
						btn.innerHTML = '<svg class="shelfgrid-pspt__ring" viewBox="-3 -3 30 30" aria-hidden="true"><circle r="14" cx="12" cy="12"/><circle r="14" cx="12" cy="12"/></svg><span class="shelfgrid-pspt__label"></span>';
						btn.lastChild.textContent = ( pt && pt.textContent.trim() ) || 'Slide ' + ( i + 1 );
						if ( i === 0 ) {
							var ringMs = parseInt( list.getAttribute( 'data-ring' ), 10 ) || ( splide.options.autoplay ? splide.options.interval : 0 ) || 5000;
							list.style.setProperty( '--shelfgrid-pspt-dur', ringMs + 'ms' );
						}
					} else if ( style === 'ring' ) {
						btn.innerHTML = '<svg class="shelfgrid-ps-nav-pag__ring" viewBox="-3 -3 30 30" aria-hidden="true"><circle r="14" cx="12" cy="12"/><circle r="14" cx="12" cy="12"/></svg>';
					} else if ( style === 'tabs' ) {
						// Label = the slide's Title (hidden .shelfgrid-ps-slide-title in the slide markup).
						var TS = splide.Components.Slides.getAt( C.toIndex ? C.toIndex( i ) : i );
						var tt = TS && TS.slide.querySelector( '.shelfgrid-ps-slide-title' );
						var lab = doc.createElement( 'span' );
						lab.className = 'shelfgrid-ps-nav-pag__label';
						lab.textContent = ( tt && tt.textContent.trim() ) || 'Slide ' + ( i + 1 );
						btn.appendChild( lab );
					}
					( function ( p ) {
						btn.addEventListener( 'click', function () {
							splide.go( C.toIndex ? C.toIndex( p ) : p );
						} );
					} )( i );
					item.appendChild( btn );
					list.appendChild( item );
					items.push( btn );
				}
			}
			update();
		}

		function update( index ) {
			var p = typeof index === 'number' && C.toPage ? C.toPage( index ) : page();
			var cur = list.querySelector( '.shelfgrid-ps-nav-pag__cur' );
			if ( cur ) {
				cur.textContent = num( p + 1 );
			}
			var fill = list.querySelector( '.shelfgrid-ps-nav-pag__fill' );
			if ( fill ) {
				fill.style.transform = 'translateX(' + p * 100 + '%)';
			}
			items.forEach( function ( b, i ) {
				b.classList.toggle( 'is-active', i === p );
				if ( i === p ) {
					b.setAttribute( 'aria-current', 'true' );
				} else {
					b.removeAttribute( 'aria-current' );
				}
			} );
		}

		splide.on( 'move', update );
		splide.on( 'refresh updated', build );
		build();
	}

	/**
	 * Slider Thumb Nav: counter, thumbnail (the next or current slide's own
	 * background, copied from its .shelfgrid-ps-bg) with a big faint number, arrows.
	 */
	function bindThumbnav( box, splide ) {
		var mode = box.getAttribute( 'data-shelfgrid-ps-thumbnav' ) || 'next';
		var C = splide.Components.Controller;
		var cur = box.querySelector( '.shelfgrid-ps-tn__cur' );
		var total = box.querySelector( '.shelfgrid-ps-tn__total' );
		var thumb = box.querySelector( '.shelfgrid-ps-tn__thumb' );
		var img = box.querySelector( '.shelfgrid-ps-tn__img' );
		var big = box.querySelector( '.shelfgrid-ps-tn__big' );
		var prev = box.querySelector( '.shelfgrid-ps-tn__arrow--prev' );
		var next = box.querySelector( '.shelfgrid-ps-tn__arrow--next' );
		var n = splide.length;

		function bgOf( index ) {
			var S = splide.Components.Slides.getAt( index );
			var bg = S && S.slide.querySelector( '.shelfgrid-ps-bg' );
			if ( ! bg ) {
				return null;
			}
			var cs = getComputedStyle( bg );
			return { image: cs.backgroundImage, color: cs.backgroundColor, position: cs.backgroundPosition };
		}

		function update( index, animate ) {
			index = typeof index === 'number' ? index : splide.index;
			var shown = mode === 'current' ? index : ( index + 1 ) % n;
			if ( cur ) {
				cur.textContent = pad( index + 1 );
				if ( animate && cur.animate ) {
					cur.animate( [ { transform: 'rotateY(0deg)' }, { transform: 'rotateY(360deg)' } ], { duration: 400, easing: 'ease' } );
				}
			}
			if ( total ) {
				total.textContent = pad( n );
			}
			if ( big ) {
				big.textContent = pad( shown + 1 );
			}
			if ( img ) {
				var b = bgOf( shown );
				if ( b ) {
					img.style.backgroundImage = b.image;
					img.style.backgroundColor = b.color;
					img.style.backgroundPosition = b.position;
				}
				if ( animate && img.animate ) {
					img.animate( [ { opacity: 0 }, { opacity: 1 } ], { duration: 400, easing: 'ease-out' } );
				}
			}
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () { splide.go( '<' ); } );
		}
		if ( next ) {
			next.addEventListener( 'click', function () { splide.go( '>' ); } );
		}
		if ( thumb ) {
			thumb.addEventListener( 'click', function () { splide.go( mode === 'current' ? '>' : '>' ); } );
		}
		splide.on( 'move', function ( i ) { update( i, true ); } );
		splide.on( 'refresh updated', function () { update(); } );
		update();
	}

	/**
	 * Slider Title Track: a looping row of the slide titles (from each slide's
	 * hidden .shelfgrid-ps-slide-title) that glides with the slider and keeps the
	 * active title centred. Three copies of the list make the loop seamless;
	 * after each move the row jumps back to the middle copy unseen.
	 */
	function bindTitles( box, splide ) {
		var track = box.querySelector( '.shelfgrid-ps-tt__track' );
		if ( ! track ) {
			return;
		}
		var hl = box.getAttribute( 'data-shelfgrid-ps-titles' ) || 'first';
		var n = splide.length;
		var items = [];
		var pos = n + splide.index;
		var timer;

		function esc( s ) {
			var d = doc.createElement( 'span' );
			d.textContent = s;
			return d.innerHTML;
		}

		function titleHtml( text ) {
			var words = text.trim().split( /\s+/ );
			if ( hl === 'none' ) {
				return esc( text );
			}
			if ( words.length < 2 ) {
				return '<span class="shelfgrid-ps-tt__hl">' + esc( text ) + '</span>';
			}
			if ( hl === 'last' ) {
				var last = words.pop();
				return esc( words.join( ' ' ) ) + ' <span class="shelfgrid-ps-tt__hl">' + esc( last ) + '</span>';
			}
			var first = words.shift();
			return '<span class="shelfgrid-ps-tt__hl">' + esc( first ) + '</span> ' + esc( words.join( ' ' ) );
		}

		function build() {
			var titles = [];
			for ( var i = 0; i < n; i++ ) {
				var S = splide.Components.Slides.getAt( i );
				var t = S && S.slide.querySelector( '.shelfgrid-ps-slide-title' );
				titles.push( ( t && t.textContent.trim() ) || 'Slide ' + ( i + 1 ) );
			}
			track.innerHTML = '';
			items = [];
			for ( var k = 0; k < n * 3; k++ ) {
				var b = doc.createElement( 'button' );
				b.type = 'button';
				b.className = 'shelfgrid-ps-tt__item';
				if ( k < n || k >= n * 2 ) {
					b.tabIndex = -1;
					b.setAttribute( 'aria-hidden', 'true' );
				} else {
					b.setAttribute( 'aria-label', 'Go to slide ' + ( ( k % n ) + 1 ) + ': ' + titles[ k % n ] );
				}
				b.innerHTML = '<span class="shelfgrid-ps-tt__title">' + titleHtml( titles[ k % n ] ) + '</span>';
				( function ( idx ) {
					b.addEventListener( 'click', function () {
						var delta = idx - pos;
						if ( delta ) {
							splide.go( ( ( ( splide.index + delta ) % n ) + n ) % n );
						}
					} );
				} )( k );
				track.appendChild( b );
				items.push( b );
			}
		}

		function place( animate ) {
			if ( ! items.length ) {
				return;
			}
			var w = items[ 0 ].offsetWidth;
			var gap = parseFloat( getComputedStyle( track ).columnGap ) || 0;
			var x = box.clientWidth / 2 - ( pos * ( w + gap ) + w / 2 );
			track.style.transition = animate ? 'transform ' + splide.options.speed + 'ms ' + ( splide.options.easing || 'ease' ) : 'none';
			track.style.transform = 'translate3d(' + x + 'px,0,0)';
			var active = ( ( pos % n ) + n ) % n;
			items.forEach( function ( b, k ) {
				b.classList.toggle( 'is-active', k === pos );
				b.classList.toggle( 'is-current', k % n === active );
			} );
		}

		function settle() {
			if ( pos < n || pos >= n * 2 ) {
				pos = ( ( pos % n ) + n ) % n + n;
				place( false );
			}
		}

		splide.on( 'move', function ( index, prev ) {
			var delta = index - prev;
			if ( delta > n / 2 ) {
				delta -= n;
			} else if ( delta < -n / 2 ) {
				delta += n;
			}
			settle();
			pos += delta;
			place( true );
			clearTimeout( timer );
			timer = setTimeout( settle, splide.options.speed + 50 );
		} );
		win.addEventListener( 'resize', function () { place( false ); } );
		build();
		place( false );
		box.classList.add( 'is-ready' );
	}

	function bindNav( scope ) {
		Array.prototype.forEach.call( ( scope || doc ).querySelectorAll( '[data-shelfgrid-ps-arrows], [data-shelfgrid-ps-pagination], [data-shelfgrid-ps-thumbnav], [data-shelfgrid-ps-titles]' ), function ( el ) {
			if ( el.__shelfgridBound ) {
				return;
			}
			var root = findSlider( el );
			var splide = root && root.__shelfgridSplide;
			if ( ! splide ) {
				return;
			}
			el.__shelfgridBound = true;
			if ( el.hasAttribute( 'data-shelfgrid-ps-titles' ) ) {
				bindTitles( el, splide );
			} else if ( el.hasAttribute( 'data-shelfgrid-ps-thumbnav' ) ) {
				bindThumbnav( el, splide );
			} else if ( el.hasAttribute( 'data-shelfgrid-ps-arrows' ) ) {
				bindArrows( el, splide );
			} else {
				bindPagination( el, splide );
			}
		} );
	}

	/**
	 * Pointer drift ("magnetic"): every [data-shelfgrid-magnet="k"] inside a
	 * slider moves (pointer offset from the slider centre, -0.5..0.5) × k
	 * on the `translate` property; CSS eases it (3s). Leaving resets it.
	 */
	var magnetBound = false;
	function magnets() {
		if ( magnetBound || reducedMotion() || ! win.matchMedia || ! win.matchMedia( '(hover: hover)' ).matches ) {
			return;
		}
		magnetBound = true;
		var px = -1;
		var py = -1;
		var queued = false;
		function apply() {
			queued = false;
			Array.prototype.forEach.call( doc.querySelectorAll( '[data-shelfgrid-magnet]' ), function ( el ) {
				var zone = el.closest( '.shelfgrid-ps-splide' ) || el.closest( '.shelfgrid-prime-slide' ) || el.parentElement;
				var k = parseFloat( el.getAttribute( 'data-shelfgrid-magnet' ) ) || 0;
				var r = zone.getBoundingClientRect();
				var inside = px >= r.left && px <= r.right && py >= r.top && py <= r.bottom && r.width && r.height;
				el.style.translate = inside ? ( ( ( px - r.left ) / r.width - 0.5 ) * k ).toFixed( 2 ) + 'px ' + ( ( ( py - r.top ) / r.height - 0.5 ) * k ).toFixed( 2 ) + 'px' : '';
			} );
		}
		function queue() {
			if ( ! queued ) {
				queued = true;
				win.requestAnimationFrame( apply );
			}
		}
		doc.addEventListener( 'mousemove', function ( e ) {
			px = e.clientX;
			py = e.clientY;
			queue();
		}, { passive: true } );
		doc.documentElement.addEventListener( 'mouseleave', function () {
			px = py = -1;
			queue();
		} );
	}

	/**
	 * Orbit: [data-shelfgrid-orbit="s"] moves its .shape-orbit part along its
	 * .shape-path (any SVG geometry) once per s seconds, turned to the path.
	 */
	var orbitBound = false;
	function orbits() {
		if ( orbitBound || reducedMotion() ) {
			return;
		}
		orbitBound = true;
		var list = [];
		Array.prototype.forEach.call( doc.querySelectorAll( '[data-shelfgrid-orbit]' ), function ( el ) {
			var path = el.querySelector( '.shape-path' );
			var mover = el.querySelector( '.shape-orbit' );
			var secs = parseFloat( el.getAttribute( 'data-shelfgrid-orbit' ) ) || 0;
			if ( path && mover && path.getTotalLength && secs > 0 ) {
				list.push( { path: path, mover: mover, ms: secs * 1000, len: path.getTotalLength() } );
			}
		} );
		if ( ! list.length ) {
			return;
		}
		function frame( now ) {
			list.forEach( function ( o ) {
				var at = ( now % o.ms ) / o.ms * o.len;
				var p = o.path.getPointAtLength( at );
				var q = o.path.getPointAtLength( ( at + 1 ) % o.len );
				var deg = Math.atan2( q.y - p.y, q.x - p.x ) * 180 / Math.PI;
				o.mover.setAttribute( 'transform', 'translate(' + p.x.toFixed( 2 ) + ' ' + p.y.toFixed( 2 ) + ') rotate(' + deg.toFixed( 2 ) + ')' );
			} );
			win.requestAnimationFrame( frame );
		}
		win.requestAnimationFrame( frame );
	}

	function init( scope ) {
		Array.prototype.forEach.call( ( scope || doc ).querySelectorAll( '.shelfgrid-ps-splide' ), mount );
		bindNav( scope );
		if ( doc.querySelector( '[data-shelfgrid-magnet]' ) ) {
			magnets();
		}
		if ( doc.querySelector( '[data-shelfgrid-orbit]' ) ) {
			orbits();
		}
	}

	win.ShelfGridPrimeSlider = { init: init, bindNav: bindNav };

	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}
} )( window, document );
