<?php
// Reselistan: guidade resor utan taggen vandra (som Galapagos) är med, och
// Instagram-bilderna är sidans egna foton, inte den utvalda bilden.
$_SERVER['HTTP_HOST'] = 'localhost:8899'; $_SERVER['REQUEST_URI'] = '/';
require getenv( 'W' ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$gal = get_page_by_title( 'Galapagos – guidad', OBJECT, 'page' );
if ( ! $gal ) {
	$gid = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Galapagos – guidad', 'post_content' => '<p>Guidad resa.</p>' ) );
	wp_set_post_tags( $gid, array( 'guidad', 'hike1' ) );
	$hero = get_page_by_title( 'Mosel-hero', OBJECT, 'attachment' );
	set_post_thumbnail( $gid, $hero->ID );
	$gal = get_post( $gid );
}
$ids = wp_list_pluck( CVKP_Trip_Data::all_trips(), 'ID' );
echo 'Galapagos i listan: ' . ( in_array( $gal->ID, $ids, true ) ? 'ja' : 'NEJ' ) . "\n";
$d = CVKP_Trip_Data::get( $gal->ID );
echo 'Galapagos typ: ' . ( 'Vandring' === CVKP_Trip_Data::type_from_tags( CVKP_Trip_Data::tag_slugs( $gal->ID ) ) ? 'Vandring' : 'FEL' ) . "\n";

$mosel = get_page_by_title( 'Mosel – cykla en vecka', OBJECT, 'page' );
$c     = CVKP_Instagram_Images::candidates( $mosel->ID );
echo 'Mosel: utvald bild bland valen ' . ( in_array( (int) get_post_thumbnail_id( $mosel ), $c, true ) ? 'JA (fel)' : 'nej' ) . ', antal val ' . count( $c ) . "\n";
// Sida utan egna foton: den utvalda bilden blir enda valet.
$c = CVKP_Instagram_Images::candidates( $gal->ID );
echo 'Galapagos utan foton: utvald bild som reserv ' . ( array( (int) get_post_thumbnail_id( $gal ) ) === $c ? 'ja' : 'NEJ' ) . "\n";
