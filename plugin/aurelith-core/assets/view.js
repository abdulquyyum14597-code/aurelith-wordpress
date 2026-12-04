/**
 * One Interactivity API store for every Aurelith block.
 * Basket and compare persist per visitor in localStorage (a convenience, not a record).
 */
import { store, getContext, getElement } from '@wordpress/interactivity';

const KEY = 'aurelith:v1';
const save = () => {
	try { localStorage.setItem( KEY, JSON.stringify( { samples: state.samples, compare: state.compare } ) ); } catch ( e ) {}
};
const idOf = ( c ) => c.id ?? c.item?.id;
const tierText = ( n ) => '$'.repeat( n ) + ' of $$$$';
const decorate = ( s ) => s && { ...s, finishText: s.finishes.join( ', ' ), thickText: s.thickness.join( ', ' ), tierText: tierText( s.tier ) };
const has = ( map, v ) => ! v || Object.prototype.hasOwnProperty.call( map || {}, v );

const { state, actions } = store( 'aurelith', {
	state: {
		get sampleCount() { return state.samples.length; },
		get hasSamples() { return state.samples.length > 0; },
		get noSamples() { return state.samples.length === 0; },
		get sampleItems() { return state.samples.map( ( id ) => decorate( state.surfaces[ id ] ) ).filter( Boolean ); },
		get slotOn() { return getContext().slot < state.samples.length; },
		get slotText() {
			const left = state.maxSamples - state.samples.length;
			return left ? `${ left } of ${ state.maxSamples } free samples left. Cut at 10 x 10 cm, shipped free.` : 'Basket full. Remove one to swap it for another.';
		},
		get inSamples() { return state.samples.includes( idOf( getContext() ) ); },
		get sampleLabel() { return state.samples.includes( getContext().id ) ? 'Sample added' : 'Add a free sample'; },

		get inCompare() { return state.compare.includes( idOf( getContext() ) ); },
		get noCompare() { return state.compare.length === 0; },
		get compareText() { return `${ state.compare.length } of ${ state.maxCompare } picked to compare`; },
		get compareItems() { return state.compare.map( ( id ) => decorate( state.surfaces[ id ] ) ).filter( Boolean ); },
		get cmpClosed() { return ! state.cmpOpen; },
		get noOverlay() { return ! state.drawer && ! state.cmpOpen; },

		// catalog filters
		get isHidden() {
			const s = state.surfaces[ getContext().id ];
			if ( ! s ) return false;
			const f = state.filter;
			return ! ( has( s.colour, f.colour ) && has( s.pattern, f.pattern ) && has( s.collection, f.collection ) && ( ! f.material || s.material.toLowerCase() === f.material ) );
		},
		get visibleCount() {
			const f = state.filter;
			return Object.values( state.surfaces ).filter( ( s ) => has( s.colour, f.colour ) && has( s.pattern, f.pattern ) && has( s.collection, f.collection ) && ( ! f.material || s.material.toLowerCase() === f.material ) ).length;
		},
		get hasVisible() { return state.visibleCount > 0; },
		get pillOn() { const c = getContext(); return state.filter[ c.facet ] === c.value; },

		// product page
		get finishOn() { const c = getContext(); return c.finish === c.opt; },
		get thickOn() { const c = getContext(); return c.thick === c.opt; },
		get tabOn() { const c = getContext(); return c.tab === c.key; },
		get tabOff() { const c = getContext(); return c.tab !== c.key; },

		// room preview (context: bg, room, name live on the .room wrapper)
		get roomOn() { const c = getContext(); return c.room === c.id; },

		// style finder
		get stepOff() { return state.quiz.step !== getContext().step; },
		get quizProgress() { return `${ Math.min( 100, ( state.quiz.step / 3 ) * 100 ) }%`; },
		get quizResults() {
			const q = state.quiz;
			return Object.values( state.surfaces )
				.map( ( s ) => ( { s, score: ( has( s.colour, q.tone ) ? 2 : 0 ) + ( has( s.pattern, q.pattern ) ? 2 : 0 ) + ( s.tier <= q.budget ? 1 : -3 ) } ) )
				.sort( ( a, b ) => b.score - a.score || a.s.tier - b.s.tier )
				.slice( 0, 4 )
				.map( ( r ) => decorate( r.s ) );
		},

		// dealers
		get dealerOff() { const c = getContext(); return !! c.state && c.state !== c.st; },

		// forms
		get formDone() { return getContext().status === 'done'; },
		get notDone() { return getContext().status !== 'done'; },
		get noError() { return getContext().status !== 'error'; },
	},

	actions: {
		toggleSample() {
			const id = idOf( getContext() );
			if ( state.samples.includes( id ) ) {
				state.samples = state.samples.filter( ( x ) => x !== id );
			} else if ( state.samples.length < state.maxSamples ) {
				state.samples = [ ...state.samples, id ];
				state.drawer = true;
			} else {
				state.drawer = true; // full: open the basket so the visitor can swap
			}
			save();
		},
		removeSample() {
			const id = idOf( getContext() );
			state.samples = state.samples.filter( ( x ) => x !== id );
			save();
		},
		toggleCompare() {
			const id = idOf( getContext() );
			if ( state.compare.includes( id ) ) state.compare = state.compare.filter( ( x ) => x !== id );
			else state.compare = [ ...state.compare.slice( -( state.maxCompare - 1 ) ), id ]; // keep the newest three
			save();
		},
		clearCompare() { state.compare = []; save(); },
		openCompare() { state.cmpOpen = true; },
		openDrawer() { state.drawer = true; },
		closeAll() { state.drawer = false; state.cmpOpen = false; },
		onKey( e ) { if ( e.key === 'Escape' ) actions.closeAll(); },

		setFilter() {
			const c = getContext();
			state.filter = { ...state.filter, [ c.facet ]: c.value };
			const url = new URL( location.href );
			c.value ? url.searchParams.set( c.facet, c.value ) : url.searchParams.delete( c.facet );
			history.replaceState( null, '', url );
		},
		clearFilters() {
			state.filter = { collection: '', colour: '', pattern: '', material: '' };
			history.replaceState( null, '', location.pathname );
		},

		pickFinish() { const c = getContext(); c.finish = c.opt; },
		pickThick() { const c = getContext(); c.thick = c.opt; },
		pickTab() { const c = getContext(); c.tab = c.key; },
		pickRoom() {
			const c = getContext();
			const s = state.surfaces[ c.id ];
			if ( ! s ) return;
			c.room = s.id; c.bg = `url(${ s.img })`; c.name = `${ s.code } ${ s.name }`;
		},

		answer() {
			const c = getContext();
			state.quiz = { ...state.quiz, [ c.key ]: c.key === 'budget' ? Number( c.value ) : c.value, step: state.quiz.step + 1 };
		},
		quizBack() { state.quiz = { ...state.quiz, step: Math.max( 0, state.quiz.step - 1 ) }; },
		quizReset() { state.quiz = { step: 0, tone: '', pattern: '', budget: 0 }; },

		pickState( e ) { getContext().state = e.target.value; },

		toggleTheme() {
			const root = document.documentElement;
			const dark = root.dataset.theme ? root.dataset.theme === 'dark' : matchMedia( '(prefers-color-scheme: dark)' ).matches;
			root.dataset.theme = dark ? 'light' : 'dark';
			try { localStorage.setItem( 'aurelith:theme', root.dataset.theme ); } catch ( e ) {}
		},

		*submit( e ) {
			e.preventDefault();
			const c = getContext();
			const form = getElement().ref;
			const data = Object.fromEntries( new FormData( form ) );
			if ( ! /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test( data.email || '' ) ) {
				c.status = 'error'; c.msg = 'Enter an email address like name@example.com.'; return;
			}
			if ( c.kind === 'samples' && ! state.samples.length ) {
				c.status = 'error'; c.msg = 'Add at least one surface to your basket first.'; return;
			}
			c.busy = true;
			try {
				const res = yield fetch( state.endpoint, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify( { ...data, kind: c.kind, samples: c.kind === 'samples' ? state.samples : [] } ),
				} );
				const json = yield res.json();
				if ( ! res.ok ) throw new Error( json.message || 'Something went wrong.' );
				c.status = 'done';
				c.msg = { samples: 'Requested. Your samples would ship within two working days.', contact: 'Sent. We reply within one working day.', newsletter: 'Subscribed. One email a month, no more.' }[ c.kind ];
				if ( c.kind === 'samples' ) { state.samples = []; save(); }
			} catch ( err ) {
				c.status = 'error'; c.msg = err.message;
			} finally {
				c.busy = false;
			}
		},
	},

	callbacks: {
		restore() {
			try {
				const saved = JSON.parse( localStorage.getItem( KEY ) || '{}' );
				const valid = ( ids ) => ( Array.isArray( ids ) ? ids.filter( ( id ) => state.surfaces[ id ] ) : [] );
				state.samples = valid( saved.samples ).slice( 0, state.maxSamples );
				state.compare = valid( saved.compare ).slice( 0, state.maxCompare );
			} catch ( e ) {}
		},
	},
} );
