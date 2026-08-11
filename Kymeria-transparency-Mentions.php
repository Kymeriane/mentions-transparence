<?php
/**
 * Plugin Name: Kymeria Transparency Mentions
 * Plugin URI: https://github.com/Kymeriane/mentions-transparence
 * Description: Affiche automatiquement au-dessus de vos articles une ou plusieurs mentions de transparence : service presse, clé presse, sponsorisation, collaboration commerciale, utilisation de l'IA, reprise, liens affiliés. Textes, icônes, couleurs et langue d'affichage (français/anglais) personnalisables depuis les réglages.
 * Version: 1.8.0
 * Author: Kymeriane
 * Text Domain: kymeria-transparency-mentions
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Accès direct interdit.
}

if ( ! defined( 'KYTM_VERSION' ) ) {
	define( 'KYTM_VERSION', '1.8.0' );
}

class KYTM_Plugin {

	const META_KEY       = '_kytm_types';
	const OPTION_KEY     = 'kytm_settings';
	const POSITION_KEY   = 'kytm_position';
	const LANGUAGE_KEY   = 'kytm_language';
	const PAGES_KEY      = 'kytm_include_pages';
	const NONCE_ACTION   = 'kytm_save_meta_box';
	const NONCE_NAME     = 'kytm_meta_box_nonce';
	const SETTINGS_SLUG  = 'kytm-settings';
	const SETTINGS_GROUP = 'kytm_settings_group';

	/**
	 * Types de mentions disponibles et leurs réglages par défaut.
	 * Chaque type a un texte en français (label_fr) et un texte en
	 * anglais (label_en) ; l'icône et les couleurs sont communes aux deux langues.
	 */
	public static function get_default_settings() {
		return array(
			'service_presse' => array(
				'label_fr' => 'Service presse',
				'label_en' => 'Press copy',
				'desc_fr'  => "Cet article a été écrit à partir d'un exemplaire fourni gratuitement par l'éditeur ou l'attaché(e) de presse.",
				'desc_en'  => 'This post was written based on a copy provided free of charge by the publisher or press contact.',
				'icon'     => '📚',
				'color'    => '#1d4ed8',
				'bg'       => '#dbeafe',
			),
			'cle_presse' => array(
				'label_fr' => 'Clé presse',
				'label_en' => 'Press key',
				'desc_fr'  => "Cet article a été écrit à partir d'une clé d'accès (jeu vidéo, logiciel...) fournie gratuitement.",
				'desc_en'  => 'This post was written based on an access key (video game, software...) provided free of charge.',
				'icon'     => '🎮',
				'color'    => '#6d28d9',
				'bg'       => '#ede9fe',
			),
			'sponsorisation' => array(
				'label_fr' => 'Sponsorisé',
				'label_en' => 'Sponsored',
				'desc_fr'  => "Cet article a été sponsorisé : l'autrice a été rémunérée pour le produire.",
				'desc_en'  => 'This post was sponsored: the author was paid to produce it.',
				'icon'     => '💰',
				'color'    => '#b45309',
				'bg'       => '#fef3c7',
			),
			'collab_commerciale' => array(
				'label_fr' => 'Collaboration commerciale',
				'label_en' => 'Paid partnership',
				'desc_fr'  => 'Cet article fait partie d\'une collaboration commerciale avec une marque ou une entreprise.',
				'desc_en'  => 'This post is part of a paid partnership with a brand or company.',
				'icon'     => '🤝',
				'color'    => '#15803d',
				'bg'       => '#dcfce7',
			),
			'utilisation_ia' => array(
				'label_fr' => "Utilisation de l'IA",
				'label_en' => 'AI-assisted content',
				'desc_fr'  => "L'IA a été utilisée dans la production de cet article (rédaction, traduction, relecture, génération d'idées...).",
				'desc_en'  => 'AI was used to help produce this post (writing, translation, proofreading, idea generation...).',
				'icon'     => '🤖',
				'color'    => '#0e7490',
				'bg'       => '#cffafe',
			),
			'reprise' => array(
				'label_fr' => 'Reprise',
				'label_en' => 'Reprint',
				'desc_fr'  => 'Cet article reprend, au mot près ou presque, un contenu publié ailleurs (communiqué de presse, article source...).',
				'desc_en'  => 'This post reprints, word for word or nearly so, content published elsewhere (press release, source article...).',
				'icon'     => '📋',
				'color'    => '#475569',
				'bg'       => '#e2e8f0',
			),
			'liens_affilies' => array(
				'label_fr' => 'Liens affiliés',
				'label_en' => 'Affiliate links',
				'desc_fr'  => 'Cet article contient un ou plusieurs liens affiliés : un achat via ces liens peut générer une commission.',
				'desc_en'  => 'This post contains one or more affiliate links: a purchase made through them may earn a commission.',
				'icon'     => '🔗',
				'color'    => '#be185d',
				'bg'       => '#fce7f3',
			),
		);
	}

	public function __construct() {
		register_activation_hook( __FILE__, array( $this, 'on_activation' ) );

		// Meta box édition article.
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_meta_box' ) );

		// Réglages.
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_settings_link' ) );

		// Frontend.
		add_filter( 'the_content', array( $this, 'prepend_badges_to_content' ), 20 );
		add_filter( 'the_title', array( $this, 'prepend_badges_to_title' ), 20, 2 );
		add_shortcode( 'kytm_badges', array( $this, 'shortcode_badges' ) );
		add_shortcode( 'kytm_legend', array( $this, 'shortcode_legend' ) );

		// Bloc Gutenberg (équivalent visuel du shortcode [kytm_badges]).
		add_action( 'init', array( $this, 'register_block' ) );

		// Édition groupée depuis la liste des articles (et des pages, si activé).
		add_filter( 'bulk_actions-edit-post', array( $this, 'register_bulk_actions' ) );
		add_filter( 'bulk_actions-edit-page', array( $this, 'register_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-post', array( $this, 'handle_bulk_action' ), 10, 3 );
		add_filter( 'handle_bulk_actions-edit-page', array( $this, 'handle_bulk_action' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'bulk_action_admin_notice' ) );
	}

	public function on_activation() {
		if ( false === get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::get_default_settings() );
		}
		if ( false === get_option( self::POSITION_KEY ) ) {
			add_option( self::POSITION_KEY, 'before_content' );
		}
		if ( false === get_option( self::LANGUAGE_KEY ) ) {
			add_option( self::LANGUAGE_KEY, 'auto' );
		}
		if ( false === get_option( self::PAGES_KEY ) ) {
			add_option( self::PAGES_KEY, '' );
		}
	}

	/**
	 * Types de contenu pris en charge : "post" toujours, et "page" si
	 * l'option correspondante est activée dans les réglages. Le filtre
	 * kytm_post_types reste disponible pour aller plus loin (types
	 * personnalisés, etc.).
	 */
	private function get_supported_post_types() {
		$types = array( 'post' );

		if ( 'yes' === get_option( self::PAGES_KEY, '' ) ) {
			$types[] = 'page';
		}

		return apply_filters( 'kytm_post_types', $types );
	}

	/**
	 * Emplacements disponibles pour l'affichage automatique des badges.
	 */
	public static function get_position_choices() {
		return array(
			'before_content' => "Juste au-dessus du contenu de l'article",
			'before_title'   => "Au-dessus du titre de l'article",
			'manual'         => 'Aucun affichage automatique <em>(shortcode [kytm_badges] uniquement)</em>',
		);
	}

	private function get_position() {
		$choices = array_keys( self::get_position_choices() );
		$saved   = get_option( self::POSITION_KEY, 'before_content' );

		return in_array( $saved, $choices, true ) ? $saved : 'before_content';
	}

	/**
	 * Langues disponibles pour l'affichage des badges.
	 */
	public static function get_language_choices() {
		return array(
			'auto' => 'Automatique <em>(selon la langue du site WordPress)</em>',
			'fr'   => 'Toujours en français',
			'en'   => 'Toujours en anglais <em>(Always in English)</em>',
		);
	}

	/**
	 * Détermine la langue à utiliser pour afficher les badges :
	 * - 'fr' ou 'en' si l'admin a forcé un choix dans les réglages ;
	 * - sinon, déduite automatiquement de la langue du site WordPress.
	 */
	private function get_effective_language() {
		$choices = array_keys( self::get_language_choices() );
		$saved   = get_option( self::LANGUAGE_KEY, 'auto' );
		$mode    = in_array( $saved, $choices, true ) ? $saved : 'auto';

		if ( 'fr' === $mode || 'en' === $mode ) {
			return $mode;
		}

		// Mode automatique : on se base sur la langue configurée du site.
		return ( 0 === strpos( get_locale(), 'en' ) ) ? 'en' : 'fr';
	}

	/**
	 * Renvoie le texte du badge dans la langue active.
	 */
	private function get_label( $data ) {
		$lang = $this->get_effective_language();

		if ( 'en' === $lang && ! empty( $data['label_en'] ) ) {
			return $data['label_en'];
		}

		if ( ! empty( $data['label_fr'] ) ) {
			return $data['label_fr'];
		}

		return isset( $data['label'] ) ? $data['label'] : '';
	}

	/**
	 * Renvoie le texte explicatif (utilisé par le shortcode [kytm_legend])
	 * dans la langue active.
	 */
	private function get_description( $data ) {
		$lang = $this->get_effective_language();

		if ( 'en' === $lang && ! empty( $data['desc_en'] ) ) {
			return $data['desc_en'];
		}

		if ( ! empty( $data['desc_fr'] ) ) {
			return $data['desc_fr'];
		}

		return isset( $data['desc'] ) ? $data['desc'] : '';
	}

	/**
	 * Fusionne les réglages enregistrés avec les valeurs par défaut
	 * (évite les erreurs si un nouveau type est ajouté plus tard).
	 */
	private function get_settings() {
		$saved    = get_option( self::OPTION_KEY, array() );
		$defaults = self::get_default_settings();

		foreach ( $defaults as $key => $default_values ) {
			if ( ! isset( $saved[ $key ] ) || ! is_array( $saved[ $key ] ) ) {
				$saved[ $key ] = $default_values;
			} else {
				$saved[ $key ] = wp_parse_args( $saved[ $key ], $default_values );
			}
		}

		return $saved;
	}

	/* -----------------------------------------------------------------
	 * META BOX (édition d'article)
	 * --------------------------------------------------------------- */

	public function add_meta_box() {
		$post_types = $this->get_supported_post_types();

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'kytm_meta_box',
				'Mentions de transparence',
				array( $this, 'render_meta_box' ),
				$post_type,
				'side',
				'high'
			);
		}
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$settings = $this->get_settings();
		$selected = get_post_meta( $post->ID, self::META_KEY, true );
		if ( ! is_array( $selected ) ) {
			$selected = array();
		}

		echo '<p style="margin-top:0;color:#666;">Cochez ce qui s\'applique à cet article. Un badge sera affiché au-dessus du contenu.</p>';

		foreach ( $settings as $key => $data ) {
			$checked = in_array( $key, $selected, true ) ? 'checked' : '';
			printf(
				'<label style="display:flex;align-items:center;gap:6px;margin-bottom:8px;">
					<input type="checkbox" name="kytm_types[]" value="%1$s" %2$s />
					<span>%3$s %4$s</span>
				</label>',
				esc_attr( $key ),
				esc_attr( $checked ),
				esc_html( $data['icon'] ),
				esc_html( $this->get_label( $data ) )
			);
		}

		echo '<p style="margin-bottom:0;"><a href="' . esc_url( admin_url( 'options-general.php?page=' . self::SETTINGS_SLUG ) ) . '">Personnaliser les textes / couleurs</a></p>';
	}

	public function save_meta_box( $post_id ) {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$allowed = array_keys( self::get_default_settings() );

		if ( isset( $_POST['kytm_types'] ) && is_array( $_POST['kytm_types'] ) ) {
			$submitted = array_map( 'sanitize_text_field', wp_unslash( $_POST['kytm_types'] ) );
			$clean     = array_values( array_intersect( $allowed, $submitted ) );
			update_post_meta( $post_id, self::META_KEY, $clean );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}

	/* -----------------------------------------------------------------
	 * PAGE DE RÉGLAGES
	 * --------------------------------------------------------------- */

	public function add_settings_page() {
		add_options_page(
			'Mentions transparence',
			'Mentions transparence',
			'manage_options',
			self::SETTINGS_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Ajoute un lien "Réglages" directement sur la ligne du plugin
	 * dans la page Extensions, pour y accéder sans passer par le menu Réglages.
	 */
	public function add_settings_link( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::SETTINGS_SLUG ) ) . '">Réglages</a>';
		array_unshift( $links, $settings_link );

		return $links;
	}

	public function register_settings() {
		register_setting( self::SETTINGS_GROUP, self::OPTION_KEY, array( $this, 'sanitize_settings' ) );
		register_setting( self::SETTINGS_GROUP, self::POSITION_KEY, array( $this, 'sanitize_position' ) );
		register_setting( self::SETTINGS_GROUP, self::LANGUAGE_KEY, array( $this, 'sanitize_language' ) );
		register_setting( self::SETTINGS_GROUP, self::PAGES_KEY, array( $this, 'sanitize_pages_option' ) );
	}

	public function sanitize_pages_option( $input ) {
		return 'yes' === $input ? 'yes' : '';
	}

	public function sanitize_position( $input ) {
		$choices = array_keys( self::get_position_choices() );
		return in_array( $input, $choices, true ) ? $input : 'before_content';
	}

	public function sanitize_language( $input ) {
		$choices = array_keys( self::get_language_choices() );
		return in_array( $input, $choices, true ) ? $input : 'auto';
	}

	public function sanitize_settings( $input ) {
		$defaults = self::get_default_settings();
		$clean    = array();

		foreach ( $defaults as $key => $default_values ) {
			$clean[ $key ] = array(
				'label_fr' => isset( $input[ $key ]['label_fr'] ) ? sanitize_text_field( $input[ $key ]['label_fr'] ) : $default_values['label_fr'],
				'label_en' => isset( $input[ $key ]['label_en'] ) ? sanitize_text_field( $input[ $key ]['label_en'] ) : $default_values['label_en'],
				'desc_fr'  => isset( $input[ $key ]['desc_fr'] ) ? sanitize_text_field( $input[ $key ]['desc_fr'] ) : ( isset( $default_values['desc_fr'] ) ? $default_values['desc_fr'] : '' ),
				'desc_en'  => isset( $input[ $key ]['desc_en'] ) ? sanitize_text_field( $input[ $key ]['desc_en'] ) : ( isset( $default_values['desc_en'] ) ? $default_values['desc_en'] : '' ),
				'icon'     => isset( $input[ $key ]['icon'] ) ? sanitize_text_field( $input[ $key ]['icon'] ) : $default_values['icon'],
				'color'    => isset( $input[ $key ]['color'] ) ? sanitize_hex_color( $input[ $key ]['color'] ) : $default_values['color'],
				'bg'       => isset( $input[ $key ]['bg'] ) ? sanitize_hex_color( $input[ $key ]['bg'] ) : $default_values['bg'],
			);

			// sanitize_hex_color peut retourner une chaîne vide si le format est invalide.
			if ( empty( $clean[ $key ]['color'] ) ) {
				$clean[ $key ]['color'] = $default_values['color'];
			}
			if ( empty( $clean[ $key ]['bg'] ) ) {
				$clean[ $key ]['bg'] = $default_values['bg'];
			}
		}

		return $clean;
	}

	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_' . self::SETTINGS_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', "jQuery(function($){ $('.kytm-color-field').wpColorPicker(); });" );

		// Script d'affichage/repli des sections, chargé uniquement sur cette page de réglages.
		wp_register_script( 'kytm-admin-toggles', false, array(), KYTM_VERSION, true );
		wp_enqueue_script( 'kytm-admin-toggles' );
		wp_add_inline_script( 'kytm-admin-toggles', $this->get_toggle_script() );
	}

	/**
	 * Script (vanilla JS) gérant le repli/dépliage des sections de réglages.
	 * Chargé via wp_add_inline_script() plutôt qu'un tag <script> en dur.
	 */
	private function get_toggle_script() {
		return "
		( function () {
			var toggles = document.querySelectorAll( '.kytm-toggle' );

			toggles.forEach( function ( btn ) {
				var targetId     = btn.getAttribute( 'data-target' );
				var target       = document.getElementById( targetId );
				var arrow        = btn.querySelector( '.kytm-toggle-arrow' );
				var displayValue = btn.getAttribute( 'data-display' ) || 'block';
				var storageKey   = 'kytm_collapsed_' + targetId;
				var collapsed    = false;

				try {
					collapsed = window.localStorage.getItem( storageKey ) === '1';
				} catch ( e ) {}

				function apply() {
					if ( ! target ) {
						return;
					}
					target.style.display  = collapsed ? 'none' : displayValue;
					arrow.style.transform  = collapsed ? 'rotate(0deg)' : 'rotate(90deg)';
					btn.setAttribute( 'aria-expanded', collapsed ? 'false' : 'true' );
				}

				apply();

				btn.addEventListener( 'click', function () {
					collapsed = ! collapsed;
					try {
						window.localStorage.setItem( storageKey, collapsed ? '1' : '0' );
					} catch ( e ) {}
					apply();
				} );
			} );
		} )();
		";
	}

	/**
	 * Affiche un titre de section repliable (bouton + flèche).
	 * Le contenu associé doit être placé dans un <div id="$id" class="kytm-section-body">.
	 */
	private function render_section_toggle( $id, $label ) {
		printf(
			'<button type="button" class="kytm-toggle" data-target="%1$s" data-display="block" aria-expanded="true"
				style="background:none;border:none;cursor:pointer;display:flex;align-items:center;gap:8px;padding:0;font:inherit;color:inherit;">
				<span class="kytm-toggle-arrow" aria-hidden="true" style="display:inline-block;transition:transform .15s;">▶</span>
				%2$s
			</button>',
			esc_attr( $id ),
			esc_html( $label )
		);
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings             = $this->get_settings();
		$current_position     = $this->get_position();
		$current_language     = get_option( self::LANGUAGE_KEY, 'auto' );
		$current_include_pages = 'yes' === get_option( self::PAGES_KEY, '' );
		?>
		<div class="wrap">
			<h1>Réglages de Mentions transparence</h1>
			<p>Personnalisez le texte <em>(en français et en anglais)</em>, l'icône et les couleurs de chaque badge. Les cases à cocher se font depuis l'écran d'édition de chaque article.</p>
			<form method="post" action="options.php">
				<?php settings_fields( self::SETTINGS_GROUP ); ?>

				<h2><?php $this->render_section_toggle( 'kytm-section-language', 'Langue' ); ?></h2>
				<div id="kytm-section-language" class="kytm-section-body">
					<p>Choisissez la langue d'affichage des badges pour vos lecteurs. En mode automatique, l'extension se traduit en anglais dès que le site WordPress est configuré en anglais <em>(Réglages > Général > Langue du site)</em>, et reste en français sinon.</p>
					<fieldset>
						<?php foreach ( self::get_language_choices() as $value => $label ) : ?>
							<label style="display:block;margin-bottom:8px;">
								<input type="radio" name="<?php echo esc_attr( self::LANGUAGE_KEY ); ?>"
									value="<?php echo esc_attr( $value ); ?>"
									<?php checked( $current_language, $value ); ?> />
								<?php echo wp_kses_post( $label ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
				</div>

				<h2><?php $this->render_section_toggle( 'kytm-section-position', 'Emplacement' ); ?></h2>
				<div id="kytm-section-position" class="kytm-section-body">
					<p>Choisissez où les badges doivent s'afficher automatiquement sur l'article.</p>
					<fieldset>
						<?php foreach ( self::get_position_choices() as $value => $label ) : ?>
							<label style="display:block;margin-bottom:8px;">
								<input type="radio" name="<?php echo esc_attr( self::POSITION_KEY ); ?>"
									value="<?php echo esc_attr( $value ); ?>"
									<?php checked( $current_position, $value ); ?> />
								<?php echo wp_kses_post( $label ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
				</div>

				<h2><?php $this->render_section_toggle( 'kytm-section-content-types', 'Types de contenu' ); ?></h2>
				<div id="kytm-section-content-types" class="kytm-section-body">
					<p>Par défaut, les mentions ne sont disponibles que sur les articles.</p>
					<fieldset>
						<label style="display:block;margin-bottom:8px;">
							<input type="checkbox" name="<?php echo esc_attr( self::PAGES_KEY ); ?>"
								value="yes"
								<?php checked( $current_include_pages ); ?> />
							Afficher aussi sur les pages <em>(en plus des articles)</em>
						</label>
					</fieldset>
				</div>

				<h2><?php $this->render_section_toggle( 'kytm-section-shortcode', 'Utilisation manuelle (shortcode)' ); ?></h2>
				<div id="kytm-section-shortcode" class="kytm-section-body">
					<p>Si vous avez choisi <em>« Aucun affichage automatique »</em> ci-dessus, ou si vous voulez simplement placer les badges ailleurs (une page, un widget, un bloc HTML personnalisé...), insérez ce code à l'endroit voulu :</p>
					<p><code>[kytm_badges]</code></p>
					<p>Pour afficher les badges d'un autre article que celui affiché, ajoutez son identifiant : <code>[kytm_badges id="123"]</code> <em>(l'identifiant se trouve dans l'URL de l'écran d'édition de l'article, après <code>post=</code>)</em>.</p>
					<p>Pour afficher une légende expliquant la signification de chaque mention (utile en pied de page ou sur une page « Transparence »), utilisez <code>[kytm_legend]</code>.</p>
				</div>

				<h2><?php $this->render_section_toggle( 'kytm-section-badges', 'Badges' ); ?></h2>
				<div id="kytm-section-badges" class="kytm-section-body">
				<table class="form-table" role="presentation">
					<tbody>
					<?php foreach ( $settings as $key => $data ) : ?>
						<tr>
							<th scope="row">
								<button type="button" class="kytm-toggle" data-target="kytm-badge-body-<?php echo esc_attr( $key ); ?>" data-display="flex"
									aria-expanded="true"
									style="background:none;border:none;cursor:pointer;display:flex;align-items:center;gap:6px;padding:0;font-size:14px;font-weight:600;color:inherit;">
									<span class="kytm-toggle-arrow" aria-hidden="true" style="display:inline-block;transition:transform .15s;">▶</span>
									<?php echo esc_html( $this->get_label( $data ) ); ?>
								</button>
							</th>
							<td>
								<fieldset id="kytm-badge-body-<?php echo esc_attr( $key ); ?>" class="kytm-badge-fieldset" style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">
									<label>
										Icône<br />
										<input type="text" maxlength="4" style="width:60px;text-align:center;"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][icon]"
											value="<?php echo esc_attr( $data['icon'] ); ?>" />
									</label>
									<label>
										Texte (français)<br />
										<input type="text" style="width:200px;"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][label_fr]"
											value="<?php echo esc_attr( $data['label_fr'] ); ?>" />
									</label>
									<label>
										Texte (English)<br />
										<input type="text" style="width:200px;"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][label_en]"
											value="<?php echo esc_attr( $data['label_en'] ); ?>" />
									</label>
									<label>
										Description légende (français)<br />
										<input type="text" style="width:320px;"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][desc_fr]"
											value="<?php echo esc_attr( isset( $data['desc_fr'] ) ? $data['desc_fr'] : '' ); ?>" />
									</label>
									<label>
										Description légende (English)<br />
										<input type="text" style="width:320px;"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][desc_en]"
											value="<?php echo esc_attr( isset( $data['desc_en'] ) ? $data['desc_en'] : '' ); ?>" />
									</label>
									<label>
										Couleur du texte<br />
										<input type="text" class="kytm-color-field"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][color]"
											value="<?php echo esc_attr( $data['color'] ); ?>" />
									</label>
									<label>
										Couleur de fond<br />
										<input type="text" class="kytm-color-field"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][bg]"
											value="<?php echo esc_attr( $data['bg'] ); ?>" />
									</label>
									<span>Aperçu : <?php echo wp_kses_post( $this->render_single_badge( $key, $data ) ); ?></span>
								</fieldset>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
				<?php submit_button( 'Enregistrer les réglages' ); ?>
			</form>
		</div>
		<?php
	}

	/* -----------------------------------------------------------------
	 * AFFICHAGE FRONTEND
	 * --------------------------------------------------------------- */

	private function render_single_badge( $key, $data ) {
		return sprintf(
			'<span class="kytm-badge" style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;font-size:13px;font-weight:600;color:%1$s;background:%2$s;">%3$s %4$s</span>',
			esc_attr( $data['color'] ),
			esc_attr( $data['bg'] ),
			esc_html( $data['icon'] ),
			esc_html( $this->get_label( $data ) )
		);
	}

	private function get_badges_html_for_post( $post_id ) {
		$selected = get_post_meta( $post_id, self::META_KEY, true );

		if ( empty( $selected ) || ! is_array( $selected ) ) {
			return '';
		}

		$settings = $this->get_settings();
		$badges   = '';

		foreach ( $selected as $key ) {
			if ( isset( $settings[ $key ] ) ) {
				$badges .= $this->render_single_badge( $key, $settings[ $key ] );
			}
		}

		if ( empty( $badges ) ) {
			return '';
		}

		return '<div class="kytm-badges-wrapper" style="display:flex;flex-wrap:wrap;gap:8px;margin:0 0 20px;">' . $badges . '</div>';
	}

	public function prepend_badges_to_content( $content ) {
		if ( 'before_content' !== $this->get_position() ) {
			return $content;
		}

		if ( ! is_singular( $this->get_supported_post_types() ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$badges = $this->get_badges_html_for_post( get_the_ID() );

		if ( empty( $badges ) ) {
			return $content;
		}

		return $badges . $content;
	}

	/**
	 * Affiche les badges au-dessus du titre lorsque ce réglage est actif.
	 * Les badges sont injectés dans le même élément que le titre (avec un
	 * retour à la ligne forcé) car il n'existe pas de hook générique
	 * "avant le titre" compatible avec tous les thèmes. On exclut les flux
	 * (RSS/Atom) pour ne pas y injecter de balisage HTML.
	 */
	public function prepend_badges_to_title( $title, $post_id = null ) {
		if ( 'before_title' !== $this->get_position() ) {
			return $title;
		}

		if ( is_admin() || is_feed() || ! is_singular( $this->get_supported_post_types() ) || ! in_the_loop() || ! is_main_query() ) {
			return $title;
		}

		$badges = $this->get_badges_html_for_post( get_the_ID() );

		if ( empty( $badges ) ) {
			return $title;
		}

		return wp_kses_post( '<span class="kytm-badges-before-title" style="display:block;margin-bottom:10px;">' . $badges . '</span>' . $title );
	}

	/**
	 * Shortcode [kytm_badges] pour un placement manuel (page builder, thème, etc.).
	 * Exemple : [kytm_badges id="123"]
	 */
	public function shortcode_badges( $atts ) {
		$atts = shortcode_atts( array( 'id' => get_the_ID() ), $atts );
		return wp_kses_post( $this->get_badges_html_for_post( (int) $atts['id'] ) );
	}

	/**
	 * Shortcode [kytm_legend] : légende expliquant la signification de
	 * chaque type de mention, à placer en pied de page ou sur une page
	 * "À propos / Transparence" par exemple. Contrairement à
	 * [kytm_badges], elle liste TOUS les types disponibles, pas
	 * seulement ceux cochés sur un article donné.
	 */
	public function shortcode_legend( $atts ) {
		$settings = $this->get_settings();
		$items    = '';

		foreach ( $settings as $data ) {
			$items .= sprintf(
				'<li class="kytm-legend-item" style="margin-bottom:10px;display:flex;gap:8px;align-items:flex-start;">
					<span aria-hidden="true">%1$s</span>
					<span><strong>%2$s</strong> — %3$s</span>
				</li>',
				esc_html( $data['icon'] ),
				esc_html( $this->get_label( $data ) ),
				esc_html( $this->get_description( $data ) )
			);
		}

		if ( empty( $items ) ) {
			return '';
		}

		return wp_kses_post( '<ul class="kytm-legend" style="list-style:none;margin:0;padding:0;">' . $items . '</ul>' );
	}

	/* -----------------------------------------------------------------
	 * BLOC GUTENBERG
	 * --------------------------------------------------------------- */

	/**
	 * Enregistre le bloc « Transparency Badges », équivalent visuel du
	 * shortcode [kytm_badges]. Bloc dynamique : le rendu passe par
	 * render_block(), qui réutilise get_badges_html_for_post() pour
	 * garantir un résultat identique au shortcode et à l'affichage
	 * automatique.
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'kytm-badges-block',
			plugins_url( 'blocks/badges/index.js', __FILE__ ),
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			KYTM_VERSION,
			true
		);

		register_block_type(
			'kytm/badges',
			array(
				'editor_script'   => 'kytm-badges-block',
				'render_callback' => array( $this, 'render_block' ),
				'attributes'      => array(
					'postId' => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
			)
		);
	}

	/**
	 * Callback de rendu du bloc [kytm/badges]. Un postId à 0 (valeur par
	 * défaut) signifie « l'article courant ».
	 */
	public function render_block( $attributes ) {
		$post_id = ! empty( $attributes['postId'] ) ? (int) $attributes['postId'] : get_the_ID();
		return wp_kses_post( $this->get_badges_html_for_post( $post_id ) );
	}

	/* -----------------------------------------------------------------
	 * ÉDITION GROUPÉE (liste des articles / pages)
	 * --------------------------------------------------------------- */

	/**
	 * Ajoute une action groupée par type de mention dans le menu
	 * « Actions groupées » de la liste des articles (et des pages, si
	 * l'option correspondante est activée), pour cocher une mention sur
	 * plusieurs contenus sélectionnés en une seule fois.
	 */
	public function register_bulk_actions( $actions ) {
		if ( 'bulk_actions-edit-page' === current_filter() && ! in_array( 'page', $this->get_supported_post_types(), true ) ) {
			return $actions;
		}

		foreach ( self::get_default_settings() as $key => $data ) {
			$actions[ 'kytm_add_' . $key ] = sprintf(
				/* translators: 1: icône du badge, 2: libellé de la mention. */
				__( 'Mention transparence : + %1$s %2$s', 'kymeria-transparency-mentions' ),
				$data['icon'],
				$this->get_label( $data )
			);
		}

		return $actions;
	}

	/**
	 * Traite l'action groupée choisie : ajoute la mention correspondante
	 * à tous les articles/pages sélectionnés, sans toucher aux mentions
	 * déjà présentes sur chacun d'eux.
	 */
	public function handle_bulk_action( $redirect_to, $doaction, $post_ids ) {
		if ( 0 !== strpos( $doaction, 'kytm_add_' ) || empty( $post_ids ) ) {
			return $redirect_to;
		}

		$key     = substr( $doaction, strlen( 'kytm_add_' ) );
		$allowed = array_keys( self::get_default_settings() );

		if ( ! in_array( $key, $allowed, true ) ) {
			return $redirect_to;
		}

		$count = 0;

		foreach ( $post_ids as $post_id ) {
			$post_id = (int) $post_id;

			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}

			$existing = get_post_meta( $post_id, self::META_KEY, true );
			$existing = is_array( $existing ) ? $existing : array();

			if ( ! in_array( $key, $existing, true ) ) {
				$existing[] = $key;
				update_post_meta( $post_id, self::META_KEY, $existing );
			}

			$count++;
		}

		return add_query_arg( 'kytm_bulk_done', $count, $redirect_to );
	}

	/**
	 * Notice de confirmation affichée après une édition groupée.
	 */
	public function bulk_action_admin_notice() {
		if ( empty( $_REQUEST['kytm_bulk_done'] ) ) {
			return;
		}

		$count = (int) $_REQUEST['kytm_bulk_done'];

		if ( $count <= 0 ) {
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %d: nombre d'articles mis à jour. */
					_n( 'Mention de transparence ajoutée à %d article.', 'Mention de transparence ajoutée à %d articles.', $count, 'kymeria-transparency-mentions' ),
					$count
				)
			)
		);
	}
}

new KYTM_Plugin();
