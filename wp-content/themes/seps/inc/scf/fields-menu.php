<?php
/**
 * Field group: header dropdown feature card (menu items).
 *
 * Each top-level item of the primary menu can show a photo card at the end
 * of its dropdown. The fields appear on every item of that menu in
 * Appearance → Menus, but are only used on top-level items.
 *
 * @package SEPS
 */

namespace SEPS\Theme\SCF;

defined( 'ABSPATH' ) || exit;

/**
 * Register the menu item field group.
 */
function register_menu_fields(): void {
	$p = 'menu';

	acf_add_local_field_group(
		array(
			'key'                   => 'group_seps_menu_item',
			'title'                 => __( 'Dropdown feature card', 'seps' ),
			'style'                 => 'seamless',
			'label_placement'       => 'top',
			'instruction_placement' => 'label',
			'location'              => array(
				array(
					array(
						'param'    => 'nav_menu_item',
						'operator' => '==',
						'value'    => 'location/primary',
					),
				),
			),
			'fields'                => array(
				field(
					$p,
					'feature_heading',
					'text',
					__( 'Feature card heading', 'seps' ),
					array( 'instructions' => __( 'Top-level items only: a photo card at the end of the dropdown. Leave empty for no card.', 'seps' ) )
				),
				field(
					$p,
					'feature_text',
					'textarea',
					__( 'Feature card text', 'seps' ),
					array(
						'rows'      => 2,
						'new_lines' => 'br',
					)
				),
				image_field( $p, 'feature_image', __( 'Feature card photo', 'seps' ) ),
				link_field( $p, 'feature_button', __( 'Feature card button', 'seps' ) ),
				field(
					$p,
					'feature_button_style',
					'button_group',
					__( 'Button colour', 'seps' ),
					array(
						'choices'       => array(
							'white'  => __( 'White', 'seps' ),
							'yellow' => __( 'Yellow', 'seps' ),
						),
						'default_value' => 'white',
					)
				),
			),
		)
	);
}
add_action( 'acf/include_fields', __NAMESPACE__ . '\\register_menu_fields' );
