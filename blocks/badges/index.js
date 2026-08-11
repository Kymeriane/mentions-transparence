/**
 * Bloc Gutenberg "Transparency Badges".
 *
 * Équivalent visuel du shortcode [kytm_badges] : affiche les mentions de
 * transparence (service presse, sponsorisation, IA, etc.) cochées pour
 * l'article. Bloc dynamique, sans balisage sauvegardé côté client :
 * le rendu final passe toujours par render_block() côté PHP
 * (voir Kymeria-transparency-Mentions.php), garantissant un résultat
 * identique au shortcode et à l'affichage automatique.
 */
( function () {
	var registerBlockType = wp.blocks.registerBlockType;
	var createElement      = wp.element.createElement;
	var ServerSideRender   = wp.serverSideRender;
	var __                 = wp.i18n.__;
	var useBlockProps      = wp.blockEditor.useBlockProps;

	registerBlockType( 'kytm/badges', {
		title: __( 'Transparency Badges', 'kymeria-transparency-mentions' ),
		description: __(
			'Displays the transparency badges (press, sponsorship, AI use, etc.) selected for this post.',
			'kymeria-transparency-mentions'
		),
		icon: 'visibility',
		category: 'widgets',
		keywords: [ 'transparency', 'disclosure', 'badge', 'mentions', 'kymeria' ],
		attributes: {
			postId: {
				type: 'integer',
				default: 0,
			},
		},
		supports: {
			html: false,
		},

		edit: function ( props ) {
			var blockProps = useBlockProps( {
				style: {
					border: '1px dashed #94a3b8',
					borderRadius: '6px',
					padding: '10px 12px',
				},
			} );

			return createElement(
				'div',
				blockProps,
				createElement(
					'p',
					{
						style: {
							margin: '0 0 8px',
							fontSize: '11px',
							textTransform: 'uppercase',
							letterSpacing: '0.05em',
							color: '#64748b',
						},
					},
					__( 'Transparency badges', 'kymeria-transparency-mentions' )
				),
				createElement( ServerSideRender, {
					block: 'kytm/badges',
					attributes: props.attributes,
				} )
			);
		},

		// Bloc dynamique : le rendu vient toujours du serveur (render_block côté PHP).
		save: function () {
			return null;
		},
	} );
} )();
