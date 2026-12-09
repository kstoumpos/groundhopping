/**
 * "Vote for the next ground" on the AED Campaigns archive (/support/).
 * Calls the ag_vote_ground AJAX action (functions.php) to +1 a ground's
 * ag_aed_votes meta. One vote per ground per browser — tracked with
 * localStorage, not an account, so it's a soft limit (clearing storage or
 * switching browsers resets it), proportionate to what's at stake: a
 * nomination for which ground gets the next campaign, not the donation
 * itself. No-ops entirely if there's no vote button on the page or the
 * localized agAedVote object (ajaxUrl/nonce) is missing.
 */
( function () {
	'use strict';

	var buttons = document.querySelectorAll( '[data-ag-vote-ground]' );

	if ( ! buttons.length || 'undefined' === typeof window.agAedVote ) {
		return;
	}

	function storageKey( groundId ) {
		return 'ag_voted_ground_' + groundId;
	}

	function hasVoted( groundId ) {
		try {
			return 'yes' === window.localStorage.getItem( storageKey( groundId ) );
		} catch ( e ) {
			return false; // Private browsing / storage blocked — fall back to allowing the vote.
		}
	}

	function rememberVote( groundId ) {
		try {
			window.localStorage.setItem( storageKey( groundId ), 'yes' );
		} catch ( e ) {
			/* Can't persist it — the vote itself still went through server-side. */
		}
	}

	function markVoted( button ) {
		button.disabled = true;
		button.setAttribute( 'aria-pressed', 'true' );
		button.classList.add( 'opacity-60', 'cursor-default' );
		var label = button.querySelector( '[data-ag-vote-label]' );
		if ( label ) {
			label.textContent = 'Voted';
		}
	}

	buttons.forEach( function ( button ) {
		var groundId = button.getAttribute( 'data-ag-vote-ground' );

		if ( hasVoted( groundId ) ) {
			markVoted( button );
			return;
		}

		button.addEventListener( 'click', function () {
			if ( button.disabled ) {
				return;
			}
			button.disabled = true;

			var body = new FormData();
			body.append( 'action', 'ag_vote_ground' );
			body.append( 'nonce', window.agAedVote.nonce );
			body.append( 'ground_id', groundId );

			fetch( window.agAedVote.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: body,
			} )
				.then( function ( response ) { return response.json(); } )
				.then( function ( json ) {
					if ( json && json.success && json.data ) {
						var countEl = document.querySelector( '[data-ag-vote-count="' + groundId + '"]' );
						if ( countEl ) {
							countEl.textContent = json.data.votes;
						}
						rememberVote( groundId );
						markVoted( button );
					} else {
						button.disabled = false; // Rejected (e.g. already-confirmed ground) — don't lock the button on a vote that didn't count.
					}
				} )
				.catch( function () {
					button.disabled = false; // Network hiccup — let them try again.
				} );
		} );
	} );
}() );
