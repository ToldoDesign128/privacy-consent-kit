<?php
/**
 * Lingua dei testi generati: policy, termini e banner, in italiano o in inglese.
 *
 * - La lingua viene da WPML (filtro wpml_current_language, a cui risponde anche Polylang) o, senza
 *   plugin multilingua, da determine_locale(). L'attributo lang="it|en" degli shortcode ha la precedenza.
 * - Tutte le lingue diverse dall'inglese restano in italiano.
 * - I testi restano scritti in italiano nel codice. La traduzione inglese di ciascuno sta in
 *   includes/lang/en.php, nella forma testo italiano => testo inglese: se cambi una frase italiana,
 *   cambia anche la chiave lì, altrimenti nelle pagine inglesi quella frase esce in italiano.
 * - Servizi del catalogo: le varianti inglesi stanno nella chiave 'en' di ciascun servizio
 *   (vedi PCK_Services::localize()).
 */

defined( 'ABSPATH' ) || exit;

class PCK_I18n {

	const MONTHS_EN = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );

	/** Lingua imposta dall'attributo lang di uno shortcode, mentre lo shortcode genera il testo. */
	private static $forced = null;

	/** Dizionario italiano => inglese, caricato alla prima frase da tradurre. */
	private static $en = null;

	/** 'en' o 'it'. */
	public static function lang() {
		if ( null !== self::$forced ) {
			return self::$forced;
		}
		$lang = apply_filters( 'wpml_current_language', null );
		if ( ( ! is_string( $lang ) || '' === $lang || 'all' === $lang ) && function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language();
		}
		if ( ! is_string( $lang ) || '' === $lang || 'all' === $lang ) {
			$lang = determine_locale();
		}
		return self::normalize( $lang );
	}

	/** Lingua imposta dall'attributo lang dello shortcode in corso, o null. */
	public static function forced() {
		return self::$forced;
	}

	public static function is_en() {
		return 'en' === self::lang();
	}

	private static function normalize( $lang ) {
		return 0 === stripos( (string) $lang, 'en' ) ? 'en' : 'it';
	}

	/**
	 * Esegue $callback nella lingua dell'attributo lang dello shortcode, se c'è; altrimenti in quella della pagina.
	 * Serve a ogni shortcode del plugin: [pck_privacy_policy lang="en"].
	 */
	public static function with( $atts, $callback ) {
		$lang = is_array( $atts ) && isset( $atts['lang'] ) ? trim( (string) $atts['lang'] ) : '';
		if ( '' === $lang ) {
			return call_user_func( $callback );
		}
		$previous     = self::$forced;
		self::$forced = self::normalize( $lang );
		try {
			return call_user_func( $callback );
		} finally {
			self::$forced = $previous;
		}
	}

	/** Testo nella lingua corrente: in italiano lo restituisce com'è, in inglese la sua traduzione (o il testo italiano, se manca). */
	public static function t( $text ) {
		if ( ! self::is_en() ) {
			return $text;
		}
		if ( null === self::$en ) {
			self::$en = (array) require PCK_DIR . 'includes/lang/en.php';
		}
		return isset( self::$en[ $text ] ) ? self::$en[ $text ] : $text;
	}

	/** Data 'Y-m-d' come "9 dicembre 2026" o "9 December 2026". */
	public static function date( $ymd ) {
		$ts = strtotime( (string) $ymd );
		$ts = $ts ? $ts : time();
		if ( ! self::is_en() ) {
			return date_i18n( 'j F Y', $ts );
		}
		return date_i18n( 'j', $ts ) . ' ' . self::MONTHS_EN[ (int) date_i18n( 'n', $ts ) - 1 ] . ' ' . date_i18n( 'Y', $ts );
	}

	/**
	 * Durata di un cookie in inglese: prima il dizionario ("il tempo della verifica"), poi le unità
	 * ("sessione o 14 giorni" → "session or 14 days"). Vale anche per i servizi aggiunti con pck_services.
	 */
	public static function duration( $text ) {
		if ( ! self::is_en() ) {
			return $text;
		}
		$translated = self::t( $text );
		if ( $translated !== $text ) {
			return $translated;
		}
		$units = array(
			'minut' => 'minute',
			'or'    => 'hour',
			'giorn' => 'day',
			'settiman' => 'week',
			'mes'   => 'month',
			'ann'   => 'year',
		);
		$text = preg_replace_callback(
			'/\b(\d+)\s+(minut|or|giorn|settiman|mes|ann)[oiae]\b/u',
			function ( $m ) use ( $units ) {
				return $m[1] . ' ' . $units[ $m[2] ] . ( '1' === $m[1] ? '' : 's' );
			},
			$text
		);
		return preg_replace( array( '/\bsessione\b/u', '/\s+o\s+/u' ), array( 'session', ' or ' ), $text );
	}
}
