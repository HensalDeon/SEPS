<?php
/**
 * Field group: header dropdown options (menu items).
 *
 * A dropdown heading (an item with the URL "#") can stack under the heading
 * above it instead of starting a new column, and each top-level item can
 * show a photo card at the end of its dropdown. The fields appear on every
 * item of the primary menu in Appearance → Menus.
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
			'title'                 => __( 'Dropdown options', 'seps' ),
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
					'stack',
					'true_false',
					__( 'Same column as the heading above', 'seps' ),
					array(
						'ui'           => 1,
						'instructions' => __( 'Dropdown headings only (Custom Link with the URL "#"): show this heading and its links under the heading before it, instead of in a new column.', 'seps' ),
					)
				),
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
