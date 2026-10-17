<?php
/**
 * URL Transliteration feature module.
 *
 * Transliterates Cyrillic slugs to Latin at save time — for post permalinks,
 * post slugs and term slugs. The batch scan / manual tool lives in the separate
 * Flexmior_Url_Transliterator service; this module only owns the save-time hooks.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Save-time URL transliteration.
 */
class Flexmior_Feature_Url_Transliteration extends Flexmior_Feature {

	/**
	 * Feature id — master option flexmior_feature_url_transliteration_enabled.
	 *
	 * @return string
	 */
	public function id() {
		return 'url_transliteration';
	}

	/**
	 * Register the save-time slug hooks.
	 *
	 * The registry calls this only when the master toggle is on; here we also
	 * require the feature's own "Enable" checkbox (flexmior_url_transliteration_enabled)
	 * before touching any slug.
	 *
	 * @return void
	 */
	public function register_hooks() {
		if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
			return;
		}

		// Permalink and post slug on save.
		add_filter( 'sanitize_title', array( $this, 'transliterate_permalink' ), 10, 3 );
		add_filter( 'wp_insert_post_data', array( $this, 'transliterate_post_slug' ), 10, 2 );

		// Term slug on create/edit.
		add_action( 'created_term', array( $this, 'transliterate_term_slug' ), 10, 3 );
		add_action( 'edited_term', array( $this, 'transliterate_term_slug' ), 10, 3 );
	}

	/**
	 * Транслитерира български текст в латиница.
	 *
	 * @param string $text Текст за транслитерация.
	 * @return string
	 */
	private function transliterate_text( $text ) {
		if ( empty( $text ) ) {
			return $text;
		}

		// Вземаме персонализираните мапвания.
		$custom_mappings = get_option( 'flexmior_custom_mappings', array() );

		// Стандартни мапвания.
		$default_mappings = array(
			'А' => 'A',
			'а' => 'a',
			'Б' => 'B',
			'б' => 'b',
			'В' => 'V',
			'в' => 'v',
			'Г' => 'G',
			'г' => 'g',
			'Д' => 'D',
			'д' => 'd',
			'Е' => 'E',
			'е' => 'e',
			'Ж' => 'Zh',
			'ж' => 'zh',
			'З' => 'Z',
			'з' => 'z',
			'И' => 'I',
			'и' => 'i',
			'Й' => 'Y',
			'й' => 'y',
			'К' => 'K',
			'к' => 'k',
			'Л' => 'L',
			'л' => 'l',
			'М' => 'M',
			'м' => 'm',
			'Н' => 'N',
			'н' => 'n',
			'О' => 'O',
			'о' => 'o',
			'П' => 'P',
			'п' => 'p',
			'Р' => 'R',
			'р' => 'r',
			'С' => 'S',
			'с' => 's',
			'Т' => 'T',
			'т' => 't',
			'У' => 'U',
			'у' => 'u',
			'Ф' => 'F',
			'ф' => 'f',
			'Х' => 'H',
			'х' => 'h',
			'Ц' => 'Ts',
			'ц' => 'ts',
			'Ч' => 'Ch',
			'ч' => 'ch',
			'Ш' => 'Sh',
			'ш' => 'sh',
			'Щ' => 'Sht',
			'щ' => 'sht',
			'Ъ' => 'A',
			'ъ' => 'a',
			'Ь' => 'Y',
			'ь' => 'y',
			'Ю' => 'Yu',
			'ю' => 'yu',
			'Я' => 'Ya',
			'я' => 'ya',
		);

		// Обединяваме мапванията (персонализираните имат приоритет).
		$mappings = array_merge( $default_mappings, $custom_mappings );

		// Транслитерираме.
		return strtr( $text, $mappings );
	}

	/**
	 * Транслитерира permalink при създаване/редактиране на постове.
	 *
	 * @param string $title     Готовият slug.
	 * @param string $raw_title Оригиналният текст (неизползван тук).
	 * @param string $context   Контекстът на sanitize_title.
	 * @return string
	 */
	public function transliterate_permalink( $title, $raw_title = '', $context = 'save' ) {
		if ( 'save' !== $context ) {
			return $title;
		}

		// Транслитерираме само ако има български букви.
		if ( preg_match( '/[А-Яа-я]/u', $title ) ) {
			$transliterated = $this->transliterate_text( $title );
			// Премахваме специални символи и ги заменяме с тирета.
			$transliterated = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated );
			$transliterated = preg_replace( '/-+/', '-', $transliterated );
			$transliterated = trim( $transliterated, '-' );
			return strtolower( $transliterated );
		}

		return $title;
	}

	/**
	 * Транслитерира post slug при запазване на поста.
	 *
	 * @param array $data    Данните на поста преди запис.
	 * @param array $postarr Суровият масив на поста (неизползван тук).
	 * @return array
	 */
	public function transliterate_post_slug( $data, $postarr ) {
		// Проверяваме дали има post_name (slug).
		if ( isset( $data['post_name'] ) && ! empty( $data['post_name'] ) ) {
			$post_name = urldecode( $data['post_name'] );

			// Ако има български букви, транслитерираме.
			if ( preg_match( '/[А-Яа-я]/u', $post_name ) ) {
				$transliterated = $this->transliterate_text( $post_name );
				// Премахваме специални символи и ги заменяме с тирета.
				$transliterated    = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated );
				$transliterated    = preg_replace( '/-+/', '-', $transliterated );
				$transliterated    = trim( $transliterated, '-' );
				$data['post_name'] = strtolower( $transliterated );
			}
		}

		return $data;
	}

	/**
	 * Транслитерира term slug при запазване на термина.
	 *
	 * @param int    $term_id  ID на термина.
	 * @param int    $tt_id    Term taxonomy id (неизползван тук).
	 * @param string $taxonomy Таксономията на термина.
	 * @return void
	 */
	public function transliterate_term_slug( $term_id, $tt_id, $taxonomy ) {
		$term = get_term( $term_id, $taxonomy );
		if ( is_wp_error( $term ) || ! $term ) {
			return;
		}

		$term_slug = urldecode( $term->slug );

		// Ако има български букви, транслитерираме.
		if ( preg_match( '/[А-Яа-я]/u', $term_slug ) ) {
			$transliterated = $this->transliterate_text( $term_slug );
			// Премахваме специални символи и ги заменяме с тирета.
			$transliterated = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated );
			$transliterated = preg_replace( '/-+/', '-', $transliterated );
			$transliterated = trim( $transliterated, '-' );
			$new_slug       = strtolower( $transliterated );

			// Обновяваме slug-а.
			wp_update_term( $term_id, $taxonomy, array( 'slug' => $new_slug ) );
		}
	}
}
