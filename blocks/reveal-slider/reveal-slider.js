/**
 * Reveal Slider: keeps one panel .is-active (its photo shows). Soxa's rule: after every move the
 * first fully visible panel is active; pointing at or focusing a visible panel makes it active
 * until the next move ("hover" mode). "first" mode skips the pointer part, "none" sets nothing
 * (the photo then shows only on :hover / :focus-within, from the CSS).
 *
 * Splide is mounted by assets/js/frontend.js (the block is a Carousel), which announces every
 * mount with a bubbling "shelfgrid:splide-mounted" event and leaves the instance on el.shelfgridSplide.
 */
( function () {
	'use strict';

	var ROOT = 'shelfgrid-reveal__splide';

	function slidesOf( el ) {
		return el.querySelectorAll( '.splide__slide' );
	}

	function activate( el, slide ) {
		var slides = slidesOf( el );
		for ( var i = 0; i < slides.length; i++ ) {
			if ( slides[ i ] !== slide ) {
				slides[ i ].classList.remove( 'is-active' );
			}
		}
		if ( slide ) {
			slide.classList.add( 'is-active' );
		}
	}

	function firstVisible( el, splide ) {
		var slides = slidesOf( el );
		for ( var i = 0; i < slides.length; i++ ) {
			if ( slides[ i ].classList.contains( 'is-visible' ) ) {
				return slides[ i ];
			}
		}
		var current = splide && splide.Components && splide.Components.Slides.getAt( splide.index );
		return current ? current.slide : slides[ 0 ];
	}

	function bind( el ) {
		var splide = el.shelfgridSplide;
		var mode = el.getAttribute( 'data-reveal' ) || 'hover';
		if ( ! splide || el.shelfgridRevealFor === splide ) {
			return;
		}
		el.shelfgridRevealFor = splide;

		if ( 'none' === mode ) {
			activate( el, null );
			return;
		}

		var reset = function () {
			activate( el, firstVisible( el, splide ) );
		};
		splide.on( 'moved resized updated refresh', reset );
		reset();

		// Pointer / keyboard: bound once per element (the editor re-mounts Splide on the same root).
		if ( 'hover' === mode && ! el.shelfgridRevealPointer ) {
			el.shelfgridRevealPointer = true;
			var pick = function ( event ) {
				var slide = event.target && event.target.closest ? event.target.closest( '.splide__slide' ) : null;
				if ( slide && el.contains( slide ) && slide.classList.contains( 'is-visible' ) && ! slide.classList.contains( 'is-active' ) ) {
					activate( el, slide );
				}
			};
			el.addEventListener( 'mouseover', pick );
			el.addEventListener( 'focusin', pick );
		}
	}

	function bindAll() {
		var roots = document.getElementsByClassName( ROOT );
		for ( var i = 0; i < roots.length; i++ ) {
			bind( roots[ i ] );
		}
	}

	document.addEventListener( 'shelfgrid:splide-mounted', function ( event ) {
		var el = event.target;
		if ( el && el.classList && el.classList.contains( ROOT ) ) {
			bind( el );
		}
	} );

	// Sliders that mounted before this file ran.
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', bindAll );
	} else {
		bindAll();
	}
	window.addEventListener( 'load', bindAll );
} )();
