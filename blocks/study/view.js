import { renderMarkdown } from './markdown.js';

const GUEST_KEY = 'bibleStudyAI.guestStudies';

/** Creates an element. Strings are added as text, never as HTML. */
function el( tag, props = {}, ...children ) {
	const node = Object.assign( document.createElement( tag ), props );
	node.append( ...children.filter( ( child ) => child !== null ) );
	return node;
}

class Study {
	constructor( root ) {
		this.root = root;
		this.config = JSON.parse( root.dataset.config );
		this.i18n = this.config.i18n;
		this.session = null;
		this.mode = 'chat';

		const find = ( selector ) => root.querySelector( selector );
		this.content = find( '.bsa-content' );
		this.status = find( '.bsa-status' );
		this.head = find( '.bsa-head' );
		this.form = find( '.bsa-form' );
		this.saved = find( '.bsa-saved' );

		if ( this.config.shared ) {
			this.run( async () => this.show( await this.api( `/shared/${ encodeURIComponent( this.config.shared ) }` ) ) );
			return;
		}

		this.input = find( 'textarea' );
		this.form.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			this.submit();
		} );
		this.input.addEventListener( 'keydown', ( event ) => {
			// isComposing: Enter also confirms a word in Chinese, Japanese and Korean input.
			if ( event.key === 'Enter' && ! event.shiftKey && ! event.isComposing ) {
				event.preventDefault();
				this.form.requestSubmit();
			}
		} );
		for ( const button of root.querySelectorAll( '[data-mode]' ) ) {
			button.addEventListener( 'click', () => this.startNew( button.dataset.mode ) );
		}
		this.refreshSaved();
	}

	async api( path, method = 'GET', body = undefined ) {
		const headers = {};
		if ( this.config.nonce ) {
			headers[ 'X-WP-Nonce' ] = this.config.nonce;
		}
		if ( body ) {
			headers[ 'Content-Type' ] = 'application/json';
		}

		// Sites without pretty permalinks have the route in a query string already.
		const url = this.config.root.includes( '?' ) ? this.config.root + path.replace( '?', '&' ) : this.config.root + path;
		const response = await fetch( url, { method, headers, body: body && JSON.stringify( body ) } );
		if ( response.status === 204 ) {
			return null;
		}
		const data = await response.json().catch( () => null );
		if ( ! response.ok || data === null ) {
			throw new Error( data?.message || this.i18n.failed );
		}
		return data;
	}

	/** Runs a task with the form locked, and shows its progress or error in the status line. */
	async run( task, message = '' ) {
		const button = this.form?.querySelector( '[type="submit"]' );
		this.root.classList.toggle( 'is-busy', Boolean( message ) );
		this.status.textContent = message;
		this.status.classList.remove( 'is-error' );
		if ( button ) {
			button.disabled = true;
		}
		try {
			await task();
			if ( this.status.textContent === message ) {
				this.status.textContent = '';
			}
			return true;
		} catch ( error ) {
			// fetch() reports a lost connection as a TypeError with a browser-specific message.
			this.status.textContent = error instanceof TypeError ? this.i18n.failed : error.message;
			this.status.classList.add( 'is-error' );
			return false;
		} finally {
			this.root.classList.remove( 'is-busy' );
			if ( button ) {
				button.disabled = false;
			}
		}
	}

	async submit() {
		const text = this.input.value.trim();
		if ( text.length < 2 || this.root.classList.contains( 'is-busy' ) ) {
			return;
		}
		this.form.before( this.status );
		if ( this.mode === 'plan' ) {
			const days = this.form.querySelector( '.bsa-days input' ).valueAsNumber;
			await this.run( async () => {
				const session = await this.api( '/plans', 'POST', { topic: text, days } );
				this.input.value = '';
				this.remember( session );
				this.show( session );
			}, this.i18n.planning );
			this.refreshSaved();
			return;
		}

		const question = this.message( { role: 'user', content: text } );
		this.content.append( question );
		this.input.value = '';
		const ok = await this.run( async () => {
			const body = { message: text };
			if ( this.session ) {
				body.session = this.session.id;
			}
			const { session, message } = await this.api( '/chat', 'POST', body );
			this.session = session;
			this.remember( session );
			this.renderHead();
			const answer = this.message( message );
			this.content.append( answer );
			answer.scrollIntoView( { block: 'nearest' } );
		}, this.i18n.thinking );

		// Give the question back if no answer arrived, so nothing has to be retyped.
		if ( ! ok && ! question.nextSibling ) {
			question.remove();
			this.input.value = text;
			return;
		}
		this.refreshSaved();
	}

	startNew( mode ) {
		if ( this.root.classList.contains( 'is-busy' ) ) {
			return;
		}
		this.setMode( mode );
		this.session = null;
		this.head.hidden = true;
		this.form.hidden = false;
		this.status.textContent = '';
		this.content.replaceChildren();
		this.input.focus();
	}

	setMode( mode ) {
		this.mode = mode;
		for ( const button of this.root.querySelectorAll( '[data-mode]' ) ) {
			button.setAttribute( 'aria-pressed', String( button.dataset.mode === mode ) );
		}
		for ( const node of this.form.querySelectorAll( '[data-chat]' ) ) {
			node.textContent = node.dataset[ mode ];
		}
		this.form.querySelector( '.bsa-days' ).hidden = mode !== 'plan';
	}

	show( session ) {
		this.session = session;
		if ( this.form ) {
			this.setMode( session.kind );
			this.form.hidden = session.kind === 'plan';
		}
		this.renderHead();
		this.content.replaceChildren(
			...( session.plan ? this.plan( session ) : session.messages.map( ( message ) => this.message( message ) ) )
		);
	}

	renderHead() {
		this.head.hidden = false;
		this.head.querySelector( '.bsa-title' ).textContent = this.session.title;
		if ( this.config.shared ) {
			return;
		}
		const tools = [ this.button( this.i18n.share, () => this.share() ) ];
		if ( this.session.share_token ) {
			tools.push( this.button( this.i18n.stopSharing, () => this.stopSharing() ) );
		}
		tools.push( this.button( this.i18n.delete, () => this.delete() ) );
		this.head.querySelector( '.bsa-tools' ).replaceChildren( ...tools );
	}

	button( label, onClick, props = {} ) {
		const button = el( 'button', { type: 'button', className: 'bsa-link', ...props }, label );
		button.addEventListener( 'click', () => onClick( button ) );
		return button;
	}

	message( { id, role, content, citations = [], feedback = 0 } ) {
		if ( role === 'user' ) {
			return el( 'article', { className: 'bsa-question' }, el( 'h3', {}, this.i18n.you ), el( 'p', {}, content ) );
		}

		const answer = el( 'div', { className: 'bsa-answer-text' }, el( 'h3', {}, this.i18n.assistant ), renderMarkdown( content ) );
		if ( ! this.config.shared ) {
			answer.append( this.answerTools( id, content, feedback ) );
		}
		const passages = citations.length
			? el( 'aside', { className: 'bsa-passages', ariaLabel: this.i18n.passages }, ...citations.map( ( citation ) => this.citation( citation ) ) )
			: null;
		return el( 'article', { className: 'bsa-answer' }, answer, passages );
	}

	answerTools( id, content, feedback ) {
		const rate = ( value, label ) => {
			const button = this.button( label, () =>
				this.run( async () => {
					const next = button.ariaPressed === 'true' ? 0 : value;
					await this.api( `/sessions/${ this.session.id }/messages/${ id }/feedback`, 'POST', { value: next } );
					for ( const other of tools.querySelectorAll( '[aria-pressed]' ) ) {
						other.ariaPressed = String( other === button && next !== 0 );
					}
				} )
			);
			button.ariaPressed = String( feedback === value );
			return button;
		};
		const copy = this.button( this.i18n.copy, async () => {
			await navigator.clipboard.writeText( content );
			copy.textContent = this.i18n.copied;
			setTimeout( () => ( copy.textContent = this.i18n.copy ), 2000 );
		} );
		const tools = el( 'div', { className: 'bsa-tools' }, rate( 1, this.i18n.helpful ), rate( -1, this.i18n.unhelpful ) );
		// The clipboard only exists on https and localhost.
		if ( navigator.clipboard ) {
			tools.append( copy );
		}
		return tools;
	}

	citation( { reference, status, verses } ) {
		return el(
			'details',
			{ className: `bsa-passage is-${ status }`, open: status !== 'verified' },
			el( 'summary', {}, el( 'strong', {}, reference ), ' ', el( 'span', {}, this.i18n[ status ] ) ),
			verses.length ? this.verses( verses ) : null
		);
	}

	verses( verses ) {
		const text = el( 'p', { className: 'bsa-verses' } );
		for ( const { verse, text: words } of verses ) {
			text.append( el( 'sup', {}, String( verse ) ), ` ${ words } ` );
		}
		return text;
	}

	plan( { plan, days_done: done = [] } ) {
		const days = plan.days.map( ( day, index ) => {
			const number = index + 1;
			const label = this.i18n.day.replace( '%d', number );
			let heading = el( 'span', {}, label );
			if ( ! this.config.shared ) {
				const box = el( 'input', { type: 'checkbox', checked: done.includes( number ) } );
				box.addEventListener( 'change', () => this.saveProgress( box ) );
				heading = el( 'label', {}, box, ' ', label );
			}
			return el(
				'li',
				{},
				el( 'h3', {}, heading, ' ', el( 'span', { className: 'bsa-ref' }, day.passage ) ),
				el( 'p', {}, day.focus ),
				el( 'p', { className: 'bsa-reflect' }, day.question ),
				this.config.shared ? null : this.passageReader( day.passage )
			);
		} );
		return [ el( 'p', {}, plan.introduction ), el( 'ol', { className: 'bsa-plan' }, ...days ) ];
	}

	/** A passage that is only fetched when the reader opens it. */
	passageReader( reference ) {
		const body = el( 'div', {}, this.i18n.loading );
		const details = el( 'details', { className: 'bsa-passage' }, el( 'summary', {}, this.i18n.read ), body );
		let loaded = false;
		details.addEventListener( 'toggle', async () => {
			if ( ! details.open || loaded ) {
				return;
			}
			loaded = true;
			try {
				const passage = await this.api( `/passage?reference=${ encodeURIComponent( reference ) }` );
				body.replaceChildren( this.verses( passage.verses ), ...( passage.truncated ? [ el( 'p', {}, this.i18n.cut ) ] : [] ) );
			} catch ( error ) {
				loaded = false;
				body.textContent = error.message;
			}
		} );
		return details;
	}

	async saveProgress( changed ) {
		const boxes = [ ...this.content.querySelectorAll( '.bsa-plan input' ) ];
		const done = boxes.flatMap( ( box, index ) => ( box.checked ? [ index + 1 ] : [] ) );
		const saved = await this.run( () => this.api( `/sessions/${ this.session.id }`, 'POST', { days_done: done } ) );
		if ( ! saved ) {
			changed.checked = ! changed.checked;
		}
	}

	share() {
		this.head.after( this.status );
		return this.run( async () => {
			this.session = { ...this.session, ...( await this.api( `/sessions/${ this.session.id }`, 'POST', { shared: true } ) ) };
			this.renderHead();
			const url = new URL( window.location.href );
			url.hash = '';
			url.searchParams.set( 'bible-study', this.session.share_token );
			try {
				await navigator.clipboard.writeText( url.href );
				this.status.textContent = this.i18n.shareCopied;
			} catch {
				this.status.textContent = `${ this.i18n.shareReady } ${ url.href }`;
			}
		} );
	}

	stopSharing() {
		this.head.after( this.status );
		return this.run( async () => {
			this.session = { ...this.session, ...( await this.api( `/sessions/${ this.session.id }`, 'POST', { shared: false } ) ) };
			this.renderHead();
			this.status.textContent = this.i18n.shareStopped;
		} );
	}

	async delete() {
		// eslint-disable-next-line no-alert -- A native dialog is accessible and enough here.
		if ( ! window.confirm( this.i18n.confirm ) ) {
			return;
		}
		this.head.after( this.status );
		const { id } = this.session;
		await this.run( async () => {
			await this.api( `/sessions/${ id }`, 'DELETE' );
			this.writeGuestStudies( this.guestStudies().filter( ( study ) => study.id !== id ) );
			this.startNew( 'chat' );
		} );
		this.refreshSaved();
	}

	/** Runs in the background. If it fails the list is just out of date, which is not worth an error. */
	async refreshSaved() {
		const studies = this.config.loggedIn ? await this.api( '/sessions' ).catch( () => null ) : this.guestStudies();
		if ( ! studies ) {
			return;
		}
		this.saved.hidden = studies.length === 0;
		this.saved.querySelector( 'ul' ).replaceChildren(
			...studies.map( ( { id, title } ) =>
				el(
					'li',
					{},
					this.button( title, () =>
						this.run( async () => {
							this.show( await this.api( `/sessions/${ id }` ) );
							this.saved.open = false;
						} )
					)
				)
			)
		);
	}

	/** Guests have no account to list studies from, so this browser remembers their IDs. */
	remember( { id, title } ) {
		if ( ! this.config.loggedIn ) {
			this.writeGuestStudies( [ { id, title }, ...this.guestStudies().filter( ( study ) => study.id !== id ) ].slice( 0, 50 ) );
		}
	}

	guestStudies() {
		try {
			return JSON.parse( window.localStorage.getItem( GUEST_KEY ) ) ?? [];
		} catch {
			return [];
		}
	}

	writeGuestStudies( studies ) {
		try {
			window.localStorage.setItem( GUEST_KEY, JSON.stringify( studies ) );
		} catch {
			// Storage is blocked or full. The study still works, it just is not listed later.
		}
	}
}

for ( const root of document.querySelectorAll( '.bsa[data-config]' ) ) {
	new Study( root );
}
