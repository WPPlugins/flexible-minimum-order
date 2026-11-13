<?php
/**
 * View: advent_calendar_page_html — Advent Calendar settings.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

$flexmior_adv = new Flexmior_Feature_Advent_Calendar();

// ── Save ──────────────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_save_advent'] ) ) {
	if ( isset( $_POST['flexmior_advent_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_advent_nonce'] ) ), 'flexmior_save_advent' ) ) {

		$start = sanitize_text_field( wp_unslash( $_POST['flexmior_advent_start_date'] ?? '' ) );
		update_option( 'flexmior_advent_start_date', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) ? $start : '' );

		$days = absint( wp_unslash( $_POST['flexmior_advent_days'] ?? 24 ) );
		update_option( 'flexmior_advent_days', max( 1, min( Flexmior_Feature_Advent_Calendar::MAX_DOORS, $days ) ) );

		update_option( 'flexmior_advent_title', sanitize_text_field( wp_unslash( $_POST['flexmior_advent_title'] ?? '' ) ) );

		$accent = sanitize_hex_color( wp_unslash( $_POST['flexmior_advent_accent'] ?? '' ) );
		update_option( 'flexmior_advent_accent', $accent ? $accent : '#c0392b' );

		// Explicit reset — starts a new run and clears everyone's collected days.
		if ( isset( $_POST['flexmior_advent_reset'] ) ) {
			update_option( 'flexmior_advent_campaign', wp_generate_password( 12, false, false ), false );
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Progress reset — every visitor starts from scratch.', 'flexible-minimum-order' ) . '</p></div>';
		}

		update_option( 'flexmior_advent_allow_missed', isset( $_POST['flexmior_advent_allow_missed'] ) ? 1 : 0 );
		update_option( 'flexmior_advent_require_email', isset( $_POST['flexmior_advent_require_email'] ) ? 1 : 0 );
		update_option( 'flexmior_advent_email_text', sanitize_text_field( wp_unslash( $_POST['flexmior_advent_email_text'] ?? '' ) ) );
		update_option( 'flexmior_advent_gate_icon', absint( wp_unslash( $_POST['flexmior_advent_gate_icon'] ?? 0 ) ) );
		update_option( 'flexmior_advent_gate_icon_show', isset( $_POST['flexmior_advent_gate_icon_show'] ) ? 1 : 0 );

		$gate_style = sanitize_key( wp_unslash( $_POST['flexmior_advent_gate_style'] ?? 'inline' ) );
		update_option( 'flexmior_advent_gate_style', in_array( $gate_style, array( 'inline', 'modal' ), true ) ? $gate_style : 'inline' );
		update_option( 'flexmior_advent_bonus_enabled', isset( $_POST['flexmior_advent_bonus_enabled'] ) ? 1 : 0 );

		$streak = absint( wp_unslash( $_POST['flexmior_advent_bonus_streak'] ?? 10 ) );
		update_option( 'flexmior_advent_bonus_streak', max( 2, min( Flexmior_Feature_Advent_Calendar::MAX_DOORS, $streak ) ) );

		// Only write the bonus door when its panel was actually on the page: with the
		// bonus switched off the fields are not rendered, and blindly saving them
		// would wipe content the admin still expects to be there when it is switched
		// back on.
		if ( isset( $_POST['adv_bonus_title'] ) ) {
			update_option(
			'flexmior_advent_bonus',
			array(
				'title'      => sanitize_text_field( wp_unslash( $_POST['adv_bonus_title'] ?? '' ) ),
				'message'    => sanitize_textarea_field( wp_unslash( $_POST['adv_bonus_message'] ?? '' ) ),
				'image_id'   => absint( wp_unslash( $_POST['adv_bonus_image'] ?? 0 ) ),
				'coupon'     => sanitize_text_field( wp_unslash( $_POST['adv_bonus_coupon'] ?? '' ) ),
				'product_id' => absint( wp_unslash( $_POST['adv_bonus_product'] ?? 0 ) ),
				'link'       => esc_url_raw( wp_unslash( $_POST['adv_bonus_link'] ?? '' ) ),
			)
			);
		}

		// Doors.
		$doors  = array();
		$titles = isset( $_POST['adv_title'] ) ? (array) wp_unslash( $_POST['adv_title'] ) : array();
		$msgs   = isset( $_POST['adv_message'] ) ? (array) wp_unslash( $_POST['adv_message'] ) : array();
		$imgs   = isset( $_POST['adv_image'] ) ? (array) wp_unslash( $_POST['adv_image'] ) : array();
		$coups  = isset( $_POST['adv_coupon'] ) ? (array) wp_unslash( $_POST['adv_coupon'] ) : array();
		$prods  = isset( $_POST['adv_product'] ) ? (array) wp_unslash( $_POST['adv_product'] ) : array();
		$links  = isset( $_POST['adv_link'] ) ? (array) wp_unslash( $_POST['adv_link'] ) : array();

		foreach ( array_keys( $titles ) as $i ) {
			$n = absint( $i );
			if ( $n < 1 ) {
				continue;
			}
			$doors[ $n ] = array(
				'title'      => sanitize_text_field( $titles[ $i ] ),
				'message'    => sanitize_textarea_field( $msgs[ $i ] ?? '' ),
				'image_id'   => absint( $imgs[ $i ] ?? 0 ),
				'coupon'     => sanitize_text_field( $coups[ $i ] ?? '' ),
				'product_id' => absint( $prods[ $i ] ?? 0 ),
				'link'       => esc_url_raw( $links[ $i ] ?? '' ),
			);
		}
		// Up to 31 door records, only ever read when the calendar renders — keep it out
		// of the autoloaded set so it is not pulled into memory on every request.
		update_option( Flexmior_Feature_Advent_Calendar::DOORS_OPTION, $doors, false );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
		$flexmior_adv = new Flexmior_Feature_Advent_Calendar();
	}
}

// ── Read ──────────────────────────────────────────────────────────────────────
$adv_start  = $flexmior_adv->start_date();
$adv_days   = $flexmior_adv->door_count();
$adv_title  = (string) get_option( 'flexmior_advent_title', '' );
$adv_accent = get_option( 'flexmior_advent_accent', '#c0392b' );
$adv_accent = sanitize_hex_color( $adv_accent ) ? $adv_accent : '#c0392b';
$adv_doors  = $flexmior_adv->doors();
$adv_missed     = $flexmior_adv->allows_missed();
$adv_need_email = $flexmior_adv->requires_email();
$adv_email_text = (string) get_option( 'flexmior_advent_email_text', '' );
$adv_gate_style = $flexmior_adv->gate_style();
$adv_gate_icon  = absint( get_option( 'flexmior_advent_gate_icon', 0 ) );
$adv_icon_show  = (bool) get_option( 'flexmior_advent_gate_icon_show', 1 );

// Where the collected addresses actually end up — shown next to the toggle so the
// setting is never switched on in the belief that a list is being built when it is not.
$adv_capture_on = (bool) get_option( 'flexmior_feature_email_capture_enabled', 0 );
$adv_source_on  = (bool) get_option( 'flexmior_email_source_advent', 0 );
$adv_services   = array();
if ( $adv_capture_on && class_exists( 'Flexmior_Feature_Email_Capture' ) ) {
	foreach ( Flexmior_Feature_Email_Capture::active_providers() as $adv_prov ) {
		$adv_services[] = $adv_prov->label();
	}
}
$adv_capture_url = admin_url( 'admin.php?page=flexible-minimum-order-email-capture' );
$adv_bonus_on     = $flexmior_adv->bonus_enabled();
$adv_bonus_streak = $flexmior_adv->bonus_streak();
$adv_bonus        = $flexmior_adv->bonus_door();

// Existing coupon codes, offered as suggestions.
$adv_coupons = get_posts(
	array(
		'post_type'      => 'shop_coupon',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'fields'         => 'ids',
	)
);
?>

<style>
/* Settings row — this screen opts out of the global two-column .fmo-field grid,
   which puts help text in the label column, away from the input it describes. */
.fmo-advset { display: grid; grid-template-columns: minmax(0, 1.9fr) minmax(300px, 1fr); gap: 20px; align-items: start; margin-top: 24px; }
.fmo-advset-main { display: flex; flex-direction: column; gap: 20px; min-width: 0; }
.fmo-advset-side { display: flex; flex-direction: column; gap: 20px; position: sticky; top: 32px; }
@media (max-width: 960px) { .fmo-advset { grid-template-columns: 1fr; } .fmo-advset-side { position: static; } }
.fmo-advset-card .fmo-card-body { display: flex; flex-direction: column; gap: 18px; }

.fmo-advset-f { display: flex; flex-direction: column; gap: 6px; }
.fmo-advset-f > label { font-size: 12px; font-weight: 600; color: #1d2327; }
.fmo-advset-f > small,
.fmo-advset-colour small,
.fmo-advset-nested small { font-size: 11px; color: #646970; line-height: 1.5; }
.fmo-advset-f input[type="text"],
.fmo-advset-f input[type="date"],
.fmo-advset-f input[type="number"] { width: 100%; }

.fmo-advset-pair { display: grid; grid-template-columns: 1fr 92px; gap: 12px; align-items: start; }

.fmo-advset-colour { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.fmo-advset-colour input[type="color"] { width: 42px; height: 30px; padding: 2px; border: 1px solid #dcdcde; border-radius: 6px; background: #fff; }
.fmo-advset-colour small { flex-basis: 100%; }
.fmo-advset-swatch { display: inline-flex; gap: 4px; }
.fmo-advset-swatch i { width: 18px; height: 18px; border-radius: 5px; display: block; }
.fmo-advset-swatch i:nth-child(2) { opacity: .55; }
.fmo-advset-swatch i:nth-child(3) { opacity: .25; }

/* A rule reads as a title with its explanation underneath, not one long line. */
.fmo-advset-rule { display: flex; align-items: flex-start; gap: 10px; cursor: pointer; margin: 0; }
.fmo-advset-rule input { margin-top: 3px; flex-shrink: 0; }
.fmo-advset-rule strong { display: block; font-size: 13px; color: #1d2327; font-weight: 600; }
.fmo-advset-rule em { display: block; font-style: normal; font-size: 11.5px; color: #646970; line-height: 1.55; margin-top: 2px; }
.fmo-advset-rule.is-danger { border-top: 1px solid #f0f0f1; padding-top: 16px; }
.fmo-advset-rule.is-danger strong { color: #b32d2e; }

.fmo-advset-rule-group { border: 1px solid #f0f0f1; border-radius: 10px; padding: 14px; transition: border-color .15s, background .15s; }
.fmo-advset-rule-group.is-on { border-color: #c3d9f0; background: #f8fbff; }

/* Accordion: a group's detail panel is folded away until its toggle is on, so
   an unused rule (the whole email gate) takes one line instead of a screenful.
   A caret on the header says it opens. */
.fmo-advset-rule-group > .fmo-advset-rule { position: relative; padding-right: 26px; }
.fmo-advset-rule-group > .fmo-advset-rule::after {
	content: ""; position: absolute; right: 3px; top: 4px;
	width: 8px; height: 8px;
	border-right: 2px solid #8a94a6; border-bottom: 2px solid #8a94a6;
	transform: rotate(-45deg); transition: transform .2s ease;
}
.fmo-advset-rule-group.is-on > .fmo-advset-rule::after { transform: rotate(45deg); }

.fmo-advset-nested {
	display: flex; flex-direction: column; gap: 5px;
	margin: 0 0 0 28px;
	max-height: 0; overflow: hidden; opacity: 0;
	transition: max-height .28s ease, opacity .2s ease, margin-top .28s ease;
}
.fmo-advset-rule-group.is-on .fmo-advset-nested { max-height: 1600px; opacity: 1; margin-top: 12px; }
.fmo-advset-nested > label { font-size: 12px; font-weight: 600; color: #1d2327; }
.fmo-advset-nested input[type="number"] { width: 90px; }

.fmo-adv-iconrow { display: flex; align-items: center; gap: 8px; margin-top: 6px; flex-wrap: wrap; }
.fmo-adv-iconprev { position: relative; display: inline-flex; align-items: center; justify-content: center;
	width: 40px; height: 40px; border: 1px solid #dcdcde; border-radius: 8px; background: #fff; color: #2271b1; }
.fmo-adv-iconprev .fmo-adv-thumb { width: 100%; height: 100%; border: 0; border-radius: 7px; }
.fmo-adv-iconprev .fmo-adv-thumb.has-img + .fmo-adv-iconprev-default,
.fmo-adv-iconprev .fmo-adv-thumb.has-img ~ .fmo-adv-iconprev-default { display: none; }
.fmo-adv-iconprev-default { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
.fmo-advset-nested .fmo-adv-iconhide {
	display: flex; align-items: center; gap: 7px; margin-top: 9px;
	font-size: 11.5px; font-weight: 400; color: #646970; cursor: pointer;
}
.fmo-advset-nested .fmo-adv-iconhide input { flex: 0 0 auto; margin: 0; }

.fmo-adv-gate-style-label { display: block; font-size: 12px; font-weight: 600; color: #1d2327; margin-top: 14px; }

/* Two ways of asking read as two pictures, not as two paragraphs — the layout
   is the whole difference between them, so show the layout. */
.fmo-adv-gate-styles { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 10px; margin-top: 7px; }
.fmo-adv-gs {
	position: relative; display: block; margin: 0; cursor: pointer; background: #fff;
	border: 1px solid #dcdcde; border-radius: 10px; padding: 10px 11px 12px;
	transition: border-color .15s, background .15s, box-shadow .15s;
}
.fmo-adv-gs:hover { border-color: #a7aaad; }
.fmo-adv-gs:focus-within { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #2271b1; }
.fmo-adv-gs.is-picked { border-color: #2271b1; background: #f6fbff; box-shadow: inset 0 0 0 1px #2271b1; }
/* The real radio stays for the keyboard and the form post; the card is its face. */
.fmo-adv-gs input { position: absolute; width: 1px; height: 1px; opacity: 0; margin: 0; pointer-events: none; }
.fmo-adv-gs-prev { display: block; }
.fmo-adv-gs-prev svg { display: block; width: 100%; height: auto; }
.fmo-adv-gs-txt { display: flex; align-items: flex-start; gap: 9px; margin-top: 10px; }
.fmo-adv-gs-tick {
	position: relative; flex: 0 0 16px; width: 16px; height: 16px; margin-top: 1px;
	border: 1px solid #c3c4c7; border-radius: 50%; background: #fff;
}
.fmo-adv-gs.is-picked .fmo-adv-gs-tick { border-color: #2271b1; background: #2271b1; }
.fmo-adv-gs.is-picked .fmo-adv-gs-tick::after {
	content: ""; position: absolute; left: 3px; top: 4px; width: 7px; height: 3.5px;
	border-left: 2px solid #fff; border-bottom: 2px solid #fff; transform: rotate(-45deg);
}
.fmo-adv-gs-txt strong { display: block; font-size: 12.5px; font-weight: 600; color: #1d2327; }
.fmo-adv-gs-txt em { display: block; font-style: normal; font-size: 11px; color: #646970; line-height: 1.5; margin-top: 2px; }

.fmo-adv-dest { margin-top: 10px; font-size: 11.5px; line-height: 1.55; padding: 8px 10px; border-radius: 8px; }
.fmo-adv-dest.is-ok { background: #edfaef; color: #1c6b2b; }
.fmo-adv-dest.is-warn { background: #fff8e5; color: #8a6100; }
.fmo-adv-dest.is-info { background: #f0f6fc; color: #1a4a8a; }
.fmo-adv-dest a { margin-left: 4px; }

.fmo-advset-code { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.fmo-advset-code code { background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 6px; padding: 7px 10px; font-size: 12px; }

.fmo-advset-runs { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 13px; }
.fmo-advset-runs .k { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #646970; }
.fmo-advset-runs .v { font-weight: 600; color: #1d2327; }
.fmo-advset-runs .fmo-advset-arrow { color: #646970; }

.fmo-advset-state { margin: 0; font-size: 12px; padding: 7px 11px; border-radius: 8px; }
.fmo-advset-state.is-live { background: #edfaef; color: #1c6b2b; }
.fmo-advset-state.is-soon { background: #fff8e5; color: #8a6100; }
.fmo-advset-state.is-over { background: #f2f2f3; color: #646970; }
.fmo-advadm { margin-top: 20px; }
.fmo-advadm-legend { display: flex; gap: 16px; flex-wrap: wrap; margin: 0 0 14px; font-size: 11px; color: #646970; }
.fmo-advadm-legend span { display: inline-flex; align-items: center; gap: 5px; }
.dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
.dot.is-coupon { background: #d63638; }
.dot.is-product { background: #2271b1; }
.dot.is-image { background: #8c5e00; }
.dot.is-text { background: #2a7a2a; }
.dot[hidden] { display: none; }

.fmo-advadm-grid { display: grid; grid-template-columns: repeat(8, 1fr); gap: 10px; }
@media (max-width: 1200px) { .fmo-advadm-grid { grid-template-columns: repeat(6, 1fr); } }
@media (max-width: 782px)  { .fmo-advadm-grid { grid-template-columns: repeat(4, 1fr); } }

.fmo-advadm-day {
	position: relative; aspect-ratio: 1 / 1;
	display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px;
	border: 1px solid #dcdcde; border-radius: 12px; background: #fff;
	cursor: pointer; font: inherit; padding: 0;
	transition: border-color .12s, box-shadow .12s, transform .12s;
}
.fmo-advadm-day:hover { border-color: #2271b1; transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,.07); }
.fmo-advadm-day .num { font-size: 20px; font-weight: 700; color: #1d2327; line-height: 1; }
.fmo-advadm-day .date { font-size: 10px; color: #646970; }
.fmo-advadm-day .dots { display: flex; gap: 3px; height: 7px; margin-top: 3px; }
.fmo-advadm-day.is-filled { background: #f6fbff; border-color: #b8d0f5; }
.fmo-advadm-day.is-bonus { border-color: #dba617; background: #fffaf0; }
.fmo-advadm-day.is-bonus .num { color: #8c5e00; }

.fmo-advadm-modal {
	position: fixed; inset: 0; background: rgba(17,24,39,.55);
	display: flex; align-items: center; justify-content: center; padding: 20px; z-index: 100000;
}
.fmo-advadm-modal[hidden] { display: none; }
.fmo-advadm-box {
	background: #fff; border-radius: 14px; width: 100%; max-width: 620px;
	max-height: 88vh; display: flex; flex-direction: column; overflow: hidden;
}
.fmo-advadm-head {
	display: flex; align-items: center; gap: 10px;
	padding: 16px 20px; border-bottom: 1px solid #f0f0f1;
}
.fmo-advadm-head h3 { margin: 0; font-size: 15px; }
.fmo-advadm-head h3 small { display: block; font-size: 11px; color: #646970; font-weight: 400; margin-top: 2px; }
.fmo-advadm-close { margin-left: auto; background: none; border: 0; font-size: 24px; line-height: 1; color: #646970; cursor: pointer; }
.fmo-advadm-panels { padding: 18px 20px; overflow-y: auto; }
.fmo-advadm-field { margin-bottom: 14px; }
.fmo-advadm-field label { display: block; font-size: 12px; font-weight: 500; color: #3c434a; margin-bottom: 4px; }
.fmo-advadm-field input[type="text"], .fmo-advadm-field textarea, .fmo-advadm-field select { width: 100%; }
.fmo-advadm-two { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
/* Panels are hidden until opened, so select2 cannot measure them; force the width. */
.fmo-advadm-panel .select2-container { width: 100% !important; }
.fmo-advadm-panel .select2-container .select2-selection--single { height: 32px; }
.fmo-advadm-modal .select2-container--open { z-index: 100001; }
@media (max-width: 600px) { .fmo-advadm-two { grid-template-columns: 1fr; } }
.fmo-advadm-foot { display: flex; gap: 8px; justify-content: flex-end; padding: 14px 20px; border-top: 1px solid #f0f0f1; }
.fmo-advadm-foot .fmo-advadm-clear-day { margin-right: auto; color: #d63638; }

.fmo-adv-img-wrap { display: flex; align-items: center; gap: 8px; }
.fmo-adv-thumb { width: 40px; height: 40px; object-fit: cover; border-radius: 6px; border: 1px solid #dcdcde; display: none; }
.fmo-adv-thumb.has-img { display: block; }
.fmo-adv-field-label { display: block; font-size: 11px; color: #646970; margin-bottom: 3px; }
.fmo-adv-shortcode { background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 6px; padding: 8px 12px; font-family: monospace; display: inline-block; }
</style>

<div class="wrap fmo-admin">
	<div class="fmo-header">
		<h1 class="fmo-title"><?php esc_html_e( 'Advent Calendar', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'A countdown calendar of daily surprises. One door unlocks each day from the start date; days already past stay open so nobody misses out. Put a coupon, a featured product, or a message behind each door.', 'flexible-minimum-order' ); ?></p>
	</div>

	<form method="post" action="">
		<?php wp_nonce_field( 'flexmior_save_advent', 'flexmior_advent_nonce' ); ?>

		<div class="fmo-settings-container">
			<div class="fmo-advset">
				<div class="fmo-advset-main">

				<div class="fmo-card fmo-advset-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Calendar', 'flexible-minimum-order' ); ?></h2>
					<div class="fmo-card-body">

						<div class="fmo-advset-pair">
							<div class="fmo-advset-f">
								<label for="fmo-adv-start"><?php esc_html_e( 'Start date', 'flexible-minimum-order' ); ?></label>
								<input type="date" id="fmo-adv-start" name="flexmior_advent_start_date" value="<?php echo esc_attr( $adv_start ); ?>">
								<small><?php esc_html_e( 'Door 1 unlocks on this date. Without it the calendar stays hidden.', 'flexible-minimum-order' ); ?></small>
							</div>
							<div class="fmo-advset-f">
								<label for="fmo-adv-days"><?php esc_html_e( 'Doors', 'flexible-minimum-order' ); ?></label>
								<input type="number" id="fmo-adv-days" name="flexmior_advent_days" min="1" max="<?php echo esc_attr( Flexmior_Feature_Advent_Calendar::MAX_DOORS ); ?>" value="<?php echo esc_attr( $adv_days ); ?>">
								<small><?php esc_html_e( 'Save to add or remove days.', 'flexible-minimum-order' ); ?></small>
							</div>
						</div>

						<div class="fmo-advset-f">
							<label for="fmo-adv-title"><?php esc_html_e( 'Heading above the grid', 'flexible-minimum-order' ); ?></label>
							<input type="text" id="fmo-adv-title" name="flexmior_advent_title" value="<?php echo esc_attr( $adv_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. 24 days of surprises', 'flexible-minimum-order' ); ?>">
						</div>

						<div class="fmo-advset-f">
							<label for="fmo-adv-accent"><?php esc_html_e( 'Accent colour', 'flexible-minimum-order' ); ?></label>
							<div class="fmo-advset-colour">
								<input type="color" id="fmo-adv-accent" name="flexmior_advent_accent" value="<?php echo esc_attr( $adv_accent ); ?>">
								<span class="fmo-advset-swatch">
									<i style="background:<?php echo esc_attr( $adv_accent ); ?>"></i>
									<i style="background:<?php echo esc_attr( $adv_accent ); ?>"></i>
									<i style="background:<?php echo esc_attr( $adv_accent ); ?>"></i>
								</span>
								<small><?php esc_html_e( 'Doors, buttons and badges on the front end.', 'flexible-minimum-order' ); ?></small>
							</div>
						</div>

					</div>
				</div>

				<div class="fmo-card fmo-advset-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Rules', 'flexible-minimum-order' ); ?></h2>
					<div class="fmo-card-body">

						<label class="fmo-advset-rule">
							<input type="checkbox" name="flexmior_advent_allow_missed" value="1" <?php checked( $adv_missed, true ); ?>>
							<span>
								<strong><?php esc_html_e( 'Allow catching up on missed days', 'flexible-minimum-order' ); ?></strong>
								<em><?php esc_html_e( 'On: every day up to today can be opened. Off: only today\'s door — a day nobody opened is gone for good, which is what makes a daily habit worth building.', 'flexible-minimum-order' ); ?></em>
							</span>
						</label>

						<div class="fmo-advset-rule-group<?php echo $adv_need_email ? ' is-on' : ''; ?>" id="fmo-adv-email-group">
							<label class="fmo-advset-rule">
								<input type="checkbox" id="fmo-adv-email-toggle" name="flexmior_advent_require_email" value="1" <?php checked( $adv_need_email, true ); ?>>
								<span>
									<strong><?php esc_html_e( 'Ask for an email to start', 'flexible-minimum-order' ); ?></strong>
									<em><?php esc_html_e( 'The first door asks for an address before it opens; after that the visitor is remembered for the rest of the calendar.', 'flexible-minimum-order' ); ?></em>
								</span>
							</label>

							<div class="fmo-advset-nested">
								<label for="fmo-adv-email-text"><?php esc_html_e( 'What the prompt says', 'flexible-minimum-order' ); ?></label>
								<input type="text" id="fmo-adv-email-text" name="flexmior_advent_email_text" value="<?php echo esc_attr( $adv_email_text ); ?>"
									placeholder="<?php esc_attr_e( 'Enter your email to open the calendar.', 'flexible-minimum-order' ); ?>" style="width:100%;">

								<?php
								if ( ! $adv_capture_on || ! $adv_source_on ) {
									$adv_dest_state = 'is-warn';   // nothing is being collected
								} elseif ( ! $adv_services ) {
									$adv_dest_state = 'is-info';   // collected, but not forwarded anywhere yet
								} else {
									$adv_dest_state = 'is-ok';
								}
								?>
								<span class="fmo-adv-gate-style-label"><?php esc_html_e( 'Icon', 'flexible-minimum-order' ); ?></span>
								<div class="fmo-adv-iconrow">
									<span class="fmo-adv-iconprev">
										<?php if ( $adv_gate_icon ) : ?>
											<img class="fmo-adv-thumb has-img" src="<?php echo esc_url( (string) wp_get_attachment_image_url( $adv_gate_icon, 'thumbnail' ) ); ?>" alt="">
										<?php else : ?>
											<img class="fmo-adv-thumb" src="" alt="">
											<span class="fmo-adv-iconprev-default" aria-hidden="true">
												<svg viewBox="0 0 32 32" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
													<rect x="2" y="7" width="28" height="20" rx="3"/><path d="M3.5 9 16 18.5 28.5 9"/>
												</svg>
											</span>
										<?php endif; ?>
									</span>
									<input type="hidden" class="fmo-adv-img-id" name="flexmior_advent_gate_icon" value="<?php echo esc_attr( $adv_gate_icon ); ?>">
									<button type="button" class="button fmo-adv-pick"><?php esc_html_e( 'Upload', 'flexible-minimum-order' ); ?></button>
									<button type="button" class="button-link fmo-adv-clear" <?php echo $adv_gate_icon ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Use default', 'flexible-minimum-order' ); ?></button>
								</div>
								<label class="fmo-adv-iconhide">
									<input type="checkbox" name="flexmior_advent_gate_icon_show" value="1" <?php checked( $adv_icon_show, true ); ?>>
									<span><?php esc_html_e( 'Show an icon in the prompt', 'flexible-minimum-order' ); ?></span>
								</label>

								<span class="fmo-adv-gate-style-label"><?php esc_html_e( 'How it is shown', 'flexible-minimum-order' ); ?></span>
								<?php
								/**
								 * A row of shut doors, drawn small. Both previews share it, so the
								 * only visible difference between them is where the ask sits.
								 *
								 * @param int $top Y of the first row.
								 * @param int $rows How many rows to draw.
								 */
								$adv_gs_doors = function ( $top, $rows ) {
									$out = '';
									for ( $r = 0; $r < $rows; $r++ ) {
										$y = $top + ( $r * 27 );
										for ( $c = 0; $c < 6; $c++ ) {
											$x    = 8 + ( $c * 25 );
											$out .= '<rect x="' . $x . '" y="' . $y . '" width="19" height="21" rx="3" fill="#f1f2f4" stroke="#e2e4e7"/>';
											$out .= '<circle cx="' . ( $x + 9.5 ) . '" cy="' . ( $y + 10.5 ) . '" r="2.5" fill="#d5d7db"/>';
										}
									}
									return $out;
								};
								?>
								<div class="fmo-adv-gate-styles">
									<label class="fmo-adv-gs<?php echo 'inline' === $adv_gate_style ? ' is-picked' : ''; ?>">
										<input type="radio" name="flexmior_advent_gate_style" value="inline" <?php checked( $adv_gate_style, 'inline' ); ?>>
										<span class="fmo-adv-gs-prev">
											<svg viewBox="0 0 160 96" role="img" aria-hidden="true" focusable="false">
												<rect x=".5" y=".5" width="159" height="95" rx="6" fill="#fff" stroke="#e5e7eb"/>
												<rect x="8" y="8" width="144" height="26" rx="5" fill="<?php echo esc_attr( $adv_accent ); ?>" fill-opacity=".08" stroke="<?php echo esc_attr( $adv_accent ); ?>" stroke-opacity=".3"/>
												<rect x="16" y="16" width="12" height="9" rx="2" fill="none" stroke="<?php echo esc_attr( $adv_accent ); ?>" stroke-width="1.4"/>
												<path d="M16.6 17 22 21.2 27.4 17" fill="none" stroke="<?php echo esc_attr( $adv_accent ); ?>" stroke-width="1.4"/>
												<rect x="34" y="12" width="46" height="4" rx="2" fill="<?php echo esc_attr( $adv_accent ); ?>" fill-opacity=".45"/>
												<rect x="34" y="20" width="62" height="8" rx="4" fill="#fff" stroke="#dcdcde"/>
												<rect x="116" y="15" width="28" height="12" rx="6" fill="<?php echo esc_attr( $adv_accent ); ?>"/>
												<?php echo $adv_gs_doors( 42, 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</svg>
										</span>
										<span class="fmo-adv-gs-txt">
											<span class="fmo-adv-gs-tick" aria-hidden="true"></span>
											<span>
												<strong><?php esc_html_e( 'Notice above the grid', 'flexible-minimum-order' ); ?></strong>
												<em><?php esc_html_e( 'The ask sits over the calendar. Nothing is in the way — the doors stay shut until it is filled in.', 'flexible-minimum-order' ); ?></em>
											</span>
										</span>
									</label>
									<label class="fmo-adv-gs<?php echo 'modal' === $adv_gate_style ? ' is-picked' : ''; ?>">
										<input type="radio" name="flexmior_advent_gate_style" value="modal" <?php checked( $adv_gate_style, 'modal' ); ?>>
										<span class="fmo-adv-gs-prev">
											<svg viewBox="0 0 160 96" role="img" aria-hidden="true" focusable="false">
												<rect x=".5" y=".5" width="159" height="95" rx="6" fill="#fff" stroke="#e5e7eb"/>
												<?php echo $adv_gs_doors( 9, 3 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<rect x="1" y="1" width="158" height="94" rx="5" fill="#1d2327" fill-opacity=".32"/>
												<rect x="26" y="27" width="108" height="42" rx="7" fill="#fff" stroke="#e5e7eb"/>
												<rect x="36" y="36" width="12" height="9" rx="2" fill="none" stroke="<?php echo esc_attr( $adv_accent ); ?>" stroke-width="1.4"/>
												<path d="M36.6 37 42 41.2 47.4 37" fill="none" stroke="<?php echo esc_attr( $adv_accent ); ?>" stroke-width="1.4"/>
												<rect x="54" y="38" width="42" height="4" rx="2" fill="<?php echo esc_attr( $adv_accent ); ?>" fill-opacity=".45"/>
												<rect x="36" y="52" width="60" height="10" rx="3" fill="#f6f7f7" stroke="#dcdcde"/>
												<rect x="100" y="52" width="24" height="10" rx="5" fill="<?php echo esc_attr( $adv_accent ); ?>"/>
											</svg>
										</span>
										<span class="fmo-adv-gs-txt">
											<span class="fmo-adv-gs-tick" aria-hidden="true"></span>
											<span>
												<strong><?php esc_html_e( 'Popup on arrival', 'flexible-minimum-order' ); ?></strong>
												<em><?php esc_html_e( 'A dialog asks straight away, over the shut calendar. Harder to miss, harder to ignore.', 'flexible-minimum-order' ); ?></em>
											</span>
										</span>
									</label>
								</div>

								<div class="fmo-adv-dest <?php echo esc_attr( $adv_dest_state ); ?>">
									<?php if ( ! $adv_capture_on ) : ?>
										<?php esc_html_e( 'Addresses are not being collected — the Email Capture feature is switched off.', 'flexible-minimum-order' ); ?>
										<a href="<?php echo esc_url( $adv_capture_url ); ?>"><?php esc_html_e( 'Set it up', 'flexible-minimum-order' ); ?></a>
									<?php elseif ( ! $adv_source_on ) : ?>
										<?php esc_html_e( 'Email Capture is on, but the Advent Calendar is not one of its sources yet.', 'flexible-minimum-order' ); ?>
										<a href="<?php echo esc_url( $adv_capture_url ); ?>"><?php esc_html_e( 'Switch the source on', 'flexible-minimum-order' ); ?></a>
									<?php elseif ( $adv_services ) : ?>
										<?php
										printf(
											/* translators: %s: comma separated list of mailing list services */
											esc_html__( 'Addresses go to your list: %s.', 'flexible-minimum-order' ),
											'<strong>' . esc_html( implode( ', ', $adv_services ) ) . '</strong>'
										);
										?>
										<a href="<?php echo esc_url( $adv_capture_url ); ?>"><?php esc_html_e( 'Change', 'flexible-minimum-order' ); ?></a>
									<?php else : ?>
										<?php esc_html_e( 'Addresses are stored in the plugin. Connect Mailchimp, Brevo, MailerLite or Klaviyo to send them onward.', 'flexible-minimum-order' ); ?>
										<a href="<?php echo esc_url( $adv_capture_url ); ?>"><?php esc_html_e( 'Connect a service', 'flexible-minimum-order' ); ?></a>
									<?php endif; ?>
								</div>
							</div>
						</div>

						<div class="fmo-advset-rule-group<?php echo $adv_bonus_on ? ' is-on' : ''; ?>" id="fmo-adv-bonus-group">
							<label class="fmo-advset-rule">
								<input type="checkbox" id="fmo-adv-bonus-toggle" name="flexmior_advent_bonus_enabled" value="1" <?php checked( $adv_bonus_on, true ); ?>>
								<span>
									<strong><?php esc_html_e( 'Bonus door for a streak', 'flexible-minimum-order' ); ?></strong>
									<em><?php esc_html_e( 'Adds a star door at the end that only opens after enough days in a row.', 'flexible-minimum-order' ); ?></em>
								</span>
							</label>

							<div class="fmo-advset-nested">
								<label for="fmo-adv-streak"><?php esc_html_e( 'Days in a row required', 'flexible-minimum-order' ); ?></label>
								<input type="number" id="fmo-adv-streak" name="flexmior_advent_bonus_streak" min="2" max="<?php echo esc_attr( Flexmior_Feature_Advent_Calendar::MAX_DOORS ); ?>" value="<?php echo esc_attr( $adv_bonus_streak ); ?>">
								<small><?php esc_html_e( 'Set it to the number of doors to require the whole calendar.', 'flexible-minimum-order' ); ?></small>
							</div>
						</div>

						<label class="fmo-advset-rule is-danger">
							<input type="checkbox" name="flexmior_advent_reset" value="1">
							<span>
								<strong><?php esc_html_e( 'Reset everyone\'s progress on save', 'flexible-minimum-order' ); ?></strong>
								<em><?php esc_html_e( 'Use when starting a new calendar. Editing the dates or doors does not reset anything on its own.', 'flexible-minimum-order' ); ?></em>
							</span>
						</label>

					</div>
				</div>

				</div><!-- /.fmo-advset-main -->

				<aside class="fmo-advset-side">
				<div class="fmo-card fmo-advset-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'How to show it', 'flexible-minimum-order' ); ?></h2>
					<div class="fmo-card-body">

						<div class="fmo-advset-f">
							<label><?php esc_html_e( 'Shortcode', 'flexible-minimum-order' ); ?></label>
							<div class="fmo-advset-code">
								<code id="fmo-adv-sc">[flexmior_advent_calendar]</code>
								<button type="button" class="button fmo-advset-copy" data-copy="[flexmior_advent_calendar]"><?php esc_html_e( 'Copy', 'flexible-minimum-order' ); ?></button>
							</div>
							<small><?php esc_html_e( 'Paste it into any page or post. Override the heading with title="Merry Christmas".', 'flexible-minimum-order' ); ?></small>
						</div>

						<?php if ( '' !== $adv_start ) : ?>
							<div class="fmo-advset-runs">
								<span class="k"><?php esc_html_e( 'Runs', 'flexible-minimum-order' ); ?></span>
								<span class="v"><?php echo esc_html( $flexmior_adv->door_date( 1 ) ); ?></span>
								<span class="fmo-advset-arrow">&rarr;</span>
								<span class="v"><?php echo esc_html( $flexmior_adv->door_date( $adv_days ) ); ?></span>
							</div>
							<?php
							$adv_today   = current_time( 'Y-m-d' );
							$adv_first   = $flexmior_adv->door_date( 1 );
							$adv_last    = $flexmior_adv->door_date( $adv_days );
							$adv_state   = ( $adv_today < $adv_first ) ? 'soon' : ( ( $adv_today > $adv_last ) ? 'over' : 'live' );
							$adv_labels  = array(
								'soon' => __( 'Not started yet — every door is locked.', 'flexible-minimum-order' ),
								'live' => __( 'Running now.', 'flexible-minimum-order' ),
								'over' => __( 'Finished — all doors stay open.', 'flexible-minimum-order' ),
							);
							?>
							<p class="fmo-advset-state is-<?php echo esc_attr( $adv_state ); ?>"><?php echo esc_html( $adv_labels[ $adv_state ] ); ?></p>
						<?php else : ?>
							<p class="fmo-advset-state is-soon"><?php esc_html_e( 'Set a start date to switch the calendar on.', 'flexible-minimum-order' ); ?></p>
						<?php endif; ?>

					</div>
				</div>
				</aside>

			</div>

			<div class="fmo-card fmo-advadm">
				<h2 class="fmo-card-title"><?php esc_html_e( 'Behind each door', 'flexible-minimum-order' ); ?></h2>
				<div class="fmo-card-body">
					<p class="fmo-section-subtitle" style="margin-top:0;">
						<?php esc_html_e( 'Click a day to fill it in. Dots show what it already holds; an empty day simply says there is nothing behind it.', 'flexible-minimum-order' ); ?>
					</p>

					<div class="fmo-advadm-legend">
						<span><i class="dot is-coupon"></i><?php esc_html_e( 'coupon', 'flexible-minimum-order' ); ?></span>
						<span><i class="dot is-product"></i><?php esc_html_e( 'product', 'flexible-minimum-order' ); ?></span>
						<span><i class="dot is-image"></i><?php esc_html_e( 'image', 'flexible-minimum-order' ); ?></span>
						<span><i class="dot is-text"></i><?php esc_html_e( 'text', 'flexible-minimum-order' ); ?></span>
					</div>

					<div class="fmo-advadm-grid">
						<?php
						$adv_all = $adv_doors;
						if ( $adv_bonus_on ) {
							$adv_all['bonus'] = $adv_bonus;
						}
						foreach ( $adv_all as $n => $door ) :
							$is_bonus = ( 'bonus' === $n );
							$has_text = ( '' !== trim( $door['title'] ) || '' !== trim( $door['message'] ) );
							$filled   = ( $has_text || $door['image_id'] || '' !== trim( $door['coupon'] ) || $door['product_id'] );
							?>
							<button type="button" class="fmo-advadm-day<?php echo $filled ? ' is-filled' : ''; ?><?php echo $is_bonus ? ' is-bonus' : ''; ?>" data-day="<?php echo esc_attr( $n ); ?>">
								<span class="num"><?php echo $is_bonus ? '&#9733;' : esc_html( $n ); ?></span>
								<?php if ( ! $is_bonus && '' !== $adv_start ) : ?>
									<span class="date"><?php echo esc_html( gmdate( 'd.m', strtotime( $flexmior_adv->door_date( $n ) ) ) ); ?></span>
								<?php elseif ( $is_bonus ) : ?>
									<span class="date"><?php esc_html_e( 'bonus', 'flexible-minimum-order' ); ?></span>
								<?php endif; ?>
								<span class="dots">
									<i class="dot is-coupon" <?php echo '' !== trim( $door['coupon'] ) ? '' : 'hidden'; ?>></i>
									<i class="dot is-product" <?php echo $door['product_id'] ? '' : 'hidden'; ?>></i>
									<i class="dot is-image" <?php echo $door['image_id'] ? '' : 'hidden'; ?>></i>
									<i class="dot is-text" <?php echo $has_text ? '' : 'hidden'; ?>></i>
								</span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<!-- Every day's fields stay in the form; the dialog only reveals the active one,
				 so nothing is moved in the DOM and one save still submits the whole calendar. -->
			<div class="fmo-advadm-modal" hidden>
				<div class="fmo-advadm-box" role="dialog" aria-modal="true" aria-labelledby="fmo-advadm-title">
					<div class="fmo-advadm-head">
						<h3 id="fmo-advadm-title"></h3>
						<button type="button" class="fmo-advadm-close" aria-label="<?php esc_attr_e( 'Close', 'flexible-minimum-order' ); ?>">&times;</button>
					</div>

					<div class="fmo-advadm-panels">
						<?php foreach ( $adv_all as $n => $door ) : ?>
							<?php
							$is_bonus = ( 'bonus' === $n );
							$pfx      = $is_bonus ? 'adv_bonus_' : 'adv_';
							$sfx      = $is_bonus ? '' : '[' . $n . ']';
							$label    = $is_bonus
								? __( 'Bonus door', 'flexible-minimum-order' )
								/* translators: %s: day number */
								: sprintf( __( 'Day %s', 'flexible-minimum-order' ), $n );
							$sub = '';
							if ( $is_bonus ) {
								/* translators: %d: required streak */
								$sub = sprintf( __( 'Unlocked after %d days in a row', 'flexible-minimum-order' ), (int) $adv_bonus_streak );
							} elseif ( '' !== $adv_start ) {
								$sub = $flexmior_adv->door_date( $n );
							}
							?>
							<div class="fmo-advadm-panel" data-day="<?php echo esc_attr( $n ); ?>"
								data-label="<?php echo esc_attr( $label ); ?>" data-sub="<?php echo esc_attr( $sub ); ?>" hidden>

								<div class="fmo-advadm-field">
									<label><?php esc_html_e( 'Title', 'flexible-minimum-order' ); ?></label>
									<input type="text" class="adv-f-title" name="<?php echo esc_attr( $pfx . 'title' . $sfx ); ?>" value="<?php echo esc_attr( $door['title'] ); ?>">
								</div>

								<div class="fmo-advadm-field">
									<label><?php esc_html_e( 'Message', 'flexible-minimum-order' ); ?></label>
									<textarea class="adv-f-message" rows="3" name="<?php echo esc_attr( $pfx . 'message' . $sfx ); ?>"><?php echo esc_textarea( $door['message'] ); ?></textarea>
								</div>

								<div class="fmo-advadm-two">
									<div class="fmo-advadm-field">
										<label><?php esc_html_e( 'Coupon code', 'flexible-minimum-order' ); ?></label>
										<input type="text" class="adv-f-coupon" list="fmo-adv-coupons" name="<?php echo esc_attr( $pfx . 'coupon' . $sfx ); ?>" value="<?php echo esc_attr( $door['coupon'] ); ?>">
									</div>
									<div class="fmo-advadm-field">
										<label><?php esc_html_e( 'Featured product', 'flexible-minimum-order' ); ?></label>
										<?php
										// WooCommerce's own AJAX product search: the catalogue is queried as
										// you type, so only the chosen product is ever rendered and the
										// picker stays usable on a store with thousands of products.
										$adv_sel  = wc_get_product( $door['product_id'] );
										$adv_name = ( $adv_sel && 'trash' !== $adv_sel->get_status() ) ? $adv_sel->get_formatted_name() : '';
										?>
										<select class="adv-f-product wc-product-search" name="<?php echo esc_attr( $pfx . 'product' . $sfx ); ?>"
											data-action="woocommerce_json_search_products_and_variations"
											data-placeholder="<?php esc_attr_e( 'Search for a product…', 'flexible-minimum-order' ); ?>"
											data-allow_clear="true"
											data-minimum_input_length="2">
											<option value="0"><?php esc_html_e( '— none —', 'flexible-minimum-order' ); ?></option>
											<?php if ( '' !== $adv_name ) : ?>
												<option value="<?php echo esc_attr( $door['product_id'] ); ?>" selected><?php echo esc_html( $adv_name ); ?></option>
											<?php endif; ?>
										</select>
									</div>
								</div>

								<div class="fmo-advadm-two">
									<div class="fmo-advadm-field">
										<label><?php esc_html_e( 'Link (optional)', 'flexible-minimum-order' ); ?></label>
										<input type="text" class="adv-f-link" name="<?php echo esc_attr( $pfx . 'link' . $sfx ); ?>" value="<?php echo esc_attr( $door['link'] ); ?>" placeholder="https://">
									</div>
									<div class="fmo-advadm-field">
										<label><?php esc_html_e( 'Image', 'flexible-minimum-order' ); ?></label>
										<div class="fmo-adv-img-wrap">
											<img class="fmo-adv-thumb <?php echo $door['image_id'] ? 'has-img' : ''; ?>"
												src="<?php echo esc_url( $door['image_id'] ? (string) wp_get_attachment_image_url( $door['image_id'], 'thumbnail' ) : '' ); ?>" alt="">
											<input type="hidden" class="fmo-adv-img-id adv-f-image" name="<?php echo esc_attr( $pfx . 'image' . $sfx ); ?>" value="<?php echo esc_attr( $door['image_id'] ); ?>">
											<button type="button" class="button fmo-adv-pick"><?php esc_html_e( 'Choose', 'flexible-minimum-order' ); ?></button>
											<button type="button" class="button-link fmo-adv-clear" <?php echo $door['image_id'] ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Remove', 'flexible-minimum-order' ); ?></button>
										</div>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="fmo-advadm-foot">
						<button type="button" class="button fmo-advadm-clear-day"><?php esc_html_e( 'Empty this day', 'flexible-minimum-order' ); ?></button>
						<button type="button" class="button button-primary fmo-advadm-done"><?php esc_html_e( 'Done', 'flexible-minimum-order' ); ?></button>
					</div>
				</div>
			</div>

			<datalist id="fmo-adv-coupons">
				<?php foreach ( $adv_coupons as $adv_cid ) : ?>
					<option value="<?php echo esc_attr( get_the_title( $adv_cid ) ); ?>"></option>
				<?php endforeach; ?>
			</datalist>

			<div class="fmo-actions" style="margin-top: 8px;">
				<button type="submit" name="flexmior_save_advent" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
			</div>
		</div>
	</form>
</div>

<script>
(function($){
	var frame = null;
	var IMG_WRAP = '.fmo-adv-img-wrap, .fmo-adv-iconrow';

	$(document).on('click', '.fmo-adv-pick', function(){
		var $row = $(this).closest(IMG_WRAP);
		if (!window.wp || !wp.media) { return; }
		frame = wp.media({
			title: <?php echo wp_json_encode( __( 'Choose an image', 'flexible-minimum-order' ) ); ?>,
			multiple: false,
			// Images only — anything else cannot be rendered and would silently fall
			// back to the default icon after saving.
			library: { type: 'image' },
			button: { text: <?php echo wp_json_encode( __( 'Use this image', 'flexible-minimum-order' ) ); ?> }
		});
		frame.on('select', function(){
			var att = frame.state().get('selection').first().toJSON();
			var url = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
			$row.find('.fmo-adv-img-id').val(att.id);
			$row.find('.fmo-adv-thumb').attr('src', url).addClass('has-img');
			$row.find('.fmo-adv-clear').show();
		});
		frame.open();
	});
	$(document).on('click', '.fmo-adv-clear', function(){
		var $row = $(this).closest(IMG_WRAP);
		$row.find('.fmo-adv-img-id').val('');
		$row.find('.fmo-adv-thumb').attr('src','').removeClass('has-img');
		$(this).hide();
	});

	/* Keep the bonus block visibly tied to its toggle. */
	$(document).on('change', '#fmo-adv-bonus-toggle', function(){
		$('#fmo-adv-bonus-group').toggleClass('is-on', $(this).is(':checked'));
	});
	$(document).on('change', '#fmo-adv-email-toggle', function(){
		$('#fmo-adv-email-group').toggleClass('is-on', $(this).is(':checked'));
	});
	$(document).on('change', 'input[name="flexmior_advent_gate_style"]', function(){
		$('.fmo-adv-gate-styles label').removeClass('is-picked');
		$(this).closest('label').addClass('is-picked');
	});

	/* Preview the accent colour as it changes. */
	$(document).on('input change', '#fmo-adv-accent', function(){
		$('.fmo-advset-swatch i').css('background', $(this).val());
	});

	$(document).on('click', '.fmo-advset-copy', function(){
		var $b = $(this), text = $b.data('copy'), label = $b.text();
		var done = function(){ $b.text('\u2713'); setTimeout(function(){ $b.text(label); }, 1500); };
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done).catch(function(){});
			return;
		}
		var tmp = document.createElement('textarea');
		tmp.value = text; document.body.appendChild(tmp); tmp.select();
		try { document.execCommand('copy'); done(); } catch (e) {}
		document.body.removeChild(tmp);
	});

	/* ── Day dialog ─────────────────────────────────────────────────────────
	   Panels live inside the form and are only shown/hidden, so a single save
	   still submits every day. */
	function panelFor(day) {
		return $('.fmo-advadm-panel[data-day="' + day + '"]');
	}

	/* Reflect a panel's contents back onto its tile. */
	function refreshTile(day) {
		var $p = panelFor(day);
		var $t = $('.fmo-advadm-day[data-day="' + day + '"]');
		if (!$p.length || !$t.length) { return; }

		var coupon  = $.trim($p.find('.adv-f-coupon').val() || '');
		var product = parseInt($p.find('.adv-f-product').val(), 10) || 0;
		var image   = parseInt($p.find('.adv-f-image').val(), 10) || 0;
		var text    = $.trim($p.find('.adv-f-title').val() || '') !== '' ||
					  $.trim($p.find('.adv-f-message').val() || '') !== '';

		$t.find('.dot.is-coupon').prop('hidden', !coupon);
		$t.find('.dot.is-product').prop('hidden', !product);
		$t.find('.dot.is-image').prop('hidden', !image);
		$t.find('.dot.is-text').prop('hidden', !text);
		$t.toggleClass('is-filled', !!(coupon || product || image || text));
	}

	function openDay(day) {
		var $p = panelFor(day);
		if (!$p.length) { return; }
		$('.fmo-advadm-panel').prop('hidden', true);
		$p.prop('hidden', false);

		var sub = $p.data('sub') ? '<small>' + $p.data('sub') + '</small>' : '';
		$('#fmo-advadm-title').html($('<div>').text($p.data('label')).html() + sub);
		$('.fmo-advadm-modal').prop('hidden', false);
		$p.find('input, textarea, select').first().trigger('focus');
	}

	function closeDay() {
		var day = $('.fmo-advadm-panel:not([hidden])').data('day');
		$('.fmo-advadm-modal').prop('hidden', true);
		if (typeof day !== 'undefined') { refreshTile(day); }
	}

	$(document).on('click', '.fmo-advadm-day', function(){ openDay($(this).data('day')); });
	$(document).on('click', '.fmo-advadm-close, .fmo-advadm-done', closeDay);
	$(document).on('click', '.fmo-advadm-modal', function(e){ if (e.target === this) { closeDay(); } });
	$(document).on('keyup', function(e){
		if (e.key === 'Escape' && !$('.fmo-advadm-modal').prop('hidden')) { closeDay(); }
	});

	$(document).on('click', '.fmo-advadm-clear-day', function(){
		var $p = $('.fmo-advadm-panel:not([hidden])');
		$p.find('input[type="text"], textarea').val('');
		$p.find('.adv-f-product').val('0');
		$p.find('.fmo-adv-img-id').val('');
		$p.find('.fmo-adv-thumb').attr('src','').removeClass('has-img');
		$p.find('.fmo-adv-clear').hide();
	});

	/* The dialog sits inside the form — Enter must not submit the whole page. */
	$(document).on('keydown', '.fmo-advadm-panel input', function(e){
		if (e.key === 'Enter') { e.preventDefault(); closeDay(); }
	});
}(jQuery));
</script>
