<?php
/**
 * Plugin Name: Réservations clara pilato
 * Description: Réservation des cours de clara pilato. Les cours sont lus dans un agenda Google public dédié ; les réservations sont enregistrées dans WordPress, avec un e-mail à clara et à l'élève. Les cours donnés au studio tempo sont affichés sans réservation.
 * Version: 1.4.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: clara-reservation
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Clara_Reservation {

	const OPT   = 'clara_resa_options';
	const CPT   = 'clara_resa';
	const CARTE = 'clara_carte';
	const NS    = 'clara/v1';
	const TZ    = 'Europe/Paris';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'wp_trash_post', array( __CLASS__, 'on_cancel' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'front_config' ), 5 );
		add_action( 'template_redirect', array( __CLASS__, 'ics_feed' ), 0 );
		add_filter( 'manage_' . self::CARTE . '_posts_columns', array( __CLASS__, 'carte_columns' ) );
		add_action( 'manage_' . self::CARTE . '_posts_custom_column', array( __CLASS__, 'carte_column' ), 10, 2 );
		add_action( 'save_post_' . self::CARTE, array( __CLASS__, 'carte_save' ) );
		add_action( 'clara_cartes_rappels', array( __CLASS__, 'cron_rappels' ) );
		add_action( 'init', array( __CLASS__, 'planifier' ) );
	}

	/* ---------- réglages ---------- */

	public static function defaults() {
		return array(
			'api_key'      => '',
			'calendar_id'  => '',
			'places'       => 8,
			'email'        => get_option( 'admin_email' ),
			'tempo_url'    => '',
			'tempo_mot'    => 'tempo',
			'semaines'     => 12,
			'delai_heures' => 2,
			'paiement'     => 'off',
			'prix'         => 22,
			'stripe_sk'    => '',
			'carte_nb'     => 10,
			'carte_prix'   => 170,
			'carte_mois'   => 12,
		);
	}

	public static function opt( $k = null ) {
		$o = wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
		return null === $k ? $o : ( isset( $o[ $k ] ) ? $o[ $k ] : null );
	}

	public static function register_settings() {
		register_setting( 'clara_resa', self::OPT, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$d = self::defaults();
		return array(
			'api_key'      => sanitize_text_field( isset( $in['api_key'] ) ? $in['api_key'] : '' ),
			'calendar_id'  => sanitize_text_field( isset( $in['calendar_id'] ) ? $in['calendar_id'] : '' ),
			'places'       => max( 1, absint( isset( $in['places'] ) ? $in['places'] : $d['places'] ) ),
			'email'        => sanitize_email( isset( $in['email'] ) ? $in['email'] : $d['email'] ),
			'tempo_url'    => esc_url_raw( isset( $in['tempo_url'] ) ? $in['tempo_url'] : '' ),
			'tempo_mot'    => sanitize_text_field( isset( $in['tempo_mot'] ) && '' !== $in['tempo_mot'] ? $in['tempo_mot'] : 'tempo' ),
			'semaines'     => min( 52, max( 1, absint( isset( $in['semaines'] ) ? $in['semaines'] : 12 ) ) ),
			'delai_heures' => absint( isset( $in['delai_heures'] ) ? $in['delai_heures'] : 2 ),
			'paiement'     => ( isset( $in['paiement'] ) && 'propose' === $in['paiement'] ) ? 'propose' : 'off',
			'prix'         => max( 0, round( (float) str_replace( ',', '.', isset( $in['prix'] ) ? (string) $in['prix'] : '22' ), 2 ) ),
			'carte_nb'     => absint( isset( $in['carte_nb'] ) ? $in['carte_nb'] : $d['carte_nb'] ),
			'carte_prix'   => max( 0, round( (float) str_replace( ',', '.', isset( $in['carte_prix'] ) ? (string) $in['carte_prix'] : '170' ), 2 ) ),
			'carte_mois'   => min( 60, max( 1, absint( isset( $in['carte_mois'] ) ? $in['carte_mois'] : 12 ) ) ),
			// la clé secrète n'est jamais réaffichée : champ laissé vide = on garde celle déjà enregistrée
			'stripe_sk'    => ( isset( $in['stripe_sk'] ) && '' !== trim( $in['stripe_sk'] ) ) ? sanitize_text_field( trim( $in['stripe_sk'] ) ) : (string) self::opt( 'stripe_sk' ),
		);
	}

	public static function admin_menu() {
		add_submenu_page( 'edit.php?post_type=' . self::CPT, 'Réglages des réservations', 'Réglages', 'manage_options', 'clara-resa-reglages', array( __CLASS__, 'settings_page' ) );
	}

	public static function settings_page() {
		$o = self::opt();
		$f = function ( $k ) { return self::OPT . '[' . $k . ']'; };
		$test = null;
		if ( isset( $_GET['tester'] ) && current_user_can( 'manage_options' ) ) {
			delete_transient( 'clara_resa_events' );
			$test = self::events();
		}
		?>
		<div class="wrap">
			<h1>Réglages des réservations</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'clara_resa' ); ?>
				<table class="form-table" role="presentation">
					<tr><th><label for="cr_cal">Identifiant de l'agenda Google</label></th><td><input id="cr_cal" class="regular-text" name="<?php echo esc_attr( $f( 'calendar_id' ) ); ?>" value="<?php echo esc_attr( $o['calendar_id'] ); ?>"><p class="description">Google Agenda › paramètres de l'agenda des cours › « Intégrer l'agenda » › ID de l'agenda (…@group.calendar.google.com). L'agenda doit être public.</p></td></tr>
					<tr><th><label for="cr_key">Clé d'API Google</label></th><td><input id="cr_key" class="regular-text" name="<?php echo esc_attr( $f( 'api_key' ) ); ?>" value="<?php echo esc_attr( $o['api_key'] ); ?>" autocomplete="off"><p class="description">Clé restreinte à « Google Calendar API ». Laisser vide pour afficher le planning d'exemple.</p></td></tr>
					<tr><th><label for="cr_places">Places par cours (par défaut)</label></th><td><input id="cr_places" type="number" min="1" name="<?php echo esc_attr( $f( 'places' ) ); ?>" value="<?php echo esc_attr( $o['places'] ); ?>"><p class="description">Pour un cours précis, écrire « places : 6 » dans la description de l'événement, ou « complet ».</p></td></tr>
					<tr><th><label for="cr_mail">E-mail qui reçoit les réservations</label></th><td><input id="cr_mail" type="email" class="regular-text" name="<?php echo esc_attr( $f( 'email' ) ); ?>" value="<?php echo esc_attr( $o['email'] ); ?>"></td></tr>
					<tr><th><label for="cr_tmot">Mot qui repère un cours au studio</label></th><td><input id="cr_tmot" name="<?php echo esc_attr( $f( 'tempo_mot' ) ); ?>" value="<?php echo esc_attr( $o['tempo_mot'] ); ?>"><p class="description">Si ce mot est dans le lieu ou le titre de l'événement, le cours est affiché sans réservation.</p></td></tr>
					<tr><th><label for="cr_turl">Lien de réservation du studio tempo</label></th><td><input id="cr_turl" type="url" class="regular-text" name="<?php echo esc_attr( $f( 'tempo_url' ) ); ?>" value="<?php echo esc_attr( $o['tempo_url'] ); ?>"></td></tr>
					<tr><th><label for="cr_sem">Afficher les cours sur</label></th><td><input id="cr_sem" type="number" min="1" max="52" name="<?php echo esc_attr( $f( 'semaines' ) ); ?>" value="<?php echo esc_attr( $o['semaines'] ); ?>"> semaines</td></tr>
					<tr><th><label for="cr_pay">Paiement en ligne (Stripe)</label></th><td><select id="cr_pay" name="<?php echo esc_attr( $f( 'paiement' ) ); ?>"><option value="off" <?php selected( $o['paiement'], 'off' ); ?>>désactivé</option><option value="propose" <?php selected( $o['paiement'], 'propose' ); ?>>proposé au moment de la réservation (on peut aussi payer sur place)</option></select></td></tr>
					<tr><th><label for="cr_prix">Prix d'un cours</label></th><td><input id="cr_prix" type="number" min="0" step="0.5" name="<?php echo esc_attr( $f( 'prix' ) ); ?>" value="<?php echo esc_attr( $o['prix'] ); ?>"> €</td></tr>
					<tr><th><label for="cr_cnb">Carte de cours</label></th><td><input id="cr_cnb" type="number" min="0" style="width:5em" name="<?php echo esc_attr( $f( 'carte_nb' ) ); ?>" value="<?php echo esc_attr( $o['carte_nb'] ); ?>"> cours pour <input type="number" min="0" step="0.5" style="width:6em" name="<?php echo esc_attr( $f( 'carte_prix' ) ); ?>" value="<?php echo esc_attr( $o['carte_prix'] ); ?>"> €, valable <input type="number" min="1" max="60" style="width:5em" name="<?php echo esc_attr( $f( 'carte_mois' ) ); ?>" value="<?php echo esc_attr( $o['carte_mois'] ); ?>"> mois<p class="description">Achetée en ligne au moment de réserver. La carte est liée à l'adresse e-mail de l'élève, un cours est décompté à chaque réservation (« j'ai déjà une carte »). Une carte vendue sur place s'ajoute dans Réservations › Cartes de cours. Prix à 0 pour ne pas la proposer.</p></td></tr>
					<tr><th><label for="cr_sk">Clé secrète Stripe</label></th><td><input id="cr_sk" type="password" class="regular-text" name="<?php echo esc_attr( $f( 'stripe_sk' ) ); ?>" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( $o['stripe_sk'] ? 'enregistrée (…' . substr( $o['stripe_sk'], -4 ) . ')' . ( 0 === strpos( $o['stripe_sk'], 'sk_test_' ) ? ' · mode test' : '' ) : 'sk_live_… ou sk_test_…' ); ?>"><p class="description">Stripe › Développeurs › Clés API › « Clé secrète ». Commencez par la clé de test (sk_test_…) pour essayer avec la carte 4242 4242 4242 4242. Laisser vide pour garder la clé enregistrée.</p></td></tr>
					<tr><th><label for="cr_del">Fermer la réservation</label></th><td><input id="cr_del" type="number" min="0" name="<?php echo esc_attr( $f( 'delai_heures' ) ); ?>" value="<?php echo esc_attr( $o['delai_heures'] ); ?>"> heures avant le cours</td></tr>
				</table>
				<?php submit_button( 'Enregistrer' ); ?>
			</form>
			<p><a class="button" href="<?php echo esc_url( add_query_arg( 'tester', 1 ) ); ?>">Tester la lecture de l'agenda</a></p>
			<h2>Agenda avec le nombre d'inscrits</h2>
			<p>Adresse à ajouter sur l'iPhone (Réglages › Calendrier › Comptes › Ajouter un compte › Autre › Ajouter un calendrier avec abonnement). Chaque cours y apparaît avec le nombre d'inscrits dans le titre, par exemple « hatha du soir · 3/8 », et la liste des élèves dans les notes. Cette adresse est privée : ne la partagez pas.</p>
			<p><input type="text" class="large-text code" readonly onclick="this.select()" value="<?php echo esc_attr( self::ics_url() ); ?>"></p>
			<?php if ( null !== $test ) : ?>
				<?php if ( is_wp_error( $test ) ) : ?>
					<div class="notice notice-error inline"><p><?php echo esc_html( $test->get_error_message() ); ?></p></div>
				<?php else : ?>
					<div class="notice notice-success inline"><p><?php echo esc_html( count( $test ) ); ?> cours trouvés<?php echo self::live() ? '' : ' (planning d\'exemple : agenda non configuré)'; ?>.</p>
					<ul><?php foreach ( array_slice( $test, 0, 8 ) as $e ) : ?><li><?php echo esc_html( $e['date'] . ' ' . $e['heure'] . ' · ' . $e['titre'] . ( $e['tempo'] ? ' (studio tempo)' : ' · ' . $e['places'] . ' places' ) ); ?></li><?php endforeach; ?></ul></div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ---------- réservations (type de contenu privé) ---------- */

	public static function register_cpt() {
		register_post_type( self::CPT, array(
			'labels'          => array( 'name' => 'Réservations', 'singular_name' => 'Réservation', 'menu_name' => 'Réservations', 'all_items' => 'Toutes les réservations', 'edit_item' => 'Réservation', 'search_items' => 'Chercher', 'not_found' => 'Aucune réservation', 'not_found_in_trash' => 'Aucune réservation annulée' ),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-calendar-alt',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		) );
		register_post_type( self::CARTE, array(
			'labels'               => array( 'name' => 'Cartes de cours', 'singular_name' => 'Carte de cours', 'menu_name' => 'Cartes de cours', 'all_items' => 'Cartes de cours', 'add_new' => 'Ajouter une carte', 'add_new_item' => 'Nouvelle carte de cours', 'edit_item' => 'Carte de cours', 'search_items' => 'Chercher', 'not_found' => 'Aucune carte', 'not_found_in_trash' => 'Aucune carte' ),
			'public'               => false,
			'show_ui'              => true,
			'show_in_menu'         => 'edit.php?post_type=' . self::CPT,
			'supports'             => array( 'title' ),
			'capability_type'      => 'post',
			'map_meta_cap'         => true,
			'register_meta_box_cb' => array( __CLASS__, 'carte_box' ),
		) );
	}

	/* ---------- cartes de cours (liées à l'adresse e-mail, un cours décompté par réservation) ---------- */

	public static function carte_box() { add_meta_box( 'clara_carte_box', 'Carte', array( __CLASS__, 'carte_box_html' ), self::CARTE, 'normal', 'high' ); }

	public static function carte_box_html( $post ) {
		$m = function ( $k ) use ( $post ) { return (string) get_post_meta( $post->ID, $k, true ); };
		$restant = '' === $m( 'restant' ) ? (string) self::opt( 'carte_nb' ) : $m( 'restant' );
		$exp = '' !== $m( 'expire' ) ? $m( 'expire' ) : wp_date( 'Y-m-d', strtotime( '+' . (int) self::opt( 'carte_mois' ) . ' months' ) );
		wp_nonce_field( 'clara_carte', 'clara_carte_nonce' );
		echo '<p><label>E-mail de l\'élève<br><input type="email" class="regular-text" name="cc_email" value="' . esc_attr( $m( 'email' ) ) . '"></label></p>';
		echo '<p><label>Cours restants<br><input type="number" min="0" name="cc_restant" value="' . esc_attr( $restant ) . '"></label></p>';
		echo '<p><label>Valable jusqu\'au<br><input type="date" name="cc_expire" value="' . esc_attr( $exp ) . '"></label></p>';
		if ( '' !== $m( 'montant' ) ) { echo '<p>Payée en ligne : ' . esc_html( self::euros( $m( 'montant' ) ) ) . ', le ' . esc_html( self::date_fr( $m( 'achat' ) ) ) . '.</p>'; }
		echo '<p class="description">Titre : le nom de l\'élève. En réservant sur le site avec cette adresse e-mail, l\'élève choisit « j\'ai déjà une carte » et un cours est décompté. Une réservation annulée (mise à la corbeille) rend le cours à la carte.</p>';
	}

	public static function carte_save( $post_id ) {
		if ( ! isset( $_POST['clara_carte_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['clara_carte_nonce'] ) ), 'clara_carte' ) ) { return; }
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
		update_post_meta( $post_id, 'email', strtolower( sanitize_email( wp_unslash( isset( $_POST['cc_email'] ) ? $_POST['cc_email'] : '' ) ) ) );
		update_post_meta( $post_id, 'restant', absint( isset( $_POST['cc_restant'] ) ? $_POST['cc_restant'] : 0 ) );
		$e = sanitize_text_field( wp_unslash( isset( $_POST['cc_expire'] ) ? $_POST['cc_expire'] : '' ) );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $e ) ) { update_post_meta( $post_id, 'expire', $e ); }
		// carte rechargée ou prolongée à la main : les rappels pourront repartir
		if ( (int) get_post_meta( $post_id, 'restant', true ) > 1 ) { delete_post_meta( $post_id, 'rappel_1' ); }
		if ( (string) get_post_meta( $post_id, 'expire', true ) > wp_date( 'Y-m-d', strtotime( '+30 days' ) ) ) { delete_post_meta( $post_id, 'rappel_fin' ); }
	}

	/* ---------- rappels automatiques : il reste 1 cours, ou la carte se termine dans moins d'un mois ---------- */

	public static function planifier() {
		if ( ! wp_next_scheduled( 'clara_cartes_rappels' ) ) { wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'clara_cartes_rappels' ); }
	}

	public static function cron_rappels() {
		$q = new WP_Query( array( 'post_type' => self::CARTE, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) );
		foreach ( $q->posts as $cid ) { self::carte_rappels( (int) $cid ); }
	}

	public static function carte_rappels( $cid ) {
		$m = function ( $k ) use ( $cid ) { return (string) get_post_meta( $cid, $k, true ); };
		$to = $m( 'email' ); $r = (int) $m( 'restant' ); $exp = $m( 'expire' ); $today = wp_date( 'Y-m-d' );
		if ( ! is_email( $to ) || $r < 1 || '' === $exp || $exp < $today ) { return; }
		$type = '';
		if ( 1 === $r && ! $m( 'rappel_1' ) ) { $type = 'rappel_1'; }
		elseif ( $exp <= wp_date( 'Y-m-d', strtotime( '+30 days' ) ) && ! $m( 'rappel_fin' ) ) { $type = 'rappel_fin'; }
		if ( '' === $type ) { return; }
		update_post_meta( $cid, $type, $today );
		$parts  = explode( ' ', trim( get_the_title( $cid ) ) );
		$prenom = $parts[0];
		$fin    = self::date_an( $exp );
		$lead   = 'rappel_1' === $type ? 'Il vous reste un cours sur votre carte.' : 'Votre carte de cours se termine bientôt.';
		$rows   = array( array( 'Cours restants', (string) $r ), array( 'Valable jusqu\'au', $fin ) );
		$offre  = self::carte_on() ? ' Pour continuer, choisissez « carte ' . (int) self::opt( 'carte_nb' ) . ' cours » (' . self::euros( self::opt( 'carte_prix' ) ) . ') en réservant votre prochain cours.' : '';
		$intro  = 'rappel_1' === $type ? 'Votre prochaine réservation utilisera le dernier cours de votre carte.' : 'Pensez à utiliser ' . ( $r > 1 ? 'les ' . $r . ' cours restants' : 'le cours restant' ) . ' avant le ' . $fin . '.';
		$html = self::mail_html( 'Bonjour ' . esc_html( $prenom ) . ',', $lead, $rows,
			'<p style="margin:0 0 18px">' . esc_html( $intro . $offre ) . '</p>'
			. '<p style="margin:0 0 18px"><a href="' . esc_url( home_url( '/' ) ) . '" style="display:inline-block;border:1px solid #24201D;padding:10px 22px;color:#24201D;text-decoration:none;font-size:17px">Réserver un cours</a></p>'
			. '<p style="margin:0">Pour toute question, répondez simplement à cet e-mail ou appelez le ' . esc_html( self::TEL ) . '.</p>' );
		$text = "Bonjour {$prenom},\n\n{$lead}\n\nCours restants : {$r}\nValable jusqu'au : {$fin}\n\n{$intro}{$offre}\n\nRéserver un cours : " . home_url( '/' ) . "\n\nPour toute question, répondez simplement à cet e-mail ou appelez le " . self::TEL . ".\n\nÀ bientôt,\nClara Pilato";
		self::send_pretty( $to, 'rappel_1' === $type ? 'Il vous reste un cours sur votre carte' : 'Votre carte de cours se termine le ' . $fin, $html, $text, array( 'Reply-To: Clara Pilato <' . self::opt( 'email' ) . '>' ) );
	}

	public static function carte_columns( $c ) {
		return array( 'cb' => $c['cb'], 'title' => 'Élève', 'cc_mail' => 'E-mail', 'cc_reste' => 'Cours restants', 'cc_exp' => 'Valable jusqu\'au', 'date' => 'Créée le' );
	}

	public static function carte_column( $col, $id ) {
		$m = function ( $k ) use ( $id ) { return (string) get_post_meta( $id, $k, true ); };
		switch ( $col ) {
			case 'cc_mail':  echo esc_html( $m( 'email' ) ); break;
			case 'cc_reste': echo esc_html( $m( 'restant' ) ); break;
			case 'cc_exp':   echo esc_html( self::date_an( $m( 'expire' ) ) . ( $m( 'expire' ) < wp_date( 'Y-m-d' ) ? ' (expirée)' : '' ) ); break;
		}
	}

	private static function carte_active( $email ) {
		// filtrage en PHP : le nombre de cartes par adresse est petit
		$q = new WP_Query( array( 'post_type' => self::CARTE, 'post_status' => 'publish', 'posts_per_page' => 50, 'fields' => 'ids', 'no_found_rows' => true, 'meta_query' => array( array( 'key' => 'email', 'value' => strtolower( $email ) ) ) ) );
		$today = wp_date( 'Y-m-d' ); $best = 0; $best_exp = '';
		foreach ( $q->posts as $cid ) {
			$exp = (string) get_post_meta( $cid, 'expire', true );
			if ( (int) get_post_meta( $cid, 'restant', true ) > 0 && $exp >= $today && ( ! $best || $exp < $best_exp ) ) { $best = (int) $cid; $best_exp = $exp; }
		}
		return $best;
	}

	public static function date_an( $ymd ) { return self::date_fr( $ymd ) . ' ' . substr( (string) $ymd, 0, 4 ); }

	private static function duree() { $n = (int) self::opt( 'carte_mois' ); return 0 === $n % 12 ? ( $n / 12 ) . ' an' . ( $n > 12 ? 's' : '' ) : $n . ' mois'; }

	private static function carte_nom() { return 'carte ' . (int) self::opt( 'carte_nb' ) . ' cours, valable ' . self::duree(); }

	/* ce que le module de réservation propose comme règlement */
	private static function reglement() {
		$u  = self::pay_on() ? self::euros( self::opt( 'prix' ) ) : null;
		$c  = self::carte_on() ? array( 'prix' => self::euros( self::opt( 'carte_prix' ) ), 'nb' => (int) self::opt( 'carte_nb' ), 'duree' => self::duree() ) : null;
		$mc = self::stripe_on() || (int) wp_count_posts( self::CARTE )->publish > 0;
		if ( ! $u && ! $c && ! $mc ) { return null; }
		return array( 'unite' => $u, 'carte' => $c, 'ma_carte' => $mc );
	}

	public static function columns( $c ) {
		return array( 'cb' => $c['cb'], 'title' => 'Élève', 'cr_cours' => 'Cours', 'cr_quand' => 'Date', 'cr_tel' => 'Téléphone', 'cr_mail' => 'E-mail', 'cr_paye' => 'Payé', 'date' => 'Reçue le' );
	}

	public static function column( $col, $id ) {
		$m = function ( $k ) use ( $id ) { return get_post_meta( $id, $k, true ); };
		switch ( $col ) {
			case 'cr_cours': echo esc_html( $m( 'cours' ) ); break;
			case 'cr_quand': echo esc_html( self::date_fr( $m( 'date' ) ) . ' à ' . $m( 'heure' ) ); break;
			case 'cr_tel':   echo esc_html( $m( 'telephone' ) ); break;
			case 'cr_mail':  echo '<a href="mailto:' . esc_attr( $m( 'email' ) ) . '">' . esc_html( $m( 'email' ) ) . '</a>'; break;
			case 'cr_paye':  echo $m( 'paye' ) ? esc_html( 'oui · ' . ( $m( 'carte' ) && ! (float) $m( 'montant' ) ? 'carte' : self::euros( $m( 'montant' ) ) . ( $m( 'carte' ) ? ' (achat carte)' : '' ) ) ) : esc_html( 'place' === $m( 'reglement' ) ? 'sur place' : '—' ); break;
		}
	}

	/* une réservation mise à la corbeille = annulée : la place se libère et l'élève est prévenu */
	public static function on_cancel( $id ) {
		if ( get_post_type( $id ) !== self::CPT || 'publish' !== get_post_status( $id ) ) { return; }
		$rendu = false;
		$cid = (int) get_post_meta( $id, 'carte', true );
		if ( $cid && self::CARTE === get_post_type( $cid ) ) { update_post_meta( $cid, 'restant', (int) get_post_meta( $cid, 'restant', true ) + 1 ); delete_post_meta( $id, 'carte' ); $rendu = true; }
		$to = get_post_meta( $id, 'email', true );
		if ( ! is_email( $to ) ) { return; }
		$prenom = (string) get_post_meta( $id, 'prenom', true );
		$quand  = self::cap( self::date_fr( get_post_meta( $id, 'date', true ) ) . ' à ' . get_post_meta( $id, 'heure', true ) );
		$cours  = self::cap( (string) get_post_meta( $id, 'cours', true ) );
		$html = self::mail_html( 'Bonjour ' . esc_html( $prenom ) . ',', 'Votre réservation est annulée.', array( array( 'Cours', $cours ), array( 'Date', $quand ) ),
			( $rendu ? '<p style="margin:0 0 18px">Le cours a été rendu à votre carte.</p>' : '' ) . '<p style="margin:0">N\'hésitez pas à réserver un autre cours sur <a href="' . esc_url( home_url( '/' ) ) . '" style="color:#24201D;text-decoration:underline">le site</a>, ou à répondre à cet e-mail pour toute question.</p>' );
		$text = "Bonjour {$prenom},\n\nVotre réservation est annulée.\n\nCours : {$cours}\nDate : {$quand}\n\n" . ( $rendu ? "Le cours a été rendu à votre carte.\n\n" : '' ) . "N'hésitez pas à réserver un autre cours sur le site : " . home_url( '/' ) . "\n\nÀ bientôt,\nClara Pilato";
		self::send_pretty( $to, 'Votre réservation est annulée : ' . $cours . ', ' . $quand, $html, $text, array( 'Reply-To: Clara Pilato <' . self::opt( 'email' ) . '>' ) );
	}

	/* ---------- lecture de l'agenda ---------- */

	public static function live() {
		return '' !== self::opt( 'api_key' ) && '' !== self::opt( 'calendar_id' );
	}

	/** @return array|WP_Error liste des cours à venir */
	public static function events() {
		$cached = get_transient( 'clara_resa_events' );
		if ( is_array( $cached ) ) { return $cached; }
		$list = self::live() ? self::google_events() : self::demo_events();
		if ( is_wp_error( $list ) ) { return $list; }
		set_transient( 'clara_resa_events', $list, 10 * MINUTE_IN_SECONDS );
		return $list;
	}

	private static function google_events() {
		$tz   = new DateTimeZone( self::TZ );
		$now  = new DateTime( 'now', $tz );
		$end  = ( clone $now )->modify( '+' . (int) self::opt( 'semaines' ) . ' weeks' );
		/* valeurs encodées : sans ça, le « + » du fuseau horaire devient une espace et google répond bad request */
		$url  = add_query_arg( array_map( 'rawurlencode', array(
			'key'          => self::opt( 'api_key' ),
			'singleEvents' => 'true',
			'orderBy'      => 'startTime',
			'timeMin'      => $now->format( DateTime::RFC3339 ),
			'timeMax'      => $end->format( DateTime::RFC3339 ),
			'timeZone'     => self::TZ,
			'maxResults'   => '500',
		) ), 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode( self::opt( 'calendar_id' ) ) . '/events' );
		$r = wp_remote_get( $url, array( 'timeout' => 10 ) );
		if ( is_wp_error( $r ) ) { return new WP_Error( 'agenda', 'agenda injoignable : ' . $r->get_error_message() ); }
		$code = wp_remote_retrieve_response_code( $r );
		$data = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( 200 !== $code ) {
			$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'code ' . $code;
			return new WP_Error( 'agenda', 'lecture de l\'agenda impossible : ' . $msg . ' (vérifier la clé, l\'identifiant et que l\'agenda est public)' );
		}
		$out = array();
		foreach ( (array) ( isset( $data['items'] ) ? $data['items'] : array() ) as $it ) {
			if ( empty( $it['start']['dateTime'] ) || ( isset( $it['status'] ) && 'cancelled' === $it['status'] ) ) { continue; } // ignore les journées entières
			$start = new DateTime( $it['start']['dateTime'] );
			$start->setTimezone( $tz );
			$e = self::shape( $it['id'], $start, isset( $it['summary'] ) ? $it['summary'] : 'cours', isset( $it['location'] ) ? $it['location'] : '', isset( $it['description'] ) ? $it['description'] : '' );
			if ( ! empty( $it['end']['dateTime'] ) ) { $fin = new DateTime( $it['end']['dateTime'] ); $fin->setTimezone( $tz ); $e['fin'] = $fin->format( DateTime::ATOM ); }
			$out[] = $e;
		}
		return $out;
	}

	/* planning d'exemple tant que l'agenda n'est pas branché */
	private static function demo_events() {
		$tz  = new DateTimeZone( self::TZ );
		$d   = new DateTime( 'today', $tz );
		$end = ( clone $d )->modify( '+' . (int) self::opt( 'semaines' ) . ' weeks' );
		$plan = array( 1 => array( array( '19:00', 'hatha', 'studio tempo, hyères' ) ), 2 => array( array( '18:30', 'hatha du soir', 'hyères' ) ), 3 => array( array( '12:15', 'pause du midi', 'hyères' ) ), 4 => array( array( '18:30', 'hatha du soir', 'hyères' ) ), 5 => array( array( '09:30', 'hatha', 'studio tempo, hyères' ) ) );
		$out = array();
		for ( ; $d < $end; $d->modify( '+1 day' ) ) {
			$w = (int) $d->format( 'N' );
			if ( empty( $plan[ $w ] ) ) { continue; }
			foreach ( $plan[ $w ] as $p ) {
				list( $h, $m ) = explode( ':', $p[0] );
				$s = ( clone $d )->setTime( (int) $h, (int) $m );
				if ( $s <= new DateTime( 'now', $tz ) ) { continue; }
				$out[] = self::shape( 'demo-' . $s->format( 'YmdHi' ), $s, $p[1], $p[2], '' );
			}
		}
		return $out;
	}

	private static function shape( $id, DateTime $start, $title, $loc, $desc ) {
		$mot   = mb_strtolower( self::opt( 'tempo_mot' ) );
		$tempo = '' !== $mot && ( false !== mb_strpos( mb_strtolower( $loc ), $mot ) || false !== mb_strpos( mb_strtolower( $title ), $mot ) );
		$places = (int) self::opt( 'places' );
		$plain  = mb_strtolower( wp_strip_all_tags( $desc ) );
		if ( preg_match( '/places?\s*:?\s*(\d+)/u', $plain, $mm ) ) { $places = (int) $mm[1]; }
		if ( preg_match( '/\bcomplet\b/u', $plain ) ) { $places = 0; }
		$title = trim( preg_replace( '/\s*[·\-–]\s*studio\s+tempo\s*$/iu', '', $title ) );
		return array(
			'id'     => (string) $id,
			'date'   => $start->format( 'Y-m-d' ),
			'heure'  => self::heure_fr( $start ),
			'debut'  => $start->format( DateTime::ATOM ),
			'titre'  => mb_strtolower( $title ),
			'lieu'   => $loc,
			'tempo'  => $tempo,
			'places' => $places,
		);
	}

	public static function heure_fr( DateTime $d ) {
		return (int) $d->format( 'G' ) . ' h' . ( '00' === $d->format( 'i' ) ? '' : ' ' . $d->format( 'i' ) );
	}

	public static function date_fr( $ymd ) {
		$j = array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' );
		$m = array( '', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
		$t = DateTime::createFromFormat( 'Y-m-d', $ymd, new DateTimeZone( self::TZ ) );
		return $t ? $j[ (int) $t->format( 'w' ) ] . ' ' . (int) $t->format( 'j' ) . ' ' . $m[ (int) $t->format( 'n' ) ] : $ymd;
	}

	public static function booked( $event_id ) {
		$q = new WP_Query( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true, 'meta_query' => array( array( 'key' => 'event_id', 'value' => $event_id ) ) ) );
		return count( $q->posts );
	}

	private static function closed( array $e ) {
		$start = new DateTime( $e['debut'] );
		$limit = new DateTime( '+' . (int) self::opt( 'delai_heures' ) . ' hours', new DateTimeZone( self::TZ ) );
		return $start <= $limit;
	}

	/* ---------- API pour le module du site ---------- */

	public static function register_routes() {
		register_rest_route( self::NS, '/creneaux', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'rest_slots' ) ) );
		register_rest_route( self::NS, '/reserver', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'rest_book' ) ) );
	}

	public static function rest_slots() {
		$ev = self::events();
		if ( is_wp_error( $ev ) ) { return new WP_REST_Response( array( 'message' => 'Le planning est momentanément indisponible.' ), 503 ); }
		$out = array();
		foreach ( $ev as $e ) {
			$left = $e['tempo'] ? null : max( 0, $e['places'] - self::booked( $e['id'] ) );
			$out[] = array( 'id' => $e['id'], 'date' => $e['date'], 'heure' => $e['heure'], 'titre' => $e['titre'], 'tempo' => $e['tempo'], 'restantes' => $left, 'ferme' => ! $e['tempo'] && self::closed( $e ) );
		}
		$r = new WP_REST_Response( array( 'creneaux' => $out, 'tempo_url' => self::opt( 'tempo_url' ), 'reglement' => self::reglement() ) );
		$r->header( 'Cache-Control', 'no-store' );
		return $r;
	}

	public static function rest_book( WP_REST_Request $req ) {
		$p = $req->get_json_params();
		if ( ! is_array( $p ) ) { $p = $req->get_body_params(); }
		$g = function ( $k, $max = 120 ) use ( $p ) { return mb_substr( trim( sanitize_text_field( isset( $p[ $k ] ) ? (string) $p[ $k ] : '' ) ), 0, $max ); };

		if ( '1' !== $g( 'zx_ok' ) ) { return self::err( 'La réservation n\'a pas abouti. Rechargez la page et réessayez.' ); } // envoyé seulement par le formulaire du site (l'ancien champ piège était rempli par le remplissage automatique de l'iPhone)

		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
		$key = 'clara_resa_rl_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 6 ) { return self::err( 'Trop de demandes en peu de temps. Réessayez dans quelques minutes.', 429 ); }
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

		$nom = $g( 'nom' ); $prenom = $g( 'prenom' ); $tel = $g( 'telephone', 30 ); $email = sanitize_email( $g( 'email' ) ); $id = $g( 'creneau', 200 );
		$reg = $g( 'reglement', 20 );
		if ( ! in_array( $reg, array( 'unite', 'carte', 'ma_carte', 'place' ), true ) || ( 'unite' === $reg && ! self::pay_on() ) || ( 'carte' === $reg && ! self::carte_on() ) ) { $reg = 'place'; }
		if ( '' === $nom || '' === $prenom ) { return self::err( 'Merci d\'indiquer votre nom et votre prénom.' ); }
		if ( ! preg_match( '/^[0-9 +().\-]{8,20}$/', $tel ) ) { return self::err( 'Le numéro de téléphone ne semble pas valide.' ); }
		if ( ! is_email( $email ) ) { return self::err( 'L\'adresse e-mail ne semble pas valide.' ); }

		delete_transient( 'clara_resa_events' ); // relire l'agenda : le cours a pu changer
		$ev = self::events();
		if ( is_wp_error( $ev ) ) { return self::err( 'Le planning est momentanément indisponible. Réessayez plus tard ou appelez clara.', 503 ); }
		$e = null;
		foreach ( $ev as $x ) { if ( $x['id'] === $id ) { $e = $x; break; } }
		if ( ! $e ) { return self::err( 'Ce cours n\'est plus au planning. Choisissez un autre créneau.' ); }
		if ( $e['tempo'] ) { return self::err( 'Ce cours se réserve sur le site du studio tempo.' ); }
		if ( self::closed( $e ) ) { return self::err( 'Les réservations pour ce cours sont fermées.' ); }

		// verrou simple pour éviter deux réservations simultanées sur la dernière place
		$lock = 'clara_resa_lock_' . md5( $id );
		if ( get_transient( $lock ) ) { usleep( 400000 ); }
		set_transient( $lock, 1, 10 );

		$dup = new WP_Query( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => array( 'relation' => 'AND', array( 'key' => 'event_id', 'value' => $id ), array( 'key' => 'email', 'value' => $email ) ) ) );
		if ( $dup->posts ) { delete_transient( $lock ); return self::err( 'Vous avez déjà une place pour ce cours.' ); }
		if ( self::booked( $id ) >= $e['places'] ) { delete_transient( $lock ); return self::err( 'Ce cours est complet. Choisissez un autre créneau.' ); }
		$cid = 'ma_carte' === $reg ? self::carte_active( $email ) : 0;
		if ( 'ma_carte' === $reg && ! $cid ) { delete_transient( $lock ); return self::err( 'Aucune carte en cours n\'est liée à cette adresse e-mail. Vérifiez l\'adresse, ou choisissez un autre règlement.' ); }

		$post_id = wp_insert_post( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'post_title' => $prenom . ' ' . $nom ), true );
		delete_transient( $lock );
		if ( is_wp_error( $post_id ) ) { return self::err( 'La réservation n\'a pas pu être enregistrée. Réessayez ou appelez clara.', 500 ); }
		foreach ( array( 'event_id' => $id, 'cours' => $e['titre'], 'date' => $e['date'], 'heure' => $e['heure'], 'nom' => $nom, 'prenom' => $prenom, 'telephone' => $tel, 'email' => $email, 'debut' => $e['debut'], 'fin' => isset( $e['fin'] ) ? $e['fin'] : '', 'lieu' => $e['lieu'], 'reglement' => $reg ) as $k => $v ) {
			update_post_meta( $post_id, $k, $v );
		}
		$reste_carte = 0; $exp_carte = '';
		if ( $cid ) {
			$reste_carte = max( 0, (int) get_post_meta( $cid, 'restant', true ) - 1 );
			update_post_meta( $cid, 'restant', $reste_carte );
			$exp_carte = self::date_an( (string) get_post_meta( $cid, 'expire', true ) );
			update_post_meta( $post_id, 'carte', $cid );
			update_post_meta( $post_id, 'paye', 1 );
			update_post_meta( $post_id, 'montant', 0 );
		}
		$reg_txt = array( 'unite' => 'en ligne, ' . self::euros( self::opt( 'prix' ) ) . ' (paiement en cours)', 'carte' => 'achat d\'une ' . self::carte_nom() . ', ' . self::euros( self::opt( 'carte_prix' ) ) . ' (paiement en cours)', 'ma_carte' => 'carte de cours (il reste ' . $reste_carte . ' cours)', 'place' => 'sur place' );

		$quand = self::date_fr( $e['date'] ) . ' à ' . $e['heure'];
		$reste = max( 0, $e['places'] - self::booked( $id ) );
		wp_mail( self::opt( 'email' ), 'nouvelle réservation : ' . $e['titre'] . ', ' . $quand,
			"nouvelle réservation\n\ncours : {$e['titre']}\ndate : {$quand}\n\nélève : {$prenom} {$nom}\ntéléphone : {$tel}\ne-mail : {$email}\nrèglement : {$reg_txt[ $reg ]}\n\nplaces restantes : {$reste}\n\npour annuler, mettre la réservation à la corbeille :\n" . admin_url( 'edit.php?post_type=' . self::CPT ),
			array_merge( self::headers(), array( 'Reply-To: ' . $prenom . ' ' . $nom . ' <' . $email . '>' ) ) );
		$ag = self::rdv_links( $post_id );
		$pay = 'carte' === $reg ? self::pay_url( $post_id, 'carte' ) : ( ( 'unite' === $reg || 'place' === $reg ) && self::pay_on() ? self::pay_url( $post_id ) : '' );
		$en_ligne = 'unite' === $reg || 'carte' === $reg;
		$montant = 'carte' === $reg ? self::carte_nom() . ', ' . self::euros( self::opt( 'carte_prix' ) ) : self::euros( self::opt( 'prix' ) );
		if ( $cid ) {
			$p_html = '<p style="margin:0 0 28px">Réglé avec votre carte de cours : il vous reste ' . $reste_carte . ' cours, valable jusqu\'au ' . esc_html( $exp_carte ) . '.</p>';
			$p_text = "Réglé avec votre carte de cours : il vous reste {$reste_carte} cours, valable jusqu'au {$exp_carte}.\n\n";
		} elseif ( $en_ligne && $pay ) {
			$p_html = '<p style="margin:0 0 10px">Le paiement en ligne se fait sur la page sécurisée qui s\'est ouverte. S\'il n\'a pas abouti :</p>' . '<p style="margin:0 0 10px"><a href="' . esc_url( $pay ) . '" style="display:inline-block;border:1px solid #24201D;padding:10px 22px;color:#24201D;text-decoration:none;font-size:17px">' . esc_html( 'Payer en ligne · ' . $montant ) . '</a></p>' . '<p style="margin:0 0 28px">ou régler sur place, le jour du cours.</p>';
			$p_text = "Le paiement en ligne se fait sur la page sécurisée qui s'est ouverte. S'il n'a pas abouti, payer en ligne ({$montant}) : {$pay}\nou régler sur place, le jour du cours.\n\n";
		} elseif ( $pay ) {
			$p_html = '<p style="margin:0 0 10px"><a href="' . esc_url( $pay ) . '" style="display:inline-block;border:1px solid #24201D;padding:10px 22px;color:#24201D;text-decoration:none;font-size:17px">' . esc_html( 'Payer le cours en ligne · ' . self::euros( self::opt( 'prix' ) ) ) . '</a></p>' . '<p style="margin:0 0 28px">ou régler sur place, le jour du cours.</p>';
			$p_text = 'Payer le cours en ligne (' . self::euros( self::opt( 'prix' ) ) . ") : {$pay}\nou régler sur place, le jour du cours.\n\n";
		} else { $p_html = ''; $p_text = ''; }
		$Quand = self::cap( $quand );
		$lieu  = (string) $e['lieu'];
		$rows  = array( array( 'Cours', self::cap( $e['titre'] ) ), array( 'Date', $Quand ) );
		if ( '' !== $lieu ) { $rows[] = array( 'Lieu', $lieu ); }
		$cal = '<a href="' . esc_url( $ag['ics'] ) . '" style="color:#24201D;text-decoration:underline">iPhone, Mac, Outlook</a>' . ( $ag['google'] ? ' &middot; <a href="' . esc_url( $ag['google'] ) . '" style="color:#24201D;text-decoration:underline">Google Agenda</a>' : '' );
		$html = self::mail_html( 'Bonjour ' . esc_html( $prenom ) . ',', 'Votre place est réservée.', $rows,
			'<p style="margin:0 0 18px">Le lieu peut changer selon la météo.</p>'
			. '<p style="margin:0 0 18px">Ajouter le cours à mon agenda :<br>' . $cal . '</p>'
			. '<p style="margin:0">Pour annuler ou pour toute question, répondez simplement à cet e-mail ou appelez le ' . esc_html( self::TEL ) . '.</p>', $p_html );
		$text = "Bonjour {$prenom},\n\n" . $p_text . "Votre place est réservée.\n\nCours : " . self::cap( $e['titre'] ) . "\nDate : {$Quand}" . ( '' !== $lieu ? "\nLieu : {$lieu}" : '' ) . "\n\nLe lieu peut changer selon la météo.\n\nAjouter le cours à mon agenda :\niPhone, Mac, Outlook : {$ag['ics']}\nGoogle Agenda : {$ag['google']}\n\nPour annuler ou pour toute question, répondez simplement à cet e-mail ou appelez le " . self::TEL . ".\n\nÀ bientôt,\nClara Pilato\n" . home_url( '/' );
		self::send_pretty( $email, 'Votre place est réservée : ' . self::cap( $e['titre'] ) . ', ' . $quand, $html, $text, array( 'Reply-To: Clara Pilato <' . self::opt( 'email' ) . '>' ) );

		if ( $cid ) { self::carte_rappels( $cid ); }

		return new WP_REST_Response( array( 'ok' => true, 'message' => $cid ? 'merci pour votre réservation, réglée avec votre carte (il vous reste ' . $reste_carte . ' cours). un mail de confirmation vous a été envoyé.' : 'merci pour votre réservation, un mail de confirmation vous a été envoyé.', 'agenda' => $ag, 'paiement' => $pay ? array( 'url' => $pay, 'prix' => 'carte' === $reg ? self::euros( self::opt( 'carte_prix' ) ) : self::euros( self::opt( 'prix' ) ), 'type' => 'carte' === $reg ? 'carte' : 'unite', 'maintenant' => $en_ligne ) : null ), 200 );
	}

	/* ---------- « ajouter à mon agenda » pour la personne qui réserve ---------- */

	private static function rdv_key( $post_id ) { return substr( wp_hash( 'clara_rdv_' . (int) $post_id ), 0, 20 ); }

	private static function rdv_data( $post_id ) {
		$m = function ( $k ) use ( $post_id ) { return (string) get_post_meta( $post_id, $k, true ); };
		$debut = $m( 'debut' );
		if ( '' === $debut ) { return null; }
		$fin = $m( 'fin' );
		if ( '' === $fin ) { $fin = ( new DateTime( $debut ) )->modify( '+75 minutes' )->format( DateTime::ATOM ); }
		$utc = new DateTimeZone( 'UTC' );
		$fmt = function ( $iso ) use ( $utc ) { $d = new DateTime( $iso ); $d->setTimezone( $utc ); return $d->format( 'Ymd\THis\Z' ); };
		return array( 'titre' => 'yoga · ' . $m( 'cours' ) . ' · clara pilato', 'debut' => $fmt( $debut ), 'fin' => $fmt( $fin ), 'lieu' => $m( 'lieu' ) );
	}

	private static function rdv_links( $post_id ) {
		$d = self::rdv_data( $post_id );
		$ics = add_query_arg( array( 'clara_rdv' => (int) $post_id, 'k' => self::rdv_key( $post_id ) ), home_url( '/' ) );
		if ( ! $d ) { return array( 'ics' => $ics, 'google' => '' ); }
		$g = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode( $d['titre'] ) . '&dates=' . $d['debut'] . '/' . $d['fin'] . '&ctz=Europe/Paris&details=' . rawurlencode( 'réservé sur ' . home_url( '/' ) ) . ( '' !== $d['lieu'] ? '&location=' . rawurlencode( $d['lieu'] ) : '' );
		return array( 'ics' => $ics, 'google' => $g );
	}

	private static function rdv_body( $post_id ) {
		$d = self::rdv_data( $post_id );
		if ( ! $d ) { return ''; }
		$o = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//clara pilato//reservation//FR\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\nBEGIN:VEVENT\r\n";
		$o .= 'UID:rdv-' . (int) $post_id . "@clarapilato-yoga.fr\r\nDTSTAMP:" . gmdate( 'Ymd\THis\Z' ) . "\r\nDTSTART:{$d['debut']}\r\nDTEND:{$d['fin']}\r\n";
		$o .= self::ics_line( 'SUMMARY:' . self::ics_esc( $d['titre'] ) );
		if ( '' !== $d['lieu'] ) { $o .= self::ics_line( 'LOCATION:' . self::ics_esc( $d['lieu'] ) ); }
		$o .= self::ics_line( 'URL:' . home_url( '/' ) );
		$o .= "BEGIN:VALARM\r\nACTION:DISPLAY\r\nDESCRIPTION:cours de yoga\r\nTRIGGER:-PT2H\r\nEND:VALARM\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
		return $o;
	}

	private static function rdv_file( $post_id ) {
		$b = self::rdv_body( $post_id );
		if ( '' === $b ) { return ''; }
		$dir = trailingslashit( get_temp_dir() ) . 'clara-rdv-' . wp_generate_password( 8, false, false );
		if ( ! wp_mkdir_p( $dir ) ) { return ''; }
		$f = $dir . '/cours-clara-pilato.ics';
		return false === file_put_contents( $f, $b ) ? '' : $f;
	}

	public static function rdv_ics() {
		$id = (int) $_GET['clara_rdv'];
		$p  = get_post( $id );
		if ( ! $p || self::CPT !== $p->post_type || ! hash_equals( self::rdv_key( $id ), (string) wp_unslash( $_GET['k'] ) ) ) { status_header( 404 ); exit; }
		$b = self::rdv_body( $id );
		if ( '' === $b ) { status_header( 404 ); exit; }
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: inline; filename="cours-clara-pilato.ics"' );
		echo $b; // phpcs:ignore
		exit;
	}

	/* ---------- paiement à l'unité avec Stripe Checkout (page de paiement hébergée par Stripe) ---------- */

	private static function stripe_on() { return 'propose' === self::opt( 'paiement' ) && '' !== (string) self::opt( 'stripe_sk' ); }

	private static function pay_on() { return self::stripe_on() && (float) self::opt( 'prix' ) > 0; }

	private static function carte_on() { return self::stripe_on() && (float) self::opt( 'carte_prix' ) > 0 && (int) self::opt( 'carte_nb' ) > 0; }

	public static function euros( $v ) { $v = (float) $v; return ( floor( $v ) == $v ? number_format( $v, 0, ',', ' ' ) : number_format( $v, 2, ',', ' ' ) ) . ' €'; }

	private static function pay_url( $post_id, $t = '' ) { return add_query_arg( array_merge( array( 'clara_payer' => (int) $post_id, 'k' => self::rdv_key( $post_id ) ), 'carte' === $t ? array( 't' => 'carte' ) : array() ), home_url( '/' ) ); }

	private static function stripe( $method, $path, $body = array() ) {
		$r = wp_remote_request( 'https://api.stripe.com/v1/' . $path, array( 'method' => $method, 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . self::opt( 'stripe_sk' ) ), 'body' => $body ) );
		if ( is_wp_error( $r ) ) { return $r; }
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( wp_remote_retrieve_response_code( $r ) >= 300 || ! is_array( $j ) ) { return new WP_Error( 'stripe', isset( $j['error']['message'] ) ? $j['error']['message'] : 'Stripe indisponible' ); }
		return $j;
	}

	private static function pay_check( $id ) {
		$p = get_post( $id );
		return $p && self::CPT === $p->post_type && 'publish' === $p->post_status && isset( $_GET['k'] ) && hash_equals( self::rdv_key( $id ), (string) wp_unslash( $_GET['k'] ) );
	}

	public static function pay_start() {
		$id = (int) $_GET['clara_payer'];
		if ( ! self::pay_check( $id ) ) { wp_safe_redirect( home_url( '/?paiement=introuvable' ) ); exit; }
		if ( get_post_meta( $id, 'paye', true ) ) { wp_safe_redirect( home_url( '/?paiement=deja' ) ); exit; }
		$t = ( isset( $_GET['t'] ) && 'carte' === $_GET['t'] ) ? 'carte' : 'unite';
		if ( 'carte' === $t ? ! self::carte_on() : ! self::pay_on() ) { wp_safe_redirect( home_url( '/?paiement=indisponible' ) ); exit; }
		$m = function ( $k ) use ( $id ) { return (string) get_post_meta( $id, $k, true ); };
		$k = self::rdv_key( $id );
		$quand = self::cap( self::date_fr( $m( 'date' ) ) ) . ' à ' . $m( 'heure' );
		$item = 'carte' === $t
			? array( 'currency' => 'eur', 'unit_amount' => (int) round( (float) self::opt( 'carte_prix' ) * 100 ), 'product_data' => array( 'name' => self::cap( self::carte_nom() ), 'description' => 'Carte de cours de hatha yoga avec Clara Pilato. Premier cours décompté : ' . $m( 'cours' ) . ', ' . $quand ) )
			: array( 'currency' => 'eur', 'unit_amount' => (int) round( (float) self::opt( 'prix' ) * 100 ), 'product_data' => array( 'name' => self::cap( $m( 'cours' ) ) . ' · ' . $quand, 'description' => 'Cours de hatha yoga avec Clara Pilato' ) );
		$s = self::stripe( 'POST', 'checkout/sessions', array(
			'mode'                => 'payment',
			'locale'              => 'fr',
			'customer_email'      => $m( 'email' ),
			'client_reference_id' => (string) $id,
			'metadata'            => array( 'resa' => (string) $id, 'type' => $t ),
			'payment_intent_data' => array( 'description' => ( 'carte' === $t ? self::cap( self::carte_nom() ) : 'Cours ' . $m( 'cours' ) . ', ' . $quand ) . ' · ' . $m( 'prenom' ) . ' ' . $m( 'nom' ), 'metadata' => array( 'resa' => (string) $id, 'type' => $t ) ),
			'line_items'          => array( array( 'quantity' => 1, 'price_data' => $item ) ),
			'success_url'         => add_query_arg( array( 'clara_paye' => $id, 'k' => $k ), home_url( '/' ) ) . '&session_id={CHECKOUT_SESSION_ID}',
			'cancel_url'          => home_url( '/?paiement=annule' ),
		) );
		if ( is_wp_error( $s ) || empty( $s['url'] ) ) { wp_safe_redirect( home_url( '/?paiement=indisponible' ) ); exit; }
		wp_redirect( $s['url'], 303 ); exit; // phpcs:ignore -- page de paiement Stripe
	}

	public static function pay_return() {
		$id  = (int) $_GET['clara_paye'];
		$sid = isset( $_GET['session_id'] ) ? sanitize_text_field( wp_unslash( $_GET['session_id'] ) ) : '';
		if ( ! self::pay_check( $id ) || ! preg_match( '/^cs_[A-Za-z0-9_]+$/', $sid ) ) { wp_safe_redirect( home_url( '/?paiement=introuvable' ) ); exit; }
		$dest = 'merci';
		if ( ! get_post_meta( $id, 'paye', true ) && add_option( 'clara_pay_lock_' . $id, 1, '', 'no' ) ) {
			$s = self::stripe( 'GET', 'checkout/sessions/' . rawurlencode( $sid ) );
			if ( is_wp_error( $s ) || 'paid' !== ( isset( $s['payment_status'] ) ? $s['payment_status'] : '' ) || (string) $id !== ( isset( $s['client_reference_id'] ) ? (string) $s['client_reference_id'] : '' ) ) { delete_option( 'clara_pay_lock_' . $id ); }
			if ( is_wp_error( $s ) || 'paid' !== ( isset( $s['payment_status'] ) ? $s['payment_status'] : '' ) || (string) $id !== ( isset( $s['client_reference_id'] ) ? (string) $s['client_reference_id'] : '' ) ) { wp_safe_redirect( home_url( '/?paiement=annule' ) ); exit; }
			update_post_meta( $id, 'paye', 1 );
			update_post_meta( $id, 'montant', ( isset( $s['amount_total'] ) ? (int) $s['amount_total'] : 0 ) / 100 );
			update_post_meta( $id, 'stripe_session', $sid );
			$m = function ( $k ) use ( $id ) { return (string) get_post_meta( $id, $k, true ); };
			$carte = isset( $s['metadata']['type'] ) && 'carte' === $s['metadata']['type'];
			$quand = self::cap( self::date_fr( $m( 'date' ) ) . ' à ' . $m( 'heure' ) );
			$rows = array( array( 'Cours', self::cap( $m( 'cours' ) ) ), array( 'Date', $quand ), array( 'Montant', self::euros( $m( 'montant' ) ) ) );
			$extra = '';
			if ( $carte ) {
				$nb  = max( 1, (int) self::opt( 'carte_nb' ) );
				$exp = wp_date( 'Y-m-d', strtotime( '+' . (int) self::opt( 'carte_mois' ) . ' months' ) );
				$cid = wp_insert_post( array( 'post_type' => self::CARTE, 'post_status' => 'publish', 'post_title' => trim( $m( 'prenom' ) . ' ' . $m( 'nom' ) ) ) );
				if ( $cid && ! is_wp_error( $cid ) ) {
					foreach ( array( 'email' => strtolower( $m( 'email' ) ), 'restant' => $nb - 1, 'expire' => $exp, 'achat' => wp_date( 'Y-m-d' ), 'montant' => $m( 'montant' ), 'stripe_session' => $sid, 'resa' => $id ) as $k2 => $v2 ) { update_post_meta( $cid, $k2, $v2 ); }
					update_post_meta( $id, 'carte', $cid );
				}
				$rows = array( array( 'Carte', self::cap( self::carte_nom() ) ), array( 'Montant', self::euros( $m( 'montant' ) ) ), array( 'Cours restants', ( $nb - 1 ) . ' (le cours du ' . self::date_fr( $m( 'date' ) ) . ' est décompté)' ), array( 'Valable jusqu\'au', self::date_an( $exp ) ) );
				$extra = '<p style="margin:0 0 18px">La carte est liée à cette adresse e-mail. Pour vos prochains cours, choisissez « j\'ai déjà une carte » en réservant sur <a href="' . esc_url( home_url( '/' ) ) . '" style="color:#24201D;text-decoration:underline">le site</a>.</p>';
				$dest = 'carte';
			}
			wp_mail( self::opt( 'email' ), 'paiement reçu : ' . $m( 'prenom' ) . ' ' . $m( 'nom' ) . ', ' . ( $carte ? self::carte_nom() : $m( 'cours' ) ),
				"paiement en ligne reçu\n\nélève : " . $m( 'prenom' ) . ' ' . $m( 'nom' ) . ( $carte ? "\nachat : " . self::carte_nom() . ' (premier cours décompté)' : '' ) . "\ncours : " . $m( 'cours' ) . ', ' . self::date_fr( $m( 'date' ) ) . ' à ' . $m( 'heure' ) . "\nmontant : " . self::euros( $m( 'montant' ) ) . "\n\n" . admin_url( 'edit.php?post_type=' . self::CPT ),
				self::headers() );
			$text = 'Bonjour ' . $m( 'prenom' ) . ",\n\n" . ( $carte ? 'Votre carte de cours est active.' : 'Votre paiement est bien reçu.' ) . "\n\n";
			foreach ( $rows as $r ) { $text .= $r[0] . ' : ' . $r[1] . "\n"; }
			$text .= ( $carte ? "\nLa carte est liée à cette adresse e-mail. Pour vos prochains cours, choisissez « j'ai déjà une carte » en réservant sur le site.\n" : '' ) . "\nPour toute question, répondez simplement à cet e-mail ou appelez le " . self::TEL . ".\n\nÀ bientôt,\nClara Pilato\n" . home_url( '/' );
			self::send_pretty( $m( 'email' ), $carte ? 'Votre carte de cours est active' : 'Paiement reçu : ' . self::cap( $m( 'cours' ) ) . ', ' . self::date_fr( $m( 'date' ) ), self::mail_html( 'Bonjour ' . esc_html( $m( 'prenom' ) ) . ',', $carte ? 'Votre carte de cours est active.' : 'Votre paiement est bien reçu.', $rows,
				$extra . '<p style="margin:0">Pour toute question, répondez simplement à cet e-mail ou appelez le ' . esc_html( self::TEL ) . '.</p>' ), $text, array( 'Reply-To: Clara Pilato <' . self::opt( 'email' ) . '>' ) );
			delete_option( 'clara_pay_lock_' . $id );
		} elseif ( get_post_meta( $id, 'carte', true ) && (float) get_post_meta( $id, 'montant', true ) > 0 ) { $dest = 'carte'; }
		wp_safe_redirect( home_url( '/?paiement=' . $dest ) ); exit;
	}

	const TEL = '06 32 58 34 25';

	private static function cap( $t ) { $t = (string) $t; return mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 ); }

	/* e-mail aux couleurs du site : fond blanc cassé, encre, Cormorant Garamond (Georgia si la police n'est pas chargée) */
	public static function mail_html( $hello, $lead, $rows, $after, $top = '', $foot = '' ) {
		$f = "font-family:'Cormorant Garamond',Georgia,'Times New Roman',serif;color:#24201D";
		$r = '';
		foreach ( $rows as $x ) {
			$r .= '<tr><td style="' . $f . ';font-size:16px;line-height:1.35;padding:6px 18px 6px 0;vertical-align:top;white-space:nowrap">' . esc_html( $x[0] ) . '</td><td style="' . $f . ';font-size:16px;line-height:1.35;padding:6px 0;vertical-align:top">' . esc_html( $x[1] ) . '</td></tr>';
		}
		$home = home_url( '/' );
		return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&display=swap" rel="stylesheet"><title>Clara Pilato</title></head>'
			. '<body style="margin:0;padding:0;background:#FBF9F6">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FBF9F6"><tr><td align="center" style="padding:40px 20px">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:520px">'
			. '<tr><td style="' . $f . ';font-size:16px;line-height:1.35;padding:0 0 14px;border-bottom:1px solid #E4DED6">Clara Pilato. Hatha yoga. Hyères.</td></tr>'
			. '<tr><td style="' . $f . ';font-size:16px;line-height:1.5;padding:32px 0 0">'
			. '<p style="margin:0 0 14px">' . $hello . '</p>'
			. $top
			. '<p style="margin:0 0 24px;font-size:19px;line-height:1.35">' . esc_html( $lead ) . '</p>'
			. ( '' !== $r ? '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;border-top:1px solid #E4DED6;border-bottom:1px solid #E4DED6;width:100%"><tr><td style="padding:10px 0"><table role="presentation" cellpadding="0" cellspacing="0" border="0">' . $r . '</table></td></tr></table>' : '' )
			. $after
			. '<p style="margin:24px 0 0">À bientôt,<br>Clara</p>'
			. '</td></tr>'
			. '<tr><td style="' . $f . ';font-size:16px;line-height:1.35;padding:40px 0 0"><a href="' . esc_url( $home ) . '" style="color:#24201D;text-decoration:none">clarapilato-yoga.fr</a>' . $foot . '</td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	public static function send_pretty( $to, $subject, $html, $text, $extra = array() ) {
		$alt = function ( $m ) use ( $text ) { $m->AltBody = $text; };
		add_action( 'phpmailer_init', $alt );
		$h = array( 'Content-Type: text/html; charset=UTF-8', 'From: Clara Pilato <' . self::opt( 'email' ) . '>' );
		$ok = wp_mail( $to, $subject, $html, array_merge( $h, $extra ) );
		remove_action( 'phpmailer_init', $alt );
		return $ok;
	}

	private static function headers() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return array( 'Content-Type: text/plain; charset=UTF-8', 'From: clara pilato <reservation@' . preg_replace( '/^www\./', '', (string) $host ) . '>' );
	}

	private static function err( $m, $code = 400 ) { return new WP_REST_Response( array( 'ok' => false, 'message' => $m ), $code ); }
	private static function ok_fake() { return new WP_REST_Response( array( 'ok' => true, 'message' => 'merci pour votre réservation, un mail de confirmation vous a été envoyé.' ), 200 ); }

	/* adresse de l'API transmise au module du site */
	/* ---------- agenda privé avec le nombre d'inscrits (abonnement iPhone) ---------- */

	public static function ics_token() {
		$t = get_option( 'clara_resa_ics_token' );
		if ( ! $t ) { $t = wp_generate_password( 32, false, false ); update_option( 'clara_resa_ics_token', $t, false ); }
		return $t;
	}

	public static function ics_url() {
		return add_query_arg( 'clara_agenda', self::ics_token(), home_url( '/' ) );
	}

	private static function ics_esc( $s ) {
		return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\\;', '\\,', '\\n', '\\n' ), (string) $s );
	}

	private static function ics_line( $l ) {
		$out = ''; while ( strlen( $l ) > 74 ) { $cut = 74; while ( $cut > 0 && ( ord( $l[ $cut ] ) & 0xC0 ) === 0x80 ) { $cut--; } $out .= substr( $l, 0, $cut ) . "\r\n "; $l = substr( $l, $cut ); }
		return $out . $l . "\r\n";
	}

	public static function ics_feed() {
		if ( isset( $_GET['clara_rdv'], $_GET['k'] ) ) { self::rdv_ics(); }
		if ( isset( $_GET['clara_payer'], $_GET['k'] ) ) { self::pay_start(); }
		if ( isset( $_GET['clara_paye'], $_GET['k'] ) ) { self::pay_return(); }
		if ( ! isset( $_GET['clara_agenda'] ) ) { return; }
		if ( ! hash_equals( self::ics_token(), (string) wp_unslash( $_GET['clara_agenda'] ) ) ) { status_header( 404 ); exit; }
		delete_transient( 'clara_resa_events' );
		$ev = self::events();
		$utc = new DateTimeZone( 'UTC' );
		$fmt = function ( $iso ) use ( $utc ) { $d = new DateTime( $iso ); $d->setTimezone( $utc ); return $d->format( 'Ymd\THis\Z' ); };
		$o = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//clara pilato//reservations//FR\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n";
		$o .= self::ics_line( 'X-WR-CALNAME:cours clara pilato · inscrits' ) . "X-WR-TIMEZONE:Europe/Paris\r\nREFRESH-INTERVAL;VALUE=DURATION:PT15M\r\nX-PUBLISHED-TTL:PT15M\r\n";
		if ( is_array( $ev ) ) {
			foreach ( $ev as $e ) {
				$fin = isset( $e['fin'] ) ? $e['fin'] : ( new DateTime( $e['debut'] ) )->modify( '+75 minutes' )->format( DateTime::ATOM );
				$notes = array();
				if ( $e['tempo'] ) {
					$titre = $e['titre'] . ' · studio tempo';
				} else {
					$q = new WP_Query( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true, 'orderby' => 'date', 'order' => 'ASC', 'meta_query' => array( array( 'key' => 'event_id', 'value' => $e['id'] ) ) ) );
					$n = count( $q->posts );
					$titre = $e['titre'] . ' · ' . ( (int) $e['places'] > 0 ? $n . '/' . (int) $e['places'] : $n . ' · complet' );
					foreach ( $q->posts as $p ) { $notes[] = trim( get_post_meta( $p->ID, 'prenom', true ) . ' ' . get_post_meta( $p->ID, 'nom', true ) ) . ' · ' . get_post_meta( $p->ID, 'telephone', true ) . ( get_post_meta( $p->ID, 'paye', true ) ? ' · payé' : '' ); }
					if ( ! $notes ) { $notes[] = 'aucun inscrit pour le moment'; }
				}
				$o .= "BEGIN:VEVENT\r\n";
				$o .= self::ics_line( 'UID:' . md5( $e['id'] ) . '@clarapilato-yoga.fr' );
				$o .= 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ) . "\r\n";
				$o .= 'DTSTART:' . $fmt( $e['debut'] ) . "\r\nDTEND:" . $fmt( $fin ) . "\r\n";
				$o .= self::ics_line( 'SUMMARY:' . self::ics_esc( $titre ) );
				if ( '' !== $e['lieu'] ) { $o .= self::ics_line( 'LOCATION:' . self::ics_esc( $e['lieu'] ) ); }
				if ( $notes ) { $o .= self::ics_line( 'DESCRIPTION:' . self::ics_esc( implode( "\n", $notes ) ) ); }
				$o .= "END:VEVENT\r\n";
			}
		}
		$o .= "END:VCALENDAR\r\n";
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: inline; filename="cours-clara-pilato.ics"' );
		echo $o; // phpcs:ignore
		exit;
	}

	public static function front_config() {
		wp_register_script( 'clara-resa-config', false, array(), '1.0.0', false );
		wp_enqueue_script( 'clara-resa-config' );
		wp_add_inline_script( 'clara-resa-config', 'window.CLARA_RESA=' . wp_json_encode( array( 'api' => esc_url_raw( rest_url( self::NS ) ) ) ) . ';' );
	}
}

Clara_Reservation::init();
require_once __DIR__ . '/eleves.php';
register_deactivation_hook( __FILE__, function () { wp_clear_scheduled_hook( 'clara_cartes_rappels' ); } );
