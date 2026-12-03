<?php
/**
 * Fichier des élèves et relances automatiques.
 *
 * - Une table {prefix}clara_eleves garde une ligne par adresse e-mail : nom, téléphone,
 *   nombre de réservations, date de la dernière réservation et du dernier cours réservé.
 * - Elle est recalculée chaque nuit (vers 3 h) à partir des réservations du site.
 * - Des règles réglables dans Réservations › Relances envoient un e-mail aux élèves qui
 *   ne viennent plus (ex. : au moins 4 réservations, aucun cours depuis 6 semaines).
 *   Un élève reçoit au plus une relance par absence : il faut qu'il revienne au cours
 *   pour pouvoir en recevoir une autre. Chaque e-mail contient un lien de désinscription.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Clara_Eleves {

	const DB_VERSION = '1';
	const HOOK       = 'clara_eleves_nuit';
	const OPT        = 'clara_relances';
	const CONSERVER  = 3; // années de conservation après le dernier cours

	public static function init() {
		add_action( 'init', array( __CLASS__, 'installer' ), 20 ); // après l'enregistrement des réservations
		add_action( 'init', array( __CLASS__, 'planifier' ) );
		add_action( self::HOOK, array( __CLASS__, 'nuit' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menus' ), 20 );
		add_action( 'admin_post_clara_eleves_maj', array( __CLASS__, 'action_maj' ) );
		add_action( 'admin_post_clara_eleves_stop', array( __CLASS__, 'action_stop' ) );
		add_action( 'admin_post_clara_eleves_csv', array( __CLASS__, 'action_csv' ) );
		add_action( 'admin_post_clara_relances_save', array( __CLASS__, 'action_save' ) );
		add_action( 'admin_post_clara_relances_essai', array( __CLASS__, 'action_essai' ) );
		add_action( 'template_redirect', array( __CLASS__, 'desinscription' ), 0 );
		add_filter( 'the_content', array( __CLASS__, 'confidentialite' ) );
	}

	public static function table() { global $wpdb; return $wpdb->prefix . 'clara_eleves'; }

	/* ---------- table : créée ou mise à jour automatiquement (le site est mis à jour par FTP, sans réactivation) ---------- */

	public static function installer() {
		if ( get_option( 'clara_eleves_db' ) === self::DB_VERSION ) { return; }
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		dbDelta( "CREATE TABLE {$t} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  email varchar(190) NOT NULL,
  prenom varchar(120) NOT NULL DEFAULT '',
  nom varchar(120) NOT NULL DEFAULT '',
  telephone varchar(30) NOT NULL DEFAULT '',
  nb_resa int(10) unsigned NOT NULL DEFAULT 0,
  premiere_resa date DEFAULT NULL,
  derniere_resa date DEFAULT NULL,
  dernier_cours date DEFAULT NULL,
  relance_le datetime DEFAULT NULL,
  relance_regle varchar(190) NOT NULL DEFAULT '',
  nb_relances int(10) unsigned NOT NULL DEFAULT 0,
  desinscrit_le datetime DEFAULT NULL,
  maj_le datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY email (email),
  KEY dernier_cours (dernier_cours)
) " . $wpdb->get_charset_collate() . ';' );
		update_option( 'clara_eleves_db', self::DB_VERSION, false );
		if ( ! get_option( self::OPT ) ) { add_option( self::OPT, self::defaults(), '', 'no' ); }
		self::maj(); // premier remplissage tout de suite, sans attendre la nuit
	}

	/* ---------- tâche de nuit : vers 3 h (heure de Paris), puis toutes les 24 h ---------- */

	public static function planifier() {
		if ( wp_next_scheduled( self::HOOK ) ) { return; }
		$tz = new DateTimeZone( Clara_Reservation::TZ );
		$d  = new DateTime( 'tomorrow 03:00', $tz );
		wp_schedule_event( $d->getTimestamp(), 'daily', self::HOOK );
	}

	public static function nuit() {
		self::maj();
		self::envoyer();
	}

	/* ---------- recalcul du fichier à partir des réservations ---------- */

	public static function maj() {
		global $wpdb;
		$t      = self::table();
		$now    = current_time( 'mysql' );
		$limite = wp_date( 'Y-m-d', strtotime( '-' . self::CONSERVER . ' years' ) );
		$ids   = get_posts( array( 'post_type' => Clara_Reservation::CPT, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'ASC', 'no_found_rows' => true, 'suppress_filters' => true ) );
		$eleves = array();
		foreach ( $ids as $id ) {
			$m     = function ( $k ) use ( $id ) { return trim( (string) get_post_meta( $id, $k, true ) ); };
			$email = strtolower( $m( 'email' ) );
			if ( ! is_email( $email ) ) { continue; }
			$cours = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $m( 'date' ) ) ? $m( 'date' ) : null;
			$resa  = get_post_time( 'Y-m-d', false, $id );
			if ( ! isset( $eleves[ $email ] ) ) { $eleves[ $email ] = array( 'n' => 0, 'premiere' => $resa, 'derniere' => $resa, 'cours' => null ); }
			$e = &$eleves[ $email ];
			$e['n']++;
			// les réservations sont lues de la plus ancienne à la plus récente : on garde les dernières coordonnées
			$e['prenom'] = $m( 'prenom' ); $e['nom'] = $m( 'nom' ); $e['tel'] = $m( 'telephone' );
			if ( $resa < $e['premiere'] ) { $e['premiere'] = $resa; }
			if ( $resa > $e['derniere'] ) { $e['derniere'] = $resa; }
			if ( $cours && ( ! $e['cours'] || $cours > $e['cours'] ) ) { $e['cours'] = $cours; }
			unset( $e );
		}
		foreach ( $eleves as $email => $e ) {
			$fin = $e['cours'] ? max( $e['cours'], $e['derniere'] ) : $e['derniere'];
			if ( $fin < $limite ) { continue; } // plus de 3 ans sans cours : on ne garde pas
			$wpdb->query( $wpdb->prepare(
				"INSERT INTO {$t} (email, prenom, nom, telephone, nb_resa, premiere_resa, derniere_resa, dernier_cours, maj_le) VALUES (%s, %s, %s, %s, %d, %s, %s, " . ( $e['cours'] ? '%s' : 'NULL' ) . ', %s)
				ON DUPLICATE KEY UPDATE prenom = VALUES(prenom), nom = VALUES(nom), telephone = VALUES(telephone), nb_resa = VALUES(nb_resa), premiere_resa = VALUES(premiere_resa), derniere_resa = VALUES(derniere_resa), dernier_cours = VALUES(dernier_cours), maj_le = VALUES(maj_le)',
				array_merge( array( $email, mb_substr( $e['prenom'], 0, 120 ), mb_substr( $e['nom'], 0, 120 ), mb_substr( $e['tel'], 0, 30 ), $e['n'], $e['premiere'], $e['derniere'] ), $e['cours'] ? array( $e['cours'] ) : array(), array( $now ) )
			) );
		}
		// élèves dont toutes les réservations ont été annulées : gardés (pour la désinscription) mais à zéro
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET nb_resa = 0, maj_le = %s WHERE maj_le IS NULL OR maj_le < %s", $now, $now ) );
		// durée de conservation : 3 ans après le dernier cours (ou la dernière réservation)
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE GREATEST(COALESCE(dernier_cours, '1970-01-01'), COALESCE(derniere_resa, '1970-01-01')) < %s", $limite ) );
		update_option( 'clara_eleves_maj', $now, false );
		return count( $eleves );
	}

	/* ---------- règles de relance ---------- */

	public static function defaults() {
		return array(
			'max_nuit' => 20,
			'regles'   => array(
				array(
					'actif'   => 1,
					'nom'     => 'Élèves réguliers qui ne viennent plus',
					'min'     => 4,
					'max'     => 0,
					'jours'   => 42,
					'objet'   => 'Des nouvelles des cours de yoga',
					'titre'   => 'Votre dernier cours date du {dernier_cours}.',
					'message' => "J'espère que tout va bien pour vous. Les cours continuent, et votre place vous attend quand vous voudrez revenir sur le tapis.\n\nLe planning des prochaines semaines est sur le site.",
				),
				array(
					'actif'   => 0,
					'nom'     => 'Venus une seule fois',
					'min'     => 1,
					'max'     => 1,
					'jours'   => 30,
					'objet'   => 'Après votre premier cours',
					'titre'   => 'Merci pour votre premier cours, le {dernier_cours}.',
					'message' => "J'espère qu'il vous a plu. Si vous avez une question sur la pratique ou sur les cours, répondez simplement à cet e-mail.\n\nVous retrouverez les prochains cours sur le site.",
				),
			),
		);
	}

	public static function reglages() {
		$o = get_option( self::OPT );
		if ( ! is_array( $o ) || ! isset( $o['regles'] ) ) { $o = self::defaults(); }
		return wp_parse_args( $o, self::defaults() );
	}

	/* élèves qui recevraient une relance aujourd'hui, règle par règle (la première règle qui correspond l'emporte) */
	public static function candidats( $regles = null ) {
		global $wpdb;
		$t = self::table();
		if ( null === $regles ) { $regles = self::reglages()['regles']; }
		$out = array(); $deja = array();
		foreach ( $regles as $i => $r ) {
			$out[ $i ] = array();
			if ( empty( $r['actif'] ) || (int) $r['jours'] < 1 ) { continue; }
			$avant = wp_date( 'Y-m-d', strtotime( '-' . (int) $r['jours'] . ' days' ) );
			$sql   = "SELECT * FROM {$t} WHERE desinscrit_le IS NULL AND dernier_cours IS NOT NULL AND dernier_cours <= %s AND nb_resa >= %d"
				. ( (int) $r['max'] > 0 ? ' AND nb_resa <= ' . (int) $r['max'] : '' )
				. ' AND (relance_le IS NULL OR DATE(relance_le) < dernier_cours) ORDER BY dernier_cours DESC';
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( $sql, $avant, max( 1, (int) $r['min'] ) ) ) as $row ) {
				if ( isset( $deja[ $row->email ] ) ) { continue; }
				$deja[ $row->email ] = 1;
				$out[ $i ][] = $row;
			}
		}
		return $out;
	}

	public static function envoyer() {
		global $wpdb;
		$o = self::reglages(); $max = max( 1, (int) $o['max_nuit'] ); $n = 0; $liste = array();
		foreach ( self::candidats( $o['regles'] ) as $i => $rows ) {
			foreach ( $rows as $row ) {
				if ( $n >= $max ) { break 2; } // le reste partira la nuit suivante
				if ( self::mail( $o['regles'][ $i ], $row ) ) {
					$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . ' SET relance_le = %s, relance_regle = %s, nb_relances = nb_relances + 1 WHERE id = %d', current_time( 'mysql' ), mb_substr( $o['regles'][ $i ]['nom'], 0, 190 ), $row->id ) );
					$liste[] = trim( $row->prenom . ' ' . $row->nom ) . ' (' . $row->email . ') · ' . $o['regles'][ $i ]['nom'];
					$n++;
				}
			}
		}
		if ( $liste ) {
			wp_mail( Clara_Reservation::opt( 'email' ), 'relances envoyées : ' . count( $liste ),
				"cette nuit, le site a envoyé un e-mail pour inviter à revenir aux cours :\n\n- " . implode( "\n- ", $liste ) . "\n\nles élèves et les règles : " . admin_url( 'edit.php?post_type=' . Clara_Reservation::CPT . '&page=clara-relances' ),
				array( 'Content-Type: text/plain; charset=UTF-8' ) );
		}
		return $n;
	}

	private static function remplir( $s, $row ) {
		return strtr( (string) $s, array(
			'{prenom}'        => (string) $row->prenom,
			'{nom}'           => (string) $row->nom,
			'{nb_cours}'      => (string) (int) $row->nb_resa,
			'{dernier_cours}' => $row->dernier_cours ? Clara_Reservation::date_an( $row->dernier_cours ) : '',
		) );
	}

	public static function mail( $r, $row, $to = null ) {
		$stop   = self::stop_url( $row );
		$titre  = self::remplir( $r['titre'], $row );
		$paras  = array_filter( array_map( 'trim', preg_split( "/\n\s*\n/", self::remplir( str_replace( "\r", '', $r['message'] ), $row ) ) ), 'strlen' );
		$after  = '';
		foreach ( $paras as $p ) { $after .= '<p style="margin:0 0 18px">' . nl2br( esc_html( $p ) ) . '</p>'; }
		$after .= '<p style="margin:0 0 18px"><a href="' . esc_url( home_url( '/' ) ) . '" style="display:inline-block;border:1px solid #24201D;padding:10px 22px;color:#24201D;text-decoration:none;font-size:17px">Réserver un cours</a></p>';
		$after .= '<p style="margin:0">Pour toute question, répondez simplement à cet e-mail ou appelez le ' . esc_html( Clara_Reservation::TEL ) . '.</p>';
		$foot   = '<p style="margin:14px 0 0;font-size:14px;line-height:1.4">Vous recevez ce message car vous avez réservé un cours sur ce site. <a href="' . esc_url( $stop ) . '" style="color:#24201D;text-decoration:underline">Ne plus recevoir ces messages</a>.</p>';
		$html   = Clara_Reservation::mail_html( 'Bonjour ' . esc_html( $row->prenom ) . ',', $titre, array(), $after, '', $foot );
		$text   = 'Bonjour ' . $row->prenom . ",\n\n" . $titre . "\n\n" . implode( "\n\n", $paras ) . "\n\nRéserver un cours : " . home_url( '/' ) . "\n\nPour toute question, répondez simplement à cet e-mail ou appelez le " . Clara_Reservation::TEL . ".\n\nÀ bientôt,\nClara\n\n--\nVous recevez ce message car vous avez réservé un cours sur ce site. Ne plus recevoir ces messages : " . $stop;
		return Clara_Reservation::send_pretty( $to ? $to : $row->email, self::remplir( $r['objet'], $row ), $html, $text, array(
			'Reply-To: Clara Pilato <' . Clara_Reservation::opt( 'email' ) . '>',
			'List-Unsubscribe: <' . $stop . '>',
			'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
		) );
	}

	/* ---------- désinscription : lien dans chaque relance ---------- */

	private static function cle( $id, $email ) { return substr( wp_hash( 'clara_stop_' . (int) $id . '|' . strtolower( $email ) ), 0, 20 ); }

	public static function stop_url( $row ) {
		return add_query_arg( array( 'clara_stop' => (int) $row->id, 'k' => self::cle( $row->id, $row->email ) ), home_url( '/' ) );
	}

	public static function desinscription() {
		if ( ! isset( $_GET['clara_stop'], $_GET['k'] ) ) { return; }
		global $wpdb;
		$id  = (int) $_GET['clara_stop'];
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
		$ok  = $row && hash_equals( self::cle( $row->id, $row->email ), (string) wp_unslash( $_GET['k'] ) );
		nocache_headers();
		if ( $ok && 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) {
			// confirmé (bouton de la page, ou désinscription en un clic depuis la messagerie)
			if ( ! $row->desinscrit_le ) { $wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . ' SET desinscrit_le = %s WHERE id = %d', current_time( 'mysql' ), $id ) ); }
			self::page( 'C\'est noté.', 'Vous ne recevrez plus ces messages. Les e-mails liés à vos réservations (confirmation, annulation) continuent d\'arriver normalement.' );
		}
		if ( ! $ok ) { status_header( 404 ); self::page( 'Lien introuvable.', 'Ce lien n\'est plus valable. Pour ne plus recevoir de messages, répondez simplement à l\'un de nos e-mails.' ); }
		if ( $row->desinscrit_le ) { self::page( 'C\'est déjà fait.', 'Vous ne recevez plus ces messages.' ); }
		// la page demande une confirmation : les antivirus des messageries ouvrent les liens tout seuls
		self::page( 'Ne plus recevoir ces messages ?', 'Clara vous écrit de temps en temps pour vous inviter à revenir aux cours. Les e-mails liés à vos réservations continueront d\'arriver normalement.',
			'<form method="post"><button type="submit">confirmer</button></form>' );
	}

	private static function page( $titre, $texte, $plus = '' ) {
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>clara pilato</title>'
			. '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&display=swap">'
			. '<style>html,body{text-transform:lowercase}body{margin:0;background:#FBF9F6;color:#24201D;font-family:"Cormorant Garamond",Garamond,"Times New Roman",serif;font-size:16px;line-height:1.35}main{max-width:520px;margin:0 auto;padding:40px 16px}header{padding-bottom:14px;border-bottom:1px solid #E4DED6;margin-bottom:32px}h1{font-size:19px;font-weight:400;margin:0 0 14px}p{margin:0 0 18px}a{color:inherit}button{font:inherit;color:inherit;background:none;border:1px solid #24201D;padding:8px 22px;cursor:pointer;text-transform:lowercase}</style></head>'
			. '<body><main><header><a href="' . esc_url( home_url( '/' ) ) . '" style="text-decoration:none">clara pilato</a></header><h1>' . esc_html( $titre ) . '</h1><p>' . esc_html( $texte ) . '</p>' . $plus // phpcs:ignore
			. '<p><a href="' . esc_url( home_url( '/' ) ) . '">retour au site</a></p></main></body></html>';
		exit;
	}

	/* ---------- page confidentialité : paragraphe ajouté automatiquement ---------- */

	public static function confidentialite( $content ) {
		if ( ! is_page( 'confidentialite' ) || ! in_the_loop() || false !== strpos( $content, 'clara-relances' ) ) { return $content; }
		return $content
			. '<h2 id="clara-relances">Fichier des élèves et messages pour revenir aux cours</h2>'
			. '<p>Les personnes qui réservent un cours sur ce site sont inscrites dans le fichier des élèves : nom, prénom, téléphone, adresse e-mail, nombre de réservations, date de la dernière réservation et du dernier cours. Ce fichier est mis à jour chaque nuit à partir des réservations. Il sert à suivre la fréquentation des cours et, de temps en temps, à envoyer un e-mail aux élèves qui ne sont pas venus depuis un moment pour les inviter à revenir.</p>'
			. '<p>Base légale : l\'intérêt légitime de Clara Pilato à garder le lien avec ses élèves (article 6.1.f du RGPD), pour des cours semblables à ceux déjà réservés (article L34-5 du code des postes et des communications électroniques). Chaque message contient un lien « ne plus recevoir ces messages ». Vous pouvez aussi le demander, ou demander l\'accès, la rectification ou la suppression de vos données, à <a href="mailto:contact@clarapilato-yoga.fr">contact@clarapilato-yoga.fr</a>.</p>'
			. '<p>Ces données ne sont ni vendues ni transmises à des tiers. Elles sont conservées ' . self::CONSERVER . ' ans après votre dernier cours, puis effacées du fichier des élèves.</p>';
	}

	/* ---------- administration : Réservations › Élèves et Réservations › Relances ---------- */

	public static function menus() {
		$p = 'edit.php?post_type=' . Clara_Reservation::CPT;
		add_submenu_page( $p, 'Élèves', 'Élèves', 'manage_options', 'clara-eleves', array( __CLASS__, 'page_eleves' ) );
		add_submenu_page( $p, 'Relances', 'Relances', 'manage_options', 'clara-relances', array( __CLASS__, 'page_relances' ) );
	}

	private static function retour( $page, $msg ) {
		wp_safe_redirect( add_query_arg( array( 'post_type' => Clara_Reservation::CPT, 'page' => $page, 'msg' => rawurlencode( $msg ) ), admin_url( 'edit.php' ) ) );
		exit;
	}

	private static function verifier( $action ) {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( $action ) ) { wp_die( 'Action non autorisée.' ); }
	}

	public static function action_maj() {
		self::verifier( 'clara_eleves_maj' );
		$n = self::maj();
		self::retour( 'clara-eleves', 'Fichier mis à jour : ' . $n . ' élève' . ( $n > 1 ? 's' : '' ) . '.' );
	}

	public static function action_stop() {
		self::verifier( 'clara_eleves_stop' );
		global $wpdb;
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$on = ! empty( $_GET['on'] );
		$wpdb->query( $on ? $wpdb->prepare( 'UPDATE ' . self::table() . ' SET desinscrit_le = %s WHERE id = %d', current_time( 'mysql' ), $id ) : $wpdb->prepare( 'UPDATE ' . self::table() . ' SET desinscrit_le = NULL WHERE id = %d', $id ) );
		self::retour( 'clara-eleves', $on ? 'Cet élève ne recevra plus de relance.' : 'Cet élève peut de nouveau recevoir les relances.' );
	}

	public static function action_csv() {
		self::verifier( 'clara_eleves_csv' );
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY dernier_cours DESC', ARRAY_A );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="eleves-clara-pilato-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$f = fopen( 'php://output', 'w' );
		fwrite( $f, "\xEF\xBB\xBF" ); // pour qu'Excel lise les accents
		fputcsv( $f, array( 'prénom', 'nom', 'e-mail', 'téléphone', 'réservations', 'première réservation', 'dernière réservation', 'dernier cours', 'dernière relance', 'désinscrit le' ), ';' );
		foreach ( (array) $rows as $r ) { fputcsv( $f, array( $r['prenom'], $r['nom'], $r['email'], $r['telephone'], $r['nb_resa'], $r['premiere_resa'], $r['derniere_resa'], $r['dernier_cours'], $r['relance_le'], $r['desinscrit_le'] ), ';' ); }
		fclose( $f );
		exit;
	}

	public static function action_save() {
		self::verifier( 'clara_relances_save' );
		$in  = isset( $_POST['r'] ) && is_array( $_POST['r'] ) ? wp_unslash( $_POST['r'] ) : array();
		$out = array();
		foreach ( $in as $r ) {
			if ( ! empty( $r['suppr'] ) ) { continue; }
			$nom = sanitize_text_field( isset( $r['nom'] ) ? $r['nom'] : '' );
			$obj = sanitize_text_field( isset( $r['objet'] ) ? $r['objet'] : '' );
			if ( '' === $nom && '' === $obj ) { continue; } // ligne « nouvelle règle » laissée vide
			$out[] = array(
				'actif'   => empty( $r['actif'] ) ? 0 : 1,
				'nom'     => '' !== $nom ? $nom : $obj,
				'min'     => max( 1, absint( isset( $r['min'] ) ? $r['min'] : 1 ) ),
				'max'     => absint( isset( $r['max'] ) ? $r['max'] : 0 ),
				'jours'   => min( 730, max( 7, absint( isset( $r['jours'] ) ? $r['jours'] : 42 ) ) ),
				'objet'   => '' !== $obj ? $obj : 'Des nouvelles des cours de yoga',
				'titre'   => sanitize_text_field( isset( $r['titre'] ) ? $r['titre'] : '' ),
				'message' => sanitize_textarea_field( isset( $r['message'] ) ? $r['message'] : '' ),
			);
		}
		update_option( self::OPT, array( 'max_nuit' => min( 200, max( 1, absint( isset( $_POST['max_nuit'] ) ? $_POST['max_nuit'] : 20 ) ) ), 'regles' => $out ), false );
		self::retour( 'clara-relances', 'Règles enregistrées.' );
	}

	/* envoie la relance à l'adresse de Clara, avec un élève fictif, pour voir le rendu */
	public static function action_essai() {
		self::verifier( 'clara_relances_essai' );
		$o = self::reglages();
		$i = isset( $_GET['i'] ) ? (int) $_GET['i'] : 0;
		if ( ! isset( $o['regles'][ $i ] ) ) { self::retour( 'clara-relances', 'Règle introuvable.' ); }
		$to  = Clara_Reservation::opt( 'email' );
		$row = (object) array( 'id' => 0, 'email' => $to, 'prenom' => 'Camille', 'nom' => 'Exemple', 'nb_resa' => 6, 'dernier_cours' => wp_date( 'Y-m-d', strtotime( '-' . (int) $o['regles'][ $i ]['jours'] . ' days' ) ) );
		$ok  = self::mail( $o['regles'][ $i ], $row, $to );
		self::retour( 'clara-relances', $ok ? 'Essai envoyé à ' . $to . '.' : 'L\'essai n\'a pas pu partir (réglage des e-mails du site).' );
	}

	private static function notice() {
		if ( ! empty( $_GET['msg'] ) ) { echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['msg'] ) ) ) . '</p></div>'; }
	}

	private static function jour( $ymd ) { return $ymd ? Clara_Reservation::date_an( substr( $ymd, 0, 10 ) ) : '—'; }

	public static function page_eleves() {
		global $wpdb;
		$t    = self::table();
		$s    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$like = '%' . $wpdb->esc_like( $s ) . '%';
		$rows = $s ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE email LIKE %s OR nom LIKE %s OR prenom LIKE %s OR telephone LIKE %s ORDER BY dernier_cours DESC", $like, $like, $like, $like ) ) : $wpdb->get_results( "SELECT * FROM {$t} ORDER BY dernier_cours DESC" );
		$maj  = get_option( 'clara_eleves_maj' );
		$next = wp_next_scheduled( self::HOOK );
		echo '<div class="wrap"><h1 class="wp-heading-inline">Élèves</h1>';
		echo ' <a class="page-title-action" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=clara_eleves_maj' ), 'clara_eleves_maj' ) ) . '">Mettre à jour maintenant</a>';
		echo ' <a class="page-title-action" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=clara_eleves_csv' ), 'clara_eleves_csv' ) ) . '">Exporter (tableur)</a>';
		self::notice();
		echo '<p>Une ligne par adresse e-mail, recalculée chaque nuit à partir des réservations (annulations exclues). Dernière mise à jour : ' . esc_html( $maj ? wp_date( 'j/m/Y à H:i', strtotime( get_gmt_from_date( $maj ) ) ) : 'jamais' ) . ( $next ? '. Prochaine : ' . esc_html( wp_date( 'j/m/Y vers H:i', $next ) ) : '' ) . '.</p>';
		echo '<form method="get"><input type="hidden" name="post_type" value="' . esc_attr( Clara_Reservation::CPT ) . '"><input type="hidden" name="page" value="clara-eleves"><p class="search-box"><input type="search" name="s" value="' . esc_attr( $s ) . '" placeholder="nom, e-mail, téléphone"> <button class="button">Chercher</button></p></form>';
		echo '<p>' . count( (array) $rows ) . ' élève' . ( count( (array) $rows ) > 1 ? 's' : '' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>Élève</th><th>E-mail</th><th>Téléphone</th><th>Réservations</th><th>Dernière réservation</th><th>Dernier cours</th><th>Relance</th><th></th></tr></thead><tbody>';
		if ( ! $rows ) { echo '<tr><td colspan="8">Aucun élève pour le moment.</td></tr>'; }
		foreach ( (array) $rows as $r ) {
			$stop = wp_nonce_url( admin_url( 'admin-post.php?action=clara_eleves_stop&id=' . (int) $r->id . '&on=' . ( $r->desinscrit_le ? 0 : 1 ) ), 'clara_eleves_stop' );
			echo '<tr><td>' . esc_html( trim( $r->prenom . ' ' . $r->nom ) ) . '</td>'
				. '<td><a href="mailto:' . esc_attr( $r->email ) . '">' . esc_html( $r->email ) . '</a></td>'
				. '<td>' . esc_html( $r->telephone ) . '</td>'
				. '<td>' . (int) $r->nb_resa . '</td>'
				. '<td>' . esc_html( self::jour( $r->derniere_resa ) ) . '</td>'
				. '<td>' . esc_html( self::jour( $r->dernier_cours ) . ( $r->dernier_cours && $r->dernier_cours > wp_date( 'Y-m-d' ) ? ' (à venir)' : '' ) ) . '</td>'
				. '<td>' . ( $r->desinscrit_le ? esc_html( 'désinscrit le ' . self::jour( $r->desinscrit_le ) ) : ( $r->relance_le ? esc_html( self::jour( $r->relance_le ) . ' · ' . $r->relance_regle ) : '—' ) ) . '</td>'
				. '<td><a href="' . esc_url( $stop ) . '">' . ( $r->desinscrit_le ? 'réactiver les relances' : 'ne plus relancer' ) . '</a></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public static function page_relances() {
		$o      = self::reglages();
		$regles = $o['regles'];
		$cand   = self::candidats( $regles );
		$regles[] = array( 'actif' => 0, 'nom' => '', 'min' => 1, 'max' => 0, 'jours' => 42, 'objet' => '', 'titre' => '', 'message' => '' );
		echo '<div class="wrap"><h1>Relances</h1>';
		self::notice();
		echo '<p>Chaque nuit, après la mise à jour du fichier des élèves, le site envoie l\'e-mail de la première règle qui correspond à chaque élève. Un élève reçoit au plus une relance par absence : il faut qu\'il revienne à un cours pour pouvoir en recevoir une autre. Un cours réservé à l\'avance compte comme une présence. Les élèves désinscrits ne reçoivent rien. Clara reçoit un récapitulatif des envois.</p>';
		echo '<p>Dans l\'objet, la phrase d\'accroche et le message, on peut écrire <code>{prenom}</code>, <code>{dernier_cours}</code> (date) et <code>{nb_cours}</code>. Le bouton « Réserver un cours », la signature et le lien de désinscription sont ajoutés automatiquement.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="clara_relances_save">';
		wp_nonce_field( 'clara_relances_save' );
		foreach ( $regles as $i => $r ) {
			$nouvelle = '' === $r['nom'] && '' === $r['objet'];
			$n = 'r[' . $i . ']';
			echo '<div class="card" style="max-width:780px;padding:8px 20px 16px;margin:16px 0">';
			echo '<h2>' . esc_html( $nouvelle ? 'Nouvelle règle' : $r['nom'] ) . '</h2><table class="form-table" role="presentation">';
			echo '<tr><th>Active</th><td><label><input type="checkbox" name="' . esc_attr( $n ) . '[actif]" value="1" ' . checked( ! empty( $r['actif'] ), true, false ) . '> envoyer cette relance</label>' . ( $nouvelle ? '' : ' &nbsp; <label><input type="checkbox" name="' . esc_attr( $n ) . '[suppr]" value="1"> supprimer la règle</label>' ) . '</td></tr>';
			echo '<tr><th>Nom de la règle</th><td><input class="regular-text" name="' . esc_attr( $n ) . '[nom]" value="' . esc_attr( $r['nom'] ) . '"></td></tr>';
			echo '<tr><th>Quels élèves</th><td>au moins <input type="number" min="1" style="width:5em" name="' . esc_attr( $n ) . '[min]" value="' . esc_attr( $r['min'] ) . '"> réservation(s), au plus <input type="number" min="0" style="width:5em" name="' . esc_attr( $n ) . '[max]" value="' . esc_attr( $r['max'] ) . '"> (0 = pas de limite), sans cours depuis <input type="number" min="7" max="730" style="width:5em" name="' . esc_attr( $n ) . '[jours]" value="' . esc_attr( $r['jours'] ) . '"> jours</td></tr>';
			echo '<tr><th>Objet de l\'e-mail</th><td><input class="large-text" name="' . esc_attr( $n ) . '[objet]" value="' . esc_attr( $r['objet'] ) . '"></td></tr>';
			echo '<tr><th>Phrase d\'accroche</th><td><input class="large-text" name="' . esc_attr( $n ) . '[titre]" value="' . esc_attr( $r['titre'] ) . '"><p class="description">Juste après « Bonjour {prenom}, », en un peu plus grand.</p></td></tr>';
			echo '<tr><th>Message</th><td><textarea class="large-text" rows="5" name="' . esc_attr( $n ) . '[message]">' . esc_textarea( $r['message'] ) . '</textarea><p class="description">Une ligne vide sépare deux paragraphes.</p></td></tr>';
			if ( ! $nouvelle ) {
				$c = isset( $cand[ $i ] ) ? $cand[ $i ] : array();
				echo '<tr><th>Aujourd\'hui</th><td>' . ( empty( $r['actif'] ) ? 'Règle inactive.' : ( $c ? esc_html( count( $c ) . ' élève' . ( count( $c ) > 1 ? 's' : '' ) . ' la recevrai' . ( count( $c ) > 1 ? 'ent' : 't' ) . ' cette nuit : ' . implode( ', ', array_map( function ( $x ) { return trim( $x->prenom . ' ' . $x->nom ); }, array_slice( $c, 0, 15 ) ) ) . ( count( $c ) > 15 ? '…' : '' ) ) : 'Personne ne correspond pour le moment.' ) )
					. '<br><a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=clara_relances_essai&i=' . (int) $i ), 'clara_relances_essai' ) ) . '">M\'envoyer un essai</a> (à ' . esc_html( Clara_Reservation::opt( 'email' ) ) . ', avec un élève fictif ; enregistrez d\'abord vos changements)</td></tr>';
			}
			echo '</table></div>';
		}
		echo '<p>Au plus <input type="number" min="1" max="200" style="width:5em" name="max_nuit" value="' . esc_attr( $o['max_nuit'] ) . '"> relances par nuit (les suivantes partent la nuit d\'après ; évite d\'être classé en indésirable).</p>';
		submit_button( 'Enregistrer les règles' );
		echo '</form></div>';
	}
}

Clara_Eleves::init();
register_deactivation_hook( dirname( __FILE__ ) . '/clara-reservation.php', function () { wp_clear_scheduled_hook( Clara_Eleves::HOOK ); } );
