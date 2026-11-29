<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'after_setup_theme', function () { add_theme_support( 'title-tag' ); } );
add_filter( 'document_title_parts', function () { return array( 'title' => 'clara pilato hatha yoga' ); } );
/* rien d'autre que le site : pas de styles de blocs, d'emojis ni d'extras WordPress côté visiteurs */
add_action( 'wp_enqueue_scripts', function () {
	foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles' ) as $h ) { wp_dequeue_style( $h ); }
}, 100 );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
add_action( 'wp_head', function () {
	echo '<script>window.CLARA_MEDIA=' . wp_json_encode( trailingslashit( get_template_directory_uri() ) . 'media/' ) . ';</script>' . "\n";
}, 1 );
/* pas de barre d'admin WordPress sur le site : elle recouvrait le header et poussait « réserver un cours » hors de l'écran */
add_filter( 'show_admin_bar', '__return_false' );
/* icône du site (symbole om) : utilisée tant qu'aucune icône n'est choisie dans personnaliser › identité du site */
add_action( 'wp_head', function () {
	if ( has_site_icon() ) { return; }
	$u = trailingslashit( get_template_directory_uri() ) . 'icon/';
	echo '<link rel="icon" href="' . esc_url( $u . 'favicon.svg' ) . '" type="image/svg+xml">' . "\n";
	echo '<link rel="icon" href="' . esc_url( $u . 'icon-32.png' ) . '" sizes="32x32" type="image/png">' . "\n";
	echo '<link rel="icon" href="' . esc_url( $u . 'icon-512.png' ) . '" sizes="512x512" type="image/png">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( $u . 'icon-180.png' ) . '">' . "\n";
}, 2 );

/* ---------- pages légales (mentions légales, cgv, confidentialité) : pages wordpress classiques, affichées avec le style du site ---------- */
function clara_legal_links() {
	$out = array();
	foreach ( array( 'mentions-legales' => 'mentions légales', 'cgv' => 'cgv', 'confidentialite' => 'confidentialité' ) as $slug => $label ) {
		$p   = get_page_by_path( $slug );
		$url = ( $p && 'publish' === $p->post_status ) ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
		$out[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
	return implode( ' · ', $out );
}

function clara_page() {
	$icon = trailingslashit( get_template_directory_uri() ) . 'icon/favicon.svg';
	?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&display=swap">
<style>
:root{--bg:#FBF9F6;--fg:#24201D;--rule:#E4DED6;--peche:#F8CAA7;--serif:"Cormorant Garamond","Garamond","Times New Roman",serif;color-scheme:light}
*{box-sizing:border-box}
html,body{text-transform:lowercase}
body{background:var(--bg);color:var(--fg);font-family:var(--serif);font-size:16px;line-height:1.35;margin:0}
a{color:inherit;text-decoration:underline;text-underline-offset:3px;text-decoration-thickness:1px}
.wrap{padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
.top{position:sticky;top:0;z-index:2;background:var(--bg);display:flex;justify-content:space-between;align-items:baseline;gap:16px;padding-block:calc(env(safe-area-inset-top,0px) + 5px) 5px}
.top::after{content:"";position:absolute;left:max(16px,env(safe-area-inset-left,0px));right:max(16px,env(safe-area-inset-right,0px));bottom:0;height:1px;background:var(--rule)}
.brand{text-decoration:none;white-space:nowrap}
.brand img{height:1.0625em;width:auto;margin-left:10px;vertical-align:-.3125em}
.page{max-width:680px;margin:0 auto;padding-top:40px;padding-bottom:96px}
h1{font-size:19px;font-weight:400;margin:0 0 6px}
h2{font-size:16px;font-weight:500;margin:32px 0 8px}
p{margin:0 0 10px}
ul{margin:0 0 10px;padding-left:1.1em}
li{margin-bottom:4px}
.maj{margin-bottom:24px}
mark{background:var(--peche);color:var(--fg);padding:0 3px}
.foot{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-block:12px calc(12px + env(safe-area-inset-bottom,0px));position:relative}
.foot::before{content:"";position:absolute;top:0;left:max(16px,env(safe-area-inset-left,0px));right:max(16px,env(safe-area-inset-right,0px));height:1px;background:var(--rule)}
</style>
</head>
<body>
<?php wp_body_open(); ?>
<header class="top wrap"><a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">clara pilato<img src="<?php echo esc_url( $icon ); ?>" alt=""></a><a href="<?php echo esc_url( home_url( '/' ) ); ?>">(retour au site)</a></header>
<main class="page wrap">
<?php while ( have_posts() ) { the_post(); ?>
<h1><?php the_title(); ?></h1>
<?php the_content(); ?>
<?php } ?>
</main>
<footer class="foot wrap"><span class="legal"><?php echo clara_legal_links(); // phpcs:ignore ?></span><span>© 2027 clara pilato. hatha yoga. hyères</span></footer>
<?php wp_footer(); ?>
</body>
</html>
<?php
}
