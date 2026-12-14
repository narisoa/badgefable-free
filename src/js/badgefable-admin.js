( function( $ ) {
	'use strict';

	$( function() {
		if ( $.fn.wpColorPicker ) {
			$( '.badgefable-color-field' ).wpColorPicker();
		}

		/*
		 * Close any open badge color picker when the user clicks outside it.
		 * WordPress closes on a <body> click, but that can be swallowed by other
		 * components (e.g. Elementor). We close in the capture phase of `click`
		 * (not `mousedown`): the click target is already fixed, so buttons such
		 * as "+ Add color" still receive their own click and keep working.
		 */
		document.addEventListener(
			'click',
			function( event ) {
				var target = event.target;

				// Ignore WordPress's own synthetic <body> click (fired when a
				// picker opens to close the others) and clicks inside a picker.
				if (
					! target ||
					target === document.body ||
					target === document.documentElement ||
					! target.closest ||
					target.closest( '.wp-picker-container' )
				) {
					return;
				}

				$( '.badgefable-settings-form, .badgefable-metabox' )
					.find( '.wp-picker-container.wp-picker-active .wp-color-picker' )
					.each( function() {
						try {
							$( this ).wpColorPicker( 'close' );
						} catch ( e ) {}
					} );
			},
			true
		);

		/*
		 * Badge background control: segmented Solid / Gradient / Inherit, a
		 * shared start color, a repeatable "additional colors" list (add /
		 * remove / drag-and-drop reorder, max 4) and a compact angle. Stop
		 * inputs stay `...[]` so the server receives an ordered array.
		 */
		var MAX_EXTRA_COLORS = 4;

		var initStopColor = function( $input ) {
			if ( $.fn.wpColorPicker && $input.length && ! $input.closest( '.wp-picker-container' ).length ) {
				$input.wpColorPicker();
			}
		};

		var refreshStopAdd = function( $list ) {
			if ( ! $list || ! $list.length ) {
				return;
			}

			var max   = parseInt( $list.attr( 'data-max' ) || String( MAX_EXTRA_COLORS ), 10 );
			var count = $list.find( '[data-badgefable-stop]' ).length;
			var atMax = count >= max;

			$list.find( '[data-badgefable-stop-add]' ).prop( 'disabled', atMax ).attr( 'aria-disabled', atMax ? 'true' : 'false' );
		};

		var applyBgField = function( $field ) {
			if ( ! $field || ! $field.length ) {
				return;
			}

			var $checked   = $field.find( 'input[data-badgefable-bg-mode]:checked' );
			var mode       = $checked.length ? String( $checked.val() ) : 'solid';
			var isInherit  = ( '' === mode );
			var isGradient = ( 'gradient' === mode );

			$field.find( '[data-badgefable-bg-body]' ).prop( 'hidden', isInherit );
			$field.find( '[data-badgefable-bg-gradient]' ).prop( 'hidden', ! isGradient );

			var $type       = $field.find( 'input[data-badgefable-bg-type]:checked' );
			var isRadial    = $type.length ? ( 'radial' === String( $type.val() ) ) : false;

			// The angle only applies to a linear gradient.
			$field.find( '[data-badgefable-bg-angle-row]' ).prop( 'hidden', isRadial );

			var $label = $field.find( '[data-badgefable-bg-start-label]' );

			if ( $label.length ) {
				var text = $label.attr( isGradient ? 'data-label-gradient' : 'data-label-solid' );

				if ( text ) {
					$label.text( text );
				}
			}
		};

		$( document ).on( 'change', 'input[data-badgefable-bg-mode]', function() {
			applyBgField( $( this ).closest( '[data-badgefable-bgfield]' ) );
		} );

		$( document ).on( 'change', 'input[data-badgefable-bg-type]', function() {
			applyBgField( $( this ).closest( '[data-badgefable-bgfield]' ) );
		} );

		$( '[data-badgefable-bgfield]' ).each( function() {
			applyBgField( $( this ) );
			refreshStopAdd( $( this ).find( '[data-badgefable-stops]' ) );
		} );

		$( document ).on( 'click', '[data-badgefable-stop-add]', function( event ) {
			event.preventDefault();

			var $list     = $( this ).closest( '[data-badgefable-stops]' );
			var max       = parseInt( $list.attr( 'data-max' ) || String( MAX_EXTRA_COLORS ), 10 );
			var $first    = $list.find( '[data-badgefable-stop-input]' ).first();
			var name      = String( $first.attr( 'name' ) || '' );
			var $existing = $list.find( '[data-badgefable-stop-remove]' ).first();
			var label     = String( $existing.attr( 'aria-label' ) || 'Remove color' );

			if ( ! name || $list.find( '[data-badgefable-stop]' ).length >= max ) {
				return;
			}

			var $row    = $( '<div class="badgefable-stops__row" data-badgefable-stop></div>' );
			var $handle = $( '<span class="badgefable-stops__handle" data-badgefable-stop-handle draggable="true" aria-hidden="true"><span class="dashicons dashicons-menu"></span></span>' );
			var $input  = $( '<input type="text" class="badgefable-color-field" data-badgefable-stop-input />' ).attr( 'name', name );
			var $remove = $( '<button type="button" class="badgefable-stops__remove" data-badgefable-stop-remove><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>' ).attr( 'aria-label', label );

			$row.append( $handle, $input, $remove );
			$list.find( '.badgefable-stops__add-row' ).before( $row );

			initStopColor( $input );
			refreshStopAdd( $list );
			$input.trigger( 'focus' );
		} );

		$( document ).on( 'click', '[data-badgefable-stop-remove]', function( event ) {
			event.preventDefault();

			var $list = $( this ).closest( '[data-badgefable-stops]' );
			var $rows = $list.find( '[data-badgefable-stop]' );

			if ( $rows.length <= 1 ) {
				// Keep one (empty) row so the list stays usable.
				$( this ).closest( '[data-badgefable-stop]' ).find( '[data-badgefable-stop-input]' ).val( '' ).trigger( 'change' );
			} else {
				$( this ).closest( '[data-badgefable-stop]' ).remove();
			}

			refreshStopAdd( $list );
		} );

		// Drag-and-drop reordering of the additional colors (handle only).
		var dragRow = null;

		$( document ).on( 'dragstart', '[data-badgefable-stop-handle]', function( event ) {
			dragRow = $( this ).closest( '[data-badgefable-stop]' );
			dragRow.addClass( 'is-dragging' );

			var dataTransfer = event.originalEvent ? event.originalEvent.dataTransfer : null;

			if ( dataTransfer ) {
				dataTransfer.effectAllowed = 'move';
				try {
					dataTransfer.setData( 'text/plain', '' );
				} catch ( e ) {}
			}
		} );

		$( document ).on( 'dragend', '[data-badgefable-stop-handle]', function() {
			if ( dragRow ) {
				dragRow.removeClass( 'is-dragging' );
			}

			dragRow = null;
		} );

		$( document ).on( 'dragover', '[data-badgefable-stops]', function( event ) {
			if ( ! dragRow || ! dragRow.length ) {
				return;
			}

			var $list = $( this );

			if ( dragRow.closest( '[data-badgefable-stops]' )[ 0 ] !== $list[ 0 ] ) {
				return;
			}

			event.preventDefault();

			var pointerY = event.originalEvent ? event.originalEvent.clientY : 0;
			var $before  = null;

			$list.find( '[data-badgefable-stop]' ).not( dragRow ).each( function() {
				var rect = this.getBoundingClientRect();

				if ( pointerY < rect.top + ( rect.height / 2 ) ) {
					$before = $( this );
					return false;
				}
			} );

			if ( $before && $before.length ) {
				dragRow.insertBefore( $before );
			} else {
				$list.find( '.badgefable-stops__add-row' ).before( dragRow );
			}
		} );

		/*
		 * Detect custom badge texts added while this settings page stays open
		 * (for example in another tab) and invite the user to refresh so the
		 * per-text style groups are rendered again.
		 */
		var adminData = window.badgefableAdminData || {};
		var $signature = $( '.badgefable-custom-signature' );

		if ( $signature.length && adminData.ajaxUrl && adminData.customSignatureNonce ) {
			var renderedSignature = String( $signature.attr( 'data-badgefable-custom-signature' ) || '' );
			var checking = false;

			var checkSignature = function() {
				if ( checking ) {
					return;
				}

				checking = true;

				$.ajax( {
					url: adminData.ajaxUrl,
					method: 'GET',
					dataType: 'json',
					data: {
						action: 'badgefable_custom_signature',
						nonce: adminData.customSignatureNonce
					}
				} ).done( function( response ) {
					if ( response && response.success && response.data && typeof response.data.signature !== 'undefined' ) {
						if ( String( response.data.signature ) !== renderedSignature ) {
							$signature.find( '.badgefable-custom-refresh' ).removeAttr( 'hidden' );
						}
					}
				} ).always( function() {
					checking = false;
				} );
			};

			$( window ).on( 'focus', checkSignature );
			document.addEventListener( 'visibilitychange', function() {
				if ( ! document.hidden ) {
					checkSignature();
				}
			} );
		}

		/*
		 * Live thumbnail of the built-in theme image selected next to the
		 * "Preset template" select.
		 */
		var updateThemeThumb = function( $select ) {
			var thumb = $select.closest( '.badgefable-field-pair__item' ).find( '[data-badgefable-theme-thumb]' );

			if ( ! thumb.length ) {
				return;
			}

			var url = String( $select.find( 'option:selected' ).data( 'thumb' ) || '' );
			var img = thumb.find( 'img' );

			if ( ! url ) {
				thumb.attr( 'hidden', true );
				img.remove();
				return;
			}

			if ( ! img.length ) {
				img = $( '<img alt="" />' ).appendTo( thumb );
			}

			img.attr( 'src', url );
			thumb.removeAttr( 'hidden' );
		};

		$( '.badgefable-theme-select' ).each( function() {
			updateThemeThumb( $( this ) );
		} );

		$( document ).on( 'change', '.badgefable-theme-select', function() {
			updateThemeThumb( $( this ) );
		} );

		/*
		 * Native <option> elements cannot hold an <img>, so the "Preset
		 * template" select is progressively enhanced into a custom dropdown
		 * where every entry shows its own preview image. The real <select>
		 * stays in the DOM (only visually hidden) so the value still submits
		 * and the field degrades to the native control without JavaScript.
		 */
		var closeThemeCombos = function( $scope ) {
			( $scope || $( document ) ).find( '.badgefable-theme-combo.is-open' ).each( function() {
				$( this ).removeClass( 'is-open' )
					.find( '.badgefable-theme-combo__button' )
					.attr( 'aria-expanded', 'false' );
			} );
		};

		var enhanceThemeSelect = function( $select ) {
			if ( $select.data( 'badgefableCombo' ) ) {
				return;
			}
			$select.data( 'badgefableCombo', true );

			var $combo = $( '<div class="badgefable-theme-combo"></div>' );
			var $button = $( '<button type="button" class="badgefable-theme-combo__button" aria-haspopup="listbox" aria-expanded="false"></button>' );
			var $selectedImg = $( '<img class="badgefable-theme-combo__img" alt="" />' );
			var $selectedLabel = $( '<span class="badgefable-theme-combo__label"></span>' );
			var $caret = $( '<span class="badgefable-theme-combo__caret" aria-hidden="true">&#9662;</span>' );
			var $list = $( '<ul class="badgefable-theme-combo__list" role="listbox" tabindex="-1"></ul>' );

			$button.append( $selectedImg, $selectedLabel, $caret );

			var buildItems = function() {
				$list.empty();

				$select.find( 'option' ).each( function() {
					var $option = $( this );
					var value = String( $option.val() );
					var url = String( $option.data( 'thumb' ) || '' );
					var $item = $( '<li class="badgefable-theme-combo__item" role="option" tabindex="-1"></li>' )
						.attr( 'data-value', value );

					if ( url ) {
						$item.append( $( '<img class="badgefable-theme-combo__thumb" alt="" loading="lazy" />' ).attr( 'src', url ) );
					} else {
						$item.append( $( '<span class="badgefable-theme-combo__thumb badgefable-theme-combo__thumb--empty" aria-hidden="true">&mdash;</span>' ) );
					}

					$item.append( $( '<span class="badgefable-theme-combo__item-label"></span>' ).text( $option.text() ) );
					$list.append( $item );
				} );
			};

			var syncButton = function() {
				var $option = $select.find( 'option:selected' );
				var url = String( $option.data( 'thumb' ) || '' );

				$selectedLabel.text( $option.text() );

				if ( url ) {
					$selectedImg.attr( 'src', url ).removeAttr( 'hidden' );
				} else {
					$selectedImg.attr( 'src', '' ).attr( 'hidden', true );
				}

				$list.find( '.badgefable-theme-combo__item' ).each( function() {
					$( this ).attr( 'aria-selected', String( $( this ).attr( 'data-value' ) ) === String( $select.val() ) ? 'true' : 'false' );
				} );
			};

			var open = function() {
				closeThemeCombos( $( document ) );
				$combo.addClass( 'is-open' );
				$button.attr( 'aria-expanded', 'true' );
			};

			var close = function() {
				$combo.removeClass( 'is-open' );
				$button.attr( 'aria-expanded', 'false' );
			};

			var focusItem = function( $from, direction ) {
				var $items = $list.find( '.badgefable-theme-combo__item' );
				var index = $items.index( $from ) + direction;

				if ( index < 0 ) {
					index = $items.length - 1;
				}
				if ( index >= $items.length ) {
					index = 0;
				}

				$items.eq( index ).trigger( 'focus' );
			};

			$button.on( 'click', function( event ) {
				event.preventDefault();
				if ( $combo.hasClass( 'is-open' ) ) {
					close();
				} else {
					open();
				}
			} );

			$button.on( 'keydown', function( event ) {
				if ( [ 'ArrowDown', 'Down', 'Enter', ' ' ].indexOf( event.key ) !== -1 ) {
					event.preventDefault();
					open();
					var $current = $list.find( '.badgefable-theme-combo__item[aria-selected="true"]' );
					( $current.length ? $current : $list.find( '.badgefable-theme-combo__item' ) ).first().trigger( 'focus' );
				} else if ( 'Escape' === event.key ) {
					close();
				}
			} );

			$list.on( 'click', '.badgefable-theme-combo__item', function() {
				$select.val( String( $( this ).attr( 'data-value' ) ) ).trigger( 'change' );
				close();
				$button.trigger( 'focus' );
			} );

			$list.on( 'keydown', '.badgefable-theme-combo__item', function( event ) {
				var $item = $( this );

				if ( [ 'ArrowDown', 'Down' ].indexOf( event.key ) !== -1 ) {
					event.preventDefault();
					focusItem( $item, 1 );
				} else if ( [ 'ArrowUp', 'Up' ].indexOf( event.key ) !== -1 ) {
					event.preventDefault();
					focusItem( $item, -1 );
				} else if ( 'Home' === event.key ) {
					event.preventDefault();
					$list.find( '.badgefable-theme-combo__item' ).first().trigger( 'focus' );
				} else if ( 'End' === event.key ) {
					event.preventDefault();
					$list.find( '.badgefable-theme-combo__item' ).last().trigger( 'focus' );
				} else if ( [ 'Enter', ' ' ].indexOf( event.key ) !== -1 ) {
					event.preventDefault();
					$item.trigger( 'click' );
				} else if ( 'Escape' === event.key ) {
					event.preventDefault();
					close();
					$button.trigger( 'focus' );
				} else if ( 'Tab' === event.key ) {
					close();
				}
			} );

			$select.on( 'change', syncButton );

			$select.attr( 'tabindex', '-1' ).attr( 'aria-hidden', 'true' ).addClass( 'badgefable-theme-combo-native' );
			$select.after( $combo );
			$combo.append( $button, $list );
			$select.closest( '.badgefable-theme-select-wrap' ).addClass( 'is-combo' );

			buildItems();
			syncButton();
		};

		$( '.badgefable-theme-select' ).each( function() {
			enhanceThemeSelect( $( this ) );
		} );

		$( document ).on( 'click', function( event ) {
			if ( ! $( event.target ).closest( '.badgefable-theme-combo' ).length ) {
				closeThemeCombos( $( document ) );
			}
		} );

		/*
		 * Live glyph preview next to a built-in icon select. Native <option>
		 * elements cannot hold an <img>, so every option also shows its glyph
		 * and this thumbnail mirrors the current choice.
		 */
		var updateIconThumb = function( $select ) {
			var thumb = $select.closest( '.badgefable-icon-select-wrap' ).find( '[data-badgefable-icon-thumb]' );

			if ( ! thumb.length ) {
				return;
			}

			var glyph = String( $select.find( 'option:selected' ).attr( 'data-glyph' ) || '' );
			var label = thumb.find( '[data-badgefable-icon-glyph]' );

			label.attr( 'data-glyph', glyph );
			label.text( '' );

			if ( ! glyph ) {
				thumb.attr( 'hidden', true );
				return;
			}

			thumb.removeAttr( 'hidden' );
		};

		$( '.badgefable-icon-select' ).each( function() {
			updateIconThumb( $( this ) );
		} );

		$( document ).on( 'change', '.badgefable-icon-select', function() {
			updateIconThumb( $( this ) );
		} );

		/*
		 * "Use image as the badge" is shown as one radio group but still stored
		 * as the two cascade flags (image_as_badge / image_only). Mirror the
		 * selected radio into the hidden inputs so the cascade keeps working.
		 */
		var updateImageMode = function( $group ) {
			var mode = String( $group.find( 'input[type="radio"]:checked' ).val() || '' );
			var hasInherit = $group.find( 'input[type="radio"][value="inherit"]' ).length > 0;
			var asBadge = hasInherit ? '' : '0';
			var imageOnly = hasInherit ? '' : '0';

			if ( 'badge' === mode ) {
				asBadge = '1';
				imageOnly = '0';
			} else if ( 'only' === mode ) {
				asBadge = '0';
				imageOnly = '1';
			} else if ( 'inherit' === mode ) {
				asBadge = '';
				imageOnly = '';
			}

			$group.find( '.badgefable-image-mode-asbadge' ).val( asBadge );
			$group.find( '.badgefable-image-mode-only' ).val( imageOnly );
		};

		$( document ).on( 'change', '[data-badgefable-image-mode] input[type="radio"]', function() {
			updateImageMode( $( this ).closest( '[data-badgefable-image-mode]' ) );
		} );

		/*
		 * Settings sub-tabs (horizontal, in-form navigation). The sub-tabs are
		 * only revealed once JS runs, so without JS every pane stays visible and
		 * the screen degrades to the previous single long scroll. The last
		 * active sub-tab is remembered in localStorage.
		 */
		var $settingsForm = $( '.badgefable-settings-form' );

		if ( $settingsForm.find( '.badgefable-subtabs' ).length ) {
			$settingsForm.addClass( 'has-subtabs' );

			var activateSubtab = function( id ) {
				$settingsForm.find( '.badgefable-subtab' ).each( function() {
					var on = String( $( this ).attr( 'data-badgefable-subtab' ) ) === String( id );
					$( this ).toggleClass( 'is-active', on ).attr( 'aria-selected', on ? 'true' : 'false' );
				} );

				$settingsForm.find( '.badgefable-subtab-pane' ).each( function() {
					$( this ).toggleClass( 'is-active', String( $( this ).attr( 'data-badgefable-subtab-pane' ) ) === String( id ) );
				} );

				try {
					window.localStorage.setItem( 'badgefableSubtab', id );
				} catch ( e ) {}
			};

			var storedSubtab = null;

			try {
				storedSubtab = window.localStorage.getItem( 'badgefableSubtab' );
			} catch ( e ) {}

			if ( storedSubtab && $settingsForm.find( '.badgefable-subtab[data-badgefable-subtab="' + storedSubtab + '"]' ).length ) {
				activateSubtab( storedSubtab );
			}

			$settingsForm.on( 'click', '.badgefable-subtab', function() {
				activateSubtab( $( this ).attr( 'data-badgefable-subtab' ) );
			} );

			$settingsForm.on( 'keydown', '.badgefable-subtab', function( event ) {
				var $tabs = $settingsForm.find( '.badgefable-subtab' );
				var index = $tabs.index( this );

				if ( [ 'ArrowRight', 'ArrowDown' ].indexOf( event.key ) !== -1 ) {
					event.preventDefault();
					$tabs.eq( ( index + 1 ) % $tabs.length ).trigger( 'focus' ).trigger( 'click' );
				} else if ( [ 'ArrowLeft', 'ArrowUp' ].indexOf( event.key ) !== -1 ) {
					event.preventDefault();
					$tabs.eq( ( index - 1 + $tabs.length ) % $tabs.length ).trigger( 'focus' ).trigger( 'click' );
				}
			} );
		}

		/*
		 * General tab accordion: keep only one design card open at a time so
		 * the settings screen stays short. Cards are rendered open (so color
		 * pickers init at full width); collapse all but the first here.
		 */
		$settingsForm.find( '.badgefable-acc' ).each( function( index ) {
			if ( index > 0 ) {
				this.open = false;
			}
		} );

		$settingsForm.on( 'toggle', '.badgefable-acc', function() {
			var self = this;

			if ( self.open ) {
				$settingsForm.find( '.badgefable-acc[open]' ).each( function() {
					if ( this !== self ) {
						this.open = false;
					}
				} );
			}
		} );

		/*
		 * Floating live preview (settings screen). A small draggable panel that
		 * mirrors the badge of the group being edited, reusing the real badge
		 * markup/CSS (server-rendered hidden previews). Position and open state
		 * are remembered in localStorage; the navigation logic is untouched.
		 */
		var $livePreview = $( '[data-badgefable-live-preview]' );

		if ( $livePreview.length ) {
			var $previewHandle = $livePreview.find( '[data-badgefable-preview-handle]' );
			var $previewStage = $livePreview.find( '[data-badgefable-preview-stage]' );
			var $previewCaption = $livePreview.find( '[data-badgefable-preview-caption]' );
			var $previewToggle = $livePreview.find( '[data-badgefable-preview-toggle]' );
			var $previewMeta = $livePreview.find( '[data-badgefable-preview-meta]' );

			var previewData = window.badgefablePreviewData || null;
			var previewCurrent = { key: 'global', type: 'custom', text: 'BADGE' };
			var $previewLiveCss = null;
			var previewTimer = null;
			var globalMarkup = $previewStage.html();
			var globalCaption = $previewCaption.text();

			var previewStore = {
				get: function( key ) {
					try {
						return window.localStorage.getItem( key );
					} catch ( e ) {
						return null;
					}
				},
				set: function( key, value ) {
					try {
						window.localStorage.setItem( key, value );
					} catch ( e ) {}
				}
			};

			var setPreviewOpen = function( open ) {
				$livePreview.toggleClass( 'is-open', open );
				$previewToggle.attr( 'aria-expanded', open ? 'true' : 'false' );
			};

			// Live CSS comes from a single stylesheet we fully replace on each
			// refresh, so clearing a rule really removes it (no stale saved rule).
			var applyLiveCss = function( css ) {
				if ( ! $previewLiveCss ) {
					$previewLiveCss = $( '<style id="badgefable-preview-live-css" />' ).appendTo( document.head );
				}
				$previewLiveCss.text( css || '' );
			};

			var refreshLivePreview = function() {
				if ( ! previewData || ! previewData.ajaxUrl ) {
					return;
				}

				$.post(
					previewData.ajaxUrl,
					{
						action: 'badgefable_preview',
						nonce: previewData.nonce,
						form: $settingsForm.serialize(),
						type: previewCurrent.type,
						text: previewCurrent.text
					}
				).done( function( response ) {
					if ( response && response.success && response.data ) {
						if ( response.data.html ) {
							$previewStage.html( response.data.html );
						}
						if ( 'string' === typeof response.data.css ) {
							applyLiveCss( response.data.css );
						}
					}
				} );
			};

			var scheduleRefresh = function() {
				window.clearTimeout( previewTimer );
				previewTimer = window.setTimeout( refreshLivePreview, 200 );
			};

			// No specific badge type/text selected -> show the common/global design.
			var showGlobalPreview = function() {
				if ( 'global' === previewCurrent.key ) {
					return;
				}

				previewCurrent.key = 'global';
				previewCurrent.type = 'custom';
				previewCurrent.text = 'BADGE';

				$previewStage.html( globalMarkup );
				$previewCaption.text( globalCaption );
				$previewMeta.text( '' ).attr( 'hidden', true );

				if ( ! previewUserClosed && ! $livePreview.hasClass( 'is-open' ) ) {
					setPreviewOpen( true );
				}

				scheduleRefresh();
			};

			var showGroupPreview = function( $group ) {
				if ( ! $group || ! $group.length ) {
					return;
				}

				var $source = $group.find( '[data-badgefable-preview-key]' ).first();

				if ( ! $source.length ) {
					return;
				}

				var key = $source.attr( 'data-badgefable-preview-key' ) || '';

				previewCurrent.type = $source.attr( 'data-badgefable-preview-type' ) || 'sale';
				previewCurrent.text = $source.attr( 'data-badgefable-preview-label' ) || '';

				if ( ! previewUserClosed && ! $livePreview.hasClass( 'is-open' ) ) {
					setPreviewOpen( true );
				}

				// Same group as before: keep the current stage and only refresh
				// the live styles (no flash of the saved badge on each edit).
				if ( key === previewCurrent.key ) {
					scheduleRefresh();
					return;
				}

				previewCurrent.key = key;
				$previewStage.html( $source.html() );
				$previewCaption.text( previewCurrent.text );

				var visualText = String( $source.attr( 'data-badgefable-preview-visual' ) || '' );
				$previewMeta.text( visualText ).attr( 'hidden', ! visualText );

				scheduleRefresh();
			};

			var savedOpen = previewStore.get( 'badgefablePreviewOpen' );
			var previewUserClosed = '0' === savedOpen;
			setPreviewOpen( null === savedOpen ? true : '1' === savedOpen );
			$livePreview.addClass( 'is-ready' );

			var savedPos = previewStore.get( 'badgefablePreviewPos' );

			if ( savedPos ) {
				try {
					var previewPos = JSON.parse( savedPos );
					if ( previewPos && 'number' === typeof previewPos.left && 'number' === typeof previewPos.top ) {
						$livePreview.css( { left: previewPos.left + 'px', top: previewPos.top + 'px', right: 'auto', bottom: 'auto' } );
					}
				} catch ( e ) {}
			}

			// Master-detail (per-type / per-text): enhance the lists into a
			// list-driven single-panel view. Without JS every group stays
			// visible and the list is hidden (CSS fallback).
			var activateMasterDetail = function( $md, id ) {
				$md.find( '.badgefable-md__item' ).each( function() {
					var on = String( $( this ).attr( 'data-badgefable-md-target' ) ) === String( id );
					$( this ).toggleClass( 'is-active', on ).attr( 'aria-selected', on ? 'true' : 'false' );
				} );

				$md.find( '.badgefable-md__panel' ).each( function() {
					$( this ).toggleClass( 'is-active', String( $( this ).attr( 'data-badgefable-md-panel' ) ) === String( id ) );
				} );
			};

			$settingsForm.find( '.badgefable-md' ).addClass( 'is-enhanced' );

			// Remember the selected group per master-detail list so that, after
			// saving the settings (which reloads the page), the same badge group
			// stays selected instead of resetting to the first one.
			var mdStoreKey = function( $md ) {
				return 'badgefableMdGroup:' + String( $md.attr( 'data-badgefable-md' ) || '' );
			};

			$settingsForm.find( '.badgefable-md' ).each( function() {
				var $md    = $( this );
				var stored = null;

				try {
					stored = window.localStorage.getItem( mdStoreKey( $md ) );
				} catch ( e ) {}

				if ( stored && $md.find( '.badgefable-md__item[data-badgefable-md-target="' + stored + '"]' ).length ) {
					activateMasterDetail( $md, stored );
				}
			} );

			$settingsForm.on( 'click', '.badgefable-md__item', function() {
				var $md = $( this ).closest( '.badgefable-md' );
				var id  = $( this ).attr( 'data-badgefable-md-target' );

				activateMasterDetail( $md, id );

				try {
					window.localStorage.setItem( mdStoreKey( $md ), id );
				} catch ( e ) {}

				showGroupPreview( $md.find( '.badgefable-md__panel.is-active' ).first() );
			} );

			$settingsForm.on( 'focusin change', '.badgefable-style-group :input', function() {
				showGroupPreview( $( this ).closest( '.badgefable-style-group' ) );
			} );

			// Initial preview: follow the active sub-tab and, in the per-type /
			// per-text tabs, the active master-detail group.
			var activeSubtab = $settingsForm.find( '.badgefable-subtab.is-active' ).attr( 'data-badgefable-subtab' );

			if ( 'per_type' === activeSubtab || 'per_text' === activeSubtab ) {
				var $activePanel = $settingsForm.find( '.badgefable-subtab-pane.is-active .badgefable-md__panel.is-active' ).first();

				if ( $activePanel.length ) {
					showGroupPreview( $activePanel );
				} else if ( $livePreview.hasClass( 'is-open' ) ) {
					scheduleRefresh();
				}
			} else if ( $livePreview.hasClass( 'is-open' ) ) {
				scheduleRefresh();
			}

			// Editing a field outside a specific badge group = common/global design.
			$settingsForm.on( 'focusin change', ':input', function() {
				if ( $( this ).hasClass( 'badgefable-subtab' ) ) {
					return;
				}

				if ( ! $( this ).closest( '.badgefable-style-group' ).length ) {
					showGlobalPreview();
				}
			} );

			// Selecting a tab: Global = common design; per-type / per-text =
			// preview the active group of that tab.
			$settingsForm.on( 'click', '.badgefable-subtab', function() {
				var subtab = $( this ).attr( 'data-badgefable-subtab' );

				if ( 'per_type' === subtab || 'per_text' === subtab ) {
					var $pane  = $settingsForm.find( '.badgefable-subtab-pane[data-badgefable-subtab-pane="' + subtab + '"]' );
					var $panel = $pane.find( '.badgefable-md__panel.is-active' ).first();

					if ( $panel.length ) {
						showGroupPreview( $panel );
						return;
					}
				}

				showGlobalPreview();
			} );

			// Any field edit (global or group) refreshes the live preview.
			$settingsForm.on( 'input change', ':input', function() {
				scheduleRefresh();
			} );

			$previewToggle.on( 'click', function( event ) {
				event.preventDefault();

				var willOpen = ! $livePreview.hasClass( 'is-open' );
				setPreviewOpen( willOpen );
				previewUserClosed = ! willOpen;
				previewStore.set( 'badgefablePreviewOpen', willOpen ? '1' : '0' );

				if ( willOpen ) {
					scheduleRefresh();
				}
			} );

			var dragState = null;

			$previewHandle.on( 'pointerdown', function( event ) {
				if ( event.button && 0 !== event.button ) {
					return;
				}

				// Controls (e.g. the collapse toggle) keep their own behaviour.
				if ( $( event.target ).closest( 'button, a, input, select, textarea' ).length ) {
					return;
				}

				var rect = $livePreview[ 0 ].getBoundingClientRect();
				dragState = { x: event.clientX, y: event.clientY, left: rect.left, top: rect.top, moved: false };

				if ( $previewHandle[ 0 ].setPointerCapture ) {
					$previewHandle[ 0 ].setPointerCapture( event.pointerId );
				}
			} );

			$previewHandle.on( 'pointermove', function( event ) {
				if ( ! dragState ) {
					return;
				}

				var dx = event.clientX - dragState.x;
				var dy = event.clientY - dragState.y;

				if ( ! dragState.moved && Math.abs( dx ) + Math.abs( dy ) > 4 ) {
					dragState.moved = true;
					$livePreview.addClass( 'is-dragging' );
				}

				if ( ! dragState.moved ) {
					return;
				}

				var width = $livePreview.outerWidth();
				var height = $livePreview.outerHeight();
				var left = Math.max( 8, Math.min( window.innerWidth - width - 8, dragState.left + dx ) );
				var top = Math.max( 8, Math.min( window.innerHeight - height - 8, dragState.top + dy ) );

				$livePreview.css( { left: left + 'px', top: top + 'px', right: 'auto', bottom: 'auto' } );
				event.preventDefault();
			} );

			var endPreviewDrag = function() {
				if ( ! dragState ) {
					return;
				}

				$livePreview.removeClass( 'is-dragging' );

				if ( dragState.moved ) {
					previewStore.set(
						'badgefablePreviewPos',
						JSON.stringify( {
							left: Math.round( parseFloat( $livePreview.css( 'left' ) ) || 0 ),
							top: Math.round( parseFloat( $livePreview.css( 'top' ) ) || 0 ),
						} )
					);
				}

				dragState = null;
			};

			$previewHandle.on( 'pointerup pointercancel', endPreviewDrag );
		}

		/*
		 * Slider fields (Elementor-like). The range input is the real field;
		 * the number input is a synced readout. In override groups, an
		 * "Inherit" checkbox disables the range so empty (inherit) is stored.
		 */
		var initSlider = function( $slider ) {
			var $range = $slider.find( '.badgefable-slider__range' );
			var $number = $slider.find( '.badgefable-slider__number' );
			var $inherit = $slider.find( '.badgefable-slider__inherit-box' );

			var applyInherit = function() {
				if ( ! $inherit.length ) {
					return;
				}
				var on = $inherit.is( ':checked' );
				$slider.toggleClass( 'is-inherited', on );
				$range.prop( 'disabled', on );
				$number.prop( 'disabled', on );
			};

			applyInherit();

			$range.on( 'input change', function() {
				$number.val( $range.val() );
			} );

			$number.on( 'input change', function() {
				var value = parseFloat( $number.val() );
				if ( isNaN( value ) ) {
					return;
				}
				value = Math.max( parseFloat( $range.attr( 'min' ) ), Math.min( parseFloat( $range.attr( 'max' ) ), value ) );
				$range.val( value );
			} );

			$inherit.on( 'change', applyInherit );
		};

		$( '.badgefable-slider' ).each( function() {
			initSlider( $( this ) );
		} );

		/*
		 * Live shadow: the shadow controls drive the shadow of the floating
		 * preview badge directly (real box-shadow for rectangular badges and
		 * drop-shadow for images/shapes), so it is previewed in place instead
		 * of in a separate neutral box.
		 */
		var hexToRgba = function( hex, alpha ) {
			hex = String( hex || '' ).replace( '#', '' );

			if ( 3 === hex.length ) {
				hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
			}

			if ( ! /^[0-9a-fA-F]{6}$/.test( hex ) ) {
				return '';
			}

			return 'rgba(' + parseInt( hex.slice( 0, 2 ), 16 ) + ',' + parseInt( hex.slice( 2, 4 ), 16 ) + ',' + parseInt( hex.slice( 4, 6 ), 16 ) + ',' + alpha + ')';
		};

		var applyLiveShadow = function( $panel ) {
			var $badge = $( '[data-badgefable-preview-stage] .badgefable-badge' ).first();

			if ( ! $panel.length || ! $badge.length ) {
				return;
			}

			var num = function( prop, fallback ) {
				var value = parseFloat( $panel.find( '[data-badgefable-shadow-prop="' + prop + '"] .badgefable-slider__range' ).val() );

				return isNaN( value ) ? fallback : value;
			};

			var badgeStyle = $badge[ 0 ].style;
			var opacity = Math.max( 0, Math.min( 100, num( 'opacity', 25 ) ) );
			var alpha = Math.round( ( opacity / 100 ) * 100 ) / 100;
			var color = String( $panel.find( '.badgefable-color-field' ).val() || '' );
			var rgba = color ? hexToRgba( color, alpha ) : '';

			if ( ! rgba ) {
				badgeStyle.removeProperty( '--badge-shadow' );
				badgeStyle.removeProperty( '--badge-filter' );
				return;
			}

			var x = num( 'x', 0 ) + 'px';
			var y = num( 'y', 1 ) + 'px';
			var blur = num( 'blur', 3 ) + 'px';
			var spread = num( 'spread', 0 ) + 'px';

			badgeStyle.setProperty( '--badge-shadow', x + ' ' + y + ' ' + blur + ' ' + spread + ' ' + rgba );
			badgeStyle.setProperty( '--badge-filter', 'drop-shadow(' + x + ' ' + y + ' ' + blur + ' ' + rgba + ')' );
		};

		$( '.badgefable-shadow-panel' ).on( 'input change', '.badgefable-slider__range, .badgefable-slider__number, .badgefable-color-field', function() {
			applyLiveShadow( $( this ).closest( '.badgefable-shadow-panel' ) );
		} );

		/*
		 * Mobile: when "Proportional to desktop" is off there is no scaling at
		 * all, so the size ratio is dimmed (its value is still submitted).
		 */
		var initMobileMode = function() {
			var $mobile = $( '[data-badgefable-mobile]' );

			if ( ! $mobile.length ) {
				return;
			}

			var $toggle = $mobile.find( '[data-badgefable-mobile-proportional]' );
			var $ratio = $mobile.find( '[data-badgefable-mobile-ratio]' );

			var apply = function() {
				$ratio.toggleClass( 'is-disabled', ! $toggle.is( ':checked' ) );
			};

			$toggle.on( 'change', apply );
			apply();
		};

		initMobileMode();

		if ( ! window.wp || ! window.wp.media ) {
			return;
		}

		var frame = null;
		var field = null;

		$( document ).on( 'click', '.badgefable-media-upload', function( event ) {
			event.preventDefault();

			var $row = $( this ).closest( 'td' );
			if ( ! $row.length ) {
				$row = $( this ).parent();
			}

			field = $row;

			if ( ! frame ) {
				frame = window.wp.media( {
					title: 'Select badge image',
					button: { text: 'Use this image' },
					multiple: false
				} );

				frame.on( 'select', function() {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					var url = ( attachment.sizes && attachment.sizes.thumbnail ) ? attachment.sizes.thumbnail.url : attachment.url;

					if ( field ) {
						field.find( '.badgefable-media-id' ).val( attachment.id );
						field.find( '.badgefable-media-preview' ).html( '<img src="' + url + '" style="max-height:60px;width:auto;" />' );
						field.find( '.badgefable-media-upload' ).attr( 'hidden', true );
						field.find( '.badgefable-media-remove' ).removeAttr( 'hidden' );
					}
				} );
			}

			frame.open();
		} );

		$( document ).on( 'click', '.badgefable-media-remove', function( event ) {
			event.preventDefault();

			var $row = $( this ).closest( 'td' );
			if ( ! $row.length ) {
				$row = $( this ).parent();
			}

			$row.find( '.badgefable-media-id' ).val( '' );
			$row.find( '.badgefable-media-preview' ).empty();
			$row.find( '.badgefable-media-upload' ).removeAttr( 'hidden' );
			$row.find( '.badgefable-media-remove' ).attr( 'hidden', true );
		} );
	} );
}( jQuery ) );