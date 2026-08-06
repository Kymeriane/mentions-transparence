<?php
/**
 * Plugin Name: Mentions transparence
 * Plugin URI: https://github.com/Kymeriane/mentions-transparence
 * Description: Affiche automatiquement au-dessus de vos articles une ou plusieurs mentions de transparence : service presse, clé presse, sponsorisation, collaboration commerciale, utilisation de l'IA, reprise. Textes, icônes, couleurs et langue d'affichage (français/anglais) personnalisables depuis les réglages.
 * Version: 1.5.1
 * Author: Kymeriane
 * Text Domain: mentions-transparence
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Accès direct interdit.
}

class Mentions_Transparence {

	const META_KEY       = '_mt_types';
	const OPTION_KEY     = 'mt_settings';
	const POSITION_KEY   = 'mt_position';
	const LANGUAGE_KEY   = 'mt_language';
	const NONCE_ACTION   = 'mt_save_meta_box';
	const NONCE_NAME     = 'mt_meta_box_nonce';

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
				'icon'     => '📚',
				'color'    => '#1d4ed8',
				'bg'       => '#dbeafe',
			),
			'cle_presse' => array(
				'label_fr' => 'Clé presse',
				'label_en' => 'Press key',
				'icon'     => '🎮',
				'color'    => '#6d28d9',
				'bg'       => '#ede9fe',
			),
			'sponsorisation' => array(
				'label_fr' => 'Sponsorisé',
				'label_en' => 'Sponsored',
				'icon'     => '💰',
				'color'    => '#b45309',
				'bg'       => '#fef3c7',
			),
			'collab_commerciale' => array(
				'label_fr' => 'Collaboration commerciale',
				'label_en' => 'Paid partnership',
				'icon'     => '🤝',
				'color'    => '#15803d',
				'bg'       => '#dcfce7',
			),
			'utilisation_ia' => array(
				'label_fr' => "Utilisation de l'IA",
				'label_en' => 'AI-assisted content',
				'icon'     => '🤖',
				'color'    => '#0e7490',
				'bg'       => '#cffafe',
			),
			'reprise' => array(
				'label_fr' => 'Reprise',
				'label_en' => 'Reprint',
				'icon'     => '📋',
				'color'    => '#475569',
				'bg'       => '#e2e8f0',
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
		add_shortcode( 'mt_badges', array( $this, 'shortcode_badges' ) );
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
	}

	/**
	 * Emplacements disponibles pour l'affichage automatique des badges.
	 */
	public static function get_position_choices() {
		return array(
			'before_content' => "Juste au-dessus du contenu de l'article",
			'before_title'   => "Au-dessus du titre de l'article",
			'manual'         => 'Aucun affichage automatique <em>(shortcode [mt_badges] uniquement)</em>',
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
		$post_types = apply_filters( 'mt_post_types', array( 'post' ) );

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'mt_meta_box',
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
					<input type="checkbox" name="mt_types[]" value="%1$s" %2$s />
					<span>%3$s %4$s</span>
				</label>',
				esc_attr( $key ),
				esc_attr( $checked ),
				esc_html( $data['icon'] ),
				esc_html( $this->get_label( $data ) )
			);
		}

		echo '<p style="margin-bottom:0;"><a href="' . esc_url( admin_url( 'options-general.php?page=mt-settings' ) ) . '">Personnaliser les textes / couleurs</a></p>';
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

		if ( isset( $_POST['mt_types'] ) && is_array( $_POST['mt_types'] ) ) {
			$submitted = array_map( 'sanitize_text_field', wp_unslash( $_POST['mt_types'] ) );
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
			'mt-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Ajoute un lien "Réglages" directement sur la ligne du plugin
	 * dans la page Extensions, pour y accéder sans passer par le menu Réglages.
	 */
	public function add_settings_link( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=mt-settings' ) ) . '">Réglages</a>';
		array_unshift( $links, $settings_link );

		return $links;
	}

	public function register_settings() {
		register_setting( 'mt_settings_group', self::OPTION_KEY, array( $this, 'sanitize_settings' ) );
		register_setting( 'mt_settings_group', self::POSITION_KEY, array( $this, 'sanitize_position' ) );
		register_setting( 'mt_settings_group', self::LANGUAGE_KEY, array( $this, 'sanitize_language' ) );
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
		if ( 'settings_page_mt-settings' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', "jQuery(function($){ $('.mt-color-field').wpColorPicker(); });" );
	}

	/**
	 * Affiche un titre de section repliable (bouton + flèche).
	 * Le contenu associé doit être placé dans un <div id="$id" class="mt-section-body">.
	 */
	private function render_section_toggle( $id, $label ) {
		printf(
			'<button type="button" class="mt-toggle" data-target="%1$s" data-display="block" aria-expanded="true"
				style="background:none;border:none;cursor:pointer;display:flex;align-items:center;gap:8px;padding:0;font:inherit;color:inherit;">
				<span class="mt-toggle-arrow" aria-hidden="true" style="display:inline-block;transition:transform .15s;">▶</span>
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

		$settings         = $this->get_settings();
		$current_position = $this->get_position();
		$current_language = get_option( self::LANGUAGE_KEY, 'auto' );
		?>
		<div class="wrap">
			<h1>Réglages de Mentions transparence</h1>
			<p>Personnalisez le texte <em>(en français et en anglais)</em>, l'icône et les couleurs de chaque badge. Les cases à cocher se font depuis l'écran d'édition de chaque article.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'mt_settings_group' ); ?>

				<h2><?php $this->render_section_toggle( 'mt-section-language', 'Langue' ); ?></h2>
				<div id="mt-section-language" class="mt-section-body">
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

				<h2><?php $this->render_section_toggle( 'mt-section-position', 'Emplacement' ); ?></h2>
				<div id="mt-section-position" class="mt-section-body">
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

				<h2><?php $this->render_section_toggle( 'mt-section-shortcode', 'Utilisation manuelle (shortcode)' ); ?></h2>
				<div id="mt-section-shortcode" class="mt-section-body">
					<p>Si vous avez choisi <em>« Aucun affichage automatique »</em> ci-dessus, ou si vous voulez simplement placer les badges ailleurs (une page, un widget, un bloc HTML personnalisé...), insérez ce code à l'endroit voulu :</p>
					<p><code>[mt_badges]</code></p>
					<p>Pour afficher les badges d'un autre article que celui affiché, ajoutez son identifiant : <code>[mt_badges id="123"]</code> <em>(l'identifiant se trouve dans l'URL de l'écran d'édition de l'article, après <code>post=</code>)</em>.</p>
				</div>

				<h2><?php $this->render_section_toggle( 'mt-section-badges', 'Badges' ); ?></h2>
				<div id="mt-section-badges" class="mt-section-body">
				<table class="form-table" role="presentation">
					<tbody>
					<?php foreach ( $settings as $key => $data ) : ?>
						<tr>
							<th scope="row">
								<button type="button" class="mt-toggle" data-target="mt-badge-body-<?php echo esc_attr( $key ); ?>" data-display="flex"
									aria-expanded="true"
									style="background:none;border:none;cursor:pointer;display:flex;align-items:center;gap:6px;padding:0;font-size:14px;font-weight:600;color:inherit;">
									<span class="mt-toggle-arrow" aria-hidden="true" style="display:inline-block;transition:transform .15s;">▶</span>
									<?php echo esc_html( $this->get_label( $data ) ); ?>
								</button>
							</th>
							<td>
								<fieldset id="mt-badge-body-<?php echo esc_attr( $key ); ?>" class="mt-badge-fieldset" style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">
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
										Couleur du texte<br />
										<input type="text" class="mt-color-field"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][color]"
											value="<?php echo esc_attr( $data['color'] ); ?>" />
									</label>
									<label>
										Couleur de fond<br />
										<input type="text" class="mt-color-field"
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
		<script>
		( function () {
			var toggles = document.querySelectorAll( '.mt-toggle' );

			toggles.forEach( function ( btn ) {
				var targetId     = btn.getAttribute( 'data-target' );
				var target       = document.getElementById( targetId );
				var arrow        = btn.querySelector( '.mt-toggle-arrow' );
				var displayValue = btn.getAttribute( 'data-display' ) || 'block';
				var storageKey   = 'mt_collapsed_' + targetId;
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
		</script>
		<?php
	}

	/* -----------------------------------------------------------------
	 * AFFICHAGE FRONTEND
	 * --------------------------------------------------------------- */

	private function render_single_badge( $key, $data ) {
		return sprintf(
			'<span class="mt-badge" style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;font-size:13px;font-weight:600;color:%1$s;background:%2$s;">%3$s %4$s</span>',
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

		return '<div class="mt-badges-wrapper" style="display:flex;flex-wrap:wrap;gap:8px;margin:0 0 20px;">' . $badges . '</div>';
	}

	public function prepend_badges_to_content( $content ) {
		if ( 'before_content' !== $this->get_position() ) {
			return $content;
		}

		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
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
	 * "avant le titre" compatible avec tous les thèmes.
	 */
	public function prepend_badges_to_title( $title, $post_id = null ) {
		if ( 'before_title' !== $this->get_position() ) {
			return $title;
		}

		if ( is_admin() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $title;
		}

		$badges = $this->get_badges_html_for_post( get_the_ID() );

		if ( empty( $badges ) ) {
			return $title;
		}

		return '<span class="mt-badges-before-title" style="display:block;margin-bottom:10px;">' . $badges . '</span>' . $title;
	}

	/**
	 * Shortcode [mt_badges] pour un placement manuel (page builder, thème, etc.).
	 * Exemple : [mt_badges id="123"]
	 */
	public function shortcode_badges( $atts ) {
		$atts = shortcode_atts( array( 'id' => get_the_ID() ), $atts );
		return $this->get_badges_html_for_post( (int) $atts['id'] );
	}
}

new Mentions_Transparence();
