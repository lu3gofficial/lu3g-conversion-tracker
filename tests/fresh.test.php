<?php
/**
 * Prove del container nuovo (LU3G_CT_GTM::container( true ), 1.4.0). Da riga di comando: php tests/fresh.test.php
 * Impostazioni inventate (nessun dato reale). WordPress simulato con il minimo indispensabile.
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'LU3G_CT_PATH', dirname( __DIR__ ) . '/' );

$GLOBALS['opt'] = array();
function get_option( $k, $d = false ) {
	return $GLOBALS['opt'] ?: $d;
}
function update_option( $k, $v ) {
	$GLOBALS['opt'] = $v;
	return true;
}
function __( $s ) {
	return $s;
}
function sanitize_textarea_field( $s ) {
	return (string) $s;
}
final class LU3G_CT_Forms {
	public static function all() {
		return array();
	}
}
require LU3G_CT_PATH . 'includes/class-validate.php';
require LU3G_CT_PATH . 'includes/class-settings.php';
require LU3G_CT_PATH . 'includes/class-gtm.php';

$fail = 0;
$n    = 0;
function ok( $cond, $msg ) {
	global $fail, $n;
	$n++;
	if ( ! $cond ) {
		$fail++;
		echo "✗ $msg\n";
	} else {
		echo "✓ $msg\n";
	}
}
function setup( array $over ) {
	$GLOBALS['opt'] = array_merge( LU3G_CT_Settings::defaults(), $over );
	$c              = LU3G_CT_GTM::container( true );
	$v              = $c['containerVersion'];
	$tags           = array();
	foreach ( $v['tag'] as $t ) {
		$tags[ $t['name'] ] = $t;
	}
	return array( $c, $v, $tags );
}
function param( $t, $k ) {
	foreach ( $t['parameter'] as $p ) {
		if ( $p['key'] === $k ) {
			return $p['value'] ?? null;
		}
	}
	return null;
}
/** Ogni attivatore usato da un tag esiste (o è di sistema) e ogni variabile {{…}} usata è definita o integrata. */
function coherent( $v ) {
	$trig = array_column( $v['trigger'], 'triggerId' );
	$sys  = array( '2147479553', '2147479572', '2147479573' );
	foreach ( $v['tag'] as $t ) {
		foreach ( $t['firingTriggerId'] as $id ) {
			if ( ! in_array( $id, $trig, true ) && ! in_array( $id, $sys, true ) ) {
				return 'attivatore mancante ' . $id . ' in ' . $t['name'];
			}
		}
	}
	$vars = array_merge( array_column( $v['variable'], 'name' ), array( 'Event', '_event' ) );
	preg_match_all( '/\{\{([^}]+)\}\}/', json_encode( $v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), $m );
	foreach ( array_unique( $m[1] ) as $name ) {
		if ( ! in_array( $name, $vars, true ) ) {
			return 'variabile non definita {{' . $name . '}}';
		}
	}
	$tpl = array();
	foreach ( $v['customTemplate'] as $x ) {
		$tpl[] = 'cvt_' . LU3G_CT_GTM::CONTAINER . '_' . $x['templateId'];
		if ( ! empty( $x['galleryReference']['galleryTemplateId'] ) ) {
			$tpl[] = 'cvt_' . $x['galleryReference']['galleryTemplateId'];
		}
	}
	foreach ( $v['tag'] as $t ) {
		if ( 0 === strpos( $t['type'], 'cvt_' ) && ! in_array( $t['type'], $tpl, true ) ) {
			return 'modello mancante per ' . $t['name'];
		}
	}
	return '';
}

// 1) Birrificio: Iubenda sul sito, GA4 + Ads con etichette + Meta.
list( $c, $v, $tags ) = setup(
	array(
		'container_id'  => 'GTM-ABCD123',
		'gtm_ga4_id'    => 'G-TEST12345',
		'gtm_ads_id'    => '123456789',
		'gtm_labels'    => array( 'lead' => 'LblLead', 'contact_whatsapp' => 'LblContact', 'contact_phone' => 'LblContact', 'contact_email' => 'LblContact' ),
		'meta_pixel_id' => '1234567890123',
		'gtm_iubenda'   => 'site',
	)
);
$json = json_encode( $c );
ok( false === strpos( $json, 'SOSTITUISCI' ), 'nessun SOSTITUISCI nel container nuovo completo' );
ok( 'GTM-ABCD123' === $v['container']['publicId'], 'publicId = ID del container impostato' );
ok( isset( $tags['LU3G - GA4 - Tag Google'] ) && 'googtag' === $tags['LU3G - GA4 - Tag Google']['type'] && 'G-TEST12345' === param( $tags['LU3G - GA4 - Tag Google'], 'tagId' ), 'tag Google di GA4 con l\'ID' );
ok( array( LU3G_CT_GTM::INIT ) === $tags['LU3G - GA4 - Tag Google']['firingTriggerId'], 'tag Google su Inizializzazione - Tutte le pagine' );
ok( isset( $tags['LU3G - GA4 - eventi form'], $tags['LU3G - GA4 - contact_click'] ), 'eventi GA4 presenti' );
ok( isset( $tags['LU3G - Google Ads - conversioni'] ), 'conversione Google Ads presente' );
ok( isset( $tags['LU3G - Meta - Pixel base'], $tags['LU3G - Meta - Lead'], $tags['LU3G - Meta - Contact'] ), 'tag Meta presenti' );
ok( 'NEEDED' === $tags['LU3G - Meta - Pixel base']['consentSettings']['consentStatus'], 'pixel Meta solo con il consenso' );
ok( ! preg_grep( '/iubenda/i', array_keys( $tags ) ), 'Iubenda sul sito: nessun tag Iubenda nel container' );
ok( 2 === count( $v['customTemplate'] ), 'solo i due modelli LU3G (niente modello Iubenda)' );
ok( isset( $tags['LU3G - Linker conversioni'] ) && 'false' === param( $tags['LU3G - Linker conversioni'], 'enableCrossDomain' ), 'linker senza altri domini' );
$cons = null;
foreach ( $v['trigger'] as $t ) {
	if ( 'LU3G - eventi del CMP (ponte consenso)' === $t['name'] ) {
		$cons = $t['customEventFilter'][0]['parameter'][1]['value'];
	}
}
ok( $cons && preg_match( '/' . $cons . '/', 'lu3g_consent_update' ) && preg_match( '/' . $cons . '/', 'iubenda_consent_given' ) && ! preg_match( '/' . $cons . '/', 'lead_submit' ), 'attivatore del consenso: lu3g_consent_update e iubenda_*, non gli altri eventi' );
ok( in_array( $tags['LU3G - Meta - Pixel base']['firingTriggerId'][1] ?? '', array_column( $v['trigger'], 'triggerId' ), true ), 'pixel Meta riprova sugli eventi del consenso' );
ok( '' === coherent( $v ), 'attivatori, variabili e modelli coerenti ' . coherent( $v ) );
$ids = array_merge( array_column( $v['tag'], 'tagId' ) );
ok( count( $ids ) === count( array_unique( $ids ) ), 'ID dei tag unici' );

// 2) Iubenda dentro GTM, con il codice incollato intero.
$GLOBALS['opt'] = LU3G_CT_Settings::defaults();
$err            = LU3G_CT_Settings::save( array( 'gtm_iubenda' => 'gtm', 'gtm_iubenda_url' => '<script type="text/javascript" src="https://embeds.iubenda.com/widgets/e7d7f744-c9e4-4c8c-beed-5556b464e6eb.js"></script>', 'gtm_ga4_id' => 'g-test12345' ) );
ok( ! $err, 'salvataggio del codice Iubenda intero senza errori' );
ok( 'https://embeds.iubenda.com/widgets/e7d7f744-c9e4-4c8c-beed-5556b464e6eb.js' === $GLOBALS['opt']['gtm_iubenda_url'], 'dal codice incollato resta solo l\'indirizzo del widget' );
$err = LU3G_CT_Settings::save( array( 'gtm_iubenda_url' => 'https://cdn.iubenda.com/cs/iubenda_cs.js' ) );
ok( isset( $err['gtm_iubenda_url'] ), 'codice Iubenda vecchio/non valido rifiutato' );
$c    = LU3G_CT_GTM::container( true );
$v    = $c['containerVersion'];
$tags = array_column( $v['tag'], null, 'name' );
$iub  = $tags['LU3G - Iubenda (banner dei cookie)'] ?? null;
ok( $iub && 'cvt_KFGZD' === $iub['type'], 'tag Iubenda con il modello della Galleria' );
ok( $iub && array( LU3G_CT_GTM::CONSENT_INIT ) === $iub['firingTriggerId'], 'Iubenda su Inizializzazione consenso' );
ok( $iub && 'true' === param( $iub, 'emitGtmEvents' ) && 'denied' === param( $iub, 'purposeAdvertising' ) && 'jeeg' === param( $iub, 'embedCS' ), 'Iubenda: eventi in GTM, tutto negato di serie, codice unico' );
$tpl = array_column( $v['customTemplate'], null, 'name' );
ok( isset( $tpl['iubenda Privacy Controls and Cookie Solution']['galleryReference']['galleryTemplateId'] ) && strlen( $tpl['iubenda Privacy Controls and Cookie Solution']['templateData'] ) > 10000, 'modello Iubenda incluso con riferimento alla Galleria' );
ok( ! isset( $tags['LU3G - Google Ads - conversioni'] ) && ! in_array( 'LU3G - Ads Conversion ID', array_column( $v['variable'], 'name' ), true ), 'senza ID Ads: niente tag né variabili Ads' );
ok( ! isset( $tags['LU3G - Meta - Lead'] ), 'senza pixel: niente tag Meta' );
ok( false === strpos( json_encode( $c ), 'SOSTITUISCI' ), 'nessun SOSTITUISCI anche con solo GA4' );
ok( '' === coherent( $v ), 'coerente anche con Iubenda in GTM ' . coherent( $v ) );

// 3) Problemi prima del download.
$GLOBALS['opt'] = LU3G_CT_Settings::defaults();
ok( (bool) LU3G_CT_GTM::fresh_problems(), 'senza nessun ID il download è bloccato' );
$GLOBALS['opt'] = array_merge( LU3G_CT_Settings::defaults(), array( 'gtm_ads_id' => '123456789' ) );
ok( (bool) preg_grep( '/etichett/', LU3G_CT_GTM::fresh_problems() ), 'ID Ads senza etichette segnalato' );
$GLOBALS['opt'] = array_merge( LU3G_CT_Settings::defaults(), array( 'gtm_ga4_id' => 'G-TEST12345', 'gtm_iubenda' => 'gtm' ) );
ok( (bool) preg_grep( '/Iubenda/', LU3G_CT_GTM::fresh_problems() ), 'Iubenda dentro GTM senza codice segnalato' );

// 4) Linker con domini.
$GLOBALS['opt'] = array_merge( LU3G_CT_Settings::defaults(), array( 'gtm_ga4_id' => 'G-TEST12345' ) );
$err            = LU3G_CT_Settings::save( array( 'gtm_linker_domains' => 'https://Shop.esempio.it/carrello, esempio.com' ) );
ok( ! $err && 'shop.esempio.it, esempio.com' === $GLOBALS['opt']['gtm_linker_domains'], 'domini del linker ripuliti' );
$tags = array_column( LU3G_CT_GTM::container( true )['containerVersion']['tag'], null, 'name' );
ok( 'true' === param( $tags['LU3G - Linker conversioni'], 'enableCrossDomain' ) && 'shop.esempio.it, esempio.com' === param( $tags['LU3G - Linker conversioni'], 'linkerDomains' ), 'linker tra domini attivo con i domini' );
$err = LU3G_CT_Settings::save( array( 'gtm_linker_domains' => 'non un dominio' ) );
ok( isset( $err['gtm_linker_domains'] ), 'dominio non valido rifiutato' );

// 5) Il file "solo LU3G" (non nuovo) resta com'era: SOSTITUISCI se mancano gli ID, nessun tag Google né Iubenda.
$GLOBALS['opt'] = array_merge( LU3G_CT_Settings::defaults(), array( 'gtm_iubenda' => 'gtm', 'gtm_iubenda_url' => 'https://embeds.iubenda.com/widgets/e7d7f744-c9e4-4c8c-beed-5556b464e6eb.js' ) );
$c    = LU3G_CT_GTM::container();
$tags = array_column( $c['containerVersion']['tag'], null, 'name' );
ok( false !== strpos( json_encode( $c ), 'G-SOSTITUISCI' ), 'file solo LU3G: segnaposto come prima' );
ok( ! isset( $tags['LU3G - GA4 - Tag Google'] ) && ! isset( $tags['LU3G - Iubenda (banner dei cookie)'] ), 'file solo LU3G: niente tag Google né Iubenda' );

// 6) LU3G Booking attivo (1.5.0): purchase delle prenotazioni pagate in GA4, Ads (chiave booking) e Meta.
if ( ! defined( 'LU3G_BOOKING_VERSION' ) ) {
	define( 'LU3G_BOOKING_VERSION', 'test' );
}
list( $c, $v, $tags ) = setup(
	array(
		'gtm_ga4_id'    => 'G-TEST12345',
		'gtm_ads_id'    => '123456789',
		'gtm_labels'    => array( 'lead' => 'AbC-lead', 'booking' => 'AbC-book' ),
		'meta_pixel_id' => '1234567890',
	)
);
ok( '' === coherent( $v ), 'prenotazioni: container coerente ' . coherent( $v ) );
$ga4b = $tags['LU3G - GA4 - prenotazione pagata'] ?? null;
ok( $ga4b && '{{Event}}' === param( $ga4b, 'eventName' ), 'prenotazioni: tag GA4 purchase presente' );
ok( $ga4b && false !== strpos( json_encode( $ga4b ), 'transaction_id' ), 'prenotazioni: GA4 riceve transaction_id' );
ok( isset( $tags['LU3G - Meta - Purchase'] ), 'prenotazioni: Meta Purchase con il pixel' );
$trig = array_column( $v['trigger'], null, 'name' );
ok( isset( $trig['LU3G - prenotazioni pagate (produzione)'] ), 'prenotazioni: attivatore di produzione' );
$ads = json_encode( $trig['LU3G - conversioni Google Ads (produzione)'] ?? array() );
ok( false !== strpos( $ads, 'purchase' ) && false !== strpos( $ads, 'booking' ), 'prenotazioni: conversione Ads sulla chiave booking' );
ok( false === strpos( json_encode( $ga4b ), 'user_data' ), 'prenotazioni: GA4 senza dati forniti dall\'utente' );

echo "\n$n prove, $fail fallite\n";
exit( $fail ? 1 : 0 );
