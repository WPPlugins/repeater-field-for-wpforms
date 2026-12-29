<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
class Yeeaddons_WPForms_Field_Repeater_Start extends WPForms_Field {
	/**
	 * Primary class constructor.
	 *
	 * @since 1.0.0
	 */
	public function init() {
		// Define field type information.
		$this->name  = 'Repeater Start';
		$this->type  = 'repeater_start';
		$this->icon  = 'fa-list-ul';
		$this->order = 540;
		$this->group = 'standard';
		$this->hooks();
	}
	/**
	 * Hooks.
	 *
	 * @since 1.7.1
	 */
	private function hooks() {
		add_action( 'init', array( $this, 'load_translations' ) );
		add_filter( "wpforms_field_properties_{$this->type}", array( $this, 'hide_default_label' ), 10, 2 );
		add_filter( "wpforms_pro_admin_entries_edit_is_field_displayable_{$this->type}", '__return_false' );
	}
	public function load_translations() {
		$this->name = esc_html__( 'Repeater Start', 'repeater-field-for-wpforms' );
	}
	/** "Repeater Start" is the name in the form builder, not a text for visitors. */
	public function hide_default_label( $properties, $field ) {
		if ( isset( $properties['label']['value'] ) && Yeeaddons_WPForms_Repeater_Rows::is_default_label( $properties['label']['value'] ) ) {
			$properties['label']['disabled'] = true;
		}
		return $properties;
	}
	/**
	 * Field preview inside the builder.
	 *
	 * @since 1.0.0
	 *
	 * @param array $field
	 */
	public function field_preview( $field ) {
		?>
		<div class="wpforms-pagebreak-divider"><span class="pagebreak-label"><?php esc_html_e("Begin Repeater","repeater-field-for-wpforms") ?><span class="wpforms-pagebreak-title"></span></span><span class="line"></span></div>
		<?php
	}
	function add_options($type,$field){
		$output ="";
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => 'repeater_title',
				'value'   => esc_html__( 'Title', 'repeater-field-for-wpforms' ),
				'tooltip' => esc_html__( 'A title above every row. It can be empty.', 'repeater-field-for-wpforms' ),
			),
			false
		);
		$fld = $this->field_element(
			'text',
			$field,
			array(
				'slug'  => 'repeater_title',
				'value' => isset( $field['repeater_title'] ) ? $field['repeater_title'] : 'person',
			),
			false
		);
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'repeater_title',
				'content' => $lbl . $fld,
			)
		);
		//
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => 'repeater_show_number',
				'value'   => esc_html__( 'Show Index', 'repeater-field-for-wpforms' ),
				'tooltip' => esc_html__( 'Show the number of the row after the title: person 1, person 2', 'repeater-field-for-wpforms' ),
			),
			false
		);
		// A new field has no settings yet: the number is on.
		$repeater_show_number   = ! empty( $field['repeater_show_number'] ) || ! isset( $field['repeater_title'] );
		$fld = $this->field_element(
			'toggle',
			$field,
			array(
				'slug'  => 'repeater_show_number',
				'value' => $repeater_show_number,
			),
			false
		);
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'repeater_show_number',
				'content' => $lbl . $fld,
			)
		);
        echo $output; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped       
    }
	public function field_options( $field ) {
		/*
		 * Basic field options.
		 */
		// Options open markup.
		$args = array(
			'markup' => 'open',
		);
		$this->field_option( 'basic-options', $field, $args );
		// Label.
		$this->field_option( 'label', $field );
		$this->add_options( 'repeater', $field );
		$this->field_option( 'size', $field );
		// Options close markup.
		$args = array(
			'markup' => 'close',
		);
		$this->field_option( 'basic-options', $field, $args );
		/*
		 * Advanced field options.
		 */

		// Options open markup.
		$args = [
			'markup' => 'open',
		];

		$this->field_option( 'advanced-options', $field, $args );

		// Custom CSS classes.
		$this->field_option( 'css', $field );

		// Options close markup.
		$args = [
			'markup' => 'close',
		];

		$this->field_option( 'advanced-options', $field, $args );
	}
	/**
	 * Field display on the form front-end.
	 *
	 * @since 1.0.0
	 *
	 * @param array $field      Field data and settings.
	 * @param array $field_atts Field attributes.
	 * @param array $form_data  Form data and settings.
	 */
	public function field_display( $field, $field_atts, $form_data ) {
		// The rows stand in the end field.
		echo '<div class="wpforms-field-repeater-start"></div>';
	}
	public function format( $field_id, $field_submit, $form_data ) { 
		wpforms()->obj( 'process' )->fields[ $field_id ] = array(
			'name'  => "yeeaddons_hide_name",
			'value' => "",
			'id'    => absint( $field_id ),
			'type'  => $this->type,
		);
	}
}
new Yeeaddons_WPForms_Field_Repeater_Start();