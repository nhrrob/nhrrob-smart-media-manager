import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

const KEY = 'nhrsmm_theme';
const root = document.documentElement;

// A theme fixed for every NHR screen by another plugin: 'light', 'dark' or
// 'system'. When set, it wins over the saved choice and the toggle is hidden.
const FORCED = [ 'light', 'dark', 'system' ].includes( window.nhrUi?.theme )
	? window.nhrUi.theme
	: '';

// The theme lives on <html> because modals and menus are portalled to <body>,
// outside the app root. For the same reason <body> carries the shared `nhr-app`
// class and `data-theme`, which shared --nhr-* values are keyed on.
function apply( theme ) {
	root.dataset.nhrsmmTheme = theme;
	document.body.classList.add( 'nhr-app' );
	document.body.dataset.theme = theme;
}

// Forced theme, then the saved choice, otherwise follow the operating system.
export function initTheme() {
	let theme = 'system' === FORCED ? '' : FORCED;
	if ( ! FORCED ) {
		try {
			theme = window.localStorage.getItem( KEY ) || '';
		} catch {
			// localStorage unavailable: fall back to the OS setting.
		}
	}
	if ( theme !== 'dark' && theme !== 'light' ) {
		theme = window.matchMedia?.( '(prefers-color-scheme: dark)' ).matches
			? 'dark'
			: 'light';
	}
	apply( theme );
	return theme;
}

export function ThemeToggle() {
	const [ theme, setTheme ] = useState(
		() => root.dataset.nhrsmmTheme || initTheme()
	);

	const toggle = () => {
		const next = theme === 'dark' ? 'light' : 'dark';
		apply( next );
		setTheme( next );
		try {
			window.localStorage.setItem( KEY, next );
		} catch {
			// The choice still applies until the page is reloaded.
		}
	};

	if ( FORCED ) {
		return null;
	}

	const label =
		theme === 'dark'
			? __( 'Switch to light theme', 'nhrrob-smart-media-manager' )
			: __( 'Switch to dark theme', 'nhrrob-smart-media-manager' );

	return (
		<button
			type="button"
			className="btn-icon theme-toggle"
			title={ label }
			aria-label={ label }
			onClick={ toggle }
		>
			<span aria-hidden="true">{ theme === 'dark' ? '☀' : '☾' }</span>
		</button>
	);
}
